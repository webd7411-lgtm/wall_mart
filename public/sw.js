const CACHE_VERSION = 'gupshup-offline-v1';
const STATIC_CACHE = `${CACHE_VERSION}-static`;
const PAGE_CACHE = `${CACHE_VERSION}-pages`;

const PRECACHE_URLS = [
    '/offline.html',
    '/manifest.json',
    '/assets/js/offline-sync.js',
    '/assets/css/flatpickr.min.css',
    '/assets/js/flatpickr.js'
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(STATIC_CACHE)
            .then((cache) => cache.addAll(PRECACHE_URLS).catch(() => {}))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(
                keys
                    .filter((key) => !key.startsWith(CACHE_VERSION))
                    .map((key) => caches.delete(key))
            )
        ).then(() => self.clients.claim())
    );
});

function isStaticAsset(url) {
    return (
        url.pathname.startsWith('/assets/') ||
        url.pathname.startsWith('/build/') ||
        url.pathname.startsWith('/images/') ||
        /\.(css|js|png|jpg|jpeg|gif|svg|webp|woff2?|ttf|eot|ico)$/i.test(url.pathname)
    );
}

function shouldBypassCache(url, request) {
    if (request.method !== 'GET') return true;
    if (url.origin !== self.location.origin) return true;
    const path = url.pathname;
    if (
        path === '/login' ||
        path === '/logout' ||
        path.startsWith('/sanctum/') ||
        path.startsWith('/admin/sync-to-cloud')
    ) {
        return true;
    }
    return false;
}

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (shouldBypassCache(url, request)) {
        return;
    }

    // 1. Static assets: Cache-First with background refresh
    if (isStaticAsset(url)) {
        event.respondWith(
            caches.match(request).then((cached) => {
                const fetchPromise = fetch(request).then((networkResponse) => {
                    if (networkResponse && networkResponse.ok) {
                        const copy = networkResponse.clone();
                        caches.open(STATIC_CACHE).then((cache) => cache.put(request, copy));
                    }
                    return networkResponse;
                }).catch(() => cached);

                return cached || fetchPromise;
            })
        );
        return;
    }

    // 2. HTML pages & GET JSON APIs: Network-First with Cache Fallback
    event.respondWith(
        fetch(request)
            .then((networkResponse) => {
                if (networkResponse && networkResponse.ok) {
                    const copy = networkResponse.clone();
                    caches.open(PAGE_CACHE).then((cache) => cache.put(request, copy));
                }
                return networkResponse;
            })
            .catch(async () => {
                const cached = await caches.match(request);
                if (cached) {
                    return cached;
                }

                // Try matching without query string for pages
                if (request.mode === 'navigate') {
                    const noQueryMatch = await caches.match(url.pathname);
                    if (noQueryMatch) {
                        return noQueryMatch;
                    }
                    return caches.match('/offline.html');
                }

                return new Response(
                    JSON.stringify({
                        offline: true,
                        cached: false,
                        message: 'Offline mode: data cache mein maujood nahi hai.'
                    }),
                    {
                        status: 503,
                        headers: { 'Content-Type': 'application/json' }
                    }
                );
            })
    );
});
