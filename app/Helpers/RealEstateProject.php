<?php

namespace App\Helpers;

use App\Finance\Value;

/**
 * Real Estate RE6, construction projects and pre-sales (client's answers 10 Dec, D18 / D19; user 10 Dec, D33-D36; spec R12).
 *
 *   re_projects/{rpj_…}         title, city, address, description, photos [url] (public), agencyId, ownerId,
 *                               ownerStatus pending | accepted | refused (D36: an agency's project for an owner waits for the
 *                               owner; '' / accepted otherwise), stages [{id, title, plannedEnd "Y-m-d", doneOn "Y-m-d"|'',
 *                               progress 0-100, note (private)}], progress (overall), expectedEnd "Y-m-d", budget (private),
 *                               currency, sectionId, regionId, status active | completed | cancelled, hidden {at, by, reason}
 *                               (the admin hides it from spideli.com), createdBy, createdAt, updatedAt
 *   re_project_updates/{…}      projectId, stageId, progress, text, photos, by, at (private timeline)
 *   re_project_expenses/{…}     projectId, title, amount, currency, date "Y-m-d", invoice {url}, stageId, by (D33: recorded only)
 *   re_presale_units/{…}        projectId, agencyId, ownerId, sectionId, regionId, typeId, title, area, bedrooms, price,
 *                               currency, status available | reserved | sold, reservationId
 *   re_reservations/{…}         unitId, projectId, agencyId, ownerId, clientId, clientName, message, status requested |
 *                               confirmed | refused | cancelled, deposit {amount, paidOn, method, reference} (D19: paid to the
 *                               agency outside Spideli, recorded on confirmation), answer, createdAt, updatedAt
 *
 * D35: public on spideli.com = title, place, description, photos, overall progress, expected completion and the units; never
 * the budget, the spending, the stage notes or the updates. The admin reads everything and can hide a project.
 */
class RealEstateProject
{
    const PROJECTS = 're_projects';
    const UPDATES = 're_project_updates';
    const EXPENSES = 're_project_expenses';
    const UNITS = 're_presale_units';
    const RESERVATIONS = 're_reservations';
    const STATUSES = ['active', 'completed', 'cancelled'];
    const OWNER_STATUSES = ['pending', 'accepted', 'refused'];
    const UNIT_STATUSES = ['available', 'reserved', 'sold'];
    const RESERVATION_STATUSES = ['requested', 'confirmed', 'refused', 'cancelled'];

    public static function state(array $p)
    {
        return in_array($p['status'] ?? '', self::STATUSES, true) ? $p['status'] : 'active';
    }

    /** The owner's answer (D36): '' when the project needs none (an agency's own, or an owner's own: no agency). */
    public static function ownerState(array $p)
    {
        if ((string)($p['ownerId'] ?? '') === '' || (string)($p['agencyId'] ?? '') === '') {
            return '';
        }
        return in_array($p['ownerStatus'] ?? '', self::OWNER_STATUSES, true) ? $p['ownerStatus'] : 'pending';
    }

    /** D35 / D36: shown on spideli.com (not cancelled, not hidden by the admin, accepted by its owner when it has one). */
    public static function isPublic(array $p)
    {
        $o = self::ownerState($p);
        return self::state($p) !== 'cancelled' && empty($p['hidden']) && ($o === '' || $o === 'accepted');
    }

    /** The overall progress: the average of the stages' progress (0 when none). */
    public static function progress(array $stages)
    {
        $vals = array_map(function ($s) { return max(0, min(100, (int)($s['progress'] ?? 0))); }, array_values(array_filter($stages, 'is_array')));
        return $vals ? (int)round(array_sum($vals) / count($vals)) : 0;
    }

    /** D33: the spending of a project from its expenses: [spent, left (budget - spent, or null without a budget)]. */
    public static function spending(array $p, array $expenses)
    {
        $cur = (string)($p['currency'] ?? '');
        $spent = RealEstateRent::round(array_sum(array_map(function ($x) { return (float)($x['amount'] ?? 0); }, $expenses)), $cur);
        $budget = is_numeric($p['budget'] ?? null) ? (float)$p['budget'] : null;
        return [$spent, $budget === null ? null : RealEstateRent::round($budget - $spent, $cur)];
    }

    /** The admin hides a project from spideli.com (reason required) or shows it again. */
    public static function hide($db, $id, $hide, $reason, $by)
    {
        return $db->transaction(function ($t) use ($id, $hide, $reason, $by) {
            $doc = $t->get(self::PROJECTS . '/' . $id);
            if (!$doc) {
                return false;
            }
            $t->update(self::PROJECTS . '/' . $id, ['hidden' => $hide ? ['at' => Value::serverTimestamp(), 'by' => (string)$by, 'reason' => mb_substr((string)$reason, 0, 300)] : null,
                'updatedAt' => Value::serverTimestamp()]);
            return true;
        });
    }
}
