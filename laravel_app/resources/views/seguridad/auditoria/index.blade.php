@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content_class', 'security-contained-scroll-content')

@section('content')
<section
    id="seguridad-auditoria-app"
    class="products-layout security-users-layout security-audit-layout"
    data-is-embed="{{ request()->boolean('embed') ? '1' : '0' }}"
    data-list-url="{{ route('seguridad.auditoria.list') }}"
    data-options-url="{{ route('seguridad.auditoria.options') }}"
    data-show-url-template="{{ route('seguridad.auditoria.show', ['evento' => '__id__']) }}"
    data-export-url="{{ route('seguridad.auditoria.export') }}"
>
    <article class="products-card security-users-card security-audit-card">
        <div class="products-toolbar">
            <div class="products-toolbar-main">
                <div class="inventory-toolbar-copy security-users-toolbar-copy">
                    <span class="page-kicker mb-1">Seguridad</span>
                    <strong>Auditoria</strong>
                </div>
                <div class="ventas-toolbar-action-cluster products-toolbar-actions" role="group" aria-label="Acciones de auditoria">
                    <button type="button" class="btn page-btn-soft btn-icon-only js-security-audit-refresh" title="Actualizar auditoria" aria-label="Actualizar auditoria">
                        <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn page-btn-soft btn-icon-only js-security-audit-fullscreen" title="Pantalla completa" aria-label="Pantalla completa" aria-pressed="false">
                        <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn page-btn-soft btn-icon-only js-security-audit-clear" title="Limpiar filtros" aria-label="Limpiar filtros">
                        <i class="bi bi-eraser" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn page-btn-primary btn-icon-only js-security-audit-export" title="Exportar CSV" aria-label="Exportar CSV">
                        <i class="bi bi-download" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>

        <details class="ventas-control-disclosure inventory-control-disclosure security-audit-control-disclosure">
            <summary class="ventas-control-disclosure-summary">
                <span><i class="bi bi-search" aria-hidden="true"></i> Busqueda</span>
                <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
            </summary>
            <div class="ventas-control-disclosure-body">
                <div class="products-search-shell">
                    <div class="security-audit-search-row">
                        <div class="products-search-input-wrap">
                            <input
                                type="search"
                                class="form-control products-search js-security-audit-search"
                                placeholder="Buscar por accion, tabla, actor, IP o detalle..."
                                maxlength="120"
                            >
                            <button
                                type="button"
                                class="btn page-btn-soft btn-icon-only products-search-scan-btn js-security-audit-search-scanner"
                                title="Escanear para buscar"
                                aria-label="Escanear para buscar"
                                aria-hidden="true"
                                disabled
                            >
                                <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                            </button>
                        </div>
                        <select class="form-select products-search-type js-security-audit-action-filter" aria-label="Filtrar por accion">
                            <option value="">Todas las acciones</option>
                        </select>
                        <select class="form-select products-search-type js-security-audit-table-filter" aria-label="Filtrar por tabla">
                            <option value="">Todas las tablas</option>
                        </select>
                        <select class="form-select products-search-type js-security-audit-branch-filter" aria-label="Filtrar por sucursal">
                            <option value="">Todas las sucursales</option>
                        </select>
                        <select class="form-select products-search-type js-security-audit-period-filter" aria-label="Filtrar por periodo">
                            <option value="30d">30 dias</option>
                        </select>
                    </div>
                </div>
            </div>
        </details>

        <details class="ventas-control-disclosure inventory-control-disclosure security-users-summary-disclosure">
            <summary class="ventas-control-disclosure-summary">
                <span><i class="bi bi-clipboard-data" aria-hidden="true"></i> Resumen</span>
                <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
            </summary>
            <div class="ventas-control-disclosure-body">
                <div class="products-inline-kpis security-users-summary security-audit-summary" aria-label="Resumen de auditoria">
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Eventos</span>
                        <strong class="products-inline-kpi-value js-security-audit-kpi-total">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Actores</span>
                        <strong class="products-inline-kpi-value js-security-audit-kpi-actors">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Tablas</span>
                        <strong class="products-inline-kpi-value js-security-audit-kpi-tables">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Criticos</span>
                        <strong class="products-inline-kpi-value js-security-audit-kpi-critical">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Hoy</span>
                        <strong class="products-inline-kpi-value js-security-audit-kpi-today">0</strong>
                    </article>
                </div>
            </div>
        </details>

        <div class="products-mobile-cards security-users-mobile-cards security-audit-mobile-cards js-security-audit-mobile-cards"></div>

        <div class="products-table-wrap security-users-table-wrap security-audit-table-wrap">
            <div class="table-responsive">
                <table class="table products-table security-audit-table mb-0">
                    <thead>
                        <tr>
                            <th>Evento</th>
                            <th>Actor</th>
                            <th>Recurso</th>
                            <th>Origen</th>
                            <th>Fecha</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="js-security-audit-tbody">
                        <tr>
                            <td colspan="6" class="py-4 text-muted">Cargando auditoria...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="master-pagination products-pagination js-security-audit-pagination mt-3"></div>
    </article>
