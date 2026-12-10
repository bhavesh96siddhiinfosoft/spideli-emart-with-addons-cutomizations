@extends('layouts.app')
{{-- Real Estate > Reports > Monthly summaries (RE9, D17 +; D30-D32): view, print / PDF or export the month of an agency, an
     owner (their statement: per property, the rents paid in the month and their parts, the unpaid ones, the repairs they paid)
     or a tenant (the rents paid, the unpaid ones). --}}
@section('content')
@php
    use App\Helpers\RealEstate;
    $fmt = function ($v, $c) { return RealEstate::amount($v, $c); };
    $day = function ($v) { return $v instanceof DateTimeInterface ? DateTimeImmutable::createFromInterface($v)->setTimezone(new DateTimeZone('UTC'))->format('d M Y') : ''; };
    $name = $choices[$kind][$id] ?? '';
@endphp
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => trans('lang.re_rep_summary_menu'), 'crumbs' => [trans('lang.re_rep_menu') => route('re.reports')]])
    <div class="container-fluid">
        <div class="card border mb-3 re-no-print">
            <div class="card-body">
                <form method="GET" action="{{ route('re.reports.summary') }}" class="form-inline" id="re_sum_filter" style="gap:8px">
                    <select name="kind" class="form-control" id="re_sum_kind" onchange="reSumKind()">
                        @foreach (['owner', 'agency', 'tenant'] as $k)<option value="{{ $k }}" {{ $kind === $k ? 'selected' : '' }}>{{ trans('lang.re_rep_kind_' . $k) }}</option>@endforeach
                    </select>
                    @foreach (['owner', 'agency', 'tenant'] as $k)
                        <select class="form-control re-sum-who" data-kind="{{ $k }}" {{ $kind === $k ? 'name=id' : 'style=display:none' }} aria-label="{{ trans('lang.re_rep_kind_' . $k) }}">
                            <option value="">{{ trans('lang.re_rep_choose') }}</option>
                            @foreach ($choices[$k] as $cid => $cname)<option value="{{ $cid }}" {{ $kind === $k && $id === (string)$cid ? 'selected' : '' }}>{{ $cname }}</option>@endforeach
                        </select>
                    @endforeach
                    <select name="month" class="form-control">@foreach ($months as $m)<option value="{{ $m }}" {{ $month === $m ? 'selected' : '' }}>{{ $m }}</option>@endforeach</select>
                    <button type="submit" class="btn btn-primary">{{ trans('lang.re_rep_show') }}</button>
                    @if ($data)
                        <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="mdi mdi-printer"></i> {{ trans('lang.re_rep_print') }}</button>
                        <a class="btn btn-outline-primary" href="{{ route('re.reports.summary.export', ['kind' => $kind, 'id' => $id, 'month' => $month]) }}"><i class="mdi mdi-download"></i> CSV</a>
                    @endif
                </form>
            </div>
        </div>
        @if ($data)
            <div class="card border" id="re_sum">
                <div class="card-body">
                    <h4 class="mb-1">{{ trans('lang.re_rep_title_' . $kind, ['name' => $name]) }}</h4>
                    <p class="text-muted mb-3">{{ trans('lang.re_rep_month_of', ['month' => $month]) }} · {{ trans('lang.re_rep_basis') }}</p>
                    @include('realestate.reports._lines', ['data' => $data, 'kind' => $kind])
                </div>
            </div>
        @elseif ($id !== '')
            <p class="text-muted">{{ trans('lang.re_not_found') }}</p>
        @else
            <p class="text-muted" id="re_sum_pick">{{ trans('lang.re_rep_pick') }}</p>
        @endif
    </div>
</div>
<style>@media print { .re-no-print, .left-sidebar, .topbar, .page-titles, footer { display: none !important; } .page-wrapper { margin: 0 !important; padding-top: 0 !important; } #re_sum { border: 0 !important; } }</style>
<script>
function reSumKind() {
    var k = document.getElementById('re_sum_kind').value;
    document.querySelectorAll('.re-sum-who').forEach(function (s) {
        var on = s.getAttribute('data-kind') === k;
        s.style.display = on ? '' : 'none';
        if (on) { s.setAttribute('name', 'id'); } else { s.removeAttribute('name'); }
    });
}
</script>
@endsection
