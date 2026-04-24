<?php

namespace App\Http\Controllers\Seguridad;

use App\Http\Controllers\Controller;
use App\Support\UserAccessService;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditoriaController extends Controller
{
    public function __construct(
        private readonly UserAccessService $userAccess
    ) {
    }

    public function index(): View
    {
        return view('seguridad.auditoria.index');
    }

    public function options(): JsonResponse
    {
        return response()->json([
            'actions' => $this->actionOptions(),
            'tables' => $this->tableOptions(),
            'branches' => $this->branchOptions(),
            'periods' => $this->periodOptions(),
            'meta' => [
                'available' => $this->hasAuditTable(),
            ],
        ]);
    }

    public function list(Request $request): JsonResponse
    {
        if (! $this->hasAuditTable()) {
            return response()->json($this->emptyListPayload($request, false));
        }

        $filters = $this->filtersFromRequest($request);
        $perPage = max(5, min(30, (int) $request->integer('per_page', 12)));
        $query = $this->baseQuery($filters);

        if ($this->hasAuditColumn('created_at')) {
            $query->orderByDesc('al.created_at');
        } else {
            $query->orderByDesc('al.id');
        }

        $paginator = $query
            ->paginate($perPage)
            ->withQueryString();

        $rows = collect($paginator->items())
            ->map(fn (object $row): array => $this->mapAuditRow($row))
            ->values()
            ->all();

        return response()->json([
            'rows' => $rows,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'filters' => $filters,
            'summary' => $this->summary($filters),
            'meta' => [
                'available' => true,
            ],
        ]);
    }

    public function show(int $evento): JsonResponse
    {
        if (! $this->hasAuditTable()) {
            return response()->json([
                'ok' => false,
                'message' => 'La tabla de auditoria no esta disponible.',
            ], 404);
        }

        $row = $this->findAuditEvent($evento);
        if (! $row instanceof \stdClass) {
            return response()->json([
                'ok' => false,
                'message' => 'El evento solicitado no existe.',
            ], 404);
        }

        $data = $this->mapAuditRow($row);

        return response()->json([
            'ok' => true,
            'data' => array_merge($data, [
                'summary_cards' => $this->detailSummaryCards($data),
                'context_items' => $this->detailContextItems($row, $data),
                'environment_items' => $this->detailEnvironmentItems($row, $data),
                'before_block' => $this->structuredBlock($row->datos_anteriores ?? null),
                'after_block' => $this->structuredBlock($row->datos_nuevos ?? null),
                'payload_block' => $this->structuredBlock($row->payload_json ?? null),
                'details_text' => trim((string) ($row->detalles ?? '')),
                'related_actor_events' => $this->relatedActorEvents($row, $evento),
                'related_record_events' => $this->relatedRecordEvents($row, $evento),
            ]),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filtersFromRequest($request);
        $filename = 'seguridad-auditoria-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($filters): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'ID',
                'Accion',
                'Categoria',
                'Tabla',
                'Registro',
                'Actor',
                'Usuario',
                'Rol',
                'Sucursal',
                'IP',
                'Agente',
                'Detalles',
                'Fecha',
            ]);

            if (! $this->hasAuditTable()) {
                fclose($handle);
                return;
            }

            $query = $this->baseQuery($filters);
            if ($this->hasAuditColumn('created_at')) {
                $query->orderByDesc('al.created_at');
            } else {
                $query->orderByDesc('al.id');
            }

            $query->cursor()->each(function (object $row) use ($handle): void {
                $item = $this->mapAuditRow($row);

                fputcsv($handle, [
                    $item['id'],
                    $item['action_label'],
                    $item['category_label'],
                    $item['table_label'],
                    $item['record_label'],
                    $item['actor_name'],
                    $item['actor_username'],
                    $item['actor_role_label'],
                    $item['branch_label'],
                    $item['ip'],
                    $item['user_agent_short'],
                    $item['details_excerpt'],
                    $item['created_at_label'],
                ]);
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function baseQuery(array $filters): Builder
    {
        $query = DB::table('audit_log as al');

        if ($this->hasUsersTable() && $this->hasAuditColumn('usuario_id')) {
            $query->leftJoin('users as u', 'u.id', '=', 'al.usuario_id');
        }

        $roleNameColumn = $this->roleNameColumn();
        if ($this->hasRolesTable() && $this->hasAuditColumn('rol_id') && $roleNameColumn !== null) {
            $query->leftJoin('roles as r', 'r.id', '=', 'al.rol_id');
        }

        if ($this->hasBranchesTable() && $this->hasAuditColumn('sucursal_id')) {
            $query->leftJoin('sucursales as s', 's.id', '=', 'al.sucursal_id');
        }

        if ($this->hasEquipmentTable() && $this->hasAuditColumn('equipo_id')) {
            $query->leftJoin('pos_equipos as pe', 'pe.id', '=', 'al.equipo_id');
        }

        $select = ['al.id'];
        foreach ([
            'tabla',
            'registro_id',
            'accion',
            'detalles',
            'ip',
            'user_agent',
            'payload_json',
            'datos_anteriores',
            'datos_nuevos',
            'created_at',
            'usuario_id',
            'rol_id',
            'sucursal_id',
            'equipo_id',
        ] as $column) {
            if ($this->hasAuditColumn($column)) {
                $select[] = 'al.' . $column;
            }
        }

        if ($this->hasUsersTable()) {
            foreach (['username', 'email', 'first_name', 'last_name', 'status'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $select[] = 'u.' . $column;
                }
            }
        }

        if ($this->hasRolesTable() && $roleNameColumn !== null) {
            $select[] = 'r.' . $roleNameColumn . ' as role_name';
        }

        if ($this->hasBranchesTable()) {
            foreach (['codigo', 'nombre'] as $column) {
                if (Schema::hasColumn('sucursales', $column)) {
                    $select[] = 's.' . $column . ' as sucursal_' . $column;
                }
            }
        }

        if ($this->hasEquipmentTable()) {
            foreach (['codigo', 'nombre'] as $column) {
                if (Schema::hasColumn('pos_equipos', $column)) {
                    $select[] = 'pe.' . $column . ' as equipo_' . $column;
                }
            }
        }

        $query->select($select);

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search, $roleNameColumn): void {
                $numericSearch = ctype_digit($search) ? (int) $search : null;
                $hasCondition = false;

                foreach (['accion', 'tabla', 'detalles', 'ip', 'user_agent', 'payload_json'] as $column) {
                    if ($this->hasAuditColumn($column)) {
                        $this->appendLikeCondition($builder, 'al.' . $column, $search, $hasCondition);
                    }
                }

                if ($numericSearch !== null) {
                    foreach (['id', 'registro_id'] as $column) {
                        if ($column === 'id' || $this->hasAuditColumn($column)) {
                            $method = $hasCondition ? 'orWhere' : 'where';
                            $builder->{$method}('al.' . $column, '=', $numericSearch);
                            $hasCondition = true;
                        }
                    }
                }

                if ($this->hasUsersTable()) {
                    foreach (['username', 'email', 'first_name', 'last_name'] as $column) {
                        if (Schema::hasColumn('users', $column)) {
                            $this->appendLikeCondition($builder, 'u.' . $column, $search, $hasCondition);
                        }
                    }
                }

                if ($this->hasRolesTable() && $roleNameColumn !== null) {
                    $this->appendLikeCondition($builder, 'r.' . $roleNameColumn, $search, $hasCondition);
                }

                if ($this->hasBranchesTable()) {
                    foreach (['codigo', 'nombre'] as $column) {
                        if (Schema::hasColumn('sucursales', $column)) {
                            $this->appendLikeCondition($builder, 's.' . $column, $search, $hasCondition);
                        }
                    }
                }

                if (! $hasCondition) {
                    $builder->whereRaw('1 = 1');
                }
            });
        }

        $action = trim((string) ($filters['action'] ?? ''));
        if ($action !== '' && $this->hasAuditColumn('accion')) {
            $query->where('al.accion', '=', $action);
        }

        $table = trim((string) ($filters['table'] ?? ''));
        if ($table !== '' && $this->hasAuditColumn('tabla')) {
            $query->where('al.tabla', '=', $table);
        }

        $branchId = (int) ($filters['sucursal_id'] ?? 0);
        if ($branchId > 0 && $this->hasAuditColumn('sucursal_id')) {
            $query->where('al.sucursal_id', '=', $branchId);
        }

        $fromDate = $this->periodDateFrom((string) ($filters['period'] ?? '30d'));
        if ($fromDate !== null && $this->hasAuditColumn('created_at')) {
            $query->where('al.created_at', '>=', $fromDate->format('Y-m-d H:i:s'));
        }

        return $query;
    }

    /**
     * @return array<string, mixed>
     */
    private function mapAuditRow(object $row): array
    {
        $actionCode = Str::lower(trim((string) ($row->accion ?? '')));
        $actionMeta = $this->actionMeta($actionCode);
        $tableName = trim((string) ($row->tabla ?? ''));
        $tableLabel = $this->tableLabel($tableName);
        $recordId = isset($row->registro_id) && $row->registro_id !== null ? (string) $row->registro_id : '';
        $actorName = $this->displayActorName($row);
        $actorUsername = trim((string) ($row->username ?? ''));
        $roleLabel = $this->displayRoleLabel((string) ($row->role_name ?? ''));
        $details = trim((string) ($row->detalles ?? ''));
        $payloadPreview = $this->previewStructuredValue($row->payload_json ?? null);
        $agent = trim((string) ($row->user_agent ?? ''));

        return [
            'id' => (int) $row->id,
            'inicial' => $this->initialForAudit($actorName, $tableLabel),
            'action_code' => $actionCode !== '' ? $actionCode : 'evento',
            'action_label' => $actionMeta['label'],
            'action_badge' => $actionMeta['badge'],
            'category_label' => $actionMeta['category'],
            'table_name' => $tableName !== '' ? $tableName : 'audit_log',
            'table_label' => $tableLabel,
            'record_id' => $recordId !== '' ? (int) $recordId : null,
            'record_label' => $recordId !== '' ? $tableLabel . ' #' . $recordId : $tableLabel,
            'actor_name' => $actorName,
            'actor_username' => $actorUsername,
            'actor_role_label' => $roleLabel,
            'branch_label' => $this->branchLabel($row),
            'equipment_label' => $this->equipmentLabel($row),
            'ip' => trim((string) ($row->ip ?? '')) !== '' ? trim((string) $row->ip) : 'Sin IP',
            'user_agent_short' => $this->shortUserAgent($agent),
            'user_agent' => $agent !== '' ? $agent : 'Sin agente',
            'details_excerpt' => $this->excerpt($details !== '' ? $details : $payloadPreview),
            'created_at' => isset($row->created_at) ? (string) $row->created_at : null,
            'created_at_label' => $this->formatDateTime($row->created_at ?? null) ?? 'Sin fecha',
            'has_changes' => $this->hasStructuredValue($row->datos_anteriores ?? null) || $this->hasStructuredValue($row->datos_nuevos ?? null),
            'has_payload' => $this->hasStructuredValue($row->payload_json ?? null),
            'is_critical' => $actionMeta['critical'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function filtersFromRequest(Request $request): array
    {
        return [
            'q' => trim((string) $request->query('q', '')),
            'action' => trim((string) $request->query('action', '')),
            'table' => trim((string) $request->query('table', '')),
            'sucursal_id' => (int) $request->integer('sucursal_id', 0),
            'period' => trim((string) $request->query('period', '30d')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyListPayload(Request $request, bool $available): array
    {
        return [
            'rows' => [],
            'pagination' => [
                'current_page' => max(1, (int) $request->integer('page', 1)),
                'last_page' => 1,
                'per_page' => max(5, min(30, (int) $request->integer('per_page', 12))),
                'total' => 0,
            ],
            'filters' => $this->filtersFromRequest($request),
            'summary' => [
                'total' => 0,
                'actors' => 0,
                'tables' => 0,
                'critical' => 0,
                'today' => 0,
            ],
            'meta' => [
                'available' => $available,
            ],
        ];
    }

    /**
     * @return array<string, int>
     */
    private function summary(array $filters): array
    {
        if (! $this->hasAuditTable()) {
            return [
                'total' => 0,
                'actors' => 0,
                'tables' => 0,
                'critical' => 0,
                'today' => 0,
            ];
        }

        $rows = $this->baseQuery($filters)->get();
        $startOfDay = \Carbon\Carbon::now()->startOfDay();

        return [
            'total' => $rows->count(),
            'actors' => $rows
                ->map(fn (object $row): string => $this->actorFingerprint($row))
                ->filter(static fn (string $value): bool => $value !== '')
                ->unique()
                ->count(),
            'tables' => $rows
                ->map(static fn (object $row): string => trim((string) ($row->tabla ?? '')))
                ->filter(static fn (string $value): bool => $value !== '')
                ->unique()
                ->count(),
            'critical' => $rows
                ->filter(fn (object $row): bool => $this->actionMeta(Str::lower(trim((string) ($row->accion ?? ''))))['critical'])
                ->count(),
            'today' => $rows
                ->filter(function (object $row) use ($startOfDay): bool {
                    try {
                        return isset($row->created_at) && \Carbon\Carbon::parse($row->created_at)->greaterThanOrEqualTo($startOfDay);
                    } catch (\Throwable) {
                        return false;
                    }
                })
                ->count(),
        ];
    }

    /**
     * @return array<int, array<string, string|int|bool>>
     */
    private function detailSummaryCards(array $data): array
    {
        return [
            [
                'label' => 'Evento',
                'value' => $data['action_label'],
                'note' => $data['category_label'],
            ],
            [
                'label' => 'Actor',
                'value' => $data['actor_name'],
                'note' => $data['actor_role_label'],
            ],
            [
                'label' => 'Recurso',
                'value' => $data['record_label'],
                'note' => $data['table_label'],
            ],
            [
                'label' => 'Fecha',
                'value' => $data['created_at_label'],
                'note' => $data['branch_label'],
            ],
        ];
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function detailContextItems(object $row, array $data): array
    {
        $items = [
            ['label' => 'Auditoria', 'value' => '#' . $data['id']],
            ['label' => 'Accion', 'value' => $data['action_label']],
            ['label' => 'Categoria', 'value' => $data['category_label']],
            ['label' => 'Tabla', 'value' => $data['table_label']],
            ['label' => 'Registro', 'value' => $data['record_label']],
        ];

        if (trim((string) ($data['actor_role_label'] ?? '')) !== '') {
            $items[] = ['label' => 'Rol', 'value' => (string) $data['actor_role_label']];
        }

        if ($this->hasAuditColumn('sucursal_id')) {
            $items[] = ['label' => 'Sucursal', 'value' => (string) $data['branch_label']];
        }

        if ($this->hasAuditColumn('equipo_id')) {
            $items[] = ['label' => 'Equipo', 'value' => (string) $data['equipment_label']];
        }

        return $items;
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function detailEnvironmentItems(object $row, array $data): array
    {
        return [
            ['label' => 'Actor', 'value' => $this->actorIdentityLabel($data)],
            ['label' => 'IP', 'value' => (string) $data['ip']],
            ['label' => 'Agente', 'value' => (string) $data['user_agent']],
            ['label' => 'Sucursal', 'value' => (string) $data['branch_label']],
            ['label' => 'Equipo', 'value' => (string) $data['equipment_label']],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function structuredBlock(mixed $value): array
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return [
                'items' => [],
                'raw' => null,
            ];
        }

        $decoded = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
            return [
                'items' => [],
                'raw' => $raw,
            ];
        }

        $items = $this->flattenStructuredArray($decoded);

        return [
            'items' => $items,
            'raw' => $items === [] ? $raw : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, array<string, string>>
     */
    private function flattenStructuredArray(array $data, string $prefix = ''): array
    {
        $items = [];

        foreach ($data as $key => $value) {
            $segment = is_string($key) ? $key : 'item_' . ((int) $key + 1);
            $path = $prefix !== '' ? $prefix . '.' . $segment : $segment;

            if (is_array($value)) {
                $items = array_merge($items, $this->flattenStructuredArray($value, $path));
                continue;
            }

            $items[] = [
                'label' => Str::headline(str_replace(['.', '_', '-'], ' ', $path)),
                'value' => $this->stringifyStructuredValue($value),
            ];
        }

        return array_slice($items, 0, 40);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function relatedActorEvents(object $row, int $currentId): array
    {
        if (! $this->hasAuditColumn('usuario_id')) {
            return [];
        }

        $userId = isset($row->usuario_id) ? (int) $row->usuario_id : 0;
        if ($userId <= 0) {
            return [];
        }

        $query = $this->baseQuery([
            'q' => '',
            'action' => '',
            'table' => '',
            'sucursal_id' => 0,
            'period' => '',
        ])
            ->where('al.usuario_id', '=', $userId)
            ->where('al.id', '!=', $currentId)
            ->limit(6);

        if ($this->hasAuditColumn('created_at')) {
            $query->orderByDesc('al.created_at');
        } else {
            $query->orderByDesc('al.id');
        }

        return $query
            ->get()
            ->map(fn (object $event): array => $this->relatedEventPayload($this->mapAuditRow($event)))
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function relatedRecordEvents(object $row, int $currentId): array
    {
        if (! $this->hasAuditColumn('tabla') || ! $this->hasAuditColumn('registro_id')) {
            return [];
        }

        $tableName = trim((string) ($row->tabla ?? ''));
        $recordId = isset($row->registro_id) ? (int) $row->registro_id : 0;
        if ($tableName === '' || $recordId <= 0) {
            return [];
        }

        $query = $this->baseQuery([
            'q' => '',
            'action' => '',
            'table' => '',
            'sucursal_id' => 0,
            'period' => '',
        ])
            ->where('al.tabla', '=', $tableName)
            ->where('al.registro_id', '=', $recordId)
            ->where('al.id', '!=', $currentId)
            ->limit(6);

        if ($this->hasAuditColumn('created_at')) {
            $query->orderByDesc('al.created_at');
        } else {
            $query->orderByDesc('al.id');
        }

        return $query
            ->get()
            ->map(fn (object $event): array => $this->relatedEventPayload($this->mapAuditRow($event)))
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $event
     * @return array<string, mixed>
     */
    private function relatedEventPayload(array $event): array
    {
        return [
            'id' => $event['id'],
            'action_label' => $event['action_label'],
            'action_badge' => $event['action_badge'],
            'record_label' => $event['record_label'],
            'actor_name' => $event['actor_name'],
            'created_at_label' => $event['created_at_label'],
            'details_excerpt' => $event['details_excerpt'],
        ];
    }

    private function findAuditEvent(int $id): ?object
    {
        return $this->baseQuery([
            'q' => '',
            'action' => '',
            'table' => '',
            'sucursal_id' => 0,
            'period' => '',
        ])
            ->where('al.id', '=', $id)
            ->first();
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function actionOptions(): array
    {
        if (! $this->hasAuditTable() || ! $this->hasAuditColumn('accion')) {
            return [];
        }

        return DB::table('audit_log')
            ->whereNotNull('accion')
            ->distinct()
            ->orderBy('accion')
            ->pluck('accion')
            ->map(fn (string $action): array => [
                'value' => $action,
                'label' => $this->actionMeta(Str::lower(trim($action)))['label'],
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function tableOptions(): array
    {
        if (! $this->hasAuditTable() || ! $this->hasAuditColumn('tabla')) {
            return [];
        }

        return DB::table('audit_log')
            ->whereNotNull('tabla')
            ->distinct()
            ->orderBy('tabla')
            ->pluck('tabla')
            ->map(fn (string $table): array => [
                'value' => $table,
                'label' => $this->tableLabel($table),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, string|int>>
     */
    private function branchOptions(): array
    {
        if (! $this->hasBranchesTable()) {
            return [];
        }

        return DB::table('sucursales')
            ->select(['id', 'codigo', 'nombre'])
            ->orderBy('nombre')
            ->get()
            ->map(fn (object $branch): array => [
                'value' => (int) $branch->id,
                'label' => $this->branchLabel($branch),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function periodOptions(): array
    {
        return [
            ['value' => 'today', 'label' => 'Hoy'],
            ['value' => '7d', 'label' => '7 dias'],
            ['value' => '30d', 'label' => '30 dias'],
            ['value' => '90d', 'label' => '90 dias'],
        ];
    }

    /**
     * @return array<string, string|bool>
     */
    private function actionMeta(string $action): array
    {
        $normalized = Str::lower(trim($action));

        return match (true) {
            $normalized === 'login' => ['label' => 'Inicio de sesion', 'badge' => 'is-success', 'category' => 'Acceso valido', 'critical' => false],
            $normalized === 'logout' => ['label' => 'Cierre de sesion', 'badge' => 'is-info', 'category' => 'Traza operativa', 'critical' => false],
            in_array($normalized, ['create', 'store', 'insert', 'activate', 'unlock', 'approved', 'approve'], true) => ['label' => Str::headline($normalized), 'badge' => 'is-success', 'category' => 'Operacion aplicada', 'critical' => false],
            in_array($normalized, ['update', 'edit', 'assign', 'sync', 'restore', 'reopen'], true) => ['label' => Str::headline($normalized), 'badge' => 'is-primary', 'category' => 'Actualizacion', 'critical' => false],
            in_array($normalized, ['export', 'print', 'show', 'view', 'read', 'download'], true) => ['label' => Str::headline($normalized), 'badge' => 'is-info', 'category' => 'Consulta', 'critical' => false],
            in_array($normalized, ['lock', 'deactivate', 'failed', 'deny', 'denied', 'block', 'warning'], true) => ['label' => Str::headline($normalized), 'badge' => 'is-warning', 'category' => 'Seguridad', 'critical' => true],
            in_array($normalized, ['delete', 'destroy', 'drop', 'truncate', 'force_delete', 'revoke', 'error'], true) => ['label' => Str::headline(str_replace('_', ' ', $normalized)), 'badge' => 'is-danger', 'category' => 'Critico', 'critical' => true],
            default => ['label' => $normalized !== '' ? Str::headline(str_replace('_', ' ', $normalized)) : 'Evento', 'badge' => 'is-info', 'category' => 'Traza operativa', 'critical' => false],
        };
    }

    private function tableLabel(string $table): string
    {
        $normalized = Str::lower(trim($table));

        return match ($normalized) {
            'audit_log' => 'Auditoria',
            'users' => 'Usuarios',
            'roles' => 'Roles',
            'user_roles' => 'Roles por usuario',
            'sucursales' => 'Sucursales',
            'login_throttle' => 'Intentos de acceso',
            'ventas' => 'Ventas',
            'productos' => 'Productos',
            'proveedores' => 'Proveedores',
            'pos_equipos' => 'Equipos POS',
            default => $normalized !== '' ? Str::headline(str_replace('_', ' ', $normalized)) : 'Registro',
        };
    }

    private function displayActorName(object $row): string
    {
        $firstName = trim((string) ($row->first_name ?? ''));
        $lastName = trim((string) ($row->last_name ?? ''));
        $fullName = trim($firstName . ' ' . $lastName);

        if ($fullName !== '') {
            return $fullName;
        }

        $username = trim((string) ($row->username ?? ''));
        if ($username !== '') {
            return '@' . $username;
        }

        $email = trim((string) ($row->email ?? ''));

        return $email !== '' ? $email : 'Sistema';
    }

    private function displayRoleLabel(string $rawName): string
    {
        $name = trim($rawName);
        if ($name === '') {
            return 'Sin rol';
        }

        return $this->userAccess->labelForRole($name);
    }

    private function branchLabel(object $row): string
    {
        $code = trim((string) ($row->sucursal_codigo ?? ''));
        $name = trim((string) ($row->sucursal_nombre ?? ''));

        if ($code !== '' && $name !== '') {
            return $code . ' - ' . $name;
        }

        if ($name !== '') {
            return $name;
        }

        if ($code !== '') {
            return $code;
        }

        return 'Sin sucursal';
    }

    private function equipmentLabel(object $row): string
    {
        $code = trim((string) ($row->equipo_codigo ?? ''));
        $name = trim((string) ($row->equipo_nombre ?? ''));

        if ($code !== '' && $name !== '') {
            return $code . ' - ' . $name;
        }

        if ($name !== '') {
            return $name;
        }

        if ($code !== '') {
            return $code;
        }

        return 'Sin equipo';
    }

    private function actorFingerprint(object $row): string
    {
        $userId = isset($row->usuario_id) ? (int) $row->usuario_id : 0;
        if ($userId > 0) {
            return 'user:' . $userId;
        }

        $username = trim((string) ($row->username ?? ''));
        if ($username !== '') {
            return 'username:' . Str::lower($username);
        }

        $ip = trim((string) ($row->ip ?? ''));
        if ($ip !== '') {
            return 'ip:' . $ip;
        }

        return trim((string) ($row->accion ?? '')) !== '' ? 'system' : '';
    }

    private function actorIdentityLabel(array $data): string
    {
        $actor = trim((string) ($data['actor_name'] ?? ''));
        $username = trim((string) ($data['actor_username'] ?? ''));

        if ($actor !== '' && $username !== '') {
            return $actor . ' (' . $username . ')';
        }

        return $actor !== '' ? $actor : 'Sistema';
    }

    private function shortUserAgent(string $userAgent): string
    {
        $normalized = trim($userAgent);
        if ($normalized === '') {
            return 'Sin agente';
        }

        $tokens = preg_split('/[()]/', $normalized) ?: [];
        $primary = trim((string) ($tokens[0] ?? $normalized));
        $summary = $primary !== '' ? $primary : $normalized;

        return Str::limit($summary, 70);
    }

    private function previewStructuredValue(mixed $value): string
    {
        $block = $this->structuredBlock($value);
        if ($block['items'] !== []) {
            return collect($block['items'])
                ->take(2)
                ->map(fn (array $item): string => $item['label'] . ': ' . $item['value'])
                ->implode(' | ');
        }

        return (string) ($block['raw'] ?? '');
    }

    private function stringifyStructuredValue(mixed $value): string
    {
        return match (true) {
            is_bool($value) => $value ? 'Si' : 'No',
            $value === null => 'null',
            is_scalar($value) => trim((string) $value) !== '' ? trim((string) $value) : '(vacio)',
            default => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '(sin contenido)',
        };
    }

    private function excerpt(string $text, int $limit = 120): string
    {
        $normalized = trim(preg_replace('/\s+/', ' ', $text) ?? '');

        return $normalized !== '' ? Str::limit($normalized, $limit) : 'Sin detalles complementarios.';
    }

    private function hasStructuredValue(mixed $value): bool
    {
        return trim((string) $value) !== '';
    }

    private function initialForAudit(string $primary, string $fallback): string
    {
        $source = trim($primary) !== '' && $primary !== 'Sistema'
            ? trim($primary)
            : trim($fallback);

        $source = Str::upper($source);

        return $source !== '' ? Str::substr($source, 0, 1) : 'A';
    }

    private function appendLikeCondition(Builder $builder, string $column, string $search, bool &$hasCondition): void
    {
        $method = $hasCondition ? 'orWhere' : 'where';
        $builder->{$method}($column, 'like', '%' . $search . '%');
        $hasCondition = true;
    }

    private function periodDateFrom(string $period): ?\Carbon\Carbon
    {
        return match (trim($period)) {
            'today' => \Carbon\Carbon::now()->startOfDay(),
            '7d' => \Carbon\Carbon::now()->subDays(7),
            '90d' => \Carbon\Carbon::now()->subDays(90),
            '30d' => \Carbon\Carbon::now()->subDays(30),
            default => null,
        };
    }

    private function roleNameColumn(): ?string
    {
        if (! $this->hasRolesTable()) {
            return null;
        }

        if (Schema::hasColumn('roles', 'nombre')) {
            return 'nombre';
        }

        if (Schema::hasColumn('roles', 'name')) {
            return 'name';
        }

        return null;
    }

    private function hasAuditTable(): bool
    {
        return Schema::hasTable('audit_log');
    }

    private function hasAuditColumn(string $column): bool
    {
        return $this->hasAuditTable() && Schema::hasColumn('audit_log', $column);
    }

    private function hasUsersTable(): bool
    {
        return Schema::hasTable('users');
    }

    private function hasRolesTable(): bool
    {
        return Schema::hasTable('roles');
    }

    private function hasBranchesTable(): bool
    {
        return Schema::hasTable('sucursales') && Schema::hasColumn('sucursales', 'id');
    }

    private function hasEquipmentTable(): bool
    {
        return Schema::hasTable('pos_equipos') && Schema::hasColumn('pos_equipos', 'id');
    }

    private function formatDateTime(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return \Carbon\Carbon::parse($value)->format('d/m/Y H:i');
        } catch (\Throwable) {
            return null;
        }
    }
}
