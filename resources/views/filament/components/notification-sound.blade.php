<script>
(() => {
    if (window.__comlinkNotifSoundInit) return;
    window.__comlinkNotifSoundInit = true;

    const STORAGE_KEY = 'comlink_admin_unread_notif_count';
    let audioCtx = null;

    const unlockAudio = () => {
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            if (!audioCtx) audioCtx = new Ctx();
            if (audioCtx.state === 'suspended') {
                audioCtx.resume().catch(() => {});
            }
        } catch (_) {}
    };

    ['click', 'keydown', 'touchstart'].forEach((evt) => {
        window.addEventListener(evt, unlockAudio, { passive: true });
    });

    const playChime = () => {
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            if (!audioCtx) audioCtx = new Ctx();
            if (audioCtx.state === 'suspended') {
                audioCtx.resume().catch(() => {});
            }

            const now = audioCtx.currentTime;
            const notes = [880, 1174.66]; // A5 -> D6 crisp notification chime

            notes.forEach((freq, idx) => {
                const osc = audioCtx.createOscillator();
                const gain = audioCtx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(freq, now + idx * 0.11);

                gain.gain.setValueAtTime(0.0001, now + idx * 0.11);
                gain.gain.exponentialRampToValueAtTime(0.16, now + idx * 0.11 + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.0001, now + idx * 0.11 + 0.32);

                osc.connect(gain);
                gain.connect(audioCtx.destination);
                osc.start(now + idx * 0.11);
                osc.stop(now + idx * 0.11 + 0.34);
            });
        } catch (_) {}
    };

    const getUnreadCount = () => {
        const badge =
            document.querySelector('.fi-topbar-database-notifications-btn .fi-icon-btn-badge-ctn') ||
            document.querySelector('[x-on\\:click*="database-notifications"] .fi-icon-btn-badge-ctn');
        if (!badge) return 0;
        const n = parseInt((badge.textContent || '').replace(/\D+/g, ''), 10);
        return Number.isFinite(n) ? n : 0;
    };

    let lastCount = (() => {
        const saved = sessionStorage.getItem(STORAGE_KEY);
        if (saved !== null) {
            const parsed = parseInt(saved, 10);
            if (Number.isFinite(parsed)) return parsed;
        }
        const initial = getUnreadCount();
        sessionStorage.setItem(STORAGE_KEY, String(initial));
        return initial;
    })();

    const checkUnread = () => {
        const current = getUnreadCount();
        if (current > lastCount) {
            playChime();
        }
        if (current !== lastCount) {
            lastCount = current;
            sessionStorage.setItem(STORAGE_KEY, String(current));
        }
    };

    const observeTopbar = () => {
        const topbar = document.querySelector('.fi-topbar') || document.body;
        if (!topbar || topbar.__comlinkObserved) return;
        topbar.__comlinkObserved = true;
        new MutationObserver(() => checkUnread()).observe(topbar, {
            childList: true,
            subtree: true,
            characterData: true,
        });
    };

    document.addEventListener('DOMContentLoaded', () => {
        observeTopbar();
        checkUnread();
    });
    document.addEventListener('livewire:navigated', () => {
        observeTopbar();
        checkUnread();
    });

    observeTopbar();
})();
</script>
