@extends('layouts.app')
@section('content')
{{-- F93 (client, 28 Dec 2026): who gets the wholesale prices in E-commerce and Multivendor. --}}
<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center"><h3 class="text-themecolor">{{ trans('lang.f93_title') }}</h3></div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
                <li class="breadcrumb-item active">{{ trans('lang.f93_title') }}</li>
            </ol>
        </div>
    </div>
    <div class="container-fluid">
        @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
        <div class="card"><div class="card-body">
            <p class="text-muted">{{ trans('lang.f93_intro') }}</p>
            <form method="POST" action="{{ route('settings.app.wholesale.save') }}" id="wholesale-form">
                @csrf
                <div class="form-check mb-3">
                    <input class="form-check-input" type="radio" name="audience" id="audience_business" value="business" {{ $audience === 'business' ? 'checked' : '' }}>
                    <label class="form-check-label" for="audience_business"><strong>{{ trans('lang.f93_business') }}</strong><br><span class="text-muted small">{{ trans('lang.f93_business_help') }}</span></label>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="radio" name="audience" id="audience_everyone" value="everyone" {{ $audience === 'everyone' ? 'checked' : '' }}>
                    <label class="form-check-label" for="audience_everyone"><strong>{{ trans('lang.f93_everyone') }}</strong><br><span class="text-muted small">{{ trans('lang.f93_everyone_help') }}</span></label>
                </div>
                <div class="text-center"><button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button></div>
            </form>
        </div></div>
    </div>
</div>
@endsection
