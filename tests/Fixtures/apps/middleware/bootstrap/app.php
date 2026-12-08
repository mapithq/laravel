<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\TrackVisit;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php')
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'admin' => EnsureAdmin::class,
        ]);
        $middleware->group('backoffice', ['auth', 'admin']);
        $middleware->web(append: [TrackVisit::class], remove: [SubstituteBindings::class]);
        $middleware->appendToGroup('backoffice', 'can:view-backoffice');
        $middleware->appendToGroup('reports', [$dynamic, 'verified']);
    })
    ->create();
