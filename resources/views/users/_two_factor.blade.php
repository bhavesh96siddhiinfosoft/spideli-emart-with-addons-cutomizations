{{-- F83: "Two-step verification" on My profile (outside the profile form). --}}
@php
    $tfaOn = \App\Support\TwoFactor::enabled($user);
    $tfaLeft = $tfaOn ? count(\App\Support\TwoFactor::recoveryOf($user)) : 0;
@endphp
<div class="card-body pt-0" id="two-step">
    <fieldset>
        <legend>{{ trans('lang.tfa_title') }}</legend>
        @if (session('tfa_notice'))
            <div class="alert alert-info">{{ session('tfa_notice') }}</div>
        @endif
        @foreach ($errors->get('code') as $message)
            <div class="alert alert-danger">{{ $message }}</div>
        @endforeach
        @if (!$tfaOn)
            <p class="mb-2">{!! trans('lang.tfa_status_off') !!}</p>
            <p class="text-muted">{{ trans('lang.tfa_profile_text') }}</p>
            <a href="{{ route('two-factor.enable') }}" class="btn btn-primary"><i class="fa fa-lock"></i> {{ trans('lang.tfa_turn_on') }}</a>
        @else
            <p class="mb-1">{!! trans('lang.tfa_status_on', ['date' => \Illuminate\Support\Carbon::parse($user->two_factor_confirmed_at)->format('d M Y')]) !!}</p>
            <p class="text-muted">{{ trans('lang.tfa_codes_left', ['left' => $tfaLeft]) }}</p>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <form method="POST" action="{{ route('two-factor.recovery') }}" autocomplete="off" class="border rounded p-3 h-100">
                        @csrf
                        <h6>{{ trans('lang.tfa_new_codes') }}</h6>
                        <p class="text-muted small">{{ trans('lang.tfa_new_codes_text') }}</p>
                        <input class="form-control mb-2" name="code" maxlength="12" required placeholder="{{ trans('lang.tfa_code') }}">
                        <button type="submit" class="btn btn-default">{{ trans('lang.tfa_new_codes') }}</button>
                    </form>
                </div>
                <div class="col-md-6 mb-3">
                    <form method="POST" action="{{ route('two-factor.disable') }}" autocomplete="off" class="border rounded p-3 h-100"
                          onsubmit="return confirm({{ json_encode(trans('lang.tfa_turn_off_confirm')) }});">
                        @csrf
                        <h6>{{ trans('lang.tfa_turn_off') }}</h6>
                        <input class="form-control mb-2" type="password" name="password" required placeholder="{{ trans('lang.tfa_current_password') }}" autocomplete="current-password">
                        <input class="form-control mb-2" name="code" maxlength="12" required placeholder="{{ trans('lang.tfa_code') }}">
                        <button type="submit" class="btn btn-outline-danger">{{ trans('lang.tfa_turn_off') }}</button>
                    </form>
                </div>
            </div>
        @endif
    </fieldset>
</div>
