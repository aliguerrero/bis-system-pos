@extends('layouts.app')

@section('content')
@php
    $canUsePos = isset($canUsePos) ? (bool) $canUsePos : false;
    $roleText = isset($posRoleNames) && is_array($posRoleNames) && $posRoleNames !== []
        ? implode(', ', $posRoleNames)
        : 'sin rol';
    $isAdminPos = collect(is_array($posRoleNames ?? null) ? $posRoleNames : [])
        ->map(static fn ($role): string => \Illuminate\Support\Str::lower(trim((string) $role)))
        ->contains(static fn (string $role): bool => in_array($role, ['admin', 'administrador', 'superadmin'], true));
    $cashEnabled = isset($cashState['habilitada']) ? (bool) $cashState['habilitada'] : true;
    $cashOpen = isset($cashState['abierta']) ? (bool) $cashState['abierta'] : false;
@endphp

<section
    id="ventas-pos-app"
    class="ventas-pos-page"
    data-can-use-pos="{{ $canUsePos ? '1' : '0' }}"
    data-equipo-token="{{ request()->cookie('pos_equipo_token') ?? request()->session()->get('pos_equipo_token') }}"
    data-options-url="{{ route('ventas.panel.options') }}"
    data-list-url="{{ route('ventas.panel.list') }}"
    data-show-url-template="{{ route('ventas.panel.show', ['venta' => '__id__']) }}"
    data-store-url="{{ route('ventas.panel.store') }}"
    data-update-url-template="{{ route('ventas.panel.update', ['venta' => '__id__']) }}"
    data-unlock-url-template="{{ route('ventas.panel.unlock', ['venta' => '__id__']) }}"
    data-delete-draft-url-template="{{ route('ventas.panel.secure-delete', ['venta' => '__id__']) }}"
    data-transfer-draft-url-template="{{ route('ventas.panel.transfer', ['venta' => '__id__']) }}"
    data-web-carts-delete-url-template="{{ route('ventas.carritos-web.secure-delete', ['carrito' => '__id__']) }}"
    data-web-carts-list-url="{{ route('ventas.carritos-web.list') }}"
    data-web-carts-open-url-template="{{ route('ventas.carritos-web.open', ['carrito' => '__id__']) }}"
    data-web-carts-sync-url-template="{{ route('ventas.carritos-web.sync', ['carrito' => '__id__']) }}"
    data-web-carts-release-url-template="{{ route('ventas.carritos-web.release', ['carrito' => '__id__']) }}"
    data-credit-list-url="{{ route('ventas.creditos.list') }}"
    data-credit-show-url-template="{{ route('ventas.creditos.show', ['credito' => '__id__']) }}"
    data-credit-open-url-template="{{ route('ventas.creditos.open', ['credito' => '__id__']) }}"
    data-credit-release-url-template="{{ route('ventas.creditos.release', ['credito' => '__id__']) }}"
    data-credit-pay-url-template="{{ route('ventas.creditos.pay', ['credito' => '__id__']) }}"
    data-reservas-sync-url="{{ route('ventas.panel.reservas.sync') }}"
    data-stock-live-url="{{ route('ventas.panel.stock.live') }}"
    data-finalize-url="{{ route('ventas.panel.finalize') }}"
    data-print-url-template="{{ route('ventas.panel.print', ['venta' => '__id__']) }}"
    data-customer-store-url="{{ route('ventas.panel.customers.store') }}"
    data-cash-status-url="{{ route('ventas.panel.cash.status') }}"
    data-cash-open-url="{{ route('ventas.panel.cash.open') }}"
    data-cash-close-url="{{ route('ventas.panel.cash.close') }}"
    data-remote-index-url="{{ route('inventario.lector-remoto.index') }}"
    data-remote-equipos-url="{{ route('inventario.lector-remoto.equipos') }}"
    data-remote-status-url="{{ route('inventario.lector-remoto.sesiones.status') }}"
    data-remote-create-session-url="{{ route('inventario.lector-remoto.sesiones.store') }}"
    data-remote-close-session-url="{{ route('inventario.lector-remoto.sesiones.cerrar') }}"
    data-emit-url-template="{{ route('ventas.panel.emit', ['venta' => '__id__']) }}"
    data-secure-exit-url="{{ route('ventas.panel.secure-exit') }}"
    data-dashboard-url="{{ route('dashboard') }}"
    data-login-url="{{ route('login') }}"
    data-is-admin-pos="{{ $isAdminPos ? '1' : '0' }}"
