@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content')
<section class="page-hero">
    <div>
        <p class="page-kicker mb-2">Inventario</p>
        <h1 class="page-title mb-2">Stock por almacen</h1>
        <p class="page-description mb-0">
            Controla existencias por almacen, costo promedio y nivel de reposicion por producto.
        </p>
    </div>
</section>

<section
    id="stock-app"
    class="products-layout stock-layout"
    data-is-embed="{{ request()->boolean('embed') ? '1' : '0' }}"
    data-list-url="{{ route('inventario.stock.list') }}"
    data-options-url="{{ route('inventario.stock.options') }}"
    data-store-url="{{ route('inventario.stock.store') }}"
    data-update-url-template="{{ route('inventario.stock.update', ['almacen' => '__almacen__', 'producto' => '__producto__']) }}"
    data-delete-url-template="{{ route('inventario.stock.destroy', ['almacen' => '__almacen__', 'producto' => '__producto__']) }}"
>
    <article class="products-card stock-card">
        <div class="products-toolbar">
            <div class="products-toolbar-main stock-toolbar-main">
                <div class="stock-toolbar-copy">
                    <span class="page-kicker mb-1">Inventario</span>
                    <strong>Stock por almacen</strong>
                </div>
                <div class="ventas-toolbar-action-cluster products-toolbar-actions" role="group" aria-label="Acciones de stock por almacen">
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only js-stock-refresh"
                        title="Actualizar stock"
                        aria-label="Actualizar stock"
                    >
                        <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only js-stock-fullscreen"
                        title="Pantalla completa"
                        aria-label="Pantalla completa"
                        aria-pressed="false"
                    >
                        <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="btn page-btn-primary btn-icon-only js-stock-create"
                        title="Nuevo stock"
                        aria-label="Nuevo stock"
                    >
                        <i class="bi bi-plus-circle" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>

        <details class="ventas-control-disclosure stock-control-disclosure" open>
            <summary class="ventas-control-disclosure-summary">
                <span><i class="bi bi-search" aria-hidden="true"></i> Busqueda</span>
                <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
            </summary>
            <div class="ventas-control-disclosure-body">
                <div class="products-search-shell">
                    <div class="products-search-input-wrap">
                        <input
                            type="search"
                            class="form-control products-search js-stock-search"
                            placeholder="Buscar por almacen, sucursal, SKU o producto..."
                            maxlength="120"
                        >
                        <button
                            type="button"
                            class="btn page-btn-soft btn-icon-only products-search-scan-btn js-stock-search-scanner"
                            title="Escanear para buscar stock"
                            aria-label="Escanear para buscar stock"
                            aria-hidden="true"
                            disabled
                        >
                            <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </div>
        </details>

        <details class="ventas-control-disclosure stock-control-disclosure stock-summary-disclosure" open>
            <summary class="ventas-control-disclosure-summary">
                <span><i class="bi bi-clipboard-data" aria-hidden="true"></i> Resumen</span>
                <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
            </summary>
            <div class="ventas-control-disclosure-body">
                <div class="products-inline-kpis stock-summary" aria-label="Resumen de stock por almacen">
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Registros</span>
                        <strong class="products-inline-kpi-value js-stock-kpi-total-registros">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Cantidad total</span>
                        <strong class="products-inline-kpi-value js-stock-kpi-total-cantidad">0,0000</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Valor total Bs</span>
                        <strong class="products-inline-kpi-value js-stock-kpi-total-valor">VES 0,00</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Bajo minimo</span>
                        <strong class="products-inline-kpi-value js-stock-kpi-bajo-minimo">0</strong>
                    </article>
                </div>
            </div>
        </details>

        <div class="products-mobile-cards js-stock-mobile-cards"></div>

        <div class="products-table-wrap">
            <div class="table-responsive">
                <table class="table products-table stock-table mb-0">
                    <thead>
                        <tr>
                            <th>Almacen</th>
                            <th>Producto</th>
                            <th>Cantidad</th>
                            <th>Costo prom.</th>
                            <th>Valor inventario</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="js-stock-tbody">
                        <tr>
                            <td colspan="7" class="py-4 text-muted">Cargando stock...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="products-pagination master-pagination js-stock-pagination mt-3"></div>
    </article>
</section>

