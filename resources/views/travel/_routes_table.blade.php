{{-- Travel: a table of routes (T2-T5; written by the companies in the Store panel, read only here): from → to, the company,
     the classes with their price and seats, the repeating departure times and their days, active. Needs $routes, $companies
     [id => company], $tableId. --}}
@php use App\Helpers\Travel; @endphp
<div class="table-responsive">
    <table class="display nowrap table table-hover table-striped table-bordered event-datatable" width="100%" id="{{ $tableId }}" data-empty="{{ trans('lang.tr_route_none') }}">
        <thead><tr><th>{{ trans('lang.tr_route') }}</th><th>{{ trans('lang.tr_company') }}</th><th>{{ trans('lang.tr_classes') }}</th><th>{{ trans('lang.tr_times') }}</th><th>{{ trans('lang.tr_duration') }}</th><th>{{ trans('lang.active') }}</th></tr></thead>
        <tbody>
        @foreach ($routes as $r)
            @php $cur = (string)($r['currency'] ?? ''); $on = ($r['active'] ?? false) === true; @endphp
            <tr id="route_{{ $r['id'] }}">
                <td style="white-space:normal">{{ Travel::place($r['from'] ?? '') }} → {{ Travel::place($r['to'] ?? '') }}</td>
                <td>{{ $companies[$r['companyId'] ?? '']['name'] ?? '' }}</td>
                <td style="white-space:normal">@foreach ((array)($r['classes'] ?? []) as $c)<div>{{ $c['name'] ?? ($c['key'] ?? '') }}: {{ Travel::amount($c['price'] ?? null, $cur) }} · {{ trans('lang.tr_n_seats', ['n' => (int)($c['seats'] ?? 0)]) }}</div>@endforeach</td>
                <td style="white-space:normal">@foreach ((array)($r['times'] ?? []) as $t)<div>{{ $t['time'] ?? '' }} <span class="text-muted small">{{ count((array)($t['days'] ?? [])) === 7 || empty($t['days']) ? trans('lang.tr_every_day') : implode(', ', array_map(function ($d) { return trans('lang.tr_day_' . $d); }, array_intersect(Travel::DAYS, (array)$t['days']))) }}</span></div>@endforeach</td>
                <td>{{ !empty($r['durationMin']) ? intdiv((int)$r['durationMin'], 60) . 'h' . str_pad((string)((int)$r['durationMin'] % 60), 2, '0', STR_PAD_LEFT) : '' }}</td>
                <td data-order="{{ $on ? 1 : 0 }}"><span class="badge {{ $on ? 'badge-success' : 'badge-secondary' }}">{{ $on ? trans('lang.yes') : trans('lang.no') }}</span></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
