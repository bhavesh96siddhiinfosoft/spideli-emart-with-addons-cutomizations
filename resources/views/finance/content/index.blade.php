@extends('layouts.app')
@section('content')
@php
    $tz = new DateTimeZone(config('app.timezone'));
    $regionNames = $regionNames ?? [];
    $show = function ($v, $key) use ($s, $tz, $regionNames) {
        if ($v instanceof \DateTimeInterface) { return $v->setTimezone($tz)->format(($s['fields'][$key][0] ?? '') === 'datetime' ? 'Y-m-d H:i' : 'Y-m-d'); }
        if (is_bool($v)) { return $v ? __('Yes') : __('No'); }
        if (is_float($v)) { return rtrim(rtrim(number_format($v, 6, '.', ' '), '0'), '.'); }
        if (is_array($v)) { return count($v); }
        $f = $s['fields'][$key] ?? null;
        if ($f && $f[0] === 'select') { return __($f['options'][$v] ?? $v); }
        if ($f && $f[0] === 'region') { return $v === '' || $v === null ? __('none: hidden from customers') : ($regionNames[$v] ?? $v); }
        return (string)$v;
    };
    $import = ['indicators' => 'indicators', 'securities' => 'prices'][$tab] ?? null;
@endphp
<div class="page-wrapper finance-page">
    @include('finance._top', ['pageTitle' => __('Markets and content'), 'tab' => 'content'])
    <div class="container-fluid">
        @include('finance.content._tabs')
        <div class="card border mb-4">
            <div class="card-header border-0 d-flex justify-content-between align-items-center">
                <p class="mb-0 text-dark-2">{{ __($s['help']) }} {{ __('Customers see only the published ones.') }}</p>
                @if ($canManage)<a class="btn btn-primary text-nowrap ml-3" href="{{ route('finance.content.create', $tab) }}"><i class="mdi mdi-plus mr-1"></i>{{ __('Add') }}</a>@endif
            </div>
            <div class="card-body">
                @if ($tab === 'billers')
                    <form method="GET" class="form-inline mb-3"><input type="hidden" name="tab" value="billers">
                        <label class="mr-2" for="ct-region-filter">{{ __('Region') }}</label>
                        <select id="ct-region-filter" name="region" class="form-control" onchange="this.form.submit()">
                            <option value="">{{ __('All my regions') }}</option>
                            @foreach ($regionFilter ?? [] as $rid => $rn)<option value="{{ $rid }}" {{ ($region ?? '') === $rid ? 'selected' : '' }}>{{ $rn }}</option>@endforeach
                            <option value="-" {{ ($region ?? '') === '-' ? 'selected' : '' }}>{{ __('No region (hidden from customers)') }}</option>
                        </select>
                    </form>
                @endif
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="financeContentTable">
                        <thead><tr>@foreach ($s['columns'] as $c)<th>{{ __($s['fields'][$c][1] ?? $c) }}</th>@endforeach<th>{{ __('Published') }}</th><th>{{ __('Updated') }}</th>@if ($canManage)<th></th>@endif</tr></thead>
                        <tbody>
                        @foreach ($rows as $r)
                            @php $d = $r['data']; @endphp
                            <tr>
                                @foreach ($s['columns'] as $c)
                                    <td>{{ $show($d[$c] ?? '', $c) }}@if ($c === 'value' && !empty($d['unit'])) {{ $d['unit'] }}@endif @if ($loop->first && !empty($d['demo']))<span class="badge badge-secondary">demo</span>@endif</td>
                                @endforeach
                                <td>@if (!empty($d['published']))<span class="finance-badge-ok">{{ __('Yes') }}</span>@else<span class="finance-badge-no">{{ __('No') }}</span>@endif</td>
                                <td>{{ $show($d['updatedAt'] ?? '', 'updatedAt') }}</td>
                                @if ($canManage)<td><a class="btn btn-sm btn-outline-primary" href="{{ route('finance.content.edit', [$tab, $r['id']]) }}">{{ __('Edit') }}</a></td>@endif
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @if ($tab === 'indicators' && $worldBank !== null)
        {{-- F56: the World Bank's free API, fetched every week for the Finance regions' countries --}}
        @php $wbOn = ($worldBank['enabled'] ?? false) === true; $wbStatus = ['ok' => __('all fetched'), 'partial' => __('some not fetched'), 'failed' => __('nothing fetched')]; @endphp
        <div class="card border mb-4" id="worldbank-feed"><div class="card-body">
            <h4 class="h5">{{ __('World Bank feed') }}
                @if ($wbOn)<span class="finance-badge-ok">{{ __('On: every week') }}</span>@else<span class="finance-badge-no">{{ __('Off') }}</span>@endif</h4>
            <p class="finance-help">{{ __('The World Bank\'s free data service (api.worldbank.org, World Development Indicators). The indicators listed below are fetched every week for the countries of your Finance regions (:countries). New indicators are created unpublished: publish the ones customers should see.',
                ['countries' => $wbCountries ? implode(', ', $wbCountries) : __('none: set a country code on your Finance regions')]) }}
                @if (($worldBank['lastRunAt'] ?? null) instanceof \DateTimeInterface)<br>{{ __('Last fetch:') }} <strong>{{ $worldBank['lastRunAt']->format('d M Y H:i') }}</strong>,
                    {{ $wbStatus[$worldBank['lastStatus'] ?? ''] ?? '' }} ({{ (int)($worldBank['lastRecords'] ?? 0) }} {{ __('indicator(s)') }})@endif</p>
            @if (!empty($worldBank['lastProblems']))<ul class="text-danger small">@foreach ((array)$worldBank['lastProblems'] as $p)<li>{{ $p }}</li>@endforeach</ul>@endif
            @if ($canManage)
            <form method="POST" action="{{ route('finance.content.worldbank', 'save') }}" id="worldbank-form">@csrf
                <div class="form-group"><label for="wb-codes">{{ __('Indicator codes') }}</label>
                    <textarea id="wb-codes" name="indicators" class="form-control" rows="3" placeholder="{{ implode(', ', \App\Finance\WorldBank::SUGGESTED) }}">{{ old('indicators', implode(', ', (array)($worldBank['indicators'] ?? []))) }}</textarea>
                    <div class="form-text text-muted">{{ __('The code shown on each indicator\'s page at data.worldbank.org, e.g. NY.GDP.MKTP.KD.ZG (GDP growth), FP.CPI.TOTL.ZG (inflation), NY.GDP.PCAP.KD.ZG (GDP per capita growth), SL.UEM.TOTL.ZS (unemployment). Separated by commas; at most 30.') }}</div></div>
                <div class="form-check mb-2"><input type="checkbox" id="wb-on" name="enabled" value="1" {{ old('enabled', $wbOn) ? 'checked' : '' }}> <label class="control-label" for="wb-on">{{ __('Fetch them every week') }}</label></div>
                <button class="btn btn-primary btn-sm">{{ __('Save') }}</button>
            </form>
            <form method="POST" action="{{ route('finance.content.worldbank', 'run') }}" class="mt-2">@csrf
                <button class="btn btn-outline-primary btn-sm" {{ empty($worldBank['indicators']) ? 'disabled' : '' }}>{{ __('Fetch now') }}</button></form>
            @endif
        </div></div>
        @endif
        @if ($canManage && $import)
        <div class="card border mb-4"><div class="card-body">
            <h4 class="h5">{{ $import === 'prices' ? __('Import prices from a CSV file') : __('Import indicators from a CSV file') }}</h4>
            <p class="finance-help">
                @if ($import === 'prices'){{ __('Columns: symbol, date (YYYY-MM-DD), close. Each row is kept in the price history; the newest close becomes the security\'s price. The securities must exist.') }}
                @else{{ __('Columns: country, code, name, value, unit, currency, period, periodEnd, source, sourceUrl. An indicator with the same country and code is updated (its value kept in the history); a new one is created unpublished.') }}
                <br>{{ __('A World Bank file (data.worldbank.org/indicator → Download → CSV) can be imported as downloaded, the .zip or the API_….csv inside it: the countries of your Finance regions are kept, the latest year becomes the value and the last 20 years go in the history.') }}@endif
                {{ __('Every row is checked first: if one is wrong, nothing is imported and the lines are listed.') }}
                <a href="{{ route('finance.content.template', $import) }}">{{ __('Download an empty file') }}</a></p>
            <form method="POST" enctype="multipart/form-data" action="{{ route('finance.content.import', $import) }}" class="d-flex">@csrf
                <input type="file" name="file" accept="{{ $import === 'indicators' ? '.csv,.zip,text/csv,application/zip' : '.csv,text/csv' }}" class="form-control mr-2" required>
                <button class="btn btn-outline-primary text-nowrap">{{ __('Import') }}</button></form>
        </div></div>
        @endif
    </div>
</div>
@endsection
@section('scripts')
<script>$(function () { $('#financeContentTable').DataTable({ pageLength: 25, order: [], language: typeof datatableLang !== 'undefined' ? datatableLang : {} }); });</script>
@endsection
