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
    {{-- F101 (client point 101): the suggested price only pre-fills the field; the driver may set any price above 0 --}}
    <div class="form-check width-100 mb-2">
        <input type="checkbox" class="form-check-inline" id="cp_price_free">
        <label class="col-7 control-label" for="cp_price_free">{{ trans('lang.cp_settings_price_free') }}</label>
        <div class="form-text text-muted pl-4">{{ trans('lang.cp_settings_price_free_help') }}</div>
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
    <div class="width-100 border-top pt-3" id="cp_parcel_div">
        <div class="form-group row width-100">
            <div class="col-12"><h5 class="mb-1">{{ trans('lang.cp_parcel_title') }}</h5><p class="text-muted small mb-0">{{ trans('lang.cp_parcel_help') }}</p></div>
        </div>
        <div class="form-check width-100 mb-2">
            <input type="checkbox" class="form-check-inline" id="cp_parcel_on">
            <label class="col-5 control-label" for="cp_parcel_on">{{ trans('lang.cp_parcel_on') }}</label>
        </div>
        <div class="form-group row width-100">
            <label class="col-4 control-label" for="cp_parcel_comm">{{ trans('lang.cp_parcel_commission') }}</label>
            {{-- like the other fields: one column with the type, the amount (shrinks to fit: min-width 0) and the help under them --}}
            <div class="col-7">
                <div class="d-flex" style="gap:8px">
                    <select class="form-control" id="cp_parcel_comm_type" style="flex:0 0 180px;max-width:180px"><option value="percentage">{{ trans('lang.cp_parcel_comm_percentage') }}</option><option value="fixed">{{ trans('lang.cp_parcel_comm_fixed') }}</option></select>
                    <input type="number" class="form-control" id="cp_parcel_comm" min="0" step="0.01" style="flex:1 1 0;min-width:0;width:auto">
                </div>
                <div class="form-text text-muted">{{ trans('lang.cp_parcel_commission_help') }}</div>
            </div>
        </div>
        {{-- the item types, their units and price limits: Carpool management > Parcel item types (user, 10 Dec) --}}
        <div class="form-group row width-100">
            <div class="col-11 form-text text-muted" id="cp_parcel_items_link">{{ trans('lang.cp_parcel_items_moved') }}
                <a href="{{ route('cp.items') }}">{{ trans('lang.cp_item_types') }}</a></div>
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
        $('#cp_price_free').prop('checked', v('priceIsSuggestion') === true);
        cpPriceFreeToggle();
        $('#cp_hours_between').val(v('hoursBetweenRides'));
        $('#cp_free_cancel').val(v('freeCancelHours'));
        $('#cp_publish_verify').prop('checked', v('publishNeedsVerification') === true);
        $('#cp_booking_verify').prop('checked', v('bookingNeedsVerification') === true);
        cpParcelFill(s.parcel);
    }
    /* F101: with "any price", the variation % no longer applies: greyed out (kept, for when the switch is turned off). */
    function cpPriceFreeToggle() {
        $('#cp_price_variation').prop('disabled', $('#cp_price_free').is(':checked'));
    }
    if (typeof document !== 'undefined' && document.addEventListener) {
        document.addEventListener('DOMContentLoaded', function () { $(document).on('change', '#cp_price_free', cpPriceFreeToggle); });
    }
    var cpParcelDefaults = @json(App\Helpers\Carpool::defaultParcel());
    /* OF3 b: the parcel settings into the fields (the lists only where the page has them). */
    function cpParcelFill(p) {
        p = (p && typeof p === 'object') ? p : {};
        var v = function (k) { return (p[k] !== undefined && p[k] !== null) ? p[k] : cpParcelDefaults[k]; };
        $('#cp_parcel_on').prop('checked', v('enabled') === true);
        $('#cp_parcel_comm_type').val(v('commissionType'));
        $('#cp_parcel_comm').val(v('commission'));
    }
    /* OF3 b: the fields as carpoolSettings.parcel, or null when a value is out of range. */
    function cpParcelRead() {
        var type = $('#cp_parcel_comm_type').val(), comm = parseFloat($('#cp_parcel_comm').val());
        if ((type !== 'percentage' && type !== 'fixed') || !(comm >= 0) || (type === 'percentage' && comm > 100)) {
            return null;
        }
        // the item types, their limits and the maximum weight per parcel now live in carpool_item_types (Carpool > Parcel item types)
        return { enabled: $('#cp_parcel_on').is(':checked'), commissionType: type, commission: comm };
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
            priceIsSuggestion: $('#cp_price_free').is(':checked'),   // F101
            publishNeedsVerification: $('#cp_publish_verify').is(':checked'),
            bookingNeedsVerification: $('#cp_booking_verify').is(':checked'),
            parcel: parcel
        };
    }
    // the defaults once the page is loaded: this partial sits in the content, BEFORE the layout loads jQuery, so "$(...)" here
    // would throw "$ is not defined" (DOMContentLoaded fires after the layout's scripts, jQuery included)
    if (typeof document !== 'undefined' && document.addEventListener) {
        document.addEventListener('DOMContentLoaded', function () { cpRulesFill({}); });
    }
</script>
