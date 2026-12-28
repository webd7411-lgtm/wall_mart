(function () {
    'use strict';

    // 1. Register Service Worker for Read-Only GET Caching
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js').catch(function (err) {
                console.warn('ServiceWorker registration failed:', err);
            });
        });
    }

    function isWriteMethod(method) {
        const m = (method || 'GET').toUpperCase();
        return m !== 'GET' && m !== 'HEAD' && m !== 'OPTIONS';
    }

    function isSameOriginUrl(url) {
        try {
            const parsed = new URL(url, window.location.origin);
            return parsed.origin === window.location.origin;
        } catch (e) {
            return false;
        }
    }

    function showOfflineBlockedAlert() {
        const title = 'Internet Band Hai (Read-Only Mode)';
        const text = 'Offline mode mein aap sirf data dekh sakte hain — naya record save, edit ya delete nahi ho sakta.';
        if (window.Swal && typeof window.Swal.fire === 'function') {
            window.Swal.fire({
                icon: 'warning',
                title: title,
                text: text,
                confirmButtonText: 'Theek hai'
            });
        } else {
            alert(title + '\n' + text);
        }
    }

    // 2. UI: Header Pill, Top Banner & Button Lock
    function ensureOfflineBanner() {
        let banner = document.getElementById('offlineReadOnlyBanner');
        if (!banner && document.body) {
            banner = document.createElement('div');
            banner.id = 'offlineReadOnlyBanner';
            banner.style.cssText = 'display:none;position:fixed;bottom:14px;right:14px;z-index:99990;background:#991b1b;color:#fef2f2;border:1px solid rgba(254,202,202,0.35);padding:10px 16px;border-radius:10px;font-size:13px;font-weight:600;box-shadow:0 10px 25px rgba(0,0,0,0.35);max-width:420px;';
            banner.innerHTML = '<i class="fas fa-wifi-slash" style="margin-right:6px;"></i> Internet band hai — aap sirf data dekh sakte hain, create/edit/delete band hai.';
            document.body.appendChild(banner);
        }
        return banner;
    }

    function setWriteButtonsLocked(locked) {
        const selector = [
            'button[type="submit"]',
            'input[type="submit"]',
            '.btn-save',
            '.btn-delete',
            '.btn-edit',
            '[data-offline-lock="true"]'
        ].join(',');

        document.querySelectorAll(selector).forEach(function (el) {
            if (locked) {
                if (!el.hasAttribute('data-was-disabled')) {
                    el.setAttribute('data-was-disabled', el.disabled ? '1' : '0');
                }
                el.disabled = true;
                el.classList.add('offline-locked-btn');
                el.style.opacity = '0.55';
                el.style.cursor = 'not-allowed';
                if (!el.getAttribute('data-orig-title')) {
                    el.setAttribute('data-orig-title', el.getAttribute('title') || '');
                }
                el.setAttribute('title', 'Offline mode mein action band hai');
            } else if (el.classList.contains('offline-locked-btn')) {
                const wasDisabled = el.getAttribute('data-was-disabled') === '1';
                el.disabled = wasDisabled;
                el.classList.remove('offline-locked-btn');
                el.style.opacity = '';
                el.style.cursor = '';
                const origTitle = el.getAttribute('data-orig-title');
                if (origTitle !== null) {
                    if (origTitle === '') el.removeAttribute('title');
                    else el.setAttribute('title', origTitle);
                }
            }
        });
    }

    function updateOfflineUI() {
        const isOnline = navigator.onLine;

        document.querySelectorAll('.header-online-pill').forEach(function (pill) {
            const dot = pill.querySelector('.online-dot');
            const label = pill.querySelector('span:last-child');
            if (isOnline) {
                pill.style.background = '';
                pill.style.borderColor = '';
                if (dot) dot.style.background = '#22c55e';
                if (label) label.textContent = 'Online';
            } else {
                pill.style.background = 'rgba(239, 68, 68, 0.22)';
                pill.style.borderColor = 'rgba(239, 68, 68, 0.5)';
                if (dot) dot.style.background = '#ef4444';
                if (label) label.textContent = 'Offline (Read-Only)';
            }
        });

        const banner = ensureOfflineBanner();
        if (banner) {
            banner.style.display = isOnline ? 'none' : 'block';
        }

        setWriteButtonsLocked(!isOnline);
    }

    // 3. Block Form Submissions While Offline
    document.addEventListener('submit', function (e) {
        if (!navigator.onLine) {
            const form = e.target;
            const method = (form && form.method ? form.method : 'GET').toUpperCase();
            if (method !== 'GET') {
                e.preventDefault();
                e.stopPropagation();
                showOfflineBlockedAlert();
            }
        }
    }, true);

    // 4. Block fetch() Write Requests While Offline
    const nativeFetch = window.fetch.bind(window);
    window.fetch = function (input, init) {
        const url = typeof input === 'string' ? input : (input && input.url ? input.url : '');
        const method = (init && init.method) || (input && input.method) || 'GET';

        if (!navigator.onLine && isWriteMethod(method) && isSameOriginUrl(url)) {
            showOfflineBlockedAlert();
            return Promise.reject(new Error('Offline read-only mode: write requests are blocked.'));
        }

        return nativeFetch(input, init);
    };

    // 5. Block jQuery $.ajax() Write Requests While Offline
    function attachJqueryGuard() {
        if (!window.jQuery || window.jQuery.__gupshupReadOnlyPatched) return;
        const $ = window.jQuery;
        const origAjax = $.ajax;

        $.ajax = function (url, options) {
            if (typeof url === 'object') {
                options = url;
                url = options.url;
            }
            options = options || {};
            const reqUrl = url || options.url || window.location.href;
            const reqMethod = (options.type || options.method || 'GET').toUpperCase();

            if (!navigator.onLine && isWriteMethod(reqMethod) && isSameOriginUrl(reqUrl)) {
                showOfflineBlockedAlert();
                const dfd = $.Deferred();
                dfd.reject({ status: 0, statusText: 'offline_readonly' }, 'error', 'Offline read-only mode');
                return dfd.promise();
            }

            return origAjax.apply(this, arguments);
        };

        window.jQuery.__gupshupReadOnlyPatched = true;
    }

    window.addEventListener('online', updateOfflineUI);
    window.addEventListener('offline', updateOfflineUI);
    document.addEventListener('DOMContentLoaded', function () {
        attachJqueryGuard();
        updateOfflineUI();
    });
})();
