{{-- Carpool (OF3 a): Poolmate's ride settings (its Settings > Global > Ride settings / Ride distance), kept on the
     Carpool section (sections/{id}.carpoolSettings) instead of a Carpool settings menu (user, 8 Dec). Shown only for the
     Carpool Service; section/create and section/edit call cpRulesFill() / cpRulesRead(). --}}
<div class="width-100" id="cp_rules_div" style="display:none">
    <div class="form-group row width-100">
        <div class="col-12"><h5 class="mb-1">{{ trans('lang.cp_rules_title') }}</h5><p class="text-muted small mb-0">{{ trans('lang.cp_rules_help') }}</p></div>
    </div>
    <div class="form-group row width-100">
        <label class="col-4 control-label" for="cp_search_radius">{{ trans('lang.cp_settings_radius') }}</label>
        <div class="col-7"><input type="number" class="form-control" id="cp_search_radius" min="1" max="200" step="0.5">
            <div class="form-text text-muted">{{ trans('lang.cp_settings_radius_help') }}</div></div>
    </div>
    <div class="form-group row width-100">
        <label class="col-4 control-label" for="cp_price_variation">{{ trans('lang.cp_settings_variation') }}</label>
        <div class="col-7"><input type="number" class="form-control" id="cp_price_variation" min="0" max="100" step="1">
            <div class="form-text text-muted">{{ trans('lang.cp_settings_variation_help') }}</div></div>
    </div>
    <div class="form-group row width-100">
        <label class="col-4 control-label" for="cp_hours_between">{{ trans('lang.cp_settings_hours') }}</label>
        <div class="col-7"><input type="number" class="form-control" id="cp_hours_between" min="0" max="72" step="0.5">
            <div class="form-text text-muted">{{ trans('lang.cp_settings_hours_help') }}</div></div>
    </div>
    <div class="form-group row width-100">
        <label class="col-4 control-label" for="cp_free_cancel">{{ trans('lang.cp_settings_free_cancel') }}</label>
        <div class="col-7"><input type="number" class="form-control" id="cp_free_cancel" min="0" max="720" step="1">
            <div class="form-text text-muted">{{ trans('lang.cp_settings_free_cancel_help') }}</div></div>
    </div>
    <div class="form-check width-100">
        <input type="checkbox" class="form-check-inline" id="cp_publish_verify">
        <label class="col-5 control-label" for="cp_publish_verify">{{ trans('lang.cp_settings_publish_verify') }}</label>
    </div>
    <div class="form-check width-100 mb-3">
        <input type="checkbox" class="form-check-inline" id="cp_booking_verify">
        <label class="col-5 control-label" for="cp_booking_verify">{{ trans('lang.cp_settings_booking_verify') }}</label>
    </div>
    {{-- OF3 b (user, 9 Dec; D12, D13, D15): parcels on travellers' rides (carpoolSettings.parcel) --}}
    @php
        $cpParcelCats = [];
        $cpParcelRegions = [];
        try {
            $cpDb = app(App\Finance\Firestore::class);
            foreach ($cpDb->query('parcel_categories', [['publish', '==', true]], [], 300) as $c) {
                $cpParcelCats[$c['id']] = (string)($c['data']['title'] ?? $c['id']);
            }
            asort($cpParcelCats);
            $cpParcelRegions = (new App\Finance\Regions($cpDb))->all();
        } catch (\Throwable $e) {
            report($e);
        }
    @endphp
    <div class="width-100 border-top pt-3" id="cp_parcel_div">
        <div class="form-group row width-100">
            <div class="col-12"><h5 class="mb-1">{{ trans('lang.cp_parcel_title') }}</h5><p class="text-muted small mb-0">{{ trans('lang.cp_parcel_help') }}</p></div>
        </div>
        <div class="form-check width-100 mb-2">
            <input type="checkbox" class="form-check-inline" id="cp_parcel_on">
            <label class="col-5 control-label" for="cp_parcel_on">{{ trans('lang.cp_parcel_on') }}</label>
        </div>
        <div class="form-group row width-100">
            <label class="col-4 control-label" for="cp_parcel_max">{{ trans('lang.cp_parcel_max_weight') }}</label>
            <div class="col-7"><input type="number" class="form-control" id="cp_parcel_max" min="0.5" max="500" step="0.5"></div>
        </div>
        <div class="form-group row width-100">
            <label class="col-4 control-label" for="cp_parcel_comm">{{ trans('lang.cp_parcel_commission') }}</label>
            <div class="col-7 d-flex" style="gap:8px">
                <select class="form-control" id="cp_parcel_comm_type" style="max-width:180px"><option value="percentage">{{ trans('lang.cp_parcel_comm_percentage') }}</option><option value="fixed">{{ trans('lang.cp_parcel_comm_fixed') }}</option></select>
                <input type="number" class="form-control" id="cp_parcel_comm" min="0" step="0.01">
            </div>
            <div class="col-7 offset-4 form-text text-muted">{{ trans('lang.cp_parcel_commission_help') }}</div>
        </div>
        {{-- D22 (user, 10 Dec, from Quishiba): each allowed parcel category is an item type with its unit --}}
        <div class="form-group row width-100">
            <label class="col-4 control-label">{{ trans('lang.cp_parcel_item_types') }}</label>
            <div class="col-7" id="cp_parcel_cats">
                @if ($cpParcelCats)
                <table class="table table-sm table-bordered mb-1" id="cp_parcel_units">
                    <thead><tr><th>{{ trans('lang.cp_parcel_item_type') }}</th><th>{{ trans('lang.cp_parcel_unit') }}</th><th>{{ trans('lang.cp_parcel_bag_kg') }}</th></tr></thead>
                    <tbody>
                    @foreach ($cpParcelCats as $cid => $ctitle)
                        <tr>
                            {{-- the theme draws a checkbox only for "input + label" (it hides the input itself) --}}
                            <td><input type="checkbox" class="cp-parcel-cat" id="cp_pc_{{ $cid }}" value="{{ $cid }}"><label for="cp_pc_{{ $cid }}" class="mb-0">{{ $ctitle }}</label></td>
                            <td><select class="form-control form-control-sm cp-unit" data-cat="{{ $cid }}">
                                <option value="kg">{{ trans('lang.cp_unit_kg') }}</option><option value="item">{{ trans('lang.cp_unit_item') }}</option><option value="bag">{{ trans('lang.cp_unit_bag') }}</option></select></td>
                            <td><input type="number" class="form-control form-control-sm cp-bagkg" data-cat="{{ $cid }}" min="1" max="100" step="0.5" placeholder="23"></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                @else
                    <span class="text-muted small">{{ trans('lang.cp_parcel_no_categories') }}</span>
                @endif
                <div class="form-text text-muted">{{ trans('lang.cp_parcel_item_types_help') }}</div>
            </div>
        </div>
        {{-- D23: the price allowed per unit, for each region (its currency) and each item type --}}
        <div class="form-group row width-100">
            <label class="col-4 control-label">{{ trans('lang.cp_parcel_price_limits') }}</label>
            <div class="col-7">
                <table class="table table-sm table-bordered mb-1" id="cp_parcel_prices">
                    <thead><tr><th>{{ trans('lang.cp_region') }}</th><th>{{ trans('lang.cp_parcel_item_type') }}</th><th>{{ trans('lang.cp_parcel_min') }}</th><th>{{ trans('lang.cp_parcel_max') }}</th></tr></thead>
                    <tbody>
                    @foreach ($cpParcelRegions as $rid => $rg)
                        @foreach ($cpParcelCats as $cid => $ctitle)
                            <tr class="cp-lim-row" data-cat="{{ $cid }}"><td>{{ $rg['name'] ?? $rid }} <span class="text-muted small">{{ $rg['currency'] ?? '' }}</span></td><td>{{ $ctitle }}</td>
                                <td><input type="number" class="form-control form-control-sm cp-lim-min" data-region="{{ $rid }}" data-cat="{{ $cid }}" min="0" step="0.01"></td>
                                <td><input type="number" class="form-control form-control-sm cp-lim-max" data-region="{{ $rid }}" data-cat="{{ $cid }}" min="0" step="0.01"></td></tr>
                        @endforeach
                    @endforeach
                    </tbody>
                </table>
                <div class="form-text text-muted">{{ trans('lang.cp_parcel_limits_help') }}</div>
            </div>
        </div>
    </div>
</div>
<script>
    var cpRulesDefaults = @json(App\Helpers\Carpool::defaultSettings());
    /* Puts a section's carpoolSettings (or the defaults) in the fields. */
    function cpRulesFill(s) {
        s = (s && typeof s === 'object') ? s : {};
        var v = function (k) { return (s[k] !== undefined && s[k] !== null) ? s[k] : cpRulesDefaults[k]; };
        $('#cp_search_radius').val(v('searchRadiusKm'));
        $('#cp_price_variation').val(v('priceVariationPercent'));
        $('#cp_hours_between').val(v('hoursBetweenRides'));
        $('#cp_free_cancel').val(v('freeCancelHours'));
        $('#cp_publish_verify').prop('checked', v('publishNeedsVerification') === true);
        $('#cp_booking_verify').prop('checked', v('bookingNeedsVerification') === true);
        cpParcelFill(s.parcel);
    }
    var cpParcelDefaults = @json(App\Helpers\Carpool::defaultParcel());
    /* OF3 b: the parcel settings into the fields (the lists only where the page has them). */
    function cpParcelFill(p) {
        p = (p && typeof p === 'object') ? p : {};
        var v = function (k) { return (p[k] !== undefined && p[k] !== null) ? p[k] : cpParcelDefaults[k]; };
        $('#cp_parcel_on').prop('checked', v('enabled') === true);
        $('#cp_parcel_max').val(v('maxWeightKg'));
        $('#cp_parcel_comm_type').val(v('commissionType'));
        $('#cp_parcel_comm').val(v('commission'));
        if (typeof document === 'undefined') { return; }
        var cats = v('categoryIds') || [], units = v('units') || {}, limits = v('priceLimits') || {}, perKg = v('pricePerKg') || {};
        document.querySelectorAll('.cp-parcel-cat').forEach(function (c) { c.checked = cats.indexOf(c.value) !== -1; });
        document.querySelectorAll('.cp-unit').forEach(function (u) { var x = units[u.getAttribute('data-cat')] || {}; u.value = x.unit || 'kg'; });
        document.querySelectorAll('.cp-bagkg').forEach(function (b) { var x = units[b.getAttribute('data-cat')] || {}; b.value = (x.bagKg === undefined || x.bagKg === null) ? '' : x.bagKg; });
        document.querySelectorAll('.cp-lim-min, .cp-lim-max').forEach(function (i) {
            var rid = i.getAttribute('data-region'), cid = i.getAttribute('data-cat'), u = (units[cid] || {}).unit || 'kg';
            // a per-kg type shows the first pass's price per kg of its region until it gets its own limits
            var l = (limits[rid] || {})[cid] || (u === 'kg' ? (perKg[rid] || {}) : {}), x = i.classList.contains('cp-lim-min') ? l.min : l.max;
            i.value = (x === undefined || x === null) ? '' : x;
        });
        cpParcelRows();
    }
    /* Only the price rows of the ticked item types are shown (none ticked = all of them are allowed). */
    function cpParcelRows() {
        if (typeof document === 'undefined') { return; }
        var on = [];
        document.querySelectorAll('.cp-parcel-cat').forEach(function (c) { if (c.checked) { on.push(c.value); } });
        document.querySelectorAll('.cp-lim-row').forEach(function (r) { r.style.display = (!on.length || on.indexOf(r.getAttribute('data-cat')) !== -1) ? '' : 'none'; });
    }
    if (typeof document !== 'undefined' && document.addEventListener) {
        document.addEventListener('change', function (e) { if (e.target && e.target.classList && e.target.classList.contains('cp-parcel-cat')) { cpParcelRows(); } });
    }
    /* OF3 b: the fields as carpoolSettings.parcel, or null when a value is out of range. */
    function cpParcelRead() {
        var max = parseFloat($('#cp_parcel_max').val()), type = $('#cp_parcel_comm_type').val(), comm = parseFloat($('#cp_parcel_comm').val());
        if (!(max >= 0.5 && max <= 500) || (type !== 'percentage' && type !== 'fixed') || !(comm >= 0) || (type === 'percentage' && comm > 100)) {
            return null;
        }
        var out = { enabled: $('#cp_parcel_on').is(':checked'), maxWeightKg: max, commissionType: type, commission: comm, categoryIds: [], pricePerKg: {}, units: {}, priceLimits: {} };
        if (typeof document === 'undefined') { return out; }
        document.querySelectorAll('.cp-parcel-cat').forEach(function (c) { if (c.checked) { out.categoryIds.push(c.value); } });
        var bad = false;
        document.querySelectorAll('.cp-unit').forEach(function (u) {
            var cid = u.getAttribute('data-cat'), unit = ['kg', 'item', 'bag'].indexOf(u.value) !== -1 ? u.value : 'kg', bagKg = null;
            if (unit === 'bag') {
                var b = document.querySelector('.cp-bagkg[data-cat="' + cid + '"]'), n = b ? parseFloat(b.value) : NaN;
                if (!(n >= 1 && n <= 100)) { bad = true; } else { bagKg = n; }
            }
            out.units[cid] = { unit: unit, bagKg: bagKg };
        });
        document.querySelectorAll('.cp-lim-min').forEach(function (i) {
            var rid = i.getAttribute('data-region'), cid = i.getAttribute('data-cat');
            var mx = document.querySelector('.cp-lim-max[data-region="' + rid + '"][data-cat="' + cid + '"]');
            var a = i.value === '' ? null : parseFloat(i.value), b = (!mx || mx.value === '') ? null : parseFloat(mx.value);
            if ((a !== null && !(a >= 0)) || (b !== null && !(b >= 0)) || (a !== null && b !== null && a > b)) { bad = true; }
            if (a !== null || b !== null) { out.priceLimits[rid] = out.priceLimits[rid] || {}; out.priceLimits[rid][cid] = { min: a, max: b }; }
        });
        return bad ? null : out;
    }
    /* The fields as carpoolSettings, or null when a value is out of range. */
    function cpRulesRead() {
        var r = parseFloat($('#cp_search_radius').val()), p = parseFloat($('#cp_price_variation').val()), h = parseFloat($('#cp_hours_between').val()),
            c = parseFloat($('#cp_free_cancel').val());
        var parcel = cpParcelRead();
        if (!(r >= 1 && r <= 200) || !(p >= 0 && p <= 100) || Math.floor(p) !== p || !(h >= 0 && h <= 72) || !(c >= 0 && c <= 720) || Math.floor(c) !== c || !parcel) {
            return null;
        }
        return {
            searchRadiusKm: r, priceVariationPercent: p, hoursBetweenRides: h, freeCancelHours: c,
            publishNeedsVerification: $('#cp_publish_verify').is(':checked'),
            bookingNeedsVerification: $('#cp_booking_verify').is(':checked'),
            parcel: parcel
        };
    }
    $(function () { cpRulesFill({}); });
</script>
