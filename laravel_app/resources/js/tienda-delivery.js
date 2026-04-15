const initTiendaDeliveryModule = (scope = document) => {
    const root = scope.querySelector('#tienda-delivery-app');

    if (root && String(root.dataset.allowed || '0') === '1') {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const bootstrapNode = document.getElementById('tienda-delivery-bootstrap');
    const collectModalEl = document.getElementById('tiendaDeliveryCollectModal');
    const collectModal = collectModalEl && window.bootstrap?.Modal
        ? new window.bootstrap.Modal(collectModalEl)
        : null;
    const notify = (type, message) => {
        const text = String(message || '').trim();
        if (text === '') return;
        if (window.BISAlerts?.toast) {
            window.BISAlerts.toast(type, text);
            return;
        }
        window.alert(text);
    };
    const readBootstrap = () => {
        if (!(bootstrapNode instanceof HTMLScriptElement)) return {};
        try {
            return JSON.parse(bootstrapNode.textContent || '{}');
        } catch {
            return {};
        }
    };
    const raw = readBootstrap();
    const escapeHtml = (value) => String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
    const replaceId = (template, id) => String(template || '').replace('__id__', String(id || '0'));

    const ui = {
        refresh: root.querySelector('.js-store-delivery-refresh'),
        available: root.querySelector('.js-store-delivery-available'),
        assigned: root.querySelector('.js-store-delivery-assigned'),
        collectForm: collectModalEl?.querySelector('.js-store-delivery-collect-form'),
        collectOrderId: collectModalEl?.querySelector('.js-store-delivery-collect-order-id'),
        collectOrderCopy: collectModalEl?.querySelector('.js-store-delivery-collect-order-copy'),
        collectMethod: collectModalEl?.querySelector('.js-store-delivery-collect-method'),
        collectReference: collectModalEl?.querySelector('.js-store-delivery-collect-reference'),
        collectAmount: collectModalEl?.querySelector('.js-store-delivery-collect-amount'),
        collectNote: collectModalEl?.querySelector('.js-store-delivery-collect-note'),
        collectSubmit: collectModalEl?.querySelector('.js-store-delivery-collect-submit'),
    };

    const state = {
        available: Array.isArray(raw?.available_orders) ? raw.available_orders : [],
        assigned: Array.isArray(raw?.assigned_orders) ? raw.assigned_orders : [],
        submittingCollect: false,
    };

    const requestJson = async (url, method = 'GET', body = null) => {
        const response = await fetch(url, {
            method,
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: body !== null ? JSON.stringify(body) : undefined,
        });
        const payload = await response.json().catch(() => ({}));
        if (!response.ok || payload?.ok === false) {
            throw new Error(String(payload?.message || 'No se pudo completar la operacion.'));
        }
        return payload;
    };

    const findOrderById = (orderId) => {
        const id = Number(orderId || 0);
        if (!Number.isFinite(id) || id <= 0) return null;
        return state.available.concat(state.assigned).find((row) => Number(row?.id || 0) === id) || null;
    };

    const resetCollectForm = () => {
        if (ui.collectOrderId instanceof HTMLInputElement) ui.collectOrderId.value = '';
        if (ui.collectOrderCopy instanceof HTMLElement) ui.collectOrderCopy.textContent = 'Pedido delivery';
        if (ui.collectMethod instanceof HTMLInputElement) ui.collectMethod.value = '';
        if (ui.collectReference instanceof HTMLInputElement) ui.collectReference.value = '';
        if (ui.collectAmount instanceof HTMLInputElement) ui.collectAmount.value = '';
        if (ui.collectNote instanceof HTMLTextAreaElement) ui.collectNote.value = '';
    };

    const openCollectModal = (orderId) => {
        const row = findOrderById(orderId);
        if (!row) {
            notify('warning', 'No se pudo localizar el pedido seleccionado.');
            return;
        }
        if (!row.can_collect_delivery_payment) {
            notify('warning', row.requires_cash_processing
                ? 'Caja debe procesar este pago reportado antes de que delivery pueda operar el pedido.'
                : 'Este pedido no admite cobro desde delivery en su estado actual.');
            return;
        }

        resetCollectForm();
        if (ui.collectOrderId instanceof HTMLInputElement) ui.collectOrderId.value = String(Number(row.id || 0));
        if (ui.collectOrderCopy instanceof HTMLElement) {
            ui.collectOrderCopy.textContent = `Pedido #${Number(row.id || 0)} | Total Bs ${String(row.total_ves_label || '0,00').trim() || '0,00'}`;
        }
        if (ui.collectAmount instanceof HTMLInputElement) {
            ui.collectAmount.value = String(row.total_ves || '').trim();
        }
        collectModal?.show();
        window.setTimeout(() => ui.collectMethod?.focus(), 120);
    };

    const renderOrderCard = (row, mode = 'available') => {
        const coordsLabel = String(row?.delivery_coordinates_label || '').trim();
        const mapsUrl = String(row?.delivery_google_maps_url || '').trim();
        const paymentStatus = String(row?.payment_status_label || 'Pago pendiente').trim();
        const paymentMode = String(row?.delivery_payment_mode_label || '').trim();
        const paymentReference = String(row?.referencia_last6 || '').trim();
        const requiresCashProcessing = Boolean(row?.requires_cash_processing);
        const orderNotice = requiresCashProcessing
            ? '<div class="store-delivery-order-meta"><span>Pago reportado, pendiente por procesar en caja.</span></div>'
            : '';
        const mapsAction = mapsUrl !== ''
            ? `<a href="${escapeHtml(mapsUrl)}" class="btn page-btn-soft btn-sm store-delivery-map-link" target="_blank" rel="noopener" title="Abrir ubicacion en Google Maps" aria-label="Abrir ubicacion en Google Maps"><i class="bi bi-geo-alt"></i><span>Mapa</span></a>`
            : '';
        const actions = mode === 'available'
            ? [
                mapsAction,
                row.can_take ? `<button type="button" class="btn page-btn-primary btn-sm" data-action="take" data-id="${row.id}">Tomar</button>` : '',
            ].filter(Boolean).join('')
            : [
                mapsAction,
                row.can_mark_on_route ? `<button type="button" class="btn page-btn-soft btn-sm" data-action="state" data-state="en_ruta" data-id="${row.id}">En ruta</button>` : '',
                row.can_mark_delivered ? `<button type="button" class="btn page-btn-soft btn-sm" data-action="state" data-state="entregado" data-id="${row.id}">Entregado</button>` : '',
                row.can_finish ? `<button type="button" class="btn page-btn-primary btn-sm" data-action="state" data-state="finalizado" data-id="${row.id}">Finalizar</button>` : '',
                row.can_collect_delivery_payment ? `<button type="button" class="btn page-btn-primary btn-sm" data-action="collect" data-id="${row.id}">Cobrar y entregar</button>` : '',
            ].filter(Boolean).join('');

        return `
            <article class="store-delivery-order-card">
                <div class="store-delivery-order-head">
                    <strong>Pedido #${Number(row.id || 0)}</strong>
                    <span>${escapeHtml(row.estado_label || '-')}</span>
                </div>
                <div class="store-delivery-order-meta">
                    <span>${escapeHtml(row.cliente_nombre || 'Cliente')}</span>
                    <span>${escapeHtml(row.cliente_telefono || '-')}</span>
                </div>
                <div class="store-delivery-order-meta">
                    <span>${escapeHtml(row.cliente_direccion || row.delivery_referencia || '-')}</span>
                </div>
                <div class="store-delivery-order-meta">
                    <span>ETA: ${escapeHtml(row.delivery_eta_label || '-')}</span>
                    <span>Total Bs ${escapeHtml(row.total_ves_label || '0,00')}</span>
                </div>
                <div class="store-delivery-order-meta">
                    <span>${escapeHtml(paymentStatus)}</span>
                    <span>${escapeHtml(paymentMode || 'Modo de pago N/D')}</span>
                </div>
                ${paymentReference !== '' ? `
                <div class="store-delivery-order-meta">
                    <span>Ref. ${escapeHtml(paymentReference)}</span>
                </div>` : ''}
                ${orderNotice}
                ${coordsLabel !== '' ? `
                <div class="store-delivery-order-meta store-delivery-order-meta-coords">
                    <span><i class="bi bi-crosshair2" aria-hidden="true"></i>${escapeHtml(coordsLabel)}</span>
                </div>` : ''}
                <div class="store-delivery-order-actions">${actions}</div>
            </article>
        `;
    };

    const render = () => {
        if (ui.available instanceof HTMLElement) {
            ui.available.innerHTML = state.available.length > 0
                ? state.available.map((row) => renderOrderCard(row, 'available')).join('')
                : '<div class="ventas-pos-empty">Sin pedidos disponibles.</div>';
        }
        if (ui.assigned instanceof HTMLElement) {
            ui.assigned.innerHTML = state.assigned.length > 0
                ? state.assigned.map((row) => renderOrderCard(row, 'assigned')).join('')
                : '<div class="ventas-pos-empty">Sin pedidos asignados.</div>';
        }
    };

    const reload = async () => {
        const payload = await requestJson(String(root.dataset.dashboardUrl || ''));
        state.available = Array.isArray(payload?.data?.available_orders) ? payload.data.available_orders : [];
        state.assigned = Array.isArray(payload?.data?.assigned_orders) ? payload.data.assigned_orders : [];
        render();
    };

    if (ui.refresh instanceof HTMLButtonElement) {
        ui.refresh.addEventListener('click', () => {
            void reload().catch((error) => notify('error', error?.message || 'No se pudo actualizar el panel.'));
        });
    }

    root.addEventListener('click', (event) => {
        const button = event.target instanceof Element ? event.target.closest('[data-action]') : null;
        if (!(button instanceof HTMLButtonElement)) return;
        const action = String(button.dataset.action || '');
        const id = Number(button.dataset.id || 0);
        if (!Number.isFinite(id) || id <= 0) return;
        void (async () => {
            try {
                if (action === 'take') {
                    await requestJson(replaceId(root.dataset.takeTemplate, id), 'POST', {});
                    notify('success', 'Pedido tomado correctamente.');
                }
                if (action === 'state') {
                    await requestJson(replaceId(root.dataset.stateTemplate, id), 'POST', {
                        estado: String(button.dataset.state || '').trim(),
                    });
                    notify('success', 'Estado actualizado correctamente.');
                }
                if (action === 'collect') {
                    openCollectModal(id);
                    return;
                }
                await reload();
            } catch (error) {
                notify('error', error?.message || 'No se pudo completar la accion.');
            }
        })();
    });

    if (ui.collectForm instanceof HTMLFormElement) {
        ui.collectForm.addEventListener('submit', (event) => {
            event.preventDefault();
            if (state.submittingCollect) return;

            const orderId = Number(ui.collectOrderId instanceof HTMLInputElement ? ui.collectOrderId.value : 0);
            const method = String(ui.collectMethod instanceof HTMLInputElement ? ui.collectMethod.value : '').trim();
            const reference = String(ui.collectReference instanceof HTMLInputElement ? ui.collectReference.value : '').trim();
            const amount = String(ui.collectAmount instanceof HTMLInputElement ? ui.collectAmount.value : '').trim();
            const note = String(ui.collectNote instanceof HTMLTextAreaElement ? ui.collectNote.value : '').trim();

            if (orderId <= 0) {
                notify('warning', 'Selecciona un pedido valido para registrar el cobro.');
                return;
            }
            if (method === '') {
                notify('warning', 'Debes indicar el metodo usado para el cobro.');
                ui.collectMethod?.focus();
                return;
            }
            if (amount === '' || Number(amount) <= 0) {
                notify('warning', 'Debes indicar un monto valido.');
                ui.collectAmount?.focus();
                return;
            }

            state.submittingCollect = true;
            if (ui.collectSubmit instanceof HTMLButtonElement) {
                ui.collectSubmit.disabled = true;
            }

            void (async () => {
                try {
                    await requestJson(replaceId(root.dataset.collectTemplate, orderId), 'POST', {
                        payment: {
                            method,
                            reference: reference !== '' ? reference : null,
                            amount_ves: amount,
                            note: note !== '' ? note : null,
                        },
                    });
                    collectModal?.hide();
                    resetCollectForm();
                    notify('success', 'Cobro delivery registrado correctamente.');
                    await reload();
                } catch (error) {
                    notify('error', error?.message || 'No se pudo registrar el cobro delivery.');
                } finally {
                    state.submittingCollect = false;
                    if (ui.collectSubmit instanceof HTMLButtonElement) {
                        ui.collectSubmit.disabled = false;
                    }
                }
            })();
        });
    }

    collectModalEl?.addEventListener('hidden.bs.modal', () => {
        resetCollectForm();
        state.submittingCollect = false;
        if (ui.collectSubmit instanceof HTMLButtonElement) {
            ui.collectSubmit.disabled = false;
        }
    });

    render();
}

};

initTiendaDeliveryModule(document);
window.addEventListener('bis:app-content-mounted', (event) => {
    const scope = event?.detail?.root instanceof HTMLElement ? event.detail.root : document;
    initTiendaDeliveryModule(scope);
});

