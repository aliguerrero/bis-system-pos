import Swal from 'sweetalert2';
import { Notyf } from 'notyf';
import 'sweetalert2/dist/sweetalert2.min.css';
import 'notyf/notyf.min.css';

const fireLocalAlert = (options) => Swal.fire(options);
const ALERT_OPEN_CLASS = 'bis-alert-open';
const ALERT_OPEN_DATA_KEY = 'bisAlertOpenCount';
const ALERT_KEYBOARD_Z_INDEX = '2147483606';
const ALERT_KEYBOARD_Z_DATA_KEY = 'bisAlertPrevZIndex';
const ALERT_KEYBOARD_POSITION_DATA_KEY = 'bisAlertPrevDock';
const ALERT_POPUP_TRANSFORM_DATA_KEY = 'bisAlertPrevTransform';

const isElementNode = (node, view = null) => {
    if (!node || node.nodeType !== 1) {
        return false;
    }

    if (!view?.Element) {
        return true;
    }

    return node instanceof view.Element;
};

const isVisibleElement = (node) => {
    if (!isElementNode(node, node?.ownerDocument?.defaultView) || !(node instanceof (node.ownerDocument?.defaultView?.HTMLElement || HTMLElement))) {
        return false;
    }

    const view = node.ownerDocument?.defaultView;
    if (!view) {
        return false;
    }

    const styles = view.getComputedStyle(node);
    return !node.hidden
        && styles.display !== 'none'
        && styles.visibility !== 'hidden'
        && styles.opacity !== '0'
        && (node.offsetWidth > 0 || node.offsetHeight > 0);
};

const restoreDockedAlertKeyboardOnDocument = (doc) => {
    if (!(doc instanceof Document)) {
        return;
    }

    const view = doc.defaultView;
    if (!view?.HTMLElement) {
        return;
    }

    doc.querySelectorAll('.js-app-shell-virtual-keyboard, .js-pos-virtual-keyboard').forEach((node) => {
        if (!(node instanceof view.HTMLElement)) {
            return;
        }

        const snapshot = node.dataset[ALERT_KEYBOARD_POSITION_DATA_KEY];
        if (!snapshot) {
            return;
        }

        try {
            const previous = JSON.parse(snapshot);
            node.style.left = String(previous?.left || '');
            node.style.top = String(previous?.top || '');
            node.style.right = String(previous?.right || '');
            node.style.bottom = String(previous?.bottom || '');
        } catch {
            node.style.removeProperty('left');
            node.style.removeProperty('top');
            node.style.removeProperty('right');
            node.style.removeProperty('bottom');
        }

        delete node.dataset[ALERT_KEYBOARD_POSITION_DATA_KEY];
    });
};

const dispatchAlertStateChangeOnDocument = (doc, open) => {
    if (!(doc instanceof Document)) {
        return;
    }

    const view = doc.defaultView;
    const EventCtor = view?.CustomEvent || CustomEvent;
    doc.dispatchEvent(new EventCtor('bis:alert-open-state-changed', {
        detail: {
            open: Boolean(open),
        },
    }));
};

const dockAlertKeyboardNearViewportBottom = (doc) => {
    if (!(doc instanceof Document)) {
        return null;
    }

    const view = doc.defaultView;
    if (!view?.HTMLElement || !(doc.body instanceof HTMLBodyElement)) {
        return null;
    }

    let activeKeyboard = null;
    const viewportWidth = Math.max(view.innerWidth || 0, doc.documentElement?.clientWidth || 0);
    const viewportHeight = Math.max(view.innerHeight || 0, doc.documentElement?.clientHeight || 0);

    doc.querySelectorAll('.js-app-shell-virtual-keyboard, .js-pos-virtual-keyboard').forEach((node) => {
        if (!(node instanceof view.HTMLElement) || !isVisibleElement(node)) {
            return;
        }

        if (!(ALERT_KEYBOARD_POSITION_DATA_KEY in node.dataset)) {
            node.dataset[ALERT_KEYBOARD_POSITION_DATA_KEY] = JSON.stringify({
                left: node.style.left || '',
                top: node.style.top || '',
                right: node.style.right || '',
                bottom: node.style.bottom || '',
            });
        }

        const rect = node.getBoundingClientRect();
        const keyboardWidth = Math.max(Math.round(rect.width || node.offsetWidth || 0), 260);
        const keyboardHeight = Math.max(Math.round(rect.height || node.offsetHeight || 0), 180);
        const nextLeft = Math.max(12, Math.round((viewportWidth - keyboardWidth) / 2));
        const nextTop = Math.max(12, viewportHeight - keyboardHeight - 16);

        node.style.left = `${nextLeft}px`;
        node.style.top = `${nextTop}px`;
        node.style.right = 'auto';
        node.style.bottom = 'auto';

        if (activeKeyboard === null) {
            activeKeyboard = node;
        }
    });

    return activeKeyboard;
};

