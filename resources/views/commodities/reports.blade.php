@extends('layouts.app')
{{-- Commodities Report (client's answer 10, C13; under REPORT AND ANALYTICS, user 16 Dec): posts per section and kind, per
     product, per status; interests, deals settled and the average time to settle; Spideli's fees per currency (taken through
     Spideli, owed and received outside). Filters in the list frame (region, the panel's date range picker); each table is a
     DataTable (search, sort, pages); Print / PDF (the browser), CSV and Excel (XLSX) of all the tables. --}}
@section('content')
@php $tableIds = ['posted', 'by_product', 'by_status', 'activity', 'fees']; @endphp
<div class="page-wrapper">
    @include('commodities._top', ['pageTitle' => trans('lang.com_report_menu'), 'area' => mb_convert_case(mb_strtolower(trans('lang.report_and_analytics')), MB_CASE_TITLE)])
    <div class="container-fluid">
        <form method="GET" action="{{ route('com.reports') }}" id="com_rep_filter" class="admin-top-section com-no-print">
            <div class="row"><div class="col-12">
                <div class="d-flex top-title-section pb-4 justify-content-between flex-wrap" style="gap:10px">
                    <div class="d-flex top-title-left align-self-center">
                        <span class="icon mr-3"><i class="ri-file-chart-fill" style="font-size:26px;color:var(--admin-panel-color, #ff683a)"></i></span>
                        <h3 class="mb-0">{{ trans('lang.com_report_menu') }}</h3>
                    </div>
                    <div class="d-flex top-title-right align-self-center flex-wrap" style="gap:6px">
                        <div class="select-box pl-3">
                            <select name="region" class="form-control" onchange="this.form.submit()" aria-label="{{ trans('lang.com_region') }}">
                                <option value="">{{ trans('lang.com_all_regions') }}</option>
                                @foreach ($regions as $rid => $rname)<option value="{{ $rid }}" {{ $region === $rid ? 'selected' : '' }}>{{ $rname }}</option>@endforeach
                            </select>
                        </div>
                        @include('commodities._daterange', ['form' => 'com_rep_filter', 'from' => $from, 'to' => $to, 'clearable' => false])
                        <div class="select-box pl-3 d-flex" style="gap:6px">
                            <button type="button" class="btn btn-outline-secondary" onclick="window.print()" id="com_print"><i class="mdi mdi-printer"></i> {{ trans('lang.com_print_pdf') }}</button>
                            <a class="btn btn-outline-primary" id="com_csv" href="{{ route('com.reports.export', ['csv', 'region' => $region, 'from' => $from, 'to' => $to]) }}"><i class="mdi mdi-download"></i> CSV</a>
                            @if ($xlsx)<a class="btn btn-outline-success" id="com_xlsx" href="{{ route('com.reports.export', ['xlsx', 'region' => $region, 'from' => $from, 'to' => $to]) }}"><i class="mdi mdi-file-excel"></i> Excel</a>@endif
                        </div>
                    </div>
                </div>
            </div></div>
        </form>
        <p class="small text-muted com-no-print">{{ trans('lang.com_rep_help') }}</p>
        <h4 class="mb-3" id="com_rep_title">{{ trans('lang.com_reports') }} · {{ $region !== '' ? ($regions[$region] ?? '') : trans('lang.com_all_regions') }} · {{ $from === $to ? $from : trans('lang.com_rep_period', ['from' => $from, 'to' => $to]) }}</h4>
        <div class="row">
            @foreach (array_values($tables) as $i => $rows)
                @php $title = array_keys($tables)[$i]; $tid = 'com_rep_' . ($tableIds[$i] ?? $i); @endphp
                <div class="{{ $i === 4 ? 'col-12' : 'col-lg-6' }}">
                    <div class="card border">
                        <div class="card-header border-0"><h3 class="text-dark-2 mb-0 h5">{{ $title }}</h3></div>
                        <div class="card-body pt-0">
                            <div class="table-responsive">
                                <table class="display nowrap table table-hover table-striped table-bordered event-datatable com-rep" width="100%" id="{{ $tid }}" data-empty="{{ trans('lang.com_none_period') }}">
                                    <thead><tr>@foreach ($rows[0] as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
                                    <tbody>
                                    @foreach (array_slice($rows, 1) as $row)
                                        <tr>@foreach ($row as $c => $cell)<td @if (is_int($cell) || is_float($cell)) class="text-right" data-order="{{ $cell }}" @endif>{{ is_float($cell) ? rtrim(rtrim(number_format($cell, 2, '.', ','), '0'), '.') : (is_int($cell) ? number_format($cell) : $cell) }}</td>@endforeach</tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
<style>
    @media print {
        .com-no-print, .left-sidebar, .topbar, .page-titles .breadcrumb, footer, .dataTables_length, .dataTables_filter, .dataTables_paginate, .dataTables_info { display: none !important; }
        .page-wrapper { margin: 0 !important; padding-top: 0 !important; }
        .col-lg-6 { flex: 0 0 100%; max-width: 100%; }
    }
</style>
@endsection
@section('scripts')
@include('events._datatable')
@stack('com_scripts')
<script>
    /* Print / PDF: every row of every table, not only the page shown */
    window.addEventListener('beforeprint', function () { $('.com-rep').each(function () { if ($.fn.dataTable.isDataTable(this)) { $(this).DataTable().page.len(-1).draw(); } }); });
    window.addEventListener('afterprint', function () { $('.com-rep').each(function () { if ($.fn.dataTable.isDataTable(this)) { $(this).DataTable().page.len(10).draw(); } }); });
</script>
@endsection
