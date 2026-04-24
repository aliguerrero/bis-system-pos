@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content_class', 'security-contained-scroll-content')

@section('content')
<section
    id="seguridad-roles-app"
    class="products-layout security-users-layout security-roles-layout"
    data-is-embed="{{ request()->boolean('embed') ? '1' : '0' }}"
    data-list-url="{{ route('seguridad.roles.list') }}"
    data-show-url-template="{{ route('seguridad.roles.show', ['rol' => '__id__']) }}"
    data-export-url="{{ route('seguridad.roles.export') }}"
>
    <article class="products-card security-users-card security-roles-card">
        <div class="products-toolbar">
            <div class="products-toolbar-main">
                <div class="inventory-toolbar-copy security-users-toolbar-copy">
                    <span class="page-kicker mb-1">Seguridad</span>
                    <strong>Roles</strong>
                </div>
                <div class="ventas-toolbar-action-cluster products-toolbar-actions" role="group" aria-label="Acciones de roles">
                    <button type="button" class="btn page-btn-soft btn-icon-only js-security-roles-refresh" title="Actualizar roles" aria-label="Actualizar roles">
                        <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn page-btn-soft btn-icon-only js-security-roles-fullscreen" title="Pantalla completa" aria-label="Pantalla completa" aria-pressed="false">
                        <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn page-btn-primary btn-icon-only js-security-roles-export" title="Exportar CSV" aria-label="Exportar CSV">
                        <i class="bi bi-download" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>

        <details class="ventas-control-disclosure inventory-control-disclosure security-roles-control-disclosure">
            <summary class="ventas-control-disclosure-summary">
                <span><i class="bi bi-search" aria-hidden="true"></i> Busqueda</span>
                <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
            </summary>
            <div class="ventas-control-disclosure-body">
                <div class="products-search-shell">
                    <div class="security-roles-search-row">
                        <div class="products-search-input-wrap">
                            <input
                                type="search"
                                class="form-control products-search js-security-roles-search"
                                placeholder="Buscar por rol, descripcion, usuario o sucursal..."
                                maxlength="120"
                            >
                            <button
                                type="button"
                                class="btn page-btn-soft btn-icon-only products-search-scan-btn js-security-role-search-scanner"
                                title="Escanear para buscar rol"
                                aria-label="Escanear para buscar rol"
                                aria-hidden="true"
                                disabled
                            >
                                <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </details>

        <details class="ventas-control-disclosure inventory-control-disclosure security-roles-summary-disclosure">
            <summary class="ventas-control-disclosure-summary">
                <span><i class="bi bi-clipboard-data" aria-hidden="true"></i> Resumen</span>
                <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
            </summary>
            <div class="ventas-control-disclosure-body">
                <div class="products-inline-kpis security-users-summary security-roles-summary" aria-label="Resumen de roles">
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Roles</span>
                        <strong class="products-inline-kpi-value js-security-roles-kpi-total">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">En uso</span>
                        <strong class="products-inline-kpi-value js-security-roles-kpi-in-use">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Sin asignar</span>
                        <strong class="products-inline-kpi-value js-security-roles-kpi-idle">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Usuarios</span>
                        <strong class="products-inline-kpi-value js-security-roles-kpi-users">0</strong>
                    </article>
                </div>
            </div>
        </details>

        <div class="products-mobile-cards security-users-mobile-cards security-roles-mobile-cards js-security-roles-mobile-cards"></div>

        <div class="products-table-wrap security-users-table-wrap security-roles-table-wrap">
            <div class="table-responsive">
                <table class="table products-table security-roles-table mb-0">
                    <thead>
                        <tr>
                            <th>Rol</th>
                            <th>Descripcion</th>
                            <th>Usuarios</th>
                            <th>Cobertura</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="js-security-roles-tbody">
                        <tr>
                            <td colspan="6" class="py-4 text-muted">Cargando roles...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="master-pagination products-pagination js-security-roles-pagination mt-3"></div>
    </article>
</section>

