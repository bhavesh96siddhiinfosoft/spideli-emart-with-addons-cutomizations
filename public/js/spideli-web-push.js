/* F83: browser notifications (Firebase Cloud Messaging web push) for the admin, Store and Provider panels.
 *   SpideliPush.configure({vapidKey, swUrl, save: function (token) -> Promise, remove: function (token) -> Promise})
 *   SpideliPush.state()   -> 'unsupported' | 'denied' | 'granted' | 'default'
 *   SpideliPush.enable()  -> asks the browser, registers the service worker, gets the token, saves it (Promise)
 *   SpideliPush.disable() -> removes this browser's token (Promise)
 *   SpideliPush.refresh() -> when already allowed: keeps the token up to date, quietly (once a day or when it changed)
 * Needs firebase (app already initialised by the panel); loads firebase-messaging-compat itself. */
(function (w) {
    var cfg = null;
    var KEY = 'spideliPushToken';
    var SEEN = 'spideliPushSavedAt';
    function supported() {
        return 'serviceWorker' in navigator && 'PushManager' in w && 'Notification' in w && w.isSecureContext !== false;
    }
    function loadMessaging() {
        if (w.firebase && firebase.messaging) { return Promise.resolve(); }
        return new Promise(function (resolve, reject) {
            var s = document.createElement('script');
            s.src = 'https://www.gstatic.com/firebasejs/9.23.0/firebase-messaging-compat.js';
            s.onload = function () { resolve(); };
            s.onerror = function () { reject(new Error('messaging script')); };
            document.head.appendChild(s);
        });
    }
    function token() {
        return loadMessaging().then(function () {
            return navigator.serviceWorker.register(cfg.swUrl);
        }).then(function (reg) {
            return navigator.serviceWorker.ready.then(function () { return reg; });
        }).then(function (reg) {
            return firebase.messaging().getToken({ vapidKey: cfg.vapidKey, serviceWorkerRegistration: reg });
        });
    }
    function store(t) {
        if (!t) { throw new Error('no token'); }
        return Promise.resolve(cfg.save(t)).then(function () {
            try { localStorage.setItem(KEY, t); localStorage.setItem(SEEN, String(Date.now())); } catch (e) {}
            return t;
        });
    }
    w.SpideliPush = {
        configure: function (c) { cfg = c; return this; },
        ready: function () { return !!(cfg && cfg.vapidKey && supported()); },
        state: function () {
            if (!supported()) { return 'unsupported'; }
            return Notification.permission;
        },
        enable: function () {
            if (!this.ready()) { return Promise.reject(new Error('unsupported')); }
            return Notification.requestPermission().then(function (p) {
                if (p !== 'granted') { throw new Error(p); }
                return token();
            }).then(store);
        },
        disable: function () {
            var t = null;
            try { t = localStorage.getItem(KEY); } catch (e) {}
            var done = function () { try { localStorage.removeItem(KEY); localStorage.removeItem(SEEN); } catch (e) {} };
            if (!t) { done(); return Promise.resolve(); }
            return Promise.resolve(cfg.remove(t)).then(function () {
                return loadMessaging().then(function () { return firebase.messaging().deleteToken(); }).catch(function () {});
            }).then(done);
        },
        refresh: function () {
            if (!this.ready() || Notification.permission !== 'granted') { return Promise.resolve(null); }
            var old = null, at = 0;
            try { old = localStorage.getItem(KEY); at = parseInt(localStorage.getItem(SEEN) || '0', 10); } catch (e) {}
            if (!old) { return Promise.resolve(null); }   // turned on elsewhere / turned off here: wait for the user
            return token().then(function (t) {
                if (t && (t !== old || Date.now() - at > 86400000)) {
                    var chain = t !== old ? Promise.resolve(cfg.remove(old)).catch(function () {}) : Promise.resolve();
                    return chain.then(function () { return store(t); });
                }
                return t;
            }).catch(function (e) { console.warn('Spideli notifications: refresh', e); return null; });
        }
    };
})(window);
