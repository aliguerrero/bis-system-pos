const getPwaMetaContent = (name) => {
    const meta = document.querySelector(`meta[name="${name}"]`);
    return meta instanceof HTMLMetaElement ? meta.content.trim() : '';
};

const clearBisPwaCaches = async () => {
    if (!('caches' in window)) return;

    try {
        const keys = await caches.keys();
        await Promise.all(keys
            .filter((key) => key.startsWith('bis-pwa-'))
            .map((key) => caches.delete(key)));
    } catch {
        // Ignore browser cache cleanup errors.
    }
};

const unregisterCurrentPageServiceWorker = async () => {
    if (!('serviceWorker' in navigator)) return;

    try {
        const registration = await navigator.serviceWorker.getRegistration(window.location.href);
        if (!registration) return;

        await registration.unregister();
        await clearBisPwaCaches();
    } catch (error) {
        console.warn('No se pudo limpiar el service worker fuera del alcance PWA.', error);
    }
};

const registerPwaServiceWorker = () => {
    if (!('serviceWorker' in navigator) || !window.isSecureContext) return;

    const serviceWorkerUrl = getPwaMetaContent('pwa-service-worker');
    const scope = getPwaMetaContent('pwa-service-worker-scope');

    window.addEventListener('load', () => {
        if (serviceWorkerUrl === '') {
            unregisterCurrentPageServiceWorker();
            return;
        }

        const options = scope !== '' ? { scope } : undefined;
        const desiredScope = scope !== '' ? new URL(scope, window.location.href).href : '';

        const register = async () => {
            if (desiredScope !== '') {
                try {
                    const currentRegistration = await navigator.serviceWorker.getRegistration(window.location.href);
                    if (currentRegistration && currentRegistration.scope !== desiredScope) {
                        await currentRegistration.unregister();
                        await clearBisPwaCaches();
                    }
                } catch (error) {
                    console.warn('No se pudo alinear el alcance del service worker.', error);
                }
            }

            return navigator.serviceWorker.register(serviceWorkerUrl, options);
        };

        register().catch((error) => {
            console.warn('No se pudo registrar la app instalable.', error);
        });
    }, { once: true });
};

registerPwaServiceWorker();
