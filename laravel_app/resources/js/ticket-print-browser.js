import { toPng } from 'html-to-image';
import JsBarcode from 'jsbarcode';
import QRCode from 'qrcode';

const root = document.querySelector('[data-ticket-print-page]');

if (root instanceof HTMLElement) {
    const resolvePrintWidthMm = () => {
        const paper = root.querySelector('.ticket-preview-paper');
        if (!(paper instanceof HTMLElement)) {
            return 58;
        }

        return paper.classList.contains('is-width-80') ? 80 : 58;
    };

    const renderQrBlocks = async () => {
        const nodes = Array.from(root.querySelectorAll('.js-ticket-print-qr'));
        await Promise.all(nodes.map(async (node) => {
            if (!(node instanceof HTMLElement)) {
                return;
            }

            const text = String(node.dataset.ticketQr || '').trim();
            const size = Number.parseInt(String(node.dataset.ticketCodeSize || '96'), 10);
            if (!text) {
                return;
            }

            const canvas = document.createElement('canvas');
            await QRCode.toCanvas(canvas, text, {
                width: Number.isFinite(size) ? size : 96,
                margin: 1,
                color: {
                    dark: '#111827',
                    light: '#ffffff',
                },
            });
            canvas.style.width = `${Number.isFinite(size) ? size : 96}px`;
            canvas.style.height = `${Number.isFinite(size) ? size : 96}px`;

            node.replaceChildren(canvas);
        }));
    };

    const normalizeBarcodeValue = (value) =>
        String(value || '')
            .trim()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toUpperCase()
            .replace(/\s+/g, ' ')
            .replace(/[^0-9A-Z \-.\$\/+\%]/g, '-')
            .replace(/^[ -*]+|[ -*]+$/g, '');

    const resolveBarcodeHeight = (size) => Math.max(44, Math.min(124, Math.round(size * 0.58)));
    const resolveBarcodeWidth = (size) => (size >= 168 ? 3 : 2);

    const renderBarcodeBlocks = () => {
        const nodes = Array.from(root.querySelectorAll('.js-ticket-print-barcode'));
        nodes.forEach((node) => {
            if (!(node instanceof HTMLElement)) {
                return;
            }

            const text = normalizeBarcodeValue(node.dataset.ticketBarcode || '');
            const size = Number.parseInt(String(node.dataset.ticketCodeSize || '96'), 10);
            if (!text) {
                return;
            }

            const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            JsBarcode(svg, text, {
                format: 'CODE39',
                displayValue: false,
                margin: 0,
                background: '#ffffff',
                lineColor: '#111827',
                width: resolveBarcodeWidth(Number.isFinite(size) ? size : 96),
                height: resolveBarcodeHeight(Number.isFinite(size) ? size : 96),
            });
            svg.classList.add('ticket-paper-barcode-svg');
            node.replaceChildren(svg);
        });
    };

    const removeRasterStage = () => {
        const stage = root.querySelector('.js-ticket-print-raster-stage');
        if (stage instanceof HTMLElement) {
            stage.remove();
        }
        root.classList.remove('is-raster-print');
    };

    const buildRasterStyle = (widthMm) => {
        const style = document.createElement('style');
        style.className = 'js-ticket-print-raster-style';
        style.textContent = `
            .js-ticket-print-raster-stage {
                display: none;
            }

            @media print {
                body.ticket-print-page.is-raster-print .ticket-print-shell {
                    display: none !important;
                }

                body.ticket-print-page.is-raster-print .js-ticket-print-raster-stage {
                    display: block !important;
                    margin: 0 !important;
                    padding: 0 !important;
                }

                body.ticket-print-page.is-raster-print .js-ticket-print-raster-copy {
                    margin: 0 !important;
                    padding: 0 !important;
                    break-after: page;
                    page-break-after: always;
                }

                body.ticket-print-page.is-raster-print .js-ticket-print-raster-copy:last-child {
                    break-after: auto;
                    page-break-after: auto;
                }

                body.ticket-print-page.is-raster-print .js-ticket-print-raster-image {
                    display: block !important;
                    width: ${widthMm}mm !important;
                    max-width: ${widthMm}mm !important;
                    margin: 0 !important;
                    padding: 0 !important;
                    height: auto !important;
                }
            }
        `;

        return style;
    };

    const ensureRasterStage = async () => {
        removeRasterStage();

        const widthMm = resolvePrintWidthMm();
        const stage = document.createElement('section');
        stage.className = 'js-ticket-print-raster-stage';

        const papers = Array.from(root.querySelectorAll('.ticket-print-copy .ticket-preview-paper'));
        for (const paper of papers) {
            if (!(paper instanceof HTMLElement)) {
                continue;
            }

            const rect = paper.getBoundingClientRect();
            const width = Math.max(Math.ceil(rect.width), paper.scrollWidth, paper.offsetWidth, 320);
            const height = Math.max(Math.ceil(rect.height), paper.scrollHeight, paper.offsetHeight, 320);
            const dataUrl = await toPng(paper, {
                cacheBust: true,
                backgroundColor: '#ffffff',
                pixelRatio: Math.max(2, window.devicePixelRatio || 1),
                width,
                height,
                style: {
                    margin: '0',
                    transform: 'none',
                    boxShadow: 'none',
                },
            });

            const wrapper = document.createElement('article');
            wrapper.className = 'js-ticket-print-raster-copy';

            const image = document.createElement('img');
            image.className = 'js-ticket-print-raster-image';
            image.alt = 'Ticket listo para impresion';
            image.src = dataUrl;

            wrapper.appendChild(image);
            stage.appendChild(wrapper);
        }

        const existingStyle = root.querySelector('.js-ticket-print-raster-style');
        if (existingStyle instanceof HTMLElement) {
            existingStyle.remove();
        }

        root.appendChild(buildRasterStyle(widthMm));
        root.appendChild(stage);
        root.classList.add('is-raster-print');
        document.body.classList.add('is-raster-print');
    };

    const cleanupAfterPrint = () => {
        document.body.classList.remove('is-raster-print');
        removeRasterStage();
    };

    const triggerPrint = async () => {
        await renderQrBlocks();
        renderBarcodeBlocks();
        await ensureRasterStage();
        window.setTimeout(() => {
            window.print();
        }, 140);
    };

    const bindManualPrint = () => {
        root.querySelectorAll('.js-ticket-print-now').forEach((node) => {
            if (!(node instanceof HTMLButtonElement)) {
                return;
            }

            node.addEventListener('click', () => {
                void triggerPrint();
            });
        });
    };

    window.addEventListener('afterprint', cleanupAfterPrint);
    bindManualPrint();

    if (String(root.dataset.ticketAutoPrint || '0') === '1') {
        if (document.fonts?.ready) {
            document.fonts.ready
                .catch(() => undefined)
                .finally(() => {
                    void triggerPrint();
                });
        } else {
            void triggerPrint();
        }
    } else {
        void renderQrBlocks();
        renderBarcodeBlocks();
    }
}
