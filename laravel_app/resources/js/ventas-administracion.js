const root = document.getElementById('ventas-admin-app');

if (root && String(root.dataset.posAdminBooted || '0') !== '1') {
    root.dataset.posAdminBooted = '1';

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const canUsePos = String(root.dataset.canUsePos || '0') === '1';
    const isAdminPos = String(root.dataset.isAdminPos || '0') === '1';

    const ui = {
        tabs: Array.from(root.querySelectorAll('.js-va-tab')),
        panels: Array.from(root.querySelectorAll('.js-va-panel')),
        search: root.querySelector('.js-va-search'),
        searchCaption: root.querySelector('.js-va-search-caption'),
        refresh: root.querySelector('.js-va-refresh'),
        draftTableBody: root.querySelector('.js-va-drafts-table-body'),
        cartTableBody: root.querySelector('.js-va-carts-table-body'),
        creditTableBody: root.querySelector('.js-va-credits-table-body'),
        draftMobileList: root.querySelector('.js-va-drafts-mobile-list'),
        cartMobileList: root.querySelector('.js-va-carts-mobile-list'),
        creditMobileList: root.querySelector('.js-va-credits-mobile-list'),
        detailModalEl: document.getElementById('ventasAdminDetailModal'),
        detailTitle: document.querySelector('#ventasAdminDetailModal .js-va-detail-title'),
        detailBody: document.querySelector('#ventasAdminDetailModal .js-va-detail-body'),
    };
    const detailModal = (() => {
        if (!ui.detailModalEl) return null;
        const modalCtor = window.bootstrap?.Modal;
        if (typeof modalCtor !== 'function') return null;
        return new modalCtor(ui.detailModalEl);
    })();

    const state = {
        activeTab: String(root.dataset.defaultTab || 'borradores').trim().toLowerCase(),
        searches: { borradores: '', carritos: '', creditos: '' },
        rows: { borradores: [], carritos: [], creditos: [] },
        transferTargets: [],
        branchId: Number.parseInt(String(root.dataset.branchId || '0'), 10) || 0,
    };

    const normalizeUrl = (rawUrl) => {
        const value = String(rawUrl || '').trim();
        if (value === '') return '';
        try {
            return new URL(value, window.location.href).toString();
        } catch {
            return value;
        }
    };
    const urls = {
        draftList: normalizeUrl(root.dataset.draftListUrl),
        draftShowTemplate: normalizeUrl(root.dataset.draftShowUrlTemplate),
        draftTransferTemplate: normalizeUrl(root.dataset.draftTransferUrlTemplate),
        draftDeleteTemplate: normalizeUrl(root.dataset.draftDeleteUrlTemplate),
        cartList: normalizeUrl(root.dataset.webCartListUrl),
        cartShowTemplate: normalizeUrl(root.dataset.webCartShowUrlTemplate),
        cartDeleteTemplate: normalizeUrl(root.dataset.webCartDeleteUrlTemplate),
        cashStatus: normalizeUrl(root.dataset.cashStatusUrl),
        creditList: normalizeUrl(root.dataset.creditListUrl),
        creditShowTemplate: normalizeUrl(root.dataset.creditShowUrlTemplate),
        creditCancelTemplate: normalizeUrl(root.dataset.creditCancelUrlTemplate),
    };

    const escapeHtml = (value) => String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
    const money = (value, currency = '') => {
        const amount = Number.parseFloat(String(value ?? '0'));
        const safeAmount = Number.isFinite(amount) ? amount : 0;
        const label = safeAmount.toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const prefix = String(currency || '').trim();
        return prefix ? `${prefix} ${label}` : label;
    };
    const replaceId = (template, id) => String(template || '').replace('__id__', String(id || '0'));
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
        return Promise.resolve({ isConfirmed: window.confirm(String(options?.text || options?.title || 'Confirmar')) });
    };
    const queryUrl = (base, params = {}) => {
        const url = new URL(base, window.location.href);
        Object.entries(params).forEach(([key, value]) => {
            const text = String(value ?? '').trim();
            if (text !== '') url.searchParams.set(key, text);
        });
        return url.toString();
    };
    const currentBranchId = () => {
        const id = Number.parseInt(String(state.branchId || 0), 10);
        return Number.isFinite(id) && id > 0 ? id : 0;
    };
    const syncBranchIdFromPayload = (payload = null) => {
        const candidates = [
            payload?.meta?.sucursal_id,
            payload?.branch_id,
            payload?.data?.sucursal_id,
            payload?.data?.cierre?.sucursal_id,
        ];
        const found = candidates
            .map((value) => Number.parseInt(String(value || 0), 10))
            .find((value) => Number.isFinite(value) && value > 0);
        if (Number.isFinite(found) && found > 0) {
            state.branchId = found;
        }
    };
    const requestJson = async (url, method = 'GET', body = null) => {
        const controller = new AbortController();
        const timeoutMs = 15000;
        const timer = window.setTimeout(() => controller.abort(), timeoutMs);
        const headers = {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        };
        if (method !== 'GET') headers['X-CSRF-TOKEN'] = csrfToken;
        if (body !== null) headers['Content-Type'] = 'application/json';
        try {
            const response = await fetch(url, {
                method,
                headers,
                body: body !== null ? JSON.stringify(body) : undefined,
                signal: controller.signal,
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok || payload?.ok === false) {
                const error = new Error(String(payload?.message || 'No se pudo completar la operacion.'));
                error.payload = payload;
                throw error;
            }
            return payload;
        } catch (error) {
            if (error instanceof DOMException && error.name === 'AbortError') {
                throw new Error('Tiempo de espera agotado al consultar el servidor. Verifica la conexion e intenta de nuevo.');
            }
            throw error;
        } finally {
            window.clearTimeout(timer);
        }
    };

    const renderEmpty = (tab, message) => {
        const rowHtml = `<tr><td colspan="7" class="text-center text-muted py-4">${escapeHtml(message)}</td></tr>`;
        const cardHtml = `<div class="ventas-admin-empty">${escapeHtml(message)}</div>`;
        if (tab === 'borradores') {
            if (ui.draftTableBody) ui.draftTableBody.innerHTML = rowHtml;
            if (ui.draftMobileList) ui.draftMobileList.innerHTML = cardHtml;
        }
        if (tab === 'carritos') {
            if (ui.cartTableBody) ui.cartTableBody.innerHTML = rowHtml;
            if (ui.cartMobileList) ui.cartMobileList.innerHTML = cardHtml;
        }
        if (tab === 'creditos') {
            if (ui.creditTableBody) ui.creditTableBody.innerHTML = rowHtml;
            if (ui.creditMobileList) ui.creditMobileList.innerHTML = cardHtml;
        }
    };

    const renderDrafts = () => {
        const rows = Array.isArray(state.rows.borradores) ? state.rows.borradores : [];
        if (rows.length === 0) {
            renderEmpty('borradores', 'Sin borradores en esta sucursal.');
            return;
        }
        if (ui.draftTableBody) {
            ui.draftTableBody.innerHTML = rows.map((row) => `
                <tr>
                    <td><span class="master-code-chip">${escapeHtml(row.documento_numero || ('#' + row.id))}</span></td>
                    <td>${escapeHtml(row.cliente_label || 'Consumidor final')}</td>
                    <td>${escapeHtml(row.moneda || 'VES')} ${escapeHtml(row.total_label || '0,00')}</td>
                    <td>${escapeHtml(row.fecha_label || '-')}</td>
                    <td>${escapeHtml(row.equipo_label || 'Sin caja')}</td>
                    <td>${row.lock_vigente ? `<span class="ventas-admin-lock-chip">${escapeHtml(row.lock_equipo_label || 'Bloqueado')}</span>` : '<span class="text-muted">Libre</span>'}</td>
                    <td class="text-end">
                        <div class="ventas-admin-actions">
                            <button type="button" class="btn page-btn-soft btn-sm" data-va-action="draft-view" data-id="${row.id}"><i class="bi bi-eye me-1"></i>Ver</button>
                            <button type="button" class="btn page-btn-soft btn-sm" data-va-action="draft-transfer" data-id="${row.id}" ${row.can_transfer ? '' : 'disabled'}><i class="bi bi-arrow-left-right me-1"></i>Transferir</button>
                            <button type="button" class="btn btn-danger btn-sm" data-va-action="draft-delete" data-id="${row.id}" ${row.can_delete ? '' : 'disabled'}><i class="bi bi-trash3 me-1"></i>Eliminar</button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }
        if (ui.draftMobileList) {
            ui.draftMobileList.innerHTML = rows.map((row) => `
                <article class="ventas-admin-mobile-card">
                    <header class="ventas-admin-mobile-head"><strong>${escapeHtml(row.documento_numero || ('#' + row.id))}</strong><span>${escapeHtml(row.moneda || 'VES')} ${escapeHtml(row.total_label || '0,00')}</span></header>
                    <div class="ventas-admin-mobile-meta">${escapeHtml(row.cliente_label || 'Consumidor final')}</div>
                    <div class="ventas-admin-mobile-meta">${row.lock_vigente ? `Abierto en: ${escapeHtml(row.lock_equipo_label || 'Caja')}` : 'Estado: libre'}</div>
                    <footer class="ventas-admin-mobile-actions">
                        <button type="button" class="btn page-btn-soft btn-icon-only" data-va-action="draft-view" data-id="${row.id}" title="Ver"><i class="bi bi-eye"></i></button>
                        <button type="button" class="btn page-btn-soft btn-icon-only" data-va-action="draft-transfer" data-id="${row.id}" ${row.can_transfer ? '' : 'disabled'} title="Transferir"><i class="bi bi-arrow-left-right"></i></button>
                        <button type="button" class="btn btn-danger btn-icon-only" data-va-action="draft-delete" data-id="${row.id}" ${row.can_delete ? '' : 'disabled'} title="Eliminar"><i class="bi bi-trash3"></i></button>
                    </footer>
                </article>
            `).join('');
        }
    };

    const renderCarritos = () => {
        const rows = Array.isArray(state.rows.carritos) ? state.rows.carritos : [];
        if (rows.length === 0) {
            renderEmpty('carritos', 'Sin carritos web guardados.');
            return;
        }
        if (ui.cartTableBody) {
            ui.cartTableBody.innerHTML = rows.map((row) => `
                <tr>
                    <td>${escapeHtml(row.cliente_documento || '')}${row.cliente_documento ? ' | ' : ''}${escapeHtml(row.cliente_nombre || 'Cliente web')}</td>
                    <td>${Number.parseInt(String(row.items_total || 0), 10) || 0}</td>
                    <td>${escapeHtml(row.monto_total_label || '0,00')}</td>
                    <td>${escapeHtml(row.estado_label || row.estado || '-')}</td>
                    <td>${row.lock_vigente ? `<span class="ventas-admin-lock-chip">${escapeHtml(row.lock_equipo_label || 'En caja')}</span>` : '<span class="text-muted">Libre</span>'}</td>
                    <td>${escapeHtml(row.updated_at_label || '-')}</td>
                    <td class="text-end"><div class="ventas-admin-actions">
                        <button type="button" class="btn page-btn-soft btn-sm" data-va-action="cart-view" data-id="${row.id}"><i class="bi bi-eye me-1"></i>Ver</button>
                        <button type="button" class="btn btn-danger btn-sm" data-va-action="cart-delete" data-id="${row.id}"><i class="bi bi-trash3 me-1"></i>Eliminar</button>
                    </div></td>
                </tr>
            `).join('');
        }
        if (ui.cartMobileList) {
            ui.cartMobileList.innerHTML = rows.map((row) => `
                <article class="ventas-admin-mobile-card">
                    <header class="ventas-admin-mobile-head"><strong>${escapeHtml(row.cliente_nombre || 'Cliente web')}</strong><span>${escapeHtml(row.monto_total_label || '0,00')}</span></header>
                    <div class="ventas-admin-mobile-meta">${escapeHtml(row.estado_label || row.estado || '-')} | Items: ${Number.parseInt(String(row.items_total || 0), 10) || 0}</div>
                    <div class="ventas-admin-mobile-meta">${row.lock_vigente ? `Abierto en: ${escapeHtml(row.lock_equipo_label || 'Caja')}` : 'Estado: libre'}</div>
                    <footer class="ventas-admin-mobile-actions">
                        <button type="button" class="btn page-btn-soft btn-icon-only" data-va-action="cart-view" data-id="${row.id}" title="Ver"><i class="bi bi-eye"></i></button>
                        <button type="button" class="btn btn-danger btn-icon-only" data-va-action="cart-delete" data-id="${row.id}" title="Eliminar"><i class="bi bi-trash3"></i></button>
                    </footer>
                </article>
            `).join('');
        }
    };

    const renderCreditos = () => {
        const rows = Array.isArray(state.rows.creditos) ? state.rows.creditos : [];
        if (rows.length === 0) {
            renderEmpty('creditos', 'Sin cuentas a credito en esta sucursal.');
            return;
        }
        const creditState = (row) => String(row?.estado || '').trim().toLowerCase();
        const creditStateClass = (row) => {
            const stateValue = creditState(row);
            if (stateValue === 'pagado') return 'is-paid';
            if (stateValue === 'anulada' || stateValue === 'cancelada') return 'is-canceled';
            return 'is-open';
        };
        const creditCancelledLabel = (row) => {
            const stateValue = creditState(row);
            return stateValue === 'anulada' || stateValue === 'cancelada' ? 'Si' : 'No';
        };
        if (ui.creditTableBody) {
            ui.creditTableBody.innerHTML = rows.map((row) => `
                <tr class="ventas-admin-credit-row ${creditStateClass(row)}">
                    <td><span class="master-code-chip">${escapeHtml(row.documento_numero || ('#' + row.id))}</span></td>
                    <td>${escapeHtml(row.cliente_label || 'Cliente')}</td>
                    <td>
                        <span class="ventas-admin-credit-state ${creditStateClass(row)}">${escapeHtml(row.estado_label || row.estado || '-')}</span>
                        <small class="ventas-admin-credit-flag">Cancelado: ${escapeHtml(creditCancelledLabel(row))}</small>
                    </td>
                    <td>${escapeHtml(row.total_usd_label || '0,00')}</td>
                    <td>${escapeHtml(row.saldo_usd_label || '0,00')}</td>
                    <td>${row.lock_vigente ? `<span class="ventas-admin-lock-chip">${escapeHtml(row.lock_equipo_label || 'En caja')}</span>` : '<span class="text-muted">Libre</span>'}</td>
                    <td class="text-end"><div class="ventas-admin-actions">
                        <button type="button" class="btn page-btn-soft btn-sm" data-va-action="credit-view" data-id="${row.id}"><i class="bi bi-eye me-1"></i>Ver</button>
                        <button type="button" class="btn btn-warning btn-sm" data-va-action="credit-cancel" data-id="${row.id}" ${row.can_cancel === false ? 'disabled' : ''} title="${escapeHtml(row.can_cancel === false ? (row.cancel_block_reason || 'No anulable') : 'Anular cuenta a credito')}"><i class="bi bi-x-octagon me-1"></i>Anular</button>
                    </div></td>
                </tr>
            `).join('');
        }
        if (ui.creditMobileList) {
            ui.creditMobileList.innerHTML = rows.map((row) => `
                <article class="ventas-admin-mobile-card ${creditStateClass(row)}">
                    <header class="ventas-admin-mobile-head"><strong>${escapeHtml(row.documento_numero || ('#' + row.id))}</strong><span>${escapeHtml(row.saldo_usd_label || '0,00')} USD</span></header>
                    <div class="ventas-admin-mobile-meta">${escapeHtml(row.cliente_label || 'Cliente')}</div>
                    <div class="ventas-admin-mobile-meta">
                        <span class="ventas-admin-credit-state ${creditStateClass(row)}">${escapeHtml(row.estado_label || row.estado || '-')}</span>
                        <span class="ventas-admin-credit-flag">Cancelado: ${escapeHtml(creditCancelledLabel(row))}</span>
                    </div>
                    <div class="ventas-admin-mobile-meta">${row.lock_vigente ? `Abierto en: ${escapeHtml(row.lock_equipo_label || 'Caja')}` : 'Estado: libre'}</div>
                    <footer class="ventas-admin-mobile-actions">
                        <button type="button" class="btn page-btn-soft btn-icon-only" data-va-action="credit-view" data-id="${row.id}" title="Ver"><i class="bi bi-eye"></i></button>
                        <button type="button" class="btn btn-warning btn-icon-only" data-va-action="credit-cancel" data-id="${row.id}" ${row.can_cancel === false ? 'disabled' : ''} title="${escapeHtml(row.can_cancel === false ? (row.cancel_block_reason || 'No anulable') : 'Anular')}"><i class="bi bi-x-octagon"></i></button>
                    </footer>
                </article>
            `).join('');
        }
    };

    const renderCurrentTab = () => {
        if (state.activeTab === 'borradores') renderDrafts();
        if (state.activeTab === 'carritos') renderCarritos();
        if (state.activeTab === 'creditos') renderCreditos();
    };

    const renderDetailRows = (rows) => rows
        .map(({ label, value }) => `
            <div class="ventas-admin-detail-row">
                <span>${escapeHtml(label || '-')}</span>
                <strong>${escapeHtml(value ?? '-')}</strong>
            </div>
        `).join('');

    const renderDraftDetail = (data) => {
        const rows = data && typeof data === 'object' ? data : {};
        const items = Array.isArray(rows.items) ? rows.items : [];
        const itemsHtml = items.length > 0
            ? `
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Descripcion</th>
                                <th class="text-end">Cant.</th>
                                <th class="text-end">P. Unit.</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${items.map((item) => `
                                <tr>
                                    <td>${escapeHtml(item.descripcion || 'Item')}</td>
                                    <td class="text-end">${escapeHtml(item.cantidad_label || item.cantidad || '0')}</td>
                                    <td class="text-end">${money(item.precio_unitario ?? 0, rows.moneda || 'VES')}</td>
                                    <td class="text-end fw-semibold">${money(item.total ?? 0, rows.moneda || 'VES')}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            `
            : '<div class="text-muted small">Sin items.</div>';

        return `
            <div class="ventas-admin-detail-grid">
                <section class="ventas-admin-detail-block">
                    <h6>Cabecera</h6>
                    ${renderDetailRows([
                        { label: 'Documento', value: rows.documento_numero || '-' },
                        { label: 'Fecha', value: rows.fecha_label || '-' },
                        { label: 'Cliente', value: rows.cliente_label || 'Consumidor final' },
                        { label: 'Caja', value: rows.equipo_label || 'Sin caja' },
                        { label: 'Estado', value: rows.estado || 'borrador' },
                    ])}
                </section>
                <section class="ventas-admin-detail-block">
                    <h6>Totales</h6>
                    ${renderDetailRows([
                        { label: 'Subtotal', value: money(rows.subtotal ?? 0, rows.moneda || 'VES') },
                        { label: 'IVA', value: money(rows.iva ?? 0, rows.moneda || 'VES') },
                        { label: 'IGTF', value: money(rows.igtf ?? 0, rows.moneda || 'VES') },
                        { label: 'Total', value: money(rows.total ?? 0, rows.moneda || 'VES') },
                    ])}
                </section>
                <section class="ventas-admin-detail-block ventas-admin-detail-block-wide">
                    <h6>Items</h6>
                    ${itemsHtml}
                </section>
            </div>
        `;
    };

    const renderCartDetail = (data) => {
        const rows = data && typeof data === 'object' ? data : {};
        const items = Array.isArray(rows.items) ? rows.items : [];
        const itemsHtml = items.length > 0
            ? `
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Descripcion</th>
                                <th class="text-end">Cant.</th>
                                <th class="text-end">P. Unit.</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${items.map((item) => `
                                <tr>
                                    <td>${escapeHtml(item.descripcion || 'Producto')}</td>
                                    <td class="text-end">${escapeHtml(item.cantidad || '0')}</td>
                                    <td class="text-end">${money(item.precio_unitario ?? 0, 'VES')}</td>
                                    <td class="text-end fw-semibold">${money(item.total ?? 0, 'VES')}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            `
            : '<div class="text-muted small">Sin items.</div>';

        return `
            <div class="ventas-admin-detail-grid">
                <section class="ventas-admin-detail-block">
                    <h6>Cabecera</h6>
                    ${renderDetailRows([
                        { label: 'Cliente', value: rows.cliente_nombre || 'Cliente web' },
                        { label: 'Documento', value: rows.cliente_documento || '-' },
                        { label: 'Estado', value: rows.estado_label || rows.estado || '-' },
                        { label: 'Expira', value: rows.expires_at_label || '-' },
                        { label: 'Bloqueo caja', value: rows.lock_vigente ? (rows.lock_equipo_label || 'En caja') : 'Libre' },
                    ])}
                </section>
                <section class="ventas-admin-detail-block">
                    <h6>Totales</h6>
                    ${renderDetailRows([
                        { label: 'Items', value: String(Number.parseInt(String(rows.items_total || 0), 10) || 0) },
                        { label: 'Total', value: money(rows.total ?? 0, 'VES') },
                        { label: 'Actualizado', value: rows.updated_at_label || '-' },
                    ])}
                </section>
                <section class="ventas-admin-detail-block ventas-admin-detail-block-wide">
                    <h6>Items</h6>
                    ${itemsHtml}
                </section>
            </div>
        `;
    };

    const renderCreditDetail = (data) => {
        const rows = data && typeof data === 'object' ? data : {};
        const abonos = Array.isArray(rows.abonos) ? rows.abonos : [];
        const abonosHtml = abonos.length > 0
            ? `
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Metodo</th>
                                <th class="text-end">Monto</th>
                                <th class="text-end">Equiv. USD</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${abonos.map((abono) => `
                                <tr>
                                    <td>${escapeHtml(abono.fecha_label || '-')}</td>
                                    <td>${escapeHtml(abono.metodo || '-')}</td>
                                    <td class="text-end">${money(abono.monto ?? 0, abono.moneda || 'VES')}</td>
                                    <td class="text-end fw-semibold">${money(abono.monto_usd_equivalente ?? 0, 'USD')}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            `
            : '<div class="text-muted small">Sin abonos registrados.</div>';

        return `
            <div class="ventas-admin-detail-grid">
                <section class="ventas-admin-detail-block">
                    <h6>Cuenta credito</h6>
                    ${renderDetailRows([
                        { label: 'Factura', value: rows.documento_numero || '-' },
                        { label: 'Cliente', value: rows.cliente_label || '-' },
                        { label: 'Estado', value: rows.estado_label || rows.estado || '-' },
                        { label: 'Emitida', value: rows.emitida_en_label || rows.fecha_label || '-' },
                        { label: 'Bloqueo caja', value: rows.lock_vigente ? (rows.lock_equipo_label || 'En caja') : 'Libre' },
                    ])}
                </section>
                <section class="ventas-admin-detail-block">
                    <h6>Resumen</h6>
                    ${renderDetailRows([
                        { label: 'Total USD', value: money(rows.total_usd ?? 0, 'USD') },
                        { label: 'Abonado USD', value: money(rows.abonado_usd ?? 0, 'USD') },
                        { label: 'Saldo USD', value: money(rows.saldo_usd ?? 0, 'USD') },
                        { label: 'Saldo VES (hoy)', value: rows.saldo_ves_hoy !== null && rows.saldo_ves_hoy !== undefined ? money(rows.saldo_ves_hoy, 'VES') : '-' },
                        { label: 'Tasa hoy', value: rows.tasa_hoy_usd_ves_label || '-' },
                    ])}
                </section>
                <section class="ventas-admin-detail-block ventas-admin-detail-block-wide">
                    <h6>Abonos</h6>
                    ${abonosHtml}
                </section>
            </div>
        `;
    };

    const openDetail = (title, html) => {
        if (ui.detailTitle) ui.detailTitle.textContent = title;
        if (ui.detailBody) ui.detailBody.innerHTML = html;
        detailModal?.show();
    };

    const sensitiveConfirm = async (title, text, confirmText) => {
        if (isAdminPos) {
            const result = await confirmDialog({ icon: 'warning', title, text, showCancelButton: true, confirmButtonText: confirmText, cancelButtonText: 'Cancelar' });
            return { confirmed: Boolean(result?.isConfirmed), password: '' };
        }
        const result = await confirmDialog({
            icon: 'warning',
            title,
            html: `<p class="mb-2">${escapeHtml(text)}</p><label class="form-label" for="va_admin_password">Clave admin</label><input id="va_admin_password" type="password" class="form-control" maxlength="120">`,
            showCancelButton: true,
            confirmButtonText: confirmText,
            cancelButtonText: 'Cancelar',
            preConfirm: () => {
                const input = document.getElementById('va_admin_password');
                const value = input instanceof HTMLInputElement ? String(input.value || '').trim() : '';
                if (value.length < 6) {
                    window.Swal?.showValidationMessage('Debes ingresar una clave admin valida.');
                    return null;
                }
                return { password: value };
            },
        });
        if (!result?.isConfirmed) return { confirmed: false, password: '' };
        return { confirmed: true, password: String(result?.value?.password || '').trim() };
    };

    const loadDrafts = async () => {
        renderEmpty('borradores', 'Cargando borradores...');
        const payload = await requestJson(queryUrl(urls.draftList, { q: state.searches.borradores, sucursal_id: currentBranchId() > 0 ? currentBranchId() : '' }));
        syncBranchIdFromPayload(payload);
        state.rows.borradores = Array.isArray(payload?.rows) ? payload.rows : [];
        state.transferTargets = Array.isArray(payload?.meta?.transfer_targets) ? payload.meta.transfer_targets : [];
        if (state.rows.borradores.length === 0 && String(payload?.message || '').trim() !== '') {
            renderEmpty('borradores', String(payload.message));
            return;
        }
        renderDrafts();
    };

    const loadCarritos = async () => {
        renderEmpty('carritos', 'Cargando carritos...');
        const payload = await requestJson(queryUrl(urls.cartList, { q: state.searches.carritos, sucursal_id: currentBranchId() > 0 ? currentBranchId() : '' }));
        syncBranchIdFromPayload(payload);
        state.rows.carritos = Array.isArray(payload?.rows) ? payload.rows : [];
        if (state.rows.carritos.length === 0 && String(payload?.message || '').trim() !== '') {
            renderEmpty('carritos', String(payload.message));
            return;
        }
        renderCarritos();
    };

    const loadCreditos = async () => {
        renderEmpty('creditos', 'Cargando creditos...');
        if (currentBranchId() <= 0) {
            renderEmpty('creditos', 'No se pudo resolver la sucursal de la caja actual.');
            return;
        }
        const payload = await requestJson(queryUrl(urls.creditList, { sucursal_id: currentBranchId(), q: state.searches.creditos, estado: 'todos' }));
        syncBranchIdFromPayload(payload);
        state.rows.creditos = Array.isArray(payload?.rows) ? payload.rows : [];
        renderCreditos();
    };

    const loadTab = async (tab) => {
        try {
            if (tab === 'borradores') await loadDrafts();
            if (tab === 'carritos') await loadCarritos();
            if (tab === 'creditos') await loadCreditos();
        } catch (error) {
            notify('error', error?.message || 'No se pudo cargar la informacion.');
            renderEmpty(tab, 'Error cargando informacion.');
        }
    };

    if (!['borradores', 'carritos', 'creditos'].includes(state.activeTab)) state.activeTab = 'borradores';

    const setTab = (tab) => {
        if (!['borradores', 'carritos', 'creditos'].includes(tab)) return;
        state.activeTab = tab;
        ui.tabs.forEach((btn) => btn.classList.toggle('is-active', String(btn.dataset.tab || '') === tab));
        ui.panels.forEach((panel) => { panel.hidden = String(panel.dataset.panel || '') !== tab; });
        if (ui.search instanceof HTMLInputElement) ui.search.value = state.searches[tab] || '';
        if (ui.searchCaption) {
            ui.searchCaption.textContent = tab === 'borradores'
                ? 'Busca por documento, cliente o caja.'
                : (tab === 'carritos'
                    ? 'Busca por cliente, documento o token del carrito.'
                    : 'Busca por factura o cliente.');
        }
        renderCurrentTab();
        void loadTab(tab);
    };

    let searchTimer = null;
    const onSearchInput = () => {
        if (!(ui.search instanceof HTMLInputElement)) return;
        state.searches[state.activeTab] = String(ui.search.value || '').trim();
        if (searchTimer) window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(() => void loadTab(state.activeTab), 280);
    };

    const onActionClick = async (event) => {
        const button = event.target instanceof Element ? event.target.closest('[data-va-action]') : null;
        if (!(button instanceof HTMLButtonElement) || !root.contains(button)) return;
        const action = String(button.dataset.vaAction || '').trim();
        const id = Number.parseInt(String(button.dataset.id || '0'), 10);
        if (!Number.isFinite(id) || id <= 0) return;

        try {
            if (action === 'draft-view') {
                const payload = await requestJson(replaceId(urls.draftShowTemplate, id));
                openDetail('Detalle de borrador', renderDraftDetail(payload?.data || {}));
            } else if (action === 'cart-view') {
                const payload = await requestJson(replaceId(urls.cartShowTemplate, id));
                openDetail('Detalle de carrito web', renderCartDetail(payload?.data?.cart || {}));
            } else if (action === 'credit-view') {
                const payload = await requestJson(queryUrl(replaceId(urls.creditShowTemplate, id), { sucursal_id: currentBranchId() > 0 ? currentBranchId() : '' }));
                openDetail('Detalle de cuenta a credito', renderCreditDetail(payload?.data || {}));
            } else if (action === 'draft-delete') {
                const auth = await sensitiveConfirm('Eliminar borrador', 'Esta accion eliminara el borrador y liberara sus reservas.', 'Eliminar');
                if (!auth.confirmed) return;
                await requestJson(replaceId(urls.draftDeleteTemplate, id), 'POST', auth.password ? { admin_password: auth.password } : {});
                notify('success', 'Borrador eliminado correctamente.');
                await loadDrafts();
            } else if (action === 'cart-delete') {
                const auth = await sensitiveConfirm('Eliminar carrito web', 'Solo se puede eliminar si no esta cargado en caja.', 'Eliminar');
                if (!auth.confirmed) return;
                await requestJson(replaceId(urls.cartDeleteTemplate, id), 'POST', auth.password ? { admin_password: auth.password } : {});
                notify('success', 'Carrito web eliminado correctamente.');
                await loadCarritos();
            } else if (action === 'credit-cancel') {
                const selectedCredit = (Array.isArray(state.rows.creditos) ? state.rows.creditos : [])
                    .find((row) => Number.parseInt(String(row?.id || 0), 10) === id);
                if (selectedCredit && selectedCredit.can_cancel === false) {
                    notify('warning', String(selectedCredit.cancel_block_reason || 'Esta cuenta no se puede anular en su estado actual.'));
                    return;
                }
                const auth = await sensitiveConfirm('Anular cuenta a credito', 'Solo se permite anular cuentas sin abonos registrados.', 'Anular');
                if (!auth.confirmed) return;
                await requestJson(replaceId(urls.creditCancelTemplate, id), 'POST', auth.password ? { admin_password: auth.password } : {});
                notify('success', 'Cuenta a credito anulada correctamente.');
                await loadCreditos();
            } else if (action === 'draft-transfer') {
                const options = (Array.isArray(state.transferTargets) ? state.transferTargets : []).filter((row) => Number.parseInt(String(row?.id || 0), 10) > 0);
                if (options.length === 0) {
                    notify('warning', 'No hay cajas destino disponibles.');
                    return;
                }
                const optionsHtml = options.map((row) => `<option value="${Number.parseInt(String(row.id || 0), 10)}">${escapeHtml(row.label || ('Equipo #' + row.id))}</option>`).join('');
                const result = await confirmDialog({
                    icon: 'question',
                    title: 'Transferir borrador',
                    html: `
                        <label class="form-label" for="va_transfer_target">Caja destino</label>
                        <select id="va_transfer_target" class="form-select mb-2">${optionsHtml}</select>
                        ${isAdminPos ? '' : '<label class="form-label" for="va_transfer_password">Clave admin</label><input id="va_transfer_password" type="password" class="form-control" maxlength="120">'}
                    `,
                    showCancelButton: true,
                    confirmButtonText: 'Transferir',
                    cancelButtonText: 'Cancelar',
                    preConfirm: () => {
                        const targetNode = document.getElementById('va_transfer_target');
                        const targetId = targetNode instanceof HTMLSelectElement ? Number.parseInt(String(targetNode.value || '0'), 10) : 0;
                        if (!Number.isFinite(targetId) || targetId <= 0) {
                            window.Swal?.showValidationMessage('Debes seleccionar una caja destino.');
                            return null;
                        }
                        if (isAdminPos) return { destino_equipo_id: targetId };
                        const passNode = document.getElementById('va_transfer_password');
                        const pass = passNode instanceof HTMLInputElement ? String(passNode.value || '').trim() : '';
                        if (pass.length < 6) {
                            window.Swal?.showValidationMessage('Debes ingresar una clave admin valida.');
                            return null;
                        }
                        return { destino_equipo_id: targetId, admin_password: pass };
                    },
                });
                if (!result?.isConfirmed) return;
                await requestJson(replaceId(urls.draftTransferTemplate, id), 'POST', result.value || {});
                notify('success', 'Borrador transferido correctamente.');
                await loadDrafts();
            }
        } catch (error) {
                notify('error', error?.message || 'No se pudo completar la accion.');
        }
    };

    const resolveBranchFromCashState = async () => {
        if (currentBranchId() > 0 || !urls.cashStatus) return;
        try {
            const payload = await requestJson(urls.cashStatus);
            syncBranchIdFromPayload(payload);
        } catch {
            // sin bloqueo, se manejara al cargar pestañas
        }
    };

    if (canUsePos) {
        root.dataset.posAdminReady = '1';
        ui.tabs.forEach((button) => {
            if (!(button instanceof HTMLButtonElement)) return;
            button.addEventListener('click', () => setTab(String(button.dataset.tab || '')));
        });
        if (ui.search instanceof HTMLInputElement) ui.search.addEventListener('input', onSearchInput);
        if (ui.refresh instanceof HTMLButtonElement) ui.refresh.addEventListener('click', () => void loadTab(state.activeTab));
        root.addEventListener('click', (event) => { void onActionClick(event); });
        void (async () => {
            const initialBranchId = currentBranchId();
            setTab(state.activeTab);
            await resolveBranchFromCashState();
            if (currentBranchId() > 0 && currentBranchId() !== initialBranchId) {
                await loadTab(state.activeTab);
            }
        })();
    }
}
