<section
    id="inventario-etiquetas-app"
    class="products-layout inventario-etiquetas-layout inventario-etiquetas-designer-layout"
    data-current-tab="designer"
    data-is-embed="{{ request()->boolean('embed') ? '1' : '0' }}"
    data-config-url="{{ $labelsConfigUrl }}"
    data-save-url="{{ $labelsConfigSaveUrl }}"
    data-preview-url="{{ $labelsPreviewUrl }}"
    data-products-url="{{ $labelsProductsUrl }}"
    data-print-url="{{ $labelsPrintUrl }}"
    data-pdf-url="{{ $labelsPdfUrl }}"
>
    <article class="products-card inventario-etiquetas-card inventario-etiquetas-designer-card">
        <div class="products-toolbar inventario-etiquetas-toolbar">
            <div class="products-toolbar-main inventario-etiquetas-toolbar-main">
                <div class="inventario-etiquetas-toolbar-copy">
                    <span class="page-kicker mb-1">Inventario</span>
                    <strong>Disenador de etiquetas</strong>
                    <p class="inventario-etiquetas-subtitle mb-0">Configura formato, layout y contenido para A4 o termica (58/80 mm).</p>
                </div>
                <div
                    class="ventas-toolbar-action-cluster products-toolbar-actions inventario-etiquetas-actions"
                    role="group"
                    aria-label="Acciones del disenador de etiquetas"
                >
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only js-label-config-refresh"
                        title="Recargar configuracion"
                        aria-label="Recargar configuracion"
                    >
                        <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only js-label-fullscreen"
                        title="Pantalla completa"
                        aria-label="Pantalla completa"
                        aria-pressed="false"
                    >
                        <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="btn page-btn-soft btn-icon-only js-label-test-print"
                        title="Impresion de prueba"
                        aria-label="Impresion de prueba"
                    >
                        <i class="bi bi-printer" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="btn page-btn-primary btn-icon-only js-label-config-save"
                        title="Guardar plantilla"
                        aria-label="Guardar plantilla"
                    >
                        <i class="bi bi-save" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>

        <div class="inventario-etiquetas-designer-shell">
            <div class="inventario-etiquetas-config-column inventario-etiquetas-scroll-panel">
                <details class="ventas-control-disclosure inventario-etiquetas-disclosure" open>
                    <summary class="ventas-control-disclosure-summary">
                        <span><i class="bi bi-clipboard-data" aria-hidden="true"></i> Resumen</span>
                        <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
                    </summary>
                    <div class="ventas-control-disclosure-body">
                        <div class="products-inline-kpis inventario-etiquetas-summary" aria-label="Resumen de la plantilla de etiquetas">
                            <article class="products-inline-kpi">
                                <span class="products-inline-kpi-label">Formato</span>
                                <strong class="products-inline-kpi-value js-label-summary-format">A4</strong>
                            </article>
                            <article class="products-inline-kpi">
                                <span class="products-inline-kpi-label">Etiqueta</span>
                                <strong class="products-inline-kpi-value js-label-summary-size">50 x 30 mm</strong>
                            </article>
                            <article class="products-inline-kpi">
                                <span class="products-inline-kpi-label">Campos activos</span>
                                <strong class="products-inline-kpi-value js-label-summary-fields">0</strong>
                            </article>
                            <article class="products-inline-kpi">
                                <span class="products-inline-kpi-label">Codigo</span>
                                <strong class="products-inline-kpi-value js-label-summary-code">QR</strong>
                            </article>
                        </div>
                    </div>
                </details>

                <form class="js-label-config-form inventario-etiquetas-form" novalidate>
                    <details class="ventas-control-disclosure inventario-etiquetas-disclosure" open>
                        <summary class="ventas-control-disclosure-summary">
                            <span><i class="bi bi-sliders2" aria-hidden="true"></i> Formato y layout</span>
                            <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
                        </summary>
                        <div class="ventas-control-disclosure-body">
                            <div class="inventario-etiquetas-block inventario-etiquetas-config-block">
                                <div class="row g-2">
                                    <div class="col-12 col-md-6">
                                        <label class="form-label">Formato</label>
                                        <select class="form-select js-label-input" name="formato">
                                            <option value="a4">A4 (hoja)</option>
                                            <option value="thermal_58">Termica 58 mm</option>
                                            <option value="thermal_80">Termica 80 mm</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-6 inventario-etiquetas-thermal-only">
                                        <label class="form-label">Orientacion termica</label>
                                        <select class="form-select js-label-input" name="thermal_orientation">
                                            <option value="horizontal">Horizontal</option>
                                            <option value="vertical">Vertical</option>
                                        </select>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label">Ancho etiqueta (mm)</label>
                                        <input type="number" class="form-control js-label-input" name="label_width_mm" min="20" max="220" step="0.1">
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label">Alto etiqueta (mm)</label>
                                        <input type="number" class="form-control js-label-input" name="label_height_mm" min="15" max="100" step="0.1">
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label">Margen sup. (mm)</label>
                                        <input type="number" class="form-control js-label-input" name="margin_top_mm" min="0" max="30" step="0.1">
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label">Margen der. (mm)</label>
                                        <input type="number" class="form-control js-label-input" name="margin_right_mm" min="0" max="30" step="0.1">
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label">Margen inf. (mm)</label>
                                        <input type="number" class="form-control js-label-input" name="margin_bottom_mm" min="0" max="30" step="0.1">
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label">Margen izq. (mm)</label>
                                        <input type="number" class="form-control js-label-input" name="margin_left_mm" min="0" max="30" step="0.1">
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label">Gap horiz. (mm)</label>
                                        <input type="number" class="form-control js-label-input" name="gap_h_mm" min="0" max="20" step="0.1">
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label">Gap vertical (mm)</label>
                                        <input type="number" class="form-control js-label-input" name="gap_v_mm" min="0" max="20" step="0.1">
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label">Columnas (A4)</label>
                                        <input type="number" class="form-control js-label-input" name="columns" min="1" max="6" step="1">
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label">Alineacion</label>
                                        <select class="form-select js-label-input" name="align">
                                            <option value="left">Izquierda</option>
                                            <option value="center">Centro</option>
                                            <option value="right">Derecha</option>
                                        </select>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label">Fuente</label>
                                        <select class="form-select js-label-input" name="font_family">
                                            <option value="Arial">Arial</option>
                                            <option value="Segoe UI">Segoe UI</option>
                                            <option value="Tahoma">Tahoma</option>
                                            <option value="Verdana">Verdana</option>
                                            <option value="Calibri">Calibri</option>
                                            <option value="Courier New">Courier New</option>
                                            <option value="Times New Roman">Times New Roman</option>
                                        </select>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label">Tamano base (pt)</label>
                                        <input type="number" class="form-control js-label-input" name="font_size_pt" min="7" max="22" step="0.1">
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label">Titulo (pt)</label>
                                        <input type="number" class="form-control js-label-input" name="title_size_pt" min="8" max="28" step="0.1">
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label js-label-price-label">Precio (pt)</label>
                                        <input type="number" class="form-control js-label-input js-label-price-input" name="price_size_pt" min="8" max="96" step="0.1">
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label">Ancho logo (mm)</label>
                                        <input type="number" class="form-control js-label-input" name="logo_width_mm" min="8" max="80" step="0.1">
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label">Tamano codigo (px)</label>
                                        <input type="number" class="form-control js-label-input" name="code_size_px" min="72" max="460" step="1">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </details>

                    <details class="ventas-control-disclosure inventario-etiquetas-disclosure" open>
                        <summary class="ventas-control-disclosure-summary">
                            <span><i class="bi bi-grid-1x2" aria-hidden="true"></i> Contenido de etiqueta</span>
                            <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
                        </summary>
                        <div class="ventas-control-disclosure-body">
                            <div class="inventario-etiquetas-block inventario-etiquetas-config-block">
                                <div class="row g-2">
                                    <div class="col-6 col-md-4">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input js-label-input" type="checkbox" role="switch" name="mostrar_logo" id="label_show_logo">
                                            <label class="form-check-label" for="label_show_logo">Logo</label>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-4">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input js-label-input" type="checkbox" role="switch" name="mostrar_empresa" id="label_show_company">
                                            <label class="form-check-label" for="label_show_company">Empresa</label>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-4">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input js-label-input" type="checkbox" role="switch" name="mostrar_producto" id="label_show_product">
                                            <label class="form-check-label" for="label_show_product">Producto</label>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-4">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input js-label-input" type="checkbox" role="switch" name="mostrar_sku" id="label_show_sku">
                                            <label class="form-check-label" for="label_show_sku">SKU</label>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-4">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input js-label-input" type="checkbox" role="switch" name="mostrar_precio" id="label_show_price">
                                            <label class="form-check-label" for="label_show_price">Precio</label>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-4">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input js-label-input" type="checkbox" role="switch" name="mostrar_moneda" id="label_show_currency">
                                            <label class="form-check-label" for="label_show_currency">Moneda</label>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label class="form-label">Precio mostrado en</label>
                                        <select class="form-select js-label-input" name="precio_modo">
                                            <option value="moneda_registrada">Moneda del producto</option>
                                            <option value="ves">Moneda base (VES)</option>
                                        </select>
                                    </div>
                                    <div class="col-6 col-md-4">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input js-label-input" type="checkbox" role="switch" name="mostrar_codigo" id="label_show_code">
                                            <label class="form-check-label" for="label_show_code">Codigo</label>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label class="form-label">Tipo de codigo</label>
                                        <select class="form-select js-label-input" name="codigo_tipo">
                                            <option value="qr">QR</option>
                                            <option value="barcode">Barcode</option>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Texto adicional</label>
                                        <textarea class="form-control js-label-input" name="texto_adicional" rows="2" maxlength="180" placeholder="Mensaje opcional para la etiqueta..."></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </details>
                </form>
            </div>

            <aside class="inventario-etiquetas-preview-panel inventario-etiquetas-scroll-panel">
                <details class="ventas-control-disclosure inventario-etiquetas-disclosure inventario-etiquetas-preview-disclosure" open>
                    <summary class="ventas-control-disclosure-summary">
                        <span><i class="bi bi-image" aria-hidden="true"></i> Vista previa</span>
                        <span class="inventario-etiquetas-summary-meta">
                            <small class="js-label-preview-status">Sincronizando...</small>
                            <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
                        </span>
                    </summary>
                    <div class="ventas-control-disclosure-body inventario-etiquetas-preview-disclosure-body">
                        <div class="inventario-etiquetas-preview js-label-preview">
                            <div class="inventario-etiquetas-preview-empty">Cargando vista previa...</div>
                        </div>
                    </div>
                </details>
            </aside>
        </div>
    </article>
</section>
