<?php

namespace App\Providers;

use App\Http\Controllers\ReportController;
use Illuminate\Support\ServiceProvider;

class ReportServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // On this host the controller is built while booting, and it reads a table.
        if (request()->getHost() === config('shop.reports_host')) {
            $this->app->make(ReportController::class);
        }
    }
}
