<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'BIS Laravel') }} | Acceso</title>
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
    $flashType = $errors->any() ? 'error' : ($flash['type'] ?? '');
    $flashTitle = $errors->any() ? 'Error de validacion' : ($flash['title'] ?? '');
    $flashMessage = $errors->any() ? $errors->first() : ($flash['message'] ?? '');
    $flashMode = $flash['mode'] ?? 'toast';
@endphp
<body
    class="auth-body"
    data-flash-type="{{ $flashType }}"
    data-flash-title="{{ $flashTitle }}"
    data-flash-message="{{ $flashMessage }}"
    data-flash-mode="{{ $flashMode }}"
>
    <main class="auth-wrapper container-fluid px-0">
        @yield('content')
    </main>
</body>
</html>
