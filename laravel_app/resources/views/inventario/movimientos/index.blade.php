@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content')
<section class="page-hero">
    <div>
        <p class="page-kicker mb-2">Inventario</p>
        <h1 class="page-title mb-2">Movimientos de inventario</h1>
        <p class="page-description mb-0">
            Registra entradas, ajustes y transferencias con impacto inmediato en stock por almacen.
        </p>
    </div>
</section>

<section
    id="movimientos-app"
    class="products-layout movimientos-layout"
    data-is-embed="{{ request()->boolean('embed') ? '1' : '0' }}"
    data-list-url="{{ route('inventario.movimientos.list') }}"
    data-options-url="{{ route('inventario.movimientos.options') }}"
    data-store-url="{{ route('inventario.movimientos.store') }}"
    data-update-url-template="{{ route('inventario.movimientos.update', ['movimiento' => '__id__']) }}"
    data-delete-url-template="{{ route('inventario.movimientos.destroy', ['movimiento' => '__id__']) }}"
>
    <article class="products-card movimientos-card">
        <div class="products-toolbar">
            <div class="products-toolbar-main movimientos-toolbar-main">
                <div class="movimientos-toolbar-copy">
                    <span class="page-kicker mb-1">Inventario</span>
                    <strong>Movimientos</strong>
                </div>
                <div class="ventas-toolbar-action-cluster products-toolbar-actions" role="group" aria-label="Acciones de movimientos">
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only js-mov-refresh"
                        title="Actualizar movimientos"
                        aria-label="Actualizar movimientos"
                    >
                        <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only js-mov-fullscreen"
                        title="Pantalla completa"
                        aria-label="Pantalla completa"
                        aria-pressed="false"
                    >
                        <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="btn page-btn-primary btn-icon-only js-mov-create"
                        title="Nuevo movimiento"
                        aria-label="Nuevo movimiento"
                    >
                        <i class="bi bi-plus-circle" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>

        <details class="ventas-control-disclosure movimientos-control-disclosure" open>
            <summary class="ventas-control-disclosure-summary">
                <span><i class="bi bi-search" aria-hidden="true"></i> Busqueda</span>
                <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
            </summary>
            <div class="ventas-control-disclosure-body">
                <div class="products-search-shell">
                    <div class="products-search-input-wrap">
                        <input
                            type="search"
                            class="form-control products-search js-mov-search"
                            placeholder="Buscar por tipo, almacen, producto, referencia o motivo..."
                            maxlength="150"
                        >
                        <button
                            type="button"
                            class="btn page-btn-soft btn-icon-only products-search-scan-btn js-mov-search-scanner"
                            title="Escanear para buscar movimiento"
                            aria-label="Escanear para buscar movimiento"
                            aria-hidden="true"
                            disabled
                        >
                            <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </div>
        </details>

        <details class="ventas-control-disclosure movimientos-control-disclosure movimientos-summary-disclosure" open>
            <summary class="ventas-control-disclosure-summary">
                <span><i class="bi bi-clipboard-data" aria-hidden="true"></i> Resumen</span>
                <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
            </summary>
            <div class="ventas-control-disclosure-body">
                <div class="products-inline-kpis movimientos-summary" aria-label="Resumen de movimientos de inventario">
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Movimientos</span>
                        <strong class="products-inline-kpi-value js-mov-kpi-total">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Entradas</span>
                        <strong class="products-inline-kpi-value js-mov-kpi-entradas">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Salidas</span>
                        <strong class="products-inline-kpi-value js-mov-kpi-salidas">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Ajustes / transfer.</span>
                        <strong class="products-inline-kpi-value js-mov-kpi-operativos">0</strong>
                    </article>
                </div>
            </div>
        </details>

        <div class="products-mobile-cards js-mov-mobile-cards"></div>

        <div class="products-table-wrap">
            <div class="table-responsive">
                <table class="table products-table movimientos-table mb-0">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Tipo</th>
                            <th>Almacen</th>
                            <th>Producto</th>
                            <th>Cantidad</th>
                            <th>Costo unit.</th>
                            <th>Total</th>
                            <th>Usuario</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="js-mov-tbody">
                        <tr>
                            <td colspan="9" class="py-4 text-muted">Cargando movimientos...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="products-pagination master-pagination js-mov-pagination mt-3"></div>
    </article>
