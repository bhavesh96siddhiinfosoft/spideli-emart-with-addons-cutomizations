@extends('layouts.app')
{{-- Travel: the dashboard of a Travel section: companies (to check), routes, the next departures, bookings (boarded, open
     tickets), the withdrawals to pay, Spideli's commission taken. --}}
@section('content')
@php
    use App\Helpers\Travel;
    $perms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $link = function ($route, $params, $label) use ($perms) { return in_array($route, $perms) ? '<a href="' . e(route($route, $params)) . '">' . e($label) . '</a>' : e($label); };
    $commission = $money ? implode(' + ', array_map(function ($v, $c) { return Travel::amount($v, $c); }, $money, array_keys($money))) : '0';
@endphp
<div class="page-wrapper">
    @include('travel._top', ['pageTitle' => trans('lang.tr_dashboard')])
    <div class="container-fluid">
        @include('events._head', ['icon' => 'building-four.png', 'title' => trans('lang.tr_waiting_for_you'), 'count' => $c['pending'] + $c['withdrawals'], 'stats' => [
            [$link('tr.companies', ['status' => 'pending'], $c['pending']), trans('lang.tr_companies_to_check'), 'events/org_total.png', 'bg--1'],
            [$link('tr.withdrawals', ['status' => 'pending'], $c['withdrawals']), trans('lang.tr_withdrawals_to_pay'), 'events/org_to_pay.png', 'bg--5'],
            [$link('tr.companies', [], $c['companies']), trans('lang.tr_company_plural'), 'events/org_active.png', 'bg--6'],
            [$link('tr.routes', [], $c['routes']), trans('lang.tr_routes_active'), 'events/ev_total.png', 'bg--8'],
        ]])
        @include('events._head', ['icon' => 'store_list.png', 'title' => trans('lang.tr_booking_plural'), 'count' => $c['bookings'], 'stats' => [
            [$link('tr.departures', [], $c['departures']), trans('lang.tr_departures_coming'), 'events/ev_on_sale.png', 'bg--1'],
            [$link('tr.bookings', ['status' => 'boarded'], $c['boarded']), trans('lang.tr_booking_boarded'), 'events/ev_sold.png', 'bg--5'],
            [$link('tr.bookings', ['status' => 'open'], $c['open']), trans('lang.tr_booking_open'), 'events/ev_orders.png', 'bg--6'],
            [e($commission), trans('lang.tr_commission_taken'), 'events/org_share.png', 'bg--8'],
        ]])
        <div class="table-list">
            <div class="card border">
                <div class="card-header border-0"><h3 class="text-dark-2 mb-2 h4">{{ trans('lang.tr_next_departures') }}</h3></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="display nowrap table table-hover table-striped table-bordered event-datatable" width="100%" id="tr_next" data-empty="{{ trans('lang.tr_departure_none') }}">
                            <thead><tr><th>{{ trans('lang.tr_departure') }}</th><th>{{ trans('lang.tr_route') }}</th><th>{{ trans('lang.tr_seats_sold') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
                            <tbody>
                            @foreach ($next as $d)
                                @php $seats = array_sum(array_map(function ($c) { return (int)($c['seats'] ?? 0); }, (array)($d['classes'] ?? []))); $sold = array_sum(array_map('intval', (array)($d['booked'] ?? []))); @endphp
                                <tr><td data-order="{{ ($d['departAt'] ?? null) instanceof DateTimeInterface ? $d['departAt']->getTimestamp() : 0 }}">{{ $d['date'] ?? '' }} {{ $d['time'] ?? '' }}</td>
                                    <td>{{ Travel::place($d['from'] ?? '') }} → {{ Travel::place($d['to'] ?? '') }}</td>
                                    <td>{{ $sold }} / {{ $seats }}</td>
                                    <td><span class="badge {{ Travel::badge($d['status'] ?? 'scheduled') }}">{{ trans('lang.tr_departure_' . ($d['status'] ?? 'scheduled')) }}</span></td></tr>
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
@endsection
