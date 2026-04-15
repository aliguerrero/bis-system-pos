const initTiendaOnlineOperacionModule = (scope = document) => {
    const root = scope.querySelector('#tienda-online-operations-app');

    if (root) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const bootstrapNode = document.getElementById('tienda-online-operations-bootstrap');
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
        saveBranches: root.querySelector('.js-store-ops-save-branches'),
        branchList: root.querySelector('.js-store-ops-branch-list'),
        bankForm: root.querySelector('.js-store-ops-bank-form'),
        bankId: root.querySelector('.js-store-ops-bank-id'),
        bankName: root.querySelector('.js-store-ops-bank-name'),
        bankCode: root.querySelector('.js-store-ops-bank-code'),
        bankActive: root.querySelector('.js-store-ops-bank-active'),
        bankReset: root.querySelector('.js-store-ops-bank-reset'),
        bankList: root.querySelector('.js-store-ops-bank-list'),
        accountForm: root.querySelector('.js-store-ops-account-form'),
        accountId: root.querySelector('.js-store-ops-account-id'),
        accountBranch: root.querySelector('.js-store-ops-account-branch'),
        accountMethod: root.querySelector('.js-store-ops-account-method'),
        accountBank: root.querySelector('.js-store-ops-account-bank'),
        accountAlias: root.querySelector('.js-store-ops-account-alias'),
        accountHolder: root.querySelector('.js-store-ops-account-holder'),
        accountNumber: root.querySelector('.js-store-ops-account-number'),
        accountIdentifier: root.querySelector('.js-store-ops-account-identifier'),
        accountPhone: root.querySelector('.js-store-ops-account-phone'),
        accountEmail: root.querySelector('.js-store-ops-account-email'),
        accountOrder: root.querySelector('.js-store-ops-account-order'),
        accountActive: root.querySelector('.js-store-ops-account-active'),
        accountNotes: root.querySelector('.js-store-ops-account-notes'),
        accountReset: root.querySelector('.js-store-ops-account-reset'),
        accountList: root.querySelector('.js-store-ops-account-list'),
        deliveryForm: root.querySelector('.js-store-ops-delivery-form'),
        deliveryId: root.querySelector('.js-store-ops-delivery-id'),
        deliveryUser: root.querySelector('.js-store-ops-delivery-user'),
        deliveryBranch: root.querySelector('.js-store-ops-delivery-branch'),
        deliveryVehicleType: root.querySelector('.js-store-ops-delivery-vehicle-type'),
        deliveryVehicleDesc: root.querySelector('.js-store-ops-delivery-vehicle-desc'),
        deliveryPlate: root.querySelector('.js-store-ops-delivery-plate'),
        deliveryCost: root.querySelector('.js-store-ops-delivery-cost'),
        deliveryPhoto: root.querySelector('.js-store-ops-delivery-photo'),
        deliveryActive: root.querySelector('.js-store-ops-delivery-active'),
        deliveryAvailable: root.querySelector('.js-store-ops-delivery-available'),
        deliveryReset: root.querySelector('.js-store-ops-delivery-reset'),
        deliveryList: root.querySelector('.js-store-ops-delivery-list'),
    };

    const state = {
        branches: Array.isArray(raw?.branches) ? raw.branches : [],
        banks: Array.isArray(raw?.banks) ? raw.banks : [],
        paymentMethods: Array.isArray(raw?.payment_methods) ? raw.payment_methods : [],
        paymentAccounts: Array.isArray(raw?.payment_accounts) ? raw.payment_accounts : [],
        deliveryProfiles: Array.isArray(raw?.delivery_profiles) ? raw.delivery_profiles : [],
        users: Array.isArray(raw?.users) ? raw.users : [],
    };

    const requestJson = async (url, method = 'GET', body = null) => {
        const headers = {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken,
        };
        if (body !== null && !(body instanceof FormData)) {
            headers['Content-Type'] = 'application/json';
        }
        const response = await fetch(url, {
            method,
            headers,
            body: body instanceof FormData ? body : (body !== null ? JSON.stringify(body) : undefined),
        });
        const payload = await response.json().catch(() => ({}));
        if (!response.ok || payload?.ok === false) {
            throw new Error(String(payload?.message || 'No se pudo completar la operacion.'));
        }
        return payload;
    };

    const renderBranchOptions = () => {
        const options = ['<option value="">Selecciona sucursal</option>']
            .concat(state.branches.map((row) => `<option value="${Number(row.id || 0)}">${escapeHtml(row.nombre || 'Sucursal')}</option>`))
            .join('');
        if (ui.accountBranch instanceof HTMLSelectElement) ui.accountBranch.innerHTML = options;
        if (ui.deliveryBranch instanceof HTMLSelectElement) ui.deliveryBranch.innerHTML = options;
    };

    const renderMethodOptions = () => {
        if (!(ui.accountMethod instanceof HTMLSelectElement)) return;
        ui.accountMethod.innerHTML = ['<option value="">Metodo de pago</option>']
            .concat(state.paymentMethods.map((row) => `<option value="${Number(row.id || 0)}">${escapeHtml(row.nombre || 'Metodo')}</option>`))
            .join('');
    };

    const renderBankOptions = () => {
        if (!(ui.accountBank instanceof HTMLSelectElement)) return;
        ui.accountBank.innerHTML = ['<option value="">Sin banco</option>']
            .concat(state.banks.map((row) => `<option value="${Number(row.id || 0)}">${escapeHtml(row.nombre || 'Banco')}</option>`))
            .join('');
    };

    const renderUserOptions = () => {
        if (!(ui.deliveryUser instanceof HTMLSelectElement)) return;
        ui.deliveryUser.innerHTML = ['<option value="">Selecciona usuario</option>']
            .concat(state.users.map((row) => `<option value="${Number(row.id || 0)}">${escapeHtml(row.label || row.username || 'Usuario')}</option>`))
            .join('');
    };

    const renderBranches = () => {
        if (!(ui.branchList instanceof HTMLElement)) return;
        ui.branchList.innerHTML = state.branches.map((row) => `
            <article class="store-ops-branch-card" data-branch-id="${Number(row.id || 0)}">
                <div class="store-ops-branch-head">
                    <strong>${escapeHtml(row.nombre || 'Sucursal')}</strong>
                    <small>${escapeHtml(row.codigo || '')}</small>
                </div>
                <div class="store-ops-branch-grid">
                    <label class="store-ops-switch"><input type="checkbox" class="js-ops-branch-enabled" ${row.tienda_online_habilitada ? 'checked' : ''}> Tienda activa</label>
                    <label class="store-ops-switch"><input type="checkbox" class="js-ops-branch-delivery" ${row.delivery_activo ? 'checked' : ''}> Delivery activo</label>
                    <input type="text" class="form-control js-ops-branch-slug" placeholder="Slug" value="${escapeHtml(row.tienda_online_slug || '')}">
                    <input type="text" class="form-control js-ops-branch-whatsapp" placeholder="WhatsApp URL" value="${escapeHtml(row.tienda_whatsapp_url || '')}">
                    <input type="number" step="0.00000001" class="form-control js-ops-branch-lat" placeholder="Latitud" value="${escapeHtml(row.tienda_latitud ?? '')}">
                    <input type="number" step="0.00000001" class="form-control js-ops-branch-lng" placeholder="Longitud" value="${escapeHtml(row.tienda_longitud ?? '')}">
                    <input type="number" min="0" step="0.01" class="form-control js-ops-branch-rate" placeholder="Tarifa km USD" value="${escapeHtml(row.delivery_tarifa_km_publica || '0.00')}">
                    <select class="form-select js-ops-branch-dispatch">
                        <option value="manual" ${String(row.delivery_dispatch_mode || '') === 'manual' ? 'selected' : ''}>Manual</option>
                        <option value="cola_abierta" ${String(row.delivery_dispatch_mode || '') === 'cola_abierta' ? 'selected' : ''}>Cola abierta</option>
                        <option value="automatica" ${String(row.delivery_dispatch_mode || '') === 'automatica' ? 'selected' : ''}>Automatica</option>
                    </select>
                </div>
            </article>
        `).join('');
    };

    const renderBanks = () => {
        if (!(ui.bankList instanceof HTMLElement)) return;
        ui.bankList.innerHTML = state.banks.map((row) => `
            <article class="store-ops-list-card">
                <div>
                    <strong>${escapeHtml(row.nombre || 'Banco')}</strong>
                    <small>${escapeHtml(row.codigo || 'Sin codigo')} | ${row.activo ? 'Activo' : 'Inactivo'}</small>
                </div>
                <div class="store-ops-inline-actions">
                    <button type="button" class="btn page-btn-soft btn-sm" data-action="bank-edit" data-id="${row.id}">Editar</button>
                    <button type="button" class="btn btn-danger btn-sm" data-action="bank-delete" data-id="${row.id}">Eliminar</button>
                </div>
            </article>
        `).join('');
    };

    const renderAccounts = () => {
        if (!(ui.accountList instanceof HTMLElement)) return;
        ui.accountList.innerHTML = state.paymentAccounts.map((row) => `
            <article class="store-ops-list-card">
                <div>
                    <strong>${escapeHtml(row.alias || 'Cuenta')}</strong>
                    <small>${escapeHtml(row.sucursal_nombre || '')} | ${escapeHtml(row.metodo_pago_nombre || '')} | ${escapeHtml(row.banco_nombre || 'Sin banco')}</small>
                    <small>${escapeHtml(row.numero_cuenta || 'Sin cuenta')} | ID: ${escapeHtml(row.identificador || 'Sin identificador')} | Tel: ${escapeHtml(row.telefono || 'Sin telefono')}</small>
                </div>
                <div class="store-ops-inline-actions">
                    <button type="button" class="btn page-btn-soft btn-sm" data-action="account-edit" data-id="${row.id}">Editar</button>
                    <button type="button" class="btn btn-danger btn-sm" data-action="account-delete" data-id="${row.id}">Eliminar</button>
                </div>
            </article>
        `).join('');
    };

    const renderDeliveryProfiles = () => {
        if (!(ui.deliveryList instanceof HTMLElement)) return;
        ui.deliveryList.innerHTML = state.deliveryProfiles.map((row) => `
            <article class="store-ops-list-card">
                <div>
                    <strong>${escapeHtml(row.user_label || 'Delivery')}</strong>
                    <small>${escapeHtml(row.sucursal_nombre || '')} | ${escapeHtml(row.vehiculo_tipo || '')} ${row.vehiculo_placa ? '| ' + escapeHtml(row.vehiculo_placa) : ''}</small>
                    <small>${row.disponible ? 'Disponible' : 'No disponible'} | ${row.activo ? 'Activo' : 'Inactivo'} | Costo km USD: ${escapeHtml(row.costo_km_operativo || '0.00')}</small>
                </div>
                <div class="store-ops-inline-actions">
                    <button type="button" class="btn page-btn-soft btn-sm" data-action="delivery-edit" data-id="${row.id}">Editar</button>
                    <button type="button" class="btn btn-danger btn-sm" data-action="delivery-delete" data-id="${row.id}">Eliminar</button>
                </div>
            </article>
        `).join('');
    };

    const renderAll = () => {
        renderBranchOptions();
        renderMethodOptions();
        renderBankOptions();
        renderUserOptions();
        renderBranches();
        renderBanks();
        renderAccounts();
        renderDeliveryProfiles();
    };

    const resetBankForm = () => {
        if (ui.bankId instanceof HTMLInputElement) ui.bankId.value = '';
        if (ui.bankName instanceof HTMLInputElement) ui.bankName.value = '';
        if (ui.bankCode instanceof HTMLInputElement) ui.bankCode.value = '';
        if (ui.bankActive instanceof HTMLInputElement) ui.bankActive.checked = true;
    };

    const resetAccountForm = () => {
        [ui.accountId, ui.accountAlias, ui.accountHolder, ui.accountNumber, ui.accountIdentifier, ui.accountPhone, ui.accountEmail, ui.accountOrder, ui.accountNotes].forEach((field) => {
            if (field instanceof HTMLInputElement || field instanceof HTMLTextAreaElement) field.value = '';
        });
        [ui.accountBranch, ui.accountMethod, ui.accountBank].forEach((field) => {
            if (field instanceof HTMLSelectElement) field.value = '';
        });
        if (ui.accountActive instanceof HTMLInputElement) ui.accountActive.checked = true;
    };

    const resetDeliveryForm = () => {
        [ui.deliveryId, ui.deliveryVehicleType, ui.deliveryVehicleDesc, ui.deliveryPlate, ui.deliveryCost].forEach((field) => {
            if (field instanceof HTMLInputElement) field.value = '';
        });
        [ui.deliveryUser, ui.deliveryBranch].forEach((field) => {
            if (field instanceof HTMLSelectElement) field.value = '';
        });
        if (ui.deliveryPhoto instanceof HTMLInputElement) ui.deliveryPhoto.value = '';
        if (ui.deliveryActive instanceof HTMLInputElement) ui.deliveryActive.checked = true;
        if (ui.deliveryAvailable instanceof HTMLInputElement) ui.deliveryAvailable.checked = true;
    };

    const collectBranchRows = () => Array.from(root.querySelectorAll('[data-branch-id]')).map((card) => ({
        id: Number(card.getAttribute('data-branch-id') || 0),
        tienda_online_habilitada: Boolean(card.querySelector('.js-ops-branch-enabled')?.checked),
        delivery_activo: Boolean(card.querySelector('.js-ops-branch-delivery')?.checked),
        tienda_online_slug: String(card.querySelector('.js-ops-branch-slug')?.value || '').trim(),
        tienda_whatsapp_url: String(card.querySelector('.js-ops-branch-whatsapp')?.value || '').trim(),
        tienda_latitud: String(card.querySelector('.js-ops-branch-lat')?.value || '').trim(),
        tienda_longitud: String(card.querySelector('.js-ops-branch-lng')?.value || '').trim(),
        delivery_tarifa_km_publica: String(card.querySelector('.js-ops-branch-rate')?.value || '').trim(),
        delivery_dispatch_mode: String(card.querySelector('.js-ops-branch-dispatch')?.value || '').trim(),
    })).filter((row) => Number(row.id || 0) > 0);

    if (ui.saveBranches instanceof HTMLButtonElement) {
        ui.saveBranches.addEventListener('click', async () => {
            try {
                const payload = await requestJson(String(root.dataset.branchesUrl || ''), 'PUT', {
                    sucursales: collectBranchRows(),
                });
                state.branches = Array.isArray(payload?.data?.branches) ? payload.data.branches : state.branches;
                renderAll();
                notify('success', payload?.message || 'Sucursales actualizadas.');
            } catch (error) {
                notify('error', error?.message || 'No se pudieron guardar las sucursales.');
            }
        });
    }

    if (ui.bankForm instanceof HTMLFormElement) {
        ui.bankForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            try {
                const bankId = Number(ui.bankId?.value || 0);
                const payload = await requestJson(
                    bankId > 0 ? replaceId(root.dataset.bankUpdateTemplate, bankId) : String(root.dataset.bankStoreUrl || ''),
                    bankId > 0 ? 'PUT' : 'POST',
                    {
                        nombre: ui.bankName?.value || '',
                        codigo: ui.bankCode?.value || '',
                        activo: Boolean(ui.bankActive?.checked),
                    }
                );
                state.banks = Array.isArray(payload?.data?.banks) ? payload.data.banks : state.banks;
                renderAll();
                resetBankForm();
                notify('success', payload?.message || 'Banco guardado.');
            } catch (error) {
                notify('error', error?.message || 'No se pudo guardar el banco.');
            }
        });
    }

    if (ui.accountForm instanceof HTMLFormElement) {
        ui.accountForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            try {
                const accountId = Number(ui.accountId?.value || 0);
                const payload = await requestJson(
                    accountId > 0 ? replaceId(root.dataset.accountUpdateTemplate, accountId) : String(root.dataset.accountStoreUrl || ''),
                    accountId > 0 ? 'PUT' : 'POST',
                    {
                        sucursal_id: Number(ui.accountBranch?.value || 0),
                        metodo_pago_id: Number(ui.accountMethod?.value || 0),
                        banco_id: Number(ui.accountBank?.value || 0) || null,
                        alias: ui.accountAlias?.value || '',
                        titular: ui.accountHolder?.value || '',
                        numero_cuenta: ui.accountNumber?.value || '',
                        identificador: ui.accountIdentifier?.value || '',
                        telefono: ui.accountPhone?.value || '',
                        email: ui.accountEmail?.value || '',
                        orden: Number(ui.accountOrder?.value || 0),
                        activo: Boolean(ui.accountActive?.checked),
                        instrucciones: ui.accountNotes?.value || '',
                    }
                );
                state.paymentAccounts = Array.isArray(payload?.data?.payment_accounts) ? payload.data.payment_accounts : state.paymentAccounts;
                renderAll();
                resetAccountForm();
                notify('success', payload?.message || 'Cuenta guardada.');
            } catch (error) {
                notify('error', error?.message || 'No se pudo guardar la cuenta.');
            }
        });
    }

    if (ui.deliveryForm instanceof HTMLFormElement) {
        ui.deliveryForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            try {
                const profileId = Number(ui.deliveryId?.value || 0);
                const form = new FormData();
                form.set('user_id', String(Number(ui.deliveryUser?.value || 0)));
                form.set('sucursal_id', String(Number(ui.deliveryBranch?.value || 0)));
                form.set('vehiculo_tipo', String(ui.deliveryVehicleType?.value || ''));
                form.set('vehiculo_descripcion', String(ui.deliveryVehicleDesc?.value || ''));
                form.set('vehiculo_placa', String(ui.deliveryPlate?.value || ''));
                form.set('costo_km_operativo', String(ui.deliveryCost?.value || '0'));
                form.set('activo', ui.deliveryActive?.checked ? '1' : '0');
                form.set('disponible', ui.deliveryAvailable?.checked ? '1' : '0');
                if (ui.deliveryPhoto instanceof HTMLInputElement && ui.deliveryPhoto.files?.[0]) {
                    form.set('vehiculo_foto', ui.deliveryPhoto.files[0]);
                }
                const payload = await requestJson(
                    profileId > 0 ? replaceId(root.dataset.deliveryUpdateTemplate, profileId) : String(root.dataset.deliveryStoreUrl || ''),
                    'POST',
                    form
                );
                state.deliveryProfiles = Array.isArray(payload?.data?.delivery_profiles) ? payload.data.delivery_profiles : state.deliveryProfiles;
                renderAll();
                resetDeliveryForm();
                notify('success', payload?.message || 'Perfil delivery guardado.');
            } catch (error) {
                notify('error', error?.message || 'No se pudo guardar el perfil delivery.');
            }
        });
    }

    root.addEventListener('click', async (event) => {
        const button = event.target instanceof Element ? event.target.closest('[data-action]') : null;
        if (!(button instanceof HTMLButtonElement)) return;
        const action = String(button.dataset.action || '');
        const id = Number(button.dataset.id || 0);
        if (!Number.isFinite(id) || id <= 0) return;

        try {
            if (action === 'bank-edit') {
                const row = state.banks.find((item) => Number(item?.id || 0) === id);
                if (!row) return;
                if (ui.bankId instanceof HTMLInputElement) ui.bankId.value = String(row.id || '');
                if (ui.bankName instanceof HTMLInputElement) ui.bankName.value = String(row.nombre || '');
                if (ui.bankCode instanceof HTMLInputElement) ui.bankCode.value = String(row.codigo || '');
                if (ui.bankActive instanceof HTMLInputElement) ui.bankActive.checked = Boolean(row.activo);
            }
            if (action === 'bank-delete') {
                const payload = await requestJson(replaceId(root.dataset.bankDeleteTemplate, id), 'DELETE');
                state.banks = Array.isArray(payload?.data?.banks) ? payload.data.banks : state.banks;
                renderAll();
                notify('success', payload?.message || 'Banco eliminado.');
            }
            if (action === 'account-edit') {
                const row = state.paymentAccounts.find((item) => Number(item?.id || 0) === id);
                if (!row) return;
                if (ui.accountId instanceof HTMLInputElement) ui.accountId.value = String(row.id || '');
                if (ui.accountBranch instanceof HTMLSelectElement) ui.accountBranch.value = String(row.sucursal_id || '');
                if (ui.accountMethod instanceof HTMLSelectElement) ui.accountMethod.value = String(row.metodo_pago_id || '');
                if (ui.accountBank instanceof HTMLSelectElement) ui.accountBank.value = String(row.banco_id || '');
                if (ui.accountAlias instanceof HTMLInputElement) ui.accountAlias.value = String(row.alias || '');
                if (ui.accountHolder instanceof HTMLInputElement) ui.accountHolder.value = String(row.titular || '');
                if (ui.accountNumber instanceof HTMLInputElement) ui.accountNumber.value = String(row.numero_cuenta || '');
                if (ui.accountIdentifier instanceof HTMLInputElement) ui.accountIdentifier.value = String(row.identificador || '');
                if (ui.accountPhone instanceof HTMLInputElement) ui.accountPhone.value = String(row.telefono || '');
                if (ui.accountEmail instanceof HTMLInputElement) ui.accountEmail.value = String(row.email || '');
                if (ui.accountOrder instanceof HTMLInputElement) ui.accountOrder.value = String(row.orden || 0);
                if (ui.accountActive instanceof HTMLInputElement) ui.accountActive.checked = Boolean(row.activo);
                if (ui.accountNotes instanceof HTMLTextAreaElement) ui.accountNotes.value = String(row.instrucciones || '');
            }
            if (action === 'account-delete') {
                const payload = await requestJson(replaceId(root.dataset.accountDeleteTemplate, id), 'DELETE');
                state.paymentAccounts = Array.isArray(payload?.data?.payment_accounts) ? payload.data.payment_accounts : state.paymentAccounts;
                renderAll();
                notify('success', payload?.message || 'Cuenta eliminada.');
            }
            if (action === 'delivery-edit') {
                const row = state.deliveryProfiles.find((item) => Number(item?.id || 0) === id);
                if (!row) return;
                if (ui.deliveryId instanceof HTMLInputElement) ui.deliveryId.value = String(row.id || '');
                if (ui.deliveryUser instanceof HTMLSelectElement) ui.deliveryUser.value = String(row.user_id || '');
                if (ui.deliveryBranch instanceof HTMLSelectElement) ui.deliveryBranch.value = String(row.sucursal_id || '');
                if (ui.deliveryVehicleType instanceof HTMLInputElement) ui.deliveryVehicleType.value = String(row.vehiculo_tipo || '');
                if (ui.deliveryVehicleDesc instanceof HTMLInputElement) ui.deliveryVehicleDesc.value = String(row.vehiculo_descripcion || '');
                if (ui.deliveryPlate instanceof HTMLInputElement) ui.deliveryPlate.value = String(row.vehiculo_placa || '');
                if (ui.deliveryCost instanceof HTMLInputElement) ui.deliveryCost.value = String(row.costo_km_operativo || '0.00');
                if (ui.deliveryActive instanceof HTMLInputElement) ui.deliveryActive.checked = Boolean(row.activo);
                if (ui.deliveryAvailable instanceof HTMLInputElement) ui.deliveryAvailable.checked = Boolean(row.disponible);
            }
            if (action === 'delivery-delete') {
                const payload = await requestJson(replaceId(root.dataset.deliveryDeleteTemplate, id), 'DELETE');
                state.deliveryProfiles = Array.isArray(payload?.data?.delivery_profiles) ? payload.data.delivery_profiles : state.deliveryProfiles;
                renderAll();
                notify('success', payload?.message || 'Perfil delivery eliminado.');
            }
        } catch (error) {
            notify('error', error?.message || 'No se pudo completar la accion.');
        }
    });

    if (ui.bankReset instanceof HTMLButtonElement) ui.bankReset.addEventListener('click', resetBankForm);
    if (ui.accountReset instanceof HTMLButtonElement) ui.accountReset.addEventListener('click', resetAccountForm);
    if (ui.deliveryReset instanceof HTMLButtonElement) ui.deliveryReset.addEventListener('click', resetDeliveryForm);

    renderAll();
}

};

initTiendaOnlineOperacionModule(document);
window.addEventListener('bis:app-content-mounted', (event) => {
    const scope = event?.detail?.root instanceof HTMLElement ? event.detail.root : document;
    initTiendaOnlineOperacionModule(scope);
});

