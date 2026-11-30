@extends('layouts.app')
{{-- F5: Event Management > Ticket sales (written by the purchase; read-only here), laid out like the Stores list. --}}
@section('content')
<div class="page-wrapper">
    @include('events._top', ['pageTitle' => trans('lang.event_sales')])
    <div class="container-fluid">
        @include('events._head', ['icon' => 'total_payment.png', 'title' => trans('lang.event_sales'), 'count' => count($orders)])
        @include('events._totals', ['totals' => $totals])
        <div class="table-list">
            <div class="row">
                <div class="col-12">
                    <div class="card border">
                        <div class="card-header d-flex justify-content-between align-items-center border-0">
                            <div class="card-header-title">
                                <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.event_sales_list') }}</h3>
                                <p class="mb-0 text-dark-2">{{ trans('lang.event_sales_help') }}</p>
                            </div>
                            <div class="card-header-right d-flex align-items-center">
                                <form method="GET" action="{{ route('event-sales') }}" class="d-flex align-items-center" id="eventSalesFilter">
                                    <div class="select-box pl-3">
                                        <select name="event" class="form-control" onchange="this.form.submit()">
                                            <option value="">{{ trans('lang.event_all_events') }}</option>
                                            @foreach ($events as $id => $t)<option value="{{ $id }}" {{ $eventId === $id ? 'selected' : '' }}>{{ $t }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div class="select-box pl-3 mr-3">
                                        <select name="status" class="form-control" onchange="this.form.submit()">
                                            <option value="">{{ trans('lang.event_all_statuses') }}</option>
                                            @foreach (['paid', 'refunded', 'canceled'] as $s)<option value="{{ $s }}" {{ $status === $s ? 'selected' : '' }}>{{ trans('lang.event_order_' . $s) }}</option>@endforeach
                                        </select>
                                    </div>
                                </form>
                            </div>
                        </div>
                        <div class="card-body">
                            @include('events._orders', ['orders' => $orders, 'names' => $names, 'showEvent' => true, 'tableId' => 'eventSalesTable'])
                        </div>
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
