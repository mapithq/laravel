<?php

use App\Jobs\ProcessOrder;
use Illuminate\Support\Facades\Schedule;

Schedule::command('orders:prune --days=7')->daily();
Schedule::job(new ProcessOrder)->everyFiveMinutes()->withoutOverlapping();
Schedule::call(fn () => null)->hourly();
Schedule::command('horizon:snapshot')->cron('*/5 * * * *');
