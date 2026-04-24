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

class RolController extends Controller
{
    public function __construct(
        private readonly UserAccessService $userAccess
    ) {
    }

    public function index(): View
    {
        return view('seguridad.roles.index');
    }

    public function list(Request $request): JsonResponse
    {
        if (! $this->hasRolesTable()) {
            return response()->json($this->emptyListPayload($request, false));
        }

        $filters = $this->filtersFromRequest($request);
        $perPage = max(5, min(30, (int) $request->integer('per_page', 12)));
        $query = $this->baseQuery($filters);

        $roleNameColumn = $this->roleNameColumn();
        if ($roleNameColumn !== null) {
            $query->orderBy('r.' . $roleNameColumn);
        } else {
            $query->orderBy('r.id');
        }

        $paginator = $query
            ->paginate($perPage)
            ->withQueryString();

        $rows = collect($paginator->items())
            ->map(fn (object $row): array => $this->mapRoleRow($row))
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

    public function show(int $rol): JsonResponse
    {
        if (! $this->hasRolesTable()) {
            return response()->json([
                'ok' => false,
                'message' => 'La tabla de roles no esta disponible.',
            ], 404);
        }

        $data = $this->findRole($rol);
        if ($data === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El rol solicitado no existe.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'data' => array_merge($data, [
                'summary_cards' => $this->detailSummaryCards($data),
                'scope' => $this->roleScope((string) ($data['role_code'] ?? '')),
                'users' => $this->assignedUsers($rol),
                'audit' => $this->recentAudit($rol),
            ]),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filtersFromRequest($request);
        $filename = 'seguridad-roles-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($filters): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'ID',
                'Rol',
                'Codigo',
                'Descripcion',
                'Tipo',
                'Estado',
                'Usuarios asignados',
                'Usuarios activos',
                'Usuarios bloqueados',
                'Sucursales',
                'Ultima asignacion',
                'Creado',
                'Actualizado',
            ]);

            if (! $this->hasRolesTable()) {
                fclose($handle);
                return;
            }

            $query = $this->baseQuery($filters);
            $roleNameColumn = $this->roleNameColumn();
            if ($roleNameColumn !== null) {
                $query->orderBy('r.' . $roleNameColumn);
            } else {
                $query->orderBy('r.id');
            }

            $query->cursor()->each(function (object $row) use ($handle): void {
                $item = $this->mapRoleRow($row);

                fputcsv($handle, [
                    $item['id'],
                    $item['nombre'],
                    $item['role_code'],
                    $item['descripcion'],
                    $item['type_label'],
                    $item['status_label'],
                    $item['users_count'],
                    $item['active_users_count'],
                    $item['locked_users_count'],
                    $item['branches_count'],
                    $item['last_assigned_at_label'],
                    $item['created_at_label'],
                    $item['updated_at_label'],
                ]);
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function baseQuery(array $filters): Builder
    {
        $roleNameColumn = $this->roleNameColumn();
        $roleDescriptionColumn = $this->roleDescriptionColumn();
        $rolePivotColumn = $this->rolePivotColumn();
        $hasUsersTable = $this->hasUsersTable();
        $hasBranchesTable = $this->hasBranchesTable();
        $hasPivotTable = $rolePivotColumn !== null && Schema::hasTable('user_roles') && Schema::hasColumn('user_roles', 'user_id');

        $query = DB::table('roles as r');

        if ($hasPivotTable) {
            $query->leftJoin('user_roles as ur', 'ur.' . $rolePivotColumn, '=', 'r.id');

            if ($hasUsersTable) {
                $query->leftJoin('users as u', 'u.id', '=', 'ur.user_id');

                if ($hasBranchesTable) {
                    $query->leftJoin('sucursales as s', 's.id', '=', 'u.sucursal_id');
                }
            }
        }

        $select = ['r.id'];
        if ($roleNameColumn !== null) {
            $select[] = 'r.' . $roleNameColumn . ' as role_name';
        }
        if ($roleDescriptionColumn !== null) {
            $select[] = 'r.' . $roleDescriptionColumn . ' as role_description';
        }
        foreach (['created_at', 'updated_at'] as $column) {
            if (Schema::hasColumn('roles', $column)) {
                $select[] = 'r.' . $column;
            }
        }

        $query->select($select);

        if ($hasPivotTable && $hasUsersTable) {
            $query->selectRaw('COUNT(DISTINCT u.id) as assigned_users_count');

            if (Schema::hasColumn('users', 'status')) {
                $query->selectRaw("COUNT(DISTINCT CASE WHEN u.status = 'active' THEN u.id END) as active_users_count");
                $query->selectRaw("COUNT(DISTINCT CASE WHEN u.status = 'locked' THEN u.id END) as locked_users_count");
                $query->selectRaw("COUNT(DISTINCT CASE WHEN u.status = 'inactive' THEN u.id END) as inactive_users_count");
            } else {
                $query->selectRaw('0 as active_users_count');
                $query->selectRaw('0 as locked_users_count');
                $query->selectRaw('0 as inactive_users_count');
            }

            if (Schema::hasColumn('users', 'sucursal_id')) {
                $query->selectRaw('COUNT(DISTINCT CASE WHEN u.sucursal_id IS NOT NULL THEN u.sucursal_id END) as branches_count');
            } else {
                $query->selectRaw('0 as branches_count');
            }
        } else {
            $query->selectRaw('0 as assigned_users_count');
            $query->selectRaw('0 as active_users_count');
            $query->selectRaw('0 as locked_users_count');
            $query->selectRaw('0 as inactive_users_count');
            $query->selectRaw('0 as branches_count');
        }

        if ($hasPivotTable && Schema::hasColumn('user_roles', 'assigned_at')) {
            $query->selectRaw('MAX(ur.assigned_at) as last_assigned_at');
        } else {
            $query->selectRaw('NULL as last_assigned_at');
        }

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search, $roleNameColumn, $roleDescriptionColumn, $hasUsersTable, $hasBranchesTable): void {
                if ($roleNameColumn !== null) {
                    $builder->where('r.' . $roleNameColumn, 'like', '%' . $search . '%');
                }

                if ($roleDescriptionColumn !== null) {
                    $builder->orWhere('r.' . $roleDescriptionColumn, 'like', '%' . $search . '%');
                }

                if ($hasUsersTable) {
                    foreach (['username', 'email', 'first_name', 'last_name'] as $column) {
                        if (Schema::hasColumn('users', $column)) {
                            $builder->orWhere('u.' . $column, 'like', '%' . $search . '%');
                        }
                    }
                }

                if ($hasBranchesTable) {
                    foreach (['codigo', 'nombre'] as $column) {
                        if (Schema::hasColumn('sucursales', $column)) {
                            $builder->orWhere('s.' . $column, 'like', '%' . $search . '%');
                        }
                    }
                }
            });
        }

        $groupBy = ['r.id'];
        if ($roleNameColumn !== null) {
            $groupBy[] = 'r.' . $roleNameColumn;
        }
        if ($roleDescriptionColumn !== null) {
            $groupBy[] = 'r.' . $roleDescriptionColumn;
        }
        foreach (['created_at', 'updated_at'] as $column) {
            if (Schema::hasColumn('roles', $column)) {
                $groupBy[] = 'r.' . $column;
            }
        }

        return $query->groupBy($groupBy);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findRole(int $roleId): ?array
    {
        $row = $this->baseQuery(['q' => ''])
            ->where('r.id', '=', $roleId)
            ->first();

        return $row instanceof \stdClass ? $this->mapRoleRow($row) : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function mapRoleRow(object $row): array
    {
        $rawName = trim((string) ($row->role_name ?? ''));
        $roleCode = Str::lower($rawName);
        $displayName = $this->displayRoleName($rawName);
        $usersCount = (int) ($row->assigned_users_count ?? 0);
        $status = $usersCount > 0 ? 'in_use' : 'idle';
        $scope = $this->roleScope($roleCode);
        $isSystem = $this->isSystemRole($roleCode);

        return [
            'id' => (int) $row->id,
            'role_code' => $roleCode !== '' ? $roleCode : 'rol-' . (int) $row->id,
            'role_name' => $rawName !== '' ? $rawName : 'Rol #' . (int) $row->id,
            'nombre' => $displayName,
            'descripcion' => trim((string) ($row->role_description ?? '')) !== ''
                ? trim((string) $row->role_description)
                : 'Sin descripcion operativa registrada.',
            'inicial' => $this->initialForRole($displayName, $roleCode),
            'users_count' => $usersCount,
            'active_users_count' => (int) ($row->active_users_count ?? 0),
            'locked_users_count' => (int) ($row->locked_users_count ?? 0),
            'inactive_users_count' => (int) ($row->inactive_users_count ?? 0),
            'branches_count' => (int) ($row->branches_count ?? 0),
            'last_assigned_at' => isset($row->last_assigned_at) ? (string) $row->last_assigned_at : null,
            'last_assigned_at_label' => $this->formatDateTime($row->last_assigned_at ?? null) ?? 'Sin asignaciones',
            'created_at_label' => $this->formatDateTime($row->created_at ?? null) ?? 'Sin fecha',
            'updated_at_label' => $this->formatDateTime($row->updated_at ?? null) ?? 'Sin fecha',
            'status' => $status,
            'status_label' => $status === 'in_use' ? 'En uso' : 'Sin asignar',
            'status_badge' => $status === 'in_use' ? 'is-success' : 'is-warning',
            'type' => $isSystem ? 'system' : 'custom',
            'type_label' => $isSystem ? 'Sistema' : 'Personalizado',
            'type_badge' => $isSystem ? 'is-primary' : 'is-info',
            'scope_summary' => $scope['summary'],
            'scope_note' => $scope['note'],
        ];
    }

    /**
     * @return array<string, int>
     */
    private function summary(array $filters): array
    {
        if (! $this->hasRolesTable()) {
            return [
                'total' => 0,
                'in_use' => 0,
                'idle' => 0,
                'users' => 0,
            ];
        }

        $rows = $this->baseQuery($filters)->get();
        $roleIds = $rows
            ->map(static fn (object $row): int => (int) $row->id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->values()
            ->all();

        $userCount = 0;
        $rolePivotColumn = $this->rolePivotColumn();
        if ($roleIds !== [] && $rolePivotColumn !== null && Schema::hasTable('user_roles') && Schema::hasColumn('user_roles', 'user_id')) {
            $userCount = (int) DB::table('user_roles')
                ->whereIn($rolePivotColumn, $roleIds)
                ->distinct()
                ->count('user_id');
        }

        return [
            'total' => $rows->count(),
            'in_use' => $rows->filter(static fn (object $row): bool => (int) ($row->assigned_users_count ?? 0) > 0)->count(),
            'idle' => $rows->filter(static fn (object $row): bool => (int) ($row->assigned_users_count ?? 0) <= 0)->count(),
            'users' => $userCount,
        ];
    }

    /**
     * @param  array<string, mixed>  $role
     * @return array<int, array<string, string|int>>
     */
    private function detailSummaryCards(array $role): array
    {
        return [
            [
                'label' => 'Usuarios asignados',
                'value' => (int) ($role['users_count'] ?? 0),
                'note' => 'Total de usuarios vinculados a este rol.',
            ],
            [
                'label' => 'Activos',
                'value' => (int) ($role['active_users_count'] ?? 0),
                'note' => 'Usuarios operativos con acceso vigente.',
            ],
            [
                'label' => 'Bloqueados',
                'value' => (int) ($role['locked_users_count'] ?? 0),
                'note' => 'Usuarios con bloqueo temporal o preventivo.',
            ],
            [
                'label' => 'Sucursales',
                'value' => (int) ($role['branches_count'] ?? 0),
                'note' => 'Cobertura actual segun usuarios asignados.',
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function assignedUsers(int $roleId): array
    {
        $rolePivotColumn = $this->rolePivotColumn();
        if ($rolePivotColumn === null || ! $this->hasUsersTable()) {
            return [];
        }

        $query = DB::table('user_roles as ur')
            ->join('users as u', 'u.id', '=', 'ur.user_id')
            ->where('ur.' . $rolePivotColumn, '=', $roleId);

        if ($this->hasBranchesTable()) {
            $query->leftJoin('sucursales as s', 's.id', '=', 'u.sucursal_id');
        }

        $select = ['u.id'];
        foreach (['username', 'email', 'first_name', 'last_name', 'status', 'last_login'] as $column) {
            if (Schema::hasColumn('users', $column)) {
                $select[] = 'u.' . $column;
            }
        }
        if (Schema::hasColumn('users', 'sucursal_id')) {
            $select[] = 'u.sucursal_id';
        }
        if ($this->hasBranchesTable()) {
            foreach (['codigo', 'nombre'] as $column) {
                if (Schema::hasColumn('sucursales', $column)) {
                    $select[] = 's.' . $column . ' as sucursal_' . $column;
                }
            }
        }
        if (Schema::hasColumn('user_roles', 'assigned_at')) {
            $select[] = 'ur.assigned_at';
            $query->orderByDesc('ur.assigned_at');
        } else {
            $query->orderBy('u.id');
        }

        return $query
            ->select($select)
            ->limit(80)
            ->get()
            ->map(function (object $row): array {
                $displayName = $this->displayUserName($row);
                $status = $this->normalizeUserStatus((string) ($row->status ?? 'active'));

                return [
                    'id' => (int) $row->id,
                    'nombre' => $displayName !== '' ? $displayName : 'Usuario',
                    'username' => trim((string) ($row->username ?? '')),
                    'email' => trim((string) ($row->email ?? '')),
                    'inicial' => $this->initialForRole($displayName, (string) ($row->username ?? '')),
                    'status' => $status,
                    'status_label' => $this->userStatusLabel($status),
                    'status_badge' => $this->userStatusBadge($status),
                    'branch_label' => $this->branchLabel($row),
                    'assigned_at_label' => $this->formatDateTime($row->assigned_at ?? null) ?? 'Sin fecha',
                    'last_login_label' => $this->formatDateTime($row->last_login ?? null) ?? 'Sin acceso',
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function recentAudit(int $roleId): array
    {
        if (! Schema::hasTable('audit_log')) {
            return [];
        }

        $query = DB::table('audit_log as al');

        if ($this->hasUsersTable() && Schema::hasColumn('audit_log', 'usuario_id')) {
            $query->leftJoin('users as actor', 'actor.id', '=', 'al.usuario_id');
        }

        if (Schema::hasColumn('audit_log', 'tabla')) {
            $query->where('al.tabla', '=', 'roles');
        }
        if (Schema::hasColumn('audit_log', 'registro_id')) {
            $query->where('al.registro_id', '=', $roleId);
        }

        $select = [];
        foreach (['accion', 'detalles', 'ip', 'created_at'] as $column) {
            if (Schema::hasColumn('audit_log', $column)) {
                $select[] = 'al.' . $column;
            }
        }
        if ($this->hasUsersTable()) {
            foreach (['username', 'first_name', 'last_name'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $select[] = 'actor.' . $column . ' as actor_' . $column;
                }
            }
        }

        return $query
            ->select($select)
            ->orderByDesc('al.id')
            ->limit(20)
            ->get()
            ->map(function (object $row): array {
                return [
                    'accion' => trim((string) ($row->accion ?? 'Auditoria')) ?: 'Auditoria',
                    'detalles' => trim((string) ($row->detalles ?? '')),
                    'ip' => trim((string) ($row->ip ?? '')),
                    'actor' => $this->displayAuditActor($row),
                    'created_at_label' => $this->formatDateTime($row->created_at ?? null) ?? 'Sin fecha',
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function filtersFromRequest(Request $request): array
    {
        return [
            'q' => trim((string) $request->query('q', '')),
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
                'in_use' => 0,
                'idle' => 0,
                'users' => 0,
            ],
            'meta' => [
                'available' => $available,
            ],
        ];
    }

    private function hasRolesTable(): bool
    {
        return Schema::hasTable('roles');
    }

    private function hasUsersTable(): bool
    {
        return Schema::hasTable('users');
    }

    private function hasBranchesTable(): bool
    {
        return $this->hasUsersTable()
            && Schema::hasTable('sucursales')
            && Schema::hasColumn('users', 'sucursal_id')
            && Schema::hasColumn('sucursales', 'id');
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

    private function roleDescriptionColumn(): ?string
    {
        if (! $this->hasRolesTable()) {
            return null;
        }

        if (Schema::hasColumn('roles', 'descripcion')) {
            return 'descripcion';
        }

        if (Schema::hasColumn('roles', 'description')) {
            return 'description';
        }

        return null;
    }

    private function rolePivotColumn(): ?string
    {
        if (! Schema::hasTable('user_roles')) {
            return null;
        }

        if (Schema::hasColumn('user_roles', 'role_id')) {
            return 'role_id';
        }

        if (Schema::hasColumn('user_roles', 'rol_id')) {
            return 'rol_id';
        }

        return null;
    }

    private function isSystemRole(string $roleCode): bool
    {
        return in_array(Str::lower(trim($roleCode)), ['admin', 'supervisor', 'cajero', 'cajera', 'delivery'], true);
    }

    private function displayRoleName(string $rawName): string
    {
        $label = $this->userAccess->labelForRole($rawName);

        if ($label !== '') {
            return $label;
        }

        $normalized = trim($rawName);

        return $normalized !== '' ? Str::headline($normalized) : 'Rol';
    }

    /**
     * @return array<string, mixed>
     */
    private function roleScope(string $roleCode): array
    {
        $normalized = Str::lower(trim($roleCode));

        return match ($normalized) {
            'admin' => [
                'summary' => 'Acceso administrativo total',
                'note' => 'Alcance inferido desde las reglas actuales del sistema y los modulos visibles para administracion.',
                'items' => [
                    ['title' => 'Paneles principales', 'value' => 'Dashboard, seguridad, clientes, inventario y reportes.'],
                    ['title' => 'Operacion comercial', 'value' => 'POS, cobros, documentos y ajustes operativos.'],
                    ['title' => 'Canales adicionales', 'value' => 'Delivery, tienda y configuracion avanzada.'],
                ],
            ],
            'supervisor' => [
                'summary' => 'Acceso administrativo operativo',
                'note' => 'Alcance inferido desde las reglas actuales para roles de supervision.',
                'items' => [
                    ['title' => 'Supervision', 'value' => 'Dashboard, seguridad operativa, inventario y clientes.'],
                    ['title' => 'Operacion', 'value' => 'POS, cobros, delivery y revision de intentos de acceso.'],
                    ['title' => 'Cobertura', 'value' => 'Reportes y monitoreo del flujo comercial.'],
                ],
            ],
            'cajero', 'cajera' => [
                'summary' => 'Operacion POS',
                'note' => 'Alcance inferido desde las reglas actuales para caja y punto de venta.',
                'items' => [
                    ['title' => 'Ventas', 'value' => 'Panel POS y operaciones directas de cobro.'],
                    ['title' => 'Consulta', 'value' => 'Busqueda operativa de clientes y productos.'],
                    ['title' => 'Restriccion', 'value' => 'Sin acceso administrativo integral por defecto.'],
                ],
            ],
            'delivery' => [
                'summary' => 'Operacion delivery',
                'note' => 'Alcance inferido desde las reglas actuales para reparto y seguimiento.',
                'items' => [
                    ['title' => 'Panel delivery', 'value' => 'Gestion de pedidos y estados de entrega.'],
                    ['title' => 'Cobertura', 'value' => 'Acceso enfocado en despacho y movilidad.'],
                    ['title' => 'Restriccion', 'value' => 'Sin acceso administrativo completo por defecto.'],
                ],
            ],
            default => [
                'summary' => 'Rol personalizado',
                'note' => 'No existe una regla operativa explicita para este nombre de rol. Revisa middleware, menus y flujos que dependan de el.',
                'items' => [
                    ['title' => 'Deteccion', 'value' => 'El sistema no encontro una regla fija asociada a este rol.'],
                    ['title' => 'Recomendacion', 'value' => 'Valida menus, controladores y middlewares que lo usen.'],
                    ['title' => 'Cobertura', 'value' => 'Puede ser un rol operativo interno o aun no cableado.'],
                ],
            ],
        };
    }

    private function displayUserName(object $row): string
    {
        $firstName = trim((string) ($row->first_name ?? ''));
        $lastName = trim((string) ($row->last_name ?? ''));
        $fullName = trim($firstName . ' ' . $lastName);

        if ($fullName !== '') {
            return $fullName;
        }

        $username = trim((string) ($row->username ?? ''));
        if ($username !== '') {
            return $username;
        }

        return trim((string) ($row->email ?? ''));
    }

    private function displayAuditActor(object $row): string
    {
        $firstName = trim((string) ($row->actor_first_name ?? ''));
        $lastName = trim((string) ($row->actor_last_name ?? ''));
        $fullName = trim($firstName . ' ' . $lastName);

        if ($fullName !== '') {
            return $fullName;
        }

        $username = trim((string) ($row->actor_username ?? ''));

        return $username !== '' ? '@' . $username : 'Sistema';
    }

    private function branchLabel(object $row): string
    {
        $code = trim((string) ($row->sucursal_codigo ?? ''));
        $name = trim((string) ($row->sucursal_nombre ?? ''));

        if ($code !== '' && $name !== '') {
            return $code . ' · ' . $name;
        }

        if ($name !== '') {
            return $name;
        }

        if ($code !== '') {
            return $code;
        }

        return 'Sin sucursal';
    }

    private function normalizeUserStatus(string $status): string
    {
        $normalized = Str::lower(trim($status));

        return in_array($normalized, ['active', 'inactive', 'locked'], true) ? $normalized : 'active';
    }

    private function userStatusLabel(string $status): string
    {
        return match ($status) {
            'locked' => 'Bloqueado',
            'inactive' => 'Inactivo',
            default => 'Activo',
        };
    }

    private function userStatusBadge(string $status): string
    {
        return match ($status) {
            'locked' => 'is-danger',
            'inactive' => 'is-warning',
            default => 'is-success',
        };
    }

    private function initialForRole(string $displayName, string $fallback): string
    {
        $source = trim($displayName) !== '' ? trim($displayName) : trim($fallback);
        $source = Str::upper($source);

        return $source !== '' ? Str::substr($source, 0, 1) : 'R';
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
