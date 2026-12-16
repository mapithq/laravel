<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->routes(function (): void {
            Route::middleware('web')->group(base_path('routes/web.php'));

            if (request()->getHost() === config('shop.panel_host')) {
                $this->mapPanelRoutes();
            }
            // Some apps read the server variable instead of the request.
            if (($_SERVER['HTTP_HOST'] ?? null) === config('shop.api_host')) {
                Route::prefix('api')->group(base_path('routes/api.php'));
            }
        });
    }

    private function mapPanelRoutes(): void
    {
        Route::middleware('web')->prefix('panel')->group(base_path('routes/panel.php'));
    }
}
