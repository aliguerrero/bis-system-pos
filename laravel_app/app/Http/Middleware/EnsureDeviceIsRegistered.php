<?php

namespace App\Http\Middleware;

use App\Support\PosEquipoRegistry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDeviceIsRegistered
{
    public function __construct(
        private readonly PosEquipoRegistry $equipoRegistry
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

        $isDeviceRegisterRoute = $request->routeIs('device.register') || $request->routeIs('device.register.store');
        $isPending = (bool) $request->session()->get('device_registration_pending', false);
        $token = $request->cookie('pos_equipo_token') ?? $request->session()->get('pos_equipo_token');

        if (!empty($token)) {
            $request->headers->set(PosEquipoRegistry::HEADER_NAME, $token);
            $equipo = $this->equipoRegistry->resolve($request);

            if ($equipo !== null && ($equipo['activo'] ?? false) === true) {
                if ($isPending) {
                    $request->session()->forget([
                        'device_registration_pending',
                        'device_registration_passkey',
                    ]);
                }

                if ($isDeviceRegisterRoute) {
                    return redirect()->route('dashboard');
                }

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

        $recoveredToken = null;
        $user = $request->user();
        $ownerUserId = $user && isset($user->id) ? (int) $user->id : null;
        $recovered = $this->equipoRegistry->recoverPermanentDeviceForRequest($request, $ownerUserId);
        if (is_array($recovered) && isset($recovered['token']) && isset($recovered['equipo']) && is_array($recovered['equipo'])) {
            $recoveredToken = trim((string) $recovered['token']);
            if ($recoveredToken !== '') {
                $request->session()->put('pos_equipo_token', $recoveredToken);
                $request->session()->put('pos_equipo_modo', (string) (($recovered['equipo']['tipo_registro'] ?? PosEquipoRegistry::MODE_PERMANENTE)));
                $request->session()->put('pos_equipo_nombre', (string) (($recovered['equipo']['nombre'] ?? '')));
                $request->headers->set(PosEquipoRegistry::HEADER_NAME, $recoveredToken);

                if ($isPending) {
                    $request->session()->forget([
                        'device_registration_pending',
                        'device_registration_passkey',
                    ]);
                }

                if ($isDeviceRegisterRoute) {
                    $redirect = redirect()->route('dashboard');
                    $redirect->withCookie(cookie('pos_equipo_token', $recoveredToken, 5256000)); // 10 years in minutes.
                    return $redirect;
                }

                $response = $next($request);
                $response->headers->setCookie(cookie('pos_equipo_token', $recoveredToken, 5256000));
                return $response;
            }
        }

        if (! $isPending) {
            $request->session()->put('device_registration_pending', true);
        }

        if ($isDeviceRegisterRoute) {
            return $next($request);
        }

        return redirect()->route('device.register');
    }
}
