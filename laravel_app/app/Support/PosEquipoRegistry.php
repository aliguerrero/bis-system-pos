<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\IpUtils;

class PosEquipoRegistry
{
    public const HEADER_NAME = 'X-POS-EQUIPO';
    public const MODE_PERMANENTE = 'permanente';
    public const MODE_INVITADO = 'invitado';
    public const HEARTBEAT_ACTIVE_SECONDS = 140;
    public const ACCESS_LOCK_COUNTDOWN_SECONDS = 10;
    private const ACCESS_DIRECTIVE_CACHE_PREFIX = 'pos_equipo_access_directive:';
    private const ACCESS_DIRECTIVE_TTL_SECONDS = 1800;

    public function extractToken(Request $request): ?string
    {
        $candidates = [
            $request->headers->get(self::HEADER_NAME),
            $request->header(self::HEADER_NAME),
            $request->input('pos_equipo_token'),
            $request->query('pos_equipo_token'),
            $request->session()->get('pos_equipo_token'),
            $request->cookie('pos_equipo_token'),
        ];

        foreach ($candidates as $candidate) {
            $token = trim((string) $candidate);
            if ($this->isValidToken($token)) {
                return $token;
            }
        }

        return null;
    }

    /**
     * Resuelve el equipo actual a partir del request, pero NO lo crea si no existe.
     * @return array<string, mixed>|null
     */
    public function resolve(Request $request): ?array
    {
        if (!Schema::hasTable('pos_equipos')) {
            return null;
        }

        $token = $this->extractToken($request);
        if ($token === null) {
            return null;
        }

        $columns = array_flip(Schema::getColumnListing('pos_equipos'));
        $tokenHash = hash('sha256', $token);

        $existing = $this->findByTokenHash($tokenHash, $columns);
        if ($existing !== null) {
            $directive = $this->resolveAccessDirectiveForEquipo($existing, $tokenHash);
            if ($directive !== null) {
                $this->applyAccessDirectiveToRequest($request, $directive);
                return null;
            }
            $resolved = $this->resolveById((int) $existing['id']);
            if ($resolved === null) {
                return null;
            }
            if (!$this->assertSingleSessionAccess($request, $resolved)) {
                return null;
            }

            return $this->refreshPresenceForExistingEquipo($request, $resolved, $columns);
        }

        $directive = $this->resolveCachedAccessDirective($tokenHash);
        if ($directive !== null) {
            $this->applyAccessDirectiveToRequest($request, $directive);
            return null;
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function resolveAccessDirective(Request $request): ?array
    {
        $token = $this->extractToken($request);
        if ($token === null) {
            return null;
        }

        $directive = $this->resolveAccessDirectiveForTokenHash(hash('sha256', $token));
        if ($directive !== null) {
            $this->applyAccessDirectiveToRequest($request, $directive);
        }

        return $directive;
    }

    public function queueAccessDirectiveForEquipo(
        int $equipoId,
        string $status,
        ?string $message = null,
        ?string $title = null,
        int $countdown = self::ACCESS_LOCK_COUNTDOWN_SECONDS
    ): void {
        if ($equipoId <= 0 || !Schema::hasTable('pos_equipos') || !Schema::hasColumn('pos_equipos', 'token_hash')) {
            return;
        }

        $row = DB::table('pos_equipos')
            ->where('id', '=', $equipoId)
            ->first(['id', 'codigo', 'nombre', 'nombre_visible', 'token_hash']);
        if ($row === null) {
            return;
        }

        $tokenHash = trim((string) ($row->token_hash ?? ''));
        $normalizedStatus = $this->normalizeAccessDirectiveStatus($status);
        if ($tokenHash === '' || $normalizedStatus === null) {
            return;
        }

        $equipoNombre = trim((string) ($row->nombre_visible ?? ''));
        if ($equipoNombre === '') {
            $equipoNombre = trim((string) ($row->nombre ?? ''));
        }

        $payload = [
            'status' => $normalizedStatus,
            'reason' => $normalizedStatus,
            'title' => trim((string) $title) !== ''
                ? trim((string) $title)
                : $this->defaultAccessDirectiveTitle($normalizedStatus),
            'message' => trim((string) $message) !== ''
                ? trim((string) $message)
                : $this->defaultAccessDirectiveMessage($normalizedStatus),
            'countdown' => max(1, $countdown),
            'equipo_id' => (int) $row->id,
            'equipo_codigo' => trim((string) ($row->codigo ?? '')) ?: null,
            'equipo_nombre' => $equipoNombre !== '' ? $equipoNombre : null,
            'created_at' => now()->format('Y-m-d H:i:s'),
            'expires_at' => now()->addSeconds(self::ACCESS_DIRECTIVE_TTL_SECONDS)->format('Y-m-d H:i:s'),
        ];

        $this->safeWriteAccessDirectivePayload(
            $this->buildAccessDirectiveCacheKey($tokenHash),
            $payload,
            self::ACCESS_DIRECTIVE_TTL_SECONDS
        );
    }

    public function clearAccessDirectiveForEquipo(int $equipoId): void
    {
        if ($equipoId <= 0 || !Schema::hasTable('pos_equipos') || !Schema::hasColumn('pos_equipos', 'token_hash')) {
            return;
        }

        $tokenHash = trim((string) DB::table('pos_equipos')
            ->where('id', '=', $equipoId)
            ->value('token_hash'));
        if ($tokenHash === '') {
            return;
        }

        $this->safeForgetAccessDirectivePayload($this->buildAccessDirectiveCacheKey($tokenHash));
    }

    /**
     * Intenta recuperar un equipo permanente cuando se perdio la cookie/token local.
     * Solo recupera si la coincidencia tecnica es unica para evitar enlazar otra caja.
     *
     * @return array{token:string,equipo:array<string,mixed>}|null
     */
    public function recoverPermanentDeviceForRequest(
        Request $request,
        ?int $ownerUserId = null,
        bool $ignoreFeatureFlag = false
    ): ?array
    {
        if (!$ignoreFeatureFlag && !$this->isAutomaticPermanentRecoveryEnabled()) {
            return null;
        }

        $candidates = $this->findRecoveryCandidatesForRequest($request, $ownerUserId, 2);
        if (count($candidates) !== 1) {
            return null;
        }

        $candidateId = (int) ($candidates[0]['id'] ?? 0);
        if ($candidateId <= 0) {
            return null;
        }

        return $this->recoverPermanentDeviceByIdForRequest($request, $candidateId, $ownerUserId);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function listRecoverablePermanentDevices(?int $ownerUserId = null, ?int $branchId = null): Collection
    {
        if (!Schema::hasTable('pos_equipos')) {
            return collect();
        }

        $columns = array_flip(Schema::getColumnListing('pos_equipos'));
        $query = DB::table('pos_equipos');
        if (isset($columns['tipo_registro'])) {
            $query->where('tipo_registro', '=', self::MODE_PERMANENTE);
        }
        if (isset($columns['activo'])) {
            $query->where('activo', '=', 1);
        }
        if (isset($columns['eliminado_en'])) {
            $query->whereNull('eliminado_en');
        }
        if ($branchId !== null && $branchId > 0 && isset($columns['sucursal_id'])) {
            $query->where('sucursal_id', '=', $branchId);
        }
        if (isset($columns['owner_user_id']) && $ownerUserId !== null && $ownerUserId > 0) {
            $query->orderByRaw('CASE WHEN owner_user_id = ? THEN 0 ELSE 1 END', [$ownerUserId]);
        }

        return $query
            ->orderByDesc('ultimo_acceso_at')
            ->orderBy('nombre')
            ->get($this->buildSelectColumns($columns))
            ->map(fn ($row): array => $this->mapRow($row, $columns))
            ->values();
    }

    /**
     * @return array{token:string,equipo:array<string,mixed>}|null
     */
    public function recoverPermanentDeviceByIdForRequest(Request $request, int $equipoId, ?int $ownerUserId = null): ?array
    {
        if ($equipoId <= 0 || !Schema::hasTable('pos_equipos')) {
            return null;
        }

        $columns = array_flip(Schema::getColumnListing('pos_equipos'));
        if (!isset($columns['token_hash'])) {
            return null;
        }

        $query = DB::table('pos_equipos')->where('id', '=', $equipoId);
        if (isset($columns['tipo_registro'])) {
            $query->where('tipo_registro', '=', self::MODE_PERMANENTE);
        }
        if (isset($columns['eliminado_en'])) {
            $query->whereNull('eliminado_en');
        }

        $row = $query->first($this->buildSelectColumns($columns));
        if ($row === null) {
            return null;
        }

        $candidate = $this->mapRow($row, $columns);
        $isDeleted = isset($columns['eliminado_en']) && $candidate['eliminado_en'] !== null;
        $isActive = !isset($columns['activo']) || (bool) ($candidate['activo'] ?? true);
        if ($isDeleted || !$isActive) {
            return null;
        }

        if (!$this->assertSingleSessionAccess($request, $candidate)) {
            return null;
        }

        $newToken = bin2hex(random_bytes(32));
        $update = $this->buildPresenceUpdate($request, $columns, is_array($candidate['meta_json'] ?? null) ? $candidate['meta_json'] : null);
        $update['token_hash'] = hash('sha256', $newToken);
        if (isset($columns['owner_user_id']) && $ownerUserId !== null && $ownerUserId > 0) {
            $update['owner_user_id'] = $ownerUserId;
        }
        if (isset($columns['tipo_registro'])) {
            $update['tipo_registro'] = self::MODE_PERMANENTE;
        }
        if (isset($columns['session_scope_id'])) {
            $update['session_scope_id'] = null;
        }
        if (isset($columns['estado'])) {
            $update['estado'] = 'activo';
        }
        if (isset($columns['activo'])) {
            $update['activo'] = 1;
        }
        if (isset($columns['registrado_en']) && ($candidate['registrado_en'] ?? null) === null) {
            $update['registrado_en'] = now();
        }

        DB::table('pos_equipos')
            ->where('id', '=', $equipoId)
            ->update($update);

        $resolved = $this->resolveById($equipoId);
        if ($resolved === null || (($resolved['activo'] ?? false) !== true)) {
            return null;
        }

        return [
            'token' => $newToken,
            'equipo' => $resolved,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findRecoveryCandidatesForRequest(Request $request, ?int $ownerUserId = null, int $limit = 5): array
    {
        if (!Schema::hasTable('pos_equipos')) {
            return [];
        }

        $columns = array_flip(Schema::getColumnListing('pos_equipos'));
        $userAgent = Str::limit((string) $request->userAgent(), 120, '');
        $platform = $this->detectPlatform($userAgent);
        $browser = $this->detectBrowser($userAgent);
        $network = $this->resolveObservedNetworkContext($request);
        $ip = Str::limit((string) ($network['best_ip'] ?? ''), 45, '');

        if ($userAgent === '' && $platform === null && $browser === null && $ip === '') {
            return [];
        }

        $query = DB::table('pos_equipos');
        if (isset($columns['tipo_registro'])) {
            $query->where('tipo_registro', '=', self::MODE_PERMANENTE);
        }
        if (isset($columns['activo'])) {
            $query->where('activo', '=', 1);
        }
        if (isset($columns['eliminado_en'])) {
            $query->whereNull('eliminado_en');
        }
        $query->where(function ($builder) use ($columns, $userAgent, $platform, $browser, $ip): void {
            if (isset($columns['dispositivo']) && $userAgent !== '') {
                $builder->orWhere('dispositivo', '=', $userAgent);
            }
            if (isset($columns['plataforma']) && $platform !== null) {
                $builder->orWhere('plataforma', '=', $platform);
            }
            if (isset($columns['navegador']) && $browser !== null) {
                $builder->orWhere('navegador', '=', $browser);
            }
            if (isset($columns['ip_ultima']) && $ip !== '') {
                $builder->orWhere('ip_ultima', '=', $ip);
            }
        });

        return $query
            ->orderByDesc('ultimo_acceso_at')
            ->orderByDesc('updated_at')
            ->limit(max(5, min(20, $limit * 4)))
            ->get($this->buildSelectColumns($columns))
            ->map(fn ($row): array => $this->mapRow($row, $columns))
            ->map(function (array $candidate) use ($userAgent, $platform, $browser, $ip, $ownerUserId): array {
                $score = 0;

                $ownerMatches = $ownerUserId !== null
                    && $ownerUserId > 0
                    && isset($candidate['owner_user_id'])
                    && (int) ($candidate['owner_user_id'] ?? 0) === $ownerUserId;
                $userAgentMatches = $userAgent !== '' && trim((string) ($candidate['dispositivo'] ?? '')) === $userAgent;
                $platformMatches = $platform !== null && trim((string) ($candidate['plataforma'] ?? '')) === $platform;
                $browserMatches = $browser !== null && trim((string) ($candidate['navegador'] ?? '')) === $browser;
                $ipMatches = $ip !== '' && trim((string) ($candidate['ip_ultima'] ?? '')) === $ip;

                if ($ownerMatches) {
                    $score += 30;
                }
                if ($userAgentMatches) {
                    $score += 40;
                }
                if ($platformMatches) {
                    $score += 15;
                }
                if ($browserMatches) {
                    $score += 15;
                }
                if ($ipMatches) {
                    $score += 5;
                }

                $candidate['recovery_score'] = $score;
                $candidate['recovery_owner_match'] = $ownerMatches;
                $candidate['recovery_exact_device_match'] = $userAgentMatches;

                return $candidate;
            })
            ->filter(static function (array $candidate): bool {
                $score = (int) ($candidate['recovery_score'] ?? 0);
                $exact = (bool) ($candidate['recovery_exact_device_match'] ?? false);
                $owner = (bool) ($candidate['recovery_owner_match'] ?? false);

                return $exact || $score >= 45 || ($owner && $score >= 30);
            })
            ->sort(static function (array $left, array $right): int {
                $rightExact = (bool) ($right['recovery_exact_device_match'] ?? false);
                $leftExact = (bool) ($left['recovery_exact_device_match'] ?? false);
                if ($rightExact !== $leftExact) {
                    return $rightExact <=> $leftExact;
                }

                $rightOwner = (bool) ($right['recovery_owner_match'] ?? false);
                $leftOwner = (bool) ($left['recovery_owner_match'] ?? false);
                if ($rightOwner !== $leftOwner) {
                    return $rightOwner <=> $leftOwner;
                }

                $scoreCompare = ((int) ($right['recovery_score'] ?? 0)) <=> ((int) ($left['recovery_score'] ?? 0));
                if ($scoreCompare !== 0) {
                    return $scoreCompare;
                }

                return strcmp((string) ($right['ultimo_acceso_at'] ?? ''), (string) ($left['ultimo_acceso_at'] ?? ''));
            })
            ->take(max(1, $limit))
            ->values()
            ->all();
    }

    public function releaseStrictSessionLockForRequest(Request $request): void
    {
        if (!$this->isStrictSingleSessionEnabled() || !Schema::hasTable('pos_equipos')) {
            return;
        }

        $sessionId = $this->resolveRequestSessionId($request);
        if ($sessionId === null || $sessionId === '') {
            return;
        }

        $token = $this->extractToken($request);
        if ($token === null) {
            return;
        }

        $columns = array_flip(Schema::getColumnListing('pos_equipos'));
        if (!isset($columns['token_hash'])) {
            return;
        }

        $existing = $this->findByTokenHash(hash('sha256', $token), $columns);
        $equipoId = (int) ($existing['id'] ?? 0);
        if ($equipoId <= 0) {
            return;
        }

        $cacheKey = $this->buildSessionLockCacheKey($equipoId);
        $payload = $this->safeReadSessionLockPayload($cacheKey);
        if (!is_array($payload)) {
            return;
        }

        $lockedSession = trim((string) ($payload['session_id'] ?? ''));
        if ($lockedSession === '' || hash_equals($lockedSession, $sessionId)) {
            $this->safeForgetSessionLockPayload($cacheKey);
        }
    }

    private function isAutomaticPermanentRecoveryEnabled(): bool
    {
        $raw = config('app.pos_allow_device_recovery', false);
        if (is_bool($raw)) {
            return $raw;
        }

        $normalized = Str::lower(trim((string) $raw));
        return in_array($normalized, ['1', 'true', 'on', 'yes'], true);
    }

    /**
     * @param  array<string, mixed>  $equipo
     */
    private function assertSingleSessionAccess(Request $request, array $equipo): bool
    {
        if (!$this->isStrictSingleSessionEnabled()) {
            return true;
        }

        $equipoId = (int) ($equipo['id'] ?? 0);
        if ($equipoId <= 0) {
            return true;
        }

        $sessionId = $this->resolveRequestSessionId($request);
        if ($sessionId === null || $sessionId === '') {
            return true;
        }

        $lockSeconds = $this->resolveSessionLockSeconds();
        $cacheKey = $this->buildSessionLockCacheKey($equipoId);
        $existingPayload = $this->safeReadSessionLockPayload($cacheKey);
        $nowTs = time();

        if (is_array($existingPayload)) {
            $lockedSession = trim((string) ($existingPayload['session_id'] ?? ''));
            $updatedAt = (int) ($existingPayload['updated_at'] ?? 0);
            $lockIsFresh = $updatedAt > 0 && ($nowTs - $updatedAt) <= $lockSeconds;

            if ($lockedSession !== '' && !hash_equals($lockedSession, $sessionId) && $lockIsFresh) {
                if (!$this->canReuseStrictSessionLock($request, $existingPayload)) {
                    $request->attributes->set('pos_equipo_session_conflict', true);
                    $request->attributes->set('pos_equipo_session_conflict_equipo_id', $equipoId);
                    return false;
                }
            }
        }

        $network = $this->resolveObservedNetworkContext($request);
        $payload = [
            'session_id' => $sessionId,
            'updated_at' => $nowTs,
            'ip' => Str::limit((string) ($network['best_ip'] ?? ''), 45, ''),
            'ua_hash' => hash('sha256', Str::limit((string) $request->userAgent(), 160, '')),
        ];
        $this->safeWriteSessionLockPayload($cacheKey, $payload, $lockSeconds);

        return true;
    }

    /**
     * Permite que el mismo navegador recupere el candado aunque Laravel regenere el session_id
     * al cambiar de usuario o al cerrar/iniciar sesion.
     *
     * @param  array<string, mixed>  $existingPayload
     */
    private function canReuseStrictSessionLock(Request $request, array $existingPayload): bool
    {
        $lockedUaHash = trim((string) ($existingPayload['ua_hash'] ?? ''));
        if ($lockedUaHash === '') {
            return false;
        }

        $currentUaHash = hash('sha256', Str::limit((string) $request->userAgent(), 160, ''));
        if (!hash_equals($lockedUaHash, $currentUaHash)) {
            return false;
        }

        $lockedIp = trim((string) ($existingPayload['ip'] ?? ''));
        $network = $this->resolveObservedNetworkContext($request);
        $currentIp = Str::limit((string) ($network['best_ip'] ?? ''), 45, '');

        if ($lockedIp === '' || $currentIp === '') {
            return true;
        }

        return hash_equals($lockedIp, $currentIp);
    }

    private function isStrictSingleSessionEnabled(): bool
    {
        $raw = config('app.pos_strict_single_session', true);
        if (is_bool($raw)) {
            return $raw;
        }

        $normalized = Str::lower(trim((string) $raw));
        return in_array($normalized, ['1', 'true', 'on', 'yes'], true);
    }

    private function resolveSessionLockSeconds(): int
    {
        $value = (int) config('app.pos_device_session_lock_seconds', 420);
        if ($value < 60) {
            return 60;
        }
        if ($value > 86400) {
            return 86400;
        }

        return $value;
    }

    private function buildSessionLockCacheKey(int $equipoId): string
    {
        return 'pos_equipo_session_lock:' . $equipoId;
    }

    private function resolveRequestSessionId(Request $request): ?string
    {
        $sessionId = '';
        try {
            $sessionId = trim((string) $request->session()->getId());
        } catch (\Throwable) {
            $sessionId = '';
        }

        if ($sessionId === '') {
            $cookieName = trim((string) config('session.cookie', ''));
            if ($cookieName !== '') {
                $sessionId = trim((string) ($request->cookie($cookieName) ?? ''));
            }
        }

        if ($sessionId === '') {
            return null;
        }

        return Str::limit($sessionId, 191, '');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeSessionLockPayload(mixed $payload): ?array
    {
        if (is_array($payload)) {
            return $payload;
        }
        if (is_string($payload) && trim($payload) !== '') {
            $decoded = json_decode($payload, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function safeReadSessionLockPayload(string $cacheKey): ?array
    {
        try {
            return $this->decodeSessionLockPayload(Cache::get($cacheKey));
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function safeWriteSessionLockPayload(string $cacheKey, array $payload, int $lockSeconds): void
    {
        try {
            Cache::put($cacheKey, $payload, now()->addSeconds($lockSeconds));
        } catch (\Throwable) {
            // Degradar sin romper flujo cuando el backend de cache no esta disponible.
        }
    }

    private function safeForgetSessionLockPayload(string $cacheKey): void
    {
        try {
            Cache::forget($cacheKey);
        } catch (\Throwable) {
            // Degradar sin romper flujo cuando el backend de cache no esta disponible.
        }
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>|null
     */
    public function resolveOrCreate(Request $request, array $context = []): ?array
    {
        if (!Schema::hasTable('pos_equipos')) {
            return null;
        }

        $this->cleanupGuestRows();

        $token = $this->extractToken($request);
        if ($token === null) {
            return null;
        }

        $columns = array_flip(Schema::getColumnListing('pos_equipos'));
        $tokenHash = hash('sha256', $token);
        $user = $request->user();
        $ownerUserId = $this->resolveOwnerUserId($context, $user?->id);
        $tipoRegistro = $this->normalizeTipoRegistro(
            $context['tipo_registro']
                ?? $request->input('pos_equipo_modo')
                ?? $request->session()->get('pos_equipo_modo')
                ?? null
        );
        $sessionScopeId = $this->resolveSessionScopeId($request, $context, $tipoRegistro);
        $sucursalId = $this->resolveSucursalId(
            $context['sucursal_id']
                ?? $request->input('sucursal_id')
                ?? null
        );
        $displayName = $this->sanitizeDisplayName(
            $context['nombre_visible']
                ?? $request->input('pos_equipo_nombre')
                ?? $request->session()->get('pos_equipo_nombre')
                ?? null
        );
        $allowRename = isset($context['allow_rename']) ? (bool) $context['allow_rename'] : false;
        $allowMatchByName = isset($context['allow_match_by_name']) ? (bool) $context['allow_match_by_name'] : false;

        $existing = $this->findByTokenHash($tokenHash, $columns);
        
        if (
            $existing === null
            && $allowMatchByName
            && isset($columns['nombre_visible'])
            && $displayName !== null
            && $displayName !== ''
        ) {
            $queryByName = DB::table('pos_equipos')
                ->where('nombre_visible', '=', $displayName);

            if ($sucursalId !== null && isset($columns['sucursal_id'])) {
                $queryByName->where('sucursal_id', '=', $sucursalId);
            }
            if (isset($columns['eliminado_en'])) {
                $queryByName->whereNull('eliminado_en');
            }

            $rowByName = $queryByName->first($this->buildSelectColumns($columns));
                
            if ($rowByName !== null) {
                $existing = $this->mapRow($rowByName, $columns);
            }
        }

        if ($existing !== null) {
            $directive = $this->resolveAccessDirectiveForEquipo($existing, $tokenHash);
            if ($directive !== null) {
                $this->applyAccessDirectiveToRequest($request, $directive);
                return null;
            }

            $update = $this->buildPresenceUpdate($request, $columns, is_array($existing['meta_json'] ?? null) ? $existing['meta_json'] : null);
            $update['token_hash'] = $tokenHash; // Actualizamos el token siempre (importante si se encontró por nombre)
            
            if (isset($columns['owner_user_id']) && $ownerUserId !== null) {
                $update['owner_user_id'] = $ownerUserId;
            }
            if (isset($columns['tipo_registro'])) {
                $update['tipo_registro'] = $tipoRegistro;
            }
            if (isset($columns['session_scope_id'])) {
                $update['session_scope_id'] = $tipoRegistro === self::MODE_INVITADO ? $sessionScopeId : null;
            }
            if (isset($columns['sucursal_id']) && $sucursalId !== null) {
                $update['sucursal_id'] = $sucursalId;
            }
            if (isset($columns['nombre_visible']) && $displayName !== null) {
                $currentVisible = trim((string) ($existing['nombre_visible'] ?? ''));
                if ($allowRename || $currentVisible === '') {
                    $targetSucursalId = $sucursalId;
                    if ($targetSucursalId === null && isset($columns['sucursal_id'])) {
                        $targetSucursalId = isset($existing['sucursal_id']) ? (int) $existing['sucursal_id'] : null;
                    }
                    $this->ensureUniqueDisplayNameWithinBranch(
                        $displayName,
                        $targetSucursalId,
                        (int) $existing['id'],
                        isset($columns['sucursal_id'])
                    );
                    $update['nombre_visible'] = $displayName;
                    if (isset($columns['nombre'])) {
                        $update['nombre'] = $displayName;
                    }
                }
            }
            if (isset($columns['device_fingerprint'])) {
                $currentFingerprint = trim((string) ($existing['device_fingerprint'] ?? ''));
                if ($currentFingerprint === '') {
                    $update['device_fingerprint'] = $tokenHash;
                }
            }
            if (isset($columns['registrado_en']) && ($existing['registrado_en'] ?? null) === null) {
                $update['registrado_en'] = now();
            }
            if (isset($columns['eliminado_en']) && ($existing['eliminado_en'] ?? null) !== null) {
                $update['eliminado_en'] = null;
            }
            if (isset($columns['activo'])) {
                $update['activo'] = 1;
            }
            if (isset($columns['estado'])) {
                $update['estado'] = 'activo';
            }

            if ($update !== []) {
                DB::table('pos_equipos')
                    ->where('id', '=', (int) $existing['id'])
                    ->update($update);
            }

            return $this->resolveById((int) $existing['id']);
        }

        $code = $this->generateCode();
        $name = $displayName ?? ('Equipo ' . $code);
        $this->ensureUniqueDisplayNameWithinBranch(
            $name,
            $sucursalId,
            null,
            isset($columns['sucursal_id'])
        );
        $payload = [
            'codigo' => $code,
            'nombre' => $name,
            'token_hash' => $tokenHash,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (isset($columns['created_by']) && $ownerUserId !== null) {
            $payload['created_by'] = $ownerUserId;
        }
        if (isset($columns['owner_user_id'])) {
            $payload['owner_user_id'] = $ownerUserId;
        }
        if (isset($columns['sucursal_id']) && $sucursalId !== null) {
            $payload['sucursal_id'] = $sucursalId;
        }
        if (isset($columns['nombre_visible'])) {
            $payload['nombre_visible'] = $displayName;
        }
        if (isset($columns['tipo_registro'])) {
            $payload['tipo_registro'] = $tipoRegistro;
        }
        if (isset($columns['session_scope_id'])) {
            $payload['session_scope_id'] = $tipoRegistro === self::MODE_INVITADO ? $sessionScopeId : null;
        }
        if (isset($columns['device_fingerprint'])) {
            $payload['device_fingerprint'] = $tokenHash;
        }
        if (isset($columns['dispositivo'])) {
            $payload['dispositivo'] = Str::limit((string) $request->userAgent(), 120, '');
        }
        if (isset($columns['plataforma'])) {
            $payload['plataforma'] = $this->detectPlatform((string) $request->userAgent());
        }
        if (isset($columns['navegador'])) {
            $payload['navegador'] = $this->detectBrowser((string) $request->userAgent());
        }
        $network = $this->resolveObservedNetworkContext($request);
        if (isset($columns['host_hint'])) {
            $payload['host_hint'] = Str::limit((string) ($network['host'] ?? $request->getHost()), 120, '');
        }
        $bestIp = Str::limit((string) ($network['best_ip'] ?? ''), 45, '');
        if (isset($columns['ip_ultima']) && $bestIp !== '') {
            $payload['ip_ultima'] = $bestIp;
        }
        if (isset($columns['activo'])) {
            $payload['activo'] = 1;
        }
        if (isset($columns['estado'])) {
            $payload['estado'] = 'activo';
        }
        if (isset($columns['ultimo_acceso_at'])) {
            $payload['ultimo_acceso_at'] = now();
        }
        if (isset($columns['ultimo_heartbeat_at'])) {
            $payload['ultimo_heartbeat_at'] = now();
        }
        if (isset($columns['registrado_en'])) {
            $payload['registrado_en'] = now();
        }
        if (isset($columns['eliminado_en'])) {
            $payload['eliminado_en'] = null;
        }
        if (isset($columns['meta_json'])) {
            $payload['meta_json'] = json_encode(
                $this->mergePresenceMeta([], $network),
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        }

        $insert = array_intersect_key($payload, $columns);
        $equipoId = (int) DB::table('pos_equipos')->insertGetId($insert);

        return $this->resolveById($equipoId);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function registerFromLogin(
        Request $request,
        ?int $userId,
        ?string $sessionId,
        ?string $tipoRegistro = null,
        ?string $nombreVisible = null
    ): ?array {
        $context = [
            'owner_user_id' => $userId,
            'session_scope_id' => $sessionId,
            'tipo_registro' => $tipoRegistro,
            'nombre_visible' => $nombreVisible,
            'allow_rename' => $nombreVisible !== null && trim($nombreVisible) !== '',
        ];

        return $this->resolveOrCreate($request, $context);
    }

    public function releaseGuestBySession(?int $userId, ?string $sessionId): void
    {
        if (!Schema::hasTable('pos_equipos') || $sessionId === null || trim($sessionId) === '') {
            return;
        }

        $columns = array_flip(Schema::getColumnListing('pos_equipos'));
        if (!isset($columns['tipo_registro']) || !isset($columns['session_scope_id'])) {
            return;
        }

        $query = DB::table('pos_equipos')
            ->where('tipo_registro', '=', self::MODE_INVITADO)
            ->where('session_scope_id', '=', trim($sessionId));
        if ($userId !== null && $userId > 0 && isset($columns['owner_user_id'])) {
            $query->where('owner_user_id', '=', $userId);
        }

        $ids = $query->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->values()
            ->all();
        if ($ids === []) {
            return;
        }

        try {
            DB::table('pos_equipos')->whereIn('id', $ids)->delete();
            return;
        } catch (QueryException) {
            // Fall back to soft deactivation when hard delete is not possible.
        }

        $update = [];
        if (isset($columns['estado'])) {
            $update['estado'] = 'desconectado';
        }
        if (isset($columns['activo'])) {
            $update['activo'] = 0;
        }
        if (isset($columns['eliminado_en'])) {
            $update['eliminado_en'] = now();
        }
        if (isset($columns['session_scope_id'])) {
            $update['session_scope_id'] = null;
        }
        if (isset($columns['updated_at'])) {
            $update['updated_at'] = now();
        }
        if (isset($columns['ultimo_acceso_at'])) {
            $update['ultimo_acceso_at'] = now();
        }

        if ($update !== []) {
            DB::table('pos_equipos')
                ->whereIn('id', $ids)
                ->update($update);
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function updateDisplayName(int $equipoId, string $nombreVisible, ?int $ownerUserId = null): ?array
    {
        if ($equipoId <= 0 || !Schema::hasTable('pos_equipos')) {
            return null;
        }

        $name = $this->sanitizeDisplayName($nombreVisible);
        if ($name === null) {
            return null;
        }

        $columns = array_flip(Schema::getColumnListing('pos_equipos'));
        $targetSucursalId = null;
        $hasSucursalColumn = isset($columns['sucursal_id']);
        if ($hasSucursalColumn) {
            $current = DB::table('pos_equipos')
                ->where('id', '=', $equipoId)
                ->first(['id', 'sucursal_id']);
            if ($current === null) {
                return null;
            }
            $targetSucursalId = $current->sucursal_id !== null ? (int) $current->sucursal_id : null;
        }
        $this->ensureUniqueDisplayNameWithinBranch($name, $targetSucursalId, $equipoId, $hasSucursalColumn);
        $update = [];
        if (isset($columns['nombre_visible'])) {
            $update['nombre_visible'] = $name;
        }
        if (isset($columns['nombre'])) {
            $update['nombre'] = $name;
        }
        if (isset($columns['owner_user_id']) && $ownerUserId !== null && $ownerUserId > 0) {
            $update['owner_user_id'] = $ownerUserId;
        }
        if (isset($columns['updated_at'])) {
            $update['updated_at'] = now();
        }
        if ($update === []) {
            return null;
        }

        DB::table('pos_equipos')
            ->where('id', '=', $equipoId)
            ->update($update);

        return $this->resolveById($equipoId);
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>|null
     */
    public function updateCommercialSettings(int $equipoId, array $settings, ?int $ownerUserId = null): ?array
    {
        if ($equipoId <= 0 || !Schema::hasTable('pos_equipos')) {
            return null;
        }

        $columns = array_flip(Schema::getColumnListing('pos_equipos'));
        $update = [];

        if (isset($columns['usa_caja_registradora'])) {
            $update['usa_caja_registradora'] = !empty($settings['usa_caja_registradora']) ? 1 : 0;
        }
        if (isset($columns['apertura_automatica'])) {
            $update['apertura_automatica'] = !empty($settings['apertura_automatica']) ? 1 : 0;
        }
        if (isset($columns['integracion_driver'])) {
            $driver = trim((string) ($settings['integracion_driver'] ?? ''));
            $update['integracion_driver'] = $driver !== '' ? Str::limit($driver, 40, '') : null;
        }
        if (isset($columns['owner_user_id']) && $ownerUserId !== null && $ownerUserId > 0) {
            $update['owner_user_id'] = $ownerUserId;
        }
        if (isset($columns['updated_at'])) {
            $update['updated_at'] = now();
        }
        if ($update === []) {
            return null;
        }

        DB::table('pos_equipos')
            ->where('id', '=', $equipoId)
            ->update($update);

        return $this->resolveById($equipoId);
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>|null
     */
    public function updatePrinterSettings(int $equipoId, array $settings, ?int $ownerUserId = null): ?array
    {
        if ($equipoId <= 0 || !Schema::hasTable('pos_equipos')) {
            return null;
        }

        $columns = array_flip(Schema::getColumnListing('pos_equipos'));
        $update = [];

        if (isset($columns['usa_impresora_termica'])) {
            $update['usa_impresora_termica'] = !empty($settings['usa_impresora_termica']) ? 1 : 0;
        }
        if (isset($columns['impresora_driver'])) {
            $driver = trim((string) ($settings['impresora_driver'] ?? ''));
            $update['impresora_driver'] = $driver !== '' ? Str::limit($driver, 40, '') : null;
        }
        if (isset($columns['impresora_nombre'])) {
            $name = trim((string) ($settings['impresora_nombre'] ?? ''));
            $update['impresora_nombre'] = $name !== '' ? Str::limit($name, 120, '') : null;
        }
        if (isset($columns['impresora_host'])) {
            $host = trim((string) ($settings['impresora_host'] ?? ''));
            $update['impresora_host'] = $host !== '' ? Str::limit($host, 120, '') : null;
        }
        if (isset($columns['impresora_puerto'])) {
            $port = isset($settings['impresora_puerto']) ? (int) $settings['impresora_puerto'] : 0;
            $update['impresora_puerto'] = $port > 0 ? $port : null;
        }
        if (isset($columns['impresora_ancho_mm'])) {
            $width = isset($settings['impresora_ancho_mm']) ? (int) $settings['impresora_ancho_mm'] : 58;
            $update['impresora_ancho_mm'] = $width === 80 ? 80 : 58;
        }
        if (isset($columns['ticket_plantilla_codigo'])) {
            $template = trim((string) ($settings['ticket_plantilla_codigo'] ?? ''));
            $update['ticket_plantilla_codigo'] = $template !== '' ? Str::limit($template, 60, '') : null;
        }
        if (isset($columns['cash_close_ticket_plantilla_codigo'])) {
            $closeTemplate = trim((string) ($settings['cash_close_ticket_plantilla_codigo'] ?? ''));
            $update['cash_close_ticket_plantilla_codigo'] = $closeTemplate !== '' ? Str::limit($closeTemplate, 60, '') : null;
        }
        if (isset($columns['cash_close_auto_print'])) {
            $update['cash_close_auto_print'] = !empty($settings['cash_close_auto_print']) ? 1 : 0;
        }
        if (isset($columns['cash_close_report_mode'])) {
            $reportMode = trim((string) ($settings['cash_close_report_mode'] ?? ''));
            $update['cash_close_report_mode'] = $reportMode !== '' ? Str::limit($reportMode, 40, '') : null;
        }
        if (isset($columns['owner_user_id']) && $ownerUserId !== null && $ownerUserId > 0) {
            $update['owner_user_id'] = $ownerUserId;
        }
        if (isset($columns['updated_at'])) {
            $update['updated_at'] = now();
        }
        if ($update === []) {
            return null;
        }

        DB::table('pos_equipos')
            ->where('id', '=', $equipoId)
            ->update($update);

        return $this->resolveById($equipoId);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function resolveById(int $equipoId): ?array
    {
        if ($equipoId <= 0 || !Schema::hasTable('pos_equipos')) {
            return null;
        }

        $columns = array_flip(Schema::getColumnListing('pos_equipos'));
        $select = $this->buildSelectColumns($columns);

        $row = DB::table('pos_equipos')
            ->where('id', '=', $equipoId)
            ->first($select);
        if ($row === null) {
            return null;
        }

        return $this->mapRow($row, $columns);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function listActive(): Collection
    {
        if (!Schema::hasTable('pos_equipos')) {
            return collect();
        }

        $columns = array_flip(Schema::getColumnListing('pos_equipos'));
        $select = $this->buildSelectColumns($columns);

        $query = DB::table('pos_equipos');
        if (isset($columns['activo'])) {
            $query->where('activo', '=', 1);
        }
        if (isset($columns['eliminado_en'])) {
            $query->whereNull('eliminado_en');
        }

        return $query
            ->orderByDesc('ultimo_acceso_at')
            ->orderBy('nombre')
            ->get($select)
            ->map(fn ($row): array => $this->mapRow($row, $columns))
            ->values();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    public function listForMonitor(array $filters = []): Collection
    {
        if (!Schema::hasTable('pos_equipos')) {
            return collect();
        }

        $columns = array_flip(Schema::getColumnListing('pos_equipos'));
        $query = DB::table('pos_equipos as e');
        if (isset($columns['eliminado_en'])) {
            $query->whereNull('e.eliminado_en');
        }

        $statusFilter = trim((string) ($filters['estado'] ?? ''));
        if ($statusFilter !== '' && isset($columns['estado'])) {
            $query->where('e.estado', '=', Str::lower($statusFilter));
        }

        $tipoFilter = trim((string) ($filters['tipo_registro'] ?? ''));
        if ($tipoFilter !== '' && isset($columns['tipo_registro'])) {
            $query->where('e.tipo_registro', '=', $this->normalizeTipoRegistro($tipoFilter));
        }

        $ownerUserId = isset($filters['owner_user_id']) ? (int) $filters['owner_user_id'] : 0;
        if ($ownerUserId > 0 && isset($columns['owner_user_id'])) {
            $query->where('e.owner_user_id', '=', $ownerUserId);
        }

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $query->where(function ($builder) use ($search, $columns): void {
                $builder->where('e.codigo', 'like', '%' . $search . '%')
                    ->orWhere('e.nombre', 'like', '%' . $search . '%');
                if (isset($columns['nombre_visible'])) {
                    $builder->orWhere('e.nombre_visible', 'like', '%' . $search . '%');
                }
                if (isset($columns['dispositivo'])) {
                    $builder->orWhere('e.dispositivo', 'like', '%' . $search . '%');
                }
                if (isset($columns['host_hint'])) {
                    $builder->orWhere('e.host_hint', 'like', '%' . $search . '%');
                }
                if (isset($columns['ip_ultima'])) {
                    $builder->orWhere('e.ip_ultima', 'like', '%' . $search . '%');
                }
            });
        }

        if (Schema::hasTable('users')) {
            $query->leftJoin('users as u', 'u.id', '=', 'e.owner_user_id');
        }

        $select = [
            'e.id',
            'e.codigo',
            'e.nombre',
            'e.sucursal_id',
            'e.activo',
            'e.ultimo_acceso_at',
        ];
        foreach ([
            'usa_caja_registradora',
            'apertura_automatica',
            'integracion_driver',
            'usa_impresora_termica',
            'impresora_driver',
            'impresora_nombre',
            'impresora_host',
            'impresora_puerto',
            'impresora_ancho_mm',
            'ticket_plantilla_codigo',
            'cash_close_ticket_plantilla_codigo',
            'cash_close_auto_print',
            'cash_close_report_mode',
            'nombre_visible',
            'tipo_registro',
            'owner_user_id',
            'session_scope_id',
            'device_fingerprint',
            'dispositivo',
            'plataforma',
            'navegador',
            'host_hint',
            'ip_ultima',
            'estado',
            'registrado_en',
            'ultimo_heartbeat_at',
            'eliminado_en',
            'meta_json',
        ] as $column) {
            if (isset($columns[$column])) {
                $select[] = 'e.' . $column;
            }
        }
        if (Schema::hasTable('users')) {
            if (Schema::hasColumn('users', 'name')) {
                $select[] = 'u.name as owner_name';
            } elseif (Schema::hasColumn('users', 'username')) {
                $select[] = 'u.username as owner_name';
            } else {
                $select[] = DB::raw('NULL as owner_name');
            }
            if (Schema::hasColumn('users', 'email')) {
                $select[] = 'u.email as owner_email';
            } else {
                $select[] = DB::raw('NULL as owner_email');
            }
        }

        return $query
            ->orderByRaw("CASE WHEN e.estado = 'activo' THEN 0 ELSE 1 END")
            ->orderByDesc('e.ultimo_acceso_at')
            ->orderBy('e.nombre')
            ->get($select)
            ->map(function ($row) use ($columns): array {
                $mapped = $this->mapRow($row, $columns);
                $activityAt = $mapped['ultimo_heartbeat_at'] ?? $mapped['ultimo_acceso_at'] ?? null;
                $lag = $activityAt !== null ? max(0, time() - strtotime((string) $activityAt)) : null;
                $mapped['heartbeat_lag_seconds'] = $lag;
                $mapped['estado_runtime'] = $lag !== null && $lag <= self::HEARTBEAT_ACTIVE_SECONDS
                    ? 'activo'
                    : 'inactivo';
                $mapped['owner_name'] = property_exists($row, 'owner_name')
                    ? trim((string) ($row->owner_name ?? ''))
                    : '';
                $mapped['owner_email'] = property_exists($row, 'owner_email')
                    ? trim((string) ($row->owner_email ?? ''))
                    : '';
                return $mapped;
            })
            ->values();
    }

    private function cleanupGuestRows(): void
    {
        if (!Schema::hasTable('pos_equipos')) {
            return;
        }

        $columns = array_flip(Schema::getColumnListing('pos_equipos'));
        if (!isset($columns['tipo_registro']) || !isset($columns['eliminado_en'])) {
            return;
        }

        $query = DB::table('pos_equipos')
            ->where('tipo_registro', '=', self::MODE_INVITADO)
            ->whereNull('eliminado_en');

        if (isset($columns['updated_at'])) {
            $query->where('updated_at', '<', now()->subHours(12));
        } else {
            return;
        }

        $update = [
            'eliminado_en' => now(),
        ];
        if (isset($columns['estado'])) {
            $update['estado'] = 'inactivo';
        }
        if (isset($columns['activo'])) {
            $update['activo'] = 0;
        }
        if (isset($columns['updated_at'])) {
            $update['updated_at'] = now();
        }
        if (isset($columns['session_scope_id'])) {
            $update['session_scope_id'] = null;
        }

        $query->update($update);
    }

    /**
     * @param  array<string, int>  $columns
     * @return array<string, mixed>
     */
    private function buildPresenceUpdate(Request $request, array $columns, ?array $existingMeta = null): array
    {
        $network = $this->resolveObservedNetworkContext($request);
        $update = [];
        if (isset($columns['ultimo_acceso_at'])) {
            $update['ultimo_acceso_at'] = now();
        }
        if (isset($columns['ultimo_heartbeat_at'])) {
            $update['ultimo_heartbeat_at'] = now();
        }
        if (isset($columns['dispositivo'])) {
            $update['dispositivo'] = Str::limit((string) $request->userAgent(), 120, '');
        }
        if (isset($columns['plataforma'])) {
            $update['plataforma'] = $this->detectPlatform((string) $request->userAgent());
        }
        if (isset($columns['navegador'])) {
            $update['navegador'] = $this->detectBrowser((string) $request->userAgent());
        }
        if (isset($columns['host_hint'])) {
            $update['host_hint'] = Str::limit((string) ($network['host'] ?? $request->getHost()), 120, '');
        }
        $bestIp = Str::limit((string) ($network['best_ip'] ?? ''), 45, '');
        if (isset($columns['ip_ultima']) && $bestIp !== '') {
            $update['ip_ultima'] = $bestIp;
        }
        if (isset($columns['meta_json'])) {
            $update['meta_json'] = json_encode(
                $this->mergePresenceMeta(is_array($existingMeta) ? $existingMeta : [], $network),
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        }
        if (isset($columns['updated_at'])) {
            $update['updated_at'] = now();
        }

        return $update;
    }

    /**
     * @param  array<string, mixed>  $equipo
     * @param  array<string, int>  $columns
     * @return array<string, mixed>|null
     */
    private function refreshPresenceForExistingEquipo(Request $request, array $equipo, array $columns): ?array
    {
        $equipoId = (int) ($equipo['id'] ?? 0);
        if ($equipoId <= 0) {
            return $equipo;
        }

        $update = $this->buildPresenceUpdate(
            $request,
            $columns,
            is_array($equipo['meta_json'] ?? null) ? $equipo['meta_json'] : null
        );
        if ($update === []) {
            return $equipo;
        }

        DB::table('pos_equipos')
            ->where('id', '=', $equipoId)
            ->update($update);

        return $this->resolveById($equipoId);
    }

    /**
     * @param  array<string, mixed>  $equipo
     * @return array<string, mixed>|null
     */
    private function resolveAccessDirectiveForEquipo(array $equipo, string $tokenHash): ?array
    {
        $cached = $this->resolveCachedAccessDirective($tokenHash);
        $storedState = $this->normalizeAccessDirectiveStatus((string) ($equipo['estado'] ?? ''));
        $isDeleted = ($equipo['eliminado_en'] ?? null) !== null || $storedState === 'deleted';
        $isActive = (bool) ($equipo['activo'] ?? true);
        $isBlocked = !$isDeleted && (!$isActive || $storedState === 'blocked');

        if (!$isDeleted && !$isBlocked) {
            if ($cached !== null) {
                $this->safeForgetAccessDirectivePayload($this->buildAccessDirectiveCacheKey($tokenHash));
            }

            return null;
        }

        $status = $isDeleted ? 'deleted' : 'blocked';
        $equipoNombre = trim((string) ($equipo['nombre_visible'] ?? ''));
        if ($equipoNombre === '') {
            $equipoNombre = trim((string) ($equipo['nombre'] ?? ''));
        }

        return [
            'status' => $status,
            'reason' => $status,
            'title' => trim((string) ($cached['title'] ?? '')) !== ''
                ? trim((string) $cached['title'])
                : $this->defaultAccessDirectiveTitle($status),
            'message' => trim((string) ($cached['message'] ?? '')) !== ''
                ? trim((string) $cached['message'])
                : $this->defaultAccessDirectiveMessage($status),
            'countdown' => max(1, (int) ($cached['countdown'] ?? self::ACCESS_LOCK_COUNTDOWN_SECONDS)),
            'equipo_id' => (int) ($equipo['id'] ?? 0),
            'equipo_codigo' => trim((string) ($equipo['codigo'] ?? '')) ?: null,
            'equipo_nombre' => $equipoNombre !== '' ? $equipoNombre : null,
            'created_at' => trim((string) ($cached['created_at'] ?? now()->format('Y-m-d H:i:s'))),
            'expires_at' => trim((string) ($cached['expires_at'] ?? now()->addSeconds(self::ACCESS_DIRECTIVE_TTL_SECONDS)->format('Y-m-d H:i:s'))),
            'source' => $cached !== null ? 'cache' : 'database',
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveAccessDirectiveForTokenHash(string $tokenHash): ?array
    {
        if ($tokenHash === '') {
            return null;
        }

        if (!Schema::hasTable('pos_equipos') || !Schema::hasColumn('pos_equipos', 'token_hash')) {
            return $this->resolveCachedAccessDirective($tokenHash);
        }

        $columns = array_flip(Schema::getColumnListing('pos_equipos'));
        $existing = $this->findByTokenHash($tokenHash, $columns);
        if ($existing !== null) {
            return $this->resolveAccessDirectiveForEquipo($existing, $tokenHash);
        }

        return $this->resolveCachedAccessDirective($tokenHash);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveCachedAccessDirective(string $tokenHash): ?array
    {
        if ($tokenHash === '') {
            return null;
        }

        $payload = $this->safeReadAccessDirectivePayload($this->buildAccessDirectiveCacheKey($tokenHash));
        if (!is_array($payload)) {
            return null;
        }

        $status = $this->normalizeAccessDirectiveStatus((string) ($payload['status'] ?? $payload['reason'] ?? ''));
        if ($status === null) {
            return null;
        }

        return [
            'status' => $status,
            'reason' => $status,
            'title' => trim((string) ($payload['title'] ?? '')) !== ''
                ? trim((string) $payload['title'])
                : $this->defaultAccessDirectiveTitle($status),
            'message' => trim((string) ($payload['message'] ?? '')) !== ''
                ? trim((string) $payload['message'])
                : $this->defaultAccessDirectiveMessage($status),
            'countdown' => max(1, (int) ($payload['countdown'] ?? self::ACCESS_LOCK_COUNTDOWN_SECONDS)),
            'equipo_id' => isset($payload['equipo_id']) ? (int) $payload['equipo_id'] : 0,
            'equipo_codigo' => trim((string) ($payload['equipo_codigo'] ?? '')) ?: null,
            'equipo_nombre' => trim((string) ($payload['equipo_nombre'] ?? '')) ?: null,
            'created_at' => trim((string) ($payload['created_at'] ?? now()->format('Y-m-d H:i:s'))),
            'expires_at' => trim((string) ($payload['expires_at'] ?? now()->addSeconds(self::ACCESS_DIRECTIVE_TTL_SECONDS)->format('Y-m-d H:i:s'))),
            'source' => 'cache',
        ];
    }

    /**
     * @param  array<string, mixed>  $directive
     */
    private function applyAccessDirectiveToRequest(Request $request, array $directive): void
    {
        $status = $this->normalizeAccessDirectiveStatus((string) ($directive['status'] ?? $directive['reason'] ?? ''));
        if ($status === null) {
            return;
        }

        $request->attributes->set('pos_equipo_access_directive', $directive);
        $request->attributes->set('pos_equipo_inactivo', true);
        $request->attributes->set('pos_equipo_access_status', $status);
        if ($status === 'deleted') {
            $request->attributes->set('pos_equipo_eliminado', true);
        }
    }

    private function normalizeAccessDirectiveStatus(string $status): ?string
    {
        $value = Str::lower(trim($status));

        return match ($value) {
            'blocked', 'bloqueado', 'inactive', 'inactivo' => 'blocked',
            'deleted', 'eliminado', 'removed', 'removido' => 'deleted',
            default => null,
        };
    }

    private function defaultAccessDirectiveTitle(string $status): string
    {
        return $status === 'deleted'
            ? 'Equipo eliminado'
            : 'Equipo bloqueado';
    }

    private function defaultAccessDirectiveMessage(string $status): string
    {
        return $status === 'deleted'
            ? 'Este equipo fue eliminado del registro de seguridad. La sesion se cerrara automaticamente para proteger el sistema.'
            : 'El acceso de este equipo fue bloqueado desde monitoreo de seguridad. La sesion se cerrara automaticamente para proteger el sistema.';
    }

    private function buildAccessDirectiveCacheKey(string $tokenHash): string
    {
        return self::ACCESS_DIRECTIVE_CACHE_PREFIX . $tokenHash;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function safeReadAccessDirectivePayload(string $cacheKey): ?array
    {
        try {
            $payload = Cache::get($cacheKey);
            if (is_array($payload)) {
                return $payload;
            }
            if (is_string($payload) && trim($payload) !== '') {
                $decoded = json_decode($payload, true);
                return is_array($decoded) ? $decoded : null;
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function safeWriteAccessDirectivePayload(string $cacheKey, array $payload, int $ttlSeconds): void
    {
        try {
            Cache::put($cacheKey, $payload, now()->addSeconds(max(60, $ttlSeconds)));
        } catch (\Throwable) {
            // Degradar sin romper el flujo si el cache no esta disponible.
        }
    }

    private function safeForgetAccessDirectivePayload(string $cacheKey): void
    {
        try {
            Cache::forget($cacheKey);
        } catch (\Throwable) {
            // Degradar sin romper el flujo si el cache no esta disponible.
        }
    }

    /**
     * @return array{best_ip:?string,source:?string,source_label:?string,observed_ips:array<int,string>,tailnet_context:bool,tailnet_ip:?string,lan_ip:?string,host:string,tailscale_user_login:?string}
     */
    private function resolveObservedNetworkContext(Request $request): array
    {
        $host = Str::lower(trim((string) $request->getHost()));
        $tailscaleUserLogin = trim((string) (
            $request->headers->get('x-tailscale-user-login')
            ?: $request->headers->get('tailscale-user-login')
            ?: ''
        ));

        $observed = [];
        $append = function (array $ips, string $source) use (&$observed): void {
            foreach ($ips as $ip) {
                if ($ip === '') {
                    continue;
                }
                $alreadySeen = false;
                foreach ($observed as $candidate) {
                    if (($candidate['ip'] ?? null) === $ip) {
                        $alreadySeen = true;
                        break;
                    }
                }
                if ($alreadySeen) {
                    continue;
                }
                $observed[] = [
                    'ip' => $ip,
                    'source' => $source,
                ];
            }
        };

        $append($this->parseIpHeaderList((string) $request->headers->get('x-forwarded-for', '')), 'x_forwarded_for');
        $append($this->parseForwardedForHeader((string) $request->headers->get('forwarded', '')), 'forwarded');
        $append($this->parseIpHeaderList((string) $request->headers->get('x-real-ip', '')), 'x_real_ip');
        $append($this->parseIpHeaderList((string) $request->headers->get('cf-connecting-ip', '')), 'cf_connecting_ip');
        $append($this->parseIpHeaderList((string) $request->ip()), 'request_ip');
        $append($this->parseIpHeaderList((string) $request->server('REMOTE_ADDR', '')), 'remote_addr');

        $tailnetContext = str_ends_with($host, '.ts.net') || $tailscaleUserLogin !== '';
        $tailnetIp = null;
        $lanIp = null;

        foreach ($observed as $candidate) {
            $ip = (string) ($candidate['ip'] ?? '');
            if ($tailnetIp === null && $this->isTailscaleIp($ip)) {
                $tailnetIp = $ip;
                $tailnetContext = true;
            }
            if ($lanIp === null && $this->isPrivateNetworkIp($ip) && !$this->isTailscaleIp($ip)) {
                $lanIp = $ip;
            }
        }

        $best = $this->pickPreferredObservedIp($observed, $tailnetContext);
        $bestIp = is_array($best) ? (string) ($best['ip'] ?? '') : '';
        $source = is_array($best) ? (string) ($best['source'] ?? '') : '';

        return [
            'best_ip' => $bestIp !== '' ? $bestIp : null,
            'source' => $source !== '' ? $source : null,
            'source_label' => $bestIp !== '' ? $this->describeObservedIp($bestIp, $source) : null,
            'observed_ips' => array_values(array_map(
                static fn (array $candidate): string => (string) ($candidate['ip'] ?? ''),
                $observed
            )),
            'tailnet_context' => $tailnetContext,
            'tailnet_ip' => $tailnetIp,
            'lan_ip' => $lanIp,
            'host' => $host,
            'tailscale_user_login' => $tailscaleUserLogin !== '' ? $tailscaleUserLogin : null,
        ];
    }

    /**
     * @param  array<int, array{ip:string,source:string}>  $observed
     * @return array{ip:string,source:string}|null
     */
    private function pickPreferredObservedIp(array $observed, bool $tailnetContext): ?array
    {
        if ($tailnetContext) {
            foreach ($observed as $candidate) {
                $ip = (string) ($candidate['ip'] ?? '');
                if ($this->isTailscaleIp($ip)) {
                    return $candidate;
                }
            }
        }

        foreach ($observed as $candidate) {
            $ip = (string) ($candidate['ip'] ?? '');
            if (!$this->isIgnoredObservedIp($ip)) {
                return $candidate;
            }
        }

        return $observed[0] ?? null;
    }

    /**
     * @param  array<string, mixed>  $existingMeta
     * @param  array{best_ip:?string,source:?string,source_label:?string,observed_ips:array<int,string>,tailnet_context:bool,tailnet_ip:?string,lan_ip:?string,host:string,tailscale_user_login:?string}  $network
     * @return array<string, mixed>
     */
    private function mergePresenceMeta(array $existingMeta, array $network): array
    {
        $meta = $existingMeta;
        $meta['network'] = array_filter([
            'best_ip' => $network['best_ip'] ?? null,
            'source' => $network['source'] ?? null,
            'source_label' => $network['source_label'] ?? null,
            'observed_ips' => $network['observed_ips'] ?? [],
            'tailnet_context' => (bool) ($network['tailnet_context'] ?? false),
            'tailnet_ip' => $network['tailnet_ip'] ?? null,
            'lan_ip' => $network['lan_ip'] ?? null,
            'host' => $network['host'] ?? null,
            'tailscale_user_login' => $network['tailscale_user_login'] ?? null,
            'updated_at' => now()->format('Y-m-d H:i:s'),
        ], static function (mixed $value): bool {
            if (is_array($value)) {
                return $value !== [];
            }

            return $value !== null && $value !== '';
        });

        return $meta;
    }

    /**
     * @return array<int, string>
     */
    private function parseIpHeaderList(string $value): array
    {
        if (trim($value) === '') {
            return [];
        }

        return collect(explode(',', $value))
            ->map(fn (string $candidate): ?string => $this->normalizeIpCandidate($candidate))
            ->filter(static fn (?string $ip): bool => $ip !== null && $ip !== '')
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function parseForwardedForHeader(string $value): array
    {
        if (trim($value) === '') {
            return [];
        }

        $ips = [];
        foreach (explode(',', $value) as $segment) {
            foreach (explode(';', $segment) as $part) {
                [$key, $rawValue] = array_pad(explode('=', $part, 2), 2, null);
                if (Str::lower(trim((string) $key)) !== 'for') {
                    continue;
                }

                $ip = $this->normalizeIpCandidate((string) $rawValue);
                if ($ip !== null && $ip !== '') {
                    $ips[] = $ip;
                }
            }
        }

        return array_values(array_unique($ips));
    }

    private function normalizeIpCandidate(string $value): ?string
    {
        $candidate = trim($value, " \t\n\r\0\x0B\"'");
        if ($candidate === '' || str_contains(Str::lower($candidate), 'unknown')) {
            return null;
        }

        if (str_contains($candidate, '%')) {
            $candidate = explode('%', $candidate, 2)[0];
        }

        if (preg_match('/^\[(.+)\](?::\d+)?$/', $candidate, $matches) === 1) {
            $candidate = $matches[1];
        } elseif (preg_match('/^([0-9]{1,3}(?:\.[0-9]{1,3}){3}):\d+$/', $candidate, $matches) === 1) {
            $candidate = $matches[1];
        }

        $candidate = trim($candidate, " \t\n\r\0\x0B\"'");
        if (filter_var($candidate, FILTER_VALIDATE_IP) === false) {
            return null;
        }

        return Str::lower($candidate);
    }

    private function isIgnoredObservedIp(string $ip): bool
    {
        if ($ip === '') {
            return true;
        }

        return IpUtils::checkIp($ip, [
            '0.0.0.0/32',
            '127.0.0.0/8',
            '169.254.0.0/16',
            '::/128',
            '::1/128',
            'fe80::/10',
        ]);
    }

    private function isTailscaleIp(string $ip): bool
    {
        if ($ip === '') {
            return false;
        }

        return IpUtils::checkIp($ip, [
            '100.64.0.0/10',
            'fd7a:115c:a1e0::/48',
        ]);
    }

    private function isPrivateNetworkIp(string $ip): bool
    {
        if ($ip === '' || $this->isIgnoredObservedIp($ip)) {
            return false;
        }

        return IpUtils::checkIp($ip, [
            '10.0.0.0/8',
            '172.16.0.0/12',
            '192.168.0.0/16',
            'fc00::/7',
        ]);
    }

    private function describeObservedIp(string $ip, string $source): string
    {
        if ($this->isTailscaleIp($ip)) {
            return 'Tailnet';
        }
        if ($this->isPrivateNetworkIp($ip)) {
            return 'LAN';
        }

        return match ($source) {
            'x_forwarded_for', 'forwarded', 'x_real_ip', 'cf_connecting_ip' => 'Proxy',
            'remote_addr' => 'Directa',
            default => 'Actual',
        };
    }

    /**
     * @param  array<string, int>  $columns
     * @return array<string>
     */
    private function buildSelectColumns(array $columns): array
    {
        $select = ['id', 'codigo', 'nombre', 'sucursal_id'];
        foreach ([
            'activo',
            'usa_caja_registradora',
            'apertura_automatica',
            'integracion_driver',
            'usa_impresora_termica',
            'impresora_driver',
            'impresora_nombre',
            'impresora_host',
            'impresora_puerto',
            'impresora_ancho_mm',
            'ticket_plantilla_codigo',
            'cash_close_ticket_plantilla_codigo',
            'cash_close_auto_print',
            'cash_close_report_mode',
            'tipo_registro',
            'owner_user_id',
            'session_scope_id',
            'device_fingerprint',
            'dispositivo',
            'plataforma',
            'navegador',
            'host_hint',
            'ip_ultima',
            'estado',
            'nombre_visible',
            'registrado_en',
            'ultimo_acceso_at',
            'ultimo_heartbeat_at',
            'eliminado_en',
            'meta_json',
        ] as $column) {
            if (isset($columns[$column])) {
                $select[] = $column;
            }
        }

        return $select;
    }

    /**
     * @param  array<string, int>  $columns
     * @return array<string, mixed>|null
     */
    private function findByTokenHash(string $tokenHash, array $columns): ?array
    {
        $select = $this->buildSelectColumns($columns);

        $row = DB::table('pos_equipos')
            ->where('token_hash', '=', $tokenHash)
            ->first($select);
        if ($row === null) {
            return null;
        }

        return $this->mapRow($row, $columns);
    }

    /**
     * @param  object  $row
     * @param  array<string, int>  $columns
     * @return array<string, mixed>
     */
    private function mapRow(object $row, array $columns): array
    {
        $nombreBase = trim((string) ($row->nombre ?? ''));
        $nombreVisible = isset($columns['nombre_visible'])
            ? trim((string) ($row->nombre_visible ?? ''))
            : '';
        $nombreFinal = $nombreVisible !== '' ? $nombreVisible : $nombreBase;

        return [
            'id' => (int) $row->id,
            'codigo' => trim((string) ($row->codigo ?? '')),
            'nombre' => $nombreFinal,
            'nombre_visible' => $nombreVisible !== '' ? $nombreVisible : null,
            'nombre_base' => $nombreBase,
            'sucursal_id' => $row->sucursal_id !== null ? (int) $row->sucursal_id : null,
            'activo' => isset($columns['activo']) ? (bool) ($row->activo ?? true) : true,
            'usa_caja_registradora' => isset($columns['usa_caja_registradora'])
                ? (bool) ($row->usa_caja_registradora ?? true)
                : true,
            'apertura_automatica' => isset($columns['apertura_automatica'])
                ? (bool) ($row->apertura_automatica ?? false)
                : false,
            'integracion_driver' => isset($columns['integracion_driver']) && $row->integracion_driver !== null
                ? trim((string) $row->integracion_driver)
                : null,
            'usa_impresora_termica' => isset($columns['usa_impresora_termica'])
                ? (bool) ($row->usa_impresora_termica ?? false)
                : false,
            'impresora_driver' => isset($columns['impresora_driver']) && $row->impresora_driver !== null
                ? trim((string) $row->impresora_driver)
                : null,
            'impresora_nombre' => isset($columns['impresora_nombre']) && $row->impresora_nombre !== null
                ? trim((string) $row->impresora_nombre)
                : null,
            'impresora_host' => isset($columns['impresora_host']) && $row->impresora_host !== null
                ? trim((string) $row->impresora_host)
                : null,
            'impresora_puerto' => isset($columns['impresora_puerto']) && $row->impresora_puerto !== null
                ? (int) $row->impresora_puerto
                : null,
            'impresora_ancho_mm' => isset($columns['impresora_ancho_mm']) && $row->impresora_ancho_mm !== null
                ? (((int) $row->impresora_ancho_mm) === 80 ? 80 : 58)
                : 58,
            'ticket_plantilla_codigo' => isset($columns['ticket_plantilla_codigo']) && $row->ticket_plantilla_codigo !== null
                ? trim((string) $row->ticket_plantilla_codigo)
                : null,
            'cash_close_ticket_plantilla_codigo' => isset($columns['cash_close_ticket_plantilla_codigo']) && $row->cash_close_ticket_plantilla_codigo !== null
                ? trim((string) $row->cash_close_ticket_plantilla_codigo)
                : null,
            'cash_close_auto_print' => isset($columns['cash_close_auto_print'])
                ? (bool) ($row->cash_close_auto_print ?? false)
                : false,
            'cash_close_report_mode' => isset($columns['cash_close_report_mode']) && $row->cash_close_report_mode !== null
                ? trim((string) $row->cash_close_report_mode)
                : null,
            'tipo_registro' => isset($columns['tipo_registro'])
                ? $this->normalizeTipoRegistro((string) ($row->tipo_registro ?? self::MODE_PERMANENTE))
                : self::MODE_PERMANENTE,
            'owner_user_id' => isset($columns['owner_user_id']) && $row->owner_user_id !== null
                ? (int) $row->owner_user_id
                : null,
            'session_scope_id' => isset($columns['session_scope_id']) && $row->session_scope_id !== null
                ? trim((string) $row->session_scope_id)
                : null,
            'device_fingerprint' => isset($columns['device_fingerprint']) && $row->device_fingerprint !== null
                ? trim((string) $row->device_fingerprint)
                : null,
            'dispositivo' => isset($columns['dispositivo']) && $row->dispositivo !== null
                ? trim((string) $row->dispositivo)
                : null,
            'plataforma' => isset($columns['plataforma']) && $row->plataforma !== null
                ? trim((string) $row->plataforma)
                : null,
            'navegador' => isset($columns['navegador']) && $row->navegador !== null
                ? trim((string) $row->navegador)
                : null,
            'host_hint' => isset($columns['host_hint']) && $row->host_hint !== null
                ? trim((string) $row->host_hint)
                : null,
            'ip_ultima' => isset($columns['ip_ultima']) && $row->ip_ultima !== null
                ? trim((string) $row->ip_ultima)
                : null,
            'estado' => isset($columns['estado']) && $row->estado !== null
                ? Str::lower(trim((string) $row->estado))
                : 'activo',
            'registrado_en' => isset($columns['registrado_en']) && $row->registrado_en !== null
                ? date('Y-m-d H:i:s', strtotime((string) $row->registrado_en))
                : null,
            'ultimo_acceso_at' => isset($columns['ultimo_acceso_at']) && $row->ultimo_acceso_at !== null
                ? date('Y-m-d H:i:s', strtotime((string) $row->ultimo_acceso_at))
                : null,
            'ultimo_heartbeat_at' => isset($columns['ultimo_heartbeat_at']) && $row->ultimo_heartbeat_at !== null
                ? date('Y-m-d H:i:s', strtotime((string) $row->ultimo_heartbeat_at))
                : null,
            'eliminado_en' => isset($columns['eliminado_en']) && $row->eliminado_en !== null
                ? date('Y-m-d H:i:s', strtotime((string) $row->eliminado_en))
                : null,
            'meta_json' => isset($columns['meta_json']) ? $this->decodeMeta($row->meta_json ?? null) : null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeMeta(mixed $raw): ?array
    {
        if ($raw === null) {
            return null;
        }
        if (is_array($raw)) {
            return $raw;
        }
        if (!is_string($raw) || trim($raw) === '') {
            return null;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }

    private function resolveSessionScopeId(Request $request, array $context, string $tipoRegistro): ?string
    {
        if ($tipoRegistro !== self::MODE_INVITADO) {
            return null;
        }

        $provided = isset($context['session_scope_id']) ? trim((string) $context['session_scope_id']) : '';
        if ($provided !== '') {
            return Str::limit($provided, 128, '');
        }

        $sessionId = '';
        try {
            $sessionId = trim((string) $request->session()->getId());
        } catch (\Throwable) {
            $sessionId = '';
        }

        return $sessionId !== '' ? Str::limit($sessionId, 128, '') : null;
    }

    private function resolveOwnerUserId(array $context, mixed $fallbackUserId): ?int
    {
        if (array_key_exists('owner_user_id', $context)) {
            $id = (int) $context['owner_user_id'];
            return $id > 0 ? $id : null;
        }

        $id = (int) $fallbackUserId;
        return $id > 0 ? $id : null;
    }

    private function normalizeTipoRegistro(mixed $value): string
    {
        $raw = Str::lower(trim((string) ($value ?? '')));
        if ($raw === self::MODE_INVITADO || $raw === 'guest') {
            return self::MODE_INVITADO;
        }

        return self::MODE_PERMANENTE;
    }

    private function sanitizeDisplayName(mixed $value): ?string
    {
        $name = trim((string) ($value ?? ''));
        if ($name === '') {
            return null;
        }
        $name = (string) preg_replace('/\s+/u', ' ', $name);

        return Str::limit($name, 120, '');
    }

    private function resolveSucursalId(mixed $value): ?int
    {
        $id = (int) $value;
        return $id > 0 ? $id : null;
    }

    private function ensureUniqueDisplayNameWithinBranch(
        string $displayName,
        ?int $sucursalId,
        ?int $ignoreEquipoId,
        bool $hasSucursalColumn
    ): void {
        if (!Schema::hasTable('pos_equipos')) {
            return;
        }

        $columns = array_flip(Schema::getColumnListing('pos_equipos'));
        $needle = Str::lower(trim((string) preg_replace('/\s+/u', ' ', $displayName)));
        if ($needle === '') {
            return;
        }

        $query = DB::table('pos_equipos');
        if ($hasSucursalColumn) {
            if ($sucursalId !== null && $sucursalId > 0) {
                $query->where('sucursal_id', '=', $sucursalId);
            } else {
                $query->whereNull('sucursal_id');
            }
        }
        if ($ignoreEquipoId !== null && $ignoreEquipoId > 0) {
            $query->where('id', '<>', $ignoreEquipoId);
        }
        if (isset($columns['eliminado_en'])) {
            $query->whereNull('eliminado_en');
        }

        $query->where(static function ($builder) use ($columns, $needle): void {
            if (isset($columns['nombre_visible'])) {
                $builder->whereRaw("LOWER(TRIM(REPLACE(REPLACE(COALESCE(nombre_visible, ''), '\t', ' '), '  ', ' '))) = ?", [$needle]);
                if (isset($columns['nombre'])) {
                    $builder->orWhereRaw("LOWER(TRIM(REPLACE(REPLACE(COALESCE(nombre, ''), '\t', ' '), '  ', ' '))) = ?", [$needle]);
                }
                return;
            }

            $builder->whereRaw("LOWER(TRIM(REPLACE(REPLACE(COALESCE(nombre, ''), '\t', ' '), '  ', ' '))) = ?", [$needle]);
        });

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'nombre_equipo' => 'Ya existe un equipo con ese nombre en la sucursal seleccionada.',
            ]);
        }
    }

    private function detectPlatform(string $userAgent): ?string
    {
        $ua = Str::lower($userAgent);
        if ($ua === '') {
            return null;
        }
        if (Str::contains($ua, ['windows'])) {
            return 'Windows';
        }
        if (Str::contains($ua, ['android'])) {
            return 'Android';
        }
        if (Str::contains($ua, ['iphone', 'ipad', 'ios'])) {
            return 'iOS';
        }
        if (Str::contains($ua, ['mac os', 'macintosh'])) {
            return 'macOS';
        }
        if (Str::contains($ua, ['linux'])) {
            return 'Linux';
        }

        return 'Otro';
    }

    private function detectBrowser(string $userAgent): ?string
    {
        $ua = Str::lower($userAgent);
        if ($ua === '') {
            return null;
        }
        if (Str::contains($ua, ['edg/'])) {
            return 'Edge';
        }
        if (Str::contains($ua, ['opr/', 'opera'])) {
            return 'Opera';
        }
        if (Str::contains($ua, ['chrome/'])) {
            return 'Chrome';
        }
        if (Str::contains($ua, ['firefox/'])) {
            return 'Firefox';
        }
        if (Str::contains($ua, ['safari/']) && !Str::contains($ua, ['chrome/', 'chromium/'])) {
            return 'Safari';
        }

        return 'Otro';
    }

    private function isValidToken(string $token): bool
    {
        if ($token === '') {
            return false;
        }

        return (bool) preg_match('/^[A-Za-z0-9._:-]{24,128}$/', $token);
    }

    private function generateCode(): string
    {
        for ($i = 0; $i < 32; $i++) {
            $candidate = 'POS-' . Str::upper(Str::random(6));
            $exists = DB::table('pos_equipos')->where('codigo', '=', $candidate)->exists();
            if (!$exists) {
                return $candidate;
            }
        }

        return 'POS-' . now()->format('His');
    }
}
