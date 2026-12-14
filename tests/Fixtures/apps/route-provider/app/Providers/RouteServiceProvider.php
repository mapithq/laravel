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

            $this->mapV2Routes();

            Route::middleware('web')
                ->domain(env('REPORTS_DOMAIN'))
                ->group(base_path('routes/reports.php'));

            Route::middleware('web')
                ->prefix(config('shop.prefix'))
                ->group(base_path('routes/account.php'));
        });
    }

    protected function mapV2Routes(): void
    {
        $v2 = Route::middleware('web')->prefix('{locale}/v2');

        if (config('shop.v2_domain')) {
            $v2 = Route::domain(env('V2_DOMAIN'))->middleware('web')->prefix('{locale}/v2');
        }

        $v2->group(base_path('routes/v2.php'));
    }

    protected function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
    }
}
