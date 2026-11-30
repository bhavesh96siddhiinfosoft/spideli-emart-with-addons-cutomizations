@extends('layouts.app')
{{-- F5: the dashboard of an Event section (HomeController, service type event-service). --}}
@section('content')
@php
    use App\Helpers\EventTickets;
    $eventPerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
@endphp
<div class="page-wrapper">
    @include('events._top', ['pageTitle' => trans('lang.event_dashboard') . ($sectionName !== '' ? ' - ' . $sectionName : ''), 'tab' => 'dashboard'])
    <div class="container-fluid">
        <div class="row" id="eventDashboardCounts">
            <div class="col-md-3 col-sm-6 mb-3"><div class="card border h-100"><div class="card-body">
                <div class="text-muted small">{{ trans('lang.event_plural') }}</div><h3 class="mb-0">{{ $eventCount }}</h3>
                <div class="small text-muted">{{ $publishedCount }} {{ trans('lang.event_published_word') }}</div>
            </div></div></div>
            <div class="col-md-3 col-sm-6 mb-3"><div class="card border h-100"><div class="card-body">
                <div class="text-muted small">{{ trans('lang.event_upcoming') }}</div><h3 class="mb-0">{{ $upcomingCount }}</h3>
            </div></div></div>
            <div class="col-md-3 col-sm-6 mb-3"><div class="card border h-100"><div class="card-body">
                <div class="text-muted small">{{ trans('lang.event_tickets_sold') }}</div><h3 class="mb-0">{{ $ticketsSold }}</h3>
            </div></div></div>
        </div>
        @include('events._totals', ['totals' => $totals])

        <div class="card border mb-4">
            <div class="card-header border-0 d-flex justify-content-between align-items-center">
                <h3 class="text-dark-2 mb-0 h4">{{ trans('lang.event_upcoming') }}</h3>
                @if (in_array('events', $eventPerms))<a href="{{ route('events') }}">{{ trans('lang.event_see_all') }}</a>@endif
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead><tr><th>{{ trans('lang.event_singular') }}</th><th>{{ trans('lang.event_date') }}</th><th>{{ trans('lang.event_venue') }}</th><th>{{ trans('lang.event_tickets_sold') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
                        <tbody>
                        @forelse ($upcoming as $e)
                            <tr>
                                <td>@if (in_array('events', $eventPerms))<a href="{{ route('events.show', $e['id']) }}">{{ $e['title'] ?? '' }}</a>@else{{ $e['title'] ?? '' }}@endif</td>
                                <td>{{ EventTickets::display($e['startAt'] ?? null, $e['timezone'] ?? null) }}</td>
                                <td>{{ $e['venueName'] ?? '' }}</td>
                                <td>{{ (int)($e['ticketsSold'] ?? 0) }} / {{ (int)($e['totalQuantity'] ?? 0) }}</td>
                                <td>@include('events._pill', ['state' => EventTickets::availability($e)])</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted">{{ trans('lang.event_none_upcoming') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @if (in_array('event.sales', $eventPerms))
            <div class="card border mb-4">
                <div class="card-header border-0 d-flex justify-content-between align-items-center">
                    <h3 class="text-dark-2 mb-0 h4">{{ trans('lang.event_latest_sales') }}</h3>
                    <a href="{{ route('event-sales') }}">{{ trans('lang.event_see_all') }}</a>
                </div>
                <div class="card-body">
                    @include('events._orders', ['orders' => $latest, 'names' => $names, 'showEvent' => true])
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