<div class="modal fade" id="stockModal" tabindex="-1" aria-labelledby="stockModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-stock-modal-title" id="stockModalLabel">Nuevo stock</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form class="js-stock-form" novalidate>
                <div class="modal-body stock-register-scroll">
                    <input type="hidden" class="js-stock-old-almacen" name="old_almacen_id">
                    <input type="hidden" class="js-stock-old-producto" name="old_producto_id">

                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="stock_almacen_id" class="form-label d-flex align-items-center gap-1">
                                <span>Almacen</span>
                                <i class="bi bi-question-circle-fill field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Ubicacion fisica donde se controla este stock." aria-hidden="true"></i>
                            </label>
                            <select class="form-select js-stock-almacen" id="stock_almacen_id" name="almacen_id" required>
                                <option value="">Selecciona un almacen</option>
                            </select>
                            <div class="invalid-feedback js-stock-error-almacen_id"></div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="stock_producto_id" class="form-label d-flex align-items-center gap-1">
                                <span>Producto</span>
                                <i class="bi bi-question-circle-fill field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Producto que tendra control de existencias en este almacen." aria-hidden="true"></i>
                            </label>
                            <input type="hidden" class="js-stock-producto-id" id="stock_producto_id" name="producto_id">
                            <div class="stock-product-picker">
                                <div class="input-group">
                                    <input
                                        type="search"
                                        class="form-control js-stock-producto-search"
                                        placeholder="Busca por nombre, SKU, codigo de barras o QR..."
                                        maxlength="180"
                                        autocomplete="off"
                                    >
                                    <button type="button" class="btn page-btn-soft btn-icon-only js-stock-open-scanner" title="Escanear codigo" aria-label="Escanear codigo">
                                        <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <div class="stock-product-results js-stock-product-results d-none"></div>
                            </div>
                            <p class="stock-product-selected js-stock-product-selected mb-0 mt-1">
                                Sin producto seleccionado.
                            </p>
                            <div class="invalid-feedback js-stock-error-producto_id"></div>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="stock_cantidad" class="form-label">Cantidad actual</label>
                            <input type="number" step="0.0001" min="0" class="form-control js-stock-cantidad" id="stock_cantidad" name="cantidad" placeholder="0.0000" required>
                            <div class="invalid-feedback js-stock-error-cantidad"></div>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="stock_costo_promedio" class="form-label d-flex align-items-center justify-content-between gap-2">
                                <span>Costo promedio</span>
                                <span class="stock-field-unit js-stock-costo-unit">VES</span>
                            </label>
                            <input type="number" step="0.0001" min="0" class="form-control js-stock-costo" id="stock_costo_promedio" name="costo_promedio" placeholder="0.0000">
                            <div class="invalid-feedback js-stock-error-costo_promedio"></div>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="stock_valor_total" class="form-label d-flex align-items-center justify-content-between gap-2">
                                <span>Valor inventario</span>
                                <span class="stock-field-unit js-stock-total-unit">VES</span>
                            </label>
                            <input type="text" class="form-control js-stock-total" id="stock_valor_total" value="0.0000" readonly>
                        </div>

                        <div class="col-12">
                            <p class="stock-modal-note mb-0">
                                Valor inventario = <strong>Cantidad x Costo promedio</strong>. Este dato se recalcula automaticamente.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn page-btn-soft btn-icon-only" data-bs-dismiss="modal" title="Cerrar" aria-label="Cerrar">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                    <button type="submit" class="btn page-btn-primary btn-icon-only js-stock-submit" title="Guardar" aria-label="Guardar">
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="stockScannerModal" tabindex="-1" aria-labelledby="stockScannerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="stockScannerModalLabel">Escanear codigo de barras o QR</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="product-scanner-video-wrap">
                    <video class="js-stock-scanner-video" playsinline muted></video>
                </div>
                <div class="row g-2 mt-2">
                    <div class="col-12 col-md-7">
                        <label for="stock_scanner_camera" class="form-label mb-1">Camara</label>
                        <select id="stock_scanner_camera" class="form-select js-stock-scanner-camera"></select>
                    </div>
                    <div class="col-6 col-md-2 d-grid">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-stock-scanner-start" title="Iniciar escaneo" aria-label="Iniciar escaneo">
                            <i class="bi bi-play-fill" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="col-6 col-md-2 d-grid">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-stock-scanner-stop" title="Detener escaneo" aria-label="Detener escaneo">
                            <i class="bi bi-stop-fill" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="mt-3">
                    <label for="stock_scanner_file" class="form-label">Escanear desde imagen</label>
                    <input type="file" id="stock_scanner_file" class="form-control js-stock-scanner-file" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp" capture="environment">
                </div>
                <p class="product-scanner-status js-stock-scanner-status mb-0 mt-3">
                    Apunta la camara al codigo de barras o QR del producto.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
