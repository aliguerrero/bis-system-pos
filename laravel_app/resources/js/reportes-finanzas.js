import { toJpeg } from 'html-to-image';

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

const buildAmountToggle = (nativeLabel, alternateLabel, extraClass = '') => {
    const nativeText = safeText(nativeLabel, '0,00');
    const alternateText = String(alternateLabel ?? '').trim();
    const cssClass = String(extraClass || '').trim();
    const baseClass = `reportes-finanzas-amount-toggle ${cssClass}`.trim();
    if (alternateText === '' || alternateText === 'N/D') {
        return `<span class="${escapeHtml(baseClass)}">${escapeHtml(nativeText)}</span>`;
    }

    return `
        <button
            type="button"
            class="${escapeHtml(baseClass)} js-reportes-finanzas-equivalent-toggle"
            data-native-label="${escapeHtml(nativeText)}"
            data-alternate-label="${escapeHtml(`~ ${alternateText}`)}"
            title="Tocar para ver equivalente temporal"
            aria-label="Ver equivalente temporal"
        >
            <span class="reportes-finanzas-amount-native">${escapeHtml(nativeText)}</span>
        </button>
    `;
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
    if (!(node instanceof HTMLScriptElement)) return null;
    try {
        return JSON.parse(node.textContent || '{}');
    } catch {
        return null;
    }
};

const emptyChart = (message) => `
    <div class="reportes-finanzas-chart-empty">
        <i class="bi bi-graph-up-arrow" aria-hidden="true"></i>
        <span>${escapeHtml(message)}</span>
    </div>
`;

const buildLineChart = (points, seriesLabel) => {
    if (!Array.isArray(points) || points.length === 0) {
        return emptyChart('Sin datos para el grafico.');
    }

    const width = 480;
    const height = 220;
    const padding = 24;
    const values = points.map((point) => Math.abs(Number(point?.value || 0)));
    const maxValue = Math.max(...values, 1);
    const usableWidth = width - (padding * 2);
    const usableHeight = height - (padding * 2);
    const stepX = points.length > 1 ? usableWidth / (points.length - 1) : usableWidth / 2;
    const chartPoints = points.map((point, index) => {
        const value = Number(point?.value || 0);
        const x = padding + (stepX * index);
        const y = padding + usableHeight - ((Math.abs(value) / maxValue) * usableHeight);
        return {
            x,
            y,
            value,
            label: safeText(point?.short_label || point?.label, 'Dato'),
            fullLabel: safeText(point?.value_label, '0,00'),
            alternateLabel: String(point?.alternate_equivalent_label || '').trim(),
            count: Number(point?.count || 0),
        };
    });
    const linePath = chartPoints
        .map((point, index) => `${index === 0 ? 'M' : 'L'} ${point.x.toFixed(2)} ${point.y.toFixed(2)}`)
        .join(' ');
    const areaPath = `${linePath} L ${(padding + usableWidth).toFixed(2)} ${(padding + usableHeight).toFixed(2)} L ${padding.toFixed(2)} ${(padding + usableHeight).toFixed(2)} Z`;

    return `
        <div class="reportes-finanzas-chart-shell">
            <svg viewBox="0 0 ${width} ${height}" class="reportes-finanzas-chart-svg" role="img" aria-label="${escapeHtml(seriesLabel)}">
                <defs>
                    <linearGradient id="rf-line-gradient" x1="0%" x2="0%" y1="0%" y2="100%">
                        <stop offset="0%" stop-color="rgba(15, 118, 110, 0.34)"></stop>
                        <stop offset="100%" stop-color="rgba(15, 118, 110, 0.02)"></stop>
                    </linearGradient>
                </defs>
                <path d="${areaPath}" fill="url(#rf-line-gradient)"></path>
                <path d="${linePath}" fill="none" stroke="#0f766e" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"></path>
                ${chartPoints.map((point) => `
                    <circle cx="${point.x}" cy="${point.y}" r="5.5" fill="#ffffff" stroke="${point.value < 0 ? '#ef4444' : '#0f766e'}" stroke-width="3"></circle>
                `).join('')}
            </svg>
            <div class="reportes-finanzas-chart-axis">
                ${chartPoints.map((point) => `<span>${escapeHtml(point.label)}</span>`).join('')}
            </div>
            <div class="reportes-finanzas-chart-legend">
                ${chartPoints.slice(-3).map((point) => `
                    <span>
                        <strong>${escapeHtml(point.label)}</strong>
                        <small>${buildAmountToggle(point.fullLabel, point.alternateLabel, 'reportes-finanzas-chart-amount')} | ${formatNumber(point.count, 0)} ops.</small>
                    </span>
                `).join('')}
            </div>
        </div>
    `;
};

