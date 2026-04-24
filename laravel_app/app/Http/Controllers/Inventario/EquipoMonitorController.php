<?php

namespace App\Http\Controllers\Inventario;

use App\Http\Controllers\Controller;
use App\Support\PosEquipoRegistry;
use App\Support\PosRemoteScreenStore;
use App\Support\PosRemoteStreamStore;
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
        private readonly PosEquipoRegistry $equipoRegistry,
        private readonly PosRemoteScreenStore $screenStore,
        private readonly PosRemoteStreamStore $streamStore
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

        $perPage = max(6, min(30, (int) $request->integer('per_page', 12)));
        $page = max(1, (int) $request->integer('page', 1));
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'tipo_registro' => trim((string) $request->query('tipo_registro', '')),
            'owner_user_id' => (int) $request->query('owner_user_id', 0),
        ];
        $estado = $this->normalizeStateFilter((string) $request->query('estado', ''));
        $allRows = $this->equipoRegistry
            ->listForMonitor($filters)
            ->map(fn (array $row): array => $this->normalizeMonitorRow($row))
            ->values();
        $summary = $this->buildSummary($allRows);
        $filteredRows = $estado !== ''
            ? $allRows->filter(fn (array $row): bool => $this->rowMatchesState($row, $estado))->values()
            : $allRows;

        $total = $filteredRows->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $rows = $filteredRows
            ->slice(($page - 1) * $perPage, $perPage)
            ->values();

        return response()->json([
            'ok' => true,
            'rows' => $rows,
            'summary' => $summary,
            'pagination' => [
                'current_page' => $page,
                'last_page' => $lastPage,
                'per_page' => $perPage,
                'total' => $total,
            ],
            'server_time' => now()->format('Y-m-d H:i:s'),
        ]);
    }

    public function show(Request $request, int $equipo): JsonResponse
    {
        if (($forbidden = $this->guardAccess($request)) !== null) {
            return $forbidden;
        }

        $row = $this->findMonitorRow($equipo);
        if ($row === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El equipo no existe o no esta disponible para monitoreo.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'equipo' => $row,
            'relations' => $this->relatedActivity($equipo),
            'terminal' => $this->terminalWelcome($row),
            'server_time' => now()->format('Y-m-d H:i:s'),
        ]);
    }

    public function createStream(Request $request, int $equipo): JsonResponse
    {
        if (($forbidden = $this->guardAccess($request)) !== null) {
            return $forbidden;
        }

        $row = $this->findMonitorRow($equipo);
        if ($row === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El equipo no existe o no esta disponible para video remoto.',
            ], 404);
        }

        $session = $this->streamStore->createSession($equipo, $request->user()?->id, [
            'viewer_name' => trim((string) ($request->user()?->username ?? $request->user()?->name ?? 'monitor')),
            'viewer_ip' => $request->ip(),
        ]);

        return response()->json([
            'ok' => true,
            'session' => $session,
        ]);
    }

    public function showStream(Request $request, int $equipo, string $session): JsonResponse
    {
        if (($forbidden = $this->guardAccess($request)) !== null) {
            return $forbidden;
        }

        $data = $this->streamStore->readSession($equipo, $session);
        if ($data === null) {
            return response()->json([
                'ok' => false,
                'message' => 'La sesion de video remoto ya no esta disponible.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'session' => $data,
        ]);
    }

    public function answerStream(Request $request, int $equipo, string $session): JsonResponse
    {
        if (($forbidden = $this->guardAccess($request)) !== null) {
            return $forbidden;
        }

        $payload = $request->validate([
            'answer' => ['required', 'array'],
        ]);

        $data = $this->streamStore->setAnswer($equipo, $session, $payload['answer']);
        if ($data === null) {
            return response()->json([
                'ok' => false,
                'message' => 'La sesion de video remoto ya no esta disponible.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'session' => $data,
        ]);
    }

    public function viewerCandidate(Request $request, int $equipo, string $session): JsonResponse
    {
        if (($forbidden = $this->guardAccess($request)) !== null) {
            return $forbidden;
        }

        $payload = $request->validate([
            'candidate' => ['required', 'array'],
        ]);

        $data = $this->streamStore->appendViewerCandidate($equipo, $session, $payload['candidate']);
        if ($data === null) {
            return response()->json([
                'ok' => false,
                'message' => 'La sesion de video remoto ya no esta disponible.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'count' => count((array) ($data['viewer_candidates'] ?? [])),
        ]);
    }

    public function closeStream(Request $request, int $equipo, string $session): JsonResponse
    {
        if (($forbidden = $this->guardAccess($request)) !== null) {
            return $forbidden;
        }

        $reason = trim((string) $request->input('reason', 'viewer_closed')) ?: 'viewer_closed';
        $data = $this->streamStore->closeSession($equipo, $session, $reason);
        if ($data === null) {
            return response()->json([
                'ok' => false,
                'message' => 'La sesion de video remoto ya no existe.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'session' => $data,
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
            'equipo' => $this->normalizeMonitorRow($updated),
        ]);
    }

    public function frame(Request $request, int $equipo)
    {
        if (($forbidden = $this->guardAccess($request)) !== null) {
            return $forbidden;
        }

        if ($this->findMonitorRow($equipo) === null) {
            return response($this->framePlaceholderSvg('Equipo no disponible'), 404, [
                'Content-Type' => 'image/svg+xml; charset=UTF-8',
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            ]);
        }

        $frame = $this->screenStore->readFrame($equipo);
        if ($frame === null) {
            return response($this->framePlaceholderSvg('Sin transmision visual'), 200, [
                'Content-Type' => 'image/svg+xml; charset=UTF-8',
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            ]);
        }

        return response($frame['contents'], 200, [
            'Content-Type' => (string) $frame['mime'],
            'Content-Length' => (string) strlen((string) $frame['contents']),
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    public function block(Request $request, int $equipo): JsonResponse
    {
        if (($forbidden = $this->guardAccess($request)) !== null) {
            return $forbidden;
        }

        if (trim((string) $request->input('confirmation', '')) !== 'CONFIRMAR') {
            return response()->json([
                'ok' => false,
                'message' => 'Para bloquear el acceso del equipo debes escribir CONFIRMAR en mayuscula.',
                'errors' => [
                    'confirmation' => ['Debes escribir CONFIRMAR exactamente.'],
                ],
            ], 422);
        }

        $updated = $this->setEquipoAccessState($request, $equipo, false);
        if ($updated === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El equipo no existe o no pudo bloquearse.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Acceso del equipo bloqueado.',
            'equipo' => $updated,
            'device_lock' => [
                'status' => 'blocked',
                'countdown' => PosEquipoRegistry::ACCESS_LOCK_COUNTDOWN_SECONDS,
            ],
        ]);
    }

    public function unblock(Request $request, int $equipo): JsonResponse
    {
        if (($forbidden = $this->guardAccess($request)) !== null) {
            return $forbidden;
        }

        $updated = $this->setEquipoAccessState($request, $equipo, true);
        if ($updated === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El equipo no existe o no pudo desbloquearse.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Acceso del equipo desbloqueado.',
            'equipo' => $updated,
        ]);
    }

    public function destroy(Request $request, int $equipo): JsonResponse
    {
        if (($forbidden = $this->guardAccess($request)) !== null) {
            return $forbidden;
        }

        if (trim((string) $request->input('confirmation', '')) !== 'CONFIRMAR') {
            return response()->json([
                'ok' => false,
                'message' => 'Para eliminar el equipo debes escribir CONFIRMAR en mayuscula.',
                'errors' => [
                    'confirmation' => ['Debes escribir CONFIRMAR exactamente.'],
                ],
            ], 422);
        }

        $row = $this->findMonitorRow($equipo);
        if ($row === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El equipo no existe o ya fue eliminado.',
            ], 404);
        }

        $relations = $this->relatedActivity($equipo);
        if ($relations !== []) {
            return response()->json([
                'ok' => false,
                'message' => 'El equipo tiene historial operativo o de auditoria. No se puede eliminar fisicamente; puedes bloquear su acceso.',
                'relations' => $relations,
                'can_block' => true,
            ], 409);
        }

        try {
            DB::transaction(function () use ($request, $equipo, $row): void {
                $this->markEquipoAsBlockedBeforeDelete($equipo);
                $this->equipoRegistry->queueAccessDirectiveForEquipo(
                    $equipo,
                    'deleted',
                    'Este equipo fue eliminado del registro de seguridad. La sesion se cerrara automaticamente en 10 segundos.',
                    'Equipo eliminado',
                    PosEquipoRegistry::ACCESS_LOCK_COUNTDOWN_SECONDS
                );
                $this->recordDeletedSnapshot($request, $equipo, $row);
                DB::table('pos_equipos')->where('id', '=', $equipo)->delete();
                $this->writeDeleteAudit($request, $equipo, $row);
            });
            $this->screenStore->clear($equipo);
            $this->streamStore->clearEquipo($equipo);
        } catch (\Throwable) {
            $this->equipoRegistry->clearAccessDirectiveForEquipo($equipo);
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo eliminar el equipo porque existen relaciones adicionales. Puedes bloquearlo para impedir nuevos accesos.',
                'relations' => $relations,
                'can_block' => true,
            ], 409);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Equipo eliminado definitivamente del registro.',
            'device_lock' => [
                'status' => 'deleted',
                'countdown' => PosEquipoRegistry::ACCESS_LOCK_COUNTDOWN_SECONDS,
            ],
        ]);
    }

    public function terminal(Request $request, int $equipo): JsonResponse
    {
        if (($forbidden = $this->guardAccess($request)) !== null) {
            return $forbidden;
        }

        $payload = $request->validate([
            'command' => ['required', 'string', 'max:240'],
        ], [
            'command.required' => 'Escribe un comando para la terminal BIS.',
            'command.max' => 'El comando no puede superar 240 caracteres.',
        ]);

        $row = $this->findMonitorRow($equipo);
        if ($row === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El equipo no existe o no esta disponible para terminal.',
            ], 404);
        }

        $result = $this->handleTerminalCommand($request, $equipo, (string) $payload['command'], $row);

        return response()->json([
            'ok' => true,
            'mode' => 'bis-terminal',
            'readonly_notice' => 'Terminal BIS ejecuta comandos administrativos permitidos. No abre shell remoto del sistema operativo.',
            'lines' => $result['lines'],
            'equipo' => $result['equipo'] ?? $this->findMonitorRow($equipo),
            'server_time' => now()->format('Y-m-d H:i:s'),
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

    private function normalizeMonitorRow(array $row): array
    {
        $stored = Str::lower(trim((string) ($row['estado'] ?? 'activo')));
        $runtime = Str::lower(trim((string) ($row['estado_runtime'] ?? 'inactivo')));
        $activeFlag = (bool) ($row['activo'] ?? true);
        $blocked = !$activeFlag || $stored === 'bloqueado';
        $effective = $blocked
            ? 'bloqueado'
            : ($runtime === 'activo' ? 'activo' : 'desconectado');
        $meta = isset($row['meta_json']) && is_array($row['meta_json']) ? $row['meta_json'] : [];
        $network = is_array($meta['network'] ?? null) ? $meta['network'] : [];
        $displayName = trim((string) ($row['nombre_visible'] ?? '')) !== ''
            ? trim((string) $row['nombre_visible'])
            : trim((string) ($row['nombre'] ?? 'Equipo de trabajo'));
        $currentIp = trim((string) ($row['ip_ultima'] ?? ''));
        if ($currentIp === '') {
            $currentIp = trim((string) ($network['best_ip'] ?? ''));
        }
        $preview = is_array($meta['live_preview'] ?? null) ? $meta['live_preview'] : [];

        return array_merge($row, [
            'id' => (int) ($row['id'] ?? 0),
            'nombre' => $displayName,
            'nombre_visible' => $displayName,
            'codigo' => trim((string) ($row['codigo'] ?? '')),
            'ip_ultima' => $currentIp !== '' ? $currentIp : null,
            'estado' => $stored,
            'estado_runtime' => $runtime,
            'estado_efectivo' => $effective,
            'estado_label' => $this->stateLabel($effective),
            'estado_badge' => match ($effective) {
                'activo' => 'is-success',
                'bloqueado' => 'is-danger',
                default => 'is-warning',
            },
            'activo' => $activeFlag,
            'bloqueado' => $blocked,
            'heartbeat_lag_label' => $this->secondsLabel($row['heartbeat_lag_seconds'] ?? null),
            'ip_source_label' => trim((string) ($network['source_label'] ?? '')) ?: null,
            'network_host' => trim((string) ($network['host'] ?? '')) ?: null,
            'network_tailnet_ip' => trim((string) ($network['tailnet_ip'] ?? '')) ?: null,
            'network_lan_ip' => trim((string) ($network['lan_ip'] ?? '')) ?: null,
            'visual' => [
                'screen' => trim((string) ($meta['screen'] ?? $meta['pantalla'] ?? 'Escritorio del equipo')),
                'route' => trim((string) ($meta['route'] ?? $meta['ruta'] ?? 'Sistema del equipo')),
                'activity' => trim((string) ($meta['activity'] ?? $meta['actividad'] ?? 'Sin actividad reportada')),
                'cart_total' => $meta['cart_total'] ?? $meta['total_carrito'] ?? null,
            ],
            'remote_preview' => [
                'available' => (bool) ($preview['available'] ?? false),
                'updated_at' => trim((string) ($preview['updated_at'] ?? '')) ?: null,
                'width' => isset($preview['width']) ? (int) $preview['width'] : null,
                'height' => isset($preview['height']) ? (int) $preview['height'] : null,
                'mime' => trim((string) ($preview['mime'] ?? '')) ?: null,
            ],
        ]);
    }

    private function buildSummary(\Illuminate\Support\Collection $rows): array
    {
        return [
            'total' => $rows->count(),
            'online' => $rows->where('estado_efectivo', 'activo')->count(),
            'blocked' => $rows->where('estado_efectivo', 'bloqueado')->count(),
            'offline' => $rows->where('estado_efectivo', 'desconectado')->count(),
            'permanent' => $rows->where('tipo_registro', PosEquipoRegistry::MODE_PERMANENTE)->count(),
            'guest' => $rows->where('tipo_registro', PosEquipoRegistry::MODE_INVITADO)->count(),
        ];
    }

    private function rowMatchesState(array $row, string $state): bool
    {
        return match ($state) {
            'activo' => ($row['estado_efectivo'] ?? '') === 'activo',
            'bloqueado' => ($row['estado_efectivo'] ?? '') === 'bloqueado',
            'desconectado', 'inactivo' => ($row['estado_efectivo'] ?? '') === 'desconectado',
            default => true,
        };
    }

    private function normalizeStateFilter(string $state): string
    {
        $value = Str::lower(trim($state));
        return in_array($value, ['activo', 'inactivo', 'desconectado', 'bloqueado'], true) ? $value : '';
    }

    private function stateLabel(string $state): string
    {
        return match ($state) {
            'activo' => 'En vivo',
            'bloqueado' => 'Bloqueado',
            default => 'Desconectado',
        };
    }

    private function secondsLabel(mixed $seconds): string
    {
        if ($seconds === null || $seconds === '') {
            return 'Sin latido';
        }
        $value = max(0, (int) $seconds);
        if ($value < 60) {
            return $value . ' s';
        }
        if ($value < 3600) {
            return floor($value / 60) . ' min';
        }

        return floor($value / 3600) . ' h';
    }

    private function findMonitorRow(int $equipo): ?array
    {
        if ($equipo <= 0) {
            return null;
        }

        $row = $this->equipoRegistry
            ->listForMonitor([])
            ->first(fn (array $item): bool => (int) ($item['id'] ?? 0) === $equipo);

        return is_array($row) ? $this->normalizeMonitorRow($row) : null;
    }

    private function setEquipoAccessState(Request $request, int $equipo, bool $allowed): ?array
    {
        if ($equipo <= 0 || !Schema::hasTable('pos_equipos')) {
            return null;
        }

        $columns = array_flip(Schema::getColumnListing('pos_equipos'));
        $exists = DB::table('pos_equipos')->where('id', '=', $equipo)->exists();
        if (!$exists) {
            return null;
        }

        $update = [];
        if (isset($columns['activo'])) {
            $update['activo'] = $allowed ? 1 : 0;
        }
        if (isset($columns['estado'])) {
            $update['estado'] = $allowed ? 'activo' : 'bloqueado';
        }
        if (!$allowed && isset($columns['session_scope_id'])) {
            $update['session_scope_id'] = null;
        }
        if (isset($columns['updated_at'])) {
            $update['updated_at'] = now();
        }

        if ($update === []) {
            return null;
        }

        DB::table('pos_equipos')->where('id', '=', $equipo)->update($update);
        if ($allowed) {
            $this->equipoRegistry->clearAccessDirectiveForEquipo($equipo);
        } else {
            $this->equipoRegistry->queueAccessDirectiveForEquipo(
                $equipo,
                'blocked',
                'El acceso de este equipo fue bloqueado desde monitoreo de seguridad. La sesion se cerrara automaticamente en 10 segundos.',
                'Equipo bloqueado',
                PosEquipoRegistry::ACCESS_LOCK_COUNTDOWN_SECONDS
            );
        }
        $this->writeAudit($request, $equipo, $allowed ? 'unblock' : 'block', [
            'allowed' => $allowed,
        ]);

        return $this->findMonitorRow($equipo);
    }

    private function relatedActivity(int $equipo): array
    {
        $definitions = [
            ['table' => 'ventas', 'column' => 'equipo_id', 'label' => 'Ventas registradas'],
            ['table' => 'pos_caja_sesiones', 'column' => 'equipo_id', 'label' => 'Sesiones de caja'],
            ['table' => 'pos_admin_requests', 'column' => 'requester_equipo_id', 'label' => 'Solicitudes administrativas'],
            ['table' => 'lector_remoto_eventos', 'column' => 'equipo_id', 'label' => 'Eventos de lector remoto'],
            ['table' => 'audit_log', 'column' => 'equipo_id', 'label' => 'Auditoria'],
        ];

        return collect($definitions)
            ->filter(fn (array $item): bool => Schema::hasTable($item['table']) && Schema::hasColumn($item['table'], $item['column']))
            ->map(fn (array $item): array => [
                'table' => $item['table'],
                'label' => $item['label'],
                'count' => (int) DB::table($item['table'])->where($item['column'], '=', $equipo)->count(),
            ])
            ->filter(static fn (array $item): bool => (int) $item['count'] > 0)
            ->values()
            ->all();
    }

    private function terminalWelcome(array $row): array
    {
        return [
            'BIS Terminal listo.',
            'Equipo: ' . ($row['nombre'] ?? 'Equipo de trabajo') . ' [' . ($row['codigo'] ?? 'sin codigo') . ']',
            'Modo seguro: comandos administrativos permitidos. Escribe ayuda.',
        ];
    }

    private function handleTerminalCommand(Request $request, int $equipo, string $command, array $row): array
    {
        $command = trim((string) preg_replace('/\s+/u', ' ', $command));
        $lower = Str::lower($command);
        [$verb, $argument] = array_pad(explode(' ', $command, 2), 2, '');
        $verb = Str::lower($verb);

        if (in_array($verb, ['ayuda', 'help', '?'], true)) {
            return ['lines' => [
                'Comandos disponibles:',
                'estado | ping | seguridad | auditar',
                'bloquear CONFIRMAR | desbloquear CONFIRMAR',
                'renombrar Nuevo nombre del equipo',
                'limpiar se ejecuta localmente en la consola.',
            ]];
        }

        if (in_array($verb, ['estado', 'status'], true)) {
            return ['lines' => [
                'Estado efectivo: ' . ($row['estado_label'] ?? 'Sin estado'),
                'Registro: ' . ($row['tipo_registro'] ?? 'permanente'),
                'Usuario: ' . (($row['owner_name'] ?? '') ?: 'Sin usuario asignado'),
                'Ultimo acceso: ' . (($row['ultimo_acceso_at'] ?? '') ?: 'sin registro'),
            ]];
        }

        if (in_array($verb, ['ping', 'latencia'], true)) {
            return ['lines' => [
                'Ultimo heartbeat: ' . (($row['ultimo_heartbeat_at'] ?? '') ?: 'sin latido'),
                'Retraso: ' . ($row['heartbeat_lag_label'] ?? 'Sin latido'),
                'Runtime: ' . ($row['estado_runtime'] ?? 'inactivo'),
            ]];
        }

        if (in_array($verb, ['seguridad', 'security'], true)) {
            return ['lines' => [
                'Acceso permitido: ' . (!empty($row['activo']) && empty($row['bloqueado']) ? 'si' : 'no'),
                'Session scope: ' . (($row['session_scope_id'] ?? '') ?: 'sin sesion vinculada'),
                'Fingerprint: ' . (($row['device_fingerprint'] ?? '') ?: 'sin huella'),
                'IP: ' . (($row['ip_ultima'] ?? '') ?: 'sin IP'),
            ]];
        }

        if ($verb === 'auditar') {
            $relations = $this->relatedActivity($equipo);
            $lines = [
                'Auditoria rapida del equipo.',
                'Relaciones detectadas: ' . count($relations),
            ];
            foreach ($relations as $relation) {
                $lines[] = '- ' . $relation['label'] . ': ' . $relation['count'];
            }
            return ['lines' => $lines];
        }

        if ($verb === 'bloquear') {
            if (trim($argument) !== 'CONFIRMAR') {
                return ['lines' => ['Bloqueo no ejecutado. Usa: bloquear CONFIRMAR']];
            }
            $updated = $this->setEquipoAccessState($request, $equipo, false);
            return [
                'lines' => ['Acceso bloqueado desde BIS Terminal.', 'Las conexiones del equipo deberan autenticarse de nuevo.'],
                'equipo' => $updated,
            ];
        }

        if ($verb === 'desbloquear') {
            if (trim($argument) !== 'CONFIRMAR') {
                return ['lines' => ['Desbloqueo no ejecutado. Usa: desbloquear CONFIRMAR']];
            }
            $updated = $this->setEquipoAccessState($request, $equipo, true);
            return [
                'lines' => ['Acceso desbloqueado desde BIS Terminal.', 'El equipo podra volver a conectarse y reportar actividad.'],
                'equipo' => $updated,
            ];
        }

        if ($verb === 'renombrar') {
            $name = trim($argument);
            if ($name === '') {
                return ['lines' => ['Indica un nombre. Ejemplo: renombrar Recepcion oficina principal']];
            }
            $updated = $this->equipoRegistry->updateDisplayName($equipo, $name, $request->user()?->id);
            $this->writeAudit($request, $equipo, 'rename-terminal', ['name' => $name]);
            return [
                'lines' => ['Nombre actualizado: ' . $name],
                'equipo' => $updated ? $this->normalizeMonitorRow($updated) : $this->findMonitorRow($equipo),
            ];
        }

        return ['lines' => [
            'Comando no permitido: ' . $lower,
            'Esta terminal no ejecuta comandos del sistema operativo. Escribe ayuda.',
        ]];
    }

    private function writeAudit(Request $request, int $equipo, string $action, array $payload = []): void
    {
        if (!Schema::hasTable('audit_log')) {
            return;
        }

        $monitorAction = Str::lower(trim($action)) ?: 'otros';
        $data = [
            'tabla' => 'pos_equipos',
            'registro_id' => $equipo,
            'accion' => $this->normalizeAuditAction($monitorAction),
            'usuario_id' => $request->user()?->id,
            'payload_json' => json_encode([
                'module' => 'inventario.equipos-monitor',
                'monitor_action' => $monitorAction,
            ] + $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            'detalles' => $this->monitorAuditDetail($monitorAction),
            'created_at' => now(),
        ];
        if (Schema::hasColumn('audit_log', 'equipo_id')) {
            $data['equipo_id'] = $equipo;
        }

        $columns = array_flip(Schema::getColumnListing('audit_log'));
        $insert = array_intersect_key($data, $columns);
        if ($insert !== []) {
            try {
                DB::table('audit_log')->insert($insert);
            } catch (\Throwable) {
                // La auditoria no debe romper el control de acceso del equipo.
            }
        }
    }

    /**
     * @param  array<string, mixed>|null  $snapshot
     */
    private function recordDeletedSnapshot(Request $request, int $equipo, ?array $snapshot): void
    {
        if (!Schema::hasTable('registros_eliminados')) {
            return;
        }

        $user = $request->user();
        $data = [
            'modulo' => 'inventario.equipos-monitor',
            'tabla' => 'pos_equipos',
            'registro_id' => $equipo,
            'registro_clave' => $snapshot['codigo'] ?? ('equipo-' . $equipo),
            'titulo' => $snapshot['nombre'] ?? ($snapshot['codigo'] ?? 'Equipo de trabajo'),
            'accion' => 'delete',
            'importancia' => 'alta',
            'motivo' => 'Eliminacion definitiva desde monitoreo de equipos.',
            'datos_json' => $snapshot !== null ? json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'relaciones_json' => json_encode([], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'eliminado_por_user_id' => $user ? (int) $user->id : null,
            'sucursal_id' => $snapshot['sucursal_id'] ?? ($user && isset($user->sucursal_id) ? $user->sucursal_id : null),
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            'eliminado_en' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $columns = array_flip(Schema::getColumnListing('registros_eliminados'));
        $insert = array_intersect_key($data, $columns);
        if ($insert !== []) {
            DB::table('registros_eliminados')->insert($insert);
        }
    }

    /**
     * @param  array<string, mixed>|null  $snapshot
     */
    private function writeDeleteAudit(Request $request, int $equipo, ?array $snapshot): void
    {
        if (!Schema::hasTable('audit_log')) {
            return;
        }

        $data = [
            'tabla' => 'pos_equipos',
            'registro_id' => $equipo,
            'accion' => 'delete',
            'usuario_id' => $request->user()?->id,
            'payload_json' => json_encode([
                'module' => 'inventario.equipos-monitor',
                'monitor_action' => 'delete',
                'record_id' => $equipo,
                'snapshot' => $snapshot,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            'detalles' => 'Equipo eliminado definitivamente desde monitoreo.',
            'created_at' => now(),
        ];

        $columns = array_flip(Schema::getColumnListing('audit_log'));
        $insert = array_intersect_key($data, $columns);
        if ($insert !== []) {
            try {
                DB::table('audit_log')->insert($insert);
            } catch (\Throwable) {
                // La auditoria no debe romper la eliminacion ya confirmada.
            }
        }
    }

    private function normalizeAuditAction(string $action): string
    {
        return match (Str::lower(trim($action))) {
            'insert', 'create', 'store' => 'insert',
            'delete', 'destroy', 'remove' => 'delete',
            'login' => 'login',
            'logout' => 'logout',
            'anulacion', 'annul', 'void' => 'anulacion',
            'block', 'unblock', 'rename', 'rename-terminal', 'terminal', 'update' => 'update',
            default => 'otros',
        };
    }

    private function monitorAuditDetail(string $action): string
    {
        return match (Str::lower(trim($action))) {
            'block' => 'Equipo bloqueado desde monitoreo de seguridad.',
            'unblock' => 'Equipo desbloqueado desde monitoreo de seguridad.',
            'rename-terminal' => 'Equipo renombrado desde la terminal de monitoreo.',
            'terminal' => 'Comando seguro ejecutado desde terminal de monitoreo.',
            default => 'Accion desde monitoreo de equipos.',
        };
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

    private function markEquipoAsBlockedBeforeDelete(int $equipoId): void
    {
        if ($equipoId <= 0 || !Schema::hasTable('pos_equipos')) {
            return;
        }

        $columns = array_flip(Schema::getColumnListing('pos_equipos'));
        $update = [];
        if (isset($columns['activo'])) {
            $update['activo'] = 0;
        }
        if (isset($columns['estado'])) {
            $update['estado'] = 'bloqueado';
        }
        if (isset($columns['session_scope_id'])) {
            $update['session_scope_id'] = null;
        }
        if (isset($columns['updated_at'])) {
            $update['updated_at'] = now();
        }

        if ($update !== []) {
            DB::table('pos_equipos')->where('id', '=', $equipoId)->update($update);
        }
    }

    private function framePlaceholderSvg(string $message): string
    {
        $text = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1280 720" role="img" aria-label="{$text}">
  <defs>
    <linearGradient id="bg" x1="0%" x2="100%" y1="0%" y2="100%">
      <stop offset="0%" stop-color="#0f172a" />
      <stop offset="100%" stop-color="#1e293b" />
    </linearGradient>
  </defs>
  <rect width="1280" height="720" rx="32" fill="url(#bg)" />
  <circle cx="150" cy="102" r="18" fill="#ef4444" />
  <circle cx="206" cy="102" r="18" fill="#f59e0b" />
  <circle cx="262" cy="102" r="18" fill="#22c55e" />
  <rect x="110" y="160" width="1060" height="430" rx="24" fill="#111827" stroke="#334155" stroke-width="2" />
  <text x="640" y="340" fill="#ffffff" font-family="Segoe UI, Arial, sans-serif" font-size="46" text-anchor="middle" font-weight="700">Vista remota BIS</text>
  <text x="640" y="404" fill="#94a3b8" font-family="Segoe UI, Arial, sans-serif" font-size="28" text-anchor="middle">{$text}</text>
  <text x="640" y="468" fill="#64748b" font-family="Segoe UI, Arial, sans-serif" font-size="24" text-anchor="middle">La imagen aparecera en cuanto el equipo envie una captura nueva.</text>
</svg>
SVG;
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