</section>

<div class="modal fade" id="movimientoModal" tabindex="-1" aria-labelledby="movimientoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-mov-modal-title" id="movimientoModalLabel">Nuevo movimiento</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form class="js-mov-form" novalidate>
                <div class="modal-body mov-register-scroll">
                    <input type="hidden" class="js-mov-id" name="id">

                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label for="mov_fecha" class="form-label d-flex align-items-center gap-1">
                                <span>Fecha y hora</span>
                                <i class="bi bi-question-circle-fill field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Momento en el que se registra el movimiento." aria-hidden="true"></i>
                            </label>
                            <input type="datetime-local" class="form-control js-mov-fecha" id="mov_fecha" name="fecha_movimiento">
                            <div class="invalid-feedback js-mov-error-fecha_movimiento"></div>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="mov_tipo" class="form-label d-flex align-items-center gap-1">
                                <span>Tipo de movimiento</span>
                                <i class="bi bi-question-circle-fill field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Entrada suma stock, transferencia descuenta del almacen origen y ajuste permite sumar o restar." aria-hidden="true"></i>
                            </label>
                            <select class="form-select js-mov-tipo" id="mov_tipo" name="tipo" required>
                                <option value="entrada">Entrada</option>
                                <option value="ajuste">Ajuste</option>
                                <option value="transferencia">Transferencia</option>
                            </select>
                            <small class="form-text text-muted js-mov-tipo-help">Entrada: la cantidad se suma al stock.</small>
                            <div class="invalid-feedback js-mov-error-tipo"></div>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="mov_almacen" class="form-label d-flex align-items-center gap-1">
                                <span>Almacen</span>
                                <i class="bi bi-question-circle-fill field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Ubicacion fisica afectada por el movimiento." aria-hidden="true"></i>
                            </label>
                            <select class="form-select js-mov-almacen" id="mov_almacen" name="almacen_id" required>
                                <option value="">Selecciona un almacen</option>
                            </select>
                            <div class="invalid-feedback js-mov-error-almacen_id"></div>
                        </div>

                        <div class="col-12 col-lg-6">
                            <label for="mov_producto_id" class="form-label d-flex align-items-center gap-1">
                                <span>Producto</span>
                                <i class="bi bi-question-circle-fill field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Busca por nombre, SKU, codigo de barras o QR." aria-hidden="true"></i>
                            </label>
                            <input type="hidden" class="js-mov-producto-id" id="mov_producto_id" name="producto_id">
                            <div class="stock-product-picker">
                                <div class="input-group">
                                    <input
                                        type="search"
                                        class="form-control js-mov-producto-search"
                                        placeholder="Busca por nombre, SKU, codigo de barras o QR..."
                                        maxlength="180"
                                        autocomplete="off"
                                    >
                                    <button type="button" class="btn page-btn-soft btn-icon-only js-mov-open-scanner" title="Escanear codigo" aria-label="Escanear codigo">
                                        <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <div class="stock-product-results js-mov-product-results d-none"></div>
                            </div>
                            <p class="stock-product-selected js-mov-product-selected mb-0 mt-1">Sin producto seleccionado.</p>
                            <div class="invalid-feedback js-mov-error-producto_id"></div>
                        </div>

                        <div class="col-12 col-lg-3">
                            <label for="mov_cantidad" class="form-label d-flex align-items-center justify-content-between gap-2">
                                <span>Cantidad</span>
                                <span class="stock-field-unit js-mov-qty-sign">+</span>
                            </label>
                            <div class="input-group mov-qty-input-group">
                                <input
                                    type="text"
                                    class="form-control js-mov-cantidad"
                                    id="mov_cantidad"
                                    name="cantidad"
                                    placeholder="0.0000"
                                    inputmode="numeric"
                                    autocomplete="off"
                                    spellcheck="false"
                                    data-app-vk-layout="numeric"
                                    required
                                >
                                <button type="button" class="btn page-btn-soft js-mov-qty-toggle d-none" title="Agregar o quitar signo negativo" aria-label="Agregar o quitar signo negativo">+/-</button>
                            </div>
                            <small class="form-text text-muted js-mov-cantidad-help">Selecciona un producto para validar la unidad de medida.</small>
                            <div class="invalid-feedback js-mov-error-cantidad"></div>
                        </div>

                        <div class="col-12 col-lg-3">
                            <label for="mov_costo" class="form-label d-flex align-items-center justify-content-between gap-2">
                                <span>Costo unitario</span>
                                <span class="stock-field-unit js-mov-costo-unit">VES</span>
                            </label>
                            <input type="number" step="0.0001" min="0" class="form-control js-mov-costo" id="mov_costo" name="costo_unitario" placeholder="0.0000">
                            <div class="invalid-feedback js-mov-error-costo_unitario"></div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="mov_motivo" class="form-label">Motivo</label>
                            <input type="text" class="form-control js-mov-motivo" id="mov_motivo" name="motivo" maxlength="120" placeholder="Ej: reposicion, merma, devolucion...">
                            <div class="invalid-feedback js-mov-error-motivo"></div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="mov_referencia" class="form-label">Referencia</label>
                            <input type="text" class="form-control js-mov-referencia" id="mov_referencia" name="referencia_documento" maxlength="80" placeholder="Factura, orden, guia o codigo interno">
                            <div class="invalid-feedback js-mov-error-referencia_documento"></div>
                        </div>

                        <div class="col-12 col-md-4 ms-md-auto">
                            <label for="mov_total" class="form-label d-flex align-items-center justify-content-between gap-2">
                                <span>Total movimiento</span>
                                <span class="stock-field-unit js-mov-total-unit">VES</span>
                            </label>
                            <input type="text" class="form-control js-mov-total" id="mov_total" value="0.0000" readonly>
                        </div>

                        <div class="col-12">
                            <p class="stock-modal-note mb-0">
                                El total se calcula automaticamente: <strong>|Cantidad| x Costo unitario</strong>. El stock se actualiza al guardar.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn page-btn-soft btn-icon-only" data-bs-dismiss="modal" title="Cerrar" aria-label="Cerrar">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                    <button type="submit" class="btn page-btn-primary btn-icon-only js-mov-submit" title="Guardar" aria-label="Guardar">
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="movimientoDetalleModal" tabindex="-1" aria-labelledby="movimientoDetalleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable modal-fullscreen-lg-down">
        <div class="modal-content movimientos-detail-modal">
            <div class="modal-header">
                <div>
                    <p class="page-kicker mb-1">Inventario</p>
                    <h2 class="modal-title fs-5 js-mov-detail-title" id="movimientoDetalleModalLabel">Detalle del movimiento</h2>
                    <p class="text-muted small mb-0 js-mov-detail-subtitle">Consulta toda la informacion registrada para este movimiento.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="js-mov-detail-body"></div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="movScannerModal" tabindex="-1" aria-labelledby="movScannerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="movScannerModalLabel">Escanear codigo de barras o QR</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="product-scanner-video-wrap">
                    <video class="js-mov-scanner-video" playsinline muted></video>
                </div>
                <div class="row g-2 mt-2">
                    <div class="col-12 col-md-7">
                        <label for="mov_scanner_camera" class="form-label mb-1">Camara</label>
                        <select id="mov_scanner_camera" class="form-select js-mov-scanner-camera"></select>
                    </div>
                    <div class="col-6 col-md-2 d-grid">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-mov-scanner-start" title="Iniciar escaneo" aria-label="Iniciar escaneo">
                            <i class="bi bi-play-fill" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="col-6 col-md-2 d-grid">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-mov-scanner-stop" title="Detener escaneo" aria-label="Detener escaneo">
                            <i class="bi bi-stop-fill" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="mt-3">
                    <label for="mov_scanner_file" class="form-label">Escanear desde imagen</label>
                    <input type="file" id="mov_scanner_file" class="form-control js-mov-scanner-file" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp" capture="environment">
                </div>
                <p class="product-scanner-status js-mov-scanner-status mb-0 mt-3">
                    Apunta la camara al codigo de barras o QR del producto.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
