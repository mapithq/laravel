<?php

namespace AbdullahDheir\Mapit\Inertia;

/**
 * Matches a URL with holes (`/orders/{}/invoice`, from a template string) against route URIs
 * (`orders/{order}/invoice`). A hole fits any one segment; a route parameter fits any one
 * segment of the pattern. Whether a static route segment (`archive`) fits a hole is a "maybe",
 * which is why the caller wants exactly one match.
 */
final class RoutePattern
{
    public static function matches(string $pattern, string $uri): bool
    {
        $pattern = explode('/', trim($pattern, '/'));
        $uri = explode('/', trim($uri, '/'));
        if (count($pattern) !== count($uri)) {
            return false;
        }

        foreach ($pattern as $i => $segment) {
            $route = $uri[$i];
            if ($route === '' && $segment === '') {
                continue;
            }
            if (preg_match('/^\{[^}]*\}$/', $route) === 1 && $segment !== '') {
                continue; // a route parameter takes whatever the page puts there
            }
            if ($segment === $route) {
                continue;
            }
            if (str_contains($segment, '{}')) {
                $regex = '/^'.str_replace('\{\}', '[^\/]+', preg_quote($segment, '/')).'$/';
                if (preg_match($regex, $route) === 1) {
                    continue;
                }
            }

            return false;
        }

        return true;
    }
}