const shiftPopupAwayFromKeyboard = (popup, keyboardNode) => {
    if (!(popup instanceof HTMLElement) || !(keyboardNode instanceof HTMLElement)) {
        return;
    }

    const view = popup.ownerDocument?.defaultView;
    if (!view) {
        return;
    }

    if (!(ALERT_POPUP_TRANSFORM_DATA_KEY in popup.dataset)) {
        popup.dataset[ALERT_POPUP_TRANSFORM_DATA_KEY] = popup.style.transform || '';
    }

    const popupRect = popup.getBoundingClientRect();
    const keyboardRect = keyboardNode.getBoundingClientRect();
    const overlapX = popupRect.left < keyboardRect.right && popupRect.right > keyboardRect.left;
    const overlapY = popupRect.top < keyboardRect.bottom && popupRect.bottom > keyboardRect.top;
    const baseTransform = popup.dataset[ALERT_POPUP_TRANSFORM_DATA_KEY] || '';

    if (!overlapX || !overlapY) {
        popup.style.transform = baseTransform;
        return;
    }

    const gap = 16;
    const viewportHeight = Math.max(view.innerHeight || 0, popup.ownerDocument?.documentElement?.clientHeight || 0);
    const fitsAbove = keyboardRect.top >= (popupRect.height + (gap * 2));
    const fitsBelow = (viewportHeight - keyboardRect.bottom) >= (popupRect.height + (gap * 2));

    if (fitsAbove) {
        const shiftY = Math.round((keyboardRect.top - gap) - popupRect.bottom);
        popup.style.transform = [baseTransform, `translateY(${shiftY}px)`].filter(Boolean).join(' ');
        return;
    }

    if (fitsBelow) {
        const shiftY = Math.round((keyboardRect.bottom + gap) - popupRect.top);
        popup.style.transform = [baseTransform, `translateY(${shiftY}px)`].filter(Boolean).join(' ');
        return;
    }

    const overlapHeight = Math.max(0, Math.ceil(popupRect.bottom - keyboardRect.top) + gap);
    const maxUpwardShift = Math.max(0, popupRect.top - gap);
    const shiftY = -Math.min(overlapHeight, maxUpwardShift);
    popup.style.transform = [baseTransform, `translateY(${shiftY}px)`].filter(Boolean).join(' ');
};

const syncPromptPopupWithKeyboard = (popup) => {
    if (!(popup instanceof HTMLElement)) {
        return;
    }

    const ownerDocument = popup.ownerDocument || document;
    const keyboardNode = dockAlertKeyboardNearViewportBottom(ownerDocument);
    if (keyboardNode instanceof HTMLElement) {
        shiftPopupAwayFromKeyboard(popup, keyboardNode);
    }
};

const documentHostsVirtualKeyboard = (doc = document) => {
    if (!(doc instanceof Document)) {
        return false;
    }

    return isElementNode(doc.querySelector('.js-app-shell-virtual-keyboard, .js-pos-virtual-keyboard'), doc.defaultView);
};

const documentUsesAppKeyboard = (doc = document) => {
    if (!(doc instanceof Document) || !(doc.body instanceof HTMLBodyElement)) {
        return false;
    }

    return doc.body.classList.contains('pos-app-kb-mode');
};

const documentHasLocalFullscreen = (doc = document) => {
    if (!(doc instanceof Document)) {
        return false;
    }

    const nodes = [
        doc.documentElement instanceof HTMLElement ? doc.documentElement : null,
        doc.body instanceof HTMLBodyElement ? doc.body : null,
    ].filter(Boolean);

    return nodes.some((node) => Array.from(node.classList).some((className) => (
        className === 'app-body-shell-fullscreen'
        || className.endsWith('-local-fullscreen-open')
    )));
};

const shouldKeepAlertLocal = (options = {}) => {
    const hasPromptInput = typeof options?.input === 'string' && String(options.input).trim() !== '';
    if (!hasPromptInput) {
        return false;
    }

    if (!documentHostsVirtualKeyboard(document)) {
        return false;
    }

    return true;
};

const prepareAlertOptions = (options = {}) => {
    const originalDidOpen = typeof options?.didOpen === 'function' ? options.didOpen : null;
    const hasPromptInput = typeof options?.input === 'string' && String(options.input).trim() !== '';

    return {
        ...options,
        didOpen: (popup) => {
            const ownerDocument = popup?.ownerDocument || document;
            const ownerWindow = ownerDocument?.defaultView;

            if (isElementNode(popup, ownerWindow) && hasPromptInput && documentHostsVirtualKeyboard(ownerDocument)) {
                const ownerDocument = popup.ownerDocument || document;
                const ownerWindow = ownerDocument.defaultView;
                const container = typeof popup.closest === 'function'
                    ? popup.closest('.swal2-container')
                    : null;

                if (container && ownerWindow?.HTMLElement && container instanceof ownerWindow.HTMLElement) {
                    container.style.zIndex = '2147483604';
                }

                updateAlertKeyboardLayerOnDocument(ownerDocument, true);
                dispatchAlertStateChangeOnDocument(ownerDocument, true);
                [0, 90, 220].forEach((delay) => {
                    ownerWindow?.setTimeout(() => {
                        if (!popup.isConnected) {
                            return;
                        }
                        syncPromptPopupWithKeyboard(popup);
                    }, delay);
                });
            }

            if (originalDidOpen) {
                originalDidOpen(popup);
            }
        },
    };
};

