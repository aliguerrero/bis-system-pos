import { playScannerSound } from './scanner-sound';

const initSecurityAudit = (scope = document) => {
    const roots = Array.from(scope.querySelectorAll('#seguridad-auditoria-app'));

    roots.forEach((root) => {
        if (!(root instanceof HTMLElement) || root.dataset.securityAuditReady === '1') {
            return;
        }
        root.dataset.securityAuditReady = '1';

        const isEmbedded = String(root.dataset.isEmbed || '0') === '1' || window.self !== window.top;
        const frameShellFullscreenMessageType = 'bis:frame-shell-fullscreen';
        const frameShellFullscreenStateType = 'bis:frame-shell-fullscreen-state';
        const localFullscreenClass = 'security-audit-local-fullscreen-open';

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
        };

        const ui = {
            search: root.querySelector('.js-security-audit-search'),
            searchScanner: root.querySelector('.js-security-audit-search-scanner'),
            actionFilter: root.querySelector('.js-security-audit-action-filter'),
            tableFilter: root.querySelector('.js-security-audit-table-filter'),
            branchFilter: root.querySelector('.js-security-audit-branch-filter'),
            periodFilter: root.querySelector('.js-security-audit-period-filter'),
            refresh: root.querySelector('.js-security-audit-refresh'),
            fullscreen: root.querySelector('.js-security-audit-fullscreen'),
            clear: root.querySelector('.js-security-audit-clear'),
            export: root.querySelector('.js-security-audit-export'),
            tbody: root.querySelector('.js-security-audit-tbody'),
            mobileCards: root.querySelector('.js-security-audit-mobile-cards'),
            pagination: root.querySelector('.js-security-audit-pagination'),
            kpiTotal: root.querySelector('.js-security-audit-kpi-total'),
            kpiActors: root.querySelector('.js-security-audit-kpi-actors'),
            kpiTables: root.querySelector('.js-security-audit-kpi-tables'),
            kpiCritical: root.querySelector('.js-security-audit-kpi-critical'),
            kpiToday: root.querySelector('.js-security-audit-kpi-today'),
        };

        const detailModalEl = document.getElementById('securityAuditDetailModal');
        const scannerModalEl = document.getElementById('securityAuditScannerModal');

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
            title: detailModalEl?.querySelector('.js-security-audit-detail-title'),
            subtitle: detailModalEl?.querySelector('.js-security-audit-detail-subtitle'),
            hero: detailModalEl?.querySelector('.js-security-audit-detail-hero'),
            summary: detailModalEl?.querySelector('.js-security-audit-detail-summary'),
            context: detailModalEl?.querySelector('.js-security-audit-detail-context'),
            environment: detailModalEl?.querySelector('.js-security-audit-detail-environment'),
            before: detailModalEl?.querySelector('.js-security-audit-detail-before'),
            after: detailModalEl?.querySelector('.js-security-audit-detail-after'),
            payload: detailModalEl?.querySelector('.js-security-audit-detail-payload'),
            raw: detailModalEl?.querySelector('.js-security-audit-detail-raw'),
            actorTrail: detailModalEl?.querySelector('.js-security-audit-detail-actor-trail'),
            recordTrail: detailModalEl?.querySelector('.js-security-audit-detail-record-trail'),
        };

        const resetDetailTabs = () => {
            if (!(detailModalEl instanceof HTMLElement) || !window.bootstrap?.Tab) return;
            const defaultTrigger = detailModalEl.querySelector('.js-security-audit-detail-tab-trigger[data-detail-default="true"]')
                || detailModalEl.querySelector('.js-security-audit-detail-tab-trigger');
            if (!(defaultTrigger instanceof HTMLElement)) return;
            window.bootstrap.Tab.getOrCreateInstance(defaultTrigger).show();
        };

        const scanner = {
            video: scannerModalEl?.querySelector('.js-security-audit-scanner-video'),
            camera: scannerModalEl?.querySelector('.js-security-audit-scanner-camera'),
            start: scannerModalEl?.querySelector('.js-security-audit-scanner-start'),
            stop: scannerModalEl?.querySelector('.js-security-audit-scanner-stop'),
            file: scannerModalEl?.querySelector('.js-security-audit-scanner-file'),
            status: scannerModalEl?.querySelector('.js-security-audit-scanner-status'),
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
            detailId: 0,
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

        const populateSelect = (select, items, placeholder, selected = '') => {
            if (!(select instanceof HTMLSelectElement)) return;
            const baseOptions = [`<option value="">${e(placeholder)}</option>`];
            const options = Array.isArray(items)
                ? items.map((item) => `<option value="${e(item?.value ?? '')}">${e(item?.label ?? '')}</option>`)
                : [];
            select.innerHTML = `${baseOptions.join('')}${options.join('')}`;
            select.value = selected;
        };

        const populatePeriodSelect = (items, selected = '30d') => {
            if (!(ui.periodFilter instanceof HTMLSelectElement)) return;
            const options = Array.isArray(items)
                ? items.map((item) => `<option value="${e(item?.value ?? '')}">${e(item?.label ?? '')}</option>`)
                : [];
            ui.periodFilter.innerHTML = options.join('');
            ui.periodFilter.value = selected;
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

        const actionChip = (row) => `<span class="products-mobile-chip security-status-chip security-audit-action-chip ${e(row?.action_badge || 'is-info')}">${e(row?.action_label || 'Evento')}</span>`;

        const eventMarkup = (row) => `
            <div class="security-users-table-main">
                <span class="security-users-avatar" aria-hidden="true">${e(row?.inicial || 'A')}</span>
                <div class="min-w-0">
                    <div class="security-users-table-name">${e(row?.action_label || 'Evento')}</div>
                    <div class="security-users-table-meta">${e(row?.table_label || 'Registro')} · ${e(row?.category_label || 'Traza')}</div>
                </div>
            </div>
        `;

        const actorMarkup = (row) => `
            <div class="security-users-table-main">
                <span class="security-users-avatar" aria-hidden="true">${e(row?.inicial || 'A')}</span>
                <div class="min-w-0">
                    <div class="security-users-table-name">${e(row?.actor_name || 'Sistema')}</div>
                    <div class="security-users-table-meta">${e(row?.actor_username || row?.actor_role_label || 'Sin identificacion')}</div>
                </div>
            </div>
        `;

        const resourceMarkup = (row) => `
            <div class="security-audit-table-detail">
                <strong>${e(row?.record_label || 'Sin registro')}</strong>
                <span>${e(row?.details_excerpt || 'Sin detalles')}</span>
                <div class="security-users-detail-chips mt-2">
                    ${row?.has_changes ? '<span class="products-mobile-chip">Cambios</span>' : ''}
                    ${row?.has_payload ? '<span class="products-mobile-chip">Payload</span>' : ''}
                </div>
            </div>
        `;

        const originMarkup = (row) => `
            <div class="security-audit-origin">
                <strong>${e(row?.ip || 'Sin IP')}</strong>
                <span>${e(row?.user_agent_short || 'Sin agente')}</span>
            </div>
        `;

        const actionButtons = (row) => `
            <div class="security-users-actions">
                <button type="button" class="btn btn-sm master-action-btn master-action-btn-view js-security-audit-view" data-id="${e(row?.id || '')}" title="Ver detalle" aria-label="Ver detalle">
                    <i class="bi bi-eye-fill" aria-hidden="true"></i>
                </button>
            </div>
        `;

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
                ui.mobileCards.innerHTML = '<div class="products-mobile-empty">No hay eventos de auditoria para mostrar.</div>';
                return;
            }

            ui.mobileCards.innerHTML = rows.map((row) => `
                <article class="products-mobile-card security-users-mobile-card security-audit-mobile-card js-security-audit-card" data-id="${e(row?.id || '')}">
                    <div class="products-mobile-card-head">
                        <div class="products-mobile-card-head-main">
                            ${actorMarkup(row)}
                        </div>
                        ${actionChip(row)}
                    </div>
                    <div class="products-mobile-card-body">
                        <div class="security-users-detail-chips security-audit-mobile-chip-row">
                            <span class="products-mobile-chip">${e(row?.table_label || 'Registro')}</span>
                            <span class="products-mobile-chip">${e(row?.branch_label || 'Sin sucursal')}</span>
                        </div>
                        <p class="security-audit-card-description">${e(row?.details_excerpt || 'Sin detalles')}</p>
                        <div class="security-users-mobile-block">
                            <span><i class="bi bi-database" aria-hidden="true"></i> ${e(row?.record_label || 'Sin registro')}</span>
                            <span><i class="bi bi-router" aria-hidden="true"></i> ${e(row?.ip || 'Sin IP')}</span>
                            <span><i class="bi bi-pc-display" aria-hidden="true"></i> ${e(row?.user_agent_short || 'Sin agente')}</span>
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
                ui.tbody.innerHTML = '<tr><td colspan="6" class="py-4 text-muted">No hay eventos de auditoria para mostrar.</td></tr>';
                return;
            }

            ui.tbody.innerHTML = rows.map((row) => `
                <tr class="js-security-audit-row" data-id="${e(row?.id || '')}">
                    <td>
                        ${eventMarkup(row)}
                        <div class="security-users-detail-chips mt-2">
                            ${actionChip(row)}
                        </div>
                    </td>
                    <td>${actorMarkup(row)}</td>
                    <td>${resourceMarkup(row)}</td>
                    <td>${originMarkup(row)}</td>
                    <td>
                        <div class="security-audit-table-detail">
                            <strong>${e(row?.created_at_label || 'Sin fecha')}</strong>
                            <span>${e(row?.branch_label || 'Sin sucursal')}</span>
                        </div>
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
            if (ui.kpiActors instanceof HTMLElement) ui.kpiActors.textContent = n(summary?.actors || 0);
            if (ui.kpiTables instanceof HTMLElement) ui.kpiTables.textContent = n(summary?.tables || 0);
            if (ui.kpiCritical instanceof HTMLElement) ui.kpiCritical.textContent = n(summary?.critical || 0);
            if (ui.kpiToday instanceof HTMLElement) ui.kpiToday.textContent = n(summary?.today || 0);
        };

        const buildListUrl = () => {
            const params = new URLSearchParams();
            params.set('page', String(state.page));
            params.set('per_page', String(state.perPage));

            const search = String(ui.search?.value || '').trim();
            if (search !== '') params.set('q', search);

            const action = String(ui.actionFilter?.value || '').trim();
            if (action !== '') params.set('action', action);

            const tableName = String(ui.tableFilter?.value || '').trim();
            if (tableName !== '') params.set('table', tableName);

            const branchId = String(ui.branchFilter?.value || '').trim();
            if (branchId !== '') params.set('sucursal_id', branchId);

            const period = String(ui.periodFilter?.value || '').trim();
            if (period !== '') params.set('period', period);

            return `${urls.list}?${params.toString()}`;
        };

        const buildExportUrl = () => {
            const params = new URLSearchParams();

            const search = String(ui.search?.value || '').trim();
            if (search !== '') params.set('q', search);

            const action = String(ui.actionFilter?.value || '').trim();
            if (action !== '') params.set('action', action);

            const tableName = String(ui.tableFilter?.value || '').trim();
            if (tableName !== '') params.set('table', tableName);

            const branchId = String(ui.branchFilter?.value || '').trim();
            if (branchId !== '') params.set('sucursal_id', branchId);

            const period = String(ui.periodFilter?.value || '').trim();
            if (period !== '') params.set('period', period);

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
                    throw new Error(payload?.message || 'No se pudieron cargar los filtros de auditoria.');
                }

                populateSelect(ui.actionFilter, payload?.actions, 'Todas las acciones', '');
                populateSelect(ui.tableFilter, payload?.tables, 'Todas las tablas', '');
                populateSelect(ui.branchFilter, payload?.branches, 'Todas las sucursales', '');
                populatePeriodSelect(payload?.periods, String(ui.periodFilter?.value || '30d') || '30d');
            } catch (error) {
                notify('error', error?.message || 'No se pudieron cargar los filtros de auditoria.');
            }
        };

        const loadList = async () => {
            if (urls.list === '') return;
            const token = state.requestToken + 1;
            state.requestToken = token;

            if (ui.tbody instanceof HTMLElement && state.rows.size === 0) {
                ui.tbody.innerHTML = '<tr><td colspan="6" class="py-4 text-muted">Cargando auditoria...</td></tr>';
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
                    throw new Error(payload?.message || 'No se pudo cargar la auditoria.');
                }
                if (token !== state.requestToken) return;

                const rows = Array.isArray(payload?.rows) ? payload.rows : [];
                state.rows = new Map(rows.map((row) => [Number(row?.id || 0), row]));
                renderCards(rows);
                renderTable(rows);
                renderPagination(payload?.pagination || {});
                syncSummary(payload?.summary || {});
            } catch (error) {
                if (token !== state.requestToken) return;
                state.rows = new Map();
                renderCards([]);
                renderTable([]);
                renderPagination({});
                syncSummary({});
                notify('error', error?.message || 'No se pudo cargar la auditoria.');
            }
        };

        const detailEmpty = (message) => `<div class="security-users-detail-empty">${e(message)}</div>`;

        const setDetailLoading = (message = 'Cargando detalle...') => {
            const loadingMarkup = detailEmpty(message);
            [
                detail.hero,
                detail.summary,
                detail.context,
                detail.environment,
                detail.before,
                detail.after,
                detail.payload,
                detail.raw,
                detail.actorTrail,
                detail.recordTrail,
            ].forEach((container) => {
                if (container instanceof HTMLElement) {
                    container.innerHTML = loadingMarkup;
                }
            });
        };

        const renderDetailSummary = (cards) => {
            if (!(detail.summary instanceof HTMLElement)) return;
            if (!Array.isArray(cards) || cards.length === 0) {
                detail.summary.innerHTML = detailEmpty('Sin resumen operativo disponible.');
                return;
            }

            detail.summary.innerHTML = cards.map((item) => `
                <article class="security-audit-summary-card">
                    <span class="security-audit-summary-card-label">${e(item?.label || '')}</span>
                    <strong class="security-audit-summary-card-value">${e(item?.value ?? '')}</strong>
                    <small class="security-audit-summary-card-note">${e(item?.note || '')}</small>
                </article>
            `).join('');
        };

        const renderKeyValueList = (container, items, emptyMessage) => {
            if (!(container instanceof HTMLElement)) return;
            if (!Array.isArray(items) || items.length === 0) {
                container.innerHTML = detailEmpty(emptyMessage);
                return;
            }

            container.innerHTML = items.map((item) => `
                <article class="security-users-detail-item">
                    <strong>${e(item?.label || '')}</strong>
                    <span>${e(item?.value || '')}</span>
                </article>
            `).join('');
        };

        const renderStructuredBlock = (container, block, emptyMessage) => {
            if (!(container instanceof HTMLElement)) return;
            if (!block || (Array.isArray(block?.items) && block.items.length === 0 && !block?.raw)) {
                container.innerHTML = detailEmpty(emptyMessage);
                return;
            }

            const items = Array.isArray(block?.items) ? block.items : [];
            const raw = String(block?.raw || '').trim();

            container.innerHTML = `
                ${items.length ? `
                    <div class="security-audit-structured-list">
                        ${items.map((item) => `
                            <article class="security-audit-structured-item">
                                <strong>${e(item?.label || '')}</strong>
                                <span>${e(item?.value || '')}</span>
                            </article>
                        `).join('')}
                    </div>
                ` : ''}
                ${raw !== '' ? `
                    <article class="security-audit-code">
                        <small class="security-audit-code-caption">Texto registrado</small>
                        <pre>${e(raw)}</pre>
                    </article>
                ` : ''}
            `;
        };

        const renderTrailList = (container, items, emptyMessage) => {
            if (!(container instanceof HTMLElement)) return;
            if (!Array.isArray(items) || items.length === 0) {
                container.innerHTML = detailEmpty(emptyMessage);
                return;
            }

            container.innerHTML = items.map((item) => `
                <article class="security-users-detail-item">
                    <div class="security-users-detail-chips">
                        <span class="products-mobile-chip security-status-chip ${e(item?.action_badge || 'is-info')}">${e(item?.action_label || 'Evento')}</span>
                    </div>
                    <strong>${e(item?.record_label || 'Registro')}</strong>
                    <span>${e(item?.actor_name || 'Sistema')} · ${e(item?.created_at_label || 'Sin fecha')}</span>
                    <small>${e(item?.details_excerpt || 'Sin detalles')}</small>
                </article>
            `).join('');
        };

        const renderRawPanel = (data) => {
            if (!(detail.raw instanceof HTMLElement)) return;

            const detailsText = String(data?.details_text || '').trim();
            const parts = [];

            if (detailsText !== '') {
                parts.push(`
                    <article class="security-audit-code">
                        <small class="security-audit-code-caption">Detalles de auditoria</small>
                        <pre>${e(detailsText)}</pre>
                    </article>
                `);
            }

            detail.raw.innerHTML = parts.length ? parts.join('') : detailEmpty('Sin texto adicional registrado.');
        };

        const renderDetailModal = (data) => {
            if (detail.title instanceof HTMLElement) {
                detail.title.textContent = data?.action_label ? `Detalle: ${data.action_label}` : 'Detalle de auditoria';
            }
            if (detail.subtitle instanceof HTMLElement) {
                detail.subtitle.textContent = `${data?.record_label || 'Registro'} · ${data?.created_at_label || 'Sin fecha'}`;
            }
            if (detail.hero instanceof HTMLElement) {
                detail.hero.innerHTML = `
                    <div class="security-users-detail-avatar" aria-hidden="true">${e(data?.inicial || 'A')}</div>
                    <div class="security-users-detail-identity min-w-0">
                        <strong>${e(data?.actor_name || 'Sistema')}</strong>
                        <span>${e(data?.record_label || 'Registro')} · ${e(data?.details_excerpt || 'Sin detalles')}</span>
                        <div class="security-users-detail-chips">
                            ${actionChip(data)}
                            <span class="products-mobile-chip">${e(data?.table_label || 'Registro')}</span>
                            <span class="products-mobile-chip">${e(data?.branch_label || 'Sin sucursal')}</span>
                        </div>
                    </div>
                    <div class="security-users-detail-access">
                        <small>Origen</small>
                        <strong>${e(data?.ip || 'Sin IP')}</strong>
                        <span>${e(data?.user_agent_short || 'Sin agente')}</span>
                    </div>
                `;
            }

            renderDetailSummary(data?.summary_cards || []);
            renderKeyValueList(detail.context, data?.context_items, 'Sin contexto registrado para este evento.');
            renderKeyValueList(detail.environment, data?.environment_items, 'Sin datos de entorno registrados.');
            renderStructuredBlock(detail.before, data?.before_block, 'No se registraron datos anteriores.');
            renderStructuredBlock(detail.after, data?.after_block, 'No se registraron datos nuevos.');
            renderStructuredBlock(detail.payload, data?.payload_block, 'No se registraron datos estructurados.');
            renderRawPanel(data || {});
            renderTrailList(detail.actorTrail, data?.related_actor_events, 'No hay mas eventos recientes del mismo actor.');
            renderTrailList(detail.recordTrail, data?.related_record_events, 'No hay mas eventos recientes del mismo registro.');
        };

        const loadDetail = async (id, { showModal = true } = {}) => {
            const auditId = Number(id || 0);
            if (auditId <= 0 || urls.show === '') return;

            state.detailId = auditId;
            if (showModal) {
                resetDetailTabs();
                detailModal?.show();
            }

            if (detail.title instanceof HTMLElement) {
                detail.title.textContent = 'Detalle de auditoria';
            }
            if (detail.subtitle instanceof HTMLElement) {
                detail.subtitle.textContent = 'Cargando contexto, cambios y trazabilidad...';
            }
            setDetailLoading();

            try {
                const response = await fetch(routeWithId(urls.show, auditId), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload?.ok === false) {
                    throw new Error(payload?.message || 'No se pudo cargar el detalle de auditoria.');
                }
                renderDetailModal(payload?.data || {});
            } catch (error) {
                notify('error', error?.message || 'No se pudo cargar el detalle de auditoria.');
                if (detail.hero instanceof HTMLElement) {
                    detail.hero.innerHTML = detailEmpty('No se pudo cargar el detalle de auditoria.');
                }
            }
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

        const resetFilters = () => {
            if (ui.search instanceof HTMLInputElement) ui.search.value = '';
            if (ui.actionFilter instanceof HTMLSelectElement) ui.actionFilter.value = '';
            if (ui.tableFilter instanceof HTMLSelectElement) ui.tableFilter.value = '';
            if (ui.branchFilter instanceof HTMLSelectElement) ui.branchFilter.value = '';
            if (ui.periodFilter instanceof HTMLSelectElement) ui.periodFilter.value = '30d';
            state.page = 1;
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

            [ui.actionFilter, ui.tableFilter, ui.branchFilter, ui.periodFilter].forEach((element) => {
                if (element instanceof HTMLSelectElement) {
                    element.addEventListener('change', () => {
                        state.page = 1;
                        loadList();
                    });
                }
            });

            if (ui.refresh instanceof HTMLButtonElement) {
                ui.refresh.addEventListener('click', async () => {
                    await loadList();
                    notify('success', 'Auditoria actualizada.');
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

                const viewBtn = target.closest('.js-security-audit-view');
                if (viewBtn instanceof HTMLElement) {
                    loadDetail(viewBtn.dataset.id);
                    return;
                }

                if (!target.closest('button, a, input, select, textarea, label, summary, [data-page]')) {
                    const row = target.closest('.js-security-audit-row, .js-security-audit-card');
                    if (row instanceof HTMLElement && root.contains(row)) {
                        loadDetail(row.dataset.id);
                    }
                }
            });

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

        loadOptions()
            .finally(() => {
                loadList();
            });
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initSecurityAudit(document), { once: true });
} else {
    initSecurityAudit(document);
}

window.addEventListener('bis:app-content-mounted', (event) => {
    initSecurityAudit(event?.detail?.root || document);
});
