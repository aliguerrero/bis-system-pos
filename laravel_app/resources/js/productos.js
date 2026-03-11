import { playScannerSound } from './scanner-sound';

const root = document.getElementById('productos-app');

if (root) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const defaultImageUrl = String(root.dataset.defaultImageUrl || '');
    const urls = {
        list: String(root.dataset.listUrl || ''),
        options: String(root.dataset.optionsUrl || ''),
        show: String(root.dataset.showUrlTemplate || ''),
        store: String(root.dataset.storeUrl || ''),
        update: String(root.dataset.updateUrlTemplate || ''),
        destroy: String(root.dataset.deleteUrlTemplate || ''),
    };

    const ui = {
        search: root.querySelector('.js-products-search'),
        refresh: root.querySelector('.js-products-refresh'),
        create: root.querySelector('.js-products-create'),
        tbody: root.querySelector('.js-products-tbody'),
        mobileCards: root.querySelector('.js-products-mobile-cards'),
        pagination: root.querySelector('.js-products-pagination'),
    };

    const modalEl = document.getElementById('productoModal');
    const modal = modalEl ? new bootstrap.Modal(modalEl) : null;
    const scannerModalEl = document.getElementById('productoScannerModal');
    const scannerModal = scannerModalEl ? new bootstrap.Modal(scannerModalEl) : null;
    const viewModalEl = document.getElementById('productoVistaModal');
    const viewModal = viewModalEl ? new bootstrap.Modal(viewModalEl) : null;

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
    };

    const state = {
        page: 1,
        search: '',
        requestToken: 0,
        searchTimeout: null,
        rows: new Map(),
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
    };

    const alerts = () => window.BISAlerts || null;
    const notify = (type, message) => {
        if (!message) return;
        const alertApi = alerts();
        if (alertApi?.toast) {
            alertApi.toast(type, message);
        }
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

    const e = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const routeWithId = (template, id) => String(template || '').replace('__id__', String(id));

    const setTableLoading = () => {
        if (ui.tbody) {
            ui.tbody.innerHTML = '<tr><td colspan="7" class="py-4 text-muted">Cargando productos...</td></tr>';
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

    const renderCards = (rows) => {
        if (!ui.mobileCards) return;
        if (!rows.length) {
            ui.mobileCards.innerHTML = '<div class="products-mobile-empty">No hay productos registrados.</div>';
            return;
        }

        ui.mobileCards.innerHTML = rows.map((row) => {
            const stockStateClass = row.stock_estado === 'agotado'
                ? 'is-stock-out'
                : row.stock_estado === 'bajo_minimo'
                    ? 'is-stock-low'
                    : '';
            return `
            <article class="products-mobile-card ${stockStateClass}">
                <div class="products-mobile-card-head">
                    <span class="master-code-chip"><i class="bi bi-upc-scan" aria-hidden="true"></i>${e(row.sku)}</span>
                    <span class="table-status ${row.activo ? 'is-success' : 'is-neutral'}">${e(row.estado)}</span>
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
                    <button type="button" class="btn btn-sm master-action-btn js-product-view" data-id="${row.id}" title="Ver detalle" aria-label="Ver detalle">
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
    };

    const renderTable = (rows) => {
        if (!ui.tbody) return;
        if (!rows.length) {
            ui.tbody.innerHTML = '<tr><td colspan="7" class="py-4 text-muted">No hay productos registrados.</td></tr>';
            return;
        }

        ui.tbody.innerHTML = rows.map((row) => {
            const stockStateClass = row.stock_estado === 'agotado'
                ? 'is-stock-out'
                : row.stock_estado === 'bajo_minimo'
                    ? 'is-stock-low'
                    : '';
            return `
            <tr class="${stockStateClass}">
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
                <td><span class="table-status ${row.activo ? 'is-success' : 'is-neutral'}">${e(row.estado)}</span></td>
                <td class="text-end master-actions-col">
                    <button type="button" class="btn btn-sm master-action-btn js-product-view" data-id="${row.id}" title="Ver detalle" aria-label="Ver detalle">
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
    };

    const loadProducts = async () => {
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
            renderCards(rows);
            renderTable(rows);

            if (ui.pagination) {
                ui.pagination.innerHTML = paginationMarkup(payload.pagination);
            }
        } catch {
            if (ui.tbody) {
                ui.tbody.innerHTML = '<tr><td colspan="7" class="py-4 text-danger">Error cargando productos.</td></tr>';
            }
            if (ui.mobileCards) {
                ui.mobileCards.innerHTML = '<div class="products-mobile-empty text-danger">Error cargando productos.</div>';
            }
            if (ui.pagination) {
                ui.pagination.innerHTML = '';
            }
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

    const fillCurrencyOptions = (selectedCode = 'VES') => {
        if (!(form.moneda instanceof HTMLSelectElement)) return;
        const rows = Array.isArray(state.options.monedas) ? state.options.monedas : [];
        if (!rows.length) {
            form.moneda.innerHTML = '<option value="VES">VES</option>';
            form.moneda.value = 'VES';
            return;
        }

        form.moneda.innerHTML = rows.map((item) => {
            const code = String(item.codigo || item.label || '').toUpperCase();
            const selected = code === String(selectedCode || 'VES').toUpperCase() ? 'selected' : '';
            return `<option value="${e(code)}" ${selected}>${e(code)}</option>`;
        }).join('');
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

    const numberDecimalsFromStep = (stepValue) => {
        const raw = String(stepValue || '').trim();
        if (raw === '' || raw.toLowerCase() === 'any') {
            return 0;
        }
        if (!raw.includes('.')) {
            return 0;
        }
        return raw.split('.').pop()?.length || 0;
    };

    const zeroValueForInput = (input) => {
        const decimals = numberDecimalsFromStep(input.step);
        return decimals > 0 ? Number(0).toFixed(decimals) : '0';
    };

    const attachPointerAutoClearNumberInput = (input) => {
        if (!(input instanceof HTMLInputElement)) return;
        if (input.type !== 'number' || input.readOnly || input.disabled) return;

        let pointerTriggered = false;

        const markPointer = () => {
            pointerTriggered = true;
        };

        input.addEventListener('pointerdown', markPointer);
        input.addEventListener('touchstart', markPointer, { passive: true });

        input.addEventListener('focus', () => {
            if (!pointerTriggered) {
                return;
            }
            pointerTriggered = false;
            input.value = '';
            input.dispatchEvent(new Event('input', { bubbles: true }));
        });

        input.addEventListener('blur', () => {
            pointerTriggered = false;
            if (String(input.value || '').trim() !== '') {
                return;
            }

            input.value = zeroValueForInput(input);
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });
    };

    const formatMoney = (value, decimals = 2) => Number(value || 0).toLocaleString('es-VE', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    });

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
                    <input type="number" step="0.0001" min="0.0001" class="form-control js-producto-comp-cantidad" value="${e(data.cantidad ?? '')}" placeholder="1.0000">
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
            : [{ codigo: 'USD', label: 'USD' }];
        return rows.map((item) => {
            const code = String(item.codigo || item.label || 'USD').toUpperCase();
            const selected = code === String(selectedCode || 'USD').toUpperCase() ? 'selected' : '';
            return `<option value="${e(code)}" ${selected}>${e(code)}</option>`;
        }).join('');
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
                        ${proveedorCurrencyOptions(data.moneda ?? 'USD')}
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
                moneda: 'USD',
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
                        step="0.0001"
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
        if (form.costoBase instanceof HTMLInputElement) form.costoBase.value = '0.0000';
        if (form.margenGanancia instanceof HTMLInputElement) form.margenGanancia.value = '0.00';
        if (form.redondear instanceof HTMLInputElement) form.redondear.checked = false;
        if (form.redondeoPrecision instanceof HTMLSelectElement) form.redondeoPrecision.value = '0.01';
        if (form.precioBase instanceof HTMLInputElement) form.precioBase.value = '0.0000';
        if (form.stockMin instanceof HTMLInputElement) form.stockMin.value = '0.0000';
        if (form.stockMax instanceof HTMLInputElement) form.stockMax.value = '';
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

        fillSelectOptions(form.categoria, state.options.categorias, null, 'Sin categoria');
        fillSelectOptions(form.impuesto, state.options.impuestos, null, 'Sin impuesto');
        fillUnitOptions('UND');
        fillCurrencyOptions('VES');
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
            if (form.costoBase instanceof HTMLInputElement) form.costoBase.value = String(data.costo_base || '0.0000');
            if (form.margenGanancia instanceof HTMLInputElement) form.margenGanancia.value = String(data.margen_ganancia_pct || '0.0000');
            if (form.redondear instanceof HTMLInputElement) form.redondear.checked = Boolean(data.redondear_precio);
            if (form.redondeoPrecision instanceof HTMLSelectElement) form.redondeoPrecision.value = String(data.redondeo_precision || '0.01');
            if (form.precioBase instanceof HTMLInputElement) form.precioBase.value = String(data.precio_base || '0.0000');
            if (form.stockMin instanceof HTMLInputElement) form.stockMin.value = String(data.stock_min || '0.0000');
            if (form.stockMax instanceof HTMLInputElement) form.stockMax.value = String(data.stock_max || '');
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

    const openViewModal = (id) => {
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

        viewModal.show();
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

    const deleteProduct = async (id) => {
        const productId = Number(id || 0);
        if (productId <= 0) {
            return;
        }

        const confirmed = await confirmAction('Eliminar producto', 'Esta accion eliminara el producto seleccionado.');
        if (!confirmed) {
            return;
        }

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
            if (!response.ok || payload?.ok === false) {
                notify('error', payload?.message || 'No se pudo eliminar el producto.');
                return;
            }

            notify('success', payload?.message || 'Producto eliminado.');
            await loadProducts();
        } catch {
            notify('error', 'Error de conexion al eliminar el producto.');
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
    const isMobileScannerView = () => window.matchMedia('(max-width: 767.98px)').matches;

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
        [
            form.costoBase,
            form.margenGanancia,
            form.stockMin,
            form.stockMax,
        ].forEach((input) => attachPointerAutoClearNumberInput(input));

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

        if (ui.refresh instanceof HTMLButtonElement) {
            ui.refresh.addEventListener('click', () => {
                loadProducts();
            });
        }

        if (ui.create instanceof HTMLButtonElement) {
            ui.create.addEventListener('click', () => {
                openCreateModal();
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

            const deleteBtn = target.closest('.js-product-delete');
            if (deleteBtn instanceof HTMLElement) {
                const id = Number(deleteBtn.dataset.id || 0);
                deleteProduct(id);
            }
        });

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
                    moneda: 'USD',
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

        if (modalEl) {
            modalEl.addEventListener('hidden.bs.modal', () => {
                clearErrors();
                clearImageObjectUrl();
            });
        }
    };

    const initTooltips = () => {
        if (!modalEl) return;
        modalEl.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((node) => {
            new bootstrap.Tooltip(node);
        });
    };

    initTooltips();
    bindEvents();
    loadProducts();
}

