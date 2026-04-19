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
                    <strong>Disenador manual de etiquetas</strong>
                    <p class="inventario-etiquetas-subtitle mb-0">Arma la etiqueta como un flyer: mueve, escala, rota, oculta y ordena cada elemento dentro del area real de impresion.</p>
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

        <details class="ventas-control-disclosure inventario-etiquetas-summary-disclosure" open>
            <summary class="ventas-control-disclosure-summary">
                <span><i class="bi bi-speedometer2" aria-hidden="true"></i> Resumen del formato</span>
                <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
            </summary>
            <div class="ventas-control-disclosure-body">
                <div class="products-inline-kpis inventario-etiquetas-summary" aria-label="Resumen de la plantilla de etiquetas">
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Formato activo</span>
                        <strong class="products-inline-kpi-value js-label-summary-format">A4</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Superficie</span>
                        <strong class="products-inline-kpi-value js-label-summary-size">50 x 30 mm</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Campos visibles</span>
                        <strong class="products-inline-kpi-value js-label-summary-fields">0</strong>
                    </article>
                    <article class="products-inline-kpi">
                        <span class="products-inline-kpi-label">Codigo</span>
                        <strong class="products-inline-kpi-value js-label-summary-code">QR</strong>
                    </article>
                </div>
            </div>
        </details>

        <div class="inventario-etiquetas-studio">
            <div class="inventario-etiquetas-mobile-guard js-label-designer-mobile-guard" hidden>
                <div class="inventario-etiquetas-mobile-guard__card">
                    <i class="bi bi-phone-vibrate" aria-hidden="true"></i>
                    <strong>El disenador no esta disponible en movil</strong>
                    <p class="mb-0">Para mover, escalar y ordenar capas con precision, usa una tablet o una computadora de escritorio.</p>
                </div>
            </div>
            <aside class="inventario-etiquetas-studio-panel inventario-etiquetas-studio-panel--left inventario-etiquetas-scroll-panel">
                <details class="ventas-control-disclosure inventario-etiquetas-disclosure" open>
                    <summary class="ventas-control-disclosure-summary">
                        <span><i class="bi bi-layout-text-window" aria-hidden="true"></i> Plantillas</span>
                        <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
                    </summary>
                    <div class="ventas-control-disclosure-body">
                        <div class="inventario-etiquetas-block">
                            <div class="inventario-etiquetas-template-grid" role="group" aria-label="Seleccionar formato base">
                                <button type="button" class="inventario-etiquetas-template-chip js-label-template-button" data-template-key="a4">A4</button>
                                <button type="button" class="inventario-etiquetas-template-chip js-label-template-button" data-template-key="thermal_58_horizontal">58 H</button>
                                <button type="button" class="inventario-etiquetas-template-chip js-label-template-button" data-template-key="thermal_58_vertical">58 V</button>
                                <button type="button" class="inventario-etiquetas-template-chip js-label-template-button" data-template-key="thermal_80_horizontal">80 H</button>
                                <button type="button" class="inventario-etiquetas-template-chip js-label-template-button" data-template-key="thermal_80_vertical">80 V</button>
                            </div>
                            <p class="inventario-etiquetas-block-help js-label-template-caption">Cada formato mantiene su propio layout y orientacion.</p>
                        </div>
                    </div>
                </details>

                <details class="ventas-control-disclosure inventario-etiquetas-disclosure" open>
                    <summary class="ventas-control-disclosure-summary">
                        <span><i class="bi bi-aspect-ratio" aria-hidden="true"></i> Papel e impresion</span>
                        <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
                    </summary>
                    <div class="ventas-control-disclosure-body">
                        <div class="inventario-etiquetas-block">
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="form-label">Ancho papel (mm)</label>
                                    <input type="number" class="form-control js-label-template-input" data-field="surface_mm.width" min="20" max="220" step="0.1">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Alto papel (mm)</label>
                                    <input type="number" class="form-control js-label-template-input" data-field="surface_mm.height" min="15" max="120" step="0.1">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Area X (mm)</label>
                                    <input type="number" class="form-control js-label-template-input" data-field="printable_area_mm.x" min="0" max="20" step="0.1">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Area Y (mm)</label>
                                    <input type="number" class="form-control js-label-template-input" data-field="printable_area_mm.y" min="0" max="20" step="0.1">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Area ancho (mm)</label>
                                    <input type="number" class="form-control js-label-template-input" data-field="printable_area_mm.width" min="5" max="220" step="0.1">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Area alto (mm)</label>
                                    <input type="number" class="form-control js-label-template-input" data-field="printable_area_mm.height" min="5" max="120" step="0.1">
                                </div>
                            </div>
                            <hr class="my-3">
                            <div class="row g-2">
                                <div class="col-4">
                                    <label class="form-label">Columnas A4</label>
                                    <input type="number" class="form-control js-label-layout-input" data-field="columns" min="1" max="6" step="1">
                                </div>
                                <div class="col-4">
                                    <label class="form-label">Gap H (mm)</label>
                                    <input type="number" class="form-control js-label-layout-input" data-field="gap_h_mm" min="0" max="20" step="0.1">
                                </div>
                                <div class="col-4">
                                    <label class="form-label">Gap V (mm)</label>
                                    <input type="number" class="form-control js-label-layout-input" data-field="gap_v_mm" min="0" max="20" step="0.1">
                                </div>
                                <div class="col-3">
                                    <label class="form-label">Margen sup.</label>
                                    <input type="number" class="form-control js-label-layout-input" data-field="margin_top_mm" min="0" max="30" step="0.1">
                                </div>
                                <div class="col-3">
                                    <label class="form-label">Margen der.</label>
                                    <input type="number" class="form-control js-label-layout-input" data-field="margin_right_mm" min="0" max="30" step="0.1">
                                </div>
                                <div class="col-3">
                                    <label class="form-label">Margen inf.</label>
                                    <input type="number" class="form-control js-label-layout-input" data-field="margin_bottom_mm" min="0" max="30" step="0.1">
                                </div>
                                <div class="col-3">
                                    <label class="form-label">Margen izq.</label>
                                    <input type="number" class="form-control js-label-layout-input" data-field="margin_left_mm" min="0" max="30" step="0.1">
                                </div>
                            </div>
                        </div>
                    </div>
                </details>

                <details class="ventas-control-disclosure inventario-etiquetas-disclosure" open>
                    <summary class="ventas-control-disclosure-summary">
                        <span><i class="bi bi-grid-1x2" aria-hidden="true"></i> Contenido</span>
                        <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
                    </summary>
                    <div class="ventas-control-disclosure-body">
                        <div class="inventario-etiquetas-block">
                            <div class="inventario-etiquetas-toggle-list">
                                <label class="inventario-etiquetas-toggle"><input type="checkbox" class="js-label-content-toggle" data-field="mostrar_logo"> <span>Logo</span></label>
                                <label class="inventario-etiquetas-toggle"><input type="checkbox" class="js-label-content-toggle" data-field="mostrar_empresa"> <span>Empresa</span></label>
                                <label class="inventario-etiquetas-toggle"><input type="checkbox" class="js-label-content-toggle" data-field="mostrar_producto"> <span>Producto</span></label>
                                <label class="inventario-etiquetas-toggle"><input type="checkbox" class="js-label-content-toggle" data-field="mostrar_sku"> <span>SKU</span></label>
                                <label class="inventario-etiquetas-toggle"><input type="checkbox" class="js-label-content-toggle" data-field="mostrar_precio"> <span>Precio</span></label>
                                <label class="inventario-etiquetas-toggle"><input type="checkbox" class="js-label-content-toggle" data-field="mostrar_moneda"> <span>Moneda</span></label>
                                <label class="inventario-etiquetas-toggle"><input type="checkbox" class="js-label-content-toggle" data-field="mostrar_codigo"> <span>Codigo</span></label>
                                <label class="inventario-etiquetas-toggle"><input type="checkbox" class="js-label-content-toggle" data-field="mostrar_marco"> <span>Marco</span></label>
                            </div>
                            <div class="row g-2 mt-1">
                                <div class="col-12">
                                    <label class="form-label">Precio mostrado en</label>
                                    <select class="form-select js-label-content-input" data-field="precio_modo">
                                        <option value="moneda_registrada">Moneda del producto</option>
                                        <option value="ves">Moneda base (VES)</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Tipo de codigo</label>
                                    <select class="form-select js-label-content-input" data-field="codigo_tipo">
                                        <option value="qr">QR</option>
                                        <option value="barcode">Barcode</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Texto adicional</label>
                                    <textarea class="form-control js-label-content-input" data-field="texto_adicional" rows="3" maxlength="180" placeholder="Mensaje opcional de la etiqueta"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </details>

                <details class="ventas-control-disclosure inventario-etiquetas-disclosure" open>
                    <summary class="ventas-control-disclosure-summary">
                        <span><i class="bi bi-layers" aria-hidden="true"></i> Capas</span>
                        <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
                    </summary>
                    <div class="ventas-control-disclosure-body">
                        <div class="inventario-etiquetas-block">
                            <div class="inventario-etiquetas-layer-actions">
                                <button type="button" class="btn page-btn-soft js-label-layer-up"><i class="bi bi-arrow-up"></i></button>
                                <button type="button" class="btn page-btn-soft js-label-layer-down"><i class="bi bi-arrow-down"></i></button>
                            </div>
                            <div class="inventario-etiquetas-layer-list js-label-layer-list" role="listbox" aria-label="Capas de la etiqueta"></div>
                        </div>
                    </div>
                </details>
            </aside>

            <section class="inventario-etiquetas-studio-canvas">
                <div class="inventario-etiquetas-canvas-toolbar">
                    <div class="inventario-etiquetas-canvas-toolbar-group">
                        <button type="button" class="btn page-btn-soft js-label-zoom-out" aria-label="Alejar"><i class="bi bi-dash-lg"></i></button>
                        <button type="button" class="btn page-btn-soft js-label-zoom-in" aria-label="Acercar"><i class="bi bi-plus-lg"></i></button>
                        <button type="button" class="btn page-btn-soft js-label-zoom-fit">Ajustar</button>
                        <button type="button" class="btn page-btn-soft js-label-zoom-reset">100%</button>
                        <button type="button" class="btn page-btn-soft js-label-center-canvas">Centrar</button>
                    </div>
                    <div class="inventario-etiquetas-canvas-toolbar-group">
                        <button type="button" class="btn page-btn-soft js-label-multiselect-toggle" aria-pressed="false">Multi</button>
                        <button type="button" class="btn page-btn-soft js-label-snap-toggle" aria-pressed="true">Snap 1 mm</button>
                        <span class="inventario-etiquetas-canvas-zoom js-label-zoom-value">100%</span>
                    </div>
                </div>

                <div class="inventario-etiquetas-canvas-shell js-label-designer-shell">
                    <div class="inventario-etiquetas-canvas-viewport js-label-designer-viewport">
                        <div class="inventario-etiquetas-canvas-stage js-label-designer-stage">
                            <div class="inventario-etiquetas-canvas-surface js-label-designer-canvas" tabindex="0" aria-label="Lienzo de la etiqueta"></div>
                        </div>
                    </div>
                </div>

                <div class="inventario-etiquetas-canvas-footer">
                    <span class="js-label-preview-status">Preparando muestra...</span>
                    <span class="js-label-designer-hint">Arrastra con el dedo o mouse. Usa Multi para seleccionar varias capas, moverlas juntas o escalarlas en grupo.</span>
                </div>
            </section>

            <aside class="inventario-etiquetas-studio-panel inventario-etiquetas-studio-panel--right inventario-etiquetas-scroll-panel">
                <details class="ventas-control-disclosure inventario-etiquetas-disclosure" open>
                    <summary class="ventas-control-disclosure-summary">
                        <span><i class="bi bi-sliders2-vertical" aria-hidden="true"></i> Propiedades</span>
                        <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
                    </summary>
                    <div class="ventas-control-disclosure-body">
                        <div class="inventario-etiquetas-block">
                            <div class="inventario-etiquetas-selected-card">
                                <strong class="js-label-selected-title">Sin seleccion</strong>
                                <small class="js-label-selected-subtitle">Toca un elemento en el lienzo o una capa para editarlo.</small>
                            </div>

                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="form-label">X (mm)</label>
                                    <input type="number" class="form-control js-label-element-input" data-field="x_mm" step="0.1">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Y (mm)</label>
                                    <input type="number" class="form-control js-label-element-input" data-field="y_mm" step="0.1">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Ancho (mm)</label>
                                    <input type="number" class="form-control js-label-element-input" data-field="width_mm" min="1" step="0.1">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Alto (mm)</label>
                                    <input type="number" class="form-control js-label-element-input" data-field="height_mm" min="1" step="0.1">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Rotacion</label>
                                    <input type="number" class="form-control js-label-element-input" data-field="rotation_deg" min="-180" max="180" step="1">
                                </div>
                                <div class="col-6 inventario-etiquetas-prop-font">
                                    <label class="form-label">Fuente (pt)</label>
                                    <input type="number" class="form-control js-label-element-input" data-field="font_size_pt" min="6" max="96" step="0.1">
                                </div>
                                <div class="col-6 inventario-etiquetas-prop-text-style">
                                    <label class="inventario-etiquetas-toggle"><input type="checkbox" class="js-label-element-check" data-field="bold"> <span>Negrita</span></label>
                                </div>
                                <div class="col-12 inventario-etiquetas-prop-align">
                                    <label class="form-label">Alineacion horizontal</label>
                                    <select class="form-select js-label-element-input" data-field="text_align">
                                        <option value="left">Izquierda</option>
                                        <option value="center">Centro</option>
                                        <option value="right">Derecha</option>
                                    </select>
                                </div>
                                <div class="col-12 inventario-etiquetas-prop-align">
                                    <label class="form-label">Alineacion vertical</label>
                                    <select class="form-select js-label-element-input" data-field="vertical_align">
                                        <option value="top">Arriba</option>
                                        <option value="center">Centro</option>
                                        <option value="bottom">Abajo</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="inventario-etiquetas-toggle"><input type="checkbox" class="js-label-element-check" data-field="visible"> <span>Visible</span></label>
                                </div>
                                <div class="col-6">
                                    <label class="inventario-etiquetas-toggle"><input type="checkbox" class="js-label-element-check" data-field="locked"> <span>Bloqueado</span></label>
                                </div>
                                <div class="col-6 inventario-etiquetas-prop-frame">
                                    <label class="form-label">Grosor marco</label>
                                    <input type="number" class="form-control js-label-element-input" data-field="stroke_mm" min="0.2" max="3" step="0.05">
                                </div>
                                <div class="col-6 inventario-etiquetas-prop-frame">
                                    <label class="form-label">Radio marco</label>
                                    <input type="number" class="form-control js-label-element-input" data-field="radius_mm" min="0" max="20" step="0.1">
                                </div>
                            </div>
                        </div>
                    </div>
                </details>
            </aside>
        </div>
    </article>
</section>
