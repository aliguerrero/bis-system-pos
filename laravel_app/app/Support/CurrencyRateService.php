<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CurrencyRateService
{
    public function normalizeCurrency(?string $value): string
    {
        $currency = strtoupper(trim((string) $value));

        if ($currency === '' || $currency === 'VEF') {
            return 'VES';
        }

        return $currency;
    }

    /**
     * @return array<int, string>
     */
    public function availableCurrencies(): array
    {
        $currencies = collect(['VES']);

        if (!Schema::hasTable('tasas_cambio')
            || !Schema::hasColumn('tasas_cambio', 'moneda_origen')
            || !Schema::hasColumn('tasas_cambio', 'moneda_destino')) {
            return $currencies->all();
        }

        $originCurrencies = (clone $this->ratesBaseQuery())
            ->pluck('moneda_origen')
            ->all();

        $targetCurrencies = (clone $this->ratesBaseQuery())
            ->pluck('moneda_destino')
            ->all();

        return $currencies
            ->merge($originCurrencies)
            ->merge($targetCurrencies)
            ->map(fn ($value): string => $this->normalizeCurrency((string) $value))
            ->filter(static fn (string $value): bool => $value !== '')
            ->unique()
            ->sort(static fn (string $left, string $right): int => [$left !== 'VES', $left] <=> [$right !== 'VES', $right])
            ->values()
            ->all();
    }

    public function resolveRateBetween(string $fromCurrency, string $toCurrency): ?float
    {
        $from = $this->normalizeCurrency($fromCurrency);
        $to = $this->normalizeCurrency($toCurrency);
        if ($from === $to) {
            return 1.0;
        }

        $fromToVes = $this->resolveRateToVes($from);
        $toToVes = $this->resolveRateToVes($to);
        if ($fromToVes === null || $toToVes === null || $toToVes <= 0) {
            return null;
        }

        return round($fromToVes / $toToVes, 6);
    }

    public function convert(float $amount, string $fromCurrency, string $toCurrency, int $precision = 2): ?float
    {
        $rate = $this->resolveRateBetween($fromCurrency, $toCurrency);
        if ($rate === null || $rate <= 0) {
            return null;
        }

        return round($amount * $rate, $precision);
    }

    public function resolveRateToVes(string $currency): ?float
    {
        $from = $this->normalizeCurrency($currency);
        if ($from === 'VES') {
            return 1.0;
        }

        if (!Schema::hasTable('tasas_cambio')
            || !Schema::hasColumn('tasas_cambio', 'moneda_origen')
            || !Schema::hasColumn('tasas_cambio', 'moneda_destino')
            || !Schema::hasColumn('tasas_cambio', 'valor')) {
            return null;
        }

        $baseQuery = $this->ratesBaseQuery();

        $direct = (clone $baseQuery)
            ->where('moneda_origen', '=', $from)
            ->where('moneda_destino', '=', 'VES')
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->value('valor');

        if ($direct !== null && (float) $direct > 0) {
            return round((float) $direct, 6);
        }

        $inverse = (clone $baseQuery)
            ->where('moneda_origen', '=', 'VES')
            ->where('moneda_destino', '=', $from)
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->value('valor');

        if ($inverse !== null && (float) $inverse > 0) {
            return round(1 / (float) $inverse, 6);
        }

        return null;
    }

    private function ratesBaseQuery()
    {
        return DB::table('tasas_cambio')->when(
            Schema::hasColumn('tasas_cambio', 'aprobado'),
            static fn ($builder) => $builder->where('aprobado', '=', 1),
            static fn ($builder) => $builder->when(
                Schema::hasColumn('tasas_cambio', 'activo'),
                static fn ($sub) => $sub->where('activo', '=', 1)
            )
        );
    }
}
