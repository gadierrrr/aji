(function () {
    'use strict';
    if (!('serviceWorker' in navigator)) return;

    navigator.serviceWorker.register('/sw.js').catch((err) => {
        console.warn('sw register failed', err);
    });

    window.ajiDownloadRegion = async function (slug) {
        const res = await fetch('/api/pwa/region-bundle.php?region=' + encodeURIComponent(slug), {
            headers: { 'Accept': 'application/json' }
        });
        if (!res.ok) throw new Error('bundle fetch failed');
        const data = await res.json();
        const reg = await navigator.serviceWorker.ready;
        reg.active.postMessage({ type: 'cache-region', slug: slug, urls: data.urls || [] });
        return data;
    };
})();
