@extends('layouts.app')

@section('content')
<section class="page-hero">
    <div>
        <p class="page-kicker mb-2">Inventario</p>
        <h1 class="page-title mb-2">Gestion de productos</h1>
        <p class="page-description mb-0">
            Administra productos simples y compuestos, imagen, precios por lista y datos de stock.
        </p>
    </div>
</section>

<section
    id="productos-app"
    class="products-layout"
    data-list-url="{{ route('productos.list') }}"
    data-options-url="{{ route('productos.options') }}"
    data-show-url-template="{{ route('productos.show', ['producto' => '__id__']) }}"
    data-store-url="{{ route('productos.store') }}"
    data-update-url-template="{{ route('productos.update', ['producto' => '__id__']) }}"
    data-delete-url-template="{{ route('productos.destroy', ['producto' => '__id__']) }}"
    data-default-image-url="{{ asset('assets/images/products/default.svg') }}"
    data-app-base-url="{{ rtrim(url('/'), '/') }}"
>
    <article class="products-card">
        <div class="products-toolbar">
            <div class="products-toolbar-main">
                <input
                    type="search"
                    class="form-control products-search js-products-search"
                    placeholder="Buscar por SKU, nombre o categoria..."
                    maxlength="120"
                >
                <button
                    type="button"
                    class="btn products-refresh-btn js-products-refresh"
                    title="Actualizar productos"
                    aria-label="Actualizar productos"
                >
                    <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                </button>
                <button
                    type="button"
                    class="btn page-btn-primary btn-icon-only js-products-create"
                    title="Nuevo producto"
                    aria-label="Nuevo producto"
                >
                    <i class="bi bi-plus-circle" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <div class="products-mobile-cards js-products-mobile-cards"></div>

        <div class="products-table-wrap">
            <div class="table-responsive">
                <table class="table products-table mb-0">
                    <thead class="js-products-thead">
                        <tr>
                            <th>SKU</th>
                            <th>Producto</th>
                            <th>Tipo</th>
                            <th>Precio</th>
                            <th>Stock</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="js-products-tbody">
                        <tr>
                            <td colspan="7" class="py-4 text-muted">Cargando productos...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="products-pagination js-products-pagination mt-3"></div>
    </article>
</section>

