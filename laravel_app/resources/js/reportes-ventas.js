import { toJpeg } from 'html-to-image';
import { playScannerSound } from './scanner-sound';

const escapeHtml = (value) => String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');

const formatNumber = (value, decimals = 0) => Number(value || 0).toLocaleString('es-VE', {
    minimumFractionDigits: decimals,
    maximumFractionDigits: decimals,
});

const safeText = (value, fallback = '-') => {
    const text = String(value ?? '').trim();
    return text !== '' ? text : fallback;
};

const alerts = () => window.BISAlerts || null;

const notify = (type, message) => {
    const text = String(message || '').trim();
    if (text === '') return;
    if (alerts()?.toast) {
        alerts().toast(type, text);
        return;
    }
    window.alert(text);
};

const parseJsonScript = (selector) => {
    const node = document.querySelector(selector);
    if (!(node instanceof HTMLScriptElement)) {
        return null;
    }

    try {
        return JSON.parse(node.textContent || '{}');
    } catch {
        return null;
    }
};

const isScannerSearchDevice = () => {
    const viewportWidth = Number(window.innerWidth || document.documentElement?.clientWidth || 0);
    const viewportHeight = Number(window.innerHeight || document.documentElement?.clientHeight || 0);
    const shortSide = Math.min(viewportWidth || 0, viewportHeight || 0);
    const coarsePointer = window.matchMedia('(pointer: coarse)').matches || window.matchMedia('(hover: none)').matches;
    const touchPoints = Number(navigator.maxTouchPoints || navigator.msMaxTouchPoints || 0);
    return (coarsePointer || touchPoints > 0) && shortSide > 0 && shortSide <= 1024;
};

const createEmptyChartMarkup = (message) => `
    <div class="reportes-ventas-chart-empty">
        <i class="bi bi-bar-chart-line" aria-hidden="true"></i>
        <span>${escapeHtml(message)}</span>
    </div>
`;

const buildLineChart = (points, seriesLabel) => {
    if (!Array.isArray(points) || points.length === 0) {
        return createEmptyChartMarkup('Sin datos para el grafico.');
    }

    const width = 480;
    const height = 220;
    const padding = 24;
    const usableWidth = width - (padding * 2);
    const usableHeight = height - (padding * 2);
    const values = points.map((point) => Number(point?.value || 0));
    const maxValue = Math.max(...values, 1);
    const stepX = points.length > 1 ? usableWidth / (points.length - 1) : usableWidth / 2;

    const chartPoints = points.map((point, index) => {
        const value = Number(point?.value || 0);
        const x = padding + (stepX * index);
        const y = padding + usableHeight - ((value / maxValue) * usableHeight);
        return {
            x,
            y,
            label: safeText(point?.short_label || point?.label, 'Dato'),
            fullLabel: safeText(point?.value_label, '0,00'),
            count: Number(point?.count || 0),
        };
    });

    const linePath = chartPoints
        .map((point, index) => `${index === 0 ? 'M' : 'L'} ${point.x.toFixed(2)} ${point.y.toFixed(2)}`)
        .join(' ');
    const areaPath = `${linePath} L ${(padding + usableWidth).toFixed(2)} ${(padding + usableHeight).toFixed(2)} L ${padding.toFixed(2)} ${(padding + usableHeight).toFixed(2)} Z`;

    return `
        <div class="reportes-ventas-chart-shell">
            <svg viewBox="0 0 ${width} ${height}" class="reportes-ventas-chart-svg" role="img" aria-label="${escapeHtml(seriesLabel)}">
                <defs>
                    <linearGradient id="rv-line-gradient" x1="0%" x2="0%" y1="0%" y2="100%">
                        <stop offset="0%" stop-color="rgba(29, 78, 216, 0.32)"></stop>
                        <stop offset="100%" stop-color="rgba(29, 78, 216, 0.02)"></stop>
                    </linearGradient>
                </defs>
                <path d="${areaPath}" fill="url(#rv-line-gradient)"></path>
                <path d="${linePath}" fill="none" stroke="#1d4ed8" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"></path>
                ${chartPoints.map((point) => `
                    <circle cx="${point.x}" cy="${point.y}" r="5.5" fill="#ffffff" stroke="#1d4ed8" stroke-width="3"></circle>
                `).join('')}
            </svg>
            <div class="reportes-ventas-chart-axis">
                ${chartPoints.map((point) => `<span>${escapeHtml(point.label)}</span>`).join('')}
            </div>
            <div class="reportes-ventas-chart-legend">
                ${chartPoints.slice(-3).map((point) => `
                    <span>
                        <strong>${escapeHtml(point.label)}</strong>
                        <small>${escapeHtml(point.fullLabel)} | ${formatNumber(point.count, 0)} ventas</small>
                    </span>
                `).join('')}
            </div>
        </div>
    `;
};

const buildBarChart = (points, seriesLabel) => {
    if (!Array.isArray(points) || points.length === 0) {
        return createEmptyChartMarkup('Sin datos para el grafico.');
    }

    const maxValue = Math.max(...points.map((point) => Number(point?.value || 0)), 1);

    return `
        <div class="reportes-ventas-bar-chart" role="img" aria-label="${escapeHtml(seriesLabel)}">
            ${points.map((point) => {
                const value = Number(point?.value || 0);
                const ratio = Math.max(10, Math.round((value / maxValue) * 100));
                return `
                    <article class="reportes-ventas-bar-row">
                        <div class="reportes-ventas-bar-copy">
                            <strong>${escapeHtml(point?.label || 'Dato')}</strong>
                            <small>${escapeHtml(point?.value_label || '0,00')} | ${formatNumber(point?.count || 0, 0)} ventas</small>
                        </div>
                        <div class="reportes-ventas-bar-track">
                            <span class="reportes-ventas-bar-fill" style="width:${ratio}%"></span>
                        </div>
                    </article>
                `;
            }).join('')}
        </div>
    `;
};

