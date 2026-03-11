@extends('layouts.app')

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
    class="ventas-cobros-page"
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
        <article class="ventas-cobros-card">
            <header class="ventas-cobros-toolbar">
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
                <div class="ventas-cobros-toolbar-actions">
                    <button type="button" class="btn page-btn-soft btn-icon-only js-vcp-refresh" title="Recargar" aria-label="Recargar">
                        <i class="bi bi-arrow-clockwise"></i>
                    </button>
                    <button type="button" class="btn page-btn-primary btn-icon-only js-vcp-export" title="Exportar CSV" aria-label="Exportar CSV">
                        <i class="bi bi-filetype-csv"></i>
                    </button>
                </div>
            </header>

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
                <small class="text-muted js-vcp-filter-caption">Filtra por la pestaña activa.</small>
            </div>

            <div class="ventas-cobros-summary js-vcp-summary">
                <div class="ventas-cobros-summary-item">
                    <span class="ventas-cobros-summary-icon"><i class="bi bi-list-check"></i></span>
                    <div>
                        <small>Movimientos</small>
                        <strong class="js-vcp-summary-count">0</strong>
                    </div>
                </div>
                <div class="ventas-cobros-summary-item js-vcp-summary-main">
                    <span class="ventas-cobros-summary-icon"><i class="bi bi-coin"></i></span>
                    <div class="js-vcp-summary-main-body">
                        <small>Totales</small>
                        <strong class="js-vcp-summary-main-label">Sin datos</strong>
                    </div>
                </div>
            </div>

            <div class="ventas-cobros-panels">
                <section class="ventas-cobros-panel js-vcp-panel" data-panel="pagos">
                    <div class="ventas-cobros-table-wrap">
                        <table class="table master-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Documento</th>
                                    <th>Cliente</th>
                                    <th>Metodo</th>
                                    <th>Tipo</th>
                                    <th>Monto</th>
                                    <th>Caja/Equipo</th>
                                    <th class="text-end">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="js-vcp-payments-body">
                                <tr><td colspan="8" class="text-center text-muted py-4">Cargando cobros...</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="ventas-cobros-mobile-list js-vcp-payments-mobile"></div>
                </section>

                <section class="ventas-cobros-panel js-vcp-panel" data-panel="abonos" hidden>
                    <div class="ventas-cobros-table-wrap">
                        <table class="table master-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Factura</th>
                                    <th>Cliente</th>
                                    <th>Estado</th>
                                    <th>Metodo</th>
                                    <th>Monto</th>
                                    <th>Equiv. USD</th>
                                    <th class="text-end">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="js-vcp-credits-body">
                                <tr><td colspan="8" class="text-center text-muted py-4">Cargando abonos...</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="ventas-cobros-mobile-list js-vcp-credits-mobile"></div>
                </section>
            </div>

            <footer class="ventas-cobros-pagination js-vcp-pagination">
                <button type="button" class="btn page-btn-soft btn-icon-only js-vcp-page-prev" title="Pagina anterior" aria-label="Pagina anterior">
                    <i class="bi bi-chevron-left"></i>
                </button>
                <span class="js-vcp-page-label">Pagina 1 de 1</span>
                <button type="button" class="btn page-btn-soft btn-icon-only js-vcp-page-next" title="Pagina siguiente" aria-label="Pagina siguiente">
                    <i class="bi bi-chevron-right"></i>
                </button>
            </footer>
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

