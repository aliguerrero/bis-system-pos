<?php

namespace App\Support;

use App\Models\CuentaFinanciera;
use App\Models\CuentaFinancieraMovimiento;
use App\Models\MetodoPago;
use App\Models\NotaCreditoDebito;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CuentaFinancieraLedgerService
{
    public function __construct(
        private readonly CurrencyRateService $currencyRateService
    ) {
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function createAccount(array $payload, ?int $userId = null): CuentaFinanciera
    {
        return DB::transaction(function () use ($payload, $userId): CuentaFinanciera {
            $currency = $this->currencyRateService->normalizeCurrency((string) ($payload['moneda'] ?? 'VES'));
            $initialBalance = round((float) ($payload['saldo_inicial'] ?? 0), 2);
            $allowNegative = (bool) ($payload['permite_saldo_negativo'] ?? false);

            if ($initialBalance < 0 && ! $allowNegative) {
                throw ValidationException::withMessages([
                    'saldo_inicial' => 'Activa saldo negativo si deseas iniciar esta cuenta por debajo de cero.',
                ]);
            }

            $account = CuentaFinanciera::query()->create([
                'nombre' => trim((string) ($payload['nombre'] ?? '')),
                'institucion' => $this->nullableText($payload['institucion'] ?? null),
                'tipo_cuenta' => trim((string) ($payload['tipo_cuenta'] ?? 'corriente')) ?: 'corriente',
                'moneda' => $currency,
                'titular' => $this->nullableText($payload['titular'] ?? null),
                'documento_titular' => $this->nullableText($payload['documento_titular'] ?? null),
                'numero_cuenta' => $this->nullableText($payload['numero_cuenta'] ?? null),
                'telefono' => $this->nullableText($payload['telefono'] ?? null),
                'email' => $this->nullableText($payload['email'] ?? null),
                'descripcion' => $this->nullableText($payload['descripcion'] ?? null),
                'saldo_inicial' => number_format($initialBalance, 2, '.', ''),
                'saldo_actual' => number_format(0, 2, '.', ''),
                'permite_saldo_negativo' => $allowNegative,
                'activo' => (bool) ($payload['activo'] ?? true),
            ]);

            $methodIds = $this->validatedMetodoIds($payload['metodos_pago'] ?? [], $currency);
            $this->syncAccountMethods($account, $methodIds);

            if (abs($initialBalance) > 0) {
                $this->createMovement(
                    $account,
                    $initialBalance >= 0 ? NotaCreditoDebito::TIPO_CREDITO : NotaCreditoDebito::TIPO_DEBITO,
                    abs($initialBalance),
                    'saldo_inicial',
                    'Saldo inicial de la cuenta',
                    null,
                    $userId,
                    null,
                    now()
                );
            }

            return $account->fresh(['metodosPago']);
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function updateAccount(CuentaFinanciera $account, array $payload): CuentaFinanciera
    {
        return DB::transaction(function () use ($account, $payload): CuentaFinanciera {
            $currency = $this->currencyRateService->normalizeCurrency((string) ($payload['moneda'] ?? $account->moneda));
            if ($currency !== $this->currencyRateService->normalizeCurrency((string) $account->moneda)
                && $account->movimientos()->exists()) {
                throw ValidationException::withMessages([
                    'moneda' => 'No puedes cambiar la moneda de una cuenta que ya tiene movimientos.',
                ]);
            }

            $allowNegative = (bool) ($payload['permite_saldo_negativo'] ?? false);
            $currentBalance = round((float) $account->saldo_actual, 2);
            if ($currentBalance < 0 && ! $allowNegative) {
                throw ValidationException::withMessages([
                    'permite_saldo_negativo' => 'Esta cuenta ya tiene saldo negativo. Regulariza el saldo antes de bloquearlo.',
                ]);
            }

            $account->fill([
                'nombre' => trim((string) ($payload['nombre'] ?? $account->nombre)),
                'institucion' => $this->nullableText($payload['institucion'] ?? null),
                'tipo_cuenta' => trim((string) ($payload['tipo_cuenta'] ?? $account->tipo_cuenta)) ?: 'corriente',
                'moneda' => $currency,
                'titular' => $this->nullableText($payload['titular'] ?? null),
                'documento_titular' => $this->nullableText($payload['documento_titular'] ?? null),
                'numero_cuenta' => $this->nullableText($payload['numero_cuenta'] ?? null),
                'telefono' => $this->nullableText($payload['telefono'] ?? null),
                'email' => $this->nullableText($payload['email'] ?? null),
                'descripcion' => $this->nullableText($payload['descripcion'] ?? null),
                'permite_saldo_negativo' => $allowNegative,
                'activo' => (bool) ($payload['activo'] ?? false),
            ])->save();

            $methodIds = $this->validatedMetodoIds($payload['metodos_pago'] ?? [], $currency);
            $this->syncAccountMethods($account, $methodIds);

            return $account->fresh(['metodosPago']);
        });
    }

    public function cancelNote(NotaCreditoDebito $note, ?int $userId = null): NotaCreditoDebito
    {
        return DB::transaction(function () use ($note, $userId): NotaCreditoDebito {
            $note->refresh();
            if (trim((string) $note->estado) === NotaCreditoDebito::ESTADO_ANULADA) {
                throw ValidationException::withMessages([
                    'estado' => 'La nota ya fue anulada anteriormente.',
                ]);
            }

            $account = $note->cuentaFinanciera()->first();
            if (! $account instanceof CuentaFinanciera) {
                throw ValidationException::withMessages([
                    'cuenta_financiera_id' => 'La nota no tiene una cuenta financiera valida asociada.',
                ]);
            }

            $amount = round((float) $note->monto, 2);
            $reversalType = trim((string) $note->tipo) === NotaCreditoDebito::TIPO_CREDITO
                ? NotaCreditoDebito::TIPO_DEBITO
                : NotaCreditoDebito::TIPO_CREDITO;

            $this->createMovement(
                $account,
                $reversalType,
                $amount,
                'anulacion_nota',
                'Anulacion de ' . trim((string) ($note->codigo ?? 'nota')),
                $this->nullableText($note->referencia),
                $userId,
                $note,
                now()
            );

            $note->forceFill([
                'estado' => NotaCreditoDebito::ESTADO_ANULADA,
                'anulada_en' => now(),
                'updated_at' => now(),
            ])->save();

            return $note->fresh(['cuentaFinanciera', 'metodoPago']);
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function createNote(array $payload, ?int $userId = null): NotaCreditoDebito
    {
        return DB::transaction(function () use ($payload, $userId): NotaCreditoDebito {
            $account = CuentaFinanciera::query()->find((int) ($payload['cuenta_financiera_id'] ?? 0));
            if (! $account instanceof CuentaFinanciera || ! $account->activo) {
                throw ValidationException::withMessages([
                    'cuenta_financiera_id' => 'Debes seleccionar una cuenta financiera activa.',
                ]);
            }

            $accountCurrency = $this->currencyRateService->normalizeCurrency((string) $account->moneda);
            $method = null;
            $methodId = (int) ($payload['metodo_pago_id'] ?? 0);
            if ($methodId > 0) {
                $method = MetodoPago::query()->find($methodId);
                if (! $method instanceof MetodoPago || ! $method->activo) {
                    throw ValidationException::withMessages([
                        'metodo_pago_id' => 'El metodo de pago enviado no esta activo.',
                    ]);
                }

                $linkedMethodIds = $account->metodosPago()->pluck('metodos_pago.id')->map(static fn ($value): int => (int) $value)->all();
                if ($linkedMethodIds === [] || !in_array((int) $method->id, $linkedMethodIds, true)) {
                    throw ValidationException::withMessages([
                        'metodo_pago_id' => 'Ese metodo de pago no esta vinculado a la cuenta financiera seleccionada.',
                    ]);
                }

                $methodCurrency = $this->currencyRateService->normalizeCurrency((string) $method->moneda);
                if ($accountCurrency !== $methodCurrency) {
                    throw ValidationException::withMessages([
                        'metodo_pago_id' => 'La moneda del metodo de pago no coincide con la moneda de la cuenta financiera.',
                    ]);
                }
            }

            $amount = round((float) ($payload['monto'] ?? 0), 2);
            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'monto' => 'El monto debe ser mayor a cero.',
                ]);
            }

            $type = trim((string) ($payload['tipo'] ?? NotaCreditoDebito::TIPO_DEBITO));
            if (!in_array($type, [NotaCreditoDebito::TIPO_CREDITO, NotaCreditoDebito::TIPO_DEBITO], true)) {
                throw ValidationException::withMessages([
                    'tipo' => 'El tipo de nota seleccionado no es valido.',
                ]);
            }

            $operationDate = $this->resolveOperationDate($payload['fecha_operacion'] ?? null);
            $rateVes = $this->currencyRateService->resolveRateToVes($accountCurrency);
            if ($rateVes === null || $rateVes <= 0) {
                throw ValidationException::withMessages([
                    'monto' => 'No existe una tasa activa para convertir la moneda de la cuenta.',
                ]);
            }

            $amountVes = $this->currencyRateService->convert($amount, $accountCurrency, 'VES');
            $amountUsd = $this->currencyRateService->convert($amount, $accountCurrency, 'USD');
            if ($amountVes === null || $amountUsd === null) {
                throw ValidationException::withMessages([
                    'monto' => 'No se pudo calcular el equivalente vigente de la nota. Revisa las tasas de cambio activas.',
                ]);
            }

            $code = $this->generateNoteCode();
            $note = NotaCreditoDebito::query()->create([
                'codigo' => $code,
                'documento_fiscal_id' => $this->nullableInt($payload['documento_fiscal_id'] ?? null),
                'original_documento_id' => $this->nullableInt($payload['original_documento_id'] ?? null),
                'sucursal_id' => $this->nullableInt($payload['sucursal_id'] ?? null),
                'venta_id' => $this->nullableInt($payload['venta_id'] ?? null),
                'cuenta_financiera_id' => (int) $account->id,
                'metodo_pago_id' => $method instanceof MetodoPago ? (int) $method->id : null,
                'user_id' => $userId,
                'tipo' => $type,
                'estado' => NotaCreditoDebito::ESTADO_REGISTRADA,
                'categoria' => $this->nullableText($payload['categoria'] ?? null),
                'tercero' => $this->nullableText($payload['tercero'] ?? null),
                'referencia' => $this->nullableText($payload['referencia'] ?? null),
                'motivo' => $this->nullableText($payload['motivo'] ?? null),
                'descripcion' => $this->nullableText($payload['descripcion'] ?? null),
                'monto' => number_format($amount, 2, '.', ''),
                'moneda' => $accountCurrency,
                'monto_usd' => number_format($amountUsd, 2, '.', ''),
                'monto_ves' => number_format($amountVes, 2, '.', ''),
                'tasa_ves' => number_format((float) $rateVes, 6, '.', ''),
                'fecha_operacion' => $operationDate,
                'creado_en' => $operationDate,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $description = trim((string) ($payload['motivo'] ?? ''));
            if ($description === '') {
                $description = 'Nota de ' . ($type === NotaCreditoDebito::TIPO_CREDITO ? 'credito' : 'debito');
            }

            $this->createMovement(
                $account,
                $type,
                $amount,
                'nota_' . $type,
                $description,
                $this->nullableText($payload['referencia'] ?? null),
                $userId,
                $note,
                $operationDate
            );

            return $note->fresh(['cuentaFinanciera', 'metodoPago']);
        });
    }

    /**
     * @param  list<int>  $methodIds
     */
    public function syncAccountMethods(CuentaFinanciera $account, array $methodIds): void
    {
        $syncPayload = [];
        foreach (array_values($methodIds) as $index => $methodId) {
            $syncPayload[(int) $methodId] = [
                'orden' => $index + 1,
                'es_predeterminada' => $index === 0,
            ];
        }

        $account->metodosPago()->sync($syncPayload);
    }

    /**
     * @param  array<int, mixed>  $rawIds
     * @return list<int>
     */
    public function validatedMetodoIds(array $rawIds, string $currency): array
    {
        $ids = collect($rawIds)
            ->map(static fn ($value): int => (int) $value)
            ->filter(static fn (int $value): bool => $value > 0)
            ->unique()
            ->values()
            ->all();

        if ($ids === []) {
            return [];
        }

        $methods = MetodoPago::query()
            ->whereIn('id', $ids)
            ->get(['id', 'moneda', 'activo']);

        if ($methods->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'metodos_pago' => 'Uno o varios metodos de pago seleccionados ya no existen.',
            ]);
        }

        foreach ($methods as $method) {
            if (! (bool) $method->activo) {
                throw ValidationException::withMessages([
                    'metodos_pago' => 'Solo puedes vincular metodos de pago activos.',
                ]);
            }

            $methodCurrency = $this->currencyRateService->normalizeCurrency((string) $method->moneda);
            if ($methodCurrency !== $this->currencyRateService->normalizeCurrency($currency)) {
                throw ValidationException::withMessages([
                    'metodos_pago' => 'Todos los metodos de pago vinculados deben usar la misma moneda de la cuenta financiera.',
                ]);
            }
        }

        return $ids;
    }

    private function createMovement(
        CuentaFinanciera $account,
        string $type,
        float $amount,
        string $recordType,
        string $description,
        ?string $reference,
        ?int $userId,
        ?NotaCreditoDebito $note,
        CarbonInterface $operationDate
    ): CuentaFinancieraMovimiento {
        $balanceBefore = round((float) $account->saldo_actual, 2);
        $normalizedAmount = round($amount, 2);
        $nextBalance = $type === NotaCreditoDebito::TIPO_CREDITO
            ? round($balanceBefore + $normalizedAmount, 2)
            : round($balanceBefore - $normalizedAmount, 2);

        if ($type === NotaCreditoDebito::TIPO_DEBITO && !$account->permite_saldo_negativo && $nextBalance < 0) {
            throw ValidationException::withMessages([
                'monto' => sprintf(
                    'La cuenta %s no permite saldo negativo. Saldo disponible: %s %s.',
                    $account->nombre,
                    number_format($balanceBefore, 2, ',', '.'),
                    $account->moneda
                ),
            ]);
        }

        $currency = $this->currencyRateService->normalizeCurrency((string) $account->moneda);
        $amountVes = $this->currencyRateService->convert($normalizedAmount, $currency, 'VES');
        $amountUsd = $this->currencyRateService->convert($normalizedAmount, $currency, 'USD');
        $rateVes = $this->currencyRateService->resolveRateToVes($currency);

        if ($amountVes === null || $amountUsd === null || $rateVes === null || $rateVes <= 0) {
            throw ValidationException::withMessages([
                'monto' => 'No se pudo convertir el movimiento con las tasas activas actuales.',
            ]);
        }

        $movement = CuentaFinancieraMovimiento::query()->create([
            'cuenta_financiera_id' => (int) $account->id,
            'nota_credito_debito_id' => $note?->id,
            'user_id' => $userId,
            'tipo_registro' => $recordType,
            'naturaleza' => $type,
            'moneda' => $currency,
            'monto' => number_format($normalizedAmount, 2, '.', ''),
            'monto_usd' => number_format($amountUsd, 2, '.', ''),
            'monto_ves' => number_format($amountVes, 2, '.', ''),
            'tasa_ves' => number_format((float) $rateVes, 6, '.', ''),
            'saldo_anterior' => number_format($balanceBefore, 2, '.', ''),
            'saldo_resultante' => number_format($nextBalance, 2, '.', ''),
            'referencia' => $reference,
            'descripcion' => Str::limit(trim($description), 190, ''),
            'fecha_operacion' => $operationDate,
        ]);

        $account->forceFill([
            'saldo_actual' => number_format($nextBalance, 2, '.', ''),
        ])->save();

        return $movement;
    }

    private function generateNoteCode(): string
    {
        do {
            $code = 'NCD-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4));
        } while (NotaCreditoDebito::query()->where('codigo', $code)->exists());

        return $code;
    }

    private function resolveOperationDate(mixed $value): CarbonInterface
    {
        $date = trim((string) $value);
        if ($date === '') {
            return now();
        }

        return now()->parse($date);
    }

    private function nullableText(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    private function nullableInt(mixed $value): ?int
    {
        $normalized = (int) $value;

        return $normalized > 0 ? $normalized : null;
    }
}
