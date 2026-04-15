@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content')
@php
    $headerToggles = [
        ['name' => 'mostrar_logo', 'label' => 'Logo', 'icon' => 'bi-image', 'help' => 'Usa el logo configurado en el perfil de empresa.'],
        ['name' => 'mostrar_nombre_comercial', 'label' => 'Nombre comercial', 'icon' => 'bi-shop', 'help' => 'Muestra el nombre visible del negocio en el encabezado.'],
        ['name' => 'mostrar_razon_social', 'label' => 'Razon social', 'icon' => 'bi-building', 'help' => 'Incluye la razon social en el ticket de cierre.'],
        ['name' => 'mostrar_documento_fiscal', 'label' => 'RIF / NIF', 'icon' => 'bi-file-earmark-text', 'help' => 'Imprime el documento fiscal de la empresa.'],
        ['name' => 'mostrar_sucursal', 'label' => 'Sucursal', 'icon' => 'bi-signpost-2', 'help' => 'Muestra la sucursal o estacion a la que pertenece el cierre.'],
        ['name' => 'mostrar_fecha_hora', 'label' => 'Fecha y hora', 'icon' => 'bi-calendar3', 'help' => 'Imprime la fecha y hora del cierre.'],
        ['name' => 'mostrar_numero_documento', 'label' => 'Numero cierre', 'icon' => 'bi-hash', 'help' => 'Muestra un identificador corto de la sesion o del cierre.'],
    ];
    $detailToggles = [
        ['name' => 'mostrar_usuario_apertura', 'label' => 'Usuario apertura', 'icon' => 'bi-person-plus', 'help' => 'Incluye quien abrio la caja.'],
        ['name' => 'mostrar_usuario_cierre', 'label' => 'Usuario cierre', 'icon' => 'bi-person-check', 'help' => 'Incluye quien cerro la caja.'],
        ['name' => 'mostrar_apertura', 'label' => 'Montos apertura', 'icon' => 'bi-safe', 'help' => 'Lista los montos iniciales declarados al abrir caja.'],
        ['name' => 'mostrar_totales_operacion', 'label' => 'Totales operacion', 'icon' => 'bi-calculator', 'help' => 'Muestra facturas, cobros, cambio y neto de la sesion.'],
        ['name' => 'mostrar_totales_por_metodo', 'label' => 'Totales por medio', 'icon' => 'bi-wallet2', 'help' => 'Agrupa cobros y cambio por metodo de pago.'],
        ['name' => 'mostrar_arqueo', 'label' => 'Arqueo', 'icon' => 'bi-safe2', 'help' => 'Imprime teorico, declarado y diferencia por saldo arqueable.'],
        ['name' => 'mostrar_facturas', 'label' => 'Facturas emitidas', 'icon' => 'bi-receipt', 'help' => 'Anade el listado resumido de facturas del cierre.'],
        ['name' => 'mostrar_observaciones', 'label' => 'Observaciones', 'icon' => 'bi-chat-left-text', 'help' => 'Incluye las observaciones de apertura o cierre.'],
        ['name' => 'mostrar_diferencia', 'label' => 'Diferencia total', 'icon' => 'bi-exclamation-diamond', 'help' => 'Destaca el faltante o sobrante global en VES.'],
    ];
    $footerToggles = [
        ['name' => 'mostrar_gracias', 'label' => 'Mensaje final', 'icon' => 'bi-hearts', 'help' => 'Muestra una linea final del cierre.'],
        ['name' => 'mostrar_linea_corte', 'label' => 'Linea de corte', 'icon' => 'bi-scissors', 'help' => 'Anade una guia visual para cortar el papel.'],
        ['name' => 'mostrar_etiqueta_copia', 'label' => 'Etiqueta copia', 'icon' => 'bi-files', 'help' => 'Marca el ticket cuando se impriman varias copias.'],
    ];
    $fontLabels = ['mono' => 'Mono recibo', 'clean' => 'Limpia'];
    $densityLabels = ['compacta' => 'Compacta', 'normal' => 'Normal', 'amplia' => 'Amplia'];
    $separatorLabels = [
        'guiones' => 'Guiones bajos',
        'doble' => 'Doble',
        'puntos' => 'Puntos',
        'simbolos' => 'Simbolos',
        'bloques' => 'Bloques',
        'espacio' => 'Espacio',
    ];
    $alignmentLabels = ['left' => 'Izquierda', 'center' => 'Centro', 'right' => 'Derecha'];
@endphp

