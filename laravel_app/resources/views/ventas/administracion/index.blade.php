@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content')
@php
    $canUsePos = isset($canUsePos) ? (bool) $canUsePos : false;
    $roleNames = collect(is_array($posRoleNames ?? null) ? $posRoleNames : [])
        ->map(static fn ($value): string => trim((string) $value))
        ->filter(static fn (string $value): bool => $value !== '')
        ->values();
    $roleText = $roleNames->isNotEmpty() ? $roleNames->implode(', ') : 'sin rol';
    $activeTab = in_array((string) request()->query('tab', 'borradores'), ['borradores', 'carritos', 'creditos'], true)
        ? (string) request()->query('tab', 'borradores')
        : 'borradores';
@endphp

<section class="page-hero">
    <div>
        <p class="page-kicker mb-2">Ventas</p>
        <h1 class="page-title mb-2">Administracion POS</h1>
        <p class="page-description mb-0">
            Gestiona borradores, carritos web y cuentas a credito de la sucursal activa desde una vista operativa unica.
        </p>
    </div>
</section>

<section
    id="ventas-admin-app"
    class="products-layout ventas-admin-page"
    data-is-embed="{{ request()->boolean('embed') ? '1' : '0' }}"
    data-can-use-pos="{{ $canUsePos ? '1' : '0' }}"
    data-is-admin-pos="{{ isset($isAdminPos) && $isAdminPos ? '1' : '0' }}"
    data-branch-id="{{ isset($branchId) && $branchId ? (int) $branchId : '' }}"
    data-equipo-id="{{ isset($equipoId) && $equipoId ? (int) $equipoId : '' }}"
    data-usd-rate="{{ isset($usdRateVes) && $usdRateVes ? number_format((float) $usdRateVes, 2, '.', '') : '' }}"
    data-default-tab="{{ $activeTab }}"
    data-draft-list-url="{{ route('ventas.admin.drafts.list') }}"
    data-draft-show-url-template="{{ route('ventas.admin.drafts.show', ['venta' => '__id__']) }}"
    data-draft-transfer-url-template="{{ route('ventas.admin.drafts.transfer', ['venta' => '__id__']) }}"
    data-draft-delete-url-template="{{ route('ventas.admin.drafts.secure-delete', ['venta' => '__id__']) }}"
    data-web-cart-list-url="{{ route('ventas.carritos-web.list') }}"
    data-web-cart-show-url-template="{{ route('ventas.carritos-web.show', ['carrito' => '__id__']) }}"
    data-web-cart-delivery-options-url-template="{{ route('ventas.carritos-web.delivery-options', ['carrito' => '__id__']) }}"
    data-web-cart-delivery-assign-url-template="{{ route('ventas.carritos-web.delivery-assign', ['carrito' => '__id__']) }}"
    data-web-cart-delete-url-template="{{ route('ventas.carritos-web.secure-delete', ['carrito' => '__id__']) }}"
    data-cash-status-url="{{ route('ventas.panel.cash.status') }}"
    data-credit-list-url="{{ route('ventas.creditos.list') }}"
    data-credit-show-url-template="{{ route('ventas.creditos.show', ['credito' => '__id__']) }}"
    data-credit-cancel-url-template="{{ route('ventas.creditos.secure-cancel', ['credito' => '__id__']) }}"
    data-credit-delete-url-template="{{ route('ventas.creditos.secure-delete', ['credito' => '__id__']) }}"
