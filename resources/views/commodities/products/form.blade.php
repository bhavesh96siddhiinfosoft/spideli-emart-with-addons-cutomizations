@extends('layouts.app')
{{-- Commodities > Categories / Products > add / edit a category (name, order, active) or a product (name, category, units, active). --}}
@section('content')
@php
    $v = function ($f, $d = null) use ($row) { return old($f, $row[$f] ?? $d); };
    $title = trans('lang.com_' . ($id ? 'edit_' : 'add_') . $kind);
    $listUrl = route($kind === 'categories' ? 'com.categories' : 'com.products');
@endphp
<div class="page-wrapper">
    @include('commodities._top', ['pageTitle' => $title, 'crumbs' => [trans('lang.com_' . $kind) => $listUrl]])
    <div class="container-fluid">
        <form method="POST" action="{{ $id ? route('com.products.update', [$kind, $id]) : route('com.products.store', $kind) }}" class="card border" id="com_product_form">
            @csrf
            <div class="card-body">
                <div class="form-group row">
                    <label class="col-md-3 control-label" for="com_name">{{ trans('lang.name') }} <span class="text-danger">*</span></label>
                    <div class="col-md-7"><input type="text" class="form-control" id="com_name" name="name" maxlength="80" required value="{{ $v('name', '') }}"></div>
                </div>
                @if ($kind === 'products')
                    <div class="form-group row">
                        <label class="col-md-3 control-label" for="com_cat">{{ trans('lang.com_category') }} <span class="text-danger">*</span></label>
                        <div class="col-md-5"><select class="form-control" id="com_cat" name="categoryId" required><option value="">{{ trans('lang.com_choose') }}</option>
                            @foreach ($cats as $cid => $c)<option value="{{ $cid }}" {{ $v('categoryId') === $cid ? 'selected' : '' }}>{{ $c['name'] }}</option>@endforeach</select>
                            @if (!$cats)<div class="form-text text-danger">{{ trans('lang.com_categories_first') }}</div>@endif</div>
                    </div>
                    <div class="form-group row">
                        <label class="col-md-3 control-label" for="com_units">{{ trans('lang.com_units') }} <span class="text-danger">*</span></label>
                        <div class="col-md-7"><textarea class="form-control" id="com_units" name="units" rows="3" required placeholder="{{ trans('lang.com_units_ph') }}">{{ old('units', implode("\n", (array)($row['units'] ?? []))) }}</textarea>
                            <div class="form-text text-muted">{{ trans('lang.com_units_help') }}</div></div>
                    </div>
                @else
                    <div class="form-group row">
                        <label class="col-md-3 control-label" for="com_order">{{ trans('lang.com_order') }}</label>
                        <div class="col-md-2"><input type="number" class="form-control" id="com_order" name="order" min="0" max="999" value="{{ (int)$v('order', 0) }}"></div>
                    </div>
                @endif
                <div class="form-check width-100 mb-3">
                    <input type="checkbox" class="form-check-inline" id="com_active" name="active" value="1" {{ old('_token') ? (old('active') ? 'checked' : '') : (($row['active'] ?? true) ? 'checked' : '') }}><label class="col-5 control-label" for="com_active">{{ trans('lang.active') }}</label>
                </div>
            </div>
            <div class="form-group col-12 text-center btm-btn">
                <button type="submit" class="btn btn-primary" id="com_save"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
                <a href="{{ $listUrl }}" class="btn btn-default"><i class="fa fa-undo"></i> {{ trans('lang.cancel') }}</a>
            </div>
        </form>
    </div>
</div>
@endsection
