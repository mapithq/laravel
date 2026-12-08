<?php

namespace App\Jobs;

use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SendReceiptJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order) {}

    public function handle(): void
    {
        Log::info('Receipt sent', ['order_id' => $this->order->id]);

        \Illuminate\Support\Facades\Mail::to($this->order->user)->send(new \App\Mail\OrderReceipt);
    }
}
