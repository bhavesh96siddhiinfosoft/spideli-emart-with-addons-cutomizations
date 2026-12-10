@extends('layouts.app')
{{-- Carpool > Parcel item types > add / edit (user, 10 Dec): name, Font Awesome icon (click one), unit, active, order, and
     the price allowed per unit for each region of the Carpool section(s) only. --}}
@section('content')
@php
    use App\Helpers\Carpool;
    $v = function ($k, $d = null) use ($type) { return old($k, $type[$k] ?? $d); };
    $icon = in_array($v('icon'), Carpool::ICONS, true) ? $v('icon') : 'fa-cube';
    $unit = in_array($v('unit'), Carpool::PARCEL_UNITS, true) ? $v('unit') : 'kg';
    $title = $id ? trans('lang.cp_item_edit') : trans('lang.cp_item_add');
@endphp
<style>
    #cp_icons { display: flex; flex-wrap: wrap; gap: 6px; }
    #cp_icons button { width: 46px; height: 46px; border: 1px solid #dfe3ea; border-radius: 8px; background: #fff; font-size: 20px; color: #444; }
    #cp_icons button.active { border: 2px solid #ff683a; color: #ff683a; background: #fff4ef; }
</style>
<div class="page-wrapper">
    @include('carpool._top', ['pageTitle' => $title, 'crumbs' => [trans('lang.cp_item_types') => route('cp.items')]])
    <div class="container-fluid">
        @if (session('cp_errors'))<div class="alert alert-danger" id="cp_item_errors"><ul class="mb-0">@foreach (session('cp_errors') as $m)<li>{{ $m }}</li>@endforeach</ul></div>@endif
        <form method="POST" action="{{ $id ? route('cp.items.update', $id) : route('cp.items.store') }}" class="card border" id="cp_item_form">
            @csrf
            <div class="card-body">
                <div class="form-group row">
                    <label class="col-md-3 control-label" for="cp_item_title">{{ trans('lang.cp_item_name') }} <span class="text-danger">*</span></label>
                    <div class="col-md-7"><input type="text" class="form-control" id="cp_item_title" name="title" maxlength="60" required value="{{ $v('title', '') }}" placeholder="{{ trans('lang.cp_item_name_ph') }}"></div>
                </div>
                <div class="form-group row">
                    <label class="col-md-3 control-label">{{ trans('lang.cp_item_icon') }} <span class="text-danger">*</span></label>
                    <div class="col-md-7">
                        <input type="hidden" name="icon" id="cp_item_icon" value="{{ $icon }}">
                        <div id="cp_icons">
                            @foreach (Carpool::ICONS as $ic)<button type="button" class="{{ $ic === $icon ? 'active' : '' }}" data-icon="{{ $ic }}" title="{{ $ic }}"><i class="fa {{ $ic }}"></i></button>@endforeach
                        </div>
                        <div class="form-text text-muted">{{ trans('lang.cp_item_icon_help') }}</div>
                    </div>
                </div>
                <div class="form-group row">
                    <label class="col-md-3 control-label" for="cp_item_unit">{{ trans('lang.cp_parcel_unit') }}</label>
                    <div class="col-md-4"><select class="form-control" id="cp_item_unit" name="unit">
                        @foreach (Carpool::PARCEL_UNITS as $u)<option value="{{ $u }}" {{ $u === $unit ? 'selected' : '' }}>{{ trans('lang.cp_unit_' . $u) }}</option>@endforeach
                    </select></div>
                    <div class="col-md-3" id="cp_item_bag_div" style="{{ $unit === 'bag' ? '' : 'display:none' }}">
                        <input type="number" class="form-control" id="cp_item_bag" name="bagKg" min="1" max="100" step="0.5" value="{{ $v('bagKg') }}" placeholder="{{ trans('lang.cp_parcel_bag_kg') }}">
                    </div>
                    <div class="col-md-7 offset-md-3 form-text text-muted">{{ trans('lang.cp_item_unit_help') }}</div>
                </div>
                {{-- moved from the Carpool section (user, 10 Dec): per kg types only --}}
                <div class="form-group row" id="cp_item_max_div" style="{{ $unit === 'kg' ? '' : 'display:none' }}">
                    <label class="col-md-3 control-label" for="cp_item_max">{{ trans('lang.cp_parcel_max_weight') }} <span class="text-danger">*</span></label>
                    <div class="col-md-2"><input type="number" class="form-control" id="cp_item_max" name="maxWeightKg" min="0.5" max="500" step="0.5" value="{{ $v('maxWeightKg', App\Helpers\Carpool::ITEM_MAX_KG) ?? App\Helpers\Carpool::ITEM_MAX_KG }}"></div>
                    <div class="col-md-7 offset-md-3 form-text text-muted">{{ trans('lang.cp_item_max_help') }}</div>
                </div>
                <div class="form-group row">
                    <label class="col-md-3 control-label" for="cp_item_order">{{ trans('lang.cp_item_order') }}</label>
                    <div class="col-md-2"><input type="number" class="form-control" id="cp_item_order" name="order" min="0" max="999" step="1" value="{{ (int)$v('order', 0) }}"></div>
                </div>
                <div class="form-check width-100 mb-3">
                    {{-- the theme draws a checkbox only for "input + label" --}}
                    <input type="checkbox" class="form-check-inline" id="cp_item_publish" name="publish" value="1" {{ old('_token') ? (old('publish') ? 'checked' : '') : ($type['publish'] ? 'checked' : '') }}><label class="col-5 control-label" for="cp_item_publish">{{ trans('lang.cp_item_active_label') }}</label>
                </div>
                <h5 class="mt-4 mb-1">{{ trans('lang.cp_parcel_price_limits') }}</h5>
                <p class="text-muted small">{{ trans('lang.cp_item_limits_help') }}</p>
                @if ($regions)
                <div class="table-responsive" style="max-width:760px">
                    <table class="table table-sm table-bordered" id="cp_item_limits">
                        <thead><tr><th>{{ trans('lang.cp_region') }}</th><th>{{ trans('lang.cp_parcel_min') }}</th><th>{{ trans('lang.cp_parcel_max') }}</th></tr></thead>
                        <tbody>
                        @foreach ($regions as $rid => $rg)
                            @php $l = $type['priceLimits'][$rid] ?? ['min' => null, 'max' => null]; @endphp
                            <tr><td>{{ $rg['name'] ?? $rid }} <span class="text-muted small">{{ $rg['currency'] ?? '' }}</span></td>
                                <td><input type="number" class="form-control form-control-sm" name="limits[{{ $rid }}][min]" min="0" step="any" value="{{ old('limits.' . $rid . '.min', $l['min']) }}"></td>
                                <td><input type="number" class="form-control form-control-sm" name="limits[{{ $rid }}][max]" min="0" step="any" value="{{ old('limits.' . $rid . '.max', $l['max']) }}"></td></tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                    <p class="text-muted" id="cp_item_no_regions">{{ trans('lang.cp_item_no_regions') }}</p>
                @endif
            </div>
            <div class="card-footer text-center">
                <button type="submit" class="btn btn-primary" id="cp_item_save"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
                <a href="{{ route('cp.items') }}" class="btn btn-default"><i class="fa fa-undo"></i> {{ trans('lang.cancel') }}</a>
            </div>
        </form>
    </div>
</div>
@endsection
@section('scripts')
<script>
    (function () {
        var hidden = document.getElementById('cp_item_icon');
        document.querySelectorAll('#cp_icons button').forEach(function (b) {
            b.addEventListener('click', function () {
                document.querySelectorAll('#cp_icons button').forEach(function (x) { x.classList.remove('active'); });
                b.classList.add('active');
                hidden.value = b.getAttribute('data-icon');
            });
        });
        var unit = document.getElementById('cp_item_unit'), bag = document.getElementById('cp_item_bag_div'), max = document.getElementById('cp_item_max_div');
        unit.addEventListener('change', function () { bag.style.display = unit.value === 'bag' ? '' : 'none'; max.style.display = unit.value === 'kg' ? '' : 'none'; });
    })();
</script>
@endsection
