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
        <h1 class="page-title mb-2">Historial cierre Z</h1>
        <p class="page-description mb-0">
            Consulta cierres finalizados, revisa detalle operativo y reimprime tickets/reporte desde el historial.
        </p>
    </div>
</section>

<section
    id="ventas-cierre-z-app"
    class="products-layout ventas-cierre-z-page"
    data-is-embed="{{ request()->boolean('embed') ? '1' : '0' }}"
    data-can-use-pos="{{ $canUsePos ? '1' : '0' }}"
    data-is-admin-pos="{{ isset($isAdminPos) && $isAdminPos ? '1' : '0' }}"
    data-options-url="{{ route('ventas.cierre-z.options') }}"
    data-list-url="{{ route('ventas.cierre-z.list') }}"
    data-show-url-template="{{ route('ventas.cierre-z.show', ['sesion' => '__id__']) }}"
    data-reprint-url-template="{{ route('ventas.cierre-z.reprint', ['sesion' => '__id__']) }}"
    data-ticket-url-template="{{ route('ventas.cierre-z.ticket', ['sesion' => '__id__']) }}"
    data-report-url-template="{{ route('ventas.cierre-z.report', ['sesion' => '__id__']) }}"
    data-export-url="{{ route('ventas.cierre-z.export') }}"
>
    @if (! $canUsePos)
        <article class="inventory-module-card">
            <p class="inventory-module-kicker">Historial cierre Z</p>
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
        <article class="products-card ventas-cierre-z-card">
            <div class="products-toolbar ventas-cierre-z-toolbar">
                <div class="products-toolbar-main ventas-cierre-z-toolbar-main">
                    <div class="ventas-cierre-z-toolbar-copy">
                        <h2 class="h6 mb-1">Sesiones de cierre registradas</h2>
                    </div>
                    <div class="ventas-toolbar-action-cluster products-toolbar-actions" role="group" aria-label="Acciones de cierre Z">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-vcz-refresh" title="Recargar" aria-label="Recargar">
                            <i class="bi bi-arrow-clockwise"></i>
                        </button>
                        <button type="button" class="btn page-btn-soft btn-icon-only js-vcz-fullscreen" title="Pantalla completa" aria-label="Pantalla completa" aria-pressed="false">
                            <i class="bi bi-arrows-fullscreen"></i>
                        </button>
                        <button type="button" class="btn page-btn-primary btn-icon-only js-vcz-export" title="Exportar CSV" aria-label="Exportar CSV">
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
            <div class="ventas-cierre-z-filters">
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-3 col-lg-2">
                        <label class="form-label mb-1">Sucursal</label>
                        <select class="form-select js-vcz-filter-sucursal">
                            <option value="">Cargando...</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-3 col-lg-2">
                        <label class="form-label mb-1">Equipo</label>
                        <select class="form-select js-vcz-filter-equipo">
                            <option value="">Todos</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-3 col-lg-2">
                        <label class="form-label mb-1">Usuario cierre</label>
                        <select class="form-select js-vcz-filter-usuario">
                            <option value="">Todos</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2 col-lg-1">
                        <label class="form-label mb-1">Estado</label>
                        <select class="form-select js-vcz-filter-estado">
                            <option value="cerrada">Cerradas</option>
                            <option value="abierta">Abiertas</option>
                            <option value="todas">Todas</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2 col-lg-1">
                        <label class="form-label mb-1">Desde</label>
                        <input type="date" class="form-control js-vcz-filter-desde">
                    </div>
                    <div class="col-6 col-md-2 col-lg-1">
                        <label class="form-label mb-1">Hasta</label>
                        <input type="date" class="form-control js-vcz-filter-hasta">
                    </div>
                    <div class="col-12 col-md-5 col-lg-3">
                        <label class="form-label mb-1">Buscar</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-search"></i></span>
                            <input type="search" class="form-control js-vcz-search" placeholder="Z, caja, usuario, observacion...">
                        </div>
                    </div>
                </div>
            </div>
                </div>
            </details>

            <details class="ventas-control-disclosure">
                <summary class="ventas-control-disclosure-summary">
                    <span><i class="bi bi-graph-up-arrow" aria-hidden="true"></i> Resumen de cierres</span>
                    <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
                </summary>
                <div class="ventas-control-disclosure-body">
            <div class="products-inline-kpis ventas-cierre-z-summary js-vcz-summary">
                <article class="products-inline-kpi ventas-cierre-z-summary-item">
                    <span class="ventas-cierre-z-summary-icon"><i class="bi bi-safe2"></i></span>
                    <div>
                        <small>Cierres</small>
                        <strong class="js-vcz-summary-count">0</strong>
                    </div>
                </article>
                <article class="products-inline-kpi ventas-cierre-z-summary-item">
                    <span class="ventas-cierre-z-summary-icon"><i class="bi bi-cash-coin"></i></span>
                    <div>
                        <small>Neto total</small>
                        <strong class="js-vcz-summary-neto">0,00</strong>
                    </div>
                </article>
                <article class="products-inline-kpi ventas-cierre-z-summary-item">
                    <span class="ventas-cierre-z-summary-icon"><i class="bi bi-arrow-left-right"></i></span>
                    <div>
                        <small>Diferencia total</small>
                        <strong class="js-vcz-summary-diff">0,00</strong>
                    </div>
                </article>
            </div>
                </div>
            </details>

            <div class="products-mobile-cards ventas-cierre-z-mobile-list js-vcz-mobile-list"></div>

            <div class="products-table-wrap ventas-cierre-z-table-wrap">
                <table class="table products-table master-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Z</th>
                            <th>Estado</th>
                            <th>Sucursal / Equipo</th>
                            <th>Usuario cierre</th>
                            <th>Cierre</th>
                            <th>Neto VES</th>
                            <th>Diferencia VES</th>
                            <th class="text-end master-actions-col">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="js-vcz-table-body">
                        <tr><td colspan="8" class="text-center text-muted py-4">Cargando cierres Z...</td></tr>
                    </tbody>
                </table>
            </div>

            <div class="master-pagination products-pagination js-vcz-pagination mt-3"></div>
        </article>
    @endif
