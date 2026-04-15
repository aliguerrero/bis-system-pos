const normalizeAppUrl = (rawUrl) => {
    const value = String(rawUrl || '').trim();
    if (value === '') return '';
    try {
        const parsed = new URL(value, window.location.href);
        const current = new URL(window.location.href);
        if (parsed.origin !== current.origin) {
            return `${current.origin}${parsed.pathname}${parsed.search}${parsed.hash}`;
        }
        return parsed.toString();
    } catch {
        return value;
    }
};

const remoteEventsUrl = normalizeAppUrl(document.body?.dataset.remoteEventsUrl || '');

if (remoteEventsUrl !== '') {
    const appRoot = document.getElementById('remote-scanner-app');
    const posRoot = document.getElementById('ventas-pos-app');
    const forceMobileMode = appRoot && String(appRoot.dataset.mobileMode || '0') === '1';
    const isAdminShell = document.body instanceof HTMLBodyElement && document.body.classList.contains('app-body');
    const shouldEnableBridge = Boolean((isAdminShell || posRoot || appRoot) && !forceMobileMode);

    if (!forceMobileMode && shouldEnableBridge) {
        const EQUIPO_STORAGE_KEY = 'bis_remote_scanner_equipo_id';
        const POS_DEVICE_STORAGE_KEY = 'bis_pos_device_token_v1';

        const readEquipoId = () => {
            try {
                const raw = String(window.localStorage.getItem(EQUIPO_STORAGE_KEY) || '').trim();
                const id = Number.parseInt(raw, 10);
                return Number.isFinite(id) && id > 0 ? id : null;
            } catch {
                return null;
            }
        };

        const state = {
            afterId: 0,
            timer: null,
            paused: false,
            disabled: false,
            polling: false,
            errorStreak: 0,
            authErrorStreak: 0,
            authBlocked: false,
            authNotified: false,
            equipoId: readEquipoId(),
            deviceToken: '',
            lastSessionId: null,
            lastFocusedTarget: null,
        };
        const authDebug = (scope, detail = {}) => {
            try {
                // Debug temporal para rastrear 401 del bridge de lector remoto.
                console.debug('[BIS AUTH DEBUG][remote-bridge]', {
                    scope,
                    at: new Date().toISOString(),
                    href: window.location.href,
                    visibility: document.visibilityState,
                    ...detail,
                });
            } catch {
                // Ignore console issues.
            }
        };

        const isElementNode = (node) => Boolean(node && typeof node === 'object' && node.nodeType === 1);
        const getNodeTag = (node) => (isElementNode(node) ? String(node.tagName || '').trim().toLowerCase() : '');
        const isInputElement = (node) => getNodeTag(node) === 'input';
        const isTextAreaElement = (node) => getNodeTag(node) === 'textarea';
        const isVirtualKeyboardManagedField = (node) => isElementNode(node)
            && (
                String(node.dataset?.appVkManaged || '0') === '1'
                || String(node.dataset?.posVkManaged || '0') === '1'
            );
        const isEditableTarget = (node) => {
            if (!isElementNode(node)) return false;
            if (isTextAreaElement(node)) {
                return !node.disabled && (!node.readOnly || isVirtualKeyboardManagedField(node));
            }
            if (isInputElement(node)) {
                const type = String(node.type || 'text').toLowerCase();
                const allowed = ['text', 'search', 'tel', 'url', 'email', 'number'];
                return allowed.includes(type) && !node.disabled && (!node.readOnly || isVirtualKeyboardManagedField(node));
            }
            if (node.isContentEditable === true) {
                return true;
            }
            return false;
        };

        const isIframeElement = (node) => getNodeTag(node) === 'iframe';

        const trackedDocuments = new WeakSet();
        const trackedFrames = new WeakSet();
        const indicatorNode = document.querySelector('.js-header-remote-reader-indicator');

        const setHeaderIndicator = (status, meta = {}) => {
            if (!(indicatorNode instanceof HTMLElement)) {
                return;
            }

            const nextStatus = String(status || '').trim().toLowerCase() === 'connected'
                ? 'connected'
                : 'disconnected';
            const equipoLabel = String(meta?.equipoLabel || '').trim();
            const sessionLabel = nextStatus === 'connected'
                ? 'Lector remoto conectado'
                : 'Lector remoto desconectado';
            const detail = equipoLabel !== '' ? ` en ${equipoLabel}` : '';
            const accessibleLabel = `${sessionLabel}${detail}`;

            indicatorNode.classList.toggle('is-connected', nextStatus === 'connected');
            indicatorNode.classList.toggle('is-disconnected', nextStatus !== 'connected');
            indicatorNode.dataset.remoteReaderState = nextStatus;
            indicatorNode.setAttribute('title', accessibleLabel);
            indicatorNode.setAttribute('aria-label', accessibleLabel);
        };

        const rememberFocusedTarget = (node) => {
            if (isEditableTarget(node)) {
                state.lastFocusedTarget = node;
            }
        };

        const attachFrameTracking = (frame) => {
            if (!isIframeElement(frame) || trackedFrames.has(frame)) {
                return;
            }

            trackedFrames.add(frame);
            const bindFrameDocument = () => {
                try {
                    const frameDocument = frame.contentDocument;
                    if (frameDocument?.nodeType === 9) {
                        attachDocumentTracking(frameDocument);
                    }
                } catch {
                    // Ignore cross-origin frames.
                }
            };

            frame.addEventListener('load', bindFrameDocument);
            bindFrameDocument();
        };

        const attachDocumentTracking = (ownerDocument) => {
            if (!ownerDocument || ownerDocument.nodeType !== 9 || trackedDocuments.has(ownerDocument)) {
                return;
            }

            trackedDocuments.add(ownerDocument);
            ownerDocument.addEventListener('focusin', (event) => {
                rememberFocusedTarget(event.target);
            }, true);

            ownerDocument.querySelectorAll('iframe').forEach((frame) => {
                attachFrameTracking(frame);
            });
        };

        const ensureDocumentTracking = () => {
            attachDocumentTracking(document);
            document.querySelectorAll('iframe').forEach((frame) => {
                attachFrameTracking(frame);
            });
        };

        const getDeepActiveEditable = (ownerDocument) => {
            if (!ownerDocument || ownerDocument.nodeType !== 9) {
                return null;
            }

            const active = ownerDocument.activeElement;
            if (isEditableTarget(active)) {
                return active;
            }

            if (isIframeElement(active)) {
                try {
                    const nested = getDeepActiveEditable(active.contentDocument);
                    if (nested) {
                        return nested;
                    }
                } catch {
                    // Ignore cross-origin frames.
                }
            }

            for (const frame of ownerDocument.querySelectorAll('iframe')) {
                if (!isIframeElement(frame)) continue;
                try {
                    const nested = getDeepActiveEditable(frame.contentDocument);
                    if (nested) {
                        return nested;
                    }
                } catch {
                    // Ignore cross-origin frames.
                }
            }

            return null;
        };

        const resolveRemoteScanTarget = (node) => {
            if (!isElementNode(node)) return false;
            if (isInputElement(node) && node.classList.contains('js-pos-code-input')) {
                return 'sku';
            }
            if (isInputElement(node) && node.classList.contains('js-pos-product-search')) {
                return 'search';
            }
            const explicitTarget = String(node.getAttribute('data-remote-scan-target') || '').trim().toLowerCase();
            if (explicitTarget === 'off' || explicitTarget === 'ignore' || explicitTarget === 'disabled') {
                return null;
            }
            if (explicitTarget === 'sku') return 'sku';
            if (explicitTarget === 'search') return 'search';
            if (explicitTarget === 'replace') return 'replace';
            if (explicitTarget === 'field') return 'field';
            if (explicitTarget === 'allow') return 'replace';
            return 'replace';
        };

        const canUseTextSelection = (input) => {
            if (!isInputElement(input) && !isTextAreaElement(input)) {
                return false;
            }
            if (isTextAreaElement(input)) {
                return true;
            }
            const inputType = String(input.type || 'text').trim().toLowerCase();
            return !['number', 'range', 'date', 'datetime-local', 'month', 'time', 'week', 'color'].includes(inputType);
        };

        const insertIntoTextControl = (control, value, mode) => {
            const nextMode = String(mode || 'field').trim().toLowerCase();
            if (!canUseTextSelection(control) || ['sku', 'search', 'replace'].includes(nextMode)) {
                control.value = value;
                const cursor = value.length;
                if (typeof control.setSelectionRange === 'function' && canUseTextSelection(control)) {
                    try {
                        control.setSelectionRange(cursor, cursor);
                    } catch {
                        // Ignore unsupported input types.
                    }
                }
                return;
            }

            const start = Number.isFinite(control.selectionStart) ? Number(control.selectionStart) : control.value.length;
            const end = Number.isFinite(control.selectionEnd) ? Number(control.selectionEnd) : start;
            if (typeof control.setRangeText === 'function') {
                try {
                    control.setRangeText(value, start, end, 'end');
                    return;
                } catch {
                    // Fallback to manual merge below.
                }
            }

            const baseValue = String(control.value || '');
            const nextValue = `${baseValue.slice(0, start)}${value}${baseValue.slice(end)}`;
            control.value = nextValue;
            const cursor = start + value.length;
            if (typeof control.setSelectionRange === 'function') {
                try {
                    control.setSelectionRange(cursor, cursor);
                } catch {
                    // Ignore unsupported input types.
                }
            }
        };

        const insertIntoContentEditable = (element, value, mode) => {
            if (!isElementNode(element) || element.isContentEditable !== true) {
                return false;
            }

            const nextMode = String(mode || 'replace').trim().toLowerCase();
            if (nextMode !== 'field') {
                element.textContent = value;
                return true;
            }

            const ownerWindow = element.ownerDocument?.defaultView || window;
            const selection = typeof ownerWindow.getSelection === 'function'
                ? ownerWindow.getSelection()
                : null;
            if (!selection || selection.rangeCount === 0) {
                element.focus();
                try {
                    return ownerWindow.document?.execCommand?.('insertText', false, value) !== false;
                } catch {
                    return false;
                }
            }

            const range = selection.getRangeAt(0);
            range.deleteContents();
            const textNode = element.ownerDocument.createTextNode(value);
            range.insertNode(textNode);
            range.setStartAfter(textNode);
            range.collapse(true);
            selection.removeAllRanges();
            selection.addRange(range);
            return true;
        };

        const insertCodeInActiveElement = (code) => {
            const value = String(code || '').trim();
            if (value === '') return false;

            ensureDocumentTracking();
            const active = getDeepActiveEditable(document);
            if (active) {
                rememberFocusedTarget(active);
            }
            const fallback = state.lastFocusedTarget && state.lastFocusedTarget.isConnected
                && isEditableTarget(state.lastFocusedTarget)
                ? state.lastFocusedTarget
                : null;
            const target = active || fallback;
            if (!isEditableTarget(target)) return false;

            if (typeof target.focus === 'function') {
                try {
                    target.focus({ preventScroll: true });
                } catch {
                    target.focus();
                }
            }

            if (isInputElement(target) || isTextAreaElement(target)) {
                const targetMode = resolveRemoteScanTarget(target);
                if (!targetMode) {
                    return false;
                }
                insertIntoTextControl(target, value, targetMode);
                const ownerWindow = target.ownerDocument?.defaultView || window;
                const OwnerEvent = ownerWindow.Event || Event;
                const OwnerKeyboardEvent = ownerWindow.KeyboardEvent || KeyboardEvent;
                target.dispatchEvent(new OwnerEvent('input', { bubbles: true }));
                target.dispatchEvent(new OwnerEvent('change', { bubbles: true }));
                const shouldSubmit = targetMode === 'sku'
                    || String(target.getAttribute('data-remote-scan-submit') || '').trim().toLowerCase() === 'enter';
                if (shouldSubmit) {
                    target.dispatchEvent(new OwnerKeyboardEvent('keydown', { key: 'Enter', code: 'Enter', bubbles: true }));
                    target.dispatchEvent(new OwnerKeyboardEvent('keyup', { key: 'Enter', code: 'Enter', bubbles: true }));
                }
                return true;
            }

            if (target.isContentEditable === true) {
                const targetMode = resolveRemoteScanTarget(target);
                if (!targetMode) {
                    return false;
                }
                const inserted = insertIntoContentEditable(target, value, targetMode);
                if (inserted) {
                    const ownerWindow = target.ownerDocument?.defaultView || window;
                    const OwnerEvent = ownerWindow.Event || Event;
                    target.dispatchEvent(new OwnerEvent('input', { bubbles: true }));
                    target.dispatchEvent(new OwnerEvent('change', { bubbles: true }));
                }
                return inserted;
            }

            return false;
        };

        setHeaderIndicator('disconnected');

        const setEquipoId = (equipoId) => {
            const id = Number.parseInt(String(equipoId || '0'), 10);
            state.equipoId = Number.isFinite(id) && id > 0 ? id : null;
            if (state.authBlocked && !state.disabled) {
                authDebug('setEquipoId.unblock', {
                    equipoId: state.equipoId,
                    authErrorStreak: Number(state.authErrorStreak || 0),
                });
                state.authBlocked = false;
                state.authErrorStreak = 0;
                state.authNotified = false;
                state.paused = false;
                schedulePoll(250);
            }
            try {
                if (state.equipoId === null) {
                    window.localStorage.removeItem(EQUIPO_STORAGE_KEY);
                } else {
                    window.localStorage.setItem(EQUIPO_STORAGE_KEY, String(state.equipoId));
                }
            } catch {
                // Ignore storage errors.
            }
        };

        const createDeviceToken = () => {
            const source = `${Date.now().toString(36)}-${Math.random().toString(36).slice(2)}-${Math.random().toString(36).slice(2)}`;
            return source.replace(/[^A-Za-z0-9._:-]/g, '').slice(0, 64);
        };

        const ensureDeviceToken = () => {
            if (state.deviceToken && /^[A-Za-z0-9._:-]{24,128}$/.test(state.deviceToken)) {
                return state.deviceToken;
            }

            const fromHtml = document.getElementById('ventas-pos-app')?.dataset.equipoToken || '';
            const cleanHtmlToken = String(fromHtml).trim();
            if (cleanHtmlToken !== '') {
                state.deviceToken = cleanHtmlToken;
                try {
                    window.localStorage.setItem(POS_DEVICE_STORAGE_KEY, cleanHtmlToken);
                } catch {
                    // Ignore storage errors.
                }
                return cleanHtmlToken;
            }

            let token = '';
            try {
                token = String(window.localStorage.getItem(POS_DEVICE_STORAGE_KEY) || '').trim();
            } catch {
                token = '';
            }
            if (!/^[A-Za-z0-9._:-]{24,128}$/.test(token)) {
                token = createDeviceToken().padEnd(24, 'x').slice(0, 48);
                try {
                    window.localStorage.setItem(POS_DEVICE_STORAGE_KEY, token);
                } catch {
                    // Ignore storage errors.
                }
            }
            state.deviceToken = token;
            return token;
        };

        const schedulePoll = (delayMs = 1500) => {
            if (state.disabled) {
                if (state.timer) {
                    window.clearTimeout(state.timer);
                    state.timer = null;
                }
                return;
            }
            if (state.timer) {
                window.clearTimeout(state.timer);
                state.timer = null;
            }
            state.timer = window.setTimeout(poll, Math.max(300, delayMs));
        };

        const handleEvent = (eventRow) => {
            const code = String(eventRow?.codigo || '').trim();
            if (code === '') return;

            const inserted = insertCodeInActiveElement(code);
            window.dispatchEvent(new CustomEvent('bis:remote-scan', {
                detail: {
                    id: Number(eventRow?.id || 0),
                    session_id: Number(eventRow?.session_id || 0),
                    code,
                    symbology: String(eventRow?.simbologia || '').trim() || null,
                    inserted,
                    received_at: eventRow?.recibido_en || null,
                },
            }));
        };

        const poll = async () => {
            if (state.disabled) {
                if (state.timer) {
                    window.clearTimeout(state.timer);
                    state.timer = null;
                }
                return;
            }
            if (state.paused || state.polling) {
                schedulePoll(1500);
                return;
            }
            if (document.visibilityState === 'hidden') {
                schedulePoll(3000);
                return;
            }

            ensureDocumentTracking();
            state.polling = true;
            try {
                const params = new URLSearchParams();
                params.set('after_id', String(state.afterId));
                if (state.equipoId !== null) {
                    params.set('equipo_id', String(state.equipoId));
                }
                const requestUrl = `${remoteEventsUrl}?${params.toString()}`;

                const response = await fetch(requestUrl, {
                    method: 'GET',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-POS-EQUIPO': ensureDeviceToken(),
                    },
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    if ([401, 403].includes(response.status)) {
                        state.authErrorStreak += 1;
                        setHeaderIndicator('disconnected');
                        authDebug('poll.unauthorized', {
                            requestUrl,
                            responseStatus: Number(response.status || 0),
                            responseUrl: String(response.url || ''),
                            equipoId: state.equipoId,
                            afterId: Number(state.afterId || 0),
                            authErrorStreak: Number(state.authErrorStreak || 0),
                            authBlockedBefore: Boolean(state.authBlocked),
                            disabled: Boolean(state.disabled),
                        });
                        state.authBlocked = true;
                        state.paused = true;
                        if (state.timer) {
                            window.clearTimeout(state.timer);
                            state.timer = null;
                        }
                        if (!state.authNotified) {
                            state.authNotified = true;
                            window.dispatchEvent(new CustomEvent('bis:remote-auth', {
                                detail: {
                                    status: Number(response.status || 0),
                                    source: 'remote-scanner-bridge',
                                },
                            }));
                        }
                        return;
                    }
                    if (response.status === 404) {
                        setHeaderIndicator('disconnected');
                        authDebug('poll.not-found', {
                            requestUrl,
                            responseStatus: Number(response.status || 0),
                            responseUrl: String(response.url || ''),
                            equipoId: state.equipoId,
                            afterId: Number(state.afterId || 0),
                        });
                        state.disabled = true;
                        state.paused = true;
                        if (state.timer) {
                            window.clearTimeout(state.timer);
                            state.timer = null;
                        }
                        window.dispatchEvent(new CustomEvent('bis:remote-auth', {
                            detail: {
                                status: Number(response.status || 0),
                                source: 'remote-scanner-bridge',
                            },
                        }));
                        return;
                    }
                    state.errorStreak += 1;
                    setHeaderIndicator('disconnected');
                    schedulePoll(state.errorStreak > 3 ? 5000 : 2000);
                    return;
                }

                state.authErrorStreak = 0;
                state.authBlocked = false;
                state.authNotified = false;
                const payload = await response.json();
                const payloadEquipoId = Number(payload?.equipo?.id || 0);
                const equipoLabel = [
                    String(payload?.equipo?.codigo || '').trim(),
                    String(payload?.equipo?.nombre || '').trim(),
                ].filter((part) => part !== '').join(' | ');
                if (payloadEquipoId > 0 && payloadEquipoId !== state.equipoId) {
                    setEquipoId(payloadEquipoId);
                }
                const sessionState = String(payload?.session?.estado || '').trim().toLowerCase();
                const activeSessionId = Number(payload?.session?.id || 0);
                if (sessionState !== 'conectado' || activeSessionId <= 0) {
                    state.lastSessionId = null;
                    state.errorStreak = 0;
                    setHeaderIndicator('disconnected', { equipoLabel });
                    schedulePoll(1200);
                    return;
                }

                const events = Array.isArray(payload?.events) ? payload.events : [];
                state.lastSessionId = activeSessionId;
                setHeaderIndicator('connected', { equipoLabel });

                events.forEach((row) => {
                    const eventId = Number(row?.id || 0);
                    if (eventId > state.afterId) {
                        state.afterId = eventId;
                    }
                    const rowSessionId = Number(row?.session_id || 0);
                    if (rowSessionId === activeSessionId) {
                        handleEvent(row);
                    }
                });

                state.errorStreak = 0;
                schedulePoll(events.length > 0 ? 350 : 1200);
            } catch (error) {
                authDebug('poll.exception', {
                    message: error instanceof Error ? error.message : 'unknown-error',
                    equipoId: state.equipoId,
                    afterId: Number(state.afterId || 0),
                    errorStreak: Number(state.errorStreak || 0),
                });
                state.errorStreak += 1;
                setHeaderIndicator('disconnected');
                schedulePoll(state.errorStreak > 2 ? 4500 : 2200);
            } finally {
                state.polling = false;
            }
        };

        window.BISRemoteScanner = {
            setEquipoId,
            getEquipoId: () => state.equipoId,
            pause: () => { state.paused = true; },
            resume: () => {
                if (state.disabled) return;
                if (state.authBlocked) {
                    authDebug('resume.clear-auth-block', {
                        equipoId: state.equipoId,
                        authErrorStreak: Number(state.authErrorStreak || 0),
                    });
                    state.authBlocked = false;
                    state.authErrorStreak = 0;
                    state.authNotified = false;
                }
                state.paused = false;
                schedulePoll(200);
            },
            status: () => ({
                afterId: state.afterId,
                equipoId: state.equipoId,
                polling: state.polling,
                errorStreak: state.errorStreak,
                sessionId: state.lastSessionId,
                disabled: state.disabled,
                authBlocked: state.authBlocked,
            }),
        };

        schedulePoll(900);
    }
}
