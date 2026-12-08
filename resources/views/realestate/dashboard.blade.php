@extends('layouts.app')
{{-- Real Estate: the dashboard of a Real Estate section (what waits for the admin, then the key figures). --}}
@section('content')
@php
    use App\Helpers\RealEstate;
    $rePerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $link = function ($route, $params, $label) use ($rePerms) {
        // the existing Owners list's permission is pending.owner.list
        $perm = ['owners.pending' => 'pending.owner.list'][$route] ?? $route;
        return in_array($perm, $rePerms) ? '<a href="' . e(route($route, $params)) . '">' . e($label) . '</a>' : e($label);
    };
@endphp
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => trans('lang.re_dashboard') . ($section ? ' - ' . ($section['data']['name'] ?? '') : '')])
    <div class="container-fluid">
        @include('events._head', ['icon' => 'building-four.png', 'title' => trans('lang.re_waiting_for_you'), 'count' => $c['byStatus']['pending'] + $c['agenciesPending'] + $c['ownersPending'] + $c['requestsOverdue'], 'stats' => [
            [$link('re.properties', ['status' => 'pending'], $c['byStatus']['pending']), trans('lang.re_properties_to_review'), 'events/ev_on_sale.png', 'bg--1'],
            [$link('re.agencies', ['status' => 'pending'], $c['agenciesPending']), trans('lang.re_agencies_to_verify'), 'events/org_total.png', 'bg--5'],
            [$link('owners.pending', [], $c['ownersPending']), trans('lang.re_owners_to_verify'), 'events/org_active.png', 'bg--6'],
            [$link('re.requests', ['status' => 'new'], $c['requestsOverdue']), trans('lang.re_requests_overdue'), 'events/item_off.png', 'bg--8'],
        ]])
        @include('events._head', ['icon' => 'store_list.png', 'title' => trans('lang.re_figures'), 'count' => $c['properties'], 'stats' => [
            [e($c['byStatus']['published']), trans('lang.re_status_published'), 'events/ev_total.png', 'bg--1'],
            [e($c['byStatus']['rented'] . ' / ' . $c['byStatus']['sold']), trans('lang.re_rented_sold'), 'events/ev_sold.png', 'bg--5'],
            [e($c['agencies'] . ' / ' . $c['owners']), trans('lang.re_agencies_owners'), 'events/org_share.png', 'bg--6'],
            [e($c['requests'] . ' (' . $c['requestsNew'] . ')'), trans('lang.re_requests_new'), 'events/ev_orders.png', 'bg--8'],
        ]])
        <div class="table-list">
            <div class="card border">
                <div class="card-header border-0">
                    <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.re_properties_to_review') }}</h3>
                    <p class="mb-0 text-dark-2">{{ trans('lang.re_review_help') }}</p>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered mb-0">
                            <thead><tr><th>{{ trans('lang.re_property') }}</th><th>{{ trans('lang.re_city') }}</th><th>{{ trans('lang.re_sent_on') }}</th><th></th></tr></thead>
                            <tbody>
                            @forelse ($latest as $p)
                                <tr>
                                    <td>{{ $p['title'] ?? '' }}</td>
                                    <td>{{ $p['city'] ?? '' }}</td>
                                    <td>{{ RealEstate::display($p['updatedAt'] ?? null) }}</td>
                                    <td>@if (in_array('re.properties', $rePerms))<a class="btn btn-sm btn-primary" href="{{ route('re.properties.show', $p['id']) }}">{{ trans('lang.re_review') }}</a>@endif</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-muted">{{ trans('lang.re_nothing_to_review') }}</td></tr>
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
