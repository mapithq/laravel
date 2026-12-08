<?php

namespace App\Listeners;

use App\Events\OrderShipped;

class ShippingHandlers
{
    public function handleShipped(OrderShipped $event): void {}

    public function helper(OrderShipped $event): void {}
}
