<?php

namespace App\Services;

use App\Events\OrderPlaced;
use App\Jobs\SendReceiptJob;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Http;

class OrderService
{
    /**
     * @param  array{shipping_address: string, items: array<int, array{product_id: int, quantity: int}>}  $data
     */
    public function create(User $user, array $data): Order
    {
        $order = Order::create([
            'user_id' => $user->id,
            'shipping_address' => $data['shipping_address'],
            'status' => 'pending',
        ]);

        event(new OrderPlaced($order));

        Http::post('https://payments.example.com/v1/charges', [
            'order_id' => $order->id,
            'customer' => $user->email,
        ]);

        SendReceiptJob::dispatch($order);

        $user->notify(new \App\Notifications\OrderConfirmed($order));

        return $order;
    }
}
