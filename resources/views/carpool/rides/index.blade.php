@extends('layouts.app')
{{-- Carpool > Rides (Poolmate's Rides menu): every ride published by the customers (carpool_rides), the latest
     first; open one to see its passengers, their payments and the reviews. --}}
@section('content')
@php
    use App\Helpers\Carpool;
    $q = function ($k, $v) use ($status, $driver) { return route('cp.rides', array_filter(['status' => $status, 'driver' => $driver, $k => $v], 'strlen')); };
@endphp
<div class="page-wrapper">
    @include('carpool._top', ['pageTitle' => trans('lang.cp_ride_plural')])
    <div class="container-fluid">
        @if ($unrecorded)
            <div class="alert alert-danger" id="cp_unrecorded">
                <strong>{{ trans('lang.cp_unrecorded_title') }}</strong>
                <div class="small mb-2">{{ trans('lang.cp_unrecorded_text') }}</div>
                <ul class="mb-0 pl-3">
                    @foreach ($unrecorded as $c)
                        <li>{{ $c['id'] }} · {{ Carpool::amount($c['amount'] ?? null, $c['currency'] ?? '') }} · {{ $c['method'] ?? '' }} {{ $c['paymentReference'] ?? '' }} · {{ Carpool::display($c['updatedAt'] ?? ($c['createdAt'] ?? null)) }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        {{-- D11 (user, 9 Dec): rides the driver never finished wait for the admin --}}
        @if ($notFinished > 0)
            <div class="alert alert-warning" id="cp_not_finished"><strong>{{ trans('lang.cp_not_finished_title', ['n' => $notFinished]) }}</strong>
                <div class="small">{{ trans('lang.cp_not_finished_text', ['h' => App\Helpers\Carpool::NOT_FINISHED_HOURS]) }} @if ($status !== 'not_finished')<a href="{{ $q('status', 'not_finished') }}">{{ trans('lang.cp_not_finished_show') }}</a>@endif</div></div>
        @endif
        @if ($status === 'not_finished')<p class="mb-2"><span class="badge badge-warning">{{ trans('lang.cp_not_finished_filter') }}</span> <a href="{{ $q('status', '') }}" class="small">{{ trans('lang.all') }}</a></p>@endif
        @include('events._head', ['icon' => 'building-four.png', 'title' => trans('lang.cp_ride_plural'), 'count' => $total, 'stats' => [
            ['<a href="' . e($q('status', 'published')) . '">' . e($counts['published']) . '</a>', trans('lang.cp_status_published'), 'events/ev_on_sale.png', 'bg--1'],
            ['<a href="' . e($q('status', 'ongoing')) . '">' . e($counts['ongoing']) . '</a>', trans('lang.cp_status_ongoing'), 'events/ev_total.png', 'bg--5'],
            ['<a href="' . e($q('status', 'completed')) . '">' . e($counts['completed']) . '</a>', trans('lang.cp_status_completed'), 'events/cat_active.png', 'bg--6'],
            ['<a href="' . e($q('status', 'cancelled')) . '">' . e($counts['cancelled']) . '</a>', trans('lang.cp_status_cancelled'), 'events/item_off.png', 'bg--8'],
        ]])
        <div class="table-list">
            <div class="card border">
                <div class="card-header border-0">
                    <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.cp_ride_list') }}
                        @if ($driver !== '')<span class="badge badge-info">{{ Carpool::personName($users[$driver] ?? null) ?: $driver }}</span> <a href="{{ $q('driver', '') }}" class="small">{{ trans('lang.all') }}</a>@endif</h3>
                    <p class="mb-0 text-dark-2">{{ trans('lang.cp_ride_help') }}</p>
                </div>
                <div class="card-body">
                    <div class="table-responsive m-t-10">
                        <table class="display nowrap table table-hover table-striped table-bordered table event-datatable" width="100%" data-empty="{{ trans('lang.cp_no_rides') }}">
                            <thead><tr><th class="no-sort">{{ trans('lang.actions') }}</th><th>{{ trans('lang.cp_route') }}</th><th>{{ trans('lang.cp_departure') }}</th><th>{{ trans('lang.cp_driver') }}</th><th>{{ trans('lang.cp_seats') }}</th><th>{{ trans('lang.cp_price_per_seat') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
                            <tbody>
                            @foreach ($rows as $r)
                                @php $st = in_array($r['status'] ?? '', Carpool::RIDE_STATUSES, true) ? $r['status'] : 'published'; @endphp
                                <tr>
                                    <td><span class="action-btn"><a href="{{ route('cp.rides.show', $r['id']) }}" data-toggle="tooltip" title="{{ trans('lang.view') }}"><i class="mdi mdi-eye"></i></a></span></td>
                                    <td style="white-space:normal"><a href="{{ route('cp.rides.show', $r['id']) }}" class="font-semibold">{{ Carpool::place($r['from'] ?? '') }} → {{ Carpool::place($r['to'] ?? '') }}</a>
                                        @if (!empty($r['stopOvers']) && is_array($r['stopOvers']))<div class="text-muted small">{{ trans('lang.cp_via') }} {{ implode(', ', array_filter(array_map([Carpool::class, 'place'], $r['stopOvers']))) }}</div>@endif</td>
                                    <td data-order="{{ ($r['departureAt'] ?? null) instanceof DateTimeInterface ? $r['departureAt']->getTimestamp() : 0 }}">{{ Carpool::display($r['departureAt'] ?? null) }}</td>
                                    <td>{{ Carpool::personName($users[$r['driverId'] ?? ''] ?? null) }}</td>
                                    <td>{{ (int)($r['bookedSeats'] ?? 0) }} / {{ (int)($r['totalSeats'] ?? 0) }}</td>
                                    <td>{{ Carpool::amount($r['pricePerSeat'] ?? null, $r['currency'] ?? '') }}</td>
                                    <td><span class="badge {{ Carpool::badge($st) }}">{{ trans('lang.cp_status_' . $st) }}</span></td>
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
