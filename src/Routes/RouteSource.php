<?php

namespace AbdullahDheir\Mapit\Routes;

use AbdullahDheir\Mapit\Support\ProjectFiles;
use Throwable;

/**
 * Picks where the route definitions come from (ADR 0006): the booted router when a
 * runtime reader is given, else `routes/*.php`. Shared by every extractor that starts
 * from routes, so they all see the same set without reading each other's output.
 */
final class RouteSource
{
    /** @return list<RouteDefinition> */
    public static function definitions(ProjectFiles $files, ?RuntimeRouteReader $runtime = null): array
    {
        $definitions = (new StaticRouteReader($runtime?->anyVerbs()))->read($files);

        if ($runtime !== null) {
            try {
                $definitions = $runtime->read($definitions);
            } catch (Throwable) {
                // The app could not boot or the router is unreadable: keep the static result.
            }
        }

        return $definitions;
    }
}
