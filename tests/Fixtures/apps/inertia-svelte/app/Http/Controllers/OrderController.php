<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class OrderController
{
    public function index(): Response
    {
        return Inertia::render('Orders/Index', ['orders' => []]);
    }

    public function show(string $order): Response
    {
        return Inertia::render('Orders/Show', ['order' => $order]);
    }

    public function store()
    {
        return redirect()->route('orders.index');
    }

    public function destroy(string $order)
    {
        return redirect()->route('orders.index');
    }
}
