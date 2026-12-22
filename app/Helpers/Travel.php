<?php

namespace App\Helpers;

use App\Finance\Firestore;
use App\Finance\Value;

/**
 * Spideli Travel (second client document, TR1-TR10; client's answers 22 Dec and the user's decisions T1-T18 in the admin's
 * docs/TRAVEL-PLAN.md): travel tickets sold by transport companies. The companies work in the Store panel (as the Real Estate
 * agencies); the admin approves them and sets Spideli's commission; travellers book on spideli.com and in the app.
 *
 *   tr_companies/{id}     name, legalName, registrationNumber, licenceNumber, description, logo, email, phone {countryCode,
 *                         phoneNumber}, address, city, sectionId, regionId, isActive, authorId (its Store panel login, users/{uid}
 *                         role "transport_company", companyId), verification {status, reason, at, by}, isDocumentVerify,
 *                         documents {key: {name, url, status, reason}}, adminCommission {type, commission} (its own rate, T9),
 *                         rebookingFee / rescheduleFee {type, value} and validityDays (set by the company, T13)
 *   tr_routes/{id}        companyId, sectionId, regionId, currency, from {city, place}, to {city, place}, durationMin,
 *                         classes [{key, name, price, seats}] (T16), times [{time "HH:MM", days ["mon".."sun"]}] (T5), active
 *   tr_departures/{routeId}_{Ymd}_{Hi}   made by generate() for the next days: the route's names and classes copied, departAt
 *                         (UTC), date, time, booked {classKey: n}, nextNumber (T16: each passenger the next number), status
 *                         scheduled | cancelled | departed
 *   tr_bookings/{id}      (website / Store panel) code, departureId, routeId, companyId, customerId, passengers [{name, phone,
 *                         class, number}], amount, currency, commission, companyShare, channel app | website | counter, status
 *                         booked | boarded | open | expired | refunded, validUntil, boardedAt, history [{from, to, fee, at}]
 *   tr_settings/{regionId} commission {type, commission}, companyDocuments [{key, name, required}], departuresAheadDays,
 *                         validityDays (a new company's default), minWithdrawal, timezone (the times' zone; default: the country's)
 *   tr_withdrawals/{trw_…} the companies' withdrawal requests (App\Helpers\TravelWithdrawal, the Real Estate rules)
 */
