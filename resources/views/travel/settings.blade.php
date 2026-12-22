@extends('layouts.app')
{{-- Travel > Settings, per region (tr_settings/{regionId}): Spideli's commission per ticket (T9: a percentage or a fixed amount;
     a company may have its own), the tickets' validity when a company has not set it (T10), how many days of departures are made
     ahead (T5), the zone of the routes' times (default: the region's country), the minimum withdrawal (T2). The documents asked
     from the companies are made in Document Management (user, 22 Dec). --}}
@section('content')
@php
    use App\Helpers\Travel;
    $perms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $canEdit = in_array('tr.settings.edit', $perms);
    $dis = $canEdit ? '' : 'disabled';
@endphp
<div class="page-wrapper">
    @include('travel._top', ['pageTitle' => trans('lang.tr_settings')])
    <div class="container-fluid">
        <div class="card border">
            <div class="card-body">
                <form method="GET" action="{{ route('tr.settings') }}" class="form-inline">
                    <label class="mr-2" for="ts_region">{{ trans('lang.tr_region') }}</label>
                    <select id="ts_region" name="region" class="form-control mr-2" onchange="this.form.submit()">
                        @foreach ($regions as $id => $r)<option value="{{ $id }}" {{ $regionId === $id ? 'selected' : '' }}>{{ $r['name'] ?? $id }}{{ !empty($r['currency']) ? ' (' . $r['currency'] . ')' : '' }}</option>@endforeach
                    </select>
                    @if (!$s['saved'] && $regionId !== '')<span class="text-muted" id="ts_defaults">{{ trans('lang.tr_settings_defaults') }}</span>@endif
                </form>
            </div>
        </div>
        @if ($regionId !== '')
        <form method="POST" action="{{ route('tr.settings.save') }}" id="trSettingsForm">
            @csrf
            <input type="hidden" name="regionId" value="{{ $regionId }}">
            <div class="card-body">
                <div class="row vendor_payout_create">
                    <div class="vendor_payout_create-inner">
                        <fieldset>
                            <legend>{{ trans('lang.tr_commission') }}</legend>
                            <div class="form-group row width-100"><div class="col-12 text-muted">{{ trans('lang.tr_settings_commission_help') }}</div></div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ts_ctype">{{ trans('lang.commission_type') }}</label>
                                <div class="col-7"><select class="form-control" id="ts_ctype" name="commissionType" {{ $dis }}>
                                    <option value="percentage" {{ old('commissionType', $s['commission']['type']) === 'percentage' ? 'selected' : '' }}>{{ trans('lang.tr_commission_percentage') }}</option>
                                    <option value="fixed" {{ old('commissionType', $s['commission']['type']) === 'fixed' ? 'selected' : '' }}>{{ trans('lang.tr_commission_fixed') }}</option>
                                </select></div>
                            </div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ts_cvalue">{{ trans('lang.admin_commission') }}</label>
                                <div class="col-7"><input type="number" class="form-control" id="ts_cvalue" name="commissionValue" min="0" step="0.01" required value="{{ old('commissionValue', $s['commission']['commission']) }}" {{ $dis }}></div>
                            </div>
                        </fieldset>
                        <fieldset>
                            <legend>{{ trans('lang.tr_settings_tickets') }}</legend>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ts_validity">{{ trans('lang.tr_validity_days') }}</label>
                                <div class="col-7"><input type="number" class="form-control" id="ts_validity" name="validityDays" min="1" max="730" required value="{{ old('validityDays', $s['validityDays']) }}" {{ $dis }}>
                                    <div class="form-text text-muted">{{ trans('lang.tr_settings_validity_help') }}</div></div>
                            </div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ts_ahead">{{ trans('lang.tr_departures_ahead') }}</label>
                                <div class="col-7"><input type="number" class="form-control" id="ts_ahead" name="departuresAheadDays" min="1" max="180" required value="{{ old('departuresAheadDays', $s['departuresAheadDays']) }}" {{ $dis }}>
                                    <div class="form-text text-muted">{{ trans('lang.tr_departures_ahead_help') }}</div></div>
                            </div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ts_tz">{{ trans('lang.tr_timezone') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="ts_tz" name="timezone" list="ts_zones" maxlength="64" value="{{ old('timezone', $s['timezone']) }}" placeholder="{{ $s['zone'] }}" {{ $dis }}>
                                    <datalist id="ts_zones">@foreach ($zones as $z)<option value="{{ $z }}">@endforeach</datalist>
                                    <div class="form-text text-muted">{{ trans('lang.tr_timezone_help', ['zone' => $s['zone']]) }}</div></div>
                            </div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ts_minwd">{{ trans('lang.tr_min_withdrawal') }}</label>
                                <div class="col-7"><input type="number" class="form-control" id="ts_minwd" name="minWithdrawal" min="0" step="0.01" value="{{ old('minWithdrawal', $s['minWithdrawal']) }}" placeholder="{{ trans('lang.tr_not_set') }}" {{ $dis }}></div>
                            </div>
                        </fieldset>
                    </div>
                </div>
            </div>
            {{-- the documents asked from the companies are made in Document Management, "Document for" = Transport company (user, 22 Dec) --}}
            <div class="container-fluid"><div class="alert alert-info" id="ts_docs_note">{{ trans('lang.tr_settings_docs_moved') }}
                @if (in_array('documents.list', $perms))<a href="{{ route('documents') }}">{{ trans('lang.tr_open_documents') }}</a>@endif</div></div>
            @if ($canEdit)
            <div class="form-group col-12 text-center btm-btn">
                <button type="submit" class="btn btn-primary save-form-btn" id="ts_save"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
            </div>
            @endif
        </form>
        @endif
    </div>
</div>
@endsection
