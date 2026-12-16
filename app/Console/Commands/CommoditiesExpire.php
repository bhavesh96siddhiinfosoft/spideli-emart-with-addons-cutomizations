<?php

namespace App\Console\Commands;

use App\Finance\Firestore;
use App\Finance\Notifier;
use App\Helpers\Commodities;
use Illuminate\Console\Command;

/**
 * Spideli Commodities (C8, client's answers 16 Dec): open items whose validity date has passed become "expired"; their owners
 * are told (App Notification template com_item_status). The operator can extend one again. Scheduled hourly.
 *
 *   php artisan commodities:expire
 */
class CommoditiesExpire extends Command
{
    protected $signature = 'commodities:expire';
    protected $description = 'Commodities: mark the open items past their validity date as expired';

    public function handle()
    {
        $db = app(Firestore::class);
        $n = Commodities::expire($db, new \DateTimeImmutable('now', new \DateTimeZone('UTC')), new Notifier($db));
        $this->line($n . ' item(s) expired.');
        return 0;
    }
}
