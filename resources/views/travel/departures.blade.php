@extends('layouts.app')
{{-- Travel > Departures (T5): made each day from the routes' times for the next days (travel:departures); the seats sold per
     class, the status (scheduled, cancelled by the company, departed). Filters: status, the date range picker; none: from
     yesterday on. Read only. --}}
@section('content')
@php use App\Helpers\Travel; @endphp
<div class="page-wrapper">
    @include('travel._top', ['pageTitle' => trans('lang.tr_departure_plural')])
    <div class="container-fluid">
        <form method="GET" action="{{ route('tr.departures') }}" id="tr_dep_filter" class="admin-top-section">
            <div class="row"><div class="col-12">
                <div class="d-flex top-title-section pb-4 justify-content-between flex-wrap" style="gap:10px">
                    <div class="d-flex top-title-left align-self-center">
                        <span class="icon mr-3"><i class="ri-calendar-schedule-fill" style="font-size:26px;color:var(--admin-panel-color, #ff683a)"></i></span>
                        <h3 class="mb-0">{{ trans('lang.tr_departure_plural') }}</h3>
                        <span class="counter ml-3 total_count" id="tr_dep_count">{{ count($rows) }}</span>
                    </div>
                    <div class="d-flex top-title-right align-self-center flex-wrap" style="gap:6px">
                        <div class="select-box pl-3"><select name="status" class="form-control" onchange="this.form.submit()" aria-label="{{ trans('lang.status') }}">
                            <option value="">{{ trans('lang.status') }}: {{ trans('lang.all') }}</option>
                            @foreach (Travel::DEPARTURE_STATUSES as $s)<option value="{{ $s }}" {{ $status === $s ? 'selected' : '' }}>{{ trans('lang.tr_departure_' . $s) }}</option>@endforeach
                        </select></div>
                        @include('commodities._daterange', ['form' => 'tr_dep_filter', 'from' => $from, 'to' => $to, 'clearable' => true])
                    </div>
                </div>
            </div></div>
        </form>
        <div class="table-list">
            <div class="card border">
                <div class="card-header border-0"><h3 class="text-dark-2 mb-2 h4">{{ trans('lang.tr_departure_plural') }}</h3><p class="mb-0 text-dark-2">{{ trans('lang.tr_departures_help') }}</p></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="display nowrap table table-hover table-striped table-bordered event-datatable" width="100%" id="tr_departures" data-empty="{{ trans('lang.tr_departure_none') }}">
                            <thead><tr><th>{{ trans('lang.tr_departure') }}</th><th>{{ trans('lang.tr_route') }}</th><th>{{ trans('lang.tr_company') }}</th><th>{{ trans('lang.tr_seats_by_class') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
                            <tbody>
                            @foreach ($rows as $d)
                                @php $st = in_array($d['status'] ?? '', Travel::DEPARTURE_STATUSES, true) ? $d['status'] : 'scheduled'; @endphp
                                <tr id="dep_{{ $d['id'] }}">
                                    <td data-order="{{ ($d['departAt'] ?? null) instanceof DateTimeInterface ? $d['departAt']->getTimestamp() : 0 }}">{{ $d['date'] ?? '' }} {{ $d['time'] ?? '' }}<div class="small text-muted">{{ $d['zone'] ?? '' }}</div></td>
                                    <td>{{ Travel::place($d['from'] ?? '') }} → {{ Travel::place($d['to'] ?? '') }}</td>
                                    <td>{{ $companies[$d['companyId'] ?? '']['name'] ?? '' }}</td>
                                    <td style="white-space:normal">@foreach ((array)($d['classes'] ?? []) as $c)<div>{{ $c['name'] ?? '' }}: {{ (int)(($d['booked'] ?? [])[$c['key'] ?? ''] ?? 0) }} / {{ (int)($c['seats'] ?? 0) }}</div>@endforeach</td>
                                    <td><span class="badge {{ Travel::badge($st) }}">{{ trans('lang.tr_departure_' . $st) }}</span></td>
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
@stack('com_scripts')
@endsection
