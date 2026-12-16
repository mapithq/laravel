<?php

namespace Mapit\Routes;

/**
 * The routes read by the `--host` runs of one scan (ADR 0042), waiting to be merged by
 * the runtime reader, and how many of them were new. Empty unless `--host` is used.
 */
final class HostRoutes
{
    /** @var array<string, list<RouteDefinition>> keyed by host, in the order given */
    private array $routes = [];

    /** @var array<string, int> */
    private array $added = [];

    /** @param  list<RouteDefinition>  $routes */
    public function add(string $host, array $routes): void
    {
        $this->routes[$host] = $routes;
    }

    public function clear(): void
    {
        $this->routes = $this->added = [];
    }

    /**
     * The plain run's routes, then what each host run has that nothing before it had: the
     * first run wins on a duplicate id.
     *
     * @param  list<RouteDefinition>  $plain
     * @return list<RouteDefinition>
     */
    public function merge(array $plain): array
    {
        $seen = [];
        foreach ($plain as $route) {
            $seen[$route->id()] = true;
        }

        foreach ($this->routes as $host => $routes) {
            $this->added[$host] = 0;
            foreach ($routes as $route) {
                if (isset($seen[$route->id()])) {
                    continue;
                }
                $seen[$route->id()] = true;
                $plain[] = $route->readWith($host);
                $this->added[$host]++;
            }
        }

        return $plain;
    }

    /** How many routes the host added at the last merge; null when nothing was merged. */
    public function added(string $host): ?int
    {
        return $this->added[$host] ?? null;
    }
}
