@extends('layouts.app')
{{-- Carpool > Cars (carpool_vehicles): the drivers' cars, those to check first. --}}
@section('content')
@php
    use App\Helpers\Carpool;
@endphp
<div class="page-wrapper">
    @include('carpool._top', ['pageTitle' => trans('lang.cp_vehicle_plural')])
    <div class="container-fluid">
        @include('events._head', ['icon' => 'store.png', 'title' => trans('lang.cp_vehicle_plural'), 'count' => $total, 'stats' => [
            ['<a href="' . e(route('cp.vehicles')) . '">' . e($total) . '</a>', trans('lang.cp_vehicle_plural'), 'events/org_total.png', 'bg--1'],
            ['<a href="' . e(route('cp.vehicles', ['status' => 'pending'])) . '">' . e($counts['pending']) . '</a>', trans('lang.cp_vehicle_status_pending'), 'events/org_to_pay.png', 'bg--5'],
            ['<a href="' . e(route('cp.vehicles', ['status' => 'approved'])) . '">' . e($counts['approved']) . '</a>', trans('lang.cp_vehicle_status_approved'), 'events/org_active.png', 'bg--6'],
            ['<a href="' . e(route('cp.vehicles', ['status' => 'refused'])) . '">' . e($counts['refused']) . '</a>', trans('lang.cp_vehicle_status_refused'), 'events/org_off.png', 'bg--8'],
        ]])
        <div class="table-list">
            <div class="card border">
                <div class="card-header border-0"><h3 class="text-dark-2 mb-2 h4">{{ trans('lang.cp_vehicle_list') }}</h3><p class="mb-0 text-dark-2">{{ trans('lang.cp_vehicle_help') }}</p></div>
                <div class="card-body">
                    <div class="table-responsive m-t-10">
                        <table class="display nowrap table table-hover table-striped table-bordered table event-datatable" width="100%" data-empty="{{ trans('lang.cp_no_vehicles') }}">
                            <thead><tr><th class="no-sort">{{ trans('lang.actions') }}</th><th>{{ trans('lang.cp_car') }}</th><th>{{ trans('lang.cp_plate') }}</th><th>{{ trans('lang.cp_driver') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
                            <tbody>
                            @foreach ($rows as $v)
                                @php $st = in_array($v['status'] ?? '', Carpool::VEHICLE_STATUSES, true) ? $v['status'] : 'pending'; $ph = is_array($v['photos'] ?? null) && $v['photos'] ? (string)reset($v['photos']) : ''; @endphp
                                <tr>
                                    <td><span class="action-btn"><a href="{{ route('cp.vehicles.show', $v['id']) }}" data-toggle="tooltip" title="{{ trans('lang.view') }}"><i class="mdi mdi-eye"></i></a></span></td>
                                    <td><div class="d-flex align-items-center">@if ($ph !== '')<img src="{{ $ph }}" alt="" class="mr-2 cp-thumb">@endif
                                        <div><a href="{{ route('cp.vehicles.show', $v['id']) }}" class="font-semibold">{{ trim(($v['makeName'] ?? '') . ' ' . ($v['modelName'] ?? '')) }}</a><div class="text-muted small">{{ $v['color'] ?? '' }} {{ $v['year'] ?? '' }}</div></div></div></td>
                                    <td>{{ $v['plateNumber'] ?? '' }}</td>
                                    <td>{{ Carpool::personName($users[$v['userId'] ?? ''] ?? null) }}</td>
                                    <td data-order="{{ $st === 'pending' ? 0 : 1 }}"><span class="badge {{ Carpool::badge($st) }}">{{ trans('lang.cp_vehicle_status_' . $st) }}</span></td>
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
