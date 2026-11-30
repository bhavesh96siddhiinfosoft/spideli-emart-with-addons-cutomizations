@extends('layouts.app')
{{-- F5: Event Management > Categories > create / edit --}}
@section('content')
@php
    $v = function ($k, $d = '') use ($row) { return old($k, $row[$k] ?? $d); };
    $title = $row ? trans('lang.event_category_edit') : trans('lang.event_category_create');
@endphp
<div class="page-wrapper">
    @include('events._top', ['pageTitle' => $title, 'tab' => 'categories'])
    <div class="container-fluid">
        <div class="card border">
            <div class="card-body">
                <form method="POST" action="{{ $row ? route('event-categories.update', $row['id']) : route('event-categories.store') }}" id="eventCategoryForm">
                    @csrf
                    <fieldset>
                        <legend>{{ $title }}</legend>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="ec_title">{{ trans('lang.title') }} *</label>
                            <div class="col-7"><input type="text" class="form-control" id="ec_title" name="title" maxlength="80" required value="{{ $v('title') }}"></div>
                        </div>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="ec_order">{{ trans('lang.event_order') }}</label>
                            <div class="col-7"><input type="number" class="form-control" id="ec_order" name="order" min="0" max="9999" value="{{ $v('order', 0) }}"></div>
                        </div>
                        <div class="form-group row width-100">
                            <label class="col-3 control-label" for="ec_description">{{ trans('lang.description') }}</label>
                            <div class="col-7"><textarea class="form-control" id="ec_description" name="description" rows="3" maxlength="500">{{ $v('description') }}</textarea></div>
                        </div>
                        <div class="form-group row width-100 event-upload-box">
                            <label class="col-3 control-label">{{ trans('lang.image') }}</label>
                            <div class="col-7">
                                <input type="file" class="event-upload" data-kind="image" accept="image/*">
                                <input type="hidden" class="event-upload-url" name="photo" value="{{ $v('photo') }}">
                                <div class="mt-2"><img class="event-upload-preview rounded" src="{{ $v('photo') }}" alt="" style="max-width:120px;{{ $v('photo') ? '' : 'display:none' }}"></div>
                                <div class="form-text text-muted event-upload-status"></div>
                            </div>
                        </div>
                        <div class="form-check width-100">
                            <input type="checkbox" class="form-check-inline" id="ec_active" name="isActive" value="1" {{ old('_token') ? (old('isActive') ? 'checked' : '') : (($row['isActive'] ?? true) !== false ? 'checked' : '') }}>
                            <label class="col-5 control-label" for="ec_active">{{ trans('lang.active') }}</label>
                        </div>
                    </fieldset>
                    <div class="form-group col-12 text-center btm-btn">
                        <button type="submit" class="btn btn-primary event-save-btn"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
                        <a href="{{ route('event-categories') }}" class="btn btn-default"><i class="fa fa-undo"></i> {{ trans('lang.cancel') }}</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@include('events._upload')
@endsection
