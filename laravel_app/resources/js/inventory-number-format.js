const DECIMAL_UNITS = new Set(['KG', 'GR', 'LT', 'ML', 'MT', 'CM', 'M2', 'M3', 'SERV']);

export const normalizeInventoryUnit = (value) => String(value || '')
    .trim()
    .toUpperCase();

export const quantityAllowsDecimal = (unit) => DECIMAL_UNITS.has(normalizeInventoryUnit(unit));

export const quantityDecimalsForUnit = (unit) => (quantityAllowsDecimal(unit) ? 3 : 0);

export const moneyDecimals = () => 2;

export const quantityStepForUnit = (unit, { positive = false } = {}) => {
    const decimals = quantityDecimalsForUnit(unit);
    if (decimals <= 0) {
        return positive ? '1' : '1';
    }

    return positive ? '0.001' : '0.001';
};

export const quantityPlaceholderForUnit = (unit, fallbackInteger = '1') => (
    quantityAllowsDecimal(unit) ? '1.000' : fallbackInteger
);

export const formatFixedNumber = (value, decimals = 2, locale = false) => {
    const safe = Number.isFinite(Number(value)) ? Number(value) : 0;
    if (!locale) {
        return safe.toFixed(decimals);
    }

    return safe.toLocaleString('es-VE', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    });
};

export const formatMoneyNumber = (value, locale = false) => formatFixedNumber(value, moneyDecimals(), locale);

export const formatQuantityNumber = (value, unit, locale = false) => (
    formatFixedNumber(value, quantityDecimalsForUnit(unit), locale)
);

export const configureQuantityInput = (input, unit, {
    min = '0',
    positive = false,
    allowNegative = false,
    defaultValue = null,
    fallbackIntegerPlaceholder = '1',
} = {}) => {
    if (!(input instanceof HTMLInputElement)) {
        return;
    }

    const decimals = quantityDecimalsForUnit(unit);
    const allowDecimal = quantityAllowsDecimal(unit);
    input.step = quantityStepForUnit(unit, { positive });
    input.placeholder = quantityPlaceholderForUnit(unit, fallbackIntegerPlaceholder);
    input.min = positive ? (decimals > 0 ? '0.001' : '1') : String(min);
    input.setAttribute('inputmode', allowDecimal ? 'decimal' : 'numeric');
    input.dataset.appVkLayout = 'numeric';

    if (allowNegative) {
        input.dataset.appVkAllowNegative = '1';
    } else {
        delete input.dataset.appVkAllowNegative;
    }

    if (defaultValue !== null && defaultValue !== undefined && defaultValue !== '') {
        input.value = formatQuantityNumber(defaultValue, unit, false);
        return;
    }

    if (String(input.value || '').trim() !== '') {
        input.value = formatQuantityNumber(input.value, unit, false);
    }
};

export const configureMoneyInput = (input, {
    min = '0',
    defaultValue = null,
    placeholder = '0.00',
} = {}) => {
    if (!(input instanceof HTMLInputElement)) {
        return;
    }

    input.step = '0.01';
    input.min = String(min);
    input.placeholder = placeholder;

    if (defaultValue !== null && defaultValue !== undefined && defaultValue !== '') {
        input.value = formatMoneyNumber(defaultValue, false);
        return;
    }

    if (String(input.value || '').trim() !== '') {
        input.value = formatMoneyNumber(input.value, false);
    }
};
