const passwordToggles = document.querySelectorAll('.js-password-toggle');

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
