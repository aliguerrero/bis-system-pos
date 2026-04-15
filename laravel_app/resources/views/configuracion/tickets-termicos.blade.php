@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content')
@php
    $headerToggles = [
        ['name' => 'mostrar_logo', 'label' => 'Logo', 'icon' => 'bi-image', 'help' => 'Imprime el logo registrado en el perfil de empresa.'],
        ['name' => 'mostrar_nombre_comercial', 'label' => 'Nombre comercial', 'icon' => 'bi-shop', 'help' => 'Muestra el nombre visible del negocio en el encabezado.'],
        ['name' => 'mostrar_razon_social', 'label' => 'Razon social', 'icon' => 'bi-building', 'help' => 'Incluye la razon social para respaldo fiscal o contable.'],
        ['name' => 'mostrar_documento_fiscal', 'label' => 'RIF / NIF', 'icon' => 'bi-file-earmark-text', 'help' => 'Imprime el documento fiscal de la empresa.'],
        ['name' => 'mostrar_telefonos', 'label' => 'Telefonos', 'icon' => 'bi-telephone', 'help' => 'Incluye telefonos principal y secundario.'],
        ['name' => 'mostrar_email', 'label' => 'Correo', 'icon' => 'bi-envelope', 'help' => 'Agrega el correo corporativo al ticket.'],
        ['name' => 'mostrar_sitio_web', 'label' => 'Sitio web', 'icon' => 'bi-globe2', 'help' => 'Muestra la URL publica del negocio.'],
        ['name' => 'mostrar_direccion', 'label' => 'Direccion', 'icon' => 'bi-geo-alt', 'help' => 'Incluye direccion fiscal o comercial en la cabecera.'],
        ['name' => 'mostrar_sucursal', 'label' => 'Sucursal', 'icon' => 'bi-signpost-2', 'help' => 'Muestra la sucursal emisora del documento.'],
        ['name' => 'mostrar_fecha_hora', 'label' => 'Fecha y hora', 'icon' => 'bi-calendar3', 'help' => 'Imprime el momento exacto de emision.'],
        ['name' => 'mostrar_numero_documento', 'label' => 'Numero doc.', 'icon' => 'bi-hash', 'help' => 'Muestra correlativo, prefijo o referencia fiscal.'],
    ];
    $detailToggles = [
        ['name' => 'mostrar_cliente', 'label' => 'Cliente', 'icon' => 'bi-person-vcard', 'help' => 'Incluye nombre o identificacion del cliente.'],
        ['name' => 'mostrar_cajero', 'label' => 'Cajero', 'icon' => 'bi-person-badge', 'help' => 'Muestra el usuario que emitio el ticket.'],
        ['name' => 'mostrar_sku', 'label' => 'SKU / Codigo', 'icon' => 'bi-upc-scan', 'help' => 'Agrega un codigo corto por item cuando exista.'],
        ['name' => 'mostrar_precio_unitario', 'label' => 'Precio unitario', 'icon' => 'bi-cash-coin', 'help' => 'Muestra cantidad por precio unitario.'],
        ['name' => 'mostrar_descuentos', 'label' => 'Descuentos', 'icon' => 'bi-tag', 'help' => 'Imprime descuentos aplicados por item o globales.'],
        ['name' => 'mostrar_formas_pago', 'label' => 'Formas de pago', 'icon' => 'bi-credit-card-2-front', 'help' => 'Lista los metodos y montos usados para cancelar.'],
        ['name' => 'mostrar_cambio', 'label' => 'Cambio', 'icon' => 'bi-arrow-left-right', 'help' => 'Detalla el vuelto entregado al cliente.'],
        ['name' => 'mostrar_impuestos', 'label' => 'Impuestos', 'icon' => 'bi-percent', 'help' => 'Muestra subtotal e impuestos de la operacion.'],
        ['name' => 'mostrar_igtf', 'label' => 'IGTF', 'icon' => 'bi-shield-check', 'help' => 'Imprime la linea de IGTF cuando exista.'],
        ['name' => 'mostrar_totales_alternos', 'label' => 'Totales alternos', 'icon' => 'bi-currency-exchange', 'help' => 'Presenta total en moneda alterna cuando aplique.'],
    ];
    $footerToggles = [
        ['name' => 'mostrar_gracias', 'label' => 'Mensaje final', 'icon' => 'bi-hearts', 'help' => 'Muestra una linea de agradecimiento o despedida.'],
        ['name' => 'mostrar_qr', 'label' => 'Codigo escaneable', 'icon' => 'bi-upc-scan', 'help' => 'Imprime un QR o codigo de barras con el numero del ticket.'],
        ['name' => 'mostrar_linea_corte', 'label' => 'Linea de corte', 'icon' => 'bi-scissors', 'help' => 'Anade una guia visual para cortar el ticket.'],
        ['name' => 'mostrar_etiqueta_copia', 'label' => 'Etiqueta de copia', 'icon' => 'bi-files', 'help' => 'Marca el ticket como copia cuando se impriman varias.'],
    ];
    $driverLabels = [
        'browser' => 'Navegador legado',
        'windows_queue' => 'Cola Windows RAW',
        'escpos_red' => 'ESC/POS por red',
        'escpos' => 'ESC/POS',
        'puente_windows' => 'Puente Windows',
    ];
    $fontLabels = ['mono' => 'Mono recibo', 'clean' => 'Limpia'];
    $textPresetLabels = ['compacto' => 'Compacto', 'normal' => 'Normal', 'grande' => 'Grande'];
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
    $codeTypeLabels = ['qr' => 'QR', 'barcode' => 'Codigo de barras'];
