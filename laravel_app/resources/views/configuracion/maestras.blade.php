@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content')
@php
    $selected = $defaultKey && isset($catalog[$defaultKey]) ? $catalog[$defaultKey] : null;
@endphp

<section class="page-hero">
    <div>
        <p class="page-kicker mb-2">Configuracion</p>
        <h1 class="page-title mb-0">Tablas maestras prioritarias</h1>
    </div>
</section>

<section
    id="master-config-app"
    class="master-config-layout"
    data-default-key="{{ $defaultKey }}"
    data-data-url="{{ route('config.maestras.data', ['key' => '__key__']) }}"
    data-sucursal-list-url="{{ route('config.sucursales.list') }}"
    data-sucursal-store-url="{{ route('config.sucursales.store') }}"
    data-sucursal-update-url-template="{{ route('config.sucursales.update', ['sucursal' => '__id__']) }}"
    data-sucursal-delete-url-template="{{ route('config.sucursales.destroy', ['sucursal' => '__id__']) }}"
    data-almacen-list-url="{{ route('config.almacenes.list') }}"
    data-almacen-store-url="{{ route('config.almacenes.store') }}"
    data-almacen-update-url-template="{{ route('config.almacenes.update', ['almacen' => '__id__']) }}"
    data-almacen-delete-url-template="{{ route('config.almacenes.destroy', ['almacen' => '__id__']) }}"
    data-almacen-sucursales-url="{{ route('config.almacenes.sucursales') }}"
    data-impuesto-list-url="{{ route('config.impuestos.list') }}"
    data-impuesto-store-url="{{ route('config.impuestos.store') }}"
    data-impuesto-update-url-template="{{ route('config.impuestos.update', ['impuesto' => '__id__']) }}"
    data-impuesto-delete-url-template="{{ route('config.impuestos.destroy', ['impuesto' => '__id__']) }}"
    data-igtf-list-url="{{ route('config.igtf.list') }}"
    data-igtf-store-url="{{ route('config.igtf.store') }}"
    data-igtf-update-url-template="{{ route('config.igtf.update', ['igtfRegla' => '__id__']) }}"
    data-igtf-delete-url-template="{{ route('config.igtf.destroy', ['igtfRegla' => '__id__']) }}"
    data-series-list-url="{{ route('config.series.list') }}"
    data-series-store-url="{{ route('config.series.store') }}"
    data-series-update-url-template="{{ route('config.series.update', ['serieCorrelativo' => '__id__']) }}"
    data-series-delete-url-template="{{ route('config.series.destroy', ['serieCorrelativo' => '__id__']) }}"
    data-series-sucursales-url="{{ route('config.series.sucursales') }}"
    data-tasas-list-url="{{ route('config.tasas.list') }}"
    data-tasas-store-url="{{ route('config.tasas.store') }}"
    data-tasas-update-url-template="{{ route('config.tasas.update', ['tasaCambio' => '__id__']) }}"
    data-tasas-delete-url-template="{{ route('config.tasas.destroy', ['tasaCambio' => '__id__']) }}"
    data-tasas-auto-url="{{ route('config.tasas.auto') }}"
    data-metodo-list-url="{{ route('config.metodos.list') }}"
    data-metodo-options-url="{{ route('config.metodos.options') }}"
    data-metodo-store-url="{{ route('config.metodos.store') }}"
    data-metodo-update-url-template="{{ route('config.metodos.update', ['metodoPago' => '__id__']) }}"
    data-metodo-delete-url-template="{{ route('config.metodos.destroy', ['metodoPago' => '__id__']) }}"
    data-cuenta-financiera-list-url="{{ route('config.cuentas-financieras.list') }}"
    data-cuenta-financiera-options-url="{{ route('config.cuentas-financieras.options') }}"
    data-cuenta-financiera-store-url="{{ route('config.cuentas-financieras.store') }}"
    data-cuenta-financiera-update-url-template="{{ route('config.cuentas-financieras.update', ['cuentaFinanciera' => '__id__']) }}"
    data-cuenta-financiera-delete-url-template="{{ route('config.cuentas-financieras.destroy', ['cuentaFinanciera' => '__id__']) }}"
    data-pos-equipo-list-url="{{ route('config.pos-equipos.list') }}"
    data-pos-equipo-update-url-template="{{ route('config.pos-equipos.update', ['equipo' => '__id__']) }}"
    data-biopago-list-url="{{ route('config.biopago.list') }}"
    data-biopago-options-url="{{ route('config.biopago.options') }}"
    data-biopago-store-url="{{ route('config.biopago.store') }}"
    data-biopago-update-url-template="{{ route('config.biopago.update', ['biopagoConfiguracion' => '__id__']) }}"
    data-biopago-delete-url-template="{{ route('config.biopago.destroy', ['biopagoConfiguracion' => '__id__']) }}"
    data-categoria-list-url="{{ route('config.categorias.list') }}"
    data-categoria-store-url="{{ route('config.categorias.store') }}"
    data-categoria-update-url-template="{{ route('config.categorias.update', ['productoCategoria' => '__id__']) }}"
    data-categoria-delete-url-template="{{ route('config.categorias.destroy', ['productoCategoria' => '__id__']) }}"
    data-lista-list-url="{{ route('config.listas.list') }}"
    data-lista-store-url="{{ route('config.listas.store') }}"
    data-lista-update-url-template="{{ route('config.listas.update', ['listaPrecio' => '__id__']) }}"
    data-lista-delete-url-template="{{ route('config.listas.destroy', ['listaPrecio' => '__id__']) }}"
    data-metodo-default-icon-url="{{ asset('assets/images/payment-methods/default.svg') }}"
    data-app-base-url="{{ rtrim(url('/'), '/') }}"
>
    <div class="master-tabs-shell">
        <div class="master-tabs-card">
            <div class="master-tabs-track js-master-tabs-track" role="tablist" aria-label="Catalogos de configuracion">
                @foreach ($groupedCatalog as $group => $items)
                    @foreach ($items as $item)
                        <button
                            type="button"
                            role="tab"
                            aria-selected="{{ $defaultKey === $item['key'] ? 'true' : 'false' }}"
                            class="master-table-btn js-master-table-btn {{ $defaultKey === $item['key'] ? 'is-active' : '' }}"
                            data-key="{{ $item['key'] }}"
                            title="{{ $item['label'] }}. {{ $item['description'] }}"
                            aria-label="{{ $item['label'] }}"
                        >
                            <span class="master-table-btn-icon" aria-hidden="true">
                                <i class="bi {{ $item['icon'] ?? 'bi-circle' }}"></i>
                            </span>
                            <span class="master-table-btn-copy">
                                <span class="master-table-btn-title">{{ $item['label'] }}</span>
                                <span class="master-table-count">{{ $item['total'] }}</span>
                            </span>
                        </button>
                    @endforeach
                @endforeach
            </div>
        </div>
    </div>

    <div class="master-main">
        <div class="master-mobile-switch d-none">
            <label for="master_table_select" class="form-label mb-1">Catalogo de configuracion</label>
            <select id="master_table_select" class="form-select js-master-table-select">
                @foreach ($groupedCatalog as $group => $items)
                    <optgroup label="{{ $group }}">
                        @foreach ($items as $item)
                            <option value="{{ $item['key'] }}" {{ $defaultKey === $item['key'] ? 'selected' : '' }}>
                                {{ $item['label'] }}
                            </option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>

        <div class="master-main-head">
            <div>
                <h2 class="master-title js-master-title mb-1">{{ $selected['label'] ?? 'Tabla maestra' }}</h2>
                <p class="master-description js-master-description mb-0">{{ $selected['description'] ?? '' }}</p>
            </div>
            <div class="master-controls">
                <div class="master-controls-group input-group">
                    <span class="input-group-text" aria-hidden="true">
                        <i class="bi bi-search"></i>
                    </span>
                    <input
                        type="search"
                        class="form-control master-search js-master-search"
                        placeholder="Buscar en la tabla..."
                        maxlength="120"
                    >
                    <button
                        type="button"
                        class="btn page-btn-primary btn-icon-only js-master-create d-none"
                        title="Crear registro"
                        aria-label="Crear registro"
                    >
                        <i class="bi bi-plus-circle" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only master-refresh-icon-btn js-master-refresh"
                        title="Actualizar tabla"
                        aria-label="Actualizar tabla"
                    >
                        <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>

        <div class="master-mobile-cards js-master-mobile-cards"></div>

        <div class="master-table-wrap">
            <div class="table-responsive">
                <table class="table master-table mb-0">
                    <thead class="js-master-thead"></thead>
                    <tbody class="js-master-tbody">
                        <tr>
                            <td class="text-muted py-4">Cargando datos...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="master-pagination js-master-pagination mt-3"></div>
    </div>
