@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content_class', 'security-contained-scroll-content')

@section('content')
<section
    id="seguridad-intentos-app"
    class="products-layout security-users-layout security-attempts-layout"
    data-is-embed="{{ request()->boolean('embed') ? '1' : '0' }}"
    data-list-url="{{ route('seguridad.throttle.list') }}"
    data-options-url="{{ route('seguridad.throttle.options') }}"
    data-show-url-template="{{ route('seguridad.throttle.show', ['intento' => '__id__']) }}"
    data-export-url="{{ route('seguridad.throttle.export') }}"
    data-unlock-user-url-template="{{ route('seguridad.usuarios.unlock', ['usuario' => '__id__']) }}"
>
    <article class="products-card security-users-card security-attempts-card">
        <div class="products-toolbar">
            <div class="products-toolbar-main">
                <div class="inventory-toolbar-copy security-users-toolbar-copy">
                    <span class="page-kicker mb-1">Seguridad</span>
                    <strong>Intentos de acceso</strong>
                </div>
                <div class="ventas-toolbar-action-cluster products-toolbar-actions" role="group" aria-label="Acciones de intentos de acceso">
                    <button type="button" class="btn page-btn-soft btn-icon-only js-security-attempts-refresh" title="Actualizar intentos" aria-label="Actualizar intentos">
                        <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn page-btn-soft btn-icon-only js-security-attempts-fullscreen" title="Pantalla completa" aria-label="Pantalla completa" aria-pressed="false">
                        <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn page-btn-soft btn-icon-only js-security-attempts-clear" title="Limpiar filtros" aria-label="Limpiar filtros">
                        <i class="bi bi-eraser" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn page-btn-primary btn-icon-only js-security-attempts-export" title="Exportar CSV" aria-label="Exportar CSV">
                        <i class="bi bi-download" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>

        <details class="ventas-control-disclosure inventory-control-disclosure security-attempts-control-disclosure">
            <summary class="ventas-control-disclosure-summary">
                <span><i class="bi bi-search" aria-hidden="true"></i> Busqueda</span>
                <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
            </summary>
            <div class="ventas-control-disclosure-body">
                <div class="products-search-shell">
                    <div class="security-attempts-search-row">
                        <div class="products-search-input-wrap">
                            <input
                                type="search"
                                class="form-control products-search js-security-attempts-search"
                                placeholder="Buscar por usuario, correo, IP, agente o sucursal..."
                                maxlength="120"
                            >
                            <button
                                type="button"
                                class="btn page-btn-soft btn-icon-only products-search-scan-btn js-security-attempts-search-scanner"
                                title="Escanear para buscar"
                                aria-label="Escanear para buscar"
                                aria-hidden="true"
                                disabled
                            >
                                <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                            </button>
                        </div>
                        <select class="form-select products-search-type js-security-attempts-result-filter" aria-label="Filtrar por resultado">
                            <option value="">Todos los resultados</option>
                        </select>
                        <select class="form-select products-search-type js-security-attempts-user-status-filter" aria-label="Filtrar por estado de usuario">
                            <option value="">Todos los estados</option>
                        </select>
                        <select class="form-select products-search-type js-security-attempts-branch-filter" aria-label="Filtrar por sucursal">
                            <option value="">Todas las sucursales</option>
                        </select>
                        <select class="form-select products-search-type js-security-attempts-period-filter" aria-label="Filtrar por periodo">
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
                <div class="products-inline-kpis security-users-summary security-attempts-summary" aria-label="Resumen de intentos de acceso">
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Intentos</span>
                        <strong class="products-inline-kpi-value js-security-attempts-kpi-total">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Fallidos</span>
                        <strong class="products-inline-kpi-value js-security-attempts-kpi-failed">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Exitosos</span>
                        <strong class="products-inline-kpi-value js-security-attempts-kpi-success">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">IPs</span>
                        <strong class="products-inline-kpi-value js-security-attempts-kpi-ips">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Usuarios</span>
                        <strong class="products-inline-kpi-value js-security-attempts-kpi-users">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Bloqueados</span>
                        <strong class="products-inline-kpi-value js-security-attempts-kpi-locked">0</strong>
                    </article>
                </div>
            </div>
        </details>

        <div class="products-mobile-cards security-users-mobile-cards security-attempts-mobile-cards js-security-attempts-mobile-cards"></div>

        <div class="products-table-wrap security-users-table-wrap security-attempts-table-wrap">
            <div class="table-responsive">
                <table class="table products-table security-attempts-table mb-0">
                    <thead>
                        <tr>
                            <th>Resultado</th>
                            <th>Usuario</th>
                            <th>Origen</th>
                            <th>Estado usuario</th>
                            <th>Fecha</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="js-security-attempts-tbody">
                        <tr>
                            <td colspan="6" class="py-4 text-muted">Cargando intentos de acceso...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="master-pagination products-pagination js-security-attempts-pagination mt-3"></div>
    </article>
