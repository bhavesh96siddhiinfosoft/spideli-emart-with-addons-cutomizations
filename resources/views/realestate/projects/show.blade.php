@extends('layouts.app')
{{-- Real Estate > Projects > a project (RE6; D33-D36): the details, the owner's acceptance, the stages and the updates, the
     budget and the spending (recorded only), the pre-sale units and the reservations (deposits paid outside Spideli). The admin
     hides it from spideli.com (reason) or shows it again. --}}
@section('content')
@php
    use App\Helpers\RealEstate;
    use App\Helpers\RealEstateProject as P;
    $rePerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $canEdit = in_array('re.properties.edit', $rePerms, true);
    $st = P::state($p); $os = P::ownerState($p); $cur = (string)($p['currency'] ?? '');
    $agency = $agencies[$p['agencyId'] ?? ''] ?? null; $owner = $people[$p['ownerId'] ?? ''] ?? null;
    $photos = function ($list) { return array_values(array_filter((array)$list, function ($u) { return is_string($u) && preg_match('#^https://firebasestorage\.googleapis\.com/#', $u); })); };
    $ub = ['available' => 'badge-success', 'reserved' => 'badge-warning', 'sold' => 'badge-secondary'];
    $rb = ['requested' => 'badge-warning', 'confirmed' => 'badge-success', 'refused' => 'badge-danger', 'cancelled' => 'badge-light'];
