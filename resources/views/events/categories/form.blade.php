@extends('layouts.app')
{{-- F5: Event Management > Event categories > create / edit (laid out like the Stores form) --}}
@section('content')
@php
    $v = function ($k, $d = '') use ($row) { return old($k, $row[$k] ?? $d); };
    $title = $row ? trans('lang.event_category_edit') : trans('lang.event_category_create');
@endphp
<div class="page-wrapper">
    @include('events._top', ['pageTitle' => $title, 'crumbs' => [trans('lang.event_category_plural') => route('event-categories')]])
    <form method="POST" action="{{ $row ? route('event-categories.update', $row['id']) : route('event-categories.store') }}" id="eventCategoryForm">
        @csrf
        <div>
            <div class="card-body">
                <div class="row vendor_payout_create">
                    <div class="vendor_payout_create-inner">
                        <fieldset>
                            <legend>{{ trans('lang.event_category_details') }}</legend>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ec_title">{{ trans('lang.title') }}</label>
                                <div class="col-7">
                                    <input type="text" class="form-control" id="ec_title" name="title" maxlength="80" required value="{{ $v('title') }}">
                                    <div class="form-text text-muted">{{ trans('lang.event_category_title_help') }}</div>
                                </div>
                            </div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ec_order">{{ trans('lang.event_order') }}</label>
                                <div class="col-7">
                                    <input type="number" class="form-control" id="ec_order" name="order" min="0" max="9999" value="{{ $v('order', 0) }}">
                                    <div class="form-text text-muted">{{ trans('lang.event_order_help') }}</div>
                                </div>
                            </div>
                            <div class="form-group row width-100">
                                <label class="col-3 control-label" for="ec_description">{{ trans('lang.description') }}</label>
                                <div class="col-7">
                                    <textarea rows="5" class="form-control" id="ec_description" name="description" maxlength="500">{{ $v('description') }}</textarea>
                                </div>
                            </div>
                            <div class="form-group row width-100 event-upload-box">
                                <label class="col-3 control-label">{{ trans('lang.image') }}</label>
                                <div class="col-7">
                                    <input type="file" class="event-upload" data-kind="image" accept="image/*">
                                    <input type="hidden" class="event-upload-url" name="photo" value="{{ $v('photo') }}">
                                    <div class="placeholder_img_thumb mt-2"><img class="event-upload-preview rounded" src="{{ $v('photo') }}" alt="" style="max-width:120px;{{ $v('photo') ? '' : 'display:none' }}"></div>
                                    <div class="form-text text-muted event-upload-status">{{ trans('lang.event_image_rule') }}</div>
                                </div>
                            </div>
                        </fieldset>
                        <fieldset>
                            <legend>{{ trans('lang.event_category_singular') }} {{ trans('lang.active_deactive') }}</legend>
                            <div class="form-group row width-50">
                                <div class="form-check width-100">
                                    <input type="checkbox" id="ec_active" name="isActive" value="1" {{ old('_token') ? (old('isActive') ? 'checked' : '') : (($row['isActive'] ?? true) !== false ? 'checked' : '') }}>
                                    <label class="col-3 control-label" for="ec_active">{{ trans('lang.active') }}</label>
                                </div>
                            </div>
                        </fieldset>
                    </div>
                </div>
            </div>
        </div>
        <div class="form-group col-12 text-center btm-btn">
            <button type="submit" class="btn btn-primary save-form-btn event-save-btn"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
            <a href="{{ route('event-categories') }}" class="btn btn-default"><i class="fa fa-undo"></i>{{ trans('lang.cancel') }}</a>
        </div>
    </form>
</div>
@endsection
@section('scripts')
@include('events._upload')
@endsection
