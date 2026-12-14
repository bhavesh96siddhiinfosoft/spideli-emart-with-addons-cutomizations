@extends('layouts.app')
@section('content')
{{-- F62 (client, 14 Dec 2026): the services' names in English and French. The service code (flag) never changes. --}}
<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center"><h3 class="text-themecolor">{{ trans('lang.f62_service_names_btn') }}</h3></div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
                <li class="breadcrumb-item"><a href="{{ route('section') }}">{{ trans('lang.section_plural') }}</a></li>
                <li class="breadcrumb-item active">{{ trans('lang.f62_service_names') }}</li>
            </ol>
        </div>
    </div>
    <div class="container-fluid">
        @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
        <div class="card"><div class="card-body">
            <p class="text-muted">{{ trans('lang.f62_intro') }}</p>
            <form method="POST" action="{{ route('section.service-names.save') }}" id="service-names-form">
                @csrf
                <div class="table-responsive">
                <table class="table table-bordered" id="service-names">
                    <thead><tr><th>{{ trans('lang.f62_code') }}</th><th>{{ trans('lang.f62_name_en') }}</th><th>{{ trans('lang.f62_name_fr') }}</th></tr></thead>
                    <tbody>
                    @forelse ($rows as $r)
                        @php $d = $r['data']; @endphp
                        <tr>
                            <td><code>{{ $d['flag'] ?? '' }}</code></td>
                            <td><input type="text" class="form-control" name="en[{{ $r['id'] }}]" maxlength="120" required value="{{ old('en.' . $r['id'], $d['names']['en'] ?? ($d['name'] ?? '')) }}" aria-label="{{ trans('lang.f62_name_en') }}"></td>
                            <td><input type="text" class="form-control" name="fr[{{ $r['id'] }}]" maxlength="120" value="{{ old('fr.' . $r['id'], $d['names']['fr'] ?? '') }}" aria-label="{{ trans('lang.f62_name_fr') }}"></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-muted">{{ trans('lang.f62_none') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
                </div>
                <div class="text-center"><button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
                    <a href="{{ route('section') }}" class="btn btn-default">{{ trans('lang.cancel') }}</a></div>
            </form>
        </div></div>
    </div>
</div>
@endsection