const buildBarChart = (points, seriesLabel) => {
    if (!Array.isArray(points) || points.length === 0) {
        return emptyChart('Sin datos para el grafico.');
    }
    const maxValue = Math.max(...points.map((point) => Math.abs(Number(point?.value || 0))), 1);

    return `
        <div class="reportes-finanzas-bar-chart" role="img" aria-label="${escapeHtml(seriesLabel)}">
            ${points.map((point) => {
                const value = Math.abs(Number(point?.value || 0));
                const ratio = Math.max(10, Math.round((value / maxValue) * 100));
                return `
                    <article class="reportes-finanzas-bar-row">
                        <div class="reportes-finanzas-bar-copy">
                            <strong>${escapeHtml(point?.label || 'Dato')}</strong>
                            <small>${buildAmountToggle(point?.value_label || '0,00', point?.alternate_equivalent_label || point?.equivalent_ves_label || '', 'reportes-finanzas-bar-amount')} | ${formatNumber(point?.count || 0, 0)} ops.</small>
                        </div>
                        <div class="reportes-finanzas-bar-track">
                            <span class="reportes-finanzas-bar-fill" style="width:${ratio}%"></span>
                        </div>
                    </article>
                `;
            }).join('')}
        </div>
    `;
};

const buildDonutChart = (points, seriesLabel) => {
    if (!Array.isArray(points) || points.length === 0) {
        return emptyChart('Sin datos para el grafico.');
    }
    const total = points.reduce((accumulator, point) => accumulator + Number(point?.value || 0), 0);
    const colors = ['#0f766e', '#059669', '#0ea5e9', '#f59e0b', '#ef4444', '#6366f1'];
    let offset = 0;
    const segments = points.map((point, index) => {
        const share = total > 0 ? (Number(point?.value || 0) / total) * 100 : 0;
        const segment = `
            <circle
                cx="60"
                cy="60"
                r="42"
                fill="none"
                stroke="${colors[index % colors.length]}"
                stroke-width="14"
                stroke-linecap="round"
                stroke-dasharray="${share} ${100 - share}"
                stroke-dashoffset="${-offset}"
            ></circle>
        `;
        offset += share;
        return segment;
    });

    return `
        <div class="reportes-finanzas-donut-shell" role="img" aria-label="${escapeHtml(seriesLabel)}">
            <svg viewBox="0 0 120 120" class="reportes-finanzas-donut-chart">
                ${segments.join('')}
                <circle cx="60" cy="60" r="27" fill="#ffffff"></circle>
                <text x="60" y="57" text-anchor="middle" class="reportes-finanzas-donut-value">${formatNumber(total, 0)}</text>
                <text x="60" y="71" text-anchor="middle" class="reportes-finanzas-donut-label">%</text>
            </svg>
            <div class="reportes-finanzas-donut-legend">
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
    if (!(scope instanceof Element) && !(scope instanceof Document)) return;
    scope.querySelectorAll('.js-reportes-finanzas-chart, .js-reportes-finanzas-preview-chart').forEach((node) => {
        if (!(node instanceof HTMLElement)) return;
        const key = String(node.dataset.chart || '').trim();
        const chart = charts?.[key] || {};
        const points = Array.isArray(chart?.points) ? chart.points : [];

        if (key === 'daily') {
            node.innerHTML = buildLineChart(points, String(chart?.series_label || 'Flujo diario'));
            return;
        }
        if (key === 'methods') {
            node.innerHTML = buildDonutChart(points, String(chart?.series_label || 'Mix por metodo'));
            return;
        }
        if (key === 'nature' || key === 'balances') {
            node.innerHTML = buildBarChart(points, String(chart?.series_label || 'Finanzas'));
            return;
        }
        node.innerHTML = emptyChart('Grafico no disponible.');
    });
};

const initReportesFinanzasPage = (scope = document) => {
    const root = scope.querySelector('#reportes-finanzas-app');
    if (!(root instanceof HTMLElement) || root.dataset.moduleReady === '1') return;
    root.dataset.moduleReady = '1';

    const frameShellFullscreenMessageType = 'bis:frame-shell-fullscreen';
    const frameShellFullscreenStateType = 'bis:frame-shell-fullscreen-state';
    const localFullscreenClass = 'reportes-finanzas-local-fullscreen-open';
    const listFullscreenClass = 'reportes-list-fullscreen-open';
    const isEmbedded = String(root.dataset.isEmbed || '0') === '1' && window.parent !== window;
    const urls = {
        options: String(root.dataset.optionsUrl || '').trim(),
        dashboard: String(root.dataset.dashboardUrl || '').trim(),
        list: String(root.dataset.listUrl || '').trim(),
        preview: String(root.dataset.previewUrl || '').trim(),
    };
    const ui = {
        refresh: root.querySelector('.js-reportes-finanzas-refresh'),
        fullscreen: root.querySelector('.js-reportes-finanzas-fullscreen'),
        preview: root.querySelector('.js-reportes-finanzas-preview'),
        download: root.querySelector('.js-reportes-finanzas-download'),
        apply: root.querySelector('.js-reportes-finanzas-apply'),
        search: root.querySelector('.js-reportes-finanzas-search'),
        branch: root.querySelector('.js-reportes-finanzas-branch'),
        account: root.querySelector('.js-reportes-finanzas-account'),
        method: root.querySelector('.js-reportes-finanzas-method'),
        currency: root.querySelector('.js-reportes-finanzas-currency'),
        nature: root.querySelector('.js-reportes-finanzas-nature'),
        from: root.querySelector('.js-reportes-finanzas-from'),
        to: root.querySelector('.js-reportes-finanzas-to'),
        listShell: root.querySelector('.js-reportes-finanzas-list-shell'),
        listFullscreen: root.querySelector('.js-reportes-finanzas-list-fullscreen'),
        tbody: root.querySelector('.js-reportes-finanzas-tbody'),
        mobileList: root.querySelector('.js-reportes-finanzas-mobile-list'),
        pagination: root.querySelector('.js-reportes-finanzas-pagination'),
        insights: root.querySelector('.js-reportes-finanzas-insights'),
        rankingAccounts: root.querySelector('.js-reportes-finanzas-ranking-accounts'),
        rankingMethods: root.querySelector('.js-reportes-finanzas-ranking-methods'),
        kpiBalance: root.querySelector('.js-reportes-finanzas-kpi-balance'),
        kpiBalanceCaption: root.querySelector('.js-reportes-finanzas-kpi-balance-caption'),
        kpiIncome: root.querySelector('.js-reportes-finanzas-kpi-income'),
        kpiExpense: root.querySelector('.js-reportes-finanzas-kpi-expense'),
        kpiNet: root.querySelector('.js-reportes-finanzas-kpi-net'),
        kpiPayments: root.querySelector('.js-reportes-finanzas-kpi-payments'),
        kpiAccounts: root.querySelector('.js-reportes-finanzas-kpi-accounts'),
        kpiIgtf: root.querySelector('.js-reportes-finanzas-kpi-igtf'),
        balanceStrip: root.querySelector('.js-reportes-finanzas-balance-strip'),
        chartNoteDaily: root.querySelector('.js-reportes-finanzas-chart-note-daily'),
    };
    const state = {
        fullscreen: false,
        listFullscreen: false,
        allowAllBranches: false,
        dashboard: null,
        searchTimer: null,
        pagination: { current_page: 1, last_page: 1, total: 0 },
    };
    let equivalentTooltip = null;
    let equivalentTooltipTimer = 0;
    let equivalentTooltipButton = null;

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
            throw new Error(String(payload?.message || 'No se pudo completar la consulta financiera.'));
        }
        return payload;
    };

    const populateSelect = (select, options, placeholder, includeAll = false) => {
        if (!(select instanceof HTMLSelectElement)) return;
        const current = select.value;
        const rows = [];
        if (includeAll) {
            rows.push('<option value="all">Todas</option>');
        } else {
            rows.push(`<option value="">${escapeHtml(placeholder)}</option>`);
        }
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
        if (ui.account instanceof HTMLSelectElement) ui.account.value = String(defaults?.cuenta_id ?? '');
        if (ui.method instanceof HTMLSelectElement) ui.method.value = String(defaults?.metodo_id ?? '');
        if (ui.currency instanceof HTMLSelectElement) ui.currency.value = String(defaults?.moneda ?? '');
        if (ui.nature instanceof HTMLSelectElement) ui.nature.value = String(defaults?.naturaleza ?? '');
        if (ui.from instanceof HTMLInputElement) ui.from.value = String(defaults?.fecha_desde ?? '');
        if (ui.to instanceof HTMLInputElement) ui.to.value = String(defaults?.fecha_hasta ?? '');
        if (ui.search instanceof HTMLInputElement) ui.search.value = String(defaults?.q ?? '');
    };

    const currentQueryParams = (overrides = {}) => ({
        sucursal_id: ui.branch instanceof HTMLSelectElement ? ui.branch.value : '',
        cuenta_id: ui.account instanceof HTMLSelectElement ? ui.account.value : '',
        metodo_id: ui.method instanceof HTMLSelectElement ? ui.method.value : '',
        moneda: ui.currency instanceof HTMLSelectElement ? ui.currency.value : '',
        naturaleza: ui.nature instanceof HTMLSelectElement ? ui.nature.value : '',
        fecha_desde: ui.from instanceof HTMLInputElement ? ui.from.value : '',
        fecha_hasta: ui.to instanceof HTMLInputElement ? ui.to.value : '',
        q: ui.search instanceof HTMLInputElement ? ui.search.value : '',
        per_page: 25,
        ...overrides,
    });

    const openPreview = (download = false) => {
        const target = new URL(urls.preview, window.location.href);
        Object.entries(currentQueryParams({})).forEach(([key, value]) => {
            const normalized = String(value ?? '').trim();
            if (normalized !== '') target.searchParams.set(key, normalized);
        });
        if (download) target.searchParams.set('download', '1');
        window.open(target.toString(), '_blank', 'noopener');
    };

    const setFullscreenState = (active, { applyLocal = !isEmbedded } = {}) => {
        state.fullscreen = Boolean(active);
        if (ui.fullscreen instanceof HTMLButtonElement) {
            const icon = ui.fullscreen.querySelector('i');
            ui.fullscreen.classList.toggle('is-active', state.fullscreen);
            ui.fullscreen.setAttribute('aria-pressed', state.fullscreen ? 'true' : 'false');
            ui.fullscreen.setAttribute('title', state.fullscreen ? 'Salir de pantalla completa' : 'Pantalla completa');
            ui.fullscreen.setAttribute('aria-label', state.fullscreen ? 'Salir de pantalla completa' : 'Pantalla completa');
            if (icon instanceof HTMLElement) {
                icon.className = state.fullscreen ? 'bi bi-fullscreen-exit' : 'bi bi-arrows-fullscreen';
            }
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
            if (icon instanceof HTMLElement) {
                icon.className = state.listFullscreen ? 'bi bi-fullscreen-exit' : 'bi bi-arrows-fullscreen';
            }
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

    const ensureEquivalentTooltip = () => {
        if (equivalentTooltip instanceof HTMLElement) {
            return equivalentTooltip;
        }

        equivalentTooltip = document.createElement('div');
        equivalentTooltip.className = 'header-device-popover reportes-finanzas-floating-equivalent';
        equivalentTooltip.setAttribute('role', 'tooltip');
        equivalentTooltip.innerHTML = `
            <p class="mb-0 chip-name reportes-finanzas-floating-equivalent-value"></p>
            <span class="chip-role reportes-finanzas-floating-equivalent-note">Equivalente con tasa vigente</span>
        `;
        document.body.appendChild(equivalentTooltip);

        return equivalentTooltip;
    };

    const hideEquivalentTooltip = () => {
        if (equivalentTooltipTimer > 0) {
            window.clearTimeout(equivalentTooltipTimer);
            equivalentTooltipTimer = 0;
        }
        if (equivalentTooltip instanceof HTMLElement) {
            equivalentTooltip.classList.remove('is-visible');
            equivalentTooltip.hidden = true;
            equivalentTooltip.removeAttribute('data-placement');
        }
        if (equivalentTooltipButton instanceof HTMLButtonElement) {
            delete equivalentTooltipButton.dataset.toggleTimer;
        }
        equivalentTooltipButton = null;
    };

    const showTemporaryEquivalent = (button) => {
        if (!(button instanceof HTMLButtonElement)) return;
        const nativeLabel = String(button.dataset.nativeLabel || '').trim();
        const alternateLabel = String(button.dataset.alternateLabel || button.dataset.vesLabel || '').trim();
        if (nativeLabel === '' || alternateLabel === '') return;

        hideEquivalentTooltip();

        const tooltip = ensureEquivalentTooltip();
        const rect = button.getBoundingClientRect();
        const value = tooltip.querySelector('.reportes-finanzas-floating-equivalent-value');
        if (value instanceof HTMLElement) {
            value.textContent = alternateLabel;
        }
        equivalentTooltipButton = button;

        const placeAbove = rect.bottom + 104 > window.innerHeight && rect.top > 104;
        tooltip.setAttribute('data-placement', placeAbove ? 'top' : 'bottom');
        tooltip.hidden = false;
        const tooltipWidth = Math.min(Number(tooltip.offsetWidth || 190), Math.max(190, window.innerWidth - 24));
        const minLeft = 12 + (tooltipWidth / 2);
        const maxLeft = window.innerWidth - 12 - (tooltipWidth / 2);
        const targetLeft = rect.left + (rect.width / 2);
        tooltip.style.left = `${Math.round(Math.max(minLeft, Math.min(maxLeft, targetLeft)))}px`;
        tooltip.style.top = `${Math.round(placeAbove ? Math.max(12, rect.top - 12) : Math.max(12, Math.min(window.innerHeight - 42, rect.bottom + 12)))}px`;
        tooltip.classList.add('is-visible');
        equivalentTooltipTimer = window.setTimeout(() => {
            hideEquivalentTooltip();
        }, 3200);
        button.dataset.toggleTimer = String(equivalentTooltipTimer);
    };

    const renderSummary = (summary = {}) => {
        const writeAmount = (node, label, alternate, cssClass) => {
            if (!(node instanceof HTMLElement)) return;
            node.innerHTML = buildAmountToggle(label, alternate, cssClass);
        };

        if (ui.kpiBalance instanceof HTMLElement) ui.kpiBalance.textContent = safeText(summary.balance_total_label, '0,00');
        if (ui.kpiBalanceCaption instanceof HTMLElement) ui.kpiBalanceCaption.textContent = safeText(summary.balance_caption, 'Saldo por moneda');
        writeAmount(ui.kpiIncome, summary.income_total_label, summary.income_total_alternate_label, 'reportes-finanzas-kpi-amount');
        writeAmount(ui.kpiExpense, summary.expense_total_label, summary.expense_total_alternate_label, 'reportes-finanzas-kpi-amount');
        writeAmount(ui.kpiNet, summary.net_total_label, summary.net_total_alternate_label, 'reportes-finanzas-kpi-amount');
        if (ui.kpiPayments instanceof HTMLElement) ui.kpiPayments.textContent = safeText(summary.payments_count_label, '0');
        if (ui.kpiAccounts instanceof HTMLElement) ui.kpiAccounts.textContent = safeText(summary.active_accounts_label, '0');
        writeAmount(ui.kpiIgtf, summary.igtf_total_label, summary.igtf_total_alternate_label, 'reportes-finanzas-kpi-amount');
        if (ui.balanceStrip instanceof HTMLElement) {
            const balances = Array.isArray(summary.balance_by_currency) ? summary.balance_by_currency : [];
            ui.balanceStrip.innerHTML = balances.length
                ? balances.map((item) => `
                    <span>
                        <strong>${escapeHtml(item?.currency || 'VES')}</strong>
                        ${buildAmountToggle(item?.total_label || '0,00', item?.total_alternate_equivalent_label || item?.total_ves_equivalent_label || '', 'reportes-finanzas-balance-amount')}
                        <small>${formatNumber(item?.accounts || 0, 0)} cuentas</small>
                    </span>
                `).join('')
                : '<span><strong>Saldo</strong> Sin cuentas financieras para el filtro.</span>';
        }
    };

    const renderInsights = (insights) => {
        if (!(ui.insights instanceof HTMLElement)) return;
        const rows = Array.isArray(insights) ? insights.slice(0, 4) : [];
        ui.insights.innerHTML = rows.length
            ? rows.map((insight) => `
                <article class="reportes-finanzas-insight-card">
                    <small>${escapeHtml(insight?.title || 'Insight')}</small>
                    <strong>${escapeHtml(insight?.title || 'Lectura ejecutiva')}</strong>
                    <p class="mb-0">${escapeHtml(insight?.body || '')}</p>
                </article>
            `).join('')
            : `
                <article class="reportes-finanzas-insight-card">
                    <small>Insight</small>
                    <strong>Sin datos suficientes</strong>
                    <p class="mb-0">No hay operaciones para generar lectura ejecutiva del periodo.</p>
                </article>
            `;
    };

    const renderRankingList = (container, items, emptyMessage) => {
        if (!(container instanceof HTMLElement)) return;
        const rows = Array.isArray(items) ? items : [];
        if (!rows.length) {
            container.innerHTML = `<div class="reportes-finanzas-ranking-empty">${escapeHtml(emptyMessage)}</div>`;
            return;
        }
        container.innerHTML = rows.map((item, index) => {
            const metricMarkup = buildAmountToggle(item?.metric_label || '0,00', item?.alternate_equivalent_label || item?.equivalent_ves_label || '', 'reportes-finanzas-ranking-metric');

            return `
                <article class="reportes-finanzas-ranking-item">
                    <div class="reportes-finanzas-ranking-index">${index + 1}</div>
                    <div class="reportes-finanzas-ranking-copy">
                        <strong>${escapeHtml(item?.label || 'Dato')}</strong>
                        <small>${escapeHtml(item?.support_label || '')}</small>
                    </div>
                    ${metricMarkup}
                </article>
            `;
        }).join('');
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
            <span class="master-page-info">Pagina ${current} de ${last}</span>
        `;
    };

    const renderRows = (rows) => {
        const records = Array.isArray(rows) ? rows : [];
        if (ui.tbody instanceof HTMLElement) {
            ui.tbody.innerHTML = records.length
                ? records.map((row) => `
                    <tr>
                        <td>${escapeHtml(row?.date_label || '-')}</td>
                        <td>
                            <div class="reportes-finanzas-table-main">
                                <strong>${escapeHtml(row?.source_label || 'Movimiento')}</strong>
                                <small>${escapeHtml(row?.description || '-')}</small>
                            </div>
                        </td>
                        <td>${escapeHtml(row?.branch_label || 'Sin sucursal')}</td>
                        <td>
                            <div class="reportes-finanzas-table-main">
                                <strong>${escapeHtml(row?.account_label || 'Sin cuenta')}</strong>
                                <small>${escapeHtml(row?.method_label || 'Sin metodo')}</small>
                            </div>
                        </td>
                        <td><span class="reportes-finanzas-status-badge ${row?.naturaleza === 'debito' ? 'is-debit' : 'is-credit'}">${escapeHtml(row?.naturaleza_label || '-')}</span></td>
                        <td><span class="reportes-finanzas-currency-chip">${escapeHtml(row?.moneda || 'VES')}</span></td>
                        <td>${buildAmountToggle(row?.amount_native_label || '0,00', row?.amount_alternate_equivalent_label || '', 'reportes-finanzas-table-amount')}</td>
                        <td>${escapeHtml(row?.reference || '-')}</td>
                    </tr>
                `).join('')
                : '<tr><td colspan="8" class="py-4 text-muted">No hay operaciones financieras para los filtros actuales.</td></tr>';
        }

        if (ui.mobileList instanceof HTMLElement) {
            ui.mobileList.innerHTML = records.length
                ? records.map((row) => `
                    <article class="products-mobile-card reportes-finanzas-mobile-card">
                        <div class="products-mobile-card-head">
                            <div class="products-mobile-card-head-main">
                                <span class="products-mobile-chip">${escapeHtml(row?.source_label || 'Movimiento')}</span>
                                <span class="reportes-finanzas-status-badge ${row?.naturaleza === 'debito' ? 'is-debit' : 'is-credit'}">${escapeHtml(row?.naturaleza_label || '-')}</span>
                            </div>
                            <span class="master-code-chip">${escapeHtml(row?.moneda || 'VES')}</span>
                        </div>
                        <div class="products-mobile-main reportes-finanzas-mobile-main">
                            <div class="products-mobile-main-copy">
                                <strong class="products-mobile-title">${escapeHtml(row?.reference || 'Sin referencia')}</strong>
                                <p class="products-mobile-subtitle mb-1">${escapeHtml(row?.account_label || 'Sin cuenta')} / ${escapeHtml(row?.method_label || 'Sin metodo')}</p>
                                <div class="reportes-finanzas-mobile-meta">
                                    <span>${escapeHtml(row?.date_label || '-')}</span>
                                    <span>${escapeHtml(row?.branch_label || 'Sin sucursal')}</span>
                                </div>
                            </div>
                        </div>
                        <div class="reportes-finanzas-mobile-totals">
                            <div>
                                <small>Monto</small>
                                <strong>${buildAmountToggle(row?.amount_native_label || '0,00', row?.amount_alternate_equivalent_label || '', 'reportes-finanzas-mobile-amount')}</strong>
                            </div>
                        </div>
                    </article>
                `).join('')
                : '<div class="products-mobile-empty">No hay operaciones financieras para los filtros actuales.</div>';
        }
    };

    const loadDashboard = async () => {
        const payload = await requestJson(urls.dashboard, currentQueryParams({}));
        state.dashboard = payload?.data || {};
        renderSummary(state.dashboard?.summary || {});
        renderInsights(state.dashboard?.insights || []);
        renderRankingList(ui.rankingAccounts, state.dashboard?.rankings?.accounts?.items || [], 'Sin cuentas destacadas para el filtro.');
        renderRankingList(ui.rankingMethods, state.dashboard?.rankings?.methods?.items || [], 'Sin metodos destacados para el filtro.');
        renderChartsIntoScope(root, state.dashboard?.charts || {});
        if (ui.chartNoteDaily instanceof HTMLElement) {
            ui.chartNoteDaily.textContent = safeText(state.dashboard?.charts?.daily?.series_label, 'Neto');
        }
    };

    const loadList = async (page = 1) => {
        const payload = await requestJson(urls.list, currentQueryParams({ page }));
        renderRows(payload?.rows || []);
        renderPagination(payload?.meta || {});
    };

    const refreshAll = async (page = 1) => {
        try {
            if (ui.tbody instanceof HTMLElement) {
                ui.tbody.innerHTML = '<tr><td colspan="8" class="py-4 text-muted">Actualizando reporte financiero...</td></tr>';
            }
            if (ui.mobileList instanceof HTMLElement) {
                ui.mobileList.innerHTML = '<div class="products-mobile-empty">Actualizando reporte financiero...</div>';
            }
            await Promise.all([loadDashboard(), loadList(page)]);
        } catch (error) {
            notify('error', error?.message || 'No se pudo actualizar el reporte financiero.');
            if (ui.tbody instanceof HTMLElement) {
                ui.tbody.innerHTML = '<tr><td colspan="8" class="py-4 text-danger">Error cargando reporte financiero.</td></tr>';
            }
            if (ui.mobileList instanceof HTMLElement) {
                ui.mobileList.innerHTML = '<div class="products-mobile-empty text-danger">Error cargando reporte financiero.</div>';
            }
        }
    };

    const loadOptions = async () => {
        const payload = await requestJson(urls.options);
        const data = payload?.data || {};
        state.allowAllBranches = Boolean(data?.allow_all_branches);
        populateSelect(ui.branch, data?.sucursales || [], 'Sucursal', state.allowAllBranches);
        populateSelect(ui.account, data?.cuentas || [], 'Todas', false);
        populateSelect(ui.method, data?.metodos || [], 'Todos', false);
        populateSelect(ui.currency, data?.monedas || [], 'Todas', false);
        populateSelect(ui.nature, data?.naturalezas || [], 'Todos', false);
        writeFiltersToUi(data?.defaults || {});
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
    root.addEventListener('click', (event) => {
        const button = event.target instanceof Element ? event.target.closest('.js-reportes-finanzas-equivalent-toggle') : null;
        if (!(button instanceof HTMLButtonElement)) return;
        event.preventDefault();
        event.stopPropagation();
        showTemporaryEquivalent(button);
    });
    root.addEventListener('pointerdown', (event) => {
        const button = event.target instanceof Element ? event.target.closest('.js-reportes-finanzas-equivalent-toggle') : null;
        if (!(button instanceof HTMLButtonElement)) return;
        event.preventDefault();
        event.stopPropagation();
        showTemporaryEquivalent(button);
    });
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
    [ui.branch, ui.account, ui.method, ui.currency, ui.nature, ui.from, ui.to].forEach((node) => {
        if (node instanceof HTMLInputElement || node instanceof HTMLSelectElement) {
            node.addEventListener('change', () => refreshAll(1));
        }
    });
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
    window.addEventListener('scroll', hideEquivalentTooltip, { passive: true });
    window.addEventListener('resize', hideEquivalentTooltip, { passive: true });

    setFullscreenState(false);
    setListFullscreenState(false);
    loadOptions()
        .then(() => refreshAll(1))
        .catch((error) => {
            notify('error', error?.message || 'No se pudieron cargar las opciones del reporte financiero.');
        });
};

