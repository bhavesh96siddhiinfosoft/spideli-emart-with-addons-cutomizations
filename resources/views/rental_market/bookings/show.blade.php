@extends('layouts.app')
{{-- Car Rental > Bookings > one booking: the vehicle, owner and customer; the dates, with or without driver, by the day or the
     hour; the purpose and destination the customer gave (R7); the money (price, delivery, deposit, Spideli's commission, the
     owner's share, refunds); pick-up and return with their photos (R9); the extras (R14); the damage claim (R11: the admin
     decides how much of the deposit goes to the owner); the admin's cancel before pick-up (R12: full refund at once). --}}
@section('content')
@php
    use App\Helpers\Rental;
    $perms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $canEdit = in_array('rm.bookings.edit', $perms);
    $st = Rental::bookingState($b);
    $cur = (string)($b['currency'] ?? '');
    $pay = (string)($b['paymentStatus'] ?? 'pending');
    $dep = (string)($b['depositStatus'] ?? 'none');
    $damage = is_array($b['damage'] ?? null) ? $b['damage'] : [];
    $hand = function ($k) use ($b) { return is_array($b[$k] ?? null) ? $b[$k] : []; };
    $photos = function ($list) { return array_values(array_filter((array)$list, function ($u) { return is_string($u) && preg_match('#^https://#i', $u); })); };
@endphp
<div class="page-wrapper">
    @include('rental_market._top', ['pageTitle' => trans('lang.rm_booking') . ' ' . ($b['code'] ?? $b['id']), 'crumbs' => [trans('lang.rm_booking_plural') => route('rm.bookings')]])
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-7">
                <div class="card border">
                    <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ $b['code'] ?? $b['id'] }} <span class="badge {{ Rental::badge($st) }}" id="rm_bk_status">{{ trans('lang.rm_booking_' . $st) }}</span></h3></div>
                    <div class="card-body">
                        <ul class="list-unstyled tr-info-list" id="rm_bk_info">
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_vehicle') }}</label><span>@if ($l)<a href="{{ route('rm.listings.show', $b['listingId']) }}">{{ Rental::vehicleName($l) }}</a>@else - @endif</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_owner') }}</label><span>{{ $owner }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_customer') }}</label><span>{{ $customer ? trim(($customer['firstName'] ?? '') . ' ' . ($customer['lastName'] ?? '')) : '-' }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_pickup') }}</label><span>{{ Rental::display($b['startAt'] ?? null) }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_return') }}</label><span>{{ Rental::display($b['endAt'] ?? null) }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_modes') }}</label><span>{{ trans(!empty($b['withDriver']) ? 'lang.rm_with_driver' : 'lang.rm_without_driver') }} · {{ trans(($b['unit'] ?? '') === 'hour' ? 'lang.rm_n_hours' : 'lang.rm_n_days', ['n' => (int)($b['units'] ?? 0)]) }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_purpose') }}</label><span id="rm_bk_purpose">{{ in_array($b['purpose'] ?? '', Rental::PURPOSES, true) ? trans('lang.rm_purpose_' . $b['purpose']) : ($b['purpose'] ?? '-') }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_destination') }}</label><span id="rm_bk_destination">{{ $b['destination'] ?? '-' }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_delivery') }}</label><span>{{ !empty($b['delivery']['address']) ? $b['delivery']['address'] : trans('lang.rm_at_owner_place') }}</span></li>
                            @if (empty($b['withDriver']))<li class="d-flex mb-2"><label>{{ trans('lang.rm_licence') }}</label><span>@if (!empty($b['licence']['url']) && preg_match('#^https://#i', $b['licence']['url']))<a href="{{ $b['licence']['url'] }}" target="_blank" rel="noopener">{{ trans('lang.view') }}</a>@else - @endif</span></li>@endif
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_booked_on') }}</label><span>{{ Rental::display($b['createdAt'] ?? null) }}</span></li>
                            @if ($st === 'requested' && ($b['acceptBy'] ?? null) instanceof DateTimeInterface)<li class="d-flex mb-2"><label>{{ trans('lang.rm_answer_by') }}</label><span>{{ Rental::display($b['acceptBy']) }}</span></li>@endif
                            @if ($st === 'cancelled')<li class="d-flex mb-2"><label>{{ trans('lang.rm_cancelled_by') }}</label><span>{{ trans('lang.rm_by_' . (in_array($b['cancelledBy'] ?? '', ['customer', 'owner', 'admin'], true) ? $b['cancelledBy'] : 'owner')) }} · {{ Rental::display($b['cancelledAt'] ?? null) }}{{ !empty($b['cancelReason']) ? ' · ' . $b['cancelReason'] : '' }}</span></li>@endif
                        </ul>
                    </div>
                </div>
                @foreach (['pickup' => 'rm_pickup', 'return' => 'rm_return'] as $k => $label)
                    @php $h = $hand($k); @endphp
                    @if ($h)
                    <div class="card border" id="rm_bk_{{ $k }}">
                        <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.' . $label) }}: {{ Rental::display($h['at'] ?? null) }}</h3></div>
                        <div class="card-body">
                            <p class="mb-2">{{ trans('lang.rm_fuel_level') }}: {{ $h['fuel'] ?? '-' }} · {{ trans('lang.rm_km') }}: {{ $h['km'] ?? '-' }}</p>
                            <div class="d-flex flex-wrap" style="gap:8px">@foreach ($photos($h['photos'] ?? []) as $ph)<a href="{{ $ph }}" target="_blank" rel="noopener"><img src="{{ $ph }}" alt="" style="width:110px;height:80px;object-fit:cover;border-radius:6px"></a>@endforeach</div>
                        </div>
                    </div>
                    @endif
                @endforeach
                @if (!empty($b['extras']))
                <div class="card border" id="rm_bk_extras">
                    <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.rm_extras') }}</h3></div>
                    <div class="card-body"><table class="table table-bordered mb-0"><tbody>
                        @foreach ((array)$b['extras'] as $x)
                            <tr><td>{{ trans(($x['kind'] ?? '') === 'km' ? 'lang.rm_extra_km' : 'lang.rm_extra_hour') }} × {{ $x['qty'] ?? '' }}</td><td>{{ Rental::amount($x['amount'] ?? null, $cur) }}</td>
                                <td>{{ !empty($x['settled']) ? trans('lang.rm_pay_settled') : (!empty($x['paid']) ? trans('lang.rm_pay_paid') : trans('lang.rm_pay_pending')) }}</td></tr>
                        @endforeach
                    </tbody></table></div>
                </div>
                @endif
            </div>
            <div class="col-lg-5">
                <div class="card border" id="rm_bk_money">
                    <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.rm_money') }} <span class="badge {{ Rental::badge($pay) }}">{{ trans('lang.rm_pay_' . (in_array($pay, ['pending', 'paid', 'refunded', 'settled'], true) ? $pay : 'pending')) }}</span></h3></div>
                    <div class="card-body">
                        <ul class="list-unstyled tr-info-list mb-0">
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_price') }}</label><span>{{ trans(($b['unit'] ?? '') === 'hour' ? 'lang.rm_n_hours' : 'lang.rm_n_days', ['n' => (int)($b['units'] ?? 0)]) }} × {{ Rental::amount($b['unitPrice'] ?? null, $cur) }} = {{ Rental::amount($b['price'] ?? null, $cur) }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_delivery_fee') }}</label><span>{{ Rental::amount($b['deliveryFee'] ?? 0, $cur) }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_total') }}</label><span class="font-weight-bold">{{ Rental::amount($b['total'] ?? null, $cur) }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_deposit') }}</label><span>{{ Rental::amount($b['deposit'] ?? 0, $cur) }}@if ((float)($b['deposit'] ?? 0) > 0) <span class="badge {{ Rental::badge($dep) }}">{{ trans('lang.rm_deposit_' . (in_array($dep, ['held', 'released', 'claimed', 'refunded'], true) ? $dep : 'none')) }}</span>@endif</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_payment_method') }}</label><span>{{ $b['payment']['method'] ?? ($b['paymentMethod'] ?? '-') }}</span></li>
                            @if (isset($b['commission']))<li class="d-flex mb-2"><label>{{ trans('lang.rm_commission') }}</label><span>{{ Rental::amount($b['commission'], $cur) }} ({{ $b['commissionPercent'] ?? 0 }} %)</span></li>@endif
                            @if (isset($b['ownerEarning']))<li class="d-flex mb-2"><label>{{ trans('lang.rm_owner_earning') }}</label><span>{{ Rental::amount($b['ownerEarning'], $cur) }}</span></li>@endif
                            @if (isset($b['refunded']))<li class="d-flex mb-2"><label>{{ trans('lang.rm_refunded') }}</label><span>{{ Rental::amount($b['refunded'], $cur) }}{{ !empty($b['refundReason']) ? ' · ' . trans('lang.rm_why_' . $b['refundReason']) : '' }}</span></li>@endif
                        </ul>
                        @if ($plan['action'] !== 'none')<p class="text-muted small mt-2 mb-0" id="rm_bk_next">{{ trans('lang.rm_next_step_' . $plan['action']) }}</p>@endif
                    </div>
                </div>
                @if (!empty($damage['reported']))
                <div class="card border" id="rm_bk_damage">
                    <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.rm_damage') }}</h3></div>
                    <div class="card-body">
                        <p class="mb-1">{{ Rental::display($damage['reportedAt'] ?? null) }}@if (isset($damage['claimed'])) · {{ trans('lang.rm_damage_claimed') }} {{ Rental::amount($damage['claimed'], $cur) }}@endif</p>
                        <p style="white-space:pre-line">{{ $damage['note'] ?? '' }}</p>
                        <div class="d-flex flex-wrap mb-3" style="gap:8px">@foreach ($photos($damage['photos'] ?? []) as $ph)<a href="{{ $ph }}" target="_blank" rel="noopener"><img src="{{ $ph }}" alt="" style="width:110px;height:80px;object-fit:cover;border-radius:6px"></a>@endforeach</div>
                        @if (!empty($damage['decision']))
                            <div class="alert alert-info mb-0" id="rm_damage_decision">{{ trans('lang.rm_damage_decided', ['owner' => Rental::amount($damage['decision']['toOwner'] ?? 0, $cur), 'customer' => Rental::amount($damage['decision']['toCustomer'] ?? 0, $cur)]) }}<br>{{ $damage['decision']['note'] ?? '' }} · {{ $damage['decision']['by'] ?? '' }}</div>
                        @elseif ($canEdit && $dep === 'held')
                            <form method="POST" action="{{ route('rm.bookings.damage', $b['id']) }}" id="rm_damage_form" onsubmit="return confirm({{ json_encode(trans('lang.rm_damage_confirm')) }})">@csrf
                                <div class="form-group"><label for="rm_to_owner">{{ trans('lang.rm_damage_to_owner', ['max' => Rental::amount($b['deposit'] ?? 0, $cur)]) }}</label>
                                    <input type="number" class="form-control" id="rm_to_owner" name="toOwner" min="0" max="{{ (float)($b['deposit'] ?? 0) }}" step="0.01" required value="{{ old('toOwner', $damage['claimed'] ?? '') }}"></div>
                                <div class="form-group"><label for="rm_damage_note">{{ trans('lang.rm_damage_note') }}</label><textarea class="form-control" id="rm_damage_note" name="note" maxlength="500" rows="2" required>{{ old('note') }}</textarea></div>
                                <button type="submit" class="btn btn-primary">{{ trans('lang.rm_damage_decide') }}</button>
                            </form>
                        @endif
                    </div>
                </div>
                @endif
                @if ($canEdit && in_array($st, ['requested', 'accepted'], true))
                <div class="card border" id="rm_bk_cancel">
                    <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.rm_cancel_booking') }}</h3></div>
                    <div class="card-body">
                        <p class="text-muted small">{{ trans('lang.rm_cancel_booking_help') }}</p>
                        <form method="POST" action="{{ route('rm.bookings.cancel', $b['id']) }}" onsubmit="return confirm({{ json_encode(trans('lang.rm_cancel_confirm')) }})">@csrf
                            <div class="form-group"><input type="text" class="form-control" name="reason" maxlength="300" required placeholder="{{ trans('lang.rm_reason') }}"></div>
                            <button type="submit" class="btn btn-danger">{{ trans('lang.rm_cancel_booking') }}</button>
                        </form>
                    </div>
                </div>
                @endif
                @if (!empty($b['review']['rating']))
                <div class="card border" id="rm_bk_review">
                    <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.rm_review') }}</h3></div>
                    <div class="card-body"><p class="mb-1">{{ str_repeat('★', max(0, min(5, (int)$b['review']['rating']))) }}{{ str_repeat('☆', 5 - max(0, min(5, (int)$b['review']['rating']))) }}</p><p class="mb-0">{{ $b['review']['comment'] ?? '' }}</p></div>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
