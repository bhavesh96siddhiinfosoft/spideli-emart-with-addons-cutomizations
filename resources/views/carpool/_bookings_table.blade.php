{{-- Carpool: a table of bookings (on a ride page, or the customer's carpool card). Needs $rows, $users, $rides, $showRide. --}}
@php
    use App\Helpers\Carpool;
    $cpPermsB = json_decode(session('user_permissions') ?? '[]', true) ?: [];
@endphp
<div class="table-responsive">
    <table class="table table-hover table-striped table-bordered mb-0" width="100%">
        <thead><tr>
            <th>{{ trans('lang.cp_passenger') }}</th>
            @if ($showRide)<th>{{ trans('lang.cp_ride') }}</th>@endif
            <th>{{ trans('lang.cp_segment') }}</th><th>{{ trans('lang.cp_seats') }}</th><th>{{ trans('lang.cp_total') }}</th><th>{{ trans('lang.cp_commission') }}</th>
            <th>{{ trans('lang.status') }}</th><th>{{ trans('lang.cp_payment') }}</th><th>{{ trans('lang.cp_booked_on') }}</th><th class="no-sort"></th>
        </tr></thead>
        <tbody>
        @if (!$rows)<tr><td colspan="{{ $showRide ? 10 : 9 }}" class="text-muted">{{ trans('lang.cp_no_bookings') }}</td></tr>@endif
        @foreach ($rows as $b)
            @php
                $bs = in_array($b['status'] ?? '', Carpool::BOOKING_STATUSES, true) ? $b['status'] : 'requested';
                $ps = in_array($b['paymentStatus'] ?? '', Carpool::PAYMENT_STATUSES, true) ? $b['paymentStatus'] : 'unpaid';
                $cur = $b['currency'] ?? '';
                $ride = $rides[$b['rideId'] ?? ''] ?? null;
            @endphp
            <tr>
                @php $pax = $users[$b['passengerId'] ?? ''] ?? null; @endphp
                <td>@if ($pax && in_array('users.view', $cpPermsB))<a href="{{ route('users.view', $pax['id']) }}">{{ Carpool::personName($pax) }}</a>@else{{ Carpool::personName($pax) }}@endif<div class="text-muted small">{{ $users[$b['passengerId'] ?? '']['email'] ?? '' }}</div></td>
                @if ($showRide)<td style="white-space:normal">@if (!empty($b['rideId']))<a href="{{ route('cp.rides.show', $b['rideId']) }}">{{ $ride ? Carpool::place($ride['from'] ?? '') . ' → ' . Carpool::place($ride['to'] ?? '') : $b['rideId'] }}</a>
                    <div class="text-muted small">{{ $ride ? Carpool::display($ride['departureAt'] ?? null) : '' }}</div>@endif</td>@endif
                <td style="white-space:normal">{{ Carpool::place($b['pickup'] ?? '') }} → {{ Carpool::place($b['dropoff'] ?? '') }}</td>
                <td>{{ (int)($b['seats'] ?? 0) }}</td>
                <td>{{ Carpool::amount($b['total'] ?? null, $cur) }}</td>
                <td>{{ Carpool::amount($b['commission'] ?? null, $cur) }}</td>
                <td><span class="badge {{ Carpool::badge($bs) }}">{{ trans('lang.cp_booking_' . $bs) }}</span></td>
                <td><span class="badge {{ Carpool::badge($ps) }}">{{ trans('lang.cp_pay_' . $ps) }}</span><div class="text-muted small">{{ $b['paymentMethod'] ?? '' }}</div>
                    {{-- the money job (D8–D10, user 9 Dec): why it was refunded, the driver's share --}}
                    @if ($ps === 'refunded' && in_array($b['refundReason'] ?? '', Carpool::REFUND_REASONS, true))<div class="text-muted small cp-refund-reason">{{ trans('lang.cp_refund_' . $b['refundReason']) }}</div>@endif
                    @if ($ps === 'settled' && is_numeric($b['driverEarning'] ?? null))<div class="text-muted small cp-driver-earning">{{ trans('lang.cp_driver_earning') }}: {{ Carpool::amount($b['driverEarning'], $cur) }}</div>@endif</td>
                <td data-order="{{ ($b['createdAt'] ?? null) instanceof DateTimeInterface ? $b['createdAt']->getTimestamp() : 0 }}">{{ Carpool::display($b['createdAt'] ?? null) }}</td>
                <td>@if (in_array('cp.rides.edit', $cpPermsB) && in_array($bs, ['requested', 'accepted'], true))
                    <form method="POST" action="{{ route('cp.bookings.cancel', $b['id']) }}" class="d-inline cp-reason-form" data-prompt="{{ trans('lang.cp_cancel_booking_prompt') }}">@csrf<input type="hidden" name="reason" value="">
                        <button type="submit" class="btn btn-sm btn-outline-danger">{{ $ps === 'paid' ? trans('lang.cp_cancel_refund') : trans('lang.cp_cancel') }}</button></form>
                @endif</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
