<?php

namespace App\Console\Commands;

use App\Finance\Firestore;
use App\Helpers\Rental;
use Illuminate\Console\Command;

/**
 * Car Rental marketplace (point 79, R8-R14): the website and the apps only change the bookings' statuses; this job moves the
 * money of every paid booking on the server (App\Helpers\Rental::decide / process): a request not answered in time is expired
 * and refunded; refused or cancelled bookings are refunded (a late cancellation by the customer keeps one day's or one hour's
 * price for the owner); a returned car is paid to its owner minus Spideli's commission; the deposit goes back to the customer
 * once the damage window has passed (a damage report waits for the admin); paid extras go to the owner. It also hides the
 * approved listings whose insurance has ended (R3). Scheduled every 10 minutes.
 *
 *   php artisan rental:market             the real run
 *   php artisan rental:market --dry-run   lists what it would do, writes nothing
 */
class RentalMarket extends Command
{
    protected $signature = 'rental:market {--dry-run : List what would be done, write nothing}';
    protected $description = 'Car Rental: refunds, owners\' share after the return, deposits, extras; hide listings whose insurance ended';

    public function handle()
    {
        $db = app(Firestore::class);
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $dry = (bool)$this->option('dry-run');
        if ($dry) {
            $this->line('DRY RUN - nothing is written.');
        }
        $done = [];
        $cache = [];
        foreach (Rental::due($db, $now) as $id => $b) {
            $rid = (string)($b['regionId'] ?? '');
            $cache[$rid] = $cache[$rid] ?? Rental::settings($db, $rid);
            $plan = Rental::decide($b, $cache[$rid], $now);
            $label = $id . ' (' . ($b['total'] ?? '?') . ' ' . ($b['currency'] ?? '') . ', ' . ($plan['why'] ?: 'extras') . ')';
            if ($dry) {
                $this->line('would ' . ($plan['action'] === 'none' ? 'pay extras of' : $plan['action']) . ' ' . $label);
                continue;
            }
            try {
                $res = Rental::process($db, $id, $now);
                $this->line($res . ' ' . $label);
                $done[$res] = ($done[$res] ?? 0) + 1;
            } catch (\Throwable $e) {
                report($e);
                $this->error('failed ' . $label . ': ' . $e->getMessage());
            }
        }
        $hidden = Rental::hideExpired($db, $now, $dry);
        $this->line(($dry ? 'would hide ' : 'hidden ') . count($hidden) . ' listing(s) with an ended insurance' . ($hidden ? ': ' . implode(', ', $hidden) : '') . '.');
        $this->line(json_encode($done ?: new \stdClass()));
        return 0;
    }
}
