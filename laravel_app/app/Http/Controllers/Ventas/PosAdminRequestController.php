<?php

namespace App\Http\Controllers\Ventas;

use App\Http\Controllers\Controller;
use App\Support\PosAdminApprovalService;
use App\Support\PosEquipoRegistry;
use App\Support\UserAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PosAdminRequestController extends Controller
{
    public function __construct(
        private readonly PosAdminApprovalService $approvals,
        private readonly PosEquipoRegistry $equipoRegistry,
        private readonly UserAccessService $userAccess
    ) {
    }

    public function store(Request $request): JsonResponse
    {
        if (!$this->approvals->storageAvailable()) {
            return response()->json([
                'ok' => false,
                'message' => 'Las solicitudes POS aun no estan disponibles. Ejecuta las migraciones pendientes.',
            ], 503);
        }

        $validated = $request->validate([
            'action_key' => ['required', 'string', Rule::in($this->approvals->supportedActions())],
            'title' => ['nullable', 'string', 'max:150'],
            'summary' => ['nullable', 'string', 'max:255'],
            'target_type' => ['nullable', 'string', 'max:80'],
            'target_id' => ['nullable', 'integer', 'min:1'],
            'context_key' => ['nullable', 'string', 'max:160'],
            'payload_json' => ['nullable', 'array'],
            'admin_password' => ['nullable', 'string', 'min:6', 'max:120'],
        ]);

        $user = $request->user();
        if ($user === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Debes iniciar sesion para crear solicitudes POS.',
            ], 401);
        }

        $resolvedAdminId = null;
        $localAdminPassword = isset($validated['admin_password']) ? trim((string) $validated['admin_password']) : '';
        if ($localAdminPassword !== '') {
            $resolvedAdminId = $this->approvals->resolveAdminUserIdByPassword($localAdminPassword);
            if ($resolvedAdminId === null || $resolvedAdminId <= 0) {
                return response()->json([
                    'ok' => false,
                    'message' => 'La clave de administrador no es valida.',
                ], 422);
            }
        }

        $equipo = $this->equipoRegistry->resolve($request);
        $row = $this->approvals->createOrReuse([
            'action_key' => (string) $validated['action_key'],
            'requester_user_id' => (int) $user->id,
            'requester_equipo_id' => $equipo !== null ? (int) ($equipo['id'] ?? 0) : null,
            'requester_sucursal_id' => isset($user->sucursal_id) ? (int) $user->sucursal_id : null,
            'title' => $validated['title'] ?? null,
            'summary' => $validated['summary'] ?? null,
            'target_type' => $validated['target_type'] ?? null,
            'target_id' => $validated['target_id'] ?? null,
            'context_key' => $validated['context_key'] ?? null,
            'payload_json' => is_array($validated['payload_json'] ?? null) ? $validated['payload_json'] : [],
        ]);

        if ($resolvedAdminId !== null) {
            $approved = $this->approvals->approve(
                (int) $row->id,
                $resolvedAdminId,
                'Autorizacion local aplicada desde el POS.'
            );

            if ($approved !== null) {
                $row = $approved;
            }
        }

        $formatted = $this->approvals->formatRow($row);
        $this->writeAudit(
            $request,
            'request_created',
            (int) $row->id,
            'Solicitud POS creada o reutilizada para aprobacion remota.',
            [
                'approval_request_id' => (int) $row->id,
                'action_key' => $formatted['action_key'],
                'status' => $formatted['status'],
            ]
        );

        if ($resolvedAdminId !== null && $formatted['status'] === PosAdminApprovalService::STATUS_APPROVED) {
            $this->writeAudit(
                $request,
                'request_approved',
                (int) $row->id,
                'Solicitud POS aprobada localmente con clave administrativa.',
                [
                    'approval_request_id' => (int) $row->id,
                    'approved_by_user_id' => (int) $resolvedAdminId,
                ]
            );
        }

        return response()->json([
            'ok' => true,
            'message' => $formatted['status'] === PosAdminApprovalService::STATUS_APPROVED
                ? 'Autorizacion aplicada correctamente.'
                : 'Solicitud enviada para aprobacion administrativa.',
            'request' => $formatted,
        ], $formatted['status'] === PosAdminApprovalService::STATUS_APPROVED ? 200 : 201);
    }

    public function show(Request $request, int $posAdminRequest): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Debes iniciar sesion para consultar solicitudes POS.',
            ], 401);
        }

        $row = $this->approvals->findForRequester($posAdminRequest, (int) $user->id);
        if ($row === null) {
            return response()->json([
                'ok' => false,
                'message' => 'La solicitud POS indicada no existe para esta sesion.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'request' => $this->approvals->formatRow($row),
        ]);
    }

    public function cancel(Request $request, int $posAdminRequest): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Debes iniciar sesion para cancelar solicitudes POS.',
            ], 401);
        }

        $row = $this->approvals->cancelForRequester($posAdminRequest, (int) $user->id);
        if ($row === null) {
            return response()->json([
                'ok' => false,
                'message' => 'La solicitud ya no esta pendiente o no pertenece a este usuario.',
            ], 409);
        }

        $this->writeAudit(
            $request,
            'request_cancelled',
            (int) $row->id,
            'Solicitud POS cancelada por el solicitante.',
            ['approval_request_id' => (int) $row->id]
        );

        return response()->json([
            'ok' => true,
            'message' => 'Solicitud cancelada.',
            'request' => $this->approvals->formatRow($row),
        ]);
    }

    public function dashboardList(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Debes iniciar sesion para revisar solicitudes POS.',
            ], 401);
        }

        $roles = $this->userAccess->resolveRoleNamesForUser($user);
        if (!$this->userAccess->hasAdministrativeAccess($roles)) {
            return response()->json([
                'ok' => false,
                'message' => 'No tienes permisos para revisar solicitudes POS.',
            ], 403);
        }

        return response()->json([
            'ok' => true,
            'requests' => $this->approvals->listForDashboard((int) $request->integer('limit', 40)),
            'meta' => [
                'can_approve' => $this->approvals->userCanApprove($user),
                'generated_at' => now()->format('Y-m-d H:i:s'),
            ],
        ]);
    }

    public function approve(Request $request, int $posAdminRequest): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Debes iniciar sesion para aprobar solicitudes POS.',
            ], 401);
        }
        if (!$this->approvals->userCanApprove($user)) {
            return response()->json([
                'ok' => false,
                'message' => 'Solo un administrador puede aprobar solicitudes POS.',
            ], 403);
        }

        $validated = $request->validate([
            'admin_password' => ['required', 'string', 'min:6', 'max:120'],
            'decision_note' => ['nullable', 'string', 'max:255'],
        ], [
            'admin_password.required' => 'Debes ingresar tu clave de administrador para aprobar.',
        ]);

        $resolvedAdminId = $this->approvals->resolveAdminUserIdByPassword((string) $validated['admin_password']);
        if ($resolvedAdminId === null || $resolvedAdminId <= 0) {
            return response()->json([
                'ok' => false,
                'message' => 'La clave de administrador no es valida.',
            ], 422);
        }

        $row = $this->approvals->approve(
            $posAdminRequest,
            $resolvedAdminId,
            isset($validated['decision_note']) ? (string) $validated['decision_note'] : null
        );
        if ($row === null) {
            return response()->json([
                'ok' => false,
                'message' => 'La solicitud ya no esta pendiente o no existe.',
            ], 409);
        }

        $this->writeAudit(
            $request,
            'request_approved',
            (int) $row->id,
            'Solicitud POS aprobada remotamente desde dashboard.',
            [
                'approval_request_id' => (int) $row->id,
                'approved_by_user_id' => $resolvedAdminId,
            ]
        );

        return response()->json([
            'ok' => true,
            'message' => 'Solicitud aprobada.',
            'request' => $this->approvals->formatRow($row),
        ]);
    }

    public function reject(Request $request, int $posAdminRequest): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Debes iniciar sesion para rechazar solicitudes POS.',
            ], 401);
        }
        if (!$this->approvals->userCanApprove($user)) {
            return response()->json([
                'ok' => false,
                'message' => 'Solo un administrador puede rechazar solicitudes POS.',
            ], 403);
        }

        $validated = $request->validate([
            'decision_note' => ['nullable', 'string', 'max:255'],
        ]);

        $row = $this->approvals->reject(
            $posAdminRequest,
            (int) $user->id,
            isset($validated['decision_note']) ? (string) $validated['decision_note'] : null
        );
        if ($row === null) {
            return response()->json([
                'ok' => false,
                'message' => 'La solicitud ya no esta pendiente o no existe.',
            ], 409);
        }

        $this->writeAudit(
            $request,
            'request_rejected',
            (int) $row->id,
            'Solicitud POS rechazada remotamente desde dashboard.',
            [
                'approval_request_id' => (int) $row->id,
                'rejected_by_user_id' => (int) $user->id,
            ]
        );

        return response()->json([
            'ok' => true,
            'message' => 'Solicitud rechazada.',
            'request' => $this->approvals->formatRow($row),
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function writeAudit(Request $request, string $event, int $requestId, string $detail, array $payload = []): void
    {
        if (!Schema::hasTable('audit_log')) {
            return;
        }

        $user = $request->user();
        $equipo = $this->equipoRegistry->resolve($request);
        $insert = [
            'tabla' => 'pos_admin_requests',
            'registro_id' => $requestId,
            'accion' => 'otros',
            'usuario_id' => $user ? (int) $user->id : null,
            'equipo_id' => $equipo !== null && isset($equipo['id']) ? (int) $equipo['id'] : null,
            'sucursal_id' => $user && isset($user->sucursal_id) ? (int) $user->sucursal_id : null,
            'payload_json' => json_encode(array_merge([
                'module' => 'ventas.pos-admin-requests',
                'event' => Str::lower(trim($event)),
                'route' => $request->path(),
                'method' => $request->method(),
            ], $payload), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            'detalles' => $detail,
            'created_at' => now(),
        ];

        $columns = array_flip(Schema::getColumnListing('audit_log'));
        $filtered = array_intersect_key($insert, $columns);
        if ($filtered === []) {
            return;
        }

        DB::table('audit_log')->insert($filtered);
    }
}
