@extends('layouts.app')
{{-- Company Owners > Company routes (Carpool OF3 c, user 9 Dec): the routes delivery companies publish in the driver app,
     with their price per kg and their room; open one to see the parcel orders handed to it. --}}
@section('content')
@php use App\Helpers\CompanyRoutes as CR; @endphp
<div class="page-wrapper">
    @include('company_routes._top', ['pageTitle' => trans('lang.cr_routes')])
    <div class="container-fluid">
        {{-- the panel's list frame (user, 11 Dec, D29: as the Vehicle Make page) --}}
        @include('carpool._frame_head', ['title' => trans('lang.cr_routes'), 'count' => count($rows), 'ri' => 'ri-route-fill', 'countId' => 'cr_routes_count'])
        <div class="table-list">
        <div class="card border">
            <div class="card-header d-flex justify-content-between align-items-start flex-wrap border-0" style="gap:10px">
                <div class="card-header-title">
                <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.cr_routes') }}</h3>
                <p class="mb-0 text-dark-2">{{ trans('lang.cr_routes_help') }}</p>
                </div>
                <form method="GET" action="{{ route('company.routes') }}" class="form-inline card-header-right" id="cr_filter">
                    <select name="status" class="form-control mr-2 mb-2" onchange="this.form.submit()">
                        <option value="">{{ trans('lang.status') }}: {{ trans('lang.all') }}</option>
                        @foreach (CR::ROUTE_STATUSES as $s)<option value="{{ $s }}" {{ $status === $s ? 'selected' : '' }}>{{ trans('lang.cr_rstatus_' . $s) }}</option>@endforeach
                    </select>
                    <a href="{{ route('company.handovers') }}" class="btn btn-sm btn-outline-primary mb-2">{{ trans('lang.cr_handovers') }}</a>
                </form>
            </div>
            <div class="card-body">
                <div class="table-responsive m-t-10">
                    <table class="display nowrap table table-hover table-striped table-bordered event-datatable" width="100%" id="cr_routes" data-empty="{{ trans('lang.cr_no_routes') }}">
                        <thead><tr><th>{{ trans('lang.cr_route') }}</th><th>{{ trans('lang.cr_departure') }}</th><th>{{ trans('lang.cr_company') }}</th><th>{{ trans('lang.cr_room') }}</th><th>{{ trans('lang.cr_price_per_kg') }}</th><th>{{ trans('lang.cr_handovers') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
                        <tbody>
                        @foreach ($rows as $r)
                            @php $st = in_array($r['status'] ?? '', CR::ROUTE_STATUSES, true) ? $r['status'] : 'published'; @endphp
                            <tr id="route_{{ $r['id'] }}">
                                <td><a href="{{ route('company.routes.show', $r['id']) }}">{{ CR::place($r['from'] ?? '') }} → {{ CR::place($r['to'] ?? '') }}</a></td>
                                <td data-order="{{ ($r['departureAt'] ?? null) instanceof DateTimeInterface ? $r['departureAt']->getTimestamp() : 0 }}">{{ CR::display($r['departureAt'] ?? null) }}</td>
                                <td>{{ CR::companyName($owners[$r['ownerId'] ?? ''] ?? null) }}</td>
                                <td>{{ rtrim(rtrim(number_format((float)($r['bookedKg'] ?? 0), 2, '.', ''), '0'), '.') }} / {{ rtrim(rtrim(number_format((float)($r['capacityKg'] ?? 0), 2, '.', ''), '0'), '.') }} kg</td>
                                <td>{{ CR::amount($r['pricePerKg'] ?? null, $r['currency'] ?? '') }}</td>
                                <td>{{ (int)($counts[$r['id']] ?? 0) }}</td>
                                <td><span class="badge {{ CR::badge($st) }}">{{ trans('lang.cr_rstatus_' . $st) }}</span></td>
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
