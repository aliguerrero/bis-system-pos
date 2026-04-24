import { toJpeg } from 'html-to-image';
import { playScannerSound } from './scanner-sound';

const escapeHtml = (value) => String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');

const safeText = (value, fallback = '-') => {
    const text = String(value ?? '').trim();
    return text !== '' ? text : fallback;
};

const formatNumber = (value, decimals = 0) => Number(value || 0).toLocaleString('es-VE', {
    minimumFractionDigits: decimals,
    maximumFractionDigits: decimals,
});

const stockSourceNote = (row) => {
    const source = String(row?.stock_source || '').trim();
    const label = safeText(row?.stock_source_label, '');
    if (source === '' || source === 'stock' || label === '') return '';
    return `<small class="reportes-inventario-row-note">${escapeHtml(label)}</small>`;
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

const isScannerSearchDevice = () => {
    const viewportWidth = Number(window.innerWidth || document.documentElement?.clientWidth || 0);
    const viewportHeight = Number(window.innerHeight || document.documentElement?.clientHeight || 0);
    const shortSide = Math.min(viewportWidth || 0, viewportHeight || 0);
    const coarsePointer = window.matchMedia('(pointer: coarse)').matches || window.matchMedia('(hover: none)').matches;
    const touchPoints = Number(navigator.maxTouchPoints || navigator.msMaxTouchPoints || 0);
    return (coarsePointer || touchPoints > 0) && shortSide > 0 && shortSide <= 1024;
};

const emptyChart = (message) => `
    <div class="reportes-ventas-chart-empty">
        <i class="bi bi-bar-chart-line" aria-hidden="true"></i>
        <span>${escapeHtml(message)}</span>
    </div>
`;

const chartGuideCopy = {
    daily: {
        title: 'Movimiento neto diario',
        body: 'Muestra el balance del dia: positivo cuando entraron mas unidades de las que salieron y negativo cuando salio mas stock.',
    },
    branches: {
        title: 'Stock por sucursal',
        body: 'Compara cuantas unidades visibles tiene cada sucursal con los filtros actuales.',
    },
    states: {
        title: 'Estado operativo del stock',
        body: 'Resume cuantos productos estan disponibles, bajo minimo, agotados o sobre maximo. Tambien cuenta faltantes sin fila de stock en el filtro.',
    },
};

const buildChartDetailAttrs = (title, body) => `
    data-detail-title="${escapeHtml(title)}"
    data-detail-body="${escapeHtml(body)}"
`;

const buildLineChart = (points, seriesLabel) => {
    if (!Array.isArray(points) || points.length === 0) {
        return emptyChart('Sin movimientos para el periodo.');
    }

    const width = 480;
    const height = 220;
    const padding = 24;
    const usableWidth = width - (padding * 2);
    const usableHeight = height - (padding * 2);
    const values = points.map((point) => Number(point?.value || 0));
    const maxAbs = Math.max(...values.map((value) => Math.abs(value)), 1);
    const stepX = points.length > 1 ? usableWidth / (points.length - 1) : usableWidth / 2;
    const zeroY = padding + (usableHeight / 2);

    const chartPoints = points.map((point, index) => {
        const value = Number(point?.value || 0);
        const x = padding + (stepX * index);
        const y = zeroY - ((value / maxAbs) * (usableHeight / 2));
        return {
            x,
            y,
            label: safeText(point?.short_label || point?.label, 'Dato'),
            fullLabel: safeText(point?.value_label, '0'),
            count: Number(point?.count || 0),
            detailTitle: safeText(point?.label || point?.short_label, 'Fecha'),
            detailBody: `Movimiento neto ${safeText(point?.value_label, '0')} con ${formatNumber(point?.count || 0, 0)} movimientos registrados.`,
        };
    });

    const linePath = chartPoints.map((point, index) => `${index === 0 ? 'M' : 'L'} ${point.x.toFixed(2)} ${point.y.toFixed(2)}`).join(' ');

    return `
        <div class="reportes-ventas-chart-shell">
            <svg viewBox="0 0 ${width} ${height}" class="reportes-ventas-chart-svg" role="img" aria-label="${escapeHtml(seriesLabel)}">
                <line x1="${padding}" y1="${zeroY}" x2="${padding + usableWidth}" y2="${zeroY}" stroke="rgba(15, 118, 110, 0.18)" stroke-width="2"></line>
                <path d="${linePath}" fill="none" stroke="#0f766e" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"></path>
                ${chartPoints.map((point) => `<circle cx="${point.x}" cy="${point.y}" r="5.5" fill="#ffffff" stroke="#0f766e" stroke-width="3"></circle>`).join('')}
            </svg>
            <div class="reportes-ventas-chart-axis">
                ${chartPoints.map((point) => `
                    <button type="button" class="reportes-inventario-chart-chip js-reportes-inventario-chart-point" ${buildChartDetailAttrs(point.detailTitle, point.detailBody)}>
                        ${escapeHtml(point.label)}
                    </button>
                `).join('')}
            </div>
            <div class="reportes-ventas-chart-legend">
                ${chartPoints.slice(-3).map((point) => `
                    <button type="button" class="reportes-inventario-chart-legend-btn js-reportes-inventario-chart-point" ${buildChartDetailAttrs(point.detailTitle, point.detailBody)}>
                        <strong>${escapeHtml(point.label)}</strong>
                        <small>${escapeHtml(point.fullLabel)} | ${formatNumber(point.count, 0)} mov.</small>
                    </button>
                `).join('')}
            </div>
        </div>
    `;
};

const buildBarChart = (points, seriesLabel) => {
    if (!Array.isArray(points) || points.length === 0) {
        return emptyChart('Sin datos para el grafico.');
    }

    const maxValue = Math.max(...points.map((point) => Number(point?.value || 0)), 1);

    return `
        <div class="reportes-ventas-bar-chart" role="img" aria-label="${escapeHtml(seriesLabel)}">
            ${points.map((point) => {
                const value = Number(point?.value || 0);
                const ratio = Math.max(10, Math.round((value / maxValue) * 100));
                const detailTitle = safeText(point?.label, 'Dato');
                const detailBody = `${safeText(point?.value_label, '0')} distribuidas en ${formatNumber(point?.count || 0, 0)} productos visibles.`;
                return `
                    <article class="reportes-ventas-bar-row">
                        <button type="button" class="reportes-inventario-bar-button js-reportes-inventario-chart-point" ${buildChartDetailAttrs(detailTitle, detailBody)}>
                            <div class="reportes-ventas-bar-copy">
                                <strong>${escapeHtml(point?.label || 'Dato')}</strong>
                                <small>${escapeHtml(point?.value_label || '0')} | ${formatNumber(point?.count || 0, 0)} prod.</small>
                            </div>
                            <div class="reportes-ventas-bar-track">
                                <span class="reportes-inventario-bar-fill" style="width:${ratio}%"></span>
                            </div>
                        </button>
                    </article>
                `;
            }).join('')}
        </div>
    `;
};

const buildDonutChart = (points, seriesLabel) => {
    if (!Array.isArray(points) || points.length === 0) {
        return emptyChart('Sin estados para mostrar.');
    }

    const total = points.reduce((accumulator, point) => accumulator + Number(point?.value || 0), 0);
    const colors = ['#16a34a', '#f59e0b', '#ef4444', '#2563eb', '#0ea5e9'];
    let offset = 0;
    const segments = points.map((point, index) => {
        const share = total > 0 ? (Number(point?.value || 0) / total) * 100 : 0;
        const segment = `
            <circle cx="60" cy="60" r="42" fill="none" stroke="${colors[index % colors.length]}" stroke-width="14" stroke-linecap="round" stroke-dasharray="${share} ${100 - share}" stroke-dashoffset="${-offset}"></circle>
        `;
        offset += share;
        return segment;
    });

    return `
        <div class="reportes-ventas-donut-shell" role="img" aria-label="${escapeHtml(seriesLabel)}">
            <svg viewBox="0 0 120 120" class="reportes-ventas-donut-chart">
                ${segments.join('')}
                <circle cx="60" cy="60" r="27" fill="#ffffff"></circle>
                <text x="60" y="63" text-anchor="middle" class="reportes-ventas-donut-value">${formatNumber(total, 0)}</text>
            </svg>
            <div class="reportes-ventas-donut-legend">
                ${points.map((point, index) => `
                    <button type="button" class="reportes-inventario-donut-button js-reportes-inventario-chart-point" ${buildChartDetailAttrs(
                        safeText(point?.label, 'Estado'),
                        `${safeText(point?.value_label, '0')} dentro del estado ${safeText(point?.label, 'Estado')}.`
                    )}>
                        <i style="background:${colors[index % colors.length]}"></i>
                        <strong>${escapeHtml(point?.label || 'Dato')}</strong>
                        <small>${escapeHtml(point?.value_label || '0')}</small>
                    </button>
                `).join('')}
            </div>
        </div>
    `;
};

const syncChartDetail = (scope, key, detail = null) => {
    if (!(scope instanceof Document) && !(scope instanceof Element)) return;
    const box = scope.querySelector(`.js-reportes-inventario-chart-detail[data-chart-detail="${key}"]`);
    if (!(box instanceof HTMLElement)) return;
    const fallback = chartGuideCopy[key] || { title: 'Lectura del grafico', body: 'Toca un dato para ver detalle.' };
    const resolved = detail || fallback;
    box.innerHTML = `
        <strong>${escapeHtml(resolved.title || fallback.title)}</strong>
        <p class="mb-0">${escapeHtml(resolved.body || fallback.body)}</p>
    `;
};

const bindChartInteractions = (scope, key, node, points) => {
    const safePoints = Array.isArray(points) ? points : [];
    if (safePoints.length === 0) {
        syncChartDetail(scope, key, {
            title: 'Sin datos',
            body: 'No hay informacion suficiente para este grafico con los filtros actuales.',
        });
        return;
    }

    syncChartDetail(scope, key);
    node.querySelectorAll('.js-reportes-inventario-chart-point').forEach((button) => {
        if (!(button instanceof HTMLElement)) return;
        const apply = () => {
            syncChartDetail(scope, key, {
                title: safeText(button.dataset.detailTitle, chartGuideCopy[key]?.title || 'Detalle'),
                body: safeText(button.dataset.detailBody, chartGuideCopy[key]?.body || 'Sin detalle disponible.'),
            });
        };
        button.addEventListener('click', apply);
        button.addEventListener('mouseenter', apply);
        button.addEventListener('focus', apply);
    });
};

const renderCharts = (scope, charts) => {
    if (!(scope instanceof Document) && !(scope instanceof Element)) return;
    scope.querySelectorAll('.js-reportes-inventario-chart, .js-reportes-inventario-preview-chart').forEach((node) => {
        if (!(node instanceof HTMLElement)) return;
        const key = String(node.dataset.chart || '').trim();
        const chart = charts?.[key] || {};
        const points = Array.isArray(chart?.points) ? chart.points : [];
        if (key === 'daily') {
            node.innerHTML = buildLineChart(points, String(chart?.series_label || 'Movimiento neto diario'));
            bindChartInteractions(scope, key, node, points);
            return;
        }
        if (key === 'states') {
            node.innerHTML = buildDonutChart(points, String(chart?.series_label || 'Estado del inventario'));
            bindChartInteractions(scope, key, node, points);
            return;
        }
        node.innerHTML = buildBarChart(points, String(chart?.series_label || 'Grafico de inventario'));
        bindChartInteractions(scope, key, node, points);
    });
};

const initReportesInventarioPage = (scope = document) => {
    const root = scope.querySelector('#reportes-inventario-app');
    if (!(root instanceof HTMLElement) || root.dataset.moduleReady === '1') return;
    root.dataset.moduleReady = '1';

    const frameShellFullscreenMessageType = 'bis:frame-shell-fullscreen';
    const frameShellFullscreenStateType = 'bis:frame-shell-fullscreen-state';
    const localFullscreenClass = 'reportes-inventario-local-fullscreen-open';
    const listFullscreenClass = 'reportes-list-fullscreen-open';
    const isEmbedded = String(root.dataset.isEmbed || '0') === '1' && window.parent !== window;
    const urls = {
        options: String(root.dataset.optionsUrl || '').trim(),
        dashboard: String(root.dataset.dashboardUrl || '').trim(),
        list: String(root.dataset.listUrl || '').trim(),
        preview: String(root.dataset.previewUrl || '').trim(),
    };
    const ui = {
        refresh: root.querySelector('.js-reportes-inventario-refresh'),
        fullscreen: root.querySelector('.js-reportes-inventario-fullscreen'),
        preview: root.querySelector('.js-reportes-inventario-preview'),
        download: root.querySelector('.js-reportes-inventario-download'),
        apply: root.querySelector('.js-reportes-inventario-apply'),
        search: root.querySelector('.js-reportes-inventario-search'),
        searchScanner: root.querySelector('.js-reportes-inventario-search-scanner'),
        branch: root.querySelector('.js-reportes-inventario-branch'),
        warehouse: root.querySelector('.js-reportes-inventario-warehouse'),
        category: root.querySelector('.js-reportes-inventario-category'),
        stateFilter: root.querySelector('.js-reportes-inventario-state'),
        currency: root.querySelector('.js-reportes-inventario-currency'),
        from: root.querySelector('.js-reportes-inventario-from'),
        to: root.querySelector('.js-reportes-inventario-to'),
        listShell: root.querySelector('.js-reportes-inventario-list-shell'),
        listFullscreen: root.querySelector('.js-reportes-inventario-list-fullscreen'),
        tbody: root.querySelector('.js-reportes-inventario-tbody'),
        mobileList: root.querySelector('.js-reportes-inventario-mobile-list'),
        pagination: root.querySelector('.js-reportes-inventario-pagination'),
        insights: root.querySelector('.js-reportes-inventario-insights'),
        rankingCritical: root.querySelector('.js-reportes-inventario-ranking-critical'),
        rankingValue: root.querySelector('.js-reportes-inventario-ranking-value'),
        kpiItems: root.querySelector('.js-reportes-inventario-kpi-items'),
        kpiValue: root.querySelector('.js-reportes-inventario-kpi-value'),
        kpiQty: root.querySelector('.js-reportes-inventario-kpi-qty'),
        kpiAlerts: root.querySelector('.js-reportes-inventario-kpi-alerts'),
        kpiAlertNote: root.querySelector('.js-reportes-inventario-kpi-alert-note'),
        kpiMovements: root.querySelector('.js-reportes-inventario-kpi-movements'),
        kpiMovementNote: root.querySelector('.js-reportes-inventario-kpi-movement-note'),
    };

    const scannerModalEl = document.getElementById('reportesInventarioScannerModal');
    const scannerModal = scannerModalEl ? new bootstrap.Modal(scannerModalEl) : null;
    const scanner = {
        video: scannerModalEl?.querySelector('.js-reportes-inventario-scanner-video'),
        wrap: scannerModalEl?.querySelector('.product-scanner-video-wrap'),
        status: scannerModalEl?.querySelector('.js-reportes-inventario-scanner-status'),
        camera: scannerModalEl?.querySelector('.js-reportes-inventario-scanner-camera'),
        start: scannerModalEl?.querySelector('.js-reportes-inventario-scanner-start'),
        stop: scannerModalEl?.querySelector('.js-reportes-inventario-scanner-stop'),
        file: scannerModalEl?.querySelector('.js-reportes-inventario-scanner-file'),
        active: false,
        stream: null,
        detector: null,
        timer: null,
    };

    const state = {
        fullscreen: false,
        listFullscreen: false,
        dashboard: null,
        allowAllBranches: false,
        pagination: { current_page: 1, last_page: 1, total: 0 },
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
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        const payload = await response.json().catch(() => ({}));
        if (!response.ok || payload?.ok === false) {
            throw new Error(String(payload?.message || 'No se pudo completar la consulta de inventario.'));
        }
        return payload;
    };

    const populateSelect = (select, options, placeholder, includeAll = false) => {
        if (!(select instanceof HTMLSelectElement)) return;
        const current = select.value;
        const rows = [];
        rows.push(includeAll ? '<option value="all">Todas</option>' : `<option value="">${escapeHtml(placeholder)}</option>`);
        (Array.isArray(options) ? options : []).forEach((option) => {
            const value = String(option?.value ?? option?.id ?? '').trim();
            if (value === '') return;
            rows.push(`<option value="${escapeHtml(value)}">${escapeHtml(option?.label || value)}</option>`);
        });
        select.innerHTML = rows.join('');
        if ([...select.options].some((option) => option.value === current)) {
            select.value = current;
        }
    };

    const writeFiltersToUi = (defaults) => {
        if (ui.branch instanceof HTMLSelectElement) ui.branch.value = String(defaults?.sucursal_id ?? '');
        if (ui.warehouse instanceof HTMLSelectElement) ui.warehouse.value = String(defaults?.almacen_id ?? '');
        if (ui.category instanceof HTMLSelectElement) ui.category.value = String(defaults?.categoria_id ?? '');
        if (ui.stateFilter instanceof HTMLSelectElement) ui.stateFilter.value = String(defaults?.estado ?? '');
        if (ui.currency instanceof HTMLSelectElement) ui.currency.value = String(defaults?.moneda ?? '');
        if (ui.from instanceof HTMLInputElement) ui.from.value = String(defaults?.fecha_desde ?? '');
        if (ui.to instanceof HTMLInputElement) ui.to.value = String(defaults?.fecha_hasta ?? '');
        if (ui.search instanceof HTMLInputElement) ui.search.value = String(defaults?.q ?? '');
    };

    const currentQueryParams = (overrides = {}) => ({
        sucursal_id: ui.branch instanceof HTMLSelectElement ? ui.branch.value : '',
        almacen_id: ui.warehouse instanceof HTMLSelectElement ? ui.warehouse.value : '',
        categoria_id: ui.category instanceof HTMLSelectElement ? ui.category.value : '',
        estado: ui.stateFilter instanceof HTMLSelectElement ? ui.stateFilter.value : '',
        moneda: ui.currency instanceof HTMLSelectElement ? ui.currency.value : '',
        fecha_desde: ui.from instanceof HTMLInputElement ? ui.from.value : '',
        fecha_hasta: ui.to instanceof HTMLInputElement ? ui.to.value : '',
        q: ui.search instanceof HTMLInputElement ? ui.search.value : '',
        per_page: 25,
        ...overrides,
    });

    const setFullscreenState = (active, { applyLocal = !isEmbedded } = {}) => {
        state.fullscreen = Boolean(active);
        if (ui.fullscreen instanceof HTMLButtonElement) {
            const icon = ui.fullscreen.querySelector('i');
            ui.fullscreen.classList.toggle('is-active', state.fullscreen);
            ui.fullscreen.setAttribute('aria-pressed', state.fullscreen ? 'true' : 'false');
            ui.fullscreen.setAttribute('title', state.fullscreen ? 'Salir de pantalla completa' : 'Pantalla completa');
            ui.fullscreen.setAttribute('aria-label', state.fullscreen ? 'Salir de pantalla completa' : 'Pantalla completa');
            if (icon instanceof HTMLElement) icon.className = state.fullscreen ? 'bi bi-fullscreen-exit' : 'bi bi-arrows-fullscreen';
        }
        if (applyLocal) {
            document.documentElement.classList.toggle(localFullscreenClass, state.fullscreen);
            document.body.classList.toggle(localFullscreenClass, state.fullscreen);
            root.classList.toggle('is-view-fullscreen', state.fullscreen);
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
            if (icon instanceof HTMLElement) icon.className = state.listFullscreen ? 'bi bi-fullscreen-exit' : 'bi bi-arrows-fullscreen';
        }
    };

    const requestParentFullscreenState = (active) => {
        if (!isEmbedded) return false;
        try {
            window.parent.postMessage({ type: frameShellFullscreenMessageType, active: Boolean(active) }, window.location.origin);
            return true;
        } catch {
            return false;
        }
    };

    const renderSummary = (summary) => {
        if (ui.kpiItems instanceof HTMLElement) ui.kpiItems.textContent = formatNumber(summary?.stock_items || 0, 0);
        if (ui.kpiValue instanceof HTMLElement) ui.kpiValue.textContent = safeText(summary?.inventory_value_label, '0,00');
        if (ui.kpiQty instanceof HTMLElement) ui.kpiQty.textContent = safeText(summary?.quantity_total_label, '0');
        if (ui.kpiAlerts instanceof HTMLElement) ui.kpiAlerts.textContent = formatNumber((Number(summary?.low_stock || 0) + Number(summary?.out_stock || 0)), 0);
        if (ui.kpiAlertNote instanceof HTMLElement) {
            const parts = [
                `Agotados ${formatNumber(summary?.out_stock || 0, 0)}`,
                `Bajo minimo ${formatNumber(summary?.low_stock || 0, 0)}`,
            ];
            if (Number(summary?.missing_stock_rows || 0) > 0) {
                parts.push(`Sin fila ${formatNumber(summary?.missing_stock_rows || 0, 0)}`);
            }
            ui.kpiAlertNote.textContent = parts.join(' | ');
        }
        if (ui.kpiMovements instanceof HTMLElement) ui.kpiMovements.textContent = formatNumber(summary?.movements_count || 0, 0);
        if (ui.kpiMovementNote instanceof HTMLElement) ui.kpiMovementNote.textContent = `Balance ${safeText(summary?.movement_balance_label, '0')}`;
    };

    const renderInsights = (items) => {
        if (!(ui.insights instanceof HTMLElement)) return;
        const rows = Array.isArray(items) ? items.slice(0, 4) : [];
        if (rows.length === 0) {
            ui.insights.innerHTML = '<article class="reportes-ventas-insight-card"><small>Insight</small><strong>Sin datos</strong><p class="mb-0">No hay informacion para los filtros actuales.</p></article>';
            return;
        }
        ui.insights.innerHTML = rows.map((item) => `
            <article class="reportes-ventas-insight-card">
                <small>Insight</small>
                <strong>${escapeHtml(item?.title || 'Lectura')}</strong>
                <p class="mb-0">${escapeHtml(item?.body || '')}</p>
            </article>
        `).join('');
    };

    const renderRanking = (target, items) => {
        if (!(target instanceof HTMLElement)) return;
        const rows = Array.isArray(items) ? items : [];
        if (rows.length === 0) {
            target.innerHTML = '<div class="reportes-ventas-ranking-empty">Sin datos para este ranking.</div>';
            return;
        }
        target.innerHTML = rows.map((item, index) => `
            <article class="reportes-ventas-ranking-row">
                <span class="reportes-ventas-ranking-index">${index + 1}</span>
                <div class="reportes-ventas-ranking-copy">
                    <strong>${escapeHtml(item?.label || 'Registro')}</strong>
                    <small>${escapeHtml(item?.support_label || '')}</small>
                </div>
                <strong class="reportes-ventas-ranking-metric">${escapeHtml(item?.metric_label || '')}</strong>
            </article>
        `).join('');
    };

    const stateBadge = (row) => `<span class="reportes-inventario-status ${escapeHtml(row?.estado_badge || '')}">${escapeHtml(row?.estado_label || '-')}</span>`;

    const renderRows = (rows) => {
        const safeRows = Array.isArray(rows) ? rows : [];
        if (ui.tbody instanceof HTMLElement) {
            if (safeRows.length === 0) {
                ui.tbody.innerHTML = '<tr><td colspan="10" class="py-4 text-muted">Sin registros visibles para los filtros seleccionados.</td></tr>';
            } else {
                ui.tbody.innerHTML = safeRows.map((row) => `
                    <tr>
                        <td>
                            <strong class="reportes-inventario-main-text">${escapeHtml(row?.producto_nombre || '-')}</strong>
                            ${stockSourceNote(row)}
                        </td>
                        <td>${escapeHtml(row?.producto_sku || '-')}</td>
                        <td>${escapeHtml(row?.categoria_nombre || '-')}</td>
                        <td>${escapeHtml(row?.sucursal_label || '-')}</td>
                        <td>${escapeHtml(row?.almacen_label || '-')}</td>
                        <td>${stateBadge(row)}</td>
                        <td>${escapeHtml(row?.cantidad_label || '0')}</td>
                        <td>${escapeHtml(row?.costo_promedio_label || '0,00')}</td>
                        <td><strong>${escapeHtml(row?.valor_total_label || '0,00')}</strong></td>
                        <td>${escapeHtml(row?.actualizado_el || '-')}</td>
                    </tr>
                `).join('');
            }
        }
        if (ui.mobileList instanceof HTMLElement) {
            if (safeRows.length === 0) {
                ui.mobileList.innerHTML = '<div class="products-mobile-empty">Sin registros visibles para los filtros seleccionados.</div>';
            } else {
                ui.mobileList.innerHTML = safeRows.map((row) => `
                    <article class="products-mobile-card reportes-ventas-mobile-card reportes-inventario-mobile-card">
                        <div class="products-mobile-card-head">
                            <div class="reportes-ventas-mobile-main">
                                <strong>${escapeHtml(row?.producto_nombre || '-')}</strong>
                                <span>${escapeHtml(row?.producto_sku || '-')} | ${escapeHtml(row?.categoria_nombre || '-')}</span>
                                ${stockSourceNote(row)}
                            </div>
                            ${stateBadge(row)}
                        </div>
                        <div class="reportes-ventas-mobile-meta">
                            <span><i class="bi bi-building" aria-hidden="true"></i> ${escapeHtml(row?.sucursal_label || '-')}</span>
                            <span><i class="bi bi-box" aria-hidden="true"></i> ${escapeHtml(row?.almacen_label || '-')}</span>
                            <span><i class="bi bi-clock-history" aria-hidden="true"></i> ${escapeHtml(row?.actualizado_el || '-')}</span>
                        </div>
                        <div class="reportes-ventas-mobile-totals">
                            <span><small>Cantidad</small><strong>${escapeHtml(row?.cantidad_label || '0')}</strong></span>
                            <span><small>Valor</small><strong>${escapeHtml(row?.valor_total_label || '0,00')}</strong></span>
                        </div>
                    </article>
                `).join('');
            }
        }
    };

    const renderPagination = (meta) => {
        if (!(ui.pagination instanceof HTMLElement)) return;
        const current = Number(meta?.current_page || 1);
        const last = Number(meta?.last_page || 1);
        state.pagination = { current_page: current, last_page: last, total: Number(meta?.total || 0) };
        if (last <= 1) {
            ui.pagination.innerHTML = '';
            return;
        }
        const start = Math.max(1, current - 2);
        const end = Math.min(last, current + 2);
        const pages = [];
        for (let page = start; page <= end; page += 1) {
            pages.push(`<button type="button" class="master-page-btn ${page === current ? 'is-active' : ''}" data-page="${page}">${page}</button>`);
        }
        ui.pagination.innerHTML = `
            <button type="button" class="master-page-btn" data-page="${Math.max(1, current - 1)}" ${current <= 1 ? 'disabled' : ''} aria-label="Pagina anterior">
                <i class="bi bi-chevron-left" aria-hidden="true"></i>
            </button>
            ${pages.join('')}
            <button type="button" class="master-page-btn" data-page="${Math.min(last, current + 1)}" ${current >= last ? 'disabled' : ''} aria-label="Pagina siguiente">
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </button>
            <span class="master-page-status">Pagina ${current} de ${last}</span>
        `;
    };

    const loadDashboard = async () => {
        const payload = await requestJson(urls.dashboard, currentQueryParams({ page: '' }));
        const data = payload?.data || {};
        state.dashboard = data;
        renderSummary(data?.summary || {});
        renderInsights(data?.insights || []);
        renderRanking(ui.rankingCritical, data?.rankings?.critical || []);
        renderRanking(ui.rankingValue, data?.rankings?.value || []);
        renderCharts(root, data?.charts || {});
    };

    const loadList = async (page = 1) => {
        const payload = await requestJson(urls.list, currentQueryParams({ page }));
        renderRows(payload?.rows || []);
        renderPagination(payload?.meta || {});
    };

    const refreshAll = async (page = 1) => {
        try {
            if (ui.tbody instanceof HTMLElement) {
                ui.tbody.innerHTML = '<tr><td colspan="10" class="py-4 text-muted">Actualizando reporte de inventario...</td></tr>';
            }
            await loadDashboard();
            await loadList(page);
        } catch (error) {
            notify('error', error?.message || 'No se pudo actualizar el reporte de inventario.');
        }
    };

    const openPreview = (download = false) => {
        const target = new URL(urls.preview, window.location.href);
        Object.entries(currentQueryParams({})).forEach(([key, value]) => {
            const normalized = String(value ?? '').trim();
            if (normalized !== '') target.searchParams.set(key, normalized);
        });
        if (download) target.searchParams.set('download', '1');
        window.open(target.toString(), '_blank', 'noopener');
    };

    const loadOptions = async () => {
        const payload = await requestJson(urls.options);
        const data = payload?.data || {};
        state.allowAllBranches = Boolean(data?.allow_all_branches);
        populateSelect(ui.branch, data?.sucursales || [], 'Sucursal', state.allowAllBranches);
        populateSelect(ui.warehouse, data?.almacenes || [], 'Todos', false);
        populateSelect(ui.category, data?.categorias || [], 'Todas', false);
        populateSelect(ui.stateFilter, data?.estados || [], 'Todos', false);
        populateSelect(ui.currency, data?.monedas || [], 'Todas', false);
        writeFiltersToUi(data?.defaults || {});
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
        if (scanner.timer) window.cancelAnimationFrame(scanner.timer);
        scanner.timer = null;
        if (scanner.stream) {
            scanner.stream.getTracks().forEach((track) => track.stop());
        }
        scanner.stream = null;
        if (scanner.video instanceof HTMLVideoElement) scanner.video.srcObject = null;
        if (scanner.wrap instanceof HTMLElement) scanner.wrap.classList.remove('is-scanning');
    };

    const initDetector = () => {
        if (scanner.detector || !('BarcodeDetector' in window)) return;
        try {
            scanner.detector = new window.BarcodeDetector({ formats: ['qr_code', 'ean_13', 'code_128', 'code_39', 'upc_a', 'upc_e'] });
        } catch {
            scanner.detector = null;
        }
    };

    const handleScanValue = (value) => {
        const text = String(value || '').trim();
        if (text === '') return;
        if (ui.search instanceof HTMLInputElement) {
            ui.search.value = text;
            refreshAll(1);
        }
        playScannerSound();
        setScannerStatus(`Codigo detectado: ${text}`, 'success');
        if (scannerModal) window.setTimeout(() => scannerModal.hide(), 350);
    };

    const scanLoop = async () => {
        if (!scanner.active || !(scanner.video instanceof HTMLVideoElement) || !scanner.detector) return;
        try {
            const codes = await scanner.detector.detect(scanner.video);
            const first = Array.isArray(codes) ? codes[0] : null;
            if (first?.rawValue) {
                handleScanValue(first.rawValue);
                return;
            }
        } catch {
            // Keep the camera loop alive when a frame cannot be processed.
        }
        scanner.timer = window.requestAnimationFrame(scanLoop);
    };

    const fillCameraDevices = async () => {
        if (!(scanner.camera instanceof HTMLSelectElement) || !navigator.mediaDevices?.enumerateDevices) return;
        const devices = await navigator.mediaDevices.enumerateDevices().catch(() => []);
        const cameras = devices.filter((device) => device.kind === 'videoinput');
        scanner.camera.innerHTML = cameras.map((device, index) => `<option value="${escapeHtml(device.deviceId)}">${escapeHtml(device.label || `Camara ${index + 1}`)}</option>`).join('');
    };

    const startScanner = async () => {
        initDetector();
        if (!scanner.detector) {
            setScannerStatus('El navegador no tiene lector de codigos compatible. Puedes usar imagen o busqueda manual.', 'error');
            return;
        }
        stopScanner();
        try {
            const deviceId = scanner.camera instanceof HTMLSelectElement ? scanner.camera.value : '';
            const constraints = { video: deviceId !== '' ? { deviceId: { exact: deviceId } } : { facingMode: { ideal: 'environment' } }, audio: false };
            scanner.stream = await navigator.mediaDevices.getUserMedia(constraints);
            if (scanner.video instanceof HTMLVideoElement) {
                scanner.video.srcObject = scanner.stream;
                await scanner.video.play();
            }
            scanner.active = true;
            if (scanner.wrap instanceof HTMLElement) scanner.wrap.classList.add('is-scanning');
            setScannerStatus('Apunta la camara al codigo del producto.');
            scanner.timer = window.requestAnimationFrame(scanLoop);
        } catch {
            setScannerStatus('No se pudo acceder a la camara del dispositivo.', 'error');
        }
    };

    const scanImageFile = async (file) => {
        initDetector();
        if (!scanner.detector) {
            setScannerStatus('El navegador no permite leer codigos desde imagen.', 'error');
            return;
        }
        try {
            const bitmap = await createImageBitmap(file);
            const codes = await scanner.detector.detect(bitmap);
            const first = Array.isArray(codes) ? codes[0] : null;
            if (first?.rawValue) {
                handleScanValue(first.rawValue);
                return;
            }
            setScannerStatus('No se detecto ningun codigo en la imagen.', 'error');
        } catch {
            setScannerStatus('No se pudo procesar la imagen seleccionada.', 'error');
        }
    };

    const syncSearchScannerAvailability = () => {
        const enabled = isScannerSearchDevice();
        if (ui.searchScanner instanceof HTMLButtonElement) {
            ui.searchScanner.hidden = !enabled;
            ui.searchScanner.disabled = !enabled;
            ui.searchScanner.setAttribute('aria-hidden', enabled ? 'false' : 'true');
        }
    };

    if (ui.refresh instanceof HTMLButtonElement) ui.refresh.addEventListener('click', () => refreshAll(1));
    if (ui.apply instanceof HTMLButtonElement) ui.apply.addEventListener('click', () => refreshAll(1));
    if (ui.preview instanceof HTMLButtonElement) ui.preview.addEventListener('click', () => openPreview(false));
    if (ui.download instanceof HTMLButtonElement) ui.download.addEventListener('click', () => openPreview(true));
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
            if (page > 0) refreshAll(page);
        });
    }
    if (ui.search instanceof HTMLInputElement) {
        ui.search.addEventListener('input', () => {
            window.clearTimeout(state.searchTimer);
            state.searchTimer = window.setTimeout(() => refreshAll(1), 360);
        });
    }
    [ui.branch, ui.warehouse, ui.category, ui.stateFilter, ui.currency, ui.from, ui.to].forEach((node) => {
        if (node instanceof HTMLInputElement || node instanceof HTMLSelectElement) {
            node.addEventListener('change', () => refreshAll(1));
        }
    });
    if (ui.searchScanner instanceof HTMLButtonElement) {
        ui.searchScanner.addEventListener('click', () => {
            if (!scannerModal) return;
            scannerModal.show();
        });
    }
    window.addEventListener('message', (event) => {
        if (event.origin !== window.location.origin) return;
        if (event?.data?.type !== frameShellFullscreenStateType) return;
        setFullscreenState(Boolean(event.data.active), { applyLocal: false });
    });
    window.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && state.listFullscreen) setListFullscreenState(false);
    });
    window.addEventListener('resize', syncSearchScannerAvailability, { passive: true });

    if (scannerModalEl instanceof HTMLElement) {
        scannerModalEl.addEventListener('shown.bs.modal', async () => {
            setScannerStatus('Preparando lector...');
            await fillCameraDevices();
            await startScanner();
        });
        scannerModalEl.addEventListener('hidden.bs.modal', () => {
            stopScanner();
            setScannerStatus('Preparando lector...');
            if (scanner.file instanceof HTMLInputElement) scanner.file.value = '';
        });
    }
    if (scanner.start instanceof HTMLButtonElement) scanner.start.addEventListener('click', startScanner);
    if (scanner.stop instanceof HTMLButtonElement) scanner.stop.addEventListener('click', stopScanner);
    if (scanner.file instanceof HTMLInputElement) {
        scanner.file.addEventListener('change', () => {
            const file = scanner.file instanceof HTMLInputElement ? scanner.file.files?.[0] : null;
            if (file) scanImageFile(file);
        });
    }

    syncSearchScannerAvailability();
    setFullscreenState(false);
    setListFullscreenState(false);
    loadOptions()
        .then(() => refreshAll(1))
        .catch((error) => notify('error', error?.message || 'No se pudieron cargar las opciones del reporte de inventario.'));
};

