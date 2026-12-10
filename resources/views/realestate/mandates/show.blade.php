@extends('layouts.app')
{{-- Real Estate > Mandates > one mandate (RE4, client's answers 10 Dec): the property, the owner, the agency, the fee the
     owner accepted, the dates and the history; the admin corrects the fee or ends the mandate at once. --}}
@section('content')
@php
    use App\Helpers\RealEstate;
    use App\Helpers\RealEstateMandate as M;
    $rePerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $canEdit = in_array('re.properties.edit', $rePerms, true);
    $st = M::state($m);
    $badge = ['requested' => 'badge-warning', 'active' => 'badge-success', 'ending' => 'badge-info', 'ended' => 'badge-secondary', 'refused' => 'badge-danger', 'cancelled' => 'badge-light'];
    $pct = function ($v) { return is_numeric($v) ? rtrim(rtrim(number_format((float)$v, 2, '.', ''), '0'), '.') . ' %' : ''; };
    $who = function ($by) { $by = (string)$by; return $by === 'system' ? trans('lang.re_mandate_by_system') : (strpos($by, 'admin:') === 0 ? trans('lang.re_mandate_by_admin') . ' (' . substr($by, 6) . ')' : trans('lang.re_mandate_by_' . (in_array($by, ['owner', 'agency'], true) ? $by : 'system'))); };
@endphp
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => trans('lang.re_mandate'), 'crumbs' => [trans('lang.re_mandate_plural') => route('re.mandates')]])
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-7">
                <div class="card border">
                    <div class="card-header border-0 d-flex justify-content-between align-items-center">
                        <h3 class="text-dark-2 mb-0 h4">{{ $m['propertyTitle'] ?? '' }}</h3>
                        <span class="badge {{ $badge[$st] }}" id="re_mandate_status">{{ trans('lang.re_mandate_status_' . $st) }}</span>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled re-info-list mb-0" id="re_mandate_info">
                            <li class="d-flex"><label>{{ trans('lang.re_property') }}</label><span>@if ($property)<a href="{{ route('re.properties.show', $property['id']) }}">{{ $property['title'] ?? $property['id'] }}</a>@else{{ $m['propertyId'] ?? '' }}@endif</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_owner') }}</label><span>@if ($owner)<a href="{{ route('owners.view', $owner['id']) }}">{{ RealEstate::personName($owner) }}</a>@else{{ $m['ownerId'] ?? '' }}@endif</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_agency') }}</label><span>@if ($agency)<a href="{{ route('re.agencies.show', $agency['id']) }}">{{ $agency['name'] ?? $agency['id'] }}</a>@else{{ $m['agencyName'] ?? ($m['agencyId'] ?? '') }}@endif</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_management_fee') }}</label><span id="re_mandate_fee">{{ $pct($m['feePercent'] ?? null) }} {{ trans('lang.re_of_the_rent') }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_mandate_requested_on') }}</label><span>{{ RealEstate::display($m['requestedAt'] ?? ($m['createdAt'] ?? null)) }}</span></li>
                            @if (($m['startedAt'] ?? null) instanceof DateTimeInterface)<li class="d-flex"><label>{{ trans('lang.re_mandate_started_on') }}</label><span>{{ RealEstate::display($m['startedAt']) }}</span></li>@endif
                            @if ($st === 'refused')<li class="d-flex"><label>{{ trans('lang.re_mandate_refused_on') }}</label><span>{{ RealEstate::display($m['answeredAt'] ?? null) }}@if (!empty($m['refuseReason']))<div class="small" style="white-space:pre-line">{{ $m['refuseReason'] }}</div>@endif</span></li>@endif
                            @if (($m['noticeAt'] ?? null) instanceof DateTimeInterface)<li class="d-flex"><label>{{ trans('lang.re_mandate_notice') }}</label><span>{{ RealEstate::display($m['noticeAt']) }} · {{ $who($m['noticeBy'] ?? '') }}
                                @if (!empty($m['endReason']))<div class="small" style="white-space:pre-line">{{ $m['endReason'] }}</div>@endif</span></li>@endif
                            @if (($m['endsAt'] ?? null) instanceof DateTimeInterface && $st === 'ending')<li class="d-flex"><label>{{ trans('lang.re_mandate_ends') }}</label><span id="re_mandate_ends">{{ RealEstate::display($m['endsAt']) }}</span></li>@endif
                            @if (($m['endedAt'] ?? null) instanceof DateTimeInterface)<li class="d-flex"><label>{{ trans('lang.re_mandate_ended_on') }}</label><span>{{ RealEstate::display($m['endedAt']) }} · {{ $who($m['endedBy'] ?? '') }}</span></li>@endif
                        </ul>
                    </div>
                </div>
                <div class="card border">
                    <div class="card-header border-0"><h3 class="text-dark-2 mb-0 h5">{{ trans('lang.re_mandate_history') }}</h3></div>
                    <div class="card-body">
                        <table class="table table-sm table-bordered mb-0" id="re_mandate_history">
                            <thead><tr><th>{{ trans('lang.date') }}</th><th>{{ trans('lang.re_mandate_by') }}</th><th>{{ trans('lang.re_mandate_what') }}</th></tr></thead>
                            <tbody>
                            @foreach (array_reverse(is_array($m['history'] ?? null) ? $m['history'] : []) as $h)
                                <tr><td class="small">{{ RealEstate::display($h['at'] ?? null) }}</td><td class="small">{{ $who($h['by'] ?? '') }}</td>
                                    <td>{{ trans('lang.re_mandate_event_' . (in_array($h['action'] ?? '', ['requested', 'cancelled', 'accepted', 'refused', 'notice', 'ended', 'fee_corrected'], true) ? $h['action'] : 'other')) }}@if (!empty($h['note']))<div class="small text-muted" style="white-space:pre-line">{{ $h['note'] }}</div>@endif</td></tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card border">
                    <div class="card-body">
                        <p class="small text-muted mb-3">{{ trans('lang.re_mandate_rules', ['days' => $noticeDays]) }}</p>
                        @if ($canEdit && in_array($st, M::OPEN, true))
                            <form method="POST" action="{{ route('re.mandates.fee', $m['id']) }}" class="mb-4" id="re_mandate_fee_form">
                                @csrf
                                <h5>{{ trans('lang.re_mandate_correct_fee') }}</h5>
                                <div class="d-flex" style="gap:8px">
                                    <input type="number" class="form-control" name="feePercent" min="0" max="100" step="0.01" required value="{{ $m['feePercent'] ?? '' }}" style="max-width:140px">
                                    <input type="text" class="form-control" name="reason" maxlength="300" placeholder="{{ trans('lang.re_reason') }}">
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm mt-2">{{ trans('lang.save') }}</button>
                            </form>
                        @endif
                        @if ($canEdit && in_array($st, M::RUNNING, true))
                            <form method="POST" action="{{ route('re.mandates.end', $m['id']) }}" id="re_mandate_end_form" onsubmit="return confirm({{ json_encode(trans('lang.re_mandate_end_confirm')) }})">
                                @csrf
                                <h5>{{ trans('lang.re_mandate_end_now') }}</h5>
                                <p class="small text-muted">{{ trans('lang.re_mandate_end_now_help') }}</p>
                                <input type="text" class="form-control mb-2" name="reason" maxlength="300" required placeholder="{{ trans('lang.re_reason') }}">
                                <button type="submit" class="btn btn-outline-danger btn-sm">{{ trans('lang.re_mandate_end_now') }}</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