const buildDonutChart = (points, seriesLabel) => {
    if (!Array.isArray(points) || points.length === 0) {
        return createEmptyChartMarkup('Sin datos para el grafico.');
    }

    const total = points.reduce((accumulator, point) => accumulator + Number(point?.value || 0), 0);
    const colors = ['#1d4ed8', '#0f9f6e', '#0ea5e9', '#f59e0b', '#ef4444', '#7c3aed'];
    let offset = 0;
    const segments = points.map((point, index) => {
        const share = total > 0 ? (Number(point?.value || 0) / total) * 100 : 0;
        const dash = `${share} ${100 - share}`;
        const segment = `
            <circle
                cx="60"
                cy="60"
                r="42"
                fill="none"
                stroke="${colors[index % colors.length]}"
                stroke-width="14"
                stroke-linecap="round"
                stroke-dasharray="${dash}"
                stroke-dashoffset="${-offset}"
            ></circle>
        `;
        offset += share;
        return segment;
    });

    return `
        <div class="reportes-ventas-donut-shell" role="img" aria-label="${escapeHtml(seriesLabel)}">
            <svg viewBox="0 0 120 120" class="reportes-ventas-donut-chart">
                ${segments.join('')}
                <circle cx="60" cy="60" r="27" fill="#ffffff"></circle>
                <text x="60" y="57" text-anchor="middle" class="reportes-ventas-donut-value">${formatNumber(total, 0)}</text>
                <text x="60" y="71" text-anchor="middle" class="reportes-ventas-donut-label">%</text>
            </svg>
            <div class="reportes-ventas-donut-legend">
                ${points.map((point, index) => `
                    <span>
                        <i style="background:${colors[index % colors.length]}"></i>
                        <strong>${escapeHtml(point?.label || 'Dato')}</strong>
                        <small>${escapeHtml(point?.value_label || '0%')}</small>
                    </span>
                `).join('')}
            </div>
        </div>
    `;
};

const renderChartsIntoScope = (scope, charts) => {
    if (!(scope instanceof Element) && !(scope instanceof Document)) {
        return;
    }

    scope.querySelectorAll('.js-reportes-chart, .js-reportes-preview-chart').forEach((node) => {
        if (!(node instanceof HTMLElement)) return;
        const key = String(node.dataset.chart || '').trim();
        const chart = charts?.[key];
        const points = Array.isArray(chart?.points) ? chart.points : [];

        if (key === 'daily') {
            node.innerHTML = buildLineChart(points, String(chart?.series_label || 'Evolucion diaria'));
            return;
        }
        if (key === 'branches') {
            node.innerHTML = buildBarChart(points, String(chart?.series_label || 'Comparacion por sucursal'));
            return;
        }
        if (key === 'documents') {
            node.innerHTML = buildDonutChart(points, String(chart?.series_label || 'Mezcla por documento'));
            return;
        }
        node.innerHTML = createEmptyChartMarkup('Grafico no disponible.');
    });
};

