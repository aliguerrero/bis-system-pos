<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Tienda online | {{ $branch['nombre'] ?? 'Sucursal' }}</title>
    @php($pwaServiceWorkerScope = rtrim(url('tienda'), '/') . '/')
    @include('partials.pwa-meta')
    @php
        $hasViteManifest = file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot'));
    @endphp
    @if ($hasViteManifest)
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        @php
            $cssFallbackFiles = glob(public_path('build/assets/app-*.css')) ?: [];
            usort($cssFallbackFiles, static fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));
            $cssFallback = $cssFallbackFiles[0] ?? null;

            $jsFallbackFiles = glob(public_path('build/assets/app-*.js')) ?: [];
            usort($jsFallbackFiles, static fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));
            $jsFallback = $jsFallbackFiles[0] ?? null;
        @endphp
        @if (!empty($cssFallback))
            <link rel="stylesheet" href="{{ asset('build/assets/' . basename((string) $cssFallback)) }}">
        @endif
        @if (!empty($jsFallback))
            <script type="module" src="{{ asset('build/assets/' . basename((string) $jsFallback)) }}"></script>
        @endif
    @endif
</head>
<body class="tienda-public-body is-dark">
@php
    $branchName = trim((string) ($branch['nombre'] ?? 'Sucursal'));
    $branchSlug = trim((string) ($branch['tienda_online_slug'] ?? ''));
    $message = trim((string) ($config['mensaje_caja'] ?? 'Pase por caja con su nombre o cedula para cancelar.'));
    $storeLogoPath = public_path('assets/images/tienda/carrito.png');
    $hasStoreLogo = file_exists($storeLogoPath);
    $storeLogoUrl = $hasStoreLogo ? asset('assets/images/tienda/carrito.png') : '';
@endphp
<section
    id="tienda-public-app"
    class="tienda-public-page"
    data-catalog-url="{{ $apiUrls['catalog'] ?? '' }}"
    data-sync-url="{{ $apiUrls['sync'] ?? '' }}"
    data-save-url="{{ $apiUrls['save'] ?? '' }}"
    data-status-url="{{ $apiUrls['status'] ?? '' }}"
    data-customer-lookup-url="{{ $apiUrls['customer_lookup'] ?? '' }}"
    data-quote-url="{{ $apiUrls['quote'] ?? '' }}"
    data-confirm-url="{{ $apiUrls['confirm'] ?? '' }}"
    data-order-lookup-url="{{ $apiUrls['order_lookup'] ?? '' }}"
    data-order-status-template="{{ $apiUrls['order_status_template'] ?? '' }}"
    data-branch-slug="{{ $branchSlug }}"
