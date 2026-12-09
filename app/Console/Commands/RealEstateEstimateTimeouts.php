<?php

namespace App\Console\Commands;

use App\Finance\Firestore;
use App\Helpers\RealEstateEstimate;
use Illuminate\Console\Command;

/**
 * Spideli Real Estate, the paid estimate (REAL-ESTATE-SPEC.txt D7, user 9 Dec): refunds to the client's Spideli wallet
 * every paid estimate the agency has not answered by its answerBy, and closes it as "expired". Scheduled hourly.
 *
 *   php artisan realestate:estimate-timeouts             the real run
 *   php artisan realestate:estimate-timeouts --dry-run   lists what it would refund, writes nothing
 */
class RealEstateEstimateTimeouts extends Command
{
    protected $signature = 'realestate:estimate-timeouts {--dry-run : List the late estimates, write nothing}';
    protected $description = 'Real Estate: refund the paid estimates an agency did not answer in time';

    public function handle()
    {
        $db = app(Firestore::class);
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $due = RealEstateEstimate::due($db, $now);
        $dry = (bool)$this->option('dry-run');
        if ($dry) {
            $this->line('DRY RUN - nothing is written.');
        }
        $done = 0;
        foreach ($due as $id => $r) {
            $label = $id . ' (' . ($r['price'] ?? '?') . ' ' . ($r['currency'] ?? '') . ', agency ' . ($r['agencyId'] ?? '') . ')';
            if ($dry) {
                $this->line('would refund ' . $label);
                continue;
            }
            try {
                $res = RealEstateEstimate::refundLate($db, $id, $now);
                $this->line($res . ' ' . $label);
                $done += $res === 'refunded' ? 1 : 0;
            } catch (\Throwable $e) {
                report($e);
                $this->error('failed ' . $label . ': ' . $e->getMessage());
            }
        }
        $this->line(count($due) . ' late, ' . $done . ' refunded.');
        return 0;
    }
}
