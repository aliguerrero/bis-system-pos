<?php

namespace App\Http\Controllers\Ventas;

use App\Http\Controllers\Controller;
use App\Support\AdminCredentialResolver;
use App\Support\PosAdminApprovalService;
use App\Support\PosEquipoRegistry;
use App\Support\TiendaOnlineCartService;
use App\Support\TiendaOnlineOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CarritoWebPosController extends Controller
{
    /**
     * @var array<int, string>
     */
    private const POS_ALLOWED_ROLE_NAMES = ['admin', 'supervisor', 'cajero', 'cajera'];

    public function __construct(
        private readonly PosEquipoRegistry $equipoRegistry,
        private readonly AdminCredentialResolver $adminCredentialResolver,
        private readonly PosAdminApprovalService $posAdminApprovals,
        private readonly TiendaOnlineCartService $cartService,
        private readonly TiendaOnlineOrderService $orderService
    ) {
    }

    public function list(Request $request): JsonResponse
    {
        if (($guard = $this->guardPosAccess($request)) !== null) {
            return $guard;
        }
        $branchId = $this->resolveCurrentBranchId($request);
        if ($branchId === null || $branchId <= 0) {
            return response()->json([
                'ok' => true,
                'rows' => [],
                'branch_id' => null,
                'requires_branch' => true,
                'message' => 'Selecciona una sucursal valida para consultar carritos web.',
            ]);
        }

        $search = trim((string) $request->query('q', ''));
        $rows = $this->cartService->listPosCarts($branchId, $search, $this->resolveCurrentEquipoId($request));

        return response()->json([
            'ok' => true,
            'rows' => $rows,
            'branch_id' => $branchId,
        ]);
    }

    public function show(Request $request, int $carrito): JsonResponse
    {
        if (($guard = $this->guardPosAccess($request)) !== null) {
            return $guard;
        }
        $branchId = $this->resolveCurrentBranchId($request);
        if ($branchId === null || $branchId <= 0) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo resolver una sucursal valida para consultar el carrito web.',
            ], 422);
        }

        $result = $this->cartService->showPosCart($carrito, $branchId, $this->resolveCurrentEquipoId($request));

        return response()->json([
            'ok' => (bool) ($result['ok'] ?? false),
            'message' => $result['message'] ?? 'No se pudo cargar el carrito web.',
            'data' => $result['data'] ?? null,
        ], (int) ($result['status'] ?? 422));
    }

    public function open(Request $request, int $carrito): JsonResponse
    {
        if (($guard = $this->guardPosAccess($request)) !== null) {
            return $guard;
        }
        $branchId = $this->resolveCurrentBranchId($request);
        $equipoId = $this->resolveCurrentEquipoId($request);
        if ($branchId === null || $branchId <= 0 || $equipoId === null || $equipoId <= 0) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo resolver equipo/sucursal del POS actual.',
            ], 422);
        }

        $result = $this->cartService->lockCartForPos($carrito, $branchId, $equipoId);

        return response()->json([
            'ok' => (bool) ($result['ok'] ?? false),
            'message' => $result['message'] ?? 'No se pudo abrir el carrito web.',
            'data' => $result['data'] ?? null,
        ], (int) ($result['status'] ?? 422));
    }

    public function sync(Request $request, int $carrito): JsonResponse
    {
        if (($guard = $this->guardPosAccess($request)) !== null) {
            return $guard;
        }
        $branchId = $this->resolveCurrentBranchId($request);
        $equipoId = $this->resolveCurrentEquipoId($request);
        if ($branchId === null || $branchId <= 0 || $equipoId === null || $equipoId <= 0) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo resolver equipo/sucursal del POS actual.',
            ], 422);
        }

        $payload = $request->validate([
            'items' => ['nullable', 'array'],
            'items.*.producto_id' => ['required', 'integer', 'min:1'],
            'items.*.cantidad' => ['required', 'numeric', 'gt:0'],
        ]);

        $result = $this->cartService->syncPosCartItems(
            $carrito,
            $branchId,
            $equipoId,
            is_array($payload['items'] ?? null) ? $payload['items'] : []
        );

        return response()->json([
            'ok' => (bool) ($result['ok'] ?? false),
            'message' => $result['message'] ?? 'No se pudo sincronizar el carrito web.',
            'data' => $result['data'] ?? null,
            'reset_required' => (bool) ($result['reset_required'] ?? false),
        ], (int) ($result['status'] ?? 422));
    }

    public function release(Request $request, int $carrito): JsonResponse
    {
        if (($guard = $this->guardPosAccess($request)) !== null) {
            return $guard;
        }
        $branchId = $this->resolveCurrentBranchId($request);
        $equipoId = $this->resolveCurrentEquipoId($request);
        if ($branchId === null || $branchId <= 0 || $equipoId === null || $equipoId <= 0) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo resolver equipo/sucursal del POS actual.',
            ], 422);
        }

        $result = $this->cartService->releaseCartFromPos($carrito, $branchId, $equipoId);

        return response()->json([
            'ok' => (bool) ($result['ok'] ?? false),
            'message' => $result['message'] ?? 'No se pudo liberar el carrito web.',
            'data' => $result['data'] ?? null,
        ], (int) ($result['status'] ?? 422));
    }

    public function secureDelete(Request $request, int $carrito): JsonResponse
    {
        if (($guard = $this->guardPosAccess($request)) !== null) {
            return $guard;
        }
        $branchId = $this->resolveCurrentBranchId($request);
        if ($branchId === null || $branchId <= 0) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo resolver la sucursal del POS actual.',
            ], 422);
        }

        $roleNames = $this->resolveRoleNames((int) ($request->user()?->id ?? 0));
        $isCurrentUserAdmin = $this->hasAdminRole($roleNames);
        $validated = $request->validate([
            'admin_password' => ['nullable', 'string', 'min:6', 'max:120'],
            'approval_request_id' => ['nullable', 'integer', 'min:1'],
        ], [
            'admin_password.min' => 'La clave de administrador ingresada no es valida.',
        ]);
        $adminPassword = trim((string) ($validated['admin_password'] ?? ''));
        $approvalRequestId = isset($validated['approval_request_id']) ? (int) $validated['approval_request_id'] : 0;
        $authorizationSource = 'direct';

        if (!$isCurrentUserAdmin) {
            if ($adminPassword === '' && $approvalRequestId <= 0) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Debes ingresar la clave de administrador o usar una aprobacion remota valida.',
                ], 422);
            }

            if ($adminPassword !== '') {
                $adminUser = $this->adminCredentialResolver->resolveAdminUserByPassword($adminPassword);
                if (!isset($adminUser['id']) || (int) $adminUser['id'] <= 0) {
                    return response()->json([
                        'ok' => false,
                        'message' => 'La clave de administrador no es valida.',
                    ], 422);
                }
            } else {
                $approvedRequest = $this->posAdminApprovals->validateApprovedRequest(
                    $approvalRequestId,
                    PosAdminApprovalService::ACTION_DRAFT_DELETE,
                    (int) ($request->user()?->id ?? 0),
                    $this->resolveCurrentEquipoId($request),
                    [
                        'sale_id' => $carrito,
                        'target_type' => 'web_cart',
                    ],
                    'draft_delete:web_cart:' . $carrito
                );

                if ($approvedRequest === null) {
                    return response()->json([
                        'ok' => false,
                        'message' => 'La aprobacion remota ya no esta disponible para eliminar este carrito web.',
                    ], 422);
                }

                $authorizationSource = 'approval_request';
            }
        }

        $result = $this->cartService->deleteCartFromPos($carrito, $branchId, true);

        if (($result['ok'] ?? false) && $authorizationSource === 'approval_request' && $approvalRequestId > 0) {
            $this->posAdminApprovals->consumeApprovedRequest($approvalRequestId);
        }

        return response()->json([
            'ok' => (bool) ($result['ok'] ?? false),
            'message' => $result['message'] ?? 'No se pudo eliminar el carrito web.',
            'data' => $result['data'] ?? null,
        ], (int) ($result['status'] ?? 422));
    }

    public function deliveryOptions(Request $request, int $carrito): JsonResponse
    {
        if (($guard = $this->guardPosAccess($request)) !== null) {
            return $guard;
        }
        $branchId = $this->resolveCurrentBranchId($request);
        if ($branchId === null || $branchId <= 0) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo resolver la sucursal actual.',
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'data' => [
                'profiles' => $this->orderService->listAssignableProfiles($branchId),
                'order' => $this->orderService->buildOrderPayloadByCartId($carrito),
            ],
        ]);
    }

    public function assignDelivery(Request $request, int $carrito): JsonResponse
    {
        if (($guard = $this->guardPosAccess($request)) !== null) {
            return $guard;
        }
        $branchId = $this->resolveCurrentBranchId($request);
        if ($branchId === null || $branchId <= 0) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo resolver la sucursal actual.',
            ], 422);
        }

        $payload = $request->validate([
            'delivery_perfil_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $result = $this->orderService->assignOrderToProfile(
            $carrito,
            $branchId,
            isset($payload['delivery_perfil_id']) ? (int) $payload['delivery_perfil_id'] : null,
            (int) ($request->user()?->id ?? 0)
        );

        return response()->json([
            'ok' => (bool) ($result['ok'] ?? false),
            'message' => $result['message'] ?? '',
            'data' => $result['data'] ?? null,
        ], (int) ($result['status'] ?? 422));
    }

    private function resolveCurrentEquipoId(Request $request): ?int
    {
        $equipo = $this->equipoRegistry->resolve($request);
        if (!is_array($equipo)) {
            return null;
        }
        $id = isset($equipo['id']) ? (int) $equipo['id'] : 0;

        return $id > 0 ? $id : null;
    }

    private function resolveCurrentBranchId(Request $request): ?int
    {
        $equipo = $this->equipoRegistry->resolve($request);
        if (is_array($equipo) && isset($equipo['sucursal_id']) && (int) $equipo['sucursal_id'] > 0) {
            return (int) $equipo['sucursal_id'];
        }

        $requestBranchId = (int) $request->input('sucursal_id', 0);
        if ($requestBranchId <= 0) {
            $requestBranchId = (int) $request->query('sucursal_id', 0);
        }
        if ($requestBranchId <= 0) {
            $requestBranchId = (int) $request->input('branch_id', 0);
        }
        if ($requestBranchId <= 0) {
            $requestBranchId = (int) $request->query('branch_id', 0);
        }
        if ($requestBranchId > 0) {
            return $requestBranchId;
        }

        return $request->user() && isset($request->user()->sucursal_id) && (int) $request->user()->sucursal_id > 0
            ? (int) $request->user()->sucursal_id
            : null;
    }

    private function guardPosAccess(Request $request): ?JsonResponse
    {
        if (!$request->user()) {
            return response()->json([
                'ok' => false,
                'message' => 'Debes iniciar sesion para usar el panel POS.',
            ], 401);
        }

        $roleNames = $this->resolveRoleNames((int) $request->user()->id);
        $allowed = collect($roleNames)
            ->map(static fn ($role): string => Str::lower(trim((string) $role)))
            ->contains(static fn ($role): bool => in_array($role, self::POS_ALLOWED_ROLE_NAMES, true));
        if (!$allowed) {
            return response()->json([
                'ok' => false,
                'message' => 'No tienes permisos para cargar carritos web en el POS.',
            ], 403);
        }

        return null;
    }

    /**
     * @param  array<int, string>  $roleNames
     */
    private function hasAdminRole(array $roleNames): bool
    {
        if ($roleNames === []) {
            return false;
        }

        foreach ($roleNames as $roleName) {
            $normalized = Str::lower(trim((string) $roleName));
            if ($normalized === 'admin' || Str::contains($normalized, 'admin')) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    private function resolveRoleNames(int $userId): array
    {
        if ($userId <= 0 || !Schema::hasTable('roles') || !Schema::hasTable('user_roles')) {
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
