@extends('layouts.app')
{{-- Travel > Routes (T2-T5): every company's routes, their classes and prices, the repeating departure times. The companies
     manage them in the Store panel; read only here. --}}
@section('content')
<div class="page-wrapper">
    @include('travel._top', ['pageTitle' => trans('lang.tr_route_plural')])
    <div class="container-fluid">
        @include('carpool._frame_head', ['title' => trans('lang.tr_route_plural'), 'count' => count($routes), 'ri' => 'ri-route-fill', 'countId' => 'tr_routes_count'])
        <div class="table-list">
            <div class="card border">
                <div class="card-header border-0"><h3 class="text-dark-2 mb-2 h4">{{ trans('lang.tr_route_plural') }}</h3><p class="mb-0 text-dark-2">{{ trans('lang.tr_routes_help') }}</p></div>
                <div class="card-body">@include('travel._routes_table', ['routes' => $routes, 'companies' => $companies, 'tableId' => 'tr_routes'])</div>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@include('events._datatable')
@endsection
