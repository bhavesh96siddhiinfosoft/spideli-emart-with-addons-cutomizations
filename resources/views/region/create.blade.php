@extends('layouts.app')
@section('content')
<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">{{ trans('lang.region_plural') }}</h3>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
                <li class="breadcrumb-item"><a href="{!! route('region') !!}">{{ trans('lang.region_plural') }}</a></li>
                <li class="breadcrumb-item active">{{ trans('lang.region_create') }}</li>
            </ol>
        </div>
    </div>
    <div class="container-fluid">
        <div class="card">
            <div class="card-body">
                <div class="error_top" style="display:none"></div>
                <div class="row vendor_payout_create">
                    <div class="vendor_payout_create-inner">
                        <fieldset>
                            <legend><i class="mr-3 mdi mdi-earth"></i>{{ trans('lang.region_info') }}</legend>

                            <div class="form-group row width-50">
                                <label class="col-3 control-label">{{ trans('lang.region_name') }}<span class="required-field"></span></label>
                                <div class="col-7">
                                    <input type="text" class="form-control" id="name">
                                    <div class="form-text text-muted">{{ trans('lang.region_name_help') }}</div>
                                    <div id="error_name" class="err"></div>
                                </div>
                            </div>

                            <div class="form-group row width-50">
                                <label class="col-3 control-label">{{ trans('lang.region_code') }}<span class="required-field"></span></label>
                                <div class="col-7">
                                    <input type="text" class="form-control" id="code">
                                    <div class="form-text text-muted">{{ trans('lang.region_code_help') }}</div>
                                    <div id="error_code" class="err"></div>
                                </div>
                            </div>

                            <div class="form-group row width-50">
                                <label class="col-3 control-label">{{ trans('lang.region_country_code') }}<span class="required-field"></span></label>
                                <div class="col-7">
                                    <div id="phone-box" class="country-box position-relative">
                                        <?php
                                        $countries = file_get_contents(public_path('countriesdata.json'));
                                        $countries = json_decode($countries);
                                        $countries = (array) $countries;
                                        $newcountries = array();
                                        $newcountriesjs = array();
                                        foreach ($countries as $keycountry => $valuecountry) {
                                            $newcountries[$valuecountry->code] = $valuecountry;
                                            $newcountriesjs[$valuecountry->countryName] = $valuecountry->code;
                                        }
                                        ?>
                                        <select name="country" id="country" class="form-control">
                                            @foreach($newcountries as $code => $country)
                                                <option value="{{ $country->countryName }}" data-code="{{ $code }}" data-phonecode="+{{ $country->phoneCode }}">
                                                    {{ $country->countryName }} +({{ $country->phoneCode }})
                                                </option>
                                            @endforeach
                                        </select>
                                        <div class="form-text text-muted">{{ trans('lang.region_country_code_help') }}</div>
                                        <div id="error_country" class="err"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group row width-50">
                                <label class="col-3 control-label">{{ trans('lang.region_currency') }}</label>
                                <div class="col-7">
                                    <select class="form-control" id="currency_id">
                                        <option value="">{{ trans('lang.region_currency') }}</option>
                                    </select>
                                    <div class="form-text text-muted">{{ trans('lang.region_currency_help') }}</div>
                                </div>
                            </div>

                            <div class="form-group row width-50">
                                <label class="col-3 control-label">{{ trans('lang.parcel_sms_fee') }}</label>
                                <div class="col-7">
                                    <input type="number" step="any" min="0" class="form-control" id="parcel_sms_fee" placeholder="0">
                                    <div class="form-text text-muted">{{ trans('lang.parcel_sms_fee_help') }}</div>
                                </div>
                            </div>

                            <div class="form-group row width-100">
                                <label class="col-3 control-label">{{ trans('lang.region_zones') }}</label>
                                <div class="col-7">
                                    <select id="zone_ids" class="form-control chosen-select" multiple="multiple"></select>
                                    <div class="form-text text-muted">{{ trans('lang.region_zones_help') }}</div>
                                </div>
                            </div>

                            <div class="form-group row width-100">
                                <div class="form-check">
                                    <input type="checkbox" class="publish" id="publish" checked>
                                    <label class="col-3 control-label" for="publish">{{ trans('lang.status') }}</label>
                                </div>
                            </div>

                            <div class="form-group row width-100">
                                <div class="form-check">
                                    <input type="checkbox" class="finance_enabled" id="finance_enabled">
                                    <label class="col-3 control-label" for="finance_enabled">{{ trans('lang.region_finance') }}</label>
                                    <div class="form-text text-muted">{{ trans('lang.region_finance_help') }}</div>
                                </div>
                            </div>
                        </fieldset>

                        @include('region.partials.parcel_pricing')
                        @include('region.partials.traffic_pricing')
                        @include('region.partials.company_routes')
                    </div>
                </div>
                <div class="form-group col-12 text-center btm-btn">
                    <button type="button" class="btn btn-primary save-region-btn">
                        <i class="fa fa-save"></i> {{ trans('lang.save') }}
                    </button>
                    <a href="{!! route('region') !!}" class="btn btn-default">
                        <i class="fa fa-undo"></i>{{ trans('lang.cancel') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@include('region.partials.parcel_pricing_scripts')
@include('region.partials.traffic_pricing_scripts')
@include('region.partials.company_routes_scripts')
@include('region.partials.finance_seed')
<script type="text/javascript">
    var database = firebase.firestore();
    var regionId = database.collection('tmp').doc().id;

    var newcountriesjs = '<?php echo json_encode($newcountriesjs); ?>';
    var newcountriesjs = JSON.parse(newcountriesjs);

    function formatState(state) {
        if (!state.id) {
            return state.text;
        }
        var baseUrl = "<?php echo URL::to('/'); ?>/flags/120/";
        var $state = $(
            '<span><img src="' + baseUrl + '/' + newcountriesjs[state.element.value].toLowerCase() + '.png" class="img-flag" /> ' + state.text + '</span>'
        );
        return $state;
    }

    function formatState2(state) {
        if (!state.id) {
            return state.text;
        }
        var baseUrl = "<?php echo URL::to('/'); ?>/flags/120/"
        var $state = $(
            '<span><img class="img-flag" /> <span></span></span>'
        );
        $state.find("span").text(state.text);
        $state.find("img").attr("src", baseUrl + "/" + newcountriesjs[state.element.value].toLowerCase() + ".png");
        return $state;
    }

    $(document).ready(function () {
        /* A new region starts from the suggested values. The "not saved yet"
           note is for existing regions only - here nothing is saved yet. */
        fillRegionParcelPricing(null);
        fillRegionTrafficPricing(null);   // point 103
        $('#region_parcel_pricing_unsaved').hide();

        jQuery("#data-table_processing").show();

        jQuery("#country").select2({
            templateResult: formatState,
            templateSelection: formatState2,
            placeholder: "{{ trans('lang.region_country_code') }}",
            allowClear: true
        });
        $('#country').val(null).trigger('change');

        Promise.all([loadCurrencies(), loadZones()]).then(function () {
            jQuery("#data-table_processing").hide();
        });
    });

    async function loadCurrencies() {
        var snapshots = await database.collection('currencies').get();
        snapshots.docs.forEach(function (doc) {
            var currency = doc.data();
            $('#currency_id').append($('<option></option>').attr('value', currency.id)
                .attr('data-symbol', currency.symbol || '')
                .text(currency.name + ' (' + currency.symbol + ')'));
        });
    }

    /* Only zones that are not already claimed by another region can be picked,
     * so a zone never belongs to two regions at once. */
    async function loadZones() {
        var snapshots = await database.collection('zone').get();
        snapshots.docs.forEach(function (doc) {
            var zone = doc.data();

            $('#zone_ids').append($('<option></option>').attr('value', zone.id).text(zone.name));
        });
        $('#zone_ids').show().chosen({
            "placeholder_text": "{{ trans('lang.region_zones') }}"
        });
        $('#zone_ids').trigger('chosen:updated');
    }

    $('.save-region-btn').click(async function () {
        $('.err').html('');
        var name = $('#name').val().trim();
        var code = $('#code').val().trim().toUpperCase();
        var countryName = $('#country').val();
        var countryCode = $('#country').find(':selected').data('code');
        var currencyId = $('#currency_id').val();
        var zoneIds = $('#zone_ids').val() || [];
        var publish = $('#publish').is(':checked');
        var financeEnabled = $('#finance_enabled').is(':checked');

        if (name === '') {
            $('#error_name').html("{{ trans('lang.region_name_error') }}");
            return false;
        }
        if (code === '') {
            $('#error_code').html("{{ trans('lang.region_code_error') }}");
            return false;
        }
        if (!countryName || !countryCode) {
            $('#error_country').html("{{ trans('lang.region_country_code_error') }}");
            return false;
        }

        /* Point 41: the parcel pricing defaults. null means a value is wrong
           and the error is already shown beside it. */
        var parcelPricing = regionParcelPricingForSave();
        if (parcelPricing === null) {
            return false;
        }
        /* Point 103: null means a value is wrong; the error is shown under the section. */
        var trafficPricing = regionTrafficPricingForSave();
        if (trafficPricing === null) {
            return false;
        }
        /* Carpool OF3 c: null means the commission is wrong; the error is shown under it. */
        var companyRoutes = regionCompanyRoutesForSave();
        if (companyRoutes === null) {
            return false;
        }

        jQuery("#overlay").show();

        var duplicate = await database.collection('regions').where('code', '==', code).get();
        if (duplicate.docs.length > 0) {
            jQuery("#overlay").hide();
            $('#error_code').html("{{ trans('lang.region_code_duplicate_error') }}");
            return false;
        }

        var parcelSmsFee = parseFloat($('#parcel_sms_fee').val());
        if (isNaN(parcelSmsFee) || parcelSmsFee < 0) {
            parcelSmsFee = 0;
        }

        await database.collection('regions').doc(regionId).set({
            'id': regionId,
            'name': name,
            'code': code,
            'countryCode': countryCode,
            'countryName': countryName,
            'currencyId': currencyId || '',
            'parcelSmsFee': parcelSmsFee,
            'parcelPricing': parcelPricing,
            'trafficPricing': trafficPricing,
            'companyRoutes': companyRoutes,
            'zoneIds': zoneIds,
            'publish': publish,
            'financeEnabled': financeEnabled,
            'createdAt': firebase.firestore.FieldValue.serverTimestamp()
        });

        await setZoneRegions(zoneIds, regionId, []);

        if (financeEnabled) {
            await financeSeedRegion(regionId);
        }

        window.location.href = '{{ route('region') }}';
    });

    /* Attaching a zone ADDS this region to it. A zone may serve several regions
     * at once, so another region holding it is not a conflict.
     *
     * `regionIds` is the truth; `regionId` is kept in step as the first entry
     * for anything still reading the old single-value field. Read, modify,
     * write rather than arrayUnion, because `regionId` has to be recomputed
     * from the result anyway. */
    async function setZoneRegions(zoneIds, attachedRegionId, detachedZoneIds) {
        var writes = [];

        (detachedZoneIds || []).forEach(function (zoneId) {
            writes.push(updateZoneRegions(zoneId, attachedRegionId, false));
        });
        zoneIds.forEach(function (zoneId) {
            writes.push(updateZoneRegions(zoneId, attachedRegionId, true));
        });

        await Promise.all(writes);
    }

    async function updateZoneRegions(zoneId, targetRegionId, attach) {
        var doc = await database.collection('zone').doc(zoneId).get();

        if (!doc.exists) {
            return;
        }

        var regionIds = zoneRegionIds(doc.data()).filter(function (id) {
            return id !== targetRegionId;
        });

        if (attach) {
            regionIds.push(targetRegionId);
        }

        return database.collection('zone').doc(zoneId).update({
            'regionIds': regionIds,
            'regionId': regionIds.length ? regionIds[0] : ''
        });
    }
</script>
@endsection
