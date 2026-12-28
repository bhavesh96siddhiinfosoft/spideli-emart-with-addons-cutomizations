@extends('layouts.app')
{{-- Car Rental > Bookings (R7-R14): made on spideli.com and in the app. Each one: code, vehicle and owner, pick-up and return,
     with or without driver, by the day or the hour, the amount (and the deposit), the payment (paid = held by Spideli, settled =
     paid to the owner, refunded) and the status. Filters: status, owner, the pick-up date range. --}}
@section('content')
@php
    use App\Helpers\Rental;
    $ownerOf = function ($l) use ($companies, $drivers) { return App\Http\Controllers\RentalMarketController::ownerName($l, $companies, $drivers); };
@endphp
<div class="page-wrapper">
    @include('rental_market._top', ['pageTitle' => trans('lang.rm_booking_plural')])
    <div class="container-fluid">
        <form method="GET" action="{{ route('rm.bookings') }}" id="rm_bk_filter" class="admin-top-section">
            <div class="row"><div class="col-12">
                <div class="d-flex top-title-section pb-4 justify-content-between flex-wrap" style="gap:10px">
                    <div class="d-flex top-title-left align-self-center">
                        <span class="icon mr-3"><i class="mdi mdi-car-key" style="font-size:26px;color:var(--admin-panel-color, #ff683a)"></i></span>
                        <h3 class="mb-0">{{ trans('lang.rm_booking_plural') }}</h3>
                        <span class="counter ml-3 total_count" id="rm_bk_count">{{ count($rows) }}</span>
                    </div>
                    <div class="d-flex top-title-right align-self-center flex-wrap" style="gap:6px">
                        <div class="select-box pl-3"><select name="status" class="form-control" onchange="this.form.submit()" aria-label="{{ trans('lang.status') }}">
                            <option value="">{{ trans('lang.status') }}: {{ trans('lang.all') }}</option>
                            @foreach (Rental::BOOKING_STATUSES as $s)<option value="{{ $s }}" {{ $f['status'] === $s ? 'selected' : '' }}>{{ trans('lang.rm_booking_' . $s) }}</option>@endforeach
                        </select></div>
                        <div class="select-box pl-3"><select name="owner" class="form-control" onchange="this.form.submit()" aria-label="{{ trans('lang.rm_owner') }}">
                            <option value="">{{ trans('lang.rm_owner') }}: {{ trans('lang.all') }}</option>
                            @foreach (Rental::OWNER_TYPES as $s)<option value="{{ $s }}" {{ $f['owner'] === $s ? 'selected' : '' }}>{{ trans('lang.rm_owner_' . $s) }}</option>@endforeach
                        </select></div>
                        @include('commodities._daterange', ['form' => 'rm_bk_filter', 'from' => $f['from'], 'to' => $f['to'], 'clearable' => true])
                    </div>
                </div>
            </div></div>
        </form>
        <div class="table-list">
            <div class="card border">
                <div class="card-header border-0"><h3 class="text-dark-2 mb-2 h4">{{ trans('lang.rm_booking_plural') }}</h3><p class="mb-0 text-dark-2">{{ trans('lang.rm_bookings_help') }}</p></div>
                <div class="card-body">
                    @include('rental_market.bookings._table', ['rows' => $rows, 'listings' => $listings, 'ownerOf' => $ownerOf, 'tableId' => 'rm_bookings'])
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
