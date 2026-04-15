const sensitiveTypes = new Set(['password']);
const textLikeTypes = new Set([
    '',
    'color',
    'date',
    'datetime-local',
    'email',
    'month',
    'number',
    'password',
    'search',
    'tel',
    'text',
    'time',
    'url',
    'week',
]);

const shouldGuardAutofill = () => {
    const body = document.body;
    return body instanceof HTMLBodyElement
        && body.classList.contains('app-body')
        && !body.classList.contains('auth-body');
};

const markNoAutofill = (node) => {
    if (!(node instanceof HTMLElement)) return;
    if (node.closest('[data-allow-browser-autofill="1"]')) return;

    if (node instanceof HTMLFormElement) {
        node.setAttribute('autocomplete', 'off');
        node.setAttribute('data-form-type', 'other');
        return;
    }

    const isInput = node instanceof HTMLInputElement;
    const isTextArea = node instanceof HTMLTextAreaElement;
    const isSelect = node instanceof HTMLSelectElement;
    if (!isInput && !isTextArea && !isSelect) return;

    if (isInput) {
        const type = String(node.getAttribute('type') || node.type || 'text').trim().toLowerCase();
        if (!textLikeTypes.has(type)) return;
        node.setAttribute('autocomplete', sensitiveTypes.has(type) ? 'new-password' : 'off');
    } else {
        node.setAttribute('autocomplete', 'off');
    }

    node.setAttribute('autocapitalize', 'off');
    node.setAttribute('autocorrect', 'off');
    node.setAttribute('spellcheck', 'false');
    node.setAttribute('data-form-type', 'other');
    node.setAttribute('data-lpignore', 'true');
    node.setAttribute('data-1p-ignore', 'true');
    node.setAttribute('data-bwignore', 'true');
};

const applyAutofillGuard = (scope = document) => {
    if (!shouldGuardAutofill()) return;
    const root = scope instanceof Document || scope instanceof HTMLElement ? scope : document;
    if (root instanceof HTMLElement) {
        markNoAutofill(root);
    }
    root.querySelectorAll?.('form, input, textarea, select').forEach(markNoAutofill);
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => applyAutofillGuard(), { once: true });
} else {
    applyAutofillGuard();
}

window.addEventListener('bis:app-content-mounted', (event) => {
    const scope = event?.detail?.root instanceof HTMLElement ? event.detail.root : document;
    applyAutofillGuard(scope);
});

const observer = new MutationObserver((mutations) => {
    if (!shouldGuardAutofill()) return;
    mutations.forEach((mutation) => {
        mutation.addedNodes.forEach((node) => {
            if (node instanceof HTMLElement) {
                applyAutofillGuard(node);
            }
        });
    });
});

if (document.documentElement instanceof HTMLElement) {
    observer.observe(document.documentElement, { childList: true, subtree: true });
}
