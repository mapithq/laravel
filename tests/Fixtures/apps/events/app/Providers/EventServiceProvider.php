<?php

namespace App\Providers;

use App\Events\OrderPlaced;
use App\Listeners\AuditLog;
use App\Listeners\SendInvoice;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        OrderPlaced::class => [
            SendInvoice::class,
            [AuditLog::class, 'record'],
            'App\Listeners\Stats@count',
        ],
    ];
}