>
    @if (! $canUsePos)
        <article class="inventory-module-card">
            <p class="inventory-module-kicker">Ventas POS</p>
            <div class="inventory-module-head">
                <span class="inventory-module-icon"><i class="bi bi-shield-lock"></i></span>
                <div class="inventory-module-copy">
                    <h1 class="inventory-module-title">Acceso restringido</h1>
                    <p class="inventory-module-description mb-0">
                        Este panel esta habilitado para roles de caja (cajera/cajero).
                        Tu rol actual: <strong>{{ $roleText }}</strong>.
                    </p>
                </div>
            </div>
        </article>
    @else
        <div class="ventas-pos-processing-overlay js-pos-processing-overlay" hidden role="status" aria-live="assertive" aria-busy="true">
            <div class="ventas-pos-processing-content">
                <span class="spinner-border" aria-hidden="true"></span>
                <span class="ventas-pos-processing-label js-pos-processing-label">Procesando venta...</span>
            </div>
        </div>
        <header class="ventas-pos-header">
            <div class="ventas-pos-brand">
                <img class="ventas-pos-brand-logo" src="{{ asset('assets/images/icono.png') }}" alt="Logo BIS">
                <div>
                    <p class="ventas-pos-kicker mb-1">Caja y ventas</p>
                    <h1 class="ventas-pos-title mb-0">Panel de venta</h1>
                </div>
            </div>
            <div class="ventas-pos-header-actions">
                <span class="ventas-pos-cash-pill {{ $cashOpen ? 'is-open' : 'is-closed' }} js-pos-cash-pill" @if (! $cashEnabled) hidden @endif>
                    <i class="bi bi-cash-coin"></i>
                    <span class="js-pos-cash-pill-text">{{ $cashOpen ? 'Caja abierta' : 'Caja cerrada' }}</span>
                </span>
                <span class="ventas-pos-draft-pill js-pos-draft-pill" hidden>
                    <i class="bi bi-journal-check"></i>
                    <span class="js-pos-draft-pill-text">Borrador activo</span>
                </span>
                <span class="ventas-pos-draft-pill js-pos-device-pill" hidden>
                    <i class="bi bi-pc-display"></i>
                    <span class="js-pos-device-pill-text">Equipo POS</span>
                </span>
                <button
                    type="button"
                    class="btn page-btn-soft js-pos-open-link-scanner pos-head-btn-link is-disconnected"
                    data-bs-toggle="modal"
                    data-bs-target="#posLinkScannerModal"
                    title="Enlazar escaner remoto"
                    aria-label="Enlazar escaner remoto"
                >
                    <i class="bi bi-phone"></i>
                    <span class="d-none d-xl-inline ms-1">Enlazar escaner</span>
                </button>
                <button
                    type="button"
                    class="btn page-btn-soft btn-icon-only js-pos-rates-alert pos-head-btn-rates"
                    data-bs-toggle="modal"
                    data-bs-target="#quickRatesModal"
                    title="Alertas de tasas (Alt+T)"
                    aria-label="Alertas de tasas"
                >
                    <i class="bi bi-currency-exchange"></i>
                    <span class="ventas-pos-rates-alert-badge js-pos-rates-alert-badge" hidden>0</span>
                </button>
                <button type="button" class="btn page-btn-soft btn-icon-only js-pos-open-cash pos-head-btn-cash-open" title="Abrir caja" aria-label="Abrir caja" @if (! $cashEnabled) hidden @endif>
                    <i class="bi bi-unlock"></i>
                </button>
                <button type="button" class="btn page-btn-soft btn-icon-only js-pos-close-cash pos-head-btn-cash-close" title="Cerrar caja" aria-label="Cerrar caja" @if (! $cashEnabled) hidden @endif>
                    <i class="bi bi-lock"></i>
                </button>
                <button type="button" class="btn page-btn-soft btn-icon-only js-pos-reprint-last pos-head-btn-reprint" title="Reimprimir ultima venta (Ctrl+Shift+P)" aria-label="Reimprimir ultima venta" disabled>
                    <i class="bi bi-printer"></i>
                </button>
                <button type="button" class="btn page-btn-soft btn-icon-only js-pos-open-calculator pos-head-btn-calc" data-bs-toggle="modal" data-bs-target="#posCalculatorModal" title="Calculadora" aria-label="Calculadora">
                    <i class="bi bi-calculator"></i>
                </button>
                <button type="button" class="btn page-btn-soft btn-icon-only js-pos-toggle-fullscreen pos-head-btn-fullscreen" title="Pantalla completa" aria-label="Pantalla completa">
                    <i class="bi bi-arrows-fullscreen"></i>
                </button>
                <button
                    type="button"
                    class="btn page-btn-soft btn-icon-only js-pos-open-kb-mode pos-head-btn-kb-mode"
                    data-bs-toggle="modal"
                    data-bs-target="#posKeyboardModeModal"
                    title="Seleccionar teclado"
                    aria-label="Seleccionar teclado"
                >
                    <i class="bi bi-input-cursor-text"></i>
                </button>
                <button type="button" class="btn page-btn-primary btn-icon-only js-pos-open-help pos-head-btn-help" data-bs-toggle="modal" data-bs-target="#posHelpModal" title="Atajos teclado (F1)" aria-label="Atajos teclado">
                    <i class="bi bi-keyboard"></i>
                </button>
                @if ($isAdminPos)
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only js-pos-mobile-exit-view pos-head-btn-exit"
                        title="Salir del panel POS"
                        aria-label="Salir del panel POS"
                    >
                        <i class="bi bi-box-arrow-right"></i>
                    </button>
                @else
                    <form method="post" action="{{ route('logout') }}" class="js-confirm-logout d-inline-flex m-0">
                        @csrf
                        <button
                            type="submit"
                            class="btn page-btn-soft btn-icon-only js-pos-mobile-logout pos-head-btn-logout"
                            title="Cerrar sesion"
                            aria-label="Cerrar sesion"
                        >
                            <i class="bi bi-door-open"></i>
                        </button>
                    </form>
                @endif
            </div>
        </header>

        <div class="ventas-pos-mobile-switch js-pos-mobile-switch" role="tablist" aria-label="Secciones POS movil">
            <button type="button" class="btn page-btn-soft is-active js-pos-mobile-panel" data-panel="products">
                <i class="bi bi-bag"></i>
                <span>Productos</span>
            </button>
            <button type="button" class="btn page-btn-soft js-pos-mobile-panel" data-panel="side">
                <i class="bi bi-person-badge"></i>
                <span>Cliente</span>
            </button>
            <button type="button" class="btn page-btn-soft js-pos-mobile-panel" data-panel="items">
                <i class="bi bi-receipt"></i>
                <span>Items</span>
            </button>
            <button type="button" class="btn page-btn-soft js-pos-mobile-panel" data-panel="totals">
                <i class="bi bi-calculator"></i>
                <span>Totales</span>
            </button>
        </div>
        <div class="ventas-pos-layout js-pos-layout" data-mobile-panel="products">
            <aside class="ventas-pos-side-panel ventas-pos-panel" data-panel="side">
                <div class="ventas-pos-customer-box">
                    <div class="ventas-pos-customer-head">
                        <h2 class="ventas-pos-card-title mb-0">Cliente</h2>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn page-btn-soft btn-icon-only js-pos-open-customer-list" data-bs-toggle="modal" data-bs-target="#posCustomerListModal" title="Buscar cliente en lista" aria-label="Buscar cliente en lista">
                                <i class="bi bi-card-list"></i>
                            </button>
                            <button type="button" class="btn page-btn-soft btn-icon-only js-pos-open-customer" data-bs-toggle="modal" data-bs-target="#posCustomerModal" title="Registrar cliente (F3)" aria-label="Registrar cliente">
                                <i class="bi bi-person-plus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="input-group ventas-pos-customer-search-wrap">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input
                            type="search"
                            class="form-control js-pos-customer-query"
                            placeholder="Buscar cliente por cedula, RIF o nombre..."
                            maxlength="150"
                            autocomplete="off"
                        >
                        <button type="button" class="btn page-btn-soft btn-icon-only js-pos-customer-clear" title="Limpiar cliente" aria-label="Limpiar cliente">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                    <div class="ventas-pos-customer-suggestions js-pos-customer-suggestions"></div>
                    <select class="form-select js-pos-customer-select d-none" aria-label="Cliente de la venta">
                        <option value="">Selecciona un cliente</option>
                    </select>
                    <p class="ventas-pos-customer-selected js-pos-customer-selected mb-0">Selecciona un cliente para continuar</p>
                </div>

                <div class="ventas-pos-sale-meta">
                    <div class="ventas-pos-meta-item">
                        <label for="pos_documento_tipo" class="form-label">Documento</label>
                        <select id="pos_documento_tipo" class="form-select js-pos-document-type">
                            <option value="ticket">Ticket</option>
                            <option value="factura">Factura</option>
                            <option value="factura_simplificada">Factura simplificada</option>
                        </select>
                    </div>
                    <div class="ventas-pos-meta-item">
                        <label for="pos_documento_sucursal" class="form-label">Sucursal</label>
                        <select id="pos_documento_sucursal" class="form-select js-pos-branch" required>
                            <option value="">Selecciona sucursal</option>
                        </select>
                    </div>
                    <div class="ventas-pos-meta-item">
                        <label for="pos_documento_moneda_label" class="form-label">Moneda de venta</label>
                        <input id="pos_documento_moneda_label" type="text" class="form-control" value="VES" readonly>
                        <select id="pos_documento_moneda" class="form-select js-pos-currency d-none" aria-hidden="true" tabindex="-1">
                            <option value="VES">VES</option>
                        </select>
                    </div>
                    <div class="ventas-pos-meta-item d-none">
                        <label for="pos_documento_tasa" class="form-label">Tasa</label>
                        <select id="pos_documento_tasa" class="form-select js-pos-rate">
                            <option value="">No aplica</option>
                        </select>
                    </div>
                </div>

            </aside>

            <section class="ventas-pos-products-panel ventas-pos-panel" data-panel="products">
                <div class="ventas-pos-toolbar js-pos-toolbar">
                    <div class="ventas-pos-toolbar-row">
                        <div class="input-group ventas-pos-code-group">
                            <span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
                            <input
                                type="text"
                                class="form-control js-pos-code-input"
                                placeholder="Codigo de barra, QR o SKU (F2)"
                                maxlength="120"
                                autocomplete="off"
                            >
                            <button type="button" class="btn page-btn-soft btn-icon-only js-pos-add-code" title="Agregar por codigo" aria-label="Agregar por codigo">
                                <i class="bi bi-plus-lg"></i>
                            </button>
                            <button type="button" class="btn page-btn-soft btn-icon-only js-pos-open-scanner" title="Abrir lector camara" aria-label="Abrir lector camara">
                                <i class="bi bi-qr-code-scan"></i>
                            </button>
                        </div>

                        <div class="ventas-pos-mode-toggle" role="group" aria-label="Modo de captura">
                            <button type="button" class="btn page-btn-soft js-pos-input-mode is-active" data-mode="manual" title="Modo manual">
                                <i class="bi bi-keyboard"></i>
                                <span>Manual</span>
                            </button>
                            <button type="button" class="btn page-btn-soft js-pos-input-mode" data-mode="scanner" title="Modo lector">
                                <i class="bi bi-qr-code-scan"></i>
                                <span>Lector</span>
                            </button>
                        </div>
                    </div>

                    <button
                        type="button"
                        class="btn page-btn-soft ventas-pos-mobile-filter-toggle js-pos-mobile-filters-toggle"
                        title="Buscar y filtrar"
                        aria-label="Buscar y filtrar productos"
                        aria-controls="posMobileFiltersPanel"
                        aria-expanded="false"
                    >
                        <i class="bi bi-funnel"></i>
                        <span>Buscar</span>
                    </button>

                    <div class="ventas-pos-toolbar-row ventas-pos-toolbar-filters js-pos-mobile-filters-panel" id="posMobileFiltersPanel">
                        <div class="input-group ventas-pos-filter-group">
                            <span class="input-group-text"><i class="bi bi-search"></i></span>
                            <input
                                type="search"
                                class="form-control js-pos-product-search"
                                placeholder="Buscar producto por nombre, SKU o codigo..."
                                maxlength="120"
                                autocomplete="off"
                            >
                        </div>

                        <select class="form-select ventas-pos-category-select js-pos-category-filter" aria-label="Filtrar categoria">
                            <option value="">Todas las categorias</option>
                        </select>

                        <div class="ventas-pos-view-mode">
                            <button type="button" class="btn page-btn-soft btn-icon-only js-pos-view-mode is-active" data-view="grid-lg" title="Iconos grandes" aria-label="Iconos grandes">
                                <i class="bi bi-grid-3x2-gap"></i>
                            </button>
                            <button type="button" class="btn page-btn-soft btn-icon-only js-pos-view-mode" data-view="grid-sm" title="Iconos pequenos" aria-label="Iconos pequenos">
                                <i class="bi bi-grid"></i>
                            </button>
                            <button type="button" class="btn page-btn-soft btn-icon-only js-pos-view-mode" data-view="list" title="Lista" aria-label="Lista">
                                <i class="bi bi-list-ul"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="ventas-pos-products-wrap js-pos-products-wrap" data-view-mode="grid-lg">
                    <div class="ventas-pos-empty">Cargando productos...</div>
                </div>
            </section>

            <aside class="ventas-pos-items-panel ventas-pos-panel" data-panel="items">
                <div class="ventas-pos-lines-wrap" data-mobile-block="lines">
                    <div class="ventas-pos-lines-head">
                        <h2 class="ventas-pos-card-title mb-0">Items de venta</h2>
                        <span class="ventas-pos-lines-count js-pos-lines-count">0 items</span>
                    </div>
                    <div class="ventas-pos-lines js-pos-lines">
                        <div class="ventas-pos-empty">Sin productos en el ticket.</div>
                    </div>
                </div>

                <div class="ventas-pos-checkout-box" data-mobile-block="totals">
                    <div class="ventas-pos-totals">
                        <div class="ventas-pos-total-row">
                            <span>Subtotal</span>
                            <strong class="js-pos-subtotal">0,00</strong>
                        </div>
                        <div class="ventas-pos-total-row">
                            <span>IVA</span>
                            <strong class="js-pos-iva">0,00</strong>
                        </div>
                        <div class="ventas-pos-total-row">
                            <span>IGTF</span>
                            <strong class="js-pos-igtf">0,00</strong>
                        </div>
                        <div class="ventas-pos-total-row is-main">
                            <span>Total</span>
                            <strong><span class="js-pos-total-currency">VES</span> <span class="js-pos-total">0,00</span></strong>
                        </div>
                        <div class="ventas-pos-total-row">
                            <span>Total Bs</span>
                            <strong>VES <span class="js-pos-total-ves">0,00</span></strong>
                        </div>
                        <div class="ventas-pos-total-row">
                            <span>
                                Total USD
                                <small class="ventas-pos-total-note js-pos-total-usd-rate">Sin tasa USD/VES</small>
                            </span>
                            <strong>USD <span class="js-pos-total-usd">N/D</span></strong>
                        </div>
                    </div>

                    <div class="ventas-pos-actions">
                        <button type="button" class="btn page-btn-soft js-pos-clear" title="Limpiar ticket (F9)" aria-label="Limpiar ticket">
                            <i class="bi bi-eraser"></i>
                            <span>Limpiar</span>
                        </button>
                        <button type="button" class="btn page-btn-soft js-pos-open-drafts" data-bs-toggle="modal" data-bs-target="#posDraftModal" title="Cargar borrador (Ctrl+D)" aria-label="Cargar borrador">
                            <i class="bi bi-folder2-open"></i>
                            <span>Borradores</span>
                        </button>
                        <button type="button" class="btn page-btn-soft js-pos-save-draft" title="Guardar borrador (Ctrl+S)" aria-label="Guardar borrador">
                            <i class="bi bi-save"></i>
                            <span>Guardar</span>
                        </button>
                        <button type="button" class="btn page-btn-primary js-pos-finalize" title="Procesar pago (F8)" aria-label="Procesar pago">
                            <i class="bi bi-credit-card-2-front"></i>
                            <span>Procesar pago</span>
                        </button>
                    </div>
                </div>
            </aside>
        </div>
        <div class="ventas-pos-virtual-keyboard js-pos-virtual-keyboard" hidden>
            <div class="ventas-pos-virtual-keyboard-head">
                <strong>Teclado app</strong>
                <div class="ventas-pos-virtual-keyboard-head-actions">
                    <button type="button" class="btn page-btn-soft btn-icon-only js-pos-vk-hide" title="Ocultar teclado" aria-label="Ocultar teclado">
                        <i class="bi bi-keyboard"></i>
                    </button>
                </div>
            </div>
            <div class="ventas-pos-virtual-keyboard-body js-pos-virtual-keyboard-body"></div>
        </div>
    @endif
