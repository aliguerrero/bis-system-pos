<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Tienda online | {{ $branch['nombre'] ?? 'Sucursal' }}</title>
    <link rel="preconnect" href="https://cdn.jsdelivr.net">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @php
        $hasViteManifest = file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot'));
    @endphp
    @if ($hasViteManifest)
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        @php
            $cssFallbackFiles = glob(public_path('build/assets/app-*.css')) ?: [];
            usort($cssFallbackFiles, static fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));
            $cssFallback = $cssFallbackFiles[0] ?? null;

            $jsFallbackFiles = glob(public_path('build/assets/app-*.js')) ?: [];
            usort($jsFallbackFiles, static fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));
            $jsFallback = $jsFallbackFiles[0] ?? null;
        @endphp
        @if (!empty($cssFallback))
            <link rel="stylesheet" href="{{ asset('build/assets/' . basename((string) $cssFallback)) }}">
        @endif
        @if (!empty($jsFallback))
            <script type="module" src="{{ asset('build/assets/' . basename((string) $jsFallback)) }}"></script>
        @endif
    @endif
</head>
<body class="tienda-public-body">
@php
    $branchName = trim((string) ($branch['nombre'] ?? 'Sucursal'));
    $branchSlug = trim((string) ($branch['tienda_online_slug'] ?? ''));
    $message = trim((string) ($config['mensaje_caja'] ?? 'Pase por caja con su nombre o cedula para cancelar.'));
    $storeLogoPath = public_path('assets/images/tienda/carrito.png');
    $hasStoreLogo = file_exists($storeLogoPath);
    $storeLogoUrl = $hasStoreLogo ? asset('assets/images/tienda/carrito.png') : '';
@endphp
<section
    id="tienda-public-app"
    class="tienda-public-page"
    data-catalog-url="{{ $apiUrls['catalog'] ?? '' }}"
    data-sync-url="{{ $apiUrls['sync'] ?? '' }}"
    data-save-url="{{ $apiUrls['save'] ?? '' }}"
    data-status-url="{{ $apiUrls['status'] ?? '' }}"
    data-branch-slug="{{ $branchSlug }}"
