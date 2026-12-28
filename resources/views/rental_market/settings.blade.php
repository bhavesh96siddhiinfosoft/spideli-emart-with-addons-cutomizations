@extends('layouts.app')
{{-- Car Rental > Settings, per region (rental_settings/{regionId}): Spideli's commission (R10, a percentage; a rental company may
     have its own), the time the owner has to answer a request (R8), free cancellation before pick-up (R12), the time the owner
     has to report damage after the return (R11), the shortest hourly booking (R7), whether the technical inspection is required
     (R3), the companies' minimum withdrawal. The documents asked from the companies are made in Document Management. --}}
@section('content')
@php
    $perms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $canEdit = in_array('rm.settings.edit', $perms);
    $dis = $canEdit ? '' : 'disabled';
    $num = function ($name, $label, $help, $min, $max, $step = 1, $suffix = '') use ($s, $dis) {
        return '<div class="form-group row width-50"><label class="col-3 control-label" for="rs_' . $name . '">' . e(trans('lang.' . $label)) . '</label><div class="col-7">'
            . '<div class="input-group"><input type="number" class="form-control" id="rs_' . $name . '" name="' . $name . '" min="' . $min . '" max="' . $max . '" step="' . $step . '" '
            . ($name === 'minWithdrawal' ? '' : 'required ') . 'value="' . e(old($name, $s[$name])) . '" ' . $dis . '>'
            . ($suffix !== '' ? '<div class="input-group-append"><span class="input-group-text">' . e($suffix) . '</span></div>' : '') . '</div>'
            . '<div class="form-text text-muted">' . e(trans('lang.' . $help)) . '</div></div></div>';
    };
@endphp
<div class="page-wrapper">
    @include('rental_market._top', ['pageTitle' => trans('lang.rm_settings')])
    <div class="container-fluid">
        <div class="card border">
            <div class="card-body">
                <form method="GET" action="{{ route('rm.settings') }}" class="form-inline">
                    <label class="mr-2" for="rs_region">{{ trans('lang.rm_region') }}</label>
                    <select id="rs_region" name="region" class="form-control mr-2" onchange="this.form.submit()">
                        @foreach ($regions as $id => $r)<option value="{{ $id }}" {{ $regionId === $id ? 'selected' : '' }}>{{ $r['name'] ?? $id }}{{ !empty($r['currency']) ? ' (' . $r['currency'] . ')' : '' }}</option>@endforeach
                    </select>
                    @if (!$s['saved'] && $regionId !== '')<span class="text-muted" id="rs_defaults">{{ trans('lang.rm_settings_defaults') }}</span>@endif
                </form>
            </div>
        </div>
        @if ($regionId !== '')
        <form method="POST" action="{{ route('rm.settings.save') }}" id="rmSettingsForm">
            @csrf
            <input type="hidden" name="regionId" value="{{ $regionId }}">
            <div class="card-body">
                <div class="row vendor_payout_create">
                    <div class="vendor_payout_create-inner">
                        <fieldset>
                            <legend>{{ trans('lang.rm_commission') }}</legend>
                            {!! $num('commissionPercent', 'rm_commission_percent', 'rm_commission_percent_help', 0, 100, '0.01', '%') !!}
                            {!! $num('minWithdrawal', 'rm_min_withdrawal', 'rm_min_withdrawal_help', 0, 100000000, '0.01', $regions[$regionId]['currency'] ?? '') !!}
                        </fieldset>
                        <fieldset>
                            <legend>{{ trans('lang.rm_settings_bookings') }}</legend>
                            {!! $num('acceptMinutes', 'rm_accept_minutes', 'rm_accept_minutes_help', 5, 2880, 1, trans('lang.rm_minutes')) !!}
                            {!! $num('freeCancelHours', 'rm_free_cancel_hours', 'rm_free_cancel_hours_help', 0, 720, 1, trans('lang.rm_hours')) !!}
                            {!! $num('damageHours', 'rm_damage_hours', 'rm_damage_hours_help', 1, 168, 1, trans('lang.rm_hours')) !!}
                            {!! $num('hourMin', 'rm_hour_min', 'rm_hour_min_help', 1, 24, 1, trans('lang.rm_hours')) !!}
                        </fieldset>
                        <fieldset>
                            <legend>{{ trans('lang.rm_vehicle_documents') }}</legend>
                            <div class="form-group row width-100">
                                <div class="form-check width-100">
                                    <input type="checkbox" id="rs_inspection" name="inspectionRequired" value="1" {{ old('_token') ? (old('inspectionRequired') ? 'checked' : '') : ($s['inspectionRequired'] ? 'checked' : '') }} {{ $dis }}>
                                    <label class="control-label" for="rs_inspection">{{ trans('lang.rm_inspection_required') }}</label>
                                </div>
                                <div class="col-12 form-text text-muted">{{ trans('lang.rm_inspection_required_help') }}</div>
                            </div>
                        </fieldset>
                    </div>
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
