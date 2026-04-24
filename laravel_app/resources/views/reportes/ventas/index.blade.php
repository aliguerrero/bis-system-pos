@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content_class', 'reportes-ventas-embed-content')

@section('content')
@unless (request()->boolean('embed'))
<section class="page-hero">
    <div>
        <p class="page-kicker mb-2">Reportes</p>
        <h1 class="page-title mb-2">Ventas 360</h1>
        <p class="page-description mb-0">
            Consolida la operacion comercial con analitica visual, detalle exportable y reporte A4 profesional.
        </p>
    </div>
</section>
@endunless

<section
    id="reportes-ventas-app"
    class="products-layout reportes-ventas-page"
    data-is-embed="{{ request()->boolean('embed') ? '1' : '0' }}"
    data-options-url="{{ route('reportes.ventas.options') }}"
    data-dashboard-url="{{ route('reportes.ventas.dashboard') }}"
    data-list-url="{{ route('reportes.ventas.list') }}"
    data-preview-url="{{ route('reportes.ventas.preview') }}"
    data-pdf-url="{{ route('reportes.ventas.pdf') }}"
>
    <article class="products-card reportes-ventas-card">
        <div class="products-toolbar reportes-ventas-toolbar">
            <div class="products-toolbar-main">
                <div class="inventory-toolbar-copy">
                    <span class="page-kicker mb-1">Reportes</span>
                    <strong>Ventas 360</strong>
                </div>
                <div class="ventas-toolbar-action-cluster products-toolbar-actions" role="group" aria-label="Acciones del reporte de ventas">
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only js-reportes-ventas-refresh"
                        title="Actualizar reporte"
                        aria-label="Actualizar reporte"
                    >
                        <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only js-reportes-ventas-fullscreen"
                        title="Pantalla completa"
                        aria-label="Pantalla completa"
                        aria-pressed="false"
                    >
                        <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="btn page-btn-primary btn-icon-only js-reportes-ventas-preview"
                        title="Vista previa PDF"
                        aria-label="Vista previa PDF"
                    >
                        <i class="bi bi-file-earmark-richtext" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="btn page-btn-primary btn-icon-only js-reportes-ventas-download"
                        title="Descargar PDF"
                        aria-label="Descargar PDF"
                    >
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
                <div class="reportes-ventas-filters">
                    <div class="products-search-shell">
                        <div class="products-search-input-wrap">
                            <input
                                type="search"
                                class="form-control products-search js-reportes-ventas-search"
                                placeholder="Buscar por documento, cliente, sucursal o texto libre..."
                                maxlength="120"
                            >
                            <button
                                type="button"
                                class="btn page-btn-soft btn-icon-only products-search-scan-btn js-reportes-ventas-search-scanner"
                                title="Escanear para buscar"
                                aria-label="Escanear para buscar"
                                aria-hidden="true"
                                disabled
                            >
                                <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div class="row g-2 mt-1">
                        <div class="col-12 col-md-4 col-xl-3">
                            <label class="form-label mb-1">Sucursal</label>
                            <select class="form-select js-reportes-ventas-branch">
                                <option value="">Cargando...</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-4 col-xl-2">
                            <label class="form-label mb-1">Desde</label>
                            <input type="date" class="form-control js-reportes-ventas-from">
                        </div>
                        <div class="col-6 col-md-4 col-xl-2">
                            <label class="form-label mb-1">Hasta</label>
                            <input type="date" class="form-control js-reportes-ventas-to">
                        </div>
                        <div class="col-6 col-md-4 col-xl-2">
                            <label class="form-label mb-1">Documento</label>
                            <select class="form-select js-reportes-ventas-document">
                                <option value="">Todos</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-4 col-xl-2">
                            <label class="form-label mb-1">Moneda</label>
                            <select class="form-select js-reportes-ventas-currency">
                                <option value="">Todas</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-4 col-xl-1 d-grid">
                            <label class="form-label mb-1 opacity-0">Aplicar</label>
                            <button
                                type="button"
                                class="btn page-btn-primary js-reportes-ventas-apply"
                                title="Aplicar filtros"
                                aria-label="Aplicar filtros"
                            >
                                <i class="bi bi-funnel-fill" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </details>

        <details class="ventas-control-disclosure inventory-control-disclosure reportes-ventas-summary-disclosure">
            <summary class="ventas-control-disclosure-summary">
                <span><i class="bi bi-clipboard-data" aria-hidden="true"></i> Resumen</span>
                <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
            </summary>
            <div class="ventas-control-disclosure-body">
                <div class="products-inline-kpis reportes-ventas-summary" aria-label="Resumen del reporte de ventas">
                    <article class="products-inline-kpi reportes-ventas-summary-item">
                        <span class="products-inline-kpi-label">Ventas emitidas</span>
                        <strong class="products-inline-kpi-value js-reportes-kpi-sales">0</strong>
                        <small class="reportes-ventas-summary-note">Tickets del periodo</small>
                    </article>
                    <article class="products-inline-kpi reportes-ventas-summary-item">
                        <span class="products-inline-kpi-label">Total comparable</span>
                        <strong class="products-inline-kpi-value js-reportes-kpi-total">0,00</strong>
                        <small class="reportes-ventas-summary-note js-reportes-kpi-total-caption">Monto comparable</small>
                    </article>
                    <article class="products-inline-kpi reportes-ventas-summary-item">
                        <span class="products-inline-kpi-label">Ticket promedio</span>
                        <strong class="products-inline-kpi-value js-reportes-kpi-average">0,00</strong>
                        <small class="reportes-ventas-summary-note js-reportes-kpi-average-caption">Promedio del periodo</small>
                    </article>
                    <article class="products-inline-kpi reportes-ventas-summary-item">
                        <span class="products-inline-kpi-label">Clientes unicos</span>
                        <strong class="products-inline-kpi-value js-reportes-kpi-customers">0</strong>
                        <small class="reportes-ventas-summary-note">Base atendida</small>
                    </article>
                    <article class="products-inline-kpi reportes-ventas-summary-item">
                        <span class="products-inline-kpi-label">Unidades vendidas</span>
                        <strong class="products-inline-kpi-value js-reportes-kpi-units">0,00</strong>
                        <small class="reportes-ventas-summary-note">Cantidad total</small>
                    </article>
                </div>
            </div>
        </details>

        <div class="reportes-ventas-insights js-reportes-ventas-insights" aria-label="Insights comerciales">
            <article class="reportes-ventas-insight-card">
                <small>Insight</small>
                <strong>Cargando analitica...</strong>
                <p class="mb-0">Preparando lectura ejecutiva del periodo.</p>
            </article>
        </div>

        <div class="reportes-ventas-dashboard-grid">
            <section class="reportes-ventas-panel reportes-ventas-chart-card">
                <div class="reportes-ventas-panel-head">
                    <div>
                        <p class="page-kicker mb-1">Tendencia</p>
                        <h2 class="h6 mb-1">Evolucion diaria</h2>
                    </div>
                    <span class="reportes-ventas-panel-note js-reportes-chart-note-daily">Monto</span>
                </div>
                <div class="reportes-ventas-chart js-reportes-chart" data-chart="daily"></div>
            </section>

            <section class="reportes-ventas-panel reportes-ventas-chart-card">
                <div class="reportes-ventas-panel-head">
                    <div>
                        <p class="page-kicker mb-1">Cobertura</p>
                        <h2 class="h6 mb-1">Comparacion por sucursal</h2>
                    </div>
                    <span class="reportes-ventas-panel-note js-reportes-chart-note-branches">Top sucursales</span>
                </div>
                <div class="reportes-ventas-chart js-reportes-chart" data-chart="branches"></div>
            </section>

            <section class="reportes-ventas-panel reportes-ventas-chart-card">
                <div class="reportes-ventas-panel-head">
                    <div>
                        <p class="page-kicker mb-1">Mix</p>
                        <h2 class="h6 mb-1">Mezcla por documento</h2>
                    </div>
                    <span class="reportes-ventas-panel-note">Participacion</span>
                </div>
                <div class="reportes-ventas-chart js-reportes-chart" data-chart="documents"></div>
            </section>

            <section class="reportes-ventas-panel reportes-ventas-ranking-card">
                <div class="reportes-ventas-panel-head">
                    <div>
                        <p class="page-kicker mb-1">Ranking</p>
                        <h2 class="h6 mb-1">Top productos</h2>
                    </div>
                    <span class="reportes-ventas-panel-note">Mayor traccion</span>
                </div>
                <div class="reportes-ventas-ranking-list js-reportes-ranking-products"></div>
            </section>

            <section class="reportes-ventas-panel reportes-ventas-ranking-card">
                <div class="reportes-ventas-panel-head">
                    <div>
                        <p class="page-kicker mb-1">Clientes</p>
                        <h2 class="h6 mb-1">Top clientes</h2>
                    </div>
                    <span class="reportes-ventas-panel-note">Mayor aporte</span>
                </div>
                <div class="reportes-ventas-ranking-list js-reportes-ranking-clients"></div>
            </section>
        </div>

        <div class="reportes-list-shell reportes-ventas-list-shell js-reportes-ventas-list-shell">
            <div class="reportes-list-shell-actions">
                <button type="button" class="btn page-btn-soft btn-icon-only reportes-list-fullscreen-btn js-reportes-ventas-list-fullscreen" title="Expandir listado" aria-label="Expandir listado" aria-pressed="false">
                    <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                </button>
            </div>

            <div class="products-mobile-cards reportes-ventas-mobile-list js-reportes-ventas-mobile-list"></div>

            <div class="products-table-wrap reportes-ventas-table-wrap">
                <div class="table-responsive">
                    <table class="table products-table reportes-ventas-table mb-0">
                        <thead>
                            <tr>
                                <th>Documento</th>
                                <th>Fecha</th>
                                <th>Cliente</th>
                                <th>Sucursal</th>
                                <th>Tipo</th>
                                <th>Moneda</th>
                                <th>Total nativo</th>
                                <th>Total comparable</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="js-reportes-ventas-tbody">
                            <tr>
                                <td colspan="9" class="py-4 text-muted">Cargando reporte de ventas...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="master-pagination products-pagination js-reportes-ventas-pagination mt-3"></div>
        </div>
    </article>
