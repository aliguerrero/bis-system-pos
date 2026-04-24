<?php

namespace App\Http\Middleware;

use App\Support\PosEquipoRegistry;
use App\Support\UserAccessService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDeviceIsRegistered
{
    public function __construct(
        private readonly PosEquipoRegistry $equipoRegistry,
        private readonly UserAccessService $userAccess
    ) {
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Do not redirect JSON/API calls to avoid breaking background polling.
        if ($request->is('api/*') || $request->ajax() || $request->wantsJson()) {
            return $next($request);
        }

        if ($request->routeIs('logout')) {
            return $next($request);
        }

        $user = $request->user();
        if ($user !== null) {
            $roleNames = $this->userAccess->resolveRoleNames((int) $user->id);
            if (!$this->userAccess->requiresRegisteredDevice($roleNames)) {
                if ($request->routeIs('device.register') || $request->routeIs('device.register.store')) {
                    return redirect()->to($this->userAccess->resolveLandingUrl($roleNames));
                }

                $request->session()->forget([
                    'device_registration_pending',
                    'device_registration_passkey',
                    'device_registration_bootstrap_pending',
                ]);

                return $next($request);
            }
        }

        $isDeviceRegisterRoute = $request->routeIs('device.register') || $request->routeIs('device.register.store');
        $isPending = (bool) $request->session()->get('device_registration_pending', false);
        $hasBootstrapPending = (bool) $request->session()->get('device_registration_bootstrap_pending', false);
        $isBootstrapRetry = (bool) $request->query('_device_bootstrap_retry', false);
        $token = $this->equipoRegistry->extractToken($request);

        if (!empty($token)) {
            $request->headers->set(PosEquipoRegistry::HEADER_NAME, $token);
            $equipo = $this->equipoRegistry->resolve($request);
            $accessDirective = $request->attributes->get('pos_equipo_access_directive');

            if ($equipo !== null && ($equipo['activo'] ?? false) === true) {
                if ($isPending) {
                    $request->session()->forget([
                        'device_registration_pending',
                        'device_registration_passkey',
                    ]);
                }
                if ($hasBootstrapPending) {
                    $request->session()->forget('device_registration_bootstrap_pending');
                }

                if ($isDeviceRegisterRoute) {
                    return redirect()->to($this->userAccess->resolveLandingUrlForUser($request->user()));
                }

                return $next($request);
            }

            if (is_array($accessDirective) || ($accessDirective = $this->equipoRegistry->resolveAccessDirective($request)) !== null) {
                $request->session()->forget([
                    'device_registration_pending',
                    'device_registration_passkey',
                    'device_registration_bootstrap_pending',
                ]);

                return $next($request);
            }

            if ((bool) $request->attributes->get('pos_equipo_session_conflict', false)) {
                if (! $isPending) {
                    $request->session()->put('device_registration_pending', true);
                }

                if ($isDeviceRegisterRoute) {
                    return $next($request);
                }

                return redirect()->route('device.register')->with('flash', [
                    'type' => 'warning',
                    'title' => 'Equipo en uso',
                    'message' => 'Este equipo POS ya esta activo en otra sesion. Cierra la sesion anterior o espera que venza el bloqueo.',
                    'mode' => 'toast',
                ]);
            }
        }

        if ($hasBootstrapPending && !$isDeviceRegisterRoute && !$isBootstrapRetry) {
            $request->session()->forget('device_registration_bootstrap_pending');
            return redirect()->to($request->fullUrlWithQuery([
                '_device_bootstrap_retry' => 1,
            ]));
        }

        $request->session()->forget('device_registration_bootstrap_pending');
        $request->session()->forget([
            'pos_equipo_token',
            'pos_equipo_modo',
            'pos_equipo_nombre',
        ]);

        if (! $isPending) {
            $request->session()->put('device_registration_pending', true);
        }

        if ($isDeviceRegisterRoute) {
            return $next($request);
        }

        return redirect()->route('device.register');
    }
}
