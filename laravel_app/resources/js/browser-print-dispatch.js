const frameRegistry = new Map();

export const launchBrowserPrintFrame = (url, key = 'default') => {
    const targetUrl = String(url || '').trim();
    if (!targetUrl) {
        return null;
    }

    const printUrl = new URL(targetUrl, window.location.href);
    printUrl.searchParams.set('autoprint', '1');
    printUrl.searchParams.set('embedded', '1');

    const current = frameRegistry.get(key);
    if (current instanceof HTMLIFrameElement) {
        current.remove();
        frameRegistry.delete(key);
    }

    const frame = document.createElement('iframe');
    frame.setAttribute('aria-hidden', 'true');
    frame.tabIndex = -1;
    frame.className = 'd-none';
    frame.style.width = '0';
    frame.style.height = '0';
    frame.style.border = '0';
    frame.src = printUrl.toString();

    document.body.appendChild(frame);
    frameRegistry.set(key, frame);

    window.setTimeout(() => {
        const active = frameRegistry.get(key);
        if (active === frame) {
            frame.remove();
            frameRegistry.delete(key);
        }
    }, 120000);

    return frame;
};
