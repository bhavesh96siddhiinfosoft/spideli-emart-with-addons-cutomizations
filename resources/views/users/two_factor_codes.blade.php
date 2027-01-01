@extends('layouts.app')
{{-- F83: the 8 backup codes, shown once right after two-step is turned on or new codes are made. --}}
@section('content')
<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">{{ trans('lang.tfa_codes_title') }}</h3>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
                <li class="breadcrumb-item"><a href="{{ route('users.profile') }}">{{ trans('lang.user_profile') }}</a></li>
                <li class="breadcrumb-item active">{{ trans('lang.tfa_codes_title') }}</li>
            </ol>
        </div>
    </div>
    <div class="container-fluid">
        <div class="card">
            <div class="card-body" style="max-width:560px">
                <div class="alert alert-success">{{ trans('lang.tfa_is_on') }}</div>
                <p>{{ trans('lang.tfa_codes_text') }}</p>
                <div id="tfaCodes" style="display:grid;grid-template-columns:repeat(2,minmax(0,160px));gap:8px;font-family:ui-monospace,Consolas,monospace;font-size:17px;margin-bottom:16px">
                    @foreach ($codes as $code)
                        <span style="background:#f4f5f7;border-radius:6px;padding:6px 10px;text-align:center">{{ $code }}</span>
                    @endforeach
                </div>
                <button type="button" class="btn btn-default" id="tfaCopy"><i class="fa fa-copy"></i> {{ trans('lang.tfa_copy_codes') }}</button>
                <a href="{{ route('users.profile') }}" class="btn btn-primary">{{ trans('lang.tfa_codes_saved') }}</a>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    document.getElementById('tfaCopy').addEventListener('click', function () {
        var text = @json(implode("\n", $codes));
        if (navigator.clipboard) {
            navigator.clipboard.writeText(text);
        }
    });
</script>
@endsection
