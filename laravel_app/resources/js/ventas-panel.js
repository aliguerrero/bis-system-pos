import QRCode from 'qrcode';
import { launchBrowserPrintFrame } from './browser-print-dispatch';
import { toJpeg } from 'html-to-image';
import { playScannerSound } from './scanner-sound';


const initVentasPanelModule = (scope = document) => {
    const root = scope.querySelector('#ventas-pos-app');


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
            monitorFrame: String(root.dataset.monitorFrameUrl || ''),
            finalize: String(root.dataset.finalizeUrl || ''),
            printTemplate: String(root.dataset.printUrlTemplate || ''),
            customerStore: String(root.dataset.customerStoreUrl || ''),
            customerUpdateTemplate: String(root.dataset.customerUpdateUrlTemplate || ''),
            quickProduct: String(root.dataset.quickProductUrl || ''),
            quickStock: String(root.dataset.quickStockUrl || ''),
            cashStatus: String(root.dataset.cashStatusUrl || ''),
            cashOpen: String(root.dataset.cashOpenUrl || ''),
            cashClose: String(root.dataset.cashCloseUrl || ''),
            remoteIndex: String(root.dataset.remoteIndexUrl || ''),
            remoteEquipos: String(root.dataset.remoteEquiposUrl || ''),
            remoteStatus: String(root.dataset.remoteStatusUrl || ''),
            remoteCreateSession: String(root.dataset.remoteCreateSessionUrl || ''),
            remoteCloseSession: String(root.dataset.remoteCloseSessionUrl || ''),
            adminRequestStore: String(root.dataset.adminRequestStoreUrl || ''),
            adminRequestShowTemplate: String(root.dataset.adminRequestShowTemplate || ''),
            adminRequestCancelTemplate: String(root.dataset.adminRequestCancelTemplate || ''),
            adminRequestDashboardList: String(root.dataset.adminRequestDashboardUrl || ''),
            adminRequestApproveTemplate: String(root.dataset.adminRequestApproveTemplate || ''),
            adminRequestRejectTemplate: String(root.dataset.adminRequestRejectTemplate || ''),
            adminRequestHistoryUrl: String(root.dataset.adminRequestHistoryUrl || ''),
            secureExit: String(root.dataset.secureExitUrl || ''),
            dashboard: String(root.dataset.dashboardUrl || ''),
            login: String(root.dataset.loginUrl || ''),
            ratesQuick: String(document.body?.dataset?.ratesQuickUrl || ''),
        };
        Object.keys(urls).forEach((key) => {
            urls[key] = normalizeAppUrl(urls[key]);
        });
        const isAdminPos = String(root.dataset.isAdminPos || '0') === '1';
        const isPrivilegedPos = String(root.dataset.isPrivilegedPos || '0') === '1';
        const canUseQuickRates = String(root.dataset.canUseQuickRates || '0') === '1';

        const ui = {
            layout: root.querySelector('.js-pos-layout'),
            toolbar: root.querySelector('.js-pos-toolbar'),
            mobilePanels: root.querySelectorAll('.js-pos-mobile-panel'),
            mobileItemsButton: root.querySelector('.js-pos-mobile-panel[data-panel="items"]'),
            mobileItemsBadge: root.querySelector('.js-pos-mobile-items-badge'),
            mobileInputMode: root.querySelector('.js-pos-mobile-input-mode'),
            mobileKeyboardModeButtons: root.querySelectorAll('.js-pos-mobile-kb-mode-btn'),
            mobileExitView: root.querySelector('.js-pos-mobile-exit-view'),
            header: root.querySelector('.js-pos-header'),
            headerActions: root.querySelector('.js-pos-header-actions'),
            headerMobileControls: root.querySelector('.js-pos-header-mobile-controls'),
            headerToggle: root.querySelector('.js-pos-header-toggle'),
            headerPin: root.querySelector('.js-pos-header-pin'),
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
            adminRequestsBell: root.querySelector('.js-pos-admin-requests-bell'),
            adminRequestsBadge: root.querySelector('.js-pos-admin-requests-badge'),
            openCash: root.querySelector('.js-pos-open-cash'),
            closeCash: root.querySelector('.js-pos-close-cash'),
            reprintLast: root.querySelector('.js-pos-reprint-last'),
            openSaleMeta: root.querySelector('.js-pos-open-sale-meta'),
            openLinkScanner: root.querySelector('.js-pos-open-link-scanner'),
            openQuickProduct: root.querySelector('.js-pos-open-quick-product'),
            openQuickStock: root.querySelector('.js-pos-open-quick-stock'),
            fullscreen: root.querySelector('.js-pos-toggle-fullscreen'),
            appKeyboardToggle: root.querySelector('.js-pos-toggle-app-keyboard'),
            darkModeToggle: root.querySelector('.js-pos-toggle-dark-mode'),
            openHelp: root.querySelector('.js-pos-open-help'),
            codeInput: root.querySelector('.js-pos-code-input'),
            addCode: root.querySelector('.js-pos-add-code'),
            openScanner: root.querySelector('.js-pos-open-scanner'),
            mobileFiltersToggle: root.querySelector('.js-pos-mobile-filters-toggle'),
            mobileFiltersPanel: root.querySelector('.js-pos-mobile-filters-panel'),
            inputModes: root.querySelectorAll('.js-pos-input-mode'),
            search: root.querySelector('.js-pos-product-search'),
            category: root.querySelector('.js-pos-category-filter'),
            categoryModalTrigger: root.querySelector('.js-pos-category-modal-trigger'),
            viewModes: root.querySelectorAll('.js-pos-view-mode'),
            productsWrap: root.querySelector('.js-pos-products-wrap'),
            customerSelect: root.querySelector('.js-pos-customer-select'),
            customerQuery: root.querySelector('.js-pos-customer-query'),
            customerSuggestions: root.querySelector('.js-pos-customer-suggestions'),
            customerSelected: root.querySelector('.js-pos-customer-selected'),
            customerClear: root.querySelector('.js-pos-customer-clear'),
            openCustomerList: root.querySelector('.js-pos-open-customer-list'),
            openCustomer: root.querySelector('.js-pos-open-customer'),
            docType: document.querySelector('.js-pos-document-type'),
            currency: document.querySelector('.js-pos-currency'),
            rate: document.querySelector('.js-pos-rate'),
            branch: document.querySelector('.js-pos-branch'),
            lines: root.querySelector('.js-pos-lines'),
            linesCount: root.querySelector('.js-pos-lines-count'),
            subtotal: root.querySelector('.js-pos-subtotal'),
            exento: root.querySelector('.js-pos-exento'),
            iva: root.querySelector('.js-pos-iva'),
            igtf: root.querySelector('.js-pos-igtf'),
            totalCurrency: root.querySelector('.js-pos-total-currency'),
            total: root.querySelector('.js-pos-total'),
            totalVes: root.querySelector('.js-pos-total-ves'),
            totalUsd: root.querySelector('.js-pos-total-usd'),
            totalUsdRate: root.querySelector('.js-pos-total-usd-rate'),
            webCartPaymentAlert: root.querySelector('.js-pos-web-cart-payment-alert'),
            webCartPaymentAlertCopy: root.querySelector('.js-pos-web-cart-payment-alert-copy'),
            webCartPaymentAlertBadge: root.querySelector('.js-pos-web-cart-payment-alert-badge'),
            webCartPaymentAlertReference: root.querySelector('.js-pos-web-cart-payment-alert-reference'),
            webCartPaymentAlertTotal: root.querySelector('.js-pos-web-cart-payment-alert-total'),
            webCartPaymentAlertOrder: root.querySelector('.js-pos-web-cart-payment-alert-order'),
            webCartPaymentAlertReportedAt: root.querySelector('.js-pos-web-cart-payment-alert-reported-at'),
            webCartPaymentModalBadge: document.querySelector('.js-pos-web-cart-payment-modal-badge'),
            webCartPaymentModalCopy: document.querySelector('.js-pos-web-cart-payment-modal-copy'),
            webCartPaymentModalReference: document.querySelector('.js-pos-web-cart-payment-modal-reference'),
            webCartPaymentModalTotal: document.querySelector('.js-pos-web-cart-payment-modal-total'),
            webCartPaymentModalOrder: document.querySelector('.js-pos-web-cart-payment-modal-order'),
            webCartPaymentModalMethod: document.querySelector('.js-pos-web-cart-payment-modal-method'),
            webCartPaymentModalBank: document.querySelector('.js-pos-web-cart-payment-modal-bank'),
            webCartPaymentModalAccount: document.querySelector('.js-pos-web-cart-payment-modal-account'),
            webCartPaymentModalReportedAt: document.querySelector('.js-pos-web-cart-payment-modal-reported-at'),
            paymentMethod: document.querySelector('.js-pos-payment-method'),
            paymentAmount: document.querySelector('.js-pos-payment-amount'),
            paymentRef: document.querySelector('.js-pos-payment-ref'),
            paymentAdd: document.querySelector('.js-pos-payment-add'),
            paymentList: document.querySelector('.js-pos-payment-list'),
            paymentBalance: document.querySelector('.js-pos-payment-balance'),
            paymentEquivalent: document.querySelector('.js-pos-payment-equivalence'),
            paymentHeroNote: document.querySelector('.js-pos-payment-hero-note'),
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
            paymentModeButtons: document.querySelectorAll('.js-pos-payment-mode-btn'),
            paymentModeHint: document.querySelector('.js-pos-payment-mode-hint'),
            paymentBoxTitle: document.querySelector('.js-pos-payment-box-title'),
            paymentSectionNote: document.querySelector('.js-pos-payment-section-note'),
            paymentFillPending: document.querySelector('.js-pos-payment-fill-pending'),
            paymentFillPendingLabel: document.querySelector('.js-pos-payment-fill-pending-label'),
            paymentFillPendingHint: document.querySelector('.js-pos-payment-fill-pending-hint'),
            paymentConfirmLabel: document.querySelector('.js-pos-payment-confirm-label'),
            paymentConfirmLed: document.querySelector('.js-pos-payment-confirm-led'),
            creditContext: document.querySelector('.js-pos-credit-context'),
            creditContextTitle: document.querySelector('.js-pos-credit-context-title'),
            creditCustomer: document.querySelector('.js-pos-credit-customer'),
            creditDocument: document.querySelector('.js-pos-credit-document'),
            creditTotalUsd: document.querySelector('.js-pos-credit-total-usd'),
            creditAbonadoUsd: document.querySelector('.js-pos-credit-abonado-usd'),
            creditSaldoUsd: document.querySelector('.js-pos-credit-saldo-usd'),
            creditSaldoVes: document.querySelector('.js-pos-credit-saldo-ves'),
            creditPaymentsOpen: document.querySelector('.js-pos-credit-payments-open'),
            creditWhatsappOpen: document.querySelector('.js-pos-credit-whatsapp-open'),
            creditPaymentsSummary: document.querySelector('.js-pos-credit-payments-summary'),
            creditPaymentsList: document.querySelector('.js-pos-credit-payments-list'),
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
            logoutForm: root.querySelector('.js-confirm-logout'),
            virtualKeyboard: root.querySelector('.js-pos-virtual-keyboard'),
            virtualKeyboardHead: root.querySelector('.js-pos-vk-drag-handle'),
            virtualKeyboardBody: root.querySelector('.js-pos-virtual-keyboard-body'),
            virtualKeyboardHide: root.querySelector('.js-pos-vk-hide'),
            virtualKeyboardExpand: root.querySelector('.js-pos-vk-expand'),
            virtualKeyboardSizeDown: root.querySelector('.js-pos-vk-size-down'),
            virtualKeyboardSizeUp: root.querySelector('.js-pos-vk-size-up'),
            virtualKeyboardReset: root.querySelector('.js-pos-vk-reset'),
            virtualKeyboardStatus: root.querySelector('.js-pos-vk-status'),
            processingOverlay: root.querySelector('.js-pos-processing-overlay'),
            processingLabel: root.querySelector('.js-pos-processing-label'),
        };

        const createPosModal = (modalEl, options = {}) => (
            modalEl instanceof HTMLElement
                ? new bootstrap.Modal(modalEl, { backdrop: false, focus: false, ...options })
                : null
        );

        const keyboardModeModalEl = document.getElementById('posKeyboardModeModal');
        const keyboardModeModal = createPosModal(keyboardModeModalEl);
        const keyboardModeNote = keyboardModeModalEl?.querySelector('.js-pos-kb-mode-note');
        const categoryFilterModalEl = document.getElementById('posCategoryFilterModal');
        const categoryFilterModal = createPosModal(categoryFilterModalEl);
        const categoryFilterModalList = categoryFilterModalEl?.querySelector('.js-pos-category-modal-list');
        const paymentModalEl = document.getElementById('posPaymentModal');
        const paymentModal = createPosModal(paymentModalEl);
        const creditPaymentsModalEl = document.getElementById('posCreditPaymentsModal');
        const creditPaymentsModal = createPosModal(creditPaymentsModalEl);
        const paymentCreditAuthModalEl = document.getElementById('posPaymentCreditAuthModal');
        const paymentCreditAuthModal = createPosModal(paymentCreditAuthModalEl);
        const paymentCreditAuthUi = {
            continue: paymentCreditAuthModalEl?.querySelector('.js-pos-payment-credit-continue'),
        };
        const creditLoadAuthModalEl = document.getElementById('posCreditLoadAuthModal');
        const creditLoadAuthModal = createPosModal(creditLoadAuthModalEl);
        const creditLoadAuthUi = {
            continue: creditLoadAuthModalEl?.querySelector('.js-pos-credit-load-continue'),
        };
        const customerModalEl = document.getElementById('posCustomerModal');
        const customerModal = createPosModal(customerModalEl);
        const customerListModalEl = document.getElementById('posCustomerListModal');
        const customerListModal = createPosModal(customerListModalEl);
        const customerForm = {
            form: customerModalEl?.querySelector('.js-pos-customer-form'),
            title: customerModalEl?.querySelector('.js-pos-customer-modal-title'),
            documentType: customerModalEl?.querySelector('.js-pos-customer-document-type'),
            rif: customerModalEl?.querySelector('.js-pos-customer-rif'),
            name: customerModalEl?.querySelector('.js-pos-customer-name'),
            email: customerModalEl?.querySelector('.js-pos-customer-email'),
            phoneCountry: customerModalEl?.querySelector('.js-pos-customer-phone-country'),
            phone: customerModalEl?.querySelector('.js-pos-customer-phone'),
            address: customerModalEl?.querySelector('.js-pos-customer-address'),
            submit: customerModalEl?.querySelector('.js-pos-customer-submit'),
            submitIcon: customerModalEl?.querySelector('.js-pos-customer-submit-icon'),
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
        const customerEditAccessModalEl = document.getElementById('posCustomerEditAuthModal');
        const customerEditAccessModal = createPosModal(customerEditAccessModalEl);
        const customerEditAccessUi = {
            target: customerEditAccessModalEl?.querySelector('.js-pos-customer-edit-target'),
            password: customerEditAccessModalEl?.querySelector('.js-pos-customer-edit-password'),
            request: customerEditAccessModalEl?.querySelector('.js-pos-customer-edit-request'),
            status: customerEditAccessModalEl?.querySelector('.js-pos-customer-edit-status'),
            continue: customerEditAccessModalEl?.querySelector('.js-pos-customer-edit-continue'),
        };
        const quickStockProductPickerModalEl = document.getElementById('posQuickStockProductPickerModal');
        const quickStockProductPickerModal = createPosModal(quickStockProductPickerModalEl);
        const quickStockProductPickerUi = {
            search: quickStockProductPickerModalEl?.querySelector('.js-pos-quick-stock-picker-search'),
            list: quickStockProductPickerModalEl?.querySelector('.js-pos-quick-stock-picker-list'),
        };

        const cashOpenModalEl = document.getElementById('posCashOpenModal');
        const cashOpenModal = createPosModal(cashOpenModalEl);
        const cashOpenAuthModalEl = document.getElementById('posCashOpenAuthModal');
        const cashOpenAuthModal = createPosModal(cashOpenAuthModalEl);
        const cashOpenAuthUi = {
            continue: cashOpenAuthModalEl?.querySelector('.js-pos-cash-open-continue'),
        };
        const saleMetaAuthModalEl = document.getElementById('posSaleMetaAuthModal');
        const saleMetaAuthModal = createPosModal(saleMetaAuthModalEl);
        const saleMetaAuthUi = {
            password: saleMetaAuthModalEl?.querySelector('.js-pos-sale-meta-password'),
            request: saleMetaAuthModalEl?.querySelector('.js-pos-sale-meta-request'),
            status: saleMetaAuthModalEl?.querySelector('.js-pos-sale-meta-status'),
            continue: saleMetaAuthModalEl?.querySelector('.js-pos-sale-meta-continue'),
        };
        const saleMetaModalEl = document.getElementById('posSaleMetaModal');
        const saleMetaModal = createPosModal(saleMetaModalEl);
        const cashOpenForm = {
            form: cashOpenModalEl?.querySelector('.js-pos-cash-open-form'),
            rows: cashOpenModalEl?.querySelector('.js-pos-cash-open-rows'),
            note: cashOpenModalEl?.querySelector('.js-pos-cash-open-note'),
            authNote: cashOpenModalEl?.querySelector('.js-pos-cash-open-auth-note'),
        };
        const cashCloseModalEl = document.getElementById('posCashCloseModal');
        const cashCloseModal = createPosModal(cashCloseModalEl);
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
        const cashCloseSaleViewModal = createPosModal(cashCloseSaleViewModalEl);
        const cashCloseSaleViewUi = {
            title: cashCloseSaleViewModalEl?.querySelector('.js-pos-cash-sale-view-title'),
            condition: cashCloseSaleViewModalEl?.querySelector('.js-pos-cash-sale-view-condition'),
            customer: cashCloseSaleViewModalEl?.querySelector('.js-pos-cash-sale-view-customer'),
            date: cashCloseSaleViewModalEl?.querySelector('.js-pos-cash-sale-view-date'),
            total: cashCloseSaleViewModalEl?.querySelector('.js-pos-cash-sale-view-total'),
            items: cashCloseSaleViewModalEl?.querySelector('.js-pos-cash-sale-view-items'),
            helper: cashCloseSaleViewModalEl?.querySelector('.js-pos-cash-sale-view-helper'),
        };

        const linkScannerAccessModalEl = document.getElementById('posLinkScannerAccessModal');
        const linkScannerAccessModal = createPosModal(linkScannerAccessModalEl);
        const linkScannerAccessUi = {
            group: linkScannerAccessModalEl?.querySelector('.js-pos-admin-approval[data-action-key="remote_scanner_access"]'),
            password: linkScannerAccessModalEl?.querySelector('.js-pos-link-access-password'),
            request: linkScannerAccessModalEl?.querySelector('.js-pos-link-access-request'),
            status: linkScannerAccessModalEl?.querySelector('.js-pos-link-access-status'),
            continue: linkScannerAccessModalEl?.querySelector('.js-pos-link-access-continue'),
        };
        const ratesAutoAccessModalEl = document.getElementById('posRatesAutoAuthModal');
        const ratesAutoAccessModal = createPosModal(ratesAutoAccessModalEl);
        const ratesAutoAccessUi = {
            group: ratesAutoAccessModalEl?.querySelector('.js-pos-admin-approval[data-action-key="rates_auto_update"]'),
            password: ratesAutoAccessModalEl?.querySelector('.js-pos-rates-auto-access-password'),
            request: ratesAutoAccessModalEl?.querySelector('.js-pos-rates-auto-access-request'),
            status: ratesAutoAccessModalEl?.querySelector('.js-pos-rates-auto-access-status'),
            continue: ratesAutoAccessModalEl?.querySelector('.js-pos-rates-auto-access-continue'),
        };

        const linkScannerModalEl = document.getElementById('posLinkScannerModal');
        const linkScannerModal = createPosModal(linkScannerModalEl);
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
        const draftModal = createPosModal(draftModalEl);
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
        const draftDeleteModal = createPosModal(draftDeleteModalEl);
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
        const draftTransferModal = createPosModal(draftTransferModalEl);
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
        const quickProductModalEl = document.getElementById('posQuickProductModal');
        const quickProductModal = createPosModal(quickProductModalEl);
        const quickProductAuthModalEl = document.getElementById('posQuickProductAuthModal');
        const quickProductAuthModal = createPosModal(quickProductAuthModalEl);
        const quickProductAuthUi = {
            continue: quickProductAuthModalEl?.querySelector('.js-pos-quick-product-continue'),
        };
        const quickProductForm = {
            form: quickProductModalEl?.querySelector('.js-pos-quick-product-form'),
            helper: quickProductModalEl?.querySelector('.js-pos-quick-product-helper'),
            authNote: quickProductModalEl?.querySelector('.js-pos-quick-product-auth-note'),
            sku: quickProductModalEl?.querySelector('.js-pos-quick-product-sku'),
            skuScanner: quickProductModalEl?.querySelector('.js-pos-quick-product-sku-scanner'),
            currency: quickProductModalEl?.querySelector('.js-pos-quick-product-currency'),
            name: quickProductModalEl?.querySelector('.js-pos-quick-product-name'),
            price: quickProductModalEl?.querySelector('.js-pos-quick-product-price'),
            unit: quickProductModalEl?.querySelector('.js-pos-quick-product-unit'),
            category: quickProductModalEl?.querySelector('.js-pos-quick-product-category'),
            tax: quickProductModalEl?.querySelector('.js-pos-quick-product-tax'),
            description: quickProductModalEl?.querySelector('.js-pos-quick-product-description'),
            submit: quickProductModalEl?.querySelector('.js-pos-quick-product-submit'),
        };
        const quickStockModalEl = document.getElementById('posQuickStockModal');
        const quickStockModal = createPosModal(quickStockModalEl);
        const quickStockAuthModalEl = document.getElementById('posQuickStockAuthModal');
        const quickStockAuthModal = createPosModal(quickStockAuthModalEl);
        const quickStockAuthUi = {
            continue: quickStockAuthModalEl?.querySelector('.js-pos-quick-stock-continue'),
        };
        const quickStockForm = {
            form: quickStockModalEl?.querySelector('.js-pos-quick-stock-form'),
            helper: quickStockModalEl?.querySelector('.js-pos-quick-stock-helper'),
            authNote: quickStockModalEl?.querySelector('.js-pos-quick-stock-auth-note'),
            product: quickStockModalEl?.querySelector('.js-pos-quick-stock-product'),
            productSearch: quickStockModalEl?.querySelector('.js-pos-quick-stock-product-search'),
            productPicker: quickStockModalEl?.querySelector('.js-pos-open-quick-stock-product-picker'),
            productScanner: quickStockModalEl?.querySelector('.js-pos-quick-stock-product-scanner'),
            warehouse: quickStockModalEl?.querySelector('.js-pos-quick-stock-warehouse'),
            qty: quickStockModalEl?.querySelector('.js-pos-quick-stock-qty'),
            cost: quickStockModalEl?.querySelector('.js-pos-quick-stock-cost'),
            submit: quickStockModalEl?.querySelector('.js-pos-quick-stock-submit'),
        };

        const exitAuthModalEl = document.getElementById('posExitAuthModal');
        const exitAuthModal = createPosModal(exitAuthModalEl);
        const exitAuthForm = {
            form: exitAuthModalEl?.querySelector('.js-pos-exit-auth-form'),
            password: exitAuthModalEl?.querySelector('.js-pos-exit-admin-password'),
            submit: exitAuthModalEl?.querySelector('.js-pos-exit-auth-submit'),
            scan: exitAuthModalEl?.querySelector('.js-pos-exit-auth-scan'),
        };

        const previewModalEl = document.getElementById('posProductPreviewModal');
        const previewModal = createPosModal(previewModalEl);
        const previewUi = {
            title: previewModalEl?.querySelector('.js-pos-preview-title'),
            image: previewModalEl?.querySelector('.js-pos-preview-image'),
            description: previewModalEl?.querySelector('.js-pos-preview-desc'),
        };

        const calculatorModalEl = document.getElementById('posCalculatorModal');
        const calculatorModal = createPosModal(calculatorModalEl);
        const calculatorUi = {
            a: calculatorModalEl?.querySelector('.js-pos-calc-a'),
            b: calculatorModalEl?.querySelector('.js-pos-calc-b'),
            op: calculatorModalEl?.querySelector('.js-pos-calc-op'),
            result: calculatorModalEl?.querySelector('.js-pos-calc-result'),
            clear: calculatorModalEl?.querySelector('.js-pos-calc-clear'),
            eq: calculatorModalEl?.querySelector('.js-pos-calc-eq'),
        };
        const helpModalEl = document.getElementById('posHelpModal');
        const helpModal = createPosModal(helpModalEl);
        const helpUi = {
            tabs: helpModalEl?.querySelector('.js-pos-help-tabs'),
            panels: helpModalEl?.querySelector('.js-pos-help-panels'),
        };
        const quickRatesModalEl = document.getElementById('quickRatesModal');
        const adminRequestsModalEl = window.BISHeaderAdminRequestsActive
            ? null
            : document.getElementById('posAdminRequestsModal');
        const adminRequestsModal = createPosModal(adminRequestsModalEl);
        const adminRequestsUi = {
            refresh: adminRequestsModalEl?.querySelector('.js-pos-admin-requests-refresh'),
            enableBrowser: adminRequestsModalEl?.querySelector('.js-pos-admin-requests-enable-browser'),
            list: adminRequestsModalEl?.querySelector('.js-pos-admin-requests-list'),
            updatedAt: adminRequestsModalEl?.querySelector('.js-pos-admin-requests-updated-at'),
            history: adminRequestsModalEl?.querySelector('.js-pos-admin-requests-history'),
            password: adminRequestsModalEl?.querySelector('.js-pos-admin-requests-password'),
            note: adminRequestsModalEl?.querySelector('.js-pos-admin-requests-note'),
        };

        const scannerModalEl = document.getElementById('posScannerModal');
        const scannerModal = createPosModal(scannerModalEl);
        const scanner = {
            title: scannerModalEl?.querySelector('#posScannerModalLabel'),
            video: scannerModalEl?.querySelector('.js-pos-scanner-video'),
            wrap: scannerModalEl?.querySelector('.product-scanner-video-wrap'),
            cameraSwitch: scannerModalEl?.querySelector('.js-pos-scanner-camera-switch'),
            start: scannerModalEl?.querySelector('.js-pos-scanner-start'),
            stop: scannerModalEl?.querySelector('.js-pos-scanner-stop'),
            file: scannerModalEl?.querySelector('.js-pos-scanner-file'),
            status: scannerModalEl?.querySelector('.js-pos-scanner-status'),
            statusMobile: scannerModalEl?.querySelector('.js-pos-scanner-status-mobile'),
            cartPanel: scannerModalEl?.querySelector('.js-pos-scanner-cart'),
            cartList: scannerModalEl?.querySelector('.js-pos-scanner-cart-list'),
            cartCount: scannerModalEl?.querySelector('.js-pos-scanner-cart-count'),
            cameraDevices: [],
            activeDeviceId: '',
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
            mobileFiltersOpen: true,
            mobileHeaderOpen: false,
            mobileHeaderPinned: false,
            darkMode: false,
            mobileKeyboard: {
                mode: 'app',
                visible: false,
                layout: 'text',
                shift: false,
                capsLock: false,
                shiftTapAt: 0,
                symbols: false,
                activeField: null,
                pointerActivated: 0,
                frame: {
                    bucket: 'phone',
                    x: null,
                    y: null,
                    scale: 1,
                    expanded: false,
                },
            },
            search: '',
            category: '',
            customerSearch: '',
            customerId: null,
            customerEditingId: 0,
            pendingCustomerEditId: 0,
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
            activeWebCart: null,
            activeCreditId: null,
            activeCredit: null,
            loadingWebCartId: null,
            loadingCreditId: null,
            pendingCreditLoad: {
                creditId: 0,
                branchId: 0,
                returnToDrafts: false,
            },
            syncingWebCart: false,
            webCartSyncPending: false,
            webCartSyncTimer: null,
            cash: null,
            cashOpenSubmitting: false,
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
                almacenes: [],
                equipos_pos: [],
                unidades_producto: [],
                tasas: [],
                monedas: [],
                default_sucursal_id: null,
                default_almacen_id: null,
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
                base_imponible: 0,
                exento: 0,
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
            adminRequestNotifications: {
                pollTimer: null,
                pending: [],
                pendingIdSet: new Set(),
                processingIdSet: new Set(),
                canApprove: false,
                hasFetchedOnce: false,
                lastFetchedAt: '',
                browserPermission: 'default',
                fetchInFlight: false,
                lastSoundAt: 0,
            },
            isAdminPos,
            isPrivilegedPos,
            canUseQuickRates,
            pendingWebCartDeleteId: null,
            pendingWebCartDeleteBranchId: null,
            confirmDialogOpen: false,
        };

        const posShortcutSections = [
            {
                id: 'general',
                label: 'General',
                icon: 'bi bi-lightning-charge',
                entries: [
                    {
                        id: 'help',
                        label: 'Abrir ayuda de atajos',
                        description: 'Muestra la lista completa de combinaciones del POS.',
                        combos: ['F1', 'Ctrl + H'],
                        selectors: ['.js-pos-open-help'],
                        titleLabel: 'Atajos teclado',
                    },
                    {
                        id: 'link_scanner',
                        label: 'Enlazar escaner remoto',
                        description: 'Abre el modal para emparejar un lector remoto con este equipo.',
                        combos: ['Ctrl + Shift + L'],
                        selectors: ['.js-pos-open-link-scanner'],
                        manualTitle: true,
                    },
                    {
                        id: 'quick_product',
                        label: 'Producto rapido',
                        description: 'Abre el alta rapida de producto para venderlo de inmediato.',
                        combos: ['Ctrl + Shift + O'],
                        selectors: ['.js-pos-open-quick-product'],
                    },
                    {
                        id: 'quick_stock',
                        label: 'Stock rapido',
                        description: 'Abre la carga rapida de stock con validacion administrativa.',
                        combos: ['Ctrl + Shift + S'],
                        selectors: ['.js-pos-open-quick-stock'],
                    },
                    {
                        id: 'rates_alerts',
                        label: 'Alertas de tasas',
                        description: 'Abre la vista de tasas y marca las variaciones revisadas.',
                        combos: ['Alt + T'],
                        selectors: ['.js-pos-rates-alert'],
                    },
                    {
                        id: 'reprint_last',
                        label: 'Reimprimir ultima venta',
                        description: 'Vuelve a imprimir la ultima venta emitida en este equipo.',
                        combos: ['Ctrl + Shift + P'],
                        selectors: ['.js-pos-reprint-last'],
                        manualTitle: true,
                    },
                    {
                        id: 'calculator',
                        label: 'Calculadora rapida',
                        description: 'Abre la calculadora flotante del POS.',
                        combos: ['F7'],
                        selectors: ['.js-pos-open-calculator'],
                    },
                    {
                        id: 'dark_mode',
                        label: 'Alternar modo oscuro',
                        description: 'Cambia entre modo claro y oscuro.',
                        combos: ['Ctrl + Alt + D'],
                        selectors: ['.js-pos-toggle-dark-mode'],
                        manualTitle: true,
                    },
                    {
                        id: 'fullscreen',
                        label: 'Pantalla completa',
                        description: 'Alterna la vista del POS a pantalla completa.',
                        combos: ['F11'],
                        selectors: ['.js-pos-toggle-fullscreen'],
                    },
                    {
                        id: 'keyboard_mode',
                        label: 'Alternar teclado app',
                        description: 'Activa o desactiva el teclado de la app para este dispositivo.',
                        combos: ['Ctrl + Alt + K'],
                        selectors: ['.js-pos-toggle-app-keyboard'],
                    },
                    {
                        id: 'secure_exit',
                        label: 'Salir del panel POS',
                        description: 'Inicia la salida segura del POS con validacion administrativa.',
                        getCombos: () => [String(state.options?.secure_exit?.combo || 'Ctrl + Shift + X')],
                        selectors: ['.js-pos-mobile-exit-view', '.js-pos-mobile-logout'],
                    },
                    {
                        id: 'focus_buttons',
                        label: 'Activar boton enfocado',
                        description: 'Ejecuta la accion del boton o pestaña que tenga el foco.',
                        combos: ['Enter', 'Espacio'],
                    },
                    {
                        id: 'cycle_controls',
                        label: 'Recorrer controles',
                        description: 'Permite navegar por campos, botones y pestañas sin usar mouse.',
                        combos: ['Tab', 'Shift + Tab'],
                    },
                ],
            },
            {
                id: 'cliente',
                label: 'Cliente',
                icon: 'bi bi-person-badge',
                entries: [
                    {
                        id: 'customer_register',
                        label: 'Registrar cliente',
                        description: 'Abre el registro rapido de cliente.',
                        combos: ['F3'],
                        selectors: ['.js-pos-open-customer'],
                    },
                    {
                        id: 'customer_list',
                        label: 'Buscar cliente en lista',
                        description: 'Abre la lista modal de clientes.',
                        combos: ['Shift + F3'],
                        selectors: ['.js-pos-open-customer-list'],
                    },
                    {
                        id: 'customer_search_focus',
                        label: 'Enfocar buscador de cliente',
                        description: 'Mueve el foco al buscador obligatorio de cliente.',
                        combos: ['Ctrl + Shift + C'],
                        selectors: ['.js-pos-customer-query'],
                        titleLabel: 'Buscar cliente',
                    },
                    {
                        id: 'customer_clear',
                        label: 'Limpiar cliente',
                        description: 'Quita el cliente actual y limpia la busqueda.',
                        combos: ['Ctrl + Alt + C'],
                        selectors: ['.js-pos-customer-clear'],
                    },
                    {
                        id: 'document_type_focus',
                        label: 'Enfocar tipo de documento',
                        description: 'Mueve el foco al selector de documento de venta.',
                        combos: ['Ctrl + Shift + T'],
                        selectors: ['.js-pos-document-type'],
                        titleLabel: 'Tipo de documento',
                    },
                    {
                        id: 'branch_focus',
                        label: 'Enfocar sucursal',
                        description: 'Mueve el foco al selector de sucursal.',
                        combos: ['Ctrl + Shift + U'],
                        selectors: ['.js-pos-branch'],
                        titleLabel: 'Sucursal',
                    },
                    {
                        id: 'customer_select_first',
                        label: 'Seleccionar primer cliente encontrado',
                        description: 'Confirma la primera coincidencia en el buscador o en la lista modal.',
                        combos: ['Enter'],
                    },
                    {
                        id: 'customer_submit',
                        label: 'Guardar cliente',
                        description: 'Confirma el formulario rapido de cliente cuando el modal esta abierto.',
                        combos: ['Ctrl + Enter'],
                        selectors: ['.js-pos-customer-submit'],
                    },
                    {
                        id: 'mobile_panel_side',
                        label: 'Ir a panel Cliente',
                        description: 'Cambia a la columna lateral del POS en movil.',
                        combos: ['Alt + 2'],
                        selectors: ['.js-pos-mobile-panel[data-panel="side"]'],
                        titleLabel: 'Panel cliente',
                    },
                ],
            },
            {
                id: 'productos',
                label: 'Productos',
                icon: 'bi bi-bag',
                entries: [
                    {
                        id: 'code_input_focus',
                        label: 'Campo de codigo / SKU',
                        description: 'Mueve el foco al campo de codigo, SKU o barra.',
                        combos: ['F2', 'Ctrl + G'],
                        selectors: ['.js-pos-code-input'],
                        titleLabel: 'Buscar por nombre, SKU, codigo o escanear',
                    },
                    {
                        id: 'add_code',
                        label: 'Agregar por codigo',
                        description: 'Agrega el item escrito en el campo de codigo.',
                        combos: ['Enter'],
                        selectors: ['.js-pos-add-code'],
                        titleLabel: 'Agregar por codigo',
                    },
                    {
                        id: 'product_scanner',
                        label: 'Abrir lector por camara',
                        description: 'Abre el lector de codigo o QR para productos.',
                        combos: ['Shift + F2', 'F6', 'Ctrl + L'],
                        selectors: ['.js-pos-open-scanner'],
                        titleLabel: 'Abrir lector camara',
                    },
                    {
                        id: 'product_search_focus',
                        label: 'Enfocar buscador de productos',
                        description: 'Activa el buscador principal de productos.',
                        combos: ['Ctrl + F'],
                        selectors: ['.js-pos-product-search'],
                        titleLabel: 'Buscar productos',
                    },
                    {
                        id: 'category_filter_focus',
                        label: 'Enfocar categoria',
                        description: 'Activa el selector de categoria del listado.',
                        combos: ['Ctrl + Shift + F'],
                        selectors: ['.js-pos-category-filter'],
                        titleLabel: 'Filtrar categoria',
                    },
                    {
                        id: 'view_grid_lg',
                        label: 'Vista de iconos grandes',
                        description: 'Cambia el listado a tarjetas grandes.',
                        combos: ['Ctrl + 1'],
                        selectors: ['.js-pos-view-mode[data-view="grid-lg"]'],
                        titleLabel: 'Iconos grandes',
                    },
                    {
                        id: 'view_grid_sm',
                        label: 'Vista de iconos pequenos',
                        description: 'Cambia el listado a tarjetas compactas.',
                        combos: ['Ctrl + 2'],
                        selectors: ['.js-pos-view-mode[data-view="grid-sm"]'],
                        titleLabel: 'Iconos pequenos',
                    },
                    {
                        id: 'view_list',
                        label: 'Vista lista',
                        description: 'Cambia el listado a modo lista.',
                        combos: ['Ctrl + 3'],
                        selectors: ['.js-pos-view-mode[data-view="list"]'],
                        titleLabel: 'Lista',
                    },
                    {
                        id: 'preview_product',
                        label: 'Ver imagen del producto enfocado',
                        description: 'Abre la imagen del producto actualmente enfocado.',
                        combos: ['Ctrl + I'],
                    },
                    {
                        id: 'navigate_products',
                        label: 'Navegar y agregar productos',
                        description: 'Mueve el foco por el catalogo y agrega sin usar mouse.',
                        combos: ['Flechas', 'Enter'],
                    },
                    {
                        id: 'mobile_panel_products',
                        label: 'Ir a panel Productos',
                        description: 'Abre la seccion de productos en movil.',
                        combos: ['Alt + 1'],
                        selectors: ['.js-pos-mobile-panel[data-panel="products"]'],
                        titleLabel: 'Panel productos',
                    },
                ],
            },
            {
                id: 'ticket',
                label: 'Ticket',
                icon: 'bi bi-receipt',
                entries: [
                    {
                        id: 'clear_ticket',
                        label: 'Limpiar ticket',
                        description: 'Vacia el ticket actual.',
                        combos: ['F9'],
                        selectors: ['.js-pos-clear'],
                    },
                    {
                        id: 'drafts_open',
                        label: 'Abrir borradores, web y creditos',
                        description: 'Abre la bandeja de borradores, carritos web y cuentas a credito.',
                        combos: ['F10', 'Ctrl + D'],
                        selectors: ['.js-pos-open-drafts'],
                        titleLabel: 'Cargar borrador',
                    },
                    {
                        id: 'drafts_refresh',
                        label: 'Actualizar borradores',
                        description: 'Refresca la lista del modal de borradores o creditos.',
                        combos: ['Ctrl + Alt + R'],
                        selectors: ['.js-pos-draft-refresh'],
                    },
                    {
                        id: 'drafts_credits_tab',
                        label: 'Abrir cuentas a credito',
                        description: 'Abre la bandeja de borradores directamente en creditos.',
                        combos: ['Ctrl + Shift + K'],
                    },
                    {
                        id: 'save_draft',
                        label: 'Guardar borrador',
                        description: 'Guarda el ticket actual como borrador.',
                        combos: ['Ctrl + S'],
                        selectors: ['.js-pos-save-draft'],
                    },
                    {
                        id: 'open_payment',
                        label: 'Procesar pago',
                        description: 'Abre el cobro del ticket o confirma el flujo principal.',
                        combos: ['F8', 'Ctrl + Enter'],
                        selectors: ['.js-pos-finalize'],
                    },
                    {
                        id: 'mobile_panel_items',
                        label: 'Ir a panel Items',
                        description: 'Abre la lista de items del ticket en movil.',
                        combos: ['Alt + 3'],
                        selectors: ['.js-pos-mobile-panel[data-panel="items"]'],
                        titleLabel: 'Panel items',
                    },
                    {
                        id: 'mobile_panel_totals',
                        label: 'Ir a panel Totales',
                        description: 'Abre el resumen total del ticket en movil.',
                        combos: ['Alt + 4'],
                        selectors: ['.js-pos-mobile-panel[data-panel="totals"]'],
                        titleLabel: 'Panel totales',
                    },
                ],
            },
            {
                id: 'cobro',
                label: 'Cobro',
                icon: 'bi bi-credit-card-2-front',
                entries: [
                    {
                        id: 'payment_modal_quick',
                        label: 'Abrir ventana de cobro',
                        description: 'Abre rapidamente el modal de cobro.',
                        combos: ['Alt + 5', 'F8'],
                    },
                    {
                        id: 'payment_add',
                        label: 'Agregar pago',
                        description: 'Registra el pago actual o abre el formulario de cobro.',
                        combos: ['F4'],
                        selectors: ['.js-pos-payment-add'],
                        manualTitle: true,
                    },
                    {
                        id: 'payment_fill_pending',
                        label: 'Cargar monto completo',
                        description: 'Carga el pendiente exacto usando la forma de pago seleccionada.',
                        combos: ['Ctrl + Shift + A'],
                        selectors: ['.js-pos-payment-fill-pending'],
                        manualTitle: true,
                    },
                    {
                        id: 'payment_method_focus',
                        label: 'Enfocar forma de pago',
                        description: 'Mueve el foco al selector de metodo de pago.',
                        combos: ['Ctrl + P'],
                        selectors: ['.js-pos-payment-method'],
                        titleLabel: 'Forma de pago',
                    },
                    {
                        id: 'payment_amount_focus',
                        label: 'Enfocar monto recibido',
                        description: 'Mueve el foco al monto recibido.',
                        combos: ['Ctrl + M'],
                        selectors: ['.js-pos-payment-amount'],
                        titleLabel: 'Monto recibido',
                    },
                    {
                        id: 'payment_reference_focus',
                        label: 'Enfocar referencia de pago',
                        description: 'Mueve el foco a la referencia del pago.',
                        combos: ['Ctrl + Shift + R'],
                        selectors: ['.js-pos-payment-ref'],
                        titleLabel: 'Referencia',
                    },
                    {
                        id: 'change_add',
                        label: 'Asignar cambio',
                        description: 'Registra el cambio actual o abre el bloque de cambio.',
                        combos: ['Shift + F4'],
                        selectors: ['.js-pos-change-add'],
                        manualTitle: true,
                    },
                    {
                        id: 'change_method_focus',
                        label: 'Enfocar forma de cambio',
                        description: 'Mueve el foco al metodo de cambio.',
                        combos: ['Ctrl + Shift + V'],
                        selectors: ['.js-pos-change-method'],
                        titleLabel: 'Forma de cambio',
                    },
                    {
                        id: 'change_amount_focus',
                        label: 'Enfocar monto a devolver',
                        description: 'Mueve el foco al monto de cambio.',
                        combos: ['Ctrl + Shift + M'],
                        selectors: ['.js-pos-change-amount'],
                        titleLabel: 'Monto a devolver',
                    },
                    {
                        id: 'change_reference_focus',
                        label: 'Enfocar referencia de cambio',
                        description: 'Mueve el foco a la referencia del cambio.',
                        combos: ['Ctrl + Shift + N'],
                        selectors: ['.js-pos-change-ref'],
                        titleLabel: 'Referencia de cambio',
                    },
                    {
                        id: 'payment_confirm',
                        label: 'Cobrar y emitir',
                        description: 'Confirma el cobro o registra el abono cuando todo esta listo.',
                        combos: ['F8', 'Ctrl + Enter'],
                        selectors: ['.js-pos-payment-confirm'],
                        manualTitle: true,
                    },
                    {
                        id: 'payment_edit',
                        label: 'Seguir editando',
                        description: 'Cierra el modal de cobro para volver al ticket.',
                        combos: ['Esc'],
                        selectors: ['.ventas-pos-payment-edit'],
                    },
                    {
                        id: 'payment_enter',
                        label: 'Confirmar movimiento actual',
                        description: 'Agrega el pago o el cambio desde los campos del formulario.',
                        combos: ['Enter'],
                    },
                ],
            },
            {
                id: 'caja',
                label: 'Caja',
                icon: 'bi bi-safe2',
                entries: [
                    {
                        id: 'cash_open_modal',
                        label: 'Abrir caja',
                        description: 'Abre el modal de apertura de caja.',
                        combos: ['Ctrl + B'],
                        selectors: ['.js-pos-open-cash'],
                    },
                    {
                        id: 'cash_open_submit',
                        label: 'Confirmar apertura de caja',
                        description: 'Confirma la apertura desde el modal.',
                        combos: ['Ctrl + Enter'],
                        selectors: ['.js-pos-cash-open-submit'],
                        titleLabel: 'Abrir caja',
                    },
                    {
                        id: 'cash_close_modal',
                        label: 'Cerrar caja',
                        description: 'Abre el modal de cierre y arqueo.',
                        combos: ['Ctrl + Shift + B'],
                        selectors: ['.js-pos-close-cash'],
                    },
                    {
                        id: 'cash_close_refresh',
                        label: 'Actualizar cierre',
                        description: 'Refresca el resumen del cierre cuando el modal esta abierto.',
                        combos: ['Ctrl + Alt + R'],
                        selectors: ['.js-pos-cash-close-refresh'],
                    },
                    {
                        id: 'cash_close_summary_tab',
                        label: 'Ir a pestaña Resumen',
                        description: 'Muestra la vista general del cierre.',
                        combos: ['Ctrl + Alt + 1'],
                        selectors: ['[data-pos-cash-close-tab="summary"]'],
                        titleLabel: 'Resumen',
                    },
                    {
                        id: 'cash_close_settlement_tab',
                        label: 'Ir a pestaña Arqueo y cierre',
                        description: 'Muestra la pestaña principal del arqueo.',
                        combos: ['Ctrl + Alt + 2'],
                        selectors: ['[data-pos-cash-close-tab="close"]'],
                        titleLabel: 'Arqueo y cierre',
                    },
                    {
                        id: 'cash_close_sales_tab',
                        label: 'Ir a pestaña Facturas',
                        description: 'Muestra las facturas emitidas en la sesion.',
                        combos: ['Ctrl + Alt + 3'],
                        selectors: ['[data-pos-cash-close-tab="sales"]'],
                        titleLabel: 'Facturas',
                    },
                    {
                        id: 'cash_close_submit',
                        label: 'Confirmar cierre',
                        description: 'Confirma el cierre desde el modal.',
                        combos: ['Ctrl + Enter'],
                        selectors: ['.js-pos-cash-close-submit'],
                    },
                ],
            },
            {
                id: 'modales',
                label: 'Modales',
                icon: 'bi bi-window-stack',
                entries: [
                    {
                        id: 'link_generate',
                        label: 'Generar enlace remoto',
                        description: 'Ejecuta la accion principal del modal de lector remoto.',
                        combos: ['Ctrl + Enter'],
                        selectors: ['.js-pos-link-generate'],
                    },
                    {
                        id: 'quick_product_submit',
                        label: 'Crear producto rapido',
                        description: 'Confirma el formulario del modal Producto rapido.',
                        combos: ['Ctrl + Enter'],
                        selectors: ['.js-pos-quick-product-submit'],
                    },
                    {
                        id: 'quick_stock_submit',
                        label: 'Guardar stock rapido',
                        description: 'Confirma el formulario del modal Stock rapido.',
                        combos: ['Ctrl + Enter'],
                        selectors: ['.js-pos-quick-stock-submit'],
                    },
                    {
                        id: 'admin_submit',
                        label: 'Confirmar accion administrativa',
                        description: 'Confirma modales de autorizacion o transferencia.',
                        combos: ['Ctrl + Enter'],
                        selectors: [
                            '.js-pos-exit-auth-submit',
                            '.js-pos-draft-delete-submit',
                            '.js-pos-draft-transfer-submit',
                        ],
                    },
                    {
                        id: 'modal_close',
                        label: 'Cerrar modal activo',
                        description: 'Cierra el modal visible y vuelve al contexto anterior.',
                        combos: ['Esc'],
                    },
                ],
            },
        ];
        const shortcutEntryById = new Map();
        const cartLineUsdPreviewTimers = new Map();
        const cartLineUsdPreviewDurationMs = 2400;
        let shortcutTitleRefreshTimer = null;
        let shortcutTitleObserver = null;

        const alerts = () => window.BISAlerts || null;
        posShortcutSections.forEach((section) => {
            section.entries.forEach((entry) => {
                shortcutEntryById.set(entry.id, {
                    ...entry,
                    sectionId: section.id,
                    sectionLabel: section.label,
                    sectionIcon: section.icon,
                });
            });
        });
        const escapeHtml = (value) => String(value || '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#39;');
        const normalizeShortcutCombos = (combos) => {
            if (typeof combos === 'string') {
                const single = combos.trim();
                return single !== '' ? [single] : [];
            }
            if (!Array.isArray(combos)) return [];
            return combos
                .map((combo) => String(combo || '').trim())
                .filter((combo) => combo !== '');
        };
        const resolveShortcutCombos = (shortcutId) => {
            const entry = shortcutEntryById.get(shortcutId);
            if (!entry) return [];
            if (typeof entry.getCombos === 'function') {
                return normalizeShortcutCombos(entry.getCombos());
            }
            return normalizeShortcutCombos(entry.combos);
        };
        const getShortcutComboLabel = (shortcutId) => resolveShortcutCombos(shortcutId).join(' / ');
        const formatShortcutTitle = (label, shortcutId = '', fallbackCombos = []) => {
            const safeLabel = String(label || '').trim();
            if (safeLabel === '') return '';
            const combos = shortcutId
                ? resolveShortcutCombos(shortcutId)
                : normalizeShortcutCombos(fallbackCombos);
            return combos.length ? `${safeLabel} (${combos.join(' / ')})` : safeLabel;
        };
        const setShortcutTitle = (node, label, shortcutId = '', options = {}) => {
            if (!(node instanceof HTMLElement)) return;
            const title = formatShortcutTitle(label, shortcutId, options?.combos || []);
            if (title === '') return;
            node.dataset.posShortcutManaged = '1';
            node.setAttribute('title', title);
            if (options.syncAria) {
                const ariaLabel = String(options.ariaLabel || label || '').trim();
                if (ariaLabel !== '') {
                    node.setAttribute('aria-label', ariaLabel);
                }
            }
        };
        const resolveActionLabel = (node) => {
            if (!(node instanceof HTMLElement)) return '';
            const custom = String(node.dataset.shortcutLabel || '').trim();
            if (custom !== '') return custom;
            const title = String(node.getAttribute('title') || '').trim().replace(/\s*\([^)]*\)\s*$/, '');
            if (title !== '') return title;
            const aria = String(node.getAttribute('aria-label') || '').trim();
            if (aria !== '') return aria;
            return String(node.textContent || '').replace(/\s+/g, ' ').trim();
        };
        const isClosableModalAction = (node) => (
            node instanceof HTMLElement
            && (
                node.classList.contains('btn-close')
                || node.dataset.bsDismiss === 'modal'
                || node.classList.contains('pos-scanner-close-btn')
            )
        );
        const applyRegisteredShortcutTitles = () => {
            posShortcutSections.forEach((section) => {
                section.entries.forEach((entry) => {
                    if (entry.manualTitle || !Array.isArray(entry.selectors) || entry.selectors.length === 0) return;
                    const titleLabel = String(entry.titleLabel || entry.label || '').trim();
                    if (titleLabel === '') return;
                    entry.selectors.forEach((selector) => {
                        document.querySelectorAll(selector).forEach((node) => {
                            if (node instanceof HTMLElement) {
                                setShortcutTitle(node, titleLabel, entry.id);
                            }
                        });
                    });
                });
            });
        };
        const applyFallbackActionTitles = () => {
            document.querySelectorAll('#ventas-pos-app button, #ventas-pos-app [role="button"], .modal[id^="pos"] button, .modal[id^="pos"] [role="button"]').forEach((node) => {
                if (!(node instanceof HTMLElement) || node.dataset.posShortcutManaged === '1') return;
                const label = resolveActionLabel(node);
                if (label === '') return;
                setShortcutTitle(
                    node,
                    label,
                    '',
                    {
                        combos: isClosableModalAction(node)
                            ? ['Esc', 'Enter con foco']
                            : ['Enter con foco', 'Espacio con foco'],
                    }
                );
            });
        };
        const renderShortcutHelpModal = () => {
            if (!(helpUi.tabs instanceof HTMLElement) || !(helpUi.panels instanceof HTMLElement)) return;
            const activeSectionId = String(
                helpUi.tabs.querySelector('.active')?.getAttribute('data-shortcut-section')
                || posShortcutSections[0]?.id
                || 'general'
            );
            helpUi.tabs.innerHTML = posShortcutSections.map((section, index) => {
                const isActive = section.id === activeSectionId || (index === 0 && activeSectionId === '');
                const activeClass = isActive ? ' active' : '';
                const activeState = isActive ? 'true' : 'false';
                return `
                    <button
                        class="nav-link ventas-pos-help-tab${activeClass}"
                        id="posHelpTab-${escapeHtml(section.id)}"
                        data-bs-toggle="pill"
                        data-bs-target="#posHelpPane-${escapeHtml(section.id)}"
                        data-shortcut-section="${escapeHtml(section.id)}"
                        type="button"
                        role="tab"
                        aria-controls="posHelpPane-${escapeHtml(section.id)}"
                        aria-selected="${activeState}"
                    >
                        <i class="${escapeHtml(section.icon)}" aria-hidden="true"></i>
                        <span>${escapeHtml(section.label)}</span>
                    </button>
                `;
            }).join('');
            helpUi.panels.innerHTML = posShortcutSections.map((section, index) => {
                const isActive = section.id === activeSectionId || (index === 0 && activeSectionId === '');
                const activeClass = isActive ? ' show active' : '';
                const items = section.entries.map((entry) => {
                    const combos = resolveShortcutCombos(entry.id);
                    const chips = combos.length
                        ? combos.map((combo) => `<span class="master-code-chip">${escapeHtml(combo)}</span>`).join('')
                        : '<span class="master-code-chip">N/D</span>';
                    return `
                        <article class="ventas-pos-help-card">
                            <div class="ventas-pos-help-card-head">
                                <div class="ventas-pos-help-chip-group">${chips}</div>
                                <strong>${escapeHtml(entry.label)}</strong>
                            </div>
                            <p class="mb-0">${escapeHtml(entry.description)}</p>
                        </article>
                    `;
                }).join('');
                return `
                    <section
                        class="tab-pane fade ventas-pos-help-pane${activeClass}"
                        id="posHelpPane-${escapeHtml(section.id)}"
                        role="tabpanel"
                        aria-labelledby="posHelpTab-${escapeHtml(section.id)}"
                        tabindex="0"
                    >
                        <div class="ventas-pos-help-grid">
                            ${items}
                        </div>
                    </section>
                `;
            }).join('');
        };
        const refreshShortcutMetadata = () => {
            renderShortcutHelpModal();
            applyRegisteredShortcutTitles();
            applyFallbackActionTitles();
        };
        const scheduleShortcutMetadataRefresh = () => {
            if (shortcutTitleRefreshTimer !== null) {
                window.clearTimeout(shortcutTitleRefreshTimer);
            }
            shortcutTitleRefreshTimer = window.setTimeout(() => {
                shortcutTitleRefreshTimer = null;
                refreshShortcutMetadata();
            }, 16);
        };
        const startShortcutTitleObserver = () => {
            if (shortcutTitleObserver || typeof MutationObserver === 'undefined') return;
            shortcutTitleObserver = new MutationObserver(() => {
                scheduleShortcutMetadataRefresh();
            });
            [root, ...document.querySelectorAll('.modal[id^="pos"]:not(#posHelpModal)')].forEach((node) => {
                if (node instanceof HTMLElement) {
                    shortcutTitleObserver.observe(node, {
                        childList: true,
                        subtree: true,
                    });
                }
            });
        };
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
        const normalizeSearchText = (value) => trimText(value)
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '');
        const normalizeSearchCompact = (value) => normalizeSearchText(value).replace(/[^a-z0-9]/g, '');
        const normalizeProductCode = (value) => trimText(value).replace(/\s+/g, '').toUpperCase();
        const defaultPhoneCountryCode = '+58';
        const customerPhoneCountryCodes = ['58', '1', '57', '51', '56', '54', '52', '34', '593', '595', '598', '591', '507', '506', '503', '502', '504', '505', '53', '55'];
        const normalizeDigits = (value) => String(value || '').replace(/\D+/g, '');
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
        const normalizeWhatsappPhone = (rawPhone, fallbackCountryCode = defaultPhoneCountryCode) => {
            const raw = trimText(rawPhone);
            if (raw === '') return '';
            const digits = normalizeDigits(raw);
            if (digits === '') return '';
            if (raw.startsWith('+')) return digits;
            if (digits.startsWith('00') && digits.length > 4) return digits.slice(2);
            if (digits.length <= 10) {
                const fallbackDigits = normalizeDigits(fallbackCountryCode);
                return `${fallbackDigits}${digits.replace(/^0+/, '')}`;
            }
            return digits;
        };
        const buildWhatsappUrl = (rawPhone, message, fallbackCountryCode = defaultPhoneCountryCode) => {
            const phone = normalizeWhatsappPhone(rawPhone, fallbackCountryCode);
            if (phone === '') return '';
            const text = trimText(message);
            const query = text !== '' ? `?text=${encodeURIComponent(text)}` : '';
            return `https://wa.me/${phone}${query}`;
        };
        const normalizeCustomerDocumentType = (value) => {
            const raw = String(value || '').trim().toLowerCase();
            const allowed = ['rif_j', 'rif_g', 'rif_v', 'rif_e', 'rif_p', 'cedula_v', 'cedula_e'];
            return allowed.includes(raw) ? raw : 'cedula_v';
        };
        const formatCustomerDocument = (type, rawDigits) => {
            const docType = normalizeCustomerDocumentType(type);
            const digits = normalizeDigits(rawDigits).slice(0, 10);
            if (digits === '') return '';
            if (docType.startsWith('rif_')) {
                const prefix = docType.slice(-1).toUpperCase();
                if (digits.length === 1) return `${prefix}-${digits}`;
                const body = digits.slice(0, -1);
                const check = digits.slice(-1);
                return `${prefix}-${body}-${check}`;
            }
            const prefix = docType.endsWith('_e') ? 'E' : 'V';
            return `${prefix}-${digits}`;
        };
        const customerDocumentPlaceholderByType = (type) => (
            normalizeCustomerDocumentType(type).startsWith('rif_')
                ? '00000000'
                : '00000000'
        );
        const parseCustomerDocumentForForm = (rawDocument) => {
            const raw = String(rawDocument || '').trim().toUpperCase();
            if (raw === '') {
                return {
                    type: 'cedula_v',
                    digits: '',
                };
            }
            const rifMatch = raw.match(/^([JGEVP])\s*-\s*(\d+)\s*-\s*(\d)$/);
            if (rifMatch) {
                const prefix = String(rifMatch[1] || '').toLowerCase();
                return {
                    type: normalizeCustomerDocumentType(`rif_${prefix}`),
                    digits: normalizeDigits(`${rifMatch[2] || ''}${rifMatch[3] || ''}`).slice(0, 10),
                };
            }
            const cedulaMatch = raw.match(/^([VE])\s*-\s*(\d+)$/);
            if (cedulaMatch) {
                const prefix = String(cedulaMatch[1] || '').toLowerCase();
                return {
                    type: normalizeCustomerDocumentType(`cedula_${prefix}`),
                    digits: normalizeDigits(cedulaMatch[2] || '').slice(0, 9),
                };
            }
            const compactMatch = raw.match(/^([JGEVP])(\d{2,})$/);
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
                digits: normalizeDigits(raw).slice(0, 10),
            };
        };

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
        const buildCustomerUpdateUrl = (customerId) => {
            const id = Number(customerId || 0);
            if (!urls.customerUpdateTemplate || id <= 0) return '';
            return String(urls.customerUpdateTemplate).replace('__id__', String(id));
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
        const normalizeCartLineType = (value) => {
            const raw = String(value || '').trim().toLowerCase();
            if (raw === 'servicio') return 'servicio';
            if (raw === 'cargo') return 'cargo';
            return 'producto';
        };

        const buildCartLineKey = (lineType, itemId) => {
            const safeType = normalizeCartLineType(lineType);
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

        };
        const applyRateAlertsFromOptions = () => {
            const rates = Array.isArray(state.options?.tasas) ? state.options.tasas : [];
            applyRateAlertRows(rates);
        };
        const buildRateRowsSignature = (rows) => JSON.stringify(
            (Array.isArray(rows) ? rows : []).map((row) => ({
                id: Number(row?.id || 0),
                moneda_origen: normalizeCurrency(row?.moneda_origen || 'VES'),
                moneda_destino: normalizeCurrency(row?.moneda_destino || 'VES'),
                valor: formatDecimal(toNumber(row?.valor, 0), 6, false),
                fecha: String(row?.fecha || '').trim(),
                actualizada_en: String(row?.actualizada_en || '').trim(),
            }))
        );
        const syncActiveRates = (rows, options = {}) => {
            const nextRows = Array.isArray(rows) ? rows : [];
            const previousSignature = buildRateRowsSignature(state.options?.tasas);
            const nextSignature = buildRateRowsSignature(nextRows);
            const previousRateId = Number(getCurrentRateId() || 0);
            const nextSelectedRateId = nextRows.some((row) => Number(row?.id || 0) === previousRateId)
                ? previousRateId
                : null;
            state.options.tasas = nextRows;
            hydrateMaps();
            renderRateOptions(nextSelectedRateId);
            renderRatesLed();
            applyRateAlertRows(nextRows);
            if (Boolean(options?.repriceCart) && state.cart.size > 0 && !isCreditAbonoContext()) {
                repriceCart();
            }
            return previousSignature !== nextSignature;
        };
        const refreshRatesFromServer = async (options = {}) => {
            if (!urls.ratesQuick) {
                return {
                    ok: true,
                    changed: false,
                };
            }
            try {
                const response = await fetch(urls.ratesQuick, {
                    headers: buildJsonHeaders(false, false),
                    cache: 'no-store',
                });
                if (!response.ok) {
                    return {
                        ok: false,
                        changed: false,
                    };
                }
                const payload = await response.json().catch(() => ({}));
                if (payload?.ok === false) {
                    return {
                        ok: false,
                        changed: false,
                    };
                }
                const rows = Array.isArray(payload?.rows) ? payload.rows : [];
                const changed = syncActiveRates(rows, {
                    repriceCart: Boolean(options?.repriceCart),
                });
                return {
                    ok: true,
                    changed,
                };
            } catch {
                return {
                    ok: false,
                    changed: false,
                };
            }
        };
        const ensureLiveRates = async (actionLabel, options = {}) => {
            const result = await refreshRatesFromServer(options);
            if (result.ok) {
                return true;
            }
            notify(
                'warning',
                `No se pudieron actualizar las tasas vigentes para ${actionLabel}. Intenta de nuevo.`
            );
            return false;
        };
        const refreshRateAlertsFromServer = async () => {
            if (!urls.ratesQuick) return;
            await refreshRatesFromServer({
                repriceCart: state.cart.size > 0 && state.payments.length === 0 && state.changes.length === 0,
            });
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
        const getAdminRequestDecisionUrl = (requestId, decision = 'approve') => {
            const template = String(decision === 'reject'
                ? urls.adminRequestRejectTemplate
                : urls.adminRequestApproveTemplate || '');
            if (template === '') return '';
            return template.replace('__id__', String(Number(requestId || 0)));
        };
        const hasAdminRequestNotificationAccess = () => (
            ui.adminRequestsBell instanceof HTMLElement
            && adminRequestsModalEl instanceof HTMLElement
            && trimText(urls.adminRequestDashboardList) !== ''
        );
        const isAdminRequestsModalVisible = () => (
            adminRequestsModalEl instanceof HTMLElement
            && adminRequestsModalEl.classList.contains('show')
        );
        const formatAdminRequestTimestamp = (rawValue) => {
            const text = trimText(rawValue);
            if (text === '') return '';
            const parsed = new Date(text.includes('T') ? text : text.replace(' ', 'T'));
            if (!Number.isFinite(parsed.getTime())) return text;
            return parsed.toLocaleString('es-VE', {
                dateStyle: 'short',
                timeStyle: 'short',
            });
        };
        const setAdminRequestsUpdatedAt = (rawValue = '') => {
            if (!(adminRequestsUi.updatedAt instanceof HTMLElement)) return;
            const label = formatAdminRequestTimestamp(rawValue);
            adminRequestsUi.updatedAt.textContent = label !== ''
                ? `Actualizado: ${label}`
                : 'Sin actualizaciones recientes.';
        };
        const syncAdminRequestsHistoryLink = () => {
            if (!(adminRequestsUi.history instanceof HTMLAnchorElement)) return;
            const historyUrl = trimText(urls.adminRequestHistoryUrl || urls.dashboard || '');
            if (historyUrl === '') return;
            adminRequestsUi.history.href = historyUrl;
        };
        const syncAdminRequestBrowserPermission = () => {
            if (!('Notification' in window)) {
                state.adminRequestNotifications.browserPermission = 'unsupported';
                return;
            }
            state.adminRequestNotifications.browserPermission = String(window.Notification.permission || 'default');
        };
        const syncAdminRequestsBrowserButton = () => {
            if (!(adminRequestsUi.enableBrowser instanceof HTMLButtonElement)) return;
            const icon = adminRequestsUi.enableBrowser.querySelector('i');
            const label = adminRequestsUi.enableBrowser.querySelector('span');
            const permission = String(state.adminRequestNotifications.browserPermission || 'default');
            adminRequestsUi.enableBrowser.classList.remove('is-active', 'is-denied');
            adminRequestsUi.enableBrowser.disabled = false;
            if (permission === 'granted') {
                adminRequestsUi.enableBrowser.classList.add('is-active');
                if (icon instanceof HTMLElement) icon.className = 'bi bi-bell-fill';
                if (label instanceof HTMLElement) label.textContent = 'Navegador activo';
                adminRequestsUi.enableBrowser.setAttribute('title', 'Notificaciones del navegador activas');
                return;
            }
            if (permission === 'denied') {
                adminRequestsUi.enableBrowser.classList.add('is-denied');
                if (icon instanceof HTMLElement) icon.className = 'bi bi-bell-slash-fill';
                if (label instanceof HTMLElement) label.textContent = 'Bloqueadas';
                adminRequestsUi.enableBrowser.setAttribute('title', 'El navegador bloqueo las notificaciones');
                return;
            }
            if (permission === 'unsupported') {
                if (icon instanceof HTMLElement) icon.className = 'bi bi-bell-slash';
                if (label instanceof HTMLElement) label.textContent = 'No disponible';
                adminRequestsUi.enableBrowser.disabled = true;
                adminRequestsUi.enableBrowser.setAttribute('title', 'Este navegador no admite notificaciones');
                return;
            }
            if (icon instanceof HTMLElement) icon.className = 'bi bi-bell';
            if (label instanceof HTMLElement) label.textContent = 'Activar navegador';
            adminRequestsUi.enableBrowser.setAttribute('title', 'Activar notificaciones del navegador');
        };
        const syncAdminRequestsBellUi = () => {
            if (!(ui.adminRequestsBell instanceof HTMLElement)) return;
            const totalPending = Array.isArray(state.adminRequestNotifications.pending)
                ? state.adminRequestNotifications.pending.length
                : 0;
            if (ui.adminRequestsBadge instanceof HTMLElement) {
                if (totalPending > 0) {
                    ui.adminRequestsBadge.hidden = false;
                    ui.adminRequestsBadge.textContent = totalPending > 99 ? '99+' : String(totalPending);
                } else {
                    ui.adminRequestsBadge.hidden = true;
                    ui.adminRequestsBadge.textContent = '0';
                }
            }
            ui.adminRequestsBell.classList.toggle('has-alert', totalPending > 0);
            const title = totalPending > 0
                ? `Solicitudes POS pendientes: ${totalPending}`
                : 'Solicitudes de permisos POS';
            ui.adminRequestsBell.setAttribute('title', title);
            ui.adminRequestsBell.setAttribute('aria-label', title);
        };
        const playAdminRequestNotificationSound = () => {
            const now = Date.now();
            if ((now - Number(state.adminRequestNotifications.lastSoundAt || 0)) < 1800) return;
            state.adminRequestNotifications.lastSoundAt = now;
            try {
                playScannerSound('ok');
            } catch {
                // Ignore audio restrictions.
            }
        };
        const notifyBrowserForNewAdminRequests = (rows = []) => {
            if (!Array.isArray(rows) || rows.length === 0) return;
            if (!('Notification' in window)) return;
            if (String(state.adminRequestNotifications.browserPermission || '') !== 'granted') return;
            if (document.visibilityState === 'visible' && isAdminRequestsModalVisible()) return;

            rows.slice(0, 3).forEach((row) => {
                const requestId = Number(row?.id || 0);
                const actionLabel = trimText(row?.action_label || row?.title || 'Solicitud POS');
                const equipo = trimText(row?.equipo_label || row?.sucursal_label || 'Caja POS');
                const subtitle = trimText(row?.summary || '');
                const bodyParts = [`Caja: ${equipo}`];
                if (subtitle !== '') bodyParts.push(subtitle);
                try {
                    const notice = new window.Notification(actionLabel, {
                        body: bodyParts.join(' | '),
                        tag: requestId > 0 ? `bis-pos-admin-request-${requestId}` : undefined,
                        renotify: true,
                    });
                    notice.onclick = () => {
                        window.focus();
                        adminRequestsModal?.show();
                    };
                } catch {
                    // Ignore browser notification failures.
                }
            });
        };
        const renderAdminRequestNotifications = () => {
            if (!(adminRequestsUi.list instanceof HTMLElement)) return;
            const pendingRows = Array.isArray(state.adminRequestNotifications.pending)
                ? state.adminRequestNotifications.pending
                : [];
            const canApprove = Boolean(state.adminRequestNotifications.canApprove);
            const password = trimText(adminRequestsUi.password?.value || '');
            if (!pendingRows.length) {
                adminRequestsUi.list.innerHTML = '<div class="ventas-pos-empty">No hay solicitudes pendientes por ahora.</div>';
                return;
            }

            adminRequestsUi.list.innerHTML = pendingRows.map((row) => {
                const requestId = Number(row?.id || 0);
                const isProcessing = state.adminRequestNotifications.processingIdSet.has(requestId);
                const actionLabel = trimText(row?.action_label || row?.title || 'Solicitud POS');
                const summary = trimText(row?.summary || '');
                const requesterLabel = trimText(row?.requester_label || 'Usuario POS');
                const equipoLabel = trimText(row?.equipo_label || 'Caja no identificada');
                const sucursalLabel = trimText(row?.sucursal_label || '');
                const createdLabel = trimText(row?.created_at_label || row?.created_ago || row?.created_at || '');
                const approveDisabled = isProcessing || !canApprove || password === '';
                const rejectDisabled = isProcessing || !canApprove;

                return `
                    <article class="ventas-pos-admin-request-card ${isProcessing ? 'is-processing' : ''}" data-request-id="${requestId}">
                        <div class="ventas-pos-admin-request-head">
                            <strong>${e(actionLabel)}</strong>
                            <span class="ventas-pos-admin-request-chip">Pendiente</span>
                        </div>
                        ${summary !== '' ? `<p class="ventas-pos-admin-request-summary">${e(summary)}</p>` : ''}
                        <div class="ventas-pos-admin-request-meta">
                            <small><i class="bi bi-shop-window"></i>${e(equipoLabel)}</small>
                            ${sucursalLabel !== '' ? `<small><i class="bi bi-diagram-3"></i>${e(sucursalLabel)}</small>` : ''}
                            <small><i class="bi bi-person"></i>${e(requesterLabel)}</small>
                            ${createdLabel !== '' ? `<small><i class="bi bi-clock-history"></i>${e(createdLabel)}</small>` : ''}
                        </div>
                        <div class="ventas-pos-admin-request-actions">
                            ${canApprove ? `
                                <button
                                    type="button"
                                    class="btn btn-sm ventas-pos-admin-request-action is-approve js-pos-admin-request-decision"
                                    data-decision="approve"
                                    data-request-id="${requestId}"
                                    ${approveDisabled ? 'disabled' : ''}
                                >
                                    <i class="bi bi-check-circle-fill"></i>
                                    <span>Aprobar</span>
                                </button>
                                <button
                                    type="button"
                                    class="btn btn-sm ventas-pos-admin-request-action is-reject js-pos-admin-request-decision"
                                    data-decision="reject"
                                    data-request-id="${requestId}"
                                    ${rejectDisabled ? 'disabled' : ''}
                                >
                                    <i class="bi bi-x-circle-fill"></i>
                                    <span>Rechazar</span>
                                </button>
                            ` : '<small class="text-muted">Tu rol solo permite visualizar.</small>'}
                        </div>
                    </article>
                `;
            }).join('');
        };
        const requestAdminBrowserNotificationPermission = async (withNotice = true) => {
            if (!('Notification' in window)) {
                syncAdminRequestBrowserPermission();
                syncAdminRequestsBrowserButton();
                if (withNotice) notify('warning', 'Este navegador no admite notificaciones de escritorio.');
                return false;
            }

            try {
                const permission = await window.Notification.requestPermission();
                state.adminRequestNotifications.browserPermission = String(permission || 'default');
                syncAdminRequestsBrowserButton();
                if (withNotice) {
                    if (permission === 'granted') {
                        notify('success', 'Notificaciones del navegador activadas.');
                    } else if (permission === 'denied') {
                        notify('warning', 'El navegador bloqueo las notificaciones para este sitio.');
                    } else {
                        notify('info', 'Permiso de notificaciones sin cambios.');
                    }
                }
                return permission === 'granted';
            } catch {
                if (withNotice) notify('error', 'No se pudo activar el permiso de notificaciones.');
                return false;
            }
        };
        const fetchAdminRequestNotifications = async ({ silent = false } = {}) => {
            if (!hasAdminRequestNotificationAccess()) return false;
            if (state.adminRequestNotifications.fetchInFlight) return false;
            state.adminRequestNotifications.fetchInFlight = true;
            try {
                const requestUrl = new URL(urls.adminRequestDashboardList, window.location.href);
                requestUrl.searchParams.set('limit', '80');
                const response = await fetch(requestUrl.toString(), {
                    headers: buildJsonHeaders(false, false),
                    credentials: 'same-origin',
                });
                const payload = await response.json().catch(() => ({}));
                if ([401, 419].includes(Number(response.status || 0))) {
                    handleBackgroundUnauthorizedSession(payload?.message || 'Sesion expirada al consultar solicitudes POS.', 'admin-requests');
                    return false;
                }
                if (!response.ok || payload?.ok === false) {
                    if (!silent) {
                        notify('error', payload?.message || 'No se pudieron cargar las solicitudes POS.');
                    }
                    return false;
                }

                const rows = Array.isArray(payload?.requests) ? payload.requests : [];
                const pendingRows = rows.filter((row) => trimText(row?.status).toLowerCase() === 'pending');
                const previousIds = state.adminRequestNotifications.pendingIdSet;
                const nextIds = new Set(pendingRows.map((row) => Number(row?.id || 0)).filter((id) => id > 0));
                const newRows = state.adminRequestNotifications.hasFetchedOnce
                    ? pendingRows.filter((row) => !previousIds.has(Number(row?.id || 0)))
                    : [];

                state.adminRequestNotifications.pending = pendingRows;
                state.adminRequestNotifications.pendingIdSet = nextIds;
                state.adminRequestNotifications.canApprove = Boolean(payload?.meta?.can_approve);
                state.adminRequestNotifications.lastFetchedAt = trimText(payload?.meta?.generated_at || '');
                state.adminRequestNotifications.hasFetchedOnce = true;
                setAdminRequestsUpdatedAt(state.adminRequestNotifications.lastFetchedAt);
                renderAdminRequestNotifications();
                syncAdminRequestsBellUi();

                if (newRows.length > 0) {
                    playAdminRequestNotificationSound();
                    notifyBrowserForNewAdminRequests(newRows);
                }
                return true;
            } catch {
                if (!silent) notify('error', 'No se pudieron actualizar las solicitudes POS.');
                return false;
            } finally {
                state.adminRequestNotifications.fetchInFlight = false;
            }
        };
        const startAdminRequestNotificationsPolling = () => {
            if (state.adminRequestNotifications.pollTimer) {
                window.clearInterval(state.adminRequestNotifications.pollTimer);
                state.adminRequestNotifications.pollTimer = null;
            }
            if (!hasAdminRequestNotificationAccess()) return;
            if (state.authLost) return;
            if (isAuthRecoveryActive()) return;
            state.adminRequestNotifications.pollTimer = window.setInterval(() => {
                if (state.authLost || isAuthRecoveryActive()) return;
                void fetchAdminRequestNotifications({ silent: true });
            }, 4500);
        };
        const stopAdminRequestNotificationsPolling = () => {
            if (!state.adminRequestNotifications.pollTimer) return;
            window.clearInterval(state.adminRequestNotifications.pollTimer);
            state.adminRequestNotifications.pollTimer = null;
        };
        const submitAdminRequestDecision = async (requestId, decision = 'approve') => {
            const id = Number(requestId || 0);
            const normalizedDecision = trimText(decision).toLowerCase() === 'reject' ? 'reject' : 'approve';
            if (id <= 0) return false;
            if (!hasAdminRequestNotificationAccess()) return false;
            if (state.adminRequestNotifications.processingIdSet.has(id)) return false;

            const canApprove = Boolean(state.adminRequestNotifications.canApprove);
            if (!canApprove) {
                notify('warning', 'Tu rol actual no puede aprobar o rechazar solicitudes POS.');
                return false;
            }

            const decisionUrl = getAdminRequestDecisionUrl(id, normalizedDecision);
            if (decisionUrl === '') {
                notify('error', 'No existe una ruta valida para procesar la solicitud.');
                return false;
            }

            const adminPassword = trimText(adminRequestsUi.password?.value || '');
            const decisionNote = trimText(adminRequestsUi.note?.value || '');
            if (normalizedDecision === 'approve' && adminPassword === '') {
                notify('warning', 'Ingresa tu clave admin para aprobar la solicitud.');
                if (adminRequestsUi.password instanceof HTMLInputElement) {
                    adminRequestsUi.password.focus();
                }
                return false;
            }

            state.adminRequestNotifications.processingIdSet.add(id);
            renderAdminRequestNotifications();
            try {
                const payload = normalizedDecision === 'approve'
                    ? {
                        admin_password: adminPassword,
                        decision_note: decisionNote || undefined,
                    }
                    : {
                        decision_note: decisionNote || undefined,
                    };
                const response = await fetch(decisionUrl, {
                    method: 'POST',
                    headers: buildJsonHeaders(true),
                    credentials: 'same-origin',
                    body: JSON.stringify(payload),
                });
                const responseBody = await response.json().catch(() => ({}));
                if ([401, 419].includes(Number(response.status || 0))) {
                    handleBackgroundUnauthorizedSession(responseBody?.message || 'Sesion expirada al procesar solicitud POS.', 'admin-requests');
                    return false;
                }
                if (!response.ok || responseBody?.ok === false) {
                    notify('error', responseBody?.message || 'No se pudo procesar la solicitud.');
                    return false;
                }

                state.adminRequestNotifications.pending = state.adminRequestNotifications.pending
                    .filter((row) => Number(row?.id || 0) !== id);
                state.adminRequestNotifications.pendingIdSet.delete(id);
                if (adminRequestsUi.note instanceof HTMLInputElement) {
                    adminRequestsUi.note.value = '';
                }
                renderAdminRequestNotifications();
                syncAdminRequestsBellUi();
                notify('success', responseBody?.message || (normalizedDecision === 'approve'
                    ? 'Solicitud aprobada.'
                    : 'Solicitud rechazada.'));
                void fetchAdminRequestNotifications({ silent: true });
                return true;
            } catch {
                notify('error', 'No se pudo procesar la solicitud seleccionada.');
                return false;
            } finally {
                state.adminRequestNotifications.processingIdSet.delete(id);
                renderAdminRequestNotifications();
            }
        };
        const initAdminRequestNotifications = () => {
            if (!hasAdminRequestNotificationAccess()) return;
            syncAdminRequestBrowserPermission();
            syncAdminRequestsBrowserButton();
            syncAdminRequestsHistoryLink();
            syncAdminRequestsBellUi();
            setAdminRequestsUpdatedAt('');
            renderAdminRequestNotifications();
            void fetchAdminRequestNotifications({ silent: true });
            startAdminRequestNotificationsPolling();
        };

        const buildDraftUnlockUrl = (saleId) => buildSaleUrl(urls.unlockTemplate, saleId);

        const reservationStorageKey = 'bis_pos_reservation_token_v1';
        const deviceStorageKey = 'bis_pos_device_token_v1';
        const draftStorageKey = 'bis_pos_ticket_backup_v1';
        const mobileKeyboardModeStorageKey = 'bis_pos_mobile_keyboard_mode_v1';
        const virtualKeyboardLayoutStorageKey = 'bis_pos_virtual_keyboard_layout_v1';
        const posThemeStorageKey = 'bis_pos_theme_dark_v1';
        const posMobileHeaderPinStorageKey = 'bis_pos_mobile_header_pin_v1';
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
        const readDarkModePreference = () => {
            try {
                return window.localStorage.getItem(posThemeStorageKey) === '1';
            } catch {
                return false;
            }
        };
        const persistDarkModePreference = (enabled) => {
            try {
                window.localStorage.setItem(posThemeStorageKey, enabled ? '1' : '0');
            } catch {
                // Ignore local storage failures.
            }
        };
        const readMobileHeaderPinPreference = () => {
            try {
                return window.localStorage.getItem(posMobileHeaderPinStorageKey) === '1';
            } catch {
                return false;
            }
        };
        const persistMobileHeaderPinPreference = (enabled) => {
            try {
                window.localStorage.setItem(posMobileHeaderPinStorageKey, enabled ? '1' : '0');
            } catch {
                // Ignore storage failures.
            }
        };
        const syncMobileHeaderUi = () => {
            if (!(ui.header instanceof HTMLElement)) return;
            const mobileViewport = isMobileViewport();
            const isOpen = mobileViewport
                ? Boolean(state.mobileHeaderOpen || state.mobileHeaderPinned)
                : true;
            ui.header.classList.toggle('is-mobile-actions-open', isOpen);
            ui.header.classList.toggle('is-mobile-actions-pinned', Boolean(state.mobileHeaderPinned));
            if (ui.headerActions instanceof HTMLElement) {
                ui.headerActions.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
            }
            if (ui.headerMobileControls instanceof HTMLElement) {
                ui.headerMobileControls.hidden = !mobileViewport;
            }
            if (ui.headerToggle instanceof HTMLButtonElement) {
                const actionLabel = isOpen ? 'Ocultar acciones del encabezado' : 'Mostrar acciones del encabezado';
                ui.headerToggle.hidden = !mobileViewport;
                ui.headerToggle.setAttribute('title', actionLabel);
                ui.headerToggle.setAttribute('aria-label', actionLabel);
                ui.headerToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                const icon = ui.headerToggle.querySelector('i');
                if (icon instanceof HTMLElement) {
                    icon.className = isOpen ? 'bi bi-chevron-up' : 'bi bi-chevron-down';
                }
            }
            if (ui.headerPin instanceof HTMLButtonElement) {
                const pinned = Boolean(state.mobileHeaderPinned);
                const pinLabel = pinned ? 'Desfijar encabezado' : 'Fijar encabezado';
                ui.headerPin.hidden = !mobileViewport;
                ui.headerPin.setAttribute('title', pinLabel);
                ui.headerPin.setAttribute('aria-label', pinLabel);
                ui.headerPin.setAttribute('aria-pressed', pinned ? 'true' : 'false');
                ui.headerPin.classList.toggle('is-active', pinned);
                const icon = ui.headerPin.querySelector('i');
                if (icon instanceof HTMLElement) {
                    icon.className = pinned ? 'bi bi-pin-angle-fill' : 'bi bi-pin-angle';
                }
            }
        };
        const setMobileHeaderOpen = (open) => {
            state.mobileHeaderOpen = Boolean(open);
            syncMobileHeaderUi();
        };
        const setMobileHeaderPinned = (pinned, { persist = true } = {}) => {
            state.mobileHeaderPinned = Boolean(pinned);
            if (state.mobileHeaderPinned) {
                state.mobileHeaderOpen = true;
            }
            if (persist) {
                persistMobileHeaderPinPreference(state.mobileHeaderPinned);
            }
            syncMobileHeaderUi();
        };
        const syncGlobalPosDarkMode = (enabled) => {
            const active = Boolean(enabled);
            if (document.body instanceof HTMLBodyElement) {
                document.body.classList.toggle('is-pos-dark-mode', active);
            }
            document.documentElement.classList.toggle('is-pos-dark-mode', active);
            window.dispatchEvent(new CustomEvent('bis:pos-theme-change', {
                detail: { enabled: active },
            }));
        };
        const setDarkMode = (enabled, { persist = true } = {}) => {
            state.darkMode = Boolean(enabled);
            root.classList.toggle('is-dark-mode', state.darkMode);
            syncGlobalPosDarkMode(state.darkMode);
            if (ui.darkModeToggle instanceof HTMLElement) {
                const actionLabel = state.darkMode ? 'Desactivar modo oscuro' : 'Activar modo oscuro';
                setShortcutTitle(ui.darkModeToggle, actionLabel, 'dark_mode', {
                    syncAria: true,
                    ariaLabel: actionLabel,
                });
                ui.darkModeToggle.setAttribute('aria-pressed', state.darkMode ? 'true' : 'false');
                ui.darkModeToggle.classList.toggle('is-active', state.darkMode);
                const icon = ui.darkModeToggle.querySelector('i');
                if (icon instanceof HTMLElement) {
                    icon.className = state.darkMode ? 'bi bi-sun' : 'bi bi-moon-stars';
                }
            }
            if (persist) {
                persistDarkModePreference(state.darkMode);
            }
        };
        const toggleDarkMode = () => {
            setDarkMode(!state.darkMode, { persist: true });
        };
        const isAutofillSensitiveTextField = (node) => {
            if (!(node instanceof HTMLInputElement || node instanceof HTMLTextAreaElement)) return false;
            if (node.disabled) return false;
            if (node instanceof HTMLTextAreaElement) {
                return !node.readOnly;
            }
            const type = String(node.type || 'text').trim().toLowerCase();
            if ([
                'hidden',
                'password',
                'number',
                'range',
                'checkbox',
                'radio',
                'file',
                'submit',
                'button',
                'reset',
                'image',
                'color',
                'date',
                'datetime-local',
                'month',
                'time',
                'week',
            ].includes(type)) {
                return false;
            }
            return !node.readOnly;
        };
        const hardenAutofillSensitiveField = (node) => {
            if (!isAutofillSensitiveTextField(node) || node.dataset.posAutofillGuard === '1') {
                return;
            }
            node.dataset.posAutofillGuard = '1';
            node.setAttribute('autocomplete', 'off');
            node.setAttribute('autocapitalize', 'off');
            node.setAttribute('autocorrect', 'off');
            node.setAttribute('spellcheck', 'false');
            node.setAttribute('data-lpignore', 'true');
            node.setAttribute('data-1p-ignore', 'true');
            node.setAttribute('data-form-type', 'other');
            const unlock = () => {
                if (node.readOnly) {
                    node.readOnly = false;
                }
            };
            node.readOnly = true;
            node.addEventListener('pointerdown', unlock, true);
            node.addEventListener('mousedown', unlock, true);
            node.addEventListener('touchstart', unlock, { capture: true, passive: true });
            node.addEventListener('focus', unlock, true);
            node.addEventListener('keydown', unlock, true);
        };
        const hardenPosTextInputsAgainstAutofill = (scope = document) => {
            if (!scope || typeof scope.querySelectorAll !== 'function') return;
            scope.querySelectorAll('input, textarea').forEach((node) => {
                hardenAutofillSensitiveField(node);
            });
        };
        hardenPosTextInputsAgainstAutofill(root);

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
        const monitorPreview = {
            timer: 0,
            busy: false,
        };
        const canSendPosMonitorPreview = () => {
            if (!canUsePos || urls.monitorFrame === '') return false;
            if (document.visibilityState && document.visibilityState !== 'visible') return false;
            if (navigator.onLine === false) return false;
            return Number(state.options?.equipo?.id || 0) > 0;
        };
        const resolvePosMonitorCaptureTarget = () => {
            const candidates = [ui.layout, root.querySelector('.js-pos-layout'), root];
            return candidates.find((node) => (
                node instanceof HTMLElement
                && node.offsetWidth >= 320
                && node.offsetHeight >= 240
            )) || null;
        };
        const describePosMonitorScreen = () => {
            const modalTitle = document.querySelector('.modal.show .modal-title');
            const modalText = modalTitle instanceof HTMLElement ? String(modalTitle.textContent || '').trim() : '';
            if (modalText !== '') {
                return modalText;
            }
            return 'Punto de venta';
        };
        const describePosMonitorActivity = () => {
            const modalTitle = document.querySelector('.modal.show .modal-title');
            const modalText = modalTitle instanceof HTMLElement ? String(modalTitle.textContent || '').trim() : '';
            if (modalText !== '') {
                return `Modal activo: ${modalText}`;
            }

            const items = Number(state.cart?.size || 0);
            const total = String(ui.total?.textContent || '').trim();
            if (items > 0) {
                return `${items} item(s) en ticket${total !== '' ? ` | Total ${total}` : ''}`;
            }

            const search = String(ui.search?.value || '').trim();
            if (search !== '') {
                return `Buscando: ${search}`;
            }

            return 'Esperando operaciones de caja';
        };
        const stopPosMonitorPreview = () => {
            window.clearInterval(monitorPreview.timer);
            monitorPreview.timer = 0;
            monitorPreview.busy = false;
        };
        const capturePosMonitorPreview = async () => {
            if (monitorPreview.busy || !canSendPosMonitorPreview()) {
                return;
            }

            const target = resolvePosMonitorCaptureTarget();
            if (!(target instanceof HTMLElement)) {
                return;
            }

            monitorPreview.busy = true;
            try {
                const backgroundColor = getComputedStyle(document.body).backgroundColor || '#0f172a';
                const dataUrl = await toJpeg(target, {
                    quality: 0.46,
                    pixelRatio: 0.62,
                    cacheBust: false,
                    backgroundColor,
                    width: Math.max(320, target.clientWidth || target.offsetWidth || 1280),
                    height: Math.max(240, target.clientHeight || target.offsetHeight || 720),
                });
                if (typeof dataUrl !== 'string' || dataUrl.length < 120 || dataUrl.length > 9000000) {
                    return;
                }

                await fetch(urls.monitorFrame, {
                    method: 'POST',
                    headers: buildJsonHeaders(true),
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        frame_data_url: dataUrl,
                        screen: describePosMonitorScreen(),
                        activity: describePosMonitorActivity(),
                        route: `${window.location.pathname}${window.location.hash || ''}`,
                        viewport_width: Math.max(1, window.innerWidth || 1),
                        viewport_height: Math.max(1, window.innerHeight || 1),
                    }),
                });
            } catch {
                // Silently skip preview errors to keep checkout fluid.
            } finally {
                monitorPreview.busy = false;
            }
        };
        const startPosMonitorPreview = () => {
            stopPosMonitorPreview();
            if (!canUsePos || urls.monitorFrame === '') {
                return;
            }
            window.setTimeout(() => {
                void capturePosMonitorPreview();
            }, 1400);
            monitorPreview.timer = window.setInterval(() => {
                void capturePosMonitorPreview();
            }, 3500);
        };
        const approvalStates = new Map();
        const approvalToneClasses = ['is-pending', 'is-approved', 'is-rejected', 'is-expired', 'is-warning'];
        const stableSerialize = (value) => {
            if (Array.isArray(value)) {
                return `[${value.map((item) => stableSerialize(item)).join(',')}]`;
            }
            if (value && typeof value === 'object') {
                return `{${Object.keys(value).sort().map((key) => `${JSON.stringify(key)}:${stableSerialize(value[key])}`).join(',')}}`;
            }
            return JSON.stringify(value ?? null);
        };
        const approvalShowUrl = (requestId) => String(urls.adminRequestShowTemplate || '').replace('__id__', String(requestId || 0));
        const approvalCancelUrl = (requestId) => String(urls.adminRequestCancelTemplate || '').replace('__id__', String(requestId || 0));
        const findApprovalElements = (actionKey) => {
            const wrapper = document.querySelector(`.js-pos-admin-approval[data-action-key="${actionKey}"]`);
            return {
                wrapper,
                password: wrapper?.querySelector('.js-pos-admin-approval-password'),
                request: wrapper?.querySelector('.js-pos-admin-approval-request'),
                status: wrapper?.querySelector('.js-pos-admin-approval-status'),
                scan: wrapper?.querySelector('.js-pos-admin-approval-scan'),
            };
        };
        const ensureApprovalState = (actionKey) => {
            if (!approvalStates.has(actionKey)) {
                approvalStates.set(actionKey, {
                    requestId: 0,
                    status: 'idle',
                    signature: '',
                    timer: null,
                    onApproved: null,
                    currentSignature: null,
                    requestInFlight: false,
                    pollInFlight: false,
                    handledRequestId: 0,
                });
            }
            return approvalStates.get(actionKey);
        };
        const hasApprovedApprovalState = (actionKey) => {
            const stateRef = ensureApprovalState(actionKey);
            return Number(stateRef.requestId || 0) > 0
                && String(stateRef.status || '').trim().toLowerCase() === 'approved';
        };
        const setApprovalStatus = (actionKey, message, tone = '') => {
            const elements = findApprovalElements(actionKey);
            if (!(elements.status instanceof HTMLElement)) return;
            elements.status.textContent = String(message || 'Sin autorizacion activa.');
            elements.status.classList.remove(...approvalToneClasses);
            if (tone !== '') {
                elements.status.classList.add(tone);
            }
        };
        const resetApprovalState = async (actionKey, options = {}) => {
            const stateRef = ensureApprovalState(actionKey);
            if (stateRef.timer) {
                window.clearTimeout(stateRef.timer);
                stateRef.timer = null;
            }
            const pendingRequestId = Number(stateRef.requestId || 0);
            const shouldCancel = Boolean(options?.cancelPending) && pendingRequestId > 0 && stateRef.status === 'pending';
            stateRef.requestId = 0;
            stateRef.status = 'idle';
            stateRef.signature = '';
            stateRef.onApproved = null;
            stateRef.currentSignature = null;
            stateRef.requestInFlight = false;
            stateRef.pollInFlight = false;
            stateRef.handledRequestId = 0;
            if (options?.clearPassword !== false) {
                const elements = findApprovalElements(actionKey);
                if (elements.password instanceof HTMLInputElement) {
                    elements.password.value = '';
                }
            }
            setApprovalStatus(actionKey, options?.message || 'Sin autorizacion activa.');
            if (!shouldCancel || approvalCancelUrl(pendingRequestId) === '') {
                return;
            }
            try {
                await fetch(approvalCancelUrl(pendingRequestId), {
                    method: 'POST',
                    headers: buildJsonHeaders(true),
                    body: JSON.stringify({
                        pos_reserva_token: ensureReservationToken(),
                        pos_equipo_token: ensureDeviceToken(),
                    }),
                });
            } catch {
                // Ignore cancellation failures.
            }
        };
        const pollApprovalRequest = async (actionKey) => {
            const stateRef = ensureApprovalState(actionKey);
            if (!Number.isFinite(stateRef.requestId) || Number(stateRef.requestId) <= 0) {
                return;
            }
            if (stateRef.pollInFlight) {
                return;
            }
            const statusUrl = approvalShowUrl(stateRef.requestId);
            if (statusUrl === '') {
                return;
            }
            stateRef.pollInFlight = true;
            try {
                const response = await fetch(statusUrl, {
                    method: 'GET',
                    headers: buildJsonHeaders(false, false),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload?.ok === false) {
                    await resetApprovalState(actionKey, {
                        message: payload?.message || 'No se pudo consultar la aprobacion remota.',
                    });
                    return;
                }
                const requestInfo = payload?.request || {};
                const status = String(requestInfo?.status || '').trim().toLowerCase();
                stateRef.status = status || 'idle';
                if (status === 'pending') {
                    setApprovalStatus(actionKey, 'Aprobacion pendiente de respuesta del administrador.', 'is-pending');
                    stateRef.timer = window.setTimeout(() => {
                        void pollApprovalRequest(actionKey);
                    }, 3000);
                    return;
                }
                if (status === 'approved') {
                    const currentSignature = typeof stateRef.currentSignature === 'function'
                        ? String(stateRef.currentSignature() || '')
                        : String(stateRef.signature || '');
                    if (currentSignature !== String(stateRef.signature || '')) {
                        await resetApprovalState(actionKey, {
                            message: 'La aprobacion llego, pero el formulario cambio. Solicita una nueva aprobacion.',
                            clearPassword: false,
                        });
                        return;
                    }
                    setApprovalStatus(actionKey, 'Aprobacion remota recibida.', 'is-approved');
                    const handledRequestId = Number(stateRef.handledRequestId || 0);
                    const currentRequestId = Number(stateRef.requestId || 0);
                    if (currentRequestId > 0 && handledRequestId === currentRequestId) {
                        return;
                    }
                    stateRef.handledRequestId = currentRequestId;
                    if (stateRef.timer) {
                        window.clearTimeout(stateRef.timer);
                        stateRef.timer = null;
                    }
                    if (typeof stateRef.onApproved === 'function') {
                        stateRef.onApproved(requestInfo);
                    }
                    return;
                }
                if (status === 'rejected') {
                    await resetApprovalState(actionKey, {
                        message: requestInfo?.decision_note || 'La solicitud fue rechazada por el administrador.',
                        clearPassword: false,
                    });
                    setApprovalStatus(actionKey, requestInfo?.decision_note || 'La solicitud fue rechazada por el administrador.', 'is-rejected');
                    return;
                }
                if (status === 'expired' || status === 'cancelled' || status === 'consumed') {
                    await resetApprovalState(actionKey, {
                        message: status === 'consumed'
                            ? 'La aprobacion ya fue usada.'
                            : 'La aprobacion remota ya no esta disponible.',
                        clearPassword: false,
                    });
                    setApprovalStatus(actionKey, status === 'consumed'
                        ? 'La aprobacion ya fue usada.'
                        : 'La aprobacion remota ya no esta disponible.', status === 'consumed' ? 'is-warning' : 'is-expired');
                }
            } catch {
                setApprovalStatus(actionKey, 'No se pudo consultar la aprobacion remota. Reintentando...', 'is-warning');
                stateRef.timer = window.setTimeout(() => {
                    void pollApprovalRequest(actionKey);
                }, 4000);
            } finally {
                stateRef.pollInFlight = false;
            }
        };
        const requestRemoteApproval = async ({
            actionKey,
            title,
            summary,
            payload,
            contextKey = '',
            targetType = null,
            targetId = null,
            onApproved = null,
            currentSignature = null,
            adminPassword = '',
        }) => {
            if (urls.adminRequestStore === '') {
                notify('error', 'No existe una ruta valida para solicitudes remotas de aprobacion.');
                return false;
            }
            const stateRef = ensureApprovalState(actionKey);
            const signature = stableSerialize(payload || {});
            if (!adminPassword && stateRef.status === 'pending' && Number(stateRef.requestId || 0) > 0 && String(stateRef.signature || '') === signature) {
                setApprovalStatus(actionKey, 'Solicitud enviada. Esperando aprobacion del administrador.', 'is-pending');
                if (!stateRef.pollInFlight && !stateRef.timer) {
                    void pollApprovalRequest(actionKey);
                }
                notify('info', 'Ya existe una solicitud pendiente para esta accion.');
                return true;
            }
            if (stateRef.requestInFlight) {
                setApprovalStatus(actionKey, 'Procesando solicitud de autorizacion...', 'is-pending');
                return false;
            }
            if (stateRef.timer) {
                window.clearTimeout(stateRef.timer);
                stateRef.timer = null;
            }
            stateRef.requestInFlight = true;
            stateRef.signature = signature;
            stateRef.currentSignature = typeof currentSignature === 'function' ? currentSignature : (() => signature);
            stateRef.onApproved = onApproved;
            stateRef.handledRequestId = 0;
            setApprovalStatus(actionKey, 'Enviando solicitud al dashboard del administrador...', 'is-pending');
            try {
                const response = await fetch(urls.adminRequestStore, {
                    method: 'POST',
                    headers: buildJsonHeaders(true),
                    body: JSON.stringify({
                        action_key: actionKey,
                        title,
                        summary,
                        target_type: targetType,
                        target_id: targetId,
                        context_key: contextKey,
                        payload_json: payload || {},
                        admin_password: String(adminPassword || '').trim() || null,
                        pos_reserva_token: ensureReservationToken(),
                        pos_equipo_token: ensureDeviceToken(),
                    }),
                });
                const payloadResponse = await response.json().catch(() => ({}));
                if (!response.ok || payloadResponse?.ok === false) {
                    setApprovalStatus(actionKey, payloadResponse?.message || 'No se pudo crear la solicitud remota.', 'is-rejected');
                    notify('error', payloadResponse?.message || 'No se pudo crear la solicitud remota.');
                    return false;
                }
                const requestInfo = payloadResponse?.request || {};
                stateRef.requestId = Number(requestInfo?.id || 0);
                stateRef.status = String(requestInfo?.status || 'pending').trim().toLowerCase();
                if (stateRef.status === 'approved') {
                    setApprovalStatus(actionKey, 'Autorizacion aplicada.', 'is-approved');
                    stateRef.handledRequestId = Number(stateRef.requestId || 0);
                    if (typeof stateRef.onApproved === 'function') {
                        stateRef.onApproved(requestInfo);
                    }
                    notify('success', payloadResponse?.message || 'Autorizacion aplicada correctamente.');
                    return true;
                }
                setApprovalStatus(actionKey, 'Solicitud enviada. Esperando aprobacion del administrador.', 'is-pending');
                void pollApprovalRequest(actionKey);
                notify('info', payloadResponse?.message || 'Solicitud enviada para aprobacion.');
                return true;
            } catch {
                setApprovalStatus(actionKey, 'No se pudo enviar la solicitud remota.', 'is-rejected');
                notify('error', 'No se pudo enviar la solicitud remota.');
                return false;
            } finally {
                stateRef.requestInFlight = false;
            }
        };
        const resolveApprovalSubmission = (actionKey, payload, passwordInput) => {
            const adminPassword = String(passwordInput?.value || '').trim();
            if (adminPassword !== '') {
                return {
                    admin_password: adminPassword,
                    approval_request_id: null,
                };
            }
            const stateRef = ensureApprovalState(actionKey);
            const signature = stableSerialize(payload || {});
            if (stateRef.status === 'approved' && Number(stateRef.requestId || 0) > 0 && String(stateRef.signature || '') === signature) {
                return {
                    admin_password: '',
                    approval_request_id: Number(stateRef.requestId || 0),
                };
            }

            return {
                admin_password: '',
                approval_request_id: null,
            };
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

        const focusInput = (node, options = {}) => {
            if (!(node instanceof HTMLElement)) return;
            if (isAppKeyboardModeEnabled() && isVirtualKeyboardField(node)) {
                activateVirtualKeyboardField(node, {
                    fromPointer: Boolean(options?.fromPointer),
                });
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
            const modalBody = node instanceof HTMLElement
                ? node.closest('.modal.show .modal-body')
                : null;
            if (modalBody instanceof HTMLElement) {
                return modalBody;
            }
            let current = node?.parentElement || null;
            let fallback = null;
            while (current && current !== document.body) {
                const style = window.getComputedStyle(current);
                const overflowY = style.overflowY || '';
                const canScroll = overflowY.includes('auto') || overflowY.includes('scroll');
                if (canScroll && !(fallback instanceof HTMLElement)) {
                    fallback = current;
                }
                if (canScroll && current.scrollHeight > current.clientHeight + 2) {
                    return current;
                }
                current = current.parentElement;
            }
            return fallback;
        };

        const isFieldVisibilityAnchorActive = (node) => (
            node instanceof HTMLElement
            && (
                state.mobileKeyboard?.activeField === node
                || document.activeElement === node
            )
        );

        const ensureFieldVisible = (node, attempt = 0) => {
            if (!isMobileViewport() || !isKeyboardFocusableField(node) || !node.isConnected) return;
            if (!isFieldVisibilityAnchorActive(node)) return;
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
                    if (paymentModalEl instanceof HTMLElement && paymentModalEl.contains(node) && scrollParent.closest('#posPaymentModal')) {
                        rememberPaymentModalScrollPosition(scrollParent);
                    }
                } else {
                    window.scrollBy({ top: delta, left: 0, behavior: 'auto' });
                }
            }
            if (attempt < 3 && isFieldVisibilityAnchorActive(node)) {
                window.setTimeout(() => ensureFieldVisible(node, attempt + 1), 120);
            }
            scheduleVirtualKeyboardCaretSync(node);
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
        const paymentChangeTolerance = 0.01;
        const paymentRoundingGapTolerance = 0.01;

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
        const applyPaymentChangeTolerance = (value) => {
            const normalized = Number(formatDecimal(Math.max(0, toNumber(value, 0)), 2, false));
            return normalized <= paymentChangeTolerance ? 0 : normalized;
        };
        const hasForeignCurrencyPayments = (saleCurrency = getCurrentCurrency()) => state.payments.some((payment) => (
            normalizeCurrency(payment?.moneda || saleCurrency) !== saleCurrency
        ));
        const resolveSelectedPaymentPendingState = () => {
            const pendingVes = Math.max(0, toNumber(state.totals?.pending || 0, 0));
            if (isCreditSaleMode()) {
                return {
                    method: null,
                    methodCurrency: '',
                    pendingVes,
                    pendingInMethod: null,
                    error: 'En modo credito debes dejar saldo pendiente. Usa contado si quieres cobrar el total.',
                    disabled: true,
                };
            }

            const methodId = Number(ui.paymentMethod?.value || 0);
            if (methodId <= 0) {
                return {
                    method: null,
                    methodCurrency: '',
                    pendingVes,
                    pendingInMethod: null,
                    error: 'Selecciona una forma de pago para cargar el pendiente exacto.',
                    disabled: true,
                };
            }

            const method = state.maps.paymentMethodById.get(methodId);
            if (!method) {
                return {
                    method: null,
                    methodCurrency: '',
                    pendingVes,
                    pendingInMethod: null,
                    error: 'La forma de pago seleccionada no esta disponible.',
                    disabled: true,
                };
            }

            const methodCurrency = normalizeCurrency(method.moneda);
            if (pendingVes <= 0) {
                return {
                    method,
                    methodCurrency,
                    pendingVes,
                    pendingInMethod: 0,
                    error: 'El ticket ya esta cubierto.',
                    disabled: true,
                };
            }

            const pendingInMethodExact = convertAmountExact(pendingVes, getCurrentCurrency(), methodCurrency, getCurrentRateId());
            const pendingInMethodRaw = pendingInMethodExact === null ? null : roundMoney(pendingInMethodExact);
            if (pendingInMethodRaw === null) {
                return {
                    method,
                    methodCurrency,
                    pendingVes,
                    pendingInMethod: null,
                    error: `Sin tasa para convertir ${getCurrentCurrency()} a ${methodCurrency}.`,
                    disabled: true,
                };
            }

            let pendingInMethod = pendingInMethodRaw;
            if (methodCurrency !== getCurrentCurrency() && pendingInMethod > 0) {
                const coveredVes = convertAmount(pendingInMethod, methodCurrency, getCurrentCurrency(), getCurrentRateId());
                if (coveredVes !== null && (pendingVes - coveredVes) > paymentRoundingGapTolerance) {
                    pendingInMethod = Number(formatDecimal(Math.ceil((pendingInMethodExact * 100) - 0.000001) / 100, 2, false));
                }
            }

            return {
                method,
                methodCurrency,
                pendingVes,
                pendingInMethod,
                error: '',
                disabled: false,
            };
        };
        const syncPaymentFillPendingAction = () => {
            if (!(ui.paymentFillPending instanceof HTMLButtonElement)) return;

            const pendingState = resolveSelectedPaymentPendingState();
            ui.paymentFillPending.disabled = pendingState.disabled;
            let actionLabel = 'Cargar monto completo';

            if (ui.paymentFillPendingLabel instanceof HTMLElement) {
                if (pendingState.disabled && pendingState.pendingVes <= 0) {
                    actionLabel = 'Ticket cubierto';
                } else if (!pendingState.disabled && pendingState.pendingInMethod !== null) {
                    actionLabel = `Cargar ${formatCurrencyDisplay(pendingState.pendingInMethod, pendingState.methodCurrency)}`;
                }
                ui.paymentFillPendingLabel.textContent = actionLabel;
            }
            setShortcutTitle(ui.paymentFillPending, actionLabel, 'payment_fill_pending', {
                syncAria: true,
                ariaLabel: actionLabel,
            });

            if (ui.paymentFillPendingHint instanceof HTMLElement) {
                if (!pendingState.disabled && pendingState.method && pendingState.pendingInMethod !== null) {
                    ui.paymentFillPendingHint.textContent = `Completa el pendiente con ${pendingState.method.nombre}.`;
                } else {
                    ui.paymentFillPendingHint.textContent = pendingState.error || 'Selecciona una forma de pago para cargar el pendiente exacto.';
                }
            }
        };
        const fillSelectedPaymentPendingAmount = () => {
            const pendingState = resolveSelectedPaymentPendingState();
            if (pendingState.disabled || pendingState.pendingInMethod === null) {
                const type = pendingState.pendingVes <= 0 ? 'info' : 'warning';
                notify(type, pendingState.error || 'No se pudo cargar el monto completo.');
                return false;
            }

            if (ui.paymentAmount instanceof HTMLInputElement) {
                ui.paymentAmount.value = formatDecimal(pendingState.pendingInMethod, 2, false);
            }
            syncPaymentEquivalentHint();
            return true;
        };
        const resetPaymentEntryFields = () => {
            if (ui.paymentMethod instanceof HTMLSelectElement) ui.paymentMethod.value = '';
            if (ui.paymentAmount instanceof HTMLInputElement) ui.paymentAmount.value = '';
            if (ui.paymentRef instanceof HTMLInputElement) ui.paymentRef.value = '';
            if (ui.changeMethod instanceof HTMLSelectElement) ui.changeMethod.value = '';
            if (ui.changeAmount instanceof HTMLInputElement) ui.changeAmount.value = '';
            if (ui.changeRef instanceof HTMLInputElement) ui.changeRef.value = '';
            syncPaymentEquivalentHint();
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
                syncPaymentFillPendingAction();
                return;
            }

            const method = state.maps.paymentMethodById.get(methodId);
            if (!method) {
                ui.paymentEquivalent.textContent = 'Metodo de pago no disponible.';
                ui.paymentEquivalent.classList.add('is-warning');
                syncPaymentFillPendingAction();
                return;
            }

            const saleCurrency = getCurrentCurrency();
            const methodCurrency = normalizeCurrency(method.moneda);
            const pendingState = resolveSelectedPaymentPendingState();
            if (pendingState.pendingInMethod === null || pendingState.methodCurrency !== methodCurrency) {
                ui.paymentEquivalent.textContent = `Sin tasa para convertir ${saleCurrency} a ${methodCurrency}.`;
                ui.paymentEquivalent.classList.add('is-warning');
                syncPaymentFillPendingAction();
                return;
            }

            const parts = [
                `Pendiente en ${methodCurrency}: ${formatDecimal(pendingState.pendingInMethod, 2, true)}`,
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
            syncPaymentFillPendingAction();
        };
        const getActiveWebCartSnapshot = () => (
            state.activeWebCart && typeof state.activeWebCart === 'object'
                ? state.activeWebCart
                : null
        );
        const getActiveWebCartOrder = () => {
            const order = getActiveWebCartSnapshot()?.pedido_online;
            return order && typeof order === 'object' ? order : null;
        };
        const resolveActiveWebCartPaymentReport = () => {
            const order = getActiveWebCartOrder();
            if (!order) return null;
            if (String(order?.payment_status || '').trim().toLowerCase() !== 'reportado') {
                return null;
            }

            const account = order?.payment_account && typeof order.payment_account === 'object'
                ? order.payment_account
                : null;
            const method = String(account?.metodo_pago_nombre || order?.metodo_pago_nombre || '').trim();
            const bank = String(account?.banco_nombre || order?.banco_nombre || '').trim();
            const accountAlias = String(account?.alias || account?.titular || account?.identificador || account?.label || '').trim();
            const reference = String(order?.referencia_last6 || '').trim();
            const reportedAt = String(order?.pago_reportado_at_label || '').trim();
            const detailParts = [
                method,
                bank,
                reference !== '' ? `Ref. ${reference}` : '',
                reportedAt !== '' ? `Reportado: ${reportedAt}` : '',
            ].filter((value) => value !== '');
            const detail = detailParts.join(' | ');

            return {
                order,
                detail,
                badge: String(order?.payment_status_label || 'Pago reportado').trim() || 'Pago reportado',
                orderLabel: Number(order?.id || 0) > 0 ? `Pedido #${Number(order.id)}` : 'Pedido N/D',
                modalOrderLabel: Number(order?.id || 0) > 0 ? `#${Number(order.id)}` : 'N/D',
                methodLabel: method !== '' ? method : 'No indicado',
                bankLabel: bank !== '' ? bank : 'No indicado',
                accountLabel: accountAlias !== '' ? accountAlias : 'No indicada',
                referenceLabel: reference !== '' ? reference : 'Sin referencia',
                reportedAtLabel: reportedAt !== '' ? reportedAt : 'Sin hora',
                cardMessage: 'Valida el pago en caja antes de emitir.',
                modalMessage: detail !== ''
                    ? `Confirma ${detail} antes de registrar el cobro en caja.`
                    : 'Revisa los datos reportados antes de registrar el cobro en caja.',
                totalLabel: [
                    String(order?.total_ves_label || '').trim() !== '' ? `VES ${String(order.total_ves_label).trim()}` : '',
                    String(order?.total_usd_label || '').trim() !== '' ? `USD ${String(order.total_usd_label).trim()}` : '',
                ].filter((value) => value !== '').join(' | ') || 'Monto no disponible',
                summary: detail !== ''
                    ? `El cliente reporto el pago online. Verifica ${detail} y registralo en caja antes de emitir.`
                    : 'El cliente reporto el pago online. Verificalo y registralo en caja antes de emitir.',
            };
        };
        const normalizePaymentMethodLookup = (value) => String(value || '')
            .trim()
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, ' ')
            .trim();
        const resolveWebCartReportedPaymentMethodId = (report) => {
            const order = report?.order && typeof report.order === 'object' ? report.order : null;
            const account = order?.payment_account && typeof order.payment_account === 'object'
                ? order.payment_account
                : null;
            const directId = Number(account?.metodo_pago_id || order?.metodo_pago_id || 0);
            if (directId > 0 && state.maps.paymentMethodById.has(directId)) {
                return directId;
            }

            const targetName = normalizePaymentMethodLookup(
                account?.metodo_pago_nombre
                || order?.metodo_pago_nombre
                || ''
            );
            if (targetName === '') {
                return 0;
            }

            const matched = state.options.metodos_pago.find((row) => (
                normalizePaymentMethodLookup(row?.nombre || '') === targetName
                || normalizePaymentMethodLookup(row?.label || '') === targetName
            ));

            return matched ? Number(matched.id || 0) : 0;
        };
        const prefillPaymentFormFromActiveWebCartReport = () => {
            const report = resolveActiveWebCartPaymentReport();
            if (!report || isCreditSaleMode() || isCreditAbonoContext() || state.payments.length > 0) {
                return false;
            }

            const hasDraftInput = Number(ui.paymentMethod?.value || 0) > 0
                || trimText(ui.paymentAmount?.value || '') !== ''
                || trimText(ui.paymentRef?.value || '') !== '';
            if (hasDraftInput) {
                return false;
            }

            const methodId = resolveWebCartReportedPaymentMethodId(report);
            if (ui.paymentMethod instanceof HTMLSelectElement) {
                ui.paymentMethod.value = methodId > 0 ? String(methodId) : '';
            }

            syncPaymentEquivalentHint();

            const pendingState = resolveSelectedPaymentPendingState();
            if (ui.paymentAmount instanceof HTMLInputElement) {
                ui.paymentAmount.value = !pendingState.disabled && pendingState.pendingInMethod !== null
                    ? formatDecimal(pendingState.pendingInMethod, 2, false)
                    : '';
            }
            if (ui.paymentRef instanceof HTMLInputElement) {
                ui.paymentRef.value = trimText(report.order?.referencia_last6 || '');
            }

            syncPaymentEquivalentHint();
            return methodId > 0 || trimText(report.order?.referencia_last6 || '') !== '';
        };
        const isReadOnlyWebOrderContext = () => (
            Number(state.activeWebCartId || 0) > 0
            && Number(getActiveWebCartOrder()?.id || 0) > 0
        );
        const readOnlyWebOrderMessage = () => 'Este pedido online esta cargado solo para cobro. No puedes modificar items ni cliente en caja.';
        const notifyReadOnlyWebOrder = (message = '') => {
            notify('info', String(message || readOnlyWebOrderMessage()).trim() || readOnlyWebOrderMessage());
        };
        const syncReadOnlyWebOrderUi = () => {
            const readOnly = isReadOnlyWebOrderContext();
            root.classList.toggle('is-web-cart-readonly', readOnly);

            const disableWhenReadonly = (node, disabled) => {
                if (!(node instanceof HTMLElement)) return;
                if ('disabled' in node) {
                    node.disabled = Boolean(disabled);
                }
                if (disabled && typeof node.blur === 'function' && document.activeElement === node) {
                    node.blur();
                }
            };

            disableWhenReadonly(ui.codeInput, readOnly);
            disableWhenReadonly(ui.addCode, readOnly || state.loading);
            disableWhenReadonly(ui.openScanner, readOnly || state.loading);
            disableWhenReadonly(ui.customerQuery, readOnly);
            disableWhenReadonly(ui.customerClear, readOnly || state.loading);
            disableWhenReadonly(ui.openCustomerList, readOnly || state.loading);
            disableWhenReadonly(ui.openCustomer, readOnly || state.loading);
            disableWhenReadonly(ui.saveDraft, readOnly || state.loading);
            disableWhenReadonly(ui.docType, readOnly);
            disableWhenReadonly(ui.branch, readOnly);

            if (ui.codeInput instanceof HTMLInputElement) {
                ui.codeInput.placeholder = readOnly
                    ? 'Pedido online cargado solo para cobro'
                    : 'Buscar por nombre, SKU, codigo o escanear (F2)';
            }
            if (ui.customerQuery instanceof HTMLInputElement) {
                ui.customerQuery.placeholder = readOnly
                    ? 'Cliente bloqueado por pedido online'
                    : 'Buscar cliente por cedula, RIF o nombre...';
            }
        };
        const syncWebCartPaymentAlert = () => {
            const report = resolveActiveWebCartPaymentReport();
            if (ui.webCartPaymentAlert instanceof HTMLElement) {
                ui.webCartPaymentAlert.hidden = report === null;
            }
            if (ui.webCartPaymentAlertCopy instanceof HTMLElement) {
                ui.webCartPaymentAlertCopy.textContent = report?.cardMessage
                    || 'Valida el pago en caja antes de emitir.';
            }
            if (ui.webCartPaymentAlertBadge instanceof HTMLElement) {
                ui.webCartPaymentAlertBadge.textContent = report?.badge || 'Pago reportado';
            }
            if (ui.webCartPaymentAlertReference instanceof HTMLElement) {
                ui.webCartPaymentAlertReference.textContent = report?.referenceLabel || 'Sin referencia';
            }
            if (ui.webCartPaymentAlertTotal instanceof HTMLElement) {
                ui.webCartPaymentAlertTotal.textContent = report?.totalLabel || 'Monto no disponible';
            }
            if (ui.webCartPaymentAlertOrder instanceof HTMLElement) {
                ui.webCartPaymentAlertOrder.textContent = report?.orderLabel || 'Pedido N/D';
            }
            if (ui.webCartPaymentAlertReportedAt instanceof HTMLElement) {
                ui.webCartPaymentAlertReportedAt.textContent = report?.reportedAtLabel || 'Sin hora';
            }
            if (ui.webCartPaymentModalBadge instanceof HTMLElement) {
                ui.webCartPaymentModalBadge.textContent = report?.badge || 'Pago reportado';
            }
            if (ui.webCartPaymentModalCopy instanceof HTMLElement) {
                ui.webCartPaymentModalCopy.textContent = report?.modalMessage
                    || 'Revisa la referencia y los datos reportados antes de registrar el cobro en caja.';
            }
            if (ui.webCartPaymentModalReference instanceof HTMLElement) {
                ui.webCartPaymentModalReference.textContent = report?.referenceLabel || 'Sin referencia';
            }
            if (ui.webCartPaymentModalTotal instanceof HTMLElement) {
                ui.webCartPaymentModalTotal.textContent = report?.totalLabel || 'Monto no disponible';
            }
            if (ui.webCartPaymentModalOrder instanceof HTMLElement) {
                ui.webCartPaymentModalOrder.textContent = report?.modalOrderLabel || 'N/D';
            }
            if (ui.webCartPaymentModalMethod instanceof HTMLElement) {
                ui.webCartPaymentModalMethod.textContent = report?.methodLabel || 'No indicado';
            }
            if (ui.webCartPaymentModalBank instanceof HTMLElement) {
                ui.webCartPaymentModalBank.textContent = report?.bankLabel || 'No indicado';
            }
            if (ui.webCartPaymentModalAccount instanceof HTMLElement) {
                ui.webCartPaymentModalAccount.textContent = report?.accountLabel || 'No indicada';
            }
            if (ui.webCartPaymentModalReportedAt instanceof HTMLElement) {
                ui.webCartPaymentModalReportedAt.textContent = report?.reportedAtLabel || 'Sin hora';
            }
        };
        const normalizePaymentMode = (value) => (String(value || '').trim().toLowerCase() === 'credito' ? 'credito' : 'contado');
        const isCreditSaleMode = () => state.paymentContext === 'sale' && state.paymentMode === 'credito';
        const isCreditAbonoContext = () => (
            state.paymentContext === 'credit_abono'
            && Number(state.activeCreditId || 0) > 0
            && state.activeCredit
            && typeof state.activeCredit === 'object'
        );
        const buildCreditApprovalPayload = () => {
            const items = collectItemsPayload().map((item) => ({
                tipo_linea: String(item?.tipo_linea || 'producto'),
                item_id: Number(item?.item_id || 0),
                cantidad: formatDecimal(item?.cantidad || 0, 4, false),
                precio_unitario: formatDecimal(item?.precio_unitario || 0, 2, false),
            }));

            return {
                venta_id: Number(state.activeDraftId || 0) || null,
                carrito_web_id: Number(state.activeWebCartId || 0) || null,
                sucursal_id: Number(ui.branch?.value || state.options?.default_sucursal_id || 0) || null,
                cliente_id: Number(state.customerId || 0) || null,
                documento_numero: getOrCreateDocumentNumber(),
                tipo_documento: String(ui.docType?.value || 'ticket'),
                subtotal: formatDecimal(state.totals?.subtotal || 0, 2, false),
                total: formatDecimal(state.totals?.total || 0, 2, false),
                igtf: formatDecimal(state.totals?.igtf || 0, 2, false),
                items,
            };
        };
        const buildCreditApprovalContextKey = () => {
            const draftId = Number(state.activeDraftId || 0) || 0;
            if (draftId > 0) {
                return `payment_mode_credit:${draftId}`;
            }

            return `payment_mode_credit:live:${ensureReservationToken() || ''}`;
        };
        const buildCashOpenApprovalPayload = () => {
            const normalizedRows = collectCashOpenRows()
                .map((row) => {
                    const methodId = Number(row?.metodo_pago_id || 0) || 0;
                    if (methodId <= 0) return null;
                    const method = state.maps.paymentMethodById.get(methodId);
                    if (!method) return null;
                    const currency = normalizeCurrency(method.moneda || 'VES') || 'VES';
                    const amount = Number(formatDecimal(row?.monto || 0, 2, false));
                    const convertedRaw = convertAmount(amount, currency, 'VES', getCurrentRateId());
                    const amountVes = convertedRaw === null
                        ? 0
                        : Number(formatDecimal(convertedRaw, 2, false));
                    return {
                        metodo_pago_id: methodId,
                        monto: amount,
                        monto_ves: amountVes,
                        moneda: currency,
                        abre_gaveta: Boolean(method.abre_gaveta),
                    };
                })
                .filter(Boolean);
            const summary = normalizedRows.reduce((carry, row) => {
                const amount = Number(formatDecimal(row?.monto || 0, 2, false));
                const amountVes = Number(formatDecimal(row?.monto_ves || 0, 2, false));
                const currency = normalizeCurrency(row?.moneda || 'VES') || 'VES';
                const opensDrawer = Boolean(row?.abre_gaveta);

                carry.opening_total_ves += amountVes;
                if (opensDrawer && currency === 'VES') {
                    carry.opening_bs += amount;
                } else if (opensDrawer && currency === 'USD') {
                    carry.opening_usd += amount;
                } else if (currency === 'VES') {
                    carry.opening_mobile += amount;
                }

                return carry;
            }, {
                opening_bs: 0,
                opening_usd: 0,
                opening_mobile: 0,
                opening_total_ves: 0,
            });

            return {
                equipo_id: getLinkEquipoId(),
                observaciones: trimText(cashOpenForm.note?.value || ''),
                opening_bs: formatDecimal(summary.opening_bs, 2, false),
                opening_usd: formatDecimal(summary.opening_usd, 2, false),
                opening_mobile: formatDecimal(summary.opening_mobile, 2, false),
                opening_total_ves: formatDecimal(summary.opening_total_ves, 2, false),
                rows: normalizedRows.map((row) => ({
                    metodo_pago_id: Number(row.metodo_pago_id || 0) || null,
                    monto: formatDecimal(row.monto || 0, 2, false),
                    monto_ves: formatDecimal(row.monto_ves || 0, 2, false),
                    moneda: normalizeCurrency(row.moneda || 'VES') || 'VES',
                })),
            };
        };
        const buildDraftDeleteApprovalPayload = () => ({
            sale_id: Number(draftDeleteForm.saleId?.value || 0) || null,
            target_type: String(draftDeleteForm.targetType?.value || 'draft').trim().toLowerCase() || 'draft',
        });
        const buildDraftTransferApprovalPayload = () => ({
            sale_id: Number(draftTransferForm.draftId?.value || 0) || null,
            destino_equipo_id: Number(draftTransferForm.target?.value || 0) || null,
        });
        const buildQuickProductApprovalPayload = () => ({
            sku: trimText(quickProductForm.sku?.value || ''),
            nombre: trimText(quickProductForm.name?.value || ''),
            moneda: String(quickProductForm.currency?.value || 'VES').trim() || 'VES',
            precio_base: formatDecimal(quickProductForm.price?.value || 0, 2, false),
            unidad: String(quickProductForm.unit?.value || '').trim(),
            categoria_id: Number(quickProductForm.category?.value || 0) || null,
            impuesto_id: Number(quickProductForm.tax?.value || 0) || null,
        });
        const buildQuickStockApprovalPayload = () => ({
            producto_id: Number(quickStockForm.product?.value || 0) || null,
            almacen_id: Number(quickStockForm.warehouse?.value || 0) || null,
            cantidad: formatDecimal(quickStockForm.qty?.value || 0, 4, false),
            costo_promedio: trimText(quickStockForm.cost?.value || '') !== ''
                ? formatDecimal(quickStockForm.cost?.value || 0, 4, false)
                : null,
        });
        const buildCreditLoadApprovalPayload = (creditId, branchIdOverride = null) => ({
            credito_id: Number(creditId || 0) || null,
            sucursal_id: Number(branchIdOverride || ui.branch?.value || state.options?.default_sucursal_id || 0) || null,
            equipo_id: getCurrentPosEquipoId() || null,
        });
        const buildRemoteScannerAccessApprovalPayload = () => ({
            equipo_id: getCurrentPosEquipoId() || null,
            equipo_label: getCurrentPosEquipoLabel(),
        });
        const buildSaleMetaApprovalPayload = () => ({
            equipo_id: getCurrentPosEquipoId() || null,
            equipo_label: getCurrentPosEquipoLabel(),
            sucursal_id: Number(ui.branch?.value || state.options?.default_sucursal_id || 0) || null,
            tipo_documento: String(ui.docType?.value || 'ticket').trim().toLowerCase() || 'ticket',
            moneda: normalizeCurrency(ui.currency?.value || 'VES') || 'VES',
        });
        const normalizeQuickRatesPairKey = (value = '') => String(value || '').trim().toUpperCase();
        const buildRatesAutoApprovalPayload = (pairKey = '') => {
            const normalizedPairKey = normalizeQuickRatesPairKey(pairKey);
            return {
                scope: normalizedPairKey === '' ? 'all' : 'single',
                pair_key: normalizedPairKey,
            };
        };
        const buildRatesAutoApprovalContextKey = (pairKey = '') => {
            const normalizedPairKey = normalizeQuickRatesPairKey(pairKey);
            return normalizedPairKey !== ''
                ? `quick_rates_auto:${normalizedPairKey}`
                : 'quick_rates_auto:all';
        };
        const setPaymentMode = (mode, options = {}) => {
            state.paymentMode = normalizePaymentMode(mode);
            if (isCreditSaleMode()) {
                state.changes = [];
                renderPayments();
            }
            if (state.paymentMode === 'contado' && !options.keepApprovalState) {
                void resetApprovalState('payment_mode_credit', {
                    message: 'Sin autorizacion activa.',
                });
            }
            recalcTotals();
            updatePaymentContextUi();
            persistTicketBackup();
        };
        const requestPaymentCreditApproval = async (adminPassword = '') => {
            const payload = buildCreditApprovalPayload();
            const customerName = trimText(ui.customerQuery?.value || '');
            await requestRemoteApproval({
                actionKey: 'payment_mode_credit',
                title: 'Venta a credito',
                summary: customerName !== '' ? `Autorizar venta a credito para ${customerName}` : 'Autorizar venta a credito desde caja',
                payload,
                contextKey: buildCreditApprovalContextKey(),
                targetType: 'sale',
                targetId: Number(payload.venta_id || 0) || null,
                adminPassword,
                currentSignature: () => stableSerialize(buildCreditApprovalPayload()),
                onApproved: () => {
                    paymentCreditAuthModal?.hide();
                    setPaymentMode('credito', { keepApprovalState: true });
                    notify('success', adminPassword !== '' ? 'Modo credito habilitado con clave admin.' : 'Modo credito habilitado por aprobacion remota.');
                },
            });
        };
        const requestCreditLoadApproval = async (adminPassword = '') => {
            const creditId = Number(state.pendingCreditLoad?.creditId || 0);
            const branchId = Number(state.pendingCreditLoad?.branchId || ui.branch?.value || 0);
            if (creditId <= 0) {
                notify('warning', 'No se pudo resolver la cuenta a credito que deseas cargar.');
                return;
            }
            const payload = buildCreditLoadApprovalPayload(creditId, branchId);
            await requestRemoteApproval({
                actionKey: 'credit_account_load',
                title: 'Cargar cuenta a credito',
                summary: `Autorizar carga de cuenta a credito #${creditId}`,
                payload,
                contextKey: `credit_account_load:${creditId}`,
                targetType: 'credit_account',
                targetId: creditId,
                adminPassword,
                currentSignature: () => stableSerialize(
                    buildCreditLoadApprovalPayload(
                        Number(state.pendingCreditLoad?.creditId || 0),
                        Number(state.pendingCreditLoad?.branchId || ui.branch?.value || 0)
                    )
                ),
                onApproved: () => {
                    notify('success', adminPassword !== ''
                        ? 'Cuenta a credito habilitada con clave admin.'
                        : 'Cuenta a credito aprobada remotamente.');
                    void loadCreditById(creditId, branchId, {
                        approval_request_id: Number(ensureApprovalState('credit_account_load').requestId || 0),
                    });
                },
            });
        };
        const requestCashOpenApproval = async (adminPassword = '') => {
            const payload = buildCashOpenApprovalPayload();
            const equipoLabel = trimText(getCurrentPosEquipoLabel());
            await requestRemoteApproval({
                actionKey: 'cash_open',
                title: 'Abrir caja',
                summary: equipoLabel !== ''
                    ? `Autorizar apertura de caja en ${equipoLabel}`
                    : 'Autorizar apertura de caja en POS',
                payload,
                contextKey: `cash_open:${payload.equipo_id || 0}`,
                targetType: 'pos_equipo',
                targetId: Number(payload.equipo_id || 0) || null,
                adminPassword,
                currentSignature: () => stableSerialize(buildCashOpenApprovalPayload()),
                onApproved: () => {
                    cashOpenAuthModal?.hide();
                    notify('success', adminPassword !== ''
                        ? 'Apertura de caja habilitada con clave admin.'
                        : 'Apertura de caja aprobada por administrador.');
                    void openCash();
                },
            });
        };
        const requestSaleMetaAccessApproval = async (adminPassword = '') => {
            const payload = buildSaleMetaApprovalPayload();
            await requestRemoteApproval({
                actionKey: 'sale_meta_access',
                title: 'Datos de venta',
                summary: `Autorizar acceso a datos de venta en ${payload.equipo_label || 'el POS actual'}`,
                payload,
                contextKey: `sale_meta_access:${payload.equipo_id || 0}`,
                targetType: 'pos_equipo',
                targetId: Number(payload.equipo_id || 0) || null,
                adminPassword,
                currentSignature: () => stableSerialize(buildSaleMetaApprovalPayload()),
                onApproved: () => {
                    notify('success', adminPassword !== ''
                        ? 'Datos de venta habilitados con clave admin.'
                        : 'Datos de venta aprobados remotamente.');
                    showSaleMetaModal();
                },
            });
        };
        const requestRatesAutoUpdateApproval = async (pairKey = '', adminPassword = '') => {
            const normalizedPairKey = normalizeQuickRatesPairKey(pairKey);
            const payload = buildRatesAutoApprovalPayload(normalizedPairKey);
            const pairLabel = normalizedPairKey !== ''
                ? normalizedPairKey.replace('_', '/')
                : 'todas las tasas activas';
            await requestRemoteApproval({
                actionKey: 'rates_auto_update',
                title: 'Actualizar tasas automaticas',
                summary: `Autorizar actualizacion automatica de ${pairLabel}`,
                payload,
                contextKey: buildRatesAutoApprovalContextKey(normalizedPairKey),
                targetType: 'pos_equipo',
                targetId: Number(getCurrentPosEquipoId() || 0) || null,
                adminPassword,
                currentSignature: () => stableSerialize(buildRatesAutoApprovalPayload(normalizedPairKey)),
                onApproved: () => {
                    notify('success', adminPassword !== ''
                        ? 'Actualizacion automatica de tasas autorizada con clave admin.'
                        : 'Actualizacion automatica de tasas aprobada remotamente.');
                    ratesAutoAccessModal?.hide();
                    resolvePendingRatesAutoGuard({
                        allowed: true,
                        approval_request_id: Number(ensureApprovalState('rates_auto_update').requestId || 0),
                        admin_password: '',
                    });
                },
            });
        };
        const requestDraftDeleteApproval = async () => {
            const payload = buildDraftDeleteApprovalPayload();
            const targetType = String(payload.target_type || 'draft').trim().toLowerCase() || 'draft';
            const targetId = Number(payload.sale_id || 0) || null;
            const title = targetType === 'web_cart' ? 'Eliminar carrito web' : 'Eliminar borrador';
            await requestRemoteApproval({
                actionKey: 'draft_delete',
                title,
                summary: targetId
                    ? `${title} #${targetId}`
                    : title,
                payload,
                contextKey: targetType === 'web_cart'
                    ? `draft_delete:web_cart:${targetId || 0}`
                    : `draft_delete:${targetId || 0}`,
                targetType,
                targetId,
                currentSignature: () => stableSerialize(buildDraftDeleteApprovalPayload()),
                onApproved: () => {
                    notify('success', `${title} aprobado por administrador.`);
                    if (targetType === 'web_cart') {
                        void secureDeleteWebCartById();
                        return;
                    }
                    void secureDeleteDraftById();
                },
            });
        };
        const requestDraftTransferApproval = async () => {
            const payload = buildDraftTransferApprovalPayload();
            const draftId = Number(payload.sale_id || 0) || null;
            const destinationId = Number(payload.destino_equipo_id || 0) || null;
            await requestRemoteApproval({
                actionKey: 'draft_transfer',
                title: 'Transferir borrador',
                summary: draftId && destinationId
                    ? `Transferir borrador #${draftId} a caja #${destinationId}`
                    : 'Transferir borrador entre cajas POS',
                payload,
                contextKey: `draft_transfer:${draftId || 0}`,
                targetType: 'draft',
                targetId: draftId,
                currentSignature: () => stableSerialize(buildDraftTransferApprovalPayload()),
                onApproved: () => {
                    notify('success', 'Transferencia de borrador aprobada por administrador.');
                    void transferDraftById();
                },
            });
        };
        const requestQuickProductApproval = async (adminPassword = '') => {
            const payload = buildQuickProductApprovalPayload();
            const productName = trimText(payload.nombre || '');
            await requestRemoteApproval({
                actionKey: 'quick_product',
                title: 'Producto rapido',
                summary: productName !== ''
                    ? `Autorizar producto rapido: ${productName}`
                    : 'Autorizar creacion de producto rapido',
                payload,
                contextKey: `quick_product:${trimText(payload.sku || '') || 'draft'}`,
                targetType: 'product',
                targetId: null,
                adminPassword,
                currentSignature: () => stableSerialize(buildQuickProductApprovalPayload()),
                onApproved: () => {
                    quickProductAuthModal?.hide();
                    notify('success', 'Producto rapido aprobado por administrador.');
                    void saveQuickProduct();
                },
            });
        };
        const requestQuickStockApproval = async (adminPassword = '') => {
            const payload = buildQuickStockApprovalPayload();
            const productId = Number(payload.producto_id || 0) || null;
            await requestRemoteApproval({
                actionKey: 'quick_stock',
                title: 'Stock rapido',
                summary: productId
                    ? `Autorizar ajuste rapido de stock para producto #${productId}`
                    : 'Autorizar ajuste rapido de stock',
                payload,
                contextKey: `quick_stock:${productId || 0}`,
                targetType: 'product',
                targetId: productId,
                adminPassword,
                currentSignature: () => stableSerialize(buildQuickStockApprovalPayload()),
                onApproved: () => {
                    quickStockAuthModal?.hide();
                    notify('success', 'Stock rapido aprobado por administrador.');
                    void saveQuickStock();
                },
            });
        };
        const openPaymentCreditAuthModal = () => {
            if (!(paymentCreditAuthModalEl instanceof HTMLElement) || !paymentCreditAuthModal) {
                notify('warning', 'La ventana de autorizacion para credito no esta disponible.');
                return;
            }
            const stateRef = ensureApprovalState('payment_mode_credit');
            if (stateRef.status === 'idle') {
                setApprovalStatus('payment_mode_credit', 'Sin autorizacion activa.');
            }
            paymentCreditAuthModal.show();
            window.setTimeout(() => {
                focusInput(findApprovalElements('payment_mode_credit').password);
            }, 120);
        };
        const openCreditLoadAuthModal = (creditId, branchIdOverride = null) => {
            if (!(creditLoadAuthModalEl instanceof HTMLElement) || !creditLoadAuthModal) {
                notify('warning', 'La ventana de autorizacion para cargar credito no esta disponible.');
                return;
            }
            const shouldReturnToDrafts = Boolean(state.pendingCreditLoad?.returnToDrafts)
                || Boolean(draftModalEl instanceof HTMLElement && draftModalEl.classList.contains('show'));
            state.pendingCreditLoad = {
                creditId: Number(creditId || 0) || 0,
                branchId: Number(branchIdOverride || ui.branch?.value || 0) || 0,
                returnToDrafts: shouldReturnToDrafts,
            };
            state.draftModalTab = 'credits';
            const stateRef = ensureApprovalState('credit_account_load');
            if (stateRef.status === 'idle') {
                setApprovalStatus('credit_account_load', 'Sin autorizacion activa.');
            }
            const showAuthModal = () => {
                creditLoadAuthModal.show();
                window.setTimeout(() => {
                    focusInput(findApprovalElements('credit_account_load').password);
                }, 120);
            };
            if (draftModalEl instanceof HTMLElement && draftModalEl.classList.contains('show') && draftModal) {
                draftModalEl.addEventListener('hidden.bs.modal', showAuthModal, { once: true });
                draftModal.hide();
                return;
            }
            showAuthModal();
        };
        const continueCreditLoadApproval = async () => {
            const creditId = Number(state.pendingCreditLoad?.creditId || 0);
            const branchId = Number(state.pendingCreditLoad?.branchId || ui.branch?.value || 0);
            const payload = buildCreditLoadApprovalPayload(creditId, branchId);
            const authorization = resolveApprovalSubmission(
                'credit_account_load',
                payload,
                findApprovalElements('credit_account_load').password
            );
            if (authorization.approval_request_id || authorization.admin_password) {
                void loadCreditById(creditId, branchId, authorization);
                return;
            }
            setApprovalStatus(
                'credit_account_load',
                'Debes ingresar la clave admin o solicitar aprobacion remota para cargar la cuenta a credito.',
                'is-warning'
            );
            focusInput(findApprovalElements('credit_account_load').password);
        };
        const openCashOpenAuthModal = () => {
            if (!(cashOpenAuthModalEl instanceof HTMLElement) || !cashOpenAuthModal) {
                notify('warning', 'La ventana de autorizacion para abrir caja no esta disponible.');
                return;
            }
            const stateRef = ensureApprovalState('cash_open');
            if (stateRef.status === 'idle') {
                setApprovalStatus('cash_open', 'Sin autorizacion activa.');
            }
            cashOpenAuthModal.show();
            window.setTimeout(() => {
                focusInput(findApprovalElements('cash_open').password);
            }, 120);
        };
        const continueCashOpenApproval = async () => {
            const payload = buildCashOpenApprovalPayload();
            const authorization = resolveApprovalSubmission(
                'cash_open',
                payload,
                findApprovalElements('cash_open').password
            );
            if (authorization.approval_request_id) {
                cashOpenAuthModal?.hide();
                void openCash();
                return;
            }
            if (authorization.admin_password) {
                await requestCashOpenApproval(authorization.admin_password);
                return;
            }
            setApprovalStatus(
                'cash_open',
                'Debes ingresar la clave admin o solicitar aprobacion remota para abrir la caja.',
                'is-warning'
            );
            focusInput(findApprovalElements('cash_open').password);
        };
        const continuePaymentCreditApproval = async () => {
            const payload = buildCreditApprovalPayload();
            const authorization = resolveApprovalSubmission(
                'payment_mode_credit',
                payload,
                findApprovalElements('payment_mode_credit').password
            );
            if (authorization.approval_request_id) {
                paymentCreditAuthModal?.hide();
                setPaymentMode('credito', { keepApprovalState: true });
                return;
            }
            if (authorization.admin_password) {
                await requestPaymentCreditApproval(authorization.admin_password);
                return;
            }
            setApprovalStatus(
                'payment_mode_credit',
                'Debes ingresar la clave admin o solicitar aprobacion remota para habilitar credito.',
                'is-warning'
            );
            focusInput(findApprovalElements('payment_mode_credit').password);
        };
        const openQuickProductAuthModal = () => {
            if (!(quickProductAuthModalEl instanceof HTMLElement) || !quickProductAuthModal) {
                notify('warning', 'La ventana de autorizacion para producto rapido no esta disponible.');
                return;
            }
            const stateRef = ensureApprovalState('quick_product');
            if (stateRef.status === 'idle') {
                setApprovalStatus('quick_product', 'Sin autorizacion activa.');
            }
            quickProductAuthModal.show();
            window.setTimeout(() => {
                focusInput(findApprovalElements('quick_product').password);
            }, 120);
        };
        const continueQuickProductApproval = async () => {
            const payload = buildQuickProductApprovalPayload();
            const authorization = resolveApprovalSubmission(
                'quick_product',
                payload,
                findApprovalElements('quick_product').password
            );
            if (authorization.approval_request_id) {
                quickProductAuthModal?.hide();
                void saveQuickProduct();
                return;
            }
            if (authorization.admin_password) {
                await requestQuickProductApproval(authorization.admin_password);
                return;
            }
            setApprovalStatus(
                'quick_product',
                'Debes ingresar la clave admin o solicitar aprobacion remota para crear el producto.',
                'is-warning'
            );
            focusInput(findApprovalElements('quick_product').password);
        };
        const openQuickStockAuthModal = () => {
            if (!(quickStockAuthModalEl instanceof HTMLElement) || !quickStockAuthModal) {
                notify('warning', 'La ventana de autorizacion para stock rapido no esta disponible.');
                return;
            }
            const stateRef = ensureApprovalState('quick_stock');
            if (stateRef.status === 'idle') {
                setApprovalStatus('quick_stock', 'Sin autorizacion activa.');
            }
            quickStockAuthModal.show();
            window.setTimeout(() => {
                focusInput(findApprovalElements('quick_stock').password);
            }, 120);
        };
        const continueQuickStockApproval = async () => {
            const payload = buildQuickStockApprovalPayload();
            const authorization = resolveApprovalSubmission(
                'quick_stock',
                payload,
                findApprovalElements('quick_stock').password
            );
            if (authorization.approval_request_id) {
                quickStockAuthModal?.hide();
                void saveQuickStock();
                return;
            }
            if (authorization.admin_password) {
                await requestQuickStockApproval(authorization.admin_password);
                return;
            }
            setApprovalStatus(
                'quick_stock',
                'Debes ingresar la clave admin o solicitar aprobacion remota para guardar el ajuste.',
                'is-warning'
            );
            focusInput(findApprovalElements('quick_stock').password);
        };
        const handlePaymentModeSelection = (mode) => {
            const normalizedMode = normalizePaymentMode(mode);
            if (normalizedMode === 'contado') {
                setPaymentMode('contado');
                return;
            }
            if (state.isAdminPos) {
                setPaymentMode('credito', { keepApprovalState: true });
                return;
            }

            const approvalPayload = buildCreditApprovalPayload();
            const approvalSubmission = resolveApprovalSubmission(
                'payment_mode_credit',
                approvalPayload,
                findApprovalElements('payment_mode_credit').password
            );
            if (approvalSubmission.approval_request_id) {
                setPaymentMode('credito', { keepApprovalState: true });
                return;
            }
            if (approvalSubmission.admin_password) {
                void requestPaymentCreditApproval(approvalSubmission.admin_password);
                return;
            }
            openPaymentCreditAuthModal();
        };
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
        const resolveActiveCreditPayments = () => {
            const rows = Array.isArray(state.activeCredit?.abonos) ? state.activeCredit.abonos : [];
            return rows
                .filter((row) => row && typeof row === 'object')
                .map((row) => {
                    const amount = toNumber(row?.monto || 0, 0);
                    const currency = normalizeCurrency(row?.moneda || 'VES');
                    const method = trimText(row?.metodo || 'Metodo no indicado') || 'Metodo no indicado';
                    const usdEq = toNumber(row?.monto_usd_equivalente || 0, 0);
                    const vesEq = toNumber(row?.monto_ves || 0, 0);
                    const fechaLabel = trimText(row?.fecha_label || '');
                    const usuario = trimText(row?.usuario || '') || 'Sistema';
                    const referencia = trimText(row?.referencia || '');
                    return {
                        id: Number(row?.id || 0),
                        metodo: method,
                        moneda: currency,
                        monto: Number(formatDecimal(amount, 2, false)),
                        montoLabel: `${currency} ${formatDecimal(amount, 2, true)}`,
                        montoUsdEquivalente: Number(formatDecimal(usdEq, 2, false)),
                        montoUsdEquivalenteLabel: formatDecimal(usdEq, 2, true),
                        montoVesEquivalenteLabel: formatDecimal(vesEq, 2, true),
                        fechaLabel: fechaLabel !== '' ? fechaLabel : 'Sin fecha',
                        usuario,
                        referencia: referencia !== '' ? referencia : null,
                    };
                });
        };
        const resolveCreditCustomerPhone = (credit) => {
            const source = credit && typeof credit === 'object' ? credit : {};
            const direct = trimText(source?.cliente_telefono || source?.telefono || '');
            if (direct !== '') return direct;
            const customerId = Number(source?.cliente_id || 0);
            if (customerId > 0) {
                const selected = findCustomerById(customerId);
                const fromCustomer = trimText(selected?.telefono || '');
                if (fromCustomer !== '') return fromCustomer;
            }
            return '';
        };
        const buildCreditCollectionWhatsappMessage = (creditInput) => {
            const credit = creditInput && typeof creditInput === 'object' ? creditInput : {};
            const customer = trimText(credit?.cliente_label || credit?.cliente_nombre || 'Cliente');
            const equipo = trimText(getCurrentPosEquipoLabel());
            const doc = trimText(credit?.documento_numero || '');
            const saldoUsd = formatDecimal(toNumber(credit?.saldo_usd || 0, 0), 2, true);
            const saldoVes = formatDecimal(resolveActiveCreditTargetVes(), 2, true);
            const docLabel = doc !== '' ? doc : `Credito #${Number(state.activeCreditId || 0)}`;
            return [
                `Hola ${customer}, un gusto saludarte.`,
                `Te contactamos desde ${equipo !== '' ? equipo : 'nuestra caja POS'} por la cuenta a credito ${docLabel}.`,
                `Saldo pendiente al dia de hoy: USD ${saldoUsd} (referencial VES ${saldoVes}).`,
                'Cuando gustes puedes confirmar por este medio para coordinar tu abono.',
                'Muchas gracias.',
            ].join(' ');
        };
        const buildCreditCollectionWhatsappLink = (creditInput) => {
            const phone = resolveCreditCustomerPhone(creditInput);
            if (phone === '') return '';
            return buildWhatsappUrl(phone, buildCreditCollectionWhatsappMessage(creditInput));
        };
        const renderCreditPaymentsModal = () => {
            if (!(ui.creditPaymentsList instanceof HTMLElement)) return;
            const credit = state.activeCredit && typeof state.activeCredit === 'object' ? state.activeCredit : null;
            const creditId = Number(state.activeCreditId || credit?.id || 0);
            const creditDoc = trimText(credit?.documento_numero || '');
            const customer = trimText(credit?.cliente_label || credit?.cliente_nombre || 'Cliente no disponible') || 'Cliente no disponible';
            const rows = resolveActiveCreditPayments();

            if (ui.creditPaymentsSummary instanceof HTMLElement) {
                if (creditId > 0) {
                    const totalUsd = formatDecimal(rows.reduce((sum, row) => sum + toNumber(row.montoUsdEquivalente, 0), 0), 2, true);
                    const docLabel = creditDoc !== '' ? creditDoc : `Credito #${creditId}`;
                    ui.creditPaymentsSummary.textContent = `${docLabel} · ${customer} · ${rows.length} abonos · USD ${totalUsd}`;
                } else {
                    ui.creditPaymentsSummary.textContent = 'Sin cuenta seleccionada.';
                }
            }

            if (rows.length <= 0) {
                ui.creditPaymentsList.innerHTML = '<div class="ventas-pos-empty">No hay abonos registrados para esta cuenta.</div>';
                return;
            }

            ui.creditPaymentsList.innerHTML = rows.map((row) => {
                const referenceMarkup = row.referencia
                    ? `<span class="ventas-pos-credit-payments-chip"><i class="bi bi-upc-scan" aria-hidden="true"></i> Ref: ${e(row.referencia)}</span>`
                    : '';
                return `
                    <article class="ventas-pos-credit-payment-card" data-credit-abono-id="${Number(row.id || 0)}">
                        <div class="ventas-pos-credit-payment-head">
                            <strong>${e(row.metodo)}</strong>
                            <span>${e(row.montoLabel)}</span>
                        </div>
                        <div class="ventas-pos-credit-payments-inline">
                            <span class="ventas-pos-credit-payments-chip"><i class="bi bi-currency-dollar" aria-hidden="true"></i> USD ${e(row.montoUsdEquivalenteLabel)}</span>
                            <span class="ventas-pos-credit-payments-chip"><i class="bi bi-cash" aria-hidden="true"></i> VES ${e(row.montoVesEquivalenteLabel)}</span>
                            <span class="ventas-pos-credit-payments-chip"><i class="bi bi-clock-history" aria-hidden="true"></i> ${e(row.fechaLabel)}</span>
                            <span class="ventas-pos-credit-payments-chip"><i class="bi bi-person-badge" aria-hidden="true"></i> ${e(row.usuario)}</span>
                            ${referenceMarkup}
                        </div>
                    </article>
                `;
            }).join('');
        };
        const updatePaymentContextUi = () => {
            const creditAbono = isCreditAbonoContext();
            const creditSale = isCreditSaleMode();
            const readOnlyWebOrder = !creditAbono && !creditSale && isReadOnlyWebOrderContext();
            const webCartPaymentReport = !creditAbono && !creditSale
                ? resolveActiveWebCartPaymentReport()
                : null;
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
            if (ui.paymentSectionNote instanceof HTMLElement) {
                if (creditAbono) {
                    ui.paymentSectionNote.textContent = 'Registra uno o varios abonos hasta cubrir el saldo de la cuenta.';
                } else if (creditSale) {
                    ui.paymentSectionNote.textContent = 'Agrega el abono inicial. El resto quedara pendiente en USD.';
                } else if (webCartPaymentReport) {
                    ui.paymentSectionNote.textContent = 'El cliente ya reporto el pago online. Verifica la referencia y registra ese cobro antes de emitir.';
                } else if (readOnlyWebOrder) {
                    ui.paymentSectionNote.textContent = 'Pedido online cargado solo para cobro. No puedes editar items ni cliente en esta caja.';
                } else {
                    ui.paymentSectionNote.textContent = 'Agrega uno o varios pagos en el orden en que los recibes.';
                }
            }
            if (ui.paymentConfirmLabel instanceof HTMLElement) {
                ui.paymentConfirmLabel.textContent = creditAbono ? 'Registrar abono' : 'Cobrar y emitir';
            }
            if (ui.paymentModeRow instanceof HTMLElement) {
                ui.paymentModeRow.hidden = creditAbono;
            }
            if (ui.paymentMode instanceof HTMLElement && !creditAbono) {
                ui.paymentModeButtons.forEach((button) => {
                    if (!(button instanceof HTMLButtonElement)) return;
                    const active = normalizePaymentMode(button.dataset.mode || 'contado') === normalizePaymentMode(state.paymentMode);
                    button.classList.toggle('is-active', active);
                    button.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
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
            if (ui.paymentHeroNote instanceof HTMLElement) {
                if (creditAbono) {
                    ui.paymentHeroNote.textContent = 'Puedes saldar la cuenta completa o registrar abonos parciales desde el movil.';
                } else if (creditSale) {
                    ui.paymentHeroNote.textContent = 'Esta venta quedara a credito: registra solo el abono inicial y deja saldo pendiente.';
                } else if (webCartPaymentReport) {
                    ui.paymentHeroNote.textContent = webCartPaymentReport.summary;
                } else if (readOnlyWebOrder) {
                    ui.paymentHeroNote.textContent = readOnlyWebOrderMessage();
                } else {
                    ui.paymentHeroNote.textContent = 'Puedes mezclar pagos o cubrir todo el pendiente con una sola forma.';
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
            if (ui.creditPaymentsOpen instanceof HTMLButtonElement) {
                ui.creditPaymentsOpen.disabled = !creditAbono;
                ui.creditPaymentsOpen.setAttribute('aria-disabled', ui.creditPaymentsOpen.disabled ? 'true' : 'false');
            }
            if (ui.creditWhatsappOpen instanceof HTMLAnchorElement) {
                const whatsappUrl = creditAbono
                    ? buildCreditCollectionWhatsappLink(state.activeCredit)
                    : '';
                const enabled = creditAbono && whatsappUrl !== '';
                ui.creditWhatsappOpen.classList.toggle('is-disabled', !enabled);
                ui.creditWhatsappOpen.setAttribute('aria-disabled', enabled ? 'false' : 'true');
                ui.creditWhatsappOpen.setAttribute(
                    'title',
                    enabled ? 'Enviar gestion de cobro por WhatsApp' : 'Cliente sin telefono WhatsApp registrado'
                );
                ui.creditWhatsappOpen.href = enabled ? whatsappUrl : '#';
            }
            if (creditPaymentsModalEl instanceof HTMLElement && creditPaymentsModalEl.classList.contains('show')) {
                renderCreditPaymentsModal();
            }
            if (ui.changeBox instanceof HTMLElement) {
                ui.changeBox.hidden = creditAbono || creditSale || (state.totals.change_due <= 0 && state.changes.length === 0);
            }
            syncPaymentActionState();
            syncPaymentEquivalentHint();
            syncWebCartPaymentAlert();
            syncReadOnlyWebOrderUi();
        };
        const resolvePaymentActionState = () => {
            const totals = state.totals && typeof state.totals === 'object' ? state.totals : {};
            const creditAbono = isCreditAbonoContext();
            const creditSale = isCreditSaleMode();
            const paid = Math.max(0, toNumber(totals.paid || 0, 0));
            const pending = Math.max(0, toNumber(totals.pending || 0, 0));
            const changeDue = Math.max(0, toNumber(totals.change_due || 0, 0));
            const changePending = Math.max(0, toNumber(totals.change_pending || 0, 0));
            const changeOverAssigned = Math.max(0, toNumber(totals.change_over_assigned || 0, 0));
            const paymentTarget = Math.max(0, toNumber(totals.payment_target || totals.total || 0, 0));
            const excessPaid = Math.max(0, toNumber(totals.excess_paid || 0, 0));
            const creditToleranceVes = resolveCreditVesTolerance();
            const requiresCashSession = currentEquipoUsesCashRegister() && saleHasCashMovements();

            let ready = false;
            let reason = '';

            if (!creditAbono && !state.cart.size) {
                reason = 'Agrega productos al ticket antes de cobrar.';
            } else if (requiresCashSession && !state.cash?.abierta && !currentEquipoAutoOpenCash()) {
                reason = 'Debes abrir caja antes de registrar pagos o cambio en efectivo.';
            } else if (creditAbono) {
                if (!state.payments.length || paid <= 0.009) {
                    reason = 'Debes registrar al menos un abono.';
                } else if (state.changes.length > 0) {
                    reason = 'Los abonos de credito no admiten cambio.';
                } else if (excessPaid > creditToleranceVes) {
                    reason = 'El abono excede el saldo disponible.';
                } else {
                    ready = true;
                }
            } else if (creditSale) {
                if (!state.payments.length || paid <= 0.009) {
                    reason = 'Debes registrar el abono inicial.';
                } else if (state.changes.length > 0 || toNumber(totals.change_assigned || 0, 0) > 0.009) {
                    reason = 'La venta a credito no admite cambio.';
                } else if (paid >= Math.max(0, paymentTarget - 0.009)) {
                    reason = 'Usa contado si vas a cobrar el total.';
                } else {
                    ready = true;
                }
            } else if (!state.payments.length) {
                reason = 'Debes registrar pagos para emitir.';
            } else if (pending > 0.009) {
                reason = 'Falta cubrir el ticket.';
            } else if (changePending > 0.009) {
                reason = 'Falta asignar el cambio.';
            } else if (changeOverAssigned > 0.009) {
                reason = 'El cambio asignado excede el cambio real.';
            } else {
                ready = true;
            }

            let paymentAddDisabled = Boolean(state.loading);
            let paymentAddTitle = state.loading ? 'Procesando...' : 'Agregar pago';
            if (!paymentAddDisabled) {
                if (creditAbono && paymentTarget > 0 && paid >= Math.max(0, paymentTarget - creditToleranceVes)) {
                    paymentAddDisabled = true;
                    paymentAddTitle = 'El saldo ya esta cubierto.';
                } else if (creditSale && paid >= Math.max(0, paymentTarget - 0.009)) {
                    paymentAddDisabled = true;
                    paymentAddTitle = 'Usa contado si deseas cobrar el total.';
                } else if (!creditAbono && pending <= 0.009) {
                    paymentAddDisabled = true;
                    paymentAddTitle = 'El ticket ya esta cubierto.';
                }
            }

            let changeAddDisabled = Boolean(state.loading);
            let changeAddTitle = state.loading ? 'Procesando...' : 'Asignar cambio';
            if (!changeAddDisabled) {
                if (creditAbono || creditSale) {
                    changeAddDisabled = true;
                    changeAddTitle = 'El cambio no aplica en modo credito.';
                } else if (changeOverAssigned > 0.009) {
                    changeAddDisabled = true;
                    changeAddTitle = 'El cambio asignado excede el cambio real.';
                } else if (changeDue <= 0.009) {
                    changeAddDisabled = true;
                    changeAddTitle = 'Esta venta no genera cambio.';
                } else if (changePending <= 0.009) {
                    changeAddDisabled = true;
                    changeAddTitle = 'El cambio ya esta completo.';
                }
            }

            const confirmTitle = ready
                ? (creditAbono
                    ? 'El abono esta listo para registrarse.'
                    : (creditSale
                        ? 'El credito esta listo para emitirse.'
                        : 'El pago y el cambio estan completos.'))
                : reason;

            return {
                ready,
                confirmTitle,
                paymentAddDisabled,
                paymentAddTitle,
                changeAddDisabled,
                changeAddTitle,
            };
        };
        const syncPaymentActionState = () => {
            const actionState = resolvePaymentActionState();

            if (ui.paymentConfirm instanceof HTMLButtonElement) {
                ui.paymentConfirm.classList.toggle('is-ready', actionState.ready);
                ui.paymentConfirm.classList.toggle('is-blocked', !actionState.ready);
                ui.paymentConfirm.dataset.paymentReady = actionState.ready ? '1' : '0';
                setShortcutTitle(ui.paymentConfirm, actionState.confirmTitle, 'payment_confirm');
            }

            if (ui.paymentConfirmLed instanceof HTMLElement) {
                ui.paymentConfirmLed.classList.toggle('is-ready', actionState.ready);
                ui.paymentConfirmLed.classList.toggle('is-blocked', !actionState.ready);
            }

            if (ui.paymentAdd instanceof HTMLButtonElement) {
                ui.paymentAdd.disabled = actionState.paymentAddDisabled;
                setShortcutTitle(ui.paymentAdd, actionState.paymentAddTitle, 'payment_add');
                ui.paymentAdd.setAttribute('aria-disabled', actionState.paymentAddDisabled ? 'true' : 'false');
            }

            if (ui.changeAdd instanceof HTMLButtonElement) {
                ui.changeAdd.disabled = actionState.changeAddDisabled;
                setShortcutTitle(ui.changeAdd, actionState.changeAddTitle, 'change_add');
                ui.changeAdd.setAttribute('aria-disabled', actionState.changeAddDisabled ? 'true' : 'false');
            }
        };
        const clearCreditContext = (options = {}) => {
            const keepPaymentMode = Boolean(options?.keepPaymentMode);
            const keepCustomer = Boolean(options?.keepCustomer);
            const releaseRemote = options?.releaseRemote !== false;
            const silentRelease = options?.silentRelease !== false;
            const skipRemoteRelease = Boolean(options?.skipRemoteRelease);
            const resetTicket = Boolean(options?.resetTicket);
            creditPaymentsModal?.hide();
            const creditIdToRelease = Number(state.activeCreditId || 0);
            const branchForRelease = Number(options?.branchId || state.activeCredit?.sucursal_id || 0);
            state.activeCreditId = null;
            state.activeCredit = null;
            state.loadingCreditId = null;
            state.paymentContext = 'sale';
            state.disableReservationSync = false;
            if (resetTicket) {
                state.cart = new Map();
                state.payments = [];
                state.changes = [];
                resetPaymentEntryFields();
                state.activeDraftId = null;
                state.saleMeta.documento_numero = null;
                state.saleMeta.fecha_input = null;
                clearWebCartContext(false);
            }
            if (!keepPaymentMode) {
                state.paymentMode = 'contado';
            }
            if (!keepCustomer && Number(state.activeDraftId || 0) <= 0 && Number(state.activeWebCartId || 0) <= 0) {
                setSelectedCustomer(null);
            }
            syncDraftPill();
            updatePaymentContextUi();
            if (resetTicket) {
                renderCart();
                renderProducts();
                renderPayments();
                recalcTotals();
                clearTicketBackup();
            }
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

        const isCashOpenAmountField = (node) => (
            node instanceof HTMLInputElement
            && node.classList.contains('js-pos-cash-open-row-amount')
        );

        const readCashOpenAmountCents = (node) => {
            if (!isCashOpenAmountField(node)) return 0;
            const fromDataset = Number.parseInt(String(node.dataset.cents || '').trim(), 10);
            if (Number.isFinite(fromDataset) && fromDataset >= 0) {
                return fromDataset;
            }
            const digits = String(node.value || '').replace(/\D/g, '');
            if (digits === '') return 0;
            const parsed = Number.parseInt(digits, 10);
            return Number.isFinite(parsed) && parsed > 0 ? parsed : 0;
        };

        const writeCashOpenAmountCents = (node, cents, { emitInput = false } = {}) => {
            if (!isCashOpenAmountField(node)) return;
            const normalized = Math.max(0, Number.parseInt(String(cents || 0), 10) || 0);
            const safeCents = Math.min(999999999, normalized);
            node.dataset.cents = String(safeCents);
            node.value = formatDecimal(safeCents / 100, 2, true);
            if (emitInput) {
                node.dispatchEvent(new Event('input', { bubbles: true }));
            }
        };

        const pushCashOpenAmountDigit = (node, digit) => {
            if (!isCashOpenAmountField(node)) return;
            const nextDigit = Number.parseInt(String(digit || '').trim(), 10);
            if (!Number.isFinite(nextDigit) || nextDigit < 0 || nextDigit > 9) return;
            const current = readCashOpenAmountCents(node);
            const next = Math.min(999999999, (current * 10) + nextDigit);
            writeCashOpenAmountCents(node, next);
        };

        const popCashOpenAmountDigit = (node) => {
            if (!isCashOpenAmountField(node)) return;
            const current = readCashOpenAmountCents(node);
            const next = Math.floor(current / 10);
            writeCashOpenAmountCents(node, next);
        };

        const normalizeCashOpenAmountField = (node) => {
            if (!isCashOpenAmountField(node)) return;
            writeCashOpenAmountCents(node, readCashOpenAmountCents(node));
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
                                type="text"
                                inputmode="decimal"
                                autocomplete="off"
                                class="form-control text-end js-pos-cash-open-row-amount"
                                data-method-id="${e(String(method.id || 0))}"
                                data-pos-vk-layout="numeric"
                                data-cents="0"
                                value="0,00"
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
                    const rawAmount = isCashOpenAmountField(node)
                        ? readCashOpenAmountCents(node) / 100
                        : Math.max(0, toNumber(node.value || 0, 0));
                    const amount = Number(formatDecimal(rawAmount, 2, false));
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
            syncPaymentActionState();
            syncReadOnlyWebOrderUi();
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

        const nonBlockingModalIds = new Set(['posCustomerListModal', 'posDraftModal']);
        const hasBlockingModalVisible = () => Array.from(document.querySelectorAll('.modal.show')).some((modal) => {
            if (!(modal instanceof HTMLElement)) return false;
            return !nonBlockingModalIds.has(String(modal.id || '').trim());
        });
        const cleanupNonBlockingModalState = () => {
            if (hasBlockingModalVisible()) return;
            document.querySelectorAll('.modal-backdrop').forEach((backdrop) => {
                if (backdrop instanceof HTMLElement) {
                    backdrop.remove();
                }
            });
            document.body.classList.remove('modal-open');
            document.body.style.removeProperty('overflow');
            document.body.style.removeProperty('padding-right');
        };

        const buildSalePrintUrl = (saleId) => String(urls.printTemplate || '').replace('__id__', encodeURIComponent(String(saleId)));

        const syncLastPrintedSaleButton = () => {
            if (!(ui.reprintLast instanceof HTMLButtonElement)) {
                return;
            }

            const saleId = Number(state.lastPrintedSale?.id || 0);
            const label = String(state.lastPrintedSale?.documento_numero || '').trim();
            ui.reprintLast.disabled = state.loading || saleId <= 0;
            setShortcutTitle(
                ui.reprintLast,
                saleId > 0 ? `Reimprimir ${label || `venta #${saleId}`}` : 'Reimprimir ultima venta',
                'reprint_last'
            );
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
                return false;
            }

            const message = String(printing.message || fallbackMessage).trim();
            if (printing.requires_client && printing.url) {
                launchBrowserPrintFrame(String(printing.url), `pos-sale-print-${Number(printing.sale_id || Date.now())}`);
                if (message) {
                    notify('info', message);
                }
                return true;
            }

            if (printing.ok && printing.attempted) {
                if (message) {
                    notify('success', message);
                }
                return true;
            }

            if (printing.attempted || printing.available) {
                notify('warning', message || fallbackMessage);
                return true;
            }

            return false;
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

                if (handlePrintingResult(printing, 'No se pudo reimprimir la venta.')) {
                    return;
                }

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
        const syncCustomerDocumentInputUi = () => {
            const type = normalizeCustomerDocumentType(customerForm.documentType?.value || 'cedula_v');
            if (customerForm.documentType instanceof HTMLSelectElement) {
                customerForm.documentType.value = type;
            }
            if (customerForm.rif instanceof HTMLInputElement) {
                customerForm.rif.placeholder = customerDocumentPlaceholderByType(type);
                customerForm.rif.maxLength = type.startsWith('rif_') ? 10 : 9;
            }
        };
        const resetCustomerFormDefaults = () => {
            syncCustomerDocumentInputUi();
            if (customerForm.phoneCountry instanceof HTMLInputElement) {
                customerForm.phoneCountry.value = defaultPhoneCountryCode;
            }
            if (Number(state.customerEditingId || 0) <= 0) {
                setCustomerFormMode('create');
            }
        };
        const setCustomerFormMode = (mode = 'create') => {
            const editMode = mode === 'edit' && Number(state.customerEditingId || 0) > 0;
            if (customerForm.form instanceof HTMLFormElement) {
                customerForm.form.dataset.mode = editMode ? 'edit' : 'create';
            }
            if (customerForm.title instanceof HTMLElement) {
                customerForm.title.textContent = editMode ? 'Editar cliente' : 'Registrar cliente rapido';
            }
            if (customerForm.submit instanceof HTMLButtonElement) {
                customerForm.submit.title = editMode ? 'Guardar cambios del cliente' : 'Guardar cliente';
                customerForm.submit.setAttribute('aria-label', editMode ? 'Guardar cambios del cliente' : 'Guardar cliente');
            }
            if (customerForm.submitIcon instanceof HTMLElement) {
                customerForm.submitIcon.className = editMode ? 'bi bi-pencil-square js-pos-customer-submit-icon' : 'bi bi-check2-circle js-pos-customer-submit-icon';
            }
        };
        const openCustomerCreateModal = () => {
            state.customerEditingId = 0;
            state.pendingCustomerEditId = 0;
            clearCustomerErrors();
            if (customerForm.form instanceof HTMLFormElement) {
                customerForm.form.reset();
            }
            if (customerForm.documentType instanceof HTMLSelectElement) {
                customerForm.documentType.value = 'cedula_v';
            }
            resetCustomerFormDefaults();
            setCustomerFormMode('create');
            customerModal?.show();
        };
        const fillCustomerFormFromRow = (row) => {
            if (!(row && typeof row === 'object')) return;
            clearCustomerErrors();
            if (customerForm.form instanceof HTMLFormElement) {
                customerForm.form.reset();
            }
            const parsedDocument = parseCustomerDocumentForForm(row.rif);
            if (customerForm.documentType instanceof HTMLSelectElement) {
                customerForm.documentType.value = parsedDocument.type;
            }
            syncCustomerDocumentInputUi();
            if (customerForm.rif instanceof HTMLInputElement) {
                customerForm.rif.value = parsedDocument.digits;
            }
            if (customerForm.name instanceof HTMLInputElement) {
                customerForm.name.value = String(row.razon_social || '').trim();
            }
            if (customerForm.email instanceof HTMLInputElement) {
                customerForm.email.value = String(row.email || '').trim();
            }
            const parsedPhone = splitWhatsappPhoneForForm(row.telefono);
            if (customerForm.phoneCountry instanceof HTMLInputElement) {
                customerForm.phoneCountry.value = normalizePhoneCountryCode(parsedPhone.countryCode, defaultPhoneCountryCode);
            }
            if (customerForm.phone instanceof HTMLInputElement) {
                customerForm.phone.value = normalizeDigits(parsedPhone.localNumber).slice(0, 15);
            }
            if (customerForm.address instanceof HTMLInputElement) {
                customerForm.address.value = customerAddressValue(row);
            }
            setCustomerFormMode('edit');
        };
        const buildCustomerEditApprovalPayload = (customerId = null) => {
            const id = Number(customerId || state.pendingCustomerEditId || state.customerEditingId || 0);
            return {
                customer_id: id > 0 ? id : null,
            };
        };
        const canEditCustomerWithApproval = (customerId) => {
            if (state.isPrivilegedPos) return true;
            const payload = buildCustomerEditApprovalPayload(customerId);
            if (Number(payload.customer_id || 0) <= 0) return false;
            const authorization = resolveApprovalSubmission('customer_edit', payload, null);
            return Number(authorization.approval_request_id || 0) > 0;
        };
        const renderCustomerEditAccessTarget = () => {
            if (!(customerEditAccessUi.target instanceof HTMLElement)) return;
            const payload = buildCustomerEditApprovalPayload();
            const customerId = Number(payload.customer_id || 0);
            if (customerId <= 0) {
                customerEditAccessUi.target.textContent = 'Selecciona un cliente valido para continuar.';
                return;
            }
            const row = findCustomerById(customerId);
            const parts = [
                row ? customerDocumentLabel(row) : '',
                row ? customerNameLabel(row) : '',
            ].filter((value) => value !== '');
            customerEditAccessUi.target.textContent = parts.length > 0
                ? `Cliente: ${parts.join(' | ')}`
                : `Cliente ID: ${customerId}`;
        };
        const openCustomerModalForEdit = (customerId) => {
            const id = Number(customerId || 0);
            if (id <= 0) {
                notify('warning', 'Selecciona un cliente valido para editar.');
                return false;
            }
            const row = findCustomerById(id);
            if (!row) {
                notify('warning', 'No se encontro el cliente seleccionado.');
                return false;
            }
            state.pendingCustomerEditId = id;
            state.customerEditingId = id;
            fillCustomerFormFromRow(row);
            if (customerEditAccessUi.password instanceof HTMLInputElement) {
                customerEditAccessUi.password.value = '';
            }
            customerEditAccessModal?.hide();
            customerListModal?.hide();
            customerModal?.show();
            return true;
        };
        const requestCustomerEditApproval = async (adminPassword = '') => {
            const payload = buildCustomerEditApprovalPayload();
            const customerId = Number(payload.customer_id || 0);
            if (customerId <= 0) {
                notify('warning', 'Selecciona un cliente valido para solicitar autorizacion.');
                return;
            }
            const row = findCustomerById(customerId);
            const targetLabel = row
                ? (customerDocumentLabel(row) !== 'Documento no registrado'
                    ? customerDocumentLabel(row)
                    : customerNameLabel(row))
                : `#${customerId}`;
            await requestRemoteApproval({
                actionKey: 'customer_edit',
                title: 'Editar cliente',
                summary: `Autorizar edicion del cliente ${targetLabel}.`,
                payload,
                contextKey: `customer_edit:${customerId}`,
                targetType: 'cliente',
                targetId: customerId,
                adminPassword,
                currentSignature: () => stableSerialize(payload),
                onApproved: () => {
                    notify('success', adminPassword !== ''
                        ? 'Edicion de cliente autorizada con clave admin.'
                        : 'Edicion de cliente aprobada remotamente.');
                    openCustomerModalForEdit(customerId);
                },
            });
        };
        const openCustomerEditAccessFlow = (customerId) => {
            const id = Number(customerId || 0);
            if (id <= 0) {
                notify('warning', 'Selecciona un cliente valido para editar.');
                return;
            }
            state.pendingCustomerEditId = id;
            if (canEditCustomerWithApproval(id)) {
                openCustomerModalForEdit(id);
                return;
            }
            if (!(customerEditAccessModalEl instanceof HTMLElement) || !customerEditAccessModal) {
                notify('warning', 'La ventana de autorizacion para editar clientes no esta disponible.');
                return;
            }
            const stateRef = ensureApprovalState('customer_edit');
            if (stateRef.status === 'idle') {
                setApprovalStatus('customer_edit', 'Sin autorizacion activa.');
            }
            const showAccessModal = () => {
                renderCustomerEditAccessTarget();
                customerEditAccessModal.show();
                window.setTimeout(() => focusInput(customerEditAccessUi.password), 120);
            };
            if (customerListModalEl instanceof HTMLElement && customerListModalEl.classList.contains('show') && customerListModal) {
                customerListModalEl.addEventListener('hidden.bs.modal', showAccessModal, { once: true });
                customerListModal.hide();
                return;
            }
            showAccessModal();
        };
        const continueCustomerEditAccess = async () => {
            const payload = buildCustomerEditApprovalPayload();
            const customerId = Number(payload.customer_id || 0);
            if (customerId <= 0) {
                notify('warning', 'Selecciona un cliente valido para editar.');
                return;
            }
            if (canEditCustomerWithApproval(customerId)) {
                openCustomerModalForEdit(customerId);
                return;
            }
            const authorization = resolveApprovalSubmission(
                'customer_edit',
                payload,
                customerEditAccessUi.password
            );
            if (authorization.approval_request_id) {
                openCustomerModalForEdit(customerId);
                return;
            }
            if (authorization.admin_password) {
                await requestCustomerEditApproval(authorization.admin_password);
                return;
            }
            setApprovalStatus(
                'customer_edit',
                'Debes ingresar la clave admin o solicitar aprobacion remota para editar clientes.',
                'is-warning'
            );
            focusInput(customerEditAccessUi.password);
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
                const readOnlySuffix = isReadOnlyWebOrderContext() ? ' | Solo cobro' : '';
                ui.draftPillText.textContent = customerName !== ''
                    ? `Carrito web #${activeWebCartId} | ${customerName}${readOnlySuffix}`
                    : `Carrito web #${activeWebCartId}${readOnlySuffix}`;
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
        const canAccessSaleMeta = () => (
            state.isPrivilegedPos
            || hasApprovedApprovalState('sale_meta_access')
        );
        const showSaleMetaModal = () => {
            if (!(saleMetaModalEl instanceof HTMLElement) || !saleMetaModal) {
                notify('warning', 'La ventana de datos de venta no esta disponible.');
                return;
            }
            saleMetaAuthModal?.hide();
            saleMetaModal.show();
            window.setTimeout(() => focusInput(ui.docType), 120);
        };
        const openSaleMetaAccessFlow = () => {
            if (canAccessSaleMeta()) {
                showSaleMetaModal();
                return;
            }
            if (!(saleMetaAuthModalEl instanceof HTMLElement) || !saleMetaAuthModal) {
                notify('warning', 'La ventana de autorizacion de datos de venta no esta disponible.');
                return;
            }
            const stateRef = ensureApprovalState('sale_meta_access');
            if (stateRef.status === 'idle') {
                setApprovalStatus('sale_meta_access', 'Sin autorizacion activa.');
            }
            saleMetaAuthModal.show();
            window.setTimeout(() => focusInput(saleMetaAuthUi.password), 120);
        };
        const continueSaleMetaAccessApproval = async () => {
            if (canAccessSaleMeta()) {
                showSaleMetaModal();
                return;
            }
            const payload = buildSaleMetaApprovalPayload();
            const authorization = resolveApprovalSubmission(
                'sale_meta_access',
                payload,
                saleMetaAuthUi.password
            );
            if (authorization.approval_request_id) {
                showSaleMetaModal();
                return;
            }
            if (authorization.admin_password) {
                await requestSaleMetaAccessApproval(authorization.admin_password);
                return;
            }
            setApprovalStatus(
                'sale_meta_access',
                'Debes ingresar la clave admin o solicitar aprobacion remota para abrir los datos de venta.',
                'is-warning'
            );
            focusInput(saleMetaAuthUi.password);
        };

        const readStoredRemoteEquipoId = () => {
            const id = getCurrentPosEquipoId();
            return id > 0 ? id : null;
        };
        let pendingRatesAutoGuardResolve = null;
        let pendingRatesAutoPairKey = '';
        const showRatesAutoAccessModal = () => {
            if (!(ratesAutoAccessModalEl instanceof HTMLElement) || !ratesAutoAccessModal) {
                return;
            }
            ratesAutoAccessModal.show();
        };
        const syncRatesAutoAccessModalStack = () => {
            if (!(ratesAutoAccessModalEl instanceof HTMLElement)) return;
            const visibleModals = Array.from(document.querySelectorAll('.modal.show'));
            const level = Math.max(1, visibleModals.length);
            const zIndex = 1055 + (level * 20);
            ratesAutoAccessModalEl.style.zIndex = String(zIndex);

            const backdrops = Array.from(document.querySelectorAll('.modal-backdrop'));
            const latestBackdrop = backdrops.length > 0 ? backdrops[backdrops.length - 1] : null;
            if (latestBackdrop instanceof HTMLElement) {
                latestBackdrop.style.zIndex = String(zIndex - 1);
                latestBackdrop.classList.add('modal-stack-rates-auto');
            }
        };
        const resetRatesAutoAccessModalStack = () => {
            if (ratesAutoAccessModalEl instanceof HTMLElement) {
                ratesAutoAccessModalEl.style.removeProperty('z-index');
            }
            document.querySelectorAll('.modal-backdrop.modal-stack-rates-auto').forEach((backdrop) => {
                backdrop.classList.remove('modal-stack-rates-auto');
                if (backdrop instanceof HTMLElement) {
                    backdrop.style.removeProperty('z-index');
                }
            });
        };
        const resolvePendingRatesAutoGuard = (authorization = { allowed: false }) => {
            if (typeof pendingRatesAutoGuardResolve === 'function') {
                const resolve = pendingRatesAutoGuardResolve;
                pendingRatesAutoGuardResolve = null;
                const normalizedPairKey = normalizeQuickRatesPairKey(pendingRatesAutoPairKey);
                const approvedRequestId = Number(authorization?.approval_request_id || 0) || 0;
                pendingRatesAutoPairKey = '';
                if (authorization?.allowed !== false && approvedRequestId > 0) {
                    void resetApprovalState('rates_auto_update', {
                        message: 'Sin autorizacion activa.',
                        clearPassword: false,
                        cancelPending: false,
                    });
                }
                resolve({
                    allowed: authorization?.allowed !== false,
                    pair_key: normalizedPairKey,
                    admin_password: String(authorization?.admin_password || '').trim(),
                    approval_request_id: approvedRequestId,
                });
            }
        };
        const canUseRemoteScannerLink = () => (
            state.isPrivilegedPos
            || hasApprovedApprovalState('remote_scanner_access')
        );
        const showAuthorizedLinkScannerModal = () => {
            if (!(linkScannerModalEl instanceof HTMLElement) || !linkScannerModal) {
                notify('warning', 'La ventana de enlace del escaner remoto no esta disponible.');
                return;
            }
            if (linkScannerModalEl.classList.contains('show')) {
                renderLinkScannerTarget();
                return;
            }
            linkScannerAccessModal?.hide();
            state.remoteLink.authBlocked = false;
            renderLinkScannerTarget();
            linkScannerModal.show();
        };
        const requestRemoteScannerAccessApproval = async (adminPassword = '') => {
            const payload = buildRemoteScannerAccessApprovalPayload();
            await requestRemoteApproval({
                actionKey: 'remote_scanner_access',
                title: 'Enlazar escaner remoto',
                summary: `Autorizar escaner remoto para ${payload.equipo_label || 'el equipo POS actual'}`,
                payload,
                contextKey: `remote_scanner_access:${payload.equipo_id || 0}`,
                targetType: 'pos_equipo',
                targetId: Number(payload.equipo_id || 0) || null,
                adminPassword,
                currentSignature: () => stableSerialize(buildRemoteScannerAccessApprovalPayload()),
                onApproved: () => {
                    notify('success', adminPassword !== ''
                        ? 'Acceso al escaner habilitado con clave admin.'
                        : 'Acceso al escaner aprobado remotamente.');
                    showAuthorizedLinkScannerModal();
                },
            });
        };
        const openLinkScannerAccessFlow = () => {
            if (canUseRemoteScannerLink()) {
                showAuthorizedLinkScannerModal();
                return;
            }
            if (!(linkScannerAccessModalEl instanceof HTMLElement) || !linkScannerAccessModal) {
                notify('warning', 'La ventana de autorizacion del escaner remoto no esta disponible.');
                return;
            }
            const stateRef = ensureApprovalState('remote_scanner_access');
            if (stateRef.status === 'idle') {
                setApprovalStatus('remote_scanner_access', 'Sin autorizacion activa.');
            }
            linkScannerAccessModal.show();
        };
        const continueLinkScannerAccess = async () => {
            if (canUseRemoteScannerLink()) {
                showAuthorizedLinkScannerModal();
                return;
            }
            const payload = buildRemoteScannerAccessApprovalPayload();
            const authorization = resolveApprovalSubmission(
                'remote_scanner_access',
                payload,
                linkScannerAccessUi.password
            );
            if (authorization.approval_request_id) {
                showAuthorizedLinkScannerModal();
                return;
            }
            if (authorization.admin_password) {
                await requestRemoteScannerAccessApproval(authorization.admin_password);
                return;
            }
            setApprovalStatus(
                'remote_scanner_access',
                'Debes ingresar la clave admin o solicitar aprobacion remota para enlazar el escaner.',
                'is-warning'
            );
            focusInput(linkScannerAccessUi.password);
        };
        const openRatesAutoAccessFlow = (pairKey = '') => {
            if (!(ratesAutoAccessModalEl instanceof HTMLElement) || !ratesAutoAccessModal) {
                notify('warning', 'La ventana de autorizacion para actualizar tasas no esta disponible.');
                resolvePendingRatesAutoGuard({ allowed: false });
                return;
            }
            pendingRatesAutoPairKey = normalizeQuickRatesPairKey(pairKey);
            const stateRef = ensureApprovalState('rates_auto_update');
            if (stateRef.status === 'idle') {
                setApprovalStatus('rates_auto_update', 'Sin autorizacion activa.');
            }
            showRatesAutoAccessModal();
        };
        const continueRatesAutoAccess = async () => {
            const pairKey = normalizeQuickRatesPairKey(pendingRatesAutoPairKey);
            const payload = buildRatesAutoApprovalPayload(pairKey);
            const authorization = resolveApprovalSubmission(
                'rates_auto_update',
                payload,
                ratesAutoAccessUi.password
            );
            if (authorization.approval_request_id > 0) {
                ratesAutoAccessModal?.hide();
                resolvePendingRatesAutoGuard({
                    allowed: true,
                    approval_request_id: Number(authorization.approval_request_id || 0) || 0,
                    admin_password: '',
                });
                return;
            }
            if (authorization.admin_password) {
                ratesAutoAccessModal?.hide();
                resolvePendingRatesAutoGuard({
                    allowed: true,
                    approval_request_id: 0,
                    admin_password: String(authorization.admin_password || '').trim(),
                });
                return;
            }
            setApprovalStatus(
                'rates_auto_update',
                'Debes ingresar la clave admin o solicitar aprobacion remota para actualizar tasas.',
                'is-warning'
            );
        };
        const requestQuickRatesAutoAuthorization = (pairKey = '') => {
            const normalizedPairKey = normalizeQuickRatesPairKey(pairKey);
            if (hasApprovedApprovalState('rates_auto_update')) {
                const approvalRequestId = Number(ensureApprovalState('rates_auto_update').requestId || 0) || 0;
                if (approvalRequestId > 0) {
                    void resetApprovalState('rates_auto_update', {
                        message: 'Sin autorizacion activa.',
                        clearPassword: false,
                        cancelPending: false,
                    });
                }
                return Promise.resolve({
                    allowed: true,
                    pair_key: normalizedPairKey,
                    admin_password: '',
                    approval_request_id: approvalRequestId,
                });
            }

            if (pendingRatesAutoGuardResolve) {
                resolvePendingRatesAutoGuard({ allowed: false });
            }

            openRatesAutoAccessFlow(normalizedPairKey);
            return new Promise((resolve) => {
                pendingRatesAutoGuardResolve = resolve;
            });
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
            const actionLabel = isConnected ? 'Escaner conectado' : 'Escaner desconectado';
            setShortcutTitle(ui.openLinkScanner, actionLabel, 'link_scanner', {
                syncAria: true,
                ariaLabel: actionLabel,
            });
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
                        if (!state.isPrivilegedPos) {
                            void resetApprovalState('remote_scanner_access', {
                                message: payload?.message || 'La autorizacion del escaner remoto ya no esta activa.',
                                clearPassword: false,
                                cancelPending: false,
                            });
                        }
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
                        if (!state.isPrivilegedPos) {
                            void resetApprovalState('remote_scanner_access', {
                                message: payload?.message || 'La autorizacion del escaner remoto ya no esta activa.',
                                clearPassword: false,
                                cancelPending: false,
                            });
                        }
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
            if (!canUseRemoteScannerLink()) {
                setLinkScannerButtonState(false);
                return;
            }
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
            stopAdminRequestNotificationsPolling();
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
            startAdminRequestNotificationsPolling();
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

        const scannerApprovalTargetMap = {
            'cash-open-admin': 'cash_open',
            'credit-load-admin': 'credit_account_load',
            'customer-edit-admin': 'customer_edit',
            'draft-transfer-admin': 'draft_transfer',
            'link-access-admin': 'remote_scanner_access',
            'payment-credit-admin': 'payment_mode_credit',
            'sale-meta-admin': 'sale_meta_access',
            'rates-auto-admin': 'rates_auto_update',
            'quick-product-admin': 'quick_product',
            'quick-stock-admin': 'quick_stock',
        };
        const fillApprovalPasswordFromScanner = (actionKey, value) => {
            const input = findApprovalElements(actionKey).password;
            if (!(input instanceof HTMLInputElement)) return false;
            input.value = String(value || '').slice(0, 120);
            input.focus();
            return true;
        };
        const getScannerTargetMeta = () => {
            const target = String(state.scannerTarget || 'product').trim().toLowerCase();
            switch (target) {
            case 'quick-product-sku':
                return {
                    title: 'Escanear SKU rapido',
                    prompt: 'Apunta la camara al codigo para llenar el SKU.',
                    showCart: false,
                };
            case 'quick-stock-product':
                return {
                    title: 'Escanear producto',
                    prompt: 'Apunta la camara al codigo del producto para seleccionarlo.',
                    showCart: false,
                };
            case 'exit-admin':
            case 'draft-delete-admin':
            case 'cash-open-admin':
            case 'credit-load-admin':
            case 'customer-edit-admin':
            case 'draft-transfer-admin':
            case 'link-access-admin':
            case 'payment-credit-admin':
            case 'sale-meta-admin':
            case 'rates-auto-admin':
            case 'quick-product-admin':
            case 'quick-stock-admin':
                return {
                    title: 'Escanear clave admin',
                    prompt: 'Apunta la camara al codigo de autorizacion.',
                    showCart: false,
                };
            default:
                return {
                    title: 'Lector de codigo / QR',
                    prompt: 'Apunta la camara al codigo.',
                    showCart: true,
                };
            }
        };

        const syncScannerTargetUi = () => {
            const meta = getScannerTargetMeta();
            if (scanner.title instanceof HTMLElement) {
                scanner.title.textContent = meta.title;
            }
            if (scanner.cartPanel instanceof HTMLElement) {
                scanner.cartPanel.hidden = !meta.showCart;
            }
            setScannerStatus(meta.prompt);
        };

        const getNormalizedUserAgent = () => String(navigator.userAgent || '').toLowerCase();
        const isLikelyMobileTabletUa = () => /android|iphone|ipad|ipod|mobile|tablet|silk|kindle/i
            .test(getNormalizedUserAgent());
        const hasTouchScannerCapabilities = () => (
            Number(navigator.maxTouchPoints || 0) > 0
            || 'ontouchstart' in window
            || window.matchMedia('(pointer: coarse)').matches
            || window.matchMedia('(any-pointer: coarse)').matches
            || window.matchMedia('(hover: none)').matches
        );
        const isIpadDesktopUa = () => (
            /macintosh/i.test(getNormalizedUserAgent())
            && Number(navigator.maxTouchPoints || 0) > 1
        );
        const isDesktopClassUa = () => {
            if (isIpadDesktopUa()) return false;
            return /windows nt|macintosh|x11|cros/i.test(getNormalizedUserAgent());
        };
        const canUseProductScanner = () => {
            if (isDesktopClassUa()) return false;
            return isLikelyMobileTabletUa() || hasTouchScannerCapabilities();
        };
        const syncScannerModalViewport = () => {
            if (!(scannerModalEl instanceof HTMLElement)) return;
            const shown = scannerModalEl.classList.contains('show');
            if (!shown) return;
            window.requestAnimationFrame(() => {
                if (typeof scannerModal?.handleUpdate === 'function') {
                    scannerModal.handleUpdate();
                }
            });
        };
        const syncScannerModalStack = () => {
            if (!(scannerModalEl instanceof HTMLElement)) return;
            const visibleModals = Array.from(document.querySelectorAll('.modal.show'));
            const level = Math.max(1, visibleModals.length);
            const zIndex = 1055 + (level * 20);
            scannerModalEl.style.zIndex = String(zIndex);

            const backdrops = Array.from(document.querySelectorAll('.modal-backdrop'));
            const latestBackdrop = backdrops.length > 0 ? backdrops[backdrops.length - 1] : null;
            if (latestBackdrop instanceof HTMLElement) {
                latestBackdrop.style.zIndex = String(zIndex - 1);
                latestBackdrop.classList.add('modal-stack-scanner');
            }
        };
        const resetScannerModalStack = () => {
            if (scannerModalEl instanceof HTMLElement) {
                scannerModalEl.style.removeProperty('z-index');
            }
            document.querySelectorAll('.modal-backdrop.modal-stack-scanner').forEach((backdrop) => {
                backdrop.classList.remove('modal-stack-scanner');
                if (backdrop instanceof HTMLElement) {
                    backdrop.style.removeProperty('z-index');
                }
            });
        };
        const openScannerFor = (target = 'product') => {
            const nextTarget = String(target || 'product');
            if (nextTarget === 'product' && !canUseProductScanner()) {
                notify('info', 'El escaner de productos solo esta disponible en moviles y tablets.');
                return;
            }
            state.scannerTarget = nextTarget;
            syncScannerTargetUi();
            syncScannerModalViewport();
            scannerModal?.show();
        };
        const syncProductScannerTrigger = () => {
            if (!(ui.openScanner instanceof HTMLButtonElement)) return;
            const allowed = canUseProductScanner();
            ui.openScanner.hidden = !allowed;
            ui.openScanner.disabled = !allowed;
            ui.openScanner.setAttribute('aria-disabled', allowed ? 'false' : 'true');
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

        const submitLogoutExit = () => {
            state.exitBypassNavigationGuard = true;
            if (ui.logoutForm instanceof HTMLFormElement) {
                if (typeof ui.logoutForm.requestSubmit === 'function') {
                    ui.logoutForm.requestSubmit();
                } else {
                    ui.logoutForm.submit();
                }

                return true;
            }

            window.location.href = String(urls.login || '/login').trim() || '/login';
            return true;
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

        const convertAmountExact = (value, fromCurrency, toCurrency, preferredRateId = null) => {
            const from = normalizeCurrency(fromCurrency);
            const to = normalizeCurrency(toCurrency);
            const amount = toNumber(value, 0);
            if (from === to) return amount;
            const fromToVes = resolveRateToVes(from, preferredRateId);
            const toToVes = resolveRateToVes(to, preferredRateId);
            if (fromToVes === null || toToVes === null || toToVes <= 0) return null;
            return amount * (fromToVes / toToVes);
        };

        const convertAmount = (value, fromCurrency, toCurrency, preferredRateId = null) => {
            const exact = convertAmountExact(value, fromCurrency, toCurrency, preferredRateId);
            return exact === null ? null : roundMoney(exact);
        };

        const getTaxPct = (taxId) => {
            const row = state.maps.taxById.get(Number(taxId || 0));
            return row ? toNumber(row.porcentaje, 0) : 0;
        };

        const resolveLineAmounts = (line, qtyOverride = null) => {
            const unitCode = normalizeUnitCode(line?.unidad || 'UND');
            const step = getQtyStep(unitCode);
            let qty = 0;
            if (qtyOverride === null || qtyOverride === undefined) {
                qty = normalizeQtyByUnit(line?.cantidad, unitCode, 1);
            } else {
                const rawQty = Math.max(0, toNumber(qtyOverride, 0));
                qty = step >= 1
                    ? Math.max(0, Math.floor(rawQty + 0.0001))
                    : Number(formatDecimal(rawQty, 4, false));
            }
            const unit = Math.max(0, toNumber(line?.precio_unitario, 0));
            const discount = roundMoney(Math.max(0, toNumber(line?.descuento, 0)));
            const taxOverride = Math.max(0, toNumber(line?.impuesto_pct_override, 0));
            const taxPct = taxOverride > 0 ? taxOverride : Math.max(0, getTaxPct(line?.impuesto_id));
            const gross = roundMoney(qty * unit);
            const totalIncl = roundMoney(Math.max(0, gross - Math.min(discount, gross)));
            if (taxPct <= 0) {
                const unitBase = qty > 0 ? Number(formatDecimal(totalIncl / qty, 4, false)) : 0;
                return {
                    qty,
                    unit,
                    unitBase,
                    unitTax: 0,
                    taxPct: 0,
                    totalIncl,
                    base: totalIncl,
                    tax: 0,
                    isExempt: true,
                };
            }
            const divider = 1 + (taxPct / 100);
            const base = roundMoney(totalIncl / divider);
            const tax = roundMoney(totalIncl - base);
            return {
                qty,
                unit,
                unitBase: qty > 0 ? Number(formatDecimal(base / qty, 4, false)) : 0,
                unitTax: qty > 0 ? Number(formatDecimal(tax / qty, 4, false)) : 0,
                taxPct,
                totalIncl,
                base,
                tax,
                isExempt: false,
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

        const normalizeLineQtyRawInput = (rawValue, unitCode, finalize = false) => {
            const allowDecimal = getUnitMeta(unitCode).allowDecimal;
            const source = String(rawValue ?? '').trim();
            if (source === '') return '';

            const normalizedSource = source.replace(',', '.');
            if (!allowDecimal) {
                const dotIndex = normalizedSource.indexOf('.');
                const integerPart = dotIndex >= 0 ? normalizedSource.slice(0, dotIndex) : normalizedSource;
                return integerPart.replace(/\D/g, '');
            }

            let cleaned = normalizedSource.replace(/[^0-9.]/g, '');
            if (cleaned === '') return '';
            if (cleaned.startsWith('.')) cleaned = `0${cleaned}`;
            const firstDot = cleaned.indexOf('.');
            if (firstDot < 0) return cleaned.replace(/\D/g, '');

            const integerPartRaw = cleaned.slice(0, firstDot).replace(/\D/g, '');
            const integerPart = integerPartRaw === '' ? '0' : integerPartRaw;
            let decimalPart = cleaned.slice(firstDot + 1).replace(/\D/g, '');
            if (finalize) {
                decimalPart = decimalPart.slice(0, 4);
            }
            const hadTrailingDot = source.endsWith('.') || source.endsWith(',');
            if (!finalize && hadTrailingDot && decimalPart === '') {
                return `${integerPart}.`;
            }
            return decimalPart === '' ? integerPart : `${integerPart}.${decimalPart}`;
        };

        const normalizePositiveDecimalRawInput = (rawValue, decimals = 4, finalize = false) => {
            const safeDecimals = Math.max(0, Math.min(6, Number(decimals || 0)));
            const source = String(rawValue ?? '').trim();
            if (source === '') return '';

            let cleaned = source.replace(',', '.').replace(/[^0-9.]/g, '');
            if (cleaned === '') return '';
            if (cleaned.startsWith('.')) cleaned = `0${cleaned}`;

            const firstDot = cleaned.indexOf('.');
            if (firstDot < 0) return cleaned.replace(/\D/g, '');

            const integerPartRaw = cleaned.slice(0, firstDot).replace(/\D/g, '');
            const integerPart = integerPartRaw === '' ? '0' : integerPartRaw;
            let decimalPart = cleaned.slice(firstDot + 1).replace(/\D/g, '');
            decimalPart = decimalPart.slice(0, safeDecimals);
            const hadTrailingDot = source.endsWith('.') || source.endsWith(',');
            if (!finalize && hadTrailingDot && decimalPart === '') {
                return `${integerPart}.`;
            }
            return decimalPart === '' ? integerPart : `${integerPart}.${decimalPart}`;
        };

        const normalizeMoneyInputField = (field, finalize = false) => {
            if (!(field instanceof HTMLInputElement) && !(field instanceof HTMLTextAreaElement)) return '';
            const decimals = Math.max(0, Math.min(6, Number(field.dataset.posDecimals || 2)));
            const currentValue = String(field.value || '');
            const normalized = normalizePositiveDecimalRawInput(currentValue, decimals, finalize);
            if (normalized !== currentValue) {
                const currentLength = currentValue.length;
                const selectionStart = typeof field.selectionStart === 'number'
                    ? field.selectionStart
                    : currentLength;
                const selectionEnd = typeof field.selectionEnd === 'number'
                    ? field.selectionEnd
                    : selectionStart;
                const lengthDelta = normalized.length - currentLength;
                field.value = normalized;
                const nextStart = Math.max(0, selectionStart + lengthDelta);
                const nextEnd = Math.max(0, selectionEnd + lengthDelta);
                setFieldSelectionRangeSafe(field, nextStart, nextEnd);
            }
            return normalized;
        };

        const productPriceInVes = (product) => {
            const converted = convertAmount(product.precio_base, product.moneda, 'VES', getCurrentRateId());
            return converted === null ? 0 : converted;
        };

        const formatTaxDisplayLabel = (taxPct = 0) => (
            Number(taxPct || 0) > 0
                ? `IVA ${formatDecimal(taxPct, 2, true)}%`
                : 'Exento'
        );

        const buildOnlineDeliveryChargeLine = (snapshot) => {
            const order = snapshot?.pedido_online && typeof snapshot.pedido_online === 'object'
                ? snapshot.pedido_online
                : null;
            if (!order) return null;
            if (String(order?.tipo_entrega || '').trim().toLowerCase() !== 'delivery') return null;
            const amountUsd = Math.max(0, toNumber(order?.delivery_costo_usd || 0, 0));
            const amountVes = Math.max(0, toNumber(order?.delivery_costo_ves || 0, 0));
            const hasUsdAmount = amountUsd > 0;
            const amount = hasUsdAmount ? amountUsd : amountVes;
            if (amount <= 0) return null;

            return {
                key: buildCartLineKey('cargo', 0),
                tipo_linea: 'cargo',
                item_id: 0,
                sku: 'DELIVERY',
                descripcion: 'Servicio delivery',
                impuesto_id: null,
                impuesto_pct_override: 0,
                base_price: amount,
                base_currency: hasUsdAmount ? 'USD' : 'VES',
                stock_disponible: 0,
                stock_min: 0,
                precio_unitario: amountVes > 0 ? amountVes : amount,
                unidad: 'SERV',
                unidad_label: 'Servicio',
                unidad_decimal: false,
                cantidad: 1,
                descuento: 0,
            };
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

        const formatProductStockDisplay = (product, amount) => {
            const unitMeta = getUnitMeta(product?.unidad || 'UND');
            return formatDecimal(
                Math.max(0, toNumber(amount, 0)),
                unitMeta.allowDecimal ? 3 : 0,
                true
            );
        };

        const getProductStockState = (product, demandMap = null) => {
            const stock = getVisibleStockForProduct(product, null, demandMap);
            const stockMin = Math.max(0, toNumber(product?.stock_min, 0));
            if (stock <= 0) return 'out';
            if (stockMin > 0 && stock <= stockMin) return 'low';
            return 'ok';
        };

        const getProductStockPriority = (product, demandMap = null) => {
            const status = getProductStockState(product, demandMap);
            if (status === 'ok') return 0;
            if (status === 'low') return 1;
            return 2;
        };

        const compareProductsByStockPriority = (leftProduct, rightProduct, demandMap = null) => {
            const priorityDiff = getProductStockPriority(leftProduct, demandMap) - getProductStockPriority(rightProduct, demandMap);
            if (priorityDiff !== 0) return priorityDiff;

            const leftStock = getVisibleStockForProduct(leftProduct, null, demandMap);
            const rightStock = getVisibleStockForProduct(rightProduct, null, demandMap);
            if (Math.abs(rightStock - leftStock) > 0.0001) {
                return rightStock - leftStock;
            }

            const nameDiff = String(leftProduct?.nombre || '').trim().localeCompare(
                String(rightProduct?.nombre || '').trim(),
                'es',
                { sensitivity: 'base', numeric: true }
            );
            if (nameDiff !== 0) return nameDiff;

            const skuDiff = String(leftProduct?.sku || '').trim().localeCompare(
                String(rightProduct?.sku || '').trim(),
                'es',
                { sensitivity: 'base', numeric: true }
            );
            if (skuDiff !== 0) return skuDiff;

            return Number(leftProduct?.id || 0) - Number(rightProduct?.id || 0);
        };

        const getProductStockClasses = (product, demandMap = null) => {
            const status = getProductStockState(product, demandMap);
            if (status === 'out') return 'is-stock-out';
            if (status === 'low') return 'is-stock-low';
            return '';
        };

        const sortRenderedProductCards = (demandMap = null) => {
            if (!(ui.productsWrap instanceof HTMLElement)) return;
            const cards = Array.from(ui.productsWrap.querySelectorAll('.ventas-pos-product-card[data-product-id]'));
            if (cards.length < 2) return;

            cards
                .sort((leftCard, rightCard) => {
                    const leftProductId = Number(leftCard.dataset.productId || 0);
                    const rightProductId = Number(rightCard.dataset.productId || 0);
                    const leftProduct = state.maps.productById.get(leftProductId);
                    const rightProduct = state.maps.productById.get(rightProductId);
                    if (!leftProduct && !rightProduct) return leftProductId - rightProductId;
                    if (!leftProduct) return 1;
                    if (!rightProduct) return -1;
                    return compareProductsByStockPriority(leftProduct, rightProduct, demandMap);
                })
                .forEach((card) => {
                    ui.productsWrap.appendChild(card);
                });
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
            const readOnlyWebOrder = isReadOnlyWebOrderContext();
            const activeElement = document.activeElement instanceof Element ? document.activeElement : null;
            const focusedCardBefore = activeElement?.closest('.ventas-pos-product-card[data-product-id]');
            const focusedProductId = focusedCardBefore instanceof HTMLElement
                ? Number(focusedCardBefore.dataset.productId || 0)
                : 0;

            const allowedViews = ['grid-lg', 'grid-sm', 'list'];
            if (!allowedViews.includes(state.viewMode)) state.viewMode = 'grid-lg';
            ui.productsWrap.dataset.viewMode = state.viewMode;
            const demandMap = buildCartDemandByProduct();
            const rows = filteredProducts()
                .sort((leftProduct, rightProduct) => compareProductsByStockPriority(leftProduct, rightProduct, demandMap));
            if (!rows.length) {
                ui.productsWrap.innerHTML = '<div class=\"ventas-pos-empty\">No hay productos para mostrar.</div>';
                return;
            }
            ui.productsWrap.innerHTML = rows.map((product) => {
                const priceVesIncl = Math.max(0, productPriceInVes(product));
                const priceUsdIncl = convertAmount(priceVesIncl, 'VES', 'USD', getCurrentRateId());
                const priceUsdLabel = priceUsdIncl === null ? 'Sin tasa' : formatDecimal(priceUsdIncl, 2, true);
                const productTaxPct = Math.max(0, getTaxPct(product.impuesto_id));
                const productTaxLabel = productTaxPct > 0
                    ? `IVA incl. ${formatDecimal(productTaxPct, 2, true)}%`
                    : 'Exento';
                const visibleStock = getVisibleStockForProduct(product, null, demandMap);
                const stockClass = getProductStockClasses(product, demandMap);
                const stockState = getProductStockState(product, demandMap);
                const stockText = stockState === 'out'
                    ? 'Sin stock'
                    : stockState === 'low'
                        ? `Bajo minimo (${formatProductStockDisplay(product, product.stock_min)})`
                        : 'Disponible';
                const image = product.imagen_url
                    ? `<img src=\"${e(product.imagen_url)}\" alt=\"${e(product.nombre)}\" loading=\"lazy\">`
                    : '<div class=\"ventas-pos-product-image-fallback\"><i class=\"bi bi-image\"></i></div>';
                const code = product.codigo_barras || product.codigo_qr
                    ? `<span class=\"ventas-pos-product-code\">Barras/QR: ${e(product.codigo_barras || product.codigo_qr)}</span>`
                    : '';
                const quickStockAction = String(product.tipo_producto || 'simple').trim().toLowerCase() === 'simple'
                    ? `
                        <button type=\"button\" class=\"btn page-btn-soft btn-icon-only ventas-pos-product-stock-quick-btn js-pos-product-quick-stock\" data-product-id=\"${product.id}\" title=\"Cargar stock rapido\" aria-label=\"Cargar stock rapido\">
                            <i class=\"bi bi-plus-circle\"></i>
                        </button>
                    `
                    : '';
                const cardReadonlyClass = readOnlyWebOrder ? ' is-web-cart-readonly' : '';
                const cardReadonlyAttrs = readOnlyWebOrder
                    ? `tabindex=\"-1\" aria-disabled=\"true\" title=\"${e(readOnlyWebOrderMessage())}\"`
                    : 'tabindex=\"0\"';
                if (state.viewMode === 'list') {
                    return `
                        <article class=\"ventas-pos-product-card is-list ${stockClass}${cardReadonlyClass}\" data-product-id=\"${product.id}\" ${cardReadonlyAttrs} role=\"button\" aria-label=\"${e(readOnlyWebOrder ? `Solo lectura: ${product.nombre}` : `Agregar ${product.nombre}`)}\">
                            <div class=\"ventas-pos-product-list-main\">
                                <span class=\"ventas-pos-product-inline ventas-pos-product-inline-title\">${e(product.nombre)}</span>
                                <span class=\"ventas-pos-product-inline\">${e(product.sku || 'SIN-SKU')}</span>
                                <span class=\"ventas-pos-product-inline\">VES ${e(formatDecimal(priceVesIncl, 2, true))} (${e(productTaxLabel)})</span>
                                <span class=\"ventas-pos-product-inline\">USD ${e(priceUsdLabel)}</span>
                                <span class=\"ventas-pos-product-inline js-pos-product-stock-label ${stockState === 'out' ? 'is-danger' : stockState === 'low' ? 'is-warning' : ''}\">Disp: ${e(formatProductStockDisplay(product, visibleStock))}</span>
                            </div>
                            <div class=\"ventas-pos-product-list-actions\">
                                ${quickStockAction}
                                <button type=\"button\" class=\"btn page-btn-soft btn-icon-only js-pos-product-image-preview\" data-product-id=\"${product.id}\" title=\"Ver imagen completa\" aria-label=\"Ver imagen completa\" tabindex=\"-1\">
                                    <i class=\"bi bi-arrows-angle-expand\"></i>
                                </button>
                            </div>
                        </article>
                    `;
                }
                return `
                    <article class=\"ventas-pos-product-card ${stockClass}${cardReadonlyClass}\" data-product-id=\"${product.id}\" ${cardReadonlyAttrs} role=\"button\" aria-label=\"${e(readOnlyWebOrder ? `Solo lectura: ${product.nombre}` : `Agregar ${product.nombre}`)}\">
                        ${quickStockAction}
                        <div class=\"ventas-pos-product-image js-pos-product-image-preview\" data-product-id=\"${product.id}\" title=\"Ver imagen completa\" aria-label=\"Ver imagen completa\" tabindex=\"-1\">${image}</div>
                        <div class=\"ventas-pos-product-info\">
                            <p class=\"ventas-pos-product-title\">${e(product.nombre)}</p>
                            <p class=\"ventas-pos-product-sku\">${e(product.sku || 'SIN-SKU')}</p>
                            <p class=\"ventas-pos-product-price\">VES ${e(formatDecimal(priceVesIncl, 2, true))} <small>(${e(productTaxLabel)})</small></p>
                            <p class=\"ventas-pos-product-price-origin\">USD ${e(priceUsdLabel)}</p>
                            <p class=\"ventas-pos-product-stock js-pos-product-stock-label ${stockState === 'out' ? 'is-danger' : stockState === 'low' ? 'is-warning' : ''}\">Stock: ${e(formatProductStockDisplay(product, visibleStock))} | ${e(stockText)}</p>
                            <div class=\"ventas-pos-product-meta\">${product.categoria_nombre ? `<span class=\"ventas-pos-product-chip\">${e(product.categoria_nombre)}</span>` : ''}${code}</div>
                        </div>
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
                    stockLabel.textContent = `Disp: ${formatProductStockDisplay(product, visibleStock)}`;
                    return;
                }

                const stockText = stockState === 'out'
                    ? 'Sin stock'
                    : stockState === 'low'
                        ? `Bajo minimo (${formatProductStockDisplay(product, product?.stock_min)})`
                        : 'Disponible';
                stockLabel.textContent = `Stock: ${formatProductStockDisplay(product, visibleStock)} | ${stockText}`;
            });

            sortRenderedProductCards(demandMap);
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
                const totalDisplay = amounts.totalIncl;
                const displayCurrency = normalizeCurrency(getCurrentCurrency());
                const baseCurrency = normalizeCurrency(line.base_currency || displayCurrency);
                const totalBase = qty * Math.max(0, toNumber(line.base_price, 0));
                const metaParts = [unitMeta.code];
                if (baseCurrency !== displayCurrency) {
                    metaParts.push(`${baseCurrency} ${formatDecimal(totalBase, 2, true)}`);
                }
                return `
                    <article class=\"pos-scanner-line\" data-line-key=\"${e(String(line.key || ''))}\">
                        <div class=\"pos-scanner-line-main\">
                            <p class=\"pos-scanner-line-name\">${e(String(line.descripcion || 'Producto'))}</p>
                            <small class=\"pos-scanner-line-price\">${e(displayCurrency)} ${e(formatDecimal(totalDisplay, 2, true))}</small>
                            <small class=\"pos-scanner-line-meta\">${e(metaParts.join(' | '))}</small>
                        </div>
                        <div class=\"pos-scanner-line-qty-controls\">
                            <button type=\"button\" class=\"btn page-btn-soft btn-icon-only pos-scanner-line-qty-btn js-pos-scanner-line-minus\" data-line-key=\"${e(String(line.key || ''))}\" title=\"Restar una unidad\" aria-label=\"Restar una unidad\">
                                <i class=\"bi bi-dash-lg\"></i>
                            </button>
                            <span class=\"pos-scanner-line-qty-value\">${e(formatDecimal(qty, qtyDecimals, true))}</span>
                            <button type=\"button\" class=\"btn page-btn-soft btn-icon-only pos-scanner-line-qty-btn js-pos-scanner-line-plus\" data-line-key=\"${e(String(line.key || ''))}\" title=\"Sumar una unidad\" aria-label=\"Sumar una unidad\">
                                <i class=\"bi bi-plus-lg\"></i>
                            </button>
                        </div>
                    </article>
                `;
            }).join('');
        };

        const syncCartQuantityIndicators = (qtyOverrides = null) => {
            if (!(ui.linesCount instanceof HTMLElement)) return;
            const rows = Array.from(state.cart.entries());
            if (!rows.length) {
                ui.linesCount.textContent = '0 items';
                if (ui.mobileItemsBadge instanceof HTMLElement) {
                    ui.mobileItemsBadge.textContent = '0';
                    ui.mobileItemsBadge.hidden = true;
                }
                if (ui.mobileItemsButton instanceof HTMLElement) {
                    ui.mobileItemsButton.setAttribute('aria-label', 'Items');
                }
                return;
            }

            const count = rows.reduce((acc, [lineKey, line]) => {
                const override = qtyOverrides instanceof Map && qtyOverrides.has(String(lineKey || ''))
                    ? qtyOverrides.get(String(lineKey || ''))
                    : null;
                const amounts = resolveLineAmounts(line, override);
                return acc + Math.max(0, toNumber(amounts.qty, 0));
            }, 0);
            ui.linesCount.textContent = `${formatDecimal(count, 2, true)} items`;
            if (ui.mobileItemsBadge instanceof HTMLElement) {
                const safeCount = Math.max(0, Number(count || 0));
                const isWhole = Math.abs(safeCount - Math.round(safeCount)) < 0.0001;
                ui.mobileItemsBadge.textContent = isWhole
                    ? String(Math.round(safeCount))
                    : formatDecimal(safeCount, 2, true);
                ui.mobileItemsBadge.hidden = safeCount <= 0;
                if (ui.mobileItemsButton instanceof HTMLElement) {
                    ui.mobileItemsButton.setAttribute('aria-label', `Items (${ui.mobileItemsBadge.textContent})`);
                }
            }
        };

        const syncRenderedLineQuantityState = (lineKey, line, inputEl = null, qtyOverride = null) => {
            if (!(ui.lines instanceof HTMLElement)) return;
            let row = inputEl?.closest('[data-line-key]');
            if (!(row instanceof HTMLElement)) {
                const escapedKey = typeof window.CSS?.escape === 'function'
                    ? window.CSS.escape(String(lineKey || ''))
                    : String(lineKey || '').replace(/"/g, '\\"');
                row = ui.lines.querySelector(`[data-line-key="${escapedKey}"]`);
            }
            if (!(row instanceof HTMLElement)) return;

            const unitCode = normalizeUnitCode(line.unidad || 'UND');
            const unitMeta = getUnitMeta(unitCode);
            const qtyStep = getQtyStep(unitCode);
            const qtyDecimals = qtyStep >= 1 ? 0 : 4;
            const amounts = resolveLineAmounts(line, qtyOverride);
            const isProductLine = normalizeCartLineType(line.tipo_linea || 'producto') === 'producto';
            const lineProduct = isProductLine
                ? state.maps.productById.get(Number(line.item_id || 0))
                : null;
            const stockVisible = isProductLine && lineProduct
                ? getVisibleStockForProduct(lineProduct)
                : Math.max(0, toNumber(line.stock_disponible, 0));
            const stockMaxForLine = isProductLine && lineProduct
                ? getVisibleStockForProduct(lineProduct, lineKey)
                : Math.max(0, toNumber(line.stock_disponible, 0));
            const stockAllowedRaw = Math.max(stockMaxForLine, amounts.qty);
            const stockAllowed = qtyStep >= 1
                ? Math.max(0, Math.floor(stockAllowedRaw + 0.0001))
                : stockAllowedRaw;
            const skuLabel = String(line.sku || '').trim() !== '' ? String(line.sku || '').trim() : 'Sin SKU';

            const qtyInput = row.querySelector('.js-pos-line-qty');
            if (qtyInput instanceof HTMLInputElement) {
                qtyInput.dataset.max = formatDecimal(stockAllowed, qtyDecimals, false);
            }
            const unitCell = row.querySelector('.ventas-pos-line-cell-unit strong');
            if (unitCell instanceof HTMLElement) {
                unitCell.textContent = `VES ${formatDecimal(amounts.unitBase, 2, true)}`;
            }
            const totalCell = row.querySelector('.ventas-pos-line-cell-total strong');
            if (totalCell instanceof HTMLElement) {
                totalCell.textContent = `VES ${formatDecimal(amounts.base, 2, true)}`;
            }
            const metaCell = row.querySelector('.ventas-pos-line-meta');
            if (metaCell instanceof HTMLElement) {
                metaCell.textContent = isProductLine
                    ? `${skuLabel} | ${unitMeta.code} | Disp: ${formatDecimal(stockVisible, qtyDecimals, true)} | ${formatTaxDisplayLabel(amounts.taxPct)}`
                    : `${skuLabel} | ${unitMeta.code} | ${formatTaxDisplayLabel(amounts.taxPct)}`;
            }
            const qtyOverrideMap = qtyOverride === null || qtyOverride === undefined
                ? null
                : new Map([[String(lineKey || ''), qtyOverride]]);
            syncCartQuantityIndicators(qtyOverrideMap);
            renderScannerCartSummary();
        };

        const resolveRenderedCartLine = (lineKey) => {
            if (!(ui.lines instanceof HTMLElement)) return null;
            const escapedKey = typeof window.CSS?.escape === 'function'
                ? window.CSS.escape(String(lineKey || ''))
                : String(lineKey || '').replace(/"/g, '\\"');
            const row = ui.lines.querySelector(`[data-line-key="${escapedKey}"]`);
            return row instanceof HTMLElement ? row : null;
        };
        const restoreCartLinePriceFromState = (lineKey) => {
            const key = String(lineKey || '');
            const line = state.cart.get(key);
            const row = resolveRenderedCartLine(key);
            if (!line || !(row instanceof HTMLElement)) {
                cartLineUsdPreviewTimers.delete(key);
                return;
            }
            const amounts = resolveLineAmounts(line);
            const unitCell = row.querySelector('.ventas-pos-line-cell-unit strong');
            const totalCell = row.querySelector('.ventas-pos-line-cell-total strong');
            if (unitCell instanceof HTMLElement) {
                unitCell.textContent = `VES ${formatDecimal(amounts.unitBase, 2, true)}`;
            }
            if (totalCell instanceof HTMLElement) {
                totalCell.textContent = `VES ${formatDecimal(amounts.base, 2, true)}`;
            }
            row.querySelector('.ventas-pos-line-cell-unit')?.classList.remove('is-usd-preview');
            row.querySelector('.ventas-pos-line-cell-total')?.classList.remove('is-usd-preview');
            cartLineUsdPreviewTimers.delete(key);
        };
        const previewCartLinePriceInUsd = (lineKey) => {
            const key = String(lineKey || '');
            const line = state.cart.get(key);
            const row = resolveRenderedCartLine(key);
            if (!line || !(row instanceof HTMLElement)) return;
            const amounts = resolveLineAmounts(line);
            const unitCellWrap = row.querySelector('.ventas-pos-line-cell-unit');
            const totalCellWrap = row.querySelector('.ventas-pos-line-cell-total');
            const unitCell = unitCellWrap?.querySelector('strong');
            const totalCell = totalCellWrap?.querySelector('strong');
            if (!(unitCell instanceof HTMLElement) || !(totalCell instanceof HTMLElement)) return;

            const unitUsd = convertAmount(amounts.unitBase, 'VES', 'USD', getCurrentRateId());
            const totalUsd = convertAmount(amounts.base, 'VES', 'USD', getCurrentRateId());
            unitCell.textContent = unitUsd === null
                ? 'USD N/D'
                : `USD ${formatDecimal(unitUsd, 2, true)}`;
            totalCell.textContent = totalUsd === null
                ? 'USD N/D'
                : `USD ${formatDecimal(totalUsd, 2, true)}`;
            unitCellWrap?.classList.add('is-usd-preview');
            totalCellWrap?.classList.add('is-usd-preview');

            const activeTimer = cartLineUsdPreviewTimers.get(key);
            if (activeTimer) {
                window.clearTimeout(activeTimer);
            }
            const timer = window.setTimeout(() => {
                restoreCartLinePriceFromState(key);
            }, cartLineUsdPreviewDurationMs);
            cartLineUsdPreviewTimers.set(key, timer);
        };

        const renderCart = () => {
            if (!(ui.lines instanceof HTMLElement) || !(ui.linesCount instanceof HTMLElement)) return;
            const readOnlyWebOrder = isReadOnlyWebOrderContext();
            const rows = Array.from(state.cart.values());
            if (!rows.length) {
                ui.lines.innerHTML = '<div class=\"ventas-pos-empty\">Sin productos en el ticket.</div>';
                syncCartQuantityIndicators();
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
                const taxPct = amounts.taxPct;
                const unitBase = amounts.unitBase;
                const lineBase = amounts.base;
                const lineTaxLabel = formatTaxDisplayLabel(taxPct);
                const unitLabel = amounts.isExempt ? 'P. unit.' : 'Base un.';
                const totalLabel = amounts.isExempt ? 'Exento' : 'Base';
                const lineType = normalizeCartLineType(line.tipo_linea || 'producto');
                const isProductLine = lineType === 'producto';
                const isChargeLine = lineType === 'cargo';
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
                const lineReadOnly = readOnlyWebOrder || isChargeLine;
                const metaText = isProductLine
                    ? `${skuLabel} | ${unitMeta.code} | Disp: ${formatDecimal(stockVisible, qtyDecimals, true)} | ${lineTaxLabel}`
                    : `${skuLabel} | ${unitMeta.code} | ${lineTaxLabel}`;
                const renderedUnitLabel = isChargeLine ? 'Monto' : unitLabel;
                const renderedTotalLabel = isChargeLine ? 'Total' : totalLabel;
                const removeTitle = lineReadOnly
                    ? (isChargeLine ? 'El cargo delivery se administra automaticamente desde el pedido online' : 'Pedido online cargado solo para cobro')
                    : 'Eliminar';
                return `
                    <article class=\"ventas-pos-line\" data-line-key=\"${e(line.key)}\">
                        <div class=\"ventas-pos-line-top\">
                            <div class=\"ventas-pos-line-main\">
                                <div class=\"ventas-pos-line-head\">
                                    <span class=\"ventas-pos-line-index\">#${index + 1}</span>
                                    <p class=\"ventas-pos-line-title\">${e(line.descripcion || 'Item')}</p>
                                </div>
                                <p class=\"ventas-pos-line-meta\">${e(metaText)}</p>
                            </div>
                            <button type=\"button\" class=\"btn page-btn-soft btn-icon-only js-pos-line-remove ventas-pos-line-remove-btn\" title=\"${e(removeTitle)}\" ${lineReadOnly ? 'disabled aria-disabled=\"true\"' : ''}><i class=\"bi bi-trash3\"></i></button>
                        </div>
                        <div class=\"ventas-pos-line-controls\">
                            <label class=\"ventas-pos-line-cell ventas-pos-line-cell-qty\"><span>Cant.</span><input type=\"text\" inputmode=\"${e(unitMeta.allowDecimal ? 'decimal' : 'numeric')}\" autocomplete=\"off\" spellcheck=\"false\" class=\"form-control js-pos-line-qty\" data-pos-vk-layout=\"numeric\" data-unit-code=\"${e(unitMeta.code)}\" data-allow-decimal=\"${unitMeta.allowDecimal ? '1' : '0'}\" data-step=\"${e(formatDecimal(qtyStep, qtyDecimals, false))}\" data-min=\"${e(formatDecimal(qtyMin, qtyDecimals, false))}\" data-max=\"${e(formatDecimal(stockAllowed, qtyDecimals, false))}\" value=\"${e(formatDecimal(qty, qtyDecimals, false))}\" ${lineReadOnly ? 'disabled aria-disabled=\"true\"' : ''}></label>
                            <div class=\"ventas-pos-line-cell ventas-pos-line-cell-unit is-readonly\"><span>${e(renderedUnitLabel)}</span><strong>VES ${e(formatDecimal(unitBase, 2, true))}</strong></div>
                            <div class=\"ventas-pos-line-cell ventas-pos-line-cell-total is-readonly\"><span>${e(renderedTotalLabel)}</span><strong>VES ${e(formatDecimal(lineBase, 2, true))}</strong></div>
                        </div>
                    </article>
                `;
            }).join('');
            syncCartQuantityIndicators();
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
                            <div class=\"ventas-pos-payment-copy\">
                                <div class=\"ventas-pos-payment-copy-head\">
                                    <p>${e(payment.nombre)}</p>
                                    <button type=\"button\" class=\"btn page-btn-soft btn-icon-only ${removeClass}\" title=\"Quitar\"><i class=\"bi bi-x-lg\"></i></button>
                                </div>
                                <div class=\"ventas-pos-payment-copy-meta\">
                                    <span class=\"ventas-pos-payment-chip\">${e(payment.moneda)} ${e(formatDecimal(payment.monto, 2, true))}</span>
                                    <small>Eq. VES ${e(formatDecimal(payment.monto_convertido, 2, true))}</small>
                                    ${payment.referencia ? `<small class=\"ventas-pos-payment-copy-ref\">Ref: ${e(payment.referencia)}</small>` : ''}
                                </div>
                            </div>
                        </div>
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
                active_web_cart: state.activeWebCart && typeof state.activeWebCart === 'object'
                    ? {
                        ...state.activeWebCart,
                    }
                    : null,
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
            state.activeWebCart = null;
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
            syncWebCartPaymentAlert();
            syncReadOnlyWebOrderUi();
        };

        const clearTicketAfterWebCartDetach = (resetReservationToken = true) => {
            paymentModal?.hide();
            state.cart = new Map();
            state.payments = [];
            state.changes = [];
            resetPaymentEntryFields();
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
                        resetTicket: true,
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
                            resetTicket: true,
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
                        resetTicket: true,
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
                    const lineType = normalizeCartLineType(row?.tipo_linea || 'producto');
                    if (lineType !== 'cargo' && itemId <= 0) return;
                    const lineKey = buildCartLineKey(lineType, itemId);

                    const product = lineType === 'producto' ? state.maps.productById.get(itemId) : null;
                    const unitCode = lineType === 'producto'
                        ? normalizeUnitCode(product?.unidad || row?.unidad || 'UND')
                        : 'SERV';
                    const unitMeta = getUnitMeta(unitCode);
                    const incoming = {
                        key: lineKey,
                        tipo_linea: lineType,
                        item_id: lineType === 'cargo' ? 0 : itemId,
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
            state.activeWebCart = parsed.active_web_cart && typeof parsed.active_web_cart === 'object'
                ? parsed.active_web_cart
                : null;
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
            if (isReadOnlyWebOrderContext()) {
                state.webCartSyncPending = false;
                persistTicketBackup();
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
                        clearTicketAfterWebCartDetach(true);
                        renderWebCartRows(state.webCarts.filter((row) => Number(row?.id || 0) !== webCartId));
                    } else if (response.status !== 422) {
                        notify('error', payload?.message || 'No se pudo sincronizar el carrito web activo.');
                    }
                } else {
                    const syncedCart = payload?.data?.cart || payload?.data?.carrito || null;
                    if (syncedCart && typeof syncedCart === 'object' && Number(syncedCart.id || 0) === webCartId) {
                        state.activeWebCart = syncedCart;
                        syncWebCartPaymentAlert();
                        persistTicketBackup();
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
            if (isReadOnlyWebOrderContext()) return;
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
            persistTicketBackup();
            if (isReadOnlyWebOrderContext()) return;
            if (state.disableReservationSync || urls.reservasSync === '') return;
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
                                <button type=\"button\" class=\"btn btn-icon-only ventas-pos-danger-btn js-pos-draft-delete\" data-draft-id=\"${id}\" title=\"Eliminar borrador\" aria-label=\"Eliminar borrador\">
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
                const order = row?.pedido_online && typeof row.pedido_online === 'object' ? row.pedido_online : null;
                const requiresCashProcessing = String(order?.payment_status || '').trim().toLowerCase() === 'reportado';
                const activeClass = Number(state.activeWebCartId || 0) === id ? 'is-active' : '';
                const expiresCopy = expires !== '' ? `Vence: ${expires}` : 'Sin vencimiento';
                const deleteDisabled = isLockedPos;
                const deleteTitle = isLockedPos
                    ? 'Debes liberar el carrito antes de eliminarlo'
                    : (requiresCashProcessing
                    ? 'Eliminar carrito web con autorizacion admin'
                    : 'Eliminar carrito web');
                const loadDisabled = blockedElsewhere || isLockedPos;
                const loadTitle = blockedElsewhere
                    ? 'Este carrito ya esta cargado en otra caja'
                    : (isLockedPos ? 'Este carrito ya esta cargado en esta caja' : 'Cargar carrito web');
                const releaseTitle = blockedElsewhere
                    ? 'Debes liberarlo desde la caja que lo tiene cargado'
                    : 'Liberar carrito web';
                const lockCopy = lockLabel !== '' ? `Abierto en caja: ${lockLabel}` : '';
                const paymentPendingCopy = requiresCashProcessing
                    ? 'Pago reportado, pendiente por procesar en caja.'
                    : '';
                const orderCopy = order
                    ? `${String(order?.tipo_entrega_label || '').trim()} | ${String(order?.payment_status_label || '').trim()}${String(order?.referencia_last6 || '').trim() !== '' ? ` | Ref. ${String(order.referencia_last6).trim()}` : ''}`
                    : '';

                return `
                    <article class=\"ventas-pos-draft-row ${activeClass}\" data-web-cart-id=\"${id}\" data-web-cart-branch-id=\"${Number(row?.sucursal_origen_id || 0)}\">
                        <div class=\"ventas-pos-draft-main\">
                            <p class=\"ventas-pos-draft-doc\">${e(customer)}</p>
                            <small class=\"ventas-pos-draft-meta\">${documentRef !== '' ? e(documentRef) : 'Sin documento fiscal'}</small>
                            <small class=\"ventas-pos-draft-meta\">${e(updated !== '' ? `Actualizado: ${updated}` : expiresCopy)}</small>
                            ${orderCopy !== '' ? `<small class=\"ventas-pos-draft-meta\">${e(orderCopy)}</small>` : ''}
                            ${paymentPendingCopy !== '' ? `<small class=\"ventas-pos-draft-meta\">${e(paymentPendingCopy)}</small>` : ''}
                            ${lockCopy !== '' ? `<small class=\"ventas-pos-draft-meta\">${e(lockCopy)}</small>` : ''}
                        </div>
                        <div class=\"ventas-pos-draft-side\">
                            <span class=\"ventas-pos-draft-chip\">${e(status)}</span>
                            <strong>VES ${e(total)}</strong>
                            <div class=\"ventas-pos-draft-actions\">
                                <button type=\"button\" class=\"btn page-btn-soft btn-icon-only js-pos-web-cart-load\" data-web-cart-id=\"${id}\" title=\"${e(loadTitle)}\" aria-label=\"${e(loadTitle)}\" ${loadDisabled ? 'disabled' : ''}>
                                    <i class=\"bi bi-box-arrow-in-down\"></i>
                                </button>
                                <button type=\"button\" class=\"btn page-btn-soft btn-icon-only js-pos-web-cart-release\" data-web-cart-id=\"${id}\" title=\"${e(releaseTitle)}\" aria-label=\"${e(releaseTitle)}\" ${blockedElsewhere ? 'disabled' : ''}>
                                    <i class=\"bi bi-unlock\"></i>
                                </button>
                                <button type=\"button\" class=\"btn btn-icon-only ventas-pos-danger-btn js-pos-web-cart-delete\" data-web-cart-id=\"${id}\" data-disabled-reason=\"${e(deleteTitle)}\" title=\"${e(deleteTitle)}\" aria-label=\"${e(deleteTitle)}\" ${deleteDisabled ? 'disabled' : ''}>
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
                const lockVigente = Boolean(row?.lock_vigente);
                const blockedElsewhere = Boolean(row?.bloqueado_en_otra_caja);
                const canLoad = canPay && !blockedElsewhere;
                const activeClass = Number(state.activeCreditId || 0) === id ? 'is-active' : '';
                const isActiveCredit = Number(state.activeCreditId || 0) === id;
                const lockCopy = lockLabel !== '' ? `Abierta en caja: ${lockLabel}` : '';
                const canRelease = (lockVigente || isActiveCredit) && !blockedElsewhere;
                const releaseDisabledReason = blockedElsewhere
                    ? (lockLabel !== '' ? `La cuenta esta abierta en ${lockLabel}. Solo esa caja puede liberarla.` : 'La cuenta esta abierta en otra caja. Solo esa caja puede liberarla.')
                    : 'La cuenta no tiene bloqueo activo para liberar.';
                const releaseTitle = canRelease
                    ? 'Liberar cuenta a credito'
                    : releaseDisabledReason;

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
                            <strong>Saldo USD ${e(saldoUsd)}</strong>
                            <div class=\"ventas-pos-draft-actions\">
                                <button type=\"button\" class=\"btn page-btn-soft btn-icon-only js-pos-credit-load\" data-credit-id=\"${id}\" title=\"Cargar cuenta a credito\" aria-label=\"Cargar cuenta a credito\" ${canLoad ? '' : 'disabled'}>
                                    <i class=\"bi bi-wallet2\"></i>
                                </button>
                                <button type=\"button\" class=\"btn page-btn-soft btn-icon-only js-pos-credit-release\" data-credit-id=\"${id}\" data-disabled-reason=\"${e(releaseDisabledReason)}\" title=\"${e(releaseTitle)}\" aria-label=\"${e(releaseTitle)}\" ${canRelease ? '' : 'disabled'}>
                                    <i class=\"bi bi-unlock\"></i>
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
                const activeWebCartId = Number(state.activeWebCartId || 0);
                if (activeWebCartId > 0) {
                    const activeRow = rows.find((row) => Number(row?.id || 0) === activeWebCartId);
                    if (activeRow && getActiveWebCartSnapshot()) {
                        state.activeWebCart = {
                            ...getActiveWebCartSnapshot(),
                            estado: String(activeRow?.estado || getActiveWebCartSnapshot()?.estado || ''),
                            estado_label: String(activeRow?.estado_label || getActiveWebCartSnapshot()?.estado_label || ''),
                            lock_equipo_id: activeRow?.lock_equipo_id ?? getActiveWebCartSnapshot()?.lock_equipo_id ?? null,
                            lock_equipo_codigo: activeRow?.lock_equipo_codigo ?? getActiveWebCartSnapshot()?.lock_equipo_codigo ?? null,
                            lock_equipo_nombre: activeRow?.lock_equipo_nombre ?? getActiveWebCartSnapshot()?.lock_equipo_nombre ?? null,
                            lock_equipo_label: activeRow?.lock_equipo_label ?? getActiveWebCartSnapshot()?.lock_equipo_label ?? null,
                            lock_vigente: Boolean(activeRow?.lock_vigente ?? getActiveWebCartSnapshot()?.lock_vigente),
                            pedido_online: activeRow?.pedido_online || getActiveWebCartSnapshot()?.pedido_online || null,
                        };
                        syncWebCartPaymentAlert();
                        persistTicketBackup();
                    }
                }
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
        const openDraftModal = (tab = state.draftModalTab) => {
            const nextTab = ['drafts', 'web', 'credits'].includes(String(tab || '').trim().toLowerCase())
                ? String(tab || '').trim().toLowerCase()
                : 'drafts';
            setDraftModalTab(nextTab);
            if (draftModalEl instanceof HTMLElement && draftModalEl.classList.contains('show')) {
                refreshDraftModalRows(String(draftUi.search?.value || ''));
                draftUi.search?.focus();
                return;
            }
            draftModal?.show();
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
            const syncedCustomer = upsertCustomerOption(buildCustomerOptionFromWebCart(snapshot));
            if (syncedCustomer.row) {
                refreshCustomerOptionViews();
            }
            const resolvedCustomerId = customerId !== null
                ? customerId
                : (customerIdentityId(syncedCustomer.row) > 0 ? customerIdentityId(syncedCustomer.row) : null);
            if (resolvedCustomerId !== null) {
                setSelectedCustomer(resolvedCustomerId);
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
                if (normalizeCartLineType(line.tipo_linea) !== 'cargo' && line.item_id <= 0) return;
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
            const deliveryChargeLine = buildOnlineDeliveryChargeLine(snapshot);
            if (deliveryChargeLine) {
                state.cart.set(deliveryChargeLine.key, deliveryChargeLine);
            }

            state.payments = [];
            state.changes = [];
            state.activeDraftId = null;
            state.activeCreditId = null;
            state.activeCredit = null;
            state.paymentContext = 'sale';
            state.paymentMode = 'contado';
            state.activeWebCartId = cartId;
            state.activeWebCartBranchId = branchId > 0 ? branchId : null;
            state.activeWebCart = {
                ...snapshot,
            };
            state.saleMeta.documento_numero = null;
            state.saleMeta.fecha_input = null;
            state.disableReservationSync = false;
            const scopeToken = String(snapshot.scope_token || '').trim();
            if (scopeToken !== '') {
                setReservationToken(scopeToken);
            }

            repriceCart();
            renderPayments();
            syncDraftPill();
            updatePaymentContextUi();
            return true;
        };

        const normalizeCreditSnapshot = (rawCredit) => {
            const credit = rawCredit && typeof rawCredit === 'object' ? rawCredit : null;
            if (!credit) return null;
            const id = Number(credit.id || 0);
            if (id <= 0) return null;
            const abonos = Array.isArray(credit.abonos) ? credit.abonos : [];
            return {
                id,
                venta_id: Number(credit.venta_id || 0),
                sucursal_id: Number(credit.sucursal_id || 0),
                cliente_id: Number(credit.cliente_id || 0) > 0 ? Number(credit.cliente_id) : null,
                cliente_documento: String(credit.cliente_documento || '').trim() || null,
                cliente_nombre: String(credit.cliente_nombre || '').trim() || null,
                cliente_label: String(credit.cliente_label || '').trim() || null,
                cliente_telefono: String(credit.cliente_telefono || '').trim() || null,
                telefono: String(credit.telefono || '').trim() || null,
                documento_numero: String(credit.documento_numero || '').trim() || null,
                estado: String(credit.estado || 'vigente').trim().toLowerCase(),
                estado_label: String(credit.estado_label || 'Vigente').trim(),
                total_usd: Number(formatDecimal(toNumber(credit.total_usd || 0, 0), 2, false)),
                abonado_usd: Number(formatDecimal(toNumber(credit.abonado_usd || 0, 0), 2, false)),
                saldo_usd: Number(formatDecimal(toNumber(credit.saldo_usd || 0, 0), 2, false)),
                saldo_ves_hoy: Number(formatDecimal(toNumber(credit.saldo_ves_hoy || 0, 0), 2, false)),
                tasa_hoy_usd_ves: Number(formatDecimal(toNumber(credit.tasa_hoy_usd_ves || 0, 0), 2, false)),
                abonos: abonos.map((entry) => ({
                    id: Number(entry?.id || 0),
                    metodo: String(entry?.metodo || '').trim() || 'Metodo no indicado',
                    monto: Number(formatDecimal(toNumber(entry?.monto || 0, 0), 2, false)),
                    moneda: normalizeCurrency(entry?.moneda || 'VES'),
                    monto_ves: Number(formatDecimal(toNumber(entry?.monto_ves || 0, 0), 2, false)),
                    monto_usd_equivalente: Number(formatDecimal(toNumber(entry?.monto_usd_equivalente || 0, 0), 2, false)),
                    referencia: String(entry?.referencia || '').trim() || null,
                    fecha: String(entry?.fecha || '').trim() || null,
                    fecha_label: String(entry?.fecha_label || '').trim() || null,
                    usuario: String(entry?.usuario || '').trim() || null,
                })),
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
            resetPaymentEntryFields();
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
            if (Number(state.activeWebCartId || 0) === id) {
                notify('info', 'Ese carrito web ya esta cargado en esta caja.');
                return;
            }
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
                if (!(await ensureLiveRates('cargar el carrito web'))) return;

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
                notify(
                    'success',
                    isReadOnlyWebOrderContext()
                        ? `Pedido online #${id} cargado solo para cobro en caja.`
                        : (payload?.message || `Carrito web #${id} cargado en POS.`)
                );
                if (!isReadOnlyWebOrderContext() && ui.codeInput instanceof HTMLInputElement) ui.codeInput.focus();
            } catch {
                notify('error', 'Error de conexion cargando el carrito web.');
            } finally {
                setLoading(false);
                state.loadingWebCartId = null;
            }
        };

        const openCreditLoadFlow = (creditId, branchIdOverride = null) => {
            const id = Number(creditId || 0);
            const branchId = Number(branchIdOverride || ui.branch?.value || 0) || 0;
            if (id <= 0) return;
            if (state.isAdminPos) {
                void loadCreditById(id, branchId);
                return;
            }
            openCreditLoadAuthModal(id, branchId);
        };
        const releaseCreditFromDraftRow = async (creditId, branchIdOverride = null) => {
            const id = Number(creditId || 0);
            if (id <= 0) return;
            const branchId = Number(branchIdOverride || ui.branch?.value || 0) || 0;
            const wasActiveCredit = Number(state.activeCreditId || 0) === id;
            const confirmed = await confirmAction(
                'Liberar cuenta a credito',
                wasActiveCredit
                    ? 'Se liberara la cuenta activa y se limpiara el POS.'
                    : 'Se liberara la cuenta seleccionada para dejarla disponible en caja.',
                'Si, liberar'
            );
            if (!confirmed) return;

            const released = await releaseCreditById(id, false, branchId);
            if (!released) return;
            notify(
                'success',
                wasActiveCredit
                    ? 'Cuenta a credito liberada y panel POS limpiado.'
                    : 'Cuenta a credito liberada correctamente.'
            );
            refreshDraftModalRows(String(draftUi.search?.value || ''));
        };
        const loadCreditById = async (creditId, branchIdOverride = null, authorization = null) => {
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
                            body: JSON.stringify({
                                sucursal_id: Number(branchIdOverride || ui.branch?.value || 0) || null,
                                admin_password: authorization?.admin_password || null,
                                approval_request_id: authorization?.approval_request_id || null,
                            }),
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
                    if (response.status === 422 && !state.isAdminPos) {
                        openCreditLoadAuthModal(id, Number(branchIdOverride || ui.branch?.value || 0) || 0);
                    }
                    return;
                }
                const credit = payload?.data && typeof payload.data === 'object' ? payload.data : null;
                if (!applyCreditContext(credit, { openPaymentModal: false })) {
                    return;
                }
                const openPaymentAfterCreditLoad = () => {
                    window.setTimeout(() => openPaymentModal('amount'), 90);
                };
                const shouldWaitAuth = creditLoadAuthModalEl instanceof HTMLElement && creditLoadAuthModalEl.classList.contains('show');
                if (shouldWaitAuth) {
                    creditLoadAuthModalEl.addEventListener('hidden.bs.modal', openPaymentAfterCreditLoad, { once: true });
                }
                creditLoadAuthModal?.hide();
                draftModal?.hide();
                if (!shouldWaitAuth) {
                    openPaymentAfterCreditLoad();
                }
                void resetApprovalState('credit_account_load', { message: 'Sin autorizacion activa.' });
                state.pendingCreditLoad = { creditId: 0, branchId: 0, returnToDrafts: false };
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
            void resetApprovalState('draft_delete', {
                message: 'Sin autorizacion activa.',
                clearPassword: false,
                cancelPending: false,
            });
            configureDeleteAuthModal({
                targetType: 'draft',
                targetId: id,
                title: 'Eliminar borrador',
                note: 'Solo un administrador puede eliminar un borrador y liberar su reserva de stock.',
                submitTitle: 'Eliminar borrador',
                submitLabel: 'Eliminar borrador',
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
            void resetApprovalState('draft_transfer', {
                message: 'Sin autorizacion activa.',
                clearPassword: false,
                cancelPending: false,
            });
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
            const approvalPayload = buildDraftTransferApprovalPayload();
            const authorization = resolveApprovalSubmission(
                'draft_transfer',
                approvalPayload,
                draftTransferForm.password
            );
            if (requiresPassword && !authorization.admin_password && !authorization.approval_request_id) {
                notify('warning', 'Debes ingresar la clave de administrador o solicitar aprobacion remota.');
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
                        admin_password: requiresPassword ? (authorization.admin_password || '') : '',
                        approval_request_id: authorization.approval_request_id || null,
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
                void resetApprovalState('draft_transfer', { message: 'Sin autorizacion activa.' });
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
            const cartRow = state.webCarts.find((row) => Number(row?.id || 0) === id) || null;
            const order = cartRow?.pedido_online && typeof cartRow.pedido_online === 'object'
                ? cartRow.pedido_online
                : null;
            state.pendingWebCartDeleteId = id;
            state.pendingWebCartDeleteBranchId = Number(branchId || 0) > 0 ? Number(branchId || 0) : null;
            state.pendingDraftDeleteId = null;
            void resetApprovalState('draft_delete', {
                message: 'Sin autorizacion activa.',
                clearPassword: false,
                cancelPending: false,
            });
            configureDeleteAuthModal({
                targetType: 'web_cart',
                targetId: id,
                title: 'Eliminar carrito web',
                note: String(order?.payment_status || '').trim().toLowerCase() === 'reportado'
                    ? 'Esta accion elimina el carrito, libera la reserva y cancela el pedido online asociado. Solo admin puede autorizarla.'
                    : 'Esta accion elimina el carrito y libera su reserva. Solo admin puede autorizarla.',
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

            const requiresPassword = !state.isAdminPos;
            const approvalPayload = buildDraftDeleteApprovalPayload();
            const authorization = resolveApprovalSubmission(
                'draft_delete',
                approvalPayload,
                draftDeleteForm.password
            );
            if (requiresPassword && !authorization.admin_password && !authorization.approval_request_id) {
                notify('warning', 'Debes ingresar la clave de administrador o solicitar aprobacion remota.');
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
                        admin_password: requiresPassword ? (authorization.admin_password || '') : '',
                        approval_request_id: authorization.approval_request_id || null,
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
                void resetApprovalState('draft_delete', { message: 'Sin autorizacion activa.' });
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
            const approvalPayload = buildDraftDeleteApprovalPayload();
            const authorization = resolveApprovalSubmission(
                'draft_delete',
                approvalPayload,
                draftDeleteForm.password
            );
            if (requiresPassword && !authorization.admin_password && !authorization.approval_request_id) {
                notify('warning', 'Debes ingresar la clave de administrador o solicitar aprobacion remota.');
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
                        admin_password: requiresPassword ? (authorization.admin_password || '') : '',
                        approval_request_id: authorization.approval_request_id || null,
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
                void resetApprovalState('draft_delete', { message: 'Sin autorizacion activa.' });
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
            const lineType = normalizeCartLineType(item?.tipo_linea || 'producto');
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
            if (snapshotBasePrice > 0) {
                basePrice = snapshotBasePrice;
            }
            const baseCurrency = lineType === 'producto'
                ? (snapshotBaseCurrency || normalizeCurrency(product?.moneda || 'VES'))
                : (snapshotBaseCurrency || 'VES');
            const lineKey = buildCartLineKey(lineType, lineType === 'cargo' ? 0 : itemId);
            return {
                key: lineKey,
                tipo_linea: lineType,
                item_id: lineType === 'cargo' ? 0 : itemId,
                sku: String(item?.sku || product?.sku || '').trim(),
                descripcion: String(item?.descripcion || product?.nombre || (lineType === 'cargo' ? 'Cargo' : 'Item')).trim(),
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
                if (normalizeCartLineType(line.tipo_linea) === 'cargo' || line.item_id > 0) {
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
            resetPaymentEntryFields();
            state.activeCreditId = null;
            state.activeCredit = null;
            state.paymentContext = 'sale';
            state.paymentMode = 'contado';
            clearWebCartContext(false);
            state.saleMeta.documento_numero = String(sale.documento_numero || '').trim() || null;
            state.saleMeta.fecha_input = String(sale.fecha_input || '').trim() || null;
            state.activeDraftId = Number(sale.id || 0) > 0 ? Number(sale.id) : null;

            repriceCart();
            renderPayments();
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
                if (!(await ensureLiveRates('cargar el borrador'))) return;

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

        const recalcTotals = (qtyOverrides = null) => {
            let subtotal = 0;
            let baseImponible = 0;
            let exento = 0;
            let iva = 0;
            let totalIncl = 0;
            state.cart.forEach((line, lineKey) => {
                const override = qtyOverrides instanceof Map && qtyOverrides.has(String(lineKey || ''))
                    ? qtyOverrides.get(String(lineKey || ''))
                    : null;
                const amounts = resolveLineAmounts(line, override);
                subtotal += amounts.base;
                if (amounts.taxPct > 0) {
                    baseImponible += amounts.base;
                    iva += amounts.tax;
                } else {
                    exento += amounts.base;
                }
                totalIncl += amounts.totalIncl;
            });
            subtotal = Number(formatDecimal(subtotal, 2, false));
            baseImponible = Number(formatDecimal(baseImponible, 2, false));
            exento = Number(formatDecimal(exento, 2, false));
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
            let pending = Number(formatDecimal(Math.max(0, paymentTarget - paid), 2, false));
            let rawChangeDue = Number(formatDecimal(Math.max(0, paid - paymentTarget), 2, false));
            if (!creditAbonoContext && !creditSaleMode && hasForeignCurrencyPayments(saleCurrency)) {
                if (pending > 0 && pending <= paymentRoundingGapTolerance) {
                    paid = Number(formatDecimal(paid + pending, 2, false));
                    pending = 0;
                } else if (rawChangeDue > 0 && rawChangeDue <= paymentRoundingGapTolerance) {
                    paid = Number(formatDecimal(Math.max(0, paid - rawChangeDue), 2, false));
                    rawChangeDue = 0;
                }
            }
            const changeDue = (creditAbonoContext || creditSaleMode) ? 0 : applyPaymentChangeTolerance(rawChangeDue);
            const changePending = applyPaymentChangeTolerance(Math.max(0, changeDue - changeAssigned));
            const changeOverAssigned = applyPaymentChangeTolerance(Math.max(0, changeAssigned - changeDue));
            const excessPaid = (creditAbonoContext || creditSaleMode)
                ? rawChangeDue
                : 0;

            state.totals = {
                subtotal,
                base_imponible: baseImponible,
                exento,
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
            if (ui.subtotal instanceof HTMLElement) ui.subtotal.textContent = formatDecimal(baseImponible, 2, true);
            if (ui.exento instanceof HTMLElement) ui.exento.textContent = formatDecimal(exento, 2, true);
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
            if (isReadOnlyWebOrderContext()) {
                notifyReadOnlyWebOrder();
                return;
            }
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

        const incrementCartLineFromScanner = (lineKey) => {
            if (isReadOnlyWebOrderContext()) {
                notifyReadOnlyWebOrder();
                return;
            }
            const key = String(lineKey || '').trim();
            if (key === '' || !state.cart.has(key)) return;
            const line = state.cart.get(key);
            if (!line) return;
            const product = state.maps.productById.get(Number(line.item_id || 0));
            if (!product) return;
            addProductToCart(product, 1);
        };

        const decrementCartLineFromScanner = (lineKey) => {
            if (isReadOnlyWebOrderContext()) {
                notifyReadOnlyWebOrder();
                return;
            }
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

        const resetProductQuery = ({ keepFocus = false } = {}) => {
            if (ui.codeInput instanceof HTMLInputElement) {
                ui.codeInput.value = '';
            }
            const shouldRender = state.search !== '';
            state.search = '';
            if (shouldRender) {
                renderProducts();
            }
            if (keepFocus) {
                focusInput(ui.codeInput);
            }
        };

        const addByCodeInput = (rawInput = null, options = {}) => {
            if (isReadOnlyWebOrderContext()) {
                notifyReadOnlyWebOrder();
                return false;
            }
            if (!(ui.codeInput instanceof HTMLInputElement)) return false;
            const fromRemoteScan = Boolean(options?.fromRemoteScan);
            const clearOnMissing = Boolean(options?.clearOnMissing);
            const code = normalizeProductCode(rawInput !== null ? rawInput : ui.codeInput.value || '');
            if (code === '') return false;
            if (state.maps.ambiguousProductCodes.has(code)) {
                notify('warning', 'Codigo ambiguo: existe en mas de un producto. Usa busqueda manual por nombre/SKU.');
                if (fromRemoteScan) {
                    playScannerBeep('error');
                }
                if (fromRemoteScan || rawInput !== null || clearOnMissing) {
                    resetProductQuery({ keepFocus: true });
                }
                return false;
            }
            const product = state.maps.productByCode.get(code);
            if (!product) {
                notify('warning', 'No se encontro producto para ese codigo.');
                if (fromRemoteScan) {
                    playScannerBeep('error');
                }
                if (fromRemoteScan || rawInput !== null || clearOnMissing) {
                    resetProductQuery({ keepFocus: true });
                }
                return false;
            }
            addProductToCart(product, 1);
            if (fromRemoteScan) {
                playScannerBeep('ok');
            }
            resetProductQuery({ keepFocus: rawInput === null || fromRemoteScan });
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
            base_price: formatDecimal(Math.max(0, toNumber(line.base_price, 0)), 4, false),
            base_currency: normalizeCurrency(line.base_currency || 'VES'),
            precio_unitario: formatDecimal(Math.max(0, toNumber(line.precio_unitario, 0)), 4, false),
            descuento: formatDecimal(Math.max(0, toNumber(line.descuento, 0)), 2, false),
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
            const allowDecimal = getUnitMeta(unitCode).allowDecimal;
            const unitStep = getQtyStep(unitCode);
            if (isReadOnlyWebOrderContext()) {
                inputEl.value = formatDecimal(
                    normalizeQtyByUnit(line.cantidad, unitCode, unitStep >= 1 ? 1 : 0.0001),
                    unitStep >= 1 ? 0 : 4,
                    false
                );
                notifyReadOnlyWebOrder();
                return;
            }
            const rawValue = String(inputEl.value || '').trim();
            const normalizedRaw = normalizeLineQtyRawInput(rawValue, unitCode, finalize);
            if (normalizedRaw !== rawValue) {
                inputEl.value = normalizedRaw;
            }
            const fallbackQty = unitStep >= 1 ? 1 : 0.0001;

            if (normalizedRaw === '') {
                if (!finalize) {
                    const qtyOverrides = new Map([[String(lineKey || ''), 0]]);
                    syncRenderedLineQuantityState(lineKey, line, inputEl, 0);
                    refreshRenderedProductStockState();
                    recalcTotals(qtyOverrides);
                    return;
                }
                line.cantidad = fallbackQty;
                state.cart.set(lineKey, line);
                renderCart();
                refreshRenderedProductStockState();
                recalcTotals();
                scheduleReservationSync(120);
                return;
            }

            if (!finalize && allowDecimal && normalizedRaw.endsWith('.')) {
                return;
            }

            const requested = normalizeQtyByUnit(normalizedRaw, unitCode, fallbackQty);
            const product = normalizeCartLineType(line.tipo_linea || 'producto') === 'producto'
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
                if (!finalize) {
                    inputEl.value = formatDecimal(maxAllowed, unitStep >= 1 ? 0 : 4, false);
                }
                if (finalize) {
                    notify('warning', `Stock maximo disponible: ${formatDecimal(maxAllowed, unitStep >= 1 ? 0 : 4, true)}.`);
                }
            } else {
                line.cantidad = requested;
            }

            state.cart.set(lineKey, line);
            if (finalize) {
                renderCart();
            } else {
                syncRenderedLineQuantityState(lineKey, line, inputEl);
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
                if (payload.modo_cobro === 'credito') {
                    const creditAuthorization = resolveApprovalSubmission(
                        'payment_mode_credit',
                        buildCreditApprovalPayload(),
                        findApprovalElements('payment_mode_credit').password
                    );
                    if (creditAuthorization.admin_password) {
                        payload.admin_password = creditAuthorization.admin_password;
                    }
                    if (creditAuthorization.approval_request_id) {
                        payload.approval_request_id = creditAuthorization.approval_request_id;
                    }
                }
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
            if (isReadOnlyWebOrderContext()) {
                notifyReadOnlyWebOrder('Este pedido online solo se puede cobrar o liberar desde caja. No se puede guardar como borrador.');
                return false;
            }
            if (!(await ensureLiveRates('guardar el borrador', { repriceCart: true }))) {
                return false;
            }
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
            resetPaymentEntryFields();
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
                if (!state.isAdminPos) {
                    const proceed = await resolvePendingSaleBeforeExit();
                    if (!proceed) return false;
                    submitLogoutExit();
                    return true;
                }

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
                if (!state.isAdminPos) {
                    submitLogoutExit();
                    return true;
                }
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
            if (state.loading) {
                return;
            }
            const creditAbonoContext = isCreditAbonoContext();
            const creditSaleMode = isCreditSaleMode();
            const requiresCashSession = currentEquipoUsesCashRegister() && saleHasCashMovements();
            if (requiresCashSession && !state.cash?.abierta && !currentEquipoAutoOpenCash()) {
                notify('warning', 'Debes abrir caja antes de registrar pagos o cambio en efectivo.');
                return;
            }
            if (!(await ensureLiveRates(
                creditAbonoContext ? 'registrar el abono' : 'emitir la venta',
                { repriceCart: !creditAbonoContext }
            ))) {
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
                if (creditSaleMode) {
                    void resetApprovalState('payment_mode_credit', {
                        message: 'Sin autorizacion activa.',
                        clearPassword: true,
                        cancelPending: false,
                    });
                }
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
            if (state.cashOpenSubmitting) {
                return;
            }
            const aperturas = collectCashOpenRows();
            const note = String(cashOpenForm.note?.value || '').trim();
            const cashOpenApprovalPayload = buildCashOpenApprovalPayload();
            const authorization = resolveApprovalSubmission(
                'cash_open',
                cashOpenApprovalPayload,
                findApprovalElements('cash_open').password
            );
            if (!authorization.admin_password && !authorization.approval_request_id) {
                setApprovalStatus('cash_open', 'Debes validar una clave admin o solicitar aprobacion remota para abrir la caja.', 'is-warning');
                notify('warning', 'Debes validar una clave admin o solicitar aprobacion remota para abrir la caja.');
                openCashOpenAuthModal();
                return;
            }
            state.cashOpenSubmitting = true;
            setLoading(true);
            try {
                const response = await fetch(urls.cashOpen, {
                    method: 'POST',
                    headers: buildJsonHeaders(true),
                    body: JSON.stringify({
                        aperturas,
                        observaciones: note || null,
                        admin_password: authorization.admin_password || null,
                        approval_request_id: authorization.approval_request_id || null,
                    }),
                });
                const body = await response.json().catch(() => ({}));
                if (!response.ok || body?.ok === false) {
                    if (
                        response.status === 409
                        && (
                            Boolean(body?.data?.abierta)
                            || /ya se encuentra abierta/i.test(String(body?.message || ''))
                        )
                    ) {
                        state.cash = body.data || state.cash || null;
                        syncCashPill();
                        syncBranchFromCashState(true);
                        cashOpenAuthModal?.hide();
                        cashOpenModal?.hide();
                        void resetApprovalState('cash_open', { message: 'Sin autorizacion activa.' });
                        notify('info', body?.message || 'La caja ya estaba abierta.');
                        return;
                    }
                    notify('error', body?.message || 'No se pudo abrir caja.');
                    return;
                }
                state.cash = body.data || null;
                syncCashPill();
                syncBranchFromCashState(true);
                cashOpenModal?.hide();
                void resetApprovalState('cash_open', { message: 'Sin autorizacion activa.' });
                notify('success', body?.message || 'Caja abierta.');
            } catch {
                notify('error', 'Error de conexion abriendo caja.');
            } finally {
                state.cashOpenSubmitting = false;
                setLoading(false);
            }
        };

        const openCashOpenModal = () => {
            if (!(cashOpenModalEl instanceof HTMLElement) || !cashOpenModal) {
                notify('error', 'La ventana de apertura de caja no esta disponible.');
                return;
            }
            renderCashOpenRows();
            const stateRef = ensureApprovalState('cash_open');
            if (stateRef.status === 'idle') {
                setApprovalStatus('cash_open', 'Sin autorizacion activa.');
            }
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
            if (isReadOnlyWebOrderContext()) {
                notifyReadOnlyWebOrder();
                return;
            }
            clearCustomerErrors();
            const editingCustomerId = Number(state.customerEditingId || 0);
            const editingMode = editingCustomerId > 0;
            const documentType = normalizeCustomerDocumentType(customerForm.documentType?.value || 'cedula_v');
            const documentDigits = normalizeDigits(customerForm.rif?.value || '').slice(0, 10);
            const whatsappDigits = normalizeDigits(customerForm.phone?.value || '').slice(0, 15);
            const whatsappCountryCode = normalizePhoneCountryCode(customerForm.phoneCountry?.value || defaultPhoneCountryCode);
            const customerNameValue = String(customerForm.name?.value || '').trim().slice(0, 150);
            const customerEmailValue = String(customerForm.email?.value || '').trim().slice(0, 150);
            const customerAddressValueForSave = String(customerForm.address?.value || '').trim().slice(0, 255);
            if (customerForm.rif instanceof HTMLInputElement && customerForm.rif.value !== documentDigits) {
                customerForm.rif.value = documentDigits;
            }
            if (customerForm.phone instanceof HTMLInputElement && customerForm.phone.value !== whatsappDigits) {
                customerForm.phone.value = whatsappDigits;
            }
            if (customerForm.phoneCountry instanceof HTMLInputElement && customerForm.phoneCountry.value !== whatsappCountryCode) {
                customerForm.phoneCountry.value = whatsappCountryCode;
            }
            const selectedBranchId = Number(ui.branch?.value || 0);
            const payload = {
                rif: formatCustomerDocument(documentType, documentDigits),
                razon_social: customerNameValue,
                email: customerEmailValue || null,
                telefono: whatsappDigits !== '' ? `${whatsappCountryCode}${whatsappDigits}` : null,
                direccion_fiscal: customerAddressValueForSave || null,
                tipo: 'final',
                sucursal_id: Number.isFinite(selectedBranchId) && selectedBranchId > 0 ? selectedBranchId : null,
                activo: true,
            };
            if (editingMode) {
                const updateUrl = buildCustomerUpdateUrl(editingCustomerId);
                if (updateUrl === '') {
                    notify('error', 'No existe una ruta valida para actualizar clientes.');
                    return;
                }
                if (!state.isPrivilegedPos) {
                    const approvalPayload = buildCustomerEditApprovalPayload(editingCustomerId);
                    const authorization = resolveApprovalSubmission('customer_edit', approvalPayload, null);
                    if (!authorization.approval_request_id) {
                        notify('warning', 'La autorizacion para editar clientes ya no es valida. Solicita aprobacion nuevamente.');
                        customerModal?.hide();
                        openCustomerEditAccessFlow(editingCustomerId);
                        return;
                    }
                    if (authorization.approval_request_id) {
                        payload.approval_request_id = Number(authorization.approval_request_id || 0);
                    }
                }
            }
            if (documentDigits === '') {
                if (customerForm.rif instanceof HTMLElement) customerForm.rif.classList.add('is-invalid');
                if (customerForm.errors.rif instanceof HTMLElement) customerForm.errors.rif.textContent = 'Debes indicar documento fiscal.';
                return;
            }
            if (documentType.startsWith('rif_') && documentDigits.length < 8) {
                if (customerForm.rif instanceof HTMLElement) customerForm.rif.classList.add('is-invalid');
                if (customerForm.errors.rif instanceof HTMLElement) customerForm.errors.rif.textContent = 'Para RIF ingresa al menos 8 digitos.';
                return;
            }
            if (!documentType.startsWith('rif_') && documentDigits.length < 6) {
                if (customerForm.rif instanceof HTMLElement) customerForm.rif.classList.add('is-invalid');
                if (customerForm.errors.rif instanceof HTMLElement) customerForm.errors.rif.textContent = 'Para cedula ingresa al menos 6 digitos.';
                return;
            }
            if (payload.razon_social === '') {
                if (customerForm.name instanceof HTMLElement) customerForm.name.classList.add('is-invalid');
                if (customerForm.errors.razon_social instanceof HTMLElement) customerForm.errors.razon_social.textContent = 'Debes indicar nombre del cliente.';
                return;
            }
            if (whatsappDigits !== '' && whatsappDigits.length < 7) {
                if (customerForm.phone instanceof HTMLElement) customerForm.phone.classList.add('is-invalid');
                if (customerForm.errors.telefono instanceof HTMLElement) customerForm.errors.telefono.textContent = 'El WhatsApp debe tener al menos 7 digitos.';
                return;
            }

            setLoading(true);
            if (customerForm.submit instanceof HTMLButtonElement) customerForm.submit.disabled = true;
            try {
                const endpoint = editingMode ? buildCustomerUpdateUrl(editingCustomerId) : urls.customerStore;
                const response = await fetch(endpoint, {
                    method: editingMode ? 'PUT' : 'POST',
                    headers: buildJsonHeaders(true),
                    body: JSON.stringify(payload),
                });
                const body = await response.json().catch(() => ({}));
                if (response.status === 422) {
                    if (body?.errors && typeof body.errors === 'object') {
                        let hasMappedError = false;
                        let firstUnmappedMessage = '';
                        let firstMessage = '';
                        Object.entries(body.errors).forEach(([field, messages]) => {
                            const message = Array.isArray(messages) && messages.length ? String(messages[0]) : 'Campo invalido';
                            if (firstMessage === '') {
                                firstMessage = message;
                            }
                            const target = customerForm.errors[field];
                            if (target instanceof HTMLElement) {
                                target.textContent = message;
                                hasMappedError = true;
                            } else if (firstUnmappedMessage === '') {
                                firstUnmappedMessage = message;
                            }
                        });
                        if (firstMessage !== '') {
                            notify('warning', firstMessage);
                        } else if (firstUnmappedMessage !== '') {
                            notify('warning', firstUnmappedMessage);
                        } else if (!hasMappedError) {
                            notify('warning', body?.message || 'Datos invalidos para cliente.');
                        }
                    } else {
                        notify('warning', body?.message || 'Datos invalidos para cliente.');
                    }
                    return;
                }
                if (!response.ok || body?.ok === false) {
                    notify('error', body?.message || (editingMode ? 'No se pudo actualizar cliente.' : 'No se pudo registrar cliente.'));
                    return;
                }

                const row = body?.data;
                if (row && typeof row === 'object') {
                    const rowId = Number(row.id || editingCustomerId || 0);
                    const normalizedRow = {
                        ...row,
                        id: rowId,
                        label: String(row.label || customerLabel(row)),
                    };
                    const index = state.options.clientes.findIndex((entry) => Number(entry?.id || 0) === rowId);
                    if (index >= 0) {
                        state.options.clientes.splice(index, 1, normalizedRow);
                    } else {
                        state.options.clientes.unshift(normalizedRow);
                    }
                    renderCustomers(Number(state.customerId || rowId || 0) || null);
                }
                state.customerEditingId = 0;
                state.pendingCustomerEditId = 0;
                if (customerForm.form instanceof HTMLFormElement) {
                    customerForm.form.reset();
                }
                if (customerForm.documentType instanceof HTMLSelectElement) {
                    customerForm.documentType.value = 'cedula_v';
                }
                resetCustomerFormDefaults();
                customerModal?.hide();
                if (!state.isPrivilegedPos) {
                    void resetApprovalState('customer_edit', {
                        message: 'Sin autorizacion activa.',
                        clearPassword: true,
                        cancelPending: false,
                    });
                }
                notify('success', body?.message || (editingMode ? 'Cliente actualizado.' : 'Cliente registrado.'));
            } catch {
                notify('error', editingMode ? 'Error de conexion actualizando cliente.' : 'Error de conexion registrando cliente.');
            } finally {
                if (customerForm.submit instanceof HTMLButtonElement) customerForm.submit.disabled = false;
                setLoading(false);
            }
        };

        const appendQuickProductToState = (productId, payload) => {
            const id = Number(productId || 0);
            if (id <= 0) return;

            const categoryId = Number(payload?.categoria_id || 0);
            const taxId = Number(payload?.impuesto_id || 0);
            const unitCode = normalizeUnitCode(payload?.unidad || 'UND');
            const unitMeta = getUnitMeta(unitCode);
            const categoryName = categoryId > 0
                ? String(
                    state.options.categorias_producto.find((row) => Number(row?.id || 0) === categoryId)?.nombre || ''
                ).trim()
                : '';
            const nextProduct = {
                id,
                sku: trimText(payload?.sku || ''),
                nombre: trimText(payload?.nombre || ''),
                descripcion: trimText(payload?.descripcion || ''),
                impuesto_id: taxId > 0 ? taxId : null,
                precio_base: Math.max(0, toNumber(payload?.precio_base, 0)),
                moneda: normalizeCurrency(payload?.moneda || 'VES'),
                unidad: unitMeta.code,
                unidad_label: unitMeta.label,
                unidad_decimal: unitMeta.allowDecimal,
                categoria_id: categoryId > 0 ? categoryId : null,
                categoria_nombre: categoryName,
                codigo_barras: '',
                codigo_qr: '',
                tipo_producto: 'simple',
                modo_composicion: 'stock_propio',
                stock_disponible: 0,
                stock_min: 0,
                stock_max: null,
                stock_origen: 'stock',
                compuesto_sin_componentes: false,
                componentes: [],
                imagen_url: '',
                searchIndex: '',
            };
            nextProduct.searchIndex = [
                nextProduct.sku,
                nextProduct.nombre,
                nextProduct.descripcion,
                nextProduct.categoria_nombre,
                nextProduct.codigo_barras,
                nextProduct.codigo_qr,
            ].join(' ').toLowerCase();
            state.maps.productById.set(id, nextProduct);

            const registerCode = (rawCode) => {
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
                state.maps.productByCode.set(code, nextProduct);
            };
            registerCode(nextProduct.sku);
            registerCode(nextProduct.codigo_barras);
            registerCode(nextProduct.codigo_qr);

            state.options.productos = state.options.productos.filter((row) => Number(row?.id || 0) !== id);
            state.options.productos.unshift({
                id,
                sku: nextProduct.sku,
                nombre: nextProduct.nombre,
                descripcion: nextProduct.descripcion || null,
                unidad: nextProduct.unidad,
                impuesto_id: nextProduct.impuesto_id,
                precio_base: formatDecimal(nextProduct.precio_base, 2, false),
                moneda: nextProduct.moneda,
                categoria_id: nextProduct.categoria_id,
                categoria_nombre: nextProduct.categoria_nombre || null,
                tipo_producto: 'simple',
                modo_composicion: 'stock_propio',
                codigo_barras: null,
                codigo_qr: null,
                stock_disponible: '0.0000',
                stock_total: '0.0000',
                stock_reservado: '0.0000',
                stock_min: '0.0000',
                stock_max: null,
                stock_origen: 'stock',
                componentes_total: 0,
                compuesto_sin_componentes: false,
                componentes: [],
                imagen_url: '',
                label: `${nextProduct.sku} | ${nextProduct.nombre}`,
            });
        };

        const saveQuickProduct = async () => {
            if (urls.quickProduct === '') {
                notify('error', 'No existe una ruta valida para producto rapido.');
                return;
            }

            const sku = trimText(quickProductForm.sku?.value || '');
            const name = trimText(quickProductForm.name?.value || '');
            const description = trimText(quickProductForm.description?.value || '');
            const currency = normalizeCurrency(quickProductForm.currency?.value || 'VES');
            const unitCode = normalizeUnitCode(quickProductForm.unit?.value || 'UND');
            const categoryId = Number(quickProductForm.category?.value || 0);
            const taxId = Number(quickProductForm.tax?.value || 0);
            const price = Number(formatDecimal(Math.max(0, toNumber(quickProductForm.price?.value || 0, 0)), 2, false));
            const requiresAdminPassword = isQuickAdminPasswordRequired();
            const quickProductApprovalPayload = buildQuickProductApprovalPayload();
            const quickProductAuthorization = resolveApprovalSubmission(
                'quick_product',
                quickProductApprovalPayload,
                null
            );

            if (sku === '') {
                notify('warning', 'Debes indicar el SKU del producto.');
                focusInput(quickProductForm.sku);
                return;
            }
            if (name === '') {
                notify('warning', 'Debes indicar el nombre del producto.');
                focusInput(quickProductForm.name);
                return;
            }
            if (price <= 0) {
                notify('warning', 'Debes indicar un precio base mayor que cero.');
                focusInput(quickProductForm.price);
                return;
            }
            if (requiresAdminPassword && !quickProductAuthorization.approval_request_id) {
                notify('warning', 'Necesitas autorizacion administrativa para crear el producto rapido.');
                openQuickProductAuthModal();
                return;
            }

            const requestPayload = {
                sku,
                nombre: name,
                descripcion: description !== '' ? description : null,
                precio_base: price,
                moneda: currency,
                unidad: unitCode,
                impuesto_id: taxId > 0 ? taxId : null,
                categoria_id: categoryId > 0 ? categoryId : null,
                admin_password: requiresAdminPassword ? (quickProductAuthorization.admin_password || null) : null,
                approval_request_id: quickProductAuthorization.approval_request_id || null,
            };

            if (quickProductForm.submit instanceof HTMLButtonElement) {
                quickProductForm.submit.disabled = true;
            }
            setLoading(true);
            try {
                const response = await fetch(urls.quickProduct, {
                    method: 'POST',
                    headers: buildJsonHeaders(true),
                    body: JSON.stringify(requestPayload),
                });
                const body = await response.json().catch(() => ({}));

                if (body?.force_logout && String(body?.redirect_url || '').trim() !== '') {
                    notify('error', body?.message || 'Tu sesion POS fue cerrada por seguridad.');
                    window.setTimeout(() => {
                        window.location.href = String(body.redirect_url);
                    }, 200);
                    return;
                }

                if (!response.ok || body?.ok === false) {
                    notify(
                        response.status === 422 ? 'warning' : 'error',
                        extractApiErrorMessage(body, 'No se pudo crear el producto rapido.')
                    );
                    if (response.status === 422 && requiresAdminPassword) {
                        openQuickProductAuthModal();
                    }
                    return;
                }

                const createdProductId = Number(body?.data?.id || 0);
                appendQuickProductToState(createdProductId, requestPayload);
                renderProducts();
                renderQuickStockFormOptions();
                quickProductModal?.hide();
                void resetApprovalState('quick_product', { message: 'Sin autorizacion activa.' });
                notify('success', body?.message || 'Producto creado correctamente.');
            } catch {
                notify('error', 'Error de conexion creando producto rapido.');
            } finally {
                if (quickProductForm.submit instanceof HTMLButtonElement) {
                    quickProductForm.submit.disabled = false;
                }
                setLoading(false);
            }
        };

        const saveQuickStock = async () => {
            if (urls.quickStock === '') {
                notify('error', 'No existe una ruta valida para stock rapido.');
                return;
            }

            const resolvedQuickStockProduct = Number(quickStockForm.product?.value || 0) > 0
                ? (state.maps.productById.get(Number(quickStockForm.product?.value || 0)) || null)
                : syncQuickStockSelectionFromSearch({ allowPartial: true, notifyOnFailure: true });
            const productId = Number(resolvedQuickStockProduct?.id || quickStockForm.product?.value || 0);
            const product = resolvedQuickStockProduct || state.maps.productById.get(productId) || null;
            const unitCode = normalizeUnitCode(product?.unidad || quickStockForm.qty?.dataset.unitCode || 'UND');
            const unitMeta = getUnitMeta(unitCode);
            const warehouseId = Number(quickStockForm.warehouse?.value || 0);
            const rawQty = trimText(quickStockForm.qty?.value || '');
            const normalizedQtyRaw = normalizeLineQtyRawInput(rawQty, unitCode, true);
            const qty = unitMeta.allowDecimal
                ? Number(formatDecimal(Math.max(0, toNumber(normalizedQtyRaw || 0, 0)), 4, false))
                : Math.max(0, Math.round(toNumber(normalizedQtyRaw || 0, 0)));
            const hasCost = trimText(quickStockForm.cost?.value || '') !== '';
            const cost = hasCost
                ? Number(formatDecimal(Math.max(0, toNumber(normalizePositiveDecimalRawInput(quickStockForm.cost?.value || '', 4, true) || 0, 0)), 4, false))
                : null;
            const requiresAdminPassword = isQuickAdminPasswordRequired();
            const quickStockApprovalPayload = buildQuickStockApprovalPayload();
            const quickStockAuthorization = resolveApprovalSubmission(
                'quick_stock',
                quickStockApprovalPayload,
                null
            );

            if (productId <= 0) {
                notify('warning', 'Debes seleccionar un producto.');
                focusInput(quickStockForm.productSearch);
                return;
            }
            if (!unitMeta.allowDecimal && /[.,]/.test(rawQty)) {
                notify('warning', `El producto ${product?.nombre || ''} solo admite cantidades enteras.`);
                focusInput(quickStockForm.qty);
                return;
            }
            if (qty <= 0) {
                notify('warning', 'Debes indicar una cantidad mayor que cero.');
                focusInput(quickStockForm.qty);
                return;
            }
            if (hasCost && cost !== null && cost < 0) {
                notify('warning', 'El costo promedio no puede ser negativo.');
                focusInput(quickStockForm.cost);
                return;
            }
            if (requiresAdminPassword && !quickStockAuthorization.approval_request_id) {
                notify('warning', 'Necesitas autorizacion administrativa para guardar el ajuste de stock.');
                openQuickStockAuthModal();
                return;
            }

            const requestPayload = {
                producto_id: productId,
                cantidad: qty,
                almacen_id: warehouseId > 0 ? warehouseId : null,
                costo_promedio: cost,
                admin_password: requiresAdminPassword ? (quickStockAuthorization.admin_password || null) : null,
                approval_request_id: quickStockAuthorization.approval_request_id || null,
            };

            if (quickStockForm.submit instanceof HTMLButtonElement) {
                quickStockForm.submit.disabled = true;
            }
            setLoading(true);
            try {
                const response = await fetch(urls.quickStock, {
                    method: 'POST',
                    headers: buildJsonHeaders(true),
                    body: JSON.stringify(requestPayload),
                });
                const body = await response.json().catch(() => ({}));

                if (body?.force_logout && String(body?.redirect_url || '').trim() !== '') {
                    notify('error', body?.message || 'Tu sesion POS fue cerrada por seguridad.');
                    window.setTimeout(() => {
                        window.location.href = String(body.redirect_url);
                    }, 200);
                    return;
                }

                if (!response.ok || body?.ok === false) {
                    notify(
                        response.status === 422 ? 'warning' : 'error',
                        extractApiErrorMessage(body, 'No se pudo actualizar el stock rapido.')
                    );
                    if (response.status === 422 && requiresAdminPassword) {
                        openQuickStockAuthModal();
                    }
                    return;
                }

                const updatedProduct = state.maps.productById.get(productId);
                if (updatedProduct) {
                    updatedProduct.stock_disponible = Number(formatDecimal(
                        Math.max(0, toNumber(updatedProduct.stock_disponible, 0) + qty),
                        4,
                        false
                    ));
                    state.maps.productById.set(productId, updatedProduct);
                }
                renderProducts();
                refreshRenderedProductStockState();

                await refreshLiveStockSnapshot();
                quickStockModal?.hide();
                void resetApprovalState('quick_stock', { message: 'Sin autorizacion activa.' });
                notify('success', body?.message || 'Stock actualizado correctamente.');
            } catch {
                notify('error', 'Error de conexion actualizando stock rapido.');
            } finally {
                if (quickStockForm.submit instanceof HTMLButtonElement) {
                    quickStockForm.submit.disabled = false;
                }
                setLoading(false);
            }
        };

        const barcodeFormats = ['qr_code', 'code_128', 'code_39', 'code_93', 'codabar', 'ean_13', 'ean_8', 'upc_a', 'upc_e', 'itf', 'data_matrix', 'pdf417'];
        const isScannerTouchPrimaryViewport = () => (
            canUseProductScanner()
            || window.matchMedia('(pointer: coarse)').matches
            || window.matchMedia('(hover: none)').matches
        );
        const isTouchScannerViewport = () => isScannerTouchPrimaryViewport();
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
        const getActiveScannerDeviceId = () => {
            if (scanner.activeDeviceId !== '') return scanner.activeDeviceId;
            const track = scanner.stream?.getVideoTracks?.()[0] || null;
            const settings = track?.getSettings?.();
            const fromTrack = trimText(settings?.deviceId || '');
            if (fromTrack !== '') return fromTrack;
            const fromLabel = trimText(track?.label || '');
            if (fromLabel !== '' && scanner.cameraDevices.length > 0) {
                const match = scanner.cameraDevices.find((device) => trimText(device.label || '') === fromLabel);
                if (match) return trimText(match.deviceId || '');
            }
            return '';
        };
        const syncScannerCameraSwitchState = () => {
            if (!(scanner.cameraSwitch instanceof HTMLButtonElement)) return;
            const total = Array.isArray(scanner.cameraDevices) ? scanner.cameraDevices.length : 0;
            const disabled = total <= 1;
            scanner.cameraSwitch.disabled = disabled;
            scanner.cameraSwitch.setAttribute('aria-disabled', disabled ? 'true' : 'false');
            scanner.cameraSwitch.setAttribute(
                'title',
                disabled ? 'Sin otra camara disponible' : 'Cambiar camara'
            );
            scanner.cameraSwitch.setAttribute(
                'aria-label',
                disabled ? 'Sin otra camara disponible' : 'Cambiar camara'
            );
        };
        const fillCameraDevices = async () => {
            if (!navigator.mediaDevices?.enumerateDevices) {
                scanner.cameraDevices = [];
                syncScannerCameraSwitchState();
                return [];
            }
            const devices = await navigator.mediaDevices.enumerateDevices();
            const cameras = devices
                .filter((device) => device.kind === 'videoinput')
                .map((device, index) => ({
                    deviceId: trimText(device.deviceId || ''),
                    label: trimText(device.label || '') || `Camara ${index + 1}`,
                }))
                .filter((device) => device.deviceId !== '');
            scanner.cameraDevices = cameras;
            const activeId = getActiveScannerDeviceId();
            if (activeId !== '') {
                scanner.activeDeviceId = activeId;
            } else if (cameras.length > 0 && scanner.activeDeviceId === '') {
                scanner.activeDeviceId = cameras[0].deviceId;
            }
            syncScannerCameraSwitchState();
            return cameras;
        };
        const getRearCameraScore = (label = '') => {
            const normalized = trimText(label).toLowerCase();
            if (normalized === '') return 0;
            let score = 0;
            if (/back|rear|trasera|posterior|environment|world|outward/.test(normalized)) score += 6;
            if (/frontal|front|selfie|user|face/.test(normalized)) score -= 5;
            if (/wide|ultra|tele|macro/.test(normalized)) score += 1;
            return score;
        };
        const getPreferredRearCameraDeviceId = () => {
            if (!Array.isArray(scanner.cameraDevices) || scanner.cameraDevices.length === 0) return '';
            const ranked = scanner.cameraDevices
                .map((device, index) => ({
                    deviceId: trimText(device.deviceId || ''),
                    score: getRearCameraScore(device.label || ''),
                    index,
                }))
                .filter((device) => device.deviceId !== '')
                .sort((a, b) => {
                    if (b.score !== a.score) return b.score - a.score;
                    return b.index - a.index;
                });
            if (ranked.length === 0) return '';
            if (ranked[0].score > 0) return ranked[0].deviceId;
            return ranked[0].deviceId;
        };
        const switchScannerCamera = async () => {
            const devices = await fillCameraDevices();
            if (!Array.isArray(devices) || devices.length <= 1) {
                notify('info', 'No hay otra camara disponible.');
                return;
            }
            const currentId = getActiveScannerDeviceId();
            const index = devices.findIndex((device) => device.deviceId === currentId);
            const nextIndex = index >= 0 ? (index + 1) % devices.length : 0;
            const nextDeviceId = trimText(devices[nextIndex]?.deviceId || '');
            if (nextDeviceId === '') return;
            await startScanner({ deviceId: nextDeviceId });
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
            const mappedApprovalAction = scannerApprovalTargetMap[String(target || '').trim().toLowerCase()] || '';
            if (mappedApprovalAction !== '') {
                if (fillApprovalPasswordFromScanner(mappedApprovalAction, code)) {
                    setScannerStatus('Clave admin escaneada.', 'success');
                    stopScanner();
                    scannerModal?.hide();
                    return false;
                }
            }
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
            if (target === 'quick-product-sku') {
                if (quickProductForm.sku instanceof HTMLInputElement) {
                    quickProductForm.sku.value = code.slice(0, 60);
                }
                setScannerStatus('SKU capturado.', 'success');
                stopScanner();
                scannerModal?.hide();
                window.setTimeout(() => focusInput(quickProductForm.name ?? quickProductForm.sku), 90);
                return false;
            }
            if (target === 'quick-stock-product') {
                const resolved = resolveQuickStockProductFromQuery(code, { allowPartial: false });
                if (!resolved.product) {
                    if (resolved.reason === 'ambiguous_code') {
                        setScannerStatus(`Codigo ambiguo: ${code}`, 'error');
                        notify('warning', 'Codigo ambiguo: existe en mas de un producto. Usa la busqueda manual.');
                    } else {
                        setScannerStatus(`Codigo no encontrado: ${code}`, 'error');
                        notify('warning', 'No se encontro un producto simple para ese codigo.');
                    }
                    return true;
                }
                setQuickStockSelectedProduct(resolved.product);
                setScannerStatus(`Producto seleccionado: ${String(resolved.product.nombre || resolved.product.sku || code)}`, 'success');
                stopScanner();
                scannerModal?.hide();
                window.setTimeout(() => focusInput(quickStockForm.qty), 90);
                return false;
            }
            const isTouchProductScan = target === 'product' && isTouchScannerViewport();
            const added = addByScannedCode(code);
            if (isTouchProductScan) {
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
        const startScanner = async (options = {}) => {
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
                const preferRearCamera = isTouchScannerViewport();
                const requestedDeviceId = trimText(options?.deviceId || '');
                const rememberedDeviceId = trimText(scanner.activeDeviceId || '');
                const selected = requestedDeviceId !== ''
                    ? requestedDeviceId
                    : (preferRearCamera ? '' : rememberedDeviceId);
                const constraint = selected !== ''
                    ? { deviceId: { exact: selected } }
                    : { facingMode: { ideal: 'environment' } };
                const stream = await requestCameraStream(constraint);
                scanner.stream = stream;
                scanner.video.srcObject = stream;
                await scanner.video.play();
                scanner.active = true;
                const track = stream?.getVideoTracks?.()[0] || null;
                const settings = track?.getSettings?.();
                const activeDeviceId = trimText(settings?.deviceId || selected || '');
                scanner.activeDeviceId = activeDeviceId;
                if (scanner.wrap instanceof HTMLElement) {
                    scanner.wrap.classList.add('is-scanning');
                }
                setScannerStatus(getScannerTargetMeta().prompt);
                await fillCameraDevices();
                const shouldForceRearDefault = preferRearCamera
                    && requestedDeviceId === ''
                    && options?.skipRearDefault !== true;
                if (shouldForceRearDefault) {
                    const preferredRearDeviceId = trimText(getPreferredRearCameraDeviceId() || '');
                    if (preferredRearDeviceId !== '' && preferredRearDeviceId !== trimText(scanner.activeDeviceId || '')) {
                        await startScanner({ deviceId: preferredRearDeviceId, skipRearDefault: true });
                        return;
                    }
                }
                scanLoop();
            } catch {
                setScannerStatus('No fue posible iniciar camara.', 'error');
            }
        };
        const restartScannerAfterViewportRotate = () => {
            if (!(scannerModalEl instanceof HTMLElement) || !scannerModalEl.classList.contains('show')) return;
            if (!scanner.active) return;
            const activeDeviceId = trimText(getActiveScannerDeviceId() || scanner.activeDeviceId || '');
            window.setTimeout(() => {
                if (!(scannerModalEl instanceof HTMLElement) || !scannerModalEl.classList.contains('show')) return;
                if (!scanner.active) return;
                void startScanner({ deviceId: activeDeviceId });
            }, 180);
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

        const customerDocumentLabel = (row) => {
            const rif = String(row?.rif || '').trim();
            return rif !== '' ? rif : 'Documento no registrado';
        };

        const customerNameLabel = (row) => {
            const name = String(row?.razon_social || '').trim();
            return name !== '' ? name : 'Cliente sin nombre';
        };

        const customerPhoneLabel = (row) => {
            const phone = String(row?.telefono || '').trim();
            return phone !== '' ? phone : 'No registrado';
        };

        const buildCustomerWhatsappGreeting = (row) => {
            const customer = customerNameLabel(row);
            const equipo = trimText(getCurrentPosEquipoLabel());
            const intro = customer !== 'Cliente sin nombre'
                ? `Hola ${customer}.`
                : 'Hola.';
            return [
                intro,
                `Te saluda el equipo de ${equipo !== '' ? equipo : 'nuestra caja POS'}.`,
                'Gracias por preferirnos.',
                'Quedamos atentos para ayudarte con tu compra y cualquier consulta.',
            ].join(' ');
        };

        const buildCustomerWhatsappLink = (row) => {
            const phone = trimText(row?.telefono || '');
            if (phone === '') return '';
            return buildWhatsappUrl(phone, buildCustomerWhatsappGreeting(row));
        };

        const customerAddressValue = (row) => {
            const address = String(row?.direccion_fiscal || row?.direccion || '').trim();
            return address !== '' ? address : '';
        };

        const customerAddressLabel = (row) => {
            const address = customerAddressValue(row);
            return address !== '' ? address : 'No registrada';
        };

        const customerIdentityId = (row) => Number(row?.id || 0);

        const customerIdentityDocument = (row) => trimText(row?.rif).toUpperCase();

        const preferCustomerText = (...values) => {
            for (const value of values) {
                const normalized = trimText(value);
                if (normalized !== '') return normalized;
            }
            return '';
        };

        const buildCustomerOptionFromWebCart = (snapshot) => {
            const cart = snapshot && typeof snapshot === 'object' ? snapshot : null;
            if (!cart) return null;
            const order = cart.pedido_online && typeof cart.pedido_online === 'object'
                ? cart.pedido_online
                : null;
            const id = Number(cart.cliente_id || order?.cliente_id || 0);
            const rif = preferCustomerText(cart.cliente_documento, order?.cliente_documento);
            const razonSocial = preferCustomerText(cart.cliente_nombre, order?.cliente_nombre);
            const telefono = preferCustomerText(order?.cliente_telefono);
            const direccion = preferCustomerText(order?.cliente_direccion);

            if (id <= 0 && rif === '' && razonSocial === '') {
                return null;
            }

            return {
                id: id > 0 ? id : null,
                rif,
                razon_social: razonSocial,
                telefono: telefono !== '' ? telefono : null,
                direccion_fiscal: direccion !== '' ? direccion : null,
                direccion: direccion !== '' ? direccion : null,
                tipo: 'final',
                activo: true,
            };
        };

        const upsertCustomerOption = (candidate) => {
            const customer = candidate && typeof candidate === 'object' ? candidate : null;
            if (!customer) return { row: null, changed: false };

            const customerId = customerIdentityId(customer);
            const customerDocument = customerIdentityDocument(customer);
            const index = state.options.clientes.findIndex((row) => {
                const rowId = customerIdentityId(row);
                if (customerId > 0 && rowId === customerId) return true;
                return customerDocument !== '' && customerIdentityDocument(row) === customerDocument;
            });

            if (index < 0) {
                if (customerId <= 0) {
                    return { row: null, changed: false };
                }
                const nextRow = {
                    ...customer,
                    id: customerId > 0 ? customerId : (customer.id ?? null),
                };
                state.options.clientes.unshift(nextRow);
                return { row: nextRow, changed: true };
            }

            const current = state.options.clientes[index] && typeof state.options.clientes[index] === 'object'
                ? state.options.clientes[index]
                : {};
            const nextRow = {
                ...current,
                ...customer,
                id: customerId > 0 ? customerId : (customerIdentityId(current) > 0 ? customerIdentityId(current) : (customer.id ?? null)),
                rif: preferCustomerText(customer.rif, current.rif),
                razon_social: preferCustomerText(customer.razon_social, current.razon_social),
                telefono: preferCustomerText(customer.telefono, current.telefono) || null,
                direccion_fiscal: preferCustomerText(customer.direccion_fiscal, current.direccion_fiscal, current.direccion) || null,
                direccion: preferCustomerText(customer.direccion, current.direccion, current.direccion_fiscal) || null,
            };
            const changed = JSON.stringify(current) !== JSON.stringify(nextRow);
            state.options.clientes.splice(index, 1, nextRow);
            return { row: nextRow, changed };
        };

        const refreshCustomerOptionViews = () => {
            if (ui.customerSelect instanceof HTMLSelectElement) {
                ui.customerSelect.innerHTML = ['<option value=\"\">Selecciona un cliente</option>']
                    .concat(state.options.clientes.map((row) => `<option value=\"${Number(row.id || 0)}\">${e(customerLabel(row))}</option>`))
                    .join('');
            }
            renderCustomerListModal(
                customerListUi.search instanceof HTMLInputElement
                    ? String(customerListUi.search.value || '')
                    : ''
            );
        };

        const customerSelectedMarkup = (row) => {
            if (!row || typeof row !== 'object') return 'Selecciona un cliente para continuar';
            const whatsappUrl = buildCustomerWhatsappLink(row);
            const phone = customerPhoneLabel(row);
            const phoneMarkup = whatsappUrl !== ''
                ? `Tlf: <a href="${e(whatsappUrl)}" target="_blank" rel="noopener noreferrer" class="ventas-pos-customer-selected-phone-link" title="Abrir WhatsApp del cliente">${e(phone)}</a>`
                : `Tlf: ${e(phone)}`;
            return `
                <span class="ventas-pos-customer-selected-doc">${e(customerDocumentLabel(row))}</span>
                <strong class="ventas-pos-customer-selected-name">${e(customerNameLabel(row))}</strong>
                <span class="ventas-pos-customer-selected-meta">${phoneMarkup}</span>
                <span class="ventas-pos-customer-selected-meta">Dir: ${e(customerAddressLabel(row))}</span>
            `;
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
                ui.customerSelected.innerHTML = selected
                    ? customerSelectedMarkup(selected)
                    : 'Selecciona un cliente para continuar';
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
            const needle = normalizeSearchText(query);
            const needleCompact = normalizeSearchCompact(query);
            if (needle === '' && needleCompact === '') return state.options.clientes.slice(0, limit);
            return state.options.clientes
                .filter((row) => {
                    const rif = normalizeSearchText(row.rif || '');
                    const nombre = normalizeSearchText(row.razon_social || '');
                    const telefono = normalizeSearchText(row.telefono || '');
                    const direccion = normalizeSearchText(customerAddressValue(row));
                    const rifCompact = normalizeSearchCompact(row.rif || '');
                    const nombreCompact = normalizeSearchCompact(row.razon_social || '');
                    const telefonoCompact = normalizeSearchCompact(row.telefono || '');
                    const direccionCompact = normalizeSearchCompact(customerAddressValue(row));
                    return rif.includes(needle)
                        || nombre.includes(needle)
                        || telefono.includes(needle)
                        || direccion.includes(needle)
                        || (needleCompact !== '' && (
                            rifCompact.includes(needleCompact)
                            || nombreCompact.includes(needleCompact)
                            || telefonoCompact.includes(needleCompact)
                            || direccionCompact.includes(needleCompact)
                        ));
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
                    <span class=\"ventas-pos-customer-suggestion-doc\">${e(customerDocumentLabel(row))}</span>
                    <strong class=\"ventas-pos-customer-suggestion-name\">${e(customerNameLabel(row))}</strong>
                    <span class=\"ventas-pos-customer-suggestion-meta\">Tlf: ${e(customerPhoneLabel(row))}</span>
                    <span class=\"ventas-pos-customer-suggestion-meta\">Dir: ${e(customerAddressLabel(row))}</span>
                </button>
            `).join('');
            ui.customerSuggestions.classList.add('is-open');
        };

        const selectCustomerById = (customerId) => {
            if (isReadOnlyWebOrderContext()) {
                notifyReadOnlyWebOrder();
                return false;
            }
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
                <article class=\"ventas-pos-customer-list-row\" data-customer-id=\"${Number(row.id || 0)}\">
                    <button type=\"button\" class=\"ventas-pos-customer-list-row-main js-pos-customer-list-row\" data-customer-id=\"${Number(row.id || 0)}\">
                        <span class=\"ventas-pos-customer-list-rif\">${e(customerDocumentLabel(row))}</span>
                        <strong class=\"ventas-pos-customer-list-name\">${e(customerNameLabel(row))}</strong>
                        <small class=\"ventas-pos-customer-list-meta\">Tlf: ${e(customerPhoneLabel(row))}</small>
                        <small class=\"ventas-pos-customer-list-meta\">Dir: ${e(customerAddressLabel(row))}</small>
                    </button>
                    <div class=\"ventas-pos-customer-list-actions\">
                        <button
                            type=\"button\"
                            class=\"btn page-btn-soft btn-icon-only js-pos-customer-edit\"
                            data-customer-id=\"${Number(row.id || 0)}\"
                            title=\"Editar cliente\"
                            aria-label=\"Editar cliente\"
                        >
                            <i class=\"bi bi-pencil-square\"></i>
                        </button>
                    </div>
                </article>
            `).join('');
        };

        const findQuickStockProducts = (query = '', limit = 300) => {
            const rows = getQuickStockSearchRows();
            const normalizedQuery = trimText(query).toLowerCase();
            if (normalizedQuery === '') {
                return rows.slice(0, limit);
            }
            return rows
                .filter((row) => {
                    const label = buildQuickStockProductLabel(row).toLowerCase();
                    const searchIndex = String(row?.searchIndex || '').toLowerCase();
                    return label.includes(normalizedQuery) || searchIndex.includes(normalizedQuery);
                })
                .slice(0, limit);
        };

        const renderQuickStockProductPicker = (query = '') => {
            if (!(quickStockProductPickerUi.list instanceof HTMLElement)) return;
            const selectedProductId = Number(quickStockForm.product?.value || 0);
            const rows = findQuickStockProducts(query, 320);
            if (!rows.length) {
                quickStockProductPickerUi.list.innerHTML = '<div class=\"ventas-pos-empty\">No hay productos para mostrar.</div>';
                return;
            }
            quickStockProductPickerUi.list.innerHTML = rows.map((row) => {
                const unitMeta = getUnitMeta(row.unidad || 'UND');
                const decimals = unitMeta.allowDecimal ? 4 : 0;
                const stock = formatDecimal(Math.max(0, toNumber(row.stock_disponible, 0)), decimals, true);
                const stockState = getProductStockState(row);
                const stockClass = stockState === 'out'
                    ? 'is-danger'
                    : stockState === 'low'
                        ? 'is-warning'
                        : 'is-ok';
                const stockLabel = stockState === 'out'
                    ? 'Sin stock'
                    : stockState === 'low'
                        ? 'Bajo minimo'
                        : 'Disponible';
                return `
                    <button
                        type=\"button\"
                        class=\"ventas-pos-product-picker-row js-pos-quick-stock-picker-row ${Number(row.id || 0) === selectedProductId ? 'is-selected' : ''}\"
                        data-product-id=\"${Number(row.id || 0)}\"
                    >
                        <span class=\"ventas-pos-product-picker-code\">${e(buildQuickStockProductLabel(row))}</span>
                        <strong class=\"ventas-pos-product-picker-name\">${e(String(row.nombre || 'Producto'))}</strong>
                        <span class=\"ventas-pos-product-picker-meta ${stockClass}\">Stock: ${e(stock)} | ${e(unitMeta.code)} | ${e(stockLabel)}</span>
                    </button>
                `;
            }).join('');
        };

        const openQuickStockProductPicker = () => {
            if (quickStockProductPickerUi.search instanceof HTMLInputElement) {
                quickStockProductPickerUi.search.value = '';
            }
            renderQuickStockProductPicker('');
            quickStockProductPickerModal?.show();
        };

        const renderCustomers = (selectedId = null) => {
            if (!(ui.customerSelect instanceof HTMLSelectElement)) return;
            refreshCustomerOptionViews();
            setSelectedCustomer(selectedId);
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
            ui.category.value = String(state.category || '');
            renderCategoryFilterModalOptions();
            syncCategoryFilterTrigger();
        };

        const getActiveCategoryLabel = () => {
            const selectedId = Number(state.category || 0);
            if (selectedId <= 0) return 'Todas las categorias';
            const row = state.options.categorias_producto.find((item) => Number(item?.id || 0) === selectedId);
            return String(row?.nombre || 'Categoria').trim() || 'Categoria';
        };

        const syncCategoryFilterTrigger = () => {
            if (!(ui.categoryModalTrigger instanceof HTMLButtonElement)) return;
            const activeLabel = getActiveCategoryLabel();
            const hasCategory = Number(state.category || 0) > 0;
            ui.categoryModalTrigger.hidden = false;
            ui.categoryModalTrigger.classList.toggle('is-active', hasCategory);
            ui.categoryModalTrigger.setAttribute('title', `Filtrar categoria: ${activeLabel}`);
            ui.categoryModalTrigger.setAttribute('aria-label', `Filtrar categoria: ${activeLabel}`);
        };

        const renderCategoryFilterModalOptions = () => {
            if (!(categoryFilterModalList instanceof HTMLElement)) return;
            const rows = [
                { id: '', nombre: 'Todas las categorias' },
                ...state.options.categorias_producto,
            ];
            const activeId = String(state.category || '');
            categoryFilterModalList.innerHTML = rows.map((row) => {
                const value = Number(row?.id || 0) > 0 ? String(Number(row.id)) : '';
                const name = String(row?.nombre || 'Categoria').trim() || 'Categoria';
                const isActive = value === activeId;
                return `
                    <button
                        type="button"
                        class="btn page-btn-soft ventas-pos-category-modal-option js-pos-category-modal-option ${isActive ? 'is-active active' : ''}"
                        data-category-id="${e(value)}"
                        aria-pressed="${isActive ? 'true' : 'false'}"
                    >
                        <span>${e(name)}</span>
                        ${isActive ? '<i class="bi bi-check2" aria-hidden="true"></i>' : ''}
                    </button>
                `;
            }).join('');
        };

        const applyCategoryFilter = (value) => {
            const normalized = Number(value || 0);
            state.category = normalized > 0 ? String(normalized) : '';
            if (ui.category instanceof HTMLSelectElement) {
                ui.category.value = state.category;
            }
            renderProducts();
            renderCategoryFilterModalOptions();
            syncCategoryFilterTrigger();
        };

        const isQuickAdminPasswordRequired = () => !Boolean(
            state.options?.secure_exit?.admin_direct ?? state.isAdminPos
        );

        const isActiveOptionRow = (row) => (
            !Object.prototype.hasOwnProperty.call(row || {}, 'activo')
            || Boolean(row?.activo)
        );

        const getQuickStockSearchRows = () => Array.from(state.maps.productById.values())
            .filter((row) => String(row?.tipo_producto || 'simple').trim().toLowerCase() === 'simple')
            .sort((a, b) => String(a?.nombre || '').localeCompare(String(b?.nombre || ''), 'es'));

        const buildQuickStockProductLabel = (product) => {
            const preferredCode = trimText(product?.sku || '')
                || trimText(product?.codigo_barras || '')
                || trimText(product?.codigo_qr || '')
                || 'SIN-SKU';
            const name = trimText(product?.nombre || '') || 'Producto';
            return `${preferredCode} | ${name}`;
        };

        const getQuickProductHelperMessage = () => (
            isQuickAdminPasswordRequired()
                ? 'Solo administrador directo o una aprobacion admin autorizan este registro rapido. La validacion se pedira al guardar.'
                : 'Usuario administrador detectado. No se requiere clave adicional.'
        );

        const getQuickStockHelperMessage = (product = null) => {
            const baseMessage = isQuickAdminPasswordRequired()
                ? 'Solo administrador directo o una aprobacion admin autorizan este ajuste rapido. La validacion se pedira al guardar.'
                : 'Usuario administrador detectado. No se requiere clave adicional.';
            if (!product) {
                return `${baseMessage} Busca por nombre, SKU o codigo para elegir el producto.`;
            }
            const unitMeta = getUnitMeta(product.unidad || 'UND');
            const qtyMessage = unitMeta.allowDecimal ? 'Admite decimales.' : 'Solo cantidades enteras.';
            return `${baseMessage} Seleccionado: ${buildQuickStockProductLabel(product)}. ${qtyMessage}`;
        };

        const updateQuickStockQtyFieldMeta = (product = null) => {
            if (!(quickStockForm.qty instanceof HTMLInputElement)) return;
            const unitCode = normalizeUnitCode(product?.unidad || 'UND');
            const unitMeta = getUnitMeta(unitCode);
            quickStockForm.qty.dataset.unitCode = unitMeta.code;
            quickStockForm.qty.dataset.allowDecimal = unitMeta.allowDecimal ? '1' : '0';
            quickStockForm.qty.setAttribute('inputmode', unitMeta.allowDecimal ? 'decimal' : 'numeric');
            quickStockForm.qty.placeholder = product
                ? (unitMeta.allowDecimal
                    ? `Cantidad en ${unitMeta.code} (ej. 1.2500)`
                    : `Cantidad en ${unitMeta.code} (ej. 12)`)
                : 'Cantidad a sumar';
            const normalizedValue = normalizeLineQtyRawInput(quickStockForm.qty.value || '', unitMeta.code, false);
            if (normalizedValue !== String(quickStockForm.qty.value || '')) {
                quickStockForm.qty.value = normalizedValue;
            }
        };

        const clearQuickStockSelectedProduct = (options = {}) => {
            const preserveSearch = Boolean(options?.preserveSearch);
            if (quickStockForm.product instanceof HTMLInputElement) {
                quickStockForm.product.value = '';
            }
            if (!preserveSearch && quickStockForm.productSearch instanceof HTMLInputElement) {
                quickStockForm.productSearch.value = '';
            }
            updateQuickStockQtyFieldMeta(null);
            if (quickStockForm.helper instanceof HTMLElement) {
                quickStockForm.helper.textContent = getQuickStockHelperMessage(null);
            }
        };

        const setQuickStockSelectedProduct = (product, options = {}) => {
            const validProduct = product && Number(product?.id || 0) > 0 ? product : null;
            if (!validProduct) {
                clearQuickStockSelectedProduct(options);
                return;
            }
            if (quickStockForm.product instanceof HTMLInputElement) {
                quickStockForm.product.value = String(Number(validProduct.id || 0));
            }
            if (!Boolean(options?.keepSearchValue) && quickStockForm.productSearch instanceof HTMLInputElement) {
                quickStockForm.productSearch.value = buildQuickStockProductLabel(validProduct);
            }
            updateQuickStockQtyFieldMeta(validProduct);
            if (quickStockForm.helper instanceof HTMLElement) {
                quickStockForm.helper.textContent = getQuickStockHelperMessage(validProduct);
            }
        };

        const resolveQuickStockProductFromQuery = (rawQuery, options = {}) => {
            const queryText = trimText(rawQuery);
            if (queryText === '') return { product: null, reason: 'empty' };
            const allowPartial = Boolean(options?.allowPartial);
            const normalizedCode = normalizeProductCode(queryText);
            if (normalizedCode !== '' && state.maps.ambiguousProductCodes.has(normalizedCode)) {
                return { product: null, reason: 'ambiguous_code' };
            }
            if (normalizedCode !== '') {
                const exactCodeProduct = state.maps.productByCode.get(normalizedCode);
                if (exactCodeProduct && String(exactCodeProduct?.tipo_producto || 'simple').trim().toLowerCase() === 'simple') {
                    return { product: exactCodeProduct, reason: 'exact_code' };
                }
            }

            const rows = getQuickStockSearchRows();
            const query = queryText.toLowerCase();
            const exactMatches = rows.filter((row) => {
                const candidates = [
                    trimText(row?.sku || '').toLowerCase(),
                    trimText(row?.nombre || '').toLowerCase(),
                    trimText(row?.codigo_barras || '').toLowerCase(),
                    trimText(row?.codigo_qr || '').toLowerCase(),
                    buildQuickStockProductLabel(row).toLowerCase(),
                ].filter((value) => value !== '');
                return candidates.includes(query);
            });
            if (exactMatches.length === 1) {
                return { product: exactMatches[0], reason: 'exact' };
            }
            if (exactMatches.length > 1) {
                return { product: null, reason: 'multiple_exact' };
            }
            if (!allowPartial) {
                return { product: null, reason: 'no_match' };
            }

            const partialMatches = rows.filter((row) => {
                const label = buildQuickStockProductLabel(row).toLowerCase();
                const searchIndex = String(row?.searchIndex || '').toLowerCase();
                return label.includes(query) || searchIndex.includes(query);
            });
            if (partialMatches.length === 1) {
                return { product: partialMatches[0], reason: 'partial_unique' };
            }
            return {
                product: null,
                reason: partialMatches.length > 1 ? 'multiple_partial' : 'no_match',
            };
        };

        const syncQuickStockSelectionFromSearch = (options = {}) => {
            if (!(quickStockForm.productSearch instanceof HTMLInputElement)) return null;
            const queryText = trimText(quickStockForm.productSearch.value || '');
            if (queryText === '') {
                clearQuickStockSelectedProduct();
                return null;
            }

            const resolved = resolveQuickStockProductFromQuery(queryText, {
                allowPartial: Boolean(options?.allowPartial),
            });
            if (resolved.product) {
                setQuickStockSelectedProduct(resolved.product);
                return resolved.product;
            }

            if (quickStockForm.product instanceof HTMLInputElement) {
                quickStockForm.product.value = '';
            }
            updateQuickStockQtyFieldMeta(null);
            if (quickStockForm.helper instanceof HTMLElement) {
                quickStockForm.helper.textContent = getQuickStockHelperMessage(null);
            }

            if (Boolean(options?.notifyOnFailure)) {
                if (resolved.reason === 'ambiguous_code') {
                    notify('warning', 'Codigo ambiguo: existe en mas de un producto. Refina la busqueda.');
                } else if (resolved.reason === 'multiple_exact' || resolved.reason === 'multiple_partial') {
                    notify('warning', 'Hay varios productos que coinciden. Especifica mejor el nombre o codigo.');
                } else {
                    notify('warning', 'No se encontro un producto simple con esa busqueda.');
                }
            }
            return null;
        };

        const syncQuickAdminRequirement = () => {
            const requiresAdminPassword = isQuickAdminPasswordRequired();

            if (quickProductForm.helper instanceof HTMLElement) {
                quickProductForm.helper.textContent = getQuickProductHelperMessage();
            }
            if (quickStockForm.helper instanceof HTMLElement) {
                const selectedQuickStockProduct = state.maps.productById.get(Number(quickStockForm.product?.value || 0)) || null;
                quickStockForm.helper.textContent = getQuickStockHelperMessage(selectedQuickStockProduct);
            }

            if (quickProductForm.authNote instanceof HTMLElement) {
                quickProductForm.authNote.hidden = !requiresAdminPassword;
            }

            if (quickStockForm.authNote instanceof HTMLElement) {
                quickStockForm.authNote.hidden = !requiresAdminPassword;
            }
        };

        const getQuickProductAvailableCurrencies = () => {
            const codes = ['VES'];
            const pushCode = (rawCode) => {
                const code = normalizeCurrency(rawCode);
                if (code === '' || codes.includes(code)) return;
                codes.push(code);
            };
            const currencyActiveState = new Map();
            (Array.isArray(state.options.monedas) ? state.options.monedas : []).forEach((row) => {
                const code = normalizeCurrency(row?.code || row?.id || row?.label || '');
                if (code === '') return;
                currencyActiveState.set(code, isActiveOptionRow(row));
            });
            state.maps.rateToVes.forEach((_rate, rawCode) => {
                const code = normalizeCurrency(rawCode);
                if (code === '' || code === 'VES') return;
                if (currencyActiveState.has(code) && !currencyActiveState.get(code)) return;
                pushCode(code);
            });
            const vesCode = codes.shift() || 'VES';
            return [vesCode].concat(codes.sort((left, right) => left.localeCompare(right, 'es')));
        };

        const renderQuickProductFormOptions = () => {
            if (quickProductForm.currency instanceof HTMLSelectElement) {
                const currentValue = normalizeCurrency(quickProductForm.currency.value || getCurrentCurrency());
                const codes = getQuickProductAvailableCurrencies();
                quickProductForm.currency.innerHTML = codes
                    .map((code) => `<option value=\"${e(code)}\">${e(code)}</option>`)
                    .join('');
                quickProductForm.currency.value = codes.includes(currentValue)
                    ? currentValue
                    : (codes.includes('VES') ? 'VES' : codes[0] || 'VES');
            }

            if (quickProductForm.unit instanceof HTMLSelectElement) {
                const previousUnit = normalizeUnitCode(quickProductForm.unit.value || 'UND');
                const unitRows = Array.isArray(state.options.unidades_producto) ? state.options.unidades_producto : [];
                if (unitRows.length > 0) {
                    quickProductForm.unit.innerHTML = unitRows
                        .map((row) => `<option value=\"${e(normalizeUnitCode(row?.code || 'UND'))}\">${e(String(row?.label || row?.code || 'UND'))}</option>`)
                        .join('');
                } else {
                    quickProductForm.unit.innerHTML = '<option value=\"UND\">Unidad</option>';
                }
                const fallbackUnit = unitRows.find((row) => normalizeUnitCode(row?.code || '') === 'UND')
                    ? 'UND'
                    : normalizeUnitCode(unitRows[0]?.code || 'UND');
                quickProductForm.unit.value = Array.from(quickProductForm.unit.options).some((option) => option.value === previousUnit)
                    ? previousUnit
                    : fallbackUnit;
            }

            if (quickProductForm.category instanceof HTMLSelectElement) {
                const previousCategory = Number(quickProductForm.category.value || 0);
                quickProductForm.category.innerHTML = ['<option value=\"\">Sin categoria</option>']
                    .concat(
                        state.options.categorias_producto
                            .map((row) => `<option value=\"${Number(row.id || 0)}\">${e(row.nombre || '')}</option>`)
                    )
                    .join('');
                if (previousCategory > 0) {
                    quickProductForm.category.value = String(previousCategory);
                }
            }

            if (quickProductForm.tax instanceof HTMLSelectElement) {
                const previousTax = Number(quickProductForm.tax.value || 0);
                const taxRows = state.options.impuestos.filter((row) => Boolean(row?.activo));
                quickProductForm.tax.innerHTML = ['<option value=\"\">Sin impuesto</option>']
                    .concat(
                        taxRows.map((row) => `<option value=\"${Number(row.id || 0)}\">${e(row.label || row.nombre || '')}</option>`)
                    )
                    .join('');
                if (previousTax > 0) {
                    quickProductForm.tax.value = String(previousTax);
                }
            }
        };

        const resolveQuickStockTargetBranch = () => {
            const branchFromUi = Number(ui.branch?.value || 0);
            if (branchFromUi > 0) return branchFromUi;
            const defaultBranch = Number(state.options.default_sucursal_id || 0);
            return defaultBranch > 0 ? defaultBranch : 0;
        };

        const renderQuickStockFormOptions = () => {
            const previousProductId = Number(quickStockForm.product?.value || 0);
            const previousSearch = trimText(quickStockForm.productSearch?.value || '');
            const rows = getQuickStockSearchRows();

            if (previousProductId > 0) {
                const currentProduct = rows.find((row) => Number(row.id || 0) === previousProductId) || null;
                if (currentProduct) {
                    setQuickStockSelectedProduct(currentProduct);
                } else {
                    clearQuickStockSelectedProduct({ preserveSearch: true });
                    if (quickStockForm.productSearch instanceof HTMLInputElement) {
                        quickStockForm.productSearch.value = previousSearch;
                    }
                }
            } else {
                clearQuickStockSelectedProduct({ preserveSearch: true });
                if (quickStockForm.productSearch instanceof HTMLInputElement) {
                    quickStockForm.productSearch.value = previousSearch;
                }
            }

            if (quickStockForm.warehouse instanceof HTMLSelectElement) {
                const previousWarehouseId = Number(quickStockForm.warehouse.value || 0);
                const targetBranchId = resolveQuickStockTargetBranch();
                const allWarehouses = Array.isArray(state.options.almacenes) ? state.options.almacenes : [];
                const activeWarehouses = allWarehouses.filter((row) => Boolean(row?.activo));
                const branchWarehouses = targetBranchId > 0
                    ? activeWarehouses.filter((row) => Number(row?.sucursal_id || 0) === targetBranchId)
                    : [];
                const renderRows = branchWarehouses.length > 0 ? branchWarehouses : activeWarehouses;

                quickStockForm.warehouse.innerHTML = ['<option value=\"\">Almacen por defecto de sucursal</option>']
                    .concat(
                        renderRows.map((row) => `<option value=\"${Number(row.id || 0)}\">${e(row.label || `${row.codigo || ''} | ${row.nombre || ''}`)}</option>`)
                    )
                    .join('');

                if (previousWarehouseId > 0 && renderRows.some((row) => Number(row.id || 0) === previousWarehouseId)) {
                    quickStockForm.warehouse.value = String(previousWarehouseId);
                } else {
                    const defaultWarehouseId = Number(state.options.default_almacen_id || 0);
                    if (defaultWarehouseId > 0 && renderRows.some((row) => Number(row.id || 0) === defaultWarehouseId)) {
                        quickStockForm.warehouse.value = String(defaultWarehouseId);
                    } else {
                        quickStockForm.warehouse.value = '';
                    }
                }
            }
        };

        let quickStockPrefillProductId = 0;

        const openQuickStockModalForProduct = (productInput = null) => {
            const product = productInput && typeof productInput === 'object'
                ? productInput
                : state.maps.productById.get(Number(productInput || 0)) || null;
            const productId = Number(product?.id || 0);
            if (productId <= 0) return false;
            quickStockPrefillProductId = productId;
            renderQuickStockFormOptions();
            syncQuickAdminRequirement();
            if (!(quickStockModalEl instanceof HTMLElement) || !quickStockModal) {
                notify('warning', 'La vista de stock rapido no esta disponible.');
                return false;
            }
            if (quickStockModalEl.classList.contains('show')) {
                resetQuickStockForm({ preferredProductId: productId });
                return true;
            }
            quickStockModal.show();
            return true;
        };

        const resetQuickProductForm = () => {
            if (quickProductForm.form instanceof HTMLFormElement) {
                quickProductForm.form.reset();
            }
            renderQuickProductFormOptions();
            syncQuickAdminRequirement();
            if (quickProductForm.sku instanceof HTMLInputElement) {
                quickProductForm.sku.value = '';
                quickProductForm.sku.focus();
            }
            if (quickProductForm.name instanceof HTMLInputElement) {
                quickProductForm.name.value = '';
            }
            if (quickProductForm.price instanceof HTMLInputElement) {
                quickProductForm.price.value = '';
            }
            if (quickProductForm.description instanceof HTMLTextAreaElement) {
                quickProductForm.description.value = '';
            }
        };

        const resetQuickStockForm = (options = {}) => {
            if (quickStockForm.form instanceof HTMLFormElement) {
                quickStockForm.form.reset();
            }
            renderQuickStockFormOptions();
            clearQuickStockSelectedProduct();
            if (quickStockForm.qty instanceof HTMLInputElement) {
                quickStockForm.qty.value = '';
            }
            if (quickStockForm.cost instanceof HTMLInputElement) {
                quickStockForm.cost.value = '';
            }
            const preferredProductId = Number(options?.preferredProductId || quickStockPrefillProductId || 0);
            const preferredProduct = preferredProductId > 0
                ? (state.maps.productById.get(preferredProductId) || null)
                : null;
            if (preferredProduct) {
                setQuickStockSelectedProduct(preferredProduct);
            }
            syncQuickAdminRequirement();
            if (quickStockForm.productSearch instanceof HTMLInputElement) {
                if (preferredProduct) {
                    window.setTimeout(() => focusInput(quickStockForm.qty ?? quickStockForm.productSearch), 80);
                } else {
                    quickStockForm.productSearch.value = '';
                    quickStockForm.productSearch.focus();
                }
            }
            quickStockPrefillProductId = 0;
        };

        const normalizeQuickStockQtyField = (finalize = false) => {
            if (!(quickStockForm.qty instanceof HTMLInputElement)) return;
            const unitCode = normalizeUnitCode(quickStockForm.qty.dataset.unitCode || 'UND');
            const normalizedValue = normalizeLineQtyRawInput(quickStockForm.qty.value || '', unitCode, finalize);
            if (normalizedValue !== String(quickStockForm.qty.value || '')) {
                quickStockForm.qty.value = normalizedValue;
            }
        };

        const normalizeQuickStockCostField = (finalize = false) => {
            if (!(quickStockForm.cost instanceof HTMLInputElement)) return;
            const normalizedValue = normalizePositiveDecimalRawInput(quickStockForm.cost.value || '', 4, finalize);
            if (normalizedValue !== String(quickStockForm.cost.value || '')) {
                quickStockForm.cost.value = normalizedValue;
            }
        };

        const isMobileViewport = () => window.matchMedia('(max-width: 767.98px)').matches;
        const isMobileKeyboardViewport = () => window.matchMedia('(max-width: 991.98px)').matches;
        const isTouchPrimaryViewport = () => (
            window.matchMedia('(pointer: coarse)').matches
            || window.matchMedia('(hover: none)').matches
            || 'ontouchstart' in window
        );
        const isTabletKeyboardViewport = () => (
            window.matchMedia('(max-width: 1366px)').matches
            && isTouchPrimaryViewport()
        );
        const isAppKeyboardViewport = () => (
            isMobileKeyboardViewport() || isTabletKeyboardViewport()
        );

        const normalizeMobileKeyboardMode = (value) => (String(value || '').trim().toLowerCase() === 'app' ? 'app' : 'system');
        const getVirtualKeyboardViewportBucket = () => (isMobileViewport() ? 'phone' : 'tablet');
        const clampVirtualKeyboardScale = (value, bucket = getVirtualKeyboardViewportBucket()) => {
            const min = bucket === 'tablet' ? 0.98 : 0.92;
            const max = bucket === 'tablet' ? 1.38 : 1.18;
            const numeric = Number(value || 0);
            if (!Number.isFinite(numeric) || numeric <= 0) {
                return bucket === 'tablet' ? 1.08 : 1;
            }
            return Math.min(max, Math.max(min, Number(numeric.toFixed(2))));
        };
        const normalizeVirtualKeyboardFrame = (rawFrame = {}, bucket = getVirtualKeyboardViewportBucket()) => {
            const x = Number(rawFrame?.x);
            const y = Number(rawFrame?.y);
            return {
                bucket,
                x: Number.isFinite(x) ? Math.round(x) : null,
                y: Number.isFinite(y) ? Math.round(y) : null,
                scale: clampVirtualKeyboardScale(rawFrame?.scale, bucket),
                expanded: Boolean(rawFrame?.expanded),
            };
        };
        const readVirtualKeyboardFrame = (bucket = getVirtualKeyboardViewportBucket()) => {
            try {
                const raw = window.localStorage.getItem(virtualKeyboardLayoutStorageKey);
                if (!raw) return normalizeVirtualKeyboardFrame({}, bucket);
                const parsed = JSON.parse(raw);
                const scoped = parsed && typeof parsed === 'object' ? parsed[bucket] : null;
                return normalizeVirtualKeyboardFrame(scoped || {}, bucket);
            } catch {
                return normalizeVirtualKeyboardFrame({}, bucket);
            }
        };
        const writeVirtualKeyboardFrame = (frame) => {
            const normalized = normalizeVirtualKeyboardFrame(frame, frame?.bucket || getVirtualKeyboardViewportBucket());
            try {
                const raw = window.localStorage.getItem(virtualKeyboardLayoutStorageKey);
                const parsed = raw ? JSON.parse(raw) : {};
                const snapshot = parsed && typeof parsed === 'object' && !Array.isArray(parsed) ? parsed : {};
                snapshot[normalized.bucket] = {
                    x: normalized.x,
                    y: normalized.y,
                    scale: normalized.scale,
                    expanded: normalized.expanded,
                };
                window.localStorage.setItem(virtualKeyboardLayoutStorageKey, JSON.stringify(snapshot));
            } catch {
                // Ignore storage failures.
            }
        };
        const syncVirtualKeyboardStatus = () => {
            if (!(ui.virtualKeyboardStatus instanceof HTMLElement)) return;
            const expanded = Boolean(state.mobileKeyboard.frame?.expanded);
            ui.virtualKeyboardStatus.textContent = expanded
                ? 'Expandido de lado a lado'
                : (!isMobileViewport() ? 'Tablet: arrastra y cambia el tamano' : 'Arrastra y cambia el tamano');
            if (ui.virtualKeyboardExpand instanceof HTMLButtonElement) {
                const label = expanded ? 'Contraer teclado' : 'Expandir teclado';
                ui.virtualKeyboardExpand.classList.toggle('is-active', expanded);
                ui.virtualKeyboardExpand.setAttribute('title', label);
                ui.virtualKeyboardExpand.setAttribute('aria-label', label);
                const icon = ui.virtualKeyboardExpand.querySelector('i');
                if (icon instanceof HTMLElement) {
                    icon.className = expanded ? 'bi bi-arrows-angle-contract' : 'bi bi-arrows-angle-expand';
                }
            }
        };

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

        const getEffectiveMobileKeyboardMode = (mode = state.mobileKeyboard?.mode) => normalizeMobileKeyboardMode(mode);

        const isAppKeyboardModeEnabled = () => (
            getEffectiveMobileKeyboardMode(state.mobileKeyboard?.mode) === 'app'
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

        const isDigitsOnlyField = (field) => (
            field instanceof HTMLInputElement
            && String(field.dataset.posDigitsOnly || '0') === '1'
        );

        const normalizeDigitsOnlyField = (field) => {
            if (!(field instanceof HTMLInputElement)) return '';
            const currentValue = String(field.value || '');
            const normalized = currentValue.replace(/\D+/g, '');
            if (normalized !== currentValue) {
                const selectionStart = typeof field.selectionStart === 'number' ? field.selectionStart : currentValue.length;
                field.value = normalized;
                const nextCursor = Math.max(0, Math.min(normalized.length, selectionStart - (currentValue.length - normalized.length)));
                setFieldSelectionRangeSafe(field, nextCursor, nextCursor);
            }
            return normalized;
        };

        const resolveVirtualKeyboardActionTarget = (origin) => {
            const target = origin instanceof HTMLElement ? origin : null;
            if (!target || target.closest('.js-pos-virtual-keyboard, .js-pos-vk-trigger')) return null;
            const actionTarget = target.closest(
                'button, .btn, a[href], [role="button"], summary, [data-bs-dismiss], [data-bs-toggle]'
            );
            if (!(actionTarget instanceof HTMLElement)) return null;
            if (
                (actionTarget instanceof HTMLButtonElement
                    || actionTarget instanceof HTMLInputElement
                    || actionTarget instanceof HTMLSelectElement
                    || actionTarget instanceof HTMLTextAreaElement)
                && actionTarget.disabled
            ) {
                return null;
            }
            if (
                actionTarget.getAttribute('aria-disabled') === 'true'
                || actionTarget.hasAttribute('disabled')
            ) {
                return null;
            }
            return actionTarget;
        };

        let virtualKeyboardPendingTapField = null;
        let virtualKeyboardPendingTapUntil = 0;
        let virtualKeyboardGesturePointerId = null;
        let virtualKeyboardGestureStartX = 0;
        let virtualKeyboardGestureStartY = 0;
        let virtualKeyboardGestureSuppressUntil = 0;
        const virtualKeyboardDragThreshold = 14;
        let virtualKeyboardDragSession = null;
        let virtualKeyboardFrameRafId = 0;

        const restorePendingVirtualKeyboardTapField = () => {
            const pendingField = virtualKeyboardPendingTapField instanceof HTMLInputElement || virtualKeyboardPendingTapField instanceof HTMLTextAreaElement
                ? virtualKeyboardPendingTapField
                : null;
            if (!pendingField || pendingField === state.mobileKeyboard.activeField) return;
            restoreManagedVirtualKeyboardField(pendingField);
        };

        const clearVirtualKeyboardTapIntent = ({ restorePending = false } = {}) => {
            if (restorePending) {
                restorePendingVirtualKeyboardTapField();
            }
            virtualKeyboardPendingTapField = null;
            virtualKeyboardPendingTapUntil = 0;
            virtualKeyboardGesturePointerId = null;
        };

        const registerVirtualKeyboardTapIntent = (field, event = null) => {
            if (!(field instanceof HTMLElement)) return;
            virtualKeyboardPendingTapField = field;
            virtualKeyboardPendingTapUntil = Date.now() + 650;
            const pointerId = Number(event?.pointerId);
            virtualKeyboardGesturePointerId = Number.isFinite(pointerId) ? pointerId : null;
            virtualKeyboardGestureStartX = Number(event?.clientX || 0);
            virtualKeyboardGestureStartY = Number(event?.clientY || 0);
        };

        const suppressVirtualKeyboardTapIntent = (duration = 320) => {
            clearVirtualKeyboardTapIntent({ restorePending: true });
            virtualKeyboardGestureSuppressUntil = Date.now() + Math.max(120, Number(duration) || 0);
        };

        const isVirtualKeyboardTapIntentPending = (field) => (
            field instanceof HTMLElement
            && virtualKeyboardPendingTapField === field
            && Date.now() < virtualKeyboardPendingTapUntil
        );

        const isVirtualKeyboardTapSuppressed = () => (
            Date.now() < virtualKeyboardGestureSuppressUntil
        );

        const resolveVirtualKeyboardLayout = (field) => {
            if (!(field instanceof HTMLInputElement)) return 'text';
            const explicitLayout = String(field.dataset.posVkLayout || '').trim().toLowerCase();
            if (explicitLayout === 'numeric' || explicitLayout === 'text') return explicitLayout;
            const currentType = String(field.type || '').toLowerCase();
            const originalType = field.dataset.posVkManaged === '1'
                ? String(field.dataset.posVkTypeOriginal || '').trim().toLowerCase()
                : '';
            const type = currentType === 'text' && originalType !== ''
                ? originalType
                : currentType;
            const currentInputMode = String(field.getAttribute('inputmode') || '').trim().toLowerCase();
            const originalInputMode = field.dataset.posVkManaged === '1'
                ? String(field.dataset.posVkInputmodeOriginal || '').trim().toLowerCase()
                : '';
            const inputmode = (
                currentInputMode === 'none'
                && originalInputMode !== ''
                && originalInputMode !== '__none__'
            )
                ? originalInputMode
                : currentInputMode;
            if (type === 'number' || type === 'tel') return 'numeric';
            if (['numeric', 'decimal', 'tel'].includes(inputmode)) return 'numeric';
            return 'text';
        };

        const restoreManagedVirtualKeyboardField = (field) => {
            if (!(field instanceof HTMLInputElement) && !(field instanceof HTMLTextAreaElement)) return;
            if (field.dataset.posVkManaged !== '1') return;
            const originalReadonly = field.dataset.posVkReadonlyOriginal === '1';
            field.readOnly = originalReadonly;
            if (field instanceof HTMLInputElement) {
                const originalType = String(field.dataset.posVkTypeOriginal || '').trim().toLowerCase();
                if (originalType !== '' && String(field.type || '').trim().toLowerCase() !== originalType) {
                    try {
                        field.type = originalType;
                    } catch {
                        // Ignore browsers that reject dynamic type restoration.
                    }
                }
            }
            if (field.dataset.posVkInputmodeOriginal && field.dataset.posVkInputmodeOriginal !== '__none__') {
                field.setAttribute('inputmode', field.dataset.posVkInputmodeOriginal);
            } else {
                field.removeAttribute('inputmode');
            }
            delete field.dataset.posVkManaged;
            delete field.dataset.posVkReadonlyOriginal;
            delete field.dataset.posVkInputmodeOriginal;
            delete field.dataset.posVkTypeOriginal;
        };

        const restoreAllManagedVirtualKeyboardFields = () => {
            document.querySelectorAll('[data-pos-vk-managed="1"]').forEach((node) => {
                restoreManagedVirtualKeyboardField(node);
            });
        };

        const primeFieldForVirtualKeyboard = (field) => {
            if (!(field instanceof HTMLInputElement) && !(field instanceof HTMLTextAreaElement)) return;
            if (field.dataset.posVkManaged !== '1') {
                field.dataset.posVkManaged = '1';
                field.dataset.posVkReadonlyOriginal = field.readOnly ? '1' : '0';
                const inputmode = field.getAttribute('inputmode');
                field.dataset.posVkInputmodeOriginal = inputmode && String(inputmode).trim() !== '' ? inputmode : '__none__';
                if (field instanceof HTMLInputElement) {
                    field.dataset.posVkTypeOriginal = String(field.type || 'text').trim().toLowerCase();
                }
            }
            if (field instanceof HTMLInputElement) {
                const originalType = String(field.dataset.posVkTypeOriginal || field.type || 'text').trim().toLowerCase();
                if (originalType === 'number' && String(field.type || '').trim().toLowerCase() !== 'text') {
                    try {
                        field.type = 'text';
                    } catch {
                        // Ignore browsers that reject dynamic type changes.
                    }
                }
            }
            field.setAttribute('inputmode', 'none');
        };

        const prepareFieldForVirtualKeyboard = (field) => {
            if (!(field instanceof HTMLInputElement) && !(field instanceof HTMLTextAreaElement)) return;
            primeFieldForVirtualKeyboard(field);
            field.readOnly = true;
        };

        const virtualKeyboardCaretStyleProperties = [
            'boxSizing',
            'width',
            'height',
            'paddingTop',
            'paddingRight',
            'paddingBottom',
            'paddingLeft',
            'borderTopWidth',
            'borderRightWidth',
            'borderBottomWidth',
            'borderLeftWidth',
            'borderTopStyle',
            'borderRightStyle',
            'borderBottomStyle',
            'borderLeftStyle',
            'fontFamily',
            'fontSize',
            'fontWeight',
            'fontStyle',
            'fontVariant',
            'fontStretch',
            'lineHeight',
            'letterSpacing',
            'textTransform',
            'textIndent',
            'textAlign',
            'tabSize',
            'MozTabSize',
        ];
        let virtualKeyboardCaretEl = null;
        let virtualKeyboardCaretRafId = 0;

        const getVirtualKeyboardCaretElement = () => {
            if (virtualKeyboardCaretEl instanceof HTMLElement) {
                return virtualKeyboardCaretEl;
            }
            virtualKeyboardCaretEl = document.createElement('div');
            virtualKeyboardCaretEl.className = 'app-shell-vk-caret';
            virtualKeyboardCaretEl.setAttribute('aria-hidden', 'true');
            virtualKeyboardCaretEl.hidden = true;
            document.body.appendChild(virtualKeyboardCaretEl);
            return virtualKeyboardCaretEl;
        };

        const hideVirtualKeyboardCaret = () => {
            if (virtualKeyboardCaretEl instanceof HTMLElement) {
                virtualKeyboardCaretEl.hidden = true;
            }
        };

        const measureVirtualKeyboardCaret = (field) => {
            if (!(field instanceof HTMLInputElement) && !(field instanceof HTMLTextAreaElement)) return null;
            if (!field.isConnected || !(document.body instanceof HTMLBodyElement)) return null;
            const rect = field.getBoundingClientRect();
            if (rect.width <= 0 || rect.height <= 0) return null;
            const computed = window.getComputedStyle(field);
            const caretIndex = typeof field.selectionEnd === 'number'
                ? field.selectionEnd
                : String(field.value || '').length;
            const mirror = document.createElement('div');
            mirror.setAttribute('aria-hidden', 'true');
            mirror.style.position = 'fixed';
            mirror.style.top = `${rect.top}px`;
            mirror.style.left = `${rect.left}px`;
            mirror.style.width = `${rect.width}px`;
            mirror.style.height = `${rect.height}px`;
            mirror.style.visibility = 'hidden';
            mirror.style.pointerEvents = 'none';
            mirror.style.overflow = 'hidden';
            mirror.style.whiteSpace = field instanceof HTMLTextAreaElement ? 'pre-wrap' : 'pre';
            mirror.style.wordWrap = 'break-word';
            mirror.style.overflowWrap = 'break-word';
            mirror.style.wordBreak = field instanceof HTMLTextAreaElement ? 'break-word' : 'normal';
            virtualKeyboardCaretStyleProperties.forEach((property) => {
                const value = computed[property];
                if (typeof value === 'string' && value !== '') {
                    mirror.style[property] = value;
                }
            });
            mirror.textContent = String(field.value || '').slice(0, caretIndex);
            const marker = document.createElement('span');
            marker.textContent = '\u200b';
            mirror.appendChild(marker);
            document.body.appendChild(mirror);
            const markerRect = marker.getBoundingClientRect();
            mirror.remove();

            const paddingTop = Number.parseFloat(computed.paddingTop) || 0;
            const paddingRight = Number.parseFloat(computed.paddingRight) || 0;
            const paddingBottom = Number.parseFloat(computed.paddingBottom) || 0;
            const paddingLeft = Number.parseFloat(computed.paddingLeft) || 0;
            const fontSize = Number.parseFloat(computed.fontSize) || 16;
            const lineHeight = Number.parseFloat(computed.lineHeight) || Math.round(fontSize * 1.35);
            const rawHeight = Math.max(16, Math.round(lineHeight));
            const maxHeight = Math.max(16, Math.round(rect.height - paddingTop - paddingBottom));
            const height = Math.min(rawHeight, maxHeight);
            const minLeft = rect.left + paddingLeft;
            const maxLeft = Math.max(minLeft, rect.right - paddingRight - 2);
            const minTop = rect.top + Math.max(2, paddingTop);
            const maxTop = Math.max(minTop, rect.bottom - paddingBottom - height - 2);
            const left = Math.min(maxLeft, Math.max(minLeft, markerRect.left - (field.scrollLeft || 0)));
            const top = Math.min(maxTop, Math.max(minTop, markerRect.top - (field.scrollTop || 0)));

            return {
                left: Math.round(left),
                top: Math.round(top),
                height: Math.max(16, Math.round(height)),
            };
        };

        const syncVirtualKeyboardCaret = (field = state.mobileKeyboard.activeField) => {
            if (!isAppKeyboardModeEnabled() || !state.mobileKeyboard.visible || !(field instanceof HTMLInputElement || field instanceof HTMLTextAreaElement)) {
                hideVirtualKeyboardCaret();
                return;
            }
            const measurement = measureVirtualKeyboardCaret(field);
            if (!measurement) {
                hideVirtualKeyboardCaret();
                return;
            }
            const caret = getVirtualKeyboardCaretElement();
            caret.hidden = false;
            caret.style.left = `${measurement.left}px`;
            caret.style.top = `${measurement.top}px`;
            caret.style.height = `${measurement.height}px`;
        };

        const scheduleVirtualKeyboardCaretSync = (field = state.mobileKeyboard.activeField) => {
            if (virtualKeyboardCaretRafId) {
                window.cancelAnimationFrame(virtualKeyboardCaretRafId);
            }
            virtualKeyboardCaretRafId = window.requestAnimationFrame(() => {
                virtualKeyboardCaretRafId = 0;
                syncVirtualKeyboardCaret(field);
            });
        };

        const getVirtualKeyboardRows = () => {
            if (String(state.mobileKeyboard.layout || 'text') === 'numeric') {
                return [
                    ['1', '2', '3', 'backspace'],
                    ['4', '5', '6', 'clear'],
                    ['7', '8', '9', 'enter'],
                    ['left', ',', '0', '.', 'right'],
                ];
            }
            if (state.mobileKeyboard.symbols) {
                return [
                    ['1', '2', '3', '4', '5', '6', '7', '8', '9', '0', 'backspace'],
                    ['@', '#', '$', '%', '&', '*', '(', ')', '-', '_'],
                    ['+', '=', '/', '\\', ':', ';', '"', '\'', '¿', '?'],
                    ['letters', '!', '¡', '.', ',', 'enter'],
                    ['left', 'space', 'right', 'clear'],
                ];
            }
            return [
                ['1', '2', '3', '4', '5', '6', '7', '8', '9', '0', 'backspace'],
                ['q', 'w', 'e', 'r', 't', 'y', 'u', 'i', 'o', 'p'],
                ['a', 's', 'd', 'f', 'g', 'h', 'j', 'k', 'l', 'ñ'],
                ['shift', 'z', 'x', 'c', 'v', 'b', 'n', 'm', '.', ',', 'symbols'],
                ['left', 'space', 'right', 'clear', 'enter'],
            ];
        };

        const getVirtualKeyboardKeyLabel = (key) => {
            switch (key) {
                case 'backspace':
                    return '⌫';
                case 'shift':
                    return state.mobileKeyboard.capsLock ? '⇪' : '⇧';
                case 'space':
                    return 'Espacio';
                case 'left':
                    return 'Mover cursor a la izquierda';
                case 'right':
                    return 'Mover cursor a la derecha';
                case 'clear':
                    return 'Limpiar';
                case 'enter':
                    return 'Enter';
                case 'symbols':
                    return '#+=';
                case 'letters':
                    return 'ABC';
                default:
                    return String(key);
            }
        };

        const getVirtualKeyboardKeyContent = (key, renderedKey) => {
            if (key === 'left') {
                return '<i class="bi bi-arrow-left" aria-hidden="true"></i>';
            }
            if (key === 'right') {
                return '<i class="bi bi-arrow-right" aria-hidden="true"></i>';
            }
            return e(getVirtualKeyboardKeyLabel(renderedKey));
        };

        const renderVirtualKeyboard = () => {
            if (!(ui.virtualKeyboardBody instanceof HTMLElement)) return;
            const rows = getVirtualKeyboardRows();
            const useShift = Boolean(state.mobileKeyboard.shift || state.mobileKeyboard.capsLock)
                && state.mobileKeyboard.layout === 'text'
                && !state.mobileKeyboard.symbols;
            ui.virtualKeyboardBody.innerHTML = rows.map((row) => {
                const keys = row.map((rawKey) => {
                    const key = String(rawKey);
                    const isAction = ['backspace', 'shift', 'space', 'left', 'right', 'clear', 'enter', 'symbols', 'letters'].includes(key);
                    const renderedKey = !isAction && useShift ? key.toUpperCase() : key;
                    const classes = [
                        'ventas-pos-virtual-key',
                        'js-pos-vk-key',
                        isAction ? 'is-action' : 'is-char',
                        key === 'space' ? 'is-space' : '',
                        key === 'enter' ? 'is-enter' : '',
                        key === 'left' || key === 'right' ? 'is-nav' : '',
                        key === 'shift' && useShift ? 'is-active' : '',
                        key === 'shift' && state.mobileKeyboard.capsLock ? 'is-caps-lock' : '',
                        key === 'symbols' && state.mobileKeyboard.symbols ? 'is-active' : '',
                        key === 'symbols' ? 'is-symbols' : '',
                        key === 'letters' && !state.mobileKeyboard.symbols ? 'is-active' : '',
                        key === 'letters' ? 'is-letters' : '',
                    ].filter((value) => value !== '').join(' ');
                    const assistiveLabel = getVirtualKeyboardKeyLabel(key);
                    const assistiveAttrs = key === 'left' || key === 'right'
                        ? ` aria-label="${e(assistiveLabel)}" title="${e(assistiveLabel)}"`
                        : '';
                    return `<button type="button" class="${classes}" data-key="${e(key)}"${assistiveAttrs}>${getVirtualKeyboardKeyContent(key, renderedKey)}</button>`;
                }).join('');
                return `<div class="ventas-pos-virtual-keyboard-row">${keys}</div>`;
            }).join('');
        };

        const getVirtualKeyboardHeight = () => {
            if (!(ui.virtualKeyboard instanceof HTMLElement) || ui.virtualKeyboard.hidden) return 0;
            return Math.max(0, Math.round(ui.virtualKeyboard.getBoundingClientRect().height || ui.virtualKeyboard.offsetHeight || 0));
        };

        const getVirtualKeyboardViewportHeight = () => Math.max(
            Number(window.visualViewport?.height || 0),
            Number(window.innerHeight || 0),
            getViewportHeight()
        );

        const syncVirtualKeyboardFrame = ({ persist = false, withRaf = true, reflowMeta = true } = {}) => {
            if (!(ui.virtualKeyboard instanceof HTMLElement)) return;
            const bucket = getVirtualKeyboardViewportBucket();
            let frame = state.mobileKeyboard.frame && typeof state.mobileKeyboard.frame === 'object'
                ? state.mobileKeyboard.frame
                : normalizeVirtualKeyboardFrame({}, bucket);
            if (frame.bucket !== bucket) {
                frame = readVirtualKeyboardFrame(bucket);
            } else {
                frame = normalizeVirtualKeyboardFrame(frame, bucket);
            }
            state.mobileKeyboard.frame = frame;

            ui.virtualKeyboard.dataset.viewport = bucket;
            ui.virtualKeyboard.style.setProperty('--pos-vk-scale', String(frame.scale));
            ui.virtualKeyboard.classList.toggle('is-expanded', Boolean(frame.expanded));

            const applyPosition = () => {
                if (!(ui.virtualKeyboard instanceof HTMLElement) || ui.virtualKeyboard.hidden) return;
                const rect = ui.virtualKeyboard.getBoundingClientRect();
                const width = Math.max(0, Math.round(rect.width || ui.virtualKeyboard.offsetWidth || 0));
                const height = Math.max(0, Math.round(rect.height || ui.virtualKeyboard.offsetHeight || 0));
                const viewportWidth = Math.max(0, Math.round(window.innerWidth || document.documentElement?.clientWidth || 0));
                const viewportHeight = Math.max(0, Math.round(getVirtualKeyboardViewportHeight()));
                const defaultX = Math.max(8, Math.round((viewportWidth - width) / 2));
                const defaultY = Math.max(8, viewportHeight - height - 12);
                const minX = 8;
                const minY = 8;
                const maxX = Math.max(8, viewportWidth - width - 8);
                const maxY = Math.max(8, viewportHeight - height - 8);
                const nextX = frame.expanded
                    ? minX
                    : (frame.x === null ? defaultX : Math.min(maxX, Math.max(minX, Math.round(frame.x))));
                const nextY = frame.y === null ? defaultY : Math.min(maxY, Math.max(minY, Math.round(frame.y)));
                frame = {
                    bucket,
                    x: nextX,
                    y: nextY,
                    scale: frame.scale,
                    expanded: Boolean(frame.expanded),
                };
                state.mobileKeyboard.frame = frame;
                ui.virtualKeyboard.style.left = `${nextX}px`;
                ui.virtualKeyboard.style.top = `${nextY}px`;
                ui.virtualKeyboard.style.right = 'auto';
                ui.virtualKeyboard.style.bottom = 'auto';
                if (persist) {
                    writeVirtualKeyboardFrame(frame);
                }
                if (reflowMeta) {
                    syncVirtualKeyboardStatus();
                    syncVirtualKeyboardSpace();
                }
                if (state.mobileKeyboard.visible) {
                    scheduleVirtualKeyboardCaretSync();
                }
            };

            applyPosition();
            if (withRaf) {
                if (virtualKeyboardFrameRafId) {
                    window.cancelAnimationFrame(virtualKeyboardFrameRafId);
                }
                virtualKeyboardFrameRafId = window.requestAnimationFrame(() => {
                    virtualKeyboardFrameRafId = 0;
                    applyPosition();
                });
            }
        };

        const stepVirtualKeyboardScale = (delta) => {
            if (!(ui.virtualKeyboard instanceof HTMLElement)) return;
            const bucket = getVirtualKeyboardViewportBucket();
            const currentFrame = state.mobileKeyboard.frame && typeof state.mobileKeyboard.frame === 'object'
                ? state.mobileKeyboard.frame
                : readVirtualKeyboardFrame(bucket);
            const nextScale = clampVirtualKeyboardScale(Number(currentFrame.scale || 1) + delta, bucket);
            state.mobileKeyboard.frame = {
                bucket,
                x: currentFrame.x,
                y: currentFrame.y,
                scale: nextScale,
                expanded: Boolean(currentFrame.expanded),
            };
            syncVirtualKeyboardFrame({ persist: true });
        };

        const toggleVirtualKeyboardExpanded = () => {
            if (!(ui.virtualKeyboard instanceof HTMLElement)) return;
            const bucket = getVirtualKeyboardViewportBucket();
            const currentFrame = state.mobileKeyboard.frame && typeof state.mobileKeyboard.frame === 'object'
                ? state.mobileKeyboard.frame
                : readVirtualKeyboardFrame(bucket);
            state.mobileKeyboard.frame = {
                bucket,
                x: currentFrame.x,
                y: currentFrame.y,
                scale: currentFrame.scale,
                expanded: !Boolean(currentFrame.expanded),
            };
            syncVirtualKeyboardFrame({ persist: true });
        };

        const resetVirtualKeyboardFrame = () => {
            state.mobileKeyboard.frame = normalizeVirtualKeyboardFrame({}, getVirtualKeyboardViewportBucket());
            syncVirtualKeyboardFrame({ persist: true });
        };

        const syncVirtualKeyboardSpace = () => {
            const value = '0px';
            root.style.setProperty('--pos-vk-space', value);
            if (document.body instanceof HTMLElement) {
                document.body.style.setProperty('--pos-vk-space', value);
                document.body.classList.remove('pos-vk-open');
            }
        };

        const syncMobileKeyboardModeButtons = () => {
            const storedMode = normalizeMobileKeyboardMode(state.mobileKeyboard.mode);
            const mode = getEffectiveMobileKeyboardMode(storedMode);
            const showKeyboardTriggers = mode === 'app';
            const useAppKeyboardTriggers = showKeyboardTriggers;
            Array.from(ui.mobileKeyboardModeButtons || []).forEach((button) => {
                if (!(button instanceof HTMLButtonElement)) return;
                const buttonMode = String(button.dataset.mode || 'system');
                const isActive = buttonMode === mode;
                button.classList.toggle('is-active', isActive);
                button.classList.toggle('active', isActive);
                button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                button.disabled = false;
            });
            if (ui.mobileInputMode instanceof HTMLElement) {
                ui.mobileInputMode.classList.toggle('is-app', mode === 'app');
                ui.mobileInputMode.hidden = !isMobileKeyboardViewport();
            }
            root.classList.toggle('is-mobile-kb-triggers', showKeyboardTriggers);
            root.classList.toggle('is-app-kb-mode', useAppKeyboardTriggers);
            if (document.body instanceof HTMLElement) {
                document.body.classList.toggle('pos-mobile-kb-triggers', showKeyboardTriggers);
                document.body.classList.toggle('pos-app-kb-mode', useAppKeyboardTriggers);
            }
            if (ui.appKeyboardToggle instanceof HTMLButtonElement) {
                const isActive = mode === 'app';
                const label = isActive ? 'Desactivar teclado app' : 'Activar teclado app';
                ui.appKeyboardToggle.classList.toggle('is-active', isActive);
                ui.appKeyboardToggle.setAttribute('title', label);
                ui.appKeyboardToggle.setAttribute('aria-label', label);
                ui.appKeyboardToggle.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                const icon = ui.appKeyboardToggle.querySelector('i');
                if (icon instanceof HTMLElement) {
                    icon.className = isActive ? 'bi bi-keyboard-fill' : 'bi bi-input-cursor-text';
                }
            }
            if (keyboardModeNote instanceof HTMLElement) {
                keyboardModeNote.textContent = 'Activa o desactiva el teclado app segun el dispositivo donde quieras usarlo.';
            }
        };

        let virtualKeyboardFieldSequence = 0;
        let virtualKeyboardTriggerSyncFrame = 0;
        let virtualKeyboardTriggerObserver = null;
        const posVirtualKeyboardFieldSelector = '#ventas-pos-app input, #ventas-pos-app textarea, .modal[id^="pos"] input, .modal[id^="pos"] textarea';
        const isPosVirtualKeyboardScopeField = (field) => (
            field instanceof HTMLElement
            && field.closest('#ventas-pos-app, .modal[id^="pos"]') instanceof HTMLElement
        );

        const ensureVirtualKeyboardFieldId = (field) => {
            if (!(field instanceof HTMLInputElement) && !(field instanceof HTMLTextAreaElement)) return '';
            const existing = String(field.id || '').trim();
            if (existing !== '') return existing;
            virtualKeyboardFieldSequence += 1;
            const nextId = `pos-vk-field-${virtualKeyboardFieldSequence}`;
            field.id = nextId;
            return nextId;
        };

        const createVirtualKeyboardTriggerButton = (field) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'ventas-pos-vk-trigger js-pos-vk-trigger';
            button.dataset.target = ensureVirtualKeyboardFieldId(field);
            button.setAttribute('aria-label', 'Abrir teclado para este campo');
            button.setAttribute('title', 'Abrir teclado');
            button.tabIndex = -1;
            if (field instanceof HTMLTextAreaElement) {
                button.classList.add('is-textarea');
            }
            button.innerHTML = '<i class="bi bi-keyboard" aria-hidden="true"></i>';
            return button;
        };

        const ensureVirtualKeyboardTriggerState = (button) => {
            if (!(button instanceof HTMLButtonElement)) return;
            const targetId = String(button.dataset.target || '').trim();
            const field = targetId !== '' ? document.getElementById(targetId) : null;
            const enabled = field instanceof HTMLElement && isVirtualKeyboardField(field);
            button.disabled = !enabled;
            button.hidden = !enabled;
            button.setAttribute('aria-hidden', enabled ? 'false' : 'true');
        };

        const decorateVirtualKeyboardField = (field) => {
            if (!(field instanceof HTMLInputElement) && !(field instanceof HTMLTextAreaElement)) return;
            if (!isPosVirtualKeyboardScopeField(field) || !isVirtualKeyboardField(field)) return;

            const fieldId = ensureVirtualKeyboardFieldId(field);
            const parent = field.parentElement instanceof HTMLElement ? field.parentElement : null;
            const parentIsShell = parent && parent.classList.contains('ventas-pos-vk-field-shell');
            const inputGroupParent = parentIsShell && parent?.parentElement instanceof HTMLElement && parent.parentElement.classList.contains('input-group')
                ? parent.parentElement
                : parent && parent.classList.contains('input-group')
                    ? parent
                    : null;

            let shell = parentIsShell ? parent : null;
            if (inputGroupParent) {
                if (!(shell instanceof HTMLElement)) {
                    shell = document.createElement('div');
                    shell.className = 'ventas-pos-vk-field-shell ventas-pos-vk-input-slot';
                    inputGroupParent.insertBefore(shell, field);
                    shell.appendChild(field);
                } else {
                    shell.classList.add('ventas-pos-vk-input-slot');
                }
            } else if (!(shell instanceof HTMLElement) && field.parentNode) {
                shell = document.createElement('div');
                shell.className = 'ventas-pos-vk-field-shell';
                field.parentNode.insertBefore(shell, field);
                shell.appendChild(field);
            }
            if (!(shell instanceof HTMLElement)) return;

            shell.classList.toggle('has-textarea', field instanceof HTMLTextAreaElement);
            let button = shell.querySelector(`.js-pos-vk-trigger[data-target="${fieldId}"]`);
            if (!(button instanceof HTMLButtonElement)) {
                button = createVirtualKeyboardTriggerButton(field);
                if (field instanceof HTMLTextAreaElement) {
                    button.classList.add('is-textarea');
                }
                shell.appendChild(button);
            }
            ensureVirtualKeyboardTriggerState(button);
        };

        const syncVirtualKeyboardFieldTriggers = () => {
            document.querySelectorAll(posVirtualKeyboardFieldSelector).forEach((field) => {
                if (field instanceof HTMLInputElement || field instanceof HTMLTextAreaElement) {
                    decorateVirtualKeyboardField(field);
                }
            });
            document.querySelectorAll('.js-pos-vk-trigger').forEach((button) => {
                ensureVirtualKeyboardTriggerState(button);
            });
        };

        const scheduleVirtualKeyboardTriggerSync = () => {
            if (virtualKeyboardTriggerSyncFrame) return;
            virtualKeyboardTriggerSyncFrame = window.requestAnimationFrame(() => {
                virtualKeyboardTriggerSyncFrame = 0;
                syncVirtualKeyboardFieldTriggers();
            });
        };

        const initVirtualKeyboardFieldTriggers = () => {
            syncVirtualKeyboardFieldTriggers();
            if (virtualKeyboardTriggerObserver) {
                virtualKeyboardTriggerObserver.disconnect();
            }
            virtualKeyboardTriggerObserver = new MutationObserver((mutations) => {
                const shouldSync = mutations.some((mutation) => (
                    mutation.type === 'childList'
                    && (mutation.addedNodes.length > 0 || mutation.removedNodes.length > 0)
                ));
                if (shouldSync) {
                    scheduleVirtualKeyboardTriggerSync();
                }
            });
            virtualKeyboardTriggerObserver.observe(document.body, {
                childList: true,
                subtree: true,
            });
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
                syncVirtualKeyboardFrame({ persist: false });
                scheduleVirtualKeyboardCaretSync();
            } else {
                hideVirtualKeyboardCaret();
            }
            syncVirtualKeyboardSpace();
            syncPaymentModalNativeKeyboardState();
            window.setTimeout(() => syncVirtualKeyboardSpace(), 80);
            window.setTimeout(() => syncPaymentModalNativeKeyboardState(), 90);
        };

        const setMobileKeyboardMode = (mode, persist = true) => {
            const nextMode = normalizeMobileKeyboardMode(mode);
            state.mobileKeyboard.mode = nextMode;
            state.mobileKeyboard.shift = false;
            state.mobileKeyboard.capsLock = false;
            state.mobileKeyboard.shiftTapAt = 0;
            state.mobileKeyboard.symbols = false;
            if (persist) writeMobileKeyboardMode(nextMode);
            if (getEffectiveMobileKeyboardMode(nextMode) !== 'app') {
                setVirtualKeyboardVisible(false);
                if (state.mobileKeyboard.activeField) {
                    restoreManagedVirtualKeyboardField(state.mobileKeyboard.activeField);
                }
                state.mobileKeyboard.activeField = null;
                restoreAllManagedVirtualKeyboardFields();
            }
            syncMobileKeyboardModeButtons();
            syncPaymentModalAppKeyboardFields();
            if (getEffectiveMobileKeyboardMode(nextMode) === 'app') {
                const activeElement = document.activeElement instanceof HTMLElement ? document.activeElement : null;
                if (activeElement && isVirtualKeyboardField(activeElement)) {
                    activateVirtualKeyboardField(activeElement);
                }
            }
        };

        const deactivateVirtualKeyboardField = ({ keepVisible = false } = {}) => {
            const activeField = state.mobileKeyboard.activeField instanceof HTMLElement
                ? state.mobileKeyboard.activeField
                : null;
            freezePaymentModalScrollSnapshot(activeField);
            clearVirtualKeyboardTapIntent();
            if (activeField instanceof HTMLElement && document.activeElement === activeField) {
                activeField.blur();
            }
            if (state.mobileKeyboard.activeField) {
                dispatchFieldChangeEvent(state.mobileKeyboard.activeField);
                restoreManagedVirtualKeyboardField(state.mobileKeyboard.activeField);
            }
            state.mobileKeyboard.activeField = null;
            state.mobileKeyboard.shift = false;
            state.mobileKeyboard.capsLock = false;
            state.mobileKeyboard.shiftTapAt = 0;
            state.mobileKeyboard.symbols = false;
            state.mobileKeyboard.pointerActivated = 0;
            if (!keepVisible) {
                setVirtualKeyboardVisible(false);
                restorePaymentModalScrollPosition(activeField, [0, 80, 180, 320, 480]);
            } else {
                renderVirtualKeyboard();
                scheduleVirtualKeyboardCaretSync();
            }
        };

        const activateVirtualKeyboardField = (field, options = {}) => {
            if (!isAppKeyboardModeEnabled() || !isVirtualKeyboardField(field)) return false;
            const target = field instanceof HTMLElement ? field : null;
            if (!target) return false;

            if (state.mobileKeyboard.activeField && state.mobileKeyboard.activeField !== target) {
                dispatchFieldChangeEvent(state.mobileKeyboard.activeField);
                restoreManagedVirtualKeyboardField(state.mobileKeyboard.activeField);
            }
            state.mobileKeyboard.layout = resolveVirtualKeyboardLayout(target);
            prepareFieldForVirtualKeyboard(target);
            state.mobileKeyboard.activeField = target;
            state.mobileKeyboard.shift = false;
            state.mobileKeyboard.capsLock = false;
            state.mobileKeyboard.shiftTapAt = 0;
            state.mobileKeyboard.symbols = false;
            state.mobileKeyboard.pointerActivated = Boolean(options?.fromPointer)
                ? Date.now()
                : 0;
            setVirtualKeyboardVisible(true);
            if (!options.skipFocus) {
                target.focus({ preventScroll: true });
                if ((target instanceof HTMLInputElement || target instanceof HTMLTextAreaElement) && !Boolean(options?.fromPointer)) {
                    const pos = target.value.length;
                    setFieldSelectionRangeSafe(target, pos, pos);
                }
                window.setTimeout(() => ensureFieldVisible(target), 60);
                scheduleVirtualKeyboardCaretSync(target);
            }
            return true;
        };

        const dispatchFieldInputEvent = (field) => {
            field.dispatchEvent(new Event('input', { bubbles: true }));
            scheduleVirtualKeyboardCaretSync(field);
        };

        const dispatchFieldChangeEvent = (field) => {
            field.dispatchEvent(new Event('change', { bubbles: true }));
        };

        const supportsSelectionRange = (field) => {
            if (field instanceof HTMLTextAreaElement) return true;
            if (!(field instanceof HTMLInputElement)) return false;
            const type = String(field.type || 'text').trim().toLowerCase();
            return !['number', 'range', 'date', 'datetime-local', 'month', 'time', 'week', 'color'].includes(type);
        };

        const setFieldSelectionRangeSafe = (field, start, end = start) => {
            if (!(field instanceof HTMLInputElement) && !(field instanceof HTMLTextAreaElement)) return;
            if (!supportsSelectionRange(field)) return;
            if (typeof field.setSelectionRange !== 'function') return;
            try {
                field.setSelectionRange(start, end);
                scheduleVirtualKeyboardCaretSync(field);
            } catch {
                // Ignore unsupported browser/input combinations.
            }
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
            setFieldSelectionRangeSafe(field, cursor, cursor);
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
            setFieldSelectionRangeSafe(field, from, from);
            dispatchFieldInputEvent(field);
        };

        const moveVirtualFieldCursor = (field, delta) => {
            if (!(field instanceof HTMLInputElement) && !(field instanceof HTMLTextAreaElement)) return;
            if (!supportsSelectionRange(field)) return;
            const value = String(field.value || '');
            const start = typeof field.selectionStart === 'number' ? field.selectionStart : value.length;
            const end = typeof field.selectionEnd === 'number' ? field.selectionEnd : start;
            const base = delta < 0
                ? (start === end ? start : Math.min(start, end))
                : (start === end ? end : Math.max(start, end));
            const next = Math.max(0, Math.min(value.length, base + delta));
            setFieldSelectionRangeSafe(field, next, next);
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
            dispatchFieldChangeEvent(field);
        };

        const handleVirtualKeyboardKey = (rawKey) => {
            const key = String(rawKey || '');
            const field = state.mobileKeyboard.activeField;
            if (!field || !isVirtualKeyboardField(field)) return;

            if (key === 'left') {
                moveVirtualFieldCursor(field, -1);
                ensureFieldVisible(field);
                return;
            }
            if (key === 'right') {
                moveVirtualFieldCursor(field, 1);
                ensureFieldVisible(field);
                return;
            }

            if (isCashOpenAmountField(field)) {
                if (/^\d$/.test(key)) {
                    pushCashOpenAmountDigit(field, key);
                    ensureFieldVisible(field);
                    return;
                }
                if (key === 'backspace') {
                    popCashOpenAmountDigit(field);
                    ensureFieldVisible(field);
                    return;
                }
                if (key === 'clear') {
                    writeCashOpenAmountCents(field, 0);
                    ensureFieldVisible(field);
                    return;
                }
                if (key === 'enter') {
                    submitVirtualFieldEnter(field);
                    ensureFieldVisible(field);
                    return;
                }
                return;
            }

            if (field instanceof HTMLInputElement && field.classList.contains('js-pos-line-qty')) {
                const unitCode = normalizeUnitCode(field.dataset.unitCode || 'UND');
                const allowDecimal = getUnitMeta(unitCode).allowDecimal;

                if (key === 'enter') {
                    submitVirtualFieldEnter(field);
                    ensureFieldVisible(field);
                    return;
                }
                if (key === 'backspace') {
                    removeVirtualFieldCharacter(field);
                    const normalized = normalizeLineQtyRawInput(field.value, unitCode, false);
                    if (normalized !== String(field.value || '')) {
                        field.value = normalized;
                        dispatchFieldInputEvent(field);
                    }
                    ensureFieldVisible(field);
                    return;
                }
                if (key === 'clear') {
                    field.value = '';
                    dispatchFieldInputEvent(field);
                    ensureFieldVisible(field);
                    return;
                }
                if (key === '.' || key === ',') {
                    if (!allowDecimal) {
                        ensureFieldVisible(field);
                        return;
                    }
                    const current = String(field.value || '');
                    if (current.includes('.') || current.includes(',')) {
                        ensureFieldVisible(field);
                        return;
                    }
                }
                if (!/^\d$/.test(key) && key !== '.' && key !== ',') {
                    ensureFieldVisible(field);
                    return;
                }

                insertTextIntoVirtualField(field, key);
                const normalized = normalizeLineQtyRawInput(field.value, unitCode, false);
                if (normalized !== String(field.value || '')) {
                    field.value = normalized;
                    dispatchFieldInputEvent(field);
                }
                ensureFieldVisible(field);
                return;
            }

            if (isDigitsOnlyField(field)) {
                if (key === 'enter') {
                    submitVirtualFieldEnter(field);
                    ensureFieldVisible(field);
                    return;
                }
                if (key === 'backspace') {
                    removeVirtualFieldCharacter(field);
                    normalizeDigitsOnlyField(field);
                    ensureFieldVisible(field);
                    return;
                }
                if (key === 'clear') {
                    field.value = '';
                    setFieldSelectionRangeSafe(field, 0, 0);
                    dispatchFieldInputEvent(field);
                    ensureFieldVisible(field);
                    return;
                }
                if (!/^\d$/.test(key)) {
                    ensureFieldVisible(field);
                    return;
                }
                insertTextIntoVirtualField(field, key);
                normalizeDigitsOnlyField(field);
                ensureFieldVisible(field);
                return;
            }

            if (key === 'backspace') {
                removeVirtualFieldCharacter(field);
                ensureFieldVisible(field);
                return;
            }
            if (key === 'clear') {
                field.value = '';
                setFieldSelectionRangeSafe(field, 0, 0);
                dispatchFieldInputEvent(field);
                ensureFieldVisible(field);
                return;
            }
            if (key === 'symbols') {
                state.mobileKeyboard.symbols = true;
                state.mobileKeyboard.shift = false;
                state.mobileKeyboard.capsLock = false;
                state.mobileKeyboard.shiftTapAt = 0;
                renderVirtualKeyboard();
                return;
            }
            if (key === 'letters') {
                state.mobileKeyboard.symbols = false;
                state.mobileKeyboard.shift = false;
                state.mobileKeyboard.capsLock = false;
                state.mobileKeyboard.shiftTapAt = 0;
                renderVirtualKeyboard();
                return;
            }
            if (key === 'shift') {
                const now = Date.now();
                const lastTap = Number(state.mobileKeyboard.shiftTapAt || 0);
                if (state.mobileKeyboard.capsLock) {
                    state.mobileKeyboard.capsLock = false;
                    state.mobileKeyboard.shift = false;
                    state.mobileKeyboard.shiftTapAt = 0;
                    renderVirtualKeyboard();
                    return;
                }
                if (state.mobileKeyboard.shift && lastTap > 0 && (now - lastTap) <= 450) {
                    state.mobileKeyboard.capsLock = true;
                    state.mobileKeyboard.shift = true;
                    state.mobileKeyboard.shiftTapAt = 0;
                    renderVirtualKeyboard();
                    return;
                }
                state.mobileKeyboard.shift = !state.mobileKeyboard.shift;
                state.mobileKeyboard.capsLock = false;
                state.mobileKeyboard.shiftTapAt = state.mobileKeyboard.shift ? now : 0;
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

            const payload = (state.mobileKeyboard.shift || state.mobileKeyboard.capsLock) && state.mobileKeyboard.layout === 'text'
                ? key.toUpperCase()
                : key;
            insertTextIntoVirtualField(field, payload);
            if (state.mobileKeyboard.shift && !state.mobileKeyboard.capsLock && state.mobileKeyboard.layout === 'text') {
                state.mobileKeyboard.shift = false;
                state.mobileKeyboard.shiftTapAt = 0;
                renderVirtualKeyboard();
            }
            ensureFieldVisible(field);
        };

        const syncMobileFilterUi = () => {
            const open = Boolean(state.mobileFiltersOpen);
            if (ui.toolbar instanceof HTMLElement) {
                ui.toolbar.classList.toggle('is-mobile-filters-open', open);
            }
            if (ui.mobileFiltersPanel instanceof HTMLDetailsElement) {
                ui.mobileFiltersPanel.open = open;
            }
            if (ui.mobileFiltersPanel instanceof HTMLElement) {
                ui.mobileFiltersPanel.setAttribute('aria-hidden', open ? 'false' : 'true');
            }
            if (ui.mobileFiltersToggle instanceof HTMLElement) {
                ui.mobileFiltersToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                ui.mobileFiltersToggle.classList.toggle('is-active', open);
            }
        };

        const setMobileFiltersOpen = (open) => {
            state.mobileFiltersOpen = Boolean(open);
            syncMobileFilterUi();
        };

        const syncMobileFiltersFromDetails = () => {
            if (!(ui.mobileFiltersPanel instanceof HTMLDetailsElement)) return;
            state.mobileFiltersOpen = Boolean(ui.mobileFiltersPanel.open);
            syncMobileFilterUi();
        };

        const isPaymentModalOpen = () => paymentModalEl instanceof HTMLElement
            && paymentModalEl.classList.contains('show');
        const isModalVisible = (modalEl) => modalEl instanceof HTMLElement && modalEl.classList.contains('show');
        const isCtrlEnterShortcut = (event) => {
            const key = String(event.key || '').toLowerCase();
            return (event.ctrlKey || event.metaKey) && !event.shiftKey && !event.altKey && key === 'enter';
        };
        const isCtrlAltShortcut = (event, expectedKey) => {
            const key = String(event.key || '').toLowerCase();
            return (event.ctrlKey || event.metaKey)
                && event.altKey
                && !event.shiftKey
                && key === String(expectedKey || '').toLowerCase();
        };

        let paymentModalViewportBaseline = 0;
        let paymentModalScrollTop = 0;
        let paymentModalWindowScrollY = 0;
        let paymentModalScrollAnchors = [];
        let paymentModalScrollSnapshotFrozenUntil = 0;
        let paymentModalVisualAnchor = null;
        const paymentModalVisualAnchorSelector = [
            '.ventas-pos-payment-field',
            '.ventas-pos-payment-actions',
            '.ventas-pos-payment-equivalence',
            '.ventas-pos-payment-list-wrap',
            '.ventas-pos-payment-item',
            '.ventas-pos-change-box',
            '.ventas-pos-payment-summary-card',
            '.ventas-pos-payment-mode',
            '.ventas-pos-credit-context',
            '.ventas-pos-payment-hero',
            'input',
            'textarea',
            'select',
            'button',
        ].join(', ');

        const resolvePaymentModalBody = (origin = null) => {
            const candidate = origin instanceof HTMLElement
                ? origin.closest('.modal-body')
                : null;
            if (candidate instanceof HTMLElement && paymentModalEl instanceof HTMLElement && paymentModalEl.contains(candidate)) {
                return candidate;
            }
            if (!(paymentModalEl instanceof HTMLElement)) return null;
            const modalBody = paymentModalEl.querySelector('.modal-body');
            return modalBody instanceof HTMLElement ? modalBody : null;
        };

        const collectScrollableAnchors = (origin = null) => {
            const anchors = [];
            const seen = new Set();
            let current = origin instanceof HTMLElement
                ? origin
                : resolvePaymentModalBody(origin);
            while (current instanceof HTMLElement && current !== document.body) {
                const style = window.getComputedStyle(current);
                const overflowY = String(style.overflowY || '').toLowerCase();
                const overflowX = String(style.overflowX || '').toLowerCase();
                const canScrollY = (overflowY.includes('auto') || overflowY.includes('scroll')) && current.scrollHeight > current.clientHeight + 2;
                const canScrollX = (overflowX.includes('auto') || overflowX.includes('scroll')) && current.scrollWidth > current.clientWidth + 2;
                if ((canScrollY || canScrollX) && !seen.has(current)) {
                    anchors.push({
                        element: current,
                        top: Math.max(0, Math.round(current.scrollTop || 0)),
                        left: Math.max(0, Math.round(current.scrollLeft || 0)),
                    });
                    seen.add(current);
                }
                current = current.parentElement;
            }
            anchors.push({
                element: window,
                top: Math.max(0, Math.round(window.scrollY || window.pageYOffset || 0)),
                left: Math.max(0, Math.round(window.scrollX || window.pageXOffset || 0)),
            });
            return anchors;
        };

        const isPaymentModalScrollSnapshotFrozen = () => (
            paymentModalScrollSnapshotFrozenUntil > 0
            && Date.now() < paymentModalScrollSnapshotFrozenUntil
        );

        const clearPaymentModalScrollSnapshotFreeze = () => {
            paymentModalScrollSnapshotFrozenUntil = 0;
        };

        const resolvePaymentModalVisualAnchorCandidate = (candidate, modalBody) => {
            if (!(candidate instanceof HTMLElement) || !(modalBody instanceof HTMLElement) || !modalBody.contains(candidate)) {
                return null;
            }
            const matched = candidate.closest(paymentModalVisualAnchorSelector);
            return matched instanceof HTMLElement && modalBody.contains(matched)
                ? matched
                : candidate;
        };

        const capturePaymentModalVisualAnchor = (origin = null) => {
            const modalBody = resolvePaymentModalBody(origin);
            if (!(modalBody instanceof HTMLElement)) {
                paymentModalVisualAnchor = null;
                return null;
            }
            const bodyRect = modalBody.getBoundingClientRect();
            if (bodyRect.width <= 0 || bodyRect.height <= 0) {
                paymentModalVisualAnchor = null;
                return null;
            }

            let anchorElement = null;
            if (typeof document.elementsFromPoint === 'function') {
                const sampleX = Math.round(bodyRect.left + Math.min(Math.max(bodyRect.width * 0.5, 24), Math.max(24, bodyRect.width - 24)));
                const sampleOffsets = [
                    Math.min(Math.max(56, bodyRect.height * 0.18), Math.max(56, bodyRect.height - 16)),
                    Math.min(Math.max(104, bodyRect.height * 0.36), Math.max(56, bodyRect.height - 16)),
                ];
                for (const offset of sampleOffsets) {
                    const sampleY = Math.round(Math.min(bodyRect.bottom - 8, bodyRect.top + offset));
                    const matched = document.elementsFromPoint(sampleX, sampleY)
                        .map((node) => resolvePaymentModalVisualAnchorCandidate(node, modalBody))
                        .find((node) => node instanceof HTMLElement);
                    if (matched instanceof HTMLElement) {
                        anchorElement = matched;
                        break;
                    }
                }
            }
            if (!anchorElement) {
                anchorElement = resolvePaymentModalVisualAnchorCandidate(origin, modalBody);
            }
            if (!anchorElement) {
                anchorElement = Array.from(modalBody.querySelectorAll(paymentModalVisualAnchorSelector))
                    .find((node) => (
                        node instanceof HTMLElement
                        && node.getBoundingClientRect().bottom > bodyRect.top + 8
                    )) || null;
            }
            if (!(anchorElement instanceof HTMLElement)) {
                paymentModalVisualAnchor = null;
                return null;
            }

            const anchorRect = anchorElement.getBoundingClientRect();
            paymentModalVisualAnchor = {
                element: anchorElement,
                offsetTop: Math.round(anchorRect.top - bodyRect.top),
            };
            return paymentModalVisualAnchor;
        };

        const restorePaymentModalVisualAnchor = (modalBody) => {
            if (!(modalBody instanceof HTMLElement)) return;
            const anchorElement = paymentModalVisualAnchor?.element instanceof HTMLElement
                ? paymentModalVisualAnchor.element
                : null;
            if (!(anchorElement instanceof HTMLElement) || !anchorElement.isConnected || !modalBody.contains(anchorElement)) {
                return;
            }
            const bodyRect = modalBody.getBoundingClientRect();
            if (bodyRect.width <= 0 || bodyRect.height <= 0) return;
            const anchorRect = anchorElement.getBoundingClientRect();
            const targetOffsetTop = Math.round(Number(paymentModalVisualAnchor?.offsetTop || 0));
            const delta = Math.round((anchorRect.top - bodyRect.top) - targetOffsetTop);
            if (Math.abs(delta) > 1) {
                modalBody.scrollTop += delta;
            }
        };

        const rememberPaymentModalScrollPosition = (origin = null, options = {}) => {
            const modalBody = resolvePaymentModalBody(origin);
            if (isPaymentModalScrollSnapshotFrozen() && !Boolean(options?.force)) {
                return modalBody;
            }
            if (modalBody instanceof HTMLElement) {
                paymentModalScrollTop = Math.max(0, Math.round(modalBody.scrollTop || 0));
            }
            paymentModalWindowScrollY = Math.max(0, Math.round(window.scrollY || window.pageYOffset || 0));
            paymentModalScrollAnchors = collectScrollableAnchors(origin);
            return modalBody;
        };

        const freezePaymentModalScrollSnapshot = (origin = null, duration = 760) => {
            rememberPaymentModalScrollPosition(origin, { force: true });
            capturePaymentModalVisualAnchor(origin);
            paymentModalScrollSnapshotFrozenUntil = Date.now() + Math.max(160, Number(duration) || 0);
        };

        const restorePaymentModalScrollPosition = (origin = null, delays = [0]) => {
            const modalBody = resolvePaymentModalBody(origin);
            if (!(modalBody instanceof HTMLElement)) return;
            const safeDelays = Array.isArray(delays) && delays.length ? delays : [0];
            const targetScrollTop = Math.max(0, paymentModalScrollTop || 0);
            const apply = () => {
                if (!modalBody.isConnected) return;
                if (Math.abs((modalBody.scrollTop || 0) - targetScrollTop) > 1) {
                    modalBody.scrollTop = targetScrollTop;
                }
                paymentModalScrollAnchors.forEach((anchor) => {
                    const element = anchor?.element;
                    if (!element) return;
                    if (element === window) {
                        const currentTop = Math.round(window.scrollY || window.pageYOffset || 0);
                        const currentLeft = Math.round(window.scrollX || window.pageXOffset || 0);
                        if (Math.abs(currentTop - anchor.top) > 1 || Math.abs(currentLeft - anchor.left) > 1) {
                            window.scrollTo({ top: anchor.top, left: anchor.left, behavior: 'auto' });
                        }
                        return;
                    }
                    if (!(element instanceof HTMLElement) || !element.isConnected) return;
                    if (Math.abs((element.scrollTop || 0) - anchor.top) > 1) {
                        element.scrollTop = anchor.top;
                    }
                    if (Math.abs((element.scrollLeft || 0) - anchor.left) > 1) {
                        element.scrollLeft = anchor.left;
                    }
                });
                if (Math.abs((window.scrollY || window.pageYOffset || 0) - paymentModalWindowScrollY) > 1) {
                    window.scrollTo({ top: paymentModalWindowScrollY, left: 0, behavior: 'auto' });
                }
                restorePaymentModalVisualAnchor(modalBody);
            };
            safeDelays.forEach((delay) => {
                if (delay > 0) {
                    window.setTimeout(apply, delay);
                } else {
                    apply();
                }
            });
        };

        const syncPaymentModalNativeKeyboardState = () => {
            if (!(paymentModalEl instanceof HTMLElement)) return;
            if (!isPaymentModalOpen()) {
                paymentModalEl.classList.remove('is-native-kb-open', 'is-app-kb-open');
                return;
            }

            const activeField = document.activeElement instanceof HTMLElement ? document.activeElement : null;
            const isModalFieldFocused = activeField
                ? paymentModalEl.contains(activeField) && isKeyboardFocusableField(activeField)
                : false;
            const activeVirtualField = state.mobileKeyboard.activeField instanceof HTMLElement
                ? state.mobileKeyboard.activeField
                : null;
            const visualViewportHeight = Number(window.visualViewport?.height || 0);
            const layoutViewportHeight = Math.max(
                Number(window.innerHeight || 0),
                paymentModalViewportBaseline,
                visualViewportHeight
            );
            const viewportDelta = layoutViewportHeight > 0 && visualViewportHeight > 0
                ? layoutViewportHeight - visualViewportHeight
                : 0;
            const shouldCompact = isModalFieldFocused
                && !isAppKeyboardModeEnabled()
                && viewportDelta > 120;
            const shouldCompactForAppKeyboard = Boolean(
                isAppKeyboardModeEnabled()
                && state.mobileKeyboard.visible
                && activeVirtualField
                && paymentModalEl.contains(activeVirtualField)
            );

            paymentModalEl.classList.toggle('is-native-kb-open', shouldCompact);
            paymentModalEl.classList.toggle('is-app-kb-open', shouldCompactForAppKeyboard);
            if (!shouldCompact && getViewportHeight() > paymentModalViewportBaseline) {
                paymentModalViewportBaseline = Math.round(getViewportHeight());
            }
            if (paymentModalEl.contains(activeField || activeVirtualField || null)) {
                rememberPaymentModalScrollPosition(activeField || activeVirtualField);
            }
        };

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

        const syncPaymentModalAppKeyboardFields = () => {
            const shouldUseAppKeyboard = isPaymentModalOpen() && isAppKeyboardModeEnabled();
            [
                ui.paymentAmount,
                ui.paymentRef,
                ui.changeAmount,
                ui.changeRef,
            ].forEach((field) => {
                if (!(field instanceof HTMLInputElement) && !(field instanceof HTMLTextAreaElement)) return;
                if (shouldUseAppKeyboard) {
                    prepareFieldForVirtualKeyboard(field);
                    return;
                }
                if (field.dataset.posVkManaged === '1' && state.mobileKeyboard.activeField !== field) {
                    restoreManagedVirtualKeyboardField(field);
                }
            });
        };

        const interceptPaymentModalAppKeyboardFocus = (event) => {
            if (!isAppKeyboardModeEnabled() || !isPaymentModalOpen()) return;
            if (!(paymentModalEl instanceof HTMLElement)) return;
            const target = event.target instanceof HTMLElement ? event.target : null;
            if (!target || target.closest('.js-pos-virtual-keyboard')) return;
            const field = target.closest('input, textarea');
            if (!(field instanceof HTMLElement) || !paymentModalEl.contains(field)) return;
            if (!isVirtualKeyboardField(field)) return;
            prepareFieldForVirtualKeyboard(field);
            registerVirtualKeyboardTapIntent(field, event);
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
                prefillPaymentFormFromActiveWebCartReport();
                paymentModalViewportBaseline = Math.max(
                    paymentModalViewportBaseline,
                    Math.round(getViewportHeight()),
                    Math.round(Number(window.innerHeight || 0))
                );
                syncPaymentModalAppKeyboardFields();
                syncPaymentModalNativeKeyboardState();
                focusPaymentField();
                return true;
            }
            updatePaymentContextUi();
            prefillPaymentFormFromActiveWebCartReport();
            paymentModalViewportBaseline = Math.max(
                Math.round(getViewportHeight()),
                Math.round(Number(window.innerHeight || 0))
            );
            syncPaymentModalNativeKeyboardState();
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
            if (isReadOnlyWebOrderContext()) {
                notifyReadOnlyWebOrder();
                return;
            }
            setMobilePanel('products');
            focusInput(ui.codeInput);
        };

        const focusProductSearch = () => {
            focusCodeInput();
        };

        const focusCategoryFilter = () => {
            setMobilePanel('products');
            if (isMobileViewport()) setMobileFiltersOpen(true);
            if (categoryFilterModal) {
                renderCategoryFilterModalOptions();
                categoryFilterModal.show();
                return;
            }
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
            if (ui.adminRequestsBell instanceof HTMLButtonElement) {
                ui.adminRequestsBell.addEventListener('click', () => {
                    syncAdminRequestsHistoryLink();
                    void fetchAdminRequestNotifications({ silent: false });
                });
            }
            if (adminRequestsUi.refresh instanceof HTMLButtonElement) {
                adminRequestsUi.refresh.addEventListener('click', () => {
                    void fetchAdminRequestNotifications({ silent: false });
                });
            }
            if (adminRequestsUi.enableBrowser instanceof HTMLButtonElement) {
                adminRequestsUi.enableBrowser.addEventListener('click', () => {
                    void requestAdminBrowserNotificationPermission(true);
                });
            }
            if (adminRequestsUi.password instanceof HTMLInputElement) {
                adminRequestsUi.password.addEventListener('input', () => {
                    renderAdminRequestNotifications();
                });
            }
            if (adminRequestsUi.note instanceof HTMLInputElement) {
                adminRequestsUi.note.addEventListener('input', () => {
                    renderAdminRequestNotifications();
                });
            }
            if (adminRequestsUi.list instanceof HTMLElement) {
                adminRequestsUi.list.addEventListener('click', (event) => {
                    const target = event.target instanceof Element
                        ? event.target.closest('.js-pos-admin-request-decision')
                        : null;
                    if (!(target instanceof HTMLButtonElement)) return;
                    const decision = trimText(target.dataset.decision || 'approve').toLowerCase() === 'reject'
                        ? 'reject'
                        : 'approve';
                    const requestId = Number(target.dataset.requestId || 0);
                    if (requestId <= 0) return;
                    void submitAdminRequestDecision(requestId, decision);
                });
            }
            if (adminRequestsModalEl instanceof HTMLElement) {
                adminRequestsModalEl.addEventListener('shown.bs.modal', () => {
                    syncAdminRequestsHistoryLink();
                    startAdminRequestNotificationsPolling();
                    void fetchAdminRequestNotifications({ silent: false });
                });
                adminRequestsModalEl.addEventListener('hidden.bs.modal', () => {
                    if (adminRequestsUi.note instanceof HTMLInputElement) {
                        adminRequestsUi.note.value = '';
                    }
                    renderAdminRequestNotifications();
                });
            }
            if (ui.addCode instanceof HTMLButtonElement) {
                ui.addCode.addEventListener('click', () => {
                    addByCodeInput(null, { clearOnMissing: false });
                });
            }
            if (ui.codeInput instanceof HTMLInputElement) {
                ui.codeInput.addEventListener('input', () => {
                    state.search = String(ui.codeInput.value || '').trim();
                    renderProducts();
                });
                ui.codeInput.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        addByCodeInput(null, {
                            fromRemoteScan: event.isTrusted === false,
                            clearOnMissing: false,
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
        if (linkScannerAccessUi.request instanceof HTMLButtonElement) {
            linkScannerAccessUi.request.addEventListener('click', () => {
                void requestRemoteScannerAccessApproval();
            });
        }
        if (linkScannerAccessUi.continue instanceof HTMLButtonElement) {
            linkScannerAccessUi.continue.addEventListener('click', () => {
                void continueLinkScannerAccess();
            });
        }
        if (ratesAutoAccessUi.request instanceof HTMLButtonElement) {
            ratesAutoAccessUi.request.addEventListener('click', () => {
                void requestRatesAutoUpdateApproval(pendingRatesAutoPairKey || '');
            });
        }
        if (ratesAutoAccessUi.continue instanceof HTMLButtonElement) {
            ratesAutoAccessUi.continue.addEventListener('click', () => {
                void continueRatesAutoAccess();
            });
        }
            if (customerEditAccessUi.request instanceof HTMLButtonElement) {
                customerEditAccessUi.request.addEventListener('click', () => {
                    void requestCustomerEditApproval();
                });
            }
            if (customerEditAccessUi.continue instanceof HTMLButtonElement) {
                customerEditAccessUi.continue.addEventListener('click', () => {
                    void continueCustomerEditAccess();
                });
            }
            bindApprovalScanner('customer_edit', 'customer-edit-admin');
            if (customerEditAccessModalEl instanceof HTMLElement) {
                customerEditAccessModalEl.addEventListener('show.bs.modal', () => {
                    renderCustomerEditAccessTarget();
                });
                customerEditAccessModalEl.addEventListener('hidden.bs.modal', () => {
                    if (!hasApprovedApprovalState('customer_edit')) {
                        void resetApprovalState('customer_edit', {
                            message: 'Sin autorizacion activa.',
                            clearPassword: false,
                            cancelPending: true,
                        });
                    }
                    if (customerEditAccessUi.password instanceof HTMLInputElement) {
                        customerEditAccessUi.password.value = '';
                    }
                });
                customerEditAccessModalEl.addEventListener('keydown', (event) => {
                    if (!isCtrlEnterShortcut(event) || isConfirmDialogOpen()) return;
                    event.preventDefault();
                    event.stopPropagation();
                    void continueCustomerEditAccess();
                });
            }
        bindApprovalScanner('remote_scanner_access', 'link-access-admin');
        bindApprovalScanner('rates_auto_update', 'rates-auto-admin');
        if (linkScannerAccessModalEl instanceof HTMLElement) {
            linkScannerAccessModalEl.addEventListener('hidden.bs.modal', () => {
                if (!hasApprovedApprovalState('remote_scanner_access')) {
                    void resetApprovalState('remote_scanner_access', {
                        message: 'Sin autorizacion activa.',
                            clearPassword: false,
                            cancelPending: true,
                        });
                    }
                    if (linkScannerAccessUi.password instanceof HTMLInputElement) {
                        linkScannerAccessUi.password.value = '';
                    }
                });
                linkScannerAccessModalEl.addEventListener('keydown', (event) => {
                    if (!isCtrlEnterShortcut(event) || isConfirmDialogOpen()) return;
                    event.preventDefault();
                    event.stopPropagation();
                    void continueLinkScannerAccess();
                });
            }
            if (linkScannerModalEl instanceof HTMLElement) {
                linkScannerModalEl.addEventListener('shown.bs.modal', async () => {
                    if (!canUseRemoteScannerLink()) {
                        linkScannerModal?.hide();
                        openLinkScannerAccessFlow();
                        return;
                    }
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
                    startRemoteLinkStatusMonitor();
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
                    stopRemoteLinkStatusMonitor();
                });
                linkScannerModalEl.addEventListener('keydown', (event) => {
                    if (!isCtrlEnterShortcut(event) || isConfirmDialogOpen()) return;
                    event.preventDefault();
                    event.stopPropagation();
                    createRemoteLinkSession();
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

            if (ui.header instanceof HTMLElement) {
                ui.header.addEventListener('click', (event) => {
                    if (!isMobileViewport()) return;
                    const target = event.target instanceof Element ? event.target : null;
                    if (!target) return;

                    if (target.closest('.js-pos-header-pin')) {
                        event.preventDefault();
                        setMobileHeaderPinned(!state.mobileHeaderPinned, { persist: true });
                        return;
                    }

                    if (target.closest('.js-pos-header-toggle')) {
                        event.preventDefault();
                        setMobileHeaderOpen(!(state.mobileHeaderOpen || state.mobileHeaderPinned));
                        return;
                    }

                    if (!state.mobileHeaderOpen && !state.mobileHeaderPinned) {
                        setMobileHeaderOpen(true);
                    }
                });
            }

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
            if (ui.appKeyboardToggle instanceof HTMLButtonElement) {
                ui.appKeyboardToggle.addEventListener('click', () => {
                    const currentMode = getEffectiveMobileKeyboardMode(state.mobileKeyboard?.mode);
                    setMobileKeyboardMode(currentMode === 'app' ? 'system' : 'app', true);
                });
            }
            if (keyboardModeModalEl instanceof HTMLElement) {
                keyboardModeModalEl.addEventListener('shown.bs.modal', () => {
                    syncMobileKeyboardModeButtons();
                });
            }
            if (ui.categoryModalTrigger instanceof HTMLButtonElement) {
                ui.categoryModalTrigger.addEventListener('click', () => {
                    renderCategoryFilterModalOptions();
                });
            }
            if (categoryFilterModalEl instanceof HTMLElement) {
                categoryFilterModalEl.addEventListener('shown.bs.modal', () => {
                    renderCategoryFilterModalOptions();
                });
            }
            if (categoryFilterModalList instanceof HTMLElement) {
                categoryFilterModalList.addEventListener('click', (event) => {
                    const button = event.target instanceof Element
                        ? event.target.closest('.js-pos-category-modal-option')
                        : null;
                    if (!(button instanceof HTMLButtonElement)) return;
                    applyCategoryFilter(button.dataset.categoryId || '');
                    categoryFilterModal?.hide();
                });
            }
            if (ui.virtualKeyboardHead instanceof HTMLElement) {
                ui.virtualKeyboardHead.addEventListener('pointerdown', (event) => {
                    if (!isAppKeyboardModeEnabled() || !(ui.virtualKeyboard instanceof HTMLElement) || ui.virtualKeyboard.hidden) return;
                    const target = event.target instanceof Element ? event.target : null;
                    if (!target || target.closest('button')) return;
                    const rect = ui.virtualKeyboard.getBoundingClientRect();
                    const currentFrame = state.mobileKeyboard.frame && typeof state.mobileKeyboard.frame === 'object'
                        ? state.mobileKeyboard.frame
                        : readVirtualKeyboardFrame(getVirtualKeyboardViewportBucket());
                    virtualKeyboardDragSession = {
                        pointerId: event.pointerId,
                        startX: Number(event.clientX || 0),
                        startY: Number(event.clientY || 0),
                        originX: Number.isFinite(currentFrame.x) ? Number(currentFrame.x) : Math.round(rect.left || 0),
                        originY: Number.isFinite(currentFrame.y) ? Number(currentFrame.y) : Math.round(rect.top || 0),
                    };
                    ui.virtualKeyboardHead.setPointerCapture?.(event.pointerId);
                    event.preventDefault();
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
                    const pointerActivatedAt = Number(state.mobileKeyboard.pointerActivated || 0);
                    if (pointerActivatedAt > 0 && (Date.now() - pointerActivatedAt) < 220) {
                        state.mobileKeyboard.pointerActivated = 0;
                        return;
                    }
                    state.mobileKeyboard.pointerActivated = 0;
                    handleVirtualKeyboardKey(keyButton.dataset.key || '');
                });
            }
            if (ui.virtualKeyboardHide instanceof HTMLButtonElement) {
                ui.virtualKeyboardHide.addEventListener('click', () => {
                    deactivateVirtualKeyboardField({ keepVisible: false });
                });
            }
            if (ui.virtualKeyboardExpand instanceof HTMLButtonElement) {
                ui.virtualKeyboardExpand.addEventListener('click', () => {
                    toggleVirtualKeyboardExpanded();
                });
            }
            if (ui.virtualKeyboardSizeDown instanceof HTMLButtonElement) {
                ui.virtualKeyboardSizeDown.addEventListener('click', () => {
                    stepVirtualKeyboardScale(-0.08);
                });
            }
            if (ui.virtualKeyboardSizeUp instanceof HTMLButtonElement) {
                ui.virtualKeyboardSizeUp.addEventListener('click', () => {
                    stepVirtualKeyboardScale(0.08);
                });
            }
            if (ui.virtualKeyboardReset instanceof HTMLButtonElement) {
                ui.virtualKeyboardReset.addEventListener('click', () => {
                    resetVirtualKeyboardFrame();
                });
            }
            if (ui.mobileFiltersToggle instanceof HTMLElement) {
                ui.mobileFiltersToggle.addEventListener('click', (event) => {
                    const isSummaryToggle = ui.mobileFiltersToggle instanceof HTMLElement
                        && ui.mobileFiltersToggle.tagName.toLowerCase() === 'summary';
                    if (isSummaryToggle) {
                        window.setTimeout(() => syncMobileFiltersFromDetails(), 0);
                        return;
                    }
                    setMobileFiltersOpen(!state.mobileFiltersOpen);
                });
            }
            if (ui.mobileFiltersPanel instanceof HTMLDetailsElement) {
                ui.mobileFiltersPanel.addEventListener('toggle', () => {
                    syncMobileFiltersFromDetails();
                });
            }
            const handleViewportChange = () => {
                if (state.mobileKeyboard.visible && state.mobileKeyboard.activeField instanceof HTMLElement) {
                    rememberPaymentModalScrollPosition(state.mobileKeyboard.activeField);
                }
                syncMobileFilterUi();
                syncMobileHeaderUi();
                syncPosViewportHeight();
                syncVirtualKeyboardSpace();
                syncPaymentModalNativeKeyboardState();
                syncMobileKeyboardModeButtons();
                syncCategoryFilterTrigger();
                syncProductScannerTrigger();
                syncScannerModalViewport();
                if (!isAppKeyboardModeEnabled()) {
                    deactivateVirtualKeyboardField({ keepVisible: false });
                    restoreAllManagedVirtualKeyboardFields();
                } else if (state.mobileKeyboard.activeField) {
                    setVirtualKeyboardVisible(true);
                }
                if (state.mobileKeyboard.visible) {
                    syncVirtualKeyboardFrame({ persist: true });
                }
                const activeField = document.activeElement instanceof HTMLElement ? document.activeElement : null;
                if (activeField) {
                    window.setTimeout(() => ensureFieldVisible(activeField), 60);
                } else if (isPaymentModalOpen()) {
                    restorePaymentModalScrollPosition(null, [0, 90, 180, 320]);
                }
                scheduleVirtualKeyboardCaretSync();
            };
            window.addEventListener('resize', handleViewportChange);
            window.addEventListener('orientationchange', () => {
                handleViewportChange();
                restartScannerAfterViewportRotate();
            });
            window.visualViewport?.addEventListener('resize', handleViewportChange);
            window.visualViewport?.addEventListener('scroll', handleViewportChange);
            document.addEventListener('pointerdown', (event) => {
                const target = event.target instanceof HTMLElement ? event.target : null;
                if (!target) return;
                if (
                    isMobileViewport()
                    && state.mobileHeaderOpen
                    && !state.mobileHeaderPinned
                    && !target.closest('.js-pos-header')
                ) {
                    setMobileHeaderOpen(false);
                }
                if (!isAppKeyboardModeEnabled()) return;
                if (target.closest('.js-pos-virtual-keyboard')) return;
                if (target.closest('.js-pos-vk-trigger')) return;
                const field = target.closest('input, textarea');
                if (field instanceof HTMLElement && isVirtualKeyboardField(field)) {
                    primeFieldForVirtualKeyboard(field);
                    registerVirtualKeyboardTapIntent(field, event);
                }
            }, true);
            document.addEventListener('pointermove', (event) => {
                if (virtualKeyboardDragSession && event.pointerId === virtualKeyboardDragSession.pointerId) {
                    state.mobileKeyboard.frame = {
                        bucket: getVirtualKeyboardViewportBucket(),
                        x: virtualKeyboardDragSession.originX + Math.round(Number(event.clientX || 0) - virtualKeyboardDragSession.startX),
                        y: virtualKeyboardDragSession.originY + Math.round(Number(event.clientY || 0) - virtualKeyboardDragSession.startY),
                        scale: state.mobileKeyboard.frame?.scale,
                        expanded: Boolean(state.mobileKeyboard.frame?.expanded),
                    };
                    syncVirtualKeyboardFrame({ persist: false, withRaf: false, reflowMeta: false });
                    event.preventDefault();
                    return;
                }
                if (!isAppKeyboardModeEnabled()) return;
                if (!Number.isFinite(virtualKeyboardGesturePointerId) || event.pointerId !== virtualKeyboardGesturePointerId) return;
                const deltaX = Math.abs(Number(event.clientX || 0) - virtualKeyboardGestureStartX);
                const deltaY = Math.abs(Number(event.clientY || 0) - virtualKeyboardGestureStartY);
                if (Math.max(deltaX, deltaY) < virtualKeyboardDragThreshold) return;
                suppressVirtualKeyboardTapIntent();
            }, true);
            document.addEventListener('pointerup', (event) => {
                if (virtualKeyboardDragSession && event.pointerId === virtualKeyboardDragSession.pointerId) {
                    syncVirtualKeyboardFrame({ persist: true });
                    virtualKeyboardDragSession = null;
                    return;
                }
                if (!Number.isFinite(virtualKeyboardGesturePointerId) || event.pointerId !== virtualKeyboardGesturePointerId) return;
                virtualKeyboardGesturePointerId = null;
            }, true);
            document.addEventListener('pointercancel', (event) => {
                if (virtualKeyboardDragSession && event.pointerId === virtualKeyboardDragSession.pointerId) {
                    syncVirtualKeyboardFrame({ persist: true });
                    virtualKeyboardDragSession = null;
                    return;
                }
                if (!Number.isFinite(virtualKeyboardGesturePointerId) || event.pointerId !== virtualKeyboardGesturePointerId) return;
                suppressVirtualKeyboardTapIntent();
            }, true);
            document.addEventListener('click', (event) => {
                const target = event.target instanceof HTMLElement ? event.target : null;
                if (!target || !isAppKeyboardModeEnabled()) return;
                if (target.closest('.js-pos-virtual-keyboard')) return;
                if (target.closest('.js-pos-vk-trigger')) return;
                const actionTarget = resolveVirtualKeyboardActionTarget(target);
                const field = target.closest('input, textarea');
                if (field instanceof HTMLElement && isVirtualKeyboardField(field)) {
                    if (isVirtualKeyboardTapSuppressed()) return;
                    clearVirtualKeyboardTapIntent();
                    activateVirtualKeyboardField(field, { fromPointer: true });
                    return;
                }
                if (!state.mobileKeyboard.visible) return;
                if (actionTarget instanceof HTMLElement) {
                    rememberPaymentModalScrollPosition(state.mobileKeyboard.activeField);
                    window.setTimeout(() => {
                        if (state.mobileKeyboard.visible) {
                            deactivateVirtualKeyboardField({ keepVisible: false });
                        }
                    }, 0);
                    return;
                }
                deactivateVirtualKeyboardField({ keepVisible: false });
            }, true);
            document.addEventListener('focusin', (event) => {
                const target = event.target instanceof HTMLElement ? event.target : null;
                if (!target) return;
                syncPosViewportHeight();
                syncPaymentModalNativeKeyboardState();
                if (isAppKeyboardModeEnabled() && isVirtualKeyboardField(target)) {
                    if (isVirtualKeyboardTapSuppressed() || isVirtualKeyboardTapIntentPending(target)) {
                        return;
                    }
                    activateVirtualKeyboardField(target, { skipFocus: true });
                }
                window.setTimeout(() => ensureFieldVisible(target), 180);
            });
            document.addEventListener('focusout', () => {
                window.setTimeout(() => {
                    syncPosViewportHeight();
                    syncPaymentModalNativeKeyboardState();
                    restorePaymentModalScrollPosition(null, [0, 80, 180, 320, 480]);
                }, 180);
            });
            syncPosViewportHeight();
            syncPaymentModalNativeKeyboardState();
            syncMobileKeyboardModeButtons();
            syncCategoryFilterTrigger();
            syncVirtualKeyboardStatus();

            if (ui.customerQuery instanceof HTMLInputElement) {
                ui.customerQuery.addEventListener('input', () => {
                    if (isReadOnlyWebOrderContext()) return;
                    state.customerSearch = String(ui.customerQuery?.value || '').trim();
                    if (state.customerSearch === '') {
                        renderCustomerSuggestions([]);
                        return;
                    }
                    renderCustomerSuggestions(findCustomers(state.customerSearch, 8));
                });
                ui.customerQuery.addEventListener('focus', () => {
                    if (isReadOnlyWebOrderContext()) return;
                    const query = String(ui.customerQuery?.value || '').trim();
                    if (query !== '') {
                        renderCustomerSuggestions(findCustomers(query, 8));
                    }
                });
                ui.customerQuery.addEventListener('keydown', (event) => {
                    if (isReadOnlyWebOrderContext()) {
                        event.preventDefault();
                        notifyReadOnlyWebOrder();
                        return;
                    }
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
                    if (isReadOnlyWebOrderContext()) {
                        notifyReadOnlyWebOrder();
                        return;
                    }
                    const target = event.target instanceof Element ? event.target.closest('.js-pos-customer-suggestion') : null;
                    if (!(target instanceof HTMLElement)) return;
                    const customerId = Number(target.dataset.customerId || 0);
                    setSelectedCustomer(customerId > 0 ? customerId : null);
                });
            }
            if (ui.customerClear instanceof HTMLButtonElement) {
                ui.customerClear.addEventListener('click', () => {
                    if (isReadOnlyWebOrderContext()) {
                        notifyReadOnlyWebOrder();
                        return;
                    }
                    setSelectedCustomer(null);
                    if (ui.customerQuery instanceof HTMLInputElement) ui.customerQuery.value = '';
                });
            }
            if (ui.openCustomerList instanceof HTMLButtonElement) {
                ui.openCustomerList.addEventListener('click', () => {
                    if (isReadOnlyWebOrderContext()) {
                        notifyReadOnlyWebOrder();
                        return;
                    }
                    renderCustomerListModal(String(customerListUi.search?.value || ''));
                });
            }
            if (ui.openCustomer instanceof HTMLButtonElement) {
                ui.openCustomer.addEventListener('click', () => {
                    if (isReadOnlyWebOrderContext()) {
                        notifyReadOnlyWebOrder();
                        return;
                    }
                    state.customerEditingId = 0;
                    state.pendingCustomerEditId = 0;
                    setCustomerFormMode('create');
                    clearCustomerErrors();
                    resetCustomerFormDefaults();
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
                    if (isReadOnlyWebOrderContext()) {
                        notifyReadOnlyWebOrder();
                        return;
                    }
                    const rawTarget = event.target instanceof Element ? event.target : null;
                    if (!rawTarget) return;
                    const editButton = rawTarget.closest('.js-pos-customer-edit');
                    if (editButton instanceof HTMLElement) {
                        const customerId = Number(editButton.dataset.customerId || 0);
                        openCustomerEditAccessFlow(customerId);
                        return;
                    }
                    const target = rawTarget.closest('.js-pos-customer-list-row');
                    if (!(target instanceof HTMLElement)) return;
                    const customerId = Number(target.dataset.customerId || 0);
                    setSelectedCustomer(customerId > 0 ? customerId : null);
                    customerListModal?.hide();
                });
            }

            if (ui.openDrafts instanceof HTMLButtonElement) {
                ui.openDrafts.addEventListener('click', () => {
                    setDraftModalTab(state.draftModalTab);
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
                            notify('warning', String(deleteBtn.dataset.disabledReason || 'Debes liberar el carrito antes de eliminarlo.'));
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
                    const releaseBtn = rawTarget.closest('.js-pos-credit-release');
                    if (releaseBtn instanceof HTMLElement) {
                        if (releaseBtn instanceof HTMLButtonElement && releaseBtn.disabled) {
                            notify('warning', String(releaseBtn.dataset.disabledReason || 'Esta cuenta no se puede liberar desde esta caja.'));
                            return;
                        }
                        const creditId = Number(releaseBtn.dataset.creditId || 0);
                        const rowEl = releaseBtn.closest('[data-credit-id]');
                        const branchId = Number(ui.branch?.value || (rowEl instanceof HTMLElement ? rowEl.dataset.creditBranchId || 0 : 0) || 0);
                        void releaseCreditFromDraftRow(creditId, branchId);
                        return;
                    }
                    const loadBtn = rawTarget.closest('.js-pos-credit-load');
                    if (!(loadBtn instanceof HTMLElement)) return;
                    if (loadBtn instanceof HTMLButtonElement && loadBtn.disabled) {
                        notify('warning', 'La cuenta seleccionada ya no admite abonos.');
                        return;
                    }
                    const creditId = Number(loadBtn.dataset.creditId || 0);
                    const rowEl = loadBtn.closest('[data-credit-id]');
                    const branchId = Number(ui.branch?.value || (rowEl instanceof HTMLElement ? rowEl.dataset.creditBranchId || 0 : 0) || 0);
                    openCreditLoadFlow(creditId, branchId);
                });
            }
            if (draftModalEl instanceof HTMLElement) {
                draftModalEl.addEventListener('shown.bs.modal', () => {
                    cleanupNonBlockingModalState();
                    setDraftModalTab(state.draftModalTab);
                    refreshDraftModalRows(String(draftUi.search?.value || ''));
                    draftUi.search?.focus();
                });
                draftModalEl.addEventListener('hidden.bs.modal', () => {
                    cleanupNonBlockingModalState();
                });
            }

            if (ui.category instanceof HTMLSelectElement) {
                ui.category.addEventListener('change', () => {
                    applyCategoryFilter(ui.category?.value || '');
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
                    renderQuickStockFormOptions();
                });
            }
            if (ui.rate instanceof HTMLSelectElement) {
                ui.rate.addEventListener('change', () => {
                    repriceCart();
                    renderProducts();
                });
            }
            ui.paymentModeButtons.forEach((button) => {
                if (!(button instanceof HTMLButtonElement)) return;
                button.addEventListener('click', () => {
                    handlePaymentModeSelection(button.dataset.mode || 'contado');
                });
            });

            if (ui.productsWrap instanceof HTMLElement) {
                ui.productsWrap.addEventListener('click', (event) => {
                    const rawTarget = event.target instanceof Element ? event.target : null;
                    if (!rawTarget) return;
                    const quickStockBtn = rawTarget.closest('.js-pos-product-quick-stock');
                    if (quickStockBtn instanceof HTMLElement) {
                        const stockProduct = state.maps.productById.get(Number(quickStockBtn.dataset.productId || 0));
                        if (stockProduct) {
                            openQuickStockModalForProduct(stockProduct);
                        }
                        event.preventDefault();
                        event.stopPropagation();
                        return;
                    }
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
                    if (target.closest('.ventas-pos-line-cell-unit') || target.closest('.ventas-pos-line-cell-total')) {
                        previewCartLinePriceInUsd(key);
                        return;
                    }
                    if (isReadOnlyWebOrderContext()) {
                        if (target.closest('.js-pos-line-remove') || target.closest('.js-pos-line-qty') || target.closest('[data-line-key]')) {
                            notifyReadOnlyWebOrder();
                        }
                        return;
                    }
                    if (target.closest('.js-pos-line-remove')) {
                        state.cart.delete(key);
                        renderCart();
                        refreshRenderedProductStockState();
                        recalcTotals();
                        scheduleReservationSync(100);
                        return;
                    }
                    if (target.closest('.js-pos-line-qty')) return;
                    const qtyInput = row.querySelector('.js-pos-line-qty');
                    if (!(qtyInput instanceof HTMLInputElement)) return;
                    focusInput(qtyInput, { fromPointer: true });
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
                ui.lines.addEventListener('keydown', (event) => {
                    const target = event.target instanceof Element ? event.target : null;
                    if (!(target instanceof HTMLInputElement) || !target.classList.contains('js-pos-line-qty')) return;
                    const row = target.closest('[data-line-key]');
                    if (!(row instanceof HTMLElement)) return;
                    const key = String(row.dataset.lineKey || '');
                    const line = state.cart.get(key);
                    if (!line) return;
                    if (isReadOnlyWebOrderContext()) {
                        event.preventDefault();
                        notifyReadOnlyWebOrder();
                        return;
                    }
                    const unitCode = normalizeUnitCode(line.unidad || 'UND');
                    const allowDecimal = getUnitMeta(unitCode).allowDecimal;

                    if (event.key === '.' || event.key === ',') {
                        if (!allowDecimal) {
                            event.preventDefault();
                            return;
                        }
                        const current = String(target.value || '');
                        if (current.includes('.') || current.includes(',')) {
                            event.preventDefault();
                            return;
                        }
                    }

                    if (event.key === 'Enter') {
                        event.preventDefault();
                        applyQtyInputChange(key, line, target, true);
                    }
                });
                ui.lines.addEventListener('focusout', (event) => {
                    const target = event.target instanceof Element ? event.target : null;
                    if (!(target instanceof HTMLInputElement) || !target.classList.contains('js-pos-line-qty')) return;
                    const row = target.closest('[data-line-key]');
                    if (!(row instanceof HTMLElement)) return;
                    const key = String(row.dataset.lineKey || '');
                    const line = state.cart.get(key);
                    if (!line) return;
                    applyQtyInputChange(key, line, target, true);
                });
            }

            if (ui.paymentAdd instanceof HTMLButtonElement) {
                ui.paymentAdd.addEventListener('click', () => {
                    const actionState = resolvePaymentActionState();
                    if (actionState.paymentAddDisabled) {
                        notify('info', actionState.paymentAddTitle || 'No puedes agregar mas pagos.');
                        return;
                    }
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
                    if (isCreditSaleMode()) {
                        const creditTarget = Math.max(0, toNumber(state.totals.payment_target || state.totals.total || 0, 0));
                        const nextPaid = Number(formatDecimal(toNumber(state.totals.paid || 0, 0) + converted, 2, false));
                        if (nextPaid >= Math.max(0, creditTarget - 0.009)) {
                            notify('warning', 'En modo credito el abono inicial debe dejar saldo pendiente. Usa contado si quieres cobrar el total.');
                            return;
                        }
                    }
                    if (isCreditAbonoContext()) {
                        const creditTarget = Number(formatDecimal(resolveActiveCreditTargetVes(), 2, false));
                        const creditToleranceVes = resolveCreditVesTolerance();
                        const nextPaid = Number(formatDecimal(toNumber(state.totals.paid || 0, 0) + converted, 2, false));
                        if (creditTarget > 0 && nextPaid > (creditTarget + creditToleranceVes)) {
                            notify('warning', `El abono excede el saldo disponible (${formatVesDisplay(creditTarget)}).`);
                            return;
                        }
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
                        referencia: String(normalizeDigitsOnlyField(ui.paymentRef) || '').trim() || null,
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
                    normalizeMoneyInputField(ui.paymentAmount, false);
                    syncPaymentEquivalentHint();
                });
                ['change', 'blur'].forEach((eventName) => {
                    ui.paymentAmount.addEventListener(eventName, () => {
                        normalizeMoneyInputField(ui.paymentAmount, true);
                        syncPaymentEquivalentHint();
                });
            });
        }
        if (ratesAutoAccessModalEl instanceof HTMLElement) {
            ratesAutoAccessModalEl.addEventListener('shown.bs.modal', () => {
                syncRatesAutoAccessModalStack();
            });
            ratesAutoAccessModalEl.addEventListener('hidden.bs.modal', () => {
                const approved = hasApprovedApprovalState('rates_auto_update');
                if (!approved) {
                    void resetApprovalState('rates_auto_update', {
                        message: 'Sin autorizacion activa.',
                        clearPassword: false,
                        cancelPending: true,
                    });
                }
                if (ratesAutoAccessUi.password instanceof HTMLInputElement) {
                    ratesAutoAccessUi.password.value = '';
                }
                resolvePendingRatesAutoGuard({
                    allowed: approved,
                    approval_request_id: approved
                        ? Number(ensureApprovalState('rates_auto_update').requestId || 0) || 0
                        : 0,
                    admin_password: '',
                });
                resetRatesAutoAccessModalStack();
            });
            ratesAutoAccessModalEl.addEventListener('keydown', (event) => {
                if (!isCtrlEnterShortcut(event) || isConfirmDialogOpen()) return;
                event.preventDefault();
                event.stopPropagation();
                void continueRatesAutoAccess();
            });
        }
            if (ui.paymentRef instanceof HTMLInputElement) {
                ui.paymentRef.addEventListener('input', () => {
                    normalizeDigitsOnlyField(ui.paymentRef);
                });
                ['change', 'blur', 'paste'].forEach((eventName) => {
                    ui.paymentRef.addEventListener(eventName, () => {
                        normalizeDigitsOnlyField(ui.paymentRef);
                    });
                });
            }
            if (ui.paymentFillPending instanceof HTMLButtonElement) {
                ui.paymentFillPending.addEventListener('click', () => {
                    fillSelectedPaymentPendingAmount();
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

            if (ui.changeAmount instanceof HTMLInputElement) {
                ui.changeAmount.addEventListener('input', () => {
                    normalizeMoneyInputField(ui.changeAmount, false);
                });
                ['change', 'blur'].forEach((eventName) => {
                    ui.changeAmount.addEventListener(eventName, () => {
                        normalizeMoneyInputField(ui.changeAmount, true);
                    });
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
            if (ui.creditPaymentsOpen instanceof HTMLButtonElement) {
                ui.creditPaymentsOpen.addEventListener('click', () => {
                    if (ui.creditPaymentsOpen.disabled || !isCreditAbonoContext()) return;
                    renderCreditPaymentsModal();
                    creditPaymentsModal?.show();
                });
            }
            if (ui.creditWhatsappOpen instanceof HTMLAnchorElement) {
                ui.creditWhatsappOpen.addEventListener('click', (event) => {
                    const disabled = ui.creditWhatsappOpen.classList.contains('is-disabled')
                        || ui.creditWhatsappOpen.getAttribute('aria-disabled') === 'true';
                    if (disabled) {
                        event.preventDefault();
                    }
                });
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
            if (ui.darkModeToggle instanceof HTMLButtonElement) {
                ui.darkModeToggle.addEventListener('click', () => {
                    toggleDarkMode();
                });
            }
            function bindApprovalScanner(actionKey, scannerTarget) {
                const scanButton = findApprovalElements(actionKey).scan;
                if (scanButton instanceof HTMLButtonElement) {
                    scanButton.addEventListener('click', () => {
                        openScannerFor(scannerTarget);
                    });
                }
            }

            if (cashOpenForm.form instanceof HTMLFormElement) {
                cashOpenForm.form.addEventListener('submit', (event) => {
                    event.preventDefault();
                    void openCash();
                });
            }
            const cashOpenRequestButton = cashOpenAuthModalEl?.querySelector('.js-pos-cash-open-admin-request');
            if (cashOpenRequestButton instanceof HTMLButtonElement) {
                cashOpenRequestButton.addEventListener('click', () => {
                    void requestCashOpenApproval();
                });
            }
            if (cashOpenAuthUi.continue instanceof HTMLButtonElement) {
                cashOpenAuthUi.continue.addEventListener('click', () => {
                    void continueCashOpenApproval();
                });
            }
            bindApprovalScanner('cash_open', 'cash-open-admin');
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
            const draftDeleteRequestButton = draftDeleteModalEl?.querySelector('.js-pos-draft-delete-admin-request');
            if (draftDeleteRequestButton instanceof HTMLButtonElement) {
                draftDeleteRequestButton.addEventListener('click', () => {
                    void requestDraftDeleteApproval();
                });
            }
            if (draftTransferForm.form instanceof HTMLFormElement) {
                draftTransferForm.form.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    await transferDraftById();
                });
            }
            const draftTransferRequestButton = draftTransferModalEl?.querySelector('.js-pos-draft-transfer-admin-request');
            if (draftTransferRequestButton instanceof HTMLButtonElement) {
                draftTransferRequestButton.addEventListener('click', () => {
                    void requestDraftTransferApproval();
                });
            }
            bindApprovalScanner('draft_transfer', 'draft-transfer-admin');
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
            if (customerForm.documentType instanceof HTMLSelectElement) {
                customerForm.documentType.addEventListener('change', () => {
                    syncCustomerDocumentInputUi();
                });
            }
            if (customerForm.rif instanceof HTMLInputElement) {
                ['input', 'change', 'blur', 'paste'].forEach((eventName) => {
                    customerForm.rif.addEventListener(eventName, () => {
                        normalizeDigitsOnlyField(customerForm.rif);
                    });
                });
            }
            if (customerForm.phone instanceof HTMLInputElement) {
                ['input', 'change', 'blur', 'paste'].forEach((eventName) => {
                    customerForm.phone.addEventListener(eventName, () => {
                        normalizeDigitsOnlyField(customerForm.phone);
                    });
                });
            }
            if (customerForm.phoneCountry instanceof HTMLInputElement) {
                ['change', 'blur', 'paste'].forEach((eventName) => {
                    customerForm.phoneCountry.addEventListener(eventName, () => {
                        customerForm.phoneCountry.value = normalizePhoneCountryCode(customerForm.phoneCountry.value, defaultPhoneCountryCode);
                    });
                });
            }
            if (customerModalEl instanceof HTMLElement) {
                customerModalEl.addEventListener('hidden.bs.modal', () => {
                    const wasEditing = Number(state.customerEditingId || 0) > 0;
                    state.customerEditingId = 0;
                    state.pendingCustomerEditId = 0;
                    clearCustomerErrors();
                    if (customerForm.form instanceof HTMLFormElement) {
                        customerForm.form.reset();
                    }
                    if (customerForm.documentType instanceof HTMLSelectElement) {
                        customerForm.documentType.value = 'cedula_v';
                    }
                    resetCustomerFormDefaults();
                    if (wasEditing && !state.isPrivilegedPos) {
                        void resetApprovalState('customer_edit', {
                            message: 'Sin autorizacion activa.',
                            clearPassword: true,
                            cancelPending: false,
                        });
                    }
                });
                customerModalEl.addEventListener('shown.bs.modal', () => {
                    if (Number(state.customerEditingId || 0) > 0) {
                        setCustomerFormMode('edit');
                        focusInput(customerForm.name ?? customerForm.rif);
                    } else {
                        if (customerForm.documentType instanceof HTMLSelectElement) {
                            customerForm.documentType.value = normalizeCustomerDocumentType(customerForm.documentType.value || 'cedula_v');
                        }
                        resetCustomerFormDefaults();
                        setCustomerFormMode('create');
                        focusInput(customerForm.rif);
                    }
                });
                customerModalEl.addEventListener('keydown', (event) => {
                    if (!isCtrlEnterShortcut(event) || isConfirmDialogOpen()) return;
                    event.preventDefault();
                    event.stopPropagation();
                    saveCustomer();
                });
            }
            if (quickProductForm.form instanceof HTMLFormElement) {
                quickProductForm.form.addEventListener('submit', (event) => {
                    event.preventDefault();
                    void saveQuickProduct();
                });
            }
            const quickProductRequestButton = quickProductAuthModalEl?.querySelector('.js-pos-quick-product-admin-request');
            if (quickProductRequestButton instanceof HTMLButtonElement) {
                quickProductRequestButton.addEventListener('click', () => {
                    void requestQuickProductApproval();
                });
            }
            if (quickProductAuthUi.continue instanceof HTMLButtonElement) {
                quickProductAuthUi.continue.addEventListener('click', () => {
                    void continueQuickProductApproval();
                });
            }
            bindApprovalScanner('quick_product', 'quick-product-admin');
            if (quickStockForm.form instanceof HTMLFormElement) {
                quickStockForm.form.addEventListener('submit', (event) => {
                    event.preventDefault();
                    void saveQuickStock();
                });
            }
            const quickStockRequestButton = quickStockAuthModalEl?.querySelector('.js-pos-quick-stock-admin-request');
            if (quickStockRequestButton instanceof HTMLButtonElement) {
                quickStockRequestButton.addEventListener('click', () => {
                    void requestQuickStockApproval();
                });
            }
            if (quickStockAuthUi.continue instanceof HTMLButtonElement) {
                quickStockAuthUi.continue.addEventListener('click', () => {
                    void continueQuickStockApproval();
                });
            }
            bindApprovalScanner('quick_stock', 'quick-stock-admin');
            if (quickProductForm.skuScanner instanceof HTMLButtonElement) {
                quickProductForm.skuScanner.addEventListener('click', () => {
                    openScannerFor('quick-product-sku');
                });
            }
            if (quickStockForm.productScanner instanceof HTMLButtonElement) {
                quickStockForm.productScanner.addEventListener('click', () => {
                    openScannerFor('quick-stock-product');
                });
            }
            if (quickStockForm.productPicker instanceof HTMLButtonElement) {
                quickStockForm.productPicker.addEventListener('click', () => {
                    openQuickStockProductPicker();
                });
            }
            if (quickStockForm.productSearch instanceof HTMLInputElement) {
                quickStockForm.productSearch.addEventListener('click', () => {
                    openQuickStockProductPicker();
                });
                quickStockForm.productSearch.addEventListener('keydown', (event) => {
                    if (event.key !== 'Enter' && event.key !== ' ') return;
                    event.preventDefault();
                    openQuickStockProductPicker();
                });
            }
            if (quickStockForm.qty instanceof HTMLInputElement) {
                quickStockForm.qty.addEventListener('input', () => {
                    normalizeQuickStockQtyField(false);
                });
                quickStockForm.qty.addEventListener('focusout', () => {
                    normalizeQuickStockQtyField(true);
                });
            }
            if (quickStockForm.cost instanceof HTMLInputElement) {
                quickStockForm.cost.addEventListener('input', () => {
                    normalizeQuickStockCostField(false);
                });
                quickStockForm.cost.addEventListener('focusout', () => {
                    normalizeQuickStockCostField(true);
                });
            }
            if (quickProductModalEl instanceof HTMLElement) {
                quickProductModalEl.addEventListener('shown.bs.modal', () => {
                    resetQuickProductForm();
                });
                quickProductModalEl.addEventListener('hidden.bs.modal', () => {
                    void resetApprovalState('quick_product', {
                        message: 'Sin autorizacion activa.',
                        clearPassword: false,
                        cancelPending: true,
                    });
                    if (quickProductForm.submit instanceof HTMLButtonElement) {
                        quickProductForm.submit.disabled = false;
                    }
                });
                quickProductModalEl.addEventListener('keydown', (event) => {
                    if (!isCtrlEnterShortcut(event) || isConfirmDialogOpen()) return;
                    event.preventDefault();
                    event.stopPropagation();
                    void saveQuickProduct();
                });
            }
            if (quickProductAuthModalEl instanceof HTMLElement) {
                quickProductAuthModalEl.addEventListener('hidden.bs.modal', () => {
                    if (!hasApprovedApprovalState('quick_product')) {
                        void resetApprovalState('quick_product', {
                            message: 'Sin autorizacion activa.',
                            clearPassword: false,
                            cancelPending: true,
                        });
                    }
                });
                quickProductAuthModalEl.addEventListener('keydown', (event) => {
                    if (!isCtrlEnterShortcut(event) || isConfirmDialogOpen()) return;
                    event.preventDefault();
                    event.stopPropagation();
                    void continueQuickProductApproval();
                });
            }
            if (quickStockModalEl instanceof HTMLElement) {
                quickStockModalEl.addEventListener('shown.bs.modal', () => {
                    resetQuickStockForm();
                });
                quickStockModalEl.addEventListener('hidden.bs.modal', () => {
                    quickStockProductPickerModal?.hide();
                    void resetApprovalState('quick_stock', {
                        message: 'Sin autorizacion activa.',
                        clearPassword: false,
                        cancelPending: true,
                    });
                    if (quickStockForm.submit instanceof HTMLButtonElement) {
                        quickStockForm.submit.disabled = false;
                    }
                });
                quickStockModalEl.addEventListener('keydown', (event) => {
                    if (!isCtrlEnterShortcut(event) || isConfirmDialogOpen()) return;
                    event.preventDefault();
                    event.stopPropagation();
                    void saveQuickStock();
                });
            }
            if (quickStockAuthModalEl instanceof HTMLElement) {
                quickStockAuthModalEl.addEventListener('hidden.bs.modal', () => {
                    if (!hasApprovedApprovalState('quick_stock')) {
                        void resetApprovalState('quick_stock', {
                            message: 'Sin autorizacion activa.',
                            clearPassword: false,
                            cancelPending: true,
                        });
                    }
                });
                quickStockAuthModalEl.addEventListener('keydown', (event) => {
                    if (!isCtrlEnterShortcut(event) || isConfirmDialogOpen()) return;
                    event.preventDefault();
                    event.stopPropagation();
                    void continueQuickStockApproval();
                });
            }
            if (quickStockProductPickerUi.search instanceof HTMLInputElement) {
                quickStockProductPickerUi.search.addEventListener('input', () => {
                    renderQuickStockProductPicker(String(quickStockProductPickerUi.search?.value || ''));
                });
                quickStockProductPickerUi.search.addEventListener('keydown', (event) => {
                    if (event.key !== 'Enter') return;
                    const first = quickStockProductPickerUi.list instanceof HTMLElement
                        ? quickStockProductPickerUi.list.querySelector('.js-pos-quick-stock-picker-row')
                        : null;
                    if (!(first instanceof HTMLElement)) return;
                    event.preventDefault();
                    const productId = Number(first.dataset.productId || 0);
                    const product = state.maps.productById.get(productId) || null;
                    if (!product) return;
                    setQuickStockSelectedProduct(product);
                    quickStockProductPickerModal?.hide();
                    window.setTimeout(() => focusInput(quickStockForm.qty), 90);
                });
            }
            if (quickStockProductPickerUi.list instanceof HTMLElement) {
                quickStockProductPickerUi.list.addEventListener('click', (event) => {
                    const target = event.target instanceof Element ? event.target.closest('.js-pos-quick-stock-picker-row') : null;
                    if (!(target instanceof HTMLElement)) return;
                    const productId = Number(target.dataset.productId || 0);
                    const product = state.maps.productById.get(productId) || null;
                    if (!product) return;
                    setQuickStockSelectedProduct(product);
                    quickStockProductPickerModal?.hide();
                    window.setTimeout(() => focusInput(quickStockForm.qty), 90);
                });
            }
            if (quickStockProductPickerModalEl instanceof HTMLElement) {
                quickStockProductPickerModalEl.addEventListener('shown.bs.modal', () => {
                    renderQuickStockProductPicker(String(quickStockProductPickerUi.search?.value || ''));
                    quickStockProductPickerUi.search?.focus();
                });
                quickStockProductPickerModalEl.addEventListener('hidden.bs.modal', () => {
                    if (quickStockProductPickerUi.search instanceof HTMLInputElement) {
                        quickStockProductPickerUi.search.value = '';
                    }
                });
            }
            if (ui.openQuickProduct instanceof HTMLButtonElement) {
                ui.openQuickProduct.addEventListener('click', () => {
                    renderQuickProductFormOptions();
                    syncQuickAdminRequirement();
                });
            }
            if (ui.openSaleMeta instanceof HTMLButtonElement) {
                ui.openSaleMeta.addEventListener('click', () => {
                    openSaleMetaAccessFlow();
                });
            }
            if (ui.openLinkScanner instanceof HTMLButtonElement) {
                ui.openLinkScanner.addEventListener('click', () => {
                    openLinkScannerAccessFlow();
                });
            }
            if (ui.openQuickStock instanceof HTMLButtonElement) {
                ui.openQuickStock.addEventListener('click', () => {
                    quickStockPrefillProductId = 0;
                    renderQuickStockFormOptions();
                    syncQuickAdminRequirement();
                });
            }
            const paymentCreditRequestButton = paymentCreditAuthModalEl?.querySelector('.js-pos-payment-credit-request');
            if (paymentCreditRequestButton instanceof HTMLButtonElement) {
                paymentCreditRequestButton.addEventListener('click', () => {
                    void requestPaymentCreditApproval();
                });
            }
            const creditLoadRequestButton = creditLoadAuthModalEl?.querySelector('.js-pos-credit-load-request');
            if (creditLoadRequestButton instanceof HTMLButtonElement) {
                creditLoadRequestButton.addEventListener('click', () => {
                    void requestCreditLoadApproval();
                });
            }
            const saleMetaRequestButton = saleMetaAuthModalEl?.querySelector('.js-pos-sale-meta-request');
            if (saleMetaRequestButton instanceof HTMLButtonElement) {
                saleMetaRequestButton.addEventListener('click', () => {
                    void requestSaleMetaAccessApproval();
                });
            }
            if (paymentCreditAuthUi.continue instanceof HTMLButtonElement) {
                paymentCreditAuthUi.continue.addEventListener('click', () => {
                    void continuePaymentCreditApproval();
                });
            }
            if (creditLoadAuthUi.continue instanceof HTMLButtonElement) {
                creditLoadAuthUi.continue.addEventListener('click', () => {
                    void continueCreditLoadApproval();
                });
            }
            if (saleMetaAuthUi.continue instanceof HTMLButtonElement) {
                saleMetaAuthUi.continue.addEventListener('click', () => {
                    void continueSaleMetaAccessApproval();
                });
            }
            bindApprovalScanner('sale_meta_access', 'sale-meta-admin');
            bindApprovalScanner('payment_mode_credit', 'payment-credit-admin');
            bindApprovalScanner('credit_account_load', 'credit-load-admin');
            if (paymentModalEl instanceof HTMLElement) {
                const paymentModalBody = resolvePaymentModalBody();
                if (paymentModalBody instanceof HTMLElement) {
                    paymentModalBody.addEventListener('scroll', () => {
                        rememberPaymentModalScrollPosition(paymentModalBody);
                    }, { passive: true });
                }
                paymentModalEl.addEventListener('touchstart', interceptPaymentModalAppKeyboardFocus, { capture: true, passive: false });
                paymentModalEl.addEventListener('pointerdown', interceptPaymentModalAppKeyboardFocus, true);
                paymentModalEl.addEventListener('shown.bs.modal', () => {
                    clearPaymentModalScrollSnapshotFreeze();
                    paymentModalVisualAnchor = null;
                    paymentModalViewportBaseline = Math.max(
                        Math.round(getViewportHeight()),
                        Math.round(Number(window.innerHeight || 0))
                    );
                    paymentModalScrollTop = 0;
                    paymentModalWindowScrollY = Math.max(0, Math.round(window.scrollY || window.pageYOffset || 0));
                    paymentModalScrollAnchors = collectScrollableAnchors(resolvePaymentModalBody());
                    updatePaymentContextUi();
                    syncPaymentEquivalentHint();
                    syncPaymentModalAppKeyboardFields();
                    syncPaymentModalNativeKeyboardState();
                    window.setTimeout(() => focusPaymentField(), 80);
                });
                paymentModalEl.addEventListener('hidden.bs.modal', () => {
                    const hadCreditAbonoContext = isCreditAbonoContext() && Number(state.activeCreditId || 0) > 0;
                    const creditBranchId = Number(state.activeCredit?.sucursal_id || ui.branch?.value || 0);
                    clearPaymentModalScrollSnapshotFreeze();
                    paymentModalVisualAnchor = null;
                    paymentModalViewportBaseline = 0;
                    paymentModalScrollTop = 0;
                    paymentModalWindowScrollY = 0;
                    paymentModalScrollAnchors = [];
                    if (!hasApprovedApprovalState('payment_mode_credit')) {
                        void resetApprovalState('payment_mode_credit', {
                            message: 'Sin autorizacion activa.',
                            clearPassword: false,
                            cancelPending: true,
                        });
                    }
                    syncPaymentModalAppKeyboardFields();
                    paymentModalEl.classList.remove('is-native-kb-open', 'is-app-kb-open');
                    if (hadCreditAbonoContext) {
                        clearCreditContext({
                            keepPaymentMode: false,
                            keepCustomer: false,
                            branchId: creditBranchId,
                            silentRelease: true,
                            resetTicket: true,
                        });
                        notify('info', 'Se libero la cuenta a credito y se limpio el POS.');
                    }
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
            if (paymentCreditAuthModalEl instanceof HTMLElement) {
                paymentCreditAuthModalEl.addEventListener('hidden.bs.modal', () => {
                    if (!isCreditSaleMode() && !hasApprovedApprovalState('payment_mode_credit')) {
                        void resetApprovalState('payment_mode_credit', {
                            message: 'Sin autorizacion activa.',
                            clearPassword: false,
                            cancelPending: true,
                        });
                    }
                });
                paymentCreditAuthModalEl.addEventListener('keydown', (event) => {
                    if (!isCtrlEnterShortcut(event) || isConfirmDialogOpen()) return;
                    event.preventDefault();
                    event.stopPropagation();
                    void continuePaymentCreditApproval();
                });
            }
            if (creditLoadAuthModalEl instanceof HTMLElement) {
                creditLoadAuthModalEl.addEventListener('hidden.bs.modal', () => {
                    const shouldReturnToDrafts = Boolean(state.pendingCreditLoad?.returnToDrafts)
                        && !state.loadingCreditId
                        && Number(state.activeCreditId || 0) <= 0;
                    if (!hasApprovedApprovalState('credit_account_load')) {
                        void resetApprovalState('credit_account_load', {
                            message: 'Sin autorizacion activa.',
                            clearPassword: false,
                            cancelPending: true,
                        });
                    }
                    state.pendingCreditLoad = {
                        creditId: 0,
                        branchId: 0,
                        returnToDrafts: false,
                    };
                    if (shouldReturnToDrafts && draftModal) {
                        state.draftModalTab = 'credits';
                        window.setTimeout(() => {
                            if (!(creditLoadAuthModalEl instanceof HTMLElement) || creditLoadAuthModalEl.classList.contains('show')) return;
                            draftModal.show();
                        }, 80);
                    }
                });
                creditLoadAuthModalEl.addEventListener('keydown', (event) => {
                    if (!isCtrlEnterShortcut(event) || isConfirmDialogOpen()) return;
                    event.preventDefault();
                    event.stopPropagation();
                    void continueCreditLoadApproval();
                });
            }
            if (saleMetaAuthModalEl instanceof HTMLElement) {
                saleMetaAuthModalEl.addEventListener('hidden.bs.modal', () => {
                    const modalStillOpen = saleMetaModalEl instanceof HTMLElement && saleMetaModalEl.classList.contains('show');
                    if (modalStillOpen || hasApprovedApprovalState('sale_meta_access')) {
                        return;
                    }
                    void resetApprovalState('sale_meta_access', {
                        message: 'Sin autorizacion activa.',
                        clearPassword: false,
                        cancelPending: true,
                    });
                });
                saleMetaAuthModalEl.addEventListener('keydown', (event) => {
                    if (!isCtrlEnterShortcut(event) || isConfirmDialogOpen()) return;
                    event.preventDefault();
                    event.stopPropagation();
                    void continueSaleMetaAccessApproval();
                });
            }
            if (saleMetaModalEl instanceof HTMLElement) {
                saleMetaModalEl.addEventListener('shown.bs.modal', () => {
                    window.setTimeout(() => focusInput(ui.docType), 80);
                });
                saleMetaModalEl.addEventListener('hidden.bs.modal', () => {
                    if (state.isPrivilegedPos) {
                        return;
                    }
                    void resetApprovalState('sale_meta_access', {
                        message: 'Sin autorizacion activa.',
                        clearPassword: true,
                        cancelPending: false,
                    });
                });
            }
            if (quickRatesModalEl instanceof HTMLElement) {
                quickRatesModalEl.addEventListener('shown.bs.modal', () => {
                    markRatesAlertsAsSeen();
                    refreshRateAlertsFromServer();
                });
            }
            if (creditPaymentsModalEl instanceof HTMLElement) {
                creditPaymentsModalEl.addEventListener('shown.bs.modal', () => {
                    renderCreditPaymentsModal();
                });
            }
            if (cashOpenModalEl instanceof HTMLElement) {
                cashOpenModalEl.addEventListener('shown.bs.modal', () => {
                    renderCashOpenRows();
                    const firstInput = cashOpenModalEl.querySelector('.js-pos-cash-open-row-amount');
                    window.setTimeout(() => focusInput(firstInput), 80);
                });
                cashOpenModalEl.addEventListener('hidden.bs.modal', () => {
                    void resetApprovalState('cash_open', {
                        message: 'Sin autorizacion activa.',
                        clearPassword: false,
                        cancelPending: true,
                    });
                });
                cashOpenModalEl.addEventListener('keydown', (event) => {
                    if (!isCtrlEnterShortcut(event) || isConfirmDialogOpen()) return;
                    event.preventDefault();
                    event.stopPropagation();
                    void openCash();
                });
            }
            if (cashOpenAuthModalEl instanceof HTMLElement) {
                cashOpenAuthModalEl.addEventListener('hidden.bs.modal', () => {
                    if (!hasApprovedApprovalState('cash_open')) {
                        void resetApprovalState('cash_open', {
                            message: 'Sin autorizacion activa.',
                            clearPassword: false,
                            cancelPending: true,
                        });
                    }
                });
                cashOpenAuthModalEl.addEventListener('keydown', (event) => {
                    if (!isCtrlEnterShortcut(event) || isConfirmDialogOpen()) return;
                    event.preventDefault();
                    event.stopPropagation();
                    void continueCashOpenApproval();
                });
            }
            if (cashCloseModalEl instanceof HTMLElement) {
                cashCloseModalEl.addEventListener('shown.bs.modal', () => {
                    activateCashCloseTab('close');
                    syncCashCloseTotals();
                    const firstInput = cashCloseModalEl.querySelector('.js-pos-cash-close-row-amount');
                    window.setTimeout(() => focusInput(firstInput), 80);
                });
                cashCloseModalEl.addEventListener('keydown', (event) => {
                    if (isConfirmDialogOpen()) return;
                    if (isCtrlEnterShortcut(event)) {
                        event.preventDefault();
                        event.stopPropagation();
                        submitCashClose();
                        return;
                    }
                    if (isCtrlAltShortcut(event, 'r')) {
                        event.preventDefault();
                        event.stopPropagation();
                        openCashCloseModal();
                        return;
                    }
                    if (isCtrlAltShortcut(event, '1')) {
                        event.preventDefault();
                        event.stopPropagation();
                        activateCashCloseTab('summary');
                        return;
                    }
                    if (isCtrlAltShortcut(event, '2')) {
                        event.preventDefault();
                        event.stopPropagation();
                        activateCashCloseTab('close');
                        return;
                    }
                    if (isCtrlAltShortcut(event, '3')) {
                        event.preventDefault();
                        event.stopPropagation();
                        activateCashCloseTab('sales');
                    }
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
                cashOpenForm.rows.addEventListener('input', (event) => {
                    const target = event.target instanceof HTMLInputElement ? event.target : null;
                    if (!isCashOpenAmountField(target)) return;
                    normalizeCashOpenAmountField(target);
                });
                cashOpenForm.rows.addEventListener('keydown', (event) => {
                    const target = event.target instanceof HTMLInputElement ? event.target : null;
                    if (!isCashOpenAmountField(target)) return;

                    if (event.key === 'Enter') {
                        event.preventDefault();
                        openCash();
                        return;
                    }
                    if (/^\d$/.test(event.key)) {
                        event.preventDefault();
                        pushCashOpenAmountDigit(target, event.key);
                        return;
                    }
                    if (event.key === 'Backspace') {
                        event.preventDefault();
                        popCashOpenAmountDigit(target);
                        return;
                    }
                    if (event.key === 'Delete') {
                        event.preventDefault();
                        writeCashOpenAmountCents(target, 0);
                        return;
                    }
                    if (event.key === ',' || event.key === '.') {
                        event.preventDefault();
                    }
                });
                cashOpenForm.rows.addEventListener('focusout', (event) => {
                    const target = event.target instanceof HTMLInputElement ? event.target : null;
                    if (!isCashOpenAmountField(target)) return;
                    normalizeCashOpenAmountField(target);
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
                    cleanupNonBlockingModalState();
                    renderCustomerListModal(String(customerListUi.search?.value || ''));
                    customerListUi.search?.focus();
                });
                customerListModalEl.addEventListener('hidden.bs.modal', () => {
                    cleanupNonBlockingModalState();
                });
            }
            if (draftModalEl instanceof HTMLElement) {
                draftModalEl.addEventListener('keydown', (event) => {
                    if (!isCtrlAltShortcut(event, 'r') || isConfirmDialogOpen()) return;
                    event.preventDefault();
                    event.stopPropagation();
                    refreshDraftModalRows(String(draftUi.search?.value || ''));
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
                exitAuthModalEl.addEventListener('keydown', (event) => {
                    if (!isCtrlEnterShortcut(event) || isConfirmDialogOpen()) return;
                    event.preventDefault();
                    event.stopPropagation();
                    exitAuthForm.submit?.click();
                });
            }
            if (draftDeleteModalEl instanceof HTMLElement) {
                draftDeleteModalEl.addEventListener('shown.bs.modal', () => {
                    const needsPassword = !state.isAdminPos;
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
                    void resetApprovalState('draft_delete', {
                        message: 'Sin autorizacion activa.',
                        clearPassword: false,
                        cancelPending: true,
                    });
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
                draftDeleteModalEl.addEventListener('keydown', (event) => {
                    if (!isCtrlEnterShortcut(event) || isConfirmDialogOpen()) return;
                    event.preventDefault();
                    event.stopPropagation();
                    draftDeleteForm.submit?.click();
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
                    void resetApprovalState('draft_transfer', {
                        message: 'Sin autorizacion activa.',
                        clearPassword: false,
                        cancelPending: true,
                    });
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
                draftTransferModalEl.addEventListener('keydown', (event) => {
                    if (!isCtrlEnterShortcut(event) || isConfirmDialogOpen()) return;
                    event.preventDefault();
                    event.stopPropagation();
                    draftTransferForm.submit?.click();
                });
            }

            if (ui.openScanner instanceof HTMLButtonElement) ui.openScanner.addEventListener('click', () => openScannerFor('product'));
            if (scanner.cartList instanceof HTMLElement) {
                scanner.cartList.addEventListener('click', (event) => {
                    const minusTarget = event.target instanceof Element ? event.target.closest('.js-pos-scanner-line-minus') : null;
                    if (minusTarget instanceof HTMLElement) {
                        const lineKey = String(minusTarget.dataset.lineKey || '').trim();
                        if (lineKey !== '') decrementCartLineFromScanner(lineKey);
                        return;
                    }
                    const plusTarget = event.target instanceof Element ? event.target.closest('.js-pos-scanner-line-plus') : null;
                    if (!(plusTarget instanceof HTMLElement)) return;
                    const lineKey = String(plusTarget.dataset.lineKey || '').trim();
                    if (lineKey === '') return;
                    incrementCartLineFromScanner(lineKey);
                });
            }
            if (scannerModalEl instanceof HTMLElement) {
                scannerModalEl.addEventListener('shown.bs.modal', async () => {
                    syncScannerModalStack();
                    initDetector();
                    scanner.lastCode = '';
                    scanner.lastReadAt = 0;
                    syncScannerTargetUi();
                    syncScannerModalViewport();
                    renderScannerCartSummary();
                    await fillCameraDevices();
                    await startScanner();
                });
                scannerModalEl.addEventListener('hidden.bs.modal', () => {
                    stopScanner();
                    scanner.lastCode = '';
                    scanner.lastReadAt = 0;
                    scanner.cameraDevices = [];
                    scanner.activeDeviceId = '';
                    syncScannerCameraSwitchState();
                    state.scannerTarget = 'product';
                    syncScannerTargetUi();
                    resetScannerModalStack();
                });
            }
            if (scanner.start instanceof HTMLButtonElement) scanner.start.addEventListener('click', startScanner);
            if (scanner.stop instanceof HTMLButtonElement) scanner.stop.addEventListener('click', stopScanner);
            if (scanner.cameraSwitch instanceof HTMLButtonElement) {
                scanner.cameraSwitch.addEventListener('click', () => {
                    void switchScannerCamera();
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
                    if (!state.isAdminPos) {
                        void runSecureExitFlow('');
                        return;
                    }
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
                    if (isReadOnlyWebOrderContext()) {
                        notifyReadOnlyWebOrder();
                        return;
                    }
                    if (shift) {
                        customerListModal?.show();
                    } else {
                        openCustomerCreateModal();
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
                    openScannerFor('product');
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
                    openDraftModal(state.draftModalTab);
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
                    openDraftModal(state.draftModalTab);
                    return;
                }
                if (ctrl && shift && !alt && key === 'k') {
                    event.preventDefault();
                    openDraftModal('credits');
                    return;
                }
                if (ctrl && shift && !alt && key === 'o') {
                    event.preventDefault();
                    ui.openQuickProduct?.click();
                    return;
                }
                if (ctrl && shift && !alt && key === 's') {
                    event.preventDefault();
                    ui.openQuickStock?.click();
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
                    openLinkScannerAccessFlow();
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
                if (ctrl && !shift && alt && key === 'd') {
                    event.preventDefault();
                    toggleDarkMode();
                    return;
                }
                if (ctrl && !shift && alt && key === 'k') {
                    event.preventDefault();
                    const currentMode = getEffectiveMobileKeyboardMode(state.mobileKeyboard?.mode);
                    setMobileKeyboardMode(currentMode === 'app' ? 'system' : 'app', true);
                    return;
                }
                if (ctrl && !shift && alt && key === 'c') {
                    event.preventDefault();
                    ui.customerClear?.click();
                    return;
                }
                if (ctrl && shift && !alt && key === 'a') {
                    event.preventDefault();
                    if (!isPaymentModalOpen()) {
                        openPaymentModal('amount');
                        window.setTimeout(() => fillSelectedPaymentPendingAmount(), 180);
                    } else {
                        fillSelectedPaymentPendingAmount();
                    }
                    return;
                }
                if (ctrl && !shift && alt && key === 'r') {
                    event.preventDefault();
                    if (isModalVisible(cashCloseModalEl)) {
                        openCashCloseModal();
                    } else if (isModalVisible(draftModalEl)) {
                        refreshDraftModalRows(String(draftUi.search?.value || ''));
                    }
                    return;
                }
                if (ctrl && !shift && alt && key === '1' && isModalVisible(cashCloseModalEl)) {
                    event.preventDefault();
                    activateCashCloseTab('summary');
                    return;
                }
                if (ctrl && !shift && alt && key === '2' && isModalVisible(cashCloseModalEl)) {
                    event.preventDefault();
                    activateCashCloseTab('close');
                    return;
                }
                if (ctrl && !shift && alt && key === '3' && isModalVisible(cashCloseModalEl)) {
                    event.preventDefault();
                    activateCashCloseTab('sales');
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
                stopAdminRequestNotificationsPolling();
                stopPosMonitorPreview();
                flushPosStateOnExit();
                resolvePendingRatesAutoGuard({ allowed: false });
            });
            window.addEventListener('pagehide', () => {
                clearAuthRecoveryTimer();
                stopRateAlertPolling();
                stopAdminRequestNotificationsPolling();
                stopPosMonitorPreview();
                flushPosStateOnExit();
                resolvePendingRatesAutoGuard({ allowed: false });
            });
            window.addEventListener('pageshow', () => {
                state.exitSyncSent = false;
                state.exitBypassNavigationGuard = false;
                syncAdminRequestBrowserPermission();
                syncAdminRequestsBrowserButton();
                startPosMonitorPreview();
                if (!state.authLost) {
                    startAdminRequestNotificationsPolling();
                }
            });
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') {
                    startPosMonitorPreview();
                    return;
                }
                stopPosMonitorPreview();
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
                almacenes: Array.isArray(payload?.almacenes) ? payload.almacenes : [],
                equipos_pos: Array.isArray(payload?.equipos_pos) ? payload.equipos_pos : [],
                unidades_producto: Array.isArray(payload?.unidades_producto) ? payload.unidades_producto : [],
                tasas: Array.isArray(payload?.tasas) ? payload.tasas : [],
                monedas: Array.isArray(payload?.monedas) ? payload.monedas : [],
                tasas_alertas: payload?.tasas_alertas && typeof payload.tasas_alertas === 'object'
                    ? payload.tasas_alertas
                    : { total: 0, vencidas: 0, as_of: null },
                default_sucursal_id: payload?.default_sucursal_id ?? null,
                default_almacen_id: payload?.default_almacen_id ?? null,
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
            renderQuickProductFormOptions();
            renderQuickStockFormOptions();
            syncQuickAdminRequirement();
            renderPaymentMethods();
            renderRatesLed();
            applyRateAlertsFromOptions();
            refreshRateAlertsFromServer();
            startRateAlertPolling();
            initAdminRequestNotifications();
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
            refreshShortcutMetadata();
            if (!state.options.reservas_enabled) {
                notify('warning', 'Las reservas en vivo estan deshabilitadas. Ejecuta migraciones para activar el descuento tentativo.');
            }
            if (!state.options.draft_locks_enabled) {
                notify('warning', 'El bloqueo de borradores por dispositivo esta deshabilitado. Ejecuta migraciones para activarlo.');
            }
            if (!state.options.equipo || Number(state.options.equipo.id || 0) <= 0) {
                notify('warning', 'No se pudo resolver el equipo POS de este dispositivo.');
            } else {
                startPosMonitorPreview();
            }
        };

        const init = async () => {
            initDetector();
            state.mobileKeyboard.frame = readVirtualKeyboardFrame();
            setDarkMode(readDarkModePreference(), { persist: false });
            setMobileHeaderPinned(readMobileHeaderPinPreference(), { persist: false });
            setMobileKeyboardMode(readMobileKeyboardMode(), false);
            window.BISQuickRatesAutoGuard = ({ pairKey = '' } = {}) => (
                requestQuickRatesAutoAuthorization(pairKey)
            );
            window.dispatchEvent(new CustomEvent('bis:quick-rates-auto-guard-ready'));
            bindEvents();
            resetCustomerFormDefaults();
            syncProductScannerTrigger();
            startShortcutTitleObserver();
            scheduleShortcutMetadataRefresh();
            syncVirtualKeyboardSpace();
            syncMobileHeaderUi();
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
};

initVentasPanelModule(document);
window.addEventListener('bis:app-content-mounted', (event) => {
    const scope = event?.detail?.root instanceof HTMLElement ? event.detail.root : document;
    initVentasPanelModule(scope);
});
