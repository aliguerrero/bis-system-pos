const initConfiguracionTicketsTermicosModule = (scope = document) => {
    const root = scope.querySelector('#ticket-thermal-config-app');

if (root) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const bootstrapNode = document.getElementById('ticket-thermal-config-bootstrap');

    const parseBootstrap = () => {
        if (!(bootstrapNode instanceof HTMLScriptElement)) {
            return {};
        }

        try {
            return JSON.parse(bootstrapNode.textContent || '{}');
        } catch {
            return {};
        }
    };

    const cloneData = (value) => JSON.parse(JSON.stringify(value ?? null));
    const rawBootstrap = parseBootstrap();

    const TEXT_PRESET_DEFAULTS = {
        compacto: { base: 10, title: 13, lineHeight: 1.22 },
        normal: { base: 11, title: 15, lineHeight: 1.28 },
        grande: { base: 12, title: 17, lineHeight: 1.34 },
    };

    const LOGO_LIMITS = {
        58: { min: 48, max: 320, fallback: 132 },
        80: { min: 48, max: 500, fallback: 168 },
    };

    const QR_LIMITS = {
        58: { min: 72, max: 260, fallback: 96 },
        80: { min: 72, max: 360, fallback: 112 },
    };

    const escapeHtml = (value) =>
        String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');

    const trimText = (value) => String(value ?? '').trim();
    const toInteger = (value, fallback = 0) => {
        const parsed = Number.parseInt(String(value ?? ''), 10);
        return Number.isFinite(parsed) ? parsed : fallback;
    };
    const toDecimal = (value, fallback = 0) => {
        const parsed = Number.parseFloat(String(value ?? '').replace(',', '.'));
        return Number.isFinite(parsed) ? parsed : fallback;
    };
    const clampNumber = (value, min, max) => Math.max(min, Math.min(max, value));
    const toBoolean = (value, fallback = false) => {
        if (typeof value === 'boolean') {
            return value;
        }
        if (typeof value === 'number') {
            return value !== 0;
        }

        const normalized = trimText(value).toLowerCase();
        if (normalized === '') {
            return fallback;
        }

        return ['1', 'true', 'on', 'si', 'yes'].includes(normalized);
    };

    const alerts = () => window.BISAlerts || null;
    const notify = (type, message) => {
        const text = trimText(message);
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
        const targetUrl = trimText(url);
        if (targetUrl === '') {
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

    const getPresetValues = (preset, width) => {
        if (Object.prototype.hasOwnProperty.call(TEXT_PRESET_DEFAULTS, preset)) {
            return TEXT_PRESET_DEFAULTS[preset];
        }

        return width <= 58 ? TEXT_PRESET_DEFAULTS.compacto : TEXT_PRESET_DEFAULTS.normal;
    };

    const getLogoLimits = (width) => Number(width) <= 58 ? LOGO_LIMITS[58] : LOGO_LIMITS[80];
    const getQrLimits = (width) => Number(width) <= 58 ? QR_LIMITS[58] : QR_LIMITS[80];

    const buildDefaultTemplateConfig = (width) => {
        const isSmall = Number(width) <= 58;
        const preset = isSmall ? 'compacto' : 'normal';
        const presetValues = getPresetValues(preset, Number(width));

        return {
            impresion: {
                copias: 1,
                auto_imprimir: false,
                abrir_gaveta: false,
                corte_final: true,
                etiqueta_copia: 'COPIA',
            },
            encabezado: {
                mostrar_logo: true,
                alineacion: 'center',
                mostrar_nombre_comercial: true,
                mostrar_razon_social: !isSmall,
                mostrar_documento_fiscal: true,
                mostrar_telefonos: true,
                mostrar_email: false,
                mostrar_sitio_web: false,
                mostrar_direccion: true,
                mostrar_sucursal: true,
                mostrar_fecha_hora: true,
                mostrar_numero_documento: true,
                linea_personalizada: '',
            },
            detalle: {
                mostrar_cliente: true,
                mostrar_cajero: true,
                mostrar_sku: !isSmall,
                mostrar_precio_unitario: true,
                mostrar_descuentos: true,
                mostrar_formas_pago: true,
                mostrar_cambio: true,
                mostrar_impuestos: true,
                mostrar_igtf: true,
                mostrar_totales_alternos: true,
            },
            formato: {
                familia_fuente: 'clean',
                preset_texto: preset,
                tamano_base: presetValues.base,
                tamano_titulo: presetValues.title,
                altura_linea: presetValues.lineHeight,
                densidad: isSmall ? 'compacta' : 'normal',
                estilo_separador: 'guiones',
                logo_ancho_px: isSmall ? 132 : 168,
                escala_logo: 1,
            },
            pie: {
                mostrar_gracias: true,
                mensaje_gracias: 'Gracias por su compra',
                nota_legal: '',
                mostrar_qr: false,
                codigo_tipo: 'qr',
                texto_qr: '',
                tamano_qr: isSmall ? 96 : 112,
                mostrar_linea_corte: true,
                mostrar_etiqueta_copia: false,
            },
        };
    };

    const normalizeCompany = (company) => ({
        id: toInteger(company?.id, 0),
        codigo: trimText(company?.codigo) || 'principal',
        nombre_comercial: trimText(company?.nombre_comercial),
        razon_social: trimText(company?.razon_social),
        documento_fiscal: trimText(company?.documento_fiscal),
        telefono_principal: trimText(company?.telefono_principal),
        telefono_secundario: trimText(company?.telefono_secundario),
        email: trimText(company?.email),
        sitio_web: trimText(company?.sitio_web),
        instagram_url: trimText(company?.instagram_url),
        facebook_url: trimText(company?.facebook_url),
        tiktok_url: trimText(company?.tiktok_url),
        whatsapp_url: trimText(company?.whatsapp_url),
        ciudad: trimText(company?.ciudad),
        estado_region: trimText(company?.estado_region),
        pais: trimText(company?.pais) || 'Venezuela',
        slogan: trimText(company?.slogan),
        direccion_fiscal: trimText(company?.direccion_fiscal),
        activo: !Object.prototype.hasOwnProperty.call(company || {}, 'activo') || toBoolean(company?.activo, true),
        logo_path: trimText(company?.logo_path),
        logo_url: trimText(company?.logo_url),
        logo_data_uri: trimText(company?.logo_data_uri) || null,
    });

    const normalizeTemplate = (template) => {
        const width = toInteger(template?.ancho_mm, 58) <= 58 ? 58 : 80;
        const logoLimits = getLogoLimits(width);
        const qrLimits = getQrLimits(width);
        const baseConfig = buildDefaultTemplateConfig(width);
        const config = {
            impresion: { ...baseConfig.impresion, ...(cloneData(template?.configuracion?.impresion) || {}) },
            encabezado: { ...baseConfig.encabezado, ...(cloneData(template?.configuracion?.encabezado) || {}) },
            detalle: { ...baseConfig.detalle, ...(cloneData(template?.configuracion?.detalle) || {}) },
            formato: { ...baseConfig.formato, ...(cloneData(template?.configuracion?.formato) || {}) },
            pie: { ...baseConfig.pie, ...(cloneData(template?.configuracion?.pie) || {}) },
        };

        const rawPreset = trimText(config.formato.preset_texto);
        const preset = Object.prototype.hasOwnProperty.call(TEXT_PRESET_DEFAULTS, rawPreset)
            ? rawPreset
            : (width <= 58 ? 'compacto' : 'normal');
        const presetValues = getPresetValues(preset, width);
        const baseSize = clampNumber(toInteger(config.formato.tamano_base, presetValues.base), 8, 18);
        const titleSize = clampNumber(toInteger(config.formato.tamano_titulo, presetValues.title), baseSize + 1, 24);
        const lineHeight = clampNumber(toDecimal(config.formato.altura_linea, presetValues.lineHeight), 1.0, 2.0);
        const family = ['mono', 'clean'].includes(trimText(config.formato.familia_fuente))
            ? trimText(config.formato.familia_fuente)
            : 'clean';
        config.formato.preset_texto = preset;
        config.formato.tamano_base = baseSize;
        config.formato.tamano_titulo = titleSize;
        config.formato.altura_linea = Number(lineHeight.toFixed(2));
        config.formato.familia_fuente = family;
        config.formato.logo_ancho_px = clampNumber(
            toInteger(config.formato.logo_ancho_px, logoLimits.fallback),
            logoLimits.min,
            logoLimits.max
        );
        config.formato.escala_logo = 1;
        config.pie.tamano_qr = clampNumber(
            toInteger(config.pie.tamano_qr, qrLimits.fallback),
            qrLimits.min,
            qrLimits.max
        );

        return {
            codigo: trimText(template?.codigo) || (width <= 58 ? 'ticket_58mm' : 'ticket_80mm'),
            nombre: trimText(template?.nombre) || `Ticket ${width} mm`,
            ancho_mm: width,
            tipo_impresion: trimText(template?.tipo_impresion) || 'windows_queue',
            activa: !Object.prototype.hasOwnProperty.call(template || {}, 'activa') || toBoolean(template?.activa, true),
            configuracion: config,
        };
    };

    const templateEntries = Object.entries(rawBootstrap?.templates || {}).map(([code, template]) => [
        code,
        normalizeTemplate({ ...template, codigo: code }),
    ]);
    const defaultPanel = trimText(root.dataset.defaultPanel);

    const state = {
        company: normalizeCompany(rawBootstrap?.company || {}),
        templates: Object.fromEntries(templateEntries),
        previewCode: Object.prototype.hasOwnProperty.call(rawBootstrap?.templates || {}, defaultPanel)
            ? defaultPanel
            : templateEntries[0]?.[0] || '',
        previewTimer: null,
        previewRequestId: 0,
    };

    const ui = {
        navButtons: Array.from(root.querySelectorAll('.js-ticket-config-nav-btn')),
        panels: Array.from(root.querySelectorAll('.js-ticket-config-panel')),
        companyForm: root.querySelector('.js-ticket-company-form'),
        companySaveButton: root.querySelector('.js-ticket-company-save'),
        companyLogoInput: root.querySelector('.js-ticket-company-logo'),
        companyClearLogo: root.querySelector('.js-ticket-company-clear-logo'),
        companyLogoPreview: root.querySelector('.js-ticket-company-logo-preview'),
        companyStat: root.querySelector('.js-ticket-company-stat'),
        companySummaryNote: root.querySelector('[data-company-summary-note]'),
        previewWidthButtons: Array.from(root.querySelectorAll('.js-ticket-preview-width')),
        previewMeta: root.querySelector('.js-ticket-preview-meta'),
        previewFrame: root.querySelector('.js-ticket-preview-raster-frame'),
        previewNative: root.querySelector('.js-ticket-preview-native'),
        previewPlaceholder: root.querySelector('.js-ticket-preview-placeholder'),
        templateForms: Array.from(root.querySelectorAll('.js-ticket-template-form')),
    };

    const TEMPLATE_BOOLEAN_FIELDS = [
        'activa',
        'auto_imprimir',
        'abrir_gaveta',
        'corte_final',
        'mostrar_etiqueta_copia',
        'mostrar_logo',
        'mostrar_nombre_comercial',
        'mostrar_razon_social',
        'mostrar_documento_fiscal',
        'mostrar_telefonos',
        'mostrar_email',
        'mostrar_sitio_web',
        'mostrar_direccion',
        'mostrar_sucursal',
        'mostrar_fecha_hora',
        'mostrar_numero_documento',
        'mostrar_cliente',
        'mostrar_cajero',
        'mostrar_sku',
        'mostrar_precio_unitario',
        'mostrar_descuentos',
        'mostrar_formas_pago',
        'mostrar_cambio',
        'mostrar_impuestos',
        'mostrar_igtf',
        'mostrar_totales_alternos',
        'mostrar_gracias',
        'mostrar_qr',
        'mostrar_linea_corte',
    ];

    const getTemplateForm = (code) =>
        ui.templateForms.find((form) => trimText(form.dataset.templateCode) === trimText(code)) || null;

    const initTooltips = () => {
        if (!window.bootstrap?.Tooltip) {
            return;
        }

        root.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((node) => {
            bootstrap.Tooltip.getOrCreateInstance(node);
        });
    };

    const showPreviewPlaceholder = (message, isError = false) => {
        if (!(ui.previewPlaceholder instanceof HTMLElement) || !(ui.previewFrame instanceof HTMLElement)) {
            return;
        }

        ui.previewPlaceholder.innerHTML = `
            <i class="bi ${isError ? 'bi-exclamation-triangle' : 'bi-receipt-cutoff'}" aria-hidden="true"></i>
            <span>${escapeHtml(message)}</span>
        `;
        ui.previewPlaceholder.hidden = false;
        if (ui.previewNative instanceof HTMLElement) {
            ui.previewNative.hidden = true;
            ui.previewNative.innerHTML = '';
        }
        ui.previewFrame.classList.toggle('is-error', isError);
        if (isError) {
            ui.previewFrame.classList.remove('is-loading');
        }
    };

    const setPreviewLoading = (loading) => {
        if (!(ui.previewFrame instanceof HTMLElement)) {
            return;
        }

        ui.previewFrame.classList.toggle('is-loading', loading);
        if (loading) {
            showPreviewPlaceholder('Generando vista previa termica...');
        }
    };

    const renderCompanyLogoPreview = (company) => {
        if (!(ui.companyLogoPreview instanceof HTMLElement)) {
            return;
        }

        const logoCleared = ui.companyClearLogo instanceof HTMLInputElement ? ui.companyClearLogo.checked : false;
        const logoSource = logoCleared ? '' : (trimText(company.logo_data_uri) || trimText(company.logo_url));
        const companyName = trimText(company.nombre_comercial) || 'Empresa';
        ui.companyLogoPreview.dataset.logoName = companyName;

        if (logoSource !== '') {
            ui.companyLogoPreview.innerHTML = `<img src="${escapeHtml(logoSource)}" alt="Logo de la empresa" class="js-ticket-company-logo-image">`;
            return;
        }

        ui.companyLogoPreview.innerHTML = `<span class="js-ticket-company-logo-fallback">${escapeHtml(companyName.charAt(0).toUpperCase() || 'E')}</span>`;
    };

    const updateCompanySummary = () => {
        const logoCleared = ui.companyClearLogo instanceof HTMLInputElement ? ui.companyClearLogo.checked : false;
        if (ui.companyStat instanceof HTMLElement) {
            ui.companyStat.textContent = trimText(state.company.nombre_comercial) || 'Sin completar';
        }
        if (ui.companySummaryNote instanceof HTMLElement) {
            ui.companySummaryNote.textContent = !logoCleared && (trimText(state.company.logo_data_uri) || trimText(state.company.logo_url))
                ? 'Logo disponible para imprimir en el ticket.'
                : 'Aun no se ha cargado un logo.';
        }
        renderCompanyLogoPreview(state.company);
    };

    const updateTemplateSummary = (template) => {
        const stat = root.querySelector(`[data-template-stat="${template.codigo}"]`);
        if (stat instanceof HTMLElement) {
            stat.textContent = template.activa ? 'Activa' : 'Inactiva';
        }
    };

    const clearInvalid = (scope) => {
        if (!(scope instanceof HTMLElement)) {
            return;
        }
        scope.querySelectorAll('.is-invalid').forEach((node) => node.classList.remove('is-invalid'));
    };

    const markInvalidField = (form, fieldName, message) => {
        if (!(form instanceof HTMLFormElement)) {
            notify('warning', message);
            return;
        }

        const field = form.elements.namedItem(fieldName);
        if (field instanceof HTMLElement) {
            field.classList.add('is-invalid');
            field.focus();
        }
        notify('warning', message);
    };

    const setCompanyBusy = (busy) => {
        if (!(ui.companySaveButton instanceof HTMLButtonElement)) {
            return;
        }

        if (!ui.companySaveButton.dataset.defaultLabel) {
            ui.companySaveButton.dataset.defaultLabel = ui.companySaveButton.innerHTML;
        }
        ui.companySaveButton.disabled = busy;
        ui.companySaveButton.innerHTML = busy
            ? '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Guardando empresa...'
            : ui.companySaveButton.dataset.defaultLabel;
    };

    const setTemplateBusy = (form, busy, mode) => {
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const saveButton = form.querySelector('.js-ticket-template-save');
        const testButton = form.querySelector('.js-ticket-template-test');

        if (saveButton instanceof HTMLButtonElement) {
            if (!saveButton.dataset.defaultLabel) {
                saveButton.dataset.defaultLabel = saveButton.innerHTML;
            }
            saveButton.disabled = busy;
            saveButton.innerHTML = busy && mode === 'save'
                ? '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Guardando...'
                : saveButton.dataset.defaultLabel;
        }

        if (testButton instanceof HTMLButtonElement) {
            if (!testButton.dataset.defaultLabel) {
                testButton.dataset.defaultLabel = testButton.innerHTML;
            }
            testButton.disabled = busy;
            testButton.innerHTML = busy && mode === 'test'
                ? '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Imprimiendo...'
                : testButton.dataset.defaultLabel;
        }
    };

    const getCompanyDraft = () => {
        if (!(ui.companyForm instanceof HTMLFormElement)) {
            return cloneData(state.company);
        }

        const getValue = (name) => {
            const field = ui.companyForm.elements.namedItem(name);
            return field instanceof HTMLInputElement || field instanceof HTMLTextAreaElement ? trimText(field.value) : '';
        };

        const clearLogo = ui.companyClearLogo instanceof HTMLInputElement ? ui.companyClearLogo.checked : false;

        return {
            ...cloneData(state.company),
            nombre_comercial: getValue('nombre_comercial'),
            razon_social: getValue('razon_social'),
            documento_fiscal: getValue('documento_fiscal'),
            telefono_principal: getValue('telefono_principal'),
            telefono_secundario: getValue('telefono_secundario'),
            email: getValue('email'),
            sitio_web: getValue('sitio_web'),
            instagram_url: getValue('instagram_url'),
            facebook_url: getValue('facebook_url'),
            tiktok_url: getValue('tiktok_url'),
            whatsapp_url: getValue('whatsapp_url'),
            ciudad: getValue('ciudad'),
            estado_region: getValue('estado_region'),
            pais: getValue('pais') || 'Venezuela',
            slogan: getValue('slogan'),
            direccion_fiscal: getValue('direccion_fiscal'),
            logo_cleared: clearLogo,
            logo_data_uri: clearLogo ? null : state.company.logo_data_uri,
            logo_url: clearLogo ? '' : state.company.logo_url,
        };
    };

    const applyCompanyToForm = (company) => {
        if (!(ui.companyForm instanceof HTMLFormElement)) {
            return;
        }

        const fields = {
            nombre_comercial: company.nombre_comercial,
            razon_social: company.razon_social,
            documento_fiscal: company.documento_fiscal,
            telefono_principal: company.telefono_principal,
            telefono_secundario: company.telefono_secundario,
            email: company.email,
            sitio_web: company.sitio_web,
            instagram_url: company.instagram_url,
            facebook_url: company.facebook_url,
            tiktok_url: company.tiktok_url,
            whatsapp_url: company.whatsapp_url,
            ciudad: company.ciudad,
            estado_region: company.estado_region,
            pais: company.pais,
            slogan: company.slogan,
            direccion_fiscal: company.direccion_fiscal,
        };

        Object.entries(fields).forEach(([name, value]) => {
            const field = ui.companyForm.elements.namedItem(name);
            if (field instanceof HTMLInputElement || field instanceof HTMLTextAreaElement) {
                field.value = String(value ?? '');
            }
        });

        if (ui.companyClearLogo instanceof HTMLInputElement) {
            ui.companyClearLogo.checked = false;
        }
    };

    const applyTemplateToForm = (form, template) => {
        const mapping = {
            nombre: template.nombre,
            tipo_impresion: template.tipo_impresion,
            copias: template.configuracion.impresion.copias,
            etiqueta_copia: template.configuracion.impresion.etiqueta_copia,
            alineacion_encabezado: template.configuracion.encabezado.alineacion,
            linea_personalizada: template.configuracion.encabezado.linea_personalizada,
            familia_fuente: template.configuracion.formato.familia_fuente,
            preset_texto: template.configuracion.formato.preset_texto,
            tamano_base: template.configuracion.formato.tamano_base,
            tamano_titulo: template.configuracion.formato.tamano_titulo,
            altura_linea: template.configuracion.formato.altura_linea,
            densidad: template.configuracion.formato.densidad,
            estilo_separador: template.configuracion.formato.estilo_separador,
            logo_ancho_px: template.configuracion.formato.logo_ancho_px,
            mensaje_gracias: template.configuracion.pie.mensaje_gracias,
            codigo_tipo: template.configuracion.pie.codigo_tipo,
            texto_qr: template.configuracion.pie.texto_qr,
            tamano_qr: template.configuracion.pie.tamano_qr,
            nota_legal: template.configuracion.pie.nota_legal,
        };

        Object.entries(mapping).forEach(([name, value]) => {
            const field = form.elements.namedItem(name);
            if (field instanceof HTMLInputElement || field instanceof HTMLSelectElement || field instanceof HTMLTextAreaElement) {
                field.value = String(value ?? '');
            }
        });

        TEMPLATE_BOOLEAN_FIELDS.forEach((name) => {
            const field = form.elements.namedItem(name);
            if (!(field instanceof HTMLInputElement) || field.type !== 'checkbox') {
                return;
            }

            field.checked = toBoolean(
                name === 'activa'
                    ? template.activa
                    : (
                        template.configuracion.impresion?.[name]
                        ?? template.configuracion.encabezado?.[name]
                        ?? template.configuracion.detalle?.[name]
                        ?? template.configuracion.pie?.[name]
                        ?? false
                    )
            );
        });
    };

    const getTemplateDraft = (code) => {
        const fallback = cloneData(state.templates[code]);
        const form = getTemplateForm(code);
        if (!(form instanceof HTMLFormElement) || !fallback) {
            return fallback;
        }

        const valueOf = (name) => {
            const field = form.elements.namedItem(name);
            if (field instanceof HTMLInputElement) {
                return field.type === 'checkbox' ? field.checked : trimText(field.value);
            }
            if (field instanceof HTMLSelectElement || field instanceof HTMLTextAreaElement) {
                return trimText(field.value);
            }

            return '';
        };

        const logoLimits = getLogoLimits(fallback.ancho_mm);
        const qrLimits = getQrLimits(fallback.ancho_mm);
        const presetCandidate = trimText(valueOf('preset_texto')) || fallback.configuracion.formato.preset_texto;
        const preset = Object.prototype.hasOwnProperty.call(TEXT_PRESET_DEFAULTS, presetCandidate)
            ? presetCandidate
            : (fallback.ancho_mm <= 58 ? 'compacto' : 'normal');
        const presetValues = getPresetValues(preset, fallback.ancho_mm);
        const baseSize = clampNumber(
            toInteger(valueOf('tamano_base'), toInteger(fallback.configuracion.formato.tamano_base, presetValues.base)),
            8,
            18
        );
        const titleSize = clampNumber(
            toInteger(valueOf('tamano_titulo'), toInteger(fallback.configuracion.formato.tamano_titulo, presetValues.title)),
            baseSize + 1,
            24
        );
        const lineHeight = clampNumber(
            toDecimal(valueOf('altura_linea'), toDecimal(fallback.configuracion.formato.altura_linea, presetValues.lineHeight)),
            1.0,
            2.0
        );
        const familyCandidate = trimText(valueOf('familia_fuente')) || trimText(fallback.configuracion.formato.familia_fuente);
        const family = ['mono', 'clean'].includes(familyCandidate) ? familyCandidate : 'clean';

        return {
            ...fallback,
            nombre: trimText(valueOf('nombre')) || fallback.nombre,
            tipo_impresion: trimText(valueOf('tipo_impresion')) || fallback.tipo_impresion,
            activa: Boolean(valueOf('activa')),
            configuracion: {
                impresion: {
                    ...fallback.configuracion.impresion,
                    copias: Math.max(1, Math.min(5, toInteger(valueOf('copias'), fallback.configuracion.impresion.copias))),
                    auto_imprimir: Boolean(valueOf('auto_imprimir')),
                    abrir_gaveta: Boolean(valueOf('abrir_gaveta')),
                    corte_final: Boolean(valueOf('corte_final')),
                    etiqueta_copia: trimText(valueOf('etiqueta_copia')),
                },
                encabezado: {
                    ...fallback.configuracion.encabezado,
                    mostrar_logo: Boolean(valueOf('mostrar_logo')),
                    alineacion: trimText(valueOf('alineacion_encabezado')) || fallback.configuracion.encabezado.alineacion,
                    mostrar_nombre_comercial: Boolean(valueOf('mostrar_nombre_comercial')),
                    mostrar_razon_social: Boolean(valueOf('mostrar_razon_social')),
                    mostrar_documento_fiscal: Boolean(valueOf('mostrar_documento_fiscal')),
                    mostrar_telefonos: Boolean(valueOf('mostrar_telefonos')),
                    mostrar_email: Boolean(valueOf('mostrar_email')),
                    mostrar_sitio_web: Boolean(valueOf('mostrar_sitio_web')),
                    mostrar_direccion: Boolean(valueOf('mostrar_direccion')),
                    mostrar_sucursal: Boolean(valueOf('mostrar_sucursal')),
                    mostrar_fecha_hora: Boolean(valueOf('mostrar_fecha_hora')),
                    mostrar_numero_documento: Boolean(valueOf('mostrar_numero_documento')),
                    linea_personalizada: trimText(valueOf('linea_personalizada')),
                },
                detalle: {
                    ...fallback.configuracion.detalle,
                    mostrar_cliente: Boolean(valueOf('mostrar_cliente')),
                    mostrar_cajero: Boolean(valueOf('mostrar_cajero')),
                    mostrar_sku: Boolean(valueOf('mostrar_sku')),
                    mostrar_precio_unitario: Boolean(valueOf('mostrar_precio_unitario')),
                    mostrar_descuentos: Boolean(valueOf('mostrar_descuentos')),
                    mostrar_formas_pago: Boolean(valueOf('mostrar_formas_pago')),
                    mostrar_cambio: Boolean(valueOf('mostrar_cambio')),
                    mostrar_impuestos: Boolean(valueOf('mostrar_impuestos')),
                    mostrar_igtf: Boolean(valueOf('mostrar_igtf')),
                    mostrar_totales_alternos: Boolean(valueOf('mostrar_totales_alternos')),
                },
                formato: {
                    ...fallback.configuracion.formato,
                    familia_fuente: family,
                    preset_texto: preset,
                    tamano_base: baseSize,
                    tamano_titulo: titleSize,
                    altura_linea: Number(lineHeight.toFixed(2)),
                    densidad: trimText(valueOf('densidad')) || fallback.configuracion.formato.densidad,
                    estilo_separador: trimText(valueOf('estilo_separador')) || fallback.configuracion.formato.estilo_separador,
                    logo_ancho_px: clampNumber(
                        toInteger(valueOf('logo_ancho_px'), fallback.configuracion.formato.logo_ancho_px),
                        logoLimits.min,
                        logoLimits.max
                    ),
                    escala_logo: 1,
                },
                pie: {
                    ...fallback.configuracion.pie,
                    mostrar_gracias: Boolean(valueOf('mostrar_gracias')),
                    mensaje_gracias: trimText(valueOf('mensaje_gracias')),
                    nota_legal: trimText(valueOf('nota_legal')),
                    mostrar_qr: Boolean(valueOf('mostrar_qr')),
                    codigo_tipo: trimText(valueOf('codigo_tipo')) || fallback.configuracion.pie.codigo_tipo,
                    texto_qr: trimText(valueOf('texto_qr')),
                    tamano_qr: clampNumber(
                        toInteger(valueOf('tamano_qr'), fallback.configuracion.pie.tamano_qr),
                        qrLimits.min,
                        qrLimits.max
                    ),
                    mostrar_linea_corte: Boolean(valueOf('mostrar_linea_corte')),
                    mostrar_etiqueta_copia: Boolean(valueOf('mostrar_etiqueta_copia')),
                },
            },
        };
    };

    const buildPreviewMeta = (template, preview) => {
        if (!(ui.previewMeta instanceof HTMLElement) || !template) {
            return;
        }

        const chips = [
            `${template.ancho_mm} mm`,
            `Preset ${template.configuracion.formato.preset_texto}`,
            template.configuracion.formato.familia_fuente === 'clean' ? 'Fuente limpia' : 'Mono recibo',
            `Base ${template.configuracion.formato.tamano_base}`,
            `Interlineado ${template.configuracion.formato.altura_linea}`,
            `Densidad ${template.configuracion.formato.densidad}`,
            `Logo ${template.configuracion.formato.logo_ancho_px}px`,
            template.configuracion.pie.mostrar_qr
                ? (template.configuracion.pie.codigo_tipo === 'barcode' ? 'Codigo de barras' : 'QR')
                : 'Sin codigo escaneable',
        ];

        if (preview?.columns) {
            chips.push(`${preview.columns} columnas`);
        }

        if (preview?.font_mode) {
            chips.push(preview.font_mode === 'clean' ? 'FONT_A' : 'FONT_B');
        }

        ui.previewMeta.innerHTML = chips.map((chip) => `<span class="ticket-preview-meta-chip">${escapeHtml(chip)}</span>`).join('');
    };

    const setPreviewCode = (code) => {
        if (!code || !Object.prototype.hasOwnProperty.call(state.templates, code)) {
            return;
        }

        state.previewCode = code;
        ui.previewWidthButtons.forEach((button) => {
            button.classList.toggle('is-active', trimText(button.dataset.templateCode) === code);
        });
    };

    const refreshPreview = async () => {
        const code = state.previewCode;
        const template = getTemplateDraft(code);
        if (!template) {
            showPreviewPlaceholder('Selecciona una plantilla para ver la vista previa.', true);
            return;
        }

        const requestId = ++state.previewRequestId;
        setPreviewLoading(true);

        try {
            const response = await fetch(
                String(root.dataset.templatePreviewNativeUrlTemplate || '').replace('__code__', encodeURIComponent(code)),
                {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        company: getCompanyDraft(),
                        template,
                    }),
                }
            );
            const payload = await response.json().catch(() => ({}));
            if (requestId !== state.previewRequestId) {
                return;
            }

            if (!response.ok || payload?.ok === false || !trimText(payload?.data?.html)) {
                throw new Error(String(payload?.message || 'No se pudo generar la vista previa termica.'));
            }

            if (ui.previewNative instanceof HTMLElement) {
                ui.previewNative.innerHTML = String(payload.data.html);
                ui.previewNative.hidden = false;
            }
            if (ui.previewPlaceholder instanceof HTMLElement) {
                ui.previewPlaceholder.hidden = true;
            }
            if (ui.previewFrame instanceof HTMLElement) {
                ui.previewFrame.classList.remove('is-error', 'is-loading');
                ui.previewFrame.dataset.paperWidth = String(payload.data.paper_width_mm || payload.data.width_mm || template.ancho_mm || 58);
            }

            buildPreviewMeta(template, payload.data);
        } catch (error) {
            console.error(error);
            if (requestId !== state.previewRequestId) {
                return;
            }
            showPreviewPlaceholder('No se pudo generar la vista previa termica.', true);
            buildPreviewMeta(template, null);
        }
    };

    const schedulePreview = (delay = 180) => {
        if (state.previewTimer !== null) {
            window.clearTimeout(state.previewTimer);
        }

        state.previewTimer = window.setTimeout(() => {
            state.previewTimer = null;
            void refreshPreview();
        }, delay);
    };

    const activatePanel = (panelCode) => {
        ui.navButtons.forEach((button) => {
            button.classList.toggle('is-active', trimText(button.dataset.panel) === panelCode);
        });
        ui.panels.forEach((panel) => {
            panel.classList.toggle('is-active', trimText(panel.dataset.panel) === panelCode);
        });

        if (Object.prototype.hasOwnProperty.call(state.templates, panelCode)) {
            setPreviewCode(panelCode);
            schedulePreview(40);
        }
    };

    const activateTemplateTab = (form, tabCode) => {
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        form.querySelectorAll('.js-ticket-template-tab-btn').forEach((button) => {
            button.classList.toggle('is-active', trimText(button.dataset.templateTabTarget) === tabCode);
        });
        form.querySelectorAll('.js-ticket-template-tab-panel').forEach((panel) => {
            panel.classList.toggle('is-active', trimText(panel.dataset.templateTab) === tabCode);
        });
    };

    const validateCompanyForm = () => {
        if (!(ui.companyForm instanceof HTMLFormElement)) {
            return false;
        }

        const isHttpUrl = (value) => {
            try {
                const parsed = new URL(String(value || '').trim());
                return parsed.protocol === 'http:' || parsed.protocol === 'https:';
            } catch {
                return false;
            }
        };

        clearInvalid(ui.companyForm);
        const nombre = ui.companyForm.elements.namedItem('nombre_comercial');
        if (!(nombre instanceof HTMLInputElement) || trimText(nombre.value) === '') {
            markInvalidField(ui.companyForm, 'nombre_comercial', 'Debes indicar el nombre comercial de la empresa.');
            return true;
        }

        const email = ui.companyForm.elements.namedItem('email');
        if (email instanceof HTMLInputElement && trimText(email.value) !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(trimText(email.value))) {
            markInvalidField(ui.companyForm, 'email', 'El correo de la empresa no tiene un formato valido.');
            return true;
        }

        const sitioWeb = ui.companyForm.elements.namedItem('sitio_web');
        if (sitioWeb instanceof HTMLInputElement && trimText(sitioWeb.value) !== '' && !isHttpUrl(sitioWeb.value)) {
            markInvalidField(ui.companyForm, 'sitio_web', 'El sitio web debe iniciar con http:// o https://.');
            return true;
        }

        const socialUrlFields = [
            { name: 'instagram_url', label: 'Instagram' },
            { name: 'facebook_url', label: 'Facebook' },
            { name: 'tiktok_url', label: 'TikTok' },
        ];
        for (const socialField of socialUrlFields) {
            const field = ui.companyForm.elements.namedItem(socialField.name);
            if (!(field instanceof HTMLInputElement)) {
                continue;
            }
            const value = trimText(field.value);
            if (value !== '' && !isHttpUrl(value)) {
                markInvalidField(ui.companyForm, socialField.name, `${socialField.label} debe iniciar con http:// o https://.`);
                return true;
            }
        }

        const whatsapp = ui.companyForm.elements.namedItem('whatsapp_url');
        if (whatsapp instanceof HTMLInputElement) {
            const value = trimText(whatsapp.value);
            const isPhoneLike = /^[+0-9\s().-]{7,25}$/.test(value);
            if (value !== '' && !isHttpUrl(value) && !isPhoneLike) {
                markInvalidField(ui.companyForm, 'whatsapp_url', 'WhatsApp debe ser un numero o un enlace valido.');
                return true;
            }
        }

        return false;
    };

    const validateTemplateForm = (form) => {
        if (!(form instanceof HTMLFormElement)) {
            return false;
        }

        const width = trimText(form.dataset.templateCode) === 'ticket_80mm' ? 80 : 58;
        const logoLimits = getLogoLimits(width);
        const qrLimits = getQrLimits(width);
        clearInvalid(form);
        const name = form.elements.namedItem('nombre');
        if (!(name instanceof HTMLInputElement) || trimText(name.value) === '') {
            markInvalidField(form, 'nombre', 'La plantilla debe tener un nombre visible.');
            return false;
        }

        const qrSize = form.elements.namedItem('tamano_qr');
        if (qrSize instanceof HTMLInputElement) {
            const numeric = toInteger(qrSize.value, 0);
            if (numeric < qrLimits.min || numeric > qrLimits.max) {
                markInvalidField(form, 'tamano_qr', `El tamano del codigo debe estar entre ${qrLimits.min} y ${qrLimits.max}.`);
                return false;
            }
        }

        const logoWidth = form.elements.namedItem('logo_ancho_px');
        if (logoWidth instanceof HTMLInputElement) {
            const numeric = toInteger(logoWidth.value, 0);
            if (numeric < logoLimits.min || numeric > logoLimits.max) {
                markInvalidField(form, 'logo_ancho_px', `El ancho del logo debe estar entre ${logoLimits.min} y ${logoLimits.max} px.`);
                return false;
            }
        }

        const baseSizeField = form.elements.namedItem('tamano_base');
        if (baseSizeField instanceof HTMLInputElement) {
            const numeric = toInteger(baseSizeField.value, 0);
            if (numeric < 8 || numeric > 18) {
                markInvalidField(form, 'tamano_base', 'La letra base debe estar entre 8 y 18.');
                return false;
            }
        }

        const titleSizeField = form.elements.namedItem('tamano_titulo');
        if (titleSizeField instanceof HTMLInputElement) {
            const baseNumeric = baseSizeField instanceof HTMLInputElement ? toInteger(baseSizeField.value, 11) : 11;
            const numeric = toInteger(titleSizeField.value, 0);
            if (numeric < (baseNumeric + 1) || numeric > 24) {
                markInvalidField(form, 'tamano_titulo', `El titulo debe estar entre ${baseNumeric + 1} y 24.`);
                return false;
            }
        }

        const lineHeightField = form.elements.namedItem('altura_linea');
        if (lineHeightField instanceof HTMLInputElement) {
            const numeric = toDecimal(lineHeightField.value, 0);
            if (numeric < 1 || numeric > 2) {
                markInvalidField(form, 'altura_linea', 'El interlineado debe estar entre 1.00 y 2.00.');
                return false;
            }
        }

        return true;
    };

    const saveCompany = async () => {
        if (!(ui.companyForm instanceof HTMLFormElement)) {
            return;
        }

        if (validateCompanyForm()) {
            return;
        }

        setCompanyBusy(true);

        try {
            const formData = new FormData(ui.companyForm);
            if (ui.companyClearLogo instanceof HTMLInputElement) {
                formData.set('limpiar_logo', ui.companyClearLogo.checked ? '1' : '0');
            }

            const response = await fetch(String(root.dataset.companySaveUrl || ''), {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: formData,
            });
            const payload = await response.json().catch(() => ({}));

            if (response.status === 422) {
                const errors = payload?.errors || {};
                const firstField = Object.keys(errors)[0];
                if (firstField) {
                    markInvalidField(ui.companyForm, firstField, Array.isArray(errors[firstField]) ? errors[firstField][0] : String(errors[firstField]));
                    return;
                }
                throw new Error(String(payload?.message || 'No se pudo guardar la empresa.'));
            }

            if (!response.ok || payload?.ok === false) {
                throw new Error(String(payload?.message || 'No se pudo guardar la empresa.'));
            }

            state.company = normalizeCompany(payload?.data || {});
            applyCompanyToForm(state.company);
            updateCompanySummary();
            schedulePreview(40);
            notify('success', String(payload?.message || 'Empresa actualizada.'));
        } catch (error) {
            notify('error', error instanceof Error ? error.message : 'No se pudo guardar la empresa.');
        } finally {
            setCompanyBusy(false);
        }
    };

    const buildTemplateFormData = (form) => {
        const formData = new FormData(form);
        TEMPLATE_BOOLEAN_FIELDS.forEach((name) => {
            formData.delete(name);
        });

        const checkboxFields = Array.from(form.querySelectorAll('input[type="checkbox"][name]'));
        checkboxFields.forEach((field) => {
            if (!(field instanceof HTMLInputElement)) {
                return;
            }

            const fieldName = trimText(field.name);
            if (!fieldName || !TEMPLATE_BOOLEAN_FIELDS.includes(fieldName)) {
                return;
            }

            formData.set(fieldName, field.checked ? '1' : '0');
        });

        return formData;
    };

    const persistTemplate = async (form, mode = 'save') => {
        if (!(form instanceof HTMLFormElement) || !validateTemplateForm(form)) {
            return null;
        }

        const code = trimText(form.dataset.templateCode);
        if (!code) {
            return null;
        }

        setTemplateBusy(form, true, mode);

        try {
            const formData = buildTemplateFormData(form);
            formData.append('_method', 'PUT');
            const response = await fetch(
                String(root.dataset.templateSaveUrlTemplate || '').replace('__code__', encodeURIComponent(code)),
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
                    markInvalidField(form, firstField, Array.isArray(errors[firstField]) ? errors[firstField][0] : String(errors[firstField]));
                    return null;
                }
                throw new Error(String(payload?.message || 'No se pudo guardar la plantilla.'));
            }

            if (!response.ok || payload?.ok === false) {
                throw new Error(String(payload?.message || 'No se pudo guardar la plantilla.'));
            }

            const template = normalizeTemplate(payload?.data || {});
            state.templates[code] = template;
            applyTemplateToForm(form, template);
            updateTemplateSummary(template);
            buildPreviewMeta(template, null);
            schedulePreview(40);
            if (mode === 'save') {
                notify('success', String(payload?.message || 'Plantilla actualizada.'));
            }

            return template;
        } catch (error) {
            notify('error', error instanceof Error ? error.message : 'No se pudo guardar la plantilla.');
            return null;
        } finally {
            setTemplateBusy(form, false, mode);
        }
    };

    const runTemplateTest = async (form) => {
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const code = trimText(form.dataset.templateCode);
        if (!code) {
            return;
        }

        const template = await persistTemplate(form, 'test');
        if (!template) {
            return;
        }

        setTemplateBusy(form, true, 'test');

        try {
            const targetField = form.elements.namedItem('test_target');
            const target = targetField instanceof HTMLSelectElement ? trimText(targetField.value) : '';
            if (target === '') {
                throw new Error('Debes seleccionar un equipo termico compatible para la prueba.');
            }
            const response = await fetch(
                String(root.dataset.templateTestUrlTemplate || '').replace('__code__', encodeURIComponent(code)),
                {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ target }),
                }
            );
            const payload = await response.json().catch(() => ({}));
            const printing = payload?.data?.printing || null;

            if (!response.ok || payload?.ok === false || !printing) {
                throw new Error(String(payload?.message || 'No se pudo procesar la impresion de prueba.'));
            }

            if (printing.requires_client && printing.url) {
                openBrowserPrintFrame(String(printing.url), `ticket-template-test-${code}-${target}`);
                notify('info', String(payload?.message || printing?.message || 'Se abrio la impresion local de prueba en este navegador.'));
                return;
            }

            if (printing.requires_client) {
                throw new Error('La prueba requiere impresion local en el navegador, pero no devolvio una URL valida.');
            }

            notify('success', String(payload?.message || 'Prueba de impresion enviada.'));
        } catch (error) {
            notify('error', error instanceof Error ? error.message : 'No se pudo procesar la impresion de prueba.');
        } finally {
            setTemplateBusy(form, false, 'test');
        }
    };

    const readLogoFile = (file) => new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve(typeof reader.result === 'string' ? reader.result : '');
        reader.onerror = () => reject(new Error('No se pudo leer el logo seleccionado.'));
        reader.readAsDataURL(file);
    });

    if (ui.companyLogoInput instanceof HTMLInputElement) {
        ui.companyLogoInput.addEventListener('change', async () => {
            const file = ui.companyLogoInput.files?.[0] || null;
            if (!file) {
                return;
            }

            try {
                state.company.logo_data_uri = String(await readLogoFile(file));
                if (ui.companyClearLogo instanceof HTMLInputElement) {
                    ui.companyClearLogo.checked = false;
                }
                updateCompanySummary();
                schedulePreview(40);
            } catch (error) {
                notify('error', error instanceof Error ? error.message : 'No se pudo preparar el logo.');
            }
        });
    }

    if (ui.companyClearLogo instanceof HTMLInputElement) {
        ui.companyClearLogo.addEventListener('change', () => {
            if (ui.companyClearLogo.checked) {
                state.company.logo_data_uri = null;
            }
            updateCompanySummary();
            schedulePreview(40);
        });
    }

    if (ui.companyForm instanceof HTMLFormElement) {
        ui.companyForm.addEventListener('submit', (event) => {
            event.preventDefault();
            void saveCompany();
        });
        ui.companyForm.addEventListener('input', () => {
            clearInvalid(ui.companyForm);
            state.company = { ...state.company, ...getCompanyDraft() };
            updateCompanySummary();
            schedulePreview();
        });
    }

    ui.templateForms.forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            void persistTemplate(form, 'save');
        });

        form.addEventListener('click', (event) => {
            const target = event.target instanceof Element ? event.target.closest('.js-ticket-template-tab-btn, .js-ticket-template-test') : null;
            if (!(target instanceof HTMLElement)) {
                return;
            }

            if (target.classList.contains('js-ticket-template-tab-btn')) {
                activateTemplateTab(form, trimText(target.dataset.templateTabTarget) || 'general');
                return;
            }

            if (target.classList.contains('js-ticket-template-test')) {
                void runTemplateTest(form);
            }
        });

        const syncTemplatePreview = (event) => {
            if (event?.target instanceof HTMLSelectElement && trimText(event.target.name) === 'preset_texto') {
                const code = trimText(form.dataset.templateCode);
                const fallback = state.templates[code];
                const preset = trimText(event.target.value) || (fallback?.configuracion?.formato?.preset_texto || 'normal');
                const values = getPresetValues(preset, fallback?.ancho_mm || 58);
                const baseField = form.elements.namedItem('tamano_base');
                const titleField = form.elements.namedItem('tamano_titulo');
                const lineHeightField = form.elements.namedItem('altura_linea');
                if (baseField instanceof HTMLInputElement) {
                    baseField.value = String(values.base);
                }
                if (titleField instanceof HTMLInputElement) {
                    titleField.value = String(values.title);
                }
                if (lineHeightField instanceof HTMLInputElement) {
                    lineHeightField.value = String(values.lineHeight);
                }
            }

            clearInvalid(form);
            const code = trimText(form.dataset.templateCode);
            setPreviewCode(code);
            buildPreviewMeta(getTemplateDraft(code), null);
            schedulePreview();
        };

        form.addEventListener('input', syncTemplatePreview);
        form.addEventListener('change', syncTemplatePreview);
    });

    ui.navButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const panel = trimText(button.dataset.panel);
            if (panel !== '') {
                activatePanel(panel);
            }
        });
    });

    ui.previewWidthButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const code = trimText(button.dataset.templateCode);
            if (!code) {
                return;
            }

            setPreviewCode(code);
            schedulePreview(20);
        });
    });

    root.querySelectorAll('input[type="number"]').forEach((input) => {
        input.setAttribute('data-no-auto-clear', '1');
    });

    Object.entries(state.templates).forEach(([code, template]) => {
        const form = getTemplateForm(code);
        if (form instanceof HTMLFormElement) {
            applyTemplateToForm(form, template);
        }
        updateTemplateSummary(template);
    });

    applyCompanyToForm(state.company);
    updateCompanySummary();
    activatePanel(defaultPanel || state.previewCode || 'empresa');
    setPreviewCode(state.previewCode);
    initTooltips();
    schedulePreview(20);
}

};

initConfiguracionTicketsTermicosModule(document);
window.addEventListener('bis:app-content-mounted', (event) => {
    const scope = event?.detail?.root instanceof HTMLElement ? event.detail?.root : document;
    initConfiguracionTicketsTermicosModule(scope);
});
