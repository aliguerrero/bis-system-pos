@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('title', 'Monitoreo de Equipos')

@section('content')
<div
    id="equipos-monitor-app"
    class="container-fluid py-3"
    data-list-url="{{ route('inventario.equipos-monitor.list') }}"
    data-update-name-url-template="{{ route('inventario.equipos-monitor.rename', ['equipo' => '__ID__']) }}"
    data-can-edit="{{ $canEdit ? '1' : '0' }}"
>
    <div class="products-card">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h1 class="h5 mb-1">Monitoreo de Equipos POS</h1>
                <p class="text-muted mb-0">Visualiza equipos activos/inactivos y administra su nombre visible.</p>
            </div>
            <button type="button" class="btn page-btn-soft js-equipos-refresh">
                <i class="bi bi-arrow-repeat me-1"></i>Actualizar
            </button>
        </div>

        <div class="row g-2 mb-3">
            <div class="col-12 col-md-4">
                <input type="text" class="form-control js-equipos-q" placeholder="Buscar por codigo, nombre o dispositivo">
            </div>
            <div class="col-6 col-md-3">
                <select class="form-select js-equipos-estado">
                    <option value="">Estado: todos</option>
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                    <option value="desconectado">Desconectado</option>
                    <option value="bloqueado">Bloqueado</option>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <select class="form-select js-equipos-tipo">
                    <option value="">Tipo: todos</option>
                    <option value="permanente">Permanente</option>
                    <option value="invitado">Invitado</option>
                </select>
            </div>
            <div class="col-12 col-md-2">
                <span class="form-control text-muted js-equipos-server-time">--</span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Estado</th>
                        <th>Equipo</th>
                        <th>Tipo</th>
                        <th>Usuario</th>
                        <th>Ultimo heartbeat</th>
                        <th>Ultimo acceso</th>
                        <th>Plataforma</th>
                        <th>IP</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody class="js-equipos-rows">
                    <tr><td colspan="9" class="text-muted">Cargando equipos...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
