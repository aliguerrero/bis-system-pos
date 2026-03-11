<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'BIS Laravel') }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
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
@php
    $flash = session('flash', []);
    $user = auth()->user();
    $headerEquipoNombre = null;
    if ($user !== null) {
        try {
            $equipoHeader = app(\App\Support\PosEquipoRegistry::class)->resolve(request());
            if (is_array($equipoHeader)) {
                $equipoNombre = trim((string) ($equipoHeader['nombre'] ?? ''));
                $equipoCodigo = trim((string) ($equipoHeader['codigo'] ?? ''));
                if ($equipoNombre !== '') {
                    $headerEquipoNombre = $equipoNombre;
                } elseif ($equipoCodigo !== '') {
                    $headerEquipoNombre = $equipoCodigo;
                }
                if ($headerEquipoNombre !== null) {
                    $headerEquipoNombre = \Illuminate\Support\Str::limit($headerEquipoNombre, 34, '...');
                }
            }
        } catch (\Throwable) {
            $headerEquipoNombre = null;
        }
    }
    $isPosRoute = request()->routeIs('ventas.panel.index');
    $isRemoteReaderMobile = request()->routeIs('inventario.lector-remoto.index') && request()->boolean('movil');
    $quickRatesReadOnly = $isPosRoute;
    $menuSections = [
        [
            'title' => 'Dashboards',
            'items' => [
                ['label' => 'Analytics', 'icon' => 'bi-speedometer2', 'route' => 'dashboard'],
            ],
        ],
        [
            'title' => 'Comercial',
            'items' => [
                [
                    'label' => 'Ventas',
                    'icon' => 'bi-receipt-cutoff',
                    'active' => ['ventas.*'],
                    'default_open' => true,
                    'children' => [
                        ['label' => 'Panel ventas', 'icon' => 'bi-grid-3x3-gap', 'route' => 'ventas.panel.index', 'active' => ['ventas.panel.*']],
                        ['label' => 'Administracion POS', 'icon' => 'bi-kanban', 'route' => 'ventas.admin.index', 'active' => ['ventas.admin.*']],
                        ['label' => 'Documentos fiscales', 'icon' => 'bi-file-earmark-text', 'route' => 'ventas.documentos.index', 'active' => ['ventas.documentos.*']],
                        ['label' => 'Cobros y pagos', 'icon' => 'bi-cash-stack', 'route' => 'ventas.pagos.index', 'active' => ['ventas.pagos.*']],
                        ['label' => 'Historial cierre Z', 'icon' => 'bi-safe2', 'route' => 'ventas.cierre-z.index', 'active' => ['ventas.cierre-z.*']],
                        ['label' => 'Notas C/D', 'icon' => 'bi-journal-check', 'route' => 'ventas.notas.index', 'active' => ['ventas.notas.*']],
                        ['label' => 'Movimientos IGTF', 'icon' => 'bi-percent', 'route' => 'ventas.igtf.index', 'active' => ['ventas.igtf.*']],
                    ],
                ],
                [
                    'label' => 'Inventario',
                    'icon' => 'bi-box-seam',
                    'children' => [
                        ['label' => 'Productos', 'icon' => 'bi-upc-scan', 'route' => 'productos.index', 'active' => ['productos.*']],
                        ['label' => 'Proveedores', 'icon' => 'bi-truck', 'route' => 'inventario.proveedores.index', 'active' => ['inventario.proveedores.*']],
                        ['label' => 'Lector movil remoto', 'icon' => 'bi-phone', 'route' => 'inventario.lector-remoto.index', 'active' => ['inventario.lector-remoto.*']],
                        ['label' => 'Componentes', 'icon' => 'bi-diagram-3', 'route' => 'inventario.componentes.index', 'active' => ['inventario.componentes.*']],
                        ['label' => 'Stock por almacen', 'icon' => 'bi-boxes', 'route' => 'inventario.stock.index', 'active' => ['inventario.stock.*']],
                        ['label' => 'Movimientos', 'icon' => 'bi-arrow-left-right', 'route' => 'inventario.movimientos.index', 'active' => ['inventario.movimientos.*']],
                        ['label' => 'Transferencias', 'icon' => 'bi-truck', 'route' => 'inventario.transferencias.index', 'active' => ['inventario.transferencias.*']],
                    ],
                ],
                [
                    'label' => 'Clientes',
                    'icon' => 'bi-people',
                    'children' => [
                        ['label' => 'Panel clientes', 'icon' => 'bi-person-vcard', 'route' => 'clientes.maestro.index', 'active' => ['clientes.maestro.*']],
                        ['label' => 'Ventas por cliente', 'icon' => 'bi-receipt-cutoff', 'route' => 'clientes.ventas.index', 'active' => ['clientes.ventas.*']],
                        ['label' => 'Pagos', 'icon' => 'bi-cash-stack', 'route' => 'clientes.pagos.index', 'active' => ['clientes.pagos.*']],
                        ['label' => 'Documentos por cliente', 'icon' => 'bi-file-earmark-text', 'route' => 'clientes.documentos.index', 'active' => ['clientes.documentos.*']],
                        ['label' => 'Notas por cliente', 'icon' => 'bi-journal-check', 'route' => 'clientes.notas.index', 'active' => ['clientes.notas.*']],
                    ],
                ],
                ['label' => 'Servicios', 'icon' => 'bi-briefcase', 'route' => 'servicios.index', 'active' => ['servicios.*']],
                [
                    'label' => 'Seguridad',
                    'icon' => 'bi-shield-lock',
                    'active' => ['seguridad.*'],
                    'children' => [
                        ['label' => 'Usuarios', 'icon' => 'bi-person-gear', 'route' => 'seguridad.usuarios.index', 'active' => ['seguridad.usuarios.*']],
                        ['label' => 'Roles', 'icon' => 'bi-person-badge', 'route' => 'seguridad.roles.index', 'active' => ['seguridad.roles.*']],
                        ['label' => 'Auditoria', 'icon' => 'bi-journal-text', 'route' => 'seguridad.auditoria.index', 'active' => ['seguridad.auditoria.*']],
                        ['label' => 'Monitoreo equipos', 'icon' => 'bi-display', 'route' => 'inventario.equipos-monitor.index', 'active' => ['inventario.equipos-monitor.*']],
                        ['label' => 'Intentos de acceso', 'icon' => 'bi-shield-exclamation', 'route' => 'seguridad.throttle.index', 'active' => ['seguridad.throttle.*']],
                    ],
                ],
                [
                    'label' => 'Reportes',
                    'icon' => 'bi-bar-chart-line',
                    'active' => ['reportes.*'],
                    'children' => [
                        ['label' => 'Reporte ventas', 'icon' => 'bi-graph-up-arrow', 'route' => 'reportes.ventas.index', 'active' => ['reportes.ventas.*']],
                        ['label' => 'Reporte inventario', 'icon' => 'bi-boxes', 'route' => 'reportes.inventario.index', 'active' => ['reportes.inventario.*']],
                        ['label' => 'Reporte finanzas', 'icon' => 'bi-currency-exchange', 'route' => 'reportes.finanzas.index', 'active' => ['reportes.finanzas.*']],
                    ],
                ],
                [
                    'label' => 'Tienda',
                    'icon' => 'bi-shop',
                    'active' => ['config.tienda-online.*'],
                    'children' => [
                        [
                            'label' => 'Tienda online',
                            'icon' => 'bi-phone',
                            'route' => 'config.tienda-online.index',
                            'route_params' => ['tab' => 'tienda'],
                            'active' => ['config.tienda-online.*'],
                        ],
                        [
                            'label' => 'Plantilla QR',
                            'icon' => 'bi-qr-code',
                            'route' => 'config.tienda-online.index',
                            'route_params' => ['tab' => 'qr'],
                            'active' => ['config.tienda-online.*'],
                        ],
                    ],
                ],
                [
                    'label' => 'Configuracion',
                    'icon' => 'bi-sliders2',
                    'active' => ['config.maestras.*', 'config.tickets.*', 'config.cash-close-tickets.*', 'config.printers.*'],
                    'children' => [
                        ['label' => 'Tablas maestras', 'icon' => 'bi-table', 'route' => 'config.maestras.index', 'active' => ['config.maestras.*']],
                        ['label' => 'Tickets termicos', 'icon' => 'bi-printer', 'route' => 'config.tickets.index', 'active' => ['config.tickets.*']],
                        ['label' => 'Tickets cierre caja', 'icon' => 'bi-safe2', 'route' => 'config.cash-close-tickets.index', 'active' => ['config.cash-close-tickets.*']],
                        ['label' => 'Impresoras equipos', 'icon' => 'bi-usb-plug', 'route' => 'config.printers.index', 'active' => ['config.printers.*']],
                    ],
                ],
            ],
        ],
    ];
    $isMenuItemActive = static function (array $item): bool {
        $patterns = [];
        if (isset($item['active']) && is_array($item['active'])) {
            $patterns = $item['active'];
        }
        if (isset($item['route']) && is_string($item['route'])) {
            $patterns[] = $item['route'];
        }

        foreach ($patterns as $pattern) {
            if (is_string($pattern) && request()->routeIs($pattern)) {
                return true;
            }
        }

        return false;
    };
