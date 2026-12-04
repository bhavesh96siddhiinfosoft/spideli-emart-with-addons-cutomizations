{{-- F39: whether the account's e-mail is verified (Firebase), and "Mark as verified". $uid, $markRoute --}}
@php
    $ev = \App\Http\Controllers\EmailVerificationController::status($uid);
    $evText = [
        'verified' => __('Verified'),
        'required' => __('Not verified yet: this person cannot sign in until they click the link in the e-mail.'),
        'not_required' => __('Not verified (not required: created before the check, or not by e-mail).'),
        'no_account' => __('No sign-in account.'),
        'unknown' => __('Could not be checked now.'),
    ][$ev['state']];
    $evClass = ['verified' => 'text-success', 'required' => 'text-danger', 'not_required' => 'text-muted', 'no_account' => 'text-muted', 'unknown' => 'text-muted'][$ev['state']];
@endphp
<div class="form-group row width-50" id="spideli_email_verification" data-state="{{ $ev['state'] }}">
    <label class="col-3 control-label">{{ __('E-mail verification') }}</label>
    <div class="col-7">
        <span class="form-control-plaintext {{ $evClass }}">@if ($ev['state'] === 'verified')<i class="mdi mdi-check-circle"></i> @endif{{ $evText }}</span>
        @if (session('email_verification_success'))<div class="text-success small">{{ session('email_verification_success') }}</div>@endif
        @if (session('email_verification_error'))<div class="text-danger small">{{ session('email_verification_error') }}</div>@endif
        @if ($ev['canMark'])
            <form method="POST" action="{{ route($markRoute, $uid) }}" class="mt-1" onsubmit="return confirm('{{ __('Mark this e-mail as verified? Only when you are sure the address belongs to this person.') }}')">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-primary">{{ __('Mark as verified') }}</button>
            </form>
        @endif
    </div>
</div>
