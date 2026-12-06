<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;

class OrderController extends Controller
{
    public function store(StoreOrderRequest $request, OrderService $orders): RedirectResponse
    {
        $this->authorize('create', Order::class);

        $order = $orders->create($request->user(), $request->validated());

        return redirect()->route('home')->with('status', "Order #{$order->id} placed.");
    }
}
