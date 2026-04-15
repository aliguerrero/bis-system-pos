@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content')
@php
    $isMobileReader = request()->boolean('movil');
    $requestedMode = strtolower((string) request()->query('modo', ''));
    $initialMode = $isMobileReader ? 'mobile' : ($requestedMode === 'mobile' ? 'mobile' : 'desktop');
    $landingUrl = app(\App\Support\UserAccessService::class)->resolveLandingUrlForUser(auth()->user());
    $equipoId = isset($equipoActual['id']) ? (int) $equipoActual['id'] : 0;
    $equipoCode = trim((string) ($equipoActual['codigo'] ?? ''));
    $equipoName = trim((string) ($equipoActual['nombre'] ?? ''));
    $equipoLabel = implode(' | ', array_values(array_filter([$equipoCode, $equipoName], static fn ($value) => $value !== '')));
@endphp

@unless ($isMobileReader)
<section class="page-hero remote-scanner-hero">
    <div>
        <p class="page-kicker mb-2">Inventario</p>
        <h1 class="page-title mb-2">Lector movil remoto</h1>
    </div>
</section>
@endunless

<section
    id="remote-scanner-app"
    class="products-layout remote-scanner-layout{{ $isMobileReader ? ' is-mobile-reader-route' : '' }}"
    data-equipos-url="{{ route('inventario.lector-remoto.equipos') }}"
    data-session-create-url="{{ route('inventario.lector-remoto.sesiones.store') }}"
    data-session-status-url="{{ route('inventario.lector-remoto.sesiones.status') }}"
    data-session-close-url="{{ route('inventario.lector-remoto.sesiones.cerrar') }}"
    data-connect-url="{{ route('inventario.lector-remoto.sesiones.conectar') }}"
    data-heartbeat-url="{{ route('inventario.lector-remoto.sesiones.heartbeat') }}"
    data-scan-url="{{ route('inventario.lector-remoto.sesiones.scan') }}"
    data-disconnect-url="{{ route('inventario.lector-remoto.sesiones.desconectar') }}"
    data-dashboard-url="{{ $landingUrl }}"
    data-initial-enlace="{{ (string) request()->query('enlace', '') }}"
    data-initial-codigo="{{ (string) request()->query('codigo', '') }}"
    data-mobile-mode="{{ $isMobileReader ? '1' : '0' }}"
    data-initial-mode="{{ $initialMode }}"
    data-ui-mode="{{ $initialMode }}"
    data-default-equipo-id="{{ $equipoId > 0 ? $equipoId : '' }}"
    data-default-equipo-codigo="{{ $equipoCode }}"
    data-default-equipo-nombre="{{ $equipoName }}"
    data-default-equipo-label="{{ $equipoLabel }}"
    data-heartbeat-timeout="{{ (int) ($heartbeatTimeoutSeconds ?? 90) }}"
