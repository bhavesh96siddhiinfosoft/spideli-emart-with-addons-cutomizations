@extends('layouts.app')
{{-- Real Estate > Agencies > one agency: details, documents (approve / refuse / upload), the agency's verification,
     its agents and its properties. --}}
@section('content')
@php
    use App\Helpers\RealEstate;
    $rePerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $canEdit = in_array('re.agencies.edit', $rePerms);
    $vs = $agency['verification']['status'] ?? 'pending';
@endphp
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => trans('lang.re_agency_details') . ' - ' . ($agency['name'] ?? ''), 'crumbs' => [trans('lang.re_agency_plural') => route('re.agencies')]])
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-7">
                <div class="card border">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="text-dark-2 mb-0 h4">
                            {{ $agency['name'] ?? '' }}
                            @if (!empty($agency['isDocumentVerify']))<i class="mdi mdi-check-decagram" style="color:#0FBF00" title="{{ trans('lang.re_verified') }}"></i>@endif
                            @if (($agency['isActive'] ?? true) === false)<span class="badge badge-secondary">{{ trans('lang.re_switched_off') }}</span>@endif
                        </h3>
                        @if ($canEdit)<a class="btn btn-sm btn-primary" href="{{ route('re.agencies.edit', $agency['id']) }}"><i class="mdi mdi-lead-pencil"></i> {{ trans('lang.edit') }}</a>@endif
                    </div>
                    <div class="card-body">
                        @if (!empty($agency['logo']))<img src="{{ $agency['logo'] }}" alt="" class="mb-3 rounded" style="max-width:120px">@endif
                        <ul class="list-unstyled re-info-list">
                            <li class="d-flex"><label>{{ trans('lang.re_legal_name') }}</label><span>{{ $agency['legalName'] ?? '' }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_registration_number') }}</label><span>{{ $agency['registrationNumber'] ?? '' }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_licence_number') }}</label><span>{{ $agency['licenceNumber'] ?? '' }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.section') }}</label><span>{{ $section['data']['name'] ?? ($agency['sectionId'] ?? '') }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_region') }}</label><span>{{ $regionName }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_admin_commission') }}</label><span>{{ RealEstate::rateLabel($rate, $currency) }}
                                <span class="text-muted small">({{ trans('lang.re_commission_source_' . $rate['source']) }})</span></span></li>
                            <li class="d-flex" id="ra_management_fee"><label>{{ trans('lang.re_management_fee') }}</label><span>{{ App\Helpers\RealEstateMandate::agencyFee($agency) !== null ? rtrim(rtrim(number_format(App\Helpers\RealEstateMandate::agencyFee($agency), 2, '.', ''), '0'), '.') . ' % ' . trans('lang.re_of_the_rent') : trans('lang.re_not_set') }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.email') }}</label><span>{{ $agency['email'] ?? '' }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.phone') }}</label><span>{{ RealEstate::phone($agency['phone'] ?? '') }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.address') }}</label><span>{{ trim(($agency['address'] ?? '') . (!empty($agency['city']) ? ', ' . $agency['city'] : '')) }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.description') }}</label><span style="white-space:pre-line">{{ $agency['description'] ?? '' }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_created') }}</label><span>{{ RealEstate::display($agency['createdAt'] ?? null) }}</span></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card border">
                    <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.re_verification') }}</h3></div>
                    <div class="card-body">
                        <p><span class="badge {{ RealEstate::badge($vs) }}" style="font-size:14px">{{ trans('lang.re_review_' . $vs) }}</span>
                            @if (!empty($agency['verification']['by']))<span class="text-muted small ml-2">{{ $agency['verification']['by'] }} · {{ RealEstate::display($agency['verification']['at'] ?? null) }}</span>@endif</p>
                        @if ($vs === 'refused' && !empty($agency['verification']['reason']))<p class="text-danger">{{ $agency['verification']['reason'] }}</p>@endif
                        <p class="text-muted small">
                            @if ($docState['complete']){{ trans('lang.re_docs_all_approved') }}@else{{ trans('lang.re_docs_state', ['missing' => count($docState['missing']), 'pending' => $docState['pending'], 'refused' => $docState['refused']]) }}@endif
                        </p>
                        @if ($canEdit)
                            @if ($vs !== 'approved')
                                <form method="POST" action="{{ route('re.agencies.verify', $agency['id']) }}" class="d-inline">
                                    @csrf<input type="hidden" name="action" value="approve">
                                    <button type="submit" class="btn btn-success" {{ $docState['complete'] ? '' : 'disabled' }} title="{{ $docState['complete'] ? '' : trans('lang.re_docs_incomplete') }}"><i class="mdi mdi-check-decagram"></i> {{ trans('lang.re_approve_agency') }}</button>
                                </form>
                            @endif
                            @if ($vs !== 'refused')
                                <form method="POST" action="{{ route('re.agencies.verify', $agency['id']) }}" class="d-inline re-refuse-form">
                                    @csrf<input type="hidden" name="action" value="refuse"><input type="hidden" name="reason" value="">
                                    <button type="submit" class="btn btn-danger"><i class="mdi mdi-close"></i> {{ trans('lang.re_refuse') }}</button>
                                </form>
                            @endif
                            @if ($vs !== 'pending')
                                <form method="POST" action="{{ route('re.agencies.verify', $agency['id']) }}" class="d-inline">
                                    @csrf<input type="hidden" name="action" value="reset">
                                    <button type="submit" class="btn btn-default"><i class="mdi mdi-undo"></i> {{ trans('lang.re_back_to_pending') }}</button>
                                </form>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="card border">
            <div class="card-header"><h3 class="text-dark-2 mb-1 h4">{{ trans('lang.re_documents') }}</h3><p class="mb-0 text-muted">{{ trans('lang.re_documents_agency_help') }}</p></div>
            <div class="card-body">
                @include('realestate._docs', ['asked' => $settings['agencyDocuments'], 'docs' => $agency['documents'] ?? [], 'route' => 're.agencies.document', 'id' => $agency['id'], 'canEdit' => $canEdit])
            </div>
        </div>

        <div class="card border">
            <div class="card-header"><h3 class="text-dark-2 mb-1 h4">{{ trans('lang.re_agents') }}</h3><p class="mb-0 text-muted">{{ trans('lang.re_agents_help') }}</p></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered mb-0">
                        <thead><tr><th>{{ trans('lang.re_name') }}</th><th>{{ trans('lang.email') }}</th><th>{{ trans('lang.phone') }}</th><th>{{ trans('lang.re_role') }}</th></tr></thead>
                        <tbody>
                        @forelse ($agents as $u)
                            <tr>
                                <td>{{ trim(($u['firstName'] ?? '') . ' ' . ($u['lastName'] ?? '')) }}</td>
                                <td>{{ $u['email'] ?? '' }}</td>
                                <td>{{ trim(($u['countryCode'] ?? '') . ' ' . ($u['phoneNumber'] ?? '')) }}</td>
                                <td>{{ ($u['role'] ?? '') === 'agency' ? trans('lang.re_role_agency') : trans('lang.re_role_agent') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted">{{ trans('lang.re_no_agents') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- its withdrawal requests (user, 9 Dec); handled in Real Estate > Withdrawals --}}
        <div class="card border" id="re_agency_withdrawals">
            <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.re_withdrawal_plural') }}
                @if (in_array('re.withdrawals', json_decode(session('user_permissions') ?? '[]', true) ?: [], true))<a href="{{ route('re.withdrawals') }}" class="btn btn-sm btn-outline-primary float-right">{{ trans('lang.re_wd_open_list') }}</a>@endif</h3></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered mb-0">
                        <thead><tr><th>{{ trans('lang.re_sent_on') }}</th><th>{{ trans('lang.amount') }}</th><th>{{ trans('lang.re_wd_method') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
                        <tbody>
                        @forelse ($withdrawals as $w)
                            <tr>
                                <td class="small">{{ RealEstate::display($w['createdAt'] ?? null) }}</td>
                                <td>{{ RealEstate::amount($w['amount'] ?? null, $w['currency'] ?? '') }}</td>
                                <td>{{ App\Helpers\RealEstateWithdrawal::METHODS[$w['method'] ?? ''] ?? ($w['method'] ?? '') }}</td>
                                <td><span class="badge {{ ['pending' => 'badge-warning', 'paid' => 'badge-success', 'rejected' => 'badge-danger'][$w['status'] ?? ''] ?? 'badge-secondary' }}">{{ trans('lang.re_wd_status_' . (in_array($w['status'] ?? '', App\Helpers\RealEstateWithdrawal::STATUSES, true) ? $w['status'] : 'pending')) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted">{{ trans('lang.re_wd_none') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card border">
            <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.re_property_plural') }}</h3></div>
            <div class="card-body">
                @include('realestate.properties._mini', ['properties' => $properties, 'types' => $types])
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@include('realestate._upload')
@endsection
