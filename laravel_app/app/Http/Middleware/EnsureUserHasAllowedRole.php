<?php

namespace App\Http\Middleware;

use App\Support\UserAccessService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasAllowedRole
{
    public function __construct(
        private readonly UserAccessService $userAccess
    ) {
    }

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if ($user === null) {
            return $next($request);
        }

        $roleNames = $this->userAccess->resolveRoleNames((int) $user->id);
        if ($roleNames === []) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = 'Tu usuario no tiene roles asignados. Contacta a un administrador.';
            if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'ok' => false,
                    'force_logout' => true,
                    'message' => $message,
                    'redirect_url' => route('login'),
                ], 403);
            }

            return redirect()->route('login')->with('flash', [
                'type' => 'warning',
                'title' => 'Acceso restringido',
                'message' => $message,
                'mode' => 'toast',
            ]);
        }

        if ($this->userAccess->hasAnyRole($roleNames, $roles)) {
            return $next($request);
        }

        $landingUrl = $this->userAccess->resolveLandingUrl($roleNames);
        $message = 'No tienes permisos para acceder a esta area.';
        if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
            return response()->json([
                'ok' => false,
                'message' => $message,
                'redirect_url' => $landingUrl,
            ], 403);
        }

        if ($landingUrl === $request->fullUrl()) {
            abort(403, $message);
        }

        return redirect()->to($landingUrl)->with('flash', [
            'type' => 'warning',
            'title' => 'Acceso restringido',
            'message' => $message,
            'mode' => 'toast',
        ]);
    }
}
