import { playScannerSound } from './scanner-sound';

import {
    configureQuantityInput,
    formatQuantityNumber,
} from './inventory-number-format';

const initTransferenciasModule = (scope = document) => {
    const root = scope.querySelector('#transferencias-app');
    if (!(root instanceof HTMLElement) || root.dataset.moduleReady === '1') {
        return;
    }
    root.dataset.moduleReady = '1';
    const frameShellFullscreenMessageType = 'bis:frame-shell-fullscreen';
    const frameShellFullscreenStateType = 'bis:frame-shell-fullscreen-state';
    const localFullscreenClass = 'transferencias-local-fullscreen-open';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const urls = {
        list: String(root.dataset.listUrl || ''),
        options: String(root.dataset.optionsUrl || ''),
        store: String(root.dataset.storeUrl || ''),
        update: String(root.dataset.updateUrlTemplate || ''),
        destroy: String(root.dataset.deleteUrlTemplate || ''),
    };

    const ui = {
        search: root.querySelector('.js-transfer-search'),
        searchScanner: root.querySelector('.js-transfer-search-scanner'),
        refresh: root.querySelector('.js-transfer-refresh'),
        fullscreen: root.querySelector('.js-transfer-fullscreen'),
        create: root.querySelector('.js-transfer-create'),
        tbody: root.querySelector('.js-transfer-tbody'),
        mobileCards: root.querySelector('.js-transfer-mobile-cards'),
        pagination: root.querySelector('.js-transfer-pagination'),
        totalTransferencias: root.querySelector('.js-transfer-kpi-total'),
        pendientes: root.querySelector('.js-transfer-kpi-pendientes'),
        completadas: root.querySelector('.js-transfer-kpi-completadas'),
        rechazadas: root.querySelector('.js-transfer-kpi-rechazadas'),
    };

    const modalEl = document.getElementById('transferenciaModal');
    const modal = modalEl ? new bootstrap.Modal(modalEl) : null;
    const scannerModalEl = document.getElementById('transferScannerModal');
    const scannerModal = scannerModalEl ? new bootstrap.Modal(scannerModalEl) : null;

    const form = {
        form: modalEl?.querySelector('.js-transfer-form'),
        title: modalEl?.querySelector('.js-transfer-modal-title'),
        submit: modalEl?.querySelector('.js-transfer-submit'),
        id: modalEl?.querySelector('.js-transfer-id'),
        fecha: modalEl?.querySelector('.js-transfer-fecha'),
        estado: modalEl?.querySelector('.js-transfer-estado'),
        estadoHelp: modalEl?.querySelector('.js-transfer-estado-help'),
        origen: modalEl?.querySelector('.js-transfer-origen'),
        destino: modalEl?.querySelector('.js-transfer-destino'),
        cantidad: modalEl?.querySelector('.js-transfer-cantidad'),
        qtyUnit: modalEl?.querySelector('.js-transfer-qty-unit'),
        productoId: modalEl?.querySelector('.js-transfer-producto-id'),
        productoSearch: modalEl?.querySelector('.js-transfer-producto-search'),
        productoResults: modalEl?.querySelector('.js-transfer-product-results'),
        productoSelected: modalEl?.querySelector('.js-transfer-product-selected'),
        referencia: modalEl?.querySelector('.js-transfer-referencia'),
        openScanner: modalEl?.querySelector('.js-transfer-open-scanner'),
        errors: {
            fecha_transferencia: modalEl?.querySelector('.js-transfer-error-fecha_transferencia'),
            estado: modalEl?.querySelector('.js-transfer-error-estado'),
            almacen_origen_id: modalEl?.querySelector('.js-transfer-error-almacen_origen_id'),
            almacen_destino_id: modalEl?.querySelector('.js-transfer-error-almacen_destino_id'),
            cantidad: modalEl?.querySelector('.js-transfer-error-cantidad'),
            producto_id: modalEl?.querySelector('.js-transfer-error-producto_id'),
            referencia: modalEl?.querySelector('.js-transfer-error-referencia'),
        },
    };

    const scanner = {
        video: scannerModalEl?.querySelector('.js-transfer-scanner-video'),
        wrap: scannerModalEl?.querySelector('.product-scanner-video-wrap'),
        status: scannerModalEl?.querySelector('.js-transfer-scanner-status'),
        camera: scannerModalEl?.querySelector('.js-transfer-scanner-camera'),
        start: scannerModalEl?.querySelector('.js-transfer-scanner-start'),
        stop: scannerModalEl?.querySelector('.js-transfer-scanner-stop'),
        file: scannerModalEl?.querySelector('.js-transfer-scanner-file'),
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
            estados: [],
            almacenes: [],
            productos: [],
        },
        productsById: new Map(),
        selectedProductId: 0,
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

    const routeWithId = (template, id) => String(template || '').replace('__id__', String(id));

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

    const syncTransferSummary = (summary = {}) => {
        const iniciadas = Number(summary?.iniciadas || 0);
        const enTransito = Number(summary?.en_transito || 0);
        if (ui.totalTransferencias instanceof HTMLElement) {
            ui.totalTransferencias.textContent = n(summary?.total_transferencias || 0, 0);
        }
        if (ui.pendientes instanceof HTMLElement) {
            ui.pendientes.textContent = n(iniciadas + enTransito, 0);
        }
        if (ui.completadas instanceof HTMLElement) {
            ui.completadas.textContent = n(summary?.completadas || 0, 0);
        }
        if (ui.rechazadas instanceof HTMLElement) {
            ui.rechazadas.textContent = n(summary?.rechazadas || 0, 0);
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

    const normalizeCode = (value) => String(value ?? '')
        .trim()
        .toLowerCase()
        .replace(/\s+/g, '');

    const currentProduct = () => state.productsById.get(Number(state.selectedProductId || 0)) || null;

    const syncQuantityField = (product = null, defaultValue = null) => {
        configureQuantityInput(form.cantidad, product?.unidad || currentProduct()?.unidad || 'UND', {
            min: '0',
            defaultValue,
        });
    };

    const nowInputValue = () => {
        const now = new Date();
        const pad = (n) => String(n).padStart(2, '0');
        return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}T${pad(now.getHours())}:${pad(now.getMinutes())}`;
    };

    const setTableLoading = () => {
        if (ui.tbody instanceof HTMLElement) {
            ui.tbody.innerHTML = '<tr><td colspan="8" class="py-4 text-muted">Cargando transferencias...</td></tr>';
        }
        if (ui.mobileCards instanceof HTMLElement) {
            ui.mobileCards.innerHTML = '<div class="products-mobile-empty">Cargando transferencias...</div>';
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
            ui.mobileCards.innerHTML = '<div class="products-mobile-empty">No hay transferencias registradas.</div>';
            return;
        }

        ui.mobileCards.innerHTML = rows.map((row) => `
            <article class="products-mobile-card movimientos-mobile-card">
                <div class="products-mobile-card-head">
                    <span class="table-status ${e(row.estado_badge)}">${e(row.estado_label)}</span>
                    <span class="products-mobile-meta"><i class="bi bi-clock-history" aria-hidden="true"></i>${e(row.created_at_label || '')}</span>
                </div>
                <div class="movimientos-mobile-block">
                    <p class="movimientos-mobile-label mb-1">Origen</p>
                    <p class="products-mobile-title mb-1">${e(row.origen_nombre)}</p>
                    <p class="products-mobile-meta mb-2"><i class="bi bi-building" aria-hidden="true"></i>${e(row.origen_codigo)} | ${e(row.origen_sucursal_codigo)}</p>
                </div>
                <div class="movimientos-mobile-block">
                    <p class="movimientos-mobile-label mb-1">Destino</p>
                    <p class="products-mobile-title mb-1">${e(row.destino_nombre)}</p>
                    <p class="products-mobile-meta mb-2"><i class="bi bi-building" aria-hidden="true"></i>${e(row.destino_codigo)} | ${e(row.destino_sucursal_codigo)}</p>
                </div>
                <div class="movimientos-mobile-block">
                    <p class="movimientos-mobile-label mb-1">Producto</p>
                    <p class="products-mobile-title mb-1">${e(row.producto_nombre)}</p>
                    <p class="products-mobile-meta mb-2"><i class="bi bi-upc-scan" aria-hidden="true"></i>${e(row.producto_sku)}</p>
                </div>
                <div class="products-mobile-foot">
                    <span class="products-mobile-chip"><i class="bi bi-box-seam" aria-hidden="true"></i>${e(row.cantidad_label)} ${e(row.producto_unidad || '')}</span>
                    ${row.referencia ? `<span class="products-mobile-chip"><i class="bi bi-file-earmark-text" aria-hidden="true"></i>${e(row.referencia)}</span>` : ''}
                </div>
                <p class="products-mobile-meta mb-2"><i class="bi bi-person" aria-hidden="true"></i>${e(row.usuario_nombre || 'Sistema')}</p>
                <div class="master-mobile-card-actions">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-transfer-edit" data-id="${row.id}" title="Editar transferencia" aria-label="Editar transferencia">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-transfer-delete" data-id="${row.id}" title="Eliminar transferencia" aria-label="Eliminar transferencia">
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                    </button>
                </div>
            </article>
        `).join('');
    };

    const renderTable = (rows) => {
        if (!(ui.tbody instanceof HTMLElement)) return;

        if (!rows.length) {
            ui.tbody.innerHTML = '<tr><td colspan="8" class="py-4 text-muted">No hay transferencias registradas.</td></tr>';
            return;
        }

        ui.tbody.innerHTML = rows.map((row) => `
            <tr>
                <td><span class="master-code-chip"><i class="bi bi-clock-history" aria-hidden="true"></i>${e(row.created_at_label || '')}</span></td>
                <td><span class="table-status ${e(row.estado_badge)}">${e(row.estado_label)}</span></td>
                <td>
                    <div class="movimientos-table-entity">
                        <span class="master-code-chip"><i class="bi bi-building" aria-hidden="true"></i>${e(row.origen_codigo)}</span>
                        <span class="movimientos-table-title">${e(row.origen_nombre)}</span>
                    </div>
                </td>
                <td>
                    <div class="movimientos-table-entity">
                        <span class="master-code-chip"><i class="bi bi-building" aria-hidden="true"></i>${e(row.destino_codigo)}</span>
                        <span class="movimientos-table-title">${e(row.destino_nombre)}</span>
                    </div>
                </td>
                <td>
                    <div class="movimientos-table-entity">
                        <span class="master-code-chip"><i class="bi bi-upc-scan" aria-hidden="true"></i>${e(row.producto_sku)}</span>
                        <span class="movimientos-table-title">${e(row.producto_nombre)}</span>
                    </div>
                </td>
                <td><span class="stock-value-chip is-highlight">${e(row.cantidad_label)} ${e(row.producto_unidad || '')}</span></td>
                <td>${e(row.usuario_nombre || 'Sistema')}</td>
                <td class="text-end master-actions-col">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-transfer-edit" data-id="${row.id}" title="Editar transferencia" aria-label="Editar transferencia">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-transfer-delete" data-id="${row.id}" title="Eliminar transferencia" aria-label="Eliminar transferencia">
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
            state.rows = new Map(rows.map((row) => [Number(row.id), row]));
            syncTransferSummary(payload.summary || {});
            renderTable(rows);
            renderCards(rows);

            if (ui.pagination instanceof HTMLElement) {
                ui.pagination.innerHTML = paginationMarkup(payload.pagination);
            }
        } catch {
            if (ui.tbody instanceof HTMLElement) {
                ui.tbody.innerHTML = '<tr><td colspan="8" class="py-4 text-danger">Error cargando transferencias.</td></tr>';
            }
            if (ui.mobileCards instanceof HTMLElement) {
                ui.mobileCards.innerHTML = '<div class="products-mobile-empty text-danger">Error cargando transferencias.</div>';
            }
            if (ui.pagination instanceof HTMLElement) {
                ui.pagination.innerHTML = '';
            }
            syncTransferSummary({});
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

    const updateEstadoHelp = () => {
        const estado = String(form.estado?.value || 'iniciada');
        if (!(form.estadoHelp instanceof HTMLElement)) return;

        if (estado === 'completada') {
            form.estadoHelp.textContent = 'Completada: descuenta stock del origen y suma stock en destino.';
        } else if (estado === 'en_transito') {
            form.estadoHelp.textContent = 'En transito: traslado en proceso, aun sin impacto en stock.';
        } else if (estado === 'rechazada') {
            form.estadoHelp.textContent = 'Rechazada: no se aplican cambios de inventario.';
        } else {
            form.estadoHelp.textContent = 'Iniciada: no afecta stock hasta que la marques como completada.';
        }
    };

    const renderWarehouseOptions = (selectedOrigin = 0, selectedDestination = 0) => {
        const selectedOriginId = Number(selectedOrigin || 0);
        const selectedDestinationId = Number(selectedDestination || 0);

        if (form.origen instanceof HTMLSelectElement) {
            const options = state.options.almacenes.map((row) => {
                const isSelected = selectedOriginId > 0 && Number(row.id) === selectedOriginId;
                const status = row.activo ? '' : ' (Inactivo)';
                return `<option value="${row.id}" ${isSelected ? 'selected' : ''}>${e(row.label)}${status}</option>`;
            });
            form.origen.innerHTML = `<option value="">Selecciona un almacen origen</option>${options.join('')}`;
        }

        if (form.destino instanceof HTMLSelectElement) {
            const options = state.options.almacenes.map((row) => {
                const isSelected = selectedDestinationId > 0 && Number(row.id) === selectedDestinationId;
                const status = row.activo ? '' : ' (Inactivo)';
                return `<option value="${row.id}" ${isSelected ? 'selected' : ''}>${e(row.label)}${status}</option>`;
            });
            form.destino.innerHTML = `<option value="">Selecciona un almacen destino</option>${options.join('')}`;
        }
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
        return [sku, nombre, String(product.label || ''), barcode, qr].join(' ').toLowerCase();
    };

    const productMainLabel = (product) => `${String(product?.sku || '').trim()} | ${String(product?.nombre || '').trim()}`;

    const productDetailLabel = (product) => {
        const unit = product?.unidad ? ` | Unidad: ${product.unidad}` : '';
        const currency = product?.moneda ? ` | Moneda: ${normalizeCurrency(product.moneda)}` : '';
        const barcode = product?.codigo_barras ? ` | Barras: ${product.codigo_barras}` : '';
        const qr = product?.codigo_qr ? ` | QR: ${product.codigo_qr}` : '';
        return `Seleccionado: ${productMainLabel(product)}${unit}${currency}${barcode}${qr}`;
    };

    const setQuantityUnit = (product) => {
        if (!(form.qtyUnit instanceof HTMLElement)) return;
        const unit = String(product?.unidad || '').trim();
        form.qtyUnit.textContent = unit || 'UND';
    };

    const clearProductSelection = () => {
        state.selectedProductId = 0;
        if (form.productoId instanceof HTMLInputElement) {
            form.productoId.value = '';
        }
        if (form.productoSelected instanceof HTMLElement) {
            form.productoSelected.textContent = 'Sin producto seleccionado.';
        }
        setQuantityUnit(null);
        syncQuantityField(null, 1);
    };

    const selectProduct = (product) => {
        if (!(product && typeof product === 'object')) {
            clearProductSelection();
            return;
        }

        state.selectedProductId = Number(product.id || 0);
        if (form.productoId instanceof HTMLInputElement) {
            form.productoId.value = String(state.selectedProductId);
        }
        if (form.productoSearch instanceof HTMLInputElement) {
            form.productoSearch.value = productMainLabel(product);
            form.productoSearch.classList.remove('is-invalid');
        }
        if (form.productoSelected instanceof HTMLElement) {
            form.productoSelected.textContent = productDetailLabel(product);
        }
        setQuantityUnit(product);
        syncQuantityField(product);
    };

    const productOptionMarkup = (row) => {
        const unit = row.unidad ? `<span class="stock-product-option-meta-chip">${e(row.unidad)}</span>` : '';
        const currency = row.moneda ? `<span class="stock-product-option-meta-chip">${e(normalizeCurrency(row.moneda))}</span>` : '';
        const barcode = row.codigo_barras ? `<span class="stock-product-option-meta-chip">Barra: ${e(row.codigo_barras)}</span>` : '';
        const qr = row.codigo_qr ? `<span class="stock-product-option-meta-chip">QR: ${e(row.codigo_qr)}</span>` : '';
        const status = row.activo ? '' : '<span class="stock-product-option-meta-chip is-inactive">Inactivo</span>';

        return `
            <button type="button" class="stock-product-option js-transfer-product-option" data-id="${row.id}">
                <span class="stock-product-option-title">${e(productMainLabel(row))}</span>
                <span class="stock-product-option-meta">
                    ${unit}
                    ${currency}
                    ${barcode}
                    ${qr}
                    ${status}
                </span>
            </button>
        `;
    };

    const filterProducts = (term) => {
        const query = String(term || '').trim().toLowerCase();
        if (query === '') {
            return state.options.productos.slice(0, 40);
        }
        return state.options.productos
            .filter((item) => String(item.search_index || '').includes(query))
            .slice(0, 60);
    };

    const openProductResults = () => {
        if (!(form.productoResults instanceof HTMLElement)) return;
        form.productoResults.classList.remove('d-none');
        state.pickerOpen = true;
    };

    const closeProductResults = () => {
        if (!(form.productoResults instanceof HTMLElement)) return;
        form.productoResults.classList.add('d-none');
        form.productoResults.innerHTML = '';
        state.pickerOpen = false;
    };

    const renderProductResults = (items) => {
        if (!(form.productoResults instanceof HTMLElement)) return;
        if (!Array.isArray(items) || items.length === 0) {
            form.productoResults.innerHTML = '<div class="stock-product-empty">No se encontraron productos para transferir.</div>';
            openProductResults();
            return;
        }

        form.productoResults.innerHTML = items.map((row) => productOptionMarkup(row)).join('');
        openProductResults();
    };

    const findProductByCode = (rawValue) => {
        const scanned = normalizeCode(rawValue);
        if (scanned === '') {
            return null;
        }

        const exact = state.options.productos.find((item) => {
            const codes = productCodes(item).map((code) => normalizeCode(code));
            return codes.some((code) => code !== '' && code === scanned);
        });
        if (exact) {
            return exact;
        }

        const matches = state.options.productos.filter((item) => {
            const codes = productCodes(item).map((code) => normalizeCode(code));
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
        state.options.estados = Array.isArray(payload.estados) ? payload.estados : [];
        state.options.almacenes = Array.isArray(payload.almacenes) ? payload.almacenes : [];
        state.options.productos = Array.isArray(payload.productos)
            ? payload.productos.map((item) => ({
                ...item,
                id: Number(item.id || 0),
                search_index: buildProductIndex(item),
            }))
            : [];

        state.productsById = new Map(state.options.productos.map((item) => [Number(item.id), item]));
    };

    const resetForm = () => {
        if (!(form.form instanceof HTMLFormElement)) return;

        clearErrors();
        form.form.reset();

        if (form.id instanceof HTMLInputElement) {
            form.id.value = '';
        }
        if (form.title instanceof HTMLElement) {
            form.title.textContent = 'Nueva transferencia';
        }
        if (form.submit instanceof HTMLButtonElement) {
            form.submit.setAttribute('title', 'Guardar');
            form.submit.setAttribute('aria-label', 'Guardar');
        }

        if (form.fecha instanceof HTMLInputElement) {
            form.fecha.value = nowInputValue();
        }
        if (form.estado instanceof HTMLSelectElement) {
            form.estado.value = 'iniciada';
        }
        if (form.referencia instanceof HTMLInputElement) {
            form.referencia.value = '';
        }
        if (form.productoSearch instanceof HTMLInputElement) {
            form.productoSearch.value = '';
        }

        renderWarehouseOptions();
        clearProductSelection();
        updateEstadoHelp();
        closeProductResults();
    };

    const openCreateModal = async () => {
        try {
            await loadOptions();
        } catch {
            notify('error', 'No se pudieron cargar las opciones de transferencias.');
            return;
        }

        resetForm();
        modal?.show();
        if (form.origen instanceof HTMLSelectElement) {
            window.setTimeout(() => form.origen?.focus(), 120);
        }
    };

    const openEditModal = async (id) => {
        const row = state.rows.get(Number(id || 0));
        if (!row || !(form.form instanceof HTMLFormElement)) {
            return;
        }

        try {
            await loadOptions();
        } catch {
            notify('error', 'No se pudieron cargar las opciones de transferencias.');
            return;
        }

        clearErrors();
        if (form.title instanceof HTMLElement) {
            form.title.textContent = 'Editar transferencia';
        }
        if (form.id instanceof HTMLInputElement) {
            form.id.value = String(row.id);
        }
        if (form.submit instanceof HTMLButtonElement) {
            form.submit.setAttribute('title', 'Actualizar');
            form.submit.setAttribute('aria-label', 'Actualizar');
        }
        if (form.fecha instanceof HTMLInputElement) {
            form.fecha.value = String(row.created_at_input || nowInputValue());
        }
        if (form.estado instanceof HTMLSelectElement) {
            form.estado.value = String(row.estado || 'iniciada');
        }
        if (form.referencia instanceof HTMLInputElement) {
            form.referencia.value = String(row.referencia || '');
        }

        renderWarehouseOptions(Number(row.almacen_origen_id || 0), Number(row.almacen_destino_id || 0));
        if (form.origen instanceof HTMLSelectElement) {
            form.origen.value = String(row.almacen_origen_id || '');
        }
        if (form.destino instanceof HTMLSelectElement) {
            form.destino.value = String(row.almacen_destino_id || '');
        }

        const product = state.productsById.get(Number(row.producto_id || 0)) || {
            id: Number(row.producto_id || 0),
            sku: row.producto_sku,
            nombre: row.producto_nombre,
            unidad: row.producto_unidad,
            moneda: normalizeCurrency(row.producto_moneda || 'VES'),
            codigo_barras: null,
            codigo_qr: null,
        };
        selectProduct(product);
        syncQuantityField(product, row.cantidad || 0);
        updateEstadoHelp();
        closeProductResults();
        modal?.show();
    };

    const collectPayload = () => {
        const data = new FormData();
        data.append('fecha_transferencia', String(form.fecha?.value || '').trim());
        data.append('estado', String(form.estado?.value || 'iniciada'));
        data.append('almacen_origen_id', String(form.origen?.value || ''));
        data.append('almacen_destino_id', String(form.destino?.value || ''));
        data.append('producto_id', String(form.productoId?.value || ''));
        data.append('cantidad', formatQuantityNumber(Math.abs(toNumber(form.cantidad?.value, 0)), currentProduct()?.unidad || 'UND', false));
        data.append('referencia', String(form.referencia?.value || '').trim());
        return data;
    };

    const submitForm = async () => {
        if (!(form.form instanceof HTMLFormElement)) return;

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
                notify('error', body?.message || 'No se pudo guardar la transferencia.');
                return;
            }

            notify('success', body?.message || (isUpdate ? 'Transferencia actualizada.' : 'Transferencia registrada.'));
            modal?.hide();
            await loadList();
        } catch {
            notify('error', 'Error de conexion guardando la transferencia.');
        } finally {
            if (form.submit instanceof HTMLButtonElement) {
                form.submit.disabled = false;
            }
        }
    };

    const deleteTransfer = async (id) => {
        const transferId = Number(id || 0);
        if (transferId <= 0) {
            return;
        }

        const row = state.rows.get(transferId);
        const confirmed = await confirmWithKeyword({
            title: 'Eliminar transferencia',
            text: `Si esta completada, se revertiran los cambios de stock de ${row?.producto_nombre || 'este producto'}.`,
            confirmButtonText: 'Eliminar',
        });
        if (!confirmed) {
            return;
        }

        const body = new FormData();
        body.append('_method', 'DELETE');
        body.append('confirmation', 'CONFIRMAR');

        try {
            const response = await fetch(routeWithId(urls.destroy, transferId), {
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
                notify('error', payload?.message || 'No se pudo eliminar la transferencia.');
                return;
            }

            notify('success', payload?.message || 'Transferencia eliminada.');
            await loadList();
        } catch {
            notify('error', 'Error de conexion eliminando la transferencia.');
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

    const scannerTargetLabel = () => scanner.target === 'search' ? 'busqueda de transferencias' : 'selector de producto';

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
            notify('success', 'Codigo detectado para la busqueda de transferencias.');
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
            selectProduct(directProduct);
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
                setScannerStatus('Escaneo activo para busqueda de transferencias.');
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

            const editBtn = target.closest('.js-transfer-edit');
            if (editBtn instanceof HTMLElement) {
                openEditModal(Number(editBtn.dataset.id || 0));
                return;
            }

            const deleteBtn = target.closest('.js-transfer-delete');
            if (deleteBtn instanceof HTMLElement) {
                deleteTransfer(Number(deleteBtn.dataset.id || 0));
            }
        });

        if (form.form instanceof HTMLFormElement) {
            form.form.addEventListener('submit', (event) => {
                event.preventDefault();
                submitForm();
            });
        }

        if (form.estado instanceof HTMLSelectElement) {
            form.estado.addEventListener('change', updateEstadoHelp);
        }

        if (form.origen instanceof HTMLSelectElement) {
            form.origen.addEventListener('change', () => {
                if (form.origen?.value !== '' && form.origen?.value === form.destino?.value) {
                    notify('warning', 'El almacen destino debe ser distinto al origen.');
                }
            });
        }

        if (form.destino instanceof HTMLSelectElement) {
            form.destino.addEventListener('change', () => {
                if (form.destino?.value !== '' && form.destino?.value === form.origen?.value) {
                    notify('warning', 'El almacen destino debe ser distinto al origen.');
                }
            });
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
                    selectProduct(direct);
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
                const option = event.target instanceof Element ? event.target.closest('.js-transfer-product-option') : null;
                if (!(option instanceof HTMLElement)) return;
                const productId = Number(option.dataset.id || 0);
                const product = state.productsById.get(productId);
                if (!product) return;
                selectProduct(product);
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
            notify('warning', 'No se pudieron precargar las opciones de transferencias.');
        })
        .finally(() => {
            loadList();
        });
};

initTransferenciasModule(document);
document.addEventListener('inventario:tab-mounted', (event) => {
    initTransferenciasModule(event?.detail?.container || document);
});

