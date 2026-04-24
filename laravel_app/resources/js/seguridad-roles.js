import { playScannerSound } from './scanner-sound';

const initSecurityRoles = (scope = document) => {
    const roots = Array.from(scope.querySelectorAll('#seguridad-roles-app'));

    roots.forEach((root) => {
        if (!(root instanceof HTMLElement) || root.dataset.securityRolesReady === '1') {
            return;
        }
        root.dataset.securityRolesReady = '1';

        const isEmbedded = String(root.dataset.isEmbed || '0') === '1' || window.self !== window.top;
        const frameShellFullscreenMessageType = 'bis:frame-shell-fullscreen';
        const frameShellFullscreenStateType = 'bis:frame-shell-fullscreen-state';
        const localFullscreenClass = 'security-roles-local-fullscreen-open';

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
            show: String(root.dataset.showUrlTemplate || ''),
            export: String(root.dataset.exportUrl || ''),
        };

        const ui = {
            search: root.querySelector('.js-security-roles-search'),
            searchScanner: root.querySelector('.js-security-role-search-scanner'),
            refresh: root.querySelector('.js-security-roles-refresh'),
            fullscreen: root.querySelector('.js-security-roles-fullscreen'),
            export: root.querySelector('.js-security-roles-export'),
            tbody: root.querySelector('.js-security-roles-tbody'),
            mobileCards: root.querySelector('.js-security-roles-mobile-cards'),
            pagination: root.querySelector('.js-security-roles-pagination'),
            kpiTotal: root.querySelector('.js-security-roles-kpi-total'),
            kpiInUse: root.querySelector('.js-security-roles-kpi-in-use'),
            kpiIdle: root.querySelector('.js-security-roles-kpi-idle'),
            kpiUsers: root.querySelector('.js-security-roles-kpi-users'),
        };

        const detailModalEl = document.getElementById('securityRoleDetailModal');
        const scannerModalEl = document.getElementById('securityRoleScannerModal');

        [detailModalEl, scannerModalEl].forEach((modal) => {
            if (modal instanceof HTMLElement && modal.parentElement !== document.body) {
                document.body.appendChild(modal);
            }
        });

        const detailModal = detailModalEl instanceof HTMLElement && window.bootstrap?.Modal
            ? window.bootstrap.Modal.getOrCreateInstance(detailModalEl)
            : null;
        const scannerModal = scannerModalEl instanceof HTMLElement && window.bootstrap?.Modal
            ? window.bootstrap.Modal.getOrCreateInstance(scannerModalEl)
            : null;

        const detail = {
            title: detailModalEl?.querySelector('.js-security-role-detail-title'),
            subtitle: detailModalEl?.querySelector('.js-security-role-detail-subtitle'),
            hero: detailModalEl?.querySelector('.js-security-role-detail-hero'),
            summary: detailModalEl?.querySelector('.js-security-role-detail-summary'),
            scope: detailModalEl?.querySelector('.js-security-role-detail-scope'),
            users: detailModalEl?.querySelector('.js-security-role-detail-users'),
            audit: detailModalEl?.querySelector('.js-security-role-detail-audit'),
        };

        const resetDetailTabs = () => {
            if (!(detailModalEl instanceof HTMLElement) || !window.bootstrap?.Tab) return;
            const defaultTrigger = detailModalEl.querySelector('.js-security-role-detail-tab-trigger[data-detail-default="true"]')
                || detailModalEl.querySelector('.js-security-role-detail-tab-trigger');
            if (!(defaultTrigger instanceof HTMLElement)) return;
            window.bootstrap.Tab.getOrCreateInstance(defaultTrigger).show();
        };

        const scanner = {
            video: scannerModalEl?.querySelector('.js-security-role-scanner-video'),
            camera: scannerModalEl?.querySelector('.js-security-role-scanner-camera'),
            start: scannerModalEl?.querySelector('.js-security-role-scanner-start'),
            stop: scannerModalEl?.querySelector('.js-security-role-scanner-stop'),
            file: scannerModalEl?.querySelector('.js-security-role-scanner-file'),
            status: scannerModalEl?.querySelector('.js-security-role-scanner-status'),
            detector: null,
            devices: [],
            stream: null,
            raf: 0,
            busy: false,
        };

        const state = {
            page: 1,
            perPage: 12,
            rows: new Map(),
            requestToken: 0,
            fullscreen: false,
            searchTimer: 0,
            detailId: 0,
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

        const roleStatusChip = (row) => `<span class="products-mobile-chip security-status-chip security-role-status-chip ${e(row?.status_badge || 'is-warning')}">${e(row?.status_label || 'Sin asignar')}</span>`;
        const roleTypeChip = (row) => `<span class="products-mobile-chip security-status-chip security-role-type-chip ${e(row?.type_badge || 'is-info')}">${e(row?.type_label || 'Rol')}</span>`;

        const roleMainMarkup = (row) => `
            <div class="security-users-table-main">
                <span class="security-users-avatar" aria-hidden="true">${e(row?.inicial || 'R')}</span>
                <div class="min-w-0">
                    <div class="security-users-table-name">${e(row?.nombre || 'Rol')}</div>
                    <div class="security-users-table-meta">@${e(row?.role_code || 'rol')} · ${e(row?.scope_summary || 'Sin alcance')}</div>
                </div>
            </div>
        `;

        const coverageMarkup = (row) => `
            <div class="security-roles-coverage">
                <strong>${n(row?.branches_count || 0)} sucursal(es)</strong>
                <span>${n(row?.active_users_count || 0)} activo(s) · ${n(row?.locked_users_count || 0)} bloqueado(s)</span>
            </div>
        `;

        const actionButtons = (row) => `
            <div class="security-users-actions">
                <button type="button" class="btn btn-sm master-action-btn master-action-btn-view js-security-role-view" data-id="${e(row?.id || '')}" title="Ver detalle" aria-label="Ver detalle">
                    <i class="bi bi-eye-fill" aria-hidden="true"></i>
                </button>
            </div>
        `;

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

        const renderCards = (rows) => {
            if (!(ui.mobileCards instanceof HTMLElement)) return;
            if (!rows.length) {
                ui.mobileCards.innerHTML = '<div class="products-mobile-empty">No hay roles para mostrar.</div>';
                return;
            }

            ui.mobileCards.innerHTML = rows.map((row) => `
                <article class="products-mobile-card security-users-mobile-card security-roles-mobile-card js-security-role-card" data-id="${e(row?.id || '')}">
                    <div class="products-mobile-card-head">
                        <div class="products-mobile-card-head-main">
                            ${roleMainMarkup(row)}
                        </div>
                        ${roleStatusChip(row)}
                    </div>
                    <div class="products-mobile-card-body">
                        <div class="security-users-detail-chips security-roles-mobile-chip-row">
                            ${roleTypeChip(row)}
                            <span class="products-mobile-chip">${n(row?.users_count || 0)} usuario(s)</span>
                        </div>
                        <p class="security-roles-card-description">${e(row?.descripcion || 'Sin descripcion')}</p>
                        <div class="security-users-mobile-block">
                            <span><i class="bi bi-diagram-3" aria-hidden="true"></i> ${e(row?.scope_summary || 'Sin alcance')}</span>
                            <span><i class="bi bi-people" aria-hidden="true"></i> ${n(row?.active_users_count || 0)} activo(s) · ${n(row?.inactive_users_count || 0)} inactivo(s)</span>
                            <span><i class="bi bi-shop-window" aria-hidden="true"></i> ${n(row?.branches_count || 0)} sucursal(es)</span>
                            <span><i class="bi bi-clock-history" aria-hidden="true"></i> ${e(row?.last_assigned_at_label || 'Sin asignaciones')}</span>
                        </div>
                    </div>
                    <div class="products-mobile-foot">
                        ${actionButtons(row)}
                    </div>
                </article>
            `).join('');
        };

        const renderTable = (rows) => {
            if (!(ui.tbody instanceof HTMLElement)) return;
            if (!rows.length) {
                ui.tbody.innerHTML = '<tr><td colspan="6" class="py-4 text-muted">No hay roles para mostrar.</td></tr>';
                return;
            }

            ui.tbody.innerHTML = rows.map((row) => `
                <tr class="js-security-role-row" data-id="${e(row?.id || '')}">
                    <td>${roleMainMarkup(row)}</td>
                    <td>
                        <div class="security-roles-table-description">${e(row?.descripcion || 'Sin descripcion')}</div>
                        <div class="security-users-detail-chips mt-2">
                            ${roleTypeChip(row)}
                        </div>
                    </td>
                    <td>
                        <div class="security-users-table-name">${n(row?.users_count || 0)} usuario(s)</div>
                        <div class="security-users-table-meta">${n(row?.inactive_users_count || 0)} inactivo(s) · ${e(row?.last_assigned_at_label || 'Sin asignaciones')}</div>
                    </td>
                    <td>${coverageMarkup(row)}</td>
                    <td>${roleStatusChip(row)}</td>
                    <td class="text-end master-actions-col">${actionButtons(row)}</td>
                </tr>
            `).join('');
        };

        const renderPagination = (pagination) => {
            if (!(ui.pagination instanceof HTMLElement)) return;
            ui.pagination.innerHTML = paginationMarkup(pagination);
        };

        const syncSummary = (summary) => {
            if (ui.kpiTotal instanceof HTMLElement) ui.kpiTotal.textContent = n(summary?.total || 0);
            if (ui.kpiInUse instanceof HTMLElement) ui.kpiInUse.textContent = n(summary?.in_use || 0);
            if (ui.kpiIdle instanceof HTMLElement) ui.kpiIdle.textContent = n(summary?.idle || 0);
            if (ui.kpiUsers instanceof HTMLElement) ui.kpiUsers.textContent = n(summary?.users || 0);
        };

        const buildListUrl = () => {
            const params = new URLSearchParams();
            params.set('page', String(state.page));
            params.set('per_page', String(state.perPage));

            const search = String(ui.search?.value || '').trim();
            if (search !== '') params.set('q', search);

            return `${urls.list}?${params.toString()}`;
        };

        const buildExportUrl = () => {
            const params = new URLSearchParams();
            const search = String(ui.search?.value || '').trim();
            if (search !== '') params.set('q', search);
            return `${urls.export}?${params.toString()}`;
        };

        const loadList = async () => {
            if (urls.list === '') return;
            const token = state.requestToken + 1;
            state.requestToken = token;

            if (ui.tbody instanceof HTMLElement && state.rows.size === 0) {
                ui.tbody.innerHTML = '<tr><td colspan="6" class="py-4 text-muted">Cargando roles...</td></tr>';
            }

            try {
                const response = await fetch(buildListUrl(), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok) {
                    throw new Error(payload?.message || 'No se pudo cargar la lista de roles.');
                }
                if (token !== state.requestToken) return;

                const rows = Array.isArray(payload?.rows) ? payload.rows : [];
                state.rows = new Map(rows.map((row) => [Number(row?.id || 0), row]));
                renderCards(rows);
                renderTable(rows);
                renderPagination(payload?.pagination || {});
                syncSummary(payload?.summary || {});
            } catch (error) {
                if (token !== state.requestToken) return;
                state.rows = new Map();
                renderCards([]);
                renderTable([]);
                renderPagination({});
                syncSummary({});
                notify('error', error?.message || 'No se pudieron cargar los roles.');
            }
        };

        const detailEmpty = (message) => `<div class="security-users-detail-empty">${e(message)}</div>`;

        const setDetailLoading = (message = 'Cargando detalle...') => {
            const loadingMarkup = detailEmpty(message);
            [detail.hero, detail.summary, detail.scope, detail.users, detail.audit].forEach((container) => {
                if (container instanceof HTMLElement) {
                    container.innerHTML = loadingMarkup;
                }
            });
        };

        const renderDetailSummary = (cards) => {
            if (!(detail.summary instanceof HTMLElement)) return;
            if (!Array.isArray(cards) || cards.length === 0) {
                detail.summary.innerHTML = detailEmpty('Sin resumen operativo disponible.');
                return;
            }

            detail.summary.innerHTML = cards.map((item) => `
                <article class="security-role-detail-metric">
                    <span class="security-role-detail-metric-label">${e(item?.label || '')}</span>
                    <strong class="security-role-detail-metric-value">${e(item?.value ?? '')}</strong>
                    <small class="security-role-detail-metric-note">${e(item?.note || '')}</small>
                </article>
            `).join('');
        };

        const renderDetailScope = (scopeData) => {
            if (!(detail.scope instanceof HTMLElement)) return;
            if (!scopeData || typeof scopeData !== 'object') {
                detail.scope.innerHTML = detailEmpty('Sin alcance operativo disponible.');
                return;
            }

            const items = Array.isArray(scopeData?.items) ? scopeData.items : [];
            detail.scope.innerHTML = `
                <article class="security-role-detail-scope-note">
                    <strong>${e(scopeData?.summary || 'Sin alcance')}</strong>
                    <span>${e(scopeData?.note || 'Sin contexto adicional.')}</span>
                </article>
                <div class="security-role-detail-scope-grid">
                    ${items.length ? items.map((item) => `
                        <article class="security-users-detail-item">
                            <strong>${e(item?.title || '')}</strong>
                            <span>${e(item?.value || '')}</span>
                        </article>
                    `).join('') : detailEmpty('Sin bloques de alcance operativo.')}
                </div>
            `;
        };

        const renderDetailList = (container, items, mapper, emptyMessage) => {
            if (!(container instanceof HTMLElement)) return;
            if (!Array.isArray(items) || items.length === 0) {
                container.innerHTML = detailEmpty(emptyMessage);
                return;
            }

            container.innerHTML = items.map(mapper).join('');
        };

        const renderDetailModal = (data) => {
            if (detail.title instanceof HTMLElement) {
                detail.title.textContent = data?.nombre || 'Detalle del rol';
            }
            if (detail.subtitle instanceof HTMLElement) {
                detail.subtitle.textContent = `@${data?.role_code || 'rol'} · ${n(data?.users_count || 0)} usuario(s) asignado(s)`;
            }
            if (detail.hero instanceof HTMLElement) {
                detail.hero.innerHTML = `
                    <div class="security-users-detail-avatar" aria-hidden="true">${e(data?.inicial || 'R')}</div>
                    <div class="security-users-detail-identity min-w-0">
                        <strong>${e(data?.nombre || 'Rol')}</strong>
                        <span>@${e(data?.role_code || 'rol')} · ${e(data?.descripcion || 'Sin descripcion')}</span>
                        <div class="security-users-detail-chips">
                            ${roleStatusChip(data)}
                            ${roleTypeChip(data)}
                            <span class="products-mobile-chip">${e(data?.scope_summary || 'Sin alcance')}</span>
                        </div>
                    </div>
                    <div class="security-users-detail-access">
                        <small>Ultima asignacion</small>
                        <strong>${e(data?.last_assigned_at_label || 'Sin asignaciones')}</strong>
                        <span>Actualizado: ${e(data?.updated_at_label || 'Sin fecha')}</span>
                    </div>
                `;
            }

            renderDetailSummary(data?.summary_cards || []);
            renderDetailScope(data?.scope || null);

            renderDetailList(
                detail.users,
                data?.users,
                (item) => `
                    <article class="security-users-detail-item">
                        <strong>${e(item?.nombre || 'Usuario')}</strong>
                        <span>@${e(item?.username || 'sin-usuario')} · ${e(item?.branch_label || 'Sin sucursal')}</span>
                        <small>${e(item?.status_label || 'Activo')} · Ultimo acceso: ${e(item?.last_login_label || 'Sin acceso')}</small>
                        <small>Asignado: ${e(item?.assigned_at_label || 'Sin fecha')}</small>
                    </article>
                `,
                'No hay usuarios asignados a este rol.'
            );

            renderDetailList(
                detail.audit,
                data?.audit,
                (item) => `
                    <article class="security-users-detail-item">
                        <strong>${e(item?.accion || 'Auditoria')}</strong>
                        <span>${e(item?.actor || 'Sistema')} · ${e(item?.created_at_label || 'Sin fecha')}</span>
                        ${item?.detalles ? `<small>${e(item.detalles)}</small>` : ''}
                        ${item?.ip ? `<small>IP: ${e(item.ip)}</small>` : ''}
                    </article>
                `,
                'Sin auditoria reciente para este rol.'
            );
        };

        const loadDetail = async (id, { showModal = true } = {}) => {
            const roleId = Number(id || 0);
            if (roleId <= 0 || urls.show === '') return;

            state.detailId = roleId;
            if (showModal) {
                resetDetailTabs();
                detailModal?.show();
            }

            if (detail.title instanceof HTMLElement) {
                detail.title.textContent = 'Detalle del rol';
            }
            if (detail.subtitle instanceof HTMLElement) {
                detail.subtitle.textContent = 'Cargando cobertura, usuarios y trazabilidad...';
            }
            setDetailLoading();

            try {
                const response = await fetch(routeWithId(urls.show, roleId), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload?.ok === false) {
                    throw new Error(payload?.message || 'No se pudo cargar el detalle del rol.');
                }
                renderDetailModal(payload?.data || {});
            } catch (error) {
                notify('error', error?.message || 'No se pudo cargar el detalle del rol.');
                if (detail.hero instanceof HTMLElement) {
                    detail.hero.innerHTML = detailEmpty('No se pudo cargar el detalle del rol.');
                }
            }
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
                setScannerStatus('Escaneando. Manten el codigo dentro del recuadro.', '');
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

            if (ui.refresh instanceof HTMLButtonElement) {
                ui.refresh.addEventListener('click', async () => {
                    await loadList();
                    notify('success', 'Roles actualizados.');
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

            if (ui.export instanceof HTMLButtonElement) {
                ui.export.addEventListener('click', () => {
                    if (urls.export === '') return;
                    window.open(buildExportUrl(), '_blank', 'noopener');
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

                const viewBtn = target.closest('.js-security-role-view');
                if (viewBtn instanceof HTMLElement) {
                    loadDetail(viewBtn.dataset.id);
                    return;
                }

                if (!target.closest('button, a, input, select, textarea, label, summary, [data-page]')) {
                    const row = target.closest('.js-security-role-row, .js-security-role-card');
                    if (row instanceof HTMLElement && root.contains(row)) {
                        loadDetail(row.dataset.id);
                    }
                }
            });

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
        loadList();
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initSecurityRoles(document), { once: true });
} else {
    initSecurityRoles(document);
}

window.addEventListener('bis:app-content-mounted', (event) => {
    initSecurityRoles(event?.detail?.root || document);
});
