<?php

namespace App\Finance;

use Google\Client as Google_Client;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * A customer's Firebase Authentication account, read with the panel's
 * service account (Identity Toolkit accounts:lookup): whether sign-in is
 * disabled, the two-step (second factor) enrolments, the sign-in methods
 * and the last sign-in (spec 6.3); and turning sign-in off / on or deleting
 * the sign-in account when an admin suspends or deletes a customer.
 */
class AuthAccounts
{
    private $db;

    public function __construct(Firestore $db)
    {
        $this->db = $db;
    }

    /**
     * ['disabled' => bool, 'twoStep' => [['kind', 'hint', 'enrolledAt']], 'providers' => [...],
     *  'lastSignIn' => DateTimeImmutable|null, 'created' => DateTimeImmutable|null],
     * 'missing' when there is no sign-in account, or null when Firebase could not be asked.
     */
    public function lookup($uid)
    {
        try {
            $res = Http::withToken($this->token())->timeout(15)->post(
                'https://identitytoolkit.googleapis.com/v1/projects/' . $this->db->projectId() . '/accounts:lookup',
                ['localId' => [(string)$uid]]
            );
            if (!$res->successful()) {
                return null;
            }
            $u = $res->json('users.0');
            if (!is_array($u)) {
                return 'missing';
            }
            $twoStep = [];
            foreach ((array)($u['mfaInfo'] ?? []) as $f) {
                $twoStep[] = [
                    'kind' => isset($f['phoneInfo']) ? 'sms' : (isset($f['totpInfo']) ? 'app' : 'other'),
                    'hint' => isset($f['phoneInfo']) ? self::maskPhone((string)$f['phoneInfo']) : (string)($f['displayName'] ?? ''),
                    'enrolledAt' => self::time($f['enrolledAt'] ?? null),
                ];
            }
            return [
                'disabled' => ($u['disabled'] ?? false) === true,
                'twoStep' => $twoStep,
                'providers' => array_values(array_unique(array_map(function ($p) { return (string)($p['providerId'] ?? ''); }, (array)($u['providerUserInfo'] ?? [])))),
                'lastSignIn' => self::millis($u['lastLoginAt'] ?? null),
                'created' => self::millis($u['createdAt'] ?? null),
                'email' => (string)($u['email'] ?? ''),                       // F39
                'emailVerified' => ($u['emailVerified'] ?? false) === true,   // F39
            ];
        } catch (\Throwable $e) {
            report($e);
            return null;
        }
    }

    /**
     * Turns a customer's sign-in off or on (Identity Toolkit accounts:update
     * disableUser). A disabled account cannot sign in, and its sessions end
     * when their token next refreshes (within the hour). Returns true, or
     * 'missing' when there is no sign-in account; throws when Firebase refuses.
     */
    public function setDisabled($uid, $disabled)
    {
        return $this->admin('accounts:update', ['localId' => (string)$uid, 'disableUser' => (bool)$disabled]);
    }

    /**
     * Removes every second factor of a customer's two-step verification (a
     * lost phone), as the Admin SDK does: accounts:update with an EMPTY mfa
     * object. The customer signs in with their password / Google / phone
     * alone and can turn two-step on again in the app. True, or 'missing'.
     */
    public function resetTwoStep($uid)
    {
        return $this->admin('accounts:update', ['localId' => (string)$uid, 'mfa' => new \stdClass()]);
    }

    /**
     * F39: marks the account's e-mail as verified (accounts:update emailVerified), for a person who cannot receive
     * Firebase's e-mail (support case). True, or 'missing'.
     */
    public function setEmailVerified($uid)
    {
        return $this->admin('accounts:update', ['localId' => (string)$uid, 'emailVerified' => true]);
    }

    /**
     * Real Estate: creates an e-mail / password sign-in account (as the Admin SDK's createUser: projects/{id}/accounts
     * with the service account). Returns the new uid; 'exists' when the e-mail is already used; throws when Firebase
     * refuses for another reason.
     */
    public function create($email, $password, $displayName = '')
    {
        $res = Http::withToken($this->token())->timeout(15)->post(
            'https://identitytoolkit.googleapis.com/v1/projects/' . $this->db->projectId() . '/accounts',
            array_filter(['email' => (string)$email, 'password' => (string)$password, 'displayName' => (string)$displayName], 'strlen'));
        if ($res->successful() && is_string($res->json('localId')) && $res->json('localId') !== '') {
            return $res->json('localId');
        }
        if (strpos((string)$res->json('error.message'), 'EMAIL_EXISTS') !== false) {
            return 'exists';
        }
        throw new \RuntimeException('Firebase Authentication refused accounts (' . $res->status() . ' ' . $res->json('error.message') . ')');
    }

    /** Deletes a customer's sign-in account (accounts:delete). True, or 'missing'. */
    public function delete($uid)
    {
        return $this->admin('accounts:delete', ['localId' => (string)$uid]);
    }

    private function admin($method, array $body)
    {
        $res = Http::withToken($this->token())->timeout(15)->post(
            'https://identitytoolkit.googleapis.com/v1/projects/' . $this->db->projectId() . '/' . $method, $body);
        if ($res->successful()) {
            return true;
        }
        if (strpos((string)$res->json('error.message'), 'USER_NOT_FOUND') !== false) {
            return 'missing';
        }
        throw new \RuntimeException('Firebase Authentication refused ' . $method . ' (' . $res->status() . ' ' . $res->json('error.message') . ')');
    }

    private function token()
    {
        return Cache::remember('finance_auth_token', 3000, function () {
            $client = new Google_Client();
            $client->setAuthConfig(storage_path('app/firebase/credentials.json'));
            $client->addScope('https://www.googleapis.com/auth/cloud-platform');
            return $client->fetchAccessTokenWithAssertion()['access_token'] ?? '';
        });
    }

    /** +237652365869 -> ••• 69 */
    private static function maskPhone($phone)
    {
        $digits = preg_replace('/\D+/', '', $phone);
        return '••• ' . substr($digits, -2);
    }

    private static function millis($v)
    {
        return is_numeric($v) ? (new \DateTimeImmutable('@' . intdiv((int)$v, 1000))) : null;
    }

    private static function time($v)
    {
        try {
            return $v ? new \DateTimeImmutable((string)$v) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