<div class="modal fade" id="productoModal" tabindex="-1" aria-labelledby="productoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-producto-modal-title" id="productoModalLabel">Nuevo producto</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form class="js-producto-form" novalidate enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="id" class="js-producto-id">
                    <div class="product-sticky-summary">
                        <div class="product-price-ribbon">
                            <div class="product-price-ribbon-item">
                                <span class="product-price-ribbon-label">Costo</span>
                                <strong class="js-producto-ribbon-costo">0,00</strong>
                            </div>
                            <div class="product-price-ribbon-item">
                                <span class="product-price-ribbon-label">Margen</span>
                                <strong class="js-producto-ribbon-margen">0,00 %</strong>
                            </div>
                            <div class="product-price-ribbon-item">
                                <span class="product-price-ribbon-label">IVA</span>
                                <strong class="js-producto-ribbon-impuesto">0,00 %</strong>
                            </div>
                            <div class="product-price-ribbon-item product-price-ribbon-item-main">
                                <span class="product-price-ribbon-label">Precio final</span>
                                <strong><span class="js-producto-ribbon-moneda">VES</span> <span class="js-producto-ribbon-precio-final">0,00</span></strong>
                            </div>
                            <div class="product-price-ribbon-item">
                                <span class="product-price-ribbon-label">Equivalente Bs</span>
                                <strong>VES <span class="js-producto-ribbon-precio-ves">0,00</span></strong>
                            </div>
                        </div>
                    </div>
                    <div class="product-form-tabs-wrap">
                        <ul class="nav nav-tabs product-form-tabs js-producto-tabs" id="productoFormTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active js-producto-tab-trigger" data-product-tab="datos" id="producto-tab-datos" data-bs-toggle="tab" data-bs-target="#producto-tab-datos-pane" type="button" role="tab" aria-controls="producto-tab-datos-pane" aria-selected="true">
                                    <i class="bi bi-box-seam me-1" aria-hidden="true"></i>Datos y costo
                                </button>
                            </li>
                            <li class="nav-item d-none js-producto-tab-composicion-item" role="presentation">
                                <button class="nav-link js-producto-tab-trigger" data-product-tab="composicion" id="producto-tab-composicion" data-bs-toggle="tab" data-bs-target="#producto-tab-composicion-pane" type="button" role="tab" aria-controls="producto-tab-composicion-pane" aria-selected="false">
                                    <i class="bi bi-diagram-3 me-1" aria-hidden="true"></i>Composicion
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link js-producto-tab-trigger" data-product-tab="imagen" id="producto-tab-imagen" data-bs-toggle="tab" data-bs-target="#producto-tab-imagen-pane" type="button" role="tab" aria-controls="producto-tab-imagen-pane" aria-selected="false">
                                    <i class="bi bi-image me-1" aria-hidden="true"></i>Imagen
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link js-producto-tab-trigger" data-product-tab="proveedores" id="producto-tab-proveedores" data-bs-toggle="tab" data-bs-target="#producto-tab-proveedores-pane" type="button" role="tab" aria-controls="producto-tab-proveedores-pane" aria-selected="false">
                                    <i class="bi bi-truck me-1" aria-hidden="true"></i>Proveedores
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link js-producto-tab-trigger" data-product-tab="precios" id="producto-tab-precios" data-bs-toggle="tab" data-bs-target="#producto-tab-precios-pane" type="button" role="tab" aria-controls="producto-tab-precios-pane" aria-selected="false">
                                    <i class="bi bi-cash-stack me-1" aria-hidden="true"></i>Listas de precios
                                </button>
                            </li>
                        </ul>

                        <div class="tab-content product-form-tab-content" id="productoFormTabsContent">
                            <div class="tab-pane fade show active" id="producto-tab-datos-pane" role="tabpanel" aria-labelledby="producto-tab-datos" tabindex="0">
                                <div class="row g-3 pt-2">
                        <div class="col-12 col-md-4 col-xl-3">
                            <label for="producto_sku" class="form-label d-flex align-items-center gap-1">
                                <span>SKU / Codigo</span>
                                <i class="bi bi-question-circle-fill field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Codigo interno, de barras o QR para identificar el producto." aria-hidden="true"></i>
                            </label>
                            <div class="input-group">
                                <input type="text" class="form-control js-producto-sku" id="producto_sku" name="sku" maxlength="60" placeholder="Ej: 7591234567890" required>
                                <button type="button" class="btn page-btn-soft btn-icon-only js-producto-open-scanner" title="Escanear codigo" aria-label="Escanear codigo">
                                    <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="invalid-feedback js-producto-error-sku"></div>
                        </div>

                        <div class="col-12 col-md-8 col-xl-5">
                            <label for="producto_nombre" class="form-label d-flex align-items-center gap-1">
                                <span>Nombre del producto</span>
                                <i class="bi bi-question-circle-fill field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Nombre comercial visible en inventario, ventas y reportes." aria-hidden="true"></i>
                            </label>
                            <input type="text" class="form-control js-producto-nombre" id="producto_nombre" name="nombre" maxlength="120" placeholder="Ej: Pendon publicitario 60x90" required>
                            <div class="invalid-feedback js-producto-error-nombre"></div>
                        </div>

                        <div class="col-12 col-md-4 col-xl-2">
                            <label for="producto_categoria_id" class="form-label">Categoria</label>
                            <select class="form-select js-producto-categoria" id="producto_categoria_id" name="categoria_id">
                                <option value="">Sin categoria</option>
                            </select>
                            <div class="invalid-feedback js-producto-error-categoria_id"></div>
                        </div>

                        <div class="col-12 col-md-4 col-xl-2">
                            <label for="producto_unidad" class="form-label d-flex align-items-center gap-1">
                                <span>Unidad</span>
                                <i class="bi bi-question-circle-fill field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Define como se vende la cantidad en el POS (entero o decimal)." aria-hidden="true"></i>
                            </label>
                            <select class="form-select js-producto-unidad" id="producto_unidad" name="unidad">
                                <option value="UND">Unidad (Und)</option>
                            </select>
                            <div class="invalid-feedback js-producto-error-unidad"></div>
                        </div>

                        <div class="col-12 col-md-4 col-xl-3">
                            <label for="producto_tipo" class="form-label">Tipo</label>
                            <select class="form-select js-producto-tipo" id="producto_tipo" name="tipo_producto" required>
                                <option value="simple">Simple</option>
                                <option value="compuesto">Compuesto</option>
                            </select>
                            <div class="invalid-feedback js-producto-error-tipo_producto"></div>
                        </div>

                        <div class="col-12 col-md-4 col-xl-3">
                            <label for="producto_modo" class="form-label">Modo composicion</label>
                            <select class="form-select js-producto-modo" id="producto_modo" name="modo_composicion" required>
                                <option value="stock_propio">Stock propio</option>
                                <option value="descontar_componentes">Descontar componentes</option>
                            </select>
                            <div class="invalid-feedback js-producto-error-modo_composicion"></div>
                        </div>

                        <div class="col-12 col-md-4 col-xl-3">
                            <label for="producto_stock_min" class="form-label">Stock min.</label>
                            <input type="number" step="0.0001" min="0" class="form-control js-producto-stock-min" id="producto_stock_min" name="stock_min" placeholder="0.0000">
                            <div class="invalid-feedback js-producto-error-stock_min"></div>
                        </div>

                        <div class="col-12 col-md-4 col-xl-3">
                            <label for="producto_stock_max" class="form-label">Stock max.</label>
                            <input type="number" step="0.0001" min="0" class="form-control js-producto-stock-max" id="producto_stock_max" name="stock_max" placeholder="Opcional">
                            <div class="invalid-feedback js-producto-error-stock_max"></div>
                        </div>

                        <div class="col-12">
                            <div class="product-subcard product-pricing-card">
                                <h3 class="product-subcard-title mb-2">
                                    <i class="bi bi-calculator me-1" aria-hidden="true"></i>
                                    Costeo, margen y precio final
                                </h3>
                                <div class="row g-2">
                                    <div class="col-12 col-md-3">
                                        <label for="producto_moneda" class="form-label">Moneda de calculo</label>
                                        <select class="form-select js-producto-moneda" id="producto_moneda" name="moneda" required>
                                            <option value="VES">VES</option>
                                        </select>
                                        <div class="invalid-feedback js-producto-error-moneda"></div>
                                    </div>
                                    <div class="col-12 col-md-3">
                                        <label for="producto_impuesto_id" class="form-label">Impuesto</label>
                                        <select class="form-select js-producto-impuesto" id="producto_impuesto_id" name="impuesto_id">
                                            <option value="">Sin impuesto</option>
                                        </select>
                                        <div class="invalid-feedback js-producto-error-impuesto_id"></div>
                                    </div>
                                    <div class="col-12 col-md-3">
                                        <label for="producto_costo_base" class="form-label">Costo base</label>
                                        <input type="number" step="0.0001" min="0" class="form-control js-producto-costo-base" id="producto_costo_base" name="costo_base" placeholder="0.0000" required>
                                        <div class="invalid-feedback js-producto-error-costo_base"></div>
                                    </div>
                                    <div class="col-12 col-md-3">
                                        <label for="producto_margen_ganancia_pct" class="form-label">Margen ganancia (%)</label>
                                        <input type="number" step="0.01" min="0" class="form-control js-producto-margen" id="producto_margen_ganancia_pct" name="margen_ganancia_pct" placeholder="0.00" required>
                                        <div class="invalid-feedback js-producto-error-margen_ganancia_pct"></div>
                                    </div>

                                    <div class="col-12 col-md-3">
                                        <label for="producto_redondeo_precision" class="form-label">Redondeo</label>
                                        <select class="form-select js-producto-redondeo-precision" id="producto_redondeo_precision" name="redondeo_precision">
                                            <option value="0.01">0.01</option>
                                            <option value="0.05">0.05</option>
                                            <option value="0.10">0.10</option>
                                            <option value="0.50">0.50</option>
                                            <option value="1.00">1.00</option>
                                        </select>
                                        <div class="invalid-feedback js-producto-error-redondeo_precision"></div>
                                    </div>
                                    <div class="col-12 col-md-3 d-flex align-items-end">
                                        <div class="form-check form-switch mb-2">
                                            <input class="form-check-input js-producto-redondear" type="checkbox" role="switch" id="producto_redondear_precio" name="redondear_precio">
                                            <label class="form-check-label" for="producto_redondear_precio">Aplicar redondeo</label>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-3">
                                        <label for="producto_tasa_ves" class="form-label">Tasa a Bs (VES)</label>
                                        <input type="text" class="form-control js-producto-tasa-ves" id="producto_tasa_ves" value="1.000000" readonly>
                                    </div>
                                    <div class="col-12 col-md-3">
                                        <label for="producto_precio_base" class="form-label">Precio final calculado</label>
                                        <input type="number" step="0.0001" min="0" class="form-control js-producto-precio-base" id="producto_precio_base" name="precio_base" placeholder="0.0000" readonly required>
                                        <div class="invalid-feedback js-producto-error-precio_base"></div>
                                    </div>
                                    <div class="col-12">
                                        <p class="products-pricing-note mb-0">
                                            El precio final se calcula automaticamente con costo + margen + impuesto y se guarda en la moneda seleccionada.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <label for="producto_descripcion" class="form-label">Descripcion</label>
                            <textarea class="form-control js-producto-descripcion" id="producto_descripcion" name="descripcion" rows="4" maxlength="2000" placeholder="Detalle tecnico o comercial del producto."></textarea>
                            <div class="invalid-feedback js-producto-error-descripcion"></div>
                        </div>

                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input js-producto-activo" type="checkbox" role="switch" id="producto_activo" name="activo" checked>
                                <label class="form-check-label" for="producto_activo">Producto activo</label>
                            </div>
                        </div>
                    </div>
                            </div>

                            <div class="tab-pane fade d-none js-producto-composicion-pane" id="producto-tab-composicion-pane" role="tabpanel" aria-labelledby="producto-tab-composicion" tabindex="0">
                                <div class="row g-3 pt-2">
                                    <div class="col-12">
                                        <p class="products-pricing-note js-producto-composicion-note d-none mb-0">
                                            Para productos compuestos con modo <strong>Descontar componentes</strong>, agrega los materiales o productos simples que se van a consumir.
                                        </p>
                                    </div>
                                    <div class="col-12 js-producto-componentes-wrap d-none">
                                        <div class="product-subcard">
                                            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                                <h3 class="product-subcard-title mb-0">
                                                    <i class="bi bi-diagram-3 me-1" aria-hidden="true"></i>
                                                    Componentes del producto
                                                </h3>
                                                <button type="button" class="btn page-btn-soft btn-icon-only js-producto-add-componente" title="Agregar componente" aria-label="Agregar componente">
                                                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                            <div class="js-producto-componentes-rows"></div>
                                            <div class="invalid-feedback d-block js-producto-error-componentes"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="tab-pane fade" id="producto-tab-imagen-pane" role="tabpanel" aria-labelledby="producto-tab-imagen" tabindex="0">
                                <div class="row g-3 pt-2">
                                    <div class="col-12">
                                        <div class="product-subcard">
                                            <label for="producto_imagen" class="form-label">Imagen del producto</label>
                                            <input type="file" class="form-control js-producto-imagen" id="producto_imagen" name="imagen" accept=".png,.jpg,.jpeg,.webp,.svg,.gif,image/png,image/jpeg,image/webp,image/svg+xml,image/gif">
                                            <div class="invalid-feedback js-producto-error-imagen"></div>
                                            <div class="product-image-preview mt-2">
                                                <img src="{{ asset('assets/images/products/default.svg') }}" alt="Imagen del producto" class="js-producto-imagen-preview">
                                            </div>
                                            <div class="form-check form-switch mt-2">
                                                <input class="form-check-input js-producto-imagen-default" type="checkbox" role="switch" id="producto_imagen_default" name="usar_imagen_default">
                                                <label class="form-check-label" for="producto_imagen_default">Usar imagen predeterminada</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="tab-pane fade" id="producto-tab-proveedores-pane" role="tabpanel" aria-labelledby="producto-tab-proveedores" tabindex="0">
                                <div class="row g-3 pt-2">
                                    <div class="col-12">
                                        <div class="product-subcard">
                                            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                                <h3 class="product-subcard-title mb-0">
                                                    <i class="bi bi-truck me-1" aria-hidden="true"></i>
                                                    Proveedores del producto (opcional)
                                                </h3>
                                                <button type="button" class="btn page-btn-soft btn-icon-only js-producto-add-proveedor" title="Agregar proveedor" aria-label="Agregar proveedor">
                                                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                            <div class="js-producto-proveedores-rows"></div>
                                            <div class="invalid-feedback d-block js-producto-error-proveedores"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="tab-pane fade" id="producto-tab-precios-pane" role="tabpanel" aria-labelledby="producto-tab-precios" tabindex="0">
                                <div class="row g-3 pt-2">
                                    <div class="col-12">
                                        <div class="product-subcard">
                                            <h3 class="product-subcard-title mb-2">
                                                <i class="bi bi-cash-stack me-1" aria-hidden="true"></i>
                                                Precios por lista (opcional)
                                            </h3>
                                            <div class="product-prices-toolbar">
                                                <div class="product-prices-search">
                                                    <i class="bi bi-search" aria-hidden="true"></i>
                                                    <input
                                                        type="search"
                                                        class="form-control form-control-sm js-producto-precios-search"
                                                        placeholder="Filtrar listas por nombre o moneda..."
                                                        maxlength="120"
                                                    >
                                                </div>
                                                <span class="product-prices-count js-producto-precios-count">0 listas</span>
                                            </div>
                                            <div class="product-prices-panel">
                                                <div class="product-prices-grid js-producto-precios-rows"></div>
                                                <p class="products-inline-empty js-producto-precios-empty d-none mb-0">Sin listas que coincidan con el filtro.</p>
                                            </div>
                                            <div class="invalid-feedback d-block js-producto-error-precios"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn page-btn-soft btn-icon-only" data-bs-dismiss="modal" title="Cerrar" aria-label="Cerrar">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                    <button type="submit" class="btn page-btn-primary btn-icon-only js-producto-submit" title="Guardar" aria-label="Guardar">
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="productoScannerModal" tabindex="-1" aria-labelledby="productoScannerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="productoScannerModalLabel">Escanear codigo de barras o QR</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="product-scanner-video-wrap">
                    <video class="js-product-scanner-video" playsinline muted></video>
                </div>
                <div class="row g-2 mt-2">
                    <div class="col-12 col-md-7">
                        <label for="product_scanner_camera" class="form-label mb-1">Camara</label>
                        <select id="product_scanner_camera" class="form-select js-product-scanner-camera"></select>
                    </div>
                    <div class="col-6 col-md-2 d-grid">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-product-scanner-start" title="Iniciar escaneo" aria-label="Iniciar escaneo">
                            <i class="bi bi-play-fill" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="col-6 col-md-2 d-grid">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-product-scanner-stop" title="Detener escaneo" aria-label="Detener escaneo">
                            <i class="bi bi-stop-fill" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="mt-3">
                    <label for="product_scanner_file" class="form-label">Escanear desde imagen</label>
                    <input type="file" id="product_scanner_file" class="form-control js-product-scanner-file" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp" capture="environment">
                </div>
                <p class="product-scanner-status js-product-scanner-status mb-0 mt-3">
                    Apunta la camara al codigo de barras o QR del producto.
                </p>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="productoVistaModal" tabindex="-1" aria-labelledby="productoVistaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-fullscreen-md-down">
        <div class="modal-content product-view-modal">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-product-view-title" id="productoVistaModalLabel">Detalle del producto</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 g-lg-4 align-items-start">
                    <div class="col-12 col-lg-5">
                        <div class="product-view-image-wrap">
                            <img src="{{ asset('assets/images/products/default.svg') }}" alt="Imagen del producto" class="js-product-view-image">
                        </div>
                    </div>
                    <div class="col-12 col-lg-7">
                        <div class="product-view-meta">
                            <span class="master-code-chip js-product-view-sku">SKU</span>
                            <span class="products-mobile-chip js-product-view-categoria">Sin categoria</span>
                            <span class="products-mobile-chip js-product-view-tipo">Simple</span>
                        </div>
                        <p class="product-view-price mb-1">
                            <strong class="js-product-view-price-main">VES 0,00</strong>
                        </p>
                        <p class="product-view-price-aux mb-3">
                            Equivalente Bs: <strong class="js-product-view-price-ves">VES 0,00</strong>
                        </p>
                        <h3 class="product-view-description-title">Descripcion</h3>
                        <div class="product-view-description js-product-view-description">
                            Sin descripcion registrada.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
