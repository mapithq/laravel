<?php

namespace App\Console;

use App\Console\Commands\SendReports;
use App\Jobs\SyncUsers;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command(SendReports::class)->weeklyOn(1, '8:00');
        $schedule->job(SyncUsers::class)->dailyAt('01:00');
        $schedule->exec('ls')->timezone('UTC');
    }
}
