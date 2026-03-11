<?php

namespace App\Http\Controllers\Ventas;

use App\Http\Controllers\Controller;
use App\Support\PosEquipoRegistry;
use App\Support\ThermalTicketPrintService;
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
use Throwable;

class HistorialCierreZController extends Controller
{
    /**
     * @var array<int, string>
     */
    private const POS_ALLOWED_ROLE_NAMES = ['admin', 'supervisor', 'cajero', 'cajera'];

    private const DEFAULT_PER_PAGE = 50;
    private const MAX_PER_PAGE = 100;
    private const DEFAULT_RANGE_DAYS = 7;

    public function __construct(
        private readonly PosEquipoRegistry $equipoRegistry,
        private readonly ThermalTicketPrintService $thermalTicketPrintService
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $roleNames = $this->resolveRoleNames($user ? (int) $user->id : null);
        $canUsePos = $this->hasAllowedPosRole($roleNames);

        return view('ventas.cierre-z.index', [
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

        if (!$this->supportsCashCloseHistory()) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro la estructura de sesiones de caja en este servidor.',
            ], 503);
        }

        $roleNames = $this->resolveRoleNames((int) ($request->user()?->id ?? 0));
        $allowedBranches = $this->resolveAllowedBranches($request, $roleNames);
        $allowedBranchIds = $allowedBranches->pluck('id')->map(static fn ($value): int => (int) $value)->all();
        if ($allowedBranchIds === []) {
            return response()->json([
                'ok' => false,
                'message' => 'No tienes sucursales disponibles para consultar historial de cierre Z.',
            ], 403);
        }

        $effectiveBranchId = $this->resolveEffectiveBranchId($request, $allowedBranchIds, true);
        if ($effectiveBranchId === null || !in_array($effectiveBranchId, $allowedBranchIds, true)) {
            $effectiveBranchId = (int) $allowedBranchIds[0];
        }

        $defaultTo = now()->startOfDay();
        $defaultFrom = (clone $defaultTo)->subDays(self::DEFAULT_RANGE_DAYS - 1);

