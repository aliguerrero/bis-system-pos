@extends('layouts.app')

@section('content')
@php
    $isMobileReader = request()->boolean('movil');
    $requestedMode = strtolower((string) request()->query('modo', ''));
    $initialMode = $isMobileReader ? 'mobile' : ($requestedMode === 'mobile' ? 'mobile' : 'desktop');
@endphp
<section class="page-hero">
    <div>
        <p class="page-kicker mb-2">Inventario</p>
        <h1 class="page-title mb-2">Lector movil remoto</h1>
        <p class="page-description mb-0">
            Vincula un movil como lector de codigo/QR para enviar lecturas al equipo de escritorio en tiempo real.
        </p>
    </div>
</section>

<section
    id="remote-scanner-app"
    class="remote-scanner-layout"
    data-equipos-url="{{ route('inventario.lector-remoto.equipos') }}"
    data-session-create-url="{{ route('inventario.lector-remoto.sesiones.store') }}"
    data-session-status-url="{{ route('inventario.lector-remoto.sesiones.status') }}"
    data-session-close-url="{{ route('inventario.lector-remoto.sesiones.cerrar') }}"
    data-connect-url="{{ route('inventario.lector-remoto.sesiones.conectar') }}"
    data-heartbeat-url="{{ route('inventario.lector-remoto.sesiones.heartbeat') }}"
    data-scan-url="{{ route('inventario.lector-remoto.sesiones.scan') }}"
    data-disconnect-url="{{ route('inventario.lector-remoto.sesiones.desconectar') }}"
    data-dashboard-url="{{ route('dashboard') }}"
    data-initial-enlace="{{ (string) request()->query('enlace', '') }}"
    data-initial-codigo="{{ (string) request()->query('codigo', '') }}"
    data-mobile-mode="{{ request()->boolean('movil') ? '1' : '0' }}"
    data-initial-mode="{{ $initialMode }}"
    data-ui-mode="{{ $initialMode }}"
    data-default-equipo-id="{{ isset($equipoActual['id']) ? (int) $equipoActual['id'] : '' }}"
    data-default-equipo-codigo="{{ isset($equipoActual['codigo']) ? (string) $equipoActual['codigo'] : '' }}"
    data-heartbeat-timeout="{{ (int) ($heartbeatTimeoutSeconds ?? 90) }}"
