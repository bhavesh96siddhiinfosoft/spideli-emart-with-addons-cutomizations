@extends('layouts.app')
{{-- Commodities > Reports (client's answer 10, C13): what was posted per section and kind, per product, per status; interests,
     deals settled and the average time to settle; Spideli's fees per currency (taken through Spideli, owed and received
     outside). Print / PDF (the browser), CSV and Excel (XLSX) of all the tables. --}}
@section('content')
<div class="page-wrapper">
    @include('commodities._top', ['pageTitle' => trans('lang.com_reports')])
    <div class="container-fluid">
        <div class="card border mb-3 com-no-print">
            <div class="card-body">
                <form method="GET" action="{{ route('com.reports') }}" class="form-inline" id="com_rep_filter" style="gap:8px">
                    <select name="region" class="form-control" aria-label="{{ trans('lang.com_region') }}">
                        <option value="">{{ trans('lang.com_all_regions') }}</option>
                        @foreach ($regions as $rid => $rname)<option value="{{ $rid }}" {{ $region === $rid ? 'selected' : '' }}>{{ $rname }}</option>@endforeach
                    </select>
                    <label class="mb-0" for="com_from">{{ trans('lang.com_from') }}</label><input type="date" id="com_from" name="from" class="form-control" value="{{ $from }}">
                    <label class="mb-0" for="com_to">{{ trans('lang.com_to') }}</label><input type="date" id="com_to" name="to" class="form-control" value="{{ $to }}">
                    <button type="submit" class="btn btn-primary">{{ trans('lang.com_show') }}</button>
                    <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="mdi mdi-printer"></i> {{ trans('lang.com_print_pdf') }}</button>
                    <a class="btn btn-outline-primary" id="com_csv" href="{{ route('com.reports.export', ['csv', 'region' => $region, 'from' => $from, 'to' => $to]) }}"><i class="mdi mdi-download"></i> CSV</a>
                    @if ($xlsx)<a class="btn btn-outline-success" id="com_xlsx" href="{{ route('com.reports.export', ['xlsx', 'region' => $region, 'from' => $from, 'to' => $to]) }}"><i class="mdi mdi-file-excel"></i> Excel</a>@endif
                </form>
                <p class="small text-muted mb-0 mt-2">{{ trans('lang.com_rep_help') }}</p>
            </div>
        </div>
        <h4 class="mb-3">{{ trans('lang.com_reports') }} · {{ $region !== '' ? ($regions[$region] ?? '') : trans('lang.com_all_regions') }} · {{ $from === $to ? $from : $from . ' → ' . $to }}</h4>
        <div class="row">
            @foreach ($tables as $title => $rows)
                <div class="col-lg-6">
                    <div class="card border">
                        <div class="card-header border-0"><h3 class="text-dark-2 mb-0 h5">{{ $title }}</h3></div>
                        <div class="card-body pt-0">
                            <table class="table table-sm table-bordered mb-0 com-rep">
                                <thead><tr>@foreach ($rows[0] as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
                                <tbody>
                                @forelse (array_slice($rows, 1) as $row)
                                    <tr>@foreach ($row as $i => $cell)<td class="{{ $i > 0 && is_numeric($cell) ? 'text-right' : '' }}">{{ is_float($cell) ? rtrim(rtrim(number_format($cell, 2, '.', ','), '0'), '.') : (is_int($cell) ? number_format($cell) : $cell) }}</td>@endforeach</tr>
                                @empty
                                    <tr><td colspan="{{ count($rows[0]) }}" class="text-muted text-center">{{ trans('lang.com_none_period') }}</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
<style>@media print { .com-no-print, .left-sidebar, .topbar, .page-titles .breadcrumb, footer { display: none !important; } .page-wrapper { margin: 0 !important; padding-top: 0 !important; } .col-lg-6 { flex: 0 0 100%; max-width: 100%; } }</style>
@endsection