        return response()->json([
            'ok' => true,
            'data' => [
                'sucursales' => $allowedBranches->values(),
                'equipos' => $this->resolveEquipoOptions($effectiveBranchId)->values(),
                'usuarios_cierre' => $this->resolveClosingUserOptions($effectiveBranchId)->values(),
                'estados' => [
                    ['id' => 'cerrada', 'label' => 'Cerradas'],
                    ['id' => 'abierta', 'label' => 'Abiertas'],
                    ['id' => 'todas', 'label' => 'Todas'],
                ],
                'defaults' => [
                    'sucursal_id' => $effectiveBranchId,
                    'estado' => 'cerrada',
                    'fecha_desde' => $defaultFrom->format('Y-m-d'),
                    'fecha_hasta' => $defaultTo->format('Y-m-d'),
                    'per_page' => self::DEFAULT_PER_PAGE,
                ],
            ],
        ]);
    }

    public function list(Request $request): JsonResponse
    {
        if (($guard = $this->guardPosAccess($request)) !== null) {
            return $guard;
        }

        if (!$this->supportsCashCloseHistory()) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro la estructura de sesiones de caja en este servidor.',
            ], 503);
        }

        $roleNames = $this->resolveRoleNames((int) ($request->user()?->id ?? 0));
        $allowedBranches = $this->resolveAllowedBranches($request, $roleNames);
        $allowedBranchIds = $allowedBranches->pluck('id')->map(static fn ($value): int => (int) $value)->all();
        if ($allowedBranchIds === []) {
            return response()->json([
                'ok' => false,
                'message' => 'No tienes sucursales disponibles para consultar historial de cierre Z.',
            ], 403);
        }

        $filtersResult = $this->resolveFilters($request, $allowedBranchIds, true);
        if ($filtersResult instanceof JsonResponse) {
            return $filtersResult;
        }
        $filters = $filtersResult;

        $query = $this->buildBaseQuery($filters);
        $summaryQuery = clone $query;

        $paginator = $query
            ->orderByDesc('pcs.id')
            ->paginate(
                (int) $filters['per_page'],
                ['*'],
                'page',
                (int) $filters['page']
            );

        $rows = collect($paginator->items())
            ->map(fn (object $row): array => $this->mapSessionListRow($row))
            ->values()
            ->all();

        $summary = $this->buildListSummary($summaryQuery, $rows, (int) $paginator->total());

        return response()->json([
            'ok' => true,
            'rows' => $rows,
            'summary' => $summary,
            'meta' => [
                'page' => (int) $paginator->currentPage(),
                'per_page' => (int) $paginator->perPage(),
                'total' => (int) $paginator->total(),
                'last_page' => (int) $paginator->lastPage(),
                'sucursal_id' => (int) $filters['sucursal_id'],
                'filtros' => $filters['raw_filters'],
            ],
        ]);
    }

    public function show(Request $request, int $sesion): JsonResponse
    {
        if (($guard = $this->guardPosAccess($request)) !== null) {
            return $guard;
        }

        if (!$this->supportsCashCloseHistory()) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro la estructura de sesiones de caja en este servidor.',
            ], 503);
        }

        $allowedBranchIds = $this->resolveAllowedBranchIds($request);
        if ($allowedBranchIds === []) {
            return response()->json([
                'ok' => false,
                'message' => 'No tienes sucursales disponibles para consultar el cierre solicitado.',
            ], 403);
        }

        $sessionRow = $this->resolveAccessibleSession($sesion, $allowedBranchIds);
        if ($sessionRow === null) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro el cierre Z solicitado.',
            ], 404);
        }

        $storedSummary = $this->decodeStoredSummary($sessionRow);
        $hasFullSummary = is_array($storedSummary);
        $summary = $hasFullSummary
            ? $storedSummary
            : $this->buildLimitedSummaryFromSession($sessionRow);

        return response()->json([
            'ok' => true,
            'data' => [
                'sesion_id' => (int) ($sessionRow->id ?? 0),
                'z_codigo' => $this->formatZCode((int) ($sessionRow->id ?? 0)),
                'estado' => trim((string) ($sessionRow->estado ?? '')),
                'estado_label' => Str::title(trim((string) ($sessionRow->estado ?? ''))),
                'has_full_summary' => $hasFullSummary,
                'can_reprint' => $hasFullSummary,
                'can_report' => $hasFullSummary,
                'summary' => $summary,
                'ticket_url' => route('ventas.cierre-z.ticket', ['sesion' => (int) ($sessionRow->id ?? 0)]),
                'report_pdf_url' => route('ventas.cierre-z.report', ['sesion' => (int) ($sessionRow->id ?? 0), 'format' => 'pdf']),
                'report_excel_url' => route('ventas.cierre-z.report', ['sesion' => (int) ($sessionRow->id ?? 0), 'format' => 'excel', 'download' => 1]),
            ],
        ]);
    }

    public function reprint(Request $request, int $sesion): JsonResponse
    {
        if (($guard = $this->guardPosAccess($request)) !== null) {
            return $guard;
        }

        if (!$this->supportsCashCloseHistory()) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro la estructura de sesiones de caja en este servidor.',
            ], 503);
        }

        $allowedBranchIds = $this->resolveAllowedBranchIds($request);
        if ($allowedBranchIds === []) {
            return response()->json([
                'ok' => false,
                'message' => 'No tienes sucursales disponibles para reimprimir cierres Z.',
            ], 403);
        }

        $sessionRow = $this->resolveAccessibleSession($sesion, $allowedBranchIds);
        if ($sessionRow === null) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro el cierre Z solicitado.',
            ], 404);
        }

        $summary = $this->decodeStoredSummary($sessionRow);
        if (!is_array($summary)) {
            return response()->json([
                'ok' => false,
                'message' => 'Este cierre Z no posee resumen completo para reimpresion.',
            ], 409);
        }

        try {
            $equipoActual = $this->resolveCurrentEquipo($request);
            $document = $this->thermalTicketPrintService->buildCashCloseDocument($summary, $equipoActual);
            $printing = $this->thermalTicketPrintService->dispatchDocument(
                $document,
                route('ventas.cierre-z.ticket', ['sesion' => $sesion]),
                true
            );
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'ok' => false,
                'message' => 'No se pudo preparar la reimpresion del cierre Z: ' . trim((string) $exception->getMessage()),
            ], 409);
        }

        if ((bool) ($printing['ok'] ?? false)) {
            $this->writeAudit(
                $request,
                'otros',
                'pos_caja_sesiones',
                (int) ($sessionRow->id ?? 0),
                null,
                [
                    'action' => 'reprint',
                    'mode' => trim((string) ($printing['mode'] ?? 'none')),
                    'message' => trim((string) ($printing['message'] ?? '')),
                ],
                'Reimpresion de cierre Z desde historial.',
                [
                    'module' => 'ventas.cierre_z',
                    'sesion_id' => (int) ($sessionRow->id ?? 0),
                ]
            );
        }

        return $this->makePrintingJsonResponse($printing, 409);
    }

    public function ticket(Request $request, int $sesion): View|Response|JsonResponse
    {
        if (($guard = $this->guardPosAccess($request)) !== null) {
            return $guard;
        }

        if (!$this->supportsCashCloseHistory()) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro la estructura de sesiones de caja en este servidor.',
            ], 503);
        }

        $allowedBranchIds = $this->resolveAllowedBranchIds($request);
        if ($allowedBranchIds === []) {
            return response('No tienes sucursales disponibles para consultar este ticket.', 403);
        }

        $sessionRow = $this->resolveAccessibleSession($sesion, $allowedBranchIds);
        if ($sessionRow === null) {
            return response('No se encontro el cierre Z solicitado.', 404);
        }

        $summary = $this->decodeStoredSummary($sessionRow);
        if (!is_array($summary)) {
            return response('Este cierre Z no posee resumen completo para generar ticket.', 409);
        }

        return view('printing.thermal-cash-close', [
            'document' => $this->thermalTicketPrintService->buildCashCloseDocument(
                $summary,
                $this->resolveCurrentEquipo($request)
            ),
            'autoprint' => $request->boolean('autoprint'),
            'embedded' => $request->boolean('embedded'),
        ]);
    }

    public function report(Request $request, int $sesion): Response|JsonResponse
    {
        if (($guard = $this->guardPosAccess($request)) !== null) {
            return $guard;
        }

        if (!$this->supportsCashCloseHistory()) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro la estructura de sesiones de caja en este servidor.',
            ], 503);
        }

        $allowedBranchIds = $this->resolveAllowedBranchIds($request);
        if ($allowedBranchIds === []) {
            return response()->json([
                'ok' => false,
                'message' => 'No tienes sucursales disponibles para consultar reportes de cierre Z.',
            ], 403);
        }

        $sessionRow = $this->resolveAccessibleSession($sesion, $allowedBranchIds);
        if ($sessionRow === null) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro el cierre Z solicitado.',
            ], 404);
        }

        $summary = $this->decodeStoredSummary($sessionRow);
        if (!is_array($summary)) {
            return response()->json([
                'ok' => false,
                'message' => 'Este cierre Z no posee resumen completo para generar reporte.',
            ], 409);
        }

        $title = 'Reporte cierre Z ' . $this->formatZCode((int) ($sessionRow->id ?? 0));
        $format = trim(Str::lower((string) $request->query('format', 'pdf')));
        if (!in_array($format, ['pdf', 'excel'], true)) {
            return response()->json([
                'ok' => false,
                'message' => 'Formato de reporte no soportado. Solo se permite PDF o Excel.',
            ], 422);
        }

        if ($format === 'excel') {
            $this->writeAudit(
                $request,
                'otros',
                'pos_caja_sesiones',
                (int) ($sessionRow->id ?? 0),
                null,
                ['action' => 'report_excel'],
                'Generacion de reporte excel de cierre Z desde historial.',
                ['module' => 'ventas.cierre_z']
            );

            return $this->buildCashCloseExcelReportResponse($summary, $title, $request->boolean('download'));
        }

        $this->writeAudit(
            $request,
            'otros',
            'pos_caja_sesiones',
            (int) ($sessionRow->id ?? 0),
            null,
            ['action' => 'report_pdf'],
            'Generacion de reporte pdf de cierre Z desde historial.',
            ['module' => 'ventas.cierre_z']
        );

        return $this->buildCashClosePdfReportResponse($summary, $title, $request->boolean('download'));
    }

    public function exportCsv(Request $request): Response|JsonResponse
    {
        if (($guard = $this->guardPosAccess($request)) !== null) {
            return $guard;
        }

        if (!$this->supportsCashCloseHistory()) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro la estructura de sesiones de caja en este servidor.',
            ], 503);
        }

        $allowedBranchIds = $this->resolveAllowedBranchIds($request);
        if ($allowedBranchIds === []) {
            return response()->json([
                'ok' => false,
                'message' => 'No tienes sucursales disponibles para exportar historial de cierre Z.',
            ], 403);
        }

        $filtersResult = $this->resolveFilters($request, $allowedBranchIds, false);
        if ($filtersResult instanceof JsonResponse) {
            return $filtersResult;
        }
        $filters = $filtersResult;

        $rows = $this->buildBaseQuery($filters)
            ->orderByDesc('pcs.id')
            ->limit(3000)
            ->get()
            ->map(fn (object $row): array => $this->mapSessionListRow($row))
            ->values()
            ->all();

        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo preparar la exportacion CSV.',
            ], 500);
        }

        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, ['Z', 'Estado', 'Sucursal', 'Equipo', 'Abierta', 'Cerrada', 'Usuario cierre', 'Neto VES', 'Diferencia VES', 'Observaciones'], ';');
        foreach ($rows as $row) {
            fputcsv($handle, [
                trim((string) ($row['z_codigo'] ?? '')),
                trim((string) ($row['estado_label'] ?? '')),
                trim((string) ($row['sucursal_label'] ?? '')),
                trim((string) ($row['equipo_label'] ?? '')),
                trim((string) ($row['abierta_en_label'] ?? '')),
                trim((string) ($row['cerrada_en_label'] ?? '')),
                trim((string) ($row['usuario_cierre_nombre'] ?? '')),
                number_format((float) ($row['neto_operacion_ves'] ?? 0), 2, '.', ''),
                number_format((float) ($row['diferencia_total_ves'] ?? 0), 2, '.', ''),
                trim((string) ($row['observaciones_cierre'] ?? '')),
            ], ';');
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        $filename = 'historial-cierre-z-' . now()->format('Ymd-His') . '.csv';

        $this->writeAudit(
            $request,
            'otros',
            'pos_caja_sesiones',
            0,
            null,
            [
                'action' => 'export_csv',
                'rows' => count($rows),
            ],
            'Exportacion CSV de historial de cierre Z.',
            [
                'module' => 'ventas.cierre_z',
                'filters' => $filters['raw_filters'],
            ]
        );

        return response($csv === false ? '' : $csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * @param  array<int, int>  $allowedBranchIds
     * @return array<string, mixed>|JsonResponse
     */
    private function resolveFilters(Request $request, array $allowedBranchIds, bool $withPagination): array|JsonResponse
    {
        $rules = [
            'sucursal_id' => ['nullable', 'integer', 'min:1'],
            'equipo_id' => ['nullable', 'integer', 'min:1'],
            'usuario_cierre_id' => ['nullable', 'integer', 'min:1'],
            'estado' => ['nullable', 'string', Rule::in(['cerrada', 'abierta', 'todas'])],
            'fecha_desde' => ['nullable', 'date_format:Y-m-d'],
            'fecha_hasta' => ['nullable', 'date_format:Y-m-d'],
            'q' => ['nullable', 'string', 'max:120'],
        ];
        if ($withPagination) {
            $rules['page'] = ['nullable', 'integer', 'min:1'];
            $rules['per_page'] = ['nullable', 'integer', 'min:1', 'max:' . self::MAX_PER_PAGE];
        }

        $validator = Validator::make($request->query(), $rules, [
            'sucursal_id.integer' => 'La sucursal seleccionada no es valida.',
            'equipo_id.integer' => 'El equipo seleccionado no es valido.',
            'usuario_cierre_id.integer' => 'El usuario de cierre seleccionado no es valido.',
            'estado.in' => 'El estado seleccionado no es valido.',
            'fecha_desde.date_format' => 'La fecha desde no tiene formato valido.',
            'fecha_hasta.date_format' => 'La fecha hasta no tiene formato valido.',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'ok' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();
        $branchId = $this->resolveEffectiveBranchId($request, $allowedBranchIds, true);
        if ($branchId === null || !in_array($branchId, $allowedBranchIds, true)) {
            return response()->json([
                'ok' => false,
                'message' => 'La sucursal seleccionada no esta disponible para tu perfil.',
            ], 403);
        }

        $from = isset($data['fecha_desde']) && trim((string) $data['fecha_desde']) !== ''
            ? trim((string) $data['fecha_desde'])
            : null;
        $to = isset($data['fecha_hasta']) && trim((string) $data['fecha_hasta']) !== ''
            ? trim((string) $data['fecha_hasta'])
            : null;
        if ($from === null && $to === null) {
            $defaultTo = now()->startOfDay();
            $defaultFrom = (clone $defaultTo)->subDays(self::DEFAULT_RANGE_DAYS - 1);
            $from = $defaultFrom->format('Y-m-d');
            $to = $defaultTo->format('Y-m-d');
        } elseif ($from === null && $to !== null) {
            $from = Carbon::createFromFormat('Y-m-d', $to)->subDays(self::DEFAULT_RANGE_DAYS - 1)->format('Y-m-d');
        } elseif ($from !== null && $to === null) {
            $to = Carbon::createFromFormat('Y-m-d', $from)->addDays(self::DEFAULT_RANGE_DAYS - 1)->format('Y-m-d');
        }
        if ($from !== null && $to !== null && $from > $to) {
            return response()->json([
                'ok' => false,
                'message' => 'La fecha desde no puede ser mayor a la fecha hasta.',
            ], 422);
        }

        $estado = trim((string) ($data['estado'] ?? 'cerrada'));
        if ($estado === '') {
            $estado = 'cerrada';
        }

        return [
            'sucursal_id' => $branchId,
            'equipo_id' => isset($data['equipo_id']) ? (int) $data['equipo_id'] : null,
            'usuario_cierre_id' => isset($data['usuario_cierre_id']) ? (int) $data['usuario_cierre_id'] : null,
            'estado' => $estado,
            'fecha_desde' => $from,
            'fecha_hasta' => $to,
            'q' => trim((string) ($data['q'] ?? '')),
            'page' => $withPagination ? max(1, (int) ($data['page'] ?? 1)) : 1,
            'per_page' => $withPagination ? min(self::MAX_PER_PAGE, max(1, (int) ($data['per_page'] ?? self::DEFAULT_PER_PAGE))) : self::DEFAULT_PER_PAGE,
            'raw_filters' => [
                'sucursal_id' => $branchId,
                'equipo_id' => isset($data['equipo_id']) ? (int) $data['equipo_id'] : null,
                'usuario_cierre_id' => isset($data['usuario_cierre_id']) ? (int) $data['usuario_cierre_id'] : null,
                'estado' => $estado,
                'fecha_desde' => $from,
                'fecha_hasta' => $to,
                'q' => trim((string) ($data['q'] ?? '')),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function buildBaseQuery(array $filters): Builder
    {
        $hasPosEquipos = Schema::hasTable('pos_equipos');
        $hasSucursales = Schema::hasTable('sucursales');
        $hasUsers = Schema::hasTable('users');
        $hasSummaryJson = Schema::hasColumn('pos_caja_sesiones', 'resumen_cierre_json');

        $query = DB::table('pos_caja_sesiones as pcs')
            ->where('pcs.sucursal_id', '=', (int) $filters['sucursal_id']);

        if ($hasPosEquipos && Schema::hasColumn('pos_caja_sesiones', 'equipo_id')) {
            $query->leftJoin('pos_equipos as pe', 'pe.id', '=', 'pcs.equipo_id');
        }
        if ($hasSucursales) {
            $query->leftJoin('sucursales as s', 's.id', '=', 'pcs.sucursal_id');
        }
        if ($hasUsers && Schema::hasColumn('pos_caja_sesiones', 'usuario_apertura_id')) {
            $query->leftJoin('users as ua', 'ua.id', '=', 'pcs.usuario_apertura_id');
        }
        if ($hasUsers && Schema::hasColumn('pos_caja_sesiones', 'usuario_cierre_id')) {
            $query->leftJoin('users as uc', 'uc.id', '=', 'pcs.usuario_cierre_id');
        }

        $openUserField = DB::raw('NULL as usuario_apertura_nombre');
        $closeUserField = DB::raw('NULL as usuario_cierre_nombre');
        if ($hasUsers && Schema::hasColumn('users', 'name')) {
            $openUserField = DB::raw('ua.name as usuario_apertura_nombre');
            $closeUserField = DB::raw('uc.name as usuario_cierre_nombre');
        } elseif ($hasUsers && Schema::hasColumn('users', 'username')) {
            $openUserField = DB::raw('ua.username as usuario_apertura_nombre');
            $closeUserField = DB::raw('uc.username as usuario_cierre_nombre');
        }

        $query->select([
            'pcs.id',
            'pcs.estado',
            'pcs.sucursal_id',
            Schema::hasColumn('pos_caja_sesiones', 'equipo_id') ? 'pcs.equipo_id' : DB::raw('NULL as equipo_id'),
            Schema::hasColumn('pos_caja_sesiones', 'usuario_apertura_id') ? 'pcs.usuario_apertura_id' : DB::raw('NULL as usuario_apertura_id'),
            Schema::hasColumn('pos_caja_sesiones', 'usuario_cierre_id') ? 'pcs.usuario_cierre_id' : DB::raw('NULL as usuario_cierre_id'),
            'pcs.abierta_en',
            'pcs.cerrada_en',
            Schema::hasColumn('pos_caja_sesiones', 'monto_apertura_total_ves') ? 'pcs.monto_apertura_total_ves' : DB::raw('NULL as monto_apertura_total_ves'),
            Schema::hasColumn('pos_caja_sesiones', 'monto_vendido_ves') ? 'pcs.monto_vendido_ves' : DB::raw('NULL as monto_vendido_ves'),
            Schema::hasColumn('pos_caja_sesiones', 'monto_cierre_declarado_ves') ? 'pcs.monto_cierre_declarado_ves' : DB::raw('NULL as monto_cierre_declarado_ves'),
            Schema::hasColumn('pos_caja_sesiones', 'monto_teorico_ves') ? 'pcs.monto_teorico_ves' : DB::raw('NULL as monto_teorico_ves'),
            Schema::hasColumn('pos_caja_sesiones', 'diferencia_ves') ? 'pcs.diferencia_ves' : DB::raw('NULL as diferencia_ves'),
            Schema::hasColumn('pos_caja_sesiones', 'observaciones_apertura') ? 'pcs.observaciones_apertura' : DB::raw('NULL as observaciones_apertura'),
            Schema::hasColumn('pos_caja_sesiones', 'observaciones_cierre') ? 'pcs.observaciones_cierre' : DB::raw('NULL as observaciones_cierre'),
            $hasSummaryJson ? 'pcs.resumen_cierre_json' : DB::raw('NULL as resumen_cierre_json'),
            ($hasPosEquipos && Schema::hasColumn('pos_equipos', 'codigo')) ? 'pe.codigo as equipo_codigo' : DB::raw('NULL as equipo_codigo'),
            ($hasPosEquipos && Schema::hasColumn('pos_equipos', 'nombre')) ? 'pe.nombre as equipo_nombre' : DB::raw('NULL as equipo_nombre'),
            ($hasSucursales && Schema::hasColumn('sucursales', 'codigo')) ? 's.codigo as sucursal_codigo' : DB::raw('NULL as sucursal_codigo'),
            ($hasSucursales && Schema::hasColumn('sucursales', 'nombre')) ? 's.nombre as sucursal_nombre' : DB::raw('NULL as sucursal_nombre'),
            $openUserField,
            $closeUserField,
        ]);

        if (($filters['estado'] ?? 'cerrada') !== 'todas') {
            $query->where('pcs.estado', '=', (string) $filters['estado']);
        }
        if (isset($filters['equipo_id']) && $filters['equipo_id'] !== null && (int) $filters['equipo_id'] > 0) {
            $query->where('pcs.equipo_id', '=', (int) $filters['equipo_id']);
        }
        if (isset($filters['usuario_cierre_id']) && $filters['usuario_cierre_id'] !== null && (int) $filters['usuario_cierre_id'] > 0) {
            $query->where('pcs.usuario_cierre_id', '=', (int) $filters['usuario_cierre_id']);
        }

        if (!empty($filters['fecha_desde'])) {
            $query->whereDate(DB::raw('COALESCE(pcs.cerrada_en, pcs.abierta_en)'), '>=', (string) $filters['fecha_desde']);
        }
        if (!empty($filters['fecha_hasta'])) {
            $query->whereDate(DB::raw('COALESCE(pcs.cerrada_en, pcs.abierta_en)'), '<=', (string) $filters['fecha_hasta']);
        }

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $searchNumeric = preg_replace('/[^0-9]/', '', $search) ?? '';
            $query->where(function (Builder $builder) use ($search, $searchNumeric, $hasPosEquipos, $hasUsers): void {
                if ($searchNumeric !== '') {
                    $builder->orWhere('pcs.id', '=', (int) $searchNumeric);
                }
                $builder->orWhere('pcs.observaciones_cierre', 'like', '%' . $search . '%');
                $builder->orWhere('pcs.observaciones_apertura', 'like', '%' . $search . '%');

                if ($hasPosEquipos && Schema::hasColumn('pos_equipos', 'codigo')) {
                    $builder->orWhere('pe.codigo', 'like', '%' . $search . '%');
                }
                if ($hasPosEquipos && Schema::hasColumn('pos_equipos', 'nombre')) {
                    $builder->orWhere('pe.nombre', 'like', '%' . $search . '%');
                }
                if ($hasUsers && Schema::hasColumn('users', 'name')) {
                    $builder->orWhere('uc.name', 'like', '%' . $search . '%');
                    $builder->orWhere('ua.name', 'like', '%' . $search . '%');
                } elseif ($hasUsers && Schema::hasColumn('users', 'username')) {
                    $builder->orWhere('uc.username', 'like', '%' . $search . '%');
                    $builder->orWhere('ua.username', 'like', '%' . $search . '%');
                }
            });
        }

        return $query;
    }

    /**
     * @return array<string, mixed>
     */
    private function mapSessionListRow(object $row): array
    {
        $sessionId = (int) ($row->id ?? 0);
        $summary = $this->decodeStoredSummary($row);
        $summaryTotals = is_array($summary['totales'] ?? null) ? $summary['totales'] : [];
        $hasFullSummary = is_array($summary);
        $usdRateToVes = $this->resolveUsdRateToVesFromSessionSummary($summary, $row);
        $netoVes = $summaryTotals !== []
            ? round((float) ($summaryTotals['neto_operacion_ves'] ?? 0), 2)
            : round((float) ($row->monto_vendido_ves ?? 0), 2);
        $differenceVes = $summaryTotals !== []
            ? round((float) ($summaryTotals['diferencia_total_ves'] ?? 0), 2)
            : round((float) ($row->diferencia_ves ?? 0), 2);
        $netoUsd = $usdRateToVes !== null && $usdRateToVes > 0
            ? round($netoVes / $usdRateToVes, 2)
            : null;
        $differenceUsd = $usdRateToVes !== null && $usdRateToVes > 0
            ? round($differenceVes / $usdRateToVes, 2)
            : null;
        $aperturaVes = $summaryTotals !== []
            ? round((float) ($summary['apertura']['total_ves'] ?? 0), 2)
            : round((float) ($row->monto_apertura_total_ves ?? 0), 2);
        $estado = trim((string) ($row->estado ?? ''));

        $equipoLabel = trim(implode(' | ', array_values(array_filter([
            trim((string) ($row->equipo_codigo ?? '')),
            trim((string) ($row->equipo_nombre ?? '')),
        ], static fn ($value): bool => $value !== ''))));
        if ($equipoLabel === '') {
            $equipoLabel = 'Sin equipo';
        }
        $branchLabel = trim(implode(' | ', array_values(array_filter([
            trim((string) ($row->sucursal_codigo ?? '')),
            trim((string) ($row->sucursal_nombre ?? '')),
        ], static fn ($value): bool => $value !== ''))));
        if ($branchLabel === '') {
            $branchLabel = 'Sucursal #' . (int) ($row->sucursal_id ?? 0);
        }

        $userClose = trim((string) ($row->usuario_cierre_nombre ?? ''));
        if ($userClose === '') {
            $userClose = 'N/D';
        }

        return [
            'id' => $sessionId,
            'z_codigo' => $this->formatZCode($sessionId),
            'estado' => Str::lower($estado),
            'estado_label' => $estado !== '' ? Str::title($estado) : 'N/D',
            'sucursal_id' => (int) ($row->sucursal_id ?? 0),
            'sucursal_label' => $branchLabel,
            'equipo_id' => $row->equipo_id !== null ? (int) $row->equipo_id : null,
            'equipo_label' => $equipoLabel,
            'usuario_cierre_id' => $row->usuario_cierre_id !== null ? (int) $row->usuario_cierre_id : null,
            'usuario_cierre_nombre' => $userClose,
            'abierta_en' => $this->formatDateTimeForDisplay(isset($row->abierta_en) ? (string) $row->abierta_en : null, 'Y-m-d h:i:s A'),
            'abierta_en_label' => $this->formatDateTimeLabel(isset($row->abierta_en) ? (string) $row->abierta_en : null),
            'cerrada_en' => $this->formatDateTimeForDisplay(isset($row->cerrada_en) ? (string) $row->cerrada_en : null, 'Y-m-d h:i:s A'),
            'cerrada_en_label' => $this->formatDateTimeLabel(isset($row->cerrada_en) ? (string) $row->cerrada_en : null),
            'apertura_total_ves' => $aperturaVes,
            'apertura_total_ves_label' => $this->formatMoney($aperturaVes),
            'neto_operacion_ves' => $netoVes,
            'neto_operacion_ves_label' => $this->formatMoney($netoVes),
            'neto_operacion_usd' => $netoUsd !== null ? number_format($netoUsd, 2, '.', '') : null,
            'neto_operacion_usd_label' => $netoUsd !== null ? $this->formatMoney($netoUsd) : null,
            'diferencia_total_ves' => $differenceVes,
            'diferencia_total_ves_label' => $this->formatMoney($differenceVes),
            'diferencia_total_usd' => $differenceUsd !== null ? number_format($differenceUsd, 2, '.', '') : null,
            'diferencia_total_usd_label' => $differenceUsd !== null ? $this->formatMoney($differenceUsd) : null,
            'tasa_cierre_usd_ves' => $usdRateToVes !== null ? number_format($usdRateToVes, 2, '.', '') : null,
            'tasa_cierre_usd_ves_label' => $usdRateToVes !== null ? number_format($usdRateToVes, 2, ',', '.') : null,
            'observaciones_cierre' => trim((string) ($row->observaciones_cierre ?? '')),
            'has_full_summary' => $hasFullSummary,
            'can_reprint' => $hasFullSummary,
            'can_report' => $hasFullSummary,
            'ticket_url' => route('ventas.cierre-z.ticket', ['sesion' => $sessionId]),
            'report_pdf_url' => route('ventas.cierre-z.report', ['sesion' => $sessionId, 'format' => 'pdf']),
            'report_excel_url' => route('ventas.cierre-z.report', ['sesion' => $sessionId, 'format' => 'excel', 'download' => 1]),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private function buildListSummary(Builder $summaryQuery, array $rows, int $totalRows): array
    {
        $differenceVes = 0.0;
        $netoVes = 0.0;

        try {
            $aggregate = (clone $summaryQuery)
                ->selectRaw('COALESCE(SUM(COALESCE(pcs.diferencia_ves, 0)), 0) as diferencia_total_ves')
                ->first();
            $differenceVes = round((float) ($aggregate->diferencia_total_ves ?? 0), 2);
        } catch (Throwable) {
            $differenceVes = round((float) collect($rows)->sum(static fn (array $row): float => (float) ($row['diferencia_total_ves'] ?? 0)), 2);
        }

        if (Schema::hasColumn('pos_caja_sesiones', 'resumen_cierre_json')) {
            try {
                $aggregateNeto = (clone $summaryQuery)
                    ->selectRaw("COALESCE(SUM(CAST(JSON_UNQUOTE(JSON_EXTRACT(pcs.resumen_cierre_json, '$.totales.neto_operacion_ves')) AS DECIMAL(18,2))), 0) as neto_total_ves")
                    ->first();
                $netoVes = round((float) ($aggregateNeto->neto_total_ves ?? 0), 2);
            } catch (Throwable) {
                $netoVes = round((float) collect($rows)->sum(static fn (array $row): float => (float) ($row['neto_operacion_ves'] ?? 0)), 2);
            }
        } elseif (Schema::hasColumn('pos_caja_sesiones', 'monto_vendido_ves')) {
            try {
                $aggregateNeto = (clone $summaryQuery)
                    ->selectRaw('COALESCE(SUM(COALESCE(pcs.monto_vendido_ves, 0)), 0) as neto_total_ves')
                    ->first();
                $netoVes = round((float) ($aggregateNeto->neto_total_ves ?? 0), 2);
            } catch (Throwable) {
                $netoVes = round((float) collect($rows)->sum(static fn (array $row): float => (float) ($row['neto_operacion_ves'] ?? 0)), 2);
            }
        } else {
            $netoVes = round((float) collect($rows)->sum(static fn (array $row): float => (float) ($row['neto_operacion_ves'] ?? 0)), 2);
        }

        $usdRateToVes = $this->resolveUsdRateToVesForSummary($summaryQuery, $rows);
        $netoUsd = $usdRateToVes !== null && $usdRateToVes > 0 ? round($netoVes / $usdRateToVes, 2) : null;
        $differenceUsd = $usdRateToVes !== null && $usdRateToVes > 0 ? round($differenceVes / $usdRateToVes, 2) : null;

        return [
            'count' => $totalRows,
            'neto_total_ves' => number_format($netoVes, 2, '.', ''),
            'neto_total_ves_label' => $this->formatMoney($netoVes),
            'neto_total_usd' => $netoUsd !== null ? number_format($netoUsd, 2, '.', '') : null,
            'neto_total_usd_label' => $netoUsd !== null ? $this->formatMoney($netoUsd) : null,
            'diferencia_total_ves' => number_format($differenceVes, 2, '.', ''),
            'diferencia_total_ves_label' => $this->formatMoney($differenceVes),
            'diferencia_total_usd' => $differenceUsd !== null ? number_format($differenceUsd, 2, '.', '') : null,
            'diferencia_total_usd_label' => $differenceUsd !== null ? $this->formatMoney($differenceUsd) : null,
            'tasa_usd_ves' => $usdRateToVes !== null ? number_format($usdRateToVes, 2, '.', '') : null,
            'tasa_usd_ves_label' => $usdRateToVes !== null ? number_format($usdRateToVes, 2, ',', '.') : null,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $summary
     */
    private function resolveUsdRateToVesFromSessionSummary(?array $summary, object $row): ?float
    {
        $candidates = [];
        if (is_array($summary)) {
            $candidates[] = $summary['tasa_cierre_usd_ves'] ?? null;
            if (is_array($summary['totales'] ?? null)) {
                $candidates[] = $summary['totales']['tasa_cierre_usd_ves'] ?? null;
            }
            if (is_array($summary['apertura'] ?? null)) {
                $candidates[] = $summary['apertura']['monto_apertura_usd_tasa_ves'] ?? null;
            }
        }
        if (property_exists($row, 'monto_cierre_usd_tasa_ves')) {
            $candidates[] = $row->monto_cierre_usd_tasa_ves;
        }
        if (property_exists($row, 'monto_apertura_usd_tasa_ves')) {
            $candidates[] = $row->monto_apertura_usd_tasa_ves;
        }

        foreach ($candidates as $candidate) {
            if ($candidate === null || $candidate === '') {
                continue;
            }
            $value = round((float) $candidate, 2);
            if ($value > 0) {
                return $value;
            }
        }

        return null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function resolveUsdRateToVesForSummary(Builder $summaryQuery, array $rows): ?float
    {
        if (Schema::hasColumn('pos_caja_sesiones', 'resumen_cierre_json')) {
            try {
                $rateRow = (clone $summaryQuery)
                    ->selectRaw("COALESCE(AVG(NULLIF(CAST(JSON_UNQUOTE(JSON_EXTRACT(pcs.resumen_cierre_json, '$.tasa_cierre_usd_ves')) AS DECIMAL(18,6)), 0)), 0) as tasa_usd_ves")
                    ->first();
                $rate = round((float) ($rateRow->tasa_usd_ves ?? 0), 2);
                if ($rate > 0) {
                    return $rate;
                }
            } catch (Throwable) {
                // fallback below
            }
        }

        if (Schema::hasColumn('pos_caja_sesiones', 'monto_cierre_usd_tasa_ves')) {
            try {
                $rateRow = (clone $summaryQuery)
                    ->selectRaw('COALESCE(AVG(NULLIF(COALESCE(pcs.monto_cierre_usd_tasa_ves, 0), 0)), 0) as tasa_usd_ves')
                    ->first();
                $rate = round((float) ($rateRow->tasa_usd_ves ?? 0), 2);
                if ($rate > 0) {
                    return $rate;
                }
            } catch (Throwable) {
                // fallback below
            }
        }

        foreach ($rows as $row) {
            $rate = isset($row['tasa_cierre_usd_ves']) ? round((float) $row['tasa_cierre_usd_ves'], 2) : 0.0;
            if ($rate > 0) {
                return $rate;
            }
        }

        return $this->resolveLatestUsdRateToVes();
    }

    private function resolveLatestUsdRateToVes(): ?float
    {
        if (
            !Schema::hasTable('tasas_cambio')
            || !Schema::hasColumn('tasas_cambio', 'moneda_origen')
            || !Schema::hasColumn('tasas_cambio', 'moneda_destino')
            || !Schema::hasColumn('tasas_cambio', 'valor')
        ) {
            return null;
        }

        $timestampColumn = null;
        foreach (['actualizada_en', 'fecha', 'updated_at', 'created_at', 'id'] as $candidate) {
            if (Schema::hasColumn('tasas_cambio', $candidate)) {
                $timestampColumn = $candidate;
                break;
            }
        }

        $buildRateQuery = function (): Builder {
            return DB::table('tasas_cambio')
                ->when(
                    Schema::hasColumn('tasas_cambio', 'aprobado'),
                    static fn (Builder $query): Builder => $query->where('aprobado', '=', 1),
                    static fn (Builder $query): Builder => Schema::hasColumn('tasas_cambio', 'activo')
                        ? $query->where('activo', '=', 1)
                        : $query
                );
        };

        $direct = $buildRateQuery()
            ->where('moneda_origen', '=', 'USD')
            ->where('moneda_destino', '=', 'VES');
        if ($timestampColumn !== null) {
            $direct->orderByDesc($timestampColumn);
        }
        $directRow = $direct->orderByDesc('id')->first(['valor']);
        if ($directRow !== null) {
            $value = round((float) ($directRow->valor ?? 0), 2);
            if ($value > 0) {
                return $value;
            }
        }

        $inverse = $buildRateQuery()
            ->where('moneda_origen', '=', 'VES')
            ->where('moneda_destino', '=', 'USD');
        if ($timestampColumn !== null) {
            $inverse->orderByDesc($timestampColumn);
        }
        $inverseRow = $inverse->orderByDesc('id')->first(['valor']);
        if ($inverseRow !== null) {
            $inverseValue = round((float) ($inverseRow->valor ?? 0), 2);
            if ($inverseValue > 0) {
                return round(1 / $inverseValue, 2);
            }
        }

        return null;
    }

    /**
     * @param  array<int, int>  $allowedBranchIds
     */
    private function resolveAccessibleSession(int $sessionId, array $allowedBranchIds): ?object
    {
        if ($sessionId <= 0 || $allowedBranchIds === []) {
            return null;
        }

        $query = DB::table('pos_caja_sesiones as pcs')
            ->where('pcs.id', '=', $sessionId)
            ->whereIn('pcs.sucursal_id', $allowedBranchIds);

        $hasPosEquipos = Schema::hasTable('pos_equipos');
        $hasSucursales = Schema::hasTable('sucursales');
        $hasUsers = Schema::hasTable('users');

        if ($hasPosEquipos && Schema::hasColumn('pos_caja_sesiones', 'equipo_id')) {
            $query->leftJoin('pos_equipos as pe', 'pe.id', '=', 'pcs.equipo_id');
        }
        if ($hasSucursales) {
            $query->leftJoin('sucursales as s', 's.id', '=', 'pcs.sucursal_id');
        }
        if ($hasUsers && Schema::hasColumn('pos_caja_sesiones', 'usuario_apertura_id')) {
            $query->leftJoin('users as ua', 'ua.id', '=', 'pcs.usuario_apertura_id');
        }
        if ($hasUsers && Schema::hasColumn('pos_caja_sesiones', 'usuario_cierre_id')) {
            $query->leftJoin('users as uc', 'uc.id', '=', 'pcs.usuario_cierre_id');
        }

        $openUserField = DB::raw('NULL as usuario_apertura_nombre');
        $closeUserField = DB::raw('NULL as usuario_cierre_nombre');
        if ($hasUsers && Schema::hasColumn('users', 'name')) {
            $openUserField = DB::raw('ua.name as usuario_apertura_nombre');
            $closeUserField = DB::raw('uc.name as usuario_cierre_nombre');
        } elseif ($hasUsers && Schema::hasColumn('users', 'username')) {
            $openUserField = DB::raw('ua.username as usuario_apertura_nombre');
            $closeUserField = DB::raw('uc.username as usuario_cierre_nombre');
        }

        return $query->first([
            'pcs.*',
            ($hasPosEquipos && Schema::hasColumn('pos_equipos', 'codigo')) ? 'pe.codigo as equipo_codigo' : DB::raw('NULL as equipo_codigo'),
            ($hasPosEquipos && Schema::hasColumn('pos_equipos', 'nombre')) ? 'pe.nombre as equipo_nombre' : DB::raw('NULL as equipo_nombre'),
            ($hasSucursales && Schema::hasColumn('sucursales', 'codigo')) ? 's.codigo as sucursal_codigo' : DB::raw('NULL as sucursal_codigo'),
            ($hasSucursales && Schema::hasColumn('sucursales', 'nombre')) ? 's.nombre as sucursal_nombre' : DB::raw('NULL as sucursal_nombre'),
            $openUserField,
            $closeUserField,
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeStoredSummary(object $sessionRow): ?array
    {
        if (
            !Schema::hasColumn('pos_caja_sesiones', 'resumen_cierre_json')
            || !property_exists($sessionRow, 'resumen_cierre_json')
            || $sessionRow->resumen_cierre_json === null
        ) {
            return null;
        }

        $decoded = json_decode((string) $sessionRow->resumen_cierre_json, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildLimitedSummaryFromSession(object $sessionRow): array
    {
        $sessionId = (int) ($sessionRow->id ?? 0);
        $branchLabel = trim(implode(' | ', array_values(array_filter([
            trim((string) ($sessionRow->sucursal_codigo ?? '')),
            trim((string) ($sessionRow->sucursal_nombre ?? '')),
        ], static fn ($value): bool => $value !== ''))));
        $equipoLabel = trim(implode(' | ', array_values(array_filter([
            trim((string) ($sessionRow->equipo_codigo ?? '')),
            trim((string) ($sessionRow->equipo_nombre ?? '')),
        ], static fn ($value): bool => $value !== ''))));

        return [
            'sesion_id' => $sessionId,
            'estado' => trim((string) ($sessionRow->estado ?? 'cerrada')),
            'abierta_en' => $this->formatDateTimeForDisplay(isset($sessionRow->abierta_en) ? (string) $sessionRow->abierta_en : null, 'Y-m-d h:i:s A'),
            'cerrada_en' => $this->formatDateTimeForDisplay(isset($sessionRow->cerrada_en) ? (string) $sessionRow->cerrada_en : null, 'Y-m-d h:i:s A'),
            'sucursal_id' => $sessionRow->sucursal_id !== null ? (int) $sessionRow->sucursal_id : null,
            'sucursal_label' => $branchLabel !== '' ? $branchLabel : ('Sucursal #' . (int) ($sessionRow->sucursal_id ?? 0)),
            'equipo_id' => $sessionRow->equipo_id !== null ? (int) $sessionRow->equipo_id : null,
            'equipo_label' => $equipoLabel !== '' ? $equipoLabel : 'Sin equipo',
            'usuario_apertura_id' => $sessionRow->usuario_apertura_id !== null ? (int) $sessionRow->usuario_apertura_id : null,
            'usuario_apertura_nombre' => trim((string) ($sessionRow->usuario_apertura_nombre ?? 'N/D')),
            'usuario_cierre_id' => $sessionRow->usuario_cierre_id !== null ? (int) $sessionRow->usuario_cierre_id : null,
            'usuario_cierre_nombre' => trim((string) ($sessionRow->usuario_cierre_nombre ?? 'N/D')),
            'observaciones_apertura' => trim((string) ($sessionRow->observaciones_apertura ?? '')),
            'observaciones_cierre' => trim((string) ($sessionRow->observaciones_cierre ?? '')),
            'apertura' => [
                'total_ves' => round((float) ($sessionRow->monto_apertura_total_ves ?? 0), 2),
                'total_ves_label' => $this->formatMoney((float) ($sessionRow->monto_apertura_total_ves ?? 0)),
                'detalles' => [],
            ],
            'totales' => [
                'ventas_total_ves' => round((float) ($sessionRow->monto_vendido_ves ?? 0), 2),
                'ventas_total_ves_label' => $this->formatMoney((float) ($sessionRow->monto_vendido_ves ?? 0)),
                'neto_operacion_ves' => round((float) ($sessionRow->monto_vendido_ves ?? 0), 2),
                'neto_operacion_ves_label' => $this->formatMoney((float) ($sessionRow->monto_vendido_ves ?? 0)),
                'teorico_arqueo_total_ves' => round((float) ($sessionRow->monto_teorico_ves ?? 0), 2),
                'teorico_arqueo_total_ves_label' => $this->formatMoney((float) ($sessionRow->monto_teorico_ves ?? 0)),
                'declarado_total_ves' => round((float) ($sessionRow->monto_cierre_declarado_ves ?? 0), 2),
                'declarado_total_ves_label' => $this->formatMoney((float) ($sessionRow->monto_cierre_declarado_ves ?? 0)),
                'diferencia_total_ves' => round((float) ($sessionRow->diferencia_ves ?? 0), 2),
                'diferencia_total_ves_label' => $this->formatMoney((float) ($sessionRow->diferencia_ves ?? 0)),
                'facturas_emitidas' => 0,
                'pagos_registrados' => 0,
            ],
            'totales_por_metodo' => [],
            'arqueo' => $this->loadFallbackArqueoRows($sessionId),
            'facturas' => [],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function loadFallbackArqueoRows(int $sessionId): array
    {
        if ($sessionId <= 0 || !Schema::hasTable('pos_caja_sesion_detalles')) {
            return [];
        }

        $query = DB::table('pos_caja_sesion_detalles as d')
            ->where('d.sesion_id', '=', $sessionId)
            ->orderBy('d.orden_caja');
        if (Schema::hasTable('metodos_pago')) {
            $query->leftJoin('metodos_pago as mp', 'mp.id', '=', 'd.metodo_pago_id');
        }

        return $query
            ->get([
                'd.metodo_pago_id',
                'd.moneda',
                'd.monto_teorico',
                'd.monto_teorico_ves',
                'd.monto_cierre_declarado',
                'd.monto_cierre_declarado_ves',
                'd.diferencia',
                'd.diferencia_ves',
                Schema::hasTable('metodos_pago') ? 'mp.nombre as metodo_nombre' : DB::raw('NULL as metodo_nombre'),
            ])
            ->map(function (object $row): array {
                return [
                    'metodo_pago_id' => (int) ($row->metodo_pago_id ?? 0),
                    'nombre' => trim((string) ($row->metodo_nombre ?? ('Metodo #' . (int) ($row->metodo_pago_id ?? 0)))),
                    'moneda' => trim((string) ($row->moneda ?? 'VES')),
                    'monto_teorico' => round((float) ($row->monto_teorico ?? 0), 2),
                    'monto_teorico_label' => $this->formatMoney((float) ($row->monto_teorico ?? 0)),
                    'monto_cierre_declarado' => $row->monto_cierre_declarado !== null ? round((float) $row->monto_cierre_declarado, 2) : null,
                    'monto_cierre_declarado_label' => $row->monto_cierre_declarado !== null ? $this->formatMoney((float) $row->monto_cierre_declarado) : null,
                    'diferencia_ves' => round((float) ($row->diferencia_ves ?? 0), 2),
                    'diferencia_ves_label' => $this->formatMoney((float) ($row->diferencia_ves ?? 0)),
                ];
            })
            ->values()
            ->all();
    }

    private function formatDateTimeLabel(?string $value): string
    {
        return $this->formatDateTimeForDisplay($value, 'd/m/Y h:i A') ?? '-';
    }

    private function formatDateTimeForDisplay(?string $value, string $format): ?string
    {
        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }

        try {
            return Carbon::parse($text, 'UTC')
                ->setTimezone($this->displayTimezone())
                ->format($format);
        } catch (Throwable) {
            try {
                return Carbon::parse($text)
                    ->setTimezone($this->displayTimezone())
                    ->format($format);
            } catch (Throwable) {
                return null;
            }
        }
    }

    private function displayTimezone(): string
    {
        $configured = trim((string) config('app.display_timezone', 'America/Caracas'));

        return $configured !== '' ? $configured : 'America/Caracas';
    }

    private function formatMoney(float $value): string
    {
        return number_format($value, 2, ',', '.');
    }

    private function formatZCode(int $sessionId): string
    {
        return 'Z-' . str_pad((string) max(1, $sessionId), 6, '0', STR_PAD_LEFT);
    }

    private function supportsCashCloseHistory(): bool
    {
        return Schema::hasTable('pos_caja_sesiones');
    }

    /**
     * @return array<int, int>
     */
    private function resolveAllowedBranchIds(Request $request): array
    {
        $roleNames = $this->resolveRoleNames((int) ($request->user()?->id ?? 0));

        return $this->resolveAllowedBranches($request, $roleNames)
            ->pluck('id')
            ->map(static fn ($value): int => (int) $value)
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

    /**
     * @param  array<int, int>  $allowedBranchIds
     */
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

        if (!$allowFallback) {
            return null;
        }

        return $allowedBranchIds !== [] ? (int) $allowedBranchIds[0] : null;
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
    private function resolveClosingUserOptions(int $branchId): Collection
    {
        if ($branchId <= 0 || !Schema::hasTable('pos_caja_sesiones') || !Schema::hasColumn('pos_caja_sesiones', 'usuario_cierre_id')) {
            return collect();
        }
        if (!Schema::hasTable('users')) {
            return collect();
        }

        $nameColumn = Schema::hasColumn('users', 'name')
            ? 'name'
            : (Schema::hasColumn('users', 'username') ? 'username' : null);
        if ($nameColumn === null) {
            return collect();
        }

        return DB::table('pos_caja_sesiones as pcs')
            ->join('users as u', 'u.id', '=', 'pcs.usuario_cierre_id')
            ->where('pcs.sucursal_id', '=', $branchId)
            ->whereNotNull('pcs.usuario_cierre_id')
            ->where('pcs.usuario_cierre_id', '>', 0)
            ->orderBy('u.' . $nameColumn)
            ->groupBy('pcs.usuario_cierre_id', 'u.' . $nameColumn)
            ->get([
                'pcs.usuario_cierre_id as id',
                'u.' . $nameColumn . ' as nombre',
            ])
            ->map(static function (object $row): array {
                return [
                    'id' => (int) ($row->id ?? 0),
                    'label' => trim((string) ($row->nombre ?? 'Usuario')),
                ];
            })
            ->filter(static fn (array $row): bool => (int) ($row['id'] ?? 0) > 0)
            ->values();
    }

    /**
     * @param  array<int, string>  $roleNames
     */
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

    /**
     * @param  array<int, string>  $roleNames
     */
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
        if (!$this->hasAllowedPosRole($roleNames)) {
            return response()->json([
                'ok' => false,
                'message' => 'No tienes permisos para acceder al historial de cierre Z.',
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
            'message' => 'Debes registrar o vincular este equipo POS para operar este modulo.',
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

    /**
     * @param  array<string, mixed>  $printing
     */
    private function makePrintingJsonResponse(array $printing, int $errorStatus = 409): JsonResponse
    {
        $ok = (bool) ($printing['ok'] ?? false);

        return response()->json([
            'ok' => $ok,
            'message' => $printing['message'] ?? ($ok ? 'Impresion procesada.' : 'No se pudo procesar la impresion.'),
            'data' => [
                'printing' => $printing,
            ],
        ], $ok ? 200 : $errorStatus);
    }

    private function buildCashClosePdfReportResponse(array $summary, string $title, bool $download): Response
    {
        $sessionId = (int) ($summary['sesion_id'] ?? 0);
        $filename = 'cash-close-z-report-' . str_pad((string) max(1, $sessionId), 6, '0', STR_PAD_LEFT) . '.pdf';
        $binary = $this->buildCashClosePdfBinary($this->collectCashCloseReportLines($summary, $title));

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($download ? 'attachment' : 'inline') . '; filename="' . $filename . '"',
        ]);
    }

    private function buildCashCloseExcelReportResponse(array $summary, string $title, bool $download): Response
    {
        $sessionId = (int) ($summary['sesion_id'] ?? 0);
        $filename = 'cash-close-z-report-' . str_pad((string) max(1, $sessionId), 6, '0', STR_PAD_LEFT) . '.csv';
        $rows = $this->collectCashCloseCsvRows($summary, $title);

        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return response('No se pudo generar el archivo CSV de cierre.', 500, [
                'Content-Type' => 'text/plain; charset=UTF-8',
            ]);
        }

        fwrite($handle, "\xEF\xBB\xBF");
        foreach ($rows as $row) {
            fputcsv($handle, $row, ';');
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return response($csv === false ? '' : $csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => ($download ? 'attachment' : 'inline') . '; filename="' . $filename . '"',
        ]);
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function buildCashClosePdfBinary(array $lines): string
    {
        $chunks = array_values(array_filter(array_chunk($lines, 52), static fn (array $chunk): bool => count($chunk) > 0));
        if ($chunks === []) {
            $chunks = [['Reporte de cierre de caja']];
        }

        $catalogObjectId = 1;
        $pagesObjectId = 2;
        $nextObjectId = 3;
        $pageObjectIds = [];
        $contentObjectIds = [];

        foreach ($chunks as $_chunk) {
            $pageObjectIds[] = $nextObjectId++;
            $contentObjectIds[] = $nextObjectId++;
        }
        $fontObjectId = $nextObjectId++;

        $objects = [];
        foreach ($chunks as $index => $chunk) {
            $contentId = $contentObjectIds[$index];
            $pageId = $pageObjectIds[$index];
            $stream = $this->buildCashClosePdfTextStream($chunk);
            $objects[$contentId] = '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream";
            $objects[$pageId] = '<< /Type /Page /Parent ' . $pagesObjectId . ' 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 ' . $fontObjectId . ' 0 R >> >> /Contents ' . $contentId . ' 0 R >>';
        }

        $kids = implode(' ', array_map(static fn (int $id): string => $id . ' 0 R', $pageObjectIds));
        $objects[$pagesObjectId] = '<< /Type /Pages /Kids [' . $kids . '] /Count ' . count($pageObjectIds) . ' >>';
        $objects[$catalogObjectId] = '<< /Type /Catalog /Pages ' . $pagesObjectId . ' 0 R >>';
        $objects[$fontObjectId] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        ksort($objects);

        $maxObjectId = max(array_keys($objects));
        $pdf = "%PDF-1.4\n";
        $offsets = array_fill(0, $maxObjectId + 1, 0);
        for ($id = 1; $id <= $maxObjectId; $id++) {
            if (!isset($objects[$id])) {
                continue;
            }
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $objects[$id] . "\nendobj\n";
        }

        $xrefPosition = strlen($pdf);
        $pdf .= "xref\n0 " . ($maxObjectId + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($id = 1; $id <= $maxObjectId; $id++) {
            if ($offsets[$id] > 0) {
                $pdf .= sprintf("%010d 00000 n \n", $offsets[$id]);
            } else {
                $pdf .= "0000000000 00000 f \n";
            }
        }
        $pdf .= "trailer\n<< /Size " . ($maxObjectId + 1) . ' /Root ' . $catalogObjectId . " 0 R >>\n";
        $pdf .= "startxref\n" . $xrefPosition . "\n%%EOF";

        return $pdf;
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function buildCashClosePdfTextStream(array $lines): string
    {
        $parts = [
            'BT',
            '/F1 10 Tf',
            '13 TL',
            '1 0 0 1 34 806 Tm',
        ];
        $hasText = false;

        foreach ($lines as $rawLine) {
            $line = trim((string) $rawLine);
            $wrapped = $this->wrapCashClosePdfLine($line === '' ? ' ' : $line, 92);
            foreach ($wrapped as $segment) {
                $encoded = $this->encodeCashClosePdfText($segment);
                if (!$hasText) {
                    $parts[] = '(' . $this->escapeCashClosePdfText($encoded) . ') Tj';
                    $hasText = true;
                } else {
                    $parts[] = 'T*';
                    $parts[] = '(' . $this->escapeCashClosePdfText($encoded) . ') Tj';
                }
            }
        }

        if (!$hasText) {
            $parts[] = '( ) Tj';
        }
        $parts[] = 'ET';

        return implode("\n", $parts);
    }

    /**
     * @return array<int, string>
     */
    private function collectCashCloseReportLines(array $summary, string $title): array
    {
        $opening = is_array($summary['apertura'] ?? null) ? $summary['apertura'] : [];
        $totals = is_array($summary['totales'] ?? null) ? $summary['totales'] : [];
        $methods = is_array($summary['totales_por_metodo'] ?? null) ? $summary['totales_por_metodo'] : [];
        $arqueo = is_array($summary['arqueo'] ?? null) ? $summary['arqueo'] : [];
        $facturas = is_array($summary['facturas'] ?? null) ? $summary['facturas'] : [];

        $lines = [
            $title,
            'Sesion #' . (int) ($summary['sesion_id'] ?? 0) . ' | Estado: ' . trim((string) ($summary['estado'] ?? 'N/D')),
            'Sucursal: ' . trim((string) ($summary['sucursal_label'] ?? 'N/D')),
            'Equipo: ' . trim((string) ($summary['equipo_label'] ?? $summary['equipo_codigo'] ?? 'N/D')),
            'Abierta: ' . trim((string) ($summary['abierta_en'] ?? 'N/D')),
            'Cerrada: ' . trim((string) ($summary['cerrada_en'] ?? 'N/D')),
            'Usuario apertura: ' . trim((string) ($summary['usuario_apertura_nombre'] ?? 'N/D')),
            'Usuario cierre: ' . trim((string) ($summary['usuario_cierre_nombre'] ?? 'N/D')),
            str_repeat('-', 90),
            'TOTALES',
            'Apertura total: ' . $this->formatCashCloseReportAmount($opening['total_ves'] ?? 0, 'VES'),
            'Ventas total: ' . $this->formatCashCloseReportAmount($totals['ventas_total_ves'] ?? 0, 'VES'),
            'Cobros total: ' . $this->formatCashCloseReportAmount($totals['cobros_total_ves'] ?? 0, 'VES'),
            'Cambio total: ' . $this->formatCashCloseReportAmount($totals['cambios_total_ves'] ?? 0, 'VES'),
            'Neto operacion: ' . $this->formatCashCloseReportAmount($totals['neto_operacion_ves'] ?? 0, 'VES'),
            'Teorico arqueo: ' . $this->formatCashCloseReportAmount($totals['teorico_arqueo_total_ves'] ?? 0, 'VES'),
            'Declarado total: ' . $this->formatCashCloseReportAmount($totals['declarado_total_ves'] ?? 0, 'VES'),
            'Diferencia total: ' . $this->formatCashCloseReportAmount($totals['diferencia_total_ves'] ?? 0, 'VES'),
            'Facturas emitidas: ' . (int) ($totals['facturas_emitidas'] ?? 0),
            'Pagos registrados: ' . (int) ($totals['pagos_registrados'] ?? 0),
            str_repeat('-', 90),
            'TOTALES POR MEDIO',
        ];

        foreach ($methods as $row) {
            $currency = trim((string) ($row['moneda'] ?? 'VES'));
            $payments = array_key_exists('cobros', (array) $row)
                ? (float) ($row['cobros'] ?? 0)
                : (float) ($row['monto_cobros'] ?? $row['monto_cobros_ventas'] ?? $row['cobros_ves'] ?? 0);
            $changes = array_key_exists('cambios', (array) $row)
                ? (float) ($row['cambios'] ?? 0)
                : (float) ($row['monto_cambios'] ?? $row['cambios_ves'] ?? 0);
            $net = array_key_exists('neto', (array) $row)
                ? (float) ($row['neto'] ?? 0)
                : (float) ($row['monto_neto'] ?? $row['neto_ves'] ?? 0);
            $label = trim((string) ($row['label'] ?? $row['nombre'] ?? 'Metodo'));
            $lines[] = sprintf(
                '%s | Cobros: %s | Cambio: %s | Neto: %s',
                $label,
                $this->formatCashCloseReportAmount($payments, $currency),
                $this->formatCashCloseReportAmount($changes, $currency),
                $this->formatCashCloseReportAmount($net, $currency),
            );
        }

        $lines[] = str_repeat('-', 90);
        $lines[] = 'ARQUEO';
        foreach ($arqueo as $row) {
            $currency = trim((string) ($row['moneda'] ?? 'VES'));
            $declared = (float) ($row['monto_cierre_declarado'] ?? $row['monto_cierre_declarado_default'] ?? 0);
            $lines[] = sprintf(
                '%s | Teorico: %s | Declarado: %s | Dif: %s',
                trim((string) ($row['nombre'] ?? 'Saldo')),
                $this->formatCashCloseReportAmount($row['monto_teorico'] ?? 0, $currency),
                $this->formatCashCloseReportAmount($declared, $currency),
                $this->formatCashCloseReportAmount($row['diferencia_ves'] ?? 0, 'VES'),
            );
        }

        $lines[] = str_repeat('-', 90);
        $lines[] = 'FACTURAS EMITIDAS';
        foreach ($facturas as $row) {
            $lines[] = sprintf(
                '%s | %s | %s | %s',
                trim((string) ($row['documento_numero'] ?? ('#' . ($row['id'] ?? '')))),
                trim((string) ($row['cliente'] ?? 'Cliente no disponible')),
                trim((string) ($row['fecha_label'] ?? 'N/D')),
                $this->formatCashCloseReportAmount($row['total_ves'] ?? 0, 'VES'),
            );
        }

        $lines[] = str_repeat('-', 90);
        $lines[] = 'OBSERVACIONES';
        $lines[] = 'Apertura: ' . trim((string) ($summary['observaciones_apertura'] ?? 'Sin observacion'));
        $lines[] = 'Cierre: ' . trim((string) ($summary['observaciones_cierre'] ?? 'Sin observacion'));

        return $lines;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function collectCashCloseCsvRows(array $summary, string $title): array
    {
        $opening = is_array($summary['apertura'] ?? null) ? $summary['apertura'] : [];
        $totals = is_array($summary['totales'] ?? null) ? $summary['totales'] : [];
        $methods = is_array($summary['totales_por_metodo'] ?? null) ? $summary['totales_por_metodo'] : [];
        $arqueo = is_array($summary['arqueo'] ?? null) ? $summary['arqueo'] : [];
        $facturas = is_array($summary['facturas'] ?? null) ? $summary['facturas'] : [];

        $rows = [];
        $rows[] = ['Reporte cierre de caja', $title];
        $rows[] = ['Sesion', (string) (int) ($summary['sesion_id'] ?? 0)];
        $rows[] = ['Estado', trim((string) ($summary['estado'] ?? 'N/D'))];
        $rows[] = ['Sucursal', trim((string) ($summary['sucursal_label'] ?? 'N/D'))];
        $rows[] = ['Equipo', trim((string) ($summary['equipo_label'] ?? $summary['equipo_codigo'] ?? 'N/D'))];
        $rows[] = ['Abierta', trim((string) ($summary['abierta_en'] ?? 'N/D'))];
        $rows[] = ['Cerrada', trim((string) ($summary['cerrada_en'] ?? 'N/D'))];
        $rows[] = ['Usuario apertura', trim((string) ($summary['usuario_apertura_nombre'] ?? 'N/D'))];
        $rows[] = ['Usuario cierre', trim((string) ($summary['usuario_cierre_nombre'] ?? 'N/D'))];
        $rows[] = [];
        $rows[] = ['Totales', 'Moneda', 'Monto'];
        $rows[] = ['Apertura total', 'VES', $this->formatCashCloseReportNumber($opening['total_ves'] ?? 0)];
        $rows[] = ['Ventas total', 'VES', $this->formatCashCloseReportNumber($totals['ventas_total_ves'] ?? 0)];
        $rows[] = ['Cobros total', 'VES', $this->formatCashCloseReportNumber($totals['cobros_total_ves'] ?? 0)];
        $rows[] = ['Cambio total', 'VES', $this->formatCashCloseReportNumber($totals['cambios_total_ves'] ?? 0)];
        $rows[] = ['Neto operacion', 'VES', $this->formatCashCloseReportNumber($totals['neto_operacion_ves'] ?? 0)];
        $rows[] = ['Teorico arqueo', 'VES', $this->formatCashCloseReportNumber($totals['teorico_arqueo_total_ves'] ?? 0)];
        $rows[] = ['Declarado total', 'VES', $this->formatCashCloseReportNumber($totals['declarado_total_ves'] ?? 0)];
        $rows[] = ['Diferencia total', 'VES', $this->formatCashCloseReportNumber($totals['diferencia_total_ves'] ?? 0)];
        $rows[] = [];
        $rows[] = ['Totales por medio', 'Moneda', 'Cobros', 'Cambio', 'Neto'];
        foreach ($methods as $row) {
            $currency = trim((string) ($row['moneda'] ?? 'VES'));
            $payments = array_key_exists('cobros', (array) $row)
                ? (float) ($row['cobros'] ?? 0)
                : (float) ($row['monto_cobros'] ?? $row['monto_cobros_ventas'] ?? $row['cobros_ves'] ?? 0);
            $changes = array_key_exists('cambios', (array) $row)
                ? (float) ($row['cambios'] ?? 0)
                : (float) ($row['monto_cambios'] ?? $row['cambios_ves'] ?? 0);
            $net = array_key_exists('neto', (array) $row)
                ? (float) ($row['neto'] ?? 0)
                : (float) ($row['monto_neto'] ?? $row['neto_ves'] ?? 0);
            $rows[] = [
                trim((string) ($row['label'] ?? $row['nombre'] ?? 'Metodo')),
                $currency,
                $this->formatCashCloseReportNumber($payments),
                $this->formatCashCloseReportNumber($changes),
                $this->formatCashCloseReportNumber($net),
            ];
        }
        $rows[] = [];
        $rows[] = ['Arqueo', 'Moneda', 'Teorico', 'Declarado', 'Diferencia VES'];
        foreach ($arqueo as $row) {
            $currency = trim((string) ($row['moneda'] ?? 'VES'));
            $rows[] = [
                trim((string) ($row['nombre'] ?? 'Saldo')),
                $currency,
                $this->formatCashCloseReportNumber($row['monto_teorico'] ?? 0),
                $this->formatCashCloseReportNumber($row['monto_cierre_declarado'] ?? $row['monto_cierre_declarado_default'] ?? 0),
                $this->formatCashCloseReportNumber($row['diferencia_ves'] ?? 0),
            ];
        }
        $rows[] = [];
        $rows[] = ['Facturas emitidas', 'Cliente', 'Fecha', 'Total VES'];
        foreach ($facturas as $row) {
            $rows[] = [
                trim((string) ($row['documento_numero'] ?? ('#' . ($row['id'] ?? '')))),
                trim((string) ($row['cliente'] ?? 'Cliente no disponible')),
                trim((string) ($row['fecha_label'] ?? 'N/D')),
                $this->formatCashCloseReportNumber($row['total_ves'] ?? 0),
            ];
        }
        $rows[] = [];
        $rows[] = ['Observaciones apertura', trim((string) ($summary['observaciones_apertura'] ?? 'Sin observacion'))];
        $rows[] = ['Observaciones cierre', trim((string) ($summary['observaciones_cierre'] ?? 'Sin observacion'))];

        return $rows;
    }

    private function formatCashCloseReportAmount(mixed $amount, string $currency = 'VES'): string
    {
        return trim($currency) . ' ' . number_format((float) $amount, 2, ',', '.');
    }

    private function formatCashCloseReportNumber(mixed $amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }

    /**
     * @return array<int, string>
     */
    private function wrapCashClosePdfLine(string $line, int $maxChars): array
    {
        $line = trim(preg_replace('/\s+/u', ' ', $line) ?? '');
        if ($line === '') {
            return [' '];
        }
        if ($this->utf8Length($line) <= $maxChars) {
            return [$line];
        }

        $wrapped = [];
        $current = '';
        $words = preg_split('/\s+/u', $line) ?: [];
        foreach ($words as $word) {
            $candidate = $current === '' ? $word : ($current . ' ' . $word);
            if ($this->utf8Length($candidate) <= $maxChars) {
                $current = $candidate;
                continue;
            }
            if ($current !== '') {
                $wrapped[] = $current;
                $current = '';
            }

            while ($this->utf8Length($word) > $maxChars) {
                $wrapped[] = $this->utf8Substring($word, 0, $maxChars);
                $word = $this->utf8Substring($word, $maxChars);
            }
            $current = $word;
        }
        if ($current !== '') {
            $wrapped[] = $current;
        }

        return $wrapped === [] ? [' '] : $wrapped;
    }

    private function utf8Length(string $value): int
    {
        if (function_exists('mb_strlen')) {
            return (int) mb_strlen($value, 'UTF-8');
        }

        return strlen($value);
    }

    private function utf8Substring(string $value, int $start, ?int $length = null): string
    {
        if (function_exists('mb_substr')) {
            return $length === null
                ? (string) mb_substr($value, $start, null, 'UTF-8')
                : (string) mb_substr($value, $start, $length, 'UTF-8');
        }

        return $length === null
            ? substr($value, $start)
            : substr($value, $start, $length);
    }

    private function encodeCashClosePdfText(string $value): string
    {
        $raw = str_replace(["\r", "\n", "\t"], ' ', $value);
        $encoded = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $raw);
        if ($encoded === false) {
            $encoded = preg_replace('/[^\x20-\x7E]/', '?', $raw) ?? '';
        }

        return $encoded === '' ? ' ' : $encoded;
    }

    private function escapeCashClosePdfText(string $value): string
    {
        return str_replace(
            ['\\', '(', ')'],
            ['\\\\', '\\(', '\\)'],
            $value
        );
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     * @param  array<string, mixed>  $extraPayload
     */
    private function writeAudit(
        Request $request,
        string $action,
        string $table,
        int $recordId,
        ?array $before,
        ?array $after,
        string $detail,
        array $extraPayload = []
    ): void {
        if (!Schema::hasTable('audit_log')) {
            return;
        }

        $user = $request->user();
        $userId = $user ? (int) $user->id : null;
        $roleId = $this->resolveRoleId($userId);
        $equipo = $this->resolveCurrentEquipo($request);
        $equipoId = is_array($equipo) && isset($equipo['id']) ? (int) $equipo['id'] : null;
        $equipoCode = is_array($equipo) ? trim((string) ($equipo['codigo'] ?? '')) : '';
        $sucursalId = is_array($equipo) && isset($equipo['sucursal_id']) && (int) $equipo['sucursal_id'] > 0
            ? (int) $equipo['sucursal_id']
            : ($user && isset($user->sucursal_id) ? (int) $user->sucursal_id : null);

        $normalizedAction = Str::lower(trim($action));
        if (!in_array($normalizedAction, ['insert', 'update', 'delete', 'anulacion', 'login', 'logout', 'otros'], true)) {
            $normalizedAction = 'otros';
        }

        $payload = array_merge([
            'module' => 'ventas.cierre_z',
            'route' => $request->path(),
            'method' => $request->method(),
            'equipo_id' => $equipoId,
            'equipo_codigo' => $equipoCode !== '' ? $equipoCode : null,
        ], $extraPayload);

        $auditData = [
            'tabla' => $table,
            'registro_id' => $recordId,
            'accion' => $normalizedAction,
            'usuario_id' => $userId,
            'equipo_id' => $equipoId,
            'sucursal_id' => $sucursalId,
            'datos_anteriores' => $before !== null ? json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'datos_nuevos' => $after !== null ? json_encode($after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            'detalles' => $detail,
            'created_at' => now(),
        ];
        if (Schema::hasColumn('audit_log', 'rol_id')) {
            $auditData['rol_id'] = $roleId;
        }

        $availableColumns = array_flip(Schema::getColumnListing('audit_log'));
        $insertData = array_intersect_key($auditData, $availableColumns);
        if ($insertData === []) {
            return;
        }

        DB::table('audit_log')->insert($insertData);
    }

    private function resolveRoleId(?int $userId): ?int
    {
        if ($userId === null || $userId <= 0 || !Schema::hasTable('user_roles') || !Schema::hasColumn('user_roles', 'user_id')) {
            return null;
        }

        $roleColumn = null;
        if (Schema::hasColumn('user_roles', 'role_id')) {
            $roleColumn = 'role_id';
        } elseif (Schema::hasColumn('user_roles', 'rol_id')) {
            $roleColumn = 'rol_id';
        }
        if ($roleColumn === null) {
            return null;
        }

        $roleId = DB::table('user_roles')->where('user_id', '=', $userId)->value($roleColumn);
        if ($roleId === null) {
            return null;
        }

        return (int) $roleId;
    }
}
