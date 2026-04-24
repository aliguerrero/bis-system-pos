import { playScannerSound } from './scanner-sound';
import { launchBrowserPrintFrame } from './browser-print-dispatch';

const initClientesModule = (scope = document) => {
    const root = scope.querySelector('#clientes-app');
    if (!(root instanceof HTMLElement) || root.dataset.moduleReady === '1') {
        return;
    }
    root.dataset.moduleReady = '1';

    const frameShellFullscreenMessageType = 'bis:frame-shell-fullscreen';
    const frameShellFullscreenStateType = 'bis:frame-shell-fullscreen-state';
    const localFullscreenClass = 'clientes-local-fullscreen-open';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const isEmbedded = String(root.dataset.isEmbed || '0') === '1' && window.parent !== window;

    const urls = {
        options: String(root.dataset.optionsUrl || ''),
        list: String(root.dataset.listUrl || ''),
        show: String(root.dataset.showUrlTemplate || ''),
        sales: String(root.dataset.salesUrlTemplate || ''),
        credits: String(root.dataset.creditsUrlTemplate || ''),
        payments: String(root.dataset.paymentsUrlTemplate || ''),
        saleDetail: String(root.dataset.saleDetailUrlTemplate || ''),
        creditDetail: String(root.dataset.creditDetailUrlTemplate || ''),
        salePrint: String(root.dataset.salePrintUrlTemplate || ''),
        store: String(root.dataset.storeUrl || ''),
        update: String(root.dataset.updateUrlTemplate || ''),
        state: String(root.dataset.stateUrlTemplate || ''),
    };

    const ui = {
        search: root.querySelector('.js-client-search'),
        searchScanner: root.querySelector('.js-client-search-scanner'),
        statusFilter: root.querySelector('.js-client-status-filter'),
        debtFilter: root.querySelector('.js-client-debt-filter'),
        refresh: root.querySelector('.js-client-refresh'),
        fullscreen: root.querySelector('.js-client-fullscreen'),
        create: root.querySelector('.js-client-create'),
        tbody: root.querySelector('.js-client-tbody'),
        mobileCards: root.querySelector('.js-client-mobile-cards'),
        pagination: root.querySelector('.js-client-pagination'),
        detailEmpty: root.querySelector('.js-client-detail-empty'),
        detailShell: root.querySelector('.js-client-detail-shell'),
        detailHeader: root.querySelector('.js-client-detail-header'),
        detailBody: root.querySelector('.js-client-detail-body'),
        kpiTotal: root.querySelector('.js-client-kpi-total'),
        kpiActive: root.querySelector('.js-client-kpi-active'),
        kpiCredit: root.querySelector('.js-client-kpi-credit'),
        kpiBalance: root.querySelector('.js-client-kpi-balance'),
    };

    const detailModalEl = document.getElementById('clienteDetailModal');
    const detailModal = detailModalEl ? new bootstrap.Modal(detailModalEl) : null;
    const saleDetailModalEl = document.getElementById('clienteVentaDetailModal');
    const saleDetailModal = saleDetailModalEl ? new bootstrap.Modal(saleDetailModalEl) : null;
    const salePrintModalEl = document.getElementById('clienteSalePrintModal');
    const salePrintModal = salePrintModalEl ? new bootstrap.Modal(salePrintModalEl) : null;
    const creditDetailModalEl = document.getElementById('clienteCreditoDetailModal');
    const creditDetailModal = creditDetailModalEl ? new bootstrap.Modal(creditDetailModalEl) : null;
    const formModalEl = document.getElementById('clienteFormModal');
    const formModal = formModalEl ? new bootstrap.Modal(formModalEl) : null;
    const scannerModalEl = document.getElementById('clienteScannerModal');
    const scannerModal = scannerModalEl ? new bootstrap.Modal(scannerModalEl) : null;

    const detailModalUi = {
        title: detailModalEl?.querySelector('.js-client-mobile-detail-title'),
        header: detailModalEl?.querySelector('.js-client-mobile-detail-header'),
        body: detailModalEl?.querySelector('.js-client-mobile-detail-body'),
    };

    const saleDetailUi = {
        title: saleDetailModalEl?.querySelector('.js-client-sale-detail-title'),
        body: saleDetailModalEl?.querySelector('.js-client-sale-detail-body'),
    };

    const salePrintUi = {
        title: salePrintModalEl?.querySelector('.js-client-print-title'),
        caption: salePrintModalEl?.querySelector('.js-client-print-caption'),
        status: salePrintModalEl?.querySelector('.js-client-print-status'),
        options: salePrintModalEl ? Array.from(salePrintModalEl.querySelectorAll('.js-client-print-option[data-format]')) : [],
    };

    const creditDetailUi = {
        title: creditDetailModalEl?.querySelector('.js-client-credit-detail-title'),
        body: creditDetailModalEl?.querySelector('.js-client-credit-detail-body'),
    };

    const form = {
        form: formModalEl?.querySelector('.js-client-form'),
        title: formModalEl?.querySelector('.js-client-form-title'),
        submit: formModalEl?.querySelector('.js-client-form-submit'),
        id: formModalEl?.querySelector('.js-client-form-id'),
        rif: formModalEl?.querySelector('.js-client-form-rif'),
        name: formModalEl?.querySelector('.js-client-form-name'),
        phone: formModalEl?.querySelector('.js-client-form-phone'),
        email: formModalEl?.querySelector('.js-client-form-email'),
        type: formModalEl?.querySelector('.js-client-form-type'),
        limit: formModalEl?.querySelector('.js-client-form-limit'),
        branch: formModalEl?.querySelector('.js-client-form-branch'),
        address: formModalEl?.querySelector('.js-client-form-address'),
        active: formModalEl?.querySelector('.js-client-form-active'),
        errors: {
            rif: formModalEl?.querySelector('.js-client-error-rif'),
            razon_social: formModalEl?.querySelector('.js-client-error-razon_social'),
            telefono: formModalEl?.querySelector('.js-client-error-telefono'),
            email: formModalEl?.querySelector('.js-client-error-email'),
            tipo: formModalEl?.querySelector('.js-client-error-tipo'),
            limite_credito: formModalEl?.querySelector('.js-client-error-limite_credito'),
            sucursal_id: formModalEl?.querySelector('.js-client-error-sucursal_id'),
            direccion_fiscal: formModalEl?.querySelector('.js-client-error-direccion_fiscal'),
            activo: formModalEl?.querySelector('.js-client-error-activo'),
        },
    };

    const scanner = {
        video: scannerModalEl?.querySelector('.js-client-scanner-video'),
        wrap: scannerModalEl?.querySelector('.product-scanner-video-wrap'),
        status: scannerModalEl?.querySelector('.js-client-scanner-status'),
        camera: scannerModalEl?.querySelector('.js-client-scanner-camera'),
        start: scannerModalEl?.querySelector('.js-client-scanner-start'),
        stop: scannerModalEl?.querySelector('.js-client-scanner-stop'),
        file: scannerModalEl?.querySelector('.js-client-scanner-file'),
        active: false,
        stream: null,
        detector: null,
        timer: null,
        targetInput: null,
    };

    const state = {
        loadingList: false,
        requestToken: 0,
        detailRequestToken: 0,
        saleDetailToken: 0,
        creditDetailToken: 0,
        page: 1,
        perPage: 10,
        search: '',
        status: 'todos',
        debt: 'todos',
        rows: new Map(),
        selectedCustomerId: 0,
        detail: null,
        fullscreen: false,
        searchTimeout: null,
        options: null,
        initialFocus: String(root.dataset.initialFocus || 'resumen').trim().toLowerCase() || 'resumen',
        creditsState: 'todos',
        printSaleId: 0,
        printSaleLabel: '',
        printBusy: false,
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
        if (type === 'error') {
            window.alert(text);
        }
    };

    const confirmAction = async ({
        title,
        text,
        confirmButtonText = 'Confirmar',
        confirmButtonColor = '#2563eb',
        icon = 'warning',
    }) => {
        const alertApi = alerts();
        if (!alertApi?.confirm) {
            return window.confirm(`${title}\n\n${text}`);
        }

        const result = await alertApi.confirm({
            icon,
            title,
            text,
            showCancelButton: true,
            confirmButtonText,
            cancelButtonText: 'Cancelar',
            confirmButtonColor,
            cancelButtonColor: '#64748b',
        });

        return Boolean(result?.isConfirmed);
    };

    const confirmWithKeyword = async ({
        title,
        text,
        keyword = 'CONFIRMAR',
        confirmButtonText = 'Confirmar',
    }) => {
        const alertApi = alerts();
        if (!alertApi?.confirm) {
            const direct = window.prompt(`${title}\n\n${text}\n\nEscribe ${keyword} para continuar:`, '');
            return String(direct || '').trim() === keyword;
        }

        const result = await alertApi.confirm({
            icon: 'warning',
            title,
            text,
            input: 'text',
            inputLabel: `Escribe ${keyword} para continuar`,
            inputPlaceholder: keyword,
            showCancelButton: true,
            confirmButtonText,
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#b91c1c',
            cancelButtonColor: '#64748b',
            preConfirm: (value) => {
                if (String(value || '').trim() !== keyword) {
                    alertApi.showValidationMessage?.(`Debes escribir ${keyword} exactamente para continuar.`);
                    return false;
                }
                return true;
            },
        });

        return Boolean(result?.isConfirmed);
    };

    const e = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const n = (value, decimals = 0) => Number(value || 0).toLocaleString('es-VE', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    });

    const fmtMoney = (amount, currency = 'VES', decimals = 2) => `${currency} ${n(amount, decimals)}`;
    const fmtWholeDays = (value) => {
        const numeric = Number(value);
        if (!Number.isFinite(numeric)) {
            return '0';
        }

        return String(Math.max(0, Math.trunc(numeric)));
    };
    const trimText = (value) => String(value ?? '').trim();
    const normalizeDigits = (value) => String(value ?? '').replace(/\D+/g, '');

    const parseDate = (value) => {
        const raw = trimText(value);
        if (raw === '') return null;
        const parsed = new Date(raw.replace(' ', 'T'));
        return Number.isNaN(parsed.getTime()) ? null : parsed;
    };

    const fmtDateTime = (value) => {
        const parsed = parseDate(value);
        if (!parsed) return 'Sin fecha';
        return parsed.toLocaleString('es-VE', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    };

    const fmtDate = (value) => {
        const parsed = parseDate(value);
        if (!parsed) return 'Sin fecha';
        return parsed.toLocaleDateString('es-VE', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
        });
    };

    const routeWithId = (template, id) => String(template || '').replace('__id__', String(id));
    const routeWithTokens = (template, replacements) => Object.entries(replacements || {}).reduce(
        (acc, [token, value]) => acc.split(token).join(String(value)),
        String(template || '')
    );

    const isDetailModalOpen = () => detailModalEl instanceof HTMLElement && detailModalEl.classList.contains('show');
    const detailTabOrder = ['resumen', 'compras', 'creditos', 'pagos', 'ficha'];
    const sectionScopeToDetailTab = (scopeName) => ({
        sales: 'compras',
        credits: 'creditos',
        payments: 'pagos',
    }[String(scopeName || '').trim().toLowerCase()] || 'resumen');
    const normalizeDetailTab = (value) => {
        const normalized = String(value || '').trim().toLowerCase();
        return detailTabOrder.includes(normalized) ? normalized : 'resumen';
    };

    const isMobileCards = () => {
        const viewportWidth = Number(window.innerWidth || document.documentElement?.clientWidth || 0);
        const viewportHeight = Number(window.innerHeight || document.documentElement?.clientHeight || 0);
        const shortSide = Math.min(viewportWidth || 0, viewportHeight || 0);
        const coarsePointer = window.matchMedia('(pointer: coarse)').matches || window.matchMedia('(hover: none)').matches;
        return viewportWidth <= 992 || (coarsePointer && shortSide > 0 && shortSide <= 1024);
    };

    const normalizeSalePrintFormat = (value) => {
        const normalized = trimText(value).toLowerCase();
        if (['', '58', '58mm', 'thermal_58', 'ticket_58mm'].includes(normalized)) {
            return 'ticket_58mm';
        }
        if (['80', '80mm', 'thermal_80', 'ticket_80mm'].includes(normalized)) {
            return 'ticket_80mm';
        }
        if (['a4', 'pdf'].includes(normalized)) {
            return 'a4';
        }

        return 'ticket_58mm';
    };

    const isScannerSearchDevice = () => {
        const viewportWidth = Number(window.innerWidth || document.documentElement?.clientWidth || 0);
        const viewportHeight = Number(window.innerHeight || document.documentElement?.clientHeight || 0);
        const shortSide = Math.min(viewportWidth || 0, viewportHeight || 0);
        const coarsePointer = window.matchMedia('(pointer: coarse)').matches || window.matchMedia('(hover: none)').matches;
        const touchPoints = Number(navigator.maxTouchPoints || navigator.msMaxTouchPoints || 0);
        return (coarsePointer || touchPoints > 0) && shortSide > 0 && shortSide <= 1024;
    };

    const isInteractiveElement = (element) => element instanceof Element
        && Boolean(element.closest('button, a, input, select, textarea, label, [role="button"], .master-pagination'));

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

    const setPrintModalStatus = (message, stateName = 'info') => {
        if (!(salePrintUi.status instanceof HTMLElement)) return;
        const text = trimText(message);
        salePrintUi.status.textContent = text || 'Los tickets 58 mm y 80 mm solo se envian a la impresora termica activa del equipo. La vista previa del navegador se usa unicamente en A4.';
        salePrintUi.status.dataset.state = trimText(stateName) || 'info';
    };

    const syncPrintModalActions = () => {
        const printOptions = state.options?.print_options || {};
        const formatOptions = printOptions?.formats || {};
        salePrintUi.options.forEach((button) => {
            if (!(button instanceof HTMLButtonElement)) return;
            const format = normalizeSalePrintFormat(button.dataset.format || '');
            const config = formatOptions?.[format] || {};
            const isFormatEnabled = format === 'a4' || Boolean(config.enabled);
            const reason = trimText(config.reason || '');
            button.disabled = state.printBusy || Number(state.printSaleId || 0) <= 0 || !isFormatEnabled;
            button.classList.toggle('is-disabled', !isFormatEnabled);
            if (reason !== '') {
                button.setAttribute('title', reason);
                button.setAttribute('aria-label', reason);
            } else if (format === 'ticket_58mm') {
                button.setAttribute('title', 'Imprimir ticket 58 mm');
                button.setAttribute('aria-label', 'Imprimir ticket 58 mm');
            } else if (format === 'ticket_80mm') {
                button.setAttribute('title', 'Imprimir ticket 80 mm');
                button.setAttribute('aria-label', 'Imprimir ticket 80 mm');
            } else {
                button.setAttribute('title', 'Imprimir A4');
                button.setAttribute('aria-label', 'Imprimir A4');
            }
        });
    };

    const handlePrintingResult = (printing, fallbackMessage = 'No se pudo procesar la impresion del ticket.') => {
        if (!printing || typeof printing !== 'object') {
            return false;
        }

        const message = trimText(printing.message || fallbackMessage);
        const requestedFormat = normalizeSalePrintFormat(printing.requested_format || '');
        if (printing.requires_client && printing.url) {
            launchBrowserPrintFrame(
                String(printing.url),
                `clientes-sale-print-${Number(printing.sale_id || Date.now())}-${requestedFormat}`
            );
            if (message) {
                notify(requestedFormat === 'a4' ? 'success' : 'info', message);
            }
            return true;
        }

        if (printing.ok && printing.attempted) {
            if (message) {
                notify('success', message);
            }
            return true;
        }

        if (printing.attempted || printing.available) {
            notify('warning', message || fallbackMessage);
            return true;
        }

        return false;
    };

    const openSalePrintModal = (saleId, saleLabel = '') => {
        const normalizedSaleId = Number(saleId || 0);
        if (normalizedSaleId <= 0) return;

        state.printSaleId = normalizedSaleId;
        state.printSaleLabel = trimText(saleLabel || '');
        state.printBusy = false;

        if (salePrintUi.title instanceof HTMLElement) {
            salePrintUi.title.textContent = state.printSaleLabel !== ''
                ? `Imprimir ${state.printSaleLabel}`
                : 'Imprimir compra';
        }
        if (salePrintUi.caption instanceof HTMLElement) {
            salePrintUi.caption.textContent = state.printSaleLabel !== ''
                ? `Elige como quieres reimprimir ${state.printSaleLabel}.`
                : 'Elige como quieres reimprimir esta compra.';
        }

        setPrintModalStatus(trimText(state.options?.print_options?.message || ''));
        syncPrintModalActions();
        salePrintModal?.show();
    };

    const submitSalePrint = async (format) => {
        const saleId = Number(state.printSaleId || 0);
        const normalizedFormat = normalizeSalePrintFormat(format);
        if (saleId <= 0 || trimText(urls.salePrint) === '') return;

        state.printBusy = true;
        syncPrintModalActions();
        setPrintModalStatus('Preparando impresion...', 'info');

        try {
            const response = await fetch(routeWithId(urls.salePrint, saleId), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    format: normalizedFormat,
                }),
            });

            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                throw new Error(trimText(payload?.message || 'No se pudo procesar la impresion.'));
            }

            const printing = payload?.data?.printing || null;
            const handled = handlePrintingResult(printing, 'No se pudo procesar la impresion del ticket.');
            setPrintModalStatus(
                trimText(printing?.message || payload?.message || (handled ? 'Impresion preparada.' : 'No se pudo procesar la impresion.')),
                handled ? (normalizedFormat === 'a4' ? 'success' : 'info') : 'error'
            );

            if (handled) {
                window.setTimeout(() => salePrintModal?.hide(), 180);
            }
        } catch (error) {
            const message = error instanceof Error && trimText(error.message) !== ''
                ? error.message
                : 'No se pudo procesar la impresion del ticket.';
            setPrintModalStatus(message, 'error');
            notify('error', message);
        } finally {
            state.printBusy = false;
            syncPrintModalActions();
        }
    };

    const paginationMarkup = (meta, scopeName) => {
        const current = Number(meta?.current_page || 1);
        const last = Number(meta?.last_page || 1);
        if (last <= 1) {
            return '';
        }

        const start = Math.max(1, current - 2);
        const end = Math.min(last, current + 2);
        const pages = [];
        for (let page = start; page <= end; page += 1) {
            pages.push(`
                <button type="button" class="master-page-btn ${page === current ? 'is-active' : ''}" data-pagination-scope="${e(scopeName)}" data-page="${page}">
                    ${page}
                </button>
            `);
        }

        return `
            <button type="button" class="master-page-btn" data-pagination-scope="${e(scopeName)}" data-page="${Math.max(1, current - 1)}" ${current <= 1 ? 'disabled' : ''} aria-label="Pagina anterior">
                <i class="bi bi-chevron-left" aria-hidden="true"></i>
            </button>
            ${pages.join('')}
            <button type="button" class="master-page-btn" data-pagination-scope="${e(scopeName)}" data-page="${Math.min(last, current + 1)}" ${current >= last ? 'disabled' : ''} aria-label="Pagina siguiente">
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </button>
            <span class="master-page-info">Pagina ${current} de ${last}</span>
        `;
    };

    const buildCustomerStatusMarkup = (row) => `
        <span class="table-status ${e(row?.estado_badge || 'is-neutral')}">${e(row?.estado_label || 'Sin estado')}</span>
    `;

    const buildPhoneHref = (value) => {
        const digits = normalizeDigits(value);
        return digits !== '' ? `tel:${digits}` : '';
    };

    const buildMailHref = (value) => {
        const text = trimText(value);
        return text !== '' ? `mailto:${text}` : '';
    };

    const renderDetailEmpty = (message = 'Selecciona un cliente para ver su historial.') => {
        if (ui.detailEmpty instanceof HTMLElement) {
            ui.detailEmpty.classList.remove('d-none');
            ui.detailEmpty.querySelector('p')?.replaceChildren(document.createTextNode(message));
        }
        ui.detailShell?.classList.add('d-none');
        if (ui.detailHeader instanceof HTMLElement) ui.detailHeader.innerHTML = '';
        if (ui.detailBody instanceof HTMLElement) ui.detailBody.innerHTML = '';
        if (detailModalUi.header instanceof HTMLElement) detailModalUi.header.innerHTML = '';
        if (detailModalUi.body instanceof HTMLElement) detailModalUi.body.innerHTML = '';
    };

    const syncSummary = (summary) => {
        if (ui.kpiTotal instanceof HTMLElement) {
            ui.kpiTotal.textContent = n(summary?.total_clientes || 0, 0);
        }
        if (ui.kpiActive instanceof HTMLElement) {
            ui.kpiActive.textContent = n(summary?.clientes_activos || 0, 0);
        }
        if (ui.kpiCredit instanceof HTMLElement) {
            ui.kpiCredit.textContent = n(summary?.clientes_con_credito || 0, 0);
        }
        if (ui.kpiBalance instanceof HTMLElement) {
            ui.kpiBalance.textContent = fmtMoney(summary?.saldo_pendiente_usd || 0, 'USD');
        }
    };

    const setTableLoading = () => {
        if (ui.tbody instanceof HTMLElement) {
            ui.tbody.innerHTML = '<tr><td colspan="6" class="py-4 text-muted">Cargando clientes...</td></tr>';
        }
        if (ui.mobileCards instanceof HTMLElement) {
            ui.mobileCards.innerHTML = '<div class="products-mobile-empty">Cargando clientes...</div>';
        }
    };

    const renderListTable = (rows) => {
        if (!(ui.tbody instanceof HTMLElement)) return;

        if (!rows.length) {
            ui.tbody.innerHTML = '<tr><td colspan="6" class="py-4 text-muted">No hay clientes para mostrar.</td></tr>';
            return;
        }

        ui.tbody.innerHTML = rows.map((row) => {
            const isSelected = Number(row.id || 0) === Number(state.selectedCustomerId || 0);
            const phoneHref = buildPhoneHref(row.telefono);
            const mailHref = buildMailHref(row.email);

            return `
                <tr class="clientes-table-row ${isSelected ? 'is-selected' : ''}" data-id="${row.id}" data-selected="${isSelected ? '1' : '0'}">
                    <td>
                        <div class="clientes-row-title">${e(row.razon_social)}</div>
                        <div class="clientes-row-meta">
                            <span class="master-code-chip"><i class="bi bi-upc-scan" aria-hidden="true"></i>${e(row.rif || 'Sin documento')}</span>
                            ${buildCustomerStatusMarkup(row)}
                        </div>
                    </td>
                    <td>
                        <div class="clientes-row-contact">
                            ${row.telefono ? `<a class="clientes-contact-link" href="${e(row.whatsapp_url || phoneHref || '#')}" ${row.whatsapp_url ? 'target="_blank" rel="noopener noreferrer"' : 'target="_top"'}>${e(row.telefono)}</a>` : '<span class="text-muted">Sin telefono</span>'}
                            ${row.email ? `<a class="clientes-contact-mail" href="${e(mailHref)}" target="_top">${e(row.email)}</a>` : ''}
                        </div>
                    </td>
                    <td>
                        <div class="clientes-row-title">${n(row.ventas_count || 0, 0)} compras</div>
                        <div class="clientes-row-meta">${fmtMoney(row.total_facturado || 0, 'VES')}</div>
                    </td>
                    <td>
                        <div class="clientes-row-title">${n(row.creditos_abiertos_count || 0, 0)} vigentes</div>
                        <div class="clientes-row-meta">${fmtMoney(row.saldo_pendiente || 0, 'USD')}</div>
                    </td>
                    <td>
                        <div class="clientes-row-title">${row.ultimo_pago_at ? fmtDateTime(row.ultimo_pago_at) : 'Sin pagos'}</div>
                        <div class="clientes-row-meta">
                            ${(row.dias_desde_ultimo_pago ?? null) !== null
                                ? `${e(fmtWholeDays(row.dias_desde_ultimo_pago))} dias`
                                : (row.ultima_compra_at ? `Ult. compra ${e(fmtDate(row.ultima_compra_at))}` : 'Sin actividad')}
                        </div>
                    </td>
                    <td class="text-end master-actions-col">
                        <button type="button" class="btn btn-sm master-action-btn master-action-btn-view js-client-view" data-id="${row.id}" title="Ver cliente" aria-label="Ver cliente">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-client-edit" data-id="${row.id}" title="Editar cliente" aria-label="Editar cliente">
                            <i class="bi bi-pencil-square" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="btn btn-sm master-action-btn ${row.activo ? 'master-action-btn-delete' : 'clientes-action-btn-restore'} js-client-state" data-id="${row.id}" data-active="${row.activo ? '1' : '0'}" title="${row.activo ? 'Desactivar cliente' : 'Reactivar cliente'}" aria-label="${row.activo ? 'Desactivar cliente' : 'Reactivar cliente'}">
                            <i class="bi ${row.activo ? 'bi-person-dash' : 'bi-person-check'}" aria-hidden="true"></i>
                        </button>
                        ${row.whatsapp_available
                            ? `<a class="btn btn-sm master-action-btn clientes-action-btn-whatsapp" href="${e(row.whatsapp_url)}" target="_blank" rel="noopener noreferrer" title="Escribir por WhatsApp" aria-label="Escribir por WhatsApp"><i class="bi bi-whatsapp" aria-hidden="true"></i></a>`
                            : ''}
                    </td>
                </tr>
            `;
        }).join('');
    };

    const renderListCards = (rows) => {
        if (!(ui.mobileCards instanceof HTMLElement)) return;

        if (!rows.length) {
            ui.mobileCards.innerHTML = '<div class="products-mobile-empty">No hay clientes para mostrar.</div>';
            return;
        }

        ui.mobileCards.innerHTML = rows.map((row) => `
            <article class="products-mobile-card clientes-mobile-card ${Number(row.id || 0) === Number(state.selectedCustomerId || 0) ? 'is-selected' : ''}" data-id="${row.id}">
                <div class="products-mobile-card-head">
                    ${buildCustomerStatusMarkup(row)}
                    <span class="products-mobile-meta"><i class="bi bi-clock-history" aria-hidden="true"></i>${e(row.ultimo_pago_at ? fmtDate(row.ultimo_pago_at) : (row.ultima_compra_at ? fmtDate(row.ultima_compra_at) : 'Sin actividad'))}</span>
                </div>
                <p class="products-mobile-title mb-1">${e(row.razon_social)}</p>
                <p class="products-mobile-meta mb-2"><i class="bi bi-upc-scan" aria-hidden="true"></i>${e(row.rif || 'Sin documento')}</p>
                <div class="clientes-mobile-summary">
                    <span class="products-mobile-chip"><i class="bi bi-bag-check" aria-hidden="true"></i>${e(String(row.ventas_count || 0))} compras</span>
                    <span class="products-mobile-chip"><i class="bi bi-cash-stack" aria-hidden="true"></i>${e(fmtMoney(row.total_facturado || 0, 'VES'))}</span>
                    <span class="products-mobile-chip"><i class="bi bi-credit-card-2-front" aria-hidden="true"></i>${e(String(row.creditos_abiertos_count || 0))} creditos</span>
                    <span class="products-mobile-chip"><i class="bi bi-exclamation-circle" aria-hidden="true"></i>${e(fmtMoney(row.saldo_pendiente || 0, 'USD'))}</span>
                </div>
                <div class="clientes-mobile-contact">
                    ${row.telefono ? `<a href="${e(row.whatsapp_url || buildPhoneHref(row.telefono) || '#')}" ${row.whatsapp_url ? 'target="_blank" rel="noopener noreferrer"' : 'target="_top"'} class="clientes-contact-link"><i class="bi bi-telephone-fill" aria-hidden="true"></i>${e(row.telefono)}</a>` : '<span class="text-muted">Sin telefono registrado</span>'}
                </div>
                <div class="master-mobile-card-actions">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-view js-client-view" data-id="${row.id}" title="Ver cliente" aria-label="Ver cliente">
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-client-edit" data-id="${row.id}" title="Editar cliente" aria-label="Editar cliente">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn ${row.activo ? 'master-action-btn-delete' : 'clientes-action-btn-restore'} js-client-state" data-id="${row.id}" data-active="${row.activo ? '1' : '0'}" title="${row.activo ? 'Desactivar cliente' : 'Reactivar cliente'}" aria-label="${row.activo ? 'Desactivar cliente' : 'Reactivar cliente'}">
                        <i class="bi ${row.activo ? 'bi-person-dash' : 'bi-person-check'}" aria-hidden="true"></i>
                    </button>
                    ${row.whatsapp_available
                        ? `<a class="btn btn-sm master-action-btn clientes-action-btn-whatsapp" href="${e(row.whatsapp_url)}" target="_blank" rel="noopener noreferrer" title="Escribir por WhatsApp" aria-label="Escribir por WhatsApp"><i class="bi bi-whatsapp" aria-hidden="true"></i></a>`
                        : ''}
                </div>
            </article>
        `).join('');
    };

    const renderSectionCards = (rows, type) => {
        if (!Array.isArray(rows) || !rows.length) {
            return `<div class="clientes-section-empty">No hay registros en esta seccion.</div>`;
        }

        if (type === 'sales') {
            return rows.map((row) => `
                <article class="clientes-history-card">
                    <div class="clientes-history-card-head">
                        <div>
                            <strong>${e(row.documento_numero || ('#' + row.id))}</strong>
                            <span class="clientes-history-meta">${e(fmtDateTime(row.fecha))}</span>
                        </div>
                        <span class="table-status ${e(row.estado_badge || 'is-neutral')}">${e(row.estado_label || row.estado || 'Sin estado')}</span>
                    </div>
                    <div class="clientes-history-grid">
                        <span><strong>Total:</strong> ${e(fmtMoney(row.total || 0, row.moneda || 'VES'))}</span>
                        <span><strong>Items:</strong> ${e(String(row.items_count || 0))}</span>
                        <span><strong>Pagos:</strong> ${e(String(row.payments_count || 0))}</span>
                        <span><strong>Sucursal:</strong> ${e(row.sucursal_label || 'Sin sucursal')}</span>
                    </div>
                    ${row.has_credit ? `<div class="clientes-history-inline-note"><i class="bi bi-credit-card-2-front" aria-hidden="true"></i>Credito ${e(String(row.credito_estado || '').toLowerCase())} | saldo ${e(fmtMoney(row.credito_saldo_usd || 0, 'USD'))}</div>` : ''}
                    <div class="clientes-history-actions">
                        <button type="button" class="btn btn-sm master-action-btn master-action-btn-view js-client-sale-detail" data-sale-id="${row.id}" title="Ver detalle de compra" aria-label="Ver detalle de compra">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-client-sale-payments" data-sale-id="${row.id}" title="Ver pagos de la compra" aria-label="Ver pagos de la compra">
                            <i class="bi bi-cash-stack" aria-hidden="true"></i>
                        </button>
                        ${row.can_print
                            ? `<button type="button" class="btn btn-sm master-action-btn master-action-btn-print js-client-sale-print" data-sale-id="${row.id}" data-sale-doc="${e(row.documento_numero || ('#' + row.id))}" title="Reimprimir ticket" aria-label="Reimprimir ticket"><i class="bi bi-printer" aria-hidden="true"></i></button>`
                            : ''}
                    </div>
                </article>
            `).join('');
        }

        if (type === 'credits') {
            return rows.map((row) => `
                <article class="clientes-history-card clientes-credit-card">
                    <div class="clientes-history-card-head">
                        <div>
                            <strong>${e(row.documento_numero || ('Credito #' + row.id))}</strong>
                            <span class="clientes-history-meta">${e(fmtDateTime(row.emitida_en || row.venta_fecha))}</span>
                        </div>
                        <span class="table-status ${e(row.estado_badge || 'is-warning')}">${e(row.estado_label || row.estado || 'Vigente')}</span>
                    </div>
                    <div class="clientes-history-grid">
                        <span><strong>Total:</strong> ${e(fmtMoney(row.total_usd || 0, 'USD'))}</span>
                        <span><strong>Abonado:</strong> ${e(fmtMoney(row.abonado_usd || 0, 'USD'))}</span>
                        <span><strong>Saldo:</strong> ${e(fmtMoney(row.saldo_usd || 0, 'USD'))}</span>
                        <span><strong>Abonos:</strong> ${e(String(row.abonos_count || 0))}</span>
                    </div>
                    <div class="clientes-history-inline-note">
                        <i class="bi bi-stopwatch" aria-hidden="true"></i>
                        ${row.dias_desde_ultimo_pago !== null
                            ? `${e(fmtWholeDays(row.dias_desde_ultimo_pago))} dias desde el ultimo abono`
                            : (row.pagada_en ? `Pagado ${e(fmtDate(row.pagada_en))}` : 'Sin abonos registrados')}
                    </div>
                    <div class="clientes-history-actions">
                        <button type="button" class="btn btn-sm master-action-btn master-action-btn-view js-client-credit-detail" data-credit-id="${row.id}" title="Ver detalle del credito" aria-label="Ver detalle del credito">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                        ${row.whatsapp_available
                            ? `<a class="btn btn-sm master-action-btn clientes-action-btn-whatsapp" href="${e(row.whatsapp_url)}" target="_blank" rel="noopener noreferrer" title="Escribir por WhatsApp" aria-label="Escribir por WhatsApp"><i class="bi bi-whatsapp" aria-hidden="true"></i></a>`
                            : ''}
                    </div>
                </article>
            `).join('');
        }

        return rows.map((row) => `
            <article class="clientes-history-card clientes-payment-card">
                <div class="clientes-history-card-head">
                    <div>
                        <strong>${e(row.documento_numero || 'Movimiento')}</strong>
                        <span class="clientes-history-meta">${e(fmtDateTime(row.fecha))}</span>
                    </div>
                    <span class="table-status ${e(row.badge || 'is-neutral')}">${e(row.tipo_label || 'Pago')}</span>
                </div>
                <div class="clientes-history-grid">
                    <span><strong>Metodo:</strong> ${e(row.metodo_pago || 'Pago')}</span>
                    <span><strong>Monto:</strong> ${e(fmtMoney(row.monto || 0, row.moneda || 'VES'))}</span>
                    ${row.monto_usd_equivalente !== null ? `<span><strong>Equiv. USD:</strong> ${e(fmtMoney(row.monto_usd_equivalente || 0, 'USD'))}</span>` : '<span></span>'}
                    <span><strong>Referencia:</strong> ${e(row.referencia || 'N/D')}</span>
                </div>
                <div class="clientes-history-actions">
                    ${row.source_type === 'credito_abono'
                        ? `<button type="button" class="btn btn-sm master-action-btn master-action-btn-view js-client-credit-detail" data-credit-id="${row.credito_id}" title="Ver credito relacionado" aria-label="Ver credito relacionado"><i class="bi bi-eye" aria-hidden="true"></i></button>`
                        : `<button type="button" class="btn btn-sm master-action-btn master-action-btn-view js-client-sale-detail" data-sale-id="${row.venta_id}" title="Ver compra relacionada" aria-label="Ver compra relacionada"><i class="bi bi-eye" aria-hidden="true"></i></button>`}
                </div>
            </article>
        `).join('');
    };

    const renderFichaSection = (customer) => `
        <section class="clientes-detail-section" data-detail-section="ficha">
            <div class="clientes-detail-section-head">
                <div>
                    <p class="page-kicker mb-1">Ficha</p>
                    <h3 class="mb-0">Datos del cliente</h3>
                </div>
                <button type="button" class="btn page-btn-primary btn-icon-only js-client-edit-current" title="Editar cliente" aria-label="Editar cliente">
                    <i class="bi bi-pencil-square" aria-hidden="true"></i>
                </button>
            </div>
            <div class="clientes-ficha-grid">
                <article class="clientes-ficha-item">
                    <span>Documento</span>
                    <strong>${e(customer.rif || 'Sin documento')}</strong>
                </article>
                <article class="clientes-ficha-item">
                    <span>Tipo</span>
                    <strong>${e(customer.tipo_label || 'Cliente final')}</strong>
                </article>
                <article class="clientes-ficha-item">
                    <span>Telefono</span>
                    <strong>${e(customer.telefono || 'Sin telefono')}</strong>
                </article>
                <article class="clientes-ficha-item">
                    <span>Correo</span>
                    <strong>${e(customer.email || 'Sin correo')}</strong>
                </article>
                <article class="clientes-ficha-item">
                    <span>Limite de credito</span>
                    <strong>${e(fmtMoney(customer.limite_credito || 0, 'USD'))}</strong>
                </article>
                <article class="clientes-ficha-item">
                    <span>Sucursal</span>
                    <strong>${e(customer.sucursal_label || 'Todas')}</strong>
                </article>
                <article class="clientes-ficha-item clientes-ficha-item-wide">
                    <span>Direccion fiscal</span>
                    <strong>${e(customer.direccion_fiscal || 'Sin direccion registrada')}</strong>
                </article>
            </div>
        </section>
    `;

    const renderSummarySection = (summary) => `
        <section class="clientes-detail-section clientes-detail-summary-pane">
            <div class="clientes-detail-section-head">
                <div>
                    <p class="page-kicker mb-1">Resumen</p>
                    <h3 class="mb-0">Vista comercial del cliente</h3>
                </div>
            </div>
            <div class="clientes-summary-grid">
                <article class="clientes-summary-card">
                    <span>Compras emitidas</span>
                    <strong>${e(String(summary.sales_count || 0))}</strong>
                    <small>${e(fmtMoney(summary.total_facturado || 0, 'VES'))}</small>
                </article>
                <article class="clientes-summary-card">
                    <span>Creditos vigentes</span>
                    <strong>${e(String(summary.creditos_abiertos_count || 0))}</strong>
                    <small>${e(fmtMoney(summary.saldo_pendiente || 0, 'USD'))}</small>
                </article>
                <article class="clientes-summary-card">
                    <span>Abonado a credito</span>
                    <strong>${e(fmtMoney(summary.abonado_credito_usd || 0, 'USD'))}</strong>
                    <small>Total credito ${e(fmtMoney(summary.total_credito_usd || 0, 'USD'))}</small>
                </article>
                <article class="clientes-summary-card">
                    <span>Ultimo pago</span>
                    <strong>${e(summary.ultimo_pago_at ? fmtDate(summary.ultimo_pago_at) : 'Sin pagos')}</strong>
                    <small>${summary.dias_desde_ultimo_pago !== null ? `${e(fmtWholeDays(summary.dias_desde_ultimo_pago))} dias` : (summary.ultima_compra_at ? `Ult. compra ${e(fmtDate(summary.ultima_compra_at))}` : 'Sin actividad')}</small>
                </article>
            </div>
        </section>
    `;

    const renderDetailHeader = (customer) => {
        const whatsappAction = customer.whatsapp_available
            ? `<a class="btn btn-sm master-action-btn clientes-action-btn-whatsapp" href="${e(customer.whatsapp_url)}" target="_blank" rel="noopener noreferrer" title="Escribir por WhatsApp" aria-label="Escribir por WhatsApp"><i class="bi bi-whatsapp" aria-hidden="true"></i></a>`
            : '';
        const phoneHref = buildPhoneHref(customer.telefono);
        const mailHref = buildMailHref(customer.email);

        return `
            <div class="clientes-detail-hero">
                <div class="clientes-detail-hero-main">
                    <div class="clientes-detail-hero-copy">
                        <div class="clientes-detail-hero-top">
                            <span class="page-kicker mb-1">Cliente</span>
                            ${buildCustomerStatusMarkup(customer)}
                        </div>
                        <h2 class="clientes-detail-name">${e(customer.razon_social || 'Cliente')}</h2>
                        <div class="clientes-detail-meta">
                            <span class="master-code-chip"><i class="bi bi-upc-scan" aria-hidden="true"></i>${e(customer.rif || 'Sin documento')}</span>
                            ${customer.telefono ? `<a class="clientes-detail-chip" href="${e(customer.whatsapp_url || phoneHref || '#')}" ${customer.whatsapp_url ? 'target="_blank" rel="noopener noreferrer"' : 'target="_top'}"><i class="bi bi-telephone-fill" aria-hidden="true"></i>${e(customer.telefono)}</a>` : ''}
                            ${customer.email ? `<a class="clientes-detail-chip" href="${e(mailHref)}" target="_top"><i class="bi bi-envelope-fill" aria-hidden="true"></i>${e(customer.email)}</a>` : ''}
                            ${customer.sucursal_label ? `<span class="clientes-detail-chip"><i class="bi bi-building" aria-hidden="true"></i>${e(customer.sucursal_label)}</span>` : ''}
                        </div>
                    </div>

                    <div class="clientes-detail-actions">
                        <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-client-edit-current" title="Editar cliente" aria-label="Editar cliente">
                            <i class="bi bi-pencil-square" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="btn btn-sm master-action-btn ${customer.activo ? 'master-action-btn-delete' : 'clientes-action-btn-restore'} js-client-toggle-current" data-id="${customer.id}" data-active="${customer.activo ? '1' : '0'}" title="${customer.activo ? 'Desactivar cliente' : 'Reactivar cliente'}" aria-label="${customer.activo ? 'Desactivar cliente' : 'Reactivar cliente'}">
                            <i class="bi ${customer.activo ? 'bi-person-dash' : 'bi-person-check'}" aria-hidden="true"></i>
                        </button>
                        ${whatsappAction}
                    </div>
                </div>
            </div>
        `;
    };

    const renderDetailBody = (detail) => {
        const customer = detail?.customer || {};
        const summary = detail?.summary || {};
        const salesSection = detail?.sections?.sales || { rows: [], pagination: {} };
        const creditsSection = detail?.sections?.credits || { rows: [], pagination: {}, estado: 'todos' };
        const paymentsSection = detail?.sections?.payments || { rows: [], pagination: {} };
        const activeTab = normalizeDetailTab(state.initialFocus);
        const tabButton = (key, label, icon) => `
            <li class="nav-item" role="presentation">
                <button
                    type="button"
                    class="nav-link js-client-detail-tab ${activeTab === key ? 'active' : ''}"
                    data-tab="${key}"
                    aria-selected="${activeTab === key ? 'true' : 'false'}"
                >
                    <i class="bi ${icon}" aria-hidden="true"></i>
                    <span>${label}</span>
                </button>
            </li>
        `;
        const paneClass = (key) => `tab-pane fade clientes-detail-tab-pane ${activeTab === key ? 'show active' : ''}`;

        return `
            <div class="clientes-detail-tabs-shell">
                <div class="product-form-tabs-wrap clientes-detail-tabs-wrap">
                    <ul class="nav nav-tabs product-form-tabs clientes-detail-tabs" role="tablist" aria-label="Secciones del cliente">
                        ${tabButton('resumen', 'Resumen', 'bi-grid')}
                        ${tabButton('compras', 'Compras', 'bi-bag')}
                        ${tabButton('creditos', 'Creditos', 'bi-credit-card-2-front')}
                        ${tabButton('pagos', 'Pagos', 'bi-cash-stack')}
                        ${tabButton('ficha', 'Ficha', 'bi-person-vcard')}
                    </ul>
                </div>
                <div class="tab-content product-form-tab-content clientes-detail-tab-content">
                    <section class="${paneClass('resumen')}" data-client-detail-tab-panel="resumen">
                        <div class="clientes-detail-tab-pane-scroll">
                            ${renderSummarySection(summary)}
                        </div>
                    </section>
                    <section class="${paneClass('compras')}" data-client-detail-tab-panel="compras">
                        <div class="clientes-detail-tab-pane-scroll">
                            <div class="clientes-detail-section-head">
                                <div>
                                    <p class="page-kicker mb-1">Compras</p>
                                    <h3 class="mb-0">Historial de compras del cliente</h3>
                                </div>
                            </div>
                            <div class="clientes-section-stack">
                                ${renderSectionCards(salesSection.rows || [], 'sales')}
                            </div>
                            <div class="master-pagination clientes-section-pagination js-client-section-pagination" data-scope="sales">
                                ${paginationMarkup(salesSection.pagination || {}, 'sales')}
                            </div>
                        </div>
                    </section>
                    <section class="${paneClass('creditos')}" data-client-detail-tab-panel="creditos">
                        <div class="clientes-detail-tab-pane-scroll">
                            <div class="clientes-detail-section-head">
                                <div>
                                    <p class="page-kicker mb-1">Creditos</p>
                                    <h3 class="mb-0">Vigentes, pagados y anulados</h3>
                                </div>
                                <div class="clientes-filter-pills" role="group" aria-label="Filtrar creditos">
                                    ${['todos', 'vigente', 'pagado', 'anulada'].map((status) => `
                                        <button type="button" class="clientes-filter-pill ${status === (creditsSection.estado || 'todos') ? 'is-active' : ''} js-client-credit-filter" data-status="${status}">
                                            ${status === 'todos' ? 'Todos' : (status === 'vigente' ? 'Vigentes' : (status === 'pagado' ? 'Pagados' : 'Anulados'))}
                                        </button>
                                    `).join('')}
                                </div>
                            </div>
                            <div class="clientes-section-stack">
                                ${renderSectionCards(creditsSection.rows || [], 'credits')}
                            </div>
                            <div class="master-pagination clientes-section-pagination js-client-section-pagination" data-scope="credits">
                                ${paginationMarkup(creditsSection.pagination || {}, 'credits')}
                            </div>
                        </div>
                    </section>
                    <section class="${paneClass('pagos')}" data-client-detail-tab-panel="pagos">
                        <div class="clientes-detail-tab-pane-scroll">
                            <div class="clientes-detail-section-head">
                                <div>
                                    <p class="page-kicker mb-1">Pagos y Abonos</p>
                                    <h3 class="mb-0">Linea de tiempo de cobranzas</h3>
                                </div>
                            </div>
                            <div class="clientes-section-stack">
                                ${renderSectionCards(paymentsSection.rows || [], 'payments')}
                            </div>
                            <div class="master-pagination clientes-section-pagination js-client-section-pagination" data-scope="payments">
                                ${paginationMarkup(paymentsSection.pagination || {}, 'payments')}
                            </div>
                        </div>
                    </section>
                    <section class="${paneClass('ficha')}" data-client-detail-tab-panel="ficha">
                        <div class="clientes-detail-tab-pane-scroll">
                            ${renderFichaSection(customer)}
                        </div>
                    </section>
                </div>
            </div>
        `;
    };

    const renderCurrentDetail = ({ openModal = false } = {}) => {
        const detail = state.detail;
        if (!detail || typeof detail !== 'object') {
            renderDetailEmpty();
            return;
        }

        const headerMarkup = renderDetailHeader(detail.customer || {});
        const bodyMarkup = renderDetailBody(detail);

        if (ui.detailEmpty instanceof HTMLElement) {
            ui.detailEmpty.classList.add('d-none');
        }
        if (ui.detailShell instanceof HTMLElement) {
            ui.detailShell.classList.remove('d-none');
        }
        if (ui.detailHeader instanceof HTMLElement) {
            ui.detailHeader.innerHTML = headerMarkup;
        }
        if (ui.detailBody instanceof HTMLElement) {
            ui.detailBody.innerHTML = bodyMarkup;
        }

        if (detailModalUi.title instanceof HTMLElement) {
            detailModalUi.title.textContent = trimText(detail?.customer?.razon_social || 'Cliente 360');
        }
        if (detailModalUi.header instanceof HTMLElement) {
            detailModalUi.header.innerHTML = headerMarkup;
        }
        if (detailModalUi.body instanceof HTMLElement) {
            detailModalUi.body.innerHTML = bodyMarkup;
        }

        if (openModal && detailModal) {
            detailModal.show();
        }

        window.requestAnimationFrame(() => {
            syncSelectedRows();
            if (isDetailModalOpen()) {
                setDetailTab(state.initialFocus);
            }
        });
    };

    const setDetailTab = (section) => {
        const nextTab = normalizeDetailTab(section);
        state.initialFocus = nextTab;

        [ui.detailBody, detailModalUi.body].forEach((container) => {
            if (!(container instanceof HTMLElement)) return;

            container.querySelectorAll('.js-client-detail-tab[data-tab]').forEach((button) => {
                if (!(button instanceof HTMLButtonElement)) return;
                const isActive = trimText(button.dataset.tab || '') === nextTab;
                button.classList.toggle('active', isActive);
                button.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });

            container.querySelectorAll('[data-client-detail-tab-panel]').forEach((panel) => {
                if (!(panel instanceof HTMLElement)) return;
                const isActive = trimText(panel.dataset.clientDetailTabPanel || '') === nextTab;
                panel.classList.toggle('show', isActive);
                panel.classList.toggle('active', isActive);
            });

            container.scrollTo?.({ top: 0, behavior: 'auto' });
            const paneScroller = container.querySelector(`.clientes-detail-tab-pane.show.active .clientes-detail-tab-pane-scroll`);
            if (paneScroller instanceof HTMLElement) {
                paneScroller.scrollTo({ top: 0, behavior: 'auto' });
            }
        });
    };

    const syncSelectedRows = () => {
        const rows = root.querySelectorAll('[data-id]');
        rows.forEach((node) => {
            if (!(node instanceof HTMLElement)) return;
            if (!node.matches('.clientes-table-row, .clientes-mobile-card')) return;
            const isSelected = Number(node.dataset.id || 0) === Number(state.selectedCustomerId || 0);
            node.classList.toggle('is-selected', isSelected);
            node.dataset.selected = isSelected ? '1' : '0';
        });
    };

    const selectCustomer = (customerId) => {
        const id = Number(customerId || 0);
        state.selectedCustomerId = id > 0 ? id : 0;
        syncSelectedRows();
    };

    const syncBranchOptions = () => {
        if (!(form.branch instanceof HTMLSelectElement)) return;
        const branches = Array.isArray(state.options?.sucursales) ? state.options.sucursales : [];
        form.branch.innerHTML = ['<option value="">Todas</option>']
            .concat(branches.map((branch) => `<option value="${Number(branch.id || 0)}">${e(branch.label || branch.nombre || 'Sucursal')}</option>`))
            .join('');
    };

    const formFieldByErrorKey = (key) => ({
        rif: form.rif,
        razon_social: form.name,
        telefono: form.phone,
        email: form.email,
        tipo: form.type,
        limite_credito: form.limit,
        sucursal_id: form.branch,
        direccion_fiscal: form.address,
        activo: form.active,
    }[key] || null);

    const loadOptions = async () => {
        if (!urls.options) return;
        try {
            const response = await fetch(urls.options, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            if (!response.ok) {
                throw new Error('options_error');
            }
            const payload = await response.json();
            state.options = payload?.data || {};
            syncBranchOptions();
        } catch {
            state.options = { sucursales: [] };
            syncBranchOptions();
        }
    };

    const loadList = async ({ preservePage = true, forceDetail = false } = {}) => {
        state.requestToken += 1;
        const token = state.requestToken;
        state.loadingList = true;
        setTableLoading();

        try {
            const params = new URLSearchParams();
            params.set('page', String(state.page));
            params.set('per_page', String(state.perPage));
            if (state.search) params.set('q', state.search);
            if (state.status) params.set('estado', state.status);
            if (state.debt) params.set('deuda', state.debt);

            const response = await fetch(`${urls.list}?${params.toString()}`, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            if (!response.ok) {
                throw new Error('list_error');
            }
            const payload = await response.json();
            if (token !== state.requestToken) return;

            const rows = Array.isArray(payload.rows) ? payload.rows : [];
            state.rows = new Map(rows.map((row) => [Number(row.id || 0), row]));
            renderListTable(rows);
            renderListCards(rows);
            syncSummary(payload.summary || {});

            if (ui.pagination instanceof HTMLElement) {
                ui.pagination.innerHTML = paginationMarkup(payload.pagination || {}, 'list');
            }

            const currentSelection = Number(state.selectedCustomerId || 0);
            const hasCurrentSelection = currentSelection > 0 && state.rows.has(currentSelection);
            if (!rows.length) {
                state.selectedCustomerId = 0;
                state.detail = null;
                renderDetailEmpty('No hay clientes que coincidan con los filtros actuales.');
            } else if (!hasCurrentSelection) {
                state.selectedCustomerId = 0;
                if (isDetailModalOpen()) {
                    detailModal?.hide();
                }
                syncSelectedRows();
            } else if (isDetailModalOpen() && (forceDetail || !state.detail || Number(state.detail?.customer?.id || 0) !== currentSelection)) {
                await loadCustomerDetail(currentSelection, { forceReload: true, openModal: true });
            } else {
                syncSelectedRows();
            }
        } catch {
            if (ui.tbody instanceof HTMLElement) {
                ui.tbody.innerHTML = '<tr><td colspan="6" class="py-4 text-danger">Error cargando clientes.</td></tr>';
            }
            if (ui.mobileCards instanceof HTMLElement) {
                ui.mobileCards.innerHTML = '<div class="products-mobile-empty text-danger">Error cargando clientes.</div>';
            }
            if (ui.pagination instanceof HTMLElement) {
                ui.pagination.innerHTML = '';
            }
            syncSummary({});
        } finally {
            state.loadingList = false;
        }
    };

    const loadCustomerDetail = async (customerId, { forceReload = false, openModal = false } = {}) => {
        const id = Number(customerId || 0);
        if (id <= 0 || !urls.show) return;

        if (!forceReload && Number(state.detail?.customer?.id || 0) === id) {
            renderCurrentDetail({ openModal });
            return;
        }

        state.detailRequestToken += 1;
        const token = state.detailRequestToken;
        state.selectedCustomerId = id;
        syncSelectedRows();

        if (ui.detailEmpty instanceof HTMLElement) {
            ui.detailEmpty.classList.remove('d-none');
            const message = ui.detailEmpty.querySelector('p');
            if (message instanceof HTMLElement) {
                message.textContent = 'Cargando detalle del cliente seleccionado...';
            }
        }

        try {
            const response = await fetch(routeWithId(urls.show, id), {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            if (!response.ok) {
                throw new Error('detail_error');
            }
            const payload = await response.json();
            if (token !== state.detailRequestToken) return;

            state.detail = payload?.data || null;
            state.creditsState = trimText(state.detail?.sections?.credits?.estado || 'todos') || 'todos';
            renderCurrentDetail({ openModal });
        } catch {
            state.detail = null;
            renderDetailEmpty('No se pudo cargar el detalle del cliente.');
            notify('error', 'No se pudo cargar el detalle del cliente.');
        }
    };

    const refreshSection = async (scopeName, page = 1) => {
        const customerId = Number(state.selectedCustomerId || 0);
        if (customerId <= 0 || !state.detail) return;

        const sectionConfigs = {
            sales: {
                url: routeWithId(urls.sales, customerId),
                perPage: state.detail?.sections?.sales?.pagination?.per_page || 5,
                assign: (data) => {
                    state.detail.sections.sales = data;
                },
            },
            credits: {
                url: routeWithId(urls.credits, customerId),
                perPage: state.detail?.sections?.credits?.pagination?.per_page || 5,
                assign: (data) => {
                    state.detail.sections.credits = data;
                    state.creditsState = trimText(data?.estado || state.creditsState || 'todos') || 'todos';
                },
                extraParams: () => ({ estado: state.creditsState || 'todos' }),
            },
            payments: {
                url: routeWithId(urls.payments, customerId),
                perPage: state.detail?.sections?.payments?.pagination?.per_page || 6,
                assign: (data) => {
                    state.detail.sections.payments = data;
                },
            },
        };

        const config = sectionConfigs[scopeName];
        if (!config) return;

        try {
            const params = new URLSearchParams();
            params.set('page', String(page));
            params.set('per_page', String(config.perPage));
            const extra = typeof config.extraParams === 'function' ? config.extraParams() : {};
            Object.entries(extra || {}).forEach(([key, value]) => {
                if (value !== null && value !== undefined && String(value) !== '') {
                    params.set(key, String(value));
                }
            });
            const response = await fetch(`${config.url}?${params.toString()}`, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            if (!response.ok) throw new Error('section_error');
            const payload = await response.json();
            config.assign(payload?.data || {});
            renderCurrentDetail({
                openModal: isDetailModalOpen(),
            });
            if (isDetailModalOpen()) {
                setDetailTab(sectionScopeToDetailTab(scopeName));
            }
        } catch {
            notify('error', 'No se pudo actualizar esa seccion del cliente.');
        }
    };

    const openSaleDetail = async (saleId, { focus = 'overview' } = {}) => {
        const customerId = Number(state.selectedCustomerId || 0);
        const saleIdNumber = Number(saleId || 0);
        if (customerId <= 0 || saleIdNumber <= 0) return;

        state.saleDetailToken += 1;
        const token = state.saleDetailToken;

        if (saleDetailUi.title instanceof HTMLElement) {
            saleDetailUi.title.textContent = 'Detalle de compra';
        }
        if (saleDetailUi.body instanceof HTMLElement) {
            saleDetailUi.body.innerHTML = '<div class="py-4 text-muted">Cargando detalle de compra...</div>';
        }
        saleDetailModal?.show();

        try {
            const url = routeWithTokens(urls.saleDetail, {
                __customer__: customerId,
                __sale__: saleIdNumber,
            });
            const response = await fetch(url, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            if (!response.ok) throw new Error('sale_detail_error');
            const payload = await response.json();
            if (token !== state.saleDetailToken) return;

            const data = payload?.data || {};
            const sale = data.sale || {};
            const items = Array.isArray(data.items) ? data.items : [];
            const payments = Array.isArray(data.payments) ? data.payments : [];
            const documents = Array.isArray(data.documents) ? data.documents : [];
            const notes = Array.isArray(data.notes) ? data.notes : [];
            const credit = data.credit || null;

            if (saleDetailUi.title instanceof HTMLElement) {
                saleDetailUi.title.textContent = trimText(sale.documento_numero || 'Detalle de compra');
            }

            if (saleDetailUi.body instanceof HTMLElement) {
                saleDetailUi.body.innerHTML = `
                    <div class="clientes-modal-summary">
                        <article class="clientes-summary-card">
                            <span>Estado</span>
                            <strong>${e(sale.estado_label || sale.estado || 'Sin estado')}</strong>
                            <small>${e(fmtDateTime(sale.fecha))}</small>
                        </article>
                        <article class="clientes-summary-card">
                            <span>Total</span>
                            <strong>${e(fmtMoney(sale.total || 0, sale.moneda || 'VES'))}</strong>
                            <small>${e(sale.tipo_documento || 'ticket')}</small>
                        </article>
                        <article class="clientes-summary-card">
                            <span>Sucursal</span>
                            <strong>${e(sale.sucursal_label || 'Sin sucursal')}</strong>
                            <small>${e(sale.usuario_label || 'Sistema')}</small>
                        </article>
                        ${credit ? `
                            <article class="clientes-summary-card">
                                <span>Credito</span>
                                <strong>${e(fmtMoney(credit.saldo_usd || 0, 'USD'))}</strong>
                                <small>${e(credit.estado_label || credit.estado || 'Vigente')}</small>
                            </article>
                        ` : ''}
                    </div>

                    <div class="clientes-modal-actions">
                        ${sale.can_print ? `<button type="button" class="btn page-btn-primary btn-icon-only js-client-sale-print" data-sale-id="${sale.id}" data-sale-doc="${e(sale.documento_numero || ('#' + sale.id))}" title="Reimprimir ticket" aria-label="Reimprimir ticket"><i class="bi bi-printer" aria-hidden="true"></i></button>` : ''}
                    </div>

                    <section class="clientes-modal-section" data-sale-focus="overview">
                        <div class="clientes-detail-section-head">
                            <div>
                                <p class="page-kicker mb-1">Compra</p>
                                <h3 class="mb-0">Resumen</h3>
                            </div>
                        </div>
                        <div class="clientes-ficha-grid">
                            <article class="clientes-ficha-item">
                                <span>Cliente</span>
                                <strong>${e(sale.cliente_nombre || 'Cliente')}</strong>
                            </article>
                            <article class="clientes-ficha-item">
                                <span>Documento</span>
                                <strong>${e(sale.cliente_rif || 'Sin documento')}</strong>
                            </article>
                            <article class="clientes-ficha-item">
                                <span>Subtotal</span>
                                <strong>${e(fmtMoney(sale.subtotal || 0, sale.moneda || 'VES'))}</strong>
                            </article>
                            <article class="clientes-ficha-item">
                                <span>IVA</span>
                                <strong>${e(fmtMoney(sale.iva || 0, sale.moneda || 'VES'))}</strong>
                            </article>
                            <article class="clientes-ficha-item">
                                <span>IGTF</span>
                                <strong>${e(fmtMoney(sale.igtf || 0, sale.moneda || 'VES'))}</strong>
                            </article>
                        </div>
                    </section>

                    <section class="clientes-modal-section">
                        <div class="clientes-detail-section-head">
                            <div>
                                <p class="page-kicker mb-1">Items</p>
                                <h3 class="mb-0">Detalle de articulos</h3>
                            </div>
                        </div>
                        <div class="clientes-section-stack">
                            ${items.length ? items.map((item) => `
                                <article class="clientes-history-card">
                                    <div class="clientes-history-card-head">
                                        <div>
                                            <strong>${e(item.descripcion || 'Item')}</strong>
                                            <span class="clientes-history-meta">${e(item.sku || 'Sin SKU')}</span>
                                        </div>
                                        <span class="products-mobile-chip"><i class="bi bi-box-seam" aria-hidden="true"></i>${e(String(item.cantidad || 0))}</span>
                                    </div>
                                    <div class="clientes-history-grid">
                                        <span><strong>Unitario:</strong> ${e(fmtMoney(item.precio_unitario || 0, sale.moneda || 'VES', 4))}</span>
                                        <span><strong>Total:</strong> ${e(fmtMoney(item.total || 0, sale.moneda || 'VES'))}</span>
                                        <span><strong>Total USD:</strong> ${e(fmtMoney(item.total_usd || 0, 'USD'))}</span>
                                    </div>
                                </article>
                            `).join('') : '<div class="clientes-section-empty">Esta compra no tiene items cargados.</div>'}
                        </div>
                    </section>

                    <section class="clientes-modal-section" data-sale-focus="payments">
                        <div class="clientes-detail-section-head">
                            <div>
                                <p class="page-kicker mb-1">Pagos</p>
                                <h3 class="mb-0">Cobros de la compra</h3>
                            </div>
                        </div>
                        <div class="clientes-section-stack">
                            ${payments.length ? payments.map((payment) => `
                                <article class="clientes-history-card clientes-payment-card">
                                    <div class="clientes-history-card-head">
                                        <div>
                                            <strong>${e(payment.metodo_pago || 'Pago')}</strong>
                                            <span class="clientes-history-meta">${e(fmtDateTime(payment.fecha))}</span>
                                        </div>
                                        <span class="table-status ${payment.tipo_movimiento === 'cambio' ? 'is-neutral' : 'is-success'}">${e(payment.tipo_label || payment.tipo_movimiento || 'Pago')}</span>
                                    </div>
                                    <div class="clientes-history-grid">
                                        <span><strong>Monto:</strong> ${e(fmtMoney(payment.monto || 0, payment.moneda || 'VES'))}</span>
                                        <span><strong>Referencia:</strong> ${e(payment.referencia || 'N/D')}</span>
                                    </div>
                                </article>
                            `).join('') : '<div class="clientes-section-empty">Esta compra no tiene pagos registrados.</div>'}
                        </div>
                    </section>

                    <section class="clientes-modal-section">
                        <div class="clientes-detail-section-head">
                            <div>
                                <p class="page-kicker mb-1">Documentos</p>
                                <h3 class="mb-0">Fiscales y notas</h3>
                            </div>
                        </div>
                        <div class="clientes-section-stack">
                            ${documents.length ? documents.map((documentRow) => `
                                <article class="clientes-history-card">
                                    <div class="clientes-history-card-head">
                                        <div>
                                            <strong>${e(documentRow.correlativo || ('Documento #' + documentRow.id))}</strong>
                                            <span class="clientes-history-meta">${e(documentRow.emitido_at ? fmtDateTime(documentRow.emitido_at) : 'Sin emision')}</span>
                                        </div>
                                        <span class="table-status ${documentRow.estado === 'emitido' ? 'is-success' : (documentRow.estado === 'anulado' ? 'is-danger' : 'is-warning')}">${e(documentRow.estado || 'pendiente')}</span>
                                    </div>
                                    <div class="clientes-history-grid">
                                        <span><strong>Tipo:</strong> ${e(documentRow.tipo || 'ticket')}</span>
                                        <span><strong>PDF:</strong> ${documentRow.archivo_pdf ? 'Disponible' : 'No generado'}</span>
                                    </div>
                                </article>
                            `).join('') : '<div class="clientes-section-empty">No hay documentos fiscales registrados para esta compra.</div>'}

                            ${notes.length ? notes.map((note) => `
                                <article class="clientes-history-card">
                                    <div class="clientes-history-card-head">
                                        <div>
                                            <strong>${e(note.motivo || ('Nota #' + note.id))}</strong>
                                            <span class="clientes-history-meta">${e(note.fecha_operacion ? fmtDateTime(note.fecha_operacion) : 'Sin fecha')}</span>
                                        </div>
                                        <span class="table-status ${note.estado === 'anulada' ? 'is-danger' : 'is-warning'}">${e(note.tipo || 'nota')}</span>
                                    </div>
                                    <div class="clientes-history-grid">
                                        <span><strong>Monto:</strong> ${e(fmtMoney(note.monto || 0, note.moneda || 'VES'))}</span>
                                        <span><strong>Categoria:</strong> ${e(note.categoria || 'General')}</span>
                                    </div>
                                </article>
                            `).join('') : ''}
                        </div>
                    </section>
                `;

                if (focus === 'payments') {
                    window.requestAnimationFrame(() => {
                        const target = saleDetailUi.body?.querySelector('[data-sale-focus="payments"]');
                        if (target instanceof HTMLElement && saleDetailUi.body instanceof HTMLElement) {
                            saleDetailUi.body.scrollTo({ top: target.offsetTop - 16, behavior: 'smooth' });
                        }
                    });
                }
            }
        } catch {
            if (saleDetailUi.body instanceof HTMLElement) {
                saleDetailUi.body.innerHTML = '<div class="py-4 text-danger">No se pudo cargar el detalle de la compra.</div>';
            }
        }
    };

    const openCreditDetail = async (creditId) => {
        const customerId = Number(state.selectedCustomerId || 0);
        const creditIdNumber = Number(creditId || 0);
        if (customerId <= 0 || creditIdNumber <= 0) return;

        state.creditDetailToken += 1;
        const token = state.creditDetailToken;

        if (creditDetailUi.title instanceof HTMLElement) {
            creditDetailUi.title.textContent = 'Detalle de credito';
        }
        if (creditDetailUi.body instanceof HTMLElement) {
            creditDetailUi.body.innerHTML = '<div class="py-4 text-muted">Cargando detalle de credito...</div>';
        }
        creditDetailModal?.show();

        try {
            const url = routeWithTokens(urls.creditDetail, {
                __customer__: customerId,
                __credit__: creditIdNumber,
            });
            const response = await fetch(url, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            if (!response.ok) throw new Error('credit_detail_error');
            const payload = await response.json();
            if (token !== state.creditDetailToken) return;

            const data = payload?.data || {};
            const credit = data.credit || {};
            const abonos = Array.isArray(data.abonos) ? data.abonos : [];
            const items = Array.isArray(data.items) ? data.items : [];

            if (creditDetailUi.title instanceof HTMLElement) {
                creditDetailUi.title.textContent = trimText(credit.documento_numero || 'Detalle de credito');
            }

            if (creditDetailUi.body instanceof HTMLElement) {
                creditDetailUi.body.innerHTML = `
                    <div class="clientes-modal-summary">
                        <article class="clientes-summary-card">
                            <span>Estado</span>
                            <strong>${e(credit.estado_label || credit.estado || 'Vigente')}</strong>
                            <small>${e(fmtDateTime(credit.emitida_en || credit.venta_fecha))}</small>
                        </article>
                        <article class="clientes-summary-card">
                            <span>Total</span>
                            <strong>${e(fmtMoney(credit.total_usd || 0, 'USD'))}</strong>
                            <small>Venta ${e(credit.documento_numero || 'N/D')}</small>
                        </article>
                        <article class="clientes-summary-card">
                            <span>Abonado</span>
                            <strong>${e(fmtMoney(credit.abonado_usd || 0, 'USD'))}</strong>
                            <small>Inicial ${e(fmtMoney(credit.abono_inicial_usd || 0, 'USD'))}</small>
                        </article>
                        <article class="clientes-summary-card">
                            <span>Saldo</span>
                            <strong>${e(fmtMoney(credit.saldo_usd || 0, 'USD'))}</strong>
                            <small>${credit.dias_desde_ultimo_pago !== null ? `${e(fmtWholeDays(credit.dias_desde_ultimo_pago))} dias sin abono` : 'Sin mora activa'}</small>
                        </article>
                    </div>

                    <div class="clientes-modal-actions">
                        ${credit.whatsapp_available ? `<a class="btn page-btn-primary btn-icon-only clientes-action-btn-whatsapp" href="${e(credit.whatsapp_url || '#')}" target="_blank" rel="noopener noreferrer" title="Escribir por WhatsApp" aria-label="Escribir por WhatsApp"><i class="bi bi-whatsapp" aria-hidden="true"></i></a>` : ''}
                    </div>

                    <section class="clientes-modal-section">
                        <div class="clientes-detail-section-head">
                            <div>
                                <p class="page-kicker mb-1">Credito</p>
                                <h3 class="mb-0">Ficha de la cuenta</h3>
                            </div>
                        </div>
                        <div class="clientes-ficha-grid">
                            <article class="clientes-ficha-item">
                                <span>Cliente</span>
                                <strong>${e(credit.cliente_nombre || 'Cliente')}</strong>
                            </article>
                            <article class="clientes-ficha-item">
                                <span>Documento</span>
                                <strong>${e(credit.cliente_rif || 'Sin documento')}</strong>
                            </article>
                            <article class="clientes-ficha-item">
                                <span>Telefono</span>
                                <strong>${e(credit.cliente_telefono || 'Sin telefono')}</strong>
                            </article>
                            <article class="clientes-ficha-item">
                                <span>Sucursal</span>
                                <strong>${e(credit.sucursal_label || 'Sin sucursal')}</strong>
                            </article>
                        </div>
                    </section>

                    <section class="clientes-modal-section">
                        <div class="clientes-detail-section-head">
                            <div>
                                <p class="page-kicker mb-1">Abonos</p>
                                <h3 class="mb-0">Historial de pagos</h3>
                            </div>
                        </div>
                        <div class="clientes-section-stack">
                            ${abonos.length ? abonos.map((abono) => `
                                <article class="clientes-history-card clientes-payment-card">
                                    <div class="clientes-history-card-head">
                                        <div>
                                            <strong>${e(abono.metodo_pago || 'Abono')}</strong>
                                            <span class="clientes-history-meta">${e(fmtDateTime(abono.fecha))}</span>
                                        </div>
                                        <span class="table-status is-warning">Abono</span>
                                    </div>
                                    <div class="clientes-history-grid">
                                        <span><strong>Monto VES:</strong> ${e(fmtMoney(abono.monto_ves || abono.monto || 0, 'VES'))}</span>
                                        <span><strong>Equiv. USD:</strong> ${e(fmtMoney(abono.monto_usd_equivalente || 0, 'USD'))}</span>
                                        <span><strong>Referencia:</strong> ${e(abono.referencia || 'N/D')}</span>
                                    </div>
                                </article>
                            `).join('') : '<div class="clientes-section-empty">Este credito aun no tiene abonos registrados.</div>'}
                        </div>
                    </section>

                    <section class="clientes-modal-section">
                        <div class="clientes-detail-section-head">
                            <div>
                                <p class="page-kicker mb-1">Items</p>
                                <h3 class="mb-0">Articulos financiados</h3>
                            </div>
                        </div>
                        <div class="clientes-section-stack">
                            ${items.length ? items.map((item) => `
                                <article class="clientes-history-card">
                                    <div class="clientes-history-card-head">
                                        <div>
                                            <strong>${e(item.descripcion || 'Item')}</strong>
                                            <span class="clientes-history-meta">${e(item.sku || 'Sin SKU')}</span>
                                        </div>
                                        <span class="products-mobile-chip"><i class="bi bi-box-seam" aria-hidden="true"></i>${e(String(item.cantidad || 0))}</span>
                                    </div>
                                    <div class="clientes-history-grid">
                                        <span><strong>Total VES:</strong> ${e(fmtMoney(item.total || 0, 'VES'))}</span>
                                        <span><strong>Total USD:</strong> ${e(fmtMoney(item.total_usd || 0, 'USD'))}</span>
                                    </div>
                                </article>
                            `).join('') : '<div class="clientes-section-empty">No hay items asociados a este credito.</div>'}
                        </div>
                    </section>
                `;
            }
        } catch {
            if (creditDetailUi.body instanceof HTMLElement) {
                creditDetailUi.body.innerHTML = '<div class="py-4 text-danger">No se pudo cargar el detalle del credito.</div>';
            }
        }
    };

    const clearFormErrors = () => {
        Object.entries(form.errors).forEach(([key, node]) => {
            if (node instanceof HTMLElement) {
                node.textContent = '';
            }
            const field = formFieldByErrorKey(key);
            if (field instanceof HTMLElement) {
                field.classList.remove('is-invalid');
            }
        });
    };

    const fillForm = (customer = null) => {
        clearFormErrors();
        if (!(form.form instanceof HTMLFormElement)) return;

        const row = customer && typeof customer === 'object' ? customer : null;
        if (form.id instanceof HTMLInputElement) form.id.value = row ? String(row.id || '') : '';
        if (form.rif instanceof HTMLInputElement) form.rif.value = row ? trimText(row.rif) : '';
        if (form.name instanceof HTMLInputElement) form.name.value = row ? trimText(row.razon_social) : '';
        if (form.phone instanceof HTMLInputElement) form.phone.value = row ? trimText(row.telefono) : '';
        if (form.email instanceof HTMLInputElement) form.email.value = row ? trimText(row.email) : '';
        if (form.type instanceof HTMLSelectElement) form.type.value = row ? trimText(row.tipo || 'final') || 'final' : 'final';
        if (form.limit instanceof HTMLInputElement) form.limit.value = row ? String(row.limite_credito ?? '') : '';
        if (form.branch instanceof HTMLSelectElement) form.branch.value = row && row.sucursal_id ? String(row.sucursal_id) : '';
        if (form.address instanceof HTMLTextAreaElement) form.address.value = row ? trimText(row.direccion_fiscal) : '';
        if (form.active instanceof HTMLInputElement) form.active.checked = row ? Boolean(row.activo) : true;
        if (form.title instanceof HTMLElement) form.title.textContent = row ? 'Actualizar cliente' : 'Nuevo cliente';
    };

    const openCreateModal = () => {
        fillForm(null);
        formModal?.show();
        window.setTimeout(() => {
            if (form.rif instanceof HTMLInputElement) {
                form.rif.focus();
            }
        }, 180);
    };

    const openEditModal = (customerId) => {
        const row = Number(customerId || 0) === Number(state.detail?.customer?.id || 0)
            ? state.detail?.customer
            : state.rows.get(Number(customerId || 0));
        if (!row) {
            notify('warning', 'No se encontro el cliente seleccionado.');
            return;
        }
        fillForm(row);
        formModal?.show();
        window.setTimeout(() => {
            if (form.name instanceof HTMLInputElement) {
                form.name.focus();
            }
        }, 180);
    };

    const applyValidationErrors = (errors = {}) => {
        clearFormErrors();
        Object.entries(errors || {}).forEach(([key, messages]) => {
            const field = formFieldByErrorKey(key);
            const errorNode = form.errors[key];
            const message = Array.isArray(messages) ? String(messages[0] || '') : String(messages || '');
            if (field instanceof HTMLElement) {
                field.classList.add('is-invalid');
            }
            if (errorNode instanceof HTMLElement) {
                errorNode.textContent = message;
            }
        });
    };

    const submitForm = async () => {
        if (!(form.form instanceof HTMLFormElement)) return;
        clearFormErrors();

        const id = Number(form.id instanceof HTMLInputElement ? form.id.value : 0) || 0;
        const url = id > 0 ? routeWithId(urls.update, id) : urls.store;
        const method = id > 0 ? 'PUT' : 'POST';

        const payload = {
            rif: trimText(form.rif?.value || ''),
            razon_social: trimText(form.name?.value || ''),
            telefono: trimText(form.phone?.value || ''),
            email: trimText(form.email?.value || ''),
            tipo: trimText(form.type?.value || 'final') || 'final',
            limite_credito: trimText(form.limit?.value || ''),
            sucursal_id: trimText(form.branch?.value || ''),
            direccion_fiscal: trimText(form.address?.value || ''),
            activo: form.active instanceof HTMLInputElement ? form.active.checked : true,
        };

        if (form.submit instanceof HTMLButtonElement) {
            form.submit.disabled = true;
        }

        try {
            const response = await fetch(url, {
                method,
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(payload),
            });

            const result = await response.json().catch(() => ({}));
            if (response.status === 422) {
                applyValidationErrors(result?.errors || {});
                return;
            }
            if (!response.ok || !result?.ok) {
                throw new Error(result?.message || 'save_error');
            }

            notify('success', result?.message || 'Cliente guardado correctamente.');
            state.selectedCustomerId = Number(result?.data?.id || id || 0);
            state.detail = result?.data ? {
                customer: result.data,
                summary: state.detail?.summary || {},
                sections: state.detail?.sections || {
                    sales: { rows: [], pagination: {} },
                    credits: { rows: [], pagination: {}, estado: 'todos' },
                    payments: { rows: [], pagination: {} },
                },
            } : state.detail;
            formModal?.hide();
            await loadList({ forceDetail: true });
        } catch (error) {
            notify('error', error instanceof Error ? error.message : 'No se pudo guardar el cliente.');
        } finally {
            if (form.submit instanceof HTMLButtonElement) {
                form.submit.disabled = false;
            }
        }
    };

    const toggleCustomerState = async (customerId, activeFlag) => {
        const id = Number(customerId || 0);
        if (id <= 0) return;
        const row = Number(state.detail?.customer?.id || 0) === id ? state.detail.customer : state.rows.get(id);
        const isCurrentlyActive = Boolean(Number(activeFlag || 0));

        const confirmed = isCurrentlyActive
            ? await confirmWithKeyword({
                title: 'Desactivar cliente',
                text: `Se desactivara ${trimText(row?.razon_social || 'el cliente')} y seguira conservando todo su historial comercial.`,
                confirmButtonText: 'Desactivar',
            })
            : await confirmAction({
                title: 'Reactivar cliente',
                text: `Se reactivara ${trimText(row?.razon_social || 'el cliente')} para que vuelva a estar disponible en operaciones.`,
                confirmButtonText: 'Reactivar',
                confirmButtonColor: '#16a34a',
            });

        if (!confirmed) return;

        try {
            const response = await fetch(routeWithId(urls.state, id), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ activo: !isCurrentlyActive }),
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok || !result?.ok) {
                throw new Error(result?.message || 'state_error');
            }

            notify('success', result?.message || 'Estado del cliente actualizado.');
            state.selectedCustomerId = id;
            state.detail = null;
            await loadList({ forceDetail: true });
        } catch (error) {
            notify('error', error instanceof Error ? error.message : 'No se pudo actualizar el estado del cliente.');
        }
    };

    const setScannerStatus = (message, mode = 'info') => {
        if (!(scanner.status instanceof HTMLElement)) return;
        scanner.status.textContent = String(message || '');
        scanner.status.classList.remove('is-error', 'is-success');
        if (mode === 'error') scanner.status.classList.add('is-error');
        if (mode === 'success') scanner.status.classList.add('is-success');
    };

    const stopScanner = () => {
        scanner.active = false;
        if (scanner.wrap instanceof HTMLElement) {
            scanner.wrap.classList.remove('is-scanning');
        }
        if (scanner.timer) {
            window.clearTimeout(scanner.timer);
            scanner.timer = null;
        }
        if (scanner.stream) {
            scanner.stream.getTracks().forEach((track) => track.stop());
            scanner.stream = null;
        }
        if (scanner.video instanceof HTMLVideoElement) {
            scanner.video.pause();
            scanner.video.srcObject = null;
        }
    };

    const initDetector = () => {
        if (!('BarcodeDetector' in window)) {
            scanner.detector = null;
            return;
        }
        try {
            scanner.detector = new window.BarcodeDetector({
                formats: ['qr_code', 'code_128', 'code_39', 'code_93', 'codabar', 'ean_13', 'ean_8', 'upc_a', 'upc_e', 'itf', 'data_matrix', 'pdf417'],
            });
        } catch {
            scanner.detector = new window.BarcodeDetector();
        }
    };

    const fillCameraDevices = async () => {
        if (!(scanner.camera instanceof HTMLSelectElement) || !navigator.mediaDevices?.enumerateDevices) return;
        const devices = await navigator.mediaDevices.enumerateDevices();
        const cameras = devices.filter((device) => device.kind === 'videoinput');
        scanner.camera.innerHTML = cameras.length
            ? cameras.map((camera, index) => `<option value="${e(camera.deviceId)}">${e(camera.label || `Camara ${index + 1}`)}</option>`).join('')
            : '<option value="">Sin camaras disponibles</option>';
    };

    const applyScannedValue = (value) => {
        const scanned = trimText(value);
        if (scanned === '') return;
        playScannerSound('ok');
        if (scanner.targetInput instanceof HTMLInputElement) {
            scanner.targetInput.value = scanned;
            scanner.targetInput.dispatchEvent(new Event('input', { bubbles: true }));
            scanner.targetInput.dispatchEvent(new Event('change', { bubbles: true }));
        }
        setScannerStatus(`Codigo detectado: ${scanned}`, 'success');
        stopScanner();
        scannerModal?.hide();
    };

    const scanFrameLoop = async () => {
        if (!scanner.active || !scanner.detector || !(scanner.video instanceof HTMLVideoElement)) return;

        try {
            const results = await scanner.detector.detect(scanner.video);
            if (Array.isArray(results) && results.length > 0) {
                const code = trimText(results[0]?.rawValue || '');
                if (code !== '') {
                    applyScannedValue(code);
                    return;
                }
            }
        } catch {
            // seguimos escaneando
        }

        scanner.timer = window.setTimeout(scanFrameLoop, 260);
    };

    const startScanner = async () => {
        if (!(scanner.video instanceof HTMLVideoElement) || !navigator.mediaDevices?.getUserMedia) {
            setScannerStatus('Tu navegador no permite usar la camara desde esta vista.', 'error');
            return;
        }

        stopScanner();
        try {
            const deviceId = trimText(scanner.camera?.value || '');
            const constraints = deviceId
                ? { video: { deviceId: { exact: deviceId } }, audio: false }
                : { video: { facingMode: 'environment' }, audio: false };
            const stream = await navigator.mediaDevices.getUserMedia(constraints);
            scanner.stream = stream;
            scanner.video.srcObject = stream;
            await scanner.video.play();
            scanner.active = true;
            if (scanner.wrap instanceof HTMLElement) {
                scanner.wrap.classList.add('is-scanning');
            }
            setScannerStatus('Escaneando... apunta la camara al codigo del cliente.');
            scanFrameLoop();
        } catch {
            setScannerStatus('No se pudo iniciar la camara para escanear.', 'error');
        }
    };

    const scanFileImage = async (file) => {
        if (!('BarcodeDetector' in window)) {
            setScannerStatus('Tu navegador no admite escaneo desde imagen.', 'error');
            return;
        }
        initDetector();
        if (!scanner.detector) {
            setScannerStatus('No se pudo preparar el detector de codigos.', 'error');
            return;
        }

        try {
            const bitmap = await createImageBitmap(file);
            const results = await scanner.detector.detect(bitmap);
            bitmap.close?.();
            if (!Array.isArray(results) || results.length === 0) {
                setScannerStatus('No se detecto ningun codigo en la imagen seleccionada.', 'error');
                return;
            }
            const code = trimText(results[0]?.rawValue || '');
            if (code === '') {
                setScannerStatus('No se detecto ningun codigo valido en la imagen.', 'error');
                return;
            }
            applyScannedValue(code);
        } catch {
            setScannerStatus('No se pudo procesar la imagen seleccionada.', 'error');
        }
    };

    const syncSearchScannerAvailability = () => {
        const enabled = isScannerSearchDevice();
        root.classList.toggle('is-search-scanner-enabled', enabled);
        if (ui.searchScanner instanceof HTMLButtonElement) {
            ui.searchScanner.disabled = !enabled;
            ui.searchScanner.setAttribute('aria-hidden', enabled ? 'false' : 'true');
        }
    };

    const handleSearchInput = () => {
        if (state.searchTimeout) {
            window.clearTimeout(state.searchTimeout);
        }
        state.searchTimeout = window.setTimeout(() => {
            state.page = 1;
            state.search = trimText(ui.search?.value || '');
            void loadList({ forceDetail: true });
        }, 260);
    };

    const handlePaginationClick = (scopeName, page) => {
        const pageNumber = Math.max(1, Number(page || 1));
        if (scopeName === 'list') {
            state.page = pageNumber;
            void loadList({ preservePage: true });
            return;
        }
        void refreshSection(scopeName, pageNumber);
        state.initialFocus = sectionScopeToDetailTab(scopeName);
    };

    const bindEvents = () => {
        ui.refresh?.addEventListener('click', () => {
            void (async () => {
                await loadOptions();
                await loadList({ forceDetail: true });
            })();
        });

        ui.create?.addEventListener('click', openCreateModal);

        ui.search?.addEventListener('input', handleSearchInput);
        ui.statusFilter?.addEventListener('change', () => {
            state.status = trimText(ui.statusFilter?.value || 'todos') || 'todos';
            state.page = 1;
            void loadList({ forceDetail: true });
        });
        ui.debtFilter?.addEventListener('change', () => {
            state.debt = trimText(ui.debtFilter?.value || 'todos') || 'todos';
            state.page = 1;
            void loadList({ forceDetail: true });
        });

        ui.fullscreen?.addEventListener('click', () => {
            const nextState = !state.fullscreen;
            const delegated = requestParentFullscreenState(nextState);
            setFullscreenState(nextState, { applyLocal: !delegated });
        });

        window.addEventListener('message', (event) => {
            if (event.origin !== window.location.origin) return;
            if (event.data?.type !== frameShellFullscreenStateType) return;
            setFullscreenState(Boolean(event.data?.active), { applyLocal: false });
        });

        ui.searchScanner?.addEventListener('click', () => {
            scanner.targetInput = ui.search;
            scannerModal?.show();
        });

        const handleClientClick = (event) => {
            const target = event.target instanceof Element ? event.target : null;
            if (!target) return;

            const paginationButton = target.closest('[data-pagination-scope][data-page]');
            if (paginationButton instanceof HTMLButtonElement) {
                event.preventDefault();
                handlePaginationClick(
                    trimText(paginationButton.dataset.paginationScope || ''),
                    Number(paginationButton.dataset.page || 1)
                );
                return;
            }

            const detailTabButton = target.closest('.js-client-detail-tab[data-tab]');
            if (detailTabButton instanceof HTMLButtonElement) {
                const section = trimText(detailTabButton.dataset.tab || 'resumen');
                setDetailTab(section);
                return;
            }

            const creditFilter = target.closest('.js-client-credit-filter[data-status]');
            if (creditFilter instanceof HTMLButtonElement) {
                state.creditsState = trimText(creditFilter.dataset.status || 'todos') || 'todos';
                state.initialFocus = 'creditos';
                void refreshSection('credits', 1);
                return;
            }

            const viewButton = target.closest('.js-client-view[data-id]');
            if (viewButton instanceof HTMLElement) {
                const customerId = Number(viewButton.dataset.id || 0);
                state.initialFocus = 'resumen';
                selectCustomer(customerId);
                void loadCustomerDetail(customerId, { forceReload: Number(state.detail?.customer?.id || 0) !== customerId, openModal: true });
                return;
            }

            const editButton = target.closest('.js-client-edit[data-id]');
            if (editButton instanceof HTMLElement) {
                openEditModal(Number(editButton.dataset.id || 0));
                return;
            }

            const editCurrentButton = target.closest('.js-client-edit-current');
            if (editCurrentButton instanceof HTMLElement) {
                openEditModal(Number(state.selectedCustomerId || 0));
                return;
            }

            const stateButton = target.closest('.js-client-state[data-id]');
            if (stateButton instanceof HTMLElement) {
                void toggleCustomerState(stateButton.dataset.id, stateButton.dataset.active);
                return;
            }

            const currentStateButton = target.closest('.js-client-toggle-current[data-id]');
            if (currentStateButton instanceof HTMLElement) {
                void toggleCustomerState(currentStateButton.dataset.id, currentStateButton.dataset.active);
                return;
            }

            const saleDetailButton = target.closest('.js-client-sale-detail[data-sale-id]');
            if (saleDetailButton instanceof HTMLElement) {
                void openSaleDetail(Number(saleDetailButton.dataset.saleId || 0));
                return;
            }

            const salePrintButton = target.closest('.js-client-sale-print[data-sale-id]');
            if (salePrintButton instanceof HTMLElement) {
                openSalePrintModal(
                    Number(salePrintButton.dataset.saleId || 0),
                    trimText(salePrintButton.dataset.saleDoc || '')
                );
                return;
            }

            const salePrintOption = target.closest('.js-client-print-option[data-format]');
            if (salePrintOption instanceof HTMLButtonElement) {
                void submitSalePrint(trimText(salePrintOption.dataset.format || 'ticket_58mm'));
                return;
            }

            const salePaymentsButton = target.closest('.js-client-sale-payments[data-sale-id]');
            if (salePaymentsButton instanceof HTMLElement) {
                void openSaleDetail(Number(salePaymentsButton.dataset.saleId || 0), { focus: 'payments' });
                return;
            }

            const creditDetailButton = target.closest('.js-client-credit-detail[data-credit-id]');
            if (creditDetailButton instanceof HTMLElement) {
                void openCreditDetail(Number(creditDetailButton.dataset.creditId || 0));
                return;
            }

            const tableRow = target.closest('.clientes-table-row[data-id]');
            if (tableRow instanceof HTMLElement && !isInteractiveElement(target)) {
                selectCustomer(Number(tableRow.dataset.id || 0));
                return;
            }

            const mobileCard = target.closest('.clientes-mobile-card[data-id]');
            if (mobileCard instanceof HTMLElement && !isInteractiveElement(target)) {
                selectCustomer(Number(mobileCard.dataset.id || 0));
            }
        };

        root.addEventListener('click', handleClientClick);
        detailModalEl?.addEventListener('click', handleClientClick);
        saleDetailModalEl?.addEventListener('click', handleClientClick);
        salePrintModalEl?.addEventListener('click', handleClientClick);

        form.form?.addEventListener('submit', (event) => {
            event.preventDefault();
            void submitForm();
        });

        if (formModalEl instanceof HTMLElement) {
            formModalEl.addEventListener('hidden.bs.modal', clearFormErrors);
        }

        if (salePrintModalEl instanceof HTMLElement) {
            salePrintModalEl.addEventListener('hidden.bs.modal', () => {
                state.printBusy = false;
                state.printSaleId = 0;
                state.printSaleLabel = '';
                syncPrintModalActions();
                setPrintModalStatus('');
            });
        }

        if (scannerModalEl instanceof HTMLElement) {
            scannerModalEl.addEventListener('shown.bs.modal', async () => {
                initDetector();
                await fillCameraDevices();
                setScannerStatus('Escaneando... apunta la camara al codigo del cliente.');
                await startScanner();
            });
            scannerModalEl.addEventListener('hidden.bs.modal', () => {
                stopScanner();
                if (scanner.file instanceof HTMLInputElement) {
                    scanner.file.value = '';
                }
            });
        }

        scanner.start?.addEventListener('click', () => {
            void startScanner();
        });
        scanner.stop?.addEventListener('click', stopScanner);
        scanner.file?.addEventListener('change', (event) => {
            const target = event.target instanceof HTMLInputElement ? event.target : null;
            const file = target?.files?.[0];
            if (!file) return;
            void scanFileImage(file);
        });

        window.addEventListener('resize', syncSearchScannerAvailability);
    };

    const bootstrapModule = async () => {
        syncSearchScannerAvailability();
        syncFullscreenButton();
        await loadOptions();
        await loadList({ forceDetail: true });
    };

    bindEvents();
    bootstrapModule();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initClientesModule(document), { once: true });
} else {
    initClientesModule(document);
}

window.addEventListener('bis:app-content-mounted', () => initClientesModule(document));
