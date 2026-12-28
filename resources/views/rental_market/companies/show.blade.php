@extends('layouts.app')
{{-- Car Rental > Rental companies > one company (R2): its details, Spideli's commission (R10), the verification (approve /
     refuse / back to pending), its documents (Document Management), its login, its listings, what it earned and its withdrawals. --}}
@section('content')
@php
    use App\Helpers\Rental;
    use App\Helpers\RealEstate;
    $perms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $canEdit = in_array('rm.companies.edit', $perms);
    $vs = Rental::verification($company);
@endphp
<div class="page-wrapper">
    @include('rental_market._top', ['pageTitle' => trans('lang.rm_company_details') . ' - ' . ($company['name'] ?? ''), 'crumbs' => [trans('lang.rm_company_plural') => route('rm.companies')]])
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-7">
                <div class="card border">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="text-dark-2 mb-0 h4">{{ $company['name'] ?? '' }}
                            @php $verified = Rental::verification($company) === 'approved' && ($company['isDocumentVerify'] ?? false) === true; $badge = $verified ? trans('lang.verified') : trans('lang.not_verified'); @endphp
                            <i class="mdi mdi-verified {{ $verified ? 'spideli-verified-badge' : 'spideli-unverified-badge' }}" id="rm_badge" data-toggle="tooltip" title="{{ $badge }}" data-bs-original-title="{{ $badge }}"></i>
                            @if (($company['isActive'] ?? true) === false)<span class="badge badge-secondary" id="rm_suspended">{{ trans('lang.rm_suspended') }}</span>@endif</h3>
                        @if ($canEdit)<a class="btn btn-sm btn-primary" href="{{ route('rm.companies.edit', $company['id']) }}"><i class="mdi mdi-lead-pencil"></i> {{ trans('lang.edit') }}</a>@endif
                    </div>
                    <div class="card-body">
                        @if (!empty($company['logo']) || $placeholder !== '')<img src="{{ !empty($company['logo']) ? $company['logo'] : $placeholder }}" alt="" class="mb-3 rounded" style="max-width:120px" @if ($placeholder !== '') onerror="this.onerror=null;this.src='{{ $placeholder }}'" @endif>@endif
                        <ul class="list-unstyled tr-info-list" id="rm_company_info">
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_legal_name') }}</label><span>{{ $company['legalName'] ?? '' }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_registration_number') }}</label><span>{{ $company['registrationNumber'] ?? '' }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_region') }}</label><span>{{ $regionName }} {{ $currency !== '' ? '(' . $currency . ')' : '' }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_commission') }}</label><span id="rm_rate">{{ rtrim(rtrim(number_format((float)$rate['percent'], 2, '.', ''), '0'), '.') }} % <span class="text-muted small">({{ trans('lang.rm_commission_source_' . $rate['source']) }})</span></span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.email') }}</label><span>{{ $company['email'] ?? '' }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.phone') }}</label><span>{{ RealEstate::phone($company['phone'] ?? '') }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.address') }}</label><span>{{ trim(($company['address'] ?? '') . (!empty($company['city']) ? ', ' . $company['city'] : '')) }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_login') }}</label><span>{{ $account ? trim(($account['firstName'] ?? '') . ' ' . ($account['lastName'] ?? '')) . ' · ' . ($account['email'] ?? '') : '-' }}@if ($account && is_numeric($account['wallet_amount'] ?? null))<div class="small text-muted">{{ trans('lang.rm_wallet') }}: {{ Rental::amount($account['wallet_amount'], $currency) }}</div>@endif</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.description') }}</label><span style="white-space:pre-line">{{ $company['description'] ?? '' }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_created') }}</label><span>{{ Rental::display($company['createdAt'] ?? null) }}</span></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card border">
                    <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.rm_verification') }}</h3></div>
                    <div class="card-body" id="rm_verify_box">
                        <p><span class="badge {{ Rental::badge($vs) }}" style="font-size:14px">{{ trans('lang.rm_review_' . $vs) }}</span>
                            @if (!empty($company['verification']['by']))<span class="text-muted small ml-2">{{ $company['verification']['by'] }} · {{ Rental::display($company['verification']['at'] ?? null) }}</span>@endif</p>
                        @if ($vs === 'refused' && !empty($company['verification']['reason']))<p class="text-danger">{{ $company['verification']['reason'] }}</p>@endif
                        <p class="text-muted small">@if ($docState['complete']){{ trans('lang.rm_docs_all_approved') }}@else{{ trans('lang.rm_docs_state', ['missing' => count($docState['missing']), 'pending' => $docState['pending'], 'refused' => $docState['refused']]) }}@endif</p>
                        @if ($canEdit)
                            @if ($vs !== 'approved')
                                <form method="POST" action="{{ route('rm.companies.verify', $company['id']) }}" class="d-inline">@csrf<input type="hidden" name="action" value="approve">
                                    <button type="submit" class="btn btn-success" id="rm_approve" {{ $docState['complete'] ? '' : 'disabled' }} title="{{ $docState['complete'] ? '' : trans('lang.rm_docs_incomplete') }}"><i class="mdi mdi-check-decagram"></i> {{ trans('lang.rm_approve_company') }}</button></form>
                            @endif
                            @if ($vs !== 'refused')
                                <form method="POST" action="{{ route('rm.companies.verify', $company['id']) }}" class="d-inline re-refuse-form">@csrf<input type="hidden" name="action" value="refuse"><input type="hidden" name="reason" value="">
                                    <button type="submit" class="btn btn-danger" id="rm_refuse"><i class="mdi mdi-close"></i> {{ trans('lang.rm_refuse') }}</button></form>
                            @endif
                            @if ($vs !== 'pending')
                                <form method="POST" action="{{ route('rm.companies.verify', $company['id']) }}" class="d-inline">@csrf<input type="hidden" name="action" value="reset">
                                    <button type="submit" class="btn btn-default"><i class="mdi mdi-undo"></i> {{ trans('lang.rm_back_to_pending') }}</button></form>
                            @endif
                        @endif
                    </div>
                </div>
                <div class="card border" id="rm_sold">
                    <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.rm_earned_through_spideli') }}</h3></div>
                    <div class="card-body">
                        <ul class="list-unstyled tr-info-list mb-0">
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_rentals_paid') }}</label><span>{{ $sold['count'] }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_owner_earning') }}</label><span>{{ Rental::amount($sold['amount'], $currency) }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_commission_taken') }}</label><span>{{ Rental::amount($sold['commission'], $currency) }}</span></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border">
            <div class="card-header"><h3 class="text-dark-2 mb-1 h4">{{ trans('lang.rm_documents') }}</h3><p class="mb-0 text-muted">{{ trans('lang.rm_documents_help') }}</p></div>
            <div class="card-body">
                {{-- Document Management, "Document for" = Transport company (user, 22 Dec); checked on the shared review page --}}
                @if (!$docState['asked'])
                    <p class="text-muted mb-0" id="rm_no_docs_asked">{{ trans('lang.rm_no_docs_asked') }} @if (in_array('documents.create', $perms ?? [], true))<a href="{{ route('documents.create') }}">{{ trans('lang.rm_create_document') }}</a>@endif</p>
                @else
                    <table class="table table-bordered mb-2" id="rm_docs">
                        <thead><tr><th>{{ trans('lang.rm_document') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
                        <tbody>
                        @foreach ($docState['rows'] as $d)
                            @php $dst = ['missing' => 'missing', 'uploaded' => 'pending', 'approved' => 'approved', 'rejected' => 'refused'][$d['status']]; @endphp
                            <tr><td>{{ $d['title'] }} <span class="text-danger">*</span></td><td><span class="badge {{ Rental::badge($dst) }}">{{ trans('lang.rm_doc_' . $d['status']) }}</span></td></tr>
                        @endforeach
                        </tbody>
                    </table>
                @endif
                @if (!empty($company['authorId']) && in_array('documents.list', $perms ?? [], true))
                    <a href="{{ route('documents.review', ['rental', $company['authorId']]) }}" class="btn btn-primary" id="rm_verify_docs"><i class="mdi mdi-file-check"></i> {{ trans('lang.rm_verify_documents') }}</a>
                @endif
            </div>
        </div>

        <div class="card border" id="rm_company_listings">
            <div class="card-header"><h3 class="text-dark-2 mb-1 h4">{{ trans('lang.rm_listing_plural') }}</h3><p class="mb-0 text-muted">{{ trans('lang.rm_listings_by_company') }}</p></div>
            <div class="card-body">
                @include('rental_market._listings_table', ['rows' => $routes, 'tableId' => 'rm_company_listings_table'])
            </div>
        </div>

        <div class="card border" id="rm_company_withdrawals">
            <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.rm_withdrawal_plural') }}
                @if (in_array('rm.withdrawals', $perms, true))<a href="{{ route('rm.withdrawals') }}" class="btn btn-sm btn-outline-primary float-right">{{ trans('lang.rm_wd_open_list') }}</a>@endif</h3></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="display nowrap table table-hover table-striped table-bordered event-datatable" width="100%" id="rm_company_wd" data-empty="{{ trans('lang.rm_wd_none') }}">
                        <thead><tr><th>{{ trans('lang.rm_sent_on') }}</th><th>{{ trans('lang.amount') }}</th><th>{{ trans('lang.rm_wd_method') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
                        <tbody>
                        @foreach ($withdrawals as $w)
                            @php $ws = in_array($w['status'] ?? '', App\Helpers\RentalWithdrawal::STATUSES, true) ? $w['status'] : 'pending'; @endphp
                            <tr><td class="small" data-order="{{ ($w['createdAt'] ?? null) instanceof DateTimeInterface ? $w['createdAt']->getTimestamp() : 0 }}">{{ Rental::display($w['createdAt'] ?? null) }}</td>
                                <td>{{ Rental::amount($w['amount'] ?? null, $w['currency'] ?? '') }}</td>
                                <td>{{ App\Helpers\RentalWithdrawal::METHODS[$w['method'] ?? ''] ?? ($w['method'] ?? '') }}</td>
                                <td><span class="badge {{ Rental::badge($ws) }}">{{ trans('lang.rm_wd_status_' . $ws) }}</span></td></tr>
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
