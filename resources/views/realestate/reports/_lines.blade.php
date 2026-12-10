{{-- RE9: the body of a monthly summary ($data of RealEstateReports, $kind owner | agency | tenant). --}}
@php
    use App\Helpers\RealEstate;
    $fmt = function ($v, $c) { return RealEstate::amount($v, $c); };
    $day = function ($v) { return $v instanceof DateTimeInterface ? DateTimeImmutable::createFromInterface($v)->setTimezone(new DateTimeZone('UTC'))->format('d M Y') : ''; };
    $via = function ($v) { return trans('lang.re_rep_via_' . ($v === 'spideli' ? 'spideli' : 'outside')); };
@endphp
@if ($kind === 'tenant')
    <h6 class="font-weight-bold">{{ trans('lang.re_rep_rents_paid') }}</h6>
    <table class="table table-sm table-bordered" id="re_sum_paid">
        <thead><tr><th>{{ trans('lang.re_property') }}</th><th>{{ trans('lang.re_rent_period') }}</th><th>{{ trans('lang.re_rep_paid_on') }}</th><th>{{ trans('lang.re_rep_how') }}</th><th class="text-right">{{ trans('lang.re_rep_amount') }}</th></tr></thead>
        <tbody>
        @forelse ($data['paid'] as $r)
            <tr><td>{{ $r['propertyTitle'] ?? '' }}</td><td>{{ $r['period'] ?? '' }}</td><td>{{ $day($r['paidAt'] ?? null) }}</td><td>{{ $via($r['paidVia'] ?? '') }}</td><td class="text-right">{{ $fmt($r['amount'] ?? 0, $r['currency'] ?? '') }}</td></tr>
        @empty
            <tr><td colspan="5" class="text-muted">{{ trans('lang.re_rep_nothing') }}</td></tr>
        @endforelse
        </tbody>
        @if ($data['paidTotal'])<tfoot>@foreach ($data['paidTotal'] as $c => $sum)<tr class="font-weight-bold"><td colspan="4">{{ trans('lang.re_rep_total') }}</td><td class="text-right">{{ $fmt($sum, $c) }}</td></tr>@endforeach</tfoot>@endif
    </table>
@else
    @php
        $groups = $kind === 'owner' ? $data['properties'] : ['_' => ['title' => '', 'lines' => $data['lines'], 'totals' => $data['totals']]];
    @endphp
    @if ($kind === 'agency')
        <div class="row mb-3" id="re_sum_agency">
            <div class="col-sm-3"><div class="small text-muted">{{ trans('lang.re_rep_properties') }}</div><div class="h5 mb-0">{{ $data['properties'] }}</div></div>
            <div class="col-sm-3"><div class="small text-muted">{{ trans('lang.re_rep_rented') }}</div><div class="h5 mb-0">{{ $data['rented'] }}@if ($data['properties']) <small class="text-muted">({{ round($data['rented'] * 100 / max(1, $data['properties'])) }} %)</small>@endif</div></div>
            <div class="col-sm-3"><div class="small text-muted">{{ trans('lang.re_rep_estimates_done') }}</div><div class="h5 mb-0">{{ count($data['estimates']) }}</div></div>
            <div class="col-sm-3"><div class="small text-muted">{{ trans('lang.re_rep_owed_now') }}</div><div class="h5 mb-0">@forelse ($data['owed'] as $c => $v){{ $fmt($v, $c) }} @empty 0 @endforelse</div></div>
        </div>
    @endif
    @forelse ($groups as $pid => $g)
        @if ($kind === 'owner')<h6 class="font-weight-bold mt-3">{{ $g['title'] }}</h6>@endif
        <div class="table-responsive">
        <table class="table table-sm table-bordered re-sum-lines">
            <thead><tr>@if ($kind === 'agency')<th>{{ trans('lang.re_property') }}</th>@endif<th>{{ trans('lang.re_rent_period') }}</th><th>{{ trans('lang.re_rep_paid_on') }}</th><th>{{ trans('lang.re_rep_how') }}</th>
                <th class="text-right">{{ trans('lang.re_rep_amount') }}</th><th class="text-right">{{ trans('lang.re_rep_commission') }}</th><th class="text-right">{{ trans('lang.re_rep_fees') }}</th>
                <th class="text-right">{{ trans('lang.re_rep_repairs') }}</th><th class="text-right">{{ trans($kind === 'owner' ? 'lang.re_rep_net_owner' : 'lang.re_rep_net') }}</th></tr></thead>
            <tbody>
            @foreach ($g['lines'] as $l)
                <tr>@if ($kind === 'agency')<td>{{ $l['propertyTitle'] }}</td>@endif<td>{{ $l['period'] }}</td><td>{{ $day($l['paidAt']) }}</td><td>{{ $via($l['via']) }}</td>
                    <td class="text-right">{{ $fmt($l['amount'], $l['currency']) }}</td><td class="text-right">{{ $fmt($l['commission'], $l['currency']) }}</td><td class="text-right">{{ $fmt($l['fee'], $l['currency']) }}</td>
                    <td class="text-right">{{ $fmt($l['repairs'], $l['currency']) }}</td><td class="text-right font-weight-bold">{{ $fmt($l['net'], $l['currency']) }}</td></tr>
            @endforeach
            </tbody>
            <tfoot>@foreach ($g['totals'] as $c => $t)<tr class="font-weight-bold re-sum-total"><td colspan="{{ $kind === 'agency' ? 4 : 3 }}">{{ trans('lang.re_rep_total') }} ({{ $t['count'] }})</td>
                <td class="text-right">{{ $fmt($t['amount'], $c) }}</td><td class="text-right">{{ $fmt($t['commission'], $c) }}</td><td class="text-right">{{ $fmt($t['fee'], $c) }}</td><td class="text-right">{{ $fmt($t['repairs'], $c) }}</td><td class="text-right">{{ $fmt($t['net'], $c) }}</td></tr>@endforeach</tfoot>
        </table>
        </div>
    @empty
        <p class="text-muted" id="re_sum_no_rents">{{ trans('lang.re_rep_no_rents') }}</p>
    @endforelse
    @if ($kind === 'owner' && count($data['properties']) > 1)
        <h6 class="font-weight-bold mt-3">{{ trans('lang.re_rep_all_properties') }}</h6>
        <table class="table table-sm table-bordered" id="re_sum_grand">
            <tbody>@foreach ($data['totals'] as $c => $t)<tr class="font-weight-bold"><td>{{ trans('lang.re_rep_total') }} ({{ $t['count'] }})</td><td class="text-right">{{ $fmt($t['amount'], $c) }}</td><td class="text-right">{{ $fmt($t['commission'], $c) }}</td><td class="text-right">{{ $fmt($t['fee'], $c) }}</td><td class="text-right">{{ $fmt($t['repairs'], $c) }}</td><td class="text-right">{{ $fmt($t['net'], $c) }}</td></tr>@endforeach</tbody>
        </table>
    @endif
    <p class="small text-muted">{{ trans('lang.re_rep_parts_help') }}</p>
