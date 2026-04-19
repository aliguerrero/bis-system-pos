<?php

namespace App\Http\Controllers\Inventario;

use App\Http\Controllers\Controller;
use App\Models\Producto;
use App\Support\InventoryNumberFormatter;
use App\Support\ProductUnitCatalog;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductoController extends Controller
{
    private const IMAGE_DIRECTORY = 'assets/images/products';
    private const DEFAULT_IMAGE = self::IMAGE_DIRECTORY . '/default.svg';
    /**
     * @var array<int, string>
     */
    private const SUPPORTED_CURRENCIES = [
        'VES',
        'USD',
        'EUR',
        'CNY',
        'TRY',
        'RUB',
        'USDT',
        'COP',
        'BRL',
    ];
    /**
     * @var array<int, float>
     */
    private const ROUNDING_STEPS = [0.01, 0.05, 0.10, 0.50, 1.00];

    public function index(): View
    {
        return view('productos.index');
    }

    public function list(Request $request): JsonResponse
    {
        $perPage = max(5, min(30, (int) $request->integer('per_page', 12)));
        $search = trim((string) $request->query('q', ''));
        $categoryFilter = $this->normalizeProductCategoryFilter((string) $request->query('categoria_id', ''));

        $query = DB::table('productos as p')
            ->leftJoin('producto_categorias as c', 'c.id', '=', 'p.categoria_id')
            ->leftJoin('impuestos as i', 'i.id', '=', 'p.impuesto_id')
            ->select([
                'p.id',
                'p.sku',
                'p.nombre',
                'p.descripcion',
                'p.imagen',
                'p.unidad',
                'p.impuesto_id',
                'p.categoria_id',
                'p.tipo_producto',
                'p.modo_composicion',
                'p.moneda',
                'p.costo_base',
                'p.margen_ganancia_pct',
                'p.redondear_precio',
                'p.redondeo_precision',
                'p.precio_base',
                'p.stock_min',
                'p.stock_max',
                'p.activo',
                'p.created_at',
                'p.updated_at',
                'c.nombre as categoria_nombre',
                'i.nombre as impuesto_nombre',
                'i.porcentaje as impuesto_porcentaje',
            ])
            ->selectRaw('(SELECT COUNT(*) FROM producto_componentes pc WHERE pc.producto_padre_id = p.id) as componentes_total')
            ->selectRaw('(SELECT COUNT(*) FROM lista_precios_items lpi WHERE lpi.producto_id = p.id) as listas_total')
            ->selectRaw('(SELECT COALESCE(SUM(s.cantidad), 0) FROM stock s WHERE s.producto_id = p.id) as stock_total');

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('p.sku', 'like', "%{$search}%")
                    ->orWhere('p.nombre', 'like', "%{$search}%")
                    ->orWhere('c.nombre', 'like', "%{$search}%");
            });
        }

        if ($categoryFilter !== null) {
            $query->where('p.categoria_id', '=', $categoryFilter);
        }

        $paginator = $query
            ->orderByDesc('p.id')
            ->paginate($perPage)
            ->withQueryString();

        $items = collect($paginator->items());
        $productIds = $items->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $stockByProduct = $this->resolveEffectiveStockForProducts($productIds);
        $currencyRates = [];
        $items
            ->map(static function ($row): string {
                $currency = strtoupper(trim((string) ($row->moneda ?? 'VES')));
                return $currency === 'VEF' ? 'VES' : $currency;
            })
            ->unique()
            ->each(function (string $currency) use (&$currencyRates): void {
                $currencyRates[$currency] = $this->resolveRateToVes($currency);
            });

        $rows = $items->map(function ($row) use ($currencyRates, $stockByProduct): array {
            $tipo = (string) ($row->tipo_producto ?? 'simple');
            $modo = (string) ($row->modo_composicion ?? 'stock_propio');
            $imagePath = $this->resolveImagePath($row->imagen ?? null);
            $precioBase = (float) ($row->precio_base ?? 0);
            $costoBase = (float) ($row->costo_base ?? 0);
            $margenGananciaPct = (float) ($row->margen_ganancia_pct ?? 0);
            $unit = $row->unidad !== null && trim((string) $row->unidad) !== '' ? trim((string) $row->unidad) : null;
            $productId = (int) ($row->id ?? 0);
            $stockSnapshot = $stockByProduct[$productId] ?? [
                'stock_total' => 0.0,
                'stock_fisico' => 0.0,
                'stock_reservado' => 0.0,
                'stock_disponible' => 0.0,
                'stock_origen' => 'stock',
                'compuesto_sin_componentes' => false,
            ];
            $stockFisico = InventoryNumberFormatter::roundQuantity((float) ($stockSnapshot['stock_fisico'] ?? 0), $unit);
            $stockReservado = InventoryNumberFormatter::roundQuantity((float) ($stockSnapshot['stock_reservado'] ?? 0), $unit);
            $stockDisponible = InventoryNumberFormatter::roundQuantity((float) ($stockSnapshot['stock_disponible'] ?? 0), $unit);
            $stockMin = InventoryNumberFormatter::roundQuantity((float) ($row->stock_min ?? 0), $unit);
            $stockMax = $row->stock_max !== null
                ? InventoryNumberFormatter::roundQuantity((float) $row->stock_max, $unit)
                : null;
            $stockState = 'ok';
            $stockStateLabel = 'Disponible';
            if ($stockDisponible <= 0) {
                $stockState = 'agotado';
                $stockStateLabel = (bool) ($stockSnapshot['compuesto_sin_componentes'] ?? false)
                    ? 'Sin componentes'
                    : 'Sin stock';
            } elseif ($stockMin > 0 && $stockDisponible < $stockMin) {
                $stockState = 'bajo_minimo';
                $stockStateLabel = 'Bajo minimo';
            }
            $moneda = strtoupper(trim((string) $row->moneda)) === 'VEF' ? 'VES' : strtoupper(trim((string) $row->moneda));
            $tasaVes = isset($currencyRates[$moneda]) ? $currencyRates[$moneda] : null;
            $precioVes = null;
            if ($moneda === 'VES') {
                $precioVes = $precioBase;
                $tasaVes = 1.0;
            } elseif ($tasaVes !== null && (float) $tasaVes > 0) {
                $precioVes = round($precioBase * (float) $tasaVes, 2);
            }

            return [
                'id' => (int) $row->id,
                'sku' => trim((string) $row->sku),
                'nombre' => trim((string) $row->nombre),
                'descripcion' => $row->descripcion !== null && trim((string) $row->descripcion) !== ''
                    ? trim((string) $row->descripcion)
                    : null,
                'imagen_path' => $imagePath,
                'imagen_url' => asset($imagePath),
                'unidad' => $unit,
                'impuesto_id' => $row->impuesto_id !== null ? (int) $row->impuesto_id : null,
                'impuesto_nombre' => $row->impuesto_nombre !== null ? trim((string) $row->impuesto_nombre) : null,
                'impuesto_label' => $row->impuesto_nombre !== null
                    ? trim((string) $row->impuesto_nombre) . ' (' . number_format((float) $row->impuesto_porcentaje, 2, ',', '.') . '%)'
                    : 'Sin impuesto',
                'categoria_id' => $row->categoria_id !== null ? (int) $row->categoria_id : null,
                'categoria_nombre' => $row->categoria_nombre !== null ? trim((string) $row->categoria_nombre) : null,
                'tipo_producto' => $tipo,
                'tipo_label' => $tipo === 'compuesto' ? 'Compuesto' : 'Simple',
                'modo_composicion' => $modo,
                'modo_label' => $modo === 'descontar_componentes' ? 'Descontar componentes' : 'Stock propio',
                'moneda' => $moneda,
                'costo_base' => number_format($costoBase, 2, '.', ''),
                'costo_base_label' => number_format($costoBase, 2, ',', '.'),
                'margen_ganancia_pct' => number_format($margenGananciaPct, 4, '.', ''),
                'margen_ganancia_pct_label' => number_format($margenGananciaPct, 2, ',', '.'),
                'redondear_precio' => (bool) ($row->redondear_precio ?? false),
                'redondeo_precision' => number_format((float) ($row->redondeo_precision ?? 0.01), 2, '.', ''),
                'precio_base' => number_format($precioBase, 2, '.', ''),
                'precio_base_label' => number_format($precioBase, 2, ',', '.'),
                'tasa_ves' => $tasaVes !== null ? number_format((float) $tasaVes, 2, '.', '') : null,
                'tasa_ves_label' => $tasaVes !== null ? number_format((float) $tasaVes, 2, ',', '.') : null,
                'precio_ves' => $precioVes !== null ? number_format((float) $precioVes, 2, '.', '') : null,
                'precio_ves_label' => $precioVes !== null ? number_format((float) $precioVes, 2, ',', '.') : 'N/D',
                // Compatibilidad: stock_total refleja disponible para que el listado quede en vivo.
                'stock_total' => InventoryNumberFormatter::formatQuantity($stockDisponible, $unit),
                'stock_total_label' => InventoryNumberFormatter::labelQuantity($stockDisponible, $unit),
                'stock_disponible' => InventoryNumberFormatter::formatQuantity($stockDisponible, $unit),
                'stock_disponible_label' => InventoryNumberFormatter::labelQuantity($stockDisponible, $unit),
                'stock_fisico' => InventoryNumberFormatter::formatQuantity($stockFisico, $unit),
                'stock_fisico_label' => InventoryNumberFormatter::labelQuantity($stockFisico, $unit),
                'stock_reservado' => InventoryNumberFormatter::formatQuantity($stockReservado, $unit),
                'stock_reservado_label' => InventoryNumberFormatter::labelQuantity($stockReservado, $unit),
                'stock_estado' => $stockState,
                'stock_estado_label' => $stockStateLabel,
                'stock_origen' => trim((string) ($stockSnapshot['stock_origen'] ?? 'stock')),
                'compuesto_sin_componentes' => (bool) ($stockSnapshot['compuesto_sin_componentes'] ?? false),
                'stock_min' => InventoryNumberFormatter::formatQuantity($stockMin, $unit),
                'stock_min_label' => InventoryNumberFormatter::labelQuantity($stockMin, $unit),
                'stock_max' => $stockMax !== null ? InventoryNumberFormatter::formatQuantity($stockMax, $unit) : null,
                'stock_max_label' => $stockMax !== null ? InventoryNumberFormatter::labelQuantity($stockMax, $unit) : null,
                'componentes_total' => (int) ($row->componentes_total ?? 0),
                'listas_total' => (int) ($row->listas_total ?? 0),
                'activo' => (bool) $row->activo,
                'estado' => (bool) $row->activo ? 'Activo' : 'Inactivo',
                'creado_el' => $row->created_at ? date('d/m/Y h:i A', strtotime((string) $row->created_at)) : null,
                'actualizado_el' => $row->updated_at ? date('d/m/Y h:i A', strtotime((string) $row->updated_at)) : null,
            ];
        })->values();

        $totalStockSum = Schema::hasTable('stock')
            ? (float) DB::table('stock')->sum('cantidad')
            : 0.0;

        return response()->json([
            'rows' => $rows,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'filters' => [
                'q' => $search,
                'categoria_id' => $categoryFilter,
            ],
            'summary' => [
                'total_items' => (int) DB::table('productos')->count('id'),
                'total_stock' => round($totalStockSum, InventoryNumberFormatter::QUANTITY_DECIMALS),
                'total_stock_label' => InventoryNumberFormatter::labelGenericQuantity($totalStockSum),
            ],
        ]);
    }

    private function normalizeProductCategoryFilter(string $value): ?int
    {
        $normalized = (int) trim($value);

        return $normalized > 0 ? $normalized : null;
    }

    /**
     * @param  array<int, int>  $productIds
     * @return array<int, float>
     */
    private function resolveReservedTotalsForProducts(array $productIds): array
    {
        if ($productIds === [] || !Schema::hasTable('stock_reservas')) {
            return [];
        }

        $query = DB::table('stock_reservas as sr')
            ->where('sr.estado', '=', 'activa')
            ->whereIn('sr.producto_id', $productIds);

        if (Schema::hasColumn('stock_reservas', 'expires_at')) {
            $query->where(function ($builder): void {
                $builder
                    ->whereNotNull('sr.venta_id')
                    ->orWhereNull('sr.expires_at')
                    ->orWhere('sr.expires_at', '>', now());
            });
        }

        return $query
            ->selectRaw('sr.producto_id, SUM(sr.cantidad) as reservado')
            ->groupBy('sr.producto_id')
            ->pluck('reservado', 'sr.producto_id')
            ->map(static fn ($qty): float => round((float) $qty, InventoryNumberFormatter::QUANTITY_DECIMALS))
            ->all();
    }

    private function isComponentDrivenProduct($tipoProducto, $modoComposicion): bool
    {
        $tipo = Str::lower(trim((string) $tipoProducto));
        $modo = Str::lower(trim((string) $modoComposicion));
        if ($tipo !== 'compuesto') {
            return false;
        }

        return $modo === 'descontar_componentes' || $modo === 'stock_propio' || $modo === '';
    }

    /**
     * @param  array<int, int>  $productIds
     * @return array<int, array<string, mixed>>
     */
    private function resolveProductCompositionMap(array $productIds): array
    {
        $safeIds = collect($productIds)
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();
        if ($safeIds === []) {
            return [];
        }

        $products = DB::table('productos')
            ->whereIn('id', $safeIds)
            ->get(['id', 'nombre', 'unidad', 'tipo_producto', 'modo_composicion']);

        $composition = [];
        $componentDrivenIds = [];

        foreach ($products as $row) {
            $productId = (int) $row->id;
            $tipo = trim((string) ($row->tipo_producto ?? 'simple'));
            $modo = trim((string) ($row->modo_composicion ?? 'stock_propio'));
            $composition[$productId] = [
                'id' => $productId,
                'nombre' => trim((string) ($row->nombre ?? '')),
                'unidad' => $row->unidad !== null ? trim((string) $row->unidad) : null,
                'tipo_producto' => $tipo,
                'modo_composicion' => $modo,
                'componentes' => [],
            ];
            if ($this->isComponentDrivenProduct($tipo, $modo)) {
                $componentDrivenIds[] = $productId;
            }
        }

        if ($componentDrivenIds === []) {
            return $composition;
        }

        $componentRows = DB::table('producto_componentes')
            ->join('productos as componente', 'componente.id', '=', 'producto_componentes.producto_componente_id')
            ->whereIn('producto_padre_id', $componentDrivenIds)
            ->get([
                'producto_padre_id',
                'producto_componente_id',
                'cantidad',
                'merma_pct',
                'componente.unidad as componente_unidad',
            ]);

        foreach ($componentRows as $row) {
            $parentId = (int) $row->producto_padre_id;
            $componentId = (int) $row->producto_componente_id;
            if ($parentId <= 0 || $componentId <= 0 || !isset($composition[$parentId])) {
                continue;
            }

            $componentUnit = $row->componente_unidad !== null ? trim((string) $row->componente_unidad) : null;
            $baseQty = InventoryNumberFormatter::roundQuantity((float) ($row->cantidad ?? 0), $componentUnit);
            $mermaPct = round((float) ($row->merma_pct ?? 0), 2);
            $requiredPerUnit = InventoryNumberFormatter::roundQuantity($baseQty * (1 + ($mermaPct / 100)), $componentUnit);
            if ($requiredPerUnit <= 0) {
                continue;
            }

            $current = InventoryNumberFormatter::roundQuantity(
                (float) ($composition[$parentId]['componentes'][$componentId] ?? 0),
                $componentUnit
            );
            $composition[$parentId]['componentes'][$componentId] = InventoryNumberFormatter::roundQuantity(
                $current + $requiredPerUnit,
                $componentUnit
            );
        }

        return $composition;
    }

    /**
     * @param  array<int, int>  $productIds
     * @return array<int, array<string, mixed>>
     */
    private function resolveEffectiveStockForProducts(array $productIds): array
    {
        $safeIds = collect($productIds)
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();
        if ($safeIds === []) {
            return [];
        }

        $composition = $this->resolveProductCompositionMap($safeIds);
        $physicalIds = [];
        foreach ($safeIds as $productId) {
            $physicalIds[] = $productId;
            $meta = $composition[$productId] ?? null;
            if (!$this->isComponentDrivenProduct($meta['tipo_producto'] ?? null, $meta['modo_composicion'] ?? null)) {
                continue;
            }
            foreach ((array) ($meta['componentes'] ?? []) as $componentProductId => $requiredQty) {
                $componentId = (int) $componentProductId;
                if ($componentId <= 0 || (float) $requiredQty <= 0) {
                    continue;
                }
                $physicalIds[] = $componentId;
            }
        }
        $physicalIds = collect($physicalIds)
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $stockTotals = DB::table('stock')
            ->whereIn('producto_id', $physicalIds)
            ->selectRaw('producto_id, SUM(cantidad) as stock_total')
            ->groupBy('producto_id')
            ->pluck('stock_total', 'producto_id');
        $reservedTotals = $this->resolveReservedTotalsForProducts($physicalIds);

        $result = [];
        foreach ($safeIds as $productId) {
            $meta = $composition[$productId] ?? null;
            $isComponentDriven = $this->isComponentDrivenProduct(
                $meta['tipo_producto'] ?? null,
                $meta['modo_composicion'] ?? null
            );

            if (!$isComponentDriven) {
                $unit = $meta['unidad'] ?? null;
                $stockFisico = InventoryNumberFormatter::roundQuantity((float) ($stockTotals[$productId] ?? 0), $unit);
                $stockReserved = InventoryNumberFormatter::roundQuantity((float) ($reservedTotals[$productId] ?? 0), $unit);
                $stockAvailable = InventoryNumberFormatter::roundQuantity(max(0, $stockFisico - $stockReserved), $unit);
                $result[$productId] = [
                    'stock_total' => $stockAvailable,
                    'stock_fisico' => $stockFisico,
                    'stock_reservado' => $stockReserved,
                    'stock_disponible' => $stockAvailable,
                    'stock_origen' => 'stock',
                    'componentes_total' => 0,
                    'compuesto_sin_componentes' => false,
                ];
                continue;
            }

            $components = (array) ($meta['componentes'] ?? []);
            if ($components === []) {
                $result[$productId] = [
                    'stock_total' => 0.0,
                    'stock_fisico' => 0.0,
                    'stock_reservado' => 0.0,
                    'stock_disponible' => 0.0,
                    'stock_origen' => 'componentes',
                    'componentes_total' => 0,
                    'compuesto_sin_componentes' => true,
                ];
                continue;
            }

            $maxUnitsByStockTotal = null;
            $maxUnitsByStockAvailable = null;
            $parentUnit = $meta['unidad'] ?? null;
            foreach ($components as $componentProductId => $requiredPerUnitRaw) {
                $componentId = (int) $componentProductId;
                $requiredPerUnit = round((float) $requiredPerUnitRaw, InventoryNumberFormatter::QUANTITY_DECIMALS);
                if ($componentId <= 0 || $requiredPerUnit <= 0) {
                    continue;
                }

                $componentStockTotal = round((float) ($stockTotals[$componentId] ?? 0), InventoryNumberFormatter::QUANTITY_DECIMALS);
                $componentStockReserved = round((float) ($reservedTotals[$componentId] ?? 0), InventoryNumberFormatter::QUANTITY_DECIMALS);
                $componentStockAvailable = round(max(0, $componentStockTotal - $componentStockReserved), InventoryNumberFormatter::QUANTITY_DECIMALS);

                $unitsByTotal = InventoryNumberFormatter::normalizeDerivedQuantity(max(0, $componentStockTotal / $requiredPerUnit), $parentUnit);
                $unitsByAvailable = InventoryNumberFormatter::normalizeDerivedQuantity(max(0, $componentStockAvailable / $requiredPerUnit), $parentUnit);

                $maxUnitsByStockTotal = $maxUnitsByStockTotal === null
                    ? $unitsByTotal
                    : min($maxUnitsByStockTotal, $unitsByTotal);
                $maxUnitsByStockAvailable = $maxUnitsByStockAvailable === null
                    ? $unitsByAvailable
                    : min($maxUnitsByStockAvailable, $unitsByAvailable);
            }

            $stockFisico = InventoryNumberFormatter::normalizeDerivedQuantity(max(0, (float) ($maxUnitsByStockTotal ?? 0)), $parentUnit);
            $stockAvailable = InventoryNumberFormatter::normalizeDerivedQuantity(max(0, (float) ($maxUnitsByStockAvailable ?? 0)), $parentUnit);
            $stockReserved = InventoryNumberFormatter::roundQuantity(max(0, $stockFisico - $stockAvailable), $parentUnit);

            $result[$productId] = [
                'stock_total' => $stockAvailable,
                'stock_fisico' => $stockFisico,
                'stock_reservado' => $stockReserved,
                'stock_disponible' => $stockAvailable,
                'stock_origen' => 'componentes',
                'componentes_total' => count($components),
                'compuesto_sin_componentes' => false,
            ];
        }

        return $result;
    }

    public function options(Request $request): JsonResponse
    {
        $excludeId = max(0, (int) $request->integer('exclude_id', 0));

        $categorias = DB::table('producto_categorias')
            ->select(['id', 'nombre', 'activo'])
            ->orderByDesc('activo')
            ->orderBy('nombre')
            ->get()
            ->map(static fn ($row): array => [
                'id' => (int) $row->id,
                'nombre' => trim((string) $row->nombre),
                'activo' => (bool) $row->activo,
            ])->values();

        $impuestos = DB::table('impuestos')
            ->select(['id', 'nombre', 'porcentaje', 'tipo', 'activo'])
            ->orderByDesc('activo')
            ->orderBy('nombre')
            ->get()
            ->map(static fn ($row): array => [
                'id' => (int) $row->id,
                'nombre' => trim((string) $row->nombre),
                'porcentaje' => number_format((float) $row->porcentaje, 2, '.', ''),
                'tipo' => trim((string) $row->tipo),
                'activo' => (bool) $row->activo,
                'label' => trim((string) $row->nombre) . ' (' . number_format((float) $row->porcentaje, 2, ',', '.') . '%)',
            ])->values();

        $listas = DB::table('listas_precios')
            ->select(['id', 'nombre', 'moneda', 'activo'])
            ->orderByDesc('activo')
            ->orderBy('nombre')
            ->get()
            ->map(static function ($row): array {
                $currency = strtoupper(trim((string) $row->moneda)) === 'VEF'
                    ? 'VES'
                    : strtoupper(trim((string) $row->moneda));

                return [
                    'id' => (int) $row->id,
                    'nombre' => trim((string) $row->nombre),
                    'moneda' => $currency,
                    'activo' => (bool) $row->activo,
                    'label' => trim((string) $row->nombre) . ' (' . $currency . ')',
                ];
            })->values();

        $componentes = DB::table('productos as p')
            ->leftJoin('producto_categorias as c', 'c.id', '=', 'p.categoria_id')
            ->select(['p.id', 'p.sku', 'p.nombre', 'p.unidad', 'p.activo', 'c.nombre as categoria'])
            ->where('p.tipo_producto', '=', 'simple')
            ->when($excludeId > 0, static fn ($builder) => $builder->where('p.id', '<>', $excludeId))
            ->orderBy('p.nombre')
            ->get()
            ->map(static fn ($row): array => [
                'id' => (int) $row->id,
                'sku' => trim((string) $row->sku),
                'nombre' => trim((string) $row->nombre),
                'unidad' => $row->unidad !== null && trim((string) $row->unidad) !== '' ? trim((string) $row->unidad) : null,
                'categoria' => $row->categoria !== null && trim((string) $row->categoria) !== '' ? trim((string) $row->categoria) : null,
                'activo' => (bool) $row->activo,
                'label' => trim((string) $row->sku) . ' | ' . trim((string) $row->nombre),
            ])->values();

        $proveedores = DB::table('proveedores')
            ->select(['id', 'rif', 'razon_social', 'email', 'telefono', 'activo'])
            ->orderByDesc('activo')
            ->orderBy('razon_social')
            ->get()
            ->map(static function ($row): array {
                $rif = trim((string) ($row->rif ?? ''));
                $razon = trim((string) ($row->razon_social ?? ''));
                return [
                    'id' => (int) $row->id,
                    'rif' => $rif,
                    'razon_social' => $razon,
                    'email' => $row->email !== null ? trim((string) $row->email) : null,
                    'telefono' => $row->telefono !== null ? trim((string) $row->telefono) : null,
                    'activo' => (bool) $row->activo,
                    'label' => ($rif !== '' ? $rif . ' | ' : '') . $razon,
                ];
            })->values();

        $availableCurrencies = $this->availablePricingCurrencies();
        $monedas = collect($availableCurrencies)->map(static fn (string $currency): array => [
            'codigo' => $currency,
            'label' => $currency,
        ])->values();
        $unidadesProducto = collect(ProductUnitCatalog::all())
            ->map(static fn (array $row): array => [
                'code' => $row['code'],
                'label' => $row['label'],
                'allow_decimal' => (bool) $row['allow_decimal'],
            ])
            ->values();

        $tasasVes = [];
        foreach ($availableCurrencies as $currency) {
            $rate = $this->resolveRateToVes($currency);
            $tasasVes[$currency] = $rate !== null ? number_format($rate, 2, '.', '') : null;
        }

        return response()->json([
            'categorias' => $categorias,
            'impuestos' => $impuestos,
            'listas' => $listas,
            'componentes' => $componentes,
            'proveedores' => $proveedores,
            'monedas' => $monedas,
            'unidades_producto' => $unidadesProducto,
            'tasas_ves' => $tasasVes,
        ]);
    }

    public function show(Producto $producto): JsonResponse
    {
        $row = DB::table('productos as p')
            ->leftJoin('producto_categorias as c', 'c.id', '=', 'p.categoria_id')
            ->leftJoin('impuestos as i', 'i.id', '=', 'p.impuesto_id')
            ->where('p.id', '=', $producto->id)
            ->first([
                'p.id',
                'p.sku',
                'p.nombre',
                'p.descripcion',
                'p.imagen',
                'p.unidad',
                'p.impuesto_id',
                'i.nombre as impuesto_nombre',
                'i.porcentaje as impuesto_porcentaje',
                'p.categoria_id',
                'c.nombre as categoria_nombre',
                'p.tipo_producto',
                'p.modo_composicion',
                'p.moneda',
                'p.costo_base',
                'p.margen_ganancia_pct',
                'p.redondear_precio',
                'p.redondeo_precision',
                'p.precio_base',
                'p.stock_min',
                'p.stock_max',
                'p.activo',
                'p.created_at',
                'p.updated_at',
            ]);

        if ($row === null) {
            abort(404);
        }

        $componentes = DB::table('producto_componentes as pc')
            ->join('productos as p', 'p.id', '=', 'pc.producto_componente_id')
            ->where('pc.producto_padre_id', '=', $producto->id)
            ->orderBy('p.nombre')
            ->get([
                'pc.id',
                'pc.producto_componente_id',
                'pc.cantidad',
                'pc.merma_pct',
                'p.sku as componente_sku',
                'p.nombre as componente_nombre',
                'p.unidad as componente_unidad',
            ])
            ->map(static fn ($item): array => [
                'id' => (int) $item->id,
                'producto_componente_id' => (int) $item->producto_componente_id,
                'cantidad' => InventoryNumberFormatter::formatQuantity((float) $item->cantidad, $item->componente_unidad ?? null),
                'merma_pct' => number_format((float) $item->merma_pct, 2, '.', ''),
                'componente_sku' => trim((string) $item->componente_sku),
                'componente_nombre' => trim((string) $item->componente_nombre),
                'componente_unidad' => $item->componente_unidad !== null ? trim((string) $item->componente_unidad) : null,
            ])->values();

        $precios = DB::table('lista_precios_items as lpi')
            ->join('listas_precios as lp', 'lp.id', '=', 'lpi.lista_id')
            ->where('lpi.producto_id', '=', $producto->id)
            ->orderBy('lp.nombre')
            ->get([
                'lpi.lista_id',
                'lp.nombre as lista_nombre',
                'lp.moneda as lista_moneda',
                'lpi.precio',
            ])
            ->map(static fn ($item): array => [
                'lista_id' => (int) $item->lista_id,
                'lista_nombre' => trim((string) $item->lista_nombre),
                'lista_moneda' => strtoupper(trim((string) $item->lista_moneda)),
                'precio' => number_format((float) $item->precio, 2, '.', ''),
            ])->values();

        $proveedores = [];
        if (Schema::hasTable('producto_proveedores')) {
            $proveedores = DB::table('producto_proveedores as pp')
                ->join('proveedores as pv', 'pv.id', '=', 'pp.proveedor_id')
                ->where('pp.producto_id', '=', $producto->id)
                ->orderByDesc('pp.es_principal')
                ->orderByDesc('pp.activo')
                ->orderBy('pv.razon_social')
                ->get([
                    'pp.proveedor_id',
                    'pp.codigo_proveedor',
                    'pp.costo_referencia',
                    'pp.moneda',
                    'pp.plazo_entrega_dias',
                    'pp.es_principal',
                    'pp.activo',
                    'pv.rif as proveedor_rif',
                    'pv.razon_social as proveedor_razon_social',
                    'pv.email as proveedor_email',
                    'pv.telefono as proveedor_telefono',
                ])
                ->map(static fn ($item): array => [
                    'proveedor_id' => (int) $item->proveedor_id,
                    'codigo_proveedor' => $item->codigo_proveedor !== null ? trim((string) $item->codigo_proveedor) : null,
                    'costo_referencia' => number_format((float) ($item->costo_referencia ?? 0), 2, '.', ''),
                    'moneda' => strtoupper(trim((string) ($item->moneda ?? 'USD'))),
                    'plazo_entrega_dias' => $item->plazo_entrega_dias !== null ? (int) $item->plazo_entrega_dias : null,
                    'es_principal' => (bool) $item->es_principal,
                    'activo' => (bool) $item->activo,
                    'proveedor_rif' => trim((string) ($item->proveedor_rif ?? '')),
                    'proveedor_razon_social' => trim((string) ($item->proveedor_razon_social ?? '')),
                    'proveedor_email' => $item->proveedor_email !== null ? trim((string) $item->proveedor_email) : null,
                    'proveedor_telefono' => $item->proveedor_telefono !== null ? trim((string) $item->proveedor_telefono) : null,
                ])->values()->all();
        }

        return response()->json([
            'data' => [
                'id' => (int) $row->id,
                'sku' => trim((string) $row->sku),
                'nombre' => trim((string) $row->nombre),
                'descripcion' => $row->descripcion !== null && trim((string) $row->descripcion) !== '' ? trim((string) $row->descripcion) : null,
                'imagen_path' => $this->resolveImagePath($row->imagen ?? null),
                'imagen_url' => asset($this->resolveImagePath($row->imagen ?? null)),
                'unidad' => $row->unidad !== null && trim((string) $row->unidad) !== '' ? trim((string) $row->unidad) : null,
                'impuesto_id' => $row->impuesto_id !== null ? (int) $row->impuesto_id : null,
                'impuesto_nombre' => $row->impuesto_nombre !== null ? trim((string) $row->impuesto_nombre) : null,
                'impuesto_porcentaje' => $row->impuesto_porcentaje !== null ? number_format((float) $row->impuesto_porcentaje, 2, '.', '') : '0.00',
                'categoria_id' => $row->categoria_id !== null ? (int) $row->categoria_id : null,
                'categoria_nombre' => $row->categoria_nombre !== null ? trim((string) $row->categoria_nombre) : null,
                'tipo_producto' => trim((string) $row->tipo_producto),
                'modo_composicion' => trim((string) $row->modo_composicion),
                'moneda' => strtoupper(trim((string) $row->moneda)),
                'costo_base' => number_format((float) ($row->costo_base ?? 0), 2, '.', ''),
                'margen_ganancia_pct' => number_format((float) ($row->margen_ganancia_pct ?? 0), 4, '.', ''),
                'redondear_precio' => (bool) ($row->redondear_precio ?? false),
                'redondeo_precision' => number_format((float) ($row->redondeo_precision ?? 0.01), 2, '.', ''),
                'precio_base' => number_format((float) $row->precio_base, 2, '.', ''),
                'stock_min' => InventoryNumberFormatter::formatQuantity((float) ($row->stock_min ?? 0), $row->unidad ?? null),
                'stock_max' => $row->stock_max !== null
                    ? InventoryNumberFormatter::formatQuantity((float) $row->stock_max, $row->unidad ?? null)
                    : null,
                'activo' => (bool) $row->activo,
                'componentes' => $componentes,
                'precios' => $precios,
                'proveedores' => $proveedores,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $payload = $this->validatePayload($request);
        $pricing = $this->calculatePricing($payload);
        $payload['precio_base'] = $pricing['precio_final'];
        $storedImagePath = null;
        $imagePath = self::DEFAULT_IMAGE;

        if ($request->hasFile('imagen')) {
            /** @var UploadedFile $image */
            $image = $request->file('imagen');
            $storedImagePath = $this->storeImage($image);
            $imagePath = $storedImagePath;
        }

        try {
            DB::beginTransaction();

            $producto = Producto::query()->create([
                'sku' => $payload['sku'],
                'nombre' => $payload['nombre'],
                'descripcion' => $payload['descripcion'],
                'imagen' => $imagePath,
                'unidad' => $payload['unidad'],
                'impuesto_id' => $payload['impuesto_id'],
                'categoria_id' => $payload['categoria_id'],
                'tipo_producto' => $payload['tipo_producto'],
                'modo_composicion' => $payload['modo_composicion'],
                'moneda' => $payload['moneda'],
                'costo_base' => $payload['costo_base'],
                'margen_ganancia_pct' => $payload['margen_ganancia_pct'],
                'redondear_precio' => $payload['redondear_precio'],
                'redondeo_precision' => $payload['redondeo_precision'],
                'precio_base' => $payload['precio_base'],
                'stock_min' => $payload['stock_min'],
                'stock_max' => $payload['stock_max'],
                'activo' => $payload['activo'],
            ]);

            $this->syncComponentes((int) $producto->id, $payload['tipo_producto'], $payload['modo_composicion'], $payload['componentes']);
            $this->syncPrecios((int) $producto->id, $payload['precios']);
            $this->syncProveedores((int) $producto->id, $payload['proveedores']);

            $this->writeAudit(
                $request,
                'insert',
                (int) $producto->id,
                null,
                $this->snapshotProducto((int) $producto->id),
                'Creacion de producto'
            );

            DB::commit();
        } catch (\Throwable $exception) {
            DB::rollBack();

            if ($storedImagePath !== null) {
                $this->deleteImageIfCustom($storedImagePath);
            }

            if ($exception instanceof ValidationException) {
                throw $exception;
            }

            if ($exception instanceof QueryException) {
                return response()->json([
                    'ok' => false,
                    'message' => $this->databaseErrorMessage($exception, 'No se pudo crear el producto.'),
                ], 422);
            }

            return response()->json([
                'ok' => false,
                'message' => 'No se pudo crear el producto en este momento.',
            ], 500);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Producto creado correctamente.',
            'pricing' => [
                'precio_final' => number_format((float) $payload['precio_base'], 2, '.', ''),
                'moneda' => $payload['moneda'],
                'impuesto_pct' => number_format((float) $pricing['impuesto_pct'], 2, '.', ''),
            ],
        ], 201);
    }

    public function update(Request $request, Producto $producto): JsonResponse
    {
        $payload = $this->validatePayload($request, $producto);
        $pricing = $this->calculatePricing($payload);
        $payload['precio_base'] = $pricing['precio_final'];
        $oldSnapshot = $this->snapshotProducto((int) $producto->id);
        $oldImage = $this->resolveImagePath($producto->imagen);

        $storedImagePath = null;
        $newImage = $oldImage;
        $forceDefaultImage = (bool) ($payload['usar_imagen_default'] ?? false);

        if ($request->hasFile('imagen')) {
            /** @var UploadedFile $image */
            $image = $request->file('imagen');
            $storedImagePath = $this->storeImage($image);
            $newImage = $storedImagePath;
        } elseif ($forceDefaultImage) {
            $newImage = self::DEFAULT_IMAGE;
        }

        try {
            DB::beginTransaction();

            $producto->fill([
                'sku' => $payload['sku'],
                'nombre' => $payload['nombre'],
                'descripcion' => $payload['descripcion'],
                'imagen' => $newImage,
                'unidad' => $payload['unidad'],
                'impuesto_id' => $payload['impuesto_id'],
                'categoria_id' => $payload['categoria_id'],
                'tipo_producto' => $payload['tipo_producto'],
                'modo_composicion' => $payload['modo_composicion'],
                'moneda' => $payload['moneda'],
                'costo_base' => $payload['costo_base'],
                'margen_ganancia_pct' => $payload['margen_ganancia_pct'],
                'redondear_precio' => $payload['redondear_precio'],
                'redondeo_precision' => $payload['redondeo_precision'],
                'precio_base' => $payload['precio_base'],
                'stock_min' => $payload['stock_min'],
                'stock_max' => $payload['stock_max'],
                'activo' => $payload['activo'],
            ])->save();

            $this->syncComponentes((int) $producto->id, $payload['tipo_producto'], $payload['modo_composicion'], $payload['componentes']);
            $this->syncPrecios((int) $producto->id, $payload['precios']);
            $this->syncProveedores((int) $producto->id, $payload['proveedores']);

            $newSnapshot = $this->snapshotProducto((int) $producto->id);
            $this->writeAudit(
                $request,
                'update',
                (int) $producto->id,
                $oldSnapshot,
                $newSnapshot,
                'Actualizacion de producto'
            );

            DB::commit();
        } catch (\Throwable $exception) {
            DB::rollBack();

            if ($storedImagePath !== null) {
                $this->deleteImageIfCustom($storedImagePath);
            }

            if ($exception instanceof ValidationException) {
                throw $exception;
            }

            if ($exception instanceof QueryException) {
                return response()->json([
                    'ok' => false,
                    'message' => $this->databaseErrorMessage($exception, 'No se pudo actualizar el producto.'),
                ], 422);
            }

            return response()->json([
                'ok' => false,
                'message' => 'No se pudo actualizar el producto en este momento.',
            ], 500);
        }

        if (($storedImagePath !== null || $forceDefaultImage) && $oldImage !== $newImage) {
            $this->deleteImageIfCustom($oldImage);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Producto actualizado correctamente.',
            'pricing' => [
                'precio_final' => number_format((float) $payload['precio_base'], 2, '.', ''),
                'moneda' => $payload['moneda'],
                'impuesto_pct' => number_format((float) $pricing['impuesto_pct'], 2, '.', ''),
            ],
        ]);
    }

    public function destroy(Request $request, Producto $producto): JsonResponse
    {
        $blockingRelations = $this->resolveBlockingDeleteRelations((int) $producto->id);
        if ($blockingRelations !== []) {
            return response()->json([
                'ok' => false,
                'message' => 'No se puede eliminar porque el producto tiene relaciones activas que afectarian la integridad de los datos.',
                'relations' => $blockingRelations,
                'can_deactivate' => (bool) $producto->activo,
            ], 409);
        }

        $oldSnapshot = $this->snapshotProducto((int) $producto->id);
        $oldImage = $this->resolveImagePath($producto->imagen);

        try {
            DB::beginTransaction();

            DB::table('lista_precios_items')->where('producto_id', '=', $producto->id)->delete();
            DB::table('producto_componentes')->where('producto_padre_id', '=', $producto->id)->delete();
            if (Schema::hasTable('producto_proveedores')) {
                DB::table('producto_proveedores')->where('producto_id', '=', $producto->id)->delete();
            }
            $producto->delete();

            $this->writeAudit(
                $request,
                'delete',
                (int) $producto->id,
                $oldSnapshot,
                null,
                'Eliminacion de producto'
            );

            DB::commit();
        } catch (QueryException $exception) {
            DB::rollBack();

            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se puede eliminar el producto porque tiene registros asociados.'),
            ], 409);
        } catch (\Throwable $exception) {
            DB::rollBack();

            return response()->json([
                'ok' => false,
                'message' => 'No se pudo eliminar el producto en este momento.',
            ], 500);
        }

        $this->deleteImageIfCustom($oldImage);

        return response()->json([
            'ok' => true,
            'message' => 'Producto eliminado correctamente.',
        ]);
    }

    public function deactivate(Request $request, Producto $producto): JsonResponse
    {
        if (! $producto->activo) {
            return response()->json([
                'ok' => true,
                'message' => 'El producto ya estaba desactivado.',
            ]);
        }

        $oldSnapshot = $this->snapshotProducto((int) $producto->id);

        try {
            DB::beginTransaction();

            $producto->forceFill([
                'activo' => false,
            ])->save();

            $this->writeAudit(
                $request,
                'update',
                (int) $producto->id,
                $oldSnapshot,
                $this->snapshotProducto((int) $producto->id),
                'Desactivacion de producto por bloqueo de eliminacion'
            );

            DB::commit();
        } catch (\Throwable $exception) {
            DB::rollBack();

            return response()->json([
                'ok' => false,
                'message' => 'No se pudo desactivar el producto en este momento.',
            ], 500);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Producto desactivado correctamente.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request, ?Producto $current = null): array
    {
        $skuRule = Rule::unique('productos', 'sku');
        if ($current !== null) {
            $skuRule = $skuRule->ignore($current->id);
        }

        $payload = $request->validate([
            'sku' => ['required', 'string', 'max:60', $skuRule],
            'nombre' => ['required', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'imagen' => ['nullable', 'file', 'max:2048', 'mimetypes:image/png,image/jpeg,image/webp,image/svg+xml,image/gif'],
            'usar_imagen_default' => ['nullable', 'boolean'],
            'unidad' => ['nullable', 'string', 'max:30'],
            'impuesto_id' => ['nullable', 'integer', 'exists:impuestos,id'],
            'categoria_id' => ['nullable', 'integer', 'exists:producto_categorias,id'],
            'tipo_producto' => ['required', Rule::in(['simple', 'compuesto'])],
            'modo_composicion' => ['required', Rule::in(['stock_propio', 'descontar_componentes'])],
            'moneda' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9._-]{2,10}$/'],
            'costo_base' => ['required', 'numeric', 'gte:0'],
            'margen_ganancia_pct' => ['required', 'numeric', 'gte:0', 'lte:10000'],
            'redondear_precio' => ['nullable', 'boolean'],
            'redondeo_precision' => ['nullable', 'string', Rule::in(['0.01', '0.05', '0.10', '0.50', '1.00'])],
            'precio_base' => ['nullable', 'numeric', 'gte:0'],
            'stock_min' => ['nullable', 'numeric', 'gte:0'],
            'stock_max' => ['nullable', 'numeric', 'gte:stock_min'],
            'activo' => ['nullable', 'boolean'],
            'componentes' => ['nullable', 'array'],
            'componentes.*.producto_componente_id' => ['nullable', 'integer', 'exists:productos,id'],
            'componentes.*.cantidad' => ['nullable', 'numeric', 'gt:0'],
            'componentes.*.merma_pct' => ['nullable', 'numeric', 'between:0,100'],
            'precios' => ['nullable', 'array'],
            'precios.*.lista_id' => ['nullable', 'integer', 'exists:listas_precios,id'],
            'precios.*.precio' => ['nullable', 'numeric', 'gte:0'],
            'proveedores' => ['nullable', 'array'],
            'proveedores.*.proveedor_id' => ['nullable', 'integer', 'exists:proveedores,id'],
            'proveedores.*.codigo_proveedor' => ['nullable', 'string', 'max:80'],
            'proveedores.*.costo_referencia' => ['nullable', 'numeric', 'gte:0'],
            'proveedores.*.moneda' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z0-9._-]{2,10}$/'],
            'proveedores.*.plazo_entrega_dias' => ['nullable', 'integer', 'gte:0', 'lte:3650'],
            'proveedores.*.es_principal' => ['nullable', 'boolean'],
            'proveedores.*.activo' => ['nullable', 'boolean'],
        ], [
            'sku.required' => 'El codigo SKU es obligatorio.',
            'sku.unique' => 'Ya existe un producto con ese SKU.',
            'nombre.required' => 'El nombre del producto es obligatorio.',
            'imagen.max' => 'La imagen no debe superar 2 MB.',
            'imagen.mimetypes' => 'La imagen debe ser PNG, JPG, WEBP, SVG o GIF.',
            'tipo_producto.required' => 'Debes seleccionar el tipo de producto.',
            'modo_composicion.required' => 'Debes seleccionar el modo de composicion.',
            'moneda.required' => 'La moneda es obligatoria.',
            'moneda.regex' => 'La moneda tiene formato invalido.',
            'costo_base.required' => 'El costo base es obligatorio.',
            'costo_base.numeric' => 'El costo base debe ser numerico.',
            'costo_base.gte' => 'El costo base no puede ser negativo.',
            'margen_ganancia_pct.required' => 'El margen de ganancia es obligatorio.',
            'margen_ganancia_pct.numeric' => 'El margen de ganancia debe ser numerico.',
            'margen_ganancia_pct.gte' => 'El margen de ganancia no puede ser negativo.',
            'margen_ganancia_pct.lte' => 'El margen de ganancia excede el limite permitido.',
            'redondeo_precision.in' => 'La precision de redondeo seleccionada no es valida.',
            'precio_base.required' => 'El precio base es obligatorio.',
            'precio_base.numeric' => 'El precio base debe ser numerico.',
            'precio_base.gte' => 'El precio base no puede ser negativo.',
            'stock_min.gte' => 'El stock minimo no puede ser negativo.',
            'stock_max.gte' => 'El stock maximo debe ser mayor o igual al stock minimo.',
            'componentes.*.producto_componente_id.exists' => 'Uno de los componentes no existe.',
            'componentes.*.cantidad.gt' => 'La cantidad de componente debe ser mayor que cero.',
            'componentes.*.merma_pct.between' => 'La merma debe estar entre 0 y 100.',
            'precios.*.lista_id.exists' => 'Una de las listas de precio no existe.',
            'precios.*.precio.gte' => 'El precio por lista no puede ser negativo.',
            'proveedores.*.proveedor_id.exists' => 'Uno de los proveedores seleccionados no existe.',
            'proveedores.*.codigo_proveedor.max' => 'El codigo del proveedor no puede superar 80 caracteres.',
            'proveedores.*.costo_referencia.gte' => 'El costo referencial del proveedor no puede ser negativo.',
            'proveedores.*.moneda.regex' => 'La moneda del proveedor tiene formato invalido.',
            'proveedores.*.plazo_entrega_dias.gte' => 'El plazo de entrega no puede ser negativo.',
            'proveedores.*.plazo_entrega_dias.lte' => 'El plazo de entrega excede el limite permitido.',
        ]);

        $payload['sku'] = trim((string) $payload['sku']);
        $payload['nombre'] = trim((string) $payload['nombre']);
        $payload['descripcion'] = isset($payload['descripcion']) && trim((string) $payload['descripcion']) !== ''
            ? trim((string) $payload['descripcion'])
            : null;
        $payload['unidad'] = ProductUnitCatalog::normalize(isset($payload['unidad']) ? (string) $payload['unidad'] : null)
            ?? ProductUnitCatalog::defaultCode();
        $payload['impuesto_id'] = isset($payload['impuesto_id']) && (int) $payload['impuesto_id'] > 0
            ? (int) $payload['impuesto_id']
            : null;
        $payload['categoria_id'] = isset($payload['categoria_id']) && (int) $payload['categoria_id'] > 0
            ? (int) $payload['categoria_id']
            : null;
        $payload['tipo_producto'] = trim((string) $payload['tipo_producto']);
        $payload['modo_composicion'] = trim((string) $payload['modo_composicion']);
        if ($payload['tipo_producto'] === 'simple') {
            $payload['modo_composicion'] = 'stock_propio';
        } elseif ($payload['tipo_producto'] === 'compuesto') {
            $payload['modo_composicion'] = 'descontar_componentes';
        }
        $payload['moneda'] = strtoupper(trim((string) $payload['moneda']));
        if ($payload['moneda'] === 'VEF') {
            $payload['moneda'] = 'VES';
        }
        if (!in_array($payload['moneda'], $this->availablePricingCurrencies(), true)) {
            throw ValidationException::withMessages([
                'moneda' => 'La moneda seleccionada no esta habilitada para calcular precios.',
            ]);
        }
        $payload['costo_base'] = round((float) $payload['costo_base'], 2);
        $payload['margen_ganancia_pct'] = round((float) $payload['margen_ganancia_pct'], 4);
        $payload['redondear_precio'] = (bool) ($payload['redondear_precio'] ?? false);
        $precisionRaw = isset($payload['redondeo_precision']) && trim((string) $payload['redondeo_precision']) !== ''
            ? trim((string) $payload['redondeo_precision'])
            : '0.01';
        $payload['redondeo_precision'] = round((float) str_replace(',', '.', $precisionRaw), 2);
        if (!in_array($payload['redondeo_precision'], self::ROUNDING_STEPS, true)) {
            $payload['redondeo_precision'] = 0.01;
        }
        $payload['precio_base'] = isset($payload['precio_base']) ? round((float) $payload['precio_base'], 2) : 0.0;
        InventoryNumberFormatter::ensureQuantityMatchesUnit(
            $payload['stock_min'] ?? null,
            $payload['unidad'],
            'stock_min',
            'El stock minimo debe ser entero para la unidad seleccionada.'
        );
        if (isset($payload['stock_max']) && $payload['stock_max'] !== '' && $payload['stock_max'] !== null) {
            InventoryNumberFormatter::ensureQuantityMatchesUnit(
                $payload['stock_max'],
                $payload['unidad'],
                'stock_max',
                'El stock maximo debe ser entero para la unidad seleccionada.'
            );
        }
        $payload['stock_min'] = isset($payload['stock_min'])
            ? InventoryNumberFormatter::roundQuantity((float) $payload['stock_min'], $payload['unidad'])
            : 0.0;
        $payload['stock_max'] = isset($payload['stock_max']) && $payload['stock_max'] !== ''
            ? InventoryNumberFormatter::roundQuantity((float) $payload['stock_max'], $payload['unidad'])
            : null;
        $payload['activo'] = (bool) ($payload['activo'] ?? true);
        $payload['usar_imagen_default'] = (bool) ($payload['usar_imagen_default'] ?? false);

        $selfId = $current !== null ? (int) $current->id : null;
        $payload['componentes'] = $this->normalizeComponentes($payload['componentes'] ?? [], $selfId);
        $payload['precios'] = $this->normalizePrecios($payload['precios'] ?? []);
        $payload['proveedores'] = $this->normalizeProveedores($payload['proveedores'] ?? []);

        if (
            $payload['tipo_producto'] === 'compuesto'
            && $payload['modo_composicion'] === 'descontar_componentes'
            && $payload['componentes'] === []
        ) {
            throw ValidationException::withMessages([
                'componentes' => 'Debes agregar al menos un componente para productos compuestos con descuento de componentes.',
            ]);
        }

        return $payload;
    }

    /**
     * @param  mixed  $rawRows
     * @return array<int, array<string, mixed>>
     */
    private function normalizeComponentes($rawRows, ?int $selfId = null): array
    {
        $rows = is_array($rawRows) ? $rawRows : [];
        $normalized = [];
        $seen = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $componenteId = (int) ($row['producto_componente_id'] ?? 0);
            $cantidadRaw = $row['cantidad'] ?? null;
            $mermaRaw = $row['merma_pct'] ?? null;
            $hasAnyValue = $componenteId > 0 || ($cantidadRaw !== null && trim((string) $cantidadRaw) !== '');

            if (! $hasAnyValue) {
                continue;
            }

            if ($componenteId <= 0) {
                throw ValidationException::withMessages([
                    'componentes' => 'Debes seleccionar un producto componente valido.',
                ]);
            }

            if ($selfId !== null && $componenteId === $selfId) {
                throw ValidationException::withMessages([
                    'componentes' => 'Un producto no puede ser componente de si mismo.',
                ]);
            }

            $cantidad = (float) ($cantidadRaw ?? 0);
            if ($cantidad <= 0) {
                throw ValidationException::withMessages([
                    'componentes' => 'La cantidad del componente debe ser mayor que cero.',
                ]);
            }

            $merma = $mermaRaw !== null && trim((string) $mermaRaw) !== '' ? (float) $mermaRaw : 0.0;
            if ($merma < 0 || $merma > 100) {
                throw ValidationException::withMessages([
                    'componentes' => 'La merma del componente debe estar entre 0 y 100.',
                ]);
            }

            if (isset($seen[$componenteId])) {
                throw ValidationException::withMessages([
                    'componentes' => 'No puedes repetir el mismo componente dentro del producto.',
                ]);
            }
            $seen[$componenteId] = true;

            $normalized[] = [
                'producto_componente_id' => $componenteId,
                'cantidad' => (float) $cantidad,
                'merma_pct' => round($merma, 2),
            ];
        }

        if ($normalized === []) {
            return [];
        }

        $products = DB::table('productos')
            ->whereIn('id', array_column($normalized, 'producto_componente_id'))
            ->get(['id', 'tipo_producto', 'unidad'])
            ->keyBy('id');

        foreach ($normalized as $item) {
            $id = (int) $item['producto_componente_id'];
            $product = $products->get($id);
            $tipo = (string) ($product->tipo_producto ?? '');
            if ($tipo !== 'simple') {
                throw ValidationException::withMessages([
                    'componentes' => 'Solo se permiten productos simples como componentes.',
                ]);
            }

            InventoryNumberFormatter::ensureQuantityMatchesUnit(
                $item['cantidad'],
                $product?->unidad,
                'componentes',
                'La cantidad del componente debe respetar la unidad configurada del producto simple.'
            );
        }

        return array_map(static function (array $item) use ($products): array {
            $product = $products->get((int) $item['producto_componente_id']);

            return [
                ...$item,
                'cantidad' => InventoryNumberFormatter::roundQuantity((float) $item['cantidad'], $product?->unidad),
            ];
        }, $normalized);
    }

    /**
     * @param  mixed  $rawRows
     * @return array<int, array<string, mixed>>
     */
    private function normalizeProveedores($rawRows): array
    {
        $rows = is_array($rawRows) ? $rawRows : [];
        $normalized = [];
        $seen = [];
        $principalCount = 0;

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $proveedorId = (int) ($row['proveedor_id'] ?? 0);
            $codigo = isset($row['codigo_proveedor']) && trim((string) $row['codigo_proveedor']) !== ''
                ? trim((string) $row['codigo_proveedor'])
                : null;
            $costoRaw = $row['costo_referencia'] ?? null;
            $monedaRaw = isset($row['moneda']) ? trim((string) $row['moneda']) : '';
            $plazoRaw = $row['plazo_entrega_dias'] ?? null;
            $esPrincipalRaw = $row['es_principal'] ?? false;
            $activoRaw = $row['activo'] ?? true;

            $hasAnyValue = $proveedorId > 0
                || $codigo !== null
                || ($costoRaw !== null && trim((string) $costoRaw) !== '')
                || ($plazoRaw !== null && trim((string) $plazoRaw) !== '');

            if (! $hasAnyValue) {
                continue;
            }

            if ($proveedorId <= 0) {
                throw ValidationException::withMessages([
                    'proveedores' => 'Debes seleccionar un proveedor valido.',
                ]);
            }

            if (isset($seen[$proveedorId])) {
                throw ValidationException::withMessages([
                    'proveedores' => 'No puedes repetir el mismo proveedor dentro del producto.',
                ]);
            }
            $seen[$proveedorId] = true;

            $costo = ($costoRaw !== null && trim((string) $costoRaw) !== '') ? (float) $costoRaw : 0.0;
            if ($costo < 0) {
                throw ValidationException::withMessages([
                    'proveedores' => 'El costo referencial del proveedor no puede ser negativo.',
                ]);
            }

            $plazo = null;
            if ($plazoRaw !== null && trim((string) $plazoRaw) !== '') {
                $plazo = (int) $plazoRaw;
                if ($plazo < 0) {
                    throw ValidationException::withMessages([
                        'proveedores' => 'El plazo de entrega no puede ser negativo.',
                    ]);
                }
            }

            $moneda = strtoupper($monedaRaw !== '' ? $monedaRaw : 'USD');
            if ($moneda === 'VEF') {
                $moneda = 'VES';
            }
            if (!in_array($moneda, $this->availablePricingCurrencies(), true)) {
                $moneda = 'USD';
            }

            $esPrincipal = filter_var($esPrincipalRaw, FILTER_VALIDATE_BOOLEAN);
            if ($esPrincipal) {
                $principalCount += 1;
            }

            $normalized[] = [
                'proveedor_id' => $proveedorId,
                'codigo_proveedor' => $codigo,
                'costo_referencia' => round($costo, 2),
                'moneda' => $moneda,
                'plazo_entrega_dias' => $plazo,
                'es_principal' => $esPrincipal,
                'activo' => filter_var($activoRaw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? true,
            ];
        }

        if ($normalized === []) {
            return [];
        }

        if ($principalCount > 1) {
            throw ValidationException::withMessages([
                'proveedores' => 'Solo puedes marcar un proveedor principal por producto.',
            ]);
        }

        if ($principalCount === 0) {
            $normalized[0]['es_principal'] = true;
        }

        return $normalized;
    }

    /**
     * @param  mixed  $rawRows
     * @return array<int, array<string, mixed>>
     */
    private function normalizePrecios($rawRows): array
    {
        $rows = is_array($rawRows) ? $rawRows : [];
        $normalized = [];
        $seen = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $listaId = (int) ($row['lista_id'] ?? 0);
            $precioRaw = $row['precio'] ?? null;
            $hasAnyValue = $listaId > 0 || ($precioRaw !== null && trim((string) $precioRaw) !== '');

            if (! $hasAnyValue) {
                continue;
            }

            if ($listaId <= 0) {
                throw ValidationException::withMessages([
                    'precios' => 'Debes seleccionar una lista de precios valida.',
                ]);
            }

            $precio = (float) ($precioRaw ?? -1);
            if ($precio < 0) {
                throw ValidationException::withMessages([
                    'precios' => 'El precio por lista no puede ser negativo.',
                ]);
            }

            if (isset($seen[$listaId])) {
                throw ValidationException::withMessages([
                    'precios' => 'No puedes repetir la misma lista de precios.',
                ]);
            }
            $seen[$listaId] = true;

            $normalized[] = [
                'lista_id' => $listaId,
                'precio' => round($precio, 2),
            ];
        }

        return $normalized;
    }

    /**
     * @param  array<int, array<string, mixed>>  $componentes
     */
    private function syncComponentes(int $productoId, string $tipoProducto, string $modoComposicion, array $componentes): void
    {
        if ($tipoProducto !== 'compuesto' || $modoComposicion !== 'descontar_componentes') {
            DB::table('producto_componentes')
                ->where('producto_padre_id', '=', $productoId)
                ->delete();

            return;
        }

        DB::table('producto_componentes')
            ->where('producto_padre_id', '=', $productoId)
            ->delete();

        if ($componentes === []) {
            return;
        }

        $now = now();
        $rows = array_map(static fn ($item): array => [
            'producto_padre_id' => $productoId,
            'producto_componente_id' => (int) $item['producto_componente_id'],
            'cantidad' => (float) $item['cantidad'],
            'merma_pct' => round((float) $item['merma_pct'], 2),
            'created_at' => $now,
            'updated_at' => $now,
        ], $componentes);

        DB::table('producto_componentes')->insert($rows);
    }

    /**
     * @param  array<int, array<string, mixed>>  $precios
     */
    private function syncPrecios(int $productoId, array $precios): void
    {
        if ($precios === []) {
            DB::table('lista_precios_items')
                ->where('producto_id', '=', $productoId)
                ->delete();

            return;
        }

        $listaIds = array_values(array_unique(array_map(static fn ($item): int => (int) $item['lista_id'], $precios)));
        $monedas = DB::table('listas_precios')
            ->whereIn('id', $listaIds)
            ->pluck('moneda', 'id');

        foreach ($listaIds as $listaId) {
            if (! isset($monedas[$listaId])) {
                throw ValidationException::withMessages([
                    'precios' => 'Una de las listas de precios no existe.',
                ]);
            }
        }

        DB::table('lista_precios_items')
            ->where('producto_id', '=', $productoId)
            ->whereNotIn('lista_id', $listaIds)
            ->delete();

        $now = now();
        $rows = array_map(static fn ($item): array => [
            'lista_id' => (int) $item['lista_id'],
            'producto_id' => $productoId,
            'precio' => round((float) $item['precio'], 2),
            'moneda' => strtoupper(trim((string) $monedas[(int) $item['lista_id']])),
            'updated_at' => $now,
        ], $precios);

        DB::table('lista_precios_items')->upsert(
            $rows,
            ['lista_id', 'producto_id'],
            ['precio', 'moneda', 'updated_at']
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $proveedores
     */
    private function syncProveedores(int $productoId, array $proveedores): void
    {
        if (!Schema::hasTable('producto_proveedores')) {
            return;
        }

        if ($proveedores === []) {
            DB::table('producto_proveedores')
                ->where('producto_id', '=', $productoId)
                ->delete();

            return;
        }

        $proveedorIds = array_values(array_unique(array_map(static fn ($item): int => (int) $item['proveedor_id'], $proveedores)));
        $existentes = DB::table('proveedores')
            ->whereIn('id', $proveedorIds)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();
        $existentesMap = array_flip($existentes);

        foreach ($proveedorIds as $proveedorId) {
            if (!isset($existentesMap[$proveedorId])) {
                throw ValidationException::withMessages([
                    'proveedores' => 'Uno de los proveedores seleccionados no existe.',
                ]);
            }
        }

        DB::table('producto_proveedores')
            ->where('producto_id', '=', $productoId)
            ->whereNotIn('proveedor_id', $proveedorIds)
            ->delete();

        $now = now();
        $rows = array_map(static fn ($item): array => [
            'producto_id' => $productoId,
            'proveedor_id' => (int) $item['proveedor_id'],
            'codigo_proveedor' => isset($item['codigo_proveedor']) && trim((string) $item['codigo_proveedor']) !== ''
                ? trim((string) $item['codigo_proveedor'])
                : null,
            'costo_referencia' => round((float) ($item['costo_referencia'] ?? 0), 2),
            'moneda' => strtoupper(trim((string) ($item['moneda'] ?? 'USD'))),
            'plazo_entrega_dias' => isset($item['plazo_entrega_dias']) && $item['plazo_entrega_dias'] !== null
                ? (int) $item['plazo_entrega_dias']
                : null,
            'es_principal' => (bool) ($item['es_principal'] ?? false),
            'activo' => (bool) ($item['activo'] ?? true),
            'created_at' => $now,
            'updated_at' => $now,
        ], $proveedores);

        DB::table('producto_proveedores')->upsert(
            $rows,
            ['producto_id', 'proveedor_id'],
            ['codigo_proveedor', 'costo_referencia', 'moneda', 'plazo_entrega_dias', 'es_principal', 'activo', 'updated_at']
        );

        $principal = collect($rows)->first(static fn ($item): bool => (bool) ($item['es_principal'] ?? false));
        if (is_array($principal)) {
            DB::table('producto_proveedores')
                ->where('producto_id', '=', $productoId)
                ->where('proveedor_id', '<>', (int) $principal['proveedor_id'])
                ->update([
                    'es_principal' => 0,
                    'updated_at' => $now,
                ]);
        }
    }

    private function resolveImagePath(?string $imagePath): string
    {
        $path = trim((string) $imagePath);
        if ($path === '' || !str_starts_with(str_replace('\\', '/', $path), self::IMAGE_DIRECTORY . '/')) {
            return self::DEFAULT_IMAGE;
        }

        return str_replace('\\', '/', $path);
    }

    private function storeImage(UploadedFile $image): string
    {
        $directory = public_path(self::IMAGE_DIRECTORY);
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $mime = strtolower((string) $image->getMimeType());
        $extension = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/svg+xml' => 'svg',
            'image/gif' => 'gif',
            default => strtolower((string) $image->extension()),
        };
        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }
        if ($extension === '') {
            $extension = 'png';
        }

        $filename = 'producto-' . Str::lower(Str::ulid()->toBase32()) . '.' . $extension;
        $image->move($directory, $filename);

        return self::IMAGE_DIRECTORY . '/' . $filename;
    }

    private function deleteImageIfCustom(?string $imagePath): void
    {
        $path = $this->resolveImagePath($imagePath);
        if ($path === self::DEFAULT_IMAGE) {
            return;
        }

        $fullPath = public_path($path);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    private function databaseErrorMessage(QueryException $exception, string $fallback): string
    {
        $message = trim((string) ($exception->errorInfo[2] ?? ''));
        if ($message === '') {
            return $fallback;
        }

        return $message;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, float>
     */
    private function calculatePricing(array $payload): array
    {
        $costoBase = round((float) ($payload['costo_base'] ?? 0), 2);
        $margenPct = round((float) ($payload['margen_ganancia_pct'] ?? 0), 4);
        $impuestoPct = $this->resolveImpuestoPercent($payload['impuesto_id'] ?? null);
        $precioSinImpuesto = round($costoBase * (1 + ($margenPct / 100)), 2);
        $impuestoMonto = round($precioSinImpuesto * ($impuestoPct / 100), 2);
        $precioFinal = round($precioSinImpuesto + $impuestoMonto, 2);

        $redondear = (bool) ($payload['redondear_precio'] ?? false);
        $redondeoPrecision = round((float) ($payload['redondeo_precision'] ?? 0.01), 2);
        if ($redondear && in_array($redondeoPrecision, self::ROUNDING_STEPS, true) && $redondeoPrecision > 0) {
            $precioFinal = round(round($precioFinal / $redondeoPrecision, 0, PHP_ROUND_HALF_UP) * $redondeoPrecision, 2);
        }

        return [
            'costo_base' => $costoBase,
            'margen_pct' => $margenPct,
            'impuesto_pct' => $impuestoPct,
            'precio_sin_impuesto' => $precioSinImpuesto,
            'impuesto_monto' => $impuestoMonto,
            'precio_final' => $precioFinal,
        ];
    }

    private function resolveImpuestoPercent($impuestoId): float
    {
        $id = $impuestoId !== null ? (int) $impuestoId : 0;
        if ($id <= 0) {
            return 0.0;
        }

        $porcentaje = DB::table('impuestos')->where('id', '=', $id)->value('porcentaje');
        if ($porcentaje === null) {
            return 0.0;
        }

        return round((float) $porcentaje, 2);
    }

    private function resolveRateToVes(string $currency): ?float
    {
        $from = strtoupper(trim($currency));
        if ($from === 'VES') {
            return 1.0;
        }

        if (!Schema::hasTable('tasas_cambio')) {
            return null;
        }

        $direct = DB::table('tasas_cambio')
            ->where('aprobado', '=', 1)
            ->where('moneda_origen', '=', $from)
            ->where('moneda_destino', '=', 'VES')
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->value('valor');
        if ($direct !== null && (float) $direct > 0) {
            return round((float) $direct, 2);
        }

        $inverse = DB::table('tasas_cambio')
            ->where('aprobado', '=', 1)
            ->where('moneda_origen', '=', 'VES')
            ->where('moneda_destino', '=', $from)
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->value('valor');
        if ($inverse !== null && (float) $inverse > 0) {
            return round(1 / (float) $inverse, 2);
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    private function availablePricingCurrencies(): array
    {
        $currencies = ['VES'];

        if (!Schema::hasTable('tasas_cambio')) {
            return $currencies;
        }

        $rows = DB::table('tasas_cambio')
            ->where('aprobado', '=', 1)
            ->get(['moneda_origen', 'moneda_destino']);

        foreach ($rows as $row) {
            foreach (['moneda_origen', 'moneda_destino'] as $field) {
                $currency = strtoupper(trim((string) ($row->{$field} ?? '')));
                if ($currency === '' || $currency === 'VEF') {
                    $currency = 'VES';
                }
                if ($currency !== '') {
                    $currencies[] = $currency;
                }
            }
        }

        return collect($currencies)
            ->map(static fn (string $currency): string => strtoupper(trim($currency)))
            ->filter(static fn (string $currency): bool => $currency !== '')
            ->unique()
            ->filter(fn (string $currency): bool => $currency === 'VES' || $this->resolveRateToVes($currency) !== null)
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function resolveBlockingDeleteRelations(int $productoId): array
    {
        $relations = [];

        $checks = [
            [
                'table' => 'producto_componentes',
                'column' => 'producto_componente_id',
                'label' => 'Componentes de productos compuestos',
            ],
            [
                'table' => 'ventas_detalle',
                'column' => 'producto_id',
                'label' => 'Ventas registradas',
            ],
            [
                'table' => 'inventario_movimientos',
                'column' => 'producto_id',
                'label' => 'Movimientos de inventario',
            ],
            [
                'table' => 'transferencias',
                'column' => 'producto_id',
                'label' => 'Transferencias',
            ],
            [
                'table' => 'stock',
                'column' => 'producto_id',
                'label' => 'Stock registrado',
            ],
            [
                'table' => 'stock_reservas',
                'column' => 'producto_id',
                'label' => 'Reservas de stock',
            ],
            [
                'table' => 'tienda_pedido_items',
                'column' => 'producto_id',
                'label' => 'Pedidos de tienda en linea',
            ],
            [
                'table' => 'tienda_carrito_items',
                'column' => 'producto_id',
                'label' => 'Carritos de tienda en linea',
            ],
        ];

        foreach ($checks as $check) {
            $table = (string) $check['table'];
            $column = (string) $check['column'];
            if (!Schema::hasTable($table) || !Schema::hasColumn($table, $column)) {
                continue;
            }

            if (DB::table($table)->where($column, '=', $productoId)->exists()) {
                $relations[] = [
                    'table' => $table,
                    'label' => (string) $check['label'],
                ];
            }
        }

        return $relations;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function snapshotProducto(int $productoId): ?array
    {
        $row = DB::table('productos')
            ->where('id', '=', $productoId)
            ->first([
                'id',
                'sku',
                'nombre',
                'unidad',
                'categoria_id',
                'impuesto_id',
                'tipo_producto',
                'modo_composicion',
                'moneda',
                'costo_base',
                'margen_ganancia_pct',
                'redondear_precio',
                'redondeo_precision',
                'precio_base',
                'stock_min',
                'stock_max',
                'activo',
            ]);

        if ($row === null) {
            return null;
        }

        return [
            'id' => (int) $row->id,
            'sku' => trim((string) $row->sku),
            'nombre' => trim((string) $row->nombre),
            'categoria_id' => $row->categoria_id !== null ? (int) $row->categoria_id : null,
            'impuesto_id' => $row->impuesto_id !== null ? (int) $row->impuesto_id : null,
            'tipo_producto' => trim((string) $row->tipo_producto),
            'modo_composicion' => trim((string) $row->modo_composicion),
            'moneda' => strtoupper(trim((string) $row->moneda)) === 'VEF'
                ? 'VES'
                : strtoupper(trim((string) $row->moneda)),
            'costo_base' => number_format((float) ($row->costo_base ?? 0), 2, '.', ''),
            'margen_ganancia_pct' => number_format((float) ($row->margen_ganancia_pct ?? 0), 4, '.', ''),
            'redondear_precio' => (bool) ($row->redondear_precio ?? false),
            'redondeo_precision' => number_format((float) ($row->redondeo_precision ?? 0.01), 2, '.', ''),
            'precio_base' => number_format((float) $row->precio_base, 2, '.', ''),
            'stock_min' => InventoryNumberFormatter::formatQuantity((float) ($row->stock_min ?? 0), $row->unidad ?? null),
            'stock_max' => $row->stock_max !== null
                ? InventoryNumberFormatter::formatQuantity((float) $row->stock_max, $row->unidad ?? null)
                : null,
            'activo' => (bool) $row->activo,
            'proveedores' => $this->snapshotProveedores((int) $row->id),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function snapshotProveedores(int $productoId): array
    {
        if (!Schema::hasTable('producto_proveedores')) {
            return [];
        }

        return DB::table('producto_proveedores as pp')
            ->leftJoin('proveedores as pv', 'pv.id', '=', 'pp.proveedor_id')
            ->where('pp.producto_id', '=', $productoId)
            ->orderByDesc('pp.es_principal')
            ->orderBy('pv.razon_social')
            ->get([
                'pp.proveedor_id',
                'pp.codigo_proveedor',
                'pp.costo_referencia',
                'pp.moneda',
                'pp.plazo_entrega_dias',
                'pp.es_principal',
                'pp.activo',
                'pv.rif',
                'pv.razon_social',
            ])
            ->map(static fn ($item): array => [
                'proveedor_id' => (int) $item->proveedor_id,
                'rif' => $item->rif !== null ? trim((string) $item->rif) : null,
                'razon_social' => $item->razon_social !== null ? trim((string) $item->razon_social) : null,
                'codigo_proveedor' => $item->codigo_proveedor !== null ? trim((string) $item->codigo_proveedor) : null,
                'costo_referencia' => number_format((float) ($item->costo_referencia ?? 0), 2, '.', ''),
                'moneda' => strtoupper(trim((string) ($item->moneda ?? 'USD'))),
                'plazo_entrega_dias' => $item->plazo_entrega_dias !== null ? (int) $item->plazo_entrega_dias : null,
                'es_principal' => (bool) $item->es_principal,
                'activo' => (bool) $item->activo,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    private function writeAudit(Request $request, string $action, int $productoId, ?array $before, ?array $after, string $detail): void
    {
        if (!Schema::hasTable('audit_log')) {
            return;
        }

        $user = $request->user();
        $userId = $user ? (int) $user->id : null;
        $rolId = null;
        if (
            $userId !== null
            && Schema::hasTable('user_roles')
            && Schema::hasColumn('user_roles', 'user_id')
            && Schema::hasColumn('user_roles', 'rol_id')
        ) {
            $rol = DB::table('user_roles')->where('user_id', '=', $userId)->value('rol_id');
            if ($rol !== null) {
                $rolId = (int) $rol;
            }
        }

        $auditData = [
            'tabla' => 'productos',
            'registro_id' => $productoId,
            'accion' => $action,
            'usuario_id' => $userId,
            'sucursal_id' => $user && isset($user->sucursal_id) ? $user->sucursal_id : null,
            'datos_anteriores' => $before !== null ? json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'datos_nuevos' => $after !== null ? json_encode($after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'payload_json' => json_encode([
                'module' => 'productos',
                'route' => $request->path(),
                'method' => $request->method(),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            'detalles' => $detail,
            'created_at' => now(),
        ];
        if (Schema::hasColumn('audit_log', 'rol_id')) {
            $auditData['rol_id'] = $rolId;
        }

        $availableColumns = array_flip(Schema::getColumnListing('audit_log'));
        $insertData = array_intersect_key($auditData, $availableColumns);
        if ($insertData === []) {
            return;
        }

        DB::table('audit_log')->insert($insertData);
    }
}
