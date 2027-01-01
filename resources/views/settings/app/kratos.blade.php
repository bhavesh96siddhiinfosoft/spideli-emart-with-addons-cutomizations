@extends('layouts.app')

@section('content')
{{-- F78 (client point 79, 1 Jan 2027): Kratos Pay (kratospay.com/en/developers/docs), settings/kratos_settings, like the #92
     gateways. POST {base}/transactions (Authorization: Bearer sk_test_/sk_live_..., X-Application-ID), type collection /
     disbursement, provider mastercard (cards: Mastercard and Visa, hosted checkout_url), orange_money_cm, mtn_momo_cm;
     the result comes by webhook (X-Signature = HMAC-SHA256(webhook secret, X-Timestamp + "." + raw body)) and is confirmed
     with GET /transactions/{uuid}. Test server: dev-aggregator-api.kratospay.com (sk_test_ keys, no real money);
     production: api.kratospay.com (sk_live_). Cameroon, XAF. Keys are saved in the settings document. --}}
@php
    $webBase = preg_replace('#/admin/?$#', '', rtrim(url('/'), '/'));
    $providers = ['mastercard' => trans('lang.kratos_provider_card'), 'orange_money_cm' => 'Orange Money Cameroun', 'mtn_momo_cm' => 'MTN Mobile Money Cameroun'];
