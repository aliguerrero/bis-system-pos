const initDeviceAccessGuard = () => {
    const body = document.body;
    if (!(body instanceof HTMLBodyElement)) return;
    if (String(body.dataset.deviceAccessGuardEnabled || '0') !== '1') return;
    if (body.dataset.deviceAccessGuardReady === '1') return;

    const statusUrl = String(body.dataset.deviceAccessStatusUrl || '').trim();
    const loginUrl = String(body.dataset.deviceAccessLoginUrl || '').trim();
    const logoutUrl = String(body.dataset.deviceAccessLogoutUrl || '').trim();
    if (statusUrl === '' || loginUrl === '' || logoutUrl === '') {
        return;
    }

    body.dataset.deviceAccessGuardReady = '1';

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const pollIntervalMs = 2500;
    const jsonHeaders = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': csrfToken,
    };

    const toPositiveInt = (value, fallback = 10) => {
        const parsed = Number.parseInt(String(value || ''), 10);
        return Number.isFinite(parsed) && parsed > 0 ? parsed : fallback;
    };

    const overlay = document.createElement('div');
    overlay.className = 'device-access-lock';
    overlay.hidden = true;
    overlay.innerHTML = `
        <div class="device-access-lock__backdrop"></div>
        <section class="device-access-lock__dialog" role="alertdialog" aria-modal="true" aria-labelledby="deviceAccessLockTitle" aria-describedby="deviceAccessLockMessage">
            <div class="device-access-lock__icon" aria-hidden="true">
                <i class="bi bi-shield-lock-fill"></i>
            </div>
            <div class="device-access-lock__copy">
                <span class="device-access-lock__kicker">Seguridad del equipo</span>
                <h2 id="deviceAccessLockTitle" class="device-access-lock__title">Equipo bloqueado</h2>
                <p id="deviceAccessLockMessage" class="device-access-lock__message">La sesion se cerrara para proteger el sistema.</p>
            </div>
            <div class="device-access-lock__countdown">
                <span class="device-access-lock__count-label">Cierre automatico en</span>
                <strong class="device-access-lock__count-value">10 s</strong>
            </div>
            <p class="device-access-lock__footnote">Guarda cualquier informacion pendiente desde otro equipo autorizado.</p>
        </section>
    `.trim();
    document.body.appendChild(overlay);

    const ui = {
        title: overlay.querySelector('.device-access-lock__title'),
        message: overlay.querySelector('.device-access-lock__message'),
        count: overlay.querySelector('.device-access-lock__count-value'),
    };

    const state = {
        pollTimer: 0,
        countdownTimer: 0,
        locked: false,
        loggingOut: false,
        remaining: 0,
        status: '',
    };

    const stopPolling = () => {
        window.clearInterval(state.pollTimer);
        state.pollTimer = 0;
    };

    const stopCountdown = () => {
        window.clearInterval(state.countdownTimer);
        state.countdownTimer = 0;
    };

    const redirectToLogin = () => {
        try {
            if (window.top && window.top !== window && window.top.location) {
                window.top.location.href = loginUrl;
                return;
            }
        } catch {
            // Ignore frame access issues and redirect locally instead.
        }

        window.location.href = loginUrl;
    };

    const performLogout = async () => {
        if (state.loggingOut) return;
        state.loggingOut = true;

        try {
            await fetch(logoutUrl, {
                method: 'POST',
                headers: jsonHeaders,
                credentials: 'same-origin',
            });
        } catch {
            // Ignore logout transport failures and continue to login.
        }

        redirectToLogin();
    };

    const renderCountdown = () => {
        if (ui.count instanceof HTMLElement) {
            ui.count.textContent = `${Math.max(0, state.remaining)} s`;
        }
    };

    const startCountdown = (seconds) => {
        state.remaining = toPositiveInt(seconds, 10);
        renderCountdown();
        stopCountdown();

        state.countdownTimer = window.setInterval(() => {
            state.remaining -= 1;
            renderCountdown();

            if (state.remaining <= 0) {
                stopCountdown();
                void performLogout();
            }
        }, 1000);
    };

    const showLock = (payload) => {
        if (state.locked) return;

        state.locked = true;
        state.status = String(payload?.status || payload?.reason || 'blocked').trim() || 'blocked';
        document.documentElement.classList.add('device-access-lock-active');
        document.body.classList.add('device-access-lock-active');
        overlay.hidden = false;

        if (ui.title instanceof HTMLElement) {
            ui.title.textContent = String(payload?.title || (state.status === 'deleted' ? 'Equipo eliminado' : 'Equipo bloqueado')).trim()
                || (state.status === 'deleted' ? 'Equipo eliminado' : 'Equipo bloqueado');
        }
        if (ui.message instanceof HTMLElement) {
            ui.message.textContent = String(payload?.message || '').trim()
                || (state.status === 'deleted'
                    ? 'Este equipo fue eliminado del registro de seguridad. La sesion se cerrara automaticamente para proteger el sistema.'
                    : 'El acceso de este equipo fue bloqueado desde monitoreo de seguridad. La sesion se cerrara automaticamente para proteger el sistema.');
        }

        stopPolling();
        startCountdown(payload?.countdown);
    };

    const inspectInitialDirective = () => {
        const initialStatus = String(body.dataset.deviceAccessInitialStatus || '').trim();
        if (initialStatus === '') {
            return false;
        }

        showLock({
            status: initialStatus,
            title: String(body.dataset.deviceAccessInitialTitle || '').trim(),
            message: String(body.dataset.deviceAccessInitialMessage || '').trim(),
            countdown: toPositiveInt(body.dataset.deviceAccessInitialCountdown, 10),
        });

        return true;
    };

    const pollStatus = async () => {
        if (state.locked || state.loggingOut) return;

        try {
            const response = await fetch(statusUrl, {
                method: 'GET',
                headers: jsonHeaders,
                credentials: 'same-origin',
            });

            if (response.status === 401) {
                stopPolling();
                return;
            }

            const payload = await response.json().catch(() => ({}));
            if (response.status === 423 || payload?.restricted === true) {
                showLock(payload);
            }
        } catch {
            // Keep silent and retry on next poll.
        }
    };

    if (!inspectInitialDirective()) {
        void pollStatus();
    }

    state.pollTimer = window.setInterval(() => {
        void pollStatus();
    }, pollIntervalMs);
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initDeviceAccessGuard, { once: true });
} else {
    initDeviceAccessGuard();
}
