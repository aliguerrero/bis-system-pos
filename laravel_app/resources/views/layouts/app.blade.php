<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'BIS Laravel') }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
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
    $userAccess = app(\App\Support\UserAccessService::class);
    $roleNames = $user !== null ? $userAccess->resolveRoleNames((int) $user->id) : [];
    $roleSummary = $userAccess->formatRoleList($roleNames);
    $hasAdminAccess = $userAccess->hasAdministrativeAccess($roleNames);
    $canUsePos = $userAccess->canUsePos($roleNames);
    $canUseDelivery = $userAccess->canUseDelivery($roleNames);
    $isDeliveryOnly = $canUseDelivery && !$hasAdminAccess && !$canUsePos;
    $appBasePath = rtrim(request()->getBaseUrl(), '/');
    $logoutAction = ($appBasePath === '' ? '' : $appBasePath) . '/logout';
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
    $showQuickRates = $hasAdminAccess || $isPosRoute;
    $isRemoteReaderMobile = (request()->routeIs('inventario.lector-remoto.index')
        || (request()->routeIs('inventario.index') && trim((string) request()->query('tab')) === 'lector-remoto'))
        && request()->boolean('movil');
    $quickRatesReadOnly = $isPosRoute || !$hasAdminAccess;
    $quickRatesUrl = $showQuickRates ? route('util.tasas.quick') : '';
    $quickRatesAutoUrl = $showQuickRates ? route('util.tasas.quick.auto') : '';
    $quickRatesManualUrl = $showQuickRates ? route('util.tasas.quick.manual') : '';
    $remoteEventsUrl = (! $isPosRoute || $hasAdminAccess) ? route('inventario.lector-remoto.desktop.eventos') : '';
    $deviceAccessDirective = request()->attributes->get('pos_equipo_access_directive');
    $deviceAccessStatus = is_array($deviceAccessDirective) ? trim((string) ($deviceAccessDirective['status'] ?? '')) : '';
    $deviceAccessTitle = is_array($deviceAccessDirective) ? trim((string) ($deviceAccessDirective['title'] ?? '')) : '';
    $deviceAccessMessage = is_array($deviceAccessDirective) ? trim((string) ($deviceAccessDirective['message'] ?? '')) : '';
    $deviceAccessCountdown = is_array($deviceAccessDirective) ? (int) ($deviceAccessDirective['countdown'] ?? 0) : 0;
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
                    'label' => 'POS de venta',
                    'icon' => 'bi-grid-3x3-gap',
                    'route' => 'ventas.panel.index',
                    'active' => ['ventas.panel.*'],
                ],
                [
                    'label' => 'Ventas',
                    'icon' => 'bi-receipt-cutoff',
                    'route' => 'ventas.hub.index',
                    'route_params' => ['tab' => 'administracion-pos'],
                    'active' => [
                        'ventas.hub.*',
                        'ventas.admin.*',
                        'ventas.documentos.*',
                        'ventas.pagos.*',
                        'ventas.cierre-z.*',
                        'ventas.notas.*',
                        'ventas.igtf.*',
                    ],
                ],
                [
                    'label' => 'Inventario',
                    'icon' => 'bi-box-seam',
                    'route' => 'inventario.index',
                    'route_params' => ['tab' => 'productos'],
                    'active' => [
                        'inventario.index',
                        'inventario.componentes.*',
                        'inventario.stock.*',
                        'inventario.movimientos.*',
                        'inventario.transferencias.*',
                        'inventario.proveedores.*',
                        'inventario.lector-remoto.*',
                        'inventario.etiquetas.*',
                        'productos.*',
                    ],
                ],
                [
                    'label' => 'Clientes',
                    'icon' => 'bi-people',
                    'route' => 'clientes.maestro.index',
                    'active' => [
                        'clientes.hub.*',
                        'clientes.maestro.*',
                        'clientes.ventas.*',
                        'clientes.pagos.*',
                        'clientes.documentos.*',
                        'clientes.notas.*',
                    ],
                ],
                ['label' => 'Servicios', 'icon' => 'bi-briefcase', 'route' => 'servicios.index', 'active' => ['servicios.*']],
                [
                    'label' => 'Seguridad',
                    'icon' => 'bi-shield-lock',
                    'route' => 'seguridad.hub.index',
                    'route_params' => ['tab' => 'usuarios'],
                    'active' => [
                        'seguridad.hub.*',
                        'seguridad.usuarios.*',
                        'seguridad.roles.*',
                        'seguridad.auditoria.*',
                        'seguridad.throttle.*',
                        'inventario.equipos-monitor.*',
                    ],
                ],
                [
                    'label' => 'Reportes',
                    'icon' => 'bi-bar-chart-line',
                    'route' => 'reportes.hub.index',
                    'route_params' => ['tab' => 'ventas'],
                    'active' => [
                        'reportes.hub.*',
                        'reportes.ventas.*',
                        'reportes.inventario.*',
                        'reportes.finanzas.*',
                    ],
                ],
                [
                    'label' => 'Tienda',
                    'icon' => 'bi-shop',
                    'route' => 'tienda.hub.index',
                    'route_params' => ['tab' => 'tienda-online'],
                    'active' => [
                        'tienda.hub.*',
                        'config.tienda-online.*',
                        'tienda.delivery.*',
                    ],
                ],
                [
                    'label' => 'Ajustes',
                    'icon' => 'bi-sliders2',
                    'route' => 'config.hub.index',
                    'route_params' => ['tab' => 'tablas-maestras'],
                    'active' => [
                        'config.hub.*',
                        'config.maestras.*',
                        'config.tickets.*',
                        'config.cash-close-tickets.*',
                        'config.printers.*',
                    ],
                ],
            ],
        ],
    ];
    if ($isDeliveryOnly) {
        $menuSections = [
            [
                'title' => 'Delivery',
                'items' => [
                    [
                        'label' => 'Panel delivery',
                        'icon' => 'bi-sign-turn-right',
                        'route' => 'tienda.delivery.index',
                        'active' => ['tienda.delivery.*'],
                    ],
                ],
            ],
        ];
    }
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
    data-pos-theme-scope="1"
    data-shell-dynamic-enabled="1"
    data-flash-type="{{ $flash['type'] ?? '' }}"
    data-flash-title="{{ $flash['title'] ?? '' }}"
    data-flash-message="{{ $flash['message'] ?? '' }}"
    data-flash-mode="{{ $flash['mode'] ?? 'toast' }}"
    data-rates-quick-url="{{ $quickRatesUrl }}"
    data-rates-quick-auto-url="{{ $quickRatesAutoUrl }}"
    data-rates-quick-manual-url="{{ $quickRatesManualUrl }}"
    data-rates-quick-readonly="{{ $quickRatesReadOnly ? '1' : '0' }}"
    data-remote-events-url="{{ $remoteEventsUrl }}"
    data-equipo-monitor-global-enabled="{{ $user !== null ? '1' : '0' }}"
    data-equipo-monitor-agent-sessions-url="{{ $user !== null ? route('inventario.equipos-monitor.agent.sessions') : '' }}"
    data-equipo-monitor-agent-offer-template="{{ $user !== null ? route('inventario.equipos-monitor.agent.offer', ['session' => '__ID__']) : '' }}"
    data-equipo-monitor-agent-host-candidate-template="{{ $user !== null ? route('inventario.equipos-monitor.agent.host-candidate', ['session' => '__ID__']) : '' }}"
    data-equipo-monitor-agent-close-template="{{ $user !== null ? route('inventario.equipos-monitor.agent.close', ['session' => '__ID__']) : '' }}"
    data-device-access-guard-enabled="{{ $user !== null ? '1' : '0' }}"
    data-device-access-status-url="{{ $user !== null ? route('device.access.status') : '' }}"
    data-device-access-login-url="{{ route('login') }}"
    data-device-access-logout-url="{{ $user !== null ? $logoutAction : '' }}"
    data-device-access-initial-status="{{ $deviceAccessStatus }}"
    data-device-access-initial-title="{{ $deviceAccessTitle }}"
    data-device-access-initial-message="{{ $deviceAccessMessage }}"
    data-device-access-initial-countdown="{{ $deviceAccessCountdown > 0 ? $deviceAccessCountdown : '' }}"
    data-can-manage-admin-requests="{{ $hasAdminAccess ? '1' : '0' }}"
    data-admin-request-dashboard-url="{{ $hasAdminAccess ? route('dashboard.pos-admin-requests.index') : '' }}"
    data-admin-request-approve-template="{{ $hasAdminAccess ? route('dashboard.pos-admin-requests.approve', ['posAdminRequest' => '__id__']) : '' }}"
    data-admin-request-reject-template="{{ $hasAdminAccess ? route('dashboard.pos-admin-requests.reject', ['posAdminRequest' => '__id__']) : '' }}"
    data-admin-request-history-url="{{ $hasAdminAccess ? route('dashboard') : '' }}"
