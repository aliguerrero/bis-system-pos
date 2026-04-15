const appBody = document.body;

if (appBody instanceof HTMLBodyElement) {
    const urls = {
        list: String(appBody.dataset.adminRequestDashboardUrl || ''),
        approveTemplate: String(appBody.dataset.adminRequestApproveTemplate || ''),
        rejectTemplate: String(appBody.dataset.adminRequestRejectTemplate || ''),
        history: String(appBody.dataset.adminRequestHistoryUrl || ''),
    };

    const hasAccess = String(appBody.dataset.canManageAdminRequests || '0') === '1';
    const modalEl = document.getElementById('posAdminRequestsModal');
    const bell = document.querySelector('.js-pos-admin-requests-bell');
    const approveModalEl = document.getElementById('posAdminRequestApproveModal');

    if (hasAccess && modalEl instanceof HTMLElement && bell instanceof HTMLButtonElement && urls.list !== '') {
        window.BISHeaderAdminRequestsActive = true;

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const modal = new bootstrap.Modal(modalEl);
        const approveModal = approveModalEl instanceof HTMLElement ? new bootstrap.Modal(approveModalEl) : null;

        const ui = {
            bell,
            badge: document.querySelector('.js-pos-admin-requests-badge'),
            refresh: modalEl.querySelector('.js-pos-admin-requests-refresh'),
            enableBrowser: modalEl.querySelector('.js-pos-admin-requests-enable-browser'),
            list: modalEl.querySelector('.js-pos-admin-requests-list'),
            updatedAt: modalEl.querySelector('.js-pos-admin-requests-updated-at'),
            history: modalEl.querySelector('.js-pos-admin-requests-history'),
        };
        const approveUi = {
            context: approveModalEl?.querySelector('.js-pos-admin-approve-context'),
            password: approveModalEl?.querySelector('.js-pos-admin-approve-password'),
            toggle: approveModalEl?.querySelector('.js-pos-admin-approve-toggle'),
            confirm: approveModalEl?.querySelector('.js-pos-admin-approve-confirm'),
        };

        const state = {
            pending: [],
            pendingIdSet: new Set(),
            processingIdSet: new Set(),
            canApprove: false,
            pollTimer: null,
            fetchInFlight: false,
            hasFetchedOnce: false,
            browserPermission: 'default',
            lastSoundAt: 0,
            pendingApproveRequestId: 0,
        };

        const alerts = () => window.BISAlerts || null;
        const notify = (type, message) => {
            const text = String(message || '').trim();
            if (text === '') return;
            alerts()?.toast?.(type, text);
        };
        const trimText = (value) => String(value ?? '').trim();
        const escapeHtml = (value) => String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');

        const buildHeaders = (withCsrf = false) => {
            const headers = {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            };
            if (withCsrf) {
                headers['X-CSRF-TOKEN'] = csrfToken;
            }
            return headers;
        };

        const decisionUrl = (requestId, decision = 'approve') => {
            const template = String(decision === 'reject' ? urls.rejectTemplate : urls.approveTemplate);
            if (template === '') return '';
            return template.replace('__id__', String(Number(requestId || 0)));
        };

        const formatTimestamp = (value) => {
            const raw = trimText(value);
            if (raw === '') return '';
            const parsed = new Date(raw.includes('T') ? raw : raw.replace(' ', 'T'));
            if (!Number.isFinite(parsed.getTime())) return raw;
            return parsed.toLocaleString('es-VE', {
                dateStyle: 'short',
                timeStyle: 'short',
            });
        };

        const setUpdatedAt = (value = '') => {
            if (!(ui.updatedAt instanceof HTMLElement)) return;
            const label = formatTimestamp(value);
            ui.updatedAt.textContent = label !== ''
                ? `Actualizado: ${label}`
                : 'Sin actualizaciones recientes.';
        };

        const syncHistoryLink = () => {
            if (!(ui.history instanceof HTMLAnchorElement)) return;
            const target = trimText(urls.history);
            if (target !== '') {
                ui.history.href = target;
            }
        };

        const syncBrowserPermission = () => {
            if (!('Notification' in window)) {
                state.browserPermission = 'unsupported';
                return;
            }
            state.browserPermission = String(window.Notification.permission || 'default');
        };

        const syncBrowserButton = () => {
            if (!(ui.enableBrowser instanceof HTMLButtonElement)) return;
            const icon = ui.enableBrowser.querySelector('i');
            const permission = String(state.browserPermission || 'default');
            ui.enableBrowser.classList.remove('is-active', 'is-denied');
            ui.enableBrowser.disabled = false;
            if (permission === 'granted') {
                ui.enableBrowser.classList.add('is-active');
                if (icon instanceof HTMLElement) icon.className = 'bi bi-bell-fill';
                ui.enableBrowser.setAttribute('title', 'Notificaciones del navegador activas');
                ui.enableBrowser.setAttribute('aria-label', 'Notificaciones del navegador activas');
                return;
            }
            if (permission === 'denied') {
                ui.enableBrowser.classList.add('is-denied');
                if (icon instanceof HTMLElement) icon.className = 'bi bi-bell-slash-fill';
                ui.enableBrowser.setAttribute('title', 'El navegador bloqueo las notificaciones');
                ui.enableBrowser.setAttribute('aria-label', 'El navegador bloqueo las notificaciones');
                return;
            }
            if (permission === 'unsupported') {
                if (icon instanceof HTMLElement) icon.className = 'bi bi-bell-slash';
                ui.enableBrowser.disabled = true;
                ui.enableBrowser.setAttribute('title', 'Este navegador no admite notificaciones');
                ui.enableBrowser.setAttribute('aria-label', 'Este navegador no admite notificaciones');
                return;
            }
            if (icon instanceof HTMLElement) icon.className = 'bi bi-bell';
            ui.enableBrowser.setAttribute('title', 'Activar notificaciones del navegador');
            ui.enableBrowser.setAttribute('aria-label', 'Activar notificaciones del navegador');
        };

        const syncBell = () => {
            const total = Array.isArray(state.pending) ? state.pending.length : 0;
            if (ui.badge instanceof HTMLElement) {
                if (total > 0) {
                    ui.badge.hidden = false;
                    ui.badge.textContent = total > 99 ? '99+' : String(total);
                } else {
                    ui.badge.hidden = true;
                    ui.badge.textContent = '0';
                }
            }
            ui.bell.classList.toggle('has-alert', total > 0);
            const title = total > 0 ? `Solicitudes POS pendientes: ${total}` : 'Solicitudes POS';
            ui.bell.setAttribute('title', title);
            ui.bell.setAttribute('aria-label', title);
        };

        const setApprovePasswordVisible = (visible) => {
            if (!(approveUi.password instanceof HTMLInputElement)) return;
            const active = Boolean(visible);
            approveUi.password.type = active ? 'text' : 'password';
            if (approveUi.toggle instanceof HTMLButtonElement) {
                approveUi.toggle.setAttribute('aria-pressed', active ? 'true' : 'false');
                const icon = approveUi.toggle.querySelector('i');
                if (icon instanceof HTMLElement) {
                    icon.className = active ? 'bi bi-eye-slash' : 'bi bi-eye';
                }
            }
        };

        const clearApproveModal = () => {
            state.pendingApproveRequestId = 0;
            if (approveUi.password instanceof HTMLInputElement) {
                approveUi.password.value = '';
            }
            setApprovePasswordVisible(false);
            if (approveUi.context instanceof HTMLElement) {
                approveUi.context.textContent = 'Confirma tu clave para aprobar esta solicitud.';
            }
        };

        const playSound = () => {
            const now = Date.now();
            if ((now - Number(state.lastSoundAt || 0)) < 1600) return;
            state.lastSoundAt = now;
            try {
                const AudioContextClass = window.AudioContext || window.webkitAudioContext;
                if (!AudioContextClass) return;
                const context = new AudioContextClass();
                const oscillator = context.createOscillator();
                const gainNode = context.createGain();
                oscillator.type = 'sine';
                oscillator.frequency.value = 880;
                gainNode.gain.value = 0.05;
                oscillator.connect(gainNode);
                gainNode.connect(context.destination);
                oscillator.start();
                window.setTimeout(() => {
                    oscillator.stop();
                    context.close?.();
                }, 120);
            } catch {
                // Ignore blocked audio contexts.
            }
        };

        const notifyBrowser = (rows = []) => {
            if (!Array.isArray(rows) || rows.length === 0) return;
            if (!('Notification' in window)) return;
            if (String(state.browserPermission || '') !== 'granted') return;
            rows.slice(0, 3).forEach((row) => {
                const id = Number(row?.id || 0);
                const title = trimText(row?.action_label || row?.title || 'Solicitud POS');
                const equipo = trimText(row?.equipo_label || row?.sucursal_label || 'Caja POS');
                const summary = trimText(row?.summary || '');
                const parts = [`Caja: ${equipo}`];
                if (summary !== '') parts.push(summary);
                try {
                    const notice = new window.Notification(title, {
                        body: parts.join(' | '),
                        tag: id > 0 ? `bis-pos-admin-request-${id}` : undefined,
                        renotify: true,
                    });
                    notice.onclick = () => {
                        window.focus();
                        modal.show();
                    };
                } catch {
                    // Ignore notification failures.
                }
            });
        };

        const render = () => {
            if (!(ui.list instanceof HTMLElement)) return;
            if (!state.pending.length) {
                ui.list.innerHTML = '<div class="ventas-pos-empty">No hay solicitudes pendientes por ahora.</div>';
                return;
            }
            ui.list.innerHTML = state.pending.map((row) => {
                const id = Number(row?.id || 0);
                const isBusy = state.processingIdSet.has(id);
                const action = trimText(row?.action_label || row?.title || 'Solicitud POS');
                const summary = trimText(row?.summary || '');
                const requester = trimText(row?.requester_label || 'Usuario POS');
                const equipo = trimText(row?.equipo_label || 'Caja no identificada');
                const sucursal = trimText(row?.sucursal_label || '');
                const created = trimText(row?.created_at_label || row?.created_ago || row?.created_at || '');
                const rejectDisabled = isBusy || !state.canApprove;
                return `
                    <article class="ventas-pos-admin-request-card ${isBusy ? 'is-processing' : ''}" data-request-id="${id}">
                        <div class="ventas-pos-admin-request-main">
                            <div class="ventas-pos-admin-request-head">
                                <strong>${escapeHtml(action)}</strong>
                                <span class="ventas-pos-admin-request-chip">Pendiente</span>
                            </div>
                            ${summary !== '' ? `<p class="ventas-pos-admin-request-summary">${escapeHtml(summary)}</p>` : ''}
                            <div class="ventas-pos-admin-request-meta">
                                <small><i class="bi bi-shop-window"></i>${escapeHtml(equipo)}</small>
                                ${sucursal !== '' ? `<small><i class="bi bi-diagram-3"></i>${escapeHtml(sucursal)}</small>` : ''}
                                <small><i class="bi bi-person"></i>${escapeHtml(requester)}</small>
                                ${created !== '' ? `<small><i class="bi bi-clock-history"></i>${escapeHtml(created)}</small>` : ''}
                            </div>
                        </div>
                        <div class="ventas-pos-admin-request-actions">
                            ${state.canApprove ? `
                                <button type="button" class="btn btn-sm ventas-pos-admin-request-action is-approve js-pos-admin-request-decision" data-decision="approve" data-request-id="${id}" ${isBusy ? 'disabled' : ''}>
                                    <i class="bi bi-check-circle-fill"></i><span>Aprobar</span>
                                </button>
                                <button type="button" class="btn btn-sm ventas-pos-admin-request-action is-reject js-pos-admin-request-decision" data-decision="reject" data-request-id="${id}" ${rejectDisabled ? 'disabled' : ''}>
                                    <i class="bi bi-x-circle-fill"></i><span>Rechazar</span>
                                </button>
                            ` : '<small class="text-muted">Tu rol solo permite visualizar.</small>'}
                        </div>
                    </article>
                `;
            }).join('');
        };

        const requestBrowserPermission = async () => {
            if (!('Notification' in window)) {
                notify('warning', 'Este navegador no admite notificaciones de escritorio.');
                return;
            }
            try {
                const permission = await window.Notification.requestPermission();
                state.browserPermission = String(permission || 'default');
                syncBrowserButton();
                if (permission === 'granted') {
                    notify('success', 'Notificaciones del navegador activadas.');
                } else if (permission === 'denied') {
                    notify('warning', 'El navegador bloqueo las notificaciones.');
                }
            } catch {
                notify('error', 'No se pudo activar el permiso de notificaciones.');
            }
        };

        const fetchRequests = async (silent = false) => {
            if (state.fetchInFlight) return false;
            state.fetchInFlight = true;
            try {
                const requestUrl = new URL(urls.list, window.location.href);
                requestUrl.searchParams.set('limit', '80');
                const response = await fetch(requestUrl.toString(), {
                    headers: buildHeaders(false),
                    credentials: 'same-origin',
                });
                const body = await response.json().catch(() => ({}));
                if (!response.ok || body?.ok === false) {
                    if (!silent) notify('error', body?.message || 'No se pudieron cargar las solicitudes POS.');
                    return false;
                }

                const rows = Array.isArray(body?.requests) ? body.requests : [];
                const pendingRows = rows.filter((row) => trimText(row?.status).toLowerCase() === 'pending');
                const nextIds = new Set(pendingRows.map((row) => Number(row?.id || 0)).filter((id) => id > 0));
                const newRows = state.hasFetchedOnce
                    ? pendingRows.filter((row) => !state.pendingIdSet.has(Number(row?.id || 0)))
                    : [];

                state.pending = pendingRows;
                state.pendingIdSet = nextIds;
                state.canApprove = Boolean(body?.meta?.can_approve);
                state.hasFetchedOnce = true;
                setUpdatedAt(body?.meta?.generated_at || '');
                render();
                syncBell();
                if (newRows.length > 0) {
                    playSound();
                    notifyBrowser(newRows);
                }
                return true;
            } catch {
                if (!silent) notify('error', 'No se pudieron actualizar las solicitudes POS.');
                return false;
            } finally {
                state.fetchInFlight = false;
            }
        };

        const decide = async (requestId, decision = 'approve', adminPassword = '') => {
            const id = Number(requestId || 0);
            const mode = trimText(decision).toLowerCase() === 'reject' ? 'reject' : 'approve';
            if (id <= 0 || state.processingIdSet.has(id)) return;
            const url = decisionUrl(id, mode);
            if (url === '') {
                notify('error', 'No existe una ruta valida para procesar la solicitud.');
                return;
            }

            const password = trimText(adminPassword);
            if (mode === 'approve' && password === '') {
                notify('warning', 'Ingresa tu clave admin para aprobar la solicitud.');
                if (approveUi.password instanceof HTMLInputElement) {
                    approveUi.password.focus();
                }
                return;
            }

            state.processingIdSet.add(id);
            render();
            if (approveUi.confirm instanceof HTMLButtonElement && mode === 'approve') {
                approveUi.confirm.disabled = true;
            }
            try {
                const payload = mode === 'approve' ? { admin_password: password } : {};
                const response = await fetch(url, {
                    method: 'POST',
                    headers: buildHeaders(true),
                    credentials: 'same-origin',
                    body: JSON.stringify(payload),
                });
                const body = await response.json().catch(() => ({}));
                if (!response.ok || body?.ok === false) {
                    notify('error', body?.message || 'No se pudo procesar la solicitud.');
                    return;
                }

                state.pending = state.pending.filter((row) => Number(row?.id || 0) !== id);
                state.pendingIdSet.delete(id);
                render();
                syncBell();
                notify('success', body?.message || (mode === 'approve' ? 'Solicitud aprobada.' : 'Solicitud rechazada.'));
                if (mode === 'approve') {
                    approveModal?.hide();
                    clearApproveModal();
                }
                void fetchRequests(true);
            } catch {
                notify('error', 'No se pudo procesar la solicitud seleccionada.');
            } finally {
                state.processingIdSet.delete(id);
                render();
                if (approveUi.confirm instanceof HTMLButtonElement) {
                    approveUi.confirm.disabled = false;
                }
            }
        };

        const openApproveFlow = (requestId) => {
            const id = Number(requestId || 0);
            if (id <= 0) return;
            if (!approveModal) {
                notify('warning', 'No se encontro la ventana de aprobacion.');
                return;
            }
            const row = state.pending.find((item) => Number(item?.id || 0) === id);
            clearApproveModal();
            state.pendingApproveRequestId = id;
            if (approveUi.context instanceof HTMLElement) {
                const action = trimText(row?.action_label || row?.title || 'esta solicitud');
                const equipo = trimText(row?.equipo_label || row?.sucursal_label || 'la caja actual');
                approveUi.context.textContent = `Confirma tu clave para aprobar "${action}" desde ${equipo}.`;
            }
            approveModal.show();
            window.setTimeout(() => {
                approveUi.password?.focus?.();
            }, 120);
        };

        const startPolling = () => {
            if (state.pollTimer) {
                window.clearInterval(state.pollTimer);
                state.pollTimer = null;
            }
            state.pollTimer = window.setInterval(() => {
                void fetchRequests(true);
            }, 5000);
        };

        const stopPolling = () => {
            if (!state.pollTimer) return;
            window.clearInterval(state.pollTimer);
            state.pollTimer = null;
        };

        syncHistoryLink();
        syncBrowserPermission();
        syncBrowserButton();
        syncBell();
        setUpdatedAt('');
        render();
        void fetchRequests(true);
        startPolling();

        ui.bell.addEventListener('click', () => {
            syncHistoryLink();
            void fetchRequests(false);
        });

        if (ui.refresh instanceof HTMLButtonElement) {
            ui.refresh.addEventListener('click', () => void fetchRequests(false));
        }

        if (ui.enableBrowser instanceof HTMLButtonElement) {
            ui.enableBrowser.addEventListener('click', () => {
                void requestBrowserPermission();
            });
        }

        if (ui.list instanceof HTMLElement) {
            ui.list.addEventListener('click', (event) => {
                const target = event.target instanceof Element
                    ? event.target.closest('.js-pos-admin-request-decision')
                    : null;
                if (!(target instanceof HTMLButtonElement)) return;
                const decision = trimText(target.dataset.decision || 'approve').toLowerCase();
                const requestId = Number(target.dataset.requestId || 0);
                if (requestId <= 0) return;
                if (decision === 'approve') {
                    openApproveFlow(requestId);
                    return;
                }
                void decide(requestId, 'reject');
            });
        }

        if (approveUi.toggle instanceof HTMLButtonElement) {
            approveUi.toggle.addEventListener('click', () => {
                const isVisible = approveUi.password instanceof HTMLInputElement && approveUi.password.type === 'text';
                setApprovePasswordVisible(!isVisible);
            });
        }

        if (approveUi.confirm instanceof HTMLButtonElement) {
            approveUi.confirm.addEventListener('click', () => {
                const requestId = Number(state.pendingApproveRequestId || 0);
                if (requestId <= 0) return;
                const password = trimText(approveUi.password?.value || '');
                void decide(requestId, 'approve', password);
            });
        }

        if (approveUi.password instanceof HTMLInputElement) {
            approveUi.password.addEventListener('keydown', (event) => {
                if (event.key !== 'Enter') return;
                event.preventDefault();
                const requestId = Number(state.pendingApproveRequestId || 0);
                if (requestId <= 0) return;
                const password = trimText(approveUi.password.value || '');
                void decide(requestId, 'approve', password);
            });
        }

        modalEl.addEventListener('shown.bs.modal', () => {
            void fetchRequests(false);
        });

        if (approveModalEl instanceof HTMLElement) {
            approveModalEl.addEventListener('hidden.bs.modal', () => {
                clearApproveModal();
            });
        }

        window.addEventListener('beforeunload', () => stopPolling());
        window.addEventListener('pagehide', () => stopPolling());
        window.addEventListener('pageshow', () => {
            syncBrowserPermission();
            syncBrowserButton();
            startPolling();
        });

        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                void fetchRequests(true);
            }
        });

        window.addEventListener('focus', () => {
            void fetchRequests(true);
        });
    }
}
