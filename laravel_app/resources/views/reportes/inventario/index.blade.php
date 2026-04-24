@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content_class', 'reportes-inventario-embed-content')

@section('content')
@unless (request()->boolean('embed'))
<section class="page-hero">
    <div>
        <p class="page-kicker mb-2">Reportes</p>
        <h1 class="page-title mb-2">Inventario 360</h1>
        <p class="page-description mb-0">
            Controla existencias, valor por moneda, alertas de reposicion y movimientos con salida PDF profesional.
        </p>
    </div>
</section>
@endunless

<section
    id="reportes-inventario-app"
    class="products-layout reportes-ventas-page reportes-inventario-page"
    data-is-embed="{{ request()->boolean('embed') ? '1' : '0' }}"
    data-options-url="{{ route('reportes.inventario.options') }}"
    data-dashboard-url="{{ route('reportes.inventario.dashboard') }}"
    data-list-url="{{ route('reportes.inventario.list') }}"
    data-preview-url="{{ route('reportes.inventario.preview') }}"
    data-pdf-url="{{ route('reportes.inventario.pdf') }}"
>
    <article class="products-card reportes-ventas-card reportes-inventario-card">
        <div class="products-toolbar reportes-ventas-toolbar reportes-inventario-toolbar">
            <div class="products-toolbar-main">
                <div class="inventory-toolbar-copy">
                    <span class="page-kicker mb-1">Reportes</span>
                    <strong>Inventario 360</strong>
                </div>
                <div class="ventas-toolbar-action-cluster products-toolbar-actions" role="group" aria-label="Acciones del reporte de inventario">
                    <button type="button" class="btn page-btn-soft btn-icon-only js-reportes-inventario-refresh" title="Actualizar reporte" aria-label="Actualizar reporte">
                        <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn page-btn-soft btn-icon-only js-reportes-inventario-fullscreen" title="Pantalla completa" aria-label="Pantalla completa" aria-pressed="false">
                        <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn page-btn-primary btn-icon-only js-reportes-inventario-preview" title="Vista previa PDF" aria-label="Vista previa PDF">
                        <i class="bi bi-file-earmark-richtext" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn page-btn-primary btn-icon-only js-reportes-inventario-download" title="Descargar PDF" aria-label="Descargar PDF">
                        <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>

        <details class="ventas-control-disclosure inventory-control-disclosure">
            <summary class="ventas-control-disclosure-summary">
                <span><i class="bi bi-search" aria-hidden="true"></i> Busqueda</span>
                <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
            </summary>
            <div class="ventas-control-disclosure-body">
                <div class="reportes-ventas-filters reportes-inventario-filters">
                    <div class="products-search-shell">
                        <div class="products-search-input-wrap">
                            <input type="search" class="form-control products-search js-reportes-inventario-search" placeholder="Buscar por SKU, producto, almacen, sucursal o categoria..." maxlength="120">
                            <button type="button" class="btn page-btn-soft btn-icon-only products-search-scan-btn js-reportes-inventario-search-scanner" title="Escanear para buscar" aria-label="Escanear para buscar" aria-hidden="true" disabled>
                                <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div class="row g-2 mt-1">
                        <div class="col-12 col-md-4 col-xl-3">
                            <label class="form-label mb-1">Sucursal</label>
                            <select class="form-select js-reportes-inventario-branch">
                                <option value="">Cargando...</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-4 col-xl-3">
                            <label class="form-label mb-1">Almacen</label>
                            <select class="form-select js-reportes-inventario-warehouse">
                                <option value="">Todos</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-4 col-xl-2">
                            <label class="form-label mb-1">Desde mov.</label>
                            <input type="date" class="form-control js-reportes-inventario-from">
                        </div>
                        <div class="col-6 col-md-4 col-xl-2">
                            <label class="form-label mb-1">Hasta mov.</label>
                            <input type="date" class="form-control js-reportes-inventario-to">
                        </div>
                        <div class="col-6 col-md-4 col-xl-2">
                            <label class="form-label mb-1">Categoria</label>
                            <select class="form-select js-reportes-inventario-category">
                                <option value="">Todas</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-4 col-xl-2">
                            <label class="form-label mb-1">Estado</label>
                            <select class="form-select js-reportes-inventario-state">
                                <option value="">Todos</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-4 col-xl-2">
                            <label class="form-label mb-1">Moneda</label>
                            <select class="form-select js-reportes-inventario-currency">
                                <option value="">Todas</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-4 col-xl-1 d-grid">
                            <label class="form-label mb-1 opacity-0">Aplicar</label>
                            <button type="button" class="btn page-btn-primary js-reportes-inventario-apply" title="Aplicar filtros" aria-label="Aplicar filtros">
                                <i class="bi bi-funnel-fill" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </details>

        <details class="ventas-control-disclosure inventory-control-disclosure reportes-inventario-summary-disclosure">
            <summary class="ventas-control-disclosure-summary">
                <span><i class="bi bi-clipboard-data" aria-hidden="true"></i> Resumen</span>
                <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
            </summary>
            <div class="ventas-control-disclosure-body">
                <div class="products-inline-kpis reportes-ventas-summary reportes-inventario-summary" aria-label="Resumen del reporte de inventario">
                    <article class="products-inline-kpi reportes-ventas-summary-item">
                        <span class="products-inline-kpi-label">Registros visibles</span>
                        <strong class="products-inline-kpi-value js-reportes-inventario-kpi-items">0</strong>
                        <small class="reportes-ventas-summary-note">Incluye faltantes sin fila de stock</small>
                    </article>
                    <article class="products-inline-kpi reportes-ventas-summary-item">
                        <span class="products-inline-kpi-label">Valor por moneda</span>
                        <strong class="products-inline-kpi-value js-reportes-inventario-kpi-value">0,00</strong>
                        <small class="reportes-ventas-summary-note">Sin conversion forzada</small>
                    </article>
                    <article class="products-inline-kpi reportes-ventas-summary-item">
                        <span class="products-inline-kpi-label">Unidades stock</span>
                        <strong class="products-inline-kpi-value js-reportes-inventario-kpi-qty">0</strong>
                        <small class="reportes-ventas-summary-note">Existencia filtrada</small>
                    </article>
                    <article class="products-inline-kpi reportes-ventas-summary-item">
                        <span class="products-inline-kpi-label">Alertas</span>
                        <strong class="products-inline-kpi-value js-reportes-inventario-kpi-alerts">0</strong>
                        <small class="reportes-ventas-summary-note js-reportes-inventario-kpi-alert-note">Agotados + bajo minimo</small>
                    </article>
                    <article class="products-inline-kpi reportes-ventas-summary-item">
                        <span class="products-inline-kpi-label">Movimientos</span>
                        <strong class="products-inline-kpi-value js-reportes-inventario-kpi-movements">0</strong>
                        <small class="reportes-ventas-summary-note js-reportes-inventario-kpi-movement-note">Periodo</small>
                    </article>
                </div>
            </div>
        </details>

        <div class="reportes-ventas-insights reportes-inventario-insights js-reportes-inventario-insights" aria-label="Insights de inventario">
            <article class="reportes-ventas-insight-card">
                <small>Insight</small>
                <strong>Cargando analitica...</strong>
                <p class="mb-0">Preparando lectura de stock y movimientos.</p>
            </article>
        </div>

        <div class="reportes-ventas-dashboard-grid reportes-inventario-dashboard-grid">
            <section class="reportes-ventas-panel reportes-ventas-chart-card reportes-inventario-panel">
                <div class="reportes-ventas-panel-head">
                    <div>
                        <p class="page-kicker mb-1">Movimiento</p>
                        <h2 class="h6 mb-1">Neto diario</h2>
                    </div>
                    <span class="reportes-ventas-panel-note">Toca una fecha</span>
                </div>
                <div class="reportes-ventas-chart js-reportes-inventario-chart" data-chart="daily"></div>
                <div class="reportes-inventario-chart-detail js-reportes-inventario-chart-detail" data-chart-detail="daily"></div>
            </section>

            <section class="reportes-ventas-panel reportes-ventas-chart-card reportes-inventario-panel">
                <div class="reportes-ventas-panel-head">
                    <div>
                        <p class="page-kicker mb-1">Cobertura</p>
                        <h2 class="h6 mb-1">Stock por sucursal</h2>
                    </div>
                    <span class="reportes-ventas-panel-note">Toca una barra</span>
                </div>
                <div class="reportes-ventas-chart js-reportes-inventario-chart" data-chart="branches"></div>
                <div class="reportes-inventario-chart-detail js-reportes-inventario-chart-detail" data-chart-detail="branches"></div>
            </section>

            <section class="reportes-ventas-panel reportes-ventas-chart-card reportes-inventario-panel">
                <div class="reportes-ventas-panel-head">
                    <div>
                        <p class="page-kicker mb-1">Estado</p>
                        <h2 class="h6 mb-1">Estado operativo del stock</h2>
                    </div>
                    <span class="reportes-ventas-panel-note">Disponible / critico</span>
                </div>
                <div class="reportes-ventas-chart js-reportes-inventario-chart" data-chart="states"></div>
                <div class="reportes-inventario-chart-detail js-reportes-inventario-chart-detail" data-chart-detail="states"></div>
            </section>

            <section class="reportes-ventas-panel reportes-ventas-ranking-card reportes-inventario-panel">
                <div class="reportes-ventas-panel-head">
                    <div>
                        <p class="page-kicker mb-1">Ranking</p>
                        <h2 class="h6 mb-1">Reposicion urgente</h2>
                    </div>
                    <span class="reportes-ventas-panel-note">Agotados o bajo minimo</span>
                </div>
                <div class="reportes-ventas-ranking-list js-reportes-inventario-ranking-critical"></div>
            </section>

            <section class="reportes-ventas-panel reportes-ventas-ranking-card reportes-inventario-panel">
                <div class="reportes-ventas-panel-head">
                    <div>
                        <p class="page-kicker mb-1">Valor</p>
                        <h2 class="h6 mb-1">Top inventario</h2>
                    </div>
                    <span class="reportes-ventas-panel-note">Por moneda</span>
                </div>
                <div class="reportes-ventas-ranking-list js-reportes-inventario-ranking-value"></div>
            </section>
        </div>

        <div class="reportes-list-shell reportes-inventario-list-shell js-reportes-inventario-list-shell">
            <div class="reportes-list-shell-actions">
                <button type="button" class="btn page-btn-soft btn-icon-only reportes-list-fullscreen-btn js-reportes-inventario-list-fullscreen" title="Expandir listado" aria-label="Expandir listado" aria-pressed="false">
                    <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                </button>
            </div>

            <div class="products-mobile-cards reportes-ventas-mobile-list reportes-inventario-mobile-list js-reportes-inventario-mobile-list"></div>

            <div class="products-table-wrap reportes-ventas-table-wrap reportes-inventario-table-wrap">
                <div class="table-responsive">
                    <table class="table products-table reportes-ventas-table reportes-inventario-table mb-0">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>SKU</th>
                                <th>Categoria</th>
                                <th>Sucursal</th>
                                <th>Almacen</th>
                                <th>Estado</th>
                                <th>Cantidad</th>
                                <th>Costo prom.</th>
                                <th>Valor</th>
                                <th>Actualizado</th>
                            </tr>
                        </thead>
                        <tbody class="js-reportes-inventario-tbody">
                            <tr>
                                <td colspan="10" class="py-4 text-muted">Cargando reporte de inventario...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="master-pagination products-pagination js-reportes-inventario-pagination mt-3"></div>
        </div>
    </article>
