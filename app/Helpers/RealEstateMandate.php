<?php

namespace App\Helpers;

use App\Finance\Value;

/**
 * Real Estate RE4 (client's answers, 10 Dec, D13 / D14; spec R7): an owner hands a property to an agency ("mandate").
 *
 *   re_mandates/{rem_{ms}_{10}}
 *     id, propertyId, propertyTitle, ownerId, agencyId, agencyName, sectionId, regionId,
 *     feePercent             the agency's management fee (% of the rent), as the owner accepted it when asking (D14)
 *     status                 requested (the owner asked) -> active (the agency accepted) | refused (the agency) |
 *                            cancelled (the owner withdrew the request) ; active -> ending (notice given) -> ended
 *     requestedAt, answeredAt, refuseReason, startedAt,
 *     noticeBy (owner|agency|admin), noticeAt, endsAt, endReason, endedAt, endedBy,
 *     history [{at, by, action, note}], createdAt, updatedAt
 *
 * While a mandate is active or ending, its property has managedBy "agency", agencyId and mandateId: the website and the
 * Store panel already send the clients' requests to the agency and show the owner the property read-only. When it ends,
 * the property goes back to the owner (managedBy "owner", agencyId "", mandateId ""). The notice period is
 * re_settings/{regionId}.mandateNoticeDays (the admin sets it, client 10 Dec). The Store panel asks, accepts, refuses and
 * gives notice; the admin follows, corrects the fee, ends a mandate at once; the hourly job ends those whose notice ran out.
 */
class RealEstateMandate
{
    const COLLECTION = 're_mandates';
    const STATUSES = ['requested', 'active', 'ending', 'ended', 'refused', 'cancelled'];
    const OPEN = ['requested', 'active', 'ending'];
    const RUNNING = ['active', 'ending'];

    /** The fee as a number 0-100 (two decimals), or null when not valid. */
    public static function fee($v)
    {
        return is_numeric($v) && $v >= 0 && $v <= 100 ? round((float)$v, 2) : null;
    }

    /** The agency's management fee (re_agencies.managementFee, % of the rent; null = not set). */
    public static function agencyFee(array $agency = null)
    {
        return self::fee($agency['managementFee'] ?? null);
    }

    public static function state(array $m)
    {
        return in_array($m['status'] ?? '', self::STATUSES, true) ? $m['status'] : 'requested';
    }

    /** One line of the history. */
    public static function event($by, $action, $note = '')
    {
        return ['at' => new \DateTimeImmutable('now', new \DateTimeZone('UTC')), 'by' => (string)$by, 'action' => (string)$action, 'note' => mb_substr((string)$note, 0, 300)];
    }

    /**
     * Ends a running mandate now (the admin, or the job when the notice ran out): the mandate "ended", the property back to
     * the owner (only if it still points at this mandate). Returns true when it was ended, false when it was not running.
     */
    public static function end($db, $id, $by, $reason, \DateTimeInterface $now = null)
    {
        $now = $now ?: new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        return $db->transaction(function ($t) use ($id, $by, $reason, $now) {
            $doc = $t->get(self::COLLECTION . '/' . $id);
            if (!$doc || !in_array(self::state($doc['data']), self::RUNNING, true)) {
                return false;
            }
            $m = $doc['data'];
            $prop = preg_match(RealEstate::ID, (string)($m['propertyId'] ?? '')) ? $t->get('re_properties/' . $m['propertyId']) : null;
            $history = is_array($m['history'] ?? null) ? $m['history'] : [];
            $history[] = ['at' => $now, 'by' => (string)$by, 'action' => 'ended', 'note' => mb_substr((string)$reason, 0, 300)];
            $t->update(self::COLLECTION . '/' . $id, ['status' => 'ended', 'endedAt' => $now, 'endedBy' => (string)$by,
                'endReason' => mb_substr((string)($m['endReason'] ?? '') !== '' ? (string)$m['endReason'] : (string)$reason, 0, 300),
                'history' => $history, 'updatedAt' => Value::serverTimestamp()]);
            if ($prop && (string)($prop['data']['mandateId'] ?? '') === (string)$id) {
                $t->update('re_properties/' . $m['propertyId'], ['managedBy' => 'owner', 'agencyId' => '', 'agentId' => '', 'mandateId' => '',
                    'updatedAt' => Value::serverTimestamp()]);
            }
            return true;
        });
    }

    /** The admin corrects the fee of an open mandate (D14: "the admin can see and correct it"). */
    public static function correctFee($db, $id, $fee, $reason, $by)
    {
        $fee = self::fee($fee);
        if ($fee === null) {
            return false;
        }
        return $db->transaction(function ($t) use ($id, $fee, $reason, $by) {
            $doc = $t->get(self::COLLECTION . '/' . $id);
            if (!$doc || !in_array(self::state($doc['data']), self::OPEN, true)) {
                return false;
            }
            $m = $doc['data'];
            $history = is_array($m['history'] ?? null) ? $m['history'] : [];
            $history[] = self::event($by, 'fee_corrected', rtrim(rtrim(number_format((float)($m['feePercent'] ?? 0), 2, '.', ''), '0'), '.') . ' % -> '
                . rtrim(rtrim(number_format($fee, 2, '.', ''), '0'), '.') . ' %' . (trim((string)$reason) !== '' ? ': ' . trim((string)$reason) : ''));
            $t->update(self::COLLECTION . '/' . $id, ['feePercent' => $fee, 'history' => $history, 'updatedAt' => Value::serverTimestamp()]);
            return true;
        });
    }

    /** The mandates whose notice has run out (status ending, endsAt passed): [id, ...]. */
    public static function due($db, \DateTimeInterface $now)
    {
        $ids = [];
        foreach ($db->query(self::COLLECTION, [['status', '==', 'ending']], [], 2000) as $r) {
            $at = $r['data']['endsAt'] ?? null;
            if ($at instanceof \DateTimeInterface && $at->getTimestamp() <= $now->getTimestamp()) {
                $ids[] = $r['id'];
            }
        }
        return $ids;
    }

    /** The job: ends the mandates whose notice ran out. Returns how many were ended. */
    public static function runEndings($db, \DateTimeInterface $now)
    {
        $n = 0;
        foreach (self::due($db, $now) as $id) {
            try {
                if (self::end($db, $id, 'system', 'notice period over', $now)) {
                    $n++;
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }
        return $n;
    }
}
