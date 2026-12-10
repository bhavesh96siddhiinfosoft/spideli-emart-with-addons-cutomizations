@extends('layouts.app')
{{-- Real Estate > Reports (RE9, R10.3; D30-D32): the region's figures for a period of months, built from the records when the
     page opens: listings, requests, rentals, the rents paid (Spideli's commission, the agencies' fees, the repairs, the owners'
     share), what is owed and late, the paid estimates. Print / PDF (the browser) and CSV per table. --}}
@section('content')
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => trans('lang.re_rep_menu')])
    <div class="container-fluid">
        <div class="card border mb-3 re-no-print">
            <div class="card-body">
                <form method="GET" action="{{ route('re.reports') }}" class="form-inline" id="re_rep_filter" style="gap:8px">
                    <select name="region" class="form-control" aria-label="{{ trans('lang.re_rep_region') }}">
                        <option value="">{{ trans('lang.re_rep_all_regions') }}</option>
                        @foreach ($regions as $rid => $rname)<option value="{{ $rid }}" {{ $region === $rid ? 'selected' : '' }}>{{ $rname }}</option>@endforeach
                    </select>
                    <label class="mb-0">{{ trans('lang.re_rep_from') }}</label>
                    <select name="from" class="form-control">@foreach ($months as $m)<option value="{{ $m }}" {{ $from === $m ? 'selected' : '' }}>{{ $m }}</option>@endforeach</select>
                    <label class="mb-0">{{ trans('lang.re_rep_to') }}</label>
                    <select name="to" class="form-control">@foreach ($months as $m)<option value="{{ $m }}" {{ $to === $m ? 'selected' : '' }}>{{ $m }}</option>@endforeach</select>
                    <button type="submit" class="btn btn-primary">{{ trans('lang.re_rep_show') }}</button>
                    <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="mdi mdi-printer"></i> {{ trans('lang.re_rep_print') }}</button>
                    <a href="{{ route('re.reports.summary') }}" class="btn btn-outline-primary ml-auto">{{ trans('lang.re_rep_summary_menu') }}</a>
                </form>
                <p class="small text-muted mb-0 mt-2">{{ trans('lang.re_rep_help') }}</p>
            </div>
        </div>
        <h4 class="mb-3 re-print-title">{{ trans('lang.re_rep_menu') }} · {{ $region !== '' ? ($regions[$region] ?? '') : trans('lang.re_rep_all_regions') }} · {{ $from === $to ? $from : $from . ' → ' . $to }}</h4>
        @foreach ($tables as $key => $t)
            <div class="card border mb-3" id="re_rep_{{ $key }}">
                <div class="card-header border-0 d-flex align-items-center">
                    <h5 class="mb-0">{{ $t['title'] }}</h5>
                    @if ($t['rows'])<a class="btn btn-sm btn-outline-primary ml-auto re-no-print" href="{{ route('re.reports.export', ['table' => $key, 'region' => $region, 'from' => $from, 'to' => $to]) }}"><i class="mdi mdi-download"></i> CSV</a>@endif
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0">
                            <thead><tr>@foreach ($t['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
                            <tbody>
                            @forelse ($t['rows'] as $row)
                                <tr>@foreach ($row as $v)<td>{{ is_float($v) || is_int($v) ? (floor((float)$v) == (float)$v ? number_format((float)$v, 0, '.', ',') : number_format((float)$v, 2, '.', ',')) : $v }}</td>@endforeach</tr>
                            @empty
                                <tr><td colspan="{{ count($t['columns']) }}" class="text-muted">{{ trans('lang.re_rep_nothing') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
<style>@media print { .re-no-print, .left-sidebar, .topbar, .page-titles .breadcrumb, footer { display: none !important; } .page-wrapper { margin: 0 !important; padding-top: 0 !important; } }</style>
@endsection
