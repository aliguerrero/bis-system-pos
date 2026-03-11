<?php

namespace App\Http\Controllers\Ventas;

use App\Http\Controllers\Controller;
use App\Support\PosEquipoRegistry;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CobrosPagosController extends Controller
{
    /**
     * @var array<int, string>
     */
    private const POS_ALLOWED_ROLE_NAMES = ['admin', 'supervisor', 'cajero', 'cajera'];

    private const TAB_PAYMENTS = 'pagos';
    private const TAB_CREDIT_INSTALLMENTS = 'abonos';
    private const DEFAULT_PER_PAGE = 50;
    private const MAX_PER_PAGE = 100;
    private const DEFAULT_RANGE_DAYS = 7;

    public function __construct(
        private readonly PosEquipoRegistry $equipoRegistry
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $roleNames = $this->resolveRoleNames($user ? (int) $user->id : null);
        $canUsePos = $this->hasAllowedPosRole($roleNames);

        return view('ventas.pagos.index', [
            'canUsePos' => $canUsePos,
            'posRoleNames' => $roleNames,
            'isAdminPos' => $this->isManagerRole($roleNames),
        ]);
    }

    public function options(Request $request): JsonResponse
    {
        if (($guard = $this->guardPosAccess($request)) !== null) {
            return $guard;
        }

        $roleNames = $this->resolveRoleNames((int) ($request->user()?->id ?? 0));
        $allowedBranches = $this->resolveAllowedBranches($request, $roleNames);
        $allowedBranchIds = $allowedBranches->pluck('id')->map(static fn ($value): int => (int) $value)->all();
        if ($allowedBranchIds === []) {
            return response()->json([
                'ok' => false,
                'message' => 'No tienes sucursales disponibles para consultar cobros y pagos.',
            ], 403);
        }

        $effectiveBranchId = $this->resolveEffectiveBranchId($request, $allowedBranchIds, true);
        if ($effectiveBranchId === null || !in_array($effectiveBranchId, $allowedBranchIds, true)) {
            $effectiveBranchId = (int) $allowedBranchIds[0];
        }

        $metodosPago = $this->resolvePaymentMethodOptions();
        $equipos = $this->resolveEquipoOptions($effectiveBranchId);
        $cajas = $this->resolveCashSessionOptions($effectiveBranchId);
        $monedas = collect(['VES', 'USD', 'EUR', 'USDT'])
            ->merge($metodosPago->pluck('moneda'))
            ->map(static fn ($value): string => Str::upper(trim((string) $value)))
            ->filter(static fn (string $value): bool => $value !== '')
            ->unique()
            ->values()
            ->map(static fn (string $value): array => [
                'id' => $value,
                'label' => $value,
            ]);

        $defaultTo = now()->startOfDay();
        $defaultFrom = (clone $defaultTo)->subDays(self::DEFAULT_RANGE_DAYS - 1);

        return response()->json([
            'ok' => true,
            'data' => [
                'sucursales' => $allowedBranches->values(),
                'equipos' => $equipos->values(),
                'cajas' => $cajas->values(),
                'metodos_pago' => $metodosPago->values(),
                'monedas' => $monedas->values(),
                'defaults' => [
                    'sucursal_id' => $effectiveBranchId,
                    'fecha_desde' => $defaultFrom->format('Y-m-d'),
                    'fecha_hasta' => $defaultTo->format('Y-m-d'),
                    'per_page' => self::DEFAULT_PER_PAGE,
                    'tab' => self::TAB_PAYMENTS,
                ],
                'tabs' => [
                    ['id' => self::TAB_PAYMENTS, 'label' => 'Cobros/Cambios'],
                    ['id' => self::TAB_CREDIT_INSTALLMENTS, 'label' => 'Abonos credito'],
                ],
                'tipo_movimiento' => [
                    ['id' => '', 'label' => 'Todos'],
                    ['id' => 'pago', 'label' => 'Cobro'],
                    ['id' => 'cambio', 'label' => 'Cambio'],
                ],
                'estado_credito' => [
                    ['id' => 'todos', 'label' => 'Todos'],
                    ['id' => 'vigente', 'label' => 'Vigente'],
                    ['id' => 'pagado', 'label' => 'Pagado'],
                    ['id' => 'anulada', 'label' => 'Anulada'],
                ],
            ],
        ]);
    }

    public function list(Request $request): JsonResponse
    {
        if (($guard = $this->guardPosAccess($request)) !== null) {
            return $guard;
        }

        $tab = $this->normalizeTab((string) $request->query('tab', self::TAB_PAYMENTS));
        if ($tab === self::TAB_CREDIT_INSTALLMENTS && ! $this->supportsCreditInstallments()) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro la estructura de abonos de credito en este servidor.',
            ], 503);
        }

        $roleNames = $this->resolveRoleNames((int) ($request->user()?->id ?? 0));
        $allowedBranches = $this->resolveAllowedBranches($request, $roleNames);
        $allowedBranchIds = $allowedBranches->pluck('id')->map(static fn ($value): int => (int) $value)->all();
        if ($allowedBranchIds === []) {
            return response()->json([
                'ok' => false,
                'message' => 'No tienes sucursales disponibles para consultar cobros y pagos.',
            ], 403);
        }

        $filtersResult = $this->resolveFilters($request, $tab, $allowedBranchIds);
        if ($filtersResult instanceof JsonResponse) {
            return $filtersResult;
        }

        $filters = $filtersResult;
        if ($tab === self::TAB_CREDIT_INSTALLMENTS) {
            $payload = $this->listCreditInstallments($filters);
        } else {
            $payload = $this->listPayments($filters);
        }

        return response()->json([
            'ok' => true,
            'tab' => $tab,
            'rows' => $payload['rows'],
            'summary' => $payload['summary'],
            'meta' => [
                'page' => $payload['meta']['page'],
                'per_page' => $payload['meta']['per_page'],
                'total' => $payload['meta']['total'],
                'last_page' => $payload['meta']['last_page'],
                'sucursal_id' => $filters['sucursal_id'],
                'filtros' => $filters['raw_filters'],
            ],
        ]);
    }

    public function detail(Request $request, string $tab, int $id): JsonResponse
    {
        if (($guard = $this->guardPosAccess($request)) !== null) {
            return $guard;
        }

        $normalizedTab = $this->normalizeTab($tab);
        if ($normalizedTab === self::TAB_CREDIT_INSTALLMENTS && ! $this->supportsCreditInstallments()) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro la estructura de abonos de credito en este servidor.',
            ], 503);
        }

        $roleNames = $this->resolveRoleNames((int) ($request->user()?->id ?? 0));
        $allowedBranches = $this->resolveAllowedBranches($request, $roleNames);
        $allowedBranchIds = $allowedBranches->pluck('id')->map(static fn ($value): int => (int) $value)->all();
        if ($allowedBranchIds === []) {
            return response()->json([
                'ok' => false,
                'message' => 'No tienes sucursales disponibles para consultar detalles.',
            ], 403);
        }

        $branchId = $this->resolveEffectiveBranchId($request, $allowedBranchIds, false);
        if ($branchId === null || !in_array($branchId, $allowedBranchIds, true)) {
            return response()->json([
                'ok' => false,
                'message' => 'Debes seleccionar una sucursal valida para consultar el detalle.',
            ], 422);
        }

        if ($normalizedTab === self::TAB_CREDIT_INSTALLMENTS) {
            $query = $this->buildCreditInstallmentsBaseQuery([
                'sucursal_id' => $branchId,
                'fecha_desde' => null,
                'fecha_hasta' => null,
                'equipo_id' => null,
                'caja_sesion_id' => null,
                'metodo_pago_id' => null,
                'moneda' => '',
                'estado_credito' => 'todos',
                'q' => '',
            ])
                ->where('a.id', '=', $id);

            $row = $query->first($this->creditInstallmentSelectColumns());
            if ($row === null) {
                return response()->json([
                    'ok' => false,
                    'message' => 'No se encontro el detalle del abono solicitado.',
                ], 404);
            }

            return response()->json([
                'ok' => true,
                'tab' => $normalizedTab,
                'data' => $this->mapCreditInstallmentRow($row),
            ]);
        }

        $query = $this->buildPaymentsBaseQuery([
            'sucursal_id' => $branchId,
            'fecha_desde' => null,
            'fecha_hasta' => null,
            'equipo_id' => null,
            'caja_sesion_id' => null,
            'metodo_pago_id' => null,
            'moneda' => '',
            'tipo_movimiento' => '',
            'q' => '',
        ])
            ->where('p.id', '=', $id);

        $row = $query->first($this->paymentSelectColumns());
        if ($row === null) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro el detalle del cobro/cambio solicitado.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'tab' => $normalizedTab,
            'data' => $this->mapPaymentRow($row),
        ]);
    }

    public function exportCsv(Request $request): Response|JsonResponse
    {
        if (($guard = $this->guardPosAccess($request)) !== null) {
            return $guard;
        }

        $tab = $this->normalizeTab((string) $request->query('tab', self::TAB_PAYMENTS));
        if ($tab === self::TAB_CREDIT_INSTALLMENTS && ! $this->supportsCreditInstallments()) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro la estructura de abonos de credito en este servidor.',
            ], 503);
        }

        $roleNames = $this->resolveRoleNames((int) ($request->user()?->id ?? 0));
        $allowedBranches = $this->resolveAllowedBranches($request, $roleNames);
        $allowedBranchIds = $allowedBranches->pluck('id')->map(static fn ($value): int => (int) $value)->all();
        if ($allowedBranchIds === []) {
            return response()->json([
                'ok' => false,
                'message' => 'No tienes sucursales disponibles para exportar.',
            ], 403);
        }

        $filtersResult = $this->resolveFilters($request, $tab, $allowedBranchIds, false);
        if ($filtersResult instanceof JsonResponse) {
            return $filtersResult;
        }
        $filters = $filtersResult;

        if ($tab === self::TAB_CREDIT_INSTALLMENTS) {
            $query = $this->buildCreditInstallmentsBaseQuery($filters)
                ->orderByDesc('a.fecha')
                ->orderByDesc('a.id')
                ->limit(10000);
            $rows = $query->get($this->creditInstallmentSelectColumns())
                ->map(fn (object $row): array => $this->mapCreditInstallmentRow($row))
                ->values();

            $headers = [
                'Fecha',
                'Factura',
                'Cliente',
                'Estado credito',
                'Metodo',
                'Monto',
                'Moneda',
                'Monto VES',
                'Equivalente USD',
                'Referencia',
                'Usuario',
                'Equipo',
                'Caja',
            ];
            $csvRows = $rows->map(static function (array $row): array {
                return [
                    (string) ($row['fecha_label'] ?? ''),
                    (string) ($row['documento_numero'] ?? ''),
                    (string) ($row['cliente_label'] ?? ''),
                    (string) ($row['estado_credito_label'] ?? ''),
                    (string) ($row['metodo_label'] ?? ''),
                    (string) ($row['monto_label'] ?? ''),
                    (string) ($row['moneda'] ?? ''),
                    (string) ($row['monto_ves_label'] ?? ''),
                    (string) ($row['monto_usd_equivalente_label'] ?? ''),
                    (string) ($row['referencia'] ?? ''),
                    (string) ($row['usuario_label'] ?? ''),
                    (string) ($row['equipo_label'] ?? ''),
                    (string) ($row['caja_label'] ?? ''),
                ];
            })->all();
        } else {
            $query = $this->buildPaymentsBaseQuery($filters)
                ->orderByDesc('p.fecha')
                ->orderByDesc('p.id')
                ->limit(10000);
            $rows = $query->get($this->paymentSelectColumns())
                ->map(fn (object $row): array => $this->mapPaymentRow($row))
                ->values();

            $headers = [
                'Fecha',
                'Documento',
                'Cliente',
                'Metodo',
                'Tipo',
                'Monto',
                'Moneda',
                'Referencia',
                'Tasa aplicada',
                'Autorizado por',
                'Equipo',
                'Caja',
                'Estado venta',
            ];
            $csvRows = $rows->map(static function (array $row): array {
                return [
                    (string) ($row['fecha_label'] ?? ''),
                    (string) ($row['documento_numero'] ?? ''),
                    (string) ($row['cliente_label'] ?? ''),
                    (string) ($row['metodo_label'] ?? ''),
                    (string) ($row['tipo_movimiento_label'] ?? ''),
                    (string) ($row['monto_label'] ?? ''),
                    (string) ($row['moneda'] ?? ''),
                    (string) ($row['referencia'] ?? ''),
                    (string) ($row['tasa_valor_label'] ?? ''),
                    (string) ($row['autorizado_por_label'] ?? ''),
                    (string) ($row['equipo_label'] ?? ''),
                    (string) ($row['caja_label'] ?? ''),
                    (string) ($row['venta_estado_label'] ?? ''),
                ];
            })->all();
        }

        $filename = sprintf('ventas-%s-%s.csv', $tab, now()->format('Ymd_His'));
        $handle = fopen('php://temp', 'w+');
        if ($handle === false) {
            return response('No se pudo generar el archivo CSV.', 500, [
                'Content-Type' => 'text/plain; charset=UTF-8',
            ]);
        }
        fputs($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $headers, ';');
        foreach ($csvRows as $row) {
            fputcsv($handle, $row, ';');
        }
        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return response($content === false ? '' : $content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function listPayments(array $filters): array
    {
        $query = $this->buildPaymentsBaseQuery($filters);
        $total = (int) (clone $query)->count(DB::raw('distinct p.id'));
        $page = (int) $filters['page'];
        $perPage = (int) $filters['per_page'];
        $lastPage = max(1, (int) ceil($total / max(1, $perPage)));
        $page = min(max(1, $page), $lastPage);

        $rows = (clone $query)
            ->orderByDesc('p.fecha')
            ->orderByDesc('p.id')
            ->forPage($page, $perPage)
            ->get($this->paymentSelectColumns())
            ->map(fn (object $row): array => $this->mapPaymentRow($row))
            ->values()
            ->all();

        $hasPaymentMovementColumn = Schema::hasColumn('pagos', 'tipo_movimiento');
        $summaryRows = (clone $query)
            ->selectRaw("UPPER(COALESCE(NULLIF(p.moneda, ''), 'VES')) as moneda")
            ->selectRaw(
                $hasPaymentMovementColumn
                    ? "SUM(CASE WHEN COALESCE(p.tipo_movimiento, 'pago') = 'cambio' THEN 0 ELSE p.monto END) as cobros"
                    : 'SUM(p.monto) as cobros'
            )
            ->selectRaw(
                $hasPaymentMovementColumn
                    ? "SUM(CASE WHEN COALESCE(p.tipo_movimiento, 'pago') = 'cambio' THEN p.monto ELSE 0 END) as cambios"
                    : '0 as cambios'
            )
            ->selectRaw(
                $hasPaymentMovementColumn
                    ? "SUM(CASE WHEN COALESCE(p.tipo_movimiento, 'pago') = 'cambio' THEN -p.monto ELSE p.monto END) as neto"
                    : 'SUM(p.monto) as neto'
            )
            ->selectRaw('COUNT(*) as movimientos')
            ->groupBy('moneda')
            ->orderBy('moneda')
            ->get();

        $summary = [
            'count' => $total,
            'currencies' => $this->mapPaymentSummaryCurrencies($summaryRows),
        ];

        return [
            'rows' => $rows,
            'summary' => $summary,
            'meta' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => $lastPage,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function listCreditInstallments(array $filters): array
    {
        $query = $this->buildCreditInstallmentsBaseQuery($filters);
        $total = (int) (clone $query)->count(DB::raw('distinct a.id'));
        $page = (int) $filters['page'];
        $perPage = (int) $filters['per_page'];
        $lastPage = max(1, (int) ceil($total / max(1, $perPage)));
        $page = min(max(1, $page), $lastPage);

        $rows = (clone $query)
            ->orderByDesc('a.fecha')
            ->orderByDesc('a.id')
            ->forPage($page, $perPage)
            ->get($this->creditInstallmentSelectColumns())
            ->map(fn (object $row): array => $this->mapCreditInstallmentRow($row))
            ->values()
            ->all();

        $summaryRows = (clone $query)
            ->selectRaw("UPPER(COALESCE(NULLIF(a.moneda, ''), 'VES')) as moneda")
            ->selectRaw('SUM(a.monto) as total_monto')
            ->selectRaw('SUM(a.monto_ves) as total_ves')
            ->selectRaw('SUM(a.monto_usd_equivalente) as total_usd_equivalente')
            ->selectRaw('COUNT(*) as movimientos')
            ->groupBy('moneda')
            ->orderBy('moneda')
            ->get();

        $summary = [
            'count' => $total,
            'currencies' => $this->mapCreditSummaryCurrencies($summaryRows),
            'total_ves' => number_format((float) $summaryRows->sum('total_ves'), 2, '.', ''),
            'total_ves_label' => number_format((float) $summaryRows->sum('total_ves'), 2, ',', '.'),
            'total_usd_equivalente' => number_format((float) $summaryRows->sum('total_usd_equivalente'), 2, '.', ''),
            'total_usd_equivalente_label' => number_format((float) $summaryRows->sum('total_usd_equivalente'), 2, ',', '.'),
        ];

        return [
            'rows' => $rows,
            'summary' => $summary,
            'meta' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => $lastPage,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function buildPaymentsBaseQuery(array $filters): Builder
    {
        $query = DB::table('pagos as p')
            ->join('ventas as v', 'v.id', '=', 'p.venta_id')
            ->leftJoin('clientes as c', 'c.id', '=', 'v.cliente_id')
            ->leftJoin('metodos_pago as mp', 'mp.id', '=', 'p.metodo_pago_id')
            ->leftJoin('users as up', 'up.id', '=', 'p.autorizado_por');

        if (Schema::hasTable('tasas_cambio') && Schema::hasColumn('pagos', 'tasa_id')) {
            $query->leftJoin('tasas_cambio as tc', 'tc.id', '=', 'p.tasa_id');
        }
        if (Schema::hasTable('pos_equipos') && Schema::hasColumn('ventas', 'equipo_id')) {
            $query->leftJoin('pos_equipos as pe', 'pe.id', '=', 'v.equipo_id');
        }
        if (Schema::hasTable('pos_caja_sesiones') && Schema::hasColumn('ventas', 'caja_sesion_id')) {
            $query->leftJoin('pos_caja_sesiones as pcs', 'pcs.id', '=', 'v.caja_sesion_id');
        }

        $query->where('v.sucursal_id', '=', (int) $filters['sucursal_id']);

        if (isset($filters['fecha_desde']) && $filters['fecha_desde'] instanceof Carbon) {
            $query->where('p.fecha', '>=', $filters['fecha_desde']->format('Y-m-d 00:00:00'));
        }
        if (isset($filters['fecha_hasta']) && $filters['fecha_hasta'] instanceof Carbon) {
            $query->where('p.fecha', '<=', $filters['fecha_hasta']->format('Y-m-d 23:59:59'));
        }
        if (isset($filters['equipo_id']) && $filters['equipo_id'] !== null && Schema::hasColumn('ventas', 'equipo_id')) {
            $query->where('v.equipo_id', '=', (int) $filters['equipo_id']);
        }
        if (isset($filters['caja_sesion_id']) && $filters['caja_sesion_id'] !== null && Schema::hasColumn('ventas', 'caja_sesion_id')) {
            $query->where('v.caja_sesion_id', '=', (int) $filters['caja_sesion_id']);
        }
        if (isset($filters['metodo_pago_id']) && $filters['metodo_pago_id'] !== null) {
            $query->where('p.metodo_pago_id', '=', (int) $filters['metodo_pago_id']);
        }
        if (isset($filters['moneda']) && trim((string) $filters['moneda']) !== '') {
            $query->whereRaw('UPPER(COALESCE(NULLIF(p.moneda, \'\'), \'VES\')) = ?', [Str::upper((string) $filters['moneda'])]);
        }
        if (
            isset($filters['tipo_movimiento'])
            && trim((string) $filters['tipo_movimiento']) !== ''
            && Schema::hasColumn('pagos', 'tipo_movimiento')
        ) {
            $query->where('p.tipo_movimiento', '=', trim((string) $filters['tipo_movimiento']));
        }

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                $builder
                    ->orWhere('v.documento_numero', 'like', '%' . $search . '%')
                    ->orWhere('c.rif', 'like', '%' . $search . '%')
                    ->orWhere('c.razon_social', 'like', '%' . $search . '%')
                    ->orWhere('p.referencia', 'like', '%' . $search . '%')
                    ->orWhere('mp.nombre', 'like', '%' . $search . '%');
                if (Schema::hasTable('pos_equipos') && Schema::hasColumn('pos_equipos', 'codigo')) {
                    $builder->orWhere('pe.codigo', 'like', '%' . $search . '%');
                }
                if (Schema::hasTable('pos_equipos') && Schema::hasColumn('pos_equipos', 'nombre')) {
                    $builder->orWhere('pe.nombre', 'like', '%' . $search . '%');
                }
            });
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function buildCreditInstallmentsBaseQuery(array $filters): Builder
    {
        $query = DB::table('ventas_credito_abonos as a')
            ->join('ventas_credito as vc', 'vc.id', '=', 'a.venta_credito_id')
            ->join('ventas as v', 'v.id', '=', 'a.venta_id')
            ->leftJoin('clientes as c', 'c.id', '=', 'vc.cliente_id')
            ->leftJoin('metodos_pago as mp', 'mp.id', '=', 'a.metodo_pago_id')
            ->leftJoin('users as u', 'u.id', '=', 'a.usuario_id');

        if (Schema::hasTable('tasas_cambio') && Schema::hasColumn('ventas_credito_abonos', 'tasa_id')) {
            $query->leftJoin('tasas_cambio as tc', 'tc.id', '=', 'a.tasa_id');
        }
        if (Schema::hasTable('pos_equipos') && Schema::hasColumn('ventas_credito_abonos', 'equipo_id')) {
            $query->leftJoin('pos_equipos as pe', 'pe.id', '=', 'a.equipo_id');
        }
        if (Schema::hasTable('pos_caja_sesiones') && Schema::hasColumn('ventas_credito_abonos', 'caja_sesion_id')) {
            $query->leftJoin('pos_caja_sesiones as pcs', 'pcs.id', '=', 'a.caja_sesion_id');
        }

        $query->where('a.sucursal_id', '=', (int) $filters['sucursal_id']);

        if (isset($filters['fecha_desde']) && $filters['fecha_desde'] instanceof Carbon) {
            $query->where('a.fecha', '>=', $filters['fecha_desde']->format('Y-m-d 00:00:00'));
        }
        if (isset($filters['fecha_hasta']) && $filters['fecha_hasta'] instanceof Carbon) {
            $query->where('a.fecha', '<=', $filters['fecha_hasta']->format('Y-m-d 23:59:59'));
        }
        if (isset($filters['equipo_id']) && $filters['equipo_id'] !== null && Schema::hasColumn('ventas_credito_abonos', 'equipo_id')) {
            $query->where('a.equipo_id', '=', (int) $filters['equipo_id']);
        }
        if (isset($filters['caja_sesion_id']) && $filters['caja_sesion_id'] !== null && Schema::hasColumn('ventas_credito_abonos', 'caja_sesion_id')) {
            $query->where('a.caja_sesion_id', '=', (int) $filters['caja_sesion_id']);
        }
        if (isset($filters['metodo_pago_id']) && $filters['metodo_pago_id'] !== null) {
            $query->where('a.metodo_pago_id', '=', (int) $filters['metodo_pago_id']);
        }
        if (isset($filters['moneda']) && trim((string) $filters['moneda']) !== '') {
            $query->whereRaw('UPPER(COALESCE(NULLIF(a.moneda, \'\'), \'VES\')) = ?', [Str::upper((string) $filters['moneda'])]);
        }
        if (isset($filters['estado_credito']) && !in_array((string) $filters['estado_credito'], ['', 'todos'], true)) {
            $query->where('vc.estado', '=', (string) $filters['estado_credito']);
        }

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                $builder
                    ->orWhere('v.documento_numero', 'like', '%' . $search . '%')
                    ->orWhere('c.rif', 'like', '%' . $search . '%')
                    ->orWhere('c.razon_social', 'like', '%' . $search . '%')
                    ->orWhere('a.referencia', 'like', '%' . $search . '%')
                    ->orWhere('mp.nombre', 'like', '%' . $search . '%');
                if (Schema::hasTable('pos_equipos') && Schema::hasColumn('pos_equipos', 'codigo')) {
                    $builder->orWhere('pe.codigo', 'like', '%' . $search . '%');
                }
                if (Schema::hasTable('pos_equipos') && Schema::hasColumn('pos_equipos', 'nombre')) {
                    $builder->orWhere('pe.nombre', 'like', '%' . $search . '%');
                }
            });
        }

        return $query;
    }

    /**
     * @return array<int, string|\Illuminate\Database\Query\Expression>
     */
    private function paymentSelectColumns(): array
    {
        return [
            'p.id',
            'p.venta_id',
            'p.metodo_pago_id',
            'p.monto',
            'p.moneda',
            Schema::hasColumn('pagos', 'tipo_movimiento') ? 'p.tipo_movimiento' : DB::raw("'pago' as tipo_movimiento"),
            'p.referencia',
            Schema::hasColumn('pagos', 'tasa_valor_aplicada') ? 'p.tasa_valor_aplicada' : DB::raw('NULL as tasa_valor_aplicada'),
            Schema::hasColumn('pagos', 'tasa_id') ? 'p.tasa_id' : DB::raw('NULL as tasa_id'),
            'p.fecha',
            'p.autorizado',
            'p.autorizado_por',
            'v.documento_numero',
            'v.estado as venta_estado',
            Schema::hasColumn('ventas', 'equipo_id') ? 'v.equipo_id' : DB::raw('NULL as equipo_id'),
            Schema::hasColumn('ventas', 'caja_sesion_id') ? 'v.caja_sesion_id' : DB::raw('NULL as caja_sesion_id'),
            'c.rif as cliente_documento',
            'c.razon_social as cliente_nombre',
            'mp.nombre as metodo_nombre',
            'mp.tipo as metodo_tipo',
            'up.username as autorizado_por_nombre',
            Schema::hasTable('tasas_cambio') ? 'tc.valor as tasa_valor_catalogo' : DB::raw('NULL as tasa_valor_catalogo'),
            Schema::hasTable('pos_equipos') && Schema::hasColumn('pos_equipos', 'codigo') ? 'pe.codigo as equipo_codigo' : DB::raw('NULL as equipo_codigo'),
            Schema::hasTable('pos_equipos') && Schema::hasColumn('pos_equipos', 'nombre') ? 'pe.nombre as equipo_nombre' : DB::raw('NULL as equipo_nombre'),
            Schema::hasTable('pos_caja_sesiones') ? 'pcs.estado as caja_estado' : DB::raw('NULL as caja_estado'),
            Schema::hasTable('pos_caja_sesiones') ? 'pcs.abierta_en as caja_abierta_en' : DB::raw('NULL as caja_abierta_en'),
            Schema::hasTable('pos_caja_sesiones') ? 'pcs.cerrada_en as caja_cerrada_en' : DB::raw('NULL as caja_cerrada_en'),
        ];
    }

    /**
     * @return array<int, string|\Illuminate\Database\Query\Expression>
     */
    private function creditInstallmentSelectColumns(): array
    {
        return [
            'a.id',
            'a.venta_credito_id',
            'a.venta_id',
            'a.sucursal_id',
            Schema::hasColumn('ventas_credito_abonos', 'equipo_id') ? 'a.equipo_id' : DB::raw('NULL as equipo_id'),
            Schema::hasColumn('ventas_credito_abonos', 'caja_sesion_id') ? 'a.caja_sesion_id' : DB::raw('NULL as caja_sesion_id'),
            'a.metodo_pago_id',
            'a.monto',
            'a.moneda',
            Schema::hasColumn('ventas_credito_abonos', 'monto_ves') ? 'a.monto_ves' : DB::raw('0 as monto_ves'),
            Schema::hasColumn('ventas_credito_abonos', 'monto_usd_equivalente') ? 'a.monto_usd_equivalente' : DB::raw('0 as monto_usd_equivalente'),
            'a.referencia',
            Schema::hasColumn('ventas_credito_abonos', 'tasa_id') ? 'a.tasa_id' : DB::raw('NULL as tasa_id'),
            Schema::hasColumn('ventas_credito_abonos', 'tasa_valor_aplicada') ? 'a.tasa_valor_aplicada' : DB::raw('NULL as tasa_valor_aplicada'),
            'a.fecha',
            'v.documento_numero',
            'vc.estado as estado_credito',
            'vc.total_usd',
            'vc.saldo_usd',
            'c.rif as cliente_documento',
            'c.razon_social as cliente_nombre',
            'mp.nombre as metodo_nombre',
            'mp.tipo as metodo_tipo',
            'u.username as usuario_nombre',
            Schema::hasTable('tasas_cambio') ? 'tc.valor as tasa_valor_catalogo' : DB::raw('NULL as tasa_valor_catalogo'),
            Schema::hasTable('pos_equipos') && Schema::hasColumn('pos_equipos', 'codigo') ? 'pe.codigo as equipo_codigo' : DB::raw('NULL as equipo_codigo'),
            Schema::hasTable('pos_equipos') && Schema::hasColumn('pos_equipos', 'nombre') ? 'pe.nombre as equipo_nombre' : DB::raw('NULL as equipo_nombre'),
            Schema::hasTable('pos_caja_sesiones') ? 'pcs.estado as caja_estado' : DB::raw('NULL as caja_estado'),
            Schema::hasTable('pos_caja_sesiones') ? 'pcs.abierta_en as caja_abierta_en' : DB::raw('NULL as caja_abierta_en'),
            Schema::hasTable('pos_caja_sesiones') ? 'pcs.cerrada_en as caja_cerrada_en' : DB::raw('NULL as caja_cerrada_en'),
        ];
    }

    /**
     * @return array<string, mixed>|JsonResponse
     */
    private function resolveFilters(Request $request, string $tab, array $allowedBranchIds, bool $withPagination = true): array|JsonResponse
    {
        $rules = [
            'sucursal_id' => ['nullable', 'integer', Rule::exists('sucursales', 'id')],
            'equipo_id' => ['nullable', 'integer', 'min:1'],
            'caja_sesion_id' => ['nullable', 'integer', 'min:1'],
            'metodo_pago_id' => ['nullable', 'integer', 'min:1'],
            'moneda' => ['nullable', 'string', 'max:10'],
            'tipo_movimiento' => ['nullable', 'string', Rule::in(['pago', 'cambio'])],
            'estado' => ['nullable', 'string', Rule::in(['todos', 'vigente', 'pagado', 'anulada'])],
            'fecha_desde' => ['nullable', 'date_format:Y-m-d'],
            'fecha_hasta' => ['nullable', 'date_format:Y-m-d'],
            'q' => ['nullable', 'string', 'max:120'],
        ];
        if ($withPagination) {
            $rules['page'] = ['nullable', 'integer', 'min:1'];
            $rules['per_page'] = ['nullable', 'integer', 'min:1', 'max:' . self::MAX_PER_PAGE];
        }

        $validator = Validator::make($request->query(), $rules, [
            'sucursal_id.exists' => 'La sucursal seleccionada no es valida.',
            'fecha_desde.date_format' => 'La fecha desde debe usar formato YYYY-MM-DD.',
            'fecha_hasta.date_format' => 'La fecha hasta debe usar formato YYYY-MM-DD.',
            'estado.in' => 'El estado de credito no es valido.',
            'tipo_movimiento.in' => 'El tipo de movimiento no es valido.',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'ok' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }
        $validated = $validator->validated();

        $branchId = $this->resolveEffectiveBranchId($request, $allowedBranchIds, true);
        if (isset($validated['sucursal_id']) && (int) $validated['sucursal_id'] > 0) {
            $branchId = (int) $validated['sucursal_id'];
        }
        if ($branchId === null || !in_array($branchId, $allowedBranchIds, true)) {
            return response()->json([
                'ok' => false,
                'message' => 'La sucursal seleccionada esta fuera de tu alcance permitido.',
            ], 403);
        }

        $to = isset($validated['fecha_hasta']) && trim((string) $validated['fecha_hasta']) !== ''
            ? Carbon::createFromFormat('Y-m-d', (string) $validated['fecha_hasta'])->startOfDay()
            : now()->startOfDay();
        $from = isset($validated['fecha_desde']) && trim((string) $validated['fecha_desde']) !== ''
            ? Carbon::createFromFormat('Y-m-d', (string) $validated['fecha_desde'])->startOfDay()
            : (clone $to)->subDays(self::DEFAULT_RANGE_DAYS - 1);
        if ($from->greaterThan($to)) {
            return response()->json([
                'ok' => false,
                'message' => 'La fecha desde no puede ser mayor a la fecha hasta.',
            ], 422);
        }

        $page = $withPagination ? max(1, (int) ($validated['page'] ?? 1)) : 1;
        $perPage = $withPagination
            ? min(self::MAX_PER_PAGE, max(1, (int) ($validated['per_page'] ?? self::DEFAULT_PER_PAGE)))
            : self::MAX_PER_PAGE;

        $currency = Str::upper(trim((string) ($validated['moneda'] ?? '')));
        $tipoMovimiento = trim((string) ($validated['tipo_movimiento'] ?? ''));
        $estadoCredito = trim((string) ($validated['estado'] ?? 'todos'));
        $search = trim((string) ($validated['q'] ?? ''));

        return [
            'tab' => $tab,
            'sucursal_id' => $branchId,
            'equipo_id' => isset($validated['equipo_id']) && (int) $validated['equipo_id'] > 0 ? (int) $validated['equipo_id'] : null,
            'caja_sesion_id' => isset($validated['caja_sesion_id']) && (int) $validated['caja_sesion_id'] > 0 ? (int) $validated['caja_sesion_id'] : null,
            'metodo_pago_id' => isset($validated['metodo_pago_id']) && (int) $validated['metodo_pago_id'] > 0 ? (int) $validated['metodo_pago_id'] : null,
            'moneda' => $currency,
            'tipo_movimiento' => $tab === self::TAB_PAYMENTS ? $tipoMovimiento : '',
            'estado_credito' => $tab === self::TAB_CREDIT_INSTALLMENTS ? $estadoCredito : 'todos',
            'fecha_desde' => $from,
            'fecha_hasta' => $to,
            'q' => $search,
            'page' => $page,
            'per_page' => $perPage,
            'raw_filters' => [
                'sucursal_id' => $branchId,
                'equipo_id' => isset($validated['equipo_id']) && (int) $validated['equipo_id'] > 0 ? (int) $validated['equipo_id'] : null,
                'caja_sesion_id' => isset($validated['caja_sesion_id']) && (int) $validated['caja_sesion_id'] > 0 ? (int) $validated['caja_sesion_id'] : null,
                'metodo_pago_id' => isset($validated['metodo_pago_id']) && (int) $validated['metodo_pago_id'] > 0 ? (int) $validated['metodo_pago_id'] : null,
                'moneda' => $currency !== '' ? $currency : null,
                'tipo_movimiento' => $tipoMovimiento !== '' ? $tipoMovimiento : null,
                'estado' => $estadoCredito,
                'fecha_desde' => $from->format('Y-m-d'),
                'fecha_hasta' => $to->format('Y-m-d'),
                'q' => $search !== '' ? $search : null,
            ],
        ];
    }

    private function normalizeTab(string $tab): string
    {
        $normalized = Str::lower(trim($tab));

        return in_array($normalized, [self::TAB_PAYMENTS, self::TAB_CREDIT_INSTALLMENTS], true)
            ? $normalized
            : self::TAB_PAYMENTS;
    }

    private function creditStateLabel(string $state): string
    {
        $normalized = Str::lower(trim($state));
        return match ($normalized) {
            'pagado' => 'Pagado',
            'anulada', 'cancelada' => 'Anulada',
            default => 'Vigente',
        };
    }

    private function movementLabel(string $movement): string
    {
        return Str::lower(trim($movement)) === 'cambio' ? 'Cambio' : 'Cobro';
    }

    private function formatDateTimeLabel(?string $value): string
    {
        if ($value === null || trim($value) === '') {
            return '-';
        }
        $timestamp = strtotime($value);
        if ($timestamp === false || $timestamp <= 0) {
            return '-';
        }

        return date('d/m/Y h:i A', $timestamp);
    }

    private function formatMoney(float $value): string
    {
        return number_format($value, 2, ',', '.');
    }

    private function mapPaymentRow(object $row): array
    {
        $customerDoc = trim((string) ($row->cliente_documento ?? ''));
        $customerName = trim((string) ($row->cliente_nombre ?? ''));
        $customerLabel = trim(implode(' | ', array_values(array_filter([$customerDoc, $customerName], static fn ($value): bool => $value !== ''))));
        $movementType = Str::lower(trim((string) ($row->tipo_movimiento ?? 'pago')));
        $currency = Str::upper(trim((string) ($row->moneda ?? 'VES')));
        if ($currency === '') {
            $currency = 'VES';
        }
        $amount = round((float) ($row->monto ?? 0), 2);
        $methodName = trim((string) ($row->metodo_nombre ?? 'Metodo no definido'));
        $methodType = trim((string) ($row->metodo_tipo ?? ''));
        $methodLabel = trim(implode(' | ', array_values(array_filter([$methodName, $methodType !== '' ? Str::upper($methodType) : ''], static fn ($value): bool => $value !== ''))));
        $equipoLabel = trim(implode(' | ', array_values(array_filter([
            trim((string) ($row->equipo_codigo ?? '')),
            trim((string) ($row->equipo_nombre ?? '')),
        ], static fn ($value): bool => $value !== ''))));
        if ($equipoLabel === '') {
            $equipoLabel = 'Sin equipo';
        }
        $cajaId = isset($row->caja_sesion_id) && $row->caja_sesion_id !== null ? (int) $row->caja_sesion_id : 0;
        $cajaEstado = trim((string) ($row->caja_estado ?? ''));
        $cajaLabel = $cajaId > 0
            ? ('Sesion #' . str_pad((string) $cajaId, 6, '0', STR_PAD_LEFT) . ($cajaEstado !== '' ? (' | ' . Str::title($cajaEstado)) : ''))
            : 'Sin sesion';
        $rateApplied = isset($row->tasa_valor_aplicada) && $row->tasa_valor_aplicada !== null
            ? round((float) $row->tasa_valor_aplicada, 2)
            : null;

        return [
            'id' => (int) $row->id,
            'venta_id' => (int) ($row->venta_id ?? 0),
            'documento_numero' => trim((string) ($row->documento_numero ?? '')),
            'cliente_label' => $customerLabel !== '' ? $customerLabel : 'Consumidor final',
            'metodo_label' => $methodLabel !== '' ? $methodLabel : $methodName,
            'tipo_movimiento' => $movementType,
            'tipo_movimiento_label' => $this->movementLabel($movementType),
            'monto' => number_format($amount, 2, '.', ''),
            'monto_label' => $this->formatMoney($amount),
            'moneda' => $currency,
            'referencia' => trim((string) ($row->referencia ?? '')),
            'tasa_valor_aplicada' => $rateApplied !== null ? number_format($rateApplied, 2, '.', '') : null,
            'tasa_valor_label' => $rateApplied !== null ? number_format($rateApplied, 2, ',', '.') : '-',
            'autorizado_por_label' => trim((string) ($row->autorizado_por_nombre ?? '')) !== ''
                ? trim((string) $row->autorizado_por_nombre)
                : 'N/D',
            'fecha' => trim((string) ($row->fecha ?? '')),
            'fecha_label' => $this->formatDateTimeLabel(isset($row->fecha) ? (string) $row->fecha : null),
            'equipo_label' => $equipoLabel,
            'caja_label' => $cajaLabel,
            'venta_estado' => trim((string) ($row->venta_estado ?? '')),
            'venta_estado_label' => Str::title(trim((string) ($row->venta_estado ?? ''))),
        ];
    }

    private function mapCreditInstallmentRow(object $row): array
    {
        $customerDoc = trim((string) ($row->cliente_documento ?? ''));
        $customerName = trim((string) ($row->cliente_nombre ?? ''));
        $customerLabel = trim(implode(' | ', array_values(array_filter([$customerDoc, $customerName], static fn ($value): bool => $value !== ''))));
        $currency = Str::upper(trim((string) ($row->moneda ?? 'VES')));
        if ($currency === '') {
            $currency = 'VES';
        }
        $amount = round((float) ($row->monto ?? 0), 2);
        $amountVes = round((float) ($row->monto_ves ?? 0), 2);
        $amountUsdEq = round((float) ($row->monto_usd_equivalente ?? 0), 2);
        $methodName = trim((string) ($row->metodo_nombre ?? 'Metodo no definido'));
        $methodType = trim((string) ($row->metodo_tipo ?? ''));
        $methodLabel = trim(implode(' | ', array_values(array_filter([$methodName, $methodType !== '' ? Str::upper($methodType) : ''], static fn ($value): bool => $value !== ''))));
        $equipoLabel = trim(implode(' | ', array_values(array_filter([
            trim((string) ($row->equipo_codigo ?? '')),
            trim((string) ($row->equipo_nombre ?? '')),
        ], static fn ($value): bool => $value !== ''))));
        if ($equipoLabel === '') {
            $equipoLabel = 'Sin equipo';
        }
        $cajaId = isset($row->caja_sesion_id) && $row->caja_sesion_id !== null ? (int) $row->caja_sesion_id : 0;
        $cajaEstado = trim((string) ($row->caja_estado ?? ''));
        $cajaLabel = $cajaId > 0
            ? ('Sesion #' . str_pad((string) $cajaId, 6, '0', STR_PAD_LEFT) . ($cajaEstado !== '' ? (' | ' . Str::title($cajaEstado)) : ''))
            : 'Sin sesion';
        $stateRaw = trim((string) ($row->estado_credito ?? 'vigente'));

        return [
            'id' => (int) $row->id,
            'venta_credito_id' => (int) ($row->venta_credito_id ?? 0),
            'venta_id' => (int) ($row->venta_id ?? 0),
            'documento_numero' => trim((string) ($row->documento_numero ?? '')),
            'cliente_label' => $customerLabel !== '' ? $customerLabel : 'Cliente no disponible',
            'estado_credito' => Str::lower($stateRaw),
            'estado_credito_label' => $this->creditStateLabel($stateRaw),
            'metodo_label' => $methodLabel !== '' ? $methodLabel : $methodName,
            'monto' => number_format($amount, 2, '.', ''),
            'monto_label' => $this->formatMoney($amount),
            'moneda' => $currency,
            'monto_ves' => number_format($amountVes, 2, '.', ''),
            'monto_ves_label' => $this->formatMoney($amountVes),
            'monto_usd_equivalente' => number_format($amountUsdEq, 2, '.', ''),
            'monto_usd_equivalente_label' => $this->formatMoney($amountUsdEq),
            'referencia' => trim((string) ($row->referencia ?? '')),
            'usuario_label' => trim((string) ($row->usuario_nombre ?? '')) !== ''
                ? trim((string) $row->usuario_nombre)
                : 'N/D',
            'fecha' => trim((string) ($row->fecha ?? '')),
            'fecha_label' => $this->formatDateTimeLabel(isset($row->fecha) ? (string) $row->fecha : null),
            'equipo_label' => $equipoLabel,
            'caja_label' => $cajaLabel,
            'total_credito_usd' => number_format((float) ($row->total_usd ?? 0), 2, '.', ''),
            'total_credito_usd_label' => $this->formatMoney((float) ($row->total_usd ?? 0)),
            'saldo_credito_usd' => number_format((float) ($row->saldo_usd ?? 0), 2, '.', ''),
            'saldo_credito_usd_label' => $this->formatMoney((float) ($row->saldo_usd ?? 0)),
        ];
    }

    /**
     * @param  Collection<int, object>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function mapPaymentSummaryCurrencies(Collection $rows): array
    {
        return $rows->map(static function (object $row): array {
            $currency = Str::upper(trim((string) ($row->moneda ?? 'VES')));
            if ($currency === '') {
                $currency = 'VES';
            }
            $cobros = round((float) ($row->cobros ?? 0), 2);
            $cambios = round((float) ($row->cambios ?? 0), 2);
            $neto = round((float) ($row->neto ?? 0), 2);

            return [
                'moneda' => $currency,
                'movimientos' => (int) ($row->movimientos ?? 0),
                'cobros' => number_format($cobros, 2, '.', ''),
                'cobros_label' => number_format($cobros, 2, ',', '.'),
                'cambios' => number_format($cambios, 2, '.', ''),
                'cambios_label' => number_format($cambios, 2, ',', '.'),
                'neto' => number_format($neto, 2, '.', ''),
                'neto_label' => number_format($neto, 2, ',', '.'),
            ];
        })->values()->all();
    }

    /**
     * @param  Collection<int, object>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function mapCreditSummaryCurrencies(Collection $rows): array
    {
        return $rows->map(static function (object $row): array {
            $currency = Str::upper(trim((string) ($row->moneda ?? 'VES')));
            if ($currency === '') {
                $currency = 'VES';
            }
            $totalMonto = round((float) ($row->total_monto ?? 0), 2);
            $totalVes = round((float) ($row->total_ves ?? 0), 2);
            $totalUsdEquivalent = round((float) ($row->total_usd_equivalente ?? 0), 2);

            return [
                'moneda' => $currency,
                'movimientos' => (int) ($row->movimientos ?? 0),
                'total_monto' => number_format($totalMonto, 2, '.', ''),
                'total_monto_label' => number_format($totalMonto, 2, ',', '.'),
                'total_ves' => number_format($totalVes, 2, '.', ''),
                'total_ves_label' => number_format($totalVes, 2, ',', '.'),
                'total_usd_equivalente' => number_format($totalUsdEquivalent, 2, '.', ''),
                'total_usd_equivalente_label' => number_format($totalUsdEquivalent, 2, ',', '.'),
            ];
        })->values()->all();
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

            return $query->get(['id', 'codigo', 'nombre'])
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

    private function resolveEffectiveBranchId(Request $request, array $allowedBranchIds, bool $allowFallback): ?int
    {
        $fromRequest = (int) $request->query('sucursal_id', 0);
        if ($fromRequest > 0) {
            return $fromRequest;
        }

        $currentBranch = $this->resolveCurrentBranchId($request);
        if ($currentBranch !== null && in_array($currentBranch, $allowedBranchIds, true)) {
            return $currentBranch;
        }

        if (! $allowFallback) {
            return null;
        }

        if (count($allowedBranchIds) === 1) {
            return (int) $allowedBranchIds[0];
        }

        return $allowedBranchIds !== [] ? (int) $allowedBranchIds[0] : null;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function resolvePaymentMethodOptions(): Collection
    {
        if (!Schema::hasTable('metodos_pago')) {
            return collect();
        }

        $query = DB::table('metodos_pago')
            ->orderBy('orden_caja')
            ->orderBy('nombre');
        if (Schema::hasColumn('metodos_pago', 'activo')) {
            $query->where('activo', '=', 1);
        }

        return $query->get(['id', 'nombre', 'tipo', 'moneda'])
            ->map(static function (object $row): array {
                $name = trim((string) ($row->nombre ?? 'Metodo'));
                $type = trim((string) ($row->tipo ?? ''));
                $currency = Str::upper(trim((string) ($row->moneda ?? 'VES')));
                if ($currency === '') {
                    $currency = 'VES';
                }
                $label = $name;
                if ($type !== '') {
                    $label .= ' | ' . Str::upper($type);
                }
                $label .= ' | ' . $currency;

                return [
                    'id' => (int) ($row->id ?? 0),
                    'nombre' => $name,
                    'tipo' => $type,
                    'moneda' => $currency,
                    'label' => $label,
                ];
            })
            ->filter(static fn (array $row): bool => (int) ($row['id'] ?? 0) > 0)
            ->values();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function resolveEquipoOptions(int $branchId): Collection
    {
        if ($branchId <= 0 || !Schema::hasTable('pos_equipos')) {
            return collect();
        }

        $query = DB::table('pos_equipos')
            ->where('sucursal_id', '=', $branchId)
            ->orderBy('codigo')
            ->orderBy('nombre');
        if (Schema::hasColumn('pos_equipos', 'activo')) {
            $query->where('activo', '=', 1);
        }

        return $query->get(['id', 'codigo', 'nombre'])
            ->map(static function (object $row): array {
                $code = trim((string) ($row->codigo ?? ''));
                $name = trim((string) ($row->nombre ?? ''));
                $label = trim(implode(' | ', array_values(array_filter([$code, $name], static fn ($value): bool => $value !== ''))));

                return [
                    'id' => (int) ($row->id ?? 0),
                    'codigo' => $code,
                    'nombre' => $name,
                    'label' => $label !== '' ? $label : ('Equipo #' . (int) ($row->id ?? 0)),
                ];
            })
            ->filter(static fn (array $row): bool => (int) ($row['id'] ?? 0) > 0)
            ->values();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function resolveCashSessionOptions(int $branchId): Collection
    {
        if ($branchId <= 0 || !Schema::hasTable('pos_caja_sesiones')) {
            return collect();
        }

        $query = DB::table('pos_caja_sesiones as pcs')
            ->where('pcs.sucursal_id', '=', $branchId)
            ->orderByDesc('pcs.id')
            ->limit(250);

        if (Schema::hasTable('pos_equipos') && Schema::hasColumn('pos_caja_sesiones', 'equipo_id')) {
            $query->leftJoin('pos_equipos as pe', 'pe.id', '=', 'pcs.equipo_id');
        }

        return $query->get([
            'pcs.id',
            'pcs.estado',
            'pcs.abierta_en',
            'pcs.cerrada_en',
            'pcs.equipo_id',
            Schema::hasTable('pos_equipos') && Schema::hasColumn('pos_equipos', 'codigo') ? 'pe.codigo as equipo_codigo' : DB::raw('NULL as equipo_codigo'),
            Schema::hasTable('pos_equipos') && Schema::hasColumn('pos_equipos', 'nombre') ? 'pe.nombre as equipo_nombre' : DB::raw('NULL as equipo_nombre'),
        ])
            ->map(function (object $row): array {
                $id = (int) ($row->id ?? 0);
                $equipoLabel = trim(implode(' | ', array_values(array_filter([
                    trim((string) ($row->equipo_codigo ?? '')),
                    trim((string) ($row->equipo_nombre ?? '')),
                ], static fn ($value): bool => $value !== ''))));
                $status = trim((string) ($row->estado ?? ''));
                $openedLabel = $this->formatDateTimeLabel(isset($row->abierta_en) ? (string) $row->abierta_en : null);
                $label = 'Sesion #' . str_pad((string) max(1, $id), 6, '0', STR_PAD_LEFT);
                if ($equipoLabel !== '') {
                    $label .= ' | ' . $equipoLabel;
                }
                if ($status !== '') {
                    $label .= ' | ' . Str::title($status);
                }
                if ($openedLabel !== '-') {
                    $label .= ' | ' . $openedLabel;
                }

                return [
                    'id' => $id,
                    'equipo_id' => $row->equipo_id !== null ? (int) $row->equipo_id : null,
                    'estado' => $status,
                    'label' => $label,
                ];
            })
            ->filter(static fn (array $row): bool => (int) ($row['id'] ?? 0) > 0)
            ->values();
    }

    private function supportsCreditInstallments(): bool
    {
        return Schema::hasTable('ventas_credito_abonos') && Schema::hasTable('ventas_credito');
    }

    private function isManagerRole(array $roleNames): bool
    {
        foreach ($roleNames as $roleName) {
            $normalized = Str::lower(trim((string) $roleName));
            if (in_array($normalized, ['admin', 'supervisor'], true)) {
                return true;
            }
        }

        return false;
    }

    private function hasAllowedPosRole(array $roleNames): bool
    {
        if ($roleNames === []) {
            return false;
        }

        foreach ($roleNames as $roleName) {
            $normalized = Str::lower(trim((string) $roleName));
            if (in_array($normalized, self::POS_ALLOWED_ROLE_NAMES, true)) {
                return true;
            }
        }

        return false;
    }

    private function guardPosAccess(Request $request): ?JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'ok' => false,
                'message' => 'Debes iniciar sesion para usar este modulo.',
            ], 401);
        }

        $roleNames = $this->resolveRoleNames((int) $user->id);
        if (! $this->hasAllowedPosRole($roleNames)) {
            return response()->json([
                'ok' => false,
                'message' => 'No tienes permisos para acceder a cobros y pagos POS.',
            ], 403);
        }
        $request->attributes->set('pos_role_names', $roleNames);

        if (!Schema::hasTable('pos_equipos')) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro la tabla pos_equipos para resolver el contexto POS.',
            ], 503);
        }

        $equipo = $this->equipoRegistry->resolve($request);
        if (is_array($equipo) && isset($equipo['id']) && (int) $equipo['id'] > 0) {
            $request->attributes->set('pos_equipo', $equipo);
            return null;
        }

        if ((bool) $request->attributes->get('pos_equipo_inactivo', false)) {
            return response()->json([
                'ok' => false,
                'message' => 'Este equipo POS se encuentra inactivo y no puede operar.',
            ], 423);
        }

        return response()->json([
            'ok' => false,
            'message' => 'Debes registrar o vincular este equipo POS para operar cobros y pagos.',
        ], 428);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveCurrentEquipo(Request $request): ?array
    {
        $cached = $request->attributes->get('pos_equipo');
        if (is_array($cached) && isset($cached['id']) && (int) $cached['id'] > 0) {
            return $cached;
        }

        $equipo = $this->equipoRegistry->resolve($request);
        if (is_array($equipo) && isset($equipo['id']) && (int) $equipo['id'] > 0) {
            $request->attributes->set('pos_equipo', $equipo);
            return $equipo;
        }

        return null;
    }

    private function resolveCurrentBranchId(Request $request): ?int
    {
        $equipo = $this->resolveCurrentEquipo($request);
        if (is_array($equipo) && isset($equipo['sucursal_id']) && (int) $equipo['sucursal_id'] > 0) {
            return (int) $equipo['sucursal_id'];
        }

        $user = $request->user();
        if ($user && isset($user->sucursal_id) && (int) $user->sucursal_id > 0) {
            return (int) $user->sucursal_id;
        }

        return null;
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
}
