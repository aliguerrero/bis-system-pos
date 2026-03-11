const root = document.getElementById('proveedores-app');

if (root) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const urls = {
        list: String(root.dataset.listUrl || ''),
        options: String(root.dataset.optionsUrl || ''),
        products: String(root.dataset.productsUrlTemplate || ''),
        store: String(root.dataset.storeUrl || ''),
        update: String(root.dataset.updateUrlTemplate || ''),
        destroy: String(root.dataset.deleteUrlTemplate || ''),
    };

    const ui = {
        search: root.querySelector('.js-proveedor-search'),
        refresh: root.querySelector('.js-proveedor-refresh'),
        create: root.querySelector('.js-proveedor-create'),
        tbody: root.querySelector('.js-proveedor-tbody'),
        mobileCards: root.querySelector('.js-proveedor-mobile-cards'),
        pagination: root.querySelector('.js-proveedor-pagination'),
    };

    const modalEl = document.getElementById('proveedorModal');
    const modal = modalEl ? new bootstrap.Modal(modalEl) : null;
    const productsModalEl = document.getElementById('proveedorProductosModal');
    const productsModal = productsModalEl ? new bootstrap.Modal(productsModalEl) : null;

    const form = {
        form: modalEl?.querySelector('.js-proveedor-form'),
        title: modalEl?.querySelector('.js-proveedor-modal-title'),
        submit: modalEl?.querySelector('.js-proveedor-submit'),
        id: modalEl?.querySelector('.js-proveedor-id'),
        rif: modalEl?.querySelector('.js-proveedor-rif'),
        razonSocial: modalEl?.querySelector('.js-proveedor-razon-social'),
        categoria: modalEl?.querySelector('.js-proveedor-categoria'),
        categoriaList: modalEl?.querySelector('.js-proveedor-categoria-list'),
        telefono: modalEl?.querySelector('.js-proveedor-telefono'),
        email: modalEl?.querySelector('.js-proveedor-email'),
        direccion: modalEl?.querySelector('.js-proveedor-direccion'),
        activo: modalEl?.querySelector('.js-proveedor-activo'),
        errors: {
            rif: modalEl?.querySelector('.js-proveedor-error-rif'),
            razon_social: modalEl?.querySelector('.js-proveedor-error-razon_social'),
            categoria: modalEl?.querySelector('.js-proveedor-error-categoria'),
            telefono: modalEl?.querySelector('.js-proveedor-error-telefono'),
            email: modalEl?.querySelector('.js-proveedor-error-email'),
            direccion: modalEl?.querySelector('.js-proveedor-error-direccion'),
            activo: modalEl?.querySelector('.js-proveedor-error-activo'),
        },
    };

    const state = {
        page: 1,
        search: '',
        requestToken: 0,
        productsRequestToken: 0,
        searchTimeout: null,
        rows: new Map(),
        categorias: [],
    };

    const providerProducts = {
        title: productsModalEl?.querySelector('.js-proveedor-products-title'),
        subtitle: productsModalEl?.querySelector('.js-proveedor-products-subtitle'),
        summary: productsModalEl?.querySelector('.js-proveedor-products-summary'),
        tbody: productsModalEl?.querySelector('.js-proveedor-products-tbody'),
        mobileCards: productsModalEl?.querySelector('.js-proveedor-products-mobile'),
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

    const e = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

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
            ui.tbody.innerHTML = '<tr><td colspan="7" class="py-4 text-muted">Cargando proveedores...</td></tr>';
        }
        if (ui.mobileCards instanceof HTMLElement) {
            ui.mobileCards.innerHTML = '<div class="products-mobile-empty">Cargando proveedores...</div>';
        }
    };

    const contactMarkup = (row) => {
        const chunks = [];
        if (row.email) {
            chunks.push(`<span class="proveedores-contact-chip"><i class="bi bi-envelope" aria-hidden="true"></i>${e(row.email)}</span>`);
        }
        if (row.telefono) {
            chunks.push(`<span class="proveedores-contact-chip"><i class="bi bi-telephone" aria-hidden="true"></i>${e(row.telefono)}</span>`);
        }
        if (!chunks.length) {
            return '<span class="text-muted">Sin contacto</span>';
        }
        return chunks.join('');
    };

    const renderCards = (rows) => {
        if (!(ui.mobileCards instanceof HTMLElement)) return;

        if (!rows.length) {
            ui.mobileCards.innerHTML = '<div class="products-mobile-empty">No hay proveedores registrados.</div>';
            return;
        }

        ui.mobileCards.innerHTML = rows.map((row) => `
            <article class="products-mobile-card proveedores-mobile-card">
                <div class="products-mobile-card-head">
                    <span class="table-status ${e(row.estado_badge)}">${e(row.estado)}</span>
                    <span class="products-mobile-meta"><i class="bi bi-clock-history" aria-hidden="true"></i>${e(row.actualizado_el || row.creado_el || '')}</span>
                </div>
                <p class="products-mobile-title mb-1">${e(row.razon_social)}</p>
                <p class="products-mobile-meta mb-2"><i class="bi bi-upc-scan" aria-hidden="true"></i>${e(row.rif)}</p>
                <div class="proveedores-mobile-block mb-2">
                    <span class="products-mobile-chip"><i class="bi bi-tags" aria-hidden="true"></i>${e(row.categoria || 'Sin categoria')}</span>
                    <span class="products-mobile-chip"><i class="bi bi-box-seam" aria-hidden="true"></i>${e(row.productos_total)} productos</span>
                </div>
                <div class="proveedores-mobile-contact">
                    ${contactMarkup(row)}
                </div>
                <div class="master-mobile-card-actions">
                    <button type="button" class="btn btn-sm master-action-btn proveedor-action-btn-products js-proveedor-products" data-id="${row.id}" title="Ver productos y precios" aria-label="Ver productos y precios">
                        <i class="bi bi-box2-heart" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-proveedor-edit" data-id="${row.id}" title="Editar proveedor" aria-label="Editar proveedor">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-proveedor-delete" data-id="${row.id}" title="Eliminar proveedor" aria-label="Eliminar proveedor">
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                    </button>
                </div>
            </article>
        `).join('');
    };

    const renderTable = (rows) => {
        if (!(ui.tbody instanceof HTMLElement)) return;

        if (!rows.length) {
            ui.tbody.innerHTML = '<tr><td colspan="7" class="py-4 text-muted">No hay proveedores registrados.</td></tr>';
            return;
        }

        ui.tbody.innerHTML = rows.map((row) => `
            <tr>
                <td><span class="master-code-chip"><i class="bi bi-upc-scan" aria-hidden="true"></i>${e(row.rif)}</span></td>
                <td>
                    <div class="proveedores-table-name">${e(row.razon_social)}</div>
                    ${row.direccion ? `<div class="proveedores-table-address"><i class="bi bi-geo-alt" aria-hidden="true"></i>${e(row.direccion)}</div>` : ''}
                </td>
                <td>${row.categoria ? `<span class="products-mobile-chip"><i class="bi bi-tags" aria-hidden="true"></i>${e(row.categoria)}</span>` : '<span class="text-muted">Sin categoria</span>'}</td>
                <td><div class="proveedores-table-contact">${contactMarkup(row)}</div></td>
                <td><span class="products-mobile-chip"><i class="bi bi-box-seam" aria-hidden="true"></i>${e(row.productos_total)}</span></td>
                <td><span class="table-status ${e(row.estado_badge)}">${e(row.estado)}</span></td>
                <td class="text-end master-actions-col">
                    <button type="button" class="btn btn-sm master-action-btn proveedor-action-btn-products js-proveedor-products" data-id="${row.id}" title="Ver productos y precios" aria-label="Ver productos y precios">
                        <i class="bi bi-box2-heart" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-proveedor-edit" data-id="${row.id}" title="Editar proveedor" aria-label="Editar proveedor">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-proveedor-delete" data-id="${row.id}" title="Eliminar proveedor" aria-label="Eliminar proveedor">
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                    </button>
                </td>
            </tr>
        `).join('');
    };

    const renderCategorias = () => {
        if (!(form.categoriaList instanceof HTMLDataListElement)) return;
        form.categoriaList.innerHTML = state.categorias
            .map((categoria) => `<option value="${e(categoria)}"></option>`)
            .join('');
    };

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
            state.categorias = Array.isArray(payload?.categorias)
                ? payload.categorias.map((item) => String(item || '').trim()).filter(Boolean)
                : [];
            renderCategorias();
        } catch {
            state.categorias = [];
            renderCategorias();
        }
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
                ui.tbody.innerHTML = '<tr><td colspan="7" class="py-4 text-danger">Error cargando proveedores.</td></tr>';
            }
            if (ui.mobileCards instanceof HTMLElement) {
                ui.mobileCards.innerHTML = '<div class="products-mobile-empty text-danger">Error cargando proveedores.</div>';
            }
            if (ui.pagination instanceof HTMLElement) {
                ui.pagination.innerHTML = '';
            }
        }
    };

    const setProductsLoading = () => {
        if (providerProducts.tbody instanceof HTMLElement) {
            providerProducts.tbody.innerHTML = '<tr><td colspan="6" class="py-4 text-muted">Cargando productos del proveedor...</td></tr>';
        }
        if (providerProducts.mobileCards instanceof HTMLElement) {
            providerProducts.mobileCards.innerHTML = '<div class="products-mobile-empty">Cargando productos del proveedor...</div>';
        }
    };

    const renderProductsRows = (rows) => {
        if (providerProducts.tbody instanceof HTMLElement) {
            if (!rows.length) {
                providerProducts.tbody.innerHTML = '<tr><td colspan="6" class="py-4 text-muted">Este proveedor no tiene productos asociados.</td></tr>';
            } else {
                providerProducts.tbody.innerHTML = rows.map((row) => `
                    <tr>
                        <td>
                            <div class="proveedor-products-name">${e(row.nombre)}</div>
                            <div class="proveedor-products-meta">
                                <span class="master-code-chip"><i class="bi bi-upc-scan" aria-hidden="true"></i>${e(row.sku)}</span>
                                ${row.codigo_proveedor ? `<span class="master-code-chip"><i class="bi bi-link-45deg" aria-hidden="true"></i>${e(row.codigo_proveedor)}</span>` : ''}
                                ${row.es_principal ? '<span class="products-mobile-chip"><i class="bi bi-star-fill" aria-hidden="true"></i>Principal</span>' : ''}
                            </div>
                        </td>
                        <td>
                            <div class="proveedor-products-price">${e(row.moneda_proveedor)} ${e(row.precio_proveedor_label)}</div>
                            <div class="proveedor-products-meta-line">Tasa: ${e(row.tasa_proveedor_ves_label || 'N/D')}</div>
                        </td>
                        <td><span class="stock-value-chip is-highlight">VES ${e(row.precio_proveedor_ves_label)}</span></td>
                        <td>
                            <div class="proveedor-products-price">${e(row.moneda_venta)} ${e(row.precio_venta_label)}</div>
                            <div class="proveedor-products-meta-line">Tasa: ${e(row.tasa_venta_ves_label || 'N/D')}</div>
                        </td>
                        <td><span class="stock-value-chip">VES ${e(row.precio_venta_ves_label)}</span></td>
                        <td><span class="table-status ${e(row.estado_badge)}">${e(row.estado)}</span></td>
                    </tr>
                `).join('');
            }
        }

        if (providerProducts.mobileCards instanceof HTMLElement) {
            if (!rows.length) {
                providerProducts.mobileCards.innerHTML = '<div class="products-mobile-empty">Este proveedor no tiene productos asociados.</div>';
            } else {
                providerProducts.mobileCards.innerHTML = rows.map((row) => `
                    <article class="products-mobile-card proveedor-products-mobile-card">
                        <div class="products-mobile-card-head">
                            <span class="table-status ${e(row.estado_badge)}">${e(row.estado)}</span>
                            ${row.es_principal ? '<span class="products-mobile-chip"><i class="bi bi-star-fill" aria-hidden="true"></i>Principal</span>' : ''}
                        </div>
                        <p class="products-mobile-title mb-1">${e(row.nombre)}</p>
                        <p class="products-mobile-meta mb-2"><i class="bi bi-upc-scan" aria-hidden="true"></i>${e(row.sku)}</p>
                        <div class="proveedor-products-mobile-grid">
                            <div class="proveedor-products-mobile-item">
                                <small>Proveedor</small>
                                <strong>${e(row.moneda_proveedor)} ${e(row.precio_proveedor_label)}</strong>
                                <span>Bs: ${e(row.precio_proveedor_ves_label)}</span>
                            </div>
                            <div class="proveedor-products-mobile-item">
                                <small>Venta</small>
                                <strong>${e(row.moneda_venta)} ${e(row.precio_venta_label)}</strong>
                                <span>Bs: ${e(row.precio_venta_ves_label)}</span>
                            </div>
                        </div>
                    </article>
                `).join('');
            }
        }
    };

    const loadProveedorProducts = async (providerId) => {
        const id = Number(providerId || 0);
        if (id <= 0 || !urls.products) {
            return;
        }

        state.productsRequestToken += 1;
        const token = state.productsRequestToken;
        setProductsLoading();

        try {
            const response = await fetch(routeWithId(urls.products, id), {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            if (!response.ok) {
                throw new Error('products_error');
            }

            const payload = await response.json();
            if (token !== state.productsRequestToken) {
                return;
            }

            const proveedor = payload?.proveedor || {};
            const rows = Array.isArray(payload?.rows) ? payload.rows : [];
            if (providerProducts.title instanceof HTMLElement) {
                providerProducts.title.textContent = `Productos de ${String(proveedor.razon_social || 'proveedor')}`;
            }
            if (providerProducts.subtitle instanceof HTMLElement) {
                const rif = String(proveedor.rif || '').trim();
                const total = Number(proveedor.productos_total || rows.length || 0);
                providerProducts.subtitle.textContent = `${rif !== '' ? `${rif} | ` : ''}${total} producto(s) asociado(s).`;
            }
            if (providerProducts.summary instanceof HTMLElement) {
                const principales = rows.filter((item) => Boolean(item.es_principal)).length;
                const enBs = rows.filter((item) => String(item.moneda_proveedor || '').toUpperCase() === 'VES').length;
                providerProducts.summary.innerHTML = `
                    <div class="proveedor-products-stat"><small>Productos asociados</small><strong>${rows.length}</strong></div>
                    <div class="proveedor-products-stat"><small>Principales</small><strong>${principales}</strong></div>
                    <div class="proveedor-products-stat"><small>Precios en Bs</small><strong>${enBs}</strong></div>
                `;
            }

            renderProductsRows(rows);
        } catch {
            if (providerProducts.tbody instanceof HTMLElement) {
                providerProducts.tbody.innerHTML = '<tr><td colspan="6" class="py-4 text-danger">No se pudieron cargar los productos del proveedor.</td></tr>';
            }
            if (providerProducts.mobileCards instanceof HTMLElement) {
                providerProducts.mobileCards.innerHTML = '<div class="products-mobile-empty text-danger">No se pudieron cargar los productos del proveedor.</div>';
            }
        }
    };

    const openProductsModal = (id) => {
        const proveedorId = Number(id || 0);
        if (proveedorId <= 0) return;

        const row = state.rows.get(proveedorId);
        if (providerProducts.title instanceof HTMLElement) {
            providerProducts.title.textContent = `Productos de ${String(row?.razon_social || 'proveedor')}`;
        }
        if (providerProducts.subtitle instanceof HTMLElement) {
            providerProducts.subtitle.textContent = 'Consulta de precios y equivalencias en Bs.';
        }
        if (providerProducts.summary instanceof HTMLElement) {
            providerProducts.summary.innerHTML = '';
        }
        setProductsLoading();
        productsModal?.show();
        loadProveedorProducts(proveedorId);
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
        const target = form.errors[key];
        const input = form.form?.querySelector(`[name="${key}"]`);
        if (input instanceof HTMLElement) {
            input.classList.add('is-invalid');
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
            if (!Array.isArray(values) || values.length === 0) return;
            setFieldError(field, String(values[0]));
        });
        return true;
    };

    const resetForm = () => {
        clearErrors();
        if (form.form instanceof HTMLFormElement) {
            form.form.reset();
        }
        if (form.id instanceof HTMLInputElement) form.id.value = '';
        if (form.title instanceof HTMLElement) form.title.textContent = 'Nuevo proveedor';
        if (form.activo instanceof HTMLInputElement) form.activo.checked = true;
    };

    const openCreateModal = () => {
        resetForm();
        modal?.show();
    };

    const openEditModal = (id) => {
        const proveedorId = Number(id || 0);
        if (proveedorId <= 0) return;

        const row = state.rows.get(proveedorId);
        if (!row) {
            notify('warning', 'No se encontro la informacion del proveedor seleccionado.');
            return;
        }

        resetForm();
        if (form.title instanceof HTMLElement) form.title.textContent = 'Editar proveedor';
        if (form.id instanceof HTMLInputElement) form.id.value = String(row.id || '');
        if (form.rif instanceof HTMLInputElement) form.rif.value = String(row.rif || '');
        if (form.razonSocial instanceof HTMLInputElement) form.razonSocial.value = String(row.razon_social || '');
        if (form.categoria instanceof HTMLInputElement) form.categoria.value = String(row.categoria || '');
        if (form.telefono instanceof HTMLInputElement) form.telefono.value = String(row.telefono || '');
        if (form.email instanceof HTMLInputElement) form.email.value = String(row.email || '');
        if (form.direccion instanceof HTMLTextAreaElement) form.direccion.value = String(row.direccion || '');
        if (form.activo instanceof HTMLInputElement) form.activo.checked = Boolean(row.activo);
        modal?.show();
    };

    const collectPayload = () => {
        const data = new FormData();
        data.append('rif', String(form.rif?.value || '').trim().toUpperCase());
        data.append('razon_social', String(form.razonSocial?.value || '').trim());
        data.append('categoria', String(form.categoria?.value || '').trim());
        data.append('telefono', String(form.telefono?.value || '').trim());
        data.append('email', String(form.email?.value || '').trim());
        data.append('direccion', String(form.direccion?.value || '').trim());
        data.append('activo', form.activo?.checked ? '1' : '0');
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
                notify('error', body?.message || 'No se pudo guardar el proveedor.');
                return;
            }

            notify('success', body?.message || (isUpdate ? 'Proveedor actualizado.' : 'Proveedor registrado.'));
            modal?.hide();
            await loadOptions();
            await loadList();
        } catch {
            notify('error', 'Error de conexion guardando el proveedor.');
        } finally {
            if (form.submit instanceof HTMLButtonElement) {
                form.submit.disabled = false;
            }
        }
    };

    const deleteProveedor = async (id) => {
        const proveedorId = Number(id || 0);
        if (proveedorId <= 0) return;

        const confirmed = await confirmAction(
            'Eliminar proveedor',
            'Si este proveedor tiene relacion con productos, primero debes desactivarlo o quitar esas relaciones.'
        );
        if (!confirmed) {
            return;
        }

        try {
            const response = await fetch(routeWithId(urls.destroy, proveedorId), {
                method: 'DELETE',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok || payload?.ok === false) {
                notify('error', payload?.message || 'No se pudo eliminar el proveedor.');
                return;
            }

            notify('success', payload?.message || 'Proveedor eliminado.');
            await loadOptions();
            await loadList();
        } catch {
            notify('error', 'Error de conexion eliminando el proveedor.');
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

            const productsBtn = target.closest('.js-proveedor-products');
            if (productsBtn instanceof HTMLElement) {
                openProductsModal(Number(productsBtn.dataset.id || 0));
                return;
            }

            const editBtn = target.closest('.js-proveedor-edit');
            if (editBtn instanceof HTMLElement) {
                openEditModal(Number(editBtn.dataset.id || 0));
                return;
            }

            const deleteBtn = target.closest('.js-proveedor-delete');
            if (deleteBtn instanceof HTMLElement) {
                deleteProveedor(Number(deleteBtn.dataset.id || 0));
            }
        });

        if (form.form instanceof HTMLFormElement) {
            form.form.addEventListener('submit', (event) => {
                event.preventDefault();
                submitForm();
            });
        }

        if (modalEl instanceof HTMLElement) {
            modalEl.addEventListener('hidden.bs.modal', () => {
                clearErrors();
            });
        }

        if (productsModalEl instanceof HTMLElement) {
            productsModalEl.addEventListener('hidden.bs.modal', () => {
                if (providerProducts.summary instanceof HTMLElement) {
                    providerProducts.summary.innerHTML = '';
                }
                if (providerProducts.tbody instanceof HTMLElement) {
                    providerProducts.tbody.innerHTML = '<tr><td colspan="6" class="py-4 text-muted">Selecciona un proveedor para visualizar sus productos.</td></tr>';
                }
                if (providerProducts.mobileCards instanceof HTMLElement) {
                    providerProducts.mobileCards.innerHTML = '';
                }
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
        .finally(() => {
            loadList();
        });
}