const getAlertDocuments = () => {
    const documents = new Set();
    let currentWindow = window;

    while (currentWindow) {
        try {
            if (currentWindow.document) {
                documents.add(currentWindow.document);
            }
        } catch {
            break;
        }

        let parentWindow = null;
        try {
            parentWindow = currentWindow.parent;
        } catch {
            break;
        }

        if (!parentWindow || parentWindow === currentWindow) {
            break;
        }

        currentWindow = parentWindow;
    }

    return Array.from(documents);
};

const updateAlertStateOnDocument = (doc, delta) => {
    if (!(doc instanceof Document)) {
        return;
    }

    const root = doc.documentElement instanceof HTMLElement ? doc.documentElement : null;
    const body = doc.body instanceof HTMLBodyElement ? doc.body : null;
    const currentCount = Number.parseInt(String(body?.dataset?.[ALERT_OPEN_DATA_KEY] || root?.dataset?.[ALERT_OPEN_DATA_KEY] || '0'), 10) || 0;
    const nextCount = Math.max(0, currentCount + delta);
    const isOpen = nextCount > 0;

    [root, body].forEach((node) => {
        if (!(node instanceof HTMLElement)) {
            return;
        }

        if (isOpen) {
            node.dataset[ALERT_OPEN_DATA_KEY] = String(nextCount);
        } else {
            delete node.dataset[ALERT_OPEN_DATA_KEY];
        }

        node.classList.toggle(ALERT_OPEN_CLASS, isOpen);
    });
};

const updateAlertKeyboardLayerOnDocument = (doc, active) => {
    if (!(doc instanceof Document) || !(doc.body instanceof HTMLBodyElement)) {
        return;
    }

    const view = doc.defaultView;
    if (!view?.HTMLElement) {
        return;
    }

    doc.querySelectorAll('.js-app-shell-virtual-keyboard, .js-pos-virtual-keyboard').forEach((node) => {
        if (!(node instanceof view.HTMLElement)) {
            return;
        }

        if (active) {
            if (!(ALERT_KEYBOARD_Z_DATA_KEY in node.dataset)) {
                node.dataset[ALERT_KEYBOARD_Z_DATA_KEY] = node.style.zIndex || '';
            }
            node.style.zIndex = ALERT_KEYBOARD_Z_INDEX;
            if (node.parentElement === doc.body) {
                doc.body.appendChild(node);
            }
            return;
        }

        if (ALERT_KEYBOARD_Z_DATA_KEY in node.dataset) {
            const previous = node.dataset[ALERT_KEYBOARD_Z_DATA_KEY] || '';
            if (previous) {
                node.style.zIndex = previous;
            } else {
                node.style.removeProperty('z-index');
            }
            delete node.dataset[ALERT_KEYBOARD_Z_DATA_KEY];
        }
    });

    if (!active) {
        restoreDockedAlertKeyboardOnDocument(doc);
    }
};

const withAlertOpenState = async (callback) => {
    const docs = getAlertDocuments();
    docs.forEach((doc) => {
        updateAlertStateOnDocument(doc, 1);
        updateAlertKeyboardLayerOnDocument(doc, true);
        dispatchAlertStateChangeOnDocument(doc, true);
    });

    try {
        return await callback();
    } finally {
        docs.forEach((doc) => {
            updateAlertStateOnDocument(doc, -1);
            updateAlertKeyboardLayerOnDocument(doc, false);
            dispatchAlertStateChangeOnDocument(doc, false);
        });
    }
};

const resolveTopAlerts = (options = {}) => {
    if (shouldKeepAlertLocal(options)) {
        return null;
    }

    try {
        const topWindow = window.top;
        if (!topWindow || topWindow === window) return null;
        const topAlerts = topWindow.BISAlerts;
        return topAlerts && typeof topAlerts.__fireLocal === 'function' ? topAlerts : null;
    } catch {
        return null;
    }
};

const fireAlert = (options) => {
    return withAlertOpenState(() => {
        const normalizedOptions = prepareAlertOptions(options);
        const topAlerts = resolveTopAlerts(normalizedOptions);
        if (topAlerts) {
            return topAlerts.__fireLocal(normalizedOptions);
        }

        return fireLocalAlert(normalizedOptions);
    });
};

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

    fireAlert({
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

        fireAlert({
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
        return fireAlert({
            ...options,
            customClass: {
                ...customClass,
                container: [customClass.container, 'bis-alert-container'].filter(Boolean).join(' '),
            },
        });
    },
    __fireLocal: fireAlert,
    getPopup: () => Swal.getPopup(),
    showValidationMessage: (message) => Swal.showValidationMessage(message),
};

runFlashAlert();
bindLogoutConfirm();
