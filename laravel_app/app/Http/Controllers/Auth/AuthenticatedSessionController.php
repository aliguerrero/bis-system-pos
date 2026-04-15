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
use Illuminate\Support\Facades\RateLimiter;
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

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);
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
            throw ValidationException::withMessages([
                'login' => 'La cuenta esta inactiva. Contacta al administrador.',
            ]);
        }

        if ($user !== null && $user->status === 'locked' && $user->locked_until !== null && now()->lt($user->locked_until)) {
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
            RateLimiter::hit($throttleKey, self::LOCK_MINUTES * 60);

            if ($user !== null) {
                $attempts = (int) $user->failed_attempts + 1;
                $payload = ['failed_attempts' => $attempts];
                if ($attempts >= self::MAX_ATTEMPTS) {
                    $payload['status'] = 'locked';
                    $payload['locked_until'] = now()->addMinutes(self::LOCK_MINUTES);
                }
                $user->forceFill($payload)->save();
            }

            throw ValidationException::withMessages([
                'login' => 'Credenciales invalidas.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        /** @var User $authenticated */
        $authenticated = Auth::user();
        $roleNames = $this->userAccess->resolveRoleNames((int) $authenticated->id);
        if ($roleNames === []) {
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

        $request->session()->regenerate();

        $request->session()->forget([
            'device_registration_pending',
            'device_registration_passkey',
        ]);

        $landingUrl = $this->userAccess->resolveLandingUrl($roleNames);

        if ($this->userAccess->requiresRegisteredDevice($roleNames)) {
            $deviceResolution = $this->resolveActiveRegisteredDevice($request, (int) $authenticated->id);
            if (!($deviceResolution['ok'] ?? false)) {
                $request->session()->put('device_registration_pending', true);
                $request->session()->put('device_registration_passkey', Str::random(48));

                return redirect()->route('device.register');
            }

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

    /**
     * @return array{ok:bool,token:?string}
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
