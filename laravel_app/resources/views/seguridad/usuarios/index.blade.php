@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content_class', 'security-contained-scroll-content')

@section('content')
<section
    id="seguridad-usuarios-app"
    class="products-layout security-users-layout"
    data-is-embed="{{ request()->boolean('embed') ? '1' : '0' }}"
    data-list-url="{{ route('seguridad.usuarios.list') }}"
    data-options-url="{{ route('seguridad.usuarios.options') }}"
    data-show-url-template="{{ route('seguridad.usuarios.show', ['usuario' => '__id__']) }}"
    data-store-url="{{ route('seguridad.usuarios.store') }}"
    data-update-url-template="{{ route('seguridad.usuarios.update', ['usuario' => '__id__']) }}"
    data-activate-url-template="{{ route('seguridad.usuarios.activate', ['usuario' => '__id__']) }}"
    data-deactivate-url-template="{{ route('seguridad.usuarios.deactivate', ['usuario' => '__id__']) }}"
    data-lock-url-template="{{ route('seguridad.usuarios.lock', ['usuario' => '__id__']) }}"
    data-unlock-url-template="{{ route('seguridad.usuarios.unlock', ['usuario' => '__id__']) }}"
    data-delete-url-template="{{ route('seguridad.usuarios.destroy', ['usuario' => '__id__']) }}"
>
    <article class="products-card security-users-card">
        <div class="products-toolbar">
            <div class="products-toolbar-main">
                <div class="inventory-toolbar-copy security-users-toolbar-copy">
                    <span class="page-kicker mb-1">Seguridad</span>
                    <strong>Usuarios</strong>
                </div>
                <div class="ventas-toolbar-action-cluster products-toolbar-actions" role="group" aria-label="Acciones de usuarios">
                    <button type="button" class="btn page-btn-soft btn-icon-only js-security-users-refresh" title="Actualizar usuarios" aria-label="Actualizar usuarios">
                        <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn page-btn-soft btn-icon-only js-security-users-fullscreen" title="Pantalla completa" aria-label="Pantalla completa" aria-pressed="false">
                        <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn page-btn-soft btn-icon-only js-security-users-select-page" title="Seleccionar visibles" aria-label="Seleccionar visibles">
                        <i class="bi bi-check2-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn page-btn-soft btn-icon-only js-security-users-clear-selection" title="Limpiar seleccion" aria-label="Limpiar seleccion" disabled>
                        <i class="bi bi-eraser" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="btn page-btn-danger btn-icon-only products-toolbar-bulk-delete js-security-users-delete-selected"
                        title="Eliminar seleccionados"
                        aria-label="Eliminar seleccionados"
                        disabled
                        data-count="0"
                    >
                        <i class="bi bi-trash3-fill" aria-hidden="true"></i>
                        <span class="products-toolbar-bulk-count js-security-users-delete-selected-count" aria-hidden="true">0</span>
                    </button>
                    <button type="button" class="btn page-btn-primary btn-icon-only js-security-users-create" title="Nuevo usuario" aria-label="Nuevo usuario">
                        <i class="bi bi-person-plus" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>

        <details class="ventas-control-disclosure inventory-control-disclosure security-users-control-disclosure">
            <summary class="ventas-control-disclosure-summary">
                <span><i class="bi bi-search" aria-hidden="true"></i> Busqueda</span>
                <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
            </summary>
            <div class="ventas-control-disclosure-body">
                <div class="products-search-shell">
                    <div class="security-users-search-row">
                        <div class="products-search-input-wrap">
                            <input
                                type="search"
                                class="form-control products-search js-security-users-search"
                                placeholder="Buscar por usuario, nombre, correo o sucursal..."
                                maxlength="120"
                            >
                            <button
                                type="button"
                                class="btn page-btn-soft btn-icon-only products-search-scan-btn js-security-users-search-scanner"
                                title="Escanear para buscar usuario"
                                aria-label="Escanear para buscar usuario"
                                aria-hidden="true"
                                disabled
                            >
                                <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                            </button>
                        </div>
                        <select class="form-select products-search-type js-security-users-status-filter" aria-label="Filtrar usuarios por estado">
                            <option value="">Todos los estados</option>
                        </select>
                        <select class="form-select products-search-type js-security-users-role-filter" aria-label="Filtrar usuarios por rol">
                            <option value="">Todos los roles</option>
                        </select>
                        <select class="form-select products-search-type js-security-users-branch-filter" aria-label="Filtrar usuarios por sucursal">
                            <option value="">Todas las sucursales</option>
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
                <div class="products-inline-kpis security-users-summary" aria-label="Resumen de usuarios">
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Usuarios</span>
                        <strong class="products-inline-kpi-value js-security-users-kpi-total">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Activos</span>
                        <strong class="products-inline-kpi-value js-security-users-kpi-active">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Bloqueados</span>
                        <strong class="products-inline-kpi-value js-security-users-kpi-locked">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Admins activos</span>
                        <strong class="products-inline-kpi-value js-security-users-kpi-admins">0</strong>
                    </article>
                </div>
            </div>
        </details>

        <div class="products-mobile-cards security-users-mobile-cards js-security-users-mobile-cards"></div>

        <div class="products-table-wrap security-users-table-wrap">
            <div class="table-responsive">
                <table class="table products-table security-users-table mb-0">
                    <thead>
                        <tr>
                            <th class="products-select-col">
                                <input type="checkbox" class="form-check-input js-security-users-page-check" aria-label="Seleccionar usuarios visibles">
                            </th>
                            <th>Usuario</th>
                            <th>Identidad</th>
                            <th>Roles</th>
                            <th>Sucursal</th>
                            <th>Acceso</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="js-security-users-tbody">
                        <tr>
                            <td colspan="8" class="py-4 text-muted">Cargando usuarios...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="master-pagination products-pagination js-security-users-pagination mt-3"></div>
    </article>
