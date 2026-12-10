<?php

namespace App\Console\Commands;

use App\Finance\Firestore;
use App\Helpers\RealEstateMandate;
use Illuminate\Console\Command;

/**
 * Spideli Real Estate RE4 (client's answers, 10 Dec): ends every management mandate whose notice period has run out
 * (status "ending", endsAt passed) and gives the property back to its owner. Scheduled hourly.
 *
 *   php artisan realestate:mandate-endings             the real run
 *   php artisan realestate:mandate-endings --dry-run   lists what it would end, writes nothing
 */
class RealEstateMandateEndings extends Command
{
    protected $signature = 'realestate:mandate-endings {--dry-run : List the mandates to end, write nothing}';
    protected $description = 'Real Estate: end the management mandates whose notice period has run out';

    public function handle()
    {
        $db = app(Firestore::class);
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $due = RealEstateMandate::due($db, $now);
        if ($this->option('dry-run')) {
            $this->line('DRY RUN - nothing is written.');
            foreach ($due as $id) {
                $this->line('would end ' . $id);
            }
            return 0;
        }
        $n = RealEstateMandate::runEndings($db, $now);
        $this->info($n . ' mandate(s) ended.');
        return 0;
    }
}
