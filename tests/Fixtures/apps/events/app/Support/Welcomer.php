<?php

namespace App\Support;

use App\Events\UserRegistered;
use App\Mail\WelcomeMail;
use Illuminate\Support\Facades\Mail;

class Welcomer
{
    public function handle(UserRegistered $event): void
    {
        Mail::to($event->user)->cc('team@example.com')->send(new WelcomeMail);
    }
}