</section>

<div class="modal fade" id="securityUserModal" tabindex="-1" aria-labelledby="securityUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-security-user-modal-title" id="securityUserModalLabel">Nuevo usuario</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form class="js-security-user-form" novalidate>
                <div class="modal-body">
                    <input type="hidden" class="js-security-user-id" name="id">
                    <div class="row g-3">
                        <div class="col-12 col-md-5">
                            <label for="security_user_username" class="form-label">Usuario</label>
                            <input type="text" class="form-control js-security-user-username" id="security_user_username" name="username" maxlength="100" autocomplete="off" placeholder="Ej: ali.guerrero" required>
                            <div class="invalid-feedback js-security-user-error-username"></div>
                        </div>
                        <div class="col-12 col-md-7">
                            <label for="security_user_email" class="form-label">Correo electronico</label>
                            <input type="email" class="form-control js-security-user-email" id="security_user_email" name="email" maxlength="150" autocomplete="off" placeholder="Ej: usuario@empresa.com" required>
                            <div class="invalid-feedback js-security-user-error-email"></div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="security_user_first_name" class="form-label">Nombre</label>
                            <input type="text" class="form-control js-security-user-first-name" id="security_user_first_name" name="first_name" maxlength="80" autocomplete="off" placeholder="Ej: Ali">
                            <div class="invalid-feedback js-security-user-error-first_name"></div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="security_user_last_name" class="form-label">Apellido</label>
                            <input type="text" class="form-control js-security-user-last-name" id="security_user_last_name" name="last_name" maxlength="80" autocomplete="off" placeholder="Ej: Guerrero">
                            <div class="invalid-feedback js-security-user-error-last_name"></div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="security_user_sucursal" class="form-label">Sucursal</label>
                            <select class="form-select js-security-user-branch" id="security_user_sucursal" name="sucursal_id">
                                <option value="">Sin sucursal</option>
                            </select>
                            <div class="invalid-feedback js-security-user-error-sucursal_id"></div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="security_user_status" class="form-label">Estado</label>
                            <select class="form-select js-security-user-status" id="security_user_status" name="status" required>
                                <option value="active">Activo</option>
                                <option value="inactive">Inactivo</option>
                                <option value="locked">Bloqueado</option>
                            </select>
                            <div class="invalid-feedback js-security-user-error-status"></div>
                        </div>
                        <div class="col-12">
                            <label for="security_user_roles" class="form-label">Roles</label>
                            <select class="form-select js-security-user-roles" id="security_user_roles" name="roles[]" multiple required size="5"></select>
                            <p class="form-text-help mb-0 mt-1">
                                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                Usa Ctrl o toque multiple para asignar mas de un rol cuando el navegador lo permita.
                            </p>
                            <div class="invalid-feedback d-block js-security-user-error-roles"></div>
                        </div>
                        <div class="col-12">
                            <div class="security-users-modal-note">
                                La clave es obligatoria al crear. Al editar, deja ambos campos vacios para conservar la clave actual.
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="security_user_password" class="form-label">Clave</label>
                            <div class="input-group security-users-password-wrap">
                                <input type="password" class="form-control js-security-user-password" id="security_user_password" name="password" maxlength="120" autocomplete="new-password" placeholder="Minimo 8 caracteres">
                                <button
                                    type="button"
                                    class="btn page-btn-soft btn-icon-only security-users-password-toggle js-security-user-password-toggle"
                                    data-target="#security_user_password"
                                    title="Mostrar clave"
                                    aria-label="Mostrar clave"
                                    aria-pressed="false"
                                >
                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="invalid-feedback js-security-user-error-password"></div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="security_user_password_confirmation" class="form-label">Confirmar clave</label>
                            <div class="input-group security-users-password-wrap">
                                <input type="password" class="form-control js-security-user-password-confirmation" id="security_user_password_confirmation" name="password_confirmation" maxlength="120" autocomplete="new-password" placeholder="Repite la clave">
                                <button
                                    type="button"
                                    class="btn page-btn-soft btn-icon-only security-users-password-toggle js-security-user-password-toggle"
                                    data-target="#security_user_password_confirmation"
                                    title="Mostrar clave"
                                    aria-label="Mostrar clave"
                                    aria-pressed="false"
                                >
                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn page-btn-soft btn-icon-only" data-bs-dismiss="modal" title="Cerrar" aria-label="Cerrar">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                    <button type="submit" class="btn page-btn-primary btn-icon-only js-security-user-submit" title="Guardar" aria-label="Guardar">
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="securityUserDetailModal" tabindex="-1" aria-labelledby="securityUserDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable modal-fullscreen-lg-down">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title fs-5 js-security-user-detail-title" id="securityUserDetailModalLabel">Detalle del usuario</h2>
                    <p class="mb-0 small text-muted js-security-user-detail-subtitle">Actividad y relaciones de seguridad.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body security-users-detail-body">
                <div class="security-users-detail-hero js-security-user-detail-hero"></div>
                <div class="security-users-detail-tabs-shell">
                    <div class="product-form-tabs-wrap security-users-detail-tabs-wrap">
                        <ul class="nav nav-tabs product-form-tabs security-users-detail-tabs" id="securityUserDetailTabs" role="tablist" aria-label="Secciones del detalle del usuario">
                            <li class="nav-item" role="presentation">
                                <button
                                    class="nav-link js-security-detail-tab-trigger active"
                                    id="security-user-detail-relations-tab"
                                    data-detail-default="true"
                                    data-bs-toggle="tab"
                                    data-bs-target="#security-user-detail-relations-pane"
                                    type="button"
                                    role="tab"
                                    aria-controls="security-user-detail-relations-pane"
                                    aria-selected="true"
                                >
                                    <i class="bi bi-diagram-3" aria-hidden="true"></i>
                                    <span>Relaciones</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button
                                    class="nav-link js-security-detail-tab-trigger"
                                    id="security-user-detail-activity-tab"
                                    data-bs-toggle="tab"
                                    data-bs-target="#security-user-detail-activity-pane"
                                    type="button"
                                    role="tab"
                                    aria-controls="security-user-detail-activity-pane"
                                    aria-selected="false"
                                >
                                    <i class="bi bi-activity" aria-hidden="true"></i>
                                    <span>Actividad</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button
                                    class="nav-link js-security-detail-tab-trigger"
                                    id="security-user-detail-devices-tab"
                                    data-bs-toggle="tab"
                                    data-bs-target="#security-user-detail-devices-pane"
                                    type="button"
                                    role="tab"
                                    aria-controls="security-user-detail-devices-pane"
                                    aria-selected="false"
                                >
                                    <i class="bi bi-pc-display" aria-hidden="true"></i>
                                    <span>Equipos</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button
                                    class="nav-link js-security-detail-tab-trigger"
                                    id="security-user-detail-audit-tab"
                                    data-bs-toggle="tab"
                                    data-bs-target="#security-user-detail-audit-pane"
                                    type="button"
                                    role="tab"
                                    aria-controls="security-user-detail-audit-pane"
                                    aria-selected="false"
                                >
                                    <i class="bi bi-journal-text" aria-hidden="true"></i>
                                    <span>Auditoria</span>
                                </button>
                            </li>
                        </ul>
                    </div>
                    <div class="tab-content product-form-tab-content security-users-detail-tab-content" id="securityUserDetailTabsContent">
                        <section class="tab-pane fade show active security-users-detail-tab-pane" id="security-user-detail-relations-pane" role="tabpanel" aria-labelledby="security-user-detail-relations-tab" tabindex="0">
                            <div class="security-users-detail-tab-pane-scroll">
                                <section class="security-users-detail-section">
                                    <h3>Relaciones</h3>
                                    <div class="security-users-detail-list js-security-user-detail-relations"></div>
                                </section>
                            </div>
                        </section>
                        <section class="tab-pane fade security-users-detail-tab-pane" id="security-user-detail-activity-pane" role="tabpanel" aria-labelledby="security-user-detail-activity-tab" tabindex="0">
                            <div class="security-users-detail-tab-pane-scroll">
                                <div class="security-users-detail-grid">
                                    <section class="security-users-detail-section">
                                        <h3>Sesiones</h3>
                                        <div class="security-users-detail-list js-security-user-detail-sessions"></div>
                                    </section>
                                    <section class="security-users-detail-section">
                                        <h3>Accesos recientes</h3>
                                        <div class="security-users-detail-list js-security-user-detail-attempts"></div>
                                    </section>
                                </div>
                            </div>
                        </section>
                        <section class="tab-pane fade security-users-detail-tab-pane" id="security-user-detail-devices-pane" role="tabpanel" aria-labelledby="security-user-detail-devices-tab" tabindex="0">
                            <div class="security-users-detail-tab-pane-scroll">
                                <section class="security-users-detail-section">
                                    <h3>Equipos y delivery</h3>
                                    <div class="security-users-detail-list js-security-user-detail-devices"></div>
                                </section>
                            </div>
                        </section>
                        <section class="tab-pane fade security-users-detail-tab-pane" id="security-user-detail-audit-pane" role="tabpanel" aria-labelledby="security-user-detail-audit-tab" tabindex="0">
                            <div class="security-users-detail-tab-pane-scroll">
                                <section class="security-users-detail-section">
                                    <h3>Auditoria reciente</h3>
                                    <div class="security-users-detail-list js-security-user-detail-audit"></div>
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

