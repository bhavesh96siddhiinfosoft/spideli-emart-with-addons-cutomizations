@extends('layouts.app')
{{-- Real Estate > Requests (RE3, RE7): visit, rent, buy and estimate requests, read-only (the owner or the agency
     answers them). A new request unanswered after the region's number of days is shown in red. --}}
@section('content')
@php
    use App\Helpers\RealEstate;
    use App\Http\Controllers\RealEstateController as REC;
@endphp
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => trans('lang.re_request_plural')])
    <div class="container-fluid">
        @include('events._head', ['icon' => 'calendar.png', 'title' => trans('lang.re_request_plural'), 'count' => $counts['all'], 'stats' => [
            ['<a href="' . e(route('re.requests')) . '">' . e($counts['all']) . '</a>', trans('lang.re_request_total'), 'events/ev_orders.png', 'bg--1'],
            ['<a href="' . e(route('re.requests', ['status' => 'new'])) . '">' . e($counts['new']) . '</a>', trans('lang.re_req_new'), 'events/ev_on_sale.png', 'bg--5'],
            [e($counts['overdue']), trans('lang.re_requests_overdue'), 'events/item_off.png', 'bg--8'],
            ['<a href="' . e(route('re.requests', ['reports' => '1'])) . '" id="re_visit_reports_count">' . e($counts['reports']) . '</a>', trans('lang.re_visit_reports_open'), 'events/item_off.png', 'bg--4'],   // F100
        ]])
        <div class="table-list">
            <div class="card border">
                <div class="card-header border-0">
                    <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.re_request_list') }}</h3>
                    <p class="mb-0 text-dark-2">{{ trans('lang.re_request_help') }}</p>
                    <form method="GET" action="{{ route('re.requests') }}" class="form-inline mt-3">
                        <select name="kind" class="form-control mr-2 mb-2">
                            <option value="">{{ trans('lang.re_kind') }}: {{ trans('lang.all') }}</option>
                            @foreach (RealEstate::REQUEST_KINDS as $k)<option value="{{ $k }}" {{ $kind === $k ? 'selected' : '' }}>{{ trans('lang.re_kind_' . $k) }}</option>@endforeach
                        </select>
                        <select name="status" class="form-control mr-2 mb-2">
                            <option value="">{{ trans('lang.status') }}: {{ trans('lang.all') }}</option>
                            @foreach (RealEstate::REQUEST_STATUSES as $s)<option value="{{ $s }}" {{ $status === $s ? 'selected' : '' }}>{{ trans('lang.re_req_' . $s) }}</option>@endforeach
                        </select>
                        <button type="submit" class="btn btn-primary mb-2">{{ trans('lang.re_filter') }}</button>
                    </form>
                </div>
                <div class="card-body">
                    <div class="table-responsive m-t-10">
                        <table id="reRequestTable" class="display nowrap table table-hover table-striped table-bordered table event-datatable" cellspacing="0" width="100%" data-empty="{{ trans('lang.re_no_requests') }}">
                            <thead>
                                <tr>
                                    <th class="no-sort">{{ trans('lang.actions') }}</th>
                                    <th>{{ trans('lang.re_kind') }}</th>
                                    <th>{{ trans('lang.re_property') }}</th>
                                    <th>{{ trans('lang.re_client') }}</th>
                                    <th>{{ trans('lang.re_answered_by') }}</th>
                                    <th>{{ trans('lang.status') }}</th>
                                    <th>{{ trans('lang.re_sent_on') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                            @foreach ($rows as $r)
                                @php $st = $r['status'] ?? 'new'; @endphp
                                <tr class="{{ $r['_overdue'] ? 're-overdue' : '' }}">
                                    <td><span class="action-btn"><a href="{{ route('re.requests.show', $r['id']) }}" data-toggle="tooltip" title="{{ trans('lang.view') }}"><i class="mdi mdi-eye"></i></a></span></td>
                                    <td>{{ trans('lang.re_kind_' . (in_array($r['kind'] ?? '', RealEstate::REQUEST_KINDS, true) ? $r['kind'] : 'visit')) }}
                                        @if (($r['kind'] ?? '') === 'estimate')@php $pay = in_array($r['paymentStatus'] ?? '', RealEstate::PAYMENT_STATUSES, true) ? $r['paymentStatus'] : 'unpaid'; @endphp<div><span class="badge {{ RealEstate::badge($pay) }}">{{ trans('lang.re_pay_' . $pay) }}</span> {{ RealEstate::amount($r['price'] ?? null, $r['currency'] ?? '') }}</div>@endif
                                        @if (App\Helpers\RealEstateVisitFee::hasFee($r))@php $vps = App\Helpers\RealEstateVisitFee::payStatus($r); @endphp<div class="re-visit-fee"><span class="badge {{ ['paid' => 'badge-success', 'paid_outside' => 'badge-success', 'proof_sent' => 'badge-info', 'refunded' => 'badge-secondary'][$vps] ?? 'badge-warning' }}">{{ trans('lang.re_visit_pay_' . $vps) }}</span> {{ RealEstate::amount($r['visitFee']['amount'] ?? null, $r['visitFee']['currency'] ?? '') }}@if (App\Helpers\RealEstateVisitFee::reportOpen($r)) <span class="badge badge-danger">{{ trans('lang.re_visit_report_open') }}</span>@endif</div>@endif</td>
                                    <td>{{ $properties[$r['propertyId'] ?? '']['title'] ?? (($r['kind'] ?? '') === 'estimate' ? trans('lang.re_estimate_own') : '') }}</td>
                                    <td>{{ REC::personName($users[$r['clientId'] ?? ''] ?? null) }}</td>
                                    <td>{{ !empty($r['agencyId']) ? ($agencies[$r['agencyId']]['name'] ?? '') : REC::personName($users[$r['ownerId'] ?? ''] ?? null) }}</td>
                                    <td><span class="badge {{ RealEstate::badge($st) }}">{{ trans('lang.re_req_' . (in_array($st, RealEstate::REQUEST_STATUSES, true) ? $st : 'new')) }}</span>@if ($r['_overdue'])<div class="text-danger small">{{ trans('lang.re_overdue') }}</div>@endif</td>
                                    <td data-order="{{ ($r['createdAt'] ?? null) instanceof DateTimeInterface ? $r['createdAt']->getTimestamp() : 0 }}">{{ RealEstate::display($r['createdAt'] ?? null) }}</td>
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
