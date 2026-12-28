{{-- Car Rental: a table of bookings. Needs $rows [id => booking]; optional $tableId, $listings [listingId => listing] and
     $ownerOf (callable listing => name) to show the vehicle and its owner. --}}
@php use App\Helpers\Rental; $showVehicle = isset($listings); @endphp
<div class="table-responsive">
    <table class="display nowrap table table-hover table-striped table-bordered event-datatable" width="100%" id="{{ $tableId ?? 'rm_bookings' }}" data-empty="{{ trans('lang.rm_booking_none') }}">
        <thead><tr><th class="no-sort">{{ trans('lang.actions') }}</th><th>{{ trans('lang.rm_code') }}</th>@if ($showVehicle)<th>{{ trans('lang.rm_vehicle') }}</th>@endif
            <th>{{ trans('lang.rm_dates') }}</th><th>{{ trans('lang.rm_modes') }}</th><th>{{ trans('lang.amount') }}</th><th>{{ trans('lang.rm_payment') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
        <tbody>
        @foreach ($rows as $id => $b)
            @php $st = Rental::bookingState($b); $cur = $b['currency'] ?? ''; $pay = (string)($b['paymentStatus'] ?? 'pending'); $l = $showVehicle ? ($listings[$b['listingId'] ?? ''] ?? null) : null; @endphp
            <tr id="booking_{{ $id }}">
                <td><span class="action-btn"><a href="{{ route('rm.bookings.show', $id) }}" title="{{ trans('lang.view') }}"><i class="mdi mdi-eye"></i></a></span></td>
                <td><a href="{{ route('rm.bookings.show', $id) }}" class="font-semibold">{{ $b['code'] ?? $id }}</a></td>
                @if ($showVehicle)<td>{{ $l ? Rental::vehicleName($l) : '' }}@if ($l && isset($ownerOf))<div class="small text-muted">{{ $ownerOf($l) }}</div>@endif</td>@endif
                <td data-order="{{ ($b['startAt'] ?? null) instanceof DateTimeInterface ? $b['startAt']->getTimestamp() : 0 }}">{{ Rental::display($b['startAt'] ?? null) }}<div class="small text-muted">→ {{ Rental::display($b['endAt'] ?? null) }}</div></td>
                <td>{{ trans(!empty($b['withDriver']) ? 'lang.rm_with_driver' : 'lang.rm_without_driver') }}<div class="small text-muted">{{ trans(($b['unit'] ?? '') === 'hour' ? 'lang.rm_n_hours' : 'lang.rm_n_days', ['n' => (int)($b['units'] ?? 0)]) }}</div></td>
                <td>{{ Rental::amount($b['total'] ?? null, $cur) }}@if ((float)($b['deposit'] ?? 0) > 0)<div class="small text-muted">+ {{ trans('lang.rm_deposit') }} {{ Rental::amount($b['deposit'], $cur) }}</div>@endif</td>
                <td><span class="badge {{ Rental::badge($pay) }}">{{ trans('lang.rm_pay_' . (in_array($pay, ['pending', 'paid', 'refunded', 'settled'], true) ? $pay : 'pending')) }}</span></td>
                <td><span class="badge {{ Rental::badge($st) }}">{{ trans('lang.rm_booking_' . $st) }}</span></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
