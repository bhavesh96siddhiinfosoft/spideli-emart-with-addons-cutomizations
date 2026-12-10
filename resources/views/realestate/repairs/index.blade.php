@extends('layouts.app')
{{-- Real Estate > Repairs and complaints (RE5 repairs, R11; D26-D29), read-only: the tenants' reports (open ones older than
     the region's days in red) and the repairs recorded by the agencies and owners (who paid, the owner's approval, what is
     still to take from the rents). --}}
@section('content')
@php
    use App\Helpers\RealEstate;
    use App\Helpers\RealEstateRepair as RR;
    $tb = ['open' => 'badge-warning', 'in_progress' => 'badge-info', 'solved' => 'badge-success', 'closed' => 'badge-secondary'];
    $rb = ['waiting_owner' => 'badge-warning', 'approved' => 'badge-info', 'refused' => 'badge-danger', 'settled' => 'badge-success', 'recorded' => 'badge-light'];
    $who = function ($d) use ($people, $agencies) {
        $a = $agencies[$d['agencyId'] ?? ''] ?? null; $o = $people[$d['ownerId'] ?? ''] ?? null;
        return $a ? ($a['name'] ?? '') . ' (' . trans('lang.re_agency') . ')' : ($o ? RealEstate::personName($o) . ' (' . trans('lang.re_owner') . ')' : '');
    };
@endphp
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => trans('lang.re_repair_menu')])
    <div class="container-fluid">
        <div class="card border">
            <div class="card-header border-0">
                <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.re_repair_menu') }}</h3>
                <p class="mb-3 text-dark-2">{{ trans('lang.re_repair_help') }}</p>
                <ul class="nav nav-tabs" id="re_repair_tabs">
                    <li class="nav-item"><a class="nav-link {{ $tab === 'tickets' ? 'active' : '' }}" href="{{ route('re.repairs') }}">{{ trans('lang.re_ticket_plural') }} ({{ array_sum($tCounts) }})</a></li>
                    <li class="nav-item"><a class="nav-link {{ $tab === 'repairs' ? 'active' : '' }}" href="{{ route('re.repairs', ['tab' => 'repairs']) }}">{{ trans('lang.re_repair_plural') }} ({{ array_sum($rCounts) }})</a></li>
                </ul>
                <form method="GET" action="{{ route('re.repairs') }}" class="form-inline mt-3" id="re_repair_filter">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <select name="status" class="form-control mr-2" onchange="this.form.submit()">
                        <option value="">{{ trans('lang.status') }}: {{ trans('lang.all') }}</option>
                        @foreach ($tab === 'tickets' ? RR::TICKET_STATUSES : RR::REPAIR_STATUSES as $s)
                            @php $c = ($tab === 'tickets' ? $tCounts : $rCounts)[$s] ?? 0; @endphp
                            <option value="{{ $s }}" {{ $status === $s ? 'selected' : '' }}>{{ trans(($tab === 'tickets' ? 'lang.re_ticket_status_' : 'lang.re_repair_status_') . $s) }}@if ($c) ({{ $c }})@endif</option>
                        @endforeach
                    </select>
                </form>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                @if ($tab === 'tickets')
                    <table class="table table-bordered mb-0" id="re_tickets">
                        <thead><tr><th>{{ trans('lang.re_ticket_subject') }}</th><th>{{ trans('lang.re_property') }}</th><th>{{ trans('lang.re_lease_tenant') }}</th><th>{{ trans('lang.re_managed_by') }}</th><th>{{ trans('lang.status') }}</th><th>{{ trans('lang.re_ticket_reported') }}</th></tr></thead>
                        <tbody>
                        @forelse ($tickets as $t)
                            @php $st = RR::ticketState($t); $late = $overdue[$t['id']] ?? false; @endphp
                            <tr id="ticket_{{ $t['id'] }}" class="{{ $late ? 'table-danger' : '' }}">
                                <td><a href="{{ route('re.repairs.ticket', $t['id']) }}">{{ $t['title'] ?? '' }}</a>
                                    <div class="small text-muted">{{ trans('lang.re_ticket_kind_' . (($t['kind'] ?? '') === 'complaint' ? 'complaint' : 'repair')) }}@if (($t['urgency'] ?? '') === 'urgent') · <span class="text-danger font-weight-bold">{{ trans('lang.re_ticket_urgent') }}</span>@endif</div></td>
                                <td>{{ $t['propertyTitle'] ?? '' }}</td>
                                <td>{{ RealEstate::personName($people[$t['tenantId'] ?? ''] ?? null) ?: ($t['tenantName'] ?? '') }}</td>
                                <td>{{ $who($t) }}</td>
                                <td><span class="badge {{ $tb[$st] }}">{{ trans('lang.re_ticket_status_' . $st) }}</span>@if ($late)<div class="small text-danger re-overdue">{{ trans('lang.re_ticket_overdue') }}</div>@endif</td>
                                <td class="small">{{ RealEstate::display($t['createdAt'] ?? null) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted">{{ trans('lang.re_ticket_none') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                @else
                    <table class="table table-bordered mb-0" id="re_repairs">
                        <thead><tr><th>{{ trans('lang.re_repair_title') }}</th><th>{{ trans('lang.re_property') }}</th><th>{{ trans('lang.re_managed_by') }}</th><th>{{ trans('lang.re_repair_cost') }}</th><th>{{ trans('lang.re_repair_paid_by') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
                        <tbody>
                        @forelse ($repairs as $r)
                            @php $st = RR::repairState($r); $cur = (string)($r['currency'] ?? ''); @endphp
                            <tr id="repair_{{ $r['id'] }}">
                                <td><a href="{{ route('re.repairs.show', $r['id']) }}">{{ $r['title'] ?? '' }}</a><div class="small text-muted">{{ $r['doneOn'] ?? '' }}</div></td>
                                <td>{{ $r['propertyTitle'] ?? '' }}</td>
                                <td>{{ $who($r) }}</td>
                                <td>{{ RealEstate::amount($r['cost'] ?? 0, $cur) }}@if ($st === 'approved')<div class="small text-muted">{{ trans('lang.re_repair_remaining', ['amount' => RealEstate::amount($r['remaining'] ?? 0, $cur)]) }}</div>@endif</td>
                                <td>{{ trans('lang.re_repair_by_' . (in_array($r['paidBy'] ?? '', RR::PAID_BY, true) ? $r['paidBy'] : 'owner')) }}</td>
                                <td><span class="badge {{ $rb[$st] }}">{{ trans('lang.re_repair_status_' . $st) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted">{{ trans('lang.re_repair_none') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
