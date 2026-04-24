import './bootstrap';
import './pwa';
import './autofill-guard';
import './overlay-guard';
import './device-access-guard';
import './app-shell-nav';
import './alerts';
import './auth-login';
import './numeric-input-clear';
import './app-shell-controls';

const lazyModules = [
    { key: 'dashboard', selectors: ['#dashboard-root'], load: () => import('./dashboard') },
    { key: 'configuracion-maestras', selectors: ['#master-config-app'], load: () => import('./configuracion-maestras') },
    { key: 'configuracion-sucursales', selectors: ['#sucursales-crud'], load: () => import('./configuracion-sucursales') },
    { key: 'configuracion-impresoras-pos', selectors: ['#printer-config-app'], load: () => import('./configuracion-impresoras-pos') },
    { key: 'configuracion-tickets-termicos', selectors: ['#ticket-thermal-config-app'], load: () => import('./configuracion-tickets-termicos') },
    { key: 'configuracion-tickets-cierre-caja', selectors: ['#cash-close-ticket-config-app'], load: () => import('./configuracion-tickets-cierre-caja') },
    { key: 'configuracion-tienda-online', selectors: ['#tienda-online-config-app'], load: () => import('./configuracion-tienda-online') },
    { key: 'tienda-online-operacion', selectors: ['#tienda-online-operations-app'], load: () => import('./tienda-online-operacion') },
    { key: 'productos', selectors: ['#productos-app'], load: () => import('./productos') },
    { key: 'inventario-hub', selectors: ['#inventario-hub-app'], load: () => import('./inventario-hub') },
    { key: 'inventario-componentes', selectors: ['#componentes-app'], load: () => import('./inventario-componentes') },
    { key: 'inventario-stock', selectors: ['#stock-app'], load: () => import('./inventario-stock') },
    { key: 'inventario-movimientos', selectors: ['#movimientos-app'], load: () => import('./inventario-movimientos') },
    { key: 'inventario-transferencias', selectors: ['#transferencias-app'], load: () => import('./inventario-transferencias') },
    { key: 'inventario-proveedores', selectors: ['#proveedores-app'], load: () => import('./inventario-proveedores') },
    { key: 'inventario-lector-remoto', selectors: ['#remote-scanner-app'], load: () => import('./inventario-lector-remoto') },
    { key: 'inventario-equipos-monitor', selectors: ['#equipos-monitor-app'], load: () => import('./inventario-equipos-monitor') },
    { key: 'inventario-equipos-agent', selectors: ['#equipos-monitor-agent-app'], load: () => import('./inventario-equipos-agent') },
    { key: 'inventario-etiquetas', selectors: ['#inventario-etiquetas-app'], load: () => import('./inventario-etiquetas') },
    { key: 'remote-scanner-bridge', selectors: ['#remote-scanner-app', '#ventas-pos-app'], load: () => import('./remote-scanner-bridge') },
    { key: 'clientes', selectors: ['#clientes-app'], load: () => import('./clientes') },
    { key: 'seguridad-usuarios', selectors: ['#seguridad-usuarios-app'], load: () => import('./seguridad-usuarios') },
    { key: 'seguridad-roles', selectors: ['#seguridad-roles-app'], load: () => import('./seguridad-roles') },
    { key: 'seguridad-auditoria', selectors: ['#seguridad-auditoria-app'], load: () => import('./seguridad-auditoria') },
    { key: 'seguridad-intentos-acceso', selectors: ['#seguridad-intentos-app'], load: () => import('./seguridad-intentos-acceso') },
    { key: 'header-rates', selectors: ['#quickRatesModal'], load: () => import('./header-rates') },
    { key: 'header-admin-requests', selectors: ['#posAdminRequestsModal'], load: () => import('./header-admin-requests') },
    { key: 'ventas-panel', selectors: ['#ventas-pos-app'], load: () => import('./ventas-panel') },
    { key: 'ventas-hub', selectors: ['#ventas-hub-app'], load: () => import('./ventas-hub') },
    { key: 'module-hub', selectors: ['[data-module-hub="1"]'], load: () => import('./module-hub') },
    { key: 'ventas-administracion', selectors: ['#ventas-admin-app'], load: () => import('./ventas-administracion') },
    { key: 'ventas-pagos', selectors: ['#ventas-cobros-app'], load: () => import('./ventas-pagos') },
    { key: 'ventas-cierre-z', selectors: ['#ventas-cierre-z-app'], load: () => import('./ventas-cierre-z') },
    { key: 'ventas-notas', selectors: ['#ventas-notas-app'], load: () => import('./ventas-notas') },
    { key: 'ventas-igtf', selectors: ['#ventas-igtf-app'], load: () => import('./ventas-igtf') },
    { key: 'reportes-ventas', selectors: ['#reportes-ventas-app', '#reportes-ventas-preview'], load: () => import('./reportes-ventas') },
    { key: 'reportes-inventario', selectors: ['#reportes-inventario-app', '#reportes-inventario-preview'], load: () => import('./reportes-inventario') },
    { key: 'reportes-finanzas', selectors: ['#reportes-finanzas-app', '#reportes-finanzas-preview'], load: () => import('./reportes-finanzas') },
    { key: 'tienda-publica', selectors: ['#tienda-public-app'], load: () => import('./tienda-publica') },
    { key: 'tienda-delivery', selectors: ['#tienda-delivery-app'], load: () => import('./tienda-delivery') },
];

