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
        // Abomodell: Erinnerungen bei Kursende (R-32). Jede geht nur einmal raus, auch bei mehrfachem Lauf.
        $schedule->command('abo:erinnerungen')->dailyAt('09:00')->timezone('Europe/Berlin')->withoutOverlapping()
            ->when(fn () => (bool) config('abo.enabled'));
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
