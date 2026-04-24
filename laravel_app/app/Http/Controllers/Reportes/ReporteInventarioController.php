<?php

namespace App\Http\Controllers\Reportes;

use App\Http\Controllers\Controller;
use App\Models\EmpresaConfiguracion;
use App\Support\InventoryNumberFormatter;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReporteInventarioController extends Controller
{
    private const DEFAULT_PER_PAGE = 25;
    private const MAX_PER_PAGE = 100;
    private const PREVIEW_MAX_ROWS = 180;
    private const PREVIEW_ROWS_PER_PAGE = 16;
    private const COMPANY_CODE = 'principal';

    public function index(Request $request): View
    {
        return view('reportes.inventario.index');
    }

    public function options(Request $request): JsonResponse
    {
        if (!$this->supportsInventoryReporting()) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro la estructura necesaria para reportes de inventario.',
            ], 503);
        }

        $roleNames = $this->resolveRoleNames((int) ($request->user()?->id ?? 0));
        $allowedBranches = $this->resolveAllowedBranches($request, $roleNames);
        if ($allowedBranches->isEmpty()) {
            return response()->json([
                'ok' => false,
                'message' => 'No tienes sucursales disponibles para consultar reportes de inventario.',
            ], 403);
        }

        $branchIds = $allowedBranches
            ->pluck('id')
            ->map(static fn ($value): int => (int) $value)
            ->filter(static fn (int $value): bool => $value > 0)
            ->values()
            ->all();

        return response()->json([
            'ok' => true,
            'data' => [
                'sucursales' => $allowedBranches->values()->all(),
                'almacenes' => $this->resolveWarehouseOptions($branchIds)->values()->all(),
                'categorias' => $this->resolveCategoryOptions()->values()->all(),
                'monedas' => $this->resolveCurrencyOptions($branchIds)->values()->all(),
                'estados' => $this->stateOptions(),
                'allow_all_branches' => $this->isManagerRole($roleNames) && count($branchIds) > 1,
                'defaults' => $this->resolveDefaultFilters($request, $branchIds, $this->isManagerRole($roleNames)),
            ],
        ]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        if (!$this->supportsInventoryReporting()) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro la estructura necesaria para reportes de inventario.',
            ], 503);
        }

        $filters = $this->resolveFilters($request);
        if ($filters instanceof JsonResponse) {
            return $filters;
        }

        return response()->json([
            'ok' => true,
            'data' => $this->buildDashboardPayload($filters),
        ]);
    }

    public function list(Request $request): JsonResponse
    {
        if (!$this->supportsInventoryReporting()) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro la estructura necesaria para reportes de inventario.',
            ], 503);
        }

        $filters = $this->resolveFilters($request);
        if ($filters instanceof JsonResponse) {
            return $filters;
        }

        $rows = $this->buildStockRows($filters);
        $total = $rows->count();
        $page = (int) $filters['page'];
        $perPage = (int) $filters['per_page'];
        $lastPage = max(1, (int) ceil($total / max(1, $perPage)));

        return response()->json([
            'ok' => true,
            'rows' => $rows->slice(($page - 1) * $perPage, $perPage)->values()->all(),
            'meta' => [
                'current_page' => $page,
                'last_page' => $lastPage,
                'per_page' => $perPage,
                'total' => $total,
                'filters' => $filters['raw_filters'],
            ],
        ]);
    }

    public function preview(Request $request): View|JsonResponse
    {
        if (!$this->supportsInventoryReporting()) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro la estructura necesaria para generar la vista previa.',
            ], 503);
        }

        $filters = $this->resolveFilters($request, false);
        if ($filters instanceof JsonResponse) {
            return $filters;
        }

        $dashboard = $this->buildDashboardPayload($filters);
        $preview = $this->buildPreviewPayload($filters);

        return view('reportes.inventario.preview', [
            'filters' => $filters,
            'dashboard' => $dashboard,
            'preview' => $preview,
            'company' => $this->resolveCompany(),
            'autoDownload' => $request->boolean('download'),
            'pdfUrl' => route('reportes.inventario.pdf'),
            'downloadFilename' => 'reporte-inventario-360-' . now()->format('Ymd-His') . '.pdf',
        ]);
    }

    public function pdf(Request $request): Response|JsonResponse
    {
        $pages = $request->input('pages', []);
        if (!is_array($pages) || $pages === []) {
            return response()->json([
                'ok' => false,
                'message' => 'No se recibieron paginas validas para construir el PDF.',
            ], 422);
        }

        $preparedPages = [];
        foreach ($pages as $value) {
            $binary = $this->decodeDataUriBinary((string) $value);
            if (!is_string($binary) || $binary === '') {
                continue;
            }

            $preparedPages[] = [[
                'image' => ['binary' => $binary, 'width' => 1240, 'height' => 1754],
                'x_pt' => 0.0,
                'y_pt' => 0.0,
                'width_pt' => $this->mmToPdfPoints(210.0),
                'height_pt' => $this->mmToPdfPoints(297.0),
            ]];
        }

        if ($preparedPages === []) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudieron preparar las paginas del PDF.',
            ], 422);
        }

        $filename = trim((string) $request->input('filename', 'reporte-inventario-360-' . now()->format('Ymd-His') . '.pdf'));
        if (!Str::endsWith(Str::lower($filename), '.pdf')) {
            $filename .= '.pdf';
        }

        return response($this->buildPdfWithEmbeddedImages($preparedPages, $this->mmToPdfPoints(210.0), $this->mmToPdfPoints(297.0)), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . str_replace('"', '', $filename) . '"',
        ]);
    }

    private function supportsInventoryReporting(): bool
    {
        return Schema::hasTable('stock')
            && Schema::hasTable('productos')
            && Schema::hasTable('almacenes')
            && Schema::hasTable('sucursales');
    }

    private function resolveFilters(Request $request, bool $includePagination = true): array|JsonResponse
    {
        $roleNames = $this->resolveRoleNames((int) ($request->user()?->id ?? 0));
        $allowedBranches = $this->resolveAllowedBranches($request, $roleNames);
        if ($allowedBranches->isEmpty()) {
            return response()->json([
                'ok' => false,
                'message' => 'No tienes sucursales disponibles para consultar reportes de inventario.',
            ], 403);
        }

        $allowedBranchIds = $allowedBranches
            ->pluck('id')
            ->map(static fn ($value): int => (int) $value)
            ->filter(static fn (int $value): bool => $value > 0)
            ->values()
            ->all();

        $defaults = $this->resolveDefaultFilters($request, $allowedBranchIds, $this->isManagerRole($roleNames));
        $canUseAllBranches = $this->isManagerRole($roleNames) && count($allowedBranchIds) > 1;
        $selectedBranch = trim((string) $request->query('sucursal_id', (string) ($defaults['sucursal_id'] ?? '')));

        if ($selectedBranch === 'all' && !$canUseAllBranches) {
            $selectedBranch = (string) ($defaults['sucursal_id'] ?? '');
        }

        if ($selectedBranch !== 'all') {
            $branchId = (int) $selectedBranch;
            if ($branchId <= 0 || !in_array($branchId, $allowedBranchIds, true)) {
                $branchId = is_numeric((string) ($defaults['sucursal_id'] ?? '')) ? (int) $defaults['sucursal_id'] : (int) ($allowedBranchIds[0] ?? 0);
            }
            $selectedBranch = (string) $branchId;
        }

        $from = $this->normalizeDate((string) $request->query('fecha_desde', (string) ($defaults['fecha_desde'] ?? '')));
        $to = $this->normalizeDate((string) $request->query('fecha_hasta', (string) ($defaults['fecha_hasta'] ?? '')));
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $filters = [
            'selected_branch' => $selectedBranch === 'all' ? 'all' : (int) $selectedBranch,
            'branch_ids' => $selectedBranch === 'all' ? $allowedBranchIds : [(int) $selectedBranch],
            'fecha_desde' => $from,
            'fecha_hasta' => $to,
            'almacen_id' => max(0, (int) $request->integer('almacen_id', 0)),
            'categoria_id' => max(0, (int) $request->integer('categoria_id', 0)),
            'estado' => $this->normalizeState((string) $request->query('estado', '')),
            'moneda' => $this->normalizeCurrency((string) $request->query('moneda', '')),
            'q' => trim((string) $request->query('q', '')),
        ];
        $filters['raw_filters'] = [
            'sucursal_id' => $selectedBranch === 'all' ? 'all' : (int) $selectedBranch,
            'fecha_desde' => $from,
            'fecha_hasta' => $to,
            'almacen_id' => (int) $filters['almacen_id'],
            'categoria_id' => (int) $filters['categoria_id'],
            'estado' => (string) $filters['estado'],
            'moneda' => (string) $filters['moneda'],
            'q' => (string) $filters['q'],
        ];

        if ($includePagination) {
            $filters['page'] = max(1, (int) $request->integer('page', 1));
            $filters['per_page'] = max(10, min(self::MAX_PER_PAGE, (int) $request->integer('per_page', self::DEFAULT_PER_PAGE)));
            $filters['raw_filters']['page'] = (int) $filters['page'];
            $filters['raw_filters']['per_page'] = (int) $filters['per_page'];
        }

        return $filters;
    }

    private function resolveDefaultFilters(Request $request, array $allowedBranchIds, bool $allowAllBranches): array
    {
        $currentBranch = $this->resolveCurrentBranchId($request);
        $branchDefault = $allowAllBranches && count($allowedBranchIds) > 1
            ? 'all'
            : (string) ($currentBranch && in_array($currentBranch, $allowedBranchIds, true) ? $currentBranch : (int) ($allowedBranchIds[0] ?? 0));

        $now = Carbon::now();

        return [
            'sucursal_id' => $branchDefault,
            'fecha_desde' => $now->copy()->startOfMonth()->toDateString(),
            'fecha_hasta' => $now->copy()->toDateString(),
            'almacen_id' => '',
            'categoria_id' => '',
            'estado' => '',
            'moneda' => '',
            'q' => '',
        ];
    }

    private function buildDashboardPayload(array $filters): array
    {
        $stockRows = $this->buildStockRows($filters);
        $movementRows = $this->buildMovementRows($filters);
        $valueByCurrency = $this->buildCurrencyTotals($stockRows, 'valor_total_value');
        $quantityTotal = round((float) $stockRows->sum('cantidad_value'), 4);
        $entries = $movementRows->where('tipo', 'entrada');
        $outputs = $movementRows->where('tipo', 'salida');
        $signedMovement = round((float) $movementRows->sum('cantidad_signed_value'), 4);
        $stateCounts = $stockRows->groupBy('estado')->map->count();
        $missingStockRows = $stockRows->filter(static fn (array $row): bool => (string) ($row['stock_source'] ?? '') === 'missing');

        $branches = $stockRows
            ->groupBy('sucursal_label')
            ->map(function (Collection $rows, string $label): array {
                $quantity = round((float) $rows->sum('cantidad_value'), 4);

                return [
                    'label' => $label !== '' ? $label : 'Sin sucursal',
                    'value' => $quantity,
                    'value_label' => $this->formatQuantity($quantity),
                    'count' => $rows->pluck('producto_id')->unique()->count(),
                ];
            })
            ->sortByDesc('value')
            ->take(8)
            ->values()
            ->all();

        $warehouses = $stockRows
            ->groupBy('almacen_label')
            ->map(function (Collection $rows, string $label): array {
                $quantity = round((float) $rows->sum('cantidad_value'), 4);

                return [
                    'label' => $label !== '' ? $label : 'Sin almacen',
                    'value' => $quantity,
                    'value_label' => $this->formatQuantity($quantity),
                    'count' => $rows->count(),
                ];
            })
            ->sortByDesc('value')
            ->take(8)
            ->values()
            ->all();

        $states = collect($this->stateOptions())
            ->map(function (array $state) use ($stateCounts): array {
                $count = (int) ($stateCounts[$state['value']] ?? 0);

                return [
                    'label' => (string) $state['label'],
                    'value' => $count,
                    'value_label' => $count . ' registros',
                    'count' => $count,
                ];
            })
            ->filter(static fn (array $row): bool => (int) $row['value'] > 0)
            ->values()
            ->all();

        $daily = $movementRows
            ->groupBy(fn (array $row): string => substr((string) ($row['fecha'] ?? ''), 0, 10))
            ->map(function (Collection $rows, string $date): array {
                $quantity = round((float) $rows->sum('cantidad_signed_value'), 4);

                return [
                    'label' => $date,
                    'short_label' => $this->formatDayShortLabel($date),
                    'value' => $quantity,
                    'value_label' => $this->formatQuantity($quantity),
                    'count' => $rows->count(),
                ];
            })
            ->sortBy('label')
            ->values()
            ->all();

        $criticalRanking = $stockRows
            ->filter(static fn (array $row): bool => in_array((string) $row['estado'], ['agotado', 'bajo_minimo'], true))
            ->sortBy([
                ['estado_weight', 'desc'],
                ['brecha_minimo_value', 'desc'],
                ['producto_nombre', 'asc'],
            ])
            ->take(8)
            ->map(fn (array $row): array => [
                'label' => (string) $row['producto_nombre'],
                'metric_label' => (string) $row['cantidad_label'],
                'support_label' => trim((string) $row['almacen_label'] . ' | Min. ' . $row['stock_min_label'] . (($row['stock_source'] ?? 'stock') !== 'stock' ? ' | ' . (string) ($row['stock_source_label'] ?? '') : '')),
                'badge' => (string) $row['estado_label'],
            ])
            ->values()
            ->all();

        $valueRanking = $stockRows
            ->sortByDesc('valor_total_value')
            ->take(8)
            ->map(fn (array $row): array => [
                'label' => (string) $row['producto_nombre'],
                'metric_label' => (string) $row['valor_total_label'],
                'support_label' => trim((string) $row['almacen_label'] . ' | ' . $row['cantidad_label']),
                'badge' => (string) $row['moneda'],
            ])
            ->values()
            ->all();

        return [
            'summary' => [
                'stock_items' => $stockRows->count(),
                'products_count' => $stockRows->pluck('producto_id')->unique()->count(),
                'warehouses_count' => $stockRows->pluck('almacen_id')->unique()->filter(static fn ($value): bool => (int) $value > 0)->count(),
                'quantity_total' => $quantityTotal,
                'quantity_total_label' => $this->formatQuantity($quantityTotal),
                'inventory_value' => $valueByCurrency,
                'inventory_value_label' => $this->formatCurrencyTotals($valueByCurrency),
                'low_stock' => (int) ($stateCounts['bajo_minimo'] ?? 0),
                'out_stock' => (int) ($stateCounts['agotado'] ?? 0),
                'healthy_stock' => (int) ($stateCounts['disponible'] ?? 0),
                'overstock_stock' => (int) ($stateCounts['excedente'] ?? 0),
                'missing_stock_rows' => $missingStockRows->count(),
                'movements_count' => $movementRows->count(),
                'entries_count' => $entries->count(),
                'outputs_count' => $outputs->count(),
                'movement_balance_label' => $this->formatQuantity($signedMovement),
            ],
            'charts' => [
                'daily' => ['series_label' => 'Movimiento neto diario', 'points' => $daily],
                'branches' => ['series_label' => 'Existencias por sucursal', 'points' => $branches],
                'warehouses' => ['series_label' => 'Existencias por almacen', 'points' => $warehouses],
                'states' => ['series_label' => 'Estado del inventario', 'points' => $states],
            ],
            'rankings' => [
                'critical' => $criticalRanking,
                'value' => $valueRanking,
            ],
            'insights' => $this->buildInsights($stockRows, $movementRows, $valueByCurrency),
            'generated_at' => now()->format('Y-m-d H:i:s'),
        ];
    }

    private function buildPreviewPayload(array $filters): array
    {
        $rows = $this->buildStockRows($filters);
        $detailRows = $rows->take(self::PREVIEW_MAX_ROWS)->values();

        return [
            'detail_chunks' => $detailRows->chunk(self::PREVIEW_ROWS_PER_PAGE)->values()->all(),
            'detail_count' => $detailRows->count(),
            'truncated' => $rows->count() > self::PREVIEW_MAX_ROWS,
            'filters_snapshot' => [
                ['label' => 'Sucursal', 'value' => $this->resolveSelectedBranchesLabel($filters['branch_ids'] ?? [])],
                ['label' => 'Periodo mov.', 'value' => $this->formatDateLabel((string) ($filters['fecha_desde'] ?? '')) . ' - ' . $this->formatDateLabel((string) ($filters['fecha_hasta'] ?? ''))],
                ['label' => 'Almacen', 'value' => $this->resolveWarehouseLabel((int) ($filters['almacen_id'] ?? 0))],
                ['label' => 'Categoria', 'value' => $this->resolveCategoryLabel((int) ($filters['categoria_id'] ?? 0))],
                ['label' => 'Estado', 'value' => $this->stateLabel((string) ($filters['estado'] ?? ''))],
                ['label' => 'Moneda', 'value' => trim((string) ($filters['moneda'] ?? '')) !== '' ? (string) $filters['moneda'] : 'Todas'],
            ],
            'title' => 'Reporte de inventario 360',
            'subtitle' => 'Stock actual, valor por moneda, alertas operativas y movimientos del periodo.',
        ];
    }

    private function buildStockRows(array $filters): Collection
    {
        $query = DB::table('stock as st')
            ->join('almacenes as a', 'a.id', '=', 'st.almacen_id')
            ->join('sucursales as su', 'su.id', '=', 'a.sucursal_id')
            ->join('productos as p', 'p.id', '=', 'st.producto_id')
            ->leftJoin('producto_categorias as c', 'c.id', '=', 'p.categoria_id')
            ->whereIn('a.sucursal_id', $filters['branch_ids'] ?? [])
            ->select([
                'st.almacen_id',
                'st.producto_id',
                'st.cantidad',
                'st.costo_promedio',
                'st.actualizado_en',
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
                'p.stock_max as producto_stock_max',
                'p.activo as producto_activo',
                'p.tipo_producto as producto_tipo',
                'p.modo_composicion as producto_modo_composicion',
                'c.id as categoria_id',
                'c.nombre as categoria_nombre',
            ]);

        if ((int) ($filters['almacen_id'] ?? 0) > 0) {
            $query->where('st.almacen_id', '=', (int) $filters['almacen_id']);
        }
        if ((int) ($filters['categoria_id'] ?? 0) > 0) {
            $query->where('p.categoria_id', '=', (int) $filters['categoria_id']);
        }
        if (trim((string) ($filters['moneda'] ?? '')) !== '') {
            $query->whereRaw('UPPER(COALESCE(p.moneda, "VES")) = ?', [(string) $filters['moneda']]);
        }
        $this->applySearch($query, $filters, ['p.sku', 'p.nombre', 'a.codigo', 'a.nombre', 'su.codigo', 'su.nombre', 'c.nombre']);

        $rows = $query
            ->orderBy('su.nombre')
            ->orderBy('a.nombre')
            ->orderBy('p.nombre')
            ->get()
            ->map(fn (object $row): array => $this->mapStockRow($row))
            ->filter(fn (array $row): bool => !$this->isComponentDrivenProduct($row['tipo_producto'] ?? null, $row['modo_composicion'] ?? null));

        $rows = $rows->concat($this->buildComponentDrivenRows($filters));

        $rows = $rows->concat($this->buildMissingStockRows($filters));

        return $rows
            ->filter(function (array $row) use ($filters): bool {
                $state = trim((string) ($filters['estado'] ?? ''));

                return $state === '' || (string) $row['estado'] === $state;
            })
            ->sortBy([
                ['estado_weight', 'desc'],
                ['producto_nombre', 'asc'],
                ['sucursal_label', 'asc'],
                ['almacen_label', 'asc'],
            ])
            ->values();
    }

    private function buildMissingStockRows(array $filters): Collection
    {
        $branchIds = collect($filters['branch_ids'] ?? [])
            ->map(static fn ($value): int => (int) $value)
            ->filter(static fn (int $value): bool => $value > 0)
            ->values()
            ->all();

        if ($branchIds === []) {
            return collect();
        }

        $query = DB::table('productos as p')
            ->leftJoin('producto_categorias as c', 'c.id', '=', 'p.categoria_id')
            ->whereNotExists(function ($builder) use ($filters, $branchIds): void {
                $builder
                    ->select(DB::raw(1))
                    ->from('stock as st')
                    ->join('almacenes as a', 'a.id', '=', 'st.almacen_id')
                    ->whereColumn('st.producto_id', 'p.id')
                    ->whereIn('a.sucursal_id', $branchIds);

                if ((int) ($filters['almacen_id'] ?? 0) > 0) {
                    $builder->where('st.almacen_id', '=', (int) $filters['almacen_id']);
                }
            })
            ->select([
                'p.id as producto_id',
                'p.sku as producto_sku',
                'p.nombre as producto_nombre',
                'p.unidad as producto_unidad',
                'p.moneda as producto_moneda',
                'p.costo_base as producto_costo_base',
                'p.stock_min as producto_stock_min',
                'p.stock_max as producto_stock_max',
                'p.activo as producto_activo',
                'p.tipo_producto as producto_tipo',
                'p.modo_composicion as producto_modo_composicion',
                'c.id as categoria_id',
                'c.nombre as categoria_nombre',
            ]);

        if (Schema::hasColumn('productos', 'activo')) {
            $query->where('p.activo', '=', 1);
        }
        if ((int) ($filters['categoria_id'] ?? 0) > 0) {
            $query->where('p.categoria_id', '=', (int) $filters['categoria_id']);
        }
        if (trim((string) ($filters['moneda'] ?? '')) !== '') {
            $query->whereRaw('UPPER(COALESCE(p.moneda, "VES")) = ?', [(string) $filters['moneda']]);
        }
        $this->applySearch($query, $filters, ['p.sku', 'p.nombre', 'c.nombre']);

        return $query
            ->orderBy('p.nombre')
            ->get()
            ->reject(fn (object $row): bool => $this->isComponentDrivenProduct($row->producto_tipo ?? null, $row->producto_modo_composicion ?? null))
            ->map(fn (object $row): array => $this->mapMissingStockRow($row, $filters))
            ->values();
    }

    private function buildComponentDrivenRows(array $filters): Collection
    {
        if (!Schema::hasTable('producto_componentes')) {
            return collect();
        }

        $branchIds = collect($filters['branch_ids'] ?? [])
            ->map(static fn ($value): int => (int) $value)
            ->filter(static fn (int $value): bool => $value > 0)
            ->values()
            ->all();

        if ($branchIds === []) {
            return collect();
        }

        $query = DB::table('productos as p')
            ->leftJoin('producto_categorias as c', 'c.id', '=', 'p.categoria_id')
            ->where('p.tipo_producto', '=', 'compuesto')
            ->select([
                'p.id as producto_id',
                'p.sku as producto_sku',
                'p.nombre as producto_nombre',
                'p.unidad as producto_unidad',
                'p.moneda as producto_moneda',
                'p.costo_base as producto_costo_base',
                'p.stock_min as producto_stock_min',
                'p.stock_max as producto_stock_max',
                'p.activo as producto_activo',
                'p.tipo_producto as producto_tipo',
                'p.modo_composicion as producto_modo_composicion',
                'c.id as categoria_id',
                'c.nombre as categoria_nombre',
            ]);

        if (Schema::hasColumn('productos', 'activo')) {
            $query->where('p.activo', '=', 1);
        }
        if ((int) ($filters['categoria_id'] ?? 0) > 0) {
            $query->where('p.categoria_id', '=', (int) $filters['categoria_id']);
        }
        if (trim((string) ($filters['moneda'] ?? '')) !== '') {
            $query->whereRaw('UPPER(COALESCE(p.moneda, "VES")) = ?', [(string) $filters['moneda']]);
        }
        $this->applySearch($query, $filters, ['p.sku', 'p.nombre', 'c.nombre']);

        $products = $query
            ->orderBy('p.nombre')
            ->get()
            ->filter(fn (object $row): bool => $this->isComponentDrivenProduct($row->producto_tipo ?? null, $row->producto_modo_composicion ?? null))
            ->values();

        if ($products->isEmpty()) {
            return collect();
        }

        $composition = $this->resolveProductCompositionMap($products->pluck('producto_id')->all());
        $componentIds = collect($composition)
            ->flatMap(static fn (array $meta): array => array_map('intval', array_keys((array) ($meta['componentes'] ?? []))))
            ->filter(static fn (int $value): bool => $value > 0)
            ->unique()
            ->values()
            ->all();

        $warehouseMap = $this->resolveFilteredWarehouseMap($filters);
        $componentRows = collect();
        if ($componentIds !== []) {
            $componentQuery = DB::table('stock as st')
                ->join('almacenes as a', 'a.id', '=', 'st.almacen_id')
                ->whereIn('a.sucursal_id', $branchIds)
                ->whereIn('st.producto_id', $componentIds)
                ->selectRaw('st.almacen_id, st.producto_id, SUM(st.cantidad) as cantidad_total')
                ->groupBy('st.almacen_id', 'st.producto_id');

            if ((int) ($filters['almacen_id'] ?? 0) > 0) {
                $componentQuery->where('st.almacen_id', '=', (int) $filters['almacen_id']);
            }

            $componentRows = $componentQuery->get();
        }

        $stockIndex = [];
        $warehousePresenceByProduct = [];
        foreach ($componentRows as $row) {
            $warehouseId = (int) ($row->almacen_id ?? 0);
            $productId = (int) ($row->producto_id ?? 0);
            if ($warehouseId <= 0 || $productId <= 0) {
                continue;
            }

            $stockIndex[$warehouseId][$productId] = round((float) ($row->cantidad_total ?? 0), InventoryNumberFormatter::QUANTITY_DECIMALS);
            $warehousePresenceByProduct[$productId][$warehouseId] = true;
        }

        $rows = collect();
        foreach ($products as $product) {
            $productId = (int) ($product->producto_id ?? 0);
            $meta = $composition[$productId] ?? [
                'unidad' => $product->producto_unidad ?? null,
                'componentes' => [],
            ];
            $components = (array) ($meta['componentes'] ?? []);

            if ($components === []) {
                $selectedWarehouseMeta = (int) ($filters['almacen_id'] ?? 0) > 0
                    ? ($warehouseMap[(int) $filters['almacen_id']] ?? null)
                    : null;
                $rows->push($this->mapComponentDrivenMissingRow($product, $filters, $selectedWarehouseMeta, true));
                continue;
            }

            $warehouseIds = collect(array_keys($components))
                ->flatMap(fn (int $componentId): array => array_map('intval', array_keys((array) ($warehousePresenceByProduct[$componentId] ?? []))))
                ->filter(static fn (int $value): bool => $value > 0)
                ->unique()
                ->values()
                ->all();

            if ((int) ($filters['almacen_id'] ?? 0) > 0) {
                $warehouseIds = [(int) $filters['almacen_id']];
            }

            if ($warehouseIds === []) {
                $selectedWarehouseMeta = (int) ($filters['almacen_id'] ?? 0) > 0
                    ? ($warehouseMap[(int) $filters['almacen_id']] ?? null)
                    : null;
                $rows->push($this->mapComponentDrivenMissingRow($product, $filters, $selectedWarehouseMeta, false));
                continue;
            }

            foreach ($warehouseIds as $warehouseId) {
                $warehouseMeta = $warehouseMap[$warehouseId] ?? null;
                $derived = $this->calculateDerivedComponentStock($product, $components, $warehouseId, $stockIndex);
                $rows->push($this->mapComponentDrivenRow($product, $filters, $warehouseMeta, $derived, count($components)));
            }
        }

        return $rows->values();
    }

    private function buildMovementRows(array $filters): Collection
    {
        if (!Schema::hasTable('inventario_movimientos')) {
            return collect();
        }

        $query = DB::table('inventario_movimientos as m')
            ->join('almacenes as a', 'a.id', '=', 'm.almacen_id')
            ->join('sucursales as su', 'su.id', '=', 'a.sucursal_id')
            ->join('productos as p', 'p.id', '=', 'm.producto_id')
            ->leftJoin('producto_categorias as c', 'c.id', '=', 'p.categoria_id')
            ->whereIn('a.sucursal_id', $filters['branch_ids'] ?? [])
            ->whereBetween(DB::raw('DATE(m.created_at)'), [(string) $filters['fecha_desde'], (string) $filters['fecha_hasta']])
            ->select([
                'm.id',
                'm.tipo',
                'm.cantidad',
                'm.costo_unitario',
                'm.total',
                'm.referencia_documento',
                'm.created_at',
                'a.id as almacen_id',
                'a.codigo as almacen_codigo',
                'a.nombre as almacen_nombre',
                'su.codigo as sucursal_codigo',
                'su.nombre as sucursal_nombre',
                'p.id as producto_id',
                'p.sku as producto_sku',
                'p.nombre as producto_nombre',
                'p.unidad as producto_unidad',
                'p.moneda as producto_moneda',
                'c.id as categoria_id',
                'c.nombre as categoria_nombre',
            ]);

        if ((int) ($filters['almacen_id'] ?? 0) > 0) {
            $query->where('m.almacen_id', '=', (int) $filters['almacen_id']);
        }
        if ((int) ($filters['categoria_id'] ?? 0) > 0) {
            $query->where('p.categoria_id', '=', (int) $filters['categoria_id']);
        }
        if (trim((string) ($filters['moneda'] ?? '')) !== '') {
            $query->whereRaw('UPPER(COALESCE(p.moneda, "VES")) = ?', [(string) $filters['moneda']]);
        }
        $this->applySearch($query, $filters, ['p.sku', 'p.nombre', 'a.codigo', 'a.nombre', 'su.codigo', 'su.nombre', 'm.tipo', 'm.referencia_documento', 'c.nombre']);

        return $query
            ->orderByDesc('m.created_at')
            ->orderByDesc('m.id')
            ->get()
            ->map(fn (object $row): array => $this->mapMovementRow($row))
            ->values();
    }

    private function mapStockRow(object $row): array
    {
        $unit = trim((string) ($row->producto_unidad ?? ''));
        $quantity = round((float) ($row->cantidad ?? 0), 4);
        $cost = round((float) ($row->costo_promedio ?? 0), 2);
        $value = round($quantity * $cost, 2);
        $stockMin = round((float) ($row->producto_stock_min ?? 0), 4);
        $stockMax = round((float) ($row->producto_stock_max ?? 0), 4);
        $currency = $this->normalizeCurrency((string) ($row->producto_moneda ?? 'VES')) ?: 'VES';
        $state = $this->resolveStockState($quantity, $stockMin, $stockMax);
        $type = trim((string) ($row->producto_tipo ?? 'simple'));
        $mode = trim((string) ($row->producto_modo_composicion ?? 'stock_propio'));

        return [
            'almacen_id' => (int) $row->almacen_id,
            'producto_id' => (int) $row->producto_id,
            'producto_sku' => trim((string) ($row->producto_sku ?? '')),
            'producto_nombre' => trim((string) ($row->producto_nombre ?? 'Producto')),
            'producto_unidad' => $unit !== '' ? $unit : null,
            'producto_activo' => (bool) ($row->producto_activo ?? true),
            'tipo_producto' => $type,
            'modo_composicion' => $mode,
            'categoria_id' => $row->categoria_id !== null ? (int) $row->categoria_id : null,
            'categoria_nombre' => trim((string) ($row->categoria_nombre ?? 'Sin categoria')),
            'sucursal_label' => $this->joinLabel($row->sucursal_codigo ?? '', $row->sucursal_nombre ?? ''),
            'almacen_label' => $this->joinLabel($row->almacen_codigo ?? '', $row->almacen_nombre ?? ''),
            'almacen_activo' => (bool) ($row->almacen_activo ?? true),
            'moneda' => $currency,
            'cantidad_value' => $quantity,
            'cantidad_label' => $this->formatQuantity($quantity, $unit),
            'costo_promedio_value' => $cost,
            'costo_promedio_label' => $this->formatMoney($cost, $currency),
            'valor_total_value' => $value,
            'valor_total_label' => $this->formatMoney($value, $currency),
            'stock_min_value' => $stockMin,
            'stock_min_label' => $this->formatQuantity($stockMin, $unit),
            'stock_max_value' => $stockMax,
            'stock_max_label' => $this->formatQuantity($stockMax, $unit),
            'brecha_minimo_value' => $stockMin > 0 ? max(0, $stockMin - $quantity) : 0,
            'estado' => $state['value'],
            'estado_label' => $state['label'],
            'estado_badge' => $state['badge'],
            'estado_weight' => $state['weight'],
            'stock_source' => 'stock',
            'stock_source_label' => 'Stock fisico del almacen',
            'actualizado_el' => $row->actualizado_en ? $this->formatDateTimeLabel((string) $row->actualizado_en) : null,
        ];
    }

    private function mapMissingStockRow(object $row, array $filters): array
    {
        $unit = trim((string) ($row->producto_unidad ?? ''));
        $quantity = 0.0;
        $cost = round((float) ($row->producto_costo_base ?? 0), 2);
        $stockMin = round((float) ($row->producto_stock_min ?? 0), 4);
        $stockMax = round((float) ($row->producto_stock_max ?? 0), 4);
        $currency = $this->normalizeCurrency((string) ($row->producto_moneda ?? 'VES')) ?: 'VES';
        $state = $this->resolveStockState($quantity, $stockMin, $stockMax);
        $type = trim((string) ($row->producto_tipo ?? 'simple'));
        $mode = trim((string) ($row->producto_modo_composicion ?? 'stock_propio'));

        return [
            'almacen_id' => (int) ($filters['almacen_id'] ?? 0),
            'producto_id' => (int) ($row->producto_id ?? 0),
            'producto_sku' => trim((string) ($row->producto_sku ?? '')),
            'producto_nombre' => trim((string) ($row->producto_nombre ?? 'Producto')),
            'producto_unidad' => $unit !== '' ? $unit : null,
            'producto_activo' => (bool) ($row->producto_activo ?? true),
            'tipo_producto' => $type,
            'modo_composicion' => $mode,
            'categoria_id' => $row->categoria_id !== null ? (int) $row->categoria_id : null,
            'categoria_nombre' => trim((string) ($row->categoria_nombre ?? 'Sin categoria')),
            'sucursal_label' => $this->resolveSyntheticBranchLabel($filters),
            'almacen_label' => $this->resolveSyntheticWarehouseLabel($filters),
            'almacen_activo' => false,
            'moneda' => $currency,
            'cantidad_value' => $quantity,
            'cantidad_label' => $this->formatQuantity($quantity, $unit),
            'costo_promedio_value' => $cost,
            'costo_promedio_label' => $this->formatMoney($cost, $currency),
            'valor_total_value' => 0.0,
            'valor_total_label' => $this->formatMoney(0.0, $currency),
            'stock_min_value' => $stockMin,
            'stock_min_label' => $this->formatQuantity($stockMin, $unit),
            'stock_max_value' => $stockMax,
            'stock_max_label' => $this->formatQuantity($stockMax, $unit),
            'brecha_minimo_value' => $stockMin > 0 ? max(0, $stockMin - $quantity) : 0,
            'estado' => $state['value'],
            'estado_label' => $state['label'],
            'estado_badge' => $state['badge'],
            'estado_weight' => $state['weight'],
            'stock_source' => 'missing',
            'stock_source_label' => 'Sin fila de stock en este filtro',
            'actualizado_el' => null,
        ];
    }

    private function mapComponentDrivenRow(object $row, array $filters, ?array $warehouseMeta, array $derived, int $componentsTotal): array
    {
        $unit = trim((string) ($row->producto_unidad ?? ''));
        $quantity = round((float) ($derived['stock_disponible'] ?? 0), 4);
        $cost = round((float) ($row->producto_costo_base ?? 0), 2);
        $value = round($quantity * $cost, 2);
        $stockMin = round((float) ($row->producto_stock_min ?? 0), 4);
        $stockMax = round((float) ($row->producto_stock_max ?? 0), 4);
        $currency = $this->normalizeCurrency((string) ($row->producto_moneda ?? 'VES')) ?: 'VES';
        $state = $this->resolveStockState($quantity, $stockMin, $stockMax);
        $branchLabel = $warehouseMeta['sucursal_label'] ?? $this->resolveSyntheticBranchLabel($filters);
        $warehouseLabel = $warehouseMeta['almacen_label'] ?? 'Calculado por componentes';
        $componentsNote = (bool) ($derived['compuesto_sin_componentes'] ?? false)
            ? 'Compuesto sin componentes configurados'
            : 'Disponible por componentes del almacen';

        return [
            'almacen_id' => (int) ($warehouseMeta['id'] ?? ($filters['almacen_id'] ?? 0)),
            'producto_id' => (int) ($row->producto_id ?? 0),
            'producto_sku' => trim((string) ($row->producto_sku ?? '')),
            'producto_nombre' => trim((string) ($row->producto_nombre ?? 'Producto')),
            'producto_unidad' => $unit !== '' ? $unit : null,
            'producto_activo' => (bool) ($row->producto_activo ?? true),
            'tipo_producto' => trim((string) ($row->producto_tipo ?? 'compuesto')),
            'modo_composicion' => trim((string) ($row->producto_modo_composicion ?? 'descontar_componentes')),
            'categoria_id' => $row->categoria_id !== null ? (int) $row->categoria_id : null,
            'categoria_nombre' => trim((string) ($row->categoria_nombre ?? 'Sin categoria')),
            'sucursal_label' => $branchLabel,
            'almacen_label' => $warehouseLabel,
            'almacen_activo' => (bool) ($warehouseMeta['activo'] ?? false),
            'moneda' => $currency,
            'cantidad_value' => $quantity,
            'cantidad_label' => $this->formatQuantity($quantity, $unit),
            'costo_promedio_value' => $cost,
            'costo_promedio_label' => $this->formatMoney($cost, $currency),
            'valor_total_value' => $value,
            'valor_total_label' => $this->formatMoney($value, $currency),
            'stock_min_value' => $stockMin,
            'stock_min_label' => $this->formatQuantity($stockMin, $unit),
            'stock_max_value' => $stockMax,
            'stock_max_label' => $this->formatQuantity($stockMax, $unit),
            'brecha_minimo_value' => $stockMin > 0 ? max(0, $stockMin - $quantity) : 0,
            'estado' => $state['value'],
            'estado_label' => $state['label'],
            'estado_badge' => $state['badge'],
            'estado_weight' => $state['weight'],
            'stock_source' => 'componentes',
            'stock_source_label' => $componentsNote,
            'componentes_total' => $componentsTotal,
            'compuesto_sin_componentes' => (bool) ($derived['compuesto_sin_componentes'] ?? false),
            'actualizado_el' => null,
        ];
    }

    private function mapComponentDrivenMissingRow(object $row, array $filters, ?array $warehouseMeta, bool $withoutComponents): array
    {
        $mapped = $this->mapComponentDrivenRow(
            $row,
            $filters,
            $warehouseMeta,
            [
                'stock_disponible' => 0.0,
                'compuesto_sin_componentes' => $withoutComponents,
            ],
            $withoutComponents ? 0 : 0
        );

        if ($withoutComponents) {
            $mapped['estado_label'] = 'Sin componentes';
            $mapped['stock_source_label'] = 'Compuesto sin componentes configurados';
        } else {
            $mapped['stock_source_label'] = 'Sin stock util de componentes en este filtro';
        }

        return $mapped;
    }

    private function calculateDerivedComponentStock(object $row, array $components, int $warehouseId, array $stockIndex): array
    {
        $parentUnit = trim((string) ($row->producto_unidad ?? ''));
        $maxUnitsByStockAvailable = null;

        foreach ($components as $componentProductId => $requiredPerUnitRaw) {
            $componentId = (int) $componentProductId;
            $requiredPerUnit = round((float) $requiredPerUnitRaw, InventoryNumberFormatter::QUANTITY_DECIMALS);
            if ($componentId <= 0 || $requiredPerUnit <= 0) {
                continue;
            }

            $componentStockAvailable = round((float) ($stockIndex[$warehouseId][$componentId] ?? 0), InventoryNumberFormatter::QUANTITY_DECIMALS);
            $unitsByAvailable = InventoryNumberFormatter::normalizeDerivedQuantity(max(0, $componentStockAvailable / $requiredPerUnit), $parentUnit !== '' ? $parentUnit : null);

            $maxUnitsByStockAvailable = $maxUnitsByStockAvailable === null
                ? $unitsByAvailable
                : min($maxUnitsByStockAvailable, $unitsByAvailable);
        }

        return [
            'stock_disponible' => max(0, (float) ($maxUnitsByStockAvailable ?? 0)),
            'compuesto_sin_componentes' => false,
        ];
    }

    private function resolveFilteredWarehouseMap(array $filters): array
    {
        if (!Schema::hasTable('almacenes')) {
            return [];
        }

        $query = DB::table('almacenes as a')
            ->join('sucursales as su', 'su.id', '=', 'a.sucursal_id')
            ->whereIn('a.sucursal_id', $filters['branch_ids'] ?? [])
            ->select([
                'a.id',
                'a.codigo as almacen_codigo',
                'a.nombre as almacen_nombre',
                'a.activo',
                'su.codigo as sucursal_codigo',
                'su.nombre as sucursal_nombre',
            ]);

        if ((int) ($filters['almacen_id'] ?? 0) > 0) {
            $query->where('a.id', '=', (int) $filters['almacen_id']);
        }

        return $query
            ->orderBy('su.nombre')
            ->orderBy('a.nombre')
            ->get()
            ->mapWithKeys(fn (object $row): array => [
                (int) $row->id => [[
                    'id' => (int) $row->id,
                    'almacen_label' => $this->joinLabel($row->almacen_codigo ?? '', $row->almacen_nombre ?? ''),
                    'sucursal_label' => $this->joinLabel($row->sucursal_codigo ?? '', $row->sucursal_nombre ?? ''),
                    'activo' => (bool) ($row->activo ?? true),
                ]],
            ])
            ->all();
    }

    private function mapMovementRow(object $row): array
    {
        $type = Str::lower(trim((string) ($row->tipo ?? 'ajuste')));
        $quantity = round((float) ($row->cantidad ?? 0), 4);
        $signed = match ($type) {
            'salida' => -abs($quantity),
            default => $quantity,
        };
        $unit = trim((string) ($row->producto_unidad ?? ''));
        $currency = $this->normalizeCurrency((string) ($row->producto_moneda ?? 'VES')) ?: 'VES';

        return [
            'id' => (int) $row->id,
            'tipo' => $type,
            'tipo_label' => $this->movementTypeLabel($type),
            'fecha' => $row->created_at ? date('Y-m-d H:i:s', strtotime((string) $row->created_at)) : '',
            'fecha_label' => $row->created_at ? $this->formatDateTimeLabel((string) $row->created_at) : '-',
            'cantidad_signed_value' => $signed,
            'cantidad_signed_label' => ($signed > 0 ? '+' : ($signed < 0 ? '-' : '')) . $this->formatQuantity(abs($signed), $unit),
            'total_value' => round((float) ($row->total ?? 0), 2),
            'total_label' => $this->formatMoney((float) ($row->total ?? 0), $currency),
            'moneda' => $currency,
            'producto_id' => (int) $row->producto_id,
            'producto_sku' => trim((string) ($row->producto_sku ?? '')),
            'producto_nombre' => trim((string) ($row->producto_nombre ?? 'Producto')),
            'categoria_nombre' => trim((string) ($row->categoria_nombre ?? 'Sin categoria')),
            'sucursal_label' => $this->joinLabel($row->sucursal_codigo ?? '', $row->sucursal_nombre ?? ''),
            'almacen_label' => $this->joinLabel($row->almacen_codigo ?? '', $row->almacen_nombre ?? ''),
            'referencia' => trim((string) ($row->referencia_documento ?? '')),
        ];
    }

    private function buildCurrencyTotals(Collection $rows, string $field): array
    {
        return $rows
            ->groupBy('moneda')
            ->map(function (Collection $currencyRows, string $currency) use ($field): array {
                $amount = round((float) $currencyRows->sum($field), 2);

                return [
                    'moneda' => $currency !== '' ? $currency : 'VES',
                    'amount' => $amount,
                    'label' => $this->formatMoney($amount, $currency !== '' ? $currency : 'VES'),
                ];
            })
            ->sortKeys()
            ->values()
            ->all();
    }

    private function buildInsights(Collection $stockRows, Collection $movementRows, array $valueByCurrency): array
    {
        $critical = $stockRows->filter(static fn (array $row): bool => in_array((string) $row['estado'], ['agotado', 'bajo_minimo'], true))->count();
        $missingStock = $stockRows->filter(static fn (array $row): bool => (string) ($row['stock_source'] ?? '') === 'missing')->count();
        $dominantBranch = $stockRows
            ->groupBy('sucursal_label')
            ->map(static fn (Collection $rows): float => (float) $rows->sum('cantidad_value'))
            ->sortDesc()
            ->keys()
            ->first();
        $movementBalance = round((float) $movementRows->sum('cantidad_signed_value'), 4);
        $topCurrency = collect($valueByCurrency)->sortByDesc('amount')->first();

        return [
            [
                'title' => $critical > 0 ? 'Atencion de reposicion' : 'Inventario estable',
                'body' => $critical > 0
                    ? "{$critical} productos del filtro estan agotados o bajo minimo; conviene priorizar reposicion y ajustes."
                    : 'No hay alertas criticas con los filtros actuales.',
            ],
            [
                'title' => $missingStock > 0 ? 'Cobertura incompleta' : 'Concentracion operativa',
                'body' => $missingStock > 0
                    ? "{$missingStock} productos no tienen existencia registrada en la sucursal o almacen filtrado."
                    : ($dominantBranch
                        ? "La mayor existencia filtrada esta concentrada en {$dominantBranch}."
                        : 'No hay existencias suficientes para determinar concentracion.'),
            ],
            [
                'title' => 'Lectura de valor',
                'body' => $topCurrency
                    ? 'El mayor valor de inventario filtrado esta en ' . (string) ($topCurrency['label'] ?? '0,00') . '.'
                    : 'Sin valor de inventario disponible para los filtros actuales.',
            ],
            [
                'title' => 'Movimiento neto',
                'body' => 'El periodo muestra un balance neto de ' . $this->formatQuantity($movementBalance) . ' unidades.',
            ],
        ];
    }

    private function isComponentDrivenProduct(mixed $tipoProducto, mixed $modoComposicion): bool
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

    private function applySearch($query, array $filters, array $columns): void
    {
        $search = trim((string) ($filters['q'] ?? ''));
        if ($search === '') {
            return;
        }

        $query->where(function ($builder) use ($columns, $search): void {
            foreach ($columns as $column) {
                $builder->orWhere($column, 'like', '%' . $search . '%');
            }
        });
    }

    private function resolveWarehouseOptions(array $branchIds): Collection
    {
        if (!Schema::hasTable('almacenes')) {
            return collect();
        }

        return DB::table('almacenes as a')
            ->join('sucursales as su', 'su.id', '=', 'a.sucursal_id')
            ->whereIn('a.sucursal_id', $branchIds)
            ->orderByDesc('a.activo')
            ->orderBy('su.nombre')
            ->orderBy('a.nombre')
            ->get(['a.id', 'a.codigo', 'a.nombre', 'a.activo', 'su.codigo as sucursal_codigo', 'su.nombre as sucursal_nombre'])
            ->map(fn (object $row): array => [
                'value' => (int) $row->id,
                'label' => $this->joinLabel($row->codigo ?? '', $row->nombre ?? '') . ' (' . $this->joinLabel($row->sucursal_codigo ?? '', $row->sucursal_nombre ?? '') . ')',
                'activo' => (bool) $row->activo,
            ])
            ->values();
    }

    private function resolveCategoryOptions(): Collection
    {
        if (!Schema::hasTable('producto_categorias')) {
            return collect();
        }

        $query = DB::table('producto_categorias')->orderBy('nombre');
        if (Schema::hasColumn('producto_categorias', 'activo')) {
            $query->where('activo', '=', 1);
        }

        return $query->get(['id', 'nombre'])
            ->map(static fn (object $row): array => ['value' => (int) $row->id, 'label' => trim((string) $row->nombre)])
            ->values();
    }

    private function resolveCurrencyOptions(array $branchIds): Collection
    {
        return DB::table('productos')
            ->when(Schema::hasColumn('productos', 'activo'), static fn ($query) => $query->where('activo', '=', 1))
            ->selectRaw('DISTINCT UPPER(COALESCE(moneda, "VES")) as moneda')
            ->pluck('moneda')
            ->map(fn ($value): string => $this->normalizeCurrency((string) $value) ?: 'VES')
            ->filter()
            ->unique()
            ->sort()
            ->map(static fn (string $currency): array => ['value' => $currency, 'label' => $currency])
            ->values();
    }

    private function stateOptions(): array
    {
        return [
            ['value' => 'disponible', 'label' => 'Disponible'],
            ['value' => 'bajo_minimo', 'label' => 'Bajo minimo'],
            ['value' => 'agotado', 'label' => 'Agotado'],
            ['value' => 'excedente', 'label' => 'Sobre maximo'],
        ];
    }

    private function resolveStockState(float $quantity, float $stockMin, float $stockMax): array
    {
        if ($quantity <= 0) {
            return ['value' => 'agotado', 'label' => 'Agotado', 'badge' => 'is-danger', 'weight' => 4];
        }
        if ($stockMin > 0 && $quantity < $stockMin) {
            return ['value' => 'bajo_minimo', 'label' => 'Bajo minimo', 'badge' => 'is-warning', 'weight' => 3];
        }
        if ($stockMax > 0 && $quantity > $stockMax) {
            return ['value' => 'excedente', 'label' => 'Sobre maximo', 'badge' => 'is-neutral', 'weight' => 2];
        }

        return ['value' => 'disponible', 'label' => 'Disponible', 'badge' => 'is-success', 'weight' => 1];
    }

    private function normalizeState(string $state): string
    {
        $normalized = Str::lower(trim($state));

        return in_array($normalized, collect($this->stateOptions())->pluck('value')->all(), true) ? $normalized : '';
    }

    private function stateLabel(string $state): string
    {
        $normalized = $this->normalizeState($state);
        if ($normalized === '') {
            return 'Todos';
        }

        return (string) (collect($this->stateOptions())->firstWhere('value', $normalized)['label'] ?? 'Todos');
    }

    private function movementTypeLabel(string $type): string
    {
        return match (Str::lower(trim($type))) {
            'entrada' => 'Entradas',
            'salida' => 'Salidas',
            'transferencia' => 'Transferencias',
            default => 'Ajustes',
        };
    }

    private function normalizeCurrency(string $currency): string
    {
        $normalized = Str::upper(trim($currency));
        if ($normalized === '' || $normalized === 'VEF') {
            return $normalized === 'VEF' ? 'VES' : '';
        }

        return $normalized;
    }

    private function normalizeDate(string $value): string
    {
        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return Carbon::now()->toDateString();
        }
    }

    private function formatDayShortLabel(string $date): string
    {
        try {
            return Carbon::parse($date)->format('d/m');
        } catch (\Throwable) {
            return $date;
        }
    }

    private function formatDateLabel(string $date): string
    {
        try {
            return Carbon::parse($date)->format('d/m/Y');
        } catch (\Throwable) {
            return $date !== '' ? $date : '-';
        }
    }

    private function formatDateTimeLabel(string $date): string
    {
        try {
            return Carbon::parse($date)->format('d/m/Y H:i');
        } catch (\Throwable) {
            return $date;
        }
    }

    private function formatQuantity(float $value, ?string $unit = null): string
    {
        $decimals = abs($value - round($value)) > 0.0001 ? 2 : 0;
        $label = number_format($value, $decimals, ',', '.');
        $unit = trim((string) $unit);

        return $unit !== '' ? "{$label} {$unit}" : $label;
    }

    private function formatMoney(float $value, string $currency): string
    {
        return number_format($value, 2, ',', '.') . ' ' . ($this->normalizeCurrency($currency) ?: 'VES');
    }

    private function formatCurrencyTotals(array $totals): string
    {
        $labels = collect($totals)
            ->map(static fn (array $row): string => trim((string) ($row['label'] ?? '')))
            ->filter()
            ->values()
            ->all();

        return $labels !== [] ? implode(' | ', $labels) : '0,00';
    }

    private function joinLabel(mixed $code, mixed $name): string
    {
        $parts = array_values(array_filter([
            trim((string) $code),
            trim((string) $name),
        ], static fn (string $value): bool => $value !== ''));

        return $parts !== [] ? implode(' | ', $parts) : '-';
    }

    private function resolveAllowedBranches(Request $request, array $roleNames): Collection
    {
        if (!Schema::hasTable('sucursales')) {
            return collect();
        }

        if ($this->isManagerRole($roleNames)) {
            $query = DB::table('sucursales')->orderBy('nombre');
            if (Schema::hasColumn('sucursales', 'activo')) {
                $query->where('activo', '=', 1);
            }

            return $query->get(['id', 'codigo', 'nombre'])->map(fn (object $row): array => $this->mapBranchRow($row))->values();
        }

        $branchId = $this->resolveCurrentBranchId($request);
        if ($branchId === null || $branchId <= 0) {
            return collect();
        }

        $row = DB::table('sucursales')->where('id', '=', $branchId)->first(['id', 'codigo', 'nombre']);

        return $row ? collect([$this->mapBranchRow($row)]) : collect();
    }

    private function mapBranchRow(object $row): array
    {
        $label = $this->joinLabel($row->codigo ?? '', $row->nombre ?? '');

        return [
            'id' => (int) ($row->id ?? 0),
            'codigo' => trim((string) ($row->codigo ?? '')),
            'nombre' => trim((string) ($row->nombre ?? '')),
            'label' => $label !== '-' ? $label : ('Sucursal #' . (int) ($row->id ?? 0)),
        ];
    }

    private function resolveCurrentBranchId(Request $request): ?int
    {
        $user = $request->user();

        return $user && isset($user->sucursal_id) && (int) $user->sucursal_id > 0 ? (int) $user->sucursal_id : null;
    }

    private function resolveRoleNames(?int $userId): array
    {
        if ($userId === null || $userId <= 0 || !Schema::hasTable('roles') || !Schema::hasTable('user_roles')) {
            return [];
        }

        $roleFk = Schema::hasColumn('user_roles', 'role_id') ? 'role_id' : (Schema::hasColumn('user_roles', 'rol_id') ? 'rol_id' : null);
        $roleName = Schema::hasColumn('roles', 'nombre') ? 'nombre' : (Schema::hasColumn('roles', 'name') ? 'name' : null);
        if ($roleFk === null || $roleName === null) {
            return [];
        }

        return DB::table('roles as r')
            ->join('user_roles as ur', 'ur.' . $roleFk, '=', 'r.id')
            ->where('ur.user_id', '=', $userId)
            ->pluck('r.' . $roleName)
            ->map(static fn ($value): string => trim((string) $value))
            ->filter()
            ->values()
            ->all();
    }

    private function isManagerRole(array $roleNames): bool
    {
        foreach ($roleNames as $roleName) {
            if (in_array(Str::lower(trim((string) $roleName)), ['admin', 'supervisor'], true)) {
                return true;
            }
        }

        return false;
    }

    private function resolveSelectedBranchesLabel(array $branchIds): string
    {
        if ($branchIds === [] || !Schema::hasTable('sucursales')) {
            return 'Todas';
        }

        $labels = DB::table('sucursales')
            ->whereIn('id', $branchIds)
            ->orderBy('nombre')
            ->get(['id', 'codigo', 'nombre'])
            ->map(fn (object $row): string => $this->mapBranchRow($row)['label'])
            ->values()
            ->all();

        return $labels !== [] ? implode(' / ', $labels) : 'Todas';
    }

    private function resolveSyntheticBranchLabel(array $filters): string
    {
        $label = $this->resolveSelectedBranchesLabel($filters['branch_ids'] ?? []);

        return $label !== '' ? $label : 'Sucursales filtradas';
    }

    private function resolveSyntheticWarehouseLabel(array $filters): string
    {
        $warehouseId = (int) ($filters['almacen_id'] ?? 0);
        if ($warehouseId > 0) {
            return $this->resolveWarehouseLabel($warehouseId);
        }

        return 'Sin existencia registrada';
    }

    private function resolveWarehouseLabel(int $warehouseId): string
    {
        if ($warehouseId <= 0 || !Schema::hasTable('almacenes')) {
            return 'Todos';
        }

        $row = DB::table('almacenes')->where('id', '=', $warehouseId)->first(['codigo', 'nombre']);

        return $row ? $this->joinLabel($row->codigo ?? '', $row->nombre ?? '') : 'Todos';
    }

    private function resolveCategoryLabel(int $categoryId): string
    {
        if ($categoryId <= 0 || !Schema::hasTable('producto_categorias')) {
            return 'Todas';
        }

        $name = DB::table('producto_categorias')->where('id', '=', $categoryId)->value('nombre');

        return trim((string) $name) !== '' ? trim((string) $name) : 'Todas';
    }

    private function resolveCompany(): array
    {
        if (!Schema::hasTable('empresa_configuraciones')) {
            return [
                'nombre_comercial' => 'Empresa',
                'razon_social' => '',
                'documento_fiscal' => '',
                'telefono_principal' => '',
                'email' => '',
                'sitio_web' => '',
                'direccion_fiscal' => '',
                'slogan' => '',
                'logo_data_uri' => null,
            ];
        }

        $company = EmpresaConfiguracion::query()->firstOrCreate(['codigo' => self::COMPANY_CODE], ['pais' => 'Venezuela', 'activo' => true]);
        $logoPath = trim((string) ($company->logo_path ?? ''));
        $normalizedLogo = $logoPath !== '' ? str_replace('\\', '/', $logoPath) : null;
        $logoFullPath = $normalizedLogo !== null ? public_path($normalizedLogo) : null;

        return [
            'nombre_comercial' => trim((string) ($company->nombre_comercial ?? '')),
            'razon_social' => trim((string) ($company->razon_social ?? '')),
            'documento_fiscal' => trim((string) ($company->documento_fiscal ?? '')),
            'telefono_principal' => trim((string) ($company->telefono_principal ?? '')),
            'email' => trim((string) ($company->email ?? '')),
            'sitio_web' => trim((string) ($company->sitio_web ?? '')),
            'direccion_fiscal' => trim((string) ($company->direccion_fiscal ?? '')),
            'slogan' => trim((string) ($company->slogan ?? '')),
            'logo_data_uri' => $logoFullPath !== null && is_file($logoFullPath) ? $this->buildFileDataUri($logoFullPath) : null,
        ];
    }

    private function buildFileDataUri(string $path): ?string
    {
        $contents = is_file($path) ? @file_get_contents($path) : false;
        if ($contents === false || $contents === '') {
            return null;
        }

        $mime = match (strtolower((string) pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'svg' => 'image/svg+xml',
            default => 'image/png',
        };

        return 'data:' . $mime . ';base64,' . base64_encode($contents);
    }

    private function decodeDataUriBinary(string $value): ?string
    {
        $raw = trim($value);
        if ($raw === '') {
            return null;
        }
        if (!str_starts_with($raw, 'data:')) {
            return $raw;
        }

        $parts = explode(',', $raw, 2);
        if (count($parts) !== 2 || !str_contains($parts[0], ';base64')) {
            return null;
        }

        $binary = base64_decode($parts[1], true);

        return is_string($binary) && $binary !== '' ? $binary : null;
    }

    private function buildPdfWithEmbeddedImages(array $pages, float $pageWidthPt, float $pageHeightPt): string
    {
        $objects = [];
        $pageObjectIds = [];
        $nextObjectId = 3;

        foreach ($pages as $placements) {
            $pageObjectId = $nextObjectId++;
            $contentObjectId = $nextObjectId++;
            $pageObjectIds[] = $pageObjectId;
            $imageEntries = [];
            $content = '';

            foreach ($placements as $index => $placement) {
                $imageName = 'Im' . ($index + 1);
                $imageObjectId = $nextObjectId++;
                $imageEntries[] = ['name' => $imageName, 'object_id' => $imageObjectId];
                $image = $placement['image'];
                $binary = (string) ($image['binary'] ?? '');
                $objects[$imageObjectId] = $imageObjectId . ' 0 obj << /Type /XObject /Subtype /Image /Width ' . max(1, (int) ($image['width'] ?? 1)) . ' /Height ' . max(1, (int) ($image['height'] ?? 1)) . ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' . strlen($binary) . " >> stream\n" . $binary . "\nendstream endobj";
                $content .= sprintf("q\n%.3F 0 0 %.3F %.3F %.3F cm\n/%s Do\nQ\n", (float) ($placement['width_pt'] ?? 0.0), (float) ($placement['height_pt'] ?? 0.0), (float) ($placement['x_pt'] ?? 0.0), (float) ($placement['y_pt'] ?? 0.0), $imageName);
            }

            $resources = '/XObject << ' . collect($imageEntries)->map(static fn (array $entry): string => '/' . $entry['name'] . ' ' . $entry['object_id'] . ' 0 R')->implode(' ') . ' >>';
            $objects[$contentObjectId] = $contentObjectId . ' 0 obj << /Length ' . strlen($content) . " >> stream\n" . $content . "endstream endobj";
            $objects[$pageObjectId] = $pageObjectId . ' 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . sprintf('%.3F %.3F', $pageWidthPt, $pageHeightPt) . '] /Contents ' . $contentObjectId . ' 0 R /Resources << ' . $resources . ' >> >> endobj';
        }

        $objects[1] = '1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj';
        $objects[2] = '2 0 obj << /Type /Pages /Count ' . count($pageObjectIds) . ' /Kids [' . collect($pageObjectIds)->map(static fn (int $id): string => $id . ' 0 R')->implode(' ') . '] >> endobj';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $objectId => $object) {
            $offsets[$objectId] = strlen($pdf);
            $pdf .= $object . "\n";
        }

        $maxObjectId = max(array_keys($objects));
        $xrefStart = strlen($pdf);
        $pdf .= "xref\n0 " . ($maxObjectId + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $maxObjectId; $i++) {
            $pdf .= sprintf('%010d 00000 n ', $offsets[$i] ?? 0) . "\n";
        }
        $pdf .= 'trailer << /Size ' . ($maxObjectId + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefStart}\n%%EOF";

        return $pdf;
    }

    private function mmToPdfPoints(float $mm): float
    {
        return round($mm * 72 / 25.4, 3);
    }
}
