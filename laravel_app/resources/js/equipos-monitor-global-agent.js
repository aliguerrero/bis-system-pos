const initEquiposMonitorGlobalAgent = () => {
    const body = document.body;
    if (!(body instanceof HTMLBodyElement)) return;
    if (String(body.dataset.equipoMonitorGlobalEnabled || '0') !== '1') return;
    if (document.querySelector('#equipos-monitor-agent-app')) return;
    if (body.dataset.equiposMonitorGlobalReady === '1') return;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const urls = {
        sessions: String(body.dataset.equipoMonitorAgentSessionsUrl || ''),
        offer: String(body.dataset.equipoMonitorAgentOfferTemplate || ''),
        hostCandidate: String(body.dataset.equipoMonitorAgentHostCandidateTemplate || ''),
        close: String(body.dataset.equipoMonitorAgentCloseTemplate || ''),
    };
    if (urls.sessions === '' || urls.offer === '' || urls.hostCandidate === '' || urls.close === '') {
        return;
    }

    body.dataset.equiposMonitorGlobalReady = '1';

    const routeWithId = (template, id) => String(template || '').replace(/__ID__|__id__/g, encodeURIComponent(String(id)));
    const jsonHeaders = {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': csrfToken,
    };

    const alerts = () => window.BISAlerts || null;
    const notify = (type, message) => {
        const text = String(message || '').trim();
        if (text === '') return;
        const api = alerts();
        if (api?.toast) {
            api.toast(type, text);
            return;
        }
        window.alert(text);
    };

    const modalMarkup = document.createElement('div');
    modalMarkup.innerHTML = `
        <div class="modal fade" id="equiposMonitorGlobalRequestModal" tabindex="-1" aria-labelledby="equiposMonitorGlobalRequestModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <div>
                            <h2 class="modal-title fs-5" id="equiposMonitorGlobalRequestModalLabel">Solicitud de monitoreo</h2>
                            <p class="mb-0 small text-muted js-global-equipo-request-subtitle">El monitor central solicita ver el escritorio de este equipo.</p>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <div class="equipos-monitor-agent-request-card">
                            <strong class="js-global-equipo-request-title">Hay una solicitud pendiente.</strong>
                            <p class="mb-0 js-global-equipo-request-copy">Acepta para compartir el escritorio completo desde esta pantalla o rechaza la solicitud.</p>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn page-btn-danger btn-icon-only js-global-equipo-request-reject" title="Rechazar solicitud" aria-label="Rechazar solicitud">
                            <i class="bi bi-x-lg" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="btn page-btn-primary btn-icon-only js-global-equipo-request-accept" title="Aceptar solicitud" aria-label="Aceptar solicitud">
                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `.trim();
    const modalEl = modalMarkup.firstElementChild;
    if (!(modalEl instanceof HTMLElement)) return;
    document.body.appendChild(modalEl);

    const modal = window.bootstrap?.Modal
        ? window.bootstrap.Modal.getOrCreateInstance(modalEl)
        : null;

    const ui = {
        title: modalEl.querySelector('.js-global-equipo-request-title'),
        subtitle: modalEl.querySelector('.js-global-equipo-request-subtitle'),
        copy: modalEl.querySelector('.js-global-equipo-request-copy'),
        accept: modalEl.querySelector('.js-global-equipo-request-accept'),
        reject: modalEl.querySelector('.js-global-equipo-request-reject'),
    };

    const rtcConfig = {
        iceServers: [
            { urls: ['stun:stun.l.google.com:19302'] },
        ],
    };

    const state = {
        stream: null,
        pollTimer: 0,
        sessions: new Map(),
        connections: new Map(),
        promptSessionId: '',
        promptShownAt: '',
    };

    const currentPromptSession = () => {
        const sessionId = String(state.promptSessionId || '').trim();
        if (sessionId === '') return null;
        return state.sessions.get(sessionId) || null;
    };

    const hidePrompt = () => {
        state.promptSessionId = '';
        state.promptShownAt = '';
        modal?.hide();
    };

    const showPrompt = (session) => {
        const sessionId = String(session?.id || '').trim();
        if (sessionId === '') return;

        state.promptSessionId = sessionId;
        state.promptShownAt = String(session?.updated_at || session?.created_at || '');

        const viewerName = String(session?.meta?.viewer_name || 'Monitor central').trim() || 'Monitor central';
        if (ui.title instanceof HTMLElement) {
            ui.title.textContent = 'Hay una solicitud pendiente.';
        }
        if (ui.subtitle instanceof HTMLElement) {
            ui.subtitle.textContent = `Solicitud ${sessionId.slice(0, 8)} enviada por ${viewerName}.`;
        }
        if (ui.copy instanceof HTMLElement) {
            ui.copy.textContent = state.stream instanceof MediaStream
                ? 'El escritorio ya esta compartido. Acepta para enlazar esta solicitud con el monitor.'
                : 'Acepta para compartir el escritorio completo del equipo desde esta vista del sistema.';
        }
        modal?.show();
    };

    const closeRemoteSession = async (sessionId, reason = 'host_closed') => {
        if (String(sessionId || '').trim() === '') return;
        try {
            await fetch(routeWithId(urls.close, sessionId), {
                method: 'POST',
                headers: jsonHeaders,
                credentials: 'same-origin',
                body: JSON.stringify({ reason }),
            });
        } catch {
            // Ignore close errors during teardown.
        }
    };

    const removeConnection = async (sessionId, { closeRemote = false, reason = 'host_closed' } = {}) => {
        const entry = state.connections.get(sessionId);
        if (entry?.pc instanceof RTCPeerConnection) {
            try {
                entry.pc.onicecandidate = null;
                entry.pc.ontrack = null;
                entry.pc.close();
            } catch {
                // Ignore close failures.
            }
        }
        state.connections.delete(sessionId);
        if (closeRemote) {
            await closeRemoteSession(sessionId, reason);
        }
    };

    const stopPolling = () => {
        window.clearInterval(state.pollTimer);
        state.pollTimer = 0;
    };

    const stopShare = async ({ closeRemote = true, reason = 'host_stopped' } = {}) => {
        stopPolling();
        const sessionIds = Array.from(state.connections.keys());
        for (const sessionId of sessionIds) {
            // eslint-disable-next-line no-await-in-loop
            await removeConnection(sessionId, { closeRemote, reason });
        }
        if (state.stream instanceof MediaStream) {
            state.stream.getTracks().forEach((track) => track.stop());
        }
        state.stream = null;
        hidePrompt();
    };

    const postOffer = async (sessionId, offer) => {
        const response = await fetch(routeWithId(urls.offer, sessionId), {
            method: 'POST',
            headers: jsonHeaders,
            credentials: 'same-origin',
            body: JSON.stringify({ offer }),
        });
        const payload = await response.json().catch(() => ({}));
        if (!response.ok || payload?.ok === false) {
            throw new Error(payload?.message || 'No se pudo publicar la oferta del equipo.');
        }
    };

    const postHostCandidate = async (sessionId, candidate) => {
        if (!candidate) return;
        await fetch(routeWithId(urls.hostCandidate, sessionId), {
            method: 'POST',
            headers: jsonHeaders,
            credentials: 'same-origin',
            body: JSON.stringify({ candidate }),
        }).catch(() => {});
    };

    const ensureConnectionForSession = async (session) => {
        const sessionId = String(session?.id || '').trim();
        if (sessionId === '' || !(state.stream instanceof MediaStream)) {
            return null;
        }

        let entry = state.connections.get(sessionId);
        if (entry) return entry;

        const pc = new RTCPeerConnection(rtcConfig);
        state.stream.getTracks().forEach((track) => pc.addTrack(track, state.stream));
        entry = {
            pc,
            remoteDescriptionSet: false,
            viewerCandidatesSeen: 0,
        };
        state.connections.set(sessionId, entry);

        pc.onicecandidate = (event) => {
            if (event.candidate) {
                void postHostCandidate(sessionId, event.candidate.toJSON());
            }
        };
        pc.onconnectionstatechange = () => {
            const connectionState = String(pc.connectionState || '').trim();
            if (connectionState === 'connected') {
                notify('success', 'Monitoreo del escritorio conectado.');
            } else if (['failed', 'disconnected', 'closed'].includes(connectionState)) {
                void removeConnection(sessionId, { closeRemote: false });
            }
        };

        const offer = await pc.createOffer();
        await pc.setLocalDescription(offer);
        await postOffer(sessionId, pc.localDescription?.toJSON?.() || offer);

        return entry;
    };

    const syncConnectionFromSession = async (session) => {
        const sessionId = String(session?.id || '').trim();
        if (sessionId === '') return;
        if (String(session?.status || '') === 'closed') {
            await removeConnection(sessionId, { closeRemote: false });
            return;
        }

        const entry = await ensureConnectionForSession(session);
        if (!entry) return;

        if (session?.answer && !entry.remoteDescriptionSet) {
            await entry.pc.setRemoteDescription(session.answer);
            entry.remoteDescriptionSet = true;
        }

        const viewerCandidates = Array.isArray(session?.viewer_candidates) ? session.viewer_candidates : [];
        for (let index = entry.viewerCandidatesSeen; index < viewerCandidates.length; index += 1) {
            const candidate = viewerCandidates[index];
            if (!candidate) continue;
            try {
                await entry.pc.addIceCandidate(candidate);
            } catch {
                // Ignore malformed candidates.
            }
        }
        entry.viewerCandidatesSeen = viewerCandidates.length;
    };

    const pollSessions = async () => {
        try {
            const response = await fetch(urls.sessions, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok || payload?.ok === false) {
                if (response.status === 428) {
                    hidePrompt();
                    return;
                }
                return;
            }

            const sessions = Array.isArray(payload?.sessions) ? payload.sessions : [];
            state.sessions = new Map(sessions
                .map((session) => [String(session?.id || '').trim(), session])
                .filter(([id]) => id !== ''));

            const promptSession = sessions.find((session) => {
                const status = String(session?.status || '').trim();
                return ['pending', 'offer_posted'].includes(status);
            }) || null;

            if (!(state.stream instanceof MediaStream) && promptSession) {
                const promptSessionId = String(promptSession?.id || '').trim();
                const promptUpdatedAt = String(promptSession?.updated_at || promptSession?.created_at || '');
                if (
                    promptSessionId !== ''
                    && (state.promptSessionId !== promptSessionId || state.promptShownAt !== promptUpdatedAt)
                ) {
                    showPrompt(promptSession);
                }
            } else if (!promptSession || !state.sessions.has(String(state.promptSessionId || ''))) {
                hidePrompt();
            }

            const currentIds = new Set(sessions.map((session) => String(session?.id || '').trim()).filter(Boolean));
            for (const session of sessions) {
                // eslint-disable-next-line no-await-in-loop
                await syncConnectionFromSession(session);
            }
            for (const sessionId of Array.from(state.connections.keys())) {
                if (!currentIds.has(sessionId)) {
                    // eslint-disable-next-line no-await-in-loop
                    await removeConnection(sessionId, { closeRemote: false });
                }
            }
        } catch {
            // Keep silent globally to avoid noisy interruptions.
        }
    };

    const startPolling = () => {
        stopPolling();
        void pollSessions();
        state.pollTimer = window.setInterval(() => {
            void pollSessions();
        }, 1500);
    };

    const startShare = async () => {
        if (!navigator.mediaDevices?.getDisplayMedia) {
            notify('warning', 'Este navegador no soporta compartir pantalla completa.');
            return;
        }

        if (state.stream instanceof MediaStream) {
            startPolling();
            hidePrompt();
            return;
        }

        try {
            const stream = await navigator.mediaDevices.getDisplayMedia({
                video: {
                    frameRate: { ideal: 12, max: 15 },
                },
                audio: false,
            });
            state.stream = stream;
            stream.getVideoTracks().forEach((track) => {
                track.addEventListener('ended', () => {
                    void stopShare({ closeRemote: true, reason: 'display_ended' });
                });
            });
            hidePrompt();
            notify('success', 'Escritorio compartido. El monitor podra conectarse ahora.');
            startPolling();
        } catch (error) {
            notify('warning', error instanceof Error ? error.message : 'No se pudo iniciar el monitoreo del escritorio.');
        }
    };

    if (ui.accept instanceof HTMLButtonElement) {
        ui.accept.addEventListener('click', () => {
            void startShare();
        });
    }
    if (ui.reject instanceof HTMLButtonElement) {
        ui.reject.addEventListener('click', () => {
            const session = currentPromptSession();
            const sessionId = String(session?.id || '').trim();
            hidePrompt();
            if (sessionId === '') return;
            void (async () => {
                await removeConnection(sessionId, { closeRemote: true, reason: 'host_rejected' });
                await pollSessions();
                notify('info', 'Solicitud rechazada.');
            })();
        });
    }

    modalEl.addEventListener('hidden.bs.modal', () => {
        state.promptSessionId = '';
        state.promptShownAt = '';
    });
    window.addEventListener('beforeunload', () => {
        void stopShare({ closeRemote: true, reason: 'window_unload' });
    });

    startPolling();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initEquiposMonitorGlobalAgent, { once: true });
} else {
    initEquiposMonitorGlobalAgent();
}
