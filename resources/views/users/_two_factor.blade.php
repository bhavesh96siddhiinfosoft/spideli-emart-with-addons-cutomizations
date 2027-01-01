{{-- F83: "Two-step verification" on My profile (outside the profile form), in the same box as "Profile details". --}}
@php
    $tfaOn = \App\Support\TwoFactor::enabled($user);
    $tfaLeft = $tfaOn ? count(\App\Support\TwoFactor::recoveryOf($user)) : 0;
@endphp
<div class="card-body pt-0" id="two-step">
    <div class="row vendor_payout_create">
        <div class="vendor_payout_create-inner">
            <fieldset>
                <legend>{{ trans('lang.tfa_title') }}</legend>
                @if (session('tfa_notice'))
                    <div class="alert alert-info">{{ session('tfa_notice') }}</div>
                @endif
                @foreach ($errors->get('code') as $message)
                    <div class="alert alert-danger">{{ $message }}</div>
                @endforeach
                <div class="form-group row width-100 mb-2">
                    <label class="col-3 control-label">{{ trans('lang.tfa_status') }}</label>
                    <div class="col-9">
                        @if ($tfaOn)
                            <span class="badge badge-success p-2">{{ trans('lang.tfa_on') }}</span>
                            <span class="text-muted ml-2">{{ trans('lang.tfa_since', ['date' => \Illuminate\Support\Carbon::parse($user->two_factor_confirmed_at)->format('d M Y')]) }} · {{ trans('lang.tfa_codes_left', ['left' => $tfaLeft]) }}</span>
                        @else
                            <span class="badge badge-secondary p-2">{{ trans('lang.tfa_off') }}</span>
                        @endif
                    </div>
                </div>
                @if (!$tfaOn)
                    <div class="form-group row width-100">
                        <div class="col-12">
                            <p class="text-muted mb-3">{{ trans('lang.tfa_profile_text') }}</p>
                            <a href="{{ route('two-factor.enable') }}" class="btn btn-primary"><i class="fa fa-lock"></i> {{ trans('lang.tfa_turn_on') }}</a>
                        </div>
                    </div>
                @else
                    <div class="form-group row width-100">
                        <div class="col-12 mb-3">
                            <form method="POST" action="{{ route('two-factor.recovery') }}" autocomplete="off" class="border rounded p-3 h-100">
                                @csrf
                                <h6 class="mb-1">{{ trans('lang.tfa_new_codes') }}</h6>
                                <p class="text-muted small mb-2">{{ trans('lang.tfa_new_codes_text') }}</p>
                                <input class="form-control mb-2" name="code" maxlength="12" required placeholder="{{ trans('lang.tfa_code') }}">
                                <button type="submit" class="btn btn-default">{{ trans('lang.tfa_new_codes') }}</button>
                            </form>
                        </div>
                        <div class="col-12 mb-3">
                            <form method="POST" action="{{ route('two-factor.disable') }}" autocomplete="off" class="border rounded p-3 h-100"
                                  onsubmit="return confirm({{ json_encode(trans('lang.tfa_turn_off_confirm')) }});">
                                @csrf
                                <h6 class="mb-1">{{ trans('lang.tfa_turn_off') }}</h6>
                                <p class="text-muted small mb-2">{{ trans('lang.tfa_turn_off_text') }}</p>
                                <input class="form-control mb-2" type="password" name="password" required placeholder="{{ trans('lang.tfa_current_password') }}" autocomplete="current-password">
                                <input class="form-control mb-2" name="code" maxlength="12" required placeholder="{{ trans('lang.tfa_code') }}">
                                <button type="submit" class="btn btn-outline-danger">{{ trans('lang.tfa_turn_off') }}</button>
                            </form>
                        </div>
                    </div>
                @endif
            </fieldset>
        </div>
    </div>
</div>
