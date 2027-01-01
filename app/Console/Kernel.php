<?php

namespace App\Console;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('app:multivendor-order-auto-cancel')->everyMinute();
        $schedule->command('app:multivendor-scheduled-order-notification')->everyMinute();
        $schedule->command('app:parcel-order-auto-cancel')->everyFiveMinutes();
        $schedule->command('app:rental-order-auto-cancel')->everyFiveMinutes();
        $schedule->command('app:ondemand-order-auto-cancel')->daily();
        $schedule->command('app:cab-schedule-ride')->everyMinute();
        $schedule->command('webpush:notify')->everyMinute()->withoutOverlapping(5);   // F83: browser notifications
        // Spideli Finance (Phase C): loans, tontines, savings - demo records are skipped.
        $schedule->command('finance:daily')->dailyAt('06:00')->withoutOverlapping();
        // F47: exchange rates from fxapi.app, every hour (does nothing while the feed is off)
        $schedule->command('finance:rates')->hourlyAt(5)->withoutOverlapping();
        $schedule->command('finance:close-votes')->hourly()->withoutOverlapping();
        // Point 104: driver bonuses and levels - twice a day, so a region in another time zone has its
        // finished week / month closed within about 12 hours. Only regions switched on in Bonus settings.
        $schedule->command('drivers:bonuses')->twiceDaily(3, 15)->withoutOverlapping();
        $schedule->command('realestate:estimate-timeouts')->hourlyAt(20)->withoutOverlapping();   // Real Estate paid estimates (user, 9 Dec)
        $schedule->command('realestate:mandate-endings')->hourlyAt(25)->withoutOverlapping();   // Real Estate RE4: mandates whose notice ran out (client, 10 Dec)
        $schedule->command('realestate:visit-fees')->everyFifteenMinutes()->withoutOverlapping();   // F100: visits not paid by their deadline are cancelled
        $schedule->command('realestate:rents')->dailyAt('07:05')->withoutOverlapping();   // Real Estate RE5: monthly rents, reminders, late notices (client, 10 Dec)
        $schedule->command('carpool:money')->everyTenMinutes()->withoutOverlapping();   // Carpool refunds / drivers' share (D8, user 9 Dec)
        $schedule->command('travel:departures')->hourlyAt(45)->withoutOverlapping();   // Travel: the next days' departures, the past ones departed (T5, client 22 Dec)
        $schedule->command('rental:market')->everyTenMinutes()->withoutOverlapping();   // Car Rental (point 79): refunds, owners' share, deposits, extras, insurance ended
        $schedule->command('commodities:expire')->hourlyAt(35)->withoutOverlapping();   // Commodities: items past their validity date (C8, client 16 Dec)
        $schedule->command('company:handovers')->everyTenMinutes()->withoutOverlapping();   // Company routes OF3 c (D19, user 9 Dec)
    }
    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');
        require base_path('routes/console.php');
    }
}
