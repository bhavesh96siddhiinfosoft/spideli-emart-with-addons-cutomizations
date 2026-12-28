{{-- Car Rental: a table of listings (a company's page). Needs $rows [id => listing]; optional $tableId. --}}
@php use App\Helpers\Rental; @endphp
<div class="table-responsive">
    <table class="display nowrap table table-hover table-striped table-bordered event-datatable" width="100%" id="{{ $tableId ?? 'rm_listings_table' }}" data-empty="{{ trans('lang.rm_listing_none') }}">
        <thead><tr><th>{{ trans('lang.rm_vehicle') }}</th><th>{{ trans('lang.rm_modes') }}</th><th>{{ trans('lang.rm_price_day') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
        <tbody>
        @foreach ($rows as $l)
            @php $st = Rental::listingState($l); $cur = $l['currency'] ?? ''; @endphp
            <tr><td><a href="{{ route('rm.listings.show', $l['id']) }}">{{ Rental::vehicleName($l) }}</a>@if (!empty($l['plate']))<div class="small text-muted">{{ $l['plate'] }}</div>@endif</td>
                <td>@if (!empty($l['withoutDriver']))<span class="badge badge-light">{{ trans('lang.rm_without_driver') }}</span>@endif @if (!empty($l['withDriver']))<span class="badge badge-light">{{ trans('lang.rm_with_driver') }}</span>@endif</td>
                <td>@if (!empty($l['withoutDriver'])){{ Rental::amount($l['prices']['dayNoDriver'] ?? null, $cur) }}@endif @if (!empty($l['withDriver']))<div class="small">{{ trans('lang.rm_with_driver') }}: {{ Rental::amount($l['prices']['dayWithDriver'] ?? null, $cur) }}</div>@endif</td>
                <td><span class="badge {{ Rental::badge($st) }}">{{ trans('lang.rm_listing_' . $st) }}</span></td></tr>
        @endforeach
        </tbody>
    </table>
</div>
