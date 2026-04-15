<?php

namespace App\Http\Controllers\Inventario;

use App\Http\Controllers\Controller;
use App\Support\InventoryNumberFormatter;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StockController extends Controller
{
    public function index(): View
    {
        return view('inventario.stock.index');
    }

    public function list(Request $request): JsonResponse
    {
        $perPage = max(5, min(30, (int) $request->integer('per_page', 12)));
        $search = trim((string) $request->query('q', ''));

        $query = DB::table('stock as s')
            ->join('almacenes as a', 'a.id', '=', 's.almacen_id')
            ->join('sucursales as su', 'su.id', '=', 'a.sucursal_id')
            ->join('productos as p', 'p.id', '=', 's.producto_id')
            ->leftJoin('producto_categorias as c', 'c.id', '=', 'p.categoria_id')
            ->where('p.tipo_producto', '=', 'simple')
            ->select([
                's.almacen_id',
                's.producto_id',
                's.cantidad',
                's.costo_promedio',
                's.actualizado_en',
                'a.codigo as almacen_codigo',
                'a.nombre as almacen_nombre',
                'a.activo as almacen_activo',
                'su.codigo as sucursal_codigo',
                'su.nombre as sucursal_nombre',
                'p.sku as producto_sku',
                'p.nombre as producto_nombre',
                'p.unidad as producto_unidad',
                'p.moneda as producto_moneda',
                'p.stock_min as producto_stock_min',
                'p.activo as producto_activo',
                'c.nombre as categoria_nombre',
            ]);

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('a.codigo', 'like', "%{$search}%")
                    ->orWhere('a.nombre', 'like', "%{$search}%")
                    ->orWhere('su.codigo', 'like', "%{$search}%")
                    ->orWhere('su.nombre', 'like', "%{$search}%")
                    ->orWhere('p.sku', 'like', "%{$search}%")
                    ->orWhere('p.nombre', 'like', "%{$search}%")
                    ->orWhere('c.nombre', 'like', "%{$search}%");
            });
        }

        $paginator = $query
            ->orderByDesc('s.actualizado_en')
            ->orderBy('a.nombre')
            ->orderBy('p.nombre')
            ->paginate($perPage)
            ->withQueryString();

        $items = collect($paginator->items());
        $currencyRates = [];
        $items
            ->map(static function (object $row): string {
                $currency = strtoupper(trim((string) ($row->producto_moneda ?? 'VES')));
                if ($currency === '' || $currency === 'VEF') {
                    $currency = 'VES';
                }

                return $currency;
            })
            ->unique()
            ->each(function (string $currency) use (&$currencyRates): void {
                $currencyRates[$currency] = $this->resolveRateToVes($currency);
            });

        $rows = $items->map(function (object $row) use ($currencyRates): array {
            $unit = $row->producto_unidad !== null ? trim((string) $row->producto_unidad) : null;
            $cantidad = InventoryNumberFormatter::roundQuantity((float) $row->cantidad, $unit);
            $costoPromedio = InventoryNumberFormatter::roundMoney((float) ($row->costo_promedio ?? 0));
            $valorTotal = InventoryNumberFormatter::roundMoney($cantidad * $costoPromedio);
            $stockMin = $row->producto_stock_min !== null
                ? InventoryNumberFormatter::roundQuantity((float) $row->producto_stock_min, $unit)
                : 0.0;
            $moneda = strtoupper(trim((string) ($row->producto_moneda ?? 'VES')));
            if ($moneda === '' || $moneda === 'VEF') {
                $moneda = 'VES';
            }

            $tasaVes = isset($currencyRates[$moneda]) ? $currencyRates[$moneda] : null;
            $costoPromedioVes = null;
            $valorTotalVes = null;
            if ($moneda === 'VES') {
                $tasaVes = 1.0;
                $costoPromedioVes = $costoPromedio;
                $valorTotalVes = $valorTotal;
            } elseif ($tasaVes !== null && (float) $tasaVes > 0) {
                $costoPromedioVes = InventoryNumberFormatter::roundMoney($costoPromedio * (float) $tasaVes);
                $valorTotalVes = InventoryNumberFormatter::roundMoney($valorTotal * (float) $tasaVes);
            }

            $estado = 'Disponible';
            $estadoTipo = 'ok';
            if ($cantidad <= 0) {
                $estado = 'Agotado';
                $estadoTipo = 'critico';
            } elseif ($stockMin > 0 && $cantidad < $stockMin) {
                $estado = 'Bajo minimo';
                $estadoTipo = 'alerta';
            }

            return [
                'almacen_id' => (int) $row->almacen_id,
                'producto_id' => (int) $row->producto_id,
                'almacen_codigo' => trim((string) $row->almacen_codigo),
                'almacen_nombre' => trim((string) $row->almacen_nombre),
                'almacen_activo' => (bool) $row->almacen_activo,
                'sucursal_codigo' => trim((string) $row->sucursal_codigo),
                'sucursal_nombre' => trim((string) $row->sucursal_nombre),
                'producto_sku' => trim((string) $row->producto_sku),
                'producto_nombre' => trim((string) $row->producto_nombre),
                'producto_unidad' => $unit,
                'producto_activo' => (bool) $row->producto_activo,
                'categoria_nombre' => $row->categoria_nombre !== null ? trim((string) $row->categoria_nombre) : null,
                'moneda' => $moneda,
                'cantidad' => InventoryNumberFormatter::formatQuantity($cantidad, $unit),
                'cantidad_label' => InventoryNumberFormatter::labelQuantity($cantidad, $unit),
                'costo_promedio' => InventoryNumberFormatter::formatMoney($costoPromedio),
                'costo_promedio_label' => InventoryNumberFormatter::labelMoney($costoPromedio),
                'costo_promedio_ves' => $costoPromedioVes !== null ? InventoryNumberFormatter::formatMoney($costoPromedioVes) : null,
                'costo_promedio_ves_label' => $costoPromedioVes !== null ? InventoryNumberFormatter::labelMoney($costoPromedioVes) : 'N/D',
                'valor_total' => InventoryNumberFormatter::formatMoney($valorTotal),
                'valor_total_label' => InventoryNumberFormatter::labelMoney($valorTotal),
                'valor_total_ves' => $valorTotalVes !== null ? InventoryNumberFormatter::formatMoney($valorTotalVes) : null,
                'valor_total_ves_label' => $valorTotalVes !== null ? InventoryNumberFormatter::labelMoney($valorTotalVes) : 'N/D',
                'tasa_ves' => $tasaVes !== null ? number_format((float) $tasaVes, 2, '.', '') : null,
                'tasa_ves_label' => $tasaVes !== null ? number_format((float) $tasaVes, 2, ',', '.') : null,
                'stock_min' => InventoryNumberFormatter::formatQuantity($stockMin, $unit),
                'stock_min_label' => InventoryNumberFormatter::labelQuantity($stockMin, $unit),
                'estado' => $estado,
                'estado_tipo' => $estadoTipo,
                'actualizado_el' => $row->actualizado_en ? date('d/m/Y H:i', strtotime((string) $row->actualizado_en)) : null,
            ];
        })->values();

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
            ],
            'summary' => $this->stockSummary(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function stockSummary(): array
    {
        $rows = DB::table('stock as s')
            ->join('productos as p', 'p.id', '=', 's.producto_id')
            ->where('p.tipo_producto', '=', 'simple')
            ->get([
                's.cantidad',
                's.costo_promedio',
                'p.moneda as producto_moneda',
                'p.stock_min as producto_stock_min',
                'p.unidad as producto_unidad',
            ]);

        $totalCantidad = 0.0;
        $valorTotalVes = 0.0;
        $bajoMinimo = 0;
        $rates = [];

        foreach ($rows as $row) {
            $cantidad = InventoryNumberFormatter::roundQuantity((float) $row->cantidad, $row->producto_unidad ?? null);
            $costoPromedio = InventoryNumberFormatter::roundMoney((float) ($row->costo_promedio ?? 0));
            $stockMin = $row->producto_stock_min !== null
                ? InventoryNumberFormatter::roundQuantity((float) $row->producto_stock_min, $row->producto_unidad ?? null)
                : 0.0;
            $moneda = strtoupper(trim((string) ($row->producto_moneda ?? 'VES')));
            if ($moneda === '' || $moneda === 'VEF') {
                $moneda = 'VES';
            }

            if (! array_key_exists($moneda, $rates)) {
                $rates[$moneda] = $this->resolveRateToVes($moneda);
            }

            $totalCantidad += $cantidad;
            if ($cantidad <= 0 || ($stockMin > 0 && $cantidad < $stockMin)) {
                $bajoMinimo += 1;
            }

            $rate = $rates[$moneda];
            if ($rate !== null && (float) $rate > 0) {
                $valorTotalVes += $cantidad * $costoPromedio * (float) $rate;
            }
        }

        return [
            'total_registros' => $rows->count(),
            'stock_total' => round($totalCantidad, InventoryNumberFormatter::QUANTITY_DECIMALS),
            'stock_total_label' => InventoryNumberFormatter::labelGenericQuantity($totalCantidad),
            'valor_total_ves' => InventoryNumberFormatter::roundMoney($valorTotalVes),
            'valor_total_ves_label' => InventoryNumberFormatter::labelMoney($valorTotalVes),
            'bajo_minimo' => $bajoMinimo,
        ];
    }

    public function options(): JsonResponse
    {
        $almacenes = DB::table('almacenes as a')
            ->join('sucursales as su', 'su.id', '=', 'a.sucursal_id')
            ->orderByDesc('a.activo')
            ->orderBy('a.nombre')
            ->get([
                'a.id',
                'a.codigo',
                'a.nombre',
                'a.activo',
                'su.codigo as sucursal_codigo',
                'su.nombre as sucursal_nombre',
            ])
            ->map(static fn ($row): array => [
                'id' => (int) $row->id,
                'codigo' => trim((string) $row->codigo),
                'nombre' => trim((string) $row->nombre),
                'activo' => (bool) $row->activo,
                'sucursal_codigo' => trim((string) $row->sucursal_codigo),
                'sucursal_nombre' => trim((string) $row->sucursal_nombre),
                'label' => trim((string) $row->codigo) . ' | ' . trim((string) $row->nombre) . ' (' . trim((string) $row->sucursal_codigo) . ')',
            ])->values();

        $barcodeColumn = collect([
            'codigo_barras',
            'codigo_barra',
            'barcode',
        ])->first(static fn (string $column): bool => Schema::hasColumn('productos', $column));
        $qrColumn = collect([
            'codigo_qr',
            'qr_code',
            'qr_texto',
            'qr_valor',
        ])->first(static fn (string $column): bool => Schema::hasColumn('productos', $column));

        $productColumns = [
            'id',
            'sku',
            'nombre',
            'unidad',
            'moneda',
            'costo_base',
            'tipo_producto',
            'modo_composicion',
            'activo',
        ];
        if ($barcodeColumn !== null) {
            $productColumns[] = $barcodeColumn;
        }
        if ($qrColumn !== null && $qrColumn !== $barcodeColumn) {
            $productColumns[] = $qrColumn;
        }

        $productos = DB::table('productos')
            ->where('tipo_producto', '=', 'simple')
            ->orderByDesc('activo')
            ->orderBy('nombre')
            ->get($productColumns)
            ->map(static function ($row) use ($barcodeColumn, $qrColumn): array {
                $barcode = null;
                if ($barcodeColumn !== null) {
                    $barcodeValue = trim((string) ($row->{$barcodeColumn} ?? ''));
                    $barcode = $barcodeValue !== '' ? $barcodeValue : null;
                }

                $qr = null;
                if ($qrColumn !== null) {
                    $qrValue = trim((string) ($row->{$qrColumn} ?? ''));
                    $qr = $qrValue !== '' ? $qrValue : null;
                }

                return [
                    'id' => (int) $row->id,
                    'sku' => trim((string) $row->sku),
                    'nombre' => trim((string) $row->nombre),
                    'unidad' => $row->unidad !== null && trim((string) $row->unidad) !== '' ? trim((string) $row->unidad) : null,
                    'moneda' => strtoupper(trim((string) ($row->moneda ?? 'VES'))) === 'VEF'
                        ? 'VES'
                        : strtoupper(trim((string) ($row->moneda ?? 'VES'))),
                    'codigo_barras' => $barcode,
                    'codigo_qr' => $qr,
                    'costo_base' => InventoryNumberFormatter::formatMoney((float) ($row->costo_base ?? 0)),
                    'costo_base_label' => InventoryNumberFormatter::labelMoney((float) ($row->costo_base ?? 0)),
                    'tipo_producto' => trim((string) $row->tipo_producto),
                    'modo_composicion' => trim((string) $row->modo_composicion),
                    'activo' => (bool) $row->activo,
                    'label' => trim((string) $row->sku) . ' | ' . trim((string) $row->nombre),
                ];
            })->values();

        return response()->json([
            'almacenes' => $almacenes,
            'productos' => $productos,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $payload = $this->validateStorePayload($request);

        $exists = DB::table('stock')
            ->where('almacen_id', '=', $payload['almacen_id'])
            ->where('producto_id', '=', $payload['producto_id'])
            ->exists();
        if ($exists) {
            return response()->json([
                'ok' => false,
                'message' => 'Ya existe un registro de stock para ese almacen y producto.',
            ], 409);
        }

        try {
            DB::table('stock')->insert([
                'almacen_id' => $payload['almacen_id'],
                'producto_id' => $payload['producto_id'],
                'cantidad' => $payload['cantidad'],
                'costo_promedio' => $payload['costo_promedio'],
                'actualizado_en' => now(),
            ]);
        } catch (QueryException $exception) {
            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo crear el registro de stock.'),
            ], 409);
        }

        $after = $this->snapshotStock($payload['almacen_id'], $payload['producto_id']);
        $this->writeAudit(
            $request,
            'insert',
            $payload['almacen_id'],
            $payload['producto_id'],
            null,
            $after,
            'Creacion de stock por almacen.'
        );

        return response()->json([
            'ok' => true,
            'message' => 'Stock registrado correctamente.',
        ], 201);
    }

    public function update(Request $request, int $almacen, int $producto): JsonResponse
    {
        $exists = DB::table('stock')
            ->where('almacen_id', '=', $almacen)
            ->where('producto_id', '=', $producto)
            ->exists();
        if (! $exists) {
            return response()->json([
                'ok' => false,
                'message' => 'El registro de stock no existe.',
            ], 404);
        }

        $payload = $this->validateUpdatePayload($request, $producto);
        $before = $this->snapshotStock($almacen, $producto);

        try {
            DB::table('stock')
                ->where('almacen_id', '=', $almacen)
                ->where('producto_id', '=', $producto)
                ->update([
                    'cantidad' => $payload['cantidad'],
                    'costo_promedio' => $payload['costo_promedio'],
                    'actualizado_en' => now(),
                ]);
        } catch (QueryException $exception) {
            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo actualizar el registro de stock.'),
            ], 409);
        }

        $after = $this->snapshotStock($almacen, $producto);
        $this->writeAudit(
            $request,
            'update',
            $almacen,
            $producto,
            $before,
            $after,
            'Actualizacion de stock por almacen.'
        );

        return response()->json([
            'ok' => true,
            'message' => 'Stock actualizado correctamente.',
        ]);
    }

    public function destroy(Request $request, int $almacen, int $producto): JsonResponse
    {
        if (trim((string) $request->input('confirmation', '')) !== 'CONFIRMAR') {
            return response()->json([
                'ok' => false,
                'message' => 'Para eliminar este stock debes escribir CONFIRMAR en mayuscula.',
            ], 422);
        }

        $before = $this->snapshotStock($almacen, $producto);
        if ($before === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El registro de stock no existe.',
            ], 404);
        }

        try {
            DB::table('stock')
                ->where('almacen_id', '=', $almacen)
                ->where('producto_id', '=', $producto)
                ->delete();
        } catch (QueryException $exception) {
            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo eliminar el registro de stock.'),
            ], 409);
        }

        $this->writeAudit(
            $request,
            'delete',
            $almacen,
            $producto,
            $before,
            null,
            'Eliminacion de stock por almacen.'
        );

        return response()->json([
            'ok' => true,
            'message' => 'Stock eliminado correctamente.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateStorePayload(Request $request): array
    {
        $payload = $request->validate([
            'almacen_id' => [
                'required',
                'integer',
                Rule::exists('almacenes', 'id')->where(static fn ($query) => $query->where('activo', 1)),
            ],
            'producto_id' => [
                'required',
                'integer',
                Rule::exists('productos', 'id')->where(static function ($query): void {
                    $query->where('tipo_producto', 'simple');
                }),
            ],
            'cantidad' => ['required', 'numeric', 'min:0'],
            'costo_promedio' => ['nullable', 'numeric', 'min:0'],
        ], [
            'almacen_id.required' => 'Debes seleccionar un almacen.',
            'almacen_id.exists' => 'El almacen seleccionado debe existir y estar activo.',
            'producto_id.required' => 'Debes seleccionar un producto.',
            'producto_id.exists' => 'El producto seleccionado no es valido para control de stock.',
            'cantidad.required' => 'La cantidad es obligatoria.',
            'cantidad.numeric' => 'La cantidad debe ser numerica.',
            'cantidad.min' => 'La cantidad no puede ser negativa.',
            'costo_promedio.numeric' => 'El costo promedio debe ser numerico.',
            'costo_promedio.min' => 'El costo promedio no puede ser negativo.',
        ]);

        $unit = $this->resolveProductUnit((int) $payload['producto_id']);
        InventoryNumberFormatter::ensureQuantityMatchesUnit(
            $payload['cantidad'] ?? null,
            $unit,
            'cantidad',
            'La cantidad debe ser entera para la unidad seleccionada.'
        );

        return [
            'almacen_id' => (int) $payload['almacen_id'],
            'producto_id' => (int) $payload['producto_id'],
            'cantidad' => InventoryNumberFormatter::roundQuantity((float) $payload['cantidad'], $unit),
            'costo_promedio' => isset($payload['costo_promedio']) && trim((string) $payload['costo_promedio']) !== ''
                ? InventoryNumberFormatter::roundMoney((float) $payload['costo_promedio'])
                : 0.00,
        ];
    }

    /**
     * @return array<string, float>
     */
    private function validateUpdatePayload(Request $request, int $productId): array
    {
        $payload = $request->validate([
            'cantidad' => ['required', 'numeric', 'min:0'],
            'costo_promedio' => ['nullable', 'numeric', 'min:0'],
        ], [
            'cantidad.required' => 'La cantidad es obligatoria.',
            'cantidad.numeric' => 'La cantidad debe ser numerica.',
            'cantidad.min' => 'La cantidad no puede ser negativa.',
            'costo_promedio.numeric' => 'El costo promedio debe ser numerico.',
            'costo_promedio.min' => 'El costo promedio no puede ser negativo.',
        ]);

        $unit = $this->resolveProductUnit($productId);
        InventoryNumberFormatter::ensureQuantityMatchesUnit(
            $payload['cantidad'] ?? null,
            $unit,
            'cantidad',
            'La cantidad debe ser entera para la unidad seleccionada.'
        );

        return [
            'cantidad' => InventoryNumberFormatter::roundQuantity((float) $payload['cantidad'], $unit),
            'costo_promedio' => isset($payload['costo_promedio']) && trim((string) $payload['costo_promedio']) !== ''
                ? InventoryNumberFormatter::roundMoney((float) $payload['costo_promedio'])
                : 0.00,
        ];
    }

    private function composeAuditRecordId(int $almacenId, int $productoId): int
    {
        return ($almacenId * 1000000000000) + $productoId;
    }

    private function resolveRateToVes(string $currency): ?float
    {
        $from = strtoupper(trim($currency));
        if ($from === '' || $from === 'VEF' || $from === 'VES') {
            return 1.0;
        }

        $directQuery = DB::table('tasas_cambio')
            ->where('moneda_origen', '=', $from)
            ->where('moneda_destino', '=', 'VES');
        if (Schema::hasColumn('tasas_cambio', 'aprobado')) {
            $directQuery->where('aprobado', '=', 1);
        } elseif (Schema::hasColumn('tasas_cambio', 'activo')) {
            $directQuery->where('activo', '=', 1);
        }

        $direct = $directQuery
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->value('valor');
        if ($direct !== null && (float) $direct > 0) {
            return round((float) $direct, 2);
        }

        $inverseQuery = DB::table('tasas_cambio')
            ->where('moneda_origen', '=', 'VES')
            ->where('moneda_destino', '=', $from);
        if (Schema::hasColumn('tasas_cambio', 'aprobado')) {
            $inverseQuery->where('aprobado', '=', 1);
        } elseif (Schema::hasColumn('tasas_cambio', 'activo')) {
            $inverseQuery->where('activo', '=', 1);
        }

        $inverse = $inverseQuery
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->value('valor');
        if ($inverse !== null && (float) $inverse > 0) {
            return round(1 / (float) $inverse, 2);
        }

        return null;
    }

    private function databaseErrorMessage(QueryException $exception, string $fallback): string
    {
        $message = trim((string) ($exception->errorInfo[2] ?? ''));
        if ($message === '') {
            return $fallback;
        }

        $lower = Str::lower($message);
        if (str_contains($lower, 'primary')) {
            return 'Ya existe un registro para ese almacen y producto.';
        }
        if (str_contains($lower, 'foreign key')) {
            return 'No se pudo completar la operacion por una restriccion de integridad referencial.';
        }

        return $message;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function snapshotStock(int $almacenId, int $productoId): ?array
    {
        $row = DB::table('stock as s')
            ->join('almacenes as a', 'a.id', '=', 's.almacen_id')
            ->join('productos as p', 'p.id', '=', 's.producto_id')
            ->where('s.almacen_id', '=', $almacenId)
            ->where('s.producto_id', '=', $productoId)
            ->first([
                's.almacen_id',
                's.producto_id',
                's.cantidad',
                's.costo_promedio',
                'a.codigo as almacen_codigo',
                'a.nombre as almacen_nombre',
                'p.sku as producto_sku',
                'p.nombre as producto_nombre',
                'p.unidad as producto_unidad',
            ]);

        if ($row === null) {
            return null;
        }

        return [
            'almacen_id' => (int) $row->almacen_id,
            'almacen' => trim((string) $row->almacen_codigo) . ' | ' . trim((string) $row->almacen_nombre),
            'producto_id' => (int) $row->producto_id,
            'producto' => trim((string) $row->producto_sku) . ' | ' . trim((string) $row->producto_nombre),
            'cantidad' => InventoryNumberFormatter::formatQuantity((float) $row->cantidad, $row->producto_unidad ?? null),
            'costo_promedio' => InventoryNumberFormatter::formatMoney((float) ($row->costo_promedio ?? 0)),
        ];
    }

    private function resolveProductUnit(int $productId): ?string
    {
        if ($productId <= 0) {
            return null;
        }

        $unit = DB::table('productos')->where('id', '=', $productId)->value('unidad');

        return $unit !== null ? trim((string) $unit) : null;
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    private function writeAudit(
        Request $request,
        string $action,
        int $almacenId,
        int $productoId,
        ?array $before,
        ?array $after,
        string $detail
    ): void {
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
            'tabla' => 'stock',
            'registro_id' => $this->composeAuditRecordId($almacenId, $productoId),
            'accion' => $action,
            'usuario_id' => $userId,
            'sucursal_id' => $user && isset($user->sucursal_id) ? $user->sucursal_id : null,
            'datos_anteriores' => $before !== null ? json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'datos_nuevos' => $after !== null ? json_encode($after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'payload_json' => json_encode([
                'module' => 'inventario.stock',
                'route' => $request->path(),
                'method' => $request->method(),
                'keys' => [
                    'almacen_id' => $almacenId,
                    'producto_id' => $productoId,
                ],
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
