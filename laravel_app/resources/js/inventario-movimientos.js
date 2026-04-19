import { playScannerSound } from './scanner-sound';

import {
    configureMoneyInput,
    configureQuantityInput,
    formatMoneyNumber,
    formatQuantityNumber,
    normalizeInventoryUnit,
    quantityAllowsDecimal,
} from './inventory-number-format';

const initMovimientosModule = (scope = document) => {
    const root = scope.querySelector('#movimientos-app');
    if (!(root instanceof HTMLElement) || root.dataset.moduleReady === '1') {
        return;
    }
    root.dataset.moduleReady = '1';
    const frameShellFullscreenMessageType = 'bis:frame-shell-fullscreen';
    const frameShellFullscreenStateType = 'bis:frame-shell-fullscreen-state';
    const localFullscreenClass = 'movimientos-local-fullscreen-open';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const urls = {
        list: String(root.dataset.listUrl || ''),
        options: String(root.dataset.optionsUrl || ''),
        store: String(root.dataset.storeUrl || ''),
        update: String(root.dataset.updateUrlTemplate || ''),
        destroy: String(root.dataset.deleteUrlTemplate || ''),
    };

    const ui = {
        search: root.querySelector('.js-mov-search'),
        searchScanner: root.querySelector('.js-mov-search-scanner'),
        refresh: root.querySelector('.js-mov-refresh'),
        fullscreen: root.querySelector('.js-mov-fullscreen'),
        create: root.querySelector('.js-mov-create'),
        tbody: root.querySelector('.js-mov-tbody'),
        mobileCards: root.querySelector('.js-mov-mobile-cards'),
        pagination: root.querySelector('.js-mov-pagination'),
        totalMovimientos: root.querySelector('.js-mov-kpi-total'),
        entradas: root.querySelector('.js-mov-kpi-entradas'),
        salidas: root.querySelector('.js-mov-kpi-salidas'),
        operativos: root.querySelector('.js-mov-kpi-operativos'),
    };

    const modalEl = document.getElementById('movimientoModal');
    const modal = modalEl ? new bootstrap.Modal(modalEl) : null;
    const detailModalEl = document.getElementById('movimientoDetalleModal');
    const detailModal = detailModalEl ? new bootstrap.Modal(detailModalEl) : null;
    const scannerModalEl = document.getElementById('movScannerModal');
    const scannerModal = scannerModalEl ? new bootstrap.Modal(scannerModalEl) : null;

    const form = {
        form: modalEl?.querySelector('.js-mov-form'),
        title: modalEl?.querySelector('.js-mov-modal-title'),
        submit: modalEl?.querySelector('.js-mov-submit'),
        id: modalEl?.querySelector('.js-mov-id'),
        fecha: modalEl?.querySelector('.js-mov-fecha'),
        tipo: modalEl?.querySelector('.js-mov-tipo'),
        tipoHelp: modalEl?.querySelector('.js-mov-tipo-help'),
        almacen: modalEl?.querySelector('.js-mov-almacen'),
        productoId: modalEl?.querySelector('.js-mov-producto-id'),
        productoSearch: modalEl?.querySelector('.js-mov-producto-search'),
        productoResults: modalEl?.querySelector('.js-mov-product-results'),
        productoSelected: modalEl?.querySelector('.js-mov-product-selected'),
        openScanner: modalEl?.querySelector('.js-mov-open-scanner'),
        cantidad: modalEl?.querySelector('.js-mov-cantidad'),
        qtyToggle: modalEl?.querySelector('.js-mov-qty-toggle'),
        qtyHelp: modalEl?.querySelector('.js-mov-cantidad-help'),
        costo: modalEl?.querySelector('.js-mov-costo'),
        total: modalEl?.querySelector('.js-mov-total'),
        qtySign: modalEl?.querySelector('.js-mov-qty-sign'),
        costoUnit: modalEl?.querySelector('.js-mov-costo-unit'),
        totalUnit: modalEl?.querySelector('.js-mov-total-unit'),
        motivo: modalEl?.querySelector('.js-mov-motivo'),
        referencia: modalEl?.querySelector('.js-mov-referencia'),
        errors: {
            fecha_movimiento: modalEl?.querySelector('.js-mov-error-fecha_movimiento'),
            tipo: modalEl?.querySelector('.js-mov-error-tipo'),
            almacen_id: modalEl?.querySelector('.js-mov-error-almacen_id'),
            producto_id: modalEl?.querySelector('.js-mov-error-producto_id'),
            cantidad: modalEl?.querySelector('.js-mov-error-cantidad'),
            costo_unitario: modalEl?.querySelector('.js-mov-error-costo_unitario'),
            motivo: modalEl?.querySelector('.js-mov-error-motivo'),
            referencia_documento: modalEl?.querySelector('.js-mov-error-referencia_documento'),
        },
    };
    const detail = {
        title: detailModalEl?.querySelector('.js-mov-detail-title'),
        subtitle: detailModalEl?.querySelector('.js-mov-detail-subtitle'),
        body: detailModalEl?.querySelector('.js-mov-detail-body'),
    };

    const scanner = {
        video: scannerModalEl?.querySelector('.js-mov-scanner-video'),
        wrap: scannerModalEl?.querySelector('.product-scanner-video-wrap'),
        status: scannerModalEl?.querySelector('.js-mov-scanner-status'),
        camera: scannerModalEl?.querySelector('.js-mov-scanner-camera'),
        start: scannerModalEl?.querySelector('.js-mov-scanner-start'),
        stop: scannerModalEl?.querySelector('.js-mov-scanner-stop'),
        file: scannerModalEl?.querySelector('.js-mov-scanner-file'),
        active: false,
        stream: null,
        detector: null,
        timer: null,
        target: 'producto',
    };

    const state = {
        page: 1,
        search: '',
        requestToken: 0,
        searchTimeout: null,
        fullscreen: false,
        rows: new Map(),
        options: {
            almacenes: [],
            productos: [],
            tipos: [],
        },
        productsById: new Map(),
        selectedProductId: 0,
        pickerOpen: false,
    };
    const productTapThreshold = 12;
    const productTapSelection = {
        option: null,
        identifier: null,
        startX: 0,
        startY: 0,
        moved: false,
    };
    const isEmbedded = String(root.dataset.isEmbed || '0') === '1' && window.parent !== window;

    const alerts = () => window.BISAlerts || null;
    const notify = (type, message) => {
        if (!message) return;
        const alertApi = alerts();
        if (alertApi?.toast) {
            alertApi.toast(type, message);
        }
    };

    const confirmWithKeyword = async ({
        title,
        text,
        keyword = 'CONFIRMAR',
        confirmButtonText = 'Eliminar',
    }) => {
        const alertApi = alerts();
        if (!alertApi?.confirm) {
            return false;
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
    const textOr = (value, fallback = 'Sin registro') => {
        const text = String(value ?? '').trim();
        return text === '' ? fallback : text;
    };
    const statusBadgeMarkup = (label, tone = 'is-neutral') => `
        <span class="table-status ${e(tone)}">${e(textOr(label, '-'))}</span>
    `;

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

    const syncMovSummary = (summary = {}) => {
        const ajustes = Number(summary?.ajustes || 0);
        const transferencias = Number(summary?.transferencias || 0);
        if (ui.totalMovimientos instanceof HTMLElement) {
            ui.totalMovimientos.textContent = n(summary?.total_movimientos || 0, 0);
        }
        if (ui.entradas instanceof HTMLElement) {
            ui.entradas.textContent = n(summary?.entradas || 0, 0);
        }
        if (ui.salidas instanceof HTMLElement) {
            ui.salidas.textContent = n(summary?.salidas || 0, 0);
        }
        if (ui.operativos instanceof HTMLElement) {
            ui.operativos.textContent = n(ajustes + transferencias, 0);
        }
    };

    const toNumber = (value, fallback = 0) => {
        const parsed = Number.parseFloat(String(value ?? '').replace(',', '.'));
        return Number.isFinite(parsed) ? parsed : fallback;
    };

    const routeWithId = (template, id) => String(template || '').replace('__id__', String(id));

    const normalizeCurrency = (value) => {
        const currency = String(value || 'VES').trim().toUpperCase();
        if (currency === '' || currency === 'VEF') {
            return 'VES';
        }
        return currency;
    };

    const normalizeCode = (value) => String(value ?? '')
        .trim()
        .toLowerCase()
        .replace(/\s+/g, '');

    const currentProduct = () => state.productsById.get(Number(state.selectedProductId || 0)) || null;
    const currentQuantityUnit = (product = null) => normalizeInventoryUnit(product?.unidad || currentProduct()?.unidad || 'UND');
    const quantityInputAllowsNegative = () => String(form.tipo?.value || 'entrada') === 'ajuste';

    const sanitizeQuantityDraft = (value, { unit = currentQuantityUnit(), allowNegative = quantityInputAllowsNegative() } = {}) => {
        const raw = String(value ?? '').replace(/\s+/g, '');
        const negative = allowNegative && raw.startsWith('-');
        const source = (negative ? raw.slice(1) : raw).replace(/-/g, '');
        const allowDecimal = quantityAllowsDecimal(unit);
        let sanitized = '';
        let separatorUsed = false;

        for (const char of source) {
            if (/\d/.test(char)) {
                sanitized += char;
                continue;
            }

            if (allowDecimal && (char === '.' || char === ',') && !separatorUsed) {
                sanitized += '.';
                separatorUsed = true;
            }
        }

        return `${negative ? '-' : ''}${sanitized}`;
    };

    const isIncompleteQuantityValue = (value) => {
        const normalized = String(value ?? '').trim();
        return ['', '-', '.', ',', '-.', '-,'].includes(normalized);
    };

    const syncQuantityAssist = (product = null) => {
        const unit = currentQuantityUnit(product) || 'UND';
        const allowDecimal = quantityAllowsDecimal(unit);
        const allowNegative = quantityInputAllowsNegative();

        if (form.cantidad instanceof HTMLInputElement) {
            form.cantidad.setAttribute('inputmode', allowDecimal ? 'decimal' : 'numeric');
            form.cantidad.dataset.appVkLayout = 'numeric';
        }

        if (form.qtyToggle instanceof HTMLButtonElement) {
            form.qtyToggle.classList.toggle('d-none', !allowNegative);
            form.qtyToggle.disabled = !allowNegative;
        }

        if (form.qtyHelp instanceof HTMLElement) {
            const quantityRule = allowDecimal
                ? `Unidad ${unit}: admite decimales.`
                : `Unidad ${unit}: solo cantidades enteras.`;
            const signRule = allowNegative
                ? ' En ajuste puedes usar +/- o el boton +/- para cambiar el signo.'
                : '';
            form.qtyHelp.textContent = `${quantityRule}${signRule}`;
        }
    };

    const normalizeQuantityFieldValue = ({ commit = false } = {}) => {
        if (!(form.cantidad instanceof HTMLInputElement)) {
            return '';
        }

        const unit = currentQuantityUnit();
        const allowNegative = quantityInputAllowsNegative();
        const sanitized = sanitizeQuantityDraft(form.cantidad.value, { unit, allowNegative });
        if (form.cantidad.value !== sanitized) {
            form.cantidad.value = sanitized;
        }

        if (!commit || isIncompleteQuantityValue(sanitized)) {
            return sanitized;
        }

        const numeric = allowNegative
            ? toNumber(sanitized, 0)
            : Math.abs(toNumber(sanitized, 0));
        const formatted = formatQuantityNumber(numeric, unit, false);
        form.cantidad.value = formatted;
        return formatted;
    };

    const toggleQuantitySign = () => {
        if (!(form.cantidad instanceof HTMLInputElement) || !quantityInputAllowsNegative()) {
            return;
        }

        const currentValue = sanitizeQuantityDraft(form.cantidad.value, {
            unit: currentQuantityUnit(),
            allowNegative: true,
        });
        form.cantidad.value = currentValue.startsWith('-')
            ? currentValue.slice(1)
            : `-${currentValue}`;

        form.cantidad.focus({ preventScroll: true });
        const cursor = form.cantidad.value.length;
        if (typeof form.cantidad.setSelectionRange === 'function') {
            form.cantidad.setSelectionRange(cursor, cursor);
        }
        form.cantidad.dispatchEvent(new Event('input', { bubbles: true }));
    };

    const syncQuantityField = (product = null, defaultValue = null) => {
        const type = String(form.tipo?.value || 'entrada');
        configureQuantityInput(form.cantidad, product?.unidad || currentProduct()?.unidad || 'UND', {
            min: type === 'ajuste' ? '-999999999' : '0',
            allowNegative: type === 'ajuste',
            defaultValue,
            fallbackIntegerPlaceholder: type === 'ajuste' ? '0' : '1',
        });
        syncQuantityAssist(product);
    };

    const syncMoneyFields = ({ cost = null, total = null } = {}) => {
        configureMoneyInput(form.costo, { min: '0', defaultValue: cost });
        configureMoneyInput(form.total, { min: '0', defaultValue: total });
    };

    const nowInputValue = () => {
        const now = new Date();
        const pad = (n) => String(n).padStart(2, '0');
        return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}T${pad(now.getHours())}:${pad(now.getMinutes())}`;
    };

    const signedQuantity = (type, qty) => {
        const quantity = toNumber(qty, 0);
        const safe = Math.abs(quantity);
        if (type === 'entrada') return safe;
        if (type === 'salida' || type === 'transferencia') return safe * -1;
        return quantity;
    };

    const setTableLoading = () => {
        if (ui.tbody instanceof HTMLElement) {
            ui.tbody.innerHTML = '<tr><td colspan="9" class="py-4 text-muted">Cargando movimientos...</td></tr>';
        }
        if (ui.mobileCards instanceof HTMLElement) {
            ui.mobileCards.innerHTML = '<div class="products-mobile-empty">Cargando movimientos...</div>';
        }
    };

    const paginationMarkup = (meta) => {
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

    const detailMetricMarkup = (label, value, note = '') => `
        <article class="movimientos-detail-metric">
            <span class="movimientos-detail-metric-label">${e(label)}</span>
            <strong class="movimientos-detail-metric-value">${e(textOr(value, '-'))}</strong>
            <p class="movimientos-detail-metric-note mb-0">${e(textOr(note, 'Sin observaciones adicionales.'))}</p>
        </article>
    `;

    const detailFieldMarkup = (label, value, { wide = false, raw = false } = {}) => `
        <div class="movimientos-detail-field${wide ? ' is-wide' : ''}">
            <span class="movimientos-detail-label">${e(label)}</span>
            <strong class="movimientos-detail-value">${raw ? String(value || '') : e(textOr(value, '-'))}</strong>
        </div>
    `;

    const detailCardMarkup = (title, description, fieldsMarkup, icon) => `
        <article class="movimientos-detail-card">
            <div class="movimientos-detail-card-head">
                <span class="movimientos-detail-card-icon">
                    <i class="${e(icon || 'bi bi-info-circle')}" aria-hidden="true"></i>
                </span>
                <div class="movimientos-detail-card-copy">
                    <h3 class="movimientos-detail-card-title">${e(title)}</h3>
                    <p>${e(description)}</p>
                </div>
            </div>
            <div class="movimientos-detail-fields">
                ${fieldsMarkup}
            </div>
        </article>
    `;

    const movementImpactNote = (type) => {
        const normalized = String(type || '').trim().toLowerCase();
        if (normalized === 'entrada') {
            return 'Incrementa el stock disponible en el almacen seleccionado.';
        }
        if (normalized === 'salida') {
            return 'Descuenta existencias del stock del almacen.';
        }
        if (normalized === 'transferencia') {
            return 'Representa salida del almacen origen para su traslado.';
        }
        return 'Ajuste manual que puede sumar o restar existencias segun la cantidad registrada.';
    };

    const quantityWithUnit = (quantity, unit) => {
        const numeric = String(quantity ?? '').trim();
        const suffix = String(unit ?? '').trim();
        return [numeric, suffix].filter((part) => part !== '').join(' ').trim() || '0';
    };

    const isPosManagedSalida = (row) => String(row?.tipo || '').trim().toLowerCase() === 'salida';
    const posManagedSalidaMessage = 'Las salidas de inventario se gestionan desde el POS de venta.';
    const movementActionButtonsMarkup = (row) => {
        const movementId = Number(row?.id || 0);
        const baseView = `
            <button type="button" class="btn btn-sm master-action-btn master-action-btn-view js-mov-view" data-id="${movementId}" title="Ver detalle" aria-label="Ver detalle">
                <i class="bi bi-eye" aria-hidden="true"></i>
            </button>
        `;

        if (isPosManagedSalida(row)) {
            return baseView;
        }

        return `
            ${baseView}
            <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-mov-edit" data-id="${movementId}" title="Editar movimiento" aria-label="Editar movimiento">
                <i class="bi bi-pencil-square" aria-hidden="true"></i>
            </button>
            <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-mov-delete" data-id="${movementId}" title="Eliminar movimiento" aria-label="Eliminar movimiento">
                <i class="bi bi-trash3" aria-hidden="true"></i>
            </button>
        `;
    };

    const openDetailModal = (id) => {
        const row = state.rows.get(Number(id || 0));
        if (!row || !(detail.body instanceof HTMLElement)) {
            notify('warning', 'No se encontro el detalle del movimiento seleccionado.');
            return;
        }

        const typeLabel = textOr(row.tipo_label, 'Movimiento');
        const productLabel = [textOr(row.producto_sku, '-'), textOr(row.producto_nombre, 'Sin producto')]
            .filter((part) => part !== '')
            .join(' | ');

        if (detail.title instanceof HTMLElement) {
            detail.title.textContent = `Movimiento #${textOr(row.id, '0')}`;
        }
        if (detail.subtitle instanceof HTMLElement) {
            detail.subtitle.textContent = `${typeLabel} | ${textOr(row.created_at_label, '-')} | ${productLabel}`;
        }

        const detailSummary = `
            <div class="movimientos-detail-summary">
                ${detailMetricMarkup('Impacto en stock', textOr(row.cantidad_label, '0'), movementImpactNote(row.tipo))}
                ${detailMetricMarkup('Costo unitario', `${textOr(row.moneda, 'VES')} ${textOr(row.costo_unitario_label, '0,00')}`, `Unidad base: ${textOr(row.producto_unidad, 'N/D')}`)}
                ${detailMetricMarkup('Total movimiento', `${textOr(row.moneda, 'VES')} ${textOr(row.total_label, '0,00')}`, textOr(row.motivo, 'Sin motivo registrado.'))}
            </div>
        `;

        const generalCard = detailCardMarkup(
            'Registro',
            'Datos de control y trazabilidad del movimiento.',
            [
                detailFieldMarkup('Fecha y hora', textOr(row.created_at_label, '-')),
                detailFieldMarkup('Usuario responsable', textOr(row.usuario_nombre, 'Sistema')),
                detailFieldMarkup('Tipo de movimiento', statusBadgeMarkup(typeLabel, row.tipo_badge || 'is-neutral'), { raw: true }),
                detailFieldMarkup('ID interno', String(row.id || 0)),
                detailFieldMarkup('Motivo', textOr(row.motivo, 'Sin motivo registrado'), { wide: true }),
                detailFieldMarkup('Referencia', textOr(row.referencia_documento, 'Sin referencia registrada'), { wide: true }),
            ].join(''),
            'bi bi-journal-text',
        );

        const locationCard = detailCardMarkup(
            'Ubicacion',
            'Sucursal y almacen impactados por este movimiento.',
            [
                detailFieldMarkup('Sucursal', textOr(row.sucursal_nombre, 'Sin sucursal'), { wide: true }),
                detailFieldMarkup('Codigo sucursal', textOr(row.sucursal_codigo, '-')),
                detailFieldMarkup('Almacen', textOr(row.almacen_nombre, 'Sin almacen'), { wide: true }),
                detailFieldMarkup('Codigo almacen', textOr(row.almacen_codigo, '-')),
                detailFieldMarkup('Estado almacen', statusBadgeMarkup(row.almacen_activo ? 'Activo' : 'Inactivo', row.almacen_activo ? 'is-success' : 'is-danger'), { raw: true, wide: true }),
            ].join(''),
            'bi bi-buildings',
        );

        const productCard = detailCardMarkup(
            'Producto',
            'Informacion del item afectado dentro del inventario.',
            [
                detailFieldMarkup('Producto', textOr(row.producto_nombre, 'Sin producto'), { wide: true }),
                detailFieldMarkup('SKU', textOr(row.producto_sku, '-')),
                detailFieldMarkup('Categoria', textOr(row.categoria_nombre, 'Sin categoria')),
                detailFieldMarkup('Unidad', textOr(row.producto_unidad, 'N/D')),
                detailFieldMarkup('Estado producto', statusBadgeMarkup(row.producto_activo ? 'Activo' : 'Inactivo', row.producto_activo ? 'is-success' : 'is-danger'), { raw: true, wide: true }),
            ].join(''),
            'bi bi-box-seam',
        );

        const impactCard = detailCardMarkup(
            'Impacto',
            'Resumen numerico del efecto aplicado sobre el stock y la valorizacion.',
            [
                detailFieldMarkup('Cantidad registrada', quantityWithUnit(row.cantidad, row.producto_unidad)),
                detailFieldMarkup('Variacion de stock', textOr(row.cantidad_label, '0')),
                detailFieldMarkup('Moneda', textOr(row.moneda, 'VES')),
                detailFieldMarkup('Costo unitario', `${textOr(row.moneda, 'VES')} ${textOr(row.costo_unitario_label, '0,00')}`),
                detailFieldMarkup('Total', `${textOr(row.moneda, 'VES')} ${textOr(row.total_label, '0,00')}`, { wide: true }),
            ].join(''),
            'bi bi-graph-up-arrow',
        );

        detail.body.innerHTML = `
            ${detailSummary}
            <div class="movimientos-detail-grid">
                ${generalCard}
                ${locationCard}
                ${productCard}
                ${impactCard}
            </div>
        `;

        detailModal?.show();
    };

    const renderCards = (rows) => {
        if (!(ui.mobileCards instanceof HTMLElement)) return;

        if (!rows.length) {
            ui.mobileCards.innerHTML = '<div class="products-mobile-empty">No hay movimientos registrados.</div>';
            return;
        }

        ui.mobileCards.innerHTML = rows.map((row) => `
            <article class="products-mobile-card movimientos-mobile-card">
                <div class="products-mobile-card-head">
                    <span class="table-status ${e(row.tipo_badge)}">${e(row.tipo_label)}</span>
                    <span class="products-mobile-meta"><i class="bi bi-clock-history" aria-hidden="true"></i>${e(row.created_at_label || '')}</span>
                </div>
                <div class="movimientos-mobile-block">
                    <p class="movimientos-mobile-label mb-1">Almacen</p>
                    <p class="products-mobile-title mb-1">${e(row.almacen_nombre)}</p>
                    <p class="products-mobile-meta mb-2"><i class="bi bi-building" aria-hidden="true"></i>${e(row.almacen_codigo)} | ${e(row.sucursal_codigo)}</p>
                </div>
                <div class="movimientos-mobile-block">
                    <p class="movimientos-mobile-label mb-1">Producto</p>
                    <p class="products-mobile-title mb-1">${e(row.producto_nombre)}</p>
                    <p class="products-mobile-meta mb-2"><i class="bi bi-upc-scan" aria-hidden="true"></i>${e(row.producto_sku)}</p>
                </div>
                <div class="products-mobile-foot">
                    <span class="products-mobile-chip"><i class="bi bi-box-seam" aria-hidden="true"></i>${e(row.cantidad_label)}</span>
                    <span class="products-mobile-chip"><i class="bi bi-cash-stack" aria-hidden="true"></i>${e(row.moneda)} ${e(row.costo_unitario_label)}</span>
                    <span class="products-mobile-chip"><i class="bi bi-calculator" aria-hidden="true"></i>${e(row.moneda)} ${e(row.total_label)}</span>
                </div>
                <p class="products-mobile-meta mb-2"><i class="bi bi-person" aria-hidden="true"></i>${e(row.usuario_nombre || 'Sistema')}</p>
                ${isPosManagedSalida(row) ? `<p class="products-mobile-meta mb-2"><i class="bi bi-shop" aria-hidden="true"></i>${e(posManagedSalidaMessage)}</p>` : ''}
                <div class="master-mobile-card-actions">
                    ${movementActionButtonsMarkup(row)}
                </div>
            </article>
        `).join('');
    };

    const renderTable = (rows) => {
        if (!(ui.tbody instanceof HTMLElement)) return;

        if (!rows.length) {
            ui.tbody.innerHTML = '<tr><td colspan="9" class="py-4 text-muted">No hay movimientos registrados.</td></tr>';
            return;
        }

        ui.tbody.innerHTML = rows.map((row) => `
            <tr>
                <td><span class="master-code-chip"><i class="bi bi-clock-history" aria-hidden="true"></i>${e(row.created_at_label || '')}</span></td>
                <td><span class="table-status ${e(row.tipo_badge)}">${e(row.tipo_label)}</span></td>
                <td>
                    <div class="movimientos-table-entity">
                        <span class="master-code-chip"><i class="bi bi-building" aria-hidden="true"></i>${e(row.almacen_codigo)}</span>
                        <span class="movimientos-table-title">${e(row.almacen_nombre)}</span>
                    </div>
                </td>
                <td>
                    <div class="movimientos-table-entity">
                        <span class="master-code-chip"><i class="bi bi-upc-scan" aria-hidden="true"></i>${e(row.producto_sku)}</span>
                        <span class="movimientos-table-title">${e(row.producto_nombre)}</span>
                    </div>
                </td>
                <td><span class="stock-value-chip ${Number(row.cantidad_signed || 0) < 0 ? 'is-negative' : 'is-highlight'}">${e(row.cantidad_label)}</span></td>
                <td><span class="stock-value-chip">${e(row.moneda)} ${e(row.costo_unitario_label)}</span></td>
                <td><span class="stock-value-chip is-highlight">${e(row.moneda)} ${e(row.total_label)}</span></td>
                <td>${e(row.usuario_nombre || 'Sistema')}</td>
                <td class="text-end master-actions-col">
                    ${movementActionButtonsMarkup(row)}
                </td>
            </tr>
        `).join('');
    };

    const loadList = async () => {
        state.requestToken += 1;
        const token = state.requestToken;
        setTableLoading();

        try {
            const params = new URLSearchParams();
            params.set('page', String(state.page));
            if (state.search) {
                params.set('q', state.search);
            }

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
            if (token !== state.requestToken) {
                return;
            }

            const rows = Array.isArray(payload.rows) ? payload.rows : [];
            state.rows = new Map(rows.map((row) => [Number(row.id), row]));
            syncMovSummary(payload.summary || {});
            renderTable(rows);
            renderCards(rows);
            if (ui.pagination instanceof HTMLElement) {
                ui.pagination.innerHTML = paginationMarkup(payload.pagination);
            }
        } catch {
            if (ui.tbody instanceof HTMLElement) {
                ui.tbody.innerHTML = '<tr><td colspan="9" class="py-4 text-danger">Error cargando movimientos.</td></tr>';
            }
            if (ui.mobileCards instanceof HTMLElement) {
                ui.mobileCards.innerHTML = '<div class="products-mobile-empty text-danger">Error cargando movimientos.</div>';
            }
            if (ui.pagination instanceof HTMLElement) {
                ui.pagination.innerHTML = '';
            }
            syncMovSummary({});
        }
    };

    const clearErrors = () => {
        if (!(form.form instanceof HTMLFormElement)) return;
        form.form.querySelectorAll('.is-invalid').forEach((element) => element.classList.remove('is-invalid'));
        Object.values(form.errors).forEach((element) => {
            if (element instanceof HTMLElement) {
                element.textContent = '';
            }
        });
    };

    const setFieldError = (field, message) => {
        const key = String(field || '');
        const value = String(message || '');
        const target = form.errors[key];

        if (key === 'producto_id') {
            if (form.productoSearch instanceof HTMLInputElement) {
                form.productoSearch.classList.add('is-invalid');
            }
        } else {
            const input = form.form?.querySelector(`[name="${key}"]`);
            if (input instanceof HTMLElement) {
                input.classList.add('is-invalid');
            }
        }

        if (target instanceof HTMLElement) {
            target.textContent = value;
        }
    };

    const applyValidationErrors = (payload) => {
        const errors = payload?.errors;
        if (!(errors && typeof errors === 'object')) {
            return false;
        }

        Object.entries(errors).forEach(([field, values]) => {
            if (!Array.isArray(values) || values.length === 0) return;
            setFieldError(field, String(values[0]));
        });
        return true;
    };

    const setCurrencyUnits = (currency) => {
        const unit = normalizeCurrency(currency);
        if (form.costoUnit instanceof HTMLElement) {
            form.costoUnit.textContent = unit;
        }
        if (form.totalUnit instanceof HTMLElement) {
            form.totalUnit.textContent = unit;
        }
    };

    const updateTypeHelp = () => {
        const type = String(form.tipo?.value || 'entrada');
        if (form.qtySign instanceof HTMLElement) {
            form.qtySign.textContent = type === 'entrada' ? '+' : (type === 'ajuste' ? '+/-' : '-');
        }
        if (form.tipoHelp instanceof HTMLElement) {
            if (type === 'entrada') {
                form.tipoHelp.textContent = 'Entrada: la cantidad se suma al stock.';
            } else if (type === 'transferencia') {
                form.tipoHelp.textContent = 'Transferencia: descuenta stock del almacen origen.';
            } else {
                form.tipoHelp.textContent = 'Ajuste: usa cantidad positiva para sumar o negativa para restar.';
            }
        }

        if (type !== 'ajuste' && form.cantidad instanceof HTMLInputElement) {
            const value = toNumber(form.cantidad.value, 0);
            if (value < 0) {
                form.cantidad.value = formatQuantityNumber(Math.abs(value), currentProduct()?.unidad || 'UND', false);
            }
        }

        syncQuantityField();
        normalizeQuantityFieldValue({ commit: false });
    };

    const updateTotal = () => {
        if (!(form.total instanceof HTMLInputElement)) return;
        const qty = Math.abs(toNumber(form.cantidad?.value, 0));
        const cost = Math.max(0, toNumber(form.costo?.value, 0));
        form.total.value = formatMoneyNumber(qty * cost, false);
    };

    const renderAlmacenOptions = (selectedId = 0) => {
        if (!(form.almacen instanceof HTMLSelectElement)) return;
        const selected = Number(selectedId || 0);
        const options = state.options.almacenes.map((row) => {
            const isSelected = selected > 0 && Number(row.id) === selected;
            const status = row.activo ? '' : ' (Inactivo)';
            return `<option value="${row.id}" ${isSelected ? 'selected' : ''}>${e(row.label)}${status}</option>`;
        });
        form.almacen.innerHTML = `<option value="">Selecciona un almacen</option>${options.join('')}`;
    };

    const productCodes = (product) => {
        if (!(product && typeof product === 'object')) {
            return [];
        }
        return [
            product.sku,
            product.codigo_barras,
            product.codigo_barra,
            product.codigo_qr,
            product.qr_code,
        ].filter((value) => String(value || '').trim() !== '');
    };

    const buildProductIndex = (product) => {
        const sku = String(product.sku || '').trim();
        const nombre = String(product.nombre || '').trim();
        const barcode = String(product.codigo_barras || '').trim();
        const qr = String(product.codigo_qr || '').trim();
        return [
            sku,
            nombre,
            String(product.label || ''),
            barcode,
            qr,
        ].join(' ').toLowerCase();
    };

    const buildProductsMap = () => {
        state.productsById = new Map();
        state.options.productos.forEach((row) => {
            const item = {
                ...row,
                id: Number(row.id || 0),
                moneda: normalizeCurrency(row.moneda),
                search_index: buildProductIndex(row),
            };
            if (item.id > 0) {
                state.productsById.set(item.id, item);
            }
        });
    };

    const productMainLabel = (product) => `${String(product.sku || '').trim()} | ${String(product.nombre || '').trim()}`;

    const selectedProductText = (product) => {
        const unit = product.unidad ? ` | Unidad: ${product.unidad}` : '';
        const extraCode = product.codigo_barras
            ? ` | Barras: ${product.codigo_barras}`
            : product.codigo_qr
                ? ` | QR: ${product.codigo_qr}`
                : '';
        return `Seleccionado: ${productMainLabel(product)}${unit}${extraCode} | Costo base: ${normalizeCurrency(product.moneda)} ${product.costo_base_label}`;
    };

    const clearProductSelection = () => {
        state.selectedProductId = 0;
        if (form.productoId instanceof HTMLInputElement) {
            form.productoId.value = '';
        }
        if (form.productoSelected instanceof HTMLElement) {
            form.productoSelected.textContent = 'Sin producto seleccionado.';
        }
        setCurrencyUnits('VES');
        syncQuantityField(null, String(form.tipo?.value || 'entrada') === 'ajuste' ? 0 : 1);
    };

    const selectProduct = (product, options = {}) => {
        const selected = product && typeof product === 'object' ? product : null;
        if (!selected) {
            clearProductSelection();
            return;
        }

        state.selectedProductId = Number(selected.id || 0);
        if (form.productoId instanceof HTMLInputElement) {
            form.productoId.value = String(state.selectedProductId || '');
        }
        if (form.productoSearch instanceof HTMLInputElement) {
            form.productoSearch.value = productMainLabel(selected);
            form.productoSearch.classList.remove('is-invalid');
        }
        if (form.productoSelected instanceof HTMLElement) {
            form.productoSelected.textContent = selectedProductText(selected);
        }

        setCurrencyUnits(selected.moneda);
        syncQuantityField(selected);
        syncMoneyFields();

        const applyCost = options.applyCost !== false;
        if (applyCost && form.costo instanceof HTMLInputElement) {
            form.costo.value = formatMoneyNumber(toNumber(selected.costo_base, 0), false);
            updateTotal();
        }
    };

    const closeProductResults = () => {
        if (!(form.productoResults instanceof HTMLElement)) return;
        form.productoResults.classList.add('d-none');
        form.productoResults.innerHTML = '';
        state.pickerOpen = false;
    };

    const openProductResults = () => {
        if (!(form.productoResults instanceof HTMLElement)) return;
        form.productoResults.classList.remove('d-none');
        state.pickerOpen = true;
    };

    const resetProductTapSelection = () => {
        productTapSelection.option = null;
        productTapSelection.identifier = null;
        productTapSelection.startX = 0;
        productTapSelection.startY = 0;
        productTapSelection.moved = false;
    };

    const resolveProductOption = (target) => {
        if (!(target instanceof Element)) {
            return null;
        }

        const option = target.closest('.js-mov-product-option');
        return option instanceof HTMLElement ? option : null;
    };

    const resolveProductOptionFromEvent = (event) => {
        const direct = resolveProductOption(event?.target);
        if (direct instanceof HTMLElement) {
            return direct;
        }

        if (typeof event?.composedPath === 'function') {
            const hit = event.composedPath().find((node) => resolveProductOption(node) instanceof HTMLElement);
            return resolveProductOption(hit);
        }

        return null;
    };

    const trackedTouchFromEvent = (event) => {
        const changedTouches = Array.from(event?.changedTouches || []);
        if (changedTouches.length === 0) {
            return null;
        }

        if (productTapSelection.identifier === null) {
            return changedTouches[0] || null;
        }

        return changedTouches.find((touch) => touch.identifier === productTapSelection.identifier) || changedTouches[0] || null;
    };

    const productTapMoved = (touch) => {
        if (!(touch && typeof touch.clientX === 'number' && typeof touch.clientY === 'number')) {
            return productTapSelection.moved;
        }

        return productTapSelection.moved
            || Math.abs(touch.clientX - productTapSelection.startX) > productTapThreshold
            || Math.abs(touch.clientY - productTapSelection.startY) > productTapThreshold;
    };

    const filterProducts = (term) => {
        const query = String(term || '').trim().toLowerCase();
        const items = state.options.productos.map((row) => ({
            ...row,
            id: Number(row.id || 0),
            moneda: normalizeCurrency(row.moneda),
            search_index: String(row.search_index || buildProductIndex(row)),
        }));

        if (query === '') {
            return items.slice(0, 30);
        }

        return items.filter((item) => item.search_index.includes(query)).slice(0, 50);
    };

    const renderProductResults = (items) => {
        if (!(form.productoResults instanceof HTMLElement)) return;

        if (!Array.isArray(items) || items.length === 0) {
            form.productoResults.innerHTML = '<div class="stock-product-empty">No se encontraron productos con ese criterio.</div>';
            openProductResults();
            return;
        }

        form.productoResults.innerHTML = items.map((item) => {
            const unit = item.unidad ? `<span class="stock-product-option-meta-chip">${e(item.unidad)}</span>` : '';
            const barcode = item.codigo_barras ? `<span class="stock-product-option-meta-chip">Barra: ${e(item.codigo_barras)}</span>` : '';
            const qr = item.codigo_qr ? `<span class="stock-product-option-meta-chip">QR: ${e(item.codigo_qr)}</span>` : '';
            const status = item.activo ? '' : '<span class="stock-product-option-meta-chip is-inactive">Inactivo</span>';
            return `
                <button type="button" class="stock-product-option js-mov-product-option" data-id="${item.id}">
                    <span class="stock-product-option-title">${e(productMainLabel(item))}</span>
                    <span class="stock-product-option-meta">
                        <span class="stock-product-option-meta-chip">Costo: ${e(item.moneda)} ${e(item.costo_base_label)}</span>
                        ${unit}
                        ${barcode}
                        ${qr}
                        ${status}
                    </span>
                </button>
            `;
        }).join('');
        openProductResults();
    };

    const selectProductOption = (optionElement, event = null) => {
        const option = optionElement instanceof HTMLElement ? optionElement : null;
        if (!option) return false;

        const productId = Number(option.dataset.id || 0);
        const product = state.productsById.get(productId);
        if (!product) return false;

        if (event?.cancelable) {
            event.preventDefault();
        }
        if (typeof event?.stopPropagation === 'function') {
            event.stopPropagation();
        }

        selectProduct(product, { applyCost: true });
        closeProductResults();
        if (form.productoSearch instanceof HTMLInputElement) {
            form.productoSearch.blur();
        }

        return true;
    };

    const findProductByCode = (rawValue) => {
        const scanned = normalizeCode(rawValue);
        if (scanned === '') {
            return null;
        }

        const exact = state.options.productos.find((product) => {
            const codes = productCodes(product).map((code) => normalizeCode(code));
            return codes.some((code) => code !== '' && code === scanned);
        });
        if (exact) {
            return exact;
        }

        const matches = state.options.productos.filter((product) => {
            const codes = productCodes(product).map((code) => normalizeCode(code));
            return codes.some((code) => code !== '' && code.includes(scanned));
        });

        if (matches.length === 1) {
            return matches[0];
        }

        return null;
    };

    const loadOptions = async () => {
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
        state.options.almacenes = Array.isArray(payload.almacenes) ? payload.almacenes : [];
        state.options.productos = Array.isArray(payload.productos) ? payload.productos : [];
        state.options.tipos = Array.isArray(payload.tipos) ? payload.tipos : [];
        buildProductsMap();

        const currentAlmacen = Number(form.almacen?.value || 0);
        renderAlmacenOptions(currentAlmacen);
    };

    const resetForm = () => {
        if (!(form.form instanceof HTMLFormElement)) return;

        clearErrors();
        form.form.reset();
        clearProductSelection();
        closeProductResults();

        if (form.id instanceof HTMLInputElement) {
            form.id.value = '';
        }
        if (form.title instanceof HTMLElement) {
            form.title.textContent = 'Nuevo movimiento';
        }
        if (form.submit instanceof HTMLElement) {
            form.submit.setAttribute('title', 'Guardar');
            form.submit.setAttribute('aria-label', 'Guardar');
        }
        if (form.fecha instanceof HTMLInputElement) {
            form.fecha.value = nowInputValue();
        }
        if (form.tipo instanceof HTMLSelectElement) {
            form.tipo.value = 'entrada';
        }
        if (form.almacen instanceof HTMLSelectElement) {
            renderAlmacenOptions(0);
        }
        if (form.productoSearch instanceof HTMLInputElement) {
            form.productoSearch.value = '';
        }
        syncMoneyFields({ cost: 0, total: 0 });

        updateTypeHelp();
        syncQuantityField(null, 1);
        updateTotal();
    };

    const openCreateModal = async () => {
        try {
            await loadOptions();
        } catch {
            notify('error', 'No se pudieron cargar las opciones para movimientos.');
            return;
        }

        resetForm();
        modal?.show();
    };

    const openEditModal = async (id) => {
        const row = state.rows.get(Number(id || 0));
        if (!row || !(form.form instanceof HTMLFormElement)) {
            return;
        }

        if (isPosManagedSalida(row)) {
            notify('warning', posManagedSalidaMessage);
            return;
        }

        try {
            await loadOptions();
        } catch {
            notify('error', 'No se pudieron cargar las opciones para movimientos.');
            return;
        }

        clearErrors();
        if (form.id instanceof HTMLInputElement) {
            form.id.value = String(row.id);
        }
        if (form.title instanceof HTMLElement) {
            form.title.textContent = 'Editar movimiento';
        }
        if (form.submit instanceof HTMLElement) {
            form.submit.setAttribute('title', 'Actualizar');
            form.submit.setAttribute('aria-label', 'Actualizar');
        }

        if (form.fecha instanceof HTMLInputElement) {
            form.fecha.value = String(row.created_at_input || nowInputValue());
        }
        if (form.tipo instanceof HTMLSelectElement) {
            form.tipo.value = String(row.tipo || 'entrada');
        }

        renderAlmacenOptions(Number(row.almacen_id || 0));
        if (form.almacen instanceof HTMLSelectElement) {
            form.almacen.value = String(row.almacen_id || '');
        }

        const product = state.productsById.get(Number(row.producto_id || 0)) || {
            id: Number(row.producto_id || 0),
            sku: row.producto_sku,
            nombre: row.producto_nombre,
            unidad: row.producto_unidad,
            moneda: normalizeCurrency(row.moneda || 'VES'),
            costo_base: row.costo_unitario,
            costo_base_label: row.costo_unitario_label,
        };
        selectProduct(product, { applyCost: false });

        const qty = String(row.tipo || '') === 'ajuste'
            ? Number(row.cantidad_signed || 0)
            : Math.abs(Number(row.cantidad || 0));
        syncQuantityField(product, qty);
        syncMoneyFields({ cost: row.costo_unitario || 0 });
        if (form.motivo instanceof HTMLInputElement) {
            form.motivo.value = String(row.motivo || '');
        }
        if (form.referencia instanceof HTMLInputElement) {
            form.referencia.value = String(row.referencia_documento || '');
        }

        updateTypeHelp();
        updateTotal();
        modal?.show();
    };

    const collectPayload = () => {
        const data = new FormData();
        data.append('fecha_movimiento', String(form.fecha?.value || '').trim());
        data.append('tipo', String(form.tipo?.value || 'entrada'));
        data.append('almacen_id', String(form.almacen?.value || ''));
        data.append('producto_id', String(form.productoId?.value || ''));

        const type = String(form.tipo?.value || 'entrada');
        const rawQty = normalizeQuantityFieldValue({ commit: true });
        if (isIncompleteQuantityValue(rawQty)) {
            data.append('cantidad', rawQty);
        } else if (type === 'ajuste') {
            data.append('cantidad', rawQty);
        } else {
            data.append(
                'cantidad',
                formatQuantityNumber(Math.abs(toNumber(rawQty, 0)), currentProduct()?.unidad || 'UND', false),
            );
        }

        const cost = Math.max(0, toNumber(form.costo?.value, 0));
        data.append('costo_unitario', formatMoneyNumber(cost, false));

        data.append('motivo', String(form.motivo?.value || '').trim());
        data.append('referencia_documento', String(form.referencia?.value || '').trim());

        return data;
    };

    const submitForm = async () => {
        if (!(form.form instanceof HTMLFormElement)) return;

        normalizeQuantityFieldValue({ commit: true });
        clearErrors();
        const id = Number(form.id?.value || 0);
        const isUpdate = id > 0;
        const endpoint = isUpdate ? routeWithId(urls.update, id) : urls.store;
        const payload = collectPayload();
        if (isUpdate) {
            payload.append('_method', 'PUT');
        }

        if (form.submit instanceof HTMLButtonElement) {
            form.submit.disabled = true;
        }

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: payload,
            });

            const body = await response.json().catch(() => ({}));
            if (response.status === 422) {
                const hasFieldErrors = applyValidationErrors(body);
                if (!hasFieldErrors && body?.message) {
                    notify('error', body.message);
                }
                return;
            }

            if (!response.ok || body?.ok === false) {
                notify('error', body?.message || 'No se pudo guardar el movimiento.');
                return;
            }

            notify('success', body?.message || (isUpdate ? 'Movimiento actualizado.' : 'Movimiento registrado.'));
            modal?.hide();
            await loadList();
        } catch {
            notify('error', 'Error de conexion guardando el movimiento.');
        } finally {
            if (form.submit instanceof HTMLButtonElement) {
                form.submit.disabled = false;
            }
        }
    };

    const deleteMovement = async (id) => {
        const movementId = Number(id || 0);
        if (movementId <= 0) {
            return;
        }

        const row = state.rows.get(movementId);
        if (isPosManagedSalida(row)) {
            notify('warning', posManagedSalidaMessage);
            return;
        }
        const confirmed = await confirmWithKeyword({
            title: 'Eliminar movimiento',
            text: `Esta accion revertira el impacto en stock y eliminara el movimiento de ${row?.producto_nombre || 'este producto'}.`,
            confirmButtonText: 'Eliminar',
        });
        if (!confirmed) {
            return;
        }

        const body = new FormData();
        body.append('_method', 'DELETE');
        body.append('confirmation', 'CONFIRMAR');

        try {
            const response = await fetch(routeWithId(urls.destroy, movementId), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body,
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok || payload?.ok === false) {
                notify('error', payload?.message || 'No se pudo eliminar el movimiento.');
                return;
            }

            notify('success', payload?.message || 'Movimiento eliminado.');
            await loadList();
        } catch {
            notify('error', 'Error de conexion eliminando el movimiento.');
        }
    };

    const barcodeFormats = [
        'qr_code',
        'code_128',
        'code_39',
        'code_93',
        'codabar',
        'ean_13',
        'ean_8',
        'upc_a',
        'upc_e',
        'itf',
        'data_matrix',
        'pdf417',
    ];
    const isTouchTabletOrPhone = () => {
        const viewportWidth = Number(window.innerWidth || document.documentElement?.clientWidth || 0);
        const viewportHeight = Number(window.innerHeight || document.documentElement?.clientHeight || 0);
        const shortSide = Math.min(viewportWidth || 0, viewportHeight || 0);
        const coarsePointer = window.matchMedia('(pointer: coarse)').matches || window.matchMedia('(hover: none)').matches;
        const touchPoints = Number(navigator.maxTouchPoints || navigator.msMaxTouchPoints || 0);
        return (coarsePointer || touchPoints > 0) && shortSide > 0 && shortSide <= 1024;
    };
    const isMobileScannerView = () => isTouchTabletOrPhone();
    const isScannerSearchDevice = () => isTouchTabletOrPhone();

    const syncSearchScannerAvailability = () => {
        const enabled = isScannerSearchDevice();
        root.classList.toggle('is-search-scanner-enabled', enabled);
        if (ui.searchScanner instanceof HTMLButtonElement) {
            ui.searchScanner.disabled = !enabled;
            ui.searchScanner.setAttribute('aria-hidden', enabled ? 'false' : 'true');
        }
    };

    const scannerTargetLabel = () => scanner.target === 'search' ? 'busqueda de movimientos' : 'selector de producto';

    const setScannerStatus = (message, mode = 'info') => {
        if (!(scanner.status instanceof HTMLElement)) return;
        scanner.status.textContent = String(message || '');
        scanner.status.classList.remove('is-error', 'is-success');
        if (mode === 'error') {
            scanner.status.classList.add('is-error');
        }
        if (mode === 'success') {
            scanner.status.classList.add('is-success');
        }
    };

    const playScannerBeep = (kind = 'ok') => {
        playScannerSound(kind);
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
            scanner.detector = new window.BarcodeDetector({ formats: barcodeFormats });
        } catch {
            scanner.detector = new window.BarcodeDetector();
        }
    };

    const fillCameraDevices = async () => {
        if (!(scanner.camera instanceof HTMLSelectElement) || !navigator.mediaDevices?.enumerateDevices) return;
        const devices = await navigator.mediaDevices.enumerateDevices();
        const cameras = devices.filter((device) => device.kind === 'videoinput');

        if (!cameras.length) {
            scanner.camera.innerHTML = '<option value="">Sin camaras disponibles</option>';
            return;
        }

        scanner.camera.innerHTML = cameras.map((camera, index) => `
            <option value="${e(camera.deviceId)}">${e(camera.label || `Camara ${index + 1}`)}</option>
        `).join('');
    };

    const applyScannedValue = (value) => {
        const scanned = String(value || '').trim();
        if (!scanned) return;
        playScannerBeep('ok');

        if (scanner.target === 'search') {
            if (ui.search instanceof HTMLInputElement) {
                ui.search.value = scanned;
                ui.search.dispatchEvent(new Event('input', { bubbles: true }));
                ui.search.dispatchEvent(new Event('change', { bubbles: true }));
            }
            notify('success', 'Codigo detectado para la busqueda de movimientos.');
            setScannerStatus(`Codigo detectado para ${scannerTargetLabel()}: ${scanned}`, 'success');
            stopScanner();
            scannerModal?.hide();
            return;
        }

        if (form.productoSearch instanceof HTMLInputElement) {
            form.productoSearch.value = scanned;
        }

        const directProduct = findProductByCode(scanned);
        if (directProduct) {
            selectProduct(directProduct, { applyCost: true });
            closeProductResults();
            notify('success', 'Producto localizado por codigo.');
            setScannerStatus(`Codigo detectado para ${scannerTargetLabel()}: ${scanned}`, 'success');
        } else {
            const filtered = filterProducts(scanned);
            renderProductResults(filtered);
            notify('warning', 'Codigo detectado. Selecciona el producto de la lista sugerida.');
            setScannerStatus(`Codigo detectado para ${scannerTargetLabel()}: ${scanned}. Selecciona el producto sugerido.`, 'success');
        }

        stopScanner();
        scannerModal?.hide();
    };

    const scanFrameLoop = async () => {
        if (!scanner.active || !scanner.detector || !(scanner.video instanceof HTMLVideoElement)) {
            return;
        }

        try {
            const results = await scanner.detector.detect(scanner.video);
            if (Array.isArray(results) && results.length > 0) {
                const code = String(results[0]?.rawValue || '').trim();
                if (code) {
                    applyScannedValue(code);
                    return;
                }
            }
        } catch {
            // Keep loop
        }

        scanner.timer = window.setTimeout(scanFrameLoop, 260);
    };

    const startScanner = async () => {
        if (!(scanner.video instanceof HTMLVideoElement)) return;
        if (!navigator.mediaDevices?.getUserMedia) {
            setScannerStatus('Este navegador no soporta acceso a camara.', 'error');
            notify('error', 'Este navegador no soporta escaneo por camara.');
            return;
        }

        if (!scanner.detector) {
            setScannerStatus('Este navegador no soporta deteccion nativa de codigos.', 'error');
            notify('warning', 'Tu navegador no soporta BarcodeDetector. Puedes cargar imagen o escribir el codigo manual.');
            return;
        }

        stopScanner();

        try {
            const preferRearCamera = isMobileScannerView();
            const selectedCamera = preferRearCamera
                ? ''
                : (scanner.camera instanceof HTMLSelectElement ? String(scanner.camera.value || '') : '');
            const videoConstraint = selectedCamera !== ''
                ? { deviceId: { exact: selectedCamera } }
                : { facingMode: { ideal: 'environment' } };

            const mediaStream = await navigator.mediaDevices.getUserMedia({
                video: videoConstraint,
                audio: false,
            });

            scanner.stream = mediaStream;
            scanner.video.srcObject = mediaStream;
            await scanner.video.play();
            scanner.active = true;
            if (scanner.wrap instanceof HTMLElement) {
                scanner.wrap.classList.add('is-scanning');
            }
            setScannerStatus('Apunta la camara al codigo de barras o QR del producto.');
            await fillCameraDevices();
            scanFrameLoop();
        } catch {
            setScannerStatus('No fue posible iniciar la camara. Revisa permisos del navegador.', 'error');
            notify('error', 'No se pudo iniciar la camara para escanear.');
        }
    };

    const scanFileImage = async (file) => {
        if (!file) return;
        if (!scanner.detector) {
            notify('warning', 'Tu navegador no soporta deteccion desde imagen.');
            return;
        }

        try {
            const bitmap = await createImageBitmap(file);
            const results = await scanner.detector.detect(bitmap);
            if (typeof bitmap.close === 'function') {
                bitmap.close();
            }

            if (!Array.isArray(results) || !results.length) {
                setScannerStatus('No se detecto ningun codigo en la imagen.', 'error');
                notify('warning', 'No se detecto codigo en la imagen seleccionada.');
                return;
            }

            const code = String(results[0]?.rawValue || '').trim();
            if (!code) {
                setScannerStatus('No se detecto ningun codigo en la imagen.', 'error');
                notify('warning', 'No se detecto codigo en la imagen seleccionada.');
                return;
            }

            applyScannedValue(code);
        } catch {
            setScannerStatus('No fue posible leer la imagen para escanear.', 'error');
            notify('error', 'Error leyendo la imagen de escaneo.');
        }
    };

    const bindEvents = () => {
        if (ui.search instanceof HTMLInputElement) {
            ui.search.addEventListener('input', () => {
                if (state.searchTimeout) {
                    window.clearTimeout(state.searchTimeout);
                }
                state.searchTimeout = window.setTimeout(() => {
                    state.search = String(ui.search?.value || '').trim();
                    state.page = 1;
                    loadList();
                }, 280);
            });
        }

        if (ui.refresh instanceof HTMLButtonElement) {
            ui.refresh.addEventListener('click', () => {
                loadList();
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

        if (ui.create instanceof HTMLButtonElement) {
            ui.create.addEventListener('click', () => {
                openCreateModal();
            });
        }

        if (ui.searchScanner instanceof HTMLButtonElement) {
            ui.searchScanner.addEventListener('click', () => {
                if (!scannerModal || ui.searchScanner?.disabled) return;
                scanner.target = 'search';
                setScannerStatus('Escaneo activo para busqueda de movimientos.');
                scannerModal.show();
            });
        }

        if (ui.pagination instanceof HTMLElement) {
            ui.pagination.addEventListener('click', (event) => {
                const button = event.target instanceof Element ? event.target.closest('[data-page]') : null;
                if (!(button instanceof HTMLElement)) return;
                const page = Number(button.dataset.page || 0);
                if (!Number.isInteger(page) || page <= 0 || page === state.page) {
                    return;
                }
                state.page = page;
                loadList();
            });
        }

        root.addEventListener('click', (event) => {
            const target = event.target instanceof Element ? event.target : null;
            if (!target) return;

            const viewBtn = target.closest('.js-mov-view');
            if (viewBtn instanceof HTMLElement) {
                openDetailModal(Number(viewBtn.dataset.id || 0));
                return;
            }

            const editBtn = target.closest('.js-mov-edit');
            if (editBtn instanceof HTMLElement) {
                openEditModal(Number(editBtn.dataset.id || 0));
                return;
            }

            const deleteBtn = target.closest('.js-mov-delete');
            if (deleteBtn instanceof HTMLElement) {
                deleteMovement(Number(deleteBtn.dataset.id || 0));
            }
        });

        if (form.form instanceof HTMLFormElement) {
            form.form.addEventListener('submit', (event) => {
                event.preventDefault();
                submitForm();
            });
        }

        if (form.tipo instanceof HTMLSelectElement) {
            form.tipo.addEventListener('change', () => {
                updateTypeHelp();
                updateTotal();
            });
        }

        if (form.cantidad instanceof HTMLInputElement) {
            form.cantidad.addEventListener('input', () => {
                normalizeQuantityFieldValue({ commit: false });
                updateTotal();
            });
            form.cantidad.addEventListener('change', () => {
                normalizeQuantityFieldValue({ commit: true });
                updateTotal();
            });
            form.cantidad.addEventListener('blur', () => {
                normalizeQuantityFieldValue({ commit: true });
                updateTotal();
            });
        }

        if (form.qtyToggle instanceof HTMLButtonElement) {
            form.qtyToggle.addEventListener('click', toggleQuantitySign);
        }

        if (form.costo instanceof HTMLInputElement) {
            form.costo.addEventListener('input', updateTotal);
            form.costo.addEventListener('change', updateTotal);
        }

        if (form.productoSearch instanceof HTMLInputElement) {
            form.productoSearch.addEventListener('focus', () => {
                renderProductResults(filterProducts(form.productoSearch.value));
            });

            form.productoSearch.addEventListener('input', () => {
                const value = String(form.productoSearch.value || '').trim();
                const selectedProduct = state.productsById.get(Number(state.selectedProductId || 0));
                if (selectedProduct && value !== productMainLabel(selectedProduct)) {
                    clearProductSelection();
                }

                const direct = findProductByCode(value);
                if (direct && normalizeCode(value) !== '') {
                    selectProduct(direct, { applyCost: true });
                    closeProductResults();
                    return;
                }

                renderProductResults(filterProducts(value));
            });

            form.productoSearch.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    closeProductResults();
                }
            });
        }

        if (form.productoResults instanceof HTMLElement) {
            form.productoResults.addEventListener('mousedown', (event) => {
                const option = resolveProductOptionFromEvent(event);
                if (!(option instanceof HTMLElement) || !event.cancelable) return;
                event.preventDefault();
            });

            form.productoResults.addEventListener('touchstart', (event) => {
                const option = resolveProductOptionFromEvent(event);
                const touch = trackedTouchFromEvent(event);
                if (!(option instanceof HTMLElement) || !touch) {
                    resetProductTapSelection();
                    return;
                }

                productTapSelection.option = option;
                productTapSelection.identifier = touch.identifier;
                productTapSelection.startX = touch.clientX;
                productTapSelection.startY = touch.clientY;
                productTapSelection.moved = false;
            }, { passive: true });

            form.productoResults.addEventListener('touchmove', (event) => {
                if (!(productTapSelection.option instanceof HTMLElement)) return;
                const touch = trackedTouchFromEvent(event);
                if (!touch) {
                    productTapSelection.moved = true;
                    return;
                }

                if (productTapMoved(touch)) {
                    productTapSelection.moved = true;
                }
            }, { passive: true });

            form.productoResults.addEventListener('touchcancel', () => {
                resetProductTapSelection();
            }, { passive: true });

            form.productoResults.addEventListener('click', (event) => {
                const option = resolveProductOptionFromEvent(event);
                selectProductOption(option, event);
            });

            form.productoResults.addEventListener('touchend', (event) => {
                const touch = trackedTouchFromEvent(event);
                const option = productTapSelection.option instanceof HTMLElement
                    ? productTapSelection.option
                    : resolveProductOptionFromEvent(event);
                const moved = productTapMoved(touch);
                resetProductTapSelection();

                if (moved) return;
                selectProductOption(option, event);
            }, { passive: false });
        }

        document.addEventListener('click', (event) => {
            if (!state.pickerOpen) return;
            const target = event.target instanceof Node ? event.target : null;
            if (!target) return;
            if (modalEl?.contains(target) && (form.productoResults?.contains(target) || form.productoSearch?.contains(target))) {
                return;
            }
            closeProductResults();
        });

        if (form.openScanner instanceof HTMLButtonElement) {
            form.openScanner.addEventListener('click', () => {
                scanner.target = 'producto';
                setScannerStatus('Escaneo activo para selector de producto.');
                scannerModal?.show();
            });
        }

        if (scannerModalEl) {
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
            scanner.start.addEventListener('click', () => {
                startScanner();
            });
        }

        if (scanner.stop instanceof HTMLButtonElement) {
            scanner.stop.addEventListener('click', () => {
                stopScanner();
                setScannerStatus('Escaneo detenido. Puedes volver a iniciar cuando quieras.');
            });
        }

        if (scanner.camera instanceof HTMLSelectElement) {
            scanner.camera.addEventListener('change', () => {
                if (scanner.active) {
                    startScanner();
                }
            });
        }

        if (scanner.file instanceof HTMLInputElement) {
            scanner.file.addEventListener('change', async () => {
                const file = scanner.file?.files?.[0];
                if (!file) return;
                await scanFileImage(file);
                scanner.file.value = '';
            });
        }

        if (modalEl instanceof HTMLElement) {
            modalEl.addEventListener('hidden.bs.modal', () => {
                clearErrors();
                closeProductResults();
                stopScanner();
            });
        }

        if (detailModalEl instanceof HTMLElement) {
            detailModalEl.addEventListener('hidden.bs.modal', () => {
                if (detail.title instanceof HTMLElement) {
                    detail.title.textContent = 'Detalle del movimiento';
                }
                if (detail.subtitle instanceof HTMLElement) {
                    detail.subtitle.textContent = 'Consulta toda la informacion registrada para este movimiento.';
                }
                if (detail.body instanceof HTMLElement) {
                    detail.body.innerHTML = '';
                }
            });
        }

        window.addEventListener('message', (event) => {
            if (event.origin !== window.location.origin) return;
            const data = event.data && typeof event.data === 'object' ? event.data : null;
            if (!data || data.type !== frameShellFullscreenStateType) return;
            setFullscreenState(Boolean(data.active), { applyLocal: false });
        });

        window.addEventListener('pagehide', () => {
            if (!state.fullscreen) return;
            if (isEmbedded) {
                void requestParentFullscreenState(false);
                return;
            }
            setFullscreenState(false, { applyLocal: true });
        });

        window.addEventListener('resize', syncSearchScannerAvailability);
        window.addEventListener('orientationchange', syncSearchScannerAvailability);
    };

    const initTooltips = () => {
        if (!(modalEl instanceof HTMLElement)) return;
        modalEl.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((node) => {
            new bootstrap.Tooltip(node);
        });
    };

    initTooltips();
    syncFullscreenButton();
    syncSearchScannerAvailability();
    bindEvents();
    loadOptions()
        .catch(() => {
            notify('warning', 'No se pudieron precargar las opciones de movimientos.');
        })
        .finally(() => {
            loadList();
        });
};

initMovimientosModule(document);
document.addEventListener('inventario:tab-mounted', (event) => {
    initMovimientosModule(event?.detail?.container || document);
});

