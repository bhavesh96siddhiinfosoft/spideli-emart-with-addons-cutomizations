{{-- F5: paid ticket sales per currency, as summary cards (like the Stores list). Needs $totals. --}}
@php use App\Helpers\EventTickets; @endphp
@if ($totals)
    <div class="row">
        @foreach ($totals as $cur => $t)
            @foreach ([[$t['orders'] . ' / ' . $t['tickets'], trans('lang.event_orders_tickets'), 'events/ev_orders.png', 'bg--1'],
                       [EventTickets::amount($t['total'], $cur), trans('lang.event_paid'), 'total_earnings.png', 'bg--5'],
                       [EventTickets::amount($t['commission'], $cur), trans('lang.event_commission'), 'admin_commission.png', 'bg--6'],
                       [EventTickets::amount($t['organizer'], $cur), trans('lang.event_organizer_share'), 'events/org_share.png', 'bg--9']] as [$value, $label, $img, $bg])
                <div class="col-md-3 mb-3">
                    <div class="card card-box-with-icon {{ $bg }}">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div class="card-box-with-content">
                                <h4 class="text-dark-2 mb-1 h4">{{ $value }}</h4>
                                <p class="mb-0 small text-dark-2">{{ $label }}</p>
                            </div>
                            <span class="box-icon ab"><img src="{{ asset('images/' . $img) }}" alt=""></span>
                        </div>
                    </div>
                </div>
            @endforeach
        @endforeach
    </div>
@endif
