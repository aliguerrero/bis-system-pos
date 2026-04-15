<?php

namespace App\Http\Controllers\Inventario;

use App\Http\Controllers\Controller;
use App\Support\PosAdminApprovalService;
use App\Support\PosEquipoRegistry;
use App\Support\UserAccessService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LectorRemotoController extends Controller
{
    private const ENLACE_TTL_MINUTES = 8;
    private const HEARTBEAT_TIMEOUT_SECONDS = 90;
    private const HEARTBEAT_REBIND_GRACE_SECONDS = 20;
    private const EVENT_RETENTION_HOURS = 24;

    /**
     * @var array<int, string>
     */
    private const ALLOWED_ROLE_NAMES = ['admin', 'supervisor', 'cajero', 'cajera', 'inventario'];

    public function __construct(
        private readonly PosEquipoRegistry $equipoRegistry,
        private readonly PosAdminApprovalService $posAdminApprovals,
        private readonly UserAccessService $userAccess
    ) {
    }

    public function index(Request $request): View
    {
        abort_if(!Schema::hasTable('lector_remoto_sesiones') || !Schema::hasTable('lector_remoto_eventos'), 503);
        abort_if(($forbidden = $this->guardAccess($request)) !== null, 403);

        $equipoActual = $this->equipoRegistry->resolve($request);

        return view('inventario.lector-remoto.index', [
            'equipoActual' => $equipoActual,
            'heartbeatTimeoutSeconds' => self::HEARTBEAT_TIMEOUT_SECONDS,
        ]);
    }

    public function equipos(Request $request): JsonResponse
    {
        if (($forbidden = $this->guardAccess($request)) !== null) {
            return $forbidden;
        }
        $this->expireStaleSessions();

        return response()->json([
            'equipos' => $this->equipoRegistry->listActive(),
            'equipo_actual' => $this->equipoRegistry->resolve($request),
        ]);
    }

    public function createSession(Request $request): JsonResponse
    {
        if (($forbidden = $this->guardAccess($request)) !== null) {
            return $forbidden;
        }
        $this->expireStaleSessions();

        $payload = $request->validate([
            'equipo_id' => ['required', 'integer', Rule::exists('pos_equipos', 'id')],
            'auto_apagado_minutos' => ['nullable', 'integer', 'between:1,10'],
        ], [
            'equipo_id.required' => 'Debes seleccionar un equipo destino.',
            'equipo_id.exists' => 'El equipo seleccionado no existe.',
            'auto_apagado_minutos.integer' => 'El autoapagado debe ser numerico.',
            'auto_apagado_minutos.between' => 'El autoapagado debe estar entre 1 y 10 minutos.',
        ]);

        $equipo = $this->equipoRegistry->resolveById((int) $payload['equipo_id']);
        if ($equipo === null || !($equipo['activo'] ?? true)) {
            return response()->json([
                'ok' => false,
                'message' => 'El equipo seleccionado esta inactivo o no existe.',
            ], 409);
        }

        $token = $this->generateSessionToken();
        $tokenHash = hash('sha256', $token);
        $codigo = $this->generatePairingCode();
        $user = $request->user();
        $autoApagado = isset($payload['auto_apagado_minutos'])
            ? (int) $payload['auto_apagado_minutos']
            : 2;

        $sessionId = DB::transaction(function () use ($equipo, $tokenHash, $codigo, $user, $autoApagado): int {
            DB::table('lector_remoto_sesiones')
                ->where('equipo_id', '=', (int) $equipo['id'])
                ->whereIn('estado', ['pendiente', 'conectado'])
                ->update([
                    'estado' => 'reemplazada',
                    'desconectado_en' => now(),
                    'updated_at' => now(),
                ]);

            return (int) DB::table('lector_remoto_sesiones')->insertGetId([
                'equipo_id' => (int) $equipo['id'],
                'creado_por_usuario_id' => $user ? (int) $user->id : null,
                'estado' => 'pendiente',
                'enlace_token_hash' => $tokenHash,
                'enlace_codigo' => $codigo,
                'enlace_expira_en' => now()->addMinutes(self::ENLACE_TTL_MINUTES),
                'auto_apagado_minutos' => max(1, min(10, $autoApagado)),
                'meta_json' => json_encode([
                    'origin' => 'inventario.lector-remoto',
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $session = $this->findSessionById($sessionId);
        $this->writeAudit($request, 'insert', $sessionId, [
            'equipo_id' => (int) $equipo['id'],
            'equipo_codigo' => (string) ($equipo['codigo'] ?? ''),
            'estado' => 'pendiente',
        ], 'Se genero una sesion de enlace para lector movil remoto.');

        $mobileLink = route('inventario.lector-remoto.index', [
            'enlace' => $token,
            'movil' => 1,
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Enlace generado. Escanea el QR desde el movil.',
            'session' => $this->mapSession($session),
            'pairing' => [
                'token' => $token,
                'codigo' => $codigo,
                'url' => $mobileLink,
                'expira_en_segundos' => self::ENLACE_TTL_MINUTES * 60,
            ],
        ], 201);
    }

    public function status(Request $request): JsonResponse
    {
        if (($forbidden = $this->guardAccess($request)) !== null) {
            return $forbidden;
        }
        $this->expireStaleSessions();

        $equipoId = $this->resolveEquipoIdForDesktop($request);
        if ($equipoId === null) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo resolver el equipo destino.',
            ], 422);
        }

        $session = $this->findLatestSessionForEquipo($equipoId, ['pendiente', 'conectado']);
        $events = DB::table('lector_remoto_eventos')
            ->where('equipo_id', '=', $equipoId)
            ->orderByDesc('id')
            ->limit(12)
            ->get(['id', 'codigo', 'simbologia', 'recibido_en'])
            ->map(static fn ($row): array => [
                'id' => (int) $row->id,
                'codigo' => trim((string) $row->codigo),
                'simbologia' => $row->simbologia !== null ? trim((string) $row->simbologia) : null,
                'recibido_en' => $row->recibido_en ? date('d/m/Y H:i:s', strtotime((string) $row->recibido_en)) : null,
            ])
            ->values();

        return response()->json([
            'ok' => true,
            'equipo' => $this->equipoRegistry->resolveById($equipoId),
            'session' => $this->mapSession($session),
            'events' => $events,
            'heartbeat_timeout_seconds' => self::HEARTBEAT_TIMEOUT_SECONDS,
        ]);
    }

    public function closeSession(Request $request): JsonResponse
    {
        if (($forbidden = $this->guardAccess($request)) !== null) {
            return $forbidden;
        }

        $payload = $request->validate([
            'session_id' => ['nullable', 'integer'],
            'equipo_id' => ['nullable', 'integer'],
        ]);

        $sessionId = isset($payload['session_id']) ? (int) $payload['session_id'] : 0;
        if ($sessionId <= 0) {
            $equipoId = isset($payload['equipo_id']) ? (int) $payload['equipo_id'] : $this->resolveEquipoIdForDesktop($request);
            if ($equipoId === null) {
                return response()->json([
                    'ok' => false,
                    'message' => 'No se pudo resolver la sesion activa para cerrar.',
                ], 422);
            }
            $active = $this->findLatestSessionForEquipo($equipoId, ['pendiente', 'conectado']);
            if ($active !== null) {
                $sessionId = (int) $active->id;
            }
        }

        if ($sessionId <= 0) {
            return response()->json([
                'ok' => true,
                'message' => 'No hay una sesion activa para cerrar.',
            ]);
        }

        DB::table('lector_remoto_sesiones')
            ->where('id', '=', $sessionId)
            ->whereIn('estado', ['pendiente', 'conectado'])
            ->update([
                'estado' => 'desconectado',
                'desconectado_en' => now(),
                'updated_at' => now(),
            ]);

        $this->writeAudit($request, 'update', $sessionId, [
            'estado' => 'desconectado',
            'motivo' => 'cierre_manual_escritorio',
        ], 'Sesion de lector remoto cerrada manualmente desde escritorio.');

        return response()->json([
            'ok' => true,
            'message' => 'Sesion cerrada correctamente.',
        ]);
    }

    public function connect(Request $request): JsonResponse
    {
        if (($forbidden = $this->guardAccess($request)) !== null) {
            return $forbidden;
        }
        $this->expireStaleSessions();

        $payload = $request->validate([
            'enlace_token' => ['nullable', 'string', 'min:12', 'max:120'],
            'enlace_codigo' => ['nullable', 'string', 'min:4', 'max:12'],
            'lector_token' => ['required', 'string', 'min:24', 'max:128'],
            'lector_dispositivo' => ['nullable', 'string', 'max:190'],
            'auto_apagado_minutos' => ['nullable', 'integer', 'between:1,10'],
        ], [
            'lector_token.required' => 'No se pudo identificar este lector movil.',
            'lector_token.min' => 'Token de lector invalido.',
            'auto_apagado_minutos.between' => 'El autoapagado debe estar entre 1 y 10 minutos.',
        ]);

        $enlaceToken = trim((string) ($payload['enlace_token'] ?? ''));
        $enlaceCode = Str::upper(trim((string) ($payload['enlace_codigo'] ?? '')));
        if ($enlaceToken === '' && $enlaceCode === '') {
            return response()->json([
                'ok' => false,
                'message' => 'Debes indicar token o codigo de enlace.',
            ], 422);
        }

        $session = $this->findSessionForConnect($enlaceToken, $enlaceCode);
        if ($session === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El enlace ya expiro o no existe.',
            ], 404);
        }

        $readerTokenHash = hash('sha256', trim((string) $payload['lector_token']));
        $user = $request->user();
        $autoApagado = isset($payload['auto_apagado_minutos'])
            ? (int) $payload['auto_apagado_minutos']
            : (int) ($session->auto_apagado_minutos ?? 2);

        $connectResult = DB::transaction(function () use ($session, $readerTokenHash, $payload, $user, $autoApagado) {
            $locked = DB::table('lector_remoto_sesiones')
                ->where('id', '=', (int) $session->id)
                ->lockForUpdate()
                ->first();
            if ($locked === null) {
                return ['error' => 'La sesion de enlace no existe.', 'status' => 404];
            }

            $estado = trim((string) $locked->estado);
            if (!in_array($estado, ['pendiente', 'conectado'], true)) {
                return ['error' => 'El enlace ya no esta disponible.', 'status' => 409];
            }

            if ($locked->enlace_expira_en !== null && strtotime((string) $locked->enlace_expira_en) < time()) {
                DB::table('lector_remoto_sesiones')
                    ->where('id', '=', (int) $locked->id)
                    ->update([
                        'estado' => 'expirada',
                        'updated_at' => now(),
                    ]);

                return ['error' => 'El enlace expiro. Genera uno nuevo.', 'status' => 409];
            }

            $otherIds = DB::table('lector_remoto_sesiones')
                ->where('equipo_id', '=', (int) $locked->equipo_id)
                ->where('id', '<>', (int) $locked->id)
                ->where('estado', '=', 'conectado')
                ->lockForUpdate()
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->filter(static fn (int $id): bool => $id > 0)
                ->values()
                ->all();

            if ($otherIds !== []) {
                // El escritorio genero este enlace explicitamente: cualquier sesion conectada
                // previa del mismo equipo debe reemplazarse para evitar conflictos falsos.
                DB::table('lector_remoto_sesiones')
                    ->whereIn('id', $otherIds)
                    ->update([
                        'estado' => 'reemplazada',
                        'desconectado_en' => now(),
                        'updated_at' => now(),
                    ]);
            }

            DB::table('lector_remoto_sesiones')
                ->where('id', '=', (int) $locked->id)
                ->update([
                    'estado' => 'conectado',
                    'lector_token_hash' => $readerTokenHash,
                    'lector_dispositivo' => Str::limit((string) ($payload['lector_dispositivo'] ?? ''), 190, ''),
                    'lector_usuario_id' => $user ? (int) $user->id : null,
                    'auto_apagado_minutos' => max(1, min(10, $autoApagado)),
                    'conectado_en' => $locked->conectado_en ?? now(),
                    'ultimo_heartbeat_en' => now(),
                    'desconectado_en' => null,
                    'updated_at' => now(),
                ]);

            return ['ok' => true];
        });

        if (!isset($connectResult['ok'])) {
            return response()->json([
                'ok' => false,
                'message' => (string) ($connectResult['error'] ?? 'No se pudo conectar el lector.'),
            ], (int) ($connectResult['status'] ?? 409));
        }

        $connected = $this->findSessionById((int) $session->id);
        $this->writeAudit($request, 'update', (int) $session->id, [
            'estado' => 'conectado',
            'equipo_id' => (int) $session->equipo_id,
        ], 'Lector movil enlazado correctamente.');

        return response()->json([
            'ok' => true,
            'message' => 'Lector movil conectado.',
            'session' => $this->mapSession($connected),
            'heartbeat_timeout_seconds' => self::HEARTBEAT_TIMEOUT_SECONDS,
        ]);
    }

    public function heartbeat(Request $request): JsonResponse
    {
        if (($forbidden = $this->guardAccess($request)) !== null) {
            return $forbidden;
        }

        $payload = $request->validate([
            'session_id' => ['required', 'integer'],
            'lector_token' => ['required', 'string', 'min:24', 'max:128'],
            'auto_apagado_minutos' => ['nullable', 'integer', 'between:1,10'],
        ]);

        $sessionId = (int) $payload['session_id'];
        $readerHash = hash('sha256', trim((string) $payload['lector_token']));
        $autoApagado = isset($payload['auto_apagado_minutos']) ? (int) $payload['auto_apagado_minutos'] : null;

        $updateData = [
            'ultimo_heartbeat_en' => now(),
            'updated_at' => now(),
        ];
        if ($autoApagado !== null) {
            $updateData['auto_apagado_minutos'] = max(1, min(10, $autoApagado));
        }

        $result = DB::transaction(function () use ($sessionId, $readerHash, $updateData): array {
            $session = DB::table('lector_remoto_sesiones')
                ->where('id', '=', $sessionId)
                ->lockForUpdate()
                ->first(['id', 'estado', 'lector_token_hash', 'conectado_en', 'ultimo_heartbeat_en']);
            if ($session === null) {
                return [
                    'ok' => false,
                    'status' => 409,
                    'message' => 'La sesion de lector no esta activa o pertenece a otro dispositivo.',
                ];
            }

            $status = Str::lower(trim((string) ($session->estado ?? '')));
            if ($status !== 'conectado') {
                return [
                    'ok' => false,
                    'status' => 409,
                    'message' => 'La sesion de lector no esta activa o pertenece a otro dispositivo.',
                ];
            }

            $storedHash = trim((string) ($session->lector_token_hash ?? ''));
            $sameToken = $storedHash !== '' && hash_equals($storedHash, $readerHash);
            $allowRebind = false;
            if (!$sameToken) {
                $heartbeatAt = $session->ultimo_heartbeat_en ? strtotime((string) $session->ultimo_heartbeat_en) : null;
                $connectedAt = $session->conectado_en ? strtotime((string) $session->conectado_en) : null;
                $referenceAt = $heartbeatAt ?? $connectedAt;
                if ($referenceAt !== null) {
                    $lag = max(0, time() - $referenceAt);
                    $allowRebind = $lag <= self::HEARTBEAT_REBIND_GRACE_SECONDS;
                }
            }

            if (!$sameToken && !$allowRebind) {
                return [
                    'ok' => false,
                    'status' => 409,
                    'message' => 'La sesion de lector no esta activa o pertenece a otro dispositivo.',
                ];
            }

            $payload = $updateData;
            if (!$sameToken && $allowRebind) {
                $payload['lector_token_hash'] = $readerHash;
            }

            DB::table('lector_remoto_sesiones')
                ->where('id', '=', $sessionId)
                ->update($payload);

            return [
                'ok' => true,
                'rebound' => !$sameToken && $allowRebind,
            ];
        });

        if (!($result['ok'] ?? false)) {
            return response()->json([
                'ok' => false,
                'message' => (string) ($result['message'] ?? 'La sesion de lector no esta activa o pertenece a otro dispositivo.'),
            ], (int) ($result['status'] ?? 409));
        }

        if (($result['rebound'] ?? false) === true) {
            $this->writeAudit($request, 'update', $sessionId, [
                'estado' => 'conectado',
                'motivo' => 'heartbeat_rebind',
            ], 'Heartbeat con token reconciliado durante la ventana de gracia.');
        }

        return response()->json([
            'ok' => true,
            'heartbeat_timeout_seconds' => self::HEARTBEAT_TIMEOUT_SECONDS,
        ]);
    }

    public function scan(Request $request): JsonResponse
    {
        if (($forbidden = $this->guardAccess($request)) !== null) {
            return $forbidden;
        }

        $payload = $request->validate([
            'session_id' => ['required', 'integer'],
            'lector_token' => ['required', 'string', 'min:24', 'max:128'],
            'scan_uuid' => ['required', 'string', 'min:8', 'max:64'],
            'codigo' => ['required', 'string', 'min:2', 'max:255'],
            'simbologia' => ['nullable', 'string', 'max:40'],
        ]);

        $sessionId = (int) $payload['session_id'];
        $readerHash = hash('sha256', trim((string) $payload['lector_token']));
        $session = DB::table('lector_remoto_sesiones')
            ->where('id', '=', $sessionId)
            ->where('estado', '=', 'conectado')
            ->where('lector_token_hash', '=', $readerHash)
            ->first(['id', 'equipo_id', 'lector_usuario_id']);
        if ($session === null) {
            return response()->json([
                'ok' => false,
                'message' => 'La sesion de lector no esta activa.',
            ], 409);
        }

        try {
            $eventId = (int) DB::table('lector_remoto_eventos')->insertGetId([
                'sesion_id' => (int) $session->id,
                'equipo_id' => (int) $session->equipo_id,
                'lector_usuario_id' => $session->lector_usuario_id !== null ? (int) $session->lector_usuario_id : null,
                'escaneo_uuid' => Str::lower(trim((string) $payload['scan_uuid'])),
                'codigo' => trim((string) $payload['codigo']),
                'simbologia' => isset($payload['simbologia']) ? Str::lower(trim((string) $payload['simbologia'])) : null,
                'recibido_en' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (QueryException $exception) {
            $message = Str::lower(trim((string) ($exception->errorInfo[2] ?? '')));
            if (str_contains($message, 'uniq_lector_evento_uuid')) {
                DB::table('lector_remoto_sesiones')
                    ->where('id', '=', (int) $session->id)
                    ->update([
                        'ultimo_heartbeat_en' => now(),
                        'updated_at' => now(),
                    ]);

                return response()->json([
                    'ok' => true,
                    'duplicate' => true,
                ]);
            }

            throw $exception;
        }

        DB::table('lector_remoto_sesiones')
            ->where('id', '=', (int) $session->id)
            ->update([
                'ultimo_heartbeat_en' => now(),
                'updated_at' => now(),
            ]);

        return response()->json([
            'ok' => true,
            'event_id' => $eventId,
        ], 201);
    }

    public function disconnect(Request $request): JsonResponse
    {
        if (($forbidden = $this->guardAccess($request)) !== null) {
            return $forbidden;
        }

        $payload = $request->validate([
            'session_id' => ['required', 'integer'],
            'lector_token' => ['required', 'string', 'min:24', 'max:128'],
        ]);

        $sessionId = (int) $payload['session_id'];
        $readerHash = hash('sha256', trim((string) $payload['lector_token']));

        $updated = DB::table('lector_remoto_sesiones')
            ->where('id', '=', $sessionId)
            ->where('lector_token_hash', '=', $readerHash)
            ->whereIn('estado', ['pendiente', 'conectado'])
            ->update([
                'estado' => 'desconectado',
                'desconectado_en' => now(),
                'updated_at' => now(),
            ]);

        if ($updated <= 0) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro una sesion activa para este lector.',
            ], 404);
        }

        $this->writeAudit($request, 'update', $sessionId, [
            'estado' => 'desconectado',
            'motivo' => 'cierre_manual_movil',
        ], 'Lector movil remoto desconectado desde el dispositivo.');

        return response()->json([
            'ok' => true,
            'message' => 'Lector desconectado.',
        ]);
    }

    public function desktopEvents(Request $request): JsonResponse
    {
        if (($forbidden = $this->guardAccess($request)) !== null) {
            return $forbidden;
        }
        $this->expireStaleSessions();
        $this->cleanupOldEvents();

        $equipoId = $this->resolveEquipoIdForDesktop($request);
        if ($equipoId === null) {
            return response()->json([
                'ok' => true,
                'equipo' => null,
                'session' => null,
                'events' => [],
                'heartbeat_timeout_seconds' => self::HEARTBEAT_TIMEOUT_SECONDS,
                'message' => 'No hay equipo de escritorio asociado a esta sesion.',
            ]);
        }

        $afterId = max(0, (int) $request->query('after_id', 0));
        $limit = max(1, min(80, (int) $request->query('limit', 40)));

        $session = $this->findLatestSessionForEquipo($equipoId, ['conectado']);
        if ($session === null) {
            return response()->json([
                'ok' => true,
                'equipo' => $this->equipoRegistry->resolveById($equipoId),
                'session' => null,
                'events' => [],
                'heartbeat_timeout_seconds' => self::HEARTBEAT_TIMEOUT_SECONDS,
            ]);
        }

        $events = DB::table('lector_remoto_eventos')
            ->where('equipo_id', '=', $equipoId)
            ->where('sesion_id', '=', (int) $session->id)
            ->whereNull('entregado_en')
            ->where('id', '>', $afterId)
            ->orderBy('id')
            ->limit($limit)
            ->get(['id', 'sesion_id', 'codigo', 'simbologia', 'recibido_en']);

        $eventIds = [];
        $rows = $events->map(function ($row) use (&$eventIds): array {
            $eventIds[] = (int) $row->id;

            return [
                'id' => (int) $row->id,
                'session_id' => (int) $row->sesion_id,
                'codigo' => trim((string) $row->codigo),
                'simbologia' => $row->simbologia !== null ? trim((string) $row->simbologia) : null,
                'recibido_en' => $row->recibido_en ? date('Y-m-d H:i:s', strtotime((string) $row->recibido_en)) : null,
            ];
        })->values();

        if ($eventIds !== []) {
            DB::table('lector_remoto_eventos')
                ->whereIn('id', $eventIds)
                ->whereNull('entregado_en')
                ->update([
                    'entregado_en' => now(),
                    'updated_at' => now(),
                ]);
        }

        return response()->json([
            'ok' => true,
            'equipo' => $this->equipoRegistry->resolveById($equipoId),
            'session' => $this->mapSession($session),
            'events' => $rows,
            'heartbeat_timeout_seconds' => self::HEARTBEAT_TIMEOUT_SECONDS,
        ]);
    }

    private function resolveEquipoIdForDesktop(Request $request): ?int
    {
        $explicit = (int) $request->query('equipo_id', 0);
        if ($explicit > 0) {
            return $explicit;
        }

        $current = $this->equipoRegistry->resolve($request);
        if ($current !== null && isset($current['id'])) {
            return (int) $current['id'];
        }

        return null;
    }

    /**
     * @return object|null
     */
    private function findSessionById(int $sessionId)
    {
        if ($sessionId <= 0) {
            return null;
        }

        return DB::table('lector_remoto_sesiones as s')
            ->join('pos_equipos as e', 'e.id', '=', 's.equipo_id')
            ->where('s.id', '=', $sessionId)
            ->first([
                's.id',
                's.equipo_id',
                's.estado',
                's.enlace_codigo',
                's.enlace_expira_en',
                's.conectado_en',
                's.ultimo_heartbeat_en',
                's.desconectado_en',
                's.auto_apagado_minutos',
                's.lector_dispositivo',
                'e.codigo as equipo_codigo',
                'e.nombre as equipo_nombre',
            ]);
    }

    /**
     * @param  array<int, string>  $states
     * @return object|null
     */
    private function findLatestSessionForEquipo(int $equipoId, array $states = ['pendiente', 'conectado'])
    {
        if ($equipoId <= 0) {
            return null;
        }

        return DB::table('lector_remoto_sesiones as s')
            ->join('pos_equipos as e', 'e.id', '=', 's.equipo_id')
            ->where('s.equipo_id', '=', $equipoId)
            ->whereIn('s.estado', $states)
            ->orderByDesc('s.id')
            ->first([
                's.id',
                's.equipo_id',
                's.estado',
                's.enlace_codigo',
                's.enlace_expira_en',
                's.conectado_en',
                's.ultimo_heartbeat_en',
                's.desconectado_en',
                's.auto_apagado_minutos',
                's.lector_dispositivo',
                'e.codigo as equipo_codigo',
                'e.nombre as equipo_nombre',
            ]);
    }

    /**
     * @return object|null
     */
    private function findSessionForConnect(string $token, string $code)
    {
        $query = DB::table('lector_remoto_sesiones');
        if ($token !== '') {
            $query->where('enlace_token_hash', '=', hash('sha256', $token));
        } else {
            $query->where('enlace_codigo', '=', $code);
        }

        return $query
            ->orderByDesc('id')
            ->first([
                'id',
                'equipo_id',
                'estado',
                'enlace_expira_en',
                'auto_apagado_minutos',
            ]);
    }

    /**
     * @param  object|null  $session
     * @return array<string, mixed>|null
     */
    private function mapSession($session): ?array
    {
        if ($session === null) {
            return null;
        }

        $heartbeatAt = $session->ultimo_heartbeat_en ? strtotime((string) $session->ultimo_heartbeat_en) : null;
        $heartbeatLag = $heartbeatAt !== null ? max(0, time() - $heartbeatAt) : null;

        return [
            'id' => (int) $session->id,
            'equipo_id' => (int) $session->equipo_id,
            'equipo_codigo' => trim((string) ($session->equipo_codigo ?? '')),
            'equipo_nombre' => trim((string) ($session->equipo_nombre ?? '')),
            'estado' => trim((string) $session->estado),
            'enlace_codigo' => trim((string) ($session->enlace_codigo ?? '')),
            'enlace_expira_en' => $session->enlace_expira_en ? date('Y-m-d H:i:s', strtotime((string) $session->enlace_expira_en)) : null,
            'conectado_en' => $session->conectado_en ? date('Y-m-d H:i:s', strtotime((string) $session->conectado_en)) : null,
            'ultimo_heartbeat_en' => $session->ultimo_heartbeat_en ? date('Y-m-d H:i:s', strtotime((string) $session->ultimo_heartbeat_en)) : null,
            'heartbeat_lag_seconds' => $heartbeatLag,
            'desconectado_en' => $session->desconectado_en ? date('Y-m-d H:i:s', strtotime((string) $session->desconectado_en)) : null,
            'lector_dispositivo' => $session->lector_dispositivo !== null ? trim((string) $session->lector_dispositivo) : null,
            'auto_apagado_minutos' => (int) ($session->auto_apagado_minutos ?? 2),
        ];
    }

    private function expireStaleSessions(): void
    {
        if (!Schema::hasTable('lector_remoto_sesiones')) {
            return;
        }

        $threshold = now()->subSeconds(self::HEARTBEAT_TIMEOUT_SECONDS);

        DB::table('lector_remoto_sesiones')
            ->where('estado', '=', 'pendiente')
            ->whereNotNull('enlace_expira_en')
            ->where('enlace_expira_en', '<', now())
            ->update([
                'estado' => 'expirada',
                'updated_at' => now(),
            ]);

        DB::table('lector_remoto_sesiones')
            ->where('estado', '=', 'conectado')
            ->where(function ($builder) use ($threshold): void {
                $builder
                    ->where(function ($sub) use ($threshold): void {
                        $sub->whereNotNull('ultimo_heartbeat_en')
                            ->where('ultimo_heartbeat_en', '<', $threshold);
                    })
                    ->orWhere(function ($sub) use ($threshold): void {
                        $sub->whereNull('ultimo_heartbeat_en')
                            ->whereNotNull('conectado_en')
                            ->where('conectado_en', '<', $threshold);
                    });
            })
            ->update([
                'estado' => 'desconectado',
                'desconectado_en' => now(),
                'updated_at' => now(),
            ]);
    }

    private function cleanupOldEvents(): void
    {
        if (!Schema::hasTable('lector_remoto_eventos')) {
            return;
        }

        DB::table('lector_remoto_eventos')
            ->where('created_at', '<', now()->subHours(self::EVENT_RETENTION_HOURS))
            ->delete();
    }

    private function generateSessionToken(): string
    {
        return Str::upper(Str::random(48));
    }

    private function generatePairingCode(): string
    {
        return Str::upper(Str::random(8));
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

        $roles = $this->userAccess->resolveRoleNamesForUser($user);
        if ($roles === []) {
            return null;
        }

        if ($this->userAccess->hasAnyRole($roles, ['admin', 'supervisor', 'inventario'])) {
            return null;
        }

        if ($this->userAccess->hasAnyRole($roles, ['cajero', 'cajera'])) {
            $equipoId = $this->resolveApprovalEquipoId($request);
            if ($this->posAdminApprovals->hasActiveApprovedScannerAccess((int) $user->id, $equipoId)) {
                return null;
            }

            return response()->json([
                'ok' => false,
                'message' => 'Este enlace remoto requiere aprobacion vigente de un administrador.',
            ], 403);
        }

        return response()->json([
            'ok' => false,
            'message' => 'No tienes permisos para usar el modulo de lector remoto.',
        ], 403);
    }

    private function resolveApprovalEquipoId(Request $request): ?int
    {
        $bodyId = (int) $request->input('equipo_id', 0);
        if ($bodyId > 0) {
            return $bodyId;
        }

        $queryId = (int) $request->query('equipo_id', 0);
        if ($queryId > 0) {
            return $queryId;
        }

        $equipo = $this->equipoRegistry->resolve($request);

        return $equipo !== null && isset($equipo['id']) ? (int) $equipo['id'] : null;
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

    /**
     * @param  array<string, mixed>  $payload
     */
    private function writeAudit(Request $request, string $action, int $recordId, array $payload, string $detail): void
    {
        if (!Schema::hasTable('audit_log')) {
            return;
        }

        $user = $request->user();
        $userId = $user ? (int) $user->id : null;
        $insert = [
            'tabla' => 'lector_remoto_sesiones',
            'registro_id' => $recordId,
            'accion' => Str::lower(trim($action)),
            'usuario_id' => $userId,
            'sucursal_id' => $user && isset($user->sucursal_id) ? $user->sucursal_id : null,
            'payload_json' => json_encode(array_merge([
                'module' => 'inventario.lector-remoto',
                'route' => $request->path(),
                'method' => $request->method(),
            ], $payload), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            'detalles' => $detail,
            'created_at' => now(),
        ];

        $columns = array_flip(Schema::getColumnListing('audit_log'));
        if (isset($columns['equipo_id'])) {
            $equipo = $this->equipoRegistry->resolve($request);
            $insert['equipo_id'] = $equipo !== null && isset($equipo['id']) ? (int) $equipo['id'] : null;
        }

        $filtered = array_intersect_key($insert, $columns);
        if ($filtered === []) {
            return;
        }

        DB::table('audit_log')->insert($filtered);
    }
}
