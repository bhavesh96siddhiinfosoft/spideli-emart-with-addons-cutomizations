@extends('layouts.app')
@section('content')
@php
    // F37: what customers, drivers, vendors, providers and workers did (the activity Cloud Functions)
    $ops = ['create' => __('Created'), 'update' => __('Changed'), 'delete' => __('Deleted')];
    $badge = ['create' => 'badge-success', 'update' => 'badge-primary', 'delete' => 'badge-danger'];
    $tz = new DateTimeZone(config('app.timezone'));
    $pages = max(1, (int)ceil($total / 50));
@endphp
<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center"><h3 class="text-themecolor">{{ __('System log') }}</h3></div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
                <li class="breadcrumb-item active">{{ __('System log') }}</li>
            </ol>
        </div>
    </div>
    <div class="container-fluid">
        <div class="card border mb-4">
            <div class="card-header border-0">
                <h3 class="text-dark-2 mb-1 h4">{{ __('What users did in the apps and panels') }}</h3>
                <p class="mb-0 text-dark-2">{{ __('Customers, drivers, stores, providers and workers, from the apps, the website and the store and provider panels: who created, changed or deleted which record, their store or provider, the region, the names of the fields changed and what was switched on or off or changed status. Their personal details are never copied here. Kept 12 months.') }}</p>
            </div>
            <div class="card-body">
                @include('system_log._tabs')
                <form method="GET" action="{{ route('system-log') }}" class="row" id="app-log-filters">
                    <input type="hidden" name="tab" value="app">
                    <div class="col-md-2 form-group"><label>{{ __('From') }}</label><input type="date" name="from" class="form-control" value="{{ $f['from'] }}"></div>
                    <div class="col-md-2 form-group"><label>{{ __('To') }}</label><input type="date" name="to" class="form-control" value="{{ $f['to'] }}"></div>
                    <div class="col-md-2 form-group"><label>{{ __('Person') }}</label><input type="text" name="person" class="form-control" value="{{ $f['person'] }}" placeholder="{{ __('id, e-mail or phone') }}"></div>
                    <div class="col-md-2 form-group"><label>{{ __('Record type') }}</label>
                        <select name="record" class="form-control"><option value="">{{ __('All') }}</option>
                            @foreach ($records as $k => $l)<option value="{{ $k }}" {{ $f['record'] === $k ? 'selected' : '' }}>{{ __($l) }}</option>@endforeach</select></div>
                    <div class="col-md-2 form-group"><label>{{ __('Action') }}</label>
                        <select name="op" class="form-control"><option value="">{{ __('All') }}</option>
                            @foreach ($ops as $k => $l)<option value="{{ $k }}" {{ $f['op'] === $k ? 'selected' : '' }}>{{ $l }}</option>@endforeach</select></div>
                    <div class="col-md-2 form-group"><label>{{ __('Done by') }}</label>
                        <select name="who" class="form-control"><option value="">{{ __('All') }}</option>
                            @foreach ($who as $k => $l)<option value="{{ $k }}" {{ $f['who'] === $k ? 'selected' : '' }}>{{ __($l) }}</option>@endforeach</select></div>
                    <div class="col-md-2 form-group"><label>{{ __('Region') }}</label>
                        <select name="region" class="form-control"><option value="">{{ __('All') }}</option>
                            @foreach ($ctx->regions as $k => $l)<option value="{{ $k }}" {{ $f['region'] === $k ? 'selected' : '' }}>{{ $l }}</option>@endforeach</select></div>
                    <div class="col-md-3 form-group"><label>{{ __('Search') }}</label><input type="text" name="q" class="form-control" value="{{ $f['q'] }}" placeholder="{{ __('record id, field, status') }}"></div>
                    <div class="col-md-7 form-group d-flex align-items-end">
                        <button class="btn btn-primary mr-2">{{ __('Filter') }}</button>
                        <a class="btn btn-outline-primary" href="{{ route('system-log.export', $f + ['tab' => 'app']) }}">{{ __('Export (CSV)') }}</a>
                        <span class="ml-auto text-muted">{{ $total }} {{ __('entries') }}</span>
                    </div>
                </form>
                @if ($error)<div class="alert alert-danger">{{ $error }}</div>@endif
                @if ($capped)<div class="alert alert-warning">{{ __('Only the latest 3,000 entries of this period are searched: choose fewer days.') }}</div>@endif
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="appUsersLogTable">
                        <thead><tr><th style="width:150px">{{ __('Date') }}</th><th>{{ __('Who') }}</th><th>{{ __('Region') }}</th><th>{{ __('Action') }}</th><th>{{ __('Record') }}</th><th>{{ __('Fields changed') }}</th><th>{{ __('Status') }}</th></tr></thead>
                        <tbody>
                        @forelse ($rows as $r)
                            @php $d = $r['data']; $at = $d['at'] ?? null; [$whoMain, $whoDetail, $whoKind] = $ctx->who($r, $who); $region = $ctx->regionName($d); @endphp
                            <tr>
                                <td class="text-nowrap">{{ $at instanceof \DateTimeInterface ? $at->setTimezone($tz)->format('Y-m-d H:i:s') : '' }}</td>
                                <td>
                                    @if ($whoKind === 'deleted'){{ $whoMain }} <i class="mdi mdi-close-circle spideli-deleted-badge"></i>
                                    @elseif ($whoKind === 'none')<span class="text-muted">{{ $whoMain }}</span>
                                    @else<strong>{{ $whoMain }}</strong>@endif
                                    @if ($whoDetail)<div class="small">{{ $whoDetail }}</div>@endif
                                    @if (!empty($d['uid']))<div class="text-muted small" style="word-break:break-all">{{ $d['uid'] }}</div>@endif
                                </td>
                                <td class="small">{{ $region ?? '—' }}</td>
                                <td><span class="badge {{ $badge[$d['op'] ?? ''] ?? 'badge-dark' }}">{{ $ops[$d['op'] ?? ''] ?? ($d['op'] ?? '') }}</span></td>
                                <td><strong>{{ __($records[$d['collection'] ?? ''] ?? ($d['collection'] ?? '')) }}</strong><div class="small" style="word-break:break-all">{{ $d['docId'] ?? '' }}</div></td>
                                <td class="small" style="max-width:360px;word-break:break-word">{{ implode(', ', (array)($d['fields'] ?? [])) }}@if (!empty($d['moreFields'])) … +{{ (int)$d['moreFields'] }}@endif</td>
                                <td class="small">@foreach (\App\Support\AppActivityContext::changes($d) as [$label, $from, $to])<div class="text-nowrap">{{ $label }}: {{ $from }} → <strong>{{ $to }}</strong></div>@endforeach
                                    @if (isset($d['amount']))<div>{{ $d['amount'] }} {{ $d['currency'] ?? '' }}</div>@endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-muted">{{ __('Nothing in this period.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($pages > 1)
                    <nav><ul class="pagination">
                        @for ($i = 1; $i <= $pages; $i++)
                            <li class="page-item {{ $i === $page ? 'active' : '' }}"><a class="page-link" href="{{ route('system-log', $f + ['tab' => 'app', 'page' => $i]) }}">{{ $i }}</a></li>
                        @endfor
                    </ul></nav>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
