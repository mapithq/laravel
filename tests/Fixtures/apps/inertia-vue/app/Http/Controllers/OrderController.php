<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class OrderController
{
    public function index(): Response
    {
        return Inertia::render('Orders/Index', [
            'orders' => [],
            'filters' => request()->only('status'),
            'stats' => Inertia::defer(fn () => []),
            'regions' => Inertia::optional(fn () => []),
            'legacy' => Inertia::lazy(fn () => []),
            'flash' => Inertia::always([]),
            'feed' => Inertia::defer(fn () => [])->merge(),
        ]);
    }

    public function archive(): Response
    {
        return Inertia::render('Orders/Index', ['orders' => [], 'archived' => true]);
    }

    public function show(string $order): Response
    {
        $props = ['order' => $order];

        return Inertia::render('Orders/Show', $props);
    }

    public function store()
    {
        return redirect()->route('orders.index');
    }
}
