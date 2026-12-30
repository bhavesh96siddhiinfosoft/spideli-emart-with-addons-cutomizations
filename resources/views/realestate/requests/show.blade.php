@extends('layouts.app')
{{-- Real Estate > Requests > one request (read-only; F100: the visit fee box, no-show reports and commissions owed) --}}
@section('content')
@php
    use App\Helpers\RealEstate;
    use App\Http\Controllers\RealEstateController as REC;
    $rePerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $st = in_array($req['status'] ?? 'new', RealEstate::REQUEST_STATUSES, true) ? ($req['status'] ?? 'new') : 'new';
    $kind = in_array($req['kind'] ?? '', RealEstate::REQUEST_KINDS, true) ? $req['kind'] : 'visit';
    $prop = $properties[$req['propertyId'] ?? ''] ?? null;
    $ans = is_array($req['answer'] ?? null) ? $req['answer'] : [];
    $cur = $prop['currency'] ?? ($req['currency'] ?? '');
@endphp
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => trans('lang.re_request_details'), 'crumbs' => [trans('lang.re_request_plural') => route('re.requests')]])
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-6">
                <div class="card border">
                    <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.re_kind_' . $kind) }} <span class="badge {{ RealEstate::badge($st) }}">{{ trans('lang.re_req_' . $st) }}</span>
                        @if ($req['_overdue'])<span class="badge badge-danger">{{ trans('lang.re_overdue') }}</span>@endif</h3></div>
                    <div class="card-body">
                        <ul class="list-unstyled re-info-list mb-0">
                            <li class="d-flex"><label>{{ trans('lang.re_property') }}</label><span>
                                @if ($prop)@if (in_array('re.properties', $rePerms))<a href="{{ route('re.properties.show', $prop['id']) }}">{{ $prop['title'] ?? $prop['id'] }}</a>@else{{ $prop['title'] ?? $prop['id'] }}@endif
                                @elseif ($kind === 'estimate'){{ trans('lang.re_estimate_own') }}@endif</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_client') }}</label><span>{{ REC::personName($users[$req['clientId'] ?? ''] ?? null) }}
                                <br><span class="text-muted">{{ $users[$req['clientId'] ?? '']['email'] ?? '' }} {{ trim(($users[$req['clientId'] ?? '']['countryCode'] ?? '') . ' ' . ($users[$req['clientId'] ?? '']['phoneNumber'] ?? '')) }}</span></span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_answered_by') }}</label><span>{{ !empty($req['agencyId']) ? ($agencies[$req['agencyId']]['name'] ?? '') : REC::personName($users[$req['ownerId'] ?? ''] ?? null) }}
                                @if (!empty($req['agentId'])) · {{ REC::personName($users[$req['agentId']] ?? null) }}@endif</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_message') }}</label><span style="white-space:pre-line">{{ $req['message'] ?? '' }}</span></li>
                            @if (is_array($req['preferredSlots'] ?? null) && $req['preferredSlots'])
                                <li class="d-flex"><label>{{ trans('lang.re_preferred_slots') }}</label><span>
                                    @foreach ($req['preferredSlots'] as $s)<div>{{ is_array($s) ? trim(($s['date'] ?? '') . ' ' . ($s['time'] ?? '')) : '' }}</div>@endforeach</span></li>
                            @endif
                            @if (isset($req['offeredPrice']) && is_numeric($req['offeredPrice']))
                                <li class="d-flex"><label>{{ trans('lang.re_offered_price') }}</label><span>{{ RealEstate::amount($req['offeredPrice'], $cur) }}</span></li>
                            @endif
                            @if ($kind === 'estimate' && is_array($req['estimateOf'] ?? null))
                                <li class="d-flex"><label>{{ trans('lang.re_estimate_of') }}</label><span>
                                    @foreach ($req['estimateOf'] as $k => $v)@if (is_scalar($v) && $v !== '')<div>{{ $k }}: {{ is_bool($v) ? ($v ? trans('lang.yes') : trans('lang.no')) : $v }}</div>@endif @endforeach
                                    {{-- estimate photos (user, 9 Dec): Storage links the client uploaded on the website --}}
                                    @php $estPhotos = array_values(array_filter((array)($req['estimateOf']['photos'] ?? []), function ($u) { return is_string($u) && strpos($u, 'https://firebasestorage.googleapis.com/') === 0; })); @endphp
                                    @if ($estPhotos)<div class="d-flex flex-wrap mt-2" id="re_est_photos" style="gap:8px">@foreach ($estPhotos as $u)<a href="{{ $u }}" target="_blank" rel="noopener"><img src="{{ $u }}" alt="" style="width:110px;height:82px;object-fit:cover;border-radius:6px"></a>@endforeach</div>@endif</span></li>
                            @endif
                            @if ($kind === 'estimate')
                                @php $pay = in_array($req['paymentStatus'] ?? '', RealEstate::PAYMENT_STATUSES, true) ? $req['paymentStatus'] : 'unpaid'; @endphp
                                <li class="d-flex"><label>{{ trans('lang.re_estimate_price') }}</label><span>{{ RealEstate::amount($req['price'] ?? null, $req['currency'] ?? $cur) ?: '-' }}
                                    @if (is_numeric($req['commission'] ?? null))<span class="text-muted small"> · {{ trans('lang.re_admin_commission') }} {{ RealEstate::amount($req['commission'], $req['currency'] ?? $cur) }}</span>@endif</span></li>
                                <li class="d-flex"><label>{{ trans('lang.re_payment') }}</label><span><span class="badge {{ RealEstate::badge($pay) }}">{{ trans('lang.re_pay_' . $pay) }}</span> <span class="text-muted small">{{ $req['paymentMethod'] ?? '' }}</span></span></li>
                                {{-- the paid estimate's money (user, 9 Dec): paid -> settled to the agency's wallet, or refunded to the client's --}}
                                @if (is_numeric($req['agencyEarning'] ?? null))<li class="d-flex"><label>{{ trans('lang.re_agency_earning') }}</label><span>{{ RealEstate::amount($req['agencyEarning'], $req['currency'] ?? $cur) }}</span></li>@endif
                                @if (($req['paidAt'] ?? null) instanceof DateTimeInterface)<li class="d-flex"><label>{{ trans('lang.re_paid_at') }}</label><span id="re_paid_at">{{ RealEstate::display($req['paidAt']) }}@if (!empty($req['paymentReference'])) <span class="text-muted small">· {{ $req['paymentReference'] }}</span>@endif</span></li>@endif
                                @if ($answerBy)<li class="d-flex"><label>{{ trans('lang.re_answer_by') }}</label><span>{{ RealEstate::display($answerBy) }}</span></li>@endif
                                @if (($req['settledAt'] ?? null) instanceof DateTimeInterface)<li class="d-flex"><label>{{ trans('lang.re_settled_at') }}</label><span id="re_settled_at">{{ RealEstate::display($req['settledAt']) }}</span></li>@endif
                                @if (($req['refundedAt'] ?? null) instanceof DateTimeInterface)<li class="d-flex"><label>{{ trans('lang.re_refunded_at') }}</label><span id="re_refunded_at">{{ RealEstate::display($req['refundedAt']) }}
                                    @if (in_array($req['refundReason'] ?? '', ['refused', 'late'], true)) <span class="text-muted small">· {{ trans('lang.re_refund_reason_' . $req['refundReason']) }}</span>@endif</span></li>@endif
                            @endif
                            <li class="d-flex"><label>{{ trans('lang.re_sent_on') }}</label><span>{{ RealEstate::display($req['createdAt'] ?? null) }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_updated') }}</label><span>{{ RealEstate::display($req['updatedAt'] ?? null) }}</span></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card border">
                    <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.re_answer') }}</h3></div>
                    <div class="card-body">
                        @if ($ans)
                            <ul class="list-unstyled re-info-list mb-0">
                                @if (!empty($ans['text']))<li class="d-flex"><label>{{ trans('lang.re_message') }}</label><span style="white-space:pre-line">{{ is_string($ans['text']) ? $ans['text'] : '' }}</span></li>@endif
                                @if (($ans['visitAt'] ?? null) instanceof DateTimeInterface)<li class="d-flex"><label>{{ trans('lang.re_visit_at') }}</label><span>{{ RealEstate::display($ans['visitAt']) }}</span></li>@endif
                                @if (isset($ans['estimateMin']) || isset($ans['estimateMax']))<li class="d-flex"><label>{{ trans('lang.re_estimate') }}</label><span>{{ RealEstate::amount($ans['estimateMin'] ?? null, $cur) }} – {{ RealEstate::amount($ans['estimateMax'] ?? null, $cur) }}</span></li>@endif
                            </ul>
                        @else
                            <p class="text-muted mb-0">{{ trans('lang.re_no_answer') }}</p>
                        @endif
                        <p class="text-muted small mt-3 mb-0">{{ trans('lang.re_request_readonly') }}</p>
                    </div>
                </div>
                @php
                    $vf = is_array($req['visitFee'] ?? null) ? $req['visitFee'] : null;
                    $vp = is_array($req['visitPayment'] ?? null) ? $req['visitPayment'] : [];
                    $vr = is_array($req['visitReport'] ?? null) ? $req['visitReport'] : null;
                    $vps = App\Helpers\RealEstateVisitFee::payStatus($req);
                    $vEdit = in_array('re.requests.edit', $rePerms, true);
                    $vBy = App\Helpers\RealEstateVisitFee::deadline($req);
                @endphp
                @if ($kind === 'visit' && (App\Helpers\RealEstateVisitFee::hasFee($req) || $vr))
                    {{-- F100: the visit fee (Store panel / website) and the admin's part: no-show reports, commission owed --}}
                    <div class="card border" id="re_visit_fee_card">
                        <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.re_visit_fee') }}
                            <span class="badge {{ ['paid' => 'badge-success', 'paid_outside' => 'badge-success', 'proof_sent' => 'badge-info', 'refunded' => 'badge-secondary'][$vps] ?? 'badge-warning' }}" id="re_visit_pay_status">{{ trans('lang.re_visit_pay_' . $vps) }}</span></h3></div>
                        <div class="card-body">
                            <ul class="list-unstyled re-info-list mb-0">
                                @if ($vf)
                                    <li class="d-flex"><label>{{ trans('lang.re_visit_fee') }}</label><span>{{ RealEstate::amount($vf['amount'] ?? null, $vf['currency'] ?? $cur) }}
                                        @if (is_numeric($vf['commission'] ?? null))<span class="text-muted small"> · {{ trans('lang.re_admin_commission') }} {{ RealEstate::amount($vf['commission'], $vf['currency'] ?? $cur) }}@if (is_numeric($vf['commissionPercent'] ?? null)) ({{ $vf['commissionPercent'] + 0 }} %)@endif</span>@endif</span></li>
                                    <li class="d-flex"><label>{{ trans('lang.re_visit_payee') }}</label><span>{{ trans('lang.re_visit_payee_' . (($vf['payeeType'] ?? '') === 'agency' ? 'agency' : 'owner')) }} · {{ REC::personName($users[$vf['payeeUid'] ?? ''] ?? null) }}</span></li>
                                @endif
                                @if ($vBy && in_array($vps, ['unpaid'], true) && $st === 'visit_planned')<li class="d-flex"><label>{{ trans('lang.re_visit_pay_by') }}</label><span id="re_visit_pay_by">{{ RealEstate::display($vBy) }}</span></li>@endif
                                @if (($vp['paidAt'] ?? null) instanceof DateTimeInterface)<li class="d-flex"><label>{{ trans('lang.re_paid_at') }}</label><span>{{ RealEstate::display($vp['paidAt']) }}@if (!empty($vp['method'])) · {{ $vp['method'] }}@endif @if (!empty($vp['reference'])) · {{ $vp['reference'] }}@endif</span></li>@endif
                                @if (is_array($vp['proof'] ?? null))
                                    <li class="d-flex"><label>{{ trans('lang.re_visit_proof') }}</label><span>@if (!empty($vp['proof']['url']))<a href="{{ $vp['proof']['url'] }}" target="_blank" rel="noopener">{{ trans('lang.re_visit_proof_open') }}</a>@endif
                                        @if (!empty($vp['proof']['note'])) · {{ $vp['proof']['note'] }}@endif
                                        @if (!empty($vp['proof']['refusedReason']))<span class="text-danger small"> · {{ trans('lang.re_visit_proof_refused') }}: {{ $vp['proof']['refusedReason'] }}</span>@endif</span></li>
                                @endif
                                @if ($vps === 'paid_outside' && is_numeric($vp['commissionOwed'] ?? null))
                                    <li class="d-flex"><label>{{ trans('lang.re_visit_commission_label') }}</label><span id="re_visit_commission">{{ RealEstate::amount($vp['commissionOwed'], $vf['currency'] ?? $cur) }} · {{ trans('lang.re_visit_commission_' . (($vp['commissionStatus'] ?? '') === 'received' ? 'received' : 'owed')) }}
                                        @if ($vEdit && ($vp['commissionStatus'] ?? '') === 'owed')
                                            <form method="POST" action="{{ route('re.requests.visit.commission', $req['id']) }}" class="d-inline ml-2" onsubmit="return confirm('{{ trans('lang.re_visit_commission_confirm') }}')">@csrf
                                                <button type="submit" class="btn btn-sm btn-success" id="re_visit_commission_btn">{{ trans('lang.re_visit_commission_mark') }}</button></form>
                                        @endif</span></li>
                                @endif
                                @if (($vp['refundedAt'] ?? null) instanceof DateTimeInterface)<li class="d-flex"><label>{{ trans('lang.re_refunded_at') }}</label><span>{{ RealEstate::display($vp['refundedAt']) }}@if (!empty($vp['refundReason'])) <span class="text-muted small">· {{ trans('lang.re_visit_refund_' . $vp['refundReason']) }}</span>@endif</span></li>@endif
                                @if (($req['cancelReason'] ?? '') === 'visit_fee_unpaid')<li class="d-flex"><label>{{ trans('lang.re_visit_cancelled_label') }}</label><span class="text-danger">{{ trans('lang.re_visit_cancelled_unpaid') }}</span></li>@endif
                            </ul>
                            @if ($vr)
                                <hr>
                                <h4 class="h5">{{ trans('lang.re_visit_report') }} @if (empty($vr['decision']))<span class="badge badge-danger">{{ trans('lang.re_visit_report_open') }}</span>@else<span class="badge badge-secondary">{{ trans('lang.re_visit_report_' . $vr['decision']) }}</span>@endif</h4>
                                <ul class="list-unstyled re-info-list mb-2">
                                    <li class="d-flex"><label>{{ trans('lang.re_visit_report_reason') }}</label><span style="white-space:pre-line">{{ is_string($vr['reason'] ?? null) ? $vr['reason'] : '' }}</span></li>
                                    <li class="d-flex"><label>{{ trans('lang.re_sent_on') }}</label><span>{{ RealEstate::display($vr['at'] ?? null) }}</span></li>
                                    @if (!empty($vr['note']))<li class="d-flex"><label>{{ trans('lang.re_visit_report_note') }}</label><span>{{ $vr['note'] }}</span></li>@endif
                                </ul>
                                @if ($vEdit && empty($vr['decision']))
                                    <form method="POST" action="{{ route('re.requests.visit.report', $req['id']) }}" id="re_visit_report_form">@csrf
                                        <textarea name="note" class="form-control mb-2" rows="2" maxlength="300" placeholder="{{ trans('lang.re_visit_report_note_ph') }}"></textarea>
                                        <button type="submit" name="decision" value="refund" class="btn btn-success btn-sm" @if ($vps !== 'paid') disabled title="{{ trans('lang.re_visit_report_not_refundable') }}" @endif onclick="return confirm('{{ trans('lang.re_visit_report_refund_confirm') }}')">{{ trans('lang.re_visit_report_refund') }}</button>
                                        <button type="submit" name="decision" value="close" class="btn btn-secondary btn-sm">{{ trans('lang.re_visit_report_close') }}</button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
