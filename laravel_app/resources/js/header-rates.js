const appBody = document.body;

if (appBody instanceof HTMLBodyElement) {
    const urls = {
        quick: String(appBody.dataset.ratesQuickUrl || ''),
        auto: String(appBody.dataset.ratesQuickAutoUrl || ''),
        manual: String(appBody.dataset.ratesQuickManualUrl || ''),
    };
    const readOnly = String(appBody.dataset.ratesQuickReadonly || '0') === '1';

    const modalEl = document.getElementById('quickRatesModal');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    if (modalEl && urls.quick && urls.auto && urls.manual) {
        const ui = {
            list: modalEl.querySelector('.js-quick-rates-list'),
            refresh: modalEl.querySelector('.js-quick-rates-refresh'),
            autoAll: modalEl.querySelector('.js-quick-rates-auto-all'),
            loadingOverlay: null,
            loadingOverlayLabel: null,
        };

        const state = {
            rows: new Map(),
            today: '',
            loading: false,
        };

        const hasAutoAuthorizationBridge = () => typeof window.BISQuickRatesAutoGuard === 'function';
        const canUseAutoActions = () => !readOnly || hasAutoAuthorizationBridge();
        const normalizeAutoAuthorization = (value) => {
            if (value === false || value === null || value === undefined) {
                return {
                    allowed: false,
                    adminPassword: '',
                    approvalRequestId: 0,
                };
            }
            if (value === true) {
                return {
                    allowed: true,
                    adminPassword: '',
                    approvalRequestId: 0,
                };
            }
            if (typeof value === 'object') {
                return {
                    allowed: value.allowed !== false,
                    adminPassword: String(value.admin_password || '').trim(),
                    approvalRequestId: Number(value.approval_request_id || 0) || 0,
                };
            }

            return {
                allowed: Boolean(value),
                adminPassword: '',
                approvalRequestId: 0,
            };
        };
        const requestAutoAuthorization = async (pairKey = null) => {
            const guard = window.BISQuickRatesAutoGuard;
            if (typeof guard !== 'function') {
                return normalizeAutoAuthorization({ allowed: !readOnly });
            }
            try {
                const response = await guard({
                    pairKey: pairKey ? String(pairKey) : '',
                });
                return normalizeAutoAuthorization(response);
            } catch {
                return normalizeAutoAuthorization(false);
            }
        };

        const alerts = () => window.BISAlerts || null;

        const notify = (type, message) => {
            if (!message) return;
            const alertApi = alerts();
            if (alertApi?.toast) {
                alertApi.toast(type, message);
            }
        };

        const e = (value) => String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');

        const parseRate = (value) => {
            const normalized = String(value ?? '').trim().replace(',', '.');
            const number = Number(normalized);
            if (!Number.isFinite(number) || number <= 0) {
                return null;
            }
            return number;
        };
        const sanitizeRateInputValue = (value) => {
            const raw = String(value ?? '').trim();
            let result = '';
            let hasDecimal = false;
            let decimalChar = '';
            let decimalCount = 0;

            for (const char of raw) {
                if (/\d/.test(char)) {
                    if (hasDecimal) {
                        if (decimalCount >= 2) continue;
                        decimalCount += 1;
                    }
                    result += char;
                    continue;
                }

                if ((char === ',' || char === '.') && !hasDecimal) {
                    hasDecimal = true;
                    decimalChar = char;
                    result += char;
                }
            }

            if (result === decimalChar && decimalChar !== '') {
                return `0${decimalChar}`;
            }

            return result;
        };
        const formatRateInputValue = (value) => {
            const parsed = parseRate(value);
            return parsed !== null ? parsed.toFixed(2) : sanitizeRateInputValue(value);
        };

        const parseDateTime = (value) => {
            const raw = String(value ?? '').trim();
            if (raw === '') return null;
            const normalized = raw.includes('T') ? raw : raw.replace(' ', 'T');
            const parsed = new Date(normalized);
            if (Number.isNaN(parsed.getTime())) return null;
            return parsed;
        };

        const formatDateTime = (value) => {
            const parsed = parseDateTime(value);
            if (!(parsed instanceof Date)) return 'N/D';
            return parsed.toLocaleString('es-VE', {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                hour12: true,
            });
        };

        const resolveRateIconClass = (row) => {
            const pair = String(row?.par || '').toUpperCase();
            if (pair.includes('USDT')) return 'bi-currency-bitcoin';
            if (pair.includes('USD')) return 'bi-currency-dollar';
            if (pair.includes('EUR')) return 'bi-currency-euro';
            if (pair.includes('CNY') || pair.includes('JPY')) return 'bi-currency-yen';
            return 'bi-currency-exchange';
        };

        const resolveCurrentScheduleWindow = (baseDate = new Date()) => {
            const now = new Date(baseDate.getTime());
            const dayStart = new Date(now.getFullYear(), now.getMonth(), now.getDate(), 0, 0, 0, 0);
            const morningStart = new Date(dayStart.getTime());
            morningStart.setHours(8, 0, 0, 0);
            const afternoonStart = new Date(dayStart.getTime());
            afternoonStart.setHours(13, 0, 0, 0);

            // Ventana 1: 08:00 - 13:00 (mismo dia)
            if (now >= morningStart && now < afternoonStart) {
                return {
                    start: morningStart,
                    end: afternoonStart,
                };
            }

            // Ventana 2: 13:00 - 08:00 del dia siguiente
            if (now >= afternoonStart) {
                const nextMorningStart = new Date(morningStart.getTime());
                nextMorningStart.setDate(nextMorningStart.getDate() + 1);

                return {
                    start: afternoonStart,
                    end: nextMorningStart,
                };
            }

            const previousAfternoonStart = new Date(afternoonStart.getTime());
            previousAfternoonStart.setDate(previousAfternoonStart.getDate() - 1);

            return {
                start: previousAfternoonStart,
                end: morningStart,
            };
        };

        const resolveRateScheduleState = (row) => {
            const updatedAt = parseDateTime(row?.actualizada_en || '');
            if (!(updatedAt instanceof Date)) {
                return {
                    className: 'is-warning',
                    label: 'Pendiente',
                    updatedLabel: 'N/D',
                };
            }

            const windowInfo = resolveCurrentScheduleWindow(new Date());
            const isCurrent = updatedAt >= windowInfo.start;

            return {
                className: isCurrent ? 'is-success' : 'is-warning',
                label: isCurrent ? 'Actualizada' : 'Pendiente',
                updatedLabel: formatDateTime(row?.actualizada_en || row?.fecha || ''),
            };
        };

        const rowMarkup = (row) => {
            const rateValue = row.valor !== null && row.valor !== undefined ? String(row.valor) : '';
            const state = resolveRateScheduleState(row);
            const iconClass = resolveRateIconClass(row);
            let actionsMarkup = '';
            if (!canUseAutoActions()) {
                actionsMarkup = '';
            } else if (readOnly) {
                actionsMarkup = `
                    <div class="quick-rate-actions d-flex justify-content-end">
                        <button
                            type="button"
                            class="btn page-btn-soft btn-icon-only js-quick-rate-auto"
                            data-pair-key="${e(row.pair_key)}"
                            title="Actualizar automatico"
                            aria-label="Actualizar automatico"
                        >
                            <i class="bi bi-magic" aria-hidden="true"></i>
                        </button>
                    </div>
                `;
            } else {
                actionsMarkup = `
                    <div class="input-group input-group-sm quick-rate-actions">
                        <span class="input-group-text">Manual</span>
                        <input
                            type="text"
                            inputmode="decimal"
                            class="form-control js-quick-rate-input"
                            data-pair-key="${e(row.pair_key)}"
                            data-app-vk-layout="numeric"
                            value="${e(formatRateInputValue(rateValue))}"
                            placeholder="0.00"
                            autocomplete="off"
                        >
                        <button
                            type="button"
                            class="btn page-btn-soft btn-icon-only js-quick-rate-save"
                            data-pair-key="${e(row.pair_key)}"
                            title="Guardar manual"
                            aria-label="Guardar manual"
                        >
                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                        </button>
                        <button
                            type="button"
                            class="btn page-btn-soft btn-icon-only js-quick-rate-auto"
                            data-pair-key="${e(row.pair_key)}"
                            title="Actualizar automatico"
                            aria-label="Actualizar automatico"
                        >
                            <i class="bi bi-magic" aria-hidden="true"></i>
                        </button>
                    </div>
                `;
            }

            return `
                <article class="quick-rate-item ${e(state.className)}" data-pair-key="${e(row.pair_key)}">
                    <div class="quick-rate-core">
                        <div class="quick-rate-icon-badge">
                            <i class="bi ${e(iconClass)}" aria-hidden="true"></i>
                        </div>
                        <div class="quick-rate-body">
                            <p class="quick-rate-title mb-0">${e(row.par)}</p>
                            <p class="quick-rate-value mb-0">${e(row.valor_label || 'N/D')}</p>
                            <small class="quick-rate-meta">Ultima actualizacion: ${e(state.updatedLabel)}</small>
                        </div>
                        <span class="quick-rate-chip ${e(state.className)}">${e(state.label)}</span>
                    </div>
                    ${actionsMarkup}
                </article>
            `;
        };

        const renderRows = () => {
            if (!(ui.list instanceof HTMLElement)) return;
            const rows = Array.from(state.rows.values());
            if (!rows.length) {
                ui.list.innerHTML = '<div class="quick-rate-empty">No hay tasas configuradas.</div>';
                syncToolbarState();
                return;
            }
            ui.list.innerHTML = rows.map((row) => rowMarkup(row)).join('');
            syncToolbarState();
        };

        const syncToolbarState = () => {
            const hasRows = state.rows.size > 0;
            if (ui.refresh instanceof HTMLButtonElement) {
                ui.refresh.disabled = state.loading;
            }
            if (ui.autoAll instanceof HTMLButtonElement) {
                const allowAuto = canUseAutoActions();
                ui.autoAll.disabled = state.loading || !hasRows || !allowAuto;
                ui.autoAll.classList.toggle('d-none', !allowAuto);
            }
        };

        const setLoading = (loading) => {
            state.loading = Boolean(loading);
            syncToolbarState();
        };

        const setAutoProgress = (loading, label = '') => {
            if (!(ui.loadingOverlay instanceof HTMLElement)) {
                const overlay = document.createElement('div');
                overlay.className = 'quick-rates-loading-overlay d-none';
                overlay.setAttribute('role', 'status');
                overlay.setAttribute('aria-live', 'assertive');
                overlay.innerHTML = `
                    <div class="quick-rates-loading-content">
                        <span class="spinner-border" aria-hidden="true"></span>
                        <span class="quick-rates-loading-label js-quick-rates-loading-label">Actualizando tasas...</span>
                    </div>
                `;
                document.body.appendChild(overlay);
                ui.loadingOverlay = overlay;
                ui.loadingOverlayLabel = overlay.querySelector('.js-quick-rates-loading-label');
            }

            if (ui.loadingOverlay instanceof HTMLElement) {
                ui.loadingOverlay.classList.toggle('d-none', !loading);
            }
            if (loading && ui.loadingOverlayLabel instanceof HTMLElement) {
                ui.loadingOverlayLabel.textContent = label || 'Actualizando tasas...';
            }
            document.body.classList.toggle('quick-rates-is-busy', Boolean(loading));
        };

        const loadSummary = async () => {
            if (!(ui.list instanceof HTMLElement)) return;
            setLoading(true);
            ui.list.innerHTML = '<div class="quick-rate-empty">Cargando tasas...</div>';

            try {
                const response = await fetch(urls.quick, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const payload = await response.json().catch(() => ({}));

                if (!response.ok || payload?.ok === false) {
                    throw new Error(payload?.message || 'No se pudieron cargar las tasas.');
                }

                const rows = Array.isArray(payload.rows) ? payload.rows : [];
                state.rows = new Map(rows.map((row) => [String(row.pair_key || ''), row]));
                state.today = String(payload?.meta?.today || '');
                renderRows();
            } catch (error) {
                ui.list.innerHTML = '<div class="quick-rate-empty text-danger">Error cargando tasas.</div>';
                notify('error', error instanceof Error ? error.message : 'No se pudieron cargar las tasas.');
            } finally {
                setLoading(false);
            }
        };

        const autoRefresh = async (pairKey = null, authorization = null) => {
            if (!canUseAutoActions()) {
                notify('warning', 'Esta sesion solo permite visualizar tasas.');
                return;
            }
            const normalizedAuthorization = normalizeAutoAuthorization(authorization);
            if (!normalizedAuthorization.allowed) {
                return;
            }
            const formData = new FormData();
            if (pairKey) {
                formData.append('pair_key', String(pairKey));
            }
            if (normalizedAuthorization.adminPassword !== '') {
                formData.append('admin_password', normalizedAuthorization.adminPassword);
            }
            if (normalizedAuthorization.approvalRequestId > 0) {
                formData.append('approval_request_id', String(normalizedAuthorization.approvalRequestId));
            }

            setLoading(true);
            setAutoProgress(true, pairKey ? 'Actualizando tasa seleccionada...' : 'Actualizando todas las tasas...');
            try {
                const response = await fetch(urls.auto, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: formData,
                });
                const payload = await response.json().catch(() => ({}));

                if (!response.ok || payload?.ok === false) {
                    throw new Error(payload?.message || 'No fue posible actualizar automaticamente.');
                }

                notify('success', payload?.message || 'Tasas actualizadas.');
                if (payload?.partial === true && Array.isArray(payload?.errors) && payload.errors.length) {
                    const failedPairs = payload.errors
                        .map((row) => String(row?.pair_key || '').replace('_', '/'))
                        .filter((value, index, list) => value && list.indexOf(value) === index);
                    if (failedPairs.length) {
                        notify('warning', `Sin respuesta: ${failedPairs.join(', ')}`);
                    }
                }
                await loadSummary();
            } catch (error) {
                notify('error', error instanceof Error ? error.message : 'Error actualizando tasas automaticamente.');
            } finally {
                setAutoProgress(false);
                setLoading(false);
            }
        };

        const saveManual = async (pairKey) => {
            if (readOnly) {
                notify('warning', 'Esta sesion solo permite visualizar tasas.');
                return;
            }
            if (!(ui.list instanceof HTMLElement)) return;
            const input = ui.list.querySelector(`.js-quick-rate-input[data-pair-key="${String(pairKey)}"]`);
            if (!(input instanceof HTMLInputElement)) return;

            const value = parseRate(input.value);
            if (value === null) {
                notify('warning', 'Indica un valor valido mayor a cero.');
                input.focus();
                return;
            }

            const formData = new FormData();
            formData.append('pair_key', String(pairKey));
            formData.append('valor', value.toFixed(2));
            if (state.today) {
                formData.append('fecha', state.today);
            }
            formData.append('fuente', 'Manual rapido');
            formData.append('aprobado', '1');

            setLoading(true);
            setAutoProgress(true, 'Guardando tasa manual...');
            try {
                const response = await fetch(urls.manual, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: formData,
                });
                const payload = await response.json().catch(() => ({}));

                if (!response.ok || payload?.ok === false) {
                    throw new Error(payload?.message || 'No se pudo guardar la tasa manual.');
                }

                notify('success', payload?.message || 'Tasa manual guardada.');
                await loadSummary();
            } catch (error) {
                notify('error', error instanceof Error ? error.message : 'No se pudo guardar la tasa manual.');
            } finally {
                setAutoProgress(false);
                setLoading(false);
            }
        };

        modalEl.addEventListener('shown.bs.modal', () => {
            loadSummary();
        });

        modalEl.addEventListener('hidden.bs.modal', () => {
            setAutoProgress(false);
        });

        if (ui.refresh instanceof HTMLButtonElement) {
            ui.refresh.addEventListener('click', () => {
                loadSummary();
            });
        }

        if (ui.autoAll instanceof HTMLButtonElement) {
            ui.autoAll.addEventListener('click', async () => {
                const authorization = await requestAutoAuthorization();
                if (!authorization.allowed) return;
                autoRefresh(null, authorization);
            });
        }

        if (ui.list instanceof HTMLElement) {
            ui.list.addEventListener('click', async (event) => {
                const target = event.target instanceof Element ? event.target : null;
                if (!target) return;

                const autoButton = target.closest('.js-quick-rate-auto');
                if (autoButton instanceof HTMLElement) {
                    const pairKey = String(autoButton.dataset.pairKey || '');
                    const authorization = await requestAutoAuthorization(pairKey);
                    if (!authorization.allowed) return;
                    autoRefresh(pairKey, authorization);
                    return;
                }

                const saveButton = target.closest('.js-quick-rate-save');
                if (saveButton instanceof HTMLElement) {
                    if (readOnly) return;
                    saveManual(String(saveButton.dataset.pairKey || ''));
                }
            });

            ui.list.addEventListener('input', (event) => {
                if (readOnly) return;
                const target = event.target instanceof Element ? event.target : null;
                if (!(target instanceof HTMLInputElement)) return;
                if (!target.classList.contains('js-quick-rate-input')) return;

                const previous = String(target.value || '');
                const sanitized = sanitizeRateInputValue(previous);
                if (previous !== sanitized) {
                    target.value = sanitized;
                }
            });

            ui.list.addEventListener('blur', (event) => {
                if (readOnly) return;
                const target = event.target instanceof Element ? event.target : null;
                if (!(target instanceof HTMLInputElement)) return;
                if (!target.classList.contains('js-quick-rate-input')) return;

                target.value = formatRateInputValue(target.value);
            }, true);

            ui.list.addEventListener('keydown', (event) => {
                if (readOnly) return;
                const target = event.target instanceof Element ? event.target : null;
                if (!(target instanceof HTMLInputElement)) return;
                if (!target.classList.contains('js-quick-rate-input')) return;
                if (event.key !== 'Enter') return;

                event.preventDefault();
                saveManual(String(target.dataset.pairKey || ''));
            });
        }

        window.addEventListener('bis:quick-rates-auto-guard-ready', () => {
            syncToolbarState();
            if (state.rows.size > 0) {
                renderRows();
            }
        });
    }
}
