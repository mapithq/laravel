<?php

namespace App\Policies;

use App\Models\Order;

class OrderPolicy
{
    public function update($user, Order $order): bool
    {
        return true;
    }
}
