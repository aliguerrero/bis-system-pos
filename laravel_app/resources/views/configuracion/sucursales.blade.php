@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content')
<section class="page-hero">
    <div>
        <p class="page-kicker mb-2">Configuracion</p>
        <h1 class="page-title mb-2">Gestion de sucursales</h1>
        <p class="page-description mb-0">
            Administra las sedes del sistema con informacion clara para el usuario.
        </p>
    </div>
    <div class="page-hero-actions">
        <button type="button" class="btn page-btn-primary js-sucursal-create-open">
            <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>
            Nueva sucursal
        </button>
    </div>
</section>

<section
    id="sucursales-crud"
    class="sucursal-card"
    data-list-url="{{ route('config.sucursales.list') }}"
    data-store-url="{{ route('config.sucursales.store') }}"
    data-update-url-template="{{ route('config.sucursales.update', ['sucursal' => '__id__']) }}"
    data-delete-url-template="{{ route('config.sucursales.destroy', ['sucursal' => '__id__']) }}"
>
    <div class="sucursal-toolbar">
        <div class="sucursal-toolbar-main">
            <input
                type="search"
                class="form-control sucursal-search js-sucursal-search"
                placeholder="Ej: CCS-01, Sucursal Centro o Av. Bolivar..."
                maxlength="120"
            >
            <button type="button" class="btn page-btn-soft js-sucursal-refresh">
                <i class="bi bi-arrow-clockwise me-1" aria-hidden="true"></i>
                Actualizar
            </button>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table sucursal-table mb-0">
            <thead class="js-sucursal-thead">
                <tr>
                    <th>Codigo</th>
                    <th>Sucursal</th>
                    <th>Direccion</th>
                    <th>Estado</th>
                    <th>Creada el</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody class="js-sucursal-tbody">
                <tr>
                    <td colspan="6" class="py-4 text-muted">Cargando sucursales...</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="master-pagination js-sucursal-pagination mt-3"></div>
</section>

<div class="modal fade" id="sucursalModal" tabindex="-1" aria-labelledby="sucursalModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-sucursal-modal-title" id="sucursalModalLabel">Nueva sucursal</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form class="js-sucursal-form" novalidate>
                <div class="modal-body">
                    <input type="hidden" name="id" class="js-sucursal-id">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label for="sucursal_codigo" class="form-label d-flex align-items-center gap-1">
                                <span>Codigo</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Identificador corto de la sede. Recomendado: letras + guion + numero."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <input
                                type="text"
                                class="form-control js-sucursal-codigo"
                                id="sucursal_codigo"
                                name="codigo"
                                maxlength="20"
                                placeholder="Ej: CCS-01"
                                required
                            >
                            <div class="invalid-feedback js-error-codigo"></div>
                        </div>
                        <div class="col-12 col-md-8">
                            <label for="sucursal_nombre" class="form-label d-flex align-items-center gap-1">
                                <span>Nombre de sucursal</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Nombre comercial que veran los usuarios en ventas e inventario."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <input
                                type="text"
                                class="form-control js-sucursal-nombre"
                                id="sucursal_nombre"
                                name="nombre"
                                maxlength="120"
                                placeholder="Ej: Sucursal Chacao"
                                required
                            >
                            <div class="invalid-feedback js-error-nombre"></div>
                        </div>
                        <div class="col-12">
                            <label for="sucursal_direccion" class="form-label d-flex align-items-center gap-1">
                                <span>Direccion</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Ubicacion fisica principal de la sede para reportes y documentos."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <textarea
                                class="form-control js-sucursal-direccion"
                                id="sucursal_direccion"
                                name="direccion"
                                rows="3"
                                maxlength="255"
                                placeholder="Ej: Av. Francisco de Miranda, Centro Empresarial..."
                            ></textarea>
                            <div class="invalid-feedback js-error-direccion"></div>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input js-sucursal-activo" type="checkbox" role="switch" id="sucursal_activo" name="activo" checked>
                                <label class="form-check-label" for="sucursal_activo">Sucursal activa</label>
                            </div>
                            <small class="form-text-help">
                                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                Si esta desactivada, no debe usarse para nuevas operaciones.
                            </small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn page-btn-soft" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn page-btn-primary js-sucursal-submit">
                        <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>
                        Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
