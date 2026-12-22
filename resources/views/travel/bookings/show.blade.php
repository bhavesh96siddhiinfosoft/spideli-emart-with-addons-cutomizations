@extends('layouts.app')
{{-- Travel > a booking (read only): the ticket code, the departure, the company, the traveller, each passenger with their
     number and class, the money (paid through Spideli: Spideli's commission and the company's share, paid at once T2; at the
     counter: nothing through Spideli T7), the status, the validity (T10) and the moves (rebooking / rescheduling, T10-T12). --}}
@section('content')
@php
    use App\Helpers\Travel;
    $st = Travel::bookingState($b);
    $cur = (string)($b['currency'] ?? '');
    $ch = in_array($b['channel'] ?? '', Travel::CHANNELS, true) ? $b['channel'] : 'app';
@endphp
<div class="page-wrapper">
    @include('travel._top', ['pageTitle' => trans('lang.tr_booking') . ' ' . ($b['code'] ?? $b['id']), 'crumbs' => [trans('lang.tr_booking_plural') => route('tr.bookings')]])
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-6">
                <div class="card border">
                    <div class="card-header d-flex justify-content-between align-items-center"><h3 class="text-dark-2 mb-0 h4">{{ $b['code'] ?? '' }}</h3>
                        <span class="badge {{ Travel::badge($st) }} px-3 py-2" id="tr_bk_status">{{ trans('lang.tr_booking_' . $st) }}</span></div>
                    <div class="card-body">
                        <ul class="list-unstyled tr-info-list mb-0" id="tr_bk_info">
                            <li class="d-flex mb-2"><label>{{ trans('lang.tr_route') }}</label><span>{{ Travel::place($dep['from'] ?? ($b['from'] ?? '')) }} → {{ Travel::place($dep['to'] ?? ($b['to'] ?? '')) }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.tr_departure') }}</label><span>{{ $dep ? ($dep['date'] ?? '') . ' ' . ($dep['time'] ?? '') : (($b['departureDate'] ?? '') . ' ' . ($b['departureTime'] ?? '')) }}@if ($dep && ($dep['status'] ?? '') === 'cancelled') <span class="badge badge-secondary">{{ trans('lang.tr_departure_cancelled') }}</span>@endif</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.tr_company') }}</label><span>@if (!empty($b['companyId']))<a href="{{ route('tr.companies.show', $b['companyId']) }}">{{ $company['name'] ?? $b['companyId'] }}</a>@endif</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.tr_traveller') }}</label><span>{{ $customer ? trim(($customer['firstName'] ?? '') . ' ' . ($customer['lastName'] ?? '')) . ' · ' . ($customer['email'] ?? '') : trans('lang.tr_counter_customer') }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.tr_channel') }}</label><span>{{ trans('lang.tr_channel_' . $ch) }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.tr_booked_on') }}</label><span>{{ Travel::display($b['createdAt'] ?? null) }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.tr_valid_until') }}</label><span>{{ Travel::display($b['validUntil'] ?? null, 'd M Y') }}</span></li>
                            @if (($b['boardedAt'] ?? null) instanceof DateTimeInterface)<li class="d-flex mb-2"><label>{{ trans('lang.tr_boarded_at') }}</label><span>{{ Travel::display($b['boardedAt']) }} {{ !empty($b['boardedBy']) ? '· ' . $b['boardedBy'] : '' }}</span></li>@endif
                        </ul>
                    </div>
                </div>
                <div class="card border" id="tr_bk_money">
                    <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.tr_money') }}</h3></div>
                    <div class="card-body">
                        @if ($ch === 'counter')
                            <p class="mb-0 text-muted">{{ trans('lang.tr_counter_money_help') }}</p>
                        @else
                            <ul class="list-unstyled tr-info-list mb-0">
                                <li class="d-flex mb-2"><label>{{ trans('lang.tr_amount_paid') }}</label><span>{{ Travel::amount($b['amount'] ?? null, $cur) }}@if (!empty($b['paymentMethod'])) <span class="text-muted small">({{ $b['paymentMethod'] }}{{ !empty($b['paymentReference']) ? ' · ' . $b['paymentReference'] : '' }})</span>@endif</span></li>
                                <li class="d-flex mb-2"><label>{{ trans('lang.tr_commission_taken') }}</label><span>{{ Travel::amount($b['commission'] ?? 0, $cur) }}</span></li>
                                <li class="d-flex mb-2"><label>{{ trans('lang.tr_company_share') }}</label><span>{{ Travel::amount($b['companyShare'] ?? 0, $cur) }}</span></li>
                                @if ($st === 'refunded')<li class="d-flex mb-2"><label>{{ trans('lang.tr_refunded') }}</label><span>{{ Travel::amount($b['refunded'] ?? ($b['amount'] ?? 0), $cur) }}</span></li>@endif
                            </ul>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card border">
                    <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.tr_passengers') }}</h3></div>
                    <div class="card-body">
                        <table class="table table-bordered mb-0" id="tr_bk_passengers">
                            <thead><tr><th>{{ trans('lang.tr_number') }}</th><th>{{ trans('lang.name') }}</th><th>{{ trans('lang.phone') }}</th><th>{{ trans('lang.tr_class') }}</th></tr></thead>
                            <tbody>
                            @foreach ((array)($b['passengers'] ?? []) as $p)
                                <tr><td>{{ $p['number'] ?? '' }}</td><td>{{ $p['name'] ?? '' }}</td><td>{{ $p['phone'] ?? '' }}</td><td>{{ $p['className'] ?? ($p['class'] ?? '') }}</td></tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card border" id="tr_bk_history">
                    <div class="card-header"><h3 class="text-dark-2 mb-1 h4">{{ trans('lang.tr_moves') }}</h3><p class="mb-0 text-muted small">{{ trans('lang.tr_moves_help') }}</p></div>
                    <div class="card-body">
                        <table class="table table-bordered mb-0">
                            <thead><tr><th>{{ trans('lang.date') }}</th><th>{{ trans('lang.tr_move') }}</th><th>{{ trans('lang.tr_fee') }}</th></tr></thead>
                            <tbody>
                            @forelse ((array)($b['history'] ?? []) as $h)
                                <tr><td>{{ Travel::display($h['at'] ?? null) }}</td><td>{{ trans('lang.tr_move_' . (in_array($h['kind'] ?? '', ['cancel', 'rebook', 'reschedule'], true) ? $h['kind'] : 'reschedule')) }}@if (!empty($h['to'])) <span class="text-muted small">→ {{ $h['toLabel'] ?? $h['to'] }}</span>@endif</td>
                                    <td>{{ is_numeric($h['fee'] ?? null) ? Travel::amount($h['fee'], $cur) : '' }}</td></tr>
                            @empty
                                <tr><td colspan="3" class="text-muted">{{ trans('lang.tr_no_moves') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