</section>

<div class="modal fade" id="securityAuditDetailModal" tabindex="-1" aria-labelledby="securityAuditDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable modal-fullscreen-lg-down">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title fs-5 js-security-audit-detail-title" id="securityAuditDetailModalLabel">Detalle de auditoria</h2>
                    <p class="mb-0 small text-muted js-security-audit-detail-subtitle">Contexto operativo, cambios y trazabilidad.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body security-users-detail-body security-audit-detail-body">
                <div class="security-users-detail-hero js-security-audit-detail-hero"></div>
                <div class="security-users-detail-tabs-shell">
                    <div class="product-form-tabs-wrap security-users-detail-tabs-wrap">
                        <ul class="nav nav-tabs product-form-tabs security-users-detail-tabs" id="securityAuditDetailTabs" role="tablist" aria-label="Secciones del detalle de auditoria">
                            <li class="nav-item" role="presentation">
                                <button
                                    class="nav-link js-security-audit-detail-tab-trigger active"
                                    id="security-audit-detail-summary-tab"
                                    data-detail-default="true"
                                    data-bs-toggle="tab"
                                    data-bs-target="#security-audit-detail-summary-pane"
                                    type="button"
                                    role="tab"
                                    aria-controls="security-audit-detail-summary-pane"
                                    aria-selected="true"
                                >
                                    <i class="bi bi-grid" aria-hidden="true"></i>
                                    <span>Resumen</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button
                                    class="nav-link js-security-audit-detail-tab-trigger"
                                    id="security-audit-detail-changes-tab"
                                    data-bs-toggle="tab"
                                    data-bs-target="#security-audit-detail-changes-pane"
                                    type="button"
                                    role="tab"
                                    aria-controls="security-audit-detail-changes-pane"
                                    aria-selected="false"
                                >
                                    <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                                    <span>Cambios</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button
                                    class="nav-link js-security-audit-detail-tab-trigger"
                                    id="security-audit-detail-payload-tab"
                                    data-bs-toggle="tab"
                                    data-bs-target="#security-audit-detail-payload-pane"
                                    type="button"
                                    role="tab"
                                    aria-controls="security-audit-detail-payload-pane"
                                    aria-selected="false"
                                >
                                    <i class="bi bi-braces-asterisk" aria-hidden="true"></i>
                                    <span>Payload</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button
                                    class="nav-link js-security-audit-detail-tab-trigger"
                                    id="security-audit-detail-trace-tab"
                                    data-bs-toggle="tab"
                                    data-bs-target="#security-audit-detail-trace-pane"
                                    type="button"
                                    role="tab"
                                    aria-controls="security-audit-detail-trace-pane"
                                    aria-selected="false"
                                >
                                    <i class="bi bi-journal-text" aria-hidden="true"></i>
                                    <span>Trazabilidad</span>
                                </button>
                            </li>
                        </ul>
                    </div>
                    <div class="tab-content product-form-tab-content security-users-detail-tab-content" id="securityAuditDetailTabsContent">
                        <section class="tab-pane fade show active security-users-detail-tab-pane" id="security-audit-detail-summary-pane" role="tabpanel" aria-labelledby="security-audit-detail-summary-tab" tabindex="0">
                            <div class="security-users-detail-tab-pane-scroll">
                                <section class="security-users-detail-section">
                                    <h3>Resumen operativo</h3>
                                    <div class="security-audit-detail-summary js-security-audit-detail-summary"></div>
                                </section>
                                <div class="security-users-detail-grid">
                                    <section class="security-users-detail-section">
                                        <h3>Contexto</h3>
                                        <div class="security-users-detail-list js-security-audit-detail-context"></div>
                                    </section>
                                    <section class="security-users-detail-section">
                                        <h3>Entorno</h3>
                                        <div class="security-users-detail-list js-security-audit-detail-environment"></div>
                                    </section>
                                </div>
                            </div>
                        </section>
                        <section class="tab-pane fade security-users-detail-tab-pane" id="security-audit-detail-changes-pane" role="tabpanel" aria-labelledby="security-audit-detail-changes-tab" tabindex="0">
                            <div class="security-users-detail-tab-pane-scroll">
                                <div class="security-users-detail-grid">
                                    <section class="security-users-detail-section">
                                        <h3>Datos anteriores</h3>
                                        <div class="js-security-audit-detail-before"></div>
                                    </section>
                                    <section class="security-users-detail-section">
                                        <h3>Datos nuevos</h3>
                                        <div class="js-security-audit-detail-after"></div>
                                    </section>
                                </div>
                            </div>
                        </section>
                        <section class="tab-pane fade security-users-detail-tab-pane" id="security-audit-detail-payload-pane" role="tabpanel" aria-labelledby="security-audit-detail-payload-tab" tabindex="0">
                            <div class="security-users-detail-tab-pane-scroll">
                                <section class="security-users-detail-section">
                                    <h3>Payload estructurado</h3>
                                    <div class="js-security-audit-detail-payload"></div>
                                </section>
                                <section class="security-users-detail-section">
                                    <h3>Notas y texto registrado</h3>
                                    <div class="js-security-audit-detail-raw"></div>
                                </section>
                            </div>
                        </section>
                        <section class="tab-pane fade security-users-detail-tab-pane" id="security-audit-detail-trace-pane" role="tabpanel" aria-labelledby="security-audit-detail-trace-tab" tabindex="0">
                            <div class="security-users-detail-tab-pane-scroll">
                                <div class="security-users-detail-grid">
                                    <section class="security-users-detail-section">
                                        <h3>Mas eventos del actor</h3>
                                        <div class="security-users-detail-list js-security-audit-detail-actor-trail"></div>
                                    </section>
                                    <section class="security-users-detail-section">
                                        <h3>Mas eventos del registro</h3>
                                        <div class="security-users-detail-list js-security-audit-detail-record-trail"></div>
                                    </section>
                                </div>
                            </div>
                        </section>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn page-btn-soft btn-icon-only" data-bs-dismiss="modal" title="Cerrar" aria-label="Cerrar">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="securityAuditScannerModal" tabindex="-1" aria-labelledby="securityAuditScannerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="securityAuditScannerModalLabel">Escanear codigo para buscar auditoria</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="product-scanner-video-wrap">
                    <video class="js-security-audit-scanner-video" playsinline muted></video>
                </div>
                <div class="row g-2 mt-2">
                    <div class="col-12 col-md-7">
                        <label for="security_audit_scanner_camera" class="form-label mb-1">Camara</label>
                        <select id="security_audit_scanner_camera" class="form-select js-security-audit-scanner-camera"></select>
                    </div>
                    <div class="col-6 col-md-2 d-grid">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-security-audit-scanner-start" title="Iniciar escaneo" aria-label="Iniciar escaneo">
                            <i class="bi bi-play-fill" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="col-6 col-md-2 d-grid">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-security-audit-scanner-stop" title="Detener escaneo" aria-label="Detener escaneo">
                            <i class="bi bi-stop-fill" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="mt-3">
                    <label for="security_audit_scanner_file" class="form-label">Escanear desde imagen</label>
                    <input type="file" id="security_audit_scanner_file" class="form-control js-security-audit-scanner-file" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp" capture="environment">
                </div>
                <p class="product-scanner-status js-security-audit-scanner-status mb-0 mt-3">
                    Apunta la camara al codigo o QR para completar la busqueda rapidamente.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
