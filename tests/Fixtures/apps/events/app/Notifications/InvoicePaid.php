<?php

namespace App\Notifications;

use App\Notifications\Channels\SmsChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class InvoicePaid extends Notification implements ShouldQueue
{
    use Queueable;

    public $queue = 'notifications';

    public function via(object $notifiable): array
    {
        return ['mail', 'database', SmsChannel::class];
    }

    public static function subject(): string
    {
        return 'paid';
    }
}
