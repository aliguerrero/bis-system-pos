import { playScannerSound } from './scanner-sound';

const initInventarioEtiquetasModule = (scope = document) => {
    const root = scope.querySelector('#inventario-etiquetas-app');
    if (!(root instanceof HTMLElement) || root.dataset.moduleReady === '1') {
        return;
    }
    root.dataset.moduleReady = '1';
    const frameShellFullscreenMessageType = 'bis:frame-shell-fullscreen';
    const frameShellFullscreenStateType = 'bis:frame-shell-fullscreen-state';
    const localFullscreenClass = 'inventario-etiquetas-local-fullscreen-open';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const currentTab = String(root.dataset.currentTab || '').trim().toLowerCase();
    const urls = {
        config: String(root.dataset.configUrl || ''),
        save: String(root.dataset.saveUrl || ''),
        preview: String(root.dataset.previewUrl || ''),
        products: String(root.dataset.productsUrl || ''),
        print: String(root.dataset.printUrl || ''),
        pdf: String(root.dataset.pdfUrl || ''),
    };
    const defaultDesignerHint = root.querySelector('.js-label-designer-hint')?.textContent || '';

    const ui = {
        form: root.querySelector('.js-label-config-form'),
        inputs: Array.from(root.querySelectorAll('.js-label-input')),
        saveBtn: root.querySelector('.js-label-config-save'),
        refreshBtn: root.querySelector('.js-label-config-refresh'),
        fullscreenBtn: root.querySelector('.js-label-fullscreen'),
        testPrintBtn: root.querySelector('.js-label-test-print'),
        previewStatus: root.querySelector('.js-label-preview-status'),
        previewWrap: root.querySelector('.js-label-preview'),
        summaryFormat: root.querySelector('.js-label-summary-format'),
        summarySize: root.querySelector('.js-label-summary-size'),
        summaryFields: root.querySelector('.js-label-summary-fields'),
        summaryCode: root.querySelector('.js-label-summary-code'),
        templateButtons: Array.from(root.querySelectorAll('.js-label-template-button')),
        templateInputs: Array.from(root.querySelectorAll('.js-label-template-input')),
        layoutInputs: Array.from(root.querySelectorAll('.js-label-layout-input')),
        contentToggles: Array.from(root.querySelectorAll('.js-label-content-toggle')),
        contentInputs: Array.from(root.querySelectorAll('.js-label-content-input')),
        layerList: root.querySelector('.js-label-layer-list'),
        layerUp: root.querySelector('.js-label-layer-up'),
        layerDown: root.querySelector('.js-label-layer-down'),
        mobileGuard: root.querySelector('.js-label-designer-mobile-guard'),
        canvasShell: root.querySelector('.js-label-designer-shell'),
        canvasViewport: root.querySelector('.js-label-designer-viewport'),
        canvasStage: root.querySelector('.js-label-designer-stage'),
        canvasSurface: root.querySelector('.js-label-designer-canvas'),
        zoomOut: root.querySelector('.js-label-zoom-out'),
        zoomIn: root.querySelector('.js-label-zoom-in'),
        zoomFit: root.querySelector('.js-label-zoom-fit'),
        zoomReset: root.querySelector('.js-label-zoom-reset'),
        zoomValue: root.querySelector('.js-label-zoom-value'),
        multiselectToggle: root.querySelector('.js-label-multiselect-toggle'),
        snapToggle: root.querySelector('.js-label-snap-toggle'),
        centerCanvas: root.querySelector('.js-label-center-canvas'),
        selectedTitle: root.querySelector('.js-label-selected-title'),
        selectedSubtitle: root.querySelector('.js-label-selected-subtitle'),
        elementInputs: Array.from(root.querySelectorAll('.js-label-element-input')),
        elementChecks: Array.from(root.querySelectorAll('.js-label-element-check')),
        designerHint: root.querySelector('.js-label-designer-hint'),
        thermalOrientation: root.querySelector('[name="thermal_orientation"]'),
        priceSizeInput: root.querySelector('.js-label-price-input'),
        priceSizeLabel: root.querySelector('.js-label-price-label'),

        search: root.querySelector('.js-label-products-search'),
        searchScanner: root.querySelector('.js-label-search-scanner'),
        productsRefresh: root.querySelector('.js-label-products-refresh'),
        formatSelect: root.querySelector('.js-label-products-format'),
        selectedCount: root.querySelector('.js-label-selected-count'),
        productsTotal: root.querySelector('.js-label-products-total'),
        productsSelected: root.querySelector('.js-label-products-selected'),
        productsLabelsTotal: root.querySelector('.js-label-products-qty'),
        productsFormatSummary: root.querySelector('.js-label-products-format-summary'),
        tbody: root.querySelector('.js-label-products-tbody'),
        mobile: root.querySelector('.js-label-products-mobile'),
        pagination: root.querySelector('.js-label-products-pagination'),
        printA4: root.querySelector('.js-label-print-a4'),
        printThermal: root.querySelector('.js-label-print-thermal'),
        downloadPdf: root.querySelector('.js-label-download-pdf'),
    };
    const scannerModalEl = document.getElementById('etiquetasScannerModal');
    const scannerModal = scannerModalEl ? new bootstrap.Modal(scannerModalEl) : null;
    const scanner = {
        video: scannerModalEl?.querySelector('.js-label-scanner-video'),
        wrap: scannerModalEl?.querySelector('.product-scanner-video-wrap'),
        status: scannerModalEl?.querySelector('.js-label-scanner-status'),
        camera: scannerModalEl?.querySelector('.js-label-scanner-camera'),
        start: scannerModalEl?.querySelector('.js-label-scanner-start'),
        stop: scannerModalEl?.querySelector('.js-label-scanner-stop'),
        file: scannerModalEl?.querySelector('.js-label-scanner-file'),
        active: false,
        stream: null,
        detector: null,
        timer: null,
    };

    const state = {
        config: null,
        previewDebounce: null,
        productSearchDebounce: null,
        productsPage: 1,
        productsSearch: '',
        productsMeta: {},
        selected: new Map(),
        lastProducts: [],
        fullscreen: false,
        previewProduct: null,
        previewLabel: null,
        designerSelectedElementId: null,
        designerSelectedElementIds: [],
        designerZoom: 1,
        designerMultiSelect: false,
        designerSnap: true,
        designerDrag: null,
        designerSuppressPointerTouchUntil: 0,
        designerPreviewAbortController: null,
        designerPreviewInFlight: false,
        designerPreviewQueued: false,
        designerPreviewForce: false,
        designerPreviewLastAppliedSignature: '',
        designerConfigRevision: 0,
        designerMobileBlocked: false,
        designerLayerDrag: null,
    };
    const isEmbedded = String(root.dataset.isEmbed || '0') === '1' && window.parent !== window;

    const alerts = () => window.BISAlerts || null;
    const toast = (type, message) => {
        const api = alerts();
        if (api?.toast && message) {
            api.toast(type, message);
        }
    };

    const syncFullscreenButton = () => {
        if (!(ui.fullscreenBtn instanceof HTMLButtonElement)) return;

        const icon = ui.fullscreenBtn.querySelector('i');
        ui.fullscreenBtn.classList.toggle('is-active', state.fullscreen);
        ui.fullscreenBtn.setAttribute('aria-pressed', state.fullscreen ? 'true' : 'false');
        ui.fullscreenBtn.setAttribute('title', state.fullscreen ? 'Salir de pantalla completa' : 'Pantalla completa');
        ui.fullscreenBtn.setAttribute('aria-label', state.fullscreen ? 'Salir de pantalla completa' : 'Pantalla completa');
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
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const numberClamp = (value, min, max, fallback = min) => {
        const numeric = Number(value);
        const safeValue = Number.isFinite(numeric) ? numeric : Number(fallback);
        const lower = Number.isFinite(Number(min)) ? Number(min) : safeValue;
        const upper = Number.isFinite(Number(max)) ? Number(max) : safeValue;
        const boundedMin = Math.min(lower, upper);
        const boundedMax = Math.max(lower, upper);

        return Math.min(boundedMax, Math.max(boundedMin, safeValue));
    };

    const fetchJson = async (url, options = {}) => {
        const method = String(options.method || 'GET').toUpperCase();
        const headers = {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...options.headers,
        };
        if (method !== 'GET' && method !== 'HEAD') {
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-TOKEN'] = csrfToken;
        }

        const response = await fetch(url, {
            method,
            headers,
            body: options.payload ? JSON.stringify(options.payload) : undefined,
            signal: options.signal,
        });

        const payload = await response.json().catch(() => null);
        if (!response.ok) {
            const error = new Error(String(payload?.message || `HTTP ${response.status}`));
            error.status = response.status;
            error.payload = payload;
            throw error;
        }

        return payload || {};
    };

    const defaultConfig = () => ({
        formato: 'a4',
        layout: {
            label_width_mm: 50,
            label_height_mm: 30,
            margin_top_mm: 8,
            margin_right_mm: 8,
            margin_bottom_mm: 8,
            margin_left_mm: 8,
            gap_h_mm: 3,
            gap_v_mm: 3,
            columns: 4,
            thermal_orientation: 'horizontal',
            align: 'left',
            font_family: 'Arial',
            font_size_pt: 10,
            title_size_pt: 11,
            price_size_pt: 12,
            logo_width_mm: 14,
            code_size_px: 120,
        },
        contenido: {
            mostrar_logo: true,
            mostrar_empresa: true,
            mostrar_producto: true,
            mostrar_sku: true,
            mostrar_precio: true,
            mostrar_moneda: true,
            precio_modo: 'moneda_registrada',
            mostrar_codigo: true,
            codigo_tipo: 'qr',
            texto_adicional: '',
        },
    });

    const normalizeConfig = (config) => {
        const base = defaultConfig();
        const incoming = config && typeof config === 'object' ? config : {};

        return {
            ...base,
            ...incoming,
            layout: {
                ...base.layout,
                ...(incoming.layout && typeof incoming.layout === 'object' ? incoming.layout : {}),
            },
            contenido: {
                ...base.contenido,
                ...(incoming.contenido && typeof incoming.contenido === 'object' ? incoming.contenido : {}),
            },
        };
    };

    const formatLabels = {
        a4: 'A4',
        thermal_58: 'Termica 58 mm',
        thermal_80: 'Termica 80 mm',
    };

    const thermalOrientationLabels = {
        horizontal: 'Horizontal',
        vertical: 'Vertical',
    };

    const codeTypeLabels = {
        qr: 'QR',
        barcode: 'Barcode',
    };

    const isThermalFormat = (format) => ['thermal_58', 'thermal_80'].includes(String(format || '').trim().toLowerCase());

    const buildFormatSummaryLabel = (format, config = state.config) => {
        const normalizedFormat = String(format || 'a4').trim().toLowerCase();
        const formatLabel = formatLabels[normalizedFormat] || 'A4';
        if (!isThermalFormat(normalizedFormat)) {
            return formatLabel;
        }

        const orientation = String(config?.layout?.thermal_orientation || 'horizontal').trim().toLowerCase();
        return `${formatLabel} · ${thermalOrientationLabels[orientation] || thermalOrientationLabels.horizontal}`;
    };

    const resolvePriceSizeMax = (config) => {
        const safe = normalizeConfig(config);
        if (!isThermalFormat(safe.formato)) {
            return 42;
        }

        const orientation = String(safe.layout?.thermal_orientation || 'horizontal').trim().toLowerCase();
        if (safe.formato === 'thermal_80') {
            return orientation === 'vertical' ? 36 : 72;
        }

        return orientation === 'vertical' ? 28 : 58;
    };

    const resolveThermalPreset = (format, orientation) => {
        const normalizedFormat = String(format || 'thermal_58').trim().toLowerCase();
        const normalizedOrientation = String(orientation || 'horizontal').trim().toLowerCase() === 'vertical'
            ? 'vertical'
            : 'horizontal';

        const presets = {
            thermal_58: {
                horizontal: {
                    label_width_mm: 60,
                    label_height_mm: 51.5,
                    margin_top_mm: 0.4,
                    margin_right_mm: 0.4,
                    margin_bottom_mm: 0.4,
                    margin_left_mm: 0.4,
                    gap_h_mm: 0,
                    gap_v_mm: 0,
                    columns: 1,
                    align: 'center',
                    font_size_pt: 9,
                    title_size_pt: 11,
                    price_size_pt: 38,
                    logo_width_mm: 18,
                    code_size_px: 132,
                },
                vertical: {
                    label_width_mm: 52.5,
                    label_height_mm: 44.5,
                    margin_top_mm: 0.4,
                    margin_right_mm: 0.4,
                    margin_bottom_mm: 0.4,
                    margin_left_mm: 0.4,
                    gap_h_mm: 0,
                    gap_v_mm: 0,
                    columns: 1,
                    align: 'center',
                    font_size_pt: 8,
                    title_size_pt: 10,
                    price_size_pt: 18,
                    logo_width_mm: 12,
                    code_size_px: 106,
                },
            },
            thermal_80: {
                horizontal: {
                    label_width_mm: 78,
                    label_height_mm: 72,
                    margin_top_mm: 0.4,
                    margin_right_mm: 0.4,
                    margin_bottom_mm: 0.4,
                    margin_left_mm: 0.4,
                    gap_h_mm: 0,
                    gap_v_mm: 0,
                    columns: 1,
                    align: 'center',
                    font_size_pt: 10,
                    title_size_pt: 13,
                    price_size_pt: 48,
                    logo_width_mm: 24,
                    code_size_px: 156,
                },
                vertical: {
                    label_width_mm: 74,
                    label_height_mm: 56.5,
                    margin_top_mm: 0.4,
                    margin_right_mm: 0.4,
                    margin_bottom_mm: 0.4,
                    margin_left_mm: 0.4,
                    gap_h_mm: 0,
                    gap_v_mm: 0,
                    columns: 1,
                    align: 'center',
                    font_size_pt: 9,
                    title_size_pt: 12,
                    price_size_pt: 24,
                    logo_width_mm: 16,
                    code_size_px: 124,
                },
            },
        };

        return presets[normalizedFormat]?.[normalizedOrientation] || presets.thermal_58.horizontal;
    };

    const updateFormLayoutState = (config) => {
        const safe = normalizeConfig(config);
        const thermal = isThermalFormat(safe.formato);
        const orientation = String(safe.layout?.thermal_orientation || 'horizontal').trim().toLowerCase();
        const dynamicPriceMax = resolvePriceSizeMax(safe);
        root.classList.toggle('is-thermal-format', thermal);
        root.classList.toggle('is-thermal-vertical', thermal && orientation === 'vertical');

        if (ui.thermalOrientation instanceof HTMLSelectElement) {
            ui.thermalOrientation.disabled = !thermal;
        }

        if (ui.priceSizeInput instanceof HTMLInputElement) {
            ui.priceSizeInput.max = String(dynamicPriceMax);
            const currentPriceSize = Number(ui.priceSizeInput.value || safe.layout?.price_size_pt || 0);
            if (currentPriceSize > dynamicPriceMax) {
                ui.priceSizeInput.value = String(dynamicPriceMax);
            }
        }

        if (ui.priceSizeLabel instanceof HTMLElement) {
            ui.priceSizeLabel.textContent = thermal
                ? `Precio (pt - max ${dynamicPriceMax})`
                : 'Precio (pt)';
        }

        const columnsField = ui.form?.querySelector('[name="columns"]');
        if (columnsField instanceof HTMLInputElement) {
            columnsField.disabled = thermal;
        }
    };

    const syncDesignerSummary = (config) => {
        if (currentTab !== 'designer') {
            return;
        }

        const safe = normalizeConfig(config);
        const enabledFields = [
            safe.contenido?.mostrar_logo,
            safe.contenido?.mostrar_empresa,
            safe.contenido?.mostrar_producto,
            safe.contenido?.mostrar_sku,
            safe.contenido?.mostrar_precio,
            safe.contenido?.mostrar_moneda,
            safe.contenido?.mostrar_codigo,
            String(safe.contenido?.texto_adicional || '').trim() !== '',
        ].filter(Boolean).length;

        if (ui.summaryFormat instanceof HTMLElement) {
            ui.summaryFormat.textContent = buildFormatSummaryLabel(safe.formato, safe);
        }
        if (ui.summarySize instanceof HTMLElement) {
            ui.summarySize.textContent = `${Number(safe.layout?.label_width_mm || 0)} x ${Number(safe.layout?.label_height_mm || 0)} mm`;
        }
        if (ui.summaryFields instanceof HTMLElement) {
            ui.summaryFields.textContent = `${enabledFields}`;
        }
        if (ui.summaryCode instanceof HTMLElement) {
            ui.summaryCode.textContent = safe.contenido?.mostrar_codigo
                ? (codeTypeLabels[safe.contenido?.codigo_tipo] || String(safe.contenido?.codigo_tipo || 'QR'))
                : 'Oculto';
        }
    };

    const readConfigFromForm = () => {
        const config = defaultConfig();
        if (!(ui.form instanceof HTMLFormElement)) {
            return normalizeConfig(state.config || config);
        }

        const value = (name) => ui.form.querySelector(`[name="${name}"]`);
        const asNumber = (name, fallback) => {
            const field = value(name);
            const raw = Number(field?.value ?? fallback);
            return Number.isFinite(raw) ? raw : fallback;
        };
        const asBoolean = (name, fallback) => {
            const field = value(name);
            return field instanceof HTMLInputElement ? field.checked : fallback;
        };
        const asString = (name, fallback = '') => {
            const field = value(name);
            return String(field?.value ?? fallback).trim();
        };

        config.formato = asString('formato', config.formato) || config.formato;
        config.layout = {
            label_width_mm: asNumber('label_width_mm', config.layout.label_width_mm),
            label_height_mm: asNumber('label_height_mm', config.layout.label_height_mm),
            margin_top_mm: asNumber('margin_top_mm', config.layout.margin_top_mm),
            margin_right_mm: asNumber('margin_right_mm', config.layout.margin_right_mm),
            margin_bottom_mm: asNumber('margin_bottom_mm', config.layout.margin_bottom_mm),
            margin_left_mm: asNumber('margin_left_mm', config.layout.margin_left_mm),
            gap_h_mm: asNumber('gap_h_mm', config.layout.gap_h_mm),
            gap_v_mm: asNumber('gap_v_mm', config.layout.gap_v_mm),
            columns: Math.max(1, Math.round(asNumber('columns', config.layout.columns))),
            thermal_orientation: asString('thermal_orientation', config.layout.thermal_orientation) || 'horizontal',
            align: asString('align', config.layout.align) || 'left',
            font_family: asString('font_family', config.layout.font_family) || 'Arial',
            font_size_pt: asNumber('font_size_pt', config.layout.font_size_pt),
            title_size_pt: asNumber('title_size_pt', config.layout.title_size_pt),
            price_size_pt: asNumber('price_size_pt', config.layout.price_size_pt),
            logo_width_mm: asNumber('logo_width_mm', config.layout.logo_width_mm),
            code_size_px: Math.round(asNumber('code_size_px', config.layout.code_size_px)),
        };
        config.contenido = {
            mostrar_logo: asBoolean('mostrar_logo', true),
            mostrar_empresa: asBoolean('mostrar_empresa', true),
            mostrar_producto: asBoolean('mostrar_producto', true),
            mostrar_sku: asBoolean('mostrar_sku', true),
            mostrar_precio: asBoolean('mostrar_precio', true),
            mostrar_moneda: asBoolean('mostrar_moneda', true),
            precio_modo: asString('precio_modo', 'moneda_registrada') || 'moneda_registrada',
            mostrar_codigo: asBoolean('mostrar_codigo', true),
            codigo_tipo: asString('codigo_tipo', 'qr') || 'qr',
            texto_adicional: asString('texto_adicional', ''),
        };

        const safeConfig = normalizeConfig(config);
        const dynamicPriceMax = resolvePriceSizeMax(safeConfig);
        safeConfig.layout.price_size_pt = Math.min(dynamicPriceMax, Number(safeConfig.layout?.price_size_pt || dynamicPriceMax));
        return safeConfig;
    };

    const applyConfigToForm = (config) => {
        if (!(ui.form instanceof HTMLFormElement)) {
            return;
        }
        const safe = normalizeConfig(config);
        const value = (name) => ui.form.querySelector(`[name="${name}"]`);
        const set = (name, val) => {
            const field = value(name);
            if (!field) return;
            if (field instanceof HTMLInputElement && field.type === 'checkbox') {
                field.checked = Boolean(val);
                return;
            }
            field.value = val ?? '';
        };

        set('formato', safe.formato);
        set('label_width_mm', safe.layout?.label_width_mm);
        set('label_height_mm', safe.layout?.label_height_mm);
        set('margin_top_mm', safe.layout?.margin_top_mm);
        set('margin_right_mm', safe.layout?.margin_right_mm);
        set('margin_bottom_mm', safe.layout?.margin_bottom_mm);
        set('margin_left_mm', safe.layout?.margin_left_mm);
        set('gap_h_mm', safe.layout?.gap_h_mm);
        set('gap_v_mm', safe.layout?.gap_v_mm);
        set('columns', safe.layout?.columns);
        set('thermal_orientation', safe.layout?.thermal_orientation || 'horizontal');
        set('align', safe.layout?.align);
        set('font_family', safe.layout?.font_family);
        set('font_size_pt', safe.layout?.font_size_pt);
        set('title_size_pt', safe.layout?.title_size_pt);
        set('price_size_pt', safe.layout?.price_size_pt);
        set('logo_width_mm', safe.layout?.logo_width_mm);
        set('code_size_px', safe.layout?.code_size_px);

        set('mostrar_logo', safe.contenido?.mostrar_logo);
        set('mostrar_empresa', safe.contenido?.mostrar_empresa);
        set('mostrar_producto', safe.contenido?.mostrar_producto);
        set('mostrar_sku', safe.contenido?.mostrar_sku);
        set('mostrar_precio', safe.contenido?.mostrar_precio);
        set('mostrar_moneda', safe.contenido?.mostrar_moneda);
        set('precio_modo', safe.contenido?.precio_modo || 'moneda_registrada');
        set('mostrar_codigo', safe.contenido?.mostrar_codigo);
        set('codigo_tipo', safe.contenido?.codigo_tipo);
        set('texto_adicional', safe.contenido?.texto_adicional);
        updateFormLayoutState(safe);
        syncDesignerSummary(safe);
    };

    const refreshPreview = async () => {
        if (currentTab === 'designer' && ui.canvasSurface instanceof HTMLElement) {
            await refreshDesignerStudioPreview();
            return;
        }
        if (!ui.previewWrap || !urls.preview) return;
        const currentConfig = normalizeConfig(readConfigFromForm());
        state.config = currentConfig;
        updateFormLayoutState(currentConfig);
        syncDesignerSummary(currentConfig);
        if (ui.previewStatus) {
            ui.previewStatus.textContent = 'Generando...';
        }
        try {
            const payload = await fetchJson(urls.preview, {
                method: 'POST',
                payload: { config: currentConfig },
            });
            if (ui.previewWrap) {
                ui.previewWrap.innerHTML = String(payload?.data?.html || '<div class="inventario-etiquetas-preview-empty">Sin vista previa disponible.</div>');
            }
            state.previewProduct = payload?.data?.product || null;
            if (ui.previewStatus) {
                ui.previewStatus.textContent = 'Vista previa actualizada';
            }
        } catch (error) {
            if (ui.previewStatus) {
                ui.previewStatus.textContent = 'Error de vista previa';
            }
            toast('error', error instanceof Error ? error.message : 'No se pudo generar la vista previa.');
        }
    };

    const saveConfig = async () => {
        if (currentTab === 'designer' && ui.canvasSurface instanceof HTMLElement) {
            await saveDesignerStudioConfig();
            return;
        }
        if (!urls.save) return;
        const payload = normalizeConfig(readConfigFromForm());
        syncDesignerSummary(payload);
        if (ui.saveBtn instanceof HTMLButtonElement) {
            ui.saveBtn.disabled = true;
        }
        try {
            const response = await fetchJson(urls.save, {
                method: 'PUT',
                payload,
            });
            state.config = normalizeConfig(response?.data || payload);
            updateFormLayoutState(state.config);
            syncDesignerSummary(state.config);
            toast('success', String(response?.message || 'Plantilla guardada.'));
            await refreshPreview();
        } catch (error) {
            toast('error', error instanceof Error ? error.message : 'No se pudo guardar la plantilla.');
        } finally {
            if (ui.saveBtn instanceof HTMLButtonElement) {
                ui.saveBtn.disabled = false;
            }
        }
    };

    const DESIGNER_TEMPLATE_KEYS = [
        'a4',
        'thermal_58_horizontal',
        'thermal_58_vertical',
        'thermal_80_horizontal',
        'thermal_80_vertical',
    ];
    const DESIGNER_ELEMENT_KINDS = ['logo', 'empresa', 'producto', 'sku', 'moneda', 'precio', 'codigo', 'texto_adicional', 'marco'];
    const DESIGNER_TEXT_ELEMENT_KINDS = ['empresa', 'producto', 'sku', 'moneda', 'precio', 'texto_adicional'];
    const DESIGNER_TEMPLATE_LABELS = {
        a4: 'A4',
        thermal_58_horizontal: '58 H',
        thermal_58_vertical: '58 V',
        thermal_80_horizontal: '80 H',
        thermal_80_vertical: '80 V',
    };
    const DESIGNER_ELEMENT_LABELS = {
        logo: 'Logo',
        empresa: 'Empresa',
        producto: 'Producto',
        sku: 'SKU',
        moneda: 'Moneda',
        precio: 'Precio',
        codigo: 'Codigo',
        texto_adicional: 'Texto adicional',
        marco: 'Marco',
    };
    const DESIGNER_CONTENT_FIELD_BY_KIND = {
        logo: 'mostrar_logo',
        empresa: 'mostrar_empresa',
        producto: 'mostrar_producto',
        sku: 'mostrar_sku',
        precio: 'mostrar_precio',
        moneda: 'mostrar_moneda',
        codigo: 'mostrar_codigo',
        marco: 'mostrar_marco',
    };

    const designerClone = (value) => JSON.parse(JSON.stringify(value));
    const designerContentFieldForKind = (kind) => DESIGNER_CONTENT_FIELD_BY_KIND[String(kind || '').trim()] || null;
    const designerTemplateElements = (template) => (Array.isArray(template?.elements) ? template.elements : []);
    const designerFindTemplateElement = (template, kind) => designerTemplateElements(template)
        .find((element) => String(element?.kind || '').trim() === String(kind || '').trim()) || null;
    const designerSyncContentVisibilityFromTemplate = (config) => {
        const safe = config && typeof config === 'object' ? config : defaultConfig();
        const templateKey = String(
            safe?.designer?.active_template_key
            || designerTemplateKeyFromFormat(safe?.formato, safe?.layout?.thermal_orientation),
        ).trim();
        const template = safe?.designer?.templates?.[templateKey];
        if (!safe.contenido || typeof safe.contenido !== 'object') {
            safe.contenido = {};
        }

        Object.entries(DESIGNER_CONTENT_FIELD_BY_KIND).forEach(([kind, field]) => {
            const element = designerFindTemplateElement(template, kind);
            if (element) {
                safe.contenido[field] = Boolean(element.visible);
            }
        });

        return safe;
    };
    const designerApplyContentToggleToTemplate = (draft, field, visible) => {
        const safeField = String(field || '').trim();
        if (!safeField) {
            return draft;
        }

        if (!draft.contenido || typeof draft.contenido !== 'object') {
            draft.contenido = {};
        }
        draft.contenido[safeField] = Boolean(visible);

        const templateKey = String(
            draft?.designer?.active_template_key
            || designerTemplateKeyFromFormat(draft?.formato, draft?.layout?.thermal_orientation),
        ).trim();
        const template = draft?.designer?.templates?.[templateKey];
        const targetKinds = Object.entries(DESIGNER_CONTENT_FIELD_BY_KIND)
            .filter(([, mappedField]) => mappedField === safeField)
            .map(([kind]) => kind);

        designerTemplateElements(template).forEach((element) => {
            if (targetKinds.includes(String(element?.kind || '').trim())) {
                element.visible = Boolean(visible);
            }
        });

        return designerSyncContentVisibilityFromTemplate(draft);
    };
    const designerTemplateSelection = (templateKey) => {
        switch (String(templateKey || '').trim()) {
        case 'thermal_58_horizontal':
            return { format: 'thermal_58', orientation: 'horizontal' };
        case 'thermal_58_vertical':
            return { format: 'thermal_58', orientation: 'vertical' };
        case 'thermal_80_horizontal':
            return { format: 'thermal_80', orientation: 'horizontal' };
        case 'thermal_80_vertical':
            return { format: 'thermal_80', orientation: 'vertical' };
        default:
            return { format: 'a4', orientation: null };
        }
    };
    const designerTemplateKeyFromFormat = (format, orientation = 'horizontal') => {
        const safeFormat = String(format || 'a4').trim().toLowerCase();
        if (safeFormat === 'a4') return 'a4';
        const safeOrientation = String(orientation || 'horizontal').trim().toLowerCase() === 'vertical' ? 'vertical' : 'horizontal';
        return `${safeFormat}_${safeOrientation}`;
    };
    const designerSurfaceLimits = (templateKey, candidate = {}) => {
        let limits = { minWidth: 20, maxWidth: 220, minHeight: 15, maxHeight: 100 };
        if (templateKey === 'thermal_58_horizontal') limits = { minWidth: 35, maxWidth: 220, minHeight: 20, maxHeight: 58 };
        if (templateKey === 'thermal_58_vertical') limits = { minWidth: 20, maxWidth: 58, minHeight: 15, maxHeight: 120 };
        if (templateKey === 'thermal_80_horizontal') limits = { minWidth: 35, maxWidth: 220, minHeight: 20, maxHeight: 80 };
        if (templateKey === 'thermal_80_vertical') limits = { minWidth: 20, maxWidth: 80, minHeight: 15, maxHeight: 120 };
        return {
            width: Number(numberClamp(candidate.width, limits.minWidth, limits.maxWidth, candidate.width || 50).toFixed(2)),
            height: Number(numberClamp(candidate.height, limits.minHeight, limits.maxHeight, candidate.height || 30).toFixed(2)),
        };
    };
    const designerPrintableArea = (templateKey, surface) => {
        if (templateKey === 'a4') return { x: 0, y: 0, width: surface.width, height: surface.height };
        const is80 = String(templateKey).includes('80');
        const isHorizontal = String(templateKey).endsWith('horizontal');
        const insetX = is80 ? 1.15 : 0.95;
        const insetY = isHorizontal ? (is80 ? 1.1 : 0.95) : (is80 ? 1.0 : 0.9);
        return {
            x: Number(insetX.toFixed(2)),
            y: Number(insetY.toFixed(2)),
            width: Number(Math.max(1, surface.width - (insetX * 2)).toFixed(2)),
            height: Number(Math.max(1, surface.height - (insetY * 2)).toFixed(2)),
        };
    };
    const designerCreateElement = (kind, x, y, width, height, rotation, zIndex, textAlign, fontSize, extra = {}) => ({
        id: `element_${kind}`,
        kind,
        visible: kind !== 'marco',
        locked: false,
        x_mm: Number(x.toFixed(2)),
        y_mm: Number(y.toFixed(2)),
        width_mm: Number(width.toFixed(2)),
        height_mm: Number(height.toFixed(2)),
        rotation_deg: Number(rotation.toFixed(2)),
        z_index: zIndex,
        text_align: textAlign,
        vertical_align: ['top', 'center', 'bottom'].includes(String(extra.vertical_align || 'center'))
            ? String(extra.vertical_align || 'center')
            : 'center',
        font_size_pt: Number(fontSize.toFixed(2)),
        bold: DESIGNER_TEXT_ELEMENT_KINDS.includes(kind) ? ['producto', 'precio'].includes(kind) : false,
        stroke_mm: 0.45,
        radius_mm: 1.4,
        ...extra,
    });
    const designerBuildDefaultElements = (templateKey, surface, printable, layout, content) => {
        const align = String(layout.align || 'left');
        const fontSize = Number(layout.font_size_pt || 10);
        const titleSize = Number(layout.title_size_pt || 11);
        const priceSize = Number(layout.price_size_pt || 12);
        const logoWidth = Math.max(8, Math.min(32, Number(layout.logo_width_mm || 14)));
        const printX = Number(printable.x || 0);
        const printY = Number(printable.y || 0);
        const printW = Number(printable.width || surface.width || 50);
        const printH = Number(printable.height || surface.height || 30);
        const frame = {
            id: 'element_marco',
            kind: 'marco',
            visible: Boolean(content.mostrar_marco),
            locked: false,
            x_mm: Number((printX + 0.35).toFixed(2)),
            y_mm: Number((printY + 0.35).toFixed(2)),
            width_mm: Number(Math.max(4, printW - 0.7).toFixed(2)),
            height_mm: Number(Math.max(4, printH - 0.7).toFixed(2)),
            rotation_deg: 0,
            z_index: 5,
            text_align: 'center',
            vertical_align: 'center',
            font_size_pt: fontSize,
            stroke_mm: 0.45,
            radius_mm: 1.4,
        };
        const verticalLike = templateKey === 'a4' || templateKey.endsWith('vertical');
        if (verticalLike) {
            const innerX = printX + 1.4;
            const innerY = printY + 1.3;
            const innerW = Math.max(8, printW - 2.8);
            const logoH = Math.min(14, Math.max(9, printH * 0.16));
            const companyH = 4.8;
            const productH = Math.min(14, Math.max(8, printH * 0.24));
            const skuH = 4.4;
            const priceH = Math.min(13, Math.max(6.5, printH * 0.16));
            const noteH = 4.8;
            const codeH = 14;
            const codeW = Math.min(innerW * 0.42, 18);
            const currencyW = Math.min(14, Math.max(8, innerW * 0.18));
            const priceW = Math.max(12, innerW - currencyW - 1.2);
            const bottomReserve = codeH + noteH + 2.6;
            const logoX = innerX + Math.max(0, (innerW - logoWidth) / 2);
            return [
                frame,
                designerCreateElement('logo', logoX, innerY, logoWidth, logoH, 0, 10, 'center', fontSize),
                designerCreateElement('empresa', innerX, innerY + logoH + 1.1, innerW, companyH, 0, 20, align, Math.max(7, fontSize - 1)),
                designerCreateElement('producto', innerX, innerY + logoH + companyH + 2.0, innerW, productH, 0, 30, align, titleSize),
                designerCreateElement('sku', innerX, innerY + logoH + companyH + productH + 2.7, innerW, skuH, 0, 40, align, fontSize),
                designerCreateElement('moneda', innerX, printY + printH - bottomReserve - priceH, currencyW, priceH, 0, 50, 'center', Math.max(8, fontSize)),
                designerCreateElement('precio', innerX + currencyW + 1.2, printY + printH - bottomReserve - priceH, priceW, priceH, 0, 60, 'left', priceSize),
                designerCreateElement('codigo', innerX + Math.max(0, (innerW - codeW) / 2), printY + printH - codeH - noteH - 1.5, codeW, codeH, 0, 70, 'center', fontSize),
                designerCreateElement('texto_adicional', innerX, printY + printH - noteH - 0.7, innerW, noteH, 0, 80, align, fontSize),
            ];
        }
        const leftGap = 1.25;
        const topGap = 1.1;
        const logoBoxW = Math.min(Math.max(logoWidth + 2, printW * 0.16), printW * 0.22);
        const logoBoxH = Math.min(printH - 2, Math.max(10, printH * 0.58));
        const codeBoxW = Math.min(Math.max(13, printH * 0.42), printW * 0.22);
        const codeBoxH = Math.min(Math.max(13, printH * 0.58), printH - 2);
        const textX = printX + logoBoxW + leftGap + 0.4;
        const textW = Math.max(12, printW - logoBoxW - codeBoxW - (leftGap * 2) - 1);
        const companyH = 4.1;
        const productH = Math.min(11, Math.max(7, printH * 0.26));
        const skuH = 3.9;
        const noteH = 3.9;
        const currencyW = Math.min(13, Math.max(8, textW * 0.18));
        const priceH = Math.min(13, Math.max(6.5, printH * 0.24));
        const priceW = Math.max(12, textW - currencyW - 0.9);
        const logoY = printY + Math.max(0, (printH - logoBoxH) / 2);
        const codeX = printX + printW - codeBoxW - 0.8;
        const codeY = printY + Math.max(0, (printH - codeBoxH) / 2);
        const companyY = printY + topGap;
        const productY = companyY + companyH + 0.8;
        const priceY = productY + productH + 0.7;
        const skuY = priceY + priceH + 0.65;
        const noteY = skuY + skuH + 0.65;
        return [
            frame,
            designerCreateElement('logo', printX + 0.8, logoY, logoBoxW, logoBoxH, 0, 10, 'center', fontSize),
            designerCreateElement('empresa', textX, companyY, textW, companyH, 0, 20, 'center', Math.max(7, fontSize - 1)),
            designerCreateElement('producto', textX, productY, textW, productH, 0, 30, 'center', titleSize),
            designerCreateElement('moneda', textX, priceY, currencyW, priceH, 0, 40, 'center', Math.max(8, fontSize)),
            designerCreateElement('precio', textX + currencyW + 0.9, priceY, priceW, priceH, 0, 50, 'left', priceSize),
            designerCreateElement('sku', textX, skuY, textW, skuH, 0, 60, 'center', fontSize),
            designerCreateElement('texto_adicional', textX, noteY, textW, noteH, 0, 70, 'center', fontSize),
            designerCreateElement('codigo', codeX, codeY, codeBoxW, codeBoxH, 0, 80, 'center', fontSize),
        ];
    };
    const designerTemplateContext = (config = state.config) => {
        const safe = normalizeConfig(config || defaultConfig());
        if (!safe.designer || typeof safe.designer !== 'object') {
            safe.designer = { active_template_key: designerTemplateKeyFromFormat(safe.formato, safe.layout?.thermal_orientation), templates: {} };
        }
        if (!safe.designer.templates || typeof safe.designer.templates !== 'object') {
            safe.designer.templates = {};
        }
        const currentKey = designerTemplateKeyFromFormat(safe.formato, safe.layout?.thermal_orientation || 'horizontal');
        DESIGNER_TEMPLATE_KEYS.forEach((templateKey) => {
            if (!safe.designer.templates[templateKey]) {
                const initialSurface = currentKey === templateKey
                    ? { width: Number(safe.layout?.label_width_mm || 50), height: Number(safe.layout?.label_height_mm || 30) }
                    : ({
                        thermal_58_horizontal: { width: 60, height: 51.5 },
                        thermal_58_vertical: { width: 52.5, height: 44.5 },
                        thermal_80_horizontal: { width: 78, height: 72 },
                        thermal_80_vertical: { width: 74, height: 56.5 },
                        a4: { width: 50, height: 30 },
                    }[templateKey] || { width: 50, height: 30 });
                const surface = designerSurfaceLimits(templateKey, initialSurface);
                const printable = designerPrintableArea(templateKey, surface);
                safe.designer.templates[templateKey] = {
                    surface_mm: surface,
                    printable_area_mm: printable,
                    elements: designerBuildDefaultElements(templateKey, surface, printable, safe.layout, safe.contenido),
                };
            }
        });
        const templateKey = DESIGNER_TEMPLATE_KEYS.includes(String(safe.designer.active_template_key || ''))
            ? String(safe.designer.active_template_key)
            : currentKey;
        safe.designer.active_template_key = templateKey;
        const selection = designerTemplateSelection(templateKey);
        const template = safe.designer.templates[templateKey];
        safe.formato = selection.format;
        safe.layout.thermal_orientation = selection.orientation || 'horizontal';
        safe.layout.label_width_mm = Number(template.surface_mm?.width || safe.layout?.label_width_mm || 50);
        safe.layout.label_height_mm = Number(template.surface_mm?.height || safe.layout?.label_height_mm || 30);
        designerSyncContentVisibilityFromTemplate(safe);
        return { config: safe, templateKey, template, selection };
    };
    const designerSetConfig = (updater) => {
        const current = designerTemplateContext(state.config).config;
        const draft = designerClone(current);
        const next = typeof updater === 'function' ? updater(draft) || draft : updater;
        state.config = designerTemplateContext(next).config;
        state.designerConfigRevision += 1;
        return state.config;
    };
    const designerPxPerMm = () => 5 * state.designerZoom;
    const designerMmToPx = (value) => Number(value || 0) * designerPxPerMm();
    const designerPxToMm = (value) => Number(value || 0) / Math.max(0.001, designerPxPerMm());
    const designerSnapValue = (value) => state.designerSnap ? Math.round(value) : Math.round(value * 10) / 10;
    const designerElementContentVisible = (kind, config, previewLabel) => {
        const content = config?.contenido || {};
        switch (kind) {
        case 'logo': return Boolean(previewLabel?.empresa_logo_data_uri || previewLabel?.empresa_logo_url || previewLabel?.empresa_logo_binary);
        case 'empresa': return String(previewLabel?.empresa_nombre || '').trim() !== '';
        case 'producto': return String(previewLabel?.nombre || '').trim() !== '';
        case 'sku': return String(previewLabel?.sku || '').trim() !== '';
        case 'moneda': return String(previewLabel?.precio_mostrar_moneda || previewLabel?.moneda || '').trim() !== '';
        case 'precio': return String(previewLabel?.precio_mostrar_label || previewLabel?.precio_label || '').trim() !== '';
        case 'codigo': return Boolean(previewLabel?.codigo_data_uri);
        case 'texto_adicional': return String(previewLabel?.texto_adicional || content.texto_adicional || '').trim() !== '';
        case 'marco': return true;
        default: return true;
        }
    };
    const designerElementData = (kind, previewLabel, config) => {
        const content = config?.contenido || {};
        const codeType = String(previewLabel?.codigo_tipo || content.codigo_tipo || 'qr').trim().toLowerCase() === 'barcode' ? 'barcode' : 'qr';
        switch (kind) {
        case 'logo': return { type: 'image', src: String(previewLabel?.empresa_logo_data_uri || previewLabel?.empresa_logo_url || ''), alt: 'Logo', maxLines: 1 };
        case 'empresa': return { type: 'text', text: String(previewLabel?.empresa_nombre || ''), maxLines: 2 };
        case 'producto': return { type: 'text', text: String(previewLabel?.nombre || 'Producto'), maxLines: 3 };
        case 'sku': return { type: 'text', text: previewLabel?.sku ? `SKU: ${previewLabel.sku}` : '', maxLines: 1 };
        case 'moneda': return { type: 'text', text: String(previewLabel?.precio_mostrar_moneda || previewLabel?.moneda || ''), maxLines: 1 };
        case 'precio': return { type: 'text', text: String(previewLabel?.precio_mostrar_label || previewLabel?.precio_label || '0,00'), maxLines: 1 };
        case 'codigo': return { type: 'image', src: String(previewLabel?.codigo_data_uri || ''), alt: 'Codigo', codeType, maxLines: 1 };
        case 'texto_adicional': return { type: 'text', text: String(previewLabel?.texto_adicional || content.texto_adicional || ''), maxLines: 2 };
        case 'marco': return { type: 'frame', maxLines: 1 };
        default: return { type: 'text', text: '', maxLines: 1 };
        }
    };
    const designerSelectedIds = () => {
        const selectedIds = Array.isArray(state.designerSelectedElementIds) ? state.designerSelectedElementIds : [];
        const normalized = selectedIds
            .map((value) => String(value || '').trim())
            .filter(Boolean);
        if (!normalized.length && state.designerSelectedElementId) {
            return [String(state.designerSelectedElementId)];
        }
        return [...new Set(normalized)];
    };
    const designerSetSelection = (ids, primaryId = null) => {
        const normalized = [...new Set((Array.isArray(ids) ? ids : [ids])
            .map((value) => String(value || '').trim())
            .filter(Boolean))];
        const nextPrimary = String(primaryId || state.designerSelectedElementId || normalized[0] || '').trim();
        state.designerSelectedElementIds = normalized;
        state.designerSelectedElementId = normalized.includes(nextPrimary) ? nextPrimary : (normalized[0] || null);
    };
    const designerToggleSelection = (elementId) => {
        const targetId = String(elementId || '').trim();
        if (!targetId) {
            return;
        }
        const selectedIds = designerSelectedIds();
        if (selectedIds.includes(targetId)) {
            const nextIds = selectedIds.filter((id) => id !== targetId);
            designerSetSelection(nextIds, nextIds[nextIds.length - 1] || null);
            return;
        }
        designerSetSelection([...selectedIds, targetId], targetId);
    };
    const designerIsElementSelected = (elementId) => designerSelectedIds().includes(String(elementId || '').trim());
    const designerSelectedElement = () => {
        const { template } = designerTemplateContext(state.config);
        const selectedIds = designerSelectedIds();
        const primaryId = String(state.designerSelectedElementId || selectedIds[0] || '').trim();
        return (Array.isArray(template?.elements) ? template.elements : []).find((element) => String(element.id || '') === primaryId) || null;
    };
    const designerSelectedElements = () => {
        const { template } = designerTemplateContext(state.config);
        const selectedIds = designerSelectedIds();
        if (!selectedIds.length) {
            return [];
        }
        return (Array.isArray(template?.elements) ? template.elements : []).filter((element) => selectedIds.includes(String(element.id || '')));
    };
    const designerSelectionBounds = (elements = designerSelectedElements()) => {
        const safeElements = Array.isArray(elements) ? elements.filter(Boolean) : [];
        if (!safeElements.length) {
            return null;
        }
        const left = Math.min(...safeElements.map((element) => Number(element.x_mm || 0)));
        const top = Math.min(...safeElements.map((element) => Number(element.y_mm || 0)));
        const right = Math.max(...safeElements.map((element) => Number(element.x_mm || 0) + Number(element.width_mm || 0)));
        const bottom = Math.max(...safeElements.map((element) => Number(element.y_mm || 0) + Number(element.height_mm || 0)));
        return {
            x_mm: left,
            y_mm: top,
            width_mm: Math.max(1, right - left),
            height_mm: Math.max(1, bottom - top),
        };
    };
    const designerVerticalAlignCssValue = (value) => {
        const normalized = String(value || 'center').trim().toLowerCase();
        if (normalized === 'top') return 'flex-start';
        if (normalized === 'bottom') return 'flex-end';
        return 'center';
    };
    const designerElementSupportsTextStyle = (kind) => DESIGNER_TEXT_ELEMENT_KINDS.includes(String(kind || '').trim());
    const clearDesignerLayerDropIndicators = () => {
        if (!(ui.layerList instanceof HTMLElement)) return;
        ui.layerList.querySelectorAll('.is-drag-source, .is-drop-before, .is-drop-after').forEach((node) => {
            node.classList.remove('is-drag-source', 'is-drop-before', 'is-drop-after');
        });
    };
    const designerSetLayerOrder = (orderedIdsTopToBottom) => {
        const safeIds = Array.isArray(orderedIdsTopToBottom)
            ? orderedIdsTopToBottom.map((value) => String(value || '').trim()).filter(Boolean)
            : [];
        if (!safeIds.length) {
            return;
        }
        designerSetConfig((draft) => {
            const templateKey = String(draft?.designer?.active_template_key || designerTemplateKeyFromFormat(draft?.formato, draft?.layout?.thermal_orientation));
            const template = draft?.designer?.templates?.[templateKey];
            const items = Array.isArray(template?.elements) ? template.elements : [];
            const orderMap = new Map(safeIds.map((id, index) => [id, index]));
            const maxZ = items.length * 10;
            items.forEach((item) => {
                const index = orderMap.get(String(item.id || ''));
                if (typeof index === 'number') {
                    item.z_index = Math.max(1, maxZ - (index * 10));
                }
            });
            items.sort((a, b) => (a.z_index - b.z_index) || String(a.kind || '').localeCompare(String(b.kind || '')));
            return draft;
        });
    };
    const designerMoveLayerToTarget = (movedId, targetId, placeAfter = false) => {
        const moved = String(movedId || '').trim();
        const target = String(targetId || '').trim();
        if (!moved || !target || moved === target) {
            return;
        }
        const { template } = designerTemplateContext(state.config);
        const ordered = [...(Array.isArray(template?.elements) ? template.elements : [])]
            .sort((a, b) => (b.z_index - a.z_index) || String(a.kind || '').localeCompare(String(b.kind || '')))
            .map((element) => String(element.id || '').trim())
            .filter(Boolean);
        const movedIndex = ordered.indexOf(moved);
        const targetIndex = ordered.indexOf(target);
        if (movedIndex < 0 || targetIndex < 0) {
            return;
        }
        ordered.splice(movedIndex, 1);
        const insertIndex = Math.max(0, Math.min(ordered.length, targetIndex + (placeAfter ? 1 : 0) - (movedIndex < targetIndex ? 1 : 0)));
        ordered.splice(insertIndex, 0, moved);
        designerSetLayerOrder(ordered);
        renderDesignerStudioCanvas();
        syncDesignerStudioControls();
        designerSchedulePreviewSync();
    };
    const syncDesignerMobileGuard = () => {
        if (currentTab !== 'designer') {
            return;
        }

        state.designerMobileBlocked = isPhoneSizedDesignerViewport();
        root.classList.toggle('is-designer-mobile-blocked', state.designerMobileBlocked);
        if (ui.mobileGuard instanceof HTMLElement) {
            ui.mobileGuard.hidden = !state.designerMobileBlocked;
        }

        const blocked = state.designerMobileBlocked;
        [
            ...ui.templateButtons,
            ...ui.templateInputs,
            ...ui.layoutInputs,
            ...ui.contentToggles,
            ...ui.contentInputs,
            ui.layerUp,
            ui.layerDown,
            ui.zoomOut,
            ui.zoomIn,
            ui.zoomFit,
            ui.zoomReset,
            ui.multiselectToggle,
            ui.snapToggle,
            ui.centerCanvas,
            ui.testPrintBtn,
            ui.saveBtn,
        ].forEach((control) => {
            if (control && 'disabled' in control) {
                control.disabled = blocked;
            }
        });

        if (ui.designerHint instanceof HTMLElement) {
            ui.designerHint.textContent = blocked
                ? 'El diseno manual se habilita solo en tablet o escritorio.'
                : defaultDesignerHint;
        }

        if (blocked) {
            state.designerDrag = null;
            state.designerLayerDrag = null;
            clearDesignerLayerDropIndicators();
        }
    };
    const renderDesignerStudioLayers = () => {
        if (!(ui.layerList instanceof HTMLElement) || currentTab !== 'designer') return;
        const { config: safe, template } = designerTemplateContext(state.config);
        const previewLabel = state.previewLabel || {};
        const selectedIds = designerSelectedIds();
        const primaryId = String(state.designerSelectedElementId || selectedIds[0] || '');
        const layers = [...(Array.isArray(template?.elements) ? template.elements : [])].sort((a, b) => (b.z_index - a.z_index));
        ui.layerList.innerHTML = layers.map((element) => `
            ${(() => {
                const contentBlocked = !designerElementContentVisible(element.kind, safe, previewLabel);
                const hiddenInTemplate = !Boolean(element.visible);
                const visibilityIcon = hiddenInTemplate ? 'bi-eye-slash' : 'bi-eye';
                return `
                    <button type="button" class="inventario-etiquetas-layer-item ${selectedIds.includes(String(element.id)) ? 'is-active' : ''} ${String(element.id) === primaryId ? 'is-primary' : ''} ${(contentBlocked || hiddenInTemplate) ? 'is-content-hidden' : ''}" data-element-id="${escapeHtml(element.id)}" aria-selected="${selectedIds.includes(String(element.id)) ? 'true' : 'false'}">
                        <span class="inventario-etiquetas-layer-item__title">
                            <span class="inventario-etiquetas-layer-item__drag" data-layer-grip="1" aria-hidden="true"><i class="bi bi-grip-vertical"></i></span>
                            ${escapeHtml(DESIGNER_ELEMENT_LABELS[element.kind] || element.kind)}
                        </span>
                        <span class="inventario-etiquetas-layer-item__meta">
                            ${hiddenInTemplate ? '<span class="inventario-etiquetas-layer-item__chip">Oculto</span>' : ''}
                            ${contentBlocked ? '<span class="inventario-etiquetas-layer-item__chip">Sin datos</span>' : ''}
                            <i class="bi ${visibilityIcon}" aria-hidden="true"></i>
                            <i class="bi ${element.locked ? 'bi-lock' : 'bi-unlock'}" aria-hidden="true"></i>
                        </span>
                    </button>
                `;
            })()}
        `).join('');
    };
    const designerUpdateZoomUi = () => {
        if (ui.zoomValue instanceof HTMLElement) ui.zoomValue.textContent = `${Math.round(state.designerZoom * 100)}%`;
        if (ui.multiselectToggle instanceof HTMLButtonElement) {
            ui.multiselectToggle.textContent = state.designerMultiSelect ? 'Multi on' : 'Multi';
            ui.multiselectToggle.classList.toggle('is-active', state.designerMultiSelect);
            ui.multiselectToggle.setAttribute('aria-pressed', state.designerMultiSelect ? 'true' : 'false');
        }
        if (ui.snapToggle instanceof HTMLButtonElement) {
            ui.snapToggle.textContent = state.designerSnap ? 'Snap 1 mm' : 'Snap libre';
            ui.snapToggle.classList.toggle('is-active', state.designerSnap);
            ui.snapToggle.setAttribute('aria-pressed', state.designerSnap ? 'true' : 'false');
        }
    };
    const renderDesignerStudioSummary = (config = state.config) => {
        if (currentTab !== 'designer') return;
        const { config: safe, templateKey, template } = designerTemplateContext(config);
        const previewLabel = state.previewLabel || {};
        const visibleCount = designerTemplateElements(template)
            .filter((element) => Boolean(element?.visible) && designerElementContentVisible(element.kind, safe, previewLabel))
            .length;
        if (ui.summaryFormat instanceof HTMLElement) ui.summaryFormat.textContent = DESIGNER_TEMPLATE_LABELS[templateKey] || buildFormatSummaryLabel(safe.formato, safe);
        if (ui.summarySize instanceof HTMLElement) ui.summarySize.textContent = `${Number(template.surface_mm?.width || 0)} x ${Number(template.surface_mm?.height || 0)} mm`;
        if (ui.summaryFields instanceof HTMLElement) ui.summaryFields.textContent = String(visibleCount);
        if (ui.summaryCode instanceof HTMLElement) ui.summaryCode.textContent = safe.contenido?.mostrar_codigo ? (codeTypeLabels[safe.contenido?.codigo_tipo] || 'QR') : 'Oculto';
    };
    const syncDesignerStudioControls = () => {
        if (currentTab !== 'designer') return;
        const { config: safe, templateKey, template } = designerTemplateContext(state.config);
        state.config = safe;
        const selectedElements = designerSelectedElements();
        const selected = selectedElements.length === 1 ? selectedElements[0] : designerSelectedElement();
        const multipleSelected = selectedElements.length > 1;
        ui.templateButtons.forEach((button) => {
            if (!(button instanceof HTMLButtonElement)) return;
            button.classList.toggle('is-active', String(button.dataset.templateKey || '') === templateKey);
        });
        ui.templateInputs.forEach((input) => {
            if (!(input instanceof HTMLInputElement)) return;
            const [group, key] = String(input.dataset.field || '').split('.');
            input.value = template?.[group]?.[key] ?? '';
        });
        ui.layoutInputs.forEach((input) => {
            if (!(input instanceof HTMLInputElement)) return;
            const field = String(input.dataset.field || '');
            input.value = safe.layout?.[field] ?? '';
        });
        ui.contentToggles.forEach((input) => {
            if (!(input instanceof HTMLInputElement)) return;
            input.checked = Boolean(safe.contenido?.[String(input.dataset.field || '')]);
        });
        ui.contentInputs.forEach((input) => {
            const field = String(input.dataset.field || '');
            if (input instanceof HTMLInputElement || input instanceof HTMLTextAreaElement || input instanceof HTMLSelectElement) {
                input.value = safe.contenido?.[field] ?? '';
            }
        });
        if (ui.selectedTitle instanceof HTMLElement) {
            ui.selectedTitle.textContent = multipleSelected
                ? `${selectedElements.length} elementos seleccionados`
                : (selected ? (DESIGNER_ELEMENT_LABELS[selected.kind] || selected.kind) : 'Sin seleccion');
        }
        if (ui.selectedSubtitle instanceof HTMLElement) {
            ui.selectedSubtitle.textContent = multipleSelected
                ? 'Arrastra o escala el grupo desde el lienzo. Las propiedades individuales se pausan mientras la seleccion multiple esta activa.'
                : (selected ? `Editando ${DESIGNER_ELEMENT_LABELS[selected.kind] || selected.kind} en mm.` : 'Toca un elemento del lienzo o una capa para editarlo.');
        }
        if (ui.layerUp instanceof HTMLButtonElement) ui.layerUp.disabled = state.designerMobileBlocked || !selected || multipleSelected;
        if (ui.layerDown instanceof HTMLButtonElement) ui.layerDown.disabled = state.designerMobileBlocked || !selected || multipleSelected;
        ui.elementInputs.forEach((input) => {
            const field = String(input.dataset.field || '');
            const frameSection = input.closest('.inventario-etiquetas-prop-frame');
            const alignSection = input.closest('.inventario-etiquetas-prop-align');
            const fontSection = input.closest('.inventario-etiquetas-prop-font');
            if (frameSection instanceof HTMLElement) frameSection.style.display = (!multipleSelected && selected?.kind === 'marco') ? '' : 'none';
            if (alignSection instanceof HTMLElement) alignSection.style.display = (!multipleSelected && selected && designerElementSupportsTextStyle(selected.kind)) ? '' : 'none';
            if (fontSection instanceof HTMLElement) fontSection.style.display = (!multipleSelected && selected && designerElementSupportsTextStyle(selected.kind)) ? '' : 'none';
            if (input instanceof HTMLInputElement || input instanceof HTMLSelectElement) {
                input.disabled = state.designerMobileBlocked || !selected || multipleSelected;
                input.value = selected?.[field] ?? '';
            }
        });
        ui.elementChecks.forEach((input) => {
            if (!(input instanceof HTMLInputElement)) return;
            const field = String(input.dataset.field || '');
            const textStyleSection = input.closest('.inventario-etiquetas-prop-text-style');
            if (textStyleSection instanceof HTMLElement) {
                textStyleSection.style.display = (!multipleSelected && selected && designerElementSupportsTextStyle(selected.kind)) ? '' : 'none';
            }
            input.disabled = state.designerMobileBlocked || !selected || multipleSelected;
            input.checked = Boolean(selected?.[field]);
        });
        renderDesignerStudioLayers();
        renderDesignerStudioSummary(safe);
        designerUpdateZoomUi();
        syncDesignerMobileGuard();
    };
    const renderDesignerStudioCanvas = () => {
        if (!(ui.canvasSurface instanceof HTMLElement) || currentTab !== 'designer') return;
        const { config: safe, template } = designerTemplateContext(state.config);
        state.config = safe;
        const previewLabel = state.previewLabel || {
            empresa_nombre: 'BIS Demo',
            nombre: 'Producto de muestra',
            sku: 'SKU-DEMO',
            precio_mostrar_moneda: 'VES',
            precio_mostrar_label: '0,00',
            precio_label: '0,00',
            texto_adicional: safe.contenido?.texto_adicional || '',
        };
        const surface = template.surface_mm || { width: 50, height: 30 };
        const printable = template.printable_area_mm || { x: 0, y: 0, width: surface.width, height: surface.height };
        ui.canvasSurface.style.width = `${designerMmToPx(surface.width)}px`;
        ui.canvasSurface.style.height = `${designerMmToPx(surface.height)}px`;
        ui.canvasSurface.style.setProperty('--designer-grid-size', `${designerPxPerMm()}px`);
        ui.canvasSurface.classList.toggle('is-thermal-surface', safe.formato !== 'a4');
        const knownElementIds = new Set(
            designerTemplateElements(template)
                .map((element) => String(element.id || ''))
                .filter(Boolean),
        );
        const selectedIds = designerSelectedIds().filter((id) => knownElementIds.has(id));
        if (selectedIds.length !== designerSelectedIds().length) {
            state.designerSelectedElementIds = selectedIds;
            state.designerSelectedElementId = selectedIds.includes(String(state.designerSelectedElementId || ''))
                ? String(state.designerSelectedElementId || '')
                : (selectedIds[0] || null);
        }
        const primarySelectedId = String(state.designerSelectedElementId || selectedIds[0] || '');
        const html = [];
        html.push(`<div class="inventario-etiquetas-canvas-printable" style="left:${designerMmToPx(printable.x)}px;top:${designerMmToPx(printable.y)}px;width:${designerMmToPx(printable.width)}px;height:${designerMmToPx(printable.height)}px;"></div>`);
        [...(Array.isArray(template.elements) ? template.elements : [])].sort((a, b) => (a.z_index - b.z_index)).forEach((element) => {
            const data = designerElementData(element.kind, previewLabel, safe);
            const visible = Boolean(element.visible) && designerElementContentVisible(element.kind, safe, previewLabel);
            if (!visible) {
                return;
            }
            const classes = [
                'inventario-etiquetas-canvas-element',
                `is-kind-${element.kind}`,
                selectedIds.includes(String(element.id)) ? 'is-selected' : '',
                String(element.id) === primarySelectedId ? 'is-primary-selected' : '',
                element.locked ? 'is-locked' : '',
                (Number(element.x_mm || 0) < Number(printable.x || 0) || Number(element.y_mm || 0) < Number(printable.y || 0)
                    || (Number(element.x_mm || 0) + Number(element.width_mm || 0)) > (Number(printable.x || 0) + Number(printable.width || 0))
                    || (Number(element.y_mm || 0) + Number(element.height_mm || 0)) > (Number(printable.y || 0) + Number(printable.height || 0))) ? 'is-outside-printable' : '',
            ].filter(Boolean).join(' ');
            const style = [
                `left:${designerMmToPx(element.x_mm)}px`,
                `top:${designerMmToPx(element.y_mm)}px`,
                `width:${designerMmToPx(element.width_mm)}px`,
                `height:${designerMmToPx(element.height_mm)}px`,
                `z-index:${Number(element.z_index || 1)}`,
                `transform:rotate(${Number(element.rotation_deg || 0)}deg)`,
                `text-align:${String(element.text_align || 'left')}`,
                `--designer-align-items:${designerVerticalAlignCssValue(element.vertical_align)}`,
                `--designer-text-justify:${designerVerticalAlignCssValue(element.vertical_align)}`,
                `font-size:${Number(element.font_size_pt || 10) * Math.max(0.86, state.designerZoom)}pt`,
                `font-weight:${element.bold ? 700 : 400}`,
                `--designer-stroke:${Number(element.stroke_mm || 0.45) * designerPxPerMm()}px`,
                `--designer-radius:${Number(element.radius_mm || 1.4) * designerPxPerMm()}px`,
                `--designer-lines:${Number(data.maxLines || 1)}`,
            ].join(';');
            const contentMarkup = data.type === 'image'
                ? `<img src="${escapeHtml(data.src || '')}" alt="${escapeHtml(data.alt || element.kind)}">`
                : (data.type === 'frame'
                    ? '<span class="inventario-etiquetas-canvas-frame"></span>'
                    : `<span class="inventario-etiquetas-canvas-text"><span class="inventario-etiquetas-canvas-text__inner">${escapeHtml(data.text || '')}</span></span>`);
            const handles = (selectedIds.length === 1 && String(element.id) === primarySelectedId) ? `
                <button type="button" class="inventario-etiquetas-canvas-handle is-rotate" data-handle="rotate" aria-label="Rotar"></button>
                <button type="button" class="inventario-etiquetas-canvas-handle is-nw" data-handle="nw" aria-label="Escalar"></button>
                <button type="button" class="inventario-etiquetas-canvas-handle is-ne" data-handle="ne" aria-label="Escalar"></button>
                <button type="button" class="inventario-etiquetas-canvas-handle is-sw" data-handle="sw" aria-label="Escalar"></button>
                <button type="button" class="inventario-etiquetas-canvas-handle is-se" data-handle="se" aria-label="Escalar"></button>` : '';
            html.push(`<div class="${classes}" data-element-id="${escapeHtml(element.id)}" style="${style}">${contentMarkup}${handles}</div>`);
        });
        if (selectedIds.length > 1) {
            const bounds = designerSelectionBounds();
            if (bounds) {
                const boxStyle = [
                    `left:${designerMmToPx(bounds.x_mm)}px`,
                    `top:${designerMmToPx(bounds.y_mm)}px`,
                    `width:${designerMmToPx(bounds.width_mm)}px`,
                    `height:${designerMmToPx(bounds.height_mm)}px`,
                ].join(';');
                html.push(`
                    <div class="inventario-etiquetas-canvas-selection" data-selection-box="1" style="${boxStyle}">
                        <div class="inventario-etiquetas-canvas-selection__badge">${selectedIds.length} elems</div>
                        <button type="button" class="inventario-etiquetas-canvas-handle is-nw" data-selection-box="1" data-handle="nw" aria-label="Escalar grupo"></button>
                        <button type="button" class="inventario-etiquetas-canvas-handle is-ne" data-selection-box="1" data-handle="ne" aria-label="Escalar grupo"></button>
                        <button type="button" class="inventario-etiquetas-canvas-handle is-sw" data-selection-box="1" data-handle="sw" aria-label="Escalar grupo"></button>
                        <button type="button" class="inventario-etiquetas-canvas-handle is-se" data-selection-box="1" data-handle="se" aria-label="Escalar grupo"></button>
                    </div>
                `);
            }
        }
        ui.canvasSurface.innerHTML = html.join('');
        designerUpdateZoomUi();
        renderDesignerStudioLayers();
        renderDesignerStudioSummary(safe);
        syncDesignerStudioControls();
    };
    const designerPreviewConfigSignature = (config = state.config) => {
        try {
            return JSON.stringify(designerTemplateContext(config).config || {});
        } catch {
            return '';
        }
    };
    const designerSchedulePreviewSync = ({ immediate = false, force = false } = {}) => {
        state.designerPreviewQueued = true;
        state.designerPreviewForce = state.designerPreviewForce || force;
        if (state.previewDebounce) window.clearTimeout(state.previewDebounce);
        if (ui.previewStatus instanceof HTMLElement && !state.designerPreviewInFlight) {
            ui.previewStatus.textContent = 'Cambios locales pendientes...';
        }
        state.previewDebounce = window.setTimeout(() => {
            refreshDesignerStudioPreview();
        }, immediate ? 120 : 720);
    };
    const refreshDesignerStudioPreview = async ({ force = false } = {}) => {
        if (!urls.preview) return;
        if (state.designerPreviewInFlight) {
            state.designerPreviewQueued = true;
            state.designerPreviewForce = state.designerPreviewForce || force;
            return;
        }
        const { config: safe } = designerTemplateContext(state.config);
        const signature = designerPreviewConfigSignature(safe);
        const shouldForce = force || state.designerPreviewForce;
        if (!shouldForce && signature !== '' && signature === state.designerPreviewLastAppliedSignature) {
            state.designerPreviewQueued = false;
            if (ui.previewStatus instanceof HTMLElement) ui.previewStatus.textContent = 'Lienzo sincronizado';
            return;
        }

        state.config = safe;
        const requestRevision = state.designerConfigRevision;
        state.designerPreviewInFlight = true;
        state.designerPreviewQueued = false;
        state.designerPreviewForce = false;
        state.designerPreviewAbortController?.abort();
        const abortController = typeof AbortController !== 'undefined' ? new AbortController() : null;
        state.designerPreviewAbortController = abortController;
        let statusTimer = null;
        if (ui.previewStatus instanceof HTMLElement) {
            statusTimer = window.setTimeout(() => {
                if (ui.previewStatus instanceof HTMLElement && state.designerPreviewInFlight) {
                    ui.previewStatus.textContent = 'Sincronizando muestra...';
                }
            }, 180);
        }
        try {
            const payload = await fetchJson(urls.preview, {
                method: 'POST',
                payload: { config: safe },
                signal: abortController?.signal,
            });
            if (requestRevision !== state.designerConfigRevision) {
                state.designerPreviewQueued = true;
                if (ui.previewStatus instanceof HTMLElement) ui.previewStatus.textContent = 'Cambios locales pendientes...';
                return;
            }
            state.previewProduct = payload?.data?.product || null;
            state.previewLabel = payload?.data?.sample_label || state.previewLabel;
            state.designerPreviewLastAppliedSignature = signature;
            if (state.designerDrag) {
                state.designerPreviewQueued = true;
                if (ui.previewStatus instanceof HTMLElement) ui.previewStatus.textContent = 'Muestra lista al soltar';
            } else {
                renderDesignerStudioCanvas();
                syncDesignerStudioControls();
                if (ui.previewStatus instanceof HTMLElement) ui.previewStatus.textContent = 'Lienzo sincronizado';
            }
        } catch (error) {
            if (error?.name === 'AbortError') {
                return;
            }
            if (ui.previewStatus instanceof HTMLElement) ui.previewStatus.textContent = 'No se pudo sincronizar la muestra';
            toast('error', error instanceof Error ? error.message : 'No se pudo sincronizar la muestra.');
        } finally {
            if (statusTimer) window.clearTimeout(statusTimer);
            state.designerPreviewInFlight = false;
            state.designerPreviewAbortController = null;
            if (state.designerPreviewQueued) {
                const retryForce = state.designerPreviewForce;
                state.designerPreviewForce = false;
                window.setTimeout(() => {
                    refreshDesignerStudioPreview({ force: retryForce });
                }, 120);
            }
        }
    };
    const saveDesignerStudioConfig = async () => {
        if (!urls.save) return;
        const { config: safe } = designerTemplateContext(state.config);
        if (ui.saveBtn instanceof HTMLButtonElement) ui.saveBtn.disabled = true;
        try {
            const response = await fetchJson(urls.save, {
                method: 'PUT',
                payload: safe,
            });
            state.config = designerTemplateContext(response?.data || safe).config;
            renderDesignerStudioCanvas();
            syncDesignerStudioControls();
            toast('success', String(response?.message || 'Plantilla guardada.'));
            await refreshDesignerStudioPreview();
        } catch (error) {
            toast('error', error instanceof Error ? error.message : 'No se pudo guardar la plantilla.');
        } finally {
            if (ui.saveBtn instanceof HTMLButtonElement) ui.saveBtn.disabled = false;
        }
    };

    const selectedItemsPayload = () => {
        const items = [];
        state.selected.forEach((qty, id) => {
            const quantity = Number(qty || 0);
            if (quantity > 0) {
                items.push({ producto_id: Number(id), cantidad: quantity });
            }
        });
        return items;
    };

    const syncProductsSummary = (meta = state.productsMeta) => {
        if (currentTab !== 'productos') {
            return;
        }

        const selectedItems = selectedItemsPayload();
        const selectedCount = selectedItems.length;
        const totalLabels = selectedItems.reduce((sum, row) => sum + Number(row?.cantidad || 0), 0);
        const formatValue = String(ui.formatSelect?.value || 'a4').trim().toLowerCase();

        if (ui.productsTotal instanceof HTMLElement) {
            ui.productsTotal.textContent = String(Number(meta?.total || 0));
        }
        if (ui.productsSelected instanceof HTMLElement) {
            ui.productsSelected.textContent = String(selectedCount);
        }
        if (ui.productsLabelsTotal instanceof HTMLElement) {
            ui.productsLabelsTotal.textContent = String(totalLabels);
        }
        if (ui.productsFormatSummary instanceof HTMLElement) {
            ui.productsFormatSummary.textContent = buildFormatSummaryLabel(formatValue, state.config);
        }
    };

    const updateSelectedCount = () => {
        if (!ui.selectedCount) return;
        const selectedItems = selectedItemsPayload();
        const total = selectedItems.length;
        const labels = selectedItems.reduce((sum, row) => sum + Number(row?.cantidad || 0), 0);
        ui.selectedCount.textContent = total > 0
            ? `${total} productos / ${labels} etiquetas`
            : '0 seleccionados';
        syncProductsSummary();
    };

    const syncSelectionVisualState = () => {
        const entries = state.selected;
        root.querySelectorAll('.js-label-row-check').forEach((node) => {
            if (!(node instanceof HTMLInputElement)) return;
            const id = Number(node.dataset.id || 0);
            node.checked = entries.has(id);
        });
        root.querySelectorAll('.js-label-row-qty').forEach((node) => {
            if (!(node instanceof HTMLInputElement)) return;
            const id = Number(node.dataset.id || 0);
            const qty = Number(entries.get(id) || 1);
            node.value = String(qty);
            node.disabled = !entries.has(id);
        });
    };

    const paginationMarkup = (meta) => {
        const current = Number(meta?.current_page || 1);
        const last = Number(meta?.last_page || 1);
        if (last <= 1) return '';

        const pages = [];
        const start = Math.max(1, current - 2);
        const end = Math.min(last, current + 2);
        for (let i = start; i <= end; i += 1) {
            pages.push(`<button type="button" class="master-page-btn ${i === current ? 'is-active' : ''}" data-page="${i}">${i}</button>`);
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

    const renderProducts = (rows, meta) => {
        if (ui.tbody) {
            if (!rows.length) {
                ui.tbody.innerHTML = '<tr><td colspan="5" class="py-4 text-muted">No hay productos para etiquetas.</td></tr>';
            } else {
                ui.tbody.innerHTML = rows.map((row) => `
                    <tr>
                        <td>
                            <p class="mb-1 fw-semibold">${escapeHtml(row.nombre)}</p>
                            <small class="text-muted">SKU: ${escapeHtml(row.sku || '--')}</small>
                        </td>
                        <td>${escapeHtml(row.moneda)} ${escapeHtml(row.precio_label)}</td>
                        <td>${row.precio_ves_label ? `VES ${escapeHtml(row.precio_ves_label)}` : 'N/D'}</td>
                        <td class="text-center">
                            <input type="number" min="1" max="500" step="1" class="form-control form-control-sm js-label-row-qty" data-id="${Number(row.id)}" value="1" disabled>
                        </td>
                        <td class="text-end">
                            <input type="checkbox" class="form-check-input js-label-row-check" data-id="${Number(row.id)}" aria-label="Seleccionar producto">
                        </td>
                    </tr>
                `).join('');
            }
        }

        if (ui.mobile) {
            if (!rows.length) {
                ui.mobile.innerHTML = '<div class="products-mobile-empty">No hay productos para etiquetas.</div>';
            } else {
                ui.mobile.innerHTML = rows.map((row) => `
                    <article class="products-mobile-card inventario-etiquetas-mobile-card">
                        <p class="products-mobile-title mb-1">${escapeHtml(row.nombre)}</p>
                        <p class="products-mobile-meta mb-2"><i class="bi bi-upc-scan" aria-hidden="true"></i>${escapeHtml(row.sku || '--')}</p>
                        <div class="products-mobile-foot mb-2">
                            <span class="products-mobile-chip">${escapeHtml(row.moneda)} ${escapeHtml(row.precio_label)}</span>
                            <span class="products-mobile-chip">${row.precio_ves_label ? `VES ${escapeHtml(row.precio_ves_label)}` : 'N/D'}</span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <input type="number" min="1" max="500" step="1" class="form-control form-control-sm js-label-row-qty" data-id="${Number(row.id)}" value="1" disabled>
                            <input type="checkbox" class="form-check-input js-label-row-check" data-id="${Number(row.id)}" aria-label="Seleccionar producto">
                        </div>
                    </article>
                `).join('');
            }
        }

        if (ui.pagination) {
            ui.pagination.innerHTML = paginationMarkup(meta);
        }

        state.productsMeta = meta || {};
        syncSelectionVisualState();
        updateSelectedCount();
        syncProductsSummary(meta || {});
    };

    const loadProducts = async () => {
        if (!urls.products) return;
        if (ui.tbody) {
            ui.tbody.innerHTML = '<tr><td colspan="5" class="py-4 text-muted">Cargando productos...</td></tr>';
        }
        if (ui.mobile) {
            ui.mobile.innerHTML = '<div class="products-mobile-empty">Cargando productos...</div>';
        }
        try {
            const params = new URLSearchParams();
            params.set('page', String(state.productsPage));
            params.set('per_page', '16');
            if (state.productsSearch) {
                params.set('q', state.productsSearch);
            }
            const payload = await fetchJson(`${urls.products}?${params.toString()}`);
            const rows = Array.isArray(payload?.rows) ? payload.rows : [];
            state.lastProducts = rows;
            state.productsMeta = payload?.meta || {};
            renderProducts(rows, payload?.meta || {});
        } catch (error) {
            if (ui.tbody) {
                ui.tbody.innerHTML = `<tr><td colspan="5" class="py-4 text-danger">${escapeHtml(error instanceof Error ? error.message : 'Error cargando productos.')}</td></tr>`;
            }
            if (ui.mobile) {
                ui.mobile.innerHTML = `<div class="products-mobile-empty text-danger">${escapeHtml(error instanceof Error ? error.message : 'Error cargando productos.')}</div>`;
            }
            state.productsMeta = {};
            syncProductsSummary({});
            if (ui.pagination instanceof HTMLElement) {
                ui.pagination.innerHTML = '';
            }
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

    const isPhoneSizedDesignerViewport = () => {
        const viewportWidth = Number(window.innerWidth || document.documentElement?.clientWidth || 0);
        const viewportHeight = Number(window.innerHeight || document.documentElement?.clientHeight || 0);
        const shortSide = Math.min(viewportWidth || 0, viewportHeight || 0);
        const coarsePointer = window.matchMedia('(pointer: coarse)').matches || window.matchMedia('(hover: none)').matches;
        const touchPoints = Number(navigator.maxTouchPoints || navigator.msMaxTouchPoints || 0);
        return (coarsePointer || touchPoints > 0) && viewportWidth > 0 && viewportWidth <= 767 && shortSide > 0 && shortSide <= 768;
    };

    const syncSearchScannerAvailability = () => {
        const enabled = currentTab === 'productos' && isTouchTabletOrPhone();
        root.classList.toggle('is-search-scanner-enabled', enabled);
        if (ui.searchScanner instanceof HTMLButtonElement) {
            ui.searchScanner.disabled = !enabled;
            ui.searchScanner.setAttribute('aria-hidden', enabled ? 'false' : 'true');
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
            <option value="${escapeHtml(camera.deviceId)}">${escapeHtml(camera.label || `Camara ${index + 1}`)}</option>
        `).join('');
    };

    const applyScannedValue = (value) => {
        const scanned = String(value || '').trim();
        if (!scanned) return;

        playScannerSound('ok');
        if (ui.search instanceof HTMLInputElement) {
            ui.search.value = scanned;
            ui.search.dispatchEvent(new Event('input', { bubbles: true }));
            ui.search.dispatchEvent(new Event('change', { bubbles: true }));
        }

        setScannerStatus(`Codigo detectado para busqueda: ${scanned}`, 'success');
        toast('success', 'Codigo detectado para la busqueda de productos.');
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
            // Keep loop running
        }

        scanner.timer = window.setTimeout(scanFrameLoop, 260);
    };

    const startScanner = async () => {
        if (!(scanner.video instanceof HTMLVideoElement)) return;
        if (!navigator.mediaDevices?.getUserMedia) {
            setScannerStatus('Este navegador no soporta acceso a camara.', 'error');
            toast('error', 'Este navegador no soporta escaneo por camara.');
            return;
        }

        if (!scanner.detector) {
            setScannerStatus('Este navegador no soporta deteccion nativa de codigos.', 'error');
            toast('warning', 'Tu navegador no soporta BarcodeDetector. Puedes cargar imagen o escribir el codigo manual.');
            return;
        }

        stopScanner();

        try {
            const selectedCamera = scanner.camera instanceof HTMLSelectElement ? String(scanner.camera.value || '') : '';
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
            toast('error', 'No se pudo iniciar la camara para escanear.');
        }
    };

    const scanFileImage = async (file) => {
        if (!file) return;
        if (!scanner.detector) {
            toast('warning', 'Tu navegador no soporta deteccion desde imagen.');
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
                toast('warning', 'No se detecto codigo en la imagen seleccionada.');
                return;
            }

            const code = String(results[0]?.rawValue || '').trim();
            if (!code) {
                setScannerStatus('No se detecto ningun codigo en la imagen.', 'error');
                toast('warning', 'No se detecto codigo en la imagen seleccionada.');
                return;
            }

            applyScannedValue(code);
        } catch {
            setScannerStatus('No fue posible leer la imagen para escanear.', 'error');
            toast('error', 'Error leyendo la imagen de escaneo.');
        }
    };

    const sendPrintRequest = async (format, endpoint) => {
        const items = selectedItemsPayload();
        if (!items.length) {
            toast('warning', 'Selecciona al menos un producto para imprimir.');
            return null;
        }
        const baseConfig = state.config ? normalizeConfig(state.config) : defaultConfig();
        const payload = {
            formato: format,
            items,
            config: normalizeConfig({
                ...baseConfig,
                formato,
            }),
        };

        return endpoint(payload);
    };

    const openPendingBrowserPrintWindow = ({ title = 'Preparando impresion...' } = {}) => {
        const printWindow = window.open('', '_blank', 'width=900,height=700');
        if (!printWindow) {
            throw new Error('El navegador bloqueo la ventana de impresion. Permite popups para continuar.');
        }

        printWindow.document.open();
        printWindow.document.write(`<!doctype html><html lang="es"><head><meta charset="utf-8"><title>${escapeHtml(title)}</title><style>body{margin:0;font-family:Arial,sans-serif;background:#f8fafc;color:#0f172a;display:grid;place-items:center;min-height:100vh}.bis-print-loading{padding:1.25rem 1.4rem;border-radius:18px;border:1px solid #dbe5f4;background:#fff;box-shadow:0 18px 40px rgba(15,23,42,.12);font-weight:700}</style></head><body><div class="bis-print-loading">${escapeHtml(title)}</div></body></html>`);
        printWindow.document.close();

        return printWindow;
    };

    const waitForBrowserPrintAssets = async (printWindow) => {
        if (!printWindow || printWindow.closed) {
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

    const openBrowserPrintPreview = async (payload, { printImmediately = true, preparedWindow = null } = {}) => {
        const response = await fetch(urls.print, {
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
            throw new Error(String(data?.message || 'No se pudo generar la impresion A4.'));
        }

        const html = await response.text();
        const printWindow = preparedWindow || window.open('', '_blank', 'width=900,height=700');
        if (!printWindow) {
            throw new Error('El navegador bloqueo la ventana de impresion. Permite popups para continuar.');
        }
        printWindow.document.open();
        printWindow.document.write(html);
        printWindow.document.close();
        printWindow.focus();
        if (printImmediately) {
            await waitForBrowserPrintAssets(printWindow);
            printWindow.print();
        }
        return true;
    };

    const sendDirectThermalPrint = async (payload) => {
        const response = await fetch(urls.print, {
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
            throw new Error(String(data?.message || 'No se pudo enviar la impresion termica.'));
        }

        return data;
    };

    const printA4 = async () => {
        if (!urls.print) return;
        let preparedWindow = null;
        try {
            preparedWindow = openPendingBrowserPrintWindow({ title: 'Preparando hoja A4...' });
            const result = await sendPrintRequest('a4', async (payload) => {
                return openBrowserPrintPreview(payload, {
                    printImmediately: true,
                    preparedWindow,
                });
            });
            if (result) {
                toast('success', 'Vista A4 generada para impresion.');
            }
        } catch (error) {
            if (preparedWindow && !preparedWindow.closed) {
                preparedWindow.close();
            }
            toast('error', error instanceof Error ? error.message : 'No se pudo imprimir A4.');
        }
    };

    const printThermal = async () => {
        if (!urls.print) return;
        const format = String(ui.formatSelect?.value || 'thermal_58');
        const thermalFormat = format === 'thermal_80' ? 'thermal_80' : 'thermal_58';
        try {
            const result = await sendPrintRequest(thermalFormat, async (payload) => {
                return sendDirectThermalPrint(payload);
            });
            if (result) {
                toast('success', String(result?.message || 'Etiquetas enviadas a la impresora termica.'));
            }
        } catch (error) {
            toast('error', error instanceof Error ? error.message : 'No se pudo imprimir en termica.');
        }
    };

    const printDesignerTest = async () => {
        if (currentTab !== 'designer' || !urls.print) return;
        const currentConfig = ui.canvasSurface instanceof HTMLElement
            ? designerTemplateContext(state.config).config
            : normalizeConfig(readConfigFromForm());
        state.config = currentConfig;
        try {
            const preparedWindow = currentConfig.formato === 'a4'
                ? openPendingBrowserPrintWindow({ title: 'Preparando prueba A4...' })
                : null;

            if (!state.previewProduct?.id) {
                await refreshPreview();
            }

            const previewProductId = Number(state.previewProduct?.id || 0);
            if (previewProductId <= 0) {
                if (preparedWindow && !preparedWindow.closed) {
                    preparedWindow.close();
                }
                toast('warning', 'No hay un producto disponible para la prueba de impresion.');
                return;
            }

            const payload = {
                formato: currentConfig.formato,
                items: [{ producto_id: previewProductId, cantidad: 1 }],
                config: currentConfig,
            };

            if (currentConfig.formato === 'a4') {
                await openBrowserPrintPreview(payload, {
                    printImmediately: true,
                    preparedWindow,
                });
                toast('success', 'Prueba A4 abierta con el producto de muestra.');
                return;
            }

            const result = await sendDirectThermalPrint(payload);
            toast('success', String(result?.message || 'Prueba termica enviada a la impresora.'));
        } catch (error) {
            if (preparedWindow && !preparedWindow.closed) {
                preparedWindow.close();
            }
            toast('error', error instanceof Error ? error.message : 'No se pudo ejecutar la impresion de prueba.');
        }
    };

    const downloadPdf = async () => {
        if (!urls.pdf) return;
        const items = selectedItemsPayload();
        if (!items.length) {
            toast('warning', 'Selecciona al menos un producto para descargar PDF.');
            return;
        }

        try {
            const response = await fetch(urls.pdf, {
                method: 'POST',
                headers: {
                    Accept: 'application/pdf',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    items,
                    config: state.config || readConfigFromForm(),
                }),
            });

            if (!response.ok) {
                const data = await response.json().catch(() => ({}));
                throw new Error(String(data?.message || 'No se pudo generar el PDF.'));
            }

            const blob = await response.blob();
            const href = URL.createObjectURL(blob);
            const anchor = document.createElement('a');
            anchor.href = href;
            anchor.download = `inventario-etiquetas-${Date.now()}.pdf`;
            document.body.appendChild(anchor);
            anchor.click();
            anchor.remove();
            URL.revokeObjectURL(href);
            toast('success', 'PDF descargado correctamente.');
        } catch (error) {
            toast('error', error instanceof Error ? error.message : 'Error descargando PDF.');
        }
    };

    const bindDesignerEvents = () => {
        if (ui.fullscreenBtn instanceof HTMLButtonElement) {
            ui.fullscreenBtn.addEventListener('click', () => {
                const nextState = !state.fullscreen;
                if (requestParentFullscreenState(nextState)) {
                    setFullscreenState(nextState, { applyLocal: false });
                    return;
                }
                setFullscreenState(nextState);
            });
        }

        if (currentTab === 'designer' && ui.canvasSurface instanceof HTMLElement) {
            syncDesignerMobileGuard();
            ui.canvasSurface.addEventListener('contextmenu', (event) => {
                event.preventDefault();
            });
            ui.layerList?.addEventListener('contextmenu', (event) => {
                event.preventDefault();
            });
            const selectCanvasElement = (elementId, { toggle = false, additive = false } = {}) => {
                const targetId = String(elementId || '').trim();
                if (!targetId) {
                    designerSetSelection([]);
                    renderDesignerStudioCanvas();
                    syncDesignerStudioControls();
                    return;
                }
                if (toggle) {
                    designerToggleSelection(targetId);
                } else if (additive) {
                    designerSetSelection([...designerSelectedIds(), targetId], targetId);
                } else {
                    designerSetSelection([targetId], targetId);
                }
                renderDesignerStudioCanvas();
                syncDesignerStudioControls();
            };
            const updateSelectedElement = (mutator, { syncPreview = false, afterMutate = null } = {}) => {
                const selected = designerSelectedElement();
                if (!selected) return;
                designerSetConfig((draft) => {
                    const templateKey = String(draft?.designer?.active_template_key || designerTemplateKeyFromFormat(draft?.formato, draft?.layout?.thermal_orientation));
                    const template = draft?.designer?.templates?.[templateKey];
                    const element = (Array.isArray(template?.elements) ? template.elements : []).find((item) => item.id === selected.id);
                    if (!element) return draft;
                    mutator(element, template, templateKey, draft);
                    if (typeof afterMutate === 'function') {
                        afterMutate(draft, element, template, templateKey);
                    }
                    return draft;
                });
                renderDesignerStudioCanvas();
                syncDesignerStudioControls();
                if (syncPreview) designerSchedulePreviewSync();
            };
            const updateDesignerSelection = (mutator) => {
                const selectedIds = designerSelectedIds();
                if (!selectedIds.length) return;
                designerSetConfig((draft) => {
                    const templateKey = String(draft?.designer?.active_template_key || designerTemplateKeyFromFormat(draft?.formato, draft?.layout?.thermal_orientation));
                    const template = draft?.designer?.templates?.[templateKey];
                    const elements = Array.isArray(template?.elements) ? template.elements : [];
                    const selectedElements = elements.filter((element) => selectedIds.includes(String(element.id || '')));
                    if (!selectedElements.length) return draft;
                    mutator(selectedElements, template, templateKey, draft);
                    return draft;
                });
            };
            const getTouchPoint = (event, touchId = null) => {
                const lists = [
                    ...(event.touches ? Array.from(event.touches) : []),
                    ...(event.changedTouches ? Array.from(event.changedTouches) : []),
                ];
                if (!lists.length) return null;
                if (touchId === null) return lists[0];
                return lists.find((touch) => touch.identifier === touchId) || null;
            };
            const updateLayerDragHover = (clientX, clientY, pointerId = null, touchId = null) => {
                const drag = state.designerLayerDrag;
                if (!drag) return;
                if (typeof drag.pointerId === 'number' && drag.pointerId !== pointerId) return;
                if (drag.pointerId === null && drag.touchId !== null && drag.touchId !== touchId) return;

                clearDesignerLayerDropIndicators();
                const sourceNode = ui.layerList?.querySelector(`[data-element-id="${drag.elementId}"]`);
                if (sourceNode instanceof HTMLElement) {
                    sourceNode.classList.add('is-drag-source');
                }

                const hovered = document.elementFromPoint(clientX, clientY)?.closest?.('[data-element-id]');
                if (!(hovered instanceof HTMLElement) || hovered.dataset.elementId === drag.elementId) {
                    drag.targetId = null;
                    drag.placeAfter = false;
                    return;
                }

                const rect = hovered.getBoundingClientRect();
                const placeAfter = clientY > (rect.top + (rect.height / 2));
                hovered.classList.add(placeAfter ? 'is-drop-after' : 'is-drop-before');
                drag.targetId = String(hovered.dataset.elementId || '').trim() || null;
                drag.placeAfter = placeAfter;
            };
            const finishLayerSortDrag = (event = null) => {
                const drag = state.designerLayerDrag;
                if (!drag) return;
                try {
                    if (event && typeof drag.pointerId === 'number') {
                        ui.layerList?.releasePointerCapture?.(drag.pointerId);
                    }
                } catch {
                    // no-op
                }
                const targetId = drag.targetId;
                const placeAfter = Boolean(drag.placeAfter);
                state.designerLayerDrag = null;
                clearDesignerLayerDropIndicators();
                if (targetId) {
                    designerMoveLayerToTarget(drag.elementId, targetId, placeAfter);
                }
            };
            const startLayerSortDrag = (event, elementId) => {
                if (state.designerMobileBlocked) return;
                const targetId = String(elementId || '').trim();
                if (!targetId || !(ui.layerList instanceof HTMLElement)) return;
                const pointerId = typeof event.pointerId === 'number' ? event.pointerId : null;
                const touchId = Number.isInteger(event.touchId) ? event.touchId : null;
                state.designerLayerDrag = {
                    elementId: targetId,
                    pointerId,
                    touchId,
                    targetId: null,
                    placeAfter: false,
                };
                try {
                    if (pointerId !== null) {
                        ui.layerList.setPointerCapture?.(pointerId);
                    }
                } catch {
                    // no-op
                }
                updateLayerDragHover(Number(event.clientX || 0), Number(event.clientY || 0), pointerId, touchId);
                event.preventDefault?.();
            };
            const startPointerDrag = (event, elementId, mode, handle = '', selectionBox = false) => {
                const { template } = designerTemplateContext(state.config);
                const elements = Array.isArray(template?.elements) ? template.elements : [];
                const element = elements.find((item) => item.id === elementId) || null;
                if (!selectionBox && !element) return;
                const currentSelectedIds = designerSelectedIds();
                const activeSelectedIds = selectionBox
                    ? currentSelectedIds
                    : (currentSelectedIds.includes(String(elementId || '')) ? currentSelectedIds : [String(elementId || '')]);
                if (!selectionBox) {
                    designerSetSelection(activeSelectedIds, String(elementId || ''));
                }
                const selectedElements = elements.filter((item) => activeSelectedIds.includes(String(item.id || '')));
                const selectionBounds = designerSelectionBounds(selectedElements);
                if (!selectedElements.length || !selectionBounds) return;
                const draggableElements = selectedElements.filter((item) => !item.locked);
                if (!draggableElements.length && mode !== 'rotate') return;
                const groupMode = selectedElements.length > 1 && mode !== 'rotate';
                if (element?.locked && !groupMode && mode !== 'rotate') return;

                const rect = ui.canvasSurface.getBoundingClientRect();
                const anchorBounds = groupMode ? selectionBounds : {
                    x_mm: Number(element?.x_mm || 0),
                    y_mm: Number(element?.y_mm || 0),
                    width_mm: Number(element?.width_mm || 0),
                    height_mm: Number(element?.height_mm || 0),
                };
                const centerX = rect.left + designerMmToPx(Number(anchorBounds.x_mm || 0) + (Number(anchorBounds.width_mm || 0) / 2));
                const centerY = rect.top + designerMmToPx(Number(anchorBounds.y_mm || 0) + (Number(anchorBounds.height_mm || 0) / 2));
                state.designerDrag = {
                    mode,
                    handle,
                    pointerId: typeof event.pointerId === 'number' ? event.pointerId : null,
                    touchId: Number.isInteger(event.touchId) ? event.touchId : null,
                    elementId: String(elementId || ''),
                    selectedIds: activeSelectedIds,
                    groupMode,
                    startClientX: Number(event.clientX || 0),
                    startClientY: Number(event.clientY || 0),
                    origin: designerClone(element),
                    originElements: Object.fromEntries(selectedElements.map((item) => [String(item.id || ''), designerClone(item)])),
                    selectionBounds: designerClone(selectionBounds),
                    centerX,
                    centerY,
                    startAngle: Math.atan2(Number(event.clientY || 0) - centerY, Number(event.clientX || 0) - centerX),
                };
                try {
                    if (typeof event.pointerId === 'number') {
                        ui.canvasSurface.setPointerCapture?.(event.pointerId);
                    }
                } catch {
                    // no-op
                }
                event.preventDefault?.();
                renderDesignerStudioCanvas();
                syncDesignerStudioControls();
            };

            ui.templateButtons.forEach((button) => {
                if (!(button instanceof HTMLButtonElement)) return;
                button.addEventListener('click', () => {
                    designerSetConfig((draft) => {
                        draft.designer.active_template_key = String(button.dataset.templateKey || 'a4');
                        return draft;
                    });
                    renderDesignerStudioCanvas();
                    syncDesignerStudioControls();
                    designerSchedulePreviewSync();
                });
            });
            ui.templateInputs.forEach((input) => {
                if (!(input instanceof HTMLInputElement)) return;
                const apply = () => {
                    const [group, key] = String(input.dataset.field || '').split('.');
                    designerSetConfig((draft) => {
                        const templateKey = String(draft?.designer?.active_template_key || designerTemplateKeyFromFormat(draft?.formato, draft?.layout?.thermal_orientation));
                        const template = draft?.designer?.templates?.[templateKey];
                        if (!template) return draft;
                        const value = Number(input.value || 0);
                        if (group === 'surface_mm') {
                            template.surface_mm[key] = value;
                            template.surface_mm = designerSurfaceLimits(templateKey, template.surface_mm);
                            if (!template.printable_area_mm || typeof template.printable_area_mm !== 'object') {
                                template.printable_area_mm = designerPrintableArea(templateKey, template.surface_mm);
                            }
                        } else if (group === 'printable_area_mm') {
                            template.printable_area_mm[key] = value;
                        }
                        return draft;
                    });
                    renderDesignerStudioCanvas();
                    syncDesignerStudioControls();
                };
                input.addEventListener('input', apply);
                input.addEventListener('change', () => {
                    apply();
                    designerSchedulePreviewSync();
                });
            });
            ui.layoutInputs.forEach((input) => {
                if (!(input instanceof HTMLInputElement)) return;
                const apply = () => {
                    designerSetConfig((draft) => {
                        const field = String(input.dataset.field || '');
                        draft.layout[field] = field === 'columns'
                            ? Math.max(1, Math.round(Number(input.value || 1)))
                            : Number(input.value || 0);
                        return draft;
                    });
                    syncDesignerStudioControls();
                };
                input.addEventListener('input', apply);
                input.addEventListener('change', apply);
            });
            ui.contentToggles.forEach((input) => {
                if (!(input instanceof HTMLInputElement)) return;
                input.addEventListener('change', () => {
                    designerSetConfig((draft) => {
                        return designerApplyContentToggleToTemplate(draft, String(input.dataset.field || ''), input.checked);
                    });
                    renderDesignerStudioCanvas();
                    syncDesignerStudioControls();
                    designerSchedulePreviewSync();
                });
            });
            ui.contentInputs.forEach((input) => {
                const apply = () => {
                    designerSetConfig((draft) => {
                        draft.contenido[String(input.dataset.field || '')] = String(input.value || '');
                        return draft;
                    });
                    renderDesignerStudioCanvas();
                    syncDesignerStudioControls();
                };
                input.addEventListener('input', apply);
                input.addEventListener('change', () => {
                    apply();
                    designerSchedulePreviewSync();
                });
            });
            ui.elementInputs.forEach((input) => {
                const apply = () => {
                    updateSelectedElement((element) => {
                        const field = String(input.dataset.field || '');
                        if (field === 'text_align' || field === 'vertical_align') {
                            element[field] = String(input.value || (field === 'vertical_align' ? 'center' : 'left'));
                        } else {
                            element[field] = Number(input.value || 0);
                        }
                    });
                };
                input.addEventListener('input', apply);
                input.addEventListener('change', () => {
                    apply();
                    designerSchedulePreviewSync();
                });
            });
            ui.elementChecks.forEach((input) => {
                if (!(input instanceof HTMLInputElement)) return;
                input.addEventListener('change', () => {
                    updateSelectedElement((element) => {
                        const field = String(input.dataset.field || '');
                        element[field] = input.checked;
                    }, { syncPreview: true, afterMutate: (draft) => {
                        if (String(input.dataset.field || '') === 'visible') {
                            designerSyncContentVisibilityFromTemplate(draft);
                        }
                    } });
                });
            });
            if (ui.layerList instanceof HTMLElement) {
                ui.layerList.addEventListener('click', (event) => {
                    if (state.designerMobileBlocked || state.designerLayerDrag) return;
                    const target = event.target instanceof Element ? event.target.closest('[data-element-id]') : null;
                    if (!(target instanceof HTMLElement)) return;
                    const isMultiTap = state.designerMultiSelect || event.ctrlKey || event.metaKey || event.shiftKey;
                    selectCanvasElement(String(target.dataset.elementId || ''), { toggle: isMultiTap });
                });
                ui.layerList.addEventListener('pointerdown', (event) => {
                    if (state.designerMobileBlocked) return;
                    if (!(event.target instanceof Element)) return;
                    const grip = event.target.closest('[data-layer-grip="1"]');
                    if (!(grip instanceof HTMLElement)) return;
                    const item = grip.closest('[data-element-id]');
                    if (!(item instanceof HTMLElement)) return;
                    selectCanvasElement(String(item.dataset.elementId || ''));
                    startLayerSortDrag(event, String(item.dataset.elementId || ''));
                });
                ui.layerList.addEventListener('pointermove', (event) => {
                    if (!state.designerLayerDrag) return;
                    event.preventDefault();
                    updateLayerDragHover(event.clientX, event.clientY, event.pointerId, null);
                });
                ui.layerList.addEventListener('pointerup', finishLayerSortDrag);
                ui.layerList.addEventListener('pointercancel', finishLayerSortDrag);
                ui.layerList.addEventListener('lostpointercapture', finishLayerSortDrag);
                ui.layerList.addEventListener('touchstart', (event) => {
                    if (state.designerMobileBlocked) return;
                    if (!(event.target instanceof Element)) return;
                    const grip = event.target.closest('[data-layer-grip="1"]');
                    if (!(grip instanceof HTMLElement)) return;
                    const point = getTouchPoint(event);
                    const item = grip.closest('[data-element-id]');
                    if (!point || !(item instanceof HTMLElement)) return;
                    selectCanvasElement(String(item.dataset.elementId || ''));
                    startLayerSortDrag({
                        clientX: point.clientX,
                        clientY: point.clientY,
                        touchId: point.identifier,
                        preventDefault: () => event.preventDefault(),
                    }, String(item.dataset.elementId || ''));
                    event.preventDefault();
                }, { passive: false });
                ui.layerList.addEventListener('touchmove', (event) => {
                    const point = getTouchPoint(event, state.designerLayerDrag?.touchId ?? null);
                    if (!point || !state.designerLayerDrag) return;
                    event.preventDefault();
                    updateLayerDragHover(point.clientX, point.clientY, null, point.identifier);
                }, { passive: false });
                ui.layerList.addEventListener('touchend', finishLayerSortDrag, { passive: false });
                ui.layerList.addEventListener('touchcancel', finishLayerSortDrag, { passive: false });
            }
            if (ui.layerUp instanceof HTMLButtonElement) {
                ui.layerUp.addEventListener('click', () => {
                    if (state.designerMobileBlocked) return;
                    const selected = designerSelectedElement();
                    if (!selected) return;
                    designerSetConfig((draft) => {
                        const templateKey = String(draft?.designer?.active_template_key || designerTemplateKeyFromFormat(draft?.formato, draft?.layout?.thermal_orientation));
                        const template = draft?.designer?.templates?.[templateKey];
                        const items = Array.isArray(template?.elements) ? template.elements.sort((a, b) => (b.z_index - a.z_index)) : [];
                        const index = items.findIndex((item) => item.id === selected.id);
                        if (index > 0) {
                            const currentZ = items[index].z_index;
                            items[index].z_index = items[index - 1].z_index;
                            items[index - 1].z_index = currentZ;
                        }
                        return draft;
                    });
                    renderDesignerStudioCanvas();
                    syncDesignerStudioControls();
                    designerSchedulePreviewSync();
                });
            }
            if (ui.layerDown instanceof HTMLButtonElement) {
                ui.layerDown.addEventListener('click', () => {
                    if (state.designerMobileBlocked) return;
                    const selected = designerSelectedElement();
                    if (!selected) return;
                    designerSetConfig((draft) => {
                        const templateKey = String(draft?.designer?.active_template_key || designerTemplateKeyFromFormat(draft?.formato, draft?.layout?.thermal_orientation));
                        const template = draft?.designer?.templates?.[templateKey];
                        const items = Array.isArray(template?.elements) ? template.elements.sort((a, b) => (b.z_index - a.z_index)) : [];
                        const index = items.findIndex((item) => item.id === selected.id);
                        if (index >= 0 && index < items.length - 1) {
                            const currentZ = items[index].z_index;
                            items[index].z_index = items[index + 1].z_index;
                            items[index + 1].z_index = currentZ;
                        }
                        return draft;
                    });
                    renderDesignerStudioCanvas();
                    syncDesignerStudioControls();
                    designerSchedulePreviewSync();
                });
            }
            if (ui.zoomOut instanceof HTMLButtonElement) {
                ui.zoomOut.addEventListener('click', () => {
                    state.designerZoom = Math.max(0.55, Number((state.designerZoom - 0.1).toFixed(2)));
                    renderDesignerStudioCanvas();
                });
            }
            if (ui.zoomIn instanceof HTMLButtonElement) {
                ui.zoomIn.addEventListener('click', () => {
                    state.designerZoom = Math.min(2.4, Number((state.designerZoom + 0.1).toFixed(2)));
                    renderDesignerStudioCanvas();
                });
            }
            if (ui.zoomReset instanceof HTMLButtonElement) {
                ui.zoomReset.addEventListener('click', () => {
                    state.designerZoom = 1;
                    renderDesignerStudioCanvas();
                    centerDesignerCanvas();
                });
            }
            const centerDesignerCanvas = () => {
                if (!(ui.canvasViewport instanceof HTMLElement) || !(ui.canvasSurface instanceof HTMLElement)) return;
                ui.canvasViewport.scrollLeft = Math.max(0, (ui.canvasSurface.offsetWidth - ui.canvasViewport.clientWidth) / 2);
                ui.canvasViewport.scrollTop = Math.max(0, (ui.canvasSurface.offsetHeight - ui.canvasViewport.clientHeight) / 2);
            };
            const fitDesignerCanvas = () => {
                if (!(ui.canvasViewport instanceof HTMLElement)) return;
                const { template } = designerTemplateContext(state.config);
                const availableWidth = Math.max(220, ui.canvasViewport.clientWidth - 48);
                const availableHeight = Math.max(220, ui.canvasViewport.clientHeight - 48);
                const fit = Math.min(availableWidth / (Number(template.surface_mm?.width || 50) * 5), availableHeight / (Number(template.surface_mm?.height || 30) * 5));
                state.designerZoom = Number(numberClamp(fit, 0.55, 2.4, 1).toFixed(2));
                renderDesignerStudioCanvas();
                centerDesignerCanvas();
            };
            if (ui.zoomFit instanceof HTMLButtonElement) {
                ui.zoomFit.addEventListener('click', fitDesignerCanvas);
            }
            if (ui.centerCanvas instanceof HTMLButtonElement) {
                ui.centerCanvas.addEventListener('click', centerDesignerCanvas);
            }
            if (ui.snapToggle instanceof HTMLButtonElement) {
                ui.snapToggle.addEventListener('click', () => {
                    state.designerSnap = !state.designerSnap;
                    designerUpdateZoomUi();
                });
            }
            if (ui.multiselectToggle instanceof HTMLButtonElement) {
                ui.multiselectToggle.addEventListener('click', () => {
                    state.designerMultiSelect = !state.designerMultiSelect;
                    if (!state.designerMultiSelect && designerSelectedIds().length > 1) {
                        designerSetSelection([state.designerSelectedElementId || designerSelectedIds()[0] || null].filter(Boolean));
                    }
                    renderDesignerStudioCanvas();
                    syncDesignerStudioControls();
                });
            }
            if (ui.canvasSurface instanceof HTMLElement) {
                const handleDesignerDragMove = (clientX, clientY, pointerId = null, touchId = null) => {
                    if (!state.designerDrag) return;
                    const drag = state.designerDrag;
                    if (typeof drag.pointerId === 'number' && drag.pointerId !== pointerId) return;
                    if (drag.pointerId === null && drag.touchId !== null && drag.touchId !== touchId) return;
                    const dxMm = designerPxToMm(clientX - drag.startClientX);
                    const dyMm = designerPxToMm(clientY - drag.startClientY);
                    updateDesignerSelection((selectedElements) => {
                        if (drag.groupMode) {
                            const originBounds = drag.selectionBounds || designerSelectionBounds(selectedElements);
                            if (!originBounds) return;
                            if (drag.mode === 'move') {
                                selectedElements.forEach((element) => {
                                    const origin = drag.originElements?.[String(element.id || '')];
                                    if (!origin || element.locked) return;
                                    element.x_mm = designerSnapValue(Number(origin.x_mm || 0) + dxMm);
                                    element.y_mm = designerSnapValue(Number(origin.y_mm || 0) + dyMm);
                                });
                                return;
                            }
                            if (drag.mode === 'resize') {
                                let nextX = Number(originBounds.x_mm || 0);
                                let nextY = Number(originBounds.y_mm || 0);
                                let nextWidth = Number(originBounds.width_mm || 1);
                                let nextHeight = Number(originBounds.height_mm || 1);
                                if (drag.handle.includes('e')) nextWidth = Math.max(1, Number(originBounds.width_mm || 1) + dxMm);
                                if (drag.handle.includes('s')) nextHeight = Math.max(1, Number(originBounds.height_mm || 1) + dyMm);
                                if (drag.handle.includes('w')) {
                                    nextWidth = Math.max(1, Number(originBounds.width_mm || 1) - dxMm);
                                    nextX = Number(originBounds.x_mm || 0) + dxMm;
                                }
                                if (drag.handle.includes('n')) {
                                    nextHeight = Math.max(1, Number(originBounds.height_mm || 1) - dyMm);
                                    nextY = Number(originBounds.y_mm || 0) + dyMm;
                                }
                                const scaleX = nextWidth / Math.max(1, Number(originBounds.width_mm || 1));
                                const scaleY = nextHeight / Math.max(1, Number(originBounds.height_mm || 1));
                                selectedElements.forEach((element) => {
                                    const origin = drag.originElements?.[String(element.id || '')];
                                    if (!origin || element.locked) return;
                                    const relativeX = Number(origin.x_mm || 0) - Number(originBounds.x_mm || 0);
                                    const relativeY = Number(origin.y_mm || 0) - Number(originBounds.y_mm || 0);
                                    element.x_mm = designerSnapValue(nextX + (relativeX * scaleX));
                                    element.y_mm = designerSnapValue(nextY + (relativeY * scaleY));
                                    element.width_mm = designerSnapValue(Math.max(1, Number(origin.width_mm || 1) * scaleX));
                                    element.height_mm = designerSnapValue(Math.max(1, Number(origin.height_mm || 1) * scaleY));
                                });
                            }
                            return;
                        }

                        const [element] = selectedElements;
                        if (!element) return;
                        if (drag.mode === 'move') {
                            element.x_mm = designerSnapValue(Number(drag.origin.x_mm || 0) + dxMm);
                            element.y_mm = designerSnapValue(Number(drag.origin.y_mm || 0) + dyMm);
                            return;
                        }
                        if (drag.mode === 'resize') {
                            let nextX = Number(drag.origin.x_mm || 0);
                            let nextY = Number(drag.origin.y_mm || 0);
                            let nextWidth = Number(drag.origin.width_mm || 0);
                            let nextHeight = Number(drag.origin.height_mm || 0);
                            if (drag.handle.includes('e')) nextWidth = Math.max(1, Number(drag.origin.width_mm || 0) + dxMm);
                            if (drag.handle.includes('s')) nextHeight = Math.max(1, Number(drag.origin.height_mm || 0) + dyMm);
                            if (drag.handle.includes('w')) {
                                nextWidth = Math.max(1, Number(drag.origin.width_mm || 0) - dxMm);
                                nextX = Number(drag.origin.x_mm || 0) + dxMm;
                            }
                            if (drag.handle.includes('n')) {
                                nextHeight = Math.max(1, Number(drag.origin.height_mm || 0) - dyMm);
                                nextY = Number(drag.origin.y_mm || 0) + dyMm;
                            }
                            element.x_mm = designerSnapValue(nextX);
                            element.y_mm = designerSnapValue(nextY);
                            element.width_mm = designerSnapValue(nextWidth);
                            element.height_mm = designerSnapValue(nextHeight);
                            return;
                        }
                        if (drag.mode === 'rotate') {
                            const currentAngle = Math.atan2(clientY - drag.centerY, clientX - drag.centerX);
                            const delta = (currentAngle - drag.startAngle) * (180 / Math.PI);
                            element.rotation_deg = Math.round(Number(drag.origin.rotation_deg || 0) + delta);
                        }
                    });
                    renderDesignerStudioCanvas();
                };
                const finishDrag = (event = null) => {
                    if (!state.designerDrag) return;
                    try {
                        if (event && typeof state.designerDrag.pointerId === 'number') {
                            ui.canvasSurface.releasePointerCapture?.(state.designerDrag.pointerId);
                        }
                    } catch {
                        // no-op
                    }
                    state.designerDrag = null;
                    syncDesignerStudioControls();
                    designerSchedulePreviewSync();
                };
                ui.canvasSurface.addEventListener('click', (event) => {
                    if (state.designerMobileBlocked) return;
                    const selectionNode = event.target instanceof Element ? event.target.closest('[data-selection-box="1"]') : null;
                    if (selectionNode instanceof HTMLElement) {
                        return;
                    }
                    const target = event.target instanceof Element ? event.target.closest('[data-element-id]') : null;
                    if (!(target instanceof HTMLElement)) {
                        selectCanvasElement(null);
                    }
                });
                ui.canvasSurface.addEventListener('touchstart', (event) => {
                    if (state.designerMobileBlocked) return;
                    const point = getTouchPoint(event);
                    if (!point) return;
                    state.designerSuppressPointerTouchUntil = Date.now() + 700;
                    event.preventDefault();
                    const selectionNode = event.target instanceof Element ? event.target.closest('[data-selection-box="1"]') : null;
                    const selectionHandleNode = event.target instanceof Element ? event.target.closest('[data-selection-box="1"][data-handle]') : null;
                    if (selectionNode instanceof HTMLElement) {
                        const handle = selectionHandleNode instanceof HTMLElement ? String(selectionHandleNode.dataset.handle || '') : '';
                        startPointerDrag({
                            clientX: point.clientX,
                            clientY: point.clientY,
                            touchId: point.identifier,
                            preventDefault: () => event.preventDefault(),
                        }, String(state.designerSelectedElementId || designerSelectedIds()[0] || ''), handle ? 'resize' : 'move', handle, true);
                        return;
                    }
                    const elementNode = event.target instanceof Element ? event.target.closest('[data-element-id]') : null;
                    if (!(elementNode instanceof HTMLElement)) {
                        selectCanvasElement(null);
                        return;
                    }
                    const elementId = String(elementNode.dataset.elementId || '');
                    if (state.designerMultiSelect && !designerIsElementSelected(elementId)) {
                        selectCanvasElement(elementId, { toggle: true });
                        return;
                    }
                    const handleNode = event.target instanceof Element ? event.target.closest('[data-handle]') : null;
                    const handle = handleNode instanceof HTMLElement ? String(handleNode.dataset.handle || '') : '';
                    const mode = handle === 'rotate' ? 'rotate' : (handle ? 'resize' : 'move');
                    startPointerDrag({
                        clientX: point.clientX,
                        clientY: point.clientY,
                        touchId: point.identifier,
                        preventDefault: () => event.preventDefault(),
                    }, elementId, mode, handle);
                }, { passive: false });
                ui.canvasSurface.addEventListener('pointerdown', (event) => {
                    if (state.designerMobileBlocked) return;
                    if (event.pointerType === 'touch' && Date.now() <= state.designerSuppressPointerTouchUntil) {
                        return;
                    }
                    if (event.pointerType === 'touch') {
                        event.preventDefault();
                    }
                    const selectionNode = event.target instanceof Element ? event.target.closest('[data-selection-box="1"]') : null;
                    const selectionHandleNode = event.target instanceof Element ? event.target.closest('[data-selection-box="1"][data-handle]') : null;
                    if (selectionNode instanceof HTMLElement) {
                        const handle = selectionHandleNode instanceof HTMLElement ? String(selectionHandleNode.dataset.handle || '') : '';
                        startPointerDrag(event, String(state.designerSelectedElementId || designerSelectedIds()[0] || ''), handle ? 'resize' : 'move', handle, true);
                        return;
                    }
                    const elementNode = event.target instanceof Element ? event.target.closest('[data-element-id]') : null;
                    if (!(elementNode instanceof HTMLElement)) return;
                    const elementId = String(elementNode.dataset.elementId || '');
                    const isMultiTap = state.designerMultiSelect || event.ctrlKey || event.metaKey || event.shiftKey;
                    if (isMultiTap && !designerIsElementSelected(elementId)) {
                        selectCanvasElement(elementId, { toggle: true });
                        return;
                    }
                    const handleNode = event.target instanceof Element ? event.target.closest('[data-handle]') : null;
                    const handle = handleNode instanceof HTMLElement ? String(handleNode.dataset.handle || '') : '';
                    const mode = handle === 'rotate' ? 'rotate' : (handle ? 'resize' : 'move');
                    startPointerDrag(event, elementId, mode, handle);
                });
                ui.canvasSurface.addEventListener('pointermove', (event) => {
                    if (state.designerMobileBlocked) return;
                    event.preventDefault();
                    handleDesignerDragMove(event.clientX, event.clientY, event.pointerId, null);
                });
                ui.canvasSurface.addEventListener('touchmove', (event) => {
                    if (state.designerMobileBlocked) return;
                    const point = getTouchPoint(event, state.designerDrag?.touchId ?? null);
                    if (!point) return;
                    event.preventDefault();
                    handleDesignerDragMove(point.clientX, point.clientY, null, point.identifier);
                }, { passive: false });
                ui.canvasSurface.addEventListener('pointerup', finishDrag);
                ui.canvasSurface.addEventListener('pointercancel', finishDrag);
                ui.canvasSurface.addEventListener('lostpointercapture', finishDrag);
                ui.canvasSurface.addEventListener('touchend', finishDrag, { passive: false });
                ui.canvasSurface.addEventListener('touchcancel', finishDrag, { passive: false });
                ui.canvasSurface.addEventListener('keydown', (event) => {
                    if (state.designerMobileBlocked) return;
                    const selected = designerSelectedElements();
                    if (!selected.length || selected.every((element) => element.locked)) return;
                    const step = event.shiftKey ? 5 : 1;
                    const horizontal = event.key === 'ArrowLeft' ? -step : (event.key === 'ArrowRight' ? step : 0);
                    const vertical = event.key === 'ArrowUp' ? -step : (event.key === 'ArrowDown' ? step : 0);
                    if (!horizontal && !vertical) return;
                    event.preventDefault();
                    updateDesignerSelection((selectedElements) => {
                        selectedElements.forEach((element) => {
                            if (element.locked) return;
                            element.x_mm = Number(element.x_mm || 0) + horizontal;
                            element.y_mm = Number(element.y_mm || 0) + vertical;
                        });
                    });
                    renderDesignerStudioCanvas();
                    syncDesignerStudioControls();
                    designerSchedulePreviewSync();
                });
            }
            if (ui.saveBtn instanceof HTMLButtonElement) ui.saveBtn.addEventListener('click', () => {
                if (state.designerMobileBlocked) return;
                saveConfig();
            });
            if (ui.testPrintBtn instanceof HTMLButtonElement) ui.testPrintBtn.addEventListener('click', () => {
                if (state.designerMobileBlocked) return;
                printDesignerTest();
            });
            if (ui.refreshBtn instanceof HTMLButtonElement) ui.refreshBtn.addEventListener('click', () => loadConfig());
            return;
        }

        if (!ui.form) return;
        const schedulePreviewRefresh = () => {
            if (state.previewDebounce) {
                window.clearTimeout(state.previewDebounce);
            }
            state.previewDebounce = window.setTimeout(() => {
                state.config = normalizeConfig(readConfigFromForm());
                updateFormLayoutState(state.config);
                syncDesignerSummary(state.config);
                refreshPreview();
            }, 250);
        };

        const applyThermalPresetFromSelection = () => {
            const currentConfig = normalizeConfig(readConfigFromForm());
            if (!isThermalFormat(currentConfig.formato)) {
                state.config = currentConfig;
                updateFormLayoutState(currentConfig);
                syncDesignerSummary(currentConfig);
                schedulePreviewRefresh();
                return;
            }

            const nextConfig = normalizeConfig({
                ...currentConfig,
                layout: {
                    ...currentConfig.layout,
                    ...resolveThermalPreset(currentConfig.formato, currentConfig.layout?.thermal_orientation),
                    thermal_orientation: currentConfig.layout?.thermal_orientation || 'horizontal',
                },
            });
            nextConfig.layout.price_size_pt = Math.min(resolvePriceSizeMax(nextConfig), Number(nextConfig.layout?.price_size_pt || 0));
            state.config = nextConfig;
            applyConfigToForm(nextConfig);
            schedulePreviewRefresh();
        };

        ui.inputs.forEach((input) => {
            const fieldName = String(input?.getAttribute?.('name') || '').trim();
            const handleMutation = () => {
                if (fieldName === 'formato' || fieldName === 'thermal_orientation') {
                    applyThermalPresetFromSelection();
                    return;
                }
                schedulePreviewRefresh();
            };

            if (input instanceof HTMLSelectElement) {
                input.addEventListener('change', handleMutation);
                return;
            }

            input.addEventListener('input', handleMutation);
            input.addEventListener('change', handleMutation);
        });

        if (ui.saveBtn instanceof HTMLButtonElement) {
            ui.saveBtn.addEventListener('click', () => {
                state.config = readConfigFromForm();
                saveConfig();
            });
        }
        if (ui.testPrintBtn instanceof HTMLButtonElement) {
            ui.testPrintBtn.addEventListener('click', () => {
                printDesignerTest();
            });
        }
        if (ui.refreshBtn instanceof HTMLButtonElement) {
            ui.refreshBtn.addEventListener('click', () => {
                loadConfig();
            });
        }
    };

    const bindProductsEvents = () => {
        if (ui.search instanceof HTMLInputElement) {
            ui.search.addEventListener('input', () => {
                if (state.productSearchDebounce) {
                    window.clearTimeout(state.productSearchDebounce);
                }
                state.productSearchDebounce = window.setTimeout(() => {
                    state.productsSearch = String(ui.search?.value || '').trim();
                    state.productsPage = 1;
                    loadProducts();
                }, 260);
            });
        }

        if (ui.formatSelect instanceof HTMLSelectElement) {
            ui.formatSelect.addEventListener('change', () => {
                if (state.config) {
                    state.config = normalizeConfig({
                        ...state.config,
                        formato: String(ui.formatSelect?.value || state.config.formato || 'a4'),
                    });
                }
                syncProductsSummary();
            });
        }

        if (ui.productsRefresh instanceof HTMLButtonElement) {
            ui.productsRefresh.addEventListener('click', () => loadProducts());
        }
        if (ui.printA4 instanceof HTMLButtonElement) {
            ui.printA4.addEventListener('click', () => printA4());
        }
        if (ui.printThermal instanceof HTMLButtonElement) {
            ui.printThermal.addEventListener('click', () => printThermal());
        }
        if (ui.downloadPdf instanceof HTMLButtonElement) {
            ui.downloadPdf.addEventListener('click', () => downloadPdf());
        }
        if (ui.searchScanner instanceof HTMLButtonElement) {
            ui.searchScanner.addEventListener('click', () => {
                if (!scannerModal || ui.searchScanner.disabled) return;
                setScannerStatus('Escaneo activo para busqueda de productos.');
                scannerModal.show();
            });
        }

        root.addEventListener('change', (event) => {
            const target = event.target instanceof HTMLElement ? event.target : null;
            if (!target) return;

            if (target.classList.contains('js-label-row-check') && target instanceof HTMLInputElement) {
                const id = Number(target.dataset.id || 0);
                if (id <= 0) return;
                if (target.checked) {
                    const qtyInput = root.querySelector(`.js-label-row-qty[data-id="${id}"]`);
                    const qty = Number(qtyInput?.value || 1);
                    state.selected.set(id, Math.max(1, Math.round(qty || 1)));
                } else {
                    state.selected.delete(id);
                }
                syncSelectionVisualState();
                updateSelectedCount();
                return;
            }

            if (target.classList.contains('js-label-row-qty') && target instanceof HTMLInputElement) {
                const id = Number(target.dataset.id || 0);
                if (id <= 0 || !state.selected.has(id)) return;
                const qty = Math.max(1, Math.min(500, Math.round(Number(target.value || 1))));
                state.selected.set(id, qty);
                syncSelectionVisualState();
                updateSelectedCount();
            }
        });

        if (ui.pagination instanceof HTMLElement) {
            ui.pagination.addEventListener('click', (event) => {
                const target = event.target instanceof Element ? event.target.closest('[data-page]') : null;
                if (!(target instanceof HTMLElement)) return;
                const page = Number(target.dataset.page || 0);
                if (!Number.isInteger(page) || page <= 0 || page === state.productsPage) return;
                state.productsPage = page;
                loadProducts();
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

        window.addEventListener('resize', syncSearchScannerAvailability);
        window.addEventListener('orientationchange', syncSearchScannerAvailability);
    };

    const loadConfig = async () => {
        if (!urls.config) return;
        try {
            const payload = await fetchJson(urls.config);
            state.config = normalizeConfig(payload?.data || defaultConfig());
            if (currentTab === 'designer' && ui.canvasSurface instanceof HTMLElement) {
                state.config = designerTemplateContext(state.config).config;
                renderDesignerStudioCanvas();
                syncDesignerStudioControls();
            } else {
                applyConfigToForm(state.config);
                updateFormLayoutState(state.config);
            }
            if (ui.formatSelect instanceof HTMLSelectElement) {
                ui.formatSelect.value = String(state.config.formato || 'a4');
            }
            if (currentTab !== 'designer' || !(ui.canvasSurface instanceof HTMLElement)) {
                syncDesignerSummary(state.config);
            }
            syncProductsSummary();
            if (currentTab === 'designer') {
                refreshPreview();
            }
        } catch (error) {
            toast('error', error instanceof Error ? error.message : 'No se pudo cargar la configuracion de etiquetas.');
        }
    };

    const initializeModule = async () => {
        root.classList.toggle('is-designer-tab', currentTab === 'designer');
        root.classList.toggle('is-products-tab', currentTab === 'productos');
        syncFullscreenButton();
        syncSearchScannerAvailability();
        if (currentTab === 'designer') {
            syncDesignerMobileGuard();
            window.addEventListener('resize', syncDesignerMobileGuard);
            window.addEventListener('orientationchange', syncDesignerMobileGuard);
        }

        await loadConfig();
        bindDesignerEvents();
        bindProductsEvents();

        if (currentTab === 'productos') {
            loadProducts();
        }
    };

    window.addEventListener('message', (event) => {
        if (event.origin !== window.location.origin) return;
        const payload = event.data && typeof event.data === 'object' ? event.data : null;
        if (!payload || payload.type !== frameShellFullscreenStateType) return;
        setFullscreenState(Boolean(payload.active), { applyLocal: false });
    });

    window.addEventListener('pagehide', () => {
        if (!state.fullscreen) return;
        if (requestParentFullscreenState(false)) {
            setFullscreenState(false, { applyLocal: false });
            return;
        }
        setFullscreenState(false);
    });

    initializeModule();
};

initInventarioEtiquetasModule(document);
document.addEventListener('inventario:tab-mounted', (event) => {
    initInventarioEtiquetasModule(event?.detail?.container || document);
});
