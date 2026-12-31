<?php

namespace App\Helpers;

/**
 * Spideli Real Estate (second client document "Features in Spideli", RE1-RE9; spec docs/REAL-ESTATE-SPEC.txt).
 * Rules shared by the admin's Real Estate screens (phase 1: listings).
 *
 * Collections:
 *   re_property_types/{id}      the admin's list (land or building)
 *   re_agencies/{id}            agencies (their own Real Estate panel comes later); login users/{uid} role "agency"
 *   owners                      the EXISTING owners (users role driver + isOwner, admin Owners menus) with a Real Estate
 *                               section in sectionIds / 'real-estate-service' in serviceTypes (user, 8 Dec); their documents
 *                               are the Document Management 'owner' documents, approved = isDocumentVerify (or isAutoVerify)
 *   re_properties/{id}          listings; the proof of ownership is in re_properties/{id}/private/ownership
 *   re_requests/{id}            visit / rent / buy / estimate requests (written by the website and the app)
 *   re_settings/{regionId}      settings per region
 * Admin commission (client, 8 Dec: "global or specific to an agency"): the agency's own rate (re_agencies.adminCommission)
 * when set, else the Real Estate section's admin commission (sections.adminCommision, when enabled), else none.
 * Paid estimate (client, 8 Dec; user: each agency's own price, paid when sent, the agency paid when it answers, refunded
 * if refused or unanswered within estimateAnswerDays): the request's price, commission, paymentStatus (website server).
 */
class RealEstate
{
    const FLAG = 'real-estate-service';
    const SERVICE_NAME = 'Real Estate Service';
    const ID = '/^[A-Za-z0-9_-]{1,128}$/';

    const PROPERTY_STATUSES = ['draft', 'pending', 'published', 'refused', 'rented', 'sold', 'archived'];
    const PURPOSES = ['rent', 'sale', 'both'];
    const REVIEW = ['pending', 'approved', 'refused'];
    const REQUEST_KINDS = ['visit', 'rent', 'buy', 'estimate'];
    const REQUEST_STATUSES = ['new', 'in_progress', 'visit_planned', 'done', 'refused', 'cancelled', 'expired'];   // expired: a paid estimate not answered in time (refunded)
    /** An estimate's payment (written by the website server): paid = held by Spideli, settled = paid to the agency. */
    const PAYMENT_STATUSES = ['unpaid', 'paid', 'refunded', 'settled'];
    const COMMISSION_TYPES = ['percentage', 'fixed'];

    /** The client's list (RE2): [key, kind, en, fr, ar]. "Add the client's list" adds the missing ones. */
    const DEFAULT_TYPES = [
        ['land', 'land', 'Plot of land', 'Terrain', 'قطعة أرض'],
        ['apartment_building', 'building', 'Apartment building', 'Immeuble', 'عمارة سكنية'],
        ['commercial_building', 'building', 'Commercial building', 'Immeuble commercial', 'مبنى تجاري'],
        ['apartment', 'building', 'Apartment', 'Appartement', 'شقة'],
        ['room', 'building', 'Room', 'Chambre', 'غرفة'],
        ['studio', 'building', 'Studio', 'Studio', 'استوديو'],
        ['villa', 'building', 'Villa', 'Villa', 'فيلا'],
        ['duplex', 'building', 'Duplex', 'Duplex', 'دوبلكس'],
    ];

    /** Settings of a region when it has none saved (re_settings/{regionId}). */
    public static function defaultSettings()
    {
        return [
            'reviewProperties' => true,
            'maxPhotos' => 15,
            'requestOverdueDays' => 2,
            'estimateAnswerDays' => 7,
            'minWithdrawal' => null,   // agency withdrawals (user, 9 Dec): null = no minimum
            'mandateNoticeDays' => 30,   // RE4 (client, 10 Dec): the notice before a managed property goes back to its owner
            'rentReminderDays' => 3,   // RE5 (client, 10 Dec, D12): the tenant's reminder, days before the due date
            'rentLateDays' => 5,       // RE5: the rent is late (and the late notice sent) this many days after the due date
            'ticketOverdueDays' => 7,  // RE5 repairs (R11): an open tenant report older than this shows in red
            'visitFeeCommissionPercent' => 0,   // F100 (V3): Spideli's % of a visit fee, per region; 0 = none
            'agencyDocuments' => [
                ['key' => 'business_registration', 'name' => 'Business registration', 'required' => true],
                ['key' => 'agency_licence', 'name' => 'Real estate agency licence', 'required' => true],
            ],
            'ownershipProofs' => ['Land title', 'Sale deed', 'Other proof of ownership'],
        ];
    }