const initReportesFinanzasPreview = (scope = document) => {
    const root = scope.querySelector('#reportes-finanzas-preview');
    if (!(root instanceof HTMLElement) || root.dataset.previewReady === '1') return;
    root.dataset.previewReady = '1';

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const payload = parseJsonScript('#reportes-finanzas-preview-payload') || {};
    const statusEl = root.querySelector('.js-reportes-finanzas-preview-status');
    const printButton = root.querySelector('.js-reportes-finanzas-preview-print');
    const downloadButton = root.querySelector('.js-reportes-finanzas-preview-download');
    const pdfUrl = String(root.dataset.pdfUrl || '').trim();
    const filename = String(root.dataset.downloadFilename || 'reporte-finanzas-360.pdf').trim();
    const autoDownload = String(root.dataset.autoDownload || '0') === '1';

    const setStatus = (message) => {
        if (statusEl instanceof HTMLElement) statusEl.textContent = String(message || '');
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
        if (pdfUrl === '') throw new Error('No se encontro la ruta de exportacion PDF.');
        const pages = Array.from(root.querySelectorAll('.js-reportes-finanzas-paper'));
        if (pages.length === 0) throw new Error('No hay paginas disponibles para exportar.');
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
        if (renderedPages.length === 0) throw new Error('No se pudieron generar las imagenes del reporte.');

        setStatus('Construyendo archivo PDF...');
        const response = await fetch(pdfUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/pdf,application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({ filename, pages: renderedPages }),
        });
        if (!response.ok) {
            const errorPayload = await response.json().catch(() => ({}));
            throw new Error(String(errorPayload?.message || 'No se pudo generar el PDF.'));
        }
        downloadBlob(await response.blob(), filename);
        setStatus('PDF generado correctamente.');
    };

    renderChartsIntoScope(root, payload?.charts || {});
    if (printButton instanceof HTMLButtonElement) printButton.addEventListener('click', () => window.print());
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
            } catch {
                setStatus('Fallo la exportacion PDF. Abriendo impresion del navegador...');
                window.setTimeout(() => window.print(), 260);
            }
        }, 280);
    }
};

const initReportesFinanzasModule = (scope = document) => {
    initReportesFinanzasPage(scope);
    initReportesFinanzasPreview(scope);
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initReportesFinanzasModule(document), { once: true });
} else {
    initReportesFinanzasModule(document);
}

export default initReportesFinanzasModule;