@endphp
<body
    class="app-body {{ $isPosRoute ? 'app-body-pos' : '' }} {{ $isRemoteReaderMobile ? 'app-body-remote-mobile' : '' }}"
    data-flash-type="{{ $flash['type'] ?? '' }}"
    data-flash-title="{{ $flash['title'] ?? '' }}"
    data-flash-message="{{ $flash['message'] ?? '' }}"
    data-flash-mode="{{ $flash['mode'] ?? 'toast' }}"
    data-rates-quick-url="{{ route('util.tasas.quick') }}"
    data-rates-quick-auto-url="{{ route('util.tasas.quick.auto') }}"
    data-rates-quick-manual-url="{{ route('util.tasas.quick.manual') }}"
    data-rates-quick-readonly="{{ $quickRatesReadOnly ? '1' : '0' }}"
    data-remote-events-url="{{ route('inventario.lector-remoto.desktop.eventos') }}"
>
    <div class="app-layout">
        <aside class="app-sidebar d-none d-lg-flex flex-column">
            <div class="sidebar-brand">
                <img class="brand-logo" src="{{ asset('assets/images/logo_bis.png') }}" alt="Logo BIS">
            </div>

            <nav class="sidebar-nav flex-grow-1">
                @foreach ($menuSections as $sectionIndex => $section)
                    <p class="nav-section-title">{{ $section['title'] }}</p>
                    @foreach ($section['items'] as $itemIndex => $item)
                        @php
                            $children = isset($item['children']) && is_array($item['children']) ? $item['children'] : [];
                            $hasChildren = $children !== [];
                            $childActive = false;
                            foreach ($children as $child) {
                                if ($isMenuItemActive($child)) {
                                    $childActive = true;
                                    break;
                                }
                            }
                            $isActive = $isMenuItemActive($item) || $childActive;
                            $itemRoute = isset($item['route']) && is_string($item['route']) ? $item['route'] : null;
                            $itemRouteParams = isset($item['route_params']) && is_array($item['route_params']) ? $item['route_params'] : [];
                            $isRoute = $itemRoute !== null;
                            $itemUrl = isset($item['url']) && is_string($item['url']) ? $item['url'] : null;
                            $collapseId = 'sidebar-menu-' . $sectionIndex . '-' . $itemIndex;
                            $defaultOpen = isset($item['default_open']) && (bool) $item['default_open'];
                            $isExpanded = $isActive || $defaultOpen;
                        @endphp
                        @if ($hasChildren)
                            <button
                                class="nav-link-item nav-link-group {{ $isActive ? 'is-active' : '' }}"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#{{ $collapseId }}"
                                aria-expanded="{{ $isExpanded ? 'true' : 'false' }}"
                                aria-controls="{{ $collapseId }}"
                            >
                                <span class="nav-item-main">
                                    <i class="bi {{ $item['icon'] ?? 'bi-circle' }}" aria-hidden="true"></i>
                                    <span>{{ $item['label'] }}</span>
                                </span>
                                <span class="nav-item-end">
                                    @if (isset($item['badge']))
                                        <span class="nav-item-badge">{{ $item['badge'] }}</span>
                                    @endif
                                    <i class="bi bi-chevron-right nav-group-chevron" aria-hidden="true"></i>
                                </span>
                            </button>
                            <div id="{{ $collapseId }}" class="collapse nav-submenu-wrap {{ $isExpanded ? 'show' : '' }}">
                                <div class="nav-submenu">
                                    @foreach ($children as $child)
                                        @php
                                            $childRoute = isset($child['route']) ? $child['route'] : null;
                                            $childRouteParams = isset($child['route_params']) && is_array($child['route_params']) ? $child['route_params'] : [];
                                            $childIsRoute = is_string($childRoute);
                                            $childIsActive = $isMenuItemActive($child);
                                            $childUrl = isset($child['url']) && is_string($child['url']) ? $child['url'] : null;
                                            $childIsNavigable = $childUrl !== null || $childIsRoute;
                                        @endphp
                                        <a
                                            href="{{ $childUrl !== null ? $childUrl : ($childIsRoute ? route($childRoute, $childRouteParams) : '#') }}"
                                            class="nav-submenu-link {{ $childIsActive ? 'is-active' : '' }} {{ $childIsNavigable ? '' : 'is-placeholder' }}"
                                            @if (! $childIsNavigable) aria-disabled="true" @endif
                                        >
                                            <span class="nav-item-main">
                                                <i class="bi {{ $child['icon'] ?? 'bi-circle' }}" aria-hidden="true"></i>
                                                <span>{{ $child['label'] }}</span>
                                            </span>
                                            @if (isset($child['badge']))
                                                <span class="nav-item-badge">{{ $child['badge'] }}</span>
                                            @endif
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <a
                                href="{{ $itemUrl !== null ? $itemUrl : ($isRoute ? route($itemRoute, $itemRouteParams) : '#') }}"
                                class="nav-link-item {{ $isActive ? 'is-active' : '' }} {{ ($itemUrl !== null || $isRoute) ? '' : 'is-placeholder' }}"
                                @if ($itemUrl === null && ! $isRoute) aria-disabled="true" @endif
                            >
                                <span class="nav-item-main">
                                    <i class="bi {{ $item['icon'] ?? 'bi-circle' }}" aria-hidden="true"></i>
                                    <span>{{ $item['label'] }}</span>
                                </span>
                                @if (isset($item['badge']))
                                    <span class="nav-item-badge">{{ $item['badge'] }}</span>
                                @endif
                            </a>
                        @endif
                    @endforeach
                @endforeach
            </nav>

            <div class="sidebar-user">
                <div class="sidebar-avatar">{{ strtoupper(substr((string) $user->name, 0, 1)) }}</div>
                <div class="sidebar-user-meta">
                    <p class="mb-0 sidebar-user-name">{{ $user->name }}</p>
                    <p class="mb-0 sidebar-user-role">Administrador</p>
                </div>
            </div>
            <div class="sidebar-actions mt-3">
                <a
                    href="{{ route('config.maestras.index') }}"
                    class="btn btn-config-icon {{ request()->routeIs('config.maestras.*') ? 'is-active' : '' }}"
                    title="Configuracion"
                    aria-label="Configuracion"
                >
                    <i class="bi bi-gear"></i>
                </a>
                <form method="post" action="{{ route('logout') }}" class="js-confirm-logout flex-grow-1">
                    @csrf
                    <button class="btn btn-logout w-100" type="submit">Cerrar sesion</button>
                </form>
            </div>
        </aside>

        <div class="app-main">
            <header class="app-header">
                <div class="d-flex align-items-center gap-2">
                    <button
                        class="btn header-icon-btn d-lg-none"
                        type="button"
                        data-bs-toggle="offcanvas"
                        data-bs-target="#mobileSidebar"
                        aria-controls="mobileSidebar"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M4 7H20M4 12H20M4 17H20" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                        </svg>
                    </button>
                    <div class="header-search d-none d-md-flex">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="1.7"/>
                            <path d="M20 20L16.65 16.65" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                        </svg>
                        <input type="text" placeholder="Buscar documento, cliente o producto..." readonly>
                    </div>
                </div>

                <div class="app-header-actions d-flex align-items-center gap-2 gap-md-3">
                    <button
                        class="btn header-icon-btn js-quick-rates-open"
                        type="button"
                        data-bs-toggle="modal"
                        data-bs-target="#quickRatesModal"
                        title="Tasas de cambio"
                        aria-label="Tasas de cambio"
                    >
                        <i class="bi bi-currency-exchange" aria-hidden="true"></i>
                    </button>

                    <button class="btn header-icon-btn d-none d-sm-inline-flex" type="button">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M15 17H20L18.6 15.6V11.5C18.6 8.68 16.56 6.3 13.8 5.78V5.1C13.8 4.05 12.95 3.2 11.9 3.2C10.85 3.2 10 4.05 10 5.1V5.78C7.24 6.3 5.2 8.68 5.2 11.5V15.6L3.8 17H8.8M15 17V18.2C15 19.97 13.57 21.4 11.8 21.4C10.03 21.4 8.6 19.97 8.6 18.2V17" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>

                    @if ($headerEquipoNombre !== null)
                        <span class="ventas-pos-draft-pill header-device-pill" title="{{ $headerEquipoNombre }}">
                            <i class="bi bi-pc-display" aria-hidden="true"></i>
                            <span class="header-device-pill-text">{{ $headerEquipoNombre }}</span>
                        </span>
                    @endif

                    <div class="header-user-chip">
                        <div class="header-user-avatar">{{ strtoupper(substr((string) $user->name, 0, 1)) }}</div>
                        <div>
                            <p class="mb-0 chip-name">{{ $user->name }}</p>
                            <p class="mb-0 chip-role">Sesion activa</p>
                        </div>
                    </div>
                </div>
            </header>

            <main class="app-content">
                @yield('content')
            </main>
        </div>
    </div>

    <div class="modal fade" id="quickRatesModal" tabindex="-1" aria-labelledby="quickRatesModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-fullscreen-md-down">
            <div class="modal-content quick-rates-modal">
                <div class="modal-header">
                    <h2 class="modal-title fs-5 quick-rates-modal-title" id="quickRatesModalLabel">
                        <i class="bi bi-currency-exchange me-1" aria-hidden="true"></i>
                        Tasas rapidas
                    </h2>
                    <div class="quick-rates-modal-actions d-flex align-items-center gap-2">
                        <button
                            type="button"
                            class="btn page-btn-soft btn-icon-only quick-rates-header-btn js-quick-rates-refresh"
                            title="Recargar tasas"
                            aria-label="Recargar tasas"
                        >
                            <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                        </button>
                        @if (! $quickRatesReadOnly)
                            <button
                                type="button"
                                class="btn page-btn-soft btn-icon-only quick-rates-header-btn js-quick-rates-auto-all"
                                title="Actualizar automatico"
                                aria-label="Actualizar automatico"
                            >
                                <i class="bi bi-magic" aria-hidden="true"></i>
                            </button>
                        @endif
                        <button type="button" class="btn-close quick-rates-close-btn" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                </div>
                <div class="modal-body">
                    <p class="quick-rates-subtitle mb-2">
                        Verde = actualizada segun ventana BCV activa (8:00 AM - 1:00 PM, luego 1:00 PM - 8:00 AM).
                    </p>
                    <div class="quick-rates-list js-quick-rates-list">
                        <div class="quick-rate-empty">Cargando tasas...</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="offcanvas offcanvas-start app-sidebar-offcanvas" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title" id="mobileSidebarLabel">
                <img class="brand-logo brand-logo-mobile" src="{{ asset('assets/images/logo_bis.png') }}" alt="Logo BIS">
            </h5>
            <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column p-0">
            <nav class="sidebar-nav flex-grow-1 px-3 pb-3">
                @foreach ($menuSections as $sectionIndex => $section)
                    <p class="nav-section-title">{{ $section['title'] }}</p>
                    @foreach ($section['items'] as $itemIndex => $item)
                        @php
                            $children = isset($item['children']) && is_array($item['children']) ? $item['children'] : [];
                            $hasChildren = $children !== [];
                            $childActive = false;
                            foreach ($children as $child) {
                                if ($isMenuItemActive($child)) {
                                    $childActive = true;
                                    break;
                                }
                            }
                            $isActive = $isMenuItemActive($item) || $childActive;
                            $itemRoute = isset($item['route']) && is_string($item['route']) ? $item['route'] : null;
                            $itemRouteParams = isset($item['route_params']) && is_array($item['route_params']) ? $item['route_params'] : [];
                            $isRoute = $itemRoute !== null;
                            $itemUrl = isset($item['url']) && is_string($item['url']) ? $item['url'] : null;
                            $collapseId = 'mobile-sidebar-menu-' . $sectionIndex . '-' . $itemIndex;
                            $defaultOpen = isset($item['default_open']) && (bool) $item['default_open'];
                            $isExpanded = $isActive || $defaultOpen;
                        @endphp
                        @if ($hasChildren)
                            <button
                                class="nav-link-item nav-link-group {{ $isActive ? 'is-active' : '' }}"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#{{ $collapseId }}"
                                aria-expanded="{{ $isExpanded ? 'true' : 'false' }}"
                                aria-controls="{{ $collapseId }}"
                            >
                                <span class="nav-item-main">
                                    <i class="bi {{ $item['icon'] ?? 'bi-circle' }}" aria-hidden="true"></i>
                                    <span>{{ $item['label'] }}</span>
                                </span>
                                <span class="nav-item-end">
                                    @if (isset($item['badge']))
                                        <span class="nav-item-badge">{{ $item['badge'] }}</span>
                                    @endif
                                    <i class="bi bi-chevron-right nav-group-chevron" aria-hidden="true"></i>
                                </span>
                            </button>
                            <div id="{{ $collapseId }}" class="collapse nav-submenu-wrap {{ $isExpanded ? 'show' : '' }}">
                                <div class="nav-submenu">
                                    @foreach ($children as $child)
                                        @php
                                            $childRoute = isset($child['route']) ? $child['route'] : null;
                                            $childRouteParams = isset($child['route_params']) && is_array($child['route_params']) ? $child['route_params'] : [];
                                            $childIsRoute = is_string($childRoute);
                                            $childIsActive = $isMenuItemActive($child);
                                            $childUrl = isset($child['url']) && is_string($child['url']) ? $child['url'] : null;
                                            $childIsNavigable = $childUrl !== null || $childIsRoute;
                                        @endphp
                                        <a
                                            href="{{ $childUrl !== null ? $childUrl : ($childIsRoute ? route($childRoute, $childRouteParams) : '#') }}"
                                            class="nav-submenu-link {{ $childIsActive ? 'is-active' : '' }} {{ $childIsNavigable ? '' : 'is-placeholder' }}"
                                            @if (! $childIsNavigable) aria-disabled="true" @endif
                                        >
                                            <span class="nav-item-main">
                                                <i class="bi {{ $child['icon'] ?? 'bi-circle' }}" aria-hidden="true"></i>
                                                <span>{{ $child['label'] }}</span>
                                            </span>
                                            @if (isset($child['badge']))
                                                <span class="nav-item-badge">{{ $child['badge'] }}</span>
                                            @endif
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <a
                                href="{{ $itemUrl !== null ? $itemUrl : ($isRoute ? route($itemRoute, $itemRouteParams) : '#') }}"
                                class="nav-link-item {{ $isActive ? 'is-active' : '' }} {{ ($itemUrl !== null || $isRoute) ? '' : 'is-placeholder' }}"
                                @if ($itemUrl === null && ! $isRoute) aria-disabled="true" @endif
                            >
                                <span class="nav-item-main">
                                    <i class="bi {{ $item['icon'] ?? 'bi-circle' }}" aria-hidden="true"></i>
                                    <span>{{ $item['label'] }}</span>
                                </span>
                                @if (isset($item['badge']))
                                    <span class="nav-item-badge">{{ $item['badge'] }}</span>
                                @endif
                            </a>
                        @endif
                    @endforeach
                @endforeach
            </nav>

            <div class="mobile-sidebar-actions px-3 pb-3">
                <a
                    href="{{ route('config.maestras.index') }}"
                    class="btn btn-config-icon {{ request()->routeIs('config.maestras.*') ? 'is-active' : '' }}"
                    title="Configuracion"
                    aria-label="Configuracion"
                >
                    <i class="bi bi-gear"></i>
                </a>
                <form method="post" action="{{ route('logout') }}" class="js-confirm-logout flex-grow-1">
                    @csrf
                    <button class="btn btn-logout w-100" type="submit">Cerrar sesion</button>
                </form>
            </div>
        </div>
    </div>

    @stack('page-scripts')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>
