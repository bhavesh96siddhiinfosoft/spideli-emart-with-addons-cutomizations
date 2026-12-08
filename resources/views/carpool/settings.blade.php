@extends('layouts.app')
{{-- Carpool > Settings, per region (carpool_settings/{regionId}): Poolmate's globalValue settings made per region. The
     commission is the Carpool section's admin commission (Sections), as for every service. --}}
@section('content')
@php
    $cpPerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $canEdit = in_array('cp.settings.edit', $cpPerms);
    $dis = $canEdit ? '' : 'disabled';
    $num = function ($k) use ($s) { return old($k, $s[$k]); };
    $chk = function ($k) use ($s) { return old('_token') ? (old($k) ? 'checked' : '') : ($s[$k] ? 'checked' : ''); };
@endphp
<div class="page-wrapper">
    @include('carpool._top', ['pageTitle' => trans('lang.cp_settings')])
    <div class="container-fluid">
        <div class="card border">
            <div class="card-body">
                <form method="GET" action="{{ route('cp.settings') }}" class="form-inline">
                    <label class="mr-2" for="cs_region">{{ trans('lang.cp_region') }}</label>
                    <select id="cs_region" name="region" class="form-control mr-2" onchange="this.form.submit()">
                        @foreach ($regions as $id => $r)
                            <option value="{{ $id }}" {{ $regionId === $id ? 'selected' : '' }}>{{ $r['name'] ?? $id }}{{ !empty($r['currency']) ? ' (' . $r['currency'] . ')' : '' }}</option>
                        @endforeach
                    </select>
                    @if (!$s['saved'] && $regionId !== '')<span class="text-muted">{{ trans('lang.cp_settings_defaults') }}</span>@endif
                </form>
                <p class="text-muted small mt-2 mb-0">{{ trans('lang.cp_settings_commission_note') }}</p>
            </div>
        </div>
        @if ($regionId !== '')
        <form method="POST" action="{{ route('cp.settings.save') }}">
            @csrf
            <input type="hidden" name="regionId" value="{{ $regionId }}">
            <div class="card border">
                <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.cp_settings_rides') }}</h3></div>
                <div class="card-body">
                    <div class="row">
                        @foreach ([['searchRadiusKm', 'cp_set_radius', 'any', 1, 200], ['priceVariationPercent', 'cp_set_price_variation', 1, 0, 100], ['hoursBetweenRides', 'cp_set_hours_between', 'any', 0, 72],
                                   ['maxSeats', 'cp_set_max_seats', 1, 1, 8], ['freeCancellationHours', 'cp_set_free_cancel', 1, 0, 168]] as [$k, $label, $step, $min, $max])
                            <div class="col-md-4 form-group">
                                <label for="cs_{{ $k }}">{{ trans('lang.' . $label) }}</label>
                                <input type="number" class="form-control" id="cs_{{ $k }}" name="{{ $k }}" step="{{ $step }}" min="{{ $min }}" max="{{ $max }}" required value="{{ $num($k) }}" {{ $dis }}>
                                <div class="text-muted small">{{ trans('lang.' . $label . '_help') }}</div>
                            </div>
                        @endforeach
                    </div>
                    @foreach ([['womenOnlyAllowed', 'cp_set_women_only'], ['bookingNeedsVerification', 'cp_set_booking_verified'], ['autoAccept', 'cp_set_auto_accept']] as [$k, $label])
                        <div class="form-check mb-2">
                            <input type="checkbox" id="cs_{{ $k }}" name="{{ $k }}" value="1" {{ $chk($k) }} {{ $dis }}>
                            <label for="cs_{{ $k }}">{{ trans('lang.' . $label) }}</label>
                            <div class="text-muted small">{{ trans('lang.' . $label . '_help') }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
            @if ($canEdit)
                <div class="form-group col-12 text-center btm-btn">
                    <button type="submit" class="btn btn-primary save-form-btn"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
                </div>
            @endif
        </form>
        @endif
    </div>
</div>
@endsection
