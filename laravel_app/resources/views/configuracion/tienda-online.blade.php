@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content')
@php
    $branches = collect(is_array($branches ?? null) ? $branches : []);
    $enabledBranches = $branches->where('tienda_online_habilitada', true)->count();
    $active = (bool) ($config['activa'] ?? false);
    $ttl = (int) ($config['carrito_ttl_minutos'] ?? 25);
    $message = (string) ($config['mensaje_caja'] ?? 'Pase por caja con su nombre o cedula para cancelar.');
    $qrTemplate = is_array($config['qr_template'] ?? null) ? $config['qr_template'] : [];
    $activeTab = in_array((string) ($activeTab ?? 'tienda'), ['tienda', 'qr'], true) ? (string) $activeTab : 'tienda';
    $basePath = rtrim(request()->getBaseUrl(), '/');
    $storefrontTemplate = ($basePath !== '' ? $basePath : '') . '/tienda/s/__slug__';
@endphp

<section class="page-hero">
    <div>
        <p class="page-kicker mb-2">Tienda</p>
        <h1 class="page-title mb-2">Tienda online por sucursal</h1>
        <p class="page-description mb-0">
            Configura la tienda publica por QR, controla el vencimiento de carritos y prepara la plantilla para imprimir el poster en el local.
        </p>
    </div>
</section>

<section
    id="tienda-online-config-app"
    class="store-config-page"
    data-save-config-url="{{ $saveConfigUrl }}"
    data-save-template-url="{{ $saveTemplateUrl }}"
    data-poster-url-template="{{ $posterUrlTemplate }}"
    data-storefront-url-template="{{ $storefrontTemplate }}"
    data-active-tab="{{ $activeTab }}"
