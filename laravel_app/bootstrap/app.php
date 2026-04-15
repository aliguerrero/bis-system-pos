<?php

use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\EnsureUserHasAllowedRole;
use Illuminate\Http\Request;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->alias([
            'equipo.registrado' => \App\Http\Middleware\EnsureDeviceIsRegistered::class,
            'role.access' => EnsureUserHasAllowedRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (TokenMismatchException $exception, Request $request) {
            Log::warning('CSRF token mismatch detectado.', [
                'method' => strtoupper($request->method()),
                'path' => '/'.ltrim($request->path(), '/'),
                'expects_json' => $request->expectsJson(),
                'ip' => $request->ip(),
                'user_agent' => (string) $request->userAgent(),
                'referer' => (string) $request->headers->get('referer', ''),
                'has_xsrf_cookie' => $request->cookies->has('XSRF-TOKEN'),
                'has_session_cookie' => $request->cookies->has(config('session.cookie')),
                'has_header_x_csrf_token' => $request->headers->has('X-CSRF-TOKEN'),
                'has_header_x_xsrf_token' => $request->headers->has('X-XSRF-TOKEN'),
                'session_id' => $request->session()->getId(),
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'La sesion expiro. Recarga e intenta nuevamente.',
                ], 419);
            }

            try {
                $request->session()->regenerateToken();
            } catch (\Throwable) {
                // Ignore session regeneration failures on exception handling.
            }

            if ($request->is('login') || $request->routeIs('login') || $request->routeIs('login.*')) {
                return redirect()
                    ->route('login')
                    ->withInput($request->except('password'))
                    ->withErrors([
                        'login' => 'La sesion del formulario expiro. Intenta nuevamente.',
                    ]);
            }

            return redirect()
                ->back()
                ->withInput($request->except('password'))
                ->with('flash', [
                    'type' => 'warning',
                    'title' => 'Sesion expirada',
                    'message' => 'La accion expiro por seguridad. Intenta nuevamente.',
                    'mode' => 'toast',
                ]);
        });
    })->create();