>
    @if (! $canUsePos)
        <article class="inventory-module-card">
            <p class="inventory-module-kicker">Administracion POS</p>
            <div class="inventory-module-head">
                <span class="inventory-module-icon"><i class="bi bi-shield-lock"></i></span>
                <div class="inventory-module-copy">
                    <h2 class="inventory-module-title">Acceso restringido</h2>
                    <p class="inventory-module-description mb-0">
                        Este submodulo solo esta disponible para roles POS. Rol actual: <strong>{{ $roleText }}</strong>.
                    </p>
                </div>
            </div>
        </article>
    @else
        <article class="products-card ventas-admin-card">
            <div class="products-toolbar ventas-admin-toolbar">
                <div class="products-toolbar-main ventas-admin-toolbar-main">
                    <div class="ventas-admin-tabs" role="tablist" aria-label="Categorias administracion POS">
                    <button type="button" class="btn page-btn-soft js-va-tab" data-tab="borradores">
                        <i class="bi bi-journal-check me-1"></i>
                        Borradores
                    </button>
                    <button type="button" class="btn page-btn-soft js-va-tab" data-tab="carritos">
                        <i class="bi bi-cart3 me-1"></i>
                        Carritos
                    </button>
                    <button type="button" class="btn page-btn-soft js-va-tab" data-tab="creditos">
                        <i class="bi bi-cash-coin me-1"></i>
                        Creditos
                    </button>
                    </div>
                    <div class="ventas-toolbar-action-cluster products-toolbar-actions" role="group" aria-label="Acciones de administracion POS">
                    <button type="button" class="btn page-btn-soft btn-icon-only js-va-refresh" title="Recargar" aria-label="Recargar">
                        <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn page-btn-soft btn-icon-only js-va-fullscreen" title="Pantalla completa" aria-label="Pantalla completa" aria-pressed="false">
                        <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                    </button>
                    </div>
                </div>
            </div>
            <details class="ventas-control-disclosure ventas-admin-search-disclosure">
                <summary class="ventas-control-disclosure-summary">
                    <span><i class="bi bi-search" aria-hidden="true"></i> Buscador</span>
                    <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
                </summary>
                <div class="ventas-control-disclosure-body">
                    <div class="ventas-admin-search-wrap">
                        <div class="ventas-admin-search-row">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-search"></i></span>
                                <input type="search" class="form-control js-va-search" placeholder="Buscar en la pestana activa...">
                            </div>
                        </div>
                        <small class="text-muted js-va-search-caption">Buscador por pestana activa.</small>
                    </div>
                </div>
            </details>

            <div class="ventas-admin-panels">
                <section class="ventas-admin-panel js-va-panel" data-panel="borradores">
                    <div class="products-mobile-cards ventas-admin-mobile-list js-va-drafts-mobile-list"></div>
                    <div class="products-table-wrap ventas-admin-table-wrap">
                        <table class="table products-table master-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Documento</th>
                                    <th>Cliente</th>
                                    <th>Total</th>
                                    <th>Fecha</th>
                                    <th>Caja duena</th>
                                    <th>Abierto en caja</th>
                                    <th class="text-end master-actions-col">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="js-va-drafts-table-body">
                                <tr><td colspan="7" class="text-center text-muted py-4">Cargando borradores...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="ventas-admin-panel js-va-panel" data-panel="carritos" hidden>
                    <div class="products-mobile-cards ventas-admin-mobile-list js-va-carts-mobile-list"></div>
                    <div class="products-table-wrap ventas-admin-table-wrap">
                        <table class="table products-table master-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Cliente</th>
                                    <th>Items</th>
                                    <th>Total</th>
                                    <th>Estado</th>
                                    <th>Abierto en caja</th>
                                    <th>Actualizado</th>
                                    <th class="text-end master-actions-col">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="js-va-carts-table-body">
                                <tr><td colspan="7" class="text-center text-muted py-4">Cargando carritos web...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="ventas-admin-panel js-va-panel" data-panel="creditos" hidden>
                    <div class="products-mobile-cards ventas-admin-mobile-list js-va-credits-mobile-list"></div>
                    <div class="products-table-wrap ventas-admin-table-wrap">
                        <table class="table products-table master-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Factura</th>
                                    <th>Cliente</th>
                                    <th>Estado</th>
                                    <th>Total USD</th>
                                    <th>Saldo USD</th>
                                    <th>Abierto en caja</th>
                                    <th class="text-end master-actions-col">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="js-va-credits-table-body">
                                <tr><td colspan="7" class="text-center text-muted py-4">Cargando creditos...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
            <div class="master-pagination products-pagination js-va-pagination mt-3"></div>
        </article>
    @endif
</section>

<div class="modal fade" id="ventasAdminDetailModal" tabindex="-1" aria-labelledby="ventasAdminDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
        <div class="modal-content ventas-admin-detail-modal">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-va-detail-title" id="ventasAdminDetailModalLabel">Detalle</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body js-va-detail-body">
                <div class="text-muted">Sin datos para mostrar.</div>
            </div>
        </div>
    </div>
</div>
@endsection
