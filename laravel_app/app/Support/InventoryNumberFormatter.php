<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

final class InventoryNumberFormatter
{
    public const QUANTITY_DECIMALS = 3;
    public const MONEY_DECIMALS = 2;

    public static function quantityDecimals(?string $unit): int
    {
        return ProductUnitCatalog::allowsDecimal($unit) ? self::QUANTITY_DECIMALS : 0;
    }

    public static function quantityAllowsDecimal(?string $unit): bool
    {
        return self::quantityDecimals($unit) > 0;
    }

    public static function roundQuantity(float|int|null $value, ?string $unit): float
    {
        return round((float) ($value ?? 0), self::quantityDecimals($unit));
    }

    public static function normalizeDerivedQuantity(float|int|null $value, ?string $unit): float
    {
        $numeric = (float) ($value ?? 0);
        if (self::quantityAllowsDecimal($unit)) {
            return round($numeric, self::quantityDecimals($unit));
        }

        return $numeric >= 0 ? (float) floor($numeric) : (float) ceil($numeric);
    }

    public static function quantityHasFraction(float|int|string|null $value, ?string $unit): bool
    {
        if (self::quantityAllowsDecimal($unit)) {
            return false;
        }

        $numeric = (float) ($value ?? 0);

        return abs($numeric - round($numeric, 0)) > 0.000001;
    }

    public static function ensureQuantityMatchesUnit(
        float|int|string|null $value,
        ?string $unit,
        string $field,
        string $message
    ): void {
        if (!self::quantityHasFraction($value, $unit)) {
            return;
        }

        throw ValidationException::withMessages([
            $field => $message,
        ]);
    }

    public static function formatQuantity(float|int|null $value, ?string $unit): string
    {
        $decimals = self::quantityDecimals($unit);

        return number_format(self::roundQuantity($value, $unit), $decimals, '.', '');
    }

    public static function labelQuantity(float|int|null $value, ?string $unit): string
    {
        $decimals = self::quantityDecimals($unit);

        return number_format(self::roundQuantity($value, $unit), $decimals, ',', '.');
    }

    public static function formatGenericQuantity(float|int|null $value, int $decimals = self::QUANTITY_DECIMALS): string
    {
        return number_format(round((float) ($value ?? 0), $decimals), $decimals, '.', '');
    }

    public static function labelGenericQuantity(float|int|null $value, int $decimals = self::QUANTITY_DECIMALS): string
    {
        return number_format(round((float) ($value ?? 0), $decimals), $decimals, ',', '.');
    }

    public static function roundMoney(float|int|null $value): float
    {
        return round((float) ($value ?? 0), self::MONEY_DECIMALS);
    }

    public static function formatMoney(float|int|null $value): string
    {
        return number_format(self::roundMoney($value), self::MONEY_DECIMALS, '.', '');
    }

    public static function labelMoney(float|int|null $value): string
    {
        return number_format(self::roundMoney($value), self::MONEY_DECIMALS, ',', '.');
    }
}
