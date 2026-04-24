@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content_class', 'clientes-embed-content')

@section('content')
<section
    id="clientes-app"
    class="products-layout clientes-layout"
    data-is-embed="{{ request()->boolean('embed') ? '1' : '0' }}"
    data-initial-focus="{{ $initialFocus ?? 'resumen' }}"
    data-options-url="{{ route('clientes.options') }}"
    data-list-url="{{ route('clientes.list') }}"
    data-show-url-template="{{ route('clientes.show', ['cliente' => '__id__']) }}"
    data-sales-url-template="{{ route('clientes.sales', ['cliente' => '__id__']) }}"
    data-credits-url-template="{{ route('clientes.credits', ['cliente' => '__id__']) }}"
    data-payments-url-template="{{ route('clientes.payments', ['cliente' => '__id__']) }}"
    data-sale-detail-url-template="{{ route('clientes.sales.show', ['cliente' => '__customer__', 'venta' => '__sale__']) }}"
    data-credit-detail-url-template="{{ route('clientes.credits.show', ['cliente' => '__customer__', 'credito' => '__credit__']) }}"
    data-sale-print-url-template="{{ route('clientes.sales.dispatch', ['venta' => '__id__']) }}"
    data-store-url="{{ route('clientes.store') }}"
    data-update-url-template="{{ route('clientes.update', ['cliente' => '__id__']) }}"
    data-state-url-template="{{ route('clientes.state', ['cliente' => '__id__']) }}"
>
    <article class="products-card clientes-card">
        <div class="products-toolbar">
            <div class="products-toolbar-main">
                <div class="inventory-toolbar-copy">
                    <span class="page-kicker mb-1">Clientes</span>
                    <strong>Cliente 360</strong>
                </div>
                <div class="ventas-toolbar-action-cluster products-toolbar-actions" role="group" aria-label="Acciones de clientes">
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only js-client-refresh"
                        title="Actualizar clientes"
                        aria-label="Actualizar clientes"
                    >
                        <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only js-client-fullscreen"
                        title="Pantalla completa"
                        aria-label="Pantalla completa"
                        aria-pressed="false"
                    >
                        <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="btn page-btn-primary btn-icon-only js-client-create"
                        title="Nuevo cliente"
                        aria-label="Nuevo cliente"
                    >
                        <i class="bi bi-plus-circle" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>

        <details class="ventas-control-disclosure inventory-control-disclosure">
            <summary class="ventas-control-disclosure-summary">
                <span><i class="bi bi-search" aria-hidden="true"></i> Busqueda</span>
                <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
            </summary>
            <div class="ventas-control-disclosure-body">
                <div class="products-search-shell">
                    <div class="products-search-row clientes-search-row">
                        <div class="products-search-input-wrap">
                            <input
                                type="search"
                                class="form-control products-search js-client-search"
                                placeholder="Buscar por RIF, nombre, telefono o correo..."
                                maxlength="120"
                            >
                            <button
                                type="button"
                                class="btn page-btn-soft btn-icon-only products-search-scan-btn js-client-search-scanner"
                                title="Escanear para buscar cliente"
                                aria-label="Escanear para buscar cliente"
                                aria-hidden="true"
                                disabled
                            >
                                <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                            </button>
                        </div>

                        <div class="clientes-search-filters">
                            <select class="form-select products-search-type js-client-status-filter" aria-label="Estado del cliente">
                                <option value="todos">Todos</option>
                                <option value="activos">Activos</option>
                                <option value="inactivos">Inactivos</option>
                            </select>
                            <select class="form-select products-search-type js-client-debt-filter" aria-label="Estado de deuda">
                                <option value="todos">Toda la cartera</option>
                                <option value="con_saldo">Con saldo</option>
                                <option value="sin_saldo">Sin saldo</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </details>

        <details class="ventas-control-disclosure inventory-control-disclosure">
            <summary class="ventas-control-disclosure-summary">
                <span><i class="bi bi-clipboard-data" aria-hidden="true"></i> Resumen</span>
                <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
            </summary>
            <div class="ventas-control-disclosure-body">
                <div class="products-inline-kpis clientes-inline-kpis" aria-label="Resumen de clientes">
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Clientes visibles</span>
                        <strong class="products-inline-kpi-value js-client-kpi-total">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Activos</span>
                        <strong class="products-inline-kpi-value js-client-kpi-active">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Con credito</span>
                        <strong class="products-inline-kpi-value js-client-kpi-credit">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Saldo pendiente</span>
                        <strong class="products-inline-kpi-value js-client-kpi-balance">USD 0,00</strong>
                    </article>
                </div>
            </div>
        </details>

        <div class="clientes-workspace">
            <section class="clientes-list-panel" aria-label="Listado de clientes">
                <div class="products-mobile-cards clientes-mobile-cards js-client-mobile-cards"></div>

                <div class="products-table-wrap clientes-table-wrap">
                    <div class="table-responsive">
                        <table class="table products-table clientes-table mb-0">
                            <thead>
                                <tr>
                                    <th>Cliente</th>
                                    <th>Contacto</th>
                                    <th>Compras</th>
                                    <th>Credito</th>
                                    <th>Ultimo pago</th>
                                    <th class="text-end">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="js-client-tbody">
                                <tr>
                                    <td colspan="6" class="py-4 text-muted">Cargando clientes...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="master-pagination products-pagination js-client-pagination mt-3"></div>
            </section>

            <aside class="clientes-detail-panel" aria-label="Panel de detalle del cliente">
                <div class="clientes-detail-empty js-client-detail-empty">
                    <div class="clientes-detail-empty-icon" aria-hidden="true">
                        <i class="bi bi-person-vcard"></i>
                    </div>
                    <strong>Selecciona un cliente</strong>
                    <p class="mb-0">Aqui veras su historial comercial, creditos, pagos y accesos rapidos.</p>
                </div>

                <div class="clientes-detail-shell js-client-detail-shell d-none">
                    <div class="clientes-detail-header js-client-detail-header"></div>
                    <div class="clientes-detail-body js-client-detail-body"></div>
                </div>
            </aside>
        </div>
    </article>
