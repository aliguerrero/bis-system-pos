import './bootstrap';
import './pwa';
import './autofill-guard';
import './overlay-guard';
import './app-shell-nav';
import './dashboard';
import './configuracion-maestras';
import './configuracion-sucursales';
import './configuracion-impresoras-pos';
import './configuracion-tickets-termicos';
import './configuracion-tickets-cierre-caja';
import './configuracion-tienda-online';
import './tienda-online-operacion';
import './alerts';
import './auth-login';
import './productos';
import './inventario-hub';
import './inventario-componentes';
import './inventario-stock';
import './inventario-movimientos';
import './inventario-transferencias';
import './inventario-proveedores';
import './inventario-lector-remoto';
import './inventario-equipos-monitor';
import './inventario-etiquetas';
import './remote-scanner-bridge';
import './header-rates';
import './header-admin-requests';
import './ventas-panel';
import './ventas-hub';
import './module-hub';
import './ventas-administracion';
import './ventas-pagos';
import './ventas-cierre-z';
import './ventas-notas';
import './ventas-igtf';
import './tienda-publica';
import './tienda-delivery';
import './numeric-input-clear';
import './app-shell-controls';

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

    const allowTheme = scopedToSales || body.classList.contains('app-body');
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
