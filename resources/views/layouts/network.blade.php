{{-- F27: lost connection during a transaction (public/js/spideli-network.js, the same file in the four panels). --}}
<script type="text/javascript">
    window.SPIDELI_NET = {!! json_encode([
        'tx' => 'pay-to-user$',
        'check' => 'check-payout-status$',
        'payout' => "a[name='vendor_pay'], a[name='driver_pay']",
        'texts' => [
            'ok' => trans('lang.net_ok'),
            'offline' => trans('lang.net_offline'),
            'back' => trans('lang.net_back'),
            'offlineTitle' => trans('lang.net_offline_title'),
            'nothingSent' => trans('lang.net_nothing_sent'),
            'unknownTitle' => trans('lang.net_unknown_title'),
            'unknown' => trans('lang.net_unknown'),
            'retry' => trans('lang.net_retry'),
            'payoutAgain' => trans('lang.net_payout_again'),
        ],
    ]) !!};
</script>
<script type="text/javascript" src="{{ asset('js/spideli-network.js') }}"></script>
