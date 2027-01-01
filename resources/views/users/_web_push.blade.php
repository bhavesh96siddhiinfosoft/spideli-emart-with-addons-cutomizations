{{-- F83: "Browser notifications" on My profile, in the same box as "Profile details": this browser's state, turn on /
     off, send a test. Which notices an admin gets follows their role (the menus they can open). --}}
@php
    $spWp = \App\Support\WebPush::settings();
    try {
        $spWpCount = $spWp['enabled'] ? count(\App\Support\WebPush::tokensOf('admin', [(string)$user->id])) : 0;
    } catch (\Throwable $e) {
        $spWpCount = 0;
    }
@endphp
<div class="card-body pt-0" id="browser-notifications">
    <div class="row vendor_payout_create">
        <div class="vendor_payout_create-inner">
            <fieldset>
                <legend>{{ trans('lang.wp_title') }}</legend>
                @if (!$spWp['enabled'])
                    <p class="text-muted mb-0">{{ trans('lang.wp_not_set_up') }}</p>
                @else
                    <div class="alert d-none" id="wpMsg"></div>
                    <div class="form-group row width-100 mb-2">
                        <label class="col-3 control-label">{{ trans('lang.wp_this_browser') }}</label>
                        <div class="col-9"><span class="badge badge-secondary p-2" id="wpState">…</span></div>
                    </div>
                    <div class="form-group row width-100 mb-2">
                        <label class="col-3 control-label">{{ trans('lang.wp_your_browsers') }}</label>
                        <div class="col-9"><span id="wpCount">{{ $spWpCount }}</span></div>
                    </div>
                    <div class="form-group row width-100">
                        <div class="col-12">
                            <p class="text-muted mb-3">{{ trans('lang.wp_profile_text') }}</p>
                            <button type="button" class="btn btn-primary d-none" id="wpOn"><i class="fa fa-bell"></i> {{ trans('lang.wp_turn_on') }}</button>
                            <button type="button" class="btn btn-default d-none" id="wpTest"><i class="fa fa-paper-plane"></i> {{ trans('lang.wp_send_test') }}</button>
                            <button type="button" class="btn btn-default d-none" id="wpSample"><i class="fa fa-desktop"></i> {{ trans('lang.wp_sample') }}</button>
                            <button type="button" class="btn btn-outline-danger d-none" id="wpOff">{{ trans('lang.wp_turn_off') }}</button>
                            <p class="text-muted small mt-3 mb-0">{{ trans('lang.wp_troubleshoot') }}</p>
                        </div>
                    </div>
                @endif
            </fieldset>
        </div>
    </div>
</div>
@if ($spWp['enabled'])
    <script>
        document.addEventListener('DOMContentLoaded', function () {   // after the layout's scripts (jQuery, SpideliPush)
            if (typeof SpideliPush === 'undefined' || typeof $ === 'undefined') { return; }
            var T = {
                on: @json(trans('lang.wp_state_on')), off: @json(trans('lang.wp_state_off')), denied: @json(trans('lang.wp_state_denied')),
                unsupported: @json(trans('lang.wp_state_unsupported')), failed: @json(trans('lang.wp_failed')), turnedOn: @json(trans('lang.wp_turned_on')),
                checking: @json(trans('lang.wp_state_checking'))
            };
            function msg(text, ok) {
                $('#wpMsg').removeClass('d-none alert-success alert-danger').addClass(ok ? 'alert-success' : 'alert-danger').text(text);
            }
            function show(on) {
                var st = SpideliPush.state();
                var label = st === 'unsupported' ? T.unsupported : (st === 'denied' ? T.denied : (on ? T.on : T.off));
                $('#wpState').text(label).removeClass('badge-secondary badge-success badge-danger')
                    .addClass(on ? 'badge-success' : (st === 'denied' || st === 'unsupported' ? 'badge-danger' : 'badge-secondary'));
                $('#wpOn').toggleClass('d-none', on || st === 'unsupported' || st === 'denied');
                $('#wpTest, #wpOff, #wpSample').toggleClass('d-none', !on);
            }
            function count(delta) { $('#wpCount').text(Math.max(0, parseInt($('#wpCount').text() || '0', 10) + delta)); }
            $('#wpOn').on('click', function () {
                var b = $(this).prop('disabled', true);
                SpideliPush.enable().then(function (r) { if (r && r.isNew) { count(1); } msg(T.turnedOn, true); show(true); }).catch(function (e) {
                    msg(String(e && e.message) === 'denied' ? T.denied : T.failed, false);
                    show(false);
                }).then(function () { b.prop('disabled', false); });
            });
            $('#wpOff').on('click', function () {
                SpideliPush.disable().then(function () { count(-1); show(false); }, function () { show(false); });
            });
            $('#wpTest').on('click', function () {
                $.post(@json(route('web-push.test')), { _token: @json(csrf_token()) }).done(function (r) { msg(r.message, !!r.ok); })
                    .fail(function () { msg(T.failed, false); });
            });
            $('#wpSample').on('click', function () {
                SpideliPush.sample(@json(trans('lang.wp_test_title')), @json(trans('lang.wp_sample_body'))).then(function (r) {
                    msg(r === 'shown' ? @json(trans('lang.wp_sample_shown')) : @json(trans('lang.wp_no_worker')), r === 'shown');
                }, function () { msg(T.failed, false); });
            });
            // Allowed in the browser and not turned off here: renew quietly (no question asked) and show "on".
            $('#wpState').text(T.checking);
            SpideliPush.refresh().then(function (t) { show(!!t); }, function () { show(false); });
        });
    </script>
@endif
