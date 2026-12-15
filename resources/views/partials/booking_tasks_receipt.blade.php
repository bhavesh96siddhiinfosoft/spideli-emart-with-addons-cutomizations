{{--
    F66 (client, 15 Dec 2026): an on-demand booking's tasks (point 88) on its receipt. The same file in the admin and
    provider panels; included by bookings/print, which puts <div id="booking_tasks_receipt"></div> in the printed area
    and calls spideliBookingTasksReceipt(bookingId) once the booking is loaded. Tasks are paid apart (extra charge), so
    this shows its own totals and does not change the booking's total. A booking without tasks prints as before.
--}}
<script type="text/javascript">
    var bookingTasksReceiptText = {
        title: {!! json_encode(trans('lang.f66_tasks')) !!},
        date: {!! json_encode(trans('lang.date')) !!},
        task: {!! json_encode(trans('lang.f66_task')) !!},
        worker: {!! json_encode(trans('lang.f66_worker')) !!},
        status: {!! json_encode(trans('lang.status')) !!},
        price: {!! json_encode(trans('lang.price')) !!},
        payment: {!! json_encode(trans('lang.f66_payment')) !!},
        pending: {!! json_encode(trans('lang.task_status_pending')) !!},
        inProgress: {!! json_encode(trans('lang.task_status_in_progress')) !!},
        done: {!! json_encode(trans('lang.task_status_done')) !!},
        paid: {!! json_encode(trans('lang.task_paid')) !!},
        unpaid: {!! json_encode(trans('lang.task_unpaid')) !!},
        noWorker: {!! json_encode(trans('lang.task_no_worker')) !!},
        total: {!! json_encode(trans('lang.f66_tasks_total')) !!},
        paidTotal: {!! json_encode(trans('lang.f66_tasks_paid')) !!},
        due: {!! json_encode(trans('lang.f66_tasks_due')) !!},
        progress: {!! json_encode(trans('lang.f66_progress')) !!}
    };

    function bookingTasksReceiptEsc(v) {
        return String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    /* The page's currency (currentCurrency, currencyAtRight, decimal_degits), as the rest of the receipt. */
    function bookingTasksReceiptMoney(amount) {
        var d = (typeof decimal_degits !== 'undefined') ? decimal_degits : 0;
        var cur = (typeof currentCurrency !== 'undefined') ? currentCurrency : '';
        var right = (typeof currencyAtRight !== 'undefined') && currencyAtRight;
        var n = (parseFloat(amount) || 0).toFixed(d);
        return right ? n + cur : cur + n;
    }

    /* The block's HTML for a list of tasks ({title, description, date, price, workerId, status, paid}) and the workers'
     * names ({id: name}); '' when there is no task. Inline styles: the print button copies only this area's HTML. */
    function bookingTasksReceiptHtml(tasks, workers) {
        if (!tasks || !tasks.length) { return ''; }
        var T = bookingTasksReceiptText, esc = bookingTasksReceiptEsc, money = bookingTasksReceiptMoney;
        var cell = 'border:1px solid #ccc;padding:4px 6px;text-align:left;vertical-align:top';
        var total = 0, paid = 0, done = 0;
        var rows = tasks.map(function (t) {
            var price = parseFloat(t.price) || 0;
            total += price;
            if (t.paid === true) { paid += price; }
            if (t.status === 'done') { done++; }
            var date = (t.date && typeof t.date.toDate === 'function') ? t.date.toDate().toLocaleDateString() : '';
            var status = t.status === 'done' ? T.done : (t.status === 'in_progress' ? T.inProgress : T.pending);
            var worker = t.workerId ? ((workers && workers[t.workerId]) || '') : T.noWorker;
            return '<tr><td style="' + cell + '">' + esc(date) + '</td>'
                + '<td style="' + cell + '"><strong>' + esc(t.title) + '</strong>' + (t.description ? '<div style="font-size:12px;color:#555">' + esc(t.description) + '</div>' : '') + '</td>'
                + '<td style="' + cell + '">' + esc(worker) + '</td>'
                + '<td style="' + cell + '">' + esc(status) + '</td>'
                + '<td style="' + cell + ';text-align:right">' + esc(money(price)) + '</td>'
                + '<td style="' + cell + '">' + esc(t.paid === true ? T.paid : T.unpaid) + '</td></tr>';
        }).join('');
        var head = [T.date, T.task, T.worker, T.status, T.price, T.payment].map(function (h) { return '<th style="' + cell + ';background:#f5f5f5">' + esc(h) + '</th>'; }).join('');
        var line = function (label, value, bold) { return '<tr><td style="padding:2px 8px;text-align:right">' + esc(label) + ' :</td><td style="padding:2px 0;text-align:right' + (bold ? ';font-weight:bold' : '') + '">' + esc(value) + '</td></tr>'; };
        return '<div class="booking-tasks-receipt" style="margin:16px 0;page-break-inside:auto">'
            + '<h5 style="font-weight:bold;margin-bottom:6px">' + esc(T.title) + ' <span style="font-weight:normal;font-size:13px">(' + esc(T.progress.replace(':done', done).replace(':count', tasks.length)) + ')</span></h5>'
            + '<table style="width:100%;border-collapse:collapse;font-size:13px"><thead><tr>' + head + '</tr></thead><tbody>' + rows + '</tbody></table>'
            + '<table style="margin-left:auto;margin-top:6px;font-size:13px"><tbody>'
            + line(T.total, money(total)) + line(T.paidTotal, money(paid)) + line(T.due, money(Math.max(0, total - paid)), true)
            + '</tbody></table></div>';
    }

    /* Reads provider_orders/{id}/tasks (by order) and the workers, then fills #booking_tasks_receipt. */
    function spideliBookingTasksReceipt(bookingId) {
        var box = document.getElementById('booking_tasks_receipt');
        if (!box || !bookingId || typeof firebase === 'undefined') { return Promise.resolve(''); }
        var db = firebase.firestore();
        return db.collection('provider_orders').doc(String(bookingId)).collection('tasks').orderBy('order').get().then(function (snap) {
            var tasks = snap.docs.map(function (d) { return d.data(); });
            var ids = tasks.map(function (t) { return t.workerId; }).filter(function (w, i, a) { return w && a.indexOf(w) === i; });
            return Promise.all(ids.map(function (w) {
                return db.collection('providers_workers').doc(w).get().then(function (d) {
                    return [w, d.exists ? ((d.data().firstName || '') + ' ' + (d.data().lastName || '')).trim() : ''];
                }).catch(function () { return [w, '']; });
            })).then(function (pairs) {
                var workers = {};
                pairs.forEach(function (p) { workers[p[0]] = p[1]; });
                var html = bookingTasksReceiptHtml(tasks, workers);
                box.innerHTML = html;
                return html;
            });
        }).catch(function () { return ''; });
    }
</script>
