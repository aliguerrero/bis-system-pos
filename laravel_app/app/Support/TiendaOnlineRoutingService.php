<?php

namespace App\Support;

use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Arr;
use Throwable;

class TiendaOnlineRoutingService
{
    public function __construct(
        private readonly HttpFactory $http
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function route(float $originLat, float $originLng, float $destLat, float $destLng): array
    {
        [$originLat, $originLng, $destLat, $destLng, $normalizationNotes] = $this->normalizeCoordinates(
            $originLat,
            $originLng,
            $destLat,
            $destLng
        );

        $profile = trim((string) config('services.tienda_online_routing.profile', 'driving'));
        if ($profile === '') {
            $profile = 'driving';
        }
        $timeout = max(3, (int) config('services.tienda_online_routing.timeout', 8));
        $retryAttempts = max(0, (int) config('services.tienda_online_routing.retry_attempts', 0));
        $retrySleepMs = max(0, (int) config('services.tienda_online_routing.retry_sleep_ms', 250));
        $failureMessages = [];

        foreach ($this->routingBaseUrls() as $baseUrl) {
            $url = $baseUrl
                . '/route/v1/'
                . rawurlencode($profile)
                . '/'
                . $this->formatCoordinate($originLng) . ',' . $this->formatCoordinate($originLat)
                . ';'
                . $this->formatCoordinate($destLng) . ',' . $this->formatCoordinate($destLat);

            try {
                $request = $this->http
                    ->acceptJson()
                    ->timeout($timeout);

                if ($retryAttempts > 0) {
                    $request = $request->retry($retryAttempts, $retrySleepMs, throw: false);
                }

                $response = $request->get($url, [
                    'overview' => 'simplified',
                    'geometries' => 'geojson',
                    'alternatives' => 'false',
                    'steps' => 'false',
                    'annotations' => 'false',
                ]);
            } catch (Throwable) {
                $failureMessages[] = $this->routingFailureMessage();
                continue;
            }

            if (!$response->successful()) {
                $failureMessages[] = $this->routingFailureMessage();
                continue;
            }

            $payload = $response->json();
            if (!is_array($payload) || trim((string) ($payload['code'] ?? '')) !== 'Ok') {
                $failureMessages[] = $this->routingFailureMessage();
                continue;
            }

            $route = Arr::first(is_array($payload['routes'] ?? null) ? $payload['routes'] : []);
            if (!is_array($route)) {
                $failureMessages[] = $this->routingFailureMessage();
                continue;
            }

            $distanceMeters = (float) ($route['distance'] ?? 0);
            $durationSeconds = (float) ($route['duration'] ?? 0);
            if ($distanceMeters <= 0 || $durationSeconds <= 0) {
                $failureMessages[] = $this->routingFailureMessage();
                continue;
            }

            $distanceKm = round($distanceMeters / 1000, 3);
            $etaMinutes = max(1, (int) ceil($durationSeconds / 60));

            return [
                'ok' => true,
                'distance_km' => $distanceKm,
                'eta_minutes' => $etaMinutes,
                'provider' => $this->providerNameForBaseUrl($baseUrl),
                'is_estimated' => false,
                'message' => $this->routeNoticeForBaseUrl($baseUrl, $normalizationNotes),
                'path' => $this->normalizeRoutePath(
                    $route['geometry'] ?? null,
                    $originLat,
                    $originLng,
                    $destLat,
                    $destLng
                ),
                'raw' => [
                    'distance_m' => $distanceMeters,
                    'duration_s' => $durationSeconds,
                ],
            ];
        }

        return $this->estimatedRoute(
            $originLat,
            $originLng,
            $destLat,
            $destLng,
            array_values(array_unique(array_merge(
                [$this->routingFailureMessage()],
                $normalizationNotes,
                $failureMessages
            )))
        );
    }

    /**
     * @return array<int, string>
     */
    private function routingBaseUrls(): array
    {
        $configured = config('services.tienda_online_routing.base_urls', []);
        $urls = is_array($configured) ? $configured : [];
        if ($urls === []) {
            $urls = [(string) config('services.tienda_online_routing.base_url', 'https://router.project-osrm.org')];
        }

        return array_values(array_filter(array_map(
            static fn ($value): string => rtrim(trim((string) $value), '/'),
            $urls
        ), static fn (string $value): bool => $value !== ''));
    }

    private function providerNameForBaseUrl(string $baseUrl): string
    {
        $normalized = trim(strtolower($baseUrl));
        if (str_contains($normalized, 'routed-bike')) {
            return 'osm-bike';
        }
        if (str_contains($normalized, 'routed-foot')) {
            return 'osm-foot';
        }
        if (str_contains($normalized, 'routed-car')) {
            return 'osm-car';
        }

        return trim((string) config('services.tienda_online_routing.provider', 'osrm'));
    }

    /**
     * @param  array<int, string>  $normalizationNotes
     */
    private function routeNoticeForBaseUrl(string $baseUrl, array $normalizationNotes): ?string
    {
        $messages = array_values(array_filter($normalizationNotes, static fn ($value): bool => trim((string) $value) !== ''));
        $normalized = trim(strtolower($baseUrl));

        if (str_contains($normalized, 'routed-bike')) {
            $messages[] = 'Ruta calculada con el proveedor alterno OSM disponible en este momento.';
        } elseif (str_contains($normalized, 'routed-foot')) {
            $messages[] = 'Ruta calculada con el proveedor alterno OSM disponible en este momento.';
        }

        return $messages !== [] ? implode(' ', array_values(array_unique($messages))) : null;
    }

    private function routingFailureMessage(): string
    {
        return 'No pudimos medir el recorrido exacto del delivery en este momento.';
    }

    /**
     * @return array{0: float, 1: float, 2: float, 3: float, 4: array<int, string>}
     */
    private function normalizeCoordinates(float $originLat, float $originLng, float $destLat, float $destLng): array
    {
        $notes = [];

        [$originLat, $originLng, $originNote] = $this->normalizeCoordinatePair($originLat, $originLng, $destLat, $destLng, 'la sucursal');
        if ($originNote !== null) {
            $notes[] = $originNote;
        }

        [$destLat, $destLng, $destNote] = $this->normalizeCoordinatePair($destLat, $destLng, $originLat, $originLng, 'el punto de entrega');
        if ($destNote !== null) {
            $notes[] = $destNote;
        }

        return [$originLat, $originLng, $destLat, $destLng, $notes];
    }

    /**
     * @return array{0: float, 1: float, 2: string|null}
     */
    private function normalizeCoordinatePair(float $lat, float $lng, float $targetLat, float $targetLng, string $label): array
    {
        $baseDistance = $this->haversineKm($lat, $lng, $targetLat, $targetLng);
        if ($baseDistance <= 500) {
            return [$lat, $lng, null];
        }

        $bestLat = $lat;
        $bestLng = $lng;
        $bestDistance = $baseDistance;
        $bestNote = null;

        foreach ([
            [$lat, -1 * $lng, 'Se ajusto automaticamente el signo de la longitud de ' . $label . '. Revisa el GPS configurado.'],
            [-1 * $lat, $lng, 'Se ajusto automaticamente el signo de la latitud de ' . $label . '. Revisa el GPS configurado.'],
            [-1 * $lat, -1 * $lng, 'Se ajustaron automaticamente las coordenadas de ' . $label . '. Revisa el GPS configurado.'],
        ] as [$candidateLat, $candidateLng, $note]) {
            if (!is_float($candidateLat) || !is_float($candidateLng)) {
                continue;
            }
            $candidateDistance = $this->haversineKm($candidateLat, $candidateLng, $targetLat, $targetLng);
            if ($candidateDistance < $bestDistance && $candidateDistance <= max(20.0, $baseDistance / 20)) {
                $bestLat = $candidateLat;
                $bestLng = $candidateLng;
                $bestDistance = $candidateDistance;
                $bestNote = $note;
            }
        }

        return [$bestLat, $bestLng, $bestNote];
    }

    /**
     * @param  array<int, string>  $messages
     * @return array<string, mixed>
     */
    private function estimatedRoute(float $originLat, float $originLng, float $destLat, float $destLng, array $messages = []): array
    {
        $baseDistanceKm = $this->haversineKm($originLat, $originLng, $destLat, $destLng);
        $factor = max(1.0, (float) config('services.tienda_online_routing.estimate_factor', 1.18));
        $speedKmh = max(8.0, (float) config('services.tienda_online_routing.estimate_speed_kmh', 24));
        $distanceKm = round(max(0.05, $baseDistanceKm * $factor), 3);
        $etaMinutes = max(1, (int) ceil(($distanceKm / $speedKmh) * 60));

        return [
            'ok' => true,
            'distance_km' => $distanceKm,
            'eta_minutes' => $etaMinutes,
            'provider' => trim((string) config('services.tienda_online_routing.provider_fallback', 'estimado')),
            'is_estimated' => true,
            'message' => $messages !== [] ? implode(' ', array_values(array_filter($messages, static fn ($value): bool => trim((string) $value) !== ''))) : null,
            'path' => $this->directPath($originLat, $originLng, $destLat, $destLng),
            'raw' => [
                'mode' => 'estimated',
                'distance_air_km' => round($baseDistanceKm, 3),
                'factor' => $factor,
                'speed_kmh' => $speedKmh,
            ],
        ];
    }

    /**
     * @return array<int, array{0: float, 1: float}>|null
     */
    private function normalizeRoutePath(
        mixed $geometry,
        float $originLat,
        float $originLng,
        float $destLat,
        float $destLng
    ): ?array {
        if (!is_array($geometry) || !is_array($geometry['coordinates'] ?? null)) {
            return $this->directPath($originLat, $originLng, $destLat, $destLng);
        }

        $points = [];
        foreach ($geometry['coordinates'] as $coordinate) {
            if (!is_array($coordinate) || count($coordinate) < 2) {
                continue;
            }

            if (!is_numeric($coordinate[0]) || !is_numeric($coordinate[1])) {
                continue;
            }

            $lng = (float) $coordinate[0];
            $lat = (float) $coordinate[1];
            if (!is_finite($lat) || !is_finite($lng) || abs($lat) > 90 || abs($lng) > 180) {
                continue;
            }

            $points[] = [
                round($lat, 6),
                round($lng, 6),
            ];
        }

        if (count($points) < 2) {
            return $this->directPath($originLat, $originLng, $destLat, $destLng);
        }

        return $this->compactPath($points);
    }

    /**
     * @param  array<int, array{0: float, 1: float}>  $points
     * @return array<int, array{0: float, 1: float}>
     */
    private function compactPath(array $points): array
    {
        $maxPoints = 140;
        if (count($points) <= $maxPoints) {
            return $points;
        }

        $step = max(1, (int) ceil(count($points) / $maxPoints));
        $sampled = [];
        foreach ($points as $index => $point) {
            if ($index === 0 || $index === count($points) - 1 || $index % $step === 0) {
                $sampled[] = $point;
            }
        }

        return $sampled;
    }

    /**
     * @return array<int, array{0: float, 1: float}>|null
     */
    private function directPath(float $originLat, float $originLng, float $destLat, float $destLng): ?array
    {
        if (
            !is_finite($originLat)
            || !is_finite($originLng)
            || !is_finite($destLat)
            || !is_finite($destLng)
        ) {
            return null;
        }

        $origin = [round($originLat, 6), round($originLng, 6)];
        $dest = [round($destLat, 6), round($destLng, 6)];
        if ($origin === $dest) {
            return [$origin];
        }

        return [$origin, $dest];
    }

    private function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371.0;
        $latDelta = deg2rad($lat2 - $lat1);
        $lngDelta = deg2rad($lng2 - $lng1);
        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lngDelta / 2) ** 2;

        return $earthRadiusKm * 2 * atan2(sqrt($a), sqrt(max(0.0, 1 - $a)));
    }

    private function formatCoordinate(float $value): string
    {
        return number_format($value, 6, '.', '');
    }
}