@endphp

<section class="page-hero">
    <div>
        <p class="page-kicker mb-2">Configuracion</p>
        <h1 class="page-title mb-2">Tickets termicos y perfil de empresa</h1>
        <p class="page-description mb-0">
            Configura identidad, anchos de 58/80 mm, estilo visual, contenido del ticket y vista previa en vivo antes de imprimir.
        </p>
    </div>
</section>

<section
    id="ticket-thermal-config-app"
    class="ticket-config-page"
    data-company-save-url="{{ route('config.tickets.company.save') }}"
    data-template-save-url-template="{{ route('config.tickets.template.save', ['codigo' => '__code__']) }}"
    data-template-test-url-template="{{ route('config.tickets.template.test', ['codigo' => '__code__']) }}"
    data-template-preview-native-url-template="{{ route('config.tickets.template.preview-native', ['codigo' => '__code__']) }}"
    data-default-panel="ticket_80mm"
>
    <div class="ticket-config-summary">
        <article class="ticket-config-stat">
            <span class="ticket-config-stat-label"><i class="bi bi-buildings me-1" aria-hidden="true"></i>Empresa</span>
            <strong class="js-ticket-company-stat">{{ $company['nombre_comercial'] !== '' ? $company['nombre_comercial'] : 'Sin completar' }}</strong>
            <small data-company-summary-note>{{ $company['logo_url'] ? 'Logo cargado y disponible para tickets.' : 'Aun no se ha cargado un logo.' }}</small>
        </article>
        @foreach ($templates as $code => $template)
            <article class="ticket-config-stat">
                <span class="ticket-config-stat-label"><i class="bi bi-printer me-1" aria-hidden="true"></i>{{ $template['ancho_mm'] }} mm</span>
                <strong class="js-ticket-template-stat" data-template-stat="{{ $code }}">{{ $template['activa'] ? 'Activa' : 'Inactiva' }}</strong>
                <small>{{ $driverLabels[$template['tipo_impresion']] ?? ucfirst($template['tipo_impresion']) }} · {{ $template['nombre'] }}</small>
            </article>
        @endforeach
    </div>

    <div class="ticket-config-shell">
        <aside class="ticket-config-sidebar">
            <div class="ticket-config-nav-card">
                <p class="ticket-config-card-kicker mb-2">Secciones</p>
                <div class="ticket-config-nav">
                    <button type="button" class="ticket-config-nav-btn js-ticket-config-nav-btn" data-panel="empresa">
                        <i class="bi bi-building-gear" aria-hidden="true"></i>
                        <span>Empresa</span>
                    </button>
                    @foreach ($templates as $code => $template)
                        <button type="button" class="ticket-config-nav-btn js-ticket-config-nav-btn {{ $code === 'ticket_80mm' ? 'is-active' : '' }}" data-panel="{{ $code }}">
                            <i class="bi bi-printer" aria-hidden="true"></i>
                            <span>{{ $template['ancho_mm'] }} mm</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="ticket-config-nav-card">
                <p class="ticket-config-card-kicker mb-2">Orientacion</p>
                <ul class="ticket-config-help-list">
                    <li><i class="bi bi-question-circle" aria-hidden="true"></i>Activa solo la informacion que el cajero realmente necesita imprimir.</li>
                    <li><i class="bi bi-aspect-ratio" aria-hidden="true"></i>58 mm prioriza densidad; 80 mm soporta mas detalle sin saturar.</li>
                    <li><i class="bi bi-eye" aria-hidden="true"></i>La vista previa raster usa el mismo motor que imprime el ticket real.</li>
                </ul>
            </div>
        </aside>

        <div class="ticket-config-main">
            <section class="ticket-config-panel js-ticket-config-panel" data-panel="empresa">
                <form class="ticket-config-form js-ticket-company-form" enctype="multipart/form-data" novalidate>
                    <div class="ticket-config-card">
                        <div class="ticket-config-card-head">
                            <div>
                                <p class="ticket-config-card-kicker mb-1">Perfil de empresa</p>
                                <h2 class="ticket-config-card-title mb-0">Identidad que se reflejara en el ticket</h2>
                            </div>
                            <button type="submit" class="btn page-btn-primary js-ticket-company-save">
                                <i class="bi bi-save me-1" aria-hidden="true"></i>
                                Guardar empresa
                            </button>
                        </div>
                        <div class="ticket-config-grid ticket-config-grid-company">
                            <div class="ticket-config-logo-card">
                                <div class="ticket-config-logo-preview js-ticket-company-logo-preview" data-logo-name="{{ $company['nombre_comercial'] !== '' ? $company['nombre_comercial'] : 'Empresa' }}">
                                    @if ($company['logo_url'])
                                        <img src="{{ $company['logo_url'] }}" alt="Logo de la empresa" class="js-ticket-company-logo-image">
                                    @else
                                        <span class="js-ticket-company-logo-fallback">{{ strtoupper(substr($company['nombre_comercial'] !== '' ? $company['nombre_comercial'] : 'E', 0, 1)) }}</span>
                                    @endif
                                </div>
                                <label class="form-label mb-1" for="ticket_company_logo">Logo de empresa</label>
                                <input id="ticket_company_logo" type="file" class="form-control js-ticket-company-logo" name="logo" accept=".png,.jpg,.jpeg,.webp,.svg,.gif,image/png,image/jpeg,image/webp,image/svg+xml,image/gif">
                                <small class="form-text-help">
                                    <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                    PNG, JPG, WEBP, SVG o GIF. Recomendado: fondo transparente.
                                </small>
                                <div class="form-check form-switch mt-2">
                                    <input class="form-check-input js-ticket-company-clear-logo" type="checkbox" role="switch" id="ticket_company_clear_logo" name="limpiar_logo">
                                    <label class="form-check-label" for="ticket_company_clear_logo">Quitar logo actual</label>
                                </div>
                            </div>

                            <div class="ticket-config-fields">
                                <div class="row g-3">
                                    <div class="col-12 col-md-6">
                                        <label class="form-label" for="ticket_company_nombre_comercial">Nombre comercial</label>
                                        <input id="ticket_company_nombre_comercial" type="text" class="form-control js-ticket-company-input" name="nombre_comercial" maxlength="150" value="{{ $company['nombre_comercial'] }}" required>
                                        <small class="form-text-help">Este campo es obligatorio para guardar la empresa.</small>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label" for="ticket_company_razon_social">Razon social</label>
                                        <input id="ticket_company_razon_social" type="text" class="form-control js-ticket-company-input" name="razon_social" maxlength="180" value="{{ $company['razon_social'] }}">
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label class="form-label" for="ticket_company_documento_fiscal">RIF / NIF</label>
                                        <input id="ticket_company_documento_fiscal" type="text" class="form-control js-ticket-company-input" name="documento_fiscal" maxlength="40" value="{{ $company['documento_fiscal'] }}">
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label class="form-label" for="ticket_company_telefono_principal">Telefono principal</label>
                                        <input id="ticket_company_telefono_principal" type="text" class="form-control js-ticket-company-input" name="telefono_principal" maxlength="60" value="{{ $company['telefono_principal'] }}">
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label class="form-label" for="ticket_company_telefono_secundario">Telefono secundario</label>
                                        <input id="ticket_company_telefono_secundario" type="text" class="form-control js-ticket-company-input" name="telefono_secundario" maxlength="60" value="{{ $company['telefono_secundario'] }}">
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label" for="ticket_company_email">Correo</label>
                                        <input id="ticket_company_email" type="email" class="form-control js-ticket-company-input" name="email" maxlength="120" value="{{ $company['email'] }}">
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label" for="ticket_company_sitio_web">Sitio web</label>
                                        <input id="ticket_company_sitio_web" type="url" class="form-control js-ticket-company-input" name="sitio_web" maxlength="180" value="{{ $company['sitio_web'] }}" placeholder="https://">
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label" for="ticket_company_instagram_url">Instagram</label>
                                        <input id="ticket_company_instagram_url" type="url" class="form-control js-ticket-company-input" name="instagram_url" maxlength="220" value="{{ $company['instagram_url'] ?? '' }}" placeholder="https://instagram.com/tu_cuenta">
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label" for="ticket_company_facebook_url">Facebook</label>
                                        <input id="ticket_company_facebook_url" type="url" class="form-control js-ticket-company-input" name="facebook_url" maxlength="220" value="{{ $company['facebook_url'] ?? '' }}" placeholder="https://facebook.com/tu_pagina">
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label" for="ticket_company_tiktok_url">TikTok</label>
                                        <input id="ticket_company_tiktok_url" type="url" class="form-control js-ticket-company-input" name="tiktok_url" maxlength="220" value="{{ $company['tiktok_url'] ?? '' }}" placeholder="https://tiktok.com/@tu_cuenta">
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label" for="ticket_company_whatsapp_url">WhatsApp</label>
                                        <input id="ticket_company_whatsapp_url" type="text" class="form-control js-ticket-company-input" name="whatsapp_url" maxlength="220" value="{{ $company['whatsapp_url'] ?? '' }}" placeholder="+58 4120000000 o https://wa.me/...">
                                        <small class="form-text-help">Puedes indicar numero o enlace. El sistema lo convertira a formato wa.me.</small>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label class="form-label" for="ticket_company_ciudad">Ciudad</label>
                                        <input id="ticket_company_ciudad" type="text" class="form-control js-ticket-company-input" name="ciudad" maxlength="80" value="{{ $company['ciudad'] }}">
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label class="form-label" for="ticket_company_estado_region">Estado / Region</label>
                                        <input id="ticket_company_estado_region" type="text" class="form-control js-ticket-company-input" name="estado_region" maxlength="80" value="{{ $company['estado_region'] }}">
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label class="form-label" for="ticket_company_pais">Pais</label>
                                        <input id="ticket_company_pais" type="text" class="form-control js-ticket-company-input" name="pais" maxlength="80" value="{{ $company['pais'] }}">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label" for="ticket_company_slogan">Slogan o linea corta</label>
                                        <input id="ticket_company_slogan" type="text" class="form-control js-ticket-company-input" name="slogan" maxlength="160" value="{{ $company['slogan'] }}" placeholder="Ej: Calidad y servicio en cada visita">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label" for="ticket_company_direccion_fiscal">Direccion fiscal</label>
                                        <textarea id="ticket_company_direccion_fiscal" class="form-control js-ticket-company-input" name="direccion_fiscal" rows="3" maxlength="500" placeholder="Direccion exacta que se imprimira en el ticket">{{ $company['direccion_fiscal'] }}</textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </section>

            @foreach ($templates as $code => $template)
                @php
                    $cfg = $template['configuracion'];
                    $print = $cfg['impresion'];
                    $head = $cfg['encabezado'];
                    $detail = $cfg['detalle'];
                    $style = $cfg['formato'];
                    $foot = $cfg['pie'];
                @endphp
                <section class="ticket-config-panel js-ticket-config-panel {{ $code === 'ticket_80mm' ? 'is-active' : '' }}" data-panel="{{ $code }}">
                    <form class="ticket-config-form js-ticket-template-form" data-template-code="{{ $code }}" novalidate>
                        <div class="ticket-template-tabs" role="tablist" aria-label="Secciones de plantilla {{ $template['ancho_mm'] }} mm">
                            <button type="button" class="ticket-template-tab-btn js-ticket-template-tab-btn is-active" data-template-tab-target="general">General</button>
                            <button type="button" class="ticket-template-tab-btn js-ticket-template-tab-btn" data-template-tab-target="encabezado">Encabezado</button>
                            <button type="button" class="ticket-template-tab-btn js-ticket-template-tab-btn" data-template-tab-target="detalle">Detalle</button>
                            <button type="button" class="ticket-template-tab-btn js-ticket-template-tab-btn" data-template-tab-target="formato">Formato</button>
                            <button type="button" class="ticket-template-tab-btn js-ticket-template-tab-btn" data-template-tab-target="pie">Pie</button>
                        </div>
                        <div class="ticket-template-action-bar">
                            <div class="ticket-template-action-bar-copy">
                                <p class="ticket-config-card-kicker mb-1">Acciones de plantilla</p>
                                <h3 class="ticket-config-subtitle mb-0">{{ $template['nombre'] }} | {{ $template['ancho_mm'] }} mm</h3>
                            </div>
                            <div class="ticket-template-action-bar-controls">
                                <div class="ticket-template-test-target">
                                    <label class="form-label mb-1" for="ticket_template_test_target_{{ $code }}">Destino de prueba</label>
                                    <select id="ticket_template_test_target_{{ $code }}" class="form-select js-ticket-template-test-target" name="test_target">
                                        @if ($testTargets !== [])
                                            @foreach ($testTargets as $target)
                                                <option value="{{ $target['value'] }}">{{ $target['label'] }} | {{ $target['description'] }}</option>
                                            @endforeach
                                        @else
                                            <option value="">Sin equipos termicos compatibles</option>
                                        @endif
                                    </select>
                                </div>
                                <button type="button" class="btn page-btn-soft js-ticket-template-test">
                                    <i class="bi bi-printer me-1" aria-hidden="true"></i>
                                    Probar impresion
                                </button>
                                <button type="submit" class="btn page-btn-primary js-ticket-template-save">
                                    <i class="bi bi-save me-1" aria-hidden="true"></i>
                                    Guardar plantilla
                                </button>
                            </div>
                        </div>

                        <div class="ticket-template-tab-panel js-ticket-template-tab-panel is-active" data-template-tab="general">
                        <div class="ticket-config-card">
                            <div class="ticket-config-card-head">
                                <div>
                                    <p class="ticket-config-card-kicker mb-1">Plantilla {{ $template['ancho_mm'] }} mm</p>
                                    <h2 class="ticket-config-card-title mb-0">{{ $template['nombre'] }}</h2>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-12 col-lg-5">
                                    <label class="form-label" for="ticket_template_nombre_{{ $code }}">Nombre de plantilla</label>
                                    <input id="ticket_template_nombre_{{ $code }}" type="text" class="form-control js-ticket-template-input" name="nombre" maxlength="120" value="{{ $template['nombre'] }}">
                                </div>
                                <div class="col-12 col-sm-6 col-lg-3">
                                    <label class="form-label" for="ticket_template_runtime_{{ $code }}">Salida termica</label>
                                    <input id="ticket_template_runtime_{{ $code }}" type="text" class="form-control" value="La define el equipo POS" readonly>
                                    <small class="form-text-help">La plantilla solo define el layout. El driver real se configura por equipo en Impresoras POS.</small>
                                </div>
                                <div class="col-12 col-sm-6 col-lg-2">
                                    <label class="form-label" for="ticket_template_copias_{{ $code }}">
                                        Copias
                                        <i class="bi bi-question-circle field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Rango permitido: 1 a 5 copias."></i>
                                    </label>
                                    <input id="ticket_template_copias_{{ $code }}" type="number" min="1" max="5" step="1" class="form-control js-ticket-template-input" name="copias" value="{{ $print['copias'] }}" data-no-auto-clear>
                                    <small class="form-text-help">Rango sugerido: 1 a 5.</small>
                                </div>
                                <div class="col-12 col-lg-2">
                                    <div class="ticket-config-inline-switches">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input js-ticket-template-input" type="checkbox" role="switch" id="ticket_template_activa_{{ $code }}" name="activa" {{ $template['activa'] ? 'checked' : '' }}>
                                            <label class="form-check-label" for="ticket_template_activa_{{ $code }}">Plantilla activa</label>
                                        </div>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input js-ticket-template-input" type="checkbox" role="switch" id="ticket_template_auto_{{ $code }}" name="auto_imprimir" {{ $print['auto_imprimir'] ? 'checked' : '' }}>
                                            <label class="form-check-label" for="ticket_template_auto_{{ $code }}">Autoimprimir</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="ticket-config-card">
                            <div class="ticket-config-card-head is-tight">
                                <div>
                                    <p class="ticket-config-card-kicker mb-1">Operaciones</p>
                                    <h3 class="ticket-config-subtitle mb-0">Salida del ticket y control de copia</h3>
                                </div>
                            </div>
                            <div class="ticket-config-switch-grid">
                                <label class="ticket-config-switch-card">
                                    <span class="ticket-config-switch-head">
                                        <i class="bi bi-printer" aria-hidden="true"></i>
                                        <span>Abrir gaveta</span>
                                    </span>
                                    <span class="ticket-config-switch-help">Dispara apertura de gaveta tras la impresion.</span>
                                    <span class="form-check form-switch mb-0">
                                        <input class="form-check-input js-ticket-template-input" type="checkbox" role="switch" name="abrir_gaveta" {{ $print['abrir_gaveta'] ? 'checked' : '' }}>
                                    </span>
                                </label>
                                <label class="ticket-config-switch-card">
                                    <span class="ticket-config-switch-head">
                                        <i class="bi bi-scissors" aria-hidden="true"></i>
                                        <span>Corte final</span>
                                    </span>
                                    <span class="ticket-config-switch-help">Agrega marca visual o instruccion al final del ticket.</span>
                                    <span class="form-check form-switch mb-0">
                                        <input class="form-check-input js-ticket-template-input" type="checkbox" role="switch" name="corte_final" {{ $print['corte_final'] ? 'checked' : '' }}>
                                    </span>
                                </label>
                                <label class="ticket-config-switch-card">
                                    <span class="ticket-config-switch-head">
                                        <i class="bi bi-files" aria-hidden="true"></i>
                                        <span>Etiqueta copia</span>
                                    </span>
                                    <span class="ticket-config-switch-help">Marca una impresion como copia cuando sea necesario.</span>
                                    <span class="form-check form-switch mb-0">
                                        <input class="form-check-input js-ticket-template-input" type="checkbox" role="switch" name="mostrar_etiqueta_copia" {{ $foot['mostrar_etiqueta_copia'] ? 'checked' : '' }}>
                                    </span>
                                </label>
                            </div>
                            <div class="row g-3 mt-1">
                                <div class="col-12 col-md-5">
                                    <label class="form-label" for="ticket_template_etiqueta_copia_{{ $code }}">Texto de copia</label>
                                    <input id="ticket_template_etiqueta_copia_{{ $code }}" type="text" class="form-control js-ticket-template-input" name="etiqueta_copia" maxlength="80" value="{{ $print['etiqueta_copia'] ?? '' }}">
                                </div>
                            </div>
                        </div>

                        </div>

                        <div class="ticket-template-tab-panel js-ticket-template-tab-panel" data-template-tab="encabezado">

                        <div class="ticket-config-card">
                            <div class="ticket-config-card-head is-tight">
                                <div>
                                    <p class="ticket-config-card-kicker mb-1">Encabezado</p>
                                    <h3 class="ticket-config-subtitle mb-0">Empresa, cabecera y datos fiscales</h3>
                                </div>
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-12 col-md-4">
                                    <label class="form-label" for="ticket_template_align_{{ $code }}">Alineacion</label>
                                    <select id="ticket_template_align_{{ $code }}" class="form-select js-ticket-template-input" name="alineacion_encabezado">
                                        @foreach ($alignmentLabels as $alignmentValue => $alignmentLabel)
                                            <option value="{{ $alignmentValue }}" {{ $head['alineacion'] === $alignmentValue ? 'selected' : '' }}>{{ $alignmentLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-8">
                                    <label class="form-label" for="ticket_template_header_line_{{ $code }}">Linea personalizada</label>
                                    <input id="ticket_template_header_line_{{ $code }}" type="text" class="form-control js-ticket-template-input" name="linea_personalizada" maxlength="120" value="{{ $head['linea_personalizada'] ?? '' }}" placeholder="Ej: Venta fiscal - caja 01">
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
                                            <input class="form-check-input js-ticket-template-input" type="checkbox" role="switch" name="{{ $toggle['name'] }}" {{ !empty($head[$toggle['name']]) ? 'checked' : '' }}>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        </div>

                        <div class="ticket-template-tab-panel js-ticket-template-tab-panel" data-template-tab="detalle">

                        <div class="ticket-config-card">
                            <div class="ticket-config-card-head is-tight">
                                <div>
                                    <p class="ticket-config-card-kicker mb-1">Detalle y totales</p>
                                    <h3 class="ticket-config-subtitle mb-0">Items, pagos, cambio y bloques fiscales</h3>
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
                                            <input class="form-check-input js-ticket-template-input" type="checkbox" role="switch" name="{{ $toggle['name'] }}" {{ !empty($detail[$toggle['name']]) ? 'checked' : '' }}>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        </div>

                        <div class="ticket-template-tab-panel js-ticket-template-tab-panel" data-template-tab="formato">

                        <div class="ticket-config-card">
                            <div class="ticket-config-card-head is-tight">
                                <div>
                                    <p class="ticket-config-card-kicker mb-1">Formato</p>
                                    <h3 class="ticket-config-subtitle mb-0">Preset real de impresion y legibilidad</h3>
                                </div>
                            </div>
                            <div class="row g-3">
                                <div class="col-12 col-md-3">
                                    <label class="form-label" for="ticket_template_font_{{ $code }}">Familia</label>
                                    <select id="ticket_template_font_{{ $code }}" class="form-select js-ticket-template-input" name="familia_fuente">
                                        @foreach ($fontLabels as $fontValue => $fontLabel)
                                            <option value="{{ $fontValue }}" {{ $style['familia_fuente'] === $fontValue ? 'selected' : '' }}>{{ $fontLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label" for="ticket_template_text_preset_{{ $code }}">Preset de texto</label>
                                    <select id="ticket_template_text_preset_{{ $code }}" class="form-select js-ticket-template-input" name="preset_texto">
                                        @foreach ($textPresetLabels as $presetValue => $presetLabel)
                                            <option value="{{ $presetValue }}" {{ ($style['preset_texto'] ?? '') === $presetValue ? 'selected' : '' }}>{{ $presetLabel }}</option>
                                        @endforeach
                                    </select>
                                    <small class="form-text-help">Compacto, normal y grande usan escalas reales de una ticketera ESC/POS.</small>
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label" for="ticket_template_base_{{ $code }}">
                                        Letra base
                                        <i class="bi bi-question-circle field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Rango: 8 a 18 puntos."></i>
                                    </label>
                                    <input id="ticket_template_base_{{ $code }}" type="number" min="8" max="18" step="1" class="form-control js-ticket-template-input" name="tamano_base" value="{{ $style['tamano_base'] ?? ($template['ancho_mm'] <= 58 ? 10 : 11) }}" data-no-auto-clear>
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label" for="ticket_template_title_{{ $code }}">
                                        Titulo
                                        <i class="bi bi-question-circle field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Rango: 10 a 24 puntos y siempre mayor que la letra base."></i>
                                    </label>
                                    <input id="ticket_template_title_{{ $code }}" type="number" min="10" max="24" step="1" class="form-control js-ticket-template-input" name="tamano_titulo" value="{{ $style['tamano_titulo'] ?? ($template['ancho_mm'] <= 58 ? 13 : 15) }}" data-no-auto-clear>
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label" for="ticket_template_line_{{ $code }}">
                                        Interlineado
                                        <i class="bi bi-question-circle field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Rango: 1.00 a 2.00."></i>
                                    </label>
                                    <input id="ticket_template_line_{{ $code }}" type="number" min="1" max="2" step="0.01" class="form-control js-ticket-template-input" name="altura_linea" value="{{ $style['altura_linea'] ?? ($template['ancho_mm'] <= 58 ? 1.22 : 1.28) }}" data-no-auto-clear>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label" for="ticket_template_density_{{ $code }}">Densidad</label>
                                    <select id="ticket_template_density_{{ $code }}" class="form-select js-ticket-template-input" name="densidad">
                                        @foreach ($densityLabels as $densityValue => $densityLabel)
                                            <option value="{{ $densityValue }}" {{ $style['densidad'] === $densityValue ? 'selected' : '' }}>{{ $densityLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-5">
                                    <label class="form-label" for="ticket_template_separator_{{ $code }}">Separador</label>
                                    <select id="ticket_template_separator_{{ $code }}" class="form-select js-ticket-template-input" name="estilo_separador">
                                        @foreach ($separatorLabels as $separatorValue => $separatorLabel)
                                            <option value="{{ $separatorValue }}" {{ $style['estilo_separador'] === $separatorValue ? 'selected' : '' }}>{{ $separatorLabel }}</option>
                                        @endforeach
                                    </select>
                                    <small class="form-text-help">Usa caracteres visibles en termica: guion bajo, igual, punto, simbolos o bloques.</small>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label" for="ticket_template_logo_width_{{ $code }}">
                                        Ancho del logo
                                        <i class="bi bi-question-circle field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Rango permitido para {{ $template['ancho_mm'] }} mm: {{ $template['ancho_mm'] <= 58 ? '48 a 320' : '48 a 500' }} px."></i>
                                    </label>
                                    <input
                                        id="ticket_template_logo_width_{{ $code }}"
                                        type="number"
                                        min="48"
                                        max="{{ $template['ancho_mm'] <= 58 ? 320 : 500 }}"
                                        step="1"
                                        class="form-control js-ticket-template-input"
                                        name="logo_ancho_px"
                                        value="{{ $style['logo_ancho_px'] ?? ($template['ancho_mm'] <= 58 ? 132 : 168) }}"
                                        data-no-auto-clear
                                    >
                                    <small class="form-text-help">Control real del ancho del logo que se enviara a la ticketera.</small>
                                </div>
                            </div>
                        </div>

                        </div>

                        <div class="ticket-template-tab-panel js-ticket-template-tab-panel" data-template-tab="pie">

                        <div class="ticket-config-card">
                            <div class="ticket-config-card-head is-tight">
                                <div>
                                    <p class="ticket-config-card-kicker mb-1">Pie del ticket</p>
                                    <h3 class="ticket-config-subtitle mb-0">Mensajes finales, codigo escaneable y observaciones</h3>
                                </div>
                            </div>
                            <div class="ticket-config-switch-grid mb-3">
                                @foreach ($footerToggles as $toggle)
                                    <label class="ticket-config-switch-card">
                                        <span class="ticket-config-switch-head">
                                            <i class="bi {{ $toggle['icon'] }}" aria-hidden="true"></i>
                                            <span>{{ $toggle['label'] }}</span>
                                        </span>
                                        <span class="ticket-config-switch-help">{{ $toggle['help'] }}</span>
                                        <span class="form-check form-switch mb-0">
                                            <input class="form-check-input js-ticket-template-input" type="checkbox" role="switch" name="{{ $toggle['name'] }}" {{ !empty($foot[$toggle['name']]) ? 'checked' : '' }}>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label class="form-label" for="ticket_template_thanks_{{ $code }}">Mensaje final</label>
                                    <input id="ticket_template_thanks_{{ $code }}" type="text" class="form-control js-ticket-template-input" name="mensaje_gracias" maxlength="120" value="{{ $foot['mensaje_gracias'] ?? '' }}" placeholder="Ej: Gracias por su compra">
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label" for="ticket_template_code_type_{{ $code }}">Tipo de codigo</label>
                                    <select id="ticket_template_code_type_{{ $code }}" class="form-select js-ticket-template-input" name="codigo_tipo">
                                        @foreach ($codeTypeLabels as $codeTypeValue => $codeTypeLabel)
                                            <option value="{{ $codeTypeValue }}" {{ ($foot['codigo_tipo'] ?? 'qr') === $codeTypeValue ? 'selected' : '' }}>{{ $codeTypeLabel }}</option>
                                        @endforeach
                                    </select>
                                    <small class="form-text-help">Ventas y pruebas codifican el numero del ticket; aqui eliges si se imprime en QR o en barras.</small>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label" for="ticket_template_qr_{{ $code }}">Leyenda debajo del codigo</label>
                                    <input id="ticket_template_qr_{{ $code }}" type="text" class="form-control js-ticket-template-input" name="texto_qr" maxlength="180" value="{{ $foot['texto_qr'] ?? '' }}" placeholder="Ej: Codigo de verificacion">
                                    <small class="form-text-help">Este texto se imprime debajo del codigo. Si lo dejas vacio, se mostrara el numero del ticket.</small>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label" for="ticket_template_qr_size_{{ $code }}">
                                        Tamano del codigo
                                        <i class="bi bi-question-circle field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Rango permitido: 72 a {{ $template['ancho_mm'] <= 58 ? '260' : '360' }} px. En QR controla el lado; en barras controla la escala visual del codigo."></i>
                                    </label>
                                    <input id="ticket_template_qr_size_{{ $code }}" type="number" min="72" max="{{ $template['ancho_mm'] <= 58 ? 260 : 360 }}" step="1" class="form-control js-ticket-template-input" name="tamano_qr" value="{{ $foot['tamano_qr'] ?? ($template['ancho_mm'] <= 58 ? 96 : 112) }}" data-no-auto-clear>
                                    <small class="form-text-help">Entre 72 y {{ $template['ancho_mm'] <= 58 ? '260' : '360' }} px. QR usa lado cuadrado; barras ajustan ancho y alto para que sigan siendo legibles.</small>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="ticket_template_legal_{{ $code }}">Nota legal o fiscal</label>
                                    <textarea id="ticket_template_legal_{{ $code }}" class="form-control js-ticket-template-input" name="nota_legal" rows="2" maxlength="250" placeholder="Ej: Este ticket sirve como comprobante interno">{{ $foot['nota_legal'] ?? '' }}</textarea>
                                </div>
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
                        <h2 class="ticket-config-card-title mb-0">Como saldra el ticket al imprimir</h2>
                    </div>
                    <div class="ticket-preview-widths">
                        @foreach ($templates as $code => $template)
                            <button type="button" class="ticket-preview-width-btn js-ticket-preview-width {{ $code === 'ticket_80mm' ? 'is-active' : '' }}" data-template-code="{{ $code }}">
                                {{ $template['ancho_mm'] }} mm
                            </button>
                        @endforeach
                    </div>
                </div>
                <p class="ticket-preview-note mb-0">
                    <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                    La vista previa usa el mismo layout termico nativo que se manda a la impresora.
                </p>
                <div class="ticket-preview-stage">
                    <div class="ticket-preview-meta js-ticket-preview-meta"></div>
                    <div class="ticket-preview-raster-frame js-ticket-preview-raster-frame">
                        <div class="ticket-preview-raster-placeholder js-ticket-preview-placeholder">
                            <i class="bi bi-receipt-cutoff" aria-hidden="true"></i>
                            <span>Generando vista previa termica...</span>
                        </div>
                        <div class="ticket-preview-native-host js-ticket-preview-native" hidden></div>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</section>

<script type="application/json" id="ticket-thermal-config-bootstrap">
{!! json_encode([
    'company' => $company,
    'templates' => $templates,
    'testTargets' => $testTargets,
    'uiOptions' => $uiOptions,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
</script>
@endsection
