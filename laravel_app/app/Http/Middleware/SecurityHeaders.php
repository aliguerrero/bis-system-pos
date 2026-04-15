<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower((string) $request->getHost());
        $isTailnetHost = str_ends_with($host, '.ts.net');
        $forwardedProto = strtolower((string) $request->headers->get('x-forwarded-proto', ''));
        $isForwardedSecure = str_contains($forwardedProto, 'https');

        if ($isTailnetHost && !$request->isSecure() && !$isForwardedSecure) {
            return redirect()->away('https://' . $host . $request->getRequestUri(), 302);
        }

        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=(self)');
        $response->headers->set('Content-Security-Policy', $this->buildContentSecurityPolicy($request));

        // Force fresh HTML in browser to avoid stale Blade+Vite entrypoint caching.
        if (str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');

            if ($request->isMethod('GET') && ($request->is('login') || $request->is('registro-equipo'))) {
                $response->headers->set('Clear-Site-Data', '"cache"');
            }
        }

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function buildContentSecurityPolicy(Request $request): string
    {
        $formActionSources = ["'self'"];

        foreach ($this->allowedFormActionOrigins($request) as $origin) {
            $formActionSources[] = $origin;
        }

        $formActionSources = array_values(array_unique($formActionSources));

        return "default-src 'self'; script-src 'self' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; img-src 'self' data: blob: https://*.tile.openstreetmap.org; font-src 'self' data: https://cdn.jsdelivr.net; connect-src 'self' https://cdn.jsdelivr.net; frame-ancestors 'self'; form-action ".implode(' ', $formActionSources)."; base-uri 'self'";
    }

    /**
     * @return array<int, string>
     */
    private function allowedFormActionOrigins(Request $request): array
    {
        $origins = [];

        $configOrigin = $this->originFromUrl((string) config('app.url', ''));
        if ($configOrigin !== null) {
            $origins[] = $configOrigin;
        }

        $host = strtolower((string) $request->getHost());
        if ($host !== '') {
            $httpHost = 'http://' . $host;
            $httpsHost = 'https://' . $host;
            $origins[] = $httpHost;
            $origins[] = $httpsHost;
        }

        foreach (['localhost', '127.0.0.1'] as $localHost) {
            $origins[] = 'http://' . $localHost;
            $origins[] = 'https://' . $localHost;
        }

        return array_values(array_unique($origins));
    }

    private function originFromUrl(string $value): ?string
    {
        $url = trim($value);
        if ($url === '') {
            return null;
        }

        $parts = parse_url($url);
        if (!is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $port = isset($parts['port']) ? (int) $parts['port'] : null;

        if ($scheme === '' || $host === '') {
            return null;
        }

        $origin = $scheme . '://' . $host;
        if ($port !== null) {
            $origin .= ':' . $port;
        }

        return $origin;
    }
}
