@extends('layouts.app')
{{-- Real Estate > Repairs and complaints > a repair (RE5 repairs, D26-D29), read-only: the cost, the invoice, who paid, the
     owner's approval, and what was taken from which rents (through Spideli: paid to the agency; outside: kept from the cash). --}}
@section('content')
@php
    use App\Helpers\RealEstate;
    use App\Helpers\RealEstateRepair as RR;
    $st = RR::repairState($r);
    $cur = (string)($r['currency'] ?? '');
    $rb = ['waiting_owner' => 'badge-warning', 'approved' => 'badge-info', 'refused' => 'badge-danger', 'settled' => 'badge-success', 'recorded' => 'badge-light'];
    $agency = $agencies[$r['agencyId'] ?? ''] ?? null; $owner = $people[$r['ownerId'] ?? ''] ?? null;
    $paidBy = in_array($r['paidBy'] ?? '', RR::PAID_BY, true) ? $r['paidBy'] : 'owner';
@endphp
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => trans('lang.re_repair'), 'crumbs' => [trans('lang.re_repair_menu') => route('re.repairs', ['tab' => 'repairs'])]])
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-5">
                <div class="card border">
                    <div class="card-header border-0 d-flex justify-content-between align-items-center">
                        <h3 class="text-dark-2 mb-0 h4">{{ $r['title'] ?? '' }}</h3>
                        <span class="badge {{ $rb[$st] }}" id="re_repair_status">{{ trans('lang.re_repair_status_' . $st) }}</span>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled re-info-list mb-0" id="re_repair_info">
                            <li class="d-flex"><label>{{ trans('lang.re_property') }}</label><span>@if (preg_match(RealEstate::ID, (string)($r['propertyId'] ?? '')))<a href="{{ route('re.properties.show', $r['propertyId']) }}">{{ $r['propertyTitle'] ?? '' }}</a>@else{{ $r['propertyTitle'] ?? '' }}@endif</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_managed_by') }}</label><span>@if ($agency){{ $agency['name'] ?? '' }} ({{ trans('lang.re_agency') }})@elseif ($owner){{ RealEstate::personName($owner) }} ({{ trans('lang.re_owner') }})@endif</span></li>
                            @if ($agency && $owner)<li class="d-flex"><label>{{ trans('lang.re_owner') }}</label><span>{{ RealEstate::personName($owner) }}</span></li>@endif
                            <li class="d-flex"><label>{{ trans('lang.re_repair_cost') }}</label><span id="re_repair_cost">{{ RealEstate::amount($r['cost'] ?? 0, $cur) }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_repair_paid_by') }}</label><span>{{ trans('lang.re_repair_by_' . $paidBy) }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_repair_done_on') }}</label><span>{{ $r['doneOn'] ?? '' }}</span></li>
                            @if (!empty($r['invoice']['url']) && preg_match('#^https://firebasestorage\.googleapis\.com/#', (string)$r['invoice']['url']))<li class="d-flex"><label>{{ trans('lang.re_repair_invoice') }}</label><span><a href="{{ $r['invoice']['url'] }}" target="_blank" rel="noopener">{{ trans('lang.re_open') }}</a></span></li>@endif
                            @if (preg_match(RealEstate::ID, (string)($r['ticketId'] ?? '')))<li class="d-flex"><label>{{ trans('lang.re_ticket') }}</label><span><a href="{{ route('re.repairs.ticket', $r['ticketId']) }}">{{ trans('lang.re_open') }}</a></span></li>@endif
                            @if (!empty($r['ownerAnswer']) && is_array($r['ownerAnswer']))<li class="d-flex"><label>{{ trans('lang.re_repair_owner_answer') }}</label><span>{{ RealEstate::display($r['ownerAnswer']['at'] ?? null) }}@if (!empty($r['ownerAnswer']['note']))<div class="small" style="white-space:pre-line">{{ $r['ownerAnswer']['note'] }}</div>@endif</span></li>@endif
                            @if ($st === 'approved')<li class="d-flex"><label>{{ trans('lang.re_repair_still') }}</label><span id="re_repair_remaining">{{ RealEstate::amount($r['remaining'] ?? 0, $cur) }}</span></li>@endif
                        </ul>
                        @if (!empty($r['description']))<p class="mt-3 mb-0" style="white-space:pre-line">{{ $r['description'] }}</p>@endif
                        <p class="small text-muted mt-3 mb-0">{{ trans('lang.re_repair_rule_' . ($paidBy === 'agency' && $owner ? 'agency' : 'recorded')) }}</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card border">
                    <div class="card-header border-0"><h3 class="text-dark-2 mb-0 h5">{{ trans('lang.re_repair_taken') }}</h3></div>
                    <div class="card-body">
                        <table class="table table-sm table-bordered mb-0" id="re_repair_deductions">
                            <thead><tr><th>{{ trans('lang.re_rent_period') }}</th><th>{{ trans('lang.amount') }}</th><th>{{ trans('lang.re_repair_how') }}</th><th>{{ trans('lang.date') }}</th></tr></thead>
                            <tbody>
                            @forelse ((array)($r['deductions'] ?? []) as $d)
                                <tr><td>{{ $d['period'] ?? '' }}</td><td>{{ RealEstate::amount($d['amount'] ?? 0, $cur) }}</td>
                                    <td>{{ trans(($d['via'] ?? '') === 'outside' ? 'lang.re_repair_via_outside' : 'lang.re_repair_via_spideli') }}</td><td class="small">{{ RealEstate::display($d['at'] ?? null) }}</td></tr>
                            @empty
                                <tr><td colspan="4" class="text-muted">{{ trans('lang.re_repair_nothing_taken') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
