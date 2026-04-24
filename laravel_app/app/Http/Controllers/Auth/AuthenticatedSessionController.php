<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Support\PosEquipoRegistry;
use App\Support\UserAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    private const MAX_ATTEMPTS = 5;
    private const LOCK_MINUTES = 15;

    public function __construct(
        private readonly PosEquipoRegistry $equipoRegistry,
        private readonly UserAccessService $userAccess
    ) {
    }

    public function create(Request $request): View
    {
        $request->session()->regenerateToken();
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();
        $login = trim((string) $credentials['login']);
        $isEmail = filter_var($login, FILTER_VALIDATE_EMAIL) !== false;
        $identifier = $isEmail ? Str::lower($login) : $login;
        $password = (string) $credentials['password'];
        $remember = (bool) ($credentials['remember'] ?? false);

        $throttleKey = $this->throttleKey($request, $identifier);

        if ($this->tooManyLoginAttempts($throttleKey)) {
            $this->recordLoginAttempt($request, null, false);
            $seconds = $this->availableLoginThrottleSeconds($throttleKey);
            throw ValidationException::withMessages([
                'login' => "Demasiados intentos. Intenta en {$seconds} segundos.",
            ]);
        }

        $user = User::query()
            ->when(
                $isEmail,
                fn ($query) => $query->where('email', $identifier),
                fn ($query) => $query->where('username', $identifier)
            )
            ->first();

        if ($user !== null && $user->status === 'inactive') {
            $this->recordLoginAttempt($request, (int) $user->id, false);
            throw ValidationException::withMessages([
                'login' => 'La cuenta esta inactiva. Contacta al administrador.',
            ]);
        }

        if ($user !== null && $user->status === 'locked' && $user->locked_until !== null && now()->lt($user->locked_until)) {
            $this->recordLoginAttempt($request, (int) $user->id, false);
            $seconds = now()->diffInSeconds($user->locked_until, false) * -1;
            throw ValidationException::withMessages([
                'login' => 'Cuenta bloqueada temporalmente. Espera '.max(1, (int) $seconds).' segundos.',
            ]);
        }

        if ($user !== null && $user->status === 'locked' && $user->locked_until !== null && now()->gte($user->locked_until)) {
            $user->forceFill([
                'status' => 'active',
                'failed_attempts' => 0,
                'locked_until' => null,
            ])->save();
        }

        $authCredentials = [
            'password' => $password,
            'status' => 'active',
        ];
        $authCredentials[$isEmail ? 'email' : 'username'] = $identifier;

        if (! Auth::attempt($authCredentials, $remember)) {
            $this->hitLoginThrottle($throttleKey);

            if ($user !== null) {
                $attempts = (int) $user->failed_attempts + 1;
                $payload = ['failed_attempts' => $attempts];
                if ($attempts >= self::MAX_ATTEMPTS) {
                    $payload['status'] = 'locked';
                    $payload['locked_until'] = now()->addMinutes(self::LOCK_MINUTES);
                }
                $user->forceFill($payload)->save();
            }

            $this->recordLoginAttempt($request, $user?->id ? (int) $user->id : null, false);

            throw ValidationException::withMessages([
                'login' => 'Credenciales invalidas.',
            ]);
        }

        $this->clearLoginThrottle($throttleKey);

        /** @var User $authenticated */
        $authenticated = Auth::user();
        $roleNames = $this->userAccess->resolveRoleNames((int) $authenticated->id);
        if ($roleNames === []) {
            $this->recordLoginAttempt($request, (int) $authenticated->id, false);
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'login' => 'Tu usuario no tiene un rol asignado. Contacta al administrador.',
            ]);
        }

        $authenticated->forceFill([
            'status' => 'active',
            'failed_attempts' => 0,
            'locked_until' => null,
            'last_login' => now(),
        ])->save();

        $this->recordLoginAttempt($request, (int) $authenticated->id, true);

        $request->session()->regenerate();

        $request->session()->forget([
            'device_registration_pending',
            'device_registration_passkey',
        ]);

        $landingUrl = $this->userAccess->resolveLandingUrl($roleNames);

        if ($this->userAccess->requiresRegisteredDevice($roleNames)) {
            $deviceResolution = $this->resolveActiveRegisteredDevice($request, (int) $authenticated->id);
            if (!($deviceResolution['ok'] ?? false)) {
                if (!empty($deviceResolution['restricted'])) {
                    $this->writeSessionAudit(
                        $request,
                        'login',
                        $authenticated,
                        'Inicio de sesion exitoso. Equipo bloqueado por seguridad.',
                        [
                            'login' => $identifier,
                            'device_access_status' => $deviceResolution['status'] ?? 'blocked',
                            'device_registration_pending' => false,
                        ]
                    );

                    $redirect = redirect()->to($landingUrl)->with('flash', [
                        'type' => 'warning',
                        'title' => $deviceResolution['title'] ?? 'Equipo bloqueado',
                        'message' => $deviceResolution['message'] ?? 'Este equipo esta bloqueado por seguridad.',
                        'mode' => 'toast',
                    ]);

                    $deviceToken = trim((string) ($deviceResolution['token'] ?? ''));
                    if ($deviceToken !== '') {
                        $redirect->withCookie(cookie('pos_equipo_token', $deviceToken, 5256000));
                    }

                    return $redirect;
                }

                $this->writeSessionAudit(
                    $request,
                    'login',
                    $authenticated,
                    'Inicio de sesion exitoso. Requiere registro de equipo para continuar.',
                    [
                        'login' => $identifier,
                        'device_registration_pending' => true,
                    ]
                );
                $request->session()->put('device_registration_pending', true);
                $request->session()->put('device_registration_passkey', Str::random(48));

                return redirect()->route('device.register');
            }

            $this->writeSessionAudit(
                $request,
                'login',
                $authenticated,
                'Inicio de sesion exitoso.',
                [
                    'login' => $identifier,
                    'landing_url' => $landingUrl,
                    'device_registration_pending' => false,
                ]
            );

            $redirect = redirect()->intended($landingUrl)->with('flash', [
                'type' => 'success',
                'title' => 'Bienvenido',
                'message' => 'Inicio de sesion exitoso.',
                'mode' => 'toast',
            ]);

            $deviceToken = trim((string) ($deviceResolution['token'] ?? ''));
            if ($deviceToken !== '') {
                $redirect->withCookie(cookie('pos_equipo_token', $deviceToken, 5256000)); // 10 years in minutes.
            }

            return $redirect;
        }

        $this->writeSessionAudit(
            $request,
            'login',
            $authenticated,
            'Inicio de sesion exitoso.',
            [
                'login' => $identifier,
                'landing_url' => $landingUrl,
                'device_registration_pending' => false,
            ]
        );

        return redirect()->intended($landingUrl)->with('flash', [
            'type' => 'success',
            'title' => 'Bienvenido',
            'message' => 'Inicio de sesion exitoso.',
            'mode' => 'toast',
        ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        $userId = $user ? (int) $user->id : null;
        $sessionId = trim((string) $request->session()->getId());
        if ($user instanceof User) {
            $this->writeSessionAudit($request, 'logout', $user, 'Cierre de sesion manual.', [
                'session_id' => $sessionId !== '' ? $sessionId : null,
            ]);
        }
        try {
            $this->equipoRegistry->releaseGuestBySession($userId, $sessionId !== '' ? $sessionId : null);
            $this->equipoRegistry->releaseStrictSessionLockForRequest($request);
        } catch (\Throwable) {
            // Ignore release errors on logout.
        }

        Auth::guard('web')->logout();

        $request->session()->forget([
            'device_registration_pending',
            'device_registration_passkey',
        ]);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('flash', [
            'type' => 'info',
            'title' => 'Sesion cerrada',
            'message' => 'Has cerrado sesion correctamente.',
            'mode' => 'toast',
        ]);
    }

    private function throttleKey(Request $request, string $identifier): string
    {
        return Str::transliterate(Str::lower($identifier).'|'.$request->ip());
    }

    private function tooManyLoginAttempts(string $throttleKey): bool
    {
        try {
            return RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS);
        } catch (\Throwable) {
            return false;
        }
    }

    private function availableLoginThrottleSeconds(string $throttleKey): int
    {
        try {
            return max(1, (int) RateLimiter::availableIn($throttleKey));
        } catch (\Throwable) {
            return self::LOCK_MINUTES * 60;
        }
    }

    private function hitLoginThrottle(string $throttleKey): void
    {
        try {
            RateLimiter::hit($throttleKey, self::LOCK_MINUTES * 60);
        } catch (\Throwable) {
            // El registro en login_throttle mantiene trazabilidad aunque el cache falle.
        }
    }

    private function clearLoginThrottle(string $throttleKey): void
    {
        try {
            RateLimiter::clear($throttleKey);
        } catch (\Throwable) {
            // Evita romper el login si Windows deja un archivo de cache bloqueado.
        }
    }

    private function recordLoginAttempt(Request $request, ?int $userId, bool $success): void
    {
        if (! Schema::hasTable('login_throttle')) {
            return;
        }

        $columns = array_flip(Schema::getColumnListing('login_throttle'));
        $insert = [];

        if (isset($columns['user_id'])) {
            $insert['user_id'] = $userId;
        }
        if (isset($columns['success'])) {
            $insert['success'] = $success;
        }
        if (isset($columns['ip'])) {
            $insert['ip'] = trim((string) $request->ip());
        }
        if (isset($columns['user_agent'])) {
            $insert['user_agent'] = trim((string) ($request->userAgent() ?? ''));
        }
        if (isset($columns['created_at'])) {
            $insert['created_at'] = now();
        }
        if (isset($columns['updated_at'])) {
            $insert['updated_at'] = now();
        }

        if ($insert === []) {
            return;
        }

        try {
            DB::table('login_throttle')->insert($insert);
        } catch (\Throwable) {
            // La seguridad no debe romper el flujo de autenticacion.
        }
    }

    private function writeSessionAudit(Request $request, string $action, User $user, string $detail, array $payload = []): void
    {
        if (! Schema::hasTable('audit_log')) {
            return;
        }

        $normalizedAction = in_array($action, ['login', 'logout'], true) ? $action : 'otros';
        $columns = array_flip(Schema::getColumnListing('audit_log'));
        $userId = (int) $user->id;
        $insert = [
            'tabla' => 'auth_sessions',
            'registro_id' => $userId,
            'accion' => $normalizedAction,
            'usuario_id' => $userId,
            'sucursal_id' => $user->sucursal_id,
            'ip' => trim((string) $request->ip()),
            'user_agent' => trim((string) ($request->userAgent() ?? '')),
            'detalles' => $detail,
            'payload_json' => json_encode(array_filter([
                'module' => 'auth.session',
                'action' => $normalizedAction,
                'route' => trim((string) $request->path()),
                'method' => trim((string) $request->method()),
                'session_id' => trim((string) $request->session()->getId()),
            ] + $payload, static fn ($value) => $value !== null), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_at' => now(),
        ];

        $primaryRoleId = $this->resolvePrimaryRoleId($userId);
        if ($primaryRoleId !== null) {
            $insert['rol_id'] = $primaryRoleId;
        }

        $filtered = array_intersect_key($insert, $columns);
        if ($filtered === []) {
            return;
        }

        try {
            DB::table('audit_log')->insert($filtered);
        } catch (\Throwable) {
            // La auditoria no debe bloquear login/logout.
        }
    }

    private function resolvePrimaryRoleId(int $userId): ?int
    {
        if ($userId <= 0 || ! Schema::hasTable('user_roles') || ! Schema::hasColumn('user_roles', 'user_id')) {
            return null;
        }

        $roleColumn = Schema::hasColumn('user_roles', 'role_id')
            ? 'role_id'
            : (Schema::hasColumn('user_roles', 'rol_id') ? 'rol_id' : null);

        if ($roleColumn === null) {
            return null;
        }

        $roleId = DB::table('user_roles')
            ->where('user_id', '=', $userId)
            ->orderBy($roleColumn)
            ->value($roleColumn);

        return $roleId !== null ? (int) $roleId : null;
    }

    /**
     * @return array{ok:bool,token:?string,restricted?:bool,status?:string,title?:string,message?:string}
     */
    private function resolveActiveRegisteredDevice(Request $request, ?int $ownerUserId = null): array
    {
        $token = trim((string) $this->equipoRegistry->extractToken($request));

        if ($token !== '' && preg_match('/^[A-Za-z0-9._:-]{24,128}$/', $token)) {
            $request->headers->set(PosEquipoRegistry::HEADER_NAME, $token);
            $equipo = $this->equipoRegistry->resolve($request);
            if ($equipo !== null && ($equipo['activo'] ?? false) === true) {
                return [
                    'ok' => true,
                    'token' => null,
                ];
            }

            $directive = $request->attributes->get('pos_equipo_access_directive');
            if (!is_array($directive)) {
                $directive = $this->equipoRegistry->resolveAccessDirective($request);
            }
            if (is_array($directive)) {
                return [
                    'ok' => false,
                    'token' => $token,
                    'restricted' => true,
                    'status' => trim((string) ($directive['status'] ?? 'blocked')) ?: 'blocked',
                    'title' => trim((string) ($directive['title'] ?? 'Equipo bloqueado')) ?: 'Equipo bloqueado',
                    'message' => trim((string) ($directive['message'] ?? 'Este equipo esta bloqueado por seguridad.')),
                ];
            }
        }

        $request->session()->forget([
            'pos_equipo_token',
            'pos_equipo_modo',
            'pos_equipo_nombre',
        ]);

        return [
            'ok' => false,
            'token' => null,
        ];
    }
}
