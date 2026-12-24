/**
 * Client-side idle warning for the configured session timeout.
 * Shows a modal with a countdown and "Stay signed in" action; activity
 * heartbeats keep the server-side idle timer in sync while the user is active.
 */
(function () {
    var modal = document.querySelector('[data-idle-warning]');

    if (!modal) {
        return;
    }

    var timeoutMinutes = Number(modal.dataset.timeoutMinutes) || 120;
    var warningSeconds = Number(modal.dataset.warningSeconds) || 60;
    var heartbeatUrl = modal.dataset.heartbeatUrl || '';
    var countdownEl = modal.querySelector('[data-idle-countdown]');
    var stayButton = modal.querySelector('[data-idle-stay]');
    var csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    var timeoutMs = Math.max(1, timeoutMinutes) * 60 * 1000;
    var warningMs = Math.min(Math.max(1, warningSeconds), timeoutMinutes * 60) * 1000;
    var lastActivity = Date.now();
    var lastHeartbeat = Date.now();
    var warningTimer = null;
    var countdownTimer = null;
    var heartbeatInterval = 5 * 60 * 1000;

    function sendHeartbeat() {
        lastHeartbeat = Date.now();

        if (!heartbeatUrl) {
            return Promise.resolve();
        }

        return fetch(heartbeatUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf
            }
        }).catch(function () {});
    }

    function hideWarning() {
        modal.classList.add('hidden');

        if (countdownTimer) {
            clearInterval(countdownTimer);
            countdownTimer = null;
        }
    }

    function showWarning() {
        if (!modal.classList.contains('hidden')) {
            return;
        }

        modal.classList.remove('hidden');
        updateCountdown();
        stayButton?.focus();
        countdownTimer = setInterval(updateCountdown, 1000);
    }

    function updateCountdown() {
        var remaining = timeoutMs - (Date.now() - lastActivity);
        var seconds = Math.max(0, Math.ceil(remaining / 1000));

        if (countdownEl) {
            countdownEl.textContent = String(seconds);
        }

        if (remaining <= 0) {
            hideWarning();
            sendHeartbeat().finally(function () {
                window.location.reload();
            });
        }
    }

    function resetTimer() {
        lastActivity = Date.now();
        hideWarning();

        if (warningTimer) {
            clearTimeout(warningTimer);
        }

        warningTimer = setTimeout(showWarning, Math.max(1000, timeoutMs - warningMs));

        if (Date.now() - lastHeartbeat >= heartbeatInterval) {
            sendHeartbeat();
        }
    }

    ['mousemove', 'keydown', 'click', 'scroll', 'touchstart'].forEach(function (eventName) {
        window.addEventListener(eventName, resetTimer, { passive: true });
    });

    stayButton?.addEventListener('click', function () {
        sendHeartbeat().finally(resetTimer);
    });

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            resetTimer();
        }
    });

    resetTimer();
})();
