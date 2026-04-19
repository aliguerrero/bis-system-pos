import { playScannerSound } from './scanner-sound';

import {
    configureMoneyInput,
    configureQuantityInput,
    formatFixedNumber,
} from './inventory-number-format';

const initProductosModule = (scope = document) => {
    const root = scope.querySelector('#productos-app');
    if (!(root instanceof HTMLElement) || root.dataset.moduleReady === '1') {
        return;
    }
    root.dataset.moduleReady = '1';
    const frameShellFullscreenMessageType = 'bis:frame-shell-fullscreen';
    const frameShellFullscreenStateType = 'bis:frame-shell-fullscreen-state';
    const localFullscreenClass = 'products-local-fullscreen-open';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const defaultImageUrl = String(root.dataset.defaultImageUrl || '');
    const urls = {
        list: String(root.dataset.listUrl || ''),
        options: String(root.dataset.optionsUrl || ''),
        show: String(root.dataset.showUrlTemplate || ''),
        store: String(root.dataset.storeUrl || ''),
        update: String(root.dataset.updateUrlTemplate || ''),
        destroy: String(root.dataset.deleteUrlTemplate || ''),
        deactivate: String(root.dataset.deactivateUrlTemplate || ''),
        labelProducts: String(root.dataset.labelProductsUrl || ''),
        labelPrint: String(root.dataset.labelPrintUrl || ''),
        labelPdf: String(root.dataset.labelPdfUrl || ''),
        labelStatus: String(root.dataset.labelStatusUrl || ''),
    };

    const ui = {
        search: root.querySelector('.js-products-search'),
        searchCategory: root.querySelector('.js-products-category-filter'),
        searchScanner: root.querySelector('.js-products-search-scanner'),
        refresh: root.querySelector('.js-products-refresh'),
        labelFormatQuick: root.querySelector('.js-products-label-format'),
        labelsOpen: root.querySelector('.js-products-labels-open'),
        fullscreen: root.querySelector('.js-products-fullscreen'),
        selectPage: root.querySelector('.js-products-select-page'),
        clearSelection: root.querySelector('.js-products-clear-selection'),
        deleteSelected: root.querySelector('.js-products-delete-selected'),
        deleteSelectedCount: root.querySelector('.js-products-delete-selected-count'),
        create: root.querySelector('.js-products-create'),
        pageCheck: root.querySelector('.js-products-page-check'),
        tbody: root.querySelector('.js-products-tbody'),
        mobileCards: root.querySelector('.js-products-mobile-cards'),
        pagination: root.querySelector('.js-products-pagination'),
        totalItems: root.querySelector('.js-products-kpi-total-items'),
        totalStock: root.querySelector('.js-products-kpi-total-stock'),
    };

    const modalEl = document.getElementById('productoModal');
    const modal = modalEl ? new bootstrap.Modal(modalEl) : null;
    const scannerModalEl = document.getElementById('productoScannerModal');
    const scannerModal = scannerModalEl ? new bootstrap.Modal(scannerModalEl) : null;
    const viewModalEl = document.getElementById('productoVistaModal');
    const viewModal = viewModalEl ? new bootstrap.Modal(viewModalEl) : null;
    const whatsappModalEl = document.getElementById('productoWhatsappModal');
    const whatsappModal = whatsappModalEl ? new bootstrap.Modal(whatsappModalEl) : null;
    const labelModalEl = document.getElementById('productoEtiquetasModal');
    if (labelModalEl instanceof HTMLElement && labelModalEl.parentElement !== document.body) {
        document.body.append(labelModalEl);
    }
    const labelModal = labelModalEl ? new bootstrap.Modal(labelModalEl) : null;
    const labelPreviewModalEl = document.getElementById('productoEtiquetasPreviewModal');
    if (labelPreviewModalEl instanceof HTMLElement && labelPreviewModalEl.parentElement !== document.body) {
        document.body.append(labelPreviewModalEl);
    }
    const labelPreviewModal = labelPreviewModalEl ? new bootstrap.Modal(labelPreviewModalEl) : null;

    const form = {
        form: modalEl?.querySelector('.js-producto-form'),
        title: modalEl?.querySelector('.js-producto-modal-title'),
        submit: modalEl?.querySelector('.js-producto-submit'),
        id: modalEl?.querySelector('.js-producto-id'),
        sku: modalEl?.querySelector('.js-producto-sku'),
        nombre: modalEl?.querySelector('.js-producto-nombre'),
        categoria: modalEl?.querySelector('.js-producto-categoria'),
        impuesto: modalEl?.querySelector('.js-producto-impuesto'),
        unidad: modalEl?.querySelector('.js-producto-unidad'),
        tipo: modalEl?.querySelector('.js-producto-tipo'),
        modo: modalEl?.querySelector('.js-producto-modo'),
        moneda: modalEl?.querySelector('.js-producto-moneda'),
        costoBase: modalEl?.querySelector('.js-producto-costo-base'),
        margenGanancia: modalEl?.querySelector('.js-producto-margen'),
        redondear: modalEl?.querySelector('.js-producto-redondear'),
        redondeoPrecision: modalEl?.querySelector('.js-producto-redondeo-precision'),
        tasaVes: modalEl?.querySelector('.js-producto-tasa-ves'),
        ribbonCosto: modalEl?.querySelector('.js-producto-ribbon-costo'),
        ribbonMargen: modalEl?.querySelector('.js-producto-ribbon-margen'),
        ribbonImpuesto: modalEl?.querySelector('.js-producto-ribbon-impuesto'),
        ribbonMoneda: modalEl?.querySelector('.js-producto-ribbon-moneda'),
        ribbonPrecioFinal: modalEl?.querySelector('.js-producto-ribbon-precio-final'),
        ribbonPrecioVes: modalEl?.querySelector('.js-producto-ribbon-precio-ves'),
        precioBase: modalEl?.querySelector('.js-producto-precio-base'),
        stockMin: modalEl?.querySelector('.js-producto-stock-min'),
        stockMax: modalEl?.querySelector('.js-producto-stock-max'),
        descripcion: modalEl?.querySelector('.js-producto-descripcion'),
        imagen: modalEl?.querySelector('.js-producto-imagen'),
        imagenDefault: modalEl?.querySelector('.js-producto-imagen-default'),
        imagenPreview: modalEl?.querySelector('.js-producto-imagen-preview'),
        activo: modalEl?.querySelector('.js-producto-activo'),
        openScanner: modalEl?.querySelector('.js-producto-open-scanner'),
        componentesWrap: modalEl?.querySelector('.js-producto-componentes-wrap'),
        componentesRows: modalEl?.querySelector('.js-producto-componentes-rows'),
        addComponente: modalEl?.querySelector('.js-producto-add-componente'),
        proveedoresRows: modalEl?.querySelector('.js-producto-proveedores-rows'),
        addProveedor: modalEl?.querySelector('.js-producto-add-proveedor'),
        preciosRows: modalEl?.querySelector('.js-producto-precios-rows'),
        preciosSearch: modalEl?.querySelector('.js-producto-precios-search'),
        preciosCount: modalEl?.querySelector('.js-producto-precios-count'),
        preciosEmpty: modalEl?.querySelector('.js-producto-precios-empty'),
        tabTriggers: {
            datos: modalEl?.querySelector('.js-producto-tab-trigger[data-product-tab="datos"]'),
            composicion: modalEl?.querySelector('.js-producto-tab-trigger[data-product-tab="composicion"]'),
            imagen: modalEl?.querySelector('.js-producto-tab-trigger[data-product-tab="imagen"]'),
            proveedores: modalEl?.querySelector('.js-producto-tab-trigger[data-product-tab="proveedores"]'),
            precios: modalEl?.querySelector('.js-producto-tab-trigger[data-product-tab="precios"]'),
        },
        tabComposicionItem: modalEl?.querySelector('.js-producto-tab-composicion-item'),
        composicionPane: modalEl?.querySelector('.js-producto-composicion-pane'),
        composicionNote: modalEl?.querySelector('.js-producto-composicion-note'),
        errors: {
            sku: modalEl?.querySelector('.js-producto-error-sku'),
            nombre: modalEl?.querySelector('.js-producto-error-nombre'),
            categoria_id: modalEl?.querySelector('.js-producto-error-categoria_id'),
            impuesto_id: modalEl?.querySelector('.js-producto-error-impuesto_id'),
            unidad: modalEl?.querySelector('.js-producto-error-unidad'),
            tipo_producto: modalEl?.querySelector('.js-producto-error-tipo_producto'),
            modo_composicion: modalEl?.querySelector('.js-producto-error-modo_composicion'),
            moneda: modalEl?.querySelector('.js-producto-error-moneda'),
            costo_base: modalEl?.querySelector('.js-producto-error-costo_base'),
            margen_ganancia_pct: modalEl?.querySelector('.js-producto-error-margen_ganancia_pct'),
            redondeo_precision: modalEl?.querySelector('.js-producto-error-redondeo_precision'),
            precio_base: modalEl?.querySelector('.js-producto-error-precio_base'),
            stock_min: modalEl?.querySelector('.js-producto-error-stock_min'),
            stock_max: modalEl?.querySelector('.js-producto-error-stock_max'),
            descripcion: modalEl?.querySelector('.js-producto-error-descripcion'),
            imagen: modalEl?.querySelector('.js-producto-error-imagen'),
            componentes: modalEl?.querySelector('.js-producto-error-componentes'),
            proveedores: modalEl?.querySelector('.js-producto-error-proveedores'),
            precios: modalEl?.querySelector('.js-producto-error-precios'),
        },
    };

    const scanner = {
        video: scannerModalEl?.querySelector('.js-product-scanner-video'),
        wrap: scannerModalEl?.querySelector('.product-scanner-video-wrap'),
        status: scannerModalEl?.querySelector('.js-product-scanner-status'),
        camera: scannerModalEl?.querySelector('.js-product-scanner-camera'),
        start: scannerModalEl?.querySelector('.js-product-scanner-start'),
        stop: scannerModalEl?.querySelector('.js-product-scanner-stop'),
        file: scannerModalEl?.querySelector('.js-product-scanner-file'),
        active: false,
        stream: null,
        detector: null,
        timer: null,
        targetInput: null,
    };

    const productView = {
        title: viewModalEl?.querySelector('.js-product-view-title'),
        sku: viewModalEl?.querySelector('.js-product-view-sku'),
        categoria: viewModalEl?.querySelector('.js-product-view-categoria'),
        tipo: viewModalEl?.querySelector('.js-product-view-tipo'),
        image: viewModalEl?.querySelector('.js-product-view-image'),
        priceMain: viewModalEl?.querySelector('.js-product-view-price-main'),
        priceVes: viewModalEl?.querySelector('.js-product-view-price-ves'),
        description: viewModalEl?.querySelector('.js-product-view-description'),
        providersCount: viewModalEl?.querySelector('.js-product-view-providers-count'),
        providersList: viewModalEl?.querySelector('.js-product-view-providers-list'),
    };

    const whatsapp = {
        providerName: whatsappModalEl?.querySelector('.js-product-whatsapp-provider-name'),
        providerMeta: whatsappModalEl?.querySelector('.js-product-whatsapp-provider-meta'),
        modes: Array.from(whatsappModalEl?.querySelectorAll('.js-product-whatsapp-mode') || []),
        panes: Array.from(whatsappModalEl?.querySelectorAll('.js-product-whatsapp-pane') || []),
        qty: whatsappModalEl?.querySelector('.js-product-whatsapp-qty'),
        note: whatsappModalEl?.querySelector('.js-product-whatsapp-note'),
        custom: whatsappModalEl?.querySelector('.js-product-whatsapp-custom'),
        send: whatsappModalEl?.querySelector('.js-product-whatsapp-send'),
    };

    const labelPrint = {
        status: labelModalEl?.querySelector('.js-product-label-status'),
        debug: labelModalEl?.querySelector('.js-product-label-debug'),
        format: labelModalEl?.querySelector('.js-product-label-format'),
        formatSelect: labelModalEl?.querySelector('.js-product-label-format-select'),
        selectedCount: labelModalEl?.querySelector('.js-product-label-selected-count'),
        selectedQty: labelModalEl?.querySelector('.js-product-label-selected-qty'),
        resultsCount: labelModalEl?.querySelector('.js-product-label-results-count'),
        search: labelModalEl?.querySelector('.js-product-label-search'),
        searchCategory: labelModalEl?.querySelector('.js-product-label-category-filter'),
        searchScanner: labelModalEl?.querySelector('.js-product-label-search-scanner'),
        refresh: labelModalEl?.querySelector('.js-product-label-refresh'),
        fullscreen: labelModalEl?.querySelector('.js-product-label-fullscreen'),
        selectPage: labelModalEl?.querySelector('.js-product-label-select-page'),
        selectAll: labelModalEl?.querySelector('.js-product-label-select-all'),
        clear: labelModalEl?.querySelector('.js-product-label-clear'),
        pageCheck: labelModalEl?.querySelector('.js-product-label-page-check'),
        tbody: labelModalEl?.querySelector('.js-product-label-tbody'),
        mobileCards: labelModalEl?.querySelector('.js-product-label-mobile'),
        pagination: labelModalEl?.querySelector('.js-product-label-pagination'),
        print: labelModalEl?.querySelector('.js-product-label-print'),
    };
    const labelPreview = {
        title: labelPreviewModalEl?.querySelector('#productoEtiquetasPreviewModalLabel'),
        status: labelPreviewModalEl?.querySelector('.js-product-label-preview-status'),
        loading: labelPreviewModalEl?.querySelector('.js-product-label-preview-loading'),
        loadingText: labelPreviewModalEl?.querySelector('.js-product-label-preview-loading-text'),
        frame: labelPreviewModalEl?.querySelector('.js-product-label-preview-frame'),
        download: labelPreviewModalEl?.querySelector('.js-product-label-preview-download'),
        print: labelPreviewModalEl?.querySelector('.js-product-label-preview-print'),
    };

    const state = {
        page: 1,
        search: '',
        categoryFilter: '',
        requestToken: 0,
        searchTimeout: null,
        fullscreen: false,
        bulkDeleteBusy: false,
        rows: new Map(),
        selectedProducts: new Map(),
        options: {
            categorias: [],
            impuestos: [],
            listas: [],
            componentes: [],
            proveedores: [],
            monedas: [],
            unidadesProducto: [],
            tasasVes: {},
        },
        imageObjectUrl: null,
        currentImageUrl: defaultImageUrl,
        currentViewProduct: null,
        whatsappMode: 'request',
        whatsappProvider: null,
        labelPrinting: {
            status: null,
            config: null,
            selectedTemplateKey: 'a4',
            selectionInitialized: false,
            previewReady: false,
            previewPayload: null,
            rows: [],
            selected: new Map(),
            meta: {},
            page: 1,
            search: '',
            categoryFilter: '',
            requestToken: 0,
            searchTimeout: null,
        },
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

    const showMessageModal = (type, title, message) => {
        const alertApi = alerts();
        if (alertApi?.modal) {
            alertApi.modal({
                type,
                title,
                message,
            });
            return;
        }

        notify(type, message || title);
    };

    const confirmAction = async (title, text) => {
        const alertApi = alerts();
        if (!alertApi?.confirm) {
            return false;
        }
        const result = await alertApi.confirm({
            icon: 'warning',
            title,
            text,
            showCancelButton: true,
            confirmButtonText: 'Si, continuar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#111827',
            cancelButtonColor: '#6b7280',
        });
        return Boolean(result?.isConfirmed);
    };

    const normalizeLabelPriceMode = (value) => {
        const mode = String(value || '').trim().toLowerCase();
        return mode === 'ves' ? 'ves' : 'moneda_registrada';
    };

    const chooseLabelPriceMode = async ({
        title = 'Imprimir etiqueta',
        text = 'Elige como se mostrara el precio en la etiqueta.',
        defaultMode = 'moneda_registrada',
        productCurrency = '',
        confirmButtonText = 'Imprimir',
    } = {}) => {
        const alertApi = alerts();
        if (!alertApi?.confirm) {
            return null;
        }

        const currency = String(productCurrency || '').trim().toUpperCase();
        const productLabel = currency
            ? `Moneda del producto (${currency})`
            : 'Moneda del producto';
        const result = await alertApi.confirm({
            icon: 'question',
            title,
            text,
            input: 'radio',
            inputOptions: {
                moneda_registrada: productLabel,
                ves: 'Moneda base (VES)',
            },
            inputValue: normalizeLabelPriceMode(defaultMode),
            inputValidator: (value) => {
                if (!value) {
                    return 'Selecciona la moneda para imprimir el precio.';
                }
                return null;
            },
            showCancelButton: true,
            confirmButtonText,
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#111827',
            cancelButtonColor: '#6b7280',
        });

        return result?.isConfirmed ? normalizeLabelPriceMode(result.value) : null;
    };

    const confirmWithKeyword = async ({
        title,
        text,
        keyword = 'CONFIRMAR',
        confirmButtonText = 'Confirmar',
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
        syncLabelFullscreenButton();
        if (applyLocal) {
            syncLocalFullscreen();
        }
    };

    const syncLabelFullscreenButton = () => {
        if (!(labelPrint.fullscreen instanceof HTMLButtonElement)) return;

        const icon = labelPrint.fullscreen.querySelector('i');
        labelPrint.fullscreen.classList.toggle('is-active', state.fullscreen);
        labelPrint.fullscreen.setAttribute('aria-pressed', state.fullscreen ? 'true' : 'false');
        labelPrint.fullscreen.setAttribute('title', state.fullscreen ? 'Salir de pantalla completa' : 'Pantalla completa');
        labelPrint.fullscreen.setAttribute('aria-label', state.fullscreen ? 'Salir de pantalla completa' : 'Pantalla completa');
        if (icon instanceof HTMLElement) {
            icon.className = state.fullscreen ? 'bi bi-fullscreen-exit' : 'bi bi-arrows-fullscreen';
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

    const e = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const fetchJson = async (url, options = {}) => {
        const method = String(options.method || 'GET').toUpperCase();
        const headers = {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(options.headers || {}),
        };

        if (method !== 'GET' && method !== 'HEAD' && !headers['Content-Type']) {
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-TOKEN'] = csrfToken;
        }

        const response = await fetch(url, {
            method,
            headers,
            body: options.payload !== undefined ? JSON.stringify(options.payload) : undefined,
        });

        const payload = await response.json().catch(() => ({}));
        if (!response.ok) {
            throw new Error(String(payload?.message || `HTTP ${response.status}`));
        }

        return payload;
    };

    const n = (value, decimals = 2) => Number(value || 0).toLocaleString('es-VE', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    });

    const labelTemplateOptions = [
        { value: 'a4', label: 'A4', format: 'a4', orientation: null },
        { value: 'thermal_58_vertical', label: '58 V', format: 'thermal_58', orientation: 'vertical' },
        { value: 'thermal_58_horizontal', label: '58 H', format: 'thermal_58', orientation: 'horizontal' },
        { value: 'thermal_80_vertical', label: '80 V', format: 'thermal_80', orientation: 'vertical' },
        { value: 'thermal_80_horizontal', label: '80 H', format: 'thermal_80', orientation: 'horizontal' },
    ];
    const labelTemplateOptionMap = new Map(labelTemplateOptions.map((option) => [option.value, option]));
    const normalizeLabelTemplateKey = (value) => {
        const normalized = String(value || '').trim().toLowerCase();
        return labelTemplateOptionMap.has(normalized) ? normalized : 'a4';
    };

    const resolveLabelTemplateSelection = (value) => (
        labelTemplateOptionMap.get(normalizeLabelTemplateKey(value))
        || labelTemplateOptionMap.get('a4')
    );

    const resolveTemplateKeyFromStatus = (statusData) => {
        const configKey = String(statusData?.config?.designer?.active_template_key || '').trim().toLowerCase();
        if (labelTemplateOptionMap.has(configKey)) {
            return configKey;
        }

        const format = String(statusData?.format || 'a4').trim().toLowerCase();
        const orientation = String(statusData?.config?.layout?.thermal_orientation || 'horizontal').trim().toLowerCase();
        if (format === 'thermal_80') {
            return orientation === 'vertical' ? 'thermal_80_vertical' : 'thermal_80_horizontal';
        }
        if (format === 'thermal_58') {
            return orientation === 'vertical' ? 'thermal_58_vertical' : 'thermal_58_horizontal';
        }
        return 'a4';
    };

    const routeWithId = (template, id) => String(template || '').replace('__id__', String(id));
    const productListColspan = 8;
    const normalizeProductCategoryFilter = (value) => {
        const normalized = Number.parseInt(String(value || '').trim(), 10);
        return Number.isInteger(normalized) && normalized > 0 ? String(normalized) : '';
    };

    const setTableLoading = () => {
        if (ui.tbody) {
            ui.tbody.innerHTML = `<tr><td colspan="${productListColspan}" class="py-4 text-muted">Cargando productos...</td></tr>`;
        }
        if (ui.mobileCards) {
            ui.mobileCards.innerHTML = '<div class="products-mobile-empty">Cargando productos...</div>';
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

    const productLabelActionMarkup = (row) => {
        const active = Boolean(row?.activo);
        const label = active ? 'Imprimir etiqueta' : 'Etiqueta no disponible para productos inactivos';
        return `
            <button
                type="button"
                class="btn btn-sm master-action-btn master-action-btn-print js-product-label-direct"
                data-id="${Number(row?.id || 0)}"
                title="${e(label)}"
                aria-label="${e(label)}"
                ${active ? '' : 'disabled'}
            >
                <i class="bi bi-printer" aria-hidden="true"></i>
            </button>
        `;
    };

    const rememberSelectedProduct = (row) => {
        const productId = Number(row?.id || 0);
        if (productId <= 0) {
            return;
        }

        state.selectedProducts.set(productId, {
            id: productId,
            nombre: String(row?.nombre || `Producto #${productId}`),
            activo: Boolean(row?.activo),
            estado: String(row?.estado || ''),
        });
    };

    const isProductSelected = (id) => state.selectedProducts.has(Number(id || 0));

    const getSelectedProductIds = () => Array.from(state.selectedProducts.keys())
        .map((id) => Number(id || 0))
        .filter((id) => id > 0);

    const productSelectionPreview = (ids, limit = 4) => {
        const items = ids
            .map((id) => state.selectedProducts.get(Number(id || 0)) || null)
            .filter(Boolean);

        const names = items
            .map((item) => String(item?.nombre || '').trim())
            .filter((name) => name !== '')
            .slice(0, limit);

        const remainder = Math.max(0, items.length - names.length);
        if (!names.length) {
            return `${ids.length} producto(s) seleccionado(s)`;
        }

        return remainder > 0
            ? `${names.join(', ')} y ${remainder} mas`
            : names.join(', ');
    };

    const productRelationDetail = (relations = []) => {
        const labels = Array.isArray(relations)
            ? relations
                .map((relation) => String(relation?.label || '').trim())
                .filter((label) => label !== '')
            : [];

        return labels.length
            ? `\n\nRelaciones detectadas:\n- ${labels.join('\n- ')}`
            : '';
    };

    const syncProductSelectionState = () => {
        const selectedIds = state.selectedProducts;
        root.querySelectorAll('.js-product-check').forEach((node) => {
            if (!(node instanceof HTMLInputElement)) return;
            const id = Number(node.dataset.id || 0);
            node.checked = selectedIds.has(id);
        });

        root.querySelectorAll('.js-product-selectable').forEach((node) => {
            if (!(node instanceof HTMLElement)) return;
            const id = Number(node.dataset.id || 0);
            const selected = selectedIds.has(id);
            node.classList.toggle('is-selected', selected);
            node.setAttribute('aria-selected', selected ? 'true' : 'false');
            node.dataset.selected = selected ? '1' : '0';
        });

        const visibleRows = Array.from(state.rows.values()).filter((row) => Number(row?.id || 0) > 0);
        const visibleIds = visibleRows.map((row) => Number(row.id));
        const selectedVisibleCount = visibleIds.filter((id) => selectedIds.has(id)).length;
        const totalSelected = selectedIds.size;

        if (ui.pageCheck instanceof HTMLInputElement) {
            ui.pageCheck.disabled = visibleIds.length === 0;
            ui.pageCheck.checked = visibleIds.length > 0 && selectedVisibleCount === visibleIds.length;
            ui.pageCheck.indeterminate = selectedVisibleCount > 0 && selectedVisibleCount < visibleIds.length;
        }

        if (ui.selectPage instanceof HTMLButtonElement) {
            ui.selectPage.disabled = visibleIds.length === 0 || state.bulkDeleteBusy;
        }

        if (ui.clearSelection instanceof HTMLButtonElement) {
            ui.clearSelection.disabled = totalSelected === 0 || state.bulkDeleteBusy;
        }

        if (ui.deleteSelectedCount instanceof HTMLElement) {
            ui.deleteSelectedCount.textContent = String(totalSelected);
        }

        if (ui.deleteSelected instanceof HTMLButtonElement) {
            const label = totalSelected > 0
                ? `Eliminar seleccionados (${totalSelected})`
                : 'Eliminar seleccionados';
            ui.deleteSelected.disabled = totalSelected === 0 || state.bulkDeleteBusy;
            ui.deleteSelected.classList.toggle('has-selection', totalSelected > 0);
            ui.deleteSelected.dataset.count = String(totalSelected);
            ui.deleteSelected.setAttribute('title', label);
            ui.deleteSelected.setAttribute('aria-label', label);
            ui.deleteSelected.setAttribute('aria-busy', state.bulkDeleteBusy ? 'true' : 'false');
        }
    };

    const toggleProductSelection = (id, selected = null) => {
        const productId = Number(id || 0);
        if (productId <= 0 || state.bulkDeleteBusy) {
            return false;
        }

        const nextSelected = selected === null ? !isProductSelected(productId) : Boolean(selected);
        if (nextSelected) {
            rememberSelectedProduct(state.rows.get(productId) || state.selectedProducts.get(productId) || { id: productId });
        } else {
            state.selectedProducts.delete(productId);
        }

        syncProductSelectionState();
        return nextSelected;
    };

    const selectVisibleProducts = () => {
        Array.from(state.rows.values()).forEach((row) => {
            rememberSelectedProduct(row);
        });
        syncProductSelectionState();
    };

    const clearSelectedProducts = (ids = null) => {
        if (Array.isArray(ids) && ids.length) {
            ids.forEach((id) => {
                state.selectedProducts.delete(Number(id || 0));
            });
        } else {
            state.selectedProducts.clear();
        }

        syncProductSelectionState();
    };

    const renderCards = (rows) => {
        if (!ui.mobileCards) return;
        if (!rows.length) {
            ui.mobileCards.innerHTML = '<div class="products-mobile-empty">No hay productos registrados.</div>';
            syncProductSelectionState();
            return;
        }

        ui.mobileCards.innerHTML = rows.map((row) => {
            const stockStateClass = row.stock_estado === 'agotado'
                ? 'is-stock-out'
                : row.stock_estado === 'bajo_minimo'
                    ? 'is-stock-low'
                    : '';
            const rowId = Number(row.id || 0);
            const selected = isProductSelected(rowId);
            return `
            <article class="products-mobile-card js-product-selectable is-selectable ${stockStateClass} ${selected ? 'is-selected' : ''}" data-id="${rowId}" data-selected="${selected ? '1' : '0'}" aria-selected="${selected ? 'true' : 'false'}">
                <div class="products-mobile-card-head">
                    <div class="products-mobile-card-head-main">
                        <span class="master-code-chip"><i class="bi bi-upc-scan" aria-hidden="true"></i>${e(row.sku)}</span>
                    </div>
                    <div class="products-mobile-card-head-status">
                        <span class="table-status ${row.activo ? 'is-success' : 'is-danger'}">${e(row.estado)}</span>
                        <input type="checkbox" class="form-check-input products-mobile-card-check js-product-check" data-id="${rowId}" aria-label="Seleccionar producto ${e(row.nombre)}" ${selected ? 'checked' : ''}>
                    </div>
                </div>
                <div class="products-mobile-main">
                    <img src="${e(row.imagen_url)}" alt="Imagen de ${e(row.nombre)}" class="products-mobile-image">
                    <div>
                        <p class="products-mobile-title mb-1">${e(row.nombre)}</p>
                        <p class="products-mobile-meta mb-1"><i class="bi bi-tags" aria-hidden="true"></i>${e(row.categoria_nombre || 'Sin categoria')}</p>
                        <p class="products-mobile-meta mb-1"><i class="bi bi-collection" aria-hidden="true"></i>${e(row.tipo_label)} | ${e(row.modo_label)}</p>
                        <p class="products-mobile-meta mb-1"><i class="bi bi-cash-stack" aria-hidden="true"></i>${e(row.moneda)} ${e(row.precio_base_label)}</p>
                        <p class="products-mobile-meta mb-0"><i class="bi bi-currency-exchange" aria-hidden="true"></i>Bs: VES ${e(row.precio_ves_label || 'N/D')}</p>
                    </div>
                </div>
                <div class="products-mobile-foot">
                    <span class="products-mobile-chip ${stockStateClass}"><i class="bi bi-boxes" aria-hidden="true"></i>Disp.: ${e(row.stock_disponible_label || row.stock_total_label)}</span>
                    <span class="products-mobile-chip"><i class="bi bi-diagram-3" aria-hidden="true"></i>Comp.: ${e(row.componentes_total)}</span>
                    <span class="products-mobile-chip"><i class="bi bi-cash-stack" aria-hidden="true"></i>Listas: ${e(row.listas_total)}</span>
                </div>
                <small class="d-block text-muted mt-2">Fisico: ${e(row.stock_fisico_label || row.stock_total_label)} | Reservado: ${e(row.stock_reservado_label || '0,00')}</small>
                <div class="master-mobile-card-actions">
                    ${productLabelActionMarkup(row)}
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-view js-product-view" data-id="${row.id}" title="Ver detalle" aria-label="Ver detalle">
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-product-edit" data-id="${row.id}" title="Editar producto" aria-label="Editar producto">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-product-delete" data-id="${row.id}" title="Eliminar producto" aria-label="Eliminar producto">
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                    </button>
                </div>
            </article>
        `;
        }).join('');
        syncProductSelectionState();
    };

    const renderTable = (rows) => {
        if (!ui.tbody) return;
        if (!rows.length) {
            ui.tbody.innerHTML = `<tr><td colspan="${productListColspan}" class="py-4 text-muted">No hay productos registrados.</td></tr>`;
            syncProductSelectionState();
            return;
        }

        ui.tbody.innerHTML = rows.map((row) => {
            const stockStateClass = row.stock_estado === 'agotado'
                ? 'is-stock-out'
                : row.stock_estado === 'bajo_minimo'
                    ? 'is-stock-low'
                    : '';
            const rowId = Number(row.id || 0);
            const selected = isProductSelected(rowId);
            return `
            <tr class="js-product-selectable is-selectable ${stockStateClass} ${selected ? 'is-selected' : ''}" data-id="${rowId}" data-selected="${selected ? '1' : '0'}" aria-selected="${selected ? 'true' : 'false'}">
                <td class="products-select-col">
                    <input type="checkbox" class="form-check-input js-product-check" data-id="${rowId}" aria-label="Seleccionar producto ${e(row.nombre)}" ${selected ? 'checked' : ''}>
                </td>
                <td><span class="master-code-chip"><i class="bi bi-upc-scan" aria-hidden="true"></i>${e(row.sku)}</span></td>
                <td>
                    <div class="products-table-main">
                        <img src="${e(row.imagen_url)}" alt="Imagen de ${e(row.nombre)}" class="products-table-image">
                        <div>
                            <p class="products-table-title mb-0">${e(row.nombre)}</p>
                            <small class="text-muted">${e(row.categoria_nombre || 'Sin categoria')} | ${e(row.impuesto_label || 'Sin impuesto')}</small>
                        </div>
                    </div>
                </td>
                <td>
                    <span class="products-mobile-chip d-inline-flex">${e(row.tipo_label)}</span>
                    <small class="d-block text-muted mt-1">${e(row.modo_label)}</small>
                </td>
                <td>
                    <span class="master-code-chip"><i class="bi bi-cash-stack" aria-hidden="true"></i>${e(row.moneda)} ${e(row.precio_base_label)}</span>
                    <small class="d-block text-muted mt-1">Bs: VES ${e(row.precio_ves_label || 'N/D')}</small>
                </td>
                <td>
                    <span class="products-mobile-chip d-inline-flex ${stockStateClass}">Disp.: ${e(row.stock_disponible_label || row.stock_total_label)}</span>
                    <small class="d-block text-muted mt-1">Fisico: ${e(row.stock_fisico_label || row.stock_total_label)} | Reservado: ${e(row.stock_reservado_label || '0,00')}</small>
                    <small class="d-block text-muted mt-1">Min: ${e(row.stock_min_label)}${row.stock_max_label ? ` | Max: ${e(row.stock_max_label)}` : ''}</small>
                </td>
                <td><span class="table-status ${row.activo ? 'is-success' : 'is-danger'}">${e(row.estado)}</span></td>
                <td class="text-end master-actions-col">
                    ${productLabelActionMarkup(row)}
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-view js-product-view" data-id="${row.id}" title="Ver detalle" aria-label="Ver detalle">
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-product-edit" data-id="${row.id}" title="Editar producto" aria-label="Editar producto">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-product-delete" data-id="${row.id}" title="Eliminar producto" aria-label="Eliminar producto">
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                    </button>
                </td>
            </tr>
        `;
        }).join('');
        syncProductSelectionState();
    };

    const loadProducts = async () => {
        state.requestToken += 1;
        const token = state.requestToken;
        setTableLoading();
        state.rows = new Map();
        syncProductSelectionState();

        try {
            const params = new URLSearchParams();
            params.set('page', String(state.page));
            if (state.search) {
                params.set('q', state.search);
            }
            if (state.categoryFilter) {
                params.set('categoria_id', state.categoryFilter);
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
            rows.forEach((row) => {
                if (isProductSelected(row?.id)) {
                    rememberSelectedProduct(row);
                }
            });
            renderCards(rows);
            renderTable(rows);
            syncDirectLabelButtons();
            syncProductSummary(payload.summary || {});

            if (ui.pagination) {
                ui.pagination.innerHTML = paginationMarkup(payload.pagination);
            }
        } catch {
            state.rows = new Map();
            if (ui.tbody) {
                ui.tbody.innerHTML = `<tr><td colspan="${productListColspan}" class="py-4 text-danger">Error cargando productos.</td></tr>`;
            }
            if (ui.mobileCards) {
                ui.mobileCards.innerHTML = '<div class="products-mobile-empty text-danger">Error cargando productos.</div>';
            }
            if (ui.pagination) {
                ui.pagination.innerHTML = '';
            }
            syncProductSummary({});
            syncProductSelectionState();
        }
    };

    const clearImageObjectUrl = () => {
        if (state.imageObjectUrl) {
            URL.revokeObjectURL(state.imageObjectUrl);
            state.imageObjectUrl = null;
        }
    };

    const setImagePreview = (url) => {
        if (!(form.imagenPreview instanceof HTMLImageElement)) return;
        form.imagenPreview.src = String(url || defaultImageUrl);
    };

    const clearErrors = () => {
        if (!(form.form instanceof HTMLFormElement)) return;
        form.form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
        Object.values(form.errors).forEach((el) => {
            if (el instanceof HTMLElement) {
                el.textContent = '';
            }
        });
    };

    const showProductTab = (tabKey) => {
        const key = String(tabKey || 'datos');
        const trigger = form.tabTriggers?.[key];
        if (!(trigger instanceof HTMLElement) || typeof bootstrap?.Tab !== 'function') {
            return;
        }
        const navItem = trigger.closest('.nav-item');
        if (key !== 'datos' && navItem instanceof HTMLElement && navItem.classList.contains('d-none')) {
            showProductTab('datos');
            return;
        }
        bootstrap.Tab.getOrCreateInstance(trigger).show();
    };

    const resolveTabByField = (field) => {
        const key = String(field || '');
        if (key.startsWith('componentes')) {
            return 'composicion';
        }
        if (key.startsWith('precios')) {
            return 'precios';
        }
        if (key.startsWith('proveedores')) {
            return 'proveedores';
        }
        if (key === 'imagen' || key === 'usar_imagen_default') {
            return 'imagen';
        }

        return 'datos';
    };

    const setFieldError = (field, message, activateTab = true) => {
        const key = String(field || '');
        if (key.startsWith('componentes')) {
            if (form.errors.componentes instanceof HTMLElement) {
                form.errors.componentes.textContent = message;
            }
            if (activateTab) showProductTab('composicion');
            return;
        }
        if (key.startsWith('precios')) {
            if (form.errors.precios instanceof HTMLElement) {
                form.errors.precios.textContent = message;
            }
            if (activateTab) showProductTab('precios');
            return;
        }
        if (key.startsWith('proveedores')) {
            if (form.errors.proveedores instanceof HTMLElement) {
                form.errors.proveedores.textContent = message;
            }
            if (activateTab) showProductTab('proveedores');
            return;
        }

        const target = form.errors[key];
        const input = form.form?.querySelector(`[name="${key}"]`);
        if (input instanceof HTMLElement) {
            input.classList.add('is-invalid');
        }
        if (target instanceof HTMLElement) {
            target.textContent = message;
        }
        if (activateTab) {
            showProductTab(resolveTabByField(key));
        }
    };

    const applyValidationErrors = (payload) => {
        const errors = payload?.errors;
        if (errors && typeof errors === 'object') {
            let activated = false;
            Object.entries(errors).forEach(([field, values]) => {
                if (!Array.isArray(values) || values.length === 0) return;
                setFieldError(field, String(values[0]), !activated);
                if (!activated) {
                    activated = true;
                }
            });
            return true;
        }
        return false;
    };

    const optionMarkup = (rows, selectedId = null, placeholder = 'Selecciona...') => {
        const options = rows.map((row) => {
            const id = Number(row.id);
            const selected = selectedId !== null && Number(selectedId) === id ? 'selected' : '';
            const suffix = row.activo === false ? ' (Inactivo)' : '';
            return `<option value="${id}" ${selected}>${e(row.label || row.nombre || '')}${suffix}</option>`;
        });
        return `<option value="">${e(placeholder)}</option>${options.join('')}`;
    };

    const fillSelectOptions = (selectEl, rows, selectedId, placeholder) => {
        if (!(selectEl instanceof HTMLSelectElement)) return;
        selectEl.innerHTML = optionMarkup(rows, selectedId, placeholder);
    };

    const syncCategoryFilterOptions = () => {
        const rows = Array.isArray(state.options.categorias) ? state.options.categorias : [];
        fillSelectOptions(ui.searchCategory, rows, state.categoryFilter || null, 'Todas las categorias');
        fillSelectOptions(labelPrint.searchCategory, rows, state.labelPrinting.categoryFilter || null, 'Todas las categorias');
    };

    const fillCurrencyOptions = (selectedCode = 'VES') => {
        if (!(form.moneda instanceof HTMLSelectElement)) return;
        const rows = Array.isArray(state.options.monedas) ? state.options.monedas : [];
        const normalizedSelected = String(selectedCode || 'VES').trim().toUpperCase() || 'VES';
        if (!rows.length) {
            form.moneda.innerHTML = `<option value="${e(normalizedSelected)}">${e(normalizedSelected)}</option>`;
            form.moneda.value = normalizedSelected;
            return;
        }

        const hasSelected = rows.some((item) => String(item.codigo || item.label || '').toUpperCase() === normalizedSelected);
        const options = rows.map((item) => {
            const code = String(item.codigo || item.label || '').toUpperCase();
            const selected = code === normalizedSelected ? 'selected' : '';
            return `<option value="${e(code)}" ${selected}>${e(code)}</option>`;
        });

        if (!hasSelected && normalizedSelected !== '') {
            options.push(`<option value="${e(normalizedSelected)}" selected>${e(normalizedSelected)} (Registrada)</option>`);
        }

        form.moneda.innerHTML = options.join('');
        form.moneda.value = normalizedSelected;
    };

    const fillUnitOptions = (selectedCode = 'UND') => {
        if (!(form.unidad instanceof HTMLSelectElement)) return;
        const rows = Array.isArray(state.options.unidadesProducto) ? state.options.unidadesProducto : [];
        const normalizedSelected = String(selectedCode || 'UND').trim().toUpperCase() || 'UND';
        if (!rows.length) {
            form.unidad.innerHTML = '<option value="UND">Unidad (Und)</option>';
            form.unidad.value = 'UND';
            return;
        }

        const hasSelected = rows.some((row) => String(row.code || '').trim().toUpperCase() === normalizedSelected);
        const options = rows.map((row) => {
            const code = String(row.code || '').trim().toUpperCase();
            const label = String(row.label || code).trim();
            const selected = code === normalizedSelected ? 'selected' : '';
            return `<option value="${e(code)}" ${selected}>${e(label)}</option>`;
        });

        if (!hasSelected && normalizedSelected !== '') {
            options.push(`<option value="${e(normalizedSelected)}" selected>${e(normalizedSelected)} (Personalizada)</option>`);
        }

        form.unidad.innerHTML = options.join('');
        form.unidad.value = hasSelected ? normalizedSelected : normalizedSelected;
        if (form.unidad.value === '') {
            form.unidad.value = 'UND';
        }
    };

    const parseNumeric = (value, fallback = 0) => {
        const normalized = String(value ?? '').replace(',', '.').trim();
        if (normalized === '') {
            return fallback;
        }
        const number = Number(normalized);
        return Number.isFinite(number) ? number : fallback;
    };

    const formatMoney = (value, decimals = 2) => formatFixedNumber(value, decimals, true);

    const syncProductStockInputs = (unit = null, { min = null, max = null } = {}) => {
        const safeUnit = String(unit || form.unidad?.value || 'UND').trim().toUpperCase() || 'UND';
        configureQuantityInput(form.stockMin, safeUnit, {
            min: '0',
            defaultValue: min,
            fallbackIntegerPlaceholder: '0',
        });
        configureQuantityInput(form.stockMax, safeUnit, {
            min: '0',
            defaultValue: max,
            fallbackIntegerPlaceholder: '0',
        });
    };

    const syncPriceInputs = ({ cost = null, price = null } = {}) => {
        configureMoneyInput(form.costoBase, { min: '0', defaultValue: cost });
        configureMoneyInput(form.precioBase, { min: '0', defaultValue: price });
    };

    const syncComponentRowQuantityInput = (row, component = null, defaultValue = null) => {
        if (!(row instanceof HTMLElement)) return;
        const input = row.querySelector('.js-producto-comp-cantidad');
        const selected = component && typeof component === 'object'
            ? component
            : state.options.componentes.find((item) => Number(item.id) === Number(row.querySelector('.js-producto-comp-id')?.value || 0));
        configureQuantityInput(input, selected?.unidad || 'UND', {
            min: '0.001',
            positive: true,
            defaultValue,
        });
    };

    const syncProductSummary = (summary) => {
        if (ui.totalItems instanceof HTMLElement) {
            ui.totalItems.textContent = Number(summary?.total_items || 0).toLocaleString('es-VE');
        }

        if (ui.totalStock instanceof HTMLElement) {
            ui.totalStock.textContent = String(summary?.total_stock_label || formatFixedNumber(summary?.total_stock || 0, 3, true));
        }
    };

    const getSelectedLabelTemplateKey = () => normalizeLabelTemplateKey(state.labelPrinting.selectedTemplateKey || 'a4');

    const syncLabelFormatInputs = (value) => {
        const normalized = normalizeLabelTemplateKey(value);
        if (ui.labelFormatQuick instanceof HTMLSelectElement) {
            ui.labelFormatQuick.value = normalized;
        }
        if (labelPrint.formatSelect instanceof HTMLSelectElement) {
            labelPrint.formatSelect.value = normalized;
        }
    };

    const updateSelectedLabelTemplate = (value) => {
        const normalized = normalizeLabelTemplateKey(value);
        state.labelPrinting.selectedTemplateKey = normalized;
        state.labelPrinting.selectionInitialized = true;
        syncLabelFormatInputs(normalized);
        return normalized;
    };

    const resolveCurrentLabelTemplateLabel = (statusData = null) => {
        const templateKey = statusData ? resolveTemplateKeyFromStatus(statusData) : getSelectedLabelTemplateKey();
        return resolveLabelTemplateSelection(templateKey).label;
    };

    const buildLabelStatusUrl = (templateKey = null) => {
        const baseUrl = String(urls.labelStatus || '').trim();
        if (!baseUrl) {
            return '';
        }

        const normalized = normalizeLabelTemplateKey(templateKey || getSelectedLabelTemplateKey());
        const selection = resolveLabelTemplateSelection(normalized);
        const params = new URLSearchParams();
        params.set('formato', selection.format);
        params.set('template_key', selection.value);
        if (selection.orientation) {
            params.set('thermal_orientation', selection.orientation);
        }

        return `${baseUrl}?${params.toString()}`;
    };

    const setLabelPreviewStatus = (message) => {
        if (!(labelPreview.status instanceof HTMLElement)) return;
        labelPreview.status.textContent = String(message || '');
    };

    const syncLabelPreviewControls = () => {
        const previewReady = Boolean(state.labelPrinting.previewReady);
        const hasPayload = Boolean(state.labelPrinting.previewPayload);

        if (labelPreview.print instanceof HTMLButtonElement) {
            labelPreview.print.disabled = !previewReady;
        }

        if (labelPreview.download instanceof HTMLButtonElement) {
            labelPreview.download.disabled = !previewReady || !hasPayload || !urls.labelPdf;
        }
    };

    const setLabelPreviewLoading = (active, message = '') => {
        const loading = Boolean(active);
        if (labelPreview.loading instanceof HTMLElement) {
            labelPreview.loading.setAttribute('aria-hidden', loading ? 'false' : 'true');
            labelPreview.loading.parentElement?.classList.toggle('is-loading', loading);
        }
        if (labelPreview.loadingText instanceof HTMLElement && message) {
            labelPreview.loadingText.textContent = String(message);
        }
    };

    const resetLabelPreviewFrame = () => {
        state.labelPrinting.previewReady = false;
        state.labelPrinting.previewPayload = null;
        syncLabelPreviewControls();
        if (labelPreview.frame instanceof HTMLIFrameElement) {
            labelPreview.frame.removeAttribute('src');
            labelPreview.frame.srcdoc = '<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Vista previa</title></head><body></body></html>';
        }
        setLabelPreviewLoading(false);
        setLabelPreviewStatus('Preparando vista previa...');
    };

    const waitForLabelPreviewAssets = async (frame) => {
        if (!(frame instanceof HTMLIFrameElement)) {
            return;
        }

        const printWindow = frame.contentWindow;
        if (!printWindow || !frame.contentDocument) {
            return;
        }

        await new Promise((resolve) => {
            const complete = () => resolve();
            if (printWindow.document?.readyState === 'complete') {
                complete();
                return;
            }

            let settled = false;
            const done = () => {
                if (settled) return;
                settled = true;
                complete();
            };

            printWindow.addEventListener('load', done, { once: true });
            window.setTimeout(done, 1200);
        });

        const images = Array.from(printWindow.document?.images || []);
        await Promise.all(images.map((image) => {
            if (!(image instanceof printWindow.HTMLImageElement) || image.complete) {
                return Promise.resolve();
            }

            return new Promise((resolve) => {
                const done = () => resolve();
                image.addEventListener('load', done, { once: true });
                image.addEventListener('error', done, { once: true });
                window.setTimeout(done, 1800);
            });
        }));

        await new Promise((resolve) => window.setTimeout(resolve, 160));
    };

    const loadLabelPreviewFrame = async (html, { title = 'Vista previa A4' } = {}) => {
        if (!(labelPreview.frame instanceof HTMLIFrameElement) || !labelPreviewModal) {
            throw new Error('La vista previa embebida no esta disponible.');
        }

        if (labelPreview.title instanceof HTMLElement) {
            labelPreview.title.textContent = String(title || 'Vista previa A4');
        }

        state.labelPrinting.previewReady = false;
        syncLabelPreviewControls();
        setLabelPreviewLoading(true, 'Cargando hoja A4...');
        setLabelPreviewStatus('Cargando vista previa A4...');
        labelPreviewModal.show();

        await new Promise((resolve) => {
            let settled = false;
            const done = () => {
                if (settled) return;
                settled = true;
                resolve();
            };

            labelPreview.frame.addEventListener('load', done, { once: true });
            labelPreview.frame.srcdoc = String(html || '');
            window.setTimeout(done, 1500);
        });

        await waitForLabelPreviewAssets(labelPreview.frame);
        state.labelPrinting.previewReady = true;
        syncLabelPreviewControls();
        setLabelPreviewLoading(false);
        setLabelPreviewStatus('Vista previa A4 lista para imprimir.');
    };

    const printEmbeddedLabelPreview = async () => {
        if (!(labelPreview.frame instanceof HTMLIFrameElement)) {
            throw new Error('La vista previa embebida no esta disponible.');
        }

        await waitForLabelPreviewAssets(labelPreview.frame);
        const printWindow = labelPreview.frame.contentWindow;
        if (!printWindow) {
            throw new Error('No se pudo acceder a la vista previa para imprimir.');
        }

        printWindow.focus();
        printWindow.print();
    };

    const downloadEmbeddedLabelPreviewPdf = async () => {
        if (!urls.labelPdf) {
            throw new Error('La descarga PDF no esta disponible para este modulo.');
        }
        const payload = state.labelPrinting.previewPayload;
        if (!payload || typeof payload !== 'object') {
            throw new Error('No hay una vista previa A4 lista para descargar.');
        }

        const response = await fetch(urls.labelPdf, {
            method: 'POST',
            headers: {
                Accept: 'application/pdf',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(payload),
        });

        if (!response.ok) {
            const data = await response.json().catch(() => ({}));
            throw new Error(String(data?.message || 'No se pudo generar el PDF de etiquetas.'));
        }

        const blob = await response.blob();
        const href = URL.createObjectURL(blob);
        const anchor = document.createElement('a');
        anchor.href = href;
        anchor.download = `etiquetas-a4-${Date.now()}.pdf`;
        document.body.appendChild(anchor);
        anchor.click();
        anchor.remove();
        URL.revokeObjectURL(href);
    };

    const resolveLabelOutputText = (statusData) => {
        const templateKey = resolveTemplateKeyFromStatus(statusData);
        const templateLabel = resolveLabelTemplateSelection(templateKey).label;
        return templateKey === 'a4' ? `${templateLabel} · Navegador` : templateLabel;
    };

    const canUseLabelPrinting = (statusData) => {
        if (!statusData || typeof statusData !== 'object') {
            return false;
        }
        if (String(statusData?.format || 'a4').trim().toLowerCase() === 'a4') {
            return true;
        }
        return Boolean(statusData.can_print);
    };

    const syncDirectLabelButtons = () => {
        const statusData = state.labelPrinting.status;
        const canPrint = canUseLabelPrinting(statusData);
        const unavailableMessage = String(statusData?.message || 'La impresion de etiquetas no esta disponible para este equipo.');
        const output = resolveCurrentLabelTemplateLabel(statusData);

        root.querySelectorAll('.js-product-label-direct').forEach((node) => {
            if (!(node instanceof HTMLButtonElement)) return;
            const id = Number(node.dataset.id || 0);
            const row = state.rows.get(id) || null;
            const isActive = Boolean(row?.activo);
            const disabled = !isActive || !canPrint;
            const label = !isActive
                ? 'Etiqueta no disponible para productos inactivos'
                : (canPrint ? `Imprimir etiqueta en ${output}` : unavailableMessage);

            node.disabled = disabled;
            node.setAttribute('title', label);
            node.setAttribute('aria-label', label);
        });
    };

    const updateLabelToolbarButtonState = () => {
        if (!(ui.labelsOpen instanceof HTMLButtonElement)) return;
        const statusData = state.labelPrinting.status;
        const canPrint = canUseLabelPrinting(statusData);
        const canInspect = Boolean(labelModal && urls.labelStatus);
        const output = resolveCurrentLabelTemplateLabel(statusData);
        const baseTitle = statusData?.requires_thermal
            ? (canPrint ? `Imprimir etiquetas en ${output}` : String(statusData?.message || 'Impresora termica no disponible'))
            : `Imprimir etiquetas en ${output}`;
        ui.labelsOpen.classList.toggle('is-active', canPrint);
        ui.labelsOpen.disabled = !canInspect;
        ui.labelsOpen.setAttribute(
            'title',
            canPrint ? baseTitle : `${baseTitle} Abre el diagnostico de etiquetas para revisar el motivo.`
        );
        ui.labelsOpen.setAttribute(
            'aria-label',
            canPrint ? baseTitle : 'Abrir diagnostico de impresion de etiquetas'
        );
        syncDirectLabelButtons();
    };

    const updateLabelStatusMessage = (message, mode = 'info') => {
        if (!(labelPrint.status instanceof HTMLElement)) return;
        labelPrint.status.textContent = String(message || '');
        labelPrint.status.classList.remove('is-error', 'is-success');
        if (mode === 'error') {
            labelPrint.status.classList.add('is-error');
        }
        if (mode === 'success') {
            labelPrint.status.classList.add('is-success');
        }
    };

    const labelDebugBool = (value) => (value ? 'si' : 'no');

    const resolveLabelDebugResolution = (debug) => {
        const source = String(debug?.resolution_source || '').trim();
        if (source === 'request_token') {
            return 'equipo detectado con el token actual';
        }
        if (source === 'recovered_permanent_device') {
            return 'equipo recuperado automaticamente para este dominio';
        }

        const reason = String(debug?.recovery_reason || '').trim();
        if (reason === 'missing_authenticated_user') {
            return 'no hay usuario autenticado para recuperar el equipo';
        }
        if (Boolean(debug?.recovery_attempted)) {
            return 'se intento recuperar el equipo, pero no hubo una coincidencia unica';
        }

        return 'sin equipo POS enlazado en este request';
    };

    const formatLabelTokenSources = (sources) => {
        const safeSources = sources && typeof sources === 'object' ? sources : {};
        return [
            `header=${labelDebugBool(Boolean(safeSources.header))}`,
            `input=${labelDebugBool(Boolean(safeSources.input))}`,
            `query=${labelDebugBool(Boolean(safeSources.query))}`,
            `session=${labelDebugBool(Boolean(safeSources.session))}`,
            `cookie=${labelDebugBool(Boolean(safeSources.cookie))}`,
        ].join(' · ');
    };

    const renderLabelPrintingDebug = () => {
        if (!(labelPrint.debug instanceof HTMLElement)) return;
        labelPrint.debug.hidden = true;
        labelPrint.debug.textContent = '';
        labelPrint.debug.innerHTML = '';
    };

    const cloneLabelPrintStatusForDebug = (statusData) => {
        if (!statusData || typeof statusData !== 'object') {
            return null;
        }

        try {
            return JSON.parse(JSON.stringify(statusData));
        } catch (error) {
            return statusData;
        }
    };

    const logLabelPrintingDebug = (statusData, errorMessage = '') => {
        const snapshot = cloneLabelPrintStatusForDebug(statusData);
        const debug = snapshot?.debug && typeof snapshot.debug === 'object' ? snapshot.debug : {};
        const issues = Array.isArray(debug.issues) ? debug.issues : [];
        const summary = {
            can_print: Boolean(snapshot?.can_print),
            print_mode: String(snapshot?.print_mode || 'unavailable'),
            format: String(snapshot?.format || 'desconocido'),
            requires_thermal: Boolean(snapshot?.requires_thermal),
            requires_client: Boolean(snapshot?.requires_client),
            message: String(snapshot?.message || errorMessage || ''),
            resolution_source: String(debug.resolution_source || 'none'),
            thermal_enabled: debug.thermal_enabled,
            driver: debug.driver ?? null,
            queue_name: debug.queue_name ?? null,
            required_width_mm: debug.required_width_mm ?? null,
            server_os_family: debug.server_os_family ?? null,
            exec_enabled: debug.exec_enabled ?? null,
            windows_script_exists: debug.windows_script_exists ?? null,
            runtime_issue: debug.runtime_issue ?? null,
        };

        window.BIS_LAST_LABEL_STATUS = snapshot;
        window.BIS_LAST_LABEL_DEBUG = {
            summary,
            debug,
            issues,
        };
    };

    const selectedLabelItemsPayload = () => {
        const items = [];
        state.labelPrinting.selected.forEach((qty, id) => {
            const quantity = Math.max(1, Math.min(500, Math.round(Number(qty || 1))));
            if (Number(id) > 0) {
                items.push({ producto_id: Number(id), cantidad: quantity });
            }
        });
        return items;
    };

    const syncLabelPrintSummary = () => {
        const selectedItems = selectedLabelItemsPayload();
        const selectedCount = selectedItems.length;
        const totalLabels = selectedItems.reduce((sum, row) => sum + Number(row?.cantidad || 0), 0);
        const totalResults = Number(state.labelPrinting.meta?.total || state.labelPrinting.rows.length || 0);

        if (labelPrint.selectedCount instanceof HTMLElement) {
            labelPrint.selectedCount.textContent = String(selectedCount);
        }
        if (labelPrint.selectedQty instanceof HTMLElement) {
            labelPrint.selectedQty.textContent = String(totalLabels);
        }
        if (labelPrint.resultsCount instanceof HTMLElement) {
            labelPrint.resultsCount.textContent = String(totalResults);
        }
        if (labelPrint.format instanceof HTMLElement) {
            const currentTemplateKey = getSelectedLabelTemplateKey();
            const statusTemplateKey = state.labelPrinting.status ? resolveTemplateKeyFromStatus(state.labelPrinting.status) : null;
            labelPrint.format.textContent = state.labelPrinting.status && statusTemplateKey === currentTemplateKey
                ? resolveLabelOutputText(state.labelPrinting.status)
                : resolveCurrentLabelTemplateLabel();
        }
        if (labelPrint.print instanceof HTMLButtonElement) {
            labelPrint.print.disabled = selectedCount <= 0 || !canUseLabelPrinting(state.labelPrinting.status);
        }
    };

    const sanitizeLabelQuantity = (value, fallback = 1) => Math.max(1, Math.min(500, Math.round(Number(value || fallback) || fallback)));

    const resolveLabelQuantityInput = (productId) => {
        if (!(labelModalEl instanceof HTMLElement)) {
            return null;
        }
        return labelModalEl.querySelector(`.js-product-label-qty[data-id="${Number(productId || 0)}"]`);
    };

    const resolveLabelSelectionQty = (productId) => {
        const currentQty = state.labelPrinting.selected.get(Number(productId || 0));
        const input = resolveLabelQuantityInput(productId);
        if (input instanceof HTMLInputElement) {
            return sanitizeLabelQuantity(input.value, currentQty || 1);
        }
        return sanitizeLabelQuantity(currentQty || 1);
    };

    const isLabelProductSelected = (productId) => state.labelPrinting.selected.has(Number(productId || 0));

    const activateLabelQuantityEditing = (input) => {
        if (!(input instanceof HTMLInputElement)) {
            return;
        }

        const id = Number(input.dataset.id || 0);
        if (id <= 0) {
            return;
        }

        if (!state.labelPrinting.selected.has(id)) {
            state.labelPrinting.selected.set(id, sanitizeLabelQuantity(input.value, 1));
            syncLabelPrintRowStates();
            syncLabelPrintSummary();
        }

        window.requestAnimationFrame(() => {
            const liveInput = resolveLabelQuantityInput(id);
            if (!(liveInput instanceof HTMLInputElement)) {
                return;
            }
            liveInput.disabled = false;
            liveInput.focus({ preventScroll: true });
            liveInput.select?.();
        });
    };

    const toggleLabelProductSelection = (productId, nextState = null) => {
        const id = Number(productId || 0);
        if (id <= 0) {
            return;
        }

        const shouldSelect = nextState === null
            ? !state.labelPrinting.selected.has(id)
            : Boolean(nextState);

        if (shouldSelect) {
            state.labelPrinting.selected.set(id, resolveLabelSelectionQty(id));
        } else {
            state.labelPrinting.selected.delete(id);
        }

        syncLabelPrintRowStates();
        syncLabelPrintSummary();
        window.requestAnimationFrame(() => {
            syncLabelPrintRowStates();
        });
    };

    const syncLabelPrintRowStates = () => {
        const entries = state.labelPrinting.selected;
        labelModalEl?.querySelectorAll('.js-product-label-check').forEach((node) => {
            if (!(node instanceof HTMLInputElement)) return;
            const id = Number(node.dataset.id || 0);
            node.checked = entries.has(id);
        });
        labelModalEl?.querySelectorAll('.js-product-label-qty').forEach((node) => {
            if (!(node instanceof HTMLInputElement)) return;
            const id = Number(node.dataset.id || 0);
            const qty = Number(entries.get(id) || 1);
            node.value = String(qty);
            node.disabled = !entries.has(id);
        });
        labelModalEl?.querySelectorAll('.js-product-label-selectable').forEach((node) => {
            if (!(node instanceof HTMLElement)) return;
            const id = Number(node.dataset.id || 0);
            const selected = entries.has(id);
            node.classList.toggle('is-selected', selected);
            node.setAttribute('aria-selected', selected ? 'true' : 'false');
            node.dataset.selected = selected ? '1' : '0';
        });

        if (labelPrint.pageCheck instanceof HTMLInputElement) {
            const visibleRows = state.labelPrinting.rows.filter((row) => Number(row?.id || 0) > 0);
            labelPrint.pageCheck.checked = visibleRows.length > 0 && visibleRows.every((row) => entries.has(Number(row.id)));
            labelPrint.pageCheck.indeterminate = visibleRows.some((row) => entries.has(Number(row.id))) && !labelPrint.pageCheck.checked;
        }
    };

    const labelPaginationMarkup = (meta) => {
        const current = Number(meta?.current_page || 1);
        const last = Number(meta?.last_page || 1);
        if (last <= 1) return '';

        const pages = [];
        const start = Math.max(1, current - 2);
        const end = Math.min(last, current + 2);
        for (let i = start; i <= end; i += 1) {
            pages.push(`<button type="button" class="master-page-btn ${i === current ? 'is-active' : ''}" data-label-page="${i}">${i}</button>`);
        }

        return `
            <button type="button" class="master-page-btn" data-label-page="${Math.max(1, current - 1)}" ${current <= 1 ? 'disabled' : ''} aria-label="Pagina anterior">
                <i class="bi bi-chevron-left" aria-hidden="true"></i>
            </button>
            ${pages.join('')}
            <button type="button" class="master-page-btn" data-label-page="${Math.min(last, current + 1)}" ${current >= last ? 'disabled' : ''} aria-label="Pagina siguiente">
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </button>
            <span class="master-page-info">Pagina ${current} de ${last}</span>
        `;
    };

    const renderLabelCards = (rows) => {
        if (!(labelPrint.mobileCards instanceof HTMLElement)) return;
        if (!rows.length) {
            labelPrint.mobileCards.innerHTML = '<div class="products-mobile-empty">No hay productos disponibles para etiquetas.</div>';
            return;
        }

        labelPrint.mobileCards.innerHTML = rows.map((row) => {
            const rowId = Number(row.id);
            const selected = isLabelProductSelected(rowId);
            const quantity = Number(state.labelPrinting.selected.get(rowId) || 1);

            return `
            <article class="products-mobile-card product-label-mobile-card js-product-label-selectable js-product-label-card is-selectable ${selected ? 'is-selected' : ''}" data-id="${rowId}" data-selected="${selected ? '1' : '0'}" aria-selected="${selected ? 'true' : 'false'}">
                <div class="products-mobile-card-head">
                    <span class="master-code-chip"><i class="bi bi-upc-scan" aria-hidden="true"></i>${e(row.sku || '--')}</span>
                    <input type="checkbox" class="form-check-input js-product-label-check" data-id="${rowId}" aria-label="Seleccionar producto" ${selected ? 'checked' : ''}>
                </div>
                <p class="products-mobile-title mb-1">${e(row.nombre || 'Producto')}</p>
                <div class="products-mobile-foot mb-2">
                    <span class="products-mobile-chip">${e(row.moneda || 'VES')} ${e(row.precio_label || '0,00')}</span>
                    <span class="products-mobile-chip">${row.precio_ves_label ? `VES ${e(row.precio_ves_label)}` : 'N/D'}</span>
                </div>
                <div class="product-label-mobile-controls">
                    <label class="form-label mb-1">Etiquetas</label>
                    <input type="number" min="1" max="500" step="1" inputmode="numeric" pattern="[0-9]*" class="form-control form-control-sm js-product-label-qty" data-id="${rowId}" value="${quantity}" ${selected ? '' : 'disabled'}>
                </div>
            </article>
        `;
        }).join('');
    };

    const renderLabelTable = (rows) => {
        if (!(labelPrint.tbody instanceof HTMLElement)) return;
        if (!rows.length) {
            labelPrint.tbody.innerHTML = '<tr><td colspan="5" class="py-4 text-muted">No hay productos disponibles para etiquetas.</td></tr>';
            return;
        }

        labelPrint.tbody.innerHTML = rows.map((row) => {
            const rowId = Number(row.id);
            const selected = isLabelProductSelected(rowId);
            const quantity = Number(state.labelPrinting.selected.get(rowId) || 1);

            return `
            <tr class="js-product-label-selectable js-product-label-row is-selectable ${selected ? 'is-selected' : ''}" data-id="${rowId}" data-selected="${selected ? '1' : '0'}" aria-selected="${selected ? 'true' : 'false'}">
                <td class="product-label-check-col">
                    <input type="checkbox" class="form-check-input js-product-label-check" data-id="${rowId}" aria-label="Seleccionar producto" ${selected ? 'checked' : ''}>
                </td>
                <td>
                    <p class="mb-1 fw-semibold">${e(row.nombre || 'Producto')}</p>
                    <small class="text-muted">SKU: ${e(row.sku || '--')}</small>
                </td>
                <td>${e(row.moneda || 'VES')} ${e(row.precio_label || '0,00')}</td>
                <td>${row.precio_ves_label ? `VES ${e(row.precio_ves_label)}` : 'N/D'}</td>
                <td class="text-center">
                    <input type="number" min="1" max="500" step="1" inputmode="numeric" pattern="[0-9]*" class="form-control form-control-sm js-product-label-qty" data-id="${rowId}" value="${quantity}" ${selected ? '' : 'disabled'}>
                </td>
            </tr>
        `;
        }).join('');
    };

    const renderLabelProducts = (rows, meta = {}) => {
        state.labelPrinting.rows = Array.isArray(rows) ? rows : [];
        state.labelPrinting.meta = meta && typeof meta === 'object' ? meta : {};
        renderLabelTable(state.labelPrinting.rows);
        renderLabelCards(state.labelPrinting.rows);
        if (labelPrint.pagination instanceof HTMLElement) {
            labelPrint.pagination.innerHTML = labelPaginationMarkup(state.labelPrinting.meta);
        }
        syncLabelPrintRowStates();
        syncLabelPrintSummary();
    };

    const setLabelProductsLoading = () => {
        if (labelPrint.tbody instanceof HTMLElement) {
            labelPrint.tbody.innerHTML = '<tr><td colspan="5" class="py-4 text-muted">Cargando productos...</td></tr>';
        }
        if (labelPrint.mobileCards instanceof HTMLElement) {
            labelPrint.mobileCards.innerHTML = '<div class="products-mobile-empty">Cargando productos...</div>';
        }
    };

    const refreshLabelPrintingStatus = async ({ silent = false, templateKey = null } = {}) => {
        if (!urls.labelStatus) {
            return null;
        }

        if (!silent) {
            updateLabelStatusMessage('Verificando disponibilidad de impresion...');
        }

        try {
            const statusUrl = state.labelPrinting.selectionInitialized || templateKey
                ? buildLabelStatusUrl(templateKey || getSelectedLabelTemplateKey())
                : String(urls.labelStatus || '');
            const payload = await fetchJson(statusUrl);
            const statusData = payload?.data || null;
            state.labelPrinting.status = statusData;
            state.labelPrinting.config = statusData?.config || null;
            updateSelectedLabelTemplate(resolveTemplateKeyFromStatus(statusData));
            renderLabelPrintingDebug(statusData);
            logLabelPrintingDebug(statusData);
            updateLabelToolbarButtonState();
            updateLabelStatusMessage(
                String(statusData?.message || 'Estado de impresion actualizado.'),
                canUseLabelPrinting(statusData) ? 'success' : 'error'
            );
            syncLabelPrintSummary();
            return statusData;
        } catch (error) {
            state.labelPrinting.status = null;
            state.labelPrinting.config = null;
            const message = error instanceof Error ? error.message : 'No se pudo validar la impresion de etiquetas.';
            renderLabelPrintingDebug(null, message);
            logLabelPrintingDebug(null, message);
            updateLabelToolbarButtonState();
            updateLabelStatusMessage(
                message,
                'error'
            );
            return null;
        }
    };

    const loadLabelProducts = async () => {
        if (!urls.labelProducts) return;
        state.labelPrinting.requestToken += 1;
        const token = state.labelPrinting.requestToken;
        setLabelProductsLoading();

        try {
            const params = new URLSearchParams();
            params.set('page', String(state.labelPrinting.page));
            params.set('per_page', '16');
            if (state.labelPrinting.search) {
                params.set('q', state.labelPrinting.search);
            }
            if (state.labelPrinting.categoryFilter) {
                params.set('categoria_id', state.labelPrinting.categoryFilter);
            }

            const payload = await fetchJson(`${urls.labelProducts}?${params.toString()}`);
            if (token !== state.labelPrinting.requestToken) {
                return;
            }

            renderLabelProducts(
                Array.isArray(payload?.rows) ? payload.rows : [],
                payload?.meta || {}
            );
        } catch (error) {
            const message = error instanceof Error ? error.message : 'No se pudieron cargar los productos para etiquetas.';
            if (labelPrint.tbody instanceof HTMLElement) {
                labelPrint.tbody.innerHTML = `<tr><td colspan="5" class="py-4 text-danger">${e(message)}</td></tr>`;
            }
            if (labelPrint.mobileCards instanceof HTMLElement) {
                labelPrint.mobileCards.innerHTML = `<div class="products-mobile-empty text-danger">${e(message)}</div>`;
            }
            if (labelPrint.pagination instanceof HTMLElement) {
                labelPrint.pagination.innerHTML = '';
            }
            state.labelPrinting.rows = [];
            state.labelPrinting.meta = {};
            syncLabelPrintSummary();
        }
    };

    const resetLabelPrintingState = () => {
        if (state.labelPrinting.searchTimeout) {
            window.clearTimeout(state.labelPrinting.searchTimeout);
            state.labelPrinting.searchTimeout = null;
        }
        state.labelPrinting.rows = [];
        state.labelPrinting.selected = new Map();
        state.labelPrinting.meta = {};
        state.labelPrinting.page = 1;
        state.labelPrinting.search = '';
        state.labelPrinting.categoryFilter = '';
        if (labelPrint.search instanceof HTMLInputElement) {
            labelPrint.search.value = '';
        }
        if (labelPrint.searchCategory instanceof HTMLSelectElement) {
            labelPrint.searchCategory.value = '';
        }
        if (labelPrint.pageCheck instanceof HTMLInputElement) {
            labelPrint.pageCheck.checked = false;
            labelPrint.pageCheck.indeterminate = false;
        }
        syncLabelPrintSummary();
    };

    const selectVisibleLabelProducts = () => {
        state.labelPrinting.rows.forEach((row) => {
            const productId = Number(row?.id || 0);
            if (productId > 0) {
                state.labelPrinting.selected.set(productId, Math.max(1, Math.round(Number(state.labelPrinting.selected.get(productId) || 1))));
            }
        });
        syncLabelPrintRowStates();
        syncLabelPrintSummary();
    };

    const selectAllLabelProducts = async () => {
        if (!urls.labelProducts) return;

        try {
            const params = new URLSearchParams();
            params.set('all', '1');
            params.set('per_page', '5000');
            if (state.labelPrinting.search) {
                params.set('q', state.labelPrinting.search);
            }
            if (state.labelPrinting.categoryFilter) {
                params.set('categoria_id', state.labelPrinting.categoryFilter);
            }

            const payload = await fetchJson(`${urls.labelProducts}?${params.toString()}`);
            const rows = Array.isArray(payload?.rows) ? payload.rows : [];
            rows.forEach((row) => {
                const productId = Number(row?.id || 0);
                if (productId > 0) {
                    state.labelPrinting.selected.set(productId, Math.max(1, Math.round(Number(state.labelPrinting.selected.get(productId) || 1))));
                }
            });
            syncLabelPrintRowStates();
            syncLabelPrintSummary();
            notify('success', `${rows.length} productos agregados a la seleccion de etiquetas.`);
        } catch (error) {
            notify('error', error instanceof Error ? error.message : 'No se pudieron seleccionar todos los productos.');
        }
    };

    const openBrowserLabelPrint = async (payload, { previewTitle = 'Vista previa A4' } = {}) => {
        state.labelPrinting.previewPayload = payload && typeof payload === 'object'
            ? JSON.parse(JSON.stringify(payload))
            : null;
        state.labelPrinting.previewReady = false;
        syncLabelPreviewControls();
        if (labelPreview.title instanceof HTMLElement) {
            labelPreview.title.textContent = String(previewTitle || 'Vista previa A4');
        }
        setLabelPreviewStatus('Generando vista previa A4...');
        setLabelPreviewLoading(true, 'Generando vista previa A4...');
        labelPreviewModal?.show();

        try {
            const response = await fetch(urls.labelPrint, {
                method: 'POST',
                headers: {
                    Accept: 'text/html',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(payload),
            });

            if (!response.ok) {
                const data = await response.json().catch(() => ({}));
                throw new Error(String(data?.message || 'No se pudo generar la impresion de etiquetas.'));
            }

            const html = await response.text();
            await loadLabelPreviewFrame(html, { title: previewTitle });
        } catch (error) {
            setLabelPreviewLoading(false);
            syncLabelPreviewControls();
            if (error instanceof Error) {
                setLabelPreviewStatus(error.message);
            }
            throw error;
        }
    };

    const sendDirectLabelPrint = async (payload) => {
        const response = await fetch(urls.labelPrint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(payload),
        });

        const data = await response.json().catch(() => ({}));
        if (!response.ok || data?.ok === false) {
            throw new Error(String(data?.message || 'No se pudo enviar la impresion termica de etiquetas.'));
        }

        return data;
    };

    const buildLabelPrintConfig = (baseConfig, priceMode = null) => {
        if (!priceMode) {
            return baseConfig || null;
        }

        const safeConfig = baseConfig && typeof baseConfig === 'object' ? baseConfig : {};
        const safeContent = safeConfig.contenido && typeof safeConfig.contenido === 'object'
            ? safeConfig.contenido
            : {};

        return {
            ...safeConfig,
            contenido: {
                ...safeContent,
                precio_modo: normalizeLabelPriceMode(priceMode),
            },
        };
    };

    const executeLabelPrint = async (items, options = {}) => {
        const selection = Array.isArray(items) ? items : [];
        if (!selection.length) {
            notify('warning', 'Selecciona al menos un producto para imprimir etiquetas.');
            return;
        }

        if (labelPrint.print instanceof HTMLButtonElement) {
            labelPrint.print.disabled = true;
        }

        const statusData = await refreshLabelPrintingStatus({
            silent: true,
            templateKey: options?.templateKey || getSelectedLabelTemplateKey(),
        });
        if (!canUseLabelPrinting(statusData)) {
            notify('error', String(statusData?.message || 'La impresion de etiquetas no esta disponible para este equipo.'));
            updateLabelStatusMessage(String(statusData?.message || 'La impresion de etiquetas no esta disponible para este equipo.'), 'error');
            syncLabelPrintSummary();
            return;
        }

        const payload = {
            formato: String(statusData?.format || 'a4'),
            items: selection,
            config: buildLabelPrintConfig(statusData?.config || null, options?.priceMode || null),
        };

        if (String(statusData?.format || 'a4') === 'a4') {
            await openBrowserLabelPrint(payload, {
                previewTitle: String(options?.previewTitle || 'Vista previa A4 de etiquetas'),
            });
            notify('success', 'Vista A4 cargada en el visor de etiquetas.');
            syncLabelPrintSummary();
            return;
        }

        const result = await sendDirectLabelPrint(payload);
        notify('success', String(result?.message || 'Etiquetas enviadas a la impresora termica.'));
        syncLabelPrintSummary();
    };

    const openLabelModal = async () => {
        if (!labelModal) return;
        resetLabelPrintingState();
        syncLabelFormatInputs(getSelectedLabelTemplateKey());
        syncSearchScannerAvailability();
        syncLabelFullscreenButton();
        labelModal.show();

        const statusData = await refreshLabelPrintingStatus();
        if (!canUseLabelPrinting(statusData)) {
            notify('warning', String(statusData?.message || 'La impresion de etiquetas no esta disponible para este equipo.'));
        }

        await loadLabelProducts();
    };

    const printSingleLabel = async (productId) => {
        const id = Number(productId || 0);
        if (id <= 0) {
            return;
        }

        const row = state.rows.get(id) || null;
        if (!row || row.activo === false) {
            notify('warning', 'Solo puedes imprimir etiquetas de productos activos.');
            return;
        }

        try {
            const requestedTemplateKey = getSelectedLabelTemplateKey();
            const statusData = await refreshLabelPrintingStatus({
                silent: true,
                templateKey: requestedTemplateKey,
            });
            if (!canUseLabelPrinting(statusData)) {
                notify('error', String(statusData?.message || 'La impresion de etiquetas no esta disponible para este equipo.'));
                return;
            }

            const output = resolveLabelOutputText(statusData);
            const priceMode = await chooseLabelPriceMode({
                title: 'Imprimir etiqueta',
                text: `Se imprimira una etiqueta para ${String(row.nombre || 'el producto')} en formato ${output}. Elige como se mostrara el precio.`,
                defaultMode: statusData?.config?.contenido?.precio_modo || 'moneda_registrada',
                productCurrency: row.moneda || '',
                confirmButtonText: 'Imprimir',
            });
            if (!priceMode) {
                return;
            }

            await executeLabelPrint([{ producto_id: id, cantidad: 1 }], {
                priceMode,
                templateKey: requestedTemplateKey,
                previewTitle: `Vista previa A4 · ${String(row.nombre || 'Etiqueta')}`,
            });
        } catch (error) {
            notify('error', error instanceof Error ? error.message : 'No se pudo imprimir la etiqueta del producto.');
        }
    };

    const printSelectedLabelProducts = async () => {
        const items = selectedLabelItemsPayload();
        if (!items.length) {
            notify('warning', 'Selecciona al menos un producto para imprimir etiquetas.');
            return;
        }

        try {
            const requestedTemplateKey = getSelectedLabelTemplateKey();
            const totalLabels = items.reduce((sum, item) => sum + Math.max(1, Math.round(Number(item?.cantidad || 1))), 0);
            const output = state.labelPrinting.status
                ? resolveLabelOutputText(state.labelPrinting.status)
                : resolveCurrentLabelTemplateLabel();
            const priceMode = await chooseLabelPriceMode({
                title: 'Imprimir etiquetas',
                text: `Se imprimiran ${totalLabels} etiquetas para ${items.length} productos en formato ${output}. Elige como se mostrara el precio.`,
                defaultMode: state.labelPrinting.status?.config?.contenido?.precio_modo || 'moneda_registrada',
                confirmButtonText: 'Imprimir',
            });
            if (!priceMode) {
                return;
            }

            await executeLabelPrint(items, {
                priceMode,
                templateKey: requestedTemplateKey,
                previewTitle: `Vista previa A4 · ${totalLabels} etiquetas`,
            });
            if (requestedTemplateKey !== 'a4') {
                labelModal?.hide();
            }
        } catch (error) {
            syncLabelPrintSummary();
            notify('error', error instanceof Error ? error.message : 'No se pudieron imprimir las etiquetas seleccionadas.');
        }
    };

    const findTaxPercent = () => {
        if (!(form.impuesto instanceof HTMLSelectElement)) return 0;
        const id = Number(form.impuesto.value || 0);
        if (id <= 0) {
            return 0;
        }
        const tax = state.options.impuestos.find((item) => Number(item.id) === id);
        return parseNumeric(tax?.porcentaje, 0);
    };

    const rateToVes = (currency) => {
        const code = String(currency || '').toUpperCase();
        if (code === 'VES') {
            return 1;
        }
        const raw = state.options.tasasVes?.[code];
        const rate = parseNumeric(raw, 0);
        return rate > 0 ? rate : null;
    };

    const recalculatePricing = () => {
        const currency = String(form.moneda?.value || 'VES').toUpperCase();
        const costo = parseNumeric(form.costoBase?.value, 0);
        const margenPct = parseNumeric(form.margenGanancia?.value, 0);
        const impuestoPct = findTaxPercent();
        const roundStep = parseNumeric(form.redondeoPrecision?.value, 0.01);
        const enableRounding = Boolean(form.redondear?.checked);

        const precioSinImpuesto = costo * (1 + (margenPct / 100));
        const impuestoMonto = precioSinImpuesto * (impuestoPct / 100);
        let precioFinal = precioSinImpuesto + impuestoMonto;

        if (enableRounding && roundStep > 0) {
            precioFinal = Math.round(precioFinal / roundStep) * roundStep;
        }

        const rate = rateToVes(currency);
        const finalVes = rate ? precioFinal * rate : null;

        if (form.precioBase instanceof HTMLInputElement) {
            form.precioBase.value = Number(precioFinal).toFixed(2);
        }
        if (form.tasaVes instanceof HTMLInputElement) {
            form.tasaVes.value = rate ? Number(rate).toFixed(2) : 'N/D';
        }
        if (form.ribbonCosto instanceof HTMLElement) {
            form.ribbonCosto.textContent = formatMoney(costo, 2);
        }
        if (form.ribbonMargen instanceof HTMLElement) {
            form.ribbonMargen.textContent = `${formatMoney(margenPct, 2)} %`;
        }
        if (form.ribbonImpuesto instanceof HTMLElement) {
            form.ribbonImpuesto.textContent = `${formatMoney(impuestoPct, 2)} %`;
        }
        if (form.ribbonMoneda instanceof HTMLElement) {
            form.ribbonMoneda.textContent = currency;
        }
        if (form.ribbonPrecioFinal instanceof HTMLElement) {
            form.ribbonPrecioFinal.textContent = formatMoney(precioFinal, 2);
        }
        if (form.ribbonPrecioVes instanceof HTMLElement) {
            form.ribbonPrecioVes.textContent = finalVes !== null ? formatMoney(finalVes, 2) : 'N/D';
        }
    };

    const componentSelectOptions = (selectedId = null) => {
        const options = state.options.componentes.map((item) => {
            const selected = selectedId !== null && Number(selectedId) === Number(item.id) ? 'selected' : '';
            const suffix = item.unidad ? ` [${item.unidad}]` : '';
            return `<option value="${item.id}" ${selected}>${e(item.label || item.nombre || '')}${e(suffix)}</option>`;
        });
        return `<option value="">Selecciona componente...</option>${options.join('')}`;
    };

    const addComponenteRow = (data = {}) => {
        if (!(form.componentesRows instanceof HTMLElement)) return;
        const row = document.createElement('div');
        row.className = 'product-component-row';
        row.innerHTML = `
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-6">
                    <label class="form-label mb-1">Componente</label>
                    <select class="form-select js-producto-comp-id">
                        ${componentSelectOptions(data.producto_componente_id ?? null)}
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label mb-1">Cantidad</label>
                    <input type="number" step="1" min="1" class="form-control js-producto-comp-cantidad" value="${e(data.cantidad ?? '')}" placeholder="1">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label mb-1">Merma %</label>
                    <input type="number" step="0.01" min="0" max="100" class="form-control js-producto-comp-merma" value="${e(data.merma_pct ?? '')}" placeholder="0.00">
                </div>
                <div class="col-12 col-md-2 d-grid">
                    <button type="button" class="btn page-btn-soft btn-icon-only js-producto-remove-componente" title="Quitar componente" aria-label="Quitar componente">
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        `;
        form.componentesRows.append(row);
        syncComponentRowQuantityInput(row, {
            id: data.producto_componente_id ?? null,
            unidad: data.componente_unidad ?? null,
        }, data.cantidad ?? null);
    };

    const proveedorSelectOptions = (selectedId = null) => {
        const options = state.options.proveedores.map((item) => {
            const selected = selectedId !== null && Number(selectedId) === Number(item.id) ? 'selected' : '';
            return `<option value="${item.id}" ${selected}>${e(item.label || item.razon_social || '')}</option>`;
        });
        return `<option value="">Selecciona proveedor...</option>${options.join('')}`;
    };

    const proveedorCurrencyOptions = (selectedCode = 'USD') => {
        const rows = Array.isArray(state.options.monedas) && state.options.monedas.length
            ? state.options.monedas
            : [{ codigo: 'VES', label: 'VES' }];
        const fallbackCode = String(rows[0]?.codigo || rows[0]?.label || 'VES').toUpperCase();
        const normalizedSelected = String(selectedCode || fallbackCode).toUpperCase();
        const hasSelected = rows.some((item) => String(item.codigo || item.label || fallbackCode).toUpperCase() === normalizedSelected);
        const options = rows.map((item) => {
            const code = String(item.codigo || item.label || fallbackCode).toUpperCase();
            const selected = code === normalizedSelected ? 'selected' : '';
            return `<option value="${e(code)}" ${selected}>${e(code)}</option>`;
        });

        if (!hasSelected && normalizedSelected !== '') {
            options.push(`<option value="${e(normalizedSelected)}" selected>${e(normalizedSelected)} (Registrada)</option>`);
        }

        return options.join('');
    };

    const addProveedorRow = (data = {}) => {
        if (!(form.proveedoresRows instanceof HTMLElement)) return;
        const row = document.createElement('div');
        row.className = 'product-component-row product-provider-row';
        row.innerHTML = `
            <div class="row g-2 align-items-end">
                <div class="col-12 col-lg-4">
                    <label class="form-label mb-1">Proveedor</label>
                    <select class="form-select js-producto-prov-id">
                        ${proveedorSelectOptions(data.proveedor_id ?? null)}
                    </select>
                </div>
                <div class="col-12 col-md-4 col-lg-2">
                    <label class="form-label mb-1">Codigo proveedor</label>
                    <input
                        type="text"
                        maxlength="80"
                        class="form-control js-producto-prov-codigo"
                        value="${e(data.codigo_proveedor ?? '')}"
                        placeholder="SKU proveedor"
                    >
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <label class="form-label mb-1">Costo ref.</label>
                    <input
                        type="number"
                        step="0.01"
                        min="0"
                        class="form-control js-producto-prov-costo"
                        value="${e(data.costo_referencia ?? '')}"
                        placeholder="0.00"
                    >
                </div>
                <div class="col-6 col-md-4 col-lg-1">
                    <label class="form-label mb-1">Moneda</label>
                    <select class="form-select js-producto-prov-moneda">
                        ${proveedorCurrencyOptions(data.moneda ?? (state.options.monedas?.[0]?.codigo || 'VES'))}
                    </select>
                </div>
                <div class="col-6 col-md-4 col-lg-1">
                    <label class="form-label mb-1">Plazo dias</label>
                    <input
                        type="number"
                        min="0"
                        step="1"
                        class="form-control js-producto-prov-plazo"
                        value="${e(data.plazo_entrega_dias ?? '')}"
                        placeholder="0"
                    >
                </div>
                <div class="col-6 col-md-4 col-lg-1">
                    <div class="form-check form-switch mt-1">
                        <input class="form-check-input js-producto-prov-principal" type="checkbox" ${data.es_principal ? 'checked' : ''}>
                        <label class="form-check-label small">Principal</label>
                    </div>
                    <div class="form-check form-switch mt-1">
                        <input class="form-check-input js-producto-prov-activo" type="checkbox" ${data.activo === false ? '' : 'checked'}>
                        <label class="form-check-label small">Activo</label>
                    </div>
                </div>
                <div class="col-12 col-md-4 col-lg-1 d-grid">
                    <button type="button" class="btn page-btn-soft btn-icon-only js-producto-remove-proveedor" title="Quitar proveedor" aria-label="Quitar proveedor">
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        `;
        form.proveedoresRows.append(row);
    };

    const renderProveedoresRows = (rows = []) => {
        if (!(form.proveedoresRows instanceof HTMLElement)) return;
        form.proveedoresRows.innerHTML = '';

        const source = Array.isArray(rows) ? rows : [];
        if (source.length > 0) {
            source.forEach((item) => addProveedorRow(item));
            return;
        }

        if (Array.isArray(state.options.proveedores) && state.options.proveedores.length) {
            addProveedorRow({
                moneda: String(state.options.monedas?.[0]?.codigo || 'VES'),
                es_principal: false,
                activo: true,
            });
        }
    };

    const renderPreciosRows = (valuesByList = new Map()) => {
        if (!(form.preciosRows instanceof HTMLElement)) return;
        if (form.preciosSearch instanceof HTMLInputElement) {
            form.preciosSearch.value = '';
        }

        if (!(Array.isArray(state.options.listas) && state.options.listas.length)) {
            form.preciosRows.innerHTML = '';
            if (form.preciosCount instanceof HTMLElement) {
                form.preciosCount.textContent = '0 listas';
            }
            if (form.preciosEmpty instanceof HTMLElement) {
                form.preciosEmpty.textContent = 'No hay listas de precios creadas.';
                form.preciosEmpty.classList.remove('d-none');
            }
            return;
        }

        form.preciosRows.innerHTML = state.options.listas.map((lista) => `
            <div
                class="product-price-card"
                data-price-search="${e(`${String(lista.nombre || '').toLowerCase()} ${String(lista.moneda || '').toLowerCase()}`)}"
            >
                <div class="product-price-card-head">
                    <span class="product-price-title">${e(lista.nombre)}</span>
                    <span class="product-price-currency">${e(lista.moneda)}</span>
                </div>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">Precio</span>
                    <input
                        type="number"
                        step="0.01"
                        min="0"
                        class="form-control js-producto-price-item"
                        data-list-id="${lista.id}"
                        value="${e(valuesByList.get(Number(lista.id)) ?? '')}"
                        placeholder="Sin precio"
                    >
                </div>
            </div>
        `).join('');

        applyPriceFilter();
    };

    const applyPriceFilter = () => {
        if (!(form.preciosRows instanceof HTMLElement)) return;
        const query = String(form.preciosSearch?.value || '').trim().toLowerCase();
        const cards = Array.from(form.preciosRows.querySelectorAll('.product-price-card'));
        let visible = 0;

        cards.forEach((card) => {
            if (!(card instanceof HTMLElement)) return;
            const haystack = String(card.dataset.priceSearch || '');
            const show = query === '' || haystack.includes(query);
            card.classList.toggle('d-none', !show);
            if (show) {
                visible += 1;
            }
        });

        if (form.preciosCount instanceof HTMLElement) {
            form.preciosCount.textContent = query === ''
                ? `${cards.length} listas`
                : `${visible} de ${cards.length} listas`;
        }

        if (form.preciosEmpty instanceof HTMLElement) {
            if (cards.length === 0) {
                form.preciosEmpty.textContent = 'No hay listas de precios creadas.';
                form.preciosEmpty.classList.remove('d-none');
                return;
            }

            if (visible === 0) {
                form.preciosEmpty.textContent = 'Sin listas que coincidan con el filtro.';
                form.preciosEmpty.classList.remove('d-none');
                return;
            }

            form.preciosEmpty.classList.add('d-none');
        }
    };

    const toggleComponentesArea = () => {
        if (!(form.tipo instanceof HTMLSelectElement) || !(form.modo instanceof HTMLSelectElement)) return;
        const tipo = String(form.tipo.value || 'simple');
        const isCompuesto = tipo === 'compuesto';

        if (!isCompuesto) {
            form.modo.value = 'stock_propio';
            form.modo.setAttribute('disabled', 'disabled');
        } else {
            form.modo.removeAttribute('disabled');
        }

        if (form.tabComposicionItem instanceof HTMLElement) {
            form.tabComposicionItem.classList.toggle('d-none', !isCompuesto);
        }
        if (form.composicionPane instanceof HTMLElement) {
            form.composicionPane.classList.toggle('d-none', !isCompuesto);
        }
        if (!isCompuesto) {
            showProductTab('datos');
        }

        if (form.composicionNote instanceof HTMLElement) {
            if (!isCompuesto) {
                form.composicionNote.classList.add('d-none');
            } else if (form.modo.value === 'descontar_componentes') {
                form.composicionNote.classList.remove('d-none');
                form.composicionNote.innerHTML = 'Agrega los materiales o productos simples que se van a consumir por cada unidad vendida.';
            } else {
                form.composicionNote.classList.remove('d-none');
                form.composicionNote.innerHTML = 'Modo <strong>Stock propio</strong>: este producto compuesto usara su propio stock y no requiere componentes.';
            }
        }

        const show = isCompuesto && form.modo.value === 'descontar_componentes';
        if (form.componentesWrap instanceof HTMLElement) {
            form.componentesWrap.classList.toggle('d-none', !show);
        }

        if (!show && form.errors.componentes instanceof HTMLElement) {
            form.errors.componentes.textContent = '';
        }
    };

    const resetProductForm = () => {
        if (!(form.form instanceof HTMLFormElement)) return;

        clearErrors();
        clearImageObjectUrl();
        form.form.reset();

        if (form.id instanceof HTMLInputElement) form.id.value = '';
        if (form.title instanceof HTMLElement) form.title.textContent = 'Nuevo producto';
        if (form.submit instanceof HTMLElement) {
            form.submit.setAttribute('title', 'Guardar producto');
            form.submit.setAttribute('aria-label', 'Guardar producto');
        }

        if (form.tipo instanceof HTMLSelectElement) form.tipo.value = 'simple';
        if (form.modo instanceof HTMLSelectElement) form.modo.value = 'stock_propio';
        if (form.unidad instanceof HTMLSelectElement) form.unidad.value = 'UND';
        if (form.moneda instanceof HTMLSelectElement) form.moneda.value = 'VES';
        syncPriceInputs({ cost: 0, price: 0 });
        if (form.margenGanancia instanceof HTMLInputElement) form.margenGanancia.value = '0.00';
        if (form.redondear instanceof HTMLInputElement) form.redondear.checked = false;
        if (form.redondeoPrecision instanceof HTMLSelectElement) form.redondeoPrecision.value = '0.01';
        syncProductStockInputs('UND', { min: 0, max: null });
        if (form.activo instanceof HTMLInputElement) form.activo.checked = true;
        if (form.imagenDefault instanceof HTMLInputElement) form.imagenDefault.checked = false;

        state.currentImageUrl = defaultImageUrl;
        setImagePreview(defaultImageUrl);

        if (form.componentesRows instanceof HTMLElement) form.componentesRows.innerHTML = '';
        if (form.proveedoresRows instanceof HTMLElement) form.proveedoresRows.innerHTML = '';
        renderProveedoresRows([]);
        renderPreciosRows(new Map());
        toggleComponentesArea();
        recalculatePricing();
        showProductTab('datos');
    };

    const loadOptions = async (excludeId = 0) => {
        const params = new URLSearchParams();
        if (excludeId > 0) {
            params.set('exclude_id', String(excludeId));
        }

        const url = params.toString() ? `${urls.options}?${params.toString()}` : urls.options;
        const response = await fetch(url, {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (!response.ok) {
            throw new Error('options_error');
        }

        const payload = await response.json();
        state.options = {
            categorias: Array.isArray(payload.categorias) ? payload.categorias : [],
            impuestos: Array.isArray(payload.impuestos) ? payload.impuestos : [],
            listas: Array.isArray(payload.listas) ? payload.listas : [],
            componentes: Array.isArray(payload.componentes) ? payload.componentes : [],
            proveedores: Array.isArray(payload.proveedores) ? payload.proveedores : [],
            monedas: Array.isArray(payload.monedas) ? payload.monedas : [],
            unidadesProducto: Array.isArray(payload.unidades_producto) ? payload.unidades_producto : [],
            tasasVes: payload?.tasas_ves && typeof payload.tasas_ves === 'object' ? payload.tasas_ves : {},
        };

        syncCategoryFilterOptions();
        fillSelectOptions(form.categoria, state.options.categorias, null, 'Sin categoria');
        fillSelectOptions(form.impuesto, state.options.impuestos, null, 'Sin impuesto');
        fillUnitOptions('UND');
        fillCurrencyOptions('VES');
        syncProductStockInputs('UND', { min: 0, max: null });
        syncPriceInputs({ cost: form.costoBase?.value || 0, price: form.precioBase?.value || 0 });
        renderPreciosRows(new Map());
        recalculatePricing();
    };

    const collectPayload = () => {
        const data = new FormData();

        data.append('sku', String(form.sku?.value || '').trim());
        data.append('nombre', String(form.nombre?.value || '').trim());
        data.append('descripcion', String(form.descripcion?.value || '').trim());
        data.append('unidad', String(form.unidad?.value || '').trim().toUpperCase());
        data.append('tipo_producto', String(form.tipo?.value || 'simple'));
        data.append('modo_composicion', String(form.modo?.value || 'stock_propio'));
        data.append('moneda', String(form.moneda?.value || 'VES').trim().toUpperCase());
        data.append('costo_base', String(form.costoBase?.value || '0'));
        data.append('margen_ganancia_pct', String(form.margenGanancia?.value || '0'));
        data.append('redondear_precio', form.redondear?.checked ? '1' : '0');
        data.append('redondeo_precision', String(form.redondeoPrecision?.value || '0.01'));
        data.append('precio_base', String(form.precioBase?.value || '0'));
        data.append('stock_min', String(form.stockMin?.value || '0'));
        data.append('stock_max', String(form.stockMax?.value || ''));
        data.append('activo', form.activo?.checked ? '1' : '0');

        if (form.categoria instanceof HTMLSelectElement && form.categoria.value !== '') {
            data.append('categoria_id', form.categoria.value);
        }

        if (form.impuesto instanceof HTMLSelectElement && form.impuesto.value !== '') {
            data.append('impuesto_id', form.impuesto.value);
        }

        if (form.imagen instanceof HTMLInputElement && form.imagen.files && form.imagen.files[0]) {
            data.append('imagen', form.imagen.files[0]);
        }

        if (form.imagenDefault instanceof HTMLInputElement && form.imagenDefault.checked) {
            data.append('usar_imagen_default', '1');
        }

        const includeComponents = String(form.tipo?.value || '') === 'compuesto'
            && String(form.modo?.value || '') === 'descontar_componentes';

        if (includeComponents && form.componentesRows instanceof HTMLElement) {
            const rows = Array.from(form.componentesRows.querySelectorAll('.product-component-row'));
            let index = 0;
            rows.forEach((row) => {
                const comp = row.querySelector('.js-producto-comp-id');
                const qty = row.querySelector('.js-producto-comp-cantidad');
                const merma = row.querySelector('.js-producto-comp-merma');
                const compValue = String(comp?.value || '').trim();
                const qtyValue = String(qty?.value || '').trim();
                const mermaValue = String(merma?.value || '').trim();

                if (!compValue && !qtyValue && !mermaValue) {
                    return;
                }

                data.append(`componentes[${index}][producto_componente_id]`, compValue);
                data.append(`componentes[${index}][cantidad]`, qtyValue);
                data.append(`componentes[${index}][merma_pct]`, mermaValue);
                index += 1;
            });
        }

        if (form.proveedoresRows instanceof HTMLElement) {
            const rows = Array.from(form.proveedoresRows.querySelectorAll('.product-provider-row'));
            let index = 0;
            rows.forEach((row) => {
                const proveedor = row.querySelector('.js-producto-prov-id');
                const codigo = row.querySelector('.js-producto-prov-codigo');
                const costo = row.querySelector('.js-producto-prov-costo');
                const moneda = row.querySelector('.js-producto-prov-moneda');
                const plazo = row.querySelector('.js-producto-prov-plazo');
                const principal = row.querySelector('.js-producto-prov-principal');
                const activo = row.querySelector('.js-producto-prov-activo');

                const proveedorId = String(proveedor?.value || '').trim();
                const codigoValue = String(codigo?.value || '').trim();
                const costoValue = String(costo?.value || '').trim();
                const monedaValue = String(moneda?.value || '').trim();
                const plazoValue = String(plazo?.value || '').trim();
                const hasAnyValue = proveedorId !== ''
                    || codigoValue !== ''
                    || costoValue !== ''
                    || plazoValue !== '';

                if (!hasAnyValue) {
                    return;
                }

                data.append(`proveedores[${index}][proveedor_id]`, proveedorId);
                data.append(`proveedores[${index}][codigo_proveedor]`, codigoValue);
                data.append(`proveedores[${index}][costo_referencia]`, costoValue);
                data.append(`proveedores[${index}][moneda]`, monedaValue);
                data.append(`proveedores[${index}][plazo_entrega_dias]`, plazoValue);
                data.append(`proveedores[${index}][es_principal]`, principal?.checked ? '1' : '0');
                data.append(`proveedores[${index}][activo]`, activo?.checked === false ? '0' : '1');
                index += 1;
            });
        }

        if (form.preciosRows instanceof HTMLElement) {
            const priceInputs = Array.from(form.preciosRows.querySelectorAll('.js-producto-price-item'));
            let index = 0;
            priceInputs.forEach((input) => {
                const value = String(input.value || '').trim();
                if (value === '') {
                    return;
                }
                const listId = String(input.dataset.listId || '').trim();
                if (!listId) {
                    return;
                }
                data.append(`precios[${index}][lista_id]`, listId);
                data.append(`precios[${index}][precio]`, value);
                index += 1;
            });
        }

        return data;
    };

    const openCreateModal = async () => {
        if (!modal) return;
        try {
            await loadOptions(0);
        } catch {
            notify('error', 'No se pudieron cargar las opciones del producto.');
            return;
        }
        resetProductForm();
        modal.show();
    };

    const openEditModal = async (id) => {
        if (!modal) return;
        const productId = Number(id || 0);
        if (productId <= 0) {
            return;
        }

        clearErrors();
        try {
            const [optionsResponse, detailResponse] = await Promise.all([
                fetch(`${urls.options}?exclude_id=${productId}`, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                }),
                fetch(routeWithId(urls.show, productId), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                }),
            ]);

            if (!optionsResponse.ok || !detailResponse.ok) {
                throw new Error('show_error');
            }

            const optionsPayload = await optionsResponse.json();
            const detailPayload = await detailResponse.json();
            const data = detailPayload?.data || null;
            if (!data) {
                throw new Error('missing_data');
            }

            state.options = {
                categorias: Array.isArray(optionsPayload.categorias) ? optionsPayload.categorias : [],
                impuestos: Array.isArray(optionsPayload.impuestos) ? optionsPayload.impuestos : [],
                listas: Array.isArray(optionsPayload.listas) ? optionsPayload.listas : [],
                componentes: Array.isArray(optionsPayload.componentes) ? optionsPayload.componentes : [],
                proveedores: Array.isArray(optionsPayload.proveedores) ? optionsPayload.proveedores : [],
                monedas: Array.isArray(optionsPayload.monedas) ? optionsPayload.monedas : [],
                unidadesProducto: Array.isArray(optionsPayload.unidades_producto) ? optionsPayload.unidades_producto : [],
                tasasVes: optionsPayload?.tasas_ves && typeof optionsPayload.tasas_ves === 'object' ? optionsPayload.tasas_ves : {},
            };

            const productCurrency = String(data.moneda || 'VES').toUpperCase() === 'VEF'
                ? 'VES'
                : String(data.moneda || 'VES').toUpperCase();

            fillSelectOptions(form.categoria, state.options.categorias, data.categoria_id, 'Sin categoria');
            fillSelectOptions(form.impuesto, state.options.impuestos, data.impuesto_id, 'Sin impuesto');
            fillUnitOptions(String(data.unidad || 'UND'));
            fillCurrencyOptions(productCurrency);

            if (form.id instanceof HTMLInputElement) form.id.value = String(data.id || '');
            if (form.sku instanceof HTMLInputElement) form.sku.value = String(data.sku || '');
            if (form.nombre instanceof HTMLInputElement) form.nombre.value = String(data.nombre || '');
            if (form.unidad instanceof HTMLSelectElement) form.unidad.value = String(data.unidad || 'UND').toUpperCase();
            if (form.tipo instanceof HTMLSelectElement) form.tipo.value = String(data.tipo_producto || 'simple');
            if (form.modo instanceof HTMLSelectElement) form.modo.value = String(data.modo_composicion || 'stock_propio');
            if (form.moneda instanceof HTMLSelectElement) form.moneda.value = productCurrency;
            syncPriceInputs({ cost: data.costo_base ?? 0, price: data.precio_base ?? 0 });
            if (form.margenGanancia instanceof HTMLInputElement) form.margenGanancia.value = String(data.margen_ganancia_pct || '0.0000');
            if (form.redondear instanceof HTMLInputElement) form.redondear.checked = Boolean(data.redondear_precio);
            if (form.redondeoPrecision instanceof HTMLSelectElement) form.redondeoPrecision.value = String(data.redondeo_precision || '0.01');
            syncProductStockInputs(data.unidad || 'UND', { min: data.stock_min ?? 0, max: data.stock_max ?? null });
            if (form.descripcion instanceof HTMLTextAreaElement) form.descripcion.value = String(data.descripcion || '');
            if (form.activo instanceof HTMLInputElement) form.activo.checked = Boolean(data.activo);
            if (form.imagenDefault instanceof HTMLInputElement) form.imagenDefault.checked = false;
            if (form.imagen instanceof HTMLInputElement) form.imagen.value = '';

            state.currentImageUrl = String(data.imagen_url || defaultImageUrl);
            clearImageObjectUrl();
            setImagePreview(state.currentImageUrl);

            if (form.title instanceof HTMLElement) form.title.textContent = 'Editar producto';
            if (form.submit instanceof HTMLElement) {
                form.submit.setAttribute('title', 'Actualizar producto');
                form.submit.setAttribute('aria-label', 'Actualizar producto');
            }

            if (form.componentesRows instanceof HTMLElement) {
                form.componentesRows.innerHTML = '';
            }
            if (Array.isArray(data.componentes) && data.componentes.length) {
                data.componentes.forEach((item) => addComponenteRow(item));
            }

            renderProveedoresRows(Array.isArray(data.proveedores) ? data.proveedores : []);

            const pricesMap = new Map();
            if (Array.isArray(data.precios)) {
                data.precios.forEach((item) => {
                    pricesMap.set(Number(item.lista_id), String(item.precio || ''));
                });
            }
            renderPreciosRows(pricesMap);
            toggleComponentesArea();
            recalculatePricing();
            showProductTab('datos');
            modal.show();
        } catch {
            notify('error', 'No se pudo cargar el producto seleccionado.');
        }
    };

    const openViewModal = async (id) => {
        if (!viewModal) return;
        const productId = Number(id || 0);
        if (productId <= 0) {
            return;
        }

        const row = state.rows.get(productId);
        if (!row) {
            notify('warning', 'No se encontro el detalle del producto seleccionado.');
            return;
        }

        if (productView.title instanceof HTMLElement) {
            productView.title.textContent = `Detalle: ${String(row.nombre || '').trim()}`;
        }
        if (productView.sku instanceof HTMLElement) {
            productView.sku.innerHTML = `<i class="bi bi-upc-scan" aria-hidden="true"></i>${e(row.sku || 'Sin SKU')}`;
        }
        if (productView.categoria instanceof HTMLElement) {
            productView.categoria.textContent = String(row.categoria_nombre || 'Sin categoria');
        }
        if (productView.tipo instanceof HTMLElement) {
            productView.tipo.textContent = `${String(row.tipo_label || '')} | ${String(row.modo_label || '')}`.trim();
        }
        if (productView.image instanceof HTMLImageElement) {
            productView.image.src = String(row.imagen_url || defaultImageUrl);
            productView.image.alt = `Imagen de ${String(row.nombre || 'producto')}`;
        }
        if (productView.priceMain instanceof HTMLElement) {
            productView.priceMain.textContent = `${String(row.moneda || 'VES')} ${String(row.precio_base_label || '0,00')}`;
        }
        if (productView.priceVes instanceof HTMLElement) {
            productView.priceVes.textContent = `VES ${String(row.precio_ves_label || 'N/D')}`;
        }
        if (productView.description instanceof HTMLElement) {
            const description = String(row.descripcion || '').trim();
            productView.description.textContent = description !== '' ? description : 'Sin descripcion registrada.';
        }

        state.currentViewProduct = {
            ...row,
            proveedores: [],
        };
        renderProductProviders(state.currentViewProduct, row);
        viewModal.show();

        try {
            const response = await fetch(routeWithId(urls.show, productId), {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            if (!response.ok) {
                throw new Error('show_error');
            }

            const payload = await response.json();
            const data = payload?.data || null;
            if (!data) {
                throw new Error('missing_data');
            }

            state.currentViewProduct = {
                ...row,
                ...data,
                precio_base_label: row.precio_base_label,
                precio_ves_label: row.precio_ves_label,
                stock_disponible_label: row.stock_disponible_label,
                stock_total_label: row.stock_total_label,
            };

            if (productView.description instanceof HTMLElement) {
                const description = String(data.descripcion || '').trim();
                productView.description.textContent = description !== '' ? description : 'Sin descripcion registrada.';
            }

            renderProductProviders(state.currentViewProduct, row);
        } catch {
            notify('warning', 'No se pudieron cargar los proveedores del producto.');
        }
    };

    const submitForm = async () => {
        if (!(form.form instanceof HTMLFormElement)) return;
        clearErrors();

        const productId = Number(form.id?.value || 0);
        const isUpdate = productId > 0;
        const endpoint = isUpdate ? routeWithId(urls.update, productId) : urls.store;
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
                notify('error', body?.message || 'No se pudo guardar el producto.');
                return;
            }

            notify('success', body?.message || (isUpdate ? 'Producto actualizado.' : 'Producto creado.'));
            modal?.hide();
            await loadProducts();
        } catch {
            notify('error', 'Error de conexion guardando el producto.');
        } finally {
            if (form.submit instanceof HTMLButtonElement) {
                form.submit.disabled = false;
            }
        }
    };

    const requestDeleteProduct = async (id) => {
        const productId = Number(id || 0);
        if (productId <= 0) {
            return {
                status: 'error',
                id: productId,
                name: 'Producto',
                message: 'Producto invalido.',
            };
        }

        const row = state.rows.get(productId) || state.selectedProducts.get(productId) || null;
        const name = String(row?.nombre || `Producto #${productId}`);

        try {
            const response = await fetch(routeWithId(urls.destroy, productId), {
                method: 'DELETE',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const payload = await response.json().catch(() => ({}));
            if (response.status === 409) {
                return {
                    status: 'blocked',
                    id: productId,
                    name,
                    message: String(payload?.message || 'No se pudo eliminar el producto.'),
                    relations: Array.isArray(payload?.relations) ? payload.relations : [],
                    canDeactivate: Boolean(payload?.can_deactivate),
                };
            }

            if (!response.ok || payload?.ok === false) {
                return {
                    status: 'error',
                    id: productId,
                    name,
                    message: String(payload?.message || 'No se pudo eliminar el producto.'),
                };
            }

            return {
                status: 'deleted',
                id: productId,
                name,
                message: String(payload?.message || 'Producto eliminado.'),
            };
        } catch {
            return {
                status: 'error',
                id: productId,
                name,
                message: 'Error de conexion al eliminar el producto.',
            };
        }
    };

    const requestDeactivateProduct = async (id) => {
        const productId = Number(id || 0);
        if (productId <= 0 || urls.deactivate === '') {
            return {
                status: 'error',
                id: productId,
                name: 'Producto',
                message: 'Producto invalido.',
            };
        }

        const row = state.rows.get(productId) || state.selectedProducts.get(productId) || null;
        const name = String(row?.nombre || `Producto #${productId}`);

        try {
            const response = await fetch(routeWithId(urls.deactivate, productId), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok || payload?.ok === false) {
                return {
                    status: 'error',
                    id: productId,
                    name,
                    message: String(payload?.message || 'No se pudo desactivar el producto.'),
                };
            }

            return {
                status: 'deactivated',
                id: productId,
                name,
                message: String(payload?.message || 'Producto desactivado.'),
            };
        } catch {
            return {
                status: 'error',
                id: productId,
                name,
                message: 'Error de conexion al desactivar el producto.',
            };
        }
    };

    const showBulkDeleteSummary = (summary) => {
        const deletedCount = summary.deleted.length;
        const deactivatedCount = summary.deactivated.length;
        const blockedCount = summary.blocked.length;
        const errorCount = summary.errors.length;

        if (blockedCount === 0 && errorCount === 0 && deactivatedCount === 0) {
            notify('success', deletedCount === 1
                ? 'Producto eliminado correctamente.'
                : `${deletedCount} productos eliminados correctamente.`);
            return;
        }

        const lines = [];
        if (deletedCount > 0) {
            lines.push(`Eliminados: ${deletedCount}`);
        }
        if (deactivatedCount > 0) {
            lines.push(`Desactivados: ${deactivatedCount}`);
        }
        if (blockedCount > 0) {
            lines.push(`Bloqueados: ${blockedCount}`);
        }
        if (errorCount > 0) {
            lines.push(`Errores: ${errorCount}`);
        }

        const blockedLines = summary.blocked.slice(0, 3).map((item) => {
            const relationLabels = Array.isArray(item?.relations)
                ? item.relations
                    .map((relation) => String(relation?.label || '').trim())
                    .filter((label) => label !== '')
                : [];

            return relationLabels.length
                ? `${item.name}: ${relationLabels.join(', ')}`
                : `${item.name}: ${item.message}`;
        });
        const errorLines = summary.errors.slice(0, 2).map((item) => `${item.name}: ${item.message}`);

        let message = lines.join('\n');
        if (blockedLines.length) {
            message += `\n\nBloqueados:\n- ${blockedLines.join('\n- ')}`;
        }
        if (errorLines.length) {
            message += `\n\nErrores:\n- ${errorLines.join('\n- ')}`;
        }

        showMessageModal(
            errorCount > 0 || blockedCount > 0 ? 'warning' : 'success',
            'Resultado de la eliminacion multiple',
            message
        );
    };

    const deleteSelectedProducts = async () => {
        const selectedIds = getSelectedProductIds();
        if (!selectedIds.length) {
            notify('warning', 'Selecciona al menos un producto para eliminar.');
            return;
        }

        const confirmed = await confirmWithKeyword({
            title: 'Eliminar productos seleccionados',
            text: `Esta accion intentara eliminar ${selectedIds.length} producto(s) de forma permanente.\n\nSeleccionados: ${productSelectionPreview(selectedIds)}`,
            keyword: 'CONFIRMAR',
            confirmButtonText: 'Eliminar seleccionados',
        });
        if (!confirmed) {
            return;
        }

        const summary = {
            deleted: [],
            blocked: [],
            deactivated: [],
            errors: [],
        };

        state.bulkDeleteBusy = true;
        syncProductSelectionState();

        try {
            for (const productId of selectedIds) {
                const result = await requestDeleteProduct(productId);
                if (result.status === 'deleted') {
                    summary.deleted.push(result);
                    clearSelectedProducts([productId]);
                    continue;
                }

                if (result.status === 'blocked') {
                    summary.blocked.push(result);
                    continue;
                }

                summary.errors.push(result);
            }

            const blockedActiveIds = summary.blocked
                .filter((item) => item.canDeactivate)
                .map((item) => Number(item.id || 0))
                .filter((id) => id > 0);

            if (blockedActiveIds.length) {
                const deactivate = await confirmAction(
                    'Algunos productos no se pudieron eliminar',
                    `Se eliminaron ${summary.deleted.length} producto(s) y ${summary.blocked.length} quedaron bloqueados por integridad.\n\nBloqueados activos: ${productSelectionPreview(blockedActiveIds)}\n\nSi lo deseas, puedo desactivar ahora los que siguen activos.`
                );

                if (deactivate) {
                    for (const productId of blockedActiveIds) {
                        const result = await requestDeactivateProduct(productId);
                        if (result.status === 'deactivated') {
                            summary.deactivated.push(result);
                            clearSelectedProducts([productId]);
                            continue;
                        }

                        summary.errors.push(result);
                    }
                }
            }
        } finally {
            state.bulkDeleteBusy = false;
            syncProductSelectionState();
        }

        const affectedIds = new Set([
            ...summary.deleted.map((item) => Number(item.id || 0)),
            ...summary.deactivated.map((item) => Number(item.id || 0)),
        ]);
        if (
            affectedIds.size > 0
            && viewModalEl?.classList.contains('show')
            && affectedIds.has(Number(state.currentViewProduct?.id || 0))
        ) {
            viewModal.hide();
        }

        await loadProducts();
        showBulkDeleteSummary(summary);
    };

    const deleteProduct = async (id) => {
        const productId = Number(id || 0);
        if (productId <= 0) {
            return;
        }

        const row = state.rows.get(productId) || state.selectedProducts.get(productId) || null;
        const confirmed = await confirmWithKeyword({
            title: 'Eliminar producto',
            text: `Esta accion intentara eliminar ${String(row?.nombre || 'el producto')} de forma permanente.`,
            keyword: 'CONFIRMAR',
            confirmButtonText: 'Eliminar',
        });
        if (!confirmed) {
            return;
        }

        const result = await requestDeleteProduct(productId);
        if (result.status === 'blocked') {
            const relationDetail = productRelationDetail(result.relations);
            if (!result.canDeactivate) {
                notify('error', `${result.message}${relationDetail}`);
                return;
            }
            const deactivate = await confirmAction(
                'No se puede eliminar',
                `${result.message}${relationDetail}\n\nSi lo deseas, puedes desactivarlo ahora mismo para mantener la integridad de los datos.`
            );
            if (deactivate) {
                await deactivateProduct(productId);
            }
            return;
        }

        if (result.status !== 'deleted') {
            notify('error', result.message);
            return;
        }

        clearSelectedProducts([productId]);
        notify('success', result.message || 'Producto eliminado.');
        await loadProducts();
        if (
            viewModalEl?.classList.contains('show')
            && Number(state.currentViewProduct?.id || 0) === productId
        ) {
            viewModal.hide();
        }
    };

    const deactivateProduct = async (id) => {
        const productId = Number(id || 0);
        if (productId <= 0 || urls.deactivate === '') {
            return;
        }

        const result = await requestDeactivateProduct(productId);
        if (result.status !== 'deactivated') {
            notify('error', result.message || 'No se pudo desactivar el producto.');
            return;
        }

        clearSelectedProducts([productId]);
        notify('success', result.message || 'Producto desactivado.');
        await loadProducts();
        if (viewModalEl?.classList.contains('show')) {
            viewModal.hide();
        }
    };

    const providerWhatsappNumber = (provider) => {
        const digits = String(provider?.proveedor_telefono || '').replace(/\D+/g, '');
        if (digits === '') return '';
        if (digits.startsWith('00')) return digits.slice(2);
        if (digits.startsWith('58')) return digits;
        if (digits.startsWith('0') && digits.length === 11) return `58${digits.slice(1)}`;
        if (digits.length === 10) return `58${digits}`;
        return digits;
    };

    const renderProductProviders = (product, row) => {
        if (!(productView.providersList instanceof HTMLElement)) return;

        const providers = Array.isArray(product?.proveedores) ? product.proveedores : [];
        if (productView.providersCount instanceof HTMLElement) {
            productView.providersCount.textContent = `${providers.length}`;
        }

        if (!providers.length) {
            productView.providersList.innerHTML = '<div class="products-inline-empty mb-0">Sin proveedores asociados.</div>';
            return;
        }

        productView.providersList.innerHTML = providers.map((provider) => {
            const hasPhone = providerWhatsappNumber(provider) !== '';
            const principalChip = provider.es_principal ? '<span class="products-mobile-chip product-provider-chip is-primary">Principal</span>' : '';
            const activeChip = `<span class="products-mobile-chip product-provider-chip ${provider.activo ? 'is-active' : 'is-inactive'}">${provider.activo ? 'Activo' : 'Inactivo'}</span>`;
            const phone = String(provider.proveedor_telefono || '').trim();
            const email = String(provider.proveedor_email || '').trim();
            const cost = `${e(provider.moneda || row?.moneda || 'VES')} ${e(n(provider.costo_referencia || 0, 2))}`;

            return `
                <article class="product-provider-card">
                    <div class="product-provider-card-head">
                        <div>
                            <strong>${e(provider.proveedor_razon_social || 'Proveedor')}</strong>
                            <small>${e(provider.proveedor_rif || 'Sin RIF registrado')}</small>
                        </div>
                        <div class="product-provider-card-chips">
                            ${principalChip}
                            ${activeChip}
                        </div>
                    </div>
                    <div class="product-provider-card-grid">
                        <div>
                            <span>Codigo proveedor</span>
                            <strong>${e(provider.codigo_proveedor || 'No registrado')}</strong>
                        </div>
                        <div>
                            <span>Costo ref.</span>
                            <strong>${cost}</strong>
                        </div>
                        <div>
                            <span>Entrega</span>
                            <strong>${provider.plazo_entrega_dias !== null ? `${e(provider.plazo_entrega_dias)} dias` : 'Sin plazo'}</strong>
                        </div>
                        <div>
                            <span>Telefono</span>
                            <strong>${e(phone || 'Sin telefono')}</strong>
                        </div>
                        <div>
                            <span>Email</span>
                            <strong>${e(email || 'Sin correo')}</strong>
                        </div>
                    </div>
                    ${hasPhone ? `
                        <div class="product-provider-card-actions">
                            <button
                                type="button"
                                class="btn page-btn-primary btn-icon-only js-product-provider-whatsapp"
                                data-provider-id="${e(provider.proveedor_id)}"
                                title="Contactar por WhatsApp"
                                aria-label="Contactar por WhatsApp"
                            >
                                <i class="bi bi-whatsapp" aria-hidden="true"></i>
                            </button>
                        </div>
                    ` : ''}
                </article>
            `;
        }).join('');
    };

    const setWhatsappMode = (mode) => {
        state.whatsappMode = mode === 'custom' ? 'custom' : 'request';
        whatsapp.modes.forEach((button) => {
            if (!(button instanceof HTMLButtonElement)) return;
            button.classList.toggle('is-active', String(button.dataset.mode || '') === state.whatsappMode);
        });
        whatsapp.panes.forEach((pane) => {
            if (!(pane instanceof HTMLElement)) return;
            pane.classList.toggle('d-none', String(pane.dataset.pane || '') !== state.whatsappMode);
        });
    };

    const resetWhatsappComposer = () => {
        state.whatsappProvider = null;
        setWhatsappMode('request');
        if (whatsapp.qty instanceof HTMLInputElement) whatsapp.qty.value = '';
        if (whatsapp.note instanceof HTMLInputElement) whatsapp.note.value = '';
        if (whatsapp.custom instanceof HTMLTextAreaElement) whatsapp.custom.value = '';
        if (whatsapp.providerName instanceof HTMLElement) whatsapp.providerName.textContent = 'Proveedor';
        if (whatsapp.providerMeta instanceof HTMLElement) whatsapp.providerMeta.textContent = 'Sin telefono registrado.';
    };

    const openWhatsappModal = (provider, product) => {
        const whatsappNumber = providerWhatsappNumber(provider);
        if (whatsappNumber === '') {
            notify('warning', 'Este proveedor no tiene telefono valido para WhatsApp.');
            return;
        }

        state.whatsappProvider = {
            ...provider,
            whatsapp_number: whatsappNumber,
        };
        state.currentViewProduct = product || state.currentViewProduct;

        if (whatsapp.providerName instanceof HTMLElement) {
            whatsapp.providerName.textContent = String(provider.proveedor_razon_social || 'Proveedor');
        }
        if (whatsapp.providerMeta instanceof HTMLElement) {
            const metaParts = [
                String(provider.proveedor_telefono || 'Sin telefono'),
                String(provider.proveedor_email || '').trim(),
                String(product?.nombre || 'Producto'),
            ].filter((value) => String(value || '').trim() !== '');
            whatsapp.providerMeta.textContent = metaParts.join(' · ');
        }

        setWhatsappMode('request');
        if (whatsapp.qty instanceof HTMLInputElement) {
            whatsapp.qty.value = '1';
        }
        if (whatsapp.note instanceof HTMLInputElement) {
            whatsapp.note.value = '';
        }
        if (whatsapp.custom instanceof HTMLTextAreaElement) {
            whatsapp.custom.value = '';
        }
        whatsappModal?.show();
    };

    const buildWhatsappRequestMessage = (provider, product, quantity, note) => {
        const unit = String(product?.unidad || 'UND').trim() || 'UND';
        const lines = [
            `Hola *${String(provider?.proveedor_razon_social || 'proveedor').trim()}*,`,
            '',
            '👋 Saludos. Necesitamos gestionar una reposicion de inventario.',
            '',
            `📦 *Producto:* ${String(product?.nombre || '').trim()}`,
            `🏷️ *SKU:* ${String(product?.sku || '').trim() || 'Sin SKU'}`,
            `📊 *Stock disponible actual:* ${String(product?.stock_disponible_label || product?.stock_total_label || '0,00')} ${unit}`,
            `🔢 *Cantidad solicitada:* ${n(quantity, 4)} ${unit}`,
            `💱 *Moneda de calculo:* ${String(product?.moneda || 'VES').trim()}`,
            `💵 *Precio base:* ${String(product?.moneda || 'VES').trim()} ${String(product?.precio_base_label || '0,00')}`,
        ];

        if (String(provider?.codigo_proveedor || '').trim() !== '') {
            lines.push(`🧾 *Codigo proveedor:* ${String(provider.codigo_proveedor).trim()}`);
        }
        if (String(note || '').trim() !== '') {
            lines.push(`📝 *Nota:* ${String(note).trim()}`);
        }

        lines.push('', 'Agradecemos confirmar disponibilidad y tiempo estimado de entrega.', '', 'Gracias.');
        return lines.join('\n');
    };

    const buildWhatsappCustomMessage = (provider, product, customMessage) => [
        `Hola *${String(provider?.proveedor_razon_social || 'proveedor').trim()}*,`,
        '',
        '👋 Te contactamos desde administracion para el siguiente producto:',
        '',
        `📦 *Producto:* ${String(product?.nombre || '').trim()}`,
        `🏷️ *SKU:* ${String(product?.sku || '').trim() || 'Sin SKU'}`,
        '',
        `✍️ *Mensaje:* ${String(customMessage || '').trim()}`,
        '',
        'Quedamos atentos. Gracias.',
    ].join('\n');

    const sendWhatsappMessage = () => {
        const provider = state.whatsappProvider;
        const product = state.currentViewProduct;
        if (!provider || !product) {
            notify('warning', 'No se encontro el proveedor o producto para enviar el mensaje.');
            return;
        }

        let message = '';
        if (state.whatsappMode === 'custom') {
            const customText = String(whatsapp.custom?.value || '').trim();
            if (customText === '') {
                notify('warning', 'Escribe el mensaje que deseas enviar al proveedor.');
                return;
            }
            message = buildWhatsappCustomMessage(provider, product, customText);
        } else {
            const quantity = Number(String(whatsapp.qty?.value || '0').replace(',', '.'));
            if (!Number.isFinite(quantity) || quantity <= 0) {
                notify('warning', 'Indica una cantidad valida para solicitar reposicion.');
                return;
            }
            message = buildWhatsappRequestMessage(provider, product, quantity, String(whatsapp.note?.value || ''));
        }

        window.open(
            `https://wa.me/${encodeURIComponent(String(provider.whatsapp_number || ''))}?text=${encodeURIComponent(message)}`,
            '_blank',
            'noopener,noreferrer'
        );
        whatsappModal?.hide();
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
    const isScannerSearchDevice = () => {
        const viewportWidth = Number(window.innerWidth || document.documentElement?.clientWidth || 0);
        const viewportHeight = Number(window.innerHeight || document.documentElement?.clientHeight || 0);
        const shortSide = Math.min(viewportWidth || 0, viewportHeight || 0);
        const coarsePointer = window.matchMedia('(pointer: coarse)').matches || window.matchMedia('(hover: none)').matches;
        const touchPoints = Number(navigator.maxTouchPoints || navigator.msMaxTouchPoints || 0);
        return (coarsePointer || touchPoints > 0) && shortSide > 0 && shortSide <= 1024;
    };

    const syncSearchScannerAvailability = () => {
        const enabled = isScannerSearchDevice();
        root.classList.toggle('is-search-scanner-enabled', enabled);
        labelModalEl?.classList.toggle('is-search-scanner-enabled', enabled);
        if (ui.searchScanner instanceof HTMLButtonElement) {
            ui.searchScanner.disabled = !enabled;
            ui.searchScanner.setAttribute('aria-hidden', enabled ? 'false' : 'true');
        }
        if (labelPrint.searchScanner instanceof HTMLButtonElement) {
            labelPrint.searchScanner.disabled = !enabled;
            labelPrint.searchScanner.setAttribute('aria-hidden', enabled ? 'false' : 'true');
        }
    };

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
        if (scanner.targetInput instanceof HTMLInputElement) {
            scanner.targetInput.value = scanned;
            scanner.targetInput.dispatchEvent(new Event('input', { bubbles: true }));
            scanner.targetInput.dispatchEvent(new Event('change', { bubbles: true }));
        }
        setScannerStatus(`Codigo detectado: ${scanned}`, 'success');
        notify('success', 'Codigo detectado correctamente.');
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
            // Ignore detect frame errors and keep scanning.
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
            notify('warning', 'Tu navegador no soporta BarcodeDetector. Usa captura por imagen o ingresa el codigo manual.');
            return;
        }

        stopScanner();

        try {
            const preferRearCamera = isScannerSearchDevice();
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
                    loadProducts();
                }, 280);
            });
        }

        if (ui.searchCategory instanceof HTMLSelectElement) {
            ui.searchCategory.addEventListener('change', () => {
                state.categoryFilter = normalizeProductCategoryFilter(ui.searchCategory.value);
                state.page = 1;
                loadProducts();
            });
        }

        if (ui.refresh instanceof HTMLButtonElement) {
            ui.refresh.addEventListener('click', () => {
                loadProducts();
            });
        }

        if (ui.labelFormatQuick instanceof HTMLSelectElement) {
            ui.labelFormatQuick.addEventListener('change', () => {
                const nextTemplate = updateSelectedLabelTemplate(ui.labelFormatQuick.value);
                syncLabelPrintSummary();
                void refreshLabelPrintingStatus({ silent: true, templateKey: nextTemplate });
            });
        }

        if (ui.labelsOpen instanceof HTMLButtonElement) {
            ui.labelsOpen.addEventListener('click', () => {
                openLabelModal();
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

        if (ui.selectPage instanceof HTMLButtonElement) {
            ui.selectPage.addEventListener('click', () => {
                selectVisibleProducts();
            });
        }

        if (ui.clearSelection instanceof HTMLButtonElement) {
            ui.clearSelection.addEventListener('click', () => {
                clearSelectedProducts();
            });
        }

        if (ui.deleteSelected instanceof HTMLButtonElement) {
            ui.deleteSelected.addEventListener('click', () => {
                deleteSelectedProducts();
            });
        }

        if (ui.create instanceof HTMLButtonElement) {
            ui.create.addEventListener('click', () => {
                openCreateModal();
            });
        }

        if (ui.pageCheck instanceof HTMLInputElement) {
            ui.pageCheck.addEventListener('change', () => {
                const visibleIds = Array.from(state.rows.keys())
                    .map((id) => Number(id || 0))
                    .filter((id) => id > 0);

                if (ui.pageCheck.checked) {
                    selectVisibleProducts();
                    return;
                }

                clearSelectedProducts(visibleIds);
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
                loadProducts();
            });
        }

        root.addEventListener('click', (event) => {
            const target = event.target instanceof Element ? event.target : null;
            if (!target) return;

            if (!target.closest('button, a, input, select, textarea, label, summary, [data-page]')) {
                const selectable = target.closest('.js-product-selectable');
                if (selectable instanceof HTMLElement && root.contains(selectable)) {
                    const id = Number(selectable.dataset.id || 0);
                    toggleProductSelection(id);
                    return;
                }
            }

            const viewBtn = target.closest('.js-product-view');
            if (viewBtn instanceof HTMLElement) {
                const id = Number(viewBtn.dataset.id || 0);
                openViewModal(id);
                return;
            }

            const editBtn = target.closest('.js-product-edit');
            if (editBtn instanceof HTMLElement) {
                const id = Number(editBtn.dataset.id || 0);
                openEditModal(id);
                return;
            }

            const printBtn = target.closest('.js-product-label-direct');
            if (printBtn instanceof HTMLElement) {
                const id = Number(printBtn.dataset.id || 0);
                printSingleLabel(id);
                return;
            }

            const deleteBtn = target.closest('.js-product-delete');
            if (deleteBtn instanceof HTMLElement) {
                const id = Number(deleteBtn.dataset.id || 0);
                deleteProduct(id);
            }
        });

        root.addEventListener('change', (event) => {
            const target = event.target instanceof Element ? event.target : null;
            if (!(target instanceof HTMLInputElement) || !target.classList.contains('js-product-check')) {
                return;
            }

            const id = Number(target.dataset.id || 0);
            toggleProductSelection(id, target.checked);
        });

        if (viewModalEl instanceof HTMLElement) {
            viewModalEl.addEventListener('click', (event) => {
                const button = event.target instanceof Element
                    ? event.target.closest('.js-product-provider-whatsapp')
                    : null;
                if (!(button instanceof HTMLElement)) return;

                const providerId = Number(button.dataset.providerId || 0);
                const product = state.currentViewProduct;
                const providers = Array.isArray(product?.proveedores) ? product.proveedores : [];
                const provider = providers.find((item) => Number(item?.proveedor_id || 0) === providerId) || null;
                if (!provider) return;
                openWhatsappModal(provider, product);
            });
        }

        if (form.form instanceof HTMLFormElement) {
            form.form.addEventListener('submit', (event) => {
                event.preventDefault();
                submitForm();
            });
        }

        if (form.tipo instanceof HTMLSelectElement) {
            form.tipo.addEventListener('change', toggleComponentesArea);
        }

        if (form.modo instanceof HTMLSelectElement) {
            form.modo.addEventListener('change', toggleComponentesArea);
        }

        if (form.impuesto instanceof HTMLSelectElement) {
            form.impuesto.addEventListener('change', recalculatePricing);
        }

        if (form.moneda instanceof HTMLSelectElement) {
            form.moneda.addEventListener('change', recalculatePricing);
        }

        if (form.unidad instanceof HTMLSelectElement) {
            form.unidad.addEventListener('change', () => {
                syncProductStockInputs(form.unidad.value, {
                    min: form.stockMin?.value || 0,
                    max: form.stockMax?.value || null,
                });
            });
        }

        if (form.costoBase instanceof HTMLInputElement) {
            form.costoBase.addEventListener('input', recalculatePricing);
            form.costoBase.addEventListener('change', recalculatePricing);
        }

        if (form.margenGanancia instanceof HTMLInputElement) {
            form.margenGanancia.addEventListener('input', recalculatePricing);
            form.margenGanancia.addEventListener('change', recalculatePricing);
        }

        if (form.redondear instanceof HTMLInputElement) {
            form.redondear.addEventListener('change', recalculatePricing);
        }

        if (form.redondeoPrecision instanceof HTMLSelectElement) {
            form.redondeoPrecision.addEventListener('change', recalculatePricing);
        }

        if (form.preciosSearch instanceof HTMLInputElement) {
            form.preciosSearch.addEventListener('input', () => {
                applyPriceFilter();
            });
        }

        if (form.addComponente instanceof HTMLButtonElement) {
            form.addComponente.addEventListener('click', () => {
                addComponenteRow();
            });
        }

        if (form.addProveedor instanceof HTMLButtonElement) {
            form.addProveedor.addEventListener('click', () => {
                addProveedorRow({
                    moneda: String(state.options.monedas?.[0]?.codigo || 'VES'),
                    es_principal: false,
                    activo: true,
                });
            });
        }

        if (form.componentesRows instanceof HTMLElement) {
            form.componentesRows.addEventListener('click', (event) => {
                const button = event.target instanceof Element ? event.target.closest('.js-producto-remove-componente') : null;
                if (!(button instanceof HTMLElement)) return;
                const row = button.closest('.product-component-row');
                if (row instanceof HTMLElement) {
                    row.remove();
                }
            });

            form.componentesRows.addEventListener('change', (event) => {
                const select = event.target instanceof Element ? event.target.closest('.js-producto-comp-id') : null;
                if (!(select instanceof HTMLSelectElement)) return;
                const row = select.closest('.product-component-row');
                if (!(row instanceof HTMLElement)) return;
                const component = state.options.componentes.find((item) => Number(item.id) === Number(select.value || 0)) || null;
                syncComponentRowQuantityInput(row, component);
            });
        }

        if (form.proveedoresRows instanceof HTMLElement) {
            form.proveedoresRows.addEventListener('click', (event) => {
                const button = event.target instanceof Element ? event.target.closest('.js-producto-remove-proveedor') : null;
                if (!(button instanceof HTMLElement)) return;
                const row = button.closest('.product-provider-row');
                if (row instanceof HTMLElement) {
                    row.remove();
                }
            });

            form.proveedoresRows.addEventListener('change', (event) => {
                const target = event.target instanceof HTMLElement ? event.target : null;
                if (!(target instanceof HTMLInputElement) || !target.classList.contains('js-producto-prov-principal')) {
                    return;
                }
                if (!target.checked) {
                    return;
                }

                form.proveedoresRows.querySelectorAll('.js-producto-prov-principal').forEach((node) => {
                    if (node instanceof HTMLInputElement && node !== target) {
                        node.checked = false;
                    }
                });
            });
        }

        if (form.imagen instanceof HTMLInputElement) {
            form.imagen.addEventListener('change', () => {
                clearImageObjectUrl();
                if (form.imagenDefault instanceof HTMLInputElement) {
                    form.imagenDefault.checked = false;
                }

                const file = form.imagen?.files?.[0];
                if (!file) {
                    setImagePreview(state.currentImageUrl || defaultImageUrl);
                    return;
                }
                state.imageObjectUrl = URL.createObjectURL(file);
                setImagePreview(state.imageObjectUrl);
            });
        }

        if (form.imagenDefault instanceof HTMLInputElement) {
            form.imagenDefault.addEventListener('change', () => {
                if (!(form.imagenDefault instanceof HTMLInputElement)) return;
                if (form.imagenDefault.checked) {
                    if (form.imagen instanceof HTMLInputElement) {
                        form.imagen.value = '';
                    }
                    clearImageObjectUrl();
                    setImagePreview(defaultImageUrl);
                    return;
                }
                const file = form.imagen?.files?.[0];
                if (file) {
                    clearImageObjectUrl();
                    state.imageObjectUrl = URL.createObjectURL(file);
                    setImagePreview(state.imageObjectUrl);
                    return;
                }
                setImagePreview(state.currentImageUrl || defaultImageUrl);
            });
        }

        if (form.openScanner instanceof HTMLButtonElement) {
            form.openScanner.addEventListener('click', () => {
                if (!scannerModal) return;
                scanner.targetInput = form.sku instanceof HTMLInputElement ? form.sku : null;
                scannerModal.show();
            });
        }

        if (ui.searchScanner instanceof HTMLButtonElement) {
            ui.searchScanner.addEventListener('click', () => {
                if (!scannerModal) return;
                scanner.targetInput = ui.search instanceof HTMLInputElement ? ui.search : null;
                scannerModal.show();
            });
        }

        if (labelPrint.searchScanner instanceof HTMLButtonElement) {
            labelPrint.searchScanner.addEventListener('click', () => {
                if (!scannerModal || labelPrint.searchScanner.disabled) return;
                scanner.targetInput = labelPrint.search instanceof HTMLInputElement ? labelPrint.search : null;
                scannerModal.show();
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

        if (labelPrint.search instanceof HTMLInputElement) {
            labelPrint.search.addEventListener('input', () => {
                if (state.labelPrinting.searchTimeout) {
                    window.clearTimeout(state.labelPrinting.searchTimeout);
                }
                state.labelPrinting.searchTimeout = window.setTimeout(() => {
                    state.labelPrinting.search = String(labelPrint.search?.value || '').trim();
                    state.labelPrinting.page = 1;
                    loadLabelProducts();
                }, 260);
            });
        }

        if (labelPrint.searchCategory instanceof HTMLSelectElement) {
            labelPrint.searchCategory.addEventListener('change', () => {
                state.labelPrinting.categoryFilter = normalizeProductCategoryFilter(labelPrint.searchCategory.value);
                state.labelPrinting.page = 1;
                loadLabelProducts();
            });
        }

        if (labelPrint.refresh instanceof HTMLButtonElement) {
            labelPrint.refresh.addEventListener('click', () => {
                loadLabelProducts();
            });
        }

        if (labelPrint.formatSelect instanceof HTMLSelectElement) {
            labelPrint.formatSelect.addEventListener('change', () => {
                const nextTemplate = updateSelectedLabelTemplate(labelPrint.formatSelect.value);
                syncLabelPrintSummary();
                void refreshLabelPrintingStatus({ silent: true, templateKey: nextTemplate });
            });
        }

        if (labelPrint.fullscreen instanceof HTMLButtonElement) {
            labelPrint.fullscreen.addEventListener('click', () => {
                const nextState = !state.fullscreen;
                if (requestParentFullscreenState(nextState)) {
                    setFullscreenState(nextState, { applyLocal: false });
                    return;
                }
                setFullscreenState(nextState, { applyLocal: true });
            });
        }

        if (labelPrint.selectPage instanceof HTMLButtonElement) {
            labelPrint.selectPage.addEventListener('click', () => {
                selectVisibleLabelProducts();
            });
        }

        if (labelPrint.selectAll instanceof HTMLButtonElement) {
            labelPrint.selectAll.addEventListener('click', () => {
                selectAllLabelProducts();
            });
        }

        if (labelPrint.clear instanceof HTMLButtonElement) {
            labelPrint.clear.addEventListener('click', () => {
                state.labelPrinting.selected.clear();
                syncLabelPrintRowStates();
                syncLabelPrintSummary();
            });
        }

        if (labelPrint.pageCheck instanceof HTMLInputElement) {
            labelPrint.pageCheck.addEventListener('change', () => {
                if (labelPrint.pageCheck.checked) {
                    selectVisibleLabelProducts();
                    return;
                }

                state.labelPrinting.rows.forEach((row) => {
                    state.labelPrinting.selected.delete(Number(row?.id || 0));
                });
                syncLabelPrintRowStates();
                syncLabelPrintSummary();
            });
        }

        if (labelPrint.pagination instanceof HTMLElement) {
            labelPrint.pagination.addEventListener('click', (event) => {
                const button = event.target instanceof Element ? event.target.closest('[data-label-page]') : null;
                if (!(button instanceof HTMLElement)) return;
                const page = Number(button.dataset.labelPage || 0);
                if (!Number.isInteger(page) || page <= 0 || page === state.labelPrinting.page) {
                    return;
                }
                state.labelPrinting.page = page;
                loadLabelProducts();
            });
        }

        if (labelModalEl instanceof HTMLElement) {
            const stopLabelQtyInteraction = (event) => {
                const target = event.target instanceof HTMLElement ? event.target.closest('.js-product-label-qty') : null;
                if (!(target instanceof HTMLInputElement)) {
                    return;
                }

                event.stopPropagation();
                if (target.disabled) {
                    event.preventDefault();
                    activateLabelQuantityEditing(target);
                }
            };

            labelModalEl.addEventListener('pointerdown', stopLabelQtyInteraction);
            labelModalEl.addEventListener('touchstart', stopLabelQtyInteraction, { passive: false });
            labelModalEl.addEventListener('focusin', (event) => {
                const target = event.target instanceof HTMLElement ? event.target.closest('.js-product-label-qty') : null;
                if (!(target instanceof HTMLInputElement)) {
                    return;
                }

                if (target.disabled) {
                    activateLabelQuantityEditing(target);
                }
            });

            labelModalEl.addEventListener('change', (event) => {
                const target = event.target instanceof HTMLElement ? event.target : null;
                if (!target) return;

                if (target.classList.contains('js-product-label-check') && target instanceof HTMLInputElement) {
                    const id = Number(target.dataset.id || 0);
                    if (id <= 0) return;
                    toggleLabelProductSelection(id, target.checked);
                    return;
                }

                if (target.classList.contains('js-product-label-qty') && target instanceof HTMLInputElement) {
                    const id = Number(target.dataset.id || 0);
                    if (id <= 0 || !state.labelPrinting.selected.has(id)) return;
                    state.labelPrinting.selected.set(id, sanitizeLabelQuantity(target.value, state.labelPrinting.selected.get(id) || 1));
                    syncLabelPrintRowStates();
                    syncLabelPrintSummary();
                }
            });
            labelModalEl.addEventListener('input', (event) => {
                const target = event.target instanceof HTMLElement ? event.target : null;
                if (!(target instanceof HTMLInputElement) || !target.classList.contains('js-product-label-qty')) {
                    return;
                }

                event.stopPropagation();
                const id = Number(target.dataset.id || 0);
                if (id <= 0 || !state.labelPrinting.selected.has(id)) {
                    return;
                }

                state.labelPrinting.selected.set(id, sanitizeLabelQuantity(target.value, state.labelPrinting.selected.get(id) || 1));
                syncLabelPrintSummary();
            });

            labelModalEl.addEventListener('click', (event) => {
                const target = event.target instanceof HTMLElement ? event.target : null;
                if (!target) return;
                if (target.closest('button, a, input, select, textarea, label, summary, [data-label-page], .modal-header, .modal-footer')) {
                    return;
                }

                const selectable = target.closest('.js-product-label-selectable');
                if (!(selectable instanceof HTMLElement) || !labelModalEl.contains(selectable)) {
                    return;
                }

                const id = Number(selectable.dataset.id || 0);
                if (id <= 0) {
                    return;
                }

                toggleLabelProductSelection(id);
            });

            labelModalEl.addEventListener('hidden.bs.modal', () => {
                resetLabelPrintingState();
                updateLabelStatusMessage(
                    String(state.labelPrinting.status?.message || 'Selecciona productos para imprimir etiquetas.'),
                    canUseLabelPrinting(state.labelPrinting.status) ? 'success' : 'error'
                );
            });
        }

        if (labelPreviewModalEl instanceof HTMLElement) {
            labelPreviewModalEl.addEventListener('hidden.bs.modal', () => {
                resetLabelPreviewFrame();
            });
        }

        if (labelPrint.print instanceof HTMLButtonElement) {
            labelPrint.print.addEventListener('click', () => {
                printSelectedLabelProducts();
            });
        }

        if (labelPreview.print instanceof HTMLButtonElement) {
            labelPreview.print.addEventListener('click', async () => {
                try {
                    labelPreview.print.disabled = true;
                    setLabelPreviewStatus('Enviando vista previa al dialogo de impresion...');
                    await printEmbeddedLabelPreview();
                    setLabelPreviewStatus('Vista previa A4 lista para imprimir.');
                } catch (error) {
                    setLabelPreviewStatus('No se pudo imprimir la vista previa.');
                    notify('error', error instanceof Error ? error.message : 'No se pudo imprimir la vista previa A4.');
                } finally {
                    syncLabelPreviewControls();
                }
            });
        }

        if (labelPreview.download instanceof HTMLButtonElement) {
            labelPreview.download.addEventListener('click', async () => {
                try {
                    labelPreview.download.disabled = true;
                    setLabelPreviewStatus('Preparando descarga PDF...');
                    await downloadEmbeddedLabelPreviewPdf();
                    setLabelPreviewStatus('Vista previa A4 lista para imprimir.');
                    notify('success', 'PDF de etiquetas descargado correctamente.');
                } catch (error) {
                    setLabelPreviewStatus('No se pudo descargar el PDF.');
                    notify('error', error instanceof Error ? error.message : 'No se pudo descargar el PDF de etiquetas.');
                } finally {
                    syncLabelPreviewControls();
                }
            });
        }

        if (modalEl) {
            modalEl.addEventListener('hidden.bs.modal', () => {
                clearErrors();
                clearImageObjectUrl();
            });
        }

        whatsapp.modes.forEach((button) => {
            if (!(button instanceof HTMLButtonElement)) return;
            button.addEventListener('click', () => {
                setWhatsappMode(String(button.dataset.mode || 'request'));
            });
        });

        if (whatsapp.send instanceof HTMLButtonElement) {
            whatsapp.send.addEventListener('click', () => {
                sendWhatsappMessage();
            });
        }

        if (whatsappModalEl instanceof HTMLElement) {
            whatsappModalEl.addEventListener('hidden.bs.modal', () => {
                resetWhatsappComposer();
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
        if (!modalEl) return;
        modalEl.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((node) => {
            new bootstrap.Tooltip(node);
        });
    };

    initTooltips();
    syncFullscreenButton();
    syncLabelFullscreenButton();
    syncSearchScannerAvailability();
    syncProductSelectionState();
    bindEvents();
    loadOptions(0).catch(() => {});
    refreshLabelPrintingStatus({ silent: true });
    loadProducts();
};

initProductosModule(document);
document.addEventListener('inventario:tab-mounted', (event) => {
    initProductosModule(event?.detail?.container || document);
});

