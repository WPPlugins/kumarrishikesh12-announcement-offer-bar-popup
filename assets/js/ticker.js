document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.rishii-ticker-close').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var bar = btn.closest('.rishii-ticker');
            if (bar) {
                bar.style.display = 'none';
                try { sessionStorage.setItem('rishii-ticker-closed', '1'); } catch (e) {}
            }
        });
    });
    // Countdowns on the bar: tick every .rishii-ticker-cd once a second.
    // The end comes from data-countdown-end (a datetime-local string,
    // read as the viewer's local time). When it hits zero, hide it.
    function rishiiCdText(left) {
        if (left <= 0) { return '00:00:00'; }
        var d = Math.floor(left / 86400);
        var h = Math.floor((left % 86400) / 3600);
        var m = Math.floor((left % 3600) / 60);
        var s = left % 60;
        function p(n) { return (n < 10 ? '0' : '') + n; }
        return (d ? d + 'd ' : '') + p(h) + ':' + p(m) + ':' + p(s);
    }
    function rishiiTickCountdowns() {
        document.querySelectorAll('.rishii-ticker-cd').forEach(function (el) {
            var end = new Date(el.getAttribute('data-countdown-end'));
            if (isNaN(end)) { return; }
            var left = Math.floor((end - Date.now()) / 1000);
            if (left <= 0) {
                var wrap = el.closest('.rishii-ticker-countdown');
                if (wrap) { wrap.style.display = 'none'; }
                return;
            }
            el.textContent = rishiiCdText(left);
        });
    }
    rishiiTickCountdowns();
    setInterval(rishiiTickCountdowns, 1000);
    // Copy buttons: copy the coupon code, show "Copied" for 2 seconds.
    function rishiiCopyFallback(code) {
        var ta = document.createElement('textarea');
        ta.value = code;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); } catch (e) {}
        document.body.removeChild(ta);
    }
    document.querySelectorAll('.rishii-ticker-copy').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var code = btn.getAttribute('data-code') || '';
            function done() {
                var old = btn.textContent;
                btn.textContent = 'Copied';
                setTimeout(function () { btn.textContent = old; }, 2000);
            }
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(code).then(done, function () { rishiiCopyFallback(code); done(); });
            } else {
                rishiiCopyFallback(code);
                done();
            }
        });
    });
    // If closed earlier in this session, keep it hidden.
    try {
        if (sessionStorage.getItem('rishii-ticker-closed') === '1') {
            document.querySelectorAll('.rishii-ticker').forEach(function (bar) {
                bar.style.display = 'none';
            });
        }
    } catch (e) {}
});
