@extends('layouts.app')

@section('content')
{{-- F78 (client point 79, 1 Jan 2027): Wave (docs.wave.com/business), settings/wave_settings, like the #92 gateways.
     Checkout API: POST https://api.wave.com/v1/checkout/sessions (Authorization: Bearer <API key>), the customer opens
     wave_launch_url; the result comes by webhook (Wave-Signature: t=..,v1=.. = HMAC-SHA256(webhook secret, t + raw body))
     and is confirmed with GET /v1/checkout/sessions/:id. Payout API (withdrawals): POST /v1/payout with an
     Idempotency-Key. Amounts are whole XOF. Wave has no sandbox: tests are small real payments. The payer and the payout
     recipient must be in the Wave account's country. Keys are saved in the settings document, like the other gateways. --}}
@php
    $webBase = preg_replace('#/admin/?$#', '', rtrim(url('/'), '/'));
    $countries = ['SN' => ['Sénégal', '+221'], 'CI' => ["Côte d'Ivoire", '+225'], 'ML' => ['Mali', '+223'], 'BF' => ['Burkina Faso', '+226']];
@endphp
<div class="page-wrapper">
    <div class="card">
        <div class="payment-top-tab mt-3 mb-3">
            @include('settings.app.partials.payment_tabs', ['activeTab' => 'wave'])
        </div>

        <div class="card-body">
            <div class="error_top alert alert-danger" style="display:none"></div>
            <div class="row vendor_payout_create">
                <div class="vendor_payout_create-inner">
                    <fieldset>
                        <legend>{{ trans('lang.wave') }}</legend>

                        <div class="form-check width-100">
                            <input type="checkbox" id="enable_wave">
                            <label class="col-3 control-label" for="enable_wave">{{ trans('lang.wave_enable') }}</label>
                            <div class="form-text text-muted">{{ trans('lang.wave_no_sandbox_help') }}</div>
                        </div>

                        <div class="form-group row width-100">
                            <label class="col-3 control-label">{{ trans('lang.wave_api_key') }}</label>
                            <div class="col-7">
                                <input type="password" class="form-control" id="wave_api_key" autocomplete="new-password">
                                <div class="form-text text-muted">{{ trans('lang.wave_api_key_help') }}</div>
                            </div>
                        </div>
                        <div class="form-group row width-100">
                            <label class="col-3 control-label">{{ trans('lang.wave_signing_secret') }}</label>
                            <div class="col-7">
                                <input type="password" class="form-control" id="wave_signing_secret" autocomplete="new-password">
                                <div class="form-text text-muted">{{ trans('lang.wave_signing_secret_help') }}</div>
                            </div>
                        </div>
                        <div class="form-group row width-100">
                            <label class="col-3 control-label">{{ trans('lang.wave_webhook_secret') }}</label>
                            <div class="col-7">
                                <input type="password" class="form-control" id="wave_webhook_secret" autocomplete="new-password">
                                <div class="form-text text-muted">{{ trans('lang.wave_webhook_secret_help') }}</div>
                            </div>
                        </div>
                        <div class="form-group row width-100">
                            <label class="col-3 control-label">{{ trans('lang.wave_country') }}</label>
                            <div class="col-7">
                                <select class="form-control" id="wave_country">
                                    @foreach ($countries as $code => [$name, $prefix])
                                        <option value="{{ $code }}" data-prefix="{{ $prefix }}">{{ $name }} ({{ $prefix }})</option>
                                    @endforeach
                                </select>
                                <div class="form-text text-muted">{{ trans('lang.wave_country_help') }}</div>
                            </div>
                        </div>
                        <div class="form-group row width-100">
                            <label class="col-3 control-label">{{ trans('lang.mycoolpay_currency') }}</label>
                            <div class="col-7">
                                <input type="text" class="form-control" value="XOF" readonly>
                                <div class="form-text text-muted">{{ trans('lang.wave_currency_help') }}</div>
                            </div>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>{{ trans('lang.wave_webhook_title') }}</legend>
                        <div class="form-group row width-100">
                            <div class="col-12 form-text text-muted mb-2">{{ trans('lang.wave_webhook_url_help') }}</div>
                        </div>
                        <div class="form-group row width-100">
                            <label class="col-3 control-label">{{ trans('lang.mycoolpay_callback_url') }}</label>
                            <div class="col-7">
                                <input type="text" class="form-control" id="wave_webhook_url" value="{{ $webBase }}/wave/webhook" readonly onclick="this.select()">
                            </div>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>{{ trans('lang.withdraw_setting') }}</legend>
                        <div class="form-check width-100">
                            <input type="checkbox" id="wave_withdraw">
                            <label class="col-3 control-label" for="wave_withdraw">{{ trans('lang.gw_withdraw_enable') }}</label>
                            <div class="form-text text-muted">{{ trans('lang.wave_withdraw_help') }}</div>
                        </div>
                    </fieldset>
                </div>
            </div>
        </div>

        @include('settings.app.partials.region_assignment')

        <div class="form-group col-12 text-center btm-btn" style="margin-bottom:inherit;">
            <button type="button" class="btn btn-primary edit-setting-btn"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
            <a href="{{ url('/dashboard') }}" class="btn btn-default"><i class="fa fa-undo"></i>{{ trans('lang.cancel') }}</a>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script type="text/javascript">
    var database = firebase.firestore();
    var ref = database.collection('settings').doc('wave_settings');
    var webBase = {!! json_encode($webBase) !!};
    var regionCurrencies = {!! json_encode((object)($regionCurrencies ?? [])) !!};

    function showError(msg) {
        $('.error_top').text(msg).show();
        window.scrollTo(0, 0);
    }

    /* F78: the checks of the Wave page, kept in one function (tests run it). Returns '' or the message to show. */
    function waveFormProblem(f, regionIds) {
        if (f.enable && (f.apiKey === '' || f.webhookSecret === '')) {
            return {!! json_encode(trans('lang.wave_keys_required')) !!};
        }
        if (f.apiKey !== '' && !/^wave_/.test(f.apiKey)) {
            return {!! json_encode(trans('lang.wave_api_key_invalid')) !!};
        }
        if (f.signingSecret !== '' && !/^wave_[a-z]{2,4}_AKS_/.test(f.signingSecret)) {
            return {!! json_encode(trans('lang.wave_signing_secret_invalid')) !!};
        }
        if (f.webhookSecret !== '' && !/^wave_[a-z]{2,4}_WHS_/.test(f.webhookSecret)) {
            return {!! json_encode(trans('lang.wave_webhook_secret_invalid')) !!};
        }
        /* Wave keys carry the account's country (wave_sn_..., wave_ci_...): it must be the country chosen here, or every
         * payer and payout would be refused. */
        var country = String(f.country || '').toLowerCase();
        var mismatch = [f.apiKey, f.signingSecret, f.webhookSecret].map(function (k) {
            var m = /^wave_([a-z]{2})_/.exec(k || '');
            return m ? m[1] : '';
        }).filter(function (c) { return c !== '' && c !== country; });
        if (mismatch.length) {
            return {!! json_encode(trans('lang.wave_key_country')) !!}.replace(':key', mismatch[0].toUpperCase()).replace(':country', country.toUpperCase());
        }
        var wrong = (regionIds || []).filter(function (id) {
            var r = regionCurrencies[id];
            return r && r.currency !== '' && r.currency !== 'XOF';
        }).map(function (id) { return regionCurrencies[id].name + ' (' + regionCurrencies[id].currency + ')'; });
        if (wrong.length) {
            return {!! json_encode(trans('lang.wave_region_currency')) !!}.replace(':regions', wrong.join(', '));
        }
        return '';
    }

    $(document).ready(function () {
        jQuery("#data-table_processing").show();
        ref.get().then(async function (snap) {
            var p = snap.exists ? snap.data() : null;
            await loadRegionAssignment(p);
            if (p) {
                $('#enable_wave').prop('checked', p.isEnabled === true || p.enable === true);
                $('#wave_api_key').val(p.apiKey || '');
                $('#wave_signing_secret').val(p.signingSecret || '');
                $('#wave_webhook_secret').val(p.webhookSecret || '');
                if (p.country) {
                    $('#wave_country').val(p.country);
                }
                $('#wave_withdraw').prop('checked', p.isWithdrawEnabled === true);
            }
            jQuery("#data-table_processing").hide();
        }).catch(function (e) {
            jQuery("#data-table_processing").hide();
            showError(e.message || String(e));
        });

        $('.edit-setting-btn').click(async function () {
            $('.error_top').hide();
            var f = {
                enable: $('#enable_wave').is(':checked'),
                apiKey: $.trim($('#wave_api_key').val()),
                signingSecret: $.trim($('#wave_signing_secret').val()),
                webhookSecret: $.trim($('#wave_webhook_secret').val()),
                country: $('#wave_country').val(),
                withdraw: $('#wave_withdraw').is(':checked')
            };
            var problem = waveFormProblem(f, getRegionAssignment());
            if (problem) {
                showError(problem);
                return;
            }
            jQuery("#data-table_processing").show();
            try {
                await ref.set({
                    gateway: 'wave',
                    name: 'Wave',
                    currency: 'XOF',
                    country: f.country,
                    phonePrefix: $('#wave_country option:selected').data('prefix') || '',
                    isEnabled: f.enable,
                    enable: f.enable,
                    apiKey: f.apiKey,
                    signingSecret: f.signingSecret,
                    webhookSecret: f.webhookSecret,
                    isWithdrawEnabled: f.withdraw,
                    regionIds: getRegionAssignment(),
                    webhookUrl: webBase + '/wave/webhook',
                    updatedAt: firebase.firestore.FieldValue.serverTimestamp()
                }, {merge: true});
                window.location.href = {!! json_encode(url('settings/payment/wave')) !!};
            } catch (e) {
                jQuery("#data-table_processing").hide();
                showError({!! json_encode(trans('lang.mycoolpay_save_error')) !!} + ' ' + (e && e.message ? e.message : String(e)));
            }
        });
    });
</script>
@endsection
