@extends('layouts.app')
{{-- Carpool > Drivers: the customers who publish rides (users.carpoolDriver). Their documents are reviewed in the existing
     Document Management screen (documents/review/carpool/{uid}); "may publish" is carpoolActive. --}}
@section('content')
@php
    use App\Helpers\Carpool;
    $cpPerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
@endphp
<div class="page-wrapper">
    @include('carpool._top', ['pageTitle' => trans('lang.cp_driver_plural')])
    <div class="container-fluid">
        @include('events._head', ['icon' => 'users.png', 'title' => trans('lang.cp_driver_plural'), 'count' => $counts['all'], 'stats' => [
            ['<a href="' . e(route('cp.drivers')) . '">' . e($counts['all']) . '</a>', trans('lang.cp_driver_plural'), 'events/org_total.png', 'bg--1'],
            ['<a href="' . e(route('cp.drivers', ['status' => 'pending'])) . '">' . e($counts['pending']) . '</a>', trans('lang.cp_docs_to_check'), 'events/org_to_pay.png', 'bg--5'],
            ['<a href="' . e(route('cp.drivers', ['status' => 'approved'])) . '">' . e($counts['approved']) . '</a>', trans('lang.cp_docs_approved'), 'events/org_active.png', 'bg--6'],
        ]])
        <div class="table-list">
            <div class="card border">
                <div class="card-header border-0">
                    <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.cp_driver_list') }}</h3>
                    <p class="mb-0 text-dark-2">{{ trans('lang.cp_driver_help') }}</p>
                </div>
                <div class="card-body">
                    <div class="table-responsive m-t-10">
                        <table class="display nowrap table table-hover table-striped table-bordered table event-datatable" width="100%" data-empty="{{ trans('lang.cp_no_drivers') }}">
                            <thead>
                                <tr>
                                    <th class="no-sort">{{ trans('lang.actions') }}</th>
                                    <th>{{ trans('lang.cp_driver') }}</th>
                                    <th>{{ trans('lang.cp_documents') }}</th>
                                    <th>{{ trans('lang.cp_vehicle_plural') }}</th>
                                    <th>{{ trans('lang.cp_ride_plural') }}</th>
                                    <th>{{ trans('lang.cp_rating') }}</th>
                                    <th>{{ trans('lang.cp_may_publish') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                            @foreach ($rows as $u)
                                @php
                                    $ok = ($u['carpoolDocumentVerify'] ?? false) === true;
                                    $on = ($u['carpoolActive'] ?? true) !== false;
                                    $cnt = (int)($u['carpoolReviewCount'] ?? 0);
                                @endphp
                                <tr>
                                    <td><span class="action-btn">
                                        @if (in_array('documents.list', $cpPerms))<a href="{{ route('documents.review', ['carpool', $u['id']]) }}" data-toggle="tooltip" title="{{ trans('lang.cp_documents') }}"><i class="fa fa-file"></i></a>@endif
                                        @if (in_array('cp.rides', $cpPerms))<a href="{{ route('cp.rides', ['driver' => $u['id']]) }}" data-toggle="tooltip" title="{{ trans('lang.cp_ride_plural') }}"><i class="mdi mdi-routes"></i></a>@endif
                                    </span></td>
                                    <td><span class="font-semibold">{{ Carpool::personName($u) }}</span><div class="text-muted small">{{ $u['email'] ?? '' }} {{ trim(($u['countryCode'] ?? '') . ' ' . ($u['phoneNumber'] ?? '')) }}</div></td>
                                    <td data-order="{{ $ok ? 1 : 0 }}"><span class="badge {{ $ok ? 'badge-success' : 'badge-warning' }}">{{ $ok ? trans('lang.cp_docs_approved') : trans('lang.cp_docs_to_check') }}</span></td>
                                    <td>{{ (int)($cars[$u['id']]['approved'] ?? 0) }} @if (!empty($cars[$u['id']]['pending']))<span class="text-warning small">(+{{ (int)$cars[$u['id']]['pending'] }} {{ trans('lang.cp_to_check') }})</span>@endif</td>
                                    <td>{{ (int)($rides[$u['id']] ?? 0) }}</td>
                                    <td>{{ $cnt ? number_format((float)($u['carpoolReviewSum'] ?? 0) / $cnt, 1) . ' (' . $cnt . ')' : '' }}</td>
                                    <td data-order="{{ $on ? 1 : 0 }}">@if (in_array('cp.drivers.edit', $cpPerms))<label class="switch"><input type="checkbox" class="event-switch" data-url="{{ route('cp.drivers.toggle', $u['id']) }}" data-field="carpoolActive" {{ $on ? 'checked' : '' }}><span class="slider round"></span></label>@else<span class="badge {{ $on ? 'badge-success' : 'badge-secondary' }}">{{ $on ? trans('lang.yes') : trans('lang.no') }}</span>@endif</td>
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
@include('events._list_js')
@endsection
