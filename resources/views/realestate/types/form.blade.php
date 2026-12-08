@extends('layouts.app')
{{-- Real Estate > Property types > create / edit (laid out like the Event category form) --}}
@section('content')
@php
    $v = function ($k, $d = '') use ($row) { return old($k, $row[$k] ?? $d); };
    $n = function ($l) use ($row) { return old('name_' . $l, $row['names'][$l] ?? ''); };
    $title = $row ? trans('lang.re_type_edit') : trans('lang.re_type_create');
@endphp
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => $title, 'crumbs' => [trans('lang.re_type_plural') => route('re.types')]])
    <form method="POST" action="{{ $row ? route('re.types.update', $row['id']) : route('re.types.store') }}" id="reTypeForm">
        @csrf
        <div>
            <div class="card-body">
                <div class="row vendor_payout_create">
                    <div class="vendor_payout_create-inner">
                        <fieldset>
                            <legend>{{ trans('lang.re_type_details') }}</legend>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="rt_name_en">{{ trans('lang.re_name') }} (English)</label>
                                <div class="col-7"><input type="text" class="form-control" id="rt_name_en" name="name_en" maxlength="80" required value="{{ $n('en') }}"></div>
                            </div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="rt_name_fr">{{ trans('lang.re_name') }} (Français)</label>
                                <div class="col-7"><input type="text" class="form-control" id="rt_name_fr" name="name_fr" maxlength="80" value="{{ $n('fr') }}"></div>
                            </div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="rt_name_ar">{{ trans('lang.re_name') }} (العربية)</label>
                                <div class="col-7"><input type="text" class="form-control" id="rt_name_ar" name="name_ar" maxlength="80" dir="rtl" value="{{ $n('ar') }}"></div>
                            </div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="rt_kind">{{ trans('lang.re_kind') }}</label>
                                <div class="col-7">
                                    <select class="form-control" id="rt_kind" name="kind" required>
                                        @foreach (['building', 'land'] as $k)
                                            <option value="{{ $k }}" {{ $v('kind', 'building') === $k ? 'selected' : '' }}>{{ trans('lang.re_kind_' . $k) }}</option>
                                        @endforeach
                                    </select>
                                    <div class="form-text text-muted">{{ trans('lang.re_kind_help') }}</div>
                                </div>
                            </div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="rt_order">{{ trans('lang.re_order') }}</label>
                                <div class="col-7">
                                    <input type="number" class="form-control" id="rt_order" name="order" min="0" max="9999" value="{{ $v('order', 0) }}">
                                    <div class="form-text text-muted">{{ trans('lang.re_order_help') }}</div>
                                </div>
                            </div>
                            <div class="form-group row width-100 re-upload-box">
                                <label class="col-3 control-label">{{ trans('lang.image') }}</label>
                                <div class="col-7">
                                    <input type="file" class="re-upload" data-kind="image" accept="image/*">
                                    <input type="hidden" class="re-upload-url" name="photo" value="{{ $v('photo') }}">
                                    <div class="placeholder_img_thumb mt-2"><img class="re-upload-preview rounded" src="{{ $v('photo') }}" alt="" style="max-width:120px;{{ $v('photo') ? '' : 'display:none' }}"></div>
                                    <div class="form-text text-muted re-upload-status">{{ trans('lang.re_image_rule') }}</div>
                                </div>
                            </div>
                        </fieldset>
                        <fieldset>
                            <legend>{{ trans('lang.re_type_singular') }} {{ trans('lang.active_deactive') }}</legend>
                            <div class="form-group row width-50">
                                <div class="form-check width-100">
                                    <input type="checkbox" id="rt_active" name="isActive" value="1" {{ old('_token') ? (old('isActive') ? 'checked' : '') : (($row['isActive'] ?? true) !== false ? 'checked' : '') }}>
                                    <label class="col-3 control-label" for="rt_active">{{ trans('lang.active') }}</label>
                                </div>
                            </div>
                        </fieldset>
                    </div>
                </div>
            </div>
        </div>
        <div class="form-group col-12 text-center btm-btn">
            <button type="submit" class="btn btn-primary save-form-btn re-save-btn"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
            <a href="{{ route('re.types') }}" class="btn btn-default"><i class="fa fa-undo"></i>{{ trans('lang.cancel') }}</a>
        </div>
    </form>
</div>
@endsection
@section('scripts')
@include('realestate._upload')
@endsection
