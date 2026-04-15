<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<meta name="theme-color" content="#0f766e">
<meta name="application-name" content="{{ config('app.name', 'BIS SYSTEM') }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="{{ config('app.name', 'BIS SYSTEM') }}">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<link rel="apple-touch-icon" href="{{ asset('assets/pwa/icon-192.png') }}">
<meta name="pwa-service-worker" content="{{ $pwaServiceWorkerUrl ?? asset('sw.js') }}">
<meta name="pwa-service-worker-scope" content="{{ $pwaServiceWorkerScope ?? rtrim(url('/'), '/') . '/' }}">