</section>

@if ($canUsePos)
<div class="modal fade" id="posKeyboardModeModal" tabindex="-1" aria-labelledby="posKeyboardModeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content ventas-pos-kb-mode-modal">
            <div class="modal-header">
                <h2 class="modal-title fs-6" id="posKeyboardModeModalLabel">Seleccionar teclado</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="d-grid gap-2" role="group" aria-label="Selector de teclado">
                    <button type="button" class="btn page-btn-soft js-pos-mobile-kb-mode-btn" data-mode="system" data-bs-dismiss="modal" aria-pressed="false">
                        <i class="bi bi-phone me-1"></i> Teclado del dispositivo
                    </button>
                    <button type="button" class="btn page-btn-soft js-pos-mobile-kb-mode-btn is-active active" data-mode="app" data-bs-dismiss="modal" aria-pressed="true">
                        <i class="bi bi-grid-3x3-gap me-1"></i> Teclado app
                    </button>
                </div>
                <small class="text-muted d-block mt-2">En modo app, se usa el teclado interno del sistema para evitar que el teclado del telefono tape la vista.</small>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="posPaymentModal" tabindex="-1" aria-labelledby="posPaymentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-lg-down">
        <div class="modal-content ventas-pos-payment-modal">
            <div class="modal-header">
                <div>
                    <p class="ventas-pos-payment-modal-kicker mb-1 js-pos-payment-kicker">Cobro del ticket</p>
                    <h2 class="modal-title fs-5 js-pos-payment-title" id="posPaymentModalLabel">Procesar pago</h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="ventas-pos-payment-mode js-pos-payment-mode-row">
                    <label for="pos_payment_mode" class="form-label mb-1">Modo de cobro</label>
                    <select id="pos_payment_mode" class="form-select js-pos-payment-mode" aria-label="Modo de cobro">
                        <option value="contado">Contado</option>
                        <option value="credito">Credito</option>
                    </select>
                    <small class="text-muted js-pos-payment-mode-hint">Contado exige pago completo. Credito permite abono inicial y saldo en USD.</small>
                </div>

                <div class="ventas-pos-credit-context js-pos-credit-context" hidden>
                    <div class="ventas-pos-credit-context-head">
                        <p class="mb-0 js-pos-credit-context-title">Cuenta a credito seleccionada</p>
                        <span class="ventas-pos-draft-chip js-pos-credit-document">N/D</span>
                    </div>
                    <div class="ventas-pos-credit-context-grid">
                        <small class="js-pos-credit-customer">Cliente: N/D</small>
                        <small class="js-pos-credit-total-usd">Total USD: 0,00</small>
                        <small class="js-pos-credit-abonado-usd">Abonado USD: 0,00</small>
                        <small class="js-pos-credit-saldo-usd">Saldo USD: 0,00</small>
                        <small class="js-pos-credit-saldo-ves">Saldo hoy VES: 0,00</small>
                    </div>
                </div>

                <div class="ventas-pos-payment-summary">
                    <article class="ventas-pos-payment-summary-card">
                        <span class="js-pos-payment-summary-total-label">Total ticket</span>
                        <strong class="js-pos-payment-summary-total">VES 0,00 | USD 0,00</strong>
                    </article>
                    <article class="ventas-pos-payment-summary-card">
                        <span>Total pagado</span>
                        <strong class="js-pos-payment-summary-paid">VES 0,00 | USD 0,00</strong>
                    </article>
                    <article class="ventas-pos-payment-summary-card">
                        <span class="js-pos-payment-summary-pending-label">Pendiente</span>
                        <strong class="js-pos-payment-summary-pending">VES 0,00 | USD 0,00</strong>
                    </article>
                    <article class="ventas-pos-payment-summary-card">
                        <span>Cambio generado</span>
                        <strong class="js-pos-payment-summary-change-due">VES 0,00 | USD 0,00</strong>
                    </article>
                    <article class="ventas-pos-payment-summary-card">
                        <span>Cambio asignado</span>
                        <strong class="js-pos-payment-summary-change-assigned">VES 0,00 | USD 0,00</strong>
                    </article>
                    <article class="ventas-pos-payment-summary-card">
                        <span>Por asignar</span>
                        <strong class="js-pos-payment-summary-change-pending">VES 0,00 | USD 0,00</strong>
                    </article>
                </div>

                <div class="ventas-pos-payment-box js-pos-payment-box">
                    <div class="ventas-pos-payment-head">
                        <h2 class="ventas-pos-card-title mb-0 js-pos-payment-box-title">Pagos</h2>
                        <span class="ventas-pos-payment-balance js-pos-payment-balance">Pendiente: 0,00</span>
                    </div>
                    <div class="ventas-pos-payment-form">
                        <select class="form-select js-pos-payment-method" aria-label="Metodo de pago">
                            <option value="">Metodo de pago</option>
                        </select>
                        <input type="number" step="0.01" min="0" class="form-control js-pos-payment-amount" placeholder="Monto">
                        <input type="text" class="form-control js-pos-payment-ref" placeholder="Referencia (opcional)" maxlength="120">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-pos-payment-add" title="Agregar pago (F4)" aria-label="Agregar pago">
                            <i class="bi bi-plus-circle"></i>
                        </button>
                    </div>
                    <small class="ventas-pos-payment-equivalence js-pos-payment-equivalence">
                        Selecciona metodo de pago para ver equivalencia.
                    </small>
                    <div class="ventas-pos-payment-list js-pos-payment-list">
                        <div class="ventas-pos-empty">No hay pagos registrados.</div>
                    </div>
                    <div class="ventas-pos-change-box js-pos-change-box" hidden>
                        <div class="ventas-pos-payment-head">
                            <h3 class="ventas-pos-card-title mb-0">Cambio</h3>
                            <span class="ventas-pos-payment-balance js-pos-change-balance">Por asignar: VES 0,00 | USD 0,00</span>
                        </div>
                        <div class="ventas-pos-payment-form ventas-pos-change-form">
                            <select class="form-select js-pos-change-method" aria-label="Metodo de cambio">
                                <option value="">Metodo de cambio</option>
                            </select>
                            <input type="number" step="0.01" min="0" class="form-control js-pos-change-amount" placeholder="Monto">
                            <input type="text" class="form-control js-pos-change-ref" placeholder="Referencia (opcional)" maxlength="120">
                            <button type="button" class="btn page-btn-soft btn-icon-only js-pos-change-add" title="Asignar cambio" aria-label="Asignar cambio">
                                <i class="bi bi-arrow-return-left"></i>
                            </button>
                        </div>
                        <div class="ventas-pos-payment-list js-pos-change-list">
                            <div class="ventas-pos-empty">No hay cambio asignado.</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn page-btn-soft" data-bs-dismiss="modal">Seguir editando</button>
                <button type="button" class="btn page-btn-primary js-pos-payment-confirm">
                    <i class="bi bi-check2-circle"></i>
                    <span class="js-pos-payment-confirm-label">Cobrar y emitir</span>
                </button>
            </div>
        </div>
    </div>
