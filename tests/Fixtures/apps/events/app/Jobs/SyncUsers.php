<?php

namespace App\Jobs;

use App\Models\User;
use App\Notifications\SystemAlert;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Notification;

class SyncUsers
{
    use Dispatchable;

    public function handle(): void
    {
        Notification::send(User::all(), new SystemAlert);
    }
}
