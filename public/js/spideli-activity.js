/**
 * F37 (client): the system log of the admin panel. Most pages save straight to
 * Firestore from the browser, so the server never sees those changes. This
 * wraps the Firestore write calls (set, update, delete, add, batches,
 * transactions) and, once a write has succeeded, sends what it changed to the
 * panel (POST window.SPIDELI_ACTIVITY.url). Nothing is sent for a failed write.
 * Values are shortened here; secrets are hidden by the server.
 */
(function () {
    var cfg = window.SPIDELI_ACTIVITY;
    if (!cfg || !window.firebase || !firebase.firestore || window.__spideliActivity) { return; }
    window.__spideliActivity = true;
    var FS = firebase.firestore;
    var queue = [];
    var timer = null;

    function value(v, depth) {
        if (v === null || v === undefined || typeof v === 'boolean' || typeof v === 'number') { return v === undefined ? null : v; }
        if (typeof v === 'string') { return v.length > 300 ? v.slice(0, 300) + '…' : v; }
        if (v instanceof Date) { return v.toISOString(); }
        if (FS.Timestamp && v instanceof FS.Timestamp) { return v.toDate().toISOString(); }
        if (FS.FieldValue && v instanceof FS.FieldValue) { return '(server value)'; }
        if (FS.GeoPoint && v instanceof FS.GeoPoint) { return v.latitude + ',' + v.longitude; }
        if (FS.DocumentReference && v instanceof FS.DocumentReference) { return v.path; }
        if (depth >= 2) { return Array.isArray(v) ? '[' + v.length + ' items]' : '{…}'; }
        if (Array.isArray(v)) { return v.slice(0, 20).map(function (x) { return value(x, depth + 1); }).concat(v.length > 20 ? ['… ' + (v.length - 20) + ' more'] : []); }
        if (typeof v === 'object') {
            var out = {}, keys = Object.keys(v);
            keys.slice(0, 30).forEach(function (k) { out[k] = value(v[k], depth + 1); });
            if (keys.length > 30) { out['…'] = (keys.length - 30) + ' more'; }
            return out;
        }
        return String(v);
    }

    function fields(data) {
        if (!data || typeof data !== 'object') { return null; }
        var out = {}, keys = Object.keys(data);
        keys.slice(0, 60).forEach(function (k) { out[k] = value(data[k], 0); });
        if (keys.length > 60) { out['…'] = (keys.length - 60) + ' more'; }
        return out;
    }

    /** update(obj) or update('a', 1, 'b.c', 2) -> an object. */
    function updateData(args) {
        if (typeof args[0] === 'string' || (FS.FieldPath && args[0] instanceof FS.FieldPath)) {
            var o = {};
            for (var i = 0; i + 1 < args.length; i += 2) { o[String(args[i])] = args[i + 1]; }
            return o;
        }
        return args[0];
    }

    function push(op, path, data) {
        if (!path) { return; }
        queue.push({ op: op, path: path, fields: op === 'delete' ? null : fields(data), page: location.pathname });
        if (!timer) { timer = setTimeout(flush, 1000); }
    }

    function flush() {
        timer = null;
        if (!queue.length) { return; }
        var batch = queue.splice(0, 100);
        try {
            fetch(cfg.url, {
                method: 'POST', keepalive: true, credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': cfg.token, 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ entries: batch })
            }).catch(function () {});
        } catch (e) { /* the log must never stop the page */ }
        if (queue.length && !timer) { timer = setTimeout(flush, 200); }
    }
    window.addEventListener('pagehide', flush);
    window.spideliActivityFlush = flush;

    function after(promise, fn) {
        try { Promise.resolve(promise).then(fn, function () {}); } catch (e) { }
        return promise;
    }

    var D = FS.DocumentReference && FS.DocumentReference.prototype;
    if (D) {
        ['set', 'update', 'delete'].forEach(function (m) {
            var orig = D[m];
            if (typeof orig !== 'function') { return; }
            D[m] = function () {
                var args = arguments, ref = this;
                var op = m === 'set' ? (args[1] && (args[1].merge || args[1].mergeFields) ? 'update' : 'set') : m;
                var data = m === 'update' ? updateData(args) : args[0];
                return after(orig.apply(this, args), function () { push(op, ref.path, data); });
            };
        });
    }
    var C = FS.CollectionReference && FS.CollectionReference.prototype;
    if (C && typeof C.add === 'function') {
        var add = C.add;
        C.add = function (data) {
            return after(add.apply(this, arguments), function (ref) { push('create', ref && ref.path, data); });
        };
    }
    // batches and transactions: the writes are kept, and logged once the whole commit succeeded
    [FS.WriteBatch, FS.Transaction].forEach(function (K) {
        var P = K && K.prototype;
        if (!P) { return; }
        ['set', 'update', 'delete'].forEach(function (m) {
            var orig = P[m];
            if (typeof orig !== 'function') { return; }
            P[m] = function (ref) {
                var rest = Array.prototype.slice.call(arguments, 1);
                var op = m === 'set' ? (rest[1] && (rest[1].merge || rest[1].mergeFields) ? 'update' : 'set') : m;
                (this.__spideliOps = this.__spideliOps || []).push([op, ref && ref.path, m === 'update' ? updateData(rest) : rest[0]]);
                return orig.apply(this, arguments);
            };
        });
    });
    var B = FS.WriteBatch && FS.WriteBatch.prototype;
    if (B && typeof B.commit === 'function') {
        var commit = B.commit;
        B.commit = function () {
            var ops = this.__spideliOps || [];
            return after(commit.apply(this, arguments), function () { ops.forEach(function (o) { push(o[0], o[1], o[2]); }); });
        };
    }
    var F = FS.Firestore && FS.Firestore.prototype;
    if (F && typeof F.runTransaction === 'function') {
        var run = F.runTransaction;
        F.runTransaction = function (work) {
            var last = null;   // only the attempt that succeeded counts
            var rest = Array.prototype.slice.call(arguments, 1);
            return after(run.apply(this, [function (tx) { last = tx; tx.__spideliOps = []; return work(tx); }].concat(rest)), function () {
                (last && last.__spideliOps || []).forEach(function (o) { push(o[0], o[1], o[2]); });
            });
        };
    }
})();
