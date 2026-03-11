const SCANNER_SOUND_RELATIVE_PATH = 'assets/sounds/sound.mp3';
let sharedScannerAudio = null;
let sharedScannerAudioUrl = '';
let lastScannerPlayAt = 0;
const MIN_SCANNER_PLAY_GAP_MS = 45;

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

export const playScannerSound = () => {
    try {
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
        void audio.play().catch(() => {
            // Ignore playback rejection (autoplay/user gesture constraints).
        });
    } catch {
        // Ignore scanner sound failures.
    }
};
