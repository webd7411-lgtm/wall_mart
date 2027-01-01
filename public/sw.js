// Kill-switch service worker.
// The desktop app runs locally and must remain fully functional without internet.
// This removes any old cache/service worker that forced read-only offline mode.
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.map((key) => caches.delete(key))))
            .then(() => self.registration.unregister())
            .then(() => self.clients.matchAll())
            .then((clients) => clients.forEach((client) => client.navigate(client.url)))
            .catch(() => {})
    );
});
