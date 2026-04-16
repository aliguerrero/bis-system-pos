const initVentasCierreZModule = (scope = document) => {
    const root = scope.querySelector('#ventas-cierre-z-app');

    if (root && String(root.dataset.cierreZBooted || '0') !== '1') {
    root.dataset.cierreZBooted = '1';

    const frameShellFullscreenMessageType = 'bis:frame-shell-fullscreen';
    const frameShellFullscreenStateType = 'bis:frame-shell-fullscreen-state';
    const localFullscreenClass = 'ventas-cierre-z-local-fullscreen-open';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const canUsePos = String(root.dataset.canUsePos || '0') === '1';
    const isEmbedded = root.dataset.isEmbed === '1' && window.parent !== window;
    const openBrowserPrintFrame = (url, key = 'default') => {
        const targetUrl = String(url || '').trim();
        if (!targetUrl) {
            return null;
        }

        const printUrl = new URL(targetUrl, window.location.href);
        printUrl.searchParams.set('autoprint', '1');
        printUrl.searchParams.set('embedded', '1');

        const current = document.querySelector(`iframe[data-browser-print-key="${String(key)}"]`);
        if (current instanceof HTMLIFrameElement) {
            current.remove();
        }

        const frame = document.createElement('iframe');
        frame.setAttribute('aria-hidden', 'true');
        frame.tabIndex = -1;
        frame.className = 'd-none';
        frame.style.width = '0';
        frame.style.height = '0';
        frame.style.border = '0';
        frame.dataset.browserPrintKey = String(key);
        frame.src = printUrl.toString();

        document.body.appendChild(frame);

        window.setTimeout(() => {
            const active = document.querySelector(`iframe[data-browser-print-key="${String(key)}"]`);
            if (active === frame) {
                frame.remove();
            }
        }, 120000);

        return frame;
    };
    if (!canUsePos) {
        root.dataset.cierreZReady = '0';
    } else {
        const ui = {
            refresh: root.querySelector('.js-vcz-refresh'),
            fullscreen: root.querySelector('.js-vcz-fullscreen'),
            exportCsv: root.querySelector('.js-vcz-export'),
            sucursal: root.querySelector('.js-vcz-filter-sucursal'),
            equipo: root.querySelector('.js-vcz-filter-equipo'),
            usuario: root.querySelector('.js-vcz-filter-usuario'),
            estado: root.querySelector('.js-vcz-filter-estado'),
            desde: root.querySelector('.js-vcz-filter-desde'),
            hasta: root.querySelector('.js-vcz-filter-hasta'),
            search: root.querySelector('.js-vcz-search'),
            summaryCount: root.querySelector('.js-vcz-summary-count'),
            summaryNeto: root.querySelector('.js-vcz-summary-neto'),
            summaryDiff: root.querySelector('.js-vcz-summary-diff'),
            tableBody: root.querySelector('.js-vcz-table-body'),
            mobileList: root.querySelector('.js-vcz-mobile-list'),
            pagination: root.querySelector('.js-vcz-pagination'),
            pagePrev: root.querySelector('.js-vcz-page-prev'),
            pageNext: root.querySelector('.js-vcz-page-next'),
            pageLabel: root.querySelector('.js-vcz-page-label'),
            detailModalEl: document.getElementById('ventasCierreZDetailModal'),
            detailTitle: document.querySelector('#ventasCierreZDetailModal .js-vcz-detail-title'),
            detailTabs: Array.from(document.querySelectorAll('#ventasCierreZDetailModal .js-vcz-detail-tab')),
            detailSections: Array.from(document.querySelectorAll('#ventasCierreZDetailModal .js-vcz-detail-section')),
            detailGeneral: document.querySelector('#ventasCierreZDetailModal .js-vcz-detail-general'),
            detailMetodos: document.querySelector('#ventasCierreZDetailModal .js-vcz-detail-metodos'),
            detailArqueo: document.querySelector('#ventasCierreZDetailModal .js-vcz-detail-arqueo'),
            detailFacturas: document.querySelector('#ventasCierreZDetailModal .js-vcz-detail-facturas'),
        };

        const detailModal = (() => {
            if (!ui.detailModalEl) return null;
            const ctor = window.bootstrap?.Modal;
            if (typeof ctor !== 'function') return null;
            return new ctor(ui.detailModalEl);
        })();

        const urls = {
            options: String(root.dataset.optionsUrl || '').trim(),
            list: String(root.dataset.listUrl || '').trim(),
            showTemplate: String(root.dataset.showUrlTemplate || '').trim(),
            reprintTemplate: String(root.dataset.reprintUrlTemplate || '').trim(),
            reportTemplate: String(root.dataset.reportUrlTemplate || '').trim(),
            exportCsv: String(root.dataset.exportUrl || '').trim(),
        };

        const state = {
            loading: false,
            options: { sucursales: [], equipos: [], usuarios_cierre: [], defaults: {} },
            filters: {
                sucursal_id: '',
                equipo_id: '',
                usuario_cierre_id: '',
                estado: 'cerrada',
                fecha_desde: '',
                fecha_hasta: '',
                q: '',
            },
            rows: [],
            summary: {
                count: 0,
                neto_total_ves_label: '0,00',
                neto_total_usd_label: '0,00',
                diferencia_total_ves_label: '0,00',
                diferencia_total_usd_label: '0,00',
            },
            pagination: { page: 1, per_page: 50, total: 0, last_page: 1 },
            searchTimer: null,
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
        const buildActionButton = ({ action, id, title, icon, tone, disabled = false }) => `
            <button
                type="button"
                class="btn btn-sm master-action-btn master-action-btn-${escapeHtml(tone)}"
                data-vcz-action="${escapeHtml(action)}"
                data-id="${Number(id) || 0}"
                title="${escapeHtml(title)}"
                aria-label="${escapeHtml(title)}"
                ${disabled ? 'disabled' : ''}
            >
                <i class="bi ${escapeHtml(icon)}" aria-hidden="true"></i>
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

        const confirmDialog = (options) => {
            if (window.BISAlerts?.confirm) {
                return window.BISAlerts.confirm(options);
            }
            return Promise.resolve({
                isConfirmed: window.confirm(String(options?.text || options?.title || 'Confirmar accion')),
            });
        };

        const withQuery = (baseUrl, params = {}) => {
            const url = new URL(baseUrl, window.location.href);
            Object.entries(params).forEach(([key, value]) => {
                const normalized = String(value ?? '').trim();
                if (normalized !== '') url.searchParams.set(key, normalized);
            });
            return url.toString();
        };

        const replaceId = (template, id) => String(template || '').replace('__id__', String(id || '0'));

        const requestJson = async (url, params = {}) => {
            const target = withQuery(url, params);
            const controller = new AbortController();
            const timeoutId = window.setTimeout(() => controller.abort(), 18000);
            try {
                const response = await fetch(target, {
                    method: 'GET',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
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

        const requestPostJson = async (url) => {
            const controller = new AbortController();
            const timeoutId = window.setTimeout(() => controller.abort(), 22000);
            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    signal: controller.signal,
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload?.ok === false) {
                    throw new Error(String(payload?.message || 'No se pudo completar la operacion.'));
                }
                return payload;
            } catch (error) {
                if (error instanceof DOMException && error.name === 'AbortError') {
                    throw new Error('Tiempo de espera agotado al procesar la accion.');
                }
                throw error;
            } finally {
                window.clearTimeout(timeoutId);
            }
        };

        const setSelectOptions = (element, options, selected, emptyLabel = 'Todos') => {
            if (!(element instanceof HTMLSelectElement)) return;
            const html = [
                `<option value="">${escapeHtml(emptyLabel)}</option>`,
                ...(Array.isArray(options) ? options : []).map((row) => {
                    const id = String(row?.id ?? '').trim();
                    const label = String(row?.label || row?.nombre || id || 'N/D').trim();
                    return `<option value="${escapeHtml(id)}">${escapeHtml(label)}</option>`;
                }),
            ];
            element.innerHTML = html.join('');
            element.value = String(selected ?? '').trim();
        };

        const applyFilterWidgets = () => {
            if (ui.sucursal instanceof HTMLSelectElement) {
                ui.sucursal.value = String(state.filters.sucursal_id || '').trim();
                ui.sucursal.disabled = (state.options.sucursales || []).length <= 1 || state.loading;
            }
            if (ui.equipo instanceof HTMLSelectElement) {
                ui.equipo.value = String(state.filters.equipo_id || '').trim();
                ui.equipo.disabled = state.loading;
            }
            if (ui.usuario instanceof HTMLSelectElement) {
                ui.usuario.value = String(state.filters.usuario_cierre_id || '').trim();
                ui.usuario.disabled = state.loading;
            }
            if (ui.estado instanceof HTMLSelectElement) {
                ui.estado.value = String(state.filters.estado || 'cerrada');
                ui.estado.disabled = state.loading;
            }
            if (ui.desde instanceof HTMLInputElement) {
                ui.desde.value = String(state.filters.fecha_desde || '');
                ui.desde.disabled = state.loading;
            }
            if (ui.hasta instanceof HTMLInputElement) {
                ui.hasta.value = String(state.filters.fecha_hasta || '');
                ui.hasta.disabled = state.loading;
            }
            if (ui.search instanceof HTMLInputElement) {
                ui.search.value = String(state.filters.q || '');
                ui.search.disabled = state.loading;
            }
            if (ui.refresh instanceof HTMLButtonElement) ui.refresh.disabled = state.loading;
            if (ui.exportCsv instanceof HTMLButtonElement) ui.exportCsv.disabled = state.loading;
            if (ui.pagePrev instanceof HTMLButtonElement) ui.pagePrev.disabled = state.loading || state.pagination.page <= 1;
            if (ui.pageNext instanceof HTMLButtonElement) ui.pageNext.disabled = state.loading || state.pagination.page >= state.pagination.last_page;
        };

        const renderSummary = () => {
            if (ui.summaryCount) ui.summaryCount.textContent = String(Number.parseInt(String(state.summary.count || 0), 10) || 0);
            if (ui.summaryNeto) {
                ui.summaryNeto.textContent = `VES ${String(state.summary.neto_total_ves_label || '0,00')} | USD ${String(state.summary.neto_total_usd_label || '0,00')}`;
            }
            if (ui.summaryDiff) {
                ui.summaryDiff.textContent = `VES ${String(state.summary.diferencia_total_ves_label || '0,00')} | USD ${String(state.summary.diferencia_total_usd_label || '0,00')}`;
            }
        };

        const renderPagination = () => {
            const page = Number.parseInt(String(state.pagination.page || 1), 10) || 1;
            const lastPage = Number.parseInt(String(state.pagination.last_page || 1), 10) || 1;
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
                    <button type="button" class="master-page-btn js-vcz-page-prev" data-page="${Math.max(1, page - 1)}" ${state.loading || page <= 1 ? 'disabled' : ''} title="Pagina anterior" aria-label="Pagina anterior">
                        <i class="bi bi-chevron-left" aria-hidden="true"></i>
                    </button>
                    ${pages.join('')}
                    <button type="button" class="master-page-btn js-vcz-page-next" data-page="${Math.min(lastPage, page + 1)}" ${state.loading || page >= lastPage ? 'disabled' : ''} title="Pagina siguiente" aria-label="Pagina siguiente">
                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    </button>
                    <span class="master-page-info js-vcz-page-label">Pagina ${page} de ${lastPage}</span>
                `;
                return;
            }
            if (ui.pageLabel) ui.pageLabel.textContent = `Pagina ${page} de ${lastPage}`;
        };

        const renderEmpty = (message) => {
            const text = escapeHtml(message || 'Sin cierres Z para los filtros seleccionados.');
            if (ui.tableBody) {
                ui.tableBody.innerHTML = `<tr><td colspan="8" class="text-center text-muted py-4">${text}</td></tr>`;
            }
            if (ui.mobileList) {
                ui.mobileList.innerHTML = `<div class="products-mobile-empty ventas-cierre-z-empty">${text}</div>`;
            }
        };

        const stateBadgeClass = (status) => {
            const normalized = String(status || '').trim().toLowerCase();
            if (normalized === 'cerrada') return 'is-closed';
            if (normalized === 'abierta') return 'is-open';
            return 'is-neutral';
        };

        const renderRows = () => {
            const rows = Array.isArray(state.rows) ? state.rows : [];
            if (rows.length === 0) {
                renderEmpty('Sin cierres Z para los filtros seleccionados.');
                return;
            }

            if (ui.tableBody) {
                ui.tableBody.innerHTML = rows.map((row) => {
                    const stateClass = stateBadgeClass(row.estado);
                    const canReprint = Boolean(row.can_reprint);
                    const canReport = Boolean(row.can_report);
                    const diff = Number.parseFloat(String(row.diferencia_total_ves || 0));
                    const diffClass = Number.isFinite(diff) && Math.abs(diff) > 0.009 ? 'text-danger fw-semibold' : '';
                    return `
                        <tr>
                            <td><span class="master-code-chip">${escapeHtml(row.z_codigo || '-')}</span></td>
                            <td><span class="ventas-cierre-z-state ${stateClass}">${escapeHtml(row.estado_label || '-')}</span></td>
                            <td>
                                <div>${escapeHtml(row.sucursal_label || '-')}</div>
                                <small class="text-muted">${escapeHtml(row.equipo_label || '-')}</small>
                            </td>
                            <td>${escapeHtml(row.usuario_cierre_nombre || 'N/D')}</td>
                            <td>${escapeHtml(row.cerrada_en_label || row.abierta_en_label || '-')}</td>
                            <td>VES ${escapeHtml(row.neto_operacion_ves_label || '0,00')}</td>
                            <td class="${diffClass}">VES ${escapeHtml(row.diferencia_total_ves_label || '0,00')}</td>
                            <td class="text-end master-actions-col">
                                <div class="ventas-cierre-z-actions">
                                    ${buildActionButton({ action: 'view', id: row.id, title: 'Ver detalle', icon: 'bi-eye', tone: 'edit' })}
                                    ${buildActionButton({ action: 'reprint', id: row.id, title: 'Reimprimir', icon: 'bi-printer', tone: 'print', disabled: !canReprint })}
                                    ${buildActionButton({ action: 'pdf', id: row.id, title: 'Reporte PDF', icon: 'bi-filetype-pdf', tone: 'pdf', disabled: !canReport })}
                                    ${buildActionButton({ action: 'excel', id: row.id, title: 'Reporte Excel', icon: 'bi-file-earmark-spreadsheet', tone: 'excel', disabled: !canReport })}
                                </div>
                            </td>
                        </tr>
                    `;
                }).join('');
            }

            if (ui.mobileList) {
                ui.mobileList.innerHTML = rows.map((row) => {
                    const stateClass = stateBadgeClass(row.estado);
                    const canReprint = Boolean(row.can_reprint);
                    const canReport = Boolean(row.can_report);
                    return `
                        <article class="products-mobile-card ventas-cierre-z-mobile-card">
                            <header class="ventas-cierre-z-mobile-head">
                                <strong>${escapeHtml(row.z_codigo || '-')}</strong>
                                <span class="ventas-cierre-z-state ${stateClass}">${escapeHtml(row.estado_label || '-')}</span>
                            </header>
                            <div class="ventas-cierre-z-mobile-meta">${escapeHtml(row.sucursal_label || '-')}</div>
                            <div class="ventas-cierre-z-mobile-meta">${escapeHtml(row.equipo_label || '-')}</div>
                            <div class="ventas-cierre-z-mobile-meta">${escapeHtml(row.cerrada_en_label || row.abierta_en_label || '-')}</div>
                            <div class="ventas-cierre-z-mobile-meta">Neto: VES ${escapeHtml(row.neto_operacion_ves_label || '0,00')} | Dif: VES ${escapeHtml(row.diferencia_total_ves_label || '0,00')}</div>
                            <footer class="ventas-cierre-z-mobile-actions">
                                ${buildActionButton({ action: 'view', id: row.id, title: 'Ver detalle', icon: 'bi-eye', tone: 'edit' })}
                                ${buildActionButton({ action: 'reprint', id: row.id, title: 'Reimprimir', icon: 'bi-printer', tone: 'print', disabled: !canReprint })}
                                ${buildActionButton({ action: 'pdf', id: row.id, title: 'Reporte PDF', icon: 'bi-filetype-pdf', tone: 'pdf', disabled: !canReport })}
                                ${buildActionButton({ action: 'excel', id: row.id, title: 'Reporte Excel', icon: 'bi-file-earmark-spreadsheet', tone: 'excel', disabled: !canReport })}
                            </footer>
                        </article>
                    `;
                }).join('');
            }
        };

        const setLoading = (loading) => {
            state.loading = Boolean(loading);
            applyFilterWidgets();
            if (state.loading && ui.tableBody) {
                ui.tableBody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">Cargando cierres Z...</td></tr>';
            }
        };

        const getListParams = (pageOverride = null) => ({
            sucursal_id: state.filters.sucursal_id,
            equipo_id: state.filters.equipo_id,
            usuario_cierre_id: state.filters.usuario_cierre_id,
            estado: state.filters.estado,
            fecha_desde: state.filters.fecha_desde,
            fecha_hasta: state.filters.fecha_hasta,
            q: state.filters.q,
            page: pageOverride ?? state.pagination.page,
            per_page: state.pagination.per_page,
        });

        const syncFilterStateFromOptions = (data, preserveBranch = false) => {
            const defaults = data?.defaults && typeof data.defaults === 'object' ? data.defaults : {};
            if (!preserveBranch) state.filters.sucursal_id = String(defaults.sucursal_id ?? state.filters.sucursal_id ?? '').trim();
            if (!state.filters.estado) state.filters.estado = String(defaults.estado || 'cerrada').trim();
            if (!state.filters.fecha_desde) state.filters.fecha_desde = String(defaults.fecha_desde || '').trim();
            if (!state.filters.fecha_hasta) state.filters.fecha_hasta = String(defaults.fecha_hasta || '').trim();
            const perPage = Number.parseInt(String(defaults.per_page || state.pagination.per_page || 50), 10) || 50;
            state.pagination.per_page = perPage;
        };

        const fillFilterOptions = () => {
            setSelectOptions(ui.sucursal, state.options.sucursales || [], state.filters.sucursal_id, 'Seleccione sucursal');
            setSelectOptions(ui.equipo, state.options.equipos || [], state.filters.equipo_id, 'Todos');
            setSelectOptions(ui.usuario, state.options.usuarios_cierre || [], state.filters.usuario_cierre_id, 'Todos');
            if (ui.estado instanceof HTMLSelectElement) ui.estado.value = String(state.filters.estado || 'cerrada');
            if (ui.desde instanceof HTMLInputElement) ui.desde.value = String(state.filters.fecha_desde || '');
            if (ui.hasta instanceof HTMLInputElement) ui.hasta.value = String(state.filters.fecha_hasta || '');
            if (ui.search instanceof HTMLInputElement) ui.search.value = String(state.filters.q || '');
            applyFilterWidgets();
        };

        const loadOptions = async (branchId = '', preserveBranch = false) => {
            const params = {};
            if (String(branchId || '').trim() !== '') params.sucursal_id = String(branchId).trim();
            const payload = await requestJson(urls.options, params);
            const data = payload?.data && typeof payload.data === 'object' ? payload.data : {};
            state.options = {
                sucursales: Array.isArray(data.sucursales) ? data.sucursales : [],
                equipos: Array.isArray(data.equipos) ? data.equipos : [],
                usuarios_cierre: Array.isArray(data.usuarios_cierre) ? data.usuarios_cierre : [],
                defaults: data.defaults && typeof data.defaults === 'object' ? data.defaults : {},
            };
            syncFilterStateFromOptions(data, preserveBranch);
            fillFilterOptions();
        };

        const loadList = async (pageOverride = null) => {
            setLoading(true);
            try {
                const payload = await requestJson(urls.list, getListParams(pageOverride));
                state.rows = Array.isArray(payload?.rows) ? payload.rows : [];
                state.summary = payload?.summary && typeof payload.summary === 'object'
                    ? payload.summary
                    : {
                        count: 0,
                        neto_total_ves_label: '0,00',
                        neto_total_usd_label: '0,00',
                        diferencia_total_ves_label: '0,00',
                        diferencia_total_usd_label: '0,00',
                    };
                const meta = payload?.meta && typeof payload.meta === 'object' ? payload.meta : {};
                state.pagination.page = Number.parseInt(String(meta.page || 1), 10) || 1;
                state.pagination.per_page = Number.parseInt(String(meta.per_page || state.pagination.per_page), 10) || 50;
                state.pagination.total = Number.parseInt(String(meta.total || 0), 10) || 0;
                state.pagination.last_page = Number.parseInt(String(meta.last_page || 1), 10) || 1;
                renderSummary();
                renderRows();
                renderPagination();
            } catch (error) {
                renderSummary();
                renderEmpty('No se pudo cargar el historial de cierre Z.');
                renderPagination();
                notify('error', error instanceof Error ? error.message : 'No se pudo cargar el historial de cierre Z.');
            } finally {
                setLoading(false);
                renderPagination();
            }
        };

        const renderDetailRows = (rows) => rows.map((row) => `
            <div class="ventas-cierre-z-detail-row">
                <span>${escapeHtml(row.label || '-')}</span>
                <strong>${escapeHtml(row.value || '-')}</strong>
            </div>
        `).join('');

        const renderGeneralSection = (record) => {
            const summary = record?.summary && typeof record.summary === 'object' ? record.summary : {};
            const totals = summary?.totales && typeof summary.totales === 'object' ? summary.totales : {};
            const rows = [
                { label: 'Codigo Z', value: record?.z_codigo || '-' },
                { label: 'Estado', value: record?.estado_label || '-' },
                { label: 'Sucursal', value: summary?.sucursal_label || '-' },
                { label: 'Equipo', value: summary?.equipo_label || '-' },
                { label: 'Apertura', value: summary?.abierta_en ? String(summary.abierta_en) : '-' },
                { label: 'Cierre', value: summary?.cerrada_en ? String(summary.cerrada_en) : '-' },
                { label: 'Usuario apertura', value: summary?.usuario_apertura_nombre || '-' },
                { label: 'Usuario cierre', value: summary?.usuario_cierre_nombre || '-' },
                { label: 'Ventas total VES', value: String(totals?.ventas_total_ves_label || '0,00') },
                { label: 'Neto operacion VES', value: String(totals?.neto_operacion_ves_label || '0,00') },
                { label: 'Diferencia VES', value: String(totals?.diferencia_total_ves_label || '0,00') },
                { label: 'Observacion apertura', value: summary?.observaciones_apertura || 'Sin observacion' },
                { label: 'Observacion cierre', value: summary?.observaciones_cierre || 'Sin observacion' },
            ];
            const warning = record?.has_full_summary
                ? ''
                : '<div class="alert alert-warning py-2 px-3 small mb-3">Este cierre no tiene resumen completo; el detalle puede ser parcial.</div>';
            if (ui.detailGeneral) {
                ui.detailGeneral.innerHTML = warning + `<div class="ventas-cierre-z-detail-grid">${renderDetailRows(rows)}</div>`;
            }
        };

        const renderMetodosSection = (record) => {
            const summary = record?.summary && typeof record.summary === 'object' ? record.summary : {};
            const methods = Array.isArray(summary?.totales_por_metodo) ? summary.totales_por_metodo : [];
            if (!ui.detailMetodos) return;
            if (methods.length === 0) {
                ui.detailMetodos.innerHTML = '<div class="text-muted">Sin totales por medio disponibles.</div>';
                return;
            }
            const body = methods.map((row) => {
                const label = String(row?.label || row?.nombre || 'Metodo').trim();
                const moneda = String(row?.moneda || 'VES').trim();
                const cobros = String(row?.cobros_label || row?.monto_cobros_label || row?.monto_cobros_ventas_label || toMoneyLabel(row?.cobros ?? row?.monto_cobros ?? row?.monto_cobros_ventas ?? 0));
                const cambios = String(row?.cambios_label || row?.monto_cambios_label || toMoneyLabel(row?.cambios ?? row?.monto_cambios ?? 0));
                const neto = String(row?.neto_label || row?.monto_neto_label || toMoneyLabel(row?.neto ?? row?.monto_neto ?? 0));
                return `<tr><td>${escapeHtml(label)}</td><td>${escapeHtml(moneda)}</td><td>${escapeHtml(cobros)}</td><td>${escapeHtml(cambios)}</td><td>${escapeHtml(neto)}</td></tr>`;
            }).join('');
            ui.detailMetodos.innerHTML = `
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Medio</th><th>Moneda</th><th>Cobros</th><th>Cambio</th><th>Neto</th></tr></thead>
                        <tbody>${body}</tbody>
                    </table>
                </div>
            `;
        };

        const renderArqueoSection = (record) => {
            const summary = record?.summary && typeof record.summary === 'object' ? record.summary : {};
            const rows = Array.isArray(summary?.arqueo) ? summary.arqueo : [];
            if (!ui.detailArqueo) return;
            if (rows.length === 0) {
                ui.detailArqueo.innerHTML = '<div class="text-muted">Sin filas de arqueo disponibles.</div>';
                return;
            }
            const body = rows.map((row) => {
                const name = String(row?.nombre || row?.label || 'Saldo').trim();
                const moneda = String(row?.moneda || 'VES').trim();
                const teorico = String(row?.monto_teorico_label || toMoneyLabel(row?.monto_teorico ?? 0));
                const declarado = String(row?.monto_cierre_declarado_label || row?.monto_cierre_declarado_default_label || toMoneyLabel(row?.monto_cierre_declarado ?? row?.monto_cierre_declarado_default ?? 0));
                const diff = Number.parseFloat(String(row?.diferencia_ves ?? 0));
                const diffClass = Number.isFinite(diff) && Math.abs(diff) > 0.009 ? 'text-danger fw-semibold' : '';
                const diffLabel = String(row?.diferencia_ves_label || toMoneyLabel(diff));
                return `<tr><td>${escapeHtml(name)}</td><td>${escapeHtml(moneda)}</td><td>${escapeHtml(teorico)}</td><td>${escapeHtml(declarado)}</td><td class="${diffClass}">${escapeHtml(diffLabel)}</td></tr>`;
            }).join('');
            ui.detailArqueo.innerHTML = `
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Medio</th><th>Moneda</th><th>Teorico</th><th>Declarado</th><th>Diferencia (VES)</th></tr></thead>
                        <tbody>${body}</tbody>
                    </table>
                </div>
            `;
        };

        const renderFacturasSection = (record) => {
            const summary = record?.summary && typeof record.summary === 'object' ? record.summary : {};
            const rows = Array.isArray(summary?.facturas) ? summary.facturas : [];
            if (!ui.detailFacturas) return;
            if (rows.length === 0) {
                ui.detailFacturas.innerHTML = '<div class="text-muted">Sin facturas emitidas en esta sesion.</div>';
                return;
            }
            const body = rows.map((row) => {
                const doc = String(row?.documento_numero || `#${row?.id || '-'}`).trim();
                const customer = String(row?.cliente || 'Cliente no disponible').trim();
                const dateLabel = String(row?.fecha_label || '-').trim();
                const cond = String(row?.condicion_cobro_label || row?.condicion_cobro || '-').trim();
                const condClass = cond.toLowerCase() === 'credito' ? 'is-credit' : 'is-cash';
                const total = String(row?.total_ves_label || toMoneyLabel(row?.total_ves ?? 0));
                return `<tr><td>${escapeHtml(doc)}</td><td>${escapeHtml(customer)}</td><td>${escapeHtml(dateLabel)}</td><td><span class="ventas-cierre-z-factura-chip ${condClass}">${escapeHtml(cond)}</span></td><td>${escapeHtml(total)}</td></tr>`;
            }).join('');
            ui.detailFacturas.innerHTML = `
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Factura</th><th>Cliente</th><th>Fecha</th><th>Condicion</th><th>Total VES</th></tr></thead>
                        <tbody>${body}</tbody>
                    </table>
                </div>
            `;
        };

        const activateDetailSection = (section) => {
            const target = String(section || 'general').trim();
            ui.detailTabs.forEach((button) => button.classList.toggle('is-active', String(button.dataset.section || '') === target));
            ui.detailSections.forEach((panel) => {
                panel.hidden = String(panel.dataset.section || '') !== target;
            });
        };

        const renderDetail = (record) => {
            if (ui.detailTitle) ui.detailTitle.textContent = `Detalle ${record?.z_codigo || 'cierre Z'}`;
            renderGeneralSection(record);
            renderMetodosSection(record);
            renderArqueoSection(record);
            renderFacturasSection(record);
            activateDetailSection('general');
        };

        const sessionShowUrl = (id) => replaceId(urls.showTemplate, id);
        const sessionReprintUrl = (id) => replaceId(urls.reprintTemplate, id);
        const sessionReportUrl = (id, format, download = false) => withQuery(replaceId(urls.reportTemplate, id), {
            format,
            download: download ? '1' : '',
        });

        const viewRow = async (sessionId) => {
            const payload = await requestJson(sessionShowUrl(sessionId));
            const data = payload?.data && typeof payload.data === 'object' ? payload.data : {};
            renderDetail(data);
            if (detailModal) detailModal.show();
        };

        const reprintRow = async (sessionId) => {
            const dialog = await confirmDialog({
                title: 'Reimprimir cierre Z',
                text: 'Se enviara el ticket a la impresora configurada en la caja actual. Deseas continuar?',
                confirmButtonText: 'Reimprimir',
                cancelButtonText: 'Cancelar',
            });
            if (!dialog?.isConfirmed) return;
            const payload = await requestPostJson(sessionReprintUrl(sessionId));
            const printing = payload?.data?.printing && typeof payload.data.printing === 'object'
                ? payload.data.printing
                : null;
            if (printing?.requires_client && printing?.url) {
                openBrowserPrintFrame(String(printing.url), `cash-close-reprint-${sessionId}`);
                notify('info', String(payload?.message || printing?.message || 'Se abrio la impresion local del cierre Z.'));
                return;
            }
            notify('success', String(payload?.message || 'Reimpresion enviada.'));
        };

        const openReport = (sessionId, format) => {
            const normalized = String(format || '').trim().toLowerCase();
            if (normalized === 'excel') {
                window.open(sessionReportUrl(sessionId, 'excel', true), '_blank', 'noopener');
                return;
            }
            window.open(sessionReportUrl(sessionId, 'pdf', false), '_blank', 'noopener');
        };

        const exportCsv = () => {
            window.open(withQuery(urls.exportCsv, getListParams(state.pagination.page)), '_blank', 'noopener');
        };

        const refreshDependentOptions = async () => {
            const branchId = String(state.filters.sucursal_id || '').trim();
            state.filters.equipo_id = '';
            state.filters.usuario_cierre_id = '';
            await loadOptions(branchId, true);
        };

        root.addEventListener('click', async (event) => {
            const button = event.target instanceof Element ? event.target.closest('[data-vcz-action]') : null;
            if (!(button instanceof HTMLElement)) return;
            const action = String(button.dataset.vczAction || '').trim();
            const sessionId = Number.parseInt(String(button.dataset.id || '0'), 10) || 0;
            if (sessionId <= 0) return;

            try {
                if (action === 'view') {
                    await viewRow(sessionId);
                    return;
                }
                if (action === 'reprint') {
                    await reprintRow(sessionId);
                    return;
                }
                if (action === 'pdf') {
                    openReport(sessionId, 'pdf');
                    return;
                }
                if (action === 'excel') {
                    openReport(sessionId, 'excel');
                }
            } catch (error) {
                notify('error', error instanceof Error ? error.message : 'No se pudo completar la accion.');
            }
        });

        ui.detailTabs.forEach((button) => {
            button.addEventListener('click', () => {
                activateDetailSection(button.dataset.section || 'general');
            });
        });

        if (ui.refresh instanceof HTMLButtonElement) {
            ui.refresh.addEventListener('click', () => loadList(1));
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
        if (ui.exportCsv instanceof HTMLButtonElement) {
            ui.exportCsv.addEventListener('click', () => exportCsv());
        }
        if (ui.sucursal instanceof HTMLSelectElement) {
            ui.sucursal.addEventListener('change', async () => {
                state.filters.sucursal_id = String(ui.sucursal.value || '').trim();
                await refreshDependentOptions();
                await loadList(1);
            });
        }
        if (ui.equipo instanceof HTMLSelectElement) {
            ui.equipo.addEventListener('change', () => {
                state.filters.equipo_id = String(ui.equipo.value || '').trim();
                loadList(1);
            });
        }
        if (ui.usuario instanceof HTMLSelectElement) {
            ui.usuario.addEventListener('change', () => {
                state.filters.usuario_cierre_id = String(ui.usuario.value || '').trim();
                loadList(1);
            });
        }
        if (ui.estado instanceof HTMLSelectElement) {
            ui.estado.addEventListener('change', () => {
                state.filters.estado = String(ui.estado.value || 'cerrada').trim() || 'cerrada';
                loadList(1);
            });
        }
        if (ui.desde instanceof HTMLInputElement) {
            ui.desde.addEventListener('change', () => {
                state.filters.fecha_desde = String(ui.desde.value || '').trim();
                loadList(1);
            });
        }
        if (ui.hasta instanceof HTMLInputElement) {
            ui.hasta.addEventListener('change', () => {
                state.filters.fecha_hasta = String(ui.hasta.value || '').trim();
                loadList(1);
            });
        }
        if (ui.search instanceof HTMLInputElement) {
            ui.search.addEventListener('input', () => {
                state.filters.q = String(ui.search.value || '').trim();
                if (state.searchTimer !== null) window.clearTimeout(state.searchTimer);
                state.searchTimer = window.setTimeout(() => loadList(1), 350);
            });
        }
        if (ui.pagination instanceof HTMLElement) {
            ui.pagination.addEventListener('click', (event) => {
                const button = event.target instanceof Element ? event.target.closest('[data-page]') : null;
                if (!(button instanceof HTMLElement) || state.loading) return;
                const page = Number.parseInt(String(button.dataset.page || '0'), 10) || 0;
                if (page <= 0 || page === state.pagination.page || page > state.pagination.last_page) return;
                loadList(page);
            });
        }

        const bootstrap = async () => {
            try {
                setLoading(true);
                await loadOptions('', false);
                syncFullscreenButton();
                await loadList(1);
                root.dataset.cierreZReady = '1';
            } catch (error) {
                root.dataset.cierreZReady = '0';
                renderEmpty('No se pudo inicializar el modulo de historial cierre Z.');
                notify('error', error instanceof Error ? error.message : 'No se pudo inicializar el modulo.');
            } finally {
                setLoading(false);
            }
        };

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

        bootstrap();
    }
}

};

initVentasCierreZModule(document);
window.addEventListener('bis:app-content-mounted', (event) => {
    const scope = event?.detail?.root instanceof HTMLElement ? event.detail.root : document;
    initVentasCierreZModule(scope);
});
