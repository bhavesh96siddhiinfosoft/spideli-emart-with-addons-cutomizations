@extends('layouts.app')
@section('content')
<div class="page-wrapper finance-page">
    @include('finance._top', ['pageTitle' => __('Finance dashboard'), 'tab' => 'dashboard'])
    <div class="container-fluid">

        @if ($stale !== null && ($stale['pairs'] === 0 || $stale['old'] > 0))
            <div class="alert alert-warning">
                @if ($stale['pairs'] === 0){{ __('No exchange rate is posted: customers cannot convert currencies.') }}
                @else{{ __('Exchange rates too old for the app (over') }} {{ $stale['maxAge'] }} h): {{ $stale['old'] }} / {{ $stale['pairs'] }}.@endif
                <a href="{{ route('finance.content', ['tab' => 'rates']) }}">{{ __('Post a rate') }}</a>
            </div>
        @endif

        @forelse ($queues as $area => $tiles)
            <h4 class="h5 text-dark-2 mt-2 mb-2">{{ $area }}</h4>
            <div class="row finance-tiles mb-3">
                @foreach ($tiles as $t)
                    @php $hot = $t['urgent'] && (int)$t['n'] > 0; @endphp
                    <div class="col-xl-3 col-lg-4 col-sm-6 mb-3">
                        <a class="card border h-100 finance-tile {{ $hot ? 'finance-tile-hot' : '' }}" href="{{ $t['url'] }}">
                            <div class="card-body">
                                <div class="finance-tile-n">{{ $t['n'] === null ? '—' : $t['n'] }}</div>
                                <div class="finance-tile-label">{{ $t['label'] }}</div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        @empty
            <div class="alert alert-info">{{ __('Your role has no Finance queue.') }}</div>
        @endforelse

        @if ($overview)
            {{-- F59 (client, 14 Dec): wallets and the admin's commissions --}}
            @php $ov = $overview['sections']; @endphp
            <div class="d-flex flex-wrap align-items-center mt-2 mb-2" id="finance-overview">
                <h4 class="h5 text-dark-2 mb-0 mr-3">{{ __('Wallets and commissions') }}</h4>
                <form method="GET" action="{{ route('finance.dashboard') }}" class="form-inline" id="overview-period">
                    <select name="period" class="form-control form-control-sm mr-2" onchange="document.getElementById('overview-custom').style.display = this.value === 'custom' ? 'inline-flex' : 'none'">
                        @foreach (['month' => __('This month'), 'last-month' => __('Last month'), 'year' => __('This year'), 'custom' => __('Chosen dates')] as $k => $label)
                            <option value="{{ $k }}" {{ $overview['period'] === $k ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    <span id="overview-custom" style="display:{{ $overview['period'] === 'custom' ? 'inline-flex' : 'none' }}">
                        <input type="date" name="from" class="form-control form-control-sm mr-1" value="{{ $overview['from']->format('Y-m-d') }}" aria-label="{{ __('From') }}">
                        <input type="date" name="to" class="form-control form-control-sm mr-2" value="{{ $overview['to']->format('Y-m-d') }}" aria-label="{{ __('To') }}">
                    </span>
                    <button class="btn btn-sm btn-outline-primary">{{ __('Show') }}</button>
                    <span class="text-muted small ml-2">{{ $overview['from']->format('d M Y') }} – {{ $overview['to']->format('d M Y') }}</span>
                </form>
            </div>
            @if (!empty($overview['truncated']))<div class="alert alert-warning">{{ __('Too many records in this period: the figures are cut short. Choose a shorter period.') }}</div>@endif
            <div class="row">
                @foreach (['wallets' => 12, 'commissions' => 6, 'partners' => 6, 'flows' => 12] as $key => $width)
                    @php $r = $ov[$key]; @endphp
                    <div class="col-xl-{{ $width }} mb-3">
                        <div class="card border h-100" id="overview-{{ $key }}"><div class="card-body">
                            <h5 class="text-dark-2">{{ $r['title'] }}@if (in_array($key, ['commissions', 'flows'], true)) <span class="text-muted small">({{ __('the period') }})</span>@else <span class="text-muted small">({{ __('now') }})</span>@endif</h5>
                            <div class="table-responsive">
                                <table class="table table-sm mb-0">
                                    <thead><tr>@foreach ($r['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
                                    <tbody>
                                    @forelse ($r['rows'] as $i => $row)
                                        <tr class="{{ $key === 'commissions' && $row[0] === __('Total') ? 'font-weight-bold' : '' }}">@foreach ($row as $j => $v)
                                            <td class="{{ $j > 0 ? 'finance-amount' : '' }}">@if ($key === 'partners' && $j === 0 && $canPartners && !empty($r['ids'][$i]))<a href="{{ route('finance.insurance.partners.show', $r['ids'][$i]) }}">{{ $v }}</a>@else{{ $v === null ? '—' : $v }}@endif</td>
                                        @endforeach</tr>
                                    @empty
                                        <tr><td colspan="{{ max(1, count($r['columns'])) }}" class="text-muted">{{ __('Nothing yet.') }}</td></tr>
                                    @endforelse
                                    </tbody>
                                </table>
                            </div>
                            @if ($key === 'partners' && !empty($r['byKind']))
                                <div class="mt-2 small" id="overview-partner-kinds">{{ __('Total by kind:') }}
                                    @foreach ($r['byKind'] as $k)<span class="mr-3">{{ $k[0] }} · {{ $k[1] }}: <strong>{{ $k[2] }}</strong></span>@endforeach</div>
                            @endif
                            @if (!empty($r['note']))<p class="finance-help mt-2 mb-0">{{ $r['note'] }}</p>@endif
                        </div></div>
                    </div>
                @endforeach
            </div>
        @endif

        @if ($figures)
            <h4 class="h5 text-dark-2 mt-2 mb-2">{{ __('Key figures') }}
                @if ($canReports)<a class="btn btn-sm btn-link" href="{{ route('finance.reports') }}">{{ __('All reports') }} →</a>@endif</h4>
            <div class="row">
                @foreach ($figures as $key => $r)
                    <div class="col-lg-6 mb-3">
                        <div class="card border h-100"><div class="card-body">
                            <h5 class="text-dark-2">{{ $key === 'contributions' ? __('Contributions this month') : $r['title'] }}</h5>
                            <div class="table-responsive">
                                <table class="table table-sm mb-0">
                                    <thead><tr>@foreach ($r['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
                                    <tbody>
                                    @forelse ($r['rows'] as $row)
                                        <tr>@foreach ($row as $i => $v)<td class="{{ $i > 0 ? 'finance-amount' : '' }}">{{ $v === null ? '—' : $v }}</td>@endforeach</tr>
                                    @empty
                                        <tr><td colspan="{{ count($r['columns']) }}" class="text-muted">{{ __('Nothing yet.') }}</td></tr>
                                    @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div></div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
<style>
    .finance-tile { text-decoration: none !important; color: inherit; transition: box-shadow .15s; }
    .finance-tile:hover { box-shadow: 0 2px 10px rgba(0,0,0,.08); }
    .finance-tile-n { font-size: 30px; font-weight: 700; line-height: 1.1; color: #263238; }
    .finance-tile-label { color: #67757c; margin-top: 4px; }
    .finance-tile-hot { border-color: #f0ad4e !important; }
    .finance-tile-hot .finance-tile-n { color: #c77700; }
</style>
@endsection
