@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('title', 'Agente del Equipo')

@section('content')
<section
    id="equipos-monitor-agent-app"
    class="products-layout equipos-monitor-layout equipos-monitor-agent-layout"
    data-is-embed="{{ $isEmbed ? '1' : '0' }}"
    data-sessions-url="{{ route('inventario.equipos-monitor.agent.sessions') }}"
    data-offer-url-template="{{ route('inventario.equipos-monitor.agent.offer', ['session' => '__ID__']) }}"
    data-host-candidate-url-template="{{ route('inventario.equipos-monitor.agent.host-candidate', ['session' => '__ID__']) }}"
    data-close-url-template="{{ route('inventario.equipos-monitor.agent.close', ['session' => '__ID__']) }}"
>
    <article class="products-card equipos-monitor-card equipos-monitor-agent-card">
        <div class="products-toolbar">
            <div class="products-toolbar-main">
                <div class="inventory-toolbar-copy equipos-monitor-toolbar-copy">
                    <span class="page-kicker mb-1">Seguridad</span>
                    <strong>Agente del Equipo</strong>
                </div>
                <div class="ventas-toolbar-action-cluster products-toolbar-actions equipos-monitor-toolbar-actions" role="group" aria-label="Acciones del agente">
                    <button type="button" class="btn page-btn-soft btn-icon-only js-equipo-agent-refresh" title="Actualizar estado" aria-label="Actualizar estado">
                        <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn page-btn-soft btn-icon-only js-equipo-agent-fullscreen" title="Pantalla completa" aria-label="Pantalla completa">
                        <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn page-btn-primary btn-icon-only js-equipo-agent-start" title="Compartir escritorio completo" aria-label="Compartir escritorio completo">
                        <i class="bi bi-display" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn page-btn-danger btn-icon-only js-equipo-agent-stop" title="Detener transmision" aria-label="Detener transmision">
                        <i class="bi bi-stop-fill" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>

        <details class="ventas-control-disclosure inventory-control-disclosure equipos-monitor-summary-disclosure">
            <summary class="ventas-control-disclosure-summary">
                <span><i class="bi bi-pc-display-horizontal" aria-hidden="true"></i> Equipo actual</span>
                <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
            </summary>
            <div class="ventas-control-disclosure-body">
                <div class="products-inline-kpis equipos-monitor-summary" aria-label="Estado del equipo">
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Equipo</span>
                        <strong class="products-inline-kpi-value js-equipo-agent-name">{{ $equipo['nombre_visible'] ?? $equipo['nombre'] ?? 'Sin equipo' }}</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Codigo</span>
                        <strong class="products-inline-kpi-value js-equipo-agent-code">{{ $equipo['codigo'] ?? '--' }}</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">IP</span>
                        <strong class="products-inline-kpi-value js-equipo-agent-ip">{{ $equipo['ip_ultima'] ?? '--' }}</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Estado</span>
                        <strong class="products-inline-kpi-value js-equipo-agent-status">Inactivo</strong>
                    </article>
                </div>
            </div>
        </details>

        <div class="equipos-monitor-agent-grid">
            <section class="equipos-monitor-detail-section equipos-monitor-detail-section-wide">
                <h3>Escritorio compartido del equipo</h3>
                <div class="equipos-monitor-agent-preview">
                    <video class="js-equipo-agent-video" autoplay muted playsinline></video>
                    <div class="equipos-monitor-agent-overlay">
                        <strong class="js-equipo-agent-overlay-title">Comparte el escritorio completo para habilitar monitoreo en vivo.</strong>
                        <span class="js-equipo-agent-overlay-text">El navegador pedira permiso para compartir la pantalla de este equipo.</span>
                    </div>
                </div>
            </section>

            <section class="equipos-monitor-detail-section">
                <h3>Solicitudes del monitor</h3>
                <p class="equipos-monitor-agent-help mb-2">Cuando llegue una solicitud, usa el boton verde para aceptar el monitoreo y compartir el escritorio de este equipo.</p>
                <div class="equipos-monitor-detail-list js-equipo-agent-sessions">
                    <div class="equipos-monitor-detail-empty">Sin solicitudes activas.</div>
                </div>
            </section>
        </div>
    </article>
</section>

<div class="modal fade" id="equipoAgentRequestModal" tabindex="-1" aria-labelledby="equipoAgentRequestModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title fs-5" id="equipoAgentRequestModalLabel">Solicitud de monitoreo</h2>
                    <p class="mb-0 small text-muted js-equipo-agent-request-subtitle">El monitor central solicita ver el escritorio de este equipo.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="equipos-monitor-agent-request-card">
                    <strong class="js-equipo-agent-request-title">Hay una solicitud pendiente.</strong>
                    <p class="mb-0 js-equipo-agent-request-copy">Acepta para compartir el escritorio completo o rechaza la solicitud.</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn page-btn-danger btn-icon-only js-equipo-agent-request-reject" title="Rechazar solicitud" aria-label="Rechazar solicitud">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
                <button type="button" class="btn page-btn-primary btn-icon-only js-equipo-agent-request-accept" title="Aceptar solicitud" aria-label="Aceptar solicitud">
                    <i class="bi bi-check2-circle" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