const parseJsonScript = (selector) => {
    const node = document.querySelector(selector);
    if (!(node instanceof HTMLScriptElement)) return null;
    try {
        return JSON.parse(node.textContent || '{}');
    } catch {
        return null;
    }
};

const initReportesInventarioPreview = (scope = document) => {
    const root = scope.querySelector('#reportes-inventario-preview');
    if (!(root instanceof HTMLElement) || root.dataset.previewReady === '1') return;
    root.dataset.previewReady = '1';

    const body = document.body;
    const charts = parseJsonScript('#reportes-inventario-preview-charts') || {};
    const status = root.querySelector('.js-reportes-inventario-preview-status');
    const printButton = root.querySelector('.js-reportes-inventario-preview-print');
    const downloadButton = root.querySelector('.js-reportes-inventario-preview-download');
    const pdfUrl = String(body.dataset.pdfUrl || '').trim();
    const filename = String(body.dataset.downloadFilename || 'reporte-inventario-360.pdf').trim();
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const setStatus = (message) => {
        if (status instanceof HTMLElement) status.textContent = message;
    };

    const exportPdf = async () => {
        if (pdfUrl === '') return;
        const pages = [...root.querySelectorAll('.js-reportes-inventario-preview-page')].filter((node) => node instanceof HTMLElement);
        if (pages.length === 0) return;
        try {
            setStatus('Preparando paginas A4...');
            const images = [];
            for (const [index, page] of pages.entries()) {
                setStatus(`Rasterizando pagina ${index + 1} de ${pages.length}...`);
                images.push(await toJpeg(page, { quality: 0.95, pixelRatio: 2, backgroundColor: '#ffffff' }));
            }
            setStatus('Construyendo PDF...');
            const response = await fetch(pdfUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/pdf',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ pages: images, filename }),
            });
            if (!response.ok) throw new Error('No se pudo generar el PDF.');
            const blob = await response.blob();
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            link.remove();
            URL.revokeObjectURL(url);
            setStatus('PDF descargado correctamente.');
        } catch (error) {
            setStatus('No se pudo rasterizar. Usa imprimir como contingencia.');
            notify('error', error?.message || 'No se pudo generar el PDF.');
        }
    };

    renderCharts(root, charts);
    if (printButton instanceof HTMLButtonElement) printButton.addEventListener('click', () => window.print());
    if (downloadButton instanceof HTMLButtonElement) downloadButton.addEventListener('click', exportPdf);
    if (String(body.dataset.autoDownload || '0') === '1') {
        window.setTimeout(exportPdf, 650);
    }
};

const initReportesInventarioModule = (scope = document) => {
    initReportesInventarioPage(scope);
    initReportesInventarioPreview(scope);
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initReportesInventarioModule(document), { once: true });
} else {
    initReportesInventarioModule(document);
}

export default initReportesInventarioModule;
export { initReportesInventarioPage, initReportesInventarioPreview };
