const numericInputSelector = [
    'input[type="number"]',
    'input[inputmode="numeric"]',
    'input[inputmode="decimal"]',
    'input[data-clear-number-on-focus]',
]
    .map((selector) => `${selector}:not([readonly]):not([disabled]):not([data-no-auto-clear])`)
    .join(', ');

const pointerPending = new WeakSet();

const findNumericInput = (target) => {
    if (!(target instanceof Element)) return null;
    const node = target.closest(numericInputSelector);
    return node instanceof HTMLInputElement ? node : null;
};

const clearNumericInput = (input) => {
    if (!(input instanceof HTMLInputElement) || input.disabled || input.readOnly) return;
    if (String(input.value || '').trim() === '') return;
    input.value = '';
    try {
        input.setSelectionRange(0, 0);
    } catch {
        // Ignore for unsupported input types/browsers.
    }
};

document.addEventListener('pointerdown', (event) => {
    if (event instanceof MouseEvent && event.button !== 0) return;
    const input = findNumericInput(event.target);
    if (!(input instanceof HTMLInputElement)) return;
    pointerPending.add(input);
    if (document.activeElement === input) {
        clearNumericInput(input);
    }
}, true);

document.addEventListener('focusin', (event) => {
    const input = findNumericInput(event.target);
    if (!(input instanceof HTMLInputElement)) return;
    if (!pointerPending.has(input)) return;
    clearNumericInput(input);
    pointerPending.delete(input);
}, true);

document.addEventListener('focusout', (event) => {
    const input = findNumericInput(event.target);
    if (!(input instanceof HTMLInputElement)) return;
    pointerPending.delete(input);
}, true);
