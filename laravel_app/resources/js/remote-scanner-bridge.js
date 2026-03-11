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
    const shouldEnableBridge = Boolean(posRoot || (appRoot && !forceMobileMode));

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

        const isEditableTarget = (node) => {
            if (!(node instanceof Element)) return false;
            if (node instanceof HTMLTextAreaElement) {
                return !node.disabled && !node.readOnly;
            }
            if (node instanceof HTMLInputElement) {
                const type = String(node.type || 'text').toLowerCase();
                const allowed = ['text', 'search', 'tel', 'url', 'email', 'number'];
                return allowed.includes(type) && !node.disabled && !node.readOnly;
            }
            if (node instanceof HTMLElement && node.isContentEditable) {
                return true;
            }
            return false;
        };

        const resolveRemoteScanTarget = (node) => {
            if (!(node instanceof Element)) return false;
            if (node instanceof HTMLInputElement && node.classList.contains('js-pos-code-input')) {
                return 'sku';
            }
            if (node instanceof HTMLInputElement && node.classList.contains('js-pos-product-search')) {
                return 'search';
            }
            const explicitTarget = String(node.getAttribute('data-remote-scan-target') || '').trim().toLowerCase();
            if (explicitTarget === 'sku') return 'sku';
            if (explicitTarget === 'search') return 'search';
            if (explicitTarget === 'allow') return 'search';
            return null;
        };

        const insertCodeInActiveElement = (code) => {
            const value = String(code || '').trim();
            if (value === '') return false;

            const active = document.activeElement;
            if (!isEditableTarget(active)) return false;

            if (active instanceof HTMLInputElement || active instanceof HTMLTextAreaElement) {
                const targetMode = resolveRemoteScanTarget(active);
                if (!targetMode) {
                    return false;
                }
                active.value = value;
                const cursor = value.length;
                active.setSelectionRange(cursor, cursor);
                active.dispatchEvent(new Event('input', { bubbles: true }));
                const shouldSubmit = targetMode === 'sku'
                    || String(active.getAttribute('data-remote-scan-submit') || '').trim().toLowerCase() === 'enter';
                if (shouldSubmit) {
                    active.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', code: 'Enter', bubbles: true }));
                    active.dispatchEvent(new KeyboardEvent('keyup', { key: 'Enter', code: 'Enter', bubbles: true }));
                    active.dispatchEvent(new Event('change', { bubbles: true }));
                }
                return true;
            }

            return false;
        };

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
            if (state.equipoId === null) {
                schedulePoll(2500);
                return;
            }
            if (document.visibilityState === 'hidden') {
                schedulePoll(3000);
                return;
            }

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
                    schedulePoll(state.errorStreak > 3 ? 5000 : 2000);
                    return;
                }

                state.authErrorStreak = 0;
                state.authBlocked = false;
                state.authNotified = false;
                const payload = await response.json();
                const sessionState = String(payload?.session?.estado || '').trim().toLowerCase();
                const activeSessionId = Number(payload?.session?.id || 0);
                if (sessionState !== 'conectado' || activeSessionId <= 0) {
                    state.lastSessionId = null;
                    state.errorStreak = 0;
                    schedulePoll(1200);
                    return;
                }

                const events = Array.isArray(payload?.events) ? payload.events : [];
                state.lastSessionId = activeSessionId;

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
