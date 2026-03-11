import Swal from 'sweetalert2';
import { Notyf } from 'notyf';
import 'sweetalert2/dist/sweetalert2.min.css';
import 'notyf/notyf.min.css';

const notyf = new Notyf({
    duration: 4200,
    position: { x: 'right', y: 'top' },
    dismissible: true,
    ripple: true,
    types: [
        {
            type: 'info',
            background: '#0ea5e9',
            icon: false,
        },
        {
            type: 'warning',
            background: '#f59e0b',
            icon: false,
        },
    ],
});

const showToast = (type, message) => {
    if (!message) {
        return;
    }

    if (type === 'success' || type === 'error' || type === 'info' || type === 'warning') {
        notyf.open({ type, message });
        return;
    }

    notyf.success(message);
};

const showModal = ({ type = 'info', title = '', message = '' }) => {
    if (!title && !message) {
        return;
    }

    Swal.fire({
        icon: type,
        title: title || 'Notificacion',
        text: message || '',
        confirmButtonText: 'Aceptar',
        confirmButtonColor: '#111827',
        customClass: {
            container: 'bis-alert-container',
        },
    });
};

const runFlashAlert = () => {
    const body = document.body;
    if (!body) {
        return;
    }

    const type = String(body.dataset.flashType || '').trim();
    const title = String(body.dataset.flashTitle || '').trim();
    const message = String(body.dataset.flashMessage || '').trim();
    const mode = String(body.dataset.flashMode || 'toast').trim().toLowerCase();

    if (!type && !title && !message) {
        return;
    }

    if (mode === 'modal') {
        showModal({ type: type || 'info', title, message });
        return;
    }

    if (title && message) {
        showToast(type || 'info', `${title}: ${message}`);
        return;
    }

    showToast(type || 'info', message || title);
};

const bindLogoutConfirm = () => {
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.classList.contains('js-confirm-logout')) {
            return;
        }

        if (form.dataset.confirmed === '1') {
            return;
        }

        event.preventDefault();

        Swal.fire({
            icon: 'question',
            title: 'Cerrar sesion',
            text: 'Se cerrara la sesion actual. Deseas continuar?',
            showCancelButton: true,
            confirmButtonText: 'Si, cerrar sesion',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#111827',
            cancelButtonColor: '#6b7280',
            customClass: {
                container: 'bis-alert-container',
            },
        }).then((result) => {
            if (!result.isConfirmed) {
                return;
            }
            form.dataset.confirmed = '1';
            form.submit();
        });
    });
};

window.BISAlerts = {
    toast: showToast,
    modal: showModal,
    confirm: (options = {}) => {
        const customClass = typeof options?.customClass === 'object' && options.customClass !== null
            ? options.customClass
            : {};
        return Swal.fire({
            ...options,
            customClass: {
                ...customClass,
                container: [customClass.container, 'bis-alert-container'].filter(Boolean).join(' '),
            },
        });
    },
};

runFlashAlert();
bindLogoutConfirm();