>
    @unless ($isMobileReader)
    <article class="products-card remote-launch-card">
        <div class="remote-launch-hero">
            <div class="remote-launch-copy">
                <span class="remote-launch-kicker">Centro universal de lectura</span>
                <h2 class="remote-launch-title">Genera el QR para este equipo o conviertelo en lector inmediato con una vista fullscreen.</h2>
            </div>

            <div class="remote-launch-status-grid">
                <article class="remote-launch-status-card">
                    <small>Equipo actual</small>
                    <strong class="js-remote-equipo-label">{{ $equipoLabel !== '' ? $equipoLabel : 'Equipo no resuelto' }}</strong>
                </article>
                <article class="remote-launch-status-card">
                    <small>Estado del enlace</small>
                    <strong class="js-remote-session-status-summary">Sin enlace</strong>
                </article>
                <article class="remote-launch-status-card">
                    <small>Puente global</small>
                    <strong>Listo para campos editables</strong>
                </article>
                <article class="remote-launch-status-card">
                    <small>Lector enlazado</small>
                    <strong class="js-remote-linked-device-summary">Sin lector conectado</strong>
                </article>
            </div>
        </div>

        <div class="remote-launch-grid">
            <article class="remote-launch-tile is-pair">
                <div class="remote-launch-tile-icon" aria-hidden="true">
                    <i class="bi bi-router"></i>
                </div>
                <div class="remote-launch-tile-body">
                    <p class="remote-launch-tile-kicker mb-2">Centro de enlace</p>
                    <h3 class="remote-launch-tile-title">Generar QR para este equipo</h3>
                </div>
                <div class="remote-launch-tile-footer">
                    <button type="button" class="btn page-btn-primary js-remote-open-pair-center">
                        <i class="bi bi-qr-code" aria-hidden="true"></i>
                        <span>Abrir centro de enlace</span>
                    </button>
                </div>
            </article>

            <article class="remote-launch-tile is-reader">
                <div class="remote-launch-tile-icon" aria-hidden="true">
                    <i class="bi bi-upc-scan"></i>
                </div>
                <div class="remote-launch-tile-body">
                    <p class="remote-launch-tile-kicker mb-2">Scanner local</p>
                    <h3 class="remote-launch-tile-title">Usar este equipo como lector</h3>
                </div>
                <div class="remote-launch-tile-footer">
                    <button type="button" class="btn page-btn-primary js-remote-open-reader">
                        <i class="bi bi-camera-video" aria-hidden="true"></i>
                        <span>Abrir lector fullscreen</span>
                    </button>
                </div>
            </article>
        </div>

        <div class="remote-launch-monitor">
            <div class="remote-launch-monitor-head">
                <div>
                    <p class="remote-launch-monitor-kicker mb-1">Monitor rapido</p>
                    <h3 class="remote-launch-monitor-title mb-0">Resumen vivo del equipo actual</h3>
                </div>
                <button
                    type="button"
                    class="btn page-btn-soft btn-icon-only js-remote-refresh-equipos"
                    title="Actualizar estado"
                    aria-label="Actualizar estado"
                >
                    <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                </button>
            </div>

            <div class="remote-launch-monitor-grid">
                <article class="remote-launch-monitor-item">
                    <span>Heartbeat</span>
                    <strong class="js-remote-heartbeat-summary">Heartbeat: sin datos</strong>
                </article>
                <article class="remote-launch-monitor-item">
                    <span>Eventos recibidos</span>
                    <strong class="js-remote-events-count-summary">0 eventos</strong>
                </article>
                <article class="remote-launch-monitor-item">
                    <span>Flujo recomendado</span>
                    <strong>Enlaza, escanea y escribe donde estes enfocado</strong>
                </article>
            </div>
        </div>
    </article>
    @endunless

    <div class="modal fade remote-pair-center-modal" id="remotePairCenterModal" tabindex="-1" aria-labelledby="remotePairCenterModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable modal-fullscreen-lg-down">
            <div class="modal-content remote-pair-center-content">
                <div class="modal-header remote-modal-header">
                    <div>
                        <p class="remote-modal-kicker mb-1">Centro de enlace</p>
                        <h2 class="modal-title fs-5" id="remotePairCenterModalLabel">QR y estado del equipo actual</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body remote-pair-center-body">
                    <section class="remote-pair-current">
                        <div>
                            <p class="remote-pair-current-kicker mb-1">Destino configurado</p>
                            <h3 class="remote-pair-current-title js-remote-equipo-label mb-1">{{ $equipoLabel !== '' ? $equipoLabel : 'Equipo no resuelto' }}</h3>
                        </div>
                        <span class="table-status is-danger js-remote-session-status">Sin enlace</span>
                    </section>

                    <section class="remote-pair-toolbar">
                        <div class="ventas-toolbar-action-cluster remote-pair-toolbar-cluster" role="group" aria-label="Acciones del centro de enlace">
                            <button
                                type="button"
                                class="btn page-btn-soft remote-toolbar-btn js-remote-refresh-equipos"
                                title="Actualizar estado"
                                aria-label="Actualizar estado"
                            >
                                <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                                <span>Actualizar</span>
                            </button>
                            <button
                                type="button"
                                class="btn page-btn-primary remote-toolbar-btn remote-pair-action-main js-remote-create-session"
                                title="Generar enlace"
                                aria-label="Generar enlace"
                            >
                                <i class="bi bi-stars" aria-hidden="true"></i>
                                <span>Generar</span>
                            </button>
                            <button
                                type="button"
                                class="btn page-btn-soft remote-toolbar-btn js-remote-copy-link"
                                title="Copiar enlace"
                                aria-label="Copiar enlace"
                            >
                                <i class="bi bi-clipboard" aria-hidden="true"></i>
                                <span>Copiar</span>
                            </button>
                            <button
                                type="button"
                                class="btn page-btn-danger remote-toolbar-btn js-remote-close-session"
                                title="Cerrar enlace"
                                aria-label="Cerrar enlace"
                            >
                                <i class="bi bi-x-octagon" aria-hidden="true"></i>
                                <span>Cerrar</span>
                            </button>
                        </div>
                    </section>

                    <section class="remote-pair-grid">
                        <article class="remote-pair-main-card">
                            <div class="remote-pair-code-box">
                                <p class="remote-pair-label mb-1">Codigo de enlace</p>
                                <p class="remote-pair-code mb-0 js-remote-pair-code">---</p>
                                <small class="text-muted js-remote-pair-expire">Sin enlace activo</small>
                            </div>

                            <div class="remote-pair-url mt-3">
                                <label for="remote_pair_url" class="form-label mb-1">Enlace rapido para movil</label>
                                <div class="input-group">
                                    <input id="remote_pair_url" type="text" class="form-control js-remote-pair-url" readonly value="">
                                    <button type="button" class="btn page-btn-soft btn-icon-only js-remote-copy-link" title="Copiar enlace" aria-label="Copiar enlace">
                                        <i class="bi bi-clipboard" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="remote-session-meta mt-3">
                                <span class="products-mobile-chip">
                                    <i class="bi bi-phone" aria-hidden="true"></i>
                                    <span class="js-remote-linked-device">Sin lector conectado</span>
                                </span>
                                <span class="products-mobile-chip">
                                    <i class="bi bi-activity" aria-hidden="true"></i>
                                    <span class="js-remote-heartbeat-label">Heartbeat: sin datos</span>
                                </span>
                            </div>
                        </article>

                        <article class="remote-pair-qr-card">
                            <div class="remote-pair-qr">
                                <canvas class="js-remote-pair-qr" width="220" height="220"></canvas>
                            </div>
                        </article>
                    </section>

                    <section class="remote-events mt-4">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <h3 class="remote-events-title mb-0">Ultimas lecturas recibidas</h3>
                            <small class="text-muted js-remote-events-count">0 eventos</small>
                        </div>
                        <div class="remote-events-list js-remote-events-list">
                            <p class="text-muted mb-0">Sin eventos recientes.</p>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade remote-reader-modal" id="remoteReaderModal" tabindex="-1" aria-labelledby="remoteReaderModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-fullscreen remote-reader-modal-dialog">
            <div class="modal-content remote-reader-modal-content">
                <div class="remote-reader-shell">
                    <section class="remote-reader-panel">
                        <header class="remote-reader-panel-head">
                            <div>
                                <p class="remote-reader-panel-kicker mb-1">Lector</p>
                                <h2 class="remote-reader-panel-title mb-0" id="remoteReaderModalLabel">Scanner remoto</h2>
                            </div>
                            <button
                                type="button"
                                class="btn page-btn-soft remote-reader-close-btn js-remote-reader-exit"
                                title="Cerrar lector"
                                aria-label="Cerrar lector"
                            >
                                <i class="bi bi-x-lg" aria-hidden="true"></i>
                            </button>
                        </header>

                        <div class="remote-reader-panel-status">
                            <span class="table-status is-danger remote-reader-connection js-remote-mobile-status">Desconectado</span>
                            <span class="products-mobile-chip">
                                <i class="bi bi-broadcast" aria-hidden="true"></i>
                                <span>Input activo</span>
                            </span>
                        </div>

                        <div class="remote-reader-panel-actions">
                            <button type="button" class="btn page-btn-primary remote-toolbar-btn remote-reader-qr-btn js-remote-scan-link-qr" title="Escanear QR de enlace" aria-label="Escanear QR de enlace">
                                <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                                <span>QR</span>
                            </button>
                            <div class="ventas-toolbar-action-cluster remote-reader-toolbar-cluster" role="group" aria-label="Acciones del lector">
                                <button type="button" class="btn page-btn-soft remote-toolbar-btn js-remote-manual-toggle" title="Conectar con codigo" aria-label="Conectar con codigo">
                                    <i class="bi bi-keyboard" aria-hidden="true"></i>
                                    <span>Codigo</span>
                                </button>
                                <button type="button" class="btn page-btn-soft remote-toolbar-btn js-remote-camera-toggle" title="Encender o apagar camara" aria-label="Encender o apagar camara">
                                    <i class="bi bi-camera-video" aria-hidden="true"></i>
                                    <span>Camara</span>
                                </button>
                                <button type="button" class="btn page-btn-soft remote-toolbar-btn js-remote-camera-torch" title="Encender flash" aria-label="Encender flash" disabled>
                                    <i class="bi bi-lightning-charge" aria-hidden="true"></i>
                                    <span>Flash</span>
                                </button>
                                <button type="button" class="btn page-btn-danger remote-toolbar-btn js-remote-mobile-disconnect" title="Desconectar lector" aria-label="Desconectar lector">
                                    <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                                    <span>Descon.</span>
                                </button>
                            </div>
                        </div>

                        <div class="remote-reader-manual-wrap js-remote-manual-wrap" hidden>
                            <label for="remote_enlace_token" class="form-label">Codigo o token</label>
                            <div class="input-group">
                                <input
                                    id="remote_enlace_token"
                                    type="text"
                                    class="form-control js-remote-enlace-token"
                                    maxlength="120"
                                    placeholder="Escribe codigo, token o pega la URL del enlace"
                                    autocomplete="off"
                                >
                                <button type="button" class="btn page-btn-primary js-remote-mobile-connect">Conectar</button>
                            </div>
                        </div>

                        <div class="remote-reader-settings">
                            <label class="form-label mb-1" for="remote_camera_auto_off">Autoapagado de camara</label>
                            <select id="remote_camera_auto_off" class="form-select js-remote-camera-off-min" aria-label="Autoapagado de camara">
                                <option value="1">Autoapagado 1 min</option>
                                <option value="2" selected>Autoapagado 2 min</option>
                                <option value="3">Autoapagado 3 min</option>
                                <option value="5">Autoapagado 5 min</option>
                            </select>
                        </div>

                        <div class="remote-mobile-events mt-3">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                <h3 class="remote-events-title mb-0">Lecturas en esta sesion</h3>
                                <small class="text-muted js-remote-mobile-count">0</small>
                            </div>
                            <div class="remote-events-list js-remote-mobile-list">
                                <p class="text-muted mb-0">Sin lecturas por ahora.</p>
                            </div>
                        </div>
                    </section>

                    <section class="remote-reader-stage-shell">
                        <div class="product-scanner-video-wrap remote-camera-video-wrap remote-reader-stage js-remote-camera-wrap">
                            <video class="js-remote-camera-video" playsinline muted></video>
                            <button
                                type="button"
                                class="remote-reader-tap-layer js-remote-camera-refocus"
                                title="Toca para reenfocar"
                                aria-label="Toca para reenfocar"
                            ></button>
                            <div class="remote-reader-overlay" aria-hidden="true">
                                <span class="remote-reader-corner is-tl"></span>
                                <span class="remote-reader-corner is-tr"></span>
                                <span class="remote-reader-corner is-bl"></span>
                                <span class="remote-reader-corner is-br"></span>
                            </div>
                            <div class="remote-reader-topbar">
                                <span class="table-status is-danger remote-reader-connection js-remote-mobile-status">Desconectado</span>
                            </div>
                        </div>

                        <p class="product-scanner-status js-remote-camera-status mb-0 mt-3">
                            Esperando conexion para iniciar escaneo.
                        </p>
                    </section>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
