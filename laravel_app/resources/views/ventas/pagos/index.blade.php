@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content')
@php
    $canUsePos = isset($canUsePos) ? (bool) $canUsePos : false;
    $roleNames = collect(is_array($posRoleNames ?? null) ? $posRoleNames : [])
        ->map(static fn ($value): string => trim((string) $value))
        ->filter(static fn (string $value): bool => $value !== '')
        ->values();
    $roleText = $roleNames->isNotEmpty() ? $roleNames->implode(', ') : 'sin rol';
@endphp

<section class="page-hero">
    <div>
        <p class="page-kicker mb-2">Ventas</p>
        <h1 class="page-title mb-2">Cobros y pagos</h1>
        <p class="page-description mb-0">
            Consulta operativa de cobros/cambios y abonos de credito con filtros por sucursal, equipo, caja y metodo.
        </p>
    </div>
</section>

<section
    id="ventas-cobros-app"
    class="products-layout ventas-cobros-page"
    data-is-embed="{{ request()->boolean('embed') ? '1' : '0' }}"
    data-can-use-pos="{{ $canUsePos ? '1' : '0' }}"
    data-is-admin-pos="{{ isset($isAdminPos) && $isAdminPos ? '1' : '0' }}"
    data-options-url="{{ route('ventas.pagos.options') }}"
    data-list-url="{{ route('ventas.pagos.list') }}"
    data-detail-url-template="{{ route('ventas.pagos.detail', ['tab' => '__tab__', 'id' => '__id__']) }}"
    data-export-url="{{ route('ventas.pagos.export') }}"
