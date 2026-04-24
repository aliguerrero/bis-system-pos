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
    $embedLogoutAction = auth()->check() ? route('logout') : '';
    $embedDeviceAccessDirective = request()->attributes->get('pos_equipo_access_directive');
    $embedDeviceAccessStatus = is_array($embedDeviceAccessDirective) ? trim((string) ($embedDeviceAccessDirective['status'] ?? '')) : '';
    $embedDeviceAccessTitle = is_array($embedDeviceAccessDirective) ? trim((string) ($embedDeviceAccessDirective['title'] ?? '')) : '';
    $embedDeviceAccessMessage = is_array($embedDeviceAccessDirective) ? trim((string) ($embedDeviceAccessDirective['message'] ?? '')) : '';
    $embedDeviceAccessCountdown = is_array($embedDeviceAccessDirective) ? (int) ($embedDeviceAccessDirective['countdown'] ?? 0) : 0;
@endphp
<body
    class="app-body app-body-embed"
    data-pos-theme-scope="1"
    data-equipo-monitor-global-enabled="{{ auth()->check() ? '1' : '0' }}"
    data-equipo-monitor-agent-sessions-url="{{ auth()->check() ? route('inventario.equipos-monitor.agent.sessions') : '' }}"
    data-equipo-monitor-agent-offer-template="{{ auth()->check() ? route('inventario.equipos-monitor.agent.offer', ['session' => '__ID__']) : '' }}"
    data-equipo-monitor-agent-host-candidate-template="{{ auth()->check() ? route('inventario.equipos-monitor.agent.host-candidate', ['session' => '__ID__']) : '' }}"
    data-equipo-monitor-agent-close-template="{{ auth()->check() ? route('inventario.equipos-monitor.agent.close', ['session' => '__ID__']) : '' }}"
    data-device-access-guard-enabled="{{ auth()->check() ? '1' : '0' }}"
    data-device-access-status-url="{{ auth()->check() ? route('device.access.status') : '' }}"
    data-device-access-login-url="{{ route('login') }}"
    data-device-access-logout-url="{{ $embedLogoutAction }}"
    data-device-access-initial-status="{{ $embedDeviceAccessStatus }}"
    data-device-access-initial-title="{{ $embedDeviceAccessTitle }}"
    data-device-access-initial-message="{{ $embedDeviceAccessMessage }}"
    data-device-access-initial-countdown="{{ $embedDeviceAccessCountdown > 0 ? $embedDeviceAccessCountdown : '' }}"
>
    <main class="app-content app-content-embed @yield('content_class')">
        @yield('content')
    </main>

    @stack('page-scripts')
</body>
</html>