const loadedLazyModules = new Map();

const scopeHasSelector = (scope, selector) => {
    if (scope instanceof Element && scope.matches(selector)) {
        return true;
    }

    if (scope instanceof Document || scope instanceof DocumentFragment || scope instanceof Element) {
        return scope.querySelector(selector) instanceof Element;
    }

    return false;
};

const loadLazyModule = (moduleDefinition) => {
    if (loadedLazyModules.has(moduleDefinition.key)) {
        return loadedLazyModules.get(moduleDefinition.key);
    }

    const promise = moduleDefinition.load().catch((error) => {
        loadedLazyModules.delete(moduleDefinition.key);
        console.error(`No se pudo cargar el modulo ${moduleDefinition.key}.`, error);
    });

    loadedLazyModules.set(moduleDefinition.key, promise);

    return promise;
};

const loadMatchingLazyModules = (scope = document) => {
    lazyModules.forEach((moduleDefinition) => {
        const shouldLoad = moduleDefinition.selectors.some((selector) => scopeHasSelector(scope, selector));
        if (shouldLoad) {
            loadLazyModule(moduleDefinition);
        }
    });
};

const onDomReady = (callback) => {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', callback, { once: true });
        return;
    }

    callback();
};

onDomReady(() => loadMatchingLazyModules(document));

window.addEventListener('bis:app-content-mounted', (event) => {
    const scope = event?.detail?.root instanceof HTMLElement ? event.detail.root : document;
    loadMatchingLazyModules(scope);
});

document.addEventListener('inventario:tab-mounted', (event) => {
    const scope = event?.detail?.container instanceof HTMLElement ? event.detail.container : document;
    loadMatchingLazyModules(scope);
});

const posThemeStorageKey = 'bis_pos_theme_dark_v1';

const applyPosThemePreference = (forcedValue = null) => {
    const body = document.body;
    if (!(body instanceof HTMLBodyElement)) return;

    const scopedToSales = body.dataset.posThemeScope === '1';
    let enabled = forcedValue;
    if (enabled === null) {
        try {
            enabled = window.localStorage.getItem(posThemeStorageKey) === '1';
        } catch {
            enabled = false;
        }
    }

    const allowTheme = scopedToSales || body.classList.contains('app-body') || body.classList.contains('auth-body');
    const active = allowTheme && Boolean(enabled);
    body.classList.toggle('is-pos-dark-mode', active);
    document.documentElement.classList.toggle('is-pos-dark-mode', active);
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => applyPosThemePreference(), { once: true });
} else {
    applyPosThemePreference();
}

window.addEventListener('storage', (event) => {
    if (event.key !== posThemeStorageKey) return;
    applyPosThemePreference(event.newValue === '1');
});

window.addEventListener('bis:pos-theme-change', (event) => {
    const nextValue = typeof event?.detail?.enabled === 'boolean'
        ? event.detail.enabled
        : null;
    applyPosThemePreference(nextValue);
});