</div>
@endif

<div class="modal fade" id="posCustomerModal" tabindex="-1" aria-labelledby="posCustomerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="posCustomerModalLabel">Registrar cliente rapido</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form class="js-pos-customer-form" novalidate>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label for="pos_cliente_rif" class="form-label">RIF / Documento</label>
                            <input id="pos_cliente_rif" type="text" class="form-control js-pos-customer-rif" maxlength="20" placeholder="J-12345678-9" required>
                            <div class="invalid-feedback js-pos-customer-error-rif"></div>
                        </div>
                        <div class="col-12 col-md-8">
                            <label for="pos_cliente_razon" class="form-label">Nombre o razon social</label>
                            <input id="pos_cliente_razon" type="text" class="form-control js-pos-customer-name" maxlength="150" placeholder="Nombre del cliente" required>
                            <div class="invalid-feedback js-pos-customer-error-razon_social"></div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="pos_cliente_email" class="form-label">Correo</label>
                            <input id="pos_cliente_email" type="email" class="form-control js-pos-customer-email" maxlength="150" placeholder="cliente@correo.com">
                            <div class="invalid-feedback js-pos-customer-error-email"></div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="pos_cliente_telefono" class="form-label">Telefono</label>
                            <input id="pos_cliente_telefono" type="text" class="form-control js-pos-customer-phone" maxlength="50" placeholder="+58 412-0000000">
                            <div class="invalid-feedback js-pos-customer-error-telefono"></div>
                        </div>
                        <div class="col-12">
                            <label for="pos_cliente_direccion" class="form-label">Direccion fiscal</label>
                            <input id="pos_cliente_direccion" type="text" class="form-control js-pos-customer-address" maxlength="255" placeholder="Direccion fiscal del cliente">
                            <div class="invalid-feedback js-pos-customer-error-direccion_fiscal"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn page-btn-soft btn-icon-only" data-bs-dismiss="modal" title="Cancelar" aria-label="Cancelar">
                        <i class="bi bi-x-lg"></i>
                    </button>
                    <button type="submit" class="btn page-btn-primary btn-icon-only js-pos-customer-submit" title="Guardar cliente" aria-label="Guardar cliente">
                        <i class="bi bi-check2-circle"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="posCustomerListModal" tabindex="-1" aria-labelledby="posCustomerListModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="posCustomerListModalLabel">Seleccionar cliente</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="input-group mb-3">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input
                        type="search"
                        class="form-control js-pos-customer-list-search"
                        placeholder="Buscar por cedula, RIF o nombre..."
                        maxlength="150"
                        autocomplete="off"
                    >
                </div>
                <div class="ventas-pos-customer-list js-pos-customer-list">
                    <div class="ventas-pos-empty">Cargando clientes...</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="posCashOpenModal" tabindex="-1" aria-labelledby="posCashOpenModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="posCashOpenModalLabel">Abrir caja</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form class="js-pos-cash-open-form" novalidate>
                <div class="modal-body">
                    <div class="ventas-pos-cash-open-rows js-pos-cash-open-rows">
                        <div class="ventas-pos-empty">No hay metodos configurados para apertura.</div>
                    </div>
                    <div class="mb-0 mt-3">
                        <label for="pos_cash_open_note" class="form-label">Nota</label>
                        <input id="pos_cash_open_note" type="text" class="form-control js-pos-cash-open-note" maxlength="180" placeholder="Observacion de apertura">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn page-btn-soft btn-icon-only" data-bs-dismiss="modal" title="Cancelar" aria-label="Cancelar">
                        <i class="bi bi-x-lg"></i>
                    </button>
                    <button type="submit" class="btn page-btn-primary btn-icon-only js-pos-cash-open-submit" title="Abrir caja" aria-label="Abrir caja">
                        <i class="bi bi-check2-circle"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="posCashCloseModal" tabindex="-1" aria-labelledby="posCashCloseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl modal-fullscreen-md-down">
        <div class="modal-content ventas-pos-cash-close-modal">
            <div class="modal-header">
                <div class="ventas-pos-cash-close-header-copy">
                    <p class="ventas-pos-payment-modal-kicker mb-1">Arqueo</p>
                    <h2 class="modal-title fs-5" id="posCashCloseModalLabel">Cierre de caja</h2>
                </div>
                <div class="d-flex align-items-center gap-2 ventas-pos-cash-close-header-actions">
                    <button type="button" class="btn page-btn-soft btn-icon-only js-pos-cash-close-refresh" title="Actualizar cierre" aria-label="Actualizar cierre">
                        <i class="bi bi-arrow-clockwise"></i>
                    </button>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
            </div>
            <form class="js-pos-cash-close-form ventas-pos-cash-close-form" novalidate>
                <div class="modal-body">
                    <div class="ventas-pos-cash-close-totals">
                        <div class="ventas-pos-payment-summary-card">
                            <span>Teorico total</span>
                            <strong class="js-pos-cash-close-theoretical">VES 0,00</strong>
                        </div>
                        <div class="ventas-pos-payment-summary-card">
                            <span>Declarado total</span>
                            <strong class="js-pos-cash-close-declared">VES 0,00</strong>
                        </div>
                        <div class="ventas-pos-payment-summary-card">
                            <span>Diferencia</span>
                            <strong class="js-pos-cash-close-difference">VES 0,00</strong>
                        </div>
                    </div>

                    <nav class="ventas-pos-cash-close-tabs" aria-label="Secciones del cierre de caja">
                        <div class="nav nav-pills ventas-pos-cash-close-tab-bar" id="posCashCloseTabs" role="tablist">
                            <button
                                class="nav-link js-pos-cash-close-tab"
                                id="posCashCloseSummaryTab"
                                data-pos-cash-close-tab="summary"
                                data-bs-toggle="pill"
                                data-bs-target="#posCashCloseSummaryPane"
                                type="button"
                                role="tab"
                                aria-controls="posCashCloseSummaryPane"
                                aria-selected="false"
                            >
                                <i class="bi bi-grid me-1"></i>
                                Resumen
                            </button>
                            <button
                                class="nav-link active js-pos-cash-close-tab"
                                id="posCashCloseSettlementTab"
                                data-pos-cash-close-tab="close"
                                data-bs-toggle="pill"
                                data-bs-target="#posCashCloseSettlementPane"
                                type="button"
                                role="tab"
                                aria-controls="posCashCloseSettlementPane"
                                aria-selected="true"
                            >
                                <i class="bi bi-safe2 me-1"></i>
                                Arqueo y cierre
                            </button>
                            <button
                                class="nav-link js-pos-cash-close-tab"
                                id="posCashCloseSalesTab"
                                data-pos-cash-close-tab="sales"
                                data-bs-toggle="pill"
                                data-bs-target="#posCashCloseSalesPane"
                                type="button"
                                role="tab"
                                aria-controls="posCashCloseSalesPane"
                                aria-selected="false"
                            >
                                <i class="bi bi-receipt me-1"></i>
                                Facturas
                            </button>
                        </div>
                    </nav>

                    <div class="tab-content ventas-pos-cash-close-tab-content">
                        <div
                            class="tab-pane fade ventas-pos-cash-close-pane"
                            id="posCashCloseSummaryPane"
                            role="tabpanel"
                            aria-labelledby="posCashCloseSummaryTab"
                            tabindex="0"
                        >
                            <div class="ventas-pos-cash-close-pane-split">
                                <section class="ventas-pos-cash-close-section">
                                    <div class="ventas-pos-cash-close-section-head">
                                        <div>
                                            <h3 class="ventas-pos-card-title mb-0">Vista general</h3>
                                            <small class="text-muted">Sesion, apertura, totales y tasa utilizada.</small>
                                        </div>
                                    </div>
                                    <div class="ventas-pos-cash-close-overview js-pos-cash-close-overview">
                                        <div class="ventas-pos-empty">Cargando resumen de caja...</div>
                                    </div>
                                </section>

                                <section class="ventas-pos-cash-close-section">
                                    <div class="ventas-pos-cash-close-section-head">
                                        <div>
                                            <h3 class="ventas-pos-card-title mb-0">Totales por medio</h3>
                                            <small class="text-muted">Cobros, cambio y neto en VES.</small>
                                        </div>
                                    </div>
                                    <div class="ventas-pos-cash-close-list js-pos-cash-close-methods">
                                        <div class="ventas-pos-empty">Sin movimientos registrados.</div>
                                    </div>
                                </section>
                            </div>
                        </div>

                        <div
                            class="tab-pane fade show active ventas-pos-cash-close-pane"
                            id="posCashCloseSettlementPane"
                            role="tabpanel"
                            aria-labelledby="posCashCloseSettlementTab"
                            tabindex="0"
                        >
                            <div class="ventas-pos-cash-close-pane-split">
                                <section class="ventas-pos-cash-close-section">
                                    <div class="ventas-pos-cash-close-section-head">
                                        <div>
                                            <h3 class="ventas-pos-card-title mb-0">Arqueo por saldo</h3>
                                            <small class="text-muted">Solo metodos declarables y contables en arqueo.</small>
                                        </div>
                                    </div>
                                    <div class="ventas-pos-cash-close-list js-pos-cash-close-arqueo">
                                        <div class="ventas-pos-empty">Sin datos de arqueo disponibles.</div>
                                    </div>
                                </section>

                                <section class="ventas-pos-cash-close-section">
                                    <div class="ventas-pos-cash-close-section-head">
                                        <div>
                                            <h3 class="ventas-pos-card-title mb-0">Montos declarados</h3>
                                            <small class="text-muted">Cada metodo configurable se declara aqui.</small>
                                        </div>
                                    </div>
                                    <div class="ventas-pos-cash-close-list js-pos-cash-close-declarations">
                                        <div class="ventas-pos-empty">Sin metodos declarables para este cierre.</div>
                                    </div>
                                    <div class="ventas-pos-cash-close-output-grid mt-2">
                                        <label class="ticket-config-switch-card ventas-pos-cash-close-output-card">
                                            <span class="ticket-config-switch-head">
                                                <i class="bi bi-printer" aria-hidden="true"></i>
                                                <span>Imprimir ticket de cierre</span>
                                            </span>
                                            <span class="ticket-config-switch-help">Toma el valor por defecto del equipo, pero puedes cambiarlo antes de confirmar.</span>
                                            <span class="form-check form-switch mb-0">
                                                <input class="form-check-input js-pos-cash-close-print-toggle" type="checkbox" role="switch">
                                            </span>
                                        </label>
                                        <div class="ventas-pos-cash-close-output-card">
                                            <label for="pos_cash_close_report_mode" class="form-label mb-1">Reporte de cierre</label>
                                            <select id="pos_cash_close_report_mode" class="form-select js-pos-cash-close-report-mode">
                                                <option value="none">No generar reporte</option>
                                                <option value="pdf_view">Abrir reporte PDF</option>
                                                <option value="pdf_download">Descargar reporte PDF</option>
                                                <option value="excel_download">Descargar reporte Excel (CSV)</option>
                                            </select>
                                            <small class="form-text-help">Solo se permite generar reporte en PDF o Excel (CSV).</small>
                                        </div>
                                    </div>
                                    <div class="mt-2">
                                        <label for="pos_cash_close_note" class="form-label">Observacion de cierre</label>
                                        <textarea id="pos_cash_close_note" class="form-control js-pos-cash-close-note" rows="2" maxlength="180" placeholder="Indica faltantes, sobrantes o cualquier novedad del arqueo"></textarea>
                                    </div>
                                </section>
                            </div>
                        </div>

                        <div
                            class="tab-pane fade ventas-pos-cash-close-pane"
                            id="posCashCloseSalesPane"
                            role="tabpanel"
                            aria-labelledby="posCashCloseSalesTab"
                            tabindex="0"
                        >
                            <section class="ventas-pos-cash-close-section">
                                <div class="ventas-pos-cash-close-section-head">
                                    <div>
                                        <h3 class="ventas-pos-card-title mb-0">Facturas emitidas</h3>
                                        <small class="text-muted">Documentos asociados a esta sesion de caja.</small>
                                    </div>
                                </div>
                                <div class="ventas-pos-cash-close-sales js-pos-cash-close-sales">
                                    <div class="ventas-pos-empty">No hay facturas emitidas en esta sesion.</div>
                                </div>
                            </section>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn page-btn-soft" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn page-btn-primary js-pos-cash-close-submit">
                        <i class="bi bi-lock me-1"></i>
                        Confirmar cierre
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="posCashCloseSaleViewModal" tabindex="-1" aria-labelledby="posCashCloseSaleViewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex flex-column gap-1">
                    <h2 class="modal-title fs-5 js-pos-cash-sale-view-title" id="posCashCloseSaleViewModalLabel">Factura</h2>
                    <span class="ventas-pos-cash-close-condition-chip js-pos-cash-sale-view-condition" hidden>Contado</span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="ventas-pos-cash-sale-view-grid">
                    <article class="ventas-pos-cash-sale-view-card">
                        <span>Cliente</span>
                        <strong class="js-pos-cash-sale-view-customer">Cliente no disponible</strong>
                    </article>
                    <article class="ventas-pos-cash-sale-view-card">
                        <span>Fecha</span>
                        <strong class="js-pos-cash-sale-view-date">Sin fecha</strong>
                    </article>
                    <article class="ventas-pos-cash-sale-view-card">
                        <span>Total</span>
                        <strong class="js-pos-cash-sale-view-total">VES 0,00</strong>
                    </article>
                </div>
                <p class="text-muted small mt-2 mb-2 js-pos-cash-sale-view-helper">Visualizacion en solo lectura.</p>
                <div class="ventas-pos-cash-sale-view-items js-pos-cash-sale-view-items">
                    <div class="ventas-pos-empty">Cargando detalle de la factura...</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn page-btn-soft" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="posLinkScannerModal" tabindex="-1" aria-labelledby="posLinkScannerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-md-down">
        <div class="modal-content pos-link-modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="posLinkScannerModalLabel">Enlazar escaner remoto</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body pos-link-modal-body">
                <div class="row g-2">
                    <div class="col-12 col-lg-7">
                        <div class="pos-link-target-box">
                            <span class="pos-link-target-label">Equipo destino</span>
                            <strong class="pos-link-target-value js-pos-link-equipo-label">Equipo POS actual</strong>
                            <small class="text-muted">Este enlace se genera solo para este equipo.</small>
                        </div>
                    </div>
                    <div class="col-12 col-lg-5">
                        <label for="pos_link_auto_off" class="form-label">Autoapagado camara</label>
                        <select id="pos_link_auto_off" class="form-select js-pos-link-auto-off">
                            <option value="1">1 minuto</option>
                            <option value="2" selected>2 minutos</option>
                            <option value="3">3 minutos</option>
                            <option value="5">5 minutos</option>
                            <option value="10">10 minutos</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <div class="d-grid d-sm-flex gap-2 pos-link-actions">
                            <button type="button" class="btn page-btn-primary js-pos-link-generate btn-sm">
                                <i class="bi bi-link-45deg me-1"></i>
                                Generar enlace
                            </button>
                            <button type="button" class="btn page-btn-soft js-pos-link-copy btn-sm">
                                <i class="bi bi-clipboard me-1"></i>
                                Copiar enlace
                            </button>
                            <button type="button" class="btn page-btn-soft js-pos-link-close-session btn-sm">
                                <i class="bi bi-x-circle me-1"></i>
                                Cerrar enlace
                            </button>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Codigo de enlace</label>
                        <div class="remote-pair-code-box">
                            <span class="remote-pair-code js-pos-link-code">---</span>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">QR de enlace rapido</label>
                        <div class="pos-link-qr-wrap">
                            <canvas class="js-pos-link-qr" width="188" height="188"></canvas>
                            <small class="text-muted">
                                Abre el lector en el movil y pulsa <strong>Escanear QR de enlace</strong>.
                            </small>
                        </div>
                    </div>
                    <div class="col-12">
                        <label for="pos_link_url" class="form-label">URL de enlace</label>
                        <input
                            id="pos_link_url"
                            type="text"
                            class="form-control js-pos-link-url"
                            value=""
                            readonly
                            placeholder="Genera un enlace para mostrar la URL"
                        >
                    </div>
                    <div class="col-12">
                        <div class="small text-muted js-pos-link-session">Sin sesion activa.</div>
                        <div class="small text-muted js-pos-link-status mt-1">Listo para enlazar un lector movil en este equipo.</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn page-btn-soft" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="posDraftModal" tabindex="-1" aria-labelledby="posDraftModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="posDraftModalLabel">Borradores, carritos web y cuentas a credito</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="btn-group ventas-pos-draft-tabs mb-3 w-100" role="tablist" aria-label="Origen del ticket">
                    <button type="button" class="btn page-btn-soft js-pos-draft-tab is-active" data-target="drafts" aria-selected="true">
                        <i class="bi bi-journal-text me-1"></i>
                        Borradores de caja
                    </button>
                    <button type="button" class="btn page-btn-soft js-pos-draft-tab" data-target="web" aria-selected="false">
                        <i class="bi bi-bag-check me-1"></i>
                        Carritos web
                    </button>
                    <button type="button" class="btn page-btn-soft js-pos-draft-tab" data-target="credits" aria-selected="false">
                        <i class="bi bi-cash-stack me-1"></i>
                        Cuentas a credito
                    </button>
                </div>
                <div class="input-group mb-3">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input
                        type="search"
                        class="form-control js-pos-draft-search"
                        placeholder="Buscar por documento, cliente, cedula o sucursal..."
                        maxlength="120"
                        autocomplete="off"
                    >
                    <button type="button" class="btn page-btn-soft btn-icon-only js-pos-draft-refresh" title="Actualizar lista" aria-label="Actualizar lista">
                        <i class="bi bi-arrow-clockwise"></i>
                    </button>
                </div>
                <div class="ventas-pos-draft-panels">
                    <section class="ventas-pos-draft-panel is-active js-pos-draft-panel" data-panel="drafts">
                        <div class="ventas-pos-draft-list js-pos-draft-list">
                            <div class="ventas-pos-empty">Cargando borradores...</div>
                        </div>
                    </section>
                    <section class="ventas-pos-draft-panel js-pos-draft-panel" data-panel="web" hidden>
                        <div class="ventas-pos-draft-list js-pos-web-cart-list">
                            <div class="ventas-pos-empty">Cargando carritos web...</div>
                        </div>
                    </section>
                    <section class="ventas-pos-draft-panel js-pos-draft-panel" data-panel="credits" hidden>
                        <div class="ventas-pos-draft-list js-pos-credit-list">
                            <div class="ventas-pos-empty">Cargando cuentas a credito...</div>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="posExitAuthModal" tabindex="-1" aria-labelledby="posExitAuthModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="posExitAuthModalLabel">Salir del panel POS</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form class="js-pos-exit-auth-form" novalidate>
                <div class="modal-body">
                    <p class="small text-muted mb-2">Para cerrar esta vista debes validar una clave de administrador.</p>
                    <label for="pos_exit_admin_password" class="form-label">Clave admin</label>
                    <div class="input-group ventas-pos-auth-scan-group">
                        <input
                            id="pos_exit_admin_password"
                            type="password"
                            class="form-control js-pos-exit-admin-password"
                            placeholder="Ingresa o escanea la clave admin"
                            autocomplete="current-password"
                            maxlength="120"
                            required
                        >
                        <button type="button" class="btn page-btn-soft btn-icon-only js-pos-exit-auth-scan" title="Escanear clave admin" aria-label="Escanear clave admin">
                            <i class="bi bi-qr-code-scan"></i>
                        </button>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn page-btn-soft btn-icon-only" data-bs-dismiss="modal" title="Cancelar" aria-label="Cancelar">
                        <i class="bi bi-x-lg"></i>
                    </button>
                    <button type="submit" class="btn page-btn-primary btn-icon-only js-pos-exit-auth-submit" title="Autorizar salida" aria-label="Autorizar salida">
                        <i class="bi bi-shield-lock"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="posDraftDeleteAuthModal" tabindex="-1" aria-labelledby="posDraftDeleteAuthModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-pos-delete-auth-title" id="posDraftDeleteAuthModalLabel">Eliminar borrador</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form class="js-pos-draft-delete-auth-form" novalidate>
                <div class="modal-body">
                    <p class="small text-muted mb-2 js-pos-delete-auth-note">Solo un administrador puede eliminar un borrador y liberar su reserva de stock.</p>
                    <input type="hidden" class="js-pos-draft-delete-id" value="">
                    <input type="hidden" class="js-pos-draft-delete-target-type" value="draft">
                    <label for="pos_draft_delete_admin_password" class="form-label js-pos-delete-auth-password-label">Clave admin</label>
                    <div class="input-group ventas-pos-auth-scan-group js-pos-delete-auth-password-group">
                        <input
                            id="pos_draft_delete_admin_password"
                            type="password"
                            class="form-control js-pos-draft-delete-admin-password"
                            placeholder="Ingresa o escanea la clave admin"
                            autocomplete="off"
                            maxlength="120"
                            required
                        >
                        <button type="button" class="btn page-btn-soft btn-icon-only js-pos-draft-delete-scan" title="Escanear clave admin" aria-label="Escanear clave admin">
                            <i class="bi bi-qr-code-scan"></i>
                        </button>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn page-btn-soft btn-icon-only" data-bs-dismiss="modal" title="Cancelar" aria-label="Cancelar">
                        <i class="bi bi-x-lg"></i>
                    </button>
                    <button type="submit" class="btn page-btn-primary btn-icon-only js-pos-draft-delete-submit js-pos-delete-auth-submit" title="Eliminar borrador" aria-label="Eliminar borrador">
                        <i class="bi bi-trash3"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="posDraftTransferModal" tabindex="-1" aria-labelledby="posDraftTransferModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="posDraftTransferModalLabel">Transferir borrador</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form class="js-pos-draft-transfer-form" novalidate>
                <div class="modal-body">
                    <p class="small text-muted mb-2 js-pos-draft-transfer-note">Transfiere este borrador a otra caja de la misma sucursal.</p>
                    <input type="hidden" class="js-pos-draft-transfer-id" value="">
                    <label for="pos_draft_transfer_target" class="form-label">Caja destino</label>
                    <select id="pos_draft_transfer_target" class="form-select js-pos-draft-transfer-target" required>
                        <option value="">Selecciona caja destino</option>
                    </select>
                    <label for="pos_draft_transfer_admin_password" class="form-label mt-2 js-pos-draft-transfer-password-label">Clave admin</label>
                    <div class="js-pos-draft-transfer-password-group">
                        <input
                            id="pos_draft_transfer_admin_password"
                            type="password"
                            class="form-control js-pos-draft-transfer-admin-password"
                            placeholder="Ingresa clave admin"
                            autocomplete="off"
                            maxlength="120"
                        >
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn page-btn-soft btn-icon-only" data-bs-dismiss="modal" title="Cancelar" aria-label="Cancelar">
                        <i class="bi bi-x-lg"></i>
                    </button>
                    <button type="submit" class="btn page-btn-primary btn-icon-only js-pos-draft-transfer-submit" title="Transferir borrador" aria-label="Transferir borrador">
                        <i class="bi bi-arrow-left-right"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="posScannerModal" tabindex="-1" aria-labelledby="posScannerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="posScannerModalLabel">Lector de codigo / QR</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12 col-lg-7">
                        <div class="product-scanner-video-wrap">
                            <video class="js-pos-scanner-video" playsinline muted></video>
                        </div>
                        <div class="pos-scanner-cart mt-2 js-pos-scanner-cart">
                            <div class="pos-scanner-cart-head">
                                <strong>Items escaneados</strong>
                                <span class="js-pos-scanner-cart-count">0</span>
                            </div>
                            <div class="product-scanner-status js-pos-scanner-status-mobile mt-2">Listo para escanear.</div>
                            <div class="pos-scanner-cart-list js-pos-scanner-cart-list mt-2">
                                <div class="ventas-pos-empty">Sin productos escaneados.</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-lg-5 d-flex flex-column gap-2">
                        <select class="form-select js-pos-scanner-camera">
                            <option value="">Camara por defecto</option>
                        </select>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn page-btn-soft flex-fill js-pos-scanner-start">
                                <i class="bi bi-camera-video me-1"></i>
                                Iniciar
                            </button>
                            <button type="button" class="btn page-btn-soft flex-fill js-pos-scanner-stop">
                                <i class="bi bi-pause-circle me-1"></i>
                                Detener
                            </button>
                        </div>
                        <input type="file" accept="image/*" class="form-control js-pos-scanner-file">
                        <div class="product-scanner-status js-pos-scanner-status">Listo para escanear.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="posProductPreviewModal" tabindex="-1" aria-labelledby="posProductPreviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-pos-preview-title" id="posProductPreviewModalLabel">Producto</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="ventas-pos-preview-image-wrap">
                    <img class="js-pos-preview-image" src="{{ asset('assets/images/products/default.svg') }}" alt="Producto" loading="lazy">
                </div>
                <p class="ventas-pos-preview-desc js-pos-preview-desc mb-0">Sin descripcion disponible.</p>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="posCalculatorModal" tabindex="-1" aria-labelledby="posCalculatorModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="posCalculatorModalLabel">Calculadora rapida</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 align-items-end">
                    <div class="col-12">
                        <label for="pos_calc_a" class="form-label">Valor A</label>
                        <input id="pos_calc_a" type="number" step="0.0001" class="form-control js-pos-calc-a" value="0">
                    </div>
                    <div class="col-12">
                        <label for="pos_calc_op" class="form-label">Operacion</label>
                        <select id="pos_calc_op" class="form-select js-pos-calc-op">
                            <option value="+">Sumar (+)</option>
                            <option value="-">Restar (-)</option>
                            <option value="*">Multiplicar (*)</option>
                            <option value="/">Dividir (/)</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label for="pos_calc_b" class="form-label">Valor B</label>
                        <input id="pos_calc_b" type="number" step="0.0001" class="form-control js-pos-calc-b" value="0">
                    </div>
                    <div class="col-12">
                        <label for="pos_calc_result" class="form-label">Resultado</label>
                        <input id="pos_calc_result" type="text" class="form-control js-pos-calc-result" value="0,0000" readonly>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn page-btn-soft js-pos-calc-clear">Limpiar</button>
                <button type="button" class="btn page-btn-primary js-pos-calc-eq">Calcular</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="posHelpModal" tabindex="-1" aria-labelledby="posHelpModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="posHelpModalLabel">Atajos de teclado para cajera</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table products-table mb-0">
                        <thead>
                            <tr>
                                <th>Atajo</th>
                                <th>Accion</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td><span class="master-code-chip">F1</span></td><td>Mostrar la lista de atajos de teclado.</td></tr>
                            <tr><td><span class="master-code-chip">F2</span></td><td>Ir al campo de codigo/sku.</td></tr>
                            <tr><td><span class="master-code-chip">Shift + F2</span></td><td>Abrir lector por camara para productos.</td></tr>
                            <tr><td><span class="master-code-chip">F3</span></td><td>Abrir registro rapido de cliente.</td></tr>
                            <tr><td><span class="master-code-chip">Shift + F3</span></td><td>Abrir lista de clientes.</td></tr>
                            <tr><td><span class="master-code-chip">F4</span></td><td>Agregar pago o abrir cobro.</td></tr>
                            <tr><td><span class="master-code-chip">Shift + F4</span></td><td>Agregar cambio o enfocar la seccion de cambio.</td></tr>
                            <tr><td><span class="master-code-chip">F6</span></td><td>Cambiar entre modo manual y lector.</td></tr>
                            <tr><td><span class="master-code-chip">F7</span></td><td>Abrir calculadora rapida.</td></tr>
                            <tr><td><span class="master-code-chip">F8</span></td><td>Abrir el cobro y confirmar la venta.</td></tr>
                            <tr><td><span class="master-code-chip">F9</span></td><td>Limpiar ticket actual.</td></tr>
                            <tr><td><span class="master-code-chip">F10</span></td><td>Abrir borradores, carritos web y cuentas a credito.</td></tr>
                            <tr><td><span class="master-code-chip">F11</span></td><td>Alternar pantalla completa.</td></tr>
                            <tr><td><span class="master-code-chip">Ctrl + S</span></td><td>Guardar ticket en borrador.</td></tr>
                            <tr><td><span class="master-code-chip">Ctrl + D</span></td><td>Abrir borradores, carritos web y cuentas a credito.</td></tr>
                            <tr><td><span class="master-code-chip">Ctrl + Shift + K</span></td><td>Abrir modal y cambiar directo a la pestaña de cuentas a credito.</td></tr>
                            <tr><td><span class="master-code-chip">Ctrl + F</span></td><td>Enfocar buscador de productos.</td></tr>
                            <tr><td><span class="master-code-chip">Ctrl + G</span></td><td>Enfocar campo de codigo de barras/QR.</td></tr>
                            <tr><td><span class="master-code-chip">Ctrl + M</span></td><td>Enfocar monto del pago.</td></tr>
                            <tr><td><span class="master-code-chip">Ctrl + P</span></td><td>Enfocar metodo de pago.</td></tr>
                            <tr><td><span class="master-code-chip">Ctrl + Shift + C</span></td><td>Enfocar busqueda de cliente obligatorio.</td></tr>
                            <tr><td><span class="master-code-chip">Ctrl + Shift + T</span></td><td>Enfocar tipo de documento.</td></tr>
                            <tr><td><span class="master-code-chip">Ctrl + Shift + U</span></td><td>Enfocar sucursal.</td></tr>
                            <tr><td><span class="master-code-chip">Ctrl + Shift + R</span></td><td>Enfocar referencia del pago.</td></tr>
                            <tr><td><span class="master-code-chip">Ctrl + Shift + V</span></td><td>Enfocar metodo del cambio.</td></tr>
                            <tr><td><span class="master-code-chip">Ctrl + Shift + M</span></td><td>Enfocar monto del cambio.</td></tr>
                            <tr><td><span class="master-code-chip">Ctrl + Shift + N</span></td><td>Enfocar referencia del cambio.</td></tr>
                            <tr><td><span class="master-code-chip">Ctrl + I</span></td><td>Abrir imagen del producto enfocado.</td></tr>
                            <tr><td><span class="master-code-chip">Ctrl + H</span></td><td>Mostrar la lista de atajos.</td></tr>
                            <tr><td><span class="master-code-chip">Ctrl + Shift + F</span></td><td>Enfocar selector de categoria.</td></tr>
                            <tr><td><span class="master-code-chip">Ctrl + B</span></td><td>Abrir caja con los metodos configurados para apertura.</td></tr>
                            <tr><td><span class="master-code-chip">Ctrl + Shift + B</span></td><td>Abrir el cierre de caja y el arqueo dinamico por metodo.</td></tr>
                            <tr><td><span class="master-code-chip">Ctrl + Shift + P</span></td><td>Reimprimir la ultima venta emitida en este equipo.</td></tr>
                            <tr><td><span class="master-code-chip">Ctrl + L</span></td><td>Abrir lector por camara.</td></tr>
                            <tr><td><span class="master-code-chip">Ctrl + Shift + L</span></td><td>Abrir modal para enlazar lector remoto.</td></tr>
                            <tr><td><span class="master-code-chip">Ctrl + 1 / 2 / 3</span></td><td>Cambiar vista: iconos grandes, iconos pequenos y lista.</td></tr>
                            <tr><td><span class="master-code-chip">Alt + T</span></td><td>Abrir alertas de tasas y marcar cambios revisados.</td></tr>
                            <tr><td><span class="master-code-chip">Alt + 1 / 2 / 3 / 4</span></td><td>Ir a panel Productos, Cliente, Items o Totales (movil).</td></tr>
                            <tr><td><span class="master-code-chip">Alt + 5</span></td><td>Abrir la ventana compacta de cobro.</td></tr>
                            <tr><td><span class="master-code-chip">Ctrl + Shift + X</span></td><td>Salir del panel POS (pregunta por borrador si hay items).</td></tr>
                            <tr><td><span class="master-code-chip">Boton atras navegador</span></td><td>Solicita guardar borrador o salir sin guardar si hay items.</td></tr>
                            <tr><td><span class="master-code-chip">Enter</span></td><td>Agregar item desde el campo codigo.</td></tr>
                            <tr><td><span class="master-code-chip">Enter en cliente</span></td><td>Seleccionar la primera coincidencia del cliente o abrir su lista.</td></tr>
                            <tr><td><span class="master-code-chip">Enter en pago/cambio</span></td><td>Agregar el movimiento usando los campos enfocados.</td></tr>
                            <tr><td><span class="master-code-chip">Enter en calculadora</span></td><td>Calcular resultado.</td></tr>
                            <tr><td><span class="master-code-chip">Tab / Shift + Tab</span></td><td>Recorrer todos los campos y botones del panel sin usar mouse.</td></tr>
                            <tr><td><span class="master-code-chip">Flechas + Enter</span></td><td>Navegar productos y agregar sin usar mouse.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
