@extends('layouts.app')
{{-- Company Owners > Company routes > a route (Carpool OF3 c): its details and the parcel orders handed to it. --}}
@section('content')
@php
    use App\Helpers\CompanyRoutes as CR;
    $st = in_array($route['status'] ?? '', CR::ROUTE_STATUSES, true) ? $route['status'] : 'published';
    $cur = (string)($route['currency'] ?? '');
@endphp
<div class="page-wrapper">
    @include('company_routes._top', ['pageTitle' => CR::place($route['from'] ?? '') . ' → ' . CR::place($route['to'] ?? ''), 'crumbs' => [trans('lang.cr_routes') => route('company.routes')]])
    <div class="container-fluid">
        <div class="card border">
            <div class="card-body">
                <ul class="list-unstyled mb-0" id="cr_route_details">
                    <li><strong>{{ trans('lang.cr_company') }}:</strong> {{ CR::companyName($owners[$route['ownerId'] ?? ''] ?? null) }}</li>
                    <li><strong>{{ trans('lang.cr_departure') }}:</strong> {{ CR::display($route['departureAt'] ?? null) }}</li>
                    @if (!empty($route['stopOvers']))<li><strong>{{ trans('lang.cr_stopovers') }}:</strong> {{ implode(', ', array_map([CR::class, 'place'], (array)$route['stopOvers'])) }}</li>@endif
                    <li><strong>{{ trans('lang.cr_room') }}:</strong> {{ rtrim(rtrim(number_format((float)($route['bookedKg'] ?? 0), 2, '.', ''), '0'), '.') }} / {{ rtrim(rtrim(number_format((float)($route['capacityKg'] ?? 0), 2, '.', ''), '0'), '.') }} kg</li>
                    <li><strong>{{ trans('lang.cr_price_per_kg') }}:</strong> {{ CR::amount($route['pricePerKg'] ?? null, $cur) }}</li>
                    <li><strong>{{ trans('lang.status') }}:</strong> <span class="badge {{ CR::badge($st) }}">{{ trans('lang.cr_rstatus_' . $st) }}</span></li>
                    @if (!empty($route['notes']))<li class="mt-2" style="white-space:pre-line">{{ mb_substr((string)$route['notes'], 0, 1000) }}</li>@endif
                </ul>
            </div>
        </div>
        <div class="card border">
            <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.cr_handovers') }}</h3></div>
            <div class="card-body">@include('company_routes._handovers_table', ['rows' => $handovers, 'owners' => $owners, 'showRoute' => false])</div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@include('events._datatable')
@endsection
