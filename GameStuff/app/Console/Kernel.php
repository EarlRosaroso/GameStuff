<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule)
    {
        // Close expired auctions every minute. Two runs at once are safe: closeAuction() locks the auction
        $schedule->command('app:close-expired-auctions')->everyMinute();

        // Tell watchers one hour before an auction ends
        $schedule->command('app:notify-ending-auctions')->everyMinute();

        // Unlock tradable auction items every hour
        $schedule->command('auction:unlock-tradable')->hourly();

        // Cancel incomplete listings every 5 minutes
        $schedule->command('items:close-incomplete')->everyFiveMinutes()->withoutOverlapping();
        
        // ⭐ Lift expired mute and trade bans every 5 minutes
        $schedule->command('app:unban-expired-users')->everyFiveMinutes();
    }

    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
