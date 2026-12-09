<?php

namespace App\Console\Commands;

use App\Finance\Firestore;
use App\Helpers\CompanyRoutes;
use Illuminate\Console\Command;

/**
 * Spideli Carpool OF3 c (user, 9 Dec; D17–D21): routes between delivery companies. The driver app only changes statuses;
 * this job moves the money of each handover on the server (App\Helpers\CompanyRoutes::decide()). Every 10 minutes.
 *
 *   php artisan company:handovers             the real run
 *   php artisan company:handovers --dry-run   lists what it would do, writes nothing
 */
class CompanyHandovers extends Command
{
    protected $signature = 'company:handovers {--dry-run : List what would be done, write nothing}';
    protected $description = 'Company routes: charge, refund and pay the handovers of parcel orders between delivery companies';

    public function handle()
    {
        $db = app(Firestore::class);
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $due = CompanyRoutes::due($db, $now);
        $dry = (bool)$this->option('dry-run');
        if ($dry) {
            $this->line('DRY RUN - nothing is written.');
        }
        $done = [];
        foreach ($due as $id => $r) {
            $label = $id . ' (order ' . ($r['handover']['orderId'] ?? '') . ', ' . $r['plan']['why'] . ')';
            if ($dry) {
                $this->line('would ' . $r['plan']['action'] . ' ' . $label);
                continue;
            }
            try {
                $res = CompanyRoutes::process($db, $id, $now);
                $done[$res] = ($done[$res] ?? 0) + 1;
                $this->line($res . ' ' . $label);
            } catch (\Throwable $e) {
                report($e);
                $this->error('failed ' . $label . ': ' . $e->getMessage());
            }
        }
        $this->line(count($due) . ' due: ' . json_encode($done));
        return 0;
    }
}
