/* Aji service worker — three cache layers. */
'use strict';

const VERSION = 'v1';
const SHELL_CACHE    = 'aji-shell-' + VERSION;
const RUNTIME_CACHE  = 'aji-runtime-' + VERSION;
const REGION_PREFIX  = 'aji-region-';

const SHELL_ASSETS = [
    '/',
    '/map',
    '/itinerary',
    '/cruise',
    '/pricing',
    '/assets/css/tailwind.min.css',
    '/assets/js/app.js',
    '/assets/js/map.js',
    '/assets/js/pwa.js',
    '/manifest.webmanifest',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(SHELL_CACHE)
            .then((cache) => cache.addAll(SHELL_ASSETS).catch(() => undefined))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => Promise.all(
            keys.filter((k) =>
                (k.startsWith('aji-shell-') && k !== SHELL_CACHE) ||
                (k.startsWith('aji-runtime-') && k !== RUNTIME_CACHE)
            ).map((k) => caches.delete(k))
        )).then(() => self.clients.claim())
    );
});

function isApiRequest(url) {
    return url.pathname.startsWith('/api/pois/') || url.pathname.startsWith('/api/pwa/');
}
function isShellNav(request, url) {
    return request.mode === 'navigate'
        && url.origin === self.location.origin
        && !url.pathname.startsWith('/api/')
        && !url.pathname.startsWith('/auth/')
        && !url.pathname.startsWith('/admin/');
}

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;
    const url = new URL(req.url);

    // Shell navigation: network-first, fall back to cached root.
    if (isShellNav(req, url)) {
        event.respondWith(
            fetch(req).then((res) => {
                const copy = res.clone();
                caches.open(SHELL_CACHE).then((c) => c.put(req, copy)).catch(() => undefined);
                return res;
            }).catch(() => caches.match(req).then((r) => r || caches.match('/map')))
        );
        return;
    }

    // Static shell assets: cache-first.
    if (url.origin === self.location.origin && (
        url.pathname.startsWith('/assets/') ||
        url.pathname === '/manifest.webmanifest'
    )) {
        event.respondWith(
            caches.match(req).then((hit) => hit || fetch(req).then((res) => {
                const copy = res.clone();
                caches.open(SHELL_CACHE).then((c) => c.put(req, copy)).catch(() => undefined);
                return res;
            }))
        );
        return;
    }

    // API: stale-while-revalidate.
    if (url.origin === self.location.origin && isApiRequest(url)) {
        event.respondWith(
            caches.open(RUNTIME_CACHE).then((cache) =>
                cache.match(req).then((cached) => {
                    const network = fetch(req).then((res) => {
                        if (res.ok) cache.put(req, res.clone());
                        return res;
                    }).catch(() => cached);
                    return cached || network;
                })
            )
        );
        return;
    }
});

// Messages from the page: cache a region bundle URL list.
self.addEventListener('message', (event) => {
    const msg = event.data || {};
    if (msg.type === 'cache-region' && typeof msg.slug === 'string' && Array.isArray(msg.urls)) {
        const cacheName = REGION_PREFIX + msg.slug + '-' + VERSION;
        event.waitUntil(
            caches.open(cacheName).then((cache) => cache.addAll(msg.urls))
                .then(() => event.source && event.source.postMessage({ type: 'region-cached', slug: msg.slug }))
                .catch((err) => event.source && event.source.postMessage({ type: 'region-error', slug: msg.slug, error: String(err) }))
        );
    } else if (msg.type === 'purge-region' && typeof msg.slug === 'string') {
        event.waitUntil(caches.delete(REGION_PREFIX + msg.slug + '-' + VERSION));
    }
});
