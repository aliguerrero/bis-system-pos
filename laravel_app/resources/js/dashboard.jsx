import React, { useEffect, useMemo, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';

const buildTemplateUrl = (template, id) => String(template || '').replace('__id__', String(id || 0));

const trimText = (value) => String(value ?? '').trim();

const flattenPayloadSummary = (payload) => {
    if (!payload || typeof payload !== 'object' || Array.isArray(payload)) return [];

    return Object.entries(payload)
        .filter(([, value]) => value !== null && value !== '' && value !== false)
        .slice(0, 4)
        .map(([key, value]) => {
            if (Array.isArray(value)) {
                return `${key}: ${value.length} item(s)`;
            }
            if (typeof value === 'object') {
                return `${key}: configurado`;
            }
            return `${key}: ${String(value)}`;
        });
};

function DashboardApp({
    userName,
    requestsUrl,
    approveTemplate,
    rejectTemplate,
}) {
    const [requests, setRequests] = useState([]);
    const [meta, setMeta] = useState({ canApprove: false });
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [updatedAt, setUpdatedAt] = useState('');
    const [forms, setForms] = useState({});
    const pollRef = useRef(null);

    const setFormState = (id, patch) => {
        setForms((current) => ({
            ...current,
            [id]: {
                adminPassword: '',
                note: '',
                submitting: false,
                ...(current[id] || {}),
                ...patch,
            },
        }));
    };

    const fetchRequests = async (options = {}) => {
        const silent = Boolean(options.silent);
        if (!silent) {
            setLoading(true);
        }

        try {
            const response = await fetch(`${requestsUrl}?limit=40`, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });
            const body = await response.json().catch(() => ({}));
            if (!response.ok || body?.ok === false) {
                throw new Error(body?.message || 'No se pudieron cargar las solicitudes POS.');
            }

            setRequests(Array.isArray(body?.requests) ? body.requests : []);
            setMeta({
                canApprove: Boolean(body?.meta?.can_approve),
            });
            setUpdatedAt(String(body?.meta?.generated_at || ''));
            setError('');
        } catch (requestError) {
            setError(requestError instanceof Error ? requestError.message : 'No se pudieron cargar las solicitudes POS.');
        } finally {
            if (!silent) {
                setLoading(false);
            }
        }
    };

    useEffect(() => {
        void fetchRequests();

        pollRef.current = window.setInterval(() => {
            void fetchRequests({ silent: true });
        }, 5000);

        return () => {
            if (pollRef.current) {
                window.clearInterval(pollRef.current);
            }
        };
    }, []);

    const summary = useMemo(() => {
        return requests.reduce((accumulator, item) => {
            const status = trimText(item?.status).toLowerCase();
            if (!accumulator[status]) {
                accumulator[status] = 0;
            }
            accumulator[status] += 1;
            return accumulator;
        }, {
            pending: 0,
            approved: 0,
            rejected: 0,
            expired: 0,
            consumed: 0,
            cancelled: 0,
        });
    }, [requests]);

    const pendingRequests = useMemo(
        () => requests.filter((item) => trimText(item?.status).toLowerCase() === 'pending'),
        [requests]
    );

    const recentRequests = useMemo(
        () => requests.filter((item) => trimText(item?.status).toLowerCase() !== 'pending'),
        [requests]
    );

    const submitDecision = async (requestRow, decision) => {
        const requestId = Number(requestRow?.id || 0);
        if (requestId <= 0) return;

        const currentForm = forms[requestId] || {};
        const approve = decision === 'approve';
        const url = buildTemplateUrl(approve ? approveTemplate : rejectTemplate, requestId);
        if (url === '') return;

        const adminPassword = trimText(currentForm.adminPassword || '');
        const note = trimText(currentForm.note || '');

        if (approve && adminPassword === '') {
            setFormState(requestId, { error: 'Debes ingresar tu clave admin para aprobar.' });
            return;
        }

        setFormState(requestId, { submitting: true, error: '' });

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    admin_password: approve ? adminPassword : undefined,
                    decision_note: note !== '' ? note : null,
                }),
            });
            const body = await response.json().catch(() => ({}));
            if (!response.ok || body?.ok === false) {
                throw new Error(body?.message || 'No se pudo procesar la solicitud.');
            }

            setFormState(requestId, {
                adminPassword: '',
                note: '',
                submitting: false,
                error: '',
            });
            await fetchRequests({ silent: true });
        } catch (decisionError) {
            setFormState(requestId, {
                submitting: false,
                error: decisionError instanceof Error ? decisionError.message : 'No se pudo procesar la solicitud.',
            });
        }
    };

    const renderRequestCard = (requestRow, pending = false) => {
        const requestId = Number(requestRow?.id || 0);
        const formState = forms[requestId] || {};
        const status = trimText(requestRow?.status).toLowerCase();
        const payloadLines = flattenPayloadSummary(requestRow?.payload_json || {});

        return (
            <article className="dashboard-approval-card" key={requestId}>
                <div className="dashboard-approval-head">
                    <div>
                        <p className="dashboard-approval-kicker">{trimText(requestRow?.action_label || requestRow?.title || 'Solicitud POS')}</p>
                        <h3 className="dashboard-approval-title">{trimText(requestRow?.title || requestRow?.action_label || 'Solicitud')}</h3>
                    </div>
                    <span className={`dashboard-approval-status is-${status || 'pending'}`}>
                        {trimText(requestRow?.status_label || status || 'Pendiente')}
                    </span>
                </div>

                <div className="dashboard-approval-meta">
                    <span><strong>Cajero:</strong> {trimText(requestRow?.requester_label || 'N/D')}</span>
                    <span><strong>Equipo:</strong> {trimText(requestRow?.equipo_label || 'N/D')}</span>
                    <span><strong>Sucursal:</strong> {trimText(requestRow?.sucursal_label || 'N/D')}</span>
                    <span><strong>Antiguedad:</strong> {trimText(requestRow?.created_ago || requestRow?.created_at_label || 'N/D')}</span>
                </div>

                {trimText(requestRow?.summary) !== '' ? (
                    <p className="dashboard-approval-summary">{trimText(requestRow.summary)}</p>
                ) : null}

                {payloadLines.length ? (
                    <div className="dashboard-approval-payload">
                        {payloadLines.map((line) => (
                            <span className="dashboard-approval-payload-chip" key={line}>{line}</span>
                        ))}
                    </div>
                ) : null}

                {trimText(requestRow?.decision_note) !== '' && !pending ? (
                    <p className="dashboard-approval-note">
                        <strong>Nota:</strong> {trimText(requestRow.decision_note)}
                    </p>
                ) : null}

                {pending && meta.canApprove ? (
                    <div className="dashboard-approval-actions">
                        <div className="dashboard-approval-input-group">
                            <input
                                type="password"
                                className="form-control"
                                placeholder="Clave admin"
                                value={formState.adminPassword || ''}
                                onChange={(event) => setFormState(requestId, { adminPassword: event.target.value })}
                                autoComplete="off"
                                maxLength={120}
                            />
                            <button
                                type="button"
                                className="btn page-btn-primary"
                                disabled={Boolean(formState.submitting)}
                                onClick={() => void submitDecision(requestRow, 'approve')}
                            >
                                Aprobar
                            </button>
                        </div>
                        <textarea
                            className="form-control dashboard-approval-note-input"
                            rows="2"
                            placeholder="Nota opcional para aprobar o rechazar"
                            value={formState.note || ''}
                            onChange={(event) => setFormState(requestId, { note: event.target.value })}
                        />
                        <div className="dashboard-approval-action-row">
                            <button
                                type="button"
                                className="btn page-btn-soft"
                                disabled={Boolean(formState.submitting)}
                                onClick={() => void submitDecision(requestRow, 'reject')}
                            >
                                Rechazar
                            </button>
                            {trimText(formState.error) !== '' ? (
                                <span className="dashboard-approval-error">{trimText(formState.error)}</span>
                            ) : null}
                        </div>
                    </div>
                ) : null}
            </article>
        );
    };

    return (
        <section className="dashboard-approvals-layout">
            <header className="dashboard-approvals-banner">
                <div>
                    <p className="dashboard-approvals-kicker">Panel administrativo</p>
                    <h2 className="dashboard-approvals-heading">Solicitudes POS</h2>
                    <p className="dashboard-approvals-description">
                        {meta.canApprove
                            ? `Hola ${userName}, aqui puedes aprobar o rechazar acciones sensibles del POS sin acercarte a caja.`
                            : `Hola ${userName}, aqui ves el estado de las solicitudes POS. Solo un admin puede aprobarlas.`}
                    </p>
                </div>
                <div className="dashboard-approvals-banner-side">
                    <button type="button" className="btn page-btn-soft" onClick={() => void fetchRequests()}>
                        Actualizar ahora
                    </button>
                    <small className="text-muted">
                        {updatedAt !== '' ? `Actualizado: ${updatedAt}` : 'Sin sincronizar'}
                    </small>
                </div>
            </header>

            <section className="dashboard-approvals-summary">
                <article className="dashboard-approval-stat">
                    <span className="dashboard-approval-stat-label">Pendientes</span>
                    <strong className="dashboard-approval-stat-value">{summary.pending}</strong>
                </article>
                <article className="dashboard-approval-stat">
                    <span className="dashboard-approval-stat-label">Aprobadas</span>
                    <strong className="dashboard-approval-stat-value">{summary.approved}</strong>
                </article>
                <article className="dashboard-approval-stat">
                    <span className="dashboard-approval-stat-label">Rechazadas</span>
                    <strong className="dashboard-approval-stat-value">{summary.rejected}</strong>
                </article>
                <article className="dashboard-approval-stat">
                    <span className="dashboard-approval-stat-label">Expiradas</span>
                    <strong className="dashboard-approval-stat-value">{summary.expired}</strong>
                </article>
            </section>

            {error !== '' ? (
                <div className="dashboard-approval-alert is-error">{error}</div>
            ) : null}

            <section className="dashboard-approval-section">
                <div className="dashboard-approval-section-head">
                    <h3>Solicitudes pendientes</h3>
                    <span>{pendingRequests.length}</span>
                </div>
                {loading ? (
                    <div className="dashboard-approval-empty">Cargando solicitudes POS...</div>
                ) : pendingRequests.length ? (
                    <div className="dashboard-approval-grid">
                        {pendingRequests.map((requestRow) => renderRequestCard(requestRow, true))}
                    </div>
                ) : (
                    <div className="dashboard-approval-empty">No hay solicitudes pendientes en este momento.</div>
                )}
            </section>

            <section className="dashboard-approval-section">
                <div className="dashboard-approval-section-head">
                    <h3>Historial reciente</h3>
                    <span>{recentRequests.length}</span>
                </div>
                {recentRequests.length ? (
                    <div className="dashboard-approval-grid">
                        {recentRequests.map((requestRow) => renderRequestCard(requestRow, false))}
                    </div>
                ) : (
                    <div className="dashboard-approval-empty">Todavia no hay historial de solicitudes POS.</div>
                )}
            </section>
        </section>
    );
}


const initDashboardModule = (scope = document) => {
    const rootNode = scope.querySelector('#dashboard-root');


if (rootNode) {
    createRoot(rootNode).render(
        <DashboardApp
            userName={rootNode.dataset.userName || 'Operador'}
            requestsUrl={rootNode.dataset.posAdminRequestsUrl || ''}
            approveTemplate={rootNode.dataset.posAdminRequestApproveTemplate || ''}
            rejectTemplate={rootNode.dataset.posAdminRequestRejectTemplate || ''}
        />
    );
}
};

initDashboardModule(document);
window.addEventListener('bis:app-content-mounted', (event) => {
    const scope = event?.detail?.root instanceof HTMLElement ? event.detail.root : document;
    initDashboardModule(scope);
});
