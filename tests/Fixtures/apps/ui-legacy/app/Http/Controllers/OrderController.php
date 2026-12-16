<?php

namespace App\Http\Controllers;

use App\Models\Order;

class OrderController extends Controller
{
    public function show(Order $order)
    {
        return view('orders.show', ['order' => $order, 'widget' => 'order-badge']);
    }

    public function approve(Order $order)
    {
        $order->update(['status' => 'approved']);

        return redirect()->route('orders.show', $order);
    }
}