@endif
@if (!empty($data['unpaid']))
    <h6 class="font-weight-bold mt-3">{{ trans('lang.re_rep_unpaid') }}</h6>
    <table class="table table-sm table-bordered" id="re_sum_unpaid">
        <thead><tr><th>{{ trans('lang.re_property') }}</th><th>{{ trans('lang.re_rent_period') }}</th><th>{{ trans('lang.status') }}</th><th class="text-right">{{ trans('lang.re_rep_amount') }}</th></tr></thead>
        <tbody>@foreach ($data['unpaid'] as $r)<tr><td>{{ $r['propertyTitle'] ?? '' }}</td><td>{{ $r['period'] ?? '' }}</td><td>{{ trans('lang.re_rent_status_' . (in_array($r['status'] ?? '', ['due', 'late', 'declared'], true) ? $r['status'] : 'due')) }}</td><td class="text-right">{{ $fmt($r['amount'] ?? 0, $r['currency'] ?? '') }}</td></tr>@endforeach</tbody>
    </table>
@endif
@if ($kind === 'owner' && !empty($data['ownerRepairs']))
    <h6 class="font-weight-bold mt-3">{{ trans('lang.re_rep_owner_repairs') }}</h6>
    <table class="table table-sm table-bordered" id="re_sum_repairs">
        <tbody>@foreach ($data['ownerRepairs'] as $x)<tr><td>{{ $x['propertyTitle'] ?? '' }}</td><td>{{ $x['title'] ?? '' }}</td><td>{{ $x['doneOn'] ?? '' }}</td><td class="text-right">{{ $fmt($x['cost'] ?? 0, $x['currency'] ?? '') }}</td></tr>@endforeach</tbody>
    </table>
@endif
@if ($kind === 'agency' && $data['estimates'])
    <h6 class="font-weight-bold mt-3">{{ trans('lang.re_rep_estimates_done') }}</h6>
    <table class="table table-sm table-bordered" id="re_sum_estimates">
        <tbody>@foreach ($data['estimates'] as $q)<tr><td>{{ $day($q['answeredAt'] ?? null) }}</td><td>{{ trim((string)($q['estimateOf']['address'] ?? '') . ' ' . (string)($q['estimateOf']['city'] ?? '')) }}</td><td class="text-right">{{ $fmt($q['agencyEarning'] ?? 0, $q['currency'] ?? '') }}</td></tr>@endforeach</tbody>
    </table>
@endif
