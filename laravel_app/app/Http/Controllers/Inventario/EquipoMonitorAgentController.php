<?php

namespace App\Http\Controllers\Inventario;

use App\Http\Controllers\Controller;
use App\Support\PosEquipoRegistry;
use App\Support\PosRemoteStreamStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EquipoMonitorAgentController extends Controller
{
    public function __construct(
        private readonly PosEquipoRegistry $equipoRegistry,
        private readonly PosRemoteStreamStore $streamStore
    ) {
    }

    public function index(Request $request): View
    {
        $equipo = $this->resolveCurrentEquipo($request);

        return view('inventario.equipos-monitor.agent', [
            'equipo' => $equipo,
            'isEmbed' => $request->boolean('embed'),
        ]);
    }

    public function pending(Request $request): JsonResponse
    {
        $equipo = $this->resolveCurrentEquipo($request);
        if ($equipo === null) {
            return $this->deviceNotResolvedResponse();
        }

        return response()->json([
            'ok' => true,
            'equipo' => $this->serializeEquipo($equipo),
            'sessions' => $this->streamStore->pendingForEquipo((int) $equipo['id']),
            'server_time' => now()->format('Y-m-d H:i:s'),
        ]);
    }

    public function offer(Request $request, string $session): JsonResponse
    {
        $equipo = $this->resolveCurrentEquipo($request);
        if ($equipo === null) {
            return $this->deviceNotResolvedResponse();
        }

        $payload = $request->validate([
            'offer' => ['required', 'array'],
        ]);

        $updated = $this->streamStore->setOffer((int) $equipo['id'], $session, $payload['offer']);
        if ($updated === null) {
            return response()->json([
                'ok' => false,
                'message' => 'La sesion remota ya no esta disponible para este equipo.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'session' => $updated,
        ]);
    }

    public function hostCandidate(Request $request, string $session): JsonResponse
    {
        $equipo = $this->resolveCurrentEquipo($request);
        if ($equipo === null) {
            return $this->deviceNotResolvedResponse();
        }

        $payload = $request->validate([
            'candidate' => ['required', 'array'],
        ]);

        $updated = $this->streamStore->appendHostCandidate((int) $equipo['id'], $session, $payload['candidate']);
        if ($updated === null) {
            return response()->json([
                'ok' => false,
                'message' => 'La sesion remota ya no esta disponible para este equipo.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'count' => count((array) ($updated['host_candidates'] ?? [])),
        ]);
    }

    public function close(Request $request, string $session): JsonResponse
    {
        $equipo = $this->resolveCurrentEquipo($request);
        if ($equipo === null) {
            return $this->deviceNotResolvedResponse();
        }

        $reason = trim((string) $request->input('reason', 'host_closed')) ?: 'host_closed';
        $updated = $this->streamStore->closeSession((int) $equipo['id'], $session, $reason);
        if ($updated === null) {
            return response()->json([
                'ok' => false,
                'message' => 'La sesion remota ya no existe.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'session' => $updated,
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveCurrentEquipo(Request $request): ?array
    {
        $equipo = $request->attributes->get('pos_equipo');
        if (!is_array($equipo)) {
            $equipo = $this->equipoRegistry->resolve($request);
            if (is_array($equipo)) {
                $request->attributes->set('pos_equipo', $equipo);
            }
        }

        if (!is_array($equipo)) {
            $userId = $request->user() ? (int) $request->user()->id : 0;
            if ($userId > 0) {
                $recovered = $this->equipoRegistry->recoverPermanentDeviceForRequest($request, $userId, true);
                if (is_array($recovered['equipo'] ?? null)) {
                    $equipo = $recovered['equipo'];
                    $token = trim((string) ($recovered['token'] ?? ''));
                    if ($token !== '') {
                        $request->headers->set(PosEquipoRegistry::HEADER_NAME, $token);
                        $request->session()->put('pos_equipo_token', $token);
                        $request->session()->put(
                            'pos_equipo_modo',
                            (string) (($equipo['tipo_registro'] ?? PosEquipoRegistry::MODE_PERMANENTE))
                        );
                        $request->session()->put(
                            'pos_equipo_nombre',
                            (string) (($equipo['nombre_visible'] ?? $equipo['nombre'] ?? ''))
                        );
                    }
                    $request->attributes->set('pos_equipo', $equipo);
                }
            }
        }

        if (!is_array($equipo) || (int) ($equipo['id'] ?? 0) <= 0) {
            return null;
        }

        return $equipo;
    }

    private function deviceNotResolvedResponse(): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'message' => 'No se pudo resolver el equipo actual. Registra el equipo o carga el token correcto antes de iniciar el agente.',
        ], 428);
    }

    /**
     * @param  array<string, mixed>  $equipo
     * @return array<string, mixed>
     */
    private function serializeEquipo(array $equipo): array
    {
        return [
            'id' => (int) ($equipo['id'] ?? 0),
            'codigo' => trim((string) ($equipo['codigo'] ?? '')),
            'nombre' => trim((string) ($equipo['nombre_visible'] ?? $equipo['nombre'] ?? 'Equipo BIS')),
            'ip_ultima' => trim((string) ($equipo['ip_ultima'] ?? '')) ?: null,
            'plataforma' => trim((string) ($equipo['plataforma'] ?? '')) ?: null,
        ];
    }
}
