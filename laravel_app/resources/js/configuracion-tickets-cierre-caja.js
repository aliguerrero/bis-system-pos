const initConfiguracionCashCloseTicketsModule = (scope = document) => {
    const root = scope.querySelector('#cash-close-ticket-config-app');

    if (root) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const bootstrapEl = document.getElementById('cash-close-ticket-config-bootstrap');
    const parseBootstrap = () => {
        if (!(bootstrapEl instanceof HTMLScriptElement)) return {};
        try {
            return JSON.parse(bootstrapEl.textContent || '{}');
        } catch {
            return {};
        }
    };

    const rawBootstrap = parseBootstrap();
    const trimText = (value) => String(value ?? '').trim();
    const toInteger = (value, fallback = 0) => {
        const parsed = Number.parseInt(String(value ?? ''), 10);
        return Number.isFinite(parsed) ? parsed : fallback;
    };
    const toNumber = (value, fallback = 0) => {
        const parsed = Number(value);
        return Number.isFinite(parsed) ? parsed : fallback;
    };
    const toBoolean = (value, fallback = false) => {
        if (typeof value === 'boolean') return value;
        if (typeof value === 'number') return value !== 0;
        const normalized = trimText(value).toLowerCase();
        if (normalized === '') return fallback;
        return ['1', 'true', 'si', 'yes', 'on'].includes(normalized);
    };
    const escapeHtml = (value) =>
        String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');

    const alerts = () => window.BISAlerts || null;
    const notify = (type, message) => {
        const text = trimText(message);
        if (text === '') return;
        const api = alerts();
        if (api?.toast) {
            api.toast(type, text);
            return;
        }
        window.alert(text);
    };

    const ALIGNMENTS = rawBootstrap?.uiOptions?.alignments || ['left', 'center', 'right'];
    const FONTS = rawBootstrap?.uiOptions?.fontFamilies || ['mono', 'clean'];
    const DENSITIES = rawBootstrap?.uiOptions?.densities || ['compacta', 'normal', 'amplia'];
    const SEPARATORS = rawBootstrap?.uiOptions?.separatorStyles || ['guiones', 'doble', 'puntos', 'simbolos', 'bloques', 'espacio'];
    const BOOLEAN_FIELDS = [
        'activa',
        'corte_final',
        'mostrar_etiqueta_copia',
        'mostrar_logo',
        'mostrar_nombre_comercial',
        'mostrar_razon_social',
        'mostrar_documento_fiscal',
        'mostrar_sucursal',
        'mostrar_fecha_hora',
        'mostrar_numero_documento',
        'mostrar_usuario_apertura',
        'mostrar_usuario_cierre',
        'mostrar_apertura',
        'mostrar_totales_operacion',
        'mostrar_totales_por_metodo',
        'mostrar_arqueo',
        'mostrar_facturas',
        'mostrar_observaciones',
        'mostrar_diferencia',
        'mostrar_gracias',
        'mostrar_linea_corte',
    ];

    const PREVIEW = {
        closeCode: 'CIE-000051',
        branch: 'Sucursal Principal',
        equipo: 'POS-015 | Caja frontal',
        openedAt: '07/03/2026 08:03 AM',
        closedAt: '07/03/2026 06:17 PM',
        openingUser: 'Mariana Ruiz',
        closingUser: 'Carlos Quintero',
        openingDetails: [
            { name: 'Efectivo Bs', amount: 850, currency: 'VES' },
            { name: 'Efectivo USD', amount: 12, currency: 'USD' },
        ],
        totals: {
            invoices: 19,
            paymentsVes: 104552.8,
            changesVes: 925.4,
            netVes: 103627.4,
            theoreticalVes: 105384.6,
            declaredVes: 105362.2,
            differenceVes: -22.4,
        },
        methods: [
            { name: 'Efectivo Bs', charges: 46850, changes: 925.4, net: 45924.6, currency: 'VES' },
            { name: 'Efectivo USD', charges: 240, changes: 0, net: 240, currency: 'USD' },
            { name: 'Pago movil', charges: 39125.8, changes: 0, net: 39125.8, currency: 'VES' },
        ],
        arqueo: [
            { name: 'Efectivo Bs', theoretical: 46774.6, declared: 46760.1, difference: -14.5, currency: 'VES' },
            { name: 'Efectivo USD', theoretical: 252, declared: 251.9, difference: -0.1, currency: 'USD' },
        ],
        invoices: [
            { doc: 'FAC-000913', customer: 'V-18.442.102 | Andrea Perez', totalVes: 13885.2 },
            { doc: 'FAC-000914', customer: 'J-41222001-7 | Inversiones PM', totalVes: 10250 },
            { doc: 'FAC-000915', customer: 'V-10.522.114 | Luis Perez', totalVes: 9954.6 },
        ],
        openNote: 'Caja recibida sin novedad.',
        closeNote: 'Faltante menor a 25 VES por ajuste de sencillo.',
    };

    const formatter = new Intl.NumberFormat('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const formatMoney = (amount, currency = 'VES') => `${String(currency).trim()} ${formatter.format(toNumber(amount, 0))}`;
    const formatVes = (amount) => formatMoney(amount, 'VES');
    const formatSignedVes = (amount) => `${toNumber(amount, 0) > 0 ? '+' : toNumber(amount, 0) < 0 ? '-' : ''}${formatVes(Math.abs(toNumber(amount, 0)))}`;

    const buildDefaultTemplateConfig = (width) => {
        const isSmall = Number(width) <= 58;
        return {
            impresion: { copias: 1, auto_imprimir: false, abrir_gaveta: false, corte_final: true, etiqueta_copia: 'CIERRE' },
            encabezado: {
                mostrar_logo: true,
                alineacion: 'center',
                mostrar_nombre_comercial: true,
                mostrar_razon_social: !isSmall,
                mostrar_documento_fiscal: true,
                mostrar_telefonos: false,
                mostrar_email: false,
                mostrar_sitio_web: false,
                mostrar_direccion: false,
                mostrar_sucursal: true,
                mostrar_fecha_hora: true,
                mostrar_numero_documento: true,
                linea_personalizada: 'Cierre de caja',
            },
            detalle: {
                mostrar_usuario_apertura: true,
                mostrar_usuario_cierre: true,
                mostrar_apertura: true,
                mostrar_totales_operacion: true,
                mostrar_totales_por_metodo: true,
                mostrar_arqueo: true,
                mostrar_facturas: !isSmall,
                mostrar_observaciones: true,
                mostrar_diferencia: true,
            },
            formato: {
                familia_fuente: 'clean',
                tamano_base: isSmall ? 10 : 11,
                tamano_titulo: isSmall ? 13 : 15,
                altura_linea: isSmall ? 1.22 : 1.28,
                densidad: isSmall ? 'compacta' : 'normal',
                estilo_separador: 'guiones',
                logo_ancho_px: isSmall ? 132 : 168,
                escala_logo: 1,
            },
            pie: {
                mostrar_gracias: false,
                mensaje_gracias: '',
                nota_legal: 'Resumen generado al cerrar la caja.',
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
        nombre_comercial: trimText(company?.nombre_comercial),
        razon_social: trimText(company?.razon_social),
        documento_fiscal: trimText(company?.documento_fiscal),
        logo_url: trimText(company?.logo_url) || null,
    });

    const normalizeTemplate = (template, fallbackCode = '') => {
        const width = toInteger(template?.ancho_mm, fallbackCode.includes('58') ? 58 : 80);
        const logoMax = width <= 58 ? 320 : 500;
        const base = buildDefaultTemplateConfig(width);
        const config = template?.configuracion || {};
        const mergedFormat = { ...base.formato, ...(config.formato || {}) };
        const baseSize = Math.max(8, Math.min(18, toInteger(mergedFormat.tamano_base, base.formato.tamano_base)));
        const titleSize = Math.max(baseSize + 1, Math.min(24, toInteger(mergedFormat.tamano_titulo, base.formato.tamano_titulo)));
        const lineHeight = Math.max(1, Math.min(2, toNumber(mergedFormat.altura_linea, base.formato.altura_linea)));
        const logoWidth = Math.max(48, Math.min(logoMax, toInteger(mergedFormat.logo_ancho_px, base.formato.logo_ancho_px)));
        const family = FONTS.includes(trimText(mergedFormat.familia_fuente)) ? trimText(mergedFormat.familia_fuente) : 'clean';
        return {
            id: toInteger(template?.id, 0),
            codigo: trimText(template?.codigo) || fallbackCode,
            nombre: trimText(template?.nombre) || `Cierre de caja ${width} mm`,
            ancho_mm: width,
            activa: toBoolean(template?.activa, true),
            configuracion: {
                impresion: { ...base.impresion, ...(config.impresion || {}) },
                encabezado: { ...base.encabezado, ...(config.encabezado || {}) },
                detalle: { ...base.detalle, ...(config.detalle || {}) },
                formato: {
                    ...mergedFormat,
                    familia_fuente: family,
                    tamano_base: baseSize,
                    tamano_titulo: titleSize,
                    altura_linea: Number(lineHeight.toFixed(2)),
                    logo_ancho_px: logoWidth,
                    escala_logo: 1,
                },
                pie: { ...base.pie, ...(config.pie || {}) },
            },
        };
    };

    const templates = {};
    Object.entries(rawBootstrap?.templates || {}).forEach(([code, template]) => {
        templates[code] = normalizeTemplate(template, code);
    });

    const templateCodes = Object.keys(templates);
    const fallbackCode = templateCodes.includes('cash_close_80mm') ? 'cash_close_80mm' : (templateCodes[0] || '');
    const state = {
        company: normalizeCompany(rawBootstrap?.company || {}),
        templates,
        activePanel: trimText(root.dataset.defaultPanel) || fallbackCode,
        previewCode: fallbackCode,
    };

    const ui = {
        navButtons: Array.from(root.querySelectorAll('.js-cash-close-config-nav-btn')),
        panels: Array.from(root.querySelectorAll('.js-cash-close-config-panel')),
        previewWidthButtons: Array.from(root.querySelectorAll('.js-cash-close-preview-width')),
        previewMeta: root.querySelector('.js-cash-close-preview-meta'),
        previewPaper: root.querySelector('.js-cash-close-preview-paper'),
        forms: new Map(),
        stats: new Map(),
    };

    root.querySelectorAll('.js-cash-close-template-form').forEach((form) => {
        if (!(form instanceof HTMLFormElement)) return;
        const code = trimText(form.dataset.templateCode);
        if (code !== '') ui.forms.set(code, form);
    });
    root.querySelectorAll('[data-template-stat]').forEach((node) => {
        const code = trimText(node.getAttribute('data-template-stat'));
        if (code !== '') ui.stats.set(code, node);
    });

    const getForm = (code) => ui.forms.get(code) || null;
    const setTemplateTab = (form, targetTab) => {
        if (!(form instanceof HTMLFormElement)) return;
        const next = trimText(targetTab) || 'general';
        form.querySelectorAll('.js-cash-close-template-tab-btn').forEach((button) => {
            button.classList.toggle('is-active', trimText(button.dataset.templateTabTarget) === next);
        });
        form.querySelectorAll('.js-cash-close-template-tab-panel').forEach((panel) => {
            panel.classList.toggle('is-active', trimText(panel.dataset.templateTab) === next);
        });
    };

    const getFieldValue = (form, name) => {
        const field = form?.elements?.namedItem(name);
        return field instanceof HTMLInputElement || field instanceof HTMLSelectElement || field instanceof HTMLTextAreaElement
            ? field.value
            : '';
    };
    const isFieldChecked = (form, name) => {
        const field = form?.elements?.namedItem(name);
        return field instanceof HTMLInputElement ? field.checked : false;
    };

    const collectDraft = (code) => {
        const source = normalizeTemplate(JSON.parse(JSON.stringify(state.templates[code] || {})), code);
        const form = getForm(code);
        if (!(form instanceof HTMLFormElement)) return source;
        const logoMax = source.ancho_mm <= 58 ? 320 : 500;

        source.nombre = trimText(getFieldValue(form, 'nombre')) || source.nombre;
        source.activa = isFieldChecked(form, 'activa');
        source.configuracion.impresion.copias = Math.max(1, Math.min(3, toInteger(getFieldValue(form, 'copias'), source.configuracion.impresion.copias)));
        source.configuracion.impresion.corte_final = isFieldChecked(form, 'corte_final');
        source.configuracion.impresion.etiqueta_copia = trimText(getFieldValue(form, 'etiqueta_copia')) || 'CIERRE';
        source.configuracion.encabezado.alineacion = trimText(getFieldValue(form, 'alineacion_encabezado')) || 'center';
        source.configuracion.encabezado.linea_personalizada = trimText(getFieldValue(form, 'linea_personalizada'));
        source.configuracion.formato.familia_fuente = trimText(getFieldValue(form, 'familia_fuente')) || 'clean';
        source.configuracion.formato.tamano_base = Math.max(8, Math.min(18, toInteger(getFieldValue(form, 'tamano_base'), source.configuracion.formato.tamano_base)));
        source.configuracion.formato.tamano_titulo = Math.max(source.configuracion.formato.tamano_base + 1, Math.min(24, toInteger(getFieldValue(form, 'tamano_titulo'), source.configuracion.formato.tamano_titulo)));
        source.configuracion.formato.altura_linea = Math.max(1, Math.min(2, toNumber(String(getFieldValue(form, 'altura_linea')).replace(',', '.'), source.configuracion.formato.altura_linea)));
        source.configuracion.formato.densidad = trimText(getFieldValue(form, 'densidad')) || 'normal';
        source.configuracion.formato.estilo_separador = trimText(getFieldValue(form, 'estilo_separador')) || 'guiones';
        source.configuracion.formato.logo_ancho_px = Math.max(48, Math.min(logoMax, toInteger(getFieldValue(form, 'logo_ancho_px'), source.configuracion.formato.logo_ancho_px)));
        source.configuracion.formato.escala_logo = 1;
        source.configuracion.pie.mensaje_gracias = trimText(getFieldValue(form, 'mensaje_gracias'));
        source.configuracion.pie.nota_legal = trimText(getFieldValue(form, 'nota_legal'));

        BOOLEAN_FIELDS.forEach((field) => {
            if (Object.prototype.hasOwnProperty.call(source.configuracion.encabezado, field)) source.configuracion.encabezado[field] = isFieldChecked(form, field);
            if (Object.prototype.hasOwnProperty.call(source.configuracion.detalle, field)) source.configuracion.detalle[field] = isFieldChecked(form, field);
            if (Object.prototype.hasOwnProperty.call(source.configuracion.pie, field)) source.configuracion.pie[field] = isFieldChecked(form, field);
        });

        return source;
    };

    const renderSummary = (code) => {
        const template = collectDraft(code);
        const stat = ui.stats.get(code);
        if (stat instanceof HTMLElement) {
            stat.textContent = template.activa ? 'Activa' : 'Inactiva';
        }
        const note = stat?.closest('.ticket-config-stat')?.querySelector('small');
        if (note instanceof HTMLElement) {
            note.textContent = `${template.ancho_mm} mm Â· ${template.configuracion.impresion.copias} copia(s) Â· ${template.configuracion.detalle.mostrar_facturas ? 'con facturas' : 'sin facturas'}`;
        }
    };

    const resolveSeparator = (template) => {
        const length = template.ancho_mm <= 58 ? 28 : 40;
        const style = trimText(template.configuracion.formato.estilo_separador);
        const map = {
            doble: '=',
            puntos: '.',
            simbolos: '*',
            bloques: '#',
            espacio: ' ',
            guiones: '_',
        };
        const char = map[style] || '_';
        return char.repeat(length);
    };

    const buildHeaderLines = (company, template) => {
        const header = template.configuracion.encabezado;
        const lines = [];
        if (header.mostrar_nombre_comercial && trimText(company.nombre_comercial) !== '') lines.push({ type: 'title', value: company.nombre_comercial });
        if (header.mostrar_razon_social && trimText(company.razon_social) !== '') lines.push({ type: 'text', value: company.razon_social });
        if (header.mostrar_documento_fiscal && trimText(company.documento_fiscal) !== '') lines.push({ type: 'text', value: company.documento_fiscal });
        if (trimText(header.linea_personalizada) !== '') lines.push({ type: 'accent', value: header.linea_personalizada });
        return lines;
    };

    const buildPreviewHtml = (company, template) => {
        const header = template.configuracion.encabezado;
        const detail = template.configuracion.detalle;
        const footer = template.configuracion.pie;
        const separator = resolveSeparator(template);
        const logo = header.mostrar_logo && trimText(company.logo_url) !== '' ? company.logo_url : '';
        const fallback = trimText(company.nombre_comercial).slice(0, 1).toUpperCase() || 'E';
        const headerMeta = [
            header.mostrar_sucursal ? PREVIEW.branch : '',
            header.mostrar_fecha_hora ? PREVIEW.closedAt : '',
            header.mostrar_numero_documento ? PREVIEW.closeCode : '',
        ].filter((value) => trimText(value) !== '');

        return `
            <article class="ticket-paper">
                <header class="ticket-paper-header is-${escapeHtml(trimText(header.alineacion) || 'center')}">
                    ${logo !== ''
                        ? `<div class="ticket-paper-logo-wrap"><img src="${escapeHtml(logo)}" alt="Logo" class="ticket-paper-logo" style="width:min(100%, ${escapeHtml(String(template.configuracion.formato.logo_ancho_px || (template.ancho_mm <= 58 ? 132 : 168)))}px);"></div>`
                        : `<div class="ticket-paper-monogram">${escapeHtml(fallback)}</div>`}
                    ${buildHeaderLines(company, template).map((line) => `<div class="${line.type === 'title' ? 'ticket-paper-company' : (line.type === 'accent' ? 'ticket-paper-accent' : 'ticket-paper-line')}">${escapeHtml(line.value)}</div>`).join('')}
                    ${headerMeta.length ? `<div class="ticket-paper-meta-line">${escapeHtml(headerMeta.join(' | '))}</div>` : ''}
                </header>

                <div class="ticket-paper-separator">${escapeHtml(separator)}</div>

                <section class="ticket-paper-section">
                    ${detail.mostrar_usuario_apertura ? `<div class="ticket-paper-kv"><span class="ticket-paper-kv-label">Usr apertura:</span><span class="ticket-paper-kv-value">${escapeHtml(PREVIEW.openingUser)}</span></div>` : ''}
                    ${detail.mostrar_usuario_cierre ? `<div class="ticket-paper-kv"><span class="ticket-paper-kv-label">Usr cierre:</span><span class="ticket-paper-kv-value">${escapeHtml(PREVIEW.closingUser)}</span></div>` : ''}
                    <div class="ticket-paper-kv"><span class="ticket-paper-kv-label">Apertura:</span><span class="ticket-paper-kv-value">${escapeHtml(PREVIEW.openedAt)}</span></div>
                    <div class="ticket-paper-kv"><span class="ticket-paper-kv-label">Cierre:</span><span class="ticket-paper-kv-value">${escapeHtml(PREVIEW.closedAt)}</span></div>
                    ${header.mostrar_sucursal ? `<div class="ticket-paper-kv"><span class="ticket-paper-kv-label">Equipo:</span><span class="ticket-paper-kv-value">${escapeHtml(PREVIEW.equipo)}</span></div>` : ''}
                </section>

                ${detail.mostrar_apertura ? `
                    <div class="ticket-paper-separator">${escapeHtml(separator)}</div>
                    <section class="ticket-paper-section">
                        <div class="ticket-paper-subtitle">Montos de apertura</div>
                        ${PREVIEW.openingDetails.map((row) => `<div class="ticket-paper-row"><span>${escapeHtml(row.name)}</span><strong>${escapeHtml(formatMoney(row.amount, row.currency))}</strong></div>`).join('')}
                    </section>
                ` : ''}

                ${detail.mostrar_totales_operacion ? `
                    <div class="ticket-paper-separator">${escapeHtml(separator)}</div>
                    <section class="ticket-paper-section">
                        <div class="ticket-paper-subtitle">Resumen de operacion</div>
                        <div class="ticket-paper-row"><span>Facturas emitidas</span><strong>${escapeHtml(String(PREVIEW.totals.invoices))}</strong></div>
                        <div class="ticket-paper-row"><span>Cobros VES</span><strong>${escapeHtml(formatVes(PREVIEW.totals.paymentsVes))}</strong></div>
                        <div class="ticket-paper-row"><span>Cambio VES</span><strong>${escapeHtml(formatVes(PREVIEW.totals.changesVes))}</strong></div>
                        <div class="ticket-paper-row is-total"><span>Neto operacion</span><strong>${escapeHtml(formatVes(PREVIEW.totals.netVes))}</strong></div>
                        <div class="ticket-paper-row"><span>Teorico arqueo</span><strong>${escapeHtml(formatVes(PREVIEW.totals.theoreticalVes))}</strong></div>
                        <div class="ticket-paper-row"><span>Declarado</span><strong>${escapeHtml(formatVes(PREVIEW.totals.declaredVes))}</strong></div>
                        ${detail.mostrar_diferencia ? `<div class="ticket-paper-row is-total"><span>Diferencia total</span><strong>${escapeHtml(formatSignedVes(PREVIEW.totals.differenceVes))}</strong></div>` : ''}
                    </section>
                ` : ''}

                ${detail.mostrar_totales_por_metodo ? `
                    <div class="ticket-paper-separator">${escapeHtml(separator)}</div>
                    <section class="ticket-paper-section">
                        <div class="ticket-paper-subtitle">Totales por medio</div>
                        <div class="ticket-paper-items">
                            ${PREVIEW.methods.map((row) => `
                                <article class="ticket-paper-item">
                                    <div class="ticket-paper-item-main">
                                        <span>${escapeHtml(row.name)}</span>
                                        <strong>${escapeHtml(formatMoney(row.net, row.currency))}</strong>
                                    </div>
                                    <div class="ticket-paper-item-meta ${template.ancho_mm <= 58 ? 'is-stack' : ''}">
                                        <span>Cobros ${escapeHtml(formatMoney(row.charges, row.currency))}</span>
                                        <span>Cambio ${escapeHtml(formatMoney(row.changes, row.currency))}</span>
                                    </div>
                                </article>
                            `).join('')}
                        </div>
                    </section>
                ` : ''}

                ${detail.mostrar_arqueo ? `
                    <div class="ticket-paper-separator">${escapeHtml(separator)}</div>
                    <section class="ticket-paper-section">
                        <div class="ticket-paper-subtitle">Arqueo</div>
                        <div class="ticket-paper-items">
                            ${PREVIEW.arqueo.map((row) => `
                                <article class="ticket-paper-item">
                                    <div class="ticket-paper-item-main">
                                        <span>${escapeHtml(row.name)}</span>
                                        <strong>${escapeHtml(formatMoney(row.declared, row.currency))}</strong>
                                    </div>
                                    <div class="ticket-paper-item-meta ${template.ancho_mm <= 58 ? 'is-stack' : ''}">
                                        <span>Teorico ${escapeHtml(formatMoney(row.theoretical, row.currency))}</span>
                                        <span>Dif. ${escapeHtml(row.currency === 'VES' ? formatSignedVes(row.difference) : formatMoney(row.difference, row.currency))}</span>
                                    </div>
                                </article>
                            `).join('')}
                        </div>
                    </section>
                ` : ''}

                ${detail.mostrar_facturas ? `
                    <div class="ticket-paper-separator">${escapeHtml(separator)}</div>
                    <section class="ticket-paper-section">
                        <div class="ticket-paper-subtitle">Facturas</div>
                        <div class="ticket-paper-items">
                            ${PREVIEW.invoices.map((row) => `
                                <article class="ticket-paper-item">
                                    <div class="ticket-paper-item-main">
                                        <span>${escapeHtml(row.doc)}</span>
                                        <strong>${escapeHtml(formatVes(row.totalVes))}</strong>
                                    </div>
                                    <div class="ticket-paper-item-meta is-stack">
                                        <span>${escapeHtml(row.customer)}</span>
                                    </div>
                                </article>
                            `).join('')}
                        </div>
                    </section>
                ` : ''}

                <div class="ticket-paper-separator">${escapeHtml(separator)}</div>

                <footer class="ticket-paper-footer">
                    ${footer.mostrar_gracias && trimText(footer.mensaje_gracias) !== '' ? `<div class="ticket-paper-thanks">${escapeHtml(footer.mensaje_gracias)}</div>` : ''}
                    ${detail.mostrar_observaciones ? `<div class="ticket-paper-legal">${escapeHtml(`Apertura: ${PREVIEW.openNote}`)}</div><div class="ticket-paper-legal">${escapeHtml(`Cierre: ${PREVIEW.closeNote}`)}</div>` : ''}
                    ${trimText(footer.nota_legal) !== '' ? `<div class="ticket-paper-legal">${escapeHtml(footer.nota_legal)}</div>` : ''}
                    ${footer.mostrar_etiqueta_copia ? `<div class="ticket-paper-copy">${escapeHtml(template.configuracion.impresion.etiqueta_copia || 'CIERRE')} 1/${escapeHtml(String(template.configuracion.impresion.copias || 1))}</div>` : ''}
                    ${footer.mostrar_linea_corte || template.configuracion.impresion.corte_final ? `<div class="ticket-paper-cut">${escapeHtml(separator)}</div>` : ''}
                </footer>
            </article>
        `;
    };

    const renderPreview = () => {
        const code = state.previewCode && state.templates[state.previewCode] ? state.previewCode : fallbackCode;
        if (!code || !(ui.previewPaper instanceof HTMLElement)) return;
        const template = collectDraft(code);
        if (ui.previewMeta instanceof HTMLElement) {
            ui.previewMeta.innerHTML = [
                `${template.ancho_mm} mm`,
                template.configuracion.formato.familia_fuente === 'clean' ? 'Limpia' : 'Mono recibo',
                template.configuracion.formato.densidad || 'normal',
                `${template.configuracion.impresion.copias} copia(s)`,
                template.configuracion.detalle.mostrar_facturas ? 'Con facturas' : 'Sin facturas',
            ].map((chip) => `<span class="ticket-preview-meta-chip">${escapeHtml(chip)}</span>`).join('');
        }
        ui.previewPaper.className = `ticket-preview-paper is-width-${template.ancho_mm} is-font-${template.configuracion.formato.familia_fuente} is-density-${template.configuracion.formato.densidad}`;
        ui.previewPaper.style.setProperty('--ticket-base-size', `${template.configuracion.formato.tamano_base}px`);
        ui.previewPaper.style.setProperty('--ticket-title-size', `${template.configuracion.formato.tamano_titulo}px`);
        ui.previewPaper.style.setProperty('--ticket-line-height', String(template.configuracion.formato.altura_linea));
        ui.previewPaper.innerHTML = buildPreviewHtml(state.company, template);
        ui.previewWidthButtons.forEach((button) => {
            button.classList.toggle('is-active', trimText(button.dataset.templateCode) === code);
        });
    };

    const setPreviewCode = (code) => {
        if (!state.templates[code]) return;
        state.previewCode = code;
        renderPreview();
    };

    const setActivePanel = (panel) => {
        const next = state.templates[panel] ? panel : fallbackCode;
        state.activePanel = next;
        ui.navButtons.forEach((button) => button.classList.toggle('is-active', trimText(button.dataset.panel) === next));
        ui.panels.forEach((panelEl) => panelEl.classList.toggle('is-active', trimText(panelEl.dataset.panel) === next));
        setPreviewCode(next);
    };

    const clearInvalidState = (form) => {
        if (!(form instanceof HTMLFormElement)) return;
        form.querySelectorAll('.is-invalid').forEach((field) => field.classList.remove('is-invalid'));
    };

    const revealField = (field) => {
        if (!(field instanceof HTMLElement)) return;
        const panel = field.closest('.js-cash-close-config-panel');
        if (panel instanceof HTMLElement) setActivePanel(trimText(panel.dataset.panel));
        const form = field.closest('.js-cash-close-template-form');
        const tab = field.closest('.js-cash-close-template-tab-panel');
        if (form instanceof HTMLFormElement && tab instanceof HTMLElement) setTemplateTab(form, trimText(tab.dataset.templateTab));
    };

    const applyInvalidState = (form, payload) => {
        clearInvalidState(form);
        const errors = payload?.errors && typeof payload.errors === 'object' ? payload.errors : {};
        const firstField = Object.keys(errors)[0];
        if (!firstField) return;
        const field = form.querySelector(`[name="${CSS.escape(firstField)}"]`);
        if (field instanceof HTMLElement) {
            revealField(field);
            field.classList.add('is-invalid');
            if (typeof field.focus === 'function') field.focus();
        }
    };

    const setBusyState = (button, isBusy, label = 'Guardando...') => {
        if (!(button instanceof HTMLButtonElement)) return;
        if (!button.dataset.defaultLabel) button.dataset.defaultLabel = button.innerHTML;
        button.disabled = isBusy;
        button.innerHTML = isBusy
            ? `<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>${escapeHtml(label)}`
            : button.dataset.defaultLabel;
    };

    const buildErrorMessage = (payload, fallback) => {
        const errors = payload?.errors && typeof payload.errors === 'object' ? payload.errors : {};
        const firstField = Object.keys(errors)[0];
        if (firstField) {
            const firstValue = errors[firstField];
            if (Array.isArray(firstValue) && firstValue[0]) return String(firstValue[0]);
            if (firstValue) return String(firstValue);
        }
        return trimText(payload?.message) || fallback;
    };

    const validateTemplateForm = (form) => {
        const name = form.elements.namedItem('nombre');
        if (name instanceof HTMLInputElement && trimText(name.value) === '') {
            revealField(name);
            name.classList.add('is-invalid');
            notify('warning', 'La plantilla debe tener un nombre visible.');
            name.focus();
            return true;
        }

        const numericRules = [
            ['copias', 1, 3, 'La cantidad de copias del cierre debe estar entre 1 y 3.'],
            ['tamano_base', 8, 18, 'El tamano base debe estar entre 8 y 18 puntos.'],
            ['tamano_titulo', 10, 24, 'El tamano del titulo debe estar entre 10 y 24 puntos.'],
            ['altura_linea', 1, 2, 'El interlineado debe estar entre 1.00 y 2.00.'],
            ['logo_ancho_px', 48, trimText(form.dataset.templateCode) === 'cash_close_80mm' ? 500 : 320, 'El ancho del logo no es valido para este ancho de papel.'],
        ];

        for (const [fieldName, min, max, message] of numericRules) {
            const field = form.elements.namedItem(fieldName);
            if (!(field instanceof HTMLInputElement)) continue;
            const raw = trimText(field.value).replace(',', '.');
            const numeric = Number(raw);
            if (raw === '' || !Number.isFinite(numeric) || numeric < min || numeric > max) {
                revealField(field);
                field.classList.add('is-invalid');
                notify('warning', message);
                field.focus();
                return true;
            }
        }

        const baseField = form.elements.namedItem('tamano_base');
        const titleField = form.elements.namedItem('tamano_titulo');
        if (baseField instanceof HTMLInputElement && titleField instanceof HTMLInputElement) {
            const base = Number(trimText(baseField.value).replace(',', '.'));
            const title = Number(trimText(titleField.value).replace(',', '.'));
            if (Number.isFinite(base) && Number.isFinite(title) && title < (base + 1)) {
                revealField(titleField);
                titleField.classList.add('is-invalid');
                notify('warning', 'El tamano del titulo debe ser al menos 1 punto mayor que la letra base.');
                titleField.focus();
                return true;
            }
        }

        if (!ALIGNMENTS.includes(trimText(getFieldValue(form, 'alineacion_encabezado')) || 'center')) {
            notify('warning', 'La alineacion seleccionada no es valida.');
            return true;
        }
        if (!FONTS.includes(trimText(getFieldValue(form, 'familia_fuente')) || 'mono')) {
            notify('warning', 'La familia de fuente seleccionada no es valida.');
            return true;
        }
        if (!DENSITIES.includes(trimText(getFieldValue(form, 'densidad')) || 'normal')) {
            notify('warning', 'La densidad seleccionada no es valida.');
            return true;
        }
        if (!SEPARATORS.includes(trimText(getFieldValue(form, 'estilo_separador')) || 'guiones')) {
            notify('warning', 'El separador seleccionado no es valido.');
            return true;
        }

        return false;
    };

    const hydrateForm = (template) => {
        const form = getForm(template.codigo);
        if (!(form instanceof HTMLFormElement)) return;

        const values = {
            nombre: template.nombre,
            copias: String(template.configuracion.impresion.copias),
            etiqueta_copia: template.configuracion.impresion.etiqueta_copia || 'CIERRE',
            alineacion_encabezado: template.configuracion.encabezado.alineacion,
            linea_personalizada: template.configuracion.encabezado.linea_personalizada || '',
            familia_fuente: template.configuracion.formato.familia_fuente,
            tamano_base: String(template.configuracion.formato.tamano_base),
            tamano_titulo: String(template.configuracion.formato.tamano_titulo),
            altura_linea: String(template.configuracion.formato.altura_linea),
            densidad: template.configuracion.formato.densidad,
            estilo_separador: template.configuracion.formato.estilo_separador,
            logo_ancho_px: String(template.configuracion.formato.logo_ancho_px),
            mensaje_gracias: template.configuracion.pie.mensaje_gracias || '',
            nota_legal: template.configuracion.pie.nota_legal || '',
        };
        Object.entries(values).forEach(([name, value]) => {
            const field = form.elements.namedItem(name);
            if (field instanceof HTMLInputElement || field instanceof HTMLSelectElement || field instanceof HTMLTextAreaElement) field.value = value;
        });

        const checks = {
            activa: template.activa,
            corte_final: template.configuracion.impresion.corte_final,
            mostrar_etiqueta_copia: template.configuracion.pie.mostrar_etiqueta_copia,
            mostrar_logo: template.configuracion.encabezado.mostrar_logo,
            mostrar_nombre_comercial: template.configuracion.encabezado.mostrar_nombre_comercial,
            mostrar_razon_social: template.configuracion.encabezado.mostrar_razon_social,
            mostrar_documento_fiscal: template.configuracion.encabezado.mostrar_documento_fiscal,
            mostrar_sucursal: template.configuracion.encabezado.mostrar_sucursal,
            mostrar_fecha_hora: template.configuracion.encabezado.mostrar_fecha_hora,
            mostrar_numero_documento: template.configuracion.encabezado.mostrar_numero_documento,
            mostrar_usuario_apertura: template.configuracion.detalle.mostrar_usuario_apertura,
            mostrar_usuario_cierre: template.configuracion.detalle.mostrar_usuario_cierre,
            mostrar_apertura: template.configuracion.detalle.mostrar_apertura,
            mostrar_totales_operacion: template.configuracion.detalle.mostrar_totales_operacion,
            mostrar_totales_por_metodo: template.configuracion.detalle.mostrar_totales_por_metodo,
            mostrar_arqueo: template.configuracion.detalle.mostrar_arqueo,
            mostrar_facturas: template.configuracion.detalle.mostrar_facturas,
            mostrar_observaciones: template.configuracion.detalle.mostrar_observaciones,
            mostrar_diferencia: template.configuracion.detalle.mostrar_diferencia,
            mostrar_gracias: template.configuracion.pie.mostrar_gracias,
            mostrar_linea_corte: template.configuracion.pie.mostrar_linea_corte,
        };
        Object.entries(checks).forEach(([name, value]) => {
            const field = form.elements.namedItem(name);
            if (field instanceof HTMLInputElement) field.checked = Boolean(value);
        });

        setTemplateTab(form, 'general');
    };

    const replaceTemplateUrl = (code) => trimText(root.dataset.templateSaveUrlTemplate).replace('__code__', encodeURIComponent(code));

    const submitTemplate = async (event) => {
        event.preventDefault();
        const form = event.currentTarget;
        if (!(form instanceof HTMLFormElement)) return;
        const code = trimText(form.dataset.templateCode);
        if (!state.templates[code]) return;

        clearInvalidState(form);
        if (validateTemplateForm(form)) return;

        const button = form.querySelector('.js-cash-close-template-save');
        setBusyState(button, true, 'Guardando plantilla...');

        const formData = new FormData(form);
        formData.append('_method', 'PUT');
        BOOLEAN_FIELDS.forEach((field) => {
            if (!formData.has(field)) formData.append(field, '0');
            else formData.set(field, '1');
        });

        try {
            const response = await fetch(replaceTemplateUrl(code), {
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
                applyInvalidState(form, payload);
                notify('warning', buildErrorMessage(payload, 'No se pudo guardar la plantilla de cierre.'));
                return;
            }
            if (!response.ok || payload?.ok === false) {
                throw new Error(buildErrorMessage(payload, 'No se pudo guardar la plantilla de cierre.'));
            }

            state.templates[code] = normalizeTemplate(payload?.data || {}, code);
            hydrateForm(state.templates[code]);
            renderSummary(code);
            setPreviewCode(code);
            notify('success', payload?.message || 'Plantilla de cierre actualizada.');
        } catch (error) {
            notify('error', error instanceof Error ? error.message : 'No se pudo guardar la plantilla de cierre.');
        } finally {
            setBusyState(button, false);
        }
    };

    if (window.bootstrap?.Tooltip) {
        root.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((node) => bootstrap.Tooltip.getOrCreateInstance(node));
    }

    ui.navButtons.forEach((button) => button.addEventListener('click', () => setActivePanel(trimText(button.dataset.panel))));
    ui.previewWidthButtons.forEach((button) => button.addEventListener('click', () => {
        const code = trimText(button.dataset.templateCode);
        if (code !== '') setPreviewCode(code);
    }));

    ui.forms.forEach((form, code) => {
        form.querySelectorAll('.js-cash-close-template-tab-btn').forEach((button) => {
            button.addEventListener('click', () => setTemplateTab(form, trimText(button.dataset.templateTabTarget)));
        });
        form.addEventListener('submit', submitTemplate);
        form.addEventListener('input', () => {
            clearInvalidState(form);
            renderSummary(code);
            setPreviewCode(code);
        });
        form.addEventListener('change', () => {
            clearInvalidState(form);
            renderSummary(code);
            setPreviewCode(code);
        });
    });

    root.querySelectorAll('input[type="number"]').forEach((input) => input.setAttribute('data-no-auto-clear', '1'));

    templateCodes.forEach((code) => {
        hydrateForm(state.templates[code]);
        renderSummary(code);
    });

    setActivePanel(state.activePanel && state.templates[state.activePanel] ? state.activePanel : fallbackCode);
}

};

initConfiguracionCashCloseTicketsModule(document);
window.addEventListener('bis:app-content-mounted', (event) => {
    const scope = event?.detail?.root instanceof HTMLElement ? event.detail.root : document;
    initConfiguracionCashCloseTicketsModule(scope);
});

