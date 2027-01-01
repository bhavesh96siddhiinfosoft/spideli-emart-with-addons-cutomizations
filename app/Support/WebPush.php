<?php

namespace App\Support;

use App\Finance\Fcm;
use App\Finance\Firestore;
use App\Finance\Value;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * F83 (client document point 84): browser notifications (Firebase Cloud Messaging web push) of the admin, Store and
 * Provider panels.
 *
 *  - settings/notification_setting.webPushEnabled / webPushVapidKey (admin > Settings > Global > Notification settings):
 *    switched on, with the PUBLIC web push key of the Firebase project (Cloud Messaging > Web Push certificates).
 *  - web_push_tokens/{sha256(token)}: one browser that accepted notifications: {token, panel: admin|store|provider,
 *    userId (the admin's users.id, or the store / provider account's uid), vendorId (store panel), browser, createdAt,
 *    lastSeenAt}. A token FCM says is gone (UNREGISTERED / INVALID_ARGUMENT) is deleted at the next send.
 *  - Data-only messages {title, body, url, tag}: each panel's service worker (spideli-push-sw.js) shows them and opens
 *    the url on click; the same tag replaces the previous notice of the same thing.
 */
class WebPush
{
    const TOKENS = 'web_push_tokens';
    const PANELS = ['admin', 'store', 'provider'];

    /** Read on every admin page: kept 5 minutes (a change in Global settings shows within 5 minutes). */
    public static function settings($fresh = false)
    {
        if ($fresh) {
            Cache::forget('webpush_settings');
        }
        return Cache::remember('webpush_settings', 300, function () {
            try {
                $doc = app(Firestore::class)->get('settings/notification_setting');
                $d = is_array($doc) ? (array)($doc['data'] ?? []) : [];
            } catch (\Throwable $e) {
                $d = [];
            }
            $key = (string)($d['webPushVapidKey'] ?? '');
            return ['enabled' => ($d['webPushEnabled'] ?? false) === true && self::validKey($key), 'vapidKey' => $key];
        });
    }

    public static function validKey($key)
    {
        return (bool)preg_match('/^B[A-Za-z0-9_-]{80,100}$/', (string)$key);
    }

    public static function validToken($token)
    {
        return is_string($token) && strlen($token) >= 100 && strlen($token) <= 4096 && preg_match('/^[A-Za-z0-9_:\-.]+$/', $token);
    }

    /**
     * One record per panel AND browser token: in one browser, Firebase gives the same token to every panel of the domain
     * (spideli.com/admin, /store_panel, /provider_panel), so a store sign-up must not replace the admin's record.
     */
    public static function id($token, $panel = 'admin')
    {
        return hash('sha256', $panel . '|' . (string)$token);
    }

    /** The first admin records (before the Store / Provider panels) were keyed on the token alone. */
    public static function legacyId($token)
    {
        return hash('sha256', (string)$token);
    }

    /** Keeps (or refreshes) one browser of an account. */
    public static function save($token, $panel, $userId, array $extra = [])
    {
        if (!self::validToken($token) || !in_array($panel, self::PANELS, true) || (string)$userId === '') {
            return false;
        }
        $db = app(Firestore::class);
        $path = self::TOKENS . '/' . self::id($token, $panel);
        $now = Value::serverTimestamp();
        $old = $db->get($path);
        $data = array_merge(['token' => $token, 'panel' => $panel, 'userId' => (string)$userId, 'lastSeenAt' => $now], $extra);
        if (!$old) {
            $data['createdAt'] = $now;
        }
        $writes = [$db->write('merge', $path, $data)];
        if ($panel === 'admin') {
            $legacy = self::TOKENS . '/' . self::legacyId($token);
            if ($legacy !== $path && $db->get($legacy)) {
                $writes[] = $db->write('delete', $legacy, []);   // moved to the new key
            }
        }
        $db->commit($writes);
        return true;
    }

    public static function forget($token, $panel = 'admin')
    {
        if (!self::validToken($token)) {
            return;
        }
        $db = app(Firestore::class);
        $writes = [$db->write('delete', self::TOKENS . '/' . self::id($token, $panel), [])];
        if ($panel === 'admin') {
            $writes[] = $db->write('delete', self::TOKENS . '/' . self::legacyId($token), []);
        }
        $db->commit($writes);
    }

    /** The browsers of some accounts of one panel: [['id', 'token', 'userId', …]]. */
    public static function tokensOf($panel, array $userIds)
    {
        $userIds = array_values(array_unique(array_filter(array_map('strval', $userIds), 'strlen')));
        if (!$userIds) {
            return [];
        }
        $db = app(Firestore::class);
        $out = [];
        foreach (array_chunk($userIds, 30) as $chunk) {   // Firestore "in" takes 30 values at most
            foreach ($db->query(self::TOKENS, [['panel', '==', $panel], ['userId', 'in', $chunk]]) as $doc) {
                $d = (array)($doc['data'] ?? []);
                if (self::validToken($d['token'] ?? null)) {
                    $out[] = ['id' => (string)$doc['id'], 'token' => $d['token'], 'userId' => (string)($d['userId'] ?? '')];
                }
            }
        }
        return $out;
    }

    /**
     * Sends one notice to browsers; removes the ones FCM says no longer exist. Returns the number delivered to FCM.
     * $note: ['title', 'body', 'url' (absolute https), 'tag'].
     */
    public static function send(array $tokens, array $note)
    {
        if (!$tokens) {
            return 0;
        }
        $fcm = new Fcm(self::projectId());
        $db = app(Firestore::class);
        $data = [
            'title' => mb_substr((string)($note['title'] ?? 'Spideli'), 0, 120),
            'body' => mb_substr((string)($note['body'] ?? ''), 0, 240),
            'url' => (string)($note['url'] ?? ''),
            'tag' => mb_substr((string)($note['tag'] ?? ''), 0, 120),
        ];
        $sent = 0;
        $gone = [];
        foreach ($tokens as $t) {
            $r = $fcm->send(['token' => $t['token'], 'webpush' => ['headers' => ['TTL' => '86400', 'Urgency' => 'high'], 'data' => $data]]);
            if (!empty($r['ok'])) {
                $sent++;
            } elseif (in_array($r['errorCode'] ?? '', ['UNREGISTERED', 'INVALID_ARGUMENT'], true) || ($r['http'] ?? 0) === 404) {
                $gone[] = $db->write('delete', self::TOKENS . '/' . $t['id'], []);
            } else {
                Log::warning('Web push not sent', ['http' => $r['http'] ?? null, 'status' => $r['status'] ?? null, 'code' => $r['errorCode'] ?? null]);
            }
        }
        if ($gone) {
            try {
                $db->commit($gone);
            } catch (\Throwable $e) {
                Log::warning('Web push: dead tokens not removed: ' . $e->getMessage());
            }
        }
        return $sent;
    }

    public static function projectId()
    {
        return app(Firestore::class)->projectId();
    }
}