    /** A region's settings, missing fields filled with the defaults. */
    public static function settings($db, $regionId)
    {
        $s = [];
        if (is_string($regionId) && preg_match(self::ID, $regionId)) {
            $doc = $db->get('re_settings/' . $regionId);
            $s = $doc['data'] ?? [];
        }
        $d = self::defaultSettings();
        return [
            'reviewProperties' => array_key_exists('reviewProperties', $s) ? $s['reviewProperties'] !== false : $d['reviewProperties'],
            'maxPhotos' => max(1, min(50, (int)($s['maxPhotos'] ?? $d['maxPhotos']))),
            'requestOverdueDays' => max(1, min(60, (int)($s['requestOverdueDays'] ?? $d['requestOverdueDays']))),
            'estimateAnswerDays' => max(1, min(60, (int)($s['estimateAnswerDays'] ?? $d['estimateAnswerDays']))),
            'minWithdrawal' => is_numeric($s['minWithdrawal'] ?? null) && (float)$s['minWithdrawal'] > 0 ? self::num($s['minWithdrawal']) : null,
            'mandateNoticeDays' => is_numeric($s['mandateNoticeDays'] ?? null) ? max(0, min(365, (int)$s['mandateNoticeDays'])) : $d['mandateNoticeDays'],
            'rentReminderDays' => is_numeric($s['rentReminderDays'] ?? null) ? max(0, min(30, (int)$s['rentReminderDays'])) : $d['rentReminderDays'],
            'rentLateDays' => is_numeric($s['rentLateDays'] ?? null) ? max(1, min(60, (int)$s['rentLateDays'])) : $d['rentLateDays'],
            'ticketOverdueDays' => is_numeric($s['ticketOverdueDays'] ?? null) ? max(1, min(60, (int)$s['ticketOverdueDays'])) : $d['ticketOverdueDays'],
            'visitFeeCommissionPercent' => is_numeric($s['visitFeeCommissionPercent'] ?? null) ? max(0, min(100, round((float)$s['visitFeeCommissionPercent'], 2))) : $d['visitFeeCommissionPercent'],
            'agencyDocuments' => self::docList($s['agencyDocuments'] ?? null, $d['agencyDocuments']),
            'ownershipProofs' => is_array($s['ownershipProofs'] ?? null)
                ? array_values(array_filter(array_map('strval', $s['ownershipProofs']), 'strlen')) : $d['ownershipProofs'],
            'saved' => !empty($s),
        ];
    }

    private static function docList($list, array $default)
    {
        if (!is_array($list)) {
            return $default;
        }
        $out = [];
        foreach ($list as $row) {
            if (is_array($row) && trim((string)($row['name'] ?? '')) !== '') {
                $out[] = ['key' => (string)($row['key'] ?? self::key($row['name'])), 'name' => trim((string)$row['name']),
                    'required' => ($row['required'] ?? true) !== false];
            }
        }
        return $out;
    }

