const initInventarioEquiposMonitorModule = (scope = document) => {
    const root = scope.querySelector('#equipos-monitor-app');

    if (root) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const listUrl = String(root.dataset.listUrl || '').trim();
    const updateNameUrlTemplate = String(root.dataset.updateNameUrlTemplate || '').trim();
    const canEdit = String(root.dataset.canEdit || '0') === '1';

    const ui = {
        refresh: root.querySelector('.js-equipos-refresh'),
        q: root.querySelector('.js-equipos-q'),
        estado: root.querySelector('.js-equipos-estado'),
        tipo: root.querySelector('.js-equipos-tipo'),
        rows: root.querySelector('.js-equipos-rows'),
        serverTime: root.querySelector('.js-equipos-server-time'),
    };

    const state = {
        loading: false,
        timer: null,
        searchTimer: null,
    };

    const alerts = () => window.BISAlerts || null;
    const notify = (type, message) => {
        if (!message) return;
        const api = alerts();
        if (api?.toast) {
            api.toast(type, message);
        }
    };

    const e = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const estadoBadge = (row) => {
        const runtime = String(row?.estado_runtime || '').trim().toLowerCase();
        const stored = String(row?.estado || '').trim().toLowerCase();
        if (runtime === 'activo') {
            return '<span class="badge text-bg-success">Activo</span>';
        }
        if (stored === 'bloqueado') {
            return '<span class="badge text-bg-danger">Bloqueado</span>';
        }
        if (stored === 'desconectado') {
            return '<span class="badge text-bg-warning text-dark">Desconectado</span>';
        }
        return '<span class="badge text-bg-secondary">Inactivo</span>';
    };

    const buildUpdateNameUrl = (id) => {
        const safe = Number(id || 0);
        if (safe <= 0 || updateNameUrlTemplate === '') return '';
        return updateNameUrlTemplate.replace('__ID__', String(safe));
    };

    const getFilters = () => ({
        q: String(ui.q?.value || '').trim(),
        estado: String(ui.estado?.value || '').trim(),
        tipo_registro: String(ui.tipo?.value || '').trim(),
    });

    const renderRows = (rows) => {
        if (!(ui.rows instanceof HTMLElement)) return;
        const list = Array.isArray(rows) ? rows : [];
        if (!list.length) {
            ui.rows.innerHTML = '<tr><td colspan="9" class="text-muted">No hay equipos para mostrar.</td></tr>';
            return;
        }

        ui.rows.innerHTML = list.map((row) => {
            const displayName = String(row?.nombre || '').trim();
            const code = String(row?.codigo || '').trim();
            const tipo = String(row?.tipo_registro || 'permanente').trim().toLowerCase();
            const owner = String(row?.owner_name || '').trim();
            const ownerEmail = String(row?.owner_email || '').trim();
            const platform = String(row?.plataforma || '').trim();
            const browser = String(row?.navegador || '').trim();
            const ip = String(row?.ip_ultima || '').trim();
            const heartbeat = String(row?.ultimo_heartbeat_at || '').trim();
            const access = String(row?.ultimo_acceso_at || '').trim();
            const actions = canEdit
                ? `<button type="button" class="btn btn-sm page-btn-soft js-equipo-rename" data-id="${Number(row?.id || 0)}" data-name="${e(displayName)}"><i class="bi bi-pencil-square me-1"></i>Renombrar</button>`
                : '';

            return `
                <tr>
                    <td>${estadoBadge(row)}</td>
                    <td>
                        <div class="fw-semibold">${e(displayName)}</div>
                        <small class="text-muted">${e(code)}</small>
                    </td>
                    <td>${tipo === 'invitado' ? '<span class="badge text-bg-info">Invitado</span>' : '<span class="badge text-bg-primary">Permanente</span>'}</td>
                    <td>
                        <div>${e(owner || '--')}</div>
                        <small class="text-muted">${e(ownerEmail || '')}</small>
                    </td>
                    <td>${e(heartbeat || '--')}</td>
                    <td>${e(access || '--')}</td>
                    <td>${e([platform, browser].filter(Boolean).join(' | ') || '--')}</td>
                    <td>${e(ip || '--')}</td>
                    <td class="text-end">${actions}</td>
                </tr>
            `;
        }).join('');
    };

    const fetchRows = async (silent = false) => {
        if (state.loading || listUrl === '') return;
        state.loading = true;
        try {
            const params = new URLSearchParams();
            const filters = getFilters();
            if (filters.q !== '') params.set('q', filters.q);
            if (filters.estado !== '') params.set('estado', filters.estado);
            if (filters.tipo_registro !== '') params.set('tipo_registro', filters.tipo_registro);
            const requestUrl = `${listUrl}${params.toString() ? `?${params.toString()}` : ''}`;
            const response = await fetch(requestUrl, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok || payload?.ok === false) {
                if (!silent) {
                    notify('warning', payload?.message || 'No se pudo cargar el monitoreo de equipos.');
                }
                return;
            }
            renderRows(payload?.rows);
            if (ui.serverTime instanceof HTMLElement) {
                ui.serverTime.textContent = String(payload?.server_time || '--');
            }
        } catch {
            if (!silent) {
                notify('error', 'Error de conexion cargando equipos.');
            }
        } finally {
            state.loading = false;
        }
    };

    const renameEquipo = async (equipoId, currentName) => {
        const id = Number(equipoId || 0);
        if (id <= 0) return;
        const nextName = window.prompt('Nuevo nombre visible para este equipo:', String(currentName || '').trim());
        if (nextName === null) return;
        const name = String(nextName || '').trim();
        if (name === '') {
            notify('warning', 'El nombre visible no puede estar vacio.');
            return;
        }

        const updateUrl = buildUpdateNameUrl(id);
        if (updateUrl === '') return;

        try {
            const response = await fetch(updateUrl, {
                method: 'PATCH',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
                body: JSON.stringify({ nombre_visible: name }),
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok || payload?.ok === false) {
                notify('warning', payload?.message || 'No se pudo actualizar el nombre del equipo.');
                return;
            }
            notify('success', payload?.message || 'Nombre actualizado.');
            fetchRows(true);
        } catch {
            notify('error', 'Error de conexion actualizando el equipo.');
        }
    };

    const bind = () => {
        ui.refresh?.addEventListener('click', () => {
            fetchRows();
        });

        [ui.estado, ui.tipo].forEach((control) => {
            control?.addEventListener('change', () => {
                fetchRows();
            });
        });

        ui.q?.addEventListener('input', () => {
            if (state.searchTimer) {
                window.clearTimeout(state.searchTimer);
            }
            state.searchTimer = window.setTimeout(() => {
                fetchRows(true);
            }, 260);
        });

        ui.rows?.addEventListener('click', (event) => {
            const target = event.target instanceof Element ? event.target.closest('.js-equipo-rename') : null;
            if (!(target instanceof HTMLButtonElement)) return;
            const id = Number(target.dataset.id || 0);
            const current = String(target.dataset.name || '');
            renameEquipo(id, current);
        });

        window.addEventListener('beforeunload', () => {
            if (state.timer) {
                window.clearInterval(state.timer);
                state.timer = null;
            }
        });
    };

    bind();
    fetchRows();
    state.timer = window.setInterval(() => {
        fetchRows(true);
    }, 8000);
}

};

initInventarioEquiposMonitorModule(document);
window.addEventListener('bis:app-content-mounted', (event) => {
    const scope = event?.detail?.root instanceof HTMLElement ? event.detail.root : document;
    initInventarioEquiposMonitorModule(scope);
});

