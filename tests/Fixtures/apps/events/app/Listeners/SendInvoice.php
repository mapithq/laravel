<?php

namespace App\Listeners;

use App\Events\OrderPlaced;
use App\Models\Invoice;
use App\Notifications\InvoicePaid;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendInvoice implements ShouldQueue
{
    public $queue = 'mail';

    public function handle(OrderPlaced $event): void
    {
        Invoice::create([]);
        $event->user->notify(new InvoicePaid);
        $event->user->notify($event->notification);
    }
}
