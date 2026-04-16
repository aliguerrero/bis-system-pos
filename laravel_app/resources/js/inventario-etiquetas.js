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
                    label_width_mm: 62,
                    label_height_mm: 54,
                    margin_top_mm: 2,
                    margin_right_mm: 2,
                    margin_bottom_mm: 2,
                    margin_left_mm: 2,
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
                    label_width_mm: 54,
                    label_height_mm: 48,
                    margin_top_mm: 2,
                    margin_right_mm: 2,
                    margin_bottom_mm: 2,
                    margin_left_mm: 2,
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
                    label_width_mm: 82,
                    label_height_mm: 76,
                    margin_top_mm: 2,
                    margin_right_mm: 2,
                    margin_bottom_mm: 2,
                    margin_left_mm: 2,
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
                    label_width_mm: 76,
                    label_height_mm: 60,
                    margin_top_mm: 2,
                    margin_right_mm: 2,
                    margin_bottom_mm: 2,
                    margin_left_mm: 2,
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
            return config;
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

    const openBrowserPrintPreview = async (payload, { printImmediately = true } = {}) => {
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
        const printWindow = window.open('', '_blank', 'noopener,noreferrer,width=900,height=700');
        if (!printWindow) {
            throw new Error('El navegador bloqueo la ventana de impresion. Permite popups para continuar.');
        }
        printWindow.document.open();
        printWindow.document.write(html);
        printWindow.document.close();
        printWindow.focus();
        if (printImmediately) {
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
        try {
            const result = await sendPrintRequest('a4', async (payload) => {
                return openBrowserPrintPreview(payload, { printImmediately: true });
            });
            if (result) {
                toast('success', 'Vista A4 generada para impresion.');
            }
        } catch (error) {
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
        const currentConfig = normalizeConfig(readConfigFromForm());
        state.config = currentConfig;
        updateFormLayoutState(currentConfig);

        if (!state.previewProduct?.id) {
            await refreshPreview();
        }

        const previewProductId = Number(state.previewProduct?.id || 0);
        if (previewProductId <= 0) {
            toast('warning', 'No hay un producto disponible para la prueba de impresion.');
            return;
        }

        const payload = {
            formato: currentConfig.formato,
            items: [{ producto_id: previewProductId, cantidad: 1 }],
            config: currentConfig,
        };

        try {
            if (currentConfig.formato === 'a4') {
                await openBrowserPrintPreview(payload, { printImmediately: true });
                toast('success', 'Prueba A4 abierta con el producto de muestra.');
                return;
            }

            const result = await sendDirectThermalPrint(payload);
            toast('success', String(result?.message || 'Prueba termica enviada a la impresora.'));
        } catch (error) {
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
            applyConfigToForm(state.config);
            updateFormLayoutState(state.config);
            if (ui.formatSelect instanceof HTMLSelectElement) {
                ui.formatSelect.value = String(state.config.formato || 'a4');
            }
            syncDesignerSummary(state.config);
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
