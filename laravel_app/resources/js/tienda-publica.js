import { playScannerSound } from './scanner-sound';
import 'leaflet/dist/leaflet.css';
import markerIcon2xUrl from 'leaflet/dist/images/marker-icon-2x.png';
import markerIconUrl from 'leaflet/dist/images/marker-icon.png';
import markerShadowUrl from 'leaflet/dist/images/marker-shadow.png';

const root = document.getElementById('tienda-public-app');

if (root) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const bootstrapNode = document.getElementById('tienda-public-bootstrap');
    const alerts = () => window.BISAlerts || null;
    const notify = (type, message) => {
        const text = String(message || '').trim();
        if (text === '') return;
        const api = alerts();
        if (api?.toast) {
            api.toast(type, text);
            return;
        }
        window.alert(text);
    };
    const notifyModal = (type, title, message) => {
        const modalTitle = String(title || '').trim();
        const modalMessage = String(message || '').trim();
        if (modalTitle === '' && modalMessage === '') return;
        const api = alerts();
        if (api?.modal) {
            api.modal({
                type: String(type || 'info').trim() || 'info',
                title: modalTitle,
                message: modalMessage,
            });
            return;
        }
        window.alert(modalMessage || modalTitle);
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
    const toNumber = (value, fallback = 0) => {
        const parsed = Number.parseFloat(String(value ?? '').replace(',', '.'));
        return Number.isFinite(parsed) ? parsed : fallback;
    };
    const formatAmount = (value) => Number(value || 0).toLocaleString('es-VE', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
    const formatQty = (value) => {
        const numeric = toNumber(value, 0);
        const decimals = Math.abs(numeric % 1) > 0.0001 ? 3 : 0;
        return numeric.toLocaleString('es-VE', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals,
        });
    };
    const e = (value) => String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
    const trimText = (value) => String(value || '').trim();
    const normalizeCode = (value) => trimText(value).replace(/\s+/g, '').toUpperCase();
    const normalizePaymentReference = (value) => trimText(value).replace(/\D+/g, '').slice(0, 40);
    const normalizeDigits = (value) => String(value || '').replace(/\D+/g, '');
    const defaultPhoneCountryCode = '+58';
    const customerPhoneCountryCodes = ['58', '1', '57', '51', '56', '54', '52', '34', '593', '595', '598', '591', '507', '506', '503', '502', '504', '505', '53', '55'];
    const normalizePhoneCountryCode = (value, fallback = defaultPhoneCountryCode) => {
        const digits = normalizeDigits(value);
        if (digits === '') return fallback;
        return `+${digits.slice(0, 4)}`;
    };
    const splitWhatsappPhoneForForm = (rawPhone) => {
        const digits = normalizeDigits(rawPhone);
        if (digits === '') {
            return {
                countryCode: defaultPhoneCountryCode,
                localNumber: '',
            };
        }

        const matchCode = customerPhoneCountryCodes
            .slice()
            .sort((a, b) => b.length - a.length)
            .find((code) => digits.startsWith(code) && digits.length > code.length && (digits.length - code.length) >= 7);
        if (matchCode) {
            return {
                countryCode: `+${matchCode}`,
                localNumber: digits.slice(matchCode.length, matchCode.length + 15),
            };
        }

        const fallbackCode = normalizeDigits(defaultPhoneCountryCode);
        if (digits.startsWith(fallbackCode) && digits.length > fallbackCode.length) {
            return {
                countryCode: defaultPhoneCountryCode,
                localNumber: digits.slice(fallbackCode.length, fallbackCode.length + 15),
            };
        }

        return {
            countryCode: defaultPhoneCountryCode,
            localNumber: digits.slice(0, 15),
        };
    };
    const normalizeCustomerDocumentType = (value) => {
        const rawValue = String(value || '').trim().toLowerCase();
        const allowed = ['rif_j', 'rif_g', 'rif_v', 'rif_e', 'rif_p', 'cedula_v', 'cedula_e'];
        return allowed.includes(rawValue) ? rawValue : 'cedula_v';
    };
    const formatCustomerDocument = (type, rawDigits) => {
        const documentType = normalizeCustomerDocumentType(type);
        const digits = normalizeDigits(rawDigits).slice(0, 10);
        if (digits === '') return '';
        if (documentType.startsWith('rif_')) {
            const prefix = documentType.slice(-1).toUpperCase();
            if (digits.length === 1) return `${prefix}-${digits}`;
            const body = digits.slice(0, -1);
            const checkDigit = digits.slice(-1);
            return `${prefix}-${body}-${checkDigit}`;
        }

        const prefix = documentType.endsWith('_e') ? 'E' : 'V';
        return `${prefix}-${digits}`;
    };
    const parseCustomerDocumentForForm = (rawDocument) => {
        const rawValue = String(rawDocument || '').trim().toUpperCase();
        if (rawValue === '') {
            return {
                type: 'cedula_v',
                digits: '',
            };
        }

        const rifMatch = rawValue.match(/^([JGEVP])\s*-\s*(\d+)\s*-\s*(\d)$/);
        if (rifMatch) {
            const prefix = String(rifMatch[1] || '').toLowerCase();
            return {
                type: normalizeCustomerDocumentType(`rif_${prefix}`),
                digits: normalizeDigits(`${rifMatch[2] || ''}${rifMatch[3] || ''}`).slice(0, 10),
            };
        }

        const cedulaMatch = rawValue.match(/^([VE])\s*-\s*(\d+)$/);
        if (cedulaMatch) {
            const prefix = String(cedulaMatch[1] || '').toLowerCase();
            return {
                type: normalizeCustomerDocumentType(`cedula_${prefix}`),
                digits: normalizeDigits(cedulaMatch[2] || '').slice(0, 9),
            };
        }

        const compactMatch = rawValue.match(/^([JGEVP])(\d{2,})$/);
        if (compactMatch) {
            const prefix = String(compactMatch[1] || '').toLowerCase();
            const isRif = ['j', 'g', 'p'].includes(prefix);
            return {
                type: normalizeCustomerDocumentType(`${isRif ? 'rif' : 'cedula'}_${prefix}`),
                digits: normalizeDigits(compactMatch[2] || '').slice(0, 10),
            };
        }

        return {
            type: 'cedula_v',
            digits: normalizeDigits(rawValue).slice(0, 10),
        };
    };
    const normalizeCurrencyCode = (value) => {
        const normalized = trimText(value)
            .replace(/\s+/g, '')
            .replace(/\.+$/, '')
            .toUpperCase();

        if (normalized === '' || normalized === 'BS' || normalized === 'BOLIVAR' || normalized === 'BOLIVARES') {
            return 'VES';
        }
        if (normalized === '$' || normalized === 'US$' || normalized === 'DOLAR' || normalized === 'DOLARES') {
            return 'USD';
        }

        return normalized;
    };

    const branch = raw?.branch && typeof raw.branch === 'object' ? raw.branch : {};
    const branchSlug = trimText(root.dataset.branchSlug || branch?.tienda_online_slug || 'sucursal');
    const scopeStorageKey = `bis.tienda.scope.${branchSlug || 'global'}`;
    const orderStorageKey = `bis.tienda.order.${branchSlug || 'global'}`;
    const orderSessionStorageKey = `bis.tienda.order-session.${branchSlug || 'global'}`;
    const themeStorageKey = `bis.tienda.theme.${branchSlug || 'global'}`;
    const policyStorageKey = `bis.tienda.policy.${branchSlug || 'global'}`;
    const policyVersion = '2026-03-30-ve-1';

    const ui = {
        search: root.querySelector('.js-store-search'),
        category: root.querySelector('.js-store-category'),
        products: root.querySelector('.js-store-products'),
        themeToggle: root.querySelector('.js-store-theme-toggle'),
        orderLookupOpen: root.querySelector('.js-store-order-lookup-open'),
        cartToggle: root.querySelector('.js-store-cart-toggle'),
        cartClose: root.querySelector('.js-store-cart-close'),
        floatingWhatsapp: root.querySelector('.js-store-floating-whatsapp'),
        cartPanel: root.querySelector('.js-store-cart'),
        cartCount: root.querySelector('.js-store-cart-count'),
        cartList: root.querySelector('.js-store-cart-list'),
        cartTotal: root.querySelector('.js-store-cart-total'),
        cartTotalUsd: root.querySelector('.js-store-cart-total-usd'),
        promoModal: root.querySelector('.js-store-promo-modal'),
        promoDialog: root.querySelector('.js-store-promo-dialog'),
        promoClose: root.querySelector('.js-store-promo-close'),
        promoStage: root.querySelector('.js-store-promo-stage'),
        promoDots: root.querySelector('.js-store-promo-dots'),
        promoCounter: root.querySelector('.js-store-promo-counter'),
        promoPrev: root.querySelector('.js-store-promo-modal-prev'),
        promoNext: root.querySelector('.js-store-promo-modal-next'),
        checkoutModal: root.querySelector('.js-store-checkout-modal'),
        checkoutDialog: root.querySelector('.js-store-checkout-dialog'),
        checkoutClose: root.querySelector('.js-store-checkout-close'),
        checkoutSubtitle: root.querySelector('.js-store-checkout-subtitle'),
        checkoutBusy: root.querySelector('.js-store-checkout-busy'),
        checkoutBusyLabel: root.querySelector('.js-store-checkout-busy-label'),
        orderLookupModal: root.querySelector('.js-store-order-lookup-modal'),
        orderLookupClose: root.querySelector('.js-store-order-lookup-close'),
        orderLookupSubtitle: root.querySelector('.tienda-public-order-lookup-head .tienda-public-checkout-subtitle'),
        orderLookupFieldLabel: root.querySelector('.tienda-public-order-lookup-field span'),
        orderLookupDocument: root.querySelector('.js-store-order-lookup-document'),
        orderLookupSearch: root.querySelector('.js-store-order-lookup-search'),
        orderLookupStatus: root.querySelector('.js-store-order-lookup-status'),
        orderLookupResults: root.querySelector('.js-store-order-lookup-results'),
        checkoutItemsCount: root.querySelector('.js-store-checkout-items-count'),
        checkoutDeliverySummary: root.querySelector('.js-store-checkout-delivery-summary'),
        checkoutTotalVes: root.querySelector('.js-store-checkout-total-ves'),
        checkoutTotalUsd: root.querySelector('.js-store-checkout-total-usd'),
        checkoutShell: root.querySelector('.js-store-checkout-shell'),
        orderShell: root.querySelector('.js-store-order-shell'),
        stepIndicators: Array.from(root.querySelectorAll('.js-store-step-indicator')),
        stepPanels: Array.from(root.querySelectorAll('.js-store-step-panel')),
        customerDocumentType: root.querySelector('.js-store-customer-document-type'),
        customerDocument: root.querySelector('.js-store-customer-document'),
        customerName: root.querySelector('.js-store-customer-name'),
        customerPhoneCountry: root.querySelector('.js-store-customer-phone-country'),
        customerPhone: root.querySelector('.js-store-customer-phone'),
        customerAddress: root.querySelector('.js-store-customer-address'),
        customerLookup: root.querySelector('.js-store-customer-lookup'),
        customerStatus: root.querySelector('.js-store-customer-status'),
        saveCart: root.querySelector('.js-store-save-cart'),
        checkoutCancel: root.querySelector('.js-store-checkout-cancel'),
        stepNextButtons: Array.from(root.querySelectorAll('.js-store-step-next')),
        stepPrevButtons: Array.from(root.querySelectorAll('.js-store-step-prev')),
        deliveryTypeInputs: Array.from(root.querySelectorAll('.js-store-delivery-type')),
        deliveryPanel: root.querySelector('.js-store-delivery-panel'),
        deliveryMap: root.querySelector('.js-store-delivery-map'),
        deliveryMapStatus: root.querySelector('.js-store-delivery-map-status'),
        deliveryLoading: root.querySelector('.js-store-delivery-loading'),
        deliveryLoadingLabel: root.querySelector('.js-store-delivery-loading-label'),
        useCurrentLocation: root.querySelector('.js-store-use-current-location'),
        deliveryReference: root.querySelector('.js-store-delivery-reference'),
        deliveryKm: root.querySelector('.js-store-delivery-km'),
        deliveryEta: root.querySelector('.js-store-delivery-eta'),
        deliveryCost: root.querySelector('.js-store-delivery-cost'),
        paymentChoiceInputs: Array.from(root.querySelectorAll('.js-store-payment-choice')),
        paymentReportPanel: root.querySelector('.js-store-payment-report-panel'),
        paymentAccount: root.querySelector('.js-store-payment-account'),
        paymentAccountCard: root.querySelector('.js-store-payment-account-card'),
        paymentAccountLabel: root.querySelector('.js-store-payment-account-label'),
        paymentAccountMethod: root.querySelector('.js-store-payment-account-method'),
        paymentAccountBank: root.querySelector('.js-store-payment-account-bank'),
        paymentAccountHolder: root.querySelector('.js-store-payment-account-holder'),
        paymentAccountNumber: root.querySelector('.js-store-payment-account-number'),
        paymentAccountIdentifier: root.querySelector('.js-store-payment-account-identifier'),
        paymentAccountTarget: root.querySelector('.js-store-payment-account-target'),
        paymentAccountEmail: root.querySelector('.js-store-payment-account-email'),
        paymentAccountNote: root.querySelector('.js-store-payment-account-note'),
        paymentAccountCopy: root.querySelector('.js-store-payment-account-copy'),
        paymentReferenceGroup: root.querySelector('.js-store-payment-reference-group'),
        paymentReference: root.querySelector('.js-store-payment-reference'),
        paymentReferencePaste: root.querySelector('.js-store-payment-reference-paste'),
        quoteOrder: root.querySelector('.js-store-quote-order'),
        quoteSubtotalVes: root.querySelector('.js-store-quote-subtotal-ves'),
        quoteSubtotalUsd: root.querySelector('.js-store-quote-subtotal-usd'),
        quoteDeliveryVes: root.querySelector('.js-store-quote-delivery-ves'),
        quoteDeliveryUsd: root.querySelector('.js-store-quote-delivery-usd'),
        quoteTotalVes: root.querySelector('.js-store-quote-total-ves'),
        quoteTotalUsd: root.querySelector('.js-store-quote-total-usd'),
        quoteDeliveryType: root.querySelector('.js-store-quote-delivery-type'),
        quoteEta: root.querySelector('.js-store-quote-eta'),
        confirmOrder: root.querySelector('.js-store-confirm-order'),
        orderStatus: root.querySelector('.js-store-order-status'),
        orderTitle: root.querySelector('.js-store-order-title'),
        orderSubtitle: root.querySelector('.js-store-order-subtitle'),
        orderTotalVes: root.querySelector('.js-store-order-total-ves'),
        orderTotalUsd: root.querySelector('.js-store-order-total-usd'),
        orderDelivery: root.querySelector('.js-store-order-delivery'),
        orderEta: root.querySelector('.js-store-order-eta'),
        orderReference: root.querySelector('.js-store-order-reference'),
        orderWhatsapp: root.querySelector('.js-store-order-whatsapp'),
        orderFinish: root.querySelector('.js-store-order-finish'),
        message: root.querySelector('.js-store-message'),
        scannerModal: root.querySelector('.js-store-scanner-modal'),
        scannerWrap: root.querySelector('.js-store-scanner-wrap'),
        scannerVideo: root.querySelector('.js-store-scanner-video'),
        scannerStatus: root.querySelector('.js-store-scanner-status'),
        scannerClose: root.querySelector('.js-store-scanner-close'),
        scannerCartBtn: root.querySelector('.js-store-scanner-cart'),
        scannerCartCount: root.querySelector('.js-store-scanner-cart-count'),
        scannerOpenBtns: Array.from(root.querySelectorAll('.js-store-scanner-open')),
        scanName: root.querySelector('.js-store-scan-name'),
        scanVes: root.querySelector('.js-store-scan-ves'),
        scanUsd: root.querySelector('.js-store-scan-usd'),
        scanQty: root.querySelector('.js-store-scan-qty'),
        scanAdd: root.querySelector('.js-store-scan-add'),
        scanTotalVes: root.querySelector('.js-store-scan-total-ves'),
        scanTotalUsd: root.querySelector('.js-store-scan-total-usd'),
        scanTimer: root.querySelector('.js-store-scan-timer'),
        scanCode: root.querySelector('.js-store-scan-code'),
        policyModal: root.querySelector('.js-store-policy-modal'),
        policyTermsCheck: root.querySelector('.js-store-policy-terms-check'),
        policyPrivacyCheck: root.querySelector('.js-store-policy-privacy-check'),
        policyAccept: root.querySelector('.js-store-policy-accept'),
        policyDecline: root.querySelector('.js-store-policy-decline'),
    };

    const state = {
        products: [],
        categories: [],
        productCodeMap: new Map(),
        ambiguousProductCodes: new Set(),
        cart: new Map(),
        search: '',
        categoryId: '',
        syncing: false,
        syncPending: false,
        syncTimer: null,
        statusTimer: null,
        saving: false,
        quoting: false,
        confirming: false,
        scopeToken: null,
        orderToken: null,
        cartState: null,
        messageCaja: trimText(raw?.config?.mensaje_caja || 'Pase por caja con su nombre o cedula para cancelar.'),
        checkoutContext: raw?.checkout && typeof raw.checkout === 'object' ? raw.checkout : {},
        checkoutStep: 'cart',
        deliveryType: 'retiro',
        paymentStatus: 'pendiente',
        deliveryPaymentMode: 'contra_entrega',
        quote: null,
        order: null,
        deliveryLat: null,
        deliveryLng: null,
        deliveryMap: null,
        deliveryMarker: null,
        deliveryRouteLine: null,
        scannedProductId: null,
        scannedFlashTimer: null,
        scannerRunning: false,
        scannerStream: null,
        scannerDetector: null,
        scannerDetectTimer: null,
        scannerDetectBusy: false,
        scannerLastCode: '',
        scannerLastAt: 0,
        promoActiveIndex: 0,
        promoModalIndex: 0,
        scannerSelectionProductId: null,
        scannerSelectionCode: '',
        scannerSelectionQty: 1,
        scannerSelectionTimer: null,
        scannerSelectionSeconds: 0,
        scannerSelectionTicker: null,
        leafletLoading: null,
        deliveryMapLoading: null,
        autoQuoteTimer: null,
        orderSessionResetTimer: null,
        lookupOrders: [],
        lookupExpandedItems: new Set(),
        lookupLoading: false,
        activeTheme: 'dark',
        customerLookupLoading: false,
        customerLocked: false,
        customerLookupResolved: false,
        syncPromise: null,
        cartDirty: false,
        cartRenderSignature: '',
        productRenderSignature: '',
        orderRenderSignature: '',
        appliedCartSignature: '',
        lastUiInteractionAt: 0,
    };

    const markUiInteraction = () => {
        state.lastUiInteractionAt = Date.now();
    };

    const buildCartEntriesSignature = (entries) => JSON.stringify(
        (Array.isArray(entries) ? entries : [])
            .map((row) => ({
                producto_id: Number(row?.producto_id || row?.item_id || 0),
                descripcion: trimText(row?.descripcion || ''),
                precio_unitario: Number(toNumber(row?.precio_unitario, 0).toFixed(4)),
                precio_unitario_usd: Number(toNumber(row?.precio_unitario_usd, 0).toFixed(4)),
                cantidad: Number(toNumber(row?.cantidad, 0).toFixed(4)),
            }))
            .filter((row) => row.producto_id > 0 && row.cantidad > 0)
            .sort((a, b) => a.producto_id - b.producto_id)
    );

    const currentCartSignature = () => buildCartEntriesSignature(Array.from(state.cart.values()));

    const buildOrderSignature = (order) => {
        if (!order || typeof order !== 'object') return '';

        return JSON.stringify({
            id: Number(order?.id || 0),
            estado: trimText(order?.estado || ''),
            payment_status: trimText(order?.payment_status || ''),
            tipo_entrega: trimText(order?.tipo_entrega || ''),
            total_ves: Number(toNumber(order?.total_ves, 0).toFixed(2)),
            total_usd: Number(toNumber(order?.total_usd, 0).toFixed(2)),
            delivery_costo_ves: Number(toNumber(order?.delivery_costo_ves, 0).toFixed(2)),
            delivery_costo_usd: Number(toNumber(order?.delivery_costo_usd, 0).toFixed(2)),
            delivery_eta_label: trimText(order?.delivery_eta_label || ''),
            whatsapp_url: trimText(order?.whatsapp_url || ''),
            public_token: trimText(order?.public_token || ''),
        });
    };

    const rebuildCartStateFromItems = (items) => {
        state.cart = new Map();
        (Array.isArray(items) ? items : []).forEach((item) => {
            const productId = Number(item?.producto_id || item?.item_id || 0);
            if (productId <= 0) return;
            const unitVes = toNumber(item?.precio_unitario, 0);
            state.cart.set(productId, {
                producto_id: productId,
                descripcion: String(item?.descripcion || 'Producto'),
                precio_unitario: unitVes,
                precio_unitario_usd: toNumber(item?.precio_unitario_usd, resolveUsdUnitFromProduct(productId, unitVes)),
                cantidad: toNumber(item?.cantidad, 0),
            });
        });
    };

    const shouldPauseStatusRefresh = () => {
        if (document.hidden) return true;
        if (state.syncing || state.quoting || state.confirming || state.customerLookupLoading || state.lookupLoading) {
            return true;
        }
        if (state.syncTimer || state.autoQuoteTimer) {
            return true;
        }

        return (Date.now() - Number(state.lastUiInteractionAt || 0)) < 1200;
    };

    const readScopeToken = () => {
        const inStorage = trimText(window.localStorage.getItem(scopeStorageKey));
        return /^[A-Za-z0-9._:-]{16,64}$/.test(inStorage) ? inStorage : null;
    };

    const writeScopeToken = (token) => {
        const clean = trimText(token);
        if (!/^[A-Za-z0-9._:-]{16,64}$/.test(clean)) return;
        state.scopeToken = clean;
        window.localStorage.setItem(scopeStorageKey, clean);
    };

    const clearScopeToken = () => {
        state.scopeToken = null;
        window.localStorage.removeItem(scopeStorageKey);
    };

    const readOrderToken = () => {
        const inStorage = trimText(window.localStorage.getItem(orderStorageKey));
        return /^[A-Za-z0-9._:-]{16,64}$/.test(inStorage) ? inStorage : null;
    };

    const writeOrderToken = (token) => {
        const clean = trimText(token);
        if (!/^[A-Za-z0-9._:-]{16,64}$/.test(clean)) return;
        state.orderToken = clean;
        window.localStorage.setItem(orderStorageKey, clean);
    };

    const clearOrderToken = () => {
        state.orderToken = null;
        window.localStorage.removeItem(orderStorageKey);
    };

    const readOrderSessionMeta = () => {
        try {
            const rawValue = window.localStorage.getItem(orderSessionStorageKey);
            if (trimText(rawValue) === '') return null;
            const parsed = JSON.parse(rawValue || '{}');
            if (!parsed || typeof parsed !== 'object') return null;
            const token = trimText(parsed.token || '');
            const expiresAt = Number(parsed.expiresAt || 0);
            if (token === '' || !Number.isFinite(expiresAt) || expiresAt <= 0) return null;
            return {
                token,
                expiresAt,
            };
        } catch {
            return null;
        }
    };

    const writeOrderSessionMeta = (token, expiresAt) => {
        const cleanToken = trimText(token);
        const cleanExpiresAt = Number(expiresAt || 0);
        if (cleanToken === '' || !Number.isFinite(cleanExpiresAt) || cleanExpiresAt <= 0) return;
        window.localStorage.setItem(orderSessionStorageKey, JSON.stringify({
            token: cleanToken,
            expiresAt: cleanExpiresAt,
        }));
    };

    const clearOrderSessionMeta = () => {
        window.localStorage.removeItem(orderSessionStorageKey);
    };

    const readStoredTheme = () => {
        const saved = trimText(window.localStorage.getItem(themeStorageKey)).toLowerCase();
        return saved === 'light' ? 'light' : 'dark';
    };

    const syncThemeToggle = () => {
        if (!(ui.themeToggle instanceof HTMLButtonElement)) return;
        const isDark = state.activeTheme !== 'light';
        ui.themeToggle.setAttribute('title', isDark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro');
        ui.themeToggle.setAttribute('aria-label', isDark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro');
        ui.themeToggle.innerHTML = isDark
            ? '<i class="bi bi-sun"></i>'
            : '<i class="bi bi-moon-stars"></i>';
    };

    const applyTheme = (theme) => {
        state.activeTheme = theme === 'light' ? 'light' : 'dark';
        document.body.classList.toggle('is-dark', state.activeTheme === 'dark');
        document.body.classList.toggle('is-light', state.activeTheme === 'light');
        document.body.dataset.storeTheme = state.activeTheme;
        window.localStorage.setItem(themeStorageKey, state.activeTheme);
        syncThemeToggle();
    };

    const hasAcceptedPolicy = () => trimText(window.localStorage.getItem(policyStorageKey)) === policyVersion;

    const setPolicyModalOpen = (open) => {
        if (!(ui.policyModal instanceof HTMLElement)) return;
        const shouldOpen = Boolean(open);
        ui.policyModal.hidden = !shouldOpen;
        ui.policyModal.classList.toggle('is-open', shouldOpen);
        document.body.classList.toggle('tienda-public-policy-open', shouldOpen);
    };

    const syncPolicyAcceptButton = () => {
        const acceptedTerms = ui.policyTermsCheck instanceof HTMLInputElement && ui.policyTermsCheck.checked;
        const acceptedPrivacy = ui.policyPrivacyCheck instanceof HTMLInputElement && ui.policyPrivacyCheck.checked;
        if (ui.policyAccept instanceof HTMLButtonElement) {
            ui.policyAccept.disabled = !(acceptedTerms && acceptedPrivacy);
        }
    };

    const acceptStorePolicy = () => {
        window.localStorage.setItem(policyStorageKey, policyVersion);
        setPolicyModalOpen(false);
    };

    const isActiveOrderState = (order = state.order) => {
        if (!order || typeof order !== 'object') return false;
        const status = trimText(order?.estado || '').toLowerCase();
        return status !== '' && !['finalizado', 'cancelado'].includes(status);
    };

    const activeOrderSessionRemainingMs = () => {
        const session = readOrderSessionMeta();
        if (!session || trimText(state.orderToken || '') === '' || session.token !== trimText(state.orderToken || '')) {
            return 0;
        }
        return Math.max(0, session.expiresAt - Date.now());
    };

    const buildFrozenOrderMessage = () => {
        const remainingMs = activeOrderSessionRemainingMs();
        const remainingSeconds = Math.ceil(remainingMs / 1000);
        if (remainingSeconds > 0) {
            return `Este pedido ya fue registrado. La tienda se limpiara sola en ${remainingSeconds}s para crear uno nuevo.`;
        }
        return 'Este pedido ya fue registrado. Espera un momento para iniciar uno nuevo.';
    };

    const paymentAccounts = () => Array.isArray(state.checkoutContext?.payment_accounts) ? state.checkoutContext.payment_accounts : [];

    const branchContext = () => state.checkoutContext?.branch && typeof state.checkoutContext.branch === 'object'
        ? state.checkoutContext.branch
        : branch;

    const localGeolocationHosts = new Set(['localhost', '127.0.0.1', '::1']);
    const canUseBrowserGeolocation = () => window.isSecureContext || localGeolocationHosts.has(trimText(window.location.hostname).toLowerCase());

    const buildStoreWhatsappLink = () => {
        const branchData = branchContext();
        const rawUrl = trimText(branchData?.tienda_whatsapp_url || '');
        if (rawUrl === '') return '';

        try {
            const parsed = new URL(rawUrl, window.location.href);
            if (!parsed.searchParams.has('text')) {
                parsed.searchParams.set('text', 'Hola, deseo informacion sobre la tienda online y el estado de mi pedido.');
            }
            return parsed.toString();
        } catch {
            return rawUrl;
        }
    };

    const syncFloatingWhatsapp = () => {
        if (!(ui.floatingWhatsapp instanceof HTMLAnchorElement)) return;
        const link = buildStoreWhatsappLink();
        ui.floatingWhatsapp.hidden = link === '';
        if (link !== '') {
            ui.floatingWhatsapp.href = link;
        }
    };

    const setCustomerStatus = (message, tone = '') => {
        if (!(ui.customerStatus instanceof HTMLElement)) return;
        ui.customerStatus.textContent = trimText(message) || 'Ingresa el documento y usa la lupa para buscar si el cliente ya existe.';
        ui.customerStatus.classList.toggle('is-success', tone === 'success');
        ui.customerStatus.classList.toggle('is-warning', tone === 'warning');
        ui.customerStatus.classList.toggle('is-danger', tone === 'danger');
    };

    const syncCustomerDocumentInputUi = () => {
        const type = normalizeCustomerDocumentType(ui.customerDocumentType?.value || 'cedula_v');
        if (ui.customerDocumentType instanceof HTMLSelectElement) {
            ui.customerDocumentType.value = type;
        }
        if (ui.customerDocument instanceof HTMLInputElement) {
            ui.customerDocument.placeholder = '00000000';
            ui.customerDocument.maxLength = type.startsWith('rif_') ? 10 : 9;
        }
    };

    const resolveCustomerDocumentValue = () => formatCustomerDocument(
        ui.customerDocumentType?.value || 'cedula_v',
        ui.customerDocument?.value || ''
    );

    const applyCustomerDocumentToForm = (rawDocument) => {
        const parsed = parseCustomerDocumentForForm(rawDocument);
        if (ui.customerDocumentType instanceof HTMLSelectElement) {
            ui.customerDocumentType.value = normalizeCustomerDocumentType(parsed.type);
        }
        syncCustomerDocumentInputUi();
        if (ui.customerDocument instanceof HTMLInputElement) {
            ui.customerDocument.value = normalizeDigits(parsed.digits).slice(0, ui.customerDocument.maxLength || 10);
        }
    };

    const resolveCustomerPhoneValue = () => {
        const localDigits = normalizeDigits(ui.customerPhone?.value || '').slice(0, 15);
        if (localDigits === '') return '';
        const countryCode = normalizePhoneCountryCode(ui.customerPhoneCountry?.value || defaultPhoneCountryCode, defaultPhoneCountryCode);
        if (ui.customerPhoneCountry instanceof HTMLInputElement) {
            ui.customerPhoneCountry.value = countryCode;
        }
        return `${countryCode}${localDigits}`;
    };

    const applyCustomerPhoneToForm = (rawPhone) => {
        const parsed = splitWhatsappPhoneForForm(rawPhone);
        if (ui.customerPhoneCountry instanceof HTMLInputElement) {
            ui.customerPhoneCountry.value = normalizePhoneCountryCode(parsed.countryCode, defaultPhoneCountryCode);
        }
        if (ui.customerPhone instanceof HTMLInputElement) {
            ui.customerPhone.value = normalizeDigits(parsed.localNumber).slice(0, 15);
        }
    };

    const syncCustomerLookupButton = () => {
        if (!(ui.customerLookup instanceof HTMLButtonElement)) return;
        if (!ui.customerLookup.dataset.defaultIcon) {
            ui.customerLookup.dataset.defaultIcon = '<i class="bi bi-search"></i>';
        }

        if (state.customerLookupLoading) {
            ui.customerLookup.disabled = true;
            ui.customerLookup.setAttribute('aria-busy', 'true');
            ui.customerLookup.setAttribute('title', 'Buscando cliente');
            ui.customerLookup.setAttribute('aria-label', 'Buscando cliente');
            ui.customerLookup.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>';
            return;
        }

        ui.customerLookup.disabled = false;
        ui.customerLookup.removeAttribute('aria-busy');
        if (state.customerLocked) {
            ui.customerLookup.setAttribute('title', 'Cambiar documento');
            ui.customerLookup.setAttribute('aria-label', 'Cambiar documento');
            ui.customerLookup.innerHTML = '<i class="bi bi-arrow-repeat"></i>';
            return;
        }

        ui.customerLookup.setAttribute('title', 'Buscar cliente');
        ui.customerLookup.setAttribute('aria-label', 'Buscar cliente');
        ui.customerLookup.innerHTML = ui.customerLookup.dataset.defaultIcon || '<i class="bi bi-search"></i>';
    };

    const setCustomerDocumentLocked = (locked) => {
        state.customerLocked = Boolean(locked);
        if (ui.customerDocumentType instanceof HTMLSelectElement) {
            ui.customerDocumentType.disabled = state.customerLocked;
            ui.customerDocumentType.classList.toggle('is-readonly', state.customerLocked);
        }
        if (ui.customerDocument instanceof HTMLInputElement) {
            ui.customerDocument.readOnly = state.customerLocked;
            ui.customerDocument.classList.toggle('is-readonly', state.customerLocked);
        }
        syncCustomerLookupButton();
    };

    const setCustomerFieldsEnabled = (enabled) => {
        const available = Boolean(enabled);
        if (ui.customerName instanceof HTMLInputElement) {
            ui.customerName.disabled = !available;
            ui.customerName.classList.toggle('is-readonly', !available);
        }
        if (ui.customerPhone instanceof HTMLInputElement) {
            ui.customerPhone.disabled = !available;
            ui.customerPhone.classList.toggle('is-readonly', !available);
        }
        if (ui.customerPhoneCountry instanceof HTMLInputElement) {
            ui.customerPhoneCountry.disabled = !available;
            ui.customerPhoneCountry.classList.toggle('is-readonly', !available);
        }
        if (ui.customerAddress instanceof HTMLTextAreaElement) {
            ui.customerAddress.disabled = !available;
            ui.customerAddress.classList.toggle('is-readonly', !available);
        }
    };

    const clearCustomerIdentity = (preserveDocument = true) => {
        if (!preserveDocument) {
            if (ui.customerDocumentType instanceof HTMLSelectElement) {
                ui.customerDocumentType.value = 'cedula_v';
            }
            if (ui.customerDocument instanceof HTMLInputElement) {
                ui.customerDocument.value = '';
            }
            syncCustomerDocumentInputUi();
        }
        if (ui.customerName instanceof HTMLInputElement) ui.customerName.value = '';
        applyCustomerPhoneToForm('');
        if (ui.customerAddress instanceof HTMLTextAreaElement) ui.customerAddress.value = '';
        state.customerLookupResolved = false;
        setCustomerDocumentLocked(false);
        setCustomerFieldsEnabled(false);
        setCustomerStatus('');
    };

    const setDeliveryMapStatus = (message, tone = '') => {
        if (!(ui.deliveryMapStatus instanceof HTMLElement)) return;
        ui.deliveryMapStatus.textContent = trimText(message) || 'Usa tu GPS o toca el mapa para marcar el punto de entrega.';
        ui.deliveryMapStatus.classList.toggle('is-warning', tone === 'warning');
        ui.deliveryMapStatus.classList.toggle('is-danger', tone === 'danger');
    };

    const setDeliveryQuoteLoading = (loading, message = 'Calculando costo del delivery...') => {
        if (ui.deliveryLoading instanceof HTMLElement) {
            ui.deliveryLoading.hidden = !loading;
        }
        if (ui.deliveryLoadingLabel instanceof HTMLElement) {
            ui.deliveryLoadingLabel.textContent = trimText(message) || 'Calculando costo del delivery...';
        }
    };

    const setCheckoutBusy = (loading, message = 'Procesando...') => {
        if (!(ui.checkoutBusy instanceof HTMLElement)) return;
        ui.checkoutBusy.hidden = !loading;
        ui.checkoutBusy.classList.toggle('is-open', Boolean(loading));
        if (ui.checkoutBusyLabel instanceof HTMLElement) {
            ui.checkoutBusyLabel.textContent = trimText(message) || 'Procesando...';
        }
    };

    const resolveCheckoutSummaryMetrics = () => {
        const cartTotalVes = recalcCartTotal();
        const cartTotalUsd = recalcCartTotalUsd();
        const order = state.order && typeof state.order === 'object' ? state.order : null;
        if (order) {
            const isOrderDelivery = trimText(order?.tipo_entrega || '').toLowerCase() === 'delivery';
            const deliveryVes = isOrderDelivery ? toNumber(order?.delivery_costo_ves, 0) : 0;
            const deliveryUsd = isOrderDelivery ? toNumber(order?.delivery_costo_usd, 0) : 0;

            return {
                cartTotalVes,
                cartTotalUsd,
                deliveryVes,
                deliveryUsd,
                totalVes: toNumber(order?.total_ves, cartTotalVes + deliveryVes),
                totalUsd: toNumber(order?.total_usd, cartTotalUsd + deliveryUsd),
                deliveryLabel: !isOrderDelivery
                    ? 'Sin delivery'
                    : `USD ${formatAmount(deliveryUsd)} | Bs ${formatAmount(deliveryVes)}`,
                hasQuote: isOrderDelivery,
            };
        }

        const quote = state.quote && typeof state.quote === 'object' ? state.quote : null;
        const isDelivery = state.deliveryType === 'delivery';
        const deliveryVes = isDelivery ? toNumber(quote?.delivery_costo_ves, 0) : 0;
        const deliveryUsd = isDelivery ? toNumber(quote?.delivery_costo_usd, 0) : 0;
        const totalVes = isDelivery && quote ? toNumber(quote?.total_ves, cartTotalVes + deliveryVes) : cartTotalVes;
        const totalUsd = isDelivery && quote ? toNumber(quote?.total_usd, cartTotalUsd + deliveryUsd) : cartTotalUsd;
        const deliveryLabel = !isDelivery
            ? 'Sin delivery'
            : quote
                ? `USD ${formatAmount(deliveryUsd)} | Bs ${formatAmount(deliveryVes)}`
                : 'Por calcular';

        return {
            cartTotalVes,
            cartTotalUsd,
            deliveryVes,
            deliveryUsd,
            totalVes,
            totalUsd,
            deliveryLabel,
            hasQuote: Boolean(quote),
        };
    };

    const paymentCurrencyPrefix = (currency) => normalizeCurrencyCode(currency) === 'VES'
        ? 'Bs'
        : normalizeCurrencyCode(currency);

    const resolvePaymentAccountTarget = (account) => {
        const metrics = resolveCheckoutSummaryMetrics();
        const currency = normalizeCurrencyCode(account?.moneda || 'VES');
        const rateToVes = Math.max(0, toNumber(account?.tasa_a_ves, 0));
        const hasResolvedTotal = metrics.hasQuote || state.deliveryType !== 'delivery';
        let amount = Math.max(0, toNumber(metrics.totalVes, 0));

        if (currency === 'USD') {
            amount = Math.max(0, toNumber(metrics.totalUsd, 0));
        } else if (currency !== 'VES' && rateToVes > 0) {
            amount = Math.max(0, Number((toNumber(metrics.totalVes, 0) / rateToVes).toFixed(2)));
        }

        return {
            currency,
            rateToVes,
            amount,
            prefix: paymentCurrencyPrefix(currency),
            display: `${paymentCurrencyPrefix(currency)} ${formatAmount(amount)}`,
            contextLabel: hasResolvedTotal ? 'Monto a transferir' : 'Monto parcial',
        };
    };

    const promoSlides = () => {
        const branchData = branchContext();
        const branchName = trimText(branchData?.nombre || branchData?.codigo || 'Tienda online');
        const deliveryActive = Boolean(branchData?.delivery_activo);

        return [
            {
                tone: 'one',
                eyebrow: 'Imagen 01',
                title: branchName,
                caption: 'Banner principal',
            },
            {
                tone: 'two',
                eyebrow: 'Imagen 02',
                title: 'Promocion del dia',
                caption: 'Espacio para combos',
            },
            {
                tone: 'three',
                eyebrow: 'Imagen 03',
                title: deliveryActive ? 'Delivery activo' : 'Novedades',
                caption: deliveryActive ? 'Espacio para anuncios de entrega' : 'Espacio para lanzamientos',
            },
        ];
    };

    const normalizePromoIndex = (value, slides = promoSlides()) => {
        if (!slides.length) return 0;
        const parsed = Number(value || 0);
        const integer = Number.isFinite(parsed) ? Math.trunc(parsed) : 0;
        return ((integer % slides.length) + slides.length) % slides.length;
    };

    const buildPromoDots = (slides, activeIndex, controlClass) => slides.map((slide, index) => `
        <button
            type="button"
            class="tienda-public-promo-dot ${index === activeIndex ? 'is-active' : ''} ${controlClass}"
            data-promo-index="${index}"
            aria-label="${e(`Mostrar ${slide.eyebrow}`)}"
            aria-pressed="${index === activeIndex ? 'true' : 'false'}"
        ></button>
    `).join('');

    const buildPromoVisual = (slide, index, viewer = false) => `
        <div class="tienda-public-promo-visual tienda-public-promo-visual--${e(slide.tone)}${viewer ? ' is-viewer' : ''}">
            <div class="tienda-public-promo-copy">
                <small>${e(slide.eyebrow)}</small>
                <strong>${e(slide.title)}</strong>
                <span>${e(slide.caption)}</span>
            </div>
            ${viewer ? '' : `
                <button
                    type="button"
                    class="btn btn-icon-only tienda-public-promo-open js-store-promo-open"
                    data-promo-index="${index}"
                    aria-label="Ampliar publicidad"
                    title="Ampliar publicidad"
                >
                    <i class="bi bi-arrows-fullscreen"></i>
                </button>
            `}
        </div>
    `;

    const buildPromoShowcaseCard = () => {
        const slides = promoSlides();
        const activeIndex = normalizePromoIndex(state.promoActiveIndex, slides);
        const activeSlide = slides[activeIndex] || {
            tone: 'one',
            eyebrow: 'Imagen 01',
            title: 'Publicidad',
            caption: 'Espacio reservado',
        };

        return `
            <article class="tienda-public-product-card tienda-public-product-card--promo" aria-label="Espacio promocional de la tienda">
                <div class="tienda-public-promo-stage">
                    <span class="tienda-public-promo-badge">
                        <i class="bi bi-megaphone-fill" aria-hidden="true"></i>
                        Publicidad
                    </span>
                    ${buildPromoVisual(activeSlide, activeIndex)}
                    <button type="button" class="btn btn-icon-only tienda-public-promo-nav is-prev js-store-promo-prev" aria-label="Imagen anterior" title="Imagen anterior">
                        <i class="bi bi-chevron-left"></i>
                    </button>
                    <button type="button" class="btn btn-icon-only tienda-public-promo-nav is-next js-store-promo-next" aria-label="Imagen siguiente" title="Imagen siguiente">
                        <i class="bi bi-chevron-right"></i>
                    </button>
                </div>
                <div class="tienda-public-promo-meta">
                    <div class="tienda-public-promo-dots" aria-label="Imagenes promocionales">
                        ${buildPromoDots(slides, activeIndex, 'js-store-promo-dot')}
                    </div>
                    <small>${activeIndex + 1}/${slides.length}</small>
                </div>
            </article>
        `;
    };

    const renderPromoGallery = () => {
        if (!(ui.promoStage instanceof HTMLElement)) return;

        const slides = promoSlides();
        if (!slides.length) {
            ui.promoStage.innerHTML = '';
            if (ui.promoDots instanceof HTMLElement) ui.promoDots.innerHTML = '';
            if (ui.promoCounter instanceof HTMLElement) ui.promoCounter.textContent = '0/0';
            return;
        }

        const activeIndex = normalizePromoIndex(state.promoModalIndex, slides);
        const activeSlide = slides[activeIndex];
        state.promoModalIndex = activeIndex;

        ui.promoStage.innerHTML = buildPromoVisual(activeSlide, activeIndex, true);
        if (ui.promoDots instanceof HTMLElement) {
            ui.promoDots.innerHTML = buildPromoDots(slides, activeIndex, 'js-store-promo-modal-dot');
        }
        if (ui.promoCounter instanceof HTMLElement) {
            ui.promoCounter.textContent = `${activeIndex + 1}/${slides.length}`;
        }
    };

    const setPromoGalleryOpen = (open, index = state.promoActiveIndex) => {
        if (!(ui.promoModal instanceof HTMLElement)) return;

        const shouldOpen = Boolean(open);
        if (shouldOpen) {
            state.promoModalIndex = normalizePromoIndex(index);
            renderPromoGallery();
        }

        ui.promoModal.hidden = !shouldOpen;
        ui.promoModal.classList.toggle('is-open', shouldOpen);
        document.body.classList.toggle('tienda-public-promo-open', shouldOpen);
    };

    const copyTextToClipboard = async (value) => {
        const text = trimText(value);
        if (text === '') return false;

        if (navigator.clipboard?.writeText) {
            await navigator.clipboard.writeText(text);
            return true;
        }

        const probe = document.createElement('textarea');
        probe.value = text;
        probe.setAttribute('readonly', 'readonly');
        probe.style.position = 'fixed';
        probe.style.opacity = '0';
        probe.style.pointerEvents = 'none';
        document.body.appendChild(probe);
        probe.focus();
        probe.select();

        let copied = false;
        try {
            copied = document.execCommand('copy');
        } finally {
            probe.remove();
        }

        return copied;
    };

    const setQuoteOrderPending = (pending, label = 'Revisar total') => {
        if (!(ui.quoteOrder instanceof HTMLButtonElement)) return;
        if (!ui.quoteOrder.dataset.defaultHtml) {
            ui.quoteOrder.dataset.defaultHtml = ui.quoteOrder.innerHTML;
        }

        if (pending) {
            ui.quoteOrder.disabled = true;
            ui.quoteOrder.setAttribute('aria-busy', 'true');
            ui.quoteOrder.innerHTML = `<span class="spinner-border spinner-border-sm" aria-hidden="true"></span><span>${e(label)}</span>`;
            return;
        }

        ui.quoteOrder.disabled = false;
        ui.quoteOrder.removeAttribute('aria-busy');
        ui.quoteOrder.innerHTML = ui.quoteOrder.dataset.defaultHtml || 'Revisar total';
    };

    const refreshDeliveryMapViewport = (delays = [0]) => {
        if (!state.deliveryMap || typeof state.deliveryMap.invalidateSize !== 'function') return;
        const queue = Array.isArray(delays) ? delays : [delays];
        queue.forEach((delay) => {
            window.setTimeout(() => {
                if (!state.deliveryMap || typeof state.deliveryMap.invalidateSize !== 'function') return;
                state.deliveryMap.invalidateSize();
            }, Math.max(0, Number(delay) || 0));
        });
    };

    const clearDeliveryRouteLine = () => {
        if (
            state.deliveryMap
            && state.deliveryRouteLine
            && typeof state.deliveryMap.removeLayer === 'function'
        ) {
            state.deliveryMap.removeLayer(state.deliveryRouteLine);
        }
        state.deliveryRouteLine = null;
    };

    const normalizeRoutePath = (path) => {
        if (!Array.isArray(path)) return [];
        const points = [];
        path.forEach((point) => {
            if (!Array.isArray(point) || point.length < 2) return;
            const lat = Number(point[0]);
            const lng = Number(point[1]);
            if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;
            if (Math.abs(lat) > 90 || Math.abs(lng) > 180) return;
            points.push([lat, lng]);
        });
        return points;
    };

    const fallbackRoutePath = () => {
        if (state.deliveryLat === null || state.deliveryLng === null) return [];
        const branchData = branchContext();
        const originLat = toNumber(branchData?.tienda_latitud, NaN);
        const originLng = toNumber(branchData?.tienda_longitud, NaN);
        const destLat = Number(state.deliveryLat);
        const destLng = Number(state.deliveryLng);
        if (
            !Number.isFinite(originLat)
            || !Number.isFinite(originLng)
            || !Number.isFinite(destLat)
            || !Number.isFinite(destLng)
        ) {
            return [];
        }

        return [[originLat, originLng], [destLat, destLng]];
    };

    const drawDeliveryRouteLine = async (options = {}) => {
        const preferQuote = Object.prototype.hasOwnProperty.call(options, 'preferQuote')
            ? Boolean(options.preferQuote)
            : true;
        const fitBounds = Boolean(options.fitBounds);
        if (state.deliveryType !== 'delivery') {
            clearDeliveryRouteLine();
            return;
        }

        await ensureDeliveryMap();
        if (!state.deliveryMap || !window.L?.polyline) return;

        let path = [];
        if (preferQuote) {
            path = normalizeRoutePath(state.quote?.route_path);
        }
        if (path.length < 2) {
            path = fallbackRoutePath();
        }
        if (path.length < 2) {
            clearDeliveryRouteLine();
            return;
        }

        clearDeliveryRouteLine();
        state.deliveryRouteLine = window.L.polyline(path, {
            color: '#0d6efd',
            weight: 5,
            opacity: 0.85,
            lineCap: 'round',
            lineJoin: 'round',
        }).addTo(state.deliveryMap);

        if (fitBounds && typeof state.deliveryRouteLine.getBounds === 'function') {
            const bounds = state.deliveryRouteLine.getBounds();
            if (bounds?.isValid?.()) {
                state.deliveryMap.fitBounds(bounds, {
                    padding: [24, 24],
                    maxZoom: 15,
                });
            }
        }
    };

    const loadLeaflet = async () => {
        if (window.L?.map) {
            return window.L;
        }
        if (state.leafletLoading) {
            return state.leafletLoading;
        }
        state.leafletLoading = import('leaflet')
            .then((module) => {
                const Leaflet = module.default || module;
                if (Leaflet?.Icon?.Default) {
                    Leaflet.Icon.Default.mergeOptions({
                        iconRetinaUrl: markerIcon2xUrl,
                        iconUrl: markerIconUrl,
                        shadowUrl: markerShadowUrl,
                    });
                }
                window.L = Leaflet;
                return Leaflet;
            })
            .catch((error) => {
                state.leafletLoading = null;
                throw error;
            });
        return state.leafletLoading;
    };

    const syncCheckoutModeFromInputs = () => {
        const deliveryTypeInput = ui.deliveryTypeInputs.find((input) => input instanceof HTMLInputElement && input.checked);
        if (deliveryTypeInput instanceof HTMLInputElement) {
            state.deliveryType = deliveryTypeInput.value === 'delivery' ? 'delivery' : 'retiro';
        }
        const paymentChoiceInput = ui.paymentChoiceInputs.find((input) => input instanceof HTMLInputElement && input.checked);
        const paymentChoice = paymentChoiceInput instanceof HTMLInputElement ? paymentChoiceInput.value : 'later';
        if (paymentChoice === 'now') {
            state.paymentStatus = 'reportado';
            state.deliveryPaymentMode = state.deliveryType === 'delivery' ? 'junto_pedido' : 'en_tienda';
        } else {
            state.paymentStatus = 'pendiente';
            state.deliveryPaymentMode = state.deliveryType === 'delivery' ? 'contra_entrega' : 'en_tienda';
        }
    };

    const setCheckoutStep = (step, options = {}) => {
        const allowed = ['cart', 'cliente', 'entrega', 'pago', 'confirmacion', 'pedido'];
        const nextStep = allowed.includes(String(step || '')) ? String(step) : 'cart';
        const shouldOpenModal = Object.prototype.hasOwnProperty.call(options, 'openModal')
            ? Boolean(options.openModal)
            : ['cliente', 'entrega', 'pago', 'confirmacion', 'pedido'].includes(nextStep);
        state.checkoutStep = nextStep;
        setCheckoutModalOpen(shouldOpenModal);

        if (ui.checkoutShell instanceof HTMLElement) {
            ui.checkoutShell.hidden = !['cliente', 'entrega', 'pago', 'confirmacion'].includes(nextStep);
        }
        if (ui.orderShell instanceof HTMLElement) {
            ui.orderShell.hidden = nextStep !== 'pedido';
        }
        ui.stepPanels.forEach((panel) => {
            if (!(panel instanceof HTMLElement)) return;
            panel.hidden = String(panel.dataset.step || '') !== nextStep;
        });
        ui.stepIndicators.forEach((button, index) => {
            if (!(button instanceof HTMLElement)) return;
            const buttonStep = String(button.dataset.step || '');
            const order = ['cliente', 'entrega', 'pago', 'confirmacion'];
            const activeIndex = order.indexOf(nextStep);
            const buttonIndex = order.indexOf(buttonStep);
            button.classList.toggle('is-active', buttonStep === nextStep);
            button.classList.toggle('is-complete', activeIndex > buttonIndex && buttonIndex >= 0);
            button.setAttribute('aria-current', buttonStep === nextStep ? 'step' : 'false');
        });
        if (ui.checkoutSubtitle instanceof HTMLElement) {
            ui.checkoutSubtitle.textContent = ({
                cart: 'Revisa el carrito y abre el modal para terminar el pedido.',
                cliente: 'Completa tus datos para continuar con el pedido.',
                entrega: 'Define si retiras en tienda o si deseas delivery.',
                pago: 'Indica como vas a cancelar el pedido.',
                confirmacion: 'Revisa el resumen final antes de confirmar.',
                pedido: 'Consulta el estado y seguimiento del pedido registrado.',
            }[nextStep] || 'Completa tus datos y confirma tu pedido sin salir de la tienda.');
        }

        if (nextStep === 'entrega' || nextStep === 'pago' || nextStep === 'confirmacion') {
            syncCheckoutModeFromInputs();
            refreshCheckoutUi();
        }
        if (nextStep === 'entrega') {
            window.setTimeout(() => {
                void ensureDeliveryMap();
                if (state.deliveryType === 'delivery' && ui.deliveryMap instanceof HTMLElement && state.deliveryMap) {
                    refreshDeliveryMapViewport([0, 120, 260]);
                }
            }, 60);
        }
    };

    const refreshCheckoutUi = () => {
        syncCheckoutModeFromInputs();
        const isDelivery = state.deliveryType === 'delivery';
        const reportPayment = state.paymentStatus === 'reportado';
        const branchData = branchContext();

        if (ui.deliveryPanel instanceof HTMLElement) {
            ui.deliveryPanel.hidden = !isDelivery;
        }
        if (isDelivery) {
            void ensureDeliveryMap();
            void drawDeliveryRouteLine({ preferQuote: true, fitBounds: false });
            refreshDeliveryMapViewport([0, 90, 220]);
        } else {
            clearDeliveryRouteLine();
            setDeliveryQuoteLoading(false);
        }
        if (ui.paymentReportPanel instanceof HTMLElement) {
            ui.paymentReportPanel.hidden = !reportPayment;
        }
        if (ui.deliveryCost instanceof HTMLElement) {
            const quotedUsd = toNumber(state.quote?.delivery_costo_usd, 0);
            const quotedVes = toNumber(state.quote?.delivery_costo_ves, 0);
            const fallbackUsd = toNumber(branchData?.delivery_tarifa_km_publica, 0);
            const fallbackVes = toNumber(branchData?.delivery_tarifa_km_publica_ves, 0);
            if (quotedUsd > 0 || quotedVes > 0) {
                ui.deliveryCost.textContent = `USD ${formatAmount(quotedUsd)} | Bs ${formatAmount(quotedVes)}`;
            } else if (state.deliveryType === 'delivery' && (fallbackUsd > 0 || fallbackVes > 0)) {
                ui.deliveryCost.textContent = `Desde USD ${formatAmount(fallbackUsd)}/km | Bs ${formatAmount(fallbackVes)}/km`;
            } else {
                ui.deliveryCost.textContent = 'USD 0,00 | Bs 0,00';
            }
        }
        if (!isDelivery) {
            setDeliveryMapStatus('Usa tu GPS o toca el mapa para marcar el punto de entrega.');
        }
        renderSelectedPaymentAccount();
        syncFloatingWhatsapp();
        syncCustomerLookupButton();
    };

    const populatePaymentAccounts = () => {
        if (!(ui.paymentAccount instanceof HTMLSelectElement)) return;
        const rows = paymentAccounts();
        const previousValue = trimText(ui.paymentAccount.value || '');
        ui.paymentAccount.innerHTML = ['<option value="">Selecciona una cuenta</option>']
            .concat(rows.map((row) => `<option value="${Number(row.id || 0)}">${e(String(row.label || row.alias || row.metodo_pago_nombre || 'Cuenta'))}</option>`))
            .join('');
        if (previousValue !== '' && rows.some((row) => String(Number(row?.id || 0)) === previousValue)) {
            ui.paymentAccount.value = previousValue;
        }
        renderSelectedPaymentAccount();
    };

    const selectedPaymentAccount = () => {
        if (!(ui.paymentAccount instanceof HTMLSelectElement)) return null;
        const accountId = Number(ui.paymentAccount.value || 0);
        if (accountId <= 0) return null;
        return paymentAccounts().find((row) => Number(row?.id || 0) === accountId) || null;
    };

    const renderSelectedPaymentAccount = () => {
        if (!(ui.paymentAccountCard instanceof HTMLElement)) return;
        const shouldShow = state.paymentStatus === 'reportado';
        const account = shouldShow ? selectedPaymentAccount() : null;
        ui.paymentAccountCard.hidden = !account;
        if (ui.paymentReferenceGroup instanceof HTMLElement) {
            ui.paymentReferenceGroup.hidden = !account;
        }
        if (!account) {
            if (ui.paymentReference instanceof HTMLInputElement) {
                ui.paymentReference.value = '';
            }
            if (ui.paymentAccountLabel instanceof HTMLElement) ui.paymentAccountLabel.textContent = 'Cuenta seleccionada';
            if (ui.paymentAccountMethod instanceof HTMLElement) ui.paymentAccountMethod.textContent = '-';
            if (ui.paymentAccountBank instanceof HTMLElement) ui.paymentAccountBank.textContent = '-';
            if (ui.paymentAccountHolder instanceof HTMLElement) ui.paymentAccountHolder.textContent = '-';
            if (ui.paymentAccountNumber instanceof HTMLElement) ui.paymentAccountNumber.textContent = '-';
            if (ui.paymentAccountIdentifier instanceof HTMLElement) ui.paymentAccountIdentifier.textContent = '-';
            if (ui.paymentAccountTarget instanceof HTMLElement) ui.paymentAccountTarget.textContent = '-';
            if (ui.paymentAccountEmail instanceof HTMLElement) ui.paymentAccountEmail.textContent = '-';
            if (ui.paymentAccountNote instanceof HTMLElement) ui.paymentAccountNote.textContent = '';
            return;
        }

        const title = trimText(account.alias || account.metodo_pago_nombre || 'Cuenta de cobro');
        const method = trimText(account.metodo_pago_nombre || account.alias || 'Metodo de pago');
        const bank = trimText(account.banco_nombre || 'Banco no indicado');
        const holder = trimText(account.titular || 'Titular no indicado');
        const number = trimText(account.numero_cuenta || '');
        const identifier = trimText(account.identificador || '');
        const phone = trimText(account.telefono || '');
        const email = trimText(account.email || '');
        const instructions = trimText(account.instrucciones || '');
        const target = resolvePaymentAccountTarget(account);
        const contactDetails = [
            phone !== '' ? `Telefono: ${phone}` : '',
            email !== '' ? `Correo: ${email}` : '',
        ].filter((value) => value !== '').join(' | ');

        if (ui.paymentAccountLabel instanceof HTMLElement) ui.paymentAccountLabel.textContent = title;
        if (ui.paymentAccountMethod instanceof HTMLElement) ui.paymentAccountMethod.textContent = `Metodo: ${method} | Moneda: ${target.currency}`;
        if (ui.paymentAccountBank instanceof HTMLElement) ui.paymentAccountBank.textContent = `Banco: ${bank}`;
        if (ui.paymentAccountHolder instanceof HTMLElement) ui.paymentAccountHolder.textContent = `Titular: ${holder}`;
        if (ui.paymentAccountNumber instanceof HTMLElement) {
            ui.paymentAccountNumber.textContent = `Cuenta: ${number !== '' ? number : 'No indicada'}`;
        }
        if (ui.paymentAccountIdentifier instanceof HTMLElement) {
            ui.paymentAccountIdentifier.textContent = `Identificador: ${identifier !== '' ? identifier : 'No indicado'}`;
        }
        if (ui.paymentAccountTarget instanceof HTMLElement) {
            ui.paymentAccountTarget.textContent = `${target.contextLabel}: ${target.display}`;
        }
        if (ui.paymentAccountEmail instanceof HTMLElement) {
            ui.paymentAccountEmail.textContent = contactDetails;
        }
        if (ui.paymentAccountNote instanceof HTMLElement) {
            ui.paymentAccountNote.textContent = instructions !== ''
                ? instructions
                : 'Realiza el pago usando estos datos. Al copiar, el monto se ajusta a la moneda de esta cuenta.';
        }
    };

    const buildPaymentAccountCopyText = () => {
        const account = selectedPaymentAccount();
        if (!account) return '';

        const title = trimText(account.alias || account.metodo_pago_nombre || 'Cuenta de cobro');
        const method = trimText(account.metodo_pago_nombre || account.alias || 'Metodo de pago');
        const bank = trimText(account.banco_nombre || 'Banco no indicado');
        const holder = trimText(account.titular || 'Titular no indicado');
        const number = trimText(account.numero_cuenta || '');
        const identifier = trimText(account.identificador || '');
        const phone = trimText(account.telefono || '');
        const email = trimText(account.email || '');
        const instructions = trimText(account.instrucciones || '');
        const target = resolvePaymentAccountTarget(account);

        const lines = [
            `Cuenta de cobro: ${title}`,
            `Metodo: ${method} | Moneda: ${target.currency}`,
            `Banco: ${bank}`,
            `Titular: ${holder}`,
            number !== '' ? `Cuenta: ${number}` : null,
            identifier !== '' ? `Identificador: ${identifier}` : null,
            phone !== '' ? `Telefono: ${phone}` : null,
            email !== '' ? `Correo: ${email}` : null,
            `${target.contextLabel} (${target.currency}): ${target.display}`,
            instructions !== '' ? `Instrucciones: ${instructions}` : null,
        ];

        return lines.filter((line) => trimText(line) !== '').join('\n');
    };

    const resetDeliveryQuoteVisuals = () => {
        state.quote = null;
        setDeliveryQuoteLoading(false);
        if (ui.deliveryKm instanceof HTMLElement) ui.deliveryKm.textContent = '0,000 km';
        if (ui.deliveryEta instanceof HTMLElement) ui.deliveryEta.textContent = '-';
        if (ui.deliveryCost instanceof HTMLElement) ui.deliveryCost.textContent = 'USD 0,00 | Bs 0,00';
        renderQuoteSummary();
    };

    const getAutoQuoteReadiness = () => {
        const payload = currentCheckoutPayload();
        if (trimText(payload.scope_token || '') === '') {
            return { ok: false, message: '' };
        }
        if (state.deliveryType !== 'delivery') {
            return { ok: false, message: '' };
        }
        if (trimText(payload.cliente_documento || '') === '' || trimText(payload.cliente_nombre || '') === '') {
            return { ok: false, message: 'Completa cedula y nombre para calcular el delivery.' };
        }
        if (payload.delivery_latitud === null || payload.delivery_longitud === null) {
            return { ok: false, message: 'Marca la ubicacion para calcular el delivery.' };
        }

        return { ok: true, payload };
    };

    const scheduleAutoDeliveryQuote = (delay = 320) => {
        if (state.autoQuoteTimer) {
            window.clearTimeout(state.autoQuoteTimer);
            state.autoQuoteTimer = null;
        }
        const readiness = getAutoQuoteReadiness();
        if (!readiness.ok) {
            if (trimText(readiness.message || '') !== '') {
                setDeliveryMapStatus(readiness.message, 'warning');
            }
            return;
        }

        state.autoQuoteTimer = window.setTimeout(() => {
            state.autoQuoteTimer = null;
            void fetchCheckoutQuote({ advance: false, silent: true });
        }, Math.max(120, Number(delay) || 320));
    };

    const updateDeliveryMarker = (lat, lng) => {
        markUiInteraction();
        state.deliveryLat = Number.isFinite(lat) ? Number(lat) : null;
        state.deliveryLng = Number.isFinite(lng) ? Number(lng) : null;
        if (!state.deliveryMap || !window.L || state.deliveryLat === null || state.deliveryLng === null) return;
        if (!state.deliveryMarker) {
            state.deliveryMarker = window.L.marker([state.deliveryLat, state.deliveryLng], { draggable: true }).addTo(state.deliveryMap);
            state.deliveryMarker.on('dragend', () => {
                const point = state.deliveryMarker.getLatLng();
                updateDeliveryMarker(point.lat, point.lng);
            });
        } else {
            state.deliveryMarker.setLatLng([state.deliveryLat, state.deliveryLng]);
        }
        state.deliveryMap.panTo([state.deliveryLat, state.deliveryLng]);
        void drawDeliveryRouteLine({ preferQuote: false, fitBounds: false });
        setDeliveryMapStatus('Ubicacion lista. Si necesitas ajustarla, toca el mapa o arrastra el marcador.');
        scheduleAutoDeliveryQuote();
    };

    const rebuildDeliveryMapContainer = () => {
        if (!(ui.deliveryMap instanceof HTMLElement)) return null;

        if (state.deliveryMap?.remove) {
            try {
                state.deliveryMap.off();
                state.deliveryMap.remove();
            } catch {
                // Ignore stale cleanup errors and rebuild the container anyway.
            }
        }

        state.deliveryMap = null;
        state.deliveryMarker = null;
        state.deliveryRouteLine = null;

        const freshNode = ui.deliveryMap.cloneNode(false);
        ui.deliveryMap.replaceWith(freshNode);
        ui.deliveryMap = freshNode;

        return freshNode;
    };

    const ensureDeliveryMap = async () => {
        if (!(ui.deliveryMap instanceof HTMLElement)) return null;
        if (state.deliveryMap) return state.deliveryMap;
        if (state.deliveryMapLoading) return state.deliveryMapLoading;

        state.deliveryMapLoading = (async () => {
            try {
                await loadLeaflet();
                if (!window.L?.map) {
                    setDeliveryMapStatus('No se pudo inicializar el mapa en este momento.', 'danger');
                    return null;
                }

                let mapContainer = ui.deliveryMap;
                const containerAlreadyBound = Boolean(
                    mapContainer
                    && Object.prototype.hasOwnProperty.call(mapContainer, '_leaflet_id')
                    && mapContainer._leaflet_id
                );
                if (containerAlreadyBound && !state.deliveryMap) {
                    mapContainer = rebuildDeliveryMapContainer();
                }
                if (!(mapContainer instanceof HTMLElement)) {
                    setDeliveryMapStatus('No se pudo preparar el mapa en este momento.', 'danger');
                    return null;
                }

                const branchData = branchContext();
                const baseLat = toNumber(branchData?.tienda_latitud, 10.48801);
                const baseLng = toNumber(branchData?.tienda_longitud, -66.87919);
                state.deliveryMap = window.L.map(mapContainer, {
                    zoomControl: true,
                    attributionControl: true,
                }).setView([baseLat, baseLng], 14);

                window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap',
                }).addTo(state.deliveryMap);

                window.L.marker([baseLat, baseLng], { interactive: false })
                    .addTo(state.deliveryMap)
                    .bindPopup('Sucursal');

                state.deliveryMap.on('click', (event) => {
                    updateDeliveryMarker(event.latlng.lat, event.latlng.lng);
                });

                state.deliveryMap.on('load', () => {
                    setDeliveryMapStatus('Mapa listo. Usa tu GPS o toca el mapa para marcar el punto de entrega.');
                });

                if (state.deliveryLat !== null && state.deliveryLng !== null) {
                    updateDeliveryMarker(state.deliveryLat, state.deliveryLng);
                }
                refreshDeliveryMapViewport([0, 120, 260]);
                void drawDeliveryRouteLine({ preferQuote: true, fitBounds: false });

                return state.deliveryMap;
            } catch (error) {
                const message = String(error instanceof Error ? error.message : '').trim();
                if (message.toLowerCase().includes('map container is already initialized')) {
                    const freshContainer = rebuildDeliveryMapContainer();
                    if (freshContainer instanceof HTMLElement) {
                        try {
                            const branchData = branchContext();
                            const baseLat = toNumber(branchData?.tienda_latitud, 10.48801);
                            const baseLng = toNumber(branchData?.tienda_longitud, -66.87919);
                            state.deliveryMap = window.L.map(freshContainer, {
                                zoomControl: true,
                                attributionControl: true,
                            }).setView([baseLat, baseLng], 14);

                            window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                maxZoom: 19,
                                attribution: '&copy; OpenStreetMap',
                            }).addTo(state.deliveryMap);

                            window.L.marker([baseLat, baseLng], { interactive: false })
                                .addTo(state.deliveryMap)
                                .bindPopup('Sucursal');

                            state.deliveryMap.on('click', (event) => {
                                updateDeliveryMarker(event.latlng.lat, event.latlng.lng);
                            });

                            if (state.deliveryLat !== null && state.deliveryLng !== null) {
                                updateDeliveryMarker(state.deliveryLat, state.deliveryLng);
                            }

                            refreshDeliveryMapViewport([0, 120, 260]);
                            void drawDeliveryRouteLine({ preferQuote: true, fitBounds: false });
                            setDeliveryMapStatus('Mapa listo. Usa tu GPS o toca el mapa para marcar el punto de entrega.');

                            return state.deliveryMap;
                        } catch {
                            // Fall through to the generic error below.
                        }
                    }
                }
                setDeliveryMapStatus('No se pudo cargar el mapa en este momento. Recarga la pagina y prueba nuevamente.', 'danger');
                return null;
            } finally {
                state.deliveryMapLoading = null;
            }
        })();

        return state.deliveryMapLoading;
    };

    const renderQuoteSummary = () => {
        const summary = (state.quote && typeof state.quote === 'object')
            ? state.quote
            : (state.order && typeof state.order === 'object' ? state.order : null);
        const itemsCount = Array.isArray(summary?.items)
            ? summary.items.length
            : Array.from(state.cart.values()).filter((row) => toNumber(row?.cantidad, 0) > 0).length;
        if (ui.quoteSubtotalVes instanceof HTMLElement) ui.quoteSubtotalVes.textContent = formatAmount(toNumber(summary?.subtotal_ves, recalcCartTotal()));
        if (ui.quoteSubtotalUsd instanceof HTMLElement) ui.quoteSubtotalUsd.textContent = formatAmount(toNumber(summary?.subtotal_usd, recalcCartTotalUsd()));
        if (ui.quoteDeliveryVes instanceof HTMLElement) ui.quoteDeliveryVes.textContent = formatAmount(toNumber(summary?.delivery_costo_ves, 0));
        if (ui.quoteDeliveryUsd instanceof HTMLElement) ui.quoteDeliveryUsd.textContent = formatAmount(toNumber(summary?.delivery_costo_usd, 0));
        if (ui.quoteTotalVes instanceof HTMLElement) ui.quoteTotalVes.textContent = formatAmount(toNumber(summary?.total_ves, recalcCartTotal()));
        if (ui.quoteTotalUsd instanceof HTMLElement) ui.quoteTotalUsd.textContent = formatAmount(toNumber(summary?.total_usd, recalcCartTotalUsd()));
        if (ui.quoteDeliveryType instanceof HTMLElement) ui.quoteDeliveryType.textContent = trimText(summary?.tipo_entrega_label || (state.deliveryType === 'delivery' ? 'Delivery' : 'Retiro en tienda')) || 'Retiro en tienda';
        if (ui.quoteEta instanceof HTMLElement) ui.quoteEta.textContent = trimText(summary?.delivery_eta_label || '-') || '-';
        if (ui.deliveryKm instanceof HTMLElement) ui.deliveryKm.textContent = `${trimText(summary?.delivery_distancia_km_label || '0,000')} km`;
        if (ui.deliveryEta instanceof HTMLElement) ui.deliveryEta.textContent = trimText(summary?.delivery_eta_label || '-') || '-';
        if (ui.deliveryCost instanceof HTMLElement) {
            ui.deliveryCost.textContent = `USD ${formatAmount(toNumber(summary?.delivery_costo_usd, 0))} | Bs ${formatAmount(toNumber(summary?.delivery_costo_ves, 0))}`;
        }
        updateCheckoutSummary(itemsCount, recalcCartTotal(), recalcCartTotalUsd());
    };

    const buildDeliveryQuoteStatusMessage = (quote) => {
        const deliveryAmount = `USD ${formatAmount(toNumber(quote?.delivery_costo_usd, 0))} | Bs ${formatAmount(toNumber(quote?.delivery_costo_ves, 0))}`;
        const etaLabel = trimText(quote?.delivery_eta_label || '-') || '-';
        const routeNotice = trimText(quote?.route_notice || '');
        const minimumNotice = Boolean(quote?.delivery_aplica_minimo_km)
            ? 'Se aplico el cobro minimo de 1 km.'
            : '';
        const baseMessage = `Delivery calculado: ${deliveryAmount} | Tiempo estimado ${etaLabel}.`;

        return [baseMessage, minimumNotice, routeNotice]
            .filter((part) => trimText(part) !== '')
            .join(' ');
    };

    const renderOrder = () => {
        const order = state.order && typeof state.order === 'object' ? state.order : null;
        if (!order) {
            if (ui.orderShell instanceof HTMLElement) ui.orderShell.hidden = true;
            state.orderRenderSignature = '';
            return;
        }

        const signature = buildOrderSignature(order);
        if (signature === state.orderRenderSignature) {
            return;
        }
        state.orderRenderSignature = signature;

        if (ui.orderStatus instanceof HTMLElement) ui.orderStatus.textContent = 'Pedido registrado';
        if (ui.orderTitle instanceof HTMLElement) ui.orderTitle.textContent = 'Pedido registrado exitosamente';
        if (ui.orderSubtitle instanceof HTMLElement) {
            ui.orderSubtitle.textContent = 'Puedes avisar a la tienda por WhatsApp o finalizar para dejar la vista lista y registrar otro pedido.';
        }
        if (ui.orderWhatsapp instanceof HTMLAnchorElement) {
            const link = trimText(order?.whatsapp_url || '');
            ui.orderWhatsapp.hidden = link === '';
            if (link !== '') {
                ui.orderWhatsapp.href = link;
            }
        }

        renderQuoteSummary();
    };

    const hydrateOrderFromPayload = (order, options = {}) => {
        if (!order || typeof order !== 'object') {
            state.order = null;
            state.orderRenderSignature = '';
            clearOrderSessionResetTimer();
            clearOrderSessionMeta();
            renderOrder();
            renderCart();
            if (state.checkoutStep === 'pedido') {
                setCheckoutStep('cart', { openModal: false });
            }
            return;
        }
        if (!isActiveOrderState(order)) {
            resetStoreSession({
                message: 'El pedido anterior ya no esta activo. Puedes registrar uno nuevo.',
            });
            return;
        }
        const nextSignature = buildOrderSignature(order);
        const sameOrder = nextSignature !== '' && nextSignature === buildOrderSignature(state.order);
        state.order = order;
        state.deliveryType = trimText(order?.tipo_entrega || '').toLowerCase() === 'delivery' ? 'delivery' : 'retiro';
        state.paymentStatus = trimText(order?.payment_status || '').toLowerCase() === 'reportado' ? 'reportado' : 'pendiente';
        state.deliveryPaymentMode = trimText(order?.delivery_payment_mode || '');
        const token = trimText(order?.public_token || '');
        if (token !== '') writeOrderToken(token);
        scheduleOrderSessionReset(order);
        renderOrder();
        renderCart();
        if (sameOrder && !Boolean(options?.openModal) && state.checkoutStep === 'pedido') {
            return;
        }
        setCheckoutStep('pedido', {
            openModal: Boolean(options?.openModal) || isCheckoutModalOpen(),
        });
    };

    const currentCheckoutPayload = () => {
        syncCheckoutModeFromInputs();
        syncCustomerDocumentInputUi();
        const documentValue = resolveCustomerDocumentValue();
        const phoneValue = resolveCustomerPhoneValue();
        const normalizedReference = normalizePaymentReference(ui.paymentReference?.value || '');
        if (ui.paymentReference instanceof HTMLInputElement && ui.paymentReference.value !== normalizedReference) {
            ui.paymentReference.value = normalizedReference;
        }
        return {
            scope_token: state.scopeToken,
            cliente_documento: documentValue,
            cliente_nombre: trimText(ui.customerName?.value || ''),
            cliente_telefono: phoneValue,
            cliente_direccion: trimText(ui.customerAddress?.value || ''),
            tipo_entrega: state.deliveryType,
            delivery_latitud: state.deliveryLat,
            delivery_longitud: state.deliveryLng,
            delivery_referencia: trimText(ui.deliveryReference?.value || ''),
            payment_status: state.paymentStatus,
            delivery_payment_mode: state.deliveryPaymentMode,
            tienda_cuenta_cobro_id: ui.paymentAccount instanceof HTMLSelectElement ? Number(ui.paymentAccount.value || 0) || null : null,
            referencia_last6: normalizedReference,
        };
    };

    const validatePaymentStepBeforeQuoteAdvance = () => {
        syncCheckoutModeFromInputs();
        if (state.paymentStatus !== 'reportado') {
            return true;
        }

        if (!(ui.paymentAccount instanceof HTMLSelectElement) || Number(ui.paymentAccount.value || 0) <= 0) {
            notify('warning', 'Selecciona la cuenta de cobro antes de revisar el total.');
            if (ui.paymentAccount instanceof HTMLSelectElement) {
                ui.paymentAccount.focus();
            }
            return false;
        }

        const reference = normalizePaymentReference(ui.paymentReference?.value || '');
        if (ui.paymentReference instanceof HTMLInputElement && ui.paymentReference.value !== reference) {
            ui.paymentReference.value = reference;
        }
        if (reference.length < 6) {
            notify('warning', 'Ingresa la referencia completa usando solo numeros para continuar.');
            if (ui.paymentReference instanceof HTMLInputElement) {
                ui.paymentReference.focus();
                ui.paymentReference.select();
            }
            return false;
        }

        return true;
    };

    const validateDeliveryStepBeforeAdvance = () => {
        syncCheckoutModeFromInputs();
        if (state.deliveryType !== 'delivery') {
            return true;
        }

        if (state.deliveryLat === null || state.deliveryLng === null) {
            notify('warning', 'Selecciona la ubicacion del delivery antes de continuar.');
            return false;
        }

        const reference = trimText(ui.deliveryReference?.value || '');
        if (reference === '') {
            notify('warning', 'Debes indicar el punto de referencia para el delivery.');
            if (ui.deliveryReference instanceof HTMLTextAreaElement) {
                ui.deliveryReference.focus();
            }
            return false;
        }

        return true;
    };

    const validateCustomerStepBeforeAdvance = () => {
        const document = resolveCustomerDocumentValue();
        const name = trimText(ui.customerName?.value || '');
        const phone = resolveCustomerPhoneValue();

        if (document === '') {
            notify('warning', 'Debes indicar el documento del cliente para continuar.');
            if (ui.customerDocument instanceof HTMLInputElement) ui.customerDocument.focus();
            return false;
        }
        if (!state.customerLookupResolved) {
            notify('warning', 'Primero debes buscar el documento del cliente antes de continuar.');
            if (ui.customerLookup instanceof HTMLButtonElement) {
                ui.customerLookup.focus();
            } else if (ui.customerDocument instanceof HTMLInputElement) {
                ui.customerDocument.focus();
            }
            return false;
        }
        if (name === '') {
            notify('warning', 'Debes indicar el nombre del cliente para continuar.');
            if (ui.customerName instanceof HTMLInputElement) ui.customerName.focus();
            return false;
        }
        if (phone === '') {
            notify('warning', 'Debes indicar el telefono del cliente para continuar.');
            if (ui.customerPhone instanceof HTMLInputElement) ui.customerPhone.focus();
            return false;
        }

        return true;
    };

    const searchCustomerByDocument = async () => {
        if (!(ui.customerDocument instanceof HTMLInputElement)) return;
        if (trimText(root.dataset.customerLookupUrl || '') === '') return;
        syncCustomerDocumentInputUi();

        if (state.customerLocked) {
            clearCustomerIdentity(false);
            ui.customerDocument.focus();
            ui.customerDocument.select();
            setCustomerStatus('Puedes cambiar el documento y volver a buscar el cliente.');
            return;
        }

        const document = resolveCustomerDocumentValue();
        if (document === '') {
            notify('warning', 'Ingresa el documento del cliente antes de consultar.');
            ui.customerDocument.focus();
            return;
        }

        state.customerLookupLoading = true;
        syncCustomerLookupButton();
        setCustomerStatus('Buscando cliente...');

        try {
            const url = new URL(String(root.dataset.customerLookupUrl), window.location.href);
            url.searchParams.set('cliente_documento', document);

            const response = await fetch(url.toString(), {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok || payload?.ok === false) {
                throw new Error(payload?.message || 'No se pudo consultar el cliente.');
            }

            const customer = payload?.data?.customer;
            if (!payload?.data?.found || !customer || typeof customer !== 'object') {
                setCustomerDocumentLocked(false);
                state.customerLookupResolved = true;
                setCustomerFieldsEnabled(true);
                setCustomerStatus('No encontramos ese documento. Puedes completar los datos y registrar el cliente.', 'warning');
                if (ui.customerName instanceof HTMLInputElement && trimText(ui.customerName.value || '') === '') {
                    ui.customerName.focus();
                }
                return;
            }

            applyCustomerDocumentToForm(trimText(customer.documento || document));
            if (ui.customerName instanceof HTMLInputElement) ui.customerName.value = trimText(customer.nombre || '');
            applyCustomerPhoneToForm(trimText(customer.telefono || ''));
            if (ui.customerAddress instanceof HTMLTextAreaElement) ui.customerAddress.value = trimText(customer.direccion || '');
            state.customerLookupResolved = true;
            setCustomerFieldsEnabled(true);
            setCustomerDocumentLocked(true);
            setCustomerStatus('Cliente localizado. Puedes actualizar nombre, telefono y direccion sin cambiar el documento.', 'success');
            if (ui.customerPhone instanceof HTMLInputElement && trimText(ui.customerPhone.value || '') === '') {
                ui.customerPhone.focus();
            }
        } catch (error) {
            state.customerLookupResolved = false;
            setCustomerFieldsEnabled(false);
            setCustomerStatus(error instanceof Error ? error.message : 'No se pudo consultar el cliente.', 'danger');
        } finally {
            state.customerLookupLoading = false;
            syncCustomerLookupButton();
        }
    };

    const listCartItems = () => Array.from(state.cart.values())
        .filter((row) => Number(row?.producto_id || 0) > 0 && toNumber(row?.cantidad, 0) > 0)
        .sort((a, b) => String(a.descripcion || '').localeCompare(String(b.descripcion || '')))
        .map((row) => ({
            producto_id: Number(row.producto_id),
            cantidad: Number(toNumber(row.cantidad, 0).toFixed(4)),
        }));

    const getProductById = (productId) => {
        const id = Number(productId || 0);
        if (id <= 0) return null;
        return state.products.find((row) => Number(row?.id || 0) === id) || null;
    };

    const rebuildProductCodeIndex = () => {
        state.productCodeMap = new Map();
        state.ambiguousProductCodes = new Set();
        state.products.forEach((product) => {
            const productId = Number(product?.id || 0);
            const registerCode = (value) => {
                const code = normalizeCode(value);
                if (code === '') return;
                const existing = state.productCodeMap.get(code);
                if (existing && Number(existing?.id || 0) !== productId) {
                    state.productCodeMap.delete(code);
                    state.ambiguousProductCodes.add(code);
                    return;
                }
                if (state.ambiguousProductCodes.has(code)) {
                    return;
                }
                state.productCodeMap.set(code, product);
            };

            registerCode(product?.sku);
            registerCode(product?.codigo_barras);
            registerCode(productId);
        });
    };

    const resolveUsdUnitFromProduct = (productId, fallbackVes = 0) => {
        const product = getProductById(productId);
        const fromCatalog = toNumber(product?.precio_usd, 0);
        if (fromCatalog > 0) return fromCatalog;

        const ratioHolder = state.products.find((row) => toNumber(row?.precio_ves, 0) > 0 && toNumber(row?.precio_usd, 0) > 0);
        if (ratioHolder) {
            const ratio = toNumber(ratioHolder?.precio_usd, 0) / toNumber(ratioHolder?.precio_ves, 0);
            if (ratio > 0) return toNumber(fallbackVes, 0) * ratio;
        }

        return 0;
    };

    const recalcCartTotal = () => Array.from(state.cart.values()).reduce((sum, row) => (
        sum + (toNumber(row?.precio_unitario, 0) * toNumber(row?.cantidad, 0))
    ), 0);
    const recalcCartTotalUsd = () => Array.from(state.cart.values()).reduce((sum, row) => (
        sum + (toNumber(row?.precio_unitario_usd, 0) * toNumber(row?.cantidad, 0))
    ), 0);

    const setCartPanel = (open) => {
        if (!(ui.cartPanel instanceof HTMLElement)) return;
        ui.cartPanel.hidden = !open;
        document.body.classList.toggle('tienda-public-cart-open', open);
    };

    const isCheckoutModalOpen = () => ui.checkoutModal instanceof HTMLElement
        && ui.checkoutModal.classList.contains('is-open')
        && !ui.checkoutModal.hidden;

    const setCheckoutModalOpen = (open) => {
        if (!(ui.checkoutModal instanceof HTMLElement)) return;
        const shouldOpen = Boolean(open);
        ui.checkoutModal.hidden = !shouldOpen;
        ui.checkoutModal.classList.toggle('is-open', shouldOpen);
        document.body.classList.toggle('tienda-public-checkout-open', shouldOpen);
        if (shouldOpen) {
            window.setTimeout(() => {
                if (state.checkoutStep === 'entrega') {
                    void ensureDeliveryMap();
                }
                refreshDeliveryMapViewport([0, 90, 220, 420]);
            }, 80);
        }
    };

    const setOrderLookupModalOpen = (open) => {
        if (!(ui.orderLookupModal instanceof HTMLElement)) return;
        const shouldOpen = Boolean(open);
        ui.orderLookupModal.hidden = !shouldOpen;
        ui.orderLookupModal.classList.toggle('is-open', shouldOpen);
        document.body.classList.toggle('tienda-public-lookup-open', shouldOpen);
        if (shouldOpen && ui.orderLookupDocument instanceof HTMLInputElement) {
            window.setTimeout(() => {
                ui.orderLookupDocument.focus();
                ui.orderLookupDocument.select();
            }, 40);
        }
    };

    const setOrderLookupStatus = (message, tone = '') => {
        if (!(ui.orderLookupStatus instanceof HTMLElement)) return;
        ui.orderLookupStatus.textContent = trimText(message) || 'Ingresa la cedula del cliente para consultar pedidos activos.';
        ui.orderLookupStatus.classList.toggle('is-warning', tone === 'warning');
        ui.orderLookupStatus.classList.toggle('is-success', tone === 'success');
        ui.orderLookupStatus.classList.toggle('is-danger', tone === 'danger');
    };

    const setOrderLookupPending = (pending) => {
        state.lookupLoading = Boolean(pending);
        if (!(ui.orderLookupSearch instanceof HTMLButtonElement)) return;
        if (!ui.orderLookupSearch.dataset.defaultHtml) {
            ui.orderLookupSearch.dataset.defaultHtml = ui.orderLookupSearch.innerHTML;
        }
        if (pending) {
            ui.orderLookupSearch.disabled = true;
            ui.orderLookupSearch.setAttribute('aria-busy', 'true');
            ui.orderLookupSearch.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span><span>Consultando...</span>';
            return;
        }
        ui.orderLookupSearch.disabled = false;
        ui.orderLookupSearch.removeAttribute('aria-busy');
        ui.orderLookupSearch.innerHTML = ui.orderLookupSearch.dataset.defaultHtml || '<i class="bi bi-search me-1" aria-hidden="true"></i>Consultar';
    };

    const clearPendingSync = () => {
        if (state.syncTimer) {
            window.clearTimeout(state.syncTimer);
            state.syncTimer = null;
        }
        state.syncPending = false;
    };

    const clearOrderSessionResetTimer = () => {
        if (state.orderSessionResetTimer) {
            window.clearTimeout(state.orderSessionResetTimer);
            state.orderSessionResetTimer = null;
        }
    };

    const resetCheckoutForm = () => {
        applyCustomerDocumentToForm('');
        if (ui.customerName instanceof HTMLInputElement) ui.customerName.value = '';
        applyCustomerPhoneToForm('');
        if (ui.customerAddress instanceof HTMLTextAreaElement) ui.customerAddress.value = '';
        if (ui.deliveryReference instanceof HTMLTextAreaElement) ui.deliveryReference.value = '';
        if (ui.paymentReference instanceof HTMLInputElement) ui.paymentReference.value = '';
        if (ui.paymentAccount instanceof HTMLSelectElement) ui.paymentAccount.value = '';

        ui.deliveryTypeInputs.forEach((input) => {
            if (input instanceof HTMLInputElement) {
                input.checked = input.value === 'retiro';
            }
        });
        ui.paymentChoiceInputs.forEach((input) => {
            if (input instanceof HTMLInputElement) {
                input.checked = input.value === 'later';
            }
        });

        if (state.autoQuoteTimer) {
            window.clearTimeout(state.autoQuoteTimer);
            state.autoQuoteTimer = null;
        }

        state.deliveryType = 'retiro';
        state.paymentStatus = 'pendiente';
        state.deliveryPaymentMode = 'contra_entrega';
        state.quote = null;
        state.deliveryLat = null;
        state.deliveryLng = null;
        state.customerLookupLoading = false;
        state.customerLookupResolved = false;
        state.orderRenderSignature = '';
        syncCustomerDocumentInputUi();
        setCustomerDocumentLocked(false);
        setCustomerFieldsEnabled(false);
        setCustomerStatus('');

        if (state.deliveryMap && state.deliveryMarker && typeof state.deliveryMap.removeLayer === 'function') {
            state.deliveryMap.removeLayer(state.deliveryMarker);
        }
        state.deliveryMarker = null;
        clearDeliveryRouteLine();
        resetDeliveryQuoteVisuals();
        syncCheckoutModeFromInputs();
        refreshCheckoutUi();
    };

    const resetStoreSession = (options = {}) => {
        clearPendingSync();
        clearOrderSessionResetTimer();
        clearScopeToken();
        clearOrderToken();
        clearOrderSessionMeta();
        state.quoting = false;
        state.confirming = false;
        state.cartDirty = false;
        state.syncPromise = null;
        state.cartRenderSignature = '';
        state.productRenderSignature = '';
        state.orderRenderSignature = '';
        state.appliedCartSignature = '';
        state.cart = new Map();
        state.cartState = null;
        state.order = null;
        state.quote = null;
        setDeliveryQuoteLoading(false);
        setQuoteOrderPending(false);
        setCheckoutBusy(false);
        if (ui.confirmOrder instanceof HTMLButtonElement) {
            ui.confirmOrder.disabled = false;
        }
        resetCheckoutForm();
        renderOrder();
        renderCart();
        setCartPanel(false);
        setCheckoutStep('cart', { openModal: false });
        if (ui.message instanceof HTMLElement) {
            ui.message.textContent = trimText(options?.message || '');
        }
    };

    const scheduleOrderSessionReset = (order) => {
        clearOrderSessionResetTimer();
        if (!order || typeof order !== 'object') {
            clearOrderSessionMeta();
            return;
        }

        const token = trimText(order?.public_token || '');
        if (token === '') {
            clearOrderSessionMeta();
            return;
        }

        const now = Date.now();
        const current = readOrderSessionMeta();
        const expiresAt = current && current.token === token && current.expiresAt > now
            ? current.expiresAt
            : (now + 60000);
        writeOrderSessionMeta(token, expiresAt);

        const delay = Math.max(0, expiresAt - now);
        state.orderSessionResetTimer = window.setTimeout(() => {
            if (trimText(state.orderToken || '') !== token) return;
            resetStoreSession({
                message: 'La vista del pedido anterior se limpio. Ya puedes registrar uno nuevo.',
            });
        }, delay);
    };

    const renderLookupOrders = () => {
        if (!(ui.orderLookupResults instanceof HTMLElement)) return;
        const orders = Array.isArray(state.lookupOrders) ? state.lookupOrders : [];
        if (!orders.length) {
            ui.orderLookupResults.innerHTML = '<div class="ventas-pos-empty">No hay pedidos activos para la cédula consultada.</div>';
            return;
        }

        ui.orderLookupResults.innerHTML = orders.map((order) => {
            const orderId = Number(order?.id || 0);
            const items = Array.isArray(order?.items) ? order.items : [];
            const expanded = state.lookupExpandedItems.has(orderId);
            const whatsappLink = trimText(order?.whatsapp_url || '');
            const paymentAccount = order?.payment_account && typeof order.payment_account === 'object'
                ? order.payment_account
                : null;
            const paymentSummary = [
                trimText(order?.payment_status_label || ''),
                trimText(paymentAccount?.metodo_pago_nombre || ''),
                trimText(paymentAccount?.banco_nombre || ''),
                trimText(order?.referencia_last6 || '') !== '' ? `Ref. ${trimText(order?.referencia_last6 || '')}` : '',
            ].filter((part) => part !== '').join(' | ');

            return `
                <article class="tienda-public-order-lookup-card" data-order-id="${orderId}">
                    <div class="tienda-public-order-lookup-card-head">
                        <div>
                            <span class="tienda-public-order-status">${e(trimText(order?.estado_label || 'Pedido'))}</span>
                            <h3 class="mb-0">Pedido #${orderId}</h3>
                        </div>
                        <div class="tienda-public-order-lookup-card-actions">
                            <button
                                type="button"
                                class="btn page-btn-soft btn-icon-only js-store-order-items-toggle"
                                data-order-id="${orderId}"
                                aria-expanded="${expanded ? 'true' : 'false'}"
                                title="${expanded ? 'Ocultar items' : 'Ver items'}"
                                aria-label="${expanded ? 'Ocultar items' : 'Ver items'}"
                            >
                                <i class="bi bi-basket3"></i>
                            </button>
                            ${whatsappLink !== '' ? `
                                <a
                                    href="${e(whatsappLink)}"
                                    target="_blank"
                                    rel="noopener"
                                    class="btn page-btn-primary btn-icon-only"
                                    title="Consultar por WhatsApp"
                                    aria-label="Consultar por WhatsApp"
                                >
                                    <i class="bi bi-whatsapp"></i>
                                </a>
                            ` : ''}
                        </div>
                    </div>
                    <div class="tienda-public-order-lookup-meta">
                        <span><i class="bi bi-person-vcard"></i>${e(trimText(order?.cliente_documento || '-'))}</span>
                        <span><i class="bi bi-person"></i>${e(trimText(order?.cliente_nombre || 'Cliente'))}</span>
                        <span><i class="bi bi-telephone"></i>${e(trimText(order?.cliente_telefono || 'Sin telefono'))}</span>
                        <span><i class="bi bi-geo-alt"></i>${e(trimText(order?.tipo_entrega_label || 'Retiro'))}</span>
                        <span><i class="bi bi-clock-history"></i>${e(trimText(order?.delivery_eta_label || 'Sin ETA'))}</span>
                        <span><i class="bi bi-calendar-event"></i>${e(trimText(order?.created_at_label || '-'))}</span>
                        <span><i class="bi bi-cash-coin"></i>Bs ${e(trimText(order?.total_ves_label || '0,00'))}</span>
                        <span><i class="bi bi-currency-dollar"></i>USD ${e(trimText(order?.total_usd_label || '0,00'))}</span>
                        <span><i class="bi bi-wallet2"></i>${e(paymentSummary || 'Pago pendiente')}</span>
                        <span><i class="bi bi-signpost-split"></i>${e(trimText(order?.delivery_referencia || order?.cliente_direccion || 'Sin referencia'))}</span>
                    </div>
                    <div class="tienda-public-order-lookup-items ${expanded ? 'is-open' : ''}" ${expanded ? '' : 'hidden'}>
                        ${items.length ? items.map((item) => `
                            <div class="tienda-public-order-lookup-item">
                                <span>${e(trimText(item?.descripcion || 'Producto'))}</span>
                                <small>${e(trimText(item?.cantidad_label || '1'))} x Bs ${e(trimText(item?.precio_unitario_ves_label || '0,00'))} | USD ${e(trimText(item?.precio_unitario_usd_label || '0,00'))}</small>
                            </div>
                        `).join('') : '<div class="ventas-pos-empty">Este pedido no tiene items visibles.</div>'}
                    </div>
                </article>
            `;
        }).join('');
    };

    const searchOrdersByDocument = async () => {
        if (state.lookupLoading) return;
        const lookupUrl = trimText(root.dataset.orderLookupUrl || '');
        if (lookupUrl === '') {
            notify('error', 'La consulta de pedidos no esta disponible en esta tienda.');
            return;
        }

        const documentValue = trimText(ui.orderLookupDocument?.value || '');
        if (documentValue === '') {
            setOrderLookupStatus('Debes indicar la cedula del cliente para consultar el pedido.', 'warning');
            ui.orderLookupDocument?.focus();
            return;
        }

        setOrderLookupPending(true);
        setOrderLookupStatus('Buscando pedidos activos...', 'success');
        state.lookupExpandedItems = new Set();

        try {
            const url = new URL(lookupUrl, window.location.href);
            url.searchParams.set('cliente_documento', documentValue);
            const response = await fetch(url.toString(), {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok || payload?.ok === false) {
                state.lookupOrders = [];
                renderLookupOrders();
                setOrderLookupStatus(payload?.message || 'No se pudo consultar el pedido solicitado.', response.status === 422 ? 'warning' : 'danger');
                return;
            }

            state.lookupOrders = Array.isArray(payload?.data?.orders) ? payload.data.orders : [];
            renderLookupOrders();
            setOrderLookupStatus(
                state.lookupOrders.length
                    ? `Se encontraron ${state.lookupOrders.length} pedido(s) activo(s).`
                    : (payload?.message || 'No hay pedidos activos para la cedula consultada.'),
                state.lookupOrders.length ? 'success' : 'warning'
            );
        } catch {
            state.lookupOrders = [];
            renderLookupOrders();
            setOrderLookupStatus('Error de conexion consultando pedidos.', 'danger');
        } finally {
            setOrderLookupPending(false);
        }
    };

    const updateCheckoutSummary = (itemsCount, totalVes, totalUsd) => {
        const metrics = resolveCheckoutSummaryMetrics();
        if (ui.checkoutItemsCount instanceof HTMLElement) {
            ui.checkoutItemsCount.textContent = String(Math.max(0, Number(itemsCount) || 0));
        }
        if (ui.checkoutDeliverySummary instanceof HTMLElement) {
            ui.checkoutDeliverySummary.textContent = metrics.deliveryLabel;
        }
        if (ui.checkoutTotalVes instanceof HTMLElement) {
            ui.checkoutTotalVes.textContent = formatAmount(metrics.totalVes ?? totalVes);
        }
        if (ui.checkoutTotalUsd instanceof HTMLElement) {
            ui.checkoutTotalUsd.textContent = formatAmount(metrics.totalUsd ?? totalUsd);
        }
    };

    const renderProducts = () => {
        if (!(ui.products instanceof HTMLElement)) return;
        const needle = trimText(state.search).toLowerCase();
        const categoryId = Number(state.categoryId || 0);
        const frozenOrder = isActiveOrderState();
        const rows = state.products.filter((row) => {
            if (categoryId > 0 && Number(row?.categoria_id || 0) !== categoryId) return false;
            if (needle === '') return true;
            const haystack = [
                String(row?.nombre || ''),
                String(row?.descripcion || ''),
                String(row?.sku || ''),
                String(row?.codigo_barras || ''),
            ].join(' ').toLowerCase();
            return haystack.includes(needle);
        });

        if (!rows.length) {
            state.productRenderSignature = `empty:${needle}:${categoryId}:${frozenOrder ? '1' : '0'}`;
            ui.products.innerHTML = '<div class="ventas-pos-empty">No hay productos para este filtro.</div>';
            return;
        }

        const signature = JSON.stringify({
            needle,
            categoryId,
            frozenOrder,
            promoIndex: normalizePromoIndex(state.promoActiveIndex),
            promoBranch: trimText(branchContext()?.nombre || branchContext()?.codigo || ''),
            promoDelivery: Boolean(branchContext()?.delivery_activo),
            scannedProductId: Number(state.scannedProductId || 0),
            rows: rows.map((product) => ({
                id: Number(product?.id || 0),
                unit: Number(toNumber(state.cart.get(Number(product?.id || 0))?.cantidad, 0).toFixed(4)),
                nombre: trimText(product?.nombre || ''),
                descripcion: trimText(product?.descripcion || ''),
                precio_ves: trimText(product?.precio_ves_label || ''),
                precio_usd: trimText(product?.precio_usd_label || ''),
            })),
        });
        if (signature === state.productRenderSignature) {
            return;
        }
        state.productRenderSignature = signature;

        ui.products.innerHTML = [buildPromoShowcaseCard()].concat(rows.map((product) => {
            const id = Number(product?.id || 0);
            const unit = toNumber(state.cart.get(id)?.cantidad || 0, 0);
            const image = trimText(product?.imagen_url || '');
            const imageNode = image !== ''
                ? `<img src="${e(image)}" alt="${e(String(product?.nombre || 'Producto'))}" loading="lazy">`
                : '<i class="bi bi-box-seam"></i>';
            const isScanned = state.scannedProductId === id;

            return `
                <article class="tienda-public-product-card ${isScanned ? 'is-scanned' : ''}" data-product-id="${id}">
                    <div class="tienda-public-product-image">${imageNode}</div>
                    <div class="tienda-public-product-main">
                        <p class="tienda-public-product-name">${e(String(product?.nombre || 'Producto'))}</p>
                        <small class="tienda-public-product-desc">${e(String(product?.descripcion || ''))}</small>
                        <strong class="tienda-public-product-price">Bs ${e(String(product?.precio_ves_label || '0,00'))}</strong>
                        <small class="tienda-public-product-price-usd">USD ${e(String(product?.precio_usd_label || '0,00'))}</small>
                    </div>
                    <div class="tienda-public-product-actions">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-store-minus" data-product-id="${id}" ${(unit <= 0 || frozenOrder) ? 'disabled' : ''} aria-label="Quitar" title="${frozenOrder ? 'Espera a que se libere el pedido actual' : 'Quitar'}">
                            <i class="bi bi-dash-lg"></i>
                        </button>
                        <span class="tienda-public-product-qty">${e(formatQty(unit))}</span>
                        <button type="button" class="btn page-btn-primary btn-icon-only js-store-plus" data-product-id="${id}" ${frozenOrder ? 'disabled' : ''} aria-label="Agregar" title="${frozenOrder ? 'Espera a que se libere el pedido actual' : 'Agregar'}">
                            <i class="bi bi-plus-lg"></i>
                        </button>
                    </div>
                </article>
            `;
        })).join('');
    };

    const renderCategories = () => {
        if (!(ui.category instanceof HTMLSelectElement)) return;
        const current = String(ui.category.value || '');
        ui.category.innerHTML = ['<option value="">Todas las categorias</option>']
            .concat(state.categories.map((row) => `<option value="${Number(row.id || 0)}">${e(String(row.nombre || 'Categoria'))}</option>`))
            .join('');
        ui.category.value = state.categories.some((row) => String(Number(row.id || 0)) === current) ? current : '';
    };

    const renderCart = () => {
        const rows = Array.from(state.cart.values())
            .filter((row) => toNumber(row?.cantidad, 0) > 0)
            .sort((a, b) => String(a.descripcion || '').localeCompare(String(b.descripcion || '')));
        const frozenOrder = isActiveOrderState();
        const totalItems = rows.reduce((sum, row) => sum + toNumber(row?.cantidad, 0), 0);
        const total = recalcCartTotal();
        const totalUsd = recalcCartTotalUsd();
        const cartCountLabel = String(Math.max(0, Math.round(totalItems)));

        if (ui.cartCount instanceof HTMLElement) {
            ui.cartCount.textContent = cartCountLabel;
        }
        if (ui.scannerCartCount instanceof HTMLElement) {
            ui.scannerCartCount.textContent = cartCountLabel;
        }
        if (ui.cartTotal instanceof HTMLElement) {
            ui.cartTotal.textContent = formatAmount(total);
        }
        if (ui.cartTotalUsd instanceof HTMLElement) {
            ui.cartTotalUsd.textContent = formatAmount(totalUsd);
        }
        if (ui.saveCart instanceof HTMLButtonElement) {
            ui.saveCart.disabled = rows.length === 0;
            ui.saveCart.innerHTML = state.order
                ? '<i class="bi bi-receipt-cutoff me-1"></i>Ver pedido'
                : '<i class="bi bi-check2-circle me-1"></i>Guardar carrito';
        }
        updateCheckoutSummary(rows.length, total, totalUsd);
        if (ui.cartList instanceof HTMLElement) {
            const signature = JSON.stringify({
                frozenOrder,
                hasOrder: Boolean(state.order),
                rows: rows.map((row) => ({
                    producto_id: Number(row?.producto_id || 0),
                    cantidad: Number(toNumber(row?.cantidad, 0).toFixed(4)),
                    precio_unitario: Number(toNumber(row?.precio_unitario, 0).toFixed(4)),
                    precio_unitario_usd: Number(toNumber(row?.precio_unitario_usd, 0).toFixed(4)),
                    descripcion: trimText(row?.descripcion || ''),
                })),
            });

            if (signature !== state.cartRenderSignature) {
                state.cartRenderSignature = signature;
                if (!rows.length) {
                    ui.cartList.innerHTML = '<div class="ventas-pos-empty">Aun no agregaste productos.</div>';
                } else {
                    ui.cartList.innerHTML = rows.map((row) => {
                        const productId = Number(row.producto_id || 0);
                        const qty = toNumber(row.cantidad, 0);
                        const amount = toNumber(row.precio_unitario, 0) * qty;
                        const amountUsd = toNumber(row.precio_unitario_usd, 0) * qty;
                        return `
                            <article class="tienda-public-cart-row" data-product-id="${productId}">
                                <div class="tienda-public-cart-main">
                                    <div class="tienda-public-cart-main-head">
                                        <p class="mb-0">${e(String(row.descripcion || 'Producto'))}</p>
                                        <span class="tienda-public-cart-qty-chip">x ${e(formatQty(qty))}</span>
                                    </div>
                                    <small>Bs ${e(formatAmount(toNumber(row.precio_unitario, 0)))} | USD ${e(formatAmount(toNumber(row.precio_unitario_usd, 0)))}</small>
                                </div>
                                <div class="tienda-public-cart-amounts">
                                    <strong class="tienda-public-cart-amount">Bs ${e(formatAmount(amount))}</strong>
                                    <small class="tienda-public-cart-amount-usd">USD ${e(formatAmount(amountUsd))}</small>
                                </div>
                                <div class="tienda-public-cart-actions">
                                    <button type="button" class="btn page-btn-soft btn-icon-only js-store-cart-minus" data-product-id="${productId}" ${frozenOrder ? 'disabled' : ''} aria-label="Restar" title="${frozenOrder ? 'Espera a que se libere el pedido actual' : 'Restar'}">
                                        <i class="bi bi-dash-lg"></i>
                                    </button>
                                    <button type="button" class="btn page-btn-primary btn-icon-only js-store-cart-plus" data-product-id="${productId}" ${frozenOrder ? 'disabled' : ''} aria-label="Sumar" title="${frozenOrder ? 'Espera a que se libere el pedido actual' : 'Sumar'}">
                                        <i class="bi bi-plus-lg"></i>
                                    </button>
                                    <button type="button" class="btn page-btn-soft btn-icon-only js-store-cart-remove" data-product-id="${productId}" ${frozenOrder ? 'disabled' : ''} aria-label="Eliminar" title="${frozenOrder ? 'Espera a que se libere el pedido actual' : 'Eliminar'}">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </article>
                        `;
                    }).join('');
                }
            }
        }
        renderQuoteSummary();
        renderProducts();
    };

    const ensureProductEntry = (productId) => {
        const id = Number(productId || 0);
        if (id <= 0) return null;
        const product = getProductById(id);
        if (!product) return null;
        if (!state.cart.has(id)) {
            state.cart.set(id, {
                producto_id: id,
                descripcion: String(product?.nombre || 'Producto'),
                precio_unitario: toNumber(product?.precio_ves, 0),
                precio_unitario_usd: toNumber(product?.precio_usd, 0),
                cantidad: 0,
            });
        }
        return state.cart.get(id);
    };

    const setProductQty = (productId, qty) => {
        if (isActiveOrderState()) {
            notify('warning', buildFrozenOrderMessage());
            return;
        }
        markUiInteraction();
        const row = ensureProductEntry(productId);
        if (!row) return;
        const next = Math.max(0, toNumber(qty, 0));
        if (next <= 0) {
            state.cart.delete(Number(productId));
        } else {
            row.cantidad = Number(next.toFixed(4));
            if (toNumber(row.precio_unitario_usd, 0) <= 0) {
                row.precio_unitario_usd = resolveUsdUnitFromProduct(productId, row.precio_unitario);
            }
            state.cart.set(Number(productId), row);
        }
        state.quote = null;
        state.cartDirty = true;
        if (ui.message instanceof HTMLElement) ui.message.textContent = '';
        renderCart();
        queueSyncCart();
    };

    const updateProductQty = (productId, delta) => {
        const row = ensureProductEntry(productId);
        if (!row) return;
        const next = toNumber(row.cantidad, 0) + toNumber(delta, 0);
        setProductQty(productId, next);
    };

    const resetScannerResult = () => {
        if (ui.scanName instanceof HTMLElement) ui.scanName.textContent = 'Aun no se ha escaneado un producto.';
        if (ui.scanVes instanceof HTMLElement) ui.scanVes.textContent = '0,00';
        if (ui.scanUsd instanceof HTMLElement) ui.scanUsd.textContent = '0,00';
        if (ui.scanTotalVes instanceof HTMLElement) ui.scanTotalVes.textContent = '0,00';
        if (ui.scanTotalUsd instanceof HTMLElement) ui.scanTotalUsd.textContent = '0,00';
        if (ui.scanQty instanceof HTMLInputElement) {
            ui.scanQty.value = '1';
            ui.scanQty.disabled = true;
        }
        if (ui.scanAdd instanceof HTMLButtonElement) {
            ui.scanAdd.disabled = true;
        }
        if (ui.scanTimer instanceof HTMLElement) ui.scanTimer.textContent = 'Se limpia en 10s';
        if (ui.scanCode instanceof HTMLElement) ui.scanCode.textContent = 'Codigo: -';
    };

    const setScannerStatus = (message, tone = 'neutral') => {
        if (!(ui.scannerStatus instanceof HTMLElement)) return;
        ui.scannerStatus.textContent = trimText(message) || 'Escanea un codigo para consultar precio.';
        ui.scannerStatus.classList.remove('is-error', 'is-success');
        if (tone === 'error') ui.scannerStatus.classList.add('is-error');
        if (tone === 'success') ui.scannerStatus.classList.add('is-success');
    };

    const findProductByCode = (rawCode) => {
        const code = normalizeCode(rawCode);
        if (code === '') return null;
        if (state.ambiguousProductCodes.has(code)) {
            return null;
        }
        return state.productCodeMap.get(code) || null;
    };

    const stopScannerSelectionTimers = () => {
        if (state.scannerSelectionTimer) {
            window.clearTimeout(state.scannerSelectionTimer);
            state.scannerSelectionTimer = null;
        }
        if (state.scannerSelectionTicker) {
            window.clearInterval(state.scannerSelectionTicker);
            state.scannerSelectionTicker = null;
        }
    };

    const updateScannerSelectionTotals = () => {
        const productId = Number(state.scannerSelectionProductId || 0);
        const qty = Math.max(0, toNumber(ui.scanQty?.value, state.scannerSelectionQty || 1));
        state.scannerSelectionQty = qty > 0 ? Number(qty.toFixed(4)) : 0;
        if (productId <= 0) {
            if (ui.scanTotalVes instanceof HTMLElement) ui.scanTotalVes.textContent = '0,00';
            if (ui.scanTotalUsd instanceof HTMLElement) ui.scanTotalUsd.textContent = '0,00';
            return;
        }

        const product = getProductById(productId);
        const unitVes = toNumber(product?.precio_ves, 0);
        const unitUsd = toNumber(product?.precio_usd, 0);
        const totalVes = unitVes * state.scannerSelectionQty;
        const totalUsd = unitUsd * state.scannerSelectionQty;

        if (ui.scanTotalVes instanceof HTMLElement) ui.scanTotalVes.textContent = formatAmount(totalVes);
        if (ui.scanTotalUsd instanceof HTMLElement) ui.scanTotalUsd.textContent = formatAmount(totalUsd);
    };

    const clearScannerSelection = (resetStatus = true) => {
        stopScannerSelectionTimers();
        state.scannerSelectionProductId = null;
        state.scannerSelectionCode = '';
        state.scannerSelectionQty = 1;
        resetScannerResult();
        if (resetStatus) {
            setScannerStatus('Escanea un codigo para consultar precio.');
        }
    };

    const startScannerSelectionCountdown = () => {
        stopScannerSelectionTimers();
        state.scannerSelectionSeconds = 10;
        if (ui.scanTimer instanceof HTMLElement) {
            ui.scanTimer.textContent = `Se limpia en ${state.scannerSelectionSeconds}s`;
        }
        state.scannerSelectionTicker = window.setInterval(() => {
            state.scannerSelectionSeconds -= 1;
            if (state.scannerSelectionSeconds <= 0) {
                clearScannerSelection(true);
                return;
            }
            if (ui.scanTimer instanceof HTMLElement) {
                ui.scanTimer.textContent = `Se limpia en ${state.scannerSelectionSeconds}s`;
            }
        }, 1000);
        state.scannerSelectionTimer = window.setTimeout(() => {
            clearScannerSelection(true);
        }, 10000);
    };

    const flashProductCard = (productId) => {
        const id = Number(productId || 0);
        if (id <= 0) return;
        state.scannedProductId = id;
        renderProducts();
        const card = ui.products instanceof HTMLElement
            ? ui.products.querySelector(`[data-product-id="${id}"]`)
            : null;
        if (card instanceof HTMLElement) {
            card.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        if (state.scannedFlashTimer) {
            window.clearTimeout(state.scannedFlashTimer);
        }
        state.scannedFlashTimer = window.setTimeout(() => {
            state.scannedProductId = null;
            renderProducts();
        }, 1800);
    };

    const handleScannedCode = (rawCode, options = {}) => {
        const code = trimText(rawCode);
        if (code === '') return;
        const force = Boolean(options?.force);
        if (!force && Number(state.scannerSelectionProductId || 0) > 0) {
            return;
        }
        const nowTs = Date.now();
        if (state.scannerLastCode === code && (nowTs - state.scannerLastAt) < 1600) {
            return;
        }
        state.scannerLastCode = code;
        state.scannerLastAt = nowTs;
        playScannerSound('ok');

        const normalizedCode = normalizeCode(code);
        const product = findProductByCode(normalizedCode);
        if (!product) {
            clearScannerSelection(false);
            const ambiguousCode = state.ambiguousProductCodes.has(normalizedCode);
            if (ui.scanName instanceof HTMLElement) {
                ui.scanName.textContent = ambiguousCode
                    ? 'Codigo ambiguo: coincide con mas de un producto.'
                    : 'Codigo no encontrado en el catalogo.';
            }
            if (ui.scanVes instanceof HTMLElement) ui.scanVes.textContent = '0,00';
            if (ui.scanUsd instanceof HTMLElement) ui.scanUsd.textContent = '0,00';
            if (ui.scanTotalVes instanceof HTMLElement) ui.scanTotalVes.textContent = '0,00';
            if (ui.scanTotalUsd instanceof HTMLElement) ui.scanTotalUsd.textContent = '0,00';
            if (ui.scanQty instanceof HTMLInputElement) {
                ui.scanQty.value = '1';
                ui.scanQty.disabled = true;
            }
            if (ui.scanAdd instanceof HTMLButtonElement) {
                ui.scanAdd.disabled = true;
            }
            if (ui.scanCode instanceof HTMLElement) ui.scanCode.textContent = `Codigo: ${code}`;
            setScannerStatus(
                ambiguousCode
                    ? 'Codigo ambiguo detectado. Verifica el SKU/codigo de barras del producto.'
                    : 'Codigo detectado sin coincidencia en tienda.',
                'error'
            );
            startScannerSelectionCountdown();
            return;
        }

        state.scannerSelectionProductId = Number(product?.id || 0);
        state.scannerSelectionCode = code;
        state.scannerSelectionQty = 1;
        if (ui.scanName instanceof HTMLElement) ui.scanName.textContent = String(product?.nombre || 'Producto');
        if (ui.scanVes instanceof HTMLElement) ui.scanVes.textContent = String(product?.precio_ves_label || '0,00');
        if (ui.scanUsd instanceof HTMLElement) ui.scanUsd.textContent = String(product?.precio_usd_label || '0,00');
        if (ui.scanQty instanceof HTMLInputElement) {
            ui.scanQty.value = '1';
            ui.scanQty.disabled = false;
        }
        if (ui.scanAdd instanceof HTMLButtonElement) {
            ui.scanAdd.disabled = false;
        }
        if (ui.scanCode instanceof HTMLElement) ui.scanCode.textContent = `Codigo: ${code}`;
        updateScannerSelectionTotals();
        setScannerStatus('Producto detectado. Indica cantidad y pulsa Agregar.', 'success');
        startScannerSelectionCountdown();
        flashProductCard(Number(product?.id || 0));
        if (navigator.vibrate) navigator.vibrate(55);
    };

    const addScannerSelectionToCart = () => {
        const productId = Number(state.scannerSelectionProductId || 0);
        if (productId <= 0) {
            notify('warning', 'Escanea un producto primero.');
            return;
        }
        const qty = Math.max(0, toNumber(ui.scanQty?.value, state.scannerSelectionQty || 1));
        if (qty <= 0) {
            notify('warning', 'Indica una cantidad valida mayor a cero.');
            ui.scanQty?.focus();
            return;
        }
        const row = ensureProductEntry(productId);
        if (!row) {
            notify('warning', 'El producto escaneado no esta disponible.');
            return;
        }
        const nextQty = toNumber(row.cantidad, 0) + qty;
        setProductQty(productId, nextQty);
        clearScannerSelection(false);
        setScannerStatus('Producto agregado al carrito. Puedes escanear otro.', 'success');
    };

    const ensureBarcodeDetector = async () => {
        if (state.scannerDetector) return state.scannerDetector;
        if (!('BarcodeDetector' in window)) return null;
        const Detector = window.BarcodeDetector;
        try {
            let detector = null;
            if (typeof Detector.getSupportedFormats === 'function') {
                const supported = await Detector.getSupportedFormats();
                const wanted = ['ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_128', 'code_39', 'itf', 'codabar', 'qr_code'];
                const useFormats = wanted.filter((format) => supported.includes(format));
                detector = useFormats.length > 0 ? new Detector({ formats: useFormats }) : new Detector();
            } else {
                detector = new Detector();
            }
            state.scannerDetector = detector;
            return detector;
        } catch {
            return null;
        }
    };

    const detectScannerFrame = async () => {
        if (!state.scannerRunning || state.scannerDetectBusy) return;
        if (!(ui.scannerVideo instanceof HTMLVideoElement)) return;
        if (!state.scannerDetector) return;
        if (ui.scannerVideo.readyState < HTMLMediaElement.HAVE_CURRENT_DATA) return;

        state.scannerDetectBusy = true;
        try {
            const barcodes = await state.scannerDetector.detect(ui.scannerVideo);
            if (Array.isArray(barcodes) && barcodes.length > 0) {
                const rawValue = trimText(barcodes[0]?.rawValue || '');
                if (rawValue !== '') {
                    handleScannedCode(rawValue);
                }
            }
        } catch {
            // Ignore transient detect errors from camera frames.
        } finally {
            state.scannerDetectBusy = false;
        }
    };

    const stopScanner = () => {
        clearScannerSelection(false);
        if (state.scannerDetectTimer) {
            window.clearInterval(state.scannerDetectTimer);
            state.scannerDetectTimer = null;
        }
        if (state.scannerStream) {
            state.scannerStream.getTracks().forEach((track) => track.stop());
            state.scannerStream = null;
        }
        if (ui.scannerVideo instanceof HTMLVideoElement) {
            ui.scannerVideo.srcObject = null;
        }
        state.scannerRunning = false;
        state.scannerDetectBusy = false;
        if (ui.scannerWrap instanceof HTMLElement) {
            ui.scannerWrap.classList.remove('is-scanning');
        }
        if (ui.scannerClose instanceof HTMLButtonElement) {
            ui.scannerClose.hidden = true;
        }
        if (ui.scannerModal instanceof HTMLElement) {
            ui.scannerModal.hidden = true;
            ui.scannerModal.classList.remove('is-open');
        }
        document.body.classList.remove('tienda-public-scanner-open');
        setScannerStatus('Escanea un codigo para consultar precio.');
    };

    const openScannerModal = () => {
        if (!(ui.scannerModal instanceof HTMLElement)) return;
        ui.scannerModal.hidden = false;
        ui.scannerModal.classList.add('is-open');
        document.body.classList.add('tienda-public-scanner-open');
        if (ui.scannerClose instanceof HTMLButtonElement) {
            ui.scannerClose.hidden = false;
        }
    };

    const startScanner = async () => {
        if (state.scannerRunning) return;
        if (!(ui.scannerVideo instanceof HTMLVideoElement) || !(ui.scannerWrap instanceof HTMLElement) || !(ui.scannerModal instanceof HTMLElement)) {
            notify('error', 'El scanner no esta disponible en esta vista.');
            return;
        }
        openScannerModal();
        clearScannerSelection(false);

        if (!navigator.mediaDevices?.getUserMedia) {
            setScannerStatus('Tu navegador no permite usar la camara.', 'error');
            notify('warning', 'Camara no disponible en este dispositivo.');
            return;
        }

        const detector = await ensureBarcodeDetector();
        if (!detector) {
            setScannerStatus('Este navegador no soporta lector nativo.', 'error');
            notify('warning', 'Lector no soportado en este navegador.');
            return;
        }

        try {
            const stream = await navigator.mediaDevices.getUserMedia({
                video: {
                    facingMode: { ideal: 'environment' },
                    width: { ideal: 1280 },
                    height: { ideal: 720 },
                },
                audio: false,
            });
            state.scannerStream = stream;
            ui.scannerVideo.srcObject = stream;
            await ui.scannerVideo.play();
            state.scannerRunning = true;
            state.scannerLastCode = '';
            state.scannerLastAt = 0;
            ui.scannerWrap.classList.add('is-scanning');
            setScannerStatus('Scanner activo. Enfoca el codigo en pantalla.', 'success');
            state.scannerDetectTimer = window.setInterval(() => {
                void detectScannerFrame();
            }, 220);
        } catch (error) {
            setScannerStatus('No se pudo abrir la camara.', 'error');
            notify('warning', error instanceof Error ? error.message : 'No se pudo abrir la camara.');
        }
    };

    const syncCartNow = async () => {
        if (isActiveOrderState()) {
            return true;
        }
        if (state.syncPromise) {
            if (state.syncing) {
                state.syncPending = true;
            }
            return state.syncPromise;
        }
        if (trimText(root.dataset.syncUrl) === '') return false;
        state.syncing = true;
        state.syncPending = false;
        state.syncPromise = (async () => {
            try {
                const response = await fetch(String(root.dataset.syncUrl), {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        scope_token: state.scopeToken,
                        items: listCartItems(),
                    }),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload?.ok === false) {
                    if (payload?.data?.order) {
                        hydrateOrderFromPayload(payload.data.order);
                        if (ui.message instanceof HTMLElement) {
                            ui.message.textContent = 'Este pedido ya fue registrado. En breve la tienda se limpiara para iniciar uno nuevo.';
                        }
                        state.cartDirty = false;
                        return false;
                    }
                    if (payload?.reset_required) {
                        resetStoreSession({
                            message: payload?.message || 'El carrito anterior ya no esta disponible. Arma uno nuevo para continuar.',
                        });
                        return false;
                    }
                    notify(response.status === 422 ? 'warning' : 'error', payload?.message || 'No se pudo sincronizar el carrito.');
                    return false;
                }

                const scopeToken = trimText(payload?.data?.scope_token || '');
                if (scopeToken !== '') {
                    writeScopeToken(scopeToken);
                }
                const cart = payload?.data?.cart;
                if (cart && typeof cart === 'object' && Array.isArray(cart.items)) {
                    state.cartState = String(cart.estado || '').trim().toLowerCase();
                    state.appliedCartSignature = buildCartEntriesSignature(cart.items);
                    rebuildCartStateFromItems(cart.items);
                    hydrateOrderFromPayload(payload?.data?.order || cart?.pedido_online || null);
                    state.cartDirty = false;
                    renderCart();
                }
                return true;
            } catch {
                notify('error', 'Error de conexion sincronizando carrito.');
                return false;
            } finally {
                state.syncing = false;
                const shouldRepeat = state.syncPending;
                state.syncPending = false;
                state.syncPromise = null;
                if (shouldRepeat && !isActiveOrderState()) {
                    window.setTimeout(() => {
                        void syncCartNow();
                    }, 140);
                }
            }
        })();

        return state.syncPromise;
    };

    const ensureCartReadyForCheckout = async () => {
        if (isActiveOrderState()) return true;
        if (state.syncTimer) {
            window.clearTimeout(state.syncTimer);
            state.syncTimer = null;
        }
        if (state.syncPromise) {
            await state.syncPromise;
        }
        if (state.cartDirty || trimText(state.scopeToken || '') === '') {
            return Boolean(await syncCartNow());
        }
        return true;
    };

    const queueSyncCart = (delay = 240) => {
        if (isActiveOrderState()) {
            return;
        }
        if (state.syncTimer) window.clearTimeout(state.syncTimer);
        state.syncTimer = window.setTimeout(() => {
            syncCartNow();
        }, Math.max(120, Number(delay) || 240));
    };

    const saveCart = async () => {
        markUiInteraction();
        if (state.order && typeof state.order === 'object') {
            setCartPanel(false);
            setCheckoutStep('pedido', { openModal: true });
            return;
        }
        if (!state.cart.size) {
            notify('warning', 'Agrega productos antes de guardar el carrito.');
            return;
        }
        try {
            const synced = await ensureCartReadyForCheckout();
            if (!synced) {
                return;
            }
            if (isActiveOrderState()) {
                setCartPanel(false);
                setCheckoutStep('pedido', { openModal: true });
                return;
            }
            setCartPanel(false);
            setCheckoutStep('cliente', { openModal: true });
            refreshCheckoutUi();
        } catch {
            notify('error', 'Error de conexion preparando el carrito para checkout.');
        }
    };

    const fetchCheckoutQuote = async (options = {}) => {
        if (state.quoting) return;
        markUiInteraction();
        if (isActiveOrderState()) {
            setCheckoutStep('pedido', { openModal: true });
            return;
        }
        const advance = Boolean(options?.advance);
        const silent = Boolean(options?.silent);
        if (advance && !validatePaymentStepBeforeQuoteAdvance()) {
            return;
        }
        const payload = currentCheckoutPayload();
        if (!payload.scope_token) {
            if (!silent) notify('warning', 'No se pudo resolver el carrito actual.');
            return;
        }
        state.quoting = true;
        const busyMessage = advance
            ? 'Revisando el total del pedido...'
            : 'Calculando el precio exacto del delivery...';
        setQuoteOrderPending(true, advance ? 'Revisando total...' : 'Calculando...');
        setCheckoutBusy(true, busyMessage);
        if (state.deliveryType === 'delivery') {
            setDeliveryQuoteLoading(true, silent ? 'Calculando costo del delivery...' : 'Calculando costo y tiempo del delivery...');
        }
        try {
            const synced = await ensureCartReadyForCheckout();
            if (!synced) {
                return;
            }
            if (isActiveOrderState()) {
                setCheckoutStep('pedido', { openModal: true });
                return;
            }
            const response = await fetch(String(root.dataset.quoteUrl || ''), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok || data?.ok === false) {
                const message = data?.message || 'No se pudo calcular el checkout.';
                state.quote = null;
                renderQuoteSummary();
                if (state.deliveryType === 'delivery') {
                    void drawDeliveryRouteLine({ preferQuote: false, fitBounds: false });
                }
                if (silent) {
                    if (state.deliveryType === 'delivery') {
                        setDeliveryMapStatus(message, 'warning');
                    }
                } else {
                    notify(response.status === 422 ? 'warning' : 'error', message);
                }
                return;
            }
            state.quote = data?.data?.quote && typeof data.data.quote === 'object' ? data.data.quote : null;
            if (data?.data?.checkout && typeof data.data.checkout === 'object') {
                state.checkoutContext = data.data.checkout;
                populatePaymentAccounts();
            }
            renderQuoteSummary();
            if (state.deliveryType === 'delivery') {
                void drawDeliveryRouteLine({ preferQuote: true, fitBounds: false });
            }
            if (state.deliveryType === 'delivery' && state.quote && typeof state.quote === 'object') {
                setDeliveryMapStatus(
                    buildDeliveryQuoteStatusMessage(state.quote),
                    state.quote.route_estimated ? 'warning' : '',
                );
            }
            if (advance) {
                setCheckoutStep('confirmacion', { openModal: true });
            }
        } catch {
            state.quote = null;
            renderQuoteSummary();
            if (state.deliveryType === 'delivery') {
                void drawDeliveryRouteLine({ preferQuote: false, fitBounds: false });
            }
            if (silent) {
                if (state.deliveryType === 'delivery') {
                    setDeliveryMapStatus('Error de conexion calculando el delivery. Intenta nuevamente.', 'warning');
                }
            } else {
                notify('error', 'Error de conexion calculando el checkout.');
            }
        } finally {
            state.quoting = false;
            setDeliveryQuoteLoading(false);
            setQuoteOrderPending(false);
            setCheckoutBusy(false);
        }
    };

    const quoteCheckout = async () => {
        await fetchCheckoutQuote({ advance: true, silent: false });
    };

    const confirmOrder = async () => {
        if (state.confirming) return;
        markUiInteraction();
        if (isActiveOrderState()) {
            setCheckoutStep('pedido', { openModal: true });
            return;
        }
        const payload = currentCheckoutPayload();
        if (!payload.scope_token) {
            notify('warning', 'No se pudo resolver el carrito actual.');
            return;
        }
        state.confirming = true;
        setCheckoutBusy(true, 'Registrando el pedido...');
        if (ui.confirmOrder instanceof HTMLButtonElement) ui.confirmOrder.disabled = true;
        try {
            const synced = await ensureCartReadyForCheckout();
            if (!synced) {
                return;
            }
            const response = await fetch(String(root.dataset.confirmUrl || ''), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok || data?.ok === false) {
                notify(response.status === 422 ? 'warning' : 'error', data?.message || 'No se pudo confirmar el pedido.');
                return;
            }
            hydrateOrderFromPayload(data?.data?.order || null, { openModal: true });
            if (ui.message instanceof HTMLElement) {
                ui.message.textContent = 'Tu pedido ya fue registrado correctamente.';
            }
            notify('success', 'Pedido registrado exitosamente.');
        } catch {
            notify('error', 'Error de conexion confirmando el pedido.');
        } finally {
            state.confirming = false;
            setCheckoutBusy(false);
            if (ui.confirmOrder instanceof HTMLButtonElement) ui.confirmOrder.disabled = false;
        }
    };

    const fetchOrderStatus = async () => {
        if (shouldPauseStatusRefresh()) return;
        const token = trimText(state.orderToken || '');
        const template = trimText(root.dataset.orderStatusTemplate || '');
        if (token === '' || template === '') return;
        const url = template.replace('__token__', encodeURIComponent(token));
        try {
            const response = await fetch(url, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok || payload?.ok === false) return;
            hydrateOrderFromPayload(payload?.data?.order || null);
        } catch {
            // silent refresh
        }
    };

    const fetchCatalog = async () => {
        const response = await fetch(String(root.dataset.catalogUrl || ''), {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        const payload = await response.json().catch(() => ({}));
        if (!response.ok || payload?.ok === false) {
            throw new Error(payload?.message || 'No se pudo cargar el catalogo.');
        }
        const data = payload?.data || {};
        state.products = Array.isArray(data?.catalog?.products) ? data.catalog.products : [];
        state.categories = Array.isArray(data?.catalog?.categories) ? data.catalog.categories : [];
        state.checkoutContext = data?.checkout && typeof data.checkout === 'object' ? data.checkout : state.checkoutContext;
        rebuildProductCodeIndex();
        const message = trimText(data?.config?.mensaje_caja || '');
        if (message !== '') state.messageCaja = message;
        populatePaymentAccounts();
        refreshCheckoutUi();
        syncFloatingWhatsapp();
        renderCategories();
        renderProducts();
    };

    const applyStatusCart = (cart) => {
        if (!cart || typeof cart !== 'object') return;
        const status = trimText(cart.estado || '').toLowerCase();
        state.cartState = status;
        const scopeToken = trimText(cart.scope_token || '');
        if (scopeToken !== '') writeScopeToken(scopeToken);

        if (Array.isArray(cart.items)) {
            const signature = buildCartEntriesSignature(cart.items);
            if (signature !== state.appliedCartSignature) {
                state.appliedCartSignature = signature;
                rebuildCartStateFromItems(cart.items);
                state.cartDirty = false;
                renderCart();
            }
        }

        hydrateOrderFromPayload(cart?.pedido_online || null);
        if (trimText(cart.cliente_documento || '') !== '') applyCustomerDocumentToForm(trimText(cart.cliente_documento || ''));
        if (ui.customerName instanceof HTMLInputElement && trimText(cart.cliente_nombre || '') !== '') ui.customerName.value = trimText(cart.cliente_nombre || '');
        if (trimText(cart.cliente_telefono || '') !== '') applyCustomerPhoneToForm(trimText(cart.cliente_telefono || ''));
        if (ui.customerAddress instanceof HTMLTextAreaElement && trimText(cart.cliente_direccion || '') !== '') ui.customerAddress.value = trimText(cart.cliente_direccion || '');
        if (trimText(cart.cliente_documento || '') !== '' || trimText(cart.cliente_nombre || '') !== '') {
            state.customerLookupResolved = true;
            setCustomerFieldsEnabled(true);
        }

        if (!(ui.message instanceof HTMLElement)) return;
        if (status === 'bloqueado_pos') {
            ui.message.textContent = 'Tu carrito fue abierto en caja. Indica tu nombre o cedula para cancelar.';
        } else if (status === 'consumido') {
            resetStoreSession({
                message: 'Tu carrito ya fue cobrado en caja.',
            });
        } else if (status === 'expirado' || status === 'cancelado') {
            resetStoreSession({
                message: 'El carrito vencio o fue cancelado. Arma uno nuevo para continuar.',
            });
        }
    };

    const fetchStatus = async () => {
        if (shouldPauseStatusRefresh()) return;
        if (trimText(root.dataset.statusUrl) === '') return;
        const url = new URL(String(root.dataset.statusUrl), window.location.href);
        if (state.scopeToken) url.searchParams.set('scope_token', state.scopeToken);
        const response = await fetch(url.toString(), {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        const payload = await response.json().catch(() => ({}));
        if (!response.ok || payload?.ok === false) return;
        const data = payload?.data || {};
        if (trimText(data?.scope_token || '') !== '') {
            writeScopeToken(data.scope_token);
        }
        if (data?.exists && data?.cart) {
            applyStatusCart(data.cart);
        }
        if (data?.order) {
            hydrateOrderFromPayload(data.order);
        }
    };

    if (ui.search instanceof HTMLInputElement) {
        ui.search.addEventListener('input', () => {
            markUiInteraction();
            state.search = ui.search.value;
            renderProducts();
        });
    }
    if (ui.category instanceof HTMLSelectElement) {
        ui.category.addEventListener('change', () => {
            markUiInteraction();
            state.categoryId = ui.category.value;
            renderProducts();
        });
    }
    if (ui.products instanceof HTMLElement) {
        ui.products.addEventListener('click', (event) => {
            markUiInteraction();
            const target = event.target instanceof Element ? event.target : null;
            if (!target) return;
            const promoOpenBtn = target.closest('.js-store-promo-open');
            if (promoOpenBtn instanceof HTMLElement) {
                setPromoGalleryOpen(true, Number(promoOpenBtn.dataset.promoIndex || state.promoActiveIndex));
                return;
            }
            const promoPrevBtn = target.closest('.js-store-promo-prev');
            if (promoPrevBtn instanceof HTMLElement) {
                state.promoActiveIndex = normalizePromoIndex(state.promoActiveIndex - 1);
                renderProducts();
                return;
            }
            const promoNextBtn = target.closest('.js-store-promo-next');
            if (promoNextBtn instanceof HTMLElement) {
                state.promoActiveIndex = normalizePromoIndex(state.promoActiveIndex + 1);
                renderProducts();
                return;
            }
            const promoDotBtn = target.closest('.js-store-promo-dot');
            if (promoDotBtn instanceof HTMLElement) {
                state.promoActiveIndex = normalizePromoIndex(Number(promoDotBtn.dataset.promoIndex || 0));
                renderProducts();
                return;
            }
            const plusBtn = target.closest('.js-store-plus');
            if (plusBtn instanceof HTMLElement) {
                updateProductQty(Number(plusBtn.dataset.productId || 0), 1);
                return;
            }
            const minusBtn = target.closest('.js-store-minus');
            if (minusBtn instanceof HTMLElement) {
                updateProductQty(Number(minusBtn.dataset.productId || 0), -1);
            }
        });
    }
    if (ui.cartList instanceof HTMLElement) {
        ui.cartList.addEventListener('click', (event) => {
            markUiInteraction();
            const target = event.target instanceof Element ? event.target : null;
            if (!target) return;
            const plusBtn = target.closest('.js-store-cart-plus');
            if (plusBtn instanceof HTMLElement) {
                updateProductQty(Number(plusBtn.dataset.productId || 0), 1);
                return;
            }
            const minusBtn = target.closest('.js-store-cart-minus');
            if (minusBtn instanceof HTMLElement) {
                updateProductQty(Number(minusBtn.dataset.productId || 0), -1);
                return;
            }
            const removeBtn = target.closest('.js-store-cart-remove');
            if (removeBtn instanceof HTMLElement) {
                setProductQty(Number(removeBtn.dataset.productId || 0), 0);
            }
        });
    }
    if (ui.cartToggle instanceof HTMLButtonElement) {
        ui.cartToggle.addEventListener('click', () => setCartPanel(true));
    }
    if (ui.themeToggle instanceof HTMLButtonElement) {
        ui.themeToggle.addEventListener('click', () => {
            markUiInteraction();
            applyTheme(state.activeTheme === 'dark' ? 'light' : 'dark');
        });
    }
    if (ui.orderLookupOpen instanceof HTMLButtonElement) {
        ui.orderLookupOpen.addEventListener('click', () => {
            setOrderLookupModalOpen(true);
        });
    }
    if (ui.cartClose instanceof HTMLButtonElement) {
        ui.cartClose.addEventListener('click', () => setCartPanel(false));
    }
    if (ui.checkoutClose instanceof HTMLButtonElement) {
        ui.checkoutClose.addEventListener('click', () => {
            setCheckoutModalOpen(false);
        });
    }
    if (ui.orderLookupClose instanceof HTMLButtonElement) {
        ui.orderLookupClose.addEventListener('click', () => {
            setOrderLookupModalOpen(false);
        });
    }
    if (ui.checkoutModal instanceof HTMLElement) {
        ui.checkoutModal.addEventListener('click', (event) => {
            if (event.target === ui.checkoutModal) {
                setCheckoutModalOpen(false);
            }
        });
    }
    if (ui.orderLookupModal instanceof HTMLElement) {
        ui.orderLookupModal.addEventListener('click', (event) => {
            if (event.target === ui.orderLookupModal) {
                setOrderLookupModalOpen(false);
            }
        });
    }
    if (ui.orderLookupDocument instanceof HTMLInputElement) {
        ui.orderLookupDocument.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                void searchOrdersByDocument();
            }
        });
    }
    if (ui.orderLookupSearch instanceof HTMLButtonElement) {
        ui.orderLookupSearch.addEventListener('click', () => {
            void searchOrdersByDocument();
        });
    }
    [ui.policyTermsCheck, ui.policyPrivacyCheck].forEach((input) => {
        if (!(input instanceof HTMLInputElement)) return;
        input.addEventListener('change', () => {
            syncPolicyAcceptButton();
        });
    });
    if (ui.policyAccept instanceof HTMLButtonElement) {
        ui.policyAccept.addEventListener('click', () => {
            acceptStorePolicy();
        });
    }
    if (ui.policyDecline instanceof HTMLButtonElement) {
        ui.policyDecline.addEventListener('click', () => {
            if (window.history.length > 1) {
                window.history.back();
                return;
            }
            window.location.href = window.location.origin;
        });
    }
    if (ui.orderLookupResults instanceof HTMLElement) {
        ui.orderLookupResults.addEventListener('click', (event) => {
            const target = event.target instanceof Element ? event.target : null;
            if (!target) return;
            const toggleBtn = target.closest('.js-store-order-items-toggle');
            if (!(toggleBtn instanceof HTMLElement)) return;
            const orderId = Number(toggleBtn.dataset.orderId || 0);
            if (orderId <= 0) return;
            if (state.lookupExpandedItems.has(orderId)) {
                state.lookupExpandedItems.delete(orderId);
            } else {
                state.lookupExpandedItems.add(orderId);
            }
            renderLookupOrders();
        });
    }
    if (ui.saveCart instanceof HTMLButtonElement) {
        ui.saveCart.addEventListener('click', () => {
            void saveCart();
        });
    }
    if (ui.checkoutCancel instanceof HTMLButtonElement) {
        ui.checkoutCancel.addEventListener('click', () => {
            state.quote = null;
            setCheckoutStep('cart', { openModal: false });
            setCartPanel(true);
        });
    }
    ui.stepNextButtons.forEach((button) => {
        if (!(button instanceof HTMLButtonElement)) return;
        button.addEventListener('click', () => {
            markUiInteraction();
            const nextStep = trimText(button.dataset.nextStep || '');
            if (nextStep === 'entrega' && !validateCustomerStepBeforeAdvance()) {
                return;
            }
            if (nextStep === 'pago' && !validateDeliveryStepBeforeAdvance()) {
                return;
            }
            if (nextStep !== '') {
                setCheckoutStep(nextStep);
            }
        });
    });
    ui.stepPrevButtons.forEach((button) => {
        if (!(button instanceof HTMLButtonElement)) return;
        button.addEventListener('click', () => {
            markUiInteraction();
            const prevStep = trimText(button.dataset.prevStep || '');
            if (prevStep !== '') {
                setCheckoutStep(prevStep);
            }
        });
    });
    ui.deliveryTypeInputs.forEach((input) => {
        if (!(input instanceof HTMLInputElement)) return;
        input.addEventListener('change', () => {
            markUiInteraction();
            syncCheckoutModeFromInputs();
            refreshCheckoutUi();
            if (state.deliveryType === 'delivery') {
                scheduleAutoDeliveryQuote(180);
                return;
            }
            if (state.autoQuoteTimer) {
                window.clearTimeout(state.autoQuoteTimer);
                state.autoQuoteTimer = null;
            }
            resetDeliveryQuoteVisuals();
        });
    });
    ui.paymentChoiceInputs.forEach((input) => {
        if (!(input instanceof HTMLInputElement)) return;
        input.addEventListener('change', () => {
            markUiInteraction();
            syncCheckoutModeFromInputs();
            refreshCheckoutUi();
        });
    });
    if (ui.paymentAccount instanceof HTMLSelectElement) {
        ui.paymentAccount.addEventListener('change', () => {
            markUiInteraction();
            renderSelectedPaymentAccount();
        });
    }
    if (ui.paymentReference instanceof HTMLInputElement) {
        ui.paymentReference.addEventListener('input', () => {
            markUiInteraction();
            const digits = normalizePaymentReference(ui.paymentReference.value || '');
            if (ui.paymentReference.value !== digits) {
                ui.paymentReference.value = digits;
            }
        });
    }
    if (ui.paymentReferencePaste instanceof HTMLButtonElement) {
        ui.paymentReferencePaste.addEventListener('click', async () => {
            if (!(ui.paymentReference instanceof HTMLInputElement)) {
                return;
            }

            if (!navigator.clipboard?.readText) {
                notify('warning', 'Tu navegador no permitio leer el portapapeles. Pega la referencia manualmente.');
                return;
            }

            try {
                const digits = normalizePaymentReference(await navigator.clipboard.readText());
                if (digits === '') {
                    notify('warning', 'No se encontro una referencia numerica en el portapapeles.');
                    return;
                }

                ui.paymentReference.value = digits;
                markUiInteraction();
                ui.paymentReference.dispatchEvent(new Event('input', { bubbles: true }));
                ui.paymentReference.focus();
                ui.paymentReference.setSelectionRange(digits.length, digits.length);
            } catch {
                notify('warning', 'No se pudo leer el portapapeles. Intenta pegar la referencia manualmente.');
            }
        });
    }
    if (ui.paymentAccountCopy instanceof HTMLButtonElement) {
        ui.paymentAccountCopy.addEventListener('click', async () => {
            const text = buildPaymentAccountCopyText();
            if (trimText(text) === '') {
                notify('warning', 'Selecciona primero una cuenta de cobro para copiar los datos.');
                return;
            }

            try {
                const copied = await copyTextToClipboard(text);
                if (!copied) {
                    notify('warning', 'No se pudo copiar automaticamente. Intenta nuevamente.');
                    return;
                }
                notify('success', 'Datos de cobro copiados con el monto ajustado a la moneda de la cuenta.');
            } catch {
                notify('warning', 'No se pudo copiar automaticamente. Intenta nuevamente.');
            }
        });
    }
    if (ui.customerLookup instanceof HTMLButtonElement) {
        ui.customerLookup.addEventListener('click', () => {
            markUiInteraction();
            void searchCustomerByDocument();
        });
    }
    if (ui.customerDocumentType instanceof HTMLSelectElement) {
        ui.customerDocumentType.addEventListener('change', () => {
            markUiInteraction();
            syncCustomerDocumentInputUi();
            if (ui.customerDocument instanceof HTMLInputElement) {
                ui.customerDocument.value = normalizeDigits(ui.customerDocument.value).slice(0, ui.customerDocument.maxLength || 10);
            }
            clearCustomerIdentity(true);
        });
    }
    if (ui.customerDocument instanceof HTMLInputElement) {
        ui.customerDocument.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                void searchCustomerByDocument();
            }
        });
        ui.customerDocument.addEventListener('input', () => {
            markUiInteraction();
            const normalized = normalizeDigits(ui.customerDocument.value).slice(0, ui.customerDocument.maxLength || 10);
            if (ui.customerDocument.value !== normalized) {
                ui.customerDocument.value = normalized;
            }
            clearCustomerIdentity(true);
        });
    }
    if (ui.customerPhoneCountry instanceof HTMLInputElement) {
        ui.customerPhoneCountry.addEventListener('input', () => {
            markUiInteraction();
            const digits = normalizeDigits(ui.customerPhoneCountry.value).slice(0, 4);
            ui.customerPhoneCountry.value = digits === '' ? '+' : `+${digits}`;
        });
        ui.customerPhoneCountry.addEventListener('blur', () => {
            ui.customerPhoneCountry.value = normalizePhoneCountryCode(ui.customerPhoneCountry.value, defaultPhoneCountryCode);
        });
    }
    if (ui.customerPhone instanceof HTMLInputElement) {
        ui.customerPhone.addEventListener('input', () => {
            markUiInteraction();
            const normalized = normalizeDigits(ui.customerPhone.value).slice(0, 15);
            if (ui.customerPhone.value !== normalized) {
                ui.customerPhone.value = normalized;
            }
        });
    }
    [ui.customerName].forEach((input) => {
        if (!(input instanceof HTMLInputElement)) return;
        input.addEventListener('input', () => {
            markUiInteraction();
        });
    });
    if (ui.deliveryReference instanceof HTMLTextAreaElement) {
        ui.deliveryReference.addEventListener('input', () => {
            markUiInteraction();
        });
    }
    if (ui.useCurrentLocation instanceof HTMLButtonElement) {
        ui.useCurrentLocation.addEventListener('click', async () => {
            markUiInteraction();
            await ensureDeliveryMap();
            if (!navigator.geolocation) {
                notify('warning', 'Tu navegador no permite obtener la ubicacion actual.');
                return;
            }
            if (!canUseBrowserGeolocation()) {
                notifyModal(
                    'warning',
                    'Ubicacion no disponible',
                    'En el telefono el GPS solo funciona si abres esta tienda con HTTPS. Si entraste por una IP local en http, el navegador no mostrara el permiso. Mientras tanto puedes tocar el mapa para marcar el punto manualmente.',
                );
                setDeliveryMapStatus('El GPS automatico requiere HTTPS en el telefono. Tambien puedes tocar el mapa para marcar el punto.', 'warning');
                return;
            }
            setDeliveryMapStatus('Solicitando permiso de ubicacion al navegador...');
            navigator.geolocation.getCurrentPosition((position) => {
                updateDeliveryMarker(position.coords.latitude, position.coords.longitude);
                refreshDeliveryMapViewport([0, 90]);
            }, (error) => {
                const code = Number(error?.code || 0);
                let message = 'No se pudo obtener tu ubicacion actual.';
                if (code === 1) {
                    message = 'El navegador no tiene permiso para usar tu ubicacion. Debes permitir el acceso al GPS.';
                } else if (code === 2) {
                    message = 'No se pudo determinar tu ubicacion actual. Revisa que el GPS del telefono este activo.';
                } else if (code === 3) {
                    message = 'La ubicacion tardo demasiado en responder. Intenta nuevamente con mejor senal.';
                }
                notify('warning', message);
                setDeliveryMapStatus(message, 'warning');
            }, {
                enableHighAccuracy: true,
                timeout: 12000,
                maximumAge: 0,
            });
        });
    }
    if (ui.quoteOrder instanceof HTMLButtonElement) {
        ui.quoteOrder.addEventListener('click', () => {
            void quoteCheckout();
        });
    }
    if (ui.confirmOrder instanceof HTMLButtonElement) {
        ui.confirmOrder.addEventListener('click', () => {
            void confirmOrder();
        });
    }
    if (ui.orderFinish instanceof HTMLButtonElement) {
        ui.orderFinish.addEventListener('click', () => {
            resetStoreSession({
                message: 'Pedido finalizado. La tienda quedo lista para registrar otro pedido.',
            });
        });
    }
    if (ui.scannerOpenBtns.length > 0) {
        ui.scannerOpenBtns.forEach((button) => {
            if (button instanceof HTMLButtonElement) {
                button.addEventListener('click', () => {
                    void startScanner();
                });
            }
        });
    }
    if (ui.scannerClose instanceof HTMLButtonElement) {
        ui.scannerClose.addEventListener('click', () => {
            stopScanner();
        });
    }
    if (ui.scanQty instanceof HTMLInputElement) {
        ui.scanQty.addEventListener('input', () => {
            updateScannerSelectionTotals();
            if (Number(state.scannerSelectionProductId || 0) > 0) {
                startScannerSelectionCountdown();
            }
        });
    }
    if (ui.scanAdd instanceof HTMLButtonElement) {
        ui.scanAdd.addEventListener('click', () => {
            addScannerSelectionToCart();
        });
    }
    if (ui.scannerCartBtn instanceof HTMLButtonElement) {
        ui.scannerCartBtn.addEventListener('click', () => {
            stopScanner();
            setCartPanel(true);
        });
    }
    if (ui.scannerModal instanceof HTMLElement) {
        ui.scannerModal.addEventListener('click', (event) => {
            if (event.target === ui.scannerModal) {
                stopScanner();
            }
        });
    }
    if (ui.promoClose instanceof HTMLButtonElement) {
        ui.promoClose.addEventListener('click', () => {
            setPromoGalleryOpen(false);
        });
    }
    if (ui.promoPrev instanceof HTMLButtonElement) {
        ui.promoPrev.addEventListener('click', () => {
            state.promoModalIndex = normalizePromoIndex(state.promoModalIndex - 1);
            renderPromoGallery();
        });
    }
    if (ui.promoNext instanceof HTMLButtonElement) {
        ui.promoNext.addEventListener('click', () => {
            state.promoModalIndex = normalizePromoIndex(state.promoModalIndex + 1);
            renderPromoGallery();
        });
    }
    if (ui.promoDots instanceof HTMLElement) {
        ui.promoDots.addEventListener('click', (event) => {
            const target = event.target instanceof Element ? event.target : null;
            if (!target) return;
            const dotBtn = target.closest('.js-store-promo-modal-dot');
            if (!(dotBtn instanceof HTMLElement)) return;
            state.promoModalIndex = normalizePromoIndex(Number(dotBtn.dataset.promoIndex || 0));
            renderPromoGallery();
        });
    }
    if (ui.promoModal instanceof HTMLElement) {
        ui.promoModal.addEventListener('click', (event) => {
            if (event.target === ui.promoModal) {
                setPromoGalleryOpen(false);
            }
        });
    }
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && ui.promoModal instanceof HTMLElement && !ui.promoModal.hidden) {
            setPromoGalleryOpen(false);
            return;
        }
        if (ui.promoModal instanceof HTMLElement && !ui.promoModal.hidden) {
            if (event.key === 'ArrowLeft') {
                state.promoModalIndex = normalizePromoIndex(state.promoModalIndex - 1);
                renderPromoGallery();
                return;
            }
            if (event.key === 'ArrowRight') {
                state.promoModalIndex = normalizePromoIndex(state.promoModalIndex + 1);
                renderPromoGallery();
                return;
            }
        }
        if (event.key === 'Escape' && ui.scannerModal instanceof HTMLElement && !ui.scannerModal.hidden) {
            stopScanner();
            return;
        }
        if (event.key === 'Escape' && ui.orderLookupModal instanceof HTMLElement && !ui.orderLookupModal.hidden) {
            setOrderLookupModalOpen(false);
            return;
        }
        if (event.key === 'Escape' && isCheckoutModalOpen()) {
            setCheckoutModalOpen(false);
        }
    });
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState !== 'visible') {
            stopScanner();
        }
    });
    window.addEventListener('beforeunload', () => {
        stopScanner();
    });
    window.addEventListener('pagehide', () => {
        stopScanner();
    });

    const init = async () => {
        const storedOrderSession = readOrderSessionMeta();
        if (storedOrderSession && storedOrderSession.expiresAt <= Date.now()) {
            clearScopeToken();
            clearOrderToken();
            clearOrderSessionMeta();
        }

        state.scopeToken = readScopeToken();
        state.orderToken = readOrderToken();
        applyTheme(readStoredTheme());
        resetScannerResult();
        setScannerStatus('Escanea un codigo para consultar precio.');
        setOrderLookupStatus('Ingresa la cedula del cliente para consultar pedidos activos.');
        syncCustomerDocumentInputUi();
        applyCustomerPhoneToForm('');
        setCustomerStatus('');
        syncCustomerLookupButton();
        syncFloatingWhatsapp();
        syncPolicyAcceptButton();
        setPolicyModalOpen(!hasAcceptedPolicy());
        populatePaymentAccounts();
        refreshCheckoutUi();
        renderCart();
        setCartPanel(false);
        try {
            await fetchCatalog();
            await fetchStatus();
            if (state.orderToken) {
                await fetchOrderStatus();
            }
            if (state.scopeToken && state.cart.size > 0 && !isActiveOrderState()) {
                queueSyncCart(120);
            }
        } catch (error) {
            notify('error', error instanceof Error ? error.message : 'No se pudo abrir la tienda online.');
            if (ui.products instanceof HTMLElement) {
                ui.products.innerHTML = '<div class="ventas-pos-empty text-danger">Error cargando tienda online.</div>';
            }
        } finally {
            if (state.statusTimer) window.clearInterval(state.statusTimer);
            state.statusTimer = window.setInterval(() => {
                fetchStatus().catch(() => {
                    // Ignore.
                });
                fetchOrderStatus().catch(() => {
                    // Ignore.
                });
            }, 15000);
        }
    };

    init();
}
