@extends('layouts.app')
{{-- Real Estate > Leases > one lease (RE5, client's answers 10 Dec): the terms, the people, the monthly rents with their state
     and, for a rent paid through Spideli, how it was split (D21); a rent the tenant declared paid outside with its proof (D23).
     The admin ends the lease (reason) or settles a declared rent when the manager does not. --}}
@section('content')
@php
    use App\Helpers\RealEstate;
    use App\Helpers\RealEstateRent as R;
    $rePerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $canEdit = in_array('re.properties.edit', $rePerms, true);
    $st = R::leaseState($l);
    $cur = (string)($l['currency'] ?? '');
    $lb = ['pending' => 'badge-warning', 'active' => 'badge-success', 'refused' => 'badge-danger', 'ended' => 'badge-secondary', 'cancelled' => 'badge-light'];
    $rb = ['due' => 'badge-warning', 'late' => 'badge-danger', 'declared' => 'badge-info', 'paid' => 'badge-success'];
    $agency = $agencies[$l['agencyId'] ?? ''] ?? null; $owner = $people[$l['ownerId'] ?? ''] ?? null; $tenant = $people[$l['tenantId'] ?? ''] ?? null;
@endphp
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => trans('lang.re_lease'), 'crumbs' => [trans('lang.re_lease_plural') => route('re.leases')]])
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-5">
                <div class="card border">
                    <div class="card-header border-0 d-flex justify-content-between align-items-center">
                        <h3 class="text-dark-2 mb-0 h4">{{ $l['propertyTitle'] ?? '' }}</h3>
                        <span class="badge {{ $lb[$st] }}" id="re_lease_status">{{ trans('lang.re_lease_status_' . $st) }}</span>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled re-info-list mb-0" id="re_lease_info">
                            <li class="d-flex"><label>{{ trans('lang.re_property') }}</label><span>@if (!empty($l['propertyId']))<a href="{{ route('re.properties.show', $l['propertyId']) }}">{{ $l['propertyTitle'] ?? $l['propertyId'] }}</a>@endif</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_lease_tenant') }}</label><span>{{ RealEstate::personName($tenant) ?: ($l['tenantName'] ?? '') }}</span></li>
                            @if ($owner)<li class="d-flex"><label>{{ trans('lang.re_owner') }}</label><span><a href="{{ route('owners.view', $owner['id']) }}">{{ RealEstate::personName($owner) }}</a></span></li>@endif
                            @if ($agency)<li class="d-flex"><label>{{ trans('lang.re_agency') }}</label><span><a href="{{ route('re.agencies.show', $agency['id']) }}">{{ $agency['name'] ?? $agency['id'] }}</a>
                                @if (!empty($l['mandateId']) && preg_match(RealEstate::ID, (string)$l['mandateId']))<a href="{{ route('re.mandates.show', $l['mandateId']) }}" class="small ml-2">{{ trans('lang.re_mandate_view') }}</a>@endif</span></li>@endif
                            <li class="d-flex"><label>{{ trans('lang.re_lease_rent') }}</label><span id="re_lease_rent">{{ RealEstate::amount($l['rent'] ?? 0, $cur) }} + {{ trans('lang.re_lease_charges') }} {{ RealEstate::amount($l['charges'] ?? 0, $cur) }} · {{ trans('lang.re_lease_due_day', ['day' => R::dueDay($l)]) }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_lease_deposit') }}</label><span>{{ RealEstate::amount($l['deposit'] ?? 0, $cur) }} <span class="small text-muted">({{ trans('lang.re_lease_deposit_outside') }})</span></span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_lease_dates') }}</label><span>{{ R::dueText($l['startDate'] ?? null) }} → {{ ($l['endDate'] ?? null) instanceof DateTimeInterface ? R::dueText($l['endDate']) : trans('lang.re_lease_open_ended') }}</span></li>
                            @if (!empty($l['document']['url']))<li class="d-flex"><label>{{ trans('lang.re_lease_document') }}</label><span><a href="{{ $l['document']['url'] }}" target="_blank" rel="noopener">{{ trans('lang.re_open') }}</a></span></li>@endif
                            @if (($l['endedAt'] ?? null) instanceof DateTimeInterface)<li class="d-flex"><label>{{ trans('lang.re_lease_ended_on') }}</label><span>{{ RealEstate::display($l['endedAt']) }} · {{ $l['endedBy'] ?? '' }}@if (!empty($l['endReason']))<div class="small" style="white-space:pre-line">{{ $l['endReason'] }}</div>@endif</span></li>@endif
                        </ul>
                        <p class="small text-muted mt-3 mb-0">{{ trans('lang.re_lease_rules', ['before' => $settings['rentReminderDays'], 'after' => $settings['rentLateDays']]) }}</p>
                        @if ($canEdit && in_array($st, ['pending', 'active'], true))
                            <form method="POST" action="{{ route('re.leases.end', $l['id']) }}" class="mt-3" id="re_lease_end_form" onsubmit="return confirm({{ json_encode(trans('lang.re_lease_end_confirm')) }})">@csrf
                                <input type="text" class="form-control form-control-sm mb-2" name="reason" maxlength="300" required placeholder="{{ trans('lang.re_reason') }}">
                                <button type="submit" class="btn btn-outline-danger btn-sm">{{ trans('lang.re_lease_end') }}</button></form>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card border">
                    <div class="card-header border-0"><h3 class="text-dark-2 mb-0 h5">{{ trans('lang.re_lease_rents') }}</h3></div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered mb-0" id="re_lease_rents">
                                <thead><tr><th>{{ trans('lang.re_rent_period') }}</th><th>{{ trans('lang.re_rent_due') }}</th><th>{{ trans('lang.amount') }}</th><th>{{ trans('lang.status') }}</th><th>{{ trans('lang.re_rent_details') }}</th></tr></thead>
                                <tbody>
                                @forelse ($rents as $r)
                                    @php $rs = R::rentState($r); $sp = is_array($r['split'] ?? null) ? $r['split'] : null; @endphp
                                    <tr id="rent_{{ $r['id'] }}">
                                        <td>{{ $r['period'] ?? '' }}</td>
                                        <td class="small">{{ R::dueText($r['dueDate'] ?? null) }}</td>
                                        <td>{{ RealEstate::amount($r['amount'] ?? 0, $cur) }}</td>
                                        <td><span class="badge {{ $rb[$rs] }}">{{ trans('lang.re_rent_status_' . $rs) }}</span>
                                            @if ($rs === 'paid')<div class="small text-muted">{{ trans('lang.re_rent_via_' . (($r['paidVia'] ?? '') === 'outside' ? 'outside' : 'spideli')) }} · {{ RealEstate::display($r['paidAt'] ?? null) }}</div>@endif</td>
                                        <td class="small">
                                            @if ($sp)<div class="re-rent-split">{{ trans('lang.re_rent_split', ['commission' => RealEstate::amount($sp['commission'] ?? 0, $cur), 'agency' => RealEstate::amount($sp['agencyShare'] ?? 0, $cur), 'owner' => RealEstate::amount($sp['ownerShare'] ?? 0, $cur)]) }}</div>@endif
                                            @if (!empty($r['paymentMethod']))<div>{{ $r['paymentMethod'] }}@if (!empty($r['paymentReference'])) · {{ $r['paymentReference'] }}@endif</div>@endif
                                            @if (!empty($r['proof']['url']))<a href="{{ $r['proof']['url'] }}" target="_blank" rel="noopener">{{ trans('lang.re_rent_proof') }}</a>@endif
                                            @if (!empty($r['repairs']) && is_array($r['repairs']))
                                                {{-- RE5 repairs (D26 / D27): approved repairs taken from the owner's part of this rent --}}
                                                <div class="re-rent-repairs">@foreach ($r['repairs'] as $rp)<div>{{ trans('lang.re_rent_repair_taken', ['title' => $rp['title'] ?? '', 'amount' => RealEstate::amount($rp['amount'] ?? 0, $cur)]) }}
                                                    @if (($rp['via'] ?? '') === 'outside')<span class="text-muted">({{ trans('lang.re_rent_via_outside') }})</span>@endif
                                                    @if (preg_match(RealEstate::ID, (string)($rp['repairId'] ?? '')))<a href="{{ route('re.repairs.show', $rp['repairId']) }}" class="ml-1">{{ trans('lang.re_open') }}</a>@endif</div>@endforeach</div>
                                            @endif
                                            @if (in_array($r['commissionStatus'] ?? '', ['owed', 'received'], true))
                                                {{-- D25 (user, 10 Dec): paid outside, Spideli's commission is owed by the manager --}}
                                                <div class="re-rent-owed">{{ trans('lang.re_rent_commission_owed', ['amount' => RealEstate::amount($r['commissionOwed'] ?? 0, $cur), 'who' => trans(($r['commissionOwedBy'] ?? '') === 'owner' ? 'lang.re_owner' : 'lang.re_agency')]) }}
                                                    @if (($r['commissionStatus'] ?? '') === 'received')<span class="badge badge-success">{{ trans('lang.re_rent_commission_state_received', ['date' => R::dueText($r['commissionReceivedAt'] ?? null)]) }}</span>
                                                    @else<span class="badge badge-warning">{{ trans('lang.re_rent_commission_state_owed') }}</span>
                                                        @if ($canEdit)<form method="POST" action="{{ route('re.leases.commission', [$l['id'], $r['id']]) }}" class="d-inline re-rent-commission" onsubmit="return confirm({{ json_encode(trans('lang.re_rent_commission_receive_confirm')) }})">@csrf
                                                            <button type="submit" class="btn btn-outline-success btn-sm py-0">{{ trans('lang.re_rent_commission_receive') }}</button></form>@endif
                                                    @endif</div>
                                            @endif
                                            @if (!empty($r['rejectReason']))<div class="text-danger">{{ trans('lang.re_rent_rejected_reason', ['reason' => $r['rejectReason']]) }}</div>@endif
                                            @if ($rs === 'declared' && $canEdit)
                                                <form method="POST" action="{{ route('re.leases.settle', [$l['id'], $r['id']]) }}" class="mt-1 re-rent-settle">@csrf
                                                    <input type="text" class="form-control form-control-sm mb-1" name="reason" maxlength="300" placeholder="{{ trans('lang.re_rent_reject_reason') }}">
                                                    <button type="submit" name="decision" value="confirm" class="btn btn-success btn-sm">{{ trans('lang.re_rent_confirm') }}</button>
                                                    <button type="submit" name="decision" value="reject" class="btn btn-outline-danger btn-sm">{{ trans('lang.re_rent_reject') }}</button></form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-muted">{{ trans('lang.re_rents_none') }}</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
