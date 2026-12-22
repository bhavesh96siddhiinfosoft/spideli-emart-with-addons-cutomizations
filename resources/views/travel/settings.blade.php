@extends('layouts.app')
{{-- Travel > Settings, per region (tr_settings/{regionId}): Spideli's commission per ticket (T9: a percentage or a fixed amount;
     a company may have its own), the tickets' validity when a company has not set it (T10), how many days of departures are made
     ahead (T5), the zone of the routes' times (default: the region's country), the minimum withdrawal (T2), the documents asked
     from the companies (T1). --}}
@section('content')
@php
    use App\Helpers\Travel;
    $perms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $canEdit = in_array('tr.settings.edit', $perms);
    $docs = old('companyDocuments', $s['companyDocuments']);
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
            <div class="container-fluid">
                <div class="card border">
                    <div class="card-header"><h3 class="text-dark-2 mb-1 h4">{{ trans('lang.tr_settings_docs') }}</h3><p class="mb-0 text-muted">{{ trans('lang.tr_settings_docs_help') }}</p></div>
                    <div class="card-body">
                        <table class="table table-bordered mb-2 re-doc-rows" data-field="companyDocuments">
                            <thead><tr><th>{{ trans('lang.tr_document') }}</th><th style="width:140px">{{ trans('lang.tr_required') }}</th>@if ($canEdit)<th style="width:60px"></th>@endif</tr></thead>
                            <tbody>
                            @foreach (array_values((array)$docs) as $i => $d)
                                <tr><td><input type="hidden" name="companyDocuments[{{ $i }}][key]" value="{{ $d['key'] ?? '' }}"><input type="text" class="form-control" name="companyDocuments[{{ $i }}][name]" maxlength="80" value="{{ $d['name'] ?? '' }}" {{ $dis }}></td>
                                    <td><input type="checkbox" id="companyDocuments_req_{{ $i }}" name="companyDocuments[{{ $i }}][required]" value="1" {{ !empty($d['required']) ? 'checked' : '' }} {{ $dis }}><label for="companyDocuments_req_{{ $i }}">{{ trans('lang.tr_required') }}</label></td>
                                    @if ($canEdit)<td><a href="javascript:void(0)" class="re-row-remove text-danger" title="{{ trans('lang.delete') }}"><i class="mdi mdi-delete"></i></a></td>@endif</tr>
                            @endforeach
                            </tbody>
                        </table>
                        @if ($canEdit)<button type="button" class="btn btn-sm btn-outline-primary re-row-add" data-field="companyDocuments"><i class="mdi mdi-plus"></i> {{ trans('lang.tr_add_document') }}</button>@endif
                    </div>
                </div>
            </div>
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
@section('scripts')
<script>
    $(function () {
        $(document).on('click', '.re-row-add', function () {
            var field = $(this).data('field'), $body = $('table.re-doc-rows[data-field="' + field + '"] tbody'), i = Date.now();
            $body.append('<tr><td><input type="hidden" name="' + field + '[' + i + '][key]" value=""><input type="text" class="form-control" name="' + field + '[' + i + '][name]" maxlength="80"></td>'
                + '<td><input type="checkbox" id="' + field + '_req_' + i + '" name="' + field + '[' + i + '][required]" value="1" checked><label for="' + field + '_req_' + i + '">' + {!! json_encode(trans('lang.tr_required')) !!} + '</label></td>'
                + '<td><a href="javascript:void(0)" class="re-row-remove text-danger"><i class="mdi mdi-delete"></i></a></td></tr>');
            $body.find('tr:last input[type=text]').focus();
        });
        $(document).on('click', '.re-row-remove', function () { $(this).closest('tr').remove(); });
    });
</script>
@endsection
