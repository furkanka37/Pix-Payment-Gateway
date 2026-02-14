(function () {
    var app = document.getElementById('pixCheckoutApp');
    if (!app) {
        return;
    }

    var statusUrl = app.getAttribute('data-status-url') || '';
    if (!statusUrl) {
        return;
    }

    var labels = {
        copy: app.getAttribute('data-label-copy') || 'Copy',
        copied: app.getAttribute('data-label-copied') || 'Copied!',
        checking: app.getAttribute('data-label-checking') || 'Checking...',
        iPaid: app.getAttribute('data-label-i-paid') || 'I already paid',
        stillWaiting: app.getAttribute('data-text-still-waiting') || 'Still waiting...',
        paidRedirecting: app.getAttribute('data-text-paid-redirecting') || 'Payment confirmed. Redirecting...',
        expiredRedirecting: app.getAttribute('data-text-expired-redirecting') || 'This Pix has expired. Redirecting...',
    };

    var copyBtn = document.getElementById('copyBtn');
    var checkBtn = document.getElementById('checkBtn');
    var brcode = document.getElementById('brcode');
    var statusText = document.getElementById('statusText');
    var statusBox = document.getElementById('statusBox');
    var txStatus = document.getElementById('txStatus');
    var expiresAtEl = document.getElementById('expiresAt');
    var topBar = app.querySelector('.top');

    function setInitialViewport() {
        // Desktop: start from the payment content area; user can scroll up to see the top bar.
        if (!topBar || window.innerWidth <= 860 || window.location.hash || window.scrollY > 2) {
            return;
        }

        window.requestAnimationFrame(function () {
            window.scrollTo(0, topBar.offsetHeight + 10);
        });
    }

    function setStatus(status, text, colorClass, borderColor) {
        if (txStatus) {
            txStatus.textContent = status;
        }

        if (statusBox) {
            statusBox.style.borderColor = borderColor;
        }

        if (statusText) {
            statusText.innerHTML = '<span class="' + colorClass + '">' + text + '</span>';
        }
    }

    async function pollOnce() {
        try {
            var res = await fetch(statusUrl, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                credentials: 'same-origin',
            });

            if (!res.ok) {
                return false;
            }

            var data = await res.json();

            if (data.expires_at && expiresAtEl) {
                try {
                    expiresAtEl.textContent = new Date(data.expires_at).toLocaleString();
                } catch (_) {
                    // Ignore invalid dates from client parsing.
                }
            }

            if (data.status === 'completed') {
                setStatus('COMPLETED', labels.paidRedirecting, 'ok', 'rgba(52, 211, 153, .45)');
                if (data.redirect) {
                    window.location.assign(data.redirect);
                }

                return true;
            }

            if (data.status === 'expired') {
                setStatus('EXPIRED', labels.expiredRedirecting, 'bad', 'rgba(251, 113, 133, .45)');
                if (data.redirect) {
                    window.location.assign(data.redirect);
                }

                return true;
            }

            setStatus('PENDING', labels.stillWaiting, 'warn', 'rgba(251, 191, 36, .35)');

            return false;
        } catch (_) {
            return false;
        }
    }

    function fallbackCopy(text) {
        if (!brcode) {
            return false;
        }

        brcode.focus();
        brcode.select();

        try {
            return document.execCommand('copy');
        } catch (_) {
            return false;
        } finally {
            brcode.setSelectionRange(0, 0);
            brcode.blur();
        }
    }

    function showCopiedState() {
        if (!copyBtn) {
            return;
        }

        copyBtn.textContent = labels.copied;
        window.setTimeout(function () {
            if (copyBtn) {
                copyBtn.textContent = labels.copy;
            }
        }, 1500);
    }

    if (copyBtn) {
        copyBtn.addEventListener('click', async function () {
            var text = (brcode && brcode.value ? brcode.value : '').trim();
            if (!text) {
                return;
            }

            try {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    await navigator.clipboard.writeText(text);
                    showCopiedState();

                    return;
                }
            } catch (_) {
                // Try legacy copy fallback.
            }

            if (fallbackCopy(text)) {
                showCopiedState();
            }
        });
    }

    if (checkBtn) {
        checkBtn.addEventListener('click', async function () {
            checkBtn.disabled = true;
            checkBtn.textContent = labels.checking;
            await pollOnce();
            checkBtn.disabled = false;
            checkBtn.textContent = labels.iPaid;
        });
    }

    setInitialViewport();

    pollOnce();
    var pollTimer = window.setInterval(async function () {
        var terminal = await pollOnce();
        if (terminal) {
            window.clearInterval(pollTimer);
        }
    }, 5000);
})();
