const SCANNER_SOUND_RELATIVE_PATH = 'assets/sounds/sound.mp3';
let sharedScannerAudio = null;
let sharedScannerAudioUrl = '';
let lastScannerPlayAt = 0;
const MIN_SCANNER_PLAY_GAP_MS = 45;
let unlockListenersBound = false;
let playbackUnlocked = false;

const normalizeBaseUrl = (raw) => String(raw || '').trim().replace(/\/+$/, '');

const resolvePublicBaseUrl = () => {
    const bodyBase = normalizeBaseUrl(document.body?.dataset?.appBaseUrl || '');
    if (bodyBase !== '') {
        return bodyBase;
    }

    const metaBase = normalizeBaseUrl(document.querySelector('meta[name="app-base-url"]')?.getAttribute('content') || '');
    if (metaBase !== '') {
        return metaBase;
    }

    const origin = normalizeBaseUrl(window.location.origin || '');
    const pathname = String(window.location.pathname || '');
    const publicMatch = pathname.match(/^(.*\/public)(?:\/.*)?$/i);
    if (publicMatch && String(publicMatch[1] || '').trim() !== '') {
        return `${origin}${publicMatch[1]}`;
    }

    return origin;
};

const resolveScannerSoundUrl = () => {
    const baseUrl = resolvePublicBaseUrl();
    return `${baseUrl}/${SCANNER_SOUND_RELATIVE_PATH}`;
};

const ensureScannerAudio = () => {
    const url = resolveScannerSoundUrl();
    if (!sharedScannerAudio || sharedScannerAudioUrl !== url) {
        sharedScannerAudioUrl = url;
        sharedScannerAudio = new Audio(url);
        sharedScannerAudio.preload = 'auto';
    }

    return sharedScannerAudio;
};

const removeUnlockListeners = () => {
    if (!unlockListenersBound) return;
    unlockListenersBound = false;
    document.removeEventListener('pointerdown', unlockPlaybackFromGesture, true);
    document.removeEventListener('touchstart', unlockPlaybackFromGesture, true);
    document.removeEventListener('keydown', unlockPlaybackFromGesture, true);
};

function unlockPlaybackFromGesture() {
    if (playbackUnlocked) {
        removeUnlockListeners();
        return;
    }

    const audio = ensureScannerAudio();
    if (!(audio instanceof HTMLAudioElement)) {
        return;
    }

    const previousMuted = audio.muted;
    const previousVolume = audio.volume;
    audio.muted = true;
    audio.volume = 0;
    audio.currentTime = 0;

    let settled = false;
    const finalize = (ok) => {
        if (settled) return;
        settled = true;
        audio.pause();
        audio.currentTime = 0;
        audio.muted = previousMuted;
        audio.volume = previousVolume;
        if (ok) {
            playbackUnlocked = true;
            removeUnlockListeners();
        }
    };

    try {
        const playAttempt = audio.play();
        if (playAttempt && typeof playAttempt.then === 'function') {
            playAttempt.then(() => finalize(true)).catch(() => {
                finalize(false);
            });
            return;
        }
        finalize(true);
    } catch {
        finalize(false);
    }
}

const bindUnlockListeners = () => {
    if (unlockListenersBound || typeof document === 'undefined') return;
    unlockListenersBound = true;
    document.addEventListener('pointerdown', unlockPlaybackFromGesture, true);
    document.addEventListener('touchstart', unlockPlaybackFromGesture, true);
    document.addEventListener('keydown', unlockPlaybackFromGesture, true);
};

export const playScannerSound = () => {
    try {
        bindUnlockListeners();
        const now = Date.now();
        if (now - lastScannerPlayAt < MIN_SCANNER_PLAY_GAP_MS) {
            return;
        }
        lastScannerPlayAt = now;

        const audio = ensureScannerAudio();
        if (!(audio instanceof HTMLAudioElement)) {
            return;
        }

        audio.currentTime = 0;
        const playAttempt = audio.play();
        if (playAttempt && typeof playAttempt.then === 'function') {
            playAttempt
                .then(() => {
                    playbackUnlocked = true;
                })
                .catch(() => {
                    // Ignore playback rejection (autoplay/user gesture constraints).
                });
            return;
        }
        playbackUnlocked = true;
    } catch {
        // Ignore scanner sound failures.
    }
};
