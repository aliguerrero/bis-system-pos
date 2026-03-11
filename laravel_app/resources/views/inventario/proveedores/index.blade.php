@extends('layouts.app')

@section('content')
<section class="page-hero">
    <div>
        <p class="page-kicker mb-2">Inventario</p>
        <h1 class="page-title mb-2">Proveedores</h1>
        <p class="page-description mb-0">
            Gestiona la base de proveedores y su disponibilidad para compras de productos.
        </p>
    </div>
</section>

<section
    id="proveedores-app"
    class="proveedores-layout"
    data-list-url="{{ route('inventario.proveedores.list') }}"
    data-options-url="{{ route('inventario.proveedores.options') }}"
    data-products-url-template="{{ route('inventario.proveedores.products', ['proveedor' => '__id__']) }}"
    data-store-url="{{ route('inventario.proveedores.store') }}"
    data-update-url-template="{{ route('inventario.proveedores.update', ['proveedor' => '__id__']) }}"
    data-delete-url-template="{{ route('inventario.proveedores.destroy', ['proveedor' => '__id__']) }}"
>
    <article class="products-card proveedores-card">
        <div class="products-toolbar">
            <div class="products-toolbar-main">
                <input
                    type="search"
                    class="form-control products-search js-proveedor-search"
                    placeholder="Buscar por RIF, razon social, categoria o contacto..."
                    maxlength="120"
                >
                <button
                    type="button"
                    class="btn products-refresh-btn js-proveedor-refresh"
                    title="Actualizar proveedores"
                    aria-label="Actualizar proveedores"
                >
                    <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                </button>
                <button
                    type="button"
                    class="btn page-btn-primary btn-icon-only js-proveedor-create"
                    title="Nuevo proveedor"
                    aria-label="Nuevo proveedor"
                >
                    <i class="bi bi-plus-circle" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <div class="products-mobile-cards js-proveedor-mobile-cards"></div>

        <div class="products-table-wrap">
            <div class="table-responsive">
                <table class="table products-table proveedores-table mb-0">
                    <thead>
                        <tr>
                            <th>RIF</th>
                            <th>Razon social</th>
                            <th>Categoria</th>
                            <th>Contacto</th>
                            <th>Productos</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="js-proveedor-tbody">
                        <tr>
                            <td colspan="7" class="py-4 text-muted">Cargando proveedores...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="products-pagination js-proveedor-pagination mt-3"></div>
    </article>
</section>

