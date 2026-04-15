<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\CuentaFinanciera;
use App\Models\MetodoPago;
use App\Support\CuentaFinancieraLedgerService;
use App\Support\CurrencyRateService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CuentaFinancieraController extends Controller
{
    public function __construct(
        private readonly CuentaFinancieraLedgerService $ledgerService,
        private readonly CurrencyRateService $currencyRateService
    ) {
    }

    public function list(Request $request): JsonResponse
    {
        $perPage = max(5, min(30, (int) $request->integer('per_page', 10)));
        $search = trim((string) $request->query('q', ''));

        if (! $this->featureTablesAvailable()) {
            return response()->json([
                'columns' => $this->tableColumns(),
                'rows' => [],
                'pagination' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => $perPage,
                    'total' => 0,
                ],
                'filters' => [
                    'q' => $search,
                ],
                'meta' => [
                    'available' => false,
                    'message' => $this->unavailableMessage(),
                ],
            ]);
        }

        $query = CuentaFinanciera::query()
            ->with(['metodosPago:id,nombre,moneda'])
            ->withCount('movimientos')
            ->select([
                'id',
                'nombre',
                'institucion',
                'tipo_cuenta',
                'moneda',
                'titular',
                'documento_titular',
                'numero_cuenta',
                'telefono',
                'email',
                'descripcion',
                'saldo_inicial',
                'saldo_actual',
                'permite_saldo_negativo',
                'activo',
                'created_at',
            ]);

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('nombre', 'like', "%{$search}%")
                    ->orWhere('institucion', 'like', "%{$search}%")
                    ->orWhere('titular', 'like', "%{$search}%")
                    ->orWhere('numero_cuenta', 'like', "%{$search}%")
                    ->orWhere('telefono', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $paginator = $query
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $rows = collect($paginator->items())->map(function (CuentaFinanciera $account): array {
            $currency = $this->currencyRateService->normalizeCurrency((string) $account->moneda);
            $balance = round((float) $account->saldo_actual, 2);
            $balanceVes = $this->currencyRateService->convert($balance, $currency, 'VES');
            $balanceUsd = $this->currencyRateService->convert($balance, $currency, 'USD');
            $methods = $account->metodosPago
                ->sortBy(fn ($method) => [(int) ($method->pivot?->orden ?? 0), (int) $method->id])
                ->values();

            return [
                'id' => (int) $account->id,
                'nombre' => trim((string) $account->nombre),
                'institucion' => trim((string) ($account->institucion ?? '')),
                'tipo_cuenta' => trim((string) ($account->tipo_cuenta ?? 'corriente')),
                'tipo_cuenta_label' => $this->formatAccountType((string) ($account->tipo_cuenta ?? 'corriente')),
                'moneda' => $currency,
                'titular' => trim((string) ($account->titular ?? '')),
                'documento_titular' => trim((string) ($account->documento_titular ?? '')),
                'numero_cuenta' => trim((string) ($account->numero_cuenta ?? '')),
                'telefono' => trim((string) ($account->telefono ?? '')),
                'email' => trim((string) ($account->email ?? '')),
                'descripcion' => trim((string) ($account->descripcion ?? '')),
                'saldo_inicial' => round((float) $account->saldo_inicial, 2),
                'saldo_inicial_label' => number_format((float) $account->saldo_inicial, 2, ',', '.'),
                'saldo_actual' => $balance,
                'saldo_actual_label' => number_format($balance, 2, ',', '.'),
                'saldo_actual_ves' => $balanceVes,
                'saldo_actual_ves_label' => $balanceVes !== null ? number_format($balanceVes, 2, ',', '.') : 'N/D',
                'saldo_actual_usd' => $balanceUsd,
                'saldo_actual_usd_label' => $balanceUsd !== null ? number_format($balanceUsd, 2, ',', '.') : 'N/D',
                'permite_saldo_negativo' => (bool) $account->permite_saldo_negativo,
                'permite_saldo_negativo_label' => (bool) $account->permite_saldo_negativo ? 'Permitido' : 'No',
                'activo' => (bool) $account->activo,
                'estado' => (bool) $account->activo ? 'Activa' : 'Inactiva',
                'metodos_pago_ids' => $methods->pluck('id')->map(static fn ($value): int => (int) $value)->all(),
                'metodos_pago_count' => $methods->count(),
                'metodos_pago_label' => $methods->isNotEmpty()
                    ? $methods->map(static fn ($method): string => trim((string) $method->nombre))->implode(', ')
                    : 'Sin metodos vinculados',
                'movimientos_count' => (int) ($account->movimientos_count ?? 0),
                'can_change_currency' => (int) ($account->movimientos_count ?? 0) === 0,
                'creado_el' => optional($account->created_at)->format('d/m/Y H:i'),
            ];
        })->values();

        return response()->json([
            'columns' => $this->tableColumns(),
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
                'available' => true,
                'message' => null,
            ],
        ]);
    }

    public function options(): JsonResponse
    {
        if (! $this->featureTablesAvailable()) {
            return response()->json([
                'rows' => [],
                'meta' => [
                    'available' => false,
                    'currencies' => $this->availableCurrencyOptions(),
                    'message' => $this->unavailableMessage(),
                ],
            ]);
        }

        $rows = CuentaFinanciera::query()
            ->with(['metodosPago:id,nombre,moneda'])
            ->where('activo', '=', 1)
            ->orderBy('moneda')
            ->orderBy('nombre')
            ->get()
            ->map(function (CuentaFinanciera $account): array {
                $currency = $this->currencyRateService->normalizeCurrency((string) $account->moneda);
                return [
                    'id' => (int) $account->id,
                    'nombre' => trim((string) $account->nombre),
                    'label' => trim((string) $account->nombre) . ' | ' . $currency,
                    'institucion' => trim((string) ($account->institucion ?? '')),
                    'moneda' => $currency,
                    'saldo_actual' => round((float) $account->saldo_actual, 2),
                    'saldo_actual_label' => number_format((float) $account->saldo_actual, 2, ',', '.'),
                    'permite_saldo_negativo' => (bool) $account->permite_saldo_negativo,
                    'metodos_pago' => $account->metodosPago
                        ->sortBy(fn ($method) => [(int) ($method->pivot?->orden ?? 0), (int) $method->id])
                        ->values()
                        ->map(fn ($method): array => [
                            'id' => (int) $method->id,
                            'nombre' => trim((string) $method->nombre),
                            'moneda' => $this->currencyRateService->normalizeCurrency((string) $method->moneda),
                        ])->all(),
                ];
            })
            ->values();

        return response()->json([
            'rows' => $rows,
            'meta' => [
                'available' => true,
                'currencies' => $this->availableCurrencyOptions(),
                'message' => null,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        if (! $this->featureTablesAvailable()) {
            return response()->json([
                'ok' => false,
                'message' => $this->unavailableMessage(),
            ], 409);
        }

        try {
            $payload = $this->validatePayload($request);
            $account = $this->ledgerService->createAccount($payload, (int) ($request->user()?->id ?? 0) ?: null);
        } catch (ValidationException $exception) {
            return $this->validationErrorResponse($request, $exception, 'store');
        }

        return response()->json([
            'ok' => true,
            'message' => 'Cuenta financiera creada correctamente.',
            'data' => ['id' => $account->id],
        ], 201);
    }

    public function update(Request $request, CuentaFinanciera $cuentaFinanciera): JsonResponse
    {
        if (! $this->featureTablesAvailable()) {
            return response()->json([
                'ok' => false,
                'message' => $this->unavailableMessage(),
            ], 409);
        }

        try {
            $payload = $this->validatePayload($request, $cuentaFinanciera);
            $this->ledgerService->updateAccount($cuentaFinanciera, $payload);
        } catch (ValidationException $exception) {
            return $this->validationErrorResponse($request, $exception, 'update', $cuentaFinanciera);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Cuenta financiera actualizada correctamente.',
        ]);
    }

    public function destroy(Request $request, CuentaFinanciera $cuentaFinanciera): JsonResponse
    {
        if (! $this->featureTablesAvailable()) {
            return response()->json([
                'ok' => false,
                'message' => $this->unavailableMessage(),
            ], 409);
        }

        $forceDelete = $request->boolean('force_delete');
        $forceConfirmation = strtoupper(trim((string) $request->input('force_confirmation', '')));

        if ($forceDelete && $forceConfirmation !== 'CONFIRMAR') {
            return response()->json([
                'ok' => false,
                'message' => 'Escribe CONFIRMAR para eliminar la cuenta financiera de forma forzada.',
                'errors' => [
                    'force_confirmation' => ['Debes escribir CONFIRMAR exactamente para completar la eliminacion.'],
                ],
            ], 422);
        }

        if (! $forceDelete && $cuentaFinanciera->movimientos()->exists()) {
            return response()->json([
                'ok' => false,
                'message' => 'No se puede eliminar la cuenta porque ya tiene movimientos registrados.',
            ], 409);
        }

        try {
            DB::transaction(function () use ($cuentaFinanciera): void {
                $cuentaFinanciera->metodosPago()->detach();
                $cuentaFinanciera->delete();
            });
        } catch (QueryException) {
            return response()->json([
                'ok' => false,
                'message' => $forceDelete
                    ? 'No se pudo completar la eliminacion forzada porque la cuenta tiene restricciones en base de datos.'
                    : 'No se puede eliminar la cuenta financiera porque tiene registros asociados.',
            ], 409);
        }

        if ($forceDelete) {
            Log::warning('Cuenta financiera force deleted', [
                'account_id' => (int) $cuentaFinanciera->id,
                'account_name' => trim((string) $cuentaFinanciera->nombre),
                'user_id' => (int) ($request->user()?->id ?? 0) ?: null,
                'preserved_movements' => Schema::hasTable('cuentas_financieras_movimientos')
                    ? DB::table('cuentas_financieras_movimientos')->where('cuenta_financiera_id', $cuentaFinanciera->id)->count()
                    : 0,
                'preserved_notes' => Schema::hasTable('notas_credito_debito')
                    ? DB::table('notas_credito_debito')->where('cuenta_financiera_id', $cuentaFinanciera->id)->count()
                    : 0,
            ]);
        }

        return response()->json([
            'ok' => true,
            'message' => $forceDelete
                ? 'Cuenta financiera eliminada correctamente. Los demas registros se conservaron sin cambios.'
                : 'Cuenta financiera eliminada correctamente.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request, ?CuentaFinanciera $current = null): array
    {
        $request->merge([
            'saldo_inicial' => $this->normalizeDecimalRequestValue($request->input('saldo_inicial')),
            'permite_saldo_negativo' => $this->normalizeBooleanRequestValue($request->input('permite_saldo_negativo')),
            'activo' => $this->normalizeBooleanRequestValue($request->input('activo')),
        ]);

        $nameRule = Rule::unique('cuentas_financieras', 'nombre');
        if ($current !== null) {
            $nameRule = $nameRule->ignore($current->id);
        }

        $payload = $request->validate([
            'nombre' => ['required', 'string', 'max:120', $nameRule],
            'institucion' => ['nullable', 'string', 'max:120'],
            'tipo_cuenta' => ['required', Rule::in(['corriente', 'ahorro', 'caja', 'billetera', 'otro'])],
            'moneda' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9._-]{2,10}$/'],
            'titular' => ['nullable', 'string', 'max:160'],
            'documento_titular' => ['nullable', 'string', 'max:40'],
            'numero_cuenta' => ['nullable', 'string', 'max:80'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:180'],
            'descripcion' => ['nullable', 'string', 'max:1200'],
            'saldo_inicial' => ['nullable', 'numeric', 'min:-999999999999.99', 'max:999999999999.99'],
            'permite_saldo_negativo' => ['nullable', 'boolean'],
            'activo' => ['nullable', 'boolean'],
            'metodos_pago' => ['nullable', 'array'],
            'metodos_pago.*' => ['integer', 'min:1'],
        ], [
            'nombre.required' => 'El nombre de la cuenta financiera es obligatorio.',
            'nombre.unique' => 'Ya existe una cuenta financiera con ese nombre.',
            'tipo_cuenta.in' => 'El tipo de cuenta seleccionado no es valido.',
            'moneda.required' => 'La moneda es obligatoria.',
            'moneda.regex' => 'La moneda tiene formato invalido.',
            'email.email' => 'El correo electronico no es valido.',
            'saldo_inicial.numeric' => 'El saldo inicial debe ser un numero valido.',
            'permite_saldo_negativo.boolean' => 'La opcion de saldo negativo no es valida.',
            'activo.boolean' => 'El estado activo enviado no es valido.',
        ]);

        $payload['moneda'] = $this->currencyRateService->normalizeCurrency((string) ($payload['moneda'] ?? 'VES'));
        $payload['moneda'] = $this->resolveCurrencyFromSelectedMethods($payload, $payload['moneda'], $current);
        $allowedCurrencies = $this->currencyRateService->availableCurrencies();
        $currentCurrency = $current?->moneda !== null
            ? $this->currencyRateService->normalizeCurrency((string) $current->moneda)
            : null;

        if (! in_array($payload['moneda'], $allowedCurrencies, true) && $payload['moneda'] !== $currentCurrency) {
            throw ValidationException::withMessages([
                'moneda' => 'La moneda seleccionada debe existir en las tasas de cambio registradas.',
            ]);
        }

        return $payload;
    }

    private function formatAccountType(string $value): string
    {
        return match (trim($value)) {
            'corriente' => 'Corriente',
            'ahorro' => 'Ahorro',
            'caja' => 'Caja',
            'billetera' => 'Billetera',
            default => 'Otro',
        };
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function tableColumns(): array
    {
        return [
            ['key' => 'nombre', 'label' => 'Cuenta'],
            ['key' => 'institucion', 'label' => 'Institucion'],
            ['key' => 'tipo_cuenta_label', 'label' => 'Tipo'],
            ['key' => 'moneda', 'label' => 'Moneda'],
            ['key' => 'saldo_actual_label', 'label' => 'Saldo actual'],
            ['key' => 'metodos_pago_label', 'label' => 'Metodos'],
            ['key' => 'estado', 'label' => 'Estado'],
            ['key' => 'creado_el', 'label' => 'Creada el'],
        ];
    }

    private function featureTablesAvailable(): bool
    {
        return Schema::hasTable('cuentas_financieras')
            && Schema::hasTable('cuenta_financiera_metodo_pago')
            && Schema::hasTable('cuentas_financieras_movimientos');
    }

    private function unavailableMessage(): string
    {
        return 'Las tablas de cuentas financieras no estan disponibles. Ejecuta las migraciones pendientes para habilitar esta seccion.';
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function availableCurrencyOptions(): array
    {
        return collect($this->currencyRateService->availableCurrencies())
            ->map(static fn (string $code): array => [
                'value' => $code,
                'label' => $code,
            ])
            ->values()
            ->all();
    }

    private function normalizeDecimalRequestValue(mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }

        if (! preg_match('/^[+-]?[0-9.,\s]+$/', $raw)) {
            return $value;
        }

        $compact = preg_replace('/\s+/', '', $raw) ?? $raw;
        $hasComma = str_contains($compact, ',');
        $hasDot = str_contains($compact, '.');

        if ($hasComma && $hasDot) {
            $lastComma = strrpos($compact, ',');
            $lastDot = strrpos($compact, '.');

            return $lastComma > $lastDot
                ? str_replace(',', '.', str_replace('.', '', $compact))
                : str_replace(',', '', $compact);
        }

        if ($hasComma) {
            return str_replace(',', '.', $compact);
        }

        if ($hasDot && substr_count($compact, '.') > 1) {
            $lastDot = strrpos($compact, '.');
            if ($lastDot !== false) {
                return str_replace('.', '', substr($compact, 0, $lastDot)) . '.' . substr($compact, $lastDot + 1);
            }
        }

        return $compact;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function resolveCurrencyFromSelectedMethods(array $payload, string $submittedCurrency, ?CuentaFinanciera $current = null): string
    {
        $currency = $this->currencyRateService->normalizeCurrency($submittedCurrency);
        if ($currency !== 'VES') {
            return $currency;
        }

        if ($current instanceof CuentaFinanciera && $current->movimientos()->exists()) {
            return $currency;
        }

        $methodIds = collect($payload['metodos_pago'] ?? [])
            ->map(static fn ($value): int => (int) $value)
            ->filter(static fn (int $value): bool => $value > 0)
            ->unique()
            ->values()
            ->all();

        if ($methodIds === []) {
            return $currency;
        }

        $methodCurrencies = MetodoPago::query()
            ->whereIn('id', $methodIds)
            ->pluck('moneda')
            ->map(fn ($value): string => $this->currencyRateService->normalizeCurrency((string) $value))
            ->filter(static fn (string $value): bool => $value !== '')
            ->unique()
            ->values();

        if ($methodCurrencies->count() !== 1) {
            return $currency;
        }

        $methodCurrency = (string) $methodCurrencies->first();
        if ($methodCurrency === '' || $methodCurrency === 'VES') {
            return $currency;
        }

        Log::info('Cuenta financiera currency realigned from selected methods', [
            'submitted_currency' => $currency,
            'resolved_currency' => $methodCurrency,
            'method_ids' => $methodIds,
            'current_account_id' => $current?->id,
        ]);

        return $methodCurrency;
    }

    private function normalizeBooleanRequestValue(mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        if (is_bool($value) || is_int($value)) {
            return $value;
        }

        $normalized = strtolower(trim((string) $value));
        if ($normalized === '') {
            return null;
        }

        if (in_array($normalized, ['1', 'true', 'on', 'yes', 'si'], true)) {
            return 1;
        }

        if (in_array($normalized, ['0', 'false', 'off', 'no'], true)) {
            return 0;
        }

        return $value;
    }

    private function validationErrorResponse(
        Request $request,
        ValidationException $exception,
        string $operation,
        ?CuentaFinanciera $account = null
    ): JsonResponse
    {
        $errors = $exception->errors();
        $firstError = collect($errors)
            ->flatten()
            ->map(static fn ($value): string => trim((string) $value))
            ->first(static fn (string $value): bool => $value !== '');

        Log::warning('Cuenta financiera validation failed', [
            'operation' => trim($operation) !== '' ? trim($operation) : 'unknown',
            'account_id' => $account?->id,
            'user_id' => (int) ($request->user()?->id ?? 0) ?: null,
            'path' => $request->path(),
            'payload' => $this->validationLogPayload($request),
            'available_currencies' => $this->currencyRateService->availableCurrencies(),
            'errors' => $errors,
        ]);

        return response()->json([
            'ok' => false,
            'message' => $firstError ?: 'Los datos enviados no son validos.',
            'errors' => $errors,
        ], 422);
    }

    /**
     * @return array<string, mixed>
     */
    private function validationLogPayload(Request $request): array
    {
        return [
            'nombre' => trim((string) $request->input('nombre', '')),
            'institucion' => $this->truncateForLog($request->input('institucion')),
            'tipo_cuenta' => trim((string) $request->input('tipo_cuenta', '')),
            'moneda' => $this->currencyRateService->normalizeCurrency((string) $request->input('moneda', '')),
            'saldo_inicial' => $this->normalizeDecimalRequestValue($request->input('saldo_inicial')),
            'permite_saldo_negativo' => $request->boolean('permite_saldo_negativo'),
            'activo' => $request->boolean('activo', true),
            'metodos_pago' => collect($request->input('metodos_pago', []))
                ->map(static fn ($value): int => (int) $value)
                ->filter(static fn (int $value): bool => $value > 0)
                ->values()
                ->all(),
            'titular' => $this->maskTrailingValue($request->input('titular')),
            'documento_titular' => $this->maskTrailingValue($request->input('documento_titular')),
            'numero_cuenta' => $this->maskTrailingValue($request->input('numero_cuenta')),
            'telefono' => $this->maskTrailingValue($request->input('telefono')),
            'email' => $this->maskEmailValue($request->input('email')),
        ];
    }

    private function truncateForLog(mixed $value, int $limit = 80): ?string
    {
        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }

        if (strlen($text) <= $limit) {
            return $text;
        }

        return substr($text, 0, max(1, $limit - 3)) . '...';
    }

    private function maskTrailingValue(mixed $value, int $visibleChars = 4): ?string
    {
        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }

        $length = strlen($text);
        if ($length <= $visibleChars) {
            return str_repeat('*', $length);
        }

        return str_repeat('*', max(1, $length - $visibleChars)) . substr($text, -$visibleChars);
    }

    private function maskEmailValue(mixed $value): ?string
    {
        $email = trim((string) $value);
        if ($email === '') {
            return null;
        }

        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');
        if ($domain === '') {
            return $this->maskTrailingValue($email);
        }

        $localMasked = strlen($local) <= 1
            ? '*'
            : substr($local, 0, 1) . str_repeat('*', max(1, strlen($local) - 1));

        $domainParts = explode('.', $domain);
        $host = array_shift($domainParts) ?? '';
        $hostMasked = strlen($host) <= 1
            ? '*'
            : substr($host, 0, 1) . str_repeat('*', max(1, strlen($host) - 1));

        return $localMasked . '@' . $hostMasked . (count($domainParts) ? '.' . implode('.', $domainParts) : '');
    }
}
