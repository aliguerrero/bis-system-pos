const passwordToggles = document.querySelectorAll('.js-password-toggle');
const authThemeToggles = document.querySelectorAll('.js-auth-theme-toggle');
const registrationRedirectBridge = document.querySelector('[data-device-registration-redirect]');
const authThemeStorageKey = 'bis_pos_theme_dark_v1';

const isAuthScreen = () => document.body instanceof HTMLBodyElement && document.body.classList.contains('auth-body');

const readAuthThemePreference = () => {
    try {
        return window.localStorage.getItem(authThemeStorageKey) === '1';
    } catch {
        return false;
    }
};

const applyAuthThemePreference = (enabled, options = {}) => {
    if (!isAuthScreen()) {
        return;
    }

    const active = Boolean(enabled);
    document.body.classList.toggle('is-pos-dark-mode', active);
    document.documentElement.classList.toggle('is-pos-dark-mode', active);

    if (options.persist) {
        try {
            window.localStorage.setItem(authThemeStorageKey, active ? '1' : '0');
        } catch {
            // Ignore storage failures; the visual state was already applied.
        }
    }

    authThemeToggles.forEach((button) => {
        if (!(button instanceof HTMLButtonElement)) {
            return;
        }

        const icon = button.querySelector('i');
        const label = active ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro';
        button.setAttribute('aria-pressed', active ? 'true' : 'false');
        button.setAttribute('aria-label', label);
        button.setAttribute('title', label);

        if (icon instanceof HTMLElement) {
            icon.classList.toggle('bi-moon-stars', !active);
            icon.classList.toggle('bi-sun', active);
        }
    });
};

const normalizePath = (value) => {
    const trimmed = String(value || '').trim();

    if (trimmed === '') {
        return '';
    }

    return trimmed.startsWith('/') ? trimmed : `/${trimmed}`;
};

const extractBasePathFromAction = (value, suffixes) => {
    const normalizedValue = String(value || '').trim();
    if (normalizedValue === '') {
        return '';
    }

    let pathname = '';

    try {
        pathname = new URL(normalizedValue, window.location.href).pathname;
    } catch {
        pathname = normalizedValue;
    }

    const normalizedPathname = normalizePath(pathname);

    for (const suffix of suffixes) {
        if (normalizedPathname === suffix) {
            return '';
        }

        if (normalizedPathname.endsWith(suffix)) {
            return normalizedPathname.slice(0, -suffix.length);
        }
    }

    return '';
};

const extractAppBasePath = () => {
    const buildAssetElement = document.querySelector('script[src*="/build/assets/"], link[href*="/build/assets/"]');

    if (buildAssetElement instanceof HTMLScriptElement || buildAssetElement instanceof HTMLLinkElement) {
        const assetUrl = buildAssetElement.src || buildAssetElement.href || '';

        try {
            const pathname = new URL(assetUrl, window.location.href).pathname;
            const marker = '/build/assets/';
            const markerIndex = pathname.indexOf(marker);

            if (markerIndex > 0) {
                return pathname.slice(0, markerIndex);
            }
        } catch {
            // Ignore malformed asset URLs and continue with other heuristics.
        }
    }

    const actionCandidates = [
        document.querySelector('.auth-login-card form'),
        document.querySelector('.device-registration-form'),
        document.querySelector('.js-confirm-logout'),
    ];

    for (const form of actionCandidates) {
        if (!(form instanceof HTMLFormElement)) {
            continue;
        }

        const basePath = extractBasePathFromAction(form.getAttribute('action') || form.action, [
            '/login',
            '/registro-equipo',
            '/logout',
        ]);

        if (basePath !== '' || normalizePath(form.getAttribute('action') || form.action).endsWith('/logout')) {
            return basePath;
        }
    }

    const pathname = normalizePath(window.location.pathname);
    const pathnamePrefixes = ['/login', '/registro-equipo', '/logout'];

    for (const suffix of pathnamePrefixes) {
        if (pathname === suffix) {
            return '';
        }

        if (pathname.endsWith(suffix)) {
            return pathname.slice(0, -suffix.length);
        }
    }

    const segments = pathname.split('/').filter(Boolean);
    if (segments.length > 0) {
        return `/${segments[0]}`;
    }

    return '';
};

const buildCurrentOriginAction = (routePath) => {
    const basePath = extractAppBasePath();

    return `${window.location.origin}${basePath}${normalizePath(routePath)}`;
};

const normalizeFormAction = (selector, routePath) => {
    const form = document.querySelector(selector);
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    const expectedAction = buildCurrentOriginAction(routePath);

    try {
        const currentAction = new URL(form.action || form.getAttribute('action') || '', window.location.href);
        if (currentAction.href === expectedAction) {
            return;
        }
    } catch {
        // Fall through and overwrite malformed actions with the current-origin target.
    }

    form.action = expectedAction;
    form.setAttribute('action', expectedAction);
};

normalizeFormAction('.auth-login-card form', '/login');
normalizeFormAction('.device-registration-form', '/registro-equipo');
applyAuthThemePreference(readAuthThemePreference(), { persist: false });

if (authThemeToggles.length > 0) {
    authThemeToggles.forEach((button) => {
        if (!(button instanceof HTMLButtonElement)) {
            return;
        }

        button.addEventListener('click', () => {
            const nextValue = !document.documentElement.classList.contains('is-pos-dark-mode');
            applyAuthThemePreference(nextValue, { persist: true });
            window.dispatchEvent(new CustomEvent('bis:pos-theme-change', {
                detail: { enabled: nextValue },
            }));
        });
    });
}

document.querySelectorAll('.js-confirm-logout').forEach((form) => {
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    const expectedAction = buildCurrentOriginAction('/logout');

    try {
        const currentAction = new URL(form.action || form.getAttribute('action') || '', window.location.href);
        if (currentAction.href === expectedAction) {
            return;
        }
    } catch {
        // Fall through and overwrite malformed actions with the current-origin target.
    }

    form.action = expectedAction;
    form.setAttribute('action', expectedAction);
});

if (passwordToggles.length > 0) {
    passwordToggles.forEach((button) => {
        if (!(button instanceof HTMLButtonElement)) {
            return;
        }

        const targetId = button.dataset.target || '';
        const input = targetId ? document.getElementById(targetId) : null;
        if (!(input instanceof HTMLInputElement)) {
            return;
        }

        const icon = button.querySelector('i');
        const showLabel = button.dataset.showLabel || 'Mostrar contrasena';
        const hideLabel = button.dataset.hideLabel || 'Ocultar contrasena';

        const syncState = () => {
            const isVisible = input.type === 'text';
            button.setAttribute('aria-pressed', isVisible ? 'true' : 'false');
            button.setAttribute('aria-label', isVisible ? hideLabel : showLabel);
            button.setAttribute('title', isVisible ? hideLabel : showLabel);

            if (icon instanceof HTMLElement) {
                icon.classList.toggle('bi-eye', !isVisible);
                icon.classList.toggle('bi-eye-slash', isVisible);
            }
        };

        button.addEventListener('click', () => {
            input.type = input.type === 'password' ? 'text' : 'password';
            syncState();
        });

        syncState();
    });
}

if (registrationRedirectBridge instanceof HTMLElement) {
    const targetUrl = String(registrationRedirectBridge.dataset.deviceRegistrationRedirect || '').trim();
    const delay = Number.parseInt(String(registrationRedirectBridge.dataset.deviceRegistrationDelay || '350'), 10);

    if (targetUrl !== '') {
        window.setTimeout(() => {
            window.location.replace(targetUrl);
        }, Number.isFinite(delay) ? delay : 350);
    }
}
