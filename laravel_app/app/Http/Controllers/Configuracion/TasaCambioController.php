<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\TasaCambio;
use App\Support\PosAdminApprovalService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response as HttpResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TasaCambioController extends Controller
{
    /**
     * @var array<int, string>
     */
    private const SUPPORTED_CURRENCIES = [
        'VES',
        'USD',
        'EUR',
        'CNY',
        'TRY',
        'RUB',
        'USDT',
        'COP',
        'BRL',
    ];

    /**
     * @var array<string, string>
     */
    private const PROVIDERS = [
        'manual' => 'Manual',
        'bcv' => 'BCV',
        'binance' => 'Binance P2P (USDT/VES)',
        'http_json' => 'API HTTP/JSON',
    ];

    private const QUICK_MANUAL_SOURCE = 'Manual rapido';
    private const QUICK_BCV_SOURCE = 'BCV automatico';
    private const QUICK_BINANCE_SOURCE = 'Binance P2P USDT/VES';
    private const QUICK_HTTP_JSON_SOURCE = 'API HTTP/JSON';
    private const DEFAULT_RATE_VALIDITY_HOURS = 24;
    /**
     * @var array<int, string>
     */
    private const QUICK_WRITE_DENIED_ROLE_NAMES = ['cajero', 'cajera'];

    public function __construct(
        private readonly PosAdminApprovalService $posAdminApprovals
    ) {
    }

    public function list(Request $request): JsonResponse
    {
        $perPage = max(5, min(30, (int) $request->integer('per_page', 10)));
        $search = trim((string) $request->query('q', ''));

        $columns = [
            'id',
            'moneda_origen',
            'moneda_destino',
            'valor',
            'fuente',
            'fecha',
            'aprobado',
            'created_at',
        ];
        if ($this->hasRateColumn('proveedor_auto')) {
            $columns[] = 'proveedor_auto';
        }
        if ($this->hasRateColumn('proveedor_config_json')) {
            $columns[] = 'proveedor_config_json';
        }
        if ($this->hasRateColumn('vigencia_horas')) {
            $columns[] = 'vigencia_horas';
        }
        if ($this->hasRateColumn('actualizada_en')) {
            $columns[] = 'actualizada_en';
        }

        $query = TasaCambio::query()->select($columns);

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('moneda_origen', 'like', "%{$search}%")
                    ->orWhere('moneda_destino', 'like', "%{$search}%")
                    ->orWhere('fuente', 'like', "%{$search}%")
                    ->orWhere('valor', 'like', "%{$search}%")
                    ->orWhere('fecha', 'like', "%{$search}%");
                if ($this->hasRateColumn('proveedor_auto')) {
                    $builder->orWhere('proveedor_auto', 'like', "%{$search}%");
                }
            });
        }

        if ($this->hasRateColumn('actualizada_en')) {
            $query->orderByDesc('actualizada_en');
        }

        $paginator = $query->orderByDesc('fecha')->orderByDesc('id')->paginate($perPage)->withQueryString();
        $now = Carbon::now();
        $rows = collect($paginator->items())->map(fn (TasaCambio $tasa): array => $this->buildRateUiRow($tasa, $now))->values();
        $staleTotal = $rows->where('esta_vencida', true)->count();

        return response()->json([
            'columns' => [
                ['key' => 'par', 'label' => 'Par'],
                ['key' => 'valor_label', 'label' => 'Tasa'],
                ['key' => 'fecha_label', 'label' => 'Fecha'],
                ['key' => 'actualizada_label', 'label' => 'Actualizada'],
                ['key' => 'fuente', 'label' => 'Fuente'],
                ['key' => 'vigencia_label', 'label' => 'Vigencia'],
                ['key' => 'estado', 'label' => 'Estado'],
                ['key' => 'creado_el', 'label' => 'Registro'],
            ],
            'rows' => $rows,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'filters' => [
                'q' => $search,
            ],
            'meta' => [
                'currencies' => $this->currenciesOptions(),
                'providers' => $this->providerOptions(),
                'stale_total' => $staleTotal,
                'default_vigencia_horas' => self::DEFAULT_RATE_VALIDITY_HOURS,
                'supports_provider_config' => $this->hasRateColumn('proveedor_config_json'),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $payload = $this->validatePayload($request);
        $existing = $this->findLatestByPair(
            (string) $payload['moneda_origen'],
            (string) $payload['moneda_destino']
        );
        $data = $this->buildRateWritePayload($payload);

        if ($existing !== null) {
            $existing->fill($data)->save();

            return response()->json([
                'ok' => true,
                'message' => 'Ya existia una tasa para ese par. Se actualizo correctamente.',
                'data' => ['id' => (int) $existing->id, 'upsert' => true],
            ]);
        }

        $tasa = TasaCambio::query()->create($data);

        return response()->json([
            'ok' => true,
            'message' => 'Tasa de cambio creada correctamente.',
            'data' => ['id' => $tasa->id],
        ], 201);
    }

    public function update(Request $request, TasaCambio $tasaCambio): JsonResponse
    {
        $payload = $this->validatePayload($request, $tasaCambio);
        $tasaCambio->fill($this->buildRateWritePayload($payload))->save();

        return response()->json([
            'ok' => true,
            'message' => 'Tasa de cambio actualizada correctamente.',
        ]);
    }

    public function destroy(TasaCambio $tasaCambio): JsonResponse
    {
        try {
            $tasaCambio->delete();
        } catch (QueryException $exception) {
            return response()->json([
                'ok' => false,
                'message' => 'No se puede eliminar la tasa de cambio porque esta siendo utilizada.',
            ], 409);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Tasa de cambio eliminada correctamente.',
        ]);
    }

    public function autoRate(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'provider' => ['required', Rule::in(['bcv', 'binance', 'http_json'])],
            'moneda_origen' => ['required', 'string', 'max:10'],
            'moneda_destino' => ['required', 'string', 'max:10'],
            'fecha' => ['nullable', 'date'],
            'vigencia_horas' => ['nullable', 'integer', 'min:1', 'max:720'],
            'proveedor_config_json' => ['nullable', 'string', 'max:20000'],
        ], [
            'provider.required' => 'Debes seleccionar un proveedor automatico.',
            'provider.in' => 'El proveedor seleccionado no es valido.',
            'moneda_origen.required' => 'La moneda origen es obligatoria.',
            'moneda_destino.required' => 'La moneda destino es obligatoria.',
        ]);

        $provider = (string) $payload['provider'];
        $origen = strtoupper(trim((string) $payload['moneda_origen']));
        $destino = strtoupper(trim((string) $payload['moneda_destino']));
        $fecha = isset($payload['fecha']) && $payload['fecha'] !== ''
            ? (string) $payload['fecha']
            : $this->todayInDisplayTimezone();
        $providerConfigRaw = $payload['proveedor_config_json'] ?? null;
        $vigenciaHoras = $this->normalizeValidityHours($payload['vigencia_horas'] ?? null);

        if ($origen === $destino) {
            return response()->json([
                'message' => 'La moneda origen y destino deben ser diferentes.',
                'errors' => [
                    'moneda_destino' => ['La moneda origen y destino deben ser diferentes.'],
                ],
            ], 422);
        }

        try {
            $providerConfig = $this->decodeProviderConfig($providerConfigRaw);
            $resolved = $this->resolveProviderRate($provider, $origen, $destino, $providerConfig);
            $valor = round((float) $resolved['rate'], 2);

            return response()->json([
                'ok' => true,
                'data' => [
                    'provider' => $provider,
                    'moneda_origen' => $origen,
                    'moneda_destino' => $destino,
                    'valor' => number_format($valor, 2, '.', ''),
                    'valor_label' => number_format($valor, 2, ',', '.'),
                    'fuente' => (string) ($resolved['source'] ?? $this->providerLabel($provider)),
                    'fecha' => $fecha,
                    'vigencia_horas' => $vigenciaHoras,
                    'proveedor_config_json' => $providerConfig !== [] ? json_encode($providerConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                    'meta' => $resolved['meta'] ?? [],
                ],
            ]);
        } catch (\InvalidArgumentException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'errors' => [
                    'provider' => [$exception->getMessage()],
                ],
            ], 422);
        } catch (ConnectionException $exception) {
            return response()->json([
                'message' => 'No se pudo conectar con el proveedor automatico. Revisa conectividad y certificados SSL del servidor.',
            ], 503);
        } catch (\Throwable $exception) {
            return response()->json([
                'message' => 'No se pudo obtener la tasa automatica.',
            ], 500);
        }
    }

    public function quickSummary(Request $request): JsonResponse
    {
        $now = Carbon::now();
        $rows = collect($this->quickPairMap())
            ->map(function (array $pair, string $pairKey) use ($now): ?array {
                $latest = $pair['latest'] ?? null;
                if ($latest === null) {
                    return null;
                }

                return $this->quickRateRow($pairKey, $pair, $latest, $now);
            })
            ->filter(static fn ($row): bool => is_array($row))
            ->values();
        $snapshot = $rows
            ->map(static fn (array $row): array => [
                'pair_key' => (string) ($row['pair_key'] ?? ''),
                'valor' => (string) ($row['valor'] ?? ''),
                'actualizada_en' => (string) ($row['actualizada_en'] ?? ''),
            ])
            ->values()
            ->all();

        return response()->json([
            'ok' => true,
            'rows' => $rows,
            'meta' => [
                'today' => $this->todayInDisplayTimezone(),
                'manual_source' => self::QUICK_MANUAL_SOURCE,
                'stale_total' => $rows->where('esta_vencida', true)->count(),
                'snapshot_hash' => sha1(json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]'),
            ],
        ]);
    }

    public function quickAutoRefresh(Request $request): JsonResponse
    {
        $pairs = $this->quickPairMap();
        $pairKeys = array_keys($pairs);

        $payload = $request->validate([
            'pair_key' => ['nullable', Rule::in($pairKeys)],
            'fecha' => ['nullable', 'date'],
            'admin_password' => ['nullable', 'string', 'min:6', 'max:120'],
            'approval_request_id' => ['nullable', 'integer', 'min:1'],
        ], [
            'pair_key.in' => 'El par solicitado no es valido para la utilidad rapida.',
            'admin_password.min' => 'La clave de administrador ingresada no es valida.',
        ]);

        $approvalPayload = $this->buildQuickRatesAutoApprovalPayload(
            isset($payload['pair_key']) ? (string) $payload['pair_key'] : ''
        );
        if (($forbidden = $this->guardQuickRatesWriteAccess(
            $request,
            $approvalPayload,
            $this->buildQuickRatesAutoApprovalContextKey($approvalPayload)
        )) !== null) {
            return $forbidden;
        }

        if (isset($payload['pair_key']) && trim((string) $payload['pair_key']) !== '') {
            $selected = (string) $payload['pair_key'];
            if (!isset($pairs[$selected])) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Ese par no tiene tasa existente para actualizar.',
                ], 422);
            }
            if ((string) ($pairs[$selected]['provider'] ?? 'manual') === 'manual') {
                return response()->json([
                    'ok' => false,
                    'message' => 'Ese par esta en modo manual y no tiene proveedor automatico.',
                ], 422);
            }
            $selectedKeys = [$selected];
        } else {
            $selectedKeys = array_values(array_filter($pairKeys, fn (string $pairKey): bool => (string) ($pairs[$pairKey]['provider'] ?? 'manual') !== 'manual'));
        }

        if ($selectedKeys === []) {
            return response()->json([
                'ok' => false,
                'message' => 'No hay tasas configuradas con proveedor automatico.',
            ], 422);
        }

        $fecha = isset($payload['fecha']) && trim((string) $payload['fecha']) !== ''
            ? (string) $payload['fecha']
            : $this->todayInDisplayTimezone();
        $now = Carbon::now();
        $providerCache = [];
        $rows = [];
        $errors = [];

        foreach ($selectedKeys as $pairKey) {
            $pair = $pairs[$pairKey];
            $provider = (string) ($pair['provider'] ?? 'manual');
            $providerConfig = isset($pair['provider_config']) && is_array($pair['provider_config']) ? $pair['provider_config'] : [];
            if ($provider === 'manual') {
                continue;
            }

            try {
                $cacheKey = $provider . ':' . sha1(json_encode($providerConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}');
                if (!isset($providerCache[$cacheKey])) {
                    $providerCache[$cacheKey] = $this->resolveProviderRate(
                        $provider,
                        (string) $pair['origen'],
                        (string) $pair['destino'],
                        $providerConfig
                    );
                } else {
                    $providerCache[$cacheKey] = $this->resolveProviderRate(
                        $provider,
                        (string) $pair['origen'],
                        (string) $pair['destino'],
                        $providerConfig,
                        $providerCache[$cacheKey]
                    );
                }
                $resolved = $providerCache[$cacheKey];

                /** @var TasaCambio|null $record */
                $record = isset($pair['latest']) && $pair['latest'] instanceof TasaCambio
                    ? $pair['latest']
                    : $this->quickLatestByPair($pair);
                if ($record === null) {
                    $record = new TasaCambio();
                    $record->moneda_origen = (string) $pair['origen'];
                    $record->moneda_destino = (string) $pair['destino'];
                }

                $record->valor = round((float) $resolved['rate'], 2);
                $record->fuente = (string) ($resolved['source'] ?? $this->providerLabel($provider));
                $record->fecha = $fecha;
                $record->aprobado = true;
                if ($this->hasRateColumn('proveedor_auto')) {
                    $record->proveedor_auto = $provider;
                }
                if ($this->hasRateColumn('proveedor_config_json')) {
                    $record->proveedor_config_json = $providerConfig !== []
                        ? json_encode($providerConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                        : null;
                }
                if ($this->hasRateColumn('vigencia_horas')) {
                    $record->vigencia_horas = $this->normalizeValidityHours($pair['vigencia_horas'] ?? null);
                }
                if ($this->hasRateColumn('actualizada_en')) {
                    $record->actualizada_en = $now;
                }
                $record->save();

                $rows[] = $this->quickRateRow($pairKey, $pair, $record, $now);
            } catch (\InvalidArgumentException $exception) {
                $errors[] = [
                    'pair_key' => $pairKey,
                    'provider' => $provider,
                    'type' => 'validation',
                    'message' => $exception->getMessage(),
                ];
            } catch (ConnectionException $exception) {
                $errors[] = [
                    'pair_key' => $pairKey,
                    'provider' => $provider,
                    'type' => 'connection',
                    'message' => 'No se pudo conectar con el proveedor.',
                ];
            } catch (\Throwable $exception) {
                $errors[] = [
                    'pair_key' => $pairKey,
                    'provider' => $provider,
                    'type' => 'runtime',
                    'message' => 'No fue posible actualizar este par.',
                ];
            }
        }

        if ($rows === []) {
            $connectionOnly = collect($errors)->every(static fn (array $error): bool => ($error['type'] ?? '') === 'connection');

            return response()->json([
                'ok' => false,
                'message' => $connectionOnly
                    ? 'No se pudo conectar con los proveedores automaticos en este momento.'
                    : 'No fue posible actualizar las tasas automaticamente.',
                'errors' => $errors,
            ], $connectionOnly ? 503 : 422);
        }

        $updatedCount = count($rows);
        $selectedCount = count($selectedKeys);
        $partial = $errors !== [];

        return response()->json([
            'ok' => true,
            'partial' => $partial,
            'message' => $partial
                ? "Se actualizaron {$updatedCount} de {$selectedCount} tasas. Algunas no respondieron."
                : ($updatedCount === 1
                    ? 'Tasa actualizada automaticamente.'
                    : 'Tasas actualizadas automaticamente.'),
            'rows' => $rows,
            'errors' => $errors,
        ]);
    }

    public function quickManualUpsert(Request $request): JsonResponse
    {
        if (($forbidden = $this->guardQuickRatesWriteAccess($request)) !== null) {
            return $forbidden;
        }

        $pairs = $this->quickPairMap();
        $pairKeys = array_keys($pairs);

        $payload = $request->validate([
            'pair_key' => ['required', Rule::in($pairKeys)],
            'valor' => ['required', 'numeric', 'gt:0', 'lte:999999999999.999999'],
            'fecha' => ['nullable', 'date'],
            'fuente' => ['nullable', 'string', 'max:120'],
            'aprobado' => ['nullable', 'boolean'],
            'vigencia_horas' => ['nullable', 'integer', 'min:1', 'max:720'],
        ], [
            'pair_key.required' => 'Debes indicar el par de monedas.',
            'pair_key.in' => 'El par seleccionado no es valido para la utilidad rapida.',
            'valor.required' => 'Debes indicar el valor de la tasa.',
            'valor.numeric' => 'El valor debe ser numerico.',
            'valor.gt' => 'El valor debe ser mayor que cero.',
            'valor.lte' => 'El valor excede el limite permitido.',
        ]);

        $pairKey = (string) $payload['pair_key'];
        $pair = $pairs[$pairKey];
        $fecha = isset($payload['fecha']) && trim((string) $payload['fecha']) !== ''
            ? (string) $payload['fecha']
            : $this->todayInDisplayTimezone();
        $fuenteRaw = isset($payload['fuente']) ? trim((string) $payload['fuente']) : '';
        $fuente = $fuenteRaw !== '' ? $fuenteRaw : self::QUICK_MANUAL_SOURCE;
        $aprobado = isset($payload['aprobado']) ? (bool) $payload['aprobado'] : true;
        $now = Carbon::now();

        /** @var TasaCambio|null $record */
        $record = isset($pair['latest']) && $pair['latest'] instanceof TasaCambio
            ? $pair['latest']
            : $this->quickLatestByPair($pair);
        if ($record === null) {
            $record = new TasaCambio();
            $record->moneda_origen = (string) $pair['origen'];
            $record->moneda_destino = (string) $pair['destino'];
        }

        $record->valor = round((float) $payload['valor'], 2);
        $record->fuente = $fuente;
        $record->fecha = $fecha;
        $record->aprobado = $aprobado;
        if ($this->hasRateColumn('proveedor_auto')) {
            $record->proveedor_auto = (string) ($pair['provider'] ?? 'manual');
        }
        if ($this->hasRateColumn('proveedor_config_json')) {
            $providerConfig = isset($pair['provider_config']) && is_array($pair['provider_config']) ? $pair['provider_config'] : [];
            $record->proveedor_config_json = $providerConfig !== []
                ? json_encode($providerConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                : null;
        }
        if ($this->hasRateColumn('vigencia_horas')) {
            $record->vigencia_horas = $this->normalizeValidityHours($payload['vigencia_horas'] ?? ($pair['vigencia_horas'] ?? null));
        }
        if ($this->hasRateColumn('actualizada_en')) {
            $record->actualizada_en = $now;
        }
        $record->save();

        return response()->json([
            'ok' => true,
            'message' => 'Tasa guardada manualmente.',
            'row' => $this->quickRateRow($pairKey, $pair, $record, $now),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request, ?TasaCambio $current = null): array
    {
        $origen = strtoupper(trim((string) $request->input('moneda_origen', '')));
        $destino = strtoupper(trim((string) $request->input('moneda_destino', '')));
        $fecha = (string) $request->input('fecha', '');
        $fuenteRaw = trim((string) $request->input('fuente', ''));
        $fuente = $fuenteRaw !== '' ? $fuenteRaw : 'Manual';
        $providerInput = trim((string) $request->input('proveedor_auto', $request->input('provider', '')));
        $provider = $providerInput !== '' ? Str::lower($providerInput) : $this->inferProviderFromSource($fuente);
        if (!array_key_exists($provider, self::PROVIDERS)) {
            $provider = 'manual';
        }

        $rules = [
            'moneda_origen' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9._-]{2,10}$/'],
            'moneda_destino' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9._-]{2,10}$/', 'different:moneda_origen'],
            'valor' => ['required', 'numeric', 'gt:0', 'lte:999999999999.999999'],
            'fuente' => ['nullable', 'string', 'max:120'],
            'fecha' => ['required', 'date'],
            'aprobado' => ['nullable', 'boolean'],
            'proveedor_auto' => ['nullable', Rule::in(array_keys(self::PROVIDERS))],
            'proveedor_config_json' => ['nullable', 'string', 'max:20000'],
            'vigencia_horas' => ['nullable', 'integer', 'min:1', 'max:720'],
        ];

        $payload = $request->validate($rules, [
            'moneda_origen.required' => 'La moneda origen es obligatoria.',
            'moneda_origen.regex' => 'La moneda origen tiene formato invalido.',
            'moneda_destino.required' => 'La moneda destino es obligatoria.',
            'moneda_destino.regex' => 'La moneda destino tiene formato invalido.',
            'moneda_destino.different' => 'La moneda origen y destino deben ser diferentes.',
            'valor.required' => 'El valor de la tasa es obligatorio.',
            'valor.numeric' => 'El valor de la tasa debe ser numerico.',
            'valor.gt' => 'El valor de la tasa debe ser mayor que cero.',
            'valor.lte' => 'El valor de la tasa excede el limite permitido.',
            'fecha.required' => 'La fecha de la tasa es obligatoria.',
            'proveedor_auto.in' => 'El proveedor automatico seleccionado no es valido.',
        ]);

        $payload['moneda_origen'] = $origen;
        $payload['moneda_destino'] = $destino;
        $payload['fuente'] = $fuente;
        $payload['proveedor_auto'] = $provider;
        try {
            $payload['proveedor_config'] = $this->decodeProviderConfig($payload['proveedor_config_json'] ?? null);
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withMessages([
                'proveedor_config_json' => [$exception->getMessage()],
            ]);
        }
        $payload['vigencia_horas'] = $this->normalizeValidityHours($payload['vigencia_horas'] ?? null);

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function fetchBcvRates(): array
    {
        $primaryUrl = (string) config('services.tasas_cambio.bcv_url', 'https://www.bcv.org.ve/tasas-informativas-sistema-bancario');
        $candidateUrls = $this->resolveBcvCandidateUrls($primaryUrl);
        $timeout = (int) config('services.tasas_cambio.bcv_timeout', 15);
        $retryAttempts = max(1, min(4, (int) config('services.tasas_cambio.bcv_retry_attempts', 2)));
        $retrySleepMs = max(0, min(5000, (int) config('services.tasas_cambio.bcv_retry_sleep_ms', 700)));

        $request = $this->exchangeClient(max(5, $timeout), [
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            'User-Agent' => 'Mozilla/5.0 BIS-App-Tasas/1.0',
        ]);
        $errors = [];

        foreach ($candidateUrls as $url) {
            try {
                $response = $this->sendExchangeGetWithRetry($request, $url, 'BCV', $retryAttempts, $retrySleepMs);
                if (! $response->ok()) {
                    $errors[] = "HTTP {$response->status()} @ {$url}";
                    continue;
                }

                $html = $response->body();
                $rates = ['VES' => 1.0];

                $patterns = [
                    'USD' => [['dolar', 'usd'], ['dolar', 'usd']],
                    'EUR' => [['euro', 'eur'], ['euro', 'eur']],
                    'CNY' => [['yuan', 'cny'], ['yuan', 'renminbi', 'cny']],
                    'TRY' => [['lira', 'try'], ['lira', 'turca', 'try']],
                    'RUB' => [['rublo', 'rub'], ['rublo', 'ruso', 'rub']],
                ];

                foreach ($patterns as $code => $tokens) {
                    $value = $this->extractValueFromHtml($html, $tokens[0], $tokens[1]);
                    if ($value !== null && $value > 0) {
                        $rates[$code] = $value;
                    }
                }

                if (isset($rates['USD'])) {
                    return [
                        'source' => 'BCV',
                        'captured_at' => date('Y-m-d H:i:s'),
                        'rates' => $rates,
                        'limited' => false,
                    ];
                }

                $errors[] = "Sin USD en HTML @ {$url}";
            } catch (\Throwable $exception) {
                $errors[] = $exception->getMessage();
            }
        }

        if ((bool) config('services.tasas_cambio.bcv_alt_api_enabled', true)) {
            try {
                $fallback = $this->fetchBcvFallbackUsdRate();
                Log::warning('BCV oficial no disponible. Se uso respaldo alterno para USD.', [
                    'candidate_urls' => $candidateUrls,
                    'errors' => $errors,
                    'fallback_source' => $fallback['source'] ?? 'BCV respaldo',
                ]);
                return $fallback;
            } catch (\Throwable $fallbackException) {
                $errors[] = 'fallback: ' . $fallbackException->getMessage();
            }
        }

        throw new \RuntimeException('No se pudo consultar BCV automaticamente. ' . implode(' | ', array_slice($errors, 0, 4)));
    }

    /**
     * @return array<int, string>
     */
    private function resolveBcvCandidateUrls(string $primaryUrl): array
    {
        $urls = [];
        $primary = trim($primaryUrl);
        if ($primary !== '') {
            $urls[] = $primary;
        }

        $fallbackRaw = trim((string) config('services.tasas_cambio.bcv_url_fallbacks', ''));
        if ($fallbackRaw !== '') {
            foreach (explode(',', $fallbackRaw) as $candidate) {
                $candidate = trim((string) $candidate);
                if ($candidate !== '') {
                    $urls[] = $candidate;
                }
            }
        }

        if ($urls === []) {
            $urls[] = 'https://www.bcv.org.ve/tasas-informativas-sistema-bancario';
        }

        return array_values(array_unique($urls));
    }

    /**
     * @return array<string, mixed>
     */
    private function fetchBcvFallbackUsdRate(): array
    {
        $url = trim((string) config('services.tasas_cambio.bcv_alt_api_url', 'https://bcv-api.rafnixg.dev/rates/'));
        if ($url === '') {
            throw new \RuntimeException('No se configuro URL de respaldo para BCV.');
        }

        $timeout = max(5, min(45, (int) config('services.tasas_cambio.bcv_alt_api_timeout', 12)));
        $jsonPath = trim((string) config('services.tasas_cambio.bcv_alt_api_json_path', 'dollar'));
        if ($jsonPath === '') {
            $jsonPath = 'dollar';
        }

        $request = $this->exchangeClient($timeout, [
            'Accept' => 'application/json',
            'User-Agent' => 'Mozilla/5.0 BIS-App-Tasas/1.0',
        ])->asJson();
        $response = $this->sendExchangeGet($request, $url, 'BCV respaldo');
        if (! $response->ok()) {
            throw new \RuntimeException("Respaldo BCV respondio HTTP {$response->status()}.");
        }

        /** @var array<string, mixed> $payload */
        $payload = $response->json();
        $rawValue = $this->extractDotPathValue($payload, $jsonPath);
        if (!is_scalar($rawValue)) {
            throw new \RuntimeException('Respaldo BCV no devolvio valor numerico de USD.');
        }

        $usd = is_numeric($rawValue) ? (float) $rawValue : $this->normalizeNumber((string) $rawValue);
        if ($usd <= 0) {
            throw new \RuntimeException('Respaldo BCV devolvio un valor USD invalido.');
        }

        $capturedAtRaw = trim((string) ($payload['date'] ?? $payload['fecha'] ?? ''));
        $capturedAt = Carbon::now()->format('Y-m-d H:i:s');
        if ($capturedAtRaw !== '') {
            try {
                $capturedAt = Carbon::parse($capturedAtRaw, $this->displayTimezone())
                    ->setTimezone(config('app.timezone', 'UTC'))
                    ->format('Y-m-d H:i:s');
            } catch (\Throwable) {
                $capturedAt = Carbon::now()->format('Y-m-d H:i:s');
            }
        }

        return [
            'source' => 'BCV respaldo API',
            'captured_at' => $capturedAt,
            'rates' => [
                'VES' => 1.0,
                'USD' => $usd,
            ],
            'limited' => true,
        ];
    }

    private function extractValueFromHtml(string $html, array $idHints, array $tokenHints): ?float
    {
        foreach ($idHints as $id) {
            $idSafe = preg_quote($id, '/');
            if (preg_match('/id=["\'][^"\']*' . $idSafe . '[^"\']*["\'][\s\S]{0,400}?([0-9][0-9\.,]{3,})/iu', $html, $match) === 1) {
                $number = $this->normalizeNumber((string) $match[1]);
                if ($number > 0) {
                    return $number;
                }
            }
        }

        $tokenRegex = implode('|', array_map(static fn ($token): string => preg_quote($token, '/'), $tokenHints));
        if ($tokenRegex !== '') {
            if (preg_match('/(?:' . $tokenRegex . ')[\s\S]{0,120}?([0-9][0-9\.,]{3,})/iu', $html, $match) === 1) {
                $number = $this->normalizeNumber((string) $match[1]);
                if ($number > 0) {
                    return $number;
                }
            }
        }

        return null;
    }

    private function normalizeNumber(string $raw): float
    {
        $value = trim($raw);
        $value = preg_replace('/[^0-9,\.]/', '', $value) ?? '';
        if ($value === '') {
            return 0.0;
        }

        $lastComma = strrpos($value, ',');
        $lastDot = strrpos($value, '.');

        if ($lastComma !== false && $lastDot !== false) {
            if ($lastComma > $lastDot) {
                $value = str_replace('.', '', $value);
                $value = str_replace(',', '.', $value);
            } else {
                $value = str_replace(',', '', $value);
            }
        } elseif ($lastComma !== false) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        } else {
            $segments = explode('.', $value);
            if (count($segments) > 2) {
                $decimal = array_pop($segments);
                $value = implode('', $segments) . '.' . $decimal;
            }
        }

        $number = (float) $value;
        return is_finite($number) ? $number : 0.0;
    }

    /**
     * @param array<string, float> $matrix
     */
    private function crossRateFromVesMatrix(string $origen, string $destino, array $matrix): float
    {
        if (! isset($matrix[$origen])) {
            throw new \InvalidArgumentException("BCV no tiene disponible la moneda {$origen}.");
        }
        if (! isset($matrix[$destino])) {
            throw new \InvalidArgumentException("BCV no tiene disponible la moneda {$destino}.");
        }

        $rate = (float) $matrix[$origen] / (float) $matrix[$destino];
        if ($rate <= 0) {
            throw new \InvalidArgumentException('No se pudo calcular la tasa BCV para ese par.');
        }

        return $rate;
    }

    /**
     * @return array<string, mixed>
     */
    private function fetchBinanceUsdtVes(): array
    {
        $url = (string) config('services.tasas_cambio.binance_p2p_url', 'https://p2p.binance.com/bapi/c2c/v2/friendly/c2c/adv/search');
        $timeout = (int) config('services.tasas_cambio.binance_timeout', 15);
        $rows = max(5, min(50, (int) config('services.tasas_cambio.binance_rows', 20)));
        $top = max(1, min(10, (int) config('services.tasas_cambio.binance_top', 5)));
        $tradeType = strtoupper((string) config('services.tasas_cambio.binance_trade_type', 'SELL'));
        if (! in_array($tradeType, ['BUY', 'SELL'], true)) {
            $tradeType = 'SELL';
        }

        $payTypesRaw = trim((string) config('services.tasas_cambio.binance_pay_types', ''));
        $payTypes = [];
        if ($payTypesRaw !== '') {
            $payTypes = array_values(array_filter(array_map(static fn ($item): string => trim((string) $item), explode(',', $payTypesRaw))));
        }

        $request = $this->exchangeClient(max(5, $timeout), [
            'Accept' => 'application/json',
            'User-Agent' => 'Mozilla/5.0 BIS-App-Tasas/1.0',
        ])->asJson();

        $response = $this->sendExchangePost($request, $url, [
            'proMerchantAds' => false,
            'page' => 1,
            'rows' => $rows,
            'payTypes' => $payTypes,
            'countries' => [],
            'publisherType' => null,
            'asset' => 'USDT',
            'fiat' => 'VES',
            'tradeType' => $tradeType,
        ], 'Binance');

        if (! $response->ok()) {
            throw new \RuntimeException('No se pudo consultar Binance P2P.');
        }

        /** @var array<string, mixed> $payload */
        $payload = $response->json();
        $items = $payload['data'] ?? null;

        if (! is_array($items) || $items === []) {
            throw new \InvalidArgumentException('Binance no retorno ofertas para USDT/VES.');
        }

        $prices = [];
        foreach ($items as $row) {
            if (! is_array($row)) {
                continue;
            }
            $adv = $row['adv'] ?? null;
            if (! is_array($adv)) {
                continue;
            }
            $priceRaw = $adv['price'] ?? null;
            if ($priceRaw === null) {
                continue;
            }
            $price = (float) $priceRaw;
            if ($price > 0) {
                $prices[] = $price;
            }
            if (count($prices) >= $top) {
                break;
            }
        }

        if ($prices === []) {
            throw new \InvalidArgumentException('Binance no retorno precios validos para USDT/VES.');
        }

        $avg = array_sum($prices) / count($prices);

        return [
            'source' => 'Binance P2P',
            'captured_at' => date('Y-m-d H:i:s'),
            'rate' => $avg,
            'trade_type' => $tradeType,
            'offers_used' => count($prices),
        ];
    }

    private function convertFromUsdtVes(string $origen, string $destino, float $usdtVes): float
    {
        if ($usdtVes <= 0) {
            throw new \InvalidArgumentException('La tasa USDT/VES recibida de Binance no es valida.');
        }

        if ($origen === 'USDT' && $destino === 'VES') {
            return $usdtVes;
        }
        if ($origen === 'VES' && $destino === 'USDT') {
            return 1 / $usdtVes;
        }

        throw new \InvalidArgumentException('Binance automatico solo admite el par USDT/VES o VES/USDT.');
    }

    private function exchangeClient(int $timeout, array $headers): PendingRequest
    {
        $request = Http::timeout(max(5, $timeout))->withHeaders($headers);

        $verify = (bool) config('services.tasas_cambio.http_verify', true);
        $caBundle = trim((string) config('services.tasas_cambio.ca_bundle', ''));

        if (! $verify) {
            return $request->withoutVerifying();
        }

        if ($caBundle !== '' && is_file($caBundle)) {
            return $request->withOptions(['verify' => $caBundle]);
        }

        return $request;
    }

    private function sendExchangeGet(PendingRequest $request, string $url, string $provider): HttpResponse
    {
        try {
            return $request->get($url);
        } catch (ConnectionException $exception) {
            if (! $this->canRetryWithoutSslVerify($exception)) {
                throw $exception;
            }

            Log::warning("Retry {$provider} without SSL verification (local/localhost context).", [
                'url' => $url,
                'error' => $exception->getMessage(),
            ]);

            return $request->withoutVerifying()->get($url);
        }
    }

    private function sendExchangeGetWithRetry(
        PendingRequest $request,
        string $url,
        string $provider,
        int $attempts,
        int $sleepMs
    ): HttpResponse {
        $attempts = max(1, min(4, $attempts));
        $sleepMs = max(0, min(5000, $sleepMs));
        $lastException = null;

        for ($current = 1; $current <= $attempts; $current += 1) {
            try {
                return $this->sendExchangeGet($request, $url, $provider);
            } catch (ConnectionException $exception) {
                $lastException = $exception;
                if ($current >= $attempts) {
                    break;
                }
                if ($sleepMs > 0) {
                    usleep($sleepMs * 1000);
                }
            }
        }

        if ($lastException instanceof ConnectionException) {
            throw $lastException;
        }

        throw new \RuntimeException("No se pudo consultar {$provider}.");
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function sendExchangePost(PendingRequest $request, string $url, array $payload, string $provider): HttpResponse
    {
        try {
            return $request->post($url, $payload);
        } catch (ConnectionException $exception) {
            if (! $this->canRetryWithoutSslVerify($exception)) {
                throw $exception;
            }

            Log::warning("Retry {$provider} without SSL verification (local/localhost context).", [
                'url' => $url,
                'error' => $exception->getMessage(),
            ]);

            return $request->withoutVerifying()->post($url, $payload);
        }
    }

    private function canRetryWithoutSslVerify(ConnectionException $exception): bool
    {
        $retryEnabled = (bool) config('services.tasas_cambio.retry_without_ssl_verify', true);
        if (! $retryEnabled) {
            return false;
        }

        $message = strtolower($exception->getMessage());
        return str_contains($message, 'ssl')
            || str_contains($message, 'certificate')
            || str_contains($message, 'cainfo')
            || str_contains($message, 'unable to get local issuer');
    }

    /**
     * @param  array<string, mixed>|null  $approvalPayload
     */
    private function guardQuickRatesWriteAccess(
        Request $request,
        ?array $approvalPayload = null,
        ?string $approvalContextKey = null
    ): ?JsonResponse
    {
        $user = $request->user();
        if ($user === null || !isset($user->id)) {
            return response()->json([
                'ok' => false,
                'message' => 'No autorizado para modificar tasas desde esta sesion.',
            ], 403);
        }

        $userId = (int) $user->id;
        if ($this->isQuickRatesWriteDenied($userId)) {
            $approvalRequestId = (int) $request->integer('approval_request_id', 0);
            if ($approvalRequestId > 0 && is_array($approvalPayload)) {
                $approvedRequest = $this->posAdminApprovals->validateApprovedRequest(
                    $approvalRequestId,
                    PosAdminApprovalService::ACTION_RATES_AUTO_UPDATE,
                    $userId,
                    null,
                    $approvalPayload,
                    $approvalContextKey
                );

                if ($approvedRequest !== null) {
                    $this->posAdminApprovals->consumeApprovedRequest((int) $approvedRequest->id);

                    return null;
                }

                return response()->json([
                    'ok' => false,
                    'message' => 'La aprobacion remota ya no es valida para actualizar tasas.',
                ], 422);
            }

            if (is_array($approvalPayload)) {
                $latestApprovedRequest = $this->posAdminApprovals->findLatestApprovedRequest(
                    PosAdminApprovalService::ACTION_RATES_AUTO_UPDATE,
                    $userId,
                    null,
                    $approvalPayload,
                    $approvalContextKey
                );

                if ($latestApprovedRequest !== null) {
                    $this->posAdminApprovals->consumeApprovedRequest((int) $latestApprovedRequest->id);

                    return null;
                }

                $latestApprovedByAction = $this->posAdminApprovals->findLatestApprovedRequestForAction(
                    PosAdminApprovalService::ACTION_RATES_AUTO_UPDATE,
                    $userId,
                    null
                );
                if ($latestApprovedByAction !== null) {
                    $this->posAdminApprovals->consumeApprovedRequest((int) $latestApprovedByAction->id);

                    return null;
                }
            }

            $adminPassword = trim((string) $request->input('admin_password', ''));
            if ($adminPassword !== '') {
                $adminUserId = $this->posAdminApprovals->resolveAdminUserIdByPassword($adminPassword);
                if ($adminUserId !== null && $adminUserId > 0) {
                    return null;
                }

                return response()->json([
                    'ok' => false,
                    'message' => 'Clave admin incorrecta para actualizar tasas.',
                ], 422);
            }

            return response()->json([
                'ok' => false,
                'requires_admin_authorization' => true,
                'message' => 'La sesion de caja requiere autorizacion admin para actualizar tasas automaticamente.',
            ], 403);
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildQuickRatesAutoApprovalPayload(string $pairKey = ''): array
    {
        $normalizedPairKey = trim($pairKey);

        return [
            'scope' => $normalizedPairKey === '' ? 'all' : 'single',
            'pair_key' => $normalizedPairKey,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function buildQuickRatesAutoApprovalContextKey(array $payload): string
    {
        $pairKey = trim((string) ($payload['pair_key'] ?? ''));

        return $pairKey !== ''
            ? 'quick_rates_auto:' . $pairKey
            : 'quick_rates_auto:all';
    }

    private function isQuickRatesWriteDenied(int $userId): bool
    {
        $roleNames = $this->resolveRoleNames($userId);
        if ($roleNames === []) {
            return false;
        }

        foreach ($roleNames as $roleName) {
            if (in_array($roleName, self::QUICK_WRITE_DENIED_ROLE_NAMES, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    private function resolveRoleNames(int $userId): array
    {
        if (!Schema::hasTable('user_roles') || !Schema::hasTable('roles')) {
            return [];
        }
        if (!Schema::hasColumn('user_roles', 'user_id')) {
            return [];
        }

        $roleColumn = null;
        if (Schema::hasColumn('user_roles', 'role_id')) {
            $roleColumn = 'role_id';
        } elseif (Schema::hasColumn('user_roles', 'rol_id')) {
            $roleColumn = 'rol_id';
        }
        if ($roleColumn === null) {
            return [];
        }

        return DB::table('user_roles as ur')
            ->join('roles as r', 'r.id', '=', 'ur.' . $roleColumn)
            ->where('ur.user_id', '=', $userId)
            ->pluck('r.nombre')
            ->map(static fn ($name): string => Str::lower(trim((string) $name)))
            ->filter(static fn (string $name): bool => $name !== '')
            ->values()
            ->all();
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function quickPairMap(): array
    {
        $columns = [
            'id',
            'moneda_origen',
            'moneda_destino',
            'valor',
            'fuente',
            'fecha',
            'aprobado',
            'created_at',
        ];
        if ($this->hasRateColumn('proveedor_auto')) {
            $columns[] = 'proveedor_auto';
        }
        if ($this->hasRateColumn('proveedor_config_json')) {
            $columns[] = 'proveedor_config_json';
        }
        if ($this->hasRateColumn('vigencia_horas')) {
            $columns[] = 'vigencia_horas';
        }
        if ($this->hasRateColumn('actualizada_en')) {
            $columns[] = 'actualizada_en';
        }

        $query = TasaCambio::query()->select($columns);
        if ($this->hasRateColumn('aprobado')) {
            $query->where('aprobado', '=', 1);
        }
        if ($this->hasRateColumn('actualizada_en')) {
            $query->orderByDesc('actualizada_en');
        }
        $records = $query
            ->orderBy('moneda_origen')
            ->orderBy('moneda_destino')
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->get();

        $pairs = [];
        foreach ($records as $record) {
            if (!$record instanceof TasaCambio) {
                continue;
            }
            $origen = strtoupper(trim((string) $record->moneda_origen));
            $destino = strtoupper(trim((string) $record->moneda_destino));
            if ($origen === '' || $destino === '' || $origen === $destino) {
                continue;
            }
            $pairKey = $this->pairKey($origen, $destino);
            if (isset($pairs[$pairKey])) {
                continue;
            }

            $providerRaw = $this->hasRateColumn('proveedor_auto')
                ? (string) ($record->proveedor_auto ?? '')
                : '';
            $provider = $this->normalizeProviderCode($providerRaw !== '' ? $providerRaw : $this->inferProviderFromSource((string) ($record->fuente ?? '')));
            $providerConfig = [];
            if ($this->hasRateColumn('proveedor_config_json')) {
                try {
                    $providerConfig = $this->decodeProviderConfig($record->proveedor_config_json);
                } catch (\InvalidArgumentException) {
                    $providerConfig = [];
                }
            }

            $pairs[$pairKey] = [
                'origen' => $origen,
                'destino' => $destino,
                'provider' => $provider,
                'provider_config' => $providerConfig,
                'vigencia_horas' => $this->normalizeValidityHours($record->vigencia_horas ?? null),
                'latest' => $record,
            ];
        }

        return $pairs;
    }

    /**
     * @param  array<string, mixed>  $pair
     */
    private function quickRateRow(string $pairKey, array $pair, ?TasaCambio $latest, ?Carbon $now = null): array
    {
        $provider = (string) ($pair['provider'] ?? 'manual');
        $row = $latest !== null
            ? $this->buildRateUiRow($latest, $now ?? Carbon::now(), $pair)
            : [
                'id' => null,
                'par' => (string) $pair['origen'] . '/' . (string) $pair['destino'],
                'moneda_origen' => (string) $pair['origen'],
                'moneda_destino' => (string) $pair['destino'],
                'valor' => null,
                'valor_label' => 'N/D',
                'fuente' => 'Sin registro',
                'fecha' => null,
                'fecha_label' => 'N/D',
                'aprobado' => false,
                'estado' => 'Sin registro',
                'actualizada_en' => null,
                'actualizada_label' => 'N/D',
                'esta_vencida' => true,
                'vigencia_horas' => $this->normalizeValidityHours($pair['vigencia_horas'] ?? null),
                'vigencia_label' => 'Sin actualizar',
                'creado_el' => null,
            ];

        return [
            'pair_key' => $pairKey,
            'par' => $row['par'],
            'moneda_origen' => $row['moneda_origen'],
            'moneda_destino' => $row['moneda_destino'],
            'provider' => $provider,
            'provider_label' => $this->providerLabel($provider),
            'id' => $row['id'],
            'valor' => $row['valor'],
            'valor_label' => $row['valor_label'],
            'fuente' => $row['fuente'],
            'fecha' => $row['fecha'],
            'fecha_label' => $row['fecha_label'],
            'aprobado' => $row['aprobado'],
            'estado' => $row['estado'],
            'actualizada_en' => $row['actualizada_en'],
            'actualizada_label' => $row['actualizada_label'],
            'actualizada_desde_minutos' => $row['actualizada_desde_minutos'],
            'vigencia_horas' => $row['vigencia_horas'],
            'vigencia_label' => $row['vigencia_label'],
            'esta_vencida' => $row['esta_vencida'],
            'vence_en_label' => $row['vence_en_label'],
        ];
    }

    /**
     * @param  array<string, mixed>  $pair
     */
    private function quickLatestByPair(array $pair): ?TasaCambio
    {
        $columns = [
            'id',
            'moneda_origen',
            'moneda_destino',
            'valor',
            'fuente',
            'fecha',
            'aprobado',
            'created_at',
        ];
        if ($this->hasRateColumn('proveedor_auto')) {
            $columns[] = 'proveedor_auto';
        }
        if ($this->hasRateColumn('proveedor_config_json')) {
            $columns[] = 'proveedor_config_json';
        }
        if ($this->hasRateColumn('vigencia_horas')) {
            $columns[] = 'vigencia_horas';
        }
        if ($this->hasRateColumn('actualizada_en')) {
            $columns[] = 'actualizada_en';
        }

        $query = TasaCambio::query()
            ->where('moneda_origen', '=', (string) $pair['origen'])
            ->where('moneda_destino', '=', (string) $pair['destino']);
        if ($this->hasRateColumn('actualizada_en')) {
            $query->orderByDesc('actualizada_en');
        }

        return $query
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->first($columns);
    }

    private function buildRateWritePayload(array $payload): array
    {
        $data = [
            'moneda_origen' => $payload['moneda_origen'],
            'moneda_destino' => $payload['moneda_destino'],
            'valor' => (float) $payload['valor'],
            'fuente' => $payload['fuente'],
            'fecha' => $payload['fecha'],
            'aprobado' => (bool) ($payload['aprobado'] ?? false),
        ];
        if ($this->hasRateColumn('proveedor_auto')) {
            $data['proveedor_auto'] = $this->normalizeProviderCode((string) ($payload['proveedor_auto'] ?? 'manual'));
        }
        if ($this->hasRateColumn('proveedor_config_json')) {
            $providerConfig = isset($payload['proveedor_config']) && is_array($payload['proveedor_config'])
                ? $payload['proveedor_config']
                : [];
            $data['proveedor_config_json'] = $providerConfig !== []
                ? json_encode($providerConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                : null;
        }
        if ($this->hasRateColumn('vigencia_horas')) {
            $data['vigencia_horas'] = $this->normalizeValidityHours($payload['vigencia_horas'] ?? null);
        }
        if ($this->hasRateColumn('actualizada_en')) {
            $data['actualizada_en'] = Carbon::now();
        }

        return $data;
    }

    private function findLatestByPair(string $origen, string $destino): ?TasaCambio
    {
        $query = TasaCambio::query()
            ->where('moneda_origen', '=', $origen)
            ->where('moneda_destino', '=', $destino);
        if ($this->hasRateColumn('actualizada_en')) {
            $query->orderByDesc('actualizada_en');
        }

        return $query->orderByDesc('fecha')->orderByDesc('id')->first();
    }

    private function hasRateColumn(string $column): bool
    {
        static $cache = [];
        if (!array_key_exists($column, $cache)) {
            $cache[$column] = Schema::hasTable('tasas_cambio') && Schema::hasColumn('tasas_cambio', $column);
        }

        return (bool) $cache[$column];
    }

    private function normalizeProviderCode(string $provider): string
    {
        $normalized = Str::lower(trim($provider));
        return array_key_exists($normalized, self::PROVIDERS) ? $normalized : 'manual';
    }

    private function providerLabel(string $provider): string
    {
        $normalized = $this->normalizeProviderCode($provider);
        return self::PROVIDERS[$normalized] ?? strtoupper($normalized);
    }

    private function pairKey(string $origen, string $destino): string
    {
        return strtoupper(trim($origen)) . '_' . strtoupper(trim($destino));
    }

    private function normalizeValidityHours(mixed $value): int
    {
        $hours = (int) $value;
        if ($hours <= 0) {
            return self::DEFAULT_RATE_VALIDITY_HOURS;
        }

        return max(1, min(720, $hours));
    }

    private function resolveRateUpdatedAt(TasaCambio $tasa): ?Carbon
    {
        if ($this->hasRateColumn('actualizada_en') && $tasa->actualizada_en !== null) {
            return Carbon::parse((string) $tasa->actualizada_en);
        }
        if ($tasa->fecha !== null) {
            try {
                return Carbon::createFromFormat('Y-m-d', (string) $tasa->fecha, $this->displayTimezone())
                    ->startOfDay()
                    ->setTimezone((string) config('app.timezone', 'UTC'));
            } catch (\Throwable) {
                return Carbon::parse((string) $tasa->fecha)->startOfDay();
            }
        }
        if ($tasa->created_at !== null) {
            return Carbon::parse((string) $tasa->created_at);
        }

        return null;
    }

    /**
     * @param  array<string, mixed>|null  $pair
     * @return array<string, mixed>
     */
    private function buildRateUiRow(TasaCambio $tasa, Carbon $now, ?array $pair = null): array
    {
        $valor = (float) $tasa->valor;
        $origen = strtoupper(trim((string) $tasa->moneda_origen));
        $destino = strtoupper(trim((string) $tasa->moneda_destino));
        $fuente = $tasa->fuente !== null && trim((string) $tasa->fuente) !== ''
            ? trim((string) $tasa->fuente)
            : 'Manual';
        $providerRaw = $pair !== null
            ? (string) ($pair['provider'] ?? '')
            : ($this->hasRateColumn('proveedor_auto') ? (string) ($tasa->proveedor_auto ?? '') : '');
        $provider = $this->normalizeProviderCode($providerRaw !== '' ? $providerRaw : $this->inferProviderFromSource($fuente));
        $updatedAt = $this->resolveRateUpdatedAt($tasa);
        $updatedAtDisplay = $this->toDisplayTimezone($updatedAt);
        $validityHours = $pair !== null
            ? $this->normalizeValidityHours($pair['vigencia_horas'] ?? null)
            : $this->normalizeValidityHours($tasa->vigencia_horas ?? null);
        $minutesSince = $updatedAt !== null ? (int) max(0, floor($updatedAt->diffInMinutes($now))) : null;
        $expiresAt = $updatedAt !== null ? $updatedAt->copy()->addHours($validityHours) : null;
        $expiresAtDisplay = $this->toDisplayTimezone($expiresAt);
        $stale = $expiresAt !== null ? $expiresAt->lessThanOrEqualTo($now) : true;
        $minutesUntil = $expiresAt !== null ? (int) floor($now->diffInMinutes($expiresAt, false)) : null;
        $createdAt = $tasa->created_at !== null ? Carbon::parse((string) $tasa->created_at) : null;
        $createdAtDisplay = $this->toDisplayTimezone($createdAt);

        return [
            'id' => (int) $tasa->id,
            'par' => "{$origen}/{$destino}",
            'moneda_origen' => $origen,
            'moneda_destino' => $destino,
            'valor' => number_format($valor, 2, '.', ''),
            'valor_label' => number_format($valor, 2, ',', '.'),
            'fuente' => $fuente,
            'fecha' => $tasa->fecha !== null ? Carbon::parse((string) $tasa->fecha)->format('Y-m-d') : null,
            'fecha_label' => $tasa->fecha !== null ? Carbon::parse((string) $tasa->fecha)->format('d/m/Y') : null,
            'proveedor_auto' => $provider,
            'provider_label' => $this->providerLabel($provider),
            'actualizada_en' => $updatedAtDisplay?->format('Y-m-d H:i:s'),
            'actualizada_label' => $updatedAtDisplay?->format('d/m/Y h:i A') ?? 'N/D',
            'actualizada_desde_minutos' => $minutesSince,
            'vigencia_horas' => $validityHours,
            'vigencia_label' => $updatedAt === null
                ? 'Sin actualizar'
                : ($stale
                    ? 'Vencida'
                    : ($minutesUntil !== null ? 'Vence en ' . max(0, (int) floor($minutesUntil / 60)) . 'h' : 'Vigente')),
            'esta_vencida' => $stale,
            'vence_en_label' => $updatedAt !== null
                ? ($stale ? 'Expirada' : $expiresAtDisplay?->format('d/m/Y h:i A'))
                : null,
            'aprobado' => (bool) $tasa->aprobado,
            'estado' => (bool) $tasa->aprobado
                ? ($stale ? 'Aprobada (vencida)' : 'Aprobada')
                : 'Pendiente',
            'creado_el' => $createdAtDisplay?->format('d/m/Y h:i A'),
            'proveedor_config_json' => $this->hasRateColumn('proveedor_config_json') ? ($tasa->proveedor_config_json ?? null) : null,
        ];
    }

    private function inferProviderFromSource(string $source): string
    {
        $normalized = Str::lower(trim($source));
        if ($normalized === '') {
            return 'manual';
        }
        if (str_contains($normalized, 'binance')) {
            return 'binance';
        }
        if (str_contains($normalized, 'bcv')) {
            return 'bcv';
        }
        if (str_contains($normalized, 'http') || str_contains($normalized, 'api')) {
            return 'http_json';
        }

        return 'manual';
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeProviderConfig(mixed $raw): array
    {
        if (is_array($raw)) {
            return $this->sanitizeProviderConfigArray($raw);
        }

        $value = trim((string) ($raw ?? ''));
        if ($value === '') {
            return [];
        }

        try {
            $decoded = json_decode($value, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new \InvalidArgumentException('La configuracion del proveedor no tiene un JSON valido.');
        }

        if (!is_array($decoded)) {
            throw new \InvalidArgumentException('La configuracion del proveedor debe ser un objeto JSON.');
        }

        return $this->sanitizeProviderConfigArray($decoded);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function sanitizeProviderConfigArray(array $input): array
    {
        $output = [];
        foreach ($input as $key => $value) {
            $name = trim((string) $key);
            if ($name === '') {
                continue;
            }
            if (is_array($value)) {
                $output[$name] = $this->sanitizeProviderConfigArray($value);
                continue;
            }
            if (is_scalar($value) || $value === null) {
                $output[$name] = $value;
            }
        }

        return $output;
    }

    /**
     * @param  array<string, mixed>  $providerConfig
     * @param  array<string, mixed>|null  $cached
     * @return array<string, mixed>
     */
    private function resolveProviderRate(
        string $provider,
        string $origen,
        string $destino,
        array $providerConfig = [],
        ?array $cached = null
    ): array {
        $normalizedProvider = $this->normalizeProviderCode($provider);

        if ($normalizedProvider === 'bcv') {
            $matrix = is_array($cached['matrix'] ?? null) ? $cached['matrix'] : null;
            $capturedAt = isset($cached['captured_at']) ? (string) $cached['captured_at'] : null;
            $limited = (bool) ($cached['limited'] ?? false);
            if ($matrix === null) {
                $bcv = $this->fetchBcvRates();
                $matrix = is_array($bcv['rates'] ?? null) ? $bcv['rates'] : [];
                $capturedAt = (string) ($bcv['captured_at'] ?? Carbon::now()->format('Y-m-d H:i:s'));
                $limited = (bool) ($bcv['limited'] ?? false);
            }
            if ($limited && !isset($matrix[$origen])) {
                throw new \InvalidArgumentException("Respaldo BCV solo disponible para pares con {$origen} cuando exista en la matriz.");
            }
            if ($limited && !isset($matrix[$destino])) {
                throw new \InvalidArgumentException("Respaldo BCV solo disponible para pares con {$destino} cuando exista en la matriz.");
            }
            $rate = $this->crossRateFromVesMatrix($origen, $destino, $matrix);

            return [
                'provider' => 'bcv',
                'rate' => $rate,
                'source' => self::QUICK_BCV_SOURCE,
                'captured_at' => $capturedAt,
                'matrix' => $matrix,
                'limited' => $limited,
                'meta' => [
                    'captured_at' => $capturedAt,
                    'available_currencies' => array_keys($matrix),
                    'limited' => $limited,
                ],
            ];
        }

        if ($normalizedProvider === 'binance') {
            $usdtVes = isset($cached['usdt_ves']) ? (float) $cached['usdt_ves'] : 0.0;
            $capturedAt = isset($cached['captured_at']) ? (string) $cached['captured_at'] : null;
            $tradeType = isset($cached['trade_type']) ? (string) $cached['trade_type'] : null;
            $offersUsed = isset($cached['offers_used']) ? (int) $cached['offers_used'] : null;
            if ($usdtVes <= 0) {
                $binance = $this->fetchBinanceUsdtVes();
                $usdtVes = (float) ($binance['rate'] ?? 0);
                $capturedAt = (string) ($binance['captured_at'] ?? Carbon::now()->format('Y-m-d H:i:s'));
                $tradeType = (string) ($binance['trade_type'] ?? 'SELL');
                $offersUsed = (int) ($binance['offers_used'] ?? 0);
            }
            $rate = $this->convertFromUsdtVes($origen, $destino, $usdtVes);

            return [
                'provider' => 'binance',
                'rate' => $rate,
                'source' => self::QUICK_BINANCE_SOURCE,
                'captured_at' => $capturedAt,
                'usdt_ves' => $usdtVes,
                'trade_type' => $tradeType,
                'offers_used' => $offersUsed,
                'meta' => [
                    'captured_at' => $capturedAt,
                    'trade_type' => $tradeType,
                    'offers_used' => $offersUsed,
                    'usdt_ves' => number_format($usdtVes, 2, '.', ''),
                ],
            ];
        }

        if ($normalizedProvider === 'http_json') {
            $http = $this->fetchHttpJsonRate($origen, $destino, $providerConfig);
            $sourceRaw = trim((string) ($providerConfig['source'] ?? self::QUICK_HTTP_JSON_SOURCE));
            $source = $sourceRaw !== '' ? $sourceRaw : self::QUICK_HTTP_JSON_SOURCE;

            return [
                'provider' => 'http_json',
                'rate' => (float) $http['rate'],
                'source' => $source,
                'captured_at' => (string) ($http['captured_at'] ?? Carbon::now()->format('Y-m-d H:i:s')),
                'meta' => [
                    'captured_at' => $http['captured_at'] ?? null,
                    'endpoint' => $http['endpoint'] ?? null,
                    'json_path' => $http['json_path'] ?? null,
                ],
            ];
        }

        throw new \InvalidArgumentException('El proveedor automatico no esta soportado.');
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    private function fetchHttpJsonRate(string $origen, string $destino, array $config): array
    {
        $urlTemplate = trim((string) ($config['url'] ?? ''));
        if ($urlTemplate === '') {
            throw new \InvalidArgumentException('Debes indicar "url" en la configuracion del proveedor HTTP/JSON.');
        }

        $method = Str::upper(trim((string) ($config['method'] ?? 'GET')));
        if (!in_array($method, ['GET', 'POST'], true)) {
            $method = 'GET';
        }
        $timeout = max(5, min(45, (int) ($config['timeout'] ?? 15)));
        $jsonPath = trim((string) ($config['json_path'] ?? 'rate'));
        if ($jsonPath === '') {
            throw new \InvalidArgumentException('Debes indicar "json_path" en la configuracion del proveedor HTTP/JSON.');
        }

        $headers = ['Accept' => 'application/json'];
        if (is_array($config['headers'] ?? null)) {
            foreach ($config['headers'] as $key => $value) {
                $headerName = trim((string) $key);
                if ($headerName === '') {
                    continue;
                }
                $headers[$headerName] = (string) $value;
            }
        }

        $url = (string) $this->interpolateProviderConfigTokens($urlTemplate, $origen, $destino);
        $request = $this->exchangeClient($timeout, $headers)->asJson();

        if ($method === 'POST') {
            $body = is_array($config['body'] ?? null) ? $config['body'] : [];
            $body = $this->interpolateProviderConfigTokens($body, $origen, $destino);
            $response = $this->sendExchangePost($request, $url, is_array($body) ? $body : [], 'API HTTP/JSON');
        } else {
            $response = $this->sendExchangeGet($request, $url, 'API HTTP/JSON');
        }

        if (!$response->ok()) {
            throw new \RuntimeException('La API configurada no respondio correctamente.');
        }

        /** @var array<string, mixed> $json */
        $json = $response->json();
        $rawValue = $this->extractDotPathValue($json, $jsonPath);
        if (!is_scalar($rawValue) || trim((string) $rawValue) === '') {
            throw new \InvalidArgumentException('No se encontro un valor numerico en el json_path configurado.');
        }

        $rate = is_numeric($rawValue) ? (float) $rawValue : $this->normalizeNumber((string) $rawValue);
        if ($rate <= 0) {
            throw new \InvalidArgumentException('La API configurada devolvio un valor de tasa invalido.');
        }

        $invert = filter_var($config['invert'] ?? false, FILTER_VALIDATE_BOOL);
        if ($invert) {
            $rate = 1 / $rate;
        }

        $multiplier = isset($config['multiplier']) ? (float) $config['multiplier'] : 1.0;
        if ($multiplier > 0 && $multiplier !== 1.0) {
            $rate *= $multiplier;
        }

        return [
            'rate' => $rate,
            'endpoint' => $url,
            'json_path' => $jsonPath,
            'captured_at' => Carbon::now()->format('Y-m-d H:i:s'),
        ];
    }

    private function interpolateProviderConfigTokens(mixed $value, string $origen, string $destino): mixed
    {
        if (is_array($value)) {
            $output = [];
            foreach ($value as $key => $child) {
                $output[$key] = $this->interpolateProviderConfigTokens($child, $origen, $destino);
            }
            return $output;
        }
        if (!is_string($value)) {
            return $value;
        }

        $pair = strtoupper(trim($origen)) . strtoupper(trim($destino));
        return str_replace(
            ['{ORIGEN}', '{ORIGIN}', '{DESTINO}', '{TARGET}', '{PAIR}'],
            [strtoupper(trim($origen)), strtoupper(trim($origen)), strtoupper(trim($destino)), strtoupper(trim($destino)), $pair],
            $value
        );
    }

    private function extractDotPathValue(array $payload, string $path): mixed
    {
        $segments = array_values(array_filter(array_map(static fn (string $segment): string => trim($segment), explode('.', $path)), static fn (string $segment): bool => $segment !== ''));
        if ($segments === []) {
            return null;
        }

        $current = $payload;
        foreach ($segments as $segment) {
            if (!is_array($current)) {
                return null;
            }
            if (array_key_exists($segment, $current)) {
                $current = $current[$segment];
                continue;
            }
            if (ctype_digit($segment)) {
                $index = (int) $segment;
                if (array_key_exists($index, $current)) {
                    $current = $current[$index];
                    continue;
                }
            }
            return null;
        }

        return $current;
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function currenciesOptions(): array
    {
        return array_map(static fn ($code): array => ['value' => $code, 'label' => $code], self::SUPPORTED_CURRENCIES);
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function providerOptions(): array
    {
        $rows = [];
        foreach (self::PROVIDERS as $value => $label) {
            $rows[] = [
                'value' => $value,
                'label' => $label,
                'supports_auto' => $value !== 'manual',
                'supports_config' => $value === 'http_json',
            ];
        }

        return $rows;
    }

    private function displayTimezone(): string
    {
        return (string) config('app.display_timezone', 'America/Caracas');
    }

    private function todayInDisplayTimezone(): string
    {
        return Carbon::now($this->displayTimezone())->format('Y-m-d');
    }

    private function toDisplayTimezone(?Carbon $value): ?Carbon
    {
        if ($value === null) {
            return null;
        }

        return $value->copy()->setTimezone($this->displayTimezone());
    }
}

