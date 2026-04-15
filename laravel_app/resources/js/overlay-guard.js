const modalSelector = '.modal.show, .modal[aria-modal="true"], .modal.fade.showing, .modal.fade.hiding';
const backdropSelector = '.modal-backdrop';
const portaledModalRegistry = new Map();

const shouldPortalBootstrapModal = (modal) => {
    const body = document.body;
    if (!(body instanceof HTMLBodyElement) || !(modal instanceof HTMLElement)) {
        return false;
    }

    if (!body.classList.contains('app-body') || body.classList.contains('app-body-pos')) {
        return false;
    }

    if (body.classList.contains('app-body-embed')) {
        return false;
    }

    if (!modal.classList.contains('modal') || modal.dataset.modalPortal === 'off') {
        return false;
    }

    return modal.parentElement !== body;
};

const hasOpenBootstrapModal = () => document.querySelector(modalSelector) instanceof HTMLElement;

const hasOpenSweetAlert = () => {
    if (document.querySelector('.swal2-container.swal2-shown') instanceof HTMLElement) {
        return true;
    }
    try {
        const popup = window.top?.BISAlerts?.getPopup?.();
        return Boolean(
            popup
            && popup.nodeType === 1
            && typeof popup.closest === 'function'
            && popup.closest('.swal2-container.swal2-shown')
        );
    } catch {
        return false;
    }
};

const cleanupOrphanOverlays = () => {
    window.setTimeout(() => {
        if (hasOpenBootstrapModal() || hasOpenSweetAlert()) return;

        document.querySelectorAll(backdropSelector).forEach((backdrop) => {
            if (backdrop instanceof HTMLElement) {
                backdrop.remove();
            }
        });
        document.body?.classList.remove('modal-open');
        document.body?.style.removeProperty('overflow');
        document.body?.style.removeProperty('padding-right');
    }, 450);
};

const portalBootstrapModal = (modal) => {
    if (!shouldPortalBootstrapModal(modal) || portaledModalRegistry.has(modal)) {
        return;
    }

    const parent = modal.parentNode;
    if (!(parent instanceof Node)) {
        return;
    }

    portaledModalRegistry.set(modal, {
        parent,
        nextSibling: modal.nextSibling instanceof Node ? modal.nextSibling : null,
    });
    document.body.appendChild(modal);
    modal.dataset.modalPortaled = '1';
};

const restoreBootstrapModal = (modal) => {
    if (!(modal instanceof HTMLElement)) {
        return;
    }

    const snapshot = portaledModalRegistry.get(modal);
    if (!snapshot) {
        return;
    }

    portaledModalRegistry.delete(modal);
    delete modal.dataset.modalPortaled;

    const parent = snapshot.parent instanceof Node ? snapshot.parent : null;
    const nextSibling = snapshot.nextSibling instanceof Node ? snapshot.nextSibling : null;

    if (parent && parent.isConnected) {
        if (nextSibling && nextSibling.parentNode === parent) {
            parent.insertBefore(modal, nextSibling);
            return;
        }

        parent.appendChild(modal);
        return;
    }

    if (!modal.matches('.show, [aria-modal="true"]')) {
        modal.remove();
    }
};

const cleanupDetachedPortaledModals = () => {
    for (const [modal, snapshot] of portaledModalRegistry.entries()) {
        if (!(modal instanceof HTMLElement)) {
            portaledModalRegistry.delete(modal);
            continue;
        }

        const parent = snapshot.parent instanceof Node ? snapshot.parent : null;
        const parentConnected = Boolean(parent && parent.isConnected);
        const modalVisible = modal.matches('.show, [aria-modal="true"]');

        if (!parentConnected && !modalVisible) {
            modal.remove();
            portaledModalRegistry.delete(modal);
        }
    }
};

document.addEventListener('show.bs.modal', (event) => {
    portalBootstrapModal(event.target);
}, true);
document.addEventListener('hidden.bs.modal', (event) => {
    restoreBootstrapModal(event.target);
    cleanupDetachedPortaledModals();
    cleanupOrphanOverlays();
}, true);
document.addEventListener('hide.bs.modal', cleanupOrphanOverlays, true);
window.addEventListener('focus', () => {
    cleanupDetachedPortaledModals();
    cleanupOrphanOverlays();
});
window.addEventListener('pageshow', () => {
    cleanupDetachedPortaledModals();
    cleanupOrphanOverlays();
});
window.addEventListener('bis:app-content-mounted', cleanupDetachedPortaledModals);

if (typeof MutationObserver !== 'undefined') {
    const observer = new MutationObserver(() => {
        cleanupDetachedPortaledModals();
        if (document.querySelector(backdropSelector) instanceof HTMLElement) {
            cleanupOrphanOverlays();
        }
    });
    observer.observe(document.documentElement, { childList: true, subtree: true });
}
