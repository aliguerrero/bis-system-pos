import { playScannerSound } from './scanner-sound';

const initSecurityAttempts = (scope = document) => {
    const roots = Array.from(scope.querySelectorAll('#seguridad-intentos-app'));

    roots.forEach((root) => {
        if (!(root instanceof HTMLElement) || root.dataset.securityAttemptsReady === '1') {
            return;
        }
        root.dataset.securityAttemptsReady = '1';

        const isEmbedded = String(root.dataset.isEmbed || '0') === '1' || window.self !== window.top;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const frameShellFullscreenMessageType = 'bis:frame-shell-fullscreen';
        const frameShellFullscreenStateType = 'bis:frame-shell-fullscreen-state';
        const localFullscreenClass = 'security-attempts-local-fullscreen-open';

        const routeWithId = (template, id) => String(template || '').replace('__id__', encodeURIComponent(String(id)));
        const e = (value) => {
            const div = document.createElement('div');
            div.textContent = value === null || value === undefined ? '' : String(value);
            return div.innerHTML;
        };
        const n = (value, decimals = 0) => Number(value || 0).toLocaleString('es-VE', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals,
        });

        const urls = {
            list: String(root.dataset.listUrl || ''),
            options: String(root.dataset.optionsUrl || ''),
            show: String(root.dataset.showUrlTemplate || ''),
            export: String(root.dataset.exportUrl || ''),
            unlockUser: String(root.dataset.unlockUserUrlTemplate || ''),
        };

        const ui = {
            search: root.querySelector('.js-security-attempts-search'),
            searchScanner: root.querySelector('.js-security-attempts-search-scanner'),
            resultFilter: root.querySelector('.js-security-attempts-result-filter'),
            userStatusFilter: root.querySelector('.js-security-attempts-user-status-filter'),
            branchFilter: root.querySelector('.js-security-attempts-branch-filter'),
            periodFilter: root.querySelector('.js-security-attempts-period-filter'),
            refresh: root.querySelector('.js-security-attempts-refresh'),
            fullscreen: root.querySelector('.js-security-attempts-fullscreen'),
            clear: root.querySelector('.js-security-attempts-clear'),
            export: root.querySelector('.js-security-attempts-export'),
            tbody: root.querySelector('.js-security-attempts-tbody'),
            mobileCards: root.querySelector('.js-security-attempts-mobile-cards'),
            pagination: root.querySelector('.js-security-attempts-pagination'),
            kpiTotal: root.querySelector('.js-security-attempts-kpi-total'),
            kpiFailed: root.querySelector('.js-security-attempts-kpi-failed'),
            kpiSuccess: root.querySelector('.js-security-attempts-kpi-success'),
            kpiIps: root.querySelector('.js-security-attempts-kpi-ips'),
            kpiUsers: root.querySelector('.js-security-attempts-kpi-users'),
            kpiLocked: root.querySelector('.js-security-attempts-kpi-locked'),
        };

        const detailModalEl = document.getElementById('securityAttemptDetailModal');
        const scannerModalEl = document.getElementById('securityAttemptScannerModal');

        [detailModalEl, scannerModalEl].forEach((modal) => {
            if (modal instanceof HTMLElement && modal.parentElement !== document.body) {
                document.body.appendChild(modal);
            }
        });

        const detailModal = detailModalEl instanceof HTMLElement && window.bootstrap?.Modal
            ? window.bootstrap.Modal.getOrCreateInstance(detailModalEl)
            : null;
        const scannerModal = scannerModalEl instanceof HTMLElement && window.bootstrap?.Modal
            ? window.bootstrap.Modal.getOrCreateInstance(scannerModalEl)
            : null;

        const detail = {
            title: detailModalEl?.querySelector('.js-security-attempt-detail-title'),
            subtitle: detailModalEl?.querySelector('.js-security-attempt-detail-subtitle'),
            hero: detailModalEl?.querySelector('.js-security-attempt-detail-hero'),
            userAttempts: detailModalEl?.querySelector('.js-security-attempt-detail-user-attempts'),
            ipAttempts: detailModalEl?.querySelector('.js-security-attempt-detail-ip-attempts'),
            state: detailModalEl?.querySelector('.js-security-attempt-detail-state'),
            audit: detailModalEl?.querySelector('.js-security-attempt-detail-audit'),
            unlock: detailModalEl?.querySelector('.js-security-attempt-detail-unlock'),
        };

        const resetDetailTabs = () => {
            if (!(detailModalEl instanceof HTMLElement) || !window.bootstrap?.Tab) return;
            const defaultTrigger = detailModalEl.querySelector('.js-security-detail-tab-trigger[data-detail-default="true"]')
                || detailModalEl.querySelector('.js-security-detail-tab-trigger');
            if (!(defaultTrigger instanceof HTMLElement)) return;
            window.bootstrap.Tab.getOrCreateInstance(defaultTrigger).show();
        };

        const scanner = {
            video: scannerModalEl?.querySelector('.js-security-attempt-scanner-video'),
            camera: scannerModalEl?.querySelector('.js-security-attempt-scanner-camera'),
            start: scannerModalEl?.querySelector('.js-security-attempt-scanner-start'),
            stop: scannerModalEl?.querySelector('.js-security-attempt-scanner-stop'),
            file: scannerModalEl?.querySelector('.js-security-attempt-scanner-file'),
            status: scannerModalEl?.querySelector('.js-security-attempt-scanner-status'),
            detector: null,
            devices: [],
            stream: null,
            raf: 0,
            busy: false,
        };

        const state = {
            page: 1,
            perPage: 12,
            rows: new Map(),
            requestToken: 0,
            fullscreen: false,
            searchTimer: 0,
            results: [],
            userStatuses: [],
            periods: [],
            branches: [],
            detailId: 0,
            detailData: null,
        };

        const alerts = () => window.BISAlerts || null;

        const notify = (type, message) => {
            const text = String(message || '').trim();
            if (text === '') return;
            const alertApi = alerts();
            if (alertApi?.toast) {
                alertApi.toast(type, text);
                return;
            }
            window.alert(text);
        };

        const confirmAction = async (title, text) => {
            const alertApi = alerts();
            if (!alertApi?.confirm) {
                return window.confirm(`${title}\n\n${text}`);
            }

            const result = await alertApi.confirm({
                icon: 'warning',
                title,
                text,
                confirmButtonText: 'Si, continuar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#111827',
            });

            return Boolean(result?.isConfirmed);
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

        const resultChip = (row) => `<span class="products-mobile-chip security-status-chip security-attempt-result-chip ${e(row?.result_badge || 'is-warning')}">${e(row?.result_label || 'Registrado')}</span>`;
        const userStatusChip = (row) => `<span class="products-mobile-chip security-status-chip security-attempt-user-status-chip ${e(row?.user_status_badge || 'is-warning')}">${e(row?.user_status_label || 'No vinculado')}</span>`;

        const attemptMainMarkup = (row) => `
            <div class="security-users-table-main">
                <span class="security-users-avatar" aria-hidden="true">${e(row?.inicial || 'A')}</span>
                <div class="min-w-0">
                    <div class="security-users-table-name">${e(row?.user_label || 'Usuario no asociado')}</div>
                    <div class="security-users-table-meta">@${e(row?.username || 'sin-usuario')}</div>
                </div>
            </div>
        `;

        const originMarkup = (row) => `
            <div class="security-attempts-origin">
                <strong>${e(row?.ip || 'Sin IP')}</strong>
                <span>${e(row?.user_agent_short || 'Sin agente')}</span>
            </div>
        `;

        const actionButtons = (row) => {
            const id = Number(row?.id || 0);
            const unlock = row?.can_unlock_user
                ? `
                    <button type="button" class="btn btn-sm master-action-btn security-user-action-btn-unlock js-security-attempt-unlock-user" data-user-id="${e(row?.user_id || '')}" data-id="${id}" title="Desbloquear usuario" aria-label="Desbloquear usuario">
                        <i class="bi bi-unlock-fill" aria-hidden="true"></i>
                    </button>
                `
                : '';

            return `
                <div class="security-users-actions">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-view js-security-attempt-view" data-id="${id}" title="Ver detalle" aria-label="Ver detalle">
                        <i class="bi bi-eye-fill" aria-hidden="true"></i>
                    </button>
                    ${unlock}
                </div>
            `;
        };

        const paginationMarkup = (meta) => {
            const current = Number(meta?.current_page || 1);
            const last = Math.max(1, Number(meta?.last_page || 1));
            if (last <= 1) {
                return '';
            }

            const start = Math.max(1, current - 2);
            const end = Math.min(last, start + 4);
            const pages = [];
            for (let page = start; page <= end; page += 1) {
                pages.push(`
                    <button type="button" class="master-page-btn ${page === current ? 'is-active' : ''}" data-page="${page}">
                        ${page}
                    </button>
                `);
            }

            return `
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

        const renderCards = (rows) => {
            if (!(ui.mobileCards instanceof HTMLElement)) return;
            if (!rows.length) {
                ui.mobileCards.innerHTML = '<div class="products-mobile-empty">No hay intentos de acceso con estos filtros.</div>';
                return;
            }

            ui.mobileCards.innerHTML = rows.map((row) => `
                <article class="products-mobile-card security-users-mobile-card security-attempts-mobile-card js-security-attempt-card" data-id="${e(row?.id || '')}">
                    <div class="products-mobile-card-head">
                        <div class="products-mobile-card-head-main">
                            ${attemptMainMarkup(row)}
                        </div>
                        ${resultChip(row)}
                    </div>
                    <div class="products-mobile-card-body">
                        <div class="security-users-mobile-block">
                            <span><i class="bi bi-shield-lock" aria-hidden="true"></i> ${e(row?.user_status_label || 'No vinculado')}</span>
                            <span><i class="bi bi-router" aria-hidden="true"></i> ${e(row?.ip || 'Sin IP')}</span>
                            <span><i class="bi bi-pc-display" aria-hidden="true"></i> ${e(row?.user_agent_short || 'Sin agente')}</span>
                            <span><i class="bi bi-shop-window" aria-hidden="true"></i> ${e(row?.branch_label || 'Sin sucursal')}</span>
                            <span><i class="bi bi-clock-history" aria-hidden="true"></i> ${e(row?.created_at_label || 'Sin fecha')}</span>
                        </div>
                    </div>
                    <div class="products-mobile-foot">
                        ${actionButtons(row)}
                    </div>
                </article>
            `).join('');
        };

        const renderTable = (rows) => {
            if (!(ui.tbody instanceof HTMLElement)) return;
            if (!rows.length) {
                ui.tbody.innerHTML = '<tr><td colspan="6" class="py-4 text-muted">No hay intentos de acceso con estos filtros.</td></tr>';
                return;
            }

            ui.tbody.innerHTML = rows.map((row) => `
                <tr class="js-security-attempt-row" data-id="${e(row?.id || '')}">
                    <td>${resultChip(row)}</td>
                    <td>
                        ${attemptMainMarkup(row)}
                        ${row?.email ? `<div class="security-users-table-meta mt-1">${e(row.email)}</div>` : ''}
                    </td>
                    <td>${originMarkup(row)}</td>
                    <td>
                        ${userStatusChip(row)}
                        <div class="security-users-table-meta mt-1">${e(row?.failed_attempts || 0)} intento(s) fallido(s)</div>
                    </td>
                    <td>
                        <div class="security-users-table-name">${e(row?.created_at_label || 'Sin fecha')}</div>
                        <div class="security-users-table-meta">${e(row?.branch_label || 'Sin sucursal')}</div>
                    </td>
                    <td class="text-end master-actions-col">${actionButtons(row)}</td>
                </tr>
            `).join('');
        };

        const renderPagination = (pagination) => {
            if (!(ui.pagination instanceof HTMLElement)) return;
            ui.pagination.innerHTML = paginationMarkup(pagination);
        };

        const syncSummary = (summary) => {
            if (ui.kpiTotal instanceof HTMLElement) ui.kpiTotal.textContent = n(summary?.total || 0);
            if (ui.kpiFailed instanceof HTMLElement) ui.kpiFailed.textContent = n(summary?.failed || 0);
            if (ui.kpiSuccess instanceof HTMLElement) ui.kpiSuccess.textContent = n(summary?.success || 0);
            if (ui.kpiIps instanceof HTMLElement) ui.kpiIps.textContent = n(summary?.unique_ips || 0);
            if (ui.kpiUsers instanceof HTMLElement) ui.kpiUsers.textContent = n(summary?.affected_users || 0);
            if (ui.kpiLocked instanceof HTMLElement) ui.kpiLocked.textContent = n(summary?.locked_users || 0);
        };

        const populateSelect = (select, options, placeholder, valueKey = 'value', defaultValue = '') => {
            if (!(select instanceof HTMLSelectElement)) return;
            const current = select.value || defaultValue;
            select.innerHTML = `<option value="">${e(placeholder)}</option>${options.map((option) => `
                <option value="${e(option?.[valueKey] ?? option?.id ?? '')}">${e(option?.label || option?.nombre || option?.value || '')}</option>
            `).join('')}`;
            select.value = current;
        };

        const populateFormOptions = () => {
            populateSelect(ui.resultFilter, state.results, 'Todos los resultados');
            populateSelect(ui.userStatusFilter, state.userStatuses, 'Todos los estados');
            populateSelect(ui.branchFilter, state.branches, 'Todas las sucursales', 'id');

            if (ui.periodFilter instanceof HTMLSelectElement) {
                const current = ui.periodFilter.value || '30d';
                ui.periodFilter.innerHTML = state.periods.map((period) => `
                    <option value="${e(period.value)}">${e(period.label)}</option>
                `).join('');
                ui.periodFilter.value = current || '30d';
            }
        };

        const buildListUrl = () => {
            const params = new URLSearchParams();
            params.set('page', String(state.page));
            params.set('per_page', String(state.perPage));

            const search = String(ui.search?.value || '').trim();
            if (search !== '') params.set('q', search);
            if (ui.resultFilter?.value) params.set('result', ui.resultFilter.value);
            if (ui.userStatusFilter?.value) params.set('user_status', ui.userStatusFilter.value);
            if (ui.branchFilter?.value) params.set('sucursal_id', ui.branchFilter.value);
            if (ui.periodFilter?.value) params.set('period', ui.periodFilter.value);

            return `${urls.list}?${params.toString()}`;
        };

        const buildExportUrl = () => {
            const params = new URLSearchParams();
            const search = String(ui.search?.value || '').trim();
            if (search !== '') params.set('q', search);
            if (ui.resultFilter?.value) params.set('result', ui.resultFilter.value);
            if (ui.userStatusFilter?.value) params.set('user_status', ui.userStatusFilter.value);
            if (ui.branchFilter?.value) params.set('sucursal_id', ui.branchFilter.value);
            if (ui.periodFilter?.value) params.set('period', ui.periodFilter.value);
            return `${urls.export}?${params.toString()}`;
        };

        const loadOptions = async () => {
            if (urls.options === '') return;
            try {
                const response = await fetch(urls.options, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok) {
                    throw new Error(payload?.message || 'No se pudieron cargar las opciones.');
                }

                state.results = Array.isArray(payload?.results) ? payload.results : [];
                state.userStatuses = Array.isArray(payload?.user_statuses) ? payload.user_statuses : [];
                state.periods = Array.isArray(payload?.periods) ? payload.periods : [];
                state.branches = Array.isArray(payload?.sucursales) ? payload.sucursales : [];
                populateFormOptions();
            } catch (error) {
                notify('error', error?.message || 'No se pudieron cargar las opciones del modulo.');
            }
        };

        const loadList = async () => {
            if (urls.list === '') return;
            const token = state.requestToken + 1;
            state.requestToken = token;

            if (ui.tbody instanceof HTMLElement && state.rows.size === 0) {
                ui.tbody.innerHTML = '<tr><td colspan="6" class="py-4 text-muted">Cargando intentos de acceso...</td></tr>';
            }

            try {
                const response = await fetch(buildListUrl(), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok) {
                    throw new Error(payload?.message || 'No se pudo cargar la lista de intentos.');
                }
                if (token !== state.requestToken) return;

                const rows = Array.isArray(payload?.rows) ? payload.rows : [];
                state.rows = new Map(rows.map((row) => [Number(row?.id || 0), row]).filter(([id]) => id > 0));
                renderCards(rows);
                renderTable(rows);
                renderPagination(payload?.pagination || {});
                syncSummary(payload?.summary || {});
            } catch (error) {
                notify('error', error?.message || 'No se pudo cargar la lista de intentos.');
                state.rows = new Map();
                renderCards([]);
                renderTable([]);
                renderPagination({});
                syncSummary({});
            }
        };

        const detailEmpty = (message) => `<div class="security-users-detail-empty">${e(message)}</div>`;

        const setDetailLoading = (message = 'Cargando detalle...') => {
            const loadingMarkup = detailEmpty(message);
            [detail.hero, detail.userAttempts, detail.ipAttempts, detail.state, detail.audit].forEach((container) => {
                if (container instanceof HTMLElement) {
                    container.innerHTML = loadingMarkup;
                }
            });
            if (detail.unlock instanceof HTMLButtonElement) {
                detail.unlock.classList.add('d-none');
                detail.unlock.dataset.userId = '';
            }
        };

        const renderDetailList = (container, items, mapper, emptyMessage) => {
            if (!(container instanceof HTMLElement)) return;
            if (!Array.isArray(items) || items.length === 0) {
                container.innerHTML = detailEmpty(emptyMessage);
                return;
            }

            container.innerHTML = items.map(mapper).join('');
        };

        const renderDetailModal = (data) => {
            state.detailData = data;

            if (detail.title instanceof HTMLElement) {
                detail.title.textContent = data?.user_label || 'Detalle del intento';
            }
            if (detail.subtitle instanceof HTMLElement) {
                detail.subtitle.textContent = `${data?.result_label || 'Registrado'} desde ${data?.ip || 'Sin IP'}`;
            }

            if (detail.hero instanceof HTMLElement) {
                detail.hero.innerHTML = `
                    <div class="security-users-detail-avatar" aria-hidden="true">${e(data?.inicial || 'A')}</div>
                    <div class="security-users-detail-identity min-w-0">
                        <strong>${e(data?.user_label || 'Usuario no asociado')}</strong>
                        <span>@${e(data?.username || 'sin-usuario')}</span>
                        <div class="security-users-detail-chips">
                            ${resultChip(data)}
                            ${userStatusChip(data)}
                            <span class="products-mobile-chip">${e(data?.branch_label || 'Sin sucursal')}</span>
                        </div>
                    </div>
                    <div class="security-users-detail-access">
                        <small>Fecha del intento</small>
                        <strong>${e(data?.created_at_label || 'Sin fecha')}</strong>
                        <span>Ultimo acceso: ${e(data?.last_login_label || 'Sin acceso')}</span>
                        <span>IP: ${e(data?.ip || 'Sin IP')}</span>
                    </div>
                `;
            }

            renderDetailList(
                detail.userAttempts,
                data?.same_user_attempts,
                (item) => `
                    <article class="security-users-detail-item">
                        <strong>${e(item?.result_label || 'Registrado')}</strong>
                        <span>${e(item?.ip || 'Sin IP')}</span>
                        <small>${e(item?.user_agent || 'Sin agente')}</small>
                        <small>${e(item?.created_at_label || 'Sin fecha')}</small>
                    </article>
                `,
                'No hay mas intentos recientes para este usuario.'
            );

            renderDetailList(
                detail.ipAttempts,
                data?.same_ip_attempts,
                (item) => `
                    <article class="security-users-detail-item">
                        <strong>${e(item?.username || 'Sin usuario')}</strong>
                        <span>${e(item?.result_label || 'Registrado')}</span>
                        <small>${e(item?.user_agent || 'Sin agente')}</small>
                        <small>${e(item?.created_at_label || 'Sin fecha')}</small>
                    </article>
                `,
                'No hay mas actividad reciente desde esta IP.'
            );

            renderDetailList(
                detail.state,
                [
                    {
                        title: 'Estado del usuario',
                        value: data?.user_status_label || 'No vinculado',
                        meta: data?.locked_until_label ? `Bloqueado hasta ${data.locked_until_label}` : null,
                    },
                    {
                        title: 'Intentos fallidos',
                        value: `${n(data?.failed_attempts || 0)} intento(s)`,
                        meta: data?.can_unlock_user ? 'Se puede limpiar el bloqueo desde esta vista.' : 'Sin accion correctiva inmediata.',
                    },
                    {
                        title: 'Sucursal',
                        value: data?.branch_label || 'Sin sucursal',
                        meta: data?.email || 'Sin correo asociado',
                    },
                    {
                        title: 'Dispositivo',
                        value: data?.user_agent_full || 'Sin agente',
                        meta: null,
                    },
                ],
                (item) => `
                    <article class="security-users-detail-item">
                        <strong>${e(item?.title || '')}</strong>
                        <span>${e(item?.value || '')}</span>
                        ${item?.meta ? `<small>${e(item.meta)}</small>` : ''}
                    </article>
                `,
                'Sin contexto de seguridad adicional.'
            );

            renderDetailList(
                detail.audit,
                data?.audit,
                (item) => `
                    <article class="security-users-detail-item">
                        <strong>${e(item?.accion || 'Auditoria')}</strong>
                        <span>${e(item?.tabla || 'sistema')}</span>
                        ${item?.detalles ? `<small>${e(item.detalles)}</small>` : ''}
                        <small>${e(item?.created_at_label || 'Sin fecha')}${item?.ip ? ` - ${e(item.ip)}` : ''}</small>
                    </article>
                `,
                'No hay auditoria reciente para este usuario.'
            );

            if (detail.unlock instanceof HTMLButtonElement) {
                const canUnlock = Boolean(data?.can_unlock_user && Number(data?.user_id || 0) > 0);
                detail.unlock.classList.toggle('d-none', !canUnlock);
                detail.unlock.dataset.userId = canUnlock ? String(data.user_id) : '';
            }
        };

        const loadDetail = async (id, { showModal = true } = {}) => {
            const attemptId = Number(id || 0);
            if (attemptId <= 0 || urls.show === '') return;

            state.detailId = attemptId;
            if (showModal) {
                resetDetailTabs();
                detailModal?.show();
            }

            if (detail.title instanceof HTMLElement) {
                detail.title.textContent = 'Detalle del intento';
            }
            if (detail.subtitle instanceof HTMLElement) {
                detail.subtitle.textContent = 'Cargando contexto del acceso...';
            }
            setDetailLoading();

            try {
                const response = await fetch(routeWithId(urls.show, attemptId), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload?.ok === false) {
                    throw new Error(payload?.message || 'No se pudo cargar el detalle del intento.');
                }
                renderDetailModal(payload?.data || {});
            } catch (error) {
                notify('error', error?.message || 'No se pudo cargar el detalle del intento.');
                if (detail.hero instanceof HTMLElement) {
                    detail.hero.innerHTML = detailEmpty('No se pudo cargar el detalle del intento.');
                }
            }
        };

        const unlockUser = async (userId, { reloadDetail = false } = {}) => {
            const id = Number(userId || 0);
            if (id <= 0 || urls.unlockUser === '') return;

            const confirmed = await confirmAction(
                'Desbloquear usuario',
                'Se limpiaran los intentos fallidos y el bloqueo temporal del usuario relacionado.'
            );
            if (!confirmed) return;

            try {
                const response = await fetch(routeWithId(urls.unlockUser, id), {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({}),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload?.ok === false) {
                    throw new Error(payload?.message || 'No se pudo desbloquear el usuario.');
                }

                notify('success', payload?.message || 'Usuario desbloqueado correctamente.');
                await loadList();
                if (reloadDetail && state.detailId > 0) {
                    await loadDetail(state.detailId, { showModal: false });
                }
            } catch (error) {
                notify('error', error?.message || 'No se pudo desbloquear el usuario.');
            }
        };

        const resetFilters = () => {
            if (ui.search instanceof HTMLInputElement) ui.search.value = '';
            if (ui.resultFilter instanceof HTMLSelectElement) ui.resultFilter.value = '';
            if (ui.userStatusFilter instanceof HTMLSelectElement) ui.userStatusFilter.value = '';
            if (ui.branchFilter instanceof HTMLSelectElement) ui.branchFilter.value = '';
            if (ui.periodFilter instanceof HTMLSelectElement) ui.periodFilter.value = '30d';
            state.page = 1;
        };

        const setScannerStatus = (message, type = '') => {
            if (!(scanner.status instanceof HTMLElement)) return;
            scanner.status.textContent = message;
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
            if (ui.search instanceof HTMLInputElement) {
                ui.search.value = text;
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
                setScannerStatus('Escaneando. Manten el codigo dentro del recuadro.', '');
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

        const bindEvents = () => {
            if (ui.search instanceof HTMLInputElement) {
                ui.search.addEventListener('input', () => {
                    window.clearTimeout(state.searchTimer);
                    state.searchTimer = window.setTimeout(() => {
                        state.page = 1;
                        loadList();
                    }, 300);
                });
            }

            [ui.resultFilter, ui.userStatusFilter, ui.branchFilter, ui.periodFilter].forEach((select) => {
                if (!(select instanceof HTMLSelectElement)) return;
                select.addEventListener('change', () => {
                    state.page = 1;
                    loadList();
                });
            });

            if (ui.refresh instanceof HTMLButtonElement) {
                ui.refresh.addEventListener('click', async () => {
                    await loadOptions();
                    await loadList();
                    notify('success', 'Intentos de acceso actualizados.');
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

            if (ui.clear instanceof HTMLButtonElement) {
                ui.clear.addEventListener('click', () => {
                    resetFilters();
                    loadList();
                });
            }

            if (ui.export instanceof HTMLButtonElement) {
                ui.export.addEventListener('click', () => {
                    if (urls.export === '') return;
                    window.open(buildExportUrl(), '_blank', 'noopener');
                });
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

                const unlockBtn = target.closest('.js-security-attempt-unlock-user');
                if (unlockBtn instanceof HTMLElement) {
                    unlockUser(unlockBtn.dataset.userId, { reloadDetail: false });
                    return;
                }

                const viewBtn = target.closest('.js-security-attempt-view');
                if (viewBtn instanceof HTMLElement) {
                    loadDetail(viewBtn.dataset.id);
                    return;
                }

                if (!target.closest('button, a, input, select, textarea, label, summary, [data-page]')) {
                    const row = target.closest('.js-security-attempt-row, .js-security-attempt-card');
                    if (row instanceof HTMLElement && root.contains(row)) {
                        loadDetail(row.dataset.id);
                    }
                }
            });

            if (detail.unlock instanceof HTMLButtonElement) {
                detail.unlock.addEventListener('click', () => {
                    unlockUser(detail.unlock.dataset.userId, { reloadDetail: true });
                });
            }

            if (detailModalEl instanceof HTMLElement) {
                detailModalEl.addEventListener('hidden.bs.modal', () => {
                    resetDetailTabs();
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
        };

        bindEvents();
        syncFullscreenButton();
        syncScannerButton();
        loadOptions().finally(() => {
            if (ui.periodFilter instanceof HTMLSelectElement && !ui.periodFilter.value) {
                ui.periodFilter.value = '30d';
            }
            loadList();
        });
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initSecurityAttempts(document), { once: true });
} else {
    initSecurityAttempts(document);
}

window.addEventListener('bis:app-content-mounted', (event) => {
    initSecurityAttempts(event?.detail?.root || document);
});
