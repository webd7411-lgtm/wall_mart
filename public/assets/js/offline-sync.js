(function () {
    'use strict';

    // The desktop app is local-first: internet loss must not lock forms or POS actions.
    // Cleanup any old service worker/cache installed by previous versions.
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.getRegistrations().then(function (registrations) {
            registrations.forEach(function (registration) { registration.unregister(); });
        }).catch(function () {});
    }
    if ('caches' in window) {
        caches.keys().then(function (keys) {
            keys.forEach(function (key) { caches.delete(key); });
        }).catch(function () {});
    }
})();
