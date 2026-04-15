const initVentasAdministracionModule = (scope = document) => {
    const root = scope.querySelector('#ventas-admin-app');

    if (root && String(root.dataset.posAdminBooted || '0') !== '1') {
    root.dataset.posAdminBooted = '1';

    const frameShellFullscreenMessageType = 'bis:frame-shell-fullscreen';
    const frameShellFullscreenStateType = 'bis:frame-shell-fullscreen-state';
    const localFullscreenClass = 'ventas-admin-local-fullscreen-open';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const canUsePos = String(root.dataset.canUsePos || '0') === '1';
    const isAdminPos = String(root.dataset.isAdminPos || '0') === '1';
    const isEmbedded = root.dataset.isEmbed === '1' && window.parent !== window;

    const ui = {
        tabs: Array.from(root.querySelectorAll('.js-va-tab')),
        panels: Array.from(root.querySelectorAll('.js-va-panel')),
        search: root.querySelector('.js-va-search'),
        searchCaption: root.querySelector('.js-va-search-caption'),
        refresh: root.querySelector('.js-va-refresh'),
        fullscreen: root.querySelector('.js-va-fullscreen'),
        draftTableBody: root.querySelector('.js-va-drafts-table-body'),
        cartTableBody: root.querySelector('.js-va-carts-table-body'),
        creditTableBody: root.querySelector('.js-va-credits-table-body'),
        draftMobileList: root.querySelector('.js-va-drafts-mobile-list'),
        cartMobileList: root.querySelector('.js-va-carts-mobile-list'),
        creditMobileList: root.querySelector('.js-va-credits-mobile-list'),
        pagination: root.querySelector('.js-va-pagination'),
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
        pages: { borradores: 1, carritos: 1, creditos: 1 },
        perPage: 15,
        transferTargets: [],
        branchId: Number.parseInt(String(root.dataset.branchId || '0'), 10) || 0,
        equipoId: Number.parseInt(String(root.dataset.equipoId || '0'), 10) || 0,
        usdRateVes: Number.parseFloat(String(root.dataset.usdRate || '0')),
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
        cartDeliveryOptionsTemplate: normalizeUrl(root.dataset.webCartDeliveryOptionsUrlTemplate),
        cartDeliveryAssignTemplate: normalizeUrl(root.dataset.webCartDeliveryAssignUrlTemplate),
        cartDeleteTemplate: normalizeUrl(root.dataset.webCartDeleteUrlTemplate),
        cashStatus: normalizeUrl(root.dataset.cashStatusUrl),
        creditList: normalizeUrl(root.dataset.creditListUrl),
        creditShowTemplate: normalizeUrl(root.dataset.creditShowUrlTemplate),
        creditCancelTemplate: normalizeUrl(root.dataset.creditCancelUrlTemplate),
        creditDeleteTemplate: normalizeUrl(root.dataset.creditDeleteUrlTemplate),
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
    const parseNumber = (value) => {
        const amount = Number.parseFloat(String(value ?? ''));
        return Number.isFinite(amount) ? amount : null;
    };
    const firstNumber = (...values) => {
        for (const value of values) {
            const parsed = parseNumber(value);
            if (parsed !== null) return parsed;
        }

        return null;
    };
    const amountsDiffer = (left, right) => {
        const amountLeft = parseNumber(left);
        const amountRight = parseNumber(right);
        if (amountLeft === null || amountRight === null) return false;

        return Math.abs(amountLeft - amountRight) >= 0.01;
    };
    const normalizeCurrency = (value) => {
        const currency = String(value || '').trim().toUpperCase();
        if (currency === '' || currency === 'VEF') {
            return 'VES';
        }

        return currency;
    };
    const resolveUsdRate = () => {
        const rate = Number.parseFloat(String(state.usdRateVes ?? '0'));
        return Number.isFinite(rate) && rate > 0 ? rate : null;
    };
    const updateUsdRate = (value) => {
        const rate = parseNumber(value);
        if (rate !== null && rate > 0) {
            state.usdRateVes = rate;
        }
    };
    const convertAmount = (amount, fromCurrency, toCurrency) => {
        const sourceAmount = parseNumber(amount);
        if (sourceAmount === null) return null;

        const from = normalizeCurrency(fromCurrency);
        const to = normalizeCurrency(toCurrency);
        if (from === to) return sourceAmount;

        const usdRate = resolveUsdRate();
        if (usdRate === null) return null;

        if (from === 'VES' && to === 'USD') {
            return Math.round((sourceAmount / usdRate) * 100) / 100;
        }
        if (from === 'USD' && to === 'VES') {
            return Math.round(sourceAmount * usdRate * 100) / 100;
        }

        return null;
    };
    const buildMoneyToggleMarkup = ({
        amount,
        currency,
        alternateAmount = null,
        alternateCurrency = '',
        primaryLabel = '',
        alternateLabel = '',
        className = '',
    }) => {
        const primaryCurrency = normalizeCurrency(currency);
        const primaryAmount = parseNumber(amount);
        const primaryText = String(primaryLabel || money(primaryAmount ?? 0, primaryCurrency));

        let secondaryCurrency = normalizeCurrency(alternateCurrency);
        let secondaryAmount = parseNumber(alternateAmount);
        if (secondaryAmount === null) {
            secondaryCurrency = primaryCurrency === 'USD' ? 'VES' : 'USD';
            secondaryAmount = convertAmount(primaryAmount, primaryCurrency, secondaryCurrency);
        }

        if (secondaryAmount === null || secondaryCurrency === primaryCurrency) {
            return `<span class="${escapeHtml(className)}">${escapeHtml(primaryText)}</span>`;
        }

        const secondaryText = String(alternateLabel || money(secondaryAmount, secondaryCurrency));
        const hint = secondaryCurrency === 'USD'
            ? 'Mostrar equivalente en dolares'
            : 'Mostrar equivalente en bolivares';
        const buttonClass = ['btn', 'btn-link', 'ventas-admin-money-toggle', className]
            .filter((value) => String(value || '').trim() !== '')
            .join(' ');

        return `
            <button
                type="button"
                class="${escapeHtml(buttonClass)}"
                data-money-toggle="1"
                data-primary-label="${escapeHtml(primaryText)}"
                data-alt-label="${escapeHtml(secondaryText)}"
                title="${escapeHtml(hint)}"
                aria-label="${escapeHtml(hint)}"
            >${escapeHtml(primaryText)}</button>
        `.trim();
    };
    const buildActionButtonMarkup = ({
        action,
        id,
        title,
        icon,
        tone,
        disabled = false,
    }) => `
        <button
            type="button"
            class="btn btn-icon-only ventas-admin-action-btn ventas-admin-action-btn-${escapeHtml(tone)}"
            data-va-action="${escapeHtml(action)}"
            data-id="${Number.parseInt(String(id || '0'), 10) || 0}"
            title="${escapeHtml(title)}"
            aria-label="${escapeHtml(title)}"
            ${disabled ? 'disabled' : ''}
        >
            <i class="bi ${escapeHtml(icon)}" aria-hidden="true"></i>
        </button>
    `.trim();
    const normalizeWhatsappPhone = (phone) => {
        const raw = String(phone || '').trim();
        if (raw === '') return '';
        let digits = raw.replace(/\D+/g, '');
        if (digits.startsWith('00')) digits = digits.slice(2);
        if (digits.length === 11 && digits.startsWith('0')) digits = `58${digits.slice(1)}`;
        if (digits.length === 10 && digits.startsWith('4')) digits = `58${digits}`;
        return digits.length >= 8 ? digits : '';
    };
    const buildWhatsappUrl = (phone, message = '') => {
        const normalized = normalizeWhatsappPhone(phone);
        if (normalized === '') return '';
        const text = String(message || '').trim();
        return text !== ''
            ? `https://wa.me/${normalized}?text=${encodeURIComponent(text)}`
            : `https://wa.me/${normalized}`;
    };
    const buildWhatsappLinkMarkup = (phone, message = '') => {
        const label = String(phone || '').trim();
        const url = buildWhatsappUrl(label, message);
        if (url === '') return '<span class="text-muted">Sin telefono</span>';

        return `
            <a
                class="ventas-admin-whatsapp-link"
                href="${escapeHtml(url)}"
                target="_blank"
                rel="noopener noreferrer"
                title="Abrir WhatsApp del cliente"
            >
                <i class="bi bi-whatsapp" aria-hidden="true"></i>
                <span>${escapeHtml(label)}</span>
            </a>
        `.trim();
    };
    const buildDetailRevealButtonMarkup = ({ target, title, hideTitle = '', icon, tone, disabled = false }) => `
        <button
            type="button"
            class="btn btn-icon-only ventas-admin-action-btn ventas-admin-action-btn-${escapeHtml(tone)} ventas-admin-detail-icon-btn"
            data-va-detail-reveal="${escapeHtml(target)}"
            data-va-detail-title-show="${escapeHtml(title)}"
            data-va-detail-title-hide="${escapeHtml(hideTitle || title)}"
            title="${escapeHtml(title)}"
            aria-label="${escapeHtml(title)}"
            aria-expanded="false"
            ${disabled ? 'disabled' : ''}
        >
            <i class="bi ${escapeHtml(icon)}" aria-hidden="true"></i>
        </button>
    `.trim();
    const buildCreditWhatsappMessage = (credit = {}) => {
        const customerName = String(credit.cliente_nombre || credit.cliente_label || '').split('|').pop().trim() || 'cliente';
        const documentNumber = String(credit.documento_numero || '').trim();
        const saldoUsd = parseNumber(credit.saldo_usd) ?? 0;
        const saldoVes = parseNumber(credit.saldo_ves_hoy);
        const rateLabel = String(credit.tasa_hoy_usd_ves_label || '').trim();

        if (saldoUsd > 0.009) {
            const lines = [
                `Hola ${customerName} 👋`,
                '',
                'Te saludamos de *BIS SYSTEM*. Queríamos recordarte de forma amable que tienes un saldo pendiente en tu cuenta a crédito.',
                documentNumber !== '' ? `*Factura:* ${documentNumber}` : null,
                `*Saldo pendiente:* ${money(saldoUsd, 'USD')}`,
                saldoVes !== null ? `*Equivalente hoy:* ${money(saldoVes, 'VES')}${rateLabel !== '' ? ` | tasa ${rateLabel}` : ''}` : null,
                '',
                'Cuando puedas, por favor indícanos por esta vía la referencia o el método de pago para actualizar tu cuenta.',
                '',
                '¡Gracias por tu confianza! 🙌',
            ];

            return lines.filter((line) => line !== null).join('\n');
        }

        const lines = [
            `Hola ${customerName} 👋`,
            '',
            'Te saludamos de *BIS SYSTEM*. Queríamos contactarte sobre tu cuenta a crédito.',
            documentNumber !== '' ? `*Factura:* ${documentNumber}` : null,
            '',
            'Quedamos atentos por esta vía. ¡Gracias por tu confianza! 🙌',
        ];

        return lines.filter((line) => line !== null).join('\n');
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
    const resolveConfirmAlerts = () => {
        try {
            if (window.top && window.top !== window && window.top.BISAlerts) {
                return window.top.BISAlerts;
            }
        } catch {
            // Si no hay acceso al top, usamos las alertas locales.
        }

        return window.BISAlerts || null;
    };
    const isElementNode = (node) => Boolean(node && node.nodeType === 1 && typeof node.querySelector === 'function');
    const isInputNode = (node) => {
        const view = node?.ownerDocument?.defaultView || window;
        return Boolean(view.HTMLInputElement && node instanceof view.HTMLInputElement);
    };
    const isButtonNode = (node) => {
        const view = node?.ownerDocument?.defaultView || window;
        return Boolean(view.HTMLButtonElement && node instanceof view.HTMLButtonElement);
    };
    const isSelectNode = (node) => {
        const view = node?.ownerDocument?.defaultView || window;
        return Boolean(view.HTMLSelectElement && node instanceof view.HTMLSelectElement);
    };
    const getConfirmPopup = (popup = null) => {
        if (isElementNode(popup)) return popup;
        const candidate = resolveConfirmAlerts()?.getPopup?.();
        return isElementNode(candidate) ? candidate : null;
    };
    const showConfirmValidation = (message) => {
        const text = String(message || '').trim();
        if (text === '') return;
        const alerts = resolveConfirmAlerts();
        if (typeof alerts?.showValidationMessage === 'function') {
            alerts.showValidationMessage(text);
            return;
        }
        window.Swal?.showValidationMessage(text);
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
        const cardHtml = `<div class="products-mobile-empty ventas-admin-empty">${escapeHtml(message)}</div>`;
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

    const visibleRows = (tab) => {
        const rows = Array.isArray(state.rows[tab]) ? state.rows[tab] : [];
        const last = Math.max(1, Math.ceil(rows.length / state.perPage));
        const page = Math.min(Math.max(1, Number.parseInt(String(state.pages[tab] || 1), 10) || 1), last);
        state.pages[tab] = page;
        const start = (page - 1) * state.perPage;
        return rows.slice(start, start + state.perPage);
    };

    const renderPagination = () => {
        if (!(ui.pagination instanceof HTMLElement)) return;
        const tab = state.activeTab;
        const rows = Array.isArray(state.rows[tab]) ? state.rows[tab] : [];
        const last = Math.max(1, Math.ceil(rows.length / state.perPage));
        const current = Math.min(Math.max(1, Number.parseInt(String(state.pages[tab] || 1), 10) || 1), last);
        state.pages[tab] = current;

        if (last <= 1) {
            ui.pagination.innerHTML = '';
            return;
        }

        const start = Math.max(1, current - 2);
        const end = Math.min(last, current + 2);
        const pages = [];
        for (let page = start; page <= end; page += 1) {
            pages.push(`
                <button type="button" class="master-page-btn ${page === current ? 'is-active' : ''}" data-page="${page}" ${page === current ? 'aria-current="page"' : ''}>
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

    const renderDrafts = () => {
        const allRows = Array.isArray(state.rows.borradores) ? state.rows.borradores : [];
        if (allRows.length === 0) {
            renderEmpty('borradores', 'Sin borradores en esta sucursal.');
            renderPagination();
            return;
        }
        const rows = visibleRows('borradores');
        const draftDisplayTotal = (row) => firstNumber(row?.total_hoy, row?.total) ?? 0;
        const draftDisplayTotalUsd = (row) => firstNumber(row?.total_hoy_usd);
        if (ui.draftTableBody) {
            ui.draftTableBody.innerHTML = rows.map((row) => `
                <tr>
                    <td><span class="master-code-chip">${escapeHtml(row.documento_numero || ('#' + row.id))}</span></td>
                    <td>${escapeHtml(row.cliente_label || 'Consumidor final')}</td>
                    <td>${buildMoneyToggleMarkup({
                        amount: draftDisplayTotal(row),
                        currency: row.moneda || 'VES',
                        alternateAmount: draftDisplayTotalUsd(row),
                        alternateCurrency: 'USD',
                        primaryLabel: money(draftDisplayTotal(row), row.moneda || 'VES'),
                        alternateLabel: draftDisplayTotalUsd(row) !== null ? money(draftDisplayTotalUsd(row), 'USD') : '',
                    })}</td>
                    <td>${escapeHtml(row.fecha_label || '-')}</td>
                    <td>${escapeHtml(row.equipo_label || 'Sin caja')}</td>
                    <td>${row.lock_vigente ? `<span class="ventas-admin-lock-chip">${escapeHtml(row.lock_equipo_label || 'Bloqueado')}</span>` : '<span class="text-muted">Libre</span>'}</td>
                    <td class="text-end">
                        <div class="ventas-admin-actions">
                            ${buildActionButtonMarkup({ action: 'draft-view', id: row.id, title: 'Ver borrador', icon: 'bi-eye', tone: 'view' })}
                            ${buildActionButtonMarkup({
                                action: 'draft-transfer',
                                id: row.id,
                                title: row.can_transfer ? 'Transferir borrador' : 'No se puede transferir porque esta bloqueado en otra caja',
                                icon: 'bi-arrow-left-right',
                                tone: 'transfer',
                                disabled: !row.can_transfer,
                            })}
                            ${buildActionButtonMarkup({
                                action: 'draft-delete',
                                id: row.id,
                                title: row.can_delete ? 'Eliminar borrador' : 'No se puede eliminar porque esta bloqueado en otra caja',
                                icon: 'bi-trash3',
                                tone: 'delete',
                                disabled: !row.can_delete,
                            })}
                        </div>
                    </td>
                </tr>
            `).join('');
        }
        if (ui.draftMobileList) {
            ui.draftMobileList.innerHTML = rows.map((row) => `
                <article class="products-mobile-card ventas-admin-mobile-card">
                    <header class="ventas-admin-mobile-head">
                        <strong>${escapeHtml(row.documento_numero || ('#' + row.id))}</strong>
                        <span>${buildMoneyToggleMarkup({
                            amount: draftDisplayTotal(row),
                            currency: row.moneda || 'VES',
                            alternateAmount: draftDisplayTotalUsd(row),
                            alternateCurrency: 'USD',
                            primaryLabel: money(draftDisplayTotal(row), row.moneda || 'VES'),
                            alternateLabel: draftDisplayTotalUsd(row) !== null ? money(draftDisplayTotalUsd(row), 'USD') : '',
                        })}</span>
                    </header>
                    <div class="ventas-admin-mobile-meta">${escapeHtml(row.cliente_label || 'Consumidor final')}</div>
                    <div class="ventas-admin-mobile-meta">${row.lock_vigente ? `Abierto en: ${escapeHtml(row.lock_equipo_label || 'Caja')}` : 'Estado: libre'}</div>
                    <footer class="ventas-admin-mobile-actions">
                        ${buildActionButtonMarkup({ action: 'draft-view', id: row.id, title: 'Ver borrador', icon: 'bi-eye', tone: 'view' })}
                        ${buildActionButtonMarkup({
                            action: 'draft-transfer',
                            id: row.id,
                            title: row.can_transfer ? 'Transferir borrador' : 'No se puede transferir porque esta bloqueado en otra caja',
                            icon: 'bi-arrow-left-right',
                            tone: 'transfer',
                            disabled: !row.can_transfer,
                        })}
                        ${buildActionButtonMarkup({
                            action: 'draft-delete',
                            id: row.id,
                            title: row.can_delete ? 'Eliminar borrador' : 'No se puede eliminar porque esta bloqueado en otra caja',
                            icon: 'bi-trash3',
                            tone: 'delete',
                            disabled: !row.can_delete,
                        })}
                    </footer>
                </article>
            `).join('');
        }
    };

    const renderCarritos = () => {
        const allRows = Array.isArray(state.rows.carritos) ? state.rows.carritos : [];
        if (allRows.length === 0) {
            renderEmpty('carritos', 'Sin carritos web guardados.');
            return;
        }
        const rows = visibleRows('carritos');
        const cartDisplayTotalVes = (row) => firstNumber(row?.total_hoy_ves, row?.pedido_online?.total_ves, row?.monto_total) ?? 0;
        const cartDisplayTotalUsd = (row) => firstNumber(row?.total_hoy_usd, row?.pedido_online?.total_usd);
        if (ui.cartTableBody) {
            ui.cartTableBody.innerHTML = rows.map((row) => `
                <tr>
                    <td>${escapeHtml(row.cliente_documento || '')}${row.cliente_documento ? ' | ' : ''}${escapeHtml(row.cliente_nombre || 'Cliente web')}</td>
                    <td>${Number.parseInt(String(row.items_total || 0), 10) || 0}</td>
                    <td>${buildMoneyToggleMarkup({
                        amount: cartDisplayTotalVes(row),
                        currency: 'VES',
                        alternateAmount: cartDisplayTotalUsd(row),
                        alternateCurrency: 'USD',
                        primaryLabel: money(cartDisplayTotalVes(row), 'VES'),
                        alternateLabel: cartDisplayTotalUsd(row) !== null ? money(cartDisplayTotalUsd(row), 'USD') : '',
                    })}</td>
                    <td>
                        <div>${escapeHtml(row.estado_label || row.estado || '-')}</div>
                        ${row.pedido_online ? `<small class="text-muted">${escapeHtml(row.pedido_online.tipo_entrega_label || '-')}${row.pedido_online.payment_status_label ? ' | ' + escapeHtml(row.pedido_online.payment_status_label) : ''}</small>` : '<small class="text-muted">Sin pedido online</small>'}
                    </td>
                    <td>${row.lock_vigente ? `<span class="ventas-admin-lock-chip">${escapeHtml(row.lock_equipo_label || 'En caja')}</span>` : '<span class="text-muted">Libre</span>'}</td>
                    <td>${escapeHtml(row.updated_at_label || '-')}</td>
                    <td class="text-end"><div class="ventas-admin-actions">
                        ${buildActionButtonMarkup({ action: 'cart-view', id: row.id, title: 'Ver carrito web', icon: 'bi-eye', tone: 'view' })}
                        ${buildActionButtonMarkup({
                            action: 'cart-delivery',
                            id: row.id,
                            title: row.pedido_online && row.pedido_online.tipo_entrega === 'delivery'
                                ? 'Asignar delivery'
                                : 'Disponible solo para pedidos delivery',
                            icon: 'bi-truck',
                            tone: 'delivery',
                            disabled: !(row.pedido_online && row.pedido_online.tipo_entrega === 'delivery'),
                        })}
                        ${buildActionButtonMarkup({ action: 'cart-delete', id: row.id, title: 'Eliminar carrito web', icon: 'bi-trash3', tone: 'delete' })}
                    </div></td>
                </tr>
            `).join('');
        }
        if (ui.cartMobileList) {
            ui.cartMobileList.innerHTML = rows.map((row) => `
                <article class="products-mobile-card ventas-admin-mobile-card">
                    <header class="ventas-admin-mobile-head">
                        <strong>${escapeHtml(row.cliente_nombre || 'Cliente web')}</strong>
                        <span>${buildMoneyToggleMarkup({
                            amount: cartDisplayTotalVes(row),
                            currency: 'VES',
                            alternateAmount: cartDisplayTotalUsd(row),
                            alternateCurrency: 'USD',
                            primaryLabel: money(cartDisplayTotalVes(row), 'VES'),
                            alternateLabel: cartDisplayTotalUsd(row) !== null ? money(cartDisplayTotalUsd(row), 'USD') : '',
                        })}</span>
                    </header>
                    <div class="ventas-admin-mobile-meta">${escapeHtml(row.estado_label || row.estado || '-')} | Items: ${Number.parseInt(String(row.items_total || 0), 10) || 0}</div>
                    <div class="ventas-admin-mobile-meta">${row.pedido_online ? `${escapeHtml(row.pedido_online.tipo_entrega_label || '-')} | ${escapeHtml(row.pedido_online.payment_status_label || '-')}` : 'Sin pedido online'}</div>
                    <div class="ventas-admin-mobile-meta">${row.lock_vigente ? `Abierto en: ${escapeHtml(row.lock_equipo_label || 'Caja')}` : 'Estado: libre'}</div>
                    <footer class="ventas-admin-mobile-actions">
                        ${buildActionButtonMarkup({ action: 'cart-view', id: row.id, title: 'Ver carrito web', icon: 'bi-eye', tone: 'view' })}
                        ${buildActionButtonMarkup({
                            action: 'cart-delivery',
                            id: row.id,
                            title: row.pedido_online && row.pedido_online.tipo_entrega === 'delivery'
                                ? 'Asignar delivery'
                                : 'Disponible solo para pedidos delivery',
                            icon: 'bi-truck',
                            tone: 'delivery',
                            disabled: !(row.pedido_online && row.pedido_online.tipo_entrega === 'delivery'),
                        })}
                        ${buildActionButtonMarkup({ action: 'cart-delete', id: row.id, title: 'Eliminar carrito web', icon: 'bi-trash3', tone: 'delete' })}
                    </footer>
                </article>
            `).join('');
        }
    };

    const renderCreditos = () => {
        const allRows = Array.isArray(state.rows.creditos) ? state.rows.creditos : [];
        if (allRows.length === 0) {
            renderEmpty('creditos', 'Sin cuentas a credito en esta sucursal.');
            return;
        }
        const rows = visibleRows('creditos');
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
                    <td>${buildMoneyToggleMarkup({
                        amount: row.total_usd,
                        currency: 'USD',
                        primaryLabel: money(row.total_usd ?? 0, 'USD'),
                    })}</td>
                    <td>${buildMoneyToggleMarkup({
                        amount: row.saldo_usd,
                        currency: 'USD',
                        alternateAmount: row.saldo_ves_hoy,
                        alternateCurrency: 'VES',
                        primaryLabel: money(row.saldo_usd ?? 0, 'USD'),
                        alternateLabel: row.saldo_ves_hoy !== null && row.saldo_ves_hoy !== undefined ? money(row.saldo_ves_hoy, 'VES') : '',
                    })}</td>
                    <td>${row.lock_vigente ? `<span class="ventas-admin-lock-chip">${escapeHtml(row.lock_equipo_label || 'En caja')}</span>` : '<span class="text-muted">Libre</span>'}</td>
                    <td class="text-end"><div class="ventas-admin-actions">
                        ${buildActionButtonMarkup({ action: 'credit-view', id: row.id, title: 'Ver cuenta a credito', icon: 'bi-eye', tone: 'view' })}
                        ${buildActionButtonMarkup({
                            action: 'credit-cancel',
                            id: row.id,
                            title: row.can_cancel === false ? (row.cancel_block_reason || 'No anulable') : 'Anular cuenta a credito',
                            icon: 'bi-x-octagon',
                            tone: 'cancel',
                            disabled: row.can_cancel === false,
                        })}
                        ${buildActionButtonMarkup({
                            action: 'credit-delete',
                            id: row.id,
                            title: row.can_delete === false ? (row.delete_block_reason || 'No eliminable') : 'Eliminar cuenta a credito',
                            icon: 'bi-trash3',
                            tone: 'delete',
                            disabled: row.can_delete === false,
                        })}
                    </div></td>
                </tr>
            `).join('');
        }
        if (ui.creditMobileList) {
            ui.creditMobileList.innerHTML = rows.map((row) => `
                <article class="products-mobile-card ventas-admin-mobile-card ${creditStateClass(row)}">
                    <header class="ventas-admin-mobile-head">
                        <strong>${escapeHtml(row.documento_numero || ('#' + row.id))}</strong>
                        <span>${buildMoneyToggleMarkup({
                            amount: row.saldo_usd,
                            currency: 'USD',
                            alternateAmount: row.saldo_ves_hoy,
                            alternateCurrency: 'VES',
                            primaryLabel: money(row.saldo_usd ?? 0, 'USD'),
                            alternateLabel: row.saldo_ves_hoy !== null && row.saldo_ves_hoy !== undefined ? money(row.saldo_ves_hoy, 'VES') : '',
                        })}</span>
                    </header>
                    <div class="ventas-admin-mobile-meta">${escapeHtml(row.cliente_label || 'Cliente')}</div>
                    <div class="ventas-admin-mobile-meta">
                        <span class="ventas-admin-credit-state ${creditStateClass(row)}">${escapeHtml(row.estado_label || row.estado || '-')}</span>
                        <span class="ventas-admin-credit-flag">Cancelado: ${escapeHtml(creditCancelledLabel(row))}</span>
                    </div>
                    <div class="ventas-admin-mobile-meta">${row.lock_vigente ? `Abierto en: ${escapeHtml(row.lock_equipo_label || 'Caja')}` : 'Estado: libre'}</div>
                    <footer class="ventas-admin-mobile-actions">
                        ${buildActionButtonMarkup({ action: 'credit-view', id: row.id, title: 'Ver cuenta a credito', icon: 'bi-eye', tone: 'view' })}
                        ${buildActionButtonMarkup({
                            action: 'credit-cancel',
                            id: row.id,
                            title: row.can_cancel === false ? (row.cancel_block_reason || 'No anulable') : 'Anular cuenta a credito',
                            icon: 'bi-x-octagon',
                            tone: 'cancel',
                            disabled: row.can_cancel === false,
                        })}
                        ${buildActionButtonMarkup({
                            action: 'credit-delete',
                            id: row.id,
                            title: row.can_delete === false ? (row.delete_block_reason || 'No eliminable') : 'Eliminar cuenta a credito',
                            icon: 'bi-trash3',
                            tone: 'delete',
                            disabled: row.can_delete === false,
                        })}
                    </footer>
                </article>
            `).join('');
        }
    };

    const renderCurrentTab = () => {
        if (state.activeTab === 'borradores') renderDrafts();
        if (state.activeTab === 'carritos') renderCarritos();
        if (state.activeTab === 'creditos') renderCreditos();
        renderPagination();
    };

    const renderDetailRows = (rows) => rows
        .map(({ label, value, isHtml = false }) => `
            <div class="ventas-admin-detail-row">
                <span>${escapeHtml(label || '-')}</span>
                <strong>${isHtml ? String(value ?? '-') : escapeHtml(value ?? '-')}</strong>
            </div>
        `).join('');

    const renderDraftDetail = (data) => {
        const rows = data && typeof data === 'object' ? data : {};
        const items = Array.isArray(rows.items) ? rows.items : [];
        const subtotalToday = firstNumber(rows.subtotal_hoy, rows.subtotal) ?? 0;
        const subtotalTodayUsd = firstNumber(rows.subtotal_hoy_usd);
        const ivaToday = firstNumber(rows.iva_hoy, rows.iva) ?? 0;
        const ivaTodayUsd = firstNumber(rows.iva_hoy_usd);
        const igtfToday = firstNumber(rows.igtf_hoy, rows.igtf) ?? 0;
        const igtfTodayUsd = firstNumber(rows.igtf_hoy_usd);
        const totalToday = firstNumber(rows.total_hoy, rows.total) ?? 0;
        const totalTodayUsd = firstNumber(rows.total_hoy_usd);
        const showStoredTotals = amountsDiffer(rows.subtotal_hoy, rows.subtotal)
            || amountsDiffer(rows.iva_hoy, rows.iva)
            || amountsDiffer(rows.total_hoy, rows.total);
        const itemsHtml = items.length > 0
            ? `
                <div class="table-responsive ventas-admin-detail-table-wrap">
                    <table class="table table-sm align-middle mb-0 ventas-admin-detail-table">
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
                                    <td class="text-end">${buildMoneyToggleMarkup({
                                        amount: firstNumber(item.precio_unitario_hoy, item.precio_unitario) ?? 0,
                                        currency: rows.moneda || 'VES',
                                        alternateAmount: firstNumber(item.precio_unitario_hoy_usd),
                                        alternateCurrency: 'USD',
                                        primaryLabel: money(firstNumber(item.precio_unitario_hoy, item.precio_unitario) ?? 0, rows.moneda || 'VES'),
                                        alternateLabel: firstNumber(item.precio_unitario_hoy_usd) !== null ? money(item.precio_unitario_hoy_usd, 'USD') : '',
                                    })}</td>
                                    <td class="text-end fw-semibold">${buildMoneyToggleMarkup({
                                        amount: firstNumber(item.total_hoy, item.total) ?? 0,
                                        currency: rows.moneda || 'VES',
                                        alternateAmount: firstNumber(item.total_hoy_usd),
                                        alternateCurrency: 'USD',
                                        primaryLabel: money(firstNumber(item.total_hoy, item.total) ?? 0, rows.moneda || 'VES'),
                                        alternateLabel: firstNumber(item.total_hoy_usd) !== null ? money(item.total_hoy_usd, 'USD') : '',
                                    })}</td>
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
                        {
                            label: 'Subtotal hoy',
                            value: buildMoneyToggleMarkup({
                                amount: subtotalToday,
                                currency: rows.moneda || 'VES',
                                alternateAmount: subtotalTodayUsd,
                                alternateCurrency: 'USD',
                                primaryLabel: money(subtotalToday, rows.moneda || 'VES'),
                                alternateLabel: subtotalTodayUsd !== null ? money(subtotalTodayUsd, 'USD') : '',
                            }),
                            isHtml: true,
                        },
                        {
                            label: 'IVA hoy',
                            value: buildMoneyToggleMarkup({
                                amount: ivaToday,
                                currency: rows.moneda || 'VES',
                                alternateAmount: ivaTodayUsd,
                                alternateCurrency: 'USD',
                                primaryLabel: money(ivaToday, rows.moneda || 'VES'),
                                alternateLabel: ivaTodayUsd !== null ? money(ivaTodayUsd, 'USD') : '',
                            }),
                            isHtml: true,
                        },
                        {
                            label: 'IGTF hoy',
                            value: buildMoneyToggleMarkup({
                                amount: igtfToday,
                                currency: rows.moneda || 'VES',
                                alternateAmount: igtfTodayUsd,
                                alternateCurrency: 'USD',
                                primaryLabel: money(igtfToday, rows.moneda || 'VES'),
                                alternateLabel: igtfTodayUsd !== null ? money(igtfTodayUsd, 'USD') : '',
                            }),
                            isHtml: true,
                        },
                        {
                            label: 'Total hoy',
                            value: buildMoneyToggleMarkup({
                                amount: totalToday,
                                currency: rows.moneda || 'VES',
                                alternateAmount: totalTodayUsd,
                                alternateCurrency: 'USD',
                                primaryLabel: money(totalToday, rows.moneda || 'VES'),
                                alternateLabel: totalTodayUsd !== null ? money(totalTodayUsd, 'USD') : '',
                            }),
                            isHtml: true,
                        },
                        ...(showStoredTotals ? [
                            { label: 'Subtotal guardado', value: money(rows.subtotal ?? 0, rows.moneda || 'VES') },
                            { label: 'IVA guardado', value: money(rows.iva ?? 0, rows.moneda || 'VES') },
                            { label: 'Total guardado', value: money(rows.total ?? 0, rows.moneda || 'VES') },
                        ] : []),
                        ...(String(rows.tasa_hoy_usd_ves_label || '').trim() !== ''
                            ? [{ label: 'Tasa hoy', value: rows.tasa_hoy_usd_ves_label }]
                            : []),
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
        const order = rows.pedido_online && typeof rows.pedido_online === 'object' ? rows.pedido_online : null;
        const hasDelivery = order && String(order.tipo_entrega || '').trim().toLowerCase() === 'delivery';
        const productTotalVes = firstNumber(rows.productos_hoy_ves, order?.subtotal_ves, rows.total) ?? 0;
        const productTotalUsd = firstNumber(rows.productos_hoy_usd, order?.subtotal_usd);
        const deliveryTotalVes = hasDelivery ? (firstNumber(rows.delivery_hoy_ves, order?.delivery_costo_ves) ?? 0) : 0;
        const deliveryTotalUsd = hasDelivery ? (firstNumber(rows.delivery_hoy_usd, order?.delivery_costo_usd) ?? 0) : 0;
        const finalTotalVes = firstNumber(rows.total_hoy_ves, order?.total_ves) ?? (productTotalVes + deliveryTotalVes);
        const finalTotalUsd = firstNumber(rows.total_hoy_usd, order?.total_usd) ?? (
            productTotalUsd !== null ? productTotalUsd + deliveryTotalUsd : null
        );
        const showStoredTotal = amountsDiffer(rows.total_hoy_ves, rows.total)
            || amountsDiffer(rows.total_hoy_ves, order?.total_ves);
        const customerPhone = String(order?.cliente_telefono || rows.cliente_telefono || '').trim();
        const itemsHtml = items.length > 0
            ? `
                <div class="table-responsive ventas-admin-detail-table-wrap">
                    <table class="table table-sm align-middle mb-0 ventas-admin-detail-table">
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
                                    <td class="text-end">${buildMoneyToggleMarkup({
                                        amount: firstNumber(item.precio_unitario_hoy_ves, item.precio_unitario) ?? 0,
                                        currency: 'VES',
                                        alternateAmount: firstNumber(item.precio_unitario_hoy_usd, item.precio_unitario_usd),
                                        alternateCurrency: 'USD',
                                        primaryLabel: money(firstNumber(item.precio_unitario_hoy_ves, item.precio_unitario) ?? 0, 'VES'),
                                        alternateLabel: money(firstNumber(item.precio_unitario_hoy_usd, item.precio_unitario_usd) ?? 0, 'USD'),
                                    })}</td>
                                    <td class="text-end fw-semibold">${buildMoneyToggleMarkup({
                                        amount: firstNumber(item.total_hoy_ves, item.total) ?? 0,
                                        currency: 'VES',
                                        alternateAmount: firstNumber(item.total_hoy_usd, item.total_usd),
                                        alternateCurrency: 'USD',
                                        primaryLabel: money(firstNumber(item.total_hoy_ves, item.total) ?? 0, 'VES'),
                                        alternateLabel: money(firstNumber(item.total_hoy_usd, item.total_usd) ?? 0, 'USD'),
                                    })}</td>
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
                        { label: 'WhatsApp', value: buildWhatsappLinkMarkup(customerPhone), isHtml: true },
                        { label: 'Estado', value: rows.estado_label || rows.estado || '-' },
                        { label: 'Pedido online', value: rows.pedido_online?.estado_label || 'Sin pedido' },
                        { label: 'Entrega', value: rows.pedido_online?.tipo_entrega_label || '-' },
                        { label: 'Pago', value: rows.pedido_online?.payment_status_label || '-' },
                        { label: 'Expira', value: rows.expires_at_label || '-' },
                        { label: 'Bloqueo caja', value: rows.lock_vigente ? (rows.lock_equipo_label || 'En caja') : 'Libre' },
                    ])}
                </section>
                <section class="ventas-admin-detail-block">
                    <h6>Totales</h6>
                    ${renderDetailRows([
                        { label: 'Items', value: String(Number.parseInt(String(rows.items_total || 0), 10) || 0) },
                        {
                            label: hasDelivery ? 'Subtotal productos hoy' : 'Total hoy',
                            value: buildMoneyToggleMarkup({
                                amount: productTotalVes,
                                currency: 'VES',
                                alternateAmount: productTotalUsd,
                                alternateCurrency: 'USD',
                                primaryLabel: money(productTotalVes, 'VES'),
                                alternateLabel: productTotalUsd !== null ? money(productTotalUsd, 'USD') : '',
                            }),
                            isHtml: true,
                        },
                        ...(hasDelivery ? [
                            {
                                label: 'Delivery hoy',
                                value: buildMoneyToggleMarkup({
                                    amount: deliveryTotalVes,
                                    currency: 'VES',
                                    alternateAmount: deliveryTotalUsd,
                                    alternateCurrency: 'USD',
                                    primaryLabel: money(deliveryTotalVes, 'VES'),
                                    alternateLabel: money(deliveryTotalUsd, 'USD'),
                                }),
                                isHtml: true,
                            },
                            {
                                label: 'Total con delivery hoy',
                                value: buildMoneyToggleMarkup({
                                    amount: finalTotalVes,
                                    currency: 'VES',
                                    alternateAmount: finalTotalUsd,
                                    alternateCurrency: 'USD',
                                    primaryLabel: money(finalTotalVes, 'VES'),
                                    alternateLabel: finalTotalUsd !== null ? money(finalTotalUsd, 'USD') : '',
                                }),
                                isHtml: true,
                            },
                        ] : []),
                        ...(showStoredTotal ? [
                            {
                                label: hasDelivery ? 'Total guardado' : 'Monto guardado',
                                value: money(firstNumber(order?.total_ves, rows.total, rows.monto_total) ?? 0, 'VES'),
                            },
                        ] : []),
                        ...(String(rows.tasa_hoy_usd_ves_label || '').trim() !== ''
                            ? [{ label: 'Tasa hoy', value: rows.tasa_hoy_usd_ves_label }]
                            : []),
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
        const items = Array.isArray(rows.items) ? rows.items : [];
        const abonos = Array.isArray(rows.abonos) ? rows.abonos : [];
        const customerPhone = String(rows.cliente_telefono || '').trim();
        const whatsappMessage = buildCreditWhatsappMessage(rows);
        const itemsHtml = items.length > 0
            ? `
                <div class="table-responsive ventas-admin-detail-table-wrap">
                    <table class="table table-sm align-middle mb-0 ventas-admin-detail-table">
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
                                    <td class="text-end">${buildMoneyToggleMarkup({
                                        amount: item.precio_unitario,
                                        currency: 'VES',
                                        alternateAmount: item.precio_unitario_usd,
                                        alternateCurrency: 'USD',
                                        primaryLabel: money(item.precio_unitario ?? 0, 'VES'),
                                        alternateLabel: item.precio_unitario_usd !== null && item.precio_unitario_usd !== undefined
                                            ? money(item.precio_unitario_usd, 'USD')
                                            : '',
                                    })}</td>
                                    <td class="text-end fw-semibold">${buildMoneyToggleMarkup({
                                        amount: item.total,
                                        currency: 'VES',
                                        alternateAmount: item.total_usd,
                                        alternateCurrency: 'USD',
                                        primaryLabel: money(item.total ?? 0, 'VES'),
                                        alternateLabel: item.total_usd !== null && item.total_usd !== undefined
                                            ? money(item.total_usd, 'USD')
                                            : '',
                                    })}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            `
            : '<div class="text-muted small">Sin articulos registrados.</div>';
        const itemsButton = buildDetailRevealButtonMarkup({
            target: 'credit-items',
            title: items.length > 0 ? 'Ver articulos de la cuenta' : 'Sin articulos registrados',
            hideTitle: 'Ocultar articulos de la cuenta',
            icon: 'bi-cart3',
            tone: 'cart',
            disabled: items.length === 0,
        });
        const abonosHtml = abonos.length > 0
            ? `
                <div class="table-responsive ventas-admin-detail-table-wrap">
                    <table class="table table-sm align-middle mb-0 ventas-admin-detail-table">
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
                                    <td class="text-end">${buildMoneyToggleMarkup({
                                        amount: normalizeCurrency(abono.moneda) === 'USD' ? abono.monto_usd_equivalente : abono.monto_ves,
                                        currency: normalizeCurrency(abono.moneda) === 'USD' ? 'USD' : 'VES',
                                        alternateAmount: normalizeCurrency(abono.moneda) === 'USD' ? abono.monto_ves : abono.monto_usd_equivalente,
                                        alternateCurrency: normalizeCurrency(abono.moneda) === 'USD' ? 'VES' : 'USD',
                                        primaryLabel: money(abono.monto ?? 0, abono.moneda || 'VES'),
                                        alternateLabel: normalizeCurrency(abono.moneda) === 'USD'
                                            ? money(abono.monto_ves ?? 0, 'VES')
                                            : money(abono.monto_usd_equivalente ?? 0, 'USD'),
                                    })}</td>
                                    <td class="text-end fw-semibold">${buildMoneyToggleMarkup({
                                        amount: abono.monto_usd_equivalente,
                                        currency: 'USD',
                                        alternateAmount: abono.monto_ves,
                                        alternateCurrency: 'VES',
                                        primaryLabel: money(abono.monto_usd_equivalente ?? 0, 'USD'),
                                        alternateLabel: money(abono.monto_ves ?? 0, 'VES'),
                                    })}</td>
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
                        { label: 'WhatsApp', value: buildWhatsappLinkMarkup(customerPhone, whatsappMessage), isHtml: true },
                        { label: 'Estado', value: rows.estado_label || rows.estado || '-' },
                        { label: 'Emitida', value: rows.emitida_en_label || rows.fecha_label || '-' },
                        { label: 'Bloqueo caja', value: rows.lock_vigente ? (rows.lock_equipo_label || 'En caja') : 'Libre' },
                        { label: 'Articulos', value: itemsButton, isHtml: true },
                    ])}
                </section>
                <section class="ventas-admin-detail-block">
                    <h6>Resumen</h6>
                    ${renderDetailRows([
                        {
                            label: 'Total USD',
                            value: buildMoneyToggleMarkup({
                                amount: rows.total_usd,
                                currency: 'USD',
                                primaryLabel: money(rows.total_usd ?? 0, 'USD'),
                            }),
                            isHtml: true,
                        },
                        {
                            label: 'Abonado USD',
                            value: buildMoneyToggleMarkup({
                                amount: rows.abonado_usd,
                                currency: 'USD',
                                primaryLabel: money(rows.abonado_usd ?? 0, 'USD'),
                            }),
                            isHtml: true,
                        },
                        {
                            label: 'Saldo USD',
                            value: buildMoneyToggleMarkup({
                                amount: rows.saldo_usd,
                                currency: 'USD',
                                alternateAmount: rows.saldo_ves_hoy,
                                alternateCurrency: 'VES',
                                primaryLabel: money(rows.saldo_usd ?? 0, 'USD'),
                                alternateLabel: rows.saldo_ves_hoy !== null && rows.saldo_ves_hoy !== undefined ? money(rows.saldo_ves_hoy, 'VES') : '',
                            }),
                            isHtml: true,
                        },
                        {
                            label: 'Saldo VES (hoy)',
                            value: rows.saldo_ves_hoy !== null && rows.saldo_ves_hoy !== undefined
                                ? buildMoneyToggleMarkup({
                                    amount: rows.saldo_ves_hoy,
                                    currency: 'VES',
                                    alternateAmount: rows.saldo_usd,
                                    alternateCurrency: 'USD',
                                    primaryLabel: money(rows.saldo_ves_hoy, 'VES'),
                                    alternateLabel: money(rows.saldo_usd ?? 0, 'USD'),
                                })
                                : '-',
                            isHtml: rows.saldo_ves_hoy !== null && rows.saldo_ves_hoy !== undefined,
                        },
                        { label: 'Tasa hoy', value: rows.tasa_hoy_usd_ves_label || '-' },
                    ])}
                </section>
                <section class="ventas-admin-detail-block ventas-admin-detail-block-wide ventas-admin-detail-reveal" data-va-detail-section="credit-items" hidden>
                    <h6>Articulos de la cuenta</h6>
                    ${itemsHtml}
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

    const sensitiveConfirm = async (title, text, confirmText, options = {}) => {
        const forcePassword = Boolean(options.forcePassword);
        if (isAdminPos && !forcePassword) {
            const result = await confirmDialog({ icon: 'warning', title, text, showCancelButton: true, confirmButtonText: confirmText, cancelButtonText: 'Cancelar' });
            return { confirmed: Boolean(result?.isConfirmed), password: '' };
        }
        const result = await confirmDialog({
            icon: 'warning',
            title,
            html: `
                <p class="mb-2">${escapeHtml(text)}</p>
                <label class="form-label" for="va_admin_password">Clave admin</label>
                <div class="input-group">
                    <input id="va_admin_password" type="password" class="form-control" maxlength="120" autocomplete="off">
                    <button type="button" class="btn page-btn-soft btn-icon-only" id="va_admin_password_toggle" title="Ver clave" aria-label="Ver clave">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: confirmText,
            cancelButtonText: 'Cancelar',
            didOpen: (popup) => {
                const popupRoot = getConfirmPopup(popup);
                const input = popupRoot?.querySelector('#va_admin_password');
                const toggle = popupRoot?.querySelector('#va_admin_password_toggle');
                const icon = isElementNode(toggle) ? toggle.querySelector('i') : null;
                if (!isInputNode(input) || !isButtonNode(toggle)) return;
                toggle.addEventListener('click', () => {
                    const show = input.type === 'password';
                    input.type = show ? 'text' : 'password';
                    toggle.setAttribute('title', show ? 'Ocultar clave' : 'Ver clave');
                    toggle.setAttribute('aria-label', show ? 'Ocultar clave' : 'Ver clave');
                    if (icon instanceof HTMLElement) {
                        icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
                    }
                    input.focus();
                });
                input.focus();
            },
            preConfirm: () => {
                const input = getConfirmPopup()?.querySelector('#va_admin_password');
                const value = isInputNode(input) ? String(input.value || '').trim() : '';
                if (value.length < 6) {
                    showConfirmValidation('Debes ingresar una clave admin valida.');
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
        updateUsdRate(payload?.meta?.tasa_hoy_usd_ves);
        state.rows.borradores = Array.isArray(payload?.rows) ? payload.rows : [];
        state.transferTargets = Array.isArray(payload?.meta?.transfer_targets) ? payload.meta.transfer_targets : [];
        if (state.rows.borradores.length === 0 && String(payload?.message || '').trim() !== '') {
            renderEmpty('borradores', String(payload.message));
            renderPagination();
            return;
        }
        renderDrafts();
        renderPagination();
    };

    const loadCarritos = async () => {
        renderEmpty('carritos', 'Cargando carritos...');
        const payload = await requestJson(queryUrl(urls.cartList, { q: state.searches.carritos, sucursal_id: currentBranchId() > 0 ? currentBranchId() : '' }));
        syncBranchIdFromPayload(payload);
        state.rows.carritos = Array.isArray(payload?.rows) ? payload.rows : [];
        if (state.rows.carritos.length === 0 && String(payload?.message || '').trim() !== '') {
            renderEmpty('carritos', String(payload.message));
            renderPagination();
            return;
        }
        renderCarritos();
        renderPagination();
    };

    const loadCreditos = async () => {
        renderEmpty('creditos', 'Cargando creditos...');
        if (currentBranchId() <= 0) {
            renderEmpty('creditos', 'No se pudo resolver la sucursal de la caja actual.');
            renderPagination();
            return;
        }
        const payload = await requestJson(queryUrl(urls.creditList, { sucursal_id: currentBranchId(), q: state.searches.creditos, estado: 'todos' }));
        syncBranchIdFromPayload(payload);
        updateUsdRate(payload?.meta?.tasa_hoy_usd_ves);
        state.rows.creditos = Array.isArray(payload?.rows) ? payload.rows : [];
        renderCreditos();
        renderPagination();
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
        state.pages[state.activeTab] = 1;
        searchTimer = window.setTimeout(() => void loadTab(state.activeTab), 280);
    };

    const restoreMoneyToggle = (button) => {
        if (!(button instanceof HTMLButtonElement)) return;
        const primaryLabel = String(button.dataset.primaryLabel || '').trim();
        if (primaryLabel !== '') {
            button.textContent = primaryLabel;
        }
        button.classList.remove('is-alt');
        const activeTimer = Number.parseInt(String(button.dataset.moneyToggleTimer || '0'), 10);
        if (Number.isFinite(activeTimer) && activeTimer > 0) {
            window.clearTimeout(activeTimer);
        }
        delete button.dataset.moneyToggleTimer;
    };

    const onDetailRevealClick = (event) => {
        const button = event.target instanceof Element
            ? event.target.closest('[data-va-detail-reveal]')
            : null;
        if (!(button instanceof HTMLButtonElement) || !(ui.detailBody instanceof HTMLElement)) return;

        const target = String(button.dataset.vaDetailReveal || '').trim();
        if (target === '') return;
        const section = Array.from(ui.detailBody.querySelectorAll('[data-va-detail-section]'))
            .find((node) => node instanceof HTMLElement && String(node.dataset.vaDetailSection || '') === target);
        if (!(section instanceof HTMLElement)) return;

        event.preventDefault();
        const shouldShow = section.hidden;
        section.hidden = !shouldShow;
        button.classList.toggle('is-active', shouldShow);
        button.setAttribute('aria-expanded', shouldShow ? 'true' : 'false');
        const nextTitle = shouldShow
            ? String(button.dataset.vaDetailTitleHide || button.title || '')
            : String(button.dataset.vaDetailTitleShow || button.title || '');
        if (nextTitle !== '') {
            button.setAttribute('title', nextTitle);
            button.setAttribute('aria-label', nextTitle);
        }
        const icon = button.querySelector('i');
        if (icon instanceof HTMLElement) {
            icon.className = shouldShow ? 'bi bi-cart-x' : 'bi bi-cart3';
        }
        if (shouldShow) {
            window.setTimeout(() => section.scrollIntoView({ behavior: 'smooth', block: 'nearest' }), 40);
        }
    };

    const onMoneyToggleClick = (event) => {
        const button = event.target instanceof Element
            ? event.target.closest('[data-money-toggle="1"]')
            : null;
        if (!(button instanceof HTMLButtonElement)) return;
        if (!root.contains(button) && !(ui.detailModalEl instanceof HTMLElement && ui.detailModalEl.contains(button))) return;

        event.preventDefault();
        const alternateLabel = String(button.dataset.altLabel || '').trim();
        if (alternateLabel === '') return;

        restoreMoneyToggle(button);
        button.textContent = alternateLabel;
        button.classList.add('is-alt');
        button.dataset.moneyToggleTimer = String(window.setTimeout(() => {
            restoreMoneyToggle(button);
        }, 2800));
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
                updateUsdRate(payload?.data?.tasa_hoy_usd_ves);
                openDetail('Detalle de borrador', renderDraftDetail(payload?.data || {}));
            } else if (action === 'cart-view') {
                const payload = await requestJson(replaceId(urls.cartShowTemplate, id));
                updateUsdRate(payload?.data?.cart?.tasa_hoy_usd_ves);
                openDetail('Detalle de carrito web', renderCartDetail(payload?.data?.cart || {}));
            } else if (action === 'credit-view') {
                const payload = await requestJson(queryUrl(replaceId(urls.creditShowTemplate, id), { sucursal_id: currentBranchId() > 0 ? currentBranchId() : '' }));
                updateUsdRate(payload?.data?.tasa_hoy_usd_ves);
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
            } else if (action === 'cart-delivery') {
                const payload = await requestJson(replaceId(urls.cartDeliveryOptionsTemplate, id));
                const profiles = Array.isArray(payload?.data?.profiles) ? payload.data.profiles : [];
                const optionsHtml = ['<option value="">Asignacion manual</option>']
                    .concat(profiles.map((row) => `<option value="${Number.parseInt(String(row.id || 0), 10)}">${escapeHtml(row.label || 'Delivery')}</option>`))
                    .join('');
                const result = await confirmDialog({
                    icon: 'question',
                    title: 'Asignar delivery',
                    html: `<label class="form-label" for="va_delivery_profile">Repartidor</label><select id="va_delivery_profile" class="form-select">${optionsHtml}</select>`,
                    showCancelButton: true,
                    confirmButtonText: 'Guardar',
                    cancelButtonText: 'Cancelar',
                    preConfirm: () => {
                        const node = getConfirmPopup()?.querySelector('#va_delivery_profile');
                        const selected = isSelectNode(node) ? Number.parseInt(String(node.value || '0'), 10) : 0;
                        return { delivery_perfil_id: Number.isFinite(selected) && selected > 0 ? selected : null };
                    },
                });
                if (!result?.isConfirmed) return;
                await requestJson(replaceId(urls.cartDeliveryAssignTemplate, id), 'POST', result.value || {});
                notify('success', 'Asignacion de delivery actualizada.');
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
            } else if (action === 'credit-delete') {
                const selectedCredit = (Array.isArray(state.rows.creditos) ? state.rows.creditos : [])
                    .find((row) => Number.parseInt(String(row?.id || 0), 10) === id);
                if (selectedCredit && selectedCredit.can_delete === false) {
                    notify('warning', String(selectedCredit.delete_block_reason || 'Esta cuenta no se puede eliminar en su estado actual.'));
                    return;
                }
                const auth = await sensitiveConfirm(
                    'Eliminar cuenta a credito',
                    'Advertencia: esta accion respaldara la cuenta, eliminara sus abonos registrados, anulara la venta asociada y devolvera el stock de los productos al inventario. Requiere clave admin.',
                    'Eliminar',
                    { forcePassword: true }
                );
                if (!auth.confirmed) return;
                await requestJson(replaceId(urls.creditDeleteTemplate, id), 'POST', { admin_password: auth.password });
                notify('success', 'Cuenta a credito eliminada correctamente.');
                await loadCreditos();
            } else if (action === 'draft-transfer') {
                const options = (Array.isArray(state.transferTargets) ? state.transferTargets : []).filter((row) => Number.parseInt(String(row?.id || 0), 10) > 0);
                if (options.length === 0) {
                    notify('warning', 'No hay cajas destino disponibles.');
                    return;
                }
                const currentEquipoId = Number.parseInt(String(state.equipoId || 0), 10) || 0;
                const optionsHtml = options.map((row) => {
                    const optionId = Number.parseInt(String(row.id || 0), 10);
                    const baseLabel = row.label || ('Equipo #' + row.id);
                    const optionLabel = optionId === currentEquipoId
                        ? `${baseLabel} (equipo actual)`
                        : baseLabel;

                    return `<option value="${optionId}">${escapeHtml(optionLabel)}</option>`;
                }).join('');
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
                        const popup = getConfirmPopup();
                        const targetNode = popup?.querySelector('#va_transfer_target');
                        const targetId = isSelectNode(targetNode) ? Number.parseInt(String(targetNode.value || '0'), 10) : 0;
                        if (!Number.isFinite(targetId) || targetId <= 0) {
                            showConfirmValidation('Debes seleccionar una caja destino.');
                            return null;
                        }
                        if (isAdminPos) return { destino_equipo_id: targetId };
                        const passNode = popup?.querySelector('#va_transfer_password');
                        const pass = isInputNode(passNode) ? String(passNode.value || '').trim() : '';
                        if (pass.length < 6) {
                            showConfirmValidation('Debes ingresar una clave admin valida.');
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
            // sin bloqueo, se manejara al cargar pestaÃ±as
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
        if (ui.pagination instanceof HTMLElement) {
            ui.pagination.addEventListener('click', (event) => {
                const button = event.target instanceof Element ? event.target.closest('[data-page]') : null;
                if (!(button instanceof HTMLElement)) return;
                const page = Number.parseInt(String(button.dataset.page || '0'), 10);
                if (!Number.isFinite(page) || page <= 0 || page === state.pages[state.activeTab]) return;
                state.pages[state.activeTab] = page;
                renderCurrentTab();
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
        root.addEventListener('click', onMoneyToggleClick);
        if (ui.detailModalEl instanceof HTMLElement) {
            ui.detailModalEl.addEventListener('click', onMoneyToggleClick);
            ui.detailModalEl.addEventListener('click', onDetailRevealClick);
        }
        root.addEventListener('click', (event) => { void onActionClick(event); });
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
        syncFullscreenButton();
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

};

initVentasAdministracionModule(document);
window.addEventListener('bis:app-content-mounted', (event) => {
    const scope = event?.detail?.root instanceof HTMLElement ? event.detail.root : document;
    initVentasAdministracionModule(scope);
});
