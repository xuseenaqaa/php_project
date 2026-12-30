'use strict';

const seconds = Number(document.body.dataset.sessionSeconds);

async function checkSession() {
    try {
        const response = await fetch('session-status.php', { cache: 'no-store' });
        if (!response.ok) {
            throw new Error('Session status unavailable');
        }
        const session = await response.json();
        if (!session.active) {
            location.replace('login.php?expired=1');
            return;
        }
        window.setTimeout(checkSession, Math.max(1, session.seconds) * 1000);
    } catch {
        window.setTimeout(checkSession, 15000);
    }
}

if (Number.isFinite(seconds)) {
    window.setTimeout(checkSession, Math.max(1, seconds) * 1000);
}
