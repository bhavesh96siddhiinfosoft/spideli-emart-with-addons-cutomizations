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
    }
    /* The fields as carpoolSettings, or null when a value is out of range. */
    function cpRulesRead() {
        var r = parseFloat($('#cp_search_radius').val()), p = parseFloat($('#cp_price_variation').val()), h = parseFloat($('#cp_hours_between').val()),
            c = parseFloat($('#cp_free_cancel').val());
        if (!(r >= 1 && r <= 200) || !(p >= 0 && p <= 100) || Math.floor(p) !== p || !(h >= 0 && h <= 72) || !(c >= 0 && c <= 720) || Math.floor(c) !== c) {
            return null;
        }
        return {
            searchRadiusKm: r, priceVariationPercent: p, hoursBetweenRides: h, freeCancelHours: c,
            publishNeedsVerification: $('#cp_publish_verify').is(':checked'),
            bookingNeedsVerification: $('#cp_booking_verify').is(':checked')
        };
    }
    $(function () { cpRulesFill({}); });
</script>
