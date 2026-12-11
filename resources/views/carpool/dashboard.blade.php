@extends('layouts.app')
{{-- Carpool: the dashboard of a Carpool section (what waits for the admin, the key figures, the next rides). --}}
@section('content')
@php
    use App\Helpers\Carpool;
    $cpPerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $link = function ($route, $params, $label) use ($cpPerms) {
        return in_array($route, $cpPerms) ? '<a href="' . e(route($route, $params)) . '">' . e($label) . '</a>' : e($label);
    };
    $sum = function (array $byCur) { return $byCur ? implode(' + ', array_map(function ($v, $c) { return Carpool::amount($v, $c); }, $byCur, array_keys($byCur))) : '0'; };
@endphp
<div class="page-wrapper">
    @include('carpool._top', ['pageTitle' => trans('lang.cp_dashboard') . ($section ? ' - ' . ($section['data']['name'] ?? '') : '')])
    <div class="container-fluid">
        @include('events._head', ['icon' => 'building-four.png', 'title' => trans('lang.cp_waiting_for_you'), 'count' => $c['usersPending'], 'stats' => [
            [$link('users', ['carpool' => 'pending'], $c['usersPending']), trans('lang.cp_users_pending'), 'events/org_total.png', 'bg--1'],
            [$link('users', ['carpool' => 'approved'], $c['usersApproved']), trans('lang.cp_users_approved'), 'events/org_active.png', 'bg--5'],
            [$link('cp.rides', ['status' => 'published'], $c['rides']['published']), trans('lang.cp_rides_published'), 'events/ev_on_sale.png', 'bg--6'],
            [$link('cp.rides', ['status' => 'ongoing'], $c['rides']['ongoing']), trans('lang.cp_rides_ongoing'), 'events/ev_total.png', 'bg--8'],
        ]])
        @include('events._head', ['icon' => 'store_list.png', 'title' => trans('lang.cp_figures'), 'count' => $c['ridesTotal'], 'stats' => [
            [e($c['rides']['completed'] . ' / ' . $c['rides']['cancelled']), trans('lang.cp_completed_cancelled'), 'events/ev_sold.png', 'bg--1'],
            [e($c['bookings'] . ' (' . $c['seats'] . ')'), trans('lang.cp_bookings_seats'), 'events/ev_orders.png', 'bg--5'],
            [e($sum($c['revenue'])), trans('lang.cp_paid_by_passengers'), 'events/org_share.png', 'bg--6'],
            [e($sum($c['commission'])), trans('lang.cp_commission_earned'), 'events/org_to_pay.png', 'bg--8'],
        ]])
        <div class="table-list">
            <div class="card border">
                <div class="card-header border-0"><h3 class="text-dark-2 mb-2 h4">{{ trans('lang.cp_next_rides') }}</h3></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="display nowrap table table-hover table-striped table-bordered event-datatable" width="100%" id="cp_upcoming" data-empty="{{ trans('lang.cp_no_upcoming') }}">
                            <thead><tr><th>{{ trans('lang.cp_route') }}</th><th>{{ trans('lang.cp_departure') }}</th><th>{{ trans('lang.cp_seats') }}</th><th class="no-sort"></th></tr></thead>
                            <tbody>
                            @foreach ($upcoming as $r)
                                <tr>
                                    <td>{{ Carpool::place($r['from'] ?? '') }} → {{ Carpool::place($r['to'] ?? '') }}</td>
                                    <td data-order="{{ ($r['departureAt'] ?? null) instanceof DateTimeInterface ? $r['departureAt']->getTimestamp() : 0 }}">{{ Carpool::display($r['departureAt'] ?? null) }}</td>
                                    <td>{{ (int)($r['bookedSeats'] ?? 0) }} / {{ (int)($r['totalSeats'] ?? 0) }}</td>
                                    <td>@if (in_array('cp.rides', $cpPerms))<a class="btn btn-sm btn-primary" href="{{ route('cp.rides.show', $r['id']) }}">{{ trans('lang.view') }}</a>@endif</td>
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
@endsection
