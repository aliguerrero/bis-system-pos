<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\PosEquipoRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceAccessStatusController extends Controller
{
    public function __construct(
        private readonly PosEquipoRegistry $equipoRegistry
    ) {
    }

    public function show(Request $request): JsonResponse
    {
        $directive = $this->equipoRegistry->resolveAccessDirective($request);
        if ($directive === null) {
            return response()->json([
                'ok' => true,
                'restricted' => false,
                'status' => 'active',
                'server_time' => now()->format('Y-m-d H:i:s'),
            ]);
        }

        return response()->json([
            'ok' => false,
            'restricted' => true,
            'status' => $directive['status'] ?? 'blocked',
            'reason' => $directive['reason'] ?? ($directive['status'] ?? 'blocked'),
            'title' => $directive['title'] ?? 'Equipo bloqueado',
            'message' => $directive['message'] ?? 'El acceso del equipo fue restringido por seguridad.',
            'countdown' => max(1, (int) ($directive['countdown'] ?? PosEquipoRegistry::ACCESS_LOCK_COUNTDOWN_SECONDS)),
            'equipo_id' => isset($directive['equipo_id']) ? (int) $directive['equipo_id'] : null,
            'equipo_nombre' => $directive['equipo_nombre'] ?? null,
            'force_logout' => true,
            'redirect_url' => route('login'),
            'server_time' => now()->format('Y-m-d H:i:s'),
        ], 423);
    }
}
