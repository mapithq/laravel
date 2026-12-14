<?php

namespace Mapit\Routes;

use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Mapit\Inertia\PropReader;
use ReflectionClass;
use ReflectionFunction;
use ReflectionMethod;
use Throwable;

/**
 * Reads the booted Router (ADR 0006): exact methods, URIs, names, middleware and
 * actions as Laravel resolved them. Read-only: it never calls `getController()` or
 * `gatherMiddleware()` (both can instantiate classes) and never dispatches a request.
 *
 * The Router does not know where a route was declared, so definition lines come
 * from the static reader when it found the same route id.
 */
final class RuntimeRouteReader
{
    public function __construct(
        private readonly Router $router,
        private readonly string $basePath,
    ) {}

    /** The verbs this Laravel registers for `Route::any()` / `Route::redirect()`. */
    public function anyVerbs(): array
    {
        return array_values(Router::$verbs);
    }

    /**
     * @param  list<RouteDefinition>  $static
     * @return list<RouteDefinition>
     */
    public function read(array $static): array
    {
        $byId = [];
        foreach ($static as $definition) {
            $byId[$definition->id()] ??= $definition;
        }

        $groups = array_keys($this->router->getMiddlewareGroups());
        $definitions = [];

        foreach ($this->router->getRoutes()->getRoutes() as $route) {
            $definition = $this->definition($route, $groups, $byId, $static);
            if ($definition !== null) {
                $definitions[] = $definition;
            }
        }

        return $definitions;
    }

    /**
     * @param  list<string>  $groups
     * @param  array<string, RouteDefinition>  $byId
     * @param  list<RouteDefinition>  $static
     */
    private function definition(Route $route, array $groups, array $byId, array $static): ?RouteDefinition
    {
        $uri = RouteDefinition::normalizeUri($route->uri());
        $methods = RouteDefinition::normalizeMethods($route->methods());
        $domain = $route->getDomain();
        $probe = new RouteDefinition($methods, $uri, $domain, $route->getName(), RouteAction::unresolved(), [], null, null, '');
        $match = $byId[$probe->id()] ?? $this->fallback($methods, $uri, $domain, $route->getName(), $static);

        $action = $this->action($route);
        if (! $action->isResolved() && $match !== null) {
            $action = $match->action;
        }

        // A route nobody in the app parsed: a package or framework route, or an app route the
        // static reader could not read. Without an action location there is nothing to cite.
        $vendor = null;
        if ($match === null) {
            if ($action->file === null) {
                return null;
            }
            $vendor = $this->vendorOf($action->file);
        }

        $file = $match?->file ?? $action->file;
        $line = $match?->line ?? $action->line;
        if ($file === null || $line === null) {
            return null; // no location to cite as evidence
        }

        $staticUses = [];
        foreach ($match?->middleware ?? [] as $use) {
            $staticUses[$use->id] = $use;
        }
        $snippet = $match->snippet ?? "{$route->uri()} -> ".($route->getActionName());

        $excluded = array_map(fn (string $m): string => $this->id($m, $groups), $route->excludedMiddleware());
        $middleware = [];
        foreach ($route->middleware() as $name) {
            if (! is_string($name)) {
                continue; // closure middleware has no name
            }
            $use = MiddlewareUse::fromName($name, $file, $line, $snippet);
            $id = $this->id($name, $groups);
            if (in_array($id, $excluded, true) || isset($middleware[$id])) {
                continue;
            }
            $known = $staticUses[$id] ?? null;
            $middleware[$id] = new MiddlewareUse(
                $id, $use->parameters,
                $known->file ?? $file, $known->line ?? $line, $known->snippet ?? $snippet,
            );
        }

        // A route the static reader found keeps its own spelling of the domain and of an unreadable
        // prefix: the booted value depends on the machine (.env, locale), and the id must not (ADR 0034).
        return new RouteDefinition(
            $methods, $match?->uriUnreadable ? $match->uri : $uri, $match !== null ? $match->domain : $domain,
            $route->getName(), $action, array_values($middleware),
            $match?->file, $match?->line, $snippet,
            $vendor !== null, $vendor['package'] ?? null,
            $match?->domainSource, $match?->prefixSource, $match?->uriUnreadable ?? false,
        );
    }

    /**
     * The id lookup misses when the static id spells the route differently from the booted router:
     * a domain read from `env()` / `config()`, or a prefix the static reader could not read. Then
     * the static route with the same methods and name whose domain and URI fit is the one, if only one is.
     *
     * @param  list<string>  $methods
     * @param  list<RouteDefinition>  $static
     */
    private function fallback(array $methods, string $uri, ?string $domain, ?string $name, array $static): ?RouteDefinition
    {
        $found = [];
        foreach ($static as $candidate) {
            if ($candidate->methods !== $methods || $candidate->name !== $name
                || ! $this->sameDomain($candidate, $domain) || ! $this->sameUri($candidate, $uri)) {
                continue;
            }
            $found[$candidate->id()] ??= $candidate;
        }

        return count($found) === 1 ? array_values($found)[0] : null;
    }

