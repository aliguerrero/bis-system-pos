import QRCode from 'qrcode';
import { playScannerSound } from './scanner-sound';

const initLectorRemotoModule = (scope = document) => {
    const root = scope.querySelector('#remote-scanner-app');
    if (!(root instanceof HTMLElement) || root.dataset.moduleReady === '1') {
        return;
    }
    root.dataset.moduleReady = '1';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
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
    const urls = {
        equipos: String(root.dataset.equiposUrl || ''),
        createSession: String(root.dataset.sessionCreateUrl || ''),
        status: String(root.dataset.sessionStatusUrl || ''),
        closeSession: String(root.dataset.sessionCloseUrl || ''),
        connect: String(root.dataset.connectUrl || ''),
        heartbeat: String(root.dataset.heartbeatUrl || ''),
        scan: String(root.dataset.scanUrl || ''),
        disconnect: String(root.dataset.disconnectUrl || ''),
        dashboard: String(root.dataset.dashboardUrl || ''),
    };
    Object.keys(urls).forEach((key) => {
        urls[key] = normalizeAppUrl(urls[key]);
    });

    const queryAll = (selector) => Array.from(root.querySelectorAll(selector));

    const ui = {
        modeSwitch: root.querySelector('.js-remote-mode-switch'),
        modeButtons: Array.from(root.querySelectorAll('.js-remote-mode-btn')),
        equipoSelect: root.querySelector('.js-remote-equipo-select'),
        refreshEquipos: queryAll('.js-remote-refresh-equipos'),
        createSession: queryAll('.js-remote-create-session'),
        closeSession: queryAll('.js-remote-close-session'),
        openPairCenter: queryAll('.js-remote-open-pair-center'),
        openReader: queryAll('.js-remote-open-reader'),
        pairCenterModal: root.querySelector('#remotePairCenterModal'),
        readerModal: root.querySelector('#remoteReaderModal'),
        sessionStatus: queryAll('.js-remote-session-status'),
        sessionStatusSummary: queryAll('.js-remote-session-status-summary'),
        pairCode: root.querySelector('.js-remote-pair-code'),
        pairExpire: root.querySelector('.js-remote-pair-expire'),
        pairUrl: root.querySelector('.js-remote-pair-url'),
        pairQr: root.querySelector('.js-remote-pair-qr'),
        copyLink: queryAll('.js-remote-copy-link'),
        linkedDevice: queryAll('.js-remote-linked-device'),
        linkedDeviceSummary: queryAll('.js-remote-linked-device-summary'),
        heartbeatLabel: queryAll('.js-remote-heartbeat-label'),
        heartbeatSummary: queryAll('.js-remote-heartbeat-summary'),
        eventsList: root.querySelector('.js-remote-events-list'),
        eventsCount: queryAll('.js-remote-events-count'),
        eventsCountSummary: queryAll('.js-remote-events-count-summary'),
        equipoLabel: queryAll('.js-remote-equipo-label'),
        mobileStatus: queryAll('.js-remote-mobile-status'),
        mobileToken: root.querySelector('.js-remote-enlace-token'),
        mobileScanQr: root.querySelector('.js-remote-scan-link-qr'),
        manualToggle: root.querySelector('.js-remote-manual-toggle'),
        manualWrap: root.querySelector('.js-remote-manual-wrap'),
        mobileConnect: root.querySelector('.js-remote-mobile-connect'),
        mobileDisconnect: root.querySelector('.js-remote-mobile-disconnect'),
        readerExit: root.querySelector('.js-remote-reader-exit'),
        mobileList: root.querySelector('.js-remote-mobile-list'),
        mobileCount: root.querySelector('.js-remote-mobile-count'),
        cameraVideo: root.querySelector('.js-remote-camera-video'),
        cameraWrap: root.querySelector('.js-remote-camera-wrap'),
        cameraRefocus: root.querySelector('.js-remote-camera-refocus'),
        cameraStatus: root.querySelector('.js-remote-camera-status'),
        cameraToggle: root.querySelector('.js-remote-camera-toggle'),
        cameraTorch: root.querySelector('.js-remote-camera-torch'),
        cameraAutoOff: root.querySelector('.js-remote-camera-off-min'),
    };

    const STORAGE = {
        equipoId: 'bis_remote_scanner_equipo_id',
        mobileToken: 'bis_remote_scanner_mobile_token',
    };

    const state = {
        mobileMode: String(root.dataset.mobileMode || '0') === '1',
        uiMode: String(root.dataset.initialMode || '').trim().toLowerCase() === 'mobile' ? 'mobile' : 'desktop',
        initialToken: String(root.dataset.initialEnlace || '').trim(),
        initialCode: String(root.dataset.initialCodigo || '').trim(),
        heartbeatTimeout: Math.max(30, Number.parseInt(String(root.dataset.heartbeatTimeout || '90'), 10) || 90),
        currentEquipoId: Number.parseInt(String(root.dataset.defaultEquipoId || '0'), 10) || 0,
        currentEquipoCode: String(root.dataset.defaultEquipoCodigo || '').trim(),
        currentEquipoName: String(root.dataset.defaultEquipoNombre || '').trim(),
        currentEquipoLabel: String(root.dataset.defaultEquipoLabel || '').trim(),
        statusTimer: null,
        statusBusy: false,
        fullscreenRetryBound: false,
        fullscreenRetryHandler: null,
        activeSession: null,
        scanner: {
            detector: null,
            stream: null,
            track: null,
            timer: null,
            running: false,
            mode: 'scan',
            sending: false,
            stableCode: '',
            stableHits: 0,
            lastAcceptedCode: '',
            lastAcceptedAt: 0,
            lastAttemptAt: 0,
            minGapMs: 300,
            sameCodeCooldownMs: 1200,
            autoOffTimer: null,
            torchEnabled: false,
            torchSupported: false,
        },
        mobile: {
            connected: false,
            sessionId: 0,
            readerToken: '',
            heartbeatTimer: null,
            heartbeatRetryTimer: null,
            heartbeatFailures: 0,
            heartbeatGraceUntil: 0,
            scans: [],
        },
    };

    const uiElements = (targets) => {
        if (Array.isArray(targets)) {
            return targets.filter((target) => target instanceof HTMLElement);
        }
        return targets instanceof HTMLElement ? [targets] : [];
    };

    const setTextContent = (targets, text) => {
        uiElements(targets).forEach((element) => {
            element.textContent = text;
        });
    };

    const modalApi = () => window.bootstrap?.Modal || null;

    const getPairCenterModal = () => {
        if (!(ui.pairCenterModal instanceof HTMLElement)) return null;
        const Modal = modalApi();
        return Modal?.getOrCreateInstance(ui.pairCenterModal);
    };

    const getReaderModal = () => {
        if (!(ui.readerModal instanceof HTMLElement)) return null;
        const Modal = modalApi();
        return Modal?.getOrCreateInstance(ui.readerModal, {
            backdrop: 'static',
            keyboard: false,
        });
    };

    const showPairCenterModal = () => {
        getPairCenterModal()?.show();
    };

    const cleanupReaderInlineMode = () => {
        if (!(ui.readerModal instanceof HTMLElement)) return;
        ui.readerModal.classList.remove('is-mobile-inline-reader', 'show');
        ui.readerModal.style.removeProperty('display');
        ui.readerModal.setAttribute('aria-hidden', 'true');
        ui.readerModal.removeAttribute('aria-modal');
        ui.readerModal.removeAttribute('role');
    };

    const showReaderInlineMode = () => {
        if (!(ui.readerModal instanceof HTMLElement)) return;
        ui.readerModal.classList.add('is-mobile-inline-reader', 'show');
        ui.readerModal.style.display = 'block';
        ui.readerModal.removeAttribute('aria-hidden');
        ui.readerModal.setAttribute('aria-modal', 'true');
        ui.readerModal.setAttribute('role', 'dialog');
        document.body?.classList.remove('modal-open');
        document.body?.style.removeProperty('overflow');
        document.body?.style.removeProperty('padding-right');
        document.querySelectorAll('.modal-backdrop').forEach((node) => node.remove());
    };

    const showReaderModal = () => {
        if (state.mobileMode) {
            showReaderInlineMode();
            return;
        }
        getReaderModal()?.show();
    };

    const hideReaderModal = () => {
        if (state.mobileMode) {
            cleanupReaderInlineMode();
            return;
        }
        getReaderModal()?.hide();
    };

    const syncEquipoLabel = () => {
        const fallbackLabel = state.currentEquipoLabel !== ''
            ? state.currentEquipoLabel
            : 'Equipo no resuelto';
        setTextContent(ui.equipoLabel, fallbackLabel);
    };

    const alertApi = () => window.BISAlerts || null;
    const toast = (type, message) => {
        if (!message) return;
        const api = alertApi();
        if (api?.toast) {
            api.toast(type, message);
        }
    };
    const authDebug = (scope, detail = {}) => {
        try {
            // Debug temporal para rastrear 401 en la vista de lector remoto.
            console.debug('[BIS AUTH DEBUG][inventario-lector]', {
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

    const confirmAction = async (title, text) => {
        const api = alertApi();
        if (!api?.confirm) {
            return false;
        }
        const result = await api.confirm({
            icon: 'warning',
            title,
            text,
            showCancelButton: true,
            confirmButtonText: 'Si, continuar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#1f4fd7',
            cancelButtonColor: '#64748b',
        });
        return Boolean(result?.isConfirmed);
    };

    const escapeHtml = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const mobileLike = () => {
        if (state.mobileMode) return true;
        if (window.matchMedia('(max-width: 991.98px)').matches) return true;
        const ua = String(navigator.userAgent || '').toLowerCase();
        return /(iphone|ipad|android|mobile)/.test(ua);
    };

    const touchLike = () => {
        if (Number(navigator.maxTouchPoints || 0) > 0) return true;
        if (window.matchMedia('(pointer: coarse)').matches) return true;
        if (window.matchMedia('(any-pointer: coarse)').matches) return true;
        return false;
    };

    const shouldUseReaderFullscreen = () => state.mobileMode || (mobileLike() && touchLike());

    const shouldRequestNativeFullscreen = () => !state.mobileMode && mobileLike() && touchLike();

    const canRequestNativeFullscreen = () => {
        const target = document.documentElement;
        return Boolean(target && typeof target.requestFullscreen === 'function');
    };

    const setUiModeButtons = (mode) => {
        if (!Array.isArray(ui.modeButtons)) return;
        ui.modeButtons.forEach((button) => {
            if (!(button instanceof HTMLButtonElement)) return;
            const buttonMode = String(button.dataset.remoteMode || '').trim().toLowerCase();
            const active = buttonMode === mode;
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-selected', active ? 'true' : 'false');
        });
    };

    const setUiMode = (requestedMode) => {
        const forcedMobile = state.mobileMode;
        const nextMode = forcedMobile
            ? 'mobile'
            : (String(requestedMode || '').trim().toLowerCase() === 'mobile' ? 'mobile' : 'desktop');

        state.uiMode = nextMode;
        root.dataset.uiMode = nextMode;
        setUiModeButtons(nextMode);
        return nextMode;
    };

    const applyReaderFullscreen = (enabled) => {
        if (!enabled) {
            document.body?.classList.remove('app-body-remote-mobile');
            return;
        }
        if (!shouldUseReaderFullscreen()) {
            return;
        }
        document.body?.classList.add('app-body-remote-mobile');
    };

    const requestNativeFullscreen = async () => {
        if (!shouldRequestNativeFullscreen() || !canRequestNativeFullscreen()) {
            return false;
        }
        if (document.fullscreenElement) return true;
        const target = document.documentElement;
        try {
            await target.requestFullscreen({ navigationUI: 'hide' });
            return true;
        } catch {
            try {
                await target.requestFullscreen();
                return true;
            } catch {
                return false;
            }
        }
    };

    const exitNativeFullscreen = async () => {
        if (!document.fullscreenElement || typeof document.exitFullscreen !== 'function') return;
        try {
            await document.exitFullscreen();
        } catch {
            // Ignore.
        }
    };

    const scheduleNativeFullscreenRetry = () => {
        if (state.fullscreenRetryBound || state.uiMode !== 'mobile' || !shouldRequestNativeFullscreen() || !canRequestNativeFullscreen()) return;
        state.fullscreenRetryBound = true;
        state.fullscreenRetryHandler = async () => {
            if (state.uiMode !== 'mobile') return;
            const ok = await requestNativeFullscreen();
            if (ok) {
                document.removeEventListener('pointerdown', state.fullscreenRetryHandler);
                document.removeEventListener('touchstart', state.fullscreenRetryHandler);
                document.removeEventListener('keydown', state.fullscreenRetryHandler);
                state.fullscreenRetryBound = false;
                state.fullscreenRetryHandler = null;
            }
        };
        document.addEventListener('pointerdown', state.fullscreenRetryHandler, { passive: true });
        document.addEventListener('touchstart', state.fullscreenRetryHandler, { passive: true });
        document.addEventListener('keydown', state.fullscreenRetryHandler);
    };

    const clearNativeFullscreenRetry = () => {
        if (!state.fullscreenRetryHandler) {
            state.fullscreenRetryBound = false;
            return;
        }
        document.removeEventListener('pointerdown', state.fullscreenRetryHandler);
        document.removeEventListener('touchstart', state.fullscreenRetryHandler);
        document.removeEventListener('keydown', state.fullscreenRetryHandler);
        state.fullscreenRetryHandler = null;
        state.fullscreenRetryBound = false;
    };

    const setManualConnectVisible = (visible) => {
        if (!(ui.manualWrap instanceof HTMLElement)) return;
        const show = Boolean(visible);
        ui.manualWrap.hidden = !show;
        if (ui.manualToggle instanceof HTMLButtonElement) {
            ui.manualToggle.classList.toggle('is-active', show);
            ui.manualToggle.setAttribute('aria-pressed', show ? 'true' : 'false');
            ui.manualToggle.title = show ? 'Ocultar codigo manual' : 'Conectar con codigo';
            ui.manualToggle.setAttribute('aria-label', ui.manualToggle.title);
        }
        if (show && ui.mobileToken instanceof HTMLInputElement) {
            window.setTimeout(() => ui.mobileToken?.focus(), 80);
        }
    };

    const buildEquipoLabel = (equipo = null) => {
        const code = String(equipo?.codigo || state.currentEquipoCode || '').trim();
        const name = String(equipo?.nombre || state.currentEquipoName || '').trim();
        const parts = [];
        if (code !== '') parts.push(code);
        if (name !== '') parts.push(name);
        return parts.join(' | ');
    };

    const syncCurrentEquipo = (equipo = null) => {
        const nextId = Number.parseInt(String(equipo?.id || state.currentEquipoId || '0'), 10) || 0;
        if (nextId > 0) {
            state.currentEquipoId = nextId;
        }
        state.currentEquipoCode = String(equipo?.codigo || state.currentEquipoCode || '').trim();
        state.currentEquipoName = String(equipo?.nombre || state.currentEquipoName || '').trim();
        state.currentEquipoLabel = buildEquipoLabel(equipo);
        syncEquipoLabel();
    };

    const getEquipoIdFromStorage = () => {
        try {
            const raw = String(window.localStorage.getItem(STORAGE.equipoId) || '').trim();
            const id = Number.parseInt(raw, 10);
            return Number.isFinite(id) && id > 0 ? id : null;
        } catch {
            return null;
        }
    };

    const setEquipoId = (equipoId) => {
        const id = Number.parseInt(String(equipoId || '0'), 10);
        state.currentEquipoId = Number.isFinite(id) && id > 0 ? id : 0;
        syncCurrentEquipo();

        try {
            if (state.currentEquipoId > 0) {
                window.localStorage.setItem(STORAGE.equipoId, String(state.currentEquipoId));
            } else {
                window.localStorage.removeItem(STORAGE.equipoId);
            }
        } catch {
            // Ignore storage errors.
        }

        if (window.BISRemoteScanner?.setEquipoId) {
            window.BISRemoteScanner.setEquipoId(state.currentEquipoId > 0 ? state.currentEquipoId : null);
        }
    };

    const ensureMobileReaderToken = () => {
        if (state.mobile.readerToken && /^[A-Za-z0-9._:-]{24,128}$/.test(state.mobile.readerToken)) {
            return state.mobile.readerToken;
        }
        let token = '';
        try {
            token = String(window.localStorage.getItem(STORAGE.mobileToken) || '').trim();
        } catch {
            token = '';
        }
        if (!/^[A-Za-z0-9._:-]{24,128}$/.test(token)) {
            token = `${Date.now().toString(36)}-${Math.random().toString(36).slice(2)}-${Math.random().toString(36).slice(2)}`
                .replace(/[^A-Za-z0-9._:-]/g, '')
                .padEnd(24, 'x')
                .slice(0, 48);
            try {
                window.localStorage.setItem(STORAGE.mobileToken, token);
            } catch {
                // Ignore storage errors.
            }
        }
        state.mobile.readerToken = token;
        return token;
    };

    const createScanUuid = () => {
        if (window.crypto?.randomUUID) {
            return window.crypto.randomUUID();
        }
        return `${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 10)}`;
    };

    const resolvePairingCredential = (rawValue) => {
        const base = String(rawValue || '').trim();
        if (base === '') {
            return { token: '', code: '' };
        }

        let token = '';
        let code = '';
        const normalized = base.replace(/\s+/g, '');
        const looksLikeUrl = normalized.includes('://') || normalized.includes('/inventario/');
        if (looksLikeUrl) {
            try {
                const parsed = new URL(normalized, window.location.href);
                const qToken = String(parsed.searchParams.get('enlace') || '').trim();
                const qCode = String(parsed.searchParams.get('codigo') || '').trim();
                if (qToken !== '') {
                    token = qToken;
                } else if (qCode !== '') {
                    code = qCode.toUpperCase();
                }
            } catch {
                // Ignore malformed URL input.
            }
        }

        if (token === '' && code === '') {
            if (normalized.length > 12) {
                token = normalized;
            } else {
                code = normalized.toUpperCase();
            }
        }

        return { token, code };
    };

    const fetchJson = async (url, options = {}) => {
        const method = String(options.method || 'GET').toUpperCase();
        const payload = options.payload && typeof options.payload === 'object' ? options.payload : null;
        const headers = {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...options.headers,
        };
        if (method !== 'GET' && method !== 'HEAD') {
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-TOKEN'] = csrfToken;
        }

        const response = await fetch(url, {
            method,
            headers,
            credentials: 'same-origin',
            body: payload ? JSON.stringify(payload) : undefined,
        });

        let data = null;
        try {
            data = await response.json();
        } catch {
            data = null;
        }

        if (!response.ok) {
            if ([401, 403, 419].includes(Number(response.status || 0))) {
                authDebug('fetchJson.unauthorized', {
                    requestUrl: String(url || ''),
                    method,
                    responseStatus: Number(response.status || 0),
                    responseUrl: String(response.url || ''),
                });
            }
            const message = typeof data?.message === 'string' && data.message.trim() !== ''
                ? data.message.trim()
                : `Error HTTP ${response.status}`;
            const error = new Error(message);
            error.status = response.status;
            error.payload = data;
            throw error;
        }

        return data;
    };

    const renderDesktopStatus = (session) => {
        const status = String(session?.estado || '').trim().toLowerCase();
        let label = 'Sin enlace';
        let badgeClass = 'is-danger';
        if (status === 'conectado') {
            label = 'Conectado';
            badgeClass = 'is-success';
        } else if (status === 'pendiente') {
            label = 'En espera';
            badgeClass = 'is-warning';
        }

        uiElements(ui.sessionStatus).forEach((element) => {
            element.classList.remove('is-warning', 'is-success', 'is-danger');
            element.textContent = label;
            element.classList.add(badgeClass);
        });
        setTextContent(ui.sessionStatusSummary, label);
    };

    const renderEvents = (events) => {
        const rows = Array.isArray(events) ? events : [];
        setTextContent(ui.eventsCount, `${rows.length} eventos`);
        setTextContent(ui.eventsCountSummary, `${rows.length} eventos`);
        if (!(ui.eventsList instanceof HTMLElement)) return;

        if (!rows.length) {
            ui.eventsList.innerHTML = '<p class="text-muted mb-0">Sin eventos recientes.</p>';
            return;
        }

        ui.eventsList.innerHTML = rows.slice(0, 12).map((row) => `
            <article class="remote-event-row">
                <div>
                    <p class="remote-event-code mb-0">${escapeHtml(String(row.codigo || ''))}</p>
                    <small class="text-muted">${escapeHtml(String(row.simbologia || 'codigo'))}</small>
                </div>
                <small class="text-muted">${escapeHtml(String(row.recibido_en || ''))}</small>
            </article>
        `).join('');
    };

    const renderPairing = async (pairing) => {
        const code = String(pairing?.codigo || '').trim();
        const url = String(pairing?.url || '').trim();
        const expSecs = Number(pairing?.expira_en_segundos || 0);

        if (ui.pairCode instanceof HTMLElement) {
            ui.pairCode.textContent = code !== '' ? code : '---';
        }
        if (ui.pairUrl instanceof HTMLInputElement) {
            ui.pairUrl.value = url;
        }
        if (ui.pairExpire instanceof HTMLElement) {
            ui.pairExpire.textContent = expSecs > 0
                ? `Expira en ${Math.max(1, Math.round(expSecs / 60))} min`
                : 'Sin enlace activo';
        }

        if (ui.pairQr instanceof HTMLCanvasElement) {
            const canvas = ui.pairQr;
            const ctx = canvas.getContext('2d');
            if (!ctx) return;
            if (url === '') {
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                ctx.fillStyle = '#dfe7f5';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.fillStyle = '#64748b';
                ctx.font = '14px Poppins, sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText('QR inactivo', canvas.width / 2, canvas.height / 2);
                return;
            }
            try {
                await QRCode.toCanvas(canvas, url, {
                    margin: 1,
                    color: { dark: '#0f172a', light: '#ffffff' },
                    width: 180,
                });
            } catch {
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                ctx.fillStyle = '#fef2f2';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.fillStyle = '#b91c1c';
                ctx.font = '13px Poppins, sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText('No se pudo generar QR', canvas.width / 2, canvas.height / 2);
            }
        }
    };

    const renderHeartbeat = (session) => {
        let text = 'Heartbeat: sin datos';
        if (!session || !session.ultimo_heartbeat_en) {
            setTextContent(ui.heartbeatLabel, text);
            setTextContent(ui.heartbeatSummary, text);
            return;
        }
        const lag = Number(session.heartbeat_lag_seconds || 0);
        text = `Heartbeat: hace ${Math.max(0, lag)}s`;
        setTextContent(ui.heartbeatLabel, text);
        setTextContent(ui.heartbeatSummary, text);
    };

    const renderLinkedDevice = (session) => {
        const label = String(session?.lector_dispositivo || '').trim();
        const text = label !== '' ? label : 'Sin lector conectado';
        setTextContent(ui.linkedDevice, text);
        setTextContent(ui.linkedDeviceSummary, text);
    };

    const loadEquipos = async () => {
        if (!urls.equipos) return;
        try {
            const payload = await fetchJson(urls.equipos);
            const rows = Array.isArray(payload?.equipos) ? payload.equipos : [];
            const currentId = Number(payload?.equipo_actual?.id || 0);
            const remembered = getEquipoIdFromStorage();
            const currentEquipo = payload?.equipo_actual
                || rows.find((row) => Number(row?.id || 0) === currentId)
                || rows.find((row) => Number(row?.id || 0) === state.currentEquipoId)
                || rows.find((row) => Number(row?.id || 0) === remembered)
                || null;

            if (currentEquipo) {
                syncCurrentEquipo(currentEquipo);
            } else {
                syncCurrentEquipo();
            }

            const pickId = Number(currentEquipo?.id || state.currentEquipoId || remembered || currentId || 0);
            if (pickId > 0) {
                setEquipoId(pickId);
            }
        } catch (error) {
            toast('error', error instanceof Error ? error.message : 'No se pudieron cargar los equipos.');
        }
    };

    const pollStatus = async () => {
        if (state.uiMode !== 'desktop') return;
        if (!urls.status || state.statusBusy) return;
        if (!state.currentEquipoId && !getEquipoIdFromStorage()) return;
        if (document.visibilityState === 'hidden') return;

        state.statusBusy = true;
        try {
            const params = new URLSearchParams();
            const equipoId = state.currentEquipoId || getEquipoIdFromStorage() || 0;
            if (equipoId > 0) {
                params.set('equipo_id', String(equipoId));
            }
            const payload = await fetchJson(`${urls.status}?${params.toString()}`);
            if (payload?.equipo) {
                syncCurrentEquipo(payload.equipo);
            }
            const session = payload?.session || null;
            state.activeSession = session;
            renderDesktopStatus(session);
            renderLinkedDevice(session);
            renderHeartbeat(session);
            renderEvents(payload?.events || []);
        } catch (error) {
            const status = Number(error?.status || 0);
            if (status === 401 || status === 403) {
                authDebug('pollStatus.unauthorized', {
                    status,
                    equipoId: Number(state.currentEquipoId || getEquipoIdFromStorage() || 0),
                });
                stopStatusPolling();
                toast('warning', 'Sesion no autorizada para consultar el estado del lector.');
                return;
            }
            if (status !== 422) {
                toast('warning', error instanceof Error ? error.message : 'No se pudo actualizar el estado del lector.');
            }
        } finally {
            state.statusBusy = false;
        }
    };

    const stopStatusPolling = () => {
        if (state.statusTimer) {
            window.clearInterval(state.statusTimer);
            state.statusTimer = null;
        }
    };

    const startStatusPolling = () => {
        stopStatusPolling();
        if (state.uiMode !== 'desktop') {
            return;
        }
        state.statusTimer = window.setInterval(pollStatus, 2200);
        pollStatus();
    };

    const createSession = async () => {
        const equipoId = Number(state.currentEquipoId || getEquipoIdFromStorage() || root.dataset.defaultEquipoId || 0);
        if (equipoId <= 0) {
            toast('warning', 'No se pudo resolver el equipo actual para generar el enlace.');
            return;
        }

        try {
            const payload = await fetchJson(urls.createSession, {
                method: 'POST',
                payload: {
                    equipo_id: equipoId,
                    auto_apagado_minutos: Number(ui.cameraAutoOff instanceof HTMLSelectElement ? ui.cameraAutoOff.value : 2) || 2,
                },
            });

            setEquipoId(equipoId);
            syncCurrentEquipo();
            renderDesktopStatus(payload?.session || null);
            renderLinkedDevice(payload?.session || null);
            renderHeartbeat(payload?.session || null);
            await renderPairing(payload?.pairing || null);
            toast('success', String(payload?.message || 'Enlace generado.'));
            pollStatus();
        } catch (error) {
            toast('error', error instanceof Error ? error.message : 'No se pudo generar el enlace.');
        }
    };

    const closeSession = async () => {
        const confirmed = await confirmAction('Cerrar lector remoto', 'Se desconectara el lector vinculado a este equipo.');
        if (!confirmed) return;

        try {
            const payload = await fetchJson(urls.closeSession, {
                method: 'POST',
                payload: {
                    equipo_id: state.currentEquipoId || getEquipoIdFromStorage() || null,
                    session_id: Number(state.activeSession?.id || 0) || null,
                },
            });

            toast('success', String(payload?.message || 'Sesion cerrada.'));
            state.activeSession = null;
            renderDesktopStatus(null);
            renderLinkedDevice(null);
            renderHeartbeat(null);
            renderEvents([]);
            await renderPairing(null);
        } catch (error) {
            toast('error', error instanceof Error ? error.message : 'No se pudo cerrar la sesion.');
        }
    };

    const copyLink = async () => {
        const url = ui.pairUrl instanceof HTMLInputElement ? String(ui.pairUrl.value || '').trim() : '';
        if (url === '') {
            toast('warning', 'Primero genera un enlace para poder copiar.');
            return;
        }

        try {
            await navigator.clipboard.writeText(url);
            toast('success', 'Enlace copiado.');
        } catch {
            toast('error', 'No se pudo copiar al portapapeles.');
        }
    };

    const setMobileStatus = (status, mode = 'danger') => {
        uiElements(ui.mobileStatus).forEach((element) => {
            element.textContent = status;
            element.classList.remove('is-danger', 'is-warning', 'is-success');
            if (mode === 'success') {
                element.classList.add('is-success');
            } else if (mode === 'warning') {
                element.classList.add('is-warning');
            } else {
                element.classList.add('is-danger');
            }
        });
    };

    const renderMobileScans = () => {
        const rows = state.mobile.scans;
        if (ui.mobileCount instanceof HTMLElement) {
            ui.mobileCount.textContent = String(rows.length);
        }
        if (!(ui.mobileList instanceof HTMLElement)) return;
        if (!rows.length) {
            ui.mobileList.innerHTML = '<p class="text-muted mb-0">Sin lecturas por ahora.</p>';
            return;
        }
        ui.mobileList.innerHTML = rows.slice(-12).reverse().map((row) => `
            <article class="remote-event-row">
                <div>
                    <p class="remote-event-code mb-0">${escapeHtml(String(row.code || ''))}</p>
                    <small class="text-muted">${escapeHtml(String(row.symbology || 'codigo'))}</small>
                </div>
                <small class="text-muted">${escapeHtml(String(row.time || ''))}</small>
            </article>
        `).join('');
    };

    const refreshTorchControl = () => {
        if (!(ui.cameraTorch instanceof HTMLButtonElement)) return;
        const enabled = state.scanner.running && state.scanner.torchSupported;
        ui.cameraTorch.disabled = !enabled;
        ui.cameraTorch.classList.toggle('is-active', enabled && state.scanner.torchEnabled);
        ui.cameraTorch.title = enabled
            ? (state.scanner.torchEnabled ? 'Apagar flash' : 'Encender flash')
            : 'Flash no disponible';
        ui.cameraTorch.setAttribute('aria-label', ui.cameraTorch.title);
    };

    const resolveTorchSupport = () => {
        state.scanner.torchSupported = false;
        state.scanner.torchEnabled = false;
        const track = state.scanner.track;
        if (!track || typeof track.getCapabilities !== 'function') {
            refreshTorchControl();
            return;
        }
        try {
            const capabilities = track.getCapabilities();
            state.scanner.torchSupported = Boolean(capabilities && capabilities.torch);
        } catch {
            state.scanner.torchSupported = false;
        }
        refreshTorchControl();
    };

    const setTorchEnabled = async (enabled) => {
        const track = state.scanner.track;
        if (!state.scanner.running || !state.scanner.torchSupported || !track || typeof track.applyConstraints !== 'function') {
            refreshTorchControl();
            return false;
        }
        try {
            await track.applyConstraints({
                advanced: [{ torch: Boolean(enabled) }],
            });
            state.scanner.torchEnabled = Boolean(enabled);
            refreshTorchControl();
            return true;
        } catch {
            refreshTorchControl();
            return false;
        }
    };

    const toggleTorch = async () => {
        if (!state.scanner.running) {
            toast('warning', 'Activa la camara para usar el flash.');
            return;
        }
        if (!state.scanner.torchSupported) {
            toast('warning', 'Este dispositivo no permite controlar el flash desde el navegador.');
            return;
        }
        const ok = await setTorchEnabled(!state.scanner.torchEnabled);
        if (!ok) {
            toast('warning', 'No se pudo cambiar el estado del flash.');
        }
    };

    const tryRefocusCamera = async () => {
        if (!state.scanner.running || !state.scanner.track) return;
        const track = state.scanner.track;
        if (typeof track.applyConstraints === 'function') {
            try {
                await track.applyConstraints({
                    advanced: [{ focusMode: 'continuous' }],
                });
            } catch {
                // Ignore unsupported constraints.
            }
        }
        if (ui.cameraWrap instanceof HTMLElement) {
            ui.cameraWrap.classList.add('is-refocus');
            window.setTimeout(() => {
                ui.cameraWrap?.classList.remove('is-refocus');
            }, 450);
        }
    };

    const stopScanner = () => {
        state.scanner.running = false;
        state.scanner.sending = false;
        state.scanner.mode = 'scan';
        state.scanner.stableCode = '';
        state.scanner.stableHits = 0;
        if (state.scanner.timer) {
            window.clearTimeout(state.scanner.timer);
            state.scanner.timer = null;
        }
        if (state.scanner.autoOffTimer) {
            window.clearTimeout(state.scanner.autoOffTimer);
            state.scanner.autoOffTimer = null;
        }
        if (state.scanner.stream) {
            state.scanner.stream.getTracks().forEach((track) => track.stop());
            state.scanner.stream = null;
        }
        state.scanner.track = null;
        state.scanner.torchSupported = false;
        state.scanner.torchEnabled = false;
        refreshTorchControl();
        if (ui.cameraVideo instanceof HTMLVideoElement) {
            ui.cameraVideo.pause();
            ui.cameraVideo.srcObject = null;
        }
        if (ui.cameraWrap instanceof HTMLElement) {
            ui.cameraWrap.classList.remove('is-scanning', 'is-refocus');
        }
        if (ui.cameraToggle instanceof HTMLButtonElement) {
            ui.cameraToggle.classList.remove('is-active');
        }
    };

    const scheduleCameraAutoOff = () => {
        if (state.scanner.autoOffTimer) {
            window.clearTimeout(state.scanner.autoOffTimer);
            state.scanner.autoOffTimer = null;
        }
        if (!state.mobile.connected || !state.scanner.running || state.scanner.mode !== 'scan') {
            return;
        }
        const min = Number(ui.cameraAutoOff instanceof HTMLSelectElement ? ui.cameraAutoOff.value : 2) || 2;
        state.scanner.autoOffTimer = window.setTimeout(() => {
            if (!state.mobile.connected || !state.scanner.running) return;
            stopScanner();
            if (ui.cameraStatus instanceof HTMLElement) {
                ui.cameraStatus.textContent = 'Camara apagada por inactividad. Pulsa para reactivar.';
            }
        }, Math.max(1, min) * 60 * 1000);
    };

    const initDetector = () => {
        if (!window.BarcodeDetector) return false;
        if (state.scanner.detector) return true;
        try {
            state.scanner.detector = new window.BarcodeDetector({
                formats: ['qr_code', 'code_128', 'code_39', 'code_93', 'codabar', 'ean_13', 'ean_8', 'upc_a', 'upc_e', 'itf', 'data_matrix', 'pdf417'],
            });
            return true;
        } catch {
            try {
                state.scanner.detector = new window.BarcodeDetector();
                return true;
            } catch {
                state.scanner.detector = null;
                return false;
            }
        }
    };

    const sendScan = async (code, symbology = null) => {
        if (!state.mobile.connected || state.mobile.sessionId <= 0) return false;
        const safeCode = String(code || '').trim();
        if (safeCode === '') return false;

        try {
            await fetchJson(urls.scan, {
                method: 'POST',
                payload: {
                    session_id: state.mobile.sessionId,
                    lector_token: ensureMobileReaderToken(),
                    scan_uuid: createScanUuid(),
                    codigo: safeCode,
                    simbologia: symbology,
                },
            });

            const now = new Date();
            state.mobile.scans.push({
                code: safeCode,
                symbology: symbology || null,
                time: now.toLocaleTimeString('es-VE', { hour12: false }),
            });
            renderMobileScans();
            playScannerSound('success');
            scheduleCameraAutoOff();
            return true;
        } catch (error) {
            toast('warning', error instanceof Error ? error.message : 'No se pudo enviar la lectura al equipo.');
            return false;
        }
    };

    const scanLoop = async () => {
        if (!state.scanner.running || !state.scanner.detector || !(ui.cameraVideo instanceof HTMLVideoElement)) {
            return;
        }
        try {
            const detected = await state.scanner.detector.detect(ui.cameraVideo);
            if (!Array.isArray(detected) || detected.length === 0) {
                state.scanner.stableCode = '';
                state.scanner.stableHits = 0;
            } else {
                const firstReadable = detected.find((row) => String(row?.rawValue || '').trim() !== '');
                if (firstReadable) {
                    const code = String(firstReadable.rawValue || '').trim();
                    const symbology = firstReadable?.format ? String(firstReadable.format) : null;
                    const now = Date.now();

                    if (state.scanner.stableCode !== code) {
                        state.scanner.stableCode = code;
                        state.scanner.stableHits = 1;
                    } else {
                        state.scanner.stableHits += 1;
                    }

                    const passedStability = state.scanner.stableHits >= 2;
                    const passedGap = (now - state.scanner.lastAttemptAt) >= state.scanner.minGapMs;
                    const repeatedTooSoon = state.scanner.lastAcceptedCode === code
                        && (now - state.scanner.lastAcceptedAt) < state.scanner.sameCodeCooldownMs;

                    if (passedStability && passedGap && !repeatedTooSoon && !state.scanner.sending) {
                        if (state.scanner.mode === 'pair') {
                            const credential = resolvePairingCredential(code);
                            const resolved = credential.token !== '' ? credential.token : credential.code;
                            if (resolved !== '' && ui.mobileToken instanceof HTMLInputElement) {
                                ui.mobileToken.value = resolved;
                            }
                            stopScanner();
                            setMobileStatus('QR detectado. Conectando...', 'warning');
                            if (ui.cameraStatus instanceof HTMLElement) {
                                ui.cameraStatus.textContent = 'QR detectado. Validando enlace...';
                            }
                            await connectMobile({ credential: resolved });
                            return;
                        }

                        state.scanner.sending = true;
                        state.scanner.lastAttemptAt = now;

                        const accepted = await sendScan(code, symbology);
                        if (accepted) {
                            state.scanner.lastAcceptedCode = code;
                            state.scanner.lastAcceptedAt = Date.now();
                        }

                        state.scanner.sending = false;
                        state.scanner.stableCode = '';
                        state.scanner.stableHits = 0;
                    }
                }
            }
        } catch {
            // Ignore detector glitches.
        } finally {
            if (state.scanner.running) {
                state.scanner.timer = window.setTimeout(scanLoop, 220);
            } else {
                state.scanner.timer = null;
            }
        }
    };

    const startScanner = async (options = {}) => {
        const mode = String(options.mode || '').trim().toLowerCase() === 'pair' ? 'pair' : 'scan';
        if (mode === 'scan' && !state.mobile.connected) {
            toast('warning', 'Conecta el lector antes de activar la camara.');
            return;
        }
        if (!(ui.cameraVideo instanceof HTMLVideoElement)) return;
        if (!initDetector()) {
            toast('error', 'Este dispositivo no soporta escaneo nativo con BarcodeDetector.');
            return;
        }

        stopScanner();

        try {
            const stream = await navigator.mediaDevices.getUserMedia({
                video: {
                    facingMode: { ideal: 'environment' },
                    width: { ideal: 1280 },
                    height: { ideal: 720 },
                },
                audio: false,
            });

            state.scanner.stream = stream;
            state.scanner.track = stream.getVideoTracks()[0] || null;
            ui.cameraVideo.srcObject = stream;
            await ui.cameraVideo.play();
            state.scanner.running = true;
            state.scanner.mode = mode;
            if (ui.cameraWrap instanceof HTMLElement) {
                ui.cameraWrap.classList.add('is-scanning');
            }
            if (ui.cameraToggle instanceof HTMLButtonElement) {
                ui.cameraToggle.classList.add('is-active');
            }
            if (ui.cameraStatus instanceof HTMLElement) {
                ui.cameraStatus.textContent = mode === 'pair'
                    ? 'Camara activa. Escanea el QR de enlace para conectar.'
                    : 'Camara activa. Escaneo continuo habilitado.';
            }
            resolveTorchSupport();

            if (mode === 'scan') {
                scheduleCameraAutoOff();
            }
            scanLoop();
        } catch {
            toast('error', 'No se pudo abrir la camara trasera.');
            stopScanner();
        }
    };

    const toggleCamera = async () => {
        if (state.scanner.running) {
            stopScanner();
            if (ui.cameraStatus instanceof HTMLElement) {
                ui.cameraStatus.textContent = 'Camara apagada manualmente para ahorrar bateria.';
            }
            return;
        }
        await startScanner({ mode: state.mobile.connected ? 'scan' : 'pair' });
    };

    const stopHeartbeat = () => {
        if (state.mobile.heartbeatTimer) {
            window.clearInterval(state.mobile.heartbeatTimer);
            state.mobile.heartbeatTimer = null;
        }
        if (state.mobile.heartbeatRetryTimer) {
            window.clearTimeout(state.mobile.heartbeatRetryTimer);
            state.mobile.heartbeatRetryTimer = null;
        }
    };

    const scheduleHeartbeatRetry = (delayMs = 1800) => {
        if (state.mobile.heartbeatRetryTimer) {
            window.clearTimeout(state.mobile.heartbeatRetryTimer);
            state.mobile.heartbeatRetryTimer = null;
        }
        state.mobile.heartbeatRetryTimer = window.setTimeout(() => {
            state.mobile.heartbeatRetryTimer = null;
            sendHeartbeat();
        }, Math.max(900, delayMs));
    };

    const sendHeartbeat = async () => {
        if (!state.mobile.connected || state.mobile.sessionId <= 0) return;
        try {
            await fetchJson(urls.heartbeat, {
                method: 'POST',
                payload: {
                    session_id: state.mobile.sessionId,
                    lector_token: ensureMobileReaderToken(),
                    auto_apagado_minutos: Number(ui.cameraAutoOff instanceof HTMLSelectElement ? ui.cameraAutoOff.value : 2) || 2,
                },
            });
            state.mobile.heartbeatFailures = 0;
            if (uiElements(ui.mobileStatus).some((element) => element.classList.contains('is-warning'))) {
                setMobileStatus('Conectado', 'success');
            }
        } catch (error) {
            const status = Number(error?.status || 0);
            state.mobile.heartbeatFailures += 1;
            const inGrace = Date.now() <= Number(state.mobile.heartbeatGraceUntil || 0);
            const maxFailures = inGrace ? 4 : 3;

            if (state.mobile.heartbeatFailures < maxFailures) {
                setMobileStatus('Sincronizando enlace...', 'warning');
                const delay = Math.min(5000, 1300 * state.mobile.heartbeatFailures);
                scheduleHeartbeatRetry(delay);
                return;
            }

            state.mobile.connected = false;
            stopHeartbeat();
            stopScanner();
            state.mobile.heartbeatFailures = 0;
            state.mobile.heartbeatGraceUntil = 0;
            setMobileStatus('Desconectado', 'danger');
            if (status === 409) {
                toast('warning', 'La sesion del lector remoto fue reemplazada o expiro. Vuelve a enlazar el dispositivo.');
            } else if (status === 401 || status === 403 || status === 419) {
                toast('warning', 'Se perdio autorizacion de la sesion. Inicia sesion de nuevo en el movil y reenlaza.');
            } else {
                toast('warning', error instanceof Error ? error.message : 'Se perdio la conexion con el equipo.');
            }
        }
    };

    const startHeartbeat = () => {
        stopHeartbeat();
        state.mobile.heartbeatTimer = window.setInterval(sendHeartbeat, 10000);
        sendHeartbeat();
    };

    const startPairingScan = async () => {
        if (state.mobile.connected) {
            toast('warning', 'Ya existe una sesion activa en este movil. Desconecta para enlazar otro equipo.');
            return;
        }
        setManualConnectVisible(false);
        setMobileStatus('Escaneando QR de enlace...', 'warning');
        if (ui.cameraStatus instanceof HTMLElement) {
            ui.cameraStatus.textContent = 'Escanea el QR del panel de ventas para enlazar.';
        }
        await startScanner({ mode: 'pair' });
    };

    const connectMobile = async (options = {}) => {
        const sourceValue = options && typeof options === 'object' && 'credential' in options
            ? String(options.credential || '')
            : (ui.mobileToken instanceof HTMLInputElement ? String(ui.mobileToken.value || '') : '');
        const credentials = resolvePairingCredential(sourceValue);
        const resolvedValue = credentials.token !== '' ? credentials.token : credentials.code;
        if (resolvedValue === '') {
            toast('warning', 'Debes indicar un token o codigo de enlace.');
            return;
        }
        if (ui.mobileToken instanceof HTMLInputElement) {
            ui.mobileToken.value = resolvedValue;
        }

        setMobileStatus('Conectando...', 'warning');
        try {
            const payload = await fetchJson(urls.connect, {
                method: 'POST',
                payload: {
                    enlace_token: credentials.token !== '' ? credentials.token : null,
                    enlace_codigo: credentials.code !== '' ? credentials.code : null,
                    lector_token: ensureMobileReaderToken(),
                    lector_dispositivo: String(navigator.userAgent || '').slice(0, 180),
                    auto_apagado_minutos: Number(ui.cameraAutoOff instanceof HTMLSelectElement ? ui.cameraAutoOff.value : 2) || 2,
                },
            });

            const session = payload?.session || null;
            state.mobile.sessionId = Number(session?.id || 0);
            state.mobile.connected = state.mobile.sessionId > 0;
            state.mobile.heartbeatFailures = 0;
            state.mobile.heartbeatGraceUntil = Date.now() + 15000;
            state.mobile.scans = [];
            renderMobileScans();
            setMobileStatus('Conectado', 'success');
            setManualConnectVisible(false);
            if (ui.cameraStatus instanceof HTMLElement) {
                ui.cameraStatus.textContent = 'Conexion activa. Iniciando camara trasera...';
            }
            toast('success', String(payload?.message || 'Lector movil conectado.'));
            startHeartbeat();
            await startScanner({ mode: 'scan' });
        } catch (error) {
            state.mobile.connected = false;
            state.mobile.sessionId = 0;
            state.mobile.heartbeatFailures = 0;
            state.mobile.heartbeatGraceUntil = 0;
            setMobileStatus('Error de conexion', 'danger');
            toast('error', error instanceof Error ? error.message : 'No se pudo conectar el lector movil.');
        }
    };

    const disconnectMobile = async () => {
        const sessionId = state.mobile.sessionId;
        const hasSession = state.mobile.connected && sessionId > 0;
        stopHeartbeat();
        stopScanner();
        state.mobile.connected = false;
        state.mobile.sessionId = 0;
        state.mobile.heartbeatFailures = 0;
        state.mobile.heartbeatGraceUntil = 0;
        setMobileStatus('Desconectado', 'danger');
        if (ui.cameraStatus instanceof HTMLElement) {
            ui.cameraStatus.textContent = 'Lector desconectado. Camara detenida.';
        }

        if (!hasSession) {
            return;
        }

        try {
            await fetchJson(urls.disconnect, {
                method: 'POST',
                payload: {
                    session_id: sessionId,
                    lector_token: ensureMobileReaderToken(),
                },
            });
        } catch {
            // Ignore disconnect errors. Backend libera por timeout.
        }
    };

    const exitReaderView = async () => {
        if (state.mobile.connected) {
            await disconnectMobile();
        } else {
            stopScanner();
        }
        if (state.mobileMode) {
            hideReaderModal();
            applyReaderFullscreen(false);
            clearNativeFullscreenRetry();
            await exitNativeFullscreen();
            const hasHistory = Number(window.history.length || 0) > 1;
            if (hasHistory) {
                window.history.back();
                return;
            }
            const dashboardUrl = String(urls.dashboard || '').trim();
            if (dashboardUrl !== '') {
                window.location.href = dashboardUrl;
            }
            return;
        }
        await switchUiMode('desktop', { force: true });
    };

    const switchUiMode = async (requestedMode, options = {}) => {
        const previousMode = state.uiMode;
        const nextMode = setUiMode(requestedMode);
        const force = Boolean(options?.force);

        if (!force && previousMode === nextMode) {
            return;
        }

        if (nextMode === 'desktop') {
            if (state.mobile.connected) {
                await disconnectMobile();
            } else {
                stopScanner();
            }
            hideReaderModal();
            applyReaderFullscreen(false);
            clearNativeFullscreenRetry();
            await exitNativeFullscreen();
            if (window.BISRemoteScanner?.resume) {
                window.BISRemoteScanner.resume();
            }
            startStatusPolling();
            setManualConnectVisible(false);
            return;
        }

        showReaderModal();
        if (shouldUseReaderFullscreen()) {
            applyReaderFullscreen(true);
            window.setTimeout(() => {
                requestNativeFullscreen();
                scheduleNativeFullscreenRetry();
            }, 120);
        }
        if (window.BISRemoteScanner?.pause) {
            window.BISRemoteScanner.pause();
        }
        stopStatusPolling();
    };

    const bindEvents = () => {
        if (Array.isArray(ui.modeButtons) && ui.modeButtons.length > 0) {
            ui.modeButtons.forEach((button) => {
                if (!(button instanceof HTMLButtonElement)) return;
                button.addEventListener('click', async () => {
                    const nextMode = String(button.dataset.remoteMode || '').trim().toLowerCase() === 'mobile'
                        ? 'mobile'
                        : 'desktop';
                    await switchUiMode(nextMode);
                });
            });
        }
        uiElements(ui.refreshEquipos).forEach((button) => {
            button.addEventListener('click', loadEquipos);
        });
        if (ui.equipoSelect instanceof HTMLSelectElement) {
            ui.equipoSelect.addEventListener('change', () => {
                const id = Number(ui.equipoSelect.value || 0);
                setEquipoId(id > 0 ? id : null);
                pollStatus();
            });
        }
        uiElements(ui.createSession).forEach((button) => {
            button.addEventListener('click', createSession);
        });
        uiElements(ui.closeSession).forEach((button) => {
            button.addEventListener('click', closeSession);
        });
        uiElements(ui.copyLink).forEach((button) => {
            button.addEventListener('click', copyLink);
        });
        uiElements(ui.openPairCenter).forEach((button) => {
            button.addEventListener('click', () => {
                showPairCenterModal();
                pollStatus();
            });
        });
        uiElements(ui.openReader).forEach((button) => {
            button.addEventListener('click', async () => {
                await switchUiMode('mobile', { force: true });
            });
        });

        if (ui.mobileConnect instanceof HTMLButtonElement) {
            ui.mobileConnect.addEventListener('click', connectMobile);
        }
        if (ui.mobileScanQr instanceof HTMLButtonElement) {
            ui.mobileScanQr.addEventListener('click', startPairingScan);
        }
        if (ui.manualToggle instanceof HTMLButtonElement) {
            ui.manualToggle.addEventListener('click', () => {
                const shouldShow = ui.manualWrap instanceof HTMLElement ? ui.manualWrap.hidden : true;
                setManualConnectVisible(shouldShow);
            });
        }
        if (ui.mobileDisconnect instanceof HTMLButtonElement) {
            ui.mobileDisconnect.addEventListener('click', async () => {
                await disconnectMobile();
                setManualConnectVisible(false);
            });
        }
        if (ui.readerExit instanceof HTMLButtonElement) {
            ui.readerExit.addEventListener('click', () => {
                exitReaderView();
            });
        }
        if (ui.cameraToggle instanceof HTMLButtonElement) {
            ui.cameraToggle.addEventListener('click', toggleCamera);
        }
        if (ui.cameraTorch instanceof HTMLButtonElement) {
            ui.cameraTorch.addEventListener('click', toggleTorch);
        }
        if (ui.cameraRefocus instanceof HTMLButtonElement) {
            ui.cameraRefocus.addEventListener('click', () => {
                tryRefocusCamera();
            });
        }
        if (ui.cameraVideo instanceof HTMLVideoElement) {
            ui.cameraVideo.addEventListener('click', () => {
                tryRefocusCamera();
            });
        }
        if (ui.cameraAutoOff instanceof HTMLSelectElement) {
            ui.cameraAutoOff.addEventListener('change', () => {
                if (state.mobile.connected) {
                    sendHeartbeat();
                }
                if (state.scanner.running) {
                    scheduleCameraAutoOff();
                }
            });
        }
        if (ui.mobileToken instanceof HTMLInputElement) {
            ui.mobileToken.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    connectMobile();
                }
            });
        }

        if (ui.readerModal instanceof HTMLElement) {
            ui.readerModal.addEventListener('hidden.bs.modal', () => {
                if (state.mobileMode) {
                    return;
                }
                if (state.uiMode === 'mobile') {
                    void switchUiMode('desktop', { force: true });
                }
            });
        }

        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'hidden') {
                if (state.scanner.running) {
                    stopScanner();
                }
            } else if (state.mobile.connected && !state.scanner.running && mobileLike()) {
                startScanner();
            }
        });

        window.addEventListener('beforeunload', () => {
            stopStatusPolling();
            stopHeartbeat();
            stopScanner();
            clearNativeFullscreenRetry();
            applyReaderFullscreen(false);
        });
    };

    const bootstrap = async () => {
        bindEvents();
        refreshTorchControl();
        setManualConnectVisible(false);
        syncCurrentEquipo();
        await renderPairing(null);
        await loadEquipos();

        if (state.mobileMode) {
            await switchUiMode('mobile', { force: true });
        } else {
            await switchUiMode(state.uiMode, { force: true });
        }

        const remembered = getEquipoIdFromStorage();
        if (state.currentEquipoId > 0) {
            setEquipoId(state.currentEquipoId);
        } else if (remembered !== null && remembered > 0) {
            setEquipoId(remembered);
        }

        const tokenFromQuery = String(state.initialToken || '').trim();
        const codeFromQuery = String(state.initialCode || '').trim().toUpperCase();
        const queryValue = tokenFromQuery !== '' ? tokenFromQuery : codeFromQuery;
        if (queryValue !== '' && ui.mobileToken instanceof HTMLInputElement) {
            ui.mobileToken.value = queryValue;
            setManualConnectVisible(true);
            if (state.uiMode === 'mobile' && mobileLike()) {
                connectMobile({ credential: queryValue });
            }
        }
    };

    bootstrap();
};

initLectorRemotoModule(document);
document.addEventListener('inventario:tab-mounted', (event) => {
    initLectorRemotoModule(event?.detail?.container || document);
});