@endphp
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => trans('lang.re_prj_project'), 'crumbs' => [trans('lang.re_prj_plural') => route('re.projects')]])
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-5">
                <div class="card border">
                    <div class="card-header border-0 d-flex justify-content-between align-items-center">
                        <h3 class="text-dark-2 mb-0 h4">{{ $p['title'] ?? '' }}</h3>
                        <span class="badge {{ ['active' => 'badge-success', 'completed' => 'badge-primary', 'cancelled' => 'badge-secondary'][$st] }}" id="re_prj_status">{{ trans('lang.re_prj_status_' . $st) }}</span>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled re-info-list mb-0" id="re_prj_info">
                            <li class="d-flex"><label>{{ trans('lang.re_prj_place') }}</label><span>{{ trim(($p['address'] ?? '') . ', ' . ($p['city'] ?? ''), ', ') }}</span></li>
                            @if ($agency)<li class="d-flex"><label>{{ trans('lang.re_agency') }}</label><span><a href="{{ route('re.agencies.show', $agency['id']) }}">{{ $agency['name'] ?? '' }}</a></span></li>@endif
                            @if ($owner)<li class="d-flex"><label>{{ trans('lang.re_owner') }}</label><span>{{ RealEstate::personName($owner) }}@if ($os !== '') · {{ trans('lang.re_prj_owner_' . $os) }}@endif</span></li>@endif
                            <li class="d-flex"><label>{{ trans('lang.re_prj_progress') }}</label><span id="re_prj_progress">{{ (int)($p['progress'] ?? 0) }} %@if (!empty($p['expectedEnd'])) · {{ trans('lang.re_prj_expected', ['date' => $p['expectedEnd']]) }}@endif</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_prj_budget') }}</label><span id="re_prj_budget">{{ is_numeric($p['budget'] ?? null) ? RealEstate::amount($p['budget'], $cur) : '-' }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_prj_spent_label') }}</label><span id="re_prj_spent">{{ RealEstate::amount($spent, $cur) }}@if ($left !== null) · {{ trans('lang.re_prj_left', ['amount' => RealEstate::amount($left, $cur)]) }}@endif</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_prj_site') }}</label><span>@if (!empty($p['hidden']))<span class="text-danger">{{ trans('lang.re_prj_hidden') }}: {{ $p['hidden']['reason'] ?? '' }}</span>@elseif (P::isPublic($p)){{ trans('lang.re_prj_on_site') }}@else{{ trans('lang.re_prj_not_on_site') }}@endif</span></li>
                        </ul>
                        @if (!empty($p['description']))<p class="mt-3 mb-2" style="white-space:pre-line">{{ $p['description'] }}</p>@endif
                        @if ($photos($p['photos'] ?? []))<div class="d-flex flex-wrap" style="gap:6px">@foreach ($photos($p['photos']) as $u)<a href="{{ $u }}" target="_blank" rel="noopener"><img src="{{ $u }}" alt="" style="width:84px;height:64px;object-fit:cover;border-radius:6px"></a>@endforeach</div>@endif
                        @if ($canEdit)
                            <form method="POST" action="{{ route('re.projects.hide', $p['id']) }}" class="mt-3" id="re_prj_hide_form">@csrf
                                @if (empty($p['hidden']))
                                    <input type="hidden" name="action" value="hide">
                                    <input type="text" class="form-control form-control-sm mb-2" name="reason" maxlength="300" required placeholder="{{ trans('lang.re_reason') }}">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">{{ trans('lang.re_prj_hide') }}</button>
                                @else
                                    <input type="hidden" name="action" value="show">
                                    <button type="submit" class="btn btn-outline-success btn-sm">{{ trans('lang.re_prj_show_again') }}</button>
                                @endif
                            </form>
                        @endif
                    </div>
                </div>
                <div class="card border">
                    <div class="card-header border-0"><h3 class="text-dark-2 mb-0 h5">{{ trans('lang.re_prj_expenses') }}</h3></div>
                    <div class="card-body">
                        <table class="table table-sm table-bordered mb-0" id="re_prj_expenses">
                            <tbody>
                            @forelse ($expenses as $x)
                                <tr><td class="small">{{ $x['date'] ?? '' }}</td><td>{{ $x['title'] ?? '' }}@if (!empty($x['invoice']['url']) && preg_match('#^https://firebasestorage\.googleapis\.com/#', (string)$x['invoice']['url'])) · <a href="{{ $x['invoice']['url'] }}" target="_blank" rel="noopener">{{ trans('lang.re_repair_invoice') }}</a>@endif</td><td class="text-right">{{ RealEstate::amount($x['amount'] ?? 0, $cur) }}</td></tr>
                            @empty
                                <tr><td class="text-muted">{{ trans('lang.re_prj_no_expenses') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card border">
                    <div class="card-header border-0"><h3 class="text-dark-2 mb-0 h5">{{ trans('lang.re_prj_stages') }}</h3></div>
                    <div class="card-body">
                        <table class="table table-sm table-bordered mb-3" id="re_prj_stages">
                            <thead><tr><th>{{ trans('lang.re_prj_stage') }}</th><th>{{ trans('lang.re_prj_planned') }}</th><th>{{ trans('lang.re_prj_done_on') }}</th><th>{{ trans('lang.re_prj_progress') }}</th></tr></thead>
                            <tbody>
                            @forelse ((array)($p['stages'] ?? []) as $s)
                                <tr><td>{{ $s['title'] ?? '' }}@if (!empty($s['note']))<div class="small text-muted" style="white-space:pre-line">{{ $s['note'] }}</div>@endif</td><td class="small">{{ $s['plannedEnd'] ?? '' }}</td><td class="small">{{ $s['doneOn'] ?? '' }}</td>
                                    <td style="min-width:120px"><div class="progress" style="height:8px"><div class="progress-bar" style="width:{{ max(0, min(100, (int)($s['progress'] ?? 0))) }}%"></div></div><span class="small">{{ (int)($s['progress'] ?? 0) }} %</span></td></tr>
                            @empty
                                <tr><td colspan="4" class="text-muted">{{ trans('lang.re_prj_no_stages') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                        <h6 class="font-weight-bold">{{ trans('lang.re_prj_updates') }}</h6>
                        <div id="re_prj_updates">
                            @forelse ($updates as $u)
                                <div class="border rounded p-2 mb-2"><div class="small text-muted">{{ RealEstate::display($u['at'] ?? null) }} · {{ $u['by'] ?? '' }}@if (isset($u['progress'])) · {{ (int)$u['progress'] }} %@endif</div>
                                    @if (!empty($u['text']))<div style="white-space:pre-line">{{ $u['text'] }}</div>@endif
                                    @if ($photos($u['photos'] ?? []))<div class="d-flex flex-wrap mt-1" style="gap:6px">@foreach ($photos($u['photos']) as $ph)<a href="{{ $ph }}" target="_blank" rel="noopener"><img src="{{ $ph }}" alt="" style="width:64px;height:48px;object-fit:cover;border-radius:6px"></a>@endforeach</div>@endif</div>
                            @empty
                                <p class="text-muted small">{{ trans('lang.re_prj_no_updates') }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>
                <div class="card border">
                    <div class="card-header border-0"><h3 class="text-dark-2 mb-0 h5">{{ trans('lang.re_prj_presale') }}</h3></div>
                    <div class="card-body">
                        <table class="table table-sm table-bordered mb-3" id="re_prj_units">
                            <thead><tr><th>{{ trans('lang.re_prj_unit') }}</th><th>{{ trans('lang.re_type') }}</th><th>{{ trans('lang.re_prj_area') }}</th><th>{{ trans('lang.re_prj_price') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
                            <tbody>
                            @forelse ($units as $u)
                                @php $us = in_array($u['status'] ?? '', P::UNIT_STATUSES, true) ? $u['status'] : 'available'; @endphp
                                <tr><td>{{ $u['title'] ?? '' }}</td><td>{{ $types[$u['typeId'] ?? ''] ?? '' }}</td><td>{{ is_numeric($u['area'] ?? null) ? $u['area'] . ' m²' : '' }}</td><td>{{ RealEstate::amount($u['price'] ?? 0, $u['currency'] ?? $cur) }}</td><td><span class="badge {{ $ub[$us] }}">{{ trans('lang.re_prj_unit_' . $us) }}</span></td></tr>
                            @empty
                                <tr><td colspan="5" class="text-muted">{{ trans('lang.re_prj_no_units') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                        <h6 class="font-weight-bold">{{ trans('lang.re_prj_reservations') }}</h6>
                        <table class="table table-sm table-bordered mb-0" id="re_prj_reservations">
                            <tbody>
                            @forelse ($reservations as $r)
                                @php $rs = in_array($r['status'] ?? '', P::RESERVATION_STATUSES, true) ? $r['status'] : 'requested'; $unit = collect($units)->firstWhere('id', $r['unitId'] ?? ''); @endphp
                                <tr><td>{{ $unit['title'] ?? '' }}</td><td>{{ RealEstate::personName($people[$r['clientId'] ?? ''] ?? null) ?: ($r['clientName'] ?? '') }}</td><td class="small">{{ RealEstate::display($r['createdAt'] ?? null) }}</td>
                                    <td><span class="badge {{ $rb[$rs] }}">{{ trans('lang.re_prj_res_' . $rs) }}</span>
                                        @if (!empty($r['deposit']['amount']))<div class="small">{{ trans('lang.re_prj_deposit', ['amount' => RealEstate::amount($r['deposit']['amount'], $unit['currency'] ?? $cur), 'date' => $r['deposit']['paidOn'] ?? '']) }}</div>@endif</td></tr>
                            @empty
                                <tr><td class="text-muted">{{ trans('lang.re_prj_no_reservations') }}</td></tr>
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
