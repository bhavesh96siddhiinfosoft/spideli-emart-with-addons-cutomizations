@extends('layouts.app')
{{-- F53 (client, 8 Dec 2026): Settings > App links. The Google Play and App Store pages of each Spideli app, used by the
     apps' "Rate the app" (the store of the phone) and "Share app" (the message and both links, with Copy), and the share
     message in 3 languages. One setting for every region:
     settings/appLinks = { apps: { customer|driver|store|provider: { playStore, appStore } }, shareMessage: { en, fr, ar }, updatedAt } --}}
@section('content')
    <div class="page-wrapper">
        <div class="row page-titles">
            <div class="col-md-5 align-self-center">
                <h3 class="text-themecolor">{{ trans('lang.app_links_title') }}</h3>
            </div>
            <div class="col-md-7 align-self-center">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
                    <li class="breadcrumb-item active">{{ trans('lang.app_links_title') }}</li>
                </ol>
            </div>
        </div>
        <div class="card-body">
            <div class="error_top app-links-error" style="display:none"></div>
            <div class="success_top app-links-saved" style="display:none"></div>
            <p class="text-dark-2">{{ trans('lang.app_links_help') }}</p>
            <div class="row vendor_payout_create">
                <div class="vendor_payout_create-inner">
                    <fieldset>
                        <legend>{{ trans('lang.app_links_stores') }}</legend>
                        <table class="table table-bordered mb-1">
                            <thead><tr><th style="width:16%">{{ trans('lang.app_links_app') }}</th><th>Google Play</th><th>App Store</th></tr></thead>
                            <tbody>
                            @foreach (['customer' => 'app_links_customer', 'driver' => 'app_links_driver', 'store' => 'app_links_store', 'provider' => 'app_links_provider'] as $app => $label)
                                <tr>
                                    <td><strong>{{ trans('lang.' . $label) }}</strong></td>
                                    <td><input type="url" class="form-control app-link" data-app="{{ $app }}" data-store="playStore" maxlength="300"
                                               placeholder="https://play.google.com/store/apps/details?id=..."></td>
                                    <td><input type="url" class="form-control app-link" data-app="{{ $app }}" data-store="appStore" maxlength="300"
                                               placeholder="https://apps.apple.com/app/id..."></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                        <div class="form-text text-muted">{{ trans('lang.app_links_stores_help') }}</div>
                    </fieldset>
                    <fieldset>
                        <legend>{{ trans('lang.app_links_share') }}</legend>
                        @foreach (['en' => 'English', 'fr' => 'Français', 'ar' => 'العربية'] as $l => $name)
                            <div class="form-group row width-100">
                                <label class="col-3 control-label" for="share_{{ $l }}">{{ $name }}</label>
                                <div class="col-9"><textarea class="form-control share-message" id="share_{{ $l }}" data-lang="{{ $l }}" rows="2" maxlength="300" {!! $l === 'ar' ? 'dir="rtl"' : '' !!}></textarea></div>
                            </div>
                        @endforeach
                        <div class="form-text text-muted">{{ trans('lang.app_links_share_help') }}</div>
                    </fieldset>
                    <div class="form-text text-muted pl-4 app-links-bound" style="display:none;">{{ trans('lang.app_links_region_bound') }}</div>
                </div>
            </div>
            <div class="form-group col-12 text-center">
                <button type="button" class="btn btn-primary" id="app_links_save"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
                <a href="{{ url('/dashboard') }}" class="btn btn-default"><i class="fa fa-undo"></i>{{ trans('lang.cancel') }}</a>
            </div>
        </div>
    </div>
@endsection
@section('scripts')
<script type="text/javascript">
    var database = firebase.firestore();
    var APP_LINKS_APPS = ['customer', 'driver', 'store', 'provider'];
    var APP_LINKS_DEFAULT_SHARE = {
        en: 'Check out Spideli, the ultimate all-in-one multi-vendor eBusiness platform.',
        fr: 'Découvrez Spideli, la plateforme eBusiness multi-vendeurs tout-en-un.',
        ar: 'اكتشف سبيديلي، منصة الأعمال الإلكترونية الشاملة متعددة البائعين.'
    };
    /* A store page: Google Play "https://play.google.com/store/apps/details?id=<package>", App Store
     * "https://apps.apple.com/<country?>/app/<name?>/id<number>". Empty = not set (the app then says the link is missing). */
    function appLinkProblem(store, url) {
        if (url === '') { return ''; }
        if (store === 'playStore') {
            return /^https:\/\/play\.google\.com\/store\/apps\/details\?(.+&)?id=[A-Za-z0-9_.]+(&.*)?$/.test(url) ? '' : 'play';
        }
        return /^https:\/\/apps\.apple\.com\/([a-z]{2}\/)?app\/([^\/?#]+\/)?id\d+([?#].*)?$/.test(url) ? '' : 'apple';
    }

    function appLinksLoad() {
        database.collection('settings').doc('appLinks').get().then(function (snap) {
            var d = snap.exists ? (snap.data() || {}) : {};
            var apps = d.apps || {};
            $('.app-link').each(function () {
                var a = apps[$(this).data('app')] || {};
                $(this).val(typeof a[$(this).data('store')] === 'string' ? a[$(this).data('store')] : '');
            });
            var msg = d.shareMessage || {};
            $('.share-message').each(function () {
                var l = $(this).data('lang');
                $(this).val(typeof msg[l] === 'string' && msg[l] !== '' ? msg[l] : APP_LINKS_DEFAULT_SHARE[l]);
            });
            if (typeof isRegionBound === 'function' && isRegionBound()) {
                $('.app-link, .share-message, #app_links_save').prop('disabled', true);
                $('.app-links-bound').show();
            }
        }).catch(function (e) {
            console.error('[app links]', e);
        });
    }

    $('#app_links_save').on('click', function () {
        $('.app-links-error, .app-links-saved').hide();
        $('.app-link').removeClass('is-invalid');
        if (typeof isRegionBound === 'function' && isRegionBound()) { return; }
        var apps = {}, bad = '';
        APP_LINKS_APPS.forEach(function (a) { apps[a] = { playStore: '', appStore: '' }; });
        $('.app-link').each(function () {
            var url = String($(this).val() || '').trim(), store = $(this).data('store');
            var p = appLinkProblem(store, url);
            if (p) { $(this).addClass('is-invalid'); bad = bad || p; }
            apps[$(this).data('app')][store] = url;
        });
        if (bad) {
            $('.app-links-error').html('').append($('<p>').text(bad === 'play' ? @json(trans('lang.app_links_play_error')) : @json(trans('lang.app_links_apple_error')))).show();
            window.scrollTo(0, 0);
            return;
        }
        var shareMessage = {};
        $('.share-message').each(function () { shareMessage[$(this).data('lang')] = String($(this).val() || '').trim() || APP_LINKS_DEFAULT_SHARE[$(this).data('lang')]; });
        var $btn = $(this).prop('disabled', true);
        database.collection('settings').doc('appLinks').set({
            apps: apps,
            shareMessage: shareMessage,
            updatedAt: firebase.firestore.FieldValue.serverTimestamp()
        }).then(function () {
            $('.app-links-saved').html('').append($('<p>').text(@json(trans('lang.app_links_saved')))).show();
            window.scrollTo(0, 0);
        }).catch(function (e) {
            console.error('[app links]', e);
            $('.app-links-error').html('').append($('<p>').text(@json(trans('lang.app_links_save_error')))).show();
        }).finally(function () {
            $btn.prop('disabled', false);
        });
    });

    $(document).ready(appLinksLoad);
</script>
@endsection
