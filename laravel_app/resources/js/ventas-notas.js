const initVentasNotasModule = (scope = document) => {
    const root = scope.querySelector('#ventas-notas-app');
    if (!(root instanceof HTMLElement) || root.dataset.ventasNotasReady === '1') return;

    root.dataset.ventasNotasReady = '1';

    const frameShellFullscreenMessageType = 'bis:frame-shell-fullscreen';
    const frameShellFullscreenStateType = 'bis:frame-shell-fullscreen-state';
    const localFullscreenClass = 'ventas-notas-local-fullscreen-open';

    const parseJsonData = (value) => {
        try {
            return JSON.parse(String(value || '[]'));
        } catch {
            return [];
        }
    };

    const rawAccounts = parseJsonData(root.dataset.accounts);
    const accounts = Array.isArray(rawAccounts) ? rawAccounts : [];

    const modalEl = document.getElementById('ventasNotaCreateModal');
    const accountSelect = modalEl instanceof HTMLElement
        ? modalEl.querySelector('.js-ventas-nota-account')
        : root.querySelector('.js-ventas-nota-account');
    const currencyHint = modalEl instanceof HTMLElement
        ? modalEl.querySelector('.js-ventas-nota-currency-hint')
        : root.querySelector('.js-ventas-nota-currency-hint');
    const fullscreenButton = root.querySelector('.js-ventas-notas-fullscreen');
    const cancelForms = Array.from(root.querySelectorAll('.js-ventas-nota-cancel-form'));
    const isEmbedded = root.dataset.isEmbed === '1' && window.parent !== window;

    const state = {
        fullscreen: false,
    };

    const findAccount = (id) => accounts.find((row) => Number(row?.id || 0) === Number(id || 0)) || null;
    const getAlerts = () => {
        if (window.BISAlerts) return window.BISAlerts;
        try {
            return window.top && window.top !== window ? window.top.BISAlerts || null : null;
        } catch {
            return null;
        }
    };

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;',
    }[char] || char));

    const syncAccountHint = () => {
        if (!(accountSelect instanceof HTMLSelectElement) || !(currencyHint instanceof HTMLElement)) return;
        const selectedAccount = findAccount(accountSelect.value);
        if (!selectedAccount) {
            currencyHint.innerHTML = '<i class="bi bi-info-circle me-1" aria-hidden="true"></i>Selecciona una cuenta para ver moneda y saldo disponible.';
            return;
        }

        const currency = escapeHtml(selectedAccount.moneda || 'VES');
        const balance = escapeHtml(selectedAccount.saldo_actual_label || '0,00');
        const accountName = escapeHtml(selectedAccount.nombre || 'Cuenta seleccionada');
        const negativeHint = selectedAccount.permite_saldo_negativo
            ? 'Permite saldo negativo.'
            : 'No permite saldo negativo.';

        currencyHint.innerHTML = `
            <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
            <span>
                ${accountName} trabaja en ${currency}. Saldo actual:
                <strong>${balance} ${currency}</strong>. ${negativeHint}
            </span>
        `;
    };

    const syncFullscreenButton = () => {
        if (!(fullscreenButton instanceof HTMLButtonElement)) return;

        const icon = fullscreenButton.querySelector('i');
        fullscreenButton.classList.toggle('is-active', state.fullscreen);
        fullscreenButton.setAttribute('aria-pressed', state.fullscreen ? 'true' : 'false');
        fullscreenButton.setAttribute('title', state.fullscreen ? 'Salir de pantalla completa' : 'Pantalla completa');
        fullscreenButton.setAttribute('aria-label', state.fullscreen ? 'Salir de pantalla completa' : 'Pantalla completa');
        if (icon instanceof HTMLElement) {
            icon.className = state.fullscreen ? 'bi bi-fullscreen-exit' : 'bi bi-arrows-fullscreen';
        }
    };

    const syncLocalFullscreen = () => {
        document.documentElement.classList.toggle(localFullscreenClass, state.fullscreen);
        document.body.classList.toggle(localFullscreenClass, state.fullscreen);
        root.classList.toggle('is-view-fullscreen', state.fullscreen);
    };

    const setFullscreenState = (active, { applyLocal = !isEmbedded } = {}) => {
        state.fullscreen = Boolean(active);
        syncFullscreenButton();
        if (applyLocal) {
            syncLocalFullscreen();
        }
    };

    const requestParentFullscreenState = (active) => {
        if (!isEmbedded) return false;
        try {
            window.parent.postMessage({
                type: frameShellFullscreenMessageType,
                active: Boolean(active),
            }, window.location.origin);
            return true;
        } catch {
            return false;
        }
    };

    if (accountSelect instanceof HTMLSelectElement) {
        accountSelect.addEventListener('change', syncAccountHint);
    }
    if (modalEl instanceof HTMLElement) {
        modalEl.addEventListener('shown.bs.modal', syncAccountHint);
    }

    if (fullscreenButton instanceof HTMLButtonElement) {
        fullscreenButton.addEventListener('click', () => {
            const nextState = !state.fullscreen;
            if (requestParentFullscreenState(nextState)) {
                setFullscreenState(nextState, { applyLocal: false });
                return;
            }
            setFullscreenState(nextState, { applyLocal: true });
        });
    }

    cancelForms.forEach((form) => {
        form.addEventListener('submit', async (event) => {
            if (form.dataset.confirmed === '1') return;

            event.preventDefault();
            const alerts = getAlerts();
            if (!alerts?.confirm) {
                console.error('BISAlerts no esta disponible para confirmar la anulacion de la nota.');
                return;
            }

            const result = await alerts.confirm({
                icon: 'warning',
                title: 'Anular nota',
                html: `
                    <div class="text-start">
                        <p class="mb-2">Esta accion aplicara el movimiento inverso sobre la cuenta financiera.</p>
                        <p class="mb-0 text-muted">Escribe <strong>CONFIRMAR</strong> en mayuscula para anular la nota.</p>
                    </div>
                `,
                input: 'text',
                inputLabel: 'Confirmacion obligatoria',
                inputPlaceholder: 'CONFIRMAR',
                inputAttributes: {
                    autocapitalize: 'characters',
                    autocomplete: 'off',
                    spellcheck: 'false',
                },
                showCancelButton: true,
                confirmButtonText: 'Anular nota',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                focusConfirm: false,
                preConfirm: (value) => {
                    if (String(value || '').trim() !== 'CONFIRMAR') {
                        alerts.showValidationMessage?.('Debes escribir CONFIRMAR exactamente en mayuscula.');
                        return false;
                    }
                    return 'CONFIRMAR';
                },
            });

            if (!result?.isConfirmed) return;
            form.dataset.confirmed = '1';
            form.submit();
        });
    });

    window.addEventListener('message', (event) => {
        if (!isEmbedded || event.origin !== window.location.origin) return;
        const data = event.data && typeof event.data === 'object' ? event.data : null;
        if (!data || data.type !== frameShellFullscreenStateType) return;
        setFullscreenState(Boolean(data.active), { applyLocal: false });
    });

    window.addEventListener('pagehide', () => {
        if (isEmbedded) {
            if (state.fullscreen) {
                void requestParentFullscreenState(false);
            }
            return;
        }
        if (!state.fullscreen) return;
        setFullscreenState(false, { applyLocal: true });
    });

    syncAccountHint();
    syncFullscreenButton();

    const hasErrors = Boolean(document.querySelector('#ventasNotaCreateModal .invalid-feedback.d-block'));
    const shouldOpenModal = hasErrors && modalEl && window.bootstrap?.Modal;
    if (shouldOpenModal) {
        const modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initVentasNotasModule(document), { once: true });
} else {
    initVentasNotasModule(document);
}

document.addEventListener('bis:page-loaded', (event) => {
    initVentasNotasModule(event?.detail?.root || document);
});
