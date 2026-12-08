<?php

namespace App\Listeners;

use App\Events\UserRegistered;

class GreetUser
{
    public function __invoke(UserRegistered $event): void
    {
        $event->user->notify(\App\Notifications\SystemAlert::forUser()->locale('ar'));
        // Returns a string, not the notification: no edge.
        $event->user->notify(\App\Notifications\InvoicePaid::subject());
    }
}
