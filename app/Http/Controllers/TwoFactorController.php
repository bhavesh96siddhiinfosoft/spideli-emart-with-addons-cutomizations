<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Providers\RouteServiceProvider;
use App\Support\ActivityLog;
use App\Support\TwoFactor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * F83 (client document point 84): two-step sign-in of the admin panel with Google Authenticator.
 *
 * Sign-in: LoginController checks the password; an admin with two-step on (or everyone, when it is required) is NOT signed
 * in yet: the session keeps `two_factor_pending` {id, remember, at, setup} for 10 minutes and the admin types the
 * 6-digit code (or a backup code) here. Only then Auth::login() runs (so the system log's "signed in" comes after the
 * code). 5 wrong codes a minute are refused; 10 wrong codes end the attempt.
 * Profile: turn on (QR code + a code to confirm), new backup codes, turn off (password + code; not while required).
 * Admin users: reset someone's two-step (lost phone), and "required for every admin" (settings/admin_security).
 */
class TwoFactorController extends Controller
{
    const PENDING = 'two_factor_pending';
    const NEW_SECRET = 'two_factor_new_secret';
    const CODES = 'two_factor_codes';
    const PENDING_TTL = 600;
    const MAX_TRIES = 10;

    /* ============================================================ sign-in */

    protected function pending(Request $request)
    {
        $p = $request->session()->get(self::PENDING);
        if (!is_array($p) || time() - (int)($p['at'] ?? 0) > self::PENDING_TTL) {
            $request->session()->forget(self::PENDING);
            return null;
        }
        return $p;
    }

    protected function backToLogin(Request $request, $message)
    {
        $request->session()->forget(self::PENDING);
        return redirect()->route('login')->withErrors(['email' => $message]);
    }

    protected function signIn(Request $request, User $user, array $p)
    {
        $request->session()->forget([self::PENDING, self::NEW_SECRET]);
        Auth::login($user, !empty($p['remember']));
        $request->session()->regenerate();
        Cookie::queue(Cookie::forget('region_id'));   // as LoginController::authenticated (client point 95)
    }

    protected function limiterKey(array $p, Request $request)
    {
        return 'two-factor:' . $p['id'] . '|' . $request->ip();
    }

    /** The code page. */
    public function challenge(Request $request)
    {
        $p = $this->pending($request);
        if (!$p || !empty($p['setup'])) {
            return $p ? redirect()->route('two-factor.setup') : redirect()->route('login');
        }
        return view('auth.two_factor', ['mode' => 'challenge']);
    }

