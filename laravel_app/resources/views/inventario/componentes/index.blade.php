@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content')
<section class="page-hero">
    <div>
        <p class="page-kicker mb-2">Inventario</p>
        <h1 class="page-title mb-2">Componentes de productos</h1>
        <p class="page-description mb-0">
            Gestiona la estructura de materiales de productos compuestos y controla cantidades con merma.
        </p>
    </div>
</section>

<section
    id="componentes-app"
    class="products-layout components-layout"
    data-is-embed="{{ request()->boolean('embed') ? '1' : '0' }}"
    data-list-url="{{ route('inventario.componentes.list') }}"
    data-options-url="{{ route('inventario.componentes.options') }}"
    data-store-url="{{ route('inventario.componentes.store') }}"
    data-update-url-template="{{ route('inventario.componentes.update', ['componente' => '__id__']) }}"
    data-delete-url-template="{{ route('inventario.componentes.destroy', ['componente' => '__id__']) }}"
>
    <article class="products-card components-card">
        <div class="products-toolbar">
            <div class="products-toolbar-main components-toolbar-main">
                <div class="components-toolbar-copy">
                    <span class="page-kicker mb-1">Inventario</span>
                    <strong>Componentes</strong>
                </div>
                <div class="ventas-toolbar-action-cluster products-toolbar-actions" role="group" aria-label="Acciones de componentes">
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only js-componentes-refresh"
                        title="Actualizar componentes"
                        aria-label="Actualizar componentes"
                    >
                        <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only js-componentes-fullscreen"
                        title="Pantalla completa"
                        aria-label="Pantalla completa"
                        aria-pressed="false"
                    >
                        <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="btn page-btn-primary btn-icon-only js-componentes-create"
                        title="Nuevo componente"
                        aria-label="Nuevo componente"
                    >
                        <i class="bi bi-plus-circle" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>

        <details class="ventas-control-disclosure components-control-disclosure" open>
            <summary class="ventas-control-disclosure-summary">
                <span><i class="bi bi-search" aria-hidden="true"></i> Busqueda</span>
                <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
            </summary>
            <div class="ventas-control-disclosure-body">
                <div class="products-search-shell">
                    <div class="products-search-input-wrap">
                        <input
                            type="search"
                            class="form-control products-search js-componentes-search"
                            placeholder="Buscar por producto compuesto o componente..."
                            maxlength="120"
                        >
                        <button
                            type="button"
                            class="btn page-btn-soft btn-icon-only products-search-scan-btn js-componentes-search-scanner"
                            title="Escanear para buscar componente"
                            aria-label="Escanear para buscar componente"
                            aria-hidden="true"
                            disabled
                        >
                            <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </div>
        </details>

        <details class="ventas-control-disclosure components-control-disclosure components-summary-disclosure" open>
            <summary class="ventas-control-disclosure-summary">
                <span><i class="bi bi-clipboard-data" aria-hidden="true"></i> Resumen</span>
                <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
            </summary>
            <div class="ventas-control-disclosure-body">
                <div class="products-inline-kpis components-summary" aria-label="Resumen de componentes">
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Productos compuestos</span>
                        <strong class="products-inline-kpi-value js-componentes-kpi-compuestos">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Relaciones registradas</span>
                        <strong class="products-inline-kpi-value js-componentes-kpi-relaciones">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Bloqueados por ventas</span>
                        <strong class="products-inline-kpi-value js-componentes-kpi-bloqueados">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Por revisar</span>
                        <strong class="products-inline-kpi-value js-componentes-kpi-revisar">0</strong>
                    </article>
                </div>
            </div>
        </details>

        <div class="products-mobile-cards js-componentes-mobile-cards"></div>

        <div class="products-table-wrap">
            <div class="table-responsive">
                <table class="table products-table components-table mb-0">
                    <thead>
                        <tr>
                            <th>Producto compuesto</th>
                            <th>Componentes</th>
                            <th>Ventas</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="js-componentes-tbody">
                        <tr>
                            <td colspan="5" class="py-4 text-muted">Cargando componentes...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="master-pagination products-pagination js-componentes-pagination mt-3"></div>
    </article>
</section>

