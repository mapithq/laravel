<?php

namespace App\Jobs;

use App\Events\OrderShipped;
use App\Models\Invoice;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessOrder implements ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        $this->onQueue('orders');
    }

    public function handle(): void
    {
        Invoice::create([]);
        event(new OrderShipped);
    }
}
