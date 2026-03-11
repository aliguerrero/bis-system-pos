<?php

namespace App\Http\Controllers\Inventario;

use App\Http\Controllers\Controller;
use App\Support\PosEquipoRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EquipoMonitorController extends Controller
{
    /**
     * @var array<int, string>
     */
    private const ALLOWED_ROLE_NAMES = ['admin', 'supervisor', 'inventario'];

    public function __construct(
        private readonly PosEquipoRegistry $equipoRegistry
    ) {
    }

    public function index(Request $request): View
    {
        abort_if(($forbidden = $this->guardAccess($request)) !== null, 403);

        return view('inventario.equipos-monitor.index', [
            'canEdit' => true,
        ]);
    }

    public function list(Request $request): JsonResponse
    {
        if (($forbidden = $this->guardAccess($request)) !== null) {
            return $forbidden;
        }

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'estado' => trim((string) $request->query('estado', '')),
            'tipo_registro' => trim((string) $request->query('tipo_registro', '')),
            'owner_user_id' => (int) $request->query('owner_user_id', 0),
        ];

        return response()->json([
            'ok' => true,
            'rows' => $this->equipoRegistry->listForMonitor($filters),
            'server_time' => now()->format('Y-m-d H:i:s'),
        ]);
    }

    public function updateName(Request $request, int $equipo): JsonResponse
    {
        if (($forbidden = $this->guardAccess($request)) !== null) {
            return $forbidden;
        }

        $payload = $request->validate([
            'nombre_visible' => ['required', 'string', 'max:120'],
        ], [
            'nombre_visible.required' => 'Debes indicar un nombre visible para el equipo.',
            'nombre_visible.max' => 'El nombre visible no puede superar 120 caracteres.',
        ]);

        $nextName = trim((string) $payload['nombre_visible']);
        if (($conflict = $this->resolveDuplicateBranchNameMessage($equipo, $nextName)) !== null) {
            return response()->json([
                'ok' => false,
                'message' => $conflict,
            ], 422);
        }

        $user = $request->user();
        $updated = $this->equipoRegistry->updateDisplayName(
            $equipo,
            $nextName,
            $user ? (int) $user->id : null
        );

        if ($updated === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El equipo no existe o no pudo actualizarse.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Nombre de equipo actualizado.',
            'equipo' => $updated,
        ]);
    }

    private function guardAccess(Request $request): ?JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Sesion no autorizada.',
            ], 401);
        }

        $roles = $this->resolveRoleNames((int) $user->id);
        if ($roles === []) {
            return response()->json([
                'ok' => false,
                'message' => 'No tienes permisos para monitorear equipos.',
            ], 403);
        }

        $allowed = collect($roles)->contains(
            static fn (string $name): bool => in_array($name, self::ALLOWED_ROLE_NAMES, true)
        );

        if ($allowed) {
            return null;
        }

        return response()->json([
            'ok' => false,
            'message' => 'No tienes permisos para monitorear equipos.',
        ], 403);
    }

    private function resolveDuplicateBranchNameMessage(int $equipoId, string $displayName): ?string
    {
        if (
            $equipoId <= 0
            || trim($displayName) === ''
            || !Schema::hasTable('pos_equipos')
            || !Schema::hasColumn('pos_equipos', 'sucursal_id')
        ) {
            return null;
        }

        $columns = array_flip(Schema::getColumnListing('pos_equipos'));
        $current = DB::table('pos_equipos')
            ->where('id', '=', $equipoId)
            ->first(['id', 'sucursal_id']);
        if ($current === null || $current->sucursal_id === null) {
            return null;
        }

        $needle = Str::lower(trim($displayName));
        $query = DB::table('pos_equipos')
            ->where('sucursal_id', '=', (int) $current->sucursal_id)
            ->where('id', '<>', $equipoId);

        if (isset($columns['eliminado_en'])) {
            $query->whereNull('eliminado_en');
        }

        $query->where(static function ($builder) use ($columns, $needle): void {
            if (isset($columns['nombre_visible'])) {
                $builder->whereRaw('LOWER(TRIM(COALESCE(nombre_visible, ""))) = ?', [$needle]);
                if (isset($columns['nombre'])) {
                    $builder->orWhereRaw('LOWER(TRIM(COALESCE(nombre, ""))) = ?', [$needle]);
                }
                return;
            }

            $builder->whereRaw('LOWER(TRIM(COALESCE(nombre, ""))) = ?', [$needle]);
        });

        if ($query->exists()) {
            return 'Ya existe un equipo con ese nombre en la misma sucursal.';
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    private function resolveRoleNames(int $userId): array
    {
        if (
            $userId <= 0
            || !Schema::hasTable('roles')
            || !Schema::hasTable('user_roles')
            || !Schema::hasColumn('user_roles', 'user_id')
        ) {
            return [];
        }

        $roleKey = null;
        if (Schema::hasColumn('user_roles', 'role_id')) {
            $roleKey = 'role_id';
        } elseif (Schema::hasColumn('user_roles', 'rol_id')) {
            $roleKey = 'rol_id';
        }
        if ($roleKey === null) {
            return [];
        }

        $roleNameColumn = Schema::hasColumn('roles', 'nombre')
            ? 'nombre'
            : (Schema::hasColumn('roles', 'name') ? 'name' : null);
        $roleCodeColumn = Schema::hasColumn('roles', 'codigo')
            ? 'codigo'
            : (Schema::hasColumn('roles', 'code') ? 'code' : null);
        if ($roleNameColumn === null && $roleCodeColumn === null) {
            return [];
        }

        $selectColumns = [];
        if ($roleNameColumn !== null) {
            $selectColumns[] = 'r.' . $roleNameColumn . ' as role_name';
        }
        if ($roleCodeColumn !== null) {
            $selectColumns[] = 'r.' . $roleCodeColumn . ' as role_code';
        }

        return DB::table('user_roles as ur')
            ->join('roles as r', 'r.id', '=', 'ur.' . $roleKey)
            ->where('ur.user_id', '=', $userId)
            ->get($selectColumns)
            ->map(static function ($row): string {
                $name = Str::lower(trim((string) ($row->role_code ?? '')));
                if ($name === '') {
                    $name = Str::lower(trim((string) ($row->role_name ?? '')));
                }
                return $name;
            })
            ->filter(static fn (string $name): bool => $name !== '')
            ->unique()
            ->values()
            ->all();
    }
}
