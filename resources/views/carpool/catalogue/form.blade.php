@extends('layouts.app')
{{-- Carpool > Vehicle Type / Brand / Model > add / edit (user, 11 Dec, D30, as Poolmate's forms): the name; a type's price per km
     (the suggested price per seat per km) and order; a model's brand; active. --}}
@section('content')
@php
    $v = function ($f, $d = null) use ($row) { return old($f, $row[$f] ?? $d); };
    $list = trans('lang.' . $k['title']);
    $title = $id ? trans('lang.' . $k['title'] . '_edit') : trans('lang.' . $k['title'] . '_add');
@endphp
<div class="page-wrapper">
    @include('carpool._top', ['pageTitle' => $title, 'crumbs' => [$list => route($k['route'])]])
    <div class="container-fluid">
        @if (session('cp_errors'))<div class="alert alert-danger" id="cp_cat_errors"><ul class="mb-0">@foreach (session('cp_errors') as $m)<li>{{ $m }}</li>@endforeach</ul></div>@endif
        <form method="POST" action="{{ $id ? route($k['route'] . '.update', $id) : route($k['route'] . '.store') }}" class="card border" id="cp_cat_form">
            @csrf
            <div class="card-body">
                <div class="form-group row">
                    <label class="col-md-3 control-label" for="cp_cat_name">{{ trans('lang.name') }} <span class="text-danger">*</span></label>
                    <div class="col-md-7"><input type="text" class="form-control" id="cp_cat_name" name="name" maxlength="60" required value="{{ $v('name', '') }}"></div>
                </div>
                @if ($kind === 'types')
                    <div class="form-group row">
                        <label class="col-md-3 control-label" for="cp_cat_price">{{ trans('lang.cp_cat_price_per_km') }} <span class="text-danger">*</span></label>
                        <div class="col-md-3"><input type="number" class="form-control" id="cp_cat_price" name="pricePerKm" min="0" step="0.01" required value="{{ $v('pricePerKm') }}"></div>
                        <div class="col-md-7 offset-md-3 form-text text-muted">{{ trans('lang.cp_cat_price_help') }}</div>
                    </div>
                    <div class="form-group row">
                        <label class="col-md-3 control-label" for="cp_cat_order">{{ trans('lang.cp_item_order') }}</label>
                        <div class="col-md-2"><input type="number" class="form-control" id="cp_cat_order" name="order" min="0" max="999" step="1" value="{{ (int)$v('order', 0) }}"></div>
                    </div>
                @endif
                @if ($kind === 'models')
                    <div class="form-group row">
                        <label class="col-md-3 control-label" for="cp_cat_brand">{{ trans('lang.cp_brand') }} <span class="text-danger">*</span></label>
                        <div class="col-md-5"><select class="form-control" id="cp_cat_brand" name="brandId" required>
                            <option value="">{{ trans('lang.cp_choose') }}</option>
                            @foreach ($brands as $bid => $b)<option value="{{ $bid }}" {{ $v('brandId') === $bid ? 'selected' : '' }}>{{ $b['name'] }}@if (!$b['active']) ({{ trans('lang.cp_cat_inactive') }})@endif</option>@endforeach
                        </select></div>
                        @if (!$brands)<div class="col-md-7 offset-md-3 form-text text-danger">{{ trans('lang.cp_cat_brands_first') }}</div>@endif
                    </div>
                @endif
                <div class="form-check width-100 mb-3">
                    {{-- the theme draws a checkbox only for "input + label" --}}
                    <input type="checkbox" class="form-check-inline" id="cp_cat_active" name="active" value="1" {{ old('_token') ? (old('active') ? 'checked' : '') : ($row['active'] ? 'checked' : '') }}><label class="col-5 control-label" for="cp_cat_active">{{ trans('lang.active') }}</label>
                </div>
            </div>
            <div class="form-group col-12 text-center btm-btn">
                <button type="submit" class="btn btn-primary" id="cp_cat_save"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
                <a href="{{ route($k['route']) }}" class="btn btn-default"><i class="fa fa-undo"></i> {{ trans('lang.cancel') }}</a>
            </div>
        </form>
    </div>
</div>
@endsection
