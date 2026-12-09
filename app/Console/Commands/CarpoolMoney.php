<?php

namespace App\Console\Commands;

use App\Finance\Firestore;
use App\Helpers\Carpool;
use Illuminate\Console\Command;

/**
 * Spideli Carpool (OF3 a), the money (decisions D8–D10, user 9 Dec): the app only changes the statuses of rides and
 * bookings; this job moves the money of every paid booking on the server (refunds to the passenger's wallet, the driver's
 * share when the ride is completed). See App\Helpers\Carpool::decide(). Scheduled every 10 minutes.
 *
 *   php artisan carpool:money             the real run
 *   php artisan carpool:money --dry-run   lists what it would do, writes nothing
 */
class CarpoolMoney extends Command
{
    protected $signature = 'carpool:money {--dry-run : List what would be done, write nothing}';
    protected $description = 'Carpool: refund refused / cancelled bookings and pay drivers for completed rides';

    public function handle()
    {
        $db = app(Firestore::class);
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $due = Carpool::due($db, $now);
        $dry = (bool)$this->option('dry-run');
        if ($dry) {
            $this->line('DRY RUN - nothing is written.');
        }
        $done = ['refund' => 0, 'settle' => 0, 'release' => 0];
        foreach ($due as $id => $r) {
            $b = $r['booking'];
            $label = $id . ' (' . ($b['total'] ?? '?') . ' ' . ($b['currency'] ?? '') . ', ride ' . ($b['rideId'] ?? '') . ', ' . $r['plan']['why'] . ')';
            if ($dry) {
                $this->line('would ' . $r['plan']['action'] . ' ' . $label);
                continue;
            }
            try {
                $res = Carpool::process($db, $id, $now);
                $this->line($res . ' ' . $label);
                if (isset($done[$res])) {
                    $done[$res]++;
                }
            } catch (\Throwable $e) {
                report($e);
                $this->error('failed ' . $label . ': ' . $e->getMessage());
            }
        }
        $this->line(count($due) . ' due: ' . $done['refund'] . ' refunded, ' . $done['settle'] . ' paid to drivers, ' . $done['release'] . ' seats freed.');
        return 0;
    }
}
