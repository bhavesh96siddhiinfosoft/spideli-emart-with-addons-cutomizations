<?php

namespace App\Console\Commands;

use App\Finance\Firestore;
use App\Finance\Notifier;
use App\Helpers\RealEstateRent;
use Illuminate\Console\Command;

/**
 * Spideli Real Estate RE5 (client's answers, 10 Dec): every day, creates each month's rent of the active leases, sends the
 * tenants' reminders (N days before the due date) and late notices (M days after; the rent becomes "late"), through the
 * Notifier (push + e-mail, the App Notification templates re_rent_reminder / re_rent_late). Scheduled daily at 07:05.
 *
 *   php artisan realestate:rents             the real run
 *   php artisan realestate:rents --quiet-notices   creates and marks, sends no notification
 */
class RealEstateRents extends Command
{
    protected $signature = 'realestate:rents {--quiet-notices : Create the rents and mark the late ones, send no notification}';
    protected $description = 'Real Estate: monthly rents of the leases, reminders and late notices';

    public function handle()
    {
        $db = app(Firestore::class);
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        [$created, $reminded, $late] = RealEstateRent::run($db, $now, $this->option('quiet-notices') ? null : new Notifier($db));
        $this->info("$created rent(s) created, $reminded reminder(s), $late late.");
        return 0;
    }
}
