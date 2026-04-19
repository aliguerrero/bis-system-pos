@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content')
<section class="page-hero">
    <div>
        <p class="page-kicker mb-2">Inventario</p>
        <h1 class="page-title mb-2">Transferencias entre almacenes</h1>
        <p class="page-description mb-0">
            Gestiona traslados internos con control de estados, trazabilidad y ajuste de stock al completar.
        </p>
    </div>
</section>

<section
    id="transferencias-app"
    class="products-layout movimientos-layout transferencias-layout"
    data-is-embed="{{ request()->boolean('embed') ? '1' : '0' }}"
    data-list-url="{{ route('inventario.transferencias.list') }}"
    data-options-url="{{ route('inventario.transferencias.options') }}"
    data-store-url="{{ route('inventario.transferencias.store') }}"
    data-update-url-template="{{ route('inventario.transferencias.update', ['transferencia' => '__id__']) }}"
    data-delete-url-template="{{ route('inventario.transferencias.destroy', ['transferencia' => '__id__']) }}"
>
    <article class="products-card movimientos-card transferencias-card">
        <div class="products-toolbar">
            <div class="products-toolbar-main movimientos-toolbar-main transferencias-toolbar-main">
                <div class="movimientos-toolbar-copy transferencias-toolbar-copy">
                    <span class="page-kicker mb-1">Inventario</span>
                    <strong>Transferencias</strong>
                </div>
                <div class="ventas-toolbar-action-cluster products-toolbar-actions" role="group" aria-label="Acciones de transferencias">
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only js-transfer-refresh"
                        title="Actualizar transferencias"
                        aria-label="Actualizar transferencias"
                    >
                        <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only js-transfer-fullscreen"
                        title="Pantalla completa"
                        aria-label="Pantalla completa"
                        aria-pressed="false"
                    >
                        <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="btn page-btn-primary btn-icon-only js-transfer-create"
                        title="Nueva transferencia"
                        aria-label="Nueva transferencia"
                    >
                        <i class="bi bi-plus-circle" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>

        <details class="ventas-control-disclosure movimientos-control-disclosure transferencias-control-disclosure" open>
            <summary class="ventas-control-disclosure-summary">
                <span><i class="bi bi-search" aria-hidden="true"></i> Busqueda</span>
                <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
            </summary>
            <div class="ventas-control-disclosure-body">
                <div class="products-search-shell">
                    <div class="products-search-input-wrap">
                        <input
                            type="search"
                            class="form-control products-search js-transfer-search"
                            placeholder="Buscar por estado, almacenes, producto o referencia..."
                            maxlength="150"
                        >
                        <button
                            type="button"
                            class="btn page-btn-soft btn-icon-only products-search-scan-btn js-transfer-search-scanner"
                            title="Escanear para buscar transferencia"
                            aria-label="Escanear para buscar transferencia"
                            aria-hidden="true"
                            disabled
                        >
                            <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </div>
        </details>

        <details class="ventas-control-disclosure movimientos-control-disclosure transferencias-control-disclosure transferencias-summary-disclosure" open>
            <summary class="ventas-control-disclosure-summary">
                <span><i class="bi bi-clipboard-data" aria-hidden="true"></i> Resumen</span>
                <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
            </summary>
            <div class="ventas-control-disclosure-body">
                <div class="products-inline-kpis movimientos-summary transferencias-summary" aria-label="Resumen de transferencias de inventario">
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Transferencias</span>
                        <strong class="products-inline-kpi-value js-transfer-kpi-total">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Pendientes</span>
                        <strong class="products-inline-kpi-value js-transfer-kpi-pendientes">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Completadas</span>
                        <strong class="products-inline-kpi-value js-transfer-kpi-completadas">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Rechazadas</span>
                        <strong class="products-inline-kpi-value js-transfer-kpi-rechazadas">0</strong>
                    </article>
                </div>
            </div>
        </details>

        <div class="products-mobile-cards js-transfer-mobile-cards"></div>

        <div class="products-table-wrap">
            <div class="table-responsive">
                <table class="table products-table movimientos-table transferencias-table mb-0">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Estado</th>
                            <th>Origen</th>
                            <th>Destino</th>
                            <th>Producto</th>
                            <th>Cantidad</th>
                            <th>Usuario</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="js-transfer-tbody">
                        <tr>
                            <td colspan="8" class="py-4 text-muted">Cargando transferencias...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="products-pagination master-pagination js-transfer-pagination mt-3"></div>
    </article>
</section>

