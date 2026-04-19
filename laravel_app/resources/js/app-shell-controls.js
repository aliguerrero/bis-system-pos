const body = document.body;

if (body instanceof HTMLBodyElement && body.classList.contains('app-body')) {
    const isPosPanel = document.getElementById('ventas-pos-app') instanceof HTMLElement;
    if (!isPosPanel) {
        const darkStorageKey = 'bis_pos_theme_dark_v1';
        const mobileKeyboardModeStorageKey = 'bis_pos_mobile_keyboard_mode_v1';
        const virtualKeyboardLayoutStorageKey = 'bis_pos_virtual_keyboard_layout_v1';
        const shellFullscreenStorageKey = 'bis_app_shell_fullscreen_v1';
        const sidebarCompactStorageKey = 'bis_app_sidebar_compact_v1';

        const ui = {
            darkButtons: Array.from(document.querySelectorAll('.js-app-toggle-dark-mode')),
            sidebarCompactToggle: document.querySelector('.js-app-toggle-sidebar-compact'),
            fullscreenToggle: document.querySelector('.js-app-toggle-fullscreen'),
            appKeyboardToggle: document.querySelector('.js-app-toggle-app-keyboard'),
            hardRefreshButtons: Array.from(document.querySelectorAll('.js-app-hard-refresh')),
            headerDeviceMenus: Array.from(document.querySelectorAll('.js-header-device-menu')),
            headerUserMenus: Array.from(document.querySelectorAll('.js-header-user-menu')),
            virtualKeyboard: document.querySelector('.js-app-shell-virtual-keyboard'),
            virtualKeyboardHead: document.querySelector('.js-app-shell-vk-drag-handle'),
            virtualKeyboardBody: document.querySelector('.js-app-shell-vk-body'),
            virtualKeyboardHide: document.querySelector('.js-app-shell-vk-hide'),
            virtualKeyboardExpand: document.querySelector('.js-app-shell-vk-expand'),
            virtualKeyboardSizeDown: document.querySelector('.js-app-shell-vk-size-down'),
            virtualKeyboardSizeUp: document.querySelector('.js-app-shell-vk-size-up'),
            virtualKeyboardReset: document.querySelector('.js-app-shell-vk-reset'),
            virtualKeyboardStatus: document.querySelector('.js-app-shell-vk-status'),
        };
        const hostsVirtualKeyboard = ui.virtualKeyboard instanceof HTMLElement;

        const getNodeWindow = (node) => node?.ownerDocument?.defaultView || window;
        const isDomElement = (node) => Boolean(node && node.nodeType === 1 && typeof node.closest === 'function');
        const isHtmlElement = (node) => {
            const view = getNodeWindow(node);
            return Boolean(view?.HTMLElement && node instanceof view.HTMLElement);
        };
        const isInputElement = (node) => {
            const view = getNodeWindow(node);
            return Boolean(view?.HTMLInputElement && node instanceof view.HTMLInputElement);
        };
        const isTextAreaElement = (node) => {
            const view = getNodeWindow(node);
            return Boolean(view?.HTMLTextAreaElement && node instanceof view.HTMLTextAreaElement);
        };
        const isButtonElement = (node) => {
            const view = getNodeWindow(node);
            return Boolean(view?.HTMLButtonElement && node instanceof view.HTMLButtonElement);
        };
        const isSelectElement = (node) => {
            const view = getNodeWindow(node);
            return Boolean(view?.HTMLSelectElement && node instanceof view.HTMLSelectElement);
        };
        const isIframeElement = (node) => {
            const view = getNodeWindow(node);
            return Boolean(view?.HTMLIFrameElement && node instanceof view.HTMLIFrameElement);
        };
        const isTextControlElement = (node) => isInputElement(node) || isTextAreaElement(node);
        const getOwnerDocument = (node) => node?.ownerDocument || document;
        const documentHostsOwnVirtualKeyboard = (targetDocument) => {
            if (!targetDocument || targetDocument.nodeType !== 9) return false;
            try {
                const targetWindow = targetDocument.defaultView;
                if (!targetWindow?.HTMLElement) return false;
                return targetDocument.querySelector('.js-app-shell-virtual-keyboard') instanceof targetWindow.HTMLElement;
            } catch {
                return false;
            }
        };
        const createDomEventForField = (field, type, options = {}) => {
            const view = getNodeWindow(field);
            return new (view?.Event || Event)(type, options);
        };
        const createKeyboardEventForField = (field, type, options = {}) => {
            const view = getNodeWindow(field);
            return new (view?.KeyboardEvent || KeyboardEvent)(type, options);
        };

        const state = {
            darkMode: false,
            sidebarCompact: false,
            shellFullscreen: false,
            mobileKeyboard: {
                mode: 'app',
                visible: false,
                layout: 'text',
                shift: false,
                capsLock: false,
                shiftTapAt: 0,
                symbols: false,
                activeField: null,
                pointerActivated: 0,
                frame: {
                    bucket: 'phone',
                    x: null,
                    y: null,
                    scale: 1,
                    expanded: false,
                },
            },
        };

        const readStorage = (key, fallback = '') => {
            try {
                return window.localStorage.getItem(key) ?? fallback;
            } catch {
                return fallback;
            }
        };

        const writeStorage = (key, value) => {
            try {
                window.localStorage.setItem(key, value);
            } catch {
                // Ignore storage failures.
            }
        };

        const headerMenuAutoHideDelay = 3200;
        const headerMenuAutoHideTimers = new WeakMap();

        const clearHeaderMenuAutoHide = (menu) => {
            if (!(menu instanceof HTMLElement)) return;
            const timerId = headerMenuAutoHideTimers.get(menu);
            if (timerId) {
                window.clearTimeout(timerId);
                headerMenuAutoHideTimers.delete(menu);
            }
        };

        const scheduleHeaderMenuAutoHide = (menu, onHide) => {
            if (!(menu instanceof HTMLElement) || typeof onHide !== 'function') return;
            clearHeaderMenuAutoHide(menu);
            const timerId = window.setTimeout(() => {
                onHide();
                headerMenuAutoHideTimers.delete(menu);
            }, headerMenuAutoHideDelay);
            headerMenuAutoHideTimers.set(menu, timerId);
        };

        const collapseHeaderDeviceMenus = (except = null) => {
            ui.headerDeviceMenus.forEach((menu) => {
                if (!(menu instanceof HTMLElement) || menu === except) return;
                clearHeaderMenuAutoHide(menu);
                menu.classList.remove('is-open');
                const trigger = menu.querySelector('.js-header-device-trigger');
                const popover = menu.querySelector('.js-header-device-popover');
                if (trigger instanceof HTMLButtonElement) {
                    trigger.setAttribute('aria-expanded', 'false');
                }
                if (popover instanceof HTMLElement) {
                    popover.hidden = true;
                }
            });
        };

        const syncHeaderDeviceMenu = (menu, expanded) => {
            if (!(menu instanceof HTMLElement)) return;
            clearHeaderMenuAutoHide(menu);
            menu.classList.toggle('is-open', expanded);
            const trigger = menu.querySelector('.js-header-device-trigger');
            const popover = menu.querySelector('.js-header-device-popover');
            if (trigger instanceof HTMLButtonElement) {
                trigger.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            }
            if (popover instanceof HTMLElement) {
                popover.hidden = !expanded;
            }
            if (expanded) {
                scheduleHeaderMenuAutoHide(menu, () => syncHeaderDeviceMenu(menu, false));
            }
        };

        const collapseHeaderUserMenus = (except = null) => {
            ui.headerUserMenus.forEach((menu) => {
                if (!(menu instanceof HTMLElement) || menu === except) return;
                clearHeaderMenuAutoHide(menu);
                menu.classList.remove('is-open');
                const trigger = menu.querySelector('.js-header-user-trigger');
                const popover = menu.querySelector('.js-header-user-popover');
                if (trigger instanceof HTMLButtonElement) {
                    trigger.setAttribute('aria-expanded', 'false');
                }
                if (popover instanceof HTMLElement) {
                    popover.hidden = true;
                }
            });
        };

        const syncHeaderUserMenu = (menu, expanded) => {
            if (!(menu instanceof HTMLElement)) return;
            clearHeaderMenuAutoHide(menu);
            menu.classList.toggle('is-open', expanded);
            const trigger = menu.querySelector('.js-header-user-trigger');
            const popover = menu.querySelector('.js-header-user-popover');
            if (trigger instanceof HTMLButtonElement) {
                trigger.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            }
            if (popover instanceof HTMLElement) {
                popover.hidden = !expanded;
            }
            if (expanded) {
                scheduleHeaderMenuAutoHide(menu, () => syncHeaderUserMenu(menu, false));
            }
        };

        const clearBisRuntimeCaches = async () => {
            if (!('caches' in window) || !window.caches?.keys) return;
            try {
                const keys = await window.caches.keys();
                await Promise.all(
                    keys
                        .filter((key) => String(key || '').startsWith('bis-pwa-'))
                        .map((key) => window.caches.delete(key))
                );
            } catch {
                // Ignore cache cleanup failures.
            }
        };

        const hardRefreshPage = async () => {
            ui.hardRefreshButtons.forEach((button) => {
                if (button instanceof HTMLButtonElement) {
                    button.disabled = true;
                }
            });

            try {
                if (navigator.serviceWorker?.getRegistrations) {
                    const registrations = await navigator.serviceWorker.getRegistrations();
                    await Promise.all(registrations.map((registration) => registration.update().catch(() => {})));
                }
                await clearBisRuntimeCaches();
            } catch {
                // Ignore refresh warmup failures.
            }

            const url = new URL(window.location.href);
            url.searchParams.set('_refresh', String(Date.now()));
            window.location.replace(url.toString());
        };

        const getFullscreenElement = () => (
            document.fullscreenElement
            || document.webkitFullscreenElement
            || null
        );

        const requestFullscreen = async () => {
            const target = document.documentElement;
            if (!(target instanceof HTMLElement)) return;
            if (typeof target.requestFullscreen === 'function') {
                await target.requestFullscreen();
                return;
            }
            if (typeof target.webkitRequestFullscreen === 'function') {
                target.webkitRequestFullscreen();
                return;
            }
            throw new Error('not_supported');
        };

        const exitFullscreen = async () => {
            if (typeof document.exitFullscreen === 'function') {
                await document.exitFullscreen();
                return;
            }
            if (typeof document.webkitExitFullscreen === 'function') {
                document.webkitExitFullscreen();
                return;
            }
            throw new Error('not_supported');
        };

        const canToggleFullscreen = () => (
            typeof document.documentElement.requestFullscreen === 'function'
            || typeof document.documentElement.webkitRequestFullscreen === 'function'
        );

        const escapeHtml = (value) => String(value)
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');

        const isMobileViewport = () => window.matchMedia('(max-width: 767.98px)').matches;
        const isMobileKeyboardViewport = () => window.matchMedia('(max-width: 991.98px)').matches;
        const isTouchPrimaryViewport = () => (
            window.matchMedia('(pointer: coarse)').matches
            || window.matchMedia('(hover: none)').matches
            || 'ontouchstart' in window
        );
        const isTabletKeyboardViewport = () => (
            window.matchMedia('(max-width: 1366px)').matches
            && isTouchPrimaryViewport()
        );
        const isAppKeyboardViewport = () => (
            isMobileKeyboardViewport() || isTabletKeyboardViewport()
        );

        const normalizeMobileKeyboardMode = (value) => (String(value || '').trim().toLowerCase() === 'app' ? 'app' : 'system');
        const getVirtualKeyboardViewportBucket = () => (isMobileViewport() ? 'phone' : 'tablet');
        const clampVirtualKeyboardScale = (value, bucket = getVirtualKeyboardViewportBucket()) => {
            const min = bucket === 'tablet' ? 0.98 : 0.92;
            const max = bucket === 'tablet' ? 1.38 : 1.18;
            const numeric = Number(value || 0);
            if (!Number.isFinite(numeric) || numeric <= 0) {
                return bucket === 'tablet' ? 1.08 : 1;
            }
            return Math.min(max, Math.max(min, Number(numeric.toFixed(2))));
        };
        const normalizeVirtualKeyboardFrame = (rawFrame = {}, bucket = getVirtualKeyboardViewportBucket()) => {
            const x = Number(rawFrame?.x);
            const y = Number(rawFrame?.y);
            return {
                bucket,
                x: Number.isFinite(x) ? Math.round(x) : null,
                y: Number.isFinite(y) ? Math.round(y) : null,
                scale: clampVirtualKeyboardScale(rawFrame?.scale, bucket),
                expanded: Boolean(rawFrame?.expanded),
            };
        };
        const readVirtualKeyboardFrame = (bucket = getVirtualKeyboardViewportBucket()) => {
            try {
                const raw = window.localStorage.getItem(virtualKeyboardLayoutStorageKey);
                if (!raw) return normalizeVirtualKeyboardFrame({}, bucket);
                const parsed = JSON.parse(raw);
                const scoped = parsed && typeof parsed === 'object' ? parsed[bucket] : null;
                return normalizeVirtualKeyboardFrame(scoped || {}, bucket);
            } catch {
                return normalizeVirtualKeyboardFrame({}, bucket);
            }
        };
        const writeVirtualKeyboardFrame = (frame) => {
            const normalized = normalizeVirtualKeyboardFrame(frame, frame?.bucket || getVirtualKeyboardViewportBucket());
            try {
                const raw = window.localStorage.getItem(virtualKeyboardLayoutStorageKey);
                const parsed = raw ? JSON.parse(raw) : {};
                const snapshot = parsed && typeof parsed === 'object' && !Array.isArray(parsed) ? parsed : {};
                snapshot[normalized.bucket] = {
                    x: normalized.x,
                    y: normalized.y,
                    scale: normalized.scale,
                    expanded: normalized.expanded,
                };
                window.localStorage.setItem(virtualKeyboardLayoutStorageKey, JSON.stringify(snapshot));
            } catch {
                // Ignore storage failures.
            }
        };

        const readDarkPreference = () => readStorage(darkStorageKey, '0') === '1';
        const readShellFullscreenPreference = () => readStorage(shellFullscreenStorageKey, '0') === '1';
        const readSidebarCompactPreference = () => readStorage(sidebarCompactStorageKey, '0') === '1';
        const readMobileKeyboardMode = () => {
            try {
                const storedMode = window.localStorage.getItem(mobileKeyboardModeStorageKey);
                if (storedMode === null || String(storedMode).trim() === '') {
                    return 'app';
                }
                return normalizeMobileKeyboardMode(storedMode);
            } catch {
                return 'app';
            }
        };
        const writeMobileKeyboardMode = (mode) => {
            try {
                window.localStorage.setItem(mobileKeyboardModeStorageKey, normalizeMobileKeyboardMode(mode));
            } catch {
                // Ignore storage failures.
            }
        };

        const canUseSidebarCompact = () => (
            !body.classList.contains('app-body-pos')
            && window.matchMedia('(min-width: 992px)').matches
        );

        const syncSidebarCompactButton = () => {
            if (!(ui.sidebarCompactToggle instanceof HTMLButtonElement)) return;
            const available = canUseSidebarCompact();
            const active = available && state.sidebarCompact;
            ui.sidebarCompactToggle.hidden = !available;
            ui.sidebarCompactToggle.disabled = !available;
            ui.sidebarCompactToggle.classList.toggle('is-active', active);
            ui.sidebarCompactToggle.setAttribute('aria-pressed', active ? 'true' : 'false');
            ui.sidebarCompactToggle.setAttribute('title', active ? 'Expandir menu' : 'Recoger menu');
            ui.sidebarCompactToggle.setAttribute('aria-label', active ? 'Expandir menu' : 'Recoger menu');
            const icon = ui.sidebarCompactToggle.querySelector('i');
            if (icon instanceof HTMLElement) {
                icon.className = active ? 'bi bi-layout-sidebar-inset-reverse' : 'bi bi-layout-sidebar-inset';
            }
        };

        const syncSidebarCompactState = () => {
            const active = canUseSidebarCompact() && state.sidebarCompact;
            body.classList.toggle('app-sidebar-compact', active);
            document.documentElement.classList.toggle('app-sidebar-compact', active);
            syncSidebarCompactButton();
        };

        const applySidebarCompact = (enabled, { persist = true } = {}) => {
            state.sidebarCompact = Boolean(enabled);
            if (persist) {
                writeStorage(sidebarCompactStorageKey, state.sidebarCompact ? '1' : '0');
            }
            syncSidebarCompactState();
        };

        const syncDarkButtons = () => {
            ui.darkButtons.forEach((button) => {
                if (!(button instanceof HTMLButtonElement)) return;
                const isActive = state.darkMode;
                button.classList.toggle('is-active', isActive);
                button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                button.title = isActive ? 'Modo claro' : 'Modo oscuro';
                button.setAttribute('aria-label', isActive ? 'Modo claro' : 'Modo oscuro');
                const icon = button.querySelector('i');
                if (icon instanceof HTMLElement) {
                    icon.className = isActive ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
                }
            });
        };

        const syncFullscreenButton = () => {
            if (!(ui.fullscreenToggle instanceof HTMLButtonElement)) return;
            const browserFullscreen = getFullscreenElement() !== null;
            const isFullscreen = state.shellFullscreen || browserFullscreen;
            ui.fullscreenToggle.hidden = false;
            ui.fullscreenToggle.disabled = false;
            ui.fullscreenToggle.classList.toggle('is-active', isFullscreen);
            ui.fullscreenToggle.setAttribute('aria-pressed', isFullscreen ? 'true' : 'false');
            ui.fullscreenToggle.setAttribute('title', isFullscreen ? 'Salir de pantalla completa' : 'Pantalla completa');
            ui.fullscreenToggle.setAttribute('aria-label', isFullscreen ? 'Salir de pantalla completa' : 'Pantalla completa');
            const icon = ui.fullscreenToggle.querySelector('i');
            if (icon instanceof HTMLElement) {
                icon.className = isFullscreen ? 'bi bi-fullscreen-exit' : 'bi bi-arrows-fullscreen';
            }
        };

        const applyShellFullscreen = (enabled, { persist = true } = {}) => {
            state.shellFullscreen = Boolean(enabled);
            if (persist) {
                writeStorage(shellFullscreenStorageKey, state.shellFullscreen ? '1' : '0');
            }

            body.classList.toggle('app-body-shell-fullscreen', state.shellFullscreen);
            document.documentElement.classList.toggle('app-shell-fullscreen', state.shellFullscreen);
            syncFullscreenButton();
        };

        const toggleFullscreen = async () => {
            const shouldEnable = !state.shellFullscreen;
            applyShellFullscreen(shouldEnable, { persist: true });

            if (!canToggleFullscreen()) {
                return;
            }
            try {
                if (shouldEnable && getFullscreenElement() === null) {
                    await requestFullscreen();
                } else if (!shouldEnable && getFullscreenElement() !== null) {
                    await exitFullscreen();
                }
            } catch {
                if (window.BISAlerts?.toast) {
                    window.BISAlerts.toast('error', 'No se pudo cambiar a pantalla completa.');
                }
            }
            syncFullscreenButton();
        };

        const applyDarkMode = (enabled, { persist = true } = {}) => {
            state.darkMode = Boolean(enabled);
            if (persist) {
                writeStorage(darkStorageKey, state.darkMode ? '1' : '0');
            }
            body.classList.toggle('is-pos-dark-mode', state.darkMode);
            document.documentElement.classList.toggle('is-pos-dark-mode', state.darkMode);
            syncDarkButtons();
            window.dispatchEvent(new CustomEvent('bis:pos-theme-change', {
                detail: { enabled: state.darkMode },
            }));
        };

        const getEffectiveMobileKeyboardMode = (mode = state.mobileKeyboard?.mode) => normalizeMobileKeyboardMode(mode);
        const isAppKeyboardModeEnabled = () => (
            hostsVirtualKeyboard && getEffectiveMobileKeyboardMode(state.mobileKeyboard?.mode) === 'app'
        );

        const syncVirtualKeyboardStatus = () => {
            if (!(ui.virtualKeyboardStatus instanceof HTMLElement)) return;
            const expanded = Boolean(state.mobileKeyboard.frame?.expanded);
            ui.virtualKeyboardStatus.textContent = expanded
                ? 'Expandido de lado a lado'
                : (!isMobileViewport() ? 'Tablet: arrastra y cambia el tamano' : 'Arrastra y cambia el tamano');
            if (ui.virtualKeyboardExpand instanceof HTMLButtonElement) {
                const label = expanded ? 'Contraer teclado' : 'Expandir teclado';
                ui.virtualKeyboardExpand.classList.toggle('is-active', expanded);
                ui.virtualKeyboardExpand.setAttribute('title', label);
                ui.virtualKeyboardExpand.setAttribute('aria-label', label);
                const icon = ui.virtualKeyboardExpand.querySelector('i');
                if (icon instanceof HTMLElement) {
                    icon.className = expanded ? 'bi bi-arrows-angle-contract' : 'bi bi-arrows-angle-expand';
                }
            }
        };

        const syncVirtualKeyboardSpace = () => {
            const value = '0px';
            body.style.setProperty('--pos-vk-space', value);
            body.classList.remove('pos-vk-open');
        };

        const syncMobileKeyboardModeButtons = () => {
            const mode = getEffectiveMobileKeyboardMode(state.mobileKeyboard.mode);
            const isActive = mode === 'app';
            const label = isActive ? 'Desactivar teclado app' : 'Activar teclado app';
            if (ui.appKeyboardToggle instanceof HTMLButtonElement) {
                ui.appKeyboardToggle.classList.toggle('is-active', isActive);
                ui.appKeyboardToggle.setAttribute('title', label);
                ui.appKeyboardToggle.setAttribute('aria-label', label);
                ui.appKeyboardToggle.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                const icon = ui.appKeyboardToggle.querySelector('i');
                if (icon instanceof HTMLElement) {
                    icon.className = isActive ? 'bi bi-keyboard-fill' : 'bi bi-input-cursor-text';
                }
            }
            body.classList.toggle('pos-mobile-kb-triggers', isActive);
            body.classList.toggle('pos-app-kb-mode', isActive);
        };

        const isVirtualKeyboardField = (node) => {
            if (!isHtmlElement(node)) return false;
            if (node.closest('.js-app-shell-virtual-keyboard')) return false;
            if (node.closest('[data-app-keyboard-disabled="1"]')) return false;

            if (isTextAreaElement(node)) {
                if (node.disabled) return false;
                return !node.readOnly || node.dataset.appVkManaged === '1';
            }

            if (isInputElement(node)) {
                if (node.disabled) return false;
                if (node.readOnly && node.dataset.appVkManaged !== '1') return false;
                const type = String(node.type || 'text').toLowerCase();
                return [
                    'text',
                    'search',
                    'number',
                    'email',
                    'password',
                    'tel',
                    'url',
                ].includes(type);
            }

            return false;
        };

        const resolveVirtualKeyboardLayout = (field) => {
            if (!isInputElement(field)) return 'text';
            const explicitLayout = String(field.dataset.appVkLayout || field.dataset.posVkLayout || '').trim().toLowerCase();
            if (explicitLayout === 'numeric' || explicitLayout === 'text') return explicitLayout;

            const currentType = String(field.type || '').toLowerCase();
            const originalType = field.dataset.appVkManaged === '1'
                ? String(field.dataset.appVkTypeOriginal || '').trim().toLowerCase()
                : '';
            const type = currentType === 'text' && originalType !== ''
                ? originalType
                : currentType;
            const currentInputMode = String(field.getAttribute('inputmode') || '').trim().toLowerCase();
            const originalInputMode = field.dataset.appVkManaged === '1'
                ? String(field.dataset.appVkInputmodeOriginal || '').trim().toLowerCase()
                : '';
            const inputmode = (
                currentInputMode === 'none'
                && originalInputMode !== ''
                && originalInputMode !== '__none__'
            )
                ? originalInputMode
                : currentInputMode;

            if (type === 'number' || type === 'tel') return 'numeric';
            if (['numeric', 'decimal', 'tel'].includes(inputmode)) return 'numeric';
            return 'text';
        };

        const primeFieldForVirtualKeyboard = (field) => {
            if (!isTextControlElement(field)) return;
            if (field.dataset.appVkManaged !== '1') {
                field.dataset.appVkManaged = '1';
                field.dataset.appVkReadonlyOriginal = field.readOnly ? '1' : '0';
                const inputmode = field.getAttribute('inputmode');
                field.dataset.appVkInputmodeOriginal = inputmode && String(inputmode).trim() !== '' ? inputmode : '__none__';
                if (isInputElement(field)) {
                    field.dataset.appVkTypeOriginal = String(field.type || 'text').trim().toLowerCase();
                }
            }
            if (isInputElement(field)) {
                const originalType = String(field.dataset.appVkTypeOriginal || field.type || 'text').trim().toLowerCase();
                if (originalType === 'number' && String(field.type || '').trim().toLowerCase() !== 'text') {
                    try {
                        field.type = 'text';
                    } catch {
                        // Ignore browsers that reject dynamic type changes.
                    }
                }
            }
            field.setAttribute('inputmode', 'none');
        };

        const prepareFieldForVirtualKeyboard = (field) => {
            if (!isTextControlElement(field)) return;
            primeFieldForVirtualKeyboard(field);
            field.readOnly = true;
        };

        const restoreManagedVirtualKeyboardField = (field) => {
            if (!isTextControlElement(field)) return;
            if (field.dataset.appVkManaged !== '1') return;
            const originalReadonly = field.dataset.appVkReadonlyOriginal === '1';
            field.readOnly = originalReadonly;
            if (isInputElement(field)) {
                const originalType = String(field.dataset.appVkTypeOriginal || '').trim().toLowerCase();
                if (originalType !== '' && String(field.type || '').trim().toLowerCase() !== originalType) {
                    try {
                        field.type = originalType;
                    } catch {
                        // Ignore browsers that reject dynamic type restoration.
                    }
                }
            }
            if (field.dataset.appVkInputmodeOriginal && field.dataset.appVkInputmodeOriginal !== '__none__') {
                field.setAttribute('inputmode', field.dataset.appVkInputmodeOriginal);
            } else {
                field.removeAttribute('inputmode');
            }
            delete field.dataset.appVkManaged;
            delete field.dataset.appVkReadonlyOriginal;
            delete field.dataset.appVkInputmodeOriginal;
            delete field.dataset.appVkTypeOriginal;
        };

        const getVirtualKeyboardFrameDocuments = () => {
            if (!hostsVirtualKeyboard) return [];
            const frameDocuments = [];
            const collect = (rootDocument) => {
                if (!rootDocument || rootDocument.nodeType !== 9) return;
                rootDocument.querySelectorAll('iframe').forEach((frame) => {
                    if (!isIframeElement(frame)) return;
                    try {
                        const frameDocument = frame.contentDocument;
                        if (!frameDocument || frameDocument.nodeType !== 9) return;
                        if (frameDocument !== document && documentHostsOwnVirtualKeyboard(frameDocument)) {
                            return;
                        }
                        if (!frameDocuments.includes(frameDocument)) {
                            frameDocuments.push(frameDocument);
                            collect(frameDocument);
                        }
                    } catch {
                        // Ignore cross-origin frames.
                    }
                });
            };
            collect(document);
            return frameDocuments;
        };
        const getActiveVirtualKeyboardCandidate = () => {
            const activeElement = document.activeElement;
            if (isHtmlElement(activeElement) && isVirtualKeyboardField(activeElement)) {
                return activeElement;
            }

            if (isIframeElement(activeElement)) {
                try {
                    const frameActiveElement = activeElement.contentDocument?.activeElement;
                    if (isHtmlElement(frameActiveElement) && isVirtualKeyboardField(frameActiveElement)) {
                        return frameActiveElement;
                    }
                } catch {
                    // Ignore cross-origin frames.
                }
            }

            for (const frameDocument of getVirtualKeyboardFrameDocuments()) {
                const frameActiveElement = frameDocument.activeElement;
                if (isHtmlElement(frameActiveElement) && isVirtualKeyboardField(frameActiveElement)) {
                    return frameActiveElement;
                }
            }

            return null;
        };

        const restoreAllManagedVirtualKeyboardFields = () => {
            document.querySelectorAll('[data-app-vk-managed="1"]').forEach((node) => {
                restoreManagedVirtualKeyboardField(node);
            });
            getVirtualKeyboardFrameDocuments().forEach((frameDocument) => {
                frameDocument.querySelectorAll('[data-app-vk-managed="1"]').forEach((node) => {
                    restoreManagedVirtualKeyboardField(node);
                });
            });
        };

        const virtualKeyboardCaretElements = new WeakMap();
        const virtualKeyboardCaretStyleProperties = [
            'boxSizing',
            'width',
            'height',
            'paddingTop',
            'paddingRight',
            'paddingBottom',
            'paddingLeft',
            'borderTopWidth',
            'borderRightWidth',
            'borderBottomWidth',
            'borderLeftWidth',
            'borderTopStyle',
            'borderRightStyle',
            'borderBottomStyle',
            'borderLeftStyle',
            'fontFamily',
            'fontSize',
            'fontWeight',
            'fontStyle',
            'fontVariant',
            'fontStretch',
            'lineHeight',
            'letterSpacing',
            'textTransform',
            'textIndent',
            'textAlign',
            'tabSize',
            'MozTabSize',
        ];
        let virtualKeyboardCaretRafId = 0;

        const getVirtualKeyboardCaretDocuments = () => {
            const documents = [document];
            getVirtualKeyboardFrameDocuments().forEach((frameDocument) => {
                if (frameDocument && !documents.includes(frameDocument)) {
                    documents.push(frameDocument);
                }
            });
            return documents;
        };

        const getVirtualKeyboardCaretElement = (ownerDocument) => {
            if (!ownerDocument?.body) return null;
            let caret = virtualKeyboardCaretElements.get(ownerDocument);
            const OwnerHTMLElement = ownerDocument.defaultView?.HTMLElement || HTMLElement;
            if (caret instanceof OwnerHTMLElement) {
                return caret;
            }
            caret = ownerDocument.createElement('div');
            caret.className = 'app-shell-vk-caret';
            caret.setAttribute('aria-hidden', 'true');
            caret.hidden = true;
            ownerDocument.body.appendChild(caret);
            virtualKeyboardCaretElements.set(ownerDocument, caret);
            return caret;
        };

        const hideVirtualKeyboardCaretInDocument = (ownerDocument) => {
            const caret = virtualKeyboardCaretElements.get(ownerDocument);
            if (caret) {
                caret.hidden = true;
            }
        };

        const hideVirtualKeyboardCaret = (exceptDocument = null) => {
            getVirtualKeyboardCaretDocuments().forEach((ownerDocument) => {
                if (exceptDocument && ownerDocument === exceptDocument) return;
                hideVirtualKeyboardCaretInDocument(ownerDocument);
            });
        };

        const measureVirtualKeyboardCaret = (field) => {
            if (!isTextControlElement(field) || !field.isConnected) return null;
            const ownerDocument = getOwnerDocument(field);
            if (!ownerDocument?.body) return null;
            const ownerWindow = getNodeWindow(field);
            const rect = field.getBoundingClientRect();
            if (rect.width <= 0 || rect.height <= 0) return null;
            const computed = ownerWindow.getComputedStyle(field);
            const caretIndex = typeof field.selectionEnd === 'number'
                ? field.selectionEnd
                : String(field.value || '').length;
            const mirror = ownerDocument.createElement('div');
            mirror.setAttribute('aria-hidden', 'true');
            mirror.style.position = 'fixed';
            mirror.style.top = `${rect.top}px`;
            mirror.style.left = `${rect.left}px`;
            mirror.style.width = `${rect.width}px`;
            mirror.style.height = `${rect.height}px`;
            mirror.style.visibility = 'hidden';
            mirror.style.pointerEvents = 'none';
            mirror.style.overflow = 'hidden';
            mirror.style.whiteSpace = isTextAreaElement(field) ? 'pre-wrap' : 'pre';
            mirror.style.wordWrap = 'break-word';
            mirror.style.overflowWrap = 'break-word';
            mirror.style.wordBreak = isTextAreaElement(field) ? 'break-word' : 'normal';
            virtualKeyboardCaretStyleProperties.forEach((property) => {
                const value = computed[property];
                if (typeof value === 'string' && value !== '') {
                    mirror.style[property] = value;
                }
            });
            mirror.textContent = String(field.value || '').slice(0, caretIndex);
            const marker = ownerDocument.createElement('span');
            marker.textContent = '\u200b';
            mirror.appendChild(marker);
            ownerDocument.body.appendChild(mirror);
            const markerRect = marker.getBoundingClientRect();
            mirror.remove();

            const paddingTop = Number.parseFloat(computed.paddingTop) || 0;
            const paddingRight = Number.parseFloat(computed.paddingRight) || 0;
            const paddingBottom = Number.parseFloat(computed.paddingBottom) || 0;
            const paddingLeft = Number.parseFloat(computed.paddingLeft) || 0;
            const fontSize = Number.parseFloat(computed.fontSize) || 16;
            const lineHeight = Number.parseFloat(computed.lineHeight) || Math.round(fontSize * 1.35);
            const rawHeight = Math.max(16, Math.round(lineHeight));
            const maxHeight = Math.max(16, Math.round(rect.height - paddingTop - paddingBottom));
            const height = Math.min(rawHeight, maxHeight);
            const minLeft = rect.left + paddingLeft;
            const maxLeft = Math.max(minLeft, rect.right - paddingRight - 2);
            const minTop = rect.top + Math.max(2, paddingTop);
            const maxTop = Math.max(minTop, rect.bottom - paddingBottom - height - 2);
            const left = Math.min(maxLeft, Math.max(minLeft, markerRect.left - (field.scrollLeft || 0)));
            const top = Math.min(maxTop, Math.max(minTop, markerRect.top - (field.scrollTop || 0)));

            return {
                ownerDocument,
                left: Math.round(left),
                top: Math.round(top),
                height: Math.max(16, Math.round(height)),
            };
        };

        const syncVirtualKeyboardCaret = (field = state.mobileKeyboard.activeField) => {
            if (!isAppKeyboardModeEnabled() || !state.mobileKeyboard.visible || !isTextControlElement(field)) {
                hideVirtualKeyboardCaret();
                return;
            }
            const measurement = measureVirtualKeyboardCaret(field);
            if (!measurement) {
                hideVirtualKeyboardCaret();
                return;
            }
            hideVirtualKeyboardCaret(measurement.ownerDocument);
            const caret = getVirtualKeyboardCaretElement(measurement.ownerDocument);
            if (!caret) return;
            caret.hidden = false;
            caret.style.left = `${measurement.left}px`;
            caret.style.top = `${measurement.top}px`;
            caret.style.height = `${measurement.height}px`;
        };

        const scheduleVirtualKeyboardCaretSync = (field = state.mobileKeyboard.activeField) => {
            if (virtualKeyboardCaretRafId) {
                window.cancelAnimationFrame(virtualKeyboardCaretRafId);
            }
            virtualKeyboardCaretRafId = window.requestAnimationFrame(() => {
                virtualKeyboardCaretRafId = 0;
                syncVirtualKeyboardCaret(field);
            });
        };

        const fieldAllowsVirtualKeyboardNegative = (field) => (
            isHtmlElement(field)
            && String(field.dataset.appVkAllowNegative || field.dataset.posVkAllowNegative || '0') === '1'
        );

        const fieldAllowsVirtualKeyboardDecimal = (field) => {
            if (!isInputElement(field)) return false;
            const currentInputMode = String(field.getAttribute('inputmode') || '').trim().toLowerCase();
            const originalInputMode = field.dataset.appVkManaged === '1'
                ? String(field.dataset.appVkInputmodeOriginal || '').trim().toLowerCase()
                : '';
            const inputmode = (
                currentInputMode === 'none'
                && originalInputMode !== ''
                && originalInputMode !== '__none__'
            )
                ? originalInputMode
                : currentInputMode;
            return inputmode === 'decimal';
        };

        const getVirtualKeyboardRows = () => {
            if (String(state.mobileKeyboard.layout || 'text') === 'numeric') {
                const allowNegative = fieldAllowsVirtualKeyboardNegative(state.mobileKeyboard.activeField);
                const allowDecimal = fieldAllowsVirtualKeyboardDecimal(state.mobileKeyboard.activeField);
                return [
                    ['1', '2', '3', 'backspace'],
                    ['4', '5', '6', 'clear'],
                    ['7', '8', '9', 'enter'],
                    allowDecimal && allowNegative
                        ? ['left', '-', ',', '0', '.', 'right']
                        : (allowDecimal
                            ? ['left', ',', '0', '.', 'right']
                            : (allowNegative
                                ? ['left', '-', '0', 'right']
                                : ['left', '0', 'right'])),
                ];
            }
            if (state.mobileKeyboard.symbols) {
                return [
                    ['1', '2', '3', '4', '5', '6', '7', '8', '9', '0', 'backspace'],
                    ['@', '#', '$', '%', '&', '*', '(', ')', '-', '_'],
                    ['+', '=', '/', '\\', ':', ';', '"', "'", '¿', '?'],
                    ['letters', '!', '¡', '.', ',', 'enter'],
                    ['left', 'space', 'right', 'clear'],
                ];
            }
            return [
                ['1', '2', '3', '4', '5', '6', '7', '8', '9', '0', 'backspace'],
                ['q', 'w', 'e', 'r', 't', 'y', 'u', 'i', 'o', 'p'],
                ['a', 's', 'd', 'f', 'g', 'h', 'j', 'k', 'l', 'ñ'],
                ['shift', 'z', 'x', 'c', 'v', 'b', 'n', 'm', '.', ',', 'symbols'],
                ['left', 'space', 'right', 'clear', 'enter'],
            ];
        };

        const getVirtualKeyboardKeyLabel = (key) => {
            switch (key) {
                case 'backspace':
                    return '⌫';
                case 'shift':
                    return state.mobileKeyboard.capsLock ? '⇪' : '⇧';
                case 'space':
                    return 'Espacio';
                case 'left':
                    return 'Mover cursor a la izquierda';
                case 'right':
                    return 'Mover cursor a la derecha';
                case 'clear':
                    return 'Limpiar';
                case 'enter':
                    return 'Enter';
                case 'symbols':
                    return '#+=';
                case 'letters':
                    return 'ABC';
                default:
                    return String(key);
            }
        };

        const getVirtualKeyboardKeyContent = (key, renderedKey) => {
            if (key === 'left') {
                return '<i class="bi bi-arrow-left" aria-hidden="true"></i>';
            }
            if (key === 'right') {
                return '<i class="bi bi-arrow-right" aria-hidden="true"></i>';
            }
            return escapeHtml(getVirtualKeyboardKeyLabel(renderedKey));
        };

        const renderVirtualKeyboard = () => {
            if (!(ui.virtualKeyboardBody instanceof HTMLElement)) return;
            const rows = getVirtualKeyboardRows();
            const useShift = Boolean(state.mobileKeyboard.shift || state.mobileKeyboard.capsLock)
                && state.mobileKeyboard.layout === 'text'
                && !state.mobileKeyboard.symbols;
            ui.virtualKeyboardBody.innerHTML = rows.map((row) => {
                const keys = row.map((rawKey) => {
                    const key = String(rawKey);
                    const isAction = ['backspace', 'shift', 'space', 'left', 'right', 'clear', 'enter', 'symbols', 'letters'].includes(key);
                    const renderedKey = !isAction && useShift ? key.toUpperCase() : key;
                    const classes = [
                        'ventas-pos-virtual-key',
                        'js-app-shell-vk-key',
                        isAction ? 'is-action' : 'is-char',
                        key === 'space' ? 'is-space' : '',
                        key === 'enter' ? 'is-enter' : '',
                        key === 'left' || key === 'right' ? 'is-nav' : '',
                        key === 'shift' && useShift ? 'is-active' : '',
                        key === 'shift' && state.mobileKeyboard.capsLock ? 'is-caps-lock' : '',
                        key === 'symbols' && state.mobileKeyboard.symbols ? 'is-active' : '',
                        key === 'symbols' ? 'is-symbols' : '',
                        key === 'letters' && !state.mobileKeyboard.symbols ? 'is-active' : '',
                        key === 'letters' ? 'is-letters' : '',
                    ].filter((name) => name !== '').join(' ');
                    const assistiveLabel = getVirtualKeyboardKeyLabel(key);
                    const assistiveAttrs = key === 'left' || key === 'right'
                        ? ` aria-label="${escapeHtml(assistiveLabel)}" title="${escapeHtml(assistiveLabel)}"`
                        : '';
                    return `<button type="button" class="${classes}" data-key="${escapeHtml(key)}"${assistiveAttrs}>${getVirtualKeyboardKeyContent(key, renderedKey)}</button>`;
                }).join('');
                return `<div class="ventas-pos-virtual-keyboard-row">${keys}</div>`;
            }).join('');
        };

        const getVirtualKeyboardViewportHeight = () => Math.max(
            Number(window.visualViewport?.height || 0),
            Number(window.innerHeight || 0),
            Number(document.documentElement?.clientHeight || 0)
        );

        const getOpenPromptAlertPopup = () => {
            const popup = document.querySelector('.swal2-container.swal2-shown .swal2-popup');
            if (!(popup instanceof HTMLElement)) {
                return null;
            }

            const input = popup.querySelector('.swal2-input, .swal2-textarea, .swal2-select, .swal2-radio');
            return input instanceof HTMLElement ? popup : null;
        };

        const shouldDockVirtualKeyboardForAlert = () => (
            body.classList.contains('bis-alert-open')
            && getOpenPromptAlertPopup() instanceof HTMLElement
        );

        let virtualKeyboardFrameRafId = 0;
        const syncVirtualKeyboardFrame = ({ persist = false, withRaf = true, reflowMeta = true } = {}) => {
            if (!(ui.virtualKeyboard instanceof HTMLElement)) return;
            const bucket = getVirtualKeyboardViewportBucket();
            let frame = state.mobileKeyboard.frame && typeof state.mobileKeyboard.frame === 'object'
                ? state.mobileKeyboard.frame
                : normalizeVirtualKeyboardFrame({}, bucket);
            if (frame.bucket !== bucket) {
                frame = readVirtualKeyboardFrame(bucket);
            } else {
                frame = normalizeVirtualKeyboardFrame(frame, bucket);
            }
            state.mobileKeyboard.frame = frame;

            ui.virtualKeyboard.dataset.viewport = bucket;
            ui.virtualKeyboard.style.setProperty('--pos-vk-scale', String(frame.scale));
            ui.virtualKeyboard.classList.toggle('is-expanded', Boolean(frame.expanded));

            const applyPosition = () => {
                if (!(ui.virtualKeyboard instanceof HTMLElement) || ui.virtualKeyboard.hidden) return;
                const rect = ui.virtualKeyboard.getBoundingClientRect();
                const width = Math.max(0, Math.round(rect.width || ui.virtualKeyboard.offsetWidth || 0));
                const height = Math.max(0, Math.round(rect.height || ui.virtualKeyboard.offsetHeight || 0));
                const viewportWidth = Math.max(0, Math.round(window.innerWidth || document.documentElement?.clientWidth || 0));
                const viewportHeight = Math.max(0, Math.round(getVirtualKeyboardViewportHeight()));
                const defaultX = Math.max(8, Math.round((viewportWidth - width) / 2));
                const defaultY = Math.max(8, viewportHeight - height - 12);
                const minX = 8;
                const minY = 8;
                const maxX = Math.max(8, viewportWidth - width - 8);
                const maxY = Math.max(8, viewportHeight - height - 8);
                const alertDocked = shouldDockVirtualKeyboardForAlert();
                const nextX = alertDocked
                    ? defaultX
                    : (frame.expanded
                        ? minX
                        : (frame.x === null ? defaultX : Math.min(maxX, Math.max(minX, Math.round(frame.x)))));
                const nextY = alertDocked
                    ? defaultY
                    : (frame.y === null ? defaultY : Math.min(maxY, Math.max(minY, Math.round(frame.y))));

                frame = {
                    bucket,
                    x: nextX,
                    y: nextY,
                    scale: frame.scale,
                    expanded: Boolean(frame.expanded),
                };
                state.mobileKeyboard.frame = frame;
                ui.virtualKeyboard.style.left = `${nextX}px`;
                ui.virtualKeyboard.style.top = `${nextY}px`;
                ui.virtualKeyboard.style.right = 'auto';
                ui.virtualKeyboard.style.bottom = 'auto';
                ui.virtualKeyboard.classList.toggle('is-alert-docked', alertDocked);
                if (persist && !alertDocked) {
                    writeVirtualKeyboardFrame(frame);
                }
                if (reflowMeta) {
                    syncVirtualKeyboardStatus();
                    syncVirtualKeyboardSpace();
                }
                if (state.mobileKeyboard.visible) {
                    scheduleVirtualKeyboardCaretSync();
                }
            };

            applyPosition();
            if (withRaf) {
                if (virtualKeyboardFrameRafId) {
                    window.cancelAnimationFrame(virtualKeyboardFrameRafId);
                }
                virtualKeyboardFrameRafId = window.requestAnimationFrame(() => {
                    virtualKeyboardFrameRafId = 0;
                    applyPosition();
                });
            }
        };

        const stepVirtualKeyboardScale = (delta) => {
            if (!(ui.virtualKeyboard instanceof HTMLElement)) return;
            const bucket = getVirtualKeyboardViewportBucket();
            const currentFrame = state.mobileKeyboard.frame && typeof state.mobileKeyboard.frame === 'object'
                ? state.mobileKeyboard.frame
                : readVirtualKeyboardFrame(bucket);
            const nextScale = clampVirtualKeyboardScale(Number(currentFrame.scale || 1) + delta, bucket);
            state.mobileKeyboard.frame = {
                bucket,
                x: currentFrame.x,
                y: currentFrame.y,
                scale: nextScale,
                expanded: Boolean(currentFrame.expanded),
            };
            syncVirtualKeyboardFrame({ persist: true });
        };

        const toggleVirtualKeyboardExpanded = () => {
            if (!(ui.virtualKeyboard instanceof HTMLElement)) return;
            const bucket = getVirtualKeyboardViewportBucket();
            const currentFrame = state.mobileKeyboard.frame && typeof state.mobileKeyboard.frame === 'object'
                ? state.mobileKeyboard.frame
                : readVirtualKeyboardFrame(bucket);
            state.mobileKeyboard.frame = {
                bucket,
                x: currentFrame.x,
                y: currentFrame.y,
                scale: currentFrame.scale,
                expanded: !Boolean(currentFrame.expanded),
            };
            syncVirtualKeyboardFrame({ persist: true });
        };

        const resetVirtualKeyboardFrame = () => {
            state.mobileKeyboard.frame = normalizeVirtualKeyboardFrame({}, getVirtualKeyboardViewportBucket());
            syncVirtualKeyboardFrame({ persist: true });
        };

        const supportsSelectionRange = (field) => {
            if (isTextAreaElement(field)) return true;
            if (!isInputElement(field)) return false;
            const type = String(field.type || 'text').trim().toLowerCase();
            return !['number', 'range', 'date', 'datetime-local', 'month', 'time', 'week', 'color'].includes(type);
        };

        const setFieldSelectionRangeSafe = (field, start, end = start) => {
            if (!isTextControlElement(field)) return;
            if (!supportsSelectionRange(field)) return;
            if (typeof field.setSelectionRange !== 'function') return;
            try {
                field.setSelectionRange(start, end);
                scheduleVirtualKeyboardCaretSync(field);
            } catch {
                // Ignore unsupported browser/input combinations.
            }
        };

        const dispatchFieldInputEvent = (field) => {
            field.dispatchEvent(createDomEventForField(field, 'input', { bubbles: true }));
            scheduleVirtualKeyboardCaretSync(field);
        };

        const dispatchFieldChangeEvent = (field) => {
            field.dispatchEvent(createDomEventForField(field, 'change', { bubbles: true }));
        };

        const ensureFieldVisible = (field) => {
            if (!isHtmlElement(field)) return;
            window.setTimeout(() => {
                try {
                    field.scrollIntoView({ block: 'center', inline: 'nearest' });
                } catch {
                    // Ignore non-scrollable contexts.
                }
                scheduleVirtualKeyboardCaretSync(field);
            }, 40);
        };

        const insertTextIntoVirtualField = (field, text) => {
            if (!isTextControlElement(field)) return;
            const original = String(field.value || '');
            const start = typeof field.selectionStart === 'number' ? field.selectionStart : original.length;
            const end = typeof field.selectionEnd === 'number' ? field.selectionEnd : start;
            const isNumber = isInputElement(field) && String(field.type || '').toLowerCase() === 'number';
            let payload = String(text || '');

            if (isNumber && payload === ',') payload = '.';
            if (isNumber && !/^[0-9.]$/.test(payload)) return;

            const nextValue = `${original.slice(0, start)}${payload}${original.slice(end)}`;
            field.value = nextValue;
            const cursor = start + payload.length;
            setFieldSelectionRangeSafe(field, cursor, cursor);
            dispatchFieldInputEvent(field);
        };

        const toggleVirtualFieldNegativeSign = (field) => {
            if (!isTextControlElement(field)) return;
            const value = String(field.value || '');
            const start = typeof field.selectionStart === 'number' ? field.selectionStart : value.length;
            const end = typeof field.selectionEnd === 'number' ? field.selectionEnd : start;
            const hasNegative = value.startsWith('-');
            const nextValue = hasNegative ? value.slice(1) : `-${value}`;
            const nextStart = hasNegative
                ? Math.max(0, start - 1)
                : start + 1;
            const nextEnd = hasNegative
                ? Math.max(0, end - 1)
                : end + 1;

            field.value = nextValue;
            setFieldSelectionRangeSafe(field, nextStart, nextEnd);
            dispatchFieldInputEvent(field);
        };

        const removeVirtualFieldCharacter = (field) => {
            if (!isTextControlElement(field)) return;
            const value = String(field.value || '');
            const start = typeof field.selectionStart === 'number' ? field.selectionStart : value.length;
            const end = typeof field.selectionEnd === 'number' ? field.selectionEnd : start;
            if (start === 0 && end === 0) return;
            const from = start === end ? Math.max(0, start - 1) : start;
            const nextValue = `${value.slice(0, from)}${value.slice(end)}`;
            field.value = nextValue;
            setFieldSelectionRangeSafe(field, from, from);
            dispatchFieldInputEvent(field);
        };

        const moveVirtualFieldCursor = (field, delta) => {
            if (!isTextControlElement(field) || !supportsSelectionRange(field)) return;
            const value = String(field.value || '');
            const start = typeof field.selectionStart === 'number' ? field.selectionStart : value.length;
            const end = typeof field.selectionEnd === 'number' ? field.selectionEnd : start;
            const base = delta < 0
                ? (start === end ? start : Math.min(start, end))
                : (start === end ? end : Math.max(start, end));
            const next = Math.max(0, Math.min(value.length, base + delta));
            setFieldSelectionRangeSafe(field, next, next);
        };

        const submitVirtualFieldEnter = (field) => {
            if (!isHtmlElement(field)) return;
            const downEvent = createKeyboardEventForField(field, 'keydown', {
                key: 'Enter',
                code: 'Enter',
                bubbles: true,
                cancelable: true,
            });
            field.dispatchEvent(downEvent);
            const upEvent = createKeyboardEventForField(field, 'keyup', {
                key: 'Enter',
                code: 'Enter',
                bubbles: true,
                cancelable: true,
            });
            field.dispatchEvent(upEvent);
            dispatchFieldChangeEvent(field);
        };

        const setVirtualKeyboardVisible = (visible) => {
            const shouldShow = Boolean(visible) && isAppKeyboardModeEnabled();
            state.mobileKeyboard.visible = shouldShow;
            if (ui.virtualKeyboard instanceof HTMLElement) {
                ui.virtualKeyboard.hidden = !shouldShow;
            }
            body.classList.toggle('app-shell-vk-open', shouldShow);
            if (shouldShow) {
                renderVirtualKeyboard();
                syncVirtualKeyboardFrame({ persist: false });
                scheduleVirtualKeyboardCaretSync();
            } else {
                hideVirtualKeyboardCaret();
            }
            syncVirtualKeyboardSpace();
            window.setTimeout(() => syncVirtualKeyboardSpace(), 80);
        };

        const deactivateVirtualKeyboardField = ({ keepVisible = false } = {}) => {
            const activeField = isHtmlElement(state.mobileKeyboard.activeField)
                ? state.mobileKeyboard.activeField
                : null;
            clearVirtualKeyboardTapIntent();
            if (isHtmlElement(activeField) && getOwnerDocument(activeField).activeElement === activeField) {
                activeField.blur();
            }
            if (state.mobileKeyboard.activeField) {
                dispatchFieldChangeEvent(state.mobileKeyboard.activeField);
                restoreManagedVirtualKeyboardField(state.mobileKeyboard.activeField);
            }
            state.mobileKeyboard.activeField = null;
            state.mobileKeyboard.shift = false;
            state.mobileKeyboard.capsLock = false;
            state.mobileKeyboard.shiftTapAt = 0;
            state.mobileKeyboard.symbols = false;
            state.mobileKeyboard.pointerActivated = 0;
            if (!keepVisible) {
                setVirtualKeyboardVisible(false);
            } else {
                renderVirtualKeyboard();
                scheduleVirtualKeyboardCaretSync();
            }
        };

        const activateVirtualKeyboardField = (field, options = {}) => {
            if (!isAppKeyboardModeEnabled() || !isVirtualKeyboardField(field)) return false;
            const target = isHtmlElement(field) ? field : null;
            if (!target) return false;

            if (state.mobileKeyboard.activeField && state.mobileKeyboard.activeField !== target) {
                dispatchFieldChangeEvent(state.mobileKeyboard.activeField);
                restoreManagedVirtualKeyboardField(state.mobileKeyboard.activeField);
            }

            state.mobileKeyboard.layout = resolveVirtualKeyboardLayout(target);
            prepareFieldForVirtualKeyboard(target);
            state.mobileKeyboard.activeField = target;
            state.mobileKeyboard.shift = false;
            state.mobileKeyboard.capsLock = false;
            state.mobileKeyboard.shiftTapAt = 0;
            state.mobileKeyboard.symbols = false;
            state.mobileKeyboard.pointerActivated = Boolean(options?.fromPointer) ? Date.now() : 0;
            setVirtualKeyboardVisible(true);

            if (!options.skipFocus) {
                target.focus({ preventScroll: true });
                if (isTextControlElement(target) && !Boolean(options?.fromPointer)) {
                    const pos = target.value.length;
                    setFieldSelectionRangeSafe(target, pos, pos);
                }
                ensureFieldVisible(target);
                scheduleVirtualKeyboardCaretSync(target);
            }
            return true;
        };

        const setMobileKeyboardMode = (mode, persist = true) => {
            const nextMode = normalizeMobileKeyboardMode(mode);
            state.mobileKeyboard.mode = nextMode;
            state.mobileKeyboard.shift = false;
            state.mobileKeyboard.capsLock = false;
            state.mobileKeyboard.shiftTapAt = 0;
            state.mobileKeyboard.symbols = false;
            if (persist) writeMobileKeyboardMode(nextMode);
            if (getEffectiveMobileKeyboardMode(nextMode) !== 'app') {
                deactivateVirtualKeyboardField({ keepVisible: false });
                restoreAllManagedVirtualKeyboardFields();
                const activeElement = getActiveVirtualKeyboardCandidate();
                if (isTextControlElement(activeElement)) {
                    activeElement.blur();
                }
            }
            syncMobileKeyboardModeButtons();
            if (getEffectiveMobileKeyboardMode(nextMode) === 'app') {
                const activeElement = getActiveVirtualKeyboardCandidate();
                if (activeElement && isVirtualKeyboardField(activeElement)) {
                    activateVirtualKeyboardField(activeElement);
                }
            }
        };

        const handleVirtualKeyboardKey = (rawKey) => {
            const key = String(rawKey || '');
            const field = state.mobileKeyboard.activeField;
            if (!field || !isVirtualKeyboardField(field)) return;
            const numericAllowsNegative = state.mobileKeyboard.layout === 'numeric'
                && fieldAllowsVirtualKeyboardNegative(field);
            const numericAllowsDecimal = state.mobileKeyboard.layout === 'numeric'
                && fieldAllowsVirtualKeyboardDecimal(field);

            if (key === 'left') {
                moveVirtualFieldCursor(field, -1);
                ensureFieldVisible(field);
                return;
            }
            if (key === 'right') {
                moveVirtualFieldCursor(field, 1);
                ensureFieldVisible(field);
                return;
            }

            if (key === 'backspace') {
                removeVirtualFieldCharacter(field);
                ensureFieldVisible(field);
                return;
            }
            if (key === 'clear') {
                field.value = '';
                setFieldSelectionRangeSafe(field, 0, 0);
                dispatchFieldInputEvent(field);
                ensureFieldVisible(field);
                return;
            }
            if (key === 'symbols') {
                state.mobileKeyboard.symbols = true;
                state.mobileKeyboard.shift = false;
                state.mobileKeyboard.capsLock = false;
                state.mobileKeyboard.shiftTapAt = 0;
                renderVirtualKeyboard();
                return;
            }
            if (key === 'letters') {
                state.mobileKeyboard.symbols = false;
                state.mobileKeyboard.shift = false;
                state.mobileKeyboard.capsLock = false;
                state.mobileKeyboard.shiftTapAt = 0;
                renderVirtualKeyboard();
                return;
            }
            if (key === 'shift') {
                const now = Date.now();
                const lastTap = Number(state.mobileKeyboard.shiftTapAt || 0);
                if (state.mobileKeyboard.capsLock) {
                    state.mobileKeyboard.capsLock = false;
                    state.mobileKeyboard.shift = false;
                    state.mobileKeyboard.shiftTapAt = 0;
                    renderVirtualKeyboard();
                    return;
                }
                if (state.mobileKeyboard.shift && lastTap > 0 && (now - lastTap) <= 450) {
                    state.mobileKeyboard.capsLock = true;
                    state.mobileKeyboard.shift = true;
                    state.mobileKeyboard.shiftTapAt = 0;
                    renderVirtualKeyboard();
                    return;
                }
                state.mobileKeyboard.shift = !state.mobileKeyboard.shift;
                state.mobileKeyboard.capsLock = false;
                state.mobileKeyboard.shiftTapAt = state.mobileKeyboard.shift ? now : 0;
                renderVirtualKeyboard();
                return;
            }
            if (key === 'space') {
                insertTextIntoVirtualField(field, ' ');
                ensureFieldVisible(field);
                return;
            }
            if (key === 'enter') {
                submitVirtualFieldEnter(field);
                ensureFieldVisible(field);
                return;
            }

            if (key === '-' && numericAllowsNegative) {
                toggleVirtualFieldNegativeSign(field);
                ensureFieldVisible(field);
                return;
            }

            if (
                state.mobileKeyboard.layout === 'numeric'
                && !/^\d$/.test(key)
                && !(numericAllowsDecimal && (key === '.' || key === ','))
                && !(key === '-' && numericAllowsNegative)
            ) {
                ensureFieldVisible(field);
                return;
            }

            const payload = (state.mobileKeyboard.shift || state.mobileKeyboard.capsLock) && state.mobileKeyboard.layout === 'text'
                ? key.toUpperCase()
                : key;
            insertTextIntoVirtualField(field, payload);
            if (state.mobileKeyboard.shift && !state.mobileKeyboard.capsLock && state.mobileKeyboard.layout === 'text') {
                state.mobileKeyboard.shift = false;
                state.mobileKeyboard.shiftTapAt = 0;
                renderVirtualKeyboard();
            }
            ensureFieldVisible(field);
        };

        const resolveVirtualKeyboardActionTarget = (origin) => {
            const target = isHtmlElement(origin) ? origin : null;
            if (!target || target.closest('.js-app-shell-virtual-keyboard, .js-app-toggle-app-keyboard')) return null;
            const actionTarget = target.closest(
                'button, .btn, a[href], [role="button"], summary, [data-bs-dismiss], [data-bs-toggle]'
            );
            if (!isHtmlElement(actionTarget)) return null;
            if (
                (isButtonElement(actionTarget)
                    || isInputElement(actionTarget)
                    || isSelectElement(actionTarget)
                    || isTextAreaElement(actionTarget))
                && actionTarget.disabled
            ) {
                return null;
            }
            if (actionTarget.getAttribute('aria-disabled') === 'true' || actionTarget.hasAttribute('disabled')) {
                return null;
            }
            return actionTarget;
        };

        let virtualKeyboardPendingTapField = null;
        let virtualKeyboardPendingTapUntil = 0;
        let virtualKeyboardGesturePointerId = null;
        let virtualKeyboardGestureStartX = 0;
        let virtualKeyboardGestureStartY = 0;
        let virtualKeyboardGestureSuppressUntil = 0;
        const virtualKeyboardDragThreshold = 14;
        let virtualKeyboardDragSession = null;

        const restorePendingVirtualKeyboardTapField = () => {
            const pendingField = isTextControlElement(virtualKeyboardPendingTapField)
                ? virtualKeyboardPendingTapField
                : null;
            if (!pendingField || pendingField === state.mobileKeyboard.activeField) return;
            restoreManagedVirtualKeyboardField(pendingField);
        };

        const clearVirtualKeyboardTapIntent = ({ restorePending = false } = {}) => {
            if (restorePending) {
                restorePendingVirtualKeyboardTapField();
            }
            virtualKeyboardPendingTapField = null;
            virtualKeyboardPendingTapUntil = 0;
            virtualKeyboardGesturePointerId = null;
        };

        const registerVirtualKeyboardTapIntent = (field, event = null) => {
            if (!isHtmlElement(field)) return;
            virtualKeyboardPendingTapField = field;
            virtualKeyboardPendingTapUntil = Date.now() + 650;
            const pointerId = Number(event?.pointerId);
            virtualKeyboardGesturePointerId = Number.isFinite(pointerId) ? pointerId : null;
            virtualKeyboardGestureStartX = Number(event?.clientX || 0);
            virtualKeyboardGestureStartY = Number(event?.clientY || 0);
        };

        const suppressVirtualKeyboardTapIntent = (duration = 320) => {
            clearVirtualKeyboardTapIntent({ restorePending: true });
            virtualKeyboardGestureSuppressUntil = Date.now() + Math.max(120, Number(duration) || 0);
        };

        const isVirtualKeyboardTapIntentPending = (field) => (
            isHtmlElement(field)
            && virtualKeyboardPendingTapField === field
            && Date.now() < virtualKeyboardPendingTapUntil
        );

        const isVirtualKeyboardTapSuppressed = () => (
            Date.now() < virtualKeyboardGestureSuppressUntil
        );
        const getEventTargetElement = (event) => (isDomElement(event?.target) ? event.target : null);

        ui.darkButtons.forEach((button) => {
            if (!(button instanceof HTMLButtonElement)) return;
            button.addEventListener('click', () => {
                applyDarkMode(!state.darkMode, { persist: true });
            });
        });

        if (ui.sidebarCompactToggle instanceof HTMLButtonElement) {
            ui.sidebarCompactToggle.addEventListener('click', () => {
                applySidebarCompact(!state.sidebarCompact, { persist: true });
            });
        }

        if (ui.fullscreenToggle instanceof HTMLButtonElement) {
            ui.fullscreenToggle.addEventListener('click', () => {
                toggleFullscreen();
            });
        }

        if (ui.appKeyboardToggle instanceof HTMLButtonElement) {
            ui.appKeyboardToggle.addEventListener('click', () => {
                const currentMode = getEffectiveMobileKeyboardMode(state.mobileKeyboard?.mode);
                setMobileKeyboardMode(currentMode === 'app' ? 'system' : 'app', true);
            });
        }

        ui.hardRefreshButtons.forEach((button) => {
            if (!(button instanceof HTMLButtonElement)) return;
            button.addEventListener('click', () => {
                hardRefreshPage().catch(() => {
                    window.location.reload();
                });
            });
        });

        ui.headerDeviceMenus.forEach((menu) => {
            if (!(menu instanceof HTMLElement)) return;
            const trigger = menu.querySelector('.js-header-device-trigger');
            if (!(trigger instanceof HTMLButtonElement)) return;
            trigger.addEventListener('click', (event) => {
                event.preventDefault();
                const nextExpanded = !menu.classList.contains('is-open');
                collapseHeaderDeviceMenus(nextExpanded ? menu : null);
                syncHeaderDeviceMenu(menu, nextExpanded);
            });
        });

        ui.headerUserMenus.forEach((menu) => {
            if (!(menu instanceof HTMLElement)) return;
            const trigger = menu.querySelector('.js-header-user-trigger');
            if (!(trigger instanceof HTMLButtonElement)) return;
            trigger.addEventListener('click', (event) => {
                event.preventDefault();
                const nextExpanded = !menu.classList.contains('is-open');
                collapseHeaderUserMenus(nextExpanded ? menu : null);
                syncHeaderUserMenu(menu, nextExpanded);
            });
        });

        if (ui.virtualKeyboardHead instanceof HTMLElement) {
            ui.virtualKeyboardHead.addEventListener('pointerdown', (event) => {
                if (!isAppKeyboardModeEnabled() || !(ui.virtualKeyboard instanceof HTMLElement) || ui.virtualKeyboard.hidden) return;
                const target = getEventTargetElement(event);
                if (!target || target.closest('button')) return;
                const rect = ui.virtualKeyboard.getBoundingClientRect();
                const currentFrame = state.mobileKeyboard.frame && typeof state.mobileKeyboard.frame === 'object'
                    ? state.mobileKeyboard.frame
                    : readVirtualKeyboardFrame(getVirtualKeyboardViewportBucket());
                virtualKeyboardDragSession = {
                    pointerId: event.pointerId,
                    startX: Number(event.clientX || 0),
                    startY: Number(event.clientY || 0),
                    originX: Number.isFinite(currentFrame.x) ? Number(currentFrame.x) : Math.round(rect.left || 0),
                    originY: Number.isFinite(currentFrame.y) ? Number(currentFrame.y) : Math.round(rect.top || 0),
                };
                ui.virtualKeyboardHead.setPointerCapture?.(event.pointerId);
                event.preventDefault();
            });
        }

        if (ui.virtualKeyboardBody instanceof HTMLElement) {
            ui.virtualKeyboardBody.addEventListener('pointerdown', (event) => {
                event.preventDefault();
            });
            ui.virtualKeyboardBody.addEventListener('click', (event) => {
                const keyButton = isDomElement(event.target)
                    ? event.target.closest('.js-app-shell-vk-key')
                    : null;
                if (!isHtmlElement(keyButton)) return;
                const pointerActivatedAt = Number(state.mobileKeyboard.pointerActivated || 0);
                if (pointerActivatedAt > 0 && (Date.now() - pointerActivatedAt) < 220) {
                    state.mobileKeyboard.pointerActivated = 0;
                    return;
                }
                state.mobileKeyboard.pointerActivated = 0;
                handleVirtualKeyboardKey(keyButton.dataset.key || '');
            });
        }

        if (ui.virtualKeyboardHide instanceof HTMLButtonElement) {
            ui.virtualKeyboardHide.addEventListener('click', () => {
                deactivateVirtualKeyboardField({ keepVisible: false });
            });
        }
        if (ui.virtualKeyboardExpand instanceof HTMLButtonElement) {
            ui.virtualKeyboardExpand.addEventListener('click', () => {
                toggleVirtualKeyboardExpanded();
            });
        }
        if (ui.virtualKeyboardSizeDown instanceof HTMLButtonElement) {
            ui.virtualKeyboardSizeDown.addEventListener('click', () => {
                stepVirtualKeyboardScale(-0.08);
            });
        }
        if (ui.virtualKeyboardSizeUp instanceof HTMLButtonElement) {
            ui.virtualKeyboardSizeUp.addEventListener('click', () => {
                stepVirtualKeyboardScale(0.08);
            });
        }
        if (ui.virtualKeyboardReset instanceof HTMLButtonElement) {
            ui.virtualKeyboardReset.addEventListener('click', () => {
                resetVirtualKeyboardFrame();
            });
        }

        const handleViewportChange = () => {
            syncSidebarCompactState();
            syncMobileKeyboardModeButtons();
            syncVirtualKeyboardStatus();
            collapseHeaderDeviceMenus();
            collapseHeaderUserMenus();
            if (!isAppKeyboardModeEnabled()) {
                deactivateVirtualKeyboardField({ keepVisible: false });
                restoreAllManagedVirtualKeyboardFields();
                return;
            }
            if (state.mobileKeyboard.activeField) {
                setVirtualKeyboardVisible(true);
            }
            if (state.mobileKeyboard.visible) {
                syncVirtualKeyboardFrame({ persist: true });
            }
            scheduleVirtualKeyboardCaretSync();
        };

        window.addEventListener('resize', handleViewportChange);
        window.addEventListener('orientationchange', handleViewportChange);
        window.visualViewport?.addEventListener('resize', handleViewportChange);
        window.visualViewport?.addEventListener('scroll', handleViewportChange);
        document.addEventListener('click', (event) => {
            const target = getEventTargetElement(event);
            if (target?.closest('.js-header-device-menu')) return;
            if (target?.closest('.js-header-user-menu')) return;
            collapseHeaderDeviceMenus();
            collapseHeaderUserMenus();
        }, true);
        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape') return;
            collapseHeaderDeviceMenus();
            collapseHeaderUserMenus();
        });
        document.addEventListener('fullscreenchange', syncFullscreenButton);
        document.addEventListener('webkitfullscreenchange', syncFullscreenButton);
        document.addEventListener('bis:alert-open-state-changed', () => {
            if (!state.mobileKeyboard.visible) return;
            syncVirtualKeyboardFrame({ persist: false });
        });
        window.addEventListener('storage', (event) => {
            if (event.key === shellFullscreenStorageKey) {
                const enabled = String(event.newValue || '0') === '1';
                applyShellFullscreen(enabled, { persist: false });
                return;
            }
            if (event.key === sidebarCompactStorageKey) {
                const enabled = String(event.newValue || '0') === '1';
                applySidebarCompact(enabled, { persist: false });
                return;
            }
            if (event.key === mobileKeyboardModeStorageKey) {
                setMobileKeyboardMode(event.newValue || 'app', false);
            }
        });

        const handleVirtualKeyboardPointerDown = (event) => {
            const target = getEventTargetElement(event);
            if (!target) return;
            const field = target.closest('input, textarea');
            if (!isAppKeyboardModeEnabled()) {
                if (isHtmlElement(field) && field.dataset.appVkManaged === '1') {
                    restoreManagedVirtualKeyboardField(field);
                }
                return;
            }
            if (target.closest('.js-app-shell-virtual-keyboard')) return;
            if (target.closest('.js-app-toggle-app-keyboard')) return;
            if (isHtmlElement(field) && isVirtualKeyboardField(field)) {
                primeFieldForVirtualKeyboard(field);
                registerVirtualKeyboardTapIntent(field, event);
            }
        };

        const handleVirtualKeyboardPointerMove = (event) => {
            if (virtualKeyboardDragSession && event.pointerId === virtualKeyboardDragSession.pointerId) {
                state.mobileKeyboard.frame = {
                    bucket: getVirtualKeyboardViewportBucket(),
                    x: virtualKeyboardDragSession.originX + Math.round(Number(event.clientX || 0) - virtualKeyboardDragSession.startX),
                    y: virtualKeyboardDragSession.originY + Math.round(Number(event.clientY || 0) - virtualKeyboardDragSession.startY),
                    scale: state.mobileKeyboard.frame?.scale,
                    expanded: Boolean(state.mobileKeyboard.frame?.expanded),
                };
                syncVirtualKeyboardFrame({ persist: false, withRaf: false, reflowMeta: false });
                event.preventDefault();
                return;
            }
            if (!isAppKeyboardModeEnabled()) return;
            if (!Number.isFinite(virtualKeyboardGesturePointerId) || event.pointerId !== virtualKeyboardGesturePointerId) return;
            const deltaX = Math.abs(Number(event.clientX || 0) - virtualKeyboardGestureStartX);
            const deltaY = Math.abs(Number(event.clientY || 0) - virtualKeyboardGestureStartY);
            if (Math.max(deltaX, deltaY) < virtualKeyboardDragThreshold) return;
            suppressVirtualKeyboardTapIntent();
        };

        const handleVirtualKeyboardPointerUp = (event) => {
            if (virtualKeyboardDragSession && event.pointerId === virtualKeyboardDragSession.pointerId) {
                syncVirtualKeyboardFrame({ persist: true });
                virtualKeyboardDragSession = null;
                return;
            }
            if (!Number.isFinite(virtualKeyboardGesturePointerId) || event.pointerId !== virtualKeyboardGesturePointerId) return;
            virtualKeyboardGesturePointerId = null;
        };

        const handleVirtualKeyboardPointerCancel = (event) => {
            if (virtualKeyboardDragSession && event.pointerId === virtualKeyboardDragSession.pointerId) {
                syncVirtualKeyboardFrame({ persist: true });
                virtualKeyboardDragSession = null;
                return;
            }
            if (!Number.isFinite(virtualKeyboardGesturePointerId) || event.pointerId !== virtualKeyboardGesturePointerId) return;
            suppressVirtualKeyboardTapIntent();
        };

        const handleVirtualKeyboardClick = (event) => {
            const target = getEventTargetElement(event);
            if (!target || !isAppKeyboardModeEnabled()) return;
            if (target.closest('.js-app-shell-virtual-keyboard')) return;
            if (target.closest('.js-app-toggle-app-keyboard')) return;
            const actionTarget = resolveVirtualKeyboardActionTarget(target);
            const field = target.closest('input, textarea');
            if (isHtmlElement(field) && isVirtualKeyboardField(field)) {
                if (isVirtualKeyboardTapSuppressed()) return;
                clearVirtualKeyboardTapIntent();
                activateVirtualKeyboardField(field, { fromPointer: true });
                return;
            }
            if (!state.mobileKeyboard.visible) return;
            if (isHtmlElement(actionTarget)) {
                window.setTimeout(() => {
                    if (state.mobileKeyboard.visible) {
                        deactivateVirtualKeyboardField({ keepVisible: false });
                    }
                }, 0);
                return;
            }
            deactivateVirtualKeyboardField({ keepVisible: false });
        };

        const handleVirtualKeyboardFocusIn = (event) => {
            const target = getEventTargetElement(event);
            if (!target) return;
            if (isAppKeyboardModeEnabled() && isVirtualKeyboardField(target)) {
                if (isVirtualKeyboardTapSuppressed() || isVirtualKeyboardTapIntentPending(target)) {
                    return;
                }
                activateVirtualKeyboardField(target, { skipFocus: true });
            }
            window.setTimeout(() => ensureFieldVisible(target), 180);
        };

        const virtualKeyboardBoundDocuments = new WeakSet();
        const virtualKeyboardObservedDocuments = new WeakSet();
        const attachVirtualKeyboardDocument = (keyboardDocument) => {
            if (!hostsVirtualKeyboard || !keyboardDocument || keyboardDocument.nodeType !== 9) return;
            if (virtualKeyboardBoundDocuments.has(keyboardDocument)) return;
            virtualKeyboardBoundDocuments.add(keyboardDocument);
            keyboardDocument.addEventListener('pointerdown', handleVirtualKeyboardPointerDown, true);
            keyboardDocument.addEventListener('pointermove', handleVirtualKeyboardPointerMove, true);
            keyboardDocument.addEventListener('pointerup', handleVirtualKeyboardPointerUp, true);
            keyboardDocument.addEventListener('pointercancel', handleVirtualKeyboardPointerCancel, true);
            keyboardDocument.addEventListener('click', handleVirtualKeyboardClick, true);
            keyboardDocument.addEventListener('focusin', handleVirtualKeyboardFocusIn);

            keyboardDocument.querySelectorAll('iframe').forEach((frame) => attachVirtualKeyboardFrame(frame));
            if (!virtualKeyboardObservedDocuments.has(keyboardDocument) && keyboardDocument.body) {
                virtualKeyboardObservedDocuments.add(keyboardDocument);
                const observer = new MutationObserver((mutations) => {
                    mutations.forEach((mutation) => {
                        mutation.addedNodes.forEach((node) => {
                            if (isIframeElement(node)) {
                                attachVirtualKeyboardFrame(node);
                                return;
                            }
                            if (isDomElement(node)) {
                                node.querySelectorAll?.('iframe').forEach((frame) => attachVirtualKeyboardFrame(frame));
                            }
                        });
                    });
                });
                observer.observe(keyboardDocument.body, { childList: true, subtree: true });
            }
        };

        const attachVirtualKeyboardFrame = (frame) => {
            if (!hostsVirtualKeyboard || !isIframeElement(frame)) return;
            const attachFrameDocument = () => {
                try {
                    const frameDocument = frame.contentDocument;
                    if (!frameDocument || frameDocument === document) return;
                    if (documentHostsOwnVirtualKeyboard(frameDocument)) return;
                    attachVirtualKeyboardDocument(frameDocument);
                } catch {
                    // Ignore cross-origin frames.
                }
            };
            attachFrameDocument();
            if (frame.dataset.appShellKeyboardBridge === '1') return;
            frame.dataset.appShellKeyboardBridge = '1';
            frame.addEventListener('load', attachFrameDocument);
        };

        const setupVirtualKeyboardFrameBridge = () => {
            if (!hostsVirtualKeyboard) return;
            attachVirtualKeyboardDocument(document);
        };

        state.darkMode = readDarkPreference();
        applyDarkMode(state.darkMode, { persist: false });
        applySidebarCompact(readSidebarCompactPreference(), { persist: false });
        applyShellFullscreen(readShellFullscreenPreference(), { persist: false });
        state.mobileKeyboard.frame = readVirtualKeyboardFrame();
        setMobileKeyboardMode(readMobileKeyboardMode(), false);
        setupVirtualKeyboardFrameBridge();
        collapseHeaderDeviceMenus();
        collapseHeaderUserMenus();
        syncFullscreenButton();
        syncVirtualKeyboardStatus();
        syncVirtualKeyboardSpace();
    }
}