const initReportesVentasPage = (scope = document) => {
    const root = scope.querySelector('#reportes-ventas-app');
    if (!(root instanceof HTMLElement) || root.dataset.moduleReady === '1') {
        return;
    }
    root.dataset.moduleReady = '1';

    const frameShellFullscreenMessageType = 'bis:frame-shell-fullscreen';
    const frameShellFullscreenStateType = 'bis:frame-shell-fullscreen-state';
    const localFullscreenClass = 'reportes-ventas-local-fullscreen-open';
    const listFullscreenClass = 'reportes-list-fullscreen-open';
    const isEmbedded = String(root.dataset.isEmbed || '0') === '1' && window.parent !== window;
    const urls = {
        options: String(root.dataset.optionsUrl || '').trim(),
        dashboard: String(root.dataset.dashboardUrl || '').trim(),
        list: String(root.dataset.listUrl || '').trim(),
        preview: String(root.dataset.previewUrl || '').trim(),
    };

    const ui = {
        refresh: root.querySelector('.js-reportes-ventas-refresh'),
        fullscreen: root.querySelector('.js-reportes-ventas-fullscreen'),
        preview: root.querySelector('.js-reportes-ventas-preview'),
        download: root.querySelector('.js-reportes-ventas-download'),
        apply: root.querySelector('.js-reportes-ventas-apply'),
        search: root.querySelector('.js-reportes-ventas-search'),
        searchScanner: root.querySelector('.js-reportes-ventas-search-scanner'),
        branch: root.querySelector('.js-reportes-ventas-branch'),
        from: root.querySelector('.js-reportes-ventas-from'),
        to: root.querySelector('.js-reportes-ventas-to'),
        document: root.querySelector('.js-reportes-ventas-document'),
        currency: root.querySelector('.js-reportes-ventas-currency'),
        listShell: root.querySelector('.js-reportes-ventas-list-shell'),
        listFullscreen: root.querySelector('.js-reportes-ventas-list-fullscreen'),
        tbody: root.querySelector('.js-reportes-ventas-tbody'),
        mobileList: root.querySelector('.js-reportes-ventas-mobile-list'),
        pagination: root.querySelector('.js-reportes-ventas-pagination'),
        insights: root.querySelector('.js-reportes-ventas-insights'),
        rankingProducts: root.querySelector('.js-reportes-ranking-products'),
        rankingClients: root.querySelector('.js-reportes-ranking-clients'),
        kpiSales: root.querySelector('.js-reportes-kpi-sales'),
        kpiTotal: root.querySelector('.js-reportes-kpi-total'),
        kpiTotalCaption: root.querySelector('.js-reportes-kpi-total-caption'),
        kpiAverage: root.querySelector('.js-reportes-kpi-average'),
        kpiAverageCaption: root.querySelector('.js-reportes-kpi-average-caption'),
        kpiCustomers: root.querySelector('.js-reportes-kpi-customers'),
        kpiUnits: root.querySelector('.js-reportes-kpi-units'),
        chartNoteDaily: root.querySelector('.js-reportes-chart-note-daily'),
        chartNoteBranches: root.querySelector('.js-reportes-chart-note-branches'),
    };

    const scannerModalEl = document.getElementById('reportesVentasScannerModal');
    const scannerModal = scannerModalEl ? new bootstrap.Modal(scannerModalEl) : null;
    const scanner = {
        video: scannerModalEl?.querySelector('.js-reportes-scanner-video'),
        wrap: scannerModalEl?.querySelector('.product-scanner-video-wrap'),
        status: scannerModalEl?.querySelector('.js-reportes-scanner-status'),
        camera: scannerModalEl?.querySelector('.js-reportes-scanner-camera'),
        start: scannerModalEl?.querySelector('.js-reportes-scanner-start'),
        stop: scannerModalEl?.querySelector('.js-reportes-scanner-stop'),
        file: scannerModalEl?.querySelector('.js-reportes-scanner-file'),
        active: false,
        stream: null,
        detector: null,
        timer: null,
        targetInput: null,
    };

    const state = {
        fullscreen: false,
        listFullscreen: false,
        dashboard: null,
        allowAllBranches: false,
        filters: {
            sucursal_id: '',
            fecha_desde: '',
            fecha_hasta: '',
            tipo_documento: '',
            moneda: '',
            q: '',
        },
        pagination: {
            current_page: 1,
            last_page: 1,
            total: 0,
        },
        searchTimer: null,
    };

    const requestJson = async (url, params = {}) => {
        const target = new URL(url, window.location.href);
        Object.entries(params).forEach(([key, value]) => {
            const normalized = String(value ?? '').trim();
            if (normalized === '') {
                target.searchParams.delete(key);
                return;
            }
            target.searchParams.set(key, normalized);
        });

        const response = await fetch(target.toString(), {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        const payload = await response.json().catch(() => ({}));
        if (!response.ok || payload?.ok === false) {
            throw new Error(String(payload?.message || 'No se pudo completar la consulta.'));
        }

        return payload;
    };

    const syncFullscreenButton = () => {
        if (!(ui.fullscreen instanceof HTMLButtonElement)) return;

        const icon = ui.fullscreen.querySelector('i');
        ui.fullscreen.classList.toggle('is-active', state.fullscreen);
        ui.fullscreen.setAttribute('aria-pressed', state.fullscreen ? 'true' : 'false');
        ui.fullscreen.setAttribute('title', state.fullscreen ? 'Salir de pantalla completa' : 'Pantalla completa');
        ui.fullscreen.setAttribute('aria-label', state.fullscreen ? 'Salir de pantalla completa' : 'Pantalla completa');
        if (icon instanceof HTMLElement) {
            icon.className = state.fullscreen ? 'bi bi-fullscreen-exit' : 'bi bi-arrows-fullscreen';
        }
    };

    const syncLocalFullscreen = () => {
        document.documentElement.classList.toggle(localFullscreenClass, state.fullscreen);
        document.body.classList.toggle(localFullscreenClass, state.fullscreen);
        root.classList.toggle('is-view-fullscreen', state.fullscreen);
    };

    const setFullscreenState = (active, { applyLocal = !isEmbedded } = {}) => {
        state.fullscreen = Boolean(active);
        syncFullscreenButton();
        if (applyLocal) {
            syncLocalFullscreen();
        }
    };

    const setListFullscreenState = (active) => {
        state.listFullscreen = Boolean(active);
        if (ui.listShell instanceof HTMLElement) {
            ui.listShell.classList.toggle('is-list-fullscreen', state.listFullscreen);
        }
        document.documentElement.classList.toggle(listFullscreenClass, state.listFullscreen);
        document.body.classList.toggle(listFullscreenClass, state.listFullscreen);
        if (ui.listFullscreen instanceof HTMLButtonElement) {
            const icon = ui.listFullscreen.querySelector('i');
            ui.listFullscreen.classList.toggle('is-active', state.listFullscreen);
            ui.listFullscreen.setAttribute('aria-pressed', state.listFullscreen ? 'true' : 'false');
            ui.listFullscreen.setAttribute('title', state.listFullscreen ? 'Contraer listado' : 'Expandir listado');
            ui.listFullscreen.setAttribute('aria-label', state.listFullscreen ? 'Contraer listado' : 'Expandir listado');
            if (icon instanceof HTMLElement) {
                icon.className = state.listFullscreen ? 'bi bi-fullscreen-exit' : 'bi bi-arrows-fullscreen';
            }
        }
    };

    const requestParentFullscreenState = (active) => {
        if (!isEmbedded) return false;
        try {
            window.parent.postMessage({
                type: frameShellFullscreenMessageType,
                active: Boolean(active),
            }, window.location.origin);
            return true;
        } catch {
            return false;
        }
    };

    const setScannerStatus = (message, mode = 'info') => {
        if (!(scanner.status instanceof HTMLElement)) return;
        scanner.status.textContent = String(message || '');
        scanner.status.classList.remove('is-error', 'is-success');
        if (mode === 'error') scanner.status.classList.add('is-error');
        if (mode === 'success') scanner.status.classList.add('is-success');
    };

    const stopScanner = () => {
        scanner.active = false;
        if (scanner.wrap instanceof HTMLElement) {
            scanner.wrap.classList.remove('is-scanning');
        }
        if (scanner.timer) {
            window.clearTimeout(scanner.timer);
            scanner.timer = null;
        }
        if (scanner.stream) {
            scanner.stream.getTracks().forEach((track) => track.stop());
            scanner.stream = null;
        }
        if (scanner.video instanceof HTMLVideoElement) {
            scanner.video.pause();
            scanner.video.srcObject = null;
        }
    };

    const initDetector = () => {
        if (!('BarcodeDetector' in window)) {
            scanner.detector = null;
            return;
        }

        try {
            scanner.detector = new window.BarcodeDetector({
                formats: ['qr_code', 'code_128', 'code_39', 'ean_13', 'ean_8', 'upc_a', 'upc_e', 'itf', 'data_matrix', 'pdf417'],
            });
        } catch {
            scanner.detector = new window.BarcodeDetector();
        }
    };

    const fillCameraDevices = async () => {
        if (!(scanner.camera instanceof HTMLSelectElement) || !navigator.mediaDevices?.enumerateDevices) return;
        const devices = await navigator.mediaDevices.enumerateDevices();
        const cameras = devices.filter((device) => device.kind === 'videoinput');
        if (!cameras.length) {
            scanner.camera.innerHTML = '<option value="">Sin camaras disponibles</option>';
            return;
        }
        scanner.camera.innerHTML = cameras.map((camera, index) => `
            <option value="${escapeHtml(camera.deviceId)}">${escapeHtml(camera.label || `Camara ${index + 1}`)}</option>
        `).join('');
    };

    const applyScannedValue = (value) => {
        const scanned = String(value || '').trim();
        if (!scanned) return;

        playScannerSound('ok');
        if (scanner.targetInput instanceof HTMLInputElement) {
            scanner.targetInput.value = scanned;
            scanner.targetInput.dispatchEvent(new Event('input', { bubbles: true }));
            scanner.targetInput.dispatchEvent(new Event('change', { bubbles: true }));
        }
        setScannerStatus(`Codigo detectado: ${scanned}`, 'success');
        stopScanner();
        scannerModal?.hide();
    };

    const scanFrameLoop = async () => {
        if (!scanner.active || !scanner.detector || !(scanner.video instanceof HTMLVideoElement)) {
            return;
        }

        try {
            const results = await scanner.detector.detect(scanner.video);
            if (Array.isArray(results) && results.length > 0) {
                const code = String(results[0]?.rawValue || '').trim();
                if (code !== '') {
                    applyScannedValue(code);
                    return;
                }
            }
        } catch {
            // Ignore transient detection errors.
        }

        scanner.timer = window.setTimeout(scanFrameLoop, 260);
    };

    const startScanner = async () => {
        if (!(scanner.video instanceof HTMLVideoElement) || !navigator.mediaDevices?.getUserMedia) {
            setScannerStatus('Tu navegador no permite usar la camara desde esta vista.', 'error');
            return;
        }

        stopScanner();
        initDetector();

        try {
            const deviceId = String(scanner.camera?.value || '').trim();
            const constraints = deviceId
                ? { video: { deviceId: { exact: deviceId } }, audio: false }
                : { video: { facingMode: 'environment' }, audio: false };
            const stream = await navigator.mediaDevices.getUserMedia(constraints);
            scanner.stream = stream;
            scanner.video.srcObject = stream;
            await scanner.video.play();
            scanner.active = true;
            if (scanner.wrap instanceof HTMLElement) {
                scanner.wrap.classList.add('is-scanning');
            }
            setScannerStatus('Escaneando... apunta la camara al codigo del documento.');
            scanFrameLoop();
        } catch {
            setScannerStatus('No se pudo iniciar la camara para escanear.', 'error');
        }
    };

    const scanFileImage = async (file) => {
        if (!('BarcodeDetector' in window)) {
            setScannerStatus('Tu navegador no admite escaneo desde imagen.', 'error');
            return;
        }
        initDetector();
        if (!scanner.detector) {
            setScannerStatus('No se pudo preparar el detector de codigos.', 'error');
            return;
        }

        try {
            const bitmap = await createImageBitmap(file);
            const results = await scanner.detector.detect(bitmap);
            bitmap.close?.();
            if (!Array.isArray(results) || results.length === 0) {
                setScannerStatus('No se detecto ningun codigo en la imagen seleccionada.', 'error');
                return;
            }

            const code = String(results[0]?.rawValue || '').trim();
            if (code === '') {
                setScannerStatus('No se detecto ningun codigo valido en la imagen.', 'error');
                return;
            }

            applyScannedValue(code);
        } catch {
            setScannerStatus('No se pudo procesar la imagen seleccionada.', 'error');
        }
    };

    const syncSearchScannerAvailability = () => {
        const enabled = isScannerSearchDevice();
        root.classList.toggle('is-search-scanner-enabled', enabled);
        if (ui.searchScanner instanceof HTMLButtonElement) {
            ui.searchScanner.disabled = !enabled;
            ui.searchScanner.setAttribute('aria-hidden', enabled ? 'false' : 'true');
        }
    };

    const populateSelect = (select, rows, placeholder, withAll = false) => {
        if (!(select instanceof HTMLSelectElement)) return;
        const options = [];
        if (withAll) {
            options.push('<option value="all">Todas</option>');
        } else {
            options.push(`<option value="">${escapeHtml(placeholder)}</option>`);
        }
        options.push(rows.map((row) => `
            <option value="${escapeHtml(row.value ?? row.id)}">${escapeHtml(row.label ?? row.nombre ?? row.value ?? '')}</option>
        `).join(''));
        select.innerHTML = options.join('');
    };

    const readFiltersFromUi = () => {
        state.filters = {
            sucursal_id: String(ui.branch?.value || '').trim(),
            fecha_desde: String(ui.from?.value || '').trim(),
            fecha_hasta: String(ui.to?.value || '').trim(),
            tipo_documento: String(ui.document?.value || '').trim(),
            moneda: String(ui.currency?.value || '').trim(),
            q: String(ui.search?.value || '').trim(),
        };
    };

    const writeFiltersToUi = (filters) => {
        if (ui.branch instanceof HTMLSelectElement) ui.branch.value = String(filters?.sucursal_id ?? '');
        if (ui.from instanceof HTMLInputElement) ui.from.value = String(filters?.fecha_desde ?? '');
        if (ui.to instanceof HTMLInputElement) ui.to.value = String(filters?.fecha_hasta ?? '');
        if (ui.document instanceof HTMLSelectElement) ui.document.value = String(filters?.tipo_documento ?? '');
        if (ui.currency instanceof HTMLSelectElement) ui.currency.value = String(filters?.moneda ?? '');
        if (ui.search instanceof HTMLInputElement) ui.search.value = String(filters?.q ?? '');
        readFiltersFromUi();
    };

    const currentQueryParams = (extra = {}) => {
        readFiltersFromUi();
        return {
            sucursal_id: state.filters.sucursal_id,
            fecha_desde: state.filters.fecha_desde,
            fecha_hasta: state.filters.fecha_hasta,
            tipo_documento: state.filters.tipo_documento,
            moneda: state.filters.moneda,
            q: state.filters.q,
            page: extra.page ?? state.pagination.current_page ?? 1,
            per_page: extra.per_page ?? 25,
            ...extra,
        };
    };

    const buildPreviewUrl = (download = false) => {
        const url = new URL(urls.preview, window.location.href);
        const filters = currentQueryParams({});
        Object.entries(filters).forEach(([key, value]) => {
            const normalized = String(value ?? '').trim();
            if (normalized !== '' && key !== 'page' && key !== 'per_page') {
                url.searchParams.set(key, normalized);
            }
        });
        if (download) {
            url.searchParams.set('download', '1');
        }
        return url.toString();
    };

    const openPreview = (download = false) => {
        const url = buildPreviewUrl(download);
        const opened = window.open(url, '_blank', 'noopener');
        if (!opened) {
            window.location.href = url;
        }
    };

    const renderSummary = (summary) => {
        if (ui.kpiSales instanceof HTMLElement) ui.kpiSales.textContent = safeText(summary?.sales_count_label, '0');
        if (ui.kpiTotal instanceof HTMLElement) ui.kpiTotal.textContent = safeText(summary?.comparable_total_label, '0,00');
        if (ui.kpiTotalCaption instanceof HTMLElement) ui.kpiTotalCaption.textContent = safeText(summary?.comparable_caption, 'Monto comparable');
        if (ui.kpiAverage instanceof HTMLElement) ui.kpiAverage.textContent = safeText(summary?.average_ticket_label, '0,00');
        if (ui.kpiAverageCaption instanceof HTMLElement) ui.kpiAverageCaption.textContent = safeText(summary?.average_ticket_caption, 'Promedio del periodo');
        if (ui.kpiCustomers instanceof HTMLElement) ui.kpiCustomers.textContent = safeText(summary?.customers_count_label, '0');
        if (ui.kpiUnits instanceof HTMLElement) ui.kpiUnits.textContent = safeText(summary?.units_sold_label, '0,00');
    };

    const renderInsights = (insights) => {
        if (!(ui.insights instanceof HTMLElement)) return;
        if (!Array.isArray(insights) || insights.length === 0) {
            ui.insights.innerHTML = `
                <article class="reportes-ventas-insight-card">
                    <small>Insight</small>
                    <strong>Sin hallazgos aun</strong>
                    <p class="mb-0">Ajusta el rango para generar una lectura ejecutiva del periodo.</p>
                </article>
            `;
            return;
        }

        ui.insights.innerHTML = insights.map((insight) => `
            <article class="reportes-ventas-insight-card">
                <small>${escapeHtml(insight?.title || 'Insight')}</small>
                <strong>${escapeHtml(insight?.title || 'Lectura')}</strong>
                <p class="mb-0">${escapeHtml(insight?.body || '')}</p>
            </article>
        `).join('');
    };

    const renderRankingList = (container, items, emptyMessage) => {
        if (!(container instanceof HTMLElement)) return;
        if (!Array.isArray(items) || items.length === 0) {
            container.innerHTML = `<div class="reportes-ventas-ranking-empty">${escapeHtml(emptyMessage)}</div>`;
            return;
        }

        container.innerHTML = items.map((item, index) => `
            <article class="reportes-ventas-ranking-item">
                <div class="reportes-ventas-ranking-index">${index + 1}</div>
                <div class="reportes-ventas-ranking-copy">
                    <strong>${escapeHtml(item?.label || 'Dato')}</strong>
                    <small>${escapeHtml(item?.support_label || '')}</small>
                </div>
                <span class="reportes-ventas-ranking-metric">${escapeHtml(item?.metric_label || '0,00')}</span>
            </article>
        `).join('');
    };

    const renderPagination = (meta) => {
        if (!(ui.pagination instanceof HTMLElement)) return;
        const current = Number(meta?.current_page || 1);
        const last = Number(meta?.last_page || 1);
        state.pagination.current_page = current;
        state.pagination.last_page = last;
        state.pagination.total = Number(meta?.total || 0);

        if (last <= 1) {
            ui.pagination.innerHTML = '';
            return;
        }

        const start = Math.max(1, current - 2);
        const end = Math.min(last, current + 2);
        const pages = [];
        for (let page = start; page <= end; page += 1) {
            pages.push(`
                <button type="button" class="master-page-btn ${page === current ? 'is-active' : ''}" data-page="${page}">
                    ${page}
                </button>
            `);
        }

        ui.pagination.innerHTML = `
            <button type="button" class="master-page-btn" data-page="${Math.max(1, current - 1)}" ${current <= 1 ? 'disabled' : ''} aria-label="Pagina anterior">
                <i class="bi bi-chevron-left" aria-hidden="true"></i>
            </button>
            ${pages.join('')}
            <button type="button" class="master-page-btn" data-page="${Math.min(last, current + 1)}" ${current >= last ? 'disabled' : ''} aria-label="Pagina siguiente">
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </button>
            <span class="master-page-info">Pagina ${current} de ${last}</span>
        `;
    };

    const renderRows = (rows, dashboard) => {
        if (ui.tbody instanceof HTMLElement) {
            if (!Array.isArray(rows) || rows.length === 0) {
                ui.tbody.innerHTML = '<tr><td colspan="9" class="py-4 text-muted">No hay ventas emitidas para los filtros actuales.</td></tr>';
            } else {
                ui.tbody.innerHTML = rows.map((row) => `
                    <tr>
                        <td>
                            <div class="reportes-ventas-table-main">
                                <strong>${escapeHtml(row?.documento_numero || 'Sin numero')}</strong>
                                <small>${escapeHtml(row?.tipo_documento_label || 'Documento')}</small>
                            </div>
                        </td>
                        <td>${escapeHtml(row?.fecha_label || '-')}</td>
                        <td class="reportes-ventas-table-identity">${escapeHtml(row?.cliente_label || 'Consumidor final')}</td>
                        <td>${escapeHtml(row?.sucursal_label || '-')}</td>
                        <td>${escapeHtml(row?.tipo_documento_label || 'Documento')}</td>
                        <td><span class="reportes-ventas-currency-chip">${escapeHtml(row?.moneda || 'VES')}</span></td>
                        <td>${escapeHtml(row?.total_nativo_label || '0,00')}</td>
                        <td>
                            <div class="reportes-ventas-table-main">
                                <strong>${escapeHtml(row?.total_comparable_label || '0,00')}</strong>
                                <small>${escapeHtml(row?.total_comparable_caption || 'Monto comparable')}</small>
                            </div>
                        </td>
                        <td class="text-end">
                            <button
                                type="button"
                                class="btn btn-sm master-action-btn master-action-btn-view js-reportes-row-preview"
                                data-url="${escapeHtml(row?.print_a4_url || '#')}"
                                title="Ver comprobante A4"
                                aria-label="Ver comprobante A4"
                            >
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </td>
                    </tr>
                `).join('');
            }
        }

        if (ui.mobileList instanceof HTMLElement) {
            if (!Array.isArray(rows) || rows.length === 0) {
                ui.mobileList.innerHTML = '<div class="products-mobile-empty">No hay ventas emitidas para los filtros actuales.</div>';
            } else {
                ui.mobileList.innerHTML = rows.map((row) => `
                    <article class="products-mobile-card reportes-ventas-mobile-card">
                        <div class="products-mobile-card-head">
                            <div class="products-mobile-card-head-main">
                                <span class="products-mobile-chip">${escapeHtml(row?.tipo_documento_label || 'Documento')}</span>
                                <span class="master-code-chip">${escapeHtml(row?.moneda || 'VES')}</span>
                            </div>
                            <button
                                type="button"
                                class="btn btn-sm master-action-btn master-action-btn-view js-reportes-row-preview"
                                data-url="${escapeHtml(row?.print_a4_url || '#')}"
                                title="Ver comprobante A4"
                                aria-label="Ver comprobante A4"
                            >
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="products-mobile-main reportes-ventas-mobile-main">
                            <div class="products-mobile-main-copy">
                                <strong class="products-mobile-title">${escapeHtml(row?.documento_numero || 'Sin numero')}</strong>
                                <p class="products-mobile-subtitle mb-1">${escapeHtml(row?.cliente_label || 'Consumidor final')}</p>
                                <div class="reportes-ventas-mobile-meta">
                                    <span>${escapeHtml(row?.fecha_label || '-')}</span>
                                    <span>${escapeHtml(row?.sucursal_label || '-')}</span>
                                </div>
                            </div>
                        </div>
                        <div class="reportes-ventas-mobile-totals">
                            <div>
                                <small>Total nativo</small>
                                <strong>${escapeHtml(row?.total_nativo_label || '0,00')}</strong>
                            </div>
                            <div>
                                <small>${escapeHtml(dashboard?.summary?.comparable_caption || 'Total comparable')}</small>
                                <strong>${escapeHtml(row?.total_comparable_label || '0,00')}</strong>
                            </div>
                        </div>
                    </article>
                `).join('');
            }
        }
    };

    const loadDashboard = async () => {
        const payload = await requestJson(urls.dashboard, currentQueryParams({}));
        state.dashboard = payload?.data || {};
        renderSummary(state.dashboard?.summary || {});
        renderInsights(state.dashboard?.insights || []);
        renderRankingList(ui.rankingProducts, state.dashboard?.rankings?.products?.items || [], 'Sin productos destacados en el periodo.');
        renderRankingList(ui.rankingClients, state.dashboard?.rankings?.clients?.items || [], 'Sin clientes destacados en el periodo.');
        renderChartsIntoScope(root, state.dashboard?.charts || {});
        if (ui.chartNoteDaily instanceof HTMLElement) {
            ui.chartNoteDaily.textContent = safeText(state.dashboard?.charts?.daily?.series_label, 'Monto');
        }
        if (ui.chartNoteBranches instanceof HTMLElement) {
            ui.chartNoteBranches.textContent = safeText(state.dashboard?.charts?.branches?.series_label, 'Top sucursales');
        }
    };

    const loadList = async (page = 1) => {
        const payload = await requestJson(urls.list, currentQueryParams({ page }));
        renderRows(payload?.rows || [], state.dashboard || {});
        renderPagination(payload?.meta || {});
    };

    const refreshAll = async (page = 1) => {
        try {
            if (ui.tbody instanceof HTMLElement) {
                ui.tbody.innerHTML = '<tr><td colspan="9" class="py-4 text-muted">Actualizando reporte de ventas...</td></tr>';
            }
            if (ui.mobileList instanceof HTMLElement) {
                ui.mobileList.innerHTML = '<div class="products-mobile-empty">Actualizando reporte de ventas...</div>';
            }
            await Promise.all([loadDashboard(), loadList(page)]);
        } catch (error) {
            notify('error', error?.message || 'No se pudo actualizar el reporte de ventas.');
            if (ui.tbody instanceof HTMLElement) {
                ui.tbody.innerHTML = '<tr><td colspan="9" class="py-4 text-danger">Error cargando reporte de ventas.</td></tr>';
            }
            if (ui.mobileList instanceof HTMLElement) {
                ui.mobileList.innerHTML = '<div class="products-mobile-empty text-danger">Error cargando reporte de ventas.</div>';
            }
        }
    };

    const loadOptions = async () => {
        const payload = await requestJson(urls.options);
        const data = payload?.data || {};
        state.allowAllBranches = Boolean(data?.allow_all_branches);
        populateSelect(ui.branch, data?.sucursales || [], 'Sucursal', state.allowAllBranches);
        populateSelect(ui.document, data?.tipos_documento || [], 'Todos', false);
        populateSelect(ui.currency, data?.monedas || [], 'Todas', false);
        writeFiltersToUi(data?.defaults || {});
    };

    root.addEventListener('click', (event) => {
        const previewButton = event.target instanceof Element ? event.target.closest('.js-reportes-row-preview') : null;
        if (!(previewButton instanceof HTMLButtonElement)) return;
        const targetUrl = String(previewButton.dataset.url || '').trim();
        if (targetUrl === '') return;
        window.open(targetUrl, '_blank', 'noopener');
    });

    if (ui.refresh instanceof HTMLButtonElement) {
        ui.refresh.addEventListener('click', () => refreshAll(1));
    }
    if (ui.apply instanceof HTMLButtonElement) {
        ui.apply.addEventListener('click', () => refreshAll(1));
    }
    if (ui.preview instanceof HTMLButtonElement) {
        ui.preview.addEventListener('click', () => openPreview(false));
    }
    if (ui.download instanceof HTMLButtonElement) {
        ui.download.addEventListener('click', () => openPreview(true));
    }
    if (ui.fullscreen instanceof HTMLButtonElement) {
        ui.fullscreen.addEventListener('click', () => {
            const next = !state.fullscreen;
            if (requestParentFullscreenState(next)) {
                setFullscreenState(next, { applyLocal: false });
                return;
            }
            setFullscreenState(next);
        });
    }
    if (ui.listFullscreen instanceof HTMLButtonElement) {
        ui.listFullscreen.addEventListener('click', () => setListFullscreenState(!state.listFullscreen));
    }
    if (ui.pagination instanceof HTMLElement) {
        ui.pagination.addEventListener('click', (event) => {
            const button = event.target instanceof Element ? event.target.closest('[data-page]') : null;
            if (!(button instanceof HTMLButtonElement)) return;
            const page = Number(button.dataset.page || 1);
            if (page > 0) {
                refreshAll(page);
            }
        });
    }
    if (ui.search instanceof HTMLInputElement) {
        ui.search.addEventListener('input', () => {
            window.clearTimeout(state.searchTimer);
            state.searchTimer = window.setTimeout(() => refreshAll(1), 360);
        });
    }
    [ui.branch, ui.from, ui.to, ui.document, ui.currency].forEach((node) => {
        if (node instanceof HTMLInputElement || node instanceof HTMLSelectElement) {
            node.addEventListener('change', () => refreshAll(1));
        }
    });
    if (ui.searchScanner instanceof HTMLButtonElement) {
        ui.searchScanner.addEventListener('click', () => {
            if (!scannerModal) return;
            scanner.targetInput = ui.search instanceof HTMLInputElement ? ui.search : null;
            scannerModal.show();
        });
    }

    window.addEventListener('message', (event) => {
        if (event.origin !== window.location.origin) return;
        if (event?.data?.type !== frameShellFullscreenStateType) return;
        setFullscreenState(Boolean(event.data.active), { applyLocal: false });
    });
    window.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && state.listFullscreen) {
            setListFullscreenState(false);
        }
    });

    if (scannerModalEl instanceof HTMLElement) {
        scannerModalEl.addEventListener('shown.bs.modal', async () => {
            setScannerStatus('Preparando lector...');
            await fillCameraDevices();
            initDetector();
            await startScanner();
        });
        scannerModalEl.addEventListener('hidden.bs.modal', () => {
            stopScanner();
            setScannerStatus('Preparando lector...');
            if (scanner.file instanceof HTMLInputElement) {
                scanner.file.value = '';
            }
        });
    }
    if (scanner.start instanceof HTMLButtonElement) {
        scanner.start.addEventListener('click', () => {
            startScanner();
        });
    }
    if (scanner.stop instanceof HTMLButtonElement) {
        scanner.stop.addEventListener('click', () => {
            stopScanner();
            setScannerStatus('Escaneo detenido.');
        });
    }
    if (scanner.camera instanceof HTMLSelectElement) {
        scanner.camera.addEventListener('change', () => {
            if (scanner.active) {
                startScanner();
            }
        });
    }
    if (scanner.file instanceof HTMLInputElement) {
        scanner.file.addEventListener('change', async () => {
            const file = scanner.file?.files?.[0];
            if (!file) return;
            await scanFileImage(file);
            scanner.file.value = '';
        });
    }

    window.addEventListener('resize', syncSearchScannerAvailability);
    window.addEventListener('orientationchange', syncSearchScannerAvailability);

    syncSearchScannerAvailability();
    syncFullscreenButton();
    setListFullscreenState(false);
    loadOptions()
        .then(() => refreshAll(1))
        .catch((error) => {
            notify('error', error?.message || 'No se pudieron cargar las opciones del reporte.');
        });
};

