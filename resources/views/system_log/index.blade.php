@extends('layouts.app')
@section('content')
@php
    // F37 (client): the system log of every admin's actions
    $labels = ['sign_in' => __('Signed in'), 'sign_in_failed' => __('Sign-in refused'), 'sign_out' => __('Signed out'), 'create' => __('Created'),
        'set' => __('Saved'), 'update' => __('Changed'), 'delete' => __('Deleted'), 'request' => __('Sent to the server')];
    $badge = ['sign_in' => 'badge-info', 'sign_in_failed' => 'badge-warning', 'sign_out' => 'badge-secondary', 'create' => 'badge-success',
        'set' => 'badge-primary', 'update' => 'badge-primary', 'delete' => 'badge-danger', 'request' => 'badge-dark'];
    $tz = new DateTimeZone(config('app.timezone'));
@endphp
<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">{{ __('System log') }}</h3>
        </div>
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
                <h3 class="text-dark-2 mb-1 h4">{{ __('What every admin did') }}</h3>
                <p class="mb-0 text-dark-2">{{ __('Sign-ins, and every change saved in the admin panel: who, when, on which page, which record and what was sent. Passwords and keys are never shown. Kept 12 months.') }}</p>
            </div>
            <div class="card-body">
                @include('system_log._tabs')
                <form method="GET" action="{{ route('system-log') }}" class="row" id="system-log-filters">
                    <div class="col-md-2 form-group"><label>{{ __('From') }}</label><input type="date" name="from" class="form-control" value="{{ $f['from'] }}"></div>
                    <div class="col-md-2 form-group"><label>{{ __('To') }}</label><input type="date" name="to" class="form-control" value="{{ $f['to'] }}"></div>
                    <div class="col-md-2 form-group"><label>{{ __('Admin') }}</label>
                        <select name="admin" class="form-control"><option value="">{{ __('All') }}</option>
                            @foreach ($admins as $a)<option value="{{ $a->id }}" {{ (string)$f['admin'] === (string)$a->id ? 'selected' : '' }}>{{ $a->name }} ({{ $a->email }})</option>@endforeach
                        </select></div>
                    <div class="col-md-2 form-group"><label>{{ __('Action') }}</label>
                        <select name="action" class="form-control"><option value="">{{ __('All') }}</option>
                            @foreach ($labels as $k => $l)<option value="{{ $k }}" {{ $f['action'] === $k ? 'selected' : '' }}>{{ $l }}</option>@endforeach
                        </select></div>
                    <div class="col-md-2 form-group"><label>{{ __('Record type') }}</label>
                        <select name="collection" class="form-control"><option value="">{{ __('All') }}</option>
                            @foreach ($collections as $c)<option value="{{ $c }}" {{ $f['collection'] === $c ? 'selected' : '' }}>{{ $c }}</option>@endforeach
                        </select></div>
                    <div class="col-md-2 form-group"><label>{{ __('Search') }}</label><input type="text" name="q" class="form-control" value="{{ $f['q'] }}" placeholder="{{ __('record id, value, page, IP') }}"></div>
                    <div class="col-12 form-group d-flex">
                        <button class="btn btn-primary mr-2">{{ __('Filter') }}</button>
                        <a class="btn btn-outline-primary" href="{{ route('system-log.export', $f) }}">{{ __('Export (CSV)') }}</a>
                        <span class="ml-auto align-self-center text-muted">{{ $rows->total() }} {{ __('entries') }}</span>
                    </div>
                </form>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="systemLogTable">
                        <thead><tr><th style="width:150px">{{ __('Date') }}</th><th>{{ __('Admin') }}</th><th>{{ __('Action') }}</th><th>{{ __('Record') }}</th><th>{{ __('Details') }}</th><th>{{ __('Page') }}</th><th>{{ __('IP') }}</th></tr></thead>
                        <tbody>
                        @forelse ($rows as $r)
                            @php $fields = $r->fields ? json_decode($r->fields, true) : null; @endphp
                            <tr>
                                <td class="text-nowrap">{{ $r->created_at ? \Carbon\Carbon::parse($r->created_at)->setTimezone($tz)->format('Y-m-d H:i:s') : '' }}</td>
                                <td>{{ $r->admin_name ?: '—' }}<div class="text-muted small">{{ $r->admin_email }}</div></td>
                                <td><span class="badge {{ $badge[$r->action] ?? 'badge-dark' }}">{{ $labels[$r->action] ?? $r->action }}</span>
                                    @if ($r->action === 'request')<div class="text-muted small">{{ $r->method }} · {{ $r->status }}@if ($r->status >= 400) <span class="text-danger">{{ __('failed') }}</span>@endif</div>@endif</td>
                                <td>@if ($r->collection)<strong>{{ $r->collection }}</strong>@endif
                                    @if ($r->doc_id)<div class="small" style="word-break:break-all">{{ $r->doc_id }}</div>@endif
                                    @if ($r->doc_path && $r->source === 'server')<div class="text-muted small" style="word-break:break-all">{{ $r->doc_path }}</div>@endif</td>
                                <td style="max-width:420px">
                                    @if (is_array($fields) && $fields)
                                        <details>
                                            <summary>{{ count($fields) }} {{ __('field(s)') }}: {{ \Illuminate\Support\Str::limit(implode(', ', array_keys($fields)), 80) }}</summary>
                                            <table class="table table-sm mb-0 mt-1">
                                                @foreach ($fields as $k => $v)
                                                    <tr><td class="text-muted small" style="width:35%;word-break:break-all">{{ $k }}</td>
                                                        <td class="small" style="word-break:break-all">{{ is_scalar($v) || $v === null ? var_export($v, true) === 'NULL' ? '—' : (is_bool($v) ? ($v ? 'true' : 'false') : $v) : json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</td></tr>
                                                @endforeach
                                            </table>
                                        </details>
                                    @elseif ($r->action === 'delete')
                                        <span class="text-muted small">{{ __('The whole record was deleted.') }}</span>
                                    @endif
                                </td>
                                <td class="small" style="word-break:break-all">{{ $r->page }}<div class="text-muted">{{ $r->source === 'browser' ? __('saved from the page') : __('server') }}</div></td>
                                <td class="small">{{ $r->ip }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-muted">{{ __('Nothing in this period.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $rows->links('pagination::bootstrap-4') }}
                <p class="text-muted small mb-0 mt-2">{{ __('Spideli Finance decisions also keep their before and after values in Spideli Finance > Audit log.') }}</p>
            </div>
        </div>
    </div>
</div>
@endsection
