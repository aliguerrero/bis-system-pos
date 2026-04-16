const initConfiguracionImpresorasPosModule = (scope = document) => {
    const printerConfigRoot = scope.querySelector('#printer-config-app');

    if (printerConfigRoot) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const bootstrapNode = document.getElementById('printer-config-bootstrap');

    const readBootstrap = () => {
        if (!(bootstrapNode instanceof HTMLScriptElement)) {
            return {};
        }

        try {
            return JSON.parse(bootstrapNode.textContent || '{}');
        } catch {
            return {};
        }
    };

    const rawBootstrap = readBootstrap();

    const DRIVER_LABELS = rawBootstrap?.driverOptions || {
        windows_queue: 'Cola Windows RAW',
        escpos_red: 'ESC/POS por red',
    };
    const CASH_CLOSE_REPORT_LABELS = rawBootstrap?.cashCloseReportModes || {
        none: 'No generar reporte',
        pdf_view: 'Abrir reporte PDF',
        pdf_download: 'Descargar reporte PDF',
        excel_download: 'Descargar reporte Excel (CSV)',
    };

    const alerts = () => window.BISAlerts || null;
    const notify = (type, message) => {
        const text = String(message || '').trim();
        if (!text) {
            return;
        }

        const api = alerts();
        if (api?.toast) {
            api.toast(type, text);
            return;
        }

        window.alert(text);
    };
    const openBrowserPrintFrame = (url, key = 'default') => {
        const targetUrl = String(url || '').trim();
        if (!targetUrl) {
            return null;
        }

        const printUrl = new URL(targetUrl, window.location.href);
        printUrl.searchParams.set('autoprint', '1');
        printUrl.searchParams.set('embedded', '1');

        const existing = Array.from(document.querySelectorAll('iframe[data-browser-print-key]'))
            .find((node) => node instanceof HTMLIFrameElement && node.dataset.browserPrintKey === key);
        if (existing instanceof HTMLIFrameElement) {
            existing.remove();
        }

        const frame = document.createElement('iframe');
        frame.dataset.browserPrintKey = key;
        frame.setAttribute('aria-hidden', 'true');
        frame.tabIndex = -1;
        frame.className = 'd-none';
        frame.style.width = '0';
        frame.style.height = '0';
        frame.style.border = '0';
        frame.src = printUrl.toString();

        document.body.appendChild(frame);

        window.setTimeout(() => {
            if (frame.isConnected) {
                frame.remove();
            }
        }, 120000);

        return frame;
    };

    const escapeHtml = (value) =>
        String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');

    const trimText = (value) => String(value ?? '').trim();
    const normalizeCashCloseReportMode = (value) => {
        const mode = trimText(value || 'none').toLowerCase();
        if (mode === 'view') return 'pdf_view';
        if (mode === 'download') return 'pdf_download';
        if (mode === 'view_and_download') return 'pdf_download';
        if (mode === 'pdf') return 'pdf_view';
        return Object.prototype.hasOwnProperty.call(CASH_CLOSE_REPORT_LABELS, mode) ? mode : 'none';
    };
    const toInteger = (value, fallback = 0) => {
        const parsed = Number.parseInt(String(value ?? ''), 10);
        return Number.isFinite(parsed) ? parsed : fallback;
    };

    const normalizeEquipo = (equipo) => ({
        id: toInteger(equipo?.id, 0),
        codigo: trimText(equipo?.codigo),
        nombre: trimText(equipo?.nombre || equipo?.nombre_base),
        sucursal_label: trimText(equipo?.sucursal_label) || 'Sin sucursal',
        activo: !Object.prototype.hasOwnProperty.call(equipo || {}, 'activo') || Boolean(equipo?.activo),
        usa_impresora_termica: Boolean(equipo?.usa_impresora_termica),
        impresora_driver: trimText(equipo?.impresora_driver),
        impresora_driver_label: trimText(equipo?.impresora_driver_label) || DRIVER_LABELS[trimText(equipo?.impresora_driver)] || 'Sin driver',
        impresora_ancho_mm: toInteger(equipo?.impresora_ancho_mm, 58) === 80 ? 80 : 58,
        impresora_nombre: trimText(equipo?.impresora_nombre),
        impresora_host: trimText(equipo?.impresora_host),
        impresora_puerto: equipo?.impresora_puerto !== null && equipo?.impresora_puerto !== undefined ? toInteger(equipo?.impresora_puerto, 0) : null,
        ticket_plantilla_codigo: trimText(equipo?.ticket_plantilla_codigo),
        cash_close_ticket_plantilla_codigo: trimText(equipo?.cash_close_ticket_plantilla_codigo),
        cash_close_auto_print: Boolean(equipo?.cash_close_auto_print),
        cash_close_report_mode: normalizeCashCloseReportMode(equipo?.cash_close_report_mode),
        cash_close_report_mode_label: trimText(equipo?.cash_close_report_mode_label) || CASH_CLOSE_REPORT_LABELS[normalizeCashCloseReportMode(equipo?.cash_close_report_mode)] || CASH_CLOSE_REPORT_LABELS.none,
        resumen_impresora: trimText(equipo?.resumen_impresora) || 'Sin impresora configurada',
        diagnostico: equipo?.diagnostico && typeof equipo.diagnostico === 'object' ? equipo.diagnostico : { summary: '', items: [] },
    });

    const state = {
        equipos: Array.isArray(rawBootstrap?.equipos) ? rawBootstrap.equipos.map((equipo) => normalizeEquipo(equipo)) : [],
        templates: Array.isArray(rawBootstrap?.templates) ? rawBootstrap.templates : [],
        cashCloseTemplates: Array.isArray(rawBootstrap?.cashCloseTemplates) ? rawBootstrap.cashCloseTemplates : [],
        query: '',
        selectedId: Array.isArray(rawBootstrap?.equipos) && rawBootstrap.equipos.length ? toInteger(rawBootstrap.equipos[0]?.id, 0) : 0,
    };

    const ui = {
        search: printerConfigRoot.querySelector('.js-printer-search'),
        list: printerConfigRoot.querySelector('.js-printer-list'),
        form: printerConfigRoot.querySelector('.js-printer-form'),
        save: printerConfigRoot.querySelector('.js-printer-save'),
        test: printerConfigRoot.querySelector('.js-printer-test'),
        selectedId: printerConfigRoot.querySelector('.js-printer-equipo-id'),
        title: printerConfigRoot.querySelector('.js-printer-equipo-title'),
        meta: printerConfigRoot.querySelector('.js-printer-equipo-meta'),
        summary: printerConfigRoot.querySelector('.js-printer-selected-summary'),
        insight: printerConfigRoot.querySelector('.js-printer-insight'),
        techList: printerConfigRoot.querySelector('.js-printer-tech-list'),
    };

    const getEquipo = (id = state.selectedId) => state.equipos.find((equipo) => equipo.id === id) || null;
    const getTemplateLabel = (code) => {
        const template = state.templates.find((item) => trimText(item.codigo) === trimText(code));
        if (!template) {
            return 'Sin plantilla';
        }
        return trimText(template.label || `${template.nombre} | ${template.ancho_mm} mm`);
    };
    const getCashCloseTemplateLabel = (code) => {
        const template = state.cashCloseTemplates.find((item) => trimText(item.codigo) === trimText(code));
        if (!template) {
            return 'Plantilla sugerida por ancho';
        }
        return trimText(template.label || `${template.nombre} | ${template.ancho_mm} mm`);
    };
    const getCompatibleTemplates = (width, list) => list.filter((item) => toInteger(item?.ancho_mm, 58) === width);

    const syncTemplateOptions = () => {
        if (!(ui.form instanceof HTMLFormElement)) {
            return;
        }

        const widthField = ui.form.elements.namedItem('impresora_ancho_mm');
        const saleTemplateField = ui.form.elements.namedItem('ticket_plantilla_codigo');
        const closeTemplateField = ui.form.elements.namedItem('cash_close_ticket_plantilla_codigo');
        const width = widthField instanceof HTMLSelectElement && trimText(widthField.value) === '80' ? 80 : 58;
        const selectedSale = saleTemplateField instanceof HTMLSelectElement ? trimText(saleTemplateField.value) : '';
        const selectedClose = closeTemplateField instanceof HTMLSelectElement ? trimText(closeTemplateField.value) : '';

        if (saleTemplateField instanceof HTMLSelectElement) {
            const options = [
                '<option value="">Selecciona una plantilla</option>',
                ...getCompatibleTemplates(width, state.templates).map((template) => `<option value="${escapeHtml(template.codigo)}">${escapeHtml(template.label || `${template.nombre} | ${template.ancho_mm} mm`)}</option>`),
            ];
            saleTemplateField.innerHTML = options.join('');
            saleTemplateField.value = getCompatibleTemplates(width, state.templates).some((item) => trimText(item.codigo) === selectedSale)
                ? selectedSale
                : '';
        }

        if (closeTemplateField instanceof HTMLSelectElement) {
            const options = [
                '<option value="">Usar plantilla sugerida segun ancho</option>',
                ...getCompatibleTemplates(width, state.cashCloseTemplates).map((template) => `<option value="${escapeHtml(template.codigo)}">${escapeHtml(template.label || `${template.nombre} | ${template.ancho_mm} mm`)}</option>`),
            ];
            closeTemplateField.innerHTML = options.join('');
            closeTemplateField.value = getCompatibleTemplates(width, state.cashCloseTemplates).some((item) => trimText(item.codigo) === selectedClose)
                ? selectedClose
                : '';
        }
    };

    const setBusy = (busy, mode = 'save') => {
        if (ui.save instanceof HTMLButtonElement) {
            if (!ui.save.dataset.defaultLabel) {
                ui.save.dataset.defaultLabel = ui.save.innerHTML;
            }
            ui.save.disabled = busy;
            ui.save.innerHTML = busy && mode === 'save'
                ? '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Guardando...'
                : ui.save.dataset.defaultLabel;
        }

        if (ui.test instanceof HTMLButtonElement) {
            if (!ui.test.dataset.defaultLabel) {
                ui.test.dataset.defaultLabel = ui.test.innerHTML;
            }
            ui.test.disabled = busy;
            ui.test.innerHTML = busy && mode === 'test'
                ? '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Probando...'
                : ui.test.dataset.defaultLabel;
        }
    };

    const clearInvalid = () => {
        if (!(ui.form instanceof HTMLFormElement)) {
            return;
        }
        ui.form.querySelectorAll('.is-invalid').forEach((field) => field.classList.remove('is-invalid'));
    };

    const setInvalid = (fieldName, message) => {
        if (!(ui.form instanceof HTMLFormElement)) {
            return true;
        }

        const field = ui.form.elements.namedItem(fieldName);
        if (field instanceof HTMLElement) {
            field.classList.add('is-invalid');
            field.focus();
        }
        notify('warning', message);
        return true;
    };

    const initTooltips = () => {
        if (!window.bootstrap?.Tooltip) {
            return;
        }

        printerConfigRoot.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((node) => {
            bootstrap.Tooltip.getOrCreateInstance(node);
        });
    };

    const renderList = () => {
        if (!(ui.list instanceof HTMLElement)) {
            return;
        }

        const query = trimText(state.query).toLowerCase();
        const filtered = state.equipos.filter((equipo) => {
            if (query === '') {
                return true;
            }

            return [
                equipo.codigo,
                equipo.nombre,
                equipo.sucursal_label,
                equipo.resumen_impresora,
            ].some((value) => trimText(value).toLowerCase().includes(query));
        });

        if (!filtered.length) {
            ui.list.innerHTML = '<div class="printer-config-empty">No hay equipos que coincidan con la busqueda.</div>';
            return;
        }

        ui.list.innerHTML = filtered.map((equipo) => `
            <button type="button" class="printer-equipo-btn ${equipo.id === state.selectedId ? 'is-active' : ''}" data-equipo-id="${equipo.id}">
                <span class="printer-equipo-btn-head">
                    <span class="printer-equipo-btn-title">${escapeHtml(equipo.nombre || equipo.codigo || 'Equipo')}</span>
                    <span class="printer-equipo-btn-code">${escapeHtml(equipo.codigo || 'POS')}</span>
                </span>
                <span class="printer-equipo-btn-meta">${escapeHtml(equipo.sucursal_label)}</span>
                <span class="printer-equipo-btn-chip ${equipo.usa_impresora_termica ? 'is-ready' : 'is-idle'}">
                    ${escapeHtml(equipo.usa_impresora_termica ? equipo.impresora_driver_label : 'Sin impresora')}
                </span>
            </button>
        `).join('');
    };

    const syncFieldStates = () => {
        if (!(ui.form instanceof HTMLFormElement)) {
            return;
        }

        const enabled = ui.form.elements.namedItem('usa_impresora_termica');
        const driver = ui.form.elements.namedItem('impresora_driver');
        const template = ui.form.elements.namedItem('ticket_plantilla_codigo');
        const cashCloseTemplate = ui.form.elements.namedItem('cash_close_ticket_plantilla_codigo');
        const printerWidth = ui.form.elements.namedItem('impresora_ancho_mm');
        const printerName = ui.form.elements.namedItem('impresora_nombre');
        const host = ui.form.elements.namedItem('impresora_host');
        const port = ui.form.elements.namedItem('impresora_puerto');

        const isEnabled = enabled instanceof HTMLInputElement ? enabled.checked : false;
        const driverValue = driver instanceof HTMLSelectElement ? trimText(driver.value) : '';
        const usesWindowsQueue = isEnabled && driverValue === 'windows_queue';
        const usesNetwork = isEnabled && driverValue === 'escpos_red';

        if (driver instanceof HTMLSelectElement) driver.disabled = !isEnabled;
        if (printerWidth instanceof HTMLSelectElement) printerWidth.disabled = !isEnabled;
        if (template instanceof HTMLSelectElement) template.disabled = !isEnabled;
        if (cashCloseTemplate instanceof HTMLSelectElement) cashCloseTemplate.disabled = !isEnabled;
        if (printerName instanceof HTMLInputElement) printerName.disabled = !usesWindowsQueue;
        if (host instanceof HTMLInputElement) host.disabled = !usesNetwork;
        if (port instanceof HTMLInputElement) port.disabled = !usesNetwork;

        syncTemplateOptions();
    };

    const renderInsight = () => {
        const equipo = getEquipo();
        if (!(ui.summary instanceof HTMLElement) || !(ui.insight instanceof HTMLElement)) {
            return;
        }

        if (!equipo) {
            ui.summary.textContent = 'Selecciona un equipo en la columna izquierda para comenzar.';
            ui.insight.textContent = 'Selecciona un equipo para ver aqui el resumen tecnico de impresion.';
            if (ui.techList instanceof HTMLElement) {
                ui.techList.innerHTML = '';
            }
            return;
        }

        ui.summary.innerHTML = `
            <span class="printer-config-selected-chip ${equipo.usa_impresora_termica ? 'is-ready' : 'is-idle'}">
                ${escapeHtml(equipo.usa_impresora_termica ? 'Impresora activa' : 'Impresora desactivada')}
            </span>
            <span>${escapeHtml(equipo.resumen_impresora)}</span>
        `;

        const connectionCopy = !equipo.usa_impresora_termica
            ? 'El POS no intentara imprimir en este equipo.'
            : equipo.impresora_driver === 'escpos_red'
                ? `Se usara ${equipo.impresora_host || 'sin host'}:${equipo.impresora_puerto || 'sin puerto'} en ${equipo.impresora_ancho_mm} mm con plantilla ${getTemplateLabel(equipo.ticket_plantilla_codigo)}.`
                : equipo.impresora_driver === 'windows_queue'
                    ? `El equipo usara la cola ${equipo.impresora_nombre || 'sin nombre'} en ${equipo.impresora_ancho_mm} mm y aplicara ${getTemplateLabel(equipo.ticket_plantilla_codigo)}.`
                    : 'El equipo no tiene un driver termico directo valido.';

        ui.insight.textContent = `${connectionCopy} Cierre: ${getCashCloseTemplateLabel(equipo.cash_close_ticket_plantilla_codigo)} | reporte por defecto: ${equipo.cash_close_report_mode_label}.`;

        if (ui.techList instanceof HTMLElement) {
            const items = Array.isArray(equipo.diagnostico?.items) ? equipo.diagnostico.items : [];
            ui.techList.innerHTML = items.map((item) => {
                const status = trimText(item?.status) || 'info';
                const label = trimText(item?.label) || 'Dato';
                const value = trimText(item?.value) || 'Sin datos';
                return `
                    <div class="printer-tech-item status-${escapeHtml(status)}">
                        <span class="printer-tech-item-label">${escapeHtml(label)}</span>
                        <strong class="printer-tech-item-value">${escapeHtml(value)}</strong>
                    </div>
                `;
            }).join('');
        }
    };

    const fillForm = () => {
        if (!(ui.form instanceof HTMLFormElement)) {
            return;
        }

        const equipo = getEquipo();
        if (!(ui.selectedId instanceof HTMLInputElement) || !(ui.title instanceof HTMLElement) || !(ui.meta instanceof HTMLElement)) {
            return;
        }

        if (!equipo) {
            ui.selectedId.value = '';
            ui.title.textContent = 'Selecciona un equipo';
            ui.meta.textContent = 'No hay un equipo activo seleccionado.';
            ui.form.reset();
            syncFieldStates();
            renderInsight();
            return;
        }

        ui.selectedId.value = String(equipo.id);
        ui.title.textContent = equipo.nombre || equipo.codigo || 'Equipo POS';
        ui.meta.textContent = `${equipo.codigo || 'POS'} | ${equipo.sucursal_label}`;

        const assignments = {
            usa_impresora_termica: equipo.usa_impresora_termica,
            impresora_driver: equipo.impresora_driver,
            impresora_ancho_mm: equipo.impresora_ancho_mm,
            ticket_plantilla_codigo: equipo.ticket_plantilla_codigo,
            cash_close_ticket_plantilla_codigo: equipo.cash_close_ticket_plantilla_codigo,
            cash_close_report_mode: equipo.cash_close_report_mode,
            impresora_nombre: equipo.impresora_nombre,
            impresora_host: equipo.impresora_host,
            impresora_puerto: equipo.impresora_puerto || '',
        };

        Object.entries(assignments).forEach(([name, value]) => {
            const field = ui.form.elements.namedItem(name);
            if (field instanceof HTMLInputElement && field.type === 'checkbox') {
                field.checked = Boolean(value);
                return;
            }
            if (field instanceof HTMLInputElement || field instanceof HTMLSelectElement) {
                field.value = String(value ?? '');
            }
        });
        const closePrint = ui.form.elements.namedItem('cash_close_auto_print');
        if (closePrint instanceof HTMLInputElement) {
            closePrint.checked = Boolean(equipo.cash_close_auto_print);
        }

        clearInvalid();
        syncFieldStates();
        renderInsight();
    };

    const selectEquipo = (equipoId) => {
        state.selectedId = equipoId;
        renderList();
        fillForm();
    };

    const validateForm = () => {
        if (!(ui.form instanceof HTMLFormElement)) {
            return true;
        }

        const enabled = ui.form.elements.namedItem('usa_impresora_termica');
        const driver = ui.form.elements.namedItem('impresora_driver');
        const printerWidth = ui.form.elements.namedItem('impresora_ancho_mm');
        const template = ui.form.elements.namedItem('ticket_plantilla_codigo');
        const cashCloseTemplate = ui.form.elements.namedItem('cash_close_ticket_plantilla_codigo');
        const printerName = ui.form.elements.namedItem('impresora_nombre');
        const host = ui.form.elements.namedItem('impresora_host');
        const port = ui.form.elements.namedItem('impresora_puerto');
        const reportMode = ui.form.elements.namedItem('cash_close_report_mode');

        const isEnabled = enabled instanceof HTMLInputElement ? enabled.checked : false;
        if (!isEnabled) {
            return false;
        }

        if (!(driver instanceof HTMLSelectElement) || trimText(driver.value) === '') {
            return setInvalid('impresora_driver', 'Debes seleccionar el tipo de impresora o conexion.');
        }
        if (!(template instanceof HTMLSelectElement) || trimText(template.value) === '') {
            return setInvalid('ticket_plantilla_codigo', 'Debes seleccionar la plantilla de ticket para el equipo.');
        }
        if (!(printerWidth instanceof HTMLSelectElement) || !['58', '80'].includes(trimText(printerWidth.value))) {
            return setInvalid('impresora_ancho_mm', 'Debes indicar el ancho fisico de la impresora.');
        }
        const width = trimText(printerWidth.value) === '80' ? 80 : 58;
        const saleTemplate = state.templates.find((item) => trimText(item.codigo) === trimText(template.value));
        if (saleTemplate && toInteger(saleTemplate.ancho_mm, 58) !== width) {
            return setInvalid('ticket_plantilla_codigo', 'La plantilla de venta no coincide con el ancho fisico configurado.');
        }
        if (cashCloseTemplate instanceof HTMLSelectElement && trimText(cashCloseTemplate.value) !== '') {
            const templateClose = state.cashCloseTemplates.find((item) => trimText(item.codigo) === trimText(cashCloseTemplate.value));
            if (templateClose && toInteger(templateClose.ancho_mm, 58) !== width) {
                return setInvalid('cash_close_ticket_plantilla_codigo', 'La plantilla de cierre no coincide con el ancho fisico configurado.');
            }
        }
        if (driver.value === 'windows_queue' && (!(printerName instanceof HTMLInputElement) || trimText(printerName.value) === '')) {
            return setInvalid('impresora_nombre', 'Indica el nombre de la cola o impresora instalada en el equipo.');
        }
        if (driver.value === 'escpos_red' && (!(host instanceof HTMLInputElement) || trimText(host.value) === '')) {
            return setInvalid('impresora_host', 'Indica la IP o host de la impresora ESC/POS.');
        }
        if (driver.value === 'escpos_red') {
            if (!(port instanceof HTMLInputElement) || trimText(port.value) === '') {
                return setInvalid('impresora_puerto', 'Indica el puerto TCP de la impresora ESC/POS.');
            }
            const numericPort = toInteger(port.value, 0);
            if (numericPort <= 0 || numericPort > 65535) {
                return setInvalid('impresora_puerto', 'El puerto de impresora debe estar entre 1 y 65535.');
            }
        }
        if (reportMode instanceof HTMLSelectElement && !Object.prototype.hasOwnProperty.call(CASH_CLOSE_REPORT_LABELS, trimText(reportMode.value) || 'none')) {
            return setInvalid('cash_close_report_mode', 'El modo de reporte de cierre no es valido.');
        }

        return false;
    };

    const buildActionUrl = (template, equipoId) => String(template || '').replace('__id__', encodeURIComponent(String(equipoId)));

    const saveConfiguration = async (busyMode = 'save') => {
        if (!(ui.form instanceof HTMLFormElement)) {
            return null;
        }
        const equipo = getEquipo();
        if (!equipo) {
            notify('warning', 'Selecciona un equipo antes de guardar.');
            return null;
        }

        clearInvalid();
        if (validateForm()) {
            return null;
        }

        setBusy(true, busyMode);

        const formData = new FormData(ui.form);
        formData.append('_method', 'PUT');
        if (!formData.has('usa_impresora_termica')) {
            formData.append('usa_impresora_termica', '0');
        } else {
            formData.set('usa_impresora_termica', '1');
        }
        if (!formData.has('cash_close_auto_print')) {
            formData.append('cash_close_auto_print', '0');
        } else {
            formData.set('cash_close_auto_print', '1');
        }

        try {
            const response = await fetch(
                buildActionUrl(printerConfigRoot.dataset.updateUrlTemplate || '', equipo.id),
                {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: formData,
                }
            );

            const payload = await response.json().catch(() => ({}));
            if (response.status === 422) {
                const errors = payload?.errors || {};
                const firstField = Object.keys(errors)[0];
                if (firstField) {
                    setInvalid(firstField, Array.isArray(errors[firstField]) ? errors[firstField][0] : String(errors[firstField]));
                    return null;
                }
                notify('warning', String(payload?.message || 'No se pudo guardar la impresora.'));
                return null;
            }

            if (!response.ok || payload?.ok === false) {
                throw new Error(String(payload?.message || 'No se pudo guardar la configuracion de impresora.'));
            }

            const updated = normalizeEquipo(payload?.data || {});
            state.equipos = state.equipos.map((item) => (item.id === updated.id ? updated : item));
            selectEquipo(updated.id);
            if (busyMode === 'save') {
                notify('success', String(payload?.message || 'Configuracion de impresora actualizada.'));
            }
            return updated;
        } catch (error) {
            notify('error', error instanceof Error ? error.message : 'No se pudo guardar la configuracion de impresora.');
            return null;
        } finally {
            setBusy(false, busyMode);
        }
    };

    const runTestPrint = async () => {
        const equipo = getEquipo();
        if (!equipo) {
            notify('warning', 'Selecciona un equipo antes de probar impresion.');
            return;
        }

        const updated = await saveConfiguration('test');
        if (!updated) {
            return;
        }

        setBusy(true, 'test');
        try {
            const response = await fetch(buildActionUrl(printerConfigRoot.dataset.testUrlTemplate || '', updated.id), {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const payload = await response.json().catch(() => ({}));
            const printing = payload?.data?.printing || null;

            if (!response.ok || payload?.ok === false || !printing) {
                throw new Error(String(payload?.message || 'No se pudo procesar la prueba de impresion.'));
            }

            if (printing.requires_client && printing.url) {
                openBrowserPrintFrame(String(printing.url), `printer-config-test-${updated.id}`);
                notify('info', String(payload?.message || printing?.message || 'Se abrio la impresion local de prueba en este navegador.'));
                return;
            }

            if (printing.requires_client) {
                throw new Error('La prueba requiere impresion local en el navegador, pero no devolvio una URL valida.');
            }

            notify('success', String(payload?.message || 'Prueba de impresion enviada.'));
        } catch (error) {
            notify('error', error instanceof Error ? error.message : 'No se pudo procesar la prueba de impresion.');
        } finally {
            setBusy(false, 'test');
        }
    };

    const submitForm = async (event) => {
        event.preventDefault();
        await saveConfiguration('save');
    };

    if (ui.search instanceof HTMLInputElement) {
        ui.search.addEventListener('input', () => {
            state.query = ui.search.value;
            renderList();
        });
    }

    if (ui.list instanceof HTMLElement) {
        ui.list.addEventListener('click', (event) => {
            const target = event.target instanceof Element ? event.target.closest('[data-equipo-id]') : null;
            if (!(target instanceof HTMLElement)) {
                return;
            }
            const equipoId = toInteger(target.dataset.equipoId, 0);
            if (equipoId > 0) {
                selectEquipo(equipoId);
            }
        });
    }

    if (ui.form instanceof HTMLFormElement) {
        ui.form.addEventListener('submit', submitForm);
        ui.form.addEventListener('change', syncFieldStates);
        ui.form.addEventListener('input', () => {
            clearInvalid();
            syncFieldStates();
        });
    }

    if (ui.test instanceof HTMLButtonElement) {
        ui.test.addEventListener('click', () => {
            void runTestPrint();
        });
    }

    printerConfigRoot.querySelectorAll('input[type="number"]').forEach((input) => {
        input.setAttribute('data-no-auto-clear', '1');
    });

    initTooltips();
    renderList();
    fillForm();
}

};

initConfiguracionImpresorasPosModule(document);
window.addEventListener('bis:app-content-mounted', (event) => {
    const scope = event?.detail?.root instanceof HTMLElement ? event.detail.root : document;
    initConfiguracionImpresorasPosModule(scope);
});