<div class="modal fade" id="securityRoleDetailModal" tabindex="-1" aria-labelledby="securityRoleDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable modal-fullscreen-lg-down">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title fs-5 js-security-role-detail-title" id="securityRoleDetailModalLabel">Detalle del rol</h2>
                    <p class="mb-0 small text-muted js-security-role-detail-subtitle">Cobertura operativa, usuarios asignados y trazabilidad reciente.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body security-users-detail-body security-roles-detail-body">
                <div class="security-users-detail-hero js-security-role-detail-hero"></div>
                <div class="security-users-detail-tabs-shell">
                    <div class="product-form-tabs-wrap security-users-detail-tabs-wrap">
                        <ul class="nav nav-tabs product-form-tabs security-users-detail-tabs" id="securityRoleDetailTabs" role="tablist" aria-label="Secciones del detalle del rol">
                            <li class="nav-item" role="presentation">
                                <button
                                    class="nav-link js-security-role-detail-tab-trigger active"
                                    id="security-role-detail-summary-tab"
                                    data-detail-default="true"
                                    data-bs-toggle="tab"
                                    data-bs-target="#security-role-detail-summary-pane"
                                    type="button"
                                    role="tab"
                                    aria-controls="security-role-detail-summary-pane"
                                    aria-selected="true"
                                >
                                    <i class="bi bi-grid" aria-hidden="true"></i>
                                    <span>Resumen</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button
                                    class="nav-link js-security-role-detail-tab-trigger"
                                    id="security-role-detail-users-tab"
                                    data-bs-toggle="tab"
                                    data-bs-target="#security-role-detail-users-pane"
                                    type="button"
                                    role="tab"
                                    aria-controls="security-role-detail-users-pane"
                                    aria-selected="false"
                                >
                                    <i class="bi bi-people" aria-hidden="true"></i>
                                    <span>Usuarios</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button
                                    class="nav-link js-security-role-detail-tab-trigger"
                                    id="security-role-detail-audit-tab"
                                    data-bs-toggle="tab"
                                    data-bs-target="#security-role-detail-audit-pane"
                                    type="button"
                                    role="tab"
                                    aria-controls="security-role-detail-audit-pane"
                                    aria-selected="false"
                                >
                                    <i class="bi bi-journal-text" aria-hidden="true"></i>
                                    <span>Auditoria</span>
                                </button>
                            </li>
                        </ul>
                    </div>
                    <div class="tab-content product-form-tab-content security-users-detail-tab-content" id="securityRoleDetailTabsContent">
                        <section class="tab-pane fade show active security-users-detail-tab-pane" id="security-role-detail-summary-pane" role="tabpanel" aria-labelledby="security-role-detail-summary-tab" tabindex="0">
                            <div class="security-users-detail-tab-pane-scroll">
                                <section class="security-users-detail-section">
                                    <h3>Resumen operativo</h3>
                                    <div class="security-role-detail-summary js-security-role-detail-summary"></div>
                                </section>
                                <section class="security-users-detail-section">
                                    <h3>Alcance operativo</h3>
                                    <div class="security-role-detail-scope js-security-role-detail-scope"></div>
                                </section>
                            </div>
                        </section>
                        <section class="tab-pane fade security-users-detail-tab-pane" id="security-role-detail-users-pane" role="tabpanel" aria-labelledby="security-role-detail-users-tab" tabindex="0">
                            <div class="security-users-detail-tab-pane-scroll">
                                <section class="security-users-detail-section">
                                    <h3>Usuarios asignados</h3>
                                    <div class="security-users-detail-list js-security-role-detail-users"></div>
                                </section>
                            </div>
                        </section>
                        <section class="tab-pane fade security-users-detail-tab-pane" id="security-role-detail-audit-pane" role="tabpanel" aria-labelledby="security-role-detail-audit-tab" tabindex="0">
                            <div class="security-users-detail-tab-pane-scroll">
                                <section class="security-users-detail-section">
                                    <h3>Auditoria reciente</h3>
                                    <div class="security-users-detail-list js-security-role-detail-audit"></div>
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
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="securityRoleScannerModal" tabindex="-1" aria-labelledby="securityRoleScannerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="securityRoleScannerModalLabel">Escanear codigo para buscar rol</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="product-scanner-video-wrap">
                    <video class="js-security-role-scanner-video" playsinline muted></video>
                </div>
                <div class="row g-2 mt-2">
                    <div class="col-12 col-md-7">
                        <label for="security_role_scanner_camera" class="form-label mb-1">Camara</label>
                        <select id="security_role_scanner_camera" class="form-select js-security-role-scanner-camera"></select>
                    </div>
                    <div class="col-6 col-md-2 d-grid">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-security-role-scanner-start" title="Iniciar escaneo" aria-label="Iniciar escaneo">
                            <i class="bi bi-play-fill" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="col-6 col-md-2 d-grid">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-security-role-scanner-stop" title="Detener escaneo" aria-label="Detener escaneo">
                            <i class="bi bi-stop-fill" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="mt-3">
                    <label for="security_role_scanner_file" class="form-label">Escanear desde imagen</label>
                    <input type="file" id="security_role_scanner_file" class="form-control js-security-role-scanner-file" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp" capture="environment">
                </div>
                <p class="product-scanner-status js-security-role-scanner-status mb-0 mt-3">
                    Apunta la camara al codigo o QR para completar la busqueda rapidamente.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
