@extends('layouts.app')
{{-- F5: Event Management > Organizers > create / edit --}}
@section('content')
@php
    $v = function ($k, $d = '') use ($row) { return old($k, $row[$k] ?? $d); };
    $title = $row ? trans('lang.event_organizer_edit') : trans('lang.event_organizer_create');
@endphp
<div class="page-wrapper">
    @include('events._top', ['pageTitle' => $title, 'tab' => 'organizers'])
    <div class="container-fluid">
        <div class="card border">
            <div class="card-body">
                <form method="POST" action="{{ $row ? route('event-organizers.update', $row['id']) : route('event-organizers.store') }}" id="eventOrganizerForm">
                    @csrf
                    <fieldset>
                        <legend>{{ $title }}</legend>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="eo_name">{{ trans('lang.name') }} *</label>
                            <div class="col-7"><input type="text" class="form-control" id="eo_name" name="name" maxlength="120" required value="{{ $v('name') }}"></div>
                        </div>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="eo_phone">{{ trans('lang.phone') }}</label>
                            <div class="col-7"><input type="text" class="form-control" id="eo_phone" name="phone" maxlength="30" value="{{ $v('phone') }}"></div>
                        </div>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="eo_email">{{ trans('lang.email') }}</label>
                            <div class="col-7"><input type="email" class="form-control" id="eo_email" name="email" maxlength="150" value="{{ $v('email') }}"></div>
                        </div>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="eo_website">{{ trans('lang.event_website') }}</label>
                            <div class="col-7"><input type="url" class="form-control" id="eo_website" name="website" maxlength="300" placeholder="https://" value="{{ $v('website') }}"></div>
                        </div>
                        <div class="form-group row width-100">
                            <label class="col-3 control-label" for="eo_description">{{ trans('lang.description') }}</label>
                            <div class="col-7"><textarea class="form-control" id="eo_description" name="description" rows="4" maxlength="2000">{{ $v('description') }}</textarea></div>
                        </div>
                        <div class="form-group row width-100 event-upload-box">
                            <label class="col-3 control-label">{{ trans('lang.event_logo') }}</label>
                            <div class="col-7">
                                <input type="file" class="event-upload" data-kind="image" accept="image/*">
                                <input type="hidden" class="event-upload-url" name="logo" value="{{ $v('logo') }}">
                                <div class="mt-2"><img class="event-upload-preview rounded" src="{{ $v('logo') }}" alt="" style="max-width:120px;{{ $v('logo') ? '' : 'display:none' }}"></div>
                                <div class="form-text text-muted event-upload-status"></div>
                            </div>
                        </div>
                        <div class="form-check width-100">
                            <input type="checkbox" class="form-check-inline" id="eo_active" name="isActive" value="1" {{ old('_token') ? (old('isActive') ? 'checked' : '') : (($row['isActive'] ?? true) !== false ? 'checked' : '') }}>
                            <label class="col-5 control-label" for="eo_active">{{ trans('lang.active') }}</label>
                        </div>
                    </fieldset>
                    <div class="form-group col-12 text-center btm-btn">
                        <button type="submit" class="btn btn-primary event-save-btn"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
                        <a href="{{ route('event-organizers') }}" class="btn btn-default"><i class="fa fa-undo"></i> {{ trans('lang.cancel') }}</a>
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