>
    <div class="tienda-public-topbar">
        <header class="tienda-public-header">
            <div class="tienda-public-header-brand">
                @if($hasStoreLogo)
                    <img
                        src="{{ $storeLogoUrl }}"
                        alt="Logo tienda"
                        class="tienda-public-store-logo"
                        loading="lazy"
                        width="56"
                        height="56"
                    >
                @else
                    <span class="tienda-public-store-logo-fallback"><i class="bi bi-cart3"></i></span>
                @endif
                <div>
                    <p class="tienda-public-kicker mb-1">{{ $branchName }}</p>
                    <h1 class="tienda-public-title mb-0">Tienda online</h1>
                </div>
            </div>
            <div class="tienda-public-header-actions">
                <button type="button" class="btn page-btn-soft btn-icon-only js-store-theme-toggle" aria-label="Cambiar tema" title="Cambiar tema">
                    <i class="bi bi-moon-stars"></i>
                </button>
                <button type="button" class="btn page-btn-soft btn-icon-only js-store-order-lookup-open" aria-label="Consultar pedido" title="Consultar pedido">
                    <i class="bi bi-receipt-cutoff"></i>
                </button>
                <button type="button" class="btn page-btn-primary tienda-public-cart-btn js-store-cart-toggle" aria-label="Ver carrito" title="Ver carrito">
                    <i class="bi bi-cart3"></i>
                    <span class="tienda-public-cart-count js-store-cart-count">0</span>
                </button>
            </div>
        </header>

        <div class="tienda-public-toolbar">
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="search" class="form-control js-store-search" placeholder="Buscar producto o codigo...">
                <button type="button" class="btn page-btn-soft js-store-scanner-open" title="Escanear codigo" aria-label="Escanear codigo">
                    <i class="bi bi-upc-scan"></i>
                </button>
            </div>
            <select class="form-select js-store-category">
                <option value="">Todas las categorias</option>
            </select>
        </div>
    </div>

    <main class="tienda-public-products js-store-products">
        <div class="ventas-pos-empty">Cargando catalogo...</div>
    </main>

    <section class="tienda-public-promo-modal js-store-promo-modal" hidden>
        <div class="tienda-public-promo-dialog js-store-promo-dialog" role="dialog" aria-modal="true" aria-labelledby="store_promo_title">
            <div class="tienda-public-promo-head">
                <div>
                    <p class="tienda-public-kicker mb-1">Publicidad</p>
                    <h2 id="store_promo_title" class="mb-0">Galeria promocional</h2>
                </div>
                <button type="button" class="btn page-btn-soft btn-icon-only js-store-promo-close" aria-label="Cerrar galeria">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <div class="tienda-public-promo-modal-stage js-store-promo-stage"></div>
            <div class="tienda-public-promo-modal-footer">
                <button type="button" class="btn btn-icon-only tienda-public-promo-nav js-store-promo-modal-prev" aria-label="Imagen anterior" title="Imagen anterior">
                    <i class="bi bi-chevron-left"></i>
                </button>
                <div class="tienda-public-promo-modal-dots js-store-promo-dots" aria-label="Imagenes promocionales"></div>
                <span class="tienda-public-promo-modal-counter js-store-promo-counter">1/3</span>
                <button type="button" class="btn btn-icon-only tienda-public-promo-nav js-store-promo-modal-next" aria-label="Imagen siguiente" title="Imagen siguiente">
                    <i class="bi bi-chevron-right"></i>
                </button>
            </div>
        </div>
    </section>

    <section class="tienda-public-scanner-modal js-store-scanner-modal" hidden>
        <div class="tienda-public-scanner-wrap js-store-scanner-wrap">
            <video class="js-store-scanner-video" autoplay muted playsinline></video>
            <div class="tienda-public-scanner-overlay">
                <div class="tienda-public-scanner-head">
                    <button type="button" class="btn page-btn-soft btn-icon-only js-store-scanner-close" title="Cerrar scanner" aria-label="Cerrar scanner" hidden>
                        <i class="bi bi-x-lg"></i>
                    </button>
                    <button type="button" class="btn page-btn-primary btn-icon-only tienda-public-scanner-cart-btn js-store-scanner-cart" title="Ver carrito" aria-label="Ver carrito">
                        <i class="bi bi-cart3"></i>
                        <span class="tienda-public-cart-count js-store-scanner-cart-count">0</span>
                    </button>
                </div>
                <p class="tienda-public-scanner-status js-store-scanner-status mb-0">
                    Escanea un codigo para consultar precio.
                </p>
            </div>
            <div class="tienda-public-scan-result js-store-scan-result">
                <p class="tienda-public-scan-name js-store-scan-name mb-1">Aun no se ha escaneado un producto.</p>
                <div class="tienda-public-scan-prices">
                    <span>Bs <strong class="js-store-scan-ves">0,00</strong></span>
                    <span>USD <strong class="js-store-scan-usd">0,00</strong></span>
                </div>
                <div class="tienda-public-scan-actions">
                    <label class="tienda-public-scan-qty-wrap" for="store_scan_qty">
                        <span>Cantidad</span>
                        <input
                            id="store_scan_qty"
                            type="number"
                            min="0.001"
                            step="0.001"
                            value="1"
                            class="form-control form-control-sm js-store-scan-qty"
                            data-no-auto-clear
                        >
                    </label>
                    <button type="button" class="btn page-btn-primary btn-sm js-store-scan-add">
                        <i class="bi bi-plus-circle me-1"></i>
                        Agregar
                    </button>
                </div>
                <div class="tienda-public-scan-totals">
                    <span>Total Bs <strong class="js-store-scan-total-ves">0,00</strong></span>
                    <span>Total USD <strong class="js-store-scan-total-usd">0,00</strong></span>
                </div>
                <small class="tienda-public-scan-timer js-store-scan-timer">Se limpia en 10s</small>
                <small class="tienda-public-scan-code js-store-scan-code">Codigo: -</small>
            </div>
        </div>
    </section>

    <aside class="tienda-public-cart js-store-cart" hidden>
        <div class="tienda-public-cart-head">
            <div>
                <h2 class="mb-0">Tu carrito</h2>
                <small class="tienda-public-cart-head-subtitle">Revisa items, arma el checkout y confirma tu pedido.</small>
            </div>
            <button type="button" class="btn page-btn-soft btn-icon-only js-store-cart-close" aria-label="Cerrar carrito">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="tienda-public-cart-list js-store-cart-list">
            <div class="ventas-pos-empty">Aun no agregaste productos.</div>
        </div>

        <div class="tienda-public-cart-total">
            <div class="tienda-public-cart-total-row">
                <span>Total Bs</span>
                <strong>Bs <span class="js-store-cart-total">0,00</span></strong>
            </div>
            <div class="tienda-public-cart-total-row">
                <span>Total USD</span>
                <strong>USD <span class="js-store-cart-total-usd">0,00</span></strong>
            </div>
        </div>

        <div class="tienda-public-checkout-launch">
            <button type="button" class="btn page-btn-primary w-100 js-store-save-cart">
                <i class="bi bi-check2-circle me-1"></i>
                Guardar carrito
            </button>
            <p class="tienda-public-message js-store-message mb-0 mt-2"></p>
        </div>
    </aside>

    <section class="tienda-public-checkout-modal js-store-checkout-modal" hidden>
        <div class="tienda-public-checkout-dialog js-store-checkout-dialog" role="dialog" aria-modal="true" aria-labelledby="store_checkout_title">
            <div class="tienda-public-checkout-head">
                <div>
                    <p class="tienda-public-kicker mb-1">Pedido online</p>
                    <h2 id="store_checkout_title" class="mb-1">Completar pedido</h2>
                    <p class="tienda-public-checkout-subtitle js-store-checkout-subtitle mb-0">
                        Completa tus datos, define la entrega y confirma tu pedido sin salir de la tienda.
                    </p>
                </div>
                <button type="button" class="btn page-btn-soft btn-icon-only js-store-checkout-close" aria-label="Cerrar pedido">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div class="tienda-public-checkout-busy js-store-checkout-busy" hidden aria-live="polite" aria-busy="true">
                <div class="tienda-public-checkout-busy-card">
                    <span class="spinner-border" aria-hidden="true"></span>
                    <strong class="js-store-checkout-busy-label">Procesando...</strong>
                </div>
            </div>

            <div class="tienda-public-checkout-summary">
                <span class="tienda-public-checkout-chip">
                    <small>Items</small>
                    <strong class="js-store-checkout-items-count">0</strong>
                </span>
                <span class="tienda-public-checkout-chip">
                    <small>Delivery</small>
                    <strong class="js-store-checkout-delivery-summary">Sin delivery</strong>
                </span>
                <span class="tienda-public-checkout-chip">
                    <small>Total Bs</small>
                    <strong>Bs <span class="js-store-checkout-total-ves">0,00</span></strong>
                </span>
                <span class="tienda-public-checkout-chip">
                    <small>Total USD</small>
                    <strong>USD <span class="js-store-checkout-total-usd">0,00</span></strong>
                </span>
            </div>

            <section class="tienda-public-checkout-shell js-store-checkout-shell" hidden>
                <div class="tienda-public-step-panel js-store-step-panel" data-step="cliente">
                    <label class="form-label" for="store_customer_document">Documento</label>
                    <div class="row g-2">
                        <div class="col-12 col-sm-4">
                            <select id="store_customer_document_type" class="form-select js-store-customer-document-type">
                                <option value="cedula_v" selected>Cedula V</option>
                                <option value="cedula_e">Cedula E</option>
                                <option value="rif_j">RIF J</option>
                                <option value="rif_g">RIF G</option>
                                <option value="rif_v">RIF V</option>
                                <option value="rif_e">RIF E</option>
                                <option value="rif_p">RIF P</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-8">
                            <div class="tienda-public-inline-input">
                                <input id="store_customer_document" type="text" maxlength="9" inputmode="numeric" pattern="[0-9]*" class="form-control js-store-customer-document" placeholder="00000000">
                                <button type="button" class="btn page-btn-soft btn-icon-only tienda-public-inline-input-btn js-store-customer-lookup" aria-label="Buscar cliente" title="Buscar cliente">
                                    <i class="bi bi-search"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <p class="tienda-public-customer-status js-store-customer-status mb-0">
                        Ingresa el documento y usa la lupa para buscar si el cliente ya existe.
                    </p>
                    <label class="form-label mt-2" for="store_customer_name">Nombre</label>
                    <input id="store_customer_name" type="text" maxlength="180" class="form-control js-store-customer-name" placeholder="Nombre completo" disabled>
                    <label class="form-label mt-2" for="store_customer_phone">Telefono</label>
                    <div class="input-group">
                        <input id="store_customer_phone_country" type="text" class="form-control js-store-customer-phone-country" list="store_customer_country_codes" maxlength="5" inputmode="tel" autocomplete="off" value="+58" placeholder="+58" disabled>
                        <input id="store_customer_phone" type="text" maxlength="15" inputmode="numeric" pattern="[0-9]*" class="form-control js-store-customer-phone" placeholder="4120000000" disabled>
                    </div>
                    <datalist id="store_customer_country_codes">
                        <option value="+58" label="Venezuela (+58)"></option>
                        <option value="+1" label="Estados Unidos (+1)"></option>
                        <option value="+57" label="Colombia (+57)"></option>
                        <option value="+51" label="Peru (+51)"></option>
                        <option value="+56" label="Chile (+56)"></option>
                        <option value="+54" label="Argentina (+54)"></option>
                        <option value="+52" label="Mexico (+52)"></option>
                        <option value="+34" label="Espana (+34)"></option>
                        <option value="+593" label="Ecuador (+593)"></option>
                        <option value="+595" label="Paraguay (+595)"></option>
                        <option value="+598" label="Uruguay (+598)"></option>
                        <option value="+591" label="Bolivia (+591)"></option>
                        <option value="+507" label="Panama (+507)"></option>
                        <option value="+506" label="Costa Rica (+506)"></option>
                        <option value="+503" label="El Salvador (+503)"></option>
                        <option value="+502" label="Guatemala (+502)"></option>
                        <option value="+504" label="Honduras (+504)"></option>
                        <option value="+505" label="Nicaragua (+505)"></option>
                        <option value="+53" label="Cuba (+53)"></option>
                        <option value="+55" label="Brasil (+55)"></option>
                    </datalist>
                    <label class="form-label mt-2" for="store_customer_address">Direccion</label>
                    <textarea id="store_customer_address" rows="2" maxlength="255" class="form-control js-store-customer-address" placeholder="Direccion de referencia o fiscal" disabled></textarea>
                    <div class="tienda-public-step-actions">
                        <button type="button" class="btn page-btn-soft js-store-checkout-cancel">
                            <i class="bi bi-arrow-left"></i>
                            <span class="tienda-public-step-btn-label">Volver al carrito</span>
                        </button>
                        <button type="button" class="btn page-btn-primary js-store-step-next" data-next-step="entrega">
                            <i class="bi bi-arrow-right"></i>
                            <span class="tienda-public-step-btn-label">Continuar</span>
                        </button>
                    </div>
                </div>

                <div class="tienda-public-step-panel js-store-step-panel" data-step="entrega" hidden>
                    <div class="tienda-public-segmented">
                        <label><input type="radio" name="store_delivery_type" class="js-store-delivery-type" value="retiro" checked> Retiro</label>
                        <label><input type="radio" name="store_delivery_type" class="js-store-delivery-type" value="delivery"> Delivery</label>
                    </div>
                    <div class="tienda-public-delivery-panel js-store-delivery-panel" hidden>
                        <div class="tienda-public-delivery-map-shell">
                            <div class="tienda-public-delivery-map js-store-delivery-map" aria-label="Mapa de delivery"></div>
                            <button type="button" class="tienda-public-map-locate js-store-use-current-location" aria-label="Usar ubicacion actual" title="Usar ubicacion actual">
                                <i class="bi bi-crosshair2" aria-hidden="true"></i>
                            </button>
                        </div>
                        <p class="tienda-public-delivery-map-status js-store-delivery-map-status mb-0">
                            Usa tu GPS o toca el mapa para marcar el punto de entrega.
                        </p>
                        <div class="tienda-public-delivery-loading js-store-delivery-loading" hidden aria-live="polite">
                            <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                            <span class="js-store-delivery-loading-label">Calculando costo del delivery...</span>
                        </div>
                        <label class="form-label mt-2" for="store_delivery_reference">Punto de referencia</label>
                        <textarea id="store_delivery_reference" rows="2" maxlength="255" class="form-control js-store-delivery-reference" placeholder="Casa, edificio, local, referencia adicional" required></textarea>
                        <div class="tienda-public-delivery-meta">
                            <span><i class="bi bi-signpost-split tienda-public-meta-icon" aria-hidden="true"></i>Recorrido aprox.: <strong class="js-store-delivery-km">0,000 km</strong></span>
                            <span><i class="bi bi-clock-history tienda-public-meta-icon" aria-hidden="true"></i>Tiempo estimado: <strong class="js-store-delivery-eta">-</strong></span>
                            <span><i class="bi bi-cash-coin tienda-public-meta-icon" aria-hidden="true"></i>Costo: <strong class="js-store-delivery-cost">USD 0,00 | Bs 0,00</strong></span>
                        </div>
                    </div>
                    <div class="tienda-public-step-actions">
                        <button type="button" class="btn page-btn-soft js-store-step-prev" data-prev-step="cliente">
                            <i class="bi bi-arrow-left"></i>
                            <span class="tienda-public-step-btn-label">Atras</span>
                        </button>
                        <button type="button" class="btn page-btn-primary js-store-step-next" data-next-step="pago">
                            <i class="bi bi-arrow-right"></i>
                            <span class="tienda-public-step-btn-label">Continuar</span>
                        </button>
                    </div>
                </div>

                <div class="tienda-public-step-panel js-store-step-panel" data-step="pago" hidden>
                    <div class="tienda-public-payment-choice">
                        <p class="tienda-public-payment-lead mb-0">
                            Elige si vas a cancelar despues o si deseas pagar ahora y reportar la referencia.
                        </p>
                        <div class="tienda-public-segmented tienda-public-segmented-detail js-store-payment-choice-group">
                            <label>
                                <input type="radio" name="store_payment_choice" class="js-store-payment-choice" value="later" checked>
                                <span class="tienda-public-segmented-copy">
                                    <strong>Pagar despues</strong>
                                    <small>En tienda o al recibir el delivery.</small>
                                </span>
                            </label>
                            <label>
                                <input type="radio" name="store_payment_choice" class="js-store-payment-choice" value="now">
                                <span class="tienda-public-segmented-copy">
                                    <strong>Pagar ahora</strong>
                                    <small>Voy a pagar y reportar la referencia del pago.</small>
                                </span>
                            </label>
                        </div>
                    </div>
                    <div class="js-store-payment-report-panel" hidden>
                        <label class="form-label" for="store_payment_account">Cuenta de cobro</label>
                        <select id="store_payment_account" class="form-select js-store-payment-account"></select>
                        <div class="tienda-public-payment-account-card js-store-payment-account-card" hidden>
                            <div class="tienda-public-payment-account-head">
                                <div class="tienda-public-payment-account-title">
                                    <strong class="js-store-payment-account-label">Cuenta seleccionada</strong>
                                </div>
                                <button type="button" class="btn btn-icon-only tienda-public-payment-copy js-store-payment-account-copy" aria-label="Copiar datos de pago" title="Copiar datos de pago">
                                    <i class="bi bi-copy" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="tienda-public-payment-account-grid">
                                <span class="js-store-payment-account-method">-</span>
                                <span class="js-store-payment-account-bank">-</span>
                                <span class="js-store-payment-account-holder">-</span>
                                <span class="js-store-payment-account-number">-</span>
                                <span class="js-store-payment-account-identifier">-</span>
                                <span class="js-store-payment-account-target">-</span>
                                <span class="js-store-payment-account-email">-</span>
                            </div>
                            <p class="tienda-public-payment-account-note js-store-payment-account-note mb-0"></p>
                        </div>
                        <div class="tienda-public-payment-reference js-store-payment-reference-group" hidden>
                            <label class="form-label mt-2" for="store_payment_reference">Referencia completa del pago</label>
                            <div class="tienda-public-payment-reference-field">
                                <input id="store_payment_reference" type="text" maxlength="40" inputmode="numeric" pattern="[0-9]*" autocomplete="off" class="form-control js-store-payment-reference" placeholder="123456789012">
                                <button type="button" class="tienda-public-payment-reference-paste js-store-payment-reference-paste" aria-label="Pegar referencia" title="Pegar referencia">
                                    <i class="bi bi-clipboard" aria-hidden="true"></i>
                                </button>
                            </div>
                            <small class="tienda-public-payment-reference-help">Pega la referencia completa usando solo numeros.</small>
                        </div>
                    </div>
                    <div class="tienda-public-step-actions">
                        <button type="button" class="btn page-btn-soft js-store-step-prev" data-prev-step="entrega">
                            <i class="bi bi-arrow-left"></i>
                            <span class="tienda-public-step-btn-label">Atras</span>
                        </button>
                        <button type="button" class="btn page-btn-primary js-store-quote-order">
                            <i class="bi bi-receipt"></i>
                            <span class="tienda-public-step-btn-label">Revisar total</span>
                        </button>
                    </div>
                </div>

                <div class="tienda-public-step-panel js-store-step-panel" data-step="confirmacion" hidden>
                    <div class="tienda-public-quote-card js-store-quote-card">
                        <div class="tienda-public-cart-total-row"><span>Subtotal Bs</span><strong>Bs <span class="js-store-quote-subtotal-ves">0,00</span></strong></div>
                        <div class="tienda-public-cart-total-row"><span>Subtotal USD</span><strong>USD <span class="js-store-quote-subtotal-usd">0,00</span></strong></div>
                        <div class="tienda-public-cart-total-row"><span>Delivery Bs</span><strong>Bs <span class="js-store-quote-delivery-ves">0,00</span></strong></div>
                        <div class="tienda-public-cart-total-row"><span>Delivery USD</span><strong>USD <span class="js-store-quote-delivery-usd">0,00</span></strong></div>
                        <div class="tienda-public-cart-total-row is-strong"><span>Total Bs</span><strong>Bs <span class="js-store-quote-total-ves">0,00</span></strong></div>
                        <div class="tienda-public-cart-total-row is-strong"><span>Total USD</span><strong>USD <span class="js-store-quote-total-usd">0,00</span></strong></div>
                        <div class="tienda-public-delivery-meta">
                            <span><i class="bi bi-truck tienda-public-meta-icon" aria-hidden="true"></i>Entrega: <strong class="js-store-quote-delivery-type">Retiro en tienda</strong></span>
                            <span><i class="bi bi-clock-history tienda-public-meta-icon" aria-hidden="true"></i>Tiempo estimado: <strong class="js-store-quote-eta">-</strong></span>
                        </div>
                    </div>
                    <div class="tienda-public-step-actions">
                        <button type="button" class="btn page-btn-soft js-store-step-prev" data-prev-step="pago">
                            <i class="bi bi-pencil-square"></i>
                            <span class="tienda-public-step-btn-label">Editar</span>
                        </button>
                        <button type="button" class="btn page-btn-primary js-store-confirm-order">
                            <i class="bi bi-check2-circle"></i>
                            <span class="tienda-public-step-btn-label">Confirmar pedido</span>
                        </button>
                    </div>
                </div>
            </section>

            <section class="tienda-public-order-shell js-store-order-shell" hidden>
                <div class="tienda-public-order-card">
                    <div class="tienda-public-order-alert">
                        <span class="tienda-public-order-success-icon" aria-hidden="true">
                            <i class="bi bi-check2-circle"></i>
                        </span>
                        <span class="tienda-public-order-status js-store-order-status">Pedido registrado</span>
                        <h3 class="mb-1 js-store-order-title">Pedido registrado exitosamente</h3>
                        <p class="mb-0 js-store-order-subtitle">Puedes avisar a la tienda por WhatsApp o finalizar para dejar todo limpio y registrar otro pedido.</p>
                    </div>
                    <div class="tienda-public-step-actions">
                        <a href="#" class="btn page-btn-primary js-store-order-whatsapp" target="_blank" rel="noopener">
                            <i class="bi bi-whatsapp"></i>
                            <span class="tienda-public-step-btn-label">Avisar por WhatsApp</span>
                        </a>
                        <button type="button" class="btn page-btn-soft js-store-order-finish">
                            <i class="bi bi-check2"></i>
                            <span class="tienda-public-step-btn-label">Finalizar</span>
                        </button>
                    </div>
                </div>
            </section>
        </div>
    </section>

    <section class="tienda-public-order-lookup-modal js-store-order-lookup-modal" hidden>
        <div class="tienda-public-order-lookup-dialog" role="dialog" aria-modal="true" aria-labelledby="store_order_lookup_title">
            <div class="tienda-public-order-lookup-head">
                <div>
                    <p class="tienda-public-kicker mb-1">Seguimiento</p>
                    <h2 id="store_order_lookup_title" class="mb-1">Consultar pedido</h2>
                    <p class="tienda-public-checkout-subtitle mb-0">
                        Busca pedidos activos por cédula y revisa su estado sin mezclar el carrito actual.
                    </p>
                </div>
                <button type="button" class="btn page-btn-soft btn-icon-only js-store-order-lookup-close" aria-label="Cerrar consulta">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div class="tienda-public-order-lookup-toolbar">
                <label class="tienda-public-order-lookup-field" for="store_lookup_document">
                    <span>Cédula del cliente</span>
                    <input id="store_lookup_document" type="text" maxlength="40" class="form-control js-store-order-lookup-document" placeholder="Ej: V-12345678">
                </label>
                <button type="button" class="btn page-btn-primary js-store-order-lookup-search">
                    <i class="bi bi-search me-1" aria-hidden="true"></i>Consultar
                </button>
            </div>

            <p class="tienda-public-order-lookup-status js-store-order-lookup-status mb-0">
                Ingresa la cédula del cliente para consultar pedidos activos.
            </p>

            <div class="tienda-public-order-lookup-results js-store-order-lookup-results">
                <div class="ventas-pos-empty">Todavía no has consultado ningún pedido.</div>
            </div>
        </div>
    </section>

    <section class="tienda-public-policy-modal js-store-policy-modal" hidden>
        <div class="tienda-public-policy-dialog" role="dialog" aria-modal="true" aria-labelledby="store_policy_title">
            <div class="tienda-public-order-lookup-head">
                <div>
                    <p class="tienda-public-kicker mb-1">Aviso previo</p>
                    <h2 id="store_policy_title" class="mb-1">Terminos, privacidad y seguridad</h2>
                    <p class="tienda-public-checkout-subtitle mb-0">
                        Antes de usar la tienda, revisa las condiciones de uso y el tratamiento de los datos del pedido.
                    </p>
                </div>
            </div>

            <div class="tienda-public-policy-copy">
                <article class="tienda-public-policy-card">
                    <h3>Uso de la tienda</h3>
                    <p>
                        Al registrar un pedido aceptas que los datos suministrados deben ser reales, completos y verificables.
                        Pedidos falsos, datos alterados, intentos de fraude o abuso operativo pueden ocasionar anulacion del pedido,
                        suspension del servicio y bloqueo del cliente para futuros pedidos con esos datos personales.
                    </p>
                </article>
                <article class="tienda-public-policy-card">
                    <h3>Datos que tratamos</h3>
                    <p>
                        Podemos tratar cedula, nombre, telefono, direccion, referencia de entrega, ubicacion GPS, detalle del pedido,
                        referencia de pago y cualquier dato necesario para preparar, despachar, facturar, validar y dar seguimiento al pedido.
                    </p>
                </article>
                <article class="tienda-public-policy-card">
                    <h3>Finalidad y seguridad</h3>
                    <p>
                        Los datos se usan para gestionar pedidos, coordinar delivery, prevenir fraude, atender reclamos y cumplir obligaciones
                        operativas y legales. Aplicamos controles razonables de acceso, trazabilidad, resguardo y minimizacion del dato.
                    </p>
                </article>
                <article class="tienda-public-policy-card">
                    <h3>Marco legal referencial en Venezuela</h3>
                    <p>
                        Este aviso se apoya de forma referencial en la Constitucion de la Republica Bolivariana de Venezuela
                        (articulos 28 y 60), la Ley Especial contra los Delitos Informaticos, la Ley sobre Mensajes de Datos y
                        Firmas Electronicas y la normativa venezolana de proteccion al consumidor aplicable.
                    </p>
                </article>
                <article class="tienda-public-policy-card">
                    <h3>Derechos del cliente</h3>
                    <p>
                        Puedes solicitar revision, actualizacion o correccion de los datos suministrados a traves del canal de atencion
                        de la tienda. Solo se conservaran por el tiempo razonablemente necesario para el pedido, soporte, control interno
                        y obligaciones legales o de auditoria aplicables.
                    </p>
                </article>
            </div>

            <div class="tienda-public-policy-checks">
                <label class="tienda-public-policy-check">
                    <input type="checkbox" class="js-store-policy-terms-check">
                    <span>Acepto los terminos y condiciones de uso de esta tienda.</span>
                </label>
                <label class="tienda-public-policy-check">
                    <input type="checkbox" class="js-store-policy-privacy-check">
                    <span>Acepto la politica de privacidad y el tratamiento de mis datos para procesar el pedido.</span>
                </label>
            </div>

            <div class="tienda-public-step-actions tienda-public-policy-actions">
                <button type="button" class="btn page-btn-soft js-store-policy-decline">
                    <i class="bi bi-arrow-left"></i>
                    <span class="tienda-public-step-btn-label">No acepto</span>
                </button>
                <button type="button" class="btn page-btn-primary js-store-policy-accept" disabled>
                    <i class="bi bi-shield-check"></i>
                    <span class="tienda-public-step-btn-label">Aceptar y continuar</span>
                </button>
            </div>
        </div>
    </section>

    <a href="#" class="tienda-public-floating-whatsapp js-store-floating-whatsapp" hidden target="_blank" rel="noopener" aria-label="Escribir por WhatsApp" title="Escribir por WhatsApp">
        <i class="bi bi-whatsapp"></i>
    </a>
</section>

<script type="application/json" id="tienda-public-bootstrap">
{!! json_encode([
    'branch' => $branch,
    'config' => [
        'mensaje_caja' => $message,
    ],
    'checkout' => $checkout ?? [],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
</script>
</body>
</html>
