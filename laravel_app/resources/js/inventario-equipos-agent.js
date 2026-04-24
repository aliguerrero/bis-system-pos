const initInventarioEquiposAgentModule = (scope = document) => {
    const roots = Array.from(scope.querySelectorAll('#equipos-monitor-agent-app'));

    roots.forEach((root) => {
        if (!(root instanceof HTMLElement) || root.dataset.equiposAgentReady === '1') {
            return;
        }
        root.dataset.equiposAgentReady = '1';

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const isEmbedded = String(root.dataset.isEmbed || '0') === '1' || window.self !== window.top;
        const localFullscreenClass = 'equipos-monitor-local-fullscreen-open';
        const frameShellFullscreenMessageType = 'bis:frame-shell-fullscreen';
        const frameShellFullscreenStateType = 'bis:frame-shell-fullscreen-state';
        const routeWithId = (template, id) => String(template || '').replace(/__ID__|__id__/g, encodeURIComponent(String(id)));
        const e = (value) => {
            const div = document.createElement('div');
            div.textContent = value === null || value === undefined ? '' : String(value);
            return div.innerHTML;
        };

        const urls = {
            sessions: String(root.dataset.sessionsUrl || ''),
            offer: String(root.dataset.offerUrlTemplate || ''),
            hostCandidate: String(root.dataset.hostCandidateUrlTemplate || ''),
            close: String(root.dataset.closeUrlTemplate || ''),
        };

        const ui = {
            refresh: root.querySelector('.js-equipo-agent-refresh'),
            fullscreen: root.querySelector('.js-equipo-agent-fullscreen'),
            start: root.querySelector('.js-equipo-agent-start'),
            stop: root.querySelector('.js-equipo-agent-stop'),
            status: root.querySelector('.js-equipo-agent-status'),
            name: root.querySelector('.js-equipo-agent-name'),
            code: root.querySelector('.js-equipo-agent-code'),
            ip: root.querySelector('.js-equipo-agent-ip'),
            video: root.querySelector('.js-equipo-agent-video'),
            overlayTitle: root.querySelector('.js-equipo-agent-overlay-title'),
            overlayText: root.querySelector('.js-equipo-agent-overlay-text'),
            sessions: root.querySelector('.js-equipo-agent-sessions'),
        };

        const requestModalEl = document.getElementById('equipoAgentRequestModal');
        if (requestModalEl instanceof HTMLElement && requestModalEl.parentElement !== document.body) {
            document.body.appendChild(requestModalEl);
        }
        const requestModal = requestModalEl instanceof HTMLElement && window.bootstrap?.Modal
            ? window.bootstrap.Modal.getOrCreateInstance(requestModalEl)
            : null;
        const requestPrompt = {
            title: requestModalEl?.querySelector('.js-equipo-agent-request-title'),
            subtitle: requestModalEl?.querySelector('.js-equipo-agent-request-subtitle'),
            copy: requestModalEl?.querySelector('.js-equipo-agent-request-copy'),
            accept: requestModalEl?.querySelector('.js-equipo-agent-request-accept'),
            reject: requestModalEl?.querySelector('.js-equipo-agent-request-reject'),
        };

        const state = {
            stream: null,
            pollTimer: 0,
            sessions: new Map(),
            connections: new Map(),
            fullscreen: false,
            promptSessionId: '',
            promptShownAt: '',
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

        const jsonHeaders = {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken,
        };

        const rtcConfig = {
            iceServers: [
                { urls: ['stun:stun.l.google.com:19302'] },
            ],
        };

        const setStatus = (text) => {
            if (ui.status instanceof HTMLElement) {
                ui.status.textContent = String(text || '');
            }
        };

        const setOverlay = (title, text) => {
            if (ui.overlayTitle instanceof HTMLElement) ui.overlayTitle.textContent = String(title || '');
            if (ui.overlayText instanceof HTMLElement) ui.overlayText.textContent = String(text || '');
        };

        const currentPromptSession = () => {
            const sessionId = String(state.promptSessionId || '').trim();
            if (sessionId === '') return null;
            return state.sessions.get(sessionId) || null;
        };

        const hideRequestPrompt = () => {
            state.promptSessionId = '';
            state.promptShownAt = '';
            requestModal?.hide();
        };

        const showRequestPrompt = (session) => {
            const sessionId = String(session?.id || '').trim();
            if (sessionId === '') return;
            state.promptSessionId = sessionId;
            state.promptShownAt = String(session?.updated_at || session?.created_at || '');

            const viewerName = String(session?.meta?.viewer_name || 'Monitor central').trim() || 'Monitor central';
            if (requestPrompt.title instanceof HTMLElement) {
                requestPrompt.title.textContent = 'Hay una solicitud pendiente.';
            }
            if (requestPrompt.subtitle instanceof HTMLElement) {
                requestPrompt.subtitle.textContent = `Solicitud ${sessionId.slice(0, 8)} enviada por ${viewerName}.`;
            }
            if (requestPrompt.copy instanceof HTMLElement) {
                requestPrompt.copy.textContent = state.stream instanceof MediaStream
                    ? 'El escritorio ya esta compartido. Acepta para enlazar esta solicitud con el monitor.'
                    : 'Acepta para compartir el escritorio completo de este equipo o rechaza la solicitud.';
            }
            requestModal?.show();
        };

        const sessionStatusLabel = (status) => {
            const value = String(status || '').trim().toLowerCase();
            if (value === 'offer_posted') return 'esperando aprobacion';
            if (value === 'active') return 'activo';
            if (value === 'closed') return 'cerrado';
            return value === '' ? 'pendiente' : value;
        };

        const renderSessions = (sessions) => {
            if (!(ui.sessions instanceof HTMLElement)) return;
            const list = Array.isArray(sessions) ? sessions : [];
            state.sessions = new Map(list
                .map((session) => [String(session?.id || '').trim(), session])
                .filter(([id]) => id !== ''));
            if (!list.length) {
                ui.sessions.innerHTML = '<div class="equipos-monitor-detail-empty">Sin solicitudes activas.</div>';
                return;
            }

            const shareReady = state.stream instanceof MediaStream;
            ui.sessions.innerHTML = list.map((session) => {
                const sessionId = String(session?.id || '').trim();
                const shortId = sessionId.slice(0, 8);
                const status = sessionStatusLabel(session?.status);
                const acceptTitle = shareReady ? 'Aceptar solicitud de monitoreo' : 'Compartir y aceptar solicitud';

                return `
                    <div class="equipos-monitor-detail-item equipos-monitor-agent-session-item">
                        <div class="equipos-monitor-agent-session-copy">
                            <span>Sesion ${e(shortId)} | ${e(status)}</span>
                            <strong>${e(session?.meta?.viewer_name || 'Monitor')}</strong>
                            <small>${shareReady
                                ? 'El escritorio ya esta compartido. Pulsa aceptar para enlazar esta solicitud.'
                                : 'Pulsa aceptar y el navegador pedira permiso para compartir la pantalla de este equipo.'}</small>
                        </div>
                        <div class="equipos-monitor-agent-session-actions">
                            <button
                                type="button"
                                class="btn page-btn-primary btn-icon-only js-equipo-agent-accept"
                                data-session-id="${e(sessionId)}"
                                title="${e(acceptTitle)}"
                                aria-label="${e(acceptTitle)}"
                            >
                                <i class="bi bi-check2-circle" aria-hidden="true"></i>
                            </button>
                            <button
                                type="button"
                                class="btn page-btn-danger btn-icon-only js-equipo-agent-reject"
                                data-session-id="${e(sessionId)}"
                                title="Rechazar solicitud"
                                aria-label="Rechazar solicitud"
                            >
                                <i class="bi bi-x-lg" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                `;
            }).join('');
        };

        const syncFullscreenButton = () => {
            if (!(ui.fullscreen instanceof HTMLButtonElement)) return;
            const icon = ui.fullscreen.querySelector('i');
            ui.fullscreen.classList.toggle('is-active', state.fullscreen);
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

        const closeRemoteSession = async (sessionId, reason = 'host_closed') => {
            if (String(sessionId || '').trim() === '' || urls.close === '') return;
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
            if (ui.video instanceof HTMLVideoElement) {
                ui.video.srcObject = null;
            }
            setStatus('Inactivo');
            setOverlay(
                'Comparte la pantalla completa para habilitar monitoreo en vivo.',
                'El navegador pedira permiso para compartir el escritorio de este equipo.'
            );
            renderSessions([]);
            hideRequestPrompt();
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
            if (entry) {
                return entry;
            }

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
                    setStatus('Transmitiendo en vivo');
                    setOverlay('Pantalla compartida en vivo.', 'El monitor central esta recibiendo video remoto de este equipo.');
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
            if (urls.sessions === '') return;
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
                    const message = String(payload?.message || 'Sin equipo vinculado');
                    setStatus(message);
                    if (ui.sessions instanceof HTMLElement) {
                        ui.sessions.innerHTML = `<div class="equipos-monitor-detail-empty">${e(message)}</div>`;
                    }
                    setOverlay(
                        'No se pudo vincular este navegador a un equipo.',
                        'Registra el equipo o inicia sesion desde el mismo navegador donde quedo vinculado el dispositivo.'
                    );
                    hideRequestPrompt();
                    return;
                }

                const sessions = Array.isArray(payload?.sessions) ? payload.sessions : [];
                renderSessions(sessions);
                if (state.stream instanceof MediaStream) {
                    setStatus('Esperando visor remoto');
                } else if (sessions.length > 0) {
                    setStatus('Solicitud pendiente de aceptacion');
                    setOverlay(
                        'Hay solicitudes de monitoreo pendientes.',
                        'En la lista de solicitudes pulsa aceptar para compartir el escritorio completo de este equipo.'
                    );
                } else {
                    setStatus('Inactivo');
                }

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
                        showRequestPrompt(promptSession);
                    }
                } else if (!promptSession || !state.sessions.has(String(state.promptSessionId || ''))) {
                    hideRequestPrompt();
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
                setStatus('Error consultando solicitudes');
            }
        };

        const startPolling = () => {
            stopPolling();
            void pollSessions();
            state.pollTimer = window.setInterval(() => {
                void pollSessions();
            }, 1200);
        };

        const startShare = async () => {
            if (!navigator.mediaDevices?.getDisplayMedia) {
                notify('warning', 'Este navegador no soporta compartir pantalla completa.');
                return;
            }

            if (state.stream instanceof MediaStream) {
                startPolling();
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
                if (ui.video instanceof HTMLVideoElement) {
                    ui.video.srcObject = stream;
                }
                stream.getVideoTracks().forEach((track) => {
                    track.addEventListener('ended', () => {
                        void stopShare({ closeRemote: true, reason: 'display_ended' });
                    });
                });
                setStatus('Pantalla compartida');
                setOverlay('Pantalla compartida en vivo.', 'Quedara disponible para los visores del monitor central mientras esta ventana siga activa.');
                startPolling();
            } catch (error) {
                notify('warning', error instanceof Error ? error.message : 'No se pudo iniciar el video en vivo del equipo.');
            }
        };

        if (ui.refresh instanceof HTMLButtonElement) {
            ui.refresh.addEventListener('click', () => {
                void pollSessions();
            });
        }
        if (ui.sessions instanceof HTMLElement) {
            ui.sessions.addEventListener('click', (event) => {
                const target = event.target instanceof Element ? event.target : null;
                if (!target) return;

                const rejectButton = target.closest('.js-equipo-agent-reject');
                if (rejectButton instanceof HTMLButtonElement) {
                    event.preventDefault();
                    const sessionId = String(rejectButton.dataset.sessionId || '').trim();
                    if (sessionId === '') return;
                    void (async () => {
                        await removeConnection(sessionId, { closeRemote: true, reason: 'host_rejected' });
                        await pollSessions();
                        notify('info', 'Solicitud rechazada.');
                    })();
                    return;
                }

                const acceptButton = target.closest('.js-equipo-agent-accept');
                if (acceptButton instanceof HTMLButtonElement) {
                    event.preventDefault();
                    if (!(state.stream instanceof MediaStream)) {
                        setOverlay(
                            'Acepta el permiso del navegador.',
                            'Selecciona la pantalla o el escritorio completo para autorizar esta solicitud.'
                        );
                    }
                    void startShare();
                }
            });
        }
        if (ui.start instanceof HTMLButtonElement) {
            ui.start.addEventListener('click', () => {
                void startShare();
            });
        }
        if (ui.stop instanceof HTMLButtonElement) {
            ui.stop.addEventListener('click', () => {
                void stopShare({ closeRemote: true, reason: 'manual_stop' });
            });
        }
        if (ui.fullscreen instanceof HTMLButtonElement) {
            ui.fullscreen.addEventListener('click', () => {
                const next = !state.fullscreen;
                if (!requestParentFullscreenState(next)) {
                    setFullscreenState(next);
                }
            });
        }
        if (requestPrompt.accept instanceof HTMLButtonElement) {
            requestPrompt.accept.addEventListener('click', () => {
                requestModal?.hide();
                void startShare();
            });
        }
        if (requestPrompt.reject instanceof HTMLButtonElement) {
            requestPrompt.reject.addEventListener('click', () => {
                const session = currentPromptSession();
                const sessionId = String(session?.id || '').trim();
                requestModal?.hide();
                if (sessionId === '') return;
                void (async () => {
                    await removeConnection(sessionId, { closeRemote: true, reason: 'host_rejected' });
                    await pollSessions();
                    notify('info', 'Solicitud rechazada.');
                })();
            });
        }

        window.addEventListener('message', (event) => {
            if (event.origin !== window.location.origin) return;
            if (event.data?.type !== frameShellFullscreenStateType) return;
            setFullscreenState(Boolean(event.data.active), { applyLocal: false });
        });
        requestModalEl?.addEventListener('hidden.bs.modal', () => {
            state.promptSessionId = '';
            state.promptShownAt = '';
        });
        window.addEventListener('beforeunload', () => {
            void stopShare({ closeRemote: true, reason: 'window_unload' });
        });

        startPolling();
    });
};

initInventarioEquiposAgentModule(document);
window.addEventListener('bis:app-content-mounted', (event) => {
    const scope = event?.detail?.root instanceof HTMLElement ? event.detail.root : document;
    initInventarioEquiposAgentModule(scope);
});