</section>

<div class="modal fade" id="clienteDetailModal" tabindex="-1" aria-labelledby="clienteDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable modal-fullscreen-lg-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-client-mobile-detail-title" id="clienteDetailModalLabel">Cliente 360</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body clientes-detail-modal-body">
                <div class="clientes-detail-header js-client-mobile-detail-header"></div>
                <div class="clientes-detail-body js-client-mobile-detail-body"></div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="clienteFormModal" tabindex="-1" aria-labelledby="clienteFormModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable modal-fullscreen-lg-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-client-form-title" id="clienteFormModalLabel">Nuevo cliente</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form class="js-client-form" novalidate>
                <div class="modal-body">
                    <input type="hidden" class="js-client-form-id" name="id">

                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label for="cliente_rif" class="form-label">RIF / Documento</label>
                            <input type="text" class="form-control js-client-form-rif" id="cliente_rif" name="rif" maxlength="20" placeholder="J-12345678-9" autocomplete="off" required>
                            <div class="invalid-feedback js-client-error-rif"></div>
                        </div>

                        <div class="col-12 col-md-8">
                            <label for="cliente_razon_social" class="form-label">Nombre / Razon social</label>
                            <input type="text" class="form-control js-client-form-name" id="cliente_razon_social" name="razon_social" maxlength="150" placeholder="Nombre del cliente" autocomplete="off" required>
                            <div class="invalid-feedback js-client-error-razon_social"></div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="cliente_telefono" class="form-label">Telefono / WhatsApp</label>
                            <input type="text" class="form-control js-client-form-phone" id="cliente_telefono" name="telefono" maxlength="50" placeholder="+58 412 0000000" autocomplete="off">
                            <div class="invalid-feedback js-client-error-telefono"></div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="cliente_email" class="form-label">Correo electronico</label>
                            <input type="email" class="form-control js-client-form-email" id="cliente_email" name="email" maxlength="150" placeholder="cliente@correo.com" autocomplete="off">
                            <div class="invalid-feedback js-client-error-email"></div>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="cliente_tipo" class="form-label">Tipo</label>
                            <select class="form-select js-client-form-type" id="cliente_tipo" name="tipo">
                                <option value="final">Cliente final</option>
                                <option value="empresa">Empresa</option>
                                <option value="gobierno">Gobierno</option>
                            </select>
                            <div class="invalid-feedback js-client-error-tipo"></div>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="cliente_limite_credito" class="form-label">Limite de credito</label>
                            <input type="number" class="form-control js-client-form-limit" id="cliente_limite_credito" name="limite_credito" min="0" step="0.01" inputmode="decimal" placeholder="0.00">
                            <div class="invalid-feedback js-client-error-limite_credito"></div>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="cliente_sucursal" class="form-label">Sucursal</label>
                            <select class="form-select js-client-form-branch" id="cliente_sucursal" name="sucursal_id">
                                <option value="">Todas</option>
                            </select>
                            <div class="invalid-feedback js-client-error-sucursal_id"></div>
                        </div>

                        <div class="col-12">
                            <label for="cliente_direccion_fiscal" class="form-label">Direccion fiscal</label>
                            <textarea class="form-control js-client-form-address" id="cliente_direccion_fiscal" name="direccion_fiscal" rows="3" maxlength="255" placeholder="Direccion del cliente"></textarea>
                            <div class="invalid-feedback js-client-error-direccion_fiscal"></div>
                        </div>

                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input js-client-form-active" type="checkbox" role="switch" id="cliente_activo" name="activo" checked>
                                <label class="form-check-label" for="cliente_activo">Cliente activo</label>
                            </div>
                            <p class="form-text-help mb-0">
                                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                Los clientes inactivos conservan historial pero salen fuera de las operaciones normales.
                            </p>
                            <div class="invalid-feedback d-block js-client-error-activo"></div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn page-btn-soft btn-icon-only" data-bs-dismiss="modal" title="Cerrar" aria-label="Cerrar">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                    <button type="submit" class="btn page-btn-primary btn-icon-only js-client-form-submit" title="Guardar" aria-label="Guardar">
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="clienteVentaDetailModal" tabindex="-1" aria-labelledby="clienteVentaDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable modal-fullscreen-lg-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-client-sale-detail-title" id="clienteVentaDetailModalLabel">Detalle de compra</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body js-client-sale-detail-body">
                <div class="py-4 text-muted">Selecciona una compra para ver su detalle.</div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="clienteSalePrintModal" tabindex="-1" aria-labelledby="clienteSalePrintModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-client-print-title" id="clienteSalePrintModalLabel">Imprimir compra</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body clientes-print-modal-body">
                <div class="clientes-print-modal-copy">
                    <p class="page-kicker mb-1">Formato</p>
                    <h3 class="mb-1 js-client-print-caption">Elige como quieres reimprimir esta compra.</h3>
                    <p class="clientes-print-status mb-0 js-client-print-status" data-state="info">
                        Los tickets 58 mm y 80 mm solo se envian a la impresora termica activa del equipo. La vista previa del navegador se usa unicamente en A4.
                    </p>
                </div>

                <div class="clientes-print-options-grid" role="group" aria-label="Opciones de impresion de compra">
                    <button type="button" class="btn clientes-print-option is-58 js-client-print-option" data-format="ticket_58mm">
                        <span class="clientes-print-option-icon" aria-hidden="true"><i class="bi bi-receipt-cutoff"></i></span>
                        <strong>Ticket 58 mm</strong>
                        <small>Usa la impresora termica activa si el equipo esta configurado a 58 mm.</small>
                    </button>
                    <button type="button" class="btn clientes-print-option is-80 js-client-print-option" data-format="ticket_80mm">
                        <span class="clientes-print-option-icon" aria-hidden="true"><i class="bi bi-printer-fill"></i></span>
                        <strong>Ticket 80 mm</strong>
                        <small>Usa la impresora termica activa si el equipo esta configurado a 80 mm.</small>
                    </button>
                    <button type="button" class="btn clientes-print-option is-a4 js-client-print-option" data-format="a4">
                        <span class="clientes-print-option-icon" aria-hidden="true"><i class="bi bi-file-earmark-richtext-fill"></i></span>
                        <strong>Hoja A4</strong>
                        <small>Abre la version completa en navegador para impresion de escritorio.</small>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="clienteCreditoDetailModal" tabindex="-1" aria-labelledby="clienteCreditoDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable modal-fullscreen-lg-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 js-client-credit-detail-title" id="clienteCreditoDetailModalLabel">Detalle de credito</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body js-client-credit-detail-body">
                <div class="py-4 text-muted">Selecciona un credito para ver su detalle.</div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="clienteScannerModal" tabindex="-1" aria-labelledby="clienteScannerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="clienteScannerModalLabel">Escanear codigo para buscar cliente</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="product-scanner-video-wrap">
                    <video class="js-client-scanner-video" playsinline muted></video>
                </div>

                <div class="row g-2 mt-2">
                    <div class="col-12 col-md-7">
                        <label for="cliente_scanner_camera" class="form-label mb-1">Camara</label>
                        <select id="cliente_scanner_camera" class="form-select js-client-scanner-camera"></select>
                    </div>
                    <div class="col-6 col-md-2 d-grid">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-client-scanner-start" title="Iniciar escaneo" aria-label="Iniciar escaneo">
                            <i class="bi bi-play-fill" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="col-6 col-md-2 d-grid">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-client-scanner-stop" title="Detener escaneo" aria-label="Detener escaneo">
                            <i class="bi bi-stop-fill" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <div class="mt-3">
                    <label for="cliente_scanner_file" class="form-label">Escanear desde imagen</label>
                    <input type="file" id="cliente_scanner_file" class="form-control js-client-scanner-file" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp" capture="environment">
                </div>

                <p class="form-text-help mt-3 mb-0 js-client-scanner-status">
                    Apunta la camara al codigo del cliente para completar el buscador.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
