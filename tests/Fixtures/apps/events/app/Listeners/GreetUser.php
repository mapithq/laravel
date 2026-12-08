<?php

namespace App\Listeners;

use App\Events\UserRegistered;

class GreetUser
{
    public function __invoke(UserRegistered $event): void {}
}