    public function verify(Request $request)
    {
        $p = $this->pending($request);
        if (!$p || !empty($p['setup'])) {
            return $this->backToLogin($request, trans('lang.tfa_expired'));
        }
        $user = User::find($p['id']);
        if (!$user || !TwoFactor::enabled($user)) {
            return $this->backToLogin($request, trans('lang.tfa_expired'));
        }
        $key = $this->limiterKey($p, $request);
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['code' => trans('lang.tfa_too_many', ['seconds' => RateLimiter::availableIn($key)])]);
        }
        $via = TwoFactor::check($user, (string)$request->input('code', ''));
        if ($via === null) {
            RateLimiter::hit($key, 60);
            $p['tries'] = (int)($p['tries'] ?? 0) + 1;
            ActivityLog::record('sign_in_failed', ['page' => '/two-factor', 'email' => $user->email, 'fields' => ['step' => 'two-step code']], $user);
            if ($p['tries'] >= self::MAX_TRIES) {
                return $this->backToLogin($request, trans('lang.tfa_start_again'));
            }
            $request->session()->put(self::PENDING, $p);
            return back()->withErrors(['code' => trans('lang.tfa_wrong_code')]);
        }
        RateLimiter::clear($key);
        $this->signIn($request, $user, $p);
        if ($via === 'recovery') {   // a backup code: show how many are left, where new ones are made
            return redirect()->route('users.profile')->with('tfa_notice', trans('lang.tfa_recovery_used', ['left' => count(TwoFactor::recoveryOf($user))]));
        }
        return redirect()->intended(RouteServiceProvider::HOME);
    }

    /** Required for every admin and not set up yet: set it up now, before entering the panel. */
    public function setup(Request $request)
    {
        $p = $this->pending($request);
        if (!$p || empty($p['setup'])) {
            return $p ? redirect()->route('two-factor.challenge') : redirect()->route('login');
        }
        $user = User::find($p['id']);
        if (!$user) {
            return $this->backToLogin($request, trans('lang.tfa_expired'));
        }
        $secret = $this->newSecret($request);
        return view('auth.two_factor', ['mode' => 'setup', 'secret' => $secret, 'uri' => TwoFactor::uri($secret, $user->email)]);
    }

    public function setupConfirm(Request $request)
    {
        $p = $this->pending($request);
        $secret = (string)$request->session()->get(self::NEW_SECRET, '');
        if (!$p || empty($p['setup']) || $secret === '') {
            return $this->backToLogin($request, trans('lang.tfa_expired'));
        }
        $user = User::find($p['id']);
        $key = $this->limiterKey($p, $request);
        if (!$user || RateLimiter::tooManyAttempts($key, 5)) {
            return $user ? back()->withErrors(['code' => trans('lang.tfa_too_many', ['seconds' => RateLimiter::availableIn($key)])])
                : $this->backToLogin($request, trans('lang.tfa_expired'));
        }
        $step = TwoFactor::verify($secret, (string)$request->input('code', ''));
        if ($step === null) {
            RateLimiter::hit($key, 60);
            return back()->withErrors(['code' => trans('lang.tfa_wrong_code')]);
        }
        RateLimiter::clear($key);
        $codes = TwoFactor::enable($user, $secret, $step);
        ActivityLog::record('update', ['collection' => 'users', 'doc_id' => (string)$user->id, 'page' => '/two-factor/setup',
            'fields' => ['two_step' => 'turned on at sign-in']], $user);
        $this->signIn($request, $user, $p);
        return redirect()->route('two-factor.codes')->with(self::CODES, $codes);
    }

    protected function newSecret(Request $request)
    {
        $secret = (string)$request->session()->get(self::NEW_SECRET, '');
        if ($secret === '') {
            $secret = TwoFactor::newSecret();
            $request->session()->put(self::NEW_SECRET, $secret);
        }
        return $secret;
    }

    /* ======================================================== my profile */

    public function enable(Request $request)
    {
        $user = Auth::user();
        if (TwoFactor::enabled($user)) {
            return redirect()->route('users.profile');
        }
        $secret = $this->newSecret($request);
        return view('users.two_factor_enable', ['secret' => $secret, 'uri' => TwoFactor::uri($secret, $user->email)]);
    }

    public function enableConfirm(Request $request)
    {
        $user = Auth::user();
        $secret = (string)$request->session()->get(self::NEW_SECRET, '');
        if (TwoFactor::enabled($user) || $secret === '') {
            return redirect()->route('users.profile');
        }
        $key = 'two-factor-profile:' . $user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['code' => trans('lang.tfa_too_many', ['seconds' => RateLimiter::availableIn($key)])]);
        }
        $step = TwoFactor::verify($secret, (string)$request->input('code', ''));
        if ($step === null) {
            RateLimiter::hit($key, 60);
            return back()->withErrors(['code' => trans('lang.tfa_wrong_code')]);
        }
        RateLimiter::clear($key);
        $request->session()->forget(self::NEW_SECRET);
        $codes = TwoFactor::enable($user, $secret, $step);
        ActivityLog::record('update', ['collection' => 'users', 'doc_id' => (string)$user->id, 'page' => '/two-factor/enable', 'fields' => ['two_step' => 'turned on']]);
        return redirect()->route('two-factor.codes')->with(self::CODES, $codes);
    }

    /** A code (authenticator or backup) of the signed-in admin, for the profile's changes. */
    protected function codeOk(Request $request, User $user)
    {
        $key = 'two-factor-profile:' . $user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return trans('lang.tfa_too_many', ['seconds' => RateLimiter::availableIn($key)]);
        }
        if (TwoFactor::check($user, (string)$request->input('code', '')) === null) {
            RateLimiter::hit($key, 60);
            return trans('lang.tfa_wrong_code');
        }
        RateLimiter::clear($key);
        return true;
    }

    public function disable(Request $request)
    {
        $user = Auth::user();
        if (!TwoFactor::enabled($user)) {
            return redirect()->route('users.profile');
        }
        if (TwoFactor::required()) {
            return back()->withErrors(['code' => trans('lang.tfa_cannot_turn_off')]);
        }
        if (!Hash::check((string)$request->input('password', ''), $user->password)) {
            return back()->withErrors(['code' => trans('lang.tfa_wrong_password')]);
        }
        $ok = $this->codeOk($request, $user);
        if ($ok !== true) {
            return back()->withErrors(['code' => $ok]);
        }
        TwoFactor::disable($user);
        ActivityLog::record('update', ['collection' => 'users', 'doc_id' => (string)$user->id, 'page' => '/two-factor/disable', 'fields' => ['two_step' => 'turned off']]);
        return redirect()->route('users.profile')->with('tfa_notice', trans('lang.tfa_turned_off'));
    }

    public function newCodes(Request $request)
    {
        $user = Auth::user();
        if (!TwoFactor::enabled($user)) {
            return redirect()->route('users.profile');
        }
        $ok = $this->codeOk($request, $user);
        if ($ok !== true) {
            return back()->withErrors(['code' => $ok]);
        }
        $codes = TwoFactor::newRecoveryFor($user);
        ActivityLog::record('update', ['collection' => 'users', 'doc_id' => (string)$user->id, 'page' => '/two-factor/recovery-codes', 'fields' => ['two_step' => 'new backup codes']]);
        return redirect()->route('two-factor.codes')->with(self::CODES, $codes);
    }

    /** The backup codes, shown once right after they are made. */
    public function codes(Request $request)
    {
        $codes = $request->session()->get(self::CODES);
        if (!is_array($codes) || !$codes) {
            return redirect()->route('users.profile');
        }
        return view('users.two_factor_codes', ['codes' => $codes]);
    }

    /* ======================================================= admin users */

    public function reset(Request $request, $id)
    {
        $target = User::find($id);
        if (!$target) {
            abort(404);
        }
        TwoFactor::disable($target);
        ActivityLog::record('update', ['collection' => 'users', 'doc_id' => (string)$target->id, 'page' => '/admin-users',
            'fields' => ['two_step' => 'reset for ' . $target->email]]);
        return redirect()->route('admin.users')->with('tfa_notice', trans('lang.tfa_reset_done', ['name' => $target->name]));
    }

    public function required(Request $request)
    {
        $on = $request->boolean('required');
        if ($on && !TwoFactor::enabled(Auth::user())) {
            return redirect()->route('admin.users')->withErrors(['required' => trans('lang.tfa_required_self_first')]);
        }
        try {
            TwoFactor::setRequired($on, (string)Auth::user()->email);
        } catch (\Throwable $e) {
            return redirect()->route('admin.users')->withErrors(['required' => trans('lang.tfa_not_saved')]);
        }
        ActivityLog::record('update', ['collection' => 'settings', 'doc_id' => 'admin_security', 'doc_path' => TwoFactor::SETTINGS,
            'page' => '/admin-users', 'fields' => ['twoFactorRequired' => $on]]);
        return redirect()->route('admin.users')->with('tfa_notice', trans($on ? 'lang.tfa_required_on' : 'lang.tfa_required_off'));
    }
}
