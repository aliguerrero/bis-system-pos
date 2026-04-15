const cacheName = 'bis-pwa-static-v3';
const precacheUrls = [
    './manifest.webmanifest',
    './assets/pwa/icon-192.png',
    './assets/pwa/icon-512.png',
    './assets/pwa/icon-512-maskable.png',
];

const offlineFallback = () => new Response(
    '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sin conexion</title><style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#0f172a;color:#f8fafc;font-family:Arial,sans-serif}.card{max-width:30rem;padding:2rem;border-radius:1.5rem;background:rgba(15,23,42,.86);box-shadow:0 24px 80px rgba(0,0,0,.35)}h1{margin:0 0 .75rem;font-size:1.5rem}p{margin:0;color:#cbd5e1;line-height:1.5}</style></head><body><main class="card"><h1>Sin conexion</h1><p>No pudimos conectar con BIS en este momento. Revisa tu conexion e intenta de nuevo.</p></main></body></html>',
    {
        status: 503,
        statusText: 'Offline',
        headers: {
            'Content-Type': 'text/html; charset=utf-8',
        },
    },
);

const normalizePath = (value) => {
    const path = String(value || '').trim();
    if (path === '' || path === '/') return '';
    return path.replace(/\/+$/, '');
};

const registrationScopePath = normalizePath(new URL(self.registration.scope).pathname);
const appBasePath = registrationScopePath.endsWith('/tienda')
    ? normalizePath(registrationScopePath.slice(0, -'/tienda'.length))
    : registrationScopePath;
const withBasePath = (path) => `${appBasePath}${path}`.replace(/\/{2,}/g, '/');
const storeScopePath = withBasePath('/tienda');
const manifestPath = withBasePath('/manifest.webmanifest');
const serviceWorkerPath = withBasePath('/sw.js');
const pwaAssetsPath = withBasePath('/assets/pwa/');

const isStorePath = (pathname) => {
    const normalizedPath = normalizePath(pathname);
    return normalizedPath === storeScopePath || normalizedPath.startsWith(`${storeScopePath}/`);
};

const isPwaSupportPath = (pathname) => {
    const normalizedPath = normalizePath(pathname);
    return normalizedPath === manifestPath
        || normalizedPath === serviceWorkerPath
        || normalizedPath.startsWith(normalizePath(pwaAssetsPath));
};

const isStoreReferrer = (referrer) => {
    if (!referrer) return false;

    try {
        const url = new URL(referrer);
        return url.origin === self.location.origin && isStorePath(url.pathname);
    } catch {
        return false;
    }
};

const shouldCacheResponse = (request, response) => {
    if (!response || !response.ok) return false;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return false;

    return url.pathname.includes('/assets/')
        || url.pathname.includes('/build/assets/')
        || url.pathname.endsWith('/manifest.webmanifest');
};

self.addEventListener('install', (event) => {
    self.skipWaiting();
    event.waitUntil(
        caches
            .open(cacheName)
            .then((cache) => cache.addAll(precacheUrls))
            .catch(() => undefined),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) => Promise.all(keys.map((key) => (key === cacheName ? undefined : caches.delete(key)))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    if (request.method !== 'GET') return;
    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;
    if (url.origin === self.location.origin && url.searchParams.get('embed') === '1') {
        return;
    }

    const interceptRequest = isStorePath(url.pathname)
        || isStoreReferrer(request.referrer)
        || isPwaSupportPath(url.pathname);

    if (!interceptRequest) {
        return;
    }

    event.respondWith(
        fetch(request)
            .then((response) => {
                if (shouldCacheResponse(request, response)) {
                    const copy = response.clone();
                    event.waitUntil(
                        caches.open(cacheName).then((cache) => cache.put(request, copy)).catch(() => undefined),
                    );
                }

                return response;
            })
            .catch(async () => {
                const cached = await caches.match(request);
                if (cached) return cached;

                if (request.mode === 'navigate') {
                    return offlineFallback();
                }

                return new Response('', { status: 504, statusText: 'Offline' });
            }),
    );
});
