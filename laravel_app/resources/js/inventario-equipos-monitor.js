import { playScannerSound } from './scanner-sound';

const initInventarioEquiposMonitorModule = (scope = document) => {
    const roots = Array.from(scope.querySelectorAll('#equipos-monitor-app'));

    roots.forEach((root) => {
        if (!(root instanceof HTMLElement) || root.dataset.equiposMonitorReady === '1') {
            return;
        }
        root.dataset.equiposMonitorReady = '1';

        const isEmbedded = String(root.dataset.isEmbed || '0') === '1' || window.self !== window.top;
        const canEdit = String(root.dataset.canEdit || '0') === '1';
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const frameShellFullscreenMessageType = 'bis:frame-shell-fullscreen';
        const frameShellFullscreenStateType = 'bis:frame-shell-fullscreen-state';
        const localFullscreenClass = 'equipos-monitor-local-fullscreen-open';

        const routeWithId = (template, id) => String(template || '').replace(/__ID__|__id__/g, encodeURIComponent(String(id)));
        const routeWithSession = (template, id, sessionId) => routeWithId(String(template || '').replace(/__SESSION__|__session__/g, encodeURIComponent(String(sessionId))), id);
        const e = (value) => {
            const div = document.createElement('div');
            div.textContent = value === null || value === undefined ? '' : String(value);
            return div.innerHTML;
        };
        const n = (value) => Number(value || 0).toLocaleString('es-VE');

        const urls = {
            list: String(root.dataset.listUrl || ''),
            show: String(root.dataset.showUrlTemplate || ''),
            frame: String(root.dataset.frameUrlTemplate || ''),
            streamCreate: String(root.dataset.streamCreateUrlTemplate || ''),
            streamShow: String(root.dataset.streamShowUrlTemplate || ''),
            streamAnswer: String(root.dataset.streamAnswerUrlTemplate || ''),
            streamViewerCandidate: String(root.dataset.streamViewerCandidateUrlTemplate || ''),
            streamClose: String(root.dataset.streamCloseUrlTemplate || ''),
            updateName: String(root.dataset.updateNameUrlTemplate || ''),
            block: String(root.dataset.blockUrlTemplate || ''),
            unblock: String(root.dataset.unblockUrlTemplate || ''),
            destroy: String(root.dataset.deleteUrlTemplate || ''),
            terminal: String(root.dataset.terminalUrlTemplate || ''),
        };

        const ui = {
            refresh: root.querySelector('.js-equipos-refresh'),
            fullscreen: root.querySelector('.js-equipos-fullscreen'),
            liveAll: root.querySelector('.js-equipos-live-all'),
            q: root.querySelector('.js-equipos-q'),
            searchScanner: root.querySelector('.js-equipos-search-scanner'),
            estado: root.querySelector('.js-equipos-estado'),
            tipo: root.querySelector('.js-equipos-tipo'),
            rows: root.querySelector('.js-equipos-rows'),
            mobileCards: root.querySelector('.js-equipos-mobile-cards'),
            pagination: root.querySelector('.js-equipos-pagination'),
            serverTime: root.querySelector('.js-equipos-server-time'),
            kpiTotal: root.querySelector('.js-equipos-kpi-total'),
            kpiOnline: root.querySelector('.js-equipos-kpi-online'),
            kpiBlocked: root.querySelector('.js-equipos-kpi-blocked'),
            kpiOffline: root.querySelector('.js-equipos-kpi-offline'),
            kpiPermanent: root.querySelector('.js-equipos-kpi-permanent'),
            kpiGuest: root.querySelector('.js-equipos-kpi-guest'),
        };

        const nameModalEl = document.getElementById('equipoNameModal');
        const detailModalEl = document.getElementById('equipoDetailModal');
        const liveModalEl = document.getElementById('equiposLiveModal');
        const scannerModalEl = document.getElementById('equipoScannerModal');

        [nameModalEl, detailModalEl, liveModalEl, scannerModalEl].forEach((modal) => {
            if (modal instanceof HTMLElement && modal.parentElement !== document.body) {
                document.body.appendChild(modal);
            }
        });

        const nameModal = nameModalEl instanceof HTMLElement && window.bootstrap?.Modal
            ? window.bootstrap.Modal.getOrCreateInstance(nameModalEl)
            : null;
        const detailModal = detailModalEl instanceof HTMLElement && window.bootstrap?.Modal
            ? window.bootstrap.Modal.getOrCreateInstance(detailModalEl)
            : null;
        const liveModal = liveModalEl instanceof HTMLElement && window.bootstrap?.Modal
            ? window.bootstrap.Modal.getOrCreateInstance(liveModalEl)
            : null;
        const scannerModal = scannerModalEl instanceof HTMLElement && window.bootstrap?.Modal
            ? window.bootstrap.Modal.getOrCreateInstance(scannerModalEl)
            : null;

        const nameForm = {
            form: nameModalEl?.querySelector('.js-equipo-name-form'),
            id: nameModalEl?.querySelector('.js-equipo-name-id'),
            input: nameModalEl?.querySelector('.js-equipo-name-input'),
            error: nameModalEl?.querySelector('.js-equipo-name-error'),
            submit: nameModalEl?.querySelector('.js-equipo-name-submit'),
        };

        const detail = {
            title: detailModalEl?.querySelector('.js-equipo-detail-title'),
            subtitle: detailModalEl?.querySelector('.js-equipo-detail-subtitle'),
            hero: detailModalEl?.querySelector('.js-equipo-detail-hero'),
            visual: detailModalEl?.querySelector('.js-equipo-detail-visual'),
            relations: detailModalEl?.querySelector('.js-equipo-detail-relations'),
            terminalLog: detailModalEl?.querySelector('.js-equipo-terminal-log'),
            terminalForm: detailModalEl?.querySelector('.js-equipo-terminal-form'),
            terminalInput: detailModalEl?.querySelector('.js-equipo-terminal-input'),
            terminalSubmit: detailModalEl?.querySelector('.js-equipo-terminal-submit'),
            edit: detailModalEl?.querySelector('.js-equipo-detail-edit'),
            stream: detailModalEl?.querySelector('.js-equipo-detail-stream'),
            block: detailModalEl?.querySelector('.js-equipo-detail-block'),
            unblock: detailModalEl?.querySelector('.js-equipo-detail-unblock'),
            delete: detailModalEl?.querySelector('.js-equipo-detail-delete'),
        };

        const live = {
            grid: liveModalEl?.querySelector('.js-equipos-live-grid'),
            refresh: liveModalEl?.querySelector('.js-equipos-live-refresh'),
        };

        const scanner = {
            video: scannerModalEl?.querySelector('.js-equipo-scanner-video'),
            status: scannerModalEl?.querySelector('.js-equipo-scanner-status'),
            camera: scannerModalEl?.querySelector('.js-equipo-scanner-camera'),
            start: scannerModalEl?.querySelector('.js-equipo-scanner-start'),
            stop: scannerModalEl?.querySelector('.js-equipo-scanner-stop'),
            file: scannerModalEl?.querySelector('.js-equipo-scanner-file'),
            stream: null,
            detector: null,
            raf: 0,
            busy: false,
            devices: [],
        };

        const state = {
            page: 1,
            perPage: 12,
            rows: new Map(),
            pagination: null,
            loading: false,
            requestToken: 0,
            searchTimer: 0,
            refreshTimer: 0,
            liveTimer: 0,
            fullscreen: false,
            currentEquipoId: 0,
            currentDetailRow: null,
            detailFrameTimer: 0,
            streamSessionId: '',
            streamPeer: null,
            streamPollTimer: 0,
            streamRemoteDescriptionSet: false,
            streamHostCandidatesSeen: 0,
            streamMedia: null,
        };

        const alerts = () => window.BISAlerts || null;

        const notify = (type, message) => {
            const text = String(message || '').trim();
            if (text === '') return;
            const api = alerts();
            if (api?.toast) {
                api.toast(type, text);
                return;
            }
            window.alert(text);
        };

        const confirmAction = async (title, text) => {
            const api = alerts();
            if (!api?.confirm) {
                return window.confirm(`${title}\n\n${text}`);
            }
            const result = await api.confirm({
                icon: 'warning',
                title,
                text,
                confirmButtonText: 'Si, continuar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#111827',
            });
            return Boolean(result?.isConfirmed);
        };

        const confirmWithKeyword = async ({
            title,
            text,
            keyword = 'CONFIRMAR',
            confirmButtonText = 'Confirmar',
        }) => {
            const api = alerts();
            if (!api?.confirm) {
                const value = window.prompt(`${title}\n\n${text}\n\nEscribe ${keyword} para continuar.`);
                return value === keyword;
            }
            const result = await api.confirm({
                icon: 'warning',
                title,
                text,
                input: 'text',
                inputPlaceholder: keyword,
                confirmButtonText,
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#dc2626',
                preConfirm: (value) => {
                    if (String(value || '').trim() !== keyword) {
                        window.Swal?.showValidationMessage?.(`Debes escribir ${keyword} exactamente.`);
                        return false;
                    }
                    return true;
                },
            });
            return Boolean(result?.isConfirmed);
        };

        const jsonHeaders = {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken,
        };

        const getFilters = () => ({
            q: String(ui.q?.value || '').trim(),
            estado: String(ui.estado?.value || '').trim(),
            tipo_registro: String(ui.tipo?.value || '').trim(),
        });

        const buildListUrl = ({ page = state.page, perPage = state.perPage, filters = getFilters() } = {}) => {
            const params = new URLSearchParams();
            params.set('page', String(page));
            params.set('per_page', String(perPage));
            Object.entries(filters).forEach(([key, value]) => {
                const text = String(value || '').trim();
                if (text !== '') {
                    params.set(key, text);
                }
            });
            return `${urls.list}?${params.toString()}`;
        };

        const statusChip = (row) => {
            const badge = String(row?.estado_badge || 'is-warning');
            const label = String(row?.estado_label || 'Desconectado');
            return `<span class="products-mobile-chip equipos-monitor-status-chip ${e(badge)}">${e(label)}</span>`;
        };

        const typeChip = (row) => {
            const type = String(row?.tipo_registro || 'permanente').toLowerCase();
            const label = type === 'invitado' ? 'Invitado' : 'Permanente';
            const cls = type === 'invitado' ? 'is-info' : 'is-primary';
            return `<span class="products-mobile-chip equipos-monitor-type-chip ${cls}">${label}</span>`;
        };

        const syncFullscreenButton = () => {
            if (!(ui.fullscreen instanceof HTMLButtonElement)) return;
            const icon = ui.fullscreen.querySelector('i');
            ui.fullscreen.classList.toggle('is-active', state.fullscreen);
            ui.fullscreen.setAttribute('aria-pressed', state.fullscreen ? 'true' : 'false');
            ui.fullscreen.setAttribute('title', state.fullscreen ? 'Salir de pantalla completa' : 'Pantalla completa');
            ui.fullscreen.setAttribute('aria-label', state.fullscreen ? 'Salir de pantalla completa' : 'Pantalla completa');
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

        const actionButtons = (row) => {
            const id = Number(row?.id || 0);
            const blockButton = row?.bloqueado
                ? `
                    <button type="button" class="btn btn-sm master-action-btn equipos-action-unblock js-equipo-unblock" data-id="${id}" title="Desbloquear acceso" aria-label="Desbloquear acceso">
                        <i class="bi bi-shield-check" aria-hidden="true"></i>
                    </button>
                `
                : `
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-equipo-block" data-id="${id}" title="Bloquear acceso" aria-label="Bloquear acceso">
                        <i class="bi bi-shield-lock-fill" aria-hidden="true"></i>
                    </button>
                `;

            return `
                <div class="equipos-monitor-actions">
                    ${canEdit ? `
                        <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-equipo-edit" data-id="${id}" title="Editar nombre" aria-label="Editar nombre">
                            <i class="bi bi-pencil-square" aria-hidden="true"></i>
                        </button>
                        ${blockButton}
                        <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-equipo-delete" data-id="${id}" title="Eliminar equipo" aria-label="Eliminar equipo">
                            <i class="bi bi-trash3-fill" aria-hidden="true"></i>
                        </button>
                    ` : ''}
                </div>
            `;
        };

        const equipoMainMarkup = (row) => `
            <div class="equipos-monitor-main">
                <span class="equipos-monitor-avatar" aria-hidden="true">
                    <i class="bi bi-pc-display-horizontal"></i>
                </span>
                <div class="min-w-0">
                    <div class="equipos-monitor-name">${e(row?.nombre || 'Equipo de trabajo')}</div>
                    <div class="equipos-monitor-meta">${e(row?.codigo || 'sin codigo')}</div>
                </div>
            </div>
        `;

        const ipMarkup = (row) => {
            const ip = String(row?.ip_ultima || '').trim() || '--';
            const label = String(row?.ip_source_label || '').trim() || 'Sin origen detectado';
            return `
                <div class="equipos-monitor-ip">
                    <strong>${e(ip)}</strong>
                    <span>${e(label)}</span>
                </div>
            `;
        };

        const buildFrameUrl = (id) => {
            const equipoId = Number(id || 0);
            if (equipoId <= 0 || urls.frame === '') return '';
            const base = routeWithId(urls.frame, equipoId);
            const separator = base.includes('?') ? '&' : '?';
            return `${base}${separator}ts=${Date.now()}`;
        };

        const previewLabel = (row) => {
            const updatedAt = String(row?.remote_preview?.updated_at || '').trim();
            if (updatedAt !== '') {
                return `Actualizado ${updatedAt}`;
            }
            return String(row?.heartbeat_lag_label || 'Sin latido');
        };

        const rtcConfig = {
            iceServers: [
                { urls: ['stun:stun.l.google.com:19302'] },
            ],
        };

        const renderRows = (rows) => {
            const list = Array.isArray(rows) ? rows : [];
            state.rows = new Map(list.map((row) => [Number(row?.id || 0), row]).filter(([id]) => id > 0));

            if (ui.rows instanceof HTMLElement) {
                if (!list.length) {
                    ui.rows.innerHTML = '<tr><td colspan="8" class="py-4 text-muted">No hay equipos para mostrar.</td></tr>';
                } else {
                    ui.rows.innerHTML = list.map((row) => {
                        const id = Number(row?.id || 0);
                        const visual = row?.visual || {};
                        const owner = String(row?.owner_name || '').trim() || 'Sin usuario';
                        const ownerEmail = String(row?.owner_email || '').trim();
                        const platform = [row?.plataforma, row?.navegador].map((item) => String(item || '').trim()).filter(Boolean).join(' / ') || '--';

                        return `
                            <tr class="equipos-monitor-row js-equipo-row" data-id="${id}">
                                <td>${statusChip(row)}</td>
                                <td>${equipoMainMarkup(row)}</td>
                                <td>
                                    <div class="equipos-monitor-user">${e(owner)}</div>
                                    <div class="equipos-monitor-meta">${e(ownerEmail)}</div>
                                </td>
                                <td>
                                    <div class="equipos-monitor-activity">${e(visual.activity || 'Sin telemetria')}</div>
                                    <div class="equipos-monitor-meta">${e(visual.screen || visual.route || 'Sistema del equipo')}</div>
                                </td>
                                <td>
                                    <div class="equipos-monitor-user">${e(row?.heartbeat_lag_label || 'Sin latido')}</div>
                                    <div class="equipos-monitor-meta">${e(row?.ultimo_heartbeat_at || '--')}</div>
                                </td>
                                <td>${e(platform)}</td>
                                <td>${ipMarkup(row)}</td>
                                <td class="text-end">${actionButtons(row)}</td>
                            </tr>
                        `;
                    }).join('');
                }
            }

            if (ui.mobileCards instanceof HTMLElement) {
                if (!list.length) {
                    ui.mobileCards.innerHTML = '<article class="products-mobile-card"><p class="mb-0 text-muted">No hay equipos para mostrar.</p></article>';
                } else {
                    ui.mobileCards.innerHTML = list.map((row) => {
                        const id = Number(row?.id || 0);
                        const visual = row?.visual || {};
                        const owner = String(row?.owner_name || '').trim() || 'Sin usuario';
                        return `
                            <article class="products-mobile-card equipos-monitor-mobile-card js-equipo-card" data-id="${id}">
                                <div class="products-mobile-card-head">
                                    <div class="products-mobile-card-head-main">
                                        ${equipoMainMarkup(row)}
                                    </div>
                                    <div class="products-mobile-card-actions">
                                        ${statusChip(row)}
                                        ${typeChip(row)}
                                    </div>
                                </div>
                                <div class="equipos-monitor-mobile-block">
                                    <span><i class="bi bi-person-circle" aria-hidden="true"></i>${e(owner)}</span>
                                    <span><i class="bi bi-activity" aria-hidden="true"></i>${e(visual.activity || 'Sin telemetria')}</span>
                                    <span><i class="bi bi-wifi" aria-hidden="true"></i>${e(row?.heartbeat_lag_label || 'Sin latido')}</span>
                                    <span><i class="bi bi-globe2" aria-hidden="true"></i>${e(String(row?.ip_ultima || '--').trim() || '--')} <small>${e(String(row?.ip_source_label || '').trim() || 'red actual')}</small></span>
                                </div>
                                ${actionButtons(row)}
                            </article>
                        `;
                    }).join('');
                }
            }
        };

        const renderSummary = (summary) => {
            const data = summary || {};
            if (ui.kpiTotal instanceof HTMLElement) ui.kpiTotal.textContent = n(data.total);
            if (ui.kpiOnline instanceof HTMLElement) ui.kpiOnline.textContent = n(data.online);
            if (ui.kpiBlocked instanceof HTMLElement) ui.kpiBlocked.textContent = n(data.blocked);
            if (ui.kpiOffline instanceof HTMLElement) ui.kpiOffline.textContent = n(data.offline);
            if (ui.kpiPermanent instanceof HTMLElement) ui.kpiPermanent.textContent = n(data.permanent);
            if (ui.kpiGuest instanceof HTMLElement) ui.kpiGuest.textContent = n(data.guest);
        };

        const renderPagination = (meta) => {
            state.pagination = meta || {};
            if (!(ui.pagination instanceof HTMLElement)) return;

            const current = Number(meta?.current_page || 1);
            const last = Math.max(1, Number(meta?.last_page || 1));
            if (last <= 1) {
                ui.pagination.innerHTML = '';
                return;
            }

            const start = Math.max(1, Math.min(current - 2, last - 4));
            const end = Math.min(last, start + 4);
            const pages = [];
            for (let page = start; page <= end; page += 1) {
                pages.push(`
                    <button type="button" class="master-page-btn ${page === current ? 'is-active' : ''}" data-page="${page}">
                        ${page}
                    </button>
                `);
            }

            ui.pagination.innerHTML = `
                <button type="button" class="master-page-btn" data-page="${Math.max(1, current - 1)}" ${current <= 1 ? 'disabled' : ''} aria-label="Pagina anterior">
                    <i class="bi bi-chevron-left" aria-hidden="true"></i>
                </button>
                ${pages.join('')}
                <button type="button" class="master-page-btn" data-page="${Math.min(last, current + 1)}" ${current >= last ? 'disabled' : ''} aria-label="Pagina siguiente">
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                </button>
                <span class="master-page-info">Pagina ${current} de ${last}</span>
            `;
        };

        const loadList = async (silent = false) => {
            if (urls.list === '' || state.loading) return;
            const token = state.requestToken + 1;
            state.requestToken = token;
            state.loading = true;
            root.classList.toggle('is-loading', !silent);

            try {
                const response = await fetch(buildListUrl(), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });
                const payload = await response.json().catch(() => ({}));
                if (token !== state.requestToken) return;
                if (!response.ok || payload?.ok === false) {
                    if (!silent) {
                        notify('warning', payload?.message || 'No se pudo cargar el monitoreo de equipos.');
                    }
                    return;
                }

                renderRows(payload?.rows);
                renderSummary(payload?.summary);
                renderPagination(payload?.pagination);
                if (ui.serverTime instanceof HTMLElement) {
                    ui.serverTime.textContent = String(payload?.server_time || '--');
                }
            } catch {
                if (!silent) {
                    notify('error', 'Error de conexion cargando equipos.');
                }
            } finally {
                if (token === state.requestToken) {
                    state.loading = false;
                    root.classList.remove('is-loading');
                }
            }
        };

        const fetchEquipo = async (id) => {
            const equipoId = Number(id || 0);
            if (equipoId <= 0 || urls.show === '') return null;
            const response = await fetch(routeWithId(urls.show, equipoId), {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok || payload?.ok === false) {
                notify('warning', payload?.message || 'No se pudo cargar el equipo.');
                return null;
            }
            return payload;
        };

        const openNameModal = (rowOrId) => {
            if (!canEdit || !nameModal) return;
            const row = typeof rowOrId === 'object'
                ? rowOrId
                : (state.rows.get(Number(rowOrId || 0)) || state.currentDetailRow || null);
            const id = Number(row?.id || rowOrId || 0);
            if (id <= 0) return;
            if (nameForm.id instanceof HTMLInputElement) nameForm.id.value = String(id);
            if (nameForm.input instanceof HTMLInputElement) {
                nameForm.input.value = String(row?.nombre || row?.nombre_visible || '').trim();
                nameForm.input.classList.remove('is-invalid');
            }
            if (nameForm.error instanceof HTMLElement) nameForm.error.textContent = '';
            nameModal.show();
            window.setTimeout(() => nameForm.input?.focus?.(), 160);
        };

        const submitName = async () => {
            if (!(nameForm.form instanceof HTMLFormElement) || urls.updateName === '') return;
            const id = Number(nameForm.id?.value || 0);
            const name = String(nameForm.input?.value || '').trim();
            if (id <= 0 || name === '') {
                if (nameForm.input instanceof HTMLInputElement) nameForm.input.classList.add('is-invalid');
                if (nameForm.error instanceof HTMLElement) nameForm.error.textContent = 'Indica un nombre visible.';
                return;
            }

            if (nameForm.submit instanceof HTMLButtonElement) nameForm.submit.disabled = true;
            try {
                const response = await fetch(routeWithId(urls.updateName, id), {
                    method: 'PATCH',
                    headers: jsonHeaders,
                    credentials: 'same-origin',
                    body: JSON.stringify({ nombre_visible: name }),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload?.ok === false) {
                    if (nameForm.input instanceof HTMLInputElement) nameForm.input.classList.add('is-invalid');
                    if (nameForm.error instanceof HTMLElement) nameForm.error.textContent = payload?.message || 'No se pudo actualizar el nombre.';
                    notify('warning', payload?.message || 'No se pudo actualizar el nombre.');
                    return;
                }
                notify('success', payload?.message || 'Nombre actualizado.');
                nameModal?.hide();
                if (payload?.equipo && Number(payload.equipo.id || 0) === Number(state.currentEquipoId || 0)) {
                    state.currentDetailRow = payload.equipo;
                    renderDetail(payload.equipo, null, { keepTerminal: true });
                }
                await loadList(true);
            } catch {
                notify('error', 'Error de conexion actualizando el equipo.');
            } finally {
                if (nameForm.submit instanceof HTMLButtonElement) nameForm.submit.disabled = false;
            }
        };

        const renderDetailHero = (row) => {
            if (!(detail.hero instanceof HTMLElement)) return;
            detail.hero.innerHTML = `
                <span class="equipos-monitor-detail-avatar" aria-hidden="true">
                    <i class="bi bi-pc-display-horizontal"></i>
                </span>
                <div class="equipos-monitor-detail-identity">
                    <strong>${e(row?.nombre || 'Equipo de trabajo')}</strong>
                    <span>${e(row?.codigo || 'sin codigo')}</span>
                    <div class="equipos-monitor-detail-chips">
                        ${statusChip(row)}
                        ${typeChip(row)}
                    </div>
                </div>
                <div class="equipos-monitor-detail-access">
                    <small>Ultimo latido</small>
                    <strong>${e(row?.heartbeat_lag_label || 'Sin latido')}</strong>
                    <span>${e(row?.ultimo_heartbeat_at || '--')}</span>
                </div>
            `;
        };

        const renderVisual = (row) => {
            if (!(detail.visual instanceof HTMLElement)) return;
            const visual = row?.visual || {};
            const active = String(row?.estado_efectivo || '') === 'activo';
            const total = visual.cart_total === null || visual.cart_total === undefined || visual.cart_total === ''
                ? '--'
                : n(visual.cart_total);
            const hasPreview = Boolean(row?.remote_preview?.available);
            const frameUrl = hasPreview ? buildFrameUrl(row?.id) : '';
            const fallbackStage = hasPreview ? `
                <div class="equipos-monitor-visual-preview">
                    <img
                        src="${e(frameUrl)}"
                        alt="Escritorio en vivo de ${e(row?.nombre || 'Equipo de trabajo')}"
                        class="js-equipo-detail-frame"
                        data-base-url="${e(routeWithId(urls.frame, Number(row?.id || 0)))}"
                    >
                    <div class="equipos-monitor-visual-overlay">
                        <h4>${e(visual.screen || 'Escritorio del equipo')}</h4>
                        <p>${e(visual.activity || 'Escritorio compartido del usuario')}</p>
                        <small>${e(previewLabel(row))}</small>
                    </div>
                </div>
            ` : `
                <div class="equipos-monitor-stream-placeholder">
                    <h4>${e(visual.screen || 'Equipo BIS')}</h4>
                    <p>${e(visual.activity || 'Solicita video en vivo para ver el escritorio completo de este equipo.')}</p>
                    <small>En el equipo remoto abre el Agente del Equipo y comparte el escritorio para habilitar este video.</small>
                </div>
            `;
            detail.visual.innerHTML = `
                <div class="equipos-monitor-visual-frame ${active ? 'is-live' : ''}">
                    <div class="equipos-monitor-visual-bar">
                        <span></span><span></span><span></span>
                    </div>
                    <div class="equipos-monitor-visual-screen">
                        <div class="equipos-monitor-visual-status">
                            <i class="bi ${active ? 'bi-broadcast-pin' : 'bi-broadcast'}" aria-hidden="true"></i>
                            Escritorio en vivo del equipo
                        </div>
                        <div class="equipos-monitor-stream-stage js-equipo-stream-stage">${fallbackStage}</div>
                        <div class="equipos-monitor-stream-state js-equipo-stream-state">
                            ${hasPreview ? 'Vista previa disponible. Puedes abrir el escritorio en vivo.' : 'Sin video activo. Inicia el agente de pantalla en el equipo.'}
                        </div>
                        <div class="equipos-monitor-visual-grid">
                            <span><small>Contexto</small><strong>${e(visual.route || 'Sistema del equipo')}</strong></span>
                            <span><small>Dato visual</small><strong>${e(total)}</strong></span>
                            <span><small>Plataforma</small><strong>${e(row?.plataforma || '--')}</strong></span>
                            <span><small>Navegador</small><strong>${e(row?.navegador || '--')}</strong></span>
                            <span><small>IP actual</small><strong>${e(row?.ip_ultima || '--')}</strong></span>
                            <span><small>Origen IP</small><strong>${e(row?.ip_source_label || row?.network_host || '--')}</strong></span>
                        </div>
                    </div>
                </div>
            `;
        };

        const renderRelations = (relations) => {
            if (!(detail.relations instanceof HTMLElement)) return;
            const list = Array.isArray(relations) ? relations : [];
            if (!list.length) {
                detail.relations.innerHTML = '<div class="equipos-monitor-detail-empty">Sin relaciones criticas registradas.</div>';
                return;
            }
            detail.relations.innerHTML = list.map((item) => `
                <div class="equipos-monitor-detail-item">
                    <span>${e(item?.label || item?.table || 'Relacion')}</span>
                    <strong>${n(item?.count)}</strong>
                </div>
            `).join('');
        };

        const terminalLine = (line, kind = '') => `
            <div class="equipos-monitor-terminal-line ${kind ? `is-${e(kind)}` : ''}">
                ${e(line)}
            </div>
        `;

        const renderTerminalLines = (lines, { append = false } = {}) => {
            if (!(detail.terminalLog instanceof HTMLElement)) return;
            const html = (Array.isArray(lines) ? lines : [])
                .map((line) => terminalLine(line))
                .join('');
            if (append) {
                detail.terminalLog.insertAdjacentHTML('beforeend', html);
            } else {
                detail.terminalLog.innerHTML = html;
            }
            detail.terminalLog.scrollTop = detail.terminalLog.scrollHeight;
        };

        const renderDetail = (row, relations = null, { keepTerminal = false } = {}) => {
            state.currentDetailRow = row || null;
            const id = Number(row?.id || 0);
            state.currentEquipoId = id;
            if (detail.title instanceof HTMLElement) detail.title.textContent = String(row?.nombre || 'Monitoreo del equipo');
            if (detail.subtitle instanceof HTMLElement) {
                detail.subtitle.textContent = `${String(row?.codigo || 'sin codigo')} | ${String(row?.owner_name || 'sin usuario')}`;
            }
            renderDetailHero(row);
            renderVisual(row);
            if (relations !== null) renderRelations(relations);
            if (!keepTerminal) renderTerminalLines(['BIS Terminal listo.', 'Escribe ayuda para ver comandos permitidos.']);
            if (detail.block instanceof HTMLButtonElement) detail.block.classList.toggle('d-none', Boolean(row?.bloqueado));
            if (detail.unblock instanceof HTMLButtonElement) detail.unblock.classList.toggle('d-none', !Boolean(row?.bloqueado));
            if (detail.delete instanceof HTMLButtonElement) detail.delete.classList.toggle('d-none', id <= 0);
            if (detail.stream instanceof HTMLButtonElement) {
                detail.stream.classList.toggle('d-none', id <= 0);
            }
            syncStreamStage();
        };

        const updateStreamButton = () => {
            if (!(detail.stream instanceof HTMLButtonElement)) return;
            const icon = detail.stream.querySelector('i');
            const active = state.streamPeer instanceof RTCPeerConnection;
            detail.stream.setAttribute('title', active ? 'Detener escritorio en vivo' : 'Ver escritorio en vivo');
            detail.stream.setAttribute('aria-label', active ? 'Detener escritorio en vivo' : 'Ver escritorio en vivo');
            detail.stream.classList.toggle('page-btn-danger', active);
            detail.stream.classList.toggle('page-btn-special', !active);
            if (icon instanceof HTMLElement) {
                icon.className = active ? 'bi bi-camera-video-off-fill' : 'bi bi-camera-video-fill';
            }
        };

        const streamStatusEl = () => detail.visual instanceof HTMLElement
            ? detail.visual.querySelector('.js-equipo-stream-state')
            : null;

        const streamStageEl = () => detail.visual instanceof HTMLElement
            ? detail.visual.querySelector('.js-equipo-stream-stage')
            : null;

        const setStreamStatus = (text) => {
            const element = streamStatusEl();
            if (element instanceof HTMLElement) {
                element.textContent = String(text || '');
            }
        };

        const syncStreamStage = () => {
            const stage = streamStageEl();
            if (!(stage instanceof HTMLElement)) return;

            if (state.streamMedia instanceof MediaStream && Number(state.currentEquipoId || 0) > 0 && Number(state.currentDetailRow?.id || 0) === Number(state.currentEquipoId || 0)) {
                stage.innerHTML = '<video class="equipos-monitor-stream-video js-equipo-stream-video" autoplay playsinline></video>';
                const video = stage.querySelector('.js-equipo-stream-video');
                if (video instanceof HTMLVideoElement) {
                    video.srcObject = state.streamMedia;
                }
            }
            updateStreamButton();
        };

        const clearStreamPoll = () => {
            window.clearInterval(state.streamPollTimer);
            state.streamPollTimer = 0;
        };

        const closeRemoteStreamSession = async (sessionId, equipoId, reason = 'viewer_closed') => {
            if (sessionId === '' || equipoId <= 0 || urls.streamClose === '') return;
            try {
                await fetch(routeWithSession(urls.streamClose, equipoId, sessionId), {
                    method: 'POST',
                    headers: jsonHeaders,
                    credentials: 'same-origin',
                    body: JSON.stringify({ reason }),
                });
            } catch {
                // Ignore close errors while tearing down.
            }
        };

        const stopViewerStream = async ({ closeRemote = true, reason = 'viewer_closed', rerender = true } = {}) => {
            clearStreamPoll();
            if (state.streamPeer instanceof RTCPeerConnection) {
                try {
                    state.streamPeer.ontrack = null;
                    state.streamPeer.onicecandidate = null;
                    state.streamPeer.close();
                } catch {
                    // Ignore close failures.
                }
            }
            const sessionId = String(state.streamSessionId || '');
            const equipoId = Number(state.currentEquipoId || 0);
            state.streamPeer = null;
            state.streamSessionId = '';
            state.streamRemoteDescriptionSet = false;
            state.streamHostCandidatesSeen = 0;
            state.streamMedia = null;
            if (closeRemote && sessionId !== '' && equipoId > 0) {
                await closeRemoteStreamSession(sessionId, equipoId, reason);
            }
            if (rerender && state.currentDetailRow) {
                renderVisual(state.currentDetailRow);
            }
            syncStreamStage();
        };

        const postViewerCandidate = async (sessionId, equipoId, candidate) => {
            if (!candidate || urls.streamViewerCandidate === '') return;
            await fetch(routeWithSession(urls.streamViewerCandidate, equipoId, sessionId), {
                method: 'POST',
                headers: jsonHeaders,
                credentials: 'same-origin',
                body: JSON.stringify({ candidate }),
            }).catch(() => {});
        };

        const postViewerAnswer = async (sessionId, equipoId, answer) => {
            const response = await fetch(routeWithSession(urls.streamAnswer, equipoId, sessionId), {
                method: 'POST',
                headers: jsonHeaders,
                credentials: 'same-origin',
                body: JSON.stringify({ answer }),
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok || payload?.ok === false) {
                throw new Error(payload?.message || 'No se pudo enviar la respuesta del visor.');
            }
        };

        const pollViewerStream = async () => {
            const sessionId = String(state.streamSessionId || '');
            const equipoId = Number(state.currentEquipoId || 0);
            if (!(state.streamPeer instanceof RTCPeerConnection) || sessionId === '' || equipoId <= 0 || urls.streamShow === '') {
                return;
            }

            try {
                const response = await fetch(routeWithSession(urls.streamShow, equipoId, sessionId), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload?.ok === false) {
                    throw new Error(payload?.message || 'La sesion de video ya no esta disponible.');
                }

                const session = payload?.session || {};
                if (String(session?.status || '') === 'closed') {
                    setStreamStatus('La transmision del escritorio fue cerrada por el equipo.');
                    await stopViewerStream({ closeRemote: false, reason: 'host_closed', rerender: true });
                    return;
                }

                if (session?.offer && !state.streamRemoteDescriptionSet) {
                    await state.streamPeer.setRemoteDescription(session.offer);
                    state.streamRemoteDescriptionSet = true;
                    const answer = await state.streamPeer.createAnswer();
                    await state.streamPeer.setLocalDescription(answer);
                    await postViewerAnswer(sessionId, equipoId, state.streamPeer.localDescription?.toJSON?.() || answer);
                    setStreamStatus('Negociando video en vivo...');
                }

                const hostCandidates = Array.isArray(session?.host_candidates) ? session.host_candidates : [];
                for (let index = state.streamHostCandidatesSeen; index < hostCandidates.length; index += 1) {
                    const candidate = hostCandidates[index];
                    if (!candidate) continue;
                    try {
                        await state.streamPeer.addIceCandidate(candidate);
                    } catch {
                        // Ignore malformed candidate packets.
                    }
                }
                state.streamHostCandidatesSeen = hostCandidates.length;
            } catch (error) {
                setStreamStatus(error instanceof Error ? error.message : 'Error consultando el video remoto.');
            }
        };

        const startViewerStream = async () => {
            const equipoId = Number(state.currentEquipoId || 0);
            if (equipoId <= 0 || urls.streamCreate === '' || urls.streamShow === '') return;
            await stopViewerStream({ closeRemote: true, reason: 'switch_stream', rerender: false });

            const response = await fetch(routeWithId(urls.streamCreate, equipoId), {
                method: 'POST',
                headers: jsonHeaders,
                credentials: 'same-origin',
                body: JSON.stringify({}),
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok || payload?.ok === false) {
                throw new Error(payload?.message || 'No se pudo crear la sesion de escritorio en vivo.');
            }

            state.streamSessionId = String(payload?.session?.id || '').trim();
            state.streamPeer = new RTCPeerConnection(rtcConfig);
            state.streamRemoteDescriptionSet = false;
            state.streamHostCandidatesSeen = 0;
            state.streamMedia = null;

            state.streamPeer.addTransceiver('video', { direction: 'recvonly' });
            state.streamPeer.ontrack = (event) => {
                const media = event.streams?.[0] || new MediaStream([event.track]);
                state.streamMedia = media;
                setStreamStatus('Escritorio del equipo conectado.');
                syncStreamStage();
            };
            state.streamPeer.onicecandidate = (event) => {
                if (event.candidate && state.streamSessionId !== '') {
                    void postViewerCandidate(state.streamSessionId, equipoId, event.candidate.toJSON());
                }
            };
            state.streamPeer.onconnectionstatechange = () => {
                const connectionState = String(state.streamPeer?.connectionState || '').trim();
                if (connectionState === 'connected') {
                    setStreamStatus('Escritorio en tiempo real conectado.');
                } else if (['failed', 'disconnected', 'closed'].includes(connectionState)) {
                    void stopViewerStream({ closeRemote: true, reason: 'viewer_connection_lost', rerender: true });
                }
            };

            renderVisual(state.currentDetailRow || {});
            syncStreamStage();
            setStreamStatus('Solicitud enviada. En el equipo abre Agente del Equipo y comparte el escritorio.');
            clearStreamPoll();
            void pollViewerStream();
            state.streamPollTimer = window.setInterval(() => {
                void pollViewerStream();
            }, 1000);
        };

        const stopDetailFrameRefresh = () => {
            window.clearInterval(state.detailFrameTimer);
            state.detailFrameTimer = 0;
        };

        const refreshDetailFrame = () => {
            if (!(detail.visual instanceof HTMLElement) || Number(state.currentEquipoId || 0) <= 0) return;
            const image = detail.visual.querySelector('.js-equipo-detail-frame');
            if (!(image instanceof HTMLImageElement)) return;
            const baseUrl = String(image.dataset.baseUrl || '').trim();
            if (baseUrl === '') return;
            const separator = baseUrl.includes('?') ? '&' : '?';
            image.src = `${baseUrl}${separator}ts=${Date.now()}`;
        };

        const startDetailFrameRefresh = () => {
            stopDetailFrameRefresh();
            if (!(detailModalEl instanceof HTMLElement) || !detailModalEl.classList.contains('show')) {
                return;
            }
            refreshDetailFrame();
            state.detailFrameTimer = window.setInterval(refreshDetailFrame, 2500);
        };

        const openDetail = async (id, focusTerminal = false) => {
            if (Number(state.currentEquipoId || 0) > 0 && Number(state.currentEquipoId || 0) !== Number(id || 0) && state.streamPeer instanceof RTCPeerConnection) {
                await stopViewerStream({ closeRemote: true, reason: 'switch_equipo', rerender: false });
            }
            const payload = await fetchEquipo(id);
            if (!payload) return;
            renderDetail(payload.equipo, payload.relations);
            renderTerminalLines(payload.terminal || [], { append: false });
            detailModal?.show();
            window.setTimeout(startDetailFrameRefresh, 180);
            if (focusTerminal) {
                window.setTimeout(() => detail.terminalInput?.focus?.(), 220);
            }
        };

        const postState = async (id, urlTemplate, body = {}) => {
            const equipoId = Number(id || 0);
            if (equipoId <= 0 || urlTemplate === '') {
                return { ok: false, message: 'Equipo invalido.' };
            }
            try {
                const response = await fetch(routeWithId(urlTemplate, equipoId), {
                    method: 'POST',
                    headers: jsonHeaders,
                    credentials: 'same-origin',
                    body: JSON.stringify(body),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload?.ok === false) {
                    return { ok: false, message: payload?.message || 'No se pudo completar la accion.', payload };
                }
                return { ok: true, message: payload?.message || 'Accion completada.', payload };
            } catch {
                return { ok: false, message: 'Error de conexion con el servidor.' };
            }
        };

        const blockEquipo = async (id) => {
            const equipoId = Number(id || 0);
            if (!canEdit || equipoId <= 0) return;
            const row = state.rows.get(equipoId) || state.currentDetailRow || {};
            const confirmed = await confirmWithKeyword({
                title: 'Bloquear acceso del equipo',
                text: `El equipo ${String(row?.nombre || `#${equipoId}`)} no podra registrar actividad hasta ser desbloqueado.`,
                confirmButtonText: 'Bloquear',
            });
            if (!confirmed) return;
            const result = await postState(equipoId, urls.block, { confirmation: 'CONFIRMAR' });
            if (!result.ok) {
                notify('warning', result.message);
                return;
            }
            notify('success', result.message);
            if (result.payload?.equipo && Number(state.currentEquipoId || 0) === equipoId) {
                renderDetail(result.payload.equipo, null, { keepTerminal: true });
            }
            await loadList(true);
        };

        const unblockEquipo = async (id) => {
            const equipoId = Number(id || 0);
            if (!canEdit || equipoId <= 0) return;
            const confirmed = await confirmAction(
                'Desbloquear equipo',
                'El equipo podra volver a conectarse y reportar actividad.'
            );
            if (!confirmed) return;
            const result = await postState(equipoId, urls.unblock);
            if (!result.ok) {
                notify('warning', result.message);
                return;
            }
            notify('success', result.message);
            if (result.payload?.equipo && Number(state.currentEquipoId || 0) === equipoId) {
                renderDetail(result.payload.equipo, null, { keepTerminal: true });
            }
            await loadList(true);
        };

        const deleteEquipo = async (id) => {
            const equipoId = Number(id || 0);
            if (!canEdit || equipoId <= 0 || urls.destroy === '') return;
            const row = state.rows.get(equipoId) || state.currentDetailRow || {};
            const confirmed = await confirmWithKeyword({
                title: 'Eliminar equipo registrado',
                text: `Se eliminara ${String(row?.nombre || `#${equipoId}`)} solo si no tiene historial critico. Esta accion no se puede deshacer.`,
                confirmButtonText: 'Eliminar',
            });
            if (!confirmed) return;

            try {
                const response = await fetch(routeWithId(urls.destroy, equipoId), {
                    method: 'DELETE',
                    headers: jsonHeaders,
                    credentials: 'same-origin',
                    body: JSON.stringify({ confirmation: 'CONFIRMAR' }),
                });
                const payload = await response.json().catch(() => ({}));
                if (response.status === 409 && payload?.can_block) {
                    notify('warning', payload?.message || 'El equipo no puede eliminarse porque tiene historial.');
                    const shouldBlock = await confirmAction(
                        'Eliminar no permitido',
                        'El equipo tiene historial. Puedes bloquear su acceso para conservar la integridad y evitar nuevos registros.'
                    );
                    if (shouldBlock) {
                        await blockEquipo(equipoId);
                    }
                    return;
                }
                if (!response.ok || payload?.ok === false) {
                    notify('warning', payload?.message || 'No se pudo eliminar el equipo.');
                    return;
                }
                notify('success', payload?.message || 'Equipo eliminado.');
                if (Number(state.currentEquipoId || 0) === equipoId) {
                    detailModal?.hide();
                    state.currentEquipoId = 0;
                    state.currentDetailRow = null;
                }
                await loadList();
            } catch {
                notify('error', 'Error de conexion eliminando el equipo.');
            }
        };

        const submitTerminalCommand = async () => {
            const equipoId = Number(state.currentEquipoId || 0);
            const command = String(detail.terminalInput?.value || '').trim();
            if (!canEdit || equipoId <= 0 || command === '' || urls.terminal === '') return;
            if (command.toLowerCase() === 'limpiar') {
                renderTerminalLines(['Consola limpia.']);
                if (detail.terminalInput instanceof HTMLInputElement) detail.terminalInput.value = '';
                return;
            }

            renderTerminalLines([`bis@equipo-${equipoId}> ${command}`], { append: true });
            if (detail.terminalSubmit instanceof HTMLButtonElement) detail.terminalSubmit.disabled = true;
            try {
                const response = await fetch(routeWithId(urls.terminal, equipoId), {
                    method: 'POST',
                    headers: jsonHeaders,
                    credentials: 'same-origin',
                    body: JSON.stringify({ command }),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload?.ok === false) {
                    renderTerminalLines([payload?.message || 'Comando no ejecutado.'], { append: true });
                    return;
                }
                renderTerminalLines(payload?.lines || [], { append: true });
                if (payload?.equipo) {
                    renderDetail(payload.equipo, null, { keepTerminal: true });
                    await loadList(true);
                }
            } catch {
                renderTerminalLines(['Error de conexion ejecutando el comando.'], { append: true });
            } finally {
                if (detail.terminalSubmit instanceof HTMLButtonElement) detail.terminalSubmit.disabled = false;
                if (detail.terminalInput instanceof HTMLInputElement) {
                    detail.terminalInput.value = '';
                    detail.terminalInput.focus();
                }
            }
        };

        const liveCardMarkup = (row) => {
            const visual = row?.visual || {};
            const active = String(row?.estado_efectivo || '') === 'activo';
            const hasPreview = Boolean(row?.remote_preview?.available);
            return `
                <article class="equipos-monitor-live-card ${active ? 'is-live' : ''}">
                    <div class="equipos-monitor-live-card-head">
                        <strong>${e(row?.nombre || 'Equipo de trabajo')}</strong>
                        ${statusChip(row)}
                    </div>
                    <div class="equipos-monitor-live-screen ${hasPreview ? 'is-preview' : ''}">
                        ${hasPreview ? `
                            <img src="${e(buildFrameUrl(row?.id))}" alt="Vista remota de ${e(row?.nombre || 'Equipo de trabajo')}">
                            <div class="equipos-monitor-live-overlay">
                                <span class="equipos-monitor-live-dot"></span>
                                <h4>${e(visual.screen || 'Escritorio del equipo')}</h4>
                                <p>${e(visual.activity || 'Actividad visual del usuario')}</p>
                                <small>${e(row?.codigo || 'sin codigo')} | ${e(previewLabel(row))}</small>
                            </div>
                        ` : `
                            <span class="equipos-monitor-live-dot"></span>
                            <h4>${e(visual.screen || 'Escritorio del equipo')}</h4>
                            <p>${e(visual.activity || 'Sin actividad reportada')}</p>
                            <small>${e(row?.codigo || 'sin codigo')} | ${e(row?.heartbeat_lag_label || 'Sin latido')}</small>
                        `}
                    </div>
                    <button type="button" class="btn page-btn-soft btn-icon-only js-equipo-monitor" data-id="${Number(row?.id || 0)}" title="Abrir equipo" aria-label="Abrir equipo">
                        <i class="bi bi-eye-fill" aria-hidden="true"></i>
                    </button>
                </article>
            `;
        };

        const loadLiveGrid = async () => {
            if (!(live.grid instanceof HTMLElement) || urls.list === '') return;
            live.grid.innerHTML = '<div class="equipos-monitor-detail-empty">Actualizando vista general...</div>';
            try {
                const response = await fetch(buildListUrl({
                    page: 1,
                    perPage: 30,
                    filters: {},
                }), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload?.ok === false) {
                    live.grid.innerHTML = '<div class="equipos-monitor-detail-empty">No se pudo cargar la vista general.</div>';
                    return;
                }
                const rows = Array.isArray(payload?.rows) ? payload.rows : [];
                live.grid.innerHTML = rows.length
                    ? rows.map(liveCardMarkup).join('')
                    : '<div class="equipos-monitor-detail-empty">No hay equipos registrados.</div>';
            } catch {
                live.grid.innerHTML = '<div class="equipos-monitor-detail-empty">Error de conexion cargando equipos.</div>';
            }
        };

        const openLiveModal = () => {
            liveModal?.show();
            loadLiveGrid();
            window.clearInterval(state.liveTimer);
            state.liveTimer = window.setInterval(loadLiveGrid, 8000);
        };

        const setScannerStatus = (message, type = '') => {
            if (!(scanner.status instanceof HTMLElement)) return;
            scanner.status.textContent = String(message || '');
            scanner.status.classList.toggle('is-error', type === 'error');
            scanner.status.classList.toggle('is-success', type === 'success');
        };

        const canUseTouchScanner = () => {
            const hasTouch = Number(navigator.maxTouchPoints || 0) > 0
                || window.matchMedia?.('(pointer: coarse)')?.matches;
            const smallSide = Math.min(window.innerWidth || 0, window.innerHeight || 0);
            return Boolean(hasTouch && smallSide <= 1024);
        };

        const syncScannerButton = () => {
            const enabled = canUseTouchScanner();
            root.classList.toggle('is-search-scanner-enabled', enabled);
            if (ui.searchScanner instanceof HTMLButtonElement) {
                ui.searchScanner.disabled = !enabled;
                ui.searchScanner.setAttribute('aria-hidden', enabled ? 'false' : 'true');
            }
        };

        const initDetector = () => {
            if (scanner.detector) return true;
            if (!('BarcodeDetector' in window)) {
                setScannerStatus('Tu navegador no soporta BarcodeDetector. Usa una imagen o escribe la busqueda.', 'error');
                return false;
            }
            try {
                scanner.detector = new window.BarcodeDetector({
                    formats: ['qr_code', 'code_128', 'ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_39'],
                });
                return true;
            } catch {
                scanner.detector = new window.BarcodeDetector();
                return true;
            }
        };

        const fillCameraDevices = async () => {
            if (!(scanner.camera instanceof HTMLSelectElement) || !navigator.mediaDevices?.enumerateDevices) {
                return;
            }
            try {
                const devices = await navigator.mediaDevices.enumerateDevices();
                scanner.devices = devices.filter((device) => device.kind === 'videoinput');
                scanner.camera.innerHTML = scanner.devices.map((device, index) => `
                    <option value="${e(device.deviceId)}">${e(device.label || `Camara ${index + 1}`)}</option>
                `).join('');
            } catch {
                scanner.camera.innerHTML = '';
            }
        };

        const stopScanner = () => {
            if (scanner.raf) {
                window.cancelAnimationFrame(scanner.raf);
                scanner.raf = 0;
            }
            if (scanner.stream) {
                scanner.stream.getTracks().forEach((track) => track.stop());
                scanner.stream = null;
            }
            if (scanner.video instanceof HTMLVideoElement) {
                scanner.video.srcObject = null;
            }
            scanner.busy = false;
        };

        const applyScannedValue = (value) => {
            const text = String(value || '').trim();
            if (text === '') return;
            playScannerSound();
            if (ui.q instanceof HTMLInputElement) {
                ui.q.value = text;
            }
            state.page = 1;
            scannerModal?.hide();
            loadList();
            notify('success', 'Busqueda tomada desde el codigo.');
        };

        const scanFrame = async () => {
            if (!scanner.detector || !(scanner.video instanceof HTMLVideoElement) || scanner.busy) return;
            if (scanner.video.readyState >= 2) {
                scanner.busy = true;
                try {
                    const results = await scanner.detector.detect(scanner.video);
                    const first = Array.isArray(results) ? results[0] : null;
                    if (first?.rawValue) {
                        applyScannedValue(first.rawValue);
                        return;
                    }
                } catch {
                    setScannerStatus('No se pudo leer el codigo en este cuadro.', 'error');
                } finally {
                    scanner.busy = false;
                }
            }
            scanner.raf = window.requestAnimationFrame(scanFrame);
        };

        const startScanner = async () => {
            if (!initDetector()) return;
            stopScanner();
            if (!navigator.mediaDevices?.getUserMedia) {
                setScannerStatus('Este navegador no permite usar la camara desde aqui.', 'error');
                return;
            }
            const deviceId = String(scanner.camera?.value || '').trim();
            const constraints = {
                video: deviceId !== ''
                    ? { deviceId: { exact: deviceId } }
                    : { facingMode: { ideal: 'environment' } },
                audio: false,
            };
            try {
                scanner.stream = await navigator.mediaDevices.getUserMedia(constraints);
                if (scanner.video instanceof HTMLVideoElement) {
                    scanner.video.srcObject = scanner.stream;
                    await scanner.video.play();
                }
                await fillCameraDevices();
                setScannerStatus('Escaneando. Manten el codigo dentro del recuadro.');
                scanner.raf = window.requestAnimationFrame(scanFrame);
            } catch {
                setScannerStatus('No se pudo acceder a la camara. Revisa los permisos.', 'error');
            }
        };

        const scanImageFile = async (file) => {
            if (!file || !initDetector()) return;
            try {
                const bitmap = await createImageBitmap(file);
                const results = await scanner.detector.detect(bitmap);
                bitmap.close?.();
                const first = Array.isArray(results) ? results[0] : null;
                if (first?.rawValue) {
                    applyScannedValue(first.rawValue);
                    return;
                }
                setScannerStatus('No se detecto ningun codigo en la imagen.', 'error');
            } catch {
                setScannerStatus('No se pudo procesar la imagen seleccionada.', 'error');
            }
        };

        const handleActionClick = (target) => {
            const monitorBtn = target.closest('.js-equipo-monitor');
            if (monitorBtn instanceof HTMLElement) {
                openDetail(monitorBtn.dataset.id);
                return true;
            }
            const editBtn = target.closest('.js-equipo-edit');
            if (editBtn instanceof HTMLElement) {
                openNameModal(editBtn.dataset.id);
                return true;
            }
            const terminalBtn = target.closest('.js-equipo-terminal');
            if (terminalBtn instanceof HTMLElement) {
                openDetail(terminalBtn.dataset.id, true);
                return true;
            }
            const blockBtn = target.closest('.js-equipo-block');
            if (blockBtn instanceof HTMLElement) {
                blockEquipo(blockBtn.dataset.id);
                return true;
            }
            const unblockBtn = target.closest('.js-equipo-unblock');
            if (unblockBtn instanceof HTMLElement) {
                unblockEquipo(unblockBtn.dataset.id);
                return true;
            }
            const deleteBtn = target.closest('.js-equipo-delete');
            if (deleteBtn instanceof HTMLElement) {
                deleteEquipo(deleteBtn.dataset.id);
                return true;
            }
            return false;
        };

        const bindEvents = () => {
            if (ui.q instanceof HTMLInputElement) {
                ui.q.addEventListener('input', () => {
                    window.clearTimeout(state.searchTimer);
                    state.searchTimer = window.setTimeout(() => {
                        state.page = 1;
                        loadList(true);
                    }, 300);
                });
            }

            [ui.estado, ui.tipo].forEach((control) => {
                if (!(control instanceof HTMLSelectElement)) return;
                control.addEventListener('change', () => {
                    state.page = 1;
                    loadList();
                });
            });

            if (ui.refresh instanceof HTMLButtonElement) {
                ui.refresh.addEventListener('click', () => {
                    loadList();
                    notify('success', 'Monitoreo actualizado.');
                });
            }

            if (ui.fullscreen instanceof HTMLButtonElement) {
                ui.fullscreen.addEventListener('click', () => {
                    const next = !state.fullscreen;
                    if (!requestParentFullscreenState(next)) {
                        setFullscreenState(next);
                    }
                });
            }

            if (ui.liveAll instanceof HTMLButtonElement) {
                ui.liveAll.addEventListener('click', openLiveModal);
            }

            if (ui.pagination instanceof HTMLElement) {
                ui.pagination.addEventListener('click', (event) => {
                    const button = event.target instanceof Element ? event.target.closest('[data-page]') : null;
                    if (!(button instanceof HTMLElement)) return;
                    const page = Number(button.dataset.page || 0);
                    if (!Number.isInteger(page) || page <= 0 || page === state.page) return;
                    state.page = page;
                    loadList();
                });
            }

            root.addEventListener('click', (event) => {
                const target = event.target instanceof Element ? event.target : null;
                if (!target) return;
                if (handleActionClick(target)) return;
                if (target.closest('button, a, input, select, textarea, label, summary, [data-page]')) return;
            });

            if (live.grid instanceof HTMLElement) {
                live.grid.addEventListener('click', (event) => {
                    const target = event.target instanceof Element ? event.target : null;
                    if (!target) return;
                    if (handleActionClick(target)) {
                        liveModal?.hide();
                    }
                });
            }

            if (live.refresh instanceof HTMLButtonElement) {
                live.refresh.addEventListener('click', loadLiveGrid);
            }

            if (nameForm.form instanceof HTMLFormElement) {
                nameForm.form.addEventListener('submit', (event) => {
                    event.preventDefault();
                    submitName();
                });
            }

            if (detail.edit instanceof HTMLButtonElement) {
                detail.edit.addEventListener('click', () => openNameModal(state.currentDetailRow || state.currentEquipoId));
            }
            if (detail.stream instanceof HTMLButtonElement) {
                detail.stream.addEventListener('click', async () => {
                    if (state.streamPeer instanceof RTCPeerConnection) {
                        await stopViewerStream({ closeRemote: true, reason: 'manual_stop', rerender: true });
                        return;
                    }
                    try {
                        await startViewerStream();
                    } catch (error) {
                        notify('warning', error instanceof Error ? error.message : 'No se pudo iniciar el video en vivo.');
                    }
                });
            }
            if (detail.block instanceof HTMLButtonElement) {
                detail.block.addEventListener('click', () => blockEquipo(state.currentEquipoId));
            }
            if (detail.unblock instanceof HTMLButtonElement) {
                detail.unblock.addEventListener('click', () => unblockEquipo(state.currentEquipoId));
            }
            if (detail.delete instanceof HTMLButtonElement) {
                detail.delete.addEventListener('click', () => deleteEquipo(state.currentEquipoId));
            }
            if (detail.terminalForm instanceof HTMLFormElement) {
                detail.terminalForm.addEventListener('submit', (event) => {
                    event.preventDefault();
                    submitTerminalCommand();
                });
            }

            if (ui.searchScanner instanceof HTMLButtonElement) {
                ui.searchScanner.addEventListener('click', () => {
                    if (!canUseTouchScanner()) return;
                    scannerModal?.show();
                });
            }

            if (scannerModalEl instanceof HTMLElement) {
                scannerModalEl.addEventListener('shown.bs.modal', async () => {
                    initDetector();
                    await fillCameraDevices();
                    await startScanner();
                });
                scannerModalEl.addEventListener('hidden.bs.modal', () => {
                    stopScanner();
                    if (scanner.file instanceof HTMLInputElement) {
                        scanner.file.value = '';
                    }
                });
            }

            if (liveModalEl instanceof HTMLElement) {
                liveModalEl.addEventListener('hidden.bs.modal', () => {
                    window.clearInterval(state.liveTimer);
                    state.liveTimer = 0;
                });
            }

            if (detailModalEl instanceof HTMLElement) {
                detailModalEl.addEventListener('hidden.bs.modal', () => {
                    stopDetailFrameRefresh();
                    void stopViewerStream({ closeRemote: true, reason: 'modal_closed', rerender: false });
                });
            }

            if (scanner.start instanceof HTMLButtonElement) {
                scanner.start.addEventListener('click', () => startScanner());
            }
            if (scanner.stop instanceof HTMLButtonElement) {
                scanner.stop.addEventListener('click', () => {
                    stopScanner();
                    setScannerStatus('Escaneo detenido.');
                });
            }
            if (scanner.camera instanceof HTMLSelectElement) {
                scanner.camera.addEventListener('change', () => startScanner());
            }
            if (scanner.file instanceof HTMLInputElement) {
                scanner.file.addEventListener('change', () => scanImageFile(scanner.file.files?.[0] || null));
            }

            window.addEventListener('resize', syncScannerButton);
            window.addEventListener('message', (event) => {
                if (event.origin !== window.location.origin) return;
                if (event.data?.type !== frameShellFullscreenStateType) return;
                setFullscreenState(Boolean(event.data.active), { applyLocal: false });
            });
            window.addEventListener('beforeunload', () => {
                window.clearInterval(state.refreshTimer);
                window.clearInterval(state.liveTimer);
                stopDetailFrameRefresh();
                void stopViewerStream({ closeRemote: true, reason: 'window_unload', rerender: false });
                stopScanner();
            });
        };

        bindEvents();
        syncFullscreenButton();
        syncScannerButton();
        loadList();
        state.refreshTimer = window.setInterval(() => loadList(true), 8000);
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initInventarioEquiposMonitorModule(document), { once: true });
} else {
    initInventarioEquiposMonitorModule(document);
}

window.addEventListener('bis:app-content-mounted', (event) => {
    initInventarioEquiposMonitorModule(event?.detail?.root || document);
});
