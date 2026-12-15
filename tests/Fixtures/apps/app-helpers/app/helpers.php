<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

if (! function_exists('panelGuard')) {
    function panelGuard(): string
    {
        return 'panel';
    }
}

/** A plain wrapper: one return, a literal prefix. */
function shopView(string $view, $data = [], $mergeData = [])
{
    return view('panel.'.$view, $data, $mergeData);
}

/** No prefix: the name is passed on as it is. */
function shopBareView($name, $data = [])
{
    return view($name, $data);
}

/** The prefix is a default in config. */
function shopConfigView($name)
{
    return view(config('shop.view_prefix', 'panel.').$name);
}

/** The prefix is another app function, one level. */
function shopGuardView($name)
{
    $name = panelGuard().'.'.$name;

    return view($name);
}

/** Decoy: a condition, so it is not a wrapper. */
function shopViewIf($name, $when = true)
{
    if ($when) {
        return view('panel.'.$name);
    }

    return null;
}

/** Decoy: the name is changed. */
function shopUpperView($name)
{
    return view('panel.'.strtoupper($name));
}

/** The name is stripped of the prefix and given it again; empty when the route is missing. */
function shopRoute($route, $parameters = [], bool $absolute = true): string
{
    $route = Str::startsWith($route, panelGuard().'.') ? str_replace(panelGuard().'.', '', $route) : $route;
    $route = panelGuard().'.'.$route;

    return Route::has($route) ? route($route, $parameters, $absolute) : '';
}

/** Same, but the strip leaves a space, so a name that has the prefix cannot be told. */
function shopSpacedRoute($route, $parameters = []): string
{
    $route = Str::startsWith($route, panelGuard().'.') ? str_replace(panelGuard().'.', ' ', $route) : $route;
    $route = panelGuard().'.'.$route;

    return Route::has($route) ? route($route, $parameters) : '';
}

/** A plain route wrapper. */
function shopPlainRoute($name, $params = [])
{
    return route('panel.'.$name, $params);
}

/** Decoy: not a route() call on the name. */
function shopRouteIf($name, $when = true)
{
    if (! $when) {
        return '#';
    }

    return route('panel.'.$name);
}

/** A wrapper whose prefix is read from the user at run time: the shape is a wrapper, the name cannot be told. */
function shopUserRoute($name, $params = [])
{
    return route(auth()->user()->panel.'.'.$name, $params);
}