const initReportesVentasPreview = (scope = document) => {
    const root = scope.querySelector('#reportes-ventas-preview');
    if (!(root instanceof HTMLElement) || root.dataset.previewReady === '1') {
        return;
    }
    root.dataset.previewReady = '1';

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const payload = parseJsonScript('#reportes-ventas-preview-payload') || {};
    const statusEl = root.querySelector('.js-reportes-preview-status');
    const printButton = root.querySelector('.js-reportes-preview-print');
    const downloadButton = root.querySelector('.js-reportes-preview-download');
    const pdfUrl = String(root.dataset.pdfUrl || '').trim();
    const filename = String(root.dataset.downloadFilename || 'reporte-ventas-360.pdf').trim();
    const autoDownload = String(root.dataset.autoDownload || '0') === '1';

    const setStatus = (message) => {
        if (statusEl instanceof HTMLElement) {
            statusEl.textContent = String(message || '');
        }
    };

    const downloadBlob = (blob, fileName) => {
        const href = URL.createObjectURL(blob);
        const anchor = document.createElement('a');
        anchor.href = href;
        anchor.download = fileName;
        document.body.appendChild(anchor);
        anchor.click();
        anchor.remove();
        window.setTimeout(() => URL.revokeObjectURL(href), 1200);
    };

    const exportPreviewToPdf = async () => {
        if (pdfUrl === '') {
            throw new Error('No se encontro la ruta de exportacion PDF.');
        }

        const pages = Array.from(root.querySelectorAll('.js-reportes-ventas-paper'));
        if (pages.length === 0) {
            throw new Error('No hay paginas disponibles para exportar.');
        }

        setStatus('Preparando paginas del PDF...');
        const renderedPages = [];

        for (let index = 0; index < pages.length; index += 1) {
            const paper = pages[index];
            if (!(paper instanceof HTMLElement)) continue;
            setStatus(`Rasterizando pagina ${index + 1} de ${pages.length}...`);
            const dataUrl = await toJpeg(paper, {
                quality: 0.92,
                pixelRatio: Math.min(1.6, Math.max(1, Number(window.devicePixelRatio || 1))),
                cacheBust: false,
                backgroundColor: '#ffffff',
                width: Math.max(794, paper.scrollWidth || paper.clientWidth || 794),
                height: Math.max(1123, paper.scrollHeight || paper.clientHeight || 1123),
            });
            if (typeof dataUrl === 'string' && dataUrl.startsWith('data:image/jpeg')) {
                renderedPages.push(dataUrl);
            }
        }

        if (renderedPages.length === 0) {
            throw new Error('No se pudieron generar las imagenes del reporte.');
        }

        setStatus('Construyendo archivo PDF...');
        const response = await fetch(pdfUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/pdf,application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                filename,
                pages: renderedPages,
            }),
        });

        if (!response.ok) {
            const errorPayload = await response.json().catch(() => ({}));
            throw new Error(String(errorPayload?.message || 'No se pudo generar el PDF.'));
        }

        const blob = await response.blob();
        downloadBlob(blob, filename);
        setStatus('PDF generado correctamente.');
    };

    renderChartsIntoScope(root, payload?.charts || {});

    if (printButton instanceof HTMLButtonElement) {
        printButton.addEventListener('click', () => {
            window.print();
        });
    }

    if (downloadButton instanceof HTMLButtonElement) {
        downloadButton.addEventListener('click', async () => {
            try {
                await exportPreviewToPdf();
            } catch (error) {
                notify('error', error?.message || 'No se pudo descargar el PDF.');
                setStatus('Fallo la exportacion PDF. Puedes imprimir desde el navegador.');
            }
        });
    }

    if (autoDownload) {
        window.setTimeout(async () => {
            try {
                await exportPreviewToPdf();
            } catch (error) {
                setStatus('Fallo la exportacion PDF. Abriendo impresion del navegador...');
                window.setTimeout(() => window.print(), 260);
            }
        }, 280);
    }
};

const initReportesVentasModule = (scope = document) => {
    initReportesVentasPage(scope);
    initReportesVentasPreview(scope);
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initReportesVentasModule(document), { once: true });
} else {
    initReportesVentasModule(document);
}

export default initReportesVentasModule;