<div class="modal fade" id="securityUserScannerModal" tabindex="-1" aria-labelledby="securityUserScannerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="securityUserScannerModalLabel">Escanear codigo para buscar usuario</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="product-scanner-video-wrap">
                    <video class="js-security-user-scanner-video" playsinline muted></video>
                </div>
                <div class="row g-2 mt-2">
                    <div class="col-12 col-md-7">
                        <label for="security_user_scanner_camera" class="form-label mb-1">Camara</label>
                        <select id="security_user_scanner_camera" class="form-select js-security-user-scanner-camera"></select>
                    </div>
                    <div class="col-6 col-md-2 d-grid">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-security-user-scanner-start" title="Iniciar escaneo" aria-label="Iniciar escaneo">
                            <i class="bi bi-play-fill" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="col-6 col-md-2 d-grid">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-security-user-scanner-stop" title="Detener escaneo" aria-label="Detener escaneo">
                            <i class="bi bi-stop-fill" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="mt-3">
                    <label for="security_user_scanner_file" class="form-label">Escanear desde imagen</label>
                    <input type="file" id="security_user_scanner_file" class="form-control js-security-user-scanner-file" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp" capture="environment">
                </div>
                <p class="product-scanner-status js-security-user-scanner-status mb-0 mt-3">
                    Apunta la camara al codigo o QR para buscar usuarios rapidamente.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
