@extends('layouts.app')
{{-- Real Estate > Property owners > one owner: the profile, the documents (approve / refuse / upload), the decision
     (approve once; each property is reviewed too) and the owner's properties. --}}
@section('content')
@php
    use App\Helpers\RealEstate;
    $rePerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $canEdit = in_array('re.owners.edit', $rePerms);
    $st = $owner['status'] ?? 'pending';
@endphp
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => trans('lang.re_owner_details') . ' - ' . ($owner['fullName'] ?? ''), 'crumbs' => [trans('lang.all_owners') => route('re.owners')]])
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-7">
                <div class="card border">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="text-dark-2 mb-0 h4">{{ $owner['fullName'] ?? '' }}
                            @if (!empty($owner['isDocumentVerify']))<i class="mdi mdi-check-decagram" style="color:#0FBF00" title="{{ trans('lang.re_verified') }}"></i>@endif
                            @if (($owner['isActive'] ?? true) === false)<span class="badge badge-secondary">{{ trans('lang.re_switched_off') }}</span>@endif</h3>
                        @if (in_array('re.owners.edit', $rePerms))<a class="btn btn-sm btn-primary" href="{{ route('re.owners.edit', $owner['id']) }}"><i class="mdi mdi-lead-pencil"></i> {{ trans('lang.edit') }}</a>@endif
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled re-info-list">
                            <li class="d-flex"><label>{{ trans('lang.email') }}</label><span>{{ $owner['email'] ?? ($user['email'] ?? '') }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.phone') }}</label><span>{{ RealEstate::phone($owner['phone'] ?? '') ?: trim(($user['countryCode'] ?? '') . ' ' . ($user['phoneNumber'] ?? '')) }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.section') }}</label><span>{{ $sectionName }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_region') }}</label><span>{{ $regionName }}</span></li>
                            @if (!empty($owner['address']) || !empty($owner['city']))<li class="d-flex"><label>{{ trans('lang.address') }}</label><span>{{ trim(($owner['address'] ?? '') . (!empty($owner['address']) && !empty($owner['city']) ? ', ' : '') . ($owner['city'] ?? '')) }}</span></li>@endif
                            <li class="d-flex"><label>{{ trans('lang.re_account') }}</label><span>{{ $user ? trim(($user['firstName'] ?? '') . ' ' . ($user['lastName'] ?? '')) . ' (' . ($user['role'] ?? '') . ')' : trans('lang.re_account_missing') }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_terms_accepted') }}</label><span>{{ RealEstate::display($owner['termsAcceptedAt'] ?? null) }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_sent_on') }}</label><span>{{ RealEstate::display($owner['createdAt'] ?? null) }}</span></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card border">
                    <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.re_verification') }}</h3></div>
                    <div class="card-body">
                        <p><span class="badge {{ RealEstate::badge($st) }}" style="font-size:14px">{{ trans('lang.re_review_' . $st) }}</span>
                            @if (!empty($owner['reviewedBy']))<span class="text-muted small ml-2">{{ $owner['reviewedBy'] }} · {{ RealEstate::display($owner['reviewedAt'] ?? null) }}</span>@endif</p>
                        @if ($st === 'refused' && !empty($owner['refusedReason']))<p class="text-danger">{{ $owner['refusedReason'] }}</p>@endif
                        <p class="text-muted small">
                            @if ($docState['complete']){{ trans('lang.re_docs_all_approved') }}@else{{ trans('lang.re_docs_state', ['missing' => count($docState['missing']), 'pending' => $docState['pending'], 'refused' => $docState['refused']]) }}@endif
                        </p>
                        <p class="text-muted small">{{ trans('lang.re_owner_then_property') }}</p>
                        @if ($canEdit)
                            @if ($st !== 'approved')
                                <form method="POST" action="{{ route('re.owners.verify', $owner['id']) }}" class="d-inline">
                                    @csrf<input type="hidden" name="action" value="approve">
                                    <button type="submit" class="btn btn-success" {{ $docState['complete'] ? '' : 'disabled' }}><i class="mdi mdi-check-decagram"></i> {{ trans('lang.re_approve_owner') }}</button>
                                </form>
                            @endif
                            @if ($st !== 'refused')
                                <form method="POST" action="{{ route('re.owners.verify', $owner['id']) }}" class="d-inline re-refuse-form">
                                    @csrf<input type="hidden" name="action" value="refuse"><input type="hidden" name="reason" value="">
                                    <button type="submit" class="btn btn-danger"><i class="mdi mdi-close"></i> {{ trans('lang.re_refuse') }}</button>
                                </form>
                            @endif
                            @if ($st !== 'pending')
                                <form method="POST" action="{{ route('re.owners.verify', $owner['id']) }}" class="d-inline">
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
            <div class="card-header"><h3 class="text-dark-2 mb-1 h4">{{ trans('lang.re_documents') }}</h3><p class="mb-0 text-muted">{{ trans('lang.re_documents_owner_help') }}</p></div>
            <div class="card-body">
                @include('realestate._docs', ['asked' => $settings['ownerDocuments'], 'docs' => $owner['documents'] ?? [], 'route' => 're.owners.document', 'id' => $owner['id'], 'canEdit' => $canEdit])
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
