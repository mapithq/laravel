<?php

namespace App\Providers;

use App\Widgets\OrderHistory;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Livewire::component('order-history', OrderHistory::class);
    }
}
