{{-- F83: "Browser notifications" on My profile: turn on / off for this browser, send a test. Which notices an admin
     gets follows their role (the menus they can open). --}}
@php $spWp = \App\Support\WebPush::settings(); @endphp
<div class="card-body pt-0" id="browser-notifications">
    <fieldset>
        <legend>{{ trans('lang.wp_title') }}</legend>
        @if (!$spWp['enabled'])
            <p class="text-muted mb-0">{{ trans('lang.wp_not_set_up') }}</p>
        @else
            <p class="text-muted">{{ trans('lang.wp_profile_text') }}</p>
            <div class="alert d-none" id="wpMsg"></div>
            <p class="mb-2">{{ trans('lang.wp_this_browser') }}: <strong id="wpState">…</strong></p>
            <button type="button" class="btn btn-primary d-none" id="wpOn"><i class="fa fa-bell"></i> {{ trans('lang.wp_turn_on') }}</button>
            <button type="button" class="btn btn-default d-none" id="wpTest"><i class="fa fa-paper-plane"></i> {{ trans('lang.wp_send_test') }}</button>
            <button type="button" class="btn btn-outline-danger d-none" id="wpOff">{{ trans('lang.wp_turn_off') }}</button>
        @endif
    </fieldset>
</div>
@if ($spWp['enabled'])
    <script>
        document.addEventListener('DOMContentLoaded', function () {   // after the layout's scripts (jQuery, SpideliPush)
            if (typeof SpideliPush === 'undefined' || typeof $ === 'undefined') { return; }
            var T = {
                on: @json(trans('lang.wp_state_on')), off: @json(trans('lang.wp_state_off')), denied: @json(trans('lang.wp_state_denied')),
                unsupported: @json(trans('lang.wp_state_unsupported')), failed: @json(trans('lang.wp_failed')), turnedOn: @json(trans('lang.wp_turned_on'))
            };
            function msg(text, ok) {
                $('#wpMsg').removeClass('d-none alert-success alert-danger').addClass(ok ? 'alert-success' : 'alert-danger').text(text);
            }
            function show() {
                var st = SpideliPush.state(), on = false;
                try { on = st === 'granted' && !!localStorage.getItem('spideliPushToken'); } catch (e) {}
                $('#wpState').text(st === 'unsupported' ? T.unsupported : (st === 'denied' ? T.denied : (on ? T.on : T.off)));
                $('#wpOn').toggleClass('d-none', on || st === 'unsupported' || st === 'denied');
                $('#wpTest, #wpOff').toggleClass('d-none', !on);
            }
            $('#wpOn').on('click', function () {
                var b = $(this).prop('disabled', true);
                SpideliPush.enable().then(function () { msg(T.turnedOn, true); }).catch(function (e) {
                    msg(String(e && e.message) === 'denied' ? T.denied : T.failed, false);
                }).then(function () { b.prop('disabled', false); show(); });
            });
            $('#wpOff').on('click', function () {
                SpideliPush.disable().then(show, show);
            });
            $('#wpTest').on('click', function () {
                $.post(@json(route('web-push.test')), { _token: @json(csrf_token()) }).done(function (r) { msg(r.message, !!r.ok); })
                    .fail(function () { msg(T.failed, false); });
            });
            show();
        });
    </script>
@endif
