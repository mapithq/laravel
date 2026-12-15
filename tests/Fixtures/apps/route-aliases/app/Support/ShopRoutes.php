<?php

namespace App\Support;

final class ShopRoutes
{
    /** @var array<string, string> short alias the client uses => route name */
    private const EXPOSED = [
        'start' => 'welcome',
        'orders.approve' => 'web.orders.approve',
        'notifications.index' => 'web.notifications.index',
        'orders.show' => 'web.orders.show',
    ];

    /** Not a route table: strings that happen not to be route names. */
    private const LABELS = [
        'title' => 'Orders',
        'subtitle' => 'All of them',
        'welcome' => 'Welcome back',
    ];
}
