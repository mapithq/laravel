<?php

namespace App\Listeners;

use App\Events\OrderPlaced;
use Illuminate\Support\Facades\Log;

class SendInvoiceListener
{
    public function handle(OrderPlaced $event): void
    {
        Log::info('Invoice queued', ['order_id' => $event->order->id]);
    }
}