</section>

<div class="modal fade" id="securityAttemptDetailModal" tabindex="-1" aria-labelledby="securityAttemptDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable modal-fullscreen-lg-down">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title fs-5 js-security-attempt-detail-title" id="securityAttemptDetailModalLabel">Detalle del intento</h2>
                    <p class="mb-0 small text-muted js-security-attempt-detail-subtitle">Contexto del acceso y trazabilidad reciente.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body security-users-detail-body security-attempts-detail-body">
                <div class="security-users-detail-hero js-security-attempt-detail-hero"></div>
                <div class="security-users-detail-tabs-shell">
                    <div class="product-form-tabs-wrap security-users-detail-tabs-wrap">
                        <ul class="nav nav-tabs product-form-tabs security-users-detail-tabs" id="securityAttemptDetailTabs" role="tablist" aria-label="Secciones del detalle del intento">
                            <li class="nav-item" role="presentation">
                                <button
                                    class="nav-link js-security-detail-tab-trigger active"
                                    id="security-attempt-detail-user-tab"
                                    data-detail-default="true"
                                    data-bs-toggle="tab"
                                    data-bs-target="#security-attempt-detail-user-pane"
                                    type="button"
                                    role="tab"
                                    aria-controls="security-attempt-detail-user-pane"
                                    aria-selected="true"
                                >
                                    <i class="bi bi-person-badge" aria-hidden="true"></i>
                                    <span>Usuario</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button
                                    class="nav-link js-security-detail-tab-trigger"
                                    id="security-attempt-detail-ip-tab"
                                    data-bs-toggle="tab"
                                    data-bs-target="#security-attempt-detail-ip-pane"
                                    type="button"
                                    role="tab"
                                    aria-controls="security-attempt-detail-ip-pane"
                                    aria-selected="false"
                                >
                                    <i class="bi bi-router" aria-hidden="true"></i>
                                    <span>IP</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button
                                    class="nav-link js-security-detail-tab-trigger"
                                    id="security-attempt-detail-state-tab"
                                    data-bs-toggle="tab"
                                    data-bs-target="#security-attempt-detail-state-pane"
                                    type="button"
                                    role="tab"
                                    aria-controls="security-attempt-detail-state-pane"
                                    aria-selected="false"
                                >
                                    <i class="bi bi-shield-lock" aria-hidden="true"></i>
                                    <span>Seguridad</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button
                                    class="nav-link js-security-detail-tab-trigger"
                                    id="security-attempt-detail-audit-tab"
                                    data-bs-toggle="tab"
                                    data-bs-target="#security-attempt-detail-audit-pane"
                                    type="button"
                                    role="tab"
                                    aria-controls="security-attempt-detail-audit-pane"
                                    aria-selected="false"
                                >
                                    <i class="bi bi-journal-text" aria-hidden="true"></i>
                                    <span>Auditoria</span>
                                </button>
                            </li>
                        </ul>
                    </div>
                    <div class="tab-content product-form-tab-content security-users-detail-tab-content" id="securityAttemptDetailTabsContent">
                        <section class="tab-pane fade show active security-users-detail-tab-pane" id="security-attempt-detail-user-pane" role="tabpanel" aria-labelledby="security-attempt-detail-user-tab" tabindex="0">
                            <div class="security-users-detail-tab-pane-scroll">
                                <section class="security-users-detail-section">
                                    <h3>Actividad del usuario</h3>
                                    <div class="security-users-detail-list js-security-attempt-detail-user-attempts"></div>
                                </section>
                            </div>
                        </section>
                        <section class="tab-pane fade security-users-detail-tab-pane" id="security-attempt-detail-ip-pane" role="tabpanel" aria-labelledby="security-attempt-detail-ip-tab" tabindex="0">
                            <div class="security-users-detail-tab-pane-scroll">
                                <section class="security-users-detail-section">
                                    <h3>Actividad de la IP</h3>
                                    <div class="security-users-detail-list js-security-attempt-detail-ip-attempts"></div>
                                </section>
                            </div>
                        </section>
                        <section class="tab-pane fade security-users-detail-tab-pane" id="security-attempt-detail-state-pane" role="tabpanel" aria-labelledby="security-attempt-detail-state-tab" tabindex="0">
                            <div class="security-users-detail-tab-pane-scroll">
                                <section class="security-users-detail-section">
                                    <h3>Estado de seguridad</h3>
                                    <div class="security-users-detail-list js-security-attempt-detail-state"></div>
                                </section>
                            </div>
                        </section>
                        <section class="tab-pane fade security-users-detail-tab-pane" id="security-attempt-detail-audit-pane" role="tabpanel" aria-labelledby="security-attempt-detail-audit-tab" tabindex="0">
                            <div class="security-users-detail-tab-pane-scroll">
                                <section class="security-users-detail-section">
                                    <h3>Auditoria reciente</h3>
                                    <div class="security-users-detail-list js-security-attempt-detail-audit"></div>
                                </section>
                            </div>
                        </section>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn page-btn-soft btn-icon-only" data-bs-dismiss="modal" title="Cerrar" aria-label="Cerrar">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
                <button type="button" class="btn btn-sm master-action-btn security-user-action-btn-unlock js-security-attempt-detail-unlock d-none" title="Desbloquear usuario" aria-label="Desbloquear usuario">
                    <i class="bi bi-unlock-fill" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="securityAttemptScannerModal" tabindex="-1" aria-labelledby="securityAttemptScannerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="securityAttemptScannerModalLabel">Escanear codigo para buscar intento</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="product-scanner-video-wrap">
                    <video class="js-security-attempt-scanner-video" playsinline muted></video>
                </div>
                <div class="row g-2 mt-2">
                    <div class="col-12 col-md-7">
                        <label for="security_attempt_scanner_camera" class="form-label mb-1">Camara</label>
                        <select id="security_attempt_scanner_camera" class="form-select js-security-attempt-scanner-camera"></select>
                    </div>
                    <div class="col-6 col-md-2 d-grid">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-security-attempt-scanner-start" title="Iniciar escaneo" aria-label="Iniciar escaneo">
                            <i class="bi bi-play-fill" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="col-6 col-md-2 d-grid">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-security-attempt-scanner-stop" title="Detener escaneo" aria-label="Detener escaneo">
                            <i class="bi bi-stop-fill" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="mt-3">
                    <label for="security_attempt_scanner_file" class="form-label">Escanear desde imagen</label>
                    <input type="file" id="security_attempt_scanner_file" class="form-control js-security-attempt-scanner-file" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp" capture="environment">
                </div>
                <p class="product-scanner-status js-security-attempt-scanner-status mb-0 mt-3">
                    Apunta la camara al codigo o QR para completar la busqueda rapidamente.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
