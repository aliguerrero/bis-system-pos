<?php

namespace App\Http\Controllers\Reportes;

use App\Http\Controllers\Controller;
use App\Models\EmpresaConfiguracion;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReporteFinanzasController extends Controller
{
    private const DEFAULT_PER_PAGE = 25;
    private const MAX_PER_PAGE = 100;
    private const PREVIEW_MAX_ROWS = 180;
    private const PREVIEW_ROWS_PER_PAGE = 14;
    private const COMPANY_CODE = 'principal';

    /**
     * @var array<string, float|null>
     */
    private array $rateToVesCache = [];

    public function index(Request $request): View
    {
        return view('reportes.finanzas.index');
    }

    public function options(Request $request): JsonResponse
    {
        if (!$this->supportsFinanceReporting()) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro la estructura necesaria para reportes financieros.',
            ], 503);
        }

        $roleNames = $this->resolveRoleNames((int) ($request->user()?->id ?? 0));
        $allowedBranches = $this->resolveAllowedBranches($request, $roleNames);
        if ($allowedBranches->isEmpty()) {
            return response()->json([
                'ok' => false,
                'message' => 'No tienes sucursales disponibles para consultar reportes financieros.',
            ], 403);
        }

        $branchIds = $allowedBranches->pluck('id')->map(static fn ($value): int => (int) $value)->filter()->values()->all();

        return response()->json([
            'ok' => true,
            'data' => [
                'sucursales' => $allowedBranches->values()->all(),
                'cuentas' => $this->resolveAccountOptions()->values()->all(),
                'metodos' => $this->resolveMethodOptions()->values()->all(),
                'monedas' => $this->resolveCurrencyOptions()->values()->all(),
                'naturalezas' => [
                    ['value' => 'credito', 'label' => 'Ingresos / creditos'],
                    ['value' => 'debito', 'label' => 'Egresos / debitos'],
                ],
                'allow_all_branches' => $this->isManagerRole($roleNames) && count($branchIds) > 1,
                'defaults' => $this->resolveDefaultFilters($request, $branchIds, $this->isManagerRole($roleNames)),
            ],
        ]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        if (!$this->supportsFinanceReporting()) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro la estructura necesaria para reportes financieros.',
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
        if (!$this->supportsFinanceReporting()) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro la estructura necesaria para reportes financieros.',
            ], 503);
        }

        $filters = $this->resolveFilters($request);
        if ($filters instanceof JsonResponse) {
            return $filters;
        }

        $rows = $this->buildTimelineRows($filters);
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
        if (!$this->supportsFinanceReporting()) {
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
        $preview = $this->buildPreviewPayload($filters, $dashboard);

        return view('reportes.finanzas.preview', [
            'filters' => $filters,
            'dashboard' => $dashboard,
            'preview' => $preview,
            'company' => $this->resolveCompany(),
            'autoDownload' => $request->boolean('download'),
            'pdfUrl' => route('reportes.finanzas.pdf'),
            'downloadFilename' => 'reporte-finanzas-360-' . now()->format('Ymd-His') . '.pdf',
        ]);
    }

    public function pdf(Request $request): Response|JsonResponse
    {
        $pages = $request->input('pages', []);
        if (!is_array($pages) || $pages === []) {
            return response()->json(['ok' => false, 'message' => 'No se recibieron paginas validas para construir el PDF.'], 422);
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
            return response()->json(['ok' => false, 'message' => 'No se pudieron preparar las paginas del PDF.'], 422);
        }

        $filename = trim((string) $request->input('filename', 'reporte-finanzas-360-' . now()->format('Ymd-His') . '.pdf'));
        if (!Str::endsWith(Str::lower($filename), '.pdf')) {
            $filename .= '.pdf';
        }

        return response($this->buildPdfWithEmbeddedImages($preparedPages, $this->mmToPdfPoints(210.0), $this->mmToPdfPoints(297.0)), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . str_replace('"', '', $filename) . '"',
        ]);
    }

    private function supportsFinanceReporting(): bool
    {
        return Schema::hasTable('cuentas_financieras')
            || Schema::hasTable('cuentas_financieras_movimientos')
            || Schema::hasTable('pagos');
    }

    private function resolveFilters(Request $request, bool $includePagination = true): array|JsonResponse
    {
        $roleNames = $this->resolveRoleNames((int) ($request->user()?->id ?? 0));
        $allowedBranches = $this->resolveAllowedBranches($request, $roleNames);
        if ($allowedBranches->isEmpty()) {
            return response()->json(['ok' => false, 'message' => 'No tienes sucursales disponibles para consultar reportes financieros.'], 403);
        }

        $allowedBranchIds = $allowedBranches->pluck('id')->map(static fn ($value): int => (int) $value)->filter()->values()->all();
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
            'cuenta_id' => max(0, (int) $request->integer('cuenta_id', 0)),
            'metodo_id' => max(0, (int) $request->integer('metodo_id', 0)),
            'moneda' => Str::upper(trim((string) $request->query('moneda', ''))),
            'naturaleza' => trim((string) $request->query('naturaleza', '')),
            'q' => trim((string) $request->query('q', '')),
        ];
        $filters['raw_filters'] = [
            'sucursal_id' => $selectedBranch === 'all' ? 'all' : (int) $selectedBranch,
            'fecha_desde' => $from,
            'fecha_hasta' => $to,
            'cuenta_id' => (int) $filters['cuenta_id'],
            'metodo_id' => (int) $filters['metodo_id'],
            'moneda' => (string) $filters['moneda'],
            'naturaleza' => (string) $filters['naturaleza'],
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
        $selectedBranch = $allowAllBranches && count($allowedBranchIds) > 1
            ? 'all'
            : (string) ($currentBranch && in_array($currentBranch, $allowedBranchIds, true) ? $currentBranch : (int) ($allowedBranchIds[0] ?? 0));

        return [
            'sucursal_id' => $selectedBranch,
            'fecha_desde' => now()->startOfMonth()->format('Y-m-d'),
            'fecha_hasta' => now()->format('Y-m-d'),
            'cuenta_id' => '',
            'metodo_id' => '',
            'moneda' => '',
            'naturaleza' => '',
            'q' => '',
            'per_page' => self::DEFAULT_PER_PAGE,
        ];
    }

    private function buildDashboardPayload(array $filters): array
    {
        $timeline = $this->buildTimelineRows($filters);
        $credits = $timeline->where('naturaleza', 'credito');
        $debits = $timeline->where('naturaleza', 'debito');
        $incomeVes = round((float) $credits->sum('amount_ves_value'), 2);
        $expenseVes = round((float) $debits->sum('amount_ves_value'), 2);
        $netVes = round($incomeVes - $expenseVes, 2);
        $incomeVisual = round((float) $credits->sum('amount_chart_value'), 2);
        $expenseVisual = round((float) $debits->sum('amount_chart_value'), 2);
        $paymentRows = $timeline->where('source_code', 'pago');
        $igtfRows = $timeline->where('source_code', 'igtf');
        $balances = $this->resolveBalances($filters);
        $netLabel = $this->formatNativeFlowLabel($timeline, true);
        $incomeAlternateLabel = $this->resolveFlowAlternateLabel($credits, $incomeVes);
        $expenseAlternateLabel = $this->resolveFlowAlternateLabel($debits, $expenseVes);
        $netAlternateLabel = $this->resolveFlowAlternateLabel($timeline, $netVes, true);
        $igtfTotalVes = (float) $igtfRows->sum('amount_ves_value');

        $daily = $timeline
            ->groupBy(fn (array $row): string => substr((string) ($row['date'] ?? ''), 0, 10))
            ->map(function (Collection $rows, string $date): array {
                $creditVisual = (float) $rows->where('naturaleza', 'credito')->sum('amount_chart_value');
                $debitVisual = (float) $rows->where('naturaleza', 'debito')->sum('amount_chart_value');
                $creditVes = (float) $rows->where('naturaleza', 'credito')->sum('amount_ves_value');
                $debitVes = (float) $rows->where('naturaleza', 'debito')->sum('amount_ves_value');
                $netVisual = round($creditVisual - $debitVisual, 2);
                $netVes = round($creditVes - $debitVes, 2);

                return [
                    'label' => $date,
                    'short_label' => $this->formatDayShortLabel($date),
                    'value' => $netVisual,
                    'value_label' => $this->formatNativeFlowLabel($rows, true),
                    'alternate_equivalent_label' => $this->resolveFlowAlternateLabel($rows, $netVes, true),
                    'count' => $rows->count(),
                ];
            })
            ->sortBy('label')
            ->values()
            ->all();

        $natureRows = [
            ['label' => 'Ingresos', 'value' => $incomeVisual, 'value_label' => $this->formatNativeFlowLabel($credits), 'alternate_equivalent_label' => $incomeAlternateLabel, 'count' => $credits->count()],
            ['label' => 'Egresos', 'value' => $expenseVisual, 'value_label' => $this->formatNativeFlowLabel($debits), 'alternate_equivalent_label' => $expenseAlternateLabel, 'count' => $debits->count()],
        ];
        $methodRows = $paymentRows
            ->groupBy('method_label')
            ->map(function (Collection $rows, string $label): array {
                $vesTotal = (float) $rows->sum('amount_ves_value');

                return [
                    'label' => $label !== '' ? $label : 'Sin metodo',
                    'value' => round((float) $rows->sum('amount_chart_value'), 2),
                    'value_label' => $this->formatNativeFlowLabel($rows),
                    'alternate_equivalent_label' => $this->resolveFlowAlternateLabel($rows, $vesTotal),
                    'count' => $rows->count(),
                ];
            })
            ->sortByDesc('value')
            ->take(6)
            ->values()
            ->all();

        $accountRanking = collect($balances['accounts'])
            ->sortByDesc('saldo_chart_value')
            ->take(6)
            ->map(fn (array $row): array => [
                'label' => (string) ($row['label'] ?? 'Cuenta'),
                'metric_label' => (string) ($row['saldo_label'] ?? '0,00'),
                'support_label' => (string) ($row['support_label'] ?? ''),
                'equivalent_ves_label' => (string) ($row['saldo_ves_equivalent_label'] ?? ''),
                'equivalent_ves_available' => (bool) ($row['saldo_ves_equivalent_available'] ?? false),
                'alternate_equivalent_label' => (string) ($row['saldo_alternate_equivalent_label'] ?? ''),
                'alternate_equivalent_available' => (bool) ($row['saldo_alternate_equivalent_available'] ?? false),
            ])
            ->values()
            ->all();
        $methodRanking = collect($methodRows)
            ->map(fn (array $row): array => [
                'label' => (string) $row['label'],
                'metric_label' => (string) $row['value_label'],
                'alternate_equivalent_label' => (string) ($row['alternate_equivalent_label'] ?? ''),
                'alternate_equivalent_available' => trim((string) ($row['alternate_equivalent_label'] ?? '')) !== '',
                'support_label' => (int) $row['count'] . ' cobros autorizados',
            ])
            ->values()
            ->all();

        $charts = [
            'daily' => ['title' => 'Flujo neto diario', 'subtitle' => 'Entradas menos salidas con fallback nativo cuando no hay equivalente.', 'series_label' => 'Flujo financiero', 'points' => $daily],
            'nature' => ['title' => 'Ingresos vs egresos', 'subtitle' => 'Lectura comparativa del periodo sin conversiones inventadas.', 'series_label' => 'Monto financiero', 'points' => $natureRows],
            'balances' => ['title' => 'Saldos por cuenta', 'subtitle' => 'Cada cuenta conserva su moneda real; USD se muestra en USD, VES en VES y asi sucesivamente.', 'series_label' => 'Saldo nativo', 'points' => collect($balances['accounts'])->take(6)->map(fn (array $row): array => [
                'label' => (string) ($row['label'] ?? 'Cuenta'),
                'value' => (float) ($row['saldo_chart_value'] ?? 0),
                'value_label' => (string) ($row['saldo_label'] ?? '0,00'),
                'currency' => (string) ($row['moneda'] ?? ''),
                'equivalent_ves_label' => (string) ($row['saldo_ves_equivalent_label'] ?? ''),
                'equivalent_ves_available' => (bool) ($row['saldo_ves_equivalent_available'] ?? false),
                'alternate_equivalent_label' => (string) ($row['saldo_alternate_equivalent_label'] ?? ''),
                'alternate_equivalent_available' => (bool) ($row['saldo_alternate_equivalent_available'] ?? false),
                'count' => 1,
            ])->values()->all()],
            'methods' => ['title' => 'Mix por metodo', 'subtitle' => 'Cobros autorizados por medio de pago.', 'series_label' => 'Participacion', 'points' => $this->withShareLabels($methodRows)],
        ];

        $insights = $this->buildInsights($charts, $accountRanking, $methodRanking, $netLabel, $balances);

        return [
            'summary' => [
                'active_accounts' => (int) $balances['active_accounts'],
                'active_accounts_label' => number_format((int) $balances['active_accounts'], 0, ',', '.'),
                'balance_total_label' => (string) ($balances['total_label'] ?? '0,00'),
                'balance_caption' => 'Saldo por moneda',
                'income_total_label' => $this->formatNativeFlowLabel($credits),
                'income_total_alternate_label' => $incomeAlternateLabel,
                'expense_total_label' => $this->formatNativeFlowLabel($debits),
                'expense_total_alternate_label' => $expenseAlternateLabel,
                'net_total_label' => $netLabel,
                'net_total_alternate_label' => $netAlternateLabel,
                'payments_count' => $paymentRows->count(),
                'payments_count_label' => number_format($paymentRows->count(), 0, ',', '.'),
                'igtf_total_label' => $this->formatNativeFlowLabel($igtfRows),
                'igtf_total_alternate_label' => $this->resolveFlowAlternateLabel($igtfRows, $igtfTotalVes),
                'balance_by_currency' => $balances['by_currency'],
            ],
            'charts' => $charts,
            'rankings' => [
                'accounts' => ['title' => 'Top cuentas', 'subtitle' => 'Cuentas con mayor saldo disponible.', 'items' => $accountRanking],
                'methods' => ['title' => 'Top metodos', 'subtitle' => 'Metodos con mayor cobro autorizado.', 'items' => $methodRanking],
            ],
            'insights' => $insights,
            'generated_at' => now()->format('Y-m-d H:i:s'),
        ];
    }

    private function buildPreviewPayload(array $filters, array $dashboard): array
    {
        $rows = $this->buildTimelineRows($filters);
        $detailRows = $rows->take(self::PREVIEW_MAX_ROWS)->values();

        return [
            'detail_chunks' => $detailRows->chunk(self::PREVIEW_ROWS_PER_PAGE)->values()->all(),
            'detail_count' => $detailRows->count(),
            'truncated' => $rows->count() > self::PREVIEW_MAX_ROWS,
            'filters_snapshot' => [
                ['label' => 'Sucursal', 'value' => $this->resolveSelectedBranchesLabel($filters['branch_ids'] ?? [])],
                ['label' => 'Desde', 'value' => $this->formatDateLabel((string) ($filters['fecha_desde'] ?? ''))],
                ['label' => 'Hasta', 'value' => $this->formatDateLabel((string) ($filters['fecha_hasta'] ?? ''))],
                ['label' => 'Cuenta', 'value' => $this->resolveAccountLabel((int) ($filters['cuenta_id'] ?? 0))],
                ['label' => 'Metodo', 'value' => $this->resolveMethodLabel((int) ($filters['metodo_id'] ?? 0))],
                ['label' => 'Moneda', 'value' => trim((string) ($filters['moneda'] ?? '')) !== '' ? (string) $filters['moneda'] : 'Todas'],
            ],
            'title' => 'Reporte de finanzas 360',
            'subtitle' => 'Saldos, cobros, movimientos y flujo financiero consolidado.',
        ];
    }

    private function buildTimelineRows(array $filters): Collection
    {
        return collect()
            ->merge($this->buildLedgerRows($filters))
            ->merge($this->buildNoteRows($filters))
            ->merge($this->buildPaymentRows($filters))
            ->merge($this->buildIgtfRows($filters))
            ->sortByDesc(fn (array $row): string => (string) ($row['date_sort'] ?? $row['date'] ?? ''))
            ->values();
    }

    private function buildLedgerRows(array $filters): Collection
    {
        if (!Schema::hasTable('cuentas_financieras_movimientos')) {
            return collect();
        }

        $hasNotes = Schema::hasTable('notas_credito_debito')
            && Schema::hasColumn('cuentas_financieras_movimientos', 'nota_credito_debito_id');
        $hasBranches = $hasNotes && Schema::hasTable('sucursales') && Schema::hasColumn('notas_credito_debito', 'sucursal_id');
        $query = DB::table('cuentas_financieras_movimientos as m')
            ->leftJoin('cuentas_financieras as cf', 'cf.id', '=', 'm.cuenta_financiera_id');
        if ($hasNotes) {
            $query->leftJoin('notas_credito_debito as n', 'n.id', '=', 'm.nota_credito_debito_id');
        }
        if ($hasBranches) {
            $query->leftJoin('sucursales as s', 's.id', '=', 'n.sucursal_id');
        }

        $this->applyDateFilter($query, 'm.fecha_operacion', $filters);
        $this->applyCommonFilters($query, $filters, 'm.moneda', 'm.naturaleza', 'm.cuenta_financiera_id', null);
        if (($filters['selected_branch'] ?? 'all') !== 'all' && $hasNotes) {
            $query->where('n.sucursal_id', '=', (int) ($filters['branch_ids'][0] ?? 0));
        }
        $searchColumns = ['m.referencia', 'm.descripcion', 'cf.nombre'];
        if ($hasNotes) {
            $searchColumns[] = 'n.codigo';
            $searchColumns[] = 'n.tercero';
        }
        $this->applySearch($query, $filters, $searchColumns);

        return $query
            ->selectRaw("'ledger' as source_code")
            ->selectRaw('m.id as id')
            ->selectRaw('m.fecha_operacion as date')
            ->selectRaw('COALESCE(m.naturaleza, "credito") as naturaleza')
            ->selectRaw('COALESCE(m.moneda, cf.moneda, "VES") as moneda')
            ->selectRaw('COALESCE(m.monto, 0) as amount_native')
            ->selectRaw('COALESCE(m.monto_ves, 0) as amount_ves')
            ->selectRaw('COALESCE(m.monto_usd, 0) as amount_usd')
            ->selectRaw('COALESCE(cf.nombre, "") as account_label')
            ->selectRaw('"" as method_label')
            ->selectRaw($hasBranches ? 'COALESCE(s.nombre, "") as branch_name' : '"" as branch_name')
            ->selectRaw($hasBranches ? 'COALESCE(s.codigo, "") as branch_code' : '"" as branch_code')
            ->selectRaw($hasNotes ? 'COALESCE(m.referencia, n.referencia, "") as reference' : 'COALESCE(m.referencia, "") as reference')
            ->selectRaw($hasNotes ? 'COALESCE(m.descripcion, n.motivo, "") as description' : 'COALESCE(m.descripcion, "") as description')
            ->selectRaw('COALESCE(m.tipo_registro, "movimiento") as origin')
            ->get()
            ->map(fn (object $row): array => $this->mapTimelineRow($row));
    }

    private function buildNoteRows(array $filters): Collection
    {
        if (!Schema::hasTable('notas_credito_debito')) {
            return collect();
        }
        if (($filters['cuenta_id'] ?? 0) > 0 && !Schema::hasColumn('notas_credito_debito', 'cuenta_financiera_id')) {
            return collect();
        }
        if (($filters['metodo_id'] ?? 0) > 0 && !Schema::hasColumn('notas_credito_debito', 'metodo_pago_id')) {
            return collect();
        }

        $query = DB::table('notas_credito_debito as n');
        if (Schema::hasTable('cuentas_financieras')) {
            $query->leftJoin('cuentas_financieras as cf', 'cf.id', '=', 'n.cuenta_financiera_id');
        }
        if (Schema::hasTable('metodos_pago')) {
            $query->leftJoin('metodos_pago as mp', 'mp.id', '=', 'n.metodo_pago_id');
        }
        if (Schema::hasTable('sucursales') && Schema::hasColumn('notas_credito_debito', 'sucursal_id')) {
            $query->leftJoin('sucursales as s', 's.id', '=', 'n.sucursal_id');
        }

        $dateColumn = Schema::hasColumn('notas_credito_debito', 'fecha_operacion') ? 'n.fecha_operacion' : 'n.created_at';
        $this->applyDateFilter($query, $dateColumn, $filters);
        $this->applyCommonFilters(
            $query,
            $filters,
            Schema::hasColumn('notas_credito_debito', 'moneda') ? 'n.moneda' : null,
            Schema::hasColumn('notas_credito_debito', 'tipo') ? 'n.tipo' : null,
            Schema::hasColumn('notas_credito_debito', 'cuenta_financiera_id') ? 'n.cuenta_financiera_id' : null,
            Schema::hasColumn('notas_credito_debito', 'metodo_pago_id') ? 'n.metodo_pago_id' : null
        );
        if (($filters['selected_branch'] ?? 'all') !== 'all' && Schema::hasColumn('notas_credito_debito', 'sucursal_id')) {
            $query->where('n.sucursal_id', '=', (int) ($filters['branch_ids'][0] ?? 0));
        }
        if (Schema::hasTable('cuentas_financieras_movimientos') && Schema::hasColumn('cuentas_financieras_movimientos', 'nota_credito_debito_id')) {
            $query->whereNotExists(function ($subquery): void {
                $subquery
                    ->selectRaw('1')
                    ->from('cuentas_financieras_movimientos as mn')
                    ->whereColumn('mn.nota_credito_debito_id', 'n.id');
            });
        }

        $searchColumns = [];
        foreach (['codigo', 'referencia', 'motivo', 'descripcion', 'tercero'] as $column) {
            if (Schema::hasColumn('notas_credito_debito', $column)) {
                $searchColumns[] = 'n.' . $column;
            }
        }
        if (Schema::hasTable('cuentas_financieras')) {
            $searchColumns[] = 'cf.nombre';
        }
        if (Schema::hasTable('metodos_pago')) {
            $searchColumns[] = 'mp.nombre';
        }
        $this->applySearch($query, $filters, $searchColumns);

        return $query
            ->selectRaw("'nota' as source_code")
            ->selectRaw('n.id as id')
            ->selectRaw($dateColumn . ' as date')
            ->selectRaw('COALESCE(n.tipo, "credito") as naturaleza')
            ->selectRaw('COALESCE(n.moneda, cf.moneda, "VES") as moneda')
            ->selectRaw('COALESCE(n.monto, 0) as amount_native')
            ->selectRaw('COALESCE(n.monto_ves, 0) as amount_ves')
            ->selectRaw('COALESCE(n.monto_usd, 0) as amount_usd')
            ->selectRaw(Schema::hasTable('cuentas_financieras') ? 'COALESCE(cf.nombre, "") as account_label' : '"" as account_label')
            ->selectRaw(Schema::hasTable('metodos_pago') ? 'COALESCE(mp.nombre, "") as method_label' : '"" as method_label')
            ->selectRaw(Schema::hasTable('sucursales') && Schema::hasColumn('notas_credito_debito', 'sucursal_id') ? 'COALESCE(s.nombre, "") as branch_name' : '"" as branch_name')
            ->selectRaw(Schema::hasTable('sucursales') && Schema::hasColumn('notas_credito_debito', 'sucursal_id') ? 'COALESCE(s.codigo, "") as branch_code' : '"" as branch_code')
            ->selectRaw('COALESCE(n.codigo, n.referencia, "") as reference')
            ->selectRaw('COALESCE(n.motivo, n.descripcion, n.tercero, "") as description')
            ->selectRaw('CASE WHEN COALESCE(n.estado, "") = "anulada" THEN "Nota anulada" WHEN COALESCE(n.tipo, "credito") = "debito" THEN "Nota de debito" ELSE "Nota de credito" END as origin')
            ->get()
            ->map(fn (object $row): array => $this->mapTimelineRow($row));
    }

    private function buildPaymentRows(array $filters): Collection
    {
        if (!Schema::hasTable('pagos') || ($filters['cuenta_id'] ?? 0) > 0) {
            return collect();
        }
        if (($filters['naturaleza'] ?? '') === 'debito') {
            return collect();
        }

        $query = DB::table('pagos as p');
        $hasSales = Schema::hasTable('ventas');
        $hasMethods = Schema::hasTable('metodos_pago');
        $hasBranches = $hasSales && Schema::hasTable('sucursales');
        if ($hasSales) {
            $query->leftJoin('ventas as v', 'v.id', '=', 'p.venta_id');
        }
        if ($hasMethods) {
            $query->leftJoin('metodos_pago as mp', 'mp.id', '=', 'p.metodo_pago_id');
        }
        if ($hasBranches) {
            $query->leftJoin('sucursales as s', 's.id', '=', 'v.sucursal_id');
        }

        if (Schema::hasColumn('pagos', 'autorizado')) {
            $query->where('p.autorizado', '=', 1);
        }
        if ($hasSales && Schema::hasColumn('ventas', 'estado')) {
            $query->where('v.estado', '=', 'emitida');
        }
        $this->applyDateFilter($query, 'p.fecha', $filters);
        $this->applyCommonFilters($query, $filters, 'p.moneda', null, null, 'p.metodo_pago_id');
        if (($filters['selected_branch'] ?? 'all') !== 'all' && $hasSales && Schema::hasColumn('ventas', 'sucursal_id')) {
            $query->where('v.sucursal_id', '=', (int) ($filters['branch_ids'][0] ?? 0));
        }
        $searchColumns = ['p.referencia'];
        if ($hasMethods) {
            $searchColumns[] = 'mp.nombre';
        }
        if ($hasSales) {
            $searchColumns[] = 'v.documento_numero';
        }
        $this->applySearch($query, $filters, $searchColumns);

        return $query
            ->selectRaw("'pago' as source_code")
            ->selectRaw('p.id as id')
            ->selectRaw('p.fecha as date')
            ->selectRaw("'credito' as naturaleza")
            ->selectRaw('COALESCE(p.moneda, mp.moneda, "VES") as moneda')
            ->selectRaw('COALESCE(p.monto, 0) as amount_native')
            ->selectRaw($this->paymentVesExpression() . ' as amount_ves')
            ->selectRaw($this->paymentUsdExpression() . ' as amount_usd')
            ->selectRaw('"" as account_label')
            ->selectRaw($hasMethods ? 'COALESCE(mp.nombre, "") as method_label' : '"" as method_label')
            ->selectRaw($hasBranches ? 'COALESCE(s.nombre, "") as branch_name' : '"" as branch_name')
            ->selectRaw($hasBranches ? 'COALESCE(s.codigo, "") as branch_code' : '"" as branch_code')
            ->selectRaw($hasSales ? 'COALESCE(p.referencia, v.documento_numero, "") as reference' : 'COALESCE(p.referencia, "") as reference')
            ->selectRaw($hasSales ? 'COALESCE(v.documento_numero, "") as description' : '"" as description')
            ->selectRaw("'Cobro autorizado' as origin")
            ->get()
            ->map(fn (object $row): array => $this->mapTimelineRow($row));
    }

    private function buildIgtfRows(array $filters): Collection
    {
        if (!Schema::hasTable('igtf_movimientos') || ($filters['cuenta_id'] ?? 0) > 0 || ($filters['metodo_id'] ?? 0) > 0 || ($filters['naturaleza'] ?? '') === 'credito') {
            return collect();
        }

        $query = DB::table('igtf_movimientos as i');
        $hasSales = Schema::hasTable('ventas');
        $hasBranches = $hasSales && Schema::hasTable('sucursales');
        if ($hasSales) {
            $query->leftJoin('ventas as v', 'v.id', '=', 'i.venta_id');
        }
        if ($hasBranches) {
            $query->leftJoin('sucursales as s', 's.id', '=', 'v.sucursal_id');
        }

        $this->applyDateFilter($query, 'i.created_at', $filters);
        if (trim((string) ($filters['moneda'] ?? '')) !== '') {
            $query->where('i.moneda', '=', (string) $filters['moneda']);
        }
        if (($filters['selected_branch'] ?? 'all') !== 'all' && $hasSales && Schema::hasColumn('ventas', 'sucursal_id')) {
            $query->where('v.sucursal_id', '=', (int) ($filters['branch_ids'][0] ?? 0));
        }
        $this->applySearch($query, $filters, $hasSales ? ['v.documento_numero'] : []);

        return $query
            ->selectRaw("'igtf' as source_code")
            ->selectRaw('i.id as id')
            ->selectRaw('i.created_at as date')
            ->selectRaw("'debito' as naturaleza")
            ->selectRaw('COALESCE(i.moneda, "VES") as moneda')
            ->selectRaw('COALESCE(i.monto_calculado, 0) as amount_native')
            ->selectRaw('COALESCE(i.monto_calculado, 0) as amount_ves')
            ->selectRaw('0 as amount_usd')
            ->selectRaw('"" as account_label')
            ->selectRaw('"IGTF" as method_label')
            ->selectRaw($hasBranches ? 'COALESCE(s.nombre, "") as branch_name' : '"" as branch_name')
            ->selectRaw($hasBranches ? 'COALESCE(s.codigo, "") as branch_code' : '"" as branch_code')
            ->selectRaw($hasSales ? 'COALESCE(v.documento_numero, "") as reference' : '"" as reference')
            ->selectRaw('"Impuesto IGTF" as description')
            ->selectRaw('"IGTF" as origin')
            ->get()
            ->map(fn (object $row): array => $this->mapTimelineRow($row));
    }

    private function mapTimelineRow(object $row): array
    {
        $currency = Str::upper(trim((string) ($row->moneda ?? 'VES'))) ?: 'VES';
        $native = round((float) ($row->amount_native ?? 0), 2);
        $equivalents = $this->resolveTimelineAmountEquivalents(
            $currency,
            $native,
            round((float) ($row->amount_ves ?? 0), 2),
            round((float) ($row->amount_usd ?? 0), 2)
        );
        $ves = $equivalents['ves'];
        $usd = $equivalents['usd'];
        $chartValue = $ves !== null ? abs($ves) : abs($native);
        $alternateEquivalentLabel = (string) $equivalents['alternate_label'];
        $branchLabel = trim(implode(' | ', array_values(array_filter([
            trim((string) ($row->branch_code ?? '')),
            trim((string) ($row->branch_name ?? '')),
        ], static fn ($value): bool => $value !== ''))));

        return [
            'id' => (int) ($row->id ?? 0),
            'source_code' => trim((string) ($row->source_code ?? '')),
            'source_label' => $this->normalizeOriginLabel((string) ($row->origin ?? $row->source_code ?? 'Movimiento')),
            'date' => trim((string) ($row->date ?? '')),
            'date_sort' => trim((string) ($row->date ?? '')),
            'date_label' => $this->formatDateTimeLabel((string) ($row->date ?? '')),
            'naturaleza' => trim((string) ($row->naturaleza ?? 'credito')) === 'debito' ? 'debito' : 'credito',
            'naturaleza_label' => trim((string) ($row->naturaleza ?? 'credito')) === 'debito' ? 'Egreso' : 'Ingreso',
            'moneda' => $currency,
            'amount_native_value' => $native,
            'amount_native_label' => $this->formatMoney($native) . ' ' . $currency,
            'amount_ves_value' => $ves ?? 0.0,
            'amount_ves_label' => $ves !== null ? $this->formatMoney($ves) : 'N/D',
            'amount_usd_value' => $usd ?? 0.0,
            'amount_usd_label' => $usd !== null ? $this->formatMoney($usd) : 'N/D',
            'amount_alternate_equivalent_label' => $alternateEquivalentLabel,
            'amount_alternate_equivalent_available' => $alternateEquivalentLabel !== '',
            'amount_chart_value' => $chartValue,
            'account_label' => trim((string) ($row->account_label ?? '')) ?: 'Sin cuenta',
            'method_label' => trim((string) ($row->method_label ?? '')) ?: 'Sin metodo',
            'branch_label' => $branchLabel !== '' ? $branchLabel : 'Sin sucursal',
            'reference' => trim((string) ($row->reference ?? '')) ?: '-',
            'description' => trim((string) ($row->description ?? '')) ?: '-',
        ];
    }

    private function resolveBalances(array $filters): array
    {
        if (!Schema::hasTable('cuentas_financieras')) {
            return ['accounts' => [], 'by_currency' => [], 'total_ves' => 0.0, 'active_accounts' => 0];
        }

        $query = DB::table('cuentas_financieras as cf');
        if (($filters['cuenta_id'] ?? 0) > 0) {
            $query->where('cf.id', '=', (int) $filters['cuenta_id']);
        }
        if (trim((string) ($filters['moneda'] ?? '')) !== '') {
            $query->where('cf.moneda', '=', (string) $filters['moneda']);
        }

        $rows = $query->orderBy('cf.nombre')->get(['cf.id', 'cf.nombre', 'cf.institucion', 'cf.moneda', 'cf.saldo_actual', 'cf.activo']);
        $accounts = $rows->map(function (object $row): array {
            $currency = Str::upper(trim((string) ($row->moneda ?? 'VES'))) ?: 'VES';
            $balance = round((float) ($row->saldo_actual ?? 0), 2);
            $rateToVes = $this->resolveRateToVes($currency);
            $vesEquivalent = $rateToVes !== null ? round($balance * $rateToVes, 2) : null;
            $alternateEquivalentLabel = $this->resolveAlternateBalanceEquivalentLabel($currency, $balance, $vesEquivalent);

            return [
                'id' => (int) ($row->id ?? 0),
                'label' => trim((string) ($row->nombre ?? 'Cuenta')) ?: 'Cuenta',
                'support_label' => trim((string) ($row->institucion ?? '')) ?: $currency,
                'moneda' => $currency,
                'saldo_value' => $balance,
                'saldo_ves_value' => $vesEquivalent ?? 0.0,
                'saldo_ves_equivalent_value' => $vesEquivalent,
                'saldo_ves_equivalent_available' => $vesEquivalent !== null,
                'saldo_ves_equivalent_label' => $vesEquivalent !== null ? $this->formatMoney($vesEquivalent) . ' VES' : '',
                'saldo_alternate_equivalent_label' => $alternateEquivalentLabel,
                'saldo_alternate_equivalent_available' => $alternateEquivalentLabel !== '',
                'saldo_chart_value' => abs($balance),
                'saldo_label' => $this->formatMoney($balance) . ' ' . $currency,
                'activo' => (bool) ($row->activo ?? false),
            ];
        })->values();
        $byCurrency = $accounts
            ->groupBy('moneda')
            ->map(function (Collection $items, string $currency): array {
                $availableEquivalentItems = $items->filter(static fn (array $item): bool => (bool) ($item['saldo_ves_equivalent_available'] ?? false));
                $equivalentTotal = $availableEquivalentItems->sum('saldo_ves_equivalent_value');
                $alternateEquivalentLabel = $this->resolveAlternateBalanceEquivalentLabel(
                    $currency,
                    (float) $items->sum('saldo_value'),
                    $availableEquivalentItems->isNotEmpty() ? (float) $equivalentTotal : null
                );

                return [
                    'currency' => $currency,
                    'total_label' => $this->formatMoney((float) $items->sum('saldo_value')) . ' ' . $currency,
                    'total_ves_equivalent_label' => $availableEquivalentItems->isNotEmpty() ? $this->formatMoney((float) $equivalentTotal) . ' VES' : '',
                    'total_ves_equivalent_available' => $availableEquivalentItems->isNotEmpty(),
                    'total_alternate_equivalent_label' => $alternateEquivalentLabel,
                    'total_alternate_equivalent_available' => $alternateEquivalentLabel !== '',
                    'accounts' => $items->count(),
                ];
            })
            ->values();

        return [
            'accounts' => $accounts->all(),
            'by_currency' => $byCurrency->all(),
            'total_label' => $byCurrency->pluck('total_label')->filter()->implode(' / ') ?: '0,00',
            'total_ves' => round((float) $accounts->sum('saldo_ves_value'), 2),
            'active_accounts' => $accounts->where('activo', true)->count(),
        ];
    }

    private function resolveAlternateAmountEquivalentLabel(string $currency, float $nativeAmount, float $vesAmount, float $usdAmount): string
    {
        $normalized = Str::upper(trim($currency)) ?: 'VES';
        if ($normalized === 'VES') {
            $usdEquivalent = $this->resolveVesToUsdEquivalent($nativeAmount);
            if ($usdEquivalent === null) {
                $usdEquivalent = abs($usdAmount) > 0.00001 ? $usdAmount : null;
            }

            return $usdEquivalent !== null ? $this->formatMoney($usdEquivalent) . ' USD' : '';
        }

        $rateToVes = $this->resolveRateToVes($normalized);
        $vesEquivalent = $rateToVes !== null ? round($nativeAmount * $rateToVes, 2) : null;
        if ($vesEquivalent === null) {
            $vesEquivalent = abs($vesAmount) > 0.00001 ? $vesAmount : null;
        }

        return $vesEquivalent !== null ? $this->formatMoney($vesEquivalent) . ' VES' : '';
    }

    /**
     * @return array{ves: float|null, usd: float|null, alternate_label: string}
     */
    private function resolveTimelineAmountEquivalents(string $currency, float $nativeAmount, float $rawVesAmount, float $rawUsdAmount): array
    {
        $normalized = Str::upper(trim($currency)) ?: 'VES';
        $vesEquivalent = null;
        $usdEquivalent = null;

        if ($normalized === 'VES') {
            $vesEquivalent = round($nativeAmount, 2);
            $usdEquivalent = $this->resolveVesToUsdEquivalent($nativeAmount);
            if ($usdEquivalent === null && abs($rawUsdAmount) > 0.00001) {
                $usdEquivalent = round($rawUsdAmount, 2);
            }
        } elseif ($normalized === 'USD') {
            $usdEquivalent = round($nativeAmount, 2);
            $rateToVes = $this->resolveRateToVes('USD');
            $vesEquivalent = $rateToVes !== null
                ? round($nativeAmount * $rateToVes, 2)
                : (abs($rawVesAmount) > 0.00001 ? round($rawVesAmount, 2) : null);
        } else {
            $rateToVes = $this->resolveRateToVes($normalized);
            $vesEquivalent = $rateToVes !== null
                ? round($nativeAmount * $rateToVes, 2)
                : (abs($rawVesAmount) > 0.00001 ? round($rawVesAmount, 2) : null);
            $usdEquivalent = $vesEquivalent !== null
                ? $this->resolveVesToUsdEquivalent($vesEquivalent)
                : (abs($rawUsdAmount) > 0.00001 ? round($rawUsdAmount, 2) : null);
        }

        $alternateLabel = $normalized === 'VES'
            ? ($usdEquivalent !== null ? $this->formatMoney($usdEquivalent) . ' USD' : '')
            : ($vesEquivalent !== null ? $this->formatMoney($vesEquivalent) . ' VES' : '');

        return [
            'ves' => $vesEquivalent,
            'usd' => $usdEquivalent,
            'alternate_label' => $alternateLabel,
        ];
    }

    private function resolveAlternateBalanceEquivalentLabel(string $currency, float $nativeBalance, ?float $vesEquivalent): string
    {
        $normalized = Str::upper(trim($currency)) ?: 'VES';
        if ($normalized === 'VES') {
            $usdEquivalent = $this->resolveVesToUsdEquivalent($nativeBalance);
            if ($usdEquivalent === null) {
                return '';
            }

            return $this->formatMoney($usdEquivalent) . ' USD';
        }

        return $vesEquivalent !== null ? $this->formatMoney($vesEquivalent) . ' VES' : '';
    }

    private function resolveVesAggregateAlternateLabel(float $vesAmount): string
    {
        if (abs($vesAmount) < 0.00001) {
            return '';
        }

        $usdEquivalent = $this->resolveVesToUsdEquivalent($vesAmount);

        return $usdEquivalent !== null ? $this->formatMoney($usdEquivalent) . ' USD' : '';
    }

    private function resolveVesToUsdEquivalent(float $vesAmount): ?float
    {
        $rateUsdToVes = $this->resolveRateToVes('USD');
        if ($rateUsdToVes === null || $rateUsdToVes <= 0) {
            return null;
        }

        return round($vesAmount / $rateUsdToVes, 2);
    }

    private function resolveRateToVes(string $currency): ?float
    {
        $normalized = Str::upper(trim($currency)) ?: 'VES';
        if ($normalized === 'VES') {
            return 1.0;
        }
        if (array_key_exists($normalized, $this->rateToVesCache)) {
            return $this->rateToVesCache[$normalized];
        }
        if (!Schema::hasTable('tasas_cambio')) {
            $this->rateToVesCache[$normalized] = null;

            return null;
        }
        if (
            !Schema::hasColumn('tasas_cambio', 'moneda_origen')
            || !Schema::hasColumn('tasas_cambio', 'moneda_destino')
            || !Schema::hasColumn('tasas_cambio', 'valor')
        ) {
            $this->rateToVesCache[$normalized] = null;

            return null;
        }

        $buildRateQuery = function () {
            $query = DB::table('tasas_cambio');
            if (Schema::hasColumn('tasas_cambio', 'aprobado')) {
                $query->where('aprobado', '=', 1);
            } elseif (Schema::hasColumn('tasas_cambio', 'activo')) {
                $query->where('activo', '=', 1);
            }

            foreach (['actualizada_en', 'fecha', 'updated_at', 'created_at', 'id'] as $column) {
                if (Schema::hasColumn('tasas_cambio', $column)) {
                    $query->orderByDesc($column);
                    break;
                }
            }

            return $query;
        };

        $direct = $buildRateQuery()
            ->whereRaw('UPPER(moneda_origen) = ?', [$normalized])
            ->whereRaw('UPPER(moneda_destino) = ?', ['VES']);

        $directRate = $direct->value('valor');
        if (is_numeric($directRate) && (float) $directRate > 0) {
            $this->rateToVesCache[$normalized] = round((float) $directRate, 6);

            return $this->rateToVesCache[$normalized];
        }

        $inverse = $buildRateQuery()
            ->whereRaw('UPPER(moneda_origen) = ?', ['VES'])
            ->whereRaw('UPPER(moneda_destino) = ?', [$normalized]);

        $inverseRate = $inverse->value('valor');
        $normalizedRate = is_numeric($inverseRate) && (float) $inverseRate > 0
            ? round(1 / (float) $inverseRate, 6)
            : null;
        $this->rateToVesCache[$normalized] = $normalizedRate;

        return $normalizedRate;
    }

    private function withShareLabels(array $rows): array
    {
        $total = collect($rows)->sum('value');

        return collect($rows)->map(function (array $row) use ($total): array {
            $share = $total > 0 ? round(((float) ($row['value'] ?? 0) / $total) * 100, 1) : 0.0;
            $row['value'] = $share;
            $row['value_label'] = number_format($share, 1, ',', '.') . '%';

            return $row;
        })->values()->all();
    }

    private function formatNativeFlowLabel(Collection $rows, bool $signed = false): string
    {
        $labels = $this->nativeFlowGroups($rows, $signed)
            ->map(fn (float $total, string $currency): string => abs($total) > 0.00001
                ? $this->formatMoney($total) . ' ' . (Str::upper(trim($currency)) ?: 'VES')
                : '')
            ->filter(static fn (string $label): bool => $label !== '')
            ->values()
            ->all();

        return $labels !== [] ? implode(' / ', $labels) : '0,00';
    }

    private function resolveFlowAlternateLabel(Collection $rows, float $vesTotal, bool $signed = false): string
    {
        $groups = $this->nativeFlowGroups($rows, $signed);
        if ($groups->isEmpty()) {
            return '';
        }

        if ($groups->count() === 1) {
            $currency = Str::upper(trim((string) $groups->keys()->first())) ?: 'VES';
            $nativeTotal = (float) $groups->first();
            $currencyRows = $rows->where('moneda', $currency);
            $vesGroupTotal = (float) $currencyRows->sum(function (array $row) use ($signed): float {
                $amount = (float) ($row['amount_ves_value'] ?? 0);

                return $signed && ($row['naturaleza'] ?? 'credito') === 'debito' ? -$amount : $amount;
            });
            $usdGroupTotal = (float) $currencyRows->sum(function (array $row) use ($signed): float {
                $amount = (float) ($row['amount_usd_value'] ?? 0);

                return $signed && ($row['naturaleza'] ?? 'credito') === 'debito' ? -$amount : $amount;
            });

            return $this->resolveAlternateAmountEquivalentLabel($currency, $nativeTotal, $vesGroupTotal, $usdGroupTotal);
        }

        return abs($vesTotal) > 0.00001 ? $this->formatMoney($vesTotal) . ' VES' : '';
    }

    private function nativeFlowGroups(Collection $rows, bool $signed = false): Collection
    {
        return $rows
            ->groupBy('moneda')
            ->map(function (Collection $items) use ($signed): float {
                return (float) $items->sum(function (array $row) use ($signed): float {
                    $amount = (float) ($row['amount_native_value'] ?? 0);

                    return $signed && ($row['naturaleza'] ?? 'credito') === 'debito' ? -$amount : $amount;
                });
            })
            ->filter(static fn (float $total): bool => abs($total) > 0.00001);
    }

    private function formatFlowLabel(Collection $rows, float $vesTotal, bool $signed = false): string
    {
        if (abs($vesTotal) > 0.00001) {
            return $this->formatMoney($vesTotal) . ' VES';
        }

        $labels = $rows
            ->groupBy('moneda')
            ->map(function (Collection $items, string $currency) use ($signed): string {
                $total = $items->sum(function (array $row) use ($signed): float {
                    $amount = (float) ($row['amount_native_value'] ?? 0);
                    if (!$signed) {
                        return $amount;
                    }

                    return ($row['naturaleza'] ?? 'credito') === 'debito' ? -$amount : $amount;
                });

                return abs((float) $total) > 0.00001
                    ? $this->formatMoney((float) $total) . ' ' . (Str::upper(trim($currency)) ?: 'VES')
                    : '';
            })
            ->filter(static fn (string $label): bool => $label !== '')
            ->values()
            ->all();

        return $labels !== [] ? implode(' / ', $labels) : '0,00';
    }

    private function buildInsights(array $charts, array $accounts, array $methods, string $netLabel, array $balances): array
    {
        $topDay = collect($charts['daily']['points'] ?? [])->sortByDesc(static fn (array $row): float => abs((float) ($row['value'] ?? 0)))->first();
        $topAccount = $accounts[0] ?? null;
        $topMethod = $methods[0] ?? null;

        return [
            ['title' => 'Flujo neto', 'body' => 'El periodo cierra con neto de ' . $netLabel . '.'],
            ['title' => 'Mayor movimiento diario', 'body' => is_array($topDay) ? (($topDay['short_label'] ?? '-') . ' concentro ' . ($topDay['value_label'] ?? '0,00') . ' en ' . (int) ($topDay['count'] ?? 0) . ' operaciones.') : 'No hay operaciones financieras en el rango.'],
            ['title' => 'Liquidez disponible', 'body' => is_array($topAccount) ? (($topAccount['label'] ?? 'Cuenta') . ' lidera saldos con ' . ($topAccount['metric_label'] ?? '0,00') . '.') : 'No hay cuentas financieras disponibles para el filtro.'],
            ['title' => 'Metodo destacado', 'body' => is_array($topMethod) ? (($topMethod['label'] ?? 'Metodo') . ' acumula ' . ($topMethod['metric_label'] ?? '0,00') . ' en cobros autorizados.') : 'No hay cobros autorizados en el periodo.'],
        ];
    }

    private function applyDateFilter($query, string $column, array $filters): void
    {
        if (trim((string) ($filters['fecha_desde'] ?? '')) !== '') {
            $query->whereDate($column, '>=', (string) $filters['fecha_desde']);
        }
        if (trim((string) ($filters['fecha_hasta'] ?? '')) !== '') {
            $query->whereDate($column, '<=', (string) $filters['fecha_hasta']);
        }
    }

    private function applyCommonFilters($query, array $filters, ?string $currencyColumn, ?string $natureColumn, ?string $accountColumn, ?string $methodColumn): void
    {
        if ($currencyColumn !== null && trim((string) ($filters['moneda'] ?? '')) !== '') {
            $query->where($currencyColumn, '=', (string) $filters['moneda']);
        }
        if ($natureColumn !== null && in_array((string) ($filters['naturaleza'] ?? ''), ['credito', 'debito'], true)) {
            $query->where($natureColumn, '=', (string) $filters['naturaleza']);
        }
        if ($accountColumn !== null && ($filters['cuenta_id'] ?? 0) > 0) {
            $query->where($accountColumn, '=', (int) $filters['cuenta_id']);
        }
        if ($methodColumn !== null && ($filters['metodo_id'] ?? 0) > 0) {
            $query->where($methodColumn, '=', (int) $filters['metodo_id']);
        }
    }

    private function applySearch($query, array $filters, array $columns): void
    {
        $search = trim((string) ($filters['q'] ?? ''));
        if ($search === '' || $columns === []) {
            return;
        }

        $query->where(function ($builder) use ($columns, $search): void {
            foreach ($columns as $column) {
                $builder->orWhere($column, 'like', '%' . $search . '%');
            }
        });
    }

    private function paymentVesExpression(): string
    {
        return "CASE WHEN UPPER(COALESCE(p.moneda, 'VES')) = 'VES' THEN COALESCE(p.monto, 0) WHEN COALESCE(p.tasa_valor_aplicada, 0) > 0 THEN COALESCE(p.monto, 0) * COALESCE(p.tasa_valor_aplicada, 0) ELSE 0 END";
    }

    private function paymentUsdExpression(): string
    {
        return "CASE WHEN UPPER(COALESCE(p.moneda, 'VES')) = 'USD' THEN COALESCE(p.monto, 0) WHEN COALESCE(p.tasa_valor_aplicada, 0) > 0 THEN COALESCE(p.monto, 0) / COALESCE(p.tasa_valor_aplicada, 0) ELSE 0 END";
    }

    private function resolveAccountOptions(): Collection
    {
        if (!Schema::hasTable('cuentas_financieras')) {
            return collect();
        }

        return DB::table('cuentas_financieras')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'moneda', 'activo'])
            ->map(static fn (object $row): array => [
                'value' => (int) ($row->id ?? 0),
                'label' => trim((string) ($row->nombre ?? 'Cuenta')) . ' | ' . Str::upper(trim((string) ($row->moneda ?? 'VES'))),
                'active' => (bool) ($row->activo ?? false),
            ]);
    }

    private function resolveMethodOptions(): Collection
    {
        if (!Schema::hasTable('metodos_pago')) {
            return collect();
        }

        return DB::table('metodos_pago')
            ->where('activo', '=', 1)
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'moneda'])
            ->map(static fn (object $row): array => [
                'value' => (int) ($row->id ?? 0),
                'label' => trim((string) ($row->nombre ?? 'Metodo')) . ' | ' . Str::upper(trim((string) ($row->moneda ?? 'VES'))),
            ]);
    }

    private function resolveCurrencyOptions(): Collection
    {
        $currencies = collect();
        foreach ([['cuentas_financieras', 'moneda'], ['cuentas_financieras_movimientos', 'moneda'], ['pagos', 'moneda']] as [$table, $column]) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                $currencies = $currencies->merge(DB::table($table)->whereNotNull($column)->distinct()->pluck($column));
            }
        }

        return $currencies
            ->map(static fn ($value): string => Str::upper(trim((string) $value)))
            ->filter(static fn (string $value): bool => $value !== '')
            ->unique()
            ->sort()
            ->values()
            ->map(static fn (string $value): array => ['value' => $value, 'label' => $value]);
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
        $code = trim((string) ($row->codigo ?? ''));
        $name = trim((string) ($row->nombre ?? ''));
        $label = trim(implode(' | ', array_values(array_filter([$code, $name], static fn ($value): bool => $value !== ''))));

        return ['id' => (int) ($row->id ?? 0), 'codigo' => $code, 'nombre' => $name, 'label' => $label !== '' ? $label : ('Sucursal #' . (int) ($row->id ?? 0))];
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

    private function resolveCompany(): array
    {
        if (!Schema::hasTable('empresa_configuraciones')) {
            return ['nombre_comercial' => 'Empresa', 'razon_social' => '', 'documento_fiscal' => '', 'telefono_principal' => '', 'email' => '', 'sitio_web' => '', 'direccion_fiscal' => '', 'slogan' => '', 'logo_data_uri' => null];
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

    private function resolveSelectedBranchesLabel(array $branchIds): string
    {
        if ($branchIds === [] || !Schema::hasTable('sucursales')) {
            return 'Todas';
        }

        $labels = DB::table('sucursales')->whereIn('id', $branchIds)->orderBy('nombre')->get(['id', 'codigo', 'nombre'])->map(fn (object $row): string => $this->mapBranchRow($row)['label'])->values()->all();

        return $labels !== [] ? implode(' / ', $labels) : 'Todas';
    }

    private function resolveAccountLabel(int $accountId): string
    {
        if ($accountId <= 0 || !Schema::hasTable('cuentas_financieras')) {
            return 'Todas';
        }

        $row = DB::table('cuentas_financieras')->where('id', '=', $accountId)->first(['nombre', 'moneda']);

        return $row ? (trim((string) $row->nombre) . ' | ' . Str::upper((string) $row->moneda)) : 'Todas';
    }

    private function resolveMethodLabel(int $methodId): string
    {
        if ($methodId <= 0 || !Schema::hasTable('metodos_pago')) {
            return 'Todos';
        }

        $row = DB::table('metodos_pago')->where('id', '=', $methodId)->first(['nombre', 'moneda']);

        return $row ? (trim((string) $row->nombre) . ' | ' . Str::upper((string) $row->moneda)) : 'Todos';
    }

    private function normalizeOriginLabel(string $value): string
    {
        return match (Str::lower(trim($value))) {
            'nota_credito' => 'Nota de credito',
            'nota_debito' => 'Nota de debito',
            'anulacion_nota' => 'Anulacion de nota',
            'saldo_inicial' => 'Saldo inicial',
            'pago', 'cobro autorizado' => 'Cobro autorizado',
            'igtf' => 'IGTF',
            default => Str::title(str_replace(['_', '-'], ' ', trim($value) ?: 'Movimiento')),
        };
    }

    private function normalizeDate(string $value): string
    {
        try {
            return Carbon::parse(trim($value) ?: now())->format('Y-m-d');
        } catch (\Throwable) {
            return now()->format('Y-m-d');
        }
    }

    private function formatDateTimeLabel(string $value): string
    {
        try {
            return trim($value) !== '' ? Carbon::parse($value)->format('d/m/Y h:i A') : '-';
        } catch (\Throwable) {
            return '-';
        }
    }

    private function formatDateLabel(string $value): string
    {
        try {
            return trim($value) !== '' ? Carbon::parse($value)->format('d/m/Y') : '-';
        } catch (\Throwable) {
            return $value;
        }
    }

    private function formatDayShortLabel(string $value): string
    {
        try {
            return trim($value) !== '' ? Carbon::parse($value)->format('d M') : '-';
        } catch (\Throwable) {
            return $value;
        }
    }

    private function formatMoney(float $value): string
    {
        return number_format($value, 2, ',', '.');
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
