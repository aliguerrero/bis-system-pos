const initVentasPagosModule = (scope = document) => {
    const root = scope.querySelector('#ventas-cobros-app');

    if (root && String(root.dataset.cobrosPagosBooted || '0') !== '1') {
    root.dataset.cobrosPagosBooted = '1';

    const frameShellFullscreenMessageType = 'bis:frame-shell-fullscreen';
    const frameShellFullscreenStateType = 'bis:frame-shell-fullscreen-state';
    const localFullscreenClass = 'ventas-cobros-local-fullscreen-open';
    const canUsePos = String(root.dataset.canUsePos || '0') === '1';
    const isEmbedded = root.dataset.isEmbed === '1' && window.parent !== window;
    if (!canUsePos) {
        root.dataset.cobrosPagosReady = '0';
    } else {
        const ui = {
            tabs: Array.from(root.querySelectorAll('.js-vcp-tab')),
            panels: Array.from(root.querySelectorAll('.js-vcp-panel')),
            refresh: root.querySelector('.js-vcp-refresh'),
            fullscreen: root.querySelector('.js-vcp-fullscreen'),
            export: root.querySelector('.js-vcp-export'),
            filterSucursal: root.querySelector('.js-vcp-filter-sucursal'),
            filterEquipo: root.querySelector('.js-vcp-filter-equipo'),
            filterCaja: root.querySelector('.js-vcp-filter-caja'),
            filterMetodo: root.querySelector('.js-vcp-filter-metodo'),
            filterMoneda: root.querySelector('.js-vcp-filter-moneda'),
            filterTipo: root.querySelector('.js-vcp-filter-tipo'),
            filterEstado: root.querySelector('.js-vcp-filter-estado'),
            filterDesde: root.querySelector('.js-vcp-filter-desde'),
            filterHasta: root.querySelector('.js-vcp-filter-hasta'),
            search: root.querySelector('.js-vcp-search'),
            caption: root.querySelector('.js-vcp-filter-caption'),
            typeWrap: root.querySelector('.js-vcp-type-wrap'),
            stateWrap: root.querySelector('.js-vcp-state-wrap'),
            summaryCount: root.querySelector('.js-vcp-summary-count'),
            summaryMainBody: root.querySelector('.js-vcp-summary-main-body'),
            summaryMainLabel: root.querySelector('.js-vcp-summary-main-label'),
            paymentsBody: root.querySelector('.js-vcp-payments-body'),
            creditsBody: root.querySelector('.js-vcp-credits-body'),
            paymentsMobile: root.querySelector('.js-vcp-payments-mobile'),
            creditsMobile: root.querySelector('.js-vcp-credits-mobile'),
            pagination: root.querySelector('.js-vcp-pagination'),
            pagePrev: root.querySelector('.js-vcp-page-prev'),
            pageNext: root.querySelector('.js-vcp-page-next'),
            pageLabel: root.querySelector('.js-vcp-page-label'),
            detailModalEl: document.getElementById('ventasCobrosDetailModal'),
            detailTitle: document.querySelector('#ventasCobrosDetailModal .js-vcp-detail-title'),
            detailBody: document.querySelector('#ventasCobrosDetailModal .js-vcp-detail-body'),
        };

        const urls = {
            options: String(root.dataset.optionsUrl || '').trim(),
            list: String(root.dataset.listUrl || '').trim(),
            detailTemplate: String(root.dataset.detailUrlTemplate || '').trim(),
            export: String(root.dataset.exportUrl || '').trim(),
        };

        const detailModal = (() => {
            if (!ui.detailModalEl) return null;
            const ctor = window.bootstrap?.Modal;
            if (typeof ctor !== 'function') return null;
            return new ctor(ui.detailModalEl);
        })();

        const state = {
            activeTab: 'pagos',
            loading: false,
            options: {
                sucursales: [],
                equipos: [],
                cajas: [],
                metodos_pago: [],
                monedas: [],
                defaults: {},
            },
            filters: {
                sucursal_id: '',
                equipo_id: '',
                caja_sesion_id: '',
                metodo_pago_id: '',
                moneda: '',
                tipo_movimiento: '',
                estado: 'todos',
                fecha_desde: '',
                fecha_hasta: '',
                qByTab: { pagos: '', abonos: '' },
            },
            rows: { pagos: [], abonos: [] },
            summary: { pagos: { count: 0, currencies: [] }, abonos: { count: 0, currencies: [] } },
            pagination: {
                pagos: { page: 1, per_page: 50, total: 0, last_page: 1 },
                abonos: { page: 1, per_page: 50, total: 0, last_page: 1 },
            },
            fullscreen: false,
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

        const escapeHtml = (value) => String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
        const buildViewActionButton = (tab, id) => `
            <button
                type="button"
                class="btn btn-sm master-action-btn master-action-btn-edit js-vcp-detail"
                data-tab="${escapeHtml(tab)}"
                data-id="${Number(id) || 0}"
                title="Ver detalle"
                aria-label="Ver detalle"
            >
                <i class="bi bi-eye" aria-hidden="true"></i>
            </button>
        `;

        const notify = (type, message) => {
            const text = String(message || '').trim();
            if (text === '') return;
            if (window.BISAlerts?.toast) {
                window.BISAlerts.toast(type, text);
                return;
            }
            window.alert(text);
        };

        const requestJson = async (url, params = {}) => {
            const target = new URL(url, window.location.href);
            Object.entries(params).forEach(([key, value]) => {
                const normalized = String(value ?? '').trim();
                if (normalized !== '') target.searchParams.set(key, normalized);
            });

            const controller = new AbortController();
            const timeoutId = window.setTimeout(() => controller.abort(), 15000);
            try {
                const response = await fetch(target.toString(), {
                    method: 'GET',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    signal: controller.signal,
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload?.ok === false) {
                    throw new Error(String(payload?.message || 'No se pudo completar la consulta.'));
                }
                return payload;
            } catch (error) {
                if (error instanceof DOMException && error.name === 'AbortError') {
                    throw new Error('Tiempo de espera agotado al consultar el servidor.');
                }
                throw error;
            } finally {
                window.clearTimeout(timeoutId);
            }
        };

        const setSelectOptions = (element, options, selectedValue, emptyLabel = 'Todos') => {
            if (!(element instanceof HTMLSelectElement)) return;
            const optionsHtml = [
                `<option value="">${escapeHtml(emptyLabel)}</option>`,
                ...options.map((row) => `<option value="${escapeHtml(row.id)}">${escapeHtml(row.label || row.nombre || row.id)}</option>`),
            ];
            element.innerHTML = optionsHtml.join('');
            const desired = String(selectedValue ?? '').trim();
            element.value = desired !== '' ? desired : '';
        };

        const buildDetailRows = (rows) => rows.map((row) => `
            <div class="ventas-cobros-detail-row">
                <span>${escapeHtml(row.label)}</span>
                <strong>${escapeHtml(row.value)}</strong>
            </div>
        `).join('');

        const renderDetail = (tab, data) => {
            if (!detailModal) return;
            const row = data && typeof data === 'object' ? data : {};
            if (ui.detailTitle) {
                ui.detailTitle.textContent = tab === 'abonos' ? 'Detalle abono credito' : 'Detalle cobro/cambio';
            }

            const rows = tab === 'abonos'
                ? [
                    { label: 'Fecha', value: row.fecha_label || '-' },
                    { label: 'Factura', value: row.documento_numero || '-' },
                    { label: 'Cliente', value: row.cliente_label || '-' },
                    { label: 'Estado credito', value: row.estado_credito_label || '-' },
                    { label: 'Metodo', value: row.metodo_label || '-' },
                    { label: 'Monto', value: `${row.moneda || ''} ${row.monto_label || '0,00'}`.trim() },
                    { label: 'Monto VES', value: `VES ${row.monto_ves_label || '0,00'}` },
                    { label: 'Equiv. USD', value: `USD ${row.monto_usd_equivalente_label || '0,00'}` },
                    { label: 'Referencia', value: row.referencia || '-' },
                    { label: 'Usuario', value: row.usuario_label || '-' },
                    { label: 'Equipo', value: row.equipo_label || '-' },
                    { label: 'Caja', value: row.caja_label || '-' },
                ]
                : [
                    { label: 'Fecha', value: row.fecha_label || '-' },
                    { label: 'Documento', value: row.documento_numero || '-' },
                    { label: 'Cliente', value: row.cliente_label || '-' },
                    { label: 'Metodo', value: row.metodo_label || '-' },
                    { label: 'Tipo', value: row.tipo_movimiento_label || '-' },
                    { label: 'Monto', value: `${row.moneda || ''} ${row.monto_label || '0,00'}`.trim() },
                    { label: 'Referencia', value: row.referencia || '-' },
                    { label: 'Tasa aplicada', value: row.tasa_valor_label || '-' },
                    { label: 'Autorizado por', value: row.autorizado_por_label || '-' },
                    { label: 'Equipo', value: row.equipo_label || '-' },
                    { label: 'Caja', value: row.caja_label || '-' },
                    { label: 'Estado venta', value: row.venta_estado_label || '-' },
                ];

            if (ui.detailBody) {
                ui.detailBody.innerHTML = `<div class="ventas-cobros-detail-grid">${buildDetailRows(rows)}</div>`;
            }
            detailModal.show();
        };

        const renderSummary = () => {
            const tab = state.activeTab;
            const summary = state.summary[tab] || { count: 0, currencies: [] };
            const currencies = Array.isArray(summary.currencies) ? summary.currencies : [];
            const count = Number.parseInt(String(summary.count || 0), 10) || 0;
            if (ui.summaryCount) ui.summaryCount.textContent = String(count);

            let mainLabel = 'Sin datos';
            if (tab === 'abonos') {
                mainLabel = currencies.map((item) => `${item.moneda}: ${item.total_monto_label || '0,00'}`).join(' | ');
                if (mainLabel === '') {
                    mainLabel = 'Sin abonos en el rango';
                }
            } else {
                mainLabel = currencies
                    .map((item) => `${item.moneda} C:${item.cobros_label || '0,00'} Ch:${item.cambios_label || '0,00'} N:${item.neto_label || '0,00'}`)
                    .join(' | ');
                if (mainLabel === '') {
                    mainLabel = 'Sin cobros/cambios en el rango';
                }
            }
            if (ui.summaryMainBody instanceof HTMLElement) {
                ui.summaryMainBody.innerHTML = `
                    <small>Totales</small>
                    <strong class="js-vcp-summary-main-label ventas-cobros-summary-main-label" title="${escapeHtml(mainLabel)}">${escapeHtml(mainLabel)}</strong>
                `;
                ui.summaryMainLabel = ui.summaryMainBody.querySelector('.js-vcp-summary-main-label');
                return;
            }
            if (ui.summaryMainLabel) ui.summaryMainLabel.textContent = mainLabel;
        };

        const renderPagination = () => {
            const meta = state.pagination[state.activeTab] || { page: 1, last_page: 1 };
            const page = Number.parseInt(String(meta.page || 1), 10) || 1;
            const lastPage = Number.parseInt(String(meta.last_page || 1), 10) || 1;
            if (ui.pagination instanceof HTMLElement) {
                if (lastPage <= 1) {
                    ui.pagination.innerHTML = '';
                    return;
                }
                const start = Math.max(1, page - 2);
                const end = Math.min(lastPage, page + 2);
                const pages = [];
                for (let index = start; index <= end; index += 1) {
                    pages.push(`
                        <button type="button" class="master-page-btn ${index === page ? 'is-active' : ''}" data-page="${index}" ${index === page ? 'aria-current="page"' : ''}>
                            ${index}
                        </button>
                    `);
                }

                ui.pagination.innerHTML = `
                    <button type="button" class="master-page-btn js-vcp-page-prev" data-page="${Math.max(1, page - 1)}" ${page <= 1 || state.loading ? 'disabled' : ''} title="Pagina anterior" aria-label="Pagina anterior">
                        <i class="bi bi-chevron-left" aria-hidden="true"></i>
                    </button>
                    ${pages.join('')}
                    <button type="button" class="master-page-btn js-vcp-page-next" data-page="${Math.min(lastPage, page + 1)}" ${page >= lastPage || state.loading ? 'disabled' : ''} title="Pagina siguiente" aria-label="Pagina siguiente">
                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    </button>
                    <span class="master-page-info js-vcp-page-label">Pagina ${page} de ${lastPage}</span>
                `;
                return;
            }
            if (ui.pageLabel) ui.pageLabel.textContent = `Pagina ${page} de ${lastPage}`;
            if (ui.pagePrev instanceof HTMLButtonElement) ui.pagePrev.disabled = page <= 1 || state.loading;
            if (ui.pageNext instanceof HTMLButtonElement) ui.pageNext.disabled = page >= lastPage || state.loading;
        };

        const renderEmpty = (tab, message) => {
            const text = escapeHtml(message);
            if (tab === 'abonos') {
                if (ui.creditsBody) ui.creditsBody.innerHTML = `<tr><td colspan="8" class="text-center text-muted py-4">${text}</td></tr>`;
                if (ui.creditsMobile) ui.creditsMobile.innerHTML = `<div class="products-mobile-empty ventas-cobros-empty">${text}</div>`;
            } else {
                if (ui.paymentsBody) ui.paymentsBody.innerHTML = `<tr><td colspan="8" class="text-center text-muted py-4">${text}</td></tr>`;
                if (ui.paymentsMobile) ui.paymentsMobile.innerHTML = `<div class="products-mobile-empty ventas-cobros-empty">${text}</div>`;
            }
        };

        const renderRows = () => {
            const tab = state.activeTab;
            const rows = Array.isArray(state.rows[tab]) ? state.rows[tab] : [];
            if (rows.length === 0) {
                renderEmpty(tab, tab === 'abonos' ? 'Sin abonos de credito.' : 'Sin cobros/cambios.');
                return;
            }

            if (tab === 'abonos') {
                if (ui.creditsBody) {
                    ui.creditsBody.innerHTML = rows.map((row) => `
                        <tr>
                            <td>${escapeHtml(row.fecha_label || '-')}</td>
                            <td><span class="master-code-chip">${escapeHtml(row.documento_numero || '-')}</span></td>
                            <td>${escapeHtml(row.cliente_label || '-')}</td>
                            <td><span class="ventas-cobros-credit-state is-${escapeHtml(row.estado_credito || 'vigente')}">${escapeHtml(row.estado_credito_label || '-')}</span></td>
                            <td>${escapeHtml(row.metodo_label || '-')}</td>
                            <td>${escapeHtml(row.moneda || '')} ${escapeHtml(row.monto_label || '0,00')}</td>
                            <td>USD ${escapeHtml(row.monto_usd_equivalente_label || '0,00')}</td>
                            <td class="text-end master-actions-col">${buildViewActionButton('abonos', row.id)}</td>
                        </tr>
                    `).join('');
                }
                if (ui.creditsMobile) {
                    ui.creditsMobile.innerHTML = rows.map((row) => `
                        <article class="products-mobile-card ventas-cobros-mobile-card">
                            <header class="ventas-cobros-mobile-head">
                                <strong>${escapeHtml(row.documento_numero || '-')}</strong>
                                <span>${escapeHtml(row.moneda || '')} ${escapeHtml(row.monto_label || '0,00')}</span>
                            </header>
                            <div class="ventas-cobros-mobile-meta">${escapeHtml(row.cliente_label || '-')}</div>
                            <div class="ventas-cobros-mobile-meta">${escapeHtml(row.estado_credito_label || '-')} | USD ${escapeHtml(row.monto_usd_equivalente_label || '0,00')}</div>
                            <footer class="ventas-cobros-mobile-actions">${buildViewActionButton('abonos', row.id)}</footer>
                        </article>
                    `).join('');
                }
                return;
            }

            if (ui.paymentsBody) {
                ui.paymentsBody.innerHTML = rows.map((row) => `
                    <tr>
                        <td>${escapeHtml(row.fecha_label || '-')}</td>
                        <td><span class="master-code-chip">${escapeHtml(row.documento_numero || '-')}</span></td>
                        <td>${escapeHtml(row.cliente_label || '-')}</td>
                        <td>${escapeHtml(row.metodo_label || '-')}</td>
                        <td><span class="ventas-cobros-movement ${escapeHtml(row.tipo_movimiento || 'pago')}">${escapeHtml(row.tipo_movimiento_label || '-')}</span></td>
                        <td>${escapeHtml(row.moneda || '')} ${escapeHtml(row.monto_label || '0,00')}</td>
                        <td>${escapeHtml(row.caja_label || '-')}<br><small class="text-muted">${escapeHtml(row.equipo_label || '-')}</small></td>
                        <td class="text-end master-actions-col">${buildViewActionButton('pagos', row.id)}</td>
                    </tr>
                `).join('');
            }
            if (ui.paymentsMobile) {
                ui.paymentsMobile.innerHTML = rows.map((row) => `
                    <article class="products-mobile-card ventas-cobros-mobile-card">
                        <header class="ventas-cobros-mobile-head">
                            <strong>${escapeHtml(row.documento_numero || '-')}</strong>
                            <span>${escapeHtml(row.moneda || '')} ${escapeHtml(row.monto_label || '0,00')}</span>
                        </header>
                        <div class="ventas-cobros-mobile-meta">${escapeHtml(row.cliente_label || '-')}</div>
                        <div class="ventas-cobros-mobile-meta">${escapeHtml(row.tipo_movimiento_label || '-')} | ${escapeHtml(row.metodo_label || '-')}</div>
                        <div class="ventas-cobros-mobile-meta">${escapeHtml(row.caja_label || '-')}</div>
                        <footer class="ventas-cobros-mobile-actions">${buildViewActionButton('pagos', row.id)}</footer>
                    </article>
                `).join('');
            }
        };

        const applyFilterWidgetsByTab = () => {
            const isCredits = state.activeTab === 'abonos';
            if (ui.typeWrap instanceof HTMLElement) ui.typeWrap.classList.toggle('d-none', isCredits);
            if (ui.stateWrap instanceof HTMLElement) ui.stateWrap.classList.toggle('d-none', !isCredits);
            if (ui.caption instanceof HTMLElement) {
                ui.caption.textContent = isCredits
                    ? 'Filtra abonos por estado, cliente, documento y caja/equipo.'
                    : 'Filtra cobros/cambios por tipo, cliente, documento y caja/equipo.';
            }
        };

        const renderTab = () => {
            ui.tabs.forEach((button) => {
                const active = String(button.dataset.tab || '') === state.activeTab;
                button.classList.toggle('is-active', active);
            });
            ui.panels.forEach((panel) => {
                panel.hidden = String(panel.dataset.panel || '') !== state.activeTab;
            });
            if (ui.search instanceof HTMLInputElement) {
                ui.search.value = state.filters.qByTab[state.activeTab] || '';
            }
            applyFilterWidgetsByTab();
            renderSummary();
            renderRows();
            renderPagination();
        };

        const fillOptions = () => {
            setSelectOptions(ui.filterSucursal, state.options.sucursales || [], state.filters.sucursal_id, 'Seleccione sucursal');
            if (ui.filterSucursal instanceof HTMLSelectElement) {
                ui.filterSucursal.disabled = (state.options.sucursales || []).length <= 1;
            }
            setSelectOptions(ui.filterEquipo, state.options.equipos || [], state.filters.equipo_id, 'Todos');
            setSelectOptions(ui.filterCaja, state.options.cajas || [], state.filters.caja_sesion_id, 'Todas');
            setSelectOptions(ui.filterMetodo, state.options.metodos_pago || [], state.filters.metodo_pago_id, 'Todos');
            setSelectOptions(ui.filterMoneda, state.options.monedas || [], state.filters.moneda, 'Todas');
            if (ui.filterTipo instanceof HTMLSelectElement) ui.filterTipo.value = String(state.filters.tipo_movimiento || '');
            if (ui.filterEstado instanceof HTMLSelectElement) ui.filterEstado.value = String(state.filters.estado || 'todos');
            if (ui.filterDesde instanceof HTMLInputElement) ui.filterDesde.value = String(state.filters.fecha_desde || '');
            if (ui.filterHasta instanceof HTMLInputElement) ui.filterHasta.value = String(state.filters.fecha_hasta || '');
        };

        const currentQueryParams = (includePagination = true) => {
            const tab = state.activeTab;
            const meta = state.pagination[tab] || { page: 1, per_page: 50 };
            const params = {
                tab,
                sucursal_id: state.filters.sucursal_id,
                equipo_id: state.filters.equipo_id,
                caja_sesion_id: state.filters.caja_sesion_id,
                metodo_pago_id: state.filters.metodo_pago_id,
                moneda: state.filters.moneda,
                fecha_desde: state.filters.fecha_desde,
                fecha_hasta: state.filters.fecha_hasta,
                q: state.filters.qByTab[tab] || '',
            };
            if (tab === 'abonos') {
                params.estado = state.filters.estado || 'todos';
            } else {
                params.tipo_movimiento = state.filters.tipo_movimiento || '';
            }
            if (includePagination) {
                params.page = String(meta.page || 1);
                params.per_page = String(meta.per_page || 50);
            }
            return params;
        };

        const loadOptions = async (branchId = '') => {
            const payload = await requestJson(urls.options, branchId ? { sucursal_id: branchId } : {});
            const data = payload?.data || {};
            state.options.sucursales = Array.isArray(data.sucursales) ? data.sucursales : [];
            state.options.equipos = Array.isArray(data.equipos) ? data.equipos : [];
            state.options.cajas = Array.isArray(data.cajas) ? data.cajas : [];
            state.options.metodos_pago = Array.isArray(data.metodos_pago) ? data.metodos_pago : [];
            state.options.monedas = Array.isArray(data.monedas) ? data.monedas : [];
            state.options.defaults = data.defaults && typeof data.defaults === 'object' ? data.defaults : {};

            if (String(state.filters.sucursal_id || '').trim() === '') {
                state.filters.sucursal_id = String(state.options.defaults.sucursal_id || '');
            }
            if (String(state.filters.fecha_desde || '').trim() === '') {
                state.filters.fecha_desde = String(state.options.defaults.fecha_desde || '');
            }
            if (String(state.filters.fecha_hasta || '').trim() === '') {
                state.filters.fecha_hasta = String(state.options.defaults.fecha_hasta || '');
            }
            const defaultPerPage = Number.parseInt(String(state.options.defaults.per_page || 50), 10) || 50;
            state.pagination.pagos.per_page = defaultPerPage;
            state.pagination.abonos.per_page = defaultPerPage;

            fillOptions();
        };

        const loadRows = async () => {
            const tab = state.activeTab;
            state.loading = true;
            renderPagination();
            renderEmpty(tab, tab === 'abonos' ? 'Cargando abonos...' : 'Cargando cobros...');
            try {
                const payload = await requestJson(urls.list, currentQueryParams(true));
                const rows = Array.isArray(payload?.rows) ? payload.rows : [];
                state.rows[tab] = rows;
                state.summary[tab] = payload?.summary && typeof payload.summary === 'object'
                    ? payload.summary
                    : { count: 0, currencies: [] };
                state.pagination[tab] = {
                    page: Number.parseInt(String(payload?.meta?.page || 1), 10) || 1,
                    per_page: Number.parseInt(String(payload?.meta?.per_page || state.pagination[tab].per_page || 50), 10) || 50,
                    total: Number.parseInt(String(payload?.meta?.total || 0), 10) || 0,
                    last_page: Number.parseInt(String(payload?.meta?.last_page || 1), 10) || 1,
                };
                renderTab();
            } catch (error) {
                notify('error', error?.message || 'No se pudo cargar la informacion.');
                state.rows[tab] = [];
                state.summary[tab] = { count: 0, currencies: [] };
                renderEmpty(tab, 'Error cargando datos.');
                renderSummary();
            } finally {
                state.loading = false;
                renderPagination();
            }
        };

        const switchTab = async (tab) => {
            if (!['pagos', 'abonos'].includes(tab)) return;
            state.activeTab = tab;
            state.pagination[tab].page = 1;
            renderTab();
            await loadRows();
        };

        const onBranchChange = async () => {
            if (!(ui.filterSucursal instanceof HTMLSelectElement)) return;
            state.filters.sucursal_id = String(ui.filterSucursal.value || '').trim();
            state.filters.equipo_id = '';
            state.filters.caja_sesion_id = '';
            state.pagination[state.activeTab].page = 1;
            try {
                await loadOptions(state.filters.sucursal_id);
            } catch (error) {
                notify('error', error?.message || 'No se pudieron actualizar equipos/cajas.');
            }
            await loadRows();
        };

        let searchTimer = null;
        const onSearchInput = () => {
            if (!(ui.search instanceof HTMLInputElement)) return;
            state.filters.qByTab[state.activeTab] = String(ui.search.value || '').trim();
            state.pagination[state.activeTab].page = 1;
            if (searchTimer) window.clearTimeout(searchTimer);
            searchTimer = window.setTimeout(() => {
                void loadRows();
            }, 280);
        };

        const onDetailClick = async (button) => {
            const id = Number.parseInt(String(button.dataset.id || '0'), 10);
            const tab = String(button.dataset.tab || state.activeTab);
            if (!Number.isFinite(id) || id <= 0) return;
            const detailUrl = urls.detailTemplate
                .replace('__tab__', encodeURIComponent(tab))
                .replace('__id__', encodeURIComponent(String(id)));
            try {
                const payload = await requestJson(detailUrl, { sucursal_id: state.filters.sucursal_id });
                renderDetail(tab, payload?.data || {});
            } catch (error) {
                notify('error', error?.message || 'No se pudo cargar el detalle.');
            }
        };

        const exportCsv = () => {
            const target = new URL(urls.export, window.location.href);
            const params = currentQueryParams(false);
            Object.entries(params).forEach(([key, value]) => {
                const text = String(value ?? '').trim();
                if (text !== '') target.searchParams.set(key, text);
            });
            window.open(target.toString(), '_blank', 'noopener');
        };

        const bindEvents = () => {
            ui.tabs.forEach((button) => {
                if (!(button instanceof HTMLButtonElement)) return;
                button.addEventListener('click', () => {
                    void switchTab(String(button.dataset.tab || ''));
                });
            });

            if (ui.refresh instanceof HTMLButtonElement) {
                ui.refresh.addEventListener('click', () => {
                    void loadRows();
                });
            }
            if (ui.fullscreen instanceof HTMLButtonElement) {
                ui.fullscreen.addEventListener('click', () => {
                    const nextState = !state.fullscreen;
                    if (requestParentFullscreenState(nextState)) {
                        setFullscreenState(nextState, { applyLocal: false });
                        return;
                    }
                    setFullscreenState(nextState, { applyLocal: true });
                });
            }
            if (ui.export instanceof HTMLButtonElement) {
                ui.export.addEventListener('click', exportCsv);
            }

            if (ui.filterSucursal instanceof HTMLSelectElement) {
                ui.filterSucursal.addEventListener('change', () => {
                    void onBranchChange();
                });
            }

            const attachSimpleFilter = (element, key) => {
                if (!(element instanceof HTMLElement)) return;
                element.addEventListener('change', () => {
                    state.filters[key] = String(element.value || '').trim();
                    state.pagination[state.activeTab].page = 1;
                    void loadRows();
                });
            };

            attachSimpleFilter(ui.filterEquipo, 'equipo_id');
            attachSimpleFilter(ui.filterCaja, 'caja_sesion_id');
            attachSimpleFilter(ui.filterMetodo, 'metodo_pago_id');
            attachSimpleFilter(ui.filterMoneda, 'moneda');
            attachSimpleFilter(ui.filterTipo, 'tipo_movimiento');
            attachSimpleFilter(ui.filterEstado, 'estado');
            attachSimpleFilter(ui.filterDesde, 'fecha_desde');
            attachSimpleFilter(ui.filterHasta, 'fecha_hasta');

            if (ui.search instanceof HTMLInputElement) {
                ui.search.addEventListener('input', onSearchInput);
            }

            if (ui.pagination instanceof HTMLElement) {
                ui.pagination.addEventListener('click', (event) => {
                    const button = event.target instanceof Element ? event.target.closest('[data-page]') : null;
                    if (!(button instanceof HTMLElement) || state.loading) return;
                    const page = Number.parseInt(String(button.dataset.page || '0'), 10) || 0;
                    const meta = state.pagination[state.activeTab];
                    if (page <= 0 || page === meta.page || page > meta.last_page) return;
                    meta.page = page;
                    void loadRows();
                });
            }

            root.addEventListener('click', (event) => {
                const target = event.target instanceof Element ? event.target.closest('.js-vcp-detail') : null;
                if (!(target instanceof HTMLButtonElement)) return;
                void onDetailClick(target);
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
        };

        const boot = async () => {
            try {
                await loadOptions('');
                renderTab();
                bindEvents();
                syncFullscreenButton();
                await loadRows();
                root.dataset.cobrosPagosReady = '1';
            } catch (error) {
                root.dataset.cobrosPagosReady = '0';
                notify('error', error?.message || 'No se pudo iniciar el modulo de cobros y pagos.');
                renderEmpty(state.activeTab, 'Error inicializando modulo.');
            }
        };

        void boot();
    }
}

};

initVentasPagosModule(document);
window.addEventListener('bis:app-content-mounted', (event) => {
    const scope = event?.detail?.root instanceof HTMLElement ? event.detail.root : document;
    initVentasPagosModule(scope);
});

