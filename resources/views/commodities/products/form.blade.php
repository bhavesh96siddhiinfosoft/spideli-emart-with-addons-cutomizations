@extends('layouts.app')
{{-- Commodities > Categories / Products > add / edit, in the panel's form layout (fieldset, half-width rows, as Brands; user
     16 Dec): a category (name, order, active) or a product (name, the category in a Select2 list of the ACTIVE categories,
     the units as tags (Select2 tags: Enter, Tab or a comma adds one; the x removes it), active). --}}
@section('content')
@php
    $v = function ($f, $d = null) use ($row) { return old($f, $row[$f] ?? $d); };
    $title = trans('lang.com_' . ($id ? 'edit_' : 'add_') . $kind);
    $listUrl = route($kind === 'categories' ? 'com.categories' : 'com.products');
    $units = old('units', $row['units'] ?? []);
    $units = is_array($units) ? $units : preg_split('/[\r\n,;]+/', (string)$units);
    $units = array_values(array_filter(array_map('trim', $units), 'strlen'));
    $activeCats = array_filter($cats, function ($c) { return $c['active']; });
@endphp
<div class="page-wrapper">
    @include('commodities._top', ['pageTitle' => $title, 'crumbs' => [trans('lang.com_' . $kind) => $listUrl]])
    <form method="POST" action="{{ $id ? route('com.products.update', [$kind, $id]) : route('com.products.store', $kind) }}" id="com_product_form">
        @csrf
        <div class="card-body">
            <div class="error_top"></div>
            <div class="row vendor_payout_create">
                <div class="vendor_payout_create-inner">
                    <fieldset>
                        <legend>{{ $title }}</legend>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="com_name">{{ trans('lang.name') }}<span class="required-field"></span></label>
                            <div class="col-7"><input type="text" class="form-control" id="com_name" name="name" maxlength="80" required value="{{ $v('name', '') }}"></div>
                        </div>
                        @if ($kind === 'products')
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="com_cat">{{ trans('lang.com_category') }}<span class="required-field"></span></label>
                                <div class="col-7 com-select2">
                                    <select class="form-control" id="com_cat" name="categoryId" required data-placeholder="{{ trans('lang.com_choose') }}">
                                        <option value="">{{ trans('lang.com_choose') }}</option>
                                        @foreach ($activeCats as $cid => $c)<option value="{{ $cid }}" {{ $v('categoryId') === $cid ? 'selected' : '' }}>{{ $c['name'] }}</option>@endforeach
                                    </select>
                                    @if (!$activeCats)<div class="form-text text-danger">{{ trans('lang.com_categories_first') }}</div>@endif
                                    @if ($id && !empty($row['categoryId']) && !isset($activeCats[$row['categoryId']]))<div class="form-text text-warning" id="com_cat_off">{{ trans('lang.com_cat_disabled_choose', ['name' => $cats[$row['categoryId']]['name'] ?? '']) }}</div>@endif
                                </div>
                            </div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="com_units">{{ trans('lang.com_units') }}<span class="required-field"></span></label>
                                <div class="col-7 com-select2">
                                    <select class="form-control" id="com_units" name="units[]" multiple data-placeholder="{{ trans('lang.com_units_ph') }}">
                                        @foreach ($units as $u)<option value="{{ $u }}" selected>{{ $u }}</option>@endforeach
                                    </select>
                                    <div class="form-text text-muted">{{ trans('lang.com_units_help') }}</div>
                                </div>
                            </div>
                        @else
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="com_order">{{ trans('lang.com_order') }}</label>
                                <div class="col-7"><input type="number" class="form-control" id="com_order" name="order" min="0" max="999" value="{{ (int)$v('order', 0) }}">
                                    <div class="form-text text-muted">{{ trans('lang.com_order_help') }}</div></div>
                            </div>
                            @if ($id)<div class="form-group row width-50"><div class="col-12 form-text text-muted" id="com_cat_off_help">{{ trans('lang.com_cat_disable_help') }}</div></div>@endif
                        @endif
                        <div class="form-group row width-100">
                            <div class="form-check width-100">
                                <input type="checkbox" id="com_active" name="active" value="1" {{ old('_token') ? (old('active') ? 'checked' : '') : (($row['active'] ?? true) ? 'checked' : '') }}>
                                <label class="col-3 control-label" for="com_active">{{ trans('lang.active') }}</label>
                            </div>
                        </div>
                    </fieldset>
                </div>
            </div>
        </div>
        <div class="form-group col-12 text-center btm-btn">
            <button type="submit" class="btn btn-primary" id="com_save"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
            <a href="{{ $listUrl }}" class="btn btn-default"><i class="fa fa-undo"></i> {{ trans('lang.cancel') }}</a>
        </div>
    </form>
</div>
@endsection
@section('scripts')
<script>
    $(function () {
        if (!$.fn.select2) { return; }
        $('#com_cat').select2({ width: '100%', placeholder: $('#com_cat').data('placeholder'), allowClear: false });
        /* the units as tags: Enter, Tab (closing the list) or a comma adds the typed unit; the x removes it. Not the space:
           a unit such as "bags of 50 kg" has spaces. */
        $('#com_units').select2({ width: '100%', tags: true, tokenSeparators: [',', ';'], selectOnClose: true, placeholder: $('#com_units').data('placeholder'),
            language: { noResults: function () { return {!! json_encode(trans('lang.com_units_type')) !!}; } } });
    });
</script>
@endsection
