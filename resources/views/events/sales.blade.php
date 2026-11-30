@extends('layouts.app')
{{-- F5: Event Management > Ticket sales (written by the app; read-only here). --}}
@section('content')
<div class="page-wrapper">
    @include('events._top', ['pageTitle' => trans('lang.event_sales'), 'tab' => 'sales'])
    <div class="container-fluid">
        <div class="card border">
            <div class="card-header border-0">
                <h3 class="text-dark-2 mb-1 h4">{{ trans('lang.event_sales') }} <span class="counter ml-2">{{ count($orders) }}</span></h3>
                <p class="mb-0 text-dark-2">{{ trans('lang.event_sales_help') }}</p>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('event-sales') }}" class="form-inline mb-3" id="eventSalesFilter">
                    <select name="event" class="form-control mr-2 mb-2">
                        <option value="">{{ trans('lang.event_all_events') }}</option>
                        @foreach ($events as $id => $t)<option value="{{ $id }}" {{ $eventId === $id ? 'selected' : '' }}>{{ $t }}</option>@endforeach
                    </select>
                    <select name="status" class="form-control mr-2 mb-2">
                        <option value="">{{ trans('lang.event_all_statuses') }}</option>
                        @foreach (['paid', 'refunded', 'canceled'] as $s)<option value="{{ $s }}" {{ $status === $s ? 'selected' : '' }}>{{ trans('lang.event_order_' . $s) }}</option>@endforeach
                    </select>
                    <button type="submit" class="btn btn-primary mb-2">{{ trans('lang.event_filter') }}</button>
                </form>
                @include('events._totals', ['totals' => $totals])
                @include('events._orders', ['orders' => $orders, 'names' => $names, 'showEvent' => true])
            </div>
        </div>
    </div>
</div>
@endsection
