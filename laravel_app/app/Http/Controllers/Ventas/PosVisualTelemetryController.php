<?php

namespace App\Http\Controllers\Ventas;

use App\Http\Controllers\Controller;
use App\Support\PosEquipoRegistry;
use App\Support\PosRemoteScreenStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PosVisualTelemetryController extends Controller
{
    public function __construct(
        private readonly PosEquipoRegistry $equipoRegistry,
        private readonly PosRemoteScreenStore $screenStore
    ) {
    }

    public function storeFrame(Request $request): JsonResponse
    {
        $equipo = $request->attributes->get('pos_equipo');
        if (!is_array($equipo)) {
            $equipo = $this->equipoRegistry->resolve($request);
            if ($equipo !== null) {
                $request->attributes->set('pos_equipo', $equipo);
            }
        }

        $equipoId = is_array($equipo) ? (int) ($equipo['id'] ?? 0) : 0;
        if ($equipoId <= 0 || !Schema::hasTable('pos_equipos')) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo resolver el equipo POS para transmitir la pantalla.',
            ], 428);
        }

        $payload = $request->validate([
            'frame_data_url' => ['required', 'string', 'max:9000000'],
            'screen' => ['nullable', 'string', 'max:120'],
            'activity' => ['nullable', 'string', 'max:180'],
            'route' => ['nullable', 'string', 'max:160'],
            'viewport_width' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'viewport_height' => ['nullable', 'integer', 'min:1', 'max:5000'],
        ], [
            'frame_data_url.required' => 'Debes enviar una captura de pantalla del POS.',
            'frame_data_url.max' => 'La captura enviada es demasiado grande.',
        ]);

        $frameMeta = $this->screenStore->storeDataUrl((int) $equipoId, (string) $payload['frame_data_url'], [
            'screen' => $payload['screen'] ?? null,
            'activity' => $payload['activity'] ?? null,
            'route' => $payload['route'] ?? null,
            'width' => $payload['viewport_width'] ?? null,
            'height' => $payload['viewport_height'] ?? null,
        ]);

        if ($frameMeta === null) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo procesar la captura del equipo.',
            ], 422);
        }

        $columns = array_flip(Schema::getColumnListing('pos_equipos'));
        $currentMeta = is_array($equipo['meta_json'] ?? null) ? $equipo['meta_json'] : [];
        $meta = $currentMeta;
        if (($screen = trim((string) ($payload['screen'] ?? ''))) !== '') {
            $meta['screen'] = $screen;
        }
        if (($activity = trim((string) ($payload['activity'] ?? ''))) !== '') {
            $meta['activity'] = $activity;
        }
        if (($route = trim((string) ($payload['route'] ?? ''))) !== '') {
            $meta['route'] = $route;
        }
        $meta['live_preview'] = $frameMeta;

        $update = [];
        if (isset($columns['meta_json'])) {
            $update['meta_json'] = json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        if (isset($columns['ultimo_heartbeat_at'])) {
            $update['ultimo_heartbeat_at'] = now();
        }
        if (isset($columns['ultimo_acceso_at'])) {
            $update['ultimo_acceso_at'] = now();
        }
        if (isset($columns['updated_at'])) {
            $update['updated_at'] = now();
        }

        if ($update !== []) {
            DB::table('pos_equipos')
                ->where('id', '=', $equipoId)
                ->update($update);
        }

        return response()->json([
            'ok' => true,
            'equipo_id' => $equipoId,
            'preview' => [
                'available' => true,
                'updated_at' => $frameMeta['updated_at'] ?? null,
            ],
        ]);
    }
}
