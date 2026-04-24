@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('title', 'Monitoreo de Equipos')
@section('content_class', 'security-contained-scroll-content')

@section('content')
<section
    id="equipos-monitor-app"
    class="products-layout equipos-monitor-layout"
    data-is-embed="{{ request()->boolean('embed') ? '1' : '0' }}"
    data-list-url="{{ route('inventario.equipos-monitor.list') }}"
    data-show-url-template="{{ route('inventario.equipos-monitor.show', ['equipo' => '__ID__']) }}"
    data-frame-url-template="{{ route('inventario.equipos-monitor.frame', ['equipo' => '__ID__']) }}"
    data-update-name-url-template="{{ route('inventario.equipos-monitor.rename', ['equipo' => '__ID__']) }}"
    data-block-url-template="{{ route('inventario.equipos-monitor.block', ['equipo' => '__ID__']) }}"
    data-unblock-url-template="{{ route('inventario.equipos-monitor.unblock', ['equipo' => '__ID__']) }}"
    data-delete-url-template="{{ route('inventario.equipos-monitor.destroy', ['equipo' => '__ID__']) }}"
    data-can-edit="{{ $canEdit ? '1' : '0' }}"
>
    <article class="products-card equipos-monitor-card">
        <div class="products-toolbar">
            <div class="products-toolbar-main">
                <div class="inventory-toolbar-copy equipos-monitor-toolbar-copy">
                    <span class="page-kicker mb-1">Seguridad</span>
                    <strong>Equipos</strong>
                </div>
                <div class="ventas-toolbar-action-cluster products-toolbar-actions equipos-monitor-toolbar-actions" role="group" aria-label="Acciones de equipos">
                    <button type="button" class="btn page-btn-soft btn-icon-only js-equipos-refresh" title="Actualizar equipos" aria-label="Actualizar equipos">
                        <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn page-btn-soft btn-icon-only js-equipos-fullscreen" title="Pantalla completa" aria-label="Pantalla completa" aria-pressed="false">
                        <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>

        <details class="ventas-control-disclosure inventory-control-disclosure equipos-monitor-control-disclosure">
            <summary class="ventas-control-disclosure-summary">
                <span><i class="bi bi-search" aria-hidden="true"></i> Busqueda</span>
                <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
            </summary>
            <div class="ventas-control-disclosure-body">
                <div class="products-search-shell">
                    <div class="equipos-monitor-search-row">
                        <div class="products-search-input-wrap">
                            <input
                                type="search"
                                class="form-control products-search js-equipos-q"
                                placeholder="Buscar por codigo, nombre, usuario, equipo o dispositivo..."
                                maxlength="140"
                                autocomplete="off"
                            >
                            <button
                                type="button"
                                class="btn page-btn-soft btn-icon-only products-search-scan-btn js-equipos-search-scanner"
                                title="Escanear para buscar equipo"
                                aria-label="Escanear para buscar equipo"
                                aria-hidden="true"
                                disabled
                            >
                                <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                            </button>
                        </div>
                        <select class="form-select products-search-type js-equipos-estado" aria-label="Filtrar equipos por estado">
                            <option value="">Todos los estados</option>
                            <option value="activo">En vivo</option>
                            <option value="desconectado">Desconectados</option>
                            <option value="bloqueado">Bloqueados</option>
                        </select>
                        <select class="form-select products-search-type js-equipos-tipo" aria-label="Filtrar equipos por tipo">
                            <option value="">Todos los tipos</option>
                            <option value="permanente">Permanentes</option>
                            <option value="invitado">Invitados</option>
                        </select>
                        <span class="equipos-monitor-server-chip" title="Hora del servidor">
                            <i class="bi bi-clock-history" aria-hidden="true"></i>
                            <span class="js-equipos-server-time">--</span>
                        </span>
                    </div>
                </div>
            </div>
        </details>

        <details class="ventas-control-disclosure inventory-control-disclosure equipos-monitor-summary-disclosure">
            <summary class="ventas-control-disclosure-summary">
                <span><i class="bi bi-clipboard-data" aria-hidden="true"></i> Resumen</span>
                <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
            </summary>
            <div class="ventas-control-disclosure-body">
                <div class="products-inline-kpis equipos-monitor-summary" aria-label="Resumen de equipos">
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Equipos</span>
                        <strong class="products-inline-kpi-value js-equipos-kpi-total">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">En vivo</span>
                        <strong class="products-inline-kpi-value js-equipos-kpi-online">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Bloqueados</span>
                        <strong class="products-inline-kpi-value js-equipos-kpi-blocked">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Desconectados</span>
                        <strong class="products-inline-kpi-value js-equipos-kpi-offline">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Permanentes</span>
                        <strong class="products-inline-kpi-value js-equipos-kpi-permanent">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Invitados</span>
                        <strong class="products-inline-kpi-value js-equipos-kpi-guest">0</strong>
                    </article>
                </div>
            </div>
        </details>

        <div class="products-mobile-cards equipos-monitor-mobile-cards js-equipos-mobile-cards"></div>

        <div class="products-table-wrap equipos-monitor-table-wrap">
            <div class="table-responsive">
                <table class="table products-table equipos-monitor-table mb-0">
                    <thead>
                        <tr>
                            <th>Estado</th>
                            <th>Equipo</th>
                            <th>Usuario</th>
                            <th>Actividad del usuario</th>
                            <th>Ultimo latido</th>
                            <th>Plataforma</th>
                            <th>IP</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="js-equipos-rows">
                        <tr>
                            <td colspan="8" class="py-4 text-muted">Cargando equipos...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="master-pagination products-pagination js-equipos-pagination mt-3"></div>
    </article>