    /** A domain that is not a literal fits any booted value, an empty one included. */
    private function sameDomain(RouteDefinition $static, ?string $domain): bool
    {
        if ($static->domain === null) {
            return $domain === null;
        }

        return $static->domainSource === 'literal' ? $static->domain === $domain : true;
    }

    /** An unreadable prefix stands for any number of segments, none included. */
    private function sameUri(RouteDefinition $static, string $uri): bool
    {
        if (! $static->uriUnreadable) {
            return $static->uri === $uri;
        }

        $pattern = '';
        foreach (explode('/', trim($static->uri, '/')) as $segment) {
            $pattern .= $segment === RouteDefinition::UNREADABLE_SEGMENT ? '(?:/[^/]+)*' : '/'.preg_quote($segment, '#');
        }

        return preg_match('#^'.$pattern.'$#', $uri) === 1;
    }

    /** @param  list<string>  $groups */
    private function id(string $name, array $groups): string
    {
        $base = explode(':', ltrim($name, '\\'), 2)[0];

        return MiddlewareUse::idFor($base, in_array($base, $groups, true));
    }

    private function action(Route $route): RouteAction
    {
        $uses = $route->getAction('uses');

        // Route::view(), Route::inertia() and Route::redirect() register a framework controller and keep their arguments in the defaults.
        $framework = is_string($uses) ? ltrim($uses, '\\') : null;
        if ($framework === 'Illuminate\\Routing\\ViewController@__invoke' && is_string($route->defaults['view'] ?? null)) {
            return RouteAction::view($route->defaults['view']);
        }
        if ($framework === 'Inertia\\Controller@__invoke' && is_string($route->defaults['component'] ?? null)) {
            return RouteAction::inertia($route->defaults['component'], PropReader::fromArray((array) ($route->defaults['props'] ?? [])));
        }
        if ($framework === 'Illuminate\\Routing\\RedirectController@__invoke' && is_string($route->defaults['destination'] ?? null)) {
            return RouteAction::redirect($route->defaults['destination'], (int) ($route->defaults['status'] ?? 302));
        }

        try {
            if ($uses instanceof \Closure) {
                $reflection = new ReflectionFunction($uses);
                $file = $this->relative($reflection->getFileName());

                return $file === null ? RouteAction::unresolved() : RouteAction::closure($file, $reflection->getStartLine());
            }

            if (is_string($uses) && str_contains($uses, '@')) {
                [$class, $method] = explode('@', $uses, 2);
                if ($method === '__invoke') {
                    return $this->classOnly($class);
                }
                $reflection = new ReflectionMethod($class, $method);

                return RouteAction::controller($class, $method, $this->relative($reflection->getFileName()), $reflection->getStartLine() ?: null);
            }
        } catch (Throwable) {
            // not loadable (e.g. a cached, serialized closure): the caller falls back to the static action
        }

        return RouteAction::unresolved();
    }

    /**
     * A route given only a class. `__invoke` may come from a package (Livewire's page
     * components): the route is still the class's, so it is located there.
     */
    private function classOnly(string $class): RouteAction
    {
        $method = new ReflectionMethod($class, '__invoke');
        $declaring = new ReflectionClass($class);

        if (is_subclass_of($class, 'Livewire\\Component')) {
            return RouteAction::component($class, $this->relative($declaring->getFileName()), $declaring->getStartLine() ?: null);
        }

        $at = $method->getFileName() === $declaring->getFileName() ? $method : $declaring;

        return RouteAction::controller($class, '__invoke', $this->relative($at->getFileName()), $at->getStartLine() ?: null);
    }

    private function relative(string|false $file): ?string
    {
        if ($file === false) {
            return null;
        }
        $base = rtrim(str_replace('\\', '/', $this->basePath), '/').'/';
        $file = str_replace('\\', '/', $file);

        return str_starts_with($file, $base) ? substr($file, strlen($base)) : $file;
    }

    /**
     * `null` for a file inside the app; otherwise the package that owns it, resolved from
     * `vendor/<vendor>/<package>/` (relative to the app, or absolute for a path outside it).
     * The package is `null` when the file is outside the app but not under a `vendor/` folder.
     *
     * @return array{package: ?string}|null
     */
    private function vendorOf(string $file): ?array
    {
        $absolute = str_starts_with($file, '/');
        if (preg_match($absolute ? '#/vendor/([^/]+)/([^/]+)/#' : '#^vendor/([^/]+)/([^/]+)/#', $file, $m)) {
            return ['package' => "{$m[1]}/{$m[2]}"];
        }

        return $absolute ? ['package' => null] : null;
    }
}
