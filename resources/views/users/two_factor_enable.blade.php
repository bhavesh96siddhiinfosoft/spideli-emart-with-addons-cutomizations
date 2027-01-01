@extends('layouts.app')
{{-- F83: turn on two-step sign-in from My profile: scan the QR code with Google Authenticator, then type a code. --}}
@section('content')
<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">{{ trans('lang.tfa_setup_title') }}</h3>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
                <li class="breadcrumb-item"><a href="{{ route('users.profile') }}">{{ trans('lang.user_profile') }}</a></li>
                <li class="breadcrumb-item active">{{ trans('lang.tfa_setup_title') }}</li>
            </ol>
        </div>
    </div>
    <div class="container-fluid">
        <div class="card">
            <div class="card-body" style="max-width:560px">
                @foreach ($errors->all() as $message)
                    <div class="alert alert-danger">{{ $message }}</div>
                @endforeach
                <p>{{ trans('lang.tfa_setup_text') }}</p>
                <ol style="padding-left:18px">
                    <li class="mb-2">{{ trans('lang.tfa_step_install') }}</li>
                    <li class="mb-2">{{ trans('lang.tfa_step_scan') }}</li>
                </ol>
                <div class="mb-2"><div id="tfaQr" style="display:inline-block;padding:10px;background:#fff;border:1px solid #e3e6ea;border-radius:8px"></div></div>
                <p class="text-muted small mb-1">{{ trans('lang.tfa_cannot_scan') }}</p>
                <p><code style="font-size:15px;letter-spacing:1px">{{ \App\Support\TwoFactor::grouped($secret) }}</code></p>
                <form method="POST" action="{{ route('two-factor.enable.confirm') }}" autocomplete="off">
                    @csrf
                    <div class="form-group">
                        <label class="control-label">{{ trans('lang.tfa_step_type') }}</label>
                        <input class="form-control" name="code" inputmode="numeric" maxlength="7" required placeholder="123456"
                               style="max-width:200px;font-size:20px;letter-spacing:5px;font-family:ui-monospace,Consolas,monospace">
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-lock"></i> {{ trans('lang.tfa_turn_on') }}</button>
                    <a href="{{ route('users.profile') }}" class="btn btn-default">{{ trans('lang.cancel') }}</a>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    (function () {
        var el = document.getElementById('tfaQr');
        if (typeof QRCode !== 'undefined') {
            new QRCode(el, { text: @json($uri), width: 190, height: 190, correctLevel: QRCode.CorrectLevel.M });
        } else {
            el.style.display = 'none';
        }
    })();
</script>
@endsection
