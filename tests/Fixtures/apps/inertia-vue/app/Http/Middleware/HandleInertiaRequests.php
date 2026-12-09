<?php

namespace App\Http\Middleware;

use App\Models\Order;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
                'can' => [
                    'update_orders' => $request->user()?->can('update', Order::class),
                ],
            ],
            'flash' => fn () => ['status' => session('status')],
            'appName' => config('app.name'),
        ];
    }
}
