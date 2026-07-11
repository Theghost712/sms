/**
 * Session Timeout Handler
 * Shows warning modal before idle timeout and sends heartbeats
 */
(function() {
    const IDLE_TIMEOUT = 1800; // 30 minutes in seconds
    const WARNING_BEFORE = 120; // Show warning 2 minutes before timeout
    const HEARTBEAT_INTERVAL = 60; // Send heartbeat every 60 seconds

    let timeRemaining = IDLE_TIMEOUT;
    let warningShown = false;
    let countdownInterval = null;

    function createModal() {
        if (document.getElementById('timeoutModal')) return;

        const overlay = document.createElement('div');
        overlay.className = 'timeout-modal-overlay';
        overlay.id = 'timeoutModal';
        overlay.innerHTML = `
            <div class="timeout-modal">
                <h3>Session Expiring</h3>
                <p>Your session will expire due to inactivity in:</p>
                <div class="timeout-countdown" id="timeoutCountdown">2:00</div>
                <p>Click "Stay Logged In" to continue your session.</p>
                <div class="timeout-actions">
                    <button class="btn btn-secondary" onclick="sessionTimeout.logout()">Log Out</button>
                    <button class="btn btn-primary" onclick="sessionTimeout.extend()">Stay Logged In</button>
                </div>
            </div>
        `;
        document.body.appendChild(overlay);
    }

    function showWarning(secondsRemaining) {
        if (warningShown) return;
        warningShown = true;
        createModal();
        document.getElementById('timeoutModal').classList.add('active');
        updateCountdown(secondsRemaining);
    }

    function hideWarning() {
        warningShown = false;
        const modal = document.getElementById('timeoutModal');
        if (modal) modal.classList.remove('active');
        if (countdownInterval) clearInterval(countdownInterval);
    }

    function updateCountdown(seconds) {
        const mins = Math.floor(seconds / 60);
        const secs = seconds % 60;
        const el = document.getElementById('timeoutCountdown');
        if (el) el.textContent = mins + ':' + String(secs).padStart(2, '0');
    }

    function heartbeat() {
        fetch('/?route=heartbeat', {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            if (data.status === 'ok') {
                timeRemaining = data.idle_remaining || IDLE_TIMEOUT;
                if (timeRemaining > WARNING_BEFORE) {
                    hideWarning();
                }
            } else {
                window.location.href = '/?route=login';
            }
        })
        .catch(() => {
            // Network error — don't logout, just retry
        });
    }

    function startCountdown() {
        countdownInterval = setInterval(() => {
            timeRemaining--;
            if (timeRemaining <= 0) {
                clearInterval(countdownInterval);
                window.location.href = '/?route=login';
                return;
            }
            if (timeRemaining <= WARNING_BEFORE) {
                showWarning(timeRemaining);
                updateCountdown(timeRemaining);
            }
        }, 1000);
    }

    // Reset timer on user activity
    function resetTimer() {
        timeRemaining = IDLE_TIMEOUT;
        if (warningShown) hideWarning();
    }

    ['click', 'keypress', 'scroll', 'touchstart'].forEach(evt => {
        document.addEventListener(evt, resetTimer, { passive: true });
    });

    // Init
    heartbeat();
    startCountdown();
    setInterval(heartbeat, HEARTBEAT_INTERVAL * 1000);

    window.sessionTimeout = {
        extend: function() {
            heartbeat();
            hideWarning();
        },
        logout: function() {
            window.location.href = '/?route=logout';
        }
    };
})();
