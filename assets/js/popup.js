document.addEventListener('DOMContentLoaded', function () {
    var overlay = document.querySelector('.rishii-popup-overlay');
    if (!overlay) {
        return;
    }
    var delay = parseInt(overlay.getAttribute('data-delay') || '3', 10) || 0;
    var frequency = overlay.getAttribute('data-frequency') || 'session';
    var today = new Date().toDateString();

    function alreadyClosed() {
        try {
            if (frequency === 'session') {
                return sessionStorage.getItem('rishii-popup-closed') === '1';
            }
            if (frequency === 'daily') {
                return localStorage.getItem('rishii-popup-closed-date') === today;
            }
            if (frequency === 'snooze10') {
                var until = parseInt(localStorage.getItem('rishii-popup-closed-until') || '0', 10);
                return until > Date.now();
            }
        } catch (e) {}
        return false;
    }
    function markClosed() {
        try {
            if (frequency === 'session') {
                sessionStorage.setItem('rishii-popup-closed', '1');
            } else if (frequency === 'daily') {
                localStorage.setItem('rishii-popup-closed-date', today);
            } else if (frequency === 'snooze10') {
                localStorage.setItem('rishii-popup-closed-until', String(Date.now() + 10 * 60 * 1000));
            }
        } catch (e) {}
    }
    function hide() {
        overlay.classList.remove('rishii-popup--show');
        overlay.style.display = 'none';
        markClosed();
    }
    if (alreadyClosed()) {
        return;
    }
    // Offer already ended: never show this popup (and never show its coupon).
    var countdownEl = overlay.querySelector('.rishii-popup-countdown');
    if (countdownEl) {
        var alreadyEnded = new Date(countdownEl.getAttribute('data-countdown-end'));
        if (!isNaN(alreadyEnded.getTime()) && alreadyEnded.getTime() <= Date.now()) {
            return;
        }
    }
    setTimeout(function () {
        overlay.style.display = 'flex';
        overlay.classList.add('rishii-popup--show');
    }, delay * 1000);
    var closeBtn = overlay.querySelector('.rishii-popup-close');
    if (closeBtn) {
        closeBtn.addEventListener('click', hide);
    }
    // The X takes the Shop Now button's colour, so it stays visible
    // on dark templates (gold on Festival Gold, pink on Valentine's...).
    var popupBtn = overlay.querySelector('.rishii-popup-btn');
    if (closeBtn && popupBtn) {
        closeBtn.style.color = window.getComputedStyle(popupBtn).backgroundColor;
    }
    // Countdown timer: "Offer ends in 2 days 04:12:33", ticking every second.
    var countdown = overlay.querySelector('.rishii-popup-countdown');
    if (countdown) {
        var endTime = new Date(countdown.getAttribute('data-countdown-end'));
        var timeEl = countdown.querySelector('.rishii-popup-countdown-time');
        var labelEl = countdown.querySelector('.rishii-popup-countdown-label');
        function pad(n) { return (n < 10 ? '0' : '') + n; }
        function tick() {
            var diff = endTime.getTime() - Date.now();
            if (isNaN(endTime.getTime()) || diff <= 0) {
                // Offer ended: hide the coupon and close the popup for good.
                var coupon = overlay.querySelector('.rishii-popup-coupon');
                if (coupon) { coupon.style.display = 'none'; }
                clearInterval(timer);
                hide();
                return;
            }
            var days = Math.floor(diff / 86400000);
            var hours = Math.floor(diff / 3600000) % 24;
            var mins = Math.floor(diff / 60000) % 60;
            var secs = Math.floor(diff / 1000) % 60;
            var text = pad(hours) + ':' + pad(mins) + ':' + pad(secs);
            if (days > 0) {
                text = days + (days === 1 ? ' day ' : ' days ') + text;
            }
            if (timeEl) { timeEl.textContent = text; }
        }
        tick();
        var timer = setInterval(tick, 1000);
    }
    // Coupon code: one-click copy.
    var copyBtn = overlay.querySelector('.rishii-popup-coupon-copy');
    if (copyBtn) {
        copyBtn.addEventListener('click', function () {
            var codeEl = overlay.querySelector('.rishii-popup-coupon-code');
            var code = codeEl ? codeEl.textContent.trim() : '';
            if (!code) { return; }
            var done = function () {
                copyBtn.textContent = 'Copied \u2713';
                setTimeout(function () { copyBtn.textContent = 'Copy'; }, 2000);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(code).then(done, function () { fallbackCopy(code); done(); });
            } else {
                fallbackCopy(code);
                done();
            }
            function fallbackCopy(text) {
                var ta = document.createElement('textarea');
                ta.value = text;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand('copy'); } catch (e) {}
                document.body.removeChild(ta);
            }
        });
    }
    // The popup stays open until the user clicks the X (close) button.
    // Clicking outside the popup or pressing Escape does NOT close it.
});
