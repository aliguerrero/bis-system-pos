const initConfiguracionSucursalesModule = (scope = document) => {
    const sucursalRoot = scope.querySelector('#sucursales-crud');

    if (sucursalRoot) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const listUrl = sucursalRoot.dataset.listUrl || '';
    const storeUrl = sucursalRoot.dataset.storeUrl || '';
    const updateUrlTemplate = sucursalRoot.dataset.updateUrlTemplate || '';
    const deleteUrlTemplate = sucursalRoot.dataset.deleteUrlTemplate || '';

    const tbodyNode = sucursalRoot.querySelector('.js-sucursal-tbody');
    const paginationNode = sucursalRoot.querySelector('.js-sucursal-pagination');
    const searchNode = sucursalRoot.querySelector('.js-sucursal-search');
    const refreshNode = sucursalRoot.querySelector('.js-sucursal-refresh');
    const createNode = document.querySelector('.js-sucursal-create-open');

    const modalElement = document.getElementById('sucursalModal');
    const modal = modalElement ? new bootstrap.Modal(modalElement) : null;
    const formNode = modalElement?.querySelector('.js-sucursal-form');
    const modalTitleNode = modalElement?.querySelector('.js-sucursal-modal-title');
    const submitNode = modalElement?.querySelector('.js-sucursal-submit');

    const inputId = modalElement?.querySelector('.js-sucursal-id');
    const inputCodigo = modalElement?.querySelector('.js-sucursal-codigo');
    const inputNombre = modalElement?.querySelector('.js-sucursal-nombre');
    const inputDireccion = modalElement?.querySelector('.js-sucursal-direccion');
    const inputActivo = modalElement?.querySelector('.js-sucursal-activo');

    const errorCodigo = modalElement?.querySelector('.js-error-codigo');
    const errorNombre = modalElement?.querySelector('.js-error-nombre');
    const errorDireccion = modalElement?.querySelector('.js-error-direccion');

    let currentPage = 1;
    let currentSearch = '';
    let requestToken = 0;
    let rowsById = new Map();
    let searchTimeout = null;

    const getAlerts = () => window.BISAlerts || null;

    const notify = (type, message) => {
        if (!message) {
            return;
        }

        const alerts = getAlerts();
        if (alerts?.toast) {
            alerts.toast(type, message);
            return;
        }

        if (alerts?.modal) {
            alerts.modal({
                type: type === 'error' ? 'error' : 'info',
                title: type === 'error' ? 'Error' : 'Notificacion',
                message,
            });
        }
    };

    const confirmAction = async ({
        title = 'Confirmar accion',
        text = 'Deseas continuar?',
        confirmButtonText = 'Si, continuar',
        cancelButtonText = 'Cancelar',
        icon = 'question',
    } = {}) => {
        const alerts = getAlerts();

        if (!alerts?.confirm) {
            notify('warning', 'No se pudo mostrar la confirmacion. Recarga la pagina.');
            return false;
        }

        const result = await alerts.confirm({
            icon,
            title,
            text,
            showCancelButton: true,
            confirmButtonText,
            cancelButtonText,
            confirmButtonColor: '#111827',
            cancelButtonColor: '#6b7280',
        });

        return Boolean(result?.isConfirmed);
    };

    const initTooltips = () => {
        const tooltipTargets = document.querySelectorAll('#sucursales-crud [data-bs-toggle="tooltip"], #sucursalModal [data-bs-toggle="tooltip"]');
        tooltipTargets.forEach((element) => {
            bootstrap.Tooltip.getOrCreateInstance(element);
        });
    };

    const clearFieldErrors = () => {
        [inputCodigo, inputNombre, inputDireccion].forEach((input) => input?.classList.remove('is-invalid'));
        [errorCodigo, errorNombre, errorDireccion].forEach((node) => {
            if (node) {
                node.textContent = '';
            }
        });
    };

    const setFieldError = (field, message) => {
        const map = {
            codigo: [inputCodigo, errorCodigo],
            nombre: [inputNombre, errorNombre],
            direccion: [inputDireccion, errorDireccion],
        };

        const target = map[field];
        if (!target) {
            return;
        }

        const [input, error] = target;
        input?.classList.add('is-invalid');
        if (error) {
            error.textContent = message;
        }
    };

    const resetForm = () => {
        if (formNode instanceof HTMLFormElement) {
            formNode.reset();
        }
        if (inputId) {
            inputId.value = '';
        }
        if (inputActivo) {
            inputActivo.checked = true;
        }
        if (modalTitleNode) {
            modalTitleNode.textContent = 'Nueva sucursal';
        }
        clearFieldErrors();
    };

    const openCreateModal = () => {
        resetForm();
        modal?.show();
    };

    const openEditModal = (record) => {
        if (!record) {
            return;
        }
        clearFieldErrors();
        if (inputId) inputId.value = String(record.id ?? '');
        if (inputCodigo) inputCodigo.value = record.codigo ?? '';
        if (inputNombre) inputNombre.value = record.nombre ?? '';
        if (inputDireccion) inputDireccion.value = record.direccion ?? '';
        if (inputActivo) inputActivo.checked = Boolean(record.activo);
        if (modalTitleNode) modalTitleNode.textContent = 'Editar sucursal';
        modal?.show();
    };

    const setTableLoading = () => {
        if (!tbodyNode) {
            return;
        }
        tbodyNode.innerHTML = '<tr><td colspan="6" class="py-4 text-muted">Cargando sucursales...</td></tr>';
    };

    const buildListUrl = (page, search) => {
        const params = new URLSearchParams();
        params.set('page', String(page));
        if (search) {
            params.set('q', search);
        }
        return `${listUrl}?${params.toString()}`;
    };

    const renderPagination = (pagination) => {
        if (!paginationNode) {
            return;
        }

        const totalPages = Number(pagination?.last_page || 1);
        const page = Number(pagination?.current_page || 1);

        if (totalPages <= 1) {
            paginationNode.innerHTML = '';
            return;
        }

        const pages = [];
        const start = Math.max(1, page - 2);
        const end = Math.min(totalPages, page + 2);

        for (let i = start; i <= end; i += 1) {
            pages.push(`
                <button type="button" class="master-page-btn ${i === page ? 'is-active' : ''}" data-page="${i}">
                    ${i}
                </button>
            `);
        }

        paginationNode.innerHTML = `
            <button type="button" class="master-page-btn" data-page="${Math.max(1, page - 1)}" ${page <= 1 ? 'disabled' : ''}>Anterior</button>
            ${pages.join('')}
            <button type="button" class="master-page-btn" data-page="${Math.min(totalPages, page + 1)}" ${page >= totalPages ? 'disabled' : ''}>Siguiente</button>
            <span class="master-page-info">Pagina ${page} de ${totalPages}</span>
        `;
    };

    const escapeHtml = (value) =>
        String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');

    const renderRows = (rows) => {
        if (!tbodyNode) {
            return;
        }

        rowsById = new Map();
        rows.forEach((row) => rowsById.set(Number(row.id), row));

        if (!rows.length) {
            tbodyNode.innerHTML = '<tr><td colspan="6" class="py-4 text-muted">No hay sucursales registradas.</td></tr>';
            return;
        }

        tbodyNode.innerHTML = rows.map((row) => `
            <tr>
                <td>${escapeHtml(row.codigo ?? '-')}</td>
                <td>${escapeHtml(row.nombre ?? '-')}</td>
                <td>${escapeHtml(row.direccion ?? '-')}</td>
                <td>
                    <span class="table-status ${row.activo ? 'is-success' : 'is-neutral'}">
                        ${escapeHtml(row.estado ?? 'N/A')}
                    </span>
                </td>
                <td>${escapeHtml(row.creada_el ?? '-')}</td>
                <td class="text-end">
                    <button type="button" class="btn btn-sm page-btn-soft js-sucursal-edit" data-id="${row.id}">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-danger js-sucursal-delete" data-id="${row.id}">
                        <i class="bi bi-trash" aria-hidden="true"></i>
                    </button>
                </td>
            </tr>
        `).join('');
    };

    const loadRows = async (page = 1, search = '') => {
        requestToken += 1;
        const token = requestToken;
        setTableLoading();

        try {
            const response = await fetch(buildListUrl(page, search), {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) {
                throw new Error('No se pudo cargar la lista.');
            }

            const payload = await response.json();

            if (token !== requestToken) {
                return;
            }

            renderRows(Array.isArray(payload.rows) ? payload.rows : []);
            renderPagination(payload.pagination);
        } catch (error) {
            if (tbodyNode) {
                tbodyNode.innerHTML = '<tr><td colspan="6" class="py-4 text-danger">Error cargando sucursales.</td></tr>';
            }
            if (paginationNode) {
                paginationNode.innerHTML = '';
            }
        }
    };

    const submitForm = async (event) => {
        event.preventDefault();
        if (!(formNode instanceof HTMLFormElement)) {
            return;
        }

        clearFieldErrors();

        const formData = new FormData(formNode);
        const id = formData.get('id');
        const hasId = id !== null && String(id).trim() !== '';
        const endpoint = hasId ? updateUrlTemplate.replace('__id__', encodeURIComponent(String(id))) : storeUrl;

        if (hasId) {
            formData.append('_method', 'PUT');
        }

        if (!formData.has('activo')) {
            formData.append('activo', '0');
        } else {
            formData.set('activo', '1');
        }

        if (submitNode instanceof HTMLButtonElement) {
            submitNode.disabled = true;
        }

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: formData,
            });

            if (response.status === 422) {
                const payload = await response.json();
                const errors = payload.errors || {};
                Object.keys(errors).forEach((field) => {
                    setFieldError(field, Array.isArray(errors[field]) ? errors[field][0] : String(errors[field]));
                });
                return;
            }

            if (!response.ok) {
                throw new Error('No se pudo guardar la sucursal.');
            }

            modal?.hide();
            currentPage = 1;
            await loadRows(currentPage, currentSearch);
            notify('success', hasId ? 'Sucursal actualizada correctamente.' : 'Sucursal creada correctamente.');
        } catch (error) {
            notify('error', error.message || 'Ocurrio un error guardando la sucursal.');
        } finally {
            if (submitNode instanceof HTMLButtonElement) {
                submitNode.disabled = false;
            }
        }
    };

    const deleteRecord = async (id) => {
        if (!Number.isInteger(id) || id <= 0) {
            return;
        }

        const confirmed = await confirmAction({
            title: 'Eliminar sucursal',
            text: 'Esta accion eliminara la sucursal seleccionada. Deseas continuar?',
            confirmButtonText: 'Si, eliminar',
            cancelButtonText: 'Cancelar',
            icon: 'warning',
        });

        if (!confirmed) {
            return;
        }

        const formData = new FormData();
        formData.append('_method', 'DELETE');

        try {
            const response = await fetch(deleteUrlTemplate.replace('__id__', encodeURIComponent(String(id))), {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: formData,
            });

            if (!response.ok) {
                const payload = await response.json().catch(() => ({}));
                throw new Error(payload.message || 'No se pudo eliminar la sucursal.');
            }

            await loadRows(currentPage, currentSearch);
            notify('success', 'Sucursal eliminada correctamente.');
        } catch (error) {
            notify('error', error.message || 'No se pudo eliminar la sucursal.');
        }
    };

    if (createNode) {
        createNode.addEventListener('click', openCreateModal);
    }

    if (refreshNode) {
        refreshNode.addEventListener('click', () => {
            loadRows(currentPage, currentSearch);
        });
    }

    if (searchNode) {
        searchNode.addEventListener('input', () => {
            const value = searchNode.value.trim();
            if (searchTimeout) {
                clearTimeout(searchTimeout);
            }
            searchTimeout = setTimeout(() => {
                currentSearch = value;
                currentPage = 1;
                loadRows(currentPage, currentSearch);
            }, 300);
        });
    }

    if (formNode) {
        formNode.addEventListener('submit', submitForm);
    }

    if (tbodyNode) {
        tbodyNode.addEventListener('click', (event) => {
            const target = event.target;
            if (!(target instanceof HTMLElement)) {
                return;
            }

            const editButton = target.closest('.js-sucursal-edit');
            if (editButton instanceof HTMLElement) {
                const id = Number(editButton.dataset.id);
                openEditModal(rowsById.get(id));
                return;
            }

            const deleteButton = target.closest('.js-sucursal-delete');
            if (deleteButton instanceof HTMLElement) {
                deleteRecord(Number(deleteButton.dataset.id));
            }
        });
    }

    if (paginationNode) {
        paginationNode.addEventListener('click', (event) => {
            const target = event.target;
            if (!(target instanceof HTMLElement)) {
                return;
            }

            const pageValue = target.dataset.page;
            if (!pageValue) {
                return;
            }

            const parsed = Number(pageValue);
            if (!Number.isInteger(parsed) || parsed < 1 || parsed === currentPage) {
                return;
            }

            currentPage = parsed;
            loadRows(currentPage, currentSearch);
        });
    }

    initTooltips();
    loadRows(currentPage, currentSearch);
}

};

initConfiguracionSucursalesModule(document);
window.addEventListener('bis:app-content-mounted', (event) => {
    const scope = event?.detail?.root instanceof HTMLElement ? event.detail.root : document;
    initConfiguracionSucursalesModule(scope);
});

