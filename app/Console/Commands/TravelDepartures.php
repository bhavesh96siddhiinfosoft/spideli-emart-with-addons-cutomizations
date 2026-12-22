<?php

namespace App\Console\Commands;

use App\Finance\Firestore;
use App\Helpers\Travel;
use Illuminate\Console\Command;

/**
 * Spideli Travel (T5, client's answers 22 Dec): makes the departures of the next days (each region's departuresAheadDays) from
 * the routes' repeating times, for the approved and active companies; a departure already made is never changed. Scheduled
 * departures whose time has passed become "departed". Hourly (a new route gets its departures within the hour).
 *
 *   php artisan travel:departures
 */
class TravelDepartures extends Command
{
    protected $signature = 'travel:departures';
    protected $description = 'Travel: make the next days\' departures from the routes\' times; mark past ones departed';

    public function handle()
    {
        $r = Travel::generate(app(Firestore::class), new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
        $this->line($r['created'] . ' departure(s) made, ' . $r['departed'] . ' departed.');
        return 0;
    }
}
