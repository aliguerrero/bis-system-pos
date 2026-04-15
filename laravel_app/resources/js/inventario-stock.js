import { playScannerSound } from './scanner-sound';

import {
    configureMoneyInput,
    configureQuantityInput,
    formatFixedNumber,
    formatMoneyNumber,
    formatQuantityNumber,
} from './inventory-number-format';

const initStockModule = (scope = document) => {
    const root = scope.querySelector('#stock-app');
    if (!(root instanceof HTMLElement) || root.dataset.moduleReady === '1') {
        return;
    }
    root.dataset.moduleReady = '1';
    const frameShellFullscreenMessageType = 'bis:frame-shell-fullscreen';
    const frameShellFullscreenStateType = 'bis:frame-shell-fullscreen-state';
    const localFullscreenClass = 'stock-local-fullscreen-open';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const urls = {
        list: String(root.dataset.listUrl || ''),
        options: String(root.dataset.optionsUrl || ''),
        store: String(root.dataset.storeUrl || ''),
        update: String(root.dataset.updateUrlTemplate || ''),
        destroy: String(root.dataset.deleteUrlTemplate || ''),
    };

    const ui = {
        search: root.querySelector('.js-stock-search'),
        searchScanner: root.querySelector('.js-stock-search-scanner'),
        refresh: root.querySelector('.js-stock-refresh'),
        fullscreen: root.querySelector('.js-stock-fullscreen'),
        create: root.querySelector('.js-stock-create'),
        tbody: root.querySelector('.js-stock-tbody'),
        mobileCards: root.querySelector('.js-stock-mobile-cards'),
        pagination: root.querySelector('.js-stock-pagination'),
        totalRegistros: root.querySelector('.js-stock-kpi-total-registros'),
        totalCantidad: root.querySelector('.js-stock-kpi-total-cantidad'),
        totalValor: root.querySelector('.js-stock-kpi-total-valor'),
        bajoMinimo: root.querySelector('.js-stock-kpi-bajo-minimo'),
    };

    const modalEl = document.getElementById('stockModal');
    const modal = modalEl ? new bootstrap.Modal(modalEl) : null;
    const scannerModalEl = document.getElementById('stockScannerModal');
    const scannerModal = scannerModalEl ? new bootstrap.Modal(scannerModalEl) : null;

    const form = {
        form: modalEl?.querySelector('.js-stock-form'),
        title: modalEl?.querySelector('.js-stock-modal-title'),
        submit: modalEl?.querySelector('.js-stock-submit'),
        oldAlmacen: modalEl?.querySelector('.js-stock-old-almacen'),
        oldProducto: modalEl?.querySelector('.js-stock-old-producto'),
        almacen: modalEl?.querySelector('.js-stock-almacen'),
        productoId: modalEl?.querySelector('.js-stock-producto-id'),
        productoSearch: modalEl?.querySelector('.js-stock-producto-search'),
        productoResults: modalEl?.querySelector('.js-stock-product-results'),
        productoSelected: modalEl?.querySelector('.js-stock-product-selected'),
        openScanner: modalEl?.querySelector('.js-stock-open-scanner'),
        cantidad: modalEl?.querySelector('.js-stock-cantidad'),
        costo: modalEl?.querySelector('.js-stock-costo'),
        total: modalEl?.querySelector('.js-stock-total'),
        costoUnit: modalEl?.querySelector('.js-stock-costo-unit'),
        totalUnit: modalEl?.querySelector('.js-stock-total-unit'),
        errors: {
            almacen_id: modalEl?.querySelector('.js-stock-error-almacen_id'),
            producto_id: modalEl?.querySelector('.js-stock-error-producto_id'),
            cantidad: modalEl?.querySelector('.js-stock-error-cantidad'),
            costo_promedio: modalEl?.querySelector('.js-stock-error-costo_promedio'),
        },
    };

    const scanner = {
        video: scannerModalEl?.querySelector('.js-stock-scanner-video'),
        wrap: scannerModalEl?.querySelector('.product-scanner-video-wrap'),
        status: scannerModalEl?.querySelector('.js-stock-scanner-status'),
        camera: scannerModalEl?.querySelector('.js-stock-scanner-camera'),
        start: scannerModalEl?.querySelector('.js-stock-scanner-start'),
        stop: scannerModalEl?.querySelector('.js-stock-scanner-stop'),
        file: scannerModalEl?.querySelector('.js-stock-scanner-file'),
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
        },
        productsById: new Map(),
        selectedProductId: 0,
        mode: 'create',
        pickerOpen: false,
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

    const syncStockSummary = (summary = {}) => {
        if (ui.totalRegistros instanceof HTMLElement) {
            ui.totalRegistros.textContent = n(summary?.total_registros || 0, 0);
        }
        if (ui.totalCantidad instanceof HTMLElement) {
            ui.totalCantidad.textContent = String(summary?.stock_total_label || formatFixedNumber(summary?.stock_total || 0, 3, true));
        }
        if (ui.totalValor instanceof HTMLElement) {
            ui.totalValor.textContent = `VES ${String(summary?.valor_total_ves_label || n(summary?.valor_total_ves || 0, 2))}`;
        }
        if (ui.bajoMinimo instanceof HTMLElement) {
            ui.bajoMinimo.textContent = n(summary?.bajo_minimo || 0, 0);
        }
    };

    const toNumber = (value, fallback = 0) => {
        const parsed = Number.parseFloat(String(value ?? '').replace(',', '.'));
        return Number.isFinite(parsed) ? parsed : fallback;
    };

    const normalizeCurrency = (value) => {
        const currency = String(value || 'VES').trim().toUpperCase();
        if (currency === '' || currency === 'VEF') {
            return 'VES';
        }
        return currency;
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

    const currentProduct = () => state.productsById.get(Number(state.selectedProductId || 0)) || null;

    const syncQuantityField = (product = null, defaultValue = null) => {
        configureQuantityInput(form.cantidad, product?.unidad || currentProduct()?.unidad || 'UND', {
            min: '0',
            defaultValue,
            fallbackIntegerPlaceholder: '0',
        });
    };

    const syncMoneyFields = ({ cost = null, total = null } = {}) => {
        configureMoneyInput(form.costo, { min: '0', defaultValue: cost });
        configureMoneyInput(form.total, { min: '0', defaultValue: total });
    };

    const normalizeCode = (value) => String(value ?? '')
        .trim()
        .toLowerCase()
        .replace(/\s+/g, '');

    const composeRowKey = (almacenId, productoId) => `${Number(almacenId || 0)}:${Number(productoId || 0)}`;

    const routeWithKeys = (template, almacenId, productoId) => String(template || '')
        .replace('__almacen__', String(almacenId))
        .replace('__producto__', String(productoId));

    const setTableLoading = () => {
        if (ui.tbody instanceof HTMLElement) {
            ui.tbody.innerHTML = '<tr><td colspan="7" class="py-4 text-muted">Cargando stock...</td></tr>';
        }
        if (ui.mobileCards instanceof HTMLElement) {
            ui.mobileCards.innerHTML = '<div class="products-mobile-empty">Cargando stock...</div>';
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
        if (!(ui.mobileCards instanceof HTMLElement)) return;

        if (!rows.length) {
            ui.mobileCards.innerHTML = '<div class="products-mobile-empty">No hay stock registrado.</div>';
            return;
        }

        ui.mobileCards.innerHTML = rows.map((row) => `
            <article class="products-mobile-card stock-mobile-card">
                <div class="products-mobile-card-head">
                    <span class="table-status ${row.estado_tipo === 'ok' ? 'is-success' : row.estado_tipo === 'alerta' ? 'is-warning' : 'is-danger'}">${e(row.estado)}</span>
                    <span class="products-mobile-meta"><i class="bi bi-clock-history" aria-hidden="true"></i>${e(row.actualizado_el || '')}</span>
                </div>
                <div class="stock-mobile-block">
                    <p class="stock-mobile-label mb-1">Almacen</p>
                    <p class="products-mobile-title mb-1">${e(row.almacen_nombre)}</p>
                    <p class="products-mobile-meta mb-2"><i class="bi bi-upc-scan" aria-hidden="true"></i>${e(row.almacen_codigo)} | ${e(row.sucursal_codigo)}</p>
                </div>
                <div class="stock-mobile-block">
                    <p class="stock-mobile-label mb-1">Producto</p>
                    <p class="products-mobile-title mb-1">${e(row.producto_nombre)}</p>
                    <p class="products-mobile-meta mb-0"><i class="bi bi-upc-scan" aria-hidden="true"></i>${e(row.producto_sku)}${row.producto_unidad ? ` [${e(row.producto_unidad)}]` : ''}</p>
                </div>
                <div class="products-mobile-foot mt-2">
                    <span class="products-mobile-chip"><i class="bi bi-box-seam" aria-hidden="true"></i>Cant.: ${e(row.cantidad_label)}</span>
                    <span class="products-mobile-chip"><i class="bi bi-cash-stack" aria-hidden="true"></i>Costo: ${e(row.moneda || 'VES')} ${e(row.costo_promedio_label)}</span>
                    <span class="products-mobile-chip"><i class="bi bi-calculator" aria-hidden="true"></i>Total: ${e(row.moneda || 'VES')} ${e(row.valor_total_label)}</span>
                </div>
                <p class="products-mobile-meta mb-2"><i class="bi bi-currency-exchange" aria-hidden="true"></i>Equiv. Bs: VES ${e(row.valor_total_ves_label || 'N/D')}</p>
                <div class="master-mobile-card-actions">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-stock-edit" data-almacen="${row.almacen_id}" data-producto="${row.producto_id}" title="Editar stock" aria-label="Editar stock">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-stock-delete" data-almacen="${row.almacen_id}" data-producto="${row.producto_id}" title="Eliminar stock" aria-label="Eliminar stock">
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                    </button>
                </div>
            </article>
        `).join('');
    };

    const renderTable = (rows) => {
        if (!(ui.tbody instanceof HTMLElement)) return;

        if (!rows.length) {
            ui.tbody.innerHTML = '<tr><td colspan="7" class="py-4 text-muted">No hay stock registrado.</td></tr>';
            return;
        }

        ui.tbody.innerHTML = rows.map((row) => `
            <tr>
                <td>
                    <div class="stock-table-entity">
                        <span class="master-code-chip"><i class="bi bi-building" aria-hidden="true"></i>${e(row.almacen_codigo)}</span>
                        <div>
                            <p class="stock-table-title mb-0">${e(row.almacen_nombre)}</p>
                            <small class="text-muted">${e(row.sucursal_codigo)} | ${e(row.sucursal_nombre)}</small>
                        </div>
                    </div>
                </td>
                <td>
                    <div class="stock-table-entity">
                        <span class="master-code-chip"><i class="bi bi-upc-scan" aria-hidden="true"></i>${e(row.producto_sku)}</span>
                        <div>
                            <p class="stock-table-title mb-0">${e(row.producto_nombre)}</p>
                            <small class="text-muted">${e(row.categoria_nombre || 'Sin categoria')}${row.producto_unidad ? ` | ${e(row.producto_unidad)}` : ''}</small>
                        </div>
                    </div>
                </td>
                <td><span class="stock-value-chip">${e(row.cantidad_label)}</span></td>
                <td>
                    <span class="stock-value-chip">${e(row.moneda || 'VES')} ${e(row.costo_promedio_label)}</span>
                    <small class="d-block text-muted mt-1">Bs: VES ${e(row.costo_promedio_ves_label || 'N/D')}</small>
                </td>
                <td>
                    <span class="stock-value-chip is-highlight">${e(row.moneda || 'VES')} ${e(row.valor_total_label)}</span>
                    <small class="d-block text-muted mt-1">Bs: VES ${e(row.valor_total_ves_label || 'N/D')}</small>
                </td>
                <td><span class="table-status ${row.estado_tipo === 'ok' ? 'is-success' : row.estado_tipo === 'alerta' ? 'is-warning' : 'is-danger'}">${e(row.estado)}</span></td>
                <td class="text-end master-actions-col">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-stock-edit" data-almacen="${row.almacen_id}" data-producto="${row.producto_id}" title="Editar stock" aria-label="Editar stock">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-stock-delete" data-almacen="${row.almacen_id}" data-producto="${row.producto_id}" title="Eliminar stock" aria-label="Eliminar stock">
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                    </button>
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
            state.rows = new Map(rows.map((row) => [composeRowKey(row.almacen_id, row.producto_id), row]));

            syncStockSummary(payload.summary || {});
            renderTable(rows);
            renderCards(rows);
            if (ui.pagination instanceof HTMLElement) {
                ui.pagination.innerHTML = paginationMarkup(payload.pagination);
            }
        } catch {
            if (ui.tbody instanceof HTMLElement) {
                ui.tbody.innerHTML = '<tr><td colspan="7" class="py-4 text-danger">Error cargando stock.</td></tr>';
            }
            if (ui.mobileCards instanceof HTMLElement) {
                ui.mobileCards.innerHTML = '<div class="products-mobile-empty text-danger">Error cargando stock.</div>';
            }
            if (ui.pagination instanceof HTMLElement) {
                ui.pagination.innerHTML = '';
            }
            syncStockSummary({});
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

    const updateInventoryValue = () => {
        if (!(form.total instanceof HTMLInputElement)) return;
        const qty = Math.max(0, toNumber(form.cantidad?.value, 0));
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

    const productStatusLabel = (product) => product.activo ? '' : 'Inactivo';

    const selectedProductText = (product) => {
        const unit = product.unidad ? ` | Unidad: ${product.unidad}` : '';
        const currency = normalizeCurrency(product.moneda);
        const extraCode = product.codigo_barras
            ? ` | Barras: ${product.codigo_barras}`
            : product.codigo_qr
                ? ` | QR: ${product.codigo_qr}`
                : '';
        const status = productStatusLabel(product) ? ` | ${productStatusLabel(product)}` : '';
        return `Seleccionado: ${productMainLabel(product)}${unit}${extraCode} | Costo base: ${currency} ${product.costo_base_label}${status}`;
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
        syncQuantityField(null, 0);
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
        if (applyCost && state.mode === 'create' && form.costo instanceof HTMLInputElement) {
            form.costo.value = formatMoneyNumber(toNumber(selected.costo_base, 0), false);
            updateInventoryValue();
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

    const filterProducts = (term) => {
        const query = String(term || '').trim().toLowerCase();
        const items = state.options.productos.map((row) => ({
            ...row,
            id: Number(row.id || 0),
            search_index: String(row.search_index || buildProductIndex(row)),
        }));

        if (query === '') {
            return items.slice(0, 30);
        }

        return items
            .filter((item) => item.search_index.includes(query))
            .slice(0, 50);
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
            const currency = normalizeCurrency(item.moneda);
            const status = item.activo ? '' : '<span class="stock-product-option-meta-chip is-inactive">Inactivo</span>';
            return `
                <button type="button" class="stock-product-option js-stock-product-option" data-id="${item.id}">
                    <span class="stock-product-option-title">${e(productMainLabel(item))}</span>
                    <span class="stock-product-option-meta">
                        <span class="stock-product-option-meta-chip">Costo: ${e(currency)} ${e(item.costo_base_label)}</span>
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
        buildProductsMap();

        const currentAlmacen = Number(form.almacen?.value || 0);
        renderAlmacenOptions(currentAlmacen);
    };

    const resetForm = () => {
        if (!(form.form instanceof HTMLFormElement)) return;

        state.mode = 'create';
        clearErrors();
        form.form.reset();

        if (form.title instanceof HTMLElement) {
            form.title.textContent = 'Nuevo stock';
        }
        if (form.submit instanceof HTMLElement) {
            form.submit.setAttribute('title', 'Guardar');
            form.submit.setAttribute('aria-label', 'Guardar');
        }
        if (form.oldAlmacen instanceof HTMLInputElement) {
            form.oldAlmacen.value = '';
        }
        if (form.oldProducto instanceof HTMLInputElement) {
            form.oldProducto.value = '';
        }
        if (form.almacen instanceof HTMLSelectElement) {
            form.almacen.disabled = false;
        }
        if (form.productoSearch instanceof HTMLInputElement) {
            form.productoSearch.disabled = false;
            form.productoSearch.value = '';
        }
        if (form.openScanner instanceof HTMLButtonElement) {
            form.openScanner.disabled = false;
        }
        setCurrencyUnits('VES');

        renderAlmacenOptions(0);
        clearProductSelection();
        syncMoneyFields({ cost: 0, total: 0 });
        closeProductResults();
        updateInventoryValue();
    };

    const openCreateModal = async () => {
        try {
            await loadOptions();
        } catch {
            notify('error', 'No se pudieron cargar las opciones de stock.');
            return;
        }
        resetForm();
        modal?.show();
    };

    const openEditModal = async (almacenId, productoId) => {
        const key = composeRowKey(almacenId, productoId);
        const row = state.rows.get(key);
        if (!row || !(form.form instanceof HTMLFormElement)) {
            return;
        }

        try {
            await loadOptions();
        } catch {
            notify('error', 'No se pudieron cargar las opciones de stock.');
            return;
        }

        state.mode = 'edit';
        clearErrors();

        if (form.title instanceof HTMLElement) {
            form.title.textContent = 'Editar stock';
        }
        if (form.submit instanceof HTMLElement) {
            form.submit.setAttribute('title', 'Actualizar');
            form.submit.setAttribute('aria-label', 'Actualizar');
        }
        if (form.oldAlmacen instanceof HTMLInputElement) {
            form.oldAlmacen.value = String(row.almacen_id);
        }
        if (form.oldProducto instanceof HTMLInputElement) {
            form.oldProducto.value = String(row.producto_id);
        }

        renderAlmacenOptions(Number(row.almacen_id || 0));
        if (form.almacen instanceof HTMLSelectElement) {
            form.almacen.value = String(row.almacen_id);
            form.almacen.disabled = true;
        }

        const product = state.productsById.get(Number(row.producto_id || 0)) || {
            id: Number(row.producto_id || 0),
            sku: row.producto_sku,
            nombre: row.producto_nombre,
            unidad: row.producto_unidad,
            moneda: 'VES',
            costo_base: row.costo_promedio,
            costo_base_label: row.costo_promedio_label,
            activo: row.producto_activo,
        };
        selectProduct(product, { applyCost: false });
        closeProductResults();
        if (form.productoSearch instanceof HTMLInputElement) {
            form.productoSearch.disabled = true;
        }
        if (form.openScanner instanceof HTMLButtonElement) {
            form.openScanner.disabled = true;
        }

        syncQuantityField(product, row.cantidad || 0);
        syncMoneyFields({ cost: row.costo_promedio || 0 });
        updateInventoryValue();
        modal?.show();
    };

    const collectPayload = () => {
        const data = new FormData();
        if (state.mode === 'create') {
            data.append('almacen_id', String(form.almacen?.value || ''));
            data.append('producto_id', String(form.productoId?.value || ''));
        }
        data.append('cantidad', formatQuantityNumber(Math.max(0, toNumber(form.cantidad?.value, 0)), currentProduct()?.unidad || 'UND', false));
        data.append('costo_promedio', formatMoneyNumber(Math.max(0, toNumber(form.costo?.value, 0)), false));
        return data;
    };

    const submitForm = async () => {
        if (!(form.form instanceof HTMLFormElement)) return;

        clearErrors();
        const payload = collectPayload();
        const isEdit = state.mode === 'edit';
        const almacenId = Number(form.oldAlmacen?.value || 0);
        const productoId = Number(form.oldProducto?.value || 0);
        const endpoint = isEdit
            ? routeWithKeys(urls.update, almacenId, productoId)
            : urls.store;

        if (isEdit) {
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
                notify('error', body?.message || 'No se pudo guardar el stock.');
                return;
            }

            notify('success', body?.message || (isEdit ? 'Stock actualizado.' : 'Stock creado.'));
            modal?.hide();
            await loadList();
        } catch {
            notify('error', 'Error de conexion guardando el stock.');
        } finally {
            if (form.submit instanceof HTMLButtonElement) {
                form.submit.disabled = false;
            }
        }
    };

    const deleteStock = async (almacenId, productoId) => {
        const almacen = Number(almacenId || 0);
        const producto = Number(productoId || 0);
        if (almacen <= 0 || producto <= 0) {
            return;
        }

        const row = state.rows.get(composeRowKey(almacen, producto));
        const confirmed = await confirmWithKeyword({
            title: 'Eliminar stock',
            text: `Esta accion eliminara el stock de ${row?.producto_nombre || 'este producto'} en ${row?.almacen_nombre || 'este almacen'}.`,
            confirmButtonText: 'Eliminar',
        });
        if (!confirmed) {
            return;
        }

        const body = new FormData();
        body.append('_method', 'DELETE');
        body.append('confirmation', 'CONFIRMAR');

        try {
            const response = await fetch(routeWithKeys(urls.destroy, almacen, producto), {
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
                notify('error', payload?.message || 'No se pudo eliminar el stock.');
                return;
            }

            notify('success', payload?.message || 'Stock eliminado.');
            await loadList();
        } catch {
            notify('error', 'Error de conexion eliminando el stock.');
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

    const scannerTargetLabel = () => scanner.target === 'search' ? 'busqueda de stock' : 'selector de producto';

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
            notify('success', 'Codigo detectado para la busqueda de stock.');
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
            setScannerStatus(`Codigo detectado para ${scannerTargetLabel()}: ${scanned}. Selecciona el producto de la lista.`, 'success');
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
            // Keep loop.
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
            notify('warning', 'Tu navegador no soporta BarcodeDetector. Puedes cargar una imagen o escribir el codigo manual.');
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
                setScannerStatus('Escaneo activo para busqueda de stock.');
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

            const editBtn = target.closest('.js-stock-edit');
            if (editBtn instanceof HTMLElement) {
                openEditModal(Number(editBtn.dataset.almacen || 0), Number(editBtn.dataset.producto || 0));
                return;
            }

            const deleteBtn = target.closest('.js-stock-delete');
            if (deleteBtn instanceof HTMLElement) {
                deleteStock(Number(deleteBtn.dataset.almacen || 0), Number(deleteBtn.dataset.producto || 0));
            }
        });

        if (form.form instanceof HTMLFormElement) {
            form.form.addEventListener('submit', (event) => {
                event.preventDefault();
                submitForm();
            });
        }

        if (form.productoSearch instanceof HTMLInputElement) {
            form.productoSearch.addEventListener('focus', () => {
                if (form.productoSearch?.disabled) return;
                renderProductResults(filterProducts(form.productoSearch.value));
            });

            form.productoSearch.addEventListener('input', () => {
                if (form.productoSearch?.disabled) return;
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
            form.productoResults.addEventListener('click', (event) => {
                const option = event.target instanceof Element ? event.target.closest('.js-stock-product-option') : null;
                if (!(option instanceof HTMLElement)) return;
                const productId = Number(option.dataset.id || 0);
                const product = state.productsById.get(productId);
                if (!product) return;
                selectProduct(product, { applyCost: true });
                closeProductResults();
            });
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

        if (form.cantidad instanceof HTMLInputElement) {
            form.cantidad.addEventListener('input', updateInventoryValue);
            form.cantidad.addEventListener('change', updateInventoryValue);
        }

        if (form.costo instanceof HTMLInputElement) {
            form.costo.addEventListener('input', updateInventoryValue);
            form.costo.addEventListener('change', updateInventoryValue);
        }

        if (form.openScanner instanceof HTMLButtonElement) {
            form.openScanner.addEventListener('click', () => {
                if (!scannerModal || form.openScanner?.disabled) return;
                scanner.target = 'producto';
                setScannerStatus('Escaneo activo para selector de producto.');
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

        if (modalEl instanceof HTMLElement) {
            modalEl.addEventListener('hidden.bs.modal', () => {
                clearErrors();
                closeProductResults();
                stopScanner();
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
            notify('warning', 'No se pudieron precargar las opciones de stock.');
        })
        .finally(() => {
            loadList();
        });
};

initStockModule(document);
document.addEventListener('inventario:tab-mounted', (event) => {
    initStockModule(event?.detail?.container || document);
});

