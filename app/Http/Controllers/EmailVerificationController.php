<?php

namespace App\Http\Controllers;

use App\Finance\AuthAccounts;
use App\Finance\Firestore;

/**
 * F39 (client, 4 Dec 2026): an account created by e-mail (website, store panel, provider panel, customer app) cannot
 * sign in until its e-mail is verified, when Settings > Document verification asks for it. Firebase sends the e-mail
 * and keeps whether it is verified. The admin sees it on the customer, store and provider pages, and can mark it
 * verified for a person who cannot receive the e-mail.
 */
class EmailVerificationController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * What the customer / store / provider page shows. ['state' => verified | required | not_required | no_account | unknown,
     * 'email' => string, 'canMark' => bool].
     */
    public static function status($uid)
    {
        $db = app(Firestore::class);
        $auth = (new AuthAccounts($db))->lookup($uid);
        if ($auth === null) {
            return ['state' => 'unknown', 'email' => '', 'canMark' => false];
        }
        if ($auth === 'missing') {
            return ['state' => 'no_account', 'email' => '', 'canMark' => false];
        }
        if (!empty($auth['emailVerified'])) {
            return ['state' => 'verified', 'email' => $auth['email'], 'canMark' => false];
        }
        try {
            $doc = $db->get('users/' . $uid);
        } catch (\Throwable $e) {
            $doc = null;
        }
        $required = $doc && (($doc['data']['emailVerificationRequired'] ?? false) === true);
        return ['state' => $required ? 'required' : 'not_required', 'email' => $auth['email'], 'canMark' => $auth['email'] !== ''];
    }

    public function markVerified($id)
    {
        abort_unless(is_string($id) && preg_match('/^[A-Za-z0-9_-]{4,128}$/', $id), 404);
        try {
            $r = (new AuthAccounts(app(Firestore::class)))->setEmailVerified($id);
            if ($r === 'missing') {
                return back()->with('email_verification_error', __('This person has no sign-in account.'));
            }
        } catch (\Throwable $e) {
            report($e);
            return back()->with('email_verification_error', __('Firebase did not accept the change. Try again.'));
        }
        return back()->with('email_verification_success', __('The e-mail is marked as verified: this person can sign in.'));
    }
}
