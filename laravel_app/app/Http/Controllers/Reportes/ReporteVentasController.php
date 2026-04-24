<?php

namespace App\Http\Controllers\Reportes;

use App\Http\Controllers\Controller;
use App\Models\EmpresaConfiguracion;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReporteVentasController extends Controller
{
    private const DEFAULT_PER_PAGE = 25;
    private const MAX_PER_PAGE = 100;
    private const PREVIEW_MAX_ROWS = 180;
    private const PREVIEW_ROWS_PER_PAGE = 14;
    private const COMPANY_CODE = 'principal';

    public function index(Request $request): View
    {
        return view('reportes.ventas.index');
    }

    public function options(Request $request): JsonResponse
    {
        if (!$this->supportsSalesReporting()) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro la estructura necesaria para reportes de ventas.',
            ], 503);
        }

        $roleNames = $this->resolveRoleNames((int) ($request->user()?->id ?? 0));
        $allowedBranches = $this->resolveAllowedBranches($request, $roleNames);
        if ($allowedBranches->isEmpty()) {
            return response()->json([
                'ok' => false,
                'message' => 'No tienes sucursales disponibles para consultar reportes de ventas.',
            ], 403);
        }

        $allowedBranchIds = $allowedBranches
            ->pluck('id')
            ->map(static fn ($value): int => (int) $value)
            ->filter(static fn (int $value): bool => $value > 0)
            ->values()
            ->all();

        $defaults = $this->resolveDefaultFilters($request, $allowedBranchIds, $this->isManagerRole($roleNames));

        return response()->json([
            'ok' => true,
            'data' => [
                'sucursales' => $allowedBranches->values()->all(),
                'tipos_documento' => $this->resolveDocumentTypeOptions($allowedBranchIds)->values()->all(),
                'monedas' => $this->resolveCurrencyOptions($allowedBranchIds)->values()->all(),
                'allow_all_branches' => $this->isManagerRole($roleNames) && count($allowedBranchIds) > 1,
                'defaults' => $defaults,
            ],
        ]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        if (!$this->supportsSalesReporting()) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro la estructura necesaria para reportes de ventas.',
            ], 503);
        }

        $filtersResult = $this->resolveFilters($request);
        if ($filtersResult instanceof JsonResponse) {
            return $filtersResult;
        }

        return response()->json([
            'ok' => true,
            'data' => $this->buildDashboardPayload($filtersResult),
        ]);
    }

    public function list(Request $request): JsonResponse
    {
        if (!$this->supportsSalesReporting()) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro la estructura necesaria para reportes de ventas.',
            ], 503);
        }

        $filtersResult = $this->resolveFilters($request);
        if ($filtersResult instanceof JsonResponse) {
            return $filtersResult;
        }
        $filters = $filtersResult;
        $amountContext = $this->resolveAmountContext($filters);

        $query = $this->applySalesListSelects($this->buildSalesBaseQuery($filters));
        $paginator = $query
            ->orderByDesc('v.fecha')
            ->orderByDesc('v.id')
            ->paginate(
                (int) $filters['per_page'],
                ['*'],
                'page',
                (int) $filters['page']
            );

        $rows = collect($paginator->items())
            ->map(fn (object $row): array => $this->mapSaleListRow($row, $amountContext))
            ->values()
            ->all();

        return response()->json([
            'ok' => true,
            'rows' => $rows,
            'meta' => [
                'current_page' => (int) $paginator->currentPage(),
                'last_page' => (int) $paginator->lastPage(),
                'per_page' => (int) $paginator->perPage(),
                'total' => (int) $paginator->total(),
                'filters' => $filters['raw_filters'],
            ],
        ]);
    }

    public function preview(Request $request): View|JsonResponse
    {
        if (!$this->supportsSalesReporting()) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro la estructura necesaria para generar la vista previa del reporte.',
            ], 503);
        }

        $filtersResult = $this->resolveFilters($request, false);
        if ($filtersResult instanceof JsonResponse) {
            return $filtersResult;
        }
        $filters = $filtersResult;

        $dashboard = $this->buildDashboardPayload($filters);
        $previewPayload = $this->buildPreviewPayload($filters, $dashboard);

        return view('reportes.ventas.preview', [
            'filters' => $filters,
            'dashboard' => $dashboard,
            'preview' => $previewPayload,
            'company' => $this->resolveCompany(),
            'autoDownload' => $request->boolean('download'),
            'pdfUrl' => route('reportes.ventas.pdf'),
            'downloadFilename' => 'reporte-ventas-360-' . now()->format('Ymd-His') . '.pdf',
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
                'image' => [
                    'binary' => $binary,
                    'width' => 1240,
                    'height' => 1754,
                ],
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

        $binary = $this->buildPdfWithEmbeddedImages(
            $preparedPages,
            $this->mmToPdfPoints(210.0),
            $this->mmToPdfPoints(297.0)
        );

        $filename = trim((string) $request->input('filename', 'reporte-ventas-360-' . now()->format('Ymd-His') . '.pdf'));
        if (!Str::endsWith(Str::lower($filename), '.pdf')) {
            $filename .= '.pdf';
        }

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . str_replace('"', '', $filename) . '"',
        ]);
    }

    private function supportsSalesReporting(): bool
    {
        return Schema::hasTable('ventas');
    }

    /**
     * @return array<string, mixed>|JsonResponse
     */
    private function resolveFilters(Request $request, bool $includePagination = true): array|JsonResponse
    {
        $roleNames = $this->resolveRoleNames((int) ($request->user()?->id ?? 0));
        $allowedBranches = $this->resolveAllowedBranches($request, $roleNames);
        if ($allowedBranches->isEmpty()) {
            return response()->json([
                'ok' => false,
                'message' => 'No tienes sucursales disponibles para consultar reportes de ventas.',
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
        $selectedBranchRaw = trim((string) $request->query('sucursal_id', (string) ($defaults['sucursal_id'] ?? '')));

        if ($selectedBranchRaw === '') {
            $selectedBranchRaw = (string) ($defaults['sucursal_id'] ?? '');
        }

        $selectedBranch = $selectedBranchRaw;
        if ($selectedBranchRaw === 'all' && !$canUseAllBranches) {
            $selectedBranch = (string) ($defaults['sucursal_id'] ?? '');
        }

        if ($selectedBranch !== 'all') {
            $selectedBranchId = (int) $selectedBranch;
            if ($selectedBranchId <= 0 || !in_array($selectedBranchId, $allowedBranchIds, true)) {
                $selectedBranchId = is_numeric((string) ($defaults['sucursal_id'] ?? '')) ? (int) $defaults['sucursal_id'] : (int) ($allowedBranchIds[0] ?? 0);
            }
            $selectedBranch = (string) $selectedBranchId;
        }

        $dateFrom = $this->normalizeDate((string) $request->query('fecha_desde', (string) ($defaults['fecha_desde'] ?? '')));
        $dateTo = $this->normalizeDate((string) $request->query('fecha_hasta', (string) ($defaults['fecha_hasta'] ?? '')));
        if ($dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $documentType = trim((string) $request->query('tipo_documento', ''));
        $currency = Str::upper(trim((string) $request->query('moneda', '')));
        $search = trim((string) $request->query('q', ''));

        $filters = [
            'selected_branch' => $selectedBranch === 'all' ? 'all' : (int) $selectedBranch,
            'branch_ids' => $selectedBranch === 'all' ? $allowedBranchIds : [(int) $selectedBranch],
            'fecha_desde' => $dateFrom,
            'fecha_hasta' => $dateTo,
            'tipo_documento' => $documentType,
            'moneda' => $currency,
            'q' => $search,
            'raw_filters' => [
                'sucursal_id' => $selectedBranch === 'all' ? 'all' : (int) $selectedBranch,
                'fecha_desde' => $dateFrom,
                'fecha_hasta' => $dateTo,
                'tipo_documento' => $documentType,
                'moneda' => $currency,
                'q' => $search,
            ],
        ];

        if ($includePagination) {
            $filters['page'] = max(1, (int) $request->integer('page', 1));
            $filters['per_page'] = max(10, min(self::MAX_PER_PAGE, (int) $request->integer('per_page', self::DEFAULT_PER_PAGE)));
            $filters['raw_filters']['page'] = (int) $filters['page'];
            $filters['raw_filters']['per_page'] = (int) $filters['per_page'];
        }

        return $filters;
    }

    /**
     * @param  array<int, int>  $allowedBranchIds
     * @return array<string, mixed>
     */
    private function resolveDefaultFilters(Request $request, array $allowedBranchIds, bool $allowAllBranches): array
    {
        $from = now()->startOfMonth()->format('Y-m-d');
        $to = now()->format('Y-m-d');
        $currentBranch = $this->resolveCurrentBranchId($request);

        $selectedBranch = 'all';
        if (!$allowAllBranches || count($allowedBranchIds) <= 1) {
            $selectedBranch = (string) ($currentBranch && in_array($currentBranch, $allowedBranchIds, true)
                ? $currentBranch
                : (int) ($allowedBranchIds[0] ?? 0));
        }

        return [
            'sucursal_id' => $selectedBranch,
            'fecha_desde' => $from,
            'fecha_hasta' => $to,
            'tipo_documento' => '',
            'moneda' => '',
            'q' => '',
            'per_page' => self::DEFAULT_PER_PAGE,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function buildDashboardPayload(array $filters): array
    {
        $baseQuery = $this->buildSalesBaseQuery($filters);
        $amountContext = $this->resolveAmountContext($filters);
        $amountExpression = $this->salesAmountExpression($amountContext);
        $branchCodeSelect = Schema::hasTable('sucursales') && Schema::hasColumn('sucursales', 'codigo')
            ? 'MAX(s.codigo) as sucursal_codigo'
            : "'' as sucursal_codigo";
        $branchNameSelect = Schema::hasTable('sucursales') && Schema::hasColumn('sucursales', 'nombre')
            ? 'MAX(s.nombre) as sucursal_nombre'
            : "'' as sucursal_nombre";
        $summaryAggregate = (clone $baseQuery)
            ->selectRaw('COUNT(*) as total_ventas')
            ->selectRaw('COALESCE(SUM(COALESCE(v.total, 0)), 0) as total_nativo')
            ->selectRaw('COALESCE(SUM(' . $amountExpression . '), 0) as total_comparable')
            ->first();

        $totalSales = (int) ($summaryAggregate->total_ventas ?? 0);
        $totalComparable = round((float) ($summaryAggregate->total_comparable ?? 0), 2);
        $totalNative = round((float) ($summaryAggregate->total_nativo ?? 0), 2);

        $uniqueCustomers = $this->countDistinctCustomerIds($baseQuery);
        $unitsSold = $this->sumUnitsSold($filters);
        $averageTicket = $totalSales > 0 ? round($totalComparable / $totalSales, 2) : 0.0;

        $dailyRows = (clone $baseQuery)
            ->selectRaw("DATE(v.fecha) as period")
            ->selectRaw('COUNT(*) as ventas')
            ->selectRaw('COALESCE(SUM(' . $amountExpression . '), 0) as total')
            ->groupBy(DB::raw('DATE(v.fecha)'))
            ->orderBy(DB::raw('DATE(v.fecha)'))
            ->get();

        $branchRows = (clone $baseQuery)
            ->selectRaw('v.sucursal_id')
            ->selectRaw($branchCodeSelect)
            ->selectRaw($branchNameSelect)
            ->selectRaw('COUNT(*) as ventas')
            ->selectRaw('COALESCE(SUM(' . $amountExpression . '), 0) as total')
            ->groupBy('v.sucursal_id')
            ->orderByDesc(DB::raw('COALESCE(SUM(' . $amountExpression . '), 0)'))
            ->limit(6)
            ->get();

        $documentRows = (clone $baseQuery)
            ->selectRaw('COALESCE(v.tipo_documento, "") as tipo_documento')
            ->selectRaw('COUNT(*) as ventas')
            ->selectRaw('COALESCE(SUM(' . $amountExpression . '), 0) as total')
            ->groupBy('v.tipo_documento')
            ->orderByDesc('ventas')
            ->limit(6)
            ->get();

        $topProducts = $this->resolveTopProducts($filters, $amountContext);
        $topClients = $this->resolveTopClients($baseQuery, $amountExpression);

        $charts = [
            'daily' => [
                'title' => 'Evolucion diaria',
                'subtitle' => 'Ventas emitidas por dia dentro del rango seleccionado.',
                'series_label' => (string) ($amountContext['series_label'] ?? 'Monto'),
                'points' => $dailyRows->map(fn (object $row): array => [
                    'label' => trim((string) ($row->period ?? '')),
                    'short_label' => $this->formatDayShortLabel((string) ($row->period ?? '')),
                    'value' => round((float) ($row->total ?? 0), 2),
                    'value_label' => $this->formatMoney((float) ($row->total ?? 0)),
                    'count' => (int) ($row->ventas ?? 0),
                ])->values()->all(),
            ],
            'branches' => [
                'title' => 'Comparacion por sucursal',
                'subtitle' => 'Peso comercial de las sucursales disponibles en el filtro.',
                'series_label' => (string) ($amountContext['series_label'] ?? 'Monto'),
                'points' => $branchRows->map(function (object $row): array {
                    $label = trim(implode(' | ', array_values(array_filter([
                        trim((string) ($row->sucursal_codigo ?? '')),
                        trim((string) ($row->sucursal_nombre ?? '')),
                    ], static fn ($value): bool => $value !== ''))));

                    return [
                        'label' => $label !== '' ? $label : ('Sucursal #' . (int) ($row->sucursal_id ?? 0)),
                        'value' => round((float) ($row->total ?? 0), 2),
                        'value_label' => $this->formatMoney((float) ($row->total ?? 0)),
                        'count' => (int) ($row->ventas ?? 0),
                    ];
                })->values()->all(),
            ],
            'documents' => [
                'title' => 'Mezcla por documento',
                'subtitle' => 'Distribucion de tipos documentales emitidos.',
                'series_label' => 'Participacion',
                'points' => $documentRows->map(function (object $row) use ($totalSales): array {
                    $count = (int) ($row->ventas ?? 0);
                    $share = $totalSales > 0 ? round(($count / $totalSales) * 100, 1) : 0.0;

                    return [
                        'label' => $this->normalizeDocumentLabel((string) ($row->tipo_documento ?? '')),
                        'value' => $share,
                        'value_label' => number_format($share, 1, ',', '.') . '%',
                        'count' => $count,
                    ];
                })->values()->all(),
            ],
        ];

        $insights = $this->buildInsights($charts, $topProducts, $topClients, $averageTicket, $amountContext, $uniqueCustomers);

        return [
            'summary' => [
                'sales_count' => $totalSales,
                'sales_count_label' => number_format($totalSales, 0, ',', '.'),
                'comparable_total' => number_format($totalComparable, 2, '.', ''),
                'comparable_total_label' => $this->formatMoney($totalComparable),
                'comparable_caption' => (string) ($amountContext['summary_label'] ?? 'Monto comparable'),
                'native_total' => number_format($totalNative, 2, '.', ''),
                'native_total_label' => $this->formatMoney($totalNative),
                'average_ticket' => number_format($averageTicket, 2, '.', ''),
                'average_ticket_label' => $this->formatMoney($averageTicket),
                'average_ticket_caption' => (string) ($amountContext['summary_label'] ?? 'Ticket promedio'),
                'customers_count' => $uniqueCustomers,
                'customers_count_label' => number_format($uniqueCustomers, 0, ',', '.'),
                'units_sold' => number_format($unitsSold, 2, '.', ''),
                'units_sold_label' => number_format($unitsSold, 2, ',', '.'),
                'currencies' => $amountContext['currencies'] ?? [],
                'mode' => $amountContext['mode'] ?? 'native',
            ],
            'charts' => $charts,
            'rankings' => [
                'products' => [
                    'title' => 'Top productos',
                    'subtitle' => 'Productos con mayor traccion dentro del periodo.',
                    'items' => $topProducts,
                ],
                'clients' => [
                    'title' => 'Top clientes',
                    'subtitle' => 'Clientes con mayor aporte comercial.',
                    'items' => $topClients,
                ],
            ],
            'insights' => $insights,
            'generated_at' => now()->format('Y-m-d H:i:s'),
            'amount_context' => $amountContext,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array<string, mixed>  $dashboard
     * @return array<string, mixed>
     */
    private function buildPreviewPayload(array $filters, array $dashboard): array
    {
        $query = $this->applySalesListSelects($this->buildSalesBaseQuery($filters));
        $allRowsCount = (clone $query)->count();
        $detailRows = $query
            ->orderByDesc('v.fecha')
            ->orderByDesc('v.id')
            ->limit(self::PREVIEW_MAX_ROWS)
            ->get()
            ->map(fn (object $row): array => $this->mapPreviewDetailRow($row, $dashboard['amount_context'] ?? []))
            ->values();

        return [
            'detail_chunks' => $detailRows->chunk(self::PREVIEW_ROWS_PER_PAGE)->values()->all(),
            'detail_count' => $detailRows->count(),
            'truncated' => $allRowsCount > self::PREVIEW_MAX_ROWS,
            'filters_snapshot' => [
                ['label' => 'Sucursal', 'value' => $this->resolveSelectedBranchesLabel($filters['branch_ids'] ?? [])],
                ['label' => 'Desde', 'value' => $this->formatDateLabel((string) ($filters['fecha_desde'] ?? ''))],
                ['label' => 'Hasta', 'value' => $this->formatDateLabel((string) ($filters['fecha_hasta'] ?? ''))],
                ['label' => 'Documento', 'value' => trim((string) ($filters['tipo_documento'] ?? '')) !== '' ? $this->normalizeDocumentLabel((string) $filters['tipo_documento']) : 'Todos'],
                ['label' => 'Moneda', 'value' => trim((string) ($filters['moneda'] ?? '')) !== '' ? Str::upper((string) $filters['moneda']) : 'Todas'],
                ['label' => 'Busqueda', 'value' => trim((string) ($filters['q'] ?? '')) !== '' ? (string) $filters['q'] : 'Sin texto libre'],
            ],
            'title' => 'Reporte de ventas 360',
            'subtitle' => 'Analitica comercial consolidada de ventas emitidas.',
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function resolveAmountContext(array $filters): array
    {
        $query = $this->buildSalesBaseQuery($filters);
        $salesCount = (int) (clone $query)->count();
        $currencies = $this->resolveCurrenciesFromFilteredSales($query);
        $hasComparableUsd = false;

        if (Schema::hasColumn('ventas', 'total_usd') && $salesCount > 0) {
            $usdMetrics = (clone $query)
                ->selectRaw('SUM(CASE WHEN v.total_usd IS NOT NULL THEN 1 ELSE 0 END) as non_null_usd_count')
                ->selectRaw('COALESCE(SUM(ABS(COALESCE(v.total_usd, 0))), 0) as usd_absolute_total')
                ->first();

            $nonNullUsd = (int) ($usdMetrics->non_null_usd_count ?? 0);
            $usdAbsoluteTotal = (float) ($usdMetrics->usd_absolute_total ?? 0);
            $hasComparableUsd = $nonNullUsd === $salesCount && $usdAbsoluteTotal > 0.00001;
        }

        if ($hasComparableUsd) {
            return [
                'mode' => 'usd',
                'field' => 'total_usd',
                'summary_label' => 'USD homologado',
                'series_label' => 'Monto homologado USD',
                'currencies' => $currencies,
            ];
        }

        if (count($currencies) <= 1) {
            $currency = $currencies[0] ?? 'VES';
            return [
                'mode' => 'native_single',
                'field' => 'total',
                'summary_label' => 'Total nativo ' . $currency,
                'series_label' => 'Monto nativo ' . $currency,
                'currencies' => $currencies,
            ];
        }

        return [
            'mode' => 'native_mixed',
            'field' => 'total',
            'summary_label' => 'Total nativo mixto',
            'series_label' => 'Monto nativo mixto',
            'currencies' => $currencies,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function buildSalesBaseQuery(array $filters): Builder
    {
        $query = DB::table('ventas as v');

        $hasClientes = Schema::hasTable('clientes');
        $hasSucursales = Schema::hasTable('sucursales');
        $canJoinClientes = $hasClientes && Schema::hasColumn('ventas', 'cliente_id');
        $canJoinSucursales = $hasSucursales && Schema::hasColumn('ventas', 'sucursal_id');

        if ($canJoinClientes) {
            $query->leftJoin('clientes as c', 'c.id', '=', 'v.cliente_id');
        }
        if ($canJoinSucursales) {
            $query->leftJoin('sucursales as s', 's.id', '=', 'v.sucursal_id');
        }

        if (Schema::hasColumn('ventas', 'estado')) {
            $query->where('v.estado', '=', 'emitida');
        }

        if (($filters['branch_ids'] ?? []) !== [] && Schema::hasColumn('ventas', 'sucursal_id')) {
            $query->whereIn('v.sucursal_id', array_map(static fn ($value): int => (int) $value, (array) $filters['branch_ids']));
        }

        if (trim((string) ($filters['fecha_desde'] ?? '')) !== '' && Schema::hasColumn('ventas', 'fecha')) {
            $query->whereDate('v.fecha', '>=', (string) $filters['fecha_desde']);
        }
        if (trim((string) ($filters['fecha_hasta'] ?? '')) !== '' && Schema::hasColumn('ventas', 'fecha')) {
            $query->whereDate('v.fecha', '<=', (string) $filters['fecha_hasta']);
        }
        if (trim((string) ($filters['tipo_documento'] ?? '')) !== '' && Schema::hasColumn('ventas', 'tipo_documento')) {
            $query->where('v.tipo_documento', '=', (string) $filters['tipo_documento']);
        }
        if (trim((string) ($filters['moneda'] ?? '')) !== '' && Schema::hasColumn('ventas', 'moneda')) {
            $query->where('v.moneda', '=', (string) $filters['moneda']);
        }

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $customerDocumentColumn = $canJoinClientes
                ? $this->resolveFirstExistingColumn('clientes', ['rif', 'documento_fiscal', 'cedula'])
                : null;
            $customerNameColumn = $canJoinClientes
                ? $this->resolveFirstExistingColumn('clientes', ['razon_social', 'nombre', 'name'])
                : null;
            $branchCodeColumn = $canJoinSucursales && Schema::hasColumn('sucursales', 'codigo') ? 'codigo' : null;
            $branchNameColumn = $canJoinSucursales && Schema::hasColumn('sucursales', 'nombre') ? 'nombre' : null;

            $query->where(function (Builder $builder) use ($search, $customerDocumentColumn, $customerNameColumn, $branchCodeColumn, $branchNameColumn): void {
                if (Schema::hasColumn('ventas', 'documento_numero')) {
                    $builder->orWhere('v.documento_numero', 'like', '%' . $search . '%');
                }
                if (Schema::hasColumn('ventas', 'tipo_documento')) {
                    $builder->orWhere('v.tipo_documento', 'like', '%' . $search . '%');
                }
                if ($customerDocumentColumn !== null) {
                    $builder->orWhere('c.' . $customerDocumentColumn, 'like', '%' . $search . '%');
                }
                if ($customerNameColumn !== null) {
                    $builder->orWhere('c.' . $customerNameColumn, 'like', '%' . $search . '%');
                }
                if ($branchCodeColumn !== null) {
                    $builder->orWhere('s.' . $branchCodeColumn, 'like', '%' . $search . '%');
                }
                if ($branchNameColumn !== null) {
                    $builder->orWhere('s.' . $branchNameColumn, 'like', '%' . $search . '%');
                }
            });
        }

        return $query;
    }

    private function applySalesListSelects(Builder $query): Builder
    {
        $canJoinClientes = Schema::hasTable('clientes') && Schema::hasColumn('ventas', 'cliente_id');
        $canJoinSucursales = Schema::hasTable('sucursales') && Schema::hasColumn('ventas', 'sucursal_id');
        $customerDocumentColumn = $canJoinClientes ? $this->resolveFirstExistingColumn('clientes', ['rif', 'documento_fiscal', 'cedula']) : null;
        $customerNameColumn = $canJoinClientes ? $this->resolveFirstExistingColumn('clientes', ['razon_social', 'nombre', 'name']) : null;
        $branchCodeColumn = $canJoinSucursales && Schema::hasColumn('sucursales', 'codigo') ? 'codigo' : null;
        $branchNameColumn = $canJoinSucursales && Schema::hasColumn('sucursales', 'nombre') ? 'nombre' : null;

        return $query->select([
            'v.id',
            Schema::hasColumn('ventas', 'sucursal_id') ? 'v.sucursal_id' : DB::raw('NULL as sucursal_id'),
            Schema::hasColumn('ventas', 'cliente_id') ? 'v.cliente_id' : DB::raw('NULL as cliente_id'),
            Schema::hasColumn('ventas', 'documento_numero') ? 'v.documento_numero' : DB::raw("'' as documento_numero"),
            Schema::hasColumn('ventas', 'tipo_documento') ? 'v.tipo_documento' : DB::raw("'' as tipo_documento"),
            Schema::hasColumn('ventas', 'fecha') ? 'v.fecha' : DB::raw('NULL as fecha'),
            Schema::hasColumn('ventas', 'total') ? 'v.total' : DB::raw('0 as total'),
            Schema::hasColumn('ventas', 'total_usd') ? 'v.total_usd' : DB::raw('NULL as total_usd'),
            Schema::hasColumn('ventas', 'moneda') ? 'v.moneda' : DB::raw("'VES' as moneda"),
            Schema::hasColumn('ventas', 'subtotal') ? 'v.subtotal' : DB::raw('0 as subtotal'),
            Schema::hasColumn('ventas', 'iva') ? 'v.iva' : DB::raw('0 as iva'),
            Schema::hasColumn('ventas', 'igtf') ? 'v.igtf' : DB::raw('0 as igtf'),
            Schema::hasColumn('ventas', 'estado') ? 'v.estado' : DB::raw("'emitida' as estado"),
            $customerDocumentColumn !== null ? ('c.' . $customerDocumentColumn . ' as cliente_documento') : DB::raw("'' as cliente_documento"),
            $customerNameColumn !== null ? ('c.' . $customerNameColumn . ' as cliente_nombre') : DB::raw("'' as cliente_nombre"),
            $branchCodeColumn !== null ? ('s.' . $branchCodeColumn . ' as sucursal_codigo') : DB::raw("'' as sucursal_codigo"),
            $branchNameColumn !== null ? ('s.' . $branchNameColumn . ' as sucursal_nombre') : DB::raw("'' as sucursal_nombre"),
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function buildDetailBaseQuery(array $filters): ?Builder
    {
        if (!Schema::hasTable('ventas_detalle') || !Schema::hasColumn('ventas_detalle', 'venta_id')) {
            return null;
        }

        $query = DB::table('ventas_detalle as d')
            ->join('ventas as v', 'v.id', '=', 'd.venta_id');

        if (Schema::hasTable('productos') && Schema::hasColumn('ventas_detalle', 'producto_id')) {
            $query->leftJoin('productos as p', 'p.id', '=', 'd.producto_id');
        }
        if (Schema::hasTable('servicios') && Schema::hasColumn('ventas_detalle', 'servicio_id')) {
            $query->leftJoin('servicios as sv', 'sv.id', '=', 'd.servicio_id');
        }

        if (Schema::hasColumn('ventas', 'estado')) {
            $query->where('v.estado', '=', 'emitida');
        }
        if (($filters['branch_ids'] ?? []) !== [] && Schema::hasColumn('ventas', 'sucursal_id')) {
            $query->whereIn('v.sucursal_id', array_map(static fn ($value): int => (int) $value, (array) $filters['branch_ids']));
        }
        if (trim((string) ($filters['fecha_desde'] ?? '')) !== '' && Schema::hasColumn('ventas', 'fecha')) {
            $query->whereDate('v.fecha', '>=', (string) $filters['fecha_desde']);
        }
        if (trim((string) ($filters['fecha_hasta'] ?? '')) !== '' && Schema::hasColumn('ventas', 'fecha')) {
            $query->whereDate('v.fecha', '<=', (string) $filters['fecha_hasta']);
        }
        if (trim((string) ($filters['tipo_documento'] ?? '')) !== '' && Schema::hasColumn('ventas', 'tipo_documento')) {
            $query->where('v.tipo_documento', '=', (string) $filters['tipo_documento']);
        }
        if (trim((string) ($filters['moneda'] ?? '')) !== '' && Schema::hasColumn('ventas', 'moneda')) {
            $query->where('v.moneda', '=', (string) $filters['moneda']);
        }

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                if (Schema::hasColumn('ventas', 'documento_numero')) {
                    $builder->orWhere('v.documento_numero', 'like', '%' . $search . '%');
                }
                if (Schema::hasColumn('ventas_detalle', 'descripcion')) {
                    $builder->orWhere('d.descripcion', 'like', '%' . $search . '%');
                }
                if (Schema::hasTable('productos') && Schema::hasColumn('productos', 'nombre')) {
                    $builder->orWhere('p.nombre', 'like', '%' . $search . '%');
                }
                if (Schema::hasTable('servicios') && Schema::hasColumn('servicios', 'nombre')) {
                    $builder->orWhere('sv.nombre', 'like', '%' . $search . '%');
                }
            });
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $amountContext
     * @return array<int, array<string, mixed>>
     */
    private function resolveTopProducts(array $filters, array $amountContext): array
    {
        $detailQuery = $this->buildDetailBaseQuery($filters);
        if (!$detailQuery instanceof Builder) {
            return [];
        }

        $amountExpression = $this->detailAmountExpression($amountContext);
        $descriptionExpr = $this->detailDescriptionExpression();

        $detailQuery
            ->selectRaw($descriptionExpr . ' as descripcion')
            ->selectRaw('COUNT(DISTINCT d.venta_id) as tickets')
            ->selectRaw('COALESCE(SUM(COALESCE(d.cantidad, 0)), 0) as unidades')
            ->selectRaw('COALESCE(SUM(' . $amountExpression . '), 0) as total');

        if (Schema::hasColumn('ventas_detalle', 'descripcion')) {
            $detailQuery->groupBy('d.descripcion');
        }
        if (Schema::hasTable('productos') && Schema::hasColumn('productos', 'nombre')) {
            $detailQuery->groupBy('p.nombre');
        }
        if (Schema::hasTable('servicios') && Schema::hasColumn('servicios', 'nombre')) {
            $detailQuery->groupBy('sv.nombre');
        }

        return $detailQuery
            ->orderByDesc(DB::raw('COALESCE(SUM(' . $amountExpression . '), 0)'))
            ->limit(6)
            ->get()
            ->map(function (object $row): array {
                return [
                    'label' => trim((string) ($row->descripcion ?? 'Producto sin descripcion')) ?: 'Producto sin descripcion',
                    'metric_label' => $this->formatMoney((float) ($row->total ?? 0)),
                    'support_label' => number_format((float) ($row->unidades ?? 0), 2, ',', '.') . ' uds | ' . (int) ($row->tickets ?? 0) . ' tickets',
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  Builder  $baseQuery
     * @return array<int, array<string, mixed>>
     */
    private function resolveTopClients(Builder $baseQuery, string $amountExpression): array
    {
        return (clone $baseQuery)
            ->selectRaw('MAX(' . $this->customerNameSqlExpression() . ') as cliente_nombre')
            ->selectRaw('MAX(' . $this->customerDocumentSqlExpression() . ') as cliente_documento')
            ->selectRaw('COALESCE(v.cliente_id, 0) as cliente_id')
            ->selectRaw('COUNT(*) as ventas')
            ->selectRaw('COALESCE(SUM(' . $amountExpression . '), 0) as total')
            ->groupBy(DB::raw('COALESCE(v.cliente_id, 0)'))
            ->orderByDesc(DB::raw('COALESCE(SUM(' . $amountExpression . '), 0)'))
            ->limit(6)
            ->get()
            ->map(function (object $row): array {
                $doc = trim((string) ($row->cliente_documento ?? ''));
                $name = trim((string) ($row->cliente_nombre ?? ''));
                $label = trim(implode(' | ', array_values(array_filter([$doc, $name], static fn ($value): bool => $value !== ''))));

                return [
                    'label' => $label !== '' ? $label : 'Consumidor final',
                    'metric_label' => $this->formatMoney((float) ($row->total ?? 0)),
                    'support_label' => (int) ($row->ventas ?? 0) . ' ventas',
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $charts
     * @param  array<int, array<string, mixed>>  $topProducts
     * @param  array<int, array<string, mixed>>  $topClients
     * @param  array<string, mixed>  $amountContext
     * @return array<int, array<string, string>>
     */
    private function buildInsights(array $charts, array $topProducts, array $topClients, float $averageTicket, array $amountContext, int $uniqueCustomers): array
    {
        $dailyPoints = collect($charts['daily']['points'] ?? []);
        $topDay = $dailyPoints->sortByDesc(static fn (array $row): float => (float) ($row['value'] ?? 0))->first();

        $branchPoints = collect($charts['branches']['points'] ?? []);
        $topBranch = $branchPoints->sortByDesc(static fn (array $row): float => (float) ($row['value'] ?? 0))->first();

        return [
            [
                'title' => 'Dia de mayor impacto',
                'body' => is_array($topDay)
                    ? ($topDay['short_label'] . ' lidero con ' . $topDay['value_label'] . ' en ' . (int) ($topDay['count'] ?? 0) . ' ventas.')
                    : 'Aun no hay ventas emitidas en el rango seleccionado.',
            ],
            [
                'title' => 'Sucursal con mayor peso',
                'body' => is_array($topBranch)
                    ? ($topBranch['label'] . ' encabeza el periodo con ' . $topBranch['value_label'] . ' y ' . (int) ($topBranch['count'] ?? 0) . ' tickets.')
                    : 'No hay sucursales con actividad dentro del filtro actual.',
            ],
            [
                'title' => 'Pulso comercial',
                'body' => $topProducts !== [] || $topClients !== []
                    ? 'Ticket promedio en ' . ($amountContext['summary_label'] ?? 'monto comparable') . ': ' . $this->formatMoney($averageTicket) . '. ' .
                        'Clientes atendidos: ' . number_format($uniqueCustomers, 0, ',', '.') . '.'
                    : 'Ajusta el rango o la sucursal para descubrir patrones comerciales del periodo.',
            ],
        ];
    }

    private function countDistinctCustomerIds(Builder $query): int
    {
        if (!Schema::hasColumn('ventas', 'cliente_id')) {
            return 0;
        }

        return (int) (clone $query)
            ->whereNotNull('v.cliente_id')
            ->distinct()
            ->count('v.cliente_id');
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function sumUnitsSold(array $filters): float
    {
        $detailQuery = $this->buildDetailBaseQuery($filters);
        if (!$detailQuery instanceof Builder || !Schema::hasColumn('ventas_detalle', 'cantidad')) {
            return 0.0;
        }

        $value = (clone $detailQuery)
            ->selectRaw('COALESCE(SUM(COALESCE(d.cantidad, 0)), 0) as total_unidades')
            ->value('total_unidades');

        return round((float) $value, 2);
    }

    private function salesAmountExpression(array $amountContext): string
    {
        return ($amountContext['field'] ?? 'total') === 'total_usd' && Schema::hasColumn('ventas', 'total_usd')
            ? 'COALESCE(v.total_usd, 0)'
            : 'COALESCE(v.total, 0)';
    }

    private function detailAmountExpression(array $amountContext): string
    {
        if (($amountContext['field'] ?? 'total') === 'total_usd' && Schema::hasColumn('ventas_detalle', 'total_usd')) {
            return 'COALESCE(d.total_usd, 0)';
        }
        if (Schema::hasColumn('ventas_detalle', 'total')) {
            return 'COALESCE(d.total, 0)';
        }
        if (Schema::hasColumn('ventas_detalle', 'subtotal')) {
            return 'COALESCE(d.subtotal, 0)';
        }

        return '0';
    }

    private function detailDescriptionExpression(): string
    {
        $parts = [];
        if (Schema::hasColumn('ventas_detalle', 'descripcion')) {
            $parts[] = "NULLIF(TRIM(d.descripcion), '')";
        }
        if (Schema::hasTable('productos') && Schema::hasColumn('productos', 'nombre')) {
            $parts[] = "NULLIF(TRIM(p.nombre), '')";
        }
        if (Schema::hasTable('servicios') && Schema::hasColumn('servicios', 'nombre')) {
            $parts[] = "NULLIF(TRIM(sv.nombre), '')";
        }

        if ($parts === []) {
            return "'Item'";
        }

        return 'COALESCE(' . implode(', ', $parts) . ", 'Item')";
    }

    /**
     * @param  object  $row
     * @param  array<string, mixed>  $amountContext
     * @return array<string, mixed>
     */
    private function mapSaleListRow(object $row, array $amountContext): array
    {
        $customerDoc = trim((string) ($row->cliente_documento ?? ''));
        $customerName = trim((string) ($row->cliente_nombre ?? ''));
        $branchCode = trim((string) ($row->sucursal_codigo ?? ''));
        $branchName = trim((string) ($row->sucursal_nombre ?? ''));
        $customerLabel = trim(implode(' | ', array_values(array_filter([$customerDoc, $customerName], static fn ($value): bool => $value !== ''))));
        $branchLabel = trim(implode(' | ', array_values(array_filter([$branchCode, $branchName], static fn ($value): bool => $value !== ''))));
        $nativeTotal = round((float) ($row->total ?? 0), 2);
        $comparableTotal = ($amountContext['field'] ?? 'total') === 'total_usd'
            ? round((float) ($row->total_usd ?? 0), 2)
            : $nativeTotal;

        return [
            'id' => (int) ($row->id ?? 0),
            'documento_numero' => trim((string) ($row->documento_numero ?? '')),
            'tipo_documento' => trim((string) ($row->tipo_documento ?? '')),
            'tipo_documento_label' => $this->normalizeDocumentLabel((string) ($row->tipo_documento ?? '')),
            'fecha' => trim((string) ($row->fecha ?? '')),
            'fecha_label' => $this->formatDateTimeLabel((string) ($row->fecha ?? '')),
            'cliente_label' => $customerLabel !== '' ? $customerLabel : 'Consumidor final',
            'sucursal_label' => $branchLabel !== '' ? $branchLabel : ('Sucursal #' . (int) ($row->sucursal_id ?? 0)),
            'moneda' => Str::upper(trim((string) ($row->moneda ?? 'VES'))),
            'total_nativo' => number_format($nativeTotal, 2, '.', ''),
            'total_nativo_label' => $this->formatMoney($nativeTotal),
            'total_comparable' => number_format($comparableTotal, 2, '.', ''),
            'total_comparable_label' => $this->formatMoney($comparableTotal),
            'total_comparable_caption' => (string) ($amountContext['summary_label'] ?? 'Monto comparable'),
            'print_a4_url' => route('clientes.sales.print', ['venta' => (int) ($row->id ?? 0), 'format' => 'a4']),
        ];
    }

    /**
     * @param  object  $row
     * @param  array<string, mixed>  $amountContext
     * @return array<string, mixed>
     */
    private function mapPreviewDetailRow(object $row, array $amountContext): array
    {
        $mapped = $this->mapSaleListRow($row, $amountContext);

        return [
            'documento' => trim(implode(' ', array_values(array_filter([
                $mapped['tipo_documento_label'] ?? '',
                trim((string) ($mapped['documento_numero'] ?? '')),
            ], static fn ($value): bool => $value !== '')))),
            'fecha' => (string) ($mapped['fecha_label'] ?? '-'),
            'cliente' => (string) ($mapped['cliente_label'] ?? 'Consumidor final'),
            'sucursal' => (string) ($mapped['sucursal_label'] ?? '-'),
            'moneda' => (string) ($mapped['moneda'] ?? 'VES'),
            'total_nativo' => (string) ($mapped['total_nativo_label'] ?? '0,00'),
            'total_comparable' => (string) ($mapped['total_comparable_label'] ?? '0,00'),
        ];
    }

    /**
     * @param  array<int, int>  $allowedBranchIds
     * @return Collection<int, array<string, mixed>>
     */
    private function resolveDocumentTypeOptions(array $allowedBranchIds): Collection
    {
        if (!Schema::hasColumn('ventas', 'tipo_documento')) {
            return collect();
        }

        $query = DB::table('ventas as v')
            ->whereNotNull('v.tipo_documento')
            ->distinct()
            ->orderBy('v.tipo_documento');
        if (Schema::hasColumn('ventas', 'estado')) {
            $query->where('v.estado', '=', 'emitida');
        }
        if ($allowedBranchIds !== [] && Schema::hasColumn('ventas', 'sucursal_id')) {
            $query->whereIn('v.sucursal_id', $allowedBranchIds);
        }

        return $query
            ->pluck('v.tipo_documento')
            ->map(fn ($value): array => [
                'value' => trim((string) $value),
                'label' => $this->normalizeDocumentLabel((string) $value),
            ])
            ->filter(static fn (array $row): bool => $row['value'] !== '')
            ->values();
    }

    /**
     * @param  array<int, int>  $allowedBranchIds
     * @return Collection<int, array<string, mixed>>
     */
    private function resolveCurrencyOptions(array $allowedBranchIds): Collection
    {
        if (!Schema::hasColumn('ventas', 'moneda')) {
            return collect([['value' => 'VES', 'label' => 'VES']]);
        }

        $query = DB::table('ventas as v')
            ->whereNotNull('v.moneda')
            ->distinct()
            ->orderBy('v.moneda');
        if (Schema::hasColumn('ventas', 'estado')) {
            $query->where('v.estado', '=', 'emitida');
        }
        if ($allowedBranchIds !== [] && Schema::hasColumn('ventas', 'sucursal_id')) {
            $query->whereIn('v.sucursal_id', $allowedBranchIds);
        }

        return $query
            ->pluck('v.moneda')
            ->map(static fn ($value): array => [
                'value' => Str::upper(trim((string) $value)),
                'label' => Str::upper(trim((string) $value)),
            ])
            ->filter(static fn (array $row): bool => $row['value'] !== '')
            ->values();
    }

    /**
     * @param  Builder  $query
     * @return array<int, string>
     */
    private function resolveCurrenciesFromFilteredSales(Builder $query): array
    {
        if (!Schema::hasColumn('ventas', 'moneda')) {
            return ['VES'];
        }

        return (clone $query)
            ->distinct()
            ->pluck('v.moneda')
            ->map(static fn ($value): string => Str::upper(trim((string) $value)))
            ->filter(static fn (string $value): bool => $value !== '')
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $roleNames
     * @return Collection<int, array<string, mixed>>
     */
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

            return $query
                ->get(['id', 'codigo', 'nombre'])
                ->map(static function (object $row): array {
                    $code = trim((string) ($row->codigo ?? ''));
                    $name = trim((string) ($row->nombre ?? ''));
                    $label = trim(implode(' | ', array_values(array_filter([$code, $name], static fn ($value): bool => $value !== ''))));

                    return [
                        'id' => (int) ($row->id ?? 0),
                        'codigo' => $code,
                        'nombre' => $name,
                        'label' => $label !== '' ? $label : ('Sucursal #' . (int) ($row->id ?? 0)),
                    ];
                })
                ->filter(static fn (array $row): bool => (int) ($row['id'] ?? 0) > 0)
                ->values();
        }

        $branchId = $this->resolveCurrentBranchId($request);
        if ($branchId === null || $branchId <= 0) {
            return collect();
        }

        $row = DB::table('sucursales')
            ->where('id', '=', $branchId)
            ->first(['id', 'codigo', 'nombre']);
        if ($row === null) {
            return collect();
        }

        $code = trim((string) ($row->codigo ?? ''));
        $name = trim((string) ($row->nombre ?? ''));
        $label = trim(implode(' | ', array_values(array_filter([$code, $name], static fn ($value): bool => $value !== ''))));

        return collect([[
            'id' => (int) $row->id,
            'codigo' => $code,
            'nombre' => $name,
            'label' => $label !== '' ? $label : ('Sucursal #' . (int) $row->id),
        ]]);
    }

    private function resolveCurrentBranchId(Request $request): ?int
    {
        $user = $request->user();
        if ($user && isset($user->sucursal_id) && (int) $user->sucursal_id > 0) {
            return (int) $user->sucursal_id;
        }

        return null;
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

    /**
     * @return array<int, string>
     */
    private function resolveRoleNames(?int $userId): array
    {
        if ($userId === null || $userId <= 0 || !Schema::hasTable('roles') || !Schema::hasTable('user_roles')) {
            return [];
        }
        if (!Schema::hasColumn('user_roles', 'user_id')) {
            return [];
        }

        $roleFkColumn = null;
        if (Schema::hasColumn('user_roles', 'role_id')) {
            $roleFkColumn = 'role_id';
        } elseif (Schema::hasColumn('user_roles', 'rol_id')) {
            $roleFkColumn = 'rol_id';
        }
        if ($roleFkColumn === null) {
            return [];
        }

        $roleNameColumn = null;
        if (Schema::hasColumn('roles', 'nombre')) {
            $roleNameColumn = 'nombre';
        } elseif (Schema::hasColumn('roles', 'name')) {
            $roleNameColumn = 'name';
        }
        if ($roleNameColumn === null) {
            return [];
        }

        return DB::table('roles as r')
            ->join('user_roles as ur', 'ur.' . $roleFkColumn, '=', 'r.id')
            ->where('ur.user_id', '=', $userId)
            ->orderBy('r.' . $roleNameColumn)
            ->pluck('r.' . $roleNameColumn)
            ->map(static fn ($value): string => trim((string) $value))
            ->filter(static fn (string $value): bool => $value !== '')
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveCompany(): array
    {
        if (!Schema::hasTable('empresa_configuraciones')) {
            return [
                'nombre_comercial' => 'Empresa',
                'razon_social' => '',
                'documento_fiscal' => '',
                'telefono_principal' => '',
                'telefono_secundario' => '',
                'email' => '',
                'sitio_web' => '',
                'ciudad' => '',
                'estado_region' => '',
                'pais' => 'Venezuela',
                'slogan' => '',
                'direccion_fiscal' => '',
                'logo_url' => null,
                'logo_data_uri' => null,
            ];
        }

        $company = EmpresaConfiguracion::query()->firstOrCreate(
            ['codigo' => self::COMPANY_CODE],
            ['pais' => 'Venezuela', 'activo' => true]
        );

        $logoPath = trim((string) ($company->logo_path ?? ''));
        $normalizedLogo = $logoPath !== '' ? str_replace('\\', '/', $logoPath) : null;
        $logoFullPath = $normalizedLogo !== null ? public_path($normalizedLogo) : null;

        return [
            'nombre_comercial' => trim((string) ($company->nombre_comercial ?? '')),
            'razon_social' => trim((string) ($company->razon_social ?? '')),
            'documento_fiscal' => trim((string) ($company->documento_fiscal ?? '')),
            'telefono_principal' => trim((string) ($company->telefono_principal ?? '')),
            'telefono_secundario' => trim((string) ($company->telefono_secundario ?? '')),
            'email' => trim((string) ($company->email ?? '')),
            'sitio_web' => trim((string) ($company->sitio_web ?? '')),
            'ciudad' => trim((string) ($company->ciudad ?? '')),
            'estado_region' => trim((string) ($company->estado_region ?? '')),
            'pais' => trim((string) ($company->pais ?? 'Venezuela')),
            'slogan' => trim((string) ($company->slogan ?? '')),
            'direccion_fiscal' => trim((string) ($company->direccion_fiscal ?? '')),
            'logo_url' => $normalizedLogo !== null ? asset($normalizedLogo) : null,
            'logo_data_uri' => $logoFullPath !== null && is_file($logoFullPath) ? $this->buildFileDataUri($logoFullPath) : null,
        ];
    }

    private function buildFileDataUri(string $path): ?string
    {
        if (!is_file($path)) {
            return null;
        }

        $contents = @file_get_contents($path);
        if ($contents === false || $contents === '') {
            return null;
        }

        $extension = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($extension) {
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
        if (count($parts) !== 2) {
            return null;
        }
        [$header, $payload] = $parts;
        if (!str_contains($header, ';base64')) {
            return null;
        }

        $binary = base64_decode($payload, true);

        return is_string($binary) && $binary !== '' ? $binary : null;
    }

    /**
     * @param  array<int, array<int, array{image:array{binary:string,width:int,height:int},x_pt:float,y_pt:float,width_pt:float,height_pt:float}>>  $pages
     */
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
                $imageEntries[] = [
                    'name' => $imageName,
                    'object_id' => $imageObjectId,
                ];
                $image = $placement['image'];
                $binary = (string) ($image['binary'] ?? '');
                $width = max(1, (int) ($image['width'] ?? 1));
                $height = max(1, (int) ($image['height'] ?? 1));

                $objects[$imageObjectId] = $imageObjectId . ' 0 obj << /Type /XObject /Subtype /Image /Width '
                    . $width
                    . ' /Height ' . $height
                    . ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length '
                    . strlen($binary)
                    . " >> stream\n"
                    . $binary
                    . "\nendstream endobj";

                $content .= "q\n";
                $content .= sprintf(
                    "%.3F 0 0 %.3F %.3F %.3F cm\n/%s Do\nQ\n",
                    (float) ($placement['width_pt'] ?? 0.0),
                    (float) ($placement['height_pt'] ?? 0.0),
                    (float) ($placement['x_pt'] ?? 0.0),
                    (float) ($placement['y_pt'] ?? 0.0),
                    $imageName
                );
            }

            $resources = '/XObject << '
                . collect($imageEntries)->map(static fn (array $entry): string => '/' . $entry['name'] . ' ' . $entry['object_id'] . ' 0 R')->implode(' ')
                . ' >>';

            $objects[$contentObjectId] = $contentObjectId . ' 0 obj << /Length ' . strlen($content) . " >> stream\n"
                . $content
                . "endstream endobj";

            $objects[$pageObjectId] = $pageObjectId
                . ' 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 '
                . sprintf('%.3F %.3F', $pageWidthPt, $pageHeightPt)
                . '] /Contents ' . $contentObjectId . ' 0 R /Resources << ' . $resources . ' >> >> endobj';
        }

        $objects[1] = '1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj';
        $objects[2] = '2 0 obj << /Type /Pages /Count ' . count($pageObjectIds) . ' /Kids ['
            . collect($pageObjectIds)->map(static fn (int $id): string => $id . ' 0 R')->implode(' ')
            . '] >> endobj';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $objectId => $object) {
            $offsets[$objectId] = strlen($pdf);
            $pdf .= $object . "\n";
        }

        $maxObjectId = max(array_keys($objects));
        $xrefStart = strlen($pdf);
        $pdf .= "xref\n";
        $pdf .= '0 ' . ($maxObjectId + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= $maxObjectId; $i++) {
            $offset = $offsets[$i] ?? 0;
            $pdf .= sprintf('%010d 00000 n ', $offset) . "\n";
        }
        $pdf .= 'trailer << /Size ' . ($maxObjectId + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefStart}\n%%EOF";

        return $pdf;
    }

    private function mmToPdfPoints(float $mm): float
    {
        return round($mm * 72 / 25.4, 3);
    }

    private function normalizeDocumentLabel(string $value): string
    {
        $normalized = Str::lower(trim($value));

        return match ($normalized) {
            'factura' => 'Factura',
            'ticket' => 'Ticket',
            'nota_credito' => 'Nota de credito',
            'nota_debito' => 'Nota de debito',
            '' => 'Documento',
            default => Str::title(str_replace(['_', '-'], ' ', $normalized)),
        };
    }

    private function formatDateTimeLabel(string $value): string
    {
        $raw = trim($value);
        if ($raw === '') {
            return '-';
        }

        try {
            return Carbon::parse($raw)->format('d/m/Y h:i A');
        } catch (\Throwable) {
            return '-';
        }
    }

    private function formatDateLabel(string $value): string
    {
        $raw = trim($value);
        if ($raw === '') {
            return '-';
        }

        try {
            return Carbon::parse($raw)->format('d/m/Y');
        } catch (\Throwable) {
            return $raw;
        }
    }

    private function formatDayShortLabel(string $value): string
    {
        $raw = trim($value);
        if ($raw === '') {
            return '-';
        }

        try {
            return Carbon::parse($raw)->format('d M');
        } catch (\Throwable) {
            return $raw;
        }
    }

    private function formatMoney(float $value): string
    {
        return number_format($value, 2, ',', '.');
    }

    private function normalizeDate(string $value): string
    {
        $raw = trim($value);
        if ($raw === '') {
            return now()->format('Y-m-d');
        }

        try {
            return Carbon::parse($raw)->format('Y-m-d');
        } catch (\Throwable) {
            return now()->format('Y-m-d');
        }
    }

    /**
     * @param  array<int, int>  $branchIds
     */
    private function resolveSelectedBranchesLabel(array $branchIds): string
    {
        if ($branchIds === [] || !Schema::hasTable('sucursales')) {
            return 'Todas';
        }

        $rows = DB::table('sucursales')
            ->whereIn('id', $branchIds)
            ->orderBy('nombre')
            ->get(['id', 'codigo', 'nombre']);

        $labels = $rows->map(static function (object $row): string {
            $code = trim((string) ($row->codigo ?? ''));
            $name = trim((string) ($row->nombre ?? ''));
            $label = trim(implode(' | ', array_values(array_filter([$code, $name], static fn ($value): bool => $value !== ''))));

            return $label !== '' ? $label : ('Sucursal #' . (int) ($row->id ?? 0));
        })->values()->all();

        return $labels !== [] ? implode(' / ', $labels) : 'Todas';
    }

    private function resolveFirstExistingColumn(string $table, array $columns): ?string
    {
        if (!Schema::hasTable($table)) {
            return null;
        }

        foreach ($columns as $column) {
            if (Schema::hasColumn($table, $column)) {
                return $column;
            }
        }

        return null;
    }

    private function customerNameSqlExpression(): string
    {
        $column = $this->resolveFirstExistingColumn('clientes', ['razon_social', 'nombre', 'name']);

        return $column !== null ? 'COALESCE(c.' . $column . ", '')" : "''";
    }

    private function customerDocumentSqlExpression(): string
    {
        $column = $this->resolveFirstExistingColumn('clientes', ['rif', 'documento_fiscal', 'cedula']);

        return $column !== null ? 'COALESCE(c.' . $column . ", '')" : "''";
    }
}