class Travel
{
    const FLAG = 'travel-service';
    const SERVICE_NAME = 'Travel Service';
    const ID = '/^[A-Za-z0-9_-]{1,128}$/';
    const COMPANIES = 'tr_companies';
    const ROUTES = 'tr_routes';
    const DEPARTURES = 'tr_departures';
    const BOOKINGS = 'tr_bookings';
    const SETTINGS = 'tr_settings';
    const WITHDRAWALS = 'tr_withdrawals';
    const REVIEW = ['pending', 'approved', 'refused'];
    const COMMISSION_TYPES = ['percentage', 'fixed'];
    const DEPARTURE_STATUSES = ['scheduled', 'cancelled', 'departed'];
    const BOOKING_STATUSES = ['booked', 'boarded', 'open', 'expired', 'refunded'];
    const CHANNELS = ['app', 'website', 'counter'];
    const DAYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];
    /** Document Management type of the companies' documents (user, 22 Dec: made in Documents, as Commodities and carpool); the
     *  uploads are in documents_verify/{owner uid} and checked on the shared review page; all approved = users.travelDocumentVerify. */
    const DOC_TYPE = 'travel';
    const VERIFY_FIELD = 'travelDocumentVerify';

    /* ------------------------------------------------------------------ sections, scope */

    public static function sections($db)
    {
        $out = [];
        foreach ($db->query('sections', [['serviceTypeFlag', '==', self::FLAG]]) as $r) {
            $out[$r['id']] = (string)($r['data']['name'] ?? $r['id']);
        }
        asort($out);
        return $out;
    }

    public static function currentSection(array $sections)
    {
        $id = (string)($_COOKIE['section_id'] ?? '');
        return ($_COOKIE['service_type'] ?? '') === self::FLAG && isset($sections[$id]) ? $id : '';
    }

    /** The chosen section (when one) and the admin's regions. */
    public static function visible(array $doc, $sectionId, array $allowedRegions)
    {
        if ($sectionId !== '' && ($doc['sectionId'] ?? '') !== '' && $doc['sectionId'] !== $sectionId) {
            return false;
        }
        return !$allowedRegions || in_array($doc['regionId'] ?? '', $allowedRegions, true);
    }

    /* ------------------------------------------------------------------ settings per region */

    public static function defaultSettings()
    {
        return [
            'commission' => ['type' => 'percentage', 'commission' => 0],
            'companyDocuments' => [
                ['key' => 'business_registration', 'name' => 'Business registration', 'required' => true],
                ['key' => 'transport_licence', 'name' => 'Transport licence', 'required' => true],
            ],
            'departuresAheadDays' => 60,
            'validityDays' => 90,
            'minWithdrawal' => null,
            'timezone' => '',
        ];
    }

    /** A region's Travel settings, missing fields filled with the defaults; 'zone' = the time zone the routes' times use. */
    public static function settings($db, $regionId)
    {
        $s = [];
        $region = [];
        if (is_string($regionId) && preg_match(self::ID, $regionId)) {
            $s = ($db->get(self::SETTINGS . '/' . $regionId)['data'] ?? []);
            $region = ($db->get('regions/' . $regionId)['data'] ?? []);
        }
        return self::clean($s, (string)($region['countryCode'] ?? ''));
    }

    public static function clean(array $s, $countryCode = '')
    {
        $d = self::defaultSettings();
        $c = is_array($s['commission'] ?? null) ? $s['commission'] : [];
        $docs = $d['companyDocuments'];
        if (is_array($s['companyDocuments'] ?? null)) {
            $docs = [];
            foreach ($s['companyDocuments'] as $row) {
                if (is_array($row) && trim((string)($row['name'] ?? '')) !== '') {
                    $docs[] = ['key' => (string)($row['key'] ?? RealEstate::key($row['name'])), 'name' => trim((string)$row['name']), 'required' => ($row['required'] ?? true) !== false];
                }
            }
        }
        $tz = is_string($s['timezone'] ?? null) && in_array($s['timezone'], \DateTimeZone::listIdentifiers(), true) ? $s['timezone'] : '';
        return [
            'commission' => in_array($c['type'] ?? '', self::COMMISSION_TYPES, true) && is_numeric($c['commission'] ?? null) && $c['commission'] >= 0
                ? ['type' => $c['type'], 'commission' => RealEstate::num($c['commission'])] : $d['commission'],
            'companyDocuments' => $docs,
            'departuresAheadDays' => is_numeric($s['departuresAheadDays'] ?? null) ? max(1, min(180, (int)$s['departuresAheadDays'])) : $d['departuresAheadDays'],
            'validityDays' => is_numeric($s['validityDays'] ?? null) ? max(1, min(730, (int)$s['validityDays'])) : $d['validityDays'],
            'minWithdrawal' => is_numeric($s['minWithdrawal'] ?? null) && (float)$s['minWithdrawal'] > 0 ? RealEstate::num($s['minWithdrawal']) : null,
            'timezone' => $tz,
            'zone' => $tz !== '' ? $tz : self::countryZone($countryCode),
            'saved' => !empty($s),
        ];
    }

    /** The first time zone of a country (ISO code), else the panel's. */
    public static function countryZone($countryCode)
    {
        $cc = strtoupper(trim((string)$countryCode));
        $zones = preg_match('/^[A-Z]{2}$/', $cc) ? \DateTimeZone::listIdentifiers(\DateTimeZone::PER_COUNTRY, $cc) : [];
        return $zones[0] ?? (string)config('app.timezone');
    }

    /* ------------------------------------------------------------------ commission (T9) */

    /** The company's own rate, or null. */
    public static function ownRate(array $company = null)
    {
        $c = is_array($company['adminCommission'] ?? null) ? $company['adminCommission'] : null;
        if (!$c || !in_array($c['type'] ?? '', self::COMMISSION_TYPES, true) || !is_numeric($c['commission'] ?? null)) {
            return null;
        }
        return ['type' => $c['type'], 'commission' => RealEstate::num($c['commission'])];
    }

    /** The rate that applies to a company: its own, else its region's. ['type', 'commission', 'source' => company | region | none] */
    public static function rate(array $company = null, array $settings = null)
    {
        if ($own = self::ownRate($company)) {
            return $own + ['source' => 'company'];
        }
        $r = $settings['commission'] ?? null;
        if (is_array($r) && (float)($r['commission'] ?? 0) > 0) {
            return ['type' => $r['type'], 'commission' => $r['commission'], 'source' => 'region'];
        }
        return ['type' => 'fixed', 'commission' => 0, 'source' => 'none'];
    }

    /* ------------------------------------------------------------------ departures (T5, the daily job) */

    public static function departureId($routeId, \DateTimeInterface $localAt)
    {
        return $routeId . '_' . $localAt->format('Ymd') . '_' . $localAt->format('Hi');
    }

    /**
     * The departures of one route for the days [from, from + days), in the region's time zone: [id => fields]. Each repeating
     * time (HH:MM, on its days) makes one departure; its classes (names, prices, seats) are copied from the route.
     */
    public static function plan(array $route, $routeId, \DateTimeInterface $from, $days, $zone)
    {
        $tz = new \DateTimeZone($zone);
        $day = \DateTimeImmutable::createFromInterface($from)->setTimezone($tz)->setTime(0, 0);
        $classes = [];
        foreach ((array)($route['classes'] ?? []) as $c) {
            if (is_array($c) && preg_match('/^[a-z0-9_]{1,30}$/', (string)($c['key'] ?? '')) && is_numeric($c['seats'] ?? null) && (int)$c['seats'] > 0 && is_numeric($c['price'] ?? null)) {
                $classes[] = ['key' => $c['key'], 'name' => (string)($c['name'] ?? $c['key']), 'price' => RealEstate::num($c['price']), 'seats' => (int)$c['seats']];
            }
        }
        if (!$classes) {
            return [];
        }
        $out = [];
        for ($i = 0; $i < $days; $i++) {
            $d = $day->modify('+' . $i . ' days');
            $dow = self::DAYS[(int)$d->format('N') - 1];
            foreach ((array)($route['times'] ?? []) as $t) {
                if (!is_array($t) || !preg_match('/^([01][0-9]|2[0-3]):([0-5][0-9])$/', (string)($t['time'] ?? ''), $m)) {
                    continue;
                }
                $on = array_values(array_intersect((array)($t['days'] ?? self::DAYS), self::DAYS));
                if (!in_array($dow, $on ?: self::DAYS, true)) {
                    continue;
                }
                $local = $d->setTime((int)$m[1], (int)$m[2]);
                if ($local <= \DateTimeImmutable::createFromInterface($from)) {
                    continue;   // never a departure in the past
                }
                $id = self::departureId($routeId, $local);
                $out[$id] = [
                    'id' => $id, 'routeId' => (string)$routeId, 'companyId' => (string)($route['companyId'] ?? ''), 'sectionId' => (string)($route['sectionId'] ?? ''),
                    'regionId' => (string)($route['regionId'] ?? ''), 'currency' => (string)($route['currency'] ?? ''),
                    'from' => $route['from'] ?? [], 'to' => $route['to'] ?? [], 'durationMin' => (int)($route['durationMin'] ?? 0),
                    'departAt' => $local->setTimezone(new \DateTimeZone('UTC')), 'date' => $local->format('Y-m-d'), 'time' => $local->format('H:i'), 'zone' => $zone,
                    'classes' => $classes, 'booked' => array_fill_keys(array_column($classes, 'key'), 0), 'nextNumber' => 1, 'status' => 'scheduled',
                ];
            }
        }
        return $out;
    }

    /**
     * The daily job (T5): for every active route of an approved, active company, the departures of the next days (the region's
     * departuresAheadDays) that do not exist yet are created; a departure already made is never changed (its bookings stay).
     * Scheduled departures whose time has passed become "departed". Returns ['created' => n, 'departed' => n].
     */
    public static function generate(Firestore $db, \DateTimeInterface $now)
    {
        $companies = [];
        foreach ($db->query(self::COMPANIES, [], [], 2000) as $r) {
            if (($r['data']['isActive'] ?? false) === true && ($r['data']['verification']['status'] ?? '') === 'approved') {
                $companies[$r['id']] = $r['data'];
            }
        }
        $settings = [];
        $created = 0;
        foreach ($db->query(self::ROUTES, [], [], 5000) as $r) {
            $route = $r['data'];
            if (($route['active'] ?? false) !== true || !isset($companies[$route['companyId'] ?? ''])) {
                continue;
            }
            $rid = (string)($route['regionId'] ?? '');
            $settings[$rid] = $settings[$rid] ?? self::settings($db, $rid);
            $want = self::plan($route, $r['id'], $now, $settings[$rid]['departuresAheadDays'], $settings[$rid]['zone']);
            if (!$want) {
                continue;
            }
            $have = $db->getMany(array_map(function ($id) { return self::DEPARTURES . '/' . $id; }, array_keys($want)));
            $writes = [];
            foreach ($want as $id => $doc) {
                if (empty($have[self::DEPARTURES . '/' . $id])) {
                    $writes[] = $db->write('create', self::DEPARTURES . '/' . $id, $doc + ['createdAt' => Value::serverTimestamp()]);
                }
            }
            foreach (array_chunk($writes, 400) as $chunk) {
                $db->batch($chunk);
            }
            $created += count($writes);
        }
        $departed = 0;
        $writes = [];
        foreach ($db->query(self::DEPARTURES, [['status', '==', 'scheduled']], [], 5000) as $r) {
            $at = $r['data']['departAt'] ?? null;
            if ($at instanceof \DateTimeInterface && $at < $now) {
                $writes[] = $db->write('update', self::DEPARTURES . '/' . $r['id'], ['status' => 'departed', 'updatedAt' => Value::serverTimestamp()]);
                $departed++;
            }
        }
        foreach (array_chunk($writes, 400) as $chunk) {
            $db->batch($chunk);
        }
        return ['created' => $created, 'departed' => $departed];
    }

    /* ------------------------------------------------------------------ documents (Document Management, type "travel") */

    /**
     * Where a company's documents stand: the enabled Document Management documents of type "travel" against what its owner
     * sent (documents_verify/{authorId}). ['rows' => [[id, title, status missing|uploaded|approved|rejected]], 'complete' (every one
     * approved; none asked = complete), 'missing' [titles], 'pending', 'refused', 'asked'].
     */
    public static function docState($db, array $company)
    {
        return self::docStates($db, [($company['id'] ?? '_') => $company])[($company['id'] ?? '_')];
    }

    /** docState() for many companies at once (one query of the documents asked, one read of all the owners' uploads). */
    public static function docStates($db, array $companies)
    {
        $asked = [];
        foreach ($db->query('documents', [['type', '==', self::DOC_TYPE], ['enable', '==', true]], [], 100) as $r) {
            $asked[$r['id']] = trim((string)($r['data']['title'] ?? $r['id']));
        }
        asort($asked, SORT_NATURAL | SORT_FLAG_CASE);
        $paths = [];
        foreach ($companies as $c) {
            if (preg_match(self::ID, (string)($c['authorId'] ?? ''))) {
                $paths[] = 'documents_verify/' . $c['authorId'];
            }
        }
        $uploads = $paths ? $db->getMany(array_values(array_unique($paths))) : [];
        $out = [];
        foreach ($companies as $key => $c) {
            $sent = [];
            $v = $uploads['documents_verify/' . ($c['authorId'] ?? '')] ?? null;
            foreach ((array)($v['data']['documents'] ?? []) as $d) {
                if (is_array($d) && isset($d['documentId'])) {
                    $sent[(string)$d['documentId']] = $d;
                }
            }
            $rows = $missing = [];
            $pending = $refused = $approved = 0;
            foreach ($asked as $id => $title) {
                $d = $sent[$id] ?? null;
                $has = $d && ((string)($d['frontImage'] ?? '') !== '' || (string)($d['backImage'] ?? '') !== '');
                $st = $has ? (in_array($d['status'] ?? '', ['approved', 'rejected', 'uploaded'], true) ? $d['status'] : 'uploaded') : 'missing';
                $rows[] = ['id' => $id, 'title' => $title, 'status' => $st];
                if ($st === 'missing') {
                    $missing[] = $title;
                }
                $pending += $st === 'uploaded' ? 1 : 0;
                $refused += $st === 'rejected' ? 1 : 0;
                $approved += $st === 'approved' ? 1 : 0;
            }
            $out[$key] = ['rows' => $rows, 'complete' => !$missing && !$pending && !$refused, 'missing' => $missing, 'pending' => $pending,
                'refused' => $refused, 'approved' => $approved, 'asked' => count($asked)];
        }
        return $out;
    }

    /**
     * The company's approval follows its documents (user, 22 Dec: as the stores, approved documents = verified): every enabled
     * "travel" document approved -> approved + isDocumentVerify (its login told once); otherwise an approved company goes back to
     * "to check". Untouched: a company refused by hand, and a company when no document is asked at all (then the admin approves
     * it on its page). Returns the company as it is now.
     */
    public static function syncVerification($db, array $company, array $docState)
    {
        $vs = self::verification($company);
        if ($vs === 'refused' || empty($company['id']) || !$docState['asked']) {
            return $company;
        }
        $ok = $docState['complete'];
        $isOk = $vs === 'approved' && ($company['isDocumentVerify'] ?? false) === true;
        if ($ok === $isOk) {
            return $company;
        }
        $status = $ok ? 'approved' : 'pending';
        $db->batch([$db->write('update', self::COMPANIES . '/' . $company['id'], [
            'verification' => ['status' => $status, 'reason' => '', 'at' => \App\Finance\Value::serverTimestamp(), 'by' => 'documents'],
            'isDocumentVerify' => $ok, 'updatedAt' => \App\Finance\Value::serverTimestamp(),
        ])]);
        if ($ok && preg_match(self::ID, (string)($company['authorId'] ?? ''))) {
            (new \App\Finance\Notifier($db))->send((string)$company['authorId'], 'tr_company_approved', ['company' => (string)($company['name'] ?? ''), 'reason' => ''],
                ['companyId' => (string)$company['id']]);
        }
        $company['verification'] = ['status' => $status, 'reason' => '', 'by' => 'documents'];
        $company['isDocumentVerify'] = $ok;
        return $company;
    }

    /** The placeholder image of the panel (settings/placeHolderImage, as the stores' list), or ''. */
    public static function placeholder($db)
    {
        $p = $db->get('settings/placeHolderImage');
        return (string)($p['data']['image'] ?? '');
    }

    /* ------------------------------------------------------------------ display */

    public static function verification(array $company)
    {
        return in_array($company['verification']['status'] ?? '', self::REVIEW, true) ? $company['verification']['status'] : 'pending';
    }

    public static function bookingState(array $b)
    {
        return in_array($b['status'] ?? '', self::BOOKING_STATUSES, true) ? $b['status'] : 'booked';
    }

    public static function place($p)
    {
        if (!is_array($p)) {
            return (string)$p;
        }
        return trim((string)($p['city'] ?? '') . (!empty($p['place']) ? ' (' . $p['place'] . ')' : ''));
    }

    public static function amount($v, $currency = '')
    {
        return RealEstate::amount($v, $currency);
    }

    public static function display($at, $format = 'd M Y, H:i', $zone = null)
    {
        return $at instanceof \DateTimeInterface ? \DateTimeImmutable::createFromInterface($at)->setTimezone(new \DateTimeZone($zone ?: config('app.timezone')))->format($format) : '';
    }

    public static function badge($status)
    {
        return ['pending' => 'badge-warning', 'approved' => 'badge-success', 'refused' => 'badge-danger', 'scheduled' => 'badge-info', 'cancelled' => 'badge-secondary',
            'departed' => 'badge-light', 'booked' => 'badge-info', 'boarded' => 'badge-success', 'open' => 'badge-warning', 'expired' => 'badge-secondary',
            'refunded' => 'badge-dark', 'paid' => 'badge-success', 'rejected' => 'badge-danger'][$status] ?? 'badge-light';
    }
}
