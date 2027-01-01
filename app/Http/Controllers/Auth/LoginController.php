<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Controllers\TwoFactorController;
use App\Providers\RouteServiceProvider;
use App\Support\TwoFactor;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers {
        login as protected passwordLogin;
    }

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = RouteServiceProvider::HOME;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    /**
     * Every sign-in starts on "All Regions" (client point 95): the region the
     * previous session picked in the header is forgotten. For an admin bound
     * to regions, "All Regions" is all of their own regions.
     */
    protected function authenticated(Request $request, $user)
    {
        Cookie::queue(Cookie::forget('region_id'));
    }

    /**
     * F83: the password first; an admin with two-step on (or every admin, when Admin users > "Two-step required" is on) is
     * not signed in yet: the 6-digit code (or setting it up) comes next, in TwoFactorController. Everyone else signs in as
     * before (passwordLogin: throttling, the system log's sign-in / refused sign-in).
     */
    public function login(Request $request)
    {
        $this->validateLogin($request);
        if ($this->hasTooManyLoginAttempts($request)) {
            $this->fireLockoutEvent($request);
            return $this->sendLockoutResponse($request);
        }
        $provider = $this->guard()->getProvider();
        $credentials = $this->credentials($request);
        $user = $provider->retrieveByCredentials($credentials);
        if ($user && $provider->validateCredentials($user, $credentials)) {
            $has = TwoFactor::enabled($user);
            if ($has || TwoFactor::required()) {
                $this->clearLoginAttempts($request);
                $request->session()->regenerate();
                $request->session()->forget(TwoFactorController::NEW_SECRET);
                $request->session()->put(TwoFactorController::PENDING, ['id' => $user->getAuthIdentifier(),
                    'remember' => $request->boolean('remember'), 'at' => time(), 'setup' => !$has, 'tries' => 0]);
                return redirect()->route($has ? 'two-factor.challenge' : 'two-factor.setup');
            }
        }
        return $this->passwordLogin($request);
    }

}
