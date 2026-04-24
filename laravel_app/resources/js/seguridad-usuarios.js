import { playScannerSound } from './scanner-sound';

const initSecurityUsers = (scope = document) => {
    const roots = Array.from(scope.querySelectorAll('#seguridad-usuarios-app'));

    roots.forEach((root) => {
        if (!(root instanceof HTMLElement) || root.dataset.securityUsersReady === '1') {
            return;
        }
        root.dataset.securityUsersReady = '1';

        const isEmbedded = String(root.dataset.isEmbed || '0') === '1' || window.self !== window.top;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const frameShellFullscreenMessageType = 'bis:frame-shell-fullscreen';
        const frameShellFullscreenStateType = 'bis:frame-shell-fullscreen-state';
        const localFullscreenClass = 'security-users-local-fullscreen-open';

        const routeWithId = (template, id) => String(template || '').replace('__id__', encodeURIComponent(String(id)));
        const e = (value) => {
            const div = document.createElement('div');
            div.textContent = value === null || value === undefined ? '' : String(value);
            return div.innerHTML;
        };
        const n = (value, decimals = 0) => Number(value || 0).toLocaleString('es-VE', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals,
        });

        const urls = {
            list: String(root.dataset.listUrl || ''),
            options: String(root.dataset.optionsUrl || ''),
            show: String(root.dataset.showUrlTemplate || ''),
            store: String(root.dataset.storeUrl || ''),
            update: String(root.dataset.updateUrlTemplate || ''),
            activate: String(root.dataset.activateUrlTemplate || ''),
            deactivate: String(root.dataset.deactivateUrlTemplate || ''),
            lock: String(root.dataset.lockUrlTemplate || ''),
            unlock: String(root.dataset.unlockUrlTemplate || ''),
            destroy: String(root.dataset.deleteUrlTemplate || ''),
        };

        const ui = {
            search: root.querySelector('.js-security-users-search'),
            searchScanner: root.querySelector('.js-security-users-search-scanner'),
            statusFilter: root.querySelector('.js-security-users-status-filter'),
            roleFilter: root.querySelector('.js-security-users-role-filter'),
            branchFilter: root.querySelector('.js-security-users-branch-filter'),
            refresh: root.querySelector('.js-security-users-refresh'),
            fullscreen: root.querySelector('.js-security-users-fullscreen'),
            selectPage: root.querySelector('.js-security-users-select-page'),
            clearSelection: root.querySelector('.js-security-users-clear-selection'),
            deleteSelected: root.querySelector('.js-security-users-delete-selected'),
            deleteSelectedCount: root.querySelector('.js-security-users-delete-selected-count'),
            pageCheck: root.querySelector('.js-security-users-page-check'),
            create: root.querySelector('.js-security-users-create'),
            tbody: root.querySelector('.js-security-users-tbody'),
            mobileCards: root.querySelector('.js-security-users-mobile-cards'),
            pagination: root.querySelector('.js-security-users-pagination'),
            kpiTotal: root.querySelector('.js-security-users-kpi-total'),
            kpiActive: root.querySelector('.js-security-users-kpi-active'),
            kpiLocked: root.querySelector('.js-security-users-kpi-locked'),
            kpiAdmins: root.querySelector('.js-security-users-kpi-admins'),
        };

        const modalEl = document.getElementById('securityUserModal');
        const detailModalEl = document.getElementById('securityUserDetailModal');
        const scannerModalEl = document.getElementById('securityUserScannerModal');

        [modalEl, detailModalEl, scannerModalEl].forEach((modal) => {
            if (modal instanceof HTMLElement && modal.parentElement !== document.body) {
                document.body.appendChild(modal);
            }
        });

        const modal = modalEl instanceof HTMLElement && window.bootstrap?.Modal
            ? window.bootstrap.Modal.getOrCreateInstance(modalEl)
            : null;
        const detailModal = detailModalEl instanceof HTMLElement && window.bootstrap?.Modal
            ? window.bootstrap.Modal.getOrCreateInstance(detailModalEl)
            : null;
        const scannerModal = scannerModalEl instanceof HTMLElement && window.bootstrap?.Modal
            ? window.bootstrap.Modal.getOrCreateInstance(scannerModalEl)
            : null;

        const form = {
            form: modalEl?.querySelector('.js-security-user-form'),
            title: modalEl?.querySelector('.js-security-user-modal-title'),
            submit: modalEl?.querySelector('.js-security-user-submit'),
            id: modalEl?.querySelector('.js-security-user-id'),
            username: modalEl?.querySelector('.js-security-user-username'),
            email: modalEl?.querySelector('.js-security-user-email'),
            firstName: modalEl?.querySelector('.js-security-user-first-name'),
            lastName: modalEl?.querySelector('.js-security-user-last-name'),
            branch: modalEl?.querySelector('.js-security-user-branch'),
            status: modalEl?.querySelector('.js-security-user-status'),
            roles: modalEl?.querySelector('.js-security-user-roles'),
            password: modalEl?.querySelector('.js-security-user-password'),
            passwordConfirmation: modalEl?.querySelector('.js-security-user-password-confirmation'),
            passwordToggles: modalEl ? Array.from(modalEl.querySelectorAll('.js-security-user-password-toggle')) : [],
            errors: {
                username: modalEl?.querySelector('.js-security-user-error-username'),
                email: modalEl?.querySelector('.js-security-user-error-email'),
                first_name: modalEl?.querySelector('.js-security-user-error-first_name'),
                last_name: modalEl?.querySelector('.js-security-user-error-last_name'),
                sucursal_id: modalEl?.querySelector('.js-security-user-error-sucursal_id'),
                status: modalEl?.querySelector('.js-security-user-error-status'),
                roles: modalEl?.querySelector('.js-security-user-error-roles'),
                password: modalEl?.querySelector('.js-security-user-error-password'),
            },
        };

        const detail = {
            title: detailModalEl?.querySelector('.js-security-user-detail-title'),
            subtitle: detailModalEl?.querySelector('.js-security-user-detail-subtitle'),
            hero: detailModalEl?.querySelector('.js-security-user-detail-hero'),
            relations: detailModalEl?.querySelector('.js-security-user-detail-relations'),
            sessions: detailModalEl?.querySelector('.js-security-user-detail-sessions'),
            devices: detailModalEl?.querySelector('.js-security-user-detail-devices'),
            attempts: detailModalEl?.querySelector('.js-security-user-detail-attempts'),
            audit: detailModalEl?.querySelector('.js-security-user-detail-audit'),
        };

        const resetDetailTabs = () => {
            if (!(detailModalEl instanceof HTMLElement) || !window.bootstrap?.Tab) return;
            const defaultTrigger = detailModalEl.querySelector('.js-security-detail-tab-trigger[data-detail-default="true"]')
                || detailModalEl.querySelector('.js-security-detail-tab-trigger');
            if (!(defaultTrigger instanceof HTMLElement)) return;
            window.bootstrap.Tab.getOrCreateInstance(defaultTrigger).show();
        };

        const scanner = {
            video: scannerModalEl?.querySelector('.js-security-user-scanner-video'),
            status: scannerModalEl?.querySelector('.js-security-user-scanner-status'),
            camera: scannerModalEl?.querySelector('.js-security-user-scanner-camera'),
            start: scannerModalEl?.querySelector('.js-security-user-scanner-start'),
            stop: scannerModalEl?.querySelector('.js-security-user-scanner-stop'),
            file: scannerModalEl?.querySelector('.js-security-user-scanner-file'),
            stream: null,
            detector: null,
            raf: 0,
            busy: false,
            devices: [],
        };

        const state = {
            page: 1,
            perPage: 12,
            rows: new Map(),
            roles: [],
            branches: [],
            statuses: [
                { value: 'active', label: 'Activo' },
                { value: 'inactive', label: 'Inactivo' },
                { value: 'locked', label: 'Bloqueado' },
            ],
            selectedUsers: new Map(),
            requestToken: 0,
            fullscreen: false,
            bulkDeleteBusy: false,
            searchTimer: 0,
        };

        const alerts = () => window.BISAlerts || null;

        const notify = (type, message) => {
            const text = String(message || '').trim();
            if (text === '') return;
            const alertApi = alerts();
            if (alertApi?.toast) {
                alertApi.toast(type, text);
                return;
            }
            window.alert(text);
        };

        const confirmAction = async (title, text) => {
            const alertApi = alerts();
            if (!alertApi?.confirm) {
                return window.confirm(`${title}\n\n${text}`);
            }

            const result = await alertApi.confirm({
                icon: 'warning',
                title,
                text,
                confirmButtonText: 'Si, continuar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#111827',
            });

            return Boolean(result?.isConfirmed);
        };

        const confirmWithKeyword = async ({
            title,
            text,
            keyword = 'CONFIRMAR',
            confirmButtonText = 'Confirmar',
        }) => {
            const alertApi = alerts();
            if (!alertApi?.confirm) {
                const value = window.prompt(`${title}\n\n${text}\n\nEscribe ${keyword} para continuar.`);
                return value === keyword;
            }

            const result = await alertApi.confirm({
                icon: 'warning',
                title,
                text,
                input: 'text',
                inputPlaceholder: keyword,
                confirmButtonText,
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#b91c1c',
                preConfirm: (value) => {
                    if (String(value || '').trim() !== keyword) {
                        window.Swal?.showValidationMessage?.(`Debes escribir ${keyword} exactamente.`);
                        return false;
                    }
                    return true;
                },
            });

            return Boolean(result?.isConfirmed);
        };

        const showMessageModal = (type, title, message) => {
            const alertApi = alerts();
            if (alertApi?.modal) {
                alertApi.modal(type, title, message);
                return;
            }
            notify(type, `${title}\n\n${message}`);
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

        const statusChip = (row) => {
            const badge = String(row?.estado_badge || '').trim() || 'is-danger';
            return `<span class="products-mobile-chip security-status-chip security-user-status-chip ${e(badge)}">${e(row?.estado || 'Inactivo')}</span>`;
        };

        const statusHelp = (row) => {
            const status = String(row?.status || '');
            if (status === 'locked') {
                return String(row?.locked_until_label || '').trim() !== ''
                    ? `Bloqueado hasta ${e(row.locked_until_label)}`
                    : 'Bloqueo temporal';
            }
            if (Number(row?.failed_attempts || 0) > 0) {
                return `${n(row.failed_attempts)} intento(s) fallido(s)`;
            }
            return String(row?.last_login_label || 'Sin acceso');
        };

        const userMainMarkup = (row) => `
            <div class="security-users-table-main">
                <span class="security-users-avatar" aria-hidden="true">${e(row?.inicial || 'U')}</span>
                <div class="min-w-0">
                    <div class="security-users-table-name">${e(row?.nombre || row?.username || 'Usuario')}</div>
                    <div class="security-users-table-meta">@${e(row?.username || 'usuario')}</div>
                </div>
            </div>
        `;

        const actionButtons = (row) => {
            const id = Number(row?.id || 0);
            const status = String(row?.status || 'inactive');
            const activate = status === 'inactive'
                ? `
                    <button type="button" class="btn btn-sm master-action-btn security-user-action-btn-activate js-security-user-activate" data-id="${id}" title="Activar usuario" aria-label="Activar usuario">
                        <i class="bi bi-person-check-fill" aria-hidden="true"></i>
                    </button>
                `
                : '';
            const lock = status === 'active'
                ? `
                    <button type="button" class="btn btn-sm master-action-btn security-user-action-btn-lock js-security-user-lock" data-id="${id}" title="Bloquear usuario" aria-label="Bloquear usuario">
                        <i class="bi bi-lock-fill" aria-hidden="true"></i>
                    </button>
                `
                : '';
            const unlock = status === 'locked'
                ? `
                    <button type="button" class="btn btn-sm master-action-btn security-user-action-btn-unlock js-security-user-unlock" data-id="${id}" title="Desbloquear usuario" aria-label="Desbloquear usuario">
                        <i class="bi bi-unlock-fill" aria-hidden="true"></i>
                    </button>
                `
                : '';

            return `
                <div class="security-users-actions">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-view js-security-user-view" data-id="${id}" title="Ver actividad" aria-label="Ver actividad">
                        <i class="bi bi-eye-fill" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-security-user-edit" data-id="${id}" title="Editar usuario" aria-label="Editar usuario">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    </button>
                    ${activate}${lock}${unlock}
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-security-user-delete" data-id="${id}" title="Eliminar usuario" aria-label="Eliminar usuario">
                        <i class="bi bi-trash3-fill" aria-hidden="true"></i>
                    </button>
                </div>
            `;
        };

        const paginationMarkup = (meta) => {
            const current = Number(meta?.current_page || 1);
            const last = Math.max(1, Number(meta?.last_page || 1));
            if (last <= 1) {
                return '';
            }

            const start = Math.max(1, current - 2);
            const end = Math.min(last, start + 4);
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

        const rememberSelectedUser = (row) => {
            const userId = Number(row?.id || 0);
            if (userId <= 0) return;
            state.selectedUsers.set(userId, {
                id: userId,
                nombre: String(row?.nombre || row?.username || `Usuario #${userId}`),
                username: String(row?.username || ''),
                status: String(row?.status || ''),
            });
        };

        const isUserSelected = (id) => state.selectedUsers.has(Number(id || 0));
        const selectedIds = () => Array.from(state.selectedUsers.keys())
            .map((id) => Number(id || 0))
            .filter((id) => id > 0);

        const selectionPreview = (ids, limit = 4) => {
            const names = ids
                .map((id) => state.selectedUsers.get(Number(id || 0)) || state.rows.get(Number(id || 0)) || null)
                .filter(Boolean)
                .map((item) => String(item?.nombre || item?.username || '').trim())
                .filter((name) => name !== '')
                .slice(0, limit);
            const remainder = Math.max(0, ids.length - names.length);

            if (!names.length) {
                return `${ids.length} usuario(s) seleccionado(s)`;
            }

            return remainder > 0 ? `${names.join(', ')} y ${remainder} mas` : names.join(', ');
        };

        const syncSelectionState = () => {
            root.querySelectorAll('.js-security-user-check').forEach((node) => {
                if (!(node instanceof HTMLInputElement)) return;
                node.checked = isUserSelected(node.dataset.id);
            });

            root.querySelectorAll('.js-security-user-selectable').forEach((node) => {
                if (!(node instanceof HTMLElement)) return;
                const selected = isUserSelected(node.dataset.id);
                node.classList.toggle('is-selected', selected);
                node.dataset.selected = selected ? '1' : '0';
                node.setAttribute('aria-selected', selected ? 'true' : 'false');
            });

            const visibleIds = Array.from(state.rows.keys()).filter((id) => Number(id || 0) > 0);
            const selectedVisibleCount = visibleIds.filter((id) => state.selectedUsers.has(id)).length;
            const totalSelected = state.selectedUsers.size;

            if (ui.pageCheck instanceof HTMLInputElement) {
                ui.pageCheck.disabled = visibleIds.length === 0 || state.bulkDeleteBusy;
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

        const toggleSelection = (id, selected = null) => {
            const userId = Number(id || 0);
            if (userId <= 0 || state.bulkDeleteBusy) return false;

            const nextSelected = selected === null ? !isUserSelected(userId) : Boolean(selected);
            if (nextSelected) {
                rememberSelectedUser(state.rows.get(userId) || state.selectedUsers.get(userId) || { id: userId });
            } else {
                state.selectedUsers.delete(userId);
            }
            syncSelectionState();
            return nextSelected;
        };

        const selectVisibleUsers = () => {
            Array.from(state.rows.values()).forEach((row) => rememberSelectedUser(row));
            syncSelectionState();
        };

        const clearSelectedUsers = (ids = null) => {
            if (Array.isArray(ids) && ids.length) {
                ids.forEach((id) => state.selectedUsers.delete(Number(id || 0)));
            } else {
                state.selectedUsers.clear();
            }
            syncSelectionState();
        };

        const renderCards = (rows) => {
            if (!(ui.mobileCards instanceof HTMLElement)) return;
            if (!rows.length) {
                ui.mobileCards.innerHTML = '<div class="products-mobile-empty">No hay usuarios registrados.</div>';
                syncSelectionState();
                return;
            }

            ui.mobileCards.innerHTML = rows.map((row) => {
                const id = Number(row?.id || 0);
                const selected = isUserSelected(id);
                const relationText = Number(row?.relations_count || 0) > 0
                    ? `${n(row.relations_count)} relacion(es)`
                    : 'Sin relaciones criticas';

                return `
                    <article class="products-mobile-card security-users-mobile-card js-security-user-selectable is-selectable ${selected ? 'is-selected' : ''}" data-id="${id}" data-selected="${selected ? '1' : '0'}" aria-selected="${selected ? 'true' : 'false'}">
                        <div class="products-mobile-card-head">
                            <div class="products-mobile-card-head-main">
                                <input type="checkbox" class="form-check-input js-security-user-check" data-id="${id}" aria-label="Seleccionar ${e(row?.nombre || 'usuario')}" ${selected ? 'checked' : ''}>
                                ${userMainMarkup(row)}
                            </div>
                            ${statusChip(row)}
                        </div>
                        <div class="products-mobile-card-body">
                            <div class="security-users-mobile-block">
                                <span><i class="bi bi-envelope" aria-hidden="true"></i> ${e(row?.email || 'Sin correo')}</span>
                                <span><i class="bi bi-shop-window" aria-hidden="true"></i> ${e(row?.sucursal_label || 'Sin sucursal')}</span>
                                <span><i class="bi bi-shield-check" aria-hidden="true"></i> ${e(row?.roles_label || 'Sin rol')}</span>
                                <span><i class="bi bi-clock-history" aria-hidden="true"></i> ${e(statusHelp(row))}</span>
                                <span><i class="bi bi-diagram-3" aria-hidden="true"></i> ${e(relationText)}</span>
                            </div>
                        </div>
                        <div class="products-mobile-foot">
                            ${actionButtons(row)}
                        </div>
                    </article>
                `;
            }).join('');

            syncSelectionState();
        };

        const renderTable = (rows) => {
            if (!(ui.tbody instanceof HTMLElement)) return;
            if (!rows.length) {
                ui.tbody.innerHTML = '<tr><td colspan="8" class="py-4 text-muted">No hay usuarios con estos filtros.</td></tr>';
                syncSelectionState();
                return;
            }

            ui.tbody.innerHTML = rows.map((row) => {
                const id = Number(row?.id || 0);
                const selected = isUserSelected(id);
                return `
                    <tr class="js-security-user-selectable is-selectable ${selected ? 'is-selected' : ''}" data-id="${id}" data-selected="${selected ? '1' : '0'}" aria-selected="${selected ? 'true' : 'false'}">
                        <td class="products-select-col">
                            <input type="checkbox" class="form-check-input js-security-user-check" data-id="${id}" aria-label="Seleccionar ${e(row?.nombre || 'usuario')}" ${selected ? 'checked' : ''}>
                        </td>
                        <td>${userMainMarkup(row)}</td>
                        <td>
                            <div class="security-users-table-name">${e(row?.email || 'Sin correo')}</div>
                            <div class="security-users-table-meta">${e(row?.first_name || '')} ${e(row?.last_name || '')}</div>
                        </td>
                        <td><div class="security-users-role-list">${e(row?.roles_label || 'Sin rol')}</div></td>
                        <td>
                            <span class="security-users-table-name">${e(row?.sucursal_label || 'Sin sucursal')}</span>
                            ${row?.sucursal_activo === false ? '<div class="security-users-table-meta">Sucursal inactiva</div>' : ''}
                        </td>
                        <td>
                            <div class="security-users-table-name">${e(row?.last_login_label || 'Sin acceso')}</div>
                            <div class="security-users-table-meta">${e(statusHelp(row))}</div>
                        </td>
                        <td>${statusChip(row)}</td>
                        <td class="text-end master-actions-col">${actionButtons(row)}</td>
                    </tr>
                `;
            }).join('');

            syncSelectionState();
        };

        const syncSummary = (summary) => {
            if (ui.kpiTotal instanceof HTMLElement) ui.kpiTotal.textContent = n(summary?.total || 0);
            if (ui.kpiActive instanceof HTMLElement) ui.kpiActive.textContent = n(summary?.active || 0);
            if (ui.kpiLocked instanceof HTMLElement) ui.kpiLocked.textContent = n(summary?.locked || 0);
            if (ui.kpiAdmins instanceof HTMLElement) ui.kpiAdmins.textContent = n(summary?.admins_active || 0);
        };

        const renderPagination = (pagination) => {
            if (!(ui.pagination instanceof HTMLElement)) return;
            ui.pagination.innerHTML = paginationMarkup(pagination);
        };

        const populateSelect = (select, options, placeholder, valueKey = 'value') => {
            if (!(select instanceof HTMLSelectElement)) return;
            const current = select.value;
            select.innerHTML = `<option value="">${e(placeholder)}</option>${options.map((option) => `
                <option value="${e(option?.[valueKey] ?? option?.id ?? '')}">${e(option?.label || option?.nombre || option?.value || '')}</option>
            `).join('')}`;
            select.value = current;
        };

        const populateFormOptions = () => {
            populateSelect(ui.statusFilter, state.statuses, 'Todos los estados');
            populateSelect(ui.roleFilter, state.roles, 'Todos los roles', 'id');
            populateSelect(ui.branchFilter, state.branches, 'Todas las sucursales', 'id');

            if (form.branch instanceof HTMLSelectElement) {
                const current = form.branch.value;
                form.branch.innerHTML = '<option value="">Sin sucursal</option>'
                    + state.branches.map((branch) => `
                        <option value="${e(branch.id)}">${e(branch.label || branch.nombre || '')}${branch.activo === false ? ' (inactiva)' : ''}</option>
                    `).join('');
                form.branch.value = current;
            }

            if (form.status instanceof HTMLSelectElement) {
                const current = form.status.value || 'active';
                form.status.innerHTML = state.statuses.map((status) => `
                    <option value="${e(status.value)}">${e(status.label)}</option>
                `).join('');
                form.status.value = current;
            }

            if (form.roles instanceof HTMLSelectElement) {
                const selected = Array.from(form.roles.selectedOptions).map((option) => String(option.value));
                form.roles.innerHTML = state.roles.map((role) => `
                    <option value="${e(role.id)}">${e(role.label || role.nombre || '')}</option>
                `).join('');
                selected.forEach((value) => {
                    const option = Array.from(form.roles.options).find((item) => item.value === value);
                    if (option) option.selected = true;
                });
            }
        };

        const loadOptions = async () => {
            if (urls.options === '') return;
            try {
                const response = await fetch(urls.options, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok) {
                    throw new Error(payload?.message || 'No se pudieron cargar las opciones.');
                }
                state.roles = Array.isArray(payload?.roles) ? payload.roles : [];
                state.branches = Array.isArray(payload?.sucursales) ? payload.sucursales : [];
                state.statuses = Array.isArray(payload?.statuses) && payload.statuses.length
                    ? payload.statuses
                    : state.statuses;
                populateFormOptions();
            } catch (error) {
                notify('error', error?.message || 'No se pudieron cargar las opciones de usuarios.');
            }
        };

        const loadList = async () => {
            if (urls.list === '') return;
            const token = state.requestToken + 1;
            state.requestToken = token;

            const params = new URLSearchParams();
            params.set('page', String(state.page));
            params.set('per_page', String(state.perPage));
            const search = String(ui.search?.value || '').trim();
            if (search !== '') params.set('q', search);
            if (ui.statusFilter?.value) params.set('status', ui.statusFilter.value);
            if (ui.roleFilter?.value) params.set('role_id', ui.roleFilter.value);
            if (ui.branchFilter?.value) params.set('sucursal_id', ui.branchFilter.value);

            if (ui.tbody instanceof HTMLElement && state.rows.size === 0) {
                ui.tbody.innerHTML = '<tr><td colspan="8" class="py-4 text-muted">Cargando usuarios...</td></tr>';
            }

            try {
                const response = await fetch(`${urls.list}?${params.toString()}`, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok) {
                    throw new Error(payload?.message || 'No se pudo cargar la lista de usuarios.');
                }
                if (token !== state.requestToken) return;

                const rows = Array.isArray(payload?.rows) ? payload.rows : [];
                state.rows = new Map(rows.map((row) => [Number(row?.id || 0), row]).filter(([id]) => id > 0));
                renderCards(rows);
                renderTable(rows);
                renderPagination(payload?.pagination || {});
                syncSummary(payload?.summary || {});
            } catch (error) {
                notify('error', error?.message || 'No se pudo cargar la lista de usuarios.');
                renderCards([]);
                renderTable([]);
            }
        };

        const clearErrors = () => {
            Object.values(form.errors).forEach((node) => {
                if (node instanceof HTMLElement) {
                    node.textContent = '';
                }
            });
            [
                form.username,
                form.email,
                form.firstName,
                form.lastName,
                form.branch,
                form.status,
                form.roles,
                form.password,
                form.passwordConfirmation,
            ].forEach((node) => {
                if (node instanceof HTMLElement) {
                    node.classList.remove('is-invalid');
                }
            });
        };

        const showValidationErrors = (errors = {}) => {
            clearErrors();
            Object.entries(errors || {}).forEach(([field, messages]) => {
                const errorNode = form.errors[field] || (field.startsWith('roles') ? form.errors.roles : null);
                const message = Array.isArray(messages) ? messages[0] : String(messages || '');
                if (errorNode instanceof HTMLElement) {
                    errorNode.textContent = message;
                }

                const inputMap = {
                    username: form.username,
                    email: form.email,
                    first_name: form.firstName,
                    last_name: form.lastName,
                    sucursal_id: form.branch,
                    status: form.status,
                    roles: form.roles,
                    password: form.password,
                };
                const input = inputMap[field] || (field.startsWith('roles') ? form.roles : null);
                if (input instanceof HTMLElement) {
                    input.classList.add('is-invalid');
                }
            });
        };

        const setPasswordVisibility = (input, visible) => {
            if (!(input instanceof HTMLInputElement)) return;
            input.type = visible ? 'text' : 'password';

            const selector = `#${input.id || ''}`;
            form.passwordToggles.forEach((button) => {
                if (!(button instanceof HTMLButtonElement) || button.dataset.target !== selector) return;
                const icon = button.querySelector('i');
                button.setAttribute('aria-pressed', visible ? 'true' : 'false');
                button.setAttribute('title', visible ? 'Ocultar clave' : 'Mostrar clave');
                button.setAttribute('aria-label', visible ? 'Ocultar clave' : 'Mostrar clave');
                if (icon instanceof HTMLElement) {
                    icon.className = visible ? 'bi bi-eye-slash' : 'bi bi-eye';
                }
            });
        };

        const resetPasswordVisibility = () => {
            setPasswordVisibility(form.password, false);
            setPasswordVisibility(form.passwordConfirmation, false);
        };

        const selectedRoleIdsFromRow = (row) => Array.isArray(row?.roles)
            ? row.roles.map((role) => Number(role?.id || 0)).filter((id) => id > 0)
            : [];

        const resetForm = (row = null) => {
            clearErrors();
            const isEdit = row !== null;
            if (form.title instanceof HTMLElement) {
                form.title.textContent = isEdit ? 'Editar usuario' : 'Nuevo usuario';
            }
            if (form.id instanceof HTMLInputElement) form.id.value = isEdit ? String(row.id || '') : '';
            if (form.username instanceof HTMLInputElement) form.username.value = isEdit ? String(row.username || '') : '';
            if (form.email instanceof HTMLInputElement) form.email.value = isEdit ? String(row.email || '') : '';
            if (form.firstName instanceof HTMLInputElement) form.firstName.value = isEdit ? String(row.first_name || '') : '';
            if (form.lastName instanceof HTMLInputElement) form.lastName.value = isEdit ? String(row.last_name || '') : '';
            if (form.branch instanceof HTMLSelectElement) form.branch.value = isEdit && row.sucursal_id ? String(row.sucursal_id) : '';
            if (form.status instanceof HTMLSelectElement) form.status.value = isEdit ? String(row.status || 'inactive') : 'active';
            if (form.password instanceof HTMLInputElement) {
                form.password.value = '';
                form.password.required = !isEdit;
            }
            if (form.passwordConfirmation instanceof HTMLInputElement) {
                form.passwordConfirmation.value = '';
                form.passwordConfirmation.required = !isEdit;
            }
            resetPasswordVisibility();
            if (form.roles instanceof HTMLSelectElement) {
                const roleIds = isEdit ? selectedRoleIdsFromRow(row) : [];
                Array.from(form.roles.options).forEach((option) => {
                    option.selected = roleIds.includes(Number(option.value || 0));
                });
            }
        };

        const openCreateModal = () => {
            resetForm();
            modal?.show();
            setTimeout(() => form.username?.focus?.(), 160);
        };

        const openEditModal = (id) => {
            const row = state.rows.get(Number(id || 0));
            if (!row) {
                notify('warning', 'No se encontro el usuario en la pagina actual.');
                return;
            }
            resetForm(row);
            modal?.show();
            setTimeout(() => form.username?.focus?.(), 160);
        };

        const formPayload = () => {
            const roleIds = form.roles instanceof HTMLSelectElement
                ? Array.from(form.roles.selectedOptions).map((option) => Number(option.value || 0)).filter((id) => id > 0)
                : [];
            const payload = {
                username: String(form.username?.value || '').trim(),
                email: String(form.email?.value || '').trim(),
                first_name: String(form.firstName?.value || '').trim(),
                last_name: String(form.lastName?.value || '').trim(),
                sucursal_id: form.branch?.value ? Number(form.branch.value) : null,
                status: String(form.status?.value || 'inactive'),
                roles: roleIds,
            };
            const password = String(form.password?.value || '');
            const confirmation = String(form.passwordConfirmation?.value || '');
            const isEdit = Number(form.id?.value || 0) > 0;
            if (!isEdit || password !== '' || confirmation !== '') {
                payload.password = password;
                payload.password_confirmation = confirmation;
            }
            return payload;
        };

        const submitForm = async () => {
            if (!(form.submit instanceof HTMLButtonElement)) return;
            const id = Number(form.id?.value || 0);
            const isEdit = id > 0;
            const url = isEdit ? routeWithId(urls.update, id) : urls.store;
            if (url === '') return;

            clearErrors();
            form.submit.disabled = true;

            try {
                const response = await fetch(url, {
                    method: isEdit ? 'PUT' : 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify(formPayload()),
                });
                const payload = await response.json().catch(() => ({}));
                if (response.status === 422) {
                    showValidationErrors(payload?.errors || {});
                    notify('warning', payload?.message || 'Revisa los datos del usuario.');
                    return;
                }
                if (!response.ok || payload?.ok === false) {
                    notify('error', payload?.message || 'No se pudo guardar el usuario.');
                    return;
                }

                notify('success', payload?.message || 'Usuario guardado.');
                modal?.hide();
                await loadOptions();
                await loadList();
            } catch {
                notify('error', 'Error de conexion guardando el usuario.');
            } finally {
                form.submit.disabled = false;
            }
        };

        const detailEmpty = (message) => `<div class="security-users-detail-empty">${e(message)}</div>`;

        const setDetailLoading = (message = 'Cargando detalle...') => {
            const loadingMarkup = detailEmpty(message);
            [detail.hero, detail.relations, detail.sessions, detail.devices, detail.attempts, detail.audit].forEach((container) => {
                if (container instanceof HTMLElement) {
                    container.innerHTML = loadingMarkup;
                }
            });
        };

        const renderDetailList = (items, renderer, emptyMessage) => {
            if (!Array.isArray(items) || items.length === 0) {
                return detailEmpty(emptyMessage);
            }
            return items.map(renderer).join('');
        };

        const renderDetail = (data) => {
            if (detail.title instanceof HTMLElement) {
                detail.title.textContent = data?.nombre || data?.username || 'Detalle del usuario';
            }
            if (detail.subtitle instanceof HTMLElement) {
                detail.subtitle.textContent = `@${data?.username || 'usuario'} - ${data?.email || 'sin correo'}`;
            }
            if (detail.hero instanceof HTMLElement) {
                detail.hero.innerHTML = `
                    <div class="security-users-detail-avatar" aria-hidden="true">${e(data?.inicial || 'U')}</div>
                    <div class="security-users-detail-identity min-w-0">
                        <strong>${e(data?.nombre || data?.username || 'Usuario')}</strong>
                        <span>@${e(data?.username || 'usuario')} · ${e(data?.email || 'Sin correo')}</span>
                        <div class="security-users-detail-chips">
                            ${statusChip(data)}
                            <span class="products-mobile-chip">${e(data?.roles_label || 'Sin rol')}</span>
                            <span class="products-mobile-chip">${e(data?.sucursal_label || 'Sin sucursal')}</span>
                        </div>
                    </div>
                    <div class="security-users-detail-access">
                        <small>Ultimo acceso</small>
                        <strong>${e(data?.last_login_label || 'Sin acceso')}</strong>
                        <span>${e(statusHelp(data))}</span>
                    </div>
                `;
            }
            if (detail.relations instanceof HTMLElement) {
                detail.relations.innerHTML = renderDetailList(data?.relations, (item) => `
                    <article class="security-users-detail-item">
                        <strong>${e(item?.label || item?.table || 'Relacion')}</strong>
                        <span>${n(item?.count || 0)} registro(s) · ${item?.critical ? 'Critica' : 'Temporal'}</span>
                    </article>
                `, 'Sin relaciones que afecten eliminacion.');
            }
            if (detail.sessions instanceof HTMLElement) {
                detail.sessions.innerHTML = renderDetailList(data?.sessions, (item) => `
                    <article class="security-users-detail-item">
                        <strong>${e(item?.ip || 'Sesion activa')}</strong>
                        <span>${e(item?.last_activity_label || 'Sin fecha')}</span>
                        <small>${e(item?.user_agent || item?.id || '')}</small>
                    </article>
                `, 'Sin sesiones activas.');
            }
            const deviceItems = Array.isArray(data?.equipos) ? [...data.equipos] : [];
            if (data?.delivery_profile) {
                deviceItems.push({
                    nombre: 'Perfil delivery',
                    codigo: data.delivery_profile.vehiculo_placa || 'Delivery',
                    estado: data.delivery_profile.disponible ? 'Disponible' : 'No disponible',
                    ultimo_acceso_label: data.delivery_profile.ultimo_ping_label,
                });
            }
            if (detail.devices instanceof HTMLElement) {
                detail.devices.innerHTML = renderDetailList(deviceItems, (item) => `
                    <article class="security-users-detail-item">
                        <strong>${e(item?.nombre || 'Equipo')}</strong>
                        <span>${e(item?.codigo || 'Sin codigo')} · ${e(item?.estado || 'Sin estado')}</span>
                        <small>${e(item?.ultimo_acceso_label || '')}</small>
                    </article>
                `, 'Sin equipos POS ni perfil delivery.');
            }
            if (detail.attempts instanceof HTMLElement) {
                detail.attempts.innerHTML = renderDetailList(data?.login_attempts, (item) => `
                    <article class="security-users-detail-item">
                        <strong>${e(item?.estado || 'Acceso')}</strong>
                        <span>${e(item?.created_at_label || 'Sin fecha')} · ${e(item?.ip || 'Sin IP')}</span>
                        <small>${e(item?.user_agent || '')}</small>
                    </article>
                `, 'Sin intentos recientes registrados.');
            }
            if (detail.audit instanceof HTMLElement) {
                detail.audit.innerHTML = renderDetailList(data?.audit, (item) => `
                    <article class="security-users-detail-item">
                        <strong>${e(item?.accion || 'Auditoria')}</strong>
                        <span>${e(item?.tabla || 'users')} #${e(item?.registro_id || '')} · ${e(item?.created_at_label || 'Sin fecha')}</span>
                        <small>${e(item?.detalles || item?.ip || '')}</small>
                    </article>
                `, 'Sin auditoria reciente.');
            }
        };

        const openDetailModal = async (id) => {
            const userId = Number(id || 0);
            if (userId <= 0 || urls.show === '') return;
            resetDetailTabs();
            if (detail.title instanceof HTMLElement) {
                detail.title.textContent = 'Detalle del usuario';
            }
            if (detail.subtitle instanceof HTMLElement) {
                detail.subtitle.textContent = 'Cargando actividad y relaciones de seguridad...';
            }
            setDetailLoading();
            detailModal?.show();

            try {
                const response = await fetch(routeWithId(urls.show, userId), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload?.ok === false) {
                    throw new Error(payload?.message || 'No se pudo cargar el detalle.');
                }
                renderDetail(payload?.data || {});
            } catch (error) {
                notify('error', error?.message || 'No se pudo cargar el detalle del usuario.');
                detailModal?.hide();
            }
        };

        const requestState = async (id, urlTemplate, fallbackMessage) => {
            const userId = Number(id || 0);
            const url = routeWithId(urlTemplate, userId);
            if (userId <= 0 || url === '') {
                return { ok: false, message: 'No se encontro el usuario.' };
            }

            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({}),
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok || payload?.ok === false) {
                return { ok: false, message: payload?.message || fallbackMessage };
            }
            return { ok: true, message: payload?.message || fallbackMessage };
        };

        const changeUserState = async (id, action, { ask = false } = {}) => {
            const row = state.rows.get(Number(id || 0)) || state.selectedUsers.get(Number(id || 0)) || null;
            const config = {
                activate: {
                    url: urls.activate,
                    title: 'Activar usuario',
                    text: `Se permitira el acceso de ${row?.nombre || row?.username || 'este usuario'}.`,
                    fallback: 'Usuario activado correctamente.',
                },
                deactivate: {
                    url: urls.deactivate,
                    title: 'Desactivar usuario',
                    text: `Se cerraran las sesiones activas de ${row?.nombre || row?.username || 'este usuario'}.`,
                    fallback: 'Usuario desactivado correctamente.',
                },
                lock: {
                    url: urls.lock,
                    title: 'Bloquear usuario',
                    text: `Se bloqueara temporalmente el acceso de ${row?.nombre || row?.username || 'este usuario'}.`,
                    fallback: 'Usuario bloqueado correctamente.',
                },
                unlock: {
                    url: urls.unlock,
                    title: 'Desbloquear usuario',
                    text: `Se limpiaran los intentos fallidos y el bloqueo de ${row?.nombre || row?.username || 'este usuario'}.`,
                    fallback: 'Usuario desbloqueado correctamente.',
                },
            }[action];
            if (!config) return { ok: false, message: 'Accion no disponible.' };
            if (ask) {
                const confirmed = await confirmAction(config.title, config.text);
                if (!confirmed) return { ok: false, cancelled: true };
            }

            const result = await requestState(id, config.url, config.fallback);
            if (!result.ok) {
                notify('error', result.message);
                return result;
            }
            notify('success', result.message);
            if (action === 'deactivate') {
                clearSelectedUsers([Number(id || 0)]);
            }
            await loadList();
            return result;
        };

        const relationDetail = (relations = []) => {
            const labels = Array.isArray(relations)
                ? relations.map((relation) => String(relation?.label || '').trim()).filter((label) => label !== '')
                : [];
            return labels.length ? `\n\nRelaciones detectadas:\n- ${labels.join('\n- ')}` : '';
        };

        const requestDeleteUser = async (id) => {
            const userId = Number(id || 0);
            const row = state.rows.get(userId) || state.selectedUsers.get(userId) || null;
            const url = routeWithId(urls.destroy, userId);
            if (userId <= 0 || url === '') {
                return { status: 'error', id: userId, name: row?.nombre || `Usuario #${userId}`, message: 'No se encontro el usuario.' };
            }

            try {
                const response = await fetch(url, {
                    method: 'DELETE',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ confirmation: 'CONFIRMAR' }),
                });
                const payload = await response.json().catch(() => ({}));
                const name = row?.nombre || row?.username || `Usuario #${userId}`;

                if (response.status === 409) {
                    return {
                        status: 'blocked',
                        id: userId,
                        name,
                        message: payload?.message || 'El usuario tiene relaciones que impiden eliminarlo.',
                        relations: Array.isArray(payload?.relations) ? payload.relations : [],
                        canDeactivate: Boolean(payload?.can_deactivate),
                    };
                }

                if (!response.ok || payload?.ok === false) {
                    return {
                        status: 'error',
                        id: userId,
                        name,
                        message: payload?.message || 'No se pudo eliminar el usuario.',
                    };
                }

                return {
                    status: 'deleted',
                    id: userId,
                    name,
                    message: payload?.message || 'Usuario eliminado correctamente.',
                };
            } catch {
                return {
                    status: 'error',
                    id: userId,
                    name: row?.nombre || row?.username || `Usuario #${userId}`,
                    message: 'Error de conexion eliminando el usuario.',
                };
            }
        };

        const deleteUser = async (id) => {
            const userId = Number(id || 0);
            const row = state.rows.get(userId) || state.selectedUsers.get(userId) || null;
            const confirmed = await confirmWithKeyword({
                title: 'Eliminar usuario',
                text: `Esta accion intentara eliminar ${String(row?.nombre || row?.username || 'el usuario')} de forma permanente.`,
                keyword: 'CONFIRMAR',
                confirmButtonText: 'Eliminar',
            });
            if (!confirmed) return;

            const result = await requestDeleteUser(userId);
            if (result.status === 'blocked') {
                const detailText = relationDetail(result.relations);
                if (!result.canDeactivate) {
                    notify('error', `${result.message}${detailText}`);
                    return;
                }
                const deactivate = await confirmAction(
                    'No se puede eliminar',
                    `${result.message}${detailText}\n\nPuedes desactivarlo para mantener la integridad de los datos.`
                );
                if (deactivate) {
                    await changeUserState(userId, 'deactivate');
                }
                return;
            }
            if (result.status !== 'deleted') {
                notify('error', result.message);
                return;
            }

            clearSelectedUsers([userId]);
            notify('success', result.message);
            await loadList();
        };

        const showBulkDeleteSummary = (summary) => {
            const lines = [
                `Eliminados: ${summary.deleted.length}`,
                `Desactivados: ${summary.deactivated.length}`,
                `Bloqueados: ${summary.blocked.length}`,
                `Errores: ${summary.errors.length}`,
            ];
            const blockedLines = summary.blocked.slice(0, 5).map((item) => `${item.name}: ${item.message}`);
            const errorLines = summary.errors.slice(0, 5).map((item) => `${item.name}: ${item.message}`);
            let message = lines.join('\n');
            if (blockedLines.length) message += `\n\nBloqueados:\n- ${blockedLines.join('\n- ')}`;
            if (errorLines.length) message += `\n\nErrores:\n- ${errorLines.join('\n- ')}`;

            showMessageModal(
                summary.blocked.length || summary.errors.length ? 'warning' : 'success',
                'Resultado de eliminacion multiple',
                message
            );
        };

        const deleteSelectedUsers = async () => {
            const ids = selectedIds();
            if (!ids.length) {
                notify('warning', 'Selecciona al menos un usuario.');
                return;
            }

            const confirmed = await confirmWithKeyword({
                title: 'Eliminar usuarios seleccionados',
                text: `Esta accion intentara eliminar ${ids.length} usuario(s) de forma permanente.\n\nSeleccionados: ${selectionPreview(ids)}`,
                keyword: 'CONFIRMAR',
                confirmButtonText: 'Eliminar seleccionados',
            });
            if (!confirmed) return;

            const summary = {
                deleted: [],
                blocked: [],
                deactivated: [],
                errors: [],
            };

            state.bulkDeleteBusy = true;
            syncSelectionState();
            try {
                for (const userId of ids) {
                    const result = await requestDeleteUser(userId);
                    if (result.status === 'deleted') {
                        summary.deleted.push(result);
                        clearSelectedUsers([userId]);
                        continue;
                    }
                    if (result.status === 'blocked') {
                        summary.blocked.push(result);
                        continue;
                    }
                    summary.errors.push(result);
                }

                const blockedIds = summary.blocked
                    .filter((item) => item.canDeactivate)
                    .map((item) => Number(item.id || 0))
                    .filter((id) => id > 0);

                if (blockedIds.length) {
                    const deactivate = await confirmAction(
                        'Usuarios con historial',
                        `Se eliminaron ${summary.deleted.length} usuario(s) y ${summary.blocked.length} quedaron bloqueados por integridad.\n\nBloqueados activos: ${selectionPreview(blockedIds)}\n\nPuedes desactivarlos ahora.`
                    );

                    if (deactivate) {
                        for (const userId of blockedIds) {
                            const result = await requestState(userId, urls.deactivate, 'Usuario desactivado correctamente.');
                            if (result.ok) {
                                const row = state.rows.get(userId) || state.selectedUsers.get(userId) || {};
                                summary.deactivated.push({ id: userId, name: row.nombre || row.username || `Usuario #${userId}`, message: result.message });
                                clearSelectedUsers([userId]);
                                continue;
                            }
                            summary.errors.push({ id: userId, name: `Usuario #${userId}`, message: result.message });
                        }
                    }
                }
            } finally {
                state.bulkDeleteBusy = false;
                syncSelectionState();
            }

            await loadList();
            showBulkDeleteSummary(summary);
        };

        const setScannerStatus = (message, type = '') => {
            if (!(scanner.status instanceof HTMLElement)) return;
            scanner.status.textContent = message;
            scanner.status.classList.toggle('is-error', type === 'error');
            scanner.status.classList.toggle('is-success', type === 'success');
        };

        const canUseTouchScanner = () => {
            const hasTouch = Number(navigator.maxTouchPoints || 0) > 0
                || window.matchMedia?.('(pointer: coarse)')?.matches;
            const smallSide = Math.min(window.innerWidth || 0, window.innerHeight || 0);
            return Boolean(hasTouch && smallSide <= 1024);
        };

        const syncScannerButton = () => {
            const enabled = canUseTouchScanner();
            root.classList.toggle('is-search-scanner-enabled', enabled);
            if (ui.searchScanner instanceof HTMLButtonElement) {
                ui.searchScanner.disabled = !enabled;
                ui.searchScanner.setAttribute('aria-hidden', enabled ? 'false' : 'true');
            }
        };

        const initDetector = () => {
            if (scanner.detector) return true;
            if (!('BarcodeDetector' in window)) {
                setScannerStatus('Tu navegador no soporta BarcodeDetector. Usa una imagen o escribe la busqueda.', 'error');
                return false;
            }
            try {
                scanner.detector = new window.BarcodeDetector({
                    formats: ['qr_code', 'code_128', 'ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_39'],
                });
                return true;
            } catch {
                scanner.detector = new window.BarcodeDetector();
                return true;
            }
        };

        const fillCameraDevices = async () => {
            if (!(scanner.camera instanceof HTMLSelectElement) || !navigator.mediaDevices?.enumerateDevices) {
                return;
            }
            try {
                const devices = await navigator.mediaDevices.enumerateDevices();
                scanner.devices = devices.filter((device) => device.kind === 'videoinput');
                scanner.camera.innerHTML = scanner.devices.map((device, index) => `
                    <option value="${e(device.deviceId)}">${e(device.label || `Camara ${index + 1}`)}</option>
                `).join('');
            } catch {
                scanner.camera.innerHTML = '';
            }
        };

        const stopScanner = () => {
            if (scanner.raf) {
                window.cancelAnimationFrame(scanner.raf);
                scanner.raf = 0;
            }
            if (scanner.stream) {
                scanner.stream.getTracks().forEach((track) => track.stop());
                scanner.stream = null;
            }
            if (scanner.video instanceof HTMLVideoElement) {
                scanner.video.srcObject = null;
            }
            scanner.busy = false;
        };

        const applyScannedValue = (value) => {
            const text = String(value || '').trim();
            if (text === '') return;
            playScannerSound();
            if (ui.search instanceof HTMLInputElement) {
                ui.search.value = text;
            }
            state.page = 1;
            scannerModal?.hide();
            loadList();
            notify('success', 'Busqueda tomada desde el codigo.');
        };

        const scanFrame = async () => {
            if (!scanner.detector || !(scanner.video instanceof HTMLVideoElement) || scanner.busy) return;
            if (scanner.video.readyState >= 2) {
                scanner.busy = true;
                try {
                    const results = await scanner.detector.detect(scanner.video);
                    const first = Array.isArray(results) ? results[0] : null;
                    if (first?.rawValue) {
                        applyScannedValue(first.rawValue);
                        return;
                    }
                } catch {
                    setScannerStatus('No se pudo leer el codigo en este cuadro.', 'error');
                } finally {
                    scanner.busy = false;
                }
            }
            scanner.raf = window.requestAnimationFrame(scanFrame);
        };

        const startScanner = async () => {
            if (!initDetector()) return;
            stopScanner();
            if (!navigator.mediaDevices?.getUserMedia) {
                setScannerStatus('Este navegador no permite usar la camara desde aqui.', 'error');
                return;
            }

            const deviceId = String(scanner.camera?.value || '').trim();
            const constraints = {
                video: deviceId !== ''
                    ? { deviceId: { exact: deviceId } }
                    : { facingMode: { ideal: 'environment' } },
                audio: false,
            };

            try {
                scanner.stream = await navigator.mediaDevices.getUserMedia(constraints);
                if (scanner.video instanceof HTMLVideoElement) {
                    scanner.video.srcObject = scanner.stream;
                    await scanner.video.play();
                }
                await fillCameraDevices();
                setScannerStatus('Escaneando. Mantén el codigo dentro del recuadro.', '');
                scanner.raf = window.requestAnimationFrame(scanFrame);
            } catch {
                setScannerStatus('No se pudo acceder a la camara. Revisa los permisos.', 'error');
            }
        };

        const scanImageFile = async (file) => {
            if (!file || !initDetector()) return;
            try {
                const bitmap = await createImageBitmap(file);
                const results = await scanner.detector.detect(bitmap);
                bitmap.close?.();
                const first = Array.isArray(results) ? results[0] : null;
                if (first?.rawValue) {
                    applyScannedValue(first.rawValue);
                    return;
                }
                setScannerStatus('No se detecto ningun codigo en la imagen.', 'error');
            } catch {
                setScannerStatus('No se pudo procesar la imagen seleccionada.', 'error');
            }
        };

        const bindEvents = () => {
            if (ui.search instanceof HTMLInputElement) {
                ui.search.addEventListener('input', () => {
                    window.clearTimeout(state.searchTimer);
                    state.searchTimer = window.setTimeout(() => {
                        state.page = 1;
                        loadList();
                    }, 300);
                });
            }

            [ui.statusFilter, ui.roleFilter, ui.branchFilter].forEach((select) => {
                if (!(select instanceof HTMLSelectElement)) return;
                select.addEventListener('change', () => {
                    state.page = 1;
                    loadList();
                });
            });

            if (ui.refresh instanceof HTMLButtonElement) {
                ui.refresh.addEventListener('click', async () => {
                    await loadOptions();
                    await loadList();
                    notify('success', 'Usuarios actualizados.');
                });
            }

            if (ui.fullscreen instanceof HTMLButtonElement) {
                ui.fullscreen.addEventListener('click', () => {
                    const next = !state.fullscreen;
                    if (!requestParentFullscreenState(next)) {
                        setFullscreenState(next);
                    }
                });
            }

            if (ui.selectPage instanceof HTMLButtonElement) {
                ui.selectPage.addEventListener('click', selectVisibleUsers);
            }

            if (ui.clearSelection instanceof HTMLButtonElement) {
                ui.clearSelection.addEventListener('click', () => clearSelectedUsers());
            }

            if (ui.deleteSelected instanceof HTMLButtonElement) {
                ui.deleteSelected.addEventListener('click', deleteSelectedUsers);
            }

            if (ui.create instanceof HTMLButtonElement) {
                ui.create.addEventListener('click', openCreateModal);
            }

            if (ui.pageCheck instanceof HTMLInputElement) {
                ui.pageCheck.addEventListener('change', () => {
                    const visibleIds = Array.from(state.rows.keys());
                    if (ui.pageCheck.checked) {
                        selectVisibleUsers();
                    } else {
                        clearSelectedUsers(visibleIds);
                    }
                });
            }

            if (ui.pagination instanceof HTMLElement) {
                ui.pagination.addEventListener('click', (event) => {
                    const button = event.target instanceof Element ? event.target.closest('[data-page]') : null;
                    if (!(button instanceof HTMLElement)) return;
                    const page = Number(button.dataset.page || 0);
                    if (!Number.isInteger(page) || page <= 0 || page === state.page) return;
                    state.page = page;
                    loadList();
                });
            }

            root.addEventListener('click', (event) => {
                const target = event.target instanceof Element ? event.target : null;
                if (!target) return;

                if (!target.closest('button, a, input, select, textarea, label, summary, [data-page]')) {
                    const selectable = target.closest('.js-security-user-selectable');
                    if (selectable instanceof HTMLElement && root.contains(selectable)) {
                        toggleSelection(selectable.dataset.id);
                        return;
                    }
                }

                const viewBtn = target.closest('.js-security-user-view');
                if (viewBtn instanceof HTMLElement) {
                    openDetailModal(viewBtn.dataset.id);
                    return;
                }

                const editBtn = target.closest('.js-security-user-edit');
                if (editBtn instanceof HTMLElement) {
                    openEditModal(editBtn.dataset.id);
                    return;
                }

                const activateBtn = target.closest('.js-security-user-activate');
                if (activateBtn instanceof HTMLElement) {
                    changeUserState(activateBtn.dataset.id, 'activate', { ask: true });
                    return;
                }

                const lockBtn = target.closest('.js-security-user-lock');
                if (lockBtn instanceof HTMLElement) {
                    changeUserState(lockBtn.dataset.id, 'lock', { ask: true });
                    return;
                }

                const unlockBtn = target.closest('.js-security-user-unlock');
                if (unlockBtn instanceof HTMLElement) {
                    changeUserState(unlockBtn.dataset.id, 'unlock', { ask: true });
                    return;
                }

                const deleteBtn = target.closest('.js-security-user-delete');
                if (deleteBtn instanceof HTMLElement) {
                    deleteUser(deleteBtn.dataset.id);
                }
            });

            root.addEventListener('change', (event) => {
                const target = event.target instanceof Element ? event.target : null;
                if (!(target instanceof HTMLInputElement) || !target.classList.contains('js-security-user-check')) {
                    return;
                }
                toggleSelection(target.dataset.id, target.checked);
            });

            if (form.form instanceof HTMLFormElement) {
                form.form.addEventListener('submit', (event) => {
                    event.preventDefault();
                    submitForm();
                });
            }

            form.passwordToggles.forEach((button) => {
                if (!(button instanceof HTMLButtonElement)) return;
                button.addEventListener('click', () => {
                    const targetSelector = String(button.dataset.target || '');
                    const input = targetSelector !== '' ? modalEl?.querySelector(targetSelector) : null;
                    if (!(input instanceof HTMLInputElement)) return;
                    setPasswordVisibility(input, input.type !== 'text');
                    input.focus();
                });
            });

            if (modalEl instanceof HTMLElement) {
                modalEl.addEventListener('hidden.bs.modal', () => {
                    clearErrors();
                    resetPasswordVisibility();
                });
            }

            if (detailModalEl instanceof HTMLElement) {
                detailModalEl.addEventListener('hidden.bs.modal', () => {
                    resetDetailTabs();
                });
            }

            if (ui.searchScanner instanceof HTMLButtonElement) {
                ui.searchScanner.addEventListener('click', () => {
                    if (!canUseTouchScanner()) return;
                    scannerModal?.show();
                });
            }

            if (scannerModalEl instanceof HTMLElement) {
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
                scanner.start.addEventListener('click', () => startScanner());
            }
            if (scanner.stop instanceof HTMLButtonElement) {
                scanner.stop.addEventListener('click', () => {
                    stopScanner();
                    setScannerStatus('Escaneo detenido.');
                });
            }
            if (scanner.camera instanceof HTMLSelectElement) {
                scanner.camera.addEventListener('change', () => startScanner());
            }
            if (scanner.file instanceof HTMLInputElement) {
                scanner.file.addEventListener('change', () => scanImageFile(scanner.file.files?.[0] || null));
            }

            window.addEventListener('resize', syncScannerButton);
            window.addEventListener('message', (event) => {
                if (event.origin !== window.location.origin) return;
                if (event.data?.type !== frameShellFullscreenStateType) return;
                setFullscreenState(Boolean(event.data.active), { applyLocal: false });
            });
        };

        bindEvents();
        syncFullscreenButton();
        syncScannerButton();
        loadOptions().finally(() => loadList());
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initSecurityUsers(document), { once: true });
} else {
    initSecurityUsers(document);
}

window.addEventListener('bis:app-content-mounted', (event) => {
    initSecurityUsers(event?.detail?.root || document);
});