>
    <div class="store-config-summary">
        <article class="store-config-stat">
            <span class="store-config-stat-label"><i class="bi bi-shop me-1"></i>Sucursales</span>
            <strong class="js-store-stat-branches">{{ $branches->count() }}</strong>
            <small>Total de sucursales disponibles para tienda online.</small>
        </article>
        <article class="store-config-stat">
            <span class="store-config-stat-label"><i class="bi bi-qr-code me-1"></i>Con tienda activa</span>
            <strong class="js-store-stat-enabled">{{ $enabledBranches }}</strong>
            <small>Sucursales con slug y tienda publica habilitada.</small>
        </article>
        <article class="store-config-stat">
            <span class="store-config-stat-label"><i class="bi bi-hourglass-split me-1"></i>TTL carrito</span>
            <strong><span class="js-store-stat-ttl">{{ $ttl }}</span> min</strong>
            <small>Tiempo global para expirar carritos web y liberar reservas.</small>
        </article>
        <article class="store-config-stat">
            <span class="store-config-stat-label"><i class="bi bi-toggle-on me-1"></i>Estado global</span>
            <strong class="js-store-stat-global">{{ $active ? 'Activa' : 'Inactiva' }}</strong>
            <small>Control general de publicacion de tienda online.</small>
        </article>
    </div>

    <div class="store-config-tabs" role="tablist" aria-label="Secciones de tienda online">
        <button
            type="button"
            class="btn page-btn-soft js-store-tab {{ $activeTab === 'tienda' ? 'is-active' : '' }}"
            data-target="tienda"
            aria-selected="{{ $activeTab === 'tienda' ? 'true' : 'false' }}"
        >
            <i class="bi bi-shop me-1"></i>
            Tienda online
        </button>
        <button
            type="button"
            class="btn page-btn-soft js-store-tab {{ $activeTab === 'qr' ? 'is-active' : '' }}"
            data-target="qr"
            aria-selected="{{ $activeTab === 'qr' ? 'true' : 'false' }}"
        >
            <i class="bi bi-qr-code me-1"></i>
            Plantilla QR
        </button>
    </div>

    <div class="store-config-shell">
        <div class="store-config-main js-store-tab-panel" data-panel="tienda" @if ($activeTab !== 'tienda') hidden @endif>
            <form class="store-config-card js-store-global-form" novalidate>
                <div class="store-config-card-head">
                    <div>
                        <p class="store-config-card-kicker mb-1">Global</p>
                        <h2 class="store-config-card-title mb-0">Configuracion principal</h2>
                    </div>
                    <button type="submit" class="btn page-btn-primary js-store-save-global">
                        <i class="bi bi-save me-1"></i>
                        Guardar tienda online
                    </button>
                </div>
                <div class="store-config-grid">
                    <label class="store-config-switch-card">
                        <span class="store-config-switch-head">
                            <i class="bi bi-broadcast"></i>
                            <span>Tienda online activa</span>
                        </span>
                        <span class="store-config-switch-help">Si esta apagada, ninguna sucursal podra abrir la tienda publica aunque tenga slug configurado.</span>
                        <span class="form-check form-switch mb-0">
                            <input class="form-check-input js-store-global-active" type="checkbox" role="switch" @checked($active)>
                        </span>
                    </label>
                    <div class="store-config-field">
                        <label class="form-label" for="store_cart_ttl">TTL carrito (minutos)</label>
                        <input
                            id="store_cart_ttl"
                            type="number"
                            min="5"
                            max="240"
                            step="1"
                            class="form-control js-store-global-ttl"
                            value="{{ $ttl }}"
                            data-no-auto-clear
                        >
                        <small class="form-text-help">Rango recomendado: 10 a 60 minutos para evitar capturas largas de stock.</small>
                    </div>
                    <div class="store-config-field">
                        <label class="form-label" for="store_message_box">Mensaje para cliente</label>
                        <textarea id="store_message_box" rows="2" maxlength="255" class="form-control js-store-global-message">{{ $message }}</textarea>
                        <small class="form-text-help">Texto mostrado al guardar carrito: indica como el cliente debe identificarse en caja.</small>
                    </div>
                    <div class="store-config-field">
                        <label class="form-label" for="store_public_base_url">URL base publica (opcional)</label>
                        <input
                            id="store_public_base_url"
                            type="url"
                            maxlength="255"
                            class="form-control js-store-global-public-base"
                            value="{{ (string) ($config['url_publica_base'] ?? '') }}"
                            placeholder="https://tu-host-o-tailnet"
                        >
                        <small class="form-text-help">Si la defines, el QR usara esta base en lugar de localhost.</small>
                    </div>
                </div>
            </form>

            <section class="store-config-card">
                <div class="store-config-card-head">
                    <div>
                        <p class="store-config-card-kicker mb-1">Sucursales</p>
                        <h2 class="store-config-card-title mb-0">Slugs y publicacion por sucursal</h2>
                    </div>
                </div>
                <div class="input-group mb-3">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="search" class="form-control js-store-branch-search" placeholder="Buscar sucursal por codigo, nombre o slug...">
                </div>
                <div class="store-branch-list js-store-branch-list">
                    <div class="ventas-pos-empty">Cargando sucursales...</div>
                </div>
            </section>
        </div>

        <aside class="store-config-side js-store-tab-panel" data-panel="qr" @if ($activeTab !== 'qr') hidden @endif>
            <form class="store-config-card js-store-template-form" novalidate>
                <div class="store-config-card-head">
                    <div>
                        <p class="store-config-card-kicker mb-1">QR</p>
                        <h2 class="store-config-card-title mb-0">Plantilla poster sucursal</h2>
                    </div>
                    <button type="submit" class="btn page-btn-primary js-store-save-template">
                        <i class="bi bi-save me-1"></i>
                        Guardar plantilla
                    </button>
                </div>
                <div class="store-config-grid">
                    <div class="store-config-field">
                        <label class="form-label" for="store_template_title">Titulo</label>
                        <input id="store_template_title" type="text" maxlength="120" class="form-control js-store-template-title" value="{{ (string) ($qrTemplate['titulo'] ?? 'Escanea y compra') }}">
                    </div>
                    <div class="store-config-field">
                        <label class="form-label" for="store_template_subtitle">Subtitulo</label>
                        <input id="store_template_subtitle" type="text" maxlength="180" class="form-control js-store-template-subtitle" value="{{ (string) ($qrTemplate['subtitulo'] ?? 'Arma tu carrito desde tu movil') }}">
                    </div>
                    <label class="store-config-switch-card">
                        <span class="store-config-switch-head">
                            <i class="bi bi-image"></i>
                            <span>Mostrar logo empresa</span>
                        </span>
                        <span class="store-config-switch-help">La mascota del sistema siempre se muestra. El logo de empresa es opcional.</span>
                        <span class="form-check form-switch mb-0">
                            <input
                                class="form-check-input js-store-template-show-logo"
                                type="checkbox"
                                role="switch"
                                @checked((bool) ($qrTemplate['mostrar_logo_empresa'] ?? true))
                            >
                        </span>
                    </label>
                    <label class="store-config-switch-card">
                        <span class="store-config-switch-head">
                            <i class="bi bi-share"></i>
                            <span>Mostrar redes sociales</span>
                        </span>
                        <span class="store-config-switch-help">Muestra TikTok, WhatsApp, Instagram y Facebook con mini QR en el cartel (si existen en empresa).</span>
                        <span class="form-check form-switch mb-0">
                            <input
                                class="form-check-input js-store-template-show-socials"
                                type="checkbox"
                                role="switch"
                                @checked((bool) ($qrTemplate['mostrar_redes_sociales'] ?? true))
                            >
                        </span>
                    </label>
                    <div class="store-config-field">
                        <label class="form-label" for="store_template_canvas_width">Ancho lienzo (px)</label>
                        <input
                            id="store_template_canvas_width"
                            type="number"
                            min="600"
                            max="2000"
                            step="1"
                            class="form-control js-store-template-canvas-width"
                            value="{{ (int) data_get($qrTemplate, 'editor_layout.canvas.width', 1100) }}"
                            data-no-auto-clear
                        >
                        <small class="form-text-help">Recomendado media carta: 1100 px.</small>
                    </div>
                    <div class="store-config-field">
                        <label class="form-label" for="store_template_canvas_height">Alto lienzo (px)</label>
                        <input
                            id="store_template_canvas_height"
                            type="number"
                            min="900"
                            max="2600"
                            step="1"
                            class="form-control js-store-template-canvas-height"
                            value="{{ (int) data_get($qrTemplate, 'editor_layout.canvas.height', 1700) }}"
                            data-no-auto-clear
                        >
                        <small class="form-text-help">Recomendado media carta: 1700 px.</small>
                    </div>
                    <div class="store-config-field">
                        <small class="form-text-help">
                            Tamano del logo, QR y estilo de texto ahora se ajustan desde <strong>Seleccion</strong> en el editor.
                        </small>
                    </div>
                </div>
            </form>

            <section class="store-config-card">
                <div class="store-config-card-head is-tight">
                    <div>
                        <p class="store-config-card-kicker mb-1">Editor visual</p>
                        <h3 class="store-config-subtitle mb-0">Disena el poster con mouse</h3>
                    </div>
                </div>
                <div class="store-layout-builder js-store-layout-builder">
                    <aside class="store-layout-palette">
                        <p class="store-layout-section-title mb-2">Elementos</p>
                        <div class="store-layout-palette-list">
                            <button type="button" class="store-layout-palette-item js-layout-palette-item" draggable="true" data-layout-item="mascota">
                                <i class="bi bi-person-bounding-box"></i>
                                Mascota
                            </button>
                            <button type="button" class="store-layout-palette-item js-layout-palette-item" draggable="true" data-layout-item="qr_tienda">
                                <i class="bi bi-qr-code"></i>
                                QR tienda
                            </button>
                            <button type="button" class="store-layout-palette-item js-layout-palette-item" draggable="true" data-layout-item="logo_empresa">
                                <i class="bi bi-image"></i>
                                Logo empresa
                            </button>
                            <button type="button" class="store-layout-palette-item js-layout-palette-item" draggable="true" data-layout-item="titulo">
                                <i class="bi bi-type-h1"></i>
                                Titulo
                            </button>
                            <button type="button" class="store-layout-palette-item js-layout-palette-item" draggable="true" data-layout-item="subtitulo">
                                <i class="bi bi-type"></i>
                                Subtitulo
                            </button>
                            <button type="button" class="store-layout-palette-item js-layout-palette-item" draggable="true" data-layout-item="texto_libre">
                                <i class="bi bi-fonts"></i>
                                Texto libre
                            </button>
                            <button type="button" class="store-layout-palette-item js-layout-palette-item" draggable="true" data-layout-item="imagen_libre">
                                <i class="bi bi-file-image"></i>
                                Imagen libre
                            </button>
                            <button type="button" class="store-layout-palette-item js-layout-palette-item" draggable="true" data-layout-item="social_instagram">
                                <i class="bi bi-instagram"></i>
                                QR Instagram
                            </button>
                            <button type="button" class="store-layout-palette-item js-layout-palette-item" draggable="true" data-layout-item="social_facebook">
                                <i class="bi bi-facebook"></i>
                                QR Facebook
                            </button>
                            <button type="button" class="store-layout-palette-item js-layout-palette-item" draggable="true" data-layout-item="social_tiktok">
                                <i class="bi bi-tiktok"></i>
                                QR TikTok
                            </button>
                            <button type="button" class="store-layout-palette-item js-layout-palette-item" draggable="true" data-layout-item="social_whatsapp">
                                <i class="bi bi-whatsapp"></i>
                                QR WhatsApp
                            </button>
                        </div>
                        <small class="store-layout-hint">Arrastra cualquier elemento al lienzo. Puedes superponer capas y ajustar tamano libremente.</small>
                    </aside>

                    <div class="store-layout-workbench">
                        <div class="store-layout-canvas-shell">
                            <div class="store-layout-canvas js-store-layout-canvas" aria-label="Lienzo de poster"></div>
                        </div>
                        <small class="store-layout-hint">Tip: clic para seleccionar, arrastra para mover y usa la esquina inferior derecha para redimensionar.</small>
                    </div>

                    <aside class="store-layout-inspector">
                        <p class="store-layout-section-title mb-2">Seleccion</p>
                        <div class="store-layout-empty js-store-layout-empty">Selecciona un elemento del lienzo para editarlo.</div>
                        <div class="store-layout-inspector-body js-store-layout-inspector" hidden>
                            <div class="store-layout-field-grid">
                                <label class="form-label mb-0" for="layout_x">X</label>
                                <input id="layout_x" type="number" step="0.1" min="0" max="100" class="form-control form-control-sm js-layout-field-x" data-no-auto-clear>
                                <label class="form-label mb-0" for="layout_y">Y</label>
                                <input id="layout_y" type="number" step="0.1" min="0" max="100" class="form-control form-control-sm js-layout-field-y" data-no-auto-clear>
                                <label class="form-label mb-0" for="layout_w">Ancho</label>
                                <input id="layout_w" type="number" step="0.1" min="1" max="100" class="form-control form-control-sm js-layout-field-w" data-no-auto-clear>
                                <label class="form-label mb-0" for="layout_h">Alto</label>
                                <input id="layout_h" type="number" step="0.1" min="1" max="100" class="form-control form-control-sm js-layout-field-h" data-no-auto-clear>
                                <label class="form-label mb-0" for="layout_z">Capa</label>
                                <input id="layout_z" type="number" step="1" min="1" max="999" class="form-control form-control-sm js-layout-field-z" data-no-auto-clear>
                            </div>
                            <div class="store-layout-field-grid js-layout-text-controls" hidden>
                                <label class="form-label mb-0" for="layout_font">Tamano texto (px)</label>
                                <input id="layout_font" type="number" step="1" min="10" max="120" class="form-control form-control-sm js-layout-field-font" data-no-auto-clear>
                                <label class="form-label mb-0" for="layout_font_family">Tipografia</label>
                                <select id="layout_font_family" class="form-select form-select-sm js-layout-field-font-family">
                                    <option value="calibri">Calibri</option>
                                    <option value="arial">Arial</option>
                                    <option value="times_new_roman">Times New Roman</option>
                                    <option value="cambria">Cambria</option>
                                    <option value="georgia">Georgia</option>
                                    <option value="verdana">Verdana</option>
                                    <option value="tahoma">Tahoma</option>
                                    <option value="trebuchet_ms">Trebuchet MS</option>
                                    <option value="courier_new">Courier New</option>
                                    <option value="consolas">Consolas</option>
                                    <option value="garamond">Garamond</option>
                                </select>
                                <label class="form-label mb-0" for="layout_text_color">Color texto</label>
                                <input id="layout_text_color" type="color" class="form-control form-control-sm form-control-color js-layout-field-color" value="#1f3e67">
                                <label class="form-label mb-0" for="layout_align">Alinear</label>
                                <select id="layout_align" class="form-select form-select-sm js-layout-field-align">
                                    <option value="left">Izquierda</option>
                                    <option value="center">Centro</option>
                                    <option value="right">Derecha</option>
                                </select>
                            </div>
                            <div class="store-layout-field-grid js-layout-custom-text-controls" hidden>
                                <label class="form-label mb-0" for="layout_text_value">Texto</label>
                                <textarea id="layout_text_value" rows="3" maxlength="600" class="form-control form-control-sm js-layout-field-text-value"></textarea>
                            </div>
                            <div class="store-layout-field-grid js-layout-custom-image-controls" hidden>
                                <label class="form-label mb-0">Imagen</label>
                                <button type="button" class="btn page-btn-soft btn-sm js-layout-image-replace">
                                    <i class="bi bi-image me-1"></i>
                                    Cambiar imagen
                                </button>
                            </div>
                            <div class="store-layout-btns">
                                <button type="button" class="btn page-btn-soft btn-sm js-layout-layer-front"><i class="bi bi-front"></i> Delante</button>
                                <button type="button" class="btn page-btn-soft btn-sm js-layout-layer-back"><i class="bi bi-back"></i> Detras</button>
                                <button type="button" class="btn page-btn-soft btn-sm js-layout-layer-up"><i class="bi bi-arrow-up"></i> Subir</button>
                                <button type="button" class="btn page-btn-soft btn-sm js-layout-layer-down"><i class="bi bi-arrow-down"></i> Bajar</button>
                                <button type="button" class="btn btn-danger btn-sm js-layout-delete"><i class="bi bi-trash"></i> Quitar</button>
                            </div>
                        </div>
                    </aside>
                </div>
                <div class="store-config-field mt-3">
                    <label class="form-label" for="store_poster_branch">Sucursal para poster</label>
                    <select id="store_poster_branch" class="form-select js-store-poster-branch">
                        <option value="">Selecciona una sucursal</option>
                    </select>
                </div>
                <div class="d-grid gap-2 mt-3">
                    <button type="button" class="btn page-btn-soft js-store-poster-download">
                        <i class="bi bi-filetype-png me-1"></i>
                        Descargar poster PNG
                    </button>
                </div>
            </section>
        </aside>
    </div>
    <input type="file" class="js-layout-image-picker d-none" accept="image/*">
</section>

<script type="application/json" id="tienda-online-config-bootstrap">
{!! json_encode([
    'config' => $config,
    'branches' => $branches->values()->all(),
    'mascotDataUri' => $mascotDataUri,
    'companyLogoUrl' => $companyLogoUrl,
    'companySocialProfiles' => $companySocialProfiles ?? [],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
</script>
@endsection
