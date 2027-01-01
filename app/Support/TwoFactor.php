<?php

namespace App\Support;

use App\Finance\Firestore;
use App\Finance\Value;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * F83 (client document point 84): two-step sign-in for the admin panel with Google Authenticator (or any TOTP app).
 *
 *  - TOTP of RFC 6238 (SHA-1, 30 s, 6 digits), the format Google Authenticator reads from an otpauth:// QR code.
 *  - users.two_factor_secret: the base32 secret, encrypted with APP_KEY; users.two_factor_confirmed_at: on since;
 *    users.two_factor_recovery_codes: 8 one-time backup codes, hashed (JSON list); users.two_factor_last_step: the last
 *    accepted time step, so a code is never accepted twice.
 *  - settings/admin_security.twoFactorRequired (Firestore): when true, every admin must set it up at the next sign-in.
 */
class TwoFactor
{
    const DIGITS = 6;
    const PERIOD = 30;
    const WINDOW = 1;            // the step before and after too (phone clock drift)
    const ISSUER = 'Spideli Admin';
    const RECOVERY_COUNT = 8;
    const SETTINGS = 'settings/admin_security';
    const B32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /* ------------------------------------------------------------- TOTP */

    public static function newSecret()
    {
        return self::base32Encode(random_bytes(20));   // 160 bits, 32 characters
    }

    public static function base32Encode($bin)
    {
        $bits = '';
        foreach (str_split($bin) as $c) {
            $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::B32[bindec(str_pad($chunk, 5, '0'))];
        }
        return $out;
    }

    public static function base32Decode($b32)
    {
        $b32 = strtoupper(preg_replace('/[\s=]/', '', (string)$b32));
        if ($b32 === '' || strspn($b32, self::B32) !== strlen($b32)) {
            return '';
        }
        $bits = '';
        foreach (str_split($b32) as $c) {
            $bits .= str_pad(decbin(strpos(self::B32, $c)), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr(bindec($byte));
            }
        }
        return $out;
    }

    /** The code of a time step (HOTP of RFC 4226 on the step). */
    public static function code($secret, $step)
    {
        $key = self::base32Decode($secret);
        $hash = hash_hmac('sha1', pack('N2', ($step >> 32) & 0xFFFFFFFF, $step & 0xFFFFFFFF), $key, true);
        $o = ord($hash[19]) & 0x0F;
        $n = ((ord($hash[$o]) & 0x7F) << 24) | (ord($hash[$o + 1]) << 16) | (ord($hash[$o + 2]) << 8) | ord($hash[$o + 3]);
        return str_pad((string)($n % (10 ** self::DIGITS)), self::DIGITS, '0', STR_PAD_LEFT);
    }

    public static function step($time = null)
    {
        return intdiv($time ?? time(), self::PERIOD);
    }

    /**
     * The time step a code belongs to (within the window and after $lastStep), or null. Spaces in the code are ignored.
     */
    public static function verify($secret, $code, $lastStep = null, $time = null)
    {
        $code = preg_replace('/\s+/', '', (string)$code);
        if (!preg_match('/^[0-9]{' . self::DIGITS . '}$/', $code) || self::base32Decode($secret) === '') {
            return null;
        }
        $now = self::step($time);
        for ($s = $now - self::WINDOW; $s <= $now + self::WINDOW; $s++) {
            if ($lastStep !== null && $s <= (int)$lastStep) {
                continue;   // that code (or an older one) was already used
            }
            if (hash_equals(self::code($secret, $s), $code)) {
                return $s;
            }
        }
        return null;
    }

    /** What the QR code holds: otpauth://totp/Spideli%20Admin:email?secret=…&issuer=Spideli%20Admin&… */
    public static function uri($secret, $email)
    {
        $label = rawurlencode(self::ISSUER) . ':' . rawurlencode((string)$email);
        return 'otpauth://totp/' . $label . '?' . http_build_query(['secret' => $secret, 'issuer' => self::ISSUER,
            'algorithm' => 'SHA1', 'digits' => self::DIGITS, 'period' => self::PERIOD], '', '&', PHP_QUERY_RFC3986);
    }