<div class="modal fade" id="proveedorModal" tabindex="-1" aria-labelledby="proveedorModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-proveedor-modal-title" id="proveedorModalLabel">Nuevo proveedor</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form class="js-proveedor-form" novalidate>
                <div class="modal-body">
                    <input type="hidden" class="js-proveedor-id" name="id">
                    <div class="row g-3">
                        <div class="col-12 col-md-5">
                            <label for="proveedor_rif" class="form-label d-flex align-items-center gap-1">
                                <span>RIF</span>
                                <i class="bi bi-question-circle-fill field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Identificador fiscal del proveedor. Ejemplo: J-12345678-9." aria-hidden="true"></i>
                            </label>
                            <input type="text" class="form-control js-proveedor-rif" id="proveedor_rif" name="rif" maxlength="20" placeholder="J-12345678-9" autocomplete="off" required>
                            <div class="invalid-feedback js-proveedor-error-rif"></div>
                        </div>

                        <div class="col-12 col-md-7">
                            <label for="proveedor_razon_social" class="form-label d-flex align-items-center gap-1">
                                <span>Razon social</span>
                                <i class="bi bi-question-circle-fill field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Nombre legal o comercial del proveedor." aria-hidden="true"></i>
                            </label>
                            <input type="text" class="form-control js-proveedor-razon-social" id="proveedor_razon_social" name="razon_social" maxlength="150" placeholder="Nombre del proveedor" autocomplete="off" required>
                            <div class="invalid-feedback js-proveedor-error-razon_social"></div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="proveedor_categoria" class="form-label d-flex align-items-center gap-1">
                                <span>Categoria</span>
                                <i class="bi bi-question-circle-fill field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Tipo de proveedor para clasificacion interna." aria-hidden="true"></i>
                            </label>
                            <input type="text" class="form-control js-proveedor-categoria" id="proveedor_categoria" name="categoria" maxlength="120" list="proveedor_categoria_list" placeholder="Materia prima, transporte, servicio tecnico...">
                            <datalist id="proveedor_categoria_list" class="js-proveedor-categoria-list"></datalist>
                            <div class="invalid-feedback js-proveedor-error-categoria"></div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="proveedor_telefono" class="form-label d-flex align-items-center gap-1">
                                <span>Telefono</span>
                                <i class="bi bi-question-circle-fill field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Telefono principal de contacto del proveedor." aria-hidden="true"></i>
                            </label>
                            <input type="text" class="form-control js-proveedor-telefono" id="proveedor_telefono" name="telefono" maxlength="50" placeholder="+58 412 0000000" autocomplete="off">
                            <div class="invalid-feedback js-proveedor-error-telefono"></div>
                        </div>

                        <div class="col-12">
                            <label for="proveedor_email" class="form-label d-flex align-items-center gap-1">
                                <span>Correo electronico</span>
                                <i class="bi bi-question-circle-fill field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Correo para ordenes de compra o contacto administrativo." aria-hidden="true"></i>
                            </label>
                            <input type="email" class="form-control js-proveedor-email" id="proveedor_email" name="email" maxlength="150" placeholder="compras@proveedor.com" autocomplete="off">
                            <div class="invalid-feedback js-proveedor-error-email"></div>
                        </div>

                        <div class="col-12">
                            <label for="proveedor_direccion" class="form-label">Direccion</label>
                            <textarea class="form-control js-proveedor-direccion" id="proveedor_direccion" name="direccion" rows="2" maxlength="255" placeholder="Direccion fiscal o comercial del proveedor"></textarea>
                            <div class="invalid-feedback js-proveedor-error-direccion"></div>
                        </div>

                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input js-proveedor-activo" type="checkbox" role="switch" id="proveedor_activo" name="activo" checked>
                                <label class="form-check-label" for="proveedor_activo">Proveedor activo para compras</label>
                            </div>
                            <p class="form-text-help mb-0">
                                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                Si lo desactivas, se mantiene historial pero no aparecera en opciones activas.
                            </p>
                            <div class="invalid-feedback d-block js-proveedor-error-activo"></div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn page-btn-soft btn-icon-only" data-bs-dismiss="modal" title="Cerrar" aria-label="Cerrar">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                    <button type="submit" class="btn page-btn-primary btn-icon-only js-proveedor-submit" title="Guardar" aria-label="Guardar">
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="proveedorProductosModal" tabindex="-1" aria-labelledby="proveedorProductosModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable modal-fullscreen-lg-down">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title fs-5 mb-1 js-proveedor-products-title" id="proveedorProductosModalLabel">Productos del proveedor</h2>
                    <p class="mb-0 small text-muted js-proveedor-products-subtitle">Consulta de precios y equivalencias en Bs.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="proveedor-products-summary js-proveedor-products-summary"></div>

                <div class="proveedor-products-mobile js-proveedor-products-mobile"></div>

                <div class="proveedor-products-table-wrap">
                    <div class="table-responsive">
                        <table class="table products-table proveedor-products-table mb-0">
                            <thead>
                                <tr>
                                    <th>Producto</th>
                                    <th>Precio proveedor</th>
                                    <th>Equiv. Bs</th>
                                    <th>Precio venta</th>
                                    <th>Equiv. Bs</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody class="js-proveedor-products-tbody">
                                <tr>
                                    <td colspan="6" class="py-4 text-muted">Selecciona un proveedor para visualizar sus productos.</td>
                                </tr>
                            </tbody>
                        </table>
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
@endsection
