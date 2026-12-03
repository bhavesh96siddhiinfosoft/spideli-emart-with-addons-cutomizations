<?php

namespace App\Finance;

use Illuminate\Contracts\Support\Htmlable;

/**
 * F33: a person's name on a Finance page. Printed with {{ }} it carries its
 * badge (green = verified, grey = not verified, black with a cross = deleted
 * account); in a text (concatenation, implode, option) it is only the name.
 */
class Person implements Htmlable
{
    public const VERIFIED = 'verified';
    public const UNVERIFIED = 'unverified';
    public const DELETED = 'deleted';

    private $name;
    private $state;

    public function __construct($name, $state)
    {
        $this->name = (string)$name;
        $this->state = $state;
    }

    public function __toString()
    {
        return $this->state === self::DELETED ? ($this->name === '' ? trans('lang.deleted_account') : $this->name . ' (' . trans('lang.deleted_account') . ')') : $this->name;
    }

    public function toHtml()
    {
        return e($this->state === self::DELETED && $this->name === '' ? trans('lang.deleted_account') : $this->name) . self::badge($this->state);
    }

    public function state()
    {
        return $this->state;
    }

    /**
     * On the Finance pages an account is verified by the Finance identity
     * check, whatever its role (as the Finance customers list since #111).
     */
    public static function stateOf(array $user = null)
    {
        if ($user === null || !empty($user['isDeleted'])) {
            return self::DELETED;
        }
        $level = strtolower(trim((string)($user['kycLevel'] ?? '')));
        return ($user['kycStatus'] ?? '') === 'approved' || ($level !== '' && $level !== 'none') ? self::VERIFIED : self::UNVERIFIED;
    }

    public static function badge($state)
    {
        $badges = [
            self::VERIFIED => ['mdi-verified spideli-verified-badge', trans('lang.verified')],
            self::UNVERIFIED => ['mdi-verified spideli-unverified-badge', trans('lang.not_verified')],
            self::DELETED => ['mdi-close-circle spideli-deleted-badge', trans('lang.deleted_account')],
        ];
        if (!isset($badges[$state])) {
            return '';
        }
        [$class, $title] = $badges[$state];
        return ' <i class="mdi ' . $class . '" role="img" aria-label="' . e($title) . '" title="' . e($title) . '"></i>';
    }

    /** Never an account: an id of the demo data, or something that is not an id. */
    private static function isAccountId($uid)
    {
        return is_string($uid) && preg_match('/^[A-Za-z0-9_-]{4,128}$/', $uid) && stripos($uid, 'demo') !== 0;
    }

    /**
     * uid => Person, for a Finance page. $saved: uid => the name kept in the
     * record, shown when the account is gone. $format: user data, uid => name.
     * An account is "deleted" only when Firestore answers that it does not
     * exist (a read that fails throws, as before).
     */
    public static function names(Firestore $db, array $uids, array $saved = [], callable $format = null)
    {
        $uids = array_values(array_unique(array_filter($uids, function ($u) { return is_string($u) && $u !== '' && strpos($u, '/') === false; })));
        $out = [];
        if (!$uids) {
            return $out;
        }
        $format = $format ?: function (array $d, $uid) {
            return trim(($d['firstName'] ?? '') . ' ' . ($d['lastName'] ?? '')) ?: ($d['email'] ?? $uid);
        };
        $found = [];
        foreach ($db->getMany(array_map(function ($u) { return 'users/' . $u; }, $uids)) as $doc) {
            if ($doc) {
                $found[$doc['id']] = $doc['data'];
            }
        }
        foreach ($uids as $uid) {
            if (isset($found[$uid])) {
                $out[$uid] = new self($format($found[$uid], $uid), self::stateOf($found[$uid]));
            } elseif (self::isAccountId($uid)) {
                $out[$uid] = new self($saved[$uid] ?? '', self::DELETED);
            }
        }
        return $out;
    }
}
