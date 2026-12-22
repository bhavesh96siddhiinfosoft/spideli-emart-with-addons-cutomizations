@extends('layouts.app')
{{-- Travel > Bookings (read only): made on spideli.com, in the app and at the companies' counters (T6, T7). Code, passengers
     with their number (T16), the departure, the company, how it was sold, the amount and Spideli's commission, the status
     (booked, boarded = used, open = cancelled and to rebook (T10), expired, refunded = departure cancelled by the company (T15)).
     Filters: status, channel, company, the date range picker (the day it was booked). --}}
@section('content')
@php use App\Helpers\Travel; @endphp
<div class="page-wrapper">
    @include('travel._top', ['pageTitle' => trans('lang.tr_booking_plural')])
    <div class="container-fluid">
        <form method="GET" action="{{ route('tr.bookings') }}" id="tr_bk_filter" class="admin-top-section">
            <div class="row"><div class="col-12">
                <div class="d-flex top-title-section pb-4 justify-content-between flex-wrap" style="gap:10px">
                    <div class="d-flex top-title-left align-self-center">
                        <span class="icon mr-3"><i class="ri-ticket-2-fill" style="font-size:26px;color:var(--admin-panel-color, #ff683a)"></i></span>
                        <h3 class="mb-0">{{ trans('lang.tr_booking_plural') }}</h3>
                        <span class="counter ml-3 total_count" id="tr_bk_count">{{ count($rows) }}</span>
                    </div>
                    <div class="d-flex top-title-right align-self-center flex-wrap" style="gap:6px">
                        <div class="select-box pl-3"><select name="status" class="form-control" onchange="this.form.submit()" aria-label="{{ trans('lang.status') }}">
                            <option value="">{{ trans('lang.status') }}: {{ trans('lang.all') }}</option>
                            @foreach (Travel::BOOKING_STATUSES as $s)<option value="{{ $s }}" {{ $f['status'] === $s ? 'selected' : '' }}>{{ trans('lang.tr_booking_' . $s) }}</option>@endforeach
                        </select></div>
                        <div class="select-box pl-3"><select name="channel" class="form-control" onchange="this.form.submit()" aria-label="{{ trans('lang.tr_channel') }}">
                            <option value="">{{ trans('lang.tr_channel') }}: {{ trans('lang.all') }}</option>
                            @foreach (Travel::CHANNELS as $s)<option value="{{ $s }}" {{ $f['channel'] === $s ? 'selected' : '' }}>{{ trans('lang.tr_channel_' . $s) }}</option>@endforeach
                        </select></div>
                        <div class="select-box pl-3"><select name="company" class="form-control" onchange="this.form.submit()" aria-label="{{ trans('lang.tr_company') }}">
                            <option value="">{{ trans('lang.tr_company') }}: {{ trans('lang.all') }}</option>
                            @foreach ($companies as $cid => $co)<option value="{{ $cid }}" {{ $f['company'] === $cid ? 'selected' : '' }}>{{ $co['name'] ?? $cid }}</option>@endforeach
                        </select></div>
                        @include('commodities._daterange', ['form' => 'tr_bk_filter', 'from' => $f['from'], 'to' => $f['to'], 'clearable' => true])
                    </div>
                </div>
            </div></div>
        </form>
        <div class="table-list">
            <div class="card border">
                <div class="card-header border-0"><h3 class="text-dark-2 mb-2 h4">{{ trans('lang.tr_booking_plural') }}</h3><p class="mb-0 text-dark-2">{{ trans('lang.tr_bookings_help') }}</p></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="display nowrap table table-hover table-striped table-bordered event-datatable" width="100%" id="tr_bookings" data-empty="{{ trans('lang.tr_booking_none') }}">
                            <thead><tr><th class="no-sort">{{ trans('lang.actions') }}</th><th>{{ trans('lang.tr_code') }}</th><th>{{ trans('lang.tr_passengers') }}</th><th>{{ trans('lang.tr_route') }}</th>
                                <th>{{ trans('lang.tr_company') }}</th><th>{{ trans('lang.tr_channel') }}</th><th>{{ trans('lang.amount') }}</th><th>{{ trans('lang.tr_booked_on') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
                            <tbody>
                            @foreach ($rows as $id => $b)
                                @php $st = Travel::bookingState($b); $ch = in_array($b['channel'] ?? '', Travel::CHANNELS, true) ? $b['channel'] : 'app'; @endphp
                                <tr id="booking_{{ $id }}">
                                    <td><span class="action-btn"><a href="{{ route('tr.bookings.show', $id) }}" title="{{ trans('lang.view') }}"><i class="mdi mdi-eye"></i></a></span></td>
                                    <td><a href="{{ route('tr.bookings.show', $id) }}" class="font-semibold">{{ $b['code'] ?? $id }}</a></td>
                                    <td style="white-space:normal">@foreach ((array)($b['passengers'] ?? []) as $p)<div>{{ !empty($p['number']) ? 'No. ' . $p['number'] . ' · ' : '' }}{{ $p['name'] ?? '' }}</div>@endforeach</td>
                                    <td>{{ Travel::place($b['from'] ?? '') }} → {{ Travel::place($b['to'] ?? '') }}@if (!empty($b['departureDate']))<div class="small text-muted">{{ $b['departureDate'] }} {{ $b['departureTime'] ?? '' }}</div>@endif</td>
                                    <td>{{ $companies[$b['companyId'] ?? '']['name'] ?? '' }}</td>
                                    <td>{{ trans('lang.tr_channel_' . $ch) }}</td>
                                    <td>{{ $ch === 'counter' ? trans('lang.tr_paid_at_counter') : Travel::amount($b['amount'] ?? null, $b['currency'] ?? '') }}@if ($ch !== 'counter' && is_numeric($b['commission'] ?? null))<div class="small text-muted">{{ trans('lang.tr_commission') }} {{ Travel::amount($b['commission'], $b['currency'] ?? '') }}</div>@endif</td>
                                    <td data-order="{{ ($b['createdAt'] ?? null) instanceof DateTimeInterface ? $b['createdAt']->getTimestamp() : 0 }}">{{ Travel::display($b['createdAt'] ?? null) }}</td>
                                    <td><span class="badge {{ Travel::badge($st) }}">{{ trans('lang.tr_booking_' . $st) }}</span></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@include('events._datatable')
@stack('com_scripts')
@endsection