</section>

<div class="modal fade" id="reportesVentasScannerModal" tabindex="-1" aria-labelledby="reportesVentasScannerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="reportesVentasScannerModalLabel">Escanear codigo para buscar</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="product-scanner-video-wrap">
                    <video class="js-reportes-scanner-video" playsinline muted></video>
                </div>
                <div class="row g-2 mt-2">
                    <div class="col-12 col-md-7">
                        <label for="reportes_scanner_camera" class="form-label mb-1">Camara</label>
                        <select id="reportes_scanner_camera" class="form-select js-reportes-scanner-camera"></select>
                    </div>
                    <div class="col-6 col-md-2 d-grid">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-reportes-scanner-start" title="Iniciar escaneo" aria-label="Iniciar escaneo">
                            <i class="bi bi-play-fill" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="col-6 col-md-2 d-grid">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-reportes-scanner-stop" title="Detener escaneo" aria-label="Detener escaneo">
                            <i class="bi bi-stop-fill" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="mt-3">
                    <label for="reportes_scanner_file" class="form-label">Escanear desde imagen</label>
                    <input
                        type="file"
                        id="reportes_scanner_file"
                        class="form-control js-reportes-scanner-file"
                        accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp"
                        capture="environment"
                    >
                </div>
                <p class="reportes-ventas-scanner-status js-reportes-scanner-status mt-3 mb-0">
                    Preparando lector de codigos...
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
