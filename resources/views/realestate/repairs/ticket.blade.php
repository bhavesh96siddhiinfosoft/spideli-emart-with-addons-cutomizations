@extends('layouts.app')
{{-- Real Estate > Repairs and complaints > a tenant's report (RE5 repairs, R11), read-only: what was reported (photos,
     urgency), the status, the thread with the agency / owner, the repair recorded for it. --}}
@section('content')
@php
    use App\Helpers\RealEstate;
    use App\Helpers\RealEstateRepair as RR;
    $st = RR::ticketState($t);
    $tb = ['open' => 'badge-warning', 'in_progress' => 'badge-info', 'solved' => 'badge-success', 'closed' => 'badge-secondary'];
    $photos = function ($list) { return array_values(array_filter((array)$list, function ($u) { return is_string($u) && preg_match('#^https://firebasestorage\.googleapis\.com/#', $u); })); };
    $agency = $agencies[$t['agencyId'] ?? ''] ?? null; $owner = $people[$t['ownerId'] ?? ''] ?? null; $tenant = $people[$t['tenantId'] ?? ''] ?? null;
@endphp
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => trans('lang.re_ticket'), 'crumbs' => [trans('lang.re_repair_menu') => route('re.repairs')]])
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-5">
                <div class="card border">
                    <div class="card-header border-0 d-flex justify-content-between align-items-center">
                        <h3 class="text-dark-2 mb-0 h4">{{ $t['title'] ?? '' }}</h3>
                        <span class="badge {{ $tb[$st] }}" id="re_ticket_status">{{ trans('lang.re_ticket_status_' . $st) }}</span>
                    </div>
                    <div class="card-body">
                        @if ($overdue)<div class="alert alert-danger py-2" id="re_ticket_overdue">{{ trans('lang.re_ticket_overdue') }}</div>@endif
                        <ul class="list-unstyled re-info-list mb-0" id="re_ticket_info">
                            <li class="d-flex"><label>{{ trans('lang.re_ticket_kind') }}</label><span>{{ trans('lang.re_ticket_kind_' . (($t['kind'] ?? '') === 'complaint' ? 'complaint' : 'repair')) }}@if (($t['urgency'] ?? '') === 'urgent') · <span class="text-danger font-weight-bold">{{ trans('lang.re_ticket_urgent') }}</span>@endif</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_property') }}</label><span>@if (preg_match(RealEstate::ID, (string)($t['propertyId'] ?? '')))<a href="{{ route('re.properties.show', $t['propertyId']) }}">{{ $t['propertyTitle'] ?? '' }}</a>@else{{ $t['propertyTitle'] ?? '' }}@endif</span></li>
                            @if (preg_match(RealEstate::ID, (string)($t['leaseId'] ?? '')))<li class="d-flex"><label>{{ trans('lang.re_lease') }}</label><span><a href="{{ route('re.leases.show', $t['leaseId']) }}">{{ trans('lang.re_open') }}</a></span></li>@endif
                            <li class="d-flex"><label>{{ trans('lang.re_lease_tenant') }}</label><span>{{ RealEstate::personName($tenant) ?: ($t['tenantName'] ?? '') }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_managed_by') }}</label><span>@if ($agency){{ $agency['name'] ?? '' }} ({{ trans('lang.re_agency') }})@elseif ($owner){{ RealEstate::personName($owner) }} ({{ trans('lang.re_owner') }})@endif</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_ticket_reported') }}</label><span>{{ RealEstate::display($t['createdAt'] ?? null) }}</span></li>
                            @if (($t['closedAt'] ?? null) instanceof DateTimeInterface)<li class="d-flex"><label>{{ trans('lang.re_ticket_closed_on') }}</label><span>{{ RealEstate::display($t['closedAt']) }}</span></li>@endif
                            @if (preg_match(RealEstate::ID, (string)($t['repairId'] ?? '')))<li class="d-flex"><label>{{ trans('lang.re_repair') }}</label><span><a href="{{ route('re.repairs.show', $t['repairId']) }}">{{ trans('lang.re_open') }}</a></span></li>@endif
                        </ul>
                        @if (!empty($t['description']))<p class="mt-3 mb-2" style="white-space:pre-line">{{ $t['description'] }}</p>@endif
                        @if ($photos($t['photos'] ?? []))<div class="d-flex flex-wrap" style="gap:6px">@foreach ($photos($t['photos']) as $u)<a href="{{ $u }}" target="_blank" rel="noopener"><img src="{{ $u }}" alt="" style="width:84px;height:64px;object-fit:cover;border-radius:6px"></a>@endforeach</div>@endif
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card border">
                    <div class="card-header border-0"><h3 class="text-dark-2 mb-0 h5">{{ trans('lang.re_ticket_thread') }}</h3></div>
                    <div class="card-body" id="re_ticket_thread">
                        @forelse ((array)($t['messages'] ?? []) as $m)
                            @php $by = in_array($m['by'] ?? '', ['tenant', 'agency', 'owner', 'admin'], true) ? $m['by'] : 'tenant'; @endphp
                            <div class="border rounded p-2 mb-2 re-msg re-msg-{{ $by }}" style="{{ $by === 'tenant' ? '' : 'background:#f6f8fb' }}">
                                <div class="small text-muted mb-1"><strong>{{ trans('lang.re_ticket_by_' . $by) }}</strong>@if (!empty($m['name'])) · {{ $m['name'] }}@endif · {{ RealEstate::display($m['at'] ?? null) }}</div>
                                @if (!empty($m['text']))<div style="white-space:pre-line">{{ $m['text'] }}</div>@endif
                                @if ($photos($m['photos'] ?? []))<div class="d-flex flex-wrap mt-1" style="gap:6px">@foreach ($photos($m['photos']) as $u)<a href="{{ $u }}" target="_blank" rel="noopener"><img src="{{ $u }}" alt="" style="width:64px;height:48px;object-fit:cover;border-radius:6px"></a>@endforeach</div>@endif
                            </div>
                        @empty
                            <p class="text-muted mb-0">{{ trans('lang.re_ticket_no_messages') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