>
    @if (! $isMobileReader)
        <div class="products-card remote-mode-card mb-3">
            <div class="remote-mode-switch js-remote-mode-switch" role="tablist" aria-label="Modo de trabajo lector remoto">
                <button
                    type="button"
                    class="remote-mode-btn js-remote-mode-btn {{ $initialMode === 'desktop' ? 'is-active' : '' }}"
                    data-remote-mode="desktop"
                    role="tab"
                    aria-selected="{{ $initialMode === 'desktop' ? 'true' : 'false' }}"
                >
                    <i class="bi bi-pc-display-horizontal" aria-hidden="true"></i>
                    <span>Equipo escritorio</span>
                </button>
                <button
                    type="button"
                    class="remote-mode-btn js-remote-mode-btn {{ $initialMode === 'mobile' ? 'is-active' : '' }}"
                    data-remote-mode="mobile"
                    role="tab"
                    aria-selected="{{ $initialMode === 'mobile' ? 'true' : 'false' }}"
                >
                    <i class="bi bi-phone" aria-hidden="true"></i>
                    <span>Este equipo sera lector</span>
                </button>
            </div>
        </div>
    @endif

    <div class="remote-scanner-grid">
        <article class="products-card remote-scanner-card remote-desktop-card">
            <header class="remote-card-header">
                <div>
                    <h2 class="remote-card-title">Panel escritorio</h2>
                    <p class="remote-card-subtitle mb-0">Genera el enlace para que un solo movil se conecte como lector.</p>
                </div>
                <span class="table-status is-warning js-remote-session-status">Sin enlace</span>
            </header>

            <div class="row g-3 align-items-end mt-1">
                <div class="col-12 col-md-7">
                    <label for="remote_equipo_id" class="form-label">Equipo destino</label>
                    <select id="remote_equipo_id" class="form-select js-remote-equipo-select">
                        <option value="">Selecciona un equipo</option>
                    </select>
                </div>
                <div class="col-12 col-md-5 d-flex gap-2">
                    <button type="button" class="btn page-btn-soft btn-icon-only js-remote-refresh-equipos" title="Actualizar equipos" aria-label="Actualizar equipos">
                        <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn page-btn-primary flex-grow-1 js-remote-create-session">
                        Generar enlace
                    </button>
                </div>
            </div>

            <div class="remote-pair-wrap mt-3">
                <div class="remote-pair-code-box">
                    <p class="remote-pair-label mb-1">Codigo de enlace</p>
                    <p class="remote-pair-code mb-0 js-remote-pair-code">---</p>
                    <small class="text-muted js-remote-pair-expire">Sin enlace activo</small>
                </div>
                <div class="remote-pair-qr">
                    <canvas class="js-remote-pair-qr" width="180" height="180"></canvas>
                </div>
            </div>

            <div class="remote-pair-url mt-2">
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
                <button type="button" class="btn btn-sm page-btn-soft ms-auto js-remote-close-session">
                    Desconectar lector
                </button>
            </div>

            <div class="remote-events mt-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h3 class="remote-events-title mb-0">Ultimas lecturas recibidas</h3>
                    <small class="text-muted js-remote-events-count">0 eventos</small>
                </div>
                <div class="remote-events-list js-remote-events-list">
                    <p class="text-muted mb-0">Sin eventos recientes.</p>
                </div>
            </div>
        </article>

        <article class="products-card remote-scanner-card remote-mobile-card">
            <header class="remote-card-header">
                <div>
                    <h2 class="remote-card-title">Modo lector movil</h2>
                    <p class="remote-card-subtitle mb-0">Conecta este dispositivo y usa la camara trasera para escanear.</p>
                </div>
            </header>

            <div class="remote-camera-wrap mt-2">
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
                        <button
                            type="button"
                            class="btn page-btn-soft btn-icon-only remote-reader-exit-btn js-remote-reader-exit"
                            title="Salir del lector"
                            aria-label="Salir del lector"
                        >
                            <i class="bi bi-x-lg" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="remote-reader-side-actions">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-remote-camera-torch" title="Encender flash" aria-label="Encender flash" disabled>
                            <i class="bi bi-lightning-charge" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="btn page-btn-soft btn-icon-only js-remote-camera-toggle" title="Encender o apagar camara" aria-label="Encender o apagar camara">
                            <i class="bi bi-camera-video" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="remote-reader-connect-panel">
                        <div class="remote-reader-connect-row">
                            <button type="button" class="btn page-btn-primary remote-reader-qr-btn js-remote-scan-link-qr" title="Escanear QR de enlace" aria-label="Escanear QR de enlace">
                                <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                                <span>Escanear QR</span>
                            </button>
                            <button type="button" class="btn page-btn-soft btn-icon-only js-remote-manual-toggle" title="Conectar con codigo" aria-label="Conectar con codigo">
                                <i class="bi bi-keyboard" aria-hidden="true"></i>
                            </button>
                            <button type="button" class="btn page-btn-soft btn-icon-only js-remote-mobile-disconnect" title="Desconectar lector" aria-label="Desconectar lector">
                                <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="remote-reader-manual-wrap js-remote-manual-wrap" hidden>
                            <label for="remote_enlace_token" class="form-label">Codigo o token</label>
                            <div class="input-group input-group-sm">
                                <input
                                    id="remote_enlace_token"
                                    type="text"
                                    class="form-control js-remote-enlace-token"
                                    maxlength="120"
                                    placeholder="Escribe codigo/token y conecta"
                                    autocomplete="off"
                                >
                                <button type="button" class="btn page-btn-soft js-remote-mobile-connect">Conectar</button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="remote-camera-controls mt-2">
                    <select class="form-select js-remote-camera-off-min" aria-label="Autoapagado de camara">
                        <option value="1">Autoapagado 1 min</option>
                        <option value="2" selected>Autoapagado 2 min</option>
                        <option value="3">Autoapagado 3 min</option>
                        <option value="5">Autoapagado 5 min</option>
                    </select>
                </div>
                <p class="remote-camera-hint mb-0 mt-2">Toca sobre la vista para reenfocar cuando lo necesites.</p>
                <p class="product-scanner-status js-remote-camera-status mb-0 mt-2">
                    Esperando conexion para iniciar escaneo.
                </p>
            </div>

            <div class="remote-mobile-events mt-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h3 class="remote-events-title mb-0">Lecturas en esta sesion</h3>
                    <small class="text-muted js-remote-mobile-count">0</small>
                </div>
                <div class="remote-events-list js-remote-mobile-list">
                    <p class="text-muted mb-0">Sin lecturas por ahora.</p>
                </div>
            </div>
        </article>
    </div>
</section>
@endsection
