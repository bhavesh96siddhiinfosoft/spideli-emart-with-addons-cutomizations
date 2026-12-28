@extends('layouts.app')
{{-- Car Rental > Vehicles (R3): every listing posted by the drivers (driver app) and the rental companies (Store panel). A new or
     changed listing waits here "to check"; the admin opens it, checks its documents and approves, refuses (reason) or hides it.
     An approved listing whose insurance has ended is hidden by the rental job. Filters: status, owner, company. --}}
@section('content')
@php use App\Helpers\Rental; use App\Http\Controllers\RentalMarketController as RM; @endphp
<div class="page-wrapper">
    @include('rental_market._top', ['pageTitle' => trans('lang.rm_listing_plural')])
    <div class="container-fluid">
        @include('events._head', ['icon' => 'store.png', 'title' => trans('lang.rm_listing_plural'), 'count' => array_sum($counts), 'stats' => [
            ['<a href="' . e(route('rm.listings', ['status' => 'pending'])) . '">' . e($counts['pending']) . '</a>', trans('lang.rm_listing_pending'), 'events/org_to_pay.png', 'bg--5'],
            ['<a href="' . e(route('rm.listings', ['status' => 'approved'])) . '">' . e($counts['approved']) . '</a>', trans('lang.rm_listing_approved'), 'events/org_active.png', 'bg--6'],
            ['<a href="' . e(route('rm.listings', ['status' => 'refused'])) . '">' . e($counts['refused']) . '</a>', trans('lang.rm_listing_refused'), 'events/org_off.png', 'bg--8'],
            ['<a href="' . e(route('rm.listings', ['status' => 'hidden'])) . '">' . e($counts['hidden']) . '</a>', trans('lang.rm_listing_hidden'), 'events/org_total.png', 'bg--1'],
        ]])
        <div class="table-list">
            <div class="card border">
                <div class="card-header d-flex justify-content-between align-items-center border-0 flex-wrap" style="gap:10px">
                    <div class="card-header-title">
                        <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.rm_listing_list') }}</h3>
                        <p class="mb-0 text-dark-2">{{ trans('lang.rm_listing_help') }}</p>
                    </div>
                    <form method="GET" action="{{ route('rm.listings') }}" id="rm_ls_filter" class="d-flex flex-wrap" style="gap:6px">
                        <select name="status" class="form-control" onchange="this.form.submit()" aria-label="{{ trans('lang.status') }}">
                            <option value="">{{ trans('lang.status') }}: {{ trans('lang.all') }}</option>
                            @foreach (Rental::LISTING_STATUSES as $s)<option value="{{ $s }}" {{ $f['status'] === $s ? 'selected' : '' }}>{{ trans('lang.rm_listing_' . $s) }}</option>@endforeach
                        </select>
                        <select name="owner" class="form-control" onchange="this.form.submit()" aria-label="{{ trans('lang.rm_owner') }}">
                            <option value="">{{ trans('lang.rm_owner') }}: {{ trans('lang.all') }}</option>
                            @foreach (Rental::OWNER_TYPES as $s)<option value="{{ $s }}" {{ $f['owner'] === $s ? 'selected' : '' }}>{{ trans('lang.rm_owner_' . $s) }}</option>@endforeach
                        </select>
                        <select name="company" class="form-control" onchange="this.form.submit()" aria-label="{{ trans('lang.rm_company') }}">
                            <option value="">{{ trans('lang.rm_company') }}: {{ trans('lang.all') }}</option>
                            @foreach ($companies as $cid => $co)<option value="{{ $cid }}" {{ $f['company'] === $cid ? 'selected' : '' }}>{{ $co['name'] ?? $cid }}</option>@endforeach
                        </select>
                    </form>
                </div>
                <div class="card-body">
                    <div class="table-responsive m-t-10">
                        <table id="rmListingTable" class="display nowrap table table-hover table-striped table-bordered table event-datatable" width="100%" data-empty="{{ trans('lang.rm_listing_none') }}">
                            <thead><tr><th class="no-sort">{{ trans('lang.actions') }}</th><th>{{ trans('lang.rm_vehicle') }}</th><th>{{ trans('lang.rm_owner') }}</th><th>{{ trans('lang.rm_vehicle_type') }}</th>
                                <th>{{ trans('lang.rm_modes') }}</th><th>{{ trans('lang.rm_price_day') }}</th><th>{{ trans('lang.rm_insurance_until') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
                            <tbody>
                            @foreach ($rows as $id => $l)
                                @php $st = Rental::listingState($l); $cur = $l['currency'] ?? ''; $end = Rental::insuranceEnd($l); $photo = $l['photos'][0] ?? ''; @endphp
                                <tr id="listing_{{ $id }}">
                                    <td><span class="action-btn"><a href="{{ route('rm.listings.show', $id) }}" title="{{ trans('lang.view') }}"><i class="mdi mdi-eye"></i></a></span></td>
                                    <td><div class="d-flex align-items-center">@if (is_string($photo) && $photo !== '')<img src="{{ $photo }}" alt="" class="mr-2 tr-thumb">@endif
                                        <div><a href="{{ route('rm.listings.show', $id) }}" class="font-semibold">{{ Rental::vehicleName($l) }}</a><div class="text-muted small">{{ $l['location']['city'] ?? '' }}</div></div></div></td>
                                    <td>{{ RM::ownerName($l, $companies, $drivers) }}<div class="text-muted small">{{ trans('lang.rm_owner_' . (($l['ownerType'] ?? '') === 'company' ? 'company' : 'driver')) }}</div></td>
                                    <td>{{ $types[$l['vehicleTypeId'] ?? ''] ?? '' }}</td>
                                    <td>@if (!empty($l['withoutDriver']))<span class="badge badge-light">{{ trans('lang.rm_without_driver') }}</span>@endif @if (!empty($l['withDriver']))<span class="badge badge-light">{{ trans('lang.rm_with_driver') }}</span>@endif @if (is_numeric($l['prices']['hour'] ?? null) && $l['prices']['hour'] > 0)<span class="badge badge-light">{{ trans('lang.rm_hourly') }}</span>@endif</td>
                                    <td>@if (!empty($l['withoutDriver'])){{ Rental::amount($l['prices']['dayNoDriver'] ?? null, $cur) }}@endif @if (!empty($l['withDriver']))<div class="small">{{ trans('lang.rm_with_driver') }}: {{ Rental::amount($l['prices']['dayWithDriver'] ?? null, $cur) }}</div>@endif</td>
                                    <td data-order="{{ $end ? $end->getTimestamp() : 0 }}" class="{{ $end && $end < now() ? 'text-danger' : '' }}">{{ $end ? Rental::display($end, 'd M Y') : '-' }}</td>
                                    <td><span class="badge {{ Rental::badge($st) }}">{{ trans('lang.rm_listing_' . $st) }}</span></td>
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
