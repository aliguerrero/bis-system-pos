import QRCode from 'qrcode';
import { toBlob } from 'html-to-image';


const initConfiguracionTiendaOnlineModule = (scope = document) => {
    const root = scope.querySelector('#tienda-online-config-app');


if (root) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const bootstrapNode = document.getElementById('tienda-online-config-bootstrap');

    const notify = (type, message) => {
        const text = String(message || '').trim();
        if (text === '') return;
        const api = window.BISAlerts || null;
        if (api?.toast) {
            api.toast(type, text);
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
    const toInt = (value, fallback = 0) => {
        const parsed = Number.parseInt(String(value ?? ''), 10);
        return Number.isFinite(parsed) ? parsed : fallback;
    };
    const toFloat = (value, fallback = 0) => {
        const parsed = Number.parseFloat(String(value ?? ''));
        return Number.isFinite(parsed) ? parsed : fallback;
    };
    const clamp = (value, min, max) => Math.max(min, Math.min(max, toInt(value, min)));
    const clampFloat = (value, min, max) => Math.max(min, Math.min(max, toFloat(value, min)));
    const round1 = (value) => Math.round(value * 10) / 10;
    const normalizeTab = (value) => (String(value || '').trim().toLowerCase() === 'qr' ? 'qr' : 'tienda');
    const normalizeSlug = (value) => String(value || '')
        .trim()
        .toLowerCase()
        .replace(/[^a-z0-9\-_\s]/g, '')
        .replace(/\s+/g, '-')
        .replace(/\-+/g, '-')
        .replace(/^\-+|\-+$/g, '')
        .slice(0, 120);
    const escapeHtml = (value) => String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
    const MAX_ASSET_DATA_LENGTH = 3_000_000;
    const sanitizeAssetSource = (value) => {
        const src = String(value || '').trim();
        if (src === '') return '';
        const isDataImage = /^data:image\/[a-zA-Z0-9.+-]+;base64,[A-Za-z0-9+/=\r\n]+$/.test(src);
        const isHttp = /^https?:\/\//i.test(src);
        const isLocalPath = src.startsWith('/');
        if (!isDataImage && !isHttp && !isLocalPath) return '';
        return src.slice(0, MAX_ASSET_DATA_LENGTH);
    };
    const FONT_OPTIONS = [
        { key: 'calibri', label: 'Calibri', css: 'Calibri, "Segoe UI", Arial, sans-serif' },
        { key: 'arial', label: 'Arial', css: 'Arial, Helvetica, sans-serif' },
        { key: 'times_new_roman', label: 'Times New Roman', css: '"Times New Roman", Times, serif' },
        { key: 'cambria', label: 'Cambria', css: 'Cambria, Georgia, serif' },
        { key: 'georgia', label: 'Georgia', css: 'Georgia, serif' },
        { key: 'verdana', label: 'Verdana', css: 'Verdana, Geneva, sans-serif' },
        { key: 'tahoma', label: 'Tahoma', css: 'Tahoma, Geneva, sans-serif' },
        { key: 'trebuchet_ms', label: 'Trebuchet MS', css: '"Trebuchet MS", "Segoe UI", sans-serif' },
        { key: 'courier_new', label: 'Courier New', css: '"Courier New", Courier, monospace' },
        { key: 'consolas', label: 'Consolas', css: 'Consolas, "Courier New", monospace' },
        { key: 'garamond', label: 'Garamond', css: 'Garamond, "Times New Roman", serif' },
    ];
    const FONT_KEY_SET = new Set(FONT_OPTIONS.map((row) => row.key));
    const normalizeFontKey = (value, fallback = 'calibri') => {
        const key = String(value || '').trim().toLowerCase();
        if (FONT_KEY_SET.has(key)) return key;
        return FONT_KEY_SET.has(fallback) ? fallback : 'calibri';
    };
    const resolveFontCss = (value) => {
        const key = normalizeFontKey(value);
        const row = FONT_OPTIONS.find((entry) => entry.key === key);
        return row?.css || FONT_OPTIONS[0].css;
    };
    const readIntControl = (node, fallback, min, max) => {
        const base = clamp(fallback, min, max);
        if (!(node instanceof HTMLInputElement)) return base;
        return clamp(node.value, min, max);
    };
    const readColorControl = (node, fallback = '#1f6feb') => {
        const current = /^#[0-9A-Fa-f]{6}$/.test(String(fallback || '')) ? String(fallback) : '#1f6feb';
        if (!(node instanceof HTMLInputElement)) return current;
        const value = String(node.value || '').trim();
        return /^#[0-9A-Fa-f]{6}$/.test(value) ? value : current;
    };

    const LAYOUT_DEFAULT = {
        canvas: { width: 1100, height: 1700, background: '#f7fbff' },
        elements: [],
    };

    const LIB = {
        mascota: { type: 'image', source: 'mascota', w: 66, h: 76, unique: true },
        qr_tienda: { type: 'qr', source: 'tienda', w: 25, h: 25, unique: true },
        logo_empresa: { type: 'image', source: 'logo', w: 24, h: 8, unique: true },
        titulo: { type: 'text', source: 'titulo', w: 84, h: 8, font_size: 56, font_weight: 800, align: 'left', unique: true },
        subtitulo: { type: 'text', source: 'subtitulo', w: 84, h: 6, font_size: 28, font_weight: 600, align: 'left', unique: true },
        texto_libre: { type: 'text', source: 'custom_text', w: 34, h: 8, font_size: 34, font_weight: 600, align: 'left', unique: false },
        imagen_libre: { type: 'image', source: 'custom_image', w: 24, h: 18, unique: false },
        social_instagram: { type: 'qr', source: 'social_instagram', w: 12, h: 12, unique: true },
        social_facebook: { type: 'qr', source: 'social_facebook', w: 12, h: 12, unique: true },
        social_tiktok: { type: 'qr', source: 'social_tiktok', w: 12, h: 12, unique: true },
        social_whatsapp: { type: 'qr', source: 'social_whatsapp', w: 12, h: 12, unique: true },
    };

    const ui = {
        statBranches: root.querySelector('.js-store-stat-branches'),
        statEnabled: root.querySelector('.js-store-stat-enabled'),
        statTtl: root.querySelector('.js-store-stat-ttl'),
        statGlobal: root.querySelector('.js-store-stat-global'),
        tabButtons: Array.from(root.querySelectorAll('.js-store-tab')),
        tabPanels: Array.from(root.querySelectorAll('.js-store-tab-panel')),
        globalForm: root.querySelector('.js-store-global-form'),
        globalActive: root.querySelector('.js-store-global-active'),
        globalTtl: root.querySelector('.js-store-global-ttl'),
        globalMessage: root.querySelector('.js-store-global-message'),
        saveGlobal: root.querySelector('.js-store-save-global'),
        branchSearch: root.querySelector('.js-store-branch-search'),
        branchList: root.querySelector('.js-store-branch-list'),
        globalPublicBase: root.querySelector('.js-store-global-public-base'),
        templateForm: root.querySelector('.js-store-template-form'),
        templateTitle: root.querySelector('.js-store-template-title'),
        templateSubtitle: root.querySelector('.js-store-template-subtitle'),
        templateShowLogo: root.querySelector('.js-store-template-show-logo'),
        templateLogoWidth: root.querySelector('.js-store-template-logo-width'),
        templateQrSize: root.querySelector('.js-store-template-qr-size'),
        templateShowSocials: root.querySelector('.js-store-template-show-socials'),
        templateSocialQrSize: root.querySelector('.js-store-template-social-qr-size'),
        templateAccent: root.querySelector('.js-store-template-accent'),
        templateCanvasWidth: root.querySelector('.js-store-template-canvas-width'),
        templateCanvasHeight: root.querySelector('.js-store-template-canvas-height'),
        saveTemplate: root.querySelector('.js-store-save-template'),
        posterBranch: root.querySelector('.js-store-poster-branch'),
        posterDownload: root.querySelector('.js-store-poster-download'),
        paletteItems: Array.from(root.querySelectorAll('.js-layout-palette-item')),
        imagePicker: root.querySelector('.js-layout-image-picker'),
        canvas: root.querySelector('.js-store-layout-canvas'),
        inspector: root.querySelector('.js-store-layout-inspector'),
        inspectorEmpty: root.querySelector('.js-store-layout-empty'),
        textControls: root.querySelector('.js-layout-text-controls'),
        customTextControls: root.querySelector('.js-layout-custom-text-controls'),
        customImageControls: root.querySelector('.js-layout-custom-image-controls'),
        fieldX: root.querySelector('.js-layout-field-x'),
        fieldY: root.querySelector('.js-layout-field-y'),
        fieldW: root.querySelector('.js-layout-field-w'),
        fieldH: root.querySelector('.js-layout-field-h'),
        fieldZ: root.querySelector('.js-layout-field-z'),
        fieldFont: root.querySelector('.js-layout-field-font'),
        fieldFontFamily: root.querySelector('.js-layout-field-font-family'),
        fieldColor: root.querySelector('.js-layout-field-color'),
        fieldAlign: root.querySelector('.js-layout-field-align'),
        fieldTextValue: root.querySelector('.js-layout-field-text-value'),
        btnImageReplace: root.querySelector('.js-layout-image-replace'),
        btnFront: root.querySelector('.js-layout-layer-front'),
        btnBack: root.querySelector('.js-layout-layer-back'),
        btnUp: root.querySelector('.js-layout-layer-up'),
        btnDown: root.querySelector('.js-layout-layer-down'),
        btnDelete: root.querySelector('.js-layout-delete'),
    };

    const state = {
        config: raw?.config && typeof raw.config === 'object' ? raw.config : {},
        branches: Array.isArray(raw?.branches) ? raw.branches : [],
        mascotDataUri: String(raw?.mascotDataUri || '').trim(),
        companyLogoUrl: String(raw?.companyLogoUrl || '').trim(),
        companySocialProfiles: Array.isArray(raw?.companySocialProfiles) ? raw.companySocialProfiles : [],
        activeTab: normalizeTab(root.dataset.activeTab || 'tienda'),
        savingGlobal: false,
        savingTemplate: false,
        editorLayout: null,
        selectedId: null,
        dragPaletteKey: null,
        pointerOp: null,
        imagePickerContext: null,
        assetsKey: '',
        assets: { storeQr: '', social: {} },
    };

    const socialProfiles = () => state.companySocialProfiles
        .map((row) => ({
            key: String(row?.key || '').trim().toLowerCase(),
            label: String(row?.label || '').trim(),
            url: String(row?.url || '').trim(),
            color: String(row?.color || '#294e74').trim() || '#294e74',
        }))
        .filter((row) => row.url !== '');

    const template = () => {
        const src = state.config?.qr_template && typeof state.config.qr_template === 'object' ? state.config.qr_template : {};
        return {
            titulo: String(src.titulo || 'Escanea y compra'),
            subtitulo: String(src.subtitulo || 'Arma tu carrito desde tu movil'),
            mostrar_logo_empresa: Boolean(src.mostrar_logo_empresa ?? true),
            logo_empresa_ancho_px: clamp(src.logo_empresa_ancho_px ?? 140, 64, 420),
            qr_size_px: clamp(src.qr_size_px ?? 280, 140, 520),
            mostrar_redes_sociales: Boolean(src.mostrar_redes_sociales ?? true),
            qr_social_size_px: clamp(src.qr_social_size_px ?? 92, 64, 220),
            accent_color: /^#[0-9A-Fa-f]{6}$/.test(String(src.accent_color || '')) ? String(src.accent_color) : '#1f6feb',
            editor_layout: src.editor_layout && typeof src.editor_layout === 'object' ? src.editor_layout : null,
        };
    };

    const defaultLayout = (cfg) => {
        const socials = ['social_instagram', 'social_facebook', 'social_tiktok', 'social_whatsapp']
            .map((source, index) => ({
                id: source,
                type: 'qr',
                source,
                x: 75,
                y: 72 + (index * 6.2),
                w: 11,
                h: 11,
                z: 30 + index,
                hidden: !cfg.mostrar_redes_sociales,
                opacity: 1,
                font_size: 20,
                font_weight: 600,
                font_family: 'calibri',
                color: '#1f3e67',
                align: 'left',
            }));
        return {
            canvas: { ...LAYOUT_DEFAULT.canvas },
            elements: [
                { id: 'titulo', type: 'text', source: 'titulo', x: 6, y: 4, w: 84, h: 8, z: 80, hidden: false, opacity: 1, font_size: 56, font_weight: 800, font_family: 'cambria', color: cfg.accent_color, align: 'left' },
                { id: 'subtitulo', type: 'text', source: 'subtitulo', x: 6, y: 11, w: 84, h: 6, z: 81, hidden: false, opacity: 1, font_size: 28, font_weight: 600, font_family: 'calibri', color: '#3d5f86', align: 'left' },
                { id: 'mascota', type: 'image', source: 'mascota', x: 4, y: 17, w: 68, h: 77, z: 10, hidden: false, opacity: 1, font_size: 20, font_weight: 600, font_family: 'calibri', color: '#1f3e67', align: 'left' },
                { id: 'logo_empresa', type: 'image', source: 'logo', x: 67, y: 38, w: 24, h: 8, z: 20, hidden: !cfg.mostrar_logo_empresa, opacity: 1, font_size: 20, font_weight: 600, font_family: 'calibri', color: '#1f3e67', align: 'left' },
                { id: 'qr_tienda', type: 'qr', source: 'tienda', x: 67, y: 47, w: 25, h: 25, z: 21, hidden: false, opacity: 1, font_size: 20, font_weight: 600, font_family: 'calibri', color: '#1f3e67', align: 'left' },
                ...socials,
            ],
        };
    };

    const sanitizeLayout = (rawLayout, cfg) => {
        const fallback = defaultLayout(cfg);
        const src = rawLayout && typeof rawLayout === 'object' ? rawLayout : {};
        const canvasRaw = src.canvas && typeof src.canvas === 'object' ? src.canvas : {};
        const elementsRaw = Array.isArray(src.elements) ? src.elements : [];

        const elements = elementsRaw.map((row, index) => {
            const srcRow = row && typeof row === 'object' ? row : {};
            const type = ['image', 'text', 'qr'].includes(String(srcRow.type || '')) ? String(srcRow.type) : '';
            const source = String(srcRow.source || '').trim();
            if (type === '' || source === '') return null;
            const w = round1(clampFloat(srcRow.w ?? 12, 1.5, 100));
            const h = round1(clampFloat(srcRow.h ?? 12, 1.5, 100));
            return {
                id: String(srcRow.id || `layer_${index + 1}`).slice(0, 64),
                type,
                source,
                x: round1(clampFloat(srcRow.x ?? 0, 0, Math.max(0, 100 - w))),
                y: round1(clampFloat(srcRow.y ?? 0, 0, Math.max(0, 100 - h))),
                w,
                h,
                z: clamp(srcRow.z ?? index + 1, 1, 999),
                hidden: Boolean(srcRow.hidden),
                opacity: round1(clampFloat(srcRow.opacity ?? 1, 0.2, 1)),
                font_size: clamp(srcRow.font_size ?? 24, 10, 120),
                font_weight: clamp(srcRow.font_weight ?? 600, 400, 900),
                font_family: normalizeFontKey(srcRow.font_family, 'calibri'),
                color: /^#[0-9A-Fa-f]{6}$/.test(String(srcRow.color || '')) ? String(srcRow.color) : '#1f3e67',
                align: ['left', 'center', 'right'].includes(String(srcRow.align || '').trim()) ? String(srcRow.align) : 'left',
                text_value: String(srcRow.text_value || '').trim().slice(0, 600),
                asset_src: sanitizeAssetSource(srcRow.asset_src),
            };
        }).filter(Boolean);

        const normalized = (elements.length > 0 ? elements : fallback.elements)
            .sort((a, b) => a.z - b.z)
            .map((entry, index) => ({ ...entry, z: index + 1 }));

        return {
            canvas: {
                width: clamp(canvasRaw.width ?? fallback.canvas.width, 600, 2000),
                height: clamp(canvasRaw.height ?? fallback.canvas.height, 900, 2600),
                background: /^#[0-9A-Fa-f]{6}$/.test(String(canvasRaw.background || '')) ? String(canvasRaw.background) : fallback.canvas.background,
            },
            elements: normalized,
        };
    };

    const readTemplatePayload = () => {
        const current = template();
        const canvasWidth = readIntControl(ui.templateCanvasWidth, state.editorLayout?.canvas?.width ?? current.editor_layout?.canvas?.width ?? 1100, 600, 2000);
        const canvasHeight = readIntControl(ui.templateCanvasHeight, state.editorLayout?.canvas?.height ?? current.editor_layout?.canvas?.height ?? 1700, 900, 2600);
        if (ui.templateCanvasWidth instanceof HTMLInputElement) ui.templateCanvasWidth.value = String(canvasWidth);
        if (ui.templateCanvasHeight instanceof HTMLInputElement) ui.templateCanvasHeight.value = String(canvasHeight);

        const layoutSource = state.editorLayout && typeof state.editorLayout === 'object'
            ? {
                ...state.editorLayout,
                canvas: {
                    ...(state.editorLayout.canvas && typeof state.editorLayout.canvas === 'object' ? state.editorLayout.canvas : {}),
                    width: canvasWidth,
                    height: canvasHeight,
                },
            }
            : null;

        return {
            titulo: String(ui.templateTitle?.value || '').trim().slice(0, 120) || 'Escanea y compra',
            subtitulo: String(ui.templateSubtitle?.value || '').trim().slice(0, 180) || 'Arma tu carrito desde tu movil',
            mostrar_logo_empresa: Boolean(ui.templateShowLogo?.checked),
            logo_empresa_ancho_px: readIntControl(ui.templateLogoWidth, current.logo_empresa_ancho_px, 64, 420),
            qr_size_px: readIntControl(ui.templateQrSize, current.qr_size_px, 140, 520),
            mostrar_redes_sociales: Boolean(ui.templateShowSocials?.checked),
            qr_social_size_px: readIntControl(ui.templateSocialQrSize, current.qr_social_size_px, 64, 220),
            accent_color: readColorControl(ui.templateAccent, current.accent_color || '#1f6feb'),
            editor_layout: sanitizeLayout(layoutSource, {
                titulo: String(ui.templateTitle?.value || '').trim(),
                subtitulo: String(ui.templateSubtitle?.value || '').trim(),
                mostrar_logo_empresa: Boolean(ui.templateShowLogo?.checked),
                mostrar_redes_sociales: Boolean(ui.templateShowSocials?.checked),
                accent_color: readColorControl(ui.templateAccent, current.accent_color || '#1f6feb'),
            }),
        };
    };

    const resolveBranchUrl = (slug) => {
        const safe = normalizeSlug(slug);
        if (safe === '') return '';
        const baseOverride = String(state.config?.url_publica_base || '').trim();
        if (baseOverride !== '') {
            return `${baseOverride.replace(/\/+$/, '')}/tienda/s/${encodeURIComponent(safe)}`;
        }
        const templatePath = String(root.dataset.storefrontUrlTemplate || '').trim();
        if (/^https?:\/\//i.test(templatePath)) {
            return templatePath.replace('__slug__', encodeURIComponent(safe));
        }
        const relative = (templatePath || '/tienda/s/__slug__').replace('__slug__', encodeURIComponent(safe));
        const path = relative.startsWith('/') ? relative : `/${relative}`;
        return `${window.location.origin}${path}`;
    };

    const currentBranchUrl = () => {
        const branchId = Number(ui.posterBranch?.value || 0);
        const branch = state.branches.find((item) => Number(item?.id || 0) === branchId) || null;
        return branch ? resolveBranchUrl(branch.tienda_online_slug || '') : '';
    };

    const buildQrData = async (value, sizePx, dark = '#102946') => {
        if (String(value || '').trim() === '') return '';
        return QRCode.toDataURL(value, { width: sizePx, margin: 1, color: { dark, light: '#ffffff' } });
    };

    const resolveLayerQrSizePx = (layout, source, fallback, min = 96, max = 1024) => {
        const safeFallback = clamp(fallback, min, max);
        if (!layout || typeof layout !== 'object') return safeFallback;
        const canvas = layout.canvas && typeof layout.canvas === 'object' ? layout.canvas : {};
        const canvasWidth = clamp(canvas.width ?? 1100, 600, 2000);
        const rows = Array.isArray(layout.elements) ? layout.elements : [];
        const layer = rows.find((row) => row && typeof row === 'object' && String(row.source || '') === source);
        if (!layer) return safeFallback;
        const pct = clampFloat(layer.w ?? layer.h ?? 0, 1.5, 100);
        const px = Math.round((canvasWidth * pct) / 100);
        return clamp(px, min, max);
    };

    const refreshAssets = async () => {
        const cfg = readTemplatePayload();
        const branchUrl = currentBranchUrl();
        const socials = socialProfiles();
        const layout = cfg.editor_layout && typeof cfg.editor_layout === 'object' ? cfg.editor_layout : null;
        const storeQrSize = resolveLayerQrSizePx(layout, 'tienda', cfg.qr_size_px, 140, 1200);
        const key = JSON.stringify({
            branchUrl,
            storeQrSize,
            socials: socials.map((item) => [item.key, item.url]),
        });
        if (state.assetsKey === key) return;
        state.assetsKey = key;
        state.assets.storeQr = await buildQrData(branchUrl, storeQrSize, '#0f2747');
        const socialMap = {};
        for (const profile of socials) {
            const socialSource = `social_${profile.key}`;
            const socialQrSize = resolveLayerQrSizePx(layout, socialSource, cfg.qr_social_size_px, 64, 640);
            socialMap[`social_${profile.key}`] = {
                label: profile.label || profile.key,
                color: profile.color || '#294e74',
                qr: await buildQrData(profile.url, socialQrSize, '#102946'),
            };
        }
        state.assets.social = socialMap;
    };

    const selectedElement = () => {
        if (!state.editorLayout || !state.selectedId) return null;
        return state.editorLayout.elements.find((item) => item.id === state.selectedId) || null;
    };

    const compactLayers = () => {
        if (!state.editorLayout) return;
        state.editorLayout.elements = [...state.editorLayout.elements].sort((a, b) => a.z - b.z).map((item, index) => ({ ...item, z: index + 1 }));
    };

    const renderStats = () => {
        const enabled = state.branches.filter((row) => Boolean(row?.tienda_online_habilitada)).length;
        if (ui.statBranches instanceof HTMLElement) ui.statBranches.textContent = String(state.branches.length);
        if (ui.statEnabled instanceof HTMLElement) ui.statEnabled.textContent = String(enabled);
        if (ui.statTtl instanceof HTMLElement) ui.statTtl.textContent = String(clamp(state.config?.carrito_ttl_minutos ?? 25, 5, 240));
        if (ui.statGlobal instanceof HTMLElement) ui.statGlobal.textContent = Boolean(state.config?.activa) ? 'Activa' : 'Inactiva';
    };

    const renderBranchOptions = () => {
        if (!(ui.posterBranch instanceof HTMLSelectElement)) return;
        const enabled = state.branches.filter((row) => Boolean(row?.tienda_online_habilitada));
        const current = String(ui.posterBranch.value || '');
        ui.posterBranch.innerHTML = ['<option value="">Selecciona una sucursal</option>']
            .concat(enabled.map((row) => `<option value="${Number(row.id || 0)}">${escapeHtml(String(row.codigo || ''))} | ${escapeHtml(String(row.nombre || 'Sucursal'))}</option>`))
            .join('');
        const keepCurrent = enabled.some((row) => String(Number(row.id || 0)) === current);
        if (keepCurrent) {
            ui.posterBranch.value = current;
            return;
        }
        ui.posterBranch.value = enabled.length > 0 ? String(Number(enabled[0].id || 0)) : '';
    };

    const renderBranchRows = () => {
        if (!(ui.branchList instanceof HTMLElement)) return;
        const needle = String(ui.branchSearch?.value || '').trim().toLowerCase();
        const rows = state.branches.filter((row) => {
            if (needle === '') return true;
            const haystack = [String(row?.codigo || ''), String(row?.nombre || ''), String(row?.tienda_online_slug || '')].join(' ').toLowerCase();
            return haystack.includes(needle);
        });
        if (rows.length === 0) {
            ui.branchList.innerHTML = '<div class="ventas-pos-empty">No hay sucursales para este filtro.</div>';
            return;
        }
        ui.branchList.innerHTML = rows.map((row) => {
            const id = Number(row?.id || 0);
            const enabled = Boolean(row?.tienda_online_habilitada);
            const slug = normalizeSlug(row?.tienda_online_slug || '');
            const url = enabled ? resolveBranchUrl(slug) : '';
            return `
                <article class="store-branch-row" data-branch-id="${id}">
                    <label class="form-check form-switch mb-0"><input class="form-check-input js-store-branch-enabled" type="checkbox" ${enabled ? 'checked' : ''}></label>
                    <div class="store-branch-main">
                        <p class="store-branch-title">${escapeHtml(String(row?.codigo || ''))} | ${escapeHtml(String(row?.nombre || 'Sucursal'))}</p>
                        <input type="text" maxlength="120" class="form-control form-control-sm js-store-branch-slug" value="${escapeHtml(slug)}" placeholder="slug-sucursal">
                        <small class="store-branch-url js-store-branch-url">${url !== '' ? escapeHtml(url) : 'Tienda deshabilitada para esta sucursal.'}</small>
                    </div>
                    <button type="button" class="btn page-btn-soft btn-icon-only js-store-branch-copy" ${url === '' ? 'disabled' : ''} title="Copiar URL publica" aria-label="Copiar URL publica"><i class="bi bi-clipboard"></i></button>
                </article>`;
        }).join('');
    };

    const applyActiveTab = (tab, pushState = true) => {
        const safeTab = normalizeTab(tab);
        state.activeTab = safeTab;
        ui.tabButtons.forEach((button) => {
            if (!(button instanceof HTMLElement)) return;
            const active = normalizeTab(button.dataset.target || 'tienda') === safeTab;
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        ui.tabPanels.forEach((panel) => {
            if (!(panel instanceof HTMLElement)) return;
            panel.hidden = normalizeTab(panel.dataset.panel || 'tienda') !== safeTab;
        });
        root.dataset.activeTab = safeTab;
        root.classList.toggle('is-tab-tienda', safeTab === 'tienda');
        root.classList.toggle('is-tab-qr', safeTab === 'qr');
        if (safeTab === 'qr') {
            window.requestAnimationFrame(() => {
                renderCanvas();
                renderInspector();
            });
        }
        if (!pushState) return;
        const url = new URL(window.location.href);
        url.searchParams.set('tab', safeTab);
        window.history.replaceState({}, '', url.toString());
    };

    const applyStateToInputs = () => {
        if (ui.globalActive instanceof HTMLInputElement) ui.globalActive.checked = Boolean(state.config?.activa);
        if (ui.globalTtl instanceof HTMLInputElement) ui.globalTtl.value = String(clamp(state.config?.carrito_ttl_minutos ?? 25, 5, 240));
        if (ui.globalMessage instanceof HTMLTextAreaElement) ui.globalMessage.value = String(state.config?.mensaje_caja || 'Pase por caja con su nombre o cedula para cancelar.');
        if (ui.globalPublicBase instanceof HTMLInputElement) ui.globalPublicBase.value = String(state.config?.url_publica_base || '');

        const cfg = template();
        if (ui.templateTitle instanceof HTMLInputElement) ui.templateTitle.value = cfg.titulo;
        if (ui.templateSubtitle instanceof HTMLInputElement) ui.templateSubtitle.value = cfg.subtitulo;
        if (ui.templateShowLogo instanceof HTMLInputElement) ui.templateShowLogo.checked = cfg.mostrar_logo_empresa;
        if (ui.templateLogoWidth instanceof HTMLInputElement) ui.templateLogoWidth.value = String(cfg.logo_empresa_ancho_px);
        if (ui.templateQrSize instanceof HTMLInputElement) ui.templateQrSize.value = String(cfg.qr_size_px);
        if (ui.templateShowSocials instanceof HTMLInputElement) ui.templateShowSocials.checked = cfg.mostrar_redes_sociales;
        if (ui.templateSocialQrSize instanceof HTMLInputElement) ui.templateSocialQrSize.value = String(cfg.qr_social_size_px);
        if (ui.templateAccent instanceof HTMLInputElement) ui.templateAccent.value = cfg.accent_color;

        state.editorLayout = sanitizeLayout(cfg.editor_layout, cfg);
        state.selectedId = null;
        if (ui.templateCanvasWidth instanceof HTMLInputElement) {
            ui.templateCanvasWidth.value = String(clamp(state.editorLayout?.canvas?.width ?? 1100, 600, 2000));
        }
        if (ui.templateCanvasHeight instanceof HTMLInputElement) {
            ui.templateCanvasHeight.value = String(clamp(state.editorLayout?.canvas?.height ?? 1700, 900, 2600));
        }
    };

    const viewElement = (item, cfg) => {
        if (item.type === 'text') {
            if (item.source === 'titulo') return { kind: 'text', text: cfg.titulo, color: item.color };
            if (item.source === 'subtitulo') return { kind: 'text', text: cfg.subtitulo, color: item.color };
            if (item.source === 'custom_text') return { kind: 'text', text: String(item.text_value || 'Texto libre'), color: item.color };
            return { kind: 'text', text: String(item.text_value || item.source || ''), color: item.color };
        }
        if (item.type === 'image') {
            if (item.source === 'mascota') return { kind: 'image', src: state.mascotDataUri, label: 'Mascota', color: '#35648f' };
            if (item.source === 'logo') return { kind: 'image', src: state.companyLogoUrl, label: 'Logo', color: '#35648f' };
            if (item.source === 'custom_image') return { kind: 'image', src: sanitizeAssetSource(item.asset_src), label: 'Imagen', color: '#35648f' };
        }
        if (item.type === 'qr') {
            if (item.source === 'tienda') return { kind: 'qr', src: state.assets.storeQr, label: 'QR tienda', color: '#24507d' };
            const social = state.assets.social[item.source] || null;
            if (social) return { kind: 'qr', src: social.qr, label: social.label, color: social.color };
            return { kind: 'qr', src: '', label: item.source.replace('social_', 'QR '), color: '#335d88' };
        }
        return { kind: 'unknown', text: item.source };
    };

    const renderCanvas = () => {
        if (!(ui.canvas instanceof HTMLElement) || !state.editorLayout) return;
        const cfg = readTemplatePayload();
        state.editorLayout = cfg.editor_layout;
        const canvasWidth = clamp(state.editorLayout?.canvas?.width ?? 1100, 600, 2000);
        const canvasHeight = clamp(state.editorLayout?.canvas?.height ?? 1700, 900, 2600);
        ui.canvas.style.setProperty('--layout-bg', String(state.editorLayout.canvas.background || '#f7fbff'));
        ui.canvas.style.setProperty('--layout-ratio', `${canvasWidth} / ${canvasHeight}`);
        const previewWidth = Math.max(1, ui.canvas.getBoundingClientRect().width || ui.canvas.clientWidth || 1);
        const previewScale = Math.max(0.1, previewWidth / canvasWidth);
        ui.canvas.innerHTML = '';
        const ordered = [...state.editorLayout.elements].sort((a, b) => a.z - b.z);
        ordered.forEach((item) => {
            if (item.hidden) return;
            const vm = viewElement(item, cfg);
            const node = document.createElement('article');
            node.className = 'store-layout-item';
            node.dataset.id = item.id;
            if (state.selectedId === item.id) node.classList.add('is-selected');
            if (item.type === 'text') node.classList.add('is-text');
            node.style.left = `${item.x}%`;
            node.style.top = `${item.y}%`;
            node.style.width = `${item.w}%`;
            node.style.height = `${item.h}%`;
            node.style.zIndex = String(item.z);
            node.style.opacity = String(item.opacity);
            node.style.setProperty('--item-accent', vm.color || '#1f4fd7');
            node.dataset.fontSizeBase = String(clamp(item.font_size, 10, 120));
            node.dataset.fontFamily = normalizeFontKey(item.font_family, 'calibri');

            if (vm.kind === 'text') {
                const text = document.createElement('div');
                text.className = 'store-layout-item-text';
                text.textContent = vm.text;
                text.style.color = item.color;
                text.style.fontSize = `${Math.max(8, round1(clamp(item.font_size, 10, 120) * previewScale))}px`;
                text.style.fontWeight = String(item.font_weight);
                text.style.fontFamily = resolveFontCss(item.font_family);
                text.style.textAlign = item.align;
                text.style.padding = `${Math.max(1, round1(2 * previewScale))}px ${Math.max(1, round1(3 * previewScale))}px`;
                node.appendChild(text);
            } else {
                if (String(vm.src || '').trim() !== '') {
                    const image = document.createElement('img');
                    image.className = 'store-layout-item-image';
                    image.src = vm.src;
                    image.alt = vm.label || item.source;
                    image.draggable = false;
                    node.appendChild(image);
                } else {
                    const empty = document.createElement('div');
                    empty.className = 'store-layout-item-empty';
                    empty.textContent = 'Sin dato';
                    node.appendChild(empty);
                }
            }
            const handle = document.createElement('button');
            handle.type = 'button';
            handle.className = 'store-layout-item-handle';
            handle.dataset.resize = '1';
            handle.tabIndex = -1;
            node.appendChild(handle);
            ui.canvas.appendChild(node);
        });
    };

    const renderInspector = () => {
        const item = selectedElement();
        const hasSelection = item !== null;
        if (ui.inspectorEmpty instanceof HTMLElement) ui.inspectorEmpty.hidden = hasSelection;
        if (ui.inspector instanceof HTMLElement) ui.inspector.hidden = !hasSelection;
        if (!item) return;

        if (ui.fieldX instanceof HTMLInputElement) ui.fieldX.value = String(item.x);
        if (ui.fieldY instanceof HTMLInputElement) ui.fieldY.value = String(item.y);
        if (ui.fieldW instanceof HTMLInputElement) ui.fieldW.value = String(item.w);
        if (ui.fieldH instanceof HTMLInputElement) ui.fieldH.value = String(item.h);
        if (ui.fieldZ instanceof HTMLInputElement) ui.fieldZ.value = String(item.z);
        if (ui.fieldFont instanceof HTMLInputElement) ui.fieldFont.value = String(item.font_size);
        if (ui.fieldFontFamily instanceof HTMLSelectElement) ui.fieldFontFamily.value = normalizeFontKey(item.font_family, 'calibri');
        if (ui.fieldColor instanceof HTMLInputElement) ui.fieldColor.value = /^#[0-9A-Fa-f]{6}$/.test(String(item.color || '')) ? String(item.color) : '#1f3e67';
        if (ui.fieldAlign instanceof HTMLSelectElement) ui.fieldAlign.value = item.align;
        if (ui.textControls instanceof HTMLElement) ui.textControls.hidden = item.type !== 'text';
        if (ui.customTextControls instanceof HTMLElement) {
            ui.customTextControls.hidden = !(item.type === 'text' && item.source === 'custom_text');
        }
        if (ui.customImageControls instanceof HTMLElement) {
            ui.customImageControls.hidden = !(item.type === 'image' && item.source === 'custom_image');
        }
        if (ui.fieldTextValue instanceof HTMLTextAreaElement) {
            ui.fieldTextValue.value = String(item.text_value || '');
        }
    };

    const updateSelected = (patch) => {
        if (!state.editorLayout || !state.selectedId) return;
        state.editorLayout.elements = state.editorLayout.elements.map((item) => {
            if (item.id !== state.selectedId) return item;
            const merged = { ...item, ...patch };
            const maxX = Math.max(0, 100 - merged.w);
            const maxY = Math.max(0, 100 - merged.h);
            return {
                ...merged,
                w: round1(clampFloat(merged.w, 1.5, 100)),
                h: round1(clampFloat(merged.h, 1.5, 100)),
                x: round1(clampFloat(merged.x, 0, maxX)),
                y: round1(clampFloat(merged.y, 0, maxY)),
                z: clamp(merged.z, 1, 999),
                font_size: clamp(merged.font_size, 10, 120),
                font_family: normalizeFontKey(merged.font_family, 'calibri'),
                color: /^#[0-9A-Fa-f]{6}$/.test(String(merged.color || '')) ? String(merged.color) : '#1f3e67',
                align: ['left', 'center', 'right'].includes(String(merged.align || '')) ? String(merged.align) : 'left',
                text_value: String(merged.text_value || '').trim().slice(0, 600),
                asset_src: sanitizeAssetSource(merged.asset_src),
            };
        });
        compactLayers();
    };

    const syncInspector = () => {
        updateSelected({
            x: clampFloat(ui.fieldX?.value, 0, 100),
            y: clampFloat(ui.fieldY?.value, 0, 100),
            w: clampFloat(ui.fieldW?.value, 1.5, 100),
            h: clampFloat(ui.fieldH?.value, 1.5, 100),
            z: clamp(ui.fieldZ?.value, 1, 999),
            font_size: clamp(ui.fieldFont?.value, 10, 120),
            font_family: ui.fieldFontFamily instanceof HTMLSelectElement ? ui.fieldFontFamily.value : 'calibri',
            color: ui.fieldColor instanceof HTMLInputElement ? ui.fieldColor.value : undefined,
            align: ui.fieldAlign instanceof HTMLSelectElement ? ui.fieldAlign.value : 'left',
            text_value: ui.fieldTextValue instanceof HTMLTextAreaElement ? ui.fieldTextValue.value : undefined,
        });
        renderCanvas();
        renderInspector();
    };

    const readFileAsDataUrl = (file) => new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve(String(reader.result || ''));
        reader.onerror = () => reject(new Error('No se pudo leer la imagen.'));
        reader.readAsDataURL(file);
    });

    const pushLayer = (layer) => {
        if (!state.editorLayout) return;
        state.editorLayout.elements.push(layer);
        compactLayers();
        state.selectedId = layer.id;
        renderCanvas();
        renderInspector();
    };

    const requestImageSelection = (context) => {
        if (!(ui.imagePicker instanceof HTMLInputElement)) {
            notify('error', 'No se pudo abrir el selector de imagen.');
            return;
        }
        state.imagePickerContext = context;
        ui.imagePicker.value = '';
        ui.imagePicker.click();
    };

    const addCustomImageLayer = (assetSrc, x = 50, y = 50) => {
        if (!state.editorLayout) return;
        const safeSrc = sanitizeAssetSource(assetSrc);
        if (safeSrc === '') {
            notify('warning', 'Selecciona una imagen valida.');
            return;
        }
        const key = 'imagen_libre';
        const lib = LIB[key];
        const id = `${key}_${Date.now().toString(36)}_${Math.random().toString(36).slice(2, 7)}`;
        const maxZ = state.editorLayout.elements.reduce((acc, item) => Math.max(acc, item.z), 0);
        pushLayer({
            id,
            type: lib.type,
            source: lib.source,
            x: round1(clampFloat(x - (lib.w / 2), 0, 100 - lib.w)),
            y: round1(clampFloat(y - (lib.h / 2), 0, 100 - lib.h)),
            w: lib.w,
            h: lib.h,
            z: maxZ + 1,
            hidden: false,
            opacity: 1,
            font_size: 24,
            font_weight: 600,
            font_family: 'calibri',
            color: '#1f3e67',
            align: 'left',
            text_value: '',
            asset_src: safeSrc,
        });
    };

    const addFromPalette = (key, x = 50, y = 50) => {
        if (!state.editorLayout) return;
        const lib = LIB[key];
        if (!lib) return;
        if (key === 'imagen_libre') {
            requestImageSelection({ mode: 'add', x, y });
            return;
        }
        if (lib.unique) {
            const existing = state.editorLayout.elements.find((item) => item.source === lib.source);
            if (existing) {
                state.selectedId = existing.id;
                renderCanvas();
                renderInspector();
                return;
            }
        }
        const id = `${key}_${Date.now().toString(36)}_${Math.random().toString(36).slice(2, 7)}`;
        const maxZ = state.editorLayout.elements.reduce((acc, item) => Math.max(acc, item.z), 0);
        const w = lib.w;
        const h = lib.h;
        pushLayer({
            id,
            type: lib.type,
            source: lib.source,
            x: round1(clampFloat(x - (w / 2), 0, 100 - w)),
            y: round1(clampFloat(y - (h / 2), 0, 100 - h)),
            w,
            h,
            z: maxZ + 1,
            hidden: false,
            opacity: 1,
            font_size: lib.font_size || 24,
            font_weight: lib.font_weight || 600,
            font_family: 'calibri',
            color: '#1f3e67',
            align: lib.align || 'left',
            text_value: lib.source === 'custom_text' ? 'Texto libre' : '',
            asset_src: '',
        });
    };

    const pointPct = (clientX, clientY) => {
        if (!(ui.canvas instanceof HTMLElement)) return { x: 50, y: 50 };
        const rect = ui.canvas.getBoundingClientRect();
        if (rect.width <= 0 || rect.height <= 0) return { x: 50, y: 50 };
        return {
            x: round1(clampFloat(((clientX - rect.left) / rect.width) * 100, 0, 100)),
            y: round1(clampFloat(((clientY - rect.top) / rect.height) * 100, 0, 100)),
        };
    };

    const onPointerMove = (event) => {
        const op = state.pointerOp;
        if (!op) return;
        const dx = ((event.clientX - op.startX) / op.rect.width) * 100;
        const dy = ((event.clientY - op.startY) / op.rect.height) * 100;
        if (op.mode === 'move') {
            updateSelected({ x: op.origin.x + dx, y: op.origin.y + dy });
        } else {
            updateSelected({ w: op.origin.w + dx, h: op.origin.h + dy });
        }
        renderCanvas();
        renderInspector();
    };

    const onPointerUp = () => {
        state.pointerOp = null;
        window.removeEventListener('pointermove', onPointerMove);
    };

    const bindLayoutEvents = () => {
        ui.paletteItems.forEach((button) => {
            if (!(button instanceof HTMLElement)) return;
            const key = String(button.dataset.layoutItem || '').trim();
            if (!(key in LIB)) return;
            button.addEventListener('dragstart', (event) => {
                state.dragPaletteKey = key;
                event.dataTransfer?.setData('application/x-layout', key);
                event.dataTransfer?.setData('text/plain', key);
            });
            button.addEventListener('click', () => addFromPalette(key));
        });

        if (ui.canvas instanceof HTMLElement) {
            ui.canvas.addEventListener('dragover', (event) => {
                event.preventDefault();
                ui.canvas?.classList.add('is-over');
            });
            ui.canvas.addEventListener('dragleave', () => ui.canvas?.classList.remove('is-over'));
            ui.canvas.addEventListener('drop', (event) => {
                event.preventDefault();
                ui.canvas?.classList.remove('is-over');
                const key = String(event.dataTransfer?.getData('application/x-layout') || event.dataTransfer?.getData('text/plain') || state.dragPaletteKey || '').trim();
                if (!(key in LIB)) return;
                const p = pointPct(event.clientX, event.clientY);
                addFromPalette(key, p.x, p.y);
            });

            ui.canvas.addEventListener('pointerdown', (event) => {
                const target = event.target instanceof Element ? event.target : null;
                if (!target) return;
                const layer = target.closest('.store-layout-item');
                if (!(layer instanceof HTMLElement)) {
                    state.selectedId = null;
                    renderCanvas();
                    renderInspector();
                    return;
                }
                const id = String(layer.dataset.id || '').trim();
                if (id === '') return;
                state.selectedId = id;
                renderCanvas();
                renderInspector();
                if (event.button !== 0) return;
                event.preventDefault();
                const item = selectedElement();
                if (!item || !(ui.canvas instanceof HTMLElement)) return;
                const rect = ui.canvas.getBoundingClientRect();
                state.pointerOp = {
                    mode: target instanceof HTMLElement && target.dataset.resize === '1' ? 'resize' : 'move',
                    startX: event.clientX,
                    startY: event.clientY,
                    origin: { ...item },
                    rect,
                };
                window.addEventListener('pointermove', onPointerMove);
                window.addEventListener('pointerup', onPointerUp, { once: true });
                window.addEventListener('pointercancel', onPointerUp, { once: true });
            });
        }

        [ui.fieldX, ui.fieldY, ui.fieldW, ui.fieldH, ui.fieldZ, ui.fieldFont, ui.fieldFontFamily, ui.fieldColor, ui.fieldAlign, ui.fieldTextValue].forEach((field) => {
            if (!(field instanceof HTMLElement)) return;
            const eventName = field instanceof HTMLSelectElement || (field instanceof HTMLInputElement && field.type === 'color') ? 'change' : 'input';
            field.addEventListener(eventName, syncInspector);
            if (eventName !== 'change') field.addEventListener('change', syncInspector);
        });

        if (ui.btnDelete instanceof HTMLButtonElement) ui.btnDelete.addEventListener('click', () => {
            const item = selectedElement();
            if (!item || !state.editorLayout) return;
            state.editorLayout.elements = state.editorLayout.elements.filter((entry) => entry.id !== item.id);
            state.selectedId = null;
            compactLayers();
            renderCanvas();
            renderInspector();
        });

        const moveLayer = (mode) => {
            const item = selectedElement();
            if (!item || !state.editorLayout) return;
            compactLayers();
            const ordered = [...state.editorLayout.elements].sort((a, b) => a.z - b.z);
            const idx = ordered.findIndex((entry) => entry.id === item.id);
            if (idx < 0) return;
            if (mode === 'front') ordered[idx].z = ordered.length + 5;
            if (mode === 'back') ordered[idx].z = 0;
            if (mode === 'up' && idx < ordered.length - 1) {
                const next = ordered[idx + 1];
                const temp = ordered[idx].z;
                ordered[idx].z = next.z;
                next.z = temp;
            }
            if (mode === 'down' && idx > 0) {
                const prev = ordered[idx - 1];
                const temp = ordered[idx].z;
                ordered[idx].z = prev.z;
                prev.z = temp;
            }
            state.editorLayout.elements = ordered;
            compactLayers();
            renderCanvas();
            renderInspector();
        };

        if (ui.btnFront instanceof HTMLButtonElement) ui.btnFront.addEventListener('click', () => moveLayer('front'));
        if (ui.btnBack instanceof HTMLButtonElement) ui.btnBack.addEventListener('click', () => moveLayer('back'));
        if (ui.btnUp instanceof HTMLButtonElement) ui.btnUp.addEventListener('click', () => moveLayer('up'));
        if (ui.btnDown instanceof HTMLButtonElement) ui.btnDown.addEventListener('click', () => moveLayer('down'));
        if (ui.btnImageReplace instanceof HTMLButtonElement) {
            ui.btnImageReplace.addEventListener('click', () => {
                const item = selectedElement();
                if (!item || item.type !== 'image' || item.source !== 'custom_image') return;
                requestImageSelection({ mode: 'replace', id: item.id });
            });
        }
        if (ui.imagePicker instanceof HTMLInputElement) {
            ui.imagePicker.addEventListener('change', () => {
                const file = ui.imagePicker?.files?.[0];
                if (!file) return;
                const context = state.imagePickerContext;
                state.imagePickerContext = null;
                void readFileAsDataUrl(file)
                    .then((dataUrl) => {
                        const safeSrc = sanitizeAssetSource(dataUrl);
                        if (safeSrc === '') {
                            notify('warning', 'La imagen seleccionada no es valida.');
                            return;
                        }
                        if (context?.mode === 'replace' && state.editorLayout) {
                            const targetId = String(context?.id || '').trim();
                            if (targetId !== '') {
                                state.selectedId = targetId;
                                updateSelected({ asset_src: safeSrc });
                                renderCanvas();
                                renderInspector();
                                return;
                            }
                        }
                        addCustomImageLayer(safeSrc, context?.x ?? 50, context?.y ?? 50);
                    })
                    .catch(() => notify('error', 'No se pudo procesar la imagen seleccionada.'));
            });
        }
    };

    const setGlobalBusy = (busy) => {
        state.savingGlobal = busy;
        if (ui.saveGlobal instanceof HTMLButtonElement) {
            if (!ui.saveGlobal.dataset.defaultLabel) ui.saveGlobal.dataset.defaultLabel = ui.saveGlobal.innerHTML;
            ui.saveGlobal.disabled = busy;
            ui.saveGlobal.innerHTML = busy
                ? '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Guardando...'
                : ui.saveGlobal.dataset.defaultLabel;
        }
    };

    const setTemplateBusy = (busy) => {
        state.savingTemplate = busy;
        if (ui.saveTemplate instanceof HTMLButtonElement) {
            if (!ui.saveTemplate.dataset.defaultLabel) ui.saveTemplate.dataset.defaultLabel = ui.saveTemplate.innerHTML;
            ui.saveTemplate.disabled = busy;
            ui.saveTemplate.innerHTML = busy
                ? '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Guardando...'
                : ui.saveTemplate.dataset.defaultLabel;
        }
    };

    const collectBranchesPayload = () => state.branches.map((row) => ({
        id: Number(row?.id || 0),
        tienda_online_habilitada: Boolean(row?.tienda_online_habilitada),
        tienda_online_slug: normalizeSlug(row?.tienda_online_slug || ''),
    }));

    const saveGlobalConfig = async () => {
        if (state.savingGlobal || String(root.dataset.saveConfigUrl || '').trim() === '') return;
        const ttlValue = clamp(ui.globalTtl?.value, 5, 240);
        if (ui.globalTtl instanceof HTMLInputElement) ui.globalTtl.value = String(ttlValue);
        setGlobalBusy(true);
        try {
            const response = await fetch(String(root.dataset.saveConfigUrl), {
                method: 'PUT',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    activa: Boolean(ui.globalActive?.checked),
                    carrito_ttl_minutos: ttlValue,
                    mensaje_caja: String(ui.globalMessage?.value || '').trim(),
                    url_publica_base: String(ui.globalPublicBase?.value || '').trim(),
                    sucursales: collectBranchesPayload(),
                }),
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok || payload?.ok === false) {
                notify('error', payload?.message || 'No se pudo guardar la configuracion de tienda online.');
                return;
            }
            if (payload?.data?.config && typeof payload.data.config === 'object') state.config = payload.data.config;
            if (Array.isArray(payload?.data?.branches)) state.branches = payload.data.branches;
            renderStats();
            renderBranchRows();
            renderBranchOptions();
            await refreshAssets();
            renderCanvas();
            renderInspector();
            notify('success', payload?.message || 'Configuracion de tienda online actualizada.');
        } catch {
            notify('error', 'Error de conexion guardando configuracion de tienda online.');
        } finally {
            setGlobalBusy(false);
        }
    };

    const saveTemplateConfig = async () => {
        if (state.savingTemplate || String(root.dataset.saveTemplateUrl || '').trim() === '') return;
        const payload = readTemplatePayload();
        payload.editor_layout = sanitizeLayout(payload.editor_layout, payload);
        if (ui.templateLogoWidth instanceof HTMLInputElement) ui.templateLogoWidth.value = String(payload.logo_empresa_ancho_px);
        if (ui.templateQrSize instanceof HTMLInputElement) ui.templateQrSize.value = String(payload.qr_size_px);
        if (ui.templateSocialQrSize instanceof HTMLInputElement) ui.templateSocialQrSize.value = String(payload.qr_social_size_px);
        setTemplateBusy(true);
        try {
            const response = await fetch(String(root.dataset.saveTemplateUrl), {
                method: 'PUT',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok || result?.ok === false) {
                notify('error', result?.message || 'No se pudo guardar la plantilla QR.');
                return;
            }
            state.config.qr_template = result?.data?.qr_template && typeof result.data.qr_template === 'object'
                ? result.data.qr_template
                : payload;
            applyStateToInputs();
            await refreshAssets();
            renderCanvas();
            renderInspector();
            notify('success', result?.message || 'Plantilla QR actualizada.');
        } catch {
            notify('error', 'Error de conexion guardando la plantilla QR.');
        } finally {
            setTemplateBusy(false);
        }
    };

    const sanitizeFilenamePart = (value) => String(value || '')
        .toLowerCase()
        .replace(/[^a-z0-9-_]+/g, '-')
        .replace(/-+/g, '-')
        .replace(/^-+|-+$/g, '');

    const downloadPosterPng = async () => {
        let branchId = Number(ui.posterBranch?.value || 0);
        if (branchId <= 0) {
            const firstEnabled = state.branches.find((row) => Boolean(row?.tienda_online_habilitada));
            branchId = Number(firstEnabled?.id || 0);
            if (branchId > 0 && ui.posterBranch instanceof HTMLSelectElement) {
                ui.posterBranch.value = String(branchId);
            }
        }
        if (branchId <= 0) {
            notify('warning', 'Selecciona una sucursal habilitada para descargar el poster.');
            return;
        }
        const branch = state.branches.find((row) => Number(row?.id || 0) === branchId) || null;
        if (!branch) {
            notify('error', 'No se pudo resolver la sucursal seleccionada.');
            return;
        }
        if (!(ui.canvas instanceof HTMLElement) || !state.editorLayout) {
            notify('error', 'No hay un poster valido para exportar.');
            return;
        }

        const cfg = readTemplatePayload();
        state.editorLayout = cfg.editor_layout;
        await refreshAssets();
        renderCanvas();

        const canvasWidth = clamp(state.editorLayout?.canvas?.width ?? 1100, 600, 2000);
        const canvasHeight = clamp(state.editorLayout?.canvas?.height ?? 1700, 900, 2600);
        const exportShell = document.createElement('div');
        exportShell.style.position = 'fixed';
        exportShell.style.left = '-20000px';
        exportShell.style.top = '0';
        exportShell.style.width = '0';
        exportShell.style.height = '0';
        exportShell.style.overflow = 'hidden';

        const clone = ui.canvas.cloneNode(true);
        if (!(clone instanceof HTMLElement)) {
            notify('error', 'No se pudo preparar el poster para exportar.');
            return;
        }
        clone.classList.add('is-export');
        clone.style.width = `${canvasWidth}px`;
        clone.style.height = `${canvasHeight}px`;
        clone.style.aspectRatio = 'auto';
        clone.querySelectorAll('.store-layout-item').forEach((item) => item.classList.remove('is-selected'));
        clone.querySelectorAll('.store-layout-item-handle').forEach((node) => node.remove());
        const previewWidthPx = Math.max(1, ui.canvas.getBoundingClientRect().width || ui.canvas.clientWidth || canvasWidth);
        const exportScale = Math.max(0.1, canvasWidth / previewWidthPx);
        clone.querySelectorAll('.store-layout-item').forEach((node) => {
            if (!(node instanceof HTMLElement)) return;
            const textNode = node.querySelector('.store-layout-item-text');
            if (!(textNode instanceof HTMLElement)) return;
            const baseFont = clamp(node.dataset.fontSizeBase || 24, 10, 120);
            const family = normalizeFontKey(node.dataset.fontFamily || 'calibri', 'calibri');
            textNode.style.fontSize = `${Math.max(8, round1(baseFont * exportScale))}px`;
            textNode.style.fontFamily = resolveFontCss(family);
            textNode.style.padding = `${Math.max(1, round1(2 * exportScale))}px ${Math.max(1, round1(3 * exportScale))}px`;
        });
        exportShell.appendChild(clone);
        document.body.appendChild(exportShell);

        try {
            const blob = await toBlob(clone, {
                cacheBust: true,
                pixelRatio: 1,
                backgroundColor: String(state.editorLayout.canvas.background || '#f7fbff'),
                width: canvasWidth,
                height: canvasHeight,
                fontEmbedCSS: '',
                skipFonts: true,
            });
            if (!(blob instanceof Blob)) {
                notify('error', 'No se pudo generar el PNG del poster.');
                return;
            }
            const branchLabel = sanitizeFilenamePart(branch?.codigo || branch?.nombre || `sucursal-${branchId}`) || `sucursal-${branchId}`;
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = `poster-qr-${branchLabel}.png`;
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.setTimeout(() => URL.revokeObjectURL(url), 2000);
        } catch {
            notify('error', 'No se pudo descargar el poster en PNG.');
        } finally {
            exportShell.remove();
        }
    };

    ui.tabButtons.forEach((button) => {
        if (!(button instanceof HTMLElement)) return;
        button.addEventListener('click', () => applyActiveTab(button.dataset.target || 'tienda'));
    });

    if (ui.globalForm instanceof HTMLFormElement) {
        ui.globalForm.addEventListener('submit', (event) => {
            event.preventDefault();
            void saveGlobalConfig();
        });
    }
    if (ui.branchSearch instanceof HTMLInputElement) {
        ui.branchSearch.addEventListener('input', () => renderBranchRows());
    }
    if (ui.branchList instanceof HTMLElement) {
        ui.branchList.addEventListener('input', (event) => {
            const target = event.target instanceof Element ? event.target : null;
            if (!target) return;
            const row = target.closest('[data-branch-id]');
            if (!(row instanceof HTMLElement)) return;
            const branchId = Number(row.dataset.branchId || 0);
            const branch = state.branches.find((item) => Number(item?.id || 0) === branchId);
            if (!branch) return;
            if (target.classList.contains('js-store-branch-enabled') && target instanceof HTMLInputElement) branch.tienda_online_habilitada = target.checked;
            if (target.classList.contains('js-store-branch-slug') && target instanceof HTMLInputElement) {
                const slug = normalizeSlug(target.value);
                target.value = slug;
                branch.tienda_online_slug = slug;
            }
            const urlNode = row.querySelector('.js-store-branch-url');
            const slug = normalizeSlug(branch.tienda_online_slug || '');
            const url = branch.tienda_online_habilitada ? resolveBranchUrl(slug) : '';
            if (urlNode instanceof HTMLElement) urlNode.textContent = url !== '' ? url : 'Tienda deshabilitada para esta sucursal.';
            const copyBtn = row.querySelector('.js-store-branch-copy');
            if (copyBtn instanceof HTMLButtonElement) copyBtn.disabled = url === '';
            renderStats();
            renderBranchOptions();
        });
        ui.branchList.addEventListener('click', (event) => {
            const target = event.target instanceof Element ? event.target.closest('.js-store-branch-copy') : null;
            if (!(target instanceof HTMLButtonElement)) return;
            const row = target.closest('[data-branch-id]');
            if (!(row instanceof HTMLElement)) return;
            const branchId = Number(row.dataset.branchId || 0);
            const branch = state.branches.find((item) => Number(item?.id || 0) === branchId);
            if (!branch) return;
            const url = resolveBranchUrl(branch.tienda_online_slug || '');
            if (url === '') {
                notify('warning', 'Define el slug y habilita la sucursal para copiar la URL publica.');
                return;
            }
            navigator.clipboard?.writeText(url).then(
                () => notify('success', 'URL publica copiada al portapapeles.'),
                () => notify('error', 'No se pudo copiar la URL publica.')
            );
        });
    }

    if (ui.templateForm instanceof HTMLFormElement) {
        ui.templateForm.addEventListener('submit', (event) => {
            event.preventDefault();
            void saveTemplateConfig();
        });
    }

    [ui.templateTitle, ui.templateSubtitle, ui.templateShowLogo, ui.templateLogoWidth, ui.templateQrSize, ui.templateShowSocials, ui.templateSocialQrSize, ui.templateAccent, ui.templateCanvasWidth, ui.templateCanvasHeight, ui.posterBranch]
        .forEach((node) => {
            if (!(node instanceof HTMLElement)) return;
            const eventName = node instanceof HTMLInputElement && (node.type === 'checkbox' || node.type === 'color') ? 'change' : 'input';
            node.addEventListener(eventName, () => {
                const cfg = readTemplatePayload();
                state.editorLayout = cfg.editor_layout;
                void refreshAssets().then(() => renderCanvas());
            });
            if (eventName !== 'change') node.addEventListener('change', () => {
                const cfg = readTemplatePayload();
                state.editorLayout = cfg.editor_layout;
                void refreshAssets().then(() => renderCanvas());
            });
        });

    if (ui.posterDownload instanceof HTMLButtonElement) ui.posterDownload.addEventListener('click', () => {
        void downloadPosterPng();
    });

    window.addEventListener('resize', () => {
        renderCanvas();
    });

    bindLayoutEvents();
    applyStateToInputs();
    renderStats();
    renderBranchRows();
    renderBranchOptions();
    applyActiveTab(state.activeTab, false);
    void refreshAssets().then(() => {
        renderCanvas();
        renderInspector();
    });
}

};

initConfiguracionTiendaOnlineModule(document);
window.addEventListener('bis:app-content-mounted', (event) => {
    const scope = event?.detail?.root instanceof HTMLElement ? event.detail.root : document;
    initConfiguracionTiendaOnlineModule(scope);
});