<section class="page-hero">
    <div>
        <p class="page-kicker mb-2">Configuracion</p>
        <h1 class="page-title mb-2">Tickets de cierre de caja</h1>
        <p class="page-description mb-0">
            Define como se armara el ticket termico del arqueo: encabezado, resumen de operacion, arqueo, facturas y formato final.
        </p>
    </div>
</section>

<section
    id="cash-close-ticket-config-app"
    class="ticket-config-page"
    data-template-save-url-template="{{ route('config.cash-close-tickets.template.save', ['codigo' => '__code__']) }}"
    data-default-panel="cash_close_80mm"
>
    <div class="ticket-config-summary">
        <article class="ticket-config-stat">
            <span class="ticket-config-stat-label"><i class="bi bi-buildings me-1" aria-hidden="true"></i>Empresa</span>
            <strong>{{ $company['nombre_comercial'] !== '' ? $company['nombre_comercial'] : 'Sin perfil' }}</strong>
            <small>{{ $company['logo_url'] ? 'El logo actual se usara en la vista previa del cierre.' : 'No hay logo cargado en el perfil de empresa.' }}</small>
        </article>
        @foreach ($templates as $code => $template)
            <article class="ticket-config-stat">
                <span class="ticket-config-stat-label"><i class="bi bi-safe2 me-1" aria-hidden="true"></i>{{ $template['ancho_mm'] }} mm</span>
                <strong class="js-cash-close-template-stat" data-template-stat="{{ $code }}">{{ $template['activa'] ? 'Activa' : 'Inactiva' }}</strong>
                <small>{{ $template['nombre'] }}</small>
            </article>
        @endforeach
    </div>

    <div class="ticket-config-shell">
        <aside class="ticket-config-sidebar">
            <div class="ticket-config-nav-card">
                <p class="ticket-config-card-kicker mb-2">Plantillas</p>
                <div class="ticket-config-nav">
                    @foreach ($templates as $code => $template)
                        <button type="button" class="ticket-config-nav-btn js-cash-close-config-nav-btn {{ $code === 'cash_close_80mm' ? 'is-active' : '' }}" data-panel="{{ $code }}">
                            <i class="bi bi-printer" aria-hidden="true"></i>
                            <span>{{ $template['ancho_mm'] }} mm</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="ticket-config-nav-card">
                <p class="ticket-config-card-kicker mb-2">Orientacion</p>
                <ul class="ticket-config-help-list">
                    <li><i class="bi bi-safe2" aria-hidden="true"></i>El ticket de cierre debe ser compacto, legible y auditable.</li>
                    <li><i class="bi bi-printer" aria-hidden="true"></i>58 mm funciona mejor para cierres cortos; 80 mm soporta mas facturas y detalle.</li>
                    <li><i class="bi bi-building-gear" aria-hidden="true"></i>El logo y datos de empresa se administran desde <a href="{{ route('config.tickets.index') }}">Tickets termicos</a>.</li>
                </ul>
            </div>
        </aside>

        <div class="ticket-config-main">
            @foreach ($templates as $code => $template)
                @php
                    $cfg = $template['configuracion'];
                    $print = $cfg['impresion'];
                    $head = $cfg['encabezado'];
                    $detail = $cfg['detalle'];
                    $style = $cfg['formato'];
                    $foot = $cfg['pie'];
                @endphp
                <section class="ticket-config-panel js-cash-close-config-panel {{ $code === 'cash_close_80mm' ? 'is-active' : '' }}" data-panel="{{ $code }}">
                    <form class="ticket-config-form js-cash-close-template-form" data-template-code="{{ $code }}" novalidate>
                        <div class="ticket-template-tabs" role="tablist" aria-label="Secciones de plantilla de cierre {{ $template['ancho_mm'] }} mm">
                            <button type="button" class="ticket-template-tab-btn js-cash-close-template-tab-btn is-active" data-template-tab-target="general">General</button>
                            <button type="button" class="ticket-template-tab-btn js-cash-close-template-tab-btn" data-template-tab-target="encabezado">Encabezado</button>
                            <button type="button" class="ticket-template-tab-btn js-cash-close-template-tab-btn" data-template-tab-target="contenido">Contenido</button>
                            <button type="button" class="ticket-template-tab-btn js-cash-close-template-tab-btn" data-template-tab-target="formato">Formato y pie</button>
                        </div>

                        <div class="ticket-template-tab-panel js-cash-close-template-tab-panel is-active" data-template-tab="general">
                            <div class="ticket-config-card">
                                <div class="ticket-config-card-head">
                                    <div>
                                        <p class="ticket-config-card-kicker mb-1">Plantilla {{ $template['ancho_mm'] }} mm</p>
                                        <h2 class="ticket-config-card-title mb-0">{{ $template['nombre'] }}</h2>
                                    </div>
                                    <button type="submit" class="btn page-btn-primary js-cash-close-template-save">
                                        <i class="bi bi-save me-1" aria-hidden="true"></i>
                                        Guardar plantilla
                                    </button>
                                </div>

                                <div class="row g-3">
                                    <div class="col-12 col-lg-5">
                                        <label class="form-label" for="cash_close_template_nombre_{{ $code }}">Nombre de plantilla</label>
                                        <input id="cash_close_template_nombre_{{ $code }}" type="text" class="form-control js-cash-close-template-input" name="nombre" maxlength="120" value="{{ $template['nombre'] }}">
                                    </div>
                                    <div class="col-6 col-lg-2">
                                        <label class="form-label" for="cash_close_template_copies_{{ $code }}">
                                            Copias
                                            <i class="bi bi-question-circle field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Rango permitido: 1 a 3 copias."></i>
                                        </label>
                                        <input id="cash_close_template_copies_{{ $code }}" type="number" min="1" max="3" step="1" class="form-control js-cash-close-template-input" name="copias" value="{{ $print['copias'] }}" data-no-auto-clear>
                                        <small class="form-text-help">Entre 1 y 3 copias.</small>
                                    </div>
                                    <div class="col-6 col-lg-2">
                                        <label class="form-label" for="cash_close_template_align_{{ $code }}">Alineacion</label>
                                        <select id="cash_close_template_align_{{ $code }}" class="form-select js-cash-close-template-input" name="alineacion_encabezado">
                                            @foreach ($alignmentLabels as $alignmentValue => $alignmentLabel)
                                                <option value="{{ $alignmentValue }}" {{ $head['alineacion'] === $alignmentValue ? 'selected' : '' }}>{{ $alignmentLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12 col-lg-3">
                                        <label class="form-label" for="cash_close_template_copy_label_{{ $code }}">Etiqueta de copia</label>
                                        <input id="cash_close_template_copy_label_{{ $code }}" type="text" class="form-control js-cash-close-template-input" name="etiqueta_copia" maxlength="80" value="{{ $print['etiqueta_copia'] ?? 'CIERRE' }}">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label" for="cash_close_template_custom_line_{{ $code }}">Linea superior personalizada</label>
                                        <input id="cash_close_template_custom_line_{{ $code }}" type="text" class="form-control js-cash-close-template-input" name="linea_personalizada" maxlength="120" value="{{ $head['linea_personalizada'] ?? '' }}" placeholder="Ej: Cierre de caja - turno noche">
                                    </div>
                                </div>

                                <div class="ticket-config-switch-grid mt-3">
                                    <label class="ticket-config-switch-card">
                                        <span class="ticket-config-switch-head">
                                            <i class="bi bi-toggle-on" aria-hidden="true"></i>
                                            <span>Plantilla activa</span>
                                        </span>
                                        <span class="ticket-config-switch-help">Si la desactivas no deberia usarse como plantilla por defecto.</span>
                                        <span class="form-check form-switch mb-0">
                                            <input class="form-check-input js-cash-close-template-input" type="checkbox" role="switch" name="activa" {{ $template['activa'] ? 'checked' : '' }}>
                                        </span>
                                    </label>
                                    <label class="ticket-config-switch-card">
                                        <span class="ticket-config-switch-head">
                                            <i class="bi bi-scissors" aria-hidden="true"></i>
                                            <span>Corte final</span>
                                        </span>
                                        <span class="ticket-config-switch-help">Envía el corte del papel al terminar cada copia.</span>
                                        <span class="form-check form-switch mb-0">
                                            <input class="form-check-input js-cash-close-template-input" type="checkbox" role="switch" name="corte_final" {{ $print['corte_final'] ? 'checked' : '' }}>
                                        </span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="ticket-template-tab-panel js-cash-close-template-tab-panel" data-template-tab="encabezado">
                            <div class="ticket-config-card">
                                <div class="ticket-config-card-head is-tight">
                                    <div>
                                        <p class="ticket-config-card-kicker mb-1">Encabezado</p>
                                        <h3 class="ticket-config-subtitle mb-0">Empresa y metadatos del cierre</h3>
                                    </div>
                                </div>
                                <div class="ticket-config-switch-grid">
                                    @foreach ($headerToggles as $toggle)
                                        <label class="ticket-config-switch-card">
                                            <span class="ticket-config-switch-head">
                                                <i class="bi {{ $toggle['icon'] }}" aria-hidden="true"></i>
                                                <span>{{ $toggle['label'] }}</span>
                                            </span>
                                            <span class="ticket-config-switch-help">{{ $toggle['help'] }}</span>
                                            <span class="form-check form-switch mb-0">
                                                <input class="form-check-input js-cash-close-template-input" type="checkbox" role="switch" name="{{ $toggle['name'] }}" {{ !empty($head[$toggle['name']]) ? 'checked' : '' }}>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="ticket-template-tab-panel js-cash-close-template-tab-panel" data-template-tab="contenido">
                            <div class="ticket-config-card">
                                <div class="ticket-config-card-head is-tight">
                                    <div>
                                        <p class="ticket-config-card-kicker mb-1">Contenido</p>
                                        <h3 class="ticket-config-subtitle mb-0">Bloques del arqueo y operacion</h3>
                                    </div>
                                </div>
                                <div class="ticket-config-switch-grid">
                                    @foreach ($detailToggles as $toggle)
                                        <label class="ticket-config-switch-card">
                                            <span class="ticket-config-switch-head">
                                                <i class="bi {{ $toggle['icon'] }}" aria-hidden="true"></i>
                                                <span>{{ $toggle['label'] }}</span>
                                            </span>
                                            <span class="ticket-config-switch-help">{{ $toggle['help'] }}</span>
                                            <span class="form-check form-switch mb-0">
                                                <input class="form-check-input js-cash-close-template-input" type="checkbox" role="switch" name="{{ $toggle['name'] }}" {{ !empty($detail[$toggle['name']]) ? 'checked' : '' }}>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="ticket-template-tab-panel js-cash-close-template-tab-panel" data-template-tab="formato">
                            <div class="ticket-config-card">
                                <div class="ticket-config-card-head is-tight">
                                    <div>
                                        <p class="ticket-config-card-kicker mb-1">Formato y pie</p>
                                        <h3 class="ticket-config-subtitle mb-0">Tipografia, densidad y mensajes finales</h3>
                                    </div>
                                </div>
                                <div class="row g-3">
                                    <div class="col-12 col-md-3">
                                        <label class="form-label" for="cash_close_template_font_{{ $code }}">Familia</label>
                                        <select id="cash_close_template_font_{{ $code }}" class="form-select js-cash-close-template-input" name="familia_fuente">
                                            @foreach ($fontLabels as $fontValue => $fontLabel)
                                                <option value="{{ $fontValue }}" {{ $style['familia_fuente'] === $fontValue ? 'selected' : '' }}>{{ $fontLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-6 col-md-2">
                                        <label class="form-label" for="cash_close_template_base_{{ $code }}">
                                            Base
                                            <i class="bi bi-question-circle field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Rango permitido: 8 a 18 puntos."></i>
                                        </label>
                                        <input id="cash_close_template_base_{{ $code }}" type="number" min="8" max="18" step="1" class="form-control js-cash-close-template-input" name="tamano_base" value="{{ $style['tamano_base'] }}" data-no-auto-clear>
                                        <small class="form-text-help">Entre 8 y 18 puntos.</small>
                                    </div>
                                    <div class="col-6 col-md-2">
                                        <label class="form-label" for="cash_close_template_title_{{ $code }}">
                                            Titulo
                                            <i class="bi bi-question-circle field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Rango permitido: 10 a 24 puntos y mayor que la base."></i>
                                        </label>
                                        <input id="cash_close_template_title_{{ $code }}" type="number" min="10" max="24" step="1" class="form-control js-cash-close-template-input" name="tamano_titulo" value="{{ $style['tamano_titulo'] }}" data-no-auto-clear>
                                        <small class="form-text-help">Entre 10 y 24 puntos.</small>
                                    </div>
                                    <div class="col-6 col-md-2">
                                        <label class="form-label" for="cash_close_template_line_{{ $code }}">
                                            Interlineado
                                            <i class="bi bi-question-circle field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Rango permitido: 1.00 a 2.00."></i>
                                        </label>
                                        <input id="cash_close_template_line_{{ $code }}" type="number" min="1" max="2" step="0.01" class="form-control js-cash-close-template-input" name="altura_linea" value="{{ $style['altura_linea'] }}" data-no-auto-clear>
                                        <small class="form-text-help">Usa valores entre 1.00 y 2.00.</small>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label" for="cash_close_template_density_{{ $code }}">Densidad</label>
                                        <select id="cash_close_template_density_{{ $code }}" class="form-select js-cash-close-template-input" name="densidad">
                                            @foreach ($densityLabels as $densityValue => $densityLabel)
                                                <option value="{{ $densityValue }}" {{ $style['densidad'] === $densityValue ? 'selected' : '' }}>{{ $densityLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-5">
                                        <label class="form-label" for="cash_close_template_separator_{{ $code }}">Separador</label>
                                        <select id="cash_close_template_separator_{{ $code }}" class="form-select js-cash-close-template-input" name="estilo_separador">
                                            @foreach ($separatorLabels as $separatorValue => $separatorLabel)
                                                <option value="{{ $separatorValue }}" {{ $style['estilo_separador'] === $separatorValue ? 'selected' : '' }}>{{ $separatorLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label class="form-label" for="cash_close_template_logo_width_{{ $code }}">
                                            Ancho del logo
                                            <i class="bi bi-question-circle field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Rango permitido para {{ $template['ancho_mm'] }} mm: {{ $template['ancho_mm'] <= 58 ? '48 a 320' : '48 a 500' }} px."></i>
                                        </label>
                                        <input id="cash_close_template_logo_width_{{ $code }}" type="number" min="48" max="{{ $template['ancho_mm'] <= 58 ? 320 : 500 }}" step="1" class="form-control js-cash-close-template-input" name="logo_ancho_px" value="{{ $style['logo_ancho_px'] ?? ($template['ancho_mm'] <= 58 ? 132 : 168) }}" data-no-auto-clear>
                                        <small class="form-text-help">Control real del ancho del logo para cierre de caja.</small>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label" for="cash_close_template_thanks_{{ $code }}">Mensaje final</label>
                                        <input id="cash_close_template_thanks_{{ $code }}" type="text" class="form-control js-cash-close-template-input" name="mensaje_gracias" maxlength="120" value="{{ $foot['mensaje_gracias'] ?? '' }}" placeholder="Ej: Cierre validado">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label" for="cash_close_template_legal_{{ $code }}">Nota final o legal</label>
                                        <textarea id="cash_close_template_legal_{{ $code }}" class="form-control js-cash-close-template-input" name="nota_legal" rows="2" maxlength="250" placeholder="Ej: Resumen interno de caja">{{ $foot['nota_legal'] ?? '' }}</textarea>
                                    </div>
                                </div>

                                <div class="ticket-config-switch-grid mt-3">
                                    @foreach ($footerToggles as $toggle)
                                        <label class="ticket-config-switch-card">
                                            <span class="ticket-config-switch-head">
                                                <i class="bi {{ $toggle['icon'] }}" aria-hidden="true"></i>
                                                <span>{{ $toggle['label'] }}</span>
                                            </span>
                                            <span class="ticket-config-switch-help">{{ $toggle['help'] }}</span>
                                            <span class="form-check form-switch mb-0">
                                                <input class="form-check-input js-cash-close-template-input" type="checkbox" role="switch" name="{{ $toggle['name'] }}" {{ !empty($foot[$toggle['name']]) ? 'checked' : '' }}>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </form>
                </section>
            @endforeach
        </div>

        <aside class="ticket-preview-pane">
            <div class="ticket-preview-card">
                <div class="ticket-preview-head">
                    <div>
                        <p class="ticket-config-card-kicker mb-1">Vista previa</p>
                        <h2 class="ticket-config-card-title mb-0">Como saldra el ticket de cierre</h2>
                    </div>
                    <div class="ticket-preview-widths">
                        @foreach ($templates as $code => $template)
                            <button type="button" class="ticket-preview-width-btn js-cash-close-preview-width {{ $code === 'cash_close_80mm' ? 'is-active' : '' }}" data-template-code="{{ $code }}">
                                {{ $template['ancho_mm'] }} mm
                            </button>
                        @endforeach
                    </div>
                </div>
                <p class="ticket-preview-note mb-0">
                    <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                    La vista previa simula un cierre con apertura, cobros, cambio, arqueo y facturas emitidas.
                </p>
                <div class="ticket-preview-stage">
                    <div class="ticket-preview-meta js-cash-close-preview-meta"></div>
                    <div class="ticket-preview-paper js-cash-close-preview-paper"></div>
                </div>
            </div>
        </aside>
    </div>
</section>

<script type="application/json" id="cash-close-ticket-config-bootstrap">
{!! json_encode([
    'company' => $company,
    'templates' => $templates,
    'uiOptions' => $uiOptions,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
</script>
@endsection
