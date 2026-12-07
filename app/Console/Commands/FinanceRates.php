<?php

namespace App\Console\Commands;

use App\Finance\Firestore;
use App\Finance\FxFeed;
use Illuminate\Console\Command;

/**
 * F47: fetches the exchange rates the finance regions need from fxapi.app and posts them (every hour, when the feed
 * is turned on in Finance > Markets and content > Exchange rates). Does nothing when it is off.
 */
class FinanceRates extends Command
{
    protected $signature = 'finance:rates';
    protected $description = 'Spideli Finance: post exchange rates from fxapi.app (when turned on)';

    public function handle()
    {
        $r = (new FxFeed(app(Firestore::class)))->run(false);
        $this->line('fxapi.app: ' . $r['status'] . ', ' . count($r['posted']) . ' posted' . ($r['fixed'] ? ', fixed kept: ' . implode(', ', $r['fixed']) : ''));
        foreach ($r['problems'] as $p) {
            $this->line('  ' . $p);
        }
        return 0;
    }
}
