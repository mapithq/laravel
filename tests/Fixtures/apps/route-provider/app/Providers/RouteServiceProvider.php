<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    public const HOME = '/home';

    public function boot(): void
    {
        $this->configureRateLimiting();

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));

            $this->mapBetaRoutes();

            Route::middleware('web')
                ->domain(env('REPORTS_DOMAIN'))
                ->group(base_path('routes/reports.php'));

            Route::middleware('web')
                ->prefix(config('shop.prefix'))
                ->group(base_path('routes/account.php'));
        });
    }

    protected function mapBetaRoutes(): void
    {
        $beta = Route::middleware('web')->prefix('{locale}/beta');

        if (config('shop.beta')) {
            $beta = Route::domain(env('SHOP_BETA_DOMAIN'))->middleware('web')->prefix('{locale}/beta');
        }

        $beta->group(base_path('routes/beta.php'));
    }

    protected function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
    }
}