@endphp
<div class="page-wrapper">
    <div class="card">
        <div class="payment-top-tab mt-3 mb-3">
            @include('settings.app.partials.payment_tabs', ['activeTab' => 'kratos'])
        </div>

        <div class="card-body">
            <div class="error_top alert alert-danger" style="display:none"></div>
            <div class="row vendor_payout_create">
                <div class="vendor_payout_create-inner">
                    <fieldset>
                        <legend>{{ trans('lang.kratos') }}</legend>

                        <div class="form-check width-100">
                            <input type="checkbox" id="enable_kratos">
                            <label class="col-3 control-label" for="enable_kratos">{{ trans('lang.kratos_enable') }}</label>
                        </div>
                        <div class="form-check width-100">
                            <input type="checkbox" id="kratos_sandbox">
                            <label class="col-3 control-label" for="kratos_sandbox">{{ trans('lang.app_setting_enable_sandbox_mode') }}</label>
                            <div class="form-text text-muted">{{ trans('lang.kratos_sandbox_help') }}</div>
                        </div>

                        <div class="form-group row width-100">
                            <label class="col-3 control-label">{{ trans('lang.kratos_api_key') }}</label>
                            <div class="col-7">
                                <input type="password" class="form-control" id="kratos_api_key" autocomplete="new-password">
                                <div class="form-text text-muted">{{ trans('lang.kratos_api_key_help') }}</div>
                            </div>
                        </div>
                        <div class="form-group row width-100">
                            <label class="col-3 control-label">{{ trans('lang.kratos_application_id') }}</label>
                            <div class="col-7">
                                <input type="text" class="form-control" id="kratos_application_id" autocomplete="off">
                                <div class="form-text text-muted">{{ trans('lang.kratos_application_id_help') }}</div>
                            </div>
                        </div>
                        <div class="form-group row width-100">
                            <label class="col-3 control-label">{{ trans('lang.kratos_webhook_secret') }}</label>
                            <div class="col-7">
                                <input type="password" class="form-control" id="kratos_webhook_secret" autocomplete="new-password">
                                <div class="form-text text-muted">{{ trans('lang.kratos_webhook_secret_help') }}</div>
                            </div>
                        </div>
                        <div class="form-group row width-100">
                            <label class="col-3 control-label">{{ trans('lang.kratos_providers') }}</label>
                            <div class="col-7">
                                @foreach ($providers as $key => $label)
                                    <div class="form-check">
                                        <input type="checkbox" class="kratos-provider" id="kratos_p_{{ $key }}" value="{{ $key }}" checked>
                                        <label for="kratos_p_{{ $key }}">{{ $label }}</label>
                                    </div>
                                @endforeach
                                <div class="form-text text-muted">{{ trans('lang.kratos_providers_help') }}</div>
                            </div>
                        </div>
                        <div class="form-group row width-100">
                            <label class="col-3 control-label">{{ trans('lang.mycoolpay_currency') }}</label>
                            <div class="col-7">
                                <input type="text" class="form-control" value="XAF" readonly>
                                <div class="form-text text-muted">{{ trans('lang.kratos_currency_help') }}</div>
                            </div>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>{{ trans('lang.kratos_webhook_title') }}</legend>
                        <div class="form-group row width-100">
                            <div class="col-12 form-text text-muted mb-2">{{ trans('lang.kratos_webhook_url_help') }}</div>
                        </div>
                        <div class="form-group row width-100">
                            <label class="col-3 control-label">{{ trans('lang.mycoolpay_callback_url') }}</label>
                            <div class="col-7">
                                <input type="text" class="form-control" id="kratos_webhook_url" value="{{ $webBase }}/kratos/webhook" readonly onclick="this.select()">
                            </div>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>{{ trans('lang.withdraw_setting') }}</legend>
                        <div class="form-check width-100">
                            <input type="checkbox" id="kratos_withdraw">
                            <label class="col-3 control-label" for="kratos_withdraw">{{ trans('lang.gw_withdraw_enable') }}</label>
                            <div class="form-text text-muted">{{ trans('lang.kratos_withdraw_help') }}</div>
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
    var ref = database.collection('settings').doc('kratos_settings');
    var webBase = {!! json_encode($webBase) !!};
    var regionCurrencies = {!! json_encode((object)($regionCurrencies ?? [])) !!};

    function showError(msg) {
        $('.error_top').text(msg).show();
        window.scrollTo(0, 0);
    }

    /* F78: the checks of the Kratos Pay page, kept in one function (tests run it). Returns '' or the message to show. */
    function kratosFormProblem(f, regionIds) {
        if (f.enable && (f.apiKey === '' || f.applicationId === '' || f.webhookSecret === '')) {
            return {!! json_encode(trans('lang.kratos_keys_required')) !!};
        }
        // Kratos refuses a key of the other environment: sk_test_ on its test server, sk_live_ in production.
        if (f.apiKey !== '' && ((f.sandbox && !/^sk_test_/.test(f.apiKey)) || (!f.sandbox && !/^sk_live_/.test(f.apiKey)))) {
            return f.sandbox ? {!! json_encode(trans('lang.kratos_key_not_test')) !!} : {!! json_encode(trans('lang.kratos_key_not_live')) !!};
        }
        if (f.applicationId !== '' && !/^[A-Za-z0-9_-]{1,64}$/.test(f.applicationId)) {
            return {!! json_encode(trans('lang.kratos_application_id_invalid')) !!};
        }
        if (f.enable && !f.providers.length) {
            return {!! json_encode(trans('lang.kratos_providers_required')) !!};
        }
        var wrong = (regionIds || []).filter(function (id) {
            var r = regionCurrencies[id];
            return r && r.currency !== '' && r.currency !== 'XAF';
        }).map(function (id) { return regionCurrencies[id].name + ' (' + regionCurrencies[id].currency + ')'; });
        if (wrong.length) {
            return {!! json_encode(trans('lang.kratos_region_currency')) !!}.replace(':regions', wrong.join(', '));
        }
        return '';
    }

    $(document).ready(function () {
        jQuery("#data-table_processing").show();
        ref.get().then(async function (snap) {
            var p = snap.exists ? snap.data() : null;
            await loadRegionAssignment(p);
            if (p) {
                $('#enable_kratos').prop('checked', p.isEnabled === true || p.enable === true);
                $('#kratos_sandbox').prop('checked', p.isSandbox === true);
                $('#kratos_api_key').val(p.apiKey || '');
                $('#kratos_application_id').val(p.applicationId || '');
                $('#kratos_webhook_secret').val(p.webhookSecret || '');
                if (Array.isArray(p.providers)) {
                    $('.kratos-provider').each(function () { $(this).prop('checked', p.providers.indexOf(this.value) !== -1); });
                }
                $('#kratos_withdraw').prop('checked', p.isWithdrawEnabled === true);
            }
            jQuery("#data-table_processing").hide();
        }).catch(function (e) {
            jQuery("#data-table_processing").hide();
            showError(e.message || String(e));
        });

        $('.edit-setting-btn').click(async function () {
            $('.error_top').hide();
            var f = {
                enable: $('#enable_kratos').is(':checked'),
                sandbox: $('#kratos_sandbox').is(':checked'),
                apiKey: $.trim($('#kratos_api_key').val()),
                applicationId: $.trim($('#kratos_application_id').val()),
                webhookSecret: $.trim($('#kratos_webhook_secret').val()),
                providers: $('.kratos-provider:checked').map(function () { return this.value; }).get(),
                withdraw: $('#kratos_withdraw').is(':checked')
            };
            var problem = kratosFormProblem(f, getRegionAssignment());
            if (problem) {
                showError(problem);
                return;
            }
            jQuery("#data-table_processing").show();
            try {
                await ref.set({
                    gateway: 'kratos',
                    name: 'Kratos Pay',
                    currency: 'XAF',
                    countryCode: 'CM',
                    isEnabled: f.enable,
                    enable: f.enable,
                    isSandbox: f.sandbox,
                    apiBase: f.sandbox ? 'https://dev-aggregator-api.kratospay.com/api/v1' : 'https://api.kratospay.com/api/v1',
                    apiKey: f.apiKey,
                    applicationId: f.applicationId,
                    webhookSecret: f.webhookSecret,
                    providers: f.providers,
                    isWithdrawEnabled: f.withdraw,
                    regionIds: getRegionAssignment(),
                    webhookUrl: webBase + '/kratos/webhook',
                    updatedAt: firebase.firestore.FieldValue.serverTimestamp()
                }, {merge: true});
                window.location.href = {!! json_encode(url('settings/payment/kratos')) !!};
            } catch (e) {
                jQuery("#data-table_processing").hide();
                showError({!! json_encode(trans('lang.mycoolpay_save_error')) !!} + ' ' + (e && e.message ? e.message : String(e)));
            }
        });
    });
</script>
@endsection
