@extends('layouts.app')
{{-- Car Rental > Vehicles > one listing (R1-R4, R7, R14): the vehicle, its owner (driver or rental company), photos, features,
     prices (per day without / with driver, per hour, delivery, deposit, extra hour / km), place, the documents (registration,
     insurance with its end date, technical inspection) and what is missing; the admin approves it, refuses it or hides it with a
     reason (the owner is told by push and e-mail); its bookings. --}}
@section('content')
@php
    use App\Helpers\Rental;
    $perms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $canEdit = in_array('rm.listings.edit', $perms);
    $st = Rental::listingState($l);
    $p = is_array($l['prices'] ?? null) ? $l['prices'] : [];
    $amt = function ($k) use ($p, $currency) { return is_numeric($p[$k] ?? null) && (float)$p[$k] > 0 ? Rental::amount($p[$k], $currency) : '-'; };
    $docs = is_array($l['documents'] ?? null) ? $l['documents'] : [];
@endphp
<div class="page-wrapper">
    @include('rental_market._top', ['pageTitle' => Rental::vehicleName($l), 'crumbs' => [trans('lang.rm_listing_plural') => route('rm.listings')]])
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-7">
                <div class="card border">
                    <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ Rental::vehicleName($l) }} <span class="badge {{ Rental::badge($st) }}" id="rm_listing_status">{{ trans('lang.rm_listing_' . $st) }}</span></h3></div>
                    <div class="card-body">
                        @if (!empty($l['photos']))
                            <div class="d-flex flex-wrap mb-3" style="gap:8px" id="rm_photos">
                                @foreach ((array)$l['photos'] as $ph)@if (is_string($ph) && preg_match('#^https://#i', $ph))<a href="{{ $ph }}" target="_blank" rel="noopener"><img src="{{ $ph }}" alt="" style="width:120px;height:90px;object-fit:cover;border-radius:6px"></a>@endif @endforeach
                            </div>
                        @endif
                        <ul class="list-unstyled tr-info-list" id="rm_listing_info">
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_owner') }}</label><span>
                                @if (($l['ownerType'] ?? '') === 'company' && !empty($l['companyId']) && in_array('rm.companies', $perms))<a href="{{ route('rm.companies.show', $l['companyId']) }}">{{ $owner }}</a>@else{{ $owner }}@endif
                                <span class="text-muted small">({{ trans('lang.rm_owner_' . (($l['ownerType'] ?? '') === 'company' ? 'company' : 'driver')) }})</span></span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_vehicle_type') }}</label><span>{{ $types[$l['vehicleTypeId'] ?? ''] ?? '-' }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_plate') }}</label><span>{{ $l['plate'] ?? '-' }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_color') }}</label><span>{{ $l['color'] ?? '-' }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_seats') }}</label><span>{{ $l['seats'] ?? '-' }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_gearbox') }}</label><span>{{ in_array($l['gearbox'] ?? '', Rental::GEARBOXES, true) ? trans('lang.rm_gearbox_' . $l['gearbox']) : '-' }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_fuel') }}</label><span>{{ in_array($l['fuel'] ?? '', Rental::FUELS, true) ? trans('lang.rm_fuel_' . $l['fuel']) : '-' }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_features') }}</label><span>{{ implode(', ', array_filter(array_map(function ($fid) use ($features) { return $features[$fid]['name'] ?? null; }, (array)($l['features'] ?? [])))) ?: '-' }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_place') }}</label><span>{{ $l['location']['address'] ?? '' }}{{ !empty($l['location']['city']) ? ' (' . $l['location']['city'] . ')' : '' }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_delivery') }}</label><span>{{ !empty($l['delivery']) ? trans('lang.yes') . ' · ' . $amt('deliveryFee') : trans('lang.no') }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_instant_booking') }}</label><span>{{ !empty($l['instantBooking']) ? trans('lang.yes') : trans('lang.no') }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.description') }}</label><span style="white-space:pre-line">{{ $l['description'] ?? '' }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_created') }}</label><span>{{ Rental::display($l['createdAt'] ?? null) }}</span></li>
                        </ul>
                    </div>
                </div>
                <div class="card border" id="rm_prices">
                    <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.rm_prices') }}</h3></div>
                    <div class="card-body">
                        <ul class="list-unstyled tr-info-list mb-0">
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_without_driver') }}</label><span>{{ !empty($l['withoutDriver']) ? $amt('dayNoDriver') . ' ' . trans('lang.rm_per_day') : trans('lang.rm_not_offered') }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_with_driver') }}</label><span>{{ !empty($l['withDriver']) ? $amt('dayWithDriver') . ' ' . trans('lang.rm_per_day') : trans('lang.rm_not_offered') }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_hourly') }}</label><span>{{ is_numeric($p['hour'] ?? null) && $p['hour'] > 0 ? $amt('hour') . ' ' . trans('lang.rm_per_hour') . ' · ' . trans('lang.rm_hour_min_n', ['n' => max((int)($p['hourMin'] ?? 0), (int)$settings['hourMin'])]) : trans('lang.rm_not_offered') }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_deposit') }}</label><span>{{ $amt('deposit') }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_extra_hour') }}</label><span>{{ $amt('extraHour') }}</span></li>
                            <li class="d-flex mb-2"><label>{{ trans('lang.rm_km_limit') }}</label><span>{{ is_numeric($p['kmPerDay'] ?? null) && $p['kmPerDay'] > 0 ? trans('lang.rm_km_per_day', ['n' => (int)$p['kmPerDay']]) . ' · ' . trans('lang.rm_extra_km') . ' ' . $amt('extraKm') : trans('lang.rm_unlimited') }}</span></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card border">
                    <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.rm_verification') }}</h3></div>
                    <div class="card-body" id="rm_verify_box">
                        @if (!empty($l['review']['by']))<p class="text-muted small">{{ $l['review']['by'] }} · {{ Rental::display($l['review']['at'] ?? null) }}</p>@endif
                        @if (in_array($st, ['refused', 'hidden'], true) && (!empty($l['review']['reason']) || ($l['hiddenReason'] ?? '') === 'insurance_expired'))
                            <p class="text-danger" id="rm_reason">{{ ($l['hiddenReason'] ?? '') === 'insurance_expired' ? trans('lang.rm_hidden_insurance') : $l['review']['reason'] }}</p>
                        @endif
                        @if ($problems)
                            <div class="alert alert-warning" id="rm_problems"><strong>{{ trans('lang.rm_cannot_approve') }}</strong><ul class="mb-0">@foreach ($problems as $k)<li>{{ trans('lang.' . $k) }}</li>@endforeach</ul></div>
                        @else
                            <p class="text-success" id="rm_all_ok">{{ trans('lang.rm_checks_ok') }}</p>
                        @endif
                        @if ($canEdit)
                            @if ($st === 'pending' || $st === 'refused')
                                <form method="POST" action="{{ route('rm.listings.decide', $l['id']) }}" class="d-inline">@csrf<input type="hidden" name="action" value="approve">
                                    <button type="submit" class="btn btn-success" id="rm_approve" {{ $problems ? 'disabled' : '' }}><i class="mdi mdi-check-decagram"></i> {{ trans('lang.rm_approve') }}</button></form>
                            @endif
                            @if ($st === 'hidden')
                                <form method="POST" action="{{ route('rm.listings.decide', $l['id']) }}" class="d-inline">@csrf<input type="hidden" name="action" value="show">
                                    <button type="submit" class="btn btn-success" id="rm_show" {{ $problems ? 'disabled' : '' }}><i class="mdi mdi-eye"></i> {{ trans('lang.rm_show_again') }}</button></form>
                            @endif
                            @if ($st === 'pending')
                                <form method="POST" action="{{ route('rm.listings.decide', $l['id']) }}" class="d-inline rm-reason-form" data-ask="{{ trans('lang.rm_refuse_reason') }}">@csrf<input type="hidden" name="action" value="refuse"><input type="hidden" name="reason" value="">
                                    <button type="submit" class="btn btn-danger" id="rm_refuse"><i class="mdi mdi-close"></i> {{ trans('lang.rm_refuse') }}</button></form>
                            @endif
                            @if ($st === 'approved')
                                <form method="POST" action="{{ route('rm.listings.decide', $l['id']) }}" class="d-inline rm-reason-form" data-ask="{{ trans('lang.rm_hide_reason') }}">@csrf<input type="hidden" name="action" value="hide"><input type="hidden" name="reason" value="">
                                    <button type="submit" class="btn btn-warning" id="rm_hide"><i class="mdi mdi-eye-off"></i> {{ trans('lang.rm_hide') }}</button></form>
                            @endif
                        @endif
                    </div>
                </div>
                <div class="card border" id="rm_documents">
                    <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.rm_vehicle_documents') }}</h3></div>
                    <div class="card-body">
                        <table class="table table-bordered mb-0">
                            <tbody>
                            @foreach (['registration', 'insurance', 'inspection'] as $k)
                                @php $d = is_array($docs[$k] ?? null) ? $docs[$k] : []; $url = (string)($d['url'] ?? ''); $exp = ($d['expiresAt'] ?? null) instanceof DateTimeInterface ? $d['expiresAt'] : null; @endphp
                                <tr id="rm_doc_{{ $k }}"><td>{{ trans('lang.rm_doc_' . $k) }}@if ($k !== 'inspection' || $settings['inspectionRequired']) <span class="text-danger">*</span>@endif</td>
                                    <td>@if ($url !== '' && preg_match('#^https://#i', $url))<a href="{{ $url }}" target="_blank" rel="noopener">{{ trans('lang.view') }}</a>@else<span class="text-muted">{{ trans('lang.rm_doc_missing') }}</span>@endif
                                        @if ($exp)<div class="small {{ $exp < now() ? 'text-danger' : 'text-muted' }}">{{ trans('lang.rm_valid_until', ['date' => Rental::display($exp, 'd M Y')]) }}</div>@endif</td></tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="card border" id="rm_listing_bookings">
            <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.rm_booking_plural') }}</h3></div>
            <div class="card-body">
                @include('rental_market.bookings._table', ['rows' => $bookings, 'tableId' => 'rm_listing_bookings_table'])
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@include('events._datatable')
<script>
    $(document).on('submit', '.rm-reason-form', function (e) {
        var $f = $(this), r = prompt($f.data('ask'));
        if (!r || !r.trim()) { e.preventDefault(); return false; }
        $f.find('input[name=reason]').val(r.trim());
    });
</script>
@endsection
