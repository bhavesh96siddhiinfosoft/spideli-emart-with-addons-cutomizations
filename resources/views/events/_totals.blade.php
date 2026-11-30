{{-- F5: paid ticket sales per currency. Needs $totals. --}}
@php use App\Helpers\EventTickets; @endphp
@if ($totals)
    <div class="row">
        @foreach ($totals as $cur => $t)
            <div class="col-md-3 col-sm-6 mb-3"><div class="card border h-100"><div class="card-body">
                <div class="text-muted small">{{ trans('lang.event_paid') }} ({{ $t['orders'] }} {{ trans('lang.event_orders_word') }}, {{ $t['tickets'] }} {{ trans('lang.event_tickets_word') }})</div>
                <h4 class="mb-0">{{ EventTickets::amount($t['total'], $cur) }}</h4>
            </div></div></div>
            <div class="col-md-3 col-sm-6 mb-3"><div class="card border h-100"><div class="card-body">
                <div class="text-muted small">{{ trans('lang.event_commission') }}</div>
                <h4 class="mb-0">{{ EventTickets::amount($t['commission'], $cur) }}</h4>
            </div></div></div>
            <div class="col-md-3 col-sm-6 mb-3"><div class="card border h-100"><div class="card-body">
                <div class="text-muted small">{{ trans('lang.event_organizer_share') }}</div>
                <h4 class="mb-0">{{ EventTickets::amount($t['organizer'], $cur) }}</h4>
            </div></div></div>
        @endforeach
    </div>
@endif
