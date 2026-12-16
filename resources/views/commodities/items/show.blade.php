@extends('layouts.app')
{{-- Commodities > an item (the operator's page): the details as posted, the owner and their document check, the status actions
     (check / refuse, in progress, reopen, cancel, extend), the fee for this item (C9), the interests with the proposed prices and
     the contact details (seen only here, C6 / C7), a deal from one interest (C10: through Spideli = the buyer pays it, the money
     held; outside = recorded), the deals (settle, cancel and refund, fee received). --}}
@section('content')
@php
    use App\Helpers\Commodities as C;
    $perms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $edit = in_array('com.items.edit', $perms, true);
    $st = C::state($item);
    $cur = (string)($item['currency'] ?? '');
    $owner = $users[$item['ownerId'] ?? ''] ?? null;
    $docState = ($owner['commoditiesDocumentVerify'] ?? null) === true ? 'approved' : (($owner['commoditiesDocumentVerify'] ?? null) === false ? 'pending' : 'none');
    $photos = array_values(array_filter((array)($item['photos'] ?? []), function ($u) { return is_string($u) && preg_match('#^https://#', $u); }));
    $hasOpenDeal = (bool)array_filter($deals, function ($d) { return in_array(C::dealState($d), C::OPEN_DEAL, true); });
    $who = function ($uid) use ($users) { $u = $users[$uid] ?? null; return $u ? C::personName($u) : $uid; };
    $contact = function ($uid) use ($users) { $u = $users[$uid] ?? []; return trim(implode(' · ', array_filter([(string)($u['email'] ?? ''), trim((string)($u['countryCode'] ?? '') . ' ' . (string)($u['phoneNumber'] ?? ''))]))); };
@endphp
<div class="page-wrapper">
    @include('commodities._top', ['pageTitle' => ($item['code'] ?? '') . ' - ' . ($item['title'] ?? ''), 'crumbs' => [trans('lang.com_items') => route('com.items')]])
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-6">
                <div class="card border">
                    <div class="card-header border-0 d-flex justify-content-between align-items-center"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.com_details') }}</h3>
                        <span class="badge {{ C::badge($st) }} px-3 py-2" id="com_item_status">{{ trans('lang.com_status_' . $st) }}</span></div>
                    <div class="card-body">
                        <ul class="list-unstyled com-info-list mb-0">
                            <li class="d-flex mb-2"><label>{{ trans('lang.com_code') }}</label><span>{{ $item['code'] ?? '' }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.com_section') }}</label><span>{{ trans('lang.com_section_' . (in_array($item['section'] ?? '', C::SECTIONS, true) ? $item['section'] : 'available')) }} · {{ trans('lang.com_kind_' . (in_array($item['kind'] ?? '', C::KINDS, true) ? $item['kind'] : 'product')) }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.com_title') }}</label><span>{{ $item['title'] ?? '' }}</span></li>
                            @if (($item['kind'] ?? '') === 'service')
                                <li class="d-flex mb-2"><label>{{ trans('lang.com_looking_for') }}</label><span style="white-space:pre-line">{{ $item['lookingFor'] ?? '' }}</span></li>
                            @else
                                <li class="d-flex mb-2"><label>{{ trans('lang.com_product') }}</label><span>{{ $item['productName'] ?? '' }}</span></li>
                                <li class="d-flex mb-2"><label>{{ trans('lang.com_quantity') }}</label><span>@if (is_numeric($item['quantity'] ?? null)){{ rtrim(rtrim(number_format((float)$item['quantity'], 2, '.', ''), '0'), '.') }} {{ $item['unit'] ?? '' }}@endif</span></li>
                                <li class="d-flex mb-2"><label>{{ trans('lang.com_quality') }}</label><span>{{ $item['quality'] ?? '' }}</span></li>
                                <li class="d-flex mb-2"><label>{{ ($item['section'] ?? '') === 'needs' ? trans('lang.com_target_price') : trans('lang.com_price') }}</label>
                                    <span>{{ !empty($item['priceOnRequest']) ? trans('lang.com_price_on_request') : (is_numeric($item['price'] ?? null) ? C::amount($item['price'], $cur) . ' / ' . ($item['unit'] ?? '') : '-') }}</span></li>
                            @endif
                            <li class="d-flex mb-2"><label>{{ trans('lang.com_place') }}</label><span>{{ trim(($item['city'] ?? '') . ', ' . $region, ', ') }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.com_valid_until') }}</label><span>{{ C::display($item['validUntil'] ?? null, 'd M Y') }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.com_posted') }}</label><span>{{ C::display($item['createdAt'] ?? null) }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.com_description') }}</label><span style="white-space:pre-line">{{ $item['description'] ?? '' }}</span></li>
                            @if ($st === 'refused' && !empty($item['refusedReason']))<li class="d-flex mb-2"><label>{{ trans('lang.com_refused_reason') }}</label><span class="text-danger">{{ $item['refusedReason'] }}</span></li>@endif
                        </ul>
                        @if ($photos)<div class="d-flex flex-wrap mt-2" style="gap:8px">@foreach ($photos as $ph)<a href="{{ $ph }}" target="_blank" rel="noopener"><img src="{{ $ph }}" alt="" style="width:110px;height:80px;object-fit:cover;border-radius:8px"></a>@endforeach</div>@endif
                    </div>
                </div>
                <div class="card border">
                    <div class="card-header border-0"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.com_owner') }}</h3></div>
                    <div class="card-body" id="com_owner">
                        <p class="mb-1"><strong>{{ C::personName($owner) }}</strong></p>
                        <p class="mb-1 small">{{ $contact($item['ownerId'] ?? '') }}</p>
                        <p class="mb-0 small">{{ trans('lang.com_documents') }}: <span class="badge {{ $docState === 'approved' ? 'badge-success' : ($docState === 'pending' ? 'badge-warning' : 'badge-secondary') }}">{{ trans('lang.com_docs_' . $docState) }}</span>
                            @if (in_array('documents.list', $perms) && !empty($item['ownerId']))<a href="{{ route('documents.review', ['commodities', $item['ownerId']]) }}" class="ml-2">{{ trans('lang.com_check_documents') }}</a>@endif</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                @if ($edit)
                <div class="card border">
                    <div class="card-header border-0"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.com_actions') }}</h3></div>
                    <div class="card-body" id="com_actions">
                        @if ($st === 'waiting')
                            <form method="POST" action="{{ route('com.items.act', [$item['id'], 'approve']) }}" class="d-inline">@csrf<button type="submit" class="btn btn-success mb-2" id="com_approve">{{ trans('lang.com_approve') }}</button></form>
                            <form method="POST" action="{{ route('com.items.act', [$item['id'], 'refuse']) }}" class="form-inline mb-2" style="gap:6px">@csrf
                                <input type="text" name="reason" class="form-control" maxlength="300" required placeholder="{{ trans('lang.com_reason') }}"><button type="submit" class="btn btn-outline-danger" id="com_refuse">{{ trans('lang.com_refuse') }}</button></form>
                        @endif
                        @if ($st === 'open')<form method="POST" action="{{ route('com.items.act', [$item['id'], 'progress']) }}" class="d-inline">@csrf<button type="submit" class="btn btn-info mb-2">{{ trans('lang.com_set_in_progress') }}</button></form>@endif
                        @if ($st === 'in_progress' && !$hasOpenDeal)<form method="POST" action="{{ route('com.items.act', [$item['id'], 'reopen']) }}" class="d-inline">@csrf<button type="submit" class="btn btn-outline-info mb-2">{{ trans('lang.com_reopen') }}</button></form>@endif
                        @if (in_array($st, ['open', 'expired', 'in_progress'], true))
                            <form method="POST" action="{{ route('com.items.act', [$item['id'], 'extend']) }}" class="form-inline mb-2" style="gap:6px">@csrf
                                <label class="mb-0 small" for="com_until">{{ trans('lang.com_valid_until') }}</label><input type="date" id="com_until" name="validUntil" class="form-control" required>
                                <button type="submit" class="btn btn-outline-primary">{{ trans('lang.com_extend') }}</button></form>
                        @endif
                        @if (!in_array($st, C::FINAL, true))
                            <form method="POST" action="{{ route('com.items.act', [$item['id'], 'cancel']) }}" class="form-inline mb-2" style="gap:6px" onsubmit="return confirm({{ json_encode(trans('lang.com_cancel_confirm')) }})">@csrf
                                <input type="text" name="reason" class="form-control" maxlength="300" placeholder="{{ trans('lang.com_reason') }}"><button type="submit" class="btn btn-outline-secondary">{{ trans('lang.com_cancel_item') }}</button></form>
                        @endif
                        {{-- C9: the fee for this item; empty = the region's default --}}
                        <form method="POST" action="{{ route('com.items.act', [$item['id'], 'fee']) }}" class="form-inline mt-2" style="gap:6px" id="com_fee_form">@csrf
                            <label class="mb-0 small">{{ trans('lang.com_fee') }}</label>
                            <select name="feeType" class="form-control"><option value="">{{ trans('lang.com_fee_default') }}</option>
                                @foreach (C::FEE_TYPES as $t)<option value="{{ $t }}" {{ $rule['override'] && $rule['type'] === $t ? 'selected' : '' }}>{{ trans('lang.com_fee_' . $t) }}</option>@endforeach</select>
                            <input type="number" name="feeValue" class="form-control" min="0" step="0.01" style="width:120px" value="{{ $rule['override'] ? $rule['value'] : '' }}">
                            <button type="submit" class="btn btn-outline-primary">{{ trans('lang.save') }}</button>
                        </form>
                        <p class="small text-muted mt-1 mb-0" id="com_fee_now">{{ trans('lang.com_fee_now', ['fee' => $rule['type'] === 'percent' ? rtrim(rtrim(number_format($rule['value'], 2, '.', ''), '0'), '.') . ' %' : C::amount($rule['value'], $cur)]) }} {{ $rule['override'] ? trans('lang.com_fee_this_item') : trans('lang.com_fee_region') }}</p>
                    </div>
                </div>
                @endif
            </div>
        </div>
        <div class="row">
            <div class="col-12">
                <div class="card border">
                    <div class="card-header border-0"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.com_interests') }} <span class="counter ml-1">{{ count($interests) }}</span></h3><p class="mb-0 small text-muted">{{ trans('lang.com_interests_help') }}</p></div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="display nowrap table table-hover table-striped table-bordered event-datatable" width="100%" id="com_interests" data-empty="{{ trans('lang.com_no_interests') }}">
                                <thead><tr><th>{{ trans('lang.com_customer') }}</th><th>{{ trans('lang.com_proposed_price') }}</th><th>{{ trans('lang.com_quantity') }}</th><th>{{ trans('lang.com_message') }}</th><th>{{ trans('lang.com_posted') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
                                <tbody>
                                @foreach ($interests as $iid => $in)
                                    @php $is = in_array($in['status'] ?? '', ['new', 'chosen', 'declined'], true) ? $in['status'] : 'new'; @endphp
                                    <tr id="int_{{ $iid }}"><td>{{ $who($in['userId'] ?? '') }}<div class="small text-muted">{{ $contact($in['userId'] ?? '') }}</div></td>
                                        <td>{{ is_numeric($in['price'] ?? null) ? C::amount($in['price'], $cur) : '' }}</td><td>{{ is_numeric($in['quantity'] ?? null) ? rtrim(rtrim(number_format((float)$in['quantity'], 2, '.', ''), '0'), '.') . ' ' . ($item['unit'] ?? '') : '' }}</td>
                                        <td style="white-space:normal;max-width:240px">{{ $in['message'] ?? '' }}</td>
                                        <td data-order="{{ ($in['createdAt'] ?? null) instanceof DateTimeInterface ? $in['createdAt']->getTimestamp() : 0 }}">{{ C::display($in['createdAt'] ?? null) }}</td>
                                        <td><span class="badge {{ C::badge($is) }}">{{ trans('lang.com_int_' . $is) }}</span></td></tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if ($edit && in_array($st, ['open', 'in_progress'], true) && !$hasOpenDeal && $interests)
                            {{-- C10: a deal from one interest --}}
                            <form method="POST" action="{{ route('com.items.deal', $item['id']) }}" class="border rounded p-3 mt-3" id="com_deal_form">@csrf
                                <h5 class="mb-2">{{ trans('lang.com_make_deal') }}</h5>
                                <div class="form-row">
                                    <div class="col-md-6 mb-2 com-select2"><label class="small">{{ trans('lang.com_interest') }}</label>
                                        <select name="interestId" id="com_deal_interest" class="form-control" required>@foreach ($interests as $iid => $in)@if (($in['status'] ?? 'new') !== 'declined')<option value="{{ $iid }}">{{ $who($in['userId'] ?? '') }}@if (is_numeric($in['price'] ?? null)) - {{ C::amount($in['price'], $cur) }}@endif</option>@endif @endforeach</select></div>
                                    <div class="col-md-6 mb-2"><label class="small">{{ trans('lang.com_agreed_amount') }} ({{ $cur }})</label><input type="number" name="amount" class="form-control" min="0" step="0.01" required value="{{ old('amount') }}"></div>
                                    <div class="col-12 mb-2 com-select2"><label class="small d-block">{{ trans('lang.com_payment') }}</label>
                                        <select name="payment" id="com_deal_payment" class="form-control" required><option value="spideli">{{ trans('lang.com_pay_spideli') }}</option><option value="outside">{{ trans('lang.com_pay_outside') }}</option></select></div>
                                </div>
                                <p class="small text-muted mb-2">{{ trans('lang.com_deal_help') }}</p>
                                <button type="submit" class="btn btn-primary" id="com_make_deal">{{ trans('lang.com_make_deal') }}</button>
                            </form>
                        @endif
                    </div>
                </div>
                <div class="card border">
                    <div class="card-header border-0"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.com_deals') }}</h3></div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="display nowrap table table-hover table-striped table-bordered event-datatable" width="100%" id="com_deals" data-empty="{{ trans('lang.com_no_deals') }}">
                                <thead><tr><th>{{ trans('lang.com_buyer') }} → {{ trans('lang.com_seller') }}</th><th>{{ trans('lang.com_rep_amount') }}</th><th>{{ trans('lang.com_fee') }}</th><th>{{ trans('lang.com_payment') }}</th><th>{{ trans('lang.status') }}</th><th class="no-sort">{{ trans('lang.actions') }}</th></tr></thead>
                                <tbody>
                                @foreach ($deals as $did => $d)
                                    @php $ds = C::dealState($d); $dc = (string)($d['currency'] ?? $cur); @endphp
                                    <tr id="deal_{{ $did }}">
                                        <td style="white-space:normal">{{ $who($d['buyerId'] ?? '') }} → {{ $who($d['sellerId'] ?? '') }}</td>
                                        <td>{{ C::amount($d['amount'] ?? 0, $dc) }}</td>
                                        <td>{{ C::amount($d['fee']['amount'] ?? 0, $dc) }}@if (($d['payment'] ?? '') === 'outside' && $ds === 'settled')<div class="small {{ !empty($d['feeReceived']) ? 'text-success' : 'text-danger' }}">{{ !empty($d['feeReceived']) ? trans('lang.com_fee_received') : trans('lang.com_fee_owed') }}</div>@endif</td>
                                        <td>{{ trans('lang.com_pay_' . (($d['payment'] ?? '') === 'spideli' ? 'spideli' : 'outside')) }}</td>
                                        <td><span class="badge {{ C::badge($ds) }}">{{ trans('lang.com_deal_' . $ds) }}</span>@if (!empty($d['refunded']))<div class="small text-muted">{{ trans('lang.com_refunded', ['amount' => C::amount($d['refunded'], $dc)]) }}</div>@endif</td>
                                        <td>@if ($edit)
                                            @if (($ds === 'paid') || ($ds === 'agreed'))<form method="POST" action="{{ route('com.deals.act', [$did, 'settle']) }}" class="d-inline" onsubmit="return confirm({{ json_encode(trans('lang.com_settle_confirm')) }})">@csrf<button type="submit" class="btn btn-sm btn-success mb-1">{{ trans('lang.com_settle') }}</button></form>@endif
                                            @if (in_array($ds, C::OPEN_DEAL, true))<form method="POST" action="{{ route('com.deals.act', [$did, 'cancel']) }}" class="d-inline" onsubmit="return confirm({{ json_encode($ds === 'paid' ? trans('lang.com_cancel_refund_confirm') : trans('lang.com_cancel_deal_confirm')) }})">@csrf<button type="submit" class="btn btn-sm btn-outline-danger mb-1">{{ trans('lang.com_cancel_deal') }}</button></form>@endif
                                            @if ($ds === 'settled' && ($d['payment'] ?? '') === 'outside' && empty($d['feeReceived']))<form method="POST" action="{{ route('com.deals.act', [$did, 'fee-received']) }}" class="d-inline">@csrf<button type="submit" class="btn btn-sm btn-outline-primary mb-1">{{ trans('lang.com_mark_fee_received') }}</button></form>@endif
                                        @endif</td>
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
</div>
@endsection
@section('scripts')
@include('events._datatable')
<script>
    $(function () { if ($.fn.select2) { $('#com_deal_interest, #com_deal_payment').select2({ width: '100%', minimumResultsForSearch: 6 }); } });
</script>
@endsection
