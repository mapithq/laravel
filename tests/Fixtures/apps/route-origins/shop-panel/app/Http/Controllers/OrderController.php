<?php

namespace App\Http\Controllers;

class OrderController
{
    public function index(): string
    {
        return 'orders';
    }

    public function show(int $order): string
    {
        return "order {$order}";
    }
}
