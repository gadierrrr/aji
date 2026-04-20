// Aji app bootstrap. HTMX is loaded via CDN in header.php.
// CSRF injection lives in header.php (needs CSP nonce).
(function () {
    'use strict';

    if ('serviceWorker' in navigator && location.protocol === 'https:') {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js').catch((err) => {
                console.warn('SW register failed', err);
            });
        });
    }
})();
