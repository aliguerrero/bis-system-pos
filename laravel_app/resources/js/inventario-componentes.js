import { playScannerSound } from './scanner-sound';

const root = document.getElementById('componentes-app');

if (root) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const urls = {
        list: String(root.dataset.listUrl || ''),
        options: String(root.dataset.optionsUrl || ''),
        store: String(root.dataset.storeUrl || ''),
        update: String(root.dataset.updateUrlTemplate || ''),
        destroy: String(root.dataset.deleteUrlTemplate || ''),
    };

    const ui = {
        search: root.querySelector('.js-componentes-search'),
        refresh: root.querySelector('.js-componentes-refresh'),
        create: root.querySelector('.js-componentes-create'),
        tbody: root.querySelector('.js-componentes-tbody'),
        mobileCards: root.querySelector('.js-componentes-mobile-cards'),
        pagination: root.querySelector('.js-componentes-pagination'),
    };

    const modalEl = document.getElementById('componenteModal');
    const modal = modalEl ? new bootstrap.Modal(modalEl) : null;
    const scannerModalEl = document.getElementById('componenteScannerModal');
    const scannerModal = scannerModalEl ? new bootstrap.Modal(scannerModalEl) : null;

    const form = {
        form: modalEl?.querySelector('.js-componente-form'),
        title: modalEl?.querySelector('.js-componente-modal-title'),
        submit: modalEl?.querySelector('.js-componente-submit'),
        id: modalEl?.querySelector('.js-componente-id'),
        padreId: modalEl?.querySelector('.js-componente-padre-id'),
        padreSearch: modalEl?.querySelector('.js-componente-padre-search'),
        padreResults: modalEl?.querySelector('.js-componente-padre-results'),
        padreSelected: modalEl?.querySelector('.js-componente-padre-selected'),
        itemId: modalEl?.querySelector('.js-componente-item-id'),
        itemSearch: modalEl?.querySelector('.js-componente-item-search'),
        itemResults: modalEl?.querySelector('.js-componente-item-results'),
        itemSelected: modalEl?.querySelector('.js-componente-item-selected'),
        openScannerButtons: modalEl ? Array.from(modalEl.querySelectorAll('.js-componente-open-scanner')) : [],
        cantidad: modalEl?.querySelector('.js-componente-cantidad'),
        merma: modalEl?.querySelector('.js-componente-merma'),
        consumo: modalEl?.querySelector('.js-componente-consumo'),
        errors: {
            producto_padre_id: modalEl?.querySelector('.js-componente-error-producto_padre_id'),
            producto_componente_id: modalEl?.querySelector('.js-componente-error-producto_componente_id'),
            cantidad: modalEl?.querySelector('.js-componente-error-cantidad'),
            merma_pct: modalEl?.querySelector('.js-componente-error-merma_pct'),
        },
    };

    const scanner = {
        video: scannerModalEl?.querySelector('.js-componente-scanner-video'),
        wrap: scannerModalEl?.querySelector('.product-scanner-video-wrap'),
        status: scannerModalEl?.querySelector('.js-componente-scanner-status'),
        camera: scannerModalEl?.querySelector('.js-componente-scanner-camera'),
        start: scannerModalEl?.querySelector('.js-componente-scanner-start'),
        stop: scannerModalEl?.querySelector('.js-componente-scanner-stop'),
        file: scannerModalEl?.querySelector('.js-componente-scanner-file'),
        active: false,
        stream: null,
        detector: null,
        timer: null,
        target: 'componente',
    };

    const state = {
        page: 1,
        search: '',
        requestToken: 0,
        searchTimeout: null,
        rows: new Map(),
        options: {
            padres: [],
            componentes: [],
        },
        padresById: new Map(),
        componentesById: new Map(),
        pickerOpen: null,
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

    const routeWithId = (template, id) => String(template || '').replace('__id__', String(id));
    const scannerTargetLabel = () => (scanner.target === 'padre' ? 'producto compuesto' : 'componente');

    const e = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const toNumber = (value, fallback = 0) => {
        const parsed = Number.parseFloat(String(value ?? '').replace(',', '.'));
        return Number.isFinite(parsed) ? parsed : fallback;
    };

    const formatDecimal = (value, decimals = 4, locale = false) => {
        const safe = Number.isFinite(Number(value)) ? Number(value) : 0;
        if (!locale) {
            return safe.toFixed(decimals);
        }
        return safe.toLocaleString('es-VE', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals,
        });
    };

    const normalizeCode = (value) => String(value ?? '')
        .trim()
        .toLowerCase()
        .replace(/\s+/g, '');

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
        ].filter((val) => String(val || '').trim() !== '');
    };

    const buildSearchIndex = (product) => {
        const sku = String(product?.sku || '').trim();
        const name = String(product?.nombre || '').trim();
        const barcode = String(product?.codigo_barras || '').trim();
        const qr = String(product?.codigo_qr || '').trim();
        return [sku, name, String(product?.label || ''), barcode, qr].join(' ').toLowerCase();
    };

    const labelOf = (product) => `${String(product?.sku || '').trim()} | ${String(product?.nombre || '').trim()}`;

    const detailOf = (product, type = 'componente') => {
        const kind = type === 'padre' ? 'compuesto' : 'componente';
        const unit = product?.unidad ? ` | Unidad: ${product.unidad}` : '';
        const barcode = product?.codigo_barras ? ` | Barras: ${product.codigo_barras}` : '';
        const qr = product?.codigo_qr ? ` | QR: ${product.codigo_qr}` : '';
        return `Seleccionado (${kind}): ${labelOf(product)}${unit}${barcode}${qr}`;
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

    const setTableLoading = () => {
        if (ui.tbody instanceof HTMLElement) {
            ui.tbody.innerHTML = '<tr><td colspan="7" class="py-4 text-muted">Cargando componentes...</td></tr>';
        }
        if (ui.mobileCards instanceof HTMLElement) {
            ui.mobileCards.innerHTML = '<div class="products-mobile-empty">Cargando componentes...</div>';
        }
    };

    const renderCards = (rows) => {
        if (!(ui.mobileCards instanceof HTMLElement)) return;

        if (!rows.length) {
            ui.mobileCards.innerHTML = '<div class="products-mobile-empty">No hay componentes registrados.</div>';
            return;
        }

        ui.mobileCards.innerHTML = rows.map((row) => `
            <article class="products-mobile-card components-mobile-card">
                <div class="products-mobile-card-head">
                    <span class="table-status ${row.vigente ? 'is-success' : 'is-neutral'}">${e(row.estado)}</span>
                    <span class="products-mobile-meta"><i class="bi bi-calendar-check" aria-hidden="true"></i>${e(row.creado_el || '')}</span>
                </div>
                <div class="components-mobile-block">
                    <p class="components-mobile-label mb-1">Producto compuesto</p>
                    <p class="products-mobile-title mb-1">${e(row.padre_nombre)}</p>
                    <p class="products-mobile-meta mb-2"><i class="bi bi-upc-scan" aria-hidden="true"></i>${e(row.padre_sku)}</p>
                </div>
                <div class="components-mobile-block">
                    <p class="components-mobile-label mb-1">Componente</p>
                    <p class="products-mobile-title mb-1">${e(row.componente_nombre)}</p>
                    <p class="products-mobile-meta mb-2"><i class="bi bi-upc-scan" aria-hidden="true"></i>${e(row.componente_sku)}</p>
                </div>
                <div class="products-mobile-foot">
                    <span class="products-mobile-chip"><i class="bi bi-123" aria-hidden="true"></i>Cant.: ${e(row.cantidad_label)}</span>
                    <span class="products-mobile-chip"><i class="bi bi-percent" aria-hidden="true"></i>Merma: ${e(row.merma_pct_label)}</span>
                    <span class="products-mobile-chip"><i class="bi bi-calculator" aria-hidden="true"></i>Consumo: ${e(row.consumo_real_label)}</span>
                </div>
                <div class="master-mobile-card-actions">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-componente-edit" data-id="${row.id}" title="Editar componente" aria-label="Editar componente">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-componente-delete" data-id="${row.id}" title="Eliminar componente" aria-label="Eliminar componente">
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                    </button>
                </div>
            </article>
        `).join('');
    };

    const renderTable = (rows) => {
        if (!(ui.tbody instanceof HTMLElement)) return;

        if (!rows.length) {
            ui.tbody.innerHTML = '<tr><td colspan="7" class="py-4 text-muted">No hay componentes registrados.</td></tr>';
            return;
        }

        ui.tbody.innerHTML = rows.map((row) => `
            <tr>
                <td>
                    <div class="components-table-product">
                        <span class="master-code-chip"><i class="bi bi-upc-scan" aria-hidden="true"></i>${e(row.padre_sku)}</span>
                        <span class="components-table-title">${e(row.padre_nombre)}</span>
                    </div>
                </td>
                <td>
                    <div class="components-table-product">
                        <span class="master-code-chip"><i class="bi bi-upc-scan" aria-hidden="true"></i>${e(row.componente_sku)}</span>
                        <span class="components-table-title">${e(row.componente_nombre)}</span>
                    </div>
                </td>
                <td><span class="components-value-chip">${e(row.cantidad_label)}</span></td>
                <td><span class="components-value-chip">${e(row.merma_pct_label)}</span></td>
                <td><span class="components-value-chip is-highlight">${e(row.consumo_real_label)}</span></td>
                <td><span class="table-status ${row.vigente ? 'is-success' : 'is-neutral'}">${e(row.estado)}</span></td>
                <td class="text-end master-actions-col">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-componente-edit" data-id="${row.id}" title="Editar componente" aria-label="Editar componente">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-componente-delete" data-id="${row.id}" title="Eliminar componente" aria-label="Eliminar componente">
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
            renderTable(rows);
            renderCards(rows);

            if (ui.pagination instanceof HTMLElement) {
                ui.pagination.innerHTML = paginationMarkup(payload.pagination);
            }
        } catch {
            if (ui.tbody instanceof HTMLElement) {
                ui.tbody.innerHTML = '<tr><td colspan="7" class="py-4 text-danger">Error cargando componentes.</td></tr>';
            }
            if (ui.mobileCards instanceof HTMLElement) {
                ui.mobileCards.innerHTML = '<div class="products-mobile-empty text-danger">Error cargando componentes.</div>';
            }
            if (ui.pagination instanceof HTMLElement) {
                ui.pagination.innerHTML = '';
            }
        }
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

    const setFieldError = (field, message) => {
        const key = String(field || '');
        const target = form.errors[key];

        if (key === 'producto_padre_id') {
            if (form.padreSearch instanceof HTMLInputElement) {
                form.padreSearch.classList.add('is-invalid');
            }
        } else if (key === 'producto_componente_id') {
            if (form.itemSearch instanceof HTMLInputElement) {
                form.itemSearch.classList.add('is-invalid');
            }
        } else {
            const input = form.form?.querySelector(`[name="${key}"]`);
            if (input instanceof HTMLElement) {
                input.classList.add('is-invalid');
            }
        }

        if (target instanceof HTMLElement) {
            target.textContent = String(message || '');
        }
    };

    const applyValidationErrors = (payload) => {
        const errors = payload?.errors;
        if (!(errors && typeof errors === 'object')) {
            return false;
        }

        Object.entries(errors).forEach(([field, values]) => {
            if (!Array.isArray(values) || values.length === 0) {
                return;
            }
            setFieldError(field, String(values[0]));
        });
        return true;
    };

    const updateConsumo = () => {
        if (!(form.consumo instanceof HTMLInputElement)) return;
        const cantidad = toNumber(form.cantidad?.value, 0);
        const merma = Math.max(0, Math.min(100, toNumber(form.merma?.value, 0)));
        const consumo = cantidad > 0 ? cantidad * (1 + (merma / 100)) : 0;
        form.consumo.value = formatDecimal(consumo, 4);
    };

    const closeResultList = (target) => {
        const list = target === 'padre' ? form.padreResults : form.itemResults;
        if (!(list instanceof HTMLElement)) return;
        list.classList.add('d-none');
        list.innerHTML = '';
        if (state.pickerOpen === target) {
            state.pickerOpen = null;
        }
    };

    const openResultList = (target) => {
        const list = target === 'padre' ? form.padreResults : form.itemResults;
        if (!(list instanceof HTMLElement)) return;
        list.classList.remove('d-none');
        state.pickerOpen = target;
    };

    const clearPadreSelection = () => {
        if (form.padreId instanceof HTMLInputElement) {
            form.padreId.value = '';
        }
        if (form.padreSelected instanceof HTMLElement) {
            form.padreSelected.textContent = 'Sin producto compuesto seleccionado.';
        }
    };

    const clearItemSelection = () => {
        if (form.itemId instanceof HTMLInputElement) {
            form.itemId.value = '';
        }
        if (form.itemSelected instanceof HTMLElement) {
            form.itemSelected.textContent = 'Sin componente seleccionado.';
        }
    };

    const selectPadre = (product) => {
        if (!(product && typeof product === 'object')) {
            clearPadreSelection();
            return;
        }

        if (form.padreId instanceof HTMLInputElement) {
            form.padreId.value = String(product.id || '');
        }
        if (form.padreSearch instanceof HTMLInputElement) {
            form.padreSearch.value = labelOf(product);
            form.padreSearch.classList.remove('is-invalid');
        }
        if (form.padreSelected instanceof HTMLElement) {
            form.padreSelected.textContent = detailOf(product, 'padre');
        }

        const currentComponente = Number(form.itemId?.value || 0);
        if (currentComponente > 0 && currentComponente === Number(product.id || 0)) {
            clearItemSelection();
            if (form.itemSearch instanceof HTMLInputElement) {
                form.itemSearch.value = '';
            }
        }
    };

    const selectItem = (product) => {
        if (!(product && typeof product === 'object')) {
            clearItemSelection();
            return;
        }

        if (form.itemId instanceof HTMLInputElement) {
            form.itemId.value = String(product.id || '');
        }
        if (form.itemSearch instanceof HTMLInputElement) {
            form.itemSearch.value = labelOf(product);
            form.itemSearch.classList.remove('is-invalid');
        }
        if (form.itemSelected instanceof HTMLElement) {
            form.itemSelected.textContent = detailOf(product, 'componente');
        }
    };

    const optionMarkup = (row, target = 'componente') => {
        const unit = row.unidad ? `<span class="stock-product-option-meta-chip">${e(row.unidad)}</span>` : '';
        const barcode = row.codigo_barras ? `<span class="stock-product-option-meta-chip">Barra: ${e(row.codigo_barras)}</span>` : '';
        const qr = row.codigo_qr ? `<span class="stock-product-option-meta-chip">QR: ${e(row.codigo_qr)}</span>` : '';
        const status = row.activo ? '' : '<span class="stock-product-option-meta-chip is-inactive">Inactivo</span>';

        return `
            <button type="button" class="stock-product-option js-componente-option" data-target="${target}" data-id="${row.id}">
                <span class="stock-product-option-title">${e(labelOf(row))}</span>
                <span class="stock-product-option-meta">
                    ${unit}
                    ${barcode}
                    ${qr}
                    ${status}
                </span>
            </button>
        `;
    };

    const filterPadres = (term) => {
        const query = String(term || '').trim().toLowerCase();
        const rows = state.options.padres;
        if (query === '') {
            return rows.slice(0, 40);
        }
        return rows.filter((item) => String(item.search_index || '').includes(query)).slice(0, 60);
    };

    const filterComponentes = (term) => {
        const query = String(term || '').trim().toLowerCase();
        const padreId = Number(form.padreId?.value || 0);
        const rows = state.options.componentes.filter((item) => Number(item.id) !== padreId);
        if (query === '') {
            return rows.slice(0, 40);
        }
        return rows.filter((item) => String(item.search_index || '').includes(query)).slice(0, 60);
    };

    const renderPadreResults = (items) => {
        if (!(form.padreResults instanceof HTMLElement)) return;
        if (!Array.isArray(items) || items.length === 0) {
            form.padreResults.innerHTML = '<div class="stock-product-empty">No se encontraron productos compuestos.</div>';
            openResultList('padre');
            return;
        }

        form.padreResults.innerHTML = items.map((row) => optionMarkup(row, 'padre')).join('');
        openResultList('padre');
    };

    const renderItemResults = (items) => {
        if (!(form.itemResults instanceof HTMLElement)) return;
        if (!Array.isArray(items) || items.length === 0) {
            form.itemResults.innerHTML = '<div class="stock-product-empty">No se encontraron productos componentes.</div>';
            openResultList('componente');
            return;
        }

        form.itemResults.innerHTML = items.map((row) => optionMarkup(row, 'componente')).join('');
        openResultList('componente');
    };

    const findByCode = (target, rawValue) => {
        const scanned = normalizeCode(rawValue);
        if (scanned === '') {
            return null;
        }

        const source = target === 'padre' ? state.options.padres : filterComponentes('');

        const exact = source.find((item) => {
            const codes = productCodes(item).map((code) => normalizeCode(code));
            return codes.some((code) => code !== '' && code === scanned);
        });
        if (exact) {
            return exact;
        }

        const matches = source.filter((item) => {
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
        state.options.padres = Array.isArray(payload.padres) ? payload.padres.map((item) => ({
            ...item,
            id: Number(item.id || 0),
            search_index: buildSearchIndex(item),
        })) : [];
        state.options.componentes = Array.isArray(payload.componentes) ? payload.componentes.map((item) => ({
            ...item,
            id: Number(item.id || 0),
            search_index: buildSearchIndex(item),
        })) : [];

        state.padresById = new Map(state.options.padres.map((item) => [Number(item.id), item]));
        state.componentesById = new Map(state.options.componentes.map((item) => [Number(item.id), item]));
    };

    const resetForm = () => {
        if (!(form.form instanceof HTMLFormElement)) return;

        clearErrors();
        form.form.reset();

        if (form.id instanceof HTMLInputElement) {
            form.id.value = '';
        }
        if (form.title instanceof HTMLElement) {
            form.title.textContent = 'Nuevo componente';
        }
        if (form.cantidad instanceof HTMLInputElement) {
            form.cantidad.value = '1.0000';
        }
        if (form.merma instanceof HTMLInputElement) {
            form.merma.value = '0.00';
        }
        if (form.padreSearch instanceof HTMLInputElement) {
            form.padreSearch.value = '';
        }
        if (form.itemSearch instanceof HTMLInputElement) {
            form.itemSearch.value = '';
        }

        clearPadreSelection();
        clearItemSelection();
        closeResultList('padre');
        closeResultList('componente');
        updateConsumo();
    };

    const openCreateModal = async () => {
        try {
            await loadOptions();
        } catch {
            notify('error', 'No se pudieron cargar las opciones de productos.');
            return;
        }
        resetForm();
        modal?.show();
        if (form.padreSearch instanceof HTMLInputElement) {
            window.setTimeout(() => form.padreSearch?.focus(), 120);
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
            notify('error', 'No se pudieron cargar las opciones de productos.');
            return;
        }

        clearErrors();
        if (form.title instanceof HTMLElement) {
            form.title.textContent = 'Editar componente';
        }
        if (form.id instanceof HTMLInputElement) {
            form.id.value = String(row.id);
        }

        const padreId = Number(row.producto_padre_id || 0);
        const componenteId = Number(row.producto_componente_id || 0);

        const padre = state.padresById.get(padreId);
        const componente = state.componentesById.get(componenteId);

        if (padre) {
            selectPadre(padre);
        } else {
            clearPadreSelection();
        }

        if (componente) {
            selectItem(componente);
        } else {
            clearItemSelection();
        }

        closeResultList('padre');
        closeResultList('componente');

        if (form.cantidad instanceof HTMLInputElement) {
            form.cantidad.value = String(row.cantidad || '1.0000');
        }
        if (form.merma instanceof HTMLInputElement) {
            form.merma.value = String(row.merma_pct || '0.00');
        }

        updateConsumo();
        modal?.show();
    };

    const collectPayload = () => {
        const data = new FormData();
        data.append('producto_padre_id', String(form.padreId?.value || ''));
        data.append('producto_componente_id', String(form.itemId?.value || ''));
        data.append('cantidad', formatDecimal(toNumber(form.cantidad?.value, 0), 4));
        data.append('merma_pct', formatDecimal(toNumber(form.merma?.value, 0), 2));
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
                notify('error', body?.message || 'No se pudo guardar el componente.');
                return;
            }

            notify('success', body?.message || (isUpdate ? 'Componente actualizado.' : 'Componente registrado.'));
            modal?.hide();
            await loadList();
        } catch {
            notify('error', 'Error de conexion guardando el componente.');
        } finally {
            if (form.submit instanceof HTMLButtonElement) {
                form.submit.disabled = false;
            }
        }
    };

    const deleteComponente = async (id) => {
        const componentId = Number(id || 0);
        if (componentId <= 0) return;

        const confirmed = await confirmAction(
            'Eliminar componente',
            'Esta accion eliminara la relacion del componente con el producto compuesto.'
        );
        if (!confirmed) {
            return;
        }

        try {
            const response = await fetch(routeWithId(urls.destroy, componentId), {
                method: 'DELETE',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok || payload?.ok === false) {
                notify('error', payload?.message || 'No se pudo eliminar el componente.');
                return;
            }

            notify('success', payload?.message || 'Componente eliminado.');
            await loadList();
        } catch {
            notify('error', 'Error de conexion al eliminar el componente.');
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

        if (scanner.target === 'padre') {
            if (form.padreSearch instanceof HTMLInputElement) {
                form.padreSearch.value = scanned;
            }
            const direct = findByCode('padre', scanned);
            if (direct) {
                selectPadre(direct);
                closeResultList('padre');
                notify('success', 'Producto compuesto localizado por codigo.');
            } else {
                renderPadreResults(filterPadres(scanned));
                notify('warning', 'Codigo detectado. Selecciona el producto compuesto sugerido.');
            }
        } else {
            if (form.itemSearch instanceof HTMLInputElement) {
                form.itemSearch.value = scanned;
            }
            const direct = findByCode('componente', scanned);
            if (direct) {
                selectItem(direct);
                closeResultList('componente');
                notify('success', 'Componente localizado por codigo.');
            } else {
                renderItemResults(filterComponentes(scanned));
                notify('warning', 'Codigo detectado. Selecciona el componente sugerido.');
            }
        }

        setScannerStatus(`Codigo detectado para ${scannerTargetLabel()}: ${scanned}`, 'success');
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
            // keep loop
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
            notify('warning', 'Tu navegador no soporta BarcodeDetector. Usa imagen o ingresa el codigo manual.');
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
                loadList();
            });
        }

        root.addEventListener('click', (event) => {
            const target = event.target instanceof Element ? event.target : null;
            if (!target) return;

            const editBtn = target.closest('.js-componente-edit');
            if (editBtn instanceof HTMLElement) {
                openEditModal(Number(editBtn.dataset.id || 0));
                return;
            }

            const deleteBtn = target.closest('.js-componente-delete');
            if (deleteBtn instanceof HTMLElement) {
                deleteComponente(Number(deleteBtn.dataset.id || 0));
            }
        });

        if (form.form instanceof HTMLFormElement) {
            form.form.addEventListener('submit', (event) => {
                event.preventDefault();
                submitForm();
            });
        }

        if (form.padreSearch instanceof HTMLInputElement) {
            form.padreSearch.addEventListener('focus', () => {
                renderPadreResults(filterPadres(form.padreSearch.value));
            });

            form.padreSearch.addEventListener('input', () => {
                const value = String(form.padreSearch.value || '').trim();
                const selectedId = Number(form.padreId?.value || 0);
                const selected = state.padresById.get(selectedId);
                if (selected && value !== labelOf(selected)) {
                    clearPadreSelection();
                }

                const direct = findByCode('padre', value);
                if (direct && normalizeCode(value) !== '') {
                    selectPadre(direct);
                    closeResultList('padre');
                    return;
                }

                renderPadreResults(filterPadres(value));
            });

            form.padreSearch.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    closeResultList('padre');
                }
            });
        }

        if (form.itemSearch instanceof HTMLInputElement) {
            form.itemSearch.addEventListener('focus', () => {
                renderItemResults(filterComponentes(form.itemSearch.value));
            });

            form.itemSearch.addEventListener('input', () => {
                const value = String(form.itemSearch.value || '').trim();
                const selectedId = Number(form.itemId?.value || 0);
                const selected = state.componentesById.get(selectedId);
                if (selected && value !== labelOf(selected)) {
                    clearItemSelection();
                }

                const direct = findByCode('componente', value);
                if (direct && normalizeCode(value) !== '') {
                    selectItem(direct);
                    closeResultList('componente');
                    return;
                }

                renderItemResults(filterComponentes(value));
            });

            form.itemSearch.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    closeResultList('componente');
                }
            });
        }

        if (form.padreResults instanceof HTMLElement) {
            form.padreResults.addEventListener('click', (event) => {
                const button = event.target instanceof Element ? event.target.closest('.js-componente-option') : null;
                if (!(button instanceof HTMLElement)) return;
                if (button.dataset.target !== 'padre') return;
                const id = Number(button.dataset.id || 0);
                const option = state.padresById.get(id);
                if (!option) return;
                selectPadre(option);
                closeResultList('padre');
            });
        }

        if (form.itemResults instanceof HTMLElement) {
            form.itemResults.addEventListener('click', (event) => {
                const button = event.target instanceof Element ? event.target.closest('.js-componente-option') : null;
                if (!(button instanceof HTMLElement)) return;
                if (button.dataset.target !== 'componente') return;
                const id = Number(button.dataset.id || 0);
                const option = state.componentesById.get(id);
                if (!option) return;
                if (id === Number(form.padreId?.value || 0)) {
                    notify('warning', 'El componente no puede ser el mismo producto compuesto.');
                    return;
                }
                selectItem(option);
                closeResultList('componente');
            });
        }

        if (Array.isArray(form.openScannerButtons) && form.openScannerButtons.length) {
            form.openScannerButtons.forEach((btn) => {
                if (!(btn instanceof HTMLButtonElement)) return;
                btn.addEventListener('click', () => {
                    scanner.target = String(btn.dataset.target || 'componente') === 'padre' ? 'padre' : 'componente';
                    setScannerStatus(`Escaneo activo para ${scannerTargetLabel()}.`);
                    scannerModal?.show();
                });
            });
        }

        document.addEventListener('click', (event) => {
            if (!state.pickerOpen) return;
            const target = event.target instanceof Node ? event.target : null;
            if (!target) return;
            if (modalEl?.contains(target)) {
                const inPadre = form.padreSearch?.contains(target) || form.padreResults?.contains(target);
                const inItem = form.itemSearch?.contains(target) || form.itemResults?.contains(target);
                if (inPadre || inItem) {
                    return;
                }
            }
            closeResultList('padre');
            closeResultList('componente');
        });

        if (form.cantidad instanceof HTMLInputElement) {
            form.cantidad.addEventListener('input', updateConsumo);
            form.cantidad.addEventListener('change', updateConsumo);
        }
        if (form.merma instanceof HTMLInputElement) {
            form.merma.addEventListener('input', updateConsumo);
            form.merma.addEventListener('change', updateConsumo);
        }

        if (scannerModalEl) {
            scannerModalEl.addEventListener('shown.bs.modal', async () => {
                initDetector();
                await fillCameraDevices();
                setScannerStatus(`Apunta la camara al codigo del ${scannerTargetLabel()}.`);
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
                closeResultList('padre');
                closeResultList('componente');
            });
        }
    };

    const initTooltips = () => {
        if (!(modalEl instanceof HTMLElement)) return;
        modalEl.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((node) => {
            new bootstrap.Tooltip(node);
        });
    };

    initTooltips();
    bindEvents();
    loadOptions()
        .catch(() => {
            notify('warning', 'No se pudieron precargar las opciones de componentes.');
        })
        .finally(() => {
            loadList();
        });
}

