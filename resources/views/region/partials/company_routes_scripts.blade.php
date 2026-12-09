{{-- Carpool OF3 c: fill / read regions/{id}.companyRoutes (see region.partials.company_routes). --}}
<script>
    var CR_REGION_DEFAULTS = @json(App\Helpers\CompanyRoutes::defaultSettings());
    function fillRegionCompanyRoutes(v) {
        v = (v && typeof v === 'object' && !Array.isArray(v)) ? v : {};
        $('#cr_enabled').prop('checked', v.enabled === true);
        $('#cr_commission_type').val(v.commissionType === 'fixed' ? 'fixed' : 'percentage');
        $('#cr_commission').val(v.commission !== undefined && v.commission !== null ? v.commission : CR_REGION_DEFAULTS.commission);
    }
    /* null when the commission is wrong (the error is shown under it). */
    function regionCompanyRoutesForSave() {
        var type = $('#cr_commission_type').val() === 'fixed' ? 'fixed' : 'percentage';
        var c = parseFloat($('#cr_commission').val());
        $('#error_cr_commission').html('');
        if (!(c >= 0) || (type === 'percentage' && c > 100)) {
            $('#error_cr_commission').html({!! json_encode(trans('lang.cr_commission_error')) !!});
            return null;
        }
        return { enabled: $('#cr_enabled').is(':checked'), commissionType: type, commission: c };
    }
    $(function () { fillRegionCompanyRoutes(null); });
</script>
