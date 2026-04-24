const initModuleHub = (scope = document) => {
const hubRoots = Array.from(scope.querySelectorAll('[data-module-hub="1"]'));

hubRoots.forEach((hubRoot) => {
    if (!(hubRoot instanceof HTMLElement)) return;

    const tabsWrap = hubRoot.querySelector('.js-module-hub-tabs');
    const contentWrap = hubRoot.querySelector('.js-module-hub-content');
    const activeTabFromDataset = String(hubRoot.dataset.activeTab || '').trim().toLowerCase();
    const indexUrl = String(hubRoot.dataset.indexUrl || window.location.pathname);
    const frameModalMessageType = 'bis:frame-modal-overlay';
    const frameShellFullscreenMessageType = 'bis:frame-shell-fullscreen';
    const frameShellFullscreenStateType = 'bis:frame-shell-fullscreen-state';
    const shouldAutoHeightFrames = false;
    const frameAutoHeightRafs = new WeakMap();
    const frameAutoHeightObservers = new WeakMap();

    if (!(tabsWrap instanceof HTMLElement) || !(contentWrap instanceof HTMLElement)) {
        return;
    }

    const tabButtons = Array.from(tabsWrap.querySelectorAll('.js-module-hub-tab[data-tab]'));
    const knownTabs = tabButtons
        .map((button) => String(button.dataset.tab || '').trim().toLowerCase())
        .filter((tab) => tab !== '');
    const knownTabsSet = new Set(knownTabs);

    if (knownTabs.length === 0) {
        return;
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

    const getTabButton = (tab) => tabsWrap.querySelector(`.js-module-hub-tab[data-tab="${tab}"]`);
    const getTabPanel = (tab) => contentWrap.querySelector(`.js-module-hub-panel[data-tab-panel="${tab}"]`);

    const setTabVisualState = (tab) => {
        tabButtons.forEach((button) => {
            const isActive = String(button.dataset.tab || '').trim().toLowerCase() === tab;
            button.classList.toggle('is-active', isActive);
            button.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });
    };

    const showTabPanel = (tab) => {
        contentWrap.querySelectorAll('.js-module-hub-panel[data-tab-panel]').forEach((panel) => {
            const isActive = String(panel.dataset.tabPanel || '').trim().toLowerCase() === tab;
            panel.classList.toggle('d-none', !isActive);
            panel.setAttribute('aria-hidden', isActive ? 'false' : 'true');
        });
    };

    const showPanelLoader = (panel) => {
        if (!(panel instanceof HTMLElement)) return;
        panel.classList.add('is-loading');
        if (panel.querySelector('.module-hub-panel-loader')) return;
        const loader = document.createElement('div');
        loader.className = 'module-hub-panel-loader';
        loader.innerHTML = `
            <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
            <span>Cargando modulo...</span>
        `;
        panel.appendChild(loader);
    };

    const hidePanelLoader = (panel) => {
        if (!(panel instanceof HTMLElement)) return;
        panel.classList.remove('is-loading');
        panel.querySelector('.module-hub-panel-loader')?.remove();
    };

    const hasOpenFrameModal = () => contentWrap.querySelector('.js-module-hub-frame.is-frame-modal-host') instanceof HTMLIFrameElement;

    const syncFrameModalState = () => {
        document.body.classList.toggle('hub-frame-modal-open', hasOpenFrameModal());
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
        frame.closest('.js-module-hub-panel')?.classList.toggle('is-frame-modal-open', active);
        syncFrameModalState();
        if (!active) {
            scheduleFrameAutoHeight(frame);
        }
    };

    const setFrameModalOverlay = (frame, open, { absolute = false, modalOnly = false, applyDocumentMode = false } = {}) => {
        if (!(frame instanceof HTMLIFrameElement)) return;
        const currentCount = getFrameModalOverlayCount(frame);
        const nextCount = absolute ? (open ? 1 : 0) : Math.max(0, currentCount + (open ? 1 : -1));
        frame.dataset.frameModalOpenCount = String(nextCount);
        if (nextCount > 0 && modalOnly) {
            frame.dataset.frameModalOnly = '1';
        } else if (nextCount === 0) {
            delete frame.dataset.frameModalOnly;
        }

        const active = nextCount > 0;
        if (applyDocumentMode) {
            setFrameModalOnlyPresentation(frame, active && modalOnly);
        }
        syncFrameOverlayState(frame);
    };

    const setFrameManualFullscreen = (frame, active) => {
        if (!(frame instanceof HTMLIFrameElement)) return;
        frame.dataset.frameManualFullscreen = active ? '1' : '0';
        if (active) {
            delete frame.dataset.frameModalOnly;
        }
        setFrameModalOnlyPresentation(frame, false);
        syncFrameOverlayState(frame);
        postFrameFullscreenState(frame, active);
    };

    const resetFrameModalOverlay = (frame) => {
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
        && modal.matches(
            '#ventasNotaCreateModal, .ventas-notas-modal, #ventasIgtfDetailModal, .ventas-igtf-modal, #productoModal, #productoEtiquetasModal, #productoScannerModal, #productoVistaModal, #productoWhatsappModal, #componenteModal, #componentesDetalleModal, #componenteScannerModal, #stockModal, #stockScannerModal, #movimientoModal, #movimientoDetalleModal, #movScannerModal, #transferenciaModal, #transferScannerModal, #proveedorModal, #proveedorProductosModal, #proveedorScannerModal, #etiquetasScannerModal, #securityUserModal, #securityUserDetailModal, #securityUserScannerModal, #securityRoleDetailModal, #securityRoleScannerModal, #securityAuditDetailModal, #securityAuditScannerModal, #securityAttemptDetailModal, #securityAttemptScannerModal, #equipoNameModal, #equipoDetailModal, #equiposLiveModal, #equipoScannerModal'
        );

    const setFrameModalOnlyPresentation = (frame, active) => {
        if (!(frame instanceof HTMLIFrameElement)) return;
        try {
            const frameDocument = frame.contentDocument;
            frameDocument?.documentElement?.classList.toggle('bis-frame-modal-only', Boolean(active));
            frameDocument?.body?.classList.toggle('bis-frame-modal-only', Boolean(active));
        } catch {
            // Si no se puede tocar el documento del frame, se mantiene el overlay normal.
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

    const cancelScheduledFrameAutoHeight = (frame) => {
        if (!(frame instanceof HTMLIFrameElement)) return;
        const rafId = frameAutoHeightRafs.get(frame);
        if (typeof rafId === 'number' && rafId > 0) {
            window.cancelAnimationFrame(rafId);
        }
        frameAutoHeightRafs.delete(frame);
    };

    const measureFrameNodeHeight = (node, frameWindow) => {
        if (!(node instanceof frameWindow.HTMLElement)) return 0;
        return Math.max(
            Math.ceil(node.scrollHeight || 0),
            Math.ceil(node.offsetHeight || 0),
            Math.ceil(node.clientHeight || 0),
            Math.ceil(node.getBoundingClientRect?.().height || 0),
        );
    };

    const syncFrameAutoHeight = (frame) => {
        if (!shouldAutoHeightFrames || !(frame instanceof HTMLIFrameElement)) return;
        if (frame.classList.contains('is-frame-modal-host') || isFrameManualFullscreen(frame)) return;

        try {
            const frameDocument = frame.contentDocument;
            const frameWindow = frame.contentWindow;
            if (!frameDocument?.documentElement || !frameDocument.body || !frameWindow) return;

            const contentRoot = frameDocument.querySelector('.app-content-embed.inventario-hub-embed-content');
            const shell = frameDocument.querySelector('.inventario-hub-frame-shell');
            const embeddedLayout = frameDocument.querySelector('.app-content-embed.inventario-hub-embed-content .products-layout[data-is-embed="1"]');
            const measuredNodes = [embeddedLayout, shell, contentRoot]
                .filter((node) => node instanceof frameWindow.HTMLElement);

            const nextHeight = measuredNodes.length > 0
                ? Math.max(...measuredNodes.map((node) => measureFrameNodeHeight(node, frameWindow)))
                : Math.max(
                    measureFrameNodeHeight(frameDocument.body, frameWindow),
                    measureFrameNodeHeight(frameDocument.documentElement, frameWindow),
                );

            if (nextHeight <= 0) return;

            const panel = frame.closest('.js-module-hub-panel');
            frame.style.height = `${nextHeight}px`;
            frame.style.minHeight = `${nextHeight}px`;
            if (panel instanceof HTMLElement) {
                panel.style.height = `${nextHeight}px`;
                panel.style.minHeight = `${nextHeight}px`;
            }
        } catch {
            // Si cambia el origen o falla la medicion, mantenemos la altura base del frame.
        }
    };

    const scheduleFrameAutoHeight = (frame) => {
        if (!shouldAutoHeightFrames || !(frame instanceof HTMLIFrameElement)) return;
        cancelScheduledFrameAutoHeight(frame);
        const rafId = window.requestAnimationFrame(() => {
            frameAutoHeightRafs.delete(frame);
            syncFrameAutoHeight(frame);
        });
        frameAutoHeightRafs.set(frame, rafId);
    };

    const setupFrameAutoHeight = (frame) => {
        if (!shouldAutoHeightFrames || !(frame instanceof HTMLIFrameElement)) return;
        if (String(frame.dataset.autoHeightSync || '0') === '1') {
            scheduleFrameAutoHeight(frame);
            return;
        }

        frame.dataset.autoHeightSync = '1';

        try {
            const frameDocument = frame.contentDocument;
            const frameWindow = frame.contentWindow;
            if (!frameDocument?.documentElement || !frameDocument.body || !frameWindow) return;

            const schedule = () => scheduleFrameAutoHeight(frame);
            const contentRoot = frameDocument.querySelector('.app-content-embed.inventario-hub-embed-content');
            const shell = frameDocument.querySelector('.inventario-hub-frame-shell');
            const embeddedLayout = frameDocument.querySelector('.app-content-embed.inventario-hub-embed-content .products-layout[data-is-embed="1"]');

            frameDocument.addEventListener('input', schedule, true);
            frameDocument.addEventListener('change', schedule, true);
            frameDocument.addEventListener('click', schedule, true);
            frameDocument.addEventListener('transitionend', schedule, true);
            frameDocument.addEventListener('animationend', schedule, true);
            frameWindow.addEventListener('resize', schedule);

            const observers = {};
            if (typeof frameWindow.ResizeObserver === 'function') {
                const resizeObserver = new frameWindow.ResizeObserver(schedule);
                [contentRoot, shell, embeddedLayout, frameDocument.body, frameDocument.documentElement]
                    .filter(Boolean)
                    .forEach((node) => resizeObserver.observe(node));
                observers.resizeObserver = resizeObserver;
            }

            if (typeof frameWindow.MutationObserver === 'function') {
                const mutationObserver = new frameWindow.MutationObserver(schedule);
                mutationObserver.observe(frameDocument.body, {
                    childList: true,
                    subtree: true,
                    attributes: true,
                    characterData: true,
                });
                observers.mutationObserver = mutationObserver;
            }

            frameAutoHeightObservers.set(frame, observers);

            frameDocument.querySelectorAll('img').forEach((image) => {
                image.addEventListener('load', schedule, { once: true });
                image.addEventListener('error', schedule, { once: true });
            });

            frameDocument.fonts?.ready?.then(schedule).catch(() => {});
            schedule();
            [120, 320, 700, 1200].forEach((delay) => {
                window.setTimeout(schedule, delay);
            });
        } catch {
            // Si no se puede observar el documento del frame, conservamos la altura por CSS.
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
            if (!frameDocument?.documentElement || frameDocument.documentElement.dataset.moduleHubWheelBridge === '1') {
                return;
            }

            frameDocument.documentElement.dataset.moduleHubWheelBridge = '1';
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

    const setupFrameTouchBridge = (frame) => {
        if (!(frame instanceof HTMLIFrameElement)) return;
        try {
            const frameDocument = frame.contentDocument;
            const frameWindow = frame.contentWindow;
            if (!frameDocument?.documentElement || !frameWindow) return;
            if (frameDocument.documentElement.dataset.moduleHubTouchBridge === '1') {
                return;
            }

            frameDocument.documentElement.dataset.moduleHubTouchBridge = '1';

            let lastTouchX = 0;
            let lastTouchY = 0;
            let hasActiveTouch = false;

            const resetTouchState = () => {
                hasActiveTouch = false;
                lastTouchX = 0;
                lastTouchY = 0;
            };

            frameDocument.addEventListener('touchstart', (event) => {
                const touch = event.touches?.[0];
                if (!touch) {
                    resetTouchState();
                    return;
                }

                lastTouchX = Number(touch.clientX || 0);
                lastTouchY = Number(touch.clientY || 0);
                hasActiveTouch = true;
            }, { passive: true, capture: true });

            frameDocument.addEventListener('touchmove', (event) => {
                if (!hasActiveTouch) return;

                const touch = event.touches?.[0];
                if (!touch) {
                    resetTouchState();
                    return;
                }

                const nextTouchX = Number(touch.clientX || 0);
                const nextTouchY = Number(touch.clientY || 0);
                const deltaX = lastTouchX - nextTouchX;
                const deltaY = lastTouchY - nextTouchY;

                lastTouchX = nextTouchX;
                lastTouchY = nextTouchY;

                if (Math.abs(deltaY) <= Math.abs(deltaX) || Math.abs(deltaY) < 0.5) return;

                const target = event.target instanceof frameWindow.Element ? event.target : null;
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
            }, { passive: false, capture: true });

            frameDocument.addEventListener('touchend', resetTouchState, { passive: true, capture: true });
            frameDocument.addEventListener('touchcancel', resetTouchState, { passive: true, capture: true });
        } catch {
            // El puente tactil solo aplica a iframes same-origin; si no se puede acceder, el gesto nativo queda intacto.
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

    const setupFrameModalOverlay = (frame) => {
        if (!(frame instanceof HTMLIFrameElement)) return;
        if (String(frame.dataset.modalOverlaySync || '0') === '1') return;
        frame.dataset.modalOverlaySync = '1';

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
                    return;
                }
                setFrameModalOverlay(frame, true, { modalOnly, applyDocumentMode: true });
            }, true);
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
                setFrameModalOverlay(frame, false, { modalOnly, applyDocumentMode: true });
            }, true);
        } catch {
            // El frame es same-origin en este hub; si cambia, no bloqueamos la carga.
        }
    };

    const ensureTabFrame = (tab) => new Promise((resolve, reject) => {
        const panel = getTabPanel(tab);
        if (!(panel instanceof HTMLElement)) {
            reject(new Error('No se encontro el panel de la pestana seleccionada.'));
            return;
        }

        const existingFrame = panel.querySelector('.js-module-hub-frame');
        if (existingFrame instanceof HTMLIFrameElement) {
            setupFrameModalOverlay(existingFrame);
            setupFrameWheelBridge(existingFrame);
            setupFrameTouchBridge(existingFrame);
            setupFrameExternalLinkBridge(existingFrame);
            setupFrameAutoHeight(existingFrame);
            resolve(existingFrame);
            return;
        }

        const trigger = getTabButton(tab);
        const frameUrl = String(trigger?.dataset.tabUrl || '').trim();
        if (frameUrl === '' || frameUrl === '#') {
            reject(new Error('No se encontro la URL embebida para la pestana seleccionada.'));
            return;
        }

        showPanelLoader(panel);

        const frame = document.createElement('iframe');
        frame.className = 'module-hub-frame js-module-hub-frame';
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
            resetFrameModalOverlay(frame);
            hidePanelLoader(panel);
            setupFrameModalOverlay(frame);
            setupFrameWheelBridge(frame);
            setupFrameTouchBridge(frame);
            setupFrameExternalLinkBridge(frame);
            setupFrameAutoHeight(frame);
            resolve(frame);
        };

        const onError = () => {
            cleanListeners();
            frame.remove();
            hidePanelLoader(panel);
            reject(new Error('No se pudo cargar el modulo seleccionado.'));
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

        setTabVisualState(tab);
        showTabPanel(tab);

        try {
            await ensureTabFrame(tab);
        } catch (error) {
            const message = error instanceof Error ? error.message : 'No se pudo abrir la pestana.';
            notifyError(message);
            setTabVisualState(state.activeTab);
            showTabPanel(state.activeTab);
            return;
        }

        state.activeTab = tab;

        if (options.pushState !== false) {
            window.history.pushState({ moduleTab: tab }, '', buildIndexUrl(tab));
        }
    };

    const bootInitialPanel = async () => {
        setTabVisualState(state.activeTab);
        showTabPanel(state.activeTab);
        try {
            await ensureTabFrame(state.activeTab);
        } catch (error) {
            const message = error instanceof Error ? error.message : 'No se pudo abrir la pestana inicial.';
            notifyError(message);
        }
    };

    tabsWrap.addEventListener('click', (event) => {
        const trigger = event.target instanceof Element
            ? event.target.closest('.js-module-hub-tab[data-tab]')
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

    window.addEventListener('resize', () => {
        if (!shouldAutoHeightFrames) return;
        contentWrap.querySelectorAll('.js-module-hub-frame').forEach((frame) => {
            if (frame instanceof HTMLIFrameElement) {
                scheduleFrameAutoHeight(frame);
            }
        });
    });

    window.addEventListener('message', (event) => {
        if (event.origin !== window.location.origin) return;
        const data = event.data && typeof event.data === 'object' ? event.data : null;
        if (!data) return;

        const sourceFrame = Array.from(contentWrap.querySelectorAll('.js-module-hub-frame'))
            .find((frame) => frame instanceof HTMLIFrameElement && frame.contentWindow === event.source);
        if (!(sourceFrame instanceof HTMLIFrameElement)) return;

        if (data.type === frameModalMessageType) {
            setFrameModalOverlay(sourceFrame, Boolean(data.open), {
                absolute: true,
                modalOnly: Boolean(data.modalOnly),
                applyDocumentMode: false,
            });
            return;
        }

        if (data.type === frameShellFullscreenMessageType) {
            setFrameManualFullscreen(sourceFrame, Boolean(data.active));
        }
    });

    bootInitialPanel().catch(() => {});
});
};

initModuleHub(document);
window.addEventListener('bis:app-content-mounted', (event) => {
    const scope = event?.detail?.root instanceof HTMLElement ? event.detail.root : document;
    initModuleHub(scope);
});
