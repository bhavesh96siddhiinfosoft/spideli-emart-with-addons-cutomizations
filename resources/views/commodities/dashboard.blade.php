@extends('layouts.app')
{{-- Commodities: the dashboard of a Commodities section (what waits for the operator: items to check, new interests, deals
     waiting for the buyer's payment, fees owed, customers waiting for their document check). --}}
@section('content')
@php
    use App\Helpers\Commodities as C;
    $perms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $link = function ($route, $params, $label) use ($perms) {
        return in_array($route, $perms) ? '<a href="' . e(route($route, $params)) . '">' . e($label) . '</a>' : e($label);
    };
@endphp
<div class="page-wrapper">
    @include('commodities._top', ['pageTitle' => trans('lang.com_dashboard')])
    <div class="container-fluid">
        @include('events._head', ['icon' => 'building-four.png', 'title' => trans('lang.com_waiting_for_you'), 'count' => $c['waiting'] + $c['usersPending'], 'stats' => [
            [$link('com.items', ['status' => 'waiting'], $c['waiting']), trans('lang.com_items_to_check'), 'events/org_total.png', 'bg--1'],
            [e($c['interests']), trans('lang.com_new_interests'), 'events/ev_orders.png', 'bg--5'],
            [e($c['toPay']), trans('lang.com_deals_to_pay'), 'events/org_to_pay.png', 'bg--6'],
            [e($c['feesOwed']), trans('lang.com_fees_owed'), 'events/org_share.png', 'bg--8'],
        ]])
        @include('events._head', ['icon' => 'store_list.png', 'title' => trans('lang.com_items'), 'count' => $c['open'] + $c['in_progress'] + $c['settled'], 'stats' => [
            [$link('com.items', ['status' => 'open'], $c['open']), trans('lang.com_status_open'), 'events/ev_on_sale.png', 'bg--1'],
            [$link('com.items', ['status' => 'in_progress'], $c['in_progress']), trans('lang.com_status_in_progress'), 'events/ev_total.png', 'bg--5'],
            [$link('com.items', ['status' => 'settled'], $c['settled']), trans('lang.com_status_settled'), 'events/ev_sold.png', 'bg--6'],
            [e($c['usersPending']), trans('lang.com_users_pending'), 'events/org_active.png', 'bg--8'],
        ]])
        <div class="table-list">
            <div class="card border">
                <div class="card-header border-0"><h3 class="text-dark-2 mb-2 h4">{{ trans('lang.com_items_to_check') }}</h3><p class="mb-0 text-dark-2">{{ trans('lang.com_items_to_check_help') }}</p></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="display nowrap table table-hover table-striped table-bordered event-datatable" width="100%" id="com_waiting" data-empty="{{ trans('lang.com_nothing_waiting') }}">
                            <thead><tr><th>{{ trans('lang.com_code') }}</th><th>{{ trans('lang.com_title') }}</th><th>{{ trans('lang.com_section') }}</th><th>{{ trans('lang.com_posted') }}</th><th class="no-sort"></th></tr></thead>
                            <tbody>
                            @foreach ($waiting as $id => $r)
                                <tr>
                                    <td>{{ $r['code'] ?? '' }}</td>
                                    <td>{{ $r['title'] ?? '' }}</td>
                                    <td>{{ trans('lang.com_section_' . (in_array($r['section'] ?? '', C::SECTIONS, true) ? $r['section'] : 'available')) }} · {{ trans('lang.com_kind_' . (in_array($r['kind'] ?? '', C::KINDS, true) ? $r['kind'] : 'product')) }}</td>
                                    <td data-order="{{ ($r['createdAt'] ?? null) instanceof DateTimeInterface ? $r['createdAt']->getTimestamp() : 0 }}">{{ C::display($r['createdAt'] ?? null) }}</td>
                                    <td>@if (in_array('com.items', $perms))<a class="btn btn-sm btn-primary" href="{{ route('com.items.show', $id) }}">{{ trans('lang.view') }}</a>@endif</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            {{-- C1: customers who sent their Commodities documents and wait for the check --}}
            <div class="card border">
                <div class="card-header border-0"><h3 class="text-dark-2 mb-2 h4">{{ trans('lang.com_users_pending') }}</h3><p class="mb-0 text-dark-2">{{ trans('lang.com_users_pending_help') }}</p></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="display nowrap table table-hover table-striped table-bordered event-datatable" width="100%" id="com_pending_users" data-empty="{{ trans('lang.com_nobody_waiting') }}">
                            <thead><tr><th>{{ trans('lang.com_customer') }}</th><th>{{ trans('lang.email') }}</th><th class="no-sort"></th></tr></thead>
                            <tbody>
                            @foreach ($pending as $uid => $u)
                                <tr><td>{{ C::personName($u) }}</td><td>{{ $u['email'] ?? '' }}</td>
                                    <td>@if (in_array('documents.list', $perms))<a class="btn btn-sm btn-primary" href="{{ route('documents.review', ['commodities', $uid]) }}">{{ trans('lang.com_check_documents') }}</a>@endif</td></tr>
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
