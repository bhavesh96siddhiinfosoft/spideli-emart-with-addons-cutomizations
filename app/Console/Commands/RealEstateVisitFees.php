<?php

namespace App\Console\Commands;

use App\Finance\Firestore;
use App\Helpers\RealEstateVisitFee;
use Illuminate\Console\Command;

/**
 * F100 (client point 100, V5 / P3): a planned visit with a visit fee still unpaid at its deadline (48 h before the visit,
 * or 2 h before when it was planned less than 48 h ahead) is cancelled; the client and the agency / owner are told.
 * A proof of an outside payment waiting for the agency / owner is not cancelled. Scheduled every 15 minutes.
 *
 *   php artisan realestate:visit-fees             the real run
 *   php artisan realestate:visit-fees --dry-run   lists what it would cancel, writes nothing
 */
class RealEstateVisitFees extends Command
{
    protected $signature = 'realestate:visit-fees {--dry-run : List the visits to cancel, write nothing}';
    protected $description = 'Real Estate: cancel the visits whose visit fee was not paid in time';

    public function handle()
    {
        $db = app(Firestore::class);
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $due = RealEstateVisitFee::due($db, $now);
        $dry = (bool)$this->option('dry-run');
        if ($dry) {
            $this->line('DRY RUN - nothing is written.');
        }
        $done = 0;
        foreach ($due as $id => $r) {
            $label = $id . ' (' . ($r['visitFee']['amount'] ?? '?') . ' ' . ($r['visitFee']['currency'] ?? '') . ', visit ' . RealEstateVisitFee::visitText($r) . ')';
            if ($dry) {
                $this->line('would cancel ' . $label);
                continue;
            }
            try {
                $res = RealEstateVisitFee::cancelUnpaid($db, $id, $now);
                $this->line($res . ' ' . $label);
                $done += $res === 'cancelled' ? 1 : 0;
            } catch (\Throwable $e) {
                report($e);
                $this->error('failed ' . $label . ': ' . $e->getMessage());
            }
        }
        $this->line(count($due) . ' unpaid, ' . $done . ' cancelled.');
        return 0;
    }
}
