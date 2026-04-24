@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content_class', 'reportes-finanzas-embed-content')

@section('content')
@unless (request()->boolean('embed'))
<section class="page-hero">
    <div>
        <p class="page-kicker mb-2">Reportes</p>
        <h1 class="page-title mb-2">Finanzas 360</h1>
        <p class="page-description mb-0">
            Analiza saldos, cobros autorizados, notas, IGTF y flujo financiero con una salida A4 profesional.
        </p>
    </div>
</section>
@endunless

<section
    id="reportes-finanzas-app"
    class="products-layout reportes-finanzas-page"
    data-is-embed="{{ request()->boolean('embed') ? '1' : '0' }}"
    data-options-url="{{ route('reportes.finanzas.options') }}"
    data-dashboard-url="{{ route('reportes.finanzas.dashboard') }}"
    data-list-url="{{ route('reportes.finanzas.list') }}"
    data-preview-url="{{ route('reportes.finanzas.preview') }}"
    data-pdf-url="{{ route('reportes.finanzas.pdf') }}"
>
    <article class="products-card reportes-finanzas-card">
        <div class="products-toolbar reportes-finanzas-toolbar">
            <div class="products-toolbar-main">
                <div class="inventory-toolbar-copy">
                    <span class="page-kicker mb-1">Reportes</span>
                    <strong>Finanzas 360</strong>
                </div>
                <div class="ventas-toolbar-action-cluster products-toolbar-actions" role="group" aria-label="Acciones del reporte financiero">
                    <button type="button" class="btn page-btn-soft btn-icon-only js-reportes-finanzas-refresh" title="Actualizar reporte" aria-label="Actualizar reporte">
                        <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn page-btn-soft btn-icon-only js-reportes-finanzas-fullscreen" title="Pantalla completa" aria-label="Pantalla completa" aria-pressed="false">
                        <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn page-btn-primary btn-icon-only js-reportes-finanzas-preview" title="Vista previa PDF" aria-label="Vista previa PDF">
                        <i class="bi bi-file-earmark-richtext" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn page-btn-primary btn-icon-only js-reportes-finanzas-download" title="Descargar PDF" aria-label="Descargar PDF">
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
                <div class="reportes-finanzas-filters">
                    <div class="products-search-shell">
                        <input
                            type="search"
                            class="form-control products-search js-reportes-finanzas-search"
                            placeholder="Buscar por referencia, cuenta, metodo, documento o tercero..."
                            maxlength="120"
                        >
                    </div>

                    <div class="row g-2 mt-1">
                        <div class="col-12 col-md-4 col-xl-2">
                            <label class="form-label mb-1">Sucursal</label>
                            <select class="form-select js-reportes-finanzas-branch">
                                <option value="">Cargando...</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-4 col-xl-2">
                            <label class="form-label mb-1">Desde</label>
                            <input type="date" class="form-control js-reportes-finanzas-from">
                        </div>
                        <div class="col-6 col-md-4 col-xl-2">
                            <label class="form-label mb-1">Hasta</label>
                            <input type="date" class="form-control js-reportes-finanzas-to">
                        </div>
                        <div class="col-6 col-md-4 col-xl-2">
                            <label class="form-label mb-1">Cuenta</label>
                            <select class="form-select js-reportes-finanzas-account">
                                <option value="">Todas</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-4 col-xl-2">
                            <label class="form-label mb-1">Metodo</label>
                            <select class="form-select js-reportes-finanzas-method">
                                <option value="">Todos</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-4 col-xl-1">
                            <label class="form-label mb-1">Moneda</label>
                            <select class="form-select js-reportes-finanzas-currency">
                                <option value="">Todas</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-4 col-xl-1">
                            <label class="form-label mb-1">Tipo</label>
                            <select class="form-select js-reportes-finanzas-nature">
                                <option value="">Todos</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-4 col-xl-1 d-grid">
                            <label class="form-label mb-1 opacity-0">Aplicar</label>
                            <button type="button" class="btn page-btn-primary js-reportes-finanzas-apply" title="Aplicar filtros" aria-label="Aplicar filtros">
                                <i class="bi bi-funnel-fill" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </details>

        <details class="ventas-control-disclosure inventory-control-disclosure reportes-finanzas-summary-disclosure">
            <summary class="ventas-control-disclosure-summary">
                <span><i class="bi bi-cash-coin" aria-hidden="true"></i> Resumen</span>
                <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
            </summary>
            <div class="ventas-control-disclosure-body">
                <div class="products-inline-kpis reportes-finanzas-summary" aria-label="Resumen del reporte financiero">
                    <article class="products-inline-kpi reportes-finanzas-summary-item">
                        <span class="products-inline-kpi-label">Saldo</span>
                        <strong class="products-inline-kpi-value js-reportes-finanzas-kpi-balance">0,00</strong>
                        <small class="reportes-finanzas-summary-note js-reportes-finanzas-kpi-balance-caption">Saldo por moneda</small>
                    </article>
                    <article class="products-inline-kpi reportes-finanzas-summary-item">
                        <span class="products-inline-kpi-label">Ingresos</span>
                        <strong class="products-inline-kpi-value js-reportes-finanzas-kpi-income">0,00</strong>
                        <small class="reportes-finanzas-summary-note">Creditos y cobros</small>
                    </article>
                    <article class="products-inline-kpi reportes-finanzas-summary-item">
                        <span class="products-inline-kpi-label">Egresos</span>
                        <strong class="products-inline-kpi-value js-reportes-finanzas-kpi-expense">0,00</strong>
                        <small class="reportes-finanzas-summary-note">Debitos e IGTF</small>
                    </article>
                    <article class="products-inline-kpi reportes-finanzas-summary-item">
                        <span class="products-inline-kpi-label">Neto</span>
                        <strong class="products-inline-kpi-value js-reportes-finanzas-kpi-net">0,00</strong>
                        <small class="reportes-finanzas-summary-note">Flujo del periodo</small>
                    </article>
                    <article class="products-inline-kpi reportes-finanzas-summary-item">
                        <span class="products-inline-kpi-label">Cobros</span>
                        <strong class="products-inline-kpi-value js-reportes-finanzas-kpi-payments">0</strong>
                        <small class="reportes-finanzas-summary-note">Pagos autorizados</small>
                    </article>
                    <article class="products-inline-kpi reportes-finanzas-summary-item">
                        <span class="products-inline-kpi-label">Cuentas</span>
                        <strong class="products-inline-kpi-value js-reportes-finanzas-kpi-accounts">0</strong>
                        <small class="reportes-finanzas-summary-note">Activas</small>
                    </article>
                    <article class="products-inline-kpi reportes-finanzas-summary-item">
                        <span class="products-inline-kpi-label">IGTF</span>
                        <strong class="products-inline-kpi-value js-reportes-finanzas-kpi-igtf">0,00</strong>
                        <small class="reportes-finanzas-summary-note">Movimientos detectados</small>
                    </article>
                </div>
                <div class="reportes-finanzas-balance-strip js-reportes-finanzas-balance-strip"></div>
            </div>
        </details>

        <div class="reportes-finanzas-insights js-reportes-finanzas-insights" aria-label="Insights financieros">
            <article class="reportes-finanzas-insight-card">
                <small>Insight</small>
                <strong>Cargando analitica...</strong>
                <p class="mb-0">Preparando lectura ejecutiva del periodo.</p>
            </article>
        </div>

        <div class="reportes-finanzas-dashboard-grid">
            <section class="reportes-finanzas-panel reportes-finanzas-chart-card">
                <div class="reportes-finanzas-panel-head">
                    <div>
                        <p class="page-kicker mb-1">Flujo</p>
                        <h2 class="h6 mb-1">Evolucion diaria</h2>
                    </div>
                    <span class="reportes-finanzas-panel-note js-reportes-finanzas-chart-note-daily">Neto</span>
                </div>
                <div class="reportes-finanzas-chart js-reportes-finanzas-chart" data-chart="daily"></div>
            </section>

            <section class="reportes-finanzas-panel reportes-finanzas-chart-card">
                <div class="reportes-finanzas-panel-head">
                    <div>
                        <p class="page-kicker mb-1">Balance</p>
                        <h2 class="h6 mb-1">Ingresos vs egresos</h2>
                    </div>
                    <span class="reportes-finanzas-panel-note">Periodo</span>
                </div>
                <div class="reportes-finanzas-chart js-reportes-finanzas-chart" data-chart="nature"></div>
            </section>

            <section class="reportes-finanzas-panel reportes-finanzas-chart-card">
                <div class="reportes-finanzas-panel-head">
                    <div>
                        <p class="page-kicker mb-1">Liquidez</p>
                        <h2 class="h6 mb-1">Saldos por cuenta</h2>
                    </div>
                    <span class="reportes-finanzas-panel-note">Por moneda</span>
                </div>
                <div class="reportes-finanzas-chart js-reportes-finanzas-chart" data-chart="balances"></div>
            </section>

            <section class="reportes-finanzas-panel reportes-finanzas-chart-card">
                <div class="reportes-finanzas-panel-head">
                    <div>
                        <p class="page-kicker mb-1">Cobros</p>
                        <h2 class="h6 mb-1">Mix por metodo</h2>
                    </div>
                    <span class="reportes-finanzas-panel-note">Participacion</span>
                </div>
                <div class="reportes-finanzas-chart js-reportes-finanzas-chart" data-chart="methods"></div>
            </section>

            <section class="reportes-finanzas-panel reportes-finanzas-ranking-card">
                <div class="reportes-finanzas-panel-head">
                    <div>
                        <p class="page-kicker mb-1">Ranking</p>
                        <h2 class="h6 mb-1">Top cuentas</h2>
                    </div>
                    <span class="reportes-finanzas-panel-note">Saldos</span>
                </div>
                <div class="reportes-finanzas-ranking-list js-reportes-finanzas-ranking-accounts"></div>
            </section>

            <section class="reportes-finanzas-panel reportes-finanzas-ranking-card">
                <div class="reportes-finanzas-panel-head">
                    <div>
                        <p class="page-kicker mb-1">Ranking</p>
                        <h2 class="h6 mb-1">Top metodos</h2>
                    </div>
                    <span class="reportes-finanzas-panel-note">Cobros</span>
                </div>
                <div class="reportes-finanzas-ranking-list js-reportes-finanzas-ranking-methods"></div>
            </section>
        </div>

        <div class="reportes-list-shell reportes-finanzas-list-shell js-reportes-finanzas-list-shell">
            <div class="reportes-list-shell-actions">
                <button type="button" class="btn page-btn-soft btn-icon-only reportes-list-fullscreen-btn js-reportes-finanzas-list-fullscreen" title="Expandir listado" aria-label="Expandir listado" aria-pressed="false">
                    <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                </button>
            </div>

            <div class="products-mobile-cards reportes-finanzas-mobile-list js-reportes-finanzas-mobile-list"></div>

            <div class="products-table-wrap reportes-finanzas-table-wrap">
                <div class="table-responsive">
                    <table class="table products-table reportes-finanzas-table mb-0">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Origen</th>
                                <th>Sucursal</th>
                                <th>Cuenta / Metodo</th>
                                <th>Naturaleza</th>
                                <th>Moneda</th>
                                <th>Monto</th>
                                <th>Referencia</th>
                            </tr>
                        </thead>
                        <tbody class="js-reportes-finanzas-tbody">
                            <tr>
                                <td colspan="8" class="py-4 text-muted">Cargando reporte financiero...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="master-pagination products-pagination js-reportes-finanzas-pagination mt-3"></div>
        </div>
    </article>
</section>
@endsection