</section>

<div class="modal fade" id="masterSucursalModal" tabindex="-1" aria-labelledby="masterSucursalModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-master-sucursal-modal-title" id="masterSucursalModalLabel">Nueva sucursal</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form class="js-master-sucursal-form" novalidate>
                <div class="modal-body">
                    <input type="hidden" name="id" class="js-master-sucursal-id">
                    <div class="row g-3 master-metodo-form-grid">
                        <div class="col-12 col-md-4">
                            <label for="master_sucursal_codigo" class="form-label d-flex align-items-center gap-1">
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
                                class="form-control js-master-sucursal-codigo"
                                id="master_sucursal_codigo"
                                name="codigo"
                                maxlength="20"
                                placeholder="Ej: CCS-01"
                                required
                            >
                            <div class="invalid-feedback js-master-error-codigo"></div>
                        </div>
                        <div class="col-12 col-md-8">
                            <label for="master_sucursal_nombre" class="form-label d-flex align-items-center gap-1">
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
                                class="form-control js-master-sucursal-nombre"
                                id="master_sucursal_nombre"
                                name="nombre"
                                maxlength="120"
                                placeholder="Ej: Sucursal Chacao"
                                required
                            >
                            <div class="invalid-feedback js-master-error-nombre"></div>
                        </div>
                        <div class="col-12">
                            <label for="master_sucursal_direccion" class="form-label d-flex align-items-center gap-1">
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
                                class="form-control js-master-sucursal-direccion"
                                id="master_sucursal_direccion"
                                name="direccion"
                                rows="3"
                                maxlength="255"
                                placeholder="Ej: Av. Francisco de Miranda, Centro Empresarial..."
                            ></textarea>
                            <div class="invalid-feedback js-master-error-direccion"></div>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input js-master-sucursal-activo" type="checkbox" role="switch" id="master_sucursal_activo" name="activo" checked>
                                <label class="form-check-label" for="master_sucursal_activo">Sucursal activa</label>
                            </div>
                            <small class="form-text-help">
                                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                Si esta desactivada, no debe usarse para nuevas operaciones.
                            </small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only"
                        data-bs-dismiss="modal"
                        title="Cerrar"
                        aria-label="Cerrar"
                    >
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                    <button
                        type="submit"
                        class="btn page-btn-primary btn-icon-only js-master-sucursal-submit"
                        title="Guardar"
                        aria-label="Guardar"
                    >
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="masterAlmacenModal" tabindex="-1" aria-labelledby="masterAlmacenModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-master-almacen-modal-title" id="masterAlmacenModalLabel">Nuevo almacen</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form class="js-master-almacen-form" novalidate>
                <div class="modal-body">
                    <input type="hidden" name="id" class="js-master-almacen-id">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="master_almacen_sucursal_id" class="form-label d-flex align-items-center gap-1">
                                <span>Sucursal</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Sucursal a la que pertenece este almacen."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <select id="master_almacen_sucursal_id" name="sucursal_id" class="form-select js-master-almacen-sucursal" required>
                                <option value="">Seleccione una sucursal...</option>
                            </select>
                            <div class="invalid-feedback js-master-almacen-error-sucursal_id"></div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="master_almacen_codigo" class="form-label d-flex align-items-center gap-1">
                                <span>Codigo</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Identificador unico del almacen."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <input
                                type="text"
                                class="form-control js-master-almacen-codigo"
                                id="master_almacen_codigo"
                                name="codigo"
                                maxlength="50"
                                placeholder="Ej: ALM-CCS-01"
                                required
                            >
                            <div class="invalid-feedback js-master-almacen-error-codigo"></div>
                        </div>
                        <div class="col-12">
                            <label for="master_almacen_nombre" class="form-label d-flex align-items-center gap-1">
                                <span>Nombre del almacen</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Nombre operativo para inventario y reportes."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <input
                                type="text"
                                class="form-control js-master-almacen-nombre"
                                id="master_almacen_nombre"
                                name="nombre"
                                maxlength="120"
                                placeholder="Ej: Almacen Principal"
                                required
                            >
                            <div class="invalid-feedback js-master-almacen-error-nombre"></div>
                        </div>
                        <div class="col-12">
                            <label for="master_almacen_direccion" class="form-label d-flex align-items-center gap-1">
                                <span>Direccion</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Ubicacion fisica del almacen."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <textarea
                                class="form-control js-master-almacen-direccion"
                                id="master_almacen_direccion"
                                name="direccion"
                                rows="3"
                                maxlength="255"
                                placeholder="Ej: Galpon 2, zona industrial..."
                            ></textarea>
                            <div class="invalid-feedback js-master-almacen-error-direccion"></div>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input js-master-almacen-activo" type="checkbox" role="switch" id="master_almacen_activo" name="activo" checked>
                                <label class="form-check-label" for="master_almacen_activo">Almacen activo</label>
                            </div>
                            <small class="form-text-help">
                                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                Si esta inactivo, no debe asignarse para nuevos movimientos.
                            </small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only"
                        data-bs-dismiss="modal"
                        title="Cerrar"
                        aria-label="Cerrar"
                    >
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                    <button
                        type="submit"
                        class="btn page-btn-primary btn-icon-only js-master-almacen-submit"
                        title="Guardar"
                        aria-label="Guardar"
                    >
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="masterImpuestoModal" tabindex="-1" aria-labelledby="masterImpuestoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-master-impuesto-modal-title" id="masterImpuestoModalLabel">Nuevo impuesto</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form class="js-master-impuesto-form" novalidate>
                <div class="modal-body">
                    <input type="hidden" name="id" class="js-master-impuesto-id">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="master_impuesto_nombre" class="form-label d-flex align-items-center gap-1">
                                <span>Nombre del impuesto</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Nombre comercial de la tasa fiscal. Ejemplo: IVA General."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <input
                                type="text"
                                class="form-control js-master-impuesto-nombre"
                                id="master_impuesto_nombre"
                                name="nombre"
                                maxlength="80"
                                placeholder="Ej: IVA General"
                                required
                            >
                            <div class="invalid-feedback js-master-impuesto-error-nombre"></div>
                        </div>
                        <div class="col-12 col-md-3">
                            <label for="master_impuesto_tipo" class="form-label d-flex align-items-center gap-1">
                                <span>Tipo</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Selecciona IVA, exento u otro tipo fiscal."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <select id="master_impuesto_tipo" name="tipo" class="form-select js-master-impuesto-tipo" required>
                                <option value="iva">IVA</option>
                                <option value="exento">Exento</option>
                                <option value="otro">Otro</option>
                            </select>
                            <div class="invalid-feedback js-master-impuesto-error-tipo"></div>
                        </div>
                        <div class="col-12 col-md-3">
                            <label for="master_impuesto_porcentaje" class="form-label d-flex align-items-center gap-1">
                                <span>Tasa (%)</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Porcentaje aplicable. Para exento se guarda en 0.00."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <input
                                type="number"
                                class="form-control js-master-impuesto-porcentaje"
                                id="master_impuesto_porcentaje"
                                name="porcentaje"
                                min="0"
                                max="999.99"
                                step="0.01"
                                inputmode="decimal"
                                placeholder="16.00"
                                required
                            >
                            <div class="invalid-feedback js-master-impuesto-error-porcentaje"></div>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input js-master-impuesto-activo" type="checkbox" role="switch" id="master_impuesto_activo" name="activo" checked>
                                <label class="form-check-label" for="master_impuesto_activo">Impuesto activo</label>
                            </div>
                            <small class="form-text-help">
                                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                Solo los impuestos activos deben usarse en nuevas operaciones.
                            </small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only"
                        data-bs-dismiss="modal"
                        title="Cerrar"
                        aria-label="Cerrar"
                    >
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                    <button
                        type="submit"
                        class="btn page-btn-primary btn-icon-only js-master-impuesto-submit"
                        title="Guardar"
                        aria-label="Guardar"
                    >
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="masterIgtfModal" tabindex="-1" aria-labelledby="masterIgtfModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-master-igtf-modal-title" id="masterIgtfModalLabel">Nueva regla IGTF</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form class="js-master-igtf-form" novalidate>
                <div class="modal-body">
                    <input type="hidden" name="id" class="js-master-igtf-id">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="master_igtf_nombre" class="form-label d-flex align-items-center gap-1">
                                <span>Nombre de la regla</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Nombre referencial de la regla IGTF. Ejemplo: IGTF General."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <input
                                type="text"
                                class="form-control js-master-igtf-nombre"
                                id="master_igtf_nombre"
                                name="nombre"
                                maxlength="120"
                                placeholder="Ej: IGTF General"
                                required
                            >
                            <div class="invalid-feedback js-master-igtf-error-nombre"></div>
                        </div>
                        <div class="col-12 col-md-3">
                            <label for="master_igtf_porcentaje" class="form-label d-flex align-items-center gap-1">
                                <span>Tasa (%)</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Porcentaje IGTF a aplicar para la moneda y vigencia indicadas."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <input
                                type="number"
                                class="form-control js-master-igtf-porcentaje"
                                id="master_igtf_porcentaje"
                                name="porcentaje"
                                min="0"
                                max="100"
                                step="0.01"
                                inputmode="decimal"
                                placeholder="3.00"
                                required
                            >
                            <div class="invalid-feedback js-master-igtf-error-porcentaje"></div>
                        </div>
                        <div class="col-12 col-md-3">
                            <label for="master_igtf_moneda" class="form-label d-flex align-items-center gap-1">
                                <span>Moneda</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Codigo de moneda para aplicar esta regla. Ejemplos: VES, USD."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <input
                                type="text"
                                class="form-control js-master-igtf-moneda text-uppercase"
                                id="master_igtf_moneda"
                                name="moneda"
                                maxlength="10"
                                placeholder="VES"
                                required
                            >
                            <div class="invalid-feedback js-master-igtf-error-moneda"></div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="master_igtf_vigencia_inicio" class="form-label d-flex align-items-center gap-1">
                                <span>Vigencia inicio</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Fecha desde la cual la regla puede aplicarse."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <input
                                type="date"
                                class="form-control js-master-igtf-vigencia-inicio"
                                id="master_igtf_vigencia_inicio"
                                name="vigencia_inicio"
                                required
                            >
                            <div class="invalid-feedback js-master-igtf-error-vigencia_inicio"></div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="master_igtf_vigencia_fin" class="form-label d-flex align-items-center gap-1">
                                <span>Vigencia fin</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Fecha final de vigencia. Dejalo vacio para mantenerla abierta."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <input
                                type="date"
                                class="form-control js-master-igtf-vigencia-fin"
                                id="master_igtf_vigencia_fin"
                                name="vigencia_fin"
                            >
                            <div class="invalid-feedback js-master-igtf-error-vigencia_fin"></div>
                        </div>
                        <div class="col-12">
                            <label for="master_igtf_descripcion" class="form-label d-flex align-items-center gap-1">
                                <span>Descripcion</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Explicacion breve del alcance de la regla (opcional)."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <textarea
                                class="form-control js-master-igtf-descripcion"
                                id="master_igtf_descripcion"
                                name="descripcion"
                                rows="3"
                                maxlength="1000"
                                placeholder="Ej: Regla para pagos en moneda extranjera."
                            ></textarea>
                            <div class="invalid-feedback js-master-igtf-error-descripcion"></div>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input js-master-igtf-activo" type="checkbox" role="switch" id="master_igtf_activo" name="activo" checked>
                                <label class="form-check-label" for="master_igtf_activo">Regla activa</label>
                            </div>
                            <small class="form-text-help">
                                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                Solo una regla activa por moneda debe solaparse en el mismo periodo.
                            </small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only"
                        data-bs-dismiss="modal"
                        title="Cerrar"
                        aria-label="Cerrar"
                    >
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                    <button
                        type="submit"
                        class="btn page-btn-primary btn-icon-only js-master-igtf-submit"
                        title="Guardar"
                        aria-label="Guardar"
                    >
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="masterSerieModal" tabindex="-1" aria-labelledby="masterSerieModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-master-serie-modal-title" id="masterSerieModalLabel">Nueva serie</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form class="js-master-serie-form" novalidate>
                <div class="modal-body">
                    <input type="hidden" name="id" class="js-master-serie-id">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="master_serie_sucursal_id" class="form-label d-flex align-items-center gap-1">
                                <span>Sucursal</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Sucursal a la que pertenece esta serie."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <select id="master_serie_sucursal_id" name="sucursal_id" class="form-select js-master-serie-sucursal" required>
                                <option value="">Seleccione una sucursal...</option>
                            </select>
                            <div class="invalid-feedback js-master-serie-error-sucursal_id"></div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="master_serie_terminal" class="form-label d-flex align-items-center gap-1">
                                <span>Terminal</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Codigo de caja o punto de emision. Ejemplo: CAJA-01."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <input
                                type="text"
                                class="form-control js-master-serie-terminal"
                                id="master_serie_terminal"
                                name="terminal"
                                maxlength="50"
                                placeholder="Ej: CAJA-01"
                                required
                            >
                            <div class="invalid-feedback js-master-serie-error-terminal"></div>
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="master_serie_tipo_documento" class="form-label d-flex align-items-center gap-1">
                                <span>Documento</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Tipo de documento que usara esta serie."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <select id="master_serie_tipo_documento" name="tipo_documento" class="form-select js-master-serie-tipo" required>
                                <option value="factura">Factura</option>
                                <option value="factura_simplificada">Factura simplificada</option>
                                <option value="nota_credito">Nota de credito</option>
                                <option value="nota_debito">Nota de debito</option>
                                <option value="ticket">Ticket</option>
                            </select>
                            <div class="invalid-feedback js-master-serie-error-tipo_documento"></div>
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="master_serie_prefijo" class="form-label d-flex align-items-center gap-1">
                                <span>Prefijo</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Texto opcional antes del correlativo. Ejemplo: FAC."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <input
                                type="text"
                                class="form-control js-master-serie-prefijo"
                                id="master_serie_prefijo"
                                name="prefijo"
                                maxlength="20"
                                placeholder="Ej: FAC"
                            >
                            <div class="invalid-feedback js-master-serie-error-prefijo"></div>
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="master_serie_correlativo_actual" class="form-label d-flex align-items-center gap-1">
                                <span>Correlativo actual</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Ultimo numero emitido. El sistema usara el siguiente."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <input
                                type="number"
                                class="form-control js-master-serie-correlativo"
                                id="master_serie_correlativo_actual"
                                name="correlativo_actual"
                                min="0"
                                step="1"
                                inputmode="numeric"
                                placeholder="0"
                                required
                            >
                            <div class="invalid-feedback js-master-serie-error-correlativo_actual"></div>
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="master_serie_longitud" class="form-label d-flex align-items-center gap-1">
                                <span>Longitud</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Cantidad de digitos del correlativo (relleno con ceros)."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <input
                                type="number"
                                class="form-control js-master-serie-longitud"
                                id="master_serie_longitud"
                                name="longitud"
                                min="1"
                                max="20"
                                step="1"
                                inputmode="numeric"
                                placeholder="8"
                                required
                            >
                            <div class="invalid-feedback js-master-serie-error-longitud"></div>
                        </div>
                        <div class="col-12 col-md-8 d-flex align-items-end">
                            <div>
                                <p class="mb-1 small text-muted">Vista previa siguiente documento</p>
                                <p class="mb-0 fw-semibold js-master-serie-preview">00000001</p>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input js-master-serie-activo" type="checkbox" role="switch" id="master_serie_activo" name="activo" checked>
                                <label class="form-check-label" for="master_serie_activo">Serie activa</label>
                            </div>
                            <small class="form-text-help">
                                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                No desactives una serie que este siendo usada en caja.
                            </small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only"
                        data-bs-dismiss="modal"
                        title="Cerrar"
                        aria-label="Cerrar"
                    >
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                    <button
                        type="submit"
                        class="btn page-btn-primary btn-icon-only js-master-serie-submit"
                        title="Guardar"
                        aria-label="Guardar"
                    >
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="masterTasaModal" tabindex="-1" aria-labelledby="masterTasaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-master-tasa-modal-title" id="masterTasaModalLabel">Nueva tasa de cambio</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form class="js-master-tasa-form" novalidate>
                <div class="modal-body">
                    <input type="hidden" name="id" class="js-master-tasa-id">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label for="master_tasa_moneda_origen" class="form-label d-flex align-items-center gap-1">
                                <span>Moneda origen</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Moneda base que se convertira."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <select id="master_tasa_moneda_origen" name="moneda_origen" class="form-select js-master-tasa-moneda-origen" required>
                                <option value="">Seleccione...</option>
                            </select>
                            <div class="invalid-feedback js-master-tasa-error-moneda_origen"></div>
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="master_tasa_moneda_destino" class="form-label d-flex align-items-center gap-1">
                                <span>Moneda destino</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Moneda objetivo de la conversion."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <select id="master_tasa_moneda_destino" name="moneda_destino" class="form-select js-master-tasa-moneda-destino" required>
                                <option value="">Seleccione...</option>
                            </select>
                            <div class="invalid-feedback js-master-tasa-error-moneda_destino"></div>
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="master_tasa_valor" class="form-label d-flex align-items-center gap-1">
                                <span>Valor de la tasa</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Valor numerico de conversion para el par seleccionado."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <input
                                type="number"
                                class="form-control js-master-tasa-valor"
                                id="master_tasa_valor"
                                name="valor"
                                min="0.01"
                                step="0.01"
                                inputmode="decimal"
                                placeholder="36.25"
                                required
                            >
                            <div class="invalid-feedback js-master-tasa-error-valor"></div>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="master_tasa_fecha" class="form-label d-flex align-items-center gap-1">
                                <span>Fecha</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Fecha de vigencia de la tasa."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <input
                                type="date"
                                class="form-control js-master-tasa-fecha"
                                id="master_tasa_fecha"
                                name="fecha"
                                required
                            >
                            <div class="invalid-feedback js-master-tasa-error-fecha"></div>
                        </div>
                        <div class="col-12 col-md-8">
                            <label for="master_tasa_fuente" class="form-label d-flex align-items-center gap-1">
                                <span>Fuente</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Origen de la tasa: Manual, BCV o Binance."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <input
                                type="text"
                                class="form-control js-master-tasa-fuente"
                                id="master_tasa_fuente"
                                name="fuente"
                                maxlength="120"
                                placeholder="Ej: Manual"
                            >
                            <div class="invalid-feedback js-master-tasa-error-fuente"></div>
                        </div>

                        <div class="col-12">
                            <div class="p-3 border rounded-3">
                                <div class="d-flex flex-column flex-md-row gap-2 align-items-md-end">
                                    <div class="flex-grow-1">
                                        <label for="master_tasa_provider" class="form-label d-flex align-items-center gap-1 mb-1">
                                            <span>Generacion automatica</span>
                                            <i
                                                class="bi bi-question-circle-fill field-help-icon"
                                                data-bs-toggle="tooltip"
                                                data-bs-placement="top"
                                                title="Consulta BCV o Binance para sugerir una tasa automaticamente."
                                                aria-hidden="true"
                                            ></i>
                                        </label>
                                        <select id="master_tasa_provider" class="form-select js-master-tasa-provider">
                                            <option value="manual">Manual</option>
                                            <option value="bcv">BCV</option>
                                            <option value="binance">Binance P2P (USDT/VES)</option>
                                            <option value="http_json">API HTTP/JSON</option>
                                        </select>
                                    </div>
                                    <button
                                        type="button"
                                        class="btn page-btn-soft btn-icon-only js-master-tasa-auto-run"
                                        title="Cargar tasa automatica"
                                        aria-label="Cargar tasa automatica"
                                    >
                                        <i class="bi bi-cloud-arrow-down" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <small class="form-text-help js-master-tasa-auto-info mt-2 d-inline-block">
                                    <i class="bi bi-lightning-charge me-1" aria-hidden="true"></i>
                                    Puedes precargar la tasa automaticamente y luego ajustarla manualmente.
                                </small>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="master_tasa_vigencia_horas" class="form-label d-flex align-items-center gap-1">
                                <span>Vigencia (horas)</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Define cada cuantas horas se considera vencida la tasa para alertas en POS."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <input
                                type="number"
                                class="form-control js-master-tasa-vigencia-horas"
                                id="master_tasa_vigencia_horas"
                                name="vigencia_horas"
                                min="1"
                                max="720"
                                step="1"
                                inputmode="numeric"
                                value="24"
                            >
                            <div class="invalid-feedback js-master-tasa-error-vigencia_horas"></div>
                        </div>
                        <div class="col-12 col-md-8">
                            <label for="master_tasa_provider_config" class="form-label d-flex align-items-center gap-1">
                                <span>Configuracion proveedor (JSON)</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title='Solo para API HTTP/JSON. Ej: {"url":"https://api.example.com/rate?from={ORIGEN}&to={DESTINO}","json_path":"data.rate"}'
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <textarea
                                class="form-control js-master-tasa-provider-config"
                                id="master_tasa_provider_config"
                                name="proveedor_config_json"
                                rows="3"
                                maxlength="20000"
                                placeholder='{"url":"https://api.example.com/rate?from={ORIGEN}&to={DESTINO}","json_path":"data.rate"}'
                            ></textarea>
                            <div class="invalid-feedback js-master-tasa-error-proveedor_config_json"></div>
                        </div>

                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input js-master-tasa-aprobado" type="checkbox" role="switch" id="master_tasa_aprobado" name="aprobado">
                                <label class="form-check-label" for="master_tasa_aprobado">Tasa aprobada</label>
                            </div>
                            <small class="form-text-help">
                                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                Solo las tasas aprobadas deben usarse en nuevos documentos.
                            </small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only"
                        data-bs-dismiss="modal"
                        title="Cerrar"
                        aria-label="Cerrar"
                    >
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                    <button
                        type="submit"
                        class="btn page-btn-primary btn-icon-only js-master-tasa-submit"
                        title="Guardar"
                        aria-label="Guardar"
                    >
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="masterCategoriaModal" tabindex="-1" aria-labelledby="masterCategoriaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-master-categoria-modal-title" id="masterCategoriaModalLabel">Nueva categoria de producto</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form class="js-master-categoria-form" novalidate>
                <div class="modal-body">
                    <input type="hidden" name="id" class="js-master-categoria-id">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="master_categoria_nombre" class="form-label d-flex align-items-center gap-1">
                                <span>Nombre de categoria</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Nombre que agrupa productos para busqueda, reportes y listas."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <input
                                type="text"
                                class="form-control js-master-categoria-nombre"
                                id="master_categoria_nombre"
                                name="nombre"
                                maxlength="120"
                                placeholder="Ej: Materiales de impresion"
                                required
                            >
                            <div class="invalid-feedback js-master-categoria-error-nombre"></div>
                        </div>
                        <div class="col-12">
                            <label for="master_categoria_descripcion" class="form-label d-flex align-items-center gap-1">
                                <span>Descripcion</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Detalle opcional para orientar al usuario sobre el uso de la categoria."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <textarea
                                class="form-control js-master-categoria-descripcion"
                                id="master_categoria_descripcion"
                                name="descripcion"
                                rows="3"
                                maxlength="255"
                                placeholder="Ej: Categorias para papeleria, vinil, laminado y consumibles."
                            ></textarea>
                            <div class="invalid-feedback js-master-categoria-error-descripcion"></div>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input js-master-categoria-activo" type="checkbox" role="switch" id="master_categoria_activo" name="activo" checked>
                                <label class="form-check-label" for="master_categoria_activo">Categoria activa</label>
                            </div>
                            <small class="form-text-help">
                                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                Si esta inactiva no debe usarse al crear productos nuevos.
                            </small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only"
                        data-bs-dismiss="modal"
                        title="Cerrar"
                        aria-label="Cerrar"
                    >
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                    <button
                        type="submit"
                        class="btn page-btn-primary btn-icon-only js-master-categoria-submit"
                        title="Guardar"
                        aria-label="Guardar"
                    >
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="masterListaPrecioModal" tabindex="-1" aria-labelledby="masterListaPrecioModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-master-lista-modal-title" id="masterListaPrecioModalLabel">Nueva lista de precios</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form class="js-master-lista-form" novalidate>
                <div class="modal-body">
                    <input type="hidden" name="id" class="js-master-lista-id">
                    <div class="row g-3">
                        <div class="col-12 col-md-8">
                            <label for="master_lista_nombre" class="form-label d-flex align-items-center gap-1">
                                <span>Nombre de la lista</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Nombre comercial de la lista. Ejemplo: Mayor, Detal, VIP, Distribuidor."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <input
                                type="text"
                                class="form-control js-master-lista-nombre"
                                id="master_lista_nombre"
                                name="nombre"
                                maxlength="120"
                                placeholder="Ej: Lista mayor"
                                required
                            >
                            <div class="invalid-feedback js-master-lista-error-nombre"></div>
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="master_lista_moneda" class="form-label d-flex align-items-center gap-1">
                                <span>Moneda</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Codigo de moneda para la lista. Ejemplo: VES, USD, EUR, USDT."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <input
                                type="text"
                                class="form-control js-master-lista-moneda"
                                id="master_lista_moneda"
                                name="moneda"
                                maxlength="10"
                                placeholder="Ej: VES"
                                required
                            >
                            <div class="invalid-feedback js-master-lista-error-moneda"></div>
                        </div>
                        <div class="col-12">
                            <label for="master_lista_descripcion" class="form-label d-flex align-items-center gap-1">
                                <span>Descripcion</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Detalle opcional para explicar para que clientes o escenarios aplica esta lista."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <textarea
                                class="form-control js-master-lista-descripcion"
                                id="master_lista_descripcion"
                                name="descripcion"
                                rows="3"
                                maxlength="1000"
                                placeholder="Ej: Lista base para clientes corporativos en moneda USD."
                            ></textarea>
                            <div class="invalid-feedback js-master-lista-error-descripcion"></div>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input js-master-lista-activo" type="checkbox" role="switch" id="master_lista_activo" name="activo" checked>
                                <label class="form-check-label" for="master_lista_activo">Lista activa</label>
                            </div>
                            <small class="form-text-help">
                                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                Las listas inactivas no deben usarse en nuevas cotizaciones o facturas.
                            </small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only"
                        data-bs-dismiss="modal"
                        title="Cerrar"
                        aria-label="Cerrar"
                    >
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                    <button
                        type="submit"
                        class="btn page-btn-primary btn-icon-only js-master-lista-submit"
                        title="Guardar"
                        aria-label="Guardar"
                    >
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="masterCuentaFinancieraModal" tabindex="-1" aria-labelledby="masterCuentaFinancieraModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-lg-down master-account-modal-dialog">
        <div class="modal-content master-account-modal-content">
            <div class="modal-header master-account-modal-header">
                <h2 class="modal-title fs-5 js-master-cuenta-modal-title" id="masterCuentaFinancieraModalLabel">Nueva cuenta financiera</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form class="js-master-cuenta-form master-account-modal-form" novalidate>
                <div class="alert alert-danger d-none mx-3 mt-3 mb-0" role="alert" data-form-error-summary></div>
                <div class="modal-body master-account-modal-body">
                    <input type="hidden" name="id" class="js-master-cuenta-id">
                    <section class="master-account-intro" aria-label="Resumen de registro">
                        <div class="master-account-intro-copy">
                            <span class="master-account-intro-kicker">Tesoreria operativa</span>
                            <h3 class="master-account-intro-title">Registra una cuenta con moneda, saldo base y metodos compatibles.</h3>
                            <p class="master-account-intro-text">
                                La moneda sale de las tasas de cambio registradas y filtra automaticamente los metodos de pago que puedes vincular.
                            </p>
                        </div>
                        <div class="master-account-intro-tags" aria-hidden="true">
                            <span><i class="bi bi-currency-exchange" aria-hidden="true"></i>Tasas activas</span>
                            <span><i class="bi bi-phone" aria-hidden="true"></i>Responsive</span>
                            <span><i class="bi bi-moon-stars" aria-hidden="true"></i>Modo oscuro</span>
                        </div>
                    </section>
                    <div class="row g-4 master-account-grid">
                        <div class="col-12 col-xl-7 master-account-main">
                            <div class="row g-3">
                                <div class="col-12 col-md-7">
                                    <label for="master_cuenta_nombre" class="form-label d-flex align-items-center gap-1">
                                        <span>Nombre de cuenta</span>
                                        <i
                                            class="bi bi-question-circle-fill field-help-icon"
                                            data-bs-toggle="tooltip"
                                            data-bs-placement="top"
                                            title="Alias operativo para reconocer la cuenta en notas, saldos y reportes."
                                            aria-hidden="true"
                                        ></i>
                                    </label>
                                    <input
                                        type="text"
                                        class="form-control js-master-cuenta-nombre"
                                        id="master_cuenta_nombre"
                                        name="nombre"
                                        maxlength="120"
                                        placeholder="Ej: Banco principal tesoreria"
                                        required
                                    >
                                    <div class="invalid-feedback js-master-cuenta-error-nombre"></div>
                                </div>
                                <div class="col-12 col-md-5">
                                    <label for="master_cuenta_moneda" class="form-label">Moneda</label>
                                    <select
                                        class="form-select js-master-cuenta-moneda"
                                        id="master_cuenta_moneda"
                                        name="moneda"
                                        required
                                    >
                                        <option value="VES">VES</option>
                                    </select>
                                    <small class="form-text-help js-master-cuenta-currency-note">
                                        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                        Monedas disponibles segun las tasas de cambio activas registradas.
                                    </small>
                                    <div class="invalid-feedback js-master-cuenta-error-moneda"></div>
                                </div>
                                <div class="col-12 col-md-7">
                                    <label for="master_cuenta_institucion" class="form-label">Institucion</label>
                                    <input
                                        type="text"
                                        class="form-control js-master-cuenta-institucion"
                                        id="master_cuenta_institucion"
                                        name="institucion"
                                        maxlength="120"
                                        placeholder="Ej: Banco de Venezuela, Zelle, Binance, Caja chica"
                                    >
                                    <div class="invalid-feedback js-master-cuenta-error-institucion"></div>
                                </div>
                                <div class="col-12 col-md-5">
                                    <label for="master_cuenta_tipo" class="form-label">Tipo de cuenta</label>
                                    <select id="master_cuenta_tipo" name="tipo_cuenta" class="form-select js-master-cuenta-tipo" required>
                                        <option value="corriente">Corriente</option>
                                        <option value="ahorro">Ahorro</option>
                                        <option value="caja">Caja</option>
                                        <option value="billetera">Billetera</option>
                                        <option value="otro">Otro</option>
                                    </select>
                                    <div class="invalid-feedback js-master-cuenta-error-tipo_cuenta"></div>
                                </div>
                                <div class="col-12 col-md-8">
                                    <label for="master_cuenta_titular" class="form-label">Titular</label>
                                    <input
                                        type="text"
                                        class="form-control js-master-cuenta-titular"
                                        id="master_cuenta_titular"
                                        name="titular"
                                        maxlength="160"
                                        placeholder="Ej: Inversiones Demo C.A."
                                    >
                                    <div class="invalid-feedback js-master-cuenta-error-titular"></div>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label for="master_cuenta_documento" class="form-label">Documento</label>
                                    <input
                                        type="text"
                                        class="form-control js-master-cuenta-documento"
                                        id="master_cuenta_documento"
                                        name="documento_titular"
                                        maxlength="40"
                                        placeholder="Ej: J-12345678-9"
                                    >
                                    <div class="invalid-feedback js-master-cuenta-error-documento_titular"></div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="master_cuenta_numero" class="form-label">Cuenta / identificador</label>
                                    <input
                                        type="text"
                                        class="form-control js-master-cuenta-numero"
                                        id="master_cuenta_numero"
                                        name="numero_cuenta"
                                        maxlength="80"
                                        placeholder="Numero de cuenta, correo o alias"
                                    >
                                    <div class="invalid-feedback js-master-cuenta-error-numero_cuenta"></div>
                                </div>
                                <div class="col-12 col-md-3">
                                    <label for="master_cuenta_telefono" class="form-label">Telefono</label>
                                    <input
                                        type="text"
                                        class="form-control js-master-cuenta-telefono"
                                        id="master_cuenta_telefono"
                                        name="telefono"
                                        maxlength="40"
                                        placeholder="0412..."
                                    >
                                    <div class="invalid-feedback js-master-cuenta-error-telefono"></div>
                                </div>
                                <div class="col-12 col-md-3">
                                    <label for="master_cuenta_email" class="form-label">Correo</label>
                                    <input
                                        type="email"
                                        class="form-control js-master-cuenta-email"
                                        id="master_cuenta_email"
                                        name="email"
                                        maxlength="180"
                                        placeholder="tesoreria@demo.com"
                                    >
                                    <div class="invalid-feedback js-master-cuenta-error-email"></div>
                                </div>
                                <div class="col-12">
                                    <label for="master_cuenta_descripcion" class="form-label">Descripcion</label>
                                    <textarea
                                        class="form-control js-master-cuenta-descripcion"
                                        id="master_cuenta_descripcion"
                                        name="descripcion"
                                        rows="3"
                                        maxlength="1200"
                                        placeholder="Uso previsto, observaciones operativas o datos adicionales."
                                    ></textarea>
                                    <div class="invalid-feedback js-master-cuenta-error-descripcion"></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-xl-5 master-account-side">
                            <section class="master-financial-box master-account-panel mb-3" aria-label="Saldo y comportamiento">
                                <div class="master-account-panel-body">
                                    <div class="d-flex flex-column flex-md-row align-items-md-start justify-content-between gap-3 mb-3">
                                        <div>
                                            <h3 class="master-financial-box-title mb-1">Saldo y comportamiento</h3>
                                            <p class="master-financial-box-text small mb-0">
                                                Define con cuanto inicia la cuenta y si puede quedar por debajo de cero.
                                            </p>
                                        </div>
                                        <span class="master-financial-balance-pill js-master-cuenta-balance-kicker">Saldo inicial</span>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-12 col-md-6 col-lg-12">
                                            <label for="master_cuenta_saldo_inicial" class="form-label">Saldo inicial</label>
                                            <input
                                                type="number"
                                                class="form-control js-master-cuenta-saldo-inicial"
                                                id="master_cuenta_saldo_inicial"
                                                name="saldo_inicial"
                                                step="0.01"
                                                min="-999999999999.99"
                                                max="999999999999.99"
                                                value="0"
                                            >
                                            <div class="invalid-feedback js-master-cuenta-error-saldo_inicial"></div>
                                            <small class="form-text-help">
                                                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                                En edicion ya no cambia este valor: desde ese punto los ajustes deben hacerse con notas.
                                            </small>
                                        </div>
                                        <div class="col-12 col-md-6 col-lg-12">
                                            <div class="master-financial-balance-card">
                                                <div class="master-financial-balance-label mb-1">Saldo actual</div>
                                                <strong class="d-block fs-5 js-master-cuenta-saldo-actual-preview">0,00</strong>
                                                <small class="js-master-cuenta-saldo-actual-note">Se actualiza con saldo inicial, notas credito/debito y anulaciones.</small>
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input js-master-cuenta-permite-negativo" type="checkbox" role="switch" id="master_cuenta_permite_negativo" name="permite_saldo_negativo">
                                                <label class="form-check-label" for="master_cuenta_permite_negativo">Permitir saldo negativo</label>
                                            </div>
                                            <small class="form-text-help">
                                                <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>
                                                Util para cuentas puente, sobregiros o cajas en regularizacion.
                                            </small>
                                        </div>
                                        <div class="col-12">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input js-master-cuenta-activo" type="checkbox" role="switch" id="master_cuenta_activo" name="activo" checked>
                                                <label class="form-check-label" for="master_cuenta_activo">Cuenta activa</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <section class="master-financial-box master-account-panel" aria-label="Metodos de pago vinculados">
                                <div class="master-account-panel-body">
                                    <div class="mb-3">
                                        <h3 class="master-financial-box-title mb-1">Metodos de pago vinculados</h3>
                                        <p class="master-financial-box-text small mb-0">
                                            Solo podras usar en notas los metodos compatibles con la moneda seleccionada.
                                        </p>
                                    </div>
                                    <div class="master-linked-grid js-master-cuenta-metodos-list">
                                        <div class="master-linked-empty">Cargando metodos de pago...</div>
                                    </div>
                                    <div class="invalid-feedback d-block js-master-cuenta-error-metodos_pago"></div>
                                </div>
                            </section>
                        </div>
                    </div>
                </div>
                <div class="modal-footer master-account-modal-footer">
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only"
                        data-bs-dismiss="modal"
                        title="Cerrar"
                        aria-label="Cerrar"
                    >
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                    <button
                        type="submit"
                        class="btn page-btn-primary btn-icon-only js-master-cuenta-submit"
                        title="Guardar"
                        aria-label="Guardar"
                    >
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="masterMetodoPagoModal" tabindex="-1" aria-labelledby="masterMetodoPagoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-lg-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-master-metodo-modal-title" id="masterMetodoPagoModalLabel">Nuevo metodo de pago</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form class="js-master-metodo-form" enctype="multipart/form-data" novalidate>
                <div class="modal-body">
                    <input type="hidden" name="id" class="js-master-metodo-id">
                    <div class="row g-3">
                        <div class="col-12 col-md-8">
                            <label for="master_metodo_nombre" class="form-label d-flex align-items-center gap-1">
                                <span>Metodo de pago</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Nombre operativo que vera el usuario en ventas y cajas."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <input
                                type="text"
                                class="form-control js-master-metodo-nombre"
                                id="master_metodo_nombre"
                                name="nombre"
                                maxlength="80"
                                placeholder="Ej: Transferencia Bancaria"
                                required
                            >
                            <div class="invalid-feedback js-master-metodo-error-nombre"></div>
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="master_metodo_tipo" class="form-label d-flex align-items-center gap-1">
                                <span>Tipo</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Clasificacion del metodo para reportes."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <select id="master_metodo_tipo" name="tipo" class="form-select js-master-metodo-tipo" required>
                                <option value="efectivo">Efectivo</option>
                                <option value="transferencia">Transferencia</option>
                                <option value="tarjeta">Tarjeta</option>
                                <option value="biopago">BioPago</option>
                                <option value="otro">Otro</option>
                            </select>
                            <div class="invalid-feedback js-master-metodo-error-tipo"></div>
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="master_metodo_moneda" class="form-label d-flex align-items-center gap-1">
                                <span>Moneda</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="La moneda debe existir en las tasas de cambio registradas."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <select
                                class="form-select js-master-metodo-moneda"
                                id="master_metodo_moneda"
                                name="moneda"
                                required
                            >
                                <option value="VES">VES</option>
                            </select>
                            <small class="form-text-help js-master-metodo-currency-note">
                                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                Monedas disponibles segun las tasas de cambio activas registradas.
                            </small>
                            <div class="invalid-feedback js-master-metodo-error-moneda"></div>
                        </div>
                        <div class="col-12 col-md-8">
                            <label for="master_metodo_icono" class="form-label d-flex align-items-center gap-1">
                                <span>Icono</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Sube PNG, JPG, WEBP, SVG o GIF. Maximo 1 MB."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <input
                                type="file"
                                class="form-control js-master-metodo-icono"
                                id="master_metodo_icono"
                                name="icono"
                                accept=".png,.jpg,.jpeg,.webp,.svg,.gif,image/png,image/jpeg,image/webp,image/svg+xml,image/gif"
                            >
                            <div class="invalid-feedback js-master-metodo-error-icono"></div>
                            <small class="form-text-help mt-2 d-inline-flex js-master-metodo-icono-preview-text">
                                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                Sin icono cargado, se usara el icono por defecto.
                            </small>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label">Vista previa</label>
                            <div class="master-icon-preview-wrap">
                                <div class="master-icon-preview">
                                    <img
                                        src="{{ asset('assets/images/payment-methods/default.svg') }}"
                                        alt="Icono del metodo de pago"
                                        class="js-master-metodo-icono-preview"
                                    >
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input js-master-metodo-icono-default" type="checkbox" role="switch" id="master_metodo_icono_default" name="usar_icono_default">
                                <label class="form-check-label" for="master_metodo_icono_default">Usar icono por defecto</label>
                            </div>
                            <small class="form-text-help">
                                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                Si cambias el icono, el archivo anterior se elimina automaticamente.
                            </small>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input js-master-metodo-activo" type="checkbox" role="switch" id="master_metodo_activo" name="activo" checked>
                                <label class="form-check-label" for="master_metodo_activo">Metodo activo</label>
                            </div>
                            <small class="form-text-help">
                                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                Solo metodos activos deben mostrarse en el punto de venta.
                            </small>
                        </div>
                        <div class="col-12">
                            <section class="master-financial-box">
                                <div class="master-account-panel-body">
                                    <div class="mb-3">
                                        <h3 class="master-financial-box-title mb-1">Cuentas financieras asociadas</h3>
                                        <p class="master-financial-box-text small mb-0">
                                            Vincula solo cuentas activas de la misma moneda para que las notas ajusten el saldo correcto.
                                        </p>
                                    </div>
                                    <div class="master-linked-grid js-master-metodo-cuentas-list">
                                        <div class="master-linked-empty">Cargando cuentas financieras...</div>
                                    </div>
                                    <div class="invalid-feedback d-block js-master-metodo-error-cuentas_financieras"></div>
                                </div>
                            </section>
                        </div>
                        <div class="col-12">
                            <section class="master-metodo-config-box" aria-label="Configuracion operativa de caja y cambio">
                                <div class="master-metodo-config-head">
                                    <div class="master-metodo-config-copy">
                                        <p class="master-metodo-config-title mb-1">Caja y cambio</p>
                                        <p class="master-metodo-config-text mb-0">
                                            Define como participa este metodo en cambio, apertura, cierre, arqueo y gaveta.
                                        </p>
                                    </div>
                                    <div class="master-metodo-config-order">
                                        <label for="master_metodo_orden_caja" class="form-label mb-1">Orden en caja</label>
                                        <input
                                            type="number"
                                            class="form-control js-master-metodo-orden-caja"
                                            id="master_metodo_orden_caja"
                                            name="orden_caja"
                                            min="0"
                                            max="9999"
                                            step="1"
                                            value="0"
                                        >
                                        <small class="form-text-help master-metodo-config-order-help">
                                            <i class="bi bi-sort-numeric-down me-1" aria-hidden="true"></i>
                                            Menor numero = aparece primero en apertura, cierre y POS.
                                        </small>
                                    </div>
                                </div>
                                <div class="master-metodo-config-grid">
                                    <div class="master-metodo-config-item master-metodo-config-item-wide">
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input js-master-metodo-permite-cambio" type="checkbox" role="switch" id="master_metodo_permite_cambio" name="permite_cambio" checked>
                                            <label class="form-check-label" for="master_metodo_permite_cambio">Permitir cambio</label>
                                        </div>
                                        <small class="master-metodo-config-help">
                                            <i class="bi bi-arrow-left-right me-1" aria-hidden="true"></i>
                                            Disponible para entregar vuelto al cliente.
                                        </small>
                                    </div>
                                    <div class="master-metodo-config-item">
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input js-master-metodo-usa-caja" type="checkbox" role="switch" id="master_metodo_usa_caja" name="usa_en_caja" checked>
                                            <label class="form-check-label" for="master_metodo_usa_caja">Controlar en caja</label>
                                        </div>
                                        <small class="master-metodo-config-help">
                                            <i class="bi bi-cash-coin me-1" aria-hidden="true"></i>
                                            Entra en la sesion y sus reportes.
                                        </small>
                                    </div>
                                    <div class="master-metodo-config-item">
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input js-master-metodo-apertura-caja" type="checkbox" role="switch" id="master_metodo_apertura_caja" name="usa_en_apertura_caja">
                                            <label class="form-check-label" for="master_metodo_apertura_caja">Usar en apertura</label>
                                        </div>
                                        <small class="master-metodo-config-help">
                                            <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i>
                                            Permite cargar fondo inicial.
                                        </small>
                                    </div>
                                    <div class="master-metodo-config-item">
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input js-master-metodo-cierre-caja" type="checkbox" role="switch" id="master_metodo_cierre_caja" name="requiere_declaracion_cierre">
                                            <label class="form-check-label" for="master_metodo_cierre_caja">Declarar en cierre</label>
                                        </div>
                                        <small class="master-metodo-config-help">
                                            <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>
                                            Pide monto contado al cerrar.
                                        </small>
                                    </div>
                                    <div class="master-metodo-config-item">
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input js-master-metodo-arqueo-caja" type="checkbox" role="switch" id="master_metodo_arqueo_caja" name="participa_arqueo_caja">
                                            <label class="form-check-label" for="master_metodo_arqueo_caja">Participa en arqueo</label>
                                        </div>
                                        <small class="master-metodo-config-help">
                                            <i class="bi bi-clipboard2-check me-1" aria-hidden="true"></i>
                                            Afecta faltantes y sobrantes.
                                        </small>
                                    </div>
                                    <div class="master-metodo-config-item">
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input js-master-metodo-abre-gaveta" type="checkbox" role="switch" id="master_metodo_abre_gaveta" name="abre_gaveta">
                                            <label class="form-check-label" for="master_metodo_abre_gaveta">Abre gaveta</label>
                                        </div>
                                        <small class="master-metodo-config-help">
                                            <i class="bi bi-inboxes me-1" aria-hidden="true"></i>
                                            Dispara la apertura fisica.
                                        </small>
                                    </div>
                                </div>
                            </section>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only"
                        data-bs-dismiss="modal"
                        title="Cerrar"
                        aria-label="Cerrar"
                    >
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                    <button
                        type="submit"
                        class="btn page-btn-primary btn-icon-only js-master-metodo-submit"
                        title="Guardar"
                        aria-label="Guardar"
                    >
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="masterPosEquipoModal" tabindex="-1" aria-labelledby="masterPosEquipoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-master-pos-equipo-modal-title" id="masterPosEquipoModalLabel">Configuracion comercial del equipo</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form class="js-master-pos-equipo-form" novalidate>
                <div class="modal-body">
                    <input type="hidden" name="id" class="js-master-pos-equipo-id">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label for="master_pos_equipo_codigo" class="form-label">Codigo</label>
                            <input type="text" class="form-control js-master-pos-equipo-codigo" id="master_pos_equipo_codigo" readonly>
                        </div>
                        <div class="col-12 col-md-8">
                            <label for="master_pos_equipo_nombre" class="form-label">Equipo POS</label>
                            <input type="text" class="form-control js-master-pos-equipo-nombre" id="master_pos_equipo_nombre" readonly>
                        </div>
                        <div class="col-12 col-lg-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input js-master-pos-equipo-caja" type="checkbox" role="switch" id="master_pos_equipo_caja" name="usa_caja_registradora">
                                <label class="form-check-label" for="master_pos_equipo_caja">Usa caja registradora</label>
                            </div>
                            <small class="form-text-help">
                                <i class="bi bi-cash-coin me-1" aria-hidden="true"></i>
                                Si se desactiva, el POS omite apertura, cierre y validaciones de caja para este equipo.
                            </small>
                        </div>
                        <div class="col-12 col-lg-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input js-master-pos-equipo-auto" type="checkbox" role="switch" id="master_pos_equipo_auto" name="apertura_automatica">
                                <label class="form-check-label" for="master_pos_equipo_auto">Apertura automatica</label>
                            </div>
                            <small class="form-text-help">
                                <i class="bi bi-lightning-charge me-1" aria-hidden="true"></i>
                                Abre caja automaticamente cuando la venta tenga pagos o cambio en efectivo.
                            </small>
                        </div>
                        <div class="col-12">
                            <label for="master_pos_equipo_driver" class="form-label d-flex align-items-center gap-1">
                                <span>Driver de integracion</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Reserva operativa para integraciones por equipo. Usa Sin integracion si este equipo no procesa BioPago."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <select id="master_pos_equipo_driver" name="integracion_driver" class="form-select js-master-pos-equipo-driver">
                                <option value="ninguno">Sin integracion</option>
                                <option value="biopago_bdv">BioPago BDV</option>
                            </select>
                            <div class="invalid-feedback js-master-pos-equipo-error-integracion_driver"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only"
                        data-bs-dismiss="modal"
                        title="Cerrar"
                        aria-label="Cerrar"
                    >
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                    <button
                        type="submit"
                        class="btn page-btn-primary btn-icon-only js-master-pos-equipo-submit"
                        title="Guardar"
                        aria-label="Guardar"
                    >
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="masterBiopagoModal" tabindex="-1" aria-labelledby="masterBiopagoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-master-biopago-modal-title" id="masterBiopagoModalLabel">Nueva configuracion BioPago</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form class="js-master-biopago-form" novalidate>
                <div class="modal-body">
                    <input type="hidden" name="id" class="js-master-biopago-id">
                    <div class="row g-3">
                        <div class="col-12 col-lg-7">
                            <label for="master_biopago_nombre" class="form-label d-flex align-items-center gap-1">
                                <span>Perfil</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Nombre interno para identificar la configuracion BioPago."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <input
                                type="text"
                                class="form-control js-master-biopago-nombre"
                                id="master_biopago_nombre"
                                name="nombre"
                                maxlength="120"
                                placeholder="Ej: Biopago caja principal"
                                required
                            >
                            <div class="invalid-feedback js-master-biopago-error-nombre"></div>
                        </div>
                        <div class="col-12 col-lg-5">
                            <label for="master_biopago_ambito" class="form-label d-flex align-items-center gap-1">
                                <span>Ambito</span>
                                <i
                                    class="bi bi-question-circle-fill field-help-icon"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="Global para todo el sistema, sucursal o equipo POS especifico."
                                    aria-hidden="true"
                                ></i>
                            </label>
                            <select id="master_biopago_ambito" name="ambito" class="form-select js-master-biopago-ambito" required>
                                <option value="global">Global</option>
                                <option value="sucursal">Sucursal</option>
                                <option value="equipo">Equipo</option>
                            </select>
                            <div class="invalid-feedback js-master-biopago-error-ambito"></div>
                        </div>

                        <div class="col-12 col-lg-6 js-master-biopago-sucursal-wrap d-none">
                            <label for="master_biopago_sucursal_id" class="form-label">Sucursal</label>
                            <select id="master_biopago_sucursal_id" name="sucursal_id" class="form-select js-master-biopago-sucursal">
                                <option value="">Seleccione una sucursal...</option>
                            </select>
                            <div class="invalid-feedback js-master-biopago-error-sucursal_id"></div>
                        </div>
                        <div class="col-12 col-lg-6 js-master-biopago-equipo-wrap d-none">
                            <label for="master_biopago_equipo_id" class="form-label">Equipo POS</label>
                            <select id="master_biopago_equipo_id" name="equipo_id" class="form-select js-master-biopago-equipo">
                                <option value="">Seleccione un equipo...</option>
                            </select>
                            <div class="invalid-feedback js-master-biopago-error-equipo_id"></div>
                        </div>

                        <div class="col-12 col-lg-3">
                            <label for="master_biopago_proveedor" class="form-label">Proveedor</label>
                            <input
                                type="text"
                                class="form-control js-master-biopago-proveedor"
                                id="master_biopago_proveedor"
                                name="proveedor"
                                maxlength="40"
                                value="BDV"
                                readonly
                            >
                            <div class="invalid-feedback js-master-biopago-error-proveedor"></div>
                        </div>
                        <div class="col-12 col-lg-3">
                            <label for="master_biopago_modo" class="form-label">Modo</label>
                            <select id="master_biopago_modo" name="modo" class="form-select js-master-biopago-modo" required>
                                <option value="produccion">Produccion</option>
                                <option value="sandbox">Sandbox</option>
                            </select>
                            <div class="invalid-feedback js-master-biopago-error-modo"></div>
                        </div>
                        <div class="col-12 col-lg-3">
                            <label for="master_biopago_timeout_segundos" class="form-label">Timeout (s)</label>
                            <input
                                type="number"
                                class="form-control js-master-biopago-timeout"
                                id="master_biopago_timeout_segundos"
                                name="timeout_segundos"
                                min="5"
                                max="120"
                                value="30"
                                required
                            >
                            <div class="invalid-feedback js-master-biopago-error-timeout_segundos"></div>
                        </div>
                        <div class="col-12 col-lg-3">
                            <label for="master_biopago_cierre_operativo_hora" class="form-label">Cierre operativo</label>
                            <input
                                type="time"
                                class="form-control js-master-biopago-cierre"
                                id="master_biopago_cierre_operativo_hora"
                                name="cierre_operativo_hora"
                                value="23:00"
                            >
                            <div class="invalid-feedback js-master-biopago-error-cierre_operativo_hora"></div>
                        </div>

                        <div class="col-12 col-lg-4">
                            <label for="master_biopago_afiliacion_codigo" class="form-label">Codigo afiliacion</label>
                            <input
                                type="text"
                                class="form-control js-master-biopago-afiliacion"
                                id="master_biopago_afiliacion_codigo"
                                name="afiliacion_codigo"
                                maxlength="80"
                                placeholder="Ej: AFI-123456"
                            >
                            <div class="invalid-feedback js-master-biopago-error-afiliacion_codigo"></div>
                        </div>
                        <div class="col-12 col-lg-4">
                            <label for="master_biopago_terminal_codigo" class="form-label">Terminal</label>
                            <input
                                type="text"
                                class="form-control js-master-biopago-terminal"
                                id="master_biopago_terminal_codigo"
                                name="terminal_codigo"
                                maxlength="80"
                                placeholder="Ej: TERM-01"
                            >
                            <div class="invalid-feedback js-master-biopago-error-terminal_codigo"></div>
                        </div>
                        <div class="col-12 col-lg-4">
                            <label for="master_biopago_merchant_codigo" class="form-label">Merchant</label>
                            <input
                                type="text"
                                class="form-control js-master-biopago-merchant"
                                id="master_biopago_merchant_codigo"
                                name="merchant_codigo"
                                maxlength="80"
                                placeholder="Ej: MERCH-001"
                            >
                            <div class="invalid-feedback js-master-biopago-error-merchant_codigo"></div>
                        </div>

                        <div class="col-12">
                            <label for="master_biopago_api_base_url" class="form-label">URL API base</label>
                            <input
                                type="url"
                                class="form-control js-master-biopago-api-base"
                                id="master_biopago_api_base_url"
                                name="api_base_url"
                                maxlength="255"
                                placeholder="https://api.proveedor.biopago/"
                            >
                            <div class="invalid-feedback js-master-biopago-error-api_base_url"></div>
                        </div>

                        <div class="col-12 col-lg-6">
                            <label for="master_biopago_api_usuario" class="form-label">Usuario API</label>
                            <input
                                type="text"
                                class="form-control js-master-biopago-api-usuario"
                                id="master_biopago_api_usuario"
                                name="api_usuario"
                                maxlength="120"
                                placeholder="Dejar en blanco para conservar"
                            >
                            <div class="invalid-feedback js-master-biopago-error-api_usuario"></div>
                        </div>
                        <div class="col-12 col-lg-6">
                            <label for="master_biopago_api_clave" class="form-label">Clave API</label>
                            <input
                                type="password"
                                class="form-control js-master-biopago-api-clave"
                                id="master_biopago_api_clave"
                                name="api_clave"
                                maxlength="200"
                                placeholder="Dejar en blanco para conservar"
                            >
                            <div class="invalid-feedback js-master-biopago-error-api_clave"></div>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input js-master-biopago-limpiar-credenciales" type="checkbox" role="switch" id="master_biopago_limpiar_credenciales" name="limpiar_credenciales">
                                <label class="form-check-label" for="master_biopago_limpiar_credenciales">Limpiar credenciales guardadas</label>
                            </div>
                            <small class="form-text-help">
                                <i class="bi bi-shield-lock me-1" aria-hidden="true"></i>
                                Las credenciales se almacenan cifradas en base de datos.
                            </small>
                        </div>

                        <div class="col-12">
                            <label for="master_biopago_observaciones" class="form-label">Observaciones</label>
                            <textarea
                                class="form-control js-master-biopago-observaciones"
                                id="master_biopago_observaciones"
                                name="observaciones"
                                rows="3"
                                maxlength="1000"
                                placeholder="Notas operativas sobre esta configuracion."
                            ></textarea>
                            <div class="invalid-feedback js-master-biopago-error-observaciones"></div>
                        </div>

                        <div class="col-12 col-lg-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input js-master-biopago-fallback" type="checkbox" role="switch" id="master_biopago_fallback" name="permite_fallback_manual" checked>
                                <label class="form-check-label" for="master_biopago_fallback">Permitir fallback manual</label>
                            </div>
                            <small class="form-text-help">
                                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                Si falla BioPago, el cajero puede registrar el cobro por metodo alterno.
                            </small>
                        </div>
                        <div class="col-12 col-lg-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input js-master-biopago-activo" type="checkbox" role="switch" id="master_biopago_activo" name="activo">
                                <label class="form-check-label" for="master_biopago_activo">BioPago activo</label>
                            </div>
                            <small class="form-text-help">
                                <i class="bi bi-power me-1" aria-hidden="true"></i>
                                Puedes activar/desactivar esta integracion cuando lo necesites.
                            </small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only"
                        data-bs-dismiss="modal"
                        title="Cerrar"
                        aria-label="Cerrar"
                    >
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                    <button
                        type="submit"
                        class="btn page-btn-primary btn-icon-only js-master-biopago-submit"
                        title="Guardar"
                        aria-label="Guardar"
                    >
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
