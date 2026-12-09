{{-- Company routes (OF3 c): a table of handovers (on a route page or the Handovers list). Needs $rows, $owners, $showRoute,
     optional $routes. --}}
@php
    use App\Helpers\CompanyRoutes as CR;
    $crPerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $crEdit = in_array('company.routes.edit', $crPerms, true);
@endphp
<div class="table-responsive">
    <table class="table table-bordered mb-0 cr-handovers">
        <thead><tr>
            <th style="min-width:190px">{{ trans('lang.actions') }}</th><th>{{ trans('lang.cr_order') }}</th><th>{{ trans('lang.cr_from_company') }} → {{ trans('lang.cr_to_company') }}</th>
            @if ($showRoute)<th>{{ trans('lang.cr_route') }}</th>@endif
            <th>{{ trans('lang.cr_weight') }}</th><th>{{ trans('lang.cr_price') }}</th><th>{{ trans('lang.cr_commission') }}</th><th>{{ trans('lang.status') }}</th><th>{{ trans('lang.cr_payment') }}</th>
        </tr></thead>
        <tbody>
        @forelse ($rows as $h)
            @php
                $st = in_array($h['status'] ?? '', CR::STATUSES, true) ? $h['status'] : 'requested';
                $ps = in_array($h['paymentStatus'] ?? '', CR::PAYMENT_STATUSES, true) ? $h['paymentStatus'] : 'unpaid';
                $cur = (string)($h['currency'] ?? '');
                $rt = ($routes ?? [])[$h['routeId'] ?? ''] ?? null;
            @endphp
            <tr id="ho_{{ $h['id'] }}">
                <td>@if ($crEdit)
                    @if ($ps === 'paid' && in_array($st, ['accepted', 'collected'], true))
                        <form method="POST" action="{{ route('company.handovers.deliver', $h['id']) }}" class="mb-1 cr-deliver" onsubmit="return confirm({{ json_encode(trans('lang.cr_deliver_confirm')) }})">@csrf<button type="submit" class="btn btn-sm btn-outline-success">{{ trans('lang.cr_mark_delivered') }}</button></form>
                    @endif
                    @if (!in_array($st, ['delivered', 'cancelled', 'refused', 'payment_failed'], true) && !in_array($ps, ['settled', 'refunded'], true))
                        <form method="POST" action="{{ route('company.handovers.cancel', $h['id']) }}" class="cr-cancel">@csrf
                            <input type="text" name="reason" class="form-control form-control-sm mb-1" maxlength="300" required placeholder="{{ trans('lang.cr_cancel_reason') }}">
                            <button type="submit" class="btn btn-sm btn-outline-danger">{{ $ps === 'paid' ? trans('lang.cr_cancel_refund') : trans('lang.cr_cancel') }}</button></form>
                    @endif
                @endif</td>
                <td>@if (!empty($h['orderId']))<a href="{{ route('parcel_orders.edit', $h['orderId']) }}">{{ $h['orderId'] }}</a>@endif<div class="small text-muted">{{ CR::display($h['createdAt'] ?? null) }}</div></td>
                <td style="min-width:150px">{{ CR::companyName($owners[$h['fromOwnerId'] ?? ''] ?? null) }} → {{ CR::companyName($owners[$h['toOwnerId'] ?? ''] ?? null) }}</td>
                @if ($showRoute)<td>@if (!empty($h['routeId']))<a href="{{ route('company.routes.show', $h['routeId']) }}">{{ $rt ? CR::place($rt['from'] ?? '') . ' → ' . CR::place($rt['to'] ?? '') : $h['routeId'] }}</a>@endif</td>@endif
                <td>{{ is_numeric($h['weightKg'] ?? null) ? rtrim(rtrim(number_format((float)$h['weightKg'], 2, '.', ''), '0'), '.') . ' kg' : '' }}</td>
                <td>{{ CR::amount($h['total'] ?? ($h['price'] ?? null), $cur) }}</td>
                <td>{{ CR::amount($h['commission'] ?? null, $cur) }}</td>
                <td><span class="badge {{ CR::badge($st) }}">{{ trans('lang.cr_status_' . $st) }}</span>
                    @if (!empty($h['refuseReason']))<div class="small text-muted">{{ trans('lang.cr_reason_' . (in_array($h['refuseReason'], ['no_answer', 'no_room', 'not_enabled', 'route_cancelled', 'order_cancelled', 'gone'], true) ? $h['refuseReason'] : 'other')) }}</div>@endif
                    @if ($st === 'payment_failed')<div class="small text-danger">{{ trans('lang.cr_low_balance') }}</div>@endif</td>
                <td><span class="badge {{ CR::badge($ps) }}">{{ trans('lang.cr_pay_' . $ps) }}</span>
                    @if ($ps === 'settled' && is_numeric($h['ownerEarning'] ?? null))<div class="small text-muted">{{ trans('lang.cr_earning') }}: {{ CR::amount($h['ownerEarning'], $cur) }}</div>@endif</td>
            </tr>
        @empty
            <tr><td colspan="{{ $showRoute ? 9 : 8 }}" class="text-muted">{{ trans('lang.cr_no_handovers') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
