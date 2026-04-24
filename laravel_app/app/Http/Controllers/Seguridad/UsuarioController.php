<?php

namespace App\Http\Controllers\Seguridad;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    private const DEFAULT_LOCK_MINUTES = 15;

    public function index(): View
    {
        return view('seguridad.usuarios.index');
    }

    public function list(Request $request): JsonResponse
    {
        if (! Schema::hasTable('users')) {
            return response()->json($this->emptyListPayload($request, false));
        }

        $perPage = max(5, min(30, (int) $request->integer('per_page', 12)));
        $search = trim((string) $request->query('q', ''));
        $status = $this->normalizeStatusFilter((string) $request->query('status', ''));
        $roleId = max(0, (int) $request->integer('role_id'));
        $branchId = max(0, (int) $request->integer('sucursal_id'));

        $hasSucursales = Schema::hasTable('sucursales')
            && Schema::hasColumn('users', 'sucursal_id')
            && Schema::hasColumn('sucursales', 'id');

        $query = DB::table('users as u');
        if ($hasSucursales) {
            $query->leftJoin('sucursales as s', 's.id', '=', 'u.sucursal_id');
        }

        $select = [
            'u.id',
            'u.username',
            'u.email',
            'u.first_name',
            'u.last_name',
            'u.status',
            'u.failed_attempts',
            'u.locked_until',
            'u.last_login',
            'u.created_at',
            'u.updated_at',
        ];
        if (Schema::hasColumn('users', 'sucursal_id')) {
            $select[] = 'u.sucursal_id';
        }
        if ($hasSucursales) {
            $select[] = 's.codigo as sucursal_codigo';
            $select[] = 's.nombre as sucursal_nombre';
            $select[] = 's.activo as sucursal_activo';
        }
        $query->select($select);

        if ($search !== '') {
            $query->where(function ($builder) use ($search, $hasSucursales): void {
                $builder
                    ->where('u.username', 'like', "%{$search}%")
                    ->orWhere('u.email', 'like', "%{$search}%")
                    ->orWhere('u.first_name', 'like', "%{$search}%")
                    ->orWhere('u.last_name', 'like', "%{$search}%");

                if ($hasSucursales) {
                    $builder
                        ->orWhere('s.codigo', 'like', "%{$search}%")
                        ->orWhere('s.nombre', 'like', "%{$search}%");
                }
            });
        }

        if ($status !== '') {
            $query->where('u.status', '=', $status);
        }

        if ($branchId > 0 && Schema::hasColumn('users', 'sucursal_id')) {
            $query->where('u.sucursal_id', '=', $branchId);
        }

        if ($roleId > 0 && $this->hasRoleTables()) {
            $roleColumn = $this->rolePivotColumn();
            $query->whereExists(function ($subquery) use ($roleId, $roleColumn): void {
                $subquery
                    ->selectRaw('1')
                    ->from('user_roles as ur_filter')
                    ->whereColumn('ur_filter.user_id', 'u.id')
                    ->where('ur_filter.' . $roleColumn, '=', $roleId);
            });
        }

        $paginator = $query
            ->orderByDesc('u.id')
            ->paginate($perPage)
            ->withQueryString();

        $items = collect($paginator->items());
        $userIds = $items
            ->map(static fn (object $row): int => (int) $row->id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->values()
            ->all();
        $rolesByUser = $this->rolesByUsers($userIds);

        $rows = $items->map(function (object $row) use ($rolesByUser): array {
            $userId = (int) $row->id;
            $relationsCount = $this->countUserRelations($userId, true);
            $status = $this->normalizeStatus((string) ($row->status ?? 'inactive'));

            return [
                'id' => $userId,
                'username' => trim((string) ($row->username ?? '')),
                'email' => trim((string) ($row->email ?? '')),
                'first_name' => trim((string) ($row->first_name ?? '')),
                'last_name' => trim((string) ($row->last_name ?? '')),
                'nombre' => $this->displayName($row),
                'inicial' => $this->initialForUser($row),
                'sucursal_id' => isset($row->sucursal_id) && $row->sucursal_id !== null ? (int) $row->sucursal_id : null,
                'sucursal_label' => $this->branchLabel($row),
                'sucursal_activo' => isset($row->sucursal_activo) ? (bool) $row->sucursal_activo : null,
                'status' => $status,
                'estado' => $this->statusLabel($status),
                'estado_badge' => $this->statusBadge($status),
                'failed_attempts' => (int) ($row->failed_attempts ?? 0),
                'locked_until' => $row->locked_until !== null ? (string) $row->locked_until : null,
                'locked_until_label' => $this->formatDateTime($row->locked_until ?? null),
                'last_login' => $row->last_login !== null ? (string) $row->last_login : null,
                'last_login_label' => $this->formatDateTime($row->last_login ?? null) ?? 'Sin acceso',
                'created_at_label' => $this->formatDateTime($row->created_at ?? null),
                'updated_at_label' => $this->formatDateTime($row->updated_at ?? null),
                'roles' => $rolesByUser[$userId] ?? [],
                'roles_label' => $this->rolesLabel($rolesByUser[$userId] ?? []),
                'relations_count' => $relationsCount,
                'can_delete' => $relationsCount === 0,
                'can_deactivate' => $status !== 'inactive',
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
                'status' => $status,
                'role_id' => $roleId > 0 ? $roleId : null,
                'sucursal_id' => $branchId > 0 ? $branchId : null,
            ],
            'summary' => $this->summary(),
            'meta' => [
                'available' => true,
            ],
        ]);
    }

    public function options(): JsonResponse
    {
        return response()->json([
            'roles' => $this->roleOptions(),
            'sucursales' => $this->branchOptions(),
            'statuses' => [
                ['value' => 'active', 'label' => 'Activo'],
                ['value' => 'inactive', 'label' => 'Inactivo'],
                ['value' => 'locked', 'label' => 'Bloqueado'],
            ],
        ]);
    }

    public function show(User $usuario): JsonResponse
    {
        $userId = (int) $usuario->id;
        $rolesByUser = $this->rolesByUsers([$userId]);

        return response()->json([
            'ok' => true,
            'data' => array_merge(
                $this->snapshotUser($userId) ?? [],
                [
                    'roles' => $rolesByUser[$userId] ?? [],
                    'roles_label' => $this->rolesLabel($rolesByUser[$userId] ?? []),
                    'relations' => $this->resolveUserRelations($userId),
                    'sessions' => $this->recentSessions($userId),
                    'login_attempts' => $this->recentLoginAttempts($userId),
                    'audit' => $this->recentAudit($userId),
                    'equipos' => $this->assignedDevices($userId),
                    'delivery_profile' => $this->deliveryProfile($userId),
                ]
            ),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $payload = $this->validatePayload($request);

        try {
            DB::beginTransaction();

            $userId = (int) DB::table('users')->insertGetId([
                'username' => $payload['username'],
                'email' => $payload['email'],
                'password_hash' => Hash::make($payload['password']),
                'first_name' => $payload['first_name'],
                'last_name' => $payload['last_name'],
                'sucursal_id' => $payload['sucursal_id'],
                'status' => $payload['status'],
                'failed_attempts' => 0,
                'locked_until' => $this->lockedUntilForStatus($payload['status'], $payload['lock_minutes']),
                'remember_token' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->syncRoles($userId, $payload['roles']);
            $after = $this->snapshotUser($userId);
            $this->writeAudit($request, 'insert', $userId, null, $after, 'Creacion de usuario.');

            DB::commit();
        } catch (QueryException $exception) {
            DB::rollBack();

            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo crear el usuario.'),
            ], 409);
        } catch (\Throwable $exception) {
            DB::rollBack();

            if ($exception instanceof ValidationException) {
                throw $exception;
            }

            return response()->json([
                'ok' => false,
                'message' => 'No se pudo crear el usuario en este momento.',
            ], 500);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Usuario registrado correctamente.',
            'data' => ['id' => $userId],
        ], 201);
    }

    public function update(Request $request, User $usuario): JsonResponse
    {
        $userId = (int) $usuario->id;
        $before = $this->snapshotUser($userId);
        $payload = $this->validatePayload($request, $usuario);

        if ($this->wouldLeaveWithoutActiveAdmin($userId, $payload['roles'], $payload['status'])) {
            return response()->json([
                'ok' => false,
                'message' => 'No se puede dejar el sistema sin un administrador activo.',
            ], 409);
        }

        try {
            DB::beginTransaction();

            $update = [
                'username' => $payload['username'],
                'email' => $payload['email'],
                'first_name' => $payload['first_name'],
                'last_name' => $payload['last_name'],
                'sucursal_id' => $payload['sucursal_id'],
                'status' => $payload['status'],
                'locked_until' => $this->lockedUntilForStatus($payload['status'], $payload['lock_minutes']),
                'updated_at' => now(),
            ];
            if ($payload['status'] === 'active') {
                $update['failed_attempts'] = 0;
            }
            if ($payload['password'] !== null) {
                $update['password_hash'] = Hash::make($payload['password']);
                $update['remember_token'] = null;
            }

            DB::table('users')->where('id', '=', $userId)->update($update);
            $this->syncRoles($userId, $payload['roles']);

            if ($payload['status'] !== 'active') {
                $this->clearSessions($userId);
            }

            $this->writeAudit(
                $request,
                'update',
                $userId,
                $before,
                $this->snapshotUser($userId),
                'Actualizacion de usuario.'
            );

            DB::commit();
        } catch (QueryException $exception) {
            DB::rollBack();

            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo actualizar el usuario.'),
            ], 409);
        } catch (\Throwable $exception) {
            DB::rollBack();

            if ($exception instanceof ValidationException) {
                throw $exception;
            }

            return response()->json([
                'ok' => false,
                'message' => 'No se pudo actualizar el usuario en este momento.',
            ], 500);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Usuario actualizado correctamente.',
        ]);
    }

    public function activate(Request $request, User $usuario): JsonResponse
    {
        return $this->setUserState($request, $usuario, 'active');
    }

    public function deactivate(Request $request, User $usuario): JsonResponse
    {
        return $this->setUserState($request, $usuario, 'inactive');
    }

    public function lock(Request $request, User $usuario): JsonResponse
    {
        return $this->setUserState($request, $usuario, 'locked');
    }

    public function unlock(Request $request, User $usuario): JsonResponse
    {
        return $this->setUserState($request, $usuario, 'active', 'Usuario desbloqueado correctamente.');
    }

    public function destroy(Request $request, User $usuario): JsonResponse
    {
        $confirmation = trim((string) $request->input('confirmation', ''));
        if ($confirmation !== 'CONFIRMAR') {
            return response()->json([
                'ok' => false,
                'message' => 'Para eliminar este usuario debes escribir CONFIRMAR en mayuscula.',
                'errors' => [
                    'confirmation' => ['Debes escribir CONFIRMAR exactamente para eliminar el usuario.'],
                ],
            ], 422);
        }

        $userId = (int) $usuario->id;
        if ($this->isCurrentUser($request, $userId)) {
            return response()->json([
                'ok' => false,
                'message' => 'No puedes eliminar tu propio usuario desde esta vista.',
            ], 409);
        }

        if ($this->wouldLeaveWithoutActiveAdmin($userId, [], 'inactive')) {
            return response()->json([
                'ok' => false,
                'message' => 'No se puede eliminar el ultimo administrador activo.',
            ], 409);
        }

        $before = $this->snapshotUser($userId);
        $blockingRelations = $this->resolveUserRelations($userId, true);
        if ($blockingRelations !== []) {
            return response()->json([
                'ok' => false,
                'message' => 'No se puede eliminar porque el usuario tiene relaciones activas o historicas que afectarian la integridad de los datos.',
                'relations' => $blockingRelations,
                'can_deactivate' => $this->normalizeStatus((string) $usuario->status) !== 'inactive',
            ], 409);
        }

        try {
            DB::beginTransaction();

            $this->recordDeletedSnapshot($request, $userId, $before);
            $this->deleteEphemeralRelations($userId);
            DB::table('users')->where('id', '=', $userId)->delete();
            $this->writeAudit($request, 'delete', $userId, $before, null, 'Eliminacion de usuario.');

            DB::commit();
        } catch (QueryException $exception) {
            DB::rollBack();

            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo eliminar el usuario.'),
                'can_deactivate' => $this->normalizeStatus((string) $usuario->status) !== 'inactive',
            ], 409);
        } catch (\Throwable) {
            DB::rollBack();

            return response()->json([
                'ok' => false,
                'message' => 'No se pudo eliminar el usuario en este momento.',
            ], 500);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Usuario eliminado correctamente.',
        ]);
    }

    private function setUserState(Request $request, User $usuario, string $status, ?string $successMessage = null): JsonResponse
    {
        $userId = (int) $usuario->id;
        $status = $this->normalizeStatus($status);

        if (in_array($status, ['inactive', 'locked'], true) && $this->isCurrentUser($request, $userId)) {
            return response()->json([
                'ok' => false,
                'message' => $status === 'locked'
                    ? 'No puedes bloquear tu propio usuario desde esta vista.'
                    : 'No puedes desactivar tu propio usuario desde esta vista.',
            ], 409);
        }

        $roles = $this->rolesByUsers([$userId])[$userId] ?? [];
        $roleIds = collect($roles)->map(static fn (array $role): int => (int) $role['id'])->all();
        if ($this->wouldLeaveWithoutActiveAdmin($userId, $roleIds, $status)) {
            return response()->json([
                'ok' => false,
                'message' => 'No se puede dejar el sistema sin un administrador activo.',
            ], 409);
        }

        $before = $this->snapshotUser($userId);

        try {
            DB::beginTransaction();

            DB::table('users')->where('id', '=', $userId)->update([
                'status' => $status,
                'failed_attempts' => $status === 'active' ? 0 : (int) ($usuario->failed_attempts ?? 0),
                'locked_until' => $this->lockedUntilForStatus($status, self::DEFAULT_LOCK_MINUTES),
                'updated_at' => now(),
            ]);

            if ($status !== 'active') {
                $this->clearSessions($userId);
            }

            $this->writeAudit(
                $request,
                'update',
                $userId,
                $before,
                $this->snapshotUser($userId),
                'Cambio de estado de usuario.'
            );

            DB::commit();
        } catch (\Throwable) {
            DB::rollBack();

            return response()->json([
                'ok' => false,
                'message' => 'No se pudo cambiar el estado del usuario.',
            ], 500);
        }

        return response()->json([
            'ok' => true,
            'message' => $successMessage ?? match ($status) {
                'active' => 'Usuario activado correctamente.',
                'locked' => 'Usuario bloqueado correctamente.',
                default => 'Usuario desactivado correctamente.',
            },
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request, ?User $current = null): array
    {
        $userId = $current ? (int) $current->id : null;
        $rolesExistRule = $this->hasRoleTables()
            ? Rule::exists('roles', 'id')
            : 'integer';
        $branchRule = Schema::hasTable('sucursales') && Schema::hasColumn('users', 'sucursal_id')
            ? Rule::exists('sucursales', 'id')
            : 'integer';

        $rules = [
            'username' => [
                'required',
                'string',
                'max:100',
                'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($userId),
            ],
            'email' => [
                'required',
                'string',
                'max:150',
                'email:rfc',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'first_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['nullable', 'string', 'max:80'],
            'sucursal_id' => ['nullable', 'integer', $branchRule],
            'status' => ['required', 'string', Rule::in(['active', 'inactive', 'locked'])],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', $rolesExistRule],
            'lock_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'password' => [
                $current === null ? 'required' : 'nullable',
                'string',
                'min:8',
                'max:120',
                'confirmed',
            ],
        ];

        $messages = [
            'username.required' => 'El usuario es obligatorio.',
            'username.regex' => 'Usa solo letras, numeros, punto, guion o guion bajo.',
            'username.unique' => 'Ya existe un usuario con ese identificador.',
            'email.required' => 'El correo electronico es obligatorio.',
            'email.email' => 'El correo electronico no es valido.',
            'email.unique' => 'Ya existe un usuario con ese correo.',
            'roles.required' => 'Selecciona al menos un rol.',
            'roles.min' => 'Selecciona al menos un rol.',
            'roles.*.exists' => 'Uno de los roles seleccionados no existe.',
            'sucursal_id.exists' => 'La sucursal seleccionada no existe.',
            'password.required' => 'La clave es obligatoria.',
            'password.min' => 'La clave debe tener al menos 8 caracteres.',
            'password.confirmed' => 'La confirmacion de clave no coincide.',
        ];

        $validated = $request->validate($rules, $messages);
        $roles = collect($validated['roles'] ?? [])
            ->map(static fn ($role): int => (int) $role)
            ->filter(static fn (int $role): bool => $role > 0)
            ->unique()
            ->values()
            ->all();

        if ($roles === []) {
            throw ValidationException::withMessages([
                'roles' => ['Selecciona al menos un rol.'],
            ]);
        }

        $password = array_key_exists('password', $validated)
            ? trim((string) ($validated['password'] ?? ''))
            : '';

        return [
            'username' => Str::lower(trim((string) ($validated['username'] ?? ''))),
            'email' => Str::lower(trim((string) ($validated['email'] ?? ''))),
            'first_name' => $this->nullableTrim($validated['first_name'] ?? null),
            'last_name' => $this->nullableTrim($validated['last_name'] ?? null),
            'sucursal_id' => isset($validated['sucursal_id']) && (int) $validated['sucursal_id'] > 0
                ? (int) $validated['sucursal_id']
                : null,
            'status' => $this->normalizeStatus((string) ($validated['status'] ?? 'inactive')),
            'roles' => $roles,
            'lock_minutes' => isset($validated['lock_minutes']) ? (int) $validated['lock_minutes'] : self::DEFAULT_LOCK_MINUTES,
            'password' => $password !== '' ? $password : null,
        ];
    }

    private function nullableTrim(mixed $value): ?string
    {
        $text = trim((string) ($value ?? ''));
        return $text !== '' ? $text : null;
    }

    private function lockedUntilForStatus(string $status, ?int $lockMinutes): ?\DateTimeInterface
    {
        if ($status !== 'locked') {
            return null;
        }

        return now()->addMinutes(max(1, (int) ($lockMinutes ?: self::DEFAULT_LOCK_MINUTES)));
    }

    private function hasRoleTables(): bool
    {
        return Schema::hasTable('roles')
            && Schema::hasTable('user_roles')
            && Schema::hasColumn('user_roles', 'user_id')
            && $this->rolePivotColumn() !== null
            && $this->roleNameColumn() !== null;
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

    private function roleNameColumn(): ?string
    {
        if (! Schema::hasTable('roles')) {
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

    /**
     * @param  array<int, int>  $userIds
     * @return array<int, array<int, array{id:int,nombre:string,descripcion:?string,label:string}>>
     */
    private function rolesByUsers(array $userIds): array
    {
        $ids = collect($userIds)
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($ids === [] || ! $this->hasRoleTables()) {
            return [];
        }

        $roleColumn = $this->rolePivotColumn();
        $roleNameColumn = $this->roleNameColumn();
        $select = [
            'ur.user_id',
            'r.id',
            'r.' . $roleNameColumn . ' as role_name',
        ];
        if (Schema::hasColumn('roles', 'descripcion')) {
            $select[] = 'r.descripcion';
        }

        $rows = DB::table('user_roles as ur')
            ->join('roles as r', 'r.id', '=', 'ur.' . $roleColumn)
            ->whereIn('ur.user_id', $ids)
            ->orderBy('r.' . $roleNameColumn)
            ->get($select);

        $result = [];
        foreach ($rows as $row) {
            $userId = (int) $row->user_id;
            $name = trim((string) ($row->role_name ?? ''));
            $result[$userId][] = [
                'id' => (int) $row->id,
                'nombre' => $name,
                'descripcion' => isset($row->descripcion) ? $this->nullableTrim($row->descripcion) : null,
                'label' => Str::headline($name),
            ];
        }

        return $result;
    }

    /**
     * @return array<int, array{id:int,nombre:string,descripcion:?string,label:string}>
     */
    private function roleOptions(): array
    {
        if (! Schema::hasTable('roles') || $this->roleNameColumn() === null) {
            return [];
        }

        $nameColumn = $this->roleNameColumn();
        $select = ['id', $nameColumn . ' as nombre'];
        if (Schema::hasColumn('roles', 'descripcion')) {
            $select[] = 'descripcion';
        }

        return DB::table('roles')
            ->orderBy($nameColumn)
            ->get($select)
            ->map(static function (object $row): array {
                $name = trim((string) ($row->nombre ?? ''));
                return [
                    'id' => (int) $row->id,
                    'nombre' => $name,
                    'descripcion' => isset($row->descripcion) ? trim((string) $row->descripcion) : null,
                    'label' => Str::headline($name),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{id:int,codigo:?string,nombre:string,activo:?bool,label:string}>
     */
    private function branchOptions(): array
    {
        if (! Schema::hasTable('sucursales')) {
            return [];
        }

        $select = ['id', 'nombre'];
        if (Schema::hasColumn('sucursales', 'codigo')) {
            $select[] = 'codigo';
        }
        if (Schema::hasColumn('sucursales', 'activo')) {
            $select[] = 'activo';
        }

        return DB::table('sucursales')
            ->orderBy('nombre')
            ->get($select)
            ->map(static function (object $row): array {
                $code = isset($row->codigo) ? trim((string) $row->codigo) : '';
                $name = trim((string) ($row->nombre ?? ''));
                $label = trim(($code !== '' ? $code . ' - ' : '') . $name);

                return [
                    'id' => (int) $row->id,
                    'codigo' => $code !== '' ? $code : null,
                    'nombre' => $name,
                    'activo' => isset($row->activo) ? (bool) $row->activo : null,
                    'label' => $label !== '' ? $label : 'Sucursal #' . (int) $row->id,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(): array
    {
        if (! Schema::hasTable('users')) {
            return [
                'total' => 0,
                'active' => 0,
                'inactive' => 0,
                'locked' => 0,
                'admins_active' => 0,
                'sessions_active' => 0,
            ];
        }

        return [
            'total' => (int) DB::table('users')->count('id'),
            'active' => (int) DB::table('users')->where('status', '=', 'active')->count('id'),
            'inactive' => (int) DB::table('users')->where('status', '=', 'inactive')->count('id'),
            'locked' => (int) DB::table('users')->where('status', '=', 'locked')->count('id'),
            'admins_active' => $this->countActiveAdmins(),
            'sessions_active' => Schema::hasTable('sessions') && Schema::hasColumn('sessions', 'user_id')
                ? (int) DB::table('sessions')->whereNotNull('user_id')->count('id')
                : 0,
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
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => max(5, min(30, (int) $request->integer('per_page', 12))),
                'total' => 0,
            ],
            'filters' => [
                'q' => trim((string) $request->query('q', '')),
                'status' => $this->normalizeStatusFilter((string) $request->query('status', '')),
                'role_id' => null,
                'sucursal_id' => null,
            ],
            'summary' => $this->summary(),
            'meta' => [
                'available' => $available,
            ],
        ];
    }

    private function syncRoles(int $userId, array $roleIds): void
    {
        if (! $this->hasRoleTables()) {
            return;
        }

        $roleColumn = $this->rolePivotColumn();
        DB::table('user_roles')->where('user_id', '=', $userId)->delete();

        $rows = collect($roleIds)
            ->map(static fn ($roleId): int => (int) $roleId)
            ->filter(static fn (int $roleId): bool => $roleId > 0)
            ->unique()
            ->map(static fn (int $roleId): array => [
                'user_id' => $userId,
                $roleColumn => $roleId,
                'assigned_at' => now(),
            ])
            ->values()
            ->all();

        if ($rows !== []) {
            DB::table('user_roles')->insert($rows);
        }
    }

    private function clearSessions(int $userId): void
    {
        if (Schema::hasTable('sessions') && Schema::hasColumn('sessions', 'user_id')) {
            DB::table('sessions')->where('user_id', '=', $userId)->delete();
        }
    }

    private function deleteEphemeralRelations(int $userId): void
    {
        foreach ($this->relationDefinitions(false) as $definition) {
            if (($definition['critical'] ?? true) === true) {
                continue;
            }
            $table = (string) $definition['table'];
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ((array) $definition['columns'] as $column) {
                if (! Schema::hasColumn($table, $column)) {
                    continue;
                }
                DB::table($table)->where($column, '=', $userId)->delete();
            }
        }
    }

    private function countUserRelations(int $userId, bool $criticalOnly = false): int
    {
        return collect($this->resolveUserRelations($userId, $criticalOnly))
            ->sum(static fn (array $relation): int => (int) ($relation['count'] ?? 0));
    }

    /**
     * @return array<int, array{table:string,label:string,count:int,critical:bool}>
     */
    private function resolveUserRelations(int $userId, bool $criticalOnly = false): array
    {
        $relations = [];
        foreach ($this->relationDefinitions($criticalOnly) as $definition) {
            $table = (string) $definition['table'];
            $columns = (array) $definition['columns'];
            if (! Schema::hasTable($table)) {
                continue;
            }

            $availableColumns = array_values(array_filter(
                $columns,
                static fn (string $column): bool => Schema::hasColumn($table, $column)
            ));
            if ($availableColumns === []) {
                continue;
            }

            $count = (int) DB::table($table)
                ->where(function ($query) use ($availableColumns, $userId): void {
                    foreach ($availableColumns as $index => $column) {
                        if ($index === 0) {
                            $query->where($column, '=', $userId);
                        } else {
                            $query->orWhere($column, '=', $userId);
                        }
                    }
                })
                ->count();

            if ($count <= 0) {
                continue;
            }

            $relations[] = [
                'table' => $table,
                'label' => (string) $definition['label'],
                'count' => $count,
                'critical' => (bool) ($definition['critical'] ?? true),
            ];
        }

        return $relations;
    }

    /**
     * @return array<int, array{table:string,columns:array<int,string>,label:string,critical:bool}>
     */
    private function relationDefinitions(bool $criticalOnly = false): array
    {
        $definitions = [
            ['table' => 'ventas', 'columns' => ['usuario_id'], 'label' => 'Ventas registradas', 'critical' => true],
            ['table' => 'ventas_credito_abonos', 'columns' => ['usuario_id'], 'label' => 'Abonos a credito', 'critical' => true],
            ['table' => 'notas_credito_debito', 'columns' => ['user_id'], 'label' => 'Notas fiscales', 'critical' => true],
            ['table' => 'inventario_movimientos', 'columns' => ['usuario_id'], 'label' => 'Movimientos de inventario', 'critical' => true],
            ['table' => 'transferencias', 'columns' => ['usuario_id'], 'label' => 'Transferencias de inventario', 'critical' => true],
            ['table' => 'stock_reservas', 'columns' => ['usuario_id'], 'label' => 'Reservas de stock', 'critical' => true],
            ['table' => 'venta_bloqueos', 'columns' => ['usuario_id'], 'label' => 'Bloqueos de venta', 'critical' => true],
            ['table' => 'biopago_transacciones', 'columns' => ['usuario_id'], 'label' => 'Transacciones BioPago', 'critical' => true],
            ['table' => 'cuentas_financieras_movimientos', 'columns' => ['user_id'], 'label' => 'Movimientos financieros', 'critical' => true],
            ['table' => 'delivery_perfiles', 'columns' => ['user_id'], 'label' => 'Perfil delivery', 'critical' => true],
            ['table' => 'pos_equipos', 'columns' => ['owner_user_id'], 'label' => 'Equipos POS asignados', 'critical' => true],
            ['table' => 'pos_equipo_rt_sesiones', 'columns' => ['owner_user_id'], 'label' => 'Sesiones POS en tiempo real', 'critical' => true],
            ['table' => 'pos_admin_requests', 'columns' => ['requester_user_id', 'approved_by_user_id', 'rejected_by_user_id'], 'label' => 'Solicitudes administrativas POS', 'critical' => true],
            ['table' => 'lector_remoto_sesiones', 'columns' => ['creado_por_usuario_id', 'lector_usuario_id'], 'label' => 'Sesiones de lector remoto', 'critical' => true],
            ['table' => 'lector_remoto_eventos', 'columns' => ['lector_usuario_id'], 'label' => 'Eventos de lector remoto', 'critical' => true],
            ['table' => 'audit_log', 'columns' => ['usuario_id'], 'label' => 'Auditoria registrada', 'critical' => true],
            ['table' => 'registros_eliminados', 'columns' => ['eliminado_por_user_id', 'autorizado_por_user_id'], 'label' => 'Registros eliminados auditados', 'critical' => true],
            ['table' => 'user_roles', 'columns' => ['user_id'], 'label' => 'Roles asignados', 'critical' => false],
            ['table' => 'sessions', 'columns' => ['user_id'], 'label' => 'Sesiones activas', 'critical' => false],
            ['table' => 'login_throttle', 'columns' => ['user_id'], 'label' => 'Intentos de acceso', 'critical' => false],
        ];

        return $criticalOnly
            ? array_values(array_filter($definitions, static fn (array $item): bool => (bool) $item['critical']))
            : $definitions;
    }

    private function wouldLeaveWithoutActiveAdmin(int $targetUserId, array $targetRoleIds, string $targetStatus): bool
    {
        $otherAdmins = $this->countActiveAdmins($targetUserId);
        if ($otherAdmins > 0) {
            return false;
        }

        $targetIsActiveAdmin = $targetStatus === 'active' && $this->roleIdsContainAdmin($targetRoleIds);
        return ! $targetIsActiveAdmin;
    }

    private function countActiveAdmins(?int $excludeUserId = null): int
    {
        if (! $this->hasRoleTables()) {
            return 0;
        }

        $roleColumn = $this->rolePivotColumn();
        $nameColumn = $this->roleNameColumn();

        $query = DB::table('users as u')
            ->join('user_roles as ur', 'ur.user_id', '=', 'u.id')
            ->join('roles as r', 'r.id', '=', 'ur.' . $roleColumn)
            ->where('u.status', '=', 'active')
            ->whereRaw('LOWER(TRIM(r.' . $nameColumn . ')) = ?', ['admin'])
            ->distinct();

        if ($excludeUserId !== null && $excludeUserId > 0) {
            $query->where('u.id', '<>', $excludeUserId);
        }

        return (int) $query->count('u.id');
    }

    private function roleIdsContainAdmin(array $roleIds): bool
    {
        $ids = collect($roleIds)
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();
        if ($ids === [] || ! Schema::hasTable('roles') || $this->roleNameColumn() === null) {
            return false;
        }

        return DB::table('roles')
            ->whereIn('id', $ids)
            ->whereRaw('LOWER(TRIM(' . $this->roleNameColumn() . ')) = ?', ['admin'])
            ->exists();
    }

    private function isCurrentUser(Request $request, int $userId): bool
    {
        $current = $request->user();
        return $current !== null && (int) $current->id === $userId;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function snapshotUser(int $userId): ?array
    {
        if (! Schema::hasTable('users')) {
            return null;
        }

        $query = DB::table('users as u');
        $hasSucursales = Schema::hasTable('sucursales')
            && Schema::hasColumn('users', 'sucursal_id')
            && Schema::hasColumn('sucursales', 'id');
        if ($hasSucursales) {
            $query->leftJoin('sucursales as s', 's.id', '=', 'u.sucursal_id');
        }

        $select = [
            'u.id',
            'u.username',
            'u.email',
            'u.first_name',
            'u.last_name',
            'u.status',
            'u.failed_attempts',
            'u.locked_until',
            'u.last_login',
            'u.created_at',
            'u.updated_at',
        ];
        if (Schema::hasColumn('users', 'sucursal_id')) {
            $select[] = 'u.sucursal_id';
        }
        if ($hasSucursales) {
            $select[] = 's.codigo as sucursal_codigo';
            $select[] = 's.nombre as sucursal_nombre';
            $select[] = 's.activo as sucursal_activo';
        }

        $row = $query
            ->where('u.id', '=', $userId)
            ->first($select);

        if ($row === null) {
            return null;
        }

        $status = $this->normalizeStatus((string) ($row->status ?? 'inactive'));

        return [
            'id' => (int) $row->id,
            'username' => trim((string) ($row->username ?? '')),
            'email' => trim((string) ($row->email ?? '')),
            'first_name' => trim((string) ($row->first_name ?? '')),
            'last_name' => trim((string) ($row->last_name ?? '')),
            'nombre' => $this->displayName($row),
            'inicial' => $this->initialForUser($row),
            'sucursal_id' => isset($row->sucursal_id) && $row->sucursal_id !== null ? (int) $row->sucursal_id : null,
            'sucursal_label' => $this->branchLabel($row),
            'sucursal_activo' => isset($row->sucursal_activo) ? (bool) $row->sucursal_activo : null,
            'status' => $status,
            'estado' => $this->statusLabel($status),
            'estado_badge' => $this->statusBadge($status),
            'failed_attempts' => (int) ($row->failed_attempts ?? 0),
            'locked_until' => $row->locked_until !== null ? (string) $row->locked_until : null,
            'locked_until_label' => $this->formatDateTime($row->locked_until ?? null),
            'last_login' => $row->last_login !== null ? (string) $row->last_login : null,
            'last_login_label' => $this->formatDateTime($row->last_login ?? null) ?? 'Sin acceso',
            'created_at_label' => $this->formatDateTime($row->created_at ?? null),
            'updated_at_label' => $this->formatDateTime($row->updated_at ?? null),
            'relations_count' => $this->countUserRelations($userId, true),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function recentSessions(int $userId): array
    {
        if (! Schema::hasTable('sessions') || ! Schema::hasColumn('sessions', 'user_id')) {
            return [];
        }

        return DB::table('sessions')
            ->where('user_id', '=', $userId)
            ->orderByDesc('last_activity')
            ->limit(8)
            ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            ->map(static fn (object $row): array => [
                'id' => (string) $row->id,
                'ip' => trim((string) ($row->ip_address ?? '')),
                'user_agent' => Str::limit(trim((string) ($row->user_agent ?? '')), 120, '...'),
                'last_activity_label' => isset($row->last_activity) && (int) $row->last_activity > 0
                    ? date('d/m/Y H:i', (int) $row->last_activity)
                    : null,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function recentLoginAttempts(int $userId): array
    {
        if (! Schema::hasTable('login_throttle') || ! Schema::hasColumn('login_throttle', 'user_id')) {
            return [];
        }

        $select = ['id', 'user_id'];
        foreach (['success', 'ip', 'user_agent', 'created_at'] as $column) {
            if (Schema::hasColumn('login_throttle', $column)) {
                $select[] = $column;
            }
        }

        return DB::table('login_throttle')
            ->where('user_id', '=', $userId)
            ->orderByDesc('id')
            ->limit(8)
            ->get($select)
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'success' => isset($row->success) ? (bool) $row->success : null,
                'estado' => isset($row->success) ? ((bool) $row->success ? 'Exitoso' : 'Fallido') : 'Registrado',
                'ip' => isset($row->ip) ? trim((string) $row->ip) : null,
                'user_agent' => isset($row->user_agent) ? Str::limit(trim((string) $row->user_agent), 120, '...') : null,
                'created_at_label' => $this->formatDateTime($row->created_at ?? null),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function recentAudit(int $userId): array
    {
        if (! Schema::hasTable('audit_log') || ! Schema::hasColumn('audit_log', 'usuario_id')) {
            return [];
        }

        $select = ['id', 'tabla', 'registro_id', 'accion', 'created_at'];
        foreach (['detalles', 'ip'] as $column) {
            if (Schema::hasColumn('audit_log', $column)) {
                $select[] = $column;
            }
        }

        return DB::table('audit_log')
            ->where('usuario_id', '=', $userId)
            ->orderByDesc('id')
            ->limit(8)
            ->get($select)
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'tabla' => trim((string) ($row->tabla ?? '')),
                'registro_id' => isset($row->registro_id) ? (int) $row->registro_id : null,
                'accion' => trim((string) ($row->accion ?? '')),
                'detalles' => isset($row->detalles) ? trim((string) $row->detalles) : null,
                'ip' => isset($row->ip) ? trim((string) $row->ip) : null,
                'created_at_label' => $this->formatDateTime($row->created_at ?? null),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function assignedDevices(int $userId): array
    {
        if (! Schema::hasTable('pos_equipos') || ! Schema::hasColumn('pos_equipos', 'owner_user_id')) {
            return [];
        }

        $select = ['id', 'owner_user_id'];
        foreach (['codigo', 'nombre', 'nombre_visible', 'activo', 'estado', 'ultimo_acceso_at', 'ultimo_heartbeat_at'] as $column) {
            if (Schema::hasColumn('pos_equipos', $column)) {
                $select[] = $column;
            }
        }

        return DB::table('pos_equipos')
            ->where('owner_user_id', '=', $userId)
            ->orderByDesc('id')
            ->limit(8)
            ->get($select)
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'codigo' => isset($row->codigo) ? trim((string) $row->codigo) : null,
                'nombre' => trim((string) (($row->nombre_visible ?? '') ?: ($row->nombre ?? 'Equipo POS'))),
                'activo' => isset($row->activo) ? (bool) $row->activo : null,
                'estado' => isset($row->estado) ? trim((string) $row->estado) : null,
                'ultimo_acceso_label' => $this->formatDateTime($row->ultimo_acceso_at ?? $row->ultimo_heartbeat_at ?? null),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function deliveryProfile(int $userId): ?array
    {
        if (! Schema::hasTable('delivery_perfiles') || ! Schema::hasColumn('delivery_perfiles', 'user_id')) {
            return null;
        }

        $select = ['id', 'user_id'];
        foreach (['sucursal_id', 'activo', 'disponible', 'vehiculo_tipo', 'vehiculo_placa', 'ultimo_ping_at'] as $column) {
            if (Schema::hasColumn('delivery_perfiles', $column)) {
                $select[] = $column;
            }
        }

        $row = DB::table('delivery_perfiles')
            ->where('user_id', '=', $userId)
            ->orderByDesc('id')
            ->first($select);

        if ($row === null) {
            return null;
        }

        return [
            'id' => (int) $row->id,
            'sucursal_id' => isset($row->sucursal_id) ? (int) $row->sucursal_id : null,
            'activo' => isset($row->activo) ? (bool) $row->activo : null,
            'disponible' => isset($row->disponible) ? (bool) $row->disponible : null,
            'vehiculo_tipo' => isset($row->vehiculo_tipo) ? trim((string) $row->vehiculo_tipo) : null,
            'vehiculo_placa' => isset($row->vehiculo_placa) ? trim((string) $row->vehiculo_placa) : null,
            'ultimo_ping_label' => $this->formatDateTime($row->ultimo_ping_at ?? null),
        ];
    }

    private function writeAudit(
        Request $request,
        string $action,
        int $recordId,
        ?array $before,
        ?array $after,
        string $detail
    ): void {
        if (! Schema::hasTable('audit_log')) {
            return;
        }

        $user = $request->user();
        $userId = $user ? (int) $user->id : null;
        $auditData = [
            'tabla' => 'users',
            'registro_id' => $recordId,
            'accion' => $action,
            'usuario_id' => $userId,
            'sucursal_id' => $user && isset($user->sucursal_id) ? $user->sucursal_id : null,
            'datos_anteriores' => $before !== null ? json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'datos_nuevos' => $after !== null ? json_encode($after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'payload_json' => json_encode([
                'module' => 'seguridad.usuarios',
                'route' => $request->path(),
                'method' => $request->method(),
                'record_id' => $recordId,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            'detalles' => $detail,
            'created_at' => now(),
        ];
        if (Schema::hasColumn('audit_log', 'rol_id')) {
            $auditData['rol_id'] = $this->resolveActorRoleId($userId);
        }

        $availableColumns = array_flip(Schema::getColumnListing('audit_log'));
        $insertData = array_intersect_key($auditData, $availableColumns);
        if ($insertData !== []) {
            DB::table('audit_log')->insert($insertData);
        }
    }

    private function recordDeletedSnapshot(Request $request, int $userId, ?array $snapshot): void
    {
        if (! Schema::hasTable('registros_eliminados')) {
            return;
        }

        $user = $request->user();
        $data = [
            'modulo' => 'seguridad.usuarios',
            'tabla' => 'users',
            'registro_id' => $userId,
            'registro_clave' => $snapshot['username'] ?? ('usuario-' . $userId),
            'titulo' => $snapshot['nombre'] ?? ($snapshot['username'] ?? 'Usuario'),
            'accion' => 'delete',
            'importancia' => 'alta',
            'motivo' => 'Eliminacion de usuario desde seguridad.',
            'datos_json' => $snapshot !== null ? json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'relaciones_json' => json_encode([], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'eliminado_por_user_id' => $user ? (int) $user->id : null,
            'sucursal_id' => $user && isset($user->sucursal_id) ? $user->sucursal_id : null,
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            'eliminado_en' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $availableColumns = array_flip(Schema::getColumnListing('registros_eliminados'));
        $insertData = array_intersect_key($data, $availableColumns);
        if ($insertData !== []) {
            DB::table('registros_eliminados')->insert($insertData);
        }
    }

    private function resolveActorRoleId(?int $userId): ?int
    {
        if ($userId === null || ! $this->hasRoleTables()) {
            return null;
        }

        $roleColumn = $this->rolePivotColumn();
        $roleId = DB::table('user_roles')->where('user_id', '=', $userId)->value($roleColumn);

        return $roleId !== null ? (int) $roleId : null;
    }

    private function databaseErrorMessage(QueryException $exception, string $fallback): string
    {
        $message = trim((string) ($exception->errorInfo[2] ?? ''));
        if ($message === '') {
            return $fallback;
        }

        $lower = Str::lower($message);
        if (str_contains($lower, 'duplicate') && str_contains($lower, 'username')) {
            return 'Ya existe un usuario con ese identificador.';
        }
        if (str_contains($lower, 'duplicate') && str_contains($lower, 'email')) {
            return 'Ya existe un usuario con ese correo.';
        }
        if (str_contains($lower, 'foreign key')) {
            return 'No se pudo completar la operacion por una restriccion de integridad referencial.';
        }

        return $message;
    }

    private function normalizeStatus(string $status): string
    {
        $value = Str::lower(trim($status));
        return in_array($value, ['active', 'inactive', 'locked'], true) ? $value : 'inactive';
    }

    private function normalizeStatusFilter(string $status): string
    {
        $value = $this->normalizeStatus($status);
        return trim($status) === '' ? '' : $value;
    }

    private function statusLabel(string $status): string
    {
        return match ($this->normalizeStatus($status)) {
            'active' => 'Activo',
            'locked' => 'Bloqueado',
            default => 'Inactivo',
        };
    }

    private function statusBadge(string $status): string
    {
        return match ($this->normalizeStatus($status)) {
            'active' => 'is-success',
            'locked' => 'is-warning',
            default => 'is-danger',
        };
    }

    private function rolesLabel(array $roles): string
    {
        $labels = collect($roles)
            ->map(static fn (array $role): string => trim((string) ($role['label'] ?? $role['nombre'] ?? '')))
            ->filter(static fn (string $label): bool => $label !== '')
            ->values()
            ->all();

        return $labels !== [] ? implode(', ', $labels) : 'Sin rol';
    }

    private function displayName(object $row): string
    {
        $fullName = trim(trim((string) ($row->first_name ?? '')) . ' ' . trim((string) ($row->last_name ?? '')));
        if ($fullName !== '') {
            return $fullName;
        }

        $username = trim((string) ($row->username ?? ''));
        return $username !== '' ? $username : trim((string) ($row->email ?? 'Usuario'));
    }

    private function initialForUser(object $row): string
    {
        $name = $this->displayName($row);
        $initial = Str::upper(Str::substr($name, 0, 1));

        return $initial !== '' ? $initial : 'U';
    }

    private function branchLabel(object $row): string
    {
        $code = trim((string) ($row->sucursal_codigo ?? ''));
        $name = trim((string) ($row->sucursal_nombre ?? ''));
        $label = trim(($code !== '' ? $code . ' - ' : '') . $name);

        if ($label !== '') {
            return $label;
        }

        return isset($row->sucursal_id) && $row->sucursal_id !== null
            ? 'Sucursal #' . (int) $row->sucursal_id
            : 'Sin sucursal';
    }

    private function formatDateTime(mixed $value): ?string
    {
        $text = trim((string) ($value ?? ''));
        if ($text === '') {
            return null;
        }

        $timestamp = strtotime($text);
        if ($timestamp === false) {
            return $text;
        }

        return date('d/m/Y H:i', $timestamp);
    }
}