>
    <div class="tienda-public-topbar">
        <header class="tienda-public-header">
            <div class="tienda-public-header-brand">
                @if($hasStoreLogo)
                    <img
                        src="{{ $storeLogoUrl }}"
                        alt="Logo tienda"
                        class="tienda-public-store-logo"
                        loading="lazy"
                        width="56"
                        height="56"
                    >
                @else
                    <span class="tienda-public-store-logo-fallback"><i class="bi bi-cart3"></i></span>
                @endif
                <div>
                    <h1 class="tienda-public-title mb-0">Tienda online</h1>
                </div>
            </div>
            <button type="button" class="btn page-btn-primary tienda-public-cart-btn js-store-cart-toggle" aria-label="Ver carrito" title="Ver carrito">
                <i class="bi bi-cart3"></i>
                <span class="tienda-public-cart-count js-store-cart-count">0</span>
            </button>
        </header>

        <div class="tienda-public-toolbar">
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="search" class="form-control js-store-search" placeholder="Buscar producto o codigo...">
                <button type="button" class="btn page-btn-soft js-store-scanner-open" title="Escanear codigo" aria-label="Escanear codigo">
                    <i class="bi bi-upc-scan"></i>
                </button>
            </div>
            <select class="form-select js-store-category">
                <option value="">Todas las categorias</option>
            </select>
        </div>
    </div>

    <main class="tienda-public-products js-store-products">
        <div class="ventas-pos-empty">Cargando catalogo...</div>
    </main>

    <section class="tienda-public-scanner-modal js-store-scanner-modal" hidden>
        <div class="tienda-public-scanner-wrap js-store-scanner-wrap">
            <video class="js-store-scanner-video" autoplay muted playsinline></video>
            <div class="tienda-public-scanner-overlay">
                <div class="tienda-public-scanner-head">
                    <button type="button" class="btn page-btn-soft btn-icon-only js-store-scanner-close" title="Cerrar scanner" aria-label="Cerrar scanner" hidden>
                        <i class="bi bi-x-lg"></i>
                    </button>
                    <button type="button" class="btn page-btn-primary btn-icon-only tienda-public-scanner-cart-btn js-store-scanner-cart" title="Ver carrito" aria-label="Ver carrito">
                        <i class="bi bi-cart3"></i>
                        <span class="tienda-public-cart-count js-store-scanner-cart-count">0</span>
                    </button>
                </div>
                <p class="tienda-public-scanner-status js-store-scanner-status mb-0">
                    Escanea un codigo para consultar precio.
                </p>
            </div>
            <div class="tienda-public-scan-result js-store-scan-result">
                <p class="tienda-public-scan-name js-store-scan-name mb-1">Aun no se ha escaneado un producto.</p>
                <div class="tienda-public-scan-prices">
                    <span>Bs <strong class="js-store-scan-ves">0,00</strong></span>
                    <span>USD <strong class="js-store-scan-usd">0,00</strong></span>
                </div>
                <div class="tienda-public-scan-actions">
                    <label class="tienda-public-scan-qty-wrap" for="store_scan_qty">
                        <span>Cantidad</span>
                        <input
                            id="store_scan_qty"
                            type="number"
                            min="0.001"
                            step="0.001"
                            value="1"
                            class="form-control form-control-sm js-store-scan-qty"
                            data-no-auto-clear
                        >
                    </label>
                    <button type="button" class="btn page-btn-primary btn-sm js-store-scan-add">
                        <i class="bi bi-plus-circle me-1"></i>
                        Agregar
                    </button>
                </div>
                <div class="tienda-public-scan-totals">
                    <span>Total Bs <strong class="js-store-scan-total-ves">0,00</strong></span>
                    <span>Total USD <strong class="js-store-scan-total-usd">0,00</strong></span>
                </div>
                <small class="tienda-public-scan-timer js-store-scan-timer">Se limpia en 10s</small>
                <small class="tienda-public-scan-code js-store-scan-code">Codigo: -</small>
            </div>
        </div>
    </section>

    <aside class="tienda-public-cart js-store-cart" hidden>
        <div class="tienda-public-cart-head">
            <h2 class="mb-0">Tu carrito</h2>
            <button type="button" class="btn page-btn-soft btn-icon-only js-store-cart-close" aria-label="Cerrar carrito">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="tienda-public-cart-list js-store-cart-list">
            <div class="ventas-pos-empty">Aun no agregaste productos.</div>
        </div>

        <div class="tienda-public-cart-total">
            <div class="tienda-public-cart-total-row">
                <span>Total Bs</span>
                <strong>Bs <span class="js-store-cart-total">0,00</span></strong>
            </div>
            <div class="tienda-public-cart-total-row">
                <span>Total USD</span>
                <strong>USD <span class="js-store-cart-total-usd">0,00</span></strong>
            </div>
        </div>

        <div class="tienda-public-save-box">
            <p class="tienda-public-save-help mb-2">Para guardar, indica nombre y cedula. En caja te buscaran por esos datos.</p>
            <label class="form-label" for="store_customer_document">Cedula</label>
            <input id="store_customer_document" type="text" maxlength="40" class="form-control js-store-customer-document" placeholder="Ej: V-12345678">
            <label class="form-label mt-2" for="store_customer_name">Nombre</label>
            <input id="store_customer_name" type="text" maxlength="180" class="form-control js-store-customer-name" placeholder="Nombre completo">
            <button type="button" class="btn page-btn-primary w-100 mt-3 js-store-save-cart">
                <i class="bi bi-check2-circle me-1"></i>
                Guardar carrito
            </button>
            <p class="tienda-public-message js-store-message mb-0 mt-2"></p>
        </div>
    </aside>
</section>

<script type="application/json" id="tienda-public-bootstrap">
{!! json_encode([
    'branch' => $branch,
    'config' => [
        'mensaje_caja' => $message,
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
</script>
</body>
</html>
