@extends('layouts.app')
{{-- Travel T18 (client's answers 22 Dec): WhatsApp messages (the travel ticket) through Meta's WhatsApp Cloud API. Saved in
     settings/whatsapp_settings like the other gateways; blank and off until the client sends the keys. Meta asks for an approved
     message template for messages a business starts: its name and language go here. Same permission as the SMS gateway. --}}
@section('content')
    <div class="page-wrapper">
        <div class="row page-titles">
            <div class="col-md-5 align-self-center">
                <h3 class="text-themecolor">{{ trans('lang.wa_settings') }}</h3>
            </div>
            <div class="col-md-7 align-self-center">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
                    <li class="breadcrumb-item active">{{ trans('lang.wa_settings') }}</li>
                </ol>
            </div>
        </div>
        <div class="card-body">
            <div class="alert alert-info">{{ trans('lang.wa_intro') }}</div>
            <div class="error_top" style="display:none"></div>
            <div class="success_top" style="display:none"></div>
            <div class="row vendor_payout_create">
                <div class="vendor_payout_create-inner">
                    <fieldset>
                        <legend><i class="mr-3 mdi mdi-whatsapp"></i>{{ trans('lang.wa_settings') }}</legend>
                        <div class="form-group row width-100">
                            <div class="form-check width-100">
                                <input type="checkbox" id="wa_enabled">
                                <label class="control-label" for="wa_enabled">{{ trans('lang.wa_enable') }}</label>
                            </div>
                            <div class="form-text text-muted pl-4">{{ trans('lang.wa_enable_help') }}</div>
                        </div>
                        <div class="form-group row width-100">
                            <label class="col-4 control-label" for="wa_phone_id">{{ trans('lang.wa_phone_number_id') }}</label>
                            <div class="col-7"><input type="text" class="form-control" id="wa_phone_id" maxlength="40">
                                <div class="form-text text-muted">{{ trans('lang.wa_phone_number_id_help') }}</div><div id="error_wa_phone_id" class="err"></div></div>
                        </div>
                        <div class="form-group row width-100">
                            <label class="col-4 control-label" for="wa_token">{{ trans('lang.wa_access_token') }}</label>
                            <div class="col-7"><input type="password" class="form-control" id="wa_token" autocomplete="new-password">
                                <div class="form-text text-muted">{{ trans('lang.wa_access_token_help') }}</div><div id="error_wa_token" class="err"></div></div>
                        </div>
                        <div class="form-group row width-100">
                            <label class="col-4 control-label" for="wa_template">{{ trans('lang.wa_template_name') }}</label>
                            <div class="col-7"><input type="text" class="form-control" id="wa_template" maxlength="512">
                                <div class="form-text text-muted">{{ trans('lang.wa_template_name_help') }}</div><div id="error_wa_template" class="err"></div></div>
                        </div>
                        <div class="form-group row width-100">
                            <label class="col-4 control-label" for="wa_language">{{ trans('lang.wa_template_language') }}</label>
                            <div class="col-7"><input type="text" class="form-control" id="wa_language" maxlength="10" placeholder="en">
                                <div class="form-text text-muted">{{ trans('lang.wa_template_language_help') }}</div></div>
                        </div>
                        <div class="form-group row width-100">
                            <label class="col-4 control-label" for="wa_version">{{ trans('lang.wa_api_version') }}</label>
                            <div class="col-7"><input type="text" class="form-control" id="wa_version" maxlength="10" placeholder="v21.0">
                                <div class="form-text text-muted">{{ trans('lang.wa_api_version_help') }}</div></div>
                        </div>
                    </fieldset>
                </div>
            </div>
        </div>
        <div class="form-group col-12 text-center btm-btn">
            <button type="button" class="btn btn-primary save-wa-btn"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
            <a href="{{ url('/dashboard') }}" class="btn btn-default"><i class="fa fa-undo"></i>{{ trans('lang.cancel') }}</a>
        </div>
    </div>
@endsection
@section('scripts')
    <script>
        var waRef = firebase.firestore().collection('settings').doc('whatsapp_settings');
        $(document).ready(function () {
            jQuery('#overlay').show();
            waRef.get().then(function (doc) {
                var d = doc.exists ? doc.data() : {};
                $('#wa_enabled').prop('checked', d.isEnabled === true);
                $('#wa_phone_id').val(d.phoneNumberId || '');
                $('#wa_token').val(d.accessToken || '');
                $('#wa_template').val(d.templateName || '');
                $('#wa_language').val(d.templateLanguage || '');
                $('#wa_version').val(d.apiVersion || '');
            }).finally(function () { jQuery('#overlay').hide(); });
        });
        $('.save-wa-btn').click(function () {
            $('.err').html('');
            $('.error_top').hide().html('');
            $('.success_top').hide().html('');
            var on = $('#wa_enabled').is(':checked'), phoneId = $('#wa_phone_id').val().trim(), token = $('#wa_token').val().trim(), tpl = $('#wa_template').val().trim();
            /* Checked only when switched on, so the keys can stay blank while WhatsApp is off (T18). */
            var bad = false;
            if (on && !/^[0-9]{5,40}$/.test(phoneId)) { $('#error_wa_phone_id').html({!! json_encode(trans('lang.wa_phone_number_id_error')) !!}); bad = true; }
            if (on && token === '') { $('#error_wa_token').html({!! json_encode(trans('lang.wa_access_token_error')) !!}); bad = true; }
            if (on && !/^[a-z0-9_]{1,512}$/.test(tpl)) { $('#error_wa_template').html({!! json_encode(trans('lang.wa_template_name_error')) !!}); bad = true; }
            if (bad) { window.scrollTo(0, 0); return false; }
            jQuery('#overlay').show();
            waRef.set({
                isEnabled: on, phoneNumberId: phoneId, accessToken: token, templateName: tpl,
                templateLanguage: $('#wa_language').val().trim() || 'en', apiVersion: $('#wa_version').val().trim() || 'v21.0',
                updatedAt: firebase.firestore.FieldValue.serverTimestamp()
            }, { merge: true }).then(function () {
                $('.success_top').show().html('<p>' + {!! json_encode(trans('lang.wa_saved')) !!} + '</p>');
            }).catch(function (e) {
                $('.error_top').show().html('<p>' + $('<div>').text(e.message).html() + '</p>');
            }).finally(function () { jQuery('#overlay').hide(); window.scrollTo(0, 0); });
        });
    </script>
@endsection