<div class="modal fade" id="componenteModal" tabindex="-1" aria-labelledby="componenteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-componente-modal-title" id="componenteModalLabel">Nuevo componente</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form class="js-componente-form" novalidate>
                <div class="modal-body">
                    <input type="hidden" class="js-componente-id" name="id">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="componente_producto_padre" class="form-label d-flex align-items-center gap-1">
                                <span>Producto compuesto</span>
                                <i class="bi bi-question-circle-fill field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Producto principal que descuenta materiales al venderse." aria-hidden="true"></i>
                            </label>
                            <input type="hidden" class="js-componente-padre-id" id="componente_producto_padre" name="producto_padre_id">
                            <div class="stock-product-picker">
                                <div class="input-group">
                                    <input
                                        type="search"
                                        class="form-control js-componente-padre-search"
                                        placeholder="Busca por nombre, SKU, codigo de barras o QR..."
                                        maxlength="180"
                                        autocomplete="off"
                                        inputmode="search"
                                        aria-autocomplete="list"
                                    >
                                    <button type="button" class="btn page-btn-soft btn-icon-only js-componente-open-scanner" data-target="padre" title="Escanear codigo" aria-label="Escanear codigo">
                                        <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <div class="stock-product-results js-componente-padre-results d-none"></div>
                            </div>
                            <p class="stock-product-selected js-componente-padre-selected mb-0 mt-1">Sin producto compuesto seleccionado.</p>
                            <div class="invalid-feedback js-componente-error-producto_padre_id"></div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="componente_producto_item" class="form-label d-flex align-items-center gap-1">
                                <span>Producto componente</span>
                                <i class="bi bi-question-circle-fill field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Material o producto simple que se consumira en la composicion." aria-hidden="true"></i>
                            </label>
                            <input type="hidden" class="js-componente-item-id" id="componente_producto_item" name="producto_componente_id">
                            <div class="stock-product-picker">
                                <div class="input-group">
                                    <input
                                        type="search"
                                        class="form-control js-componente-item-search"
                                        placeholder="Busca por nombre, SKU, codigo de barras o QR..."
                                        maxlength="180"
                                        autocomplete="off"
                                        inputmode="search"
                                        aria-autocomplete="list"
                                    >
                                    <button type="button" class="btn page-btn-soft btn-icon-only js-componente-open-scanner" data-target="componente" title="Escanear codigo" aria-label="Escanear codigo">
                                        <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <div class="stock-product-results js-componente-item-results d-none"></div>
                            </div>
                            <p class="stock-product-selected js-componente-item-selected mb-0 mt-1">Sin componente seleccionado.</p>
                            <div class="invalid-feedback js-componente-error-producto_componente_id"></div>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="componente_cantidad" class="form-label">Cantidad base</label>
                            <input type="number" step="0.0001" min="0.0001" class="form-control js-componente-cantidad" id="componente_cantidad" name="cantidad" placeholder="1.0000" required>
                            <div class="invalid-feedback js-componente-error-cantidad"></div>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="componente_merma" class="form-label">Merma (%)</label>
                            <input type="number" step="0.01" min="0" max="100" class="form-control js-componente-merma" id="componente_merma" name="merma_pct" placeholder="0.00">
                            <div class="invalid-feedback js-componente-error-merma_pct"></div>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="componente_consumo_real" class="form-label">Consumo real</label>
                            <input type="text" class="form-control js-componente-consumo" id="componente_consumo_real" value="1.0000" readonly>
                        </div>

                        <div class="col-12">
                            <p class="components-modal-note mb-0">
                                El consumo real se calcula automaticamente: <strong>Cantidad base x (1 + merma %)</strong>.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn page-btn-soft btn-icon-only" data-bs-dismiss="modal" title="Cerrar" aria-label="Cerrar">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                    <button type="submit" class="btn page-btn-primary btn-icon-only js-componente-submit" title="Guardar" aria-label="Guardar">
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="componentesDetalleModal" tabindex="-1" aria-labelledby="componentesDetalleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <p class="page-kicker mb-1">Producto compuesto</p>
                    <h2 class="modal-title fs-5 js-componentes-detail-title" id="componentesDetalleModalLabel">Componentes del producto</h2>
                    <p class="text-muted small mb-0 js-componentes-detail-subtitle">Consulta y edita la composicion registrada.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="components-detail-list js-componentes-detail-body"></div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="componenteScannerModal" tabindex="-1" aria-labelledby="componenteScannerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="componenteScannerModalLabel">Escanear codigo de barras o QR</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="product-scanner-video-wrap">
                    <video class="js-componente-scanner-video" playsinline muted></video>
                </div>
                <div class="row g-2 mt-2">
                    <div class="col-12 col-md-7">
                        <label for="componente_scanner_camera" class="form-label mb-1">Camara</label>
                        <select id="componente_scanner_camera" class="form-select js-componente-scanner-camera"></select>
                    </div>
                    <div class="col-6 col-md-2 d-grid">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-componente-scanner-start" title="Iniciar escaneo" aria-label="Iniciar escaneo">
                            <i class="bi bi-play-fill" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="col-6 col-md-2 d-grid">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-componente-scanner-stop" title="Detener escaneo" aria-label="Detener escaneo">
                            <i class="bi bi-stop-fill" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="mt-3">
                    <label for="componente_scanner_file" class="form-label">Escanear desde imagen</label>
                    <input type="file" id="componente_scanner_file" class="form-control js-componente-scanner-file" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp" capture="environment">
                </div>
                <p class="product-scanner-status js-componente-scanner-status mb-0 mt-3">
                    Apunta la camara al codigo de barras o QR del producto.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