</section>

<div class="modal fade" id="reportesInventarioScannerModal" tabindex="-1" aria-labelledby="reportesInventarioScannerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="reportesInventarioScannerModalLabel">Escanear codigo para buscar</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="product-scanner-video-wrap">
                    <video class="js-reportes-inventario-scanner-video" playsinline muted></video>
                </div>
                <div class="row g-2 mt-2">
                    <div class="col-12 col-md-7">
                        <label for="reportes_inventario_scanner_camera" class="form-label mb-1">Camara</label>
                        <select id="reportes_inventario_scanner_camera" class="form-select js-reportes-inventario-scanner-camera"></select>
                    </div>
                    <div class="col-6 col-md-2 d-grid">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-reportes-inventario-scanner-start" title="Iniciar escaneo" aria-label="Iniciar escaneo">
                            <i class="bi bi-play-fill" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="col-6 col-md-2 d-grid">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-reportes-inventario-scanner-stop" title="Detener escaneo" aria-label="Detener escaneo">
                            <i class="bi bi-stop-fill" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="mt-3">
                    <label for="reportes_inventario_scanner_file" class="form-label">Escanear desde imagen</label>
                    <input type="file" id="reportes_inventario_scanner_file" class="form-control js-reportes-inventario-scanner-file" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp" capture="environment">
                </div>
                <p class="reportes-ventas-scanner-status js-reportes-inventario-scanner-status mt-3 mb-0">
                    Preparando lector de codigos...
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
