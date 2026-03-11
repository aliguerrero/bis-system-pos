import QRCode from 'qrcode';
import { launchBrowserPrintFrame } from './browser-print-dispatch';
import { playScannerSound } from './scanner-sound';

const root = document.getElementById('ventas-pos-app');

if (root) {
    const canUsePos = String(root.dataset.canUsePos || '0') === '1';
    if (!canUsePos) {
        // Access denied view.
    } else {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const normalizeAppUrl = (rawUrl) => {
            const value = String(rawUrl || '').trim();
            if (value === '') return '';
            try {
                const parsed = new URL(value, window.location.href);
                const current = new URL(window.location.href);
                if (parsed.origin !== current.origin) {
                    return `${current.origin}${parsed.pathname}${parsed.search}${parsed.hash}`;
                }
                return parsed.toString();
            } catch {
                return value;
            }
        };
        const urls = {
            options: String(root.dataset.optionsUrl || ''),
            list: String(root.dataset.listUrl || ''),
            showTemplate: String(root.dataset.showUrlTemplate || ''),
            store: String(root.dataset.storeUrl || ''),
            updateTemplate: String(root.dataset.updateUrlTemplate || ''),
            unlockTemplate: String(root.dataset.unlockUrlTemplate || ''),
            deleteDraftTemplate: String(root.dataset.deleteDraftUrlTemplate || ''),
            transferDraftTemplate: String(root.dataset.transferDraftUrlTemplate || ''),
            webCartsDeleteTemplate: String(root.dataset.webCartsDeleteUrlTemplate || ''),
            webCartsList: String(root.dataset.webCartsListUrl || ''),
            webCartsOpenTemplate: String(root.dataset.webCartsOpenUrlTemplate || ''),
            webCartsSyncTemplate: String(root.dataset.webCartsSyncUrlTemplate || ''),
            webCartsReleaseTemplate: String(root.dataset.webCartsReleaseUrlTemplate || ''),
            creditList: String(root.dataset.creditListUrl || ''),
            creditShowTemplate: String(root.dataset.creditShowUrlTemplate || ''),
            creditOpenTemplate: String(root.dataset.creditOpenUrlTemplate || ''),
            creditReleaseTemplate: String(root.dataset.creditReleaseUrlTemplate || ''),
            creditPayTemplate: String(root.dataset.creditPayUrlTemplate || ''),
            reservasSync: String(root.dataset.reservasSyncUrl || ''),
            stockLive: String(root.dataset.stockLiveUrl || ''),
            finalize: String(root.dataset.finalizeUrl || ''),
            printTemplate: String(root.dataset.printUrlTemplate || ''),
            customerStore: String(root.dataset.customerStoreUrl || ''),
            cashStatus: String(root.dataset.cashStatusUrl || ''),
            cashOpen: String(root.dataset.cashOpenUrl || ''),
            cashClose: String(root.dataset.cashCloseUrl || ''),
            remoteIndex: String(root.dataset.remoteIndexUrl || ''),
            remoteEquipos: String(root.dataset.remoteEquiposUrl || ''),
            remoteStatus: String(root.dataset.remoteStatusUrl || ''),
            remoteCreateSession: String(root.dataset.remoteCreateSessionUrl || ''),
            remoteCloseSession: String(root.dataset.remoteCloseSessionUrl || ''),
            secureExit: String(root.dataset.secureExitUrl || ''),
            dashboard: String(root.dataset.dashboardUrl || ''),
            login: String(root.dataset.loginUrl || ''),
            ratesQuick: String(document.body?.dataset?.ratesQuickUrl || ''),
        };
        Object.keys(urls).forEach((key) => {
            urls[key] = normalizeAppUrl(urls[key]);
        });
        const isAdminPos = String(root.dataset.isAdminPos || '0') === '1';

        const ui = {
            layout: root.querySelector('.js-pos-layout'),
            toolbar: root.querySelector('.js-pos-toolbar'),
            mobilePanels: root.querySelectorAll('.js-pos-mobile-panel'),
            mobileInputMode: root.querySelector('.js-pos-mobile-input-mode'),
            mobileKeyboardModeButtons: root.querySelectorAll('.js-pos-mobile-kb-mode-btn'),
            mobileExitView: root.querySelector('.js-pos-mobile-exit-view'),
            paymentBox: document.querySelector('.js-pos-payment-box'),
            cashPill: root.querySelector('.js-pos-cash-pill'),
            cashPillText: root.querySelector('.js-pos-cash-pill-text'),
            draftPill: root.querySelector('.js-pos-draft-pill'),
            draftPillText: root.querySelector('.js-pos-draft-pill-text'),
            devicePill: root.querySelector('.js-pos-device-pill'),
            devicePillText: root.querySelector('.js-pos-device-pill-text'),
            ratesLed: root.querySelector('.js-pos-rates-led'),
            ratesLedTrack: root.querySelector('.js-pos-rates-led-track'),
            ratesAlertButton: root.querySelector('.js-pos-rates-alert'),
            ratesAlertBadge: root.querySelector('.js-pos-rates-alert-badge'),
            openCash: root.querySelector('.js-pos-open-cash'),
            closeCash: root.querySelector('.js-pos-close-cash'),
            reprintLast: root.querySelector('.js-pos-reprint-last'),
            openLinkScanner: root.querySelector('.js-pos-open-link-scanner'),
            fullscreen: root.querySelector('.js-pos-toggle-fullscreen'),
            openHelp: root.querySelector('.js-pos-open-help'),
            codeInput: root.querySelector('.js-pos-code-input'),
            addCode: root.querySelector('.js-pos-add-code'),
            openScanner: root.querySelector('.js-pos-open-scanner'),
            mobileFiltersToggle: root.querySelector('.js-pos-mobile-filters-toggle'),
            mobileFiltersPanel: root.querySelector('.js-pos-mobile-filters-panel'),
            inputModes: root.querySelectorAll('.js-pos-input-mode'),
            search: root.querySelector('.js-pos-product-search'),
            category: root.querySelector('.js-pos-category-filter'),
            viewModes: root.querySelectorAll('.js-pos-view-mode'),
            productsWrap: root.querySelector('.js-pos-products-wrap'),
            customerSelect: root.querySelector('.js-pos-customer-select'),
            customerQuery: root.querySelector('.js-pos-customer-query'),
            customerSuggestions: root.querySelector('.js-pos-customer-suggestions'),
            customerSelected: root.querySelector('.js-pos-customer-selected'),
            customerClear: root.querySelector('.js-pos-customer-clear'),
            openCustomerList: root.querySelector('.js-pos-open-customer-list'),
            docType: root.querySelector('.js-pos-document-type'),
            currency: root.querySelector('.js-pos-currency'),
            rate: root.querySelector('.js-pos-rate'),
            branch: root.querySelector('.js-pos-branch'),
            lines: root.querySelector('.js-pos-lines'),
            linesCount: root.querySelector('.js-pos-lines-count'),
            subtotal: root.querySelector('.js-pos-subtotal'),
            iva: root.querySelector('.js-pos-iva'),
            igtf: root.querySelector('.js-pos-igtf'),
            totalCurrency: root.querySelector('.js-pos-total-currency'),
            total: root.querySelector('.js-pos-total'),
            totalVes: root.querySelector('.js-pos-total-ves'),
            totalUsd: root.querySelector('.js-pos-total-usd'),
            totalUsdRate: root.querySelector('.js-pos-total-usd-rate'),
            paymentMethod: document.querySelector('.js-pos-payment-method'),
            paymentAmount: document.querySelector('.js-pos-payment-amount'),
            paymentRef: document.querySelector('.js-pos-payment-ref'),
            paymentAdd: document.querySelector('.js-pos-payment-add'),
            paymentList: document.querySelector('.js-pos-payment-list'),
            paymentBalance: document.querySelector('.js-pos-payment-balance'),
            paymentEquivalent: document.querySelector('.js-pos-payment-equivalence'),
            paymentSummaryTotal: document.querySelector('.js-pos-payment-summary-total'),
            paymentSummaryTotalLabel: document.querySelector('.js-pos-payment-summary-total-label'),
            paymentSummaryPaid: document.querySelector('.js-pos-payment-summary-paid'),
            paymentSummaryPending: document.querySelector('.js-pos-payment-summary-pending'),
            paymentSummaryPendingLabel: document.querySelector('.js-pos-payment-summary-pending-label'),
            paymentSummaryChangeDue: document.querySelector('.js-pos-payment-summary-change-due'),
            paymentSummaryChangeAssigned: document.querySelector('.js-pos-payment-summary-change-assigned'),
            paymentSummaryChangePending: document.querySelector('.js-pos-payment-summary-change-pending'),
            paymentKicker: document.querySelector('.js-pos-payment-kicker'),
            paymentTitle: document.querySelector('.js-pos-payment-title'),
            paymentModeRow: document.querySelector('.js-pos-payment-mode-row'),
            paymentMode: document.querySelector('.js-pos-payment-mode'),
            paymentModeHint: document.querySelector('.js-pos-payment-mode-hint'),
            paymentBoxTitle: document.querySelector('.js-pos-payment-box-title'),
            paymentConfirmLabel: document.querySelector('.js-pos-payment-confirm-label'),
            creditContext: document.querySelector('.js-pos-credit-context'),
            creditContextTitle: document.querySelector('.js-pos-credit-context-title'),
            creditCustomer: document.querySelector('.js-pos-credit-customer'),
            creditDocument: document.querySelector('.js-pos-credit-document'),
            creditTotalUsd: document.querySelector('.js-pos-credit-total-usd'),
            creditAbonadoUsd: document.querySelector('.js-pos-credit-abonado-usd'),
            creditSaldoUsd: document.querySelector('.js-pos-credit-saldo-usd'),
            creditSaldoVes: document.querySelector('.js-pos-credit-saldo-ves'),
            changeBox: document.querySelector('.js-pos-change-box'),
            changeMethod: document.querySelector('.js-pos-change-method'),
            changeAmount: document.querySelector('.js-pos-change-amount'),
            changeRef: document.querySelector('.js-pos-change-ref'),
            changeAdd: document.querySelector('.js-pos-change-add'),
            changeList: document.querySelector('.js-pos-change-list'),
            changeBalance: document.querySelector('.js-pos-change-balance'),
            clear: root.querySelector('.js-pos-clear'),
            openDrafts: root.querySelector('.js-pos-open-drafts'),
            saveDraft: root.querySelector('.js-pos-save-draft'),
            finalize: root.querySelector('.js-pos-finalize'),
            paymentConfirm: document.querySelector('.js-pos-payment-confirm'),
            virtualKeyboard: root.querySelector('.js-pos-virtual-keyboard'),
            virtualKeyboardBody: root.querySelector('.js-pos-virtual-keyboard-body'),
            virtualKeyboardHide: root.querySelector('.js-pos-vk-hide'),
            processingOverlay: root.querySelector('.js-pos-processing-overlay'),
            processingLabel: root.querySelector('.js-pos-processing-label'),
        };

        const keyboardModeModalEl = document.getElementById('posKeyboardModeModal');
        const paymentModalEl = document.getElementById('posPaymentModal');
        const paymentModal = paymentModalEl ? new bootstrap.Modal(paymentModalEl) : null;
        const customerModalEl = document.getElementById('posCustomerModal');
        const customerModal = customerModalEl ? new bootstrap.Modal(customerModalEl) : null;
        const customerListModalEl = document.getElementById('posCustomerListModal');
        const customerListModal = customerListModalEl ? new bootstrap.Modal(customerListModalEl) : null;
        const customerForm = {
            form: customerModalEl?.querySelector('.js-pos-customer-form'),
            rif: customerModalEl?.querySelector('.js-pos-customer-rif'),
            name: customerModalEl?.querySelector('.js-pos-customer-name'),
            email: customerModalEl?.querySelector('.js-pos-customer-email'),
            phone: customerModalEl?.querySelector('.js-pos-customer-phone'),
            address: customerModalEl?.querySelector('.js-pos-customer-address'),
            submit: customerModalEl?.querySelector('.js-pos-customer-submit'),
            errors: {
                rif: customerModalEl?.querySelector('.js-pos-customer-error-rif'),
                razon_social: customerModalEl?.querySelector('.js-pos-customer-error-razon_social'),
                email: customerModalEl?.querySelector('.js-pos-customer-error-email'),
                telefono: customerModalEl?.querySelector('.js-pos-customer-error-telefono'),
                direccion_fiscal: customerModalEl?.querySelector('.js-pos-customer-error-direccion_fiscal'),
            },
        };
        const customerListUi = {
            search: customerListModalEl?.querySelector('.js-pos-customer-list-search'),
            list: customerListModalEl?.querySelector('.js-pos-customer-list'),
        };

        const cashOpenModalEl = document.getElementById('posCashOpenModal');
        const cashOpenModal = cashOpenModalEl ? new bootstrap.Modal(cashOpenModalEl) : null;
        const cashOpenForm = {
            form: cashOpenModalEl?.querySelector('.js-pos-cash-open-form'),
            rows: cashOpenModalEl?.querySelector('.js-pos-cash-open-rows'),
            note: cashOpenModalEl?.querySelector('.js-pos-cash-open-note'),
        };
        const cashCloseModalEl = document.getElementById('posCashCloseModal');
        const cashCloseModal = cashCloseModalEl ? new bootstrap.Modal(cashCloseModalEl) : null;
        const cashCloseUi = {
            form: cashCloseModalEl?.querySelector('.js-pos-cash-close-form'),
            refresh: cashCloseModalEl?.querySelector('.js-pos-cash-close-refresh'),
            overview: cashCloseModalEl?.querySelector('.js-pos-cash-close-overview'),
            methods: cashCloseModalEl?.querySelector('.js-pos-cash-close-methods'),
            arqueo: cashCloseModalEl?.querySelector('.js-pos-cash-close-arqueo'),
            declarations: cashCloseModalEl?.querySelector('.js-pos-cash-close-declarations'),
            sales: cashCloseModalEl?.querySelector('.js-pos-cash-close-sales'),
            printToggle: cashCloseModalEl?.querySelector('.js-pos-cash-close-print-toggle'),
            reportMode: cashCloseModalEl?.querySelector('.js-pos-cash-close-report-mode'),
            note: cashCloseModalEl?.querySelector('.js-pos-cash-close-note'),
            totalTheoretical: cashCloseModalEl?.querySelector('.js-pos-cash-close-theoretical'),
            totalDeclared: cashCloseModalEl?.querySelector('.js-pos-cash-close-declared'),
            totalDifference: cashCloseModalEl?.querySelector('.js-pos-cash-close-difference'),
            submit: cashCloseModalEl?.querySelector('.js-pos-cash-close-submit'),
            tabClose: cashCloseModalEl?.querySelector('[data-pos-cash-close-tab="close"]'),
        };
        const cashCloseSaleViewModalEl = document.getElementById('posCashCloseSaleViewModal');
        const cashCloseSaleViewModal = cashCloseSaleViewModalEl ? new bootstrap.Modal(cashCloseSaleViewModalEl) : null;
        const cashCloseSaleViewUi = {
            title: cashCloseSaleViewModalEl?.querySelector('.js-pos-cash-sale-view-title'),
            condition: cashCloseSaleViewModalEl?.querySelector('.js-pos-cash-sale-view-condition'),
            customer: cashCloseSaleViewModalEl?.querySelector('.js-pos-cash-sale-view-customer'),
            date: cashCloseSaleViewModalEl?.querySelector('.js-pos-cash-sale-view-date'),
            total: cashCloseSaleViewModalEl?.querySelector('.js-pos-cash-sale-view-total'),
            items: cashCloseSaleViewModalEl?.querySelector('.js-pos-cash-sale-view-items'),
            helper: cashCloseSaleViewModalEl?.querySelector('.js-pos-cash-sale-view-helper'),
        };

        const linkScannerModalEl = document.getElementById('posLinkScannerModal');
        const linkScannerModal = linkScannerModalEl ? new bootstrap.Modal(linkScannerModalEl) : null;
        const linkScannerUi = {
            equipoLabel: linkScannerModalEl?.querySelector('.js-pos-link-equipo-label'),
            autoOff: linkScannerModalEl?.querySelector('.js-pos-link-auto-off'),
            generate: linkScannerModalEl?.querySelector('.js-pos-link-generate'),
            copy: linkScannerModalEl?.querySelector('.js-pos-link-copy'),
            closeSession: linkScannerModalEl?.querySelector('.js-pos-link-close-session'),
            code: linkScannerModalEl?.querySelector('.js-pos-link-code'),
            qr: linkScannerModalEl?.querySelector('.js-pos-link-qr'),
            url: linkScannerModalEl?.querySelector('.js-pos-link-url'),
            session: linkScannerModalEl?.querySelector('.js-pos-link-session'),
            status: linkScannerModalEl?.querySelector('.js-pos-link-status'),
        };

        const draftModalEl = document.getElementById('posDraftModal');
        const draftModal = draftModalEl ? new bootstrap.Modal(draftModalEl) : null;
        const draftUi = {
            search: draftModalEl?.querySelector('.js-pos-draft-search'),
            refresh: draftModalEl?.querySelector('.js-pos-draft-refresh'),
            tabs: draftModalEl?.querySelectorAll('.js-pos-draft-tab') || [],
            panels: draftModalEl?.querySelectorAll('.js-pos-draft-panel') || [],
            list: draftModalEl?.querySelector('.js-pos-draft-list'),
            webList: draftModalEl?.querySelector('.js-pos-web-cart-list'),
            creditList: draftModalEl?.querySelector('.js-pos-credit-list'),
        };

        const draftDeleteModalEl = document.getElementById('posDraftDeleteAuthModal');
        const draftDeleteModal = draftDeleteModalEl ? new bootstrap.Modal(draftDeleteModalEl) : null;
        const draftDeleteForm = {
            form: draftDeleteModalEl?.querySelector('.js-pos-draft-delete-auth-form'),
            saleId: draftDeleteModalEl?.querySelector('.js-pos-draft-delete-id'),
            targetType: draftDeleteModalEl?.querySelector('.js-pos-draft-delete-target-type'),
            title: draftDeleteModalEl?.querySelector('.js-pos-delete-auth-title'),
            note: draftDeleteModalEl?.querySelector('.js-pos-delete-auth-note'),
            passwordLabel: draftDeleteModalEl?.querySelector('.js-pos-delete-auth-password-label'),
            passwordGroup: draftDeleteModalEl?.querySelector('.js-pos-delete-auth-password-group'),
            password: draftDeleteModalEl?.querySelector('.js-pos-draft-delete-admin-password'),
            submit: draftDeleteModalEl?.querySelector('.js-pos-draft-delete-submit'),
            scan: draftDeleteModalEl?.querySelector('.js-pos-draft-delete-scan'),
        };
        const draftTransferModalEl = document.getElementById('posDraftTransferModal');
        const draftTransferModal = draftTransferModalEl ? new bootstrap.Modal(draftTransferModalEl) : null;
        const draftTransferForm = {
            form: draftTransferModalEl?.querySelector('.js-pos-draft-transfer-form'),
            draftId: draftTransferModalEl?.querySelector('.js-pos-draft-transfer-id'),
            target: draftTransferModalEl?.querySelector('.js-pos-draft-transfer-target'),
            passwordLabel: draftTransferModalEl?.querySelector('.js-pos-draft-transfer-password-label'),
            passwordGroup: draftTransferModalEl?.querySelector('.js-pos-draft-transfer-password-group'),
            password: draftTransferModalEl?.querySelector('.js-pos-draft-transfer-admin-password'),
            note: draftTransferModalEl?.querySelector('.js-pos-draft-transfer-note'),
            submit: draftTransferModalEl?.querySelector('.js-pos-draft-transfer-submit'),
        };

        const exitAuthModalEl = document.getElementById('posExitAuthModal');
        const exitAuthModal = exitAuthModalEl ? new bootstrap.Modal(exitAuthModalEl) : null;
        const exitAuthForm = {
            form: exitAuthModalEl?.querySelector('.js-pos-exit-auth-form'),
            password: exitAuthModalEl?.querySelector('.js-pos-exit-admin-password'),
            submit: exitAuthModalEl?.querySelector('.js-pos-exit-auth-submit'),
            scan: exitAuthModalEl?.querySelector('.js-pos-exit-auth-scan'),
        };

        const previewModalEl = document.getElementById('posProductPreviewModal');
        const previewModal = previewModalEl ? new bootstrap.Modal(previewModalEl) : null;
        const previewUi = {
            title: previewModalEl?.querySelector('.js-pos-preview-title'),
            image: previewModalEl?.querySelector('.js-pos-preview-image'),
            description: previewModalEl?.querySelector('.js-pos-preview-desc'),
        };

        const calculatorModalEl = document.getElementById('posCalculatorModal');
        const calculatorModal = calculatorModalEl ? new bootstrap.Modal(calculatorModalEl) : null;
        const calculatorUi = {
            a: calculatorModalEl?.querySelector('.js-pos-calc-a'),
            b: calculatorModalEl?.querySelector('.js-pos-calc-b'),
            op: calculatorModalEl?.querySelector('.js-pos-calc-op'),
            result: calculatorModalEl?.querySelector('.js-pos-calc-result'),
            clear: calculatorModalEl?.querySelector('.js-pos-calc-clear'),
            eq: calculatorModalEl?.querySelector('.js-pos-calc-eq'),
        };
        const helpModalEl = document.getElementById('posHelpModal');
        const helpModal = helpModalEl ? new bootstrap.Modal(helpModalEl) : null;
        const quickRatesModalEl = document.getElementById('quickRatesModal');

        const scannerModalEl = document.getElementById('posScannerModal');
        const scannerModal = scannerModalEl ? new bootstrap.Modal(scannerModalEl) : null;
        const scanner = {
            video: scannerModalEl?.querySelector('.js-pos-scanner-video'),
            wrap: scannerModalEl?.querySelector('.product-scanner-video-wrap'),
            camera: scannerModalEl?.querySelector('.js-pos-scanner-camera'),
            start: scannerModalEl?.querySelector('.js-pos-scanner-start'),
            stop: scannerModalEl?.querySelector('.js-pos-scanner-stop'),
            file: scannerModalEl?.querySelector('.js-pos-scanner-file'),
            status: scannerModalEl?.querySelector('.js-pos-scanner-status'),
            statusMobile: scannerModalEl?.querySelector('.js-pos-scanner-status-mobile'),
            cartList: scannerModalEl?.querySelector('.js-pos-scanner-cart-list'),
            cartCount: scannerModalEl?.querySelector('.js-pos-scanner-cart-count'),
            detector: null,
            stream: null,
            timer: null,
            active: false,
            lastCode: '',
            lastReadAt: 0,
        };

        const state = {
            loading: false,
            syncingReservations: false,
            reservationsSyncPending: false,
            inputMode: 'manual',
            viewMode: 'grid-lg',
            mobilePanel: 'products',
            mobileFiltersOpen: false,
            mobileKeyboard: {
                mode: 'app',
                visible: false,
                layout: 'text',
                shift: false,
                activeField: null,
                pointerActivated: false,
            },
            search: '',
            category: '',
            customerSearch: '',
            customerId: null,
            activeDraftId: null,
            loadingDraftId: null,
            pendingDraftDeleteId: null,
            pendingDraftTransferId: null,
            reservationToken: null,
            deviceToken: null,
            exitAuthorizing: false,
            scannerTarget: 'product',
            stockPollingTimer: null,
            reservationsSyncTimer: null,
            disableReservationSync: false,
            exitSyncSent: false,
            exitFlowInProgress: false,
            exitBypassNavigationGuard: false,
            backGuardArmed: false,
            authLost: false,
            authRetry: {
                backgroundUnauthorizedCount: 0,
                backgroundUnauthorizedAt: 0,
                notifiedAt: 0,
                recoveryAttempt: 0,
                recoveryTimer: null,
                recoveryInFlight: false,
                recoveryMessage: '',
                recoverySource: '',
            },
            drafts: [],
            webCarts: [],
            credits: [],
            cart: new Map(),
            payments: [],
            changes: [],
            paymentUid: 0,
            paymentModalFocus: 'amount',
            paymentMode: 'contado',
            paymentContext: 'sale',
            draftModalTab: 'drafts',
            activeWebCartId: null,
            activeWebCartBranchId: null,
            activeCreditId: null,
            activeCredit: null,
            loadingWebCartId: null,
            loadingCreditId: null,
            syncingWebCart: false,
            webCartSyncPending: false,
            webCartSyncTimer: null,
            cash: null,
            remoteLink: {
                sessionId: null,
                pairUrl: '',
                loading: false,
                statusPolling: false,
                statusTimer: null,
                autoCloseOnConnect: false,
                authBlocked: false,
                lastState: '',
            },
            lastPrintedSale: null,
            saleMeta: {
                documento_numero: null,
                fecha_input: null,
            },
            options: {
                tipos_documento: [],
                clientes: [],
                sucursales: [],
                impuestos: [],
                productos: [],
                metodos_pago: [],
                categorias_producto: [],
                equipos_pos: [],
                unidades_producto: [],
                tasas: [],
                monedas: [],
                default_sucursal_id: null,
                draft_locks_enabled: true,
                credit_accounts_enabled: false,
                equipo: null,
                secure_exit: {
                    combo: 'Ctrl + Shift + X',
                    admin_direct: false,
                    requires_admin_password: true,
                },
            },
            maps: {
                taxById: new Map(),
                productById: new Map(),
                productByCode: new Map(),
                ambiguousProductCodes: new Set(),
                paymentMethodById: new Map(),
                rateById: new Map(),
                rateToVes: new Map([['VES', 1]]),
                unitByCode: new Map(),
            },
            totals: {
                subtotal: 0,
                iva: 0,
                igtf: 0,
                total: 0,
                totalVes: 0,
                totalUsd: null,
                paid: 0,
                pending: 0,
                change_due: 0,
                change_assigned: 0,
                change_pending: 0,
                change_over_assigned: 0,
            },
            rateAlerts: {
                staleTotal: 0,
                changedTotal: 0,
                latestSnapshot: {},
                baselineLoaded: false,
                pollTimer: null,
                lastNotifySignature: '',
            },
            isAdminPos,
            pendingWebCartDeleteId: null,
            pendingWebCartDeleteBranchId: null,
            confirmDialogOpen: false,
        };

        const alerts = () => window.BISAlerts || null;
        const notify = (type, message) => {
            if (!message) return;
            const api = alerts();
            if (api?.toast) api.toast(type, message);
        };
        const authDebug = (scope, detail = {}) => {
            try {
                // Debug temporal para rastrear 401 intermitentes en POS/lector remoto.
                console.debug('[BIS AUTH DEBUG][ventas-panel]', {
                    scope,
                    at: new Date().toISOString(),
                    href: window.location.href,
                    visibility: document.visibilityState,
                    ...detail,
                });
            } catch {
                // Ignore console issues.
            }
        };

        const confirmAction = async (title, text, confirmButtonText = 'Si, continuar') => {
            const api = alerts();
            if (!api?.confirm) return false;
            if (document.activeElement instanceof HTMLElement) {
                document.activeElement.blur();
            }
            const paymentWasOpen = paymentModalEl instanceof HTMLElement
                && paymentModalEl.classList.contains('show');
            if (paymentWasOpen && paymentModalEl instanceof HTMLElement) {
                paymentModalEl.setAttribute('inert', '');
                paymentModalEl.dataset.confirmLocked = '1';
            }
            state.confirmDialogOpen = true;
            try {
                const result = await api.confirm({
                    icon: 'question',
                    title,
                    text,
                    showCancelButton: true,
                    confirmButtonText,
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#111827',
                    cancelButtonColor: '#6b7280',
                    focusConfirm: true,
                    returnFocus: false,
                    stopKeydownPropagation: true,
                    keydownListenerCapture: true,
                    didOpen: (popup) => {
                        const confirmBtn = popup instanceof HTMLElement
                            ? popup.querySelector('.swal2-confirm')
                            : null;
                        if (confirmBtn instanceof HTMLButtonElement) {
                            confirmBtn.focus({ preventScroll: true });
                        }
                    },
                });
                return Boolean(result?.isConfirmed);
            } finally {
                state.confirmDialogOpen = false;
                if (paymentWasOpen && paymentModalEl instanceof HTMLElement) {
                    paymentModalEl.removeAttribute('inert');
                    delete paymentModalEl.dataset.confirmLocked;
                }
            }
        };

        const isConfirmDialogOpen = () => {
            if (state.confirmDialogOpen) return true;
            const container = document.querySelector('.swal2-container.swal2-shown');
            return container instanceof HTMLElement;
        };

        const blockBackgroundEventWhenConfirmOpen = (event) => {
            if (!isConfirmDialogOpen()) return;
            const target = event.target instanceof Element ? event.target : null;
            if (target?.closest('.swal2-container')) return;
            event.preventDefault();
            event.stopPropagation();
            if (typeof event.stopImmediatePropagation === 'function') {
                event.stopImmediatePropagation();
            }
        };

        const e = (value) => String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/\"/g, '&quot;')
            .replace(/'/g, '&#039;');
        const trimText = (value) => String(value ?? '').trim();
        const normalizeProductCode = (value) => trimText(value).replace(/\s+/g, '').toUpperCase();

        const toNumber = (value, fallback = 0) => {
            const parsed = Number.parseFloat(String(value ?? '').replace(',', '.'));
            return Number.isFinite(parsed) ? parsed : fallback;
        };

        const formatDecimal = (value, decimals = 2, locale = false) => {
            const safe = Number.isFinite(Number(value)) ? Number(value) : 0;
            if (!locale) return safe.toFixed(decimals);
            return safe.toLocaleString('es-VE', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
        };

        const normalizeCurrency = (value) => {
            const raw = String(value || '').trim().toUpperCase();
            return raw === '' || raw === 'VEF' ? 'VES' : raw;
        };

        const currencySymbolMap = Object.freeze({
            VES: 'Bs',
            USD: '$',
            EUR: '\u20AC',
            GBP: '\u00A3',
            JPY: '\u00A5',
            CNY: '\u00A5',
            BRL: 'R$',
            COP: 'COP$',
            USDT: 'USDT',
        });

        const getCurrencySymbol = (currency) => {
            const code = normalizeCurrency(currency);
            const mapped = currencySymbolMap[code];
            return mapped && String(mapped).trim() !== '' ? String(mapped) : code;
        };

        const buildSaleUrl = (template, saleId) => {
            const id = Number(saleId || 0);
            if (!template || id <= 0) return '';
            return String(template).replace('__id__', String(id));
        };
        const appendBranchQuery = (url, branchIdOverride = null) => {
            const raw = String(url || '').trim();
            if (raw === '') return '';
            const branchId = Number(branchIdOverride || ui.branch?.value || 0);
            if (branchId <= 0) return raw;
            const requestUrl = new URL(raw, window.location.href);
            requestUrl.searchParams.set('sucursal_id', String(branchId));
            return requestUrl.toString();
        };
        const buildCartLineKey = (lineType, itemId) => {
            const safeType = String(lineType || 'producto') === 'servicio' ? 'servicio' : 'producto';
            return `${safeType}:${Number(itemId || 0)}`;
        };
        const getRateAlertStorageKey = () => {
            const equipoId = Number(state.options?.equipo?.id || 0);
            const userScope = equipoId > 0 ? String(equipoId) : 'global';
            return `bis.pos.rates.seen.${userScope}`;
        };
        const readRateAlertSeenSnapshot = () => {
            try {
                const raw = window.localStorage.getItem(getRateAlertStorageKey());
                if (!raw) return {};
                const parsed = JSON.parse(raw);
                if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) return {};
                return parsed;
            } catch {
                return {};
            }
        };
        const writeRateAlertSeenSnapshot = (snapshot) => {
            try {
                window.localStorage.setItem(getRateAlertStorageKey(), JSON.stringify(snapshot || {}));
            } catch {
                // Ignore storage failures.
            }
        };
        const buildRateAlertKey = (row) => {
            const pairKey = String(row?.pair_key || '').trim().toUpperCase();
            if (pairKey) return pairKey;
            const origin = normalizeCurrency(row?.moneda_origen);
            const target = normalizeCurrency(row?.moneda_destino);
            if (!origin || !target || origin === target) return '';
            return `${origin}_${target}`;
        };
        const buildRateAlertSignature = (row) => {
            const value = String(row?.valor || '').trim();
            const updated = String(row?.actualizada_en || row?.fecha || '').trim();
            return `${value}|${updated}`;
        };
        const markRatesAlertsAsSeen = () => {
            writeRateAlertSeenSnapshot(state.rateAlerts.latestSnapshot || {});
            state.rateAlerts.changedTotal = 0;
            state.rateAlerts.staleTotal = 0;
            state.rateAlerts.baselineLoaded = true;
            state.rateAlerts.lastNotifySignature = '';
            renderRatesAlertBadge();
        };
        const renderRatesAlertBadge = () => {
            if (!(ui.ratesAlertButton instanceof HTMLElement)) return;
            const staleTotal = Number(state.rateAlerts.staleTotal || 0);
            const changedTotal = Number(state.rateAlerts.changedTotal || 0);
            const totalAlerts = staleTotal + changedTotal;
            if (ui.ratesAlertBadge instanceof HTMLElement) {
                if (totalAlerts > 0) {
                    ui.ratesAlertBadge.hidden = false;
                    ui.ratesAlertBadge.textContent = totalAlerts > 99 ? '99+' : String(totalAlerts);
                } else {
                    ui.ratesAlertBadge.hidden = true;
                    ui.ratesAlertBadge.textContent = '0';
                }
            }
            ui.ratesAlertButton.classList.toggle('has-alert', totalAlerts > 0);
            const titleBase = 'Alertas de tasas (Alt+T)';
            const details = [];
            if (staleTotal > 0) details.push(`${staleTotal} vencida(s)`);
            if (changedTotal > 0) details.push(`${changedTotal} cambio(s) nuevos`);
            const title = details.length ? `${titleBase}: ${details.join(', ')}` : titleBase;
            ui.ratesAlertButton.setAttribute('title', title);
            ui.ratesAlertButton.setAttribute('aria-label', title);
        };
        const applyRateAlertRows = (rows = []) => {
            const snapshot = {};
            const staleSnapshot = {};
            rows.forEach((row) => {
                const key = buildRateAlertKey(row);
                if (!key) return;
                const signature = buildRateAlertSignature(row);
                snapshot[key] = signature;
                if (Boolean(row?.esta_vencida)) {
                    staleSnapshot[key] = signature;
                }
            });

            const seenSnapshot = readRateAlertSeenSnapshot();
            const hasSeenSnapshot = Object.keys(seenSnapshot).length > 0;
            let changedTotal = 0;
            let staleTotal = 0;
            if (hasSeenSnapshot) {
                Object.keys(snapshot).forEach((key) => {
                    if (String(seenSnapshot[key] || '') !== String(snapshot[key] || '')) {
                        changedTotal += 1;
                    }
                });
                Object.keys(staleSnapshot).forEach((key) => {
                    if (String(seenSnapshot[key] || '') !== String(staleSnapshot[key] || '')) {
                        staleTotal += 1;
                    }
                });
            } else {
                staleTotal = Object.keys(staleSnapshot).length;
                writeRateAlertSeenSnapshot(snapshot);
            }

            state.rateAlerts.latestSnapshot = snapshot;
            state.rateAlerts.staleTotal = staleTotal;
            state.rateAlerts.changedTotal = changedTotal;
            state.rateAlerts.baselineLoaded = true;
            renderRatesAlertBadge();

            const notifySignature = `${staleTotal}|${changedTotal}|${Object.keys(snapshot).length}`;
            if (changedTotal > 0 && notifySignature !== state.rateAlerts.lastNotifySignature) {
                state.rateAlerts.lastNotifySignature = notifySignature;
                notify('warning', `Se detectaron ${changedTotal} cambios nuevos en tasas. Revisa el boton de alertas.`);
            }
        };
        const applyRateAlertsFromOptions = () => {
            const rates = Array.isArray(state.options?.tasas) ? state.options.tasas : [];
            applyRateAlertRows(rates);
        };
        const refreshRateAlertsFromServer = async () => {
            if (!urls.ratesQuick) return;
            try {
                const response = await fetch(urls.ratesQuick, {
                    headers: buildJsonHeaders(false, false),
                });
                if (!response.ok) return;
                const payload = await response.json().catch(() => ({}));
                if (payload?.ok === false) return;
                const rows = Array.isArray(payload?.rows) ? payload.rows : [];
                applyRateAlertRows(rows);
            } catch {
                // Ignore background polling errors.
            }
        };
        const startRateAlertPolling = () => {
            if (state.rateAlerts.pollTimer) {
                window.clearInterval(state.rateAlerts.pollTimer);
                state.rateAlerts.pollTimer = null;
            }
            if (!urls.ratesQuick) return;
            state.rateAlerts.pollTimer = window.setInterval(() => {
                refreshRateAlertsFromServer();
            }, 120000);
        };
        const stopRateAlertPolling = () => {
            if (!state.rateAlerts.pollTimer) return;
            window.clearInterval(state.rateAlerts.pollTimer);
            state.rateAlerts.pollTimer = null;
        };

        const buildDraftUnlockUrl = (saleId) => buildSaleUrl(urls.unlockTemplate, saleId);

        const reservationStorageKey = 'bis_pos_reservation_token_v1';
        const deviceStorageKey = 'bis_pos_device_token_v1';
        const draftStorageKey = 'bis_pos_ticket_backup_v1';
        const mobileKeyboardModeStorageKey = 'bis_pos_mobile_keyboard_mode_v1';
        const generateDeviceToken = () => {
            try {
                if (window.crypto?.randomUUID) {
                    return `dev${String(window.crypto.randomUUID()).replace(/[^A-Za-z0-9._:-]/g, '').slice(0, 124)}`;
                }
            } catch {
                // Ignore.
            }
            const base = `dev-${Date.now()}-${Math.random().toString(36).slice(2)}-${Math.random().toString(36).slice(2)}`;
            return base.replace(/[^A-Za-z0-9._:-]/g, '').slice(0, 128);
        };
        const generateReservationToken = () => {
            try {
                if (window.crypto?.randomUUID) {
                    return String(window.crypto.randomUUID()).replace(/[^A-Za-z0-9._:-]/g, '').slice(0, 64);
                }
            } catch {
                // Ignore.
            }
            const base = `${Date.now()}-${Math.random().toString(36).slice(2)}-${Math.random().toString(36).slice(2)}`;
            return base.replace(/[^A-Za-z0-9._:-]/g, '').slice(0, 64);
        };

        const ensureReservationToken = () => {
            if (state.reservationToken && String(state.reservationToken).trim() !== '') {
                return String(state.reservationToken);
            }

            let token = '';
            try {
                token = String(window.localStorage.getItem(reservationStorageKey) || '').trim();
            } catch {
                token = '';
            }
            if (!/^[A-Za-z0-9._:-]{16,64}$/.test(token)) {
                token = generateReservationToken();
                try {
                    window.localStorage.setItem(reservationStorageKey, token);
                } catch {
                    // Ignore.
                }
            }
            state.reservationToken = token;
            return token;
        };

        const ensureDeviceToken = () => {
            if (state.deviceToken && String(state.deviceToken).trim() !== '') {
                return String(state.deviceToken);
            }

            const fromHtml = String(root.dataset.equipoToken || '').trim();
            if (fromHtml !== '') {
                state.deviceToken = fromHtml;
                try {
                    window.localStorage.setItem(deviceStorageKey, fromHtml);
                } catch {
                    // Ignore.
                }
                return fromHtml;
            }

            let token = '';
            try {
                token = String(window.localStorage.getItem(deviceStorageKey) || '').trim();
            } catch {
                token = '';
            }
            if (!/^[A-Za-z0-9._:-]{24,128}$/.test(token)) {
                token = generateDeviceToken();
                try {
                    window.localStorage.setItem(deviceStorageKey, token);
                } catch {
                    // Ignore.
                }
            }
            state.deviceToken = token;
            return token;
        };

        const setReservationToken = (rawToken) => {
            const token = String(rawToken || '').trim();
            if (!/^[A-Za-z0-9._:-]{16,64}$/.test(token)) return null;
            state.reservationToken = token;
            try {
                window.localStorage.setItem(reservationStorageKey, token);
            } catch {
                // Ignore.
            }
            return token;
        };

        const rotateReservationToken = () => {
            const next = generateReservationToken();
            const applied = setReservationToken(next);
            if (applied !== null && applied !== '') {
                return applied;
            }
            return ensureReservationToken();
        };

        const buildJsonHeaders = (includeCsrf = false, includeContentType = true) => {
            const headers = {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            };
            if (includeContentType) {
                headers['Content-Type'] = 'application/json';
            }
            const token = ensureReservationToken();
            if (token !== '') {
                headers['X-POS-RESERVA'] = token;
            }
            const deviceToken = ensureDeviceToken();
            if (deviceToken !== '') {
                headers['X-POS-EQUIPO'] = deviceToken;
            }
            if (includeCsrf) {
                headers['X-CSRF-TOKEN'] = csrfToken;
            }
            return headers;
        };

        const getCurrentCurrency = () => 'VES';
        const isSaleUsdRate = (row) => {
            const origin = normalizeCurrency(row?.moneda_origen);
            const target = normalizeCurrency(row?.moneda_destino);
            return (origin === 'USD' && target === 'VES') || (origin === 'VES' && target === 'USD');
        };
        const getSaleRateRows = () => Array.isArray(state.options?.tasas)
            ? state.options.tasas.filter((row) => isSaleUsdRate(row))
            : [];
        const getDefaultSaleRateId = () => Number(getSaleRateRows()[0]?.id || 0);
        const getCurrentRateId = () => Number(ui.rate?.value || 0) || getDefaultSaleRateId();

        const focusInput = (node) => {
            if (!(node instanceof HTMLElement)) return;
            if (isAppKeyboardModeEnabled() && isVirtualKeyboardField(node)) {
                activateVirtualKeyboardField(node);
                return;
            }
            node.focus({ preventScroll: false });
            if (
                node instanceof HTMLInputElement
                && !node.readOnly
                && !node.disabled
                && node.type !== 'checkbox'
                && node.type !== 'radio'
            ) {
                node.select();
            }
            if (isMobileViewport()) {
                window.setTimeout(() => ensureFieldVisible(node), 180);
            }
        };

        const getViewportHeight = () => Number(window.visualViewport?.height || window.innerHeight || 0);

        const syncPosViewportHeight = () => {
            if (!(document.body instanceof HTMLElement)) return;
            const viewportHeight = Math.round(getViewportHeight());
            if (viewportHeight <= 0) return;
            document.body.style.setProperty('--pos-viewport-height', `${viewportHeight}px`);
        };

        const isKeyboardFocusableField = (node) => {
            if (!(node instanceof HTMLElement)) return false;
            if (node instanceof HTMLTextAreaElement) {
                if (node.disabled) return false;
                return !node.readOnly || node.dataset.posVkManaged === '1';
            }
            if (node instanceof HTMLSelectElement) return !node.disabled;
            if (node instanceof HTMLInputElement) {
                if (node.disabled) return false;
                if (node.readOnly && node.dataset.posVkManaged !== '1') return false;
                return !['hidden', 'checkbox', 'radio', 'button', 'submit', 'reset', 'file', 'color', 'range'].includes(node.type);
            }
            return Boolean(node.isContentEditable);
        };

        const findScrollParent = (node) => {
            let current = node?.parentElement || null;
            while (current && current !== document.body) {
                const style = window.getComputedStyle(current);
                const overflowY = style.overflowY || '';
                if ((overflowY.includes('auto') || overflowY.includes('scroll')) && current.scrollHeight > current.clientHeight + 2) {
                    return current;
                }
                current = current.parentElement;
            }
            return null;
        };

        const ensureFieldVisible = (node, attempt = 0) => {
            if (!isMobileViewport() || !isKeyboardFocusableField(node) || !node.isConnected) return;
            const viewportHeight = getViewportHeight();
            if (viewportHeight <= 0) return;
            const rect = node.getBoundingClientRect();
            const topLimit = 72;
            const keyboardOffset = state.mobileKeyboard?.visible ? getVirtualKeyboardHeight() + 12 : 0;
            const bottomLimit = Math.max(topLimit + 96, viewportHeight - (96 + keyboardOffset));
            let delta = 0;
            if (rect.bottom > bottomLimit) {
                delta = rect.bottom - bottomLimit;
            } else if (rect.top < topLimit) {
                delta = rect.top - topLimit;
            }
            if (Math.abs(delta) > 2) {
                const scrollParent = findScrollParent(node);
                if (scrollParent instanceof HTMLElement) {
                    scrollParent.scrollTop += delta;
                } else {
                    window.scrollBy({ top: delta, left: 0, behavior: 'auto' });
                }
            }
            if (attempt < 3) {
                window.setTimeout(() => ensureFieldVisible(node, attempt + 1), 120);
            }
        };

        const focusCustomerSearch = () => {
            setMobilePanel('side');
            focusInput(ui.customerQuery);
        };

        const focusDocTypeField = () => {
            setMobilePanel('side');
            focusInput(ui.docType);
        };

        const focusBranchField = () => {
            setMobilePanel('side');
            focusInput(ui.branch);
        };

        const roundMoney = (value) => Number(formatDecimal(toNumber(value, 0), 2, false));

        const formatSaleCurrencyPair = (amount) => {
            const value = Number(formatDecimal(Math.max(0, roundMoney(amount)), 2, false));
            if (value <= 0) {
                return 'VES 0,00 | USD 0,00';
            }
            const usdRaw = convertAmount(value, 'VES', 'USD', getCurrentRateId());
            const usdLabel = usdRaw === null ? 'N/D' : formatDecimal(usdRaw, 2, true);
            return `VES ${formatDecimal(value, 2, true)} | USD ${usdLabel}`;
        };

        const setPaymentSummaryValue = (node, amount) => {
            if (!(node instanceof HTMLElement)) return;
            node.textContent = formatSaleCurrencyPair(amount);
        };

        const formatVesDisplay = (amount) => `VES ${formatDecimal(toNumber(amount, 0), 2, true)}`;

        const formatSignedVesDisplay = (amount) => {
            const safe = Number(formatDecimal(toNumber(amount, 0), 2, false));
            const sign = safe > 0 ? '+' : '';
            return `VES ${sign}${formatDecimal(safe, 2, true)}`;
        };

        const formatCurrencyDisplay = (amount, currency = 'VES') => {
            const code = normalizeCurrency(currency);
            return `${code} ${formatDecimal(toNumber(amount, 0), 2, true)}`;
        };
        const resolveCreditVesTolerance = () => {
            const baseToleranceVes = 0.05;
            const usdTolerance = 0.02;
            const usdRateToVes = resolveRateToVes('USD', getCurrentRateId());
            if (usdRateToVes === null || usdRateToVes <= 0) {
                return baseToleranceVes;
            }
            const vesByUsdTolerance = Number(formatDecimal(usdTolerance * usdRateToVes, 2, false));
            return Math.max(baseToleranceVes, vesByUsdTolerance);
        };
        const syncPaymentEquivalentHint = () => {
            if (!(ui.paymentEquivalent instanceof HTMLElement)) return;

            ui.paymentEquivalent.classList.remove('is-warning');

            const methodId = Number(ui.paymentMethod?.value || 0);
            if (methodId <= 0) {
                ui.paymentEquivalent.textContent = 'Selecciona metodo de pago para ver equivalencia.';
                return;
            }

            const method = state.maps.paymentMethodById.get(methodId);
            if (!method) {
                ui.paymentEquivalent.textContent = 'Metodo de pago no disponible.';
                ui.paymentEquivalent.classList.add('is-warning');
                return;
            }

            const saleCurrency = getCurrentCurrency();
            const methodCurrency = normalizeCurrency(method.moneda);
            const pendingVes = Math.max(0, toNumber(state.totals?.pending || 0, 0));
            const pendingInMethodRaw = convertAmount(pendingVes, saleCurrency, methodCurrency, getCurrentRateId());
            if (pendingInMethodRaw === null) {
                ui.paymentEquivalent.textContent = `Sin tasa para convertir ${saleCurrency} a ${methodCurrency}.`;
                ui.paymentEquivalent.classList.add('is-warning');
                return;
            }

            const pendingInMethod = Number(formatDecimal(pendingInMethodRaw, 2, false));
            const parts = [
                `Pendiente en ${methodCurrency}: ${formatDecimal(pendingInMethod, 2, true)}`,
            ];

            const typedAmount = Math.max(0, toNumber(ui.paymentAmount?.value || 0, 0));
            if (typedAmount > 0) {
                const typedInSaleRaw = convertAmount(typedAmount, methodCurrency, saleCurrency, getCurrentRateId());
                if (typedInSaleRaw === null) {
                    parts.push(`Sin tasa para convertir ${methodCurrency} a ${saleCurrency}`);
                    ui.paymentEquivalent.classList.add('is-warning');
                } else {
                    parts.push(`Ingresado = ${formatCurrencyDisplay(typedAmount, methodCurrency)} | Eq. ${formatCurrencyDisplay(typedInSaleRaw, saleCurrency)}`);
                }
            }

            ui.paymentEquivalent.textContent = parts.join(' | ');
        };
        const normalizePaymentMode = (value) => (String(value || '').trim().toLowerCase() === 'credito' ? 'credito' : 'contado');
        const isCreditSaleMode = () => state.paymentContext === 'sale' && state.paymentMode === 'credito';
        const isCreditAbonoContext = () => (
            state.paymentContext === 'credit_abono'
            && Number(state.activeCreditId || 0) > 0
            && state.activeCredit
            && typeof state.activeCredit === 'object'
        );
        const resolveActiveCreditTargetVes = () => {
            if (!isCreditAbonoContext()) return 0;
            const saldoVesDirect = toNumber(state.activeCredit?.saldo_ves_hoy || 0, 0);
            if (saldoVesDirect > 0.009) return saldoVesDirect;
            const saldoUsd = toNumber(state.activeCredit?.saldo_usd || 0, 0);
            if (saldoUsd <= 0) return 0;
            const usdRateToVes = resolveRateToVes('USD', getCurrentRateId());
            if (usdRateToVes !== null && usdRateToVes > 0) {
                return Number(formatDecimal(saldoUsd * usdRateToVes, 2, false));
            }
            return 0;
        };
        const updatePaymentContextUi = () => {
            const creditAbono = isCreditAbonoContext();
            const creditSale = isCreditSaleMode();
            if (ui.paymentKicker instanceof HTMLElement) {
                ui.paymentKicker.textContent = creditAbono ? 'Abono de cuenta a credito' : 'Cobro del ticket';
            }
            if (ui.paymentTitle instanceof HTMLElement) {
                ui.paymentTitle.textContent = creditAbono ? 'Registrar abono' : 'Procesar pago';
            }
            if (ui.paymentSummaryTotalLabel instanceof HTMLElement) {
                ui.paymentSummaryTotalLabel.textContent = creditAbono ? 'Saldo cuenta (hoy)' : 'Total ticket';
            }
            if (ui.paymentSummaryPendingLabel instanceof HTMLElement) {
                ui.paymentSummaryPendingLabel.textContent = creditAbono ? 'Saldo restante' : 'Pendiente';
            }
            if (ui.paymentBoxTitle instanceof HTMLElement) {
                ui.paymentBoxTitle.textContent = creditAbono ? 'Abonos' : 'Pagos';
            }
            if (ui.paymentConfirmLabel instanceof HTMLElement) {
                ui.paymentConfirmLabel.textContent = creditAbono ? 'Registrar abono' : 'Cobrar y emitir';
            }
            if (ui.paymentModeRow instanceof HTMLElement) {
                ui.paymentModeRow.hidden = creditAbono;
            }
            if (ui.paymentMode instanceof HTMLSelectElement && !creditAbono) {
                ui.paymentMode.value = normalizePaymentMode(state.paymentMode);
            }
            if (ui.paymentModeHint instanceof HTMLElement) {
                if (creditAbono) {
                    ui.paymentModeHint.textContent = 'El abono se registra en la cuenta seleccionada a la tasa USD/VES vigente.';
                } else if (creditSale) {
                    ui.paymentModeHint.textContent = 'Modo credito: puedes registrar abono inicial y el saldo quedara pendiente en USD.';
                } else {
                    ui.paymentModeHint.textContent = 'Contado exige pago completo. Credito permite abono inicial y saldo en USD.';
                }
            }
            if (ui.creditContext instanceof HTMLElement) {
                ui.creditContext.hidden = !creditAbono;
            }
            if (creditAbono) {
                const credit = state.activeCredit && typeof state.activeCredit === 'object' ? state.activeCredit : {};
                const customer = String(credit?.cliente_label || credit?.cliente_nombre || 'Cliente no disponible').trim();
                if (ui.creditContextTitle instanceof HTMLElement) ui.creditContextTitle.textContent = 'Cuenta a credito seleccionada';
                if (ui.creditCustomer instanceof HTMLElement) ui.creditCustomer.textContent = `Cliente: ${customer !== '' ? customer : 'N/D'}`;
                if (ui.creditDocument instanceof HTMLElement) {
                    const doc = String(credit?.documento_numero || '').trim();
                    ui.creditDocument.textContent = doc !== '' ? doc : `Credito #${Number(state.activeCreditId || 0)}`;
                }
                if (ui.creditTotalUsd instanceof HTMLElement) {
                    ui.creditTotalUsd.textContent = `Total USD: ${formatDecimal(toNumber(credit?.total_usd || 0, 0), 2, true)}`;
                }
                if (ui.creditAbonadoUsd instanceof HTMLElement) {
                    ui.creditAbonadoUsd.textContent = `Abonado USD: ${formatDecimal(toNumber(credit?.abonado_usd || 0, 0), 2, true)}`;
                }
                if (ui.creditSaldoUsd instanceof HTMLElement) {
                    ui.creditSaldoUsd.textContent = `Saldo USD: ${formatDecimal(toNumber(credit?.saldo_usd || 0, 0), 2, true)}`;
                }
                if (ui.creditSaldoVes instanceof HTMLElement) {
                    ui.creditSaldoVes.textContent = `Saldo hoy VES: ${formatDecimal(resolveActiveCreditTargetVes(), 2, true)}`;
                }
            }
            if (ui.changeBox instanceof HTMLElement) {
                ui.changeBox.hidden = creditAbono || creditSale || (state.totals.change_due <= 0 && state.changes.length === 0);
            }
            syncPaymentEquivalentHint();
        };
        const clearCreditContext = (options = {}) => {
            const keepPaymentMode = Boolean(options?.keepPaymentMode);
            const keepCustomer = Boolean(options?.keepCustomer);
            const releaseRemote = options?.releaseRemote !== false;
            const silentRelease = options?.silentRelease !== false;
            const skipRemoteRelease = Boolean(options?.skipRemoteRelease);
            const creditIdToRelease = Number(state.activeCreditId || 0);
            const branchForRelease = Number(options?.branchId || state.activeCredit?.sucursal_id || 0);
            state.activeCreditId = null;
            state.activeCredit = null;
            state.loadingCreditId = null;
            state.paymentContext = 'sale';
            state.disableReservationSync = false;
            if (!keepPaymentMode) {
                state.paymentMode = 'contado';
            }
            if (!keepCustomer && Number(state.activeDraftId || 0) <= 0 && Number(state.activeWebCartId || 0) <= 0) {
                setSelectedCustomer(null);
            }
            syncDraftPill();
            updatePaymentContextUi();
            if (!skipRemoteRelease && releaseRemote && creditIdToRelease > 0 && urls.creditReleaseTemplate !== '') {
                void releaseCreditById(creditIdToRelease, silentRelease, branchForRelease);
            }
        };

        const getCashCloseSummary = () => (
            state.cash?.cierre && typeof state.cash.cierre === 'object'
                ? state.cash.cierre
                : null
        );

        const getCashCloseDifferenceClass = (amount) => {
            const safe = Number(formatDecimal(toNumber(amount, 0), 2, false));
            if (safe > 0.009) return 'is-positive';
            if (safe < -0.009) return 'is-negative';
            return 'is-balanced';
        };

        const getCashOpenMethods = () => Array.from(state.maps.paymentMethodById.values())
            .filter((method) => Boolean(method?.usa_en_caja) && Boolean(method?.usa_en_apertura_caja))
            .sort((left, right) => {
                const orderCompare = Number(left?.orden_caja || 0) - Number(right?.orden_caja || 0);
                if (orderCompare !== 0) return orderCompare;
                return String(left?.nombre || '').localeCompare(String(right?.nombre || ''), 'es');
            });

        const getCashCloseMethods = (summary = getCashCloseSummary(), onlyDeclarables = false) => {
            const rows = Array.isArray(summary?.metodos) ? summary.metodos : [];
            return rows
                .filter((row) => {
                    if (!onlyDeclarables) return true;
                    return Boolean(row?.requiere_declaracion_cierre) || Boolean(row?.participa_arqueo_caja);
                })
                .sort((left, right) => {
                    const orderCompare = Number(left?.orden_caja || 0) - Number(right?.orden_caja || 0);
                    if (orderCompare !== 0) return orderCompare;
                    return String(left?.nombre || '').localeCompare(String(right?.nombre || ''), 'es');
                });
        };

        const resolveCashCloseMethodValuationRate = (method) => {
            const currency = normalizeCurrency(method?.moneda);
            if (currency === 'VES') return 1;
            const theoretical = toNumber(method?.monto_teorico || 0, 0);
            const theoreticalVes = toNumber(method?.monto_teorico_ves || 0, 0);
            if (Math.abs(theoretical) > 0.009 && Math.abs(theoreticalVes) > 0.009) {
                return Math.abs(theoreticalVes / theoretical);
            }
            const openRate = toNumber(method?.tasa_apertura_ves || 0, 0);
            if (openRate > 0) return openRate;
            const closeRate = toNumber(method?.tasa_cierre_ves || 0, 0);
            if (closeRate > 0) return closeRate;
            return 0;
        };

        const convertCashDeclaredToVes = (method, amount) => {
            const currency = normalizeCurrency(method?.moneda);
            const safeAmount = Number(formatDecimal(Math.max(0, toNumber(amount, 0)), 2, false));
            if (currency === 'VES') return safeAmount;
            const theoretical = Number(formatDecimal(toNumber(method?.monto_teorico || 0, 0), 2, false));
            const theoreticalVes = Number(formatDecimal(toNumber(method?.monto_teorico_ves || 0, 0), 2, false));
            const rate = toNumber(resolveCashCloseMethodValuationRate(method), 0);
            if (rate <= 0) return 0;
            const difference = Number(formatDecimal(safeAmount - theoretical, 2, false));
            const differenceVes = Number(formatDecimal(difference * rate, 2, false));
            return Number(formatDecimal(theoreticalVes + differenceVes, 2, false));
        };

        const renderCashOpenRows = () => {
            if (!(cashOpenForm.rows instanceof HTMLElement)) return;
            const methods = getCashOpenMethods();
            cashOpenForm.rows.innerHTML = methods.length
                ? methods.map((method) => `
                    <div class="ventas-pos-cash-dynamic-row" data-cash-open-method="${e(String(method.id || 0))}">
                        <div class="ventas-pos-cash-dynamic-main">
                            <label class="form-label mb-1" for="pos_cash_open_method_${e(String(method.id || 0))}">${e(String(method.nombre || 'Metodo'))}</label>
                            <small>${e(`${normalizeCurrency(method.moneda)}${method.abre_gaveta ? ' | Gaveta' : ' | Sin gaveta'}`)}</small>
                        </div>
                        <div class="ventas-pos-cash-dynamic-input">
                            <input
                                id="pos_cash_open_method_${e(String(method.id || 0))}"
                                type="number"
                                step="0.01"
                                min="0"
                                class="form-control js-pos-cash-open-row-amount"
                                data-method-id="${e(String(method.id || 0))}"
                                value="0.00"
                            >
                        </div>
                    </div>
                `).join('')
                : '<div class="ventas-pos-empty">No hay metodos configurados para apertura.</div>';
        };

        const collectCashOpenRows = () => {
            if (!(cashOpenForm.rows instanceof HTMLElement)) return [];
            return Array.from(cashOpenForm.rows.querySelectorAll('.js-pos-cash-open-row-amount'))
                .map((node) => {
                    const methodId = Number(node.dataset.methodId || 0);
                    const amount = Number(formatDecimal(Math.max(0, toNumber(node.value || 0, 0)), 2, false));
                    return methodId > 0 && amount > 0 ? { metodo_pago_id: methodId, monto: amount } : null;
                })
                .filter(Boolean);
        };

        const collectCashCloseRows = () => {
            if (!(cashCloseUi.declarations instanceof HTMLElement)) return [];
            return Array.from(cashCloseUi.declarations.querySelectorAll('.js-pos-cash-close-row-amount'))
                .map((node) => {
                    const methodId = Number(node.dataset.methodId || 0);
                    const amount = Number(formatDecimal(Math.max(0, toNumber(node.value || 0, 0)), 2, false));
                    return methodId > 0 ? { metodo_pago_id: methodId, monto: amount } : null;
                })
                .filter(Boolean);
        };

        const activateCashCloseTab = (target = 'close') => {
            if (!(cashCloseModalEl instanceof HTMLElement)) return;
            const trigger = cashCloseModalEl.querySelector(`[data-pos-cash-close-tab="${target}"]`);
            if (!(trigger instanceof HTMLElement) || !bootstrap?.Tab) return;
            bootstrap.Tab.getOrCreateInstance(trigger).show();
        };

        const extractApiErrorMessage = (body, fallback = 'Operacion no valida.') => {
            if (body && typeof body === 'object') {
                if (typeof body.message === 'string' && body.message.trim() !== '' && body.message !== 'The given data was invalid.') {
                    return body.message.trim();
                }
                if (body.errors && typeof body.errors === 'object') {
                    for (const value of Object.values(body.errors)) {
                        if (Array.isArray(value) && value.length > 0) {
                            const first = String(value[0] || '').trim();
                            if (first !== '') return first;
                        }
                        const text = String(value || '').trim();
                        if (text !== '') return text;
                    }
                }
                if (typeof body.message === 'string' && body.message.trim() !== '') {
                    return body.message.trim();
                }
            }
            return fallback;
        };

        const isTypingContext = (event) => {
            const target = event.target instanceof Element ? event.target : document.activeElement;
            if (!(target instanceof Element)) return false;
            if (target.closest('.modal.show')) return true;
            if (target.closest('[contenteditable=\"true\"]')) return true;
            if (target instanceof HTMLTextAreaElement) return true;
            if (target instanceof HTMLSelectElement) return true;
            if (target instanceof HTMLInputElement) return true;
            const editable = target.closest('input, textarea, select, [contenteditable=\"true\"]');
            return editable instanceof Element;
        };

        const setLoading = (loading) => {
            state.loading = Boolean(loading);
            if (ui.finalize instanceof HTMLButtonElement) ui.finalize.disabled = state.loading;
            if (ui.paymentConfirm instanceof HTMLButtonElement) ui.paymentConfirm.disabled = state.loading;
            if (ui.saveDraft instanceof HTMLButtonElement) ui.saveDraft.disabled = state.loading;
            if (ui.openDrafts instanceof HTMLButtonElement) ui.openDrafts.disabled = state.loading;
            if (ui.reprintLast instanceof HTMLButtonElement) {
                ui.reprintLast.disabled = state.loading || !(state.lastPrintedSale && Number(state.lastPrintedSale.id || 0) > 0);
            }
            if (cashCloseUi.submit instanceof HTMLButtonElement) cashCloseUi.submit.disabled = state.loading;
            if (cashCloseUi.refresh instanceof HTMLButtonElement) cashCloseUi.refresh.disabled = state.loading;
            if (cashCloseUi.printToggle instanceof HTMLInputElement) cashCloseUi.printToggle.disabled = state.loading;
            if (cashCloseUi.reportMode instanceof HTMLSelectElement) cashCloseUi.reportMode.disabled = state.loading;
        };

        const setSaleProcessing = (loading, label = 'Procesando venta...') => {
            const isLoading = Boolean(loading);
            if (ui.processingOverlay instanceof HTMLElement) {
                ui.processingOverlay.hidden = !isLoading;
            }
            if (isLoading && ui.processingLabel instanceof HTMLElement) {
                ui.processingLabel.textContent = String(label || 'Procesando venta...');
            }
            document.body.classList.toggle('ventas-pos-is-busy', isLoading);
        };

        const buildSalePrintUrl = (saleId) => String(urls.printTemplate || '').replace('__id__', encodeURIComponent(String(saleId)));

        const syncLastPrintedSaleButton = () => {
            if (!(ui.reprintLast instanceof HTMLButtonElement)) {
                return;
            }

            const saleId = Number(state.lastPrintedSale?.id || 0);
            const label = String(state.lastPrintedSale?.documento_numero || '').trim();
            ui.reprintLast.disabled = state.loading || saleId <= 0;
            ui.reprintLast.title = saleId > 0
                ? `Reimprimir ${label || `venta #${saleId}`} (Ctrl+Shift+P)`
                : 'Reimprimir ultima venta (Ctrl+Shift+P)';
        };

        const rememberLastPrintedSale = (sale) => {
            const saleId = Number(sale?.id || 0);
            if (saleId <= 0) {
                return;
            }

            state.lastPrintedSale = {
                id: saleId,
                documento_numero: String(sale?.documento_numero || '').trim(),
            };
            syncLastPrintedSaleButton();
        };

        const handlePrintingResult = (printing, fallbackMessage = 'No se pudo procesar la impresion del ticket.') => {
            if (!printing || typeof printing !== 'object') {
                return;
            }

            const message = String(printing.message || fallbackMessage).trim();
            if (printing.requires_client && printing.url) {
                launchBrowserPrintFrame(String(printing.url), `pos-sale-print-${Number(printing.sale_id || Date.now())}`);
                if (message) {
                    notify('info', message);
                }
                return;
            }

            if (printing.ok && printing.attempted) {
                if (message) {
                    notify('success', message);
                }
                return;
            }

            if (printing.attempted || printing.available) {
                notify('warning', message || fallbackMessage);
            }
        };

        const triggerDownload = (url, filename = '') => {
            const href = String(url || '').trim();
            if (href === '') {
                return;
            }

            const link = document.createElement('a');
            link.href = href;
            if (String(filename || '').trim() !== '') {
                link.download = String(filename).trim();
            }
            link.rel = 'noopener';
            link.style.display = 'none';
            document.body.appendChild(link);
            link.click();
            window.setTimeout(() => link.remove(), 0);
        };

        const openInNewTab = (url) => {
            const href = String(url || '').trim();
            if (href === '') {
                return;
            }

            const link = document.createElement('a');
            link.href = href;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.style.display = 'none';
            document.body.appendChild(link);
            link.click();
            window.setTimeout(() => link.remove(), 0);
        };

        const handleCashCloseReportResult = (report) => {
            if (!report || typeof report !== 'object') {
                return;
            }

            const mode = normalizeCashCloseReportMode(String(report.mode || 'none').trim());
            const viewUrl = String(report.view_url || '').trim();
            const downloadUrl = String(report.download_url || '').trim();
            const filename = String(report.filename || '').trim();

            if (mode === 'pdf_view') {
                openInNewTab(viewUrl);
            }
            if (mode === 'pdf_download' || mode === 'excel_download') {
                triggerDownload(downloadUrl, filename);
            }
        };

        const handleCashCloseOutputs = (outputs) => {
            if (!outputs || typeof outputs !== 'object') {
                return;
            }

            handlePrintingResult(outputs.printing || null, 'No se pudo procesar la impresion del cierre.');
            handleCashCloseReportResult(outputs.report || null);
        };

        const reprintLastSale = async () => {
            const saleId = Number(state.lastPrintedSale?.id || 0);
            if (saleId <= 0) {
                notify('warning', 'Todavia no hay una venta emitida para reimprimir.');
                return;
            }

            setLoading(true);
            try {
                const response = await fetch(buildSalePrintUrl(saleId), {
                    method: 'POST',
                    headers: buildJsonHeaders(true, false),
                });
                const body = await response.json().catch(() => ({}));
                const printing = body?.data?.printing || null;

                if (!response.ok || body?.ok === false || !printing) {
                    throw new Error(extractApiErrorMessage(body, 'No se pudo reimprimir la venta.'));
                }

                handlePrintingResult(printing, 'No se pudo reimprimir la venta.');
            } catch (error) {
                notify('error', error instanceof Error ? error.message : 'No se pudo reimprimir la venta.');
            } finally {
                setLoading(false);
            }
        };

        const localDateTimeInputValue = () => {
            const now = new Date();
            const pad = (v) => String(v).padStart(2, '0');
            return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}T${pad(now.getHours())}:${pad(now.getMinutes())}`;
        };

        const generateDocumentNumber = () => {
            const type = String(ui.docType?.value || 'ticket').toLowerCase();
            const prefix = type === 'factura' ? 'FAC' : type === 'factura_simplificada' ? 'FAS' : 'TKT';
            const now = new Date();
            const pad = (v) => String(v).padStart(2, '0');
            const stamp = `${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}${pad(now.getHours())}${pad(now.getMinutes())}${pad(now.getSeconds())}`;
            return `${prefix}-${stamp}-${Math.floor(Math.random() * 90) + 10}`;
        };

        const getOrCreateDocumentNumber = () => {
            const current = String(state.saleMeta.documento_numero || '').trim();
            if (current !== '') return current;
            const next = generateDocumentNumber();
            state.saleMeta.documento_numero = next;
            return next;
        };

        const getOrCreateSaleDateInput = () => {
            const current = String(state.saleMeta.fecha_input || '').trim();
            if (current !== '') return current;
            const next = localDateTimeInputValue();
            state.saleMeta.fecha_input = next;
            return next;
        };

        const clearCustomerErrors = () => {
            if (customerForm.form instanceof HTMLFormElement) {
                customerForm.form.querySelectorAll('.is-invalid').forEach((node) => node.classList.remove('is-invalid'));
            }
            Object.values(customerForm.errors).forEach((node) => {
                if (node instanceof HTMLElement) node.textContent = '';
            });
        };

        const syncCashPill = () => {
            if (!(ui.cashPill instanceof HTMLElement) || !(ui.cashPillText instanceof HTMLElement)) return;
            const enabled = state.cash?.habilitada !== false;
            ui.cashPill.hidden = !enabled;
            if (ui.openCash instanceof HTMLButtonElement) ui.openCash.hidden = !enabled;
            if (ui.closeCash instanceof HTMLButtonElement) ui.closeCash.hidden = !enabled;
            if (!enabled) {
                ui.cashPillText.textContent = 'Caja no aplica';
                return;
            }
            const opened = Boolean(state.cash?.abierta);
            ui.cashPill.classList.toggle('is-open', opened);
            ui.cashPill.classList.toggle('is-closed', !opened);
            if (!opened) {
                ui.cashPillText.textContent = 'Caja cerrada';
            } else {
                ui.cashPillText.textContent = 'Caja abierta';
            }
        };

        const syncBranchFromCashState = (force = false) => {
            if (!(ui.branch instanceof HTMLSelectElement)) return;
            const cashBranchId = Number(state.cash?.sucursal_id || 0);
            if (cashBranchId <= 0) return;
            const hasOption = Array.from(ui.branch.options).some((option) => Number(option.value || 0) === cashBranchId);
            if (!hasOption) return;
            const currentBranchId = Number(ui.branch.value || 0);
            if (force || currentBranchId <= 0) {
                ui.branch.value = String(cashBranchId);
            }
        };

        const syncDraftPill = () => {
            if (!(ui.draftPill instanceof HTMLElement) || !(ui.draftPillText instanceof HTMLElement)) return;
            const activeDraftId = Number(state.activeDraftId || 0);
            const activeWebCartId = Number(state.activeWebCartId || 0);
            const activeCreditId = Number(state.activeCreditId || 0);
            if (activeDraftId <= 0 && activeWebCartId <= 0 && activeCreditId <= 0) {
                ui.draftPill.hidden = true;
                ui.draftPillText.textContent = 'Borrador activo';
                return;
            }
            ui.draftPill.hidden = false;
            if (activeCreditId > 0) {
                const documentNumber = String(state.activeCredit?.documento_numero || '').trim();
                const customerName = String(state.activeCredit?.cliente_nombre || '').trim();
                ui.draftPillText.textContent = documentNumber !== ''
                    ? `Credito #${activeCreditId} | ${documentNumber}${customerName !== '' ? ` | ${customerName}` : ''}`
                    : `Credito #${activeCreditId}${customerName !== '' ? ` | ${customerName}` : ''}`;
                return;
            }
            if (activeWebCartId > 0) {
                const customerName = String(findCustomerById(state.customerId)?.razon_social || '').trim();
                ui.draftPillText.textContent = customerName !== ''
                    ? `Carrito web #${activeWebCartId} | ${customerName}`
                    : `Carrito web #${activeWebCartId}`;
                return;
            }
            const documentNumber = String(state.saleMeta.documento_numero || '').trim();
            ui.draftPillText.textContent = documentNumber !== ''
                ? `Borrador #${activeDraftId} | ${documentNumber}`
                : `Borrador #${activeDraftId}`;
        };

        const syncDevicePill = () => {
            if (!(ui.devicePill instanceof HTMLElement) || !(ui.devicePillText instanceof HTMLElement)) return;
            const equipo = state.options?.equipo && typeof state.options.equipo === 'object'
                ? state.options.equipo
                : null;
            const equipoId = Number(equipo?.id || 0);
            if (equipoId <= 0) {
                ui.devicePill.hidden = true;
                ui.devicePillText.textContent = 'Equipo POS';
                return;
            }
            const code = String(equipo?.codigo || '').trim();
            const name = String(equipo?.nombre || '').trim();
            ui.devicePill.hidden = false;
            ui.devicePillText.textContent = code !== '' ? `${code}${name !== '' ? ` | ${name}` : ''}` : `Equipo #${equipoId}`;
        };

        const getCurrentPosEquipo = () => (
            state.options?.equipo && typeof state.options.equipo === 'object'
                ? state.options.equipo
                : null
        );

        const currentEquipoUsesCashRegister = () => {
            if (typeof state.cash?.usa_caja_registradora === 'boolean') {
                return Boolean(state.cash.usa_caja_registradora);
            }
            const equipo = getCurrentPosEquipo();
            if (equipo && Object.prototype.hasOwnProperty.call(equipo, 'usa_caja_registradora')) {
                return Boolean(equipo.usa_caja_registradora);
            }
            return true;
        };

        const currentEquipoAutoOpenCash = () => {
            if (typeof state.cash?.apertura_automatica === 'boolean') {
                return Boolean(state.cash.apertura_automatica);
            }
            const equipo = getCurrentPosEquipo();
            if (equipo && Object.prototype.hasOwnProperty.call(equipo, 'apertura_automatica')) {
                return Boolean(equipo.apertura_automatica);
            }
            return false;
        };

        const currentCashCloseAutoPrintDefault = () => {
            const equipo = getCurrentPosEquipo();
            if (equipo && Object.prototype.hasOwnProperty.call(equipo, 'cash_close_auto_print')) {
                return Boolean(equipo.cash_close_auto_print);
            }
            return false;
        };

        const normalizeCashCloseReportMode = (value) => {
            const mode = trimText(value || 'none').toLowerCase();
            if (mode === 'view') return 'pdf_view';
            if (mode === 'download') return 'pdf_download';
            if (mode === 'view_and_download') return 'pdf_download';
            if (mode === 'pdf') return 'pdf_view';
            return ['none', 'pdf_view', 'pdf_download', 'excel_download'].includes(mode) ? mode : 'none';
        };

        const currentCashCloseReportModeDefault = () => {
            const equipo = getCurrentPosEquipo();
            return normalizeCashCloseReportMode(equipo?.cash_close_report_mode || 'none');
        };

        const ticketHasPendingMovements = () => (
            state.cart.size > 0
            || state.payments.length > 0
            || state.changes.length > 0
            || Number(state.activeCreditId || 0) > 0
        );

        const saleHasCashMovements = () => (
            state.payments.concat(state.changes).some((row) => {
                const methodId = Number(row?.metodo_pago_id || 0);
                if (methodId <= 0) return false;
                return Boolean(state.maps.paymentMethodById.get(methodId)?.usa_en_caja);
            })
        );

        const getCurrentPosEquipoId = () => {
            const id = Number(getCurrentPosEquipo()?.id || 0);
            return Number.isFinite(id) && id > 0 ? id : 0;
        };

        const getCurrentPosEquipoLabel = () => {
            const equipo = getCurrentPosEquipo();
            const id = Number(equipo?.id || 0);
            if (id <= 0) return 'Equipo POS no disponible';
            const code = String(equipo?.codigo || '').trim();
            const name = String(equipo?.nombre || '').trim();
            return code !== ''
                ? `${code}${name !== '' ? ` | ${name}` : ''}`
                : (name !== '' ? name : `Equipo #${id}`);
        };

        const renderLinkScannerTarget = () => {
            if (!(linkScannerUi.equipoLabel instanceof HTMLElement)) return;
            linkScannerUi.equipoLabel.textContent = getCurrentPosEquipoLabel();
        };

        const readStoredRemoteEquipoId = () => {
            const id = getCurrentPosEquipoId();
            return id > 0 ? id : null;
        };

        const syncRemoteEquipoBridge = (equipoId) => {
            const id = Number(equipoId || 0);
            if (id > 0 && window.BISRemoteScanner?.setEquipoId) {
                window.BISRemoteScanner.setEquipoId(id);
            }
        };

        const saveRemoteEquipoId = () => {
            const id = getCurrentPosEquipoId();
            if (id <= 0) return null;
            syncRemoteEquipoBridge(id);
            return id;
        };

        const getLinkEquipoId = () => getCurrentPosEquipoId();

        const setLinkScannerButtonState = (connected) => {
            if (!(ui.openLinkScanner instanceof HTMLButtonElement)) return;
            const isConnected = Boolean(connected);
            ui.openLinkScanner.classList.remove('is-connected', 'is-disconnected');
            ui.openLinkScanner.classList.add(isConnected ? 'is-connected' : 'is-disconnected');
            ui.openLinkScanner.setAttribute('aria-pressed', isConnected ? 'true' : 'false');
            ui.openLinkScanner.title = isConnected
                ? 'Escaner conectado'
                : 'Escaner desconectado';
            ui.openLinkScanner.setAttribute('aria-label', isConnected ? 'Escaner conectado' : 'Escaner desconectado');
        };

        const setLinkScannerStatus = (message, mode = 'muted') => {
            if (!(linkScannerUi.status instanceof HTMLElement)) return;
            linkScannerUi.status.textContent = String(message || '');
            linkScannerUi.status.classList.remove('text-muted', 'text-success', 'text-warning', 'text-danger');
            if (mode === 'success') {
                linkScannerUi.status.classList.add('text-success');
            } else if (mode === 'warning') {
                linkScannerUi.status.classList.add('text-warning');
            } else if (mode === 'danger') {
                linkScannerUi.status.classList.add('text-danger');
            } else {
                linkScannerUi.status.classList.add('text-muted');
            }
        };

        const setLinkScannerSession = (message) => {
            if (!(linkScannerUi.session instanceof HTMLElement)) return;
            linkScannerUi.session.textContent = String(message || 'Sin sesion activa.');
        };

        const drawLinkScannerQrPlaceholder = (message = 'QR inactivo', tone = 'muted') => {
            if (!(linkScannerUi.qr instanceof HTMLCanvasElement)) return;
            const canvas = linkScannerUi.qr;
            const ctx = canvas.getContext('2d');
            if (!ctx) return;
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            if (tone === 'danger') {
                ctx.fillStyle = '#fef2f2';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.fillStyle = '#b91c1c';
            } else {
                ctx.fillStyle = '#e8eef8';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.fillStyle = '#486282';
            }
            ctx.font = '600 13px Poppins, sans-serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText(String(message || 'QR inactivo'), canvas.width / 2, canvas.height / 2);
        };

        const renderLinkScannerQr = (url = '') => {
            if (!(linkScannerUi.qr instanceof HTMLCanvasElement)) return;
            const qrUrl = String(url || '').trim();
            if (qrUrl === '') {
                drawLinkScannerQrPlaceholder('QR inactivo');
                return;
            }
            QRCode.toCanvas(linkScannerUi.qr, qrUrl, {
                margin: 1,
                width: 180,
                color: {
                    dark: '#0f172a',
                    light: '#ffffff',
                },
            }).catch(() => {
                drawLinkScannerQrPlaceholder('No se pudo generar', 'danger');
            });
        };

        const buildRemotePairUrlFromCode = (code) => {
            const safeCode = String(code || '').trim().toUpperCase();
            if (safeCode === '' || urls.remoteIndex === '') return '';
            try {
                const parsed = new URL(urls.remoteIndex, window.location.href);
                parsed.searchParams.set('movil', '1');
                parsed.searchParams.set('codigo', safeCode);
                return parsed.toString();
            } catch {
                return '';
            }
        };

        const setLinkScannerPairing = (pairing = null, session = null) => {
            const code = String(pairing?.codigo || session?.enlace_codigo || '').trim();
            const pairingUrl = String(pairing?.url || '').trim();
            const fallbackUrl = buildRemotePairUrlFromCode(code);
            const url = pairingUrl !== '' ? pairingUrl : fallbackUrl;
            state.remoteLink.pairUrl = url;
            if (linkScannerUi.code instanceof HTMLElement) {
                linkScannerUi.code.textContent = code !== '' ? code : '---';
            }
            if (linkScannerUi.url instanceof HTMLInputElement) {
                linkScannerUi.url.value = url;
            }
            renderLinkScannerQr(url);
            if (linkScannerUi.copy instanceof HTMLButtonElement) {
                linkScannerUi.copy.disabled = state.remoteLink.loading || url === '';
            }
        };

        const setLinkScannerLoading = (loading) => {
            const value = Boolean(loading);
            state.remoteLink.loading = value;
            if (linkScannerUi.autoOff instanceof HTMLSelectElement) linkScannerUi.autoOff.disabled = value;
            if (linkScannerUi.generate instanceof HTMLButtonElement) linkScannerUi.generate.disabled = value;
            if (linkScannerUi.closeSession instanceof HTMLButtonElement) linkScannerUi.closeSession.disabled = value || !(state.remoteLink.sessionId > 0);
            if (linkScannerUi.copy instanceof HTMLButtonElement) {
                const currentUrl = linkScannerUi.url instanceof HTMLInputElement ? String(linkScannerUi.url.value || '').trim() : '';
                linkScannerUi.copy.disabled = value || currentUrl === '';
            }
        };

        const closeLinkScannerModalOnConnected = () => {
            if (!(linkScannerModalEl instanceof HTMLElement) || !linkScannerModalEl.classList.contains('show')) return;
            state.remoteLink.autoCloseOnConnect = false;
            window.setTimeout(() => {
                if (linkScannerModalEl.classList.contains('show')) {
                    linkScannerModal?.hide();
                }
            }, 350);
        };

        const renderLinkScannerSession = (session = null, equipo = null) => {
            const sessionId = Number(session?.id || 0);
            state.remoteLink.sessionId = sessionId > 0 ? sessionId : null;
            if (sessionId <= 0) {
                setLinkScannerSession('Sin sesion activa.');
                if (linkScannerUi.closeSession instanceof HTMLButtonElement) {
                    linkScannerUi.closeSession.disabled = state.remoteLink.loading;
                }
                return;
            }

            const estado = String(session?.estado || '').trim().toLowerCase();
            const equipoCode = String(session?.equipo_codigo || equipo?.codigo || '').trim();
            const equipoName = String(session?.equipo_nombre || equipo?.nombre || '').trim();
            const equipoLabel = equipoCode !== ''
                ? `${equipoCode}${equipoName !== '' ? ` | ${equipoName}` : ''}`
                : (equipoName !== '' ? equipoName : `Equipo #${Number(session?.equipo_id || 0)}`);
            const lector = String(session?.lector_dispositivo || '').trim();
            const lectorLabel = lector !== '' ? ` | lector: ${lector}` : '';
            setLinkScannerSession(`Sesion #${sessionId} | estado: ${estado || 'desconocido'} | ${equipoLabel}${lectorLabel}`);

            if (linkScannerUi.closeSession instanceof HTMLButtonElement) {
                linkScannerUi.closeSession.disabled = state.remoteLink.loading;
            }
        };

        const loadRemoteEquiposForLink = async () => {
            renderLinkScannerTarget();
            const equipoId = getCurrentPosEquipoId();
            if (!Number.isFinite(equipoId) || equipoId <= 0) {
                throw new Error('No se pudo resolver el equipo POS actual.');
            }
            saveRemoteEquipoId();
            return equipoId;
        };

        const refreshRemoteLinkStatus = async (silent = false) => {
            if (urls.remoteStatus === '') return;
            if (silent && state.remoteLink.authBlocked) return;
            if (state.remoteLink.statusPolling) return;
            state.remoteLink.statusPolling = true;
            const equipoId = getLinkEquipoId() || readStoredRemoteEquipoId() || Number(state.options?.equipo?.id || 0);
            if (!Number.isFinite(equipoId) || equipoId <= 0) {
                state.remoteLink.sessionId = null;
                state.remoteLink.lastState = '';
                setLinkScannerPairing(null, null);
                setLinkScannerSession('Equipo POS no disponible.');
                setLinkScannerStatus('No se pudo resolver el equipo actual del panel.', 'warning');
                setLinkScannerButtonState(false);
                setLinkScannerLoading(false);
                state.remoteLink.statusPolling = false;
                return;
            }

            saveRemoteEquipoId();

            try {
                const query = new URLSearchParams();
                query.set('equipo_id', String(equipoId));
                const remoteStatusUrl = `${urls.remoteStatus}?${query.toString()}`;
                const response = await fetch(remoteStatusUrl, {
                    headers: buildJsonHeaders(false, false),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok) {
                    state.remoteLink.sessionId = null;
                    state.remoteLink.lastState = '';
                    setLinkScannerPairing(null, null);
                    setLinkScannerSession('Sin sesion activa.');
                    setLinkScannerButtonState(false);
                    if (response.status === 401) {
                        authDebug('remoteStatus.401', {
                            requestUrl: remoteStatusUrl,
                            responseStatus: Number(response.status || 0),
                            responseUrl: String(response.url || ''),
                            equipoId,
                            silent: Boolean(silent),
                            payloadMessage: String(payload?.message || ''),
                            authBlockedBefore: Boolean(state.remoteLink.authBlocked),
                        });
                        state.remoteLink.authBlocked = true;
                        stopRemoteLinkStatusMonitor();
                        window.BISRemoteScanner?.pause?.();
                        setLinkScannerStatus(payload?.message || 'Sesion expirada para lector remoto.', 'warning');
                        handleBackgroundUnauthorizedSession(payload?.message || 'Sesion expirada al consultar estado del lector remoto.', 'remote-scanner');
                    } else if (response.status === 403) {
                        authDebug('remoteStatus.403', {
                            requestUrl: remoteStatusUrl,
                            responseStatus: Number(response.status || 0),
                            responseUrl: String(response.url || ''),
                            equipoId,
                            silent: Boolean(silent),
                            payloadMessage: String(payload?.message || ''),
                        });
                        state.remoteLink.authBlocked = true;
                        stopRemoteLinkStatusMonitor();
                        setLinkScannerStatus(payload?.message || 'Sesion no autorizada para lector remoto.', 'warning');
                    } else {
                        setLinkScannerStatus(payload?.message || 'No se pudo consultar el estado del enlace.', 'danger');
                    }
                    if (!silent) {
                        notify('warning', payload?.message || 'No se pudo consultar estado del lector remoto.');
                    }
                    setLinkScannerLoading(false);
                    return;
                }
                resetBackgroundUnauthorizedGuard();
                state.remoteLink.authBlocked = false;

                const session = payload?.session && typeof payload.session === 'object' ? payload.session : null;
                const equipo = payload?.equipo && typeof payload.equipo === 'object' ? payload.equipo : null;
                const previousSessionId = Number(state.remoteLink.sessionId || 0);
                const previousState = String(state.remoteLink.lastState || '').trim().toLowerCase();
                renderLinkScannerSession(session, equipo);
                setLinkScannerPairing(null, session);

                const estado = String(session?.estado || '').trim().toLowerCase();
                state.remoteLink.lastState = estado;
                if (session && estado === 'conectado') {
                    setLinkScannerButtonState(true);
                    setLinkScannerStatus('Lector movil conectado y listo.', 'success');
                    const currentSessionId = Number(session?.id || 0);
                    const connectedTransition = previousState !== 'conectado' || previousSessionId !== currentSessionId;
                    authDebug('remoteStatus.connected', {
                        equipoId,
                        sessionId: currentSessionId,
                        previousState,
                        previousSessionId,
                        connectedTransition: Boolean(connectedTransition),
                        autoCloseOnConnect: Boolean(state.remoteLink.autoCloseOnConnect),
                    });
                    if (connectedTransition || state.remoteLink.autoCloseOnConnect) {
                        closeLinkScannerModalOnConnected();
                    }
                } else if (session && estado === 'pendiente') {
                    setLinkScannerButtonState(false);
                    setLinkScannerStatus('Enlace activo pendiente por conexion del movil.', 'warning');
                    state.remoteLink.autoCloseOnConnect = true;
                } else {
                    setLinkScannerButtonState(false);
                    setLinkScannerStatus('No hay enlace activo para este equipo.', 'muted');
                    state.remoteLink.autoCloseOnConnect = false;
                }
            } catch (error) {
                state.remoteLink.sessionId = null;
                state.remoteLink.lastState = '';
                setLinkScannerPairing(null, null);
                setLinkScannerSession('Sin sesion activa.');
                setLinkScannerStatus('Error consultando el lector remoto.', 'danger');
                setLinkScannerButtonState(false);
                state.remoteLink.autoCloseOnConnect = false;
                if (!silent) {
                    notify('warning', error instanceof Error ? error.message : 'No se pudo consultar el lector remoto.');
                }
            } finally {
                state.remoteLink.statusPolling = false;
                setLinkScannerLoading(false);
            }
        };

        const stopRemoteLinkStatusMonitor = () => {
            if (state.remoteLink.statusTimer) {
                window.clearInterval(state.remoteLink.statusTimer);
                state.remoteLink.statusTimer = null;
            }
        };

        const startRemoteLinkStatusMonitor = () => {
            if (state.authLost) return;
            if (state.remoteLink.authBlocked) return;
            if (isAuthRecoveryActive()) return;
            stopRemoteLinkStatusMonitor();
            if (urls.remoteStatus === '') {
                setLinkScannerButtonState(false);
                return;
            }
            state.remoteLink.statusTimer = window.setInterval(() => {
                if (state.remoteLink.loading) return;
                void refreshRemoteLinkStatus(true);
            }, 5000);
            void refreshRemoteLinkStatus(true);
        };

        const stopPosBackgroundPolling = () => {
            stopRemoteLinkStatusMonitor();
            if (state.stockPollingTimer) {
                window.clearInterval(state.stockPollingTimer);
                state.stockPollingTimer = null;
            }
            if (state.reservationsSyncTimer) {
                window.clearTimeout(state.reservationsSyncTimer);
                state.reservationsSyncTimer = null;
            }
            window.BISRemoteScanner?.pause?.();
        };

        const clearAuthRecoveryTimer = () => {
            if (state.authRetry.recoveryTimer) {
                window.clearTimeout(state.authRetry.recoveryTimer);
                state.authRetry.recoveryTimer = null;
            }
        };

        const isAuthRecoveryActive = () => (
            state.authRetry.recoveryInFlight
            || state.authRetry.recoveryTimer !== null
            || state.authRetry.recoveryAttempt > 0
        );

        const startStockPolling = () => {
            if (state.authLost) return;
            if (isAuthRecoveryActive()) return;
            if (state.stockPollingTimer) {
                window.clearInterval(state.stockPollingTimer);
                state.stockPollingTimer = null;
            }
            state.stockPollingTimer = window.setInterval(() => {
                if (state.authLost || isAuthRecoveryActive()) return;
                void refreshLiveStockSnapshot();
            }, 4500);
        };

        const resumePosBackgroundPolling = () => {
            if (state.authLost) return;
            startRemoteLinkStatusMonitor();
            startStockPolling();
            if (!state.disableReservationSync && urls.reservasSync !== '') {
                scheduleReservationSync(140);
            }
            window.BISRemoteScanner?.resume?.();
        };

        const resetAuthRecoveryState = () => {
            clearAuthRecoveryTimer();
            state.authRetry.recoveryAttempt = 0;
            state.authRetry.recoveryInFlight = false;
            state.authRetry.recoveryMessage = '';
            state.authRetry.recoverySource = '';
        };

        const resetBackgroundUnauthorizedGuard = () => {
            state.authRetry.backgroundUnauthorizedCount = 0;
            state.authRetry.backgroundUnauthorizedAt = 0;
            if (!state.authLost) {
                resetAuthRecoveryState();
            }
        };

        const handleUnauthorizedSession = (message = '') => {
            if (state.authLost) return;
            authDebug('handleUnauthorizedSession', {
                message: String(message || ''),
                remoteAuthBlocked: Boolean(state.remoteLink.authBlocked),
                remoteSessionId: Number(state.remoteLink.sessionId || 0),
                remoteLastState: String(state.remoteLink.lastState || ''),
            });
            state.authLost = true;
            resetAuthRecoveryState();
            resetBackgroundUnauthorizedGuard();
            stopPosBackgroundPolling();
            setLinkScannerButtonState(false);
            setLinkScannerStatus('Sesion expirada. Inicia sesion nuevamente.', 'warning');
            notify('warning', String(message || 'Tu sesion caduco. Debes iniciar sesion nuevamente.'));
            const loginUrl = String(urls.login || '').trim();
            if (loginUrl !== '') {
                window.setTimeout(() => {
                    window.location.href = loginUrl;
                }, 700);
            }
        };

        const getAuthProbeUrl = () => {
            const cashStatusUrl = String(urls.cashStatus || '').trim();
            if (cashStatusUrl !== '') return cashStatusUrl;
            const optionsUrl = String(urls.options || '').trim();
            if (optionsUrl !== '') return optionsUrl;
            return '';
        };

        const scheduleAuthRecoveryProbe = (delayMs = 1200) => {
            if (state.authLost) return;
            if (state.authRetry.recoveryInFlight) return;
            if (state.authRetry.recoveryTimer) return;
            state.authRetry.recoveryTimer = window.setTimeout(() => {
                state.authRetry.recoveryTimer = null;
                void probeAuthRecovery();
            }, Math.max(650, Number(delayMs) || 1200));
        };

        const probeAuthRecovery = async () => {
            if (state.authLost) return;
            if (state.authRetry.recoveryInFlight) return;

            const probeUrl = getAuthProbeUrl();
            if (probeUrl === '') {
                handleUnauthorizedSession(state.authRetry.recoveryMessage || 'Sesion expirada. Debes iniciar sesion nuevamente.');
                return;
            }

            state.authRetry.recoveryInFlight = true;
            try {
                const response = await fetch(probeUrl, {
                    headers: buildJsonHeaders(false, false),
                    credentials: 'same-origin',
                });
                const payload = await response.json().catch(() => ({}));
                if ([401, 403, 419].includes(Number(response.status || 0))) {
                    state.authRetry.recoveryAttempt += 1;
                    authDebug('authProbe.unauthorized', {
                        probeUrl,
                        responseStatus: Number(response.status || 0),
                        responseUrl: String(response.url || ''),
                        attempt: Number(state.authRetry.recoveryAttempt || 0),
                        source: String(state.authRetry.recoverySource || ''),
                    });
                    if (state.authRetry.recoveryAttempt >= 3) {
                        handleUnauthorizedSession(
                            state.authRetry.recoveryMessage
                            || payload?.message
                            || 'Tu sesion POS caduco. Inicia sesion nuevamente.'
                        );
                        return;
                    }
                    scheduleAuthRecoveryProbe(Math.min(7000, 1200 * state.authRetry.recoveryAttempt));
                    return;
                }
                if (!response.ok) {
                    state.authRetry.recoveryAttempt += 1;
                    authDebug('authProbe.httpError', {
                        probeUrl,
                        responseStatus: Number(response.status || 0),
                        responseUrl: String(response.url || ''),
                        attempt: Number(state.authRetry.recoveryAttempt || 0),
                    });
                    scheduleAuthRecoveryProbe(Math.min(9000, 1600 * state.authRetry.recoveryAttempt));
                    return;
                }

                const recoveredAfterAttempt = Number(state.authRetry.recoveryAttempt || 0) > 0;
                authDebug('authProbe.recovered', {
                    probeUrl,
                    responseStatus: Number(response.status || 0),
                    responseUrl: String(response.url || ''),
                    attempt: Number(state.authRetry.recoveryAttempt || 0),
                    source: String(state.authRetry.recoverySource || ''),
                });
                resetBackgroundUnauthorizedGuard();
                state.remoteLink.authBlocked = false;
                resumePosBackgroundPolling();
                if (recoveredAfterAttempt) {
                    notify('success', 'Sesion restaurada. Sincronizacion reanudada.');
                }
            } catch (error) {
                state.authRetry.recoveryAttempt += 1;
                authDebug('authProbe.exception', {
                    probeUrl,
                    attempt: Number(state.authRetry.recoveryAttempt || 0),
                    message: error instanceof Error ? error.message : 'unknown-error',
                });
                scheduleAuthRecoveryProbe(Math.min(9000, 1800 * state.authRetry.recoveryAttempt));
            } finally {
                state.authRetry.recoveryInFlight = false;
            }
        };

        const handleBackgroundUnauthorizedSession = (message = '', source = 'background') => {
            if (state.authLost) return;
            const now = Date.now();
            if ((now - Number(state.authRetry.backgroundUnauthorizedAt || 0)) > 20000) {
                state.authRetry.backgroundUnauthorizedCount = 0;
            }
            state.authRetry.backgroundUnauthorizedAt = now;
            state.authRetry.backgroundUnauthorizedCount += 1;
            state.authRetry.recoverySource = String(source || 'background');
            if (String(message || '').trim() !== '') {
                state.authRetry.recoveryMessage = String(message || '').trim();
            }

            authDebug('handleBackgroundUnauthorizedSession', {
                source: String(source || ''),
                message: String(message || ''),
                count: Number(state.authRetry.backgroundUnauthorizedCount || 0),
                recoveryAttempt: Number(state.authRetry.recoveryAttempt || 0),
                recoveryInFlight: Boolean(state.authRetry.recoveryInFlight),
            });

            stopPosBackgroundPolling();
            setLinkScannerButtonState(false);
            if (source === 'remote-scanner') {
                setLinkScannerStatus('Lector remoto sin autorizacion temporal. Recuperando sesion...', 'warning');
            }

            if ((now - Number(state.authRetry.notifiedAt || 0)) > 12000) {
                const suffix = source ? ` (${source})` : '';
                notify('warning', `Sesion en verificacion${suffix}. Reintentando sincronizacion...`);
                state.authRetry.notifiedAt = now;
            }

            scheduleAuthRecoveryProbe(900);
        };

        const createRemoteLinkSession = async () => {
            const equipoId = getLinkEquipoId();
            if (!Number.isFinite(equipoId) || equipoId <= 0) {
                notify('warning', 'No se pudo resolver el equipo POS actual para enlazar el escaner.');
                return;
            }
            if (urls.remoteCreateSession === '') {
                notify('error', 'No existe una ruta valida para generar enlace de escaner.');
                return;
            }

            const autoOff = Number(linkScannerUi.autoOff?.value || 2);
            setLinkScannerLoading(true);
            try {
                const response = await fetch(urls.remoteCreateSession, {
                    method: 'POST',
                    headers: buildJsonHeaders(true),
                    body: JSON.stringify({
                        equipo_id: equipoId,
                        auto_apagado_minutos: Number.isFinite(autoOff) && autoOff > 0 ? autoOff : 2,
                    }),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload?.ok === false) {
                    if (response.status === 401) {
                        handleBackgroundUnauthorizedSession(payload?.message || 'Sesion expirada al generar enlace de lector.', 'remote-scanner');
                        return;
                    }
                    notify('warning', payload?.message || 'No se pudo generar el enlace del lector.');
                    setLinkScannerStatus(payload?.message || 'No se pudo generar enlace.', 'danger');
                    return;
                }
                resetBackgroundUnauthorizedGuard();

                saveRemoteEquipoId();
                const newSession = payload?.session && typeof payload.session === 'object' ? payload.session : null;
                renderLinkScannerSession(newSession, null);
                setLinkScannerPairing(payload?.pairing && typeof payload.pairing === 'object' ? payload.pairing : null, newSession || null);
                const estado = String(newSession?.estado || '').trim().toLowerCase();
                state.remoteLink.lastState = estado;
                setLinkScannerButtonState(estado === 'conectado');
                state.remoteLink.autoCloseOnConnect = estado === 'pendiente';
                setLinkScannerStatus('Enlace generado. Escanea o abre la URL en el movil lector.', 'success');
                if (estado === 'conectado') {
                    closeLinkScannerModalOnConnected();
                }
                notify('success', payload?.message || 'Enlace de lector generado.');
            } catch {
                notify('error', 'Error de conexion generando enlace de lector.');
                setLinkScannerStatus('Error de conexion generando enlace.', 'danger');
            } finally {
                setLinkScannerLoading(false);
            }
        };

        const closeRemoteLinkSession = async () => {
            const equipoId = getLinkEquipoId();
            if (!Number.isFinite(equipoId) || equipoId <= 0) {
                notify('warning', 'No se pudo resolver el equipo POS actual.');
                return;
            }
            if (urls.remoteCloseSession === '') {
                notify('error', 'No existe una ruta valida para cerrar el enlace de escaner.');
                return;
            }

            setLinkScannerLoading(true);
            try {
                const response = await fetch(urls.remoteCloseSession, {
                    method: 'POST',
                    headers: buildJsonHeaders(true),
                    body: JSON.stringify({
                        equipo_id: equipoId,
                        session_id: state.remoteLink.sessionId && Number(state.remoteLink.sessionId) > 0
                            ? Number(state.remoteLink.sessionId)
                            : null,
                    }),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload?.ok === false) {
                    if (response.status === 401) {
                        handleBackgroundUnauthorizedSession(payload?.message || 'Sesion expirada al cerrar la sesion de lector.', 'remote-scanner');
                        return;
                    }
                    notify('warning', payload?.message || 'No se pudo cerrar la sesion de lector.');
                    setLinkScannerStatus(payload?.message || 'No se pudo cerrar la sesion.', 'danger');
                    return;
                }
                resetBackgroundUnauthorizedGuard();

                setLinkScannerPairing(null, null);
                state.remoteLink.sessionId = null;
                state.remoteLink.lastState = '';
                state.remoteLink.autoCloseOnConnect = false;
                setLinkScannerSession('Sin sesion activa.');
                setLinkScannerStatus('Sesion cerrada correctamente.', 'muted');
                setLinkScannerButtonState(false);
                notify('success', payload?.message || 'Sesion de lector cerrada.');
            } catch {
                notify('error', 'Error de conexion cerrando la sesion de lector.');
                setLinkScannerStatus('Error de conexion cerrando la sesion.', 'danger');
            } finally {
                await refreshRemoteLinkStatus(true);
                setLinkScannerLoading(false);
            }
        };

        const copyRemoteLinkUrl = async () => {
            const url = linkScannerUi.url instanceof HTMLInputElement
                ? String(linkScannerUi.url.value || '').trim()
                : '';
            if (url === '') {
                notify('warning', 'No hay URL de enlace para copiar.');
                return;
            }
            try {
                await navigator.clipboard.writeText(url);
                notify('success', 'Enlace copiado al portapapeles.');
            } catch {
                notify('error', 'No se pudo copiar el enlace.');
            }
        };

        const isSecureExitShortcut = (event) => {
            if (!event.ctrlKey || !event.shiftKey || event.altKey || event.metaKey) return false;
            return String(event.key || '').toLowerCase() === 'x';
        };

        const openSecureExitModal = () => {
            if (!(exitAuthForm.password instanceof HTMLInputElement)) return;
            exitAuthForm.password.value = '';
            state.scannerTarget = 'exit-admin';
            exitAuthModal?.show();
            window.setTimeout(() => exitAuthForm.password?.focus(), 120);
        };

        const openScannerFor = (target = 'product') => {
            state.scannerTarget = String(target || 'product');
            scannerModal?.show();
        };

        const authorizeSecureExit = async (adminPassword = '') => {
            if (urls.secureExit === '') {
                notify('error', 'No existe una ruta valida para salida segura del POS.');
                return { ok: false, redirectUrl: '' };
            }
            if (state.exitAuthorizing) return { ok: false, redirectUrl: '' };
            state.exitAuthorizing = true;
            if (exitAuthForm.submit instanceof HTMLButtonElement) {
                exitAuthForm.submit.disabled = true;
            }
            try {
                const response = await fetch(urls.secureExit, {
                    method: 'POST',
                    headers: buildJsonHeaders(true),
                    body: JSON.stringify({
                        admin_password: String(adminPassword || ''),
                        pos_equipo_token: ensureDeviceToken(),
                    }),
                });
                const body = await response.json().catch(() => ({}));
                if (!response.ok || body?.ok === false) {
                    if (body?.force_logout && String(body?.redirect_url || '').trim() !== '') {
                        notify('error', body?.message || 'Tu sesion POS fue cerrada por seguridad.');
                        window.setTimeout(() => {
                            window.location.href = String(body.redirect_url);
                        }, 200);
                        return { ok: false, redirectUrl: '' };
                    }
                    notify(response.status === 423 ? 'error' : 'warning', body?.message || 'No se autorizo la salida del panel POS.');
                    if (exitAuthForm.password instanceof HTMLInputElement) {
                        exitAuthForm.password.focus();
                        exitAuthForm.password.select();
                    }
                    return { ok: false, redirectUrl: '' };
                }

                notify('success', body?.message || 'Salida del panel autorizada.');
                const redirectUrl = String(body?.redirect_url || urls.dashboard || '/').trim();
                return {
                    ok: true,
                    redirectUrl: redirectUrl !== '' ? redirectUrl : '/',
                };
            } catch {
                notify('error', 'Error de conexion validando salida segura del POS.');
                return { ok: false, redirectUrl: '' };
            } finally {
                state.exitAuthorizing = false;
                if (exitAuthForm.submit instanceof HTMLButtonElement) {
                    exitAuthForm.submit.disabled = false;
                }
            }
        };

        const hasPendingSaleItems = () => state.cart.size > 0;

        const askExitDraftDecision = async () => {
            if (!hasPendingSaleItems()) return 'discard';

            const api = alerts();
            if (!api?.confirm) {
                const save = await confirmAction(
                    'Guardar borrador antes de salir',
                    'Hay productos cargados en la venta actual.',
                    'Guardar borrador'
                );
                return save ? 'save' : 'cancel';
            }

            const result = await api.confirm({
                icon: 'question',
                title: 'Hay productos en la venta',
                text: 'Deseas guardar el borrador antes de salir del panel?',
                showCancelButton: true,
                showDenyButton: true,
                confirmButtonText: 'Guardar borrador',
                denyButtonText: 'Salir sin guardar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#111827',
                denyButtonColor: '#f59e0b',
                cancelButtonColor: '#6b7280',
            });

            if (result?.isConfirmed) return 'save';
            if (result?.isDenied) return 'discard';
            return 'cancel';
        };

        const navigateOutOfPos = (redirectUrl = '') => {
            const target = String(redirectUrl || urls.dashboard || '/').trim();
            state.exitBypassNavigationGuard = true;
            window.location.href = target !== '' ? target : '/';
        };

        const resolveRateToVes = (currency, preferredRateId = null) => {
            const code = normalizeCurrency(currency);
            if (code === 'VES') return 1;
            const selectedRate = state.maps.rateById.get(Number(preferredRateId || 0));
            if (selectedRate) {
                if (selectedRate.moneda_origen === code && selectedRate.moneda_destino === 'VES') {
                    const selectedValue = roundMoney(selectedRate.valor);
                    return selectedValue > 0 ? selectedValue : null;
                }
                if (selectedRate.moneda_origen === 'VES' && selectedRate.moneda_destino === code && selectedRate.valor > 0) {
                    const inverse = roundMoney(1 / selectedRate.valor);
                    return inverse > 0 ? inverse : null;
                }
            }
            const fallback = state.maps.rateToVes.get(code);
            if (typeof fallback !== 'number' || fallback <= 0) return null;
            const normalizedFallback = roundMoney(fallback);
            return normalizedFallback > 0 ? normalizedFallback : null;
        };

        const convertAmount = (value, fromCurrency, toCurrency, preferredRateId = null) => {
            const from = normalizeCurrency(fromCurrency);
            const to = normalizeCurrency(toCurrency);
            const amount = toNumber(value, 0);
            if (from === to) return amount;
            const fromToVes = resolveRateToVes(from, preferredRateId);
            const toToVes = resolveRateToVes(to, preferredRateId);
            if (fromToVes === null || toToVes === null || toToVes <= 0) return null;
            return roundMoney(amount * (fromToVes / toToVes));
        };

        const getTaxPct = (taxId) => {
            const row = state.maps.taxById.get(Number(taxId || 0));
            return row ? toNumber(row.porcentaje, 0) : 0;
        };

        const resolveLineAmounts = (line) => {
            const qty = normalizeQtyByUnit(line?.cantidad, line?.unidad || 'UND', 1);
            const unit = Math.max(0, toNumber(line?.precio_unitario, 0));
            const taxOverride = Math.max(0, toNumber(line?.impuesto_pct_override, 0));
            const taxPct = taxOverride > 0 ? taxOverride : Math.max(0, getTaxPct(line?.impuesto_id));
            const totalInclRaw = Number(formatDecimal(qty * unit, 4, false));
            if (taxPct <= 0) {
                return {
                    qty,
                    unit,
                    taxPct: 0,
                    totalIncl: Number(formatDecimal(totalInclRaw, 2, false)),
                    base: totalInclRaw,
                    tax: 0,
                };
            }
            const divider = 1 + (taxPct / 100);
            const base = Number(formatDecimal(totalInclRaw / divider, 4, false));
            const tax = Number(formatDecimal(totalInclRaw - base, 4, false));
            const totalIncl = Number(formatDecimal(totalInclRaw, 2, false));
            return {
                qty,
                unit,
                taxPct,
                totalIncl,
                base,
                tax,
            };
        };

        const normalizeUnitCode = (value, fallback = 'UND') => {
            const raw = String(value || '').trim().toUpperCase();
            return raw !== '' ? raw : String(fallback || 'UND').trim().toUpperCase();
        };

        const getUnitMeta = (unitCode) => {
            const code = normalizeUnitCode(unitCode);
            const mapped = state.maps.unitByCode.get(code);
            if (mapped) {
                return {
                    code,
                    label: String(mapped.label || code),
                    allowDecimal: Boolean(mapped.allowDecimal),
                };
            }
            return {
                code,
                label: code,
                allowDecimal: false,
            };
        };

        const getQtyStep = (unitCode) => (getUnitMeta(unitCode).allowDecimal ? 0.0001 : 1);

        const normalizeQtyByUnit = (rawQty, unitCode, fallback = 1) => {
            const step = getQtyStep(unitCode);
            const qtyRaw = toNumber(rawQty, fallback);
            if (step >= 1) {
                return Math.max(1, Math.round(qtyRaw));
            }
            return Number(formatDecimal(Math.max(0.0001, qtyRaw), 4, false));
        };

        const normalizeStockByUnit = (rawStock, unitCode) => {
            const step = getQtyStep(unitCode);
            const stock = Math.max(0, toNumber(rawStock, 0));
            if (step >= 1) {
                return Math.max(0, Math.floor(stock + 0.0001));
            }
            return Number(formatDecimal(stock, 4, false));
        };

        const productPriceInVes = (product) => {
            const converted = convertAmount(product.precio_base, product.moneda, 'VES', getCurrentRateId());
            return converted === null ? 0 : converted;
        };

        const isComponentDrivenProductForStock = (product) => {
            if (!product || String(product.tipo_producto || '').trim().toLowerCase() !== 'compuesto') {
                return false;
            }
            const mode = String(product.modo_composicion || '').trim().toLowerCase();
            return mode === '' || mode === 'descontar_componentes' || mode === 'stock_propio';
        };

        const buildCartDemandByProduct = (excludeLineKey = null) => {
            const demandByProduct = new Map();
            state.cart.forEach((line) => {
                if (String(line?.tipo_linea || '') !== 'producto') return;
                const lineKey = String(line?.key || '');
                if (excludeLineKey !== null && lineKey === String(excludeLineKey)) return;

                const productId = Number(line?.item_id || 0);
                if (productId <= 0) return;
                const product = state.maps.productById.get(productId);
                const unitCode = normalizeUnitCode(line?.unidad || product?.unidad || 'UND');
                const qty = Math.max(0, normalizeQtyByUnit(line?.cantidad, unitCode, 1));
                if (qty <= 0) return;

                if (isComponentDrivenProductForStock(product)) {
                    const components = Array.isArray(product?.componentes) ? product.componentes : [];
                    if (!components.length) return;
                    components.forEach((component) => {
                        const componentId = Number(component?.producto_id || 0);
                        const requiredPerUnit = Math.max(0, toNumber(component?.cantidad_requerida, 0));
                        if (componentId <= 0 || requiredPerUnit <= 0) return;
                        const requiredTotal = Number(formatDecimal(qty * requiredPerUnit, 4, false));
                        if (requiredTotal <= 0) return;
                        demandByProduct.set(
                            componentId,
                            Number(formatDecimal(Math.max(0, toNumber(demandByProduct.get(componentId), 0)) + requiredTotal, 4, false))
                        );
                    });
                    return;
                }

                demandByProduct.set(
                    productId,
                    Number(formatDecimal(Math.max(0, toNumber(demandByProduct.get(productId), 0)) + qty, 4, false))
                );
            });

            return demandByProduct;
        };

        const getReservedQtyInCart = (productId, excludeLineKey = null, demandMap = null) => {
            const id = Number(productId || 0);
            if (id <= 0) return 0;
            const source = demandMap instanceof Map ? demandMap : buildCartDemandByProduct(excludeLineKey);
            return Math.max(0, toNumber(source.get(id), 0));
        };

        const getVisibleStockForProduct = (product, excludeLineKey = null, demandMap = null) => {
            if (!product) return 0;
            const source = demandMap instanceof Map ? demandMap : buildCartDemandByProduct(excludeLineKey);
            const unitCode = normalizeUnitCode(product?.unidad || 'UND');
            const unitStep = getQtyStep(unitCode);

            if (isComponentDrivenProductForStock(product)) {
                const components = Array.isArray(product?.componentes) ? product.componentes : [];
                if (!components.length) return 0;

                let maxUnits = null;
                components.forEach((component) => {
                    const componentId = Number(component?.producto_id || 0);
                    const requiredPerUnit = Math.max(0, toNumber(component?.cantidad_requerida, 0));
                    if (componentId <= 0 || requiredPerUnit <= 0) return;
                    const componentProduct = state.maps.productById.get(componentId);
                    const componentUnit = normalizeUnitCode(componentProduct?.unidad || 'UND');
                    const componentAvailable = normalizeStockByUnit(componentProduct?.stock_disponible, componentUnit);
                    const componentDemand = Math.max(0, toNumber(source.get(componentId), 0));
                    const componentRemaining = Math.max(0, componentAvailable - componentDemand);
                    const unitsByComponent = Number(formatDecimal(componentRemaining / requiredPerUnit, 4, false));
                    maxUnits = maxUnits === null ? unitsByComponent : Math.min(maxUnits, unitsByComponent);
                });

                const composedAvailable = Math.max(0, toNumber(maxUnits, 0));
                if (unitStep >= 1) {
                    return Math.max(0, Math.floor(composedAvailable + 0.0001));
                }
                return Number(formatDecimal(composedAvailable, 4, false));
            }

            const available = normalizeStockByUnit(product?.stock_disponible, unitCode);
            const inCart = getReservedQtyInCart(product?.id, excludeLineKey, source);
            const remaining = Math.max(0, available - inCart);
            if (unitStep >= 1) {
                return Math.max(0, Math.floor(remaining + 0.0001));
            }
            return Number(formatDecimal(remaining, 4, false));
        };

        const getProductStockState = (product, demandMap = null) => {
            const stock = getVisibleStockForProduct(product, null, demandMap);
            const stockMin = Math.max(0, toNumber(product?.stock_min, 0));
            if (stock <= 0) return 'out';
            if (stockMin > 0 && stock <= stockMin) return 'low';
            return 'ok';
        };

        const getProductStockClasses = (product, demandMap = null) => {
            const status = getProductStockState(product, demandMap);
            if (status === 'out') return 'is-stock-out';
            if (status === 'low') return 'is-stock-low';
            return '';
        };

        const filteredProducts = () => {
            let rows = Array.from(state.maps.productById.values());
            const query = String(state.search || '').trim().toLowerCase();
            if (query !== '') rows = rows.filter((product) => product.searchIndex.includes(query));
            const category = Number(state.category || 0);
            if (category > 0) rows = rows.filter((product) => Number(product.categoria_id || 0) === category);
            return rows;
        };

        const renderProducts = () => {
            if (!(ui.productsWrap instanceof HTMLElement)) return;
            const activeElement = document.activeElement instanceof Element ? document.activeElement : null;
            const focusedCardBefore = activeElement?.closest('.ventas-pos-product-card[data-product-id]');
            const focusedProductId = focusedCardBefore instanceof HTMLElement
                ? Number(focusedCardBefore.dataset.productId || 0)
                : 0;

            const allowedViews = ['grid-lg', 'grid-sm', 'list'];
            if (!allowedViews.includes(state.viewMode)) state.viewMode = 'grid-lg';
            ui.productsWrap.dataset.viewMode = state.viewMode;
            const rows = filteredProducts();
            const demandMap = buildCartDemandByProduct();
            if (!rows.length) {
                ui.productsWrap.innerHTML = '<div class=\"ventas-pos-empty\">No hay productos para mostrar.</div>';
                return;
            }
            ui.productsWrap.innerHTML = rows.map((product) => {
                const priceVesIncl = Math.max(0, productPriceInVes(product));
                const priceUsdIncl = convertAmount(priceVesIncl, 'VES', 'USD', getCurrentRateId());
                const priceUsdLabel = priceUsdIncl === null ? 'Sin tasa' : formatDecimal(priceUsdIncl, 2, true);
                const visibleStock = getVisibleStockForProduct(product, null, demandMap);
                const stockClass = getProductStockClasses(product, demandMap);
                const stockState = getProductStockState(product, demandMap);
                const stockText = stockState === 'out'
                    ? 'Sin stock'
                    : stockState === 'low'
                        ? `Bajo minimo (${formatDecimal(product.stock_min, 4, true)})`
                        : 'Disponible';
                const image = product.imagen_url
                    ? `<img src=\"${e(product.imagen_url)}\" alt=\"${e(product.nombre)}\" loading=\"lazy\">`
                    : '<div class=\"ventas-pos-product-image-fallback\"><i class=\"bi bi-image\"></i></div>';
                const code = product.codigo_barras || product.codigo_qr
                    ? `<span class=\"ventas-pos-product-code\">Barras/QR: ${e(product.codigo_barras || product.codigo_qr)}</span>`
                    : '';
                if (state.viewMode === 'list') {
                    return `
                        <article class=\"ventas-pos-product-card is-list ${stockClass}\" data-product-id=\"${product.id}\" tabindex=\"0\" role=\"button\" aria-label=\"Agregar ${e(product.nombre)}\">
                            <div class=\"ventas-pos-product-list-main\">
                                <span class=\"ventas-pos-product-inline ventas-pos-product-inline-title\">${e(product.nombre)}</span>
                                <span class=\"ventas-pos-product-inline\">${e(product.sku || 'SIN-SKU')}</span>
                                <span class=\"ventas-pos-product-inline\">VES ${e(formatDecimal(priceVesIncl, 2, true))} (IVA incl.)</span>
                                <span class=\"ventas-pos-product-inline\">USD ${e(priceUsdLabel)}</span>
                                <span class=\"ventas-pos-product-inline js-pos-product-stock-label ${stockState === 'out' ? 'is-danger' : stockState === 'low' ? 'is-warning' : ''}\">Disp: ${e(formatDecimal(visibleStock, 4, true))}</span>
                            </div>
                            <div class=\"ventas-pos-product-list-actions\">
                                <button type=\"button\" class=\"btn page-btn-soft btn-icon-only js-pos-product-image-preview\" data-product-id=\"${product.id}\" title=\"Ver imagen completa\" aria-label=\"Ver imagen completa\" tabindex=\"-1\">
                                    <i class=\"bi bi-arrows-angle-expand\"></i>
                                </button>
                            </div>
                        </article>
                    `;
                }
                return `
                    <article class=\"ventas-pos-product-card ${stockClass}\" data-product-id=\"${product.id}\" tabindex=\"0\" role=\"button\" aria-label=\"Agregar ${e(product.nombre)}\">
                        <div class=\"ventas-pos-product-image\">${image}</div>
                        <div class=\"ventas-pos-product-info\">
                            <p class=\"ventas-pos-product-title\">${e(product.nombre)}</p>
                            <p class=\"ventas-pos-product-sku\">${e(product.sku || 'SIN-SKU')}</p>
                            <p class=\"ventas-pos-product-price\">VES ${e(formatDecimal(priceVesIncl, 2, true))} <small>(IVA incl.)</small></p>
                            <p class=\"ventas-pos-product-price-origin\">USD ${e(priceUsdLabel)}</p>
                            <p class=\"ventas-pos-product-stock js-pos-product-stock-label ${stockState === 'out' ? 'is-danger' : stockState === 'low' ? 'is-warning' : ''}\">Stock: ${e(formatDecimal(visibleStock, 4, true))} | ${e(stockText)}</p>
                            <div class=\"ventas-pos-product-meta\">${product.categoria_nombre ? `<span class=\"ventas-pos-product-chip\">${e(product.categoria_nombre)}</span>` : ''}${code}</div>
                        </div>
                        <button type=\"button\" class=\"btn page-btn-soft btn-icon-only js-pos-product-image-preview ventas-pos-product-preview-btn\" data-product-id=\"${product.id}\" title=\"Ver imagen completa\" aria-label=\"Ver imagen completa\" tabindex=\"-1\">
                            <i class=\"bi bi-arrows-angle-expand\"></i>
                        </button>
                    </article>
                `;
            }).join('');

            if (focusedProductId > 0) {
                const nextFocus = ui.productsWrap.querySelector(`.ventas-pos-product-card[data-product-id="${focusedProductId}"]`);
                if (nextFocus instanceof HTMLElement) {
                    nextFocus.focus({ preventScroll: true });
                }
            }
        };

        const refreshRenderedProductStockState = () => {
            if (!(ui.productsWrap instanceof HTMLElement)) return;
            const cards = Array.from(ui.productsWrap.querySelectorAll('.ventas-pos-product-card[data-product-id]'));
            if (!cards.length) return;
            const demandMap = buildCartDemandByProduct();

            cards.forEach((card) => {
                if (!(card instanceof HTMLElement)) return;
                const productId = Number(card.dataset.productId || 0);
                if (productId <= 0) return;
                const product = state.maps.productById.get(productId);
                if (!product) return;

                const visibleStock = getVisibleStockForProduct(product, null, demandMap);
                const stockState = getProductStockState(product, demandMap);
                card.classList.remove('is-stock-out', 'is-stock-low');
                if (stockState === 'out') {
                    card.classList.add('is-stock-out');
                } else if (stockState === 'low') {
                    card.classList.add('is-stock-low');
                }

                const stockLabel = card.querySelector('.js-pos-product-stock-label');
                if (!(stockLabel instanceof HTMLElement)) return;
                stockLabel.classList.remove('is-danger', 'is-warning');
                if (stockState === 'out') {
                    stockLabel.classList.add('is-danger');
                } else if (stockState === 'low') {
                    stockLabel.classList.add('is-warning');
                }

                if (card.classList.contains('is-list')) {
                    stockLabel.textContent = `Disp: ${formatDecimal(visibleStock, 4, true)}`;
                    return;
                }

                const stockText = stockState === 'out'
                    ? 'Sin stock'
                    : stockState === 'low'
                        ? `Bajo minimo (${formatDecimal(product?.stock_min, 4, true)})`
                        : 'Disponible';
                stockLabel.textContent = `Stock: ${formatDecimal(visibleStock, 4, true)} | ${stockText}`;
            });
        };

        const renderScannerCartSummary = () => {
            if (!(scanner.cartList instanceof HTMLElement)) return;
            const rows = Array.from(state.cart.values()).filter((line) => String(line?.tipo_linea || '') === 'producto');
            if (scanner.cartCount instanceof HTMLElement) {
                const totalQty = rows.reduce((acc, line) => acc + Math.max(0, toNumber(line?.cantidad, 0)), 0);
                scanner.cartCount.textContent = formatDecimal(totalQty, 2, true);
            }
            if (!rows.length) {
                scanner.cartList.innerHTML = '<div class=\"ventas-pos-empty\">Sin productos escaneados.</div>';
                return;
            }
            scanner.cartList.innerHTML = rows.map((line) => {
                const unitCode = normalizeUnitCode(line.unidad || 'UND');
                const unitMeta = getUnitMeta(unitCode);
                const qtyDecimals = unitMeta.allowDecimal ? 4 : 0;
                const amounts = resolveLineAmounts(line);
                const qty = amounts.qty;
                const totalVes = amounts.totalIncl;
                const baseCurrency = normalizeCurrency(line.base_currency || 'VES');
                const totalBase = qty * Math.max(0, toNumber(line.base_price, 0));
                return `
                    <article class=\"pos-scanner-line\" data-line-key=\"${e(String(line.key || ''))}\">
                        <div class=\"pos-scanner-line-main\">
                            <p class=\"pos-scanner-line-name\">${e(String(line.descripcion || 'Producto'))}</p>
                            <small class=\"pos-scanner-line-meta\">Cant: ${e(formatDecimal(qty, qtyDecimals, true))} ${e(unitMeta.code)}</small>
                            <small class=\"pos-scanner-line-meta\">${e(baseCurrency)} ${e(formatDecimal(totalBase, 2, true))} | VES ${e(formatDecimal(totalVes, 2, true))}</small>
                        </div>
                        <button type=\"button\" class=\"btn page-btn-soft btn-icon-only js-pos-scanner-line-minus\" data-line-key=\"${e(String(line.key || ''))}\" title=\"Restar una unidad\" aria-label=\"Restar una unidad\">
                            <i class=\"bi bi-dash-lg\"></i>
                        </button>
                    </article>
                `;
            }).join('');
        };

        const renderCart = () => {
            if (!(ui.lines instanceof HTMLElement) || !(ui.linesCount instanceof HTMLElement)) return;
            const rows = Array.from(state.cart.values());
            if (!rows.length) {
                ui.lines.innerHTML = '<div class=\"ventas-pos-empty\">Sin productos en el ticket.</div>';
                ui.linesCount.textContent = '0 items';
                renderScannerCartSummary();
                return;
            }
            ui.lines.innerHTML = rows.map((line, index) => {
                const unitCode = normalizeUnitCode(line.unidad || 'UND');
                const unitMeta = getUnitMeta(unitCode);
                const amounts = resolveLineAmounts(line);
                const qty = amounts.qty;
                const qtyStep = getQtyStep(unitCode);
                const qtyMin = qtyStep >= 1 ? 1 : 0.0001;
                const qtyDecimals = qtyStep >= 1 ? 0 : 4;
                const unit = amounts.unit;
                const taxPct = amounts.taxPct;
                const total = amounts.totalIncl;
                const isProductLine = String(line.tipo_linea || 'producto') === 'producto';
                const lineProduct = isProductLine
                    ? state.maps.productById.get(Number(line.item_id || 0))
                    : null;
                const stockVisible = isProductLine && lineProduct
                    ? getVisibleStockForProduct(lineProduct)
                    : Math.max(0, toNumber(line.stock_disponible, 0));
                const stockMaxForLine = isProductLine && lineProduct
                    ? getVisibleStockForProduct(lineProduct, line.key)
                    : Math.max(0, toNumber(line.stock_disponible, 0));
                const stockAllowedRaw = Math.max(stockMaxForLine, qty);
                const stockAllowed = qtyStep >= 1
                    ? Math.max(0, Math.floor(stockAllowedRaw + 0.0001))
                    : stockAllowedRaw;
                const skuLabel = String(line.sku || '').trim() !== '' ? String(line.sku || '').trim() : 'Sin SKU';
                return `
                    <article class=\"ventas-pos-line\" data-line-key=\"${e(line.key)}\">
                        <div class=\"ventas-pos-line-top\">
                            <div class=\"ventas-pos-line-main\">
                                <div class=\"ventas-pos-line-head\">
                                    <span class=\"ventas-pos-line-index\">#${index + 1}</span>
                                    <p class=\"ventas-pos-line-title\">${e(line.descripcion || 'Item')}</p>
                                </div>
                                <p class=\"ventas-pos-line-meta\">${e(skuLabel)} | ${e(unitMeta.code)} | Disp: ${e(formatDecimal(stockVisible, qtyDecimals, true))} | IVA incl. ${e(formatDecimal(taxPct, 2, true))}%</p>
                            </div>
                            <button type=\"button\" class=\"btn page-btn-soft btn-icon-only js-pos-line-remove ventas-pos-line-remove-btn\" title=\"Eliminar\"><i class=\"bi bi-trash3\"></i></button>
                        </div>
                        <div class=\"ventas-pos-line-controls\">
                            <label class=\"ventas-pos-line-cell ventas-pos-line-cell-qty\"><span>Cant.</span><input type=\"number\" class=\"form-control js-pos-line-qty\" step=\"${e(formatDecimal(qtyStep, qtyDecimals, false))}\" min=\"${e(formatDecimal(qtyMin, qtyDecimals, false))}\" max=\"${e(formatDecimal(stockAllowed, qtyDecimals, false))}\" value=\"${e(formatDecimal(qty, qtyDecimals, false))}\"></label>
                            <div class=\"ventas-pos-line-cell ventas-pos-line-cell-unit is-readonly\"><span>P. unit.</span><strong>VES ${e(formatDecimal(unit, 2, true))}</strong></div>
                            <div class=\"ventas-pos-line-cell ventas-pos-line-cell-total is-readonly\"><span>Total</span><strong>VES ${e(formatDecimal(total, 2, true))}</strong></div>
                        </div>
                    </article>
                `;
            }).join('');
            const count = rows.reduce(
                (acc, line) => acc + normalizeQtyByUnit(line.cantidad, line.unidad || 'UND', 1),
                0
            );
            ui.linesCount.textContent = `${formatDecimal(count, 2, true)} items`;
            renderScannerCartSummary();
        };

        const renderMovementItems = (rows, emptyMessage, dataAttribute, removeClass) => {
            if (!Array.isArray(rows) || !rows.length) {
                return `<div class=\"ventas-pos-empty\">${e(emptyMessage)}</div>`;
            }

            return rows.map((payment) => {
                const icon = payment.icono_url
                    ? `<img src=\"${e(payment.icono_url)}\" alt=\"${e(payment.nombre)}\">`
                    : '<span class=\"ventas-pos-payment-icon-fallback\"><i class=\"bi bi-wallet2\"></i></span>';
                return `
                    <article class=\"ventas-pos-payment-item\" ${dataAttribute}=\"${payment.uid}\">
                        <div class=\"ventas-pos-payment-main\">
                            <span class=\"ventas-pos-payment-icon\">${icon}</span>
                            <div>
                                <p>${e(payment.nombre)}</p>
                                <small>${e(payment.moneda)} ${e(formatDecimal(payment.monto, 2, true))}</small>
                                <small>Eq. VES ${e(formatDecimal(payment.monto_convertido, 2, true))}</small>
                                ${payment.referencia ? `<small>Ref: ${e(payment.referencia)}</small>` : ''}
                            </div>
                        </div>
                        <button type=\"button\" class=\"btn page-btn-soft btn-icon-only ${removeClass}\" title=\"Quitar\"><i class=\"bi bi-x-lg\"></i></button>
                    </article>
                `;
            }).join('');
        };

        const renderPayments = () => {
            if (ui.paymentList instanceof HTMLElement) {
                ui.paymentList.innerHTML = renderMovementItems(
                    state.payments,
                    'No hay pagos registrados.',
                    'data-payment-id',
                    'js-pos-payment-remove'
                );
            }

            if (ui.changeList instanceof HTMLElement) {
                ui.changeList.innerHTML = renderMovementItems(
                    state.changes,
                    'No hay cambio asignado.',
                    'data-change-id',
                    'js-pos-change-remove'
                );
            }
        };

        const buildReservationItems = () => Array.from(state.cart.values())
            .filter((line) => String(line.tipo_linea || '') === 'producto' && Number(line.item_id || 0) > 0)
            .map((line) => ({
                producto_id: Number(line.item_id || 0),
                cantidad: formatDecimal(
                    normalizeQtyByUnit(line.cantidad, line.unidad || 'UND', 1),
                    getQtyStep(line.unidad || 'UND') >= 1 ? 0 : 4,
                    false
                ),
            }));

        const persistTicketBackup = () => {
            const payload = {
                reservation_token: ensureReservationToken(),
                active_draft_id: state.activeDraftId ? Number(state.activeDraftId) : null,
                active_web_cart_id: state.activeWebCartId ? Number(state.activeWebCartId) : null,
                active_web_cart_branch_id: state.activeWebCartBranchId ? Number(state.activeWebCartBranchId) : null,
                active_credit_id: state.activeCreditId ? Number(state.activeCreditId) : null,
                active_credit: state.activeCredit && typeof state.activeCredit === 'object'
                    ? {
                        ...state.activeCredit,
                    }
                    : null,
                draft_modal_tab: String(state.draftModalTab || 'drafts'),
                payment_mode: normalizePaymentMode(state.paymentMode || 'contado'),
                payment_context: String(state.paymentContext || 'sale'),
                customer_id: state.customerId ? Number(state.customerId) : null,
                doc_type: String(ui.docType?.value || 'ticket'),
                branch_id: Number(ui.branch?.value || 0) || null,
                sale_meta: {
                    documento_numero: state.saleMeta.documento_numero || null,
                    fecha_input: state.saleMeta.fecha_input || null,
                },
                cart: Array.from(state.cart.values()).map((line) => ({
                    key: String(line.key || ''),
                    tipo_linea: String(line.tipo_linea || 'producto'),
                    item_id: Number(line.item_id || 0),
                    sku: String(line.sku || ''),
                    descripcion: String(line.descripcion || ''),
                    unidad: normalizeUnitCode(line.unidad || 'UND'),
                    impuesto_id: line.impuesto_id !== null ? Number(line.impuesto_id) : null,
                    impuesto_pct_override: formatDecimal(Math.max(0, toNumber(line.impuesto_pct_override, 0)), 4, false),
                    base_price: formatDecimal(Math.max(0, toNumber(line.base_price, 0)), 4, false),
                    base_currency: normalizeCurrency(line.base_currency || 'VES'),
                    stock_disponible: formatDecimal(Math.max(0, toNumber(line.stock_disponible, 0)), 4, false),
                    stock_min: formatDecimal(Math.max(0, toNumber(line.stock_min, 0)), 4, false),
                    precio_unitario: formatDecimal(Math.max(0, toNumber(line.precio_unitario, 0)), 4, false),
                    cantidad: formatDecimal(
                        normalizeQtyByUnit(line.cantidad, line.unidad || 'UND', 1),
                        getQtyStep(line.unidad || 'UND') >= 1 ? 0 : 4,
                        false
                    ),
                    descuento: formatDecimal(Math.max(0, toNumber(line.descuento, 0)), 2, false),
                })),
                saved_at: new Date().toISOString(),
            };

            try {
                window.localStorage.setItem(draftStorageKey, JSON.stringify(payload));
            } catch {
                // Ignore.
            }
        };

        const clearTicketBackup = () => {
            try {
                window.localStorage.removeItem(draftStorageKey);
            } catch {
                // Ignore.
            }
        };

        const unlockDraftById = async (saleId, silent = false) => {
            const id = Number(saleId || 0);
            if (id <= 0 || urls.unlockTemplate === '') return true;
            const requestUrl = buildDraftUnlockUrl(id);
            if (requestUrl === '') return true;
            try {
                const response = await fetch(requestUrl, {
                    method: 'POST',
                    headers: buildJsonHeaders(true),
                    body: JSON.stringify({
                        pos_reserva_token: ensureReservationToken(),
                    }),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload?.ok === false) {
                    if (!silent) {
                        if (response.status === 423) {
                            notify('warning', payload?.message || 'El borrador esta siendo usado en otro dispositivo.');
                        } else {
                            notify('error', payload?.message || 'No se pudo liberar el borrador activo.');
                        }
                    }
                    return false;
                }
                return true;
            } catch {
                if (!silent) {
                    notify('error', 'Error de conexion liberando el borrador activo.');
                }
                return false;
            }
        };

        const clearWebCartContext = (resetReservationToken = false) => {
            state.activeWebCartId = null;
            state.activeWebCartBranchId = null;
            state.loadingWebCartId = null;
            state.syncingWebCart = false;
            state.webCartSyncPending = false;
            if (state.webCartSyncTimer) {
                window.clearTimeout(state.webCartSyncTimer);
                state.webCartSyncTimer = null;
            }
            if (resetReservationToken && Number(state.activeDraftId || 0) <= 0) {
                rotateReservationToken();
            }
            syncDraftPill();
        };

        const clearTicketAfterWebCartDetach = (resetReservationToken = true) => {
            paymentModal?.hide();
            state.cart = new Map();
            state.payments = [];
            state.changes = [];
            state.activeDraftId = null;
            state.activeCreditId = null;
            state.activeCredit = null;
            state.paymentContext = 'sale';
            state.paymentMode = 'contado';
            state.saleMeta.documento_numero = null;
            state.saleMeta.fecha_input = null;
            clearWebCartContext(resetReservationToken);
            setSelectedCustomer(null);
            state.disableReservationSync = false;
            renderCart();
            renderProducts();
            renderPayments();
            recalcTotals();
            updatePaymentContextUi();
            clearTicketBackup();
        };

        const releaseWebCartById = async (cartId, silent = false, resetReservationToken = true, branchIdOverride = null) => {
            const id = Number(cartId || 0);
            if (id <= 0 || urls.webCartsReleaseTemplate === '') {
                if (Number(state.activeWebCartId || 0) === id) {
                    clearWebCartContext(resetReservationToken);
                }
                return true;
            }
            const resolvedBranchId = Number(branchIdOverride || 0) > 0
                ? Number(branchIdOverride || 0)
                : Number(state.activeWebCartBranchId || 0);
            const requestUrl = appendBranchQuery(
                buildSaleUrl(urls.webCartsReleaseTemplate, id),
                resolvedBranchId
            );
            if (requestUrl === '') return true;

            try {
                const response = await fetch(requestUrl, {
                    method: 'POST',
                    headers: buildJsonHeaders(true),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload?.ok === false) {
                    const isLockedElsewhere = response.status === 423;
                    if (isLockedElsewhere && Number(state.activeWebCartId || 0) === id) {
                        clearTicketAfterWebCartDetach(resetReservationToken);
                        if (!silent) {
                            notify(
                                'warning',
                                payload?.message || 'El carrito activo estaba bloqueado en otra caja. Se limpio el panel local.'
                            );
                        }
                        return true;
                    }
                    if (!silent) {
                        const type = isLockedElsewhere ? 'warning' : 'error';
                        notify(type, payload?.message || 'No se pudo liberar el carrito web en POS.');
                    }
                    return false;
                }
                if (Number(state.activeWebCartId || 0) === id) {
                    clearTicketAfterWebCartDetach(resetReservationToken);
                }
                return true;
            } catch {
                if (!silent) {
                    notify('error', 'Error de conexion liberando el carrito web activo.');
                }
                return false;
            }
        };

        const releaseCreditById = async (creditId, silent = false, branchIdOverride = null) => {
            const id = Number(creditId || 0);
            if (id <= 0 || urls.creditReleaseTemplate === '') {
                if (Number(state.activeCreditId || 0) === id) {
                    clearCreditContext({
                        keepPaymentMode: false,
                        keepCustomer: false,
                        releaseRemote: false,
                        skipRemoteRelease: true,
                    });
                }
                return true;
            }
            const resolvedBranchId = Number(branchIdOverride || 0) > 0
                ? Number(branchIdOverride || 0)
                : Number(state.activeCredit?.sucursal_id || ui.branch?.value || 0);
            const requestUrl = appendBranchQuery(
                buildSaleUrl(urls.creditReleaseTemplate, id),
                resolvedBranchId
            );
            if (requestUrl === '') return true;

            try {
                const response = await fetch(requestUrl, {
                    method: 'POST',
                    headers: buildJsonHeaders(true),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload?.ok === false) {
                    const isLockedElsewhere = response.status === 423;
                    if (isLockedElsewhere && Number(state.activeCreditId || 0) === id) {
                        clearCreditContext({
                            keepPaymentMode: false,
                            keepCustomer: false,
                            releaseRemote: false,
                            skipRemoteRelease: true,
                        });
                    }
                    if (!silent) {
                        notify(
                            isLockedElsewhere ? 'warning' : 'error',
                            payload?.message || 'No se pudo liberar la cuenta a credito.'
                        );
                    }
                    return false;
                }
                if (Number(state.activeCreditId || 0) === id) {
                    clearCreditContext({
                        keepPaymentMode: false,
                        keepCustomer: false,
                        releaseRemote: false,
                        skipRemoteRelease: true,
                    });
                }
                return true;
            } catch {
                if (!silent) {
                    notify('error', 'Error de conexion liberando la cuenta a credito activa.');
                }
                return false;
            }
        };

        const restoreTicketBackup = () => {
            let raw = '';
            try {
                raw = String(window.localStorage.getItem(draftStorageKey) || '');
            } catch {
                raw = '';
            }
            if (raw.trim() === '') return false;

            let parsed = null;
            try {
                parsed = JSON.parse(raw);
            } catch {
                parsed = null;
            }
            if (!parsed || typeof parsed !== 'object') return false;

            const token = String(parsed.reservation_token || '').trim();
            if (/^[A-Za-z0-9._:-]{16,64}$/.test(token)) {
                state.reservationToken = token;
                try {
                    window.localStorage.setItem(reservationStorageKey, token);
                } catch {
                    // Ignore.
                }
            }

            const restoredCredit = normalizeCreditSnapshot(parsed?.active_credit || null);
            const restoredCreditId = Number(parsed.active_credit_id || restoredCredit?.id || 0);
            const hasCreditBackup = restoredCreditId > 0 && restoredCredit !== null;
            const cartRows = Array.isArray(parsed.cart) ? parsed.cart : [];
            if (!cartRows.length && !hasCreditBackup) return false;

            state.cart = new Map();
            if (cartRows.length) {
                cartRows.forEach((row) => {
                    const itemId = Number(row?.item_id || row?.producto_id || 0);
                    const lineType = String(row?.tipo_linea || 'producto') === 'servicio' ? 'servicio' : 'producto';
                    if (itemId <= 0) return;
                    const lineKey = buildCartLineKey(lineType, itemId);

                    const product = lineType === 'producto' ? state.maps.productById.get(itemId) : null;
                    const unitCode = lineType === 'producto'
                        ? normalizeUnitCode(product?.unidad || row?.unidad || 'UND')
                        : 'SERV';
                    const unitMeta = getUnitMeta(unitCode);
                    const incoming = {
                        key: lineKey,
                        tipo_linea: lineType,
                        item_id: itemId,
                        sku: String(row?.sku || product?.sku || ''),
                        descripcion: String(row?.descripcion || product?.nombre || 'Item'),
                        impuesto_id: row?.impuesto_id !== null && row?.impuesto_id !== undefined ? Number(row.impuesto_id) : null,
                        impuesto_pct_override: Math.max(0, toNumber(row?.impuesto_pct_override, 0)),
                        base_price: toNumber(row?.base_price, toNumber(product?.precio_base, 0)),
                        base_currency: normalizeCurrency(row?.base_currency || product?.moneda || 'VES'),
                        stock_disponible: toNumber(product?.stock_disponible, row?.stock_disponible),
                        stock_min: toNumber(product?.stock_min, row?.stock_min),
                        precio_unitario: toNumber(row?.precio_unitario, 0),
                        unidad: unitMeta.code,
                        unidad_label: unitMeta.label,
                        unidad_decimal: unitMeta.allowDecimal,
                        cantidad: normalizeQtyByUnit(row?.cantidad, unitMeta.code, 1),
                        descuento: Math.max(0, toNumber(row?.descuento, 0)),
                    };
                    const existing = state.cart.get(lineKey);
                    if (existing) {
                        existing.cantidad = normalizeQtyByUnit(
                            Math.max(0, toNumber(existing.cantidad, 0)) + Math.max(0, toNumber(incoming.cantidad, 0)),
                            unitMeta.code,
                            1
                        );
                        existing.descuento = Math.max(0, toNumber(existing.descuento, 0)) + Math.max(0, toNumber(incoming.descuento, 0));
                        existing.precio_unitario = Math.max(0, toNumber(incoming.precio_unitario, existing.precio_unitario));
                        existing.unidad = unitMeta.code;
                        existing.unidad_label = unitMeta.label;
                        existing.unidad_decimal = unitMeta.allowDecimal;
                        state.cart.set(lineKey, existing);
                    } else {
                        state.cart.set(lineKey, incoming);
                    }
                });
            }
            if (!state.cart.size && !hasCreditBackup) return false;

            state.activeDraftId = parsed.active_draft_id ? Number(parsed.active_draft_id) : null;
            state.activeWebCartId = parsed.active_web_cart_id ? Number(parsed.active_web_cart_id) : null;
            state.activeWebCartBranchId = parsed.active_web_cart_branch_id ? Number(parsed.active_web_cart_branch_id) : null;
            state.activeCreditId = hasCreditBackup ? restoredCreditId : null;
            state.activeCredit = hasCreditBackup ? restoredCredit : null;
            {
                const rawTab = String(parsed.draft_modal_tab || 'drafts').trim().toLowerCase();
                state.draftModalTab = ['drafts', 'web', 'credits'].includes(rawTab) ? rawTab : 'drafts';
            }
            state.paymentMode = normalizePaymentMode(parsed.payment_mode || 'contado');
            {
                const rawContext = String(parsed.payment_context || 'sale').trim().toLowerCase();
                state.paymentContext = rawContext === 'credit_abono' && hasCreditBackup ? 'credit_abono' : 'sale';
            }
            state.customerId = state.paymentContext === 'credit_abono'
                ? (state.activeCredit?.cliente_id || null)
                : (parsed.customer_id ? Number(parsed.customer_id) : null);
            state.saleMeta.documento_numero = String(parsed?.sale_meta?.documento_numero || '').trim() || null;
            state.saleMeta.fecha_input = String(parsed?.sale_meta?.fecha_input || '').trim() || null;

            if (ui.docType instanceof HTMLSelectElement && parsed.doc_type) {
                ui.docType.value = String(parsed.doc_type);
            }
            if (ui.branch instanceof HTMLSelectElement && Number(parsed.branch_id || 0) > 0) {
                ui.branch.value = String(Number(parsed.branch_id));
            }

            setSelectedCustomer(state.customerId);

            if (state.paymentContext === 'credit_abono' && state.activeCredit) {
                return applyCreditContext(state.activeCredit, { openPaymentModal: false });
            }

            renderCart();
            renderProducts();
            renderPayments();
            recalcTotals();
            syncDraftPill();
            updatePaymentContextUi();
            return true;
        };

        const syncReservationsNow = async () => {
            if (state.authLost) return;
            if (isAuthRecoveryActive()) return;
            if (state.disableReservationSync || urls.reservasSync === '') {
                state.reservationsSyncPending = false;
                return;
            }
            if (state.syncingReservations) {
                state.reservationsSyncPending = true;
                return;
            }
            state.syncingReservations = true;
            state.reservationsSyncPending = false;
            try {
                const payload = {
                    venta_id: state.activeDraftId ? Number(state.activeDraftId) : null,
                    items: buildReservationItems(),
                    pos_reserva_token: ensureReservationToken(),
                };
                const response = await fetch(urls.reservasSync, {
                    method: 'POST',
                    headers: buildJsonHeaders(true),
                    body: JSON.stringify(payload),
                });
                const body = await response.json().catch(() => ({}));
                if (response.status === 401) {
                    handleBackgroundUnauthorizedSession(body?.message || 'Sesion expirada al sincronizar reservas.', 'reservas-sync');
                    return;
                }
                resetBackgroundUnauthorizedGuard();
                if (!response.ok || body?.ok === false) {
                    if (response.status === 423) {
                        state.disableReservationSync = true;
                        notify('error', body?.message || 'Este borrador esta bloqueado en otro dispositivo.');
                    } else if (response.status === 422 || response.status === 409) {
                        notify('warning', body?.message || 'No se pudo reservar el stock en vivo.');
                    } else {
                        notify('error', body?.message || 'No se pudo sincronizar la reserva de stock.');
                    }
                }
            } catch {
                // Keep silent to avoid noise in rapid changes.
            } finally {
                state.syncingReservations = false;
                if (state.reservationsSyncPending && !state.disableReservationSync && urls.reservasSync !== '') {
                    window.setTimeout(() => {
                        syncReservationsNow();
                    }, 70);
                }
            }
        };

        const syncActiveWebCartNow = async () => {
            if (state.authLost) return;
            if (isAuthRecoveryActive()) return;
            const webCartId = Number(state.activeWebCartId || 0);
            if (webCartId <= 0 || urls.webCartsSyncTemplate === '') {
                state.webCartSyncPending = false;
                return;
            }
            if (state.syncingWebCart) {
                state.webCartSyncPending = true;
                return;
            }
            state.syncingWebCart = true;
            state.webCartSyncPending = false;

            const requestUrl = appendBranchQuery(
                buildSaleUrl(urls.webCartsSyncTemplate, webCartId),
                Number(state.activeWebCartBranchId || 0)
            );
            if (requestUrl === '') {
                state.syncingWebCart = false;
                return;
            }

            try {
                const response = await fetch(requestUrl, {
                    method: 'PUT',
                    headers: buildJsonHeaders(true),
                    body: JSON.stringify({
                        items: buildReservationItems(),
                    }),
                });
                const payload = await response.json().catch(() => ({}));
                if (response.status === 401) {
                    handleBackgroundUnauthorizedSession(payload?.message || 'Sesion expirada al sincronizar carrito web.', 'web-cart-sync');
                    return;
                }
                if (!response.ok || payload?.ok === false) {
                    if (response.status === 404 || response.status === 409 || response.status === 423) {
                        notify('warning', payload?.message || 'El carrito web ya no esta disponible en esta caja.');
                        clearWebCartContext(true);
                        renderWebCartRows(state.webCarts.filter((row) => Number(row?.id || 0) !== webCartId));
                    } else if (response.status !== 422) {
                        notify('error', payload?.message || 'No se pudo sincronizar el carrito web activo.');
                    }
                }
            } catch {
                // Keep silent for rapid cart edits.
            } finally {
                state.syncingWebCart = false;
                if (state.webCartSyncPending && Number(state.activeWebCartId || 0) > 0) {
                    window.setTimeout(() => {
                        syncActiveWebCartNow();
                    }, 120);
                }
            }
        };

        const scheduleActiveWebCartSync = (delay = 220) => {
            if (state.authLost) return;
            if (isAuthRecoveryActive()) return;
            if (Number(state.activeWebCartId || 0) <= 0 || urls.webCartsSyncTemplate === '') return;
            state.webCartSyncPending = true;
            if (state.webCartSyncTimer) {
                window.clearTimeout(state.webCartSyncTimer);
            }
            state.webCartSyncTimer = window.setTimeout(() => {
                syncActiveWebCartNow();
            }, Math.max(90, Number(delay) || 220));
        };

        const scheduleReservationSync = (delay = 220) => {
            if (state.authLost) return;
            if (isAuthRecoveryActive()) return;
            if (state.disableReservationSync || urls.reservasSync === '') return;
            persistTicketBackup();
            state.reservationsSyncPending = true;
            if (state.reservationsSyncTimer) {
                window.clearTimeout(state.reservationsSyncTimer);
            }
            state.reservationsSyncTimer = window.setTimeout(() => {
                syncReservationsNow();
            }, Math.max(80, Number(delay) || 220));
            scheduleActiveWebCartSync(delay);
        };

        const shouldKeepReservationsOnExit = () => Number(state.activeDraftId || 0) > 0;

        const persistTicketStateOnExit = () => {
            if (state.cart.size > 0 || shouldKeepReservationsOnExit()) {
                persistTicketBackup();
            } else {
                clearTicketBackup();
            }
        };

        const releaseLiveReservationsOnExit = () => {
            if (urls.reservasSync === '' || state.disableReservationSync) return;
            if (shouldKeepReservationsOnExit()) return;
            const reservationToken = ensureReservationToken();
            if (reservationToken === '') return;

            const requestUrlObject = new URL(urls.reservasSync, window.location.href);
            requestUrlObject.searchParams.set('pos_reserva_token', reservationToken);
            const requestUrl = requestUrlObject.toString();

            const formData = new FormData();
            formData.append('_token', csrfToken);
            formData.append('pos_reserva_token', reservationToken);
            formData.append('venta_id', '');
            const bodyParams = new URLSearchParams();
            bodyParams.set('_token', csrfToken);
            bodyParams.set('pos_reserva_token', reservationToken);
            bodyParams.set('venta_id', '');

            let beaconSent = false;
            try {
                if (typeof navigator.sendBeacon === 'function') {
                    beaconSent = navigator.sendBeacon(requestUrl, formData);
                }
            } catch {
                beaconSent = false;
            }
            if (beaconSent) return;

            fetch(requestUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: bodyParams.toString(),
                keepalive: true,
            }).catch(() => {
                // Ignore network failures while leaving the page.
            });
        };

        const releaseWebCartOnExit = () => {
            const webCartId = Number(state.activeWebCartId || 0);
            if (webCartId <= 0 || urls.webCartsReleaseTemplate === '') return;

            const requestUrl = appendBranchQuery(
                buildSaleUrl(urls.webCartsReleaseTemplate, webCartId),
                Number(state.activeWebCartBranchId || 0)
            );
            if (requestUrl === '') return;

            const reservationToken = ensureReservationToken();
            const deviceToken = ensureDeviceToken();
            const formData = new FormData();
            formData.append('_token', csrfToken);
            formData.append('pos_reserva_token', reservationToken);
            formData.append('pos_equipo_token', deviceToken);
            const bodyParams = new URLSearchParams();
            bodyParams.set('_token', csrfToken);
            bodyParams.set('pos_reserva_token', reservationToken);
            bodyParams.set('pos_equipo_token', deviceToken);

            let beaconSent = false;
            try {
                if (typeof navigator.sendBeacon === 'function') {
                    beaconSent = navigator.sendBeacon(requestUrl, formData);
                }
            } catch {
                beaconSent = false;
            }
            if (beaconSent) return;

            fetch(requestUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-POS-RESERVA': reservationToken,
                    'X-POS-EQUIPO': deviceToken,
                },
                body: bodyParams.toString(),
                keepalive: true,
            }).catch(() => {
                // Ignore network failures while leaving the page.
            });
        };

        const flushPosStateOnExit = () => {
            if (state.exitSyncSent) return;
            state.exitSyncSent = true;
            stopRemoteLinkStatusMonitor();
            persistTicketStateOnExit();
            releaseLiveReservationsOnExit();
            releaseWebCartOnExit();
        };

        const refreshLiveStockSnapshot = async () => {
            if (state.authLost) return;
            if (isAuthRecoveryActive()) return;
            if (urls.stockLive === '' || !state.maps.productById.size) return;
            const productIds = Array.from(state.maps.productById.keys()).slice(0, 400);
            if (!productIds.length) return;
            try {
                const url = new URL(urls.stockLive, window.location.href);
                productIds.forEach((id) => {
                    url.searchParams.append('producto_ids[]', String(id));
                });
                if (state.activeDraftId && Number(state.activeDraftId) > 0) {
                    url.searchParams.set('venta_id', String(Number(state.activeDraftId)));
                }
                const response = await fetch(url.toString(), {
                    headers: buildJsonHeaders(false, false),
                });
                const payload = await response.json().catch(() => ({}));
                if (response.status === 401) {
                    authDebug('stockLive.401', {
                        requestUrl: url.toString(),
                        responseStatus: Number(response.status || 0),
                        responseUrl: String(response.url || ''),
                        activeDraftId: Number(state.activeDraftId || 0),
                        payloadMessage: String(payload?.message || ''),
                    });
                    handleBackgroundUnauthorizedSession(payload?.message || 'Sesion expirada al actualizar stock en vivo.', 'stock-live');
                    return;
                }
                resetBackgroundUnauthorizedGuard();
                if (response.status === 423) {
                    if (!state.disableReservationSync) {
                        notify('error', payload?.message || 'Este borrador esta bloqueado en otro dispositivo.');
                    }
                    state.disableReservationSync = true;
                    return;
                }
                if (!response.ok || payload?.ok === false) return;
                const rows = Array.isArray(payload?.rows) ? payload.rows : [];
                let productStockChanged = false;
                rows.forEach((row) => {
                    const productId = Number(row?.producto_id || 0);
                    if (productId <= 0) return;
                    const product = state.maps.productById.get(productId);
                    if (!product) return;
                    const currentStock = Number(formatDecimal(Math.max(0, toNumber(product.stock_disponible, 0)), 4, false));
                    const nextStock = Number(formatDecimal(Math.max(0, toNumber(row?.stock_disponible, currentStock)), 4, false));
                    if (Math.abs(nextStock - currentStock) <= 0.00009) return;
                    product.stock_disponible = nextStock;
                    state.maps.productById.set(productId, product);
                    productStockChanged = true;
                });
                let cartStockChanged = false;
                state.cart.forEach((line) => {
                    if (String(line.tipo_linea || '') !== 'producto') return;
                    const product = state.maps.productById.get(Number(line.item_id || 0));
                    if (!product) return;
                    const currentStock = Number(formatDecimal(Math.max(0, toNumber(line.stock_disponible, 0)), 4, false));
                    const nextStock = Number(formatDecimal(Math.max(0, toNumber(product.stock_disponible, currentStock)), 4, false));
                    if (Math.abs(nextStock - currentStock) <= 0.00009) return;
                    line.stock_disponible = nextStock;
                    state.cart.set(line.key, line);
                    cartStockChanged = true;
                });
                if (productStockChanged) {
                    refreshRenderedProductStockState();
                }
                if (productStockChanged || cartStockChanged) {
                    renderCart();
                }
            } catch {
                // Ignore poll errors.
            }
        };

        const renderRatesLed = () => {
            if (!(ui.ratesLedTrack instanceof HTMLElement)) return;

            const rates = Array.isArray(state.options.tasas) ? state.options.tasas : [];
            if (!rates.length) {
                ui.ratesLedTrack.classList.add('is-static');
                ui.ratesLedTrack.innerHTML = `
                    <div class="ventas-pos-rates-led-group">
                        <span class="ventas-pos-rates-led-item">Sin tasas activas para mostrar.</span>
                    </div>
                `;
                return;
            }

            const maxRows = 30;
            const itemsHtml = rates
                .slice(0, maxRows)
                .map((rate) => {
                    const origin = normalizeCurrency(rate.moneda_origen);
                    const target = normalizeCurrency(rate.moneda_destino);
                    const originSymbol = getCurrencySymbol(origin);
                    const targetSymbol = getCurrencySymbol(target);
                    const valueLabel = String(rate.valor_label || formatDecimal(toNumber(rate.valor, 0), 2, true));
                    const source = String(rate.fuente || '').trim();
                    const dateLabel = String(rate.fecha_label || '').trim();
                    const metaParts = [source, dateLabel].filter((part) => part !== '');
                    const meta = metaParts.length ? `<small>${e(metaParts.join(' | '))}</small>` : '';

                    return `
                        <span class="ventas-pos-rates-led-item">
                            <strong>
                                <span class="ventas-pos-rates-led-currency">
                                    <span class="ventas-pos-rates-led-symbol">${e(originSymbol)}</span>
                                    ${e(origin)}
                                </span>
                                <span class="ventas-pos-rates-led-arrow">&rarr;</span>
                                <span class="ventas-pos-rates-led-currency">
                                    <span class="ventas-pos-rates-led-symbol">${e(targetSymbol)}</span>
                                    ${e(target)}
                                </span>
                            </strong>
                            <span>${e(valueLabel)}</span>
                            ${meta}
                        </span>
                    `;
                })
                .join('');

            const group = `<div class="ventas-pos-rates-led-group">${itemsHtml}</div>`;
            ui.ratesLedTrack.classList.remove('is-static');
            ui.ratesLedTrack.innerHTML = `${group}${group}`;
            const duration = Math.max(18, Math.min(140, rates.length * 6));
            ui.ratesLedTrack.style.setProperty('--led-duration', `${duration}s`);
        };

        const setDraftModalTab = (rawTab) => {
            const requested = String(rawTab || 'drafts').trim().toLowerCase();
            const tab = ['drafts', 'web', 'credits'].includes(requested) ? requested : 'drafts';
            state.draftModalTab = tab;
            Array.from(draftUi.tabs || []).forEach((node) => {
                if (!(node instanceof HTMLButtonElement)) return;
                const isActive = String(node.dataset.target || '').trim().toLowerCase() === tab;
                node.classList.toggle('is-active', isActive);
                node.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });
            Array.from(draftUi.panels || []).forEach((panel) => {
                if (!(panel instanceof HTMLElement)) return;
                const isActive = String(panel.dataset.panel || '').trim().toLowerCase() === tab;
                panel.classList.toggle('is-active', isActive);
                panel.hidden = !isActive;
            });
            if (!state.loading) {
                persistTicketBackup();
            }
        };

        const getTransferTargetEquiposByBranch = (branchId) => {
            const safeBranchId = Number(branchId || 0);
            const currentEquipoId = Number(state.options?.equipo?.id || 0);
            const equipos = Array.isArray(state.options?.equipos_pos) ? state.options.equipos_pos : [];
            return equipos
                .filter((row) => {
                    const rowId = Number(row?.id || 0);
                    const rowBranchId = Number(row?.sucursal_id || 0);
                    const active = !Object.prototype.hasOwnProperty.call(row || {}, 'activo') || Boolean(row?.activo);
                    if (!active || rowId <= 0 || rowBranchId <= 0 || safeBranchId <= 0) return false;
                    if (rowId === currentEquipoId) return false;
                    return rowBranchId === safeBranchId;
                })
                .sort((left, right) => String(left?.label || '').localeCompare(String(right?.label || ''), 'es'));
        };

        const renderDraftRows = (rows = []) => {
            if (!(draftUi.list instanceof HTMLElement)) return;
            if (!rows.length) {
                draftUi.list.innerHTML = '<div class=\"ventas-pos-empty\">No hay facturas en borrador.</div>';
                return;
            }
            draftUi.list.innerHTML = rows.map((row) => {
                const id = Number(row.id || 0);
                const documentNumber = String(row.documento_numero || 'SIN-DOC').trim();
                const customer = String(row.cliente_nombre || 'Consumidor final').trim();
                const branch = [String(row.sucursal_codigo || '').trim(), String(row.sucursal_nombre || '').trim()]
                    .filter((value) => value !== '')
                    .join(' | ');
                const branchId = Number(row.sucursal_id || 0);
                const totalVes = row.total_ves_label || row.total_label || '0,00';
                const activeClass = Number(state.activeDraftId || 0) === id ? 'is-active' : '';
                const transferTargets = getTransferTargetEquiposByBranch(branchId);
                const canTransfer = transferTargets.length > 0;
                const transferTitle = canTransfer
                    ? 'Transferir borrador a otra caja'
                    : 'No hay cajas destino disponibles en esta sucursal';
                return `
                    <article class=\"ventas-pos-draft-row ${activeClass}\" data-draft-id=\"${id}\">
                        <div class=\"ventas-pos-draft-main\">
                            <p class=\"ventas-pos-draft-doc\">${e(documentNumber)}</p>
                            <small class=\"ventas-pos-draft-meta\">${e(customer)}${branch !== '' ? ` | ${e(branch)}` : ''}</small>
                            <small class=\"ventas-pos-draft-meta\">${e(String(row.fecha_label || ''))}</small>
                        </div>
                        <div class=\"ventas-pos-draft-side\">
                            <strong>VES ${e(String(totalVes))}</strong>
                            <div class=\"ventas-pos-draft-actions\">
                                <button type=\"button\" class=\"btn page-btn-soft btn-icon-only js-pos-draft-load\" data-draft-id=\"${id}\" title=\"Cargar borrador\" aria-label=\"Cargar borrador\">
                                    <i class=\"bi bi-box-arrow-in-down\"></i>
                                </button>
                                <button type=\"button\" class=\"btn page-btn-soft btn-icon-only js-pos-draft-transfer\" data-draft-id=\"${id}\" title=\"${e(transferTitle)}\" aria-label=\"${e(transferTitle)}\" ${canTransfer ? '' : 'disabled'}>
                                    <i class=\"bi bi-arrow-left-right\"></i>
                                </button>
                                <button type=\"button\" class=\"btn page-btn-soft text-danger btn-icon-only js-pos-draft-delete\" data-draft-id=\"${id}\" title=\"Eliminar borrador\" aria-label=\"Eliminar borrador\">
                                    <i class=\"bi bi-trash3\"></i>
                                </button>
                            </div>
                        </div>
                    </article>
                `;
            }).join('');
        };

        const renderWebCartRows = (rows = []) => {
            if (!(draftUi.webList instanceof HTMLElement)) return;
            if (!rows.length) {
                draftUi.webList.innerHTML = '<div class=\"ventas-pos-empty\">No hay carritos web guardados para esta sucursal.</div>';
                return;
            }

            draftUi.webList.innerHTML = rows.map((row) => {
                const id = Number(row?.id || 0);
                const customer = String(row?.cliente_nombre || 'Cliente web').trim();
                const documentRef = String(row?.cliente_documento || '').trim();
                const total = String(row?.monto_total_label || '0,00').trim();
                const updated = String(row?.updated_at_label || '').trim();
                const expires = String(row?.expires_at_label || '').trim();
                const status = String(row?.estado_label || row?.estado || 'N/D').trim();
                const rawState = String(row?.estado || '').trim().toLowerCase();
                const isLockedPos = rawState === 'bloqueado_pos';
                const lockLabel = String(row?.lock_equipo_label || '').trim();
                const blockedElsewhere = Boolean(row?.bloqueado_en_otra_caja);
                const activeClass = Number(state.activeWebCartId || 0) === id ? 'is-active' : '';
                const expiresCopy = expires !== '' ? `Vence: ${expires}` : 'Sin vencimiento';
                const deleteTitle = isLockedPos
                    ? 'Debes liberar el carrito antes de eliminarlo'
                    : 'Eliminar carrito web';
                const lockCopy = lockLabel !== '' ? `Abierto en caja: ${lockLabel}` : '';

                return `
                    <article class=\"ventas-pos-draft-row ${activeClass}\" data-web-cart-id=\"${id}\" data-web-cart-branch-id=\"${Number(row?.sucursal_origen_id || 0)}\">
                        <div class=\"ventas-pos-draft-main\">
                            <p class=\"ventas-pos-draft-doc\">${e(customer)}</p>
                            <small class=\"ventas-pos-draft-meta\">${documentRef !== '' ? e(documentRef) : 'Sin documento fiscal'}</small>
                            <small class=\"ventas-pos-draft-meta\">${e(updated !== '' ? `Actualizado: ${updated}` : expiresCopy)}</small>
                            ${lockCopy !== '' ? `<small class=\"ventas-pos-draft-meta\">${e(lockCopy)}</small>` : ''}
                        </div>
                        <div class=\"ventas-pos-draft-side\">
                            <span class=\"ventas-pos-draft-chip\">${e(status)}</span>
                            <strong>VES ${e(total)}</strong>
                            <div class=\"ventas-pos-draft-actions\">
                                <button type=\"button\" class=\"btn page-btn-soft btn-icon-only js-pos-web-cart-load\" data-web-cart-id=\"${id}\" title=\"Cargar carrito web\" aria-label=\"Cargar carrito web\" ${blockedElsewhere ? 'disabled' : ''}>
                                    <i class=\"bi bi-box-arrow-in-down\"></i>
                                </button>
                                <button type=\"button\" class=\"btn page-btn-soft btn-icon-only js-pos-web-cart-release\" data-web-cart-id=\"${id}\" title=\"Liberar carrito web\" aria-label=\"Liberar carrito web\" ${blockedElsewhere ? 'disabled' : ''}>
                                    <i class=\"bi bi-unlock\"></i>
                                </button>
                                <button type=\"button\" class=\"btn page-btn-soft text-danger btn-icon-only js-pos-web-cart-delete\" data-web-cart-id=\"${id}\" title=\"${e(deleteTitle)}\" aria-label=\"${e(deleteTitle)}\" ${isLockedPos ? 'disabled' : ''}>
                                    <i class=\"bi bi-trash3\"></i>
                                </button>
                            </div>
                        </div>
                    </article>
                `;
            }).join('');
        };

        const renderCreditRows = (rows = []) => {
            if (!(draftUi.creditList instanceof HTMLElement)) return;
            if (!rows.length) {
                draftUi.creditList.innerHTML = '<div class=\"ventas-pos-empty\">No hay cuentas a credito para esta sucursal.</div>';
                return;
            }

            draftUi.creditList.innerHTML = rows.map((row) => {
                const id = Number(row?.id || 0);
                const customer = String(row?.cliente_label || row?.cliente_nombre || 'Cliente no disponible').trim();
                const documentNumber = String(row?.documento_numero || '').trim();
                const stateLabel = String(row?.estado_label || row?.estado || 'N/D').trim();
                const totalUsd = String(row?.total_usd_label || '0,00').trim();
                const abonadoUsd = String(row?.abonado_usd_label || '0,00').trim();
                const saldoUsd = String(row?.saldo_usd_label || '0,00').trim();
                const saldoVesToday = String(row?.saldo_ves_hoy_label || '').trim();
                const canPay = Boolean(row?.can_abonar);
                const lockLabel = String(row?.lock_equipo_label || '').trim();
                const blockedElsewhere = Boolean(row?.bloqueado_en_otra_caja);
                const canLoad = canPay && !blockedElsewhere;
                const activeClass = Number(state.activeCreditId || 0) === id ? 'is-active' : '';
                const lockCopy = lockLabel !== '' ? `Abierta en caja: ${lockLabel}` : '';

                return `
                    <article class=\"ventas-pos-draft-row ${activeClass}\" data-credit-id=\"${id}\" data-credit-branch-id=\"${Number(row?.sucursal_id || 0)}\">
                        <div class=\"ventas-pos-draft-main\">
                            <p class=\"ventas-pos-draft-doc\">${documentNumber !== '' ? e(documentNumber) : `Credito #${id}`}</p>
                            <small class=\"ventas-pos-draft-meta\">${e(customer)}</small>
                            <small class=\"ventas-pos-draft-meta\">Total USD ${e(totalUsd)} | Abonado USD ${e(abonadoUsd)} | Saldo USD ${e(saldoUsd)}</small>
                            <small class=\"ventas-pos-draft-meta\">${saldoVesToday !== '' ? `Saldo hoy VES ${e(saldoVesToday)}` : 'Sin tasa USD/VES para equivalencia'}</small>
                            ${lockCopy !== '' ? `<small class=\"ventas-pos-draft-meta\">${e(lockCopy)}</small>` : ''}
                        </div>
                        <div class=\"ventas-pos-draft-side\">
                            <span class=\"ventas-pos-draft-chip\">${e(stateLabel)}</span>
                            <div class=\"ventas-pos-draft-actions\">
                                <button type=\"button\" class=\"btn page-btn-soft btn-icon-only js-pos-credit-load\" data-credit-id=\"${id}\" title=\"Cargar cuenta a credito\" aria-label=\"Cargar cuenta a credito\" ${canLoad ? '' : 'disabled'}>
                                    <i class=\"bi bi-wallet2\"></i>
                                </button>
                            </div>
                        </div>
                    </article>
                `;
            }).join('');
        };

        const fetchDraftRows = async (query = '') => {
            if (!(draftUi.list instanceof HTMLElement) || urls.list === '') return;
            draftUi.list.innerHTML = '<div class=\"ventas-pos-empty\">Cargando borradores...</div>';
            try {
                const url = new URL(urls.list, window.location.href);
                url.searchParams.set('per_page', '50');
                url.searchParams.set('estado', 'borrador');
                const trimmed = String(query || '').trim();
                if (trimmed !== '') url.searchParams.set('q', trimmed);
                const response = await fetch(url.toString(), {
                    headers: buildJsonHeaders(false, false),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok) {
                    throw new Error(payload?.message || 'No se pudo cargar la lista de borradores.');
                }
                const rows = Array.isArray(payload?.rows) ? payload.rows : [];
                state.drafts = rows.filter((row) => String(row?.estado || '').toLowerCase() === 'borrador');
                renderDraftRows(state.drafts);
            } catch (error) {
                draftUi.list.innerHTML = '<div class=\"ventas-pos-empty text-danger\">Error cargando borradores.</div>';
                notify('error', error instanceof Error ? error.message : 'No se pudo cargar la lista de borradores.');
            }
        };

        const fetchWebCartRows = async (query = '') => {
            if (!(draftUi.webList instanceof HTMLElement) || urls.webCartsList === '') return;
            const selectedBranchId = Number(ui.branch?.value || 0);
            if (selectedBranchId <= 0) {
                draftUi.webList.innerHTML = '<div class=\"ventas-pos-empty\">Selecciona una sucursal para ver carritos web.</div>';
                return;
            }
            draftUi.webList.innerHTML = '<div class=\"ventas-pos-empty\">Cargando carritos web...</div>';
            try {
                const url = new URL(urls.webCartsList, window.location.href);
                url.searchParams.set('sucursal_id', String(selectedBranchId));
                const trimmed = String(query || '').trim();
                if (trimmed !== '') url.searchParams.set('q', trimmed);
                const response = await fetch(url.toString(), {
                    headers: buildJsonHeaders(false, false),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload?.ok === false) {
                    if (response.status === 422) {
                        const message422 = String(payload?.message || '').trim() || 'Selecciona una sucursal valida para consultar carritos web.';
                        state.webCarts = [];
                        draftUi.webList.innerHTML = `<div class=\"ventas-pos-empty\">${e(message422)}</div>`;
                        return;
                    }
                    throw new Error(payload?.message || 'No se pudo cargar la lista de carritos web.');
                }
                const rows = Array.isArray(payload?.rows) ? payload.rows : [];
                if (payload?.requires_branch) {
                    const requiresBranchMessage = String(payload?.message || '').trim() || 'Selecciona una sucursal para consultar carritos web.';
                    state.webCarts = [];
                    draftUi.webList.innerHTML = `<div class=\"ventas-pos-empty\">${e(requiresBranchMessage)}</div>`;
                    return;
                }
                state.webCarts = rows;
                renderWebCartRows(rows);
            } catch (error) {
                draftUi.webList.innerHTML = '<div class=\"ventas-pos-empty text-danger\">Error cargando carritos web.</div>';
                notify('error', error instanceof Error ? error.message : 'No se pudo cargar la lista de carritos web.');
            }
        };

        const fetchCreditRows = async (query = '') => {
            if (!(draftUi.creditList instanceof HTMLElement)) return;
            if (!Boolean(state.options?.credit_accounts_enabled)) {
                draftUi.creditList.innerHTML = '<div class=\"ventas-pos-empty\">Las cuentas a credito no estan habilitadas. Ejecuta migraciones para activarlas.</div>';
                state.credits = [];
                return;
            }
            if (urls.creditList === '') {
                draftUi.creditList.innerHTML = '<div class=\"ventas-pos-empty\">No existe ruta configurada para listar cuentas a credito.</div>';
                state.credits = [];
                return;
            }

            const selectedBranchId = Number(ui.branch?.value || 0);
            if (selectedBranchId <= 0) {
                draftUi.creditList.innerHTML = '<div class=\"ventas-pos-empty\">Selecciona una sucursal para ver cuentas a credito.</div>';
                state.credits = [];
                return;
            }

            draftUi.creditList.innerHTML = '<div class=\"ventas-pos-empty\">Cargando cuentas a credito...</div>';
            try {
                const url = new URL(urls.creditList, window.location.href);
                url.searchParams.set('sucursal_id', String(selectedBranchId));
                const trimmed = String(query || '').trim();
                if (trimmed !== '') url.searchParams.set('q', trimmed);
                url.searchParams.set('estado', 'vigente');
                const response = await fetch(url.toString(), {
                    headers: buildJsonHeaders(false, false),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload?.ok === false) {
                    throw new Error(payload?.message || 'No se pudo cargar la lista de cuentas a credito.');
                }
                const rows = Array.isArray(payload?.rows) ? payload.rows : [];
                state.credits = rows;
                renderCreditRows(rows);
            } catch (error) {
                draftUi.creditList.innerHTML = '<div class=\"ventas-pos-empty text-danger\">Error cargando cuentas a credito.</div>';
                notify('error', error instanceof Error ? error.message : 'No se pudo cargar la lista de cuentas a credito.');
            }
        };

        const refreshDraftModalRows = (query = '') => {
            fetchDraftRows(query);
            fetchWebCartRows(query);
            fetchCreditRows(query);
        };

        const hydrateWebCartSnapshot = (cart) => {
            const snapshot = cart && typeof cart === 'object' ? cart : null;
            if (!snapshot) return false;
            const cartId = Number(snapshot.id || 0);
            if (cartId <= 0) return false;

            const branchId = Number(snapshot.sucursal_origen_id || 0);
            if (ui.branch instanceof HTMLSelectElement && branchId > 0) {
                ui.branch.value = String(branchId);
            }
            if (ui.docType instanceof HTMLSelectElement) {
                ui.docType.value = 'ticket';
            }

            const rawCustomerId = Number(snapshot.cliente_id || 0);
            const customerId = rawCustomerId > 0 ? rawCustomerId : null;
            if (customerId !== null) {
                setSelectedCustomer(customerId);
            } else {
                const documentRef = String(snapshot.cliente_documento || '').trim().toUpperCase();
                const fallbackCustomer = documentRef !== ''
                    ? state.options.clientes.find((row) => String(row?.rif || '').trim().toUpperCase() === documentRef)
                    : null;
                setSelectedCustomer(fallbackCustomer ? Number(fallbackCustomer.id || 0) : null);
            }

            const rows = Array.isArray(snapshot.items) ? snapshot.items : [];
            state.cart = new Map();
            rows.forEach((item, index) => {
                const line = mapSnapshotItemToLine(item, index, { source: 'web_cart' });
                if (line.item_id <= 0) return;
                const existing = state.cart.get(line.key);
                if (!existing) {
                    state.cart.set(line.key, line);
                    return;
                }
                existing.cantidad = normalizeQtyByUnit(
                    Math.max(0, toNumber(existing.cantidad, 0)) + Math.max(0, toNumber(line.cantidad, 0)),
                    existing.unidad || line.unidad || 'UND',
                    1
                );
                existing.descuento = Math.max(0, toNumber(existing.descuento, 0)) + Math.max(0, toNumber(line.descuento, 0));
                existing.precio_unitario = Math.max(0, toNumber(line.precio_unitario, existing.precio_unitario));
                state.cart.set(line.key, existing);
            });

            state.payments = [];
            state.changes = [];
            state.activeDraftId = null;
            state.activeCreditId = null;
            state.activeCredit = null;
            state.paymentContext = 'sale';
            state.paymentMode = 'contado';
            state.activeWebCartId = cartId;
            state.activeWebCartBranchId = branchId > 0 ? branchId : null;
            state.saleMeta.documento_numero = null;
            state.saleMeta.fecha_input = null;
            state.disableReservationSync = false;
            const scopeToken = String(snapshot.scope_token || '').trim();
            if (scopeToken !== '') {
                setReservationToken(scopeToken);
            }

            renderCart();
            renderProducts();
            renderPayments();
            recalcTotals();
            syncDraftPill();
            updatePaymentContextUi();
            return true;
        };

        const normalizeCreditSnapshot = (rawCredit) => {
            const credit = rawCredit && typeof rawCredit === 'object' ? rawCredit : null;
            if (!credit) return null;
            const id = Number(credit.id || 0);
            if (id <= 0) return null;
            return {
                id,
                venta_id: Number(credit.venta_id || 0),
                sucursal_id: Number(credit.sucursal_id || 0),
                cliente_id: Number(credit.cliente_id || 0) > 0 ? Number(credit.cliente_id) : null,
                cliente_documento: String(credit.cliente_documento || '').trim() || null,
                cliente_nombre: String(credit.cliente_nombre || '').trim() || null,
                cliente_label: String(credit.cliente_label || '').trim() || null,
                documento_numero: String(credit.documento_numero || '').trim() || null,
                estado: String(credit.estado || 'vigente').trim().toLowerCase(),
                estado_label: String(credit.estado_label || 'Vigente').trim(),
                total_usd: Number(formatDecimal(toNumber(credit.total_usd || 0, 0), 2, false)),
                abonado_usd: Number(formatDecimal(toNumber(credit.abonado_usd || 0, 0), 2, false)),
                saldo_usd: Number(formatDecimal(toNumber(credit.saldo_usd || 0, 0), 2, false)),
                saldo_ves_hoy: Number(formatDecimal(toNumber(credit.saldo_ves_hoy || 0, 0), 2, false)),
                tasa_hoy_usd_ves: Number(formatDecimal(toNumber(credit.tasa_hoy_usd_ves || 0, 0), 2, false)),
            };
        };

        const applyCreditContext = (creditInput, options = {}) => {
            const normalized = normalizeCreditSnapshot(creditInput);
            if (!normalized) return false;
            if (normalized.estado !== 'vigente') {
                notify('warning', 'La cuenta seleccionada no se encuentra vigente para abonos.');
                return false;
            }
            if (normalized.saldo_usd <= 0.009) {
                notify('warning', 'La cuenta seleccionada ya no tiene saldo pendiente.');
                return false;
            }

            const keepCustomer = normalized.cliente_id !== null;
            state.cart = new Map();
            state.payments = [];
            state.changes = [];
            state.activeDraftId = null;
            clearWebCartContext(false);
            state.saleMeta.documento_numero = null;
            state.saleMeta.fecha_input = null;
            state.disableReservationSync = true;
            state.activeCreditId = normalized.id;
            state.activeCredit = normalized;
            state.paymentContext = 'credit_abono';
            state.paymentMode = 'contado';

            if (ui.branch instanceof HTMLSelectElement && normalized.sucursal_id > 0) {
                ui.branch.value = String(normalized.sucursal_id);
            }
            setSelectedCustomer(keepCustomer ? normalized.cliente_id : null);

            renderCart();
            renderProducts();
            renderPayments();
            recalcTotals();
            syncDraftPill();
            updatePaymentContextUi();
            if (!state.loading) {
                persistTicketBackup();
            }

            if (options?.openPaymentModal) {
                openPaymentModal('amount');
            }
            return true;
        };

        const loadWebCartById = async (webCartId, branchIdOverride = null) => {
            const id = Number(webCartId || 0);
            if (id <= 0) return;
            if (state.loadingWebCartId !== null) return;
            if (urls.webCartsOpenTemplate === '') return;
            const requestUrl = appendBranchQuery(
                buildSaleUrl(urls.webCartsOpenTemplate, id),
                Number(branchIdOverride || 0)
            );
            if (requestUrl === '') return;

            state.loadingWebCartId = id;
            try {
                const hasCurrentTicket = ticketHasPendingMovements();
                if (hasCurrentTicket) {
                    const confirmed = await confirmAction(
                        'Cargar carrito web',
                        'Se reemplazara el ticket actual por el carrito web seleccionado.',
                        'Si, cargar'
                    );
                    if (!confirmed) return;
                }

                const currentDraftId = Number(state.activeDraftId || 0);
                if (currentDraftId > 0) {
                    const released = await unlockDraftById(currentDraftId, false);
                    if (!released) return;
                }
                const currentWebCartId = Number(state.activeWebCartId || 0);
                if (currentWebCartId > 0 && currentWebCartId !== id) {
                    const releasedWeb = await releaseWebCartById(currentWebCartId, false);
                    if (!releasedWeb) return;
                }
                const currentCreditId = Number(state.activeCreditId || 0);
                if (currentCreditId > 0) {
                    const releasedCredit = await releaseCreditById(
                        currentCreditId,
                        false,
                        Number(state.activeCredit?.sucursal_id || ui.branch?.value || 0)
                    );
                    if (!releasedCredit) return;
                }

                setLoading(true);
                const response = await fetch(requestUrl, {
                    method: 'POST',
                    headers: buildJsonHeaders(true),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload?.ok === false) {
                    notify(
                        response.status === 423 || response.status === 409 ? 'warning' : 'error',
                        payload?.message || 'No se pudo cargar el carrito web.'
                    );
                    return;
                }

                const cart = payload?.data?.cart || payload?.data?.carrito || null;
                if (!cart || !Array.isArray(cart.items) || !cart.items.length) {
                    notify('warning', 'El carrito web no tiene items para cargar en POS.');
                    return;
                }
                if (!hydrateWebCartSnapshot(cart)) {
                    notify('warning', 'No se pudo preparar el carrito web para esta caja.');
                    return;
                }
                clearCreditContext({ keepPaymentMode: true, keepCustomer: true });
                scheduleReservationSync(80);
                draftModal?.hide();
                notify('success', payload?.message || `Carrito web #${id} cargado en POS.`);
                if (ui.codeInput instanceof HTMLInputElement) ui.codeInput.focus();
            } catch {
                notify('error', 'Error de conexion cargando el carrito web.');
            } finally {
                setLoading(false);
                state.loadingWebCartId = null;
            }
        };

        const loadCreditById = async (creditId, branchIdOverride = null) => {
            const id = Number(creditId || 0);
            if (id <= 0) return;
            if (state.loadingCreditId !== null) return;
            const creditLoadTemplate = urls.creditOpenTemplate !== '' ? urls.creditOpenTemplate : urls.creditShowTemplate;
            const useOpenRoute = urls.creditOpenTemplate !== '';
            if (creditLoadTemplate === '') {
                notify('error', 'No existe una ruta valida para cargar cuentas a credito.');
                return;
            }
            const requestUrl = appendBranchQuery(
                buildSaleUrl(creditLoadTemplate, id),
                Number(branchIdOverride || 0)
            );
            if (requestUrl === '') return;

            state.loadingCreditId = id;
            try {
                const hasCurrentTicket = ticketHasPendingMovements() || Number(state.activeCreditId || 0) > 0;
                if (hasCurrentTicket) {
                    const confirmed = await confirmAction(
                        'Cargar cuenta a credito',
                        'Se reemplazara el ticket actual por la cuenta seleccionada para registrar abono.',
                        'Si, cargar'
                    );
                    if (!confirmed) return;
                }

                const currentDraftId = Number(state.activeDraftId || 0);
                if (currentDraftId > 0) {
                    const released = await unlockDraftById(currentDraftId, false);
                    if (!released) return;
                }
                const currentWebCartId = Number(state.activeWebCartId || 0);
                if (currentWebCartId > 0) {
                    const releasedWebCart = await releaseWebCartById(currentWebCartId, false);
                    if (!releasedWebCart) return;
                }
                const currentCreditId = Number(state.activeCreditId || 0);
                if (currentCreditId > 0 && currentCreditId !== id) {
                    const releasedCredit = await releaseCreditById(
                        currentCreditId,
                        false,
                        Number(state.activeCredit?.sucursal_id || ui.branch?.value || 0)
                    );
                    if (!releasedCredit) return;
                }

                setLoading(true);
                const response = await fetch(
                    requestUrl,
                    useOpenRoute
                        ? {
                            method: 'POST',
                            headers: buildJsonHeaders(true),
                        }
                        : {
                            headers: buildJsonHeaders(false, false),
                        }
                );
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload?.ok === false) {
                    notify(
                        response.status === 423 || response.status === 409 ? 'warning' : 'error',
                        payload?.message || 'No se pudo cargar la cuenta a credito.'
                    );
                    return;
                }
                const credit = payload?.data && typeof payload.data === 'object' ? payload.data : null;
                if (!applyCreditContext(credit, { openPaymentModal: true })) {
                    return;
                }
                draftModal?.hide();
                notify('success', payload?.message || `Cuenta a credito #${id} cargada para abono.`);
            } catch {
                notify('error', 'Error de conexion cargando la cuenta a credito.');
            } finally {
                setLoading(false);
                state.loadingCreditId = null;
            }
        };

        const configureDeleteAuthModal = ({
            targetType = 'draft',
            targetId = 0,
            title = 'Eliminar borrador',
            note = 'Solo un administrador puede eliminar este registro y liberar su reserva de stock.',
            submitTitle = 'Eliminar',
            submitLabel = 'Eliminar',
            requiresPassword = true,
        }) => {
            if (draftDeleteForm.targetType instanceof HTMLInputElement) {
                draftDeleteForm.targetType.value = String(targetType || 'draft');
            }
            if (draftDeleteForm.saleId instanceof HTMLInputElement) {
                draftDeleteForm.saleId.value = String(Number(targetId || 0));
            }
            if (draftDeleteForm.title instanceof HTMLElement) {
                draftDeleteForm.title.textContent = String(title || 'Eliminar');
            }
            if (draftDeleteForm.note instanceof HTMLElement) {
                draftDeleteForm.note.textContent = String(note || '');
            }
            if (draftDeleteForm.passwordLabel instanceof HTMLElement) {
                draftDeleteForm.passwordLabel.textContent = 'Clave admin';
                draftDeleteForm.passwordLabel.hidden = !requiresPassword;
            }
            if (draftDeleteForm.passwordGroup instanceof HTMLElement) {
                draftDeleteForm.passwordGroup.hidden = !requiresPassword;
            }
            if (draftDeleteForm.password instanceof HTMLInputElement) {
                draftDeleteForm.password.value = '';
                draftDeleteForm.password.required = requiresPassword;
            }
            if (draftDeleteForm.submit instanceof HTMLButtonElement) {
                draftDeleteForm.submit.title = String(submitTitle || 'Eliminar');
                draftDeleteForm.submit.setAttribute('aria-label', String(submitLabel || 'Eliminar'));
            }
        };

        const openDraftDeleteModal = (draftId) => {
            const id = Number(draftId || 0);
            if (id <= 0) return;
            state.pendingDraftDeleteId = id;
            state.pendingWebCartDeleteId = null;
            state.pendingWebCartDeleteBranchId = null;
            configureDeleteAuthModal({
                targetType: 'draft',
                targetId: id,
                title: 'Eliminar borrador',
                note: 'Solo un administrador puede eliminar un borrador y liberar su reserva de stock.',
                submitTitle: 'Eliminar borrador',
                submitLabel: 'Eliminar borrador',
                requiresPassword: true,
            });
            state.scannerTarget = 'draft-delete-admin';
            draftDeleteModal?.show();
            window.setTimeout(() => draftDeleteForm.password?.focus(), 120);
        };

        const clearTicketAfterDraftTransfer = () => {
            paymentModal?.hide();
            state.cart = new Map();
            state.payments = [];
            state.changes = [];
            clearDraftContext();
            state.disableReservationSync = false;
            renderCart();
            renderProducts();
            renderPayments();
            recalcTotals();
            clearTicketBackup();
        };

        const openDraftTransferModal = (draftId) => {
            const id = Number(draftId || 0);
            if (id <= 0) return;
            if (!draftTransferModalEl || !draftTransferModal) {
                notify('error', 'La ventana de transferencia de borradores no esta disponible.');
                return;
            }
            if (urls.transferDraftTemplate === '') {
                notify('error', 'No existe una ruta configurada para transferir borradores.');
                return;
            }

            const draftRow = state.drafts.find((row) => Number(row?.id || 0) === id) || null;
            const branchId = Number(draftRow?.sucursal_id || ui.branch?.value || 0);
            const targets = getTransferTargetEquiposByBranch(branchId);
            if (!(draftTransferForm.target instanceof HTMLSelectElement)) {
                notify('error', 'No se pudo preparar el selector de caja destino.');
                return;
            }
            draftTransferForm.target.innerHTML = `
                <option value="">Selecciona caja destino</option>
                ${targets.map((row) => `<option value="${Number(row?.id || 0)}">${e(String(row?.label || `Caja #${Number(row?.id || 0)}`))}</option>`).join('')}
            `;

            const requiresPassword = !state.isAdminPos;
            if (draftTransferForm.draftId instanceof HTMLInputElement) {
                draftTransferForm.draftId.value = String(id);
            }
            if (draftTransferForm.note instanceof HTMLElement) {
                draftTransferForm.note.textContent = targets.length > 0
                    ? 'Transfiere este borrador a otra caja de la misma sucursal.'
                    : 'No hay cajas destino disponibles para transferir este borrador.';
            }
            if (draftTransferForm.passwordLabel instanceof HTMLElement) {
                draftTransferForm.passwordLabel.hidden = !requiresPassword;
            }
            if (draftTransferForm.passwordGroup instanceof HTMLElement) {
                draftTransferForm.passwordGroup.hidden = !requiresPassword;
            }
            if (draftTransferForm.password instanceof HTMLInputElement) {
                draftTransferForm.password.value = '';
                draftTransferForm.password.required = requiresPassword;
            }
            if (draftTransferForm.submit instanceof HTMLButtonElement) {
                draftTransferForm.submit.disabled = targets.length === 0;
            }
            state.pendingDraftTransferId = id;
            draftTransferModal.show();
            window.setTimeout(() => {
                if (targets.length === 0) return;
                if (draftTransferForm.target instanceof HTMLSelectElement) {
                    draftTransferForm.target.focus();
                }
            }, 120);
        };

        const transferDraftById = async () => {
            const idFromInput = Number(draftTransferForm.draftId?.value || 0);
            const draftId = idFromInput > 0 ? idFromInput : Number(state.pendingDraftTransferId || 0);
            if (draftId <= 0) {
                notify('warning', 'Selecciona un borrador valido.');
                return false;
            }
            if (urls.transferDraftTemplate === '') {
                notify('error', 'No existe una ruta valida para transferir borradores.');
                return false;
            }

            const destinationId = Number(draftTransferForm.target?.value || 0);
            if (destinationId <= 0) {
                notify('warning', 'Debes seleccionar una caja destino para transferir el borrador.');
                draftTransferForm.target?.focus();
                return false;
            }

            const requiresPassword = !state.isAdminPos;
            const adminPassword = String(draftTransferForm.password?.value || '').trim();
            if (requiresPassword && adminPassword === '') {
                notify('warning', 'Debes ingresar la clave de administrador.');
                draftTransferForm.password?.focus();
                return false;
            }

            if (draftTransferForm.submit instanceof HTMLButtonElement) {
                draftTransferForm.submit.disabled = true;
            }
            try {
                const requestUrl = buildSaleUrl(urls.transferDraftTemplate, draftId);
                const response = await fetch(requestUrl, {
                    method: 'POST',
                    headers: buildJsonHeaders(true),
                    body: JSON.stringify({
                        destino_equipo_id: destinationId,
                        admin_password: requiresPassword ? adminPassword : '',
                        pos_reserva_token: ensureReservationToken(),
                        pos_equipo_token: ensureDeviceToken(),
                    }),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload?.ok === false) {
                    if (payload?.force_logout && String(payload?.redirect_url || '').trim() !== '') {
                        notify('error', payload?.message || 'Tu sesion POS fue cerrada por seguridad.');
                        window.setTimeout(() => {
                            window.location.href = String(payload.redirect_url);
                        }, 220);
                        return false;
                    }
                    const message = extractApiErrorMessage(payload, 'No se pudo transferir el borrador.');
                    notify(response.status === 423 ? 'warning' : 'error', message);
                    if (requiresPassword && draftTransferForm.password instanceof HTMLInputElement) {
                        draftTransferForm.password.focus();
                        draftTransferForm.password.select();
                    }
                    return false;
                }

                if (Number(state.activeDraftId || 0) === draftId) {
                    clearTicketAfterDraftTransfer();
                }
                state.pendingDraftTransferId = null;
                draftTransferModal.hide();
                notify('success', payload?.message || 'Borrador transferido correctamente.');
                await fetchDraftRows(String(draftUi.search?.value || ''));
                await refreshLiveStockSnapshot();
                return true;
            } catch {
                notify('error', 'Error de conexion transfiriendo el borrador.');
                return false;
            } finally {
                if (draftTransferForm.submit instanceof HTMLButtonElement) {
                    draftTransferForm.submit.disabled = false;
                }
            }
        };

        const openWebCartDeleteModal = (cartId, branchId = null) => {
            const id = Number(cartId || 0);
            if (id <= 0) return;
            state.pendingWebCartDeleteId = id;
            state.pendingWebCartDeleteBranchId = Number(branchId || 0) > 0 ? Number(branchId || 0) : null;
            state.pendingDraftDeleteId = null;
            configureDeleteAuthModal({
                targetType: 'web_cart',
                targetId: id,
                title: 'Eliminar carrito web',
                note: 'Esta accion elimina el carrito y libera su reserva. Solo admin puede autorizarla.',
                submitTitle: 'Eliminar carrito web',
                submitLabel: 'Eliminar carrito web',
                requiresPassword: !state.isAdminPos,
            });
            state.scannerTarget = 'draft-delete-admin';
            draftDeleteModal?.show();
            if (state.isAdminPos) {
                window.setTimeout(() => draftDeleteForm.submit?.focus(), 120);
            } else {
                window.setTimeout(() => draftDeleteForm.password?.focus(), 120);
            }
        };

        const secureDeleteDraftById = async () => {
            const idFromInput = Number(draftDeleteForm.saleId?.value || 0);
            const draftId = idFromInput > 0 ? idFromInput : Number(state.pendingDraftDeleteId || 0);
            if (draftId <= 0) {
                notify('warning', 'Selecciona un borrador valido.');
                return false;
            }
            if (urls.deleteDraftTemplate === '') {
                notify('error', 'No existe una ruta valida para eliminar borradores.');
                return false;
            }

            const adminPassword = String(draftDeleteForm.password?.value || '').trim();
            if (adminPassword === '') {
                notify('warning', 'Debes ingresar la clave de administrador.');
                draftDeleteForm.password?.focus();
                return false;
            }

            if (draftDeleteForm.submit instanceof HTMLButtonElement) {
                draftDeleteForm.submit.disabled = true;
            }
            try {
                const requestUrl = buildSaleUrl(urls.deleteDraftTemplate, draftId);
                const response = await fetch(requestUrl, {
                    method: 'POST',
                    headers: buildJsonHeaders(true),
                    body: JSON.stringify({
                        admin_password: adminPassword,
                        pos_reserva_token: ensureReservationToken(),
                        pos_equipo_token: ensureDeviceToken(),
                    }),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload?.ok === false) {
                    if (payload?.force_logout && String(payload?.redirect_url || '').trim() !== '') {
                        notify('error', payload?.message || 'Tu sesion POS fue cerrada por seguridad.');
                        window.setTimeout(() => {
                            window.location.href = String(payload.redirect_url);
                        }, 200);
                        return false;
                    }
                    notify(response.status === 423 ? 'error' : 'warning', payload?.message || 'No se pudo eliminar el borrador.');
                    if (draftDeleteForm.password instanceof HTMLInputElement) {
                        draftDeleteForm.password.focus();
                        draftDeleteForm.password.select();
                    }
                    return false;
                }

                if (Number(state.activeDraftId || 0) === draftId) {
                    state.cart = new Map();
                    state.payments = [];
                    state.changes = [];
                    clearDraftContext();
                    renderCart();
                    renderProducts();
                    renderPayments();
                    recalcTotals();
                    clearTicketBackup();
                }
                state.pendingDraftDeleteId = null;
                draftDeleteModal?.hide();
                notify('success', payload?.message || 'Borrador eliminado correctamente.');
                await fetchDraftRows(String(draftUi.search?.value || ''));
                await refreshLiveStockSnapshot();
                return true;
            } catch {
                notify('error', 'Error de conexion eliminando el borrador.');
                return false;
            } finally {
                if (draftDeleteForm.submit instanceof HTMLButtonElement) {
                    draftDeleteForm.submit.disabled = false;
                }
            }
        };

        const secureDeleteWebCartById = async () => {
            const idFromInput = Number(draftDeleteForm.saleId?.value || 0);
            const webCartId = idFromInput > 0 ? idFromInput : Number(state.pendingWebCartDeleteId || 0);
            if (webCartId <= 0) {
                notify('warning', 'Selecciona un carrito web valido.');
                return false;
            }
            if (urls.webCartsDeleteTemplate === '') {
                notify('error', 'No existe una ruta valida para eliminar carritos web.');
                return false;
            }

            const requiresPassword = !state.isAdminPos;
            const adminPassword = String(draftDeleteForm.password?.value || '').trim();
            if (requiresPassword && adminPassword === '') {
                notify('warning', 'Debes ingresar la clave de administrador.');
                draftDeleteForm.password?.focus();
                return false;
            }

            const branchIdForRequest = Number(state.pendingWebCartDeleteBranchId || state.activeWebCartBranchId || 0);
            const requestUrl = appendBranchQuery(
                buildSaleUrl(urls.webCartsDeleteTemplate, webCartId),
                branchIdForRequest
            );
            if (requestUrl === '') {
                notify('error', 'No se pudo construir la ruta para eliminar el carrito web.');
                return false;
            }

            if (draftDeleteForm.submit instanceof HTMLButtonElement) {
                draftDeleteForm.submit.disabled = true;
            }
            try {
                const response = await fetch(requestUrl, {
                    method: 'POST',
                    headers: buildJsonHeaders(true),
                    body: JSON.stringify({
                        admin_password: requiresPassword ? adminPassword : '',
                        pos_reserva_token: ensureReservationToken(),
                        pos_equipo_token: ensureDeviceToken(),
                    }),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload?.ok === false) {
                    notify(response.status === 423 ? 'warning' : 'error', payload?.message || 'No se pudo eliminar el carrito web.');
                    if (requiresPassword && draftDeleteForm.password instanceof HTMLInputElement) {
                        draftDeleteForm.password.focus();
                        draftDeleteForm.password.select();
                    }
                    return false;
                }

                if (Number(state.activeWebCartId || 0) === webCartId) {
                    clearTicketAfterWebCartDetach(true);
                }
                state.pendingWebCartDeleteId = null;
                state.pendingWebCartDeleteBranchId = null;
                draftDeleteModal?.hide();
                notify('success', payload?.message || 'Carrito web eliminado correctamente.');
                await fetchWebCartRows(String(draftUi.search?.value || ''));
                await refreshLiveStockSnapshot();
                return true;
            } catch {
                notify('error', 'Error de conexion eliminando el carrito web.');
                return false;
            } finally {
                if (draftDeleteForm.submit instanceof HTMLButtonElement) {
                    draftDeleteForm.submit.disabled = false;
                }
            }
        };

        const clearDraftContext = () => {
            state.activeDraftId = null;
            state.saleMeta.documento_numero = null;
            state.saleMeta.fecha_input = null;
            clearWebCartContext(true);
            clearCreditContext({
                keepPaymentMode: false,
                keepCustomer: false,
                branchId: Number(state.activeCredit?.sucursal_id || ui.branch?.value || 0),
                silentRelease: true,
            });
            syncDraftPill();
            updatePaymentContextUi();
            if (!state.loading) {
                persistTicketBackup();
            }
        };

        const mapSnapshotItemToLine = (item, index, options = {}) => {
            const source = String(options?.source || '').trim().toLowerCase();
            const lineType = String(item?.tipo_linea || 'producto') === 'servicio' ? 'servicio' : 'producto';
            const itemId = Number(item?.item_id || item?.producto_id || 0);
            const product = lineType === 'producto' ? state.maps.productById.get(itemId) : null;
            const unitCode = lineType === 'producto'
                ? normalizeUnitCode(product?.unidad || item?.unidad || 'UND')
                : 'SERV';
            const unitMeta = getUnitMeta(unitCode);
            const stockAvailable = lineType === 'producto'
                ? Math.max(0, toNumber(product?.stock_disponible, toNumber(item?.cantidad, 0)))
                : 999999;
            const stockMin = lineType === 'producto'
                ? Math.max(0, toNumber(product?.stock_min, 0))
                : 0;
            const lineTaxId = item?.impuesto_id !== null && item?.impuesto_id !== undefined ? Number(item.impuesto_id) : null;
            const snapshotUnit = Math.max(0, toNumber(item?.precio_unitario, 0));
            const snapshotTaxPct = Math.max(0, toNumber(item?.impuesto_pct, 0));
            const taxPct = snapshotTaxPct > 0 ? snapshotTaxPct : Math.max(0, getTaxPct(lineTaxId));
            const normalizedUnit = snapshotUnit;
            const snapshotBasePrice = Math.max(0, toNumber(item?.base_price, 0));
            const rawSnapshotBaseCurrency = String(item?.base_currency || '').trim().toUpperCase();
            const snapshotBaseCurrency = rawSnapshotBaseCurrency !== '' ? normalizeCurrency(rawSnapshotBaseCurrency) : null;
            let basePrice = lineType === 'producto'
                ? toNumber(product?.precio_base, snapshotBasePrice > 0 ? snapshotBasePrice : normalizedUnit)
                : normalizedUnit;
            if (source === 'web_cart') {
                basePrice = normalizedUnit;
            } else if (snapshotBasePrice > 0) {
                basePrice = snapshotBasePrice;
            }
            const baseCurrency = lineType === 'producto'
                ? (source === 'web_cart' ? 'VES' : (snapshotBaseCurrency || normalizeCurrency(product?.moneda || 'VES')))
                : (snapshotBaseCurrency || 'VES');
            const lineKey = buildCartLineKey(lineType, itemId);
            return {
                key: lineKey,
                tipo_linea: lineType,
                item_id: itemId,
                sku: String(item?.sku || product?.sku || '').trim(),
                descripcion: String(item?.descripcion || product?.nombre || 'Item').trim(),
                impuesto_id: lineTaxId,
                impuesto_pct_override: taxPct,
                base_price: Math.max(0, basePrice),
                base_currency: baseCurrency,
                stock_disponible: stockAvailable,
                stock_min: stockMin,
                precio_unitario: Math.max(0, normalizedUnit),
                unidad: unitMeta.code,
                unidad_label: unitMeta.label,
                unidad_decimal: unitMeta.allowDecimal,
                cantidad: normalizeQtyByUnit(item?.cantidad, unitMeta.code, 1),
                descuento: Math.max(0, toNumber(item?.descuento, 0)),
            };
        };

        const hydrateDraftSnapshot = (snapshot) => {
            const sale = snapshot && typeof snapshot === 'object' ? snapshot : null;
            if (!sale) return;
            if (ui.docType instanceof HTMLSelectElement && sale.tipo_documento) {
                ui.docType.value = String(sale.tipo_documento);
            }
            if (ui.branch instanceof HTMLSelectElement && Number(sale.sucursal_id || 0) > 0) {
                ui.branch.value = String(Number(sale.sucursal_id));
            }
            setSelectedCustomer(Number(sale.cliente_id || 0) > 0 ? Number(sale.cliente_id) : null);

            const rows = Array.isArray(sale.items) ? sale.items : [];
            state.cart = new Map();
            rows.forEach((item, index) => {
                const line = mapSnapshotItemToLine(item, index);
                if (line.item_id > 0) {
                    const existing = state.cart.get(line.key);
                    if (existing) {
                        existing.cantidad = normalizeQtyByUnit(
                            Math.max(0, toNumber(existing.cantidad, 0)) + Math.max(0, toNumber(line.cantidad, 0)),
                            existing.unidad || line.unidad || 'UND',
                            1
                        );
                        existing.descuento = Math.max(0, toNumber(existing.descuento, 0)) + Math.max(0, toNumber(line.descuento, 0));
                        existing.precio_unitario = Math.max(0, toNumber(line.precio_unitario, existing.precio_unitario));
                        state.cart.set(line.key, existing);
                    } else {
                        state.cart.set(line.key, line);
                    }
                }
            });

            state.payments = [];
            state.changes = [];
            state.activeCreditId = null;
            state.activeCredit = null;
            state.paymentContext = 'sale';
            state.paymentMode = 'contado';
            clearWebCartContext(false);
            state.saleMeta.documento_numero = String(sale.documento_numero || '').trim() || null;
            state.saleMeta.fecha_input = String(sale.fecha_input || '').trim() || null;
            state.activeDraftId = Number(sale.id || 0) > 0 ? Number(sale.id) : null;

            renderCart();
            renderProducts();
            renderPayments();
            recalcTotals();
            syncDraftPill();
            updatePaymentContextUi();
        };

        const loadDraftById = async (draftId) => {
            const id = Number(draftId || 0);
            if (id <= 0) return;
            if (state.loadingDraftId !== null) return;
            const showUrl = buildSaleUrl(urls.showTemplate, id);
            if (showUrl === '') return;

            state.loadingDraftId = id;
            try {
                const hasCurrentTicket = ticketHasPendingMovements();
                if (hasCurrentTicket) {
                    const confirmed = await confirmAction(
                        'Cargar borrador',
                        'Se reemplazara el ticket actual por el borrador seleccionado.',
                        'Si, cargar'
                    );
                    if (!confirmed) return;
                }

                const currentDraftId = Number(state.activeDraftId || 0);
                if (currentDraftId > 0 && currentDraftId !== id) {
                    const released = await unlockDraftById(currentDraftId, false);
                    if (!released) return;
                }
                const currentWebCartId = Number(state.activeWebCartId || 0);
                if (currentWebCartId > 0) {
                    const releasedWebCart = await releaseWebCartById(currentWebCartId, false);
                    if (!releasedWebCart) return;
                }
                const currentCreditId = Number(state.activeCreditId || 0);
                if (currentCreditId > 0) {
                    const releasedCredit = await releaseCreditById(
                        currentCreditId,
                        false,
                        Number(state.activeCredit?.sucursal_id || ui.branch?.value || 0)
                    );
                    if (!releasedCredit) return;
                }

                setLoading(true);
                const response = await fetch(showUrl, {
                    headers: buildJsonHeaders(false, false),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload?.ok === false) {
                    if (response.status === 423) {
                        notify('warning', payload?.message || 'Este borrador ya esta abierto en otro dispositivo.');
                    } else {
                        notify('error', payload?.message || 'No se pudo cargar el borrador.');
                    }
                    return;
                }
                const snapshot = payload?.data;
                if (!snapshot || String(snapshot.estado || '').toLowerCase() !== 'borrador') {
                    notify('warning', 'Solo se pueden cargar ventas en estado borrador.');
                    return;
                }
                state.disableReservationSync = false;
                hydrateDraftSnapshot(snapshot);
                scheduleReservationSync(80);
                draftModal?.hide();
                notify('success', `Borrador ${snapshot.documento_numero || `#${id}`} cargado.`);
                if (ui.codeInput instanceof HTMLInputElement) ui.codeInput.focus();
            } catch {
                notify('error', 'Error de conexion cargando borrador.');
            } finally {
                setLoading(false);
                state.loadingDraftId = null;
            }
        };

        const recalcTotals = () => {
            let subtotal = 0;
            let iva = 0;
            let totalIncl = 0;
            state.cart.forEach((line) => {
                const amounts = resolveLineAmounts(line);
                subtotal += amounts.base;
                iva += amounts.tax;
                totalIncl += amounts.totalIncl;
            });
            subtotal = Number(formatDecimal(subtotal, 2, false));
            iva = Number(formatDecimal(iva, 2, false));
            const total = Number(formatDecimal(totalIncl, 2, false));
            const saleCurrency = 'VES';
            const totalVes = total;
            const totalUsdRaw = convertAmount(total, saleCurrency, 'USD', getCurrentRateId());
            const totalUsd = totalUsdRaw === null ? null : Number(formatDecimal(totalUsdRaw, 2, false));
            const usdRateToVes = resolveRateToVes('USD', getCurrentRateId());
            const creditAbonoContext = isCreditAbonoContext();
            const creditSaleMode = isCreditSaleMode();
            const paymentTarget = creditAbonoContext
                ? Number(formatDecimal(resolveActiveCreditTargetVes(), 2, false))
                : total;
            let paid = 0;
            let changeAssigned = 0;
            state.payments.forEach((payment) => { paid += toNumber(payment.monto_convertido, 0); });
            state.changes.forEach((payment) => { changeAssigned += toNumber(payment.monto_convertido, 0); });
            paid = Number(formatDecimal(paid, 2, false));
            changeAssigned = Number(formatDecimal(changeAssigned, 2, false));
            const pending = Number(formatDecimal(Math.max(0, paymentTarget - paid), 2, false));
            const rawChangeDue = Number(formatDecimal(Math.max(0, paid - paymentTarget), 2, false));
            const changeDue = (creditAbonoContext || creditSaleMode) ? 0 : rawChangeDue;
            const changePending = Number(formatDecimal(Math.max(0, changeDue - changeAssigned), 2, false));
            const changeOverAssigned = Number(formatDecimal(Math.max(0, changeAssigned - changeDue), 2, false));
            const excessPaid = (creditAbonoContext || creditSaleMode)
                ? rawChangeDue
                : 0;

            state.totals = {
                subtotal,
                iva,
                igtf: 0,
                total,
                totalVes,
                totalUsd,
                paid,
                pending,
                change_due: changeDue,
                change_assigned: changeAssigned,
                change_pending: changePending,
                change_over_assigned: changeOverAssigned,
                payment_target: paymentTarget,
                excess_paid: excessPaid,
            };
            if (ui.subtotal instanceof HTMLElement) ui.subtotal.textContent = formatDecimal(subtotal, 2, true);
            if (ui.iva instanceof HTMLElement) ui.iva.textContent = formatDecimal(iva, 2, true);
            if (ui.igtf instanceof HTMLElement) ui.igtf.textContent = '0,00';
            if (ui.totalCurrency instanceof HTMLElement) ui.totalCurrency.textContent = saleCurrency;
            if (ui.total instanceof HTMLElement) ui.total.textContent = formatDecimal(total, 2, true);
            if (ui.totalVes instanceof HTMLElement) ui.totalVes.textContent = formatDecimal(totalVes, 2, true);
            if (ui.totalUsd instanceof HTMLElement) {
                ui.totalUsd.textContent = totalUsd === null ? 'N/D' : formatDecimal(totalUsd, 2, true);
            }
            if (ui.totalUsdRate instanceof HTMLElement) {
                ui.totalUsdRate.textContent = usdRateToVes !== null && usdRateToVes > 0
                    ? `1 USD = VES ${formatDecimal(usdRateToVes, 2, true)}`
                    : 'Sin tasa USD/VES';
            }
            if (ui.paymentBalance instanceof HTMLElement) {
                if (creditAbonoContext) {
                    const creditToleranceVes = resolveCreditVesTolerance();
                    if (excessPaid > creditToleranceVes) {
                        ui.paymentBalance.classList.remove('is-ok');
                        ui.paymentBalance.classList.add('is-warning');
                        ui.paymentBalance.textContent = `Exceso sobre saldo: ${formatSaleCurrencyPair(excessPaid)}`;
                    } else if (pending > 0) {
                        ui.paymentBalance.classList.remove('is-ok');
                        ui.paymentBalance.classList.add('is-warning');
                        ui.paymentBalance.textContent = `Saldo restante: ${formatSaleCurrencyPair(pending)}`;
                    } else {
                        ui.paymentBalance.classList.add('is-ok');
                        ui.paymentBalance.classList.remove('is-warning');
                        ui.paymentBalance.textContent = `Pagado: ${formatSaleCurrencyPair(paid)}`;
                    }
                } else {
                    if (pending <= 0) {
                        ui.paymentBalance.classList.add('is-ok');
                        ui.paymentBalance.classList.remove('is-warning');
                        if (changeDue > 0) {
                            ui.paymentBalance.textContent = `Cambio generado: ${formatSaleCurrencyPair(changeDue)}`;
                        } else {
                            ui.paymentBalance.textContent = `Pagado: ${formatSaleCurrencyPair(paid)}`;
                        }
                    } else {
                        ui.paymentBalance.classList.remove('is-ok');
                        ui.paymentBalance.classList.add('is-warning');
                        ui.paymentBalance.textContent = `Pendiente: ${formatSaleCurrencyPair(pending)}`;
                    }
                }
            }
            if (ui.changeBox instanceof HTMLElement) {
                ui.changeBox.hidden = creditAbonoContext || creditSaleMode || (changeDue <= 0 && state.changes.length === 0);
            }
            if (ui.changeBalance instanceof HTMLElement) {
                if (changeOverAssigned > 0) {
                    ui.changeBalance.classList.remove('is-ok');
                    ui.changeBalance.classList.add('is-warning');
                    ui.changeBalance.textContent = `Exceso asignado: ${formatSaleCurrencyPair(changeOverAssigned)}`;
                } else if (changeDue > 0) {
                    if (changePending > 0) {
                        ui.changeBalance.classList.remove('is-ok');
                        ui.changeBalance.classList.add('is-warning');
                        ui.changeBalance.textContent = `Por asignar: ${formatSaleCurrencyPair(changePending)}`;
                    } else {
                        ui.changeBalance.classList.add('is-ok');
                        ui.changeBalance.classList.remove('is-warning');
                        ui.changeBalance.textContent = `Cambio completo: ${formatSaleCurrencyPair(changeAssigned)}`;
                    }
                } else {
                    ui.changeBalance.classList.remove('is-ok', 'is-warning');
                    ui.changeBalance.textContent = 'Por asignar: VES 0,00 | USD 0,00';
                }
            }
            setPaymentSummaryValue(ui.paymentSummaryTotal, paymentTarget);
            setPaymentSummaryValue(ui.paymentSummaryPaid, paid);
            setPaymentSummaryValue(ui.paymentSummaryPending, pending);
            setPaymentSummaryValue(ui.paymentSummaryChangeDue, changeDue);
            setPaymentSummaryValue(ui.paymentSummaryChangeAssigned, changeAssigned);
            setPaymentSummaryValue(ui.paymentSummaryChangePending, changePending);
            updatePaymentContextUi();
            syncPaymentEquivalentHint();
            persistTicketBackup();
        };

        const ensureProductStock = (product, qtyToAdd = 1) => {
            const unitCode = normalizeUnitCode(product?.unidad || 'UND');
            const unitStep = getQtyStep(unitCode);
            const addQty = normalizeQtyByUnit(qtyToAdd, unitCode, 1);
            const availableAdditionalRaw = getVisibleStockForProduct(product);
            const availableAdditional = unitStep >= 1
                ? Math.max(0, Math.floor(availableAdditionalRaw + 0.0001))
                : Math.max(0, availableAdditionalRaw);
            if (availableAdditional <= 0) {
                notify('warning', `No hay stock disponible para ${product?.nombre || 'este producto'}.`);
                return false;
            }
            const exceedTolerance = unitStep >= 1 ? 0 : 0.0001;
            if (addQty > (availableAdditional + exceedTolerance)) {
                notify('warning', `Stock insuficiente. Disponible adicional: ${formatDecimal(availableAdditional, unitStep >= 1 ? 0 : 4, true)}.`);
                return false;
            }
            return true;
        };

        const addProductToCart = (product, qty = 1) => {
            if (isCreditAbonoContext()) {
                clearCreditContext({ keepPaymentMode: true, keepCustomer: false });
                notify('info', 'Se salio del modo abono para cargar productos en una venta nueva.');
            }
            if (!ensureProductStock(product, qty)) return;
            const key = buildCartLineKey('producto', product.id);
            const unitCode = normalizeUnitCode(product?.unidad || 'UND');
            const unitMeta = getUnitMeta(unitCode);
            const qtyToAdd = normalizeQtyByUnit(qty, unitCode, 1);
            const unit = convertAmount(product.precio_base, product.moneda, 'VES', getCurrentRateId());
            if (unit === null) {
                notify('warning', `No hay tasa para convertir ${product.moneda} a VES.`);
                return;
            }
            const row = state.cart.get(key);
            if (row) {
                row.cantidad = normalizeQtyByUnit(
                    Math.max(0, toNumber(row.cantidad, 0)) + qtyToAdd,
                    unitMeta.code,
                    1
                );
                row.unidad = unitMeta.code;
                row.unidad_label = unitMeta.label;
                row.unidad_decimal = unitMeta.allowDecimal;
                state.cart.set(key, row);
            } else {
                state.cart.set(key, {
                    key,
                    tipo_linea: 'producto',
                    item_id: Number(product.id || 0),
                    sku: String(product.sku || ''),
                    descripcion: String(product.nombre || ''),
                    impuesto_id: product.impuesto_id !== null ? Number(product.impuesto_id) : null,
                    base_price: toNumber(product.precio_base, 0),
                    base_currency: normalizeCurrency(product.moneda),
                    stock_disponible: toNumber(product.stock_disponible, 0),
                    stock_min: toNumber(product.stock_min, 0),
                    precio_unitario: unit,
                    unidad: unitMeta.code,
                    unidad_label: unitMeta.label,
                    unidad_decimal: unitMeta.allowDecimal,
                    cantidad: qtyToAdd,
                    descuento: 0,
                });
            }
            renderCart();
            refreshRenderedProductStockState();
            recalcTotals();
            scheduleReservationSync(120);
        };

        const decrementCartLineFromScanner = (lineKey) => {
            const key = String(lineKey || '').trim();
            if (key === '' || !state.cart.has(key)) return;
            const line = state.cart.get(key);
            if (!line) return;
            const unitCode = normalizeUnitCode(line.unidad || 'UND');
            const step = 1;
            const currentQty = Math.max(0, toNumber(line.cantidad, 0));
            const nextQty = normalizeQtyByUnit(currentQty - step, unitCode, step >= 1 ? 1 : 0.0001);
            const removeTolerance = step >= 1 ? 0.0001 : 0.00005;
            if (currentQty <= (step + removeTolerance) || nextQty <= removeTolerance) {
                state.cart.delete(key);
            } else {
                line.cantidad = nextQty;
                state.cart.set(key, line);
            }
            renderCart();
            refreshRenderedProductStockState();
            recalcTotals();
            scheduleReservationSync(120);
        };

        const repriceCart = () => {
            state.cart.forEach((line) => {
                const unit = convertAmount(line.base_price, line.base_currency, getCurrentCurrency(), getCurrentRateId());
                line.precio_unitario = unit === null ? 0 : unit;
                state.cart.set(line.key, line);
            });
            renderCart();
            renderProducts();
            recalcTotals();
        };

        const addByCodeInput = (rawInput = null, options = {}) => {
            if (!(ui.codeInput instanceof HTMLInputElement)) return false;
            const fromRemoteScan = Boolean(options?.fromRemoteScan);
            const clearOnMissing = Boolean(options?.clearOnMissing);
            const code = normalizeProductCode(rawInput !== null ? rawInput : ui.codeInput.value || '');
            if (code === '') return false;
            if (state.maps.ambiguousProductCodes.has(code)) {
                notify('warning', 'Codigo ambiguo: existe en mas de un producto. Usa busqueda manual por nombre/SKU.');
                if (fromRemoteScan || rawInput !== null || clearOnMissing) {
                    ui.codeInput.value = '';
                    ui.codeInput.focus();
                }
                return false;
            }
            const product = state.maps.productByCode.get(code);
            if (!product) {
                notify('warning', 'No se encontro producto para ese codigo.');
                if (fromRemoteScan || rawInput !== null || clearOnMissing) {
                    ui.codeInput.value = '';
                    ui.codeInput.focus();
                }
                return false;
            }
            addProductToCart(product, 1);
            if (rawInput === null || fromRemoteScan) {
                ui.codeInput.value = '';
                ui.codeInput.focus();
            } else {
                ui.codeInput.value = '';
            }
            return true;
        };

        const collectItemsPayload = () => Array.from(state.cart.values()).map((line) => ({
            tipo_linea: String(line.tipo_linea || 'producto'),
            item_id: Number(line.item_id || 0),
            descripcion: String(line.descripcion || ''),
            cantidad: formatDecimal(
                normalizeQtyByUnit(line.cantidad, line.unidad || 'UND', 1),
                getQtyStep(line.unidad || 'UND') >= 1 ? 0 : 4,
                false
            ),
            precio_unitario: formatDecimal(Math.max(0, toNumber(line.precio_unitario, 0)), 4, false),
            descuento: formatDecimal(0, 2, false),
            impuesto_id: line.impuesto_id !== null ? Number(line.impuesto_id) : null,
        }));

        const collectPaymentsPayload = () => state.payments.map((row) => ({
            metodo_pago_id: Number(row.metodo_pago_id || 0),
            monto: formatDecimal(Math.max(0, toNumber(row.monto, 0)), 2, false),
            moneda: normalizeCurrency(row.moneda),
            tasa_id: row.tasa_id !== null ? Number(row.tasa_id) : null,
            referencia: row.referencia || null,
        }));

        const collectChangesPayload = () => state.changes.map((row) => ({
            metodo_pago_id: Number(row.metodo_pago_id || 0),
            monto: formatDecimal(Math.max(0, toNumber(row.monto, 0)), 2, false),
            moneda: normalizeCurrency(row.moneda),
            tasa_id: row.tasa_id !== null ? Number(row.tasa_id) : null,
            referencia: row.referencia || null,
        }));

        const applyQtyInputChange = (lineKey, line, inputEl, finalize = false) => {
            if (!(inputEl instanceof HTMLInputElement)) return;

            const unitCode = normalizeUnitCode(line.unidad || 'UND');
            const unitStep = getQtyStep(unitCode);
            const rawValue = String(inputEl.value || '').trim();
            const fallbackQty = unitStep >= 1 ? 1 : 0.0001;

            if (rawValue === '') {
                if (!finalize) return;
                line.cantidad = fallbackQty;
                state.cart.set(lineKey, line);
                renderCart();
                refreshRenderedProductStockState();
                recalcTotals();
                scheduleReservationSync(120);
                return;
            }

            const requested = normalizeQtyByUnit(rawValue, unitCode, fallbackQty);
            const product = String(line.tipo_linea || 'producto') === 'producto'
                ? state.maps.productById.get(Number(line.item_id || 0))
                : null;
            const maxAllowedRaw = product
                ? getVisibleStockForProduct(product, lineKey)
                : normalizeStockByUnit(line.stock_disponible, unitCode);
            const maxAllowed = unitStep >= 1
                ? Math.max(0, Math.floor(maxAllowedRaw + 0.0001))
                : maxAllowedRaw;

            if (maxAllowed <= 0) {
                if (finalize) {
                    notify('warning', `Sin stock para ${line.descripcion || 'este producto'}.`);
                    state.cart.delete(lineKey);
                    renderCart();
                    refreshRenderedProductStockState();
                    recalcTotals();
                    scheduleReservationSync(80);
                }
                return;
            }

            const exceedTolerance = unitStep >= 1 ? 0 : 0.0001;
            if (requested > (maxAllowed + exceedTolerance)) {
                line.cantidad = maxAllowed;
                if (finalize) {
                    notify('warning', `Stock maximo disponible: ${formatDecimal(maxAllowed, unitStep >= 1 ? 0 : 4, true)}.`);
                }
            } else {
                line.cantidad = requested;
            }

            state.cart.set(lineKey, line);
            if (finalize) {
                renderCart();
            }
            refreshRenderedProductStockState();
            recalcTotals();
            scheduleReservationSync(finalize ? 120 : 220);
        };

        const validateCartStockBeforeSubmit = () => {
            for (const line of state.cart.values()) {
                if (String(line.tipo_linea || 'producto') !== 'producto') continue;
                const productId = Number(line.item_id || 0);
                if (productId <= 0) continue;
                const product = state.maps.productById.get(productId);
                const unitCode = normalizeUnitCode(line.unidad || product?.unidad || 'UND');
                const unitStep = getQtyStep(unitCode);
                const qty = normalizeQtyByUnit(line.cantidad, unitCode, 1);
                const availableRaw = product
                    ? getVisibleStockForProduct(product, line.key)
                    : normalizeStockByUnit(line.stock_disponible, unitCode);
                const available = unitStep >= 1
                    ? Math.max(0, Math.floor(availableRaw + 0.0001))
                    : Math.max(0, availableRaw);
                const label = String(line.descripcion || `Producto ${productId}`);
                if (available <= 0) {
                    notify('warning', `Sin stock para ${label}.`);
                    return false;
                }
                const exceedTolerance = unitStep >= 1 ? 0 : 0.0001;
                if (qty > (available + exceedTolerance)) {
                    notify('warning', `La cantidad de ${label} supera el stock disponible.`);
                    return false;
                }
            }
            return true;
        };

        const collectSalePayload = (includePayments = false) => {
            if (isCreditAbonoContext()) {
                notify('warning', 'La cuenta a credito cargada esta en modo abono. Libera el contexto si deseas cobrar una venta nueva.');
                return null;
            }
            const branchId = Number(ui.branch?.value || 0);
            if (branchId <= 0) {
                notify('warning', 'Selecciona una sucursal.');
                ui.branch?.focus();
                return null;
            }
            const webCartBranchId = Number(state.activeWebCartBranchId || 0);
            if (webCartBranchId > 0 && Number(state.activeWebCartId || 0) > 0 && branchId !== webCartBranchId) {
                notify('warning', 'El carrito web activo pertenece a otra sucursal. Ajusta la sucursal antes de finalizar.');
                if (ui.branch instanceof HTMLSelectElement) {
                    ui.branch.value = String(webCartBranchId);
                    ui.branch.focus();
                }
                return null;
            }
            const customerId = Number(state.customerId || 0);
            if (customerId <= 0) {
                notify('warning', 'Debes seleccionar un cliente antes de registrar la venta.');
                focusCustomerSearch();
                return null;
            }
            const saleRateId = Number(getCurrentRateId() || 0);
            if (saleRateId <= 0) {
                notify('warning', 'Debes tener una tasa USD/VES activa para registrar la venta.');
                setMobilePanel('side');
                return null;
            }
            const items = collectItemsPayload();
            if (!items.length) {
                notify('warning', 'Agrega al menos un producto.');
                return null;
            }
            if (!validateCartStockBeforeSubmit()) return null;
            const payload = {
                sucursal_id: branchId,
                cliente_id: customerId,
                documento_numero: getOrCreateDocumentNumber(),
                tipo_documento: String(ui.docType?.value || 'ticket'),
                fecha: getOrCreateSaleDateInput(),
                moneda: 'VES',
                tasa_id: saleRateId,
                igtf: formatDecimal(0, 2, false),
                pos_reserva_token: ensureReservationToken(),
                items,
            };
            if (includePayments) {
                payload.modo_cobro = isCreditSaleMode() ? 'credito' : 'contado';
                payload.pagos = collectPaymentsPayload();
                payload.cambios = isCreditSaleMode() ? [] : collectChangesPayload();
                if (state.activeWebCartId && Number(state.activeWebCartId) > 0) {
                    payload.carrito_web_id = Number(state.activeWebCartId);
                }
            }
            if (state.activeDraftId && Number(state.activeDraftId) > 0) {
                payload.venta_id = Number(state.activeDraftId);
            }
            return payload;
        };

        const collectCreditPaymentPayload = () => {
            if (!isCreditAbonoContext()) {
                notify('warning', 'No hay cuenta a credito activa para registrar abono.');
                return null;
            }
            const creditId = Number(state.activeCreditId || 0);
            if (creditId <= 0) {
                notify('warning', 'La cuenta a credito seleccionada no es valida.');
                return null;
            }
            const branchId = Number(ui.branch?.value || 0);
            const creditBranchId = Number(state.activeCredit?.sucursal_id || 0);
            if (branchId <= 0 || creditBranchId <= 0 || branchId !== creditBranchId) {
                notify('warning', 'El abono debe registrarse en la misma sucursal de la venta a credito.');
                if (ui.branch instanceof HTMLSelectElement && creditBranchId > 0) {
                    ui.branch.value = String(creditBranchId);
                    ui.branch.focus();
                }
                return null;
            }
            if (!state.payments.length) {
                notify('warning', 'Debes registrar al menos un pago para el abono.');
                focusPaymentAmount();
                return null;
            }
            if (state.changes.length > 0) {
                notify('warning', 'Los abonos de credito no admiten cambio.');
                return null;
            }
            const maxTarget = Number(formatDecimal(resolveActiveCreditTargetVes(), 2, false));
            const paidVes = Number(formatDecimal(
                state.payments.reduce((carry, row) => carry + toNumber(row?.monto_convertido || 0, 0), 0),
                2,
                false
            ));
            if (paidVes <= 0) {
                notify('warning', 'El monto del abono debe ser mayor a cero.');
                return null;
            }
            const creditToleranceVes = resolveCreditVesTolerance();
            if (maxTarget > 0 && paidVes > (maxTarget + creditToleranceVes)) {
                notify('warning', `El abono excede el saldo disponible (${formatVesDisplay(maxTarget)}).`);
                return null;
            }

            const payload = {
                sucursal_id: branchId,
                pagos: collectPaymentsPayload(),
            };
            const rateId = Number(getCurrentRateId() || 0);
            if (rateId > 0) {
                payload.tasa_id = rateId;
            }
            return {
                credit_id: creditId,
                payload,
            };
        };

        const saveDraft = async () => {
            const payload = collectSalePayload(false);
            if (!payload) return false;
            const draftId = Number(state.activeDraftId || 0);
            const editMode = draftId > 0;
            const requestUrl = editMode ? buildSaleUrl(urls.updateTemplate, draftId) : urls.store;
            const method = editMode ? 'PUT' : 'POST';
            if (requestUrl === '') {
                notify('error', 'No existe una ruta valida para guardar borradores.');
                return false;
            }
            setLoading(true);
            try {
                const response = await fetch(requestUrl, {
                    method,
                    headers: buildJsonHeaders(true),
                    body: JSON.stringify(payload),
                });
                const body = await response.json().catch(() => ({}));
                if (!response.ok || body?.ok === false) {
                    if (response.status === 423) {
                        notify('warning', body?.message || 'Este borrador esta bloqueado en otro dispositivo.');
                    } else {
                        notify('error', body?.message || 'No se pudo guardar el borrador.');
                    }
                    return false;
                }
                if (!editMode) {
                    const createdId = Number(body?.data?.id || 0);
                    if (createdId > 0) {
                        state.activeDraftId = createdId;
                    }
                }
                syncDraftPill();
                scheduleReservationSync(40);
                notify('success', body?.message || (editMode ? 'Borrador actualizado.' : 'Borrador guardado.'));
                return true;
            } catch {
                notify('error', 'Error de conexion guardando borrador.');
                return false;
            } finally {
                setLoading(false);
            }
        };

        const clearTicket = async (options = {}) => {
            const silentWebCartRelease = Boolean(options?.silentWebCartRelease);
            const currentDraftId = Number(state.activeDraftId || 0);
            if (currentDraftId > 0) {
                const released = await unlockDraftById(currentDraftId, false);
                if (!released) return false;
            }
            const currentWebCartId = Number(state.activeWebCartId || 0);
            if (currentWebCartId > 0) {
                const releasedWebCart = await releaseWebCartById(currentWebCartId, silentWebCartRelease, true);
                if (!releasedWebCart) return false;
            }
            paymentModal?.hide();
            state.cart = new Map();
            state.payments = [];
            state.changes = [];
            clearDraftContext();
            setSelectedCustomer(null);
            state.disableReservationSync = false;
            renderCart();
            renderProducts();
            renderPayments();
            recalcTotals();
            clearTicketBackup();
            if (currentDraftId <= 0) {
                await syncReservationsNow();
            }
            return true;
        };

        const resolvePendingSaleBeforeExit = async () => {
            const decision = await askExitDraftDecision();
            if (decision === 'cancel') return false;
            if (decision === 'save') {
                return await saveDraft();
            }
            if (decision === 'discard') {
                return await clearTicket();
            }
            return true;
        };

        const runSecureExitFlow = async (adminPassword = '') => {
            if (state.exitFlowInProgress) return false;
            state.exitFlowInProgress = true;
            try {
                const authorization = await authorizeSecureExit(adminPassword);
                if (!authorization?.ok) return false;
                const proceed = await resolvePendingSaleBeforeExit();
                if (!proceed) return false;
                navigateOutOfPos(String(authorization.redirectUrl || urls.dashboard || '/'));
                return true;
            } finally {
                state.exitFlowInProgress = false;
            }
        };

        const runBackNavigationExitFlow = async () => {
            if (state.exitFlowInProgress) return false;
            state.exitFlowInProgress = true;
            try {
                const proceed = await resolvePendingSaleBeforeExit();
                if (!proceed) return false;
                navigateOutOfPos(String(urls.dashboard || '/'));
                return true;
            } finally {
                state.exitFlowInProgress = false;
            }
        };

        const armBackNavigationGuard = () => {
            if (state.backGuardArmed) return;
            if (!window.history || typeof window.history.pushState !== 'function') return;
            state.backGuardArmed = true;
            try {
                window.history.pushState(
                    {
                        ...(window.history.state && typeof window.history.state === 'object' ? window.history.state : {}),
                        __pos_guard: true,
                        __pos_guard_ts: Date.now(),
                    },
                    document.title,
                    window.location.href
                );
            } catch {
                // Ignore browsers that block pushState in this context.
            }
        };

        const rearmBackNavigationGuard = () => {
            if (!window.history || typeof window.history.pushState !== 'function') return;
            try {
                window.history.pushState(
                    {
                        ...(window.history.state && typeof window.history.state === 'object' ? window.history.state : {}),
                        __pos_guard: true,
                        __pos_guard_ts: Date.now(),
                    },
                    document.title,
                    window.location.href
                );
            } catch {
                // Ignore browsers that block pushState in this context.
            }
        };

        const consumeStockFromCart = () => {
            const demandByProduct = buildCartDemandByProduct();
            demandByProduct.forEach((qty, productId) => {
                const product = state.maps.productById.get(productId);
                if (!product) return;
                const available = Math.max(0, toNumber(product.stock_disponible, 0));
                product.stock_disponible = Math.max(0, available - qty);
                state.maps.productById.set(productId, product);
            });
        };

        const finalizeSale = async () => {
            const creditAbonoContext = isCreditAbonoContext();
            const creditSaleMode = isCreditSaleMode();
            const requiresCashSession = currentEquipoUsesCashRegister() && saleHasCashMovements();
            if (requiresCashSession && !state.cash?.abierta && !currentEquipoAutoOpenCash()) {
                notify('warning', 'Debes abrir caja antes de registrar pagos o cambio en efectivo.');
                return;
            }
            if (creditAbonoContext) {
                if (urls.creditPayTemplate === '') {
                    notify('error', 'No existe una ruta valida para registrar abonos a credito.');
                    return;
                }
                const creditPayload = collectCreditPaymentPayload();
                if (!creditPayload) return;
                const confirmed = await confirmAction(
                    'Registrar abono',
                    'Se registrara el abono en la cuenta seleccionada y se actualizara el saldo pendiente.',
                    'Si, registrar'
                );
                if (!confirmed) return;

                setSaleProcessing(true, 'Registrando abono de credito...');
                setLoading(true);
                try {
                    const response = await fetch(buildSaleUrl(urls.creditPayTemplate, creditPayload.credit_id), {
                        method: 'POST',
                        headers: buildJsonHeaders(true),
                        body: JSON.stringify(creditPayload.payload),
                    });
                    const body = await response.json().catch(() => ({}));
                    if (!response.ok || body?.ok === false) {
                        notify(
                            response.status === 422 || response.status === 423 || response.status === 409 ? 'warning' : 'error',
                            extractApiErrorMessage(body, 'No se pudo registrar el abono de credito.')
                        );
                        return;
                    }

                    if (body?.data?.caja) {
                        state.cash = body.data.caja;
                        syncCashPill();
                        syncBranchFromCashState();
                    }

                    const nextCredit = normalizeCreditSnapshot(body?.data?.credito || null);
                    const wasPaid = nextCredit && (nextCredit.estado === 'pagado' || toNumber(nextCredit.saldo_usd || 0, 0) <= 0.009);
                    const branchForRelease = Number(
                        state.activeCredit?.sucursal_id
                        || nextCredit?.sucursal_id
                        || ui.branch?.value
                        || 0
                    );

                    // Siempre limpiar el panel luego de registrar abono (parcial o total).
                    state.cart = new Map();
                    state.payments = [];
                    state.changes = [];
                    state.activeDraftId = null;
                    state.saleMeta.documento_numero = null;
                    state.saleMeta.fecha_input = null;
                    clearWebCartContext(false);
                    clearCreditContext({
                        keepPaymentMode: false,
                        keepCustomer: false,
                        branchId: branchForRelease,
                        silentRelease: true,
                    });
                    state.disableReservationSync = false;
                    renderCart();
                    renderProducts();
                    renderPayments();
                    recalcTotals();
                    clearTicketBackup();
                    paymentModal?.hide();
                    notify('success', body?.message || (wasPaid ? 'Cuenta a credito saldada correctamente.' : 'Abono registrado correctamente.'));
                    if (draftModalEl instanceof HTMLElement && draftModalEl.classList.contains('show')) {
                        fetchCreditRows(String(draftUi.search?.value || ''));
                    }
                    return;
                } catch {
                    notify('error', 'Error de conexion registrando el abono de credito.');
                    return;
                } finally {
                    setLoading(false);
                    setSaleProcessing(false);
                }
            }

            if (!creditSaleMode && !state.payments.length) {
                notify('warning', 'Debes registrar pagos para emitir.');
                return;
            }
            if (!creditSaleMode && state.totals.pending > 0) {
                notify('warning', 'El monto pagado no cubre el total.');
                return;
            }
            if (creditSaleMode) {
                if (state.changes.length > 0 || toNumber(state.totals.change_assigned || 0, 0) > 0.009) {
                    notify('warning', 'Las ventas a credito no admiten cambio.');
                    return;
                }
                if (toNumber(state.totals.paid || 0, 0) >= (toNumber(state.totals.total || 0, 0) - 0.009)) {
                    notify('warning', 'La venta quedaria completamente pagada. Usa modo contado en lugar de credito.');
                    return;
                }
            } else {
                if (state.totals.change_pending > 0) {
                    notify('warning', 'Debes asignar todo el cambio antes de emitir.');
                    return;
                }
                if (state.totals.change_over_assigned > 0) {
                    notify('warning', 'El cambio asignado excede el cambio real de la venta.');
                    return;
                }
            }

            const payload = collectSalePayload(true);
            if (!payload) return;
            const confirmed = await confirmAction(
                creditSaleMode ? 'Emitir a credito' : 'Cobrar y emitir',
                creditSaleMode
                    ? 'Se emitira la venta a credito y el saldo pendiente quedara registrado en USD.'
                    : 'Se emitira el documento y se descontara stock.',
                creditSaleMode ? 'Si, emitir credito' : 'Si, cobrar'
            );
            if (!confirmed) return;

            setSaleProcessing(true, creditSaleMode ? 'Registrando venta a credito...' : 'Registrando venta...');
            setLoading(true);
            try {
                const response = await fetch(urls.finalize, {
                    method: 'POST',
                    headers: buildJsonHeaders(true),
                    body: JSON.stringify(payload),
                });
                const body = await response.json().catch(() => ({}));
                if (!response.ok || body?.ok === false) {
                    if (response.status === 423) {
                        notify('warning', body?.message || 'Este borrador esta bloqueado en otro dispositivo.');
                    } else {
                        notify(
                            response.status === 422 ? 'warning' : 'error',
                            extractApiErrorMessage(body, 'No se pudo finalizar la venta.')
                        );
                    }
                    return;
                }
                if (body?.data?.caja) {
                    state.cash = body.data.caja;
                    syncCashPill();
                    syncBranchFromCashState();
                }
                rememberLastPrintedSale(body?.data?.sale || { id: body?.data?.id, documento_numero: body?.data?.sale?.documento_numero });
                paymentModal?.hide();
                consumeStockFromCart();
                await clearTicket({ silentWebCartRelease: true });
                renderProducts();
                notify('success', body?.message || (creditSaleMode ? 'Venta emitida a credito.' : 'Venta cobrada y emitida.'));
                handlePrintingResult(body?.data?.printing || null, 'No se pudo procesar la impresion del ticket.');
                if (draftModalEl instanceof HTMLElement && draftModalEl.classList.contains('show')) {
                    fetchCreditRows(String(draftUi.search?.value || ''));
                }
                ui.codeInput?.focus();
            } catch {
                notify('error', 'Error de conexion finalizando venta.');
            } finally {
                setLoading(false);
                setSaleProcessing(false);
            }
        };

        const buildCashStatusUrl = (detail = false) => {
            if (!detail) return urls.cashStatus;
            try {
                const url = new URL(urls.cashStatus, window.location.href);
                url.searchParams.set('detalle', '1');
                return url.toString();
            } catch {
                return urls.cashStatus;
            }
        };

        const refreshCashStatus = async (detail = false) => {
            try {
                const response = await fetch(buildCashStatusUrl(detail), {
                    headers: buildJsonHeaders(false, false),
                });
                const body = await response.json().catch(() => ({}));
                if (!response.ok || body?.ok === false) return false;
                state.cash = body.data || null;
                syncCashPill();
                syncBranchFromCashState();
                return true;
            } catch {
                return false;
            }
        };

        const openCash = async () => {
            const aperturas = collectCashOpenRows();
            const note = String(cashOpenForm.note?.value || '').trim();
            setLoading(true);
            try {
                const response = await fetch(urls.cashOpen, {
                    method: 'POST',
                    headers: buildJsonHeaders(true),
                    body: JSON.stringify({
                        aperturas,
                        observaciones: note || null,
                    }),
                });
                const body = await response.json().catch(() => ({}));
                if (!response.ok || body?.ok === false) {
                    notify('error', body?.message || 'No se pudo abrir caja.');
                    return;
                }
                state.cash = body.data || null;
                syncCashPill();
                syncBranchFromCashState(true);
                cashOpenModal?.hide();
                notify('success', body?.message || 'Caja abierta.');
            } catch {
                notify('error', 'Error de conexion abriendo caja.');
            } finally {
                setLoading(false);
            }
        };

        const openCashOpenModal = () => {
            if (!(cashOpenModalEl instanceof HTMLElement) || !cashOpenModal) {
                notify('error', 'La ventana de apertura de caja no esta disponible.');
                return;
            }
            renderCashOpenRows();
            cashOpenModal.show();
        };

        const resolveCashCloseSaleCondition = (row) => {
            const raw = trimText(row?.condicion_cobro || row?.condicion_cobro_label).toLowerCase();
            const isCredit = raw.includes('credit') || raw.includes('credito');
            return {
                rowClass: isCredit ? 'is-credit' : 'is-cash',
                chipClass: isCredit ? 'is-credit' : 'is-cash',
                label: trimText(row?.condicion_cobro_label) || (isCredit ? 'Credito' : 'Contado'),
            };
        };

        const findCashCloseSaleById = (saleId) => {
            const id = Number(saleId || 0);
            if (id <= 0) return null;
            const summary = getCashCloseSummary();
            const saleRows = Array.isArray(summary?.facturas) ? summary.facturas : [];
            return saleRows.find((row) => Number(row?.id || 0) === id) || null;
        };

        const renderCashCloseSaleView = (row, saleSnapshot = null, options = {}) => {
            if (!row || !cashCloseSaleViewModalEl) return;

            const loading = Boolean(options?.loading);
            const condition = resolveCashCloseSaleCondition(row);
            const title = trimText(row?.documento_numero || '');
            const dateLabel = trimText(row?.fecha_label || row?.fecha || '');
            const customerLabel = trimText(row?.cliente || 'Cliente no disponible');
            const totalVes = formatVesDisplay(row?.total_ves || 0);

            if (cashCloseSaleViewUi.title instanceof HTMLElement) {
                cashCloseSaleViewUi.title.textContent = title !== '' ? `Factura ${title}` : `Factura #${Number(row?.id || 0)}`;
            }
            if (cashCloseSaleViewUi.condition instanceof HTMLElement) {
                cashCloseSaleViewUi.condition.hidden = false;
                cashCloseSaleViewUi.condition.textContent = condition.label;
                cashCloseSaleViewUi.condition.classList.remove('is-cash', 'is-credit');
                cashCloseSaleViewUi.condition.classList.add(condition.chipClass);
            }
            if (cashCloseSaleViewUi.customer instanceof HTMLElement) {
                cashCloseSaleViewUi.customer.textContent = customerLabel;
            }
            if (cashCloseSaleViewUi.date instanceof HTMLElement) {
                cashCloseSaleViewUi.date.textContent = dateLabel !== '' ? dateLabel : 'Sin fecha';
            }
            if (cashCloseSaleViewUi.total instanceof HTMLElement) {
                cashCloseSaleViewUi.total.textContent = totalVes;
            }
            if (cashCloseSaleViewUi.helper instanceof HTMLElement) {
                cashCloseSaleViewUi.helper.textContent = loading
                    ? 'Cargando detalle de la factura...'
                    : 'Visualizacion en solo lectura.';
            }
            if (!(cashCloseSaleViewUi.items instanceof HTMLElement)) return;

            if (loading) {
                cashCloseSaleViewUi.items.innerHTML = '<div class="ventas-pos-empty">Cargando detalle de la factura...</div>';
                return;
            }

            const snapshot = saleSnapshot && typeof saleSnapshot === 'object' ? saleSnapshot : null;
            const detailRows = Array.isArray(snapshot?.items) ? snapshot.items : [];
            if (detailRows.length === 0) {
                cashCloseSaleViewUi.items.innerHTML = '<div class="ventas-pos-empty">No hay detalle disponible para esta factura.</div>';
                return;
            }

            const docCurrency = normalizeCurrency(snapshot?.moneda || 'VES');
            cashCloseSaleViewUi.items.innerHTML = detailRows.map((item) => {
                const description = trimText(item?.descripcion || item?.sku || 'Item');
                const qty = formatDecimal(toNumber(item?.cantidad || 0, 0), 2, true);
                const unitPrice = formatCurrencyDisplay(item?.precio_unitario || 0, docCurrency);
                const lineTotal = formatCurrencyDisplay(item?.total || 0, docCurrency);
                return `
                    <article class="ventas-pos-cash-sale-view-item">
                        <div class="ventas-pos-cash-sale-view-item-main">
                            <p>${e(description)}</p>
                            <small>${e(`${qty} x ${unitPrice}`)}</small>
                        </div>
                        <strong>${e(lineTotal)}</strong>
                    </article>
                `;
            }).join('');
        };

        const openCashCloseSaleView = async (saleId) => {
            const id = Number(saleId || 0);
            if (id <= 0 || !cashCloseSaleViewModal) return;

            const row = findCashCloseSaleById(id);
            if (!row) {
                notify('warning', 'No se encontro la factura seleccionada en el cierre actual.');
                return;
            }

            renderCashCloseSaleView(row, null, { loading: true });
            cashCloseSaleViewModal.show();

            const showUrl = buildSaleUrl(urls.showTemplate, id);
            if (showUrl === '') {
                renderCashCloseSaleView(row, null, { loading: false });
                return;
            }

            try {
                const response = await fetch(showUrl, {
                    headers: buildJsonHeaders(false, false),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload?.ok === false) {
                    renderCashCloseSaleView(row, null, { loading: false });
                    return;
                }
                renderCashCloseSaleView(row, payload?.data || null, { loading: false });
            } catch {
                renderCashCloseSaleView(row, null, { loading: false });
            }
        };

        const renderCashCloseSummary = () => {
            try {
                const summary = getCashCloseSummary();
                if (!summary) {
                    if (cashCloseUi.overview instanceof HTMLElement) cashCloseUi.overview.innerHTML = '<div class="ventas-pos-empty">No hay datos de cierre disponibles.</div>';
                    if (cashCloseUi.methods instanceof HTMLElement) cashCloseUi.methods.innerHTML = '<div class="ventas-pos-empty">Sin movimientos registrados.</div>';
                    if (cashCloseUi.arqueo instanceof HTMLElement) cashCloseUi.arqueo.innerHTML = '<div class="ventas-pos-empty">Sin datos de arqueo disponibles.</div>';
                    if (cashCloseUi.declarations instanceof HTMLElement) cashCloseUi.declarations.innerHTML = '<div class="ventas-pos-empty">Sin metodos declarables para este cierre.</div>';
                    if (cashCloseUi.sales instanceof HTMLElement) cashCloseUi.sales.innerHTML = '<div class="ventas-pos-empty">No hay facturas emitidas en esta sesion.</div>';
                    return;
                }

                const totals = summary.totales && typeof summary.totales === 'object' ? summary.totales : {};
                const opening = summary.apertura && typeof summary.apertura === 'object' ? summary.apertura : {};
                const closingRateLabel = String(summary.tasa_cierre_usd_ves_label || '').trim();
                const creditIssuedCount = Number(totals.creditos_emitidos_count || 0);
                const creditInstallmentsCount = Number(totals.abonos_credito_count || 0);
                const creditPendingUsd = Number(totals.saldo_credito_pendiente_usd || 0);
                const openingRows = Array.isArray(opening.detalles) ? opening.detalles : [];
                const methodRows = getCashCloseMethods(summary).filter((row) => (
                    Number(row?.movimientos || 0) > 0
                    || Math.abs(toNumber(row?.monto_apertura_ves || 0, 0)) > 0.009
                    || Boolean(row?.requiere_declaracion_cierre)
                ));
                const arqueoRows = Array.isArray(summary.arqueo) ? summary.arqueo : [];
                const declarationRows = getCashCloseMethods(summary, true);
                const notes = [
                    String(summary.observaciones_apertura || '').trim() !== '' ? `Apertura: ${String(summary.observaciones_apertura || '').trim()}` : '',
                    String(summary.observaciones_cierre || '').trim() !== '' ? `Cierre: ${String(summary.observaciones_cierre || '').trim()}` : '',
                ].filter((value) => value !== '');

                if (cashCloseUi.overview instanceof HTMLElement) {
                    cashCloseUi.overview.innerHTML = `
                    <article class="ventas-pos-cash-close-card">
                        <span>Sesion</span>
                        <strong>#${e(String(summary.sesion_id || '0'))}</strong>
                        <small>Abierta: ${e(String(summary.abierta_en || 'N/D'))}</small>
                        <small>${String(summary.estado || 'abierta').toLowerCase() === 'cerrada' ? `Cerrada: ${e(String(summary.cerrada_en || 'N/D'))}` : 'Caja actualmente abierta'}</small>
                    </article>
                    <article class="ventas-pos-cash-close-card">
                        <span>Apertura</span>
                        <strong>${e(formatVesDisplay(opening.total_ves || 0))}</strong>
                        ${openingRows.length
                            ? openingRows.slice(0, 3).map((row) => `<small>${e(String(row?.nombre || 'Metodo'))}: ${e(formatCurrencyDisplay(row?.monto || 0, row?.moneda || 'VES'))}</small>`).join('')
                            : '<small>Sin montos de apertura declarados.</small>'}
                    </article>
                    <article class="ventas-pos-cash-close-card">
                        <span>Totales</span>
                        <strong>${e(formatVesDisplay(totals.ventas_total_ves || 0))}</strong>
                        <small>Facturas emitidas: ${e(String(totals.facturas_emitidas || 0))}</small>
                        <small>Cobros: ${e(formatVesDisplay(totals.cobros_total_ves || 0))}</small>
                        <small>Cambio: ${e(formatVesDisplay(totals.cambios_total_ves || 0))}</small>
                        ${creditIssuedCount > 0 ? `<small>Creditos emitidos: ${e(String(creditIssuedCount))} | USD ${e(formatDecimal(totals.creditos_emitidos_total_usd || 0, 2, true))}</small>` : ''}
                        ${creditInstallmentsCount > 0 ? `<small>Abonos credito: ${e(String(creditInstallmentsCount))} | USD ${e(formatDecimal(totals.abonos_credito_total_usd || 0, 2, true))}</small>` : ''}
                    </article>
                    <article class="ventas-pos-cash-close-card">
                        <span>Arqueo</span>
                        <strong>${e(formatVesDisplay(totals.teorico_arqueo_total_ves || 0))}</strong>
                        <small>Neto operacion: ${e(formatVesDisplay(totals.neto_operacion_ves || 0))}</small>
                        ${creditPendingUsd > 0 ? `<small>Saldo credito pendiente: USD ${e(formatDecimal(creditPendingUsd, 2, true))}</small>` : ''}
                        <small>${closingRateLabel !== '' ? `USD/VES cierre: ${e(closingRateLabel)}` : 'Sin tasa USD/VES disponible'}</small>
                        <small>${notes.length ? e(notes.join(' | ')) : 'Sin observaciones registradas.'}</small>
                    </article>
                `;
                }

                if (cashCloseUi.methods instanceof HTMLElement) {
                    cashCloseUi.methods.innerHTML = methodRows.length
                        ? methodRows.map((row) => `
                        <article class="ventas-pos-cash-close-row">
                            <div class="ventas-pos-cash-close-main">
                                <p>${e(String(row?.nombre || 'Medio'))}</p>
                                <small>Cobros venta: ${e(formatCurrencyDisplay((row?.monto_cobros_ventas ?? row?.monto_cobros ?? 0), row?.moneda || 'VES'))}</small>
                                <small>Cobros credito: ${e(formatCurrencyDisplay(row?.monto_cobros_credito || 0, row?.moneda || 'VES'))}</small>
                                <small>Cambio: ${e(formatCurrencyDisplay(row?.monto_cambios || 0, row?.moneda || 'VES'))}</small>
                                <small>Neto VES: ${e(formatVesDisplay(row?.monto_neto_ves || 0))}</small>
                            </div>
                            <div class="ventas-pos-cash-close-side">
                                <strong>${e(formatCurrencyDisplay(row?.monto_neto || 0, row?.moneda || 'VES'))}</strong>
                                <small>${e(String(row?.movimientos || 0))} movimientos</small>
                            </div>
                        </article>
                    `).join('')
                        : '<div class="ventas-pos-empty">Sin movimientos registrados.</div>';
                }

                if (cashCloseUi.arqueo instanceof HTMLElement) {
                    cashCloseUi.arqueo.innerHTML = arqueoRows.length
                        ? arqueoRows.map((row) => {
                        const differenceClass = getCashCloseDifferenceClass(row?.diferencia_ves || 0);
                        return `
                            <article class="ventas-pos-cash-close-row">
                                <div class="ventas-pos-cash-close-main">
                                    <p>${e(String(row?.nombre || 'Saldo'))}</p>
                                    <small>Apertura: ${e(formatCurrencyDisplay(row?.monto_apertura || 0, row?.moneda || 'VES'))}</small>
                                    <small>Cobros: ${e(formatCurrencyDisplay(row?.monto_cobros || 0, row?.moneda || 'VES'))}</small>
                                    <small>Cambio: ${e(formatCurrencyDisplay(row?.monto_cambios || 0, row?.moneda || 'VES'))}</small>
                                    <small>Teorico: ${e(formatCurrencyDisplay(row?.monto_teorico || 0, row?.moneda || 'VES'))}</small>
                                </div>
                                <div class="ventas-pos-cash-close-side">
                                    <strong>${e(formatCurrencyDisplay(row?.monto_cierre_declarado ?? row?.monto_cierre_declarado_default ?? 0, row?.moneda || 'VES'))}</strong>
                                    <small class="ventas-pos-cash-close-diff ${differenceClass}">Dif. ${e(formatSignedVesDisplay(row?.diferencia_ves || 0))}</small>
                                </div>
                            </article>
                        `;
                    }).join('')
                        : '<div class="ventas-pos-empty">Sin datos de arqueo disponibles.</div>';
                }

                if (cashCloseUi.declarations instanceof HTMLElement) {
                    cashCloseUi.declarations.innerHTML = declarationRows.length
                        ? declarationRows.map((row) => `
                        <div class="ventas-pos-cash-dynamic-row" data-cash-close-method="${e(String(row?.metodo_pago_id || 0))}">
                            <div class="ventas-pos-cash-dynamic-main">
                                <label class="form-label mb-1" for="pos_cash_close_method_${e(String(row?.metodo_pago_id || 0))}">${e(String(row?.nombre || 'Metodo'))}</label>
                                <small>Teorico: ${e(formatCurrencyDisplay(row?.monto_teorico || 0, row?.moneda || 'VES'))}</small>
                                <small>Equiv. VES: ${e(formatVesDisplay(row?.monto_teorico_ves || 0))}</small>
                            </div>
                            <div class="ventas-pos-cash-dynamic-input">
                                <input
                                    id="pos_cash_close_method_${e(String(row?.metodo_pago_id || 0))}"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    class="form-control js-pos-cash-close-row-amount"
                                    data-method-id="${e(String(row?.metodo_pago_id || 0))}"
                                    value="${e(formatDecimal(toNumber(row?.monto_cierre_declarado ?? row?.monto_cierre_declarado_default ?? 0, 0), 2, false))}"
                                >
                            </div>
                        </div>
                    `).join('')
                        : '<div class="ventas-pos-empty">Sin metodos declarables para este cierre.</div>';
                }

                const saleRows = Array.isArray(summary.facturas) ? summary.facturas : [];
                if (cashCloseUi.sales instanceof HTMLElement) {
                    cashCloseUi.sales.innerHTML = saleRows.length
                        ? saleRows.map((row) => {
                        const condition = resolveCashCloseSaleCondition(row);
                        const saleId = Number(row?.id || 0);
                        return `
                        <article class="ventas-pos-cash-close-sale ${condition.rowClass}">
                            <div class="ventas-pos-cash-close-main">
                                <p>${e(String(row.documento_numero || `#${row.id || ''}`))}</p>
                                <small>${e(String(row.cliente || 'Cliente no disponible'))}</small>
                                <small>${e(String(row.fecha_label || ''))}</small>
                            </div>
                            <div class="ventas-pos-cash-close-side">
                                <span class="ventas-pos-cash-close-condition-chip ${condition.chipClass}">${e(condition.label)}</span>
                                <strong>${e(formatVesDisplay(row.total_ves || 0))}</strong>
                                <div class="ventas-pos-cash-close-actions">
                                    <button type="button" class="btn page-btn-soft btn-icon-only js-pos-cash-close-sale-view" data-sale-id="${saleId}" title="Ver factura" aria-label="Ver factura" ${saleId > 0 ? '' : 'disabled'}>
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </article>
                    `;
                    }).join('')
                        : '<div class="ventas-pos-empty">No hay facturas emitidas en esta sesion.</div>';
                }

                if (cashCloseUi.note instanceof HTMLTextAreaElement) {
                    cashCloseUi.note.value = String(summary.observaciones_cierre || '').trim();
                }
            } catch (error) {
                console.error('[POS] Fallo renderizando resumen de cierre.', {
                    error,
                    cash: state.cash,
                });
                const fallback = '<div class="ventas-pos-empty">No se pudo renderizar el resumen de cierre.</div>';
                if (cashCloseUi.overview instanceof HTMLElement) cashCloseUi.overview.innerHTML = fallback;
                if (cashCloseUi.methods instanceof HTMLElement) cashCloseUi.methods.innerHTML = fallback;
                if (cashCloseUi.arqueo instanceof HTMLElement) cashCloseUi.arqueo.innerHTML = fallback;
                if (cashCloseUi.declarations instanceof HTMLElement) cashCloseUi.declarations.innerHTML = fallback;
                if (cashCloseUi.sales instanceof HTMLElement) cashCloseUi.sales.innerHTML = fallback;
            }
        };

        const syncCashCloseTotals = () => {
            try {
                const summary = getCashCloseSummary();
                if (!summary) return;
                const theoretical = toNumber(summary?.totales?.teorico_arqueo_total_ves || 0, 0);
                const declarationMap = new Map(collectCashCloseRows().map((row) => [Number(row.metodo_pago_id || 0), Number(row.monto || 0)]));
                const declared = Number(formatDecimal(
                    getCashCloseMethods(summary, true).reduce((carry, method) => (
                        carry + convertCashDeclaredToVes(
                            method,
                            declarationMap.has(Number(method?.metodo_pago_id || 0))
                                ? declarationMap.get(Number(method?.metodo_pago_id || 0))
                                : toNumber(method?.monto_cierre_declarado ?? method?.monto_cierre_declarado_default ?? 0, 0)
                        )
                    ), 0),
                    2,
                    false
                ));
                const difference = Number(formatDecimal(declared - theoretical, 2, false));

                if (cashCloseUi.totalTheoretical instanceof HTMLElement) {
                    cashCloseUi.totalTheoretical.textContent = formatVesDisplay(theoretical);
                }
                if (cashCloseUi.totalDeclared instanceof HTMLElement) {
                    cashCloseUi.totalDeclared.textContent = formatVesDisplay(declared);
                }
                if (cashCloseUi.totalDifference instanceof HTMLElement) {
                    cashCloseUi.totalDifference.textContent = formatSignedVesDisplay(difference);
                    cashCloseUi.totalDifference.classList.remove('is-positive', 'is-negative', 'is-balanced');
                    cashCloseUi.totalDifference.classList.add(getCashCloseDifferenceClass(difference));
                }
            } catch (error) {
                console.error('[POS] Fallo sincronizando totales de cierre.', {
                    error,
                    cash: state.cash,
                });
                if (cashCloseUi.totalTheoretical instanceof HTMLElement) {
                    cashCloseUi.totalTheoretical.textContent = formatVesDisplay(0);
                }
                if (cashCloseUi.totalDeclared instanceof HTMLElement) {
                    cashCloseUi.totalDeclared.textContent = formatVesDisplay(0);
                }
                if (cashCloseUi.totalDifference instanceof HTMLElement) {
                    cashCloseUi.totalDifference.textContent = formatSignedVesDisplay(0);
                    cashCloseUi.totalDifference.classList.remove('is-positive', 'is-negative');
                    cashCloseUi.totalDifference.classList.add('is-balanced');
                }
            }
        };

        const openCashCloseModal = async () => {
            if (!state.cash || !state.cash.abierta) {
                notify('warning', 'No hay caja abierta.');
                return;
            }
            if (!(cashCloseModalEl instanceof HTMLElement) || !cashCloseModal) {
                notify('error', 'La ventana de cierre de caja no esta disponible.');
                return;
            }
            setLoading(true);
            try {
                let response;
                let body = {};
                try {
                    response = await fetch(buildCashStatusUrl(true), {
                        headers: buildJsonHeaders(false, false),
                    });
                    body = await response.json().catch(() => ({}));
                } catch (error) {
                    console.error('[POS] Error de red cargando cierre de caja.', error);
                    notify('error', 'Error de conexion cargando el cierre de caja.');
                    return;
                }

                if (!response.ok || body?.ok === false) {
                    notify('error', extractApiErrorMessage(body, 'No se pudo cargar el resumen de caja.'));
                    return;
                }
                state.cash = body.data || null;
                syncCashPill();
                syncBranchFromCashState();
                if (!state.cash?.abierta) {
                    notify('warning', 'La caja ya no se encuentra abierta.');
                    return;
                }
                renderCashCloseSummary();
                syncCashCloseTotals();
                if (cashCloseUi.printToggle instanceof HTMLInputElement) {
                    cashCloseUi.printToggle.checked = currentCashCloseAutoPrintDefault();
                }
                if (cashCloseUi.reportMode instanceof HTMLSelectElement) {
                    cashCloseUi.reportMode.value = currentCashCloseReportModeDefault();
                }
                try {
                    activateCashCloseTab('close');
                } catch (error) {
                    console.error('[POS] Error activando pestana de cierre.', error);
                }
                cashCloseModal?.show();
            } finally {
                setLoading(false);
            }
        };

        const submitCashClose = async () => {
            const summary = getCashCloseSummary();
            if (!summary) {
                notify('warning', 'No hay resumen de caja disponible para cerrar.');
                return;
            }

            const cierres = collectCashCloseRows();
            const note = String(cashCloseUi.note?.value || '').trim();
            const theoretical = toNumber(summary?.totales?.teorico_arqueo_total_ves || 0, 0);
            const methodMap = new Map(getCashCloseMethods(summary, true).map((method) => [Number(method?.metodo_pago_id || 0), method]));
            const declared = Number(formatDecimal(cierres.reduce((carry, row) => (
                carry + convertCashDeclaredToVes(methodMap.get(Number(row.metodo_pago_id || 0)), row.monto)
            ), 0), 2, false));
            const difference = Number(formatDecimal(declared - theoretical, 2, false));

            if (Math.abs(difference) > 0.009 && note === '') {
                notify('warning', 'Debes indicar una observacion cuando el cierre tenga diferencia.');
                cashCloseUi.note?.focus();
                return;
            }

            setLoading(true);
            try {
                const response = await fetch(urls.cashClose, {
                    method: 'POST',
                    headers: buildJsonHeaders(true),
                    body: JSON.stringify({
                        cierres,
                        imprimir_ticket: cashCloseUi.printToggle instanceof HTMLInputElement ? cashCloseUi.printToggle.checked : false,
                        reporte_modo: cashCloseUi.reportMode instanceof HTMLSelectElement ? trimText(cashCloseUi.reportMode.value || 'none') || 'none' : 'none',
                        observaciones: note || null,
                    }),
                });
                const body = await response.json().catch(() => ({}));
                if (!response.ok || body?.ok === false) {
                    notify(
                        response.status === 422 ? 'warning' : 'error',
                        extractApiErrorMessage(body, 'No se pudo cerrar caja.')
                    );
                    return;
                }
                state.cash = body.data || null;
                syncCashPill();
                syncBranchFromCashState();
                cashCloseModal?.hide();
                notify('success', body?.message || 'Caja cerrada.');
                handleCashCloseOutputs(body?.data?.outputs || null);
            } catch {
                notify('error', 'Error de conexion cerrando caja.');
            } finally {
                setLoading(false);
            }
        };

        const saveCustomer = async () => {
            clearCustomerErrors();
            const payload = {
                rif: String(customerForm.rif?.value || '').trim(),
                razon_social: String(customerForm.name?.value || '').trim(),
                email: String(customerForm.email?.value || '').trim() || null,
                telefono: String(customerForm.phone?.value || '').trim() || null,
                direccion_fiscal: String(customerForm.address?.value || '').trim() || null,
                tipo: 'final',
                sucursal_id: ui.branch?.value ? Number(ui.branch.value) : null,
                activo: true,
            };
            if (payload.rif === '') {
                if (customerForm.rif instanceof HTMLElement) customerForm.rif.classList.add('is-invalid');
                if (customerForm.errors.rif instanceof HTMLElement) customerForm.errors.rif.textContent = 'Debes indicar documento fiscal.';
                return;
            }
            if (payload.razon_social === '') {
                if (customerForm.name instanceof HTMLElement) customerForm.name.classList.add('is-invalid');
                if (customerForm.errors.razon_social instanceof HTMLElement) customerForm.errors.razon_social.textContent = 'Debes indicar nombre del cliente.';
                return;
            }

            setLoading(true);
            if (customerForm.submit instanceof HTMLButtonElement) customerForm.submit.disabled = true;
            try {
                const response = await fetch(urls.customerStore, {
                    method: 'POST',
                    headers: buildJsonHeaders(true),
                    body: JSON.stringify(payload),
                });
                const body = await response.json().catch(() => ({}));
                if (response.status === 422) {
                    if (body?.errors && typeof body.errors === 'object') {
                        Object.entries(body.errors).forEach(([field, messages]) => {
                            const message = Array.isArray(messages) && messages.length ? String(messages[0]) : 'Campo invalido';
                            const target = customerForm.errors[field];
                            if (target instanceof HTMLElement) target.textContent = message;
                        });
                    } else {
                        notify('warning', body?.message || 'Datos invalidos para cliente.');
                    }
                    return;
                }
                if (!response.ok || body?.ok === false) {
                    notify('error', body?.message || 'No se pudo registrar cliente.');
                    return;
                }

                const row = body?.data;
                if (row && typeof row === 'object') {
                    state.options.clientes.unshift(row);
                    renderCustomers(Number(row.id || 0));
                }
                if (customerForm.form instanceof HTMLFormElement) customerForm.form.reset();
                customerModal?.hide();
                notify('success', body?.message || 'Cliente registrado.');
            } catch {
                notify('error', 'Error de conexion registrando cliente.');
            } finally {
                if (customerForm.submit instanceof HTMLButtonElement) customerForm.submit.disabled = false;
                setLoading(false);
            }
        };

        const barcodeFormats = ['qr_code', 'code_128', 'code_39', 'code_93', 'codabar', 'ean_13', 'ean_8', 'upc_a', 'upc_e', 'itf', 'data_matrix', 'pdf417'];
        const isMobileScannerView = () => window.matchMedia('(max-width: 767.98px)').matches;
        const setScannerStatus = (message, mode = 'info') => {
            const targets = [scanner.status, scanner.statusMobile];
            targets.forEach((node) => {
                if (!(node instanceof HTMLElement)) return;
                node.textContent = String(message || '');
                node.classList.remove('is-error', 'is-success');
                if (mode === 'error') node.classList.add('is-error');
                if (mode === 'success') node.classList.add('is-success');
            });
        };
        const playScannerBeep = (kind = 'ok') => {
            playScannerSound(kind);
        };
        const stopScanner = () => {
            scanner.active = false;
            if (scanner.wrap instanceof HTMLElement) {
                scanner.wrap.classList.remove('is-scanning');
            }
            if (scanner.timer) {
                window.clearTimeout(scanner.timer);
                scanner.timer = null;
            }
            if (scanner.stream) {
                scanner.stream.getTracks().forEach((track) => track.stop());
                scanner.stream = null;
            }
            if (scanner.video instanceof HTMLVideoElement) {
                scanner.video.pause();
                scanner.video.srcObject = null;
            }
        };
        const initDetector = () => {
            if (!('BarcodeDetector' in window)) {
                scanner.detector = null;
                return;
            }
            try {
                scanner.detector = new window.BarcodeDetector({ formats: barcodeFormats });
            } catch {
                try {
                    scanner.detector = new window.BarcodeDetector();
                } catch {
                    scanner.detector = null;
                }
            }
        };
        const canUseCameraStream = () => {
            if (navigator.mediaDevices?.getUserMedia) return true;
            return Boolean(
                navigator.getUserMedia
                || navigator.webkitGetUserMedia
                || navigator.mozGetUserMedia
            );
        };
        const requestCameraStream = async (videoConstraint) => {
            if (navigator.mediaDevices?.getUserMedia) {
                return navigator.mediaDevices.getUserMedia({ video: videoConstraint, audio: false });
            }
            const legacyGetUserMedia = navigator.getUserMedia
                || navigator.webkitGetUserMedia
                || navigator.mozGetUserMedia;
            if (!legacyGetUserMedia) {
                throw new Error('getUserMedia unavailable');
            }
            return new Promise((resolve, reject) => {
                legacyGetUserMedia.call(
                    navigator,
                    { video: videoConstraint, audio: false },
                    (stream) => resolve(stream),
                    (error) => reject(error),
                );
            });
        };
        const fillCameraDevices = async () => {
            if (!(scanner.camera instanceof HTMLSelectElement) || !navigator.mediaDevices?.enumerateDevices) return;
            const devices = await navigator.mediaDevices.enumerateDevices();
            const cameras = devices.filter((device) => device.kind === 'videoinput');
            if (!cameras.length) {
                scanner.camera.innerHTML = '<option value=\"\">Sin camaras disponibles</option>';
                return;
            }
            scanner.camera.innerHTML = cameras.map((camera, index) => `<option value=\"${e(camera.deviceId)}\">${e(camera.label || `Camara ${index + 1}`)}</option>`).join('');
        };
        const addByScannedCode = (rawCode) => {
            const normalizedCode = normalizeProductCode(rawCode);
            if (normalizedCode === '') return false;
            if (state.maps.ambiguousProductCodes.has(normalizedCode)) {
                setScannerStatus(`Codigo ambiguo: ${rawCode}`, 'error');
                notify('warning', 'Codigo ambiguo: existe en mas de un producto. Usa busqueda manual por nombre/SKU.');
                return false;
            }
            const product = state.maps.productByCode.get(normalizedCode);
            if (!product) {
                setScannerStatus(`Codigo no encontrado: ${rawCode}`, 'error');
                notify('warning', 'No se encontro producto para ese codigo.');
                return false;
            }
            addProductToCart(product, 1);
            setScannerStatus(`Agregado: ${String(product.nombre || product.sku || rawCode)}`, 'success');
            return true;
        };
        const applyScannedCode = (value) => {
            const code = String(value || '').trim();
            if (!code) return false;
            const target = String(state.scannerTarget || 'product');
            const now = Date.now();
            if (scanner.lastCode === code && (now - Number(scanner.lastReadAt || 0)) < 950) {
                return true;
            }
            scanner.lastCode = code;
            scanner.lastReadAt = now;
            playScannerBeep('ok');
            if (target === 'exit-admin') {
                if (exitAuthForm.password instanceof HTMLInputElement) {
                    exitAuthForm.password.value = code.slice(0, 120);
                    exitAuthForm.password.focus();
                }
                setScannerStatus('Clave admin escaneada.', 'success');
                stopScanner();
                scannerModal?.hide();
                return false;
            }
            if (target === 'draft-delete-admin') {
                if (draftDeleteForm.password instanceof HTMLInputElement) {
                    draftDeleteForm.password.value = code.slice(0, 120);
                    draftDeleteForm.password.focus();
                }
                setScannerStatus('Clave admin escaneada.', 'success');
                stopScanner();
                scannerModal?.hide();
                return false;
            }
            const isMobileProductScan = target === 'product' && isMobileScannerView();
            const added = addByScannedCode(code);
            if (isMobileProductScan) {
                if (!added) {
                    playScannerBeep('error');
                }
                return true;
            }
            stopScanner();
            scannerModal?.hide();
            return false;
        };
        const scanLoop = async () => {
            if (!scanner.active || !scanner.detector || !(scanner.video instanceof HTMLVideoElement)) return;
            try {
                const result = await scanner.detector.detect(scanner.video);
                if (Array.isArray(result) && result.length) {
                    const code = String(result[0]?.rawValue || '').trim();
                    if (code) {
                        const keepScanning = applyScannedCode(code);
                        if (keepScanning && scanner.active) {
                            scanner.timer = window.setTimeout(scanLoop, 280);
                        }
                        return;
                    }
                }
            } catch {
                // Continue scanning.
            }
            scanner.timer = window.setTimeout(scanLoop, 250);
        };
        const startScanner = async () => {
            if (!(scanner.video instanceof HTMLVideoElement)) {
                setScannerStatus('Lector no disponible en esta vista.', 'error');
                return;
            }
            if (!canUseCameraStream()) {
                const secureHint = !window.isSecureContext
                    ? ' Usa HTTPS para habilitar la camara.'
                    : '';
                setScannerStatus(`Este navegador no expone acceso a camara.${secureHint}`, 'error');
                notify('warning', `No se puede abrir la camara en este navegador.${secureHint}`);
                return;
            }
            if (!scanner.detector) {
                setScannerStatus('Este navegador no soporta deteccion nativa de codigos.', 'error');
                notify('warning', 'Este dispositivo no soporta BarcodeDetector. Prueba con Chrome actualizado o usa escaner remoto.');
                return;
            }
            stopScanner();
            try {
                const preferRearCamera = isMobileScannerView();
                const selected = preferRearCamera
                    ? ''
                    : (scanner.camera instanceof HTMLSelectElement ? String(scanner.camera.value || '') : '');
                const constraint = selected !== '' ? { deviceId: { exact: selected } } : { facingMode: { ideal: 'environment' } };
                const stream = await requestCameraStream(constraint);
                scanner.stream = stream;
                scanner.video.srcObject = stream;
                await scanner.video.play();
                scanner.active = true;
                if (scanner.wrap instanceof HTMLElement) {
                    scanner.wrap.classList.add('is-scanning');
                }
                setScannerStatus('Apunta la camara al codigo.');
                await fillCameraDevices();
                scanLoop();
            } catch {
                setScannerStatus('No fue posible iniciar camara.', 'error');
            }
        };
        const scanFile = async (file) => {
            if (!file || !scanner.detector) return;
            try {
                const bitmap = await createImageBitmap(file);
                const result = await scanner.detector.detect(bitmap);
                if (Array.isArray(result) && result.length) {
                    const code = String(result[0]?.rawValue || '').trim();
                    if (code) {
                        applyScannedCode(code);
                        return;
                    }
                }
                notify('warning', 'No se detecto codigo en la imagen.');
            } catch {
                notify('error', 'No se pudo analizar la imagen.');
            }
        };

        const openProductPreview = (product) => {
            if (!product || !previewModal) return;
            if (previewUi.title instanceof HTMLElement) {
                previewUi.title.textContent = String(product.nombre || 'Producto');
            }
            if (previewUi.image instanceof HTMLImageElement) {
                const fallbackImage = String(previewUi.image.getAttribute('src') || '').trim();
                previewUi.image.src = String(product.imagen_url || '').trim() || fallbackImage;
                previewUi.image.alt = String(product.nombre || 'Producto');
            }
            if (previewUi.description instanceof HTMLElement) {
                const text = String(product.descripcion || '').trim();
                previewUi.description.textContent = text !== '' ? text : 'Sin descripcion disponible.';
            }
            previewModal.show();
        };

        const updateCalculator = () => {
            const a = toNumber(calculatorUi.a?.value || 0, 0);
            const b = toNumber(calculatorUi.b?.value || 0, 0);
            const op = String(calculatorUi.op?.value || '+');
            let result = 0;
            if (op === '+') result = a + b;
            if (op === '-') result = a - b;
            if (op === '*') result = a * b;
            if (op === '/') result = b === 0 ? 0 : a / b;
            if (calculatorUi.result instanceof HTMLInputElement) {
                calculatorUi.result.value = formatDecimal(result, 4, true);
            }
        };

        const renderDocTypes = () => {
            if (!(ui.docType instanceof HTMLSelectElement) || !state.options.tipos_documento.length) return;
            ui.docType.innerHTML = state.options.tipos_documento.map((row) => `<option value=\"${e(row.id)}\">${e(row.label || row.id)}</option>`).join('');
            ui.docType.value = state.options.tipos_documento.some((row) => String(row.id) === 'ticket') ? 'ticket' : String(state.options.tipos_documento[0].id || 'ticket');
        };

        const findCustomerById = (id) => state.options.clientes.find((row) => Number(row.id || 0) === Number(id || 0)) || null;

        const customerLabel = (row) => {
            if (!row || typeof row !== 'object') return 'Cliente no disponible';
            const rif = String(row.rif || '').trim();
            const name = String(row.razon_social || '').trim();
            if (!rif && !name) return 'Cliente no disponible';
            return [rif, name].filter((v) => v !== '').join(' | ');
        };

        const setSelectedCustomer = (customerId = null) => {
            const hadActiveCredit = Number(state.activeCreditId || 0) > 0;
            if (hadActiveCredit && state.paymentContext === 'credit_abono') {
                const creditCustomerId = Number(state.activeCredit?.cliente_id || 0);
                const nextId = customerId !== null && customerId !== undefined && Number(customerId) > 0
                    ? Number(customerId)
                    : null;
                if (nextId === null || (creditCustomerId > 0 && nextId !== creditCustomerId)) {
                    clearCreditContext({
                        keepPaymentMode: false,
                        keepCustomer: true,
                        branchId: Number(state.activeCredit?.sucursal_id || ui.branch?.value || 0),
                    });
                }
            }
            const id = customerId !== null && customerId !== undefined && Number(customerId) > 0
                ? Number(customerId)
                : null;
            state.customerId = id;
            if (ui.customerSelect instanceof HTMLSelectElement) {
                ui.customerSelect.value = id !== null ? String(id) : '';
            }
            const selected = id !== null ? findCustomerById(id) : null;
            if (ui.customerSelected instanceof HTMLElement) {
                ui.customerSelected.textContent = selected ? customerLabel(selected) : 'Selecciona un cliente para continuar';
            }
            if (ui.customerQuery instanceof HTMLInputElement) {
                ui.customerQuery.value = selected ? customerLabel(selected) : '';
            }
            if (ui.customerSuggestions instanceof HTMLElement) {
                ui.customerSuggestions.innerHTML = '';
                ui.customerSuggestions.classList.remove('is-open');
            }
            if (!state.loading) {
                persistTicketBackup();
            }
            if (hadActiveCredit && Number(state.activeCreditId || 0) <= 0) {
                syncDraftPill();
                updatePaymentContextUi();
            }
        };

        const findCustomers = (query = '', limit = 8) => {
            const needle = String(query || '').trim().toLowerCase();
            if (needle === '') return state.options.clientes.slice(0, limit);
            return state.options.clientes
                .filter((row) => {
                    const rif = String(row.rif || '').toLowerCase();
                    const nombre = String(row.razon_social || '').toLowerCase();
                    return rif.includes(needle) || nombre.includes(needle);
                })
                .slice(0, limit);
        };

        const renderCustomerSuggestions = (rows = []) => {
            if (!(ui.customerSuggestions instanceof HTMLElement)) return;
            if (!rows.length) {
                ui.customerSuggestions.innerHTML = '';
                ui.customerSuggestions.classList.remove('is-open');
                return;
            }
            ui.customerSuggestions.innerHTML = rows.map((row) => `
                <button type=\"button\" class=\"ventas-pos-customer-suggestion js-pos-customer-suggestion\" data-customer-id=\"${Number(row.id || 0)}\">
                    <span>${e(String(row.rif || ''))}</span>
                    <small>${e(String(row.razon_social || ''))}</small>
                </button>
            `).join('');
            ui.customerSuggestions.classList.add('is-open');
        };

        const selectCustomerById = (customerId) => {
            const id = Number(customerId || 0);
            if (id <= 0) return false;
            setSelectedCustomer(id);
            return true;
        };

        const selectFirstCustomerSuggestion = () => {
            if (!(ui.customerSuggestions instanceof HTMLElement)) return false;
            const first = ui.customerSuggestions.querySelector('.js-pos-customer-suggestion');
            if (!(first instanceof HTMLElement)) return false;
            return selectCustomerById(first.dataset.customerId || 0);
        };

        const renderCustomerListModal = (query = '') => {
            if (!(customerListUi.list instanceof HTMLElement)) return;
            const rows = findCustomers(query, 300);
            if (!rows.length) {
                customerListUi.list.innerHTML = '<div class=\"ventas-pos-empty\">No hay clientes para mostrar.</div>';
                return;
            }
            customerListUi.list.innerHTML = rows.map((row) => `
                <button type=\"button\" class=\"ventas-pos-customer-list-row js-pos-customer-list-row\" data-customer-id=\"${Number(row.id || 0)}\">
                    <span class=\"ventas-pos-customer-list-rif\">${e(String(row.rif || ''))}</span>
                    <strong class=\"ventas-pos-customer-list-name\">${e(String(row.razon_social || ''))}</strong>
                </button>
            `).join('');
        };

        const renderCustomers = (selectedId = null) => {
            if (!(ui.customerSelect instanceof HTMLSelectElement)) return;
            ui.customerSelect.innerHTML = ['<option value=\"\">Selecciona un cliente</option>']
                .concat(state.options.clientes.map((row) => `<option value=\"${Number(row.id || 0)}\">${e(customerLabel(row))}</option>`))
                .join('');
            setSelectedCustomer(selectedId);
            renderCustomerListModal('');
        };

        const renderBranches = () => {
            if (!(ui.branch instanceof HTMLSelectElement)) return;
            ui.branch.innerHTML = ['<option value=\"\">Selecciona sucursal</option>']
                .concat(state.options.sucursales.map((row) => `<option value=\"${Number(row.id || 0)}\">${e(row.label || `${row.codigo || ''} | ${row.nombre || ''}`)}</option>`))
                .join('');
            const defaultBranch = Number(state.options.default_sucursal_id || 0);
            if (defaultBranch > 0) ui.branch.value = String(defaultBranch);
            if (!ui.branch.value && state.options.sucursales.length) {
                const active = state.options.sucursales.find((row) => Boolean(row.activo));
                if (active) ui.branch.value = String(active.id);
            }
        };

        const renderCurrencies = () => {
            if (!(ui.currency instanceof HTMLSelectElement)) return;
            ui.currency.innerHTML = '<option value=\"VES\">VES</option>';
            ui.currency.value = 'VES';
            ui.currency.disabled = true;
        };

        const renderRateOptions = (selected = null) => {
            if (!(ui.rate instanceof HTMLSelectElement)) return;
            const rows = getSaleRateRows();
            ui.rate.innerHTML = ['<option value=\"\">Sin tasa USD/VES activa</option>']
                .concat(rows.map((row) => `<option value=\"${Number(row.id || 0)}\">${e(row.label || `${row.moneda_origen || ''} -> ${row.moneda_destino || ''}`)}</option>`))
                .join('');
            const nextValue = Number(selected || getDefaultSaleRateId() || 0);
            ui.rate.value = nextValue > 0 ? String(nextValue) : '';
            ui.rate.disabled = true;
        };

        const renderCategories = () => {
            if (!(ui.category instanceof HTMLSelectElement)) return;
            ui.category.innerHTML = ['<option value=\"\">Todas las categorias</option>']
                .concat(state.options.categorias_producto.map((row) => `<option value=\"${Number(row.id || 0)}\">${e(row.nombre || '')}</option>`))
                .join('');
            ui.category.value = '';
        };

        const isMobileViewport = () => window.matchMedia('(max-width: 767.98px)').matches;
        const isMobileKeyboardViewport = () => window.matchMedia('(max-width: 991.98px)').matches;

        const normalizeMobileKeyboardMode = (value) => (String(value || '').trim().toLowerCase() === 'app' ? 'app' : 'system');

        const readMobileKeyboardMode = () => {
            try {
                const storedMode = window.localStorage.getItem(mobileKeyboardModeStorageKey);
                if (storedMode === null || String(storedMode).trim() === '') {
                    return 'app';
                }
                return normalizeMobileKeyboardMode(storedMode);
            } catch {
                return 'app';
            }
        };

        const writeMobileKeyboardMode = (mode) => {
            try {
                window.localStorage.setItem(mobileKeyboardModeStorageKey, normalizeMobileKeyboardMode(mode));
            } catch {
                // Ignore storage failures.
            }
        };

        const isAppKeyboardModeEnabled = () => (
            isMobileKeyboardViewport()
            && normalizeMobileKeyboardMode(state.mobileKeyboard?.mode) === 'app'
        );

        const isVirtualKeyboardField = (node) => {
            if (!(node instanceof HTMLElement)) return false;
            if (node.closest('.js-pos-virtual-keyboard')) return false;
            if (node instanceof HTMLTextAreaElement) {
                if (node.disabled) return false;
                return !node.readOnly || node.dataset.posVkManaged === '1';
            }
            if (node instanceof HTMLInputElement) {
                if (node.disabled) return false;
                if (node.readOnly && node.dataset.posVkManaged !== '1') return false;
                const type = String(node.type || 'text').toLowerCase();
                return [
                    'text',
                    'search',
                    'number',
                    'email',
                    'password',
                    'tel',
                    'url',
                ].includes(type);
            }
            return false;
        };

        const resolveVirtualKeyboardLayout = (field) => {
            if (!(field instanceof HTMLInputElement)) return 'text';
            const type = String(field.type || '').toLowerCase();
            const inputmode = String(field.getAttribute('inputmode') || '').trim().toLowerCase();
            if (type === 'number' || type === 'tel') return 'numeric';
            if (['numeric', 'decimal', 'tel'].includes(inputmode)) return 'numeric';
            return 'text';
        };

        const restoreManagedVirtualKeyboardField = (field) => {
            if (!(field instanceof HTMLInputElement) && !(field instanceof HTMLTextAreaElement)) return;
            if (field.dataset.posVkManaged !== '1') return;
            const originalReadonly = field.dataset.posVkReadonlyOriginal === '1';
            field.readOnly = originalReadonly;
            if (field.dataset.posVkInputmodeOriginal && field.dataset.posVkInputmodeOriginal !== '__none__') {
                field.setAttribute('inputmode', field.dataset.posVkInputmodeOriginal);
            } else {
                field.removeAttribute('inputmode');
            }
            delete field.dataset.posVkManaged;
            delete field.dataset.posVkReadonlyOriginal;
            delete field.dataset.posVkInputmodeOriginal;
        };

        const restoreAllManagedVirtualKeyboardFields = () => {
            document.querySelectorAll('[data-pos-vk-managed="1"]').forEach((node) => {
                restoreManagedVirtualKeyboardField(node);
            });
        };

        const prepareFieldForVirtualKeyboard = (field) => {
            if (!(field instanceof HTMLInputElement) && !(field instanceof HTMLTextAreaElement)) return;
            if (field.dataset.posVkManaged !== '1') {
                field.dataset.posVkManaged = '1';
                field.dataset.posVkReadonlyOriginal = field.readOnly ? '1' : '0';
                const inputmode = field.getAttribute('inputmode');
                field.dataset.posVkInputmodeOriginal = inputmode && String(inputmode).trim() !== '' ? inputmode : '__none__';
            }
            field.readOnly = true;
            field.setAttribute('inputmode', 'none');
        };

        const getVirtualKeyboardRows = () => {
            if (String(state.mobileKeyboard.layout || 'text') === 'numeric') {
                return [
                    ['1', '2', '3', 'backspace'],
                    ['4', '5', '6', 'clear'],
                    ['7', '8', '9', 'enter'],
                    [',', '0', '.', 'hide'],
                ];
            }
            return [
                ['1', '2', '3', '4', '5', '6', '7', '8', '9', '0', 'backspace'],
                ['q', 'w', 'e', 'r', 't', 'y', 'u', 'i', 'o', 'p'],
                ['a', 's', 'd', 'f', 'g', 'h', 'j', 'k', 'l'],
                ['shift', 'z', 'x', 'c', 'v', 'b', 'n', 'm', '.', ','],
                ['space', 'clear', 'enter', 'hide'],
            ];
        };

        const getVirtualKeyboardKeyLabel = (key) => {
            switch (key) {
                case 'backspace':
                    return '⌫';
                case 'shift':
                    return '⇧';
                case 'space':
                    return 'Espacio';
                case 'clear':
                    return 'Limpiar';
                case 'enter':
                    return 'Enter';
                case 'hide':
                    return 'Ocultar';
                default:
                    return String(key);
            }
        };

        const renderVirtualKeyboard = () => {
            if (!(ui.virtualKeyboardBody instanceof HTMLElement)) return;
            const rows = getVirtualKeyboardRows();
            const useShift = Boolean(state.mobileKeyboard.shift) && state.mobileKeyboard.layout === 'text';
            ui.virtualKeyboardBody.innerHTML = rows.map((row) => {
                const keys = row.map((rawKey) => {
                    const key = String(rawKey);
                    const isAction = ['backspace', 'shift', 'space', 'clear', 'enter', 'hide'].includes(key);
                    const renderedKey = !isAction && useShift ? key.toUpperCase() : key;
                    const classes = [
                        'ventas-pos-virtual-key',
                        'js-pos-vk-key',
                        isAction ? 'is-action' : 'is-char',
                        key === 'space' ? 'is-space' : '',
                        key === 'enter' ? 'is-enter' : '',
                        key === 'hide' ? 'is-hide' : '',
                        key === 'shift' && useShift ? 'is-active' : '',
                    ].filter((value) => value !== '').join(' ');
                    return `<button type="button" class="${classes}" data-key="${e(key)}">${e(getVirtualKeyboardKeyLabel(renderedKey))}</button>`;
                }).join('');
                return `<div class="ventas-pos-virtual-keyboard-row">${keys}</div>`;
            }).join('');
        };

        const getVirtualKeyboardHeight = () => {
            if (!(ui.virtualKeyboard instanceof HTMLElement) || ui.virtualKeyboard.hidden) return 0;
            return Math.max(0, Math.round(ui.virtualKeyboard.getBoundingClientRect().height || ui.virtualKeyboard.offsetHeight || 0));
        };

        const syncMobileKeyboardModeButtons = () => {
            const mode = normalizeMobileKeyboardMode(state.mobileKeyboard.mode);
            Array.from(ui.mobileKeyboardModeButtons || []).forEach((button) => {
                if (!(button instanceof HTMLButtonElement)) return;
                const isActive = String(button.dataset.mode || 'system') === mode;
                button.classList.toggle('is-active', isActive);
                button.classList.toggle('active', isActive);
                button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            });
            if (ui.mobileInputMode instanceof HTMLElement) {
                ui.mobileInputMode.classList.toggle('is-app', mode === 'app');
                ui.mobileInputMode.hidden = !isMobileKeyboardViewport();
            }
        };

        const setVirtualKeyboardVisible = (visible) => {
            const shouldShow = Boolean(visible) && isAppKeyboardModeEnabled();
            state.mobileKeyboard.visible = shouldShow;
            if (ui.virtualKeyboard instanceof HTMLElement) {
                ui.virtualKeyboard.hidden = !shouldShow;
            }
            root.classList.toggle('is-vk-open', shouldShow);
            if (shouldShow) {
                renderVirtualKeyboard();
            }
        };

        const setMobileKeyboardMode = (mode, persist = true) => {
            const nextMode = normalizeMobileKeyboardMode(mode);
            state.mobileKeyboard.mode = nextMode;
            state.mobileKeyboard.shift = false;
            if (persist) writeMobileKeyboardMode(nextMode);
            if (nextMode !== 'app') {
                setVirtualKeyboardVisible(false);
                if (state.mobileKeyboard.activeField) {
                    restoreManagedVirtualKeyboardField(state.mobileKeyboard.activeField);
                }
                state.mobileKeyboard.activeField = null;
                restoreAllManagedVirtualKeyboardFields();
            }
            syncMobileKeyboardModeButtons();
            if (nextMode === 'app' && isMobileKeyboardViewport()) {
                const activeElement = document.activeElement instanceof HTMLElement ? document.activeElement : null;
                if (activeElement && isVirtualKeyboardField(activeElement)) {
                    activateVirtualKeyboardField(activeElement);
                }
            }
        };

        const deactivateVirtualKeyboardField = ({ keepVisible = false } = {}) => {
            if (state.mobileKeyboard.activeField) {
                restoreManagedVirtualKeyboardField(state.mobileKeyboard.activeField);
            }
            state.mobileKeyboard.activeField = null;
            state.mobileKeyboard.shift = false;
            if (!keepVisible) {
                setVirtualKeyboardVisible(false);
            } else {
                renderVirtualKeyboard();
            }
        };

        const activateVirtualKeyboardField = (field, options = {}) => {
            if (!isAppKeyboardModeEnabled() || !isVirtualKeyboardField(field)) return false;
            const target = field instanceof HTMLElement ? field : null;
            if (!target) return false;

            if (state.mobileKeyboard.activeField && state.mobileKeyboard.activeField !== target) {
                restoreManagedVirtualKeyboardField(state.mobileKeyboard.activeField);
            }
            prepareFieldForVirtualKeyboard(target);
            state.mobileKeyboard.activeField = target;
            state.mobileKeyboard.layout = resolveVirtualKeyboardLayout(target);
            state.mobileKeyboard.shift = false;
            setVirtualKeyboardVisible(true);
            if (!options.skipFocus) {
                target.focus({ preventScroll: false });
                if (target instanceof HTMLInputElement && typeof target.setSelectionRange === 'function') {
                    const pos = target.value.length;
                    target.setSelectionRange(pos, pos);
                }
                window.setTimeout(() => ensureFieldVisible(target), 60);
            }
            return true;
        };

        const dispatchFieldInputEvent = (field) => {
            field.dispatchEvent(new Event('input', { bubbles: true }));
        };

        const insertTextIntoVirtualField = (field, text) => {
            if (!(field instanceof HTMLInputElement) && !(field instanceof HTMLTextAreaElement)) return;
            const original = String(field.value || '');
            const start = typeof field.selectionStart === 'number' ? field.selectionStart : original.length;
            const end = typeof field.selectionEnd === 'number' ? field.selectionEnd : start;
            const isNumber = field instanceof HTMLInputElement && String(field.type || '').toLowerCase() === 'number';
            let payload = String(text || '');
            if (isNumber && payload === ',') payload = '.';
            if (isNumber && !/^[0-9.]$/.test(payload)) return;

            const nextValue = `${original.slice(0, start)}${payload}${original.slice(end)}`;
            field.value = nextValue;
            const cursor = start + payload.length;
            if (typeof field.setSelectionRange === 'function') {
                field.setSelectionRange(cursor, cursor);
            }
            dispatchFieldInputEvent(field);
        };

        const removeVirtualFieldCharacter = (field) => {
            if (!(field instanceof HTMLInputElement) && !(field instanceof HTMLTextAreaElement)) return;
            const value = String(field.value || '');
            const start = typeof field.selectionStart === 'number' ? field.selectionStart : value.length;
            const end = typeof field.selectionEnd === 'number' ? field.selectionEnd : start;
            if (start === 0 && end === 0) return;
            const from = start === end ? Math.max(0, start - 1) : start;
            const nextValue = `${value.slice(0, from)}${value.slice(end)}`;
            field.value = nextValue;
            if (typeof field.setSelectionRange === 'function') {
                field.setSelectionRange(from, from);
            }
            dispatchFieldInputEvent(field);
        };

        const submitVirtualFieldEnter = (field) => {
            if (!(field instanceof HTMLElement)) return;
            const downEvent = new KeyboardEvent('keydown', {
                key: 'Enter',
                code: 'Enter',
                bubbles: true,
                cancelable: true,
            });
            field.dispatchEvent(downEvent);
            const upEvent = new KeyboardEvent('keyup', {
                key: 'Enter',
                code: 'Enter',
                bubbles: true,
                cancelable: true,
            });
            field.dispatchEvent(upEvent);
        };

        const handleVirtualKeyboardKey = (rawKey) => {
            const key = String(rawKey || '');
            const field = state.mobileKeyboard.activeField;
            if (!field || !isVirtualKeyboardField(field)) return;

            if (key === 'backspace') {
                removeVirtualFieldCharacter(field);
                ensureFieldVisible(field);
                return;
            }
            if (key === 'clear') {
                field.value = '';
                if (typeof field.setSelectionRange === 'function') {
                    field.setSelectionRange(0, 0);
                }
                dispatchFieldInputEvent(field);
                ensureFieldVisible(field);
                return;
            }
            if (key === 'shift') {
                state.mobileKeyboard.shift = !state.mobileKeyboard.shift;
                renderVirtualKeyboard();
                return;
            }
            if (key === 'space') {
                insertTextIntoVirtualField(field, ' ');
                ensureFieldVisible(field);
                return;
            }
            if (key === 'enter') {
                submitVirtualFieldEnter(field);
                ensureFieldVisible(field);
                return;
            }
            if (key === 'hide') {
                deactivateVirtualKeyboardField({ keepVisible: false });
                return;
            }

            const payload = state.mobileKeyboard.shift && state.mobileKeyboard.layout === 'text'
                ? key.toUpperCase()
                : key;
            insertTextIntoVirtualField(field, payload);
            if (state.mobileKeyboard.shift && state.mobileKeyboard.layout === 'text') {
                state.mobileKeyboard.shift = false;
                renderVirtualKeyboard();
            }
            ensureFieldVisible(field);
        };

        const syncMobileFilterUi = () => {
            const mobile = isMobileViewport();
            const open = state.mobileFiltersOpen && mobile;
            if (ui.toolbar instanceof HTMLElement) {
                ui.toolbar.classList.toggle('is-mobile-filters-open', open);
            }
            if (ui.mobileFiltersPanel instanceof HTMLElement) {
                ui.mobileFiltersPanel.setAttribute('aria-hidden', mobile ? (open ? 'false' : 'true') : 'false');
            }
            if (ui.mobileFiltersToggle instanceof HTMLButtonElement) {
                ui.mobileFiltersToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                ui.mobileFiltersToggle.classList.toggle('is-active', open);
            }
        };

        const setMobileFiltersOpen = (open) => {
            state.mobileFiltersOpen = Boolean(open);
            syncMobileFilterUi();
        };

        const isPaymentModalOpen = () => paymentModalEl instanceof HTMLElement
            && paymentModalEl.classList.contains('show');

        const focusPaymentField = () => {
            if (state.paymentModalFocus === 'method') {
                focusInput(ui.paymentMethod);
                return;
            }
            if (state.paymentModalFocus === 'reference') {
                focusInput(ui.paymentRef);
                return;
            }
            if (state.paymentModalFocus === 'change-method') {
                focusInput(ui.changeMethod);
                return;
            }
            if (state.paymentModalFocus === 'change-amount') {
                focusInput(ui.changeAmount);
                return;
            }
            if (state.paymentModalFocus === 'change-reference') {
                focusInput(ui.changeRef);
                return;
            }
            focusInput(ui.paymentAmount);
        };

        const openPaymentModal = (focusTarget = 'amount') => {
            if (!(paymentModalEl instanceof HTMLElement) || !paymentModal) {
                notify('error', 'La ventana de cobro no esta disponible.');
                return false;
            }
            if (!state.cart.size && !isCreditAbonoContext()) {
                notify('warning', 'Agrega al menos un producto antes de procesar el pago.');
                return false;
            }
            if (!isCreditAbonoContext()) {
                state.paymentContext = 'sale';
                state.paymentMode = normalizePaymentMode(state.paymentMode || 'contado');
            }
            state.paymentModalFocus = [
                'method',
                'amount',
                'reference',
                'change-method',
                'change-amount',
                'change-reference',
            ].includes(String(focusTarget))
                ? String(focusTarget)
                : 'amount';
            if (isPaymentModalOpen()) {
                updatePaymentContextUi();
                focusPaymentField();
                return true;
            }
            updatePaymentContextUi();
            paymentModal.show();
            return true;
        };

        const renderPaymentMethods = () => {
            if (!(ui.paymentMethod instanceof HTMLSelectElement)) return;
            const currentValue = String(ui.paymentMethod.value || '');
            ui.paymentMethod.innerHTML = ['<option value=\"\">Metodo de pago</option>']
                .concat(state.options.metodos_pago.map((row) => `<option value=\"${Number(row.id || 0)}\">${e(row.label || `${row.nombre || ''} (${row.moneda || ''})`)}</option>`))
                .join('');
            if (currentValue !== '') {
                ui.paymentMethod.value = currentValue;
            }
            syncPaymentEquivalentHint();
            renderChangeMethods();
        };

        const renderChangeMethods = () => {
            if (!(ui.changeMethod instanceof HTMLSelectElement)) return;
            const currentValue = String(ui.changeMethod.value || '');
            const allowedMethods = state.options.metodos_pago.filter((row) => Boolean(row?.permite_cambio));
            ui.changeMethod.innerHTML = ['<option value=\"\">Metodo de cambio</option>']
                .concat(allowedMethods.map((row) => `<option value=\"${Number(row.id || 0)}\">${e(row.label || `${row.nombre || ''} (${row.moneda || ''})`)}</option>`))
                .join('');
            if (currentValue !== '') {
                ui.changeMethod.value = currentValue;
            }
        };

        const setMobilePanel = (panel) => {
            const nextPanel = ['products', 'side', 'items', 'totals'].includes(String(panel)) ? String(panel) : 'products';
            state.mobilePanel = nextPanel;
            if (ui.layout instanceof HTMLElement) {
                ui.layout.dataset.mobilePanel = nextPanel;
            }
            if (nextPanel !== 'products') {
                setMobileFiltersOpen(false);
            } else {
                syncMobileFilterUi();
            }
            ui.mobilePanels.forEach((button) => {
                if (!(button instanceof HTMLButtonElement)) return;
                button.classList.toggle('is-active', String(button.dataset.panel || '') === nextPanel);
            });
        };

        const setViewModeByShortcut = (mode) => {
            const view = ['grid-lg', 'grid-sm', 'list'].includes(String(mode)) ? String(mode) : 'grid-lg';
            const button = Array.from(ui.viewModes).find((node) => String(node?.dataset?.view || '') === view);
            if (button instanceof HTMLButtonElement) {
                button.click();
                return;
            }
            state.viewMode = view;
            renderProducts();
        };

        const focusCodeInput = () => {
            setMobilePanel('products');
            focusInput(ui.codeInput);
        };

        const focusProductSearch = () => {
            setMobilePanel('products');
            if (isMobileViewport()) setMobileFiltersOpen(true);
            focusInput(ui.search);
        };

        const focusCategoryFilter = () => {
            setMobilePanel('products');
            if (isMobileViewport()) setMobileFiltersOpen(true);
            focusInput(ui.category);
        };

        const focusPaymentAmount = () => {
            openPaymentModal('amount');
        };

        const focusPaymentMethod = () => {
            openPaymentModal('method');
        };

        const focusPaymentReference = () => {
            openPaymentModal('reference');
        };

        const focusChangeMethod = () => {
            openPaymentModal('change-method');
        };

        const focusChangeAmount = () => {
            openPaymentModal('change-amount');
        };

        const focusChangeReference = () => {
            openPaymentModal('change-reference');
        };

        const toggleFullscreen = async () => {
            if (!document.fullscreenElement) {
                try {
                    await document.documentElement.requestFullscreen();
                } catch {
                    notify('warning', 'No se pudo activar pantalla completa.');
                }
                return;
            }
            try {
                await document.exitFullscreen();
            } catch {
                notify('warning', 'No se pudo salir de pantalla completa.');
            }
        };

        const getVisibleProductCards = () => {
            if (!(ui.productsWrap instanceof HTMLElement)) return [];
            return Array.from(ui.productsWrap.querySelectorAll('.ventas-pos-product-card[data-product-id]'))
                .filter((node) => node instanceof HTMLElement);
        };

        const focusProductCardByIndex = (targetIndex) => {
            const cards = getVisibleProductCards();
            if (!cards.length) return;
            const safeIndex = Math.max(0, Math.min(cards.length - 1, Number(targetIndex || 0)));
            const card = cards[safeIndex];
            if (card instanceof HTMLElement) {
                card.focus({ preventScroll: false });
                card.scrollIntoView({ block: 'nearest', inline: 'nearest' });
            }
        };

        const getFocusedProductCard = () => {
            const active = document.activeElement;
            if (!(active instanceof Element)) return null;
            const card = active.closest('.ventas-pos-product-card[data-product-id]');
            return card instanceof HTMLElement ? card : null;
        };

        const openFocusedProductPreview = () => {
            const cards = getVisibleProductCards();
            if (!cards.length) return false;
            let card = getFocusedProductCard();
            if (!(card instanceof HTMLElement)) {
                card = cards[0];
                card.focus({ preventScroll: false });
            }
            const product = state.maps.productById.get(Number(card.dataset.productId || 0));
            if (!product) return false;
            openProductPreview(product);
            return true;
        };

        const moveProductFocus = (direction = 'right') => {
            const cards = getVisibleProductCards();
            if (!cards.length) return false;

            const focused = getFocusedProductCard();
            const currentIndex = focused ? cards.findIndex((node) => node === focused) : -1;

            if (direction === 'home') {
                focusProductCardByIndex(0);
                return true;
            }
            if (direction === 'end') {
                focusProductCardByIndex(cards.length - 1);
                return true;
            }
            if (currentIndex < 0) {
                if (direction === 'left' || direction === 'up') {
                    focusProductCardByIndex(cards.length - 1);
                } else {
                    focusProductCardByIndex(0);
                }
                return true;
            }

            const current = cards[currentIndex];
            if (!(current instanceof HTMLElement)) return false;

            const currentRect = current.getBoundingClientRect();
            const currentCenterX = currentRect.left + (currentRect.width / 2);
            const currentCenterY = currentRect.top + (currentRect.height / 2);
            const horizontalTolerance = Math.max(18, currentRect.width * 0.42);
            const verticalTolerance = Math.max(16, currentRect.height * 0.42);

            const candidates = cards
                .filter((node, index) => index !== currentIndex && node instanceof HTMLElement)
                .map((node) => {
                    const rect = node.getBoundingClientRect();
                    return {
                        node,
                        centerX: rect.left + (rect.width / 2),
                        centerY: rect.top + (rect.height / 2),
                    };
                });

            const directional = candidates.filter((entry) => {
                const dx = entry.centerX - currentCenterX;
                const dy = entry.centerY - currentCenterY;

                if (direction === 'down') return dy > 2 && Math.abs(dx) <= horizontalTolerance;
                if (direction === 'up') return dy < -2 && Math.abs(dx) <= horizontalTolerance;
                if (direction === 'right') return dx > 2 && Math.abs(dy) <= verticalTolerance;
                if (direction === 'left') return dx < -2 && Math.abs(dy) <= verticalTolerance;
                return false;
            });

            if (!directional.length) return true;

            directional.sort((a, b) => {
                const adx = Math.abs(a.centerX - currentCenterX);
                const ady = Math.abs(a.centerY - currentCenterY);
                const bdx = Math.abs(b.centerX - currentCenterX);
                const bdy = Math.abs(b.centerY - currentCenterY);

                if (direction === 'down' || direction === 'up') {
                    if (ady !== bdy) return ady - bdy;
                    return adx - bdx;
                }
                if (adx !== bdx) return adx - bdx;
                return ady - bdy;
            });

            const next = directional[0]?.node;
            if (next instanceof HTMLElement) {
                next.focus({ preventScroll: false });
                next.scrollIntoView({ block: 'nearest', inline: 'nearest' });
            }
            return true;
        };

        const hydrateMaps = () => {
            state.maps.unitByCode = new Map();
            const unitRows = Array.isArray(state.options.unidades_producto) ? state.options.unidades_producto : [];
            unitRows.forEach((row) => {
                const code = normalizeUnitCode(row?.code || '');
                if (code === '') return;
                state.maps.unitByCode.set(code, {
                    label: String(row?.label || code),
                    allowDecimal: Boolean(row?.allow_decimal),
                });
            });

            state.maps.taxById = new Map();
            state.options.impuestos.forEach((tax) => {
                const id = Number(tax.id || 0);
                if (id > 0) state.maps.taxById.set(id, { id, porcentaje: toNumber(tax.porcentaje, 0), nombre: String(tax.nombre || '') });
            });

            state.maps.paymentMethodById = new Map();
            state.options.metodos_pago.forEach((method) => {
                const id = Number(method.id || 0);
                if (id <= 0) return;
                state.maps.paymentMethodById.set(id, {
                    id,
                    nombre: String(method.nombre || ''),
                    tipo: String(method.tipo || ''),
                    moneda: normalizeCurrency(method.moneda),
                    permite_cambio: Boolean(method.permite_cambio),
                    usa_en_caja: Boolean(method.usa_en_caja ?? true),
                    usa_en_apertura_caja: Boolean(method.usa_en_apertura_caja),
                    requiere_declaracion_cierre: Boolean(method.requiere_declaracion_cierre),
                    participa_arqueo_caja: Boolean(method.participa_arqueo_caja),
                    abre_gaveta: Boolean(method.abre_gaveta),
                    orden_caja: Number(method.orden_caja || id),
                    icono_url: String(method.icono_url || ''),
                });
            });

            state.maps.rateById = new Map();
            state.maps.rateToVes = new Map([['VES', 1]]);
            state.options.tasas.forEach((rate) => {
                const id = Number(rate.id || 0);
                if (id <= 0) return;
                const origin = normalizeCurrency(rate.moneda_origen);
                const target = normalizeCurrency(rate.moneda_destino);
                const value = roundMoney(rate.valor);
                if (value <= 0) return;
                state.maps.rateById.set(id, { id, moneda_origen: origin, moneda_destino: target, valor: value });
                if (origin === 'VES' && !state.maps.rateToVes.has(target)) state.maps.rateToVes.set(target, roundMoney(1 / value));
                if (target === 'VES' && !state.maps.rateToVes.has(origin)) state.maps.rateToVes.set(origin, value);
            });

            state.maps.productById = new Map();
            state.maps.productByCode = new Map();
            state.maps.ambiguousProductCodes = new Set();
            state.options.productos.forEach((row) => {
                const id = Number(row.id || 0);
                if (id <= 0) return;
                const componentes = Array.isArray(row.componentes)
                    ? row.componentes
                        .map((entry) => ({
                            producto_id: Number(entry?.producto_id || 0),
                            cantidad_requerida: Number(formatDecimal(Math.max(0, toNumber(entry?.cantidad_requerida, 0)), 4, false)),
                        }))
                        .filter((entry) => entry.producto_id > 0 && entry.cantidad_requerida > 0)
                    : [];
                const product = {
                    id,
                    sku: String(row.sku || '').trim(),
                    nombre: String(row.nombre || '').trim(),
                    descripcion: String(row.descripcion || '').trim(),
                    impuesto_id: row.impuesto_id !== null && String(row.impuesto_id || '').trim() !== '' ? Number(row.impuesto_id) : null,
                    precio_base: toNumber(row.precio_base, 0),
                    moneda: normalizeCurrency(row.moneda),
                    unidad: normalizeUnitCode(row.unidad || 'UND'),
                    categoria_id: row.categoria_id !== null && String(row.categoria_id || '').trim() !== '' ? Number(row.categoria_id) : null,
                    categoria_nombre: String(row.categoria_nombre || '').trim(),
                    codigo_barras: String(row.codigo_barras || '').trim(),
                    codigo_qr: String(row.codigo_qr || '').trim(),
                    tipo_producto: String(row.tipo_producto || 'simple').trim().toLowerCase(),
                    modo_composicion: String(row.modo_composicion || 'stock_propio').trim().toLowerCase(),
                    stock_disponible: toNumber(row.stock_disponible, 0),
                    stock_min: toNumber(row.stock_min, 0),
                    stock_max: row.stock_max !== null && String(row.stock_max || '').trim() !== '' ? toNumber(row.stock_max, 0) : null,
                    stock_origen: String(row.stock_origen || 'stock').trim().toLowerCase(),
                    compuesto_sin_componentes: Boolean(row.compuesto_sin_componentes),
                    componentes,
                    imagen_url: String(row.imagen_url || ''),
                    searchIndex: '',
                };
                const unitMeta = getUnitMeta(product.unidad);
                product.unidad = unitMeta.code;
                product.unidad_label = unitMeta.label;
                product.unidad_decimal = unitMeta.allowDecimal;
                product.searchIndex = [product.sku, product.nombre, product.descripcion, product.categoria_nombre, product.codigo_barras, product.codigo_qr].join(' ').toLowerCase();
                state.maps.productById.set(id, product);
                [product.sku, product.codigo_barras, product.codigo_qr].forEach((rawCode) => {
                    const code = normalizeProductCode(rawCode);
                    if (code === '') return;
                    const existing = state.maps.productByCode.get(code);
                    if (existing && Number(existing.id || 0) !== id) {
                        state.maps.productByCode.delete(code);
                        state.maps.ambiguousProductCodes.add(code);
                        return;
                    }
                    if (state.maps.ambiguousProductCodes.has(code)) {
                        return;
                    }
                    state.maps.productByCode.set(code, product);
                });
            });
        };

        const bindEvents = () => {
            if (ui.ratesAlertButton instanceof HTMLButtonElement) {
                ui.ratesAlertButton.addEventListener('click', () => {
                    markRatesAlertsAsSeen();
                });
            }
            if (ui.addCode instanceof HTMLButtonElement) {
                ui.addCode.addEventListener('click', () => {
                    addByCodeInput(null, { clearOnMissing: true });
                });
            }
            if (ui.codeInput instanceof HTMLInputElement) {
                const resetSearchFromSkuFocus = () => {
                    if (!(ui.search instanceof HTMLInputElement)) return;
                    if (state.search === '' && String(ui.search.value || '').trim() === '') return;
                    state.search = '';
                    ui.search.value = '';
                    renderProducts();
                };
                ui.codeInput.addEventListener('focus', resetSearchFromSkuFocus);
                ui.codeInput.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        addByCodeInput(null, {
                            fromRemoteScan: event.isTrusted === false,
                            clearOnMissing: true,
                        });
                    }
                });
            }
            window.addEventListener('bis:remote-scan', (event) => {
                const code = String(event?.detail?.code || '').trim();
                if (code === '') return;
                const insertedInFocusedInput = Boolean(event?.detail?.inserted);
                if (insertedInFocusedInput) return;
                addByCodeInput(code, { fromRemoteScan: true, clearOnMissing: true });
            });
            window.addEventListener('bis:remote-auth', (event) => {
                const status = Number(event?.detail?.status || 0);
                if (status === 401 || status === 403 || status === 404) {
                    authDebug('event.bis:remote-auth', {
                        status,
                        source: String(event?.detail?.source || ''),
                        remoteAuthBlockedBefore: Boolean(state.remoteLink.authBlocked),
                        remoteSessionId: Number(state.remoteLink.sessionId || 0),
                    });
                    state.remoteLink.authBlocked = true;
                    stopRemoteLinkStatusMonitor();
                    window.BISRemoteScanner?.pause?.();
                    setLinkScannerButtonState(false);
                    setLinkScannerStatus('Lector remoto no disponible. Puedes reenlazarlo cuando sea necesario.', 'warning');
                    if (status === 401 || status === 403) {
                        handleBackgroundUnauthorizedSession(
                            'Sesion expirada al comunicarse con el lector remoto.',
                            'remote-bridge'
                        );
                    } else if (status === 404) {
                        notify('warning', 'El modulo de lector remoto no esta disponible en este entorno.');
                    }
                }
            });
            if (linkScannerUi.generate instanceof HTMLButtonElement) {
                linkScannerUi.generate.addEventListener('click', () => {
                    createRemoteLinkSession();
                });
            }
            if (linkScannerUi.copy instanceof HTMLButtonElement) {
                linkScannerUi.copy.addEventListener('click', () => {
                    copyRemoteLinkUrl();
                });
            }
            if (linkScannerUi.closeSession instanceof HTMLButtonElement) {
                linkScannerUi.closeSession.addEventListener('click', () => {
                    closeRemoteLinkSession();
                });
            }
            if (linkScannerModalEl instanceof HTMLElement) {
                linkScannerModalEl.addEventListener('shown.bs.modal', async () => {
                    state.remoteLink.autoCloseOnConnect = false;
                    state.remoteLink.lastState = '';
                    if (isAuthRecoveryActive()) {
                        setLinkScannerLoading(false);
                        setLinkScannerStatus('Recuperando sesion del POS. Espera unos segundos...', 'warning');
                        scheduleAuthRecoveryProbe(300);
                        return;
                    }
                    state.remoteLink.authBlocked = false;
                    window.BISRemoteScanner?.resume?.();
                    setLinkScannerStatus('Cargando estado del enlace del equipo actual...', 'muted');
                    setLinkScannerLoading(true);
                    try {
                        await loadRemoteEquiposForLink();
                        await refreshRemoteLinkStatus(true);
                    } catch (error) {
                        setLinkScannerPairing(null, null);
                        setLinkScannerSession('Sin sesion activa.');
                        setLinkScannerStatus(error instanceof Error ? error.message : 'No se pudo cargar el modulo de enlace.', 'danger');
                        notify('warning', error instanceof Error ? error.message : 'No se pudo cargar el enlace de escaner.');
                    } finally {
                        setLinkScannerLoading(false);
                    }
                });
                linkScannerModalEl.addEventListener('hidden.bs.modal', () => {
                    state.remoteLink.autoCloseOnConnect = false;
                    state.remoteLink.lastState = '';
                });
            }

            const touchFeedbackTimers = new WeakMap();
            const isTouchFeedbackMobileViewport = () => window.matchMedia('(max-width: 767.98px)').matches;
            const resolveTouchFeedbackTarget = (origin) => {
                if (!(origin instanceof Element)) return null;
                return origin.closest(
                    '.ventas-pos-product-card, .ventas-pos-line, .ventas-pos-mobile-switch .btn, .ventas-pos-header-actions .btn, .ventas-pos-actions .btn'
                );
            };
            const pulseTouchFeedback = (target) => {
                if (!(target instanceof HTMLElement)) return;
                const previousTimer = touchFeedbackTimers.get(target);
                if (typeof previousTimer === 'number') {
                    window.clearTimeout(previousTimer);
                }
                target.classList.remove('is-touch-feedback');
                void target.offsetWidth;
                target.classList.add('is-touch-feedback');
                const timerId = window.setTimeout(() => {
                    target.classList.remove('is-touch-feedback');
                    touchFeedbackTimers.delete(target);
                }, 220);
                touchFeedbackTimers.set(target, timerId);
            };
            root.addEventListener('pointerdown', (event) => {
                if (!isTouchFeedbackMobileViewport()) return;
                if (event.pointerType === 'mouse') return;
                const target = resolveTouchFeedbackTarget(event.target instanceof Element ? event.target : null);
                if (target instanceof HTMLElement) {
                    pulseTouchFeedback(target);
                }
            }, { passive: true });

            ui.mobilePanels.forEach((button) => {
                if (!(button instanceof HTMLButtonElement)) return;
                button.addEventListener('click', () => {
                    setMobilePanel(String(button.dataset.panel || 'products'));
                });
            });
            Array.from(ui.mobileKeyboardModeButtons || []).forEach((button) => {
                if (!(button instanceof HTMLButtonElement)) return;
                button.addEventListener('click', () => {
                    const mode = String(button.dataset.mode || 'system');
                    setMobileKeyboardMode(mode, true);
                });
            });
            if (keyboardModeModalEl instanceof HTMLElement) {
                keyboardModeModalEl.addEventListener('shown.bs.modal', () => {
                    syncMobileKeyboardModeButtons();
                });
            }
            if (ui.virtualKeyboardBody instanceof HTMLElement) {
                ui.virtualKeyboardBody.addEventListener('pointerdown', (event) => {
                    event.preventDefault();
                });
                ui.virtualKeyboardBody.addEventListener('click', (event) => {
                    const keyButton = event.target instanceof Element
                        ? event.target.closest('.js-pos-vk-key')
                        : null;
                    if (!(keyButton instanceof HTMLElement)) return;
                    handleVirtualKeyboardKey(keyButton.dataset.key || '');
                });
            }
            if (ui.virtualKeyboardHide instanceof HTMLButtonElement) {
                ui.virtualKeyboardHide.addEventListener('click', () => {
                    deactivateVirtualKeyboardField({ keepVisible: false });
                });
            }
            if (ui.mobileFiltersToggle instanceof HTMLButtonElement) {
                ui.mobileFiltersToggle.addEventListener('click', () => {
                    setMobileFiltersOpen(!state.mobileFiltersOpen);
                    if (state.mobileFiltersOpen && ui.search instanceof HTMLInputElement) {
                        window.setTimeout(() => ui.search?.focus(), 80);
                    }
                });
            }
            const handleViewportChange = () => {
                syncMobileFilterUi();
                syncPosViewportHeight();
                syncMobileKeyboardModeButtons();
                if (!isMobileKeyboardViewport()) {
                    deactivateVirtualKeyboardField({ keepVisible: false });
                    restoreAllManagedVirtualKeyboardFields();
                } else if (isAppKeyboardModeEnabled() && state.mobileKeyboard.activeField) {
                    setVirtualKeyboardVisible(true);
                }
                const activeField = document.activeElement instanceof HTMLElement ? document.activeElement : null;
                if (activeField) {
                    window.setTimeout(() => ensureFieldVisible(activeField), 60);
                }
            };
            window.addEventListener('resize', handleViewportChange);
            window.visualViewport?.addEventListener('resize', handleViewportChange);
            window.visualViewport?.addEventListener('scroll', handleViewportChange);
            document.addEventListener('pointerdown', (event) => {
                const target = event.target instanceof HTMLElement ? event.target : null;
                if (!target) return;
                if (!isAppKeyboardModeEnabled()) return;
                if (target.closest('.js-pos-virtual-keyboard')) return;
                const field = target.closest('input, textarea');
                if (field instanceof HTMLElement && isVirtualKeyboardField(field)) {
                    event.preventDefault();
                    activateVirtualKeyboardField(field);
                    return;
                }
                deactivateVirtualKeyboardField({ keepVisible: false });
            }, true);
            document.addEventListener('focusin', (event) => {
                const target = event.target instanceof HTMLElement ? event.target : null;
                if (!target) return;
                syncPosViewportHeight();
                if (isAppKeyboardModeEnabled() && isVirtualKeyboardField(target)) {
                    activateVirtualKeyboardField(target, { skipFocus: true });
                }
                window.setTimeout(() => ensureFieldVisible(target), 180);
            });
            document.addEventListener('focusout', () => {
                window.setTimeout(() => syncPosViewportHeight(), 180);
            });
            syncPosViewportHeight();
            syncMobileKeyboardModeButtons();

            if (ui.customerQuery instanceof HTMLInputElement) {
                ui.customerQuery.addEventListener('input', () => {
                    state.customerSearch = String(ui.customerQuery?.value || '').trim();
                    if (state.customerSearch === '') {
                        renderCustomerSuggestions([]);
                        return;
                    }
                    renderCustomerSuggestions(findCustomers(state.customerSearch, 8));
                });
                ui.customerQuery.addEventListener('focus', () => {
                    const query = String(ui.customerQuery?.value || '').trim();
                    if (query !== '') {
                        renderCustomerSuggestions(findCustomers(query, 8));
                    }
                });
                ui.customerQuery.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        if (selectFirstCustomerSuggestion()) return;
                        customerListModal?.show();
                        return;
                    }
                    if (event.key === 'ArrowDown' && ui.customerSuggestions instanceof HTMLElement) {
                        const first = ui.customerSuggestions.querySelector('.js-pos-customer-suggestion');
                        if (first instanceof HTMLElement) {
                            event.preventDefault();
                            first.focus();
                        }
                    }
                });
            }
            if (ui.customerSuggestions instanceof HTMLElement) {
                ui.customerSuggestions.addEventListener('click', (event) => {
                    const target = event.target instanceof Element ? event.target.closest('.js-pos-customer-suggestion') : null;
                    if (!(target instanceof HTMLElement)) return;
                    const customerId = Number(target.dataset.customerId || 0);
                    setSelectedCustomer(customerId > 0 ? customerId : null);
                });
            }
            if (ui.customerClear instanceof HTMLButtonElement) {
                ui.customerClear.addEventListener('click', () => {
                    setSelectedCustomer(null);
                    if (ui.customerQuery instanceof HTMLInputElement) ui.customerQuery.value = '';
                });
            }
            if (ui.openCustomerList instanceof HTMLButtonElement) {
                ui.openCustomerList.addEventListener('click', () => {
                    renderCustomerListModal(String(customerListUi.search?.value || ''));
                });
            }
            if (customerListUi.search instanceof HTMLInputElement) {
                customerListUi.search.addEventListener('input', () => {
                    renderCustomerListModal(String(customerListUi.search?.value || ''));
                });
                customerListUi.search.addEventListener('keydown', (event) => {
                    if (event.key !== 'Enter') return;
                    const first = customerListUi.list instanceof HTMLElement
                        ? customerListUi.list.querySelector('.js-pos-customer-list-row')
                        : null;
                    if (!(first instanceof HTMLElement)) return;
                    event.preventDefault();
                    selectCustomerById(first.dataset.customerId || 0);
                    customerListModal?.hide();
                });
            }
            if (customerListUi.list instanceof HTMLElement) {
                customerListUi.list.addEventListener('click', (event) => {
                    const target = event.target instanceof Element ? event.target.closest('.js-pos-customer-list-row') : null;
                    if (!(target instanceof HTMLElement)) return;
                    const customerId = Number(target.dataset.customerId || 0);
                    setSelectedCustomer(customerId > 0 ? customerId : null);
                    customerListModal?.hide();
                });
            }

            if (ui.openDrafts instanceof HTMLButtonElement) {
                ui.openDrafts.addEventListener('click', () => {
                    setDraftModalTab(state.draftModalTab);
                    refreshDraftModalRows(String(draftUi.search?.value || ''));
                });
            }
            if (draftUi.refresh instanceof HTMLButtonElement) {
                draftUi.refresh.addEventListener('click', () => {
                    refreshDraftModalRows(String(draftUi.search?.value || ''));
                });
            }
            if (draftUi.search instanceof HTMLInputElement) {
                draftUi.search.addEventListener('input', () => {
                    refreshDraftModalRows(String(draftUi.search?.value || ''));
                });
            }
            Array.from(draftUi.tabs || []).forEach((button) => {
                if (!(button instanceof HTMLButtonElement)) return;
                button.addEventListener('click', () => {
                    const target = String(button.dataset.target || 'drafts');
                    setDraftModalTab(target);
                });
            });
            if (draftUi.list instanceof HTMLElement) {
                draftUi.list.addEventListener('click', (event) => {
                    const rawTarget = event.target instanceof Element ? event.target : null;
                    if (!rawTarget) return;
                    const loadBtn = rawTarget.closest('.js-pos-draft-load');
                    if (loadBtn instanceof HTMLElement) {
                        const draftId = Number(loadBtn.dataset.draftId || 0);
                        loadDraftById(draftId);
                        return;
                    }
                    const transferBtn = rawTarget.closest('.js-pos-draft-transfer');
                    if (transferBtn instanceof HTMLElement) {
                        if (transferBtn instanceof HTMLButtonElement && transferBtn.disabled) {
                            notify('warning', 'No hay cajas destino disponibles en esta sucursal.');
                            return;
                        }
                        const draftId = Number(transferBtn.dataset.draftId || 0);
                        openDraftTransferModal(draftId);
                        return;
                    }
                    const deleteBtn = rawTarget.closest('.js-pos-draft-delete');
                    if (deleteBtn instanceof HTMLElement) {
                        const draftId = Number(deleteBtn.dataset.draftId || 0);
                        openDraftDeleteModal(draftId);
                    }
                });
            }
            if (draftUi.webList instanceof HTMLElement) {
                draftUi.webList.addEventListener('click', (event) => {
                    const rawTarget = event.target instanceof Element ? event.target : null;
                    if (!rawTarget) return;
                    const loadBtn = rawTarget.closest('.js-pos-web-cart-load');
                    if (loadBtn instanceof HTMLElement) {
                        const webCartId = Number(loadBtn.dataset.webCartId || 0);
                        const rowEl = loadBtn.closest('[data-web-cart-id]');
                        const rowBranchId = rowEl instanceof HTMLElement ? Number(rowEl.dataset.webCartBranchId || 0) : 0;
                        loadWebCartById(webCartId, rowBranchId);
                        return;
                    }
                    const releaseBtn = rawTarget.closest('.js-pos-web-cart-release');
                    if (releaseBtn instanceof HTMLElement) {
                        const webCartId = Number(releaseBtn.dataset.webCartId || 0);
                        const rowEl = releaseBtn.closest('[data-web-cart-id]');
                        const rowBranchId = rowEl instanceof HTMLElement ? Number(rowEl.dataset.webCartBranchId || 0) : 0;
                        void releaseWebCartById(webCartId, false, true, rowBranchId).then((ok) => {
                            if (ok) {
                                refreshDraftModalRows(String(draftUi.search?.value || ''));
                            }
                        });
                        return;
                    }
                    const deleteBtn = rawTarget.closest('.js-pos-web-cart-delete');
                    if (deleteBtn instanceof HTMLElement) {
                        if (deleteBtn instanceof HTMLButtonElement && deleteBtn.disabled) {
                            notify('warning', 'Debes liberar el carrito antes de eliminarlo.');
                            return;
                        }
                        const webCartId = Number(deleteBtn.dataset.webCartId || 0);
                        const rowEl = deleteBtn.closest('[data-web-cart-id]');
                        const rowBranchId = rowEl instanceof HTMLElement ? Number(rowEl.dataset.webCartBranchId || 0) : 0;
                        openWebCartDeleteModal(webCartId, rowBranchId);
                    }
                });
            }
            if (draftUi.creditList instanceof HTMLElement) {
                draftUi.creditList.addEventListener('click', (event) => {
                    const rawTarget = event.target instanceof Element ? event.target : null;
                    if (!rawTarget) return;
                    const loadBtn = rawTarget.closest('.js-pos-credit-load');
                    if (!(loadBtn instanceof HTMLElement)) return;
                    if (loadBtn instanceof HTMLButtonElement && loadBtn.disabled) {
                        notify('warning', 'La cuenta seleccionada ya no admite abonos.');
                        return;
                    }
                    const creditId = Number(loadBtn.dataset.creditId || 0);
                    const rowEl = loadBtn.closest('[data-credit-id]');
                    const branchId = Number(ui.branch?.value || (rowEl instanceof HTMLElement ? rowEl.dataset.creditBranchId || 0 : 0) || 0);
                    loadCreditById(creditId, branchId);
                });
            }
            if (draftModalEl instanceof HTMLElement) {
                draftModalEl.addEventListener('shown.bs.modal', () => {
                    setDraftModalTab(state.draftModalTab);
                    refreshDraftModalRows(String(draftUi.search?.value || ''));
                    draftUi.search?.focus();
                });
            }

            if (ui.search instanceof HTMLInputElement) {
                ui.search.addEventListener('focus', () => {
                    if (ui.codeInput instanceof HTMLInputElement) {
                        ui.codeInput.value = '';
                    }
                });
                ui.search.addEventListener('input', () => {
                    state.search = String(ui.search.value || '').trim();
                    renderProducts();
                });
            }
            if (ui.category instanceof HTMLSelectElement) {
                ui.category.addEventListener('change', () => {
                    state.category = String(ui.category?.value || '');
                    renderProducts();
                });
            }

            ui.inputModes.forEach((button) => {
                if (!(button instanceof HTMLButtonElement)) return;
                button.addEventListener('click', () => {
                    const mode = String(button.dataset.mode || 'manual');
                    state.inputMode = mode === 'scanner' ? 'scanner' : 'manual';
                    ui.inputModes.forEach((node) => node.classList.remove('is-active'));
                    button.classList.add('is-active');
                    if (ui.codeInput instanceof HTMLInputElement) ui.codeInput.focus();
                });
            });

            ui.viewModes.forEach((button) => {
                if (!(button instanceof HTMLButtonElement)) return;
                button.addEventListener('click', () => {
                    state.viewMode = String(button.dataset.view || 'grid-lg');
                    ui.viewModes.forEach((node) => node.classList.remove('is-active'));
                    button.classList.add('is-active');
                    renderProducts();
                });
            });

            if (ui.currency instanceof HTMLSelectElement) {
                ui.currency.addEventListener('change', () => {
                    renderRateOptions(null);
                    repriceCart();
                    renderProducts();
                });
            }
            if (ui.docType instanceof HTMLSelectElement) {
                ui.docType.addEventListener('change', () => {
                    persistTicketBackup();
                });
            }
            if (ui.branch instanceof HTMLSelectElement) {
                ui.branch.addEventListener('change', () => {
                    if (isCreditAbonoContext()) {
                        const selectedBranch = Number(ui.branch?.value || 0);
                        const creditBranch = Number(state.activeCredit?.sucursal_id || 0);
                        if (selectedBranch > 0 && creditBranch > 0 && selectedBranch !== creditBranch) {
                            clearCreditContext({ keepPaymentMode: true, keepCustomer: false });
                            notify('info', 'La cuenta a credito activa se libero al cambiar de sucursal.');
                        }
                    }
                    persistTicketBackup();
                });
            }
            if (ui.rate instanceof HTMLSelectElement) {
                ui.rate.addEventListener('change', () => {
                    repriceCart();
                    renderProducts();
                });
            }
            if (ui.paymentMode instanceof HTMLSelectElement) {
                ui.paymentMode.addEventListener('change', () => {
                    state.paymentMode = normalizePaymentMode(ui.paymentMode.value);
                    if (isCreditSaleMode()) {
                        state.changes = [];
                        renderPayments();
                    }
                    recalcTotals();
                    updatePaymentContextUi();
                });
            }

            if (ui.productsWrap instanceof HTMLElement) {
                ui.productsWrap.addEventListener('click', (event) => {
                    const rawTarget = event.target instanceof Element ? event.target : null;
                    if (!rawTarget) return;
                    const previewBtn = rawTarget.closest('.js-pos-product-image-preview');
                    if (previewBtn instanceof HTMLElement) {
                        const previewProduct = state.maps.productById.get(Number(previewBtn.dataset.productId || 0));
                        if (previewProduct) openProductPreview(previewProduct);
                        event.preventDefault();
                        event.stopPropagation();
                        return;
                    }
                    const target = rawTarget.closest('.ventas-pos-product-card[data-product-id]');
                    if (!(target instanceof HTMLElement)) return;
                    const product = state.maps.productById.get(Number(target.dataset.productId || 0));
                    if (!product) return;
                    if (getProductStockState(product) === 'out') {
                        notify('warning', `Sin stock para ${product.nombre}.`);
                        return;
                    }
                    addProductToCart(product, 1);
                });
                ui.productsWrap.addEventListener('keydown', (event) => {
                    const target = event.target instanceof Element ? event.target.closest('.ventas-pos-product-card[data-product-id]') : null;
                    if (!(target instanceof HTMLElement)) return;

                    if (event.key === 'ArrowRight') {
                        event.preventDefault();
                        event.stopPropagation();
                        moveProductFocus('right');
                        return;
                    }
                    if (event.key === 'ArrowLeft') {
                        event.preventDefault();
                        event.stopPropagation();
                        moveProductFocus('left');
                        return;
                    }
                    if (event.key === 'ArrowDown') {
                        event.preventDefault();
                        event.stopPropagation();
                        moveProductFocus('down');
                        return;
                    }
                    if (event.key === 'ArrowUp') {
                        event.preventDefault();
                        event.stopPropagation();
                        moveProductFocus('up');
                        return;
                    }
                    if (event.key === 'Home') {
                        event.preventDefault();
                        event.stopPropagation();
                        moveProductFocus('home');
                        return;
                    }
                    if (event.key === 'End') {
                        event.preventDefault();
                        event.stopPropagation();
                        moveProductFocus('end');
                        return;
                    }

                    if (event.key !== 'Enter' && event.key !== ' ') return;
                    event.preventDefault();
                    event.stopPropagation();
                    const product = state.maps.productById.get(Number(target.dataset.productId || 0));
                    if (!product) return;
                    if (getProductStockState(product) === 'out') {
                        notify('warning', `Sin stock para ${product.nombre}.`);
                        return;
                    }
                    addProductToCart(product, 1);
                });
            }

            if (ui.lines instanceof HTMLElement) {
                ui.lines.addEventListener('click', (event) => {
                    const target = event.target instanceof Element ? event.target : null;
                    if (!target) return;
                    const row = target.closest('[data-line-key]');
                    if (!(row instanceof HTMLElement)) return;
                    const key = String(row.dataset.lineKey || '');
                    if (!state.cart.has(key)) return;
                    if (target.closest('.js-pos-line-remove')) {
                        state.cart.delete(key);
                        renderCart();
                        refreshRenderedProductStockState();
                        recalcTotals();
                        scheduleReservationSync(100);
                    }
                });
                ui.lines.addEventListener('input', (event) => {
                    const target = event.target instanceof Element ? event.target : null;
                    if (!target) return;
                    const row = target.closest('[data-line-key]');
                    if (!(row instanceof HTMLElement)) return;
                    const key = String(row.dataset.lineKey || '');
                    const line = state.cart.get(key);
                    if (!line) return;
                    if (target.classList.contains('js-pos-line-qty') && target instanceof HTMLInputElement) {
                        applyQtyInputChange(key, line, target, false);
                    }
                });
                ui.lines.addEventListener('change', (event) => {
                    const target = event.target instanceof Element ? event.target : null;
                    if (!target) return;
                    const row = target.closest('[data-line-key]');
                    if (!(row instanceof HTMLElement)) return;
                    const key = String(row.dataset.lineKey || '');
                    const line = state.cart.get(key);
                    if (!line) return;
                    if (target.classList.contains('js-pos-line-qty') && target instanceof HTMLInputElement) {
                        applyQtyInputChange(key, line, target, true);
                    }
                });
            }

            if (ui.paymentAdd instanceof HTMLButtonElement) {
                ui.paymentAdd.addEventListener('click', () => {
                    const methodId = Number(ui.paymentMethod?.value || 0);
                    const amount = toNumber(ui.paymentAmount?.value || 0, 0);
                    if (methodId <= 0) {
                        notify('warning', 'Selecciona metodo de pago.');
                        return;
                    }
                    if (amount <= 0) {
                        notify('warning', 'Indica monto valido.');
                        return;
                    }
                    const method = state.maps.paymentMethodById.get(methodId);
                    if (!method) return;
                    const convertedRaw = convertAmount(amount, method.moneda, getCurrentCurrency(), getCurrentRateId());
                    const converted = convertedRaw === null ? null : Number(formatDecimal(convertedRaw, 2, false));
                    if (converted === null) {
                        notify('warning', `No hay tasa para convertir ${method.moneda} a ${getCurrentCurrency()}.`);
                        return;
                    }
                    state.paymentUid += 1;
                    state.payments.push({
                        uid: state.paymentUid,
                        metodo_pago_id: methodId,
                        nombre: method.nombre,
                        tipo: method.tipo,
                        monto: amount,
                        moneda: method.moneda,
                        tasa_id: method.moneda === getCurrentCurrency() ? null : (getCurrentRateId() || null),
                        referencia: String(ui.paymentRef?.value || '').trim() || null,
                        monto_convertido: converted,
                        permite_cambio: Boolean(method.permite_cambio),
                        icono_url: method.icono_url || '',
                    });
                    if (ui.paymentAmount instanceof HTMLInputElement) ui.paymentAmount.value = '';
                    if (ui.paymentRef instanceof HTMLInputElement) ui.paymentRef.value = '';
                    renderPayments();
                    recalcTotals();
                });
            }

            if (ui.paymentMethod instanceof HTMLSelectElement) {
                ui.paymentMethod.addEventListener('change', () => {
                    syncPaymentEquivalentHint();
                });
            }
            if (ui.paymentAmount instanceof HTMLInputElement) {
                ui.paymentAmount.addEventListener('input', () => {
                    syncPaymentEquivalentHint();
                });
            }

            [ui.paymentMethod, ui.paymentAmount, ui.paymentRef].forEach((node) => {
                if (!(node instanceof HTMLElement)) return;
                node.addEventListener('keydown', (event) => {
                    if (isConfirmDialogOpen()) return;
                    if (event.key !== 'Enter') return;
                    event.preventDefault();
                    ui.paymentAdd?.click();
                });
            });

            if (ui.changeAdd instanceof HTMLButtonElement) {
                ui.changeAdd.addEventListener('click', () => {
                    if (isCreditSaleMode() || isCreditAbonoContext()) {
                        notify('warning', 'El cambio no aplica en modo credito.');
                        return;
                    }
                    const methodId = Number(ui.changeMethod?.value || 0);
                    const amount = toNumber(ui.changeAmount?.value || 0, 0);
                    if (state.totals.change_due <= 0) {
                        notify('warning', 'Esta venta no genera cambio.');
                        return;
                    }
                    if (methodId <= 0) {
                        notify('warning', 'Selecciona metodo de cambio.');
                        return;
                    }
                    if (amount <= 0) {
                        notify('warning', 'Indica monto valido para el cambio.');
                        return;
                    }
                    const method = state.maps.paymentMethodById.get(methodId);
                    if (!method || !method.permite_cambio) {
                        notify('warning', 'El metodo seleccionado no puede usarse para cambio.');
                        return;
                    }
                    const remaining = Math.max(
                        0,
                        toNumber(state.totals.change_due, 0) - toNumber(state.totals.change_assigned, 0)
                    );
                    const convertedRaw = convertAmount(amount, method.moneda, getCurrentCurrency(), getCurrentRateId());
                    const converted = convertedRaw === null ? null : Number(formatDecimal(convertedRaw, 2, false));
                    if (converted === null) {
                        notify('warning', `No hay tasa para convertir ${method.moneda} a ${getCurrentCurrency()}.`);
                        return;
                    }
                    if (converted > (remaining + 0.0001)) {
                        notify('warning', `El cambio pendiente por asignar es ${formatDecimal(remaining, 2, true)}.`);
                        return;
                    }
                    state.paymentUid += 1;
                    state.changes.push({
                        uid: state.paymentUid,
                        metodo_pago_id: methodId,
                        nombre: method.nombre,
                        tipo: method.tipo,
                        monto: amount,
                        moneda: method.moneda,
                        tasa_id: method.moneda === getCurrentCurrency() ? null : (getCurrentRateId() || null),
                        referencia: String(ui.changeRef?.value || '').trim() || null,
                        monto_convertido: converted,
                        permite_cambio: Boolean(method.permite_cambio),
                        icono_url: method.icono_url || '',
                    });
                    if (ui.changeAmount instanceof HTMLInputElement) ui.changeAmount.value = '';
                    if (ui.changeRef instanceof HTMLInputElement) ui.changeRef.value = '';
                    renderPayments();
                    recalcTotals();
                });
            }

            [ui.changeMethod, ui.changeAmount, ui.changeRef].forEach((node) => {
                if (!(node instanceof HTMLElement)) return;
                node.addEventListener('keydown', (event) => {
                    if (isConfirmDialogOpen()) return;
                    if (event.key !== 'Enter') return;
                    event.preventDefault();
                    ui.changeAdd?.click();
                });
            });

            if (ui.paymentList instanceof HTMLElement) {
                ui.paymentList.addEventListener('click', (event) => {
                    const target = event.target instanceof Element ? event.target : null;
                    if (!target) return;
                    const row = target.closest('[data-payment-id]');
                    if (!(row instanceof HTMLElement)) return;
                    if (!target.closest('.js-pos-payment-remove')) return;
                    const paymentId = Number(row.dataset.paymentId || 0);
                    state.payments = state.payments.filter((entry) => Number(entry.uid) !== paymentId);
                    renderPayments();
                    recalcTotals();
                });
            }

            if (ui.changeList instanceof HTMLElement) {
                ui.changeList.addEventListener('click', (event) => {
                    const target = event.target instanceof Element ? event.target : null;
                    if (!target) return;
                    const row = target.closest('[data-change-id]');
                    if (!(row instanceof HTMLElement)) return;
                    if (!target.closest('.js-pos-change-remove')) return;
                    const changeId = Number(row.dataset.changeId || 0);
                    state.changes = state.changes.filter((entry) => Number(entry.uid) !== changeId);
                    renderPayments();
                    recalcTotals();
                });
            }

            if (ui.saveDraft instanceof HTMLButtonElement) ui.saveDraft.addEventListener('click', saveDraft);
            if (ui.finalize instanceof HTMLButtonElement) {
                ui.finalize.addEventListener('click', () => {
                    openPaymentModal('amount');
                });
            }
            if (ui.mobileExitView instanceof HTMLButtonElement) {
                ui.mobileExitView.addEventListener('click', () => {
                    const adminDirect = Boolean(state.options?.secure_exit?.admin_direct);
                    if (adminDirect) {
                        void runSecureExitFlow('');
                        return;
                    }
                    openSecureExitModal();
                });
            }
            if (ui.paymentConfirm instanceof HTMLButtonElement) {
                ui.paymentConfirm.addEventListener('click', finalizeSale);
            }
            if (ui.clear instanceof HTMLButtonElement) ui.clear.addEventListener('click', clearTicket);

            if (ui.openCash instanceof HTMLButtonElement) ui.openCash.addEventListener('click', openCashOpenModal);
            if (ui.closeCash instanceof HTMLButtonElement) ui.closeCash.addEventListener('click', openCashCloseModal);
            if (ui.reprintLast instanceof HTMLButtonElement) ui.reprintLast.addEventListener('click', reprintLastSale);
            if (ui.fullscreen instanceof HTMLButtonElement) {
                ui.fullscreen.addEventListener('click', () => {
                    toggleFullscreen();
                });
            }

            if (cashOpenForm.form instanceof HTMLFormElement) {
                cashOpenForm.form.addEventListener('submit', (event) => {
                    event.preventDefault();
                    openCash();
                });
            }
            if (cashCloseUi.form instanceof HTMLFormElement) {
                cashCloseUi.form.addEventListener('submit', (event) => {
                    event.preventDefault();
                    submitCashClose();
                });
            }
            if (cashCloseUi.refresh instanceof HTMLButtonElement) {
                cashCloseUi.refresh.addEventListener('click', () => {
                    openCashCloseModal();
                });
            }
            if (cashCloseUi.sales instanceof HTMLElement) {
                cashCloseUi.sales.addEventListener('click', (event) => {
                    const target = event.target instanceof Element ? event.target : null;
                    if (!target) return;
                    const button = target.closest('.js-pos-cash-close-sale-view');
                    if (!(button instanceof HTMLElement)) return;
                    const saleId = Number(button.dataset.saleId || 0);
                    if (saleId <= 0) {
                        notify('warning', 'La factura no tiene identificador valido para visualizarla.');
                        return;
                    }
                    void openCashCloseSaleView(saleId);
                });
            }
            if (exitAuthForm.form instanceof HTMLFormElement) {
                exitAuthForm.form.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const adminPassword = String(exitAuthForm.password?.value || '').trim();
                    if (adminPassword === '') {
                        notify('warning', 'Debes ingresar la clave de administrador.');
                        exitAuthForm.password?.focus();
                        return;
                    }
                    const ok = await runSecureExitFlow(adminPassword);
                    if (ok) {
                        exitAuthModal?.hide();
                    }
                });
            }
            if (exitAuthForm.scan instanceof HTMLButtonElement) {
                exitAuthForm.scan.addEventListener('click', () => {
                    openScannerFor('exit-admin');
                });
            }
            if (draftDeleteForm.form instanceof HTMLFormElement) {
                draftDeleteForm.form.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const targetType = String(draftDeleteForm.targetType?.value || 'draft').trim().toLowerCase();
                    if (targetType === 'web_cart') {
                        await secureDeleteWebCartById();
                        return;
                    }
                    await secureDeleteDraftById();
                });
            }
            if (draftTransferForm.form instanceof HTMLFormElement) {
                draftTransferForm.form.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    await transferDraftById();
                });
            }
            if (draftDeleteForm.scan instanceof HTMLButtonElement) {
                draftDeleteForm.scan.addEventListener('click', () => {
                    openScannerFor('draft-delete-admin');
                });
            }
            if (customerForm.form instanceof HTMLFormElement) {
                customerForm.form.addEventListener('submit', (event) => {
                    event.preventDefault();
                    saveCustomer();
                });
            }
            if (customerModalEl instanceof HTMLElement) {
                customerModalEl.addEventListener('hidden.bs.modal', () => clearCustomerErrors());
                customerModalEl.addEventListener('shown.bs.modal', () => customerForm.rif?.focus());
            }
            if (paymentModalEl instanceof HTMLElement) {
                paymentModalEl.addEventListener('shown.bs.modal', () => {
                    updatePaymentContextUi();
                    syncPaymentEquivalentHint();
                    window.setTimeout(() => focusPaymentField(), 80);
                });
                paymentModalEl.addEventListener('keydown', (event) => {
                    if (event.key !== 'Enter') return;
                    if (!isConfirmDialogOpen()) return;
                    const target = event.target instanceof Element ? event.target : null;
                    if (target?.closest('.swal2-container')) return;
                    event.preventDefault();
                    event.stopPropagation();
                }, true);
            }
            if (quickRatesModalEl instanceof HTMLElement) {
                quickRatesModalEl.addEventListener('shown.bs.modal', () => {
                    markRatesAlertsAsSeen();
                    refreshRateAlertsFromServer();
                });
            }
            if (cashOpenModalEl instanceof HTMLElement) {
                cashOpenModalEl.addEventListener('shown.bs.modal', () => {
                    renderCashOpenRows();
                    const firstInput = cashOpenModalEl.querySelector('.js-pos-cash-open-row-amount');
                    window.setTimeout(() => focusInput(firstInput), 80);
                });
            }
            if (cashCloseModalEl instanceof HTMLElement) {
                cashCloseModalEl.addEventListener('shown.bs.modal', () => {
                    activateCashCloseTab('close');
                    syncCashCloseTotals();
                    const firstInput = cashCloseModalEl.querySelector('.js-pos-cash-close-row-amount');
                    window.setTimeout(() => focusInput(firstInput), 80);
                });
            }
            if (cashCloseUi.declarations instanceof HTMLElement) {
                cashCloseUi.declarations.addEventListener('input', (event) => {
                    const target = event.target instanceof HTMLInputElement ? event.target : null;
                    if (!target || !target.classList.contains('js-pos-cash-close-row-amount')) return;
                    syncCashCloseTotals();
                });
            }
            if (cashOpenForm.rows instanceof HTMLElement) {
                cashOpenForm.rows.addEventListener('keydown', (event) => {
                    const target = event.target instanceof HTMLInputElement ? event.target : null;
                    if (!target || !target.classList.contains('js-pos-cash-open-row-amount')) return;
                    if (event.key !== 'Enter') return;
                    event.preventDefault();
                    openCash();
                });
            }
            if (cashCloseUi.declarations instanceof HTMLElement) {
                cashCloseUi.declarations.addEventListener('keydown', (event) => {
                    const target = event.target instanceof HTMLInputElement ? event.target : null;
                    if (!target || !target.classList.contains('js-pos-cash-close-row-amount')) return;
                    if (event.key !== 'Enter') return;
                    event.preventDefault();
                    submitCashClose();
                });
            }
            if (customerListModalEl instanceof HTMLElement) {
                customerListModalEl.addEventListener('shown.bs.modal', () => {
                    renderCustomerListModal(String(customerListUi.search?.value || ''));
                    customerListUi.search?.focus();
                });
            }
            if (exitAuthModalEl instanceof HTMLElement) {
                exitAuthModalEl.addEventListener('shown.bs.modal', () => {
                    exitAuthForm.password?.focus();
                });
                exitAuthModalEl.addEventListener('hidden.bs.modal', () => {
                    state.scannerTarget = 'product';
                    if (exitAuthForm.password instanceof HTMLInputElement) {
                        exitAuthForm.password.value = '';
                    }
                });
            }
            if (draftDeleteModalEl instanceof HTMLElement) {
                draftDeleteModalEl.addEventListener('shown.bs.modal', () => {
                    const targetType = String(draftDeleteForm.targetType?.value || 'draft').trim().toLowerCase();
                    const needsPassword = !(targetType === 'web_cart' && state.isAdminPos);
                    if (needsPassword) {
                        draftDeleteForm.password?.focus();
                    } else {
                        draftDeleteForm.submit?.focus();
                    }
                });
                draftDeleteModalEl.addEventListener('hidden.bs.modal', () => {
                    state.pendingDraftDeleteId = null;
                    state.pendingWebCartDeleteId = null;
                    state.pendingWebCartDeleteBranchId = null;
                    state.scannerTarget = 'product';
                    if (draftDeleteForm.saleId instanceof HTMLInputElement) {
                        draftDeleteForm.saleId.value = '';
                    }
                    if (draftDeleteForm.targetType instanceof HTMLInputElement) {
                        draftDeleteForm.targetType.value = 'draft';
                    }
                    if (draftDeleteForm.password instanceof HTMLInputElement) {
                        draftDeleteForm.password.value = '';
                    }
                    configureDeleteAuthModal({
                        targetType: 'draft',
                        targetId: 0,
                        title: 'Eliminar borrador',
                        note: 'Solo un administrador puede eliminar un borrador y liberar su reserva de stock.',
                        submitTitle: 'Eliminar borrador',
                        submitLabel: 'Eliminar borrador',
                        requiresPassword: true,
                    });
                });
            }
            if (draftTransferModalEl instanceof HTMLElement) {
                draftTransferModalEl.addEventListener('shown.bs.modal', () => {
                    const requiresPassword = !state.isAdminPos;
                    if (draftTransferForm.target instanceof HTMLSelectElement) {
                        if (draftTransferForm.target.options.length > 1) {
                            draftTransferForm.target.focus();
                        } else if (requiresPassword) {
                            draftTransferForm.password?.focus();
                        }
                    }
                });
                draftTransferModalEl.addEventListener('hidden.bs.modal', () => {
                    state.pendingDraftTransferId = null;
                    if (draftTransferForm.draftId instanceof HTMLInputElement) {
                        draftTransferForm.draftId.value = '';
                    }
                    if (draftTransferForm.target instanceof HTMLSelectElement) {
                        draftTransferForm.target.innerHTML = '<option value="">Selecciona caja destino</option>';
                    }
                    if (draftTransferForm.password instanceof HTMLInputElement) {
                        draftTransferForm.password.value = '';
                    }
                    if (draftTransferForm.submit instanceof HTMLButtonElement) {
                        draftTransferForm.submit.disabled = false;
                    }
                });
            }

            if (ui.openScanner instanceof HTMLButtonElement) ui.openScanner.addEventListener('click', () => openScannerFor('product'));
            if (scanner.cartList instanceof HTMLElement) {
                scanner.cartList.addEventListener('click', (event) => {
                    const target = event.target instanceof Element ? event.target.closest('.js-pos-scanner-line-minus') : null;
                    if (!(target instanceof HTMLElement)) return;
                    const lineKey = String(target.dataset.lineKey || '').trim();
                    if (lineKey === '') return;
                    decrementCartLineFromScanner(lineKey);
                });
            }
            if (scannerModalEl instanceof HTMLElement) {
                scannerModalEl.addEventListener('shown.bs.modal', async () => {
                    initDetector();
                    scanner.lastCode = '';
                    scanner.lastReadAt = 0;
                    renderScannerCartSummary();
                    await fillCameraDevices();
                    await startScanner();
                });
                scannerModalEl.addEventListener('hidden.bs.modal', () => {
                    stopScanner();
                    scanner.lastCode = '';
                    scanner.lastReadAt = 0;
                    state.scannerTarget = 'product';
                });
            }
            if (scanner.start instanceof HTMLButtonElement) scanner.start.addEventListener('click', startScanner);
            if (scanner.stop instanceof HTMLButtonElement) scanner.stop.addEventListener('click', stopScanner);
            if (scanner.camera instanceof HTMLSelectElement) {
                scanner.camera.addEventListener('change', () => {
                    if (scanner.active) startScanner();
                });
            }
            if (scanner.file instanceof HTMLInputElement) {
                scanner.file.addEventListener('change', () => {
                    const file = scanner.file.files && scanner.file.files.length ? scanner.file.files[0] : null;
                    if (file) scanFile(file);
                });
            }

            [calculatorUi.a, calculatorUi.b, calculatorUi.op].forEach((node) => {
                if (!(node instanceof HTMLElement)) return;
                node.addEventListener('input', updateCalculator);
                node.addEventListener('change', updateCalculator);
                node.addEventListener('keydown', (event) => {
                    if (event.key !== 'Enter') return;
                    event.preventDefault();
                    updateCalculator();
                });
            });
            if (calculatorUi.eq instanceof HTMLButtonElement) {
                calculatorUi.eq.addEventListener('click', updateCalculator);
            }
            if (calculatorUi.clear instanceof HTMLButtonElement) {
                calculatorUi.clear.addEventListener('click', () => {
                    if (calculatorUi.a instanceof HTMLInputElement) calculatorUi.a.value = '0';
                    if (calculatorUi.b instanceof HTMLInputElement) calculatorUi.b.value = '0';
                    if (calculatorUi.op instanceof HTMLSelectElement) calculatorUi.op.value = '+';
                    updateCalculator();
                });
            }

            document.addEventListener('click', (event) => {
                if (!(ui.customerSuggestions instanceof HTMLElement)) return;
                const target = event.target instanceof Element ? event.target : null;
                if (!target) return;
                const insideCustomerSearch = target.closest('.ventas-pos-customer-search-wrap') || target.closest('.js-pos-customer-suggestions');
                if (!insideCustomerSearch) {
                    ui.customerSuggestions.classList.remove('is-open');
                }
            });

            document.addEventListener('keydown', blockBackgroundEventWhenConfirmOpen, true);
            document.addEventListener('keyup', blockBackgroundEventWhenConfirmOpen, true);
            document.addEventListener('keypress', blockBackgroundEventWhenConfirmOpen, true);
            document.addEventListener('click', blockBackgroundEventWhenConfirmOpen, true);

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' && isConfirmDialogOpen()) {
                    const target = event.target instanceof Element ? event.target : null;
                    if (!target?.closest('.swal2-container')) {
                        event.preventDefault();
                        event.stopImmediatePropagation();
                        return;
                    }
                }
                const key = String(event.key || '').toLowerCase();
                const ctrl = event.ctrlKey || event.metaKey;
                const shift = event.shiftKey;
                const alt = event.altKey;
                const typing = isTypingContext(event);
                if (isSecureExitShortcut(event)) {
                    if (event.repeat) return;
                    event.preventDefault();
                    const adminDirect = Boolean(state.options?.secure_exit?.admin_direct);
                    if (adminDirect) {
                        void runSecureExitFlow('');
                    } else {
                        openSecureExitModal();
                    }
                    return;
                }

                if (event.key === 'F1') {
                    event.preventDefault();
                    if (ui.openHelp instanceof HTMLButtonElement) {
                        ui.openHelp.click();
                    } else {
                        helpModal?.show();
                    }
                    return;
                }
                if (event.key === 'F2') {
                    event.preventDefault();
                    if (shift) {
                        openScannerFor('product');
                    } else {
                        focusCodeInput();
                    }
                    return;
                }
                if (event.key === 'F3') {
                    event.preventDefault();
                    if (shift) {
                        customerListModal?.show();
                    } else {
                        customerModal?.show();
                    }
                    return;
                }
                if (event.key === 'F4') {
                    event.preventDefault();
                    if (shift) {
                        if (isPaymentModalOpen()) {
                            ui.changeAdd?.click();
                        } else {
                            openPaymentModal('change-amount');
                        }
                    } else if (isPaymentModalOpen()) {
                        ui.paymentAdd?.click();
                    } else {
                        openPaymentModal('amount');
                    }
                    return;
                }
                if (event.key === 'F6') {
                    event.preventDefault();
                    const mode = state.inputMode === 'manual' ? 'scanner' : 'manual';
                    const btn = Array.from(ui.inputModes).find((node) => String(node.dataset.mode || '') === mode);
                    if (btn instanceof HTMLButtonElement) btn.click();
                    return;
                }
                if (event.key === 'F7') {
                    event.preventDefault();
                    calculatorModal?.show();
                    window.setTimeout(() => focusInput(calculatorUi.a), 120);
                    return;
                }
                if (event.key === 'F8') {
                    event.preventDefault();
                    if (isPaymentModalOpen()) {
                        finalizeSale();
                    } else {
                        openPaymentModal('amount');
                    }
                    return;
                }
                if (event.key === 'F9') {
                    event.preventDefault();
                    clearTicket();
                    return;
                }
                if (event.key === 'F10') {
                    event.preventDefault();
                    setDraftModalTab(state.draftModalTab);
                    refreshDraftModalRows(String(draftUi.search?.value || ''));
                    draftModal?.show();
                    return;
                }
                if (event.key === 'F11') {
                    event.preventDefault();
                    toggleFullscreen();
                    return;
                }

                if (typing && !ctrl && !alt) return;

                if (!ctrl && !shift && !alt && event.key === 'ArrowRight') {
                    event.preventDefault();
                    setMobilePanel('products');
                    moveProductFocus('right');
                    return;
                }
                if (!ctrl && !shift && !alt && event.key === 'ArrowLeft') {
                    event.preventDefault();
                    setMobilePanel('products');
                    moveProductFocus('left');
                    return;
                }
                if (!ctrl && !shift && !alt && event.key === 'ArrowDown') {
                    event.preventDefault();
                    setMobilePanel('products');
                    moveProductFocus('down');
                    return;
                }
                if (!ctrl && !shift && !alt && event.key === 'ArrowUp') {
                    event.preventDefault();
                    setMobilePanel('products');
                    moveProductFocus('up');
                    return;
                }
                if (!ctrl && !shift && !alt && event.key === 'Home') {
                    event.preventDefault();
                    setMobilePanel('products');
                    moveProductFocus('home');
                    return;
                }
                if (!ctrl && !shift && !alt && event.key === 'End') {
                    event.preventDefault();
                    setMobilePanel('products');
                    moveProductFocus('end');
                    return;
                }

                if (ctrl && !shift && !alt && key === 's') {
                    event.preventDefault();
                    saveDraft();
                    return;
                }
                if (ctrl && !shift && !alt && key === 'd') {
                    event.preventDefault();
                    setDraftModalTab(state.draftModalTab);
                    refreshDraftModalRows(String(draftUi.search?.value || ''));
                    draftModal?.show();
                    return;
                }
                if (ctrl && shift && !alt && key === 'k') {
                    event.preventDefault();
                    setDraftModalTab('credits');
                    refreshDraftModalRows(String(draftUi.search?.value || ''));
                    draftModal?.show();
                    return;
                }
                if (ctrl && !shift && !alt && key === 'b') {
                    event.preventDefault();
                    openCashOpenModal();
                    return;
                }
                if (ctrl && shift && !alt && key === 'p') {
                    event.preventDefault();
                    reprintLastSale();
                    return;
                }
                if (ctrl && shift && !alt && key === 'b') {
                    event.preventDefault();
                    openCashCloseModal();
                    return;
                }
                if (ctrl && !shift && !alt && key === 'l') {
                    event.preventDefault();
                    openScannerFor('product');
                    return;
                }
                if (ctrl && shift && !alt && key === 'l') {
                    event.preventDefault();
                    linkScannerModal?.show();
                    return;
                }
                if (ctrl && !shift && !alt && key === 'f') {
                    event.preventDefault();
                    focusProductSearch();
                    return;
                }
                if (ctrl && shift && !alt && key === 'f') {
                    event.preventDefault();
                    focusCategoryFilter();
                    return;
                }
                if (ctrl && !shift && !alt && key === 'g') {
                    event.preventDefault();
                    focusCodeInput();
                    return;
                }
                if (ctrl && !shift && !alt && key === 'm') {
                    event.preventDefault();
                    focusPaymentAmount();
                    return;
                }
                if (ctrl && !shift && !alt && key === 'p') {
                    event.preventDefault();
                    focusPaymentMethod();
                    return;
                }
                if (ctrl && shift && !alt && key === 'c') {
                    event.preventDefault();
                    focusCustomerSearch();
                    return;
                }
                if (ctrl && shift && !alt && key === 't') {
                    event.preventDefault();
                    focusDocTypeField();
                    return;
                }
                if (ctrl && shift && !alt && key === 'u') {
                    event.preventDefault();
                    focusBranchField();
                    return;
                }
                if (ctrl && shift && !alt && key === 'r') {
                    event.preventDefault();
                    focusPaymentReference();
                    return;
                }
                if (ctrl && shift && !alt && key === 'm') {
                    event.preventDefault();
                    focusChangeAmount();
                    return;
                }
                if (ctrl && shift && !alt && key === 'v') {
                    event.preventDefault();
                    focusChangeMethod();
                    return;
                }
                if (ctrl && shift && !alt && key === 'n') {
                    event.preventDefault();
                    focusChangeReference();
                    return;
                }
                if (ctrl && !shift && !alt && key === 'i') {
                    event.preventDefault();
                    setMobilePanel('products');
                    openFocusedProductPreview();
                    return;
                }
                if (ctrl && !shift && !alt && key === 'h') {
                    event.preventDefault();
                    if (ui.openHelp instanceof HTMLButtonElement) {
                        ui.openHelp.click();
                    } else {
                        helpModal?.show();
                    }
                    return;
                }
                if (ctrl && !shift && !alt && key === '1') {
                    event.preventDefault();
                    setViewModeByShortcut('grid-lg');
                    return;
                }
                if (ctrl && !shift && !alt && key === '2') {
                    event.preventDefault();
                    setViewModeByShortcut('grid-sm');
                    return;
                }
                if (ctrl && !shift && !alt && key === '3') {
                    event.preventDefault();
                    setViewModeByShortcut('list');
                    return;
                }
                if (alt && !ctrl && !shift && key === 't') {
                    event.preventDefault();
                    if (ui.ratesAlertButton instanceof HTMLButtonElement) {
                        ui.ratesAlertButton.click();
                    }
                    return;
                }
                if (alt && !ctrl && !shift && key === '1') {
                    event.preventDefault();
                    setMobilePanel('products');
                    return;
                }
                if (alt && !ctrl && !shift && key === '2') {
                    event.preventDefault();
                    setMobilePanel('side');
                    return;
                }
                if (alt && !ctrl && !shift && key === '3') {
                    event.preventDefault();
                    setMobilePanel('items');
                    return;
                }
                if (alt && !ctrl && !shift && key === '4') {
                    event.preventDefault();
                    setMobilePanel('totals');
                    return;
                }
                if (alt && !ctrl && !shift && key === '5') {
                    event.preventDefault();
                    openPaymentModal('amount');
                    return;
                }
                if (ctrl && !shift && !alt && key === 'enter') {
                    event.preventDefault();
                    if (isPaymentModalOpen()) {
                        finalizeSale();
                    } else {
                        openPaymentModal('amount');
                    }
                }
            });

            window.addEventListener('popstate', () => {
                if (state.exitBypassNavigationGuard) return;
                if (!state.backGuardArmed) return;
                rearmBackNavigationGuard();
                void runBackNavigationExitFlow();
            });

            window.addEventListener('beforeunload', () => {
                clearAuthRecoveryTimer();
                stopRateAlertPolling();
                flushPosStateOnExit();
            });
            window.addEventListener('pagehide', () => {
                clearAuthRecoveryTimer();
                stopRateAlertPolling();
                flushPosStateOnExit();
            });
            window.addEventListener('pageshow', () => {
                state.exitSyncSent = false;
                state.exitBypassNavigationGuard = false;
            });

            armBackNavigationGuard();
        };

        const loadOptions = async () => {
            const response = await fetch(urls.options, {
                headers: buildJsonHeaders(false, false),
            });
            const payload = await response.json().catch(() => ({}));
            if (response.status === 401) {
                handleUnauthorizedSession(payload?.message || 'Sesion expirada al cargar el panel POS.');
                throw new Error(payload?.message || 'Sesion expirada.');
            }
            if (!response.ok) throw new Error(payload?.message || 'No se pudieron cargar opciones del POS.');

            state.options = {
                tipos_documento: Array.isArray(payload?.tipos_documento) ? payload.tipos_documento : [],
                clientes: Array.isArray(payload?.clientes) ? payload.clientes : [],
                sucursales: Array.isArray(payload?.sucursales) ? payload.sucursales : [],
                impuestos: Array.isArray(payload?.impuestos) ? payload.impuestos : [],
                productos: Array.isArray(payload?.productos) ? payload.productos : [],
                metodos_pago: Array.isArray(payload?.metodos_pago) ? payload.metodos_pago : [],
                categorias_producto: Array.isArray(payload?.categorias_producto) ? payload.categorias_producto : [],
                equipos_pos: Array.isArray(payload?.equipos_pos) ? payload.equipos_pos : [],
                unidades_producto: Array.isArray(payload?.unidades_producto) ? payload.unidades_producto : [],
                tasas: Array.isArray(payload?.tasas) ? payload.tasas : [],
                monedas: Array.isArray(payload?.monedas) ? payload.monedas : [],
                tasas_alertas: payload?.tasas_alertas && typeof payload.tasas_alertas === 'object'
                    ? payload.tasas_alertas
                    : { total: 0, vencidas: 0, as_of: null },
                default_sucursal_id: payload?.default_sucursal_id ?? null,
                draft_locks_enabled: Boolean(payload?.draft_locks_enabled),
                equipo: payload?.equipo && typeof payload.equipo === 'object' ? payload.equipo : null,
                secure_exit: payload?.secure_exit && typeof payload.secure_exit === 'object'
                    ? payload.secure_exit
                    : {
                        combo: 'Ctrl + Shift + X',
                        admin_direct: false,
                        requires_admin_password: true,
                    },
                credit_accounts_enabled: Boolean(payload?.credit_accounts_enabled),
            };
            state.options.reservas_enabled = Boolean(payload?.reservas_enabled);
            const serverToken = String(payload?.reserva_scope_token || '').trim();
            if (!setReservationToken(serverToken)) {
                ensureReservationToken();
            }
            state.cash = payload?.caja && typeof payload.caja === 'object' ? payload.caja : null;

            hydrateMaps();
            renderDocTypes();
            renderCustomers();
            renderBranches();
            renderCurrencies();
            renderRateOptions(null);
            renderCategories();
            renderPaymentMethods();
            renderRatesLed();
            applyRateAlertsFromOptions();
            refreshRateAlertsFromServer();
            startRateAlertPolling();
            syncCashPill();
            syncBranchFromCashState();
            syncDraftPill();
            syncDevicePill();
            renderLinkScannerTarget();
            saveRemoteEquipoId();
            setLinkScannerButtonState(false);
            renderProducts();
            renderCart();
            renderPayments();
            recalcTotals();
            if (!state.options.reservas_enabled) {
                notify('warning', 'Las reservas en vivo estan deshabilitadas. Ejecuta migraciones para activar el descuento tentativo.');
            }
            if (!state.options.draft_locks_enabled) {
                notify('warning', 'El bloqueo de borradores por dispositivo esta deshabilitado. Ejecuta migraciones para activarlo.');
            }
            if (!state.options.equipo || Number(state.options.equipo.id || 0) <= 0) {
                notify('warning', 'No se pudo resolver el equipo POS de este dispositivo.');
            }
        };

        const init = async () => {
            initDetector();
            setMobileKeyboardMode(readMobileKeyboardMode(), false);
            bindEvents();
            setMobilePanel('products');
            ensureDeviceToken();
            ensureReservationToken();
            setLoading(true);
            try {
                await loadOptions();
                startRemoteLinkStatusMonitor();
                const restored = restoreTicketBackup();
                if (restored) {
                    syncDraftPill();
                }
                await syncReservationsNow();
                const hasRecoveredContext = restored
                    || state.cart.size > 0
                    || (state.activeDraftId && Number(state.activeDraftId) > 0);
                if (!hasRecoveredContext) {
                    rotateReservationToken();
                }
                await refreshLiveStockSnapshot();
                startStockPolling();
                await refreshCashStatus();
                updateCalculator();
                if (ui.codeInput instanceof HTMLInputElement) ui.codeInput.focus();
            } catch (error) {
                notify('error', error instanceof Error ? error.message : 'No se pudo iniciar el panel POS.');
                if (ui.productsWrap instanceof HTMLElement) ui.productsWrap.innerHTML = '<div class=\"ventas-pos-empty text-danger\">Error cargando POS.</div>';
            } finally {
                setLoading(false);
            }
        };

        init();
    }
}