</section>

<div class="modal fade" id="ventasCierreZDetailModal" tabindex="-1" aria-labelledby="ventasCierreZDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-vcz-detail-title" id="ventasCierreZDetailModalLabel">Detalle cierre Z</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="ventas-cierre-z-detail-tabs mb-3" role="tablist" aria-label="Secciones detalle cierre Z">
                    <button type="button" class="btn page-btn-soft js-vcz-detail-tab is-active" data-section="general">General</button>
                    <button type="button" class="btn page-btn-soft js-vcz-detail-tab" data-section="metodos">Totales por medio</button>
                    <button type="button" class="btn page-btn-soft js-vcz-detail-tab" data-section="arqueo">Arqueo</button>
                    <button type="button" class="btn page-btn-soft js-vcz-detail-tab" data-section="facturas">Facturas</button>
                </div>

                <section class="js-vcz-detail-section" data-section="general">
                    <div class="js-vcz-detail-general">Sin datos para mostrar.</div>
                </section>
                <section class="js-vcz-detail-section" data-section="metodos" hidden>
                    <div class="js-vcz-detail-metodos">Sin datos para mostrar.</div>
                </section>
                <section class="js-vcz-detail-section" data-section="arqueo" hidden>
                    <div class="js-vcz-detail-arqueo">Sin datos para mostrar.</div>
                </section>
                <section class="js-vcz-detail-section" data-section="facturas" hidden>
                    <div class="js-vcz-detail-facturas">Sin datos para mostrar.</div>
                </section>
            </div>
        </div>
    </div>
</div>
@endsection
