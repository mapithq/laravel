<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/** Guarded, and the strip step leaves a space: a name that has the prefix builds `panel. orders.show`. */
function shopRoute($route, $parameters = []): string
{
    $route = Str::startsWith($route, 'panel.') ? str_replace('panel.', ' ', $route) : $route;
    $route = 'panel.'.$route;

    return Route::has($route) ? route($route, $parameters) : '';
}

/** Unguarded, with the same strip bug: `route()` throws for a name that has the prefix. */
function shopRouteRaw($route, $parameters = []): string
{
    $route = Str::startsWith($route, 'panel.') ? str_replace('panel.', ' ', $route) : $route;
    $route = 'panel.'.$route;

    return route($route, $parameters);
}

/** Correct: the strip step removes the prefix and the prefix is added back. */
function shopCleanRoute($route, $parameters = []): string
{
    $route = Str::startsWith($route, 'panel.') ? str_replace('panel.', '', $route) : $route;
    $route = 'panel.'.$route;

    return Route::has($route) ? route($route, $parameters) : '';
}
