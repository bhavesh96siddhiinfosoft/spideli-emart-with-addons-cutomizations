{{-- F83: browser notifications. On every page of a signed-in admin, when switched on in Global settings: configures
     public/js/spideli-web-push.js and keeps this browser's token fresh if the admin turned notifications on here
     (turning on / off / test: My profile, users/_web_push). --}}
@auth
    @php $spWebPush = \App\Support\WebPush::settings(); @endphp
    @if ($spWebPush['enabled'])
        <script src="{{ asset('js/spideli-web-push.js') }}?v={{ @filemtime(public_path('js/spideli-web-push.js')) }}"></script>
        <script>
            (function () {
                var csrf = @json(csrf_token());
                SpideliPush.configure({
                    vapidKey: @json($spWebPush['vapidKey']),
                    swUrl: @json(asset('spideli-push-sw.js') . '?v=' . @filemtime(public_path('spideli-push-sw.js'))),   // a new address for each version: the host's edge cache keeps files a day
                    save: function (t) { return $.post(@json(route('web-push.subscribe')), { _token: csrf, token: t }); },
                    remove: function (t) { return $.post(@json(route('web-push.unsubscribe')), { _token: csrf, token: t }); }
                });
                $(function () { SpideliPush.refresh(); });
            })();
        </script>
    @endif
@endauth
