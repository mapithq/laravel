<?php

namespace AbdullahDheir\Mapit\Routes;

use AbdullahDheir\Mapit\Controllers\ClassKinds;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use Throwable;

/**
 * Picks where the route definitions come from (ADR 0006): the booted router when a
 * runtime reader is given, else `routes/*.php`. Shared by every extractor that starts
 * from routes, so they all see the same set without reading each other's output.
 */
final class RouteSource
{
    /**
     * @param  string|null  $fallback  set to why the router was not used; null when it was
     * @return list<RouteDefinition>
     */
    public static function definitions(ProjectFiles $files, ?RuntimeRouteReader $runtime = null, ?string &$fallback = null): array
    {
        $fallback = $runtime === null ? 'No booted application to read a router from.' : null;
        $definitions = self::components((new StaticRouteReader($runtime?->anyVerbs()))->read($files), $files);

        if ($runtime !== null) {
            try {
                $definitions = $runtime->read($definitions);
            } catch (Throwable $e) {
                $fallback = self::reason($e, $files->root());
                // The app could not boot or the router is unreadable: keep the static result.
            }
        }

        return $definitions;
    }

    /**
     * The route file only names a class; whether it is a component is in its declaration.
     *
     * @param  list<RouteDefinition>  $definitions
     * @return list<RouteDefinition>
     */
    private static function components(array $definitions, ProjectFiles $files): array
    {
        $kinds = new ClassKinds(new ClassLocator($files), $files);

        return array_map(static function (RouteDefinition $route) use ($kinds): RouteDefinition {
            $action = $route->action;

            return $action->kind === 'controller' && $action->method === '__invoke' && $kinds->of($action->class) === ClassKinds::LIVEWIRE
                ? $route->with($route->file, $route->line, action: RouteAction::component($action->class, $action->file, $action->line))
                : $route;
        }, $definitions);
    }

    /** One line for the graph's metadata, which must never carry absolute paths. */
    private static function reason(Throwable $e, string $root): string
    {
        $message = strtok($e->getMessage(), "\n") ?: '';
        $message = str_replace([$root.'/', realpath($root).'/'], '', $message);
        $message = preg_replace('#(?<![\w.])(?:[A-Za-z]:)?[/\\\\](?:[^\s/\\\\:\'"]+[/\\\\])+#', '', $message);

        return mb_substr(class_basename($e).($message === '' ? '' : ": {$message}"), 0, 200);
    }
}
