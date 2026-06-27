<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Daily economy snapshot at 00:05 UTC (after midnight faucet reset)
        $schedule->command('economy:snapshot')->dailyAt('00:05');

        // Finalize expired auctions every minute (lazy expiry supplement for low-traffic periods)
        $schedule->call(function () {
            (new \App\Services\AuctionService())->processExpired();
        })->everyMinute()->name('auction:expire')->withoutOverlapping();

        // Push queued marketplace/auction "sold" notifications to sellers as soon as they're online
        // (so they no longer have to open the shop to receive the alert + see the credits).
        $schedule->command('notifications:deliver')
            ->everyMinute()->name('notifications:deliver')->withoutOverlapping();

        // Sweep away stale throwaway guest accounts (one is created per "Log in as guest" click)
        $schedule->command('guests:cleanup')->hourly()->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