</section>

<div class="modal fade" id="equipoNameModal" tabindex="-1" aria-labelledby="equipoNameModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form class="js-equipo-name-form" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="equipoNameModalLabel">Nombre del equipo</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" class="js-equipo-name-id" name="id">
                    <label for="equipo_nombre_visible" class="form-label">Nombre visible</label>
                    <input
                        type="text"
                        class="form-control js-equipo-name-input"
                        id="equipo_nombre_visible"
                        name="nombre_visible"
                        maxlength="120"
                        placeholder="Ej: Recepcion oficina principal"
                        autocomplete="off"
                        required
                    >
                    <div class="invalid-feedback js-equipo-name-error"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn page-btn-soft btn-icon-only" data-bs-dismiss="modal" title="Cerrar" aria-label="Cerrar">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                    <button type="submit" class="btn page-btn-primary btn-icon-only js-equipo-name-submit" title="Guardar nombre" aria-label="Guardar nombre">
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="equipoDetailModal" tabindex="-1" aria-labelledby="equipoDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable modal-fullscreen-lg-down">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title fs-5 js-equipo-detail-title" id="equipoDetailModalLabel">Monitoreo del equipo</h2>
                    <p class="mb-0 small text-muted js-equipo-detail-subtitle">Escritorio del equipo y control seguro.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body equipos-monitor-detail-body">
                <div class="equipos-monitor-detail-hero js-equipo-detail-hero"></div>
                <div class="equipos-monitor-detail-grid">
                    <section class="equipos-monitor-detail-section equipos-monitor-detail-section-wide">
                        <h3>Escritorio en vivo del equipo</h3>
                        <div class="equipos-monitor-visual js-equipo-detail-visual"></div>
                    </section>
                    <section class="equipos-monitor-detail-section">
                        <h3>Relaciones</h3>
                        <div class="equipos-monitor-detail-list js-equipo-detail-relations"></div>
                    </section>
                </div>
            </div>
            <div class="modal-footer">
                <div class="equipos-monitor-detail-actions">
                    <button type="button" class="btn page-btn-soft btn-icon-only js-equipo-detail-edit" title="Editar nombre" aria-label="Editar nombre">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn page-btn-danger btn-icon-only js-equipo-detail-block" title="Bloquear acceso" aria-label="Bloquear acceso">
                        <i class="bi bi-shield-lock-fill" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn page-btn-primary btn-icon-only js-equipo-detail-unblock" title="Desbloquear acceso" aria-label="Desbloquear acceso">
                        <i class="bi bi-shield-check" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn page-btn-danger btn-icon-only js-equipo-detail-delete" title="Eliminar equipo" aria-label="Eliminar equipo">
                        <i class="bi bi-trash3-fill" aria-hidden="true"></i>
                    </button>
                </div>
                <button type="button" class="btn page-btn-soft btn-icon-only" data-bs-dismiss="modal" title="Cerrar" aria-label="Cerrar">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="equipoScannerModal" tabindex="-1" aria-labelledby="equipoScannerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="equipoScannerModalLabel">Escanear codigo para buscar equipo</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="product-scanner-video-wrap">
                    <video class="js-equipo-scanner-video" playsinline muted></video>
                </div>
                <div class="row g-2 mt-2">
                    <div class="col-12 col-md-7">
                        <label for="equipo_scanner_camera" class="form-label mb-1">Camara</label>
                        <select id="equipo_scanner_camera" class="form-select js-equipo-scanner-camera"></select>
                    </div>
                    <div class="col-6 col-md-2 d-grid">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-equipo-scanner-start" title="Iniciar escaneo" aria-label="Iniciar escaneo">
                            <i class="bi bi-play-fill" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="col-6 col-md-2 d-grid">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-equipo-scanner-stop" title="Detener escaneo" aria-label="Detener escaneo">
                            <i class="bi bi-stop-fill" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="mt-3">
                    <label for="equipo_scanner_file" class="form-label">Escanear desde imagen</label>
                    <input type="file" id="equipo_scanner_file" class="form-control js-equipo-scanner-file" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp" capture="environment">
                </div>
                <p class="product-scanner-status js-equipo-scanner-status mb-0 mt-3">
                    Apunta la camara al codigo o QR del equipo para buscarlo rapidamente.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
