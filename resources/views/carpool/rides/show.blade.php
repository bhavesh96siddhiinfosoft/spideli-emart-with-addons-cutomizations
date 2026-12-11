@extends('layouts.app')
{{-- Carpool > Rides > one ride: the route and its legs (price per leg), the car, the driver, the passengers and their
     payments; the admin may cancel the ride (paid seats refunded to the wallets) or one booking. --}}
@section('content')
@php
    use App\Helpers\Carpool;
    $cpPerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $st = in_array($ride['status'] ?? '', Carpool::RIDE_STATUSES, true) ? $ride['status'] : 'published';
    $cur = $ride['currency'] ?? '';
    $driver = $users[$ride['driverId'] ?? ''] ?? null;
    $legs = is_array($ride['legs'] ?? null) ? $ride['legs'] : [];
    $mapLink = function ($p) {
        return is_array($p) && is_numeric($p['latitude'] ?? null) && is_numeric($p['longitude'] ?? null)
            ? 'https://www.google.com/maps/search/?api=1&query=' . $p['latitude'] . ',' . $p['longitude'] : null;
    };
    $points = array_merge([$ride['from'] ?? null], is_array($ride['stopOvers'] ?? null) ? $ride['stopOvers'] : [], [$ride['to'] ?? null]);
@endphp
<div class="page-wrapper">
    @include('carpool._top', ['pageTitle' => trans('lang.cp_ride') . ' - ' . Carpool::place($ride['from'] ?? '') . ' → ' . Carpool::place($ride['to'] ?? ''), 'crumbs' => [trans('lang.cp_ride_plural') => route('cp.rides')]])
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-7">
                <div class="card border">
                    <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.cp_ride') }} <span class="badge {{ Carpool::badge($st) }}">{{ trans('lang.cp_status_' . $st) }}</span>
                        @if (!empty($ride['womenOnly']))<span class="badge badge-info">{{ trans('lang.cp_women_only') }}</span>@endif</h3></div>
                    <div class="card-body">
                        <ul class="list-unstyled cp-info-list">
                            <li class="d-flex"><label>{{ trans('lang.cp_route') }}</label><span>
                                @foreach ($points as $i => $p)
                                    @if ($p)<div>{{ $i === 0 ? '●' : ($i === count($points) - 1 ? '■' : '○') }} {{ Carpool::place($p) }}
                                        @if ($mapLink($p))<a href="{{ $mapLink($p) }}" target="_blank" rel="noopener" class="small ml-1"><i class="mdi mdi-map-marker"></i></a>@endif</div>@endif
                                @endforeach
                            </span></li>
                            <li class="d-flex"><label>{{ trans('lang.cp_departure') }}</label><span>{{ Carpool::display($ride['departureAt'] ?? null) }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.cp_distance') }}</label><span>{{ is_numeric($ride['distanceKm'] ?? null) ? round($ride['distanceKm'], 1) . ' km' : '' }} {{ is_numeric($ride['durationMin'] ?? null) ? '· ' . (int)$ride['durationMin'] . ' min' : '' }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.cp_seats') }}</label><span>{{ (int)($ride['bookedSeats'] ?? 0) }} / {{ (int)($ride['totalSeats'] ?? 0) }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.cp_price_per_seat') }}</label><span>{{ Carpool::amount($ride['pricePerSeat'] ?? null, $cur) }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.cp_luggage') }}</label><span>{{ is_numeric($ride['luggage'] ?? null) ? (int)$ride['luggage'] : '' }}</span></li>
                            {{-- OF3 b: the parcel space the traveller offers (the app), the kg booked (the server) --}}
                            {{-- OF3 b second pass (D22): each item type offered, its unit and price, booked / offered --}}
                            @if (!empty($parcelOffers))<li class="d-flex" id="cp_parcel_offers"><label>{{ trans('lang.cp_parcel_offers') }}</label><span>
                                @foreach ($parcelOffers as $cid => $po)<div class="cp-parcel-offer">{{ $catTitles[$cid] ?? $cid }}: {{ Carpool::amount($po['price'], $cur) }} / {{ trans('lang.cp_per_' . $po['unit']) }}{{ $po['unit'] === 'bag' ? ' (' . rtrim(rtrim(number_format((float)$po['bagKg'], 1, '.', ''), '0'), '.') . ' kg)' : '' }} · {{ rtrim(rtrim(number_format((float)$po['booked'], 2, '.', ''), '0'), '.') }} / {{ Carpool::quantityText($po['quantity'], $po) }}</div>@endforeach
                            </span></li>@endif
                            @php $ps = is_array($ride['parcelSpace'] ?? null) ? $ride['parcelSpace'] : null; @endphp
                            @if ($ps && is_numeric($ps['maxKg'] ?? null))<li class="d-flex" id="cp_parcel_space"><label>{{ trans('lang.cp_parcel_space') }}</label><span>{{ rtrim(rtrim(number_format((float)($ride['bookedKg'] ?? 0), 2, '.', ''), '0'), '.') }} / {{ rtrim(rtrim(number_format((float)$ps['maxKg'], 2, '.', ''), '0'), '.') }} kg · {{ Carpool::amount($ps['pricePerKg'] ?? null, $cur) }} / kg</span></li>@endif
                            <li class="d-flex"><label>{{ trans('lang.cp_published') }}</label><span>{{ Carpool::display($ride['createdAt'] ?? null) }}</span></li>
                            @if ($st === 'cancelled')<li class="d-flex"><label>{{ trans('lang.cp_cancelled_by') }}</label><span>{{ $ride['cancelledBy'] ?? '' }} · {{ Carpool::display($ride['cancelledAt'] ?? null) }}<div class="text-danger">{{ $ride['cancelReason'] ?? '' }}</div></span></li>@endif
                        </ul>
                        @if ($legs)
                            <h6 class="font-weight-bold mt-3">{{ trans('lang.cp_legs') }}</h6>
                            <table class="table table-sm table-bordered mb-0">
                                <thead><tr><th>{{ trans('lang.cp_from') }}</th><th>{{ trans('lang.cp_to') }}</th><th>{{ trans('lang.cp_distance') }}</th><th>{{ trans('lang.cp_price_per_seat') }}</th></tr></thead>
                                <tbody>@foreach ($legs as $l)@if (is_array($l))<tr><td>{{ Carpool::place($l['from'] ?? '') }}</td><td>{{ Carpool::place($l['to'] ?? '') }}</td><td>{{ is_numeric($l['distanceKm'] ?? null) ? round($l['distanceKm'], 1) . ' km' : '' }}</td><td>{{ Carpool::amount($l['price'] ?? null, $cur) }}</td></tr>@endif @endforeach</tbody>
                            </table>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card border">
                    <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.cp_driver') }}</h3></div>
                    <div class="card-body">
                        <p class="mb-1 font-weight-bold">@if ($driver && in_array('users.view', $cpPerms))<a href="{{ route('users.view', $driver['id']) }}">{{ Carpool::personName($driver) }}</a>@else{{ Carpool::personName($driver) }}@endif
                            @if (($driver['carpoolDocumentVerify'] ?? false) === true)<i class="mdi mdi-check-decagram" style="color:#0FBF00" title="{{ trans('lang.cp_docs_approved') }}"></i>@endif</p>
                        <p class="text-muted small">{{ $driver['email'] ?? '' }} {{ trim(($driver['countryCode'] ?? '') . ' ' . ($driver['phoneNumber'] ?? '')) }}</p>
                        @php $car = $vehicle ?: (is_array($ride['vehicle'] ?? null) ? $ride['vehicle'] : null); @endphp
                        @if ($car)
                            <p class="mb-0"><i class="mdi mdi-car"></i> {{ trim(($car['makeName'] ?? '') . ' ' . ($car['modelName'] ?? '')) }} · {{ $car['color'] ?? '' }} · <strong>{{ $car['plateNumber'] ?? '' }}</strong></p>
                        @endif
                    </div>
                </div>
                @if (in_array('cp.rides.edit', $cpPerms) && !in_array($st, ['completed', 'cancelled'], true))
                    <div class="card border">
                        <div class="card-body">
                            <form method="POST" action="{{ route('cp.rides.cancel', $ride['id']) }}" class="cp-reason-form" data-prompt="{{ trans('lang.cp_cancel_ride_prompt') }}">
                                @csrf<input type="hidden" name="reason" value="">
                                <button type="submit" class="btn btn-danger"><i class="mdi mdi-close-circle"></i> {{ trans('lang.cp_cancel_ride') }}</button>
                                <p class="text-muted small mt-2 mb-0">{{ trans('lang.cp_cancel_ride_help') }}</p>
                            </form>
                            {{-- D11 (user, 9 Dec): a departed ride the driver never finished: the admin may mark it completed --}}
                            @if (($ride['departureAt'] ?? null) instanceof DateTimeInterface && $ride['departureAt']->getTimestamp() <= time())
                                <form method="POST" action="{{ route('cp.rides.complete', $ride['id']) }}" class="mt-3" id="cp_complete_form" onsubmit="return confirm({{ json_encode(trans('lang.cp_complete_confirm')) }})">
                                    @csrf
                                    <button type="submit" class="btn btn-success"><i class="mdi mdi-check-circle"></i> {{ trans('lang.cp_complete_ride') }}</button>
                                    <p class="text-muted small mt-2 mb-0">{{ trans('lang.cp_complete_help') }}</p>
                                </form>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>
        <div class="card border">
            <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.cp_passengers') }}</h3></div>
            <div class="card-body">
                @include('carpool._bookings_table', ['rows' => $bookings, 'users' => $users, 'rides' => [], 'showRide' => false])
            </div>
        </div>
        <div class="card border" id="cp_ride_reviews">
            <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.cp_review_plural') }} <span class="counter ml-2">{{ count($reviews) }}</span></h3></div>
            <div class="card-body">
                @include('carpool._reviews_table', ['reviews' => $reviews, 'users' => $users, 'showTo' => true])
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@include('carpool._js')
@include('events._datatable')
@endsection
