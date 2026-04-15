const initVentasIgtfModule = (scope = document) => {
    const root = scope.querySelector('#ventas-igtf-app');
    if (!(root instanceof HTMLElement) || root.dataset.ventasIgtfReady === '1') return;

    root.dataset.ventasIgtfReady = '1';

    const frameShellFullscreenMessageType = 'bis:frame-shell-fullscreen';
    const frameShellFullscreenStateType = 'bis:frame-shell-fullscreen-state';
    const localFullscreenClass = 'ventas-igtf-local-fullscreen-open';

    const fullscreenButton = root.querySelector('.js-ventas-igtf-fullscreen');
    const detailModal = document.getElementById('ventasIgtfDetailModal');
    const detailButtons = Array.from(root.querySelectorAll('.js-ventas-igtf-detail'));
    const isEmbedded = root.dataset.isEmbed === '1' && window.parent !== window;

    const state = {
        fullscreen: false,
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

    const populateDetailModal = (button) => {
        if (!(detailModal instanceof HTMLElement) || !(button instanceof HTMLElement)) return;
        detailModal.querySelectorAll('[data-igtf-detail-field]').forEach((field) => {
            if (!(field instanceof HTMLElement)) return;
            const key = String(field.dataset.igtfDetailField || '').trim();
            const value = String(button.dataset[key] || '').trim();
            field.textContent = value !== '' ? value : 'N/D';
        });
    };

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

    detailButtons.forEach((button) => {
        if (!(button instanceof HTMLButtonElement)) return;
        button.addEventListener('click', () => {
            populateDetailModal(button);
            if (detailModal instanceof HTMLElement && window.bootstrap?.Modal) {
                window.bootstrap.Modal.getOrCreateInstance(detailModal).show();
            }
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

    syncFullscreenButton();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initVentasIgtfModule(document), { once: true });
} else {
    initVentasIgtfModule(document);
}

document.addEventListener('bis:page-loaded', (event) => {
    initVentasIgtfModule(event?.detail?.root || document);
});
