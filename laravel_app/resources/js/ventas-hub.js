const initVentasHub = (scope = document) => {
    const hubRoot = scope.querySelector('#ventas-hub-app');

    if (hubRoot) {
    const tabsWrap = hubRoot.querySelector('.ventas-hub-tabs');
    const contentWrap = hubRoot.querySelector('.ventas-hub-content-wrap');
    const activeTabFromDataset = String(hubRoot.dataset.activeTab || '').trim().toLowerCase();
    const indexUrl = String(hubRoot.dataset.indexUrl || window.location.pathname);
    const frameModalMessageType = 'bis:frame-modal-overlay';
    const frameShellFullscreenMessageType = 'bis:frame-shell-fullscreen';
    const frameShellFullscreenStateType = 'bis:frame-shell-fullscreen-state';

    if (!(tabsWrap instanceof HTMLElement) || !(contentWrap instanceof HTMLElement)) {
        throw new Error('Ventas Hub mal configurado: faltan contenedores principales.');
    }

    const tabButtons = Array.from(tabsWrap.querySelectorAll('.ventas-hub-tab[data-tab]'));
    const knownTabs = tabButtons
        .map((button) => String(button.dataset.tab || '').trim().toLowerCase())
        .filter((tab) => tab !== '');
    const knownTabsSet = new Set(knownTabs);

    if (knownTabs.length === 0) {
        throw new Error('Ventas Hub mal configurado: no hay pestañas disponibles.');
    }

    const fallbackTab = knownTabsSet.has(activeTabFromDataset) ? activeTabFromDataset : knownTabs[0];

    const state = {
        activeTab: fallbackTab,
    };

    const notifyError = (message) => {
        const text = String(message || '').trim();
        if (text === '') return;
        if (window.BISAlerts?.toast) {
            window.BISAlerts.toast('error', text);
            return;
        }
        window.alert(text);
    };

    const normalizeTab = (value) => {
        const tab = String(value || '').trim().toLowerCase();
        return knownTabsSet.has(tab) ? tab : fallbackTab;
    };

    const buildIndexUrl = (tab) => {
        const url = new URL(indexUrl, window.location.origin);
        url.searchParams.set('tab', tab);
        return `${url.pathname}${url.search}`;
    };

    const getTabButton = (tab) => tabsWrap.querySelector(`.ventas-hub-tab[data-tab="${tab}"]`);
    const getTabPanel = (tab) => contentWrap.querySelector(`.ventas-hub-panel[data-tab-panel="${tab}"]`);

    const setTabVisualState = (tab) => {
        tabButtons.forEach((button) => {
            const isActive = String(button.dataset.tab || '').trim().toLowerCase() === tab;
            button.classList.toggle('is-active', isActive);
            button.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });
    };

    const showTabPanel = (tab) => {
        contentWrap.querySelectorAll('.ventas-hub-panel[data-tab-panel]').forEach((panel) => {
            const isActive = String(panel.dataset.tabPanel || '').trim().toLowerCase() === tab;
            panel.classList.toggle('d-none', !isActive);
            panel.setAttribute('aria-hidden', isActive ? 'false' : 'true');
        });
    };

    const showPanelLoader = (panel) => {
        if (!(panel instanceof HTMLElement)) return;
        panel.classList.add('is-loading');
        if (panel.querySelector('.ventas-hub-panel-loader')) return;
        const loader = document.createElement('div');
        loader.className = 'ventas-hub-panel-loader';
        loader.innerHTML = `
            <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
            <span>Cargando modulo...</span>
        `;
        panel.appendChild(loader);
    };

    const hidePanelLoader = (panel) => {
        if (!(panel instanceof HTMLElement)) return;
        panel.classList.remove('is-loading');
        panel.querySelector('.ventas-hub-panel-loader')?.remove();
    };

    const notifyParentFrameModalState = (open, modalOnly = false) => {
        if (window.parent === window) return;
        try {
            window.parent.postMessage({
                type: frameModalMessageType,
                open: Boolean(open),
                modalOnly: Boolean(modalOnly),
            }, window.location.origin);
        } catch {
            // Si el frame no permite mensajeria, mantenemos el overlay local.
        }
    };

    const getOpenFrameModal = () => contentWrap.querySelector('.js-ventas-hub-frame.is-frame-modal-host');
    const hasOpenFrameModal = () => getOpenFrameModal() instanceof HTMLIFrameElement;
    const isFrameModalOnly = (frame) => String(frame?.dataset?.frameModalOnly || '0') === '1';
    const resolveFrameBySource = (sourceWindow) => Array.from(contentWrap.querySelectorAll('.js-ventas-hub-frame'))
        .find((frame) => frame instanceof HTMLIFrameElement && frame.contentWindow === sourceWindow) || null;

    const syncParentFrameModalState = () => {
        const openFrame = getOpenFrameModal();
        const hasOpenModal = openFrame instanceof HTMLIFrameElement;
        document.body.classList.toggle('hub-frame-modal-open', hasOpenModal);
        notifyParentFrameModalState(hasOpenModal, hasOpenModal && isFrameModalOnly(openFrame));
    };

    const getFrameModalOverlayCount = (frame) => Math.max(0, Number(frame?.dataset?.frameModalOpenCount || '0') || 0);
    const isFrameManualFullscreen = (frame) => String(frame?.dataset?.frameManualFullscreen || '0') === '1';

    const postFrameFullscreenState = (frame, active) => {
        if (!(frame instanceof HTMLIFrameElement)) return;
        try {
            frame.contentWindow?.postMessage({
                type: frameShellFullscreenStateType,
                active: Boolean(active),
            }, window.location.origin);
        } catch {
            // Si el frame no permite mensajeria, el boton se resincroniza al siguiente click.
        }
    };

    const syncFrameOverlayState = (frame) => {
        if (!(frame instanceof HTMLIFrameElement)) return;

        const active = getFrameModalOverlayCount(frame) > 0 || isFrameManualFullscreen(frame);
        frame.classList.toggle('is-frame-modal-host', active);
        frame.closest('.ventas-hub-panel')?.classList.toggle('is-frame-modal-open', active);
        syncParentFrameModalState();
        if (active) {
            syncFrameModalViewport(frame);
        }
    };

    const setFrameModalOverlay = (frame, open, { absolute = false, modalOnly = false } = {}) => {
        if (!(frame instanceof HTMLIFrameElement)) return;
        const currentCount = getFrameModalOverlayCount(frame);
        const nextCount = absolute ? (open ? 1 : 0) : Math.max(0, currentCount + (open ? 1 : -1));
        frame.dataset.frameModalOpenCount = String(nextCount);
        if (nextCount > 0 && modalOnly) {
            frame.dataset.frameModalOnly = '1';
        } else if (nextCount === 0) {
            delete frame.dataset.frameModalOnly;
        }
        syncFrameOverlayState(frame);
    };

    const setFrameManualFullscreen = (frame, active) => {
        if (!(frame instanceof HTMLIFrameElement)) return;
        frame.dataset.frameManualFullscreen = active ? '1' : '0';
        if (active) {
            delete frame.dataset.frameModalOnly;
        }
        syncFrameOverlayState(frame);
        postFrameFullscreenState(frame, active);
    };

    const clearFrameOverlayState = (frame) => {
        if (!(frame instanceof HTMLIFrameElement)) return;
        const hadManualFullscreen = isFrameManualFullscreen(frame);
        frame.dataset.frameModalOpenCount = '0';
        frame.dataset.frameManualFullscreen = '0';
        delete frame.dataset.frameModalOnly;
        setFrameModalOnlyPresentation(frame, false);
        syncFrameOverlayState(frame);
        if (hadManualFullscreen) {
            postFrameFullscreenState(frame, false);
        }
    };

    const isModalOnlyPresentation = (modal) => modal instanceof HTMLElement
        && modal.matches('#ventasNotaCreateModal, .ventas-notas-modal, #ventasIgtfDetailModal, .ventas-igtf-modal');

    const setFrameModalOnlyPresentation = (frame, active) => {
        if (!(frame instanceof HTMLIFrameElement)) return;
        try {
            const frameDocument = frame.contentDocument;
            frameDocument?.documentElement?.classList.toggle('bis-frame-modal-only', Boolean(active));
            frameDocument?.body?.classList.toggle('bis-frame-modal-only', Boolean(active));
        } catch {
            // Si no se puede tocar el documento del frame, se mantiene el comportamiento normal.
        }
    };

    const isNativeExternalHref = (href) => /^(tel:|mailto:)/i.test(String(href || '').trim());

    const openNativeExternalHref = (href) => {
        const targetHref = String(href || '').trim();
        if (targetHref === '') return false;

        try {
            const topWindow = window.top && window.top !== window ? window.top : window;
            topWindow.location.href = targetHref;
            return true;
        } catch {
            // Continuamos con el siguiente fallback.
        }

        try {
            window.open(targetHref, '_top');
            return true;
        } catch {
            // Continuamos con el siguiente fallback.
        }

        try {
            window.location.href = targetHref;
            return true;
        } catch {
            return false;
        }
    };

    const setupFrameExternalLinkBridge = (frame) => {
        if (!(frame instanceof HTMLIFrameElement)) return;
        if (String(frame.dataset.externalLinkBridge || '0') === '1') return;
        frame.dataset.externalLinkBridge = '1';

        try {
            const frameDocument = frame.contentDocument;
            const frameWindow = frame.contentWindow;
            if (!frameDocument || !frameWindow) return;

            frameDocument.addEventListener('click', (event) => {
                const target = frameWindow.Element && event.target instanceof frameWindow.Element
                    ? event.target
                    : null;
                const link = target?.closest?.('a[href]');
                if (!(link instanceof frameWindow.HTMLAnchorElement)) return;

                const rawHref = String(link.getAttribute('href') || link.href || '').trim();
                if (!isNativeExternalHref(rawHref)) return;

                event.preventDefault();
                event.stopPropagation();
                openNativeExternalHref(link.href || rawHref);
            }, true);
        } catch {
            // Si cambia el origen del frame, no bloqueamos la carga del hub.
        }
    };

    const canScrollVertically = (node, deltaY) => {
        if (!(node instanceof Element)) return false;
        const view = node.ownerDocument?.defaultView || window;
        const overflowY = view.getComputedStyle(node).overflowY;
        if (!['auto', 'scroll', 'overlay'].includes(overflowY)) return false;
        const maxScroll = node.scrollHeight - node.clientHeight;
        if (maxScroll <= 1) return false;
        if (deltaY < 0) return node.scrollTop > 0;
        return node.scrollTop < maxScroll - 1;
    };

    const findScrollableAncestor = (target, stopNode, deltaY) => {
        let node = target instanceof Element ? target : null;
        while (node && node !== stopNode) {
            if (canScrollVertically(node, deltaY)) {
                return node;
            }
            node = node.parentElement;
        }
        return null;
    };

    const parentScrollContainer = () => (
        document.querySelector('.app-content')
        || document.scrollingElement
        || document.documentElement
    );

    const setupFrameWheelBridge = (frame) => {
        if (!(frame instanceof HTMLIFrameElement)) return;
        try {
            const frameDocument = frame.contentDocument;
            if (!frameDocument?.documentElement || frameDocument.documentElement.dataset.ventasHubWheelBridge === '1') {
                return;
            }

            frameDocument.documentElement.dataset.ventasHubWheelBridge = '1';
            frameDocument.addEventListener('wheel', (event) => {
                if (Math.abs(Number(event.deltaY || 0)) <= Math.abs(Number(event.deltaX || 0))) return;

                const deltaY = Number(event.deltaY || 0);
                const frameWindow = frame.contentWindow;
                const target = frameWindow?.Element && event.target instanceof frameWindow.Element ? event.target : null;
                const rootScroller = frameDocument.querySelector('.app-content-embed')
                    || frameDocument.scrollingElement
                    || frameDocument.documentElement;
                const nestedScroller = findScrollableAncestor(target, rootScroller, deltaY);
                if (nestedScroller instanceof Element) return;
                if (canScrollVertically(rootScroller, deltaY)) return;

                const parentScroller = parentScrollContainer();
                if (!canScrollVertically(parentScroller, deltaY)) return;

                event.preventDefault();
                parentScroller.scrollBy({ top: deltaY, left: 0, behavior: 'auto' });
            }, { passive: false });
        } catch {
            // El puente solo aplica a iframes same-origin; si no se puede acceder, el scroll nativo queda intacto.
        }
    };

    const shouldPromoteFrameForModal = (frame, modal) => {
        if (!(frame instanceof HTMLIFrameElement)) return true;
        try {
            const frameDocument = frame.contentDocument;
            if (!frameDocument) return true;
            if (isModalOnlyPresentation(modal)) {
                return true;
            }
            if (modal instanceof HTMLElement && modal.closest('[data-bis-frame-overlay="contained"]')) {
                return false;
            }

            const containedRoot = frameDocument.querySelector('[data-bis-frame-modal-mode="contained"]');
            return !(containedRoot instanceof HTMLElement);
        } catch {
            return true;
        }
    };

    const syncFrameModalViewport = (frame) => {
        if (!(frame instanceof HTMLIFrameElement)) return;
        try {
            const frameDocument = frame.contentDocument;
            if (!frameDocument?.documentElement) return;

            const rect = frame.getBoundingClientRect();
            const viewportHeight = window.innerHeight || document.documentElement.clientHeight || rect.height || 0;
            const frameHeight = rect.height || frame.clientHeight || viewportHeight;
            const shiftY = Math.round((viewportHeight - (rect.top * 2) - frameHeight) / 2);

            frameDocument.documentElement.style.setProperty('--ventas-hub-modal-shift-y', `${shiftY}px`);
        } catch {
            // Si el navegador bloquea el acceso al frame, se mantiene el centrado nativo.
        }
    };

    const setupFrameModalViewportSync = (frame) => {
        if (!(frame instanceof HTMLIFrameElement)) return;
        syncFrameModalViewport(frame);
        if (String(frame.dataset.modalViewportSync || '0') === '1') return;
        frame.dataset.modalViewportSync = '1';

        try {
            const frameDocument = frame.contentDocument;
            frameDocument?.addEventListener('show.bs.modal', (event) => {
                const modal = event.target instanceof HTMLElement ? event.target : null;
                const promoted = shouldPromoteFrameForModal(frame, modal);
                const modalOnly = promoted && isModalOnlyPresentation(modal);
                if (modal instanceof HTMLElement) {
                    modal.dataset.bisFrameOverlayPromoted = promoted ? '1' : '0';
                    modal.dataset.bisFrameModalOnly = modalOnly ? '1' : '0';
                }
                if (!promoted) {
                    setFrameModalOverlay(frame, false, { absolute: true });
                    syncFrameModalViewport(frame);
                    return;
                }
                setFrameModalOnlyPresentation(frame, modalOnly);
                setFrameModalOverlay(frame, true, { modalOnly });
                syncFrameModalViewport(frame);
            }, true);
            frameDocument?.addEventListener('shown.bs.modal', () => syncFrameModalViewport(frame), true);
            frameDocument?.addEventListener('hidden.bs.modal', (event) => {
                const modal = event.target instanceof HTMLElement ? event.target : null;
                const promoted = modal instanceof HTMLElement
                    ? String(modal.dataset.bisFrameOverlayPromoted || '0') === '1'
                    : true;
                const modalOnly = modal instanceof HTMLElement
                    ? String(modal.dataset.bisFrameModalOnly || '0') === '1'
                    : false;
                if (modal instanceof HTMLElement) {
                    delete modal.dataset.bisFrameOverlayPromoted;
                    delete modal.dataset.bisFrameModalOnly;
                }
                if (!promoted) return;
                if (modalOnly) {
                    setFrameModalOnlyPresentation(frame, false);
                }
                setFrameModalOverlay(frame, false);
            }, true);
        } catch {
            // El frame es same-origin en este hub; si cambia, no bloqueamos la carga.
        }
    };

    const syncActiveFramesModalViewport = () => {
        contentWrap.querySelectorAll('.js-ventas-hub-frame').forEach((frame) => {
            if (frame instanceof HTMLIFrameElement) {
                syncFrameModalViewport(frame);
            }
        });
    };

    const ensureTabFrame = (tab) => new Promise((resolve, reject) => {
        const panel = getTabPanel(tab);
        if (!(panel instanceof HTMLElement)) {
            reject(new Error('No se encontro el panel de la pestaña seleccionada.'));
            return;
        }

        const existingFrame = panel.querySelector('.js-ventas-hub-frame');
        if (existingFrame instanceof HTMLIFrameElement) {
            setupFrameModalViewportSync(existingFrame);
            setupFrameWheelBridge(existingFrame);
            resolve(existingFrame);
            return;
        }

        const trigger = getTabButton(tab);
        const frameUrl = String(trigger?.dataset.tabUrl || '').trim();
        if (frameUrl === '' || frameUrl === '#') {
            reject(new Error('No se encontro la URL embebida para la pestaña seleccionada.'));
            return;
        }

        showPanelLoader(panel);

        const frame = document.createElement('iframe');
        frame.className = 'ventas-hub-frame js-ventas-hub-frame';
        frame.setAttribute('data-tab-frame', tab);
        frame.setAttribute('title', String(trigger?.getAttribute('aria-label') || tab));
        frame.setAttribute('loading', 'lazy');
        frame.setAttribute('referrerpolicy', 'same-origin');

        const cleanListeners = () => {
            frame.removeEventListener('load', onLoad);
            frame.removeEventListener('error', onError);
        };

        const onLoad = () => {
            cleanListeners();
            clearFrameOverlayState(frame);
            hidePanelLoader(panel);
            setupFrameModalViewportSync(frame);
            setupFrameWheelBridge(frame);
            setupFrameExternalLinkBridge(frame);
            resolve(frame);
        };

        const onError = () => {
            cleanListeners();
            frame.remove();
            hidePanelLoader(panel);
            reject(new Error('No se pudo cargar el módulo seleccionado.'));
        };

        frame.addEventListener('load', onLoad, { once: true });
        frame.addEventListener('error', onError, { once: true });
        frame.src = frameUrl;
        panel.appendChild(frame);
    });

    const activateTab = async (nextTab, options = {}) => {
        const tab = normalizeTab(nextTab);
        if (!tab || (tab === state.activeTab && !options.force)) {
            return;
        }

        contentWrap.querySelectorAll('.js-ventas-hub-frame').forEach((frame) => {
            if (!(frame instanceof HTMLIFrameElement)) return;
            const frameTab = String(frame.dataset.tabFrame || '').trim().toLowerCase();
            if (frameTab === tab) return;
            clearFrameOverlayState(frame);
        });

        setTabVisualState(tab);
        showTabPanel(tab);

        try {
            await ensureTabFrame(tab);
        } catch (error) {
            const message = error instanceof Error ? error.message : 'No se pudo abrir la pestaña.';
            notifyError(message);
            setTabVisualState(state.activeTab);
            showTabPanel(state.activeTab);
            return;
        }

        state.activeTab = tab;

        if (options.pushState !== false) {
            window.history.pushState({ ventasTab: tab }, '', buildIndexUrl(tab));
        }
    };

    const bootInitialPanel = async () => {
        setTabVisualState(state.activeTab);
        showTabPanel(state.activeTab);
        try {
            await ensureTabFrame(state.activeTab);
        } catch (error) {
            const message = error instanceof Error ? error.message : 'No se pudo abrir la pestaña inicial.';
            notifyError(message);
        }
    };

    tabsWrap.addEventListener('click', (event) => {
        const trigger = event.target instanceof Element
            ? event.target.closest('.ventas-hub-tab[data-tab]')
            : null;
        if (!(trigger instanceof HTMLElement)) {
            return;
        }

        event.preventDefault();
        const tab = String(trigger.dataset.tab || '').trim().toLowerCase();
        if (tab === '') return;

        activateTab(tab).catch(() => {});
    });

    tabsWrap.addEventListener('wheel', (event) => {
        if (Math.abs(event.deltaY) <= Math.abs(event.deltaX)) return;
        event.preventDefault();
        tabsWrap.scrollLeft += event.deltaY;
    }, { passive: false });

    window.addEventListener('resize', syncActiveFramesModalViewport);
    window.addEventListener('scroll', syncActiveFramesModalViewport, { passive: true });
    window.addEventListener('message', (event) => {
        if (event.origin !== window.location.origin) return;
        const data = event.data && typeof event.data === 'object' ? event.data : null;
        if (!data) return;

        const sourceFrame = resolveFrameBySource(event.source);
        if (!(sourceFrame instanceof HTMLIFrameElement)) return;

        if (data.type === frameModalMessageType) {
            setFrameModalOverlay(sourceFrame, Boolean(data.open), { absolute: true });
            return;
        }

        if (data.type === frameShellFullscreenMessageType) {
            setFrameManualFullscreen(sourceFrame, Boolean(data.active));
        }
    });

        bootInitialPanel().catch(() => {});
    }
};

initVentasHub(document);
window.addEventListener('bis:app-content-mounted', (event) => {
    const scope = event?.detail?.root instanceof HTMLElement ? event.detail.root : document;
    initVentasHub(scope);
});
