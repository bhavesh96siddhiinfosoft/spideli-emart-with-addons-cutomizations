@extends('layouts.app')
{{-- Travel > Transport companies > one company (T1): its details, Spideli's commission (T9), its fees and the tickets' validity
     (T13), the verification (approve / refuse / back to pending), the documents the region asks for (approve / refuse / upload:
     the Real Estate documents table), its login, its routes, what it sold through Spideli and its withdrawals. --}}
@section('content')
@php
    use App\Helpers\Travel;
    use App\Helpers\RealEstate;
    $perms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $canEdit = in_array('tr.companies.edit', $perms);
    $vs = Travel::verification($company);
    $feeLabel = function ($f) use ($currency) {
        if (!is_array($f) || !in_array($f['type'] ?? '', Travel::COMMISSION_TYPES, true) || !is_numeric($f['value'] ?? null)) { return trans('lang.tr_not_set'); }
        return $f['type'] === 'percentage' ? rtrim(rtrim(number_format((float)$f['value'], 2, '.', ''), '0'), '.') . ' %' : Travel::amount($f['value'], $currency);
    };
@endphp
<div class="page-wrapper">
    @include('travel._top', ['pageTitle' => trans('lang.tr_company_details') . ' - ' . ($company['name'] ?? ''), 'crumbs' => [trans('lang.tr_company_plural') => route('tr.companies')]])
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-7">
                <div class="card border">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="text-dark-2 mb-0 h4">{{ $company['name'] ?? '' }}
                            @php $verified = Travel::verification($company) === 'approved' && ($company['isDocumentVerify'] ?? false) === true; $badge = $verified ? trans('lang.verified') : trans('lang.not_verified'); @endphp
                            <i class="mdi mdi-verified {{ $verified ? 'spideli-verified-badge' : 'spideli-unverified-badge' }}" id="tr_badge" data-toggle="tooltip" title="{{ $badge }}" data-bs-original-title="{{ $badge }}"></i>
                            @if (($company['isActive'] ?? true) === false)<span class="badge badge-secondary" id="tr_suspended">{{ trans('lang.tr_suspended') }}</span>@endif</h3>
                        @if ($canEdit)<a class="btn btn-sm btn-primary" href="{{ route('tr.companies.edit', $company['id']) }}"><i class="mdi mdi-lead-pencil"></i> {{ trans('lang.edit') }}</a>@endif
                    </div>
                    <div class="card-body">
                        @if (!empty($company['logo']) || $placeholder !== '')<img src="{{ !empty($company['logo']) ? $company['logo'] : $placeholder }}" alt="" class="mb-3 rounded" style="max-width:120px" @if ($placeholder !== '') onerror="this.onerror=null;this.src='{{ $placeholder }}'" @endif>@endif
                        <ul class="list-unstyled tr-info-list" id="tr_company_info">
                            <li class="d-flex mb-2"><label>{{ trans('lang.tr_legal_name') }}</label><span>{{ $company['legalName'] ?? '' }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.tr_registration_number') }}</label><span>{{ $company['registrationNumber'] ?? '' }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.tr_licence_number') }}</label><span>{{ $company['licenceNumber'] ?? '' }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.tr_region') }}</label><span>{{ $regionName }} {{ $currency !== '' ? '(' . $currency . ')' : '' }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.tr_commission') }}</label><span id="tr_rate">{{ RealEstate::rateLabel($rate, $currency) }} <span class="text-muted small">({{ trans('lang.tr_commission_source_' . $rate['source']) }})</span></span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.tr_rebookingFee') }}</label><span>{{ $feeLabel($company['rebookingFee'] ?? null) }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.tr_rescheduleFee') }}</label><span>{{ $feeLabel($company['rescheduleFee'] ?? null) }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.tr_validity_days') }}</label><span id="tr_validity">{{ is_numeric($company['validityDays'] ?? null) ? trans('lang.tr_n_days', ['n' => (int)$company['validityDays']]) : trans('lang.tr_n_days', ['n' => $settings['validityDays']]) . ' (' . trans('lang.tr_region_default') . ')' }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.email') }}</label><span>{{ $company['email'] ?? '' }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.phone') }}</label><span>{{ RealEstate::phone($company['phone'] ?? '') }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.address') }}</label><span>{{ trim(($company['address'] ?? '') . (!empty($company['city']) ? ', ' . $company['city'] : '')) }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.tr_login') }}</label><span>{{ $account ? trim(($account['firstName'] ?? '') . ' ' . ($account['lastName'] ?? '')) . ' · ' . ($account['email'] ?? '') : '-' }}@if ($account && is_numeric($account['wallet_amount'] ?? null))<div class="small text-muted">{{ trans('lang.tr_wallet') }}: {{ Travel::amount($account['wallet_amount'], $currency) }}</div>@endif</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.description') }}</label><span style="white-space:pre-line">{{ $company['description'] ?? '' }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.tr_created') }}</label><span>{{ Travel::display($company['createdAt'] ?? null) }}</span></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card border">
                    <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.tr_verification') }}</h3></div>
                    <div class="card-body" id="tr_verify_box">
                        <p><span class="badge {{ Travel::badge($vs) }}" style="font-size:14px">{{ trans('lang.tr_review_' . $vs) }}</span>
                            @if (!empty($company['verification']['by']))<span class="text-muted small ml-2">{{ $company['verification']['by'] }} · {{ Travel::display($company['verification']['at'] ?? null) }}</span>@endif</p>
                        @if ($vs === 'refused' && !empty($company['verification']['reason']))<p class="text-danger">{{ $company['verification']['reason'] }}</p>@endif
                        <p class="text-muted small">@if ($docState['complete']){{ trans('lang.tr_docs_all_approved') }}@else{{ trans('lang.tr_docs_state', ['missing' => count($docState['missing']), 'pending' => $docState['pending'], 'refused' => $docState['refused']]) }}@endif</p>
                        @if ($canEdit)
                            @if ($vs !== 'approved')
                                <form method="POST" action="{{ route('tr.companies.verify', $company['id']) }}" class="d-inline">@csrf<input type="hidden" name="action" value="approve">
                                    <button type="submit" class="btn btn-success" id="tr_approve" {{ $docState['complete'] ? '' : 'disabled' }} title="{{ $docState['complete'] ? '' : trans('lang.tr_docs_incomplete') }}"><i class="mdi mdi-check-decagram"></i> {{ trans('lang.tr_approve_company') }}</button></form>
                            @endif
                            @if ($vs !== 'refused')
                                <form method="POST" action="{{ route('tr.companies.verify', $company['id']) }}" class="d-inline re-refuse-form">@csrf<input type="hidden" name="action" value="refuse"><input type="hidden" name="reason" value="">
                                    <button type="submit" class="btn btn-danger" id="tr_refuse"><i class="mdi mdi-close"></i> {{ trans('lang.tr_refuse') }}</button></form>
                            @endif
                            @if ($vs !== 'pending')
                                <form method="POST" action="{{ route('tr.companies.verify', $company['id']) }}" class="d-inline">@csrf<input type="hidden" name="action" value="reset">
                                    <button type="submit" class="btn btn-default"><i class="mdi mdi-undo"></i> {{ trans('lang.tr_back_to_pending') }}</button></form>
                            @endif
                        @endif
                    </div>
                </div>
                <div class="card border" id="tr_sold">
                    <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.tr_sold_through_spideli') }}</h3></div>
                    <div class="card-body">
                        <ul class="list-unstyled tr-info-list mb-0">
                            <li class="d-flex mb-2"><label>{{ trans('lang.tr_booking_plural') }}</label><span>{{ $sold['count'] }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.tr_amount_paid') }}</label><span>{{ Travel::amount($sold['amount'], $currency) }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.tr_commission_taken') }}</label><span>{{ Travel::amount($sold['commission'], $currency) }}</span></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border">
            <div class="card-header"><h3 class="text-dark-2 mb-1 h4">{{ trans('lang.tr_documents') }}</h3><p class="mb-0 text-muted">{{ trans('lang.tr_documents_help') }}</p></div>
            <div class="card-body">
                {{-- Document Management, "Document for" = Transport company (user, 22 Dec); checked on the shared review page --}}
                @if (!$docState['asked'])
                    <p class="text-muted mb-0" id="tr_no_docs_asked">{{ trans('lang.tr_no_docs_asked') }} @if (in_array('documents.create', $perms ?? [], true))<a href="{{ route('documents.create') }}">{{ trans('lang.tr_create_document') }}</a>@endif</p>
                @else
                    <table class="table table-bordered mb-2" id="tr_docs">
                        <thead><tr><th>{{ trans('lang.tr_document') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
                        <tbody>
                        @foreach ($docState['rows'] as $d)
                            @php $dst = ['missing' => 'missing', 'uploaded' => 'pending', 'approved' => 'approved', 'rejected' => 'refused'][$d['status']]; @endphp
                            <tr><td>{{ $d['title'] }} <span class="text-danger">*</span></td><td><span class="badge {{ Travel::badge($dst) }}">{{ trans('lang.tr_doc_' . $d['status']) }}</span></td></tr>
                        @endforeach
                        </tbody>
                    </table>
                @endif
                @if (!empty($company['authorId']) && in_array('documents.list', $perms ?? [], true))
                    <a href="{{ route('documents.review', ['travel', $company['authorId']]) }}" class="btn btn-primary" id="tr_verify_docs"><i class="mdi mdi-file-check"></i> {{ trans('lang.tr_verify_documents') }}</a>
                @endif
            </div>
        </div>

        <div class="card border" id="tr_company_routes">
            <div class="card-header"><h3 class="text-dark-2 mb-1 h4">{{ trans('lang.tr_route_plural') }}</h3><p class="mb-0 text-muted">{{ trans('lang.tr_routes_by_company') }}</p></div>
            <div class="card-body">
                @include('travel._routes_table', ['routes' => $routes, 'companies' => [$company['id'] => $company], 'tableId' => 'tr_company_routes_table'])
            </div>
        </div>

        <div class="card border" id="tr_company_withdrawals">
            <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.tr_withdrawal_plural') }}
                @if (in_array('tr.withdrawals', $perms, true))<a href="{{ route('tr.withdrawals') }}" class="btn btn-sm btn-outline-primary float-right">{{ trans('lang.tr_wd_open_list') }}</a>@endif</h3></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="display nowrap table table-hover table-striped table-bordered event-datatable" width="100%" id="tr_company_wd" data-empty="{{ trans('lang.tr_wd_none') }}">
                        <thead><tr><th>{{ trans('lang.tr_sent_on') }}</th><th>{{ trans('lang.amount') }}</th><th>{{ trans('lang.tr_wd_method') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
                        <tbody>
                        @foreach ($withdrawals as $w)
                            @php $ws = in_array($w['status'] ?? '', App\Helpers\TravelWithdrawal::STATUSES, true) ? $w['status'] : 'pending'; @endphp
                            <tr><td class="small" data-order="{{ ($w['createdAt'] ?? null) instanceof DateTimeInterface ? $w['createdAt']->getTimestamp() : 0 }}">{{ Travel::display($w['createdAt'] ?? null) }}</td>
                                <td>{{ Travel::amount($w['amount'] ?? null, $w['currency'] ?? '') }}</td>
                                <td>{{ App\Helpers\TravelWithdrawal::METHODS[$w['method'] ?? ''] ?? ($w['method'] ?? '') }}</td>
                                <td><span class="badge {{ Travel::badge($ws) }}">{{ trans('lang.tr_wd_status_' . $ws) }}</span></td></tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@include('events._datatable')
@include('realestate._upload')
@endsection
