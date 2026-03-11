import { playScannerSound } from './scanner-sound';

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

    const branch = raw?.branch && typeof raw.branch === 'object' ? raw.branch : {};
    const branchSlug = trimText(root.dataset.branchSlug || branch?.tienda_online_slug || 'sucursal');
    const scopeStorageKey = `bis.tienda.scope.${branchSlug || 'global'}`;

    const ui = {
        search: root.querySelector('.js-store-search'),
        category: root.querySelector('.js-store-category'),
        products: root.querySelector('.js-store-products'),
        cartToggle: root.querySelector('.js-store-cart-toggle'),
        cartClose: root.querySelector('.js-store-cart-close'),
        cartPanel: root.querySelector('.js-store-cart'),
        cartCount: root.querySelector('.js-store-cart-count'),
        cartList: root.querySelector('.js-store-cart-list'),
        cartTotal: root.querySelector('.js-store-cart-total'),
        cartTotalUsd: root.querySelector('.js-store-cart-total-usd'),
        customerDocument: root.querySelector('.js-store-customer-document'),
        customerName: root.querySelector('.js-store-customer-name'),
        saveCart: root.querySelector('.js-store-save-cart'),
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
        scopeToken: null,
        cartState: null,
        messageCaja: trimText(raw?.config?.mensaje_caja || 'Pase por caja con su nombre o cedula para cancelar.'),
        scannedProductId: null,
        scannedFlashTimer: null,
        scannerRunning: false,
        scannerStream: null,
        scannerDetector: null,
        scannerDetectTimer: null,
        scannerDetectBusy: false,
        scannerLastCode: '',
        scannerLastAt: 0,
        scannerSelectionProductId: null,
        scannerSelectionCode: '',
        scannerSelectionQty: 1,
        scannerSelectionTimer: null,
        scannerSelectionSeconds: 0,
        scannerSelectionTicker: null,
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

    const renderProducts = () => {
        if (!(ui.products instanceof HTMLElement)) return;
        const needle = trimText(state.search).toLowerCase();
        const categoryId = Number(state.categoryId || 0);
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
            ui.products.innerHTML = '<div class="ventas-pos-empty">No hay productos para este filtro.</div>';
            return;
        }

        ui.products.innerHTML = rows.map((product) => {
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
                        <button type="button" class="btn page-btn-soft btn-icon-only js-store-minus" data-product-id="${id}" ${unit <= 0 ? 'disabled' : ''} aria-label="Quitar">
                            <i class="bi bi-dash-lg"></i>
                        </button>
                        <span class="tienda-public-product-qty">${e(formatQty(unit))}</span>
                        <button type="button" class="btn page-btn-primary btn-icon-only js-store-plus" data-product-id="${id}" aria-label="Agregar">
                            <i class="bi bi-plus-lg"></i>
                        </button>
                    </div>
                </article>
            `;
        }).join('');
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
        if (ui.cartList instanceof HTMLElement) {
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
                                <p class="mb-0">${e(String(row.descripcion || 'Producto'))}</p>
                                <small>Bs ${e(formatAmount(toNumber(row.precio_unitario, 0)))} x ${e(formatQty(qty))}</small>
                                <small>USD ${e(formatAmount(toNumber(row.precio_unitario_usd, 0)))} x ${e(formatQty(qty))}</small>
                            </div>
                            <div class="tienda-public-cart-actions">
                                <button type="button" class="btn page-btn-soft btn-icon-only js-store-cart-minus" data-product-id="${productId}" aria-label="Restar">
                                    <i class="bi bi-dash-lg"></i>
                                </button>
                                <button type="button" class="btn page-btn-primary btn-icon-only js-store-cart-plus" data-product-id="${productId}" aria-label="Sumar">
                                    <i class="bi bi-plus-lg"></i>
                                </button>
                                <button type="button" class="btn page-btn-soft btn-icon-only js-store-cart-remove" data-product-id="${productId}" aria-label="Eliminar">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                            <strong class="tienda-public-cart-amount">Bs ${e(formatAmount(amount))}</strong>
                            <strong class="tienda-public-cart-amount-usd">USD ${e(formatAmount(amountUsd))}</strong>
                        </article>
                    `;
                }).join('');
            }
        }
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
        if (state.syncing) {
            state.syncPending = true;
            return;
        }
        if (trimText(root.dataset.syncUrl) === '') return;
        state.syncing = true;
        state.syncPending = false;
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
                if (payload?.reset_required) {
                    clearScopeToken();
                    state.cart = new Map();
                    renderCart();
                }
                notify(response.status === 422 ? 'warning' : 'error', payload?.message || 'No se pudo sincronizar el carrito.');
                return;
            }

            const scopeToken = trimText(payload?.data?.scope_token || '');
            if (scopeToken !== '') {
                writeScopeToken(scopeToken);
            }
            const cart = payload?.data?.cart;
            if (cart && typeof cart === 'object' && Array.isArray(cart.items)) {
                state.cartState = String(cart.estado || '').trim().toLowerCase();
                state.cart = new Map();
                cart.items.forEach((item) => {
                    const productId = Number(item?.producto_id || item?.item_id || 0);
                    if (productId <= 0) return;
                    const unitVes = toNumber(item?.precio_unitario, 0);
                    state.cart.set(productId, {
                        producto_id: productId,
                        descripcion: String(item?.descripcion || 'Producto'),
                        precio_unitario: unitVes,
                        precio_unitario_usd: resolveUsdUnitFromProduct(productId, unitVes),
                        cantidad: toNumber(item?.cantidad, 0),
                    });
                });
                renderCart();
            }
        } catch {
            notify('error', 'Error de conexion sincronizando carrito.');
        } finally {
            state.syncing = false;
            if (state.syncPending) {
                window.setTimeout(() => {
                    syncCartNow();
                }, 140);
            }
        }
    };

    const queueSyncCart = (delay = 240) => {
        if (state.syncTimer) window.clearTimeout(state.syncTimer);
        state.syncTimer = window.setTimeout(() => {
            syncCartNow();
        }, Math.max(120, Number(delay) || 240));
    };

    const saveCart = async () => {
        if (state.saving) return;
        if (!state.cart.size) {
            notify('warning', 'Agrega productos antes de guardar el carrito.');
            return;
        }
        const documentRef = trimText(ui.customerDocument?.value || '');
        const customerName = trimText(ui.customerName?.value || '');
        if (documentRef === '' || customerName === '') {
            notify('warning', 'Debes indicar cedula y nombre para guardar el carrito.');
            return;
        }
        if (trimText(root.dataset.saveUrl) === '') return;

        state.saving = true;
        if (ui.saveCart instanceof HTMLButtonElement) {
            ui.saveCart.disabled = true;
        }
        try {
            if (state.syncTimer) {
                window.clearTimeout(state.syncTimer);
                state.syncTimer = null;
            }
            await syncCartNow();

            const response = await fetch(String(root.dataset.saveUrl), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    scope_token: state.scopeToken,
                    cliente_documento: documentRef,
                    cliente_nombre: customerName,
                }),
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok || payload?.ok === false) {
                if (payload?.reset_required) {
                    clearScopeToken();
                    state.cart = new Map();
                    renderCart();
                }
                notify(response.status === 422 ? 'warning' : 'error', payload?.message || 'No se pudo guardar el carrito.');
                return;
            }

            if (ui.message instanceof HTMLElement) {
                ui.message.textContent = trimText(payload?.message || state.messageCaja || 'Carrito guardado. Pase por caja con su nombre o cedula.');
            }
            notifyModal(
                'success',
                'Carrito guardado',
                trimText(payload?.message || state.messageCaja || 'Pasa por caja con tu nombre o cedula para cancelar.')
            );
        } catch {
            notify('error', 'Error de conexion guardando carrito.');
        } finally {
            state.saving = false;
            if (ui.saveCart instanceof HTMLButtonElement) {
                ui.saveCart.disabled = false;
            }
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
        rebuildProductCodeIndex();
        const message = trimText(data?.config?.mensaje_caja || '');
        if (message !== '') state.messageCaja = message;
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
            state.cart = new Map();
            cart.items.forEach((item) => {
                const productId = Number(item?.producto_id || item?.item_id || 0);
                if (productId <= 0) return;
                const unitVes = toNumber(item?.precio_unitario, 0);
                state.cart.set(productId, {
                    producto_id: productId,
                    descripcion: String(item?.descripcion || 'Producto'),
                    precio_unitario: unitVes,
                    precio_unitario_usd: resolveUsdUnitFromProduct(productId, unitVes),
                    cantidad: toNumber(item?.cantidad, 0),
                });
            });
            renderCart();
        }

        if (!(ui.message instanceof HTMLElement)) return;
        if (status === 'bloqueado_pos') {
            ui.message.textContent = 'Tu carrito fue abierto en caja. Indica tu nombre o cedula para cancelar.';
        } else if (status === 'consumido') {
            ui.message.textContent = 'Tu carrito ya fue cobrado en caja.';
            clearScopeToken();
            state.cart = new Map();
            renderCart();
        } else if (status === 'expirado' || status === 'cancelado') {
            ui.message.textContent = 'El carrito vencio o fue cancelado. Arma uno nuevo para continuar.';
            clearScopeToken();
            state.cart = new Map();
            renderCart();
        }
    };

    const fetchStatus = async () => {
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
    };

    if (ui.search instanceof HTMLInputElement) {
        ui.search.addEventListener('input', () => {
            state.search = ui.search.value;
            renderProducts();
        });
    }
    if (ui.category instanceof HTMLSelectElement) {
        ui.category.addEventListener('change', () => {
            state.categoryId = ui.category.value;
            renderProducts();
        });
    }
    if (ui.products instanceof HTMLElement) {
        ui.products.addEventListener('click', (event) => {
            const target = event.target instanceof Element ? event.target : null;
            if (!target) return;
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
    if (ui.cartClose instanceof HTMLButtonElement) {
        ui.cartClose.addEventListener('click', () => setCartPanel(false));
    }
    if (ui.saveCart instanceof HTMLButtonElement) {
        ui.saveCart.addEventListener('click', () => {
            void saveCart();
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
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && ui.scannerModal instanceof HTMLElement && !ui.scannerModal.hidden) {
            stopScanner();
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
        state.scopeToken = readScopeToken();
        resetScannerResult();
        setScannerStatus('Escanea un codigo para consultar precio.');
        renderCart();
        setCartPanel(false);
        try {
            await fetchCatalog();
            await fetchStatus();
            if (state.scopeToken && state.cart.size > 0) {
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
            }, 15000);
        }
    };

    init();
}
