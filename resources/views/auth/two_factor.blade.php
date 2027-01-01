<!doctype html>
{{-- F83: the second step of the admin sign-in (TwoFactorController). mode "challenge": the 6-digit code of Google
     Authenticator, or a backup code. mode "setup": two-step is required for every admin and this one has not set it up:
     scan the QR code, then type a code. Styled like auth/login. --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Laravel') }}</title>
    <link href="https://fonts.googleapis.com/css?family=Nunito" rel="stylesheet">
    <link href="{{ asset('assets/plugins/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="{{ asset('images/logo-light-icon.png') }}">
    <link href="{{ asset('css/style.css') }}" rel="stylesheet">
    @php
        $tfaColor = preg_match('/^#[0-9a-fA-F]{3,8}$/', (string)($_COOKIE['admin_panel_color'] ?? '')) ? $_COOKIE['admin_panel_color'] : '#000000';
    @endphp
    <style>
        .login-register { background-color: {{ $tfaColor }}; }
        .btn-primary, .btn-primary:hover, .btn-primary:focus, .btn-primary:active { background: {{ $tfaColor }}; border: 1px solid {{ $tfaColor }}; }
        a, a:hover, a:focus { color: {{ $tfaColor }}; }
        .tfa-code { font-size: 22px; letter-spacing: 6px; text-align: center; font-family: ui-monospace, Consolas, monospace; }
        .tfa-secret { font-family: ui-monospace, Consolas, monospace; font-size: 15px; letter-spacing: 1px; word-break: break-all;
            background: #f4f5f7; border-radius: 6px; padding: 8px 10px; display: inline-block; }
        #tfaQr { display: inline-block; padding: 10px; background: #fff; border: 1px solid #e3e6ea; border-radius: 8px; }
        .tfa-steps { padding-left: 18px; color: #555; }
        .tfa-steps li { margin-bottom: 6px; }
    </style>
</head>
<body>
<section id="wrapper">
    <div class="auth-wrapper">
        <div class="auth-wrapper-left"></div>
        <div class="auth-wrapper-right">
            <div class="auth-wrapper-form">
                <div class="admin-logo mb-5">
                    <img src="{{ asset('images/logo_web.png') }}" alt="">
                </div>
                @foreach ($errors->all() as $message)
                    <div class="alert alert-danger">{{ $message }}</div>
                @endforeach

                @if ($mode === 'setup')
                    <div class="auth-header mb-3">
                        <h2 class="title text-dark mb-2">{{ trans('lang.tfa_setup_title') }}</h2>
                        <p class="text-muted mb-0">{{ trans('lang.tfa_setup_required_text') }}</p>
                    </div>
                    <ol class="tfa-steps">
                        <li>{{ trans('lang.tfa_step_install') }}</li>
                        <li>{{ trans('lang.tfa_step_scan') }}</li>
                    </ol>
                    <div class="text-center mb-2"><div id="tfaQr"></div></div>
                    <p class="text-center text-muted small mb-1">{{ trans('lang.tfa_cannot_scan') }}</p>
                    <p class="text-center mb-3"><span class="tfa-secret">{{ \App\Support\TwoFactor::grouped($secret) }}</span></p>
                    <form method="POST" action="{{ route('two-factor.setup.confirm') }}" autocomplete="off">
                        @csrf
                        <div class="form-group">
                            <label class="input-label">{{ trans('lang.tfa_step_type') }}</label>
                            <input class="form-control tfa-code" name="code" inputmode="numeric" maxlength="7" autofocus required placeholder="123456">
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg btn-block text-uppercase">{{ trans('lang.tfa_turn_on_continue') }}</button>
                    </form>
                @else
                    <div class="auth-header mb-4">
                        <h2 class="title text-dark mb-2">{{ trans('lang.tfa_title') }}</h2>
                        <p class="text-muted mb-0">{{ trans('lang.tfa_challenge_text') }}</p>
                    </div>
                    <form method="POST" action="{{ route('two-factor.verify') }}" autocomplete="off">
                        @csrf
                        <div class="form-group">
                            <label class="input-label">{{ trans('lang.tfa_code') }}</label>
                            <input class="form-control tfa-code" name="code" inputmode="numeric" maxlength="12" autofocus required placeholder="123456">
                            <small class="form-text text-muted">{{ trans('lang.tfa_backup_hint') }}</small>
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg btn-block text-uppercase">{{ trans('lang.tfa_verify') }}</button>
                    </form>
                @endif
                <p class="text-center mt-4 mb-0"><a href="{{ route('login') }}">{{ trans('lang.tfa_back_to_login') }}</a></p>
            </div>
        </div>
    </div>
</section>
@if ($mode === 'setup')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        (function () {
            var el = document.getElementById('tfaQr');
            if (typeof QRCode !== 'undefined') {
                new QRCode(el, { text: @json($uri), width: 190, height: 190, correctLevel: QRCode.CorrectLevel.M });
            } else {
                el.style.display = 'none';   // the key below still works
            }
        })();
    </script>
@endif
</body>
</html>
