{{-- Carpool card of the existing customer page (users/view loads it from cp.customer): Poolmate's user page for
     carpooling, i.e. the carpool documents (approved / pending user), the travel preferences and bio, the cars, the rides
     published and booked, and the reviews received. --}}
@php
    use App\Helpers\Carpool;
    $cpPermsC = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $state = Carpool::verifyState($user);
    $count = (int)($user['carpoolReviewCount'] ?? 0);
    $avg = $count > 0 ? round((float)($user['carpoolReviewSum'] ?? 0) / $count, 1) : null;
@endphp
<style>
    #cp_customer .cp-info-list li { align-items: flex-start !important; }
    #cp_customer .cp-info-list label { min-width: 120px; width: 120px; flex-shrink: 0; padding-right: 16px; }
    #cp_customer .cp-info-list span { flex: 1; word-break: break-word; }
    #cp_customer .cp-thumb { width: 50px; height: 50px; object-fit: cover; border-radius: 6px; }
</style>
<div class="card border" id="cp_customer">
    <div class="card-header d-flex justify-content-between align-items-center border-bottom pb-3">
        <h3 class="text-dark-2 mb-0 h4"><i class="ri-car-fill mr-1"></i>{{ trans('lang.cp_customer_card') }}
            <span class="badge {{ $state === 'approved' ? 'badge-success' : ($state === 'pending' ? 'badge-warning' : 'badge-light') }}">{{ trans('lang.cp_user_' . ($state ?: 'none')) }}</span></h3>
        @if (in_array('documents.list', $cpPermsC))<a href="{{ route('documents.review', ['carpool', $user['id']]) }}" class="btn btn-sm btn-primary">{{ trans('lang.cp_documents') }}</a>@endif
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <ul class="list-unstyled cp-info-list mb-3">
                    <li class="d-flex"><label>{{ trans('lang.cp_rating') }}</label><span>{{ $avg !== null ? '★ ' . $avg . ' (' . $count . ')' : '-' }}</span></li>
                    <li class="d-flex"><label>{{ trans('lang.cp_bio') }}</label><span style="white-space:pre-line">{{ trim((string)($user['carpoolBio'] ?? '')) ?: '-' }}</span></li>
                </ul>
            </div>
            <div class="col-md-6">
                <h6 class="font-weight-bold">{{ trans('lang.cp_travel_preferences') }}</h6>
                @if ($prefs)
                    <ul class="list-unstyled mb-3">@foreach ($prefs as $topic => $text)<li><i class="mdi mdi-check-circle text-success"></i> {{ $text }}</li>@endforeach</ul>
                @else
                    <p class="text-muted">{{ trans('lang.cp_no_preferences') }}</p>
                @endif
            </div>
        </div>

        <h6 class="font-weight-bold">{{ trans('lang.cp_vehicle_plural') }}</h6>
        <div class="table-responsive mb-3">
            <table class="display nowrap table table-hover table-striped table-bordered event-datatable" width="100%" id="cp_cust_cars" data-empty="{{ trans('lang.cp_no_vehicles') }}">
                <thead><tr><th>{{ trans('lang.cp_car') }}</th><th>{{ trans('lang.cp_plate') }}</th><th>{{ trans('lang.cp_color') }}</th><th>{{ trans('lang.cp_year') }}</th><th>{{ trans('lang.cp_seats') }}</th></tr></thead>
                <tbody>
                @foreach ($cars as $v)
                    @php $ph = is_array($v['photos'] ?? null) && $v['photos'] ? (string)reset($v['photos']) : ''; @endphp
                    <tr>
                        <td>@if ($ph !== '')<a href="{{ $ph }}" target="_blank" rel="noopener"><img src="{{ $ph }}" alt="" class="mr-2 cp-thumb"></a>@endif{{ trim(($v['makeName'] ?? '') . ' ' . ($v['modelName'] ?? '')) }}</td>
                        <td>{{ $v['plateNumber'] ?? '' }}</td>
                        <td>{{ $v['color'] ?? '' }}</td>
                        <td>{{ $v['year'] ?? '' }}</td>
                        <td>{{ $v['seats'] ?? '' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <h6 class="font-weight-bold">{{ trans('lang.cp_rides_published_by') }} <span class="counter ml-1">{{ $ridesTotal }}</span>
            @if ($ridesTotal > count($rides) && in_array('cp.rides', $cpPermsC))<a href="{{ route('cp.rides', ['driver' => $user['id']]) }}" class="small ml-2">{{ trans('lang.cp_see_all') }}</a>@endif</h6>
        <div class="table-responsive mb-3">
            <table class="display nowrap table table-hover table-striped table-bordered event-datatable" width="100%" id="cp_cust_rides" data-empty="{{ trans('lang.cp_no_rides') }}">
                <thead><tr><th>{{ trans('lang.cp_route') }}</th><th>{{ trans('lang.cp_departure') }}</th><th>{{ trans('lang.cp_seats') }}</th><th>{{ trans('lang.cp_price_per_seat') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
                <tbody>
                @foreach ($rides as $r)
                    @php $st = in_array($r['status'] ?? '', Carpool::RIDE_STATUSES, true) ? $r['status'] : 'published'; @endphp
                    <tr>
                        <td><a href="{{ route('cp.rides.show', $r['id']) }}">{{ Carpool::place($r['from'] ?? '') }} → {{ Carpool::place($r['to'] ?? '') }}</a></td>
                        <td>{{ Carpool::display($r['departureAt'] ?? null) }}</td>
                        <td>{{ (int)($r['bookedSeats'] ?? 0) }} / {{ (int)($r['totalSeats'] ?? 0) }}</td>
                        <td>{{ Carpool::amount($r['pricePerSeat'] ?? null, $r['currency'] ?? '') }}</td>
                        <td><span class="badge {{ Carpool::badge($st) }}">{{ trans('lang.cp_status_' . $st) }}</span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <h6 class="font-weight-bold">{{ trans('lang.cp_rides_booked') }} <span class="counter ml-1">{{ count($bookings) }}</span></h6>
        <div class="mb-3">@include('carpool._bookings_table', ['rows' => $bookings, 'users' => $users, 'rides' => $bookedRides, 'showRide' => true])</div>

        <h6 class="font-weight-bold">{{ trans('lang.cp_reviews_received') }} <span class="counter ml-1">{{ count($reviews) }}</span></h6>
        @include('carpool._reviews_table', ['reviews' => $reviews, 'users' => $users, 'showTo' => false])
    </div>
</div>
{{-- the card is loaded into the customer page after it is ready (users/view): its tables get DataTables here, as the panel's lists --}}
<script type="text/javascript">
    (function () {
        if (!window.jQuery || !$.fn.DataTable) { return; }
        $('#cp_customer table.event-datatable').each(function () {
            if ($.fn.dataTable.isDataTable(this)) { return; }
            var lang = $.extend(true, {}, typeof datatableLang !== 'undefined' ? datatableLang : {});
            if ($(this).data('empty')) { lang.emptyTable = $(this).data('empty'); }
            $(this).DataTable({ order: [], pageLength: 10, responsive: true, language: lang, columnDefs: [{ orderable: false, targets: 'no-sort' }] });
        });
    })();
</script>