    /** "Agency licence" -> "agency_licence" (a document's key, kept when it is renamed). */
    public static function key($name)
    {
        $k = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '_', \Illuminate\Support\Str::ascii((string)$name)), '_'));
        return substr($k !== '' ? $k : 'document', 0, 60);
    }

    /** The section ids whose service is the Real Estate Service. [id => name] */
    public static function sections($db)
    {
        $out = [];
        foreach ($db->query('sections', [['serviceTypeFlag', '==', self::FLAG]]) as $r) {
            $out[$r['id']] = (string)($r['data']['name'] ?? $r['id']);
        }
        asort($out);
        return $out;
    }

    /** The Real Estate section chosen in the header, when it is one ('' otherwise). */
    public static function currentSection(array $sections)
    {
        $id = (string)($_COOKIE['section_id'] ?? '');
        return ($_COOKIE['service_type'] ?? '') === self::FLAG && isset($sections[$id]) ? $id : '';
    }

    /**
     * Whether a document belongs to what this admin may see: its section (when one is chosen) and its region (an admin
     * tied to regions sees only theirs).
     */
    public static function visible(array $doc, $sectionId, array $allowedRegions)
    {
        if ($sectionId !== '' && ($doc['sectionId'] ?? '') !== '' && $doc['sectionId'] !== $sectionId) {
            return false;
        }
        return !$allowedRegions || in_array($doc['regionId'] ?? '', $allowedRegions, true);
    }

    /** The name of a property type in the panel's language (English when missing). */
    public static function typeName(array $type = null)
    {
        if (!$type) {
            return '';
        }
        $names = (array)($type['names'] ?? []);
        $lang = substr((string)app()->getLocale(), 0, 2);
        return (string)($names[$lang] ?? '') !== '' ? (string)$names[$lang] : (string)($names['en'] ?? ($type['id'] ?? ''));
    }

    /**
     * Where a set of documents stands against the list asked for: ['missing' => [names], 'pending' => n,
     * 'refused' => n, 'complete' => bool (every required one approved)].
     */
    public static function docState(array $asked, $docs)
    {
        $docs = is_array($docs) ? $docs : [];
        $missing = [];
        $pending = 0;
        $refused = 0;
        $complete = true;
        foreach ($asked as $a) {
            $d = $docs[$a['key']] ?? null;
            $st = is_array($d) && !empty($d['url']) ? (string)($d['status'] ?? 'pending') : 'missing';
            if ($st === 'missing') {
                $missing[] = $a['name'];
            } elseif ($st === 'refused') {
                $refused++;
            } elseif ($st !== 'approved') {
                $pending++;
            }
            if ($a['required'] && $st !== 'approved') {
                $complete = false;
            }
        }
        return ['missing' => $missing, 'pending' => $pending, 'refused' => $refused, 'complete' => $complete];
    }

    /** Why a property cannot be published yet ('' when it can). */
    public static function publishBlocker(array $property, array $owner = null, array $agency = null, array $ownership = null)
    {
        if (!empty($property['agencyId'])) {
            if (!$agency) {
                return trans('lang.re_block_agency_missing');
            }
            if (($agency['verification']['status'] ?? 'pending') !== 'approved') {
                return trans('lang.re_block_agency_not_verified');
            }
        }
        if (!empty($property['ownerId'])) {
            if (!$owner) {
                return trans('lang.re_block_owner_missing');
            }
            if (!self::ownerApproved($owner)) {
                return trans('lang.re_block_owner_not_approved');
            }
            if (($owner['active'] ?? true) === false) {
                return trans('lang.re_block_owner_off');
            }
        }
        if (empty($property['ownerId']) && empty($property['agencyId'])) {
            return trans('lang.re_block_no_owner');
        }
        if (empty($ownership['url'])) {
            return trans('lang.re_block_no_proof');
        }
        return '';
    }

    /**
     * The update for one document of an agency or an owner (documents.{key}): approve, refuse (with a reason) or upload
     * (an https link the admin uploaded for them, waiting for approval). Returns the update map, or an error message.
     */
    public static function docUpdate(array $asked, array $current, $key, $action, $url, $reason, $by)
    {
        $names = array_column($asked, 'name', 'key');
        $old = is_array($current[$key] ?? null) ? $current[$key] : null;
        if (!isset($names[$key]) && !$old) {
            return trans('lang.re_doc_unknown');
        }
        $name = $names[$key] ?? (string)($old['name'] ?? $key);
        if ($action === 'upload') {
            if (!preg_match('#^https://#i', (string)$url) || strlen($url) > 1000) {
                return trans('lang.re_doc_bad_link');
            }
            return ['documents.' . $key => ['name' => $name, 'url' => (string)$url, 'status' => 'pending', 'reason' => '',
                'uploadedAt' => \App\Finance\Value::serverTimestamp(), 'uploadedBy' => 'admin:' . $by, 'reviewedAt' => null, 'reviewedBy' => '']];
        }
        if (!$old || empty($old['url'])) {
            return trans('lang.re_doc_not_sent');
        }
        if ($action === 'refuse' && trim((string)$reason) === '') {
            return trans('lang.re_reason_required');
        }
        if (!in_array($action, ['approve', 'refuse'], true)) {
            return trans('lang.re_not_found');
        }
        return ['documents.' . $key => array_merge($old, ['name' => $name, 'status' => $action === 'approve' ? 'approved' : 'refused',
            'reason' => $action === 'refuse' ? mb_substr(trim((string)$reason), 0, 300) : '',
            'reviewedAt' => \App\Finance\Value::serverTimestamp(), 'reviewedBy' => $by])];
    }

    /** A number as Firestore keeps amounts: an integer when whole (2000), else a float (12.5). */
    public static function num($v)
    {
        $f = (float)$v;
        return floor($f) == $f && abs($f) < PHP_INT_MAX ? (int)$f : $f;
    }

    /** An agency's own commission rate ({type, commission}) or null when it uses the section's. */
    public static function ownRate(array $agency = null)
    {
        $c = is_array($agency['adminCommission'] ?? null) ? $agency['adminCommission'] : null;
        if (!$c || !in_array($c['type'] ?? '', self::COMMISSION_TYPES, true) || !is_numeric($c['commission'] ?? null)) {
            return null;
        }
        return ['type' => $c['type'], 'commission' => self::num($c['commission'])];
    }

    /**
     * The admin commission rate that applies to an agency: ['type', 'commission', 'source' => 'agency' | 'section' | 'none'].
     * The agency's own rate wins; else the Real Estate section's admin commission when it is enabled; else none.
     */
    public static function commissionRate(array $agency = null, array $section = null)
    {
        if ($own = self::ownRate($agency)) {
            return $own + ['source' => 'agency'];
        }
        $section = SectionRegion::forRegion($section, (string)($agency['regionId'] ?? ''));   // F113: the agency's region's amount
        $sc = is_array($section['adminCommision'] ?? null) ? $section['adminCommision'] : null;
        $on = $sc && in_array($sc['enable'] ?? null, [true, 'true', 1, '1'], true);
        if ($on && is_numeric($sc['commission'] ?? null)) {
            $type = stripos((string)($sc['type'] ?? ''), 'percent') !== false ? 'percentage' : 'fixed';
            return ['type' => $type, 'commission' => self::num($sc['commission']), 'source' => 'section'];
        }
        return ['type' => 'fixed', 'commission' => 0, 'source' => 'none'];
    }

    /** The commission on a price, in the currency's unit (no decimals for XAF, XOF, GNF, RWF), never above the price. */
    public static function commissionOn(array $rate, $price, $currency)
    {
        $price = max(0.0, (float)$price);
        $v = max(0.0, (float)($rate['commission'] ?? 0));
        $amount = ($rate['type'] ?? '') === 'percentage' ? $price * $v / 100 : $v;
        $dec = in_array(strtoupper((string)$currency), ['XAF', 'XOF', 'GNF', 'RWF'], true) ? 0 : 2;
        return round(min($amount, $price), $dec);
    }

    /** "10 %" / "2,000 XAF" / "-" for a rate. */
    public static function rateLabel(array $rate, $currency = '')
    {
        if (($rate['source'] ?? '') === 'none') {
            return '-';
        }
        return $rate['type'] === 'percentage' ? rtrim(rtrim(number_format((float)$rate['commission'], 2, '.', ''), '0'), '.') . ' %' : self::amount($rate['commission'], $currency);
    }

    /** An owner (users/{uid}, isOwner) approved as the Owners module shows it: documents verified, or auto-verified. */
    public static function ownerApproved(array $owner = null)
    {
        return $owner && (($owner['isDocumentVerify'] ?? false) === true || ($owner['isAutoVerify'] ?? false) === true);
    }

    /** Whether an owner (users/{uid}) has Real Estate in its Section / Service details. */
    public static function isRealEstateOwner(array $u)
    {
        return ($u['isOwner'] ?? false) === true && in_array(self::FLAG, (array)($u['serviceTypes'] ?? []), true);
    }

    /** "First Last" of a users document. */
    public static function personName(array $u = null)
    {
        if (!$u) {
            return '';
        }
        $n = trim(($u['firstName'] ?? '') . ' ' . ($u['lastName'] ?? ''));
        return $n !== '' ? $n : (string)($u['email'] ?? ($u['id'] ?? ''));
    }

    public static function newId()
    {
        return substr(str_replace(['+', '/', '='], '', base64_encode(random_bytes(24))), 0, 20);
    }

    public static function display($at, $tz = null)
    {
        if (!$at instanceof \DateTimeInterface) {
            return '';
        }
        return \DateTimeImmutable::createFromInterface($at)->setTimezone(new \DateTimeZone($tz ?: config('app.timezone')))->format('d M Y, H:i');
    }

    /** A number for display: no decimals for whole amounts. */
    public static function amount($v, $currency = '')
    {
        if (!is_numeric($v)) {
            return '';
        }
        $v = (float)$v;
        $s = floor($v) == $v ? number_format($v, 0, '.', ',') : number_format($v, 2, '.', ',');
        return trim($s . ' ' . $currency);
    }

    /** "+237 650000001" from {countryCode, phoneNumber} or a plain string. */
    public static function phone($p)
    {
        if (is_array($p)) {
            return trim(($p['countryCode'] ?? '') . ' ' . ($p['phoneNumber'] ?? ''));
        }
        return (string)$p;
    }

    /** Bootstrap badge class for a status. */
    public static function badge($status)
    {
        return [
            'unpaid' => 'badge-light', 'paid' => 'badge-info', 'refunded' => 'badge-secondary', 'settled' => 'badge-success',
            'approved' => 'badge-success', 'published' => 'badge-success', 'done' => 'badge-success',
            'pending' => 'badge-warning', 'new' => 'badge-warning', 'in_progress' => 'badge-info', 'visit_planned' => 'badge-info',
            'refused' => 'badge-danger', 'rented' => 'badge-primary', 'sold' => 'badge-dark',
            'draft' => 'badge-secondary', 'archived' => 'badge-secondary', 'cancelled' => 'badge-secondary', 'missing' => 'badge-light', 'expired' => 'badge-dark',
        ][$status] ?? 'badge-secondary';
    }
}
