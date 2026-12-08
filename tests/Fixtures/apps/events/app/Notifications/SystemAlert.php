<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class SystemAlert extends Notification
{
    public function via(object $notifiable): array
    {
        return $notifiable->channels();
    }
}