    /** The secret in groups of 4, for typing it by hand. */
    public static function grouped($secret)
    {
        return trim(chunk_split((string)$secret, 4, ' '));
    }

    /* ---------------------------------------------------- backup codes */

    /** [plain codes to show once, hashes to keep]. Codes look like "k7m2-9xq4" (no 0/o/1/l). */
    public static function newRecoveryCodes()
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789';
        $plain = [];
        while (count($plain) < self::RECOVERY_COUNT) {
            $c = '';
            for ($i = 0; $i < 8; $i++) {
                $c .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $plain[substr($c, 0, 4) . '-' . substr($c, 4)] = true;
        }
        $plain = array_keys($plain);
        return [$plain, array_map(function ($c) { return Hash::make($c); }, $plain)];
    }

    public static function normalRecovery($code)
    {
        $c = strtolower(preg_replace('/[^A-Za-z0-9]/', '', (string)$code));
        return strlen($c) === 8 ? substr($c, 0, 4) . '-' . substr($c, 4) : null;
    }

    /** The hashes without the one that matches $code, or null when none matches. */
    public static function useRecovery(array $hashes, $code)
    {
        $c = self::normalRecovery($code);
        if ($c === null) {
            return null;
        }
        foreach ($hashes as $i => $h) {
            if (is_string($h) && Hash::check($c, $h)) {
                unset($hashes[$i]);
                return array_values($hashes);
            }
        }
        return null;
    }

    /* ------------------------------------------------------ an account */

    public static function enabled($user)
    {
        return $user && !empty($user->two_factor_confirmed_at) && !empty($user->two_factor_secret);
    }

    public static function secretOf($user)
    {
        try {
            return Crypt::decryptString((string)$user->two_factor_secret);
        } catch (\Throwable $e) {
            return '';
        }
    }

    public static function recoveryOf($user)
    {
        $a = json_decode((string)$user->two_factor_recovery_codes, true);
        return is_array($a) ? $a : [];
    }

    /** Turns it on with a confirmed secret; returns the backup codes to show once. */
    public static function enable($user, $secret, $step)
    {
        [$plain, $hashes] = self::newRecoveryCodes();
        $user->forceFill([
            'two_factor_secret' => Crypt::encryptString($secret),
            'two_factor_recovery_codes' => json_encode($hashes),
            'two_factor_confirmed_at' => now(),
            'two_factor_last_step' => $step,
        ])->save();
        return $plain;
    }

    public static function disable($user)
    {
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null])->save();
    }

    public static function newRecoveryFor($user)
    {
        [$plain, $hashes] = self::newRecoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => json_encode($hashes)])->save();
        return $plain;
    }

    /**
     * Checks a code typed at sign-in: an authenticator code (kept as the last step) or a backup code (used up).
     * Returns 'code', 'recovery' or null.
     */
    public static function check($user, $input)
    {
        $step = self::verify(self::secretOf($user), $input, $user->two_factor_last_step);
        if ($step !== null) {
            $user->forceFill(['two_factor_last_step' => $step])->save();
            return 'code';
        }
        $left = self::useRecovery(self::recoveryOf($user), $input);
        if ($left !== null) {
            $user->forceFill(['two_factor_recovery_codes' => json_encode($left)])->save();
            return 'recovery';
        }
        return null;
    }

    /* ------------------------------------------ the "required" switch */

    public static function required()
    {
        try {
            $doc = app(Firestore::class)->get(self::SETTINGS);   // ['id', 'path', 'data' => the fields] or null
            return is_array($doc) && (($doc['data']['twoFactorRequired'] ?? false) === true);
        } catch (\Throwable $e) {
            Log::warning('Admin two-step setting could not be read: ' . $e->getMessage());
            return false;
        }
    }

    public static function setRequired($on, $by)
    {
        $db = app(Firestore::class);
        $db->commit([$db->write('merge', self::SETTINGS, ['twoFactorRequired' => (bool)$on, 'changedBy' => (string)$by,
            'changedAt' => Value::serverTimestamp()])]);
    }
}
