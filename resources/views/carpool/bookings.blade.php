@extends('layouts.app')
{{-- Carpool > Bookings (carpool_bookings): every passenger's seats, with the payment; a red list of the gateway payments
     that could not be recorded (carpool_checkouts paid_not_credited, as #114). --}}
@section('content')
@php
    use App\Helpers\Carpool;
@endphp
<div class="page-wrapper">
    @include('carpool._top', ['pageTitle' => trans('lang.cp_booking_plural')])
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
        <div class="table-list">
            <div class="card border">
                <div class="card-header border-0">
                    <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.cp_booking_list') }} <span class="counter ml-2">{{ $total }}</span></h3>
                    <form method="GET" action="{{ route('cp.bookings') }}" class="form-inline mt-2">
                        <select name="status" class="form-control mr-2 mb-2">
                            <option value="">{{ trans('lang.status') }}: {{ trans('lang.all') }}</option>
                            @foreach (Carpool::BOOKING_STATUSES as $s)<option value="{{ $s }}" {{ $status === $s ? 'selected' : '' }}>{{ trans('lang.cp_booking_' . $s) }}</option>@endforeach
                        </select>
                        <select name="payment" class="form-control mr-2 mb-2">
                            <option value="">{{ trans('lang.cp_payment') }}: {{ trans('lang.all') }}</option>
                            @foreach (Carpool::PAYMENT_STATUSES as $s)<option value="{{ $s }}" {{ $payment === $s ? 'selected' : '' }}>{{ trans('lang.cp_pay_' . $s) }}</option>@endforeach
                        </select>
                        <button type="submit" class="btn btn-primary mb-2">{{ trans('lang.cp_filter') }}</button>
                    </form>
                </div>
                <div class="card-body">
                    @include('carpool._bookings_table', ['rows' => $rows, 'users' => $users, 'rides' => $rides, 'showRide' => true])
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@include('events._datatable')
@include('carpool._js')
@endsection
