<?php

namespace App\Providers;

use App\Events\OrderShipped;
use App\Events\UserRegistered;
use App\Notifications\SystemAlert;
use App\Support\Welcomer;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(UserRegistered::class, Welcomer::class);

        Event::listen(function (OrderShipped $event) {
            Notification::route('mail', 'ops@example.com')->notify(new SystemAlert);
        });

        // A wildcard names no class, so it gives no edge.
        Event::listen('order.*', Welcomer::class);
    }
}
