<?php

namespace App\Console\Commands;

use App\Support\WebPushEvents;
use Illuminate\Console\Command;

/**
 * F83: every minute (Kernel schedule): the new events that need an admin's attention become browser notifications
 * (App\Support\WebPushEvents). Does nothing while browser notifications are off in Global settings.
 */
class WebPushNotify extends Command
{
    protected $signature = 'webpush:notify';
    protected $description = 'Send the browser notifications of the new events (admins: support, complaints, withdrawals, accounts to approve; stores / providers: orders, cancellations, payouts, chat)';

    public function handle()
    {
        $found = WebPushEvents::runAdmin() + WebPushEvents::runPanels();   // F83: admins, then stores and providers
        foreach ($found as $kind => $n) {
            $this->line($kind . ': ' . $n);
        }
        return 0;
    }
}