<div class="modal fade" id="transferenciaModal" tabindex="-1" aria-labelledby="transferenciaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-transfer-modal-title" id="transferenciaModalLabel">Nueva transferencia</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form class="js-transfer-form" novalidate>
                <div class="modal-body mov-register-scroll">
                    <input type="hidden" class="js-transfer-id" name="id">

                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label for="transfer_fecha" class="form-label d-flex align-items-center gap-1">
                                <span>Fecha y hora</span>
                                <i class="bi bi-question-circle-fill field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Momento en el que se registra la transferencia." aria-hidden="true"></i>
                            </label>
                            <input type="datetime-local" class="form-control js-transfer-fecha" id="transfer_fecha" name="fecha_transferencia">
                            <div class="invalid-feedback js-transfer-error-fecha_transferencia"></div>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="transfer_estado" class="form-label d-flex align-items-center gap-1">
                                <span>Estado</span>
                                <i class="bi bi-question-circle-fill field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Solo completada mueve stock entre almacenes." aria-hidden="true"></i>
                            </label>
                            <select class="form-select js-transfer-estado" id="transfer_estado" name="estado" required>
                                <option value="iniciada">Iniciada</option>
                                <option value="en_transito">En transito</option>
                                <option value="completada">Completada</option>
                                <option value="rechazada">Rechazada</option>
                            </select>
                            <small class="form-text text-muted js-transfer-estado-help">
                                Iniciada: no afecta stock hasta que la marques como completada.
                            </small>
                            <div class="invalid-feedback js-transfer-error-estado"></div>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="transfer_cantidad" class="form-label d-flex align-items-center justify-content-between gap-2">
                                <span>Cantidad</span>
                                <span class="stock-field-unit js-transfer-qty-unit">0.0000</span>
                            </label>
                            <input type="number" step="0.0001" min="0.0001" class="form-control js-transfer-cantidad" id="transfer_cantidad" name="cantidad" placeholder="0.0000" required>
                            <div class="invalid-feedback js-transfer-error-cantidad"></div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="transfer_origen" class="form-label d-flex align-items-center gap-1">
                                <span>Almacen origen</span>
                                <i class="bi bi-question-circle-fill field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Almacen desde donde se descuenta el producto." aria-hidden="true"></i>
                            </label>
                            <select class="form-select js-transfer-origen" id="transfer_origen" name="almacen_origen_id" required>
                                <option value="">Selecciona un almacen origen</option>
                            </select>
                            <div class="invalid-feedback js-transfer-error-almacen_origen_id"></div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="transfer_destino" class="form-label d-flex align-items-center gap-1">
                                <span>Almacen destino</span>
                                <i class="bi bi-question-circle-fill field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Almacen que recibe el producto." aria-hidden="true"></i>
                            </label>
                            <select class="form-select js-transfer-destino" id="transfer_destino" name="almacen_destino_id" required>
                                <option value="">Selecciona un almacen destino</option>
                            </select>
                            <div class="invalid-feedback js-transfer-error-almacen_destino_id"></div>
                        </div>

                        <div class="col-12">
                            <label for="transfer_producto_id" class="form-label d-flex align-items-center gap-1">
                                <span>Producto</span>
                                <i class="bi bi-question-circle-fill field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Busca por nombre, SKU, codigo de barras o QR." aria-hidden="true"></i>
                            </label>
                            <input type="hidden" class="js-transfer-producto-id" id="transfer_producto_id" name="producto_id">
                            <div class="stock-product-picker">
                                <div class="input-group">
                                    <input
                                        type="search"
                                        class="form-control js-transfer-producto-search"
                                        placeholder="Busca por nombre, SKU, codigo de barras o QR..."
                                        maxlength="180"
                                        autocomplete="off"
                                        inputmode="search"
                                        aria-autocomplete="list"
                                    >
                                    <button type="button" class="btn page-btn-soft btn-icon-only js-transfer-open-scanner" title="Escanear codigo" aria-label="Escanear codigo">
                                        <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <div class="stock-product-results js-transfer-product-results d-none"></div>
                            </div>
                            <p class="stock-product-selected js-transfer-product-selected mb-0 mt-1">Sin producto seleccionado.</p>
                            <div class="invalid-feedback js-transfer-error-producto_id"></div>
                        </div>

                        <div class="col-12">
                            <label for="transfer_referencia" class="form-label">Referencia</label>
                            <input type="text" class="form-control js-transfer-referencia" id="transfer_referencia" name="referencia" maxlength="255" placeholder="Guia, nota interna, orden o codigo relacionado">
                            <div class="invalid-feedback js-transfer-error-referencia"></div>
                        </div>

                        <div class="col-12">
                            <p class="stock-modal-note mb-0">
                                Solo las transferencias en estado <strong>completada</strong> ajustan inventario: descuentan origen y suman destino.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn page-btn-soft btn-icon-only" data-bs-dismiss="modal" title="Cerrar" aria-label="Cerrar">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                    <button type="submit" class="btn page-btn-primary btn-icon-only js-transfer-submit" title="Guardar" aria-label="Guardar">
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="transferScannerModal" tabindex="-1" aria-labelledby="transferScannerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="transferScannerModalLabel">Escanear codigo de barras o QR</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="product-scanner-video-wrap">
                    <video class="js-transfer-scanner-video" playsinline muted></video>
                </div>
                <div class="row g-2 mt-2">
                    <div class="col-12 col-md-7">
                        <label for="transfer_scanner_camera" class="form-label mb-1">Camara</label>
                        <select id="transfer_scanner_camera" class="form-select js-transfer-scanner-camera"></select>
                    </div>
                    <div class="col-6 col-md-2 d-grid">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-transfer-scanner-start" title="Iniciar escaneo" aria-label="Iniciar escaneo">
                            <i class="bi bi-play-fill" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="col-6 col-md-2 d-grid">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-transfer-scanner-stop" title="Detener escaneo" aria-label="Detener escaneo">
                            <i class="bi bi-stop-fill" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="mt-3">
                    <label for="transfer_scanner_file" class="form-label">Escanear desde imagen</label>
                    <input type="file" id="transfer_scanner_file" class="form-control js-transfer-scanner-file" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp" capture="environment">
                </div>
                <p class="product-scanner-status js-transfer-scanner-status mb-0 mt-3">
                    Apunta la camara al codigo de barras o QR del producto.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