>
    @if (! $canUsePos)
        <article class="inventory-module-card">
            <p class="inventory-module-kicker">Cobros y pagos</p>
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
        <article class="products-card ventas-cobros-card">
            <div class="products-toolbar ventas-cobros-toolbar">
                <div class="products-toolbar-main ventas-cobros-toolbar-main">
                    <div class="ventas-cobros-tabs" role="tablist" aria-label="Categorias de cobros y pagos">
                    <button type="button" class="btn page-btn-soft js-vcp-tab is-active" data-tab="pagos">
                        <i class="bi bi-cash-stack me-1"></i>
                        Cobros/Cambios
                    </button>
                    <button type="button" class="btn page-btn-soft js-vcp-tab" data-tab="abonos">
                        <i class="bi bi-credit-card-2-back me-1"></i>
                        Abonos credito
                    </button>
                    </div>
                    <div class="ventas-toolbar-action-cluster products-toolbar-actions" role="group" aria-label="Acciones de cobros y pagos">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-vcp-refresh" title="Recargar" aria-label="Recargar">
                            <i class="bi bi-arrow-clockwise"></i>
                        </button>
                        <button type="button" class="btn page-btn-soft btn-icon-only js-vcp-fullscreen" title="Pantalla completa" aria-label="Pantalla completa" aria-pressed="false">
                            <i class="bi bi-arrows-fullscreen"></i>
                        </button>
                        <button type="button" class="btn page-btn-primary btn-icon-only js-vcp-export" title="Exportar CSV" aria-label="Exportar CSV">
                            <i class="bi bi-filetype-csv"></i>
                        </button>
                    </div>
                </div>
            </div>

            <details class="ventas-control-disclosure">
                <summary class="ventas-control-disclosure-summary">
                    <span><i class="bi bi-search" aria-hidden="true"></i> Buscador y filtros</span>
                    <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
                </summary>
                <div class="ventas-control-disclosure-body">
            <div class="ventas-cobros-filters">
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-3 col-lg-2">
                        <label class="form-label mb-1">Sucursal</label>
                        <select class="form-select js-vcp-filter-sucursal">
                            <option value="">Cargando...</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-3 col-lg-2">
                        <label class="form-label mb-1">Equipo</label>
                        <select class="form-select js-vcp-filter-equipo">
                            <option value="">Todos</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-3 col-lg-2">
                        <label class="form-label mb-1">Caja</label>
                        <select class="form-select js-vcp-filter-caja">
                            <option value="">Todas</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-3 col-lg-2">
                        <label class="form-label mb-1">Metodo</label>
                        <select class="form-select js-vcp-filter-metodo">
                            <option value="">Todos</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2 col-lg-1">
                        <label class="form-label mb-1">Moneda</label>
                        <select class="form-select js-vcp-filter-moneda">
                            <option value="">Todas</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2 col-lg-1 js-vcp-type-wrap">
                        <label class="form-label mb-1">Tipo</label>
                        <select class="form-select js-vcp-filter-tipo">
                            <option value="">Todos</option>
                            <option value="pago">Cobro</option>
                            <option value="cambio">Cambio</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2 col-lg-1 d-none js-vcp-state-wrap">
                        <label class="form-label mb-1">Estado</label>
                        <select class="form-select js-vcp-filter-estado">
                            <option value="todos">Todos</option>
                            <option value="vigente">Vigente</option>
                            <option value="pagado">Pagado</option>
                            <option value="anulada">Anulada</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2 col-lg-1">
                        <label class="form-label mb-1">Desde</label>
                        <input type="date" class="form-control js-vcp-filter-desde">
                    </div>
                    <div class="col-6 col-md-2 col-lg-1">
                        <label class="form-label mb-1">Hasta</label>
                        <input type="date" class="form-control js-vcp-filter-hasta">
                    </div>
                    <div class="col-12 col-md-4 col-lg-3">
                        <label class="form-label mb-1">Buscar</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-search"></i></span>
                            <input type="search" class="form-control js-vcp-search" placeholder="Documento, cliente, referencia...">
                        </div>
                    </div>
                </div>
                <small class="text-muted js-vcp-filter-caption">Filtra por la pestana activa.</small>
            </div>

                </div>
            </details>

            <details class="ventas-control-disclosure">
                <summary class="ventas-control-disclosure-summary">
                    <span><i class="bi bi-graph-up-arrow" aria-hidden="true"></i> Resumen y totales</span>
                    <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
                </summary>
                <div class="ventas-control-disclosure-body">
            <div class="products-inline-kpis ventas-cobros-summary js-vcp-summary">
                <article class="products-inline-kpi ventas-cobros-summary-item">
                    <span class="ventas-cobros-summary-icon"><i class="bi bi-list-check"></i></span>
                    <div>
                        <small>Movimientos</small>
                        <strong class="js-vcp-summary-count">0</strong>
                    </div>
                </article>
                <article class="products-inline-kpi ventas-cobros-summary-item js-vcp-summary-main">
                    <span class="ventas-cobros-summary-icon"><i class="bi bi-coin"></i></span>
                    <div class="js-vcp-summary-main-body">
                        <small>Totales</small>
                        <strong class="js-vcp-summary-main-label">Sin datos</strong>
                    </div>
                </article>
            </div>
                </div>
            </details>

            <div class="ventas-cobros-panels">
                <section class="ventas-cobros-panel js-vcp-panel" data-panel="pagos">
                    <div class="products-mobile-cards ventas-cobros-mobile-list js-vcp-payments-mobile"></div>
                    <div class="products-table-wrap ventas-cobros-table-wrap">
                        <table class="table products-table master-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Documento</th>
                                    <th>Cliente</th>
                                    <th>Metodo</th>
                                    <th>Tipo</th>
                                    <th>Monto</th>
                                    <th>Caja/Equipo</th>
                                    <th class="text-end master-actions-col">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="js-vcp-payments-body">
                                <tr><td colspan="8" class="text-center text-muted py-4">Cargando cobros...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="ventas-cobros-panel js-vcp-panel" data-panel="abonos" hidden>
                    <div class="products-mobile-cards ventas-cobros-mobile-list js-vcp-credits-mobile"></div>
                    <div class="products-table-wrap ventas-cobros-table-wrap">
                        <table class="table products-table master-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Factura</th>
                                    <th>Cliente</th>
                                    <th>Estado</th>
                                    <th>Metodo</th>
                                    <th>Monto</th>
                                    <th>Equiv. USD</th>
                                    <th class="text-end master-actions-col">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="js-vcp-credits-body">
                                <tr><td colspan="8" class="text-center text-muted py-4">Cargando abonos...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <div class="master-pagination products-pagination js-vcp-pagination mt-3"></div>
        </article>
    @endif
</section>

<div class="modal fade" id="ventasCobrosDetailModal" tabindex="-1" aria-labelledby="ventasCobrosDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-vcp-detail-title" id="ventasCobrosDetailModalLabel">Detalle</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body js-vcp-detail-body">
                <div class="text-muted">Sin datos para mostrar.</div>
            </div>
        </div>
    </div>
</div>
@endsection
