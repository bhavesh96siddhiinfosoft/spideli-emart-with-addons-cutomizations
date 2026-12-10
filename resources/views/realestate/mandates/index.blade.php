@extends('layouts.app')
{{-- Real Estate > Mandates (RE4, client's answers 10 Dec): owners hand properties to agencies. Asked by the owner and
     accepted or refused by the agency in the Store panel; notice given by either there; followed here. --}}
@section('content')
@php
    use App\Helpers\RealEstate;
    use App\Helpers\RealEstateMandate as M;
    $badge = ['requested' => 'badge-warning', 'active' => 'badge-success', 'ending' => 'badge-info', 'ended' => 'badge-secondary', 'refused' => 'badge-danger', 'cancelled' => 'badge-light'];
    $pct = function ($v) { return is_numeric($v) ? rtrim(rtrim(number_format((float)$v, 2, '.', ''), '0'), '.') . ' %' : ''; };
@endphp
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => trans('lang.re_mandate_plural')])
    <div class="container-fluid">
        <div class="card border">
            <div class="card-header border-0">
                <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.re_mandate_plural') }}
                    @if (!empty($counts['requested']))<span class="badge badge-warning" id="re_mandates_waiting">{{ $counts['requested'] }} {{ trans('lang.re_mandate_status_requested') }}</span>@endif</h3>
                <p class="mb-0 text-dark-2">{{ trans('lang.re_mandates_help') }}</p>
                <form method="GET" action="{{ route('re.mandates') }}" class="form-inline mt-3" id="re_mandates_filter">
                    <select name="status" class="form-control mr-2 mb-2" onchange="this.form.submit()">
                        <option value="">{{ trans('lang.status') }}: {{ trans('lang.all') }}</option>
                        @foreach (M::STATUSES as $s)<option value="{{ $s }}" {{ $status === $s ? 'selected' : '' }}>{{ trans('lang.re_mandate_status_' . $s) }}@if (!empty($counts[$s])) ({{ $counts[$s] }})@endif</option>@endforeach
                    </select>
                </form>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered mb-0" id="re_mandates">
                        <thead><tr><th>{{ trans('lang.re_property') }}</th><th>{{ trans('lang.re_owner') }}</th><th>{{ trans('lang.re_agency') }}</th><th>{{ trans('lang.re_management_fee') }}</th><th>{{ trans('lang.status') }}</th><th>{{ trans('lang.re_sent_on') }}</th></tr></thead>
                        <tbody>
                        @forelse ($rows as $m)
                            @php $st = M::state($m); $a = $agencies[$m['agencyId'] ?? ''] ?? null; $o = $owners[$m['ownerId'] ?? ''] ?? null; @endphp
                            <tr id="mandate_{{ $m['id'] }}">
                                <td><a href="{{ route('re.mandates.show', $m['id']) }}">{{ $m['propertyTitle'] ?? ($m['propertyId'] ?? '') }}</a></td>
                                <td>{{ $o ? RealEstate::personName($o) : '' }}</td>
                                <td>{{ $a['name'] ?? ($m['agencyName'] ?? '') }}</td>
                                <td>{{ $pct($m['feePercent'] ?? null) }}</td>
                                <td><span class="badge {{ $badge[$st] }}">{{ trans('lang.re_mandate_status_' . $st) }}</span>
                                    @if ($st === 'ending' && ($m['endsAt'] ?? null) instanceof DateTimeInterface)<div class="small text-muted">{{ trans('lang.re_mandate_ends_on', ['date' => RealEstate::display($m['endsAt'])]) }}</div>@endif</td>
                                <td class="small">{{ RealEstate::display($m['createdAt'] ?? null) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted">{{ trans('lang.re_mandates_none') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
