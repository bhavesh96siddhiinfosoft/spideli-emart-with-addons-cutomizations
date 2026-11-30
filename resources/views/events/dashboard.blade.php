@extends('layouts.app')
{{-- F5: the dashboard of an Event section (HomeController, service type event-service), laid out like the other
     service dashboards (parcel, taxi, restaurant): filter bar, cards, order status, sales charts, top lists. --}}
@section('content')
@php
    use App\Helpers\EventTickets;
    $eventPerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $money = function ($key) use ($totals) {
        if (!$totals) { return '0'; }
        return implode('<br>', array_map(function ($cur) use ($totals, $key) { return e(EventTickets::amount($totals[$cur][$key], $cur)); }, array_keys($totals)));
    };
    $months = ['january', 'february', 'march', 'april', 'may', 'june', 'july', 'august', 'september', 'october', 'november', 'december'];
    $title = trim($sectionName . ' - ' . $serviceType, ' -');
@endphp
<div id="main-wrapper" class="page-wrapper" style="min-height: 207px;">
    <div class="row page-titles">
        <div class="col-md-12 align-self-center">
            <h3 class="text-themecolor" id="section_title">{{ $title }}</h3>
            <p>{{ trans('lang.here_quick_overview_of_your') }} {{ $title }} {{ trans('lang.platform_today') }}</p>
        </div>
    </div>

    <div class="container-fluid">
        @if (session('event_ok'))<div class="alert alert-success">{{ session('event_ok') }}</div>@endif
        @if (session('event_error'))<div class="alert alert-danger">{{ session('event_error') }}</div>@endif
        @if ($error)<div class="alert alert-danger">{{ $error }}</div>@endif

        <div class="top-filter">
            <div class="row">
                <div class="col-lg-12">
                    <form method="GET" action="{{ route('dashboard') }}" id="eventDashboardFilter" class="sis-card-head-select-box d-flex align-items-center gap-2 mb-4">
                        <div class="head-select-box">
                            <label class="mb-0 text-dark-2">{{ trans('lang.filter_by') }}:</label>
                            <select id="viewFilter" name="view" class="form-control">
                                <option value="">{{ trans('lang.all') }}</option>
                                <option value="year" {{ $filter['view'] === 'year' ? 'selected' : '' }}>{{ trans('lang.view_full_year') }}</option>
                                <option value="month" {{ $filter['view'] === 'month' ? 'selected' : '' }}>{{ trans('lang.view_by_month') }}</option>
                                <option value="custom" {{ $filter['view'] === 'custom' ? 'selected' : '' }}>{{ trans('lang.custom_date_range') }}</option>
                            </select>
                        </div>
                        <div id="monthYearFilters" class="head-select-box" style="display:inline-block;">
                            <select id="monthFilter" name="month" class="form-control" style="{{ $filter['view'] === 'month' ? '' : 'display:none' }}">
                                @foreach ($months as $i => $m)<option value="{{ $i + 1 }}" {{ $filter['month'] === $i + 1 ? 'selected' : '' }}>{{ trans('lang.' . $m) }}</option>@endforeach
                            </select>
                            <select id="yearFilter" name="year" class="form-control" style="{{ in_array($filter['view'], ['year', 'month'], true) ? '' : 'display:none' }}">
                                @foreach ($years as $y)<option value="{{ $y }}" {{ $filter['year'] === $y ? 'selected' : '' }}>{{ $y }}</option>@endforeach
                            </select>
                        </div>
                        <div id="customDateFilters" class="head-select-box" style="{{ $filter['view'] === 'custom' ? '' : 'display:none' }}">
                            <input class="form-control" type="date" name="start" id="startDate" value="{{ $filter['start'] }}">
                            <input class="form-control" type="date" name="end" id="endDate" value="{{ $filter['end'] }}">
                        </div>
                        <button type="submit" id="applyFilterBtn" class="btn btn-primary">{{ trans('lang.apply_filter') }}</button>
                        <a href="{{ route('dashboard') }}" class="btn btn-secondary">{{ trans('lang.clear_filter') }}</a>
                    </form>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-7">
                <div class="row">
                    @php
                        $cards = [
                            ['img' => 'total_earnings.png', 'label' => trans('lang.dashboard_total_earnings'), 'value' => $money('total'), 'id' => 'earnings_count', 'url' => in_array('event.sales', $eventPerms) ? route('event-sales') : null],
                            ['img' => 'admin_commission.png', 'label' => trans('lang.admin_commission'), 'value' => $money('commission'), 'id' => 'admincommission_count', 'url' => in_array('event.sales', $eventPerms) ? route('event-sales') : null],
                            ['img' => 'events/ev_orders.png', 'label' => trans('lang.event_ticket_orders'), 'value' => e($ordersCount), 'id' => 'order_count', 'url' => in_array('event.sales', $eventPerms) ? route('event-sales') : null],
                            ['img' => 'events/ev_sold.png', 'label' => trans('lang.event_tickets_sold'), 'value' => e($ticketsSold), 'id' => 'tickets_count', 'url' => in_array('event.sales', $eventPerms) ? route('event-sales') : null],
                            ['img' => 'events/ev_total.png', 'label' => trans('lang.event_total_events'), 'value' => e($eventCount) . ' <small class="text-muted font-14">(' . e($upcomingCount) . ' ' . e(trans('lang.event_upcoming_word')) . ')</small>', 'id' => 'events_count', 'url' => in_array('events', $eventPerms) ? route('events') : null],
                            ['img' => 'events/org_total.png', 'label' => trans('lang.event_organizer_plural'), 'value' => e($organizerCount), 'id' => 'organizers_count', 'url' => in_array('event.organizers', $eventPerms) ? route('event-organizers') : null],
                        ];
                    @endphp
                    @foreach ($cards as $c)
                        <div class="col-sm-6 col-lg-6 mb-3">
                            <div class="card card-box-with-icon border {{ $c['url'] ? 'cursor-pointer' : '' }}" @if ($c['url']) onclick="location.href='{{ $c['url'] }}'" @endif>
                                <div class="card-body p-3">
                                    <span class="box-icon ab"><img src="{{ asset('images/' . $c['img']) }}" alt=""></span>
                                    <div class="card-box-with-content mt-3">
                                        <h4 class="card-left-title text-dark font-medium">{{ $c['label'] }}</h4>
                                        <h2 class="m-b-0 text-dark-2 font-bold mb-2 total_earning" id="{{ $c['id'] }}">{!! $c['value'] !!}</h2>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="col-sm-5">
                <div class="card border">
                    <div class="card-header no-border">
                        <h3 class="card-title">{{ trans('lang.order_status_overview') }}</h3>
                        <p class="mb-0">{{ trans('lang.event_quick_insight_orders') }}</p>
                    </div>
                    <div class="card-body">
                        <canvas id="order_status" height="330"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="row daes-sec-sec">
            <div class="col-lg-5 col-md-12">
                <div class="card border">
                    <div class="card-header no-border">
                        <h3 class="card-title">{{ trans('lang.total_sales') }}</h3>
                        <p class="mb-0">{{ trans('lang.quick_insight_sales') }}@if ($currency !== '') ({{ $currency }}, {{ $chartYear }})@endif</p>
                    </div>
                    <div class="card-body">
                        <div class="position-relative mb-4">
                            <canvas id="sales-chart" height="250"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-7 col-md-12">
                <div class="card border">
                    <div class="card-header no-border">
                        <h3 class="card-title">{{ trans('lang.service_overview') }}</h3>
                        <p class="mb-0">{{ trans('lang.quick_insight_sales_overview') }}@if ($currency !== '') ({{ $currency }}, {{ $chartYear }})@endif</p>
                    </div>
                    <div class="card-body">
                        <div class="flex-row">
                            <canvas id="commissions" height="250"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row daes-sec-sec pt-3">
            <div class="col-md-6 col-lg-6">
                <div class="card border">
                    <div class="card-header no-border d-flex justify-content-between">
                        <h3 class="card-title">{{ trans('lang.event_top_events') }}</h3>
                        @if (in_array('events', $eventPerms))<a href="{{ route('events') }}">{{ trans('lang.view_all') }}</a>@endif
                    </div>
                    <div class="card-body">
                        <table class="table table-striped table-valign-middle" id="topEventsTable">
                            <thead><tr><th>{{ trans('lang.event_singular') }}</th><th>{{ trans('lang.event_tickets_sold') }}</th><th>{{ trans('lang.event_paid') }}</th><th>{{ trans('lang.actions') }}</th></tr></thead>
                            <tbody>
                            @forelse ($topEvents as $t)
                                <tr><td>{{ $t['name'] }}</td><td>{{ $t['tickets'] }}</td><td>{{ EventTickets::amount($t['amount'], $t['currency']) }}</td>
                                    <td class="action-btn">@if (in_array('events', $eventPerms) && $t['id'] !== '')<a href="{{ route('events.show', $t['id']) }}" title="{{ trans('lang.view') }}"><i class="mdi mdi-eye"></i></a>@endif</td></tr>
                            @empty
                                <tr><td colspan="4" class="text-muted">{{ trans('lang.event_no_sales') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-6">
                <div class="card border">
                    <div class="card-header no-border d-flex justify-content-between">
                        <h3 class="card-title">{{ trans('lang.event_top_organizers') }}</h3>
                        @if (in_array('event.organizers', $eventPerms))<a href="{{ route('event-organizers') }}">{{ trans('lang.view_all') }}</a>@endif
                    </div>
                    <div class="card-body">
                        <table class="table table-striped table-valign-middle" id="topOrganizersTable">
                            <thead><tr><th>{{ trans('lang.event_organizer') }}</th><th>{{ trans('lang.event_tickets_sold') }}</th><th>{{ trans('lang.event_organizer_share') }}</th><th>{{ trans('lang.actions') }}</th></tr></thead>
                            <tbody>
                            @forelse ($topOrganizers as $t)
                                <tr><td>{{ $t['name'] }}</td><td>{{ $t['tickets'] }}</td><td>{{ EventTickets::amount($t['amount'], $t['currency']) }}</td>
                                    <td class="action-btn">@if (in_array('event.organizers.edit', $eventPerms))<a href="{{ route('event-organizers.edit', $t['id']) }}" title="{{ trans('lang.edit') }}"><i class="mdi mdi-lead-pencil"></i></a>@endif</td></tr>
                            @empty
                                <tr><td colspan="4" class="text-muted">{{ trans('lang.event_no_sales') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-12 col-md-12">
                <div class="card border">
                    <div class="card-header no-border d-flex justify-content-between">
                        <h3 class="card-title">{{ trans('lang.event_latest_sales') }}</h3>
                        @if (in_array('event.sales', $eventPerms))<a href="{{ route('event-sales') }}">{{ trans('lang.view_all') }}</a>@endif
                    </div>
                    <div class="card-body">
                        <table class="table table-striped table-valign-middle" id="orderTable">
                            <thead><tr><th style="text-align:center">{{ trans('lang.order_id') }}</th><th>{{ trans('lang.user') }}</th><th>{{ trans('lang.event_singular') }}</th><th>{{ trans('lang.total_amount') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
                            <tbody>
                            @forelse ($latest as $o)
                                @php $st = (string)($o['status'] ?? ''); @endphp
                                <tr>
                                    <td style="text-align:center">{{ $o['id'] }}</td>
                                    <td>{{ $names[$o['userId'] ?? ''] ?? ($o['userId'] ?? '') }}</td>
                                    <td>{{ $o['eventTitle'] ?? '' }}</td>
                                    <td>{{ EventTickets::amount($o['total'] ?? 0, $o['currency'] ?? '') }}</td>
                                    <td><span class="badge {{ $st === 'paid' ? 'badge-success' : ($st === 'refunded' ? 'badge-info' : 'badge-secondary') }}">{{ in_array($st, ['paid', 'refunded', 'canceled'], true) ? trans('lang.event_order_' . $st) : $st }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-muted">{{ trans('lang.event_no_sales') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ asset('js/chart.js') }}"></script>
<script type="text/javascript">
    $(function () {
        $('#viewFilter').on('change', function () {
            var v = $(this).val();
            $('#monthFilter').toggle(v === 'month');
            $('#yearFilter').toggle(v === 'month' || v === 'year');
            $('#customDateFilters').toggle(v === 'custom');
        });

        var currency = {!! json_encode($currency) !!};
        var months = ['JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'];
        var sales = {!! json_encode(array_values($sales)) !!};
        var commission = {!! json_encode(array_values($commission)) !!};
        var status = {!! json_encode(array_values($status)) !!};
        var totalOrders = status.reduce(function (a, b) { return a + b; }, 0);
        var money = function (v) { v = Number(v) || 0; v = Number.isInteger(v) ? v : v.toFixed(2); return v + (currency ? ' ' + currency : ''); };

        // order status (as the other dashboards: a doughnut with the total in the middle)
        Chart.pluginService.register({
            beforeDraw: function (chart) {
                if (chart.config.type !== 'doughnut' || chart.canvas.id !== 'order_status') {
                    return;
                }
                var ctx = chart.chart.ctx, area = chart.chartArea;
                var x = (area.left + area.right) / 2, y = (area.top + area.bottom) / 2;
                ctx.save();
                ctx.font = '16px Arial'; ctx.fillStyle = '#111'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
                ctx.fillText({!! json_encode(trans('lang.total_orders')) !!}, x, y - 20);
                ctx.font = 'bold 26px Arial';
                ctx.fillText(totalOrders, x, y + 15);
                ctx.restore();
            }
        });
        new Chart(document.getElementById('order_status'), {
            type: 'doughnut',
            data: {
                labels: [{!! json_encode(trans('lang.event_order_paid')) !!}, {!! json_encode(trans('lang.event_order_refunded')) !!}, {!! json_encode(trans('lang.event_order_canceled')) !!}],
                datasets: [{ data: totalOrders ? status : [0, 0, 0], backgroundColor: ['#43AA8B', '#4CC9F0', '#f04029'], borderWidth: 2 }]
            },
            options: { legend: { position: 'top', labels: { boxWidth: 20, fontSize: 12 } }, cutoutPercentage: 55 }
        });

        // total sales of the year, per month
        var ctx = document.getElementById('sales-chart').getContext('2d');
        var gradient = ctx.createLinearGradient(0, 0, 0, 300);
        gradient.addColorStop(0, 'rgba(255,94,0,0.4)');
        gradient.addColorStop(1, 'rgba(255,94,0,0)');
        new Chart(ctx, {
            type: 'line',
            data: { labels: months, datasets: [{ label: {!! json_encode(trans('lang.total_sales')) !!}, data: sales, borderColor: '#FF5E00', backgroundColor: gradient, pointRadius: 0, borderWidth: 3, fill: true, lineTension: 0.3 }] },
            options: {
                maintainAspectRatio: false,
                tooltips: { mode: 'index', intersect: true, callbacks: { label: function (t) { return money(t.yLabel); } } },
                legend: { display: true, position: 'top', labels: { fontColor: '#495057', fontSize: 12 } },
                scales: {
                    yAxes: [{ gridLines: { display: true, color: 'rgba(0, 0, 0, .05)', zeroLineColor: 'transparent' },
                        ticks: { beginAtZero: true, fontColor: '#495057', fontStyle: 'bold', callback: function (v) { return v >= 1000 ? (v / 1000) + 'k' : v; } } }],
                    xAxes: [{ display: true, gridLines: { display: false }, ticks: { fontColor: '#495057', fontStyle: 'bold' } }]
                }
            }
        });

        // sales and Spideli's commission, per month
        new Chart(document.getElementById('commissions'), {
            type: 'line',
            data: {
                labels: months,
                datasets: [
                    { label: {!! json_encode(trans('lang.total_sales')) !!}, data: sales, borderColor: '#2EC7D9', backgroundColor: 'transparent', borderWidth: 3, fill: false },
                    { label: {!! json_encode(trans('lang.admin_commissions')) !!}, data: commission, borderColor: '#28a745', backgroundColor: 'transparent', borderWidth: 3, fill: false }
                ]
            },
            options: {
                maintainAspectRatio: false,
                tooltips: { callbacks: { label: function (t, d) { return (d.datasets[t.datasetIndex].label || '') + ': ' + money(t.yLabel); } } },
                legend: { display: true, position: 'right', labels: { usePointStyle: true, fontColor: '#333' } },
                scales: { yAxes: [{ ticks: { beginAtZero: true }, gridLines: { color: 'rgba(0,0,0,0.1)' } }], xAxes: [{ gridLines: { display: false } }] }
            }
        });
    });
</script>
@endsection
