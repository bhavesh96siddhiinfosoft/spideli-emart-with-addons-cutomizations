@extends('layouts.app')
{{-- Carpool > Cars > one car: photos and details, the driver, approve / refuse (with a reason) / back to pending. --}}
@section('content')
@php
    use App\Helpers\Carpool;
    $cpPerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $st = in_array($v['status'] ?? '', Carpool::VEHICLE_STATUSES, true) ? $v['status'] : 'pending';
    $photos = array_values(array_filter(is_array($v['photos'] ?? null) ? $v['photos'] : [], 'is_string'));
@endphp
<div class="page-wrapper">
    @include('carpool._top', ['pageTitle' => trans('lang.cp_car') . ' - ' . ($v['plateNumber'] ?? ''), 'crumbs' => [trans('lang.cp_vehicle_plural') => route('cp.vehicles')]])
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-7">
                <div class="card border">
                    <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trim(($v['makeName'] ?? '') . ' ' . ($v['modelName'] ?? '')) }} <span class="badge {{ Carpool::badge($st) }}">{{ trans('lang.cp_vehicle_status_' . $st) }}</span></h3></div>
                    <div class="card-body">
                        @if ($photos)<div class="cp-gallery d-flex flex-wrap mb-3">@foreach ($photos as $ph)<a href="{{ $ph }}" target="_blank" rel="noopener"><img src="{{ $ph }}" alt=""></a>@endforeach</div>@endif
                        <ul class="list-unstyled cp-info-list mb-0">
                            <li class="d-flex"><label>{{ trans('lang.cp_plate') }}</label><span>{{ $v['plateNumber'] ?? '' }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.vehicle_type') }}</label><span>{{ $type['name'] ?? ($v['vehicleTypeName'] ?? '') }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.cp_color') }}</label><span>{{ $v['color'] ?? '' }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.cp_year') }}</label><span>{{ $v['year'] ?? '' }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.cp_seats') }}</label><span>{{ $v['seats'] ?? '' }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.cp_driver') }}</label><span>{{ Carpool::personName($owner) }}<div class="text-muted small">{{ $owner['email'] ?? '' }} {{ trim(($owner['countryCode'] ?? '') . ' ' . ($owner['phoneNumber'] ?? '')) }}</div>
                                @if ($owner && in_array('documents.list', $cpPerms))<a href="{{ route('documents.review', ['carpool', $owner['id']]) }}" class="small">{{ trans('lang.cp_documents') }}</a>@endif</span></li>
                            <li class="d-flex"><label>{{ trans('lang.cp_added_on') }}</label><span>{{ Carpool::display($v['createdAt'] ?? null) }}</span></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card border">
                    <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.cp_review_car') }}</h3></div>
                    <div class="card-body">
                        @if (!empty($v['reviewedBy']))<p class="text-muted small">{{ $v['reviewedBy'] }} · {{ Carpool::display($v['reviewedAt'] ?? null) }}</p>@endif
                        @if ($st === 'refused' && !empty($v['refusedReason']))<p class="text-danger">{{ $v['refusedReason'] }}</p>@endif
                        @if (in_array('cp.vehicles.edit', $cpPerms))
                            @if ($st !== 'approved')
                                <form method="POST" action="{{ route('cp.vehicles.review', $v['id']) }}" class="d-inline">@csrf<input type="hidden" name="action" value="approve">
                                    <button type="submit" class="btn btn-success mb-1"><i class="mdi mdi-check"></i> {{ trans('lang.cp_approve') }}</button></form>
                            @endif
                            @if ($st !== 'refused')
                                <form method="POST" action="{{ route('cp.vehicles.review', $v['id']) }}" class="d-inline cp-reason-form">@csrf<input type="hidden" name="action" value="refuse"><input type="hidden" name="reason" value="">
                                    <button type="submit" class="btn btn-danger mb-1"><i class="mdi mdi-close"></i> {{ trans('lang.cp_refuse') }}</button></form>
                            @endif
                            @if ($st !== 'pending')
                                <form method="POST" action="{{ route('cp.vehicles.review', $v['id']) }}" class="d-inline">@csrf<input type="hidden" name="action" value="reset">
                                    <button type="submit" class="btn btn-default mb-1"><i class="mdi mdi-undo"></i> {{ trans('lang.cp_back_to_pending') }}</button></form>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@include('carpool._js')
@endsection
