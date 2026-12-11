@extends('layouts.app')
{{-- Company Owners > Handovers (Carpool OF3 c, user 9 Dec): the parcel orders one delivery company hands to another's route.
     Spideli holds company A's money once B accepts, pays B (minus the commission) when the order is completed, refunds A
     otherwise; the admin may cancel (A refunded) or mark delivered (B paid). --}}
@section('content')
@php use App\Helpers\CompanyRoutes as CR; @endphp
<div class="page-wrapper">
    @include('company_routes._top', ['pageTitle' => trans('lang.cr_handovers'), 'crumbs' => [trans('lang.cr_routes') => route('company.routes')]])
    <div class="container-fluid">
        <div class="card border">
            <div class="card-header border-0">
                <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.cr_handovers') }}</h3>
                <p class="mb-0 text-dark-2">{{ trans('lang.cr_handovers_help') }}</p>
                <form method="GET" action="{{ route('company.handovers') }}" class="form-inline mt-3" id="cr_ho_filter">
                    <select name="status" class="form-control mr-2 mb-2" onchange="this.form.submit()">
                        <option value="">{{ trans('lang.status') }}: {{ trans('lang.all') }}</option>
                        @foreach (CR::STATUSES as $s)<option value="{{ $s }}" {{ $status === $s ? 'selected' : '' }}>{{ trans('lang.cr_status_' . $s) }}</option>@endforeach
                    </select>
                </form>
            </div>
            <div class="card-body">@include('company_routes._handovers_table', ['rows' => $rows, 'owners' => $owners, 'routes' => $routes, 'showRoute' => true])</div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@include('events._datatable')
@endsection