>
    <div class="app-layout">
        <aside class="app-sidebar d-none d-lg-flex flex-column">
            <div class="sidebar-brand">
                <img class="brand-logo" src="{{ asset('assets/images/logo_bis.png') }}" alt="Logo BIS">
                <span class="brand-mascot" aria-hidden="true">
                    <img class="brand-mascot-logo" src="{{ asset('assets/images/icono.png') }}" alt="">
                </span>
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
                            $itemAllowsDynamic = ($itemUrl !== null || $isRoute) && $itemRoute !== 'ventas.panel.index';
                            $itemVariantClass = $itemRoute === 'ventas.panel.index' ? 'is-pos-sale' : '';
                            $collapseId = 'sidebar-menu-' . $sectionIndex . '-' . $itemIndex;
                            $defaultOpen = isset($item['default_open']) && (bool) $item['default_open'];
                            $isExpanded = $isActive || $defaultOpen;
                        @endphp
                        @if ($hasChildren)
                            <button
                                class="nav-link-item nav-link-group {{ $isActive ? 'is-active' : '' }} {{ $itemVariantClass }}"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#{{ $collapseId }}"
                                aria-expanded="{{ $isExpanded ? 'true' : 'false' }}"
                                aria-controls="{{ $collapseId }}"
                                title="{{ $item['label'] }}"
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
                                            $childAllowsDynamic = $childIsNavigable && $childRoute !== 'ventas.panel.index';
                                        @endphp
                                        <a
                                            href="{{ $childUrl !== null ? $childUrl : ($childIsRoute ? route($childRoute, $childRouteParams) : '#') }}"
                                            class="nav-submenu-link {{ $childIsActive ? 'is-active' : '' }} {{ $childIsNavigable ? '' : 'is-placeholder' }}"
                                            data-shell-dynamic-nav="{{ $childAllowsDynamic ? '1' : '0' }}"
                                            title="{{ $child['label'] }}"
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
                                class="nav-link-item {{ $isActive ? 'is-active' : '' }} {{ $itemVariantClass }} {{ ($itemUrl !== null || $isRoute) ? '' : 'is-placeholder' }}"
                                data-shell-dynamic-nav="{{ $itemAllowsDynamic ? '1' : '0' }}"
                                title="{{ $item['label'] }}"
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
                    <p class="mb-0 sidebar-user-role">{{ $roleSummary }}</p>
                </div>
            </div>
            <div class="sidebar-actions mt-3">
                @if ($hasAdminAccess)
                    <a
                        href="{{ route('config.maestras.index') }}"
                        class="btn btn-config-icon {{ request()->routeIs('config.maestras.*') ? 'is-active' : '' }}"
                        data-shell-dynamic-nav="1"
                        title="Ajustes"
                        aria-label="Ajustes"
                    >
                        <i class="bi bi-gear"></i>
                    </a>
                @endif
                <form method="post" action="{{ $logoutAction }}" class="js-confirm-logout flex-grow-1">
                    @csrf
                    <button class="btn btn-logout w-100" type="submit" title="Cerrar sesion" aria-label="Cerrar sesion">
                        <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                        <span>Cerrar sesion</span>
                    </button>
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
                    @if (! $isPosRoute)
                        <button
                            class="btn header-icon-btn header-sidebar-toggle-btn d-none d-lg-inline-flex js-app-toggle-sidebar-compact"
                            type="button"
                            title="Recoger menu"
                            aria-label="Recoger menu"
                            aria-pressed="false"
                        >
                            <i class="bi bi-layout-sidebar-inset" aria-hidden="true"></i>
                        </button>
                    @endif
                </div>

                <div class="app-header-actions d-flex align-items-center gap-2 gap-md-3">
                    <button
                        class="btn header-icon-btn js-app-hard-refresh"
                        type="button"
                        title="Recargar la pagina"
                        aria-label="Recargar la pagina"
                    >
                        <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                    </button>

                    @if (! $isPosRoute)
                        <button
                            class="btn header-icon-btn header-dark-toggle-btn js-app-toggle-dark-mode"
                            type="button"
                            title="Modo oscuro"
                            aria-label="Modo oscuro"
                            aria-pressed="false"
                        >
                            <i class="bi bi-moon-stars-fill" aria-hidden="true"></i>
                        </button>
                        <button
                            class="btn header-icon-btn header-fullscreen-toggle-btn js-app-toggle-fullscreen"
                            type="button"
                            title="Pantalla completa"
                            aria-label="Pantalla completa"
                            aria-pressed="false"
                        >
                            <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                        </button>
                        <button
                            class="btn header-icon-btn header-app-kb-toggle-btn js-app-toggle-app-keyboard"
                            type="button"
                            title="Teclado app"
                            aria-label="Teclado app"
                            aria-pressed="false"
                        >
                            <i class="bi bi-keyboard-fill" aria-hidden="true"></i>
                        </button>
                    @endif

                    @if ($showQuickRates)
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
                    @endif

                    @if ($remoteEventsUrl !== '')
                        <span
                            class="header-icon-btn header-remote-reader-indicator js-header-remote-reader-indicator is-disconnected"
                            role="status"
                            aria-live="polite"
                            aria-label="Lector remoto desconectado"
                            title="Lector remoto desconectado"
                        >
                            <i class="bi bi-upc-scan" aria-hidden="true"></i>
                            <span class="header-remote-reader-dot" aria-hidden="true"></span>
                        </span>
                    @endif

                    @if ($hasAdminAccess)
                        <button
                            class="btn header-icon-btn d-inline-flex header-admin-requests-btn js-pos-admin-requests-bell"
                            type="button"
                            data-bs-toggle="modal"
                            data-bs-target="#posAdminRequestsModal"
                            title="Solicitudes de permisos POS"
                            aria-label="Solicitudes de permisos POS"
                        >
                            <i class="bi bi-bell-fill" aria-hidden="true"></i>
                            <span class="ventas-pos-admin-requests-badge js-pos-admin-requests-badge" hidden>0</span>
                        </button>
                    @endif

                    @if ($headerEquipoNombre !== null)
                        <div class="header-device-menu js-header-device-menu">
                            <button
                                type="button"
                                class="btn header-device-trigger js-header-device-trigger"
                                title="Ver equipo registrado"
                                aria-label="Ver equipo registrado"
                                aria-expanded="false"
                            >
                                <i class="bi bi-pc-display" aria-hidden="true"></i>
                            </button>
                            <div class="header-device-popover js-header-device-popover" role="tooltip" hidden>
                                <p class="mb-0 chip-name">{{ $headerEquipoNombre }}</p>
                            </div>
                        </div>
                    @endif

                    <div class="header-user-menu js-header-user-menu">
                        <button
                            type="button"
                            class="btn header-user-trigger js-header-user-trigger"
                            title="Ver datos del usuario"
                            aria-label="Ver datos del usuario"
                            aria-expanded="false"
                        >
                            <span class="header-user-avatar">{{ strtoupper(substr((string) $user->name, 0, 1)) }}</span>
                        </button>
                        <div class="header-user-popover js-header-user-popover" role="tooltip" hidden>
                            <p class="mb-1 chip-name">{{ $user->name }}</p>
                            <p class="mb-0 chip-role">{{ $roleSummary }}</p>
                        </div>
                    </div>
                </div>
            </header>

            <main class="app-content">
                <div class="app-shell-page js-app-shell-page">
                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    @if (! $isPosRoute)
    <div class="ventas-pos-virtual-keyboard app-shell-virtual-keyboard js-app-shell-virtual-keyboard" hidden>
        <div class="ventas-pos-virtual-keyboard-head js-app-shell-vk-drag-handle">
            <div class="ventas-pos-virtual-keyboard-title">
                <span class="ventas-pos-vk-drag-icon" aria-hidden="true"><i class="bi bi-grip-horizontal"></i></span>
                <div>
                    <strong>Teclado app</strong>
                    <small class="js-app-shell-vk-status">Arrastra y ajusta el tamano</small>
                </div>
            </div>
            <div class="ventas-pos-virtual-keyboard-actions">
                <button type="button" class="btn btn-icon-only ventas-pos-vk-scale-btn ventas-pos-vk-expand-btn js-app-shell-vk-expand" title="Expandir teclado" aria-label="Expandir teclado">
                    <i class="bi bi-arrows-angle-expand"></i>
                </button>
                <button type="button" class="btn btn-icon-only ventas-pos-vk-scale-btn js-app-shell-vk-size-down" title="Reducir teclado" aria-label="Reducir teclado">
                    <i class="bi bi-dash-lg"></i>
                </button>
                <button type="button" class="btn btn-icon-only ventas-pos-vk-scale-btn js-app-shell-vk-size-up" title="Ampliar teclado" aria-label="Ampliar teclado">
                    <i class="bi bi-plus-lg"></i>
                </button>
                <button type="button" class="btn btn-icon-only ventas-pos-vk-scale-btn js-app-shell-vk-reset" title="Restablecer teclado" aria-label="Restablecer teclado">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </button>
                <button type="button" class="btn btn-icon-only js-app-shell-vk-hide ventas-pos-vk-hide-btn" title="Ocultar teclado" aria-label="Ocultar teclado">
                    <i class="bi bi-chevron-down"></i>
                </button>
            </div>
        </div>
        <div class="ventas-pos-virtual-keyboard-body js-app-shell-vk-body"></div>
    </div>
    @endif

    @if ($showQuickRates)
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
                        <button
                            type="button"
                            class="btn page-btn-soft btn-icon-only quick-rates-header-btn js-quick-rates-auto-all"
                            title="Actualizar automatico"
                            aria-label="Actualizar automatico"
                        >
                            <i class="bi bi-magic" aria-hidden="true"></i>
                        </button>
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
    @endif

    @if ($hasAdminAccess)
    <div class="modal fade" id="posAdminRequestsModal" tabindex="-1" aria-labelledby="posAdminRequestsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-md-down">
            <div class="modal-content ventas-pos-admin-requests-modal">
                <div class="modal-header">
                    <div class="d-flex flex-column gap-1 ventas-pos-admin-requests-header-copy">
                        <h2 class="modal-title fs-5" id="posAdminRequestsModalLabel">Solicitudes de permisos POS</h2>
                        <span class="small text-muted js-pos-admin-requests-updated-at">Sin actualizaciones recientes.</span>
                    </div>
                    <div class="d-flex align-items-center gap-2 ventas-pos-admin-requests-header-actions">
                        <button type="button" class="btn page-btn-soft btn-icon-only js-pos-admin-requests-enable-browser" title="Activar notificaciones del navegador" aria-label="Activar notificaciones del navegador">
                            <i class="bi bi-bell"></i>
                        </button>
                        <button type="button" class="btn page-btn-soft btn-icon-only js-pos-admin-requests-refresh" title="Actualizar solicitudes" aria-label="Actualizar solicitudes">
                            <i class="bi bi-arrow-clockwise"></i>
                        </button>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                </div>
                <div class="modal-body">
                    <div class="ventas-pos-admin-requests-list js-pos-admin-requests-list">
                        <div class="ventas-pos-empty">No hay solicitudes pendientes por ahora.</div>
                    </div>
                </div>
                <div class="modal-footer justify-content-start">
                    <a
                        href="{{ route('dashboard') }}"
                        class="btn page-btn-soft js-pos-admin-requests-history"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        Ver historial completo
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="posAdminRequestApproveModal" tabindex="-1" aria-labelledby="posAdminRequestApproveModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content ventas-pos-admin-approve-modal">
                <form>
                    <div class="modal-header">
                        <h2 class="modal-title fs-6" id="posAdminRequestApproveModalLabel">Aprobar solicitud</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-2 text-muted js-pos-admin-approve-context">Confirma tu clave para aprobar esta solicitud.</p>
                        <label for="global_admin_requests_approve_password" class="form-label">Clave admin</label>
                        <div class="input-group">
                            <input
                                id="global_admin_requests_approve_password"
                                type="password"
                                class="form-control js-pos-admin-approve-password"
                                autocomplete="off"
                                placeholder="Ingresa tu clave"
                                maxlength="120"
                            >
                            <button
                                type="button"
                                class="btn page-btn-soft btn-icon-only js-pos-admin-approve-toggle"
                                title="Mostrar u ocultar clave"
                                aria-label="Mostrar u ocultar clave"
                                aria-pressed="false"
                            >
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn page-btn-soft" data-bs-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn page-btn-primary js-pos-admin-approve-confirm">
                            <i class="bi bi-check-circle-fill me-1"></i>
                            Aprobar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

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
                            $itemAllowsDynamic = ($itemUrl !== null || $isRoute) && $itemRoute !== 'ventas.panel.index';
                            $itemVariantClass = $itemRoute === 'ventas.panel.index' ? 'is-pos-sale' : '';
                            $collapseId = 'mobile-sidebar-menu-' . $sectionIndex . '-' . $itemIndex;
                            $defaultOpen = isset($item['default_open']) && (bool) $item['default_open'];
                            $isExpanded = $isActive || $defaultOpen;
                        @endphp
                        @if ($hasChildren)
                            <button
                                class="nav-link-item nav-link-group {{ $isActive ? 'is-active' : '' }} {{ $itemVariantClass }}"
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
                                            $childAllowsDynamic = $childIsNavigable && $childRoute !== 'ventas.panel.index';
                                        @endphp
                                        <a
                                            href="{{ $childUrl !== null ? $childUrl : ($childIsRoute ? route($childRoute, $childRouteParams) : '#') }}"
                                            class="nav-submenu-link {{ $childIsActive ? 'is-active' : '' }} {{ $childIsNavigable ? '' : 'is-placeholder' }}"
                                            data-shell-dynamic-nav="{{ $childAllowsDynamic ? '1' : '0' }}"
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
                                class="nav-link-item {{ $isActive ? 'is-active' : '' }} {{ $itemVariantClass }} {{ ($itemUrl !== null || $isRoute) ? '' : 'is-placeholder' }}"
                                data-shell-dynamic-nav="{{ $itemAllowsDynamic ? '1' : '0' }}"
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
                @if ($hasAdminAccess)
                    <a
                        href="{{ route('config.maestras.index') }}"
                        class="btn btn-config-icon {{ request()->routeIs('config.maestras.*') ? 'is-active' : '' }}"
                        data-shell-dynamic-nav="1"
                        title="Ajustes"
                        aria-label="Ajustes"
                    >
                        <i class="bi bi-gear"></i>
                    </a>
                @endif
                <form method="post" action="{{ $logoutAction }}" class="js-confirm-logout flex-grow-1">
                    @csrf
                    <button class="btn btn-logout w-100" type="submit">Cerrar sesion</button>
                </form>
            </div>
        </div>
    </div>

    @stack('page-scripts')

</body>
</html>
