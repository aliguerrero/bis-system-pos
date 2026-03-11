<?php

namespace App\Support;

use App\Models\BiopagoConfiguracion;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class BiopagoGateway
{
    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function probeScope(?int $equipoId, ?int $sucursalId, array $context = []): array
    {
        $config = $this->resolveActiveConfiguration($equipoId, $sucursalId);
        if ($config === null) {
            return [
                'ok' => false,
                'message' => 'No hay una configuracion BioPago activa para este equipo.',
                'configuracion' => null,
            ];
        }

        return $this->probeConfiguration($config, $context);
    }

    public function resolveActiveConfiguration(?int $equipoId, ?int $sucursalId): ?BiopagoConfiguracion
    {
        if (!Schema::hasTable('biopago_configuraciones')) {
            return null;
        }

        $query = BiopagoConfiguracion::query()
            ->where('activo', '=', true);

        if ($equipoId !== null && $equipoId > 0) {
            $equipoConfig = (clone $query)
                ->where('ambito', '=', 'equipo')
                ->where('equipo_id', '=', $equipoId)
                ->orderByDesc('id')
                ->first();
            if ($equipoConfig !== null) {
                return $equipoConfig;
            }
        }

        if ($sucursalId !== null && $sucursalId > 0) {
            $sucursalConfig = (clone $query)
                ->where('ambito', '=', 'sucursal')
                ->where('sucursal_id', '=', $sucursalId)
                ->orderByDesc('id')
                ->first();
            if ($sucursalConfig !== null) {
                return $sucursalConfig;
            }
        }

        return (clone $query)
            ->where('ambito', '=', 'global')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function probeConfiguration(BiopagoConfiguracion $config, array $context = []): array
    {
        $baseUrl = trim((string) $config->api_base_url);
        if ($baseUrl === '') {
            $result = [
                'ok' => false,
                'message' => 'La configuracion BioPago no tiene URL de API.',
                'status_code' => null,
                'body' => null,
                'duration_ms' => 0,
                'configuracion_id' => (int) $config->id,
            ];
            $this->persistProbeResult($config, $result);

            return $result;
        }

        $startedAt = microtime(true);

        try {
            $response = $this->client($config)->get($this->resolveProbeUrl($config));
            $result = $this->normalizeProbeResponse($config, $response, $startedAt);
        } catch (ConnectionException $exception) {
            $result = $this->normalizeTransportError($config, $exception, $startedAt, 'BioPago no respondio a tiempo.');
        } catch (RequestException $exception) {
            $response = $exception->response;
            $result = $response instanceof Response
                ? $this->normalizeProbeResponse($config, $response, $startedAt)
                : $this->normalizeTransportError($config, $exception, $startedAt, 'No se pudo verificar BioPago.');
        } catch (Throwable $exception) {
            $result = $this->normalizeTransportError($config, $exception, $startedAt, 'No se pudo verificar BioPago.');
        }

        $this->persistProbeResult($config, $result);

        return $result;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function authorize(BiopagoConfiguracion $config, array $payload): array
    {
        $startedAt = microtime(true);

        try {
            $response = $this->client($config)->post($this->resolveAuthorizeUrl($config), $payload);
            return $this->normalizeAuthorizeResponse($config, $response, $startedAt, $payload);
        } catch (ConnectionException $exception) {
            return $this->normalizeAuthorizeError($config, $exception, $startedAt, $payload, 'BioPago no respondio a tiempo.');
        } catch (RequestException $exception) {
            $response = $exception->response;
            if ($response instanceof Response) {
                return $this->normalizeAuthorizeResponse($config, $response, $startedAt, $payload);
            }

            return $this->normalizeAuthorizeError($config, $exception, $startedAt, $payload, 'No se pudo autorizar el cobro BioPago.');
        } catch (Throwable $exception) {
            return $this->normalizeAuthorizeError($config, $exception, $startedAt, $payload, 'No se pudo autorizar el cobro BioPago.');
        }
    }

    /**
     * @param  array<string, mixed>  $result
     */
    public function persistProbeResult(BiopagoConfiguracion $config, array $result): void
    {
        $config->forceFill([
            'ultima_prueba_at' => now(),
            'ultima_prueba_estado' => ($result['ok'] ?? false) ? 'ok' : 'error',
            'ultima_prueba_mensaje' => Str::limit((string) ($result['message'] ?? ''), 255, ''),
        ])->save();
    }

    private function client(BiopagoConfiguracion $config): PendingRequest
    {
        $request = Http::timeout(max(5, (int) ($config->timeout_segundos ?? 30)))
            ->acceptJson()
            ->asJson()
            ->withHeaders([
                'X-Biopago-Proveedor' => Str::upper(trim((string) ($config->proveedor ?? 'BDV'))),
                'X-Biopago-Modo' => Str::lower(trim((string) ($config->modo ?? 'produccion'))),
            ]);

        $username = $this->decryptNullable($config->api_usuario_enc);
        $password = $this->decryptNullable($config->api_clave_enc);
        if ($username !== null && $password !== null) {
            $request = $request->withBasicAuth($username, $password);
        }

        return $request;
    }

    private function resolveProbeUrl(BiopagoConfiguracion $config): string
    {
        $baseUrl = rtrim(trim((string) $config->api_base_url), '/');

        return $baseUrl . '/health';
    }

    private function resolveAuthorizeUrl(BiopagoConfiguracion $config): string
    {
        $baseUrl = rtrim(trim((string) $config->api_base_url), '/');

        return $baseUrl . '/authorize';
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeProbeResponse(BiopagoConfiguracion $config, Response $response, float $startedAt): array
    {
        $body = trim((string) $response->body());
        $json = $response->json();
        $statusText = '';
        if (is_array($json)) {
            $statusText = Str::lower(trim((string) ($json['status'] ?? $json['estado'] ?? $json['message'] ?? '')));
        } elseif ($body !== '') {
            $statusText = Str::lower($body);
        }

        $ok = $response->successful()
            && (
                $statusText === ''
                || $statusText === 'ok'
                || $statusText === 'healthy'
                || $statusText === 'available'
                || $statusText === 'success'
                || str_contains($statusText, 'ok')
            );

        return [
            'ok' => $ok,
            'message' => $ok
                ? 'Endpoint BioPago disponible.'
                : Str::limit($body !== '' ? $body : (string) ($json['message'] ?? 'BioPago no disponible.'), 255, ''),
            'status_code' => $response->status(),
            'body' => $body !== '' ? $body : $json,
            'duration_ms' => $this->elapsedMs($startedAt),
            'configuracion_id' => (int) $config->id,
        ];
    }

    /**
     * @param  array<string, mixed>  $requestPayload
     * @return array<string, mixed>
     */
    private function normalizeAuthorizeResponse(BiopagoConfiguracion $config, Response $response, float $startedAt, array $requestPayload): array
    {
        $json = $response->json();
        $body = trim((string) $response->body());
        $statusText = is_array($json)
            ? Str::lower(trim((string) ($json['status'] ?? $json['estado'] ?? $json['result'] ?? '')))
            : '';
        $code = is_array($json)
            ? trim((string) ($json['code'] ?? $json['codigo'] ?? $json['response_code'] ?? ''))
            : '';
        $reference = is_array($json)
            ? trim((string) ($json['reference'] ?? $json['referencia'] ?? $json['transaction_id'] ?? ''))
            : '';
        $message = is_array($json)
            ? trim((string) ($json['message'] ?? $json['mensaje'] ?? $json['detail'] ?? ''))
            : $body;

        $ok = $response->successful()
            && (
                in_array($statusText, ['ok', 'approved', 'autorizado', 'success'], true)
                || in_array($code, ['0', '00'], true)
            );

        return [
            'ok' => $ok,
            'message' => $message !== '' ? Str::limit($message, 255, '') : ($ok ? 'Cobro BioPago autorizado.' : 'BioPago rechazo la operacion.'),
            'status_code' => $response->status(),
            'codigo' => $code !== '' ? $code : null,
            'referencia' => $reference !== '' ? $reference : null,
            'body' => $body !== '' ? $body : $json,
            'duration_ms' => $this->elapsedMs($startedAt),
            'request_payload' => $requestPayload,
            'configuracion_id' => (int) $config->id,
        ];
    }

    /**
     * @param  array<string, mixed>  $requestPayload
     * @return array<string, mixed>
     */
    private function normalizeAuthorizeError(BiopagoConfiguracion $config, Throwable $exception, float $startedAt, array $requestPayload, string $defaultMessage): array
    {
        return [
            'ok' => false,
            'message' => Str::limit(trim($exception->getMessage()) !== '' ? $exception->getMessage() : $defaultMessage, 255, ''),
            'status_code' => null,
            'codigo' => null,
            'referencia' => null,
            'body' => null,
            'duration_ms' => $this->elapsedMs($startedAt),
            'request_payload' => $requestPayload,
            'configuracion_id' => (int) $config->id,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeTransportError(BiopagoConfiguracion $config, Throwable $exception, float $startedAt, string $defaultMessage): array
    {
        return [
            'ok' => false,
            'message' => Str::limit(trim($exception->getMessage()) !== '' ? $exception->getMessage() : $defaultMessage, 255, ''),
            'status_code' => null,
            'body' => null,
            'duration_ms' => $this->elapsedMs($startedAt),
            'configuracion_id' => (int) $config->id,
        ];
    }

    private function decryptNullable(?string $value): ?string
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }

        try {
            return Crypt::decryptString($raw);
        } catch (Throwable) {
            return null;
        }
    }

    private function elapsedMs(float $startedAt): int
    {
        return max(0, (int) round((microtime(true) - $startedAt) * 1000));
    }
}
